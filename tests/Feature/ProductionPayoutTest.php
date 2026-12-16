<?php

use App\Filament\Resources\PackingLogs\Pages\ManagePackingDay;
use App\Filament\Resources\ProductionLogs\Pages\ManageProductionDay;
use App\Filament\Resources\ProductionPayouts\Pages\ListProductionPayouts;
use App\Filament\Resources\ProductionPayouts\Pages\WeeklyPayoutSummary;
use App\Filament\Resources\ProductionPayouts\ProductionPayoutResource;
use App\Models\Employee;
use App\Models\Material;
use App\Models\MaterialTransaction;
use App\Models\PackingDay;
use App\Models\PackingLog;
use App\Models\Product;
use App\Models\ProductionDay;
use App\Models\ProductionLog;
use App\Models\ProductionPayout;
use App\Models\ProductionRate;
use App\Models\ProductTransaction;
use App\Models\User;
use App\Models\WorkingStation;
use App\Services\ProductionPayoutService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('app.env', 'local');

    foreach (['super_admin', 'prod_admin', 'mkt_admin', 'raw_admin', 'aux_admin', 'karyawan'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }

    $permissions = [
        'ViewAny:ProductionPayout',
        'View:ProductionPayout',
        'Create:ProductionPayout',
        'Update:ProductionPayout',
        'Delete:ProductionPayout',
        'DeleteAny:ProductionPayout',
        'ViewAny:ProductionDay',
        'View:ProductionDay',
        'Update:ProductionDay',
        'ViewAny:PackingDay',
        'View:PackingDay',
        'Update:PackingDay',
    ];

    foreach (['super_admin', 'prod_admin'] as $allowedRole) {
        $role = Role::findByName($allowedRole, 'web');

        foreach ($permissions as $permission) {
            $perm = Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
            $role->givePermissionTo($perm);
        }
    }
});

function createPayoutFixture(): array
{
    $admin = User::factory()->create();
    $admin->assignRole('prod_admin');

    $gilingStation = WorkingStation::create([
        'name' => '1',
        'job' => 'Pelinting',
        'station_type' => 'giling',
        'max_employees' => 10,
    ]);

    $kemasStation = WorkingStation::create([
        'name' => 'Kemas 2',
        'job' => 'Pengemasan',
        'station_type' => 'kemas',
        'max_employees' => 10,
    ]);

    $employeeGilingUser = User::factory()->create();
    $employeeGiling = Employee::create([
        'user_id' => $employeeGilingUser->id,
        'name' => 'Siti Rohma',
        'gender' => 'perempuan',
        'dob' => '1994-05-12',
        'job' => 'Pelinting',
        'station_id' => $gilingStation->id,
    ]);

    $employeeKemasUser = User::factory()->create();
    $employeeKemas = Employee::create([
        'user_id' => $employeeKemasUser->id,
        'name' => 'Budi Santoso',
        'gender' => 'laki-laki',
        'dob' => '1990-08-20',
        'job' => 'Pengemasan',
        'station_id' => $kemasStation->id,
    ]);

    $tobacco = Material::create([
        'code' => 'BB-PAY-001',
        'name' => 'Tembakau Kasturi',
        'material_type' => 'baku',
        'unit' => 'kg',
    ]);

    $semiProduct = Product::create([
        'code' => 'PRD-GILING-01',
        'name' => 'Batangan SKT Reguler',
        'unit' => 'batang',
        'product_type' => 'semi-finished',
        'status' => 'active',
    ]);

    $finishedProduct = Product::create([
        'code' => 'PRD-KEMAS-01',
        'name' => 'SKT Reguler Isi 12',
        'unit' => 'bungkus',
        'product_type' => 'finished',
        'status' => 'active',
    ]);

    return [
        'admin' => $admin,
        'gilingStation' => $gilingStation,
        'kemasStation' => $kemasStation,
        'employeeGiling' => $employeeGiling,
        'employeeKemas' => $employeeKemas,
        'tobacco' => $tobacco,
        'semiProduct' => $semiProduct,
        'finishedProduct' => $finishedProduct,
    ];
}

