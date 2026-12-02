<?php

use App\Support\Skema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_pembelian', function (Blueprint $t) {
            Skema::pk($t, 'id_detail_pembelian');
            Skema::ref($t, 'detail_pembelian', 1, 'id_pembelian', 'pembelian', 'id_pembelian');
            Skema::ref($t, 'detail_pembelian', 2, 'id_bahan_baku', 'bahan_baku', 'id_bahan_baku');
            $t->decimal('qty', 12, 3);
            $t->decimal('harga_beli', 15, 2);
            $t->decimal('subtotal', 15, 2);
            Skema::stempel($t);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pembelian');
    }
};
