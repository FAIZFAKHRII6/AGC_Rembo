<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('resep', 'jumlah_input')) {
            Schema::table('resep', function (Blueprint $table) {
                $table->decimal('jumlah_input', 14, 4)->nullable()->after('jumlah_pakai');
            });
        }

        $peta = [
            'kg' => ['nama' => 'gram', 'faktor' => 0.001],
            'liter' => ['nama' => 'ml', 'faktor' => 0.001],
            'gram' => ['nama' => 'kg', 'faktor' => 1000],
            'ml' => ['nama' => 'liter', 'faktor' => 1000],
        ];

        $bahans = DB::table('bahan_baku')->get(['id_bahan_baku', 'satuan']);
        foreach ($bahans as $b) {
            $s = strtolower(trim((string) $b->satuan));
            if (! isset($peta[$s])) {
                continue;
            }
            $k = $peta[$s];
            $ada = DB::table('konversi_satuan')
                ->where('bahan_baku_id', $b->id_bahan_baku)
                ->where('nama_satuan', $k['nama'])
                ->exists();
            if (! $ada) {
                DB::table('konversi_satuan')->insert([
                    'bahan_baku_id' => $b->id_bahan_baku,
                    'nama_satuan' => $k['nama'],
                    'faktor' => $k['faktor'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('resep', 'jumlah_input')) {
            Schema::table('resep', fn (Blueprint $table) => $table->dropColumn('jumlah_input'));
        }
    }
};
