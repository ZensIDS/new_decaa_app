<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('penjualan_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('penjualan_id')->index();
            $table->date('paid_at');
            $table->decimal('amount', 15, 2);
            $table->unsignedBigInteger('payment_method_id')->nullable();
            $table->string('payment_method_name')->nullable();
            $table->string('reference')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });

        // Nota tempo yang sudah punya DP sebelum tabel ini ada.
        \Illuminate\Support\Facades\DB::statement("
            INSERT INTO penjualan_payments (penjualan_id, paid_at, amount, payment_method_id, payment_method_name, reference, user_id, created_at, updated_at)
            SELECT id, DATE(created_at), paid_amount, payment_method_id, payment_method_name, payment_reference, kasir_id, created_at, created_at
            FROM penjualans
            WHERE payment_status <> 'lunas' AND paid_amount > 0 AND deleted_at IS NULL
        ");
    }

    public function down()
    {
        Schema::dropIfExists('penjualan_payments');
    }
};