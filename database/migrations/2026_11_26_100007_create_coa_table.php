<?php

use App\Support\Skema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coa', function (Blueprint $t) {
            $t->char('kode_akun', 4)->primary();
            $t->string('nama_akun', 100);
            $t->enum('kategori', ['Aset', 'Kewajiban', 'Ekuitas', 'Pendapatan', 'Beban']);
            $t->enum('saldo_normal', ['Debit', 'Kredit']);
            $t->decimal('saldo_awal', 15, 2)->default(0);
            $t->boolean('aktif')->default(true); // akun nonaktif tidak muncul di pilihan beban
            Skema::stempel($t);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coa');
    }
};
