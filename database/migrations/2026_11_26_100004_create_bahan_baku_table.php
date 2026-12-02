<?php

use App\Support\Skema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bahan_baku', function (Blueprint $t) {
            Skema::pk($t, 'id_bahan_baku');
            $t->string('nama_bahan_baku', 100)->unique('nama_bahan_baku');
            $t->enum('satuan', ['kg', 'gram', 'liter', 'ml', 'pcs']);
            $t->decimal('stok', 12, 3)->default(0);
            $t->decimal('stok_minimum', 12, 3)->default(0);
            $t->decimal('harga_rata_rata', 15, 2)->default(0);
            Skema::stempel($t);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bahan_baku');
    }
};
