<?php

use App\Support\Skema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_penjualan', function (Blueprint $t) {
            Skema::pk($t, 'id_detail_penjualan');
            Skema::ref($t, 'detail_penjualan', 1, 'id_penjualan', 'penjualan', 'id_penjualan');
            Skema::ref($t, 'detail_penjualan', 2, 'id_menu', 'menu', 'id_menu');
            $t->unsignedInteger('qty');
            // Snapshot: harga disimpan statis agar perubahan harga master tidak mengubah riwayat
            $t->decimal('harga_satuan', 15, 2);
            $t->decimal('subtotal', 15, 2);
            Skema::stempel($t);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_penjualan');
    }
};
