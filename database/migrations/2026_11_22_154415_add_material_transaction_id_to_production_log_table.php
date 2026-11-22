<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('production_log', function (Blueprint $table) {
            $table->foreignId('material_transaction_id')
                ->nullable()
                ->after('output_product_id')
                ->constrained('material_transaction')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('production_log', function (Blueprint $table) {
            $table->dropConstrainedForeignId('material_transaction_id');
        });
    }
};
