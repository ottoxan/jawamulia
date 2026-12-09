<?php

use App\Filament\Resources\MaterialTransactions\Pages\ListMaterialTransactions;
use App\Filament\Resources\ScrapManagements\Pages\ListScrapHistory;
use App\Filament\Resources\ScrapManagements\Pages\ListScrapManagements;
use App\Filament\Resources\ScrapManagements\ScrapManagementResource;
use App\Models\Material;
use App\Models\MaterialStock;
use App\Models\MaterialTransaction;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\ProductTransaction;
use App\Models\ScrapItem;
use App\Models\ScrapRecord;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    config()->set('app.env', 'local');

    foreach (['super_admin', 'prod_admin', 'mkt_admin', 'raw_admin', 'aux_admin', 'karyawan'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }

    $rawAdminRole = Role::findByName('raw_admin', 'web');
    foreach (['ViewAny:MaterialTransaction', 'View:MaterialTransaction'] as $permission) {
        $perm = Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        $rawAdminRole->givePermissionTo($perm);
    }
});

it('allows prod_admin and super_admin to access scrap management and history pages', function (string $role): void {
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)
        ->get(ScrapManagementResource::getUrl('index'))
        ->assertSuccessful();

    $this->actingAs($user)
        ->get(ScrapManagementResource::getUrl('history'))
        ->assertSuccessful();
})->with(['prod_admin', 'super_admin']);

