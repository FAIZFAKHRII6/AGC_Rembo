<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KonversiSatuan extends Model
{
    protected $table = 'konversi_satuan';

    protected $fillable = [
        'bahan_baku_id',
        'nama_satuan',
        'faktor',
    ];

    protected $casts = [
        'faktor' => 'float',
    ];

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id', 'id_bahan_baku');
    }
}
