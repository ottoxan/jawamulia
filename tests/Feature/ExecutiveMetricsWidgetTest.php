<?php

use App\Filament\Widgets\ExecutiveMetricsWidget;
use App\Models\Employee;
use App\Models\Material;
use App\Models\MaterialStock;
use App\Models\MaterialTransaction;
use App\Models\PackingDay;
use App\Models\PackingLog;
use App\Models\Product;
use App\Models\ProductionDay;
use App\Models\ProductionLog;
use App\Models\ProductStock;
use App\Models\ProductTransaction;
use App\Models\User;
use App\Models\WorkingStation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('app.env', 'local');

    foreach (['super_admin', 'prod_admin', 'mkt_admin', 'raw_admin', 'aux_admin', 'karyawan'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }
});

it('shows executive metrics widget only to super_admin and prod_admin', function (string $role, bool $expected): void {
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user);

    expect(ExecutiveMetricsWidget::canView())->toBe($expected);
})->with([
    'super_admin' => ['super_admin', true],
    'prod_admin' => ['prod_admin', true],
    'mkt_admin' => ['mkt_admin', false],
    'raw_admin' => ['raw_admin', false],
    'aux_admin' => ['aux_admin', false],
    'karyawan' => ['karyawan', false],
]);

it('calculates daily Giling and Kemas approved totals with day-over-day comparison and date switching', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('prod_admin');

    $gilingStation = WorkingStation::create([
        'name' => 'Meja Giling Exec',
        'job' => 'Pelinting',
        'station_type' => 'giling',
        'max_employees' => 10,
    ]);
    $kemasStation = WorkingStation::create([
        'name' => 'Meja Kemas Exec',
        'job' => 'Pengemas',
        'station_type' => 'kemas',
        'max_employees' => 10,
    ]);

    $empUser = User::factory()->create();
    $employee = Employee::create([
        'user_id' => $empUser->id,
        'name' => 'Siti Exec',
        'gender' => 'perempuan',
        'dob' => '1995-01-01',
        'job' => 'Pelinting',
        'station_id' => $gilingStation->id,
    ]);

    $tobacco = Material::create([
        'code' => 'BB-EX-01',
        'name' => 'Tembakau Exec',
        'material_type' => 'baku',
        'unit' => 'kg',
    ]);
    $semiProduct = Product::create([
        'code' => 'PRD-EX-SF',
        'name' => 'Batangan Exec',
        'unit' => 'batang',
        'product_type' => 'semi-finished',
        'status' => 'active',
    ]);
    $finishedProduct = Product::create([
        'code' => 'PRD-EX-FN',
        'name' => 'Kretek 12 Exec',
        'unit' => 'bungkus',
        'product_type' => 'finished',
        'status' => 'active',
    ]);

    $yesterday = now()->subDay()->toDateString();
    $today = now()->toDateString();

    $prodDayYesterday = ProductionDay::create([
        'production_date' => $yesterday,
        'output_product_id' => $semiProduct->id,
        'tobacco_material_id' => $tobacco->id,
        'status' => 'closed',
    ]);
    $prodDayToday = ProductionDay::create([
        'production_date' => $today,
        'output_product_id' => $semiProduct->id,
        'tobacco_material_id' => $tobacco->id,
        'status' => 'open',
    ]);

    $approvedMatTxYesterday = MaterialTransaction::create([
        'material_id' => $tobacco->id,
        'transaction_type' => 'out',
        'quantity' => 2,
        'status' => 'approved',
        'created_by' => $admin->id,
    ]);
    $approvedMatTxToday = MaterialTransaction::create([
        'material_id' => $tobacco->id,
        'transaction_type' => 'out',
        'quantity' => 3,
        'status' => 'approved',
        'created_by' => $admin->id,
    ]);
    $pendingMatTxToday = MaterialTransaction::create([
        'material_id' => $tobacco->id,
        'transaction_type' => 'out',
        'quantity' => 1,
        'status' => 'pending',
        'created_by' => $admin->id,
    ]);

    // Yesterday: 1.000 btg approved
    ProductionLog::create([
        'production_day_id' => $prodDayYesterday->id,
        'employee_id' => $employee->id,
        'station_id' => $gilingStation->id,
        'batch_number' => 1,
        'output_product_id' => $semiProduct->id,
        'material_transaction_id' => $approvedMatTxYesterday->id,
        'tobacco_used' => 2,
        'produced_qty' => 1000,
        'rejected_qty' => 10,
        'production_date' => $yesterday,
    ]);

    // Today: 1.500 btg approved (+50% vs yesterday) + 600 btg pending (must be excluded)
    ProductionLog::create([
        'production_day_id' => $prodDayToday->id,
        'employee_id' => $employee->id,
        'station_id' => $gilingStation->id,
        'batch_number' => 1,
        'output_product_id' => $semiProduct->id,
        'material_transaction_id' => $approvedMatTxToday->id,
        'tobacco_used' => 3,
        'produced_qty' => 1500,
        'rejected_qty' => 20,
        'production_date' => $today,
    ]);
    ProductionLog::create([
        'production_day_id' => $prodDayToday->id,
        'employee_id' => $employee->id,
        'station_id' => $gilingStation->id,
        'batch_number' => 2,
        'output_product_id' => $semiProduct->id,
        'material_transaction_id' => $pendingMatTxToday->id,
        'tobacco_used' => 1,
        'produced_qty' => 600,
        'rejected_qty' => 0,
        'production_date' => $today,
    ]);

    // Packing logs: Yesterday 200 bks approved, Today 150 bks approved (-25% vs yesterday)
    $packDayYesterday = PackingDay::create([
        'packing_date' => $yesterday,
        'input_product_id' => $semiProduct->id,
        'output_product_id' => $finishedProduct->id,
        'sticks_per_pack' => 12,
        'status' => 'closed',
    ]);
    $packDayToday = PackingDay::create([
        'packing_date' => $today,
        'input_product_id' => $semiProduct->id,
        'output_product_id' => $finishedProduct->id,
        'sticks_per_pack' => 12,
        'status' => 'open',
    ]);

    $approvedPackTxYesterday = ProductTransaction::create([
        'product_id' => $semiProduct->id,
        'stock_type' => 'good',
        'transaction_type' => 'out',
        'quantity' => 2400,
        'transaction_date' => $yesterday,
        'status' => 'approved',
        'created_by' => $admin->id,
    ]);
    $approvedPackTxToday = ProductTransaction::create([
        'product_id' => $semiProduct->id,
        'stock_type' => 'good',
        'transaction_type' => 'out',
        'quantity' => 1800,
        'transaction_date' => $today,
        'status' => 'approved',
        'created_by' => $admin->id,
    ]);

    PackingLog::create([
        'packing_day_id' => $packDayYesterday->id,
        'employee_id' => $employee->id,
        'station_id' => $kemasStation->id,
        'batch_number' => 1,
        'input_product_id' => $semiProduct->id,
        'output_product_id' => $finishedProduct->id,
        'input_product_transaction_id' => $approvedPackTxYesterday->id,
        'product_used' => 2400,
        'pelekatan_qty' => 150,
        'non_pita_qty' => 50,
        'packed_qty' => 200,
        'rejected_qty' => 5,
        'packing_date' => $yesterday,
    ]);
    PackingLog::create([
        'packing_day_id' => $packDayToday->id,
        'employee_id' => $employee->id,
        'station_id' => $kemasStation->id,
        'batch_number' => 1,
        'input_product_id' => $semiProduct->id,
        'output_product_id' => $finishedProduct->id,
        'input_product_transaction_id' => $approvedPackTxToday->id,
        'product_used' => 1800,
        'pelekatan_qty' => 100,
        'non_pita_qty' => 50,
        'packed_qty' => 150,
        'rejected_qty' => 0,
        'packing_date' => $today,
    ]);

    $this->actingAs($admin);

    Livewire::test(ExecutiveMetricsWidget::class)
        ->assertSee('Produksi Giling Harian')
        ->assertSee('1.500')
        ->assertSee('+50,0% vs kemarin')
        ->assertSee('Produksi Kemas Harian')
        ->assertSee('150')
        ->assertSee('-25,0% vs kemarin')
        // Switch via Filter button to Semua Tanggal -> combines yesterday + today (2.500 btg, 350 bks)
        ->callAction('filterPeriod', data: [
            'period_mode' => ExecutiveMetricsWidget::PERIOD_ALL,
        ])
        ->assertHasNoErrors()
        ->assertSee('Semua Tanggal Produksi (Keseluruhan)')
        ->assertSee('Total Produksi Giling')
        ->assertSee('2.500')
        ->assertSee('2 hari produksi')
        ->assertSee('Total Produksi Kemas')
        ->assertSee('350')
        ->assertSee('2 hari kemas')
        // Switch via Filter button to Tanggal Tertentu (yesterday)
        ->callAction('filterPeriod', data: [
            'period_mode' => ExecutiveMetricsWidget::PERIOD_SINGLE_DATE,
            'selected_date' => $yesterday,
        ])
        ->assertHasNoErrors()
        ->assertSee('1.000')
        ->assertSee('200')
        // Switch via Filter button to Rentang Tanggal (yesterday..today)
        ->callAction('filterPeriod', data: [
            'period_mode' => ExecutiveMetricsWidget::PERIOD_DATE_RANGE,
            'start_date' => $yesterday,
            'end_date' => $today,
        ])
        ->assertHasNoErrors()
        ->assertSee('2.500')
        ->assertSee('350');
});

