<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailPembelian extends Model
{
    protected $table = 'detail_pembelian';
    protected $primaryKey = 'id_detail_pembelian';

    protected $fillable = ['id_pembelian', 'id_bahan_baku', 'konversi_satuan_id', 'qty', 'harga_beli', 'subtotal'];

    public function bahanBaku()
    {
        return $this->belongsTo(BahanBaku::class, 'id_bahan_baku');
    }

    public function konversi()
    {
        return $this->belongsTo(KonversiSatuan::class, 'konversi_satuan_id');
    }
}
