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
        'status', 'diverifikasi_oleh', 'diverifikasi_pada', 'alasan_ditolak',
    ];

    protected $casts = [
        'tanggal_penjualan' => 'datetime',
        'diverifikasi_pada' => 'datetime',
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

    public function verifikator()
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh', 'id_user');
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
     * Catat penjualan di tempat / online dengan status menunggu verifikasi Owner.
     * Pemotongan stok, HPP, dan jurnal dilakukan saat verifikasi melalui posting().
     */
    public static function catat(array $data, User $user): self
    {
        $online = $data['tipe_channel'] === 'online';
        $noPesanan = $data['no_pesanan_channel'] ?? null;

        if ($online && $noPesanan) {
            $notaLama = self::where('id_channel', $data['id_channel'])
                ->where('no_pesanan_channel', $noPesanan)
                ->first();
            if ($notaLama) {
                throw new TransaksiGagal(
                    "Pesanan {$noPesanan} sudah pernah dicatat di nota {$notaLama->no_nota}. Periksa kembali nomor pada struk.",
                    'no_pesanan_channel'
                );
            }
        }

        return DB::transaction(function () use ($data, $user, $online, $noPesanan) {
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

                $detailData[] = [
                    'id_menu' => $menu->id_menu,
                    'qty' => $qty,
                    'harga_satuan' => $harga,
                    'subtotal' => $subtotal,
                ];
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

            $penjualan = self::create([
                'no_nota' => self::nomorNotaBaru(),
                'id_user' => $user->id_user,
                'id_pelanggan' => $data['id_pelanggan'] ?? null,
                'id_channel' => $data['id_channel'],
                'tanggal_penjualan' => now(),
                'metode_pembayaran' => $data['metode_pembayaran'],
                'komisi' => $komisi,
                'total_penjualan' => $totalNet,
                'no_pesanan_channel' => $noPesanan,
                'ocr_teks' => $data['ocr_teks'] ?? null,
                'status' => 'menunggu',
            ]);

            $penjualan->detail()->createMany($detailData);

            return $penjualan;
        });
    }

    /** Validasi stok resep, potong stok, catat HPP, dan buat jurnal penjualan saat disetujui Owner. */
    public function posting(): void
    {
        $this->load('detail.menu.resep');

        $kebutuhan = [];
        foreach ($this->detail as $detail) {
            foreach ($detail->menu?->resep ?? [] as $r) {
                $idBahan = $r->id_bahan_baku;
                $kebutuhan[$idBahan] = ($kebutuhan[$idBahan] ?? 0) + ($r->jumlah_pakai * $detail->qty);
            }
        }

        $bahanTerkunci = [];
        foreach ($kebutuhan as $idBahan => $totalButuh) {
            $b = BahanBaku::lockForUpdate()->findOrFail($idBahan);
            if ($b->stok < $totalButuh) {
                $kurang = round($totalButuh - $b->stok, 3);
                throw new TransaksiGagal("Stok {$b->nama_bahan_baku} kurang {$kurang} {$b->satuan} (tersedia {$b->stok} {$b->satuan}). Penjualan dibatalkan.");
            }
            $bahanTerkunci[$idBahan] = ['bahan' => $b, 'total_butuh' => $totalButuh];
        }

        $totalHpp = 0;
        foreach ($bahanTerkunci as $idBahan => $kb) {
            $b = $kb['bahan'];
            $subHpp = round($kb['total_butuh'] * $b->harga_rata_rata, 2);
            $totalHpp += $subHpp;

            $b->decrement('stok', $kb['total_butuh']);

            PemakaianBahan::create([
                'id_penjualan' => $this->id_penjualan,
                'id_bahan_baku' => $idBahan,
                'jumlah_pakai' => $kb['total_butuh'],
                'harga_pokok' => $b->harga_rata_rata,
                'subtotal' => $subHpp,
            ]);
        }

        $totalBruto = (float) $this->total_penjualan;
        $komisi = (float) $this->komisi;
        $totalNet = $totalBruto;

        $jurnal = fn (string $akun, float $d, float $k) => JurnalPenjualan::create([
            'id_penjualan' => $this->id_penjualan,
            'kode_akun' => $akun,
            'debit' => $d,
            'kredit' => $k,
        ]);

        $jurnal(self::AKUN_PENERIMAAN[$this->metode_pembayaran], round($totalNet - $komisi, 2), 0);
        if ($komisi > 0) {
            $jurnal(Coa::KOMISI_PLATFORM, $komisi, 0);
        }
        $jurnal(Coa::PENDAPATAN, 0, $totalBruto);
        if ($totalHpp > 0) {
            $jurnal(Coa::HPP, $totalHpp, 0);
            $jurnal(Coa::PERSEDIAAN, 0, $totalHpp);
        }
    }

    /** Batalkan efek nota: kembalikan stok bahan, hapus pemakaian bahan, dan jurnalnya (detail tetap utuh). */
    public static function batalkanEfek(self $nota): void
    {
        foreach (PemakaianBahan::where('id_penjualan', $nota->id_penjualan)->get() as $pakai) {
            BahanBaku::lockForUpdate()->find($pakai->id_bahan_baku)?->increment('stok', $pakai->jumlah_pakai);
        }

        PemakaianBahan::where('id_penjualan', $nota->id_penjualan)->delete();
        JurnalPenjualan::where('id_penjualan', $nota->id_penjualan)->delete();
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
