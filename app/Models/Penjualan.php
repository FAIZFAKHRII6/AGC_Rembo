<?php

namespace App\Models;

use App\Exceptions\TransaksiGagal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Penjualan extends Model
{
    protected $table = 'penjualan';
    protected $primaryKey = 'id_penjualan';

    protected $fillable = [
        'no_nota', 'id_user', 'id_pelanggan', 'id_channel', 'tanggal_penjualan',
        'metode_pembayaran', 'komisi', 'diskon', 'total_penjualan',
        'no_pesanan_channel', 'bukti_path', 'ocr_teks',
    ];

    protected $casts = [
        'tanggal_penjualan' => 'datetime',
        'komisi' => 'float',
        'diskon' => 'float',
        'total_penjualan' => 'float',
    ];

    public const AKUN_PENERIMAAN = [
        'Tunai' => Coa::KAS,
        'QRIS' => Coa::BANK_QRIS,
        'Saldo Platform' => Coa::SALDO_PLATFORM,
    ];

    public function channel()
    {
        return $this->belongsTo(ChannelPenjualan::class, 'id_channel');
    }

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function detail()
    {
        return $this->hasMany(DetailPenjualan::class, 'id_penjualan');
    }

    public function pemakaian()
    {
        return $this->hasMany(PemakaianBahan::class, 'id_penjualan');
    }

    public function jurnal()
    {
        return $this->hasMany(JurnalPenjualan::class, 'id_penjualan');
    }

    public function isOnline(): bool
    {
        return $this->channel && ! $this->channel->isDiTempat();
    }

    public function getBersihDiterimaAttribute(): float
    {
        return $this->total_penjualan - $this->komisi;
    }

    public function scopeHariIni($query)
    {
        return $query->whereDate('tanggal_penjualan', today());
    }

    public function scopeChannelOnline($query, bool $online = true)
    {
        return $query->whereHas('channel', fn ($q) => $online
            ? $q->where('nama_channel', '!=', ChannelPenjualan::DI_TEMPAT)
            : $q->where('nama_channel', ChannelPenjualan::DI_TEMPAT));
    }

    /**
     * Catat penjualan di tempat / online:
     * validasi stok berdasarkan resep, potong stok, catat HPP, lalu jurnal seimbang.
     *
     * Bila $lama diisi (edit), efek nota lama dibatalkan dulu (stok dikembalikan, detail/pemakaian/jurnal dihapus)
     * lalu nota dicatat ulang dengan data baru; nomor nota, tanggal, dan pencatat asli tetap.
     */
    public static function catat(array $data, User $user, ?self $lama = null): self
    {
        $online = $data['tipe_channel'] === 'online';
        $noPesanan = $data['no_pesanan_channel'] ?? null;

        if ($online && $noPesanan) {
            $sudahAda = self::where('id_channel', $data['id_channel'])->where('no_pesanan_channel', $noPesanan)
                ->when($lama, fn ($q) => $q->where('id_penjualan', '!=', $lama->id_penjualan))->exists();
            if ($sudahAda) {
                throw new TransaksiGagal("Pesanan {$noPesanan} sudah pernah dicatat.");
            }
        }

        return DB::transaction(function () use ($data, $user, $online, $noPesanan, $lama) {
            if ($lama) {
                self::batalkanEfek($lama);
            }

            $kebutuhan = [];
            $detailData = [];
            $totalBruto = 0;

            foreach ($data['items'] as $it) {
                $menu = Menu::findOrFail($it['id_menu']);
                $qty = (int) $it['qty'];
                $harga = ! empty($it['harga_satuan']) && $it['harga_satuan'] > 0
                    ? (float) $it['harga_satuan']
                    : $menu->harga_jual;
                $subtotal = $qty * $harga;
                $totalBruto += $subtotal;

                $detailData[] = ['id_menu' => $menu->id_menu, 'qty' => $qty, 'harga_satuan' => $harga, 'subtotal' => $subtotal];

                $reseps = Resep::with(['bahanBaku' => fn ($q) => $q->lockForUpdate()])
                    ->where('id_menu', $menu->id_menu)->get();

                foreach ($reseps as $r) {
                    $b = $r->bahanBaku;
                    $kebutuhan[$b->id_bahan_baku] ??= ['bahan' => $b, 'total_butuh' => 0];
                    $kebutuhan[$b->id_bahan_baku]['total_butuh'] += $r->jumlah_pakai * $qty;
                }
            }

            foreach ($kebutuhan as $kb) {
                $b = $kb['bahan'];
                if ($b->stok < $kb['total_butuh']) {
                    $kurang = round($kb['total_butuh'] - $b->stok, 3);
                    throw new TransaksiGagal("Stok {$b->nama_bahan_baku} kurang {$kurang} {$b->satuan} (tersedia {$b->stok} {$b->satuan}). Penjualan dibatalkan.");
                }
            }

            $komisi = 0;
            if ($online) {
                $channel = ChannelPenjualan::findOrFail($data['id_channel']);
                $komisi = ! empty($data['nilai_bersih'])
                    ? max(0, $totalBruto - (float) $data['nilai_bersih'])
                    : round($totalBruto * ($channel->persen_komisi / 100), 2);
            }

            // Tidak ada diskon: total nota = jumlah seluruh baris pesanan.
            $totalNet = $totalBruto;

            $atribut = [
                'id_pelanggan' => $data['id_pelanggan'] ?? null,
                'id_channel' => $data['id_channel'],
                'metode_pembayaran' => $data['metode_pembayaran'],
                'komisi' => $komisi,
                'total_penjualan' => $totalNet,
                'no_pesanan_channel' => $noPesanan,
                'ocr_teks' => $data['ocr_teks'] ?? $lama?->ocr_teks,
            ];

            if ($lama) {
                $lama->update($atribut);
                $penjualan = $lama;
            } else {
                $penjualan = self::create($atribut + [
                    'no_nota' => self::nomorNotaBaru(),
                    'id_user' => $user->id_user,
                    'tanggal_penjualan' => now(),
                ]);
            }

            $penjualan->detail()->createMany($detailData);

            // Potong stok & catat pemakaian bahan (HPP)
            $totalHpp = 0;
            foreach ($kebutuhan as $idBahan => $kb) {
                $b = $kb['bahan'];
                $subHpp = round($kb['total_butuh'] * $b->harga_rata_rata, 2);
                $totalHpp += $subHpp;

                $b->decrement('stok', $kb['total_butuh']);

                PemakaianBahan::create([
                    'id_penjualan' => $penjualan->id_penjualan,
                    'id_bahan_baku' => $idBahan,
                    'jumlah_pakai' => $kb['total_butuh'],
                    'harga_pokok' => $b->harga_rata_rata,
                    'subtotal' => $subHpp,
                ]);
            }

            // Jurnal penjualan seimbang (debit = kredit)
            $jurnal = fn (string $akun, float $d, float $k) => JurnalPenjualan::create([
                'id_penjualan' => $penjualan->id_penjualan, 'kode_akun' => $akun, 'debit' => $d, 'kredit' => $k,
            ]);

            $jurnal(self::AKUN_PENERIMAAN[$data['metode_pembayaran']], round($totalNet - $komisi, 2), 0);
            if ($komisi > 0) {
                $jurnal(Coa::KOMISI_PLATFORM, $komisi, 0);
            }
            $jurnal(Coa::PENDAPATAN, 0, $totalBruto);
            if ($totalHpp > 0) {
                $jurnal(Coa::HPP, $totalHpp, 0);
                $jurnal(Coa::PERSEDIAAN, 0, $totalHpp);
            }

            return $penjualan;
        });
    }

    /** Batalkan efek nota: kembalikan stok bahan, hapus detail, pemakaian bahan, dan jurnalnya. */
    private static function batalkanEfek(self $nota): void
    {
        foreach (PemakaianBahan::where('id_penjualan', $nota->id_penjualan)->get() as $pakai) {
            BahanBaku::lockForUpdate()->find($pakai->id_bahan_baku)?->increment('stok', $pakai->jumlah_pakai);
        }

        PemakaianBahan::where('id_penjualan', $nota->id_penjualan)->delete();
        JurnalPenjualan::where('id_penjualan', $nota->id_penjualan)->delete();
        $nota->detail()->delete();
    }

    /** Format PJ-YYMM-NNN, berurutan per bulan. */
    private static function nomorNotaBaru(): string
    {
        $prefix = 'PJ-' . now()->format('ym') . '-';
        $last = self::where('no_nota', 'like', $prefix . '%')
            ->orderByDesc('no_nota')->lockForUpdate()->value('no_nota');
        $urut = $last ? ((int) substr($last, -3)) + 1 : 1;

        return $prefix . str_pad($urut, 3, '0', STR_PAD_LEFT);
    }
}
