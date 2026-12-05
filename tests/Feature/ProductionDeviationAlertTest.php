<?php

use App\Models\Employee;
use App\Models\Material;
use App\Models\PackingDay;
use App\Models\PackingLog;
use App\Models\Product;
use App\Models\ProductionDay;
use App\Models\ProductionLog;
use App\Models\ProductionStandards;
use App\Models\ProductionWarning;
use App\Models\User;
use App\Models\WorkingStation;
use App\Services\ProductionDeviationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function makeProductionDeviationFixture(): array
{
    $user = User::factory()->create();
    $station = WorkingStation::create([
        'name' => 'Meja Giling Test',
        'job' => 'Pelinting',
        'station_type' => 'giling',
        'max_employees' => 10,
    ]);
    $employee = Employee::create([
        'user_id' => $user->id,
        'name' => 'Siti Aminah',
        'gender' => 'perempuan',
        'dob' => '1995-01-01',
        'job' => 'Pelinting',
        'station_id' => $station->id,
    ]);
    $material = Material::create([
        'code' => 'BB-001',
        'name' => 'Tembakau Kasturi',
        'material_type' => 'baku',
        'unit' => 'kg',
    ]);
    $product = Product::create([
        'code' => 'PRD-SF-001',
        'name' => 'Rokok Batangan SKT Reguler',
        'unit' => 'batang',
        'product_type' => 'semi-finished',
        'status' => 'active',
    ]);

    ProductionStandards::create([
        'product_id' => $product->id,
        'min' => 590,
        'max' => 610,
    ]);

    $day = ProductionDay::create([
        'production_date' => '2026-12-05',
        'output_product_id' => $product->id,
        'tobacco_material_id' => $material->id,
        'status' => 'open',
    ]);

    $log = ProductionLog::create([
        'production_day_id' => $day->id,
        'employee_id' => $employee->id,
        'station_id' => $station->id,
        'batch_number' => 1,
        'output_product_id' => $product->id,
        'tobacco_used' => 1.0,
        'produced_qty' => 0,
        'rejected_qty' => 0,
        'production_date' => '2026-12-05',
    ]);

    return [$day, $log, $employee, $product];
}

test('creates below_min and above_max warnings and auto-resolves when corrected within standard', function () {
    [$day, $log] = makeProductionDeviationFixture();
    $service = app(ProductionDeviationService::class);

    // Below minimum (500 + 20 = 520 < 590)
    $log->update(['produced_qty' => 500, 'rejected_qty' => 20]);
    $warning = $service->syncProductionLogWarning($day, $log->refresh());

    expect($warning)->not->toBeNull()
        ->and($warning->source_type)->toBe('giling')
        ->and($warning->deviation_type)->toBe('below_min')
        ->and($warning->expected_min)->toBe(590)
        ->and($warning->expected_max)->toBe(610)
        ->and($warning->actual_output)->toBe(520)
        ->and($warning->diff)->toBe(-70)
        ->and($warning->status)->toBe('open');

    // Above maximum (630 + 10 = 640 > 610) updates the same open warning
    $log->update(['produced_qty' => 630, 'rejected_qty' => 10]);
    $updatedWarning = $service->syncProductionLogWarning($day, $log->refresh());

    expect($updatedWarning->id)->toBe($warning->id)
        ->and($updatedWarning->deviation_type)->toBe('above_max')
        ->and($updatedWarning->diff)->toBe(30)
        ->and($updatedWarning->status)->toBe('open')
        ->and(ProductionWarning::count())->toBe(1);

    // Corrected within [590, 610] auto-resolves the warning
    $log->update(['produced_qty' => 595, 'rejected_qty' => 5]);
    $resolvedResult = $service->syncProductionLogWarning($day, $log->refresh());

    expect($resolvedResult)->toBeNull()
        ->and($warning->refresh()->status)->toBe('resolved')
        ->and($warning->resolved_at)->not->toBeNull();
});

test('creates shortage warning for packing log and resolves when sticks match', function () {
    $user = User::factory()->create();
    $station = WorkingStation::create([
        'name' => 'Meja Kemas Test',
        'job' => 'Pengemas',
        'station_type' => 'kemas',
        'max_employees' => 8,
    ]);
    $employee = Employee::create([
        'user_id' => $user->id,
        'name' => 'Rina Wati',
        'gender' => 'perempuan',
        'dob' => '1997-05-05',
        'job' => 'Pengemas',
        'station_id' => $station->id,
    ]);
    $inputProduct = Product::create([
        'code' => 'PRD-SF-002',
        'name' => 'Batangan SKT',
        'unit' => 'batang',
        'product_type' => 'semi-finished',
        'status' => 'active',
    ]);
    $outputProduct = Product::create([
        'code' => 'PRD-FN-001',
        'name' => 'Jawa Mulia 12',
        'unit' => 'bungkus',
        'product_type' => 'finished',
        'status' => 'active',
    ]);

    $packingDay = PackingDay::create([
        'packing_date' => '2026-12-05',
        'input_product_id' => $inputProduct->id,
        'output_product_id' => $outputProduct->id,
        'sticks_per_pack' => 12,
        'status' => 'open',
    ]);

    $packingLog = PackingLog::create([
        'packing_day_id' => $packingDay->id,
        'employee_id' => $employee->id,
        'station_id' => $station->id,
        'batch_number' => 1,
        'input_product_id' => $inputProduct->id,
        'output_product_id' => $outputProduct->id,
        'product_used' => 1200,
        'pelekatan_qty' => 90,
        'non_pita_qty' => 0,
        'packed_qty' => 90,
        'rejected_qty' => 20,
        'packing_date' => '2026-12-05',
    ]);

    $service = app(ProductionDeviationService::class);

    // 90 * 12 + 20 = 1100 < 1200 -> shortage of -100
    $warning = $service->syncPackingLogWarning($packingDay, $packingLog);

    expect($warning)->not->toBeNull()
        ->and($warning->source_type)->toBe('kemas')
        ->and($warning->deviation_type)->toBe('shortage')
        ->and($warning->actual_output)->toBe(1100)
        ->and($warning->diff)->toBe(-100)
        ->and($warning->status)->toBe('open');

    // Fix deposit to 100 packs * 12 = 1200 -> resolves
    $packingLog->update([
        'pelekatan_qty' => 100,
        'packed_qty' => 100,
        'rejected_qty' => 0,
    ]);

    $afterFix = $service->syncPackingLogWarning($packingDay, $packingLog->refresh());

    expect($afterFix)->toBeNull()
        ->and($warning->refresh()->status)->toBe('resolved');
});

test('sends database notifications to super_admin and prod_admin only', function () {
    [$day, $log] = makeProductionDeviationFixture();

    Role::findOrCreate('super_admin', 'web');
    Role::findOrCreate('prod_admin', 'web');
    Role::findOrCreate('raw_admin', 'web');

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole('super_admin');

    $prodAdmin = User::factory()->create();
    $prodAdmin->assignRole('prod_admin');

    $rawAdmin = User::factory()->create();
    $rawAdmin->assignRole('raw_admin');

    $log->update(['produced_qty' => 500, 'rejected_qty' => 0]);

    $service = app(ProductionDeviationService::class);
    $warning = $service->syncProductionLogWarning($day, $log->refresh());

    $service->notifyDeviations('Deviasi Test', [$warning], '/admin/production-logs/'.$day->id);

    expect($superAdmin->notifications()->count())->toBe(1)
        ->and($prodAdmin->notifications()->count())->toBe(1)
        ->and($rawAdmin->notifications()->count())->toBe(0);
});
