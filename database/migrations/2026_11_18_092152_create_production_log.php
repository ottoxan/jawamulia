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
        Schema::create('production_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('station_id')->constrained('working_station')->cascadeOnDelete();
            $table->foreignId('output_product_id')->constrained('products')->cascadeOnDelete();
            $table->integer('tobacco_used');
            $table->integer('product_used');
            $table->integer('produced_qty');
            $table->integer('rejected_qty');
            $table->date('production_date');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_log');
    }
};
