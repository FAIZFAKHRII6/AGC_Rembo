<?php

use App\Support\Skema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelanggan', function (Blueprint $t) {
            Skema::pk($t, 'id_pelanggan');
            $t->string('nama_pelanggan', 100);
            $t->string('no_hp', 15)->nullable();
            $t->text('alamat')->nullable();
            Skema::stempel($t);
            $t->index('nama_pelanggan', 'idx_pelanggan_nama');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelanggan');
    }
};
