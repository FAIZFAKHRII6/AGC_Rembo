<?php

use App\Support\Skema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beban', function (Blueprint $t) {
            Skema::pk($t, 'id_beban');
            Skema::ref($t, 'beban', 1, 'id_user', 'users', 'id_user');
            $t->date('tanggal_beban');
            $t->string('nama_beban', 150);
            $t->decimal('total', 15, 2);
            Skema::stempel($t);
            $t->index('tanggal_beban', 'idx_tgl_beban');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beban');
    }
};
