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
        Schema::table('product_transaction', function (Blueprint $table): void {
            $table->enum('stock_type', ['good', 'rejected'])->default('good')->after('product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_transaction', function (Blueprint $table): void {
            $table->dropColumn('stock_type');
        });
    }
};