it('updates low stock alert count when threshold dropdown changes and lists low stock items in modal', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');

    $lowMaterial = Material::create([
        'code' => 'BP-LOW-01',
        'name' => 'Lem Rokok Menipis',
        'material_type' => 'penolong',
        'unit' => 'kg',
    ]);
    MaterialStock::create([
        'material_id' => $lowMaterial->id,
        'quantity' => 40,
    ]);

    $safeMaterial = Material::create([
        'code' => 'BB-SAFE-01',
        'name' => 'Tembakau Aman',
        'material_type' => 'baku',
        'unit' => 'kg',
    ]);
    MaterialStock::create([
        'material_id' => $safeMaterial->id,
        'quantity' => 300,
    ]);

    $lowProduct = Product::create([
        'code' => 'PRD-LOW-01',
        'name' => 'Jawa Mulia 12 Menipis',
        'unit' => 'bungkus',
        'product_type' => 'finished',
        'status' => 'active',
    ]);
    ProductStock::create([
        'product_id' => $lowProduct->id,
        'stock_type' => 'good',
        'quantity' => 80,
    ]);
    // Rejected stock with low qty should NOT trigger good-stock minimum warning
    ProductStock::create([
        'product_id' => $lowProduct->id,
        'stock_type' => 'rejected',
        'quantity' => 5,
    ]);

    $this->actingAs($admin);

    // Default threshold = 100 -> 1 material (40) + 1 good product (80) = 2 items
    $component = Livewire::test(ExecutiveMetricsWidget::class)
        ->assertSee('1 bahan • 1 produk')
        ->mountAction('viewLowStock')
        ->assertActionMounted('viewLowStock')
        ->assertMountedActionModalSee([
            'Peringatan Stok Minimum (≤ 100 unit)',
            'Lem Rokok Menipis',
            'Jawa Mulia 12 Menipis',
        ])
        ->assertMountedActionModalDontSee('Tembakau Aman');

    // Lower threshold to 50 -> only Lem Rokok Menipis (40) matches (1 item)
    $component
        ->unmountAction()
        ->set('minStockThreshold', 50)
        ->assertSee('1 bahan • 0 produk');

    // Lower threshold to 10 -> 0 items (rejected stock of 5 is ignored)
    $component
        ->set('minStockThreshold', 10)
        ->assertSee('Semua stok aman di atas 10');
});

it('persists selected period and minimum stock threshold across page refreshes via session', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');

    $this->actingAs($admin);

    Livewire::test(ExecutiveMetricsWidget::class)
        ->callAction('filterPeriod', data: [
            'period_mode' => ExecutiveMetricsWidget::PERIOD_ALL,
        ])
        ->set('minStockThreshold', 500);

    // Fresh component mount simulates a full browser refresh
    Livewire::test(ExecutiveMetricsWidget::class)
        ->assertSet('periodMode', ExecutiveMetricsWidget::PERIOD_ALL)
        ->assertSet('minStockThreshold', 500)
        ->assertSee('Semua Tanggal Produksi (Keseluruhan)');
});
