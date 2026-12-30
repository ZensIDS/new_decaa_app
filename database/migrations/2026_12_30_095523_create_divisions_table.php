<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['outlet_id', 'is_active']);
        });

        Schema::create('division_user', function (Blueprint $table) {
            $table->foreignId('division_id')->constrained('divisions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['division_id', 'user_id']);
        });

        Schema::table('penjualans', function (Blueprint $table) {
            $table->foreignId('division_id')->nullable()->after('outlet_id')
                ->constrained('divisions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('penjualans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('division_id');
        });
        Schema::dropIfExists('division_user');
        Schema::dropIfExists('divisions');
    }
};