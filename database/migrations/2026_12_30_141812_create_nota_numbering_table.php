<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('penjualans', function (Blueprint $table) {
            $table->string('nota_type', 20)->nullable()->after('code');
        });

        // Satu urutan per seri per tahun, untuk semua outlet.
        Schema::create('nota_counters', function (Blueprint $table) {
            $table->id();
            $table->string('series', 10);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['series', 'year']);
        });

        // Riwayat nomor. series/year/number kosong untuk nomor lama (INV000001).
        Schema::create('nota_numbers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('penjualan_id')->index();
            $table->string('nota_type', 20)->nullable();
            $table->string('series', 10)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->unsignedInteger('number')->nullable();
            $table->string('code', 50);
            $table->string('status', 15)->default('aktif');
            $table->unsignedBigInteger('issued_by')->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
            $table->unique(['series', 'year', 'number']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('nota_numbers');
        Schema::dropIfExists('nota_counters');
        Schema::table('penjualans', fn (Blueprint $table) => $table->dropColumn('nota_type'));
    }
};