it('allows prod_admin and super_admin to access weekly summary, daily audit, and print slip pages', function (string $role): void {
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)
        ->get(ProductionPayoutResource::getUrl('index'))
        ->assertSuccessful();

    $this->actingAs($user)
        ->get(ProductionPayoutResource::getUrl('daily'))
        ->assertSuccessful();

    $this->actingAs($user)
        ->get(route('production-payouts.print-slip', ['week_start' => '2026-08-29']))
        ->assertSuccessful();
})->with(['prod_admin', 'super_admin']);

it('forbids unauthorized roles from accessing payout pages and print slip', function (string $role): void {
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)
        ->get(ProductionPayoutResource::getUrl('index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(ProductionPayoutResource::getUrl('daily'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('production-payouts.print-slip', ['week_start' => '2026-08-29']))
        ->assertForbidden();
})->with(['mkt_admin', 'raw_admin', 'aux_admin', 'karyawan']);

it('resolves Saturday-to-Friday week ranges accurately across month boundaries', function (): void {
    $service = app(ProductionPayoutService::class);

    foreach (['2026-08-29', '2026-08-30', '2026-09-02', '2026-09-04'] as $dateString) {
        $range = $service->resolveWeekRange(CarbonImmutable::parse($dateString));

        expect($range['start']->toDateString())->toBe('2026-08-29')
            ->and($range['end']->toDateString())->toBe('2026-09-04');
    }

    $nextWeek = $service->resolveWeekRange(CarbonImmutable::parse('2026-09-05'));
    expect($nextWeek['start']->toDateString())->toBe('2026-09-05')
        ->and($nextWeek['end']->toDateString())->toBe('2026-09-11');
});

it('automatically generates payouts when closing a ProductionDay and ignores rejected/unapproved logs', function (): void {
    $fixture = createPayoutFixture();

    ProductionRate::create([
        'product_id' => $fixture['semiProduct']->id,
        'amount_per_unit' => 45.00,
    ]);

    $day = ProductionDay::create([
        'production_date' => '2026-08-29',
        'output_product_id' => $fixture['semiProduct']->id,
        'tobacco_material_id' => $fixture['tobacco']->id,
        'status' => 'open',
    ]);

    $approvedTx1 = MaterialTransaction::create([
        'material_id' => $fixture['tobacco']->id,
        'transaction_type' => 'out',
        'quantity' => 1.0,
        'status' => 'approved',
        'created_by' => $fixture['admin']->id,
    ]);

    $approvedTx2 = MaterialTransaction::create([
        'material_id' => $fixture['tobacco']->id,
        'transaction_type' => 'out',
        'quantity' => 1.0,
        'status' => 'approved',
        'created_by' => $fixture['admin']->id,
    ]);

    $rejectedTx = MaterialTransaction::create([
        'material_id' => $fixture['tobacco']->id,
        'transaction_type' => 'out',
        'quantity' => 1.0,
        'status' => 'rejected',
        'created_by' => $fixture['admin']->id,
    ]);

    ProductionLog::create([
        'production_day_id' => $day->id,
        'employee_id' => $fixture['employeeGiling']->id,
        'station_id' => $fixture['gilingStation']->id,
        'batch_number' => 1,
        'output_product_id' => $fixture['semiProduct']->id,
        'material_transaction_id' => $approvedTx1->id,
        'tobacco_used' => 1.0,
        'produced_qty' => 600,
        'rejected_qty' => 30,
        'production_date' => '2026-08-29',
    ]);

    ProductionLog::create([
        'production_day_id' => $day->id,
        'employee_id' => $fixture['employeeGiling']->id,
        'station_id' => $fixture['gilingStation']->id,
        'batch_number' => 2,
        'output_product_id' => $fixture['semiProduct']->id,
        'material_transaction_id' => $approvedTx2->id,
        'tobacco_used' => 1.0,
        'produced_qty' => 400,
        'rejected_qty' => 15,
        'production_date' => '2026-08-29',
    ]);

    // Rejected transaction must not be counted in payout
    ProductionLog::create([
        'production_day_id' => $day->id,
        'employee_id' => $fixture['employeeGiling']->id,
        'station_id' => $fixture['gilingStation']->id,
        'batch_number' => 3,
        'output_product_id' => $fixture['semiProduct']->id,
        'material_transaction_id' => $rejectedTx->id,
        'tobacco_used' => 1.0,
        'produced_qty' => 500,
        'rejected_qty' => 0,
        'production_date' => '2026-08-29',
    ]);

    $this->actingAs($fixture['admin']);

    Livewire::test(ManageProductionDay::class, ['record' => $day->getKey()])
        ->callAction('close_day')
        ->assertNotified('Hari produksi berhasil ditutup');

    expect($day->fresh()->isClosed())->toBeTrue();

    $payout = ProductionPayout::query()
        ->where('production_day_id', $day->id)
        ->where('employee_id', $fixture['employeeGiling']->id)
        ->first();

    expect($payout)->not->toBeNull()
        ->and($payout->source_type)->toBe(ProductionPayout::SOURCE_GILING)
        ->and($payout->produced_qty)->toBe(1000)
        ->and((float) $payout->rate)->toBe(45.0)
        ->and((float) $payout->total_amount)->toBe(45000.0)
        ->and($payout->status)->toBe(ProductionPayout::STATUS_UNPAID);
});

it('automatically generates payouts when closing a PackingDay using packed_qty (pelekatan + non_pita)', function (): void {
    $fixture = createPayoutFixture();

    ProductionRate::create([
        'product_id' => $fixture['finishedProduct']->id,
        'amount_per_unit' => 500.00,
    ]);

    $packingDay = PackingDay::create([
        'packing_date' => '2026-08-31',
        'input_product_id' => $fixture['semiProduct']->id,
        'output_product_id' => $fixture['finishedProduct']->id,
        'sticks_per_pack' => 12,
        'status' => 'open',
    ]);

    $approvedTx = ProductTransaction::create([
        'product_id' => $fixture['semiProduct']->id,
        'stock_type' => 'good',
        'transaction_type' => 'out',
        'quantity' => 1200,
        'transaction_date' => '2026-08-31',
        'status' => 'approved',
        'created_by' => $fixture['admin']->id,
    ]);

    PackingLog::create([
        'packing_day_id' => $packingDay->id,
        'employee_id' => $fixture['employeeKemas']->id,
        'station_id' => $fixture['kemasStation']->id,
        'batch_number' => 1,
        'input_product_id' => $fixture['semiProduct']->id,
        'output_product_id' => $fixture['finishedProduct']->id,
        'input_product_transaction_id' => $approvedTx->id,
        'product_used' => 1200,
        'pelekatan_qty' => 70,
        'non_pita_qty' => 30,
        'packed_qty' => 100,
        'rejected_qty' => 10,
        'packing_date' => '2026-08-31',
    ]);

    $this->actingAs($fixture['admin']);

    Livewire::test(ManagePackingDay::class, ['record' => $packingDay->getKey()])
        ->callAction('close_day')
        ->assertNotified('Hari kemas berhasil ditutup');

    $payout = ProductionPayout::query()
        ->where('packing_day_id', $packingDay->id)
        ->where('employee_id', $fixture['employeeKemas']->id)
        ->first();

    expect($payout)->not->toBeNull()
        ->and($payout->source_type)->toBe(ProductionPayout::SOURCE_KEMAS)
        ->and($payout->produced_qty)->toBe(100)
        ->and((float) $payout->rate)->toBe(500.0)
        ->and((float) $payout->total_amount)->toBe(50000.0)
        ->and($payout->status)->toBe(ProductionPayout::STATUS_UNPAID);
});

it('allows closing a day without a rate, warns the admin, and calculates payout after rate is added and synced', function (): void {
    $fixture = createPayoutFixture();

    $day = ProductionDay::create([
        'production_date' => '2026-08-29',
        'output_product_id' => $fixture['semiProduct']->id,
        'tobacco_material_id' => $fixture['tobacco']->id,
        'status' => 'open',
    ]);

    $approvedTx = MaterialTransaction::create([
        'material_id' => $fixture['tobacco']->id,
        'transaction_type' => 'out',
        'quantity' => 2.0,
        'status' => 'approved',
        'created_by' => $fixture['admin']->id,
    ]);

    ProductionLog::create([
        'production_day_id' => $day->id,
        'employee_id' => $fixture['employeeGiling']->id,
        'station_id' => $fixture['gilingStation']->id,
        'batch_number' => 1,
        'output_product_id' => $fixture['semiProduct']->id,
        'material_transaction_id' => $approvedTx->id,
        'tobacco_used' => 2.0,
        'produced_qty' => 1000,
        'rejected_qty' => 0,
        'production_date' => '2026-08-29',
    ]);

    $this->actingAs($fixture['admin']);

    Livewire::test(ManageProductionDay::class, ['record' => $day->getKey()])
        ->callAction('close_day')
        ->assertNotified('Tarif produksi belum diatur');

    expect($day->fresh()->isClosed())->toBeTrue()
        ->and(ProductionPayout::query()->count())->toBe(0);

    // Add rate later and sync
    ProductionRate::create([
        'product_id' => $fixture['semiProduct']->id,
        'amount_per_unit' => 45.00,
    ]);

    $result = app(ProductionPayoutService::class)->syncForDateRange(
        CarbonImmutable::parse('2026-08-29'),
        CarbonImmutable::parse('2026-09-04'),
    );

    expect($result['created'])->toBe(1)
        ->and($result['missing_rate_products'])->toBe([]);

    $payout = ProductionPayout::query()->first();
    expect($payout)->not->toBeNull()
        ->and((float) $payout->total_amount)->toBe(45000.0);
});

it('locks paid payouts from recalculation while updating unpaid payouts when rates change', function (): void {
    $fixture = createPayoutFixture();
    $service = app(ProductionPayoutService::class);

    $rate = ProductionRate::create([
        'product_id' => $fixture['semiProduct']->id,
        'amount_per_unit' => 45.00,
    ]);

    // Saturday (will be marked paid) and Monday (stays unpaid)
    $daySat = ProductionDay::create([
        'production_date' => '2026-08-29',
        'output_product_id' => $fixture['semiProduct']->id,
        'tobacco_material_id' => $fixture['tobacco']->id,
        'status' => 'closed',
        'closed_at' => now(),
        'closed_by' => $fixture['admin']->id,
    ]);

    $dayMon = ProductionDay::create([
        'production_date' => '2026-08-31',
        'output_product_id' => $fixture['semiProduct']->id,
        'tobacco_material_id' => $fixture['tobacco']->id,
        'status' => 'closed',
        'closed_at' => now(),
        'closed_by' => $fixture['admin']->id,
    ]);

    foreach ([$daySat, $dayMon] as $day) {
        $tx = MaterialTransaction::create([
            'material_id' => $fixture['tobacco']->id,
            'transaction_type' => 'out',
            'quantity' => 2.0,
            'status' => 'approved',
            'created_by' => $fixture['admin']->id,
        ]);

        ProductionLog::create([
            'production_day_id' => $day->id,
            'employee_id' => $fixture['employeeGiling']->id,
            'station_id' => $fixture['gilingStation']->id,
            'batch_number' => 1,
            'output_product_id' => $fixture['semiProduct']->id,
            'material_transaction_id' => $tx->id,
            'tobacco_used' => 2.0,
            'produced_qty' => 1000,
            'rejected_qty' => 0,
            'production_date' => $day->production_date->toDateString(),
        ]);
    }

    $service->syncForDateRange(CarbonImmutable::parse('2026-08-29'), CarbonImmutable::parse('2026-09-04'));

    $satPayout = ProductionPayout::query()->where('production_day_id', $daySat->id)->firstOrFail();
    $monPayout = ProductionPayout::query()->where('production_day_id', $dayMon->id)->firstOrFail();

    $service->markAsPaid([$satPayout->id], $fixture['admin']);

    // Rate changes to Rp 50
    $rate->update(['amount_per_unit' => 50.00]);

    $syncResult = $service->syncForDateRange(CarbonImmutable::parse('2026-08-29'), CarbonImmutable::parse('2026-09-04'));

    expect($syncResult['skipped_paid'])->toBe(1)
        ->and($syncResult['updated'])->toBe(1);

    $satPayout->refresh();
    $monPayout->refresh();

    expect($satPayout->isPaid())->toBeTrue()
        ->and($satPayout->paid_by)->toBe($fixture['admin']->id)
        ->and($satPayout->paid_at)->not->toBeNull()
        ->and((float) $satPayout->rate)->toBe(45.0)
        ->and((float) $satPayout->total_amount)->toBe(45000.0)
        ->and($monPayout->isUnpaid())->toBeTrue()
        ->and((float) $monPayout->rate)->toBe(50.0)
        ->and((float) $monPayout->total_amount)->toBe(50000.0);
});

it('renders single-product and multi-product weekly slips and supports marking employees paid from the weekly page', function (): void {
    $fixture = createPayoutFixture();

    $secondSemiProduct = Product::create([
        'code' => 'PRD-GILING-02',
        'name' => 'Batangan SKT Premium',
        'unit' => 'batang',
        'product_type' => 'semi-finished',
        'status' => 'active',
    ]);

    // Saturday 1000 btg + Monday 1000 btg @ Rp 45 = Rp 90.000,00 (matches reference slip)
    $satPayout = ProductionPayout::create([
        'source_type' => ProductionPayout::SOURCE_GILING,
        'employee_id' => $fixture['employeeGiling']->id,
        'station_id' => $fixture['gilingStation']->id,
        'product_id' => $fixture['semiProduct']->id,
        'work_date' => '2026-08-29',
        'produced_qty' => 1000,
        'rate' => 45.00,
        'total_amount' => 45000.00,
        'status' => ProductionPayout::STATUS_UNPAID,
    ]);

    $monPayout = ProductionPayout::create([
        'source_type' => ProductionPayout::SOURCE_GILING,
        'employee_id' => $fixture['employeeGiling']->id,
        'station_id' => $fixture['gilingStation']->id,
        'product_id' => $fixture['semiProduct']->id,
        'work_date' => '2026-08-31',
        'produced_qty' => 1000,
        'rate' => 45.00,
        'total_amount' => 45000.00,
        'status' => ProductionPayout::STATUS_UNPAID,
    ]);

    $this->actingAs($fixture['admin']);

    // Single-product slip matches expected layout & values
    $this->get(route('production-payouts.print-slip', [
        'week_start' => '2026-08-29',
        'employee_id' => $fixture['employeeGiling']->id,
    ]))
        ->assertSuccessful()
        ->assertSee('SITI ROHMA')
        ->assertSee('NO MEJA')
        ->assertSee('SABTU')
        ->assertSee('JUMAT')
        ->assertSee('TOTAL BTG')
        ->assertSee('2.000')
        ->assertSee('Rp 90.000,00')
        ->assertDontSee('TOTAL RP');

    // Add second product in same week -> slip shows per-product rows + grand TOTAL RP
    $tuePayout = ProductionPayout::create([
        'source_type' => ProductionPayout::SOURCE_GILING,
        'employee_id' => $fixture['employeeGiling']->id,
        'station_id' => $fixture['gilingStation']->id,
        'product_id' => $secondSemiProduct->id,
        'work_date' => '2026-09-01',
        'produced_qty' => 500,
        'rate' => 50.00,
        'total_amount' => 25000.00,
        'status' => ProductionPayout::STATUS_UNPAID,
    ]);

    $this->get(route('production-payouts.print-slip', [
        'week_start' => '2026-08-29',
        'employee_id' => $fixture['employeeGiling']->id,
    ]))
        ->assertSuccessful()
        ->assertSee('BATANGAN SKT REGULER')
        ->assertSee('BATANGAN SKT PREMIUM')
        ->assertSee('TOTAL RP')
        ->assertSee('Rp 115.000,00');

    // Clicking a row opens the detail modal with Sat-Fri breakdown and daily records
    Livewire::test(WeeklyPayoutSummary::class)
        ->set('weekStart', '2026-08-29')
        ->mountAction('viewEmployeeDetail', arguments: [
            'employee_id' => $fixture['employeeGiling']->id,
        ])
        ->assertActionMounted('viewEmployeeDetail')
        ->assertMountedActionModalSee([
            'Detail Upah Mingguan',
            'Batangan SKT Reguler',
            'Batangan SKT Premium',
            'Riwayat Harian Minggu Ini (3 Catatan)',
        ]);

    // Selecting unpaid employees renders bulk payment bar cleanly
    Livewire::test(WeeklyPayoutSummary::class)
        ->set('weekStart', '2026-08-29')
        ->call('toggleSelectAllUnpaid')
        ->assertSee('1 karyawan dipilih untuk pembayaran massal.')
        ->assertSee('Tandai Terpilih Dibayar')
        ->callAction('markSelectedPaid')
        ->assertNotified('Upah karyawan terpilih ditandai dibayar');

    expect(ProductionPayout::query()->where('status', ProductionPayout::STATUS_PAID)->count())->toBe(3);

    // Daily audit table shows all 3 paid rows
    Livewire::test(ListProductionPayouts::class)
        ->assertCanSeeTableRecords([$satPayout, $monPayout, $tuePayout]);
});
