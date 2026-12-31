<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kolom nota fiktif yang belum pernah dibuat (migration 152455 kosong).
        $money = fn (string $name) => fn (Blueprint $t) => $t->decimal($name, 15, 2)->default(0);

        $this->addMissing('nota_fiktifs', [
            'use_discount' => fn (Blueprint $t) => $t->boolean('use_discount')->default(false),
            'use_tax' => fn (Blueprint $t) => $t->boolean('use_tax')->default(false),
            'force_pph22' => fn (Blueprint $t) => $t->boolean('force_pph22')->default(false),
            'discount_type' => fn (Blueprint $t) => $t->string('discount_type', 20)->nullable(),
            'discount_value' => $money('discount_value'),
            'item_discount_total' => $money('item_discount_total'),
            'ppn_rate' => fn (Blueprint $t) => $t->decimal('ppn_rate', 5, 2)->default(0),
            'pph22_amount' => $money('pph22_amount'),
            'pph23_amount' => $money('pph23_amount'),
            'due_date' => fn (Blueprint $t) => $t->date('due_date')->nullable(),
        ]);

        $this->addMissing('nota_fiktif_items', [
            'discount_type' => fn (Blueprint $t) => $t->string('discount_type', 20)->nullable(),
            'discount_value' => $money('discount_value'),
            'item_discount' => $money('item_discount'),
            'pph_type' => fn (Blueprint $t) => $t->string('pph_type', 10)->default('none'),
        ]);

        // penjualans bisa sudah punya use_pph (migration sebelumnya gagal di tengah jalan).
        if (! Schema::hasColumn('penjualans', 'use_pph')) {
            Schema::table('penjualans', fn (Blueprint $t) => $t->boolean('use_pph')->default(false)->after('use_tax'));
            // Nota lama: PPN dan PPh dulu satu pilihan.
            DB::table('penjualans')->where('use_tax', true)->update(['use_pph' => true]);
        }

        // Nota fiktif lama belum pernah punya PPh, jadi tidak perlu diisi ulang.
        $this->addMissing('nota_fiktifs', [
            'use_pph' => fn (Blueprint $t) => $t->boolean('use_pph')->default(false),
        ]);
    }

    public function down(): void
    {
        $columns = [
            'penjualans' => ['use_pph'],
            'nota_fiktifs' => ['use_discount', 'use_tax', 'use_pph', 'force_pph22', 'discount_type', 'discount_value',
                'item_discount_total', 'ppn_rate', 'pph22_amount', 'pph23_amount', 'due_date'],
            'nota_fiktif_items' => ['discount_type', 'discount_value', 'item_discount', 'pph_type'],
        ];

        foreach ($columns as $table => $names) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn($names));
        }
    }

    private function addMissing(string $table, array $columns): void
    {
        foreach ($columns as $name => $definition) {
            if (! Schema::hasColumn($table, $name)) {
                Schema::table($table, fn (Blueprint $t) => $definition($t));
            }
        }
    }
};