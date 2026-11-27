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
        Schema::create('packing_days', function (Blueprint $table) {
            $table->id();
            $table->date('packing_date')->unique();
            $table->foreignId('input_product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('output_product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('sticks_per_pack')->default(12);
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('packing_days');
    }
};
