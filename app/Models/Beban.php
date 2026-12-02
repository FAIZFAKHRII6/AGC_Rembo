<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Beban extends Model
{
    protected $table = 'beban';
    protected $primaryKey = 'id_beban';

    protected $fillable = ['id_user', 'tanggal_beban', 'nama_beban', 'total'];

    protected $casts = ['tanggal_beban' => 'date', 'total' => 'float'];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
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

    /** Catat beban operasional + jurnal Akun Beban (D) / Kas (K). */
    public static function catat(array $data, User $user, ?self $lama = null): self
    {
        return DB::transaction(function () use ($data, $user, $lama) {
            $atribut = [
                'tanggal_beban' => $data['tanggal_beban'],
                'nama_beban' => $data['nama_beban'],
                'total' => $data['total'],
            ];

            if ($lama) {
                $lama->update($atribut);
                $lama->jurnal()->delete();
                $beban = $lama;
            } else {
                $beban = self::create($atribut + ['id_user' => $user->id_user]);
            }

            JurnalBeban::create(['id_beban' => $beban->id_beban, 'kode_akun' => $data['kode_akun'], 'debit' => $data['total'], 'kredit' => 0]);
            JurnalBeban::create(['id_beban' => $beban->id_beban, 'kode_akun' => Coa::KAS, 'debit' => 0, 'kredit' => $data['total']]);

            return $beban;
        });
    }
}
