<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $table = 'supplier';
    protected $primaryKey = 'id_supplier';

    protected $fillable = ['nama_supplier', 'no_hp', 'alamat'];

    public function pembelian()
    {
        return $this->hasMany(Pembelian::class, 'id_supplier');
    }
}
