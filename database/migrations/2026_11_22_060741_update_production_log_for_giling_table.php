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
            $table->foreignId('production_day_id')
                ->nullable()
                ->after('id')
                ->constrained('production_days')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('batch_number')->default(1)->after('station_id');
            $table->decimal('tobacco_used', 8, 2)->change();
            $table->dropColumn('product_used');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('production_log', function (Blueprint $table) {
            $table->dropConstrainedForeignId('production_day_id');
            $table->dropColumn('batch_number');
            $table->integer('tobacco_used')->change();
            $table->integer('product_used')->default(0)->after('tobacco_used');
        });
    }
};
