<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('working_station', function (Blueprint $table) {
            $table->enum('station_type', ['giling', 'kemas'])->default('giling')->after('job');
        });

        DB::table('working_station')
            ->where('job', 'like', '%kemas%')
            ->orWhere('name', 'like', '%kemas%')
            ->update(['station_type' => 'kemas']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('working_station', function (Blueprint $table) {
            $table->dropColumn('station_type');
        });
    }
};
