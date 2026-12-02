<?php

use App\Support\Skema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemakaian_bahan', function (Blueprint $t) {
            Skema::pk($t, 'id_pemakaian');
            Skema::ref($t, 'pemakaian_bahan', 1, 'id_penjualan', 'penjualan', 'id_penjualan');
            Skema::ref($t, 'pemakaian_bahan', 2, 'id_bahan_baku', 'bahan_baku', 'id_bahan_baku');
            $t->decimal('jumlah_pakai', 12, 3);
            $t->decimal('harga_pokok', 15, 2);
            $t->decimal('subtotal', 15, 2);
            Skema::stempel($t);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemakaian_bahan');
    }
};
