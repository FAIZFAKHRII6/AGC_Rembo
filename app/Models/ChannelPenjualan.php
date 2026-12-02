<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChannelPenjualan extends Model
{
    public const DI_TEMPAT = 'Di Tempat';

    protected $table = 'channel_penjualan';
    protected $primaryKey = 'id_channel';

    protected $fillable = ['nama_channel', 'status', 'persen_komisi'];

    protected $casts = ['persen_komisi' => 'float'];

    public function penjualan()
    {
        return $this->hasMany(Penjualan::class, 'id_channel');
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'Aktif');
    }

    public function scopeOnline($query)
    {
        return $query->where('nama_channel', '!=', self::DI_TEMPAT);
    }

    public function isDiTempat(): bool
    {
        return $this->nama_channel === self::DI_TEMPAT;
    }
}
