<?php

use App\Support\Skema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu', function (Blueprint $t) {
            Skema::pk($t, 'id_menu');
            $t->string('nama_menu', 100)->unique('nama_menu');
            $t->enum('kategori_menu', ['Makanan', 'Minuman', 'Tambahan']);
            $t->decimal('harga_jual', 15, 2);
            $t->enum('status', ['Tersedia', 'Habis'])->default('Tersedia');
            Skema::stempel($t);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu');
    }
};
