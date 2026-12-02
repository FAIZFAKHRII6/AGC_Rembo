<?php

use App\Support\Skema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jurnal_umum_beban', function (Blueprint $t) {
            Skema::pk($t, 'id');
            Skema::ref($t, 'jurnal_umum_beban', 1, 'id_beban', 'beban', 'id_beban');
            Skema::refAkun($t, 'jurnal_umum_beban', 2);
            $t->decimal('debit', 15, 2)->default(0);
            $t->decimal('kredit', 15, 2)->default(0);
            $t->timestamp('created_at')->nullable()->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jurnal_umum_beban');
    }
};
