<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('beban', 'kode_akun')) {
            Schema::table('beban', function (Blueprint $table) {
                $table->char('kode_akun', 4)->nullable()->after('tanggal_beban');
            });
        }

        // Isi data lama dari baris debit jurnal_umum_beban
        $baris = DB::table('jurnal_umum_beban')->where('debit', '>', 0)->get(['id_beban', 'kode_akun']);
        foreach ($baris as $b) {
            DB::table('beban')->where('id_beban', $b->id_beban)->whereNull('kode_akun')->update(['kode_akun' => $b->kode_akun]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('beban', 'kode_akun')) {
            Schema::table('beban', fn (Blueprint $table) => $table->dropColumn('kode_akun'));
        }
    }
};
