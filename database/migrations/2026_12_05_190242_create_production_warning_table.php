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
        Schema::create('production_warning', function (Blueprint $table): void {
            $table->id();
            $table->enum('source_type', ['giling', 'kemas']);
            $table->foreignId('production_day_id')
                ->nullable()
                ->constrained('production_days')
                ->cascadeOnDelete();
            $table->foreignId('production_log_id')
                ->nullable()
                ->constrained('production_log')
                ->cascadeOnDelete();
            $table->foreignId('packing_day_id')
                ->nullable()
                ->constrained('packing_days')
                ->cascadeOnDelete();
            $table->foreignId('packing_log_id')
                ->nullable()
                ->constrained('packing_logs')
                ->cascadeOnDelete();
            $table->foreignId('employee_id')
                ->nullable()
                ->constrained('employees')
                ->nullOnDelete();
            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->nullOnDelete();
            $table->enum('deviation_type', ['below_min', 'above_max', 'shortage']);
            $table->decimal('material_used', 12, 2)->default(0);
            $table->integer('actual_output')->default(0);
            $table->integer('expected_min')->default(0);
            $table->integer('expected_max')->default(0);
            $table->integer('diff')->default(0);
            $table->enum('status', ['open', 'resolved'])->default('open');
            $table->text('message');
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['source_type', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_warning');
    }
};
