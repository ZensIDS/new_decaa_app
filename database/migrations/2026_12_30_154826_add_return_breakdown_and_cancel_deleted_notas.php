<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $columns = ['discount', 'dpp', 'ppn_amount', 'pph_amount'];

    public function up()
    {
        Schema::table('refund_penjualan_items', function (Blueprint $table) {
            foreach ($this->columns as $column) {
                $table->decimal($column, 15, 2)->default(0);
            }
        });

        // Nota yang sudah terhapus sebelum revisi ini ikut ditandai DIBATALKAN.
        DB::table('nota_numbers')
            ->where('status', 'aktif')
            ->whereIn('penjualan_id', DB::table('penjualans')->whereNotNull('deleted_at')->select('id'))
            ->update([
                'status' => 'dibatalkan',
                'cancelled_at' => now(),
                'cancel_reason' => 'Penjualan dihapus',
                'updated_at' => now(),
            ]);
    }

    public function down()
    {
        Schema::table('refund_penjualan_items', fn (Blueprint $table) => $table->dropColumn($this->columns));
    }
};