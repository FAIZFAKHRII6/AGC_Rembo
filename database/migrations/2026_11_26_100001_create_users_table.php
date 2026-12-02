<?php

use App\Support\Skema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            Skema::pk($t, 'id_user');
            $t->string('username', 50)->unique('username');
            $t->string('name', 100);
            $t->string('email', 100)->unique('email');
            $t->string('password');
            $t->enum('role', ['owner', 'kasir'])->default('kasir');
            // Menunggu = mendaftar mandiri, belum disetujui Owner
            $t->enum('status', ['Aktif', 'NonAktif', 'Menunggu'])->default('Aktif');
            $t->unsignedTinyInteger('gagal_login')->default(0);
            $t->timestamp('terkunci_pada')->nullable();
            $t->rememberToken();
            Skema::stempel($t);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
