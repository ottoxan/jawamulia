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
        Schema::table('production_standards', function (Blueprint $table): void {
            $table->renameColumn('min_output_per_kg', 'min');
            $table->renameColumn('max_output_per_kg', 'max');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('production_standards', function (Blueprint $table): void {
            $table->renameColumn('min', 'min_output_per_kg');
            $table->renameColumn('max', 'max_output_per_kg');
        });
    }
};
