<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BahanBaku extends Model
{
    protected $table = 'bahan_baku';
    protected $primaryKey = 'id_bahan_baku';

    protected $fillable = ['nama_bahan_baku', 'satuan', 'stok', 'stok_minimum', 'harga_rata_rata'];

    protected $casts = [
        'stok' => 'float',
        'stok_minimum' => 'float',
        'harga_rata_rata' => 'float',
    ];

    public function resep()
    {
        return $this->hasMany(Resep::class, 'id_bahan_baku');
    }

    public function konversiSatuan()
    {
        return $this->hasMany(KonversiSatuan::class, 'bahan_baku_id', 'id_bahan_baku');
    }

    public function isiKonversiBawaan(): void
    {
        $peta = [
            'kg' => ['nama' => 'gram', 'faktor' => 0.001],
            'liter' => ['nama' => 'ml', 'faktor' => 0.001],
            'gram' => ['nama' => 'kg', 'faktor' => 1000],
            'ml' => ['nama' => 'liter', 'faktor' => 1000],
        ];

        $satuan = strtolower(trim((string) $this->satuan));
        if (! isset($peta[$satuan])) {
            return;
        }

        $k = $peta[$satuan];
        KonversiSatuan::firstOrCreate(
            [
                'bahan_baku_id' => $this->id_bahan_baku,
                'nama_satuan' => $k['nama'],
            ],
            [
                'faktor' => $k['faktor'],
            ]
        );
    }

    public function scopeMenipis($query)
    {
        return $query->whereColumn('stok', '<', 'stok_minimum');
    }

    public function isKritis(): bool
    {
        return $this->stok < $this->stok_minimum * 0.5;
    }

    public function isMenipis(): bool
    {
        return $this->stok < $this->stok_minimum;
    }

    /** Batalkan penambahan stok (untuk edit pembelian): stok turun, harga rata-rata dikembalikan sebisanya. */
    public function kurangiStok(float $qty, float $hargaBeli): void
    {
        $stokBaru = round($this->stok - $qty, 3);
        if ($stokBaru < 0) {
            throw new \App\Exceptions\TransaksiGagal("Stok {$this->nama_bahan_baku} tinggal {$this->stok} {$this->satuan}, sudah terpakai sehingga pembelian {$qty} {$this->satuan} tidak bisa diubah.");
        }

        $hargaBaru = $stokBaru > 0
            ? max(0, (($this->stok * $this->harga_rata_rata) - ($qty * $hargaBeli)) / $stokBaru)
            : $this->harga_rata_rata;

        $this->update(['stok' => $stokBaru, 'harga_rata_rata' => round($hargaBaru, 2)]);
    }

    /** Tambah stok dan hitung ulang harga rata-rata bergerak (moving average). */
    public function tambahStok(float $qty, float $hargaBeli): void
    {
        $stokBaru = $this->stok + $qty;
        $hargaBaru = $stokBaru > 0
            ? (($this->stok * $this->harga_rata_rata) + ($qty * $hargaBeli)) / $stokBaru
            : $hargaBeli;

        $this->update(['stok' => $stokBaru, 'harga_rata_rata' => round($hargaBaru, 2)]);
    }
}
