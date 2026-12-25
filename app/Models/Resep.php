<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Resep extends Model
{
    protected $table = 'resep';
    protected $primaryKey = 'id_resep';

    protected $fillable = ['id_menu', 'id_bahan_baku', 'konversi_satuan_id', 'jumlah_input', 'jumlah_pakai'];

    protected $casts = ['jumlah_pakai' => 'float'];

    public function menu()
    {
        return $this->belongsTo(Menu::class, 'id_menu');
    }

    public function bahanBaku()
    {
        return $this->belongsTo(BahanBaku::class, 'id_bahan_baku');
    }

    public function konversi()
    {
        return $this->belongsTo(KonversiSatuan::class, 'konversi_satuan_id');
    }
}
