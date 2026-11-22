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
        Schema::create('production_day_working_station', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_day_id')->constrained('production_days')->cascadeOnDelete();
            $table->foreignId('working_station_id')->constrained('working_station')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['production_day_id', 'working_station_id'], 'prod_day_station_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_day_working_station');
    }
};
