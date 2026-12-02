<?php

use App\Support\Skema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembelian', function (Blueprint $t) {
            Skema::pk($t, 'id_pembelian');
            $t->string('no_nota', 50);
            $t->date('tanggal_pembelian');
            $t->decimal('total_pembelian', 15, 2);
            Skema::ref($t, 'pembelian', 1, 'id_supplier', 'supplier', 'id_supplier', indeks: false); // tercakup uk_supplier_nota
            Skema::ref($t, 'pembelian', 2, 'id_user', 'users', 'id_user');
            Skema::stempel($t);
            $t->unique(['id_supplier', 'no_nota'], 'uk_supplier_nota');
            $t->index('tanggal_pembelian', 'idx_tgl_beli');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembelian');
    }
};
