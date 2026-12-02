<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JurnalBeban extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'jurnal_umum_beban';

    protected $fillable = ['id_beban', 'kode_akun', 'debit', 'kredit'];

    public function akun()
    {
        return $this->belongsTo(Coa::class, 'kode_akun', 'kode_akun');
    }
}
