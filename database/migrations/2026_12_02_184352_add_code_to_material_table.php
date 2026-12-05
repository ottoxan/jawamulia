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
        Schema::table('material', function (Blueprint $table): void {
            $table->string('code')->nullable()->after('id');
        });

        $counters = [
            'baku' => 0,
            'penolong' => 0,
        ];

        $materials = DB::table('material')->orderBy('id')->get(['id', 'material_type']);

        foreach ($materials as $material) {
            $type = $material->material_type === 'penolong' ? 'penolong' : 'baku';
            $counters[$type]++;
            $prefix = $type === 'penolong' ? 'BP' : 'BB';
            $code = sprintf('%s-%03d', $prefix, $counters[$type]);

            DB::table('material')
                ->where('id', $material->id)
                ->update(['code' => $code]);
        }

        Schema::table('material', function (Blueprint $table): void {
            $table->string('code')->nullable(false)->unique()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('material', function (Blueprint $table): void {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
