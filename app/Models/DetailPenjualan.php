<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPenjualan extends Model
{
    protected $table = 'detail_penjualan';
    protected $primaryKey = 'id_detail_penjualan';

    protected $fillable = ['id_penjualan', 'id_menu', 'qty', 'harga_satuan', 'subtotal'];

    public function menu()
    {
        return $this->belongsTo(Menu::class, 'id_menu');
    }
}
