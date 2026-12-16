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
        Schema::create('production_payouts', function (Blueprint $table) {
            $table->id();
            $table->string('source_type');
            $table->foreignId('production_day_id')->nullable()->constrained('production_days')->nullOnDelete();
            $table->foreignId('packing_day_id')->nullable()->constrained('packing_days')->nullOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('station_id')->nullable()->constrained('working_station')->nullOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->date('work_date');
            $table->unsignedInteger('produced_qty');
            $table->decimal('rate', 12, 2);
            $table->decimal('total_amount', 14, 2);
            $table->string('status')->default('unpaid');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['work_date', 'source_type']);
            $table->index(['employee_id', 'work_date']);
            $table->index('status');
            $table->unique(['production_day_id', 'employee_id'], 'production_payouts_prod_day_emp_unique');
            $table->unique(['packing_day_id', 'employee_id'], 'production_payouts_pack_day_emp_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_payouts');
    }
};