it('forbids unauthorized roles from accessing scrap management and history pages', function (string $role): void {
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)
        ->get(ScrapManagementResource::getUrl('index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(ScrapManagementResource::getUrl('history'))
        ->assertForbidden();
})->with(['mkt_admin', 'raw_admin', 'aux_admin', 'karyawan']);

it('only lists rejected product stocks on scrap management table', function (): void {
    $user = User::factory()->create();
    $user->assignRole('prod_admin');

    $product = Product::create([
        'code' => 'PRD-TEST-SCRAP-001',
        'name' => 'Rokok Test Scrap Listing',
        'unit' => 'batang',
        'product_type' => 'semi-finished',
        'status' => 'active',
    ]);

    $goodStock = ProductStock::create([
        'product_id' => $product->id,
        'stock_type' => 'good',
        'quantity' => 500,
    ]);

    $rejectedStock = ProductStock::create([
        'product_id' => $product->id,
        'stock_type' => 'rejected',
        'quantity' => 120,
    ]);

    $this->actingAs($user);

    Livewire::test(ListScrapManagements::class)
        ->searchTable('PRD-TEST-SCRAP-001')
        ->assertCanSeeTableRecords([$rejectedStock])
        ->assertCanNotSeeTableRecords([$goodStock]);
});

it('creates a pending material transaction on scrap dismantling and updates material stock only after approval including reject-and-revise flow', function (): void {
    $prodAdmin = User::factory()->create();
    $prodAdmin->assignRole('prod_admin');

    $rawAdmin = User::factory()->create();
    $rawAdmin->assignRole('raw_admin');

    $product = Product::create([
        'code' => 'PRD-TEST-SCRAP-002',
        'name' => 'Rokok Test Scrap Dismantle',
        'unit' => 'batang',
        'product_type' => 'semi-finished',
        'status' => 'active',
    ]);

    $rejectedStock = ProductStock::create([
        'product_id' => $product->id,
        'stock_type' => 'rejected',
        'quantity' => 250,
    ]);

    $tobacco = Material::create([
        'code' => 'MAT-TST-SCR-1',
        'name' => 'Tembakau Test Scrap',
        'material_type' => 'baku',
        'unit' => 'kg',
    ]);

    $materialStock = MaterialStock::create([
        'material_id' => $tobacco->id,
        'quantity' => 10.00,
    ]);

    // 1. prod_admin membongkar scrap -> membuat transaksi bahan masuk berstatus pending (belum masuk stok bahan)
    $this->actingAs($prodAdmin);

    Livewire::test(ListScrapManagements::class)
        ->searchTable('PRD-TEST-SCRAP-002')
        ->callAction(
            TestAction::make('manage_scrap')->table($rejectedStock),
            data: [
                'rejected_qty' => 200,
                'material_id' => $tobacco->id,
                'recovered_qty' => 350,
                'scrap_date' => '2026-12-05',
                'notes' => 'Bongkaran hasil sortir pagi',
            ],
        )
        ->assertHasNoActionErrors();

    expect($rejectedStock->fresh()->quantity)->toBe(50);
    expect((float) $materialStock->fresh()->quantity)->toBe(10.00);

    $scrapRecord = ScrapRecord::query()->where('product_id', $product->id)->first();
    expect($scrapRecord)->not->toBeNull()
        ->and($scrapRecord->rejected_qty)->toBe(200)
        ->and($scrapRecord->scrapped_by)->toBe($prodAdmin->id)
        ->and($scrapRecord->scrap_date->toDateString())->toBe('2026-12-05')
        ->and($scrapRecord->notes)->toBe('Bongkaran hasil sortir pagi');

    $scrapItem = ScrapItem::query()->where('scrap_id', $scrapRecord->id)->first();
    expect($scrapItem)->not->toBeNull()
        ->and($scrapItem->material_id)->toBe($tobacco->id)
        ->and($scrapItem->material_transaction_id)->not->toBeNull()
        ->and((float) $scrapItem->recovered_qty)->toBe(350.0);

    $productTx = ProductTransaction::query()->where('product_id', $product->id)->latest('id')->first();
    expect($productTx)->not->toBeNull()
        ->and($productTx->stock_type)->toBe('rejected')
        ->and($productTx->transaction_type)->toBe('out')
        ->and($productTx->quantity)->toBe(200)
        ->and($productTx->status)->toBe('approved');

    $materialTx = MaterialTransaction::findOrFail($scrapItem->material_transaction_id);
    expect($materialTx->material_id)->toBe($tobacco->id)
        ->and($materialTx->transaction_type)->toBe('in')
        ->and((float) $materialTx->quantity)->toBe(0.35)
        ->and($materialTx->status)->toBe('pending')
        ->and($materialTx->isLinkedToLog())->toBeTrue();

    // 2. raw_admin menolak transaksi bahan dengan alasan penolakan
    $this->actingAs($rawAdmin);

    Livewire::test(ListMaterialTransactions::class)
        ->callAction(
            TestAction::make('reject')->table($materialTx),
            data: [
                'notes' => 'Timbangan ulang menunjukkan 400 gram, mohon revisi.',
            ],
        )
        ->assertHasNoActionErrors();

    $materialTx->refresh();
    expect($materialTx->status)->toBe('rejected')
        ->and($materialTx->notes)->toBe('Timbangan ulang menunjukkan 400 gram, mohon revisi.');
    expect((float) $materialStock->fresh()->quantity)->toBe(10.00);

    $scrapRecord->load(['items.materialTransaction']);
    expect($scrapRecord->getTransactionStatus())->toBe('rejected')
        ->and($scrapRecord->getRejectionReason())->toBe('Timbangan ulang menunjukkan 400 gram, mohon revisi.');

    // 3. Di halaman Scrap Management, tombol Kelola disembunyikan & diganti tombol Revisi + Alasan; prod_admin langsung merevisi lewat modal
    $this->actingAs($prodAdmin);

    Livewire::test(ListScrapManagements::class)
        ->searchTable('PRD-TEST-SCRAP-002')
        ->assertActionHidden(TestAction::make('manage_scrap')->table($rejectedStock))
        ->assertActionVisible(TestAction::make('revise_scrap')->table($rejectedStock))
        ->assertActionVisible(TestAction::make('view_rejection')->table($rejectedStock))
        ->callAction(
            TestAction::make('revise_scrap')->table($rejectedStock),
            data: [
                'rejected_qty' => 200,
                'material_id' => $tobacco->id,
                'recovered_qty' => 400,
                'scrap_date' => '2026-12-05',
                'notes' => 'Sudah ditimbang ulang sesuai gudang',
            ],
        )
        ->assertHasNoActionErrors();

    $scrapItem->refresh();
    $materialTx->refresh();
    expect((float) $scrapItem->recovered_qty)->toBe(400.0);
    expect($materialTx->status)->toBe('pending')
        ->and((float) $materialTx->quantity)->toBe(0.40);
    expect((float) $materialStock->fresh()->quantity)->toBe(10.00);

    // Setelah direvisi (kembali pending), tombol Kelola tampil kembali & Revisi/Alasan tersembunyi
    Livewire::test(ListScrapManagements::class)
        ->searchTable('PRD-TEST-SCRAP-002')
        ->assertActionVisible(TestAction::make('manage_scrap')->table($rejectedStock))
        ->assertActionHidden(TestAction::make('revise_scrap')->table($rejectedStock))
        ->assertActionHidden(TestAction::make('view_rejection')->table($rejectedStock));

    // 4. raw_admin menyetujui transaksi bahan -> stok bahan baru bertambah +0.40 kg
    $this->actingAs($rawAdmin);

    Livewire::test(ListMaterialTransactions::class)
        ->callAction(TestAction::make('approve')->table($materialTx))
        ->assertHasNoActionErrors();

    expect($materialTx->fresh()->status)->toBe('approved');
    expect((float) $materialStock->fresh()->quantity)->toBe(10.40);

    $this->actingAs($prodAdmin);

    Livewire::test(ListScrapHistory::class)
        ->searchTable('PRD-TEST-SCRAP-002')
        ->assertCanSeeTableRecords([$scrapRecord]);
});

it('rejects dismantling when requested quantity exceeds available rejected stock', function (): void {
    $user = User::factory()->create();
    $user->assignRole('prod_admin');

    $product = Product::create([
        'code' => 'PRD-TEST-SCRAP-003',
        'name' => 'Rokok Test Scrap Validation',
        'unit' => 'batang',
        'product_type' => 'semi-finished',
        'status' => 'active',
    ]);

    $rejectedStock = ProductStock::create([
        'product_id' => $product->id,
        'stock_type' => 'rejected',
        'quantity' => 50,
    ]);

    $tobacco = Material::create([
        'code' => 'MAT-TST-SCR-2',
        'name' => 'Tembakau Test Validasi',
        'material_type' => 'baku',
        'unit' => 'kg',
    ]);

    $this->actingAs($user);

    Livewire::test(ListScrapManagements::class)
        ->searchTable('PRD-TEST-SCRAP-003')
        ->callAction(
            TestAction::make('manage_scrap')->table($rejectedStock),
            data: [
                'rejected_qty' => 100,
                'material_id' => $tobacco->id,
                'recovered_qty' => 150,
                'scrap_date' => '2026-12-05',
            ],
        )
        ->assertHasActionErrors(['rejected_qty']);

    expect($rejectedStock->fresh()->quantity)->toBe(50);
    expect(ScrapRecord::query()->where('product_id', $product->id)->count())->toBe(0);
});
