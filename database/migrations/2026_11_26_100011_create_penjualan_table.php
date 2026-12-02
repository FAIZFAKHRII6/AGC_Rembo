<?php

use App\Support\Skema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penjualan', function (Blueprint $t) {
            Skema::pk($t, 'id_penjualan');
            $t->string('no_nota', 20)->unique('no_nota');
            Skema::ref($t, 'penjualan', 1, 'id_user', 'users', 'id_user');
            Skema::ref($t, 'penjualan', 2, 'id_pelanggan', 'pelanggan', 'id_pelanggan', boleh_kosong: true);
            Skema::ref($t, 'penjualan', 3, 'id_channel', 'channel_penjualan', 'id_channel', indeks: false); // tercakup uk_channel_pesanan
            $t->dateTime('tanggal_penjualan');
            $t->enum('metode_pembayaran', ['Tunai', 'QRIS', 'Saldo Platform']);
            $t->decimal('komisi', 15, 2)->default(0);
            $t->decimal('diskon', 15, 2)->default(0);
            $t->decimal('total_penjualan', 15, 2);
            $t->string('no_pesanan_channel', 50)->nullable();
            $t->string('bukti_path')->nullable();
            $t->text('ocr_teks')->nullable();
            Skema::stempel($t);
            $t->unique(['id_channel', 'no_pesanan_channel'], 'uk_channel_pesanan');
            $t->index('tanggal_penjualan', 'idx_tgl_jual');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penjualan');
    }
};
