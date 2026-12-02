<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JurnalPembelian extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'jurnal_umum_pembelian';

    protected $fillable = ['id_pembelian', 'kode_akun', 'debit', 'kredit'];
}
