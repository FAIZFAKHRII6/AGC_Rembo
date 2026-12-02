<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;

/**
 * Pembantu migration agar skema sama persis dengan rembokas_db:
 * ID BIGINT bertanda, kolom waktu otomatis, foreign key bernama <tabel>_ibfk_<n> dengan indeks bernama kolomnya.
 */
class Skema
{
    /** id BIGINT signed AUTO_INCREMENT primary key. */
    public static function pk(Blueprint $t, string $kolom): void
    {
        $t->bigInteger($kolom, true);
    }

    /** created_at & updated_at berisi waktu sekarang; updated_at ikut berubah saat baris diubah. */
    public static function stempel(Blueprint $t): void
    {
        $t->timestamp('created_at')->nullable()->useCurrent();
        $t->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
    }

    /**
     * Kolom foreign key BIGINT signed + constraint ON DELETE RESTRICT.
     *
     * @param  bool  $indeks  false bila kolom sudah tercakup indeks unik gabungan pada tabel yang sama
     */
    public static function ref(Blueprint $t, string $tabel, int $urut, string $kolom, string $tabelRef, string $kolomRef,
        bool $boleh_kosong = false, bool $indeks = true): void
    {
        $c = $t->bigInteger($kolom);
        if ($boleh_kosong) {
            $c->nullable();
        }
        if ($indeks) {
            $t->index($kolom, $kolom);
        }
        $t->foreign($kolom, "{$tabel}_ibfk_{$urut}")->references($kolomRef)->on($tabelRef)->restrictOnDelete();
    }

    /** FK ke coa.kode_akun (CHAR(4)). */
    public static function refAkun(Blueprint $t, string $tabel, int $urut): void
    {
        $t->char('kode_akun', 4);
        $t->index('kode_akun', 'kode_akun');
        $t->foreign('kode_akun', "{$tabel}_ibfk_{$urut}")->references('kode_akun')->on('coa')->restrictOnDelete();
    }
}
