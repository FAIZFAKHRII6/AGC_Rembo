<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('konversi_satuan')) {
            Schema::create('konversi_satuan', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('bahan_baku_id');
                $table->string('nama_satuan', 50);
                $table->decimal('faktor', 14, 4)->default(1);
                $table->timestamps();

                $table->foreign('bahan_baku_id')->references('id_bahan_baku')->on('bahan_baku')->cascadeOnDelete();
            });
        }

        Schema::table('bahan_baku', function (Blueprint $table) {
            if (! Schema::hasColumn('bahan_baku', 'satuan_dasar')) {
                $table->string('satuan_dasar', 30)->nullable()->after('satuan');
            }
            if (! Schema::hasColumn('bahan_baku', 'harga_per_satuan_dasar')) {
                $table->decimal('harga_per_satuan_dasar', 14, 4)->default(0)->after('harga_rata_rata');
            }
        });

        Schema::table('resep', function (Blueprint $table) {
            if (! Schema::hasColumn('resep', 'konversi_satuan_id')) {
                $table->unsignedBigInteger('konversi_satuan_id')->nullable()->after('id_bahan_baku');
            }
        });

        Schema::table('detail_pembelian', function (Blueprint $table) {
            if (! Schema::hasColumn('detail_pembelian', 'konversi_satuan_id')) {
                $table->unsignedBigInteger('konversi_satuan_id')->nullable()->after('id_bahan_baku');
            }
        });

        foreach (['pembelian', 'penjualan', 'beban'] as $tabel) {
            if (Schema::hasTable($tabel)) {
                Schema::table($tabel, function (Blueprint $table) use ($tabel) {
                    if (! Schema::hasColumn($tabel, 'status')) {
                        $table->string('status', 20)->default('menunggu');
                    }
                    if (! Schema::hasColumn($tabel, 'diverifikasi_oleh')) {
                        $table->unsignedBigInteger('diverifikasi_oleh')->nullable();
                    }
                    if (! Schema::hasColumn($tabel, 'diverifikasi_pada')) {
                        $table->timestamp('diverifikasi_pada')->nullable();
                    }
                    if (! Schema::hasColumn($tabel, 'alasan_ditolak')) {
                        $table->text('alasan_ditolak')->nullable();
                    }
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['pembelian', 'penjualan', 'beban'] as $tabel) {
            if (Schema::hasTable($tabel)) {
                Schema::table($tabel, function (Blueprint $table) use ($tabel) {
                    foreach (['status', 'diverifikasi_oleh', 'diverifikasi_pada', 'alasan_ditolak'] as $col) {
                        if (Schema::hasColumn($tabel, $col)) {
                            $table->dropColumn($col);
                        }
                    }
                });
            }
        }

        if (Schema::hasColumn('detail_pembelian', 'konversi_satuan_id')) {
            Schema::table('detail_pembelian', fn (Blueprint $table) => $table->dropColumn('konversi_satuan_id'));
        }
        if (Schema::hasColumn('resep', 'konversi_satuan_id')) {
            Schema::table('resep', fn (Blueprint $table) => $table->dropColumn('konversi_satuan_id'));
        }
        Schema::table('bahan_baku', function (Blueprint $table) {
            foreach (['satuan_dasar', 'harga_per_satuan_dasar'] as $col) {
                if (Schema::hasColumn('bahan_baku', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        Schema::dropIfExists('konversi_satuan');
    }
};
