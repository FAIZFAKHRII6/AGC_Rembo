<?php

use App\Support\Skema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resep', function (Blueprint $t) {
            Skema::pk($t, 'id_resep');
            Skema::ref($t, 'resep', 1, 'id_menu', 'menu', 'id_menu', indeks: false); // tercakup uk_menu_bahan
            Skema::ref($t, 'resep', 2, 'id_bahan_baku', 'bahan_baku', 'id_bahan_baku');
            $t->decimal('jumlah_pakai', 12, 3);
            Skema::stempel($t);
            $t->unique(['id_menu', 'id_bahan_baku'], 'uk_menu_bahan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resep');
    }
};
