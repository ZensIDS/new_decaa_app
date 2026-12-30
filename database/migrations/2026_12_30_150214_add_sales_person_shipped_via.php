<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        foreach (['penjualans', 'nota_fiktifs'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('sales_person', 100)->nullable();
                $table->string('shipped_via', 100)->nullable();
            });
        }
    }

    public function down()
    {
        foreach (['penjualans', 'nota_fiktifs'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['sales_person', 'shipped_via']));
        }
    }
};