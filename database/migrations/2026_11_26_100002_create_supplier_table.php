<?php

use App\Support\Skema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier', function (Blueprint $t) {
            Skema::pk($t, 'id_supplier');
            $t->string('nama_supplier', 100)->unique('nama_supplier');
            $t->string('no_hp', 15);
            $t->text('alamat')->nullable();
            Skema::stempel($t);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier');
    }
};
