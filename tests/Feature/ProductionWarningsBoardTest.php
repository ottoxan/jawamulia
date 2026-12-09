<?php

use App\Filament\Widgets\ProductionWarningsBoardWidget;
use App\Filament\Widgets\ProductionWarningStatsWidget;
use App\Models\Employee;
use App\Models\Material;
use App\Models\Product;
use App\Models\ProductionDay;
use App\Models\ProductionLog;
use App\Models\ProductionStandards;
use App\Models\ProductionWarning;
use App\Models\User;
use App\Models\WorkingStation;
use App\Services\ProductionDeviationService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    config()->set('app.env', 'local');

    foreach (['super_admin', 'prod_admin', 'mkt_admin', 'raw_admin', 'aux_admin', 'karyawan'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }
});

it('shows production warning widgets only to super_admin and prod_admin', function (string $role, bool $expected): void {
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user);

    expect(ProductionWarningStatsWidget::canView())->toBe($expected)
        ->and(ProductionWarningsBoardWidget::canView())->toBe($expected);
})->with([
    'super_admin' => ['super_admin', true],
    'prod_admin' => ['prod_admin', true],
    'mkt_admin' => ['mkt_admin', false],
    'raw_admin' => ['raw_admin', false],
    'aux_admin' => ['aux_admin', false],
    'karyawan' => ['karyawan', false],
]);

it('allows prod_admin to monitor, sync, and resolve anomalies directly from ProductionWarningsBoardWidget', function (): void {
    $prodAdmin = User::factory()->create();
    $prodAdmin->assignRole('prod_admin');

    $empUser = User::factory()->create();
    $station = WorkingStation::create([
        'name' => 'Meja Giling Test Board',
        'job' => 'Pelinting',
        'station_type' => 'giling',
        'max_employees' => 5,
    ]);

    $employee = Employee::create([
        'user_id' => $empUser->id,
        'name' => 'Siti Board Test',
        'gender' => 'perempuan',
        'dob' => '1994-02-02',
        'job' => 'Pelinting',
        'station_id' => $station->id,
    ]);

    $material = Material::create([
        'code' => 'MAT-TST-BRD',
        'name' => 'Tembakau Board Test',
        'material_type' => 'baku',
        'unit' => 'kg',
    ]);

    $product = Product::create([
        'code' => 'PRD-TEST-WARN-002',
        'name' => 'Rokok Board Test',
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
        'production_date' => '2026-12-09',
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
        'produced_qty' => 520,
        'rejected_qty' => 10,
        'production_date' => '2026-12-09',
    ]);

    $warning = app(ProductionDeviationService::class)->syncProductionLogWarning($day, $log);

    expect($warning)->not->toBeNull()
        ->and($warning->status)->toBe('open')
        ->and($warning->deviation_type)->toBe('below_min');

    $this->actingAs($prodAdmin);

    Livewire::test(ProductionWarningStatsWidget::class)->assertOk();

    Livewire::test(ProductionWarningsBoardWidget::class)
        ->searchTable('Siti Board Test')
        ->assertCanSeeTableRecords([$warning])
        ->callAction(TestAction::make('mark_resolved')->table($warning))
        ->assertHasNoActionErrors()
        ->assertDispatched('production-warning-updated');

    $warning->refresh();
    expect($warning->status)->toBe('resolved')
        ->and($warning->resolved_by)->toBe($prodAdmin->id)
        ->and($warning->resolved_at)->not->toBeNull();

    // Klik Sinkronkan Anomali setelah selesai -> tidak boleh membuat duplikat baru
    Livewire::test(ProductionWarningsBoardWidget::class)
        ->callAction(TestAction::make('sync_warnings')->table())
        ->assertHasNoActionErrors()
        ->assertDispatched('production-warning-updated');

    expect(
        ProductionWarning::query()
            ->where('source_type', 'giling')
            ->where('production_log_id', $log->id)
            ->count()
    )->toBe(1);
});
