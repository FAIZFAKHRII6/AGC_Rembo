<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JurnalPenjualan extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'jurnal_umum_penjualan';

    protected $fillable = ['id_penjualan', 'kode_akun', 'debit', 'kredit'];
}
