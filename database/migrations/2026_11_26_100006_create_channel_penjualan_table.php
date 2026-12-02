<?php

use App\Support\Skema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channel_penjualan', function (Blueprint $t) {
            Skema::pk($t, 'id_channel');
            $t->string('nama_channel', 50)->unique('nama_channel');
            $t->enum('status', ['Aktif', 'NonAktif'])->default('Aktif');
            $t->decimal('persen_komisi', 5, 2)->default(0);
            Skema::stempel($t);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channel_penjualan');
    }
};
