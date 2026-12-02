<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coa extends Model
{
    protected $table = 'coa';
    protected $primaryKey = 'kode_akun';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = ['kode_akun', 'nama_akun', 'kategori', 'saldo_normal', 'saldo_awal', 'aktif'];

    protected $casts = ['saldo_awal' => 'float', 'aktif' => 'boolean'];

    // Kode akun yang dipakai jurnal otomatis
    public const KAS = '1101';
    public const BANK_QRIS = '1102';
    public const SALDO_PLATFORM = '1103';
    public const PERSEDIAAN = '1301';
    public const PENDAPATAN = '4101';
    public const POTONGAN_PENJUALAN = '4102';
    public const HPP = '5101';
    public const KOMISI_PLATFORM = '6101';

    /** Kategori → [awalan kode, saldo normal bawaan]. Beban memakai awalan 5 atau 6. */
    public const PANDUAN = [
        'Aset' => [['1'], 'Debit'],
        'Kewajiban' => [['2'], 'Kredit'],
        'Ekuitas' => [['3'], 'Kredit'],
        'Pendapatan' => [['4'], 'Kredit'],
        'Beban' => [['5', '6'], 'Debit'],
    ];

    /** Saldo normal menurut aturan akuntansi: Aset & Beban → Debit; Liabilitas, Ekuitas & Pendapatan → Kredit. */
    public static function saldoNormalUntuk(string $kategori): string
    {
        return self::PANDUAN[$kategori][1];
    }

    public function scopeAkunBebanOperasional($query)
    {
        return $query->where('kategori', 'Beban')
            ->where('aktif', true)
            ->whereNotIn('kode_akun', [self::HPP, self::KOMISI_PLATFORM]);
    }

    /** Nama kategori yang ditampilkan (Kewajiban → Liabilitas, sesuai desain). */
    public function getLabelKategoriAttribute(): string
    {
        return $this->kategori === 'Kewajiban' ? 'Liabilitas' : $this->kategori;
    }

    /** Saldo akhir dari total mutasi debit/kredit akun ini. */
    public function hitungSaldo(float $debit, float $kredit): float
    {
        return $this->saldo_awal + ($this->saldo_normal === 'Debit' ? $debit - $kredit : $kredit - $debit);
    }
}
