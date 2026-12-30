<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $sale = ['item_discount_total', 'nota_discount_total', 'dpp', 'ppn_amount', 'pph22_amount', 'pph23_amount'];
    private array $item = ['voucher_discount', 'item_discount', 'nota_discount', 'dpp', 'ppn_amount', 'pph_amount'];

    public function up()
    {
        Schema::table('penjualans', function (Blueprint $table) {
            $table->boolean('use_tax')->default(false);
            $table->string('nota_discount_type', 20)->nullable();
            $table->decimal('nota_discount_value', 15, 2)->default(0);
            $table->decimal('ppn_rate', 5, 2)->default(0);
            foreach ($this->sale as $column) {
                $table->decimal($column, 15, 2)->default(0);
            }
        });

        Schema::table('penjualan_items', function (Blueprint $table) {
            $table->string('pph_type', 10)->default('none');
            $table->decimal('pph_rate', 5, 2)->default(0);
            foreach ($this->item as $column) {
                $table->decimal($column, 15, 2)->default(0);
            }
        });
    }

    public function down()
    {
        Schema::table('penjualans', function (Blueprint $table) {
            $table->dropColumn(array_merge(['use_tax', 'nota_discount_type', 'nota_discount_value', 'ppn_rate'], $this->sale));
        });
        Schema::table('penjualan_items', function (Blueprint $table) {
            $table->dropColumn(array_merge(['pph_type', 'pph_rate'], $this->item));
        });
    }
};