<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('nota_fiktifs', function (Blueprint $table) {
            $table->string('nota_type', 20)->nullable()->after('code');
            $table->string('customer_alamat', 500)->nullable()->after('customer_nama');
            $table->string('customer_telp', 50)->nullable()->after('customer_alamat');
        });
    }

    public function down()
    {
        Schema::table('nota_fiktifs', fn (Blueprint $table) => $table->dropColumn(['nota_type', 'customer_alamat', 'customer_telp']));
    }
};