<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PemakaianBahan extends Model
{
    protected $table = 'pemakaian_bahan';
    protected $primaryKey = 'id_pemakaian';

    protected $fillable = ['id_penjualan', 'id_bahan_baku', 'jumlah_pakai', 'harga_pokok', 'subtotal'];

    public function bahanBaku()
    {
        return $this->belongsTo(BahanBaku::class, 'id_bahan_baku');
    }
}
