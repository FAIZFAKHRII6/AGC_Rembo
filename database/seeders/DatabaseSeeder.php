<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data awal RemboKas: isi seeders/data_awal.sql (diambil dari rembokas_db.sql),
 * termasuk akun contoh (owner / rina, password123), master data, dan transaksi contoh.
 * Hanya dijalankan bila tabel users masih kosong.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('users')->exists()) {
            $this->command?->info('Data sudah ada, seeder dilewati.');

            return;
        }

        DB::unprepared(file_get_contents(__DIR__ . '/data_awal.sql'));
    }
}
