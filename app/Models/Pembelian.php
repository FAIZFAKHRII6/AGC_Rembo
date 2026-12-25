<?php

namespace App\Models;

use App\Exceptions\TransaksiGagal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Pembelian extends Model
{
    protected $table = 'pembelian';
    protected $primaryKey = 'id_pembelian';

    protected $fillable = [
        'no_nota', 'tanggal_pembelian', 'total_pembelian', 'id_supplier', 'id_user',
        'status', 'diverifikasi_oleh', 'diverifikasi_pada', 'alasan_ditolak',
    ];

    protected $casts = [
        'tanggal_pembelian' => 'date',
        'diverifikasi_pada' => 'datetime',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'id_supplier');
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
        return $this->hasMany(DetailPembelian::class, 'id_pembelian');
    }

    public function jurnal()
    {
        return $this->hasMany(JurnalPembelian::class, 'id_pembelian');
    }

    /**
     * Catat pembelian bahan baku dengan status menunggu verifikasi Owner.
     * Penambahan stok dan pembuatan jurnal dilakukan saat disetujui melalui posting().
     *
     * @param array{id_supplier:int,no_nota:string,tanggal_pembelian:string,items:array} $data
     */
    public static function catat(array $data, User $user): self
    {
        $sudahAda = self::where('id_supplier', $data['id_supplier'])
            ->where('no_nota', $data['no_nota'])
            ->exists();
        if ($sudahAda) {
            throw new TransaksiGagal("Nota {$data['no_nota']} sudah pernah dicatat untuk supplier tersebut.");
        }

        return DB::transaction(function () use ($data, $user) {
            $total = collect($data['items'])->sum(fn ($it) => (float) $it['qty'] * (float) $it['harga_beli']);

            $pembelian = self::create([
                'no_nota' => $data['no_nota'],
                'tanggal_pembelian' => $data['tanggal_pembelian'],
                'total_pembelian' => $total,
                'id_supplier' => $data['id_supplier'],
                'id_user' => $user->id_user,
                'status' => 'menunggu',
            ]);

            foreach ($data['items'] as $it) {
                $qty = (float) $it['qty'];
                $harga = (float) $it['harga_beli'];

                $pembelian->detail()->create([
                    'id_bahan_baku' => $it['id_bahan_baku'],
                    'konversi_satuan_id' => $it['konversi_satuan_id'] ?? null,
                    'qty' => $qty,
                    'harga_beli' => $harga,
                    'subtotal' => $qty * $harga,
                ]);
            }

            return $pembelian;
        });
    }

    /** Tambah stok (moving average) dan buat jurnal Persediaan (D) / Kas (K) saat disetujui Owner. */
    public function posting(): void
    {
        $this->load('detail.konversi');

        foreach ($this->detail as $d) {
            $faktor = (float) ($d->konversi->faktor ?? 1);
            $stokMasuk = (float) $d->qty * $faktor;
            $hargaDasar = (float) $d->harga_beli / $faktor;

            BahanBaku::lockForUpdate()->findOrFail($d->id_bahan_baku)
                ->tambahStok($stokMasuk, $hargaDasar);
        }

        JurnalPembelian::create([
            'id_pembelian' => $this->id_pembelian,
            'kode_akun' => Coa::PERSEDIAAN,
            'debit' => $this->total_pembelian,
            'kredit' => 0,
        ]);
        JurnalPembelian::create([
            'id_pembelian' => $this->id_pembelian,
            'kode_akun' => Coa::KAS,
            'debit' => 0,
            'kredit' => $this->total_pembelian,
        ]);
    }

    /** Batalkan efek pembelian lama yang sudah terlanjur ter-posting: kurangi stok dan hapus jurnalnya. */
    public static function batalkanEfek(self $nota): void
    {
        $nota->loadMissing('detail.konversi');

        foreach ($nota->detail as $d) {
            $faktor = (float) ($d->konversi->faktor ?? 1);
            $stokMasuk = (float) $d->qty * $faktor;
            $hargaDasar = (float) $d->harga_beli / $faktor;

            BahanBaku::lockForUpdate()->findOrFail($d->id_bahan_baku)
                ->kurangiStok($stokMasuk, $hargaDasar);
        }

        JurnalPembelian::where('id_pembelian', $nota->id_pembelian)->delete();
    }
}
