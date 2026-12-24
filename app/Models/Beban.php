<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Beban extends Model
{
    protected $table = 'beban';
    protected $primaryKey = 'id_beban';

    protected $fillable = [
        'id_user', 'tanggal_beban', 'kode_akun', 'nama_beban', 'total',
        'status', 'diverifikasi_oleh', 'diverifikasi_pada', 'alasan_ditolak',
    ];

    protected $casts = [
        'tanggal_beban' => 'date',
        'diverifikasi_pada' => 'datetime',
        'total' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function verifikator()
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh', 'id_user');
    }

    public function akun()
    {
        return $this->belongsTo(Coa::class, 'kode_akun', 'kode_akun');
    }

    public function jurnal()
    {
        return $this->hasMany(JurnalBeban::class, 'id_beban');
    }

    /** Baris jurnal sisi debit = akun beban yang dipilih. */
    public function jurnalDebit()
    {
        return $this->hasOne(JurnalBeban::class, 'id_beban')->where('debit', '>', 0);
    }

    /** Catat beban operasional dengan status menunggu verifikasi Owner. */
    public static function catat(array $data, User $user): self
    {
        return self::create([
            'tanggal_beban' => $data['tanggal_beban'],
            'kode_akun' => $data['kode_akun'],
            'nama_beban' => $data['nama_beban'],
            'total' => $data['total'],
            'id_user' => $user->id_user,
            'status' => 'menunggu',
        ]);
    }

    /** Buat jurnal Akun Beban (D) / Kas (K) saat disetujui Owner. */
    public function posting(): void
    {
        JurnalBeban::create([
            'id_beban' => $this->id_beban,
            'kode_akun' => $this->kode_akun,
            'debit' => $this->total,
            'kredit' => 0,
        ]);
        JurnalBeban::create([
            'id_beban' => $this->id_beban,
            'kode_akun' => Coa::KAS,
            'debit' => 0,
            'kredit' => $this->total,
        ]);
    }

    /** Batalkan efek beban yang sudah ter-posting: hapus jurnalnya. */
    public static function batalkanEfek(self $nota): void
    {
        JurnalBeban::where('id_beban', $nota->id_beban)->delete();
    }
}
