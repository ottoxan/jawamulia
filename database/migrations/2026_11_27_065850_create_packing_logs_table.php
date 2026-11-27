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
        Schema::create('packing_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('packing_day_id')->constrained('packing_days')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('station_id')->constrained('working_station')->cascadeOnDelete();
            $table->unsignedTinyInteger('batch_number')->default(1);
            $table->foreignId('input_product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('output_product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('input_product_transaction_id')
                ->nullable()
                ->constrained('product_transaction')
                ->nullOnDelete();
            $table->integer('product_used');
            $table->integer('packed_qty')->default(0);
            $table->integer('rejected_qty')->default(0);
            $table->date('packing_date');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('packing_logs');
    }
};
