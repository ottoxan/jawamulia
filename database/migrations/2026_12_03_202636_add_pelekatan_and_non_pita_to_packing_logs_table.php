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
        Schema::table('packing_logs', function (Blueprint $table): void {
            $table->integer('pelekatan_qty')->default(0)->after('packed_qty');
            $table->integer('non_pita_qty')->default(0)->after('pelekatan_qty');
        });

        DB::table('packing_logs')
            ->where('packed_qty', '>', 0)
            ->update([
                'pelekatan_qty' => DB::raw('packed_qty'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('packing_logs', function (Blueprint $table): void {
            $table->dropColumn(['pelekatan_qty', 'non_pita_qty']);
        });
    }
};
