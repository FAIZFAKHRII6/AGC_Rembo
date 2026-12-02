<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $table = 'menu';
    protected $primaryKey = 'id_menu';

    protected $fillable = ['nama_menu', 'kategori_menu', 'harga_jual', 'status'];

    protected $casts = ['harga_jual' => 'float'];

    public function scopeTersedia($query)
    {
        return $query->where('status', 'Tersedia');
    }

    public function resep()
    {
        return $this->hasMany(Resep::class, 'id_menu');
    }
}
