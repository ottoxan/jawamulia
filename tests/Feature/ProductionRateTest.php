<?php

use App\Filament\Resources\ProductionRates\Pages\ListProductionRates;
use App\Filament\Resources\ProductionRates\ProductionRateResource;
use App\Models\Product;
use App\Models\ProductionRate;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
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

    $permissions = [
        'ViewAny:ProductionRate',
        'View:ProductionRate',
        'Create:ProductionRate',
        'Update:ProductionRate',
        'Delete:ProductionRate',
        'DeleteAny:ProductionRate',
    ];

    foreach (['super_admin', 'prod_admin'] as $allowedRole) {
        $role = Role::findByName($allowedRole, 'web');

        foreach ($permissions as $permission) {
            $perm = Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
            $role->givePermissionTo($perm);
        }
    }
});

it('allows prod_admin and super_admin to access production rates page', function (string $role): void {
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)
        ->get(ProductionRateResource::getUrl('index'))
        ->assertSuccessful();
})->with(['prod_admin', 'super_admin']);

it('forbids unauthorized roles from accessing production rates page', function (string $role): void {
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)
        ->get(ProductionRateResource::getUrl('index'))
        ->assertForbidden();
})->with(['mkt_admin', 'raw_admin', 'aux_admin', 'karyawan']);

it('allows prod_admin to create, edit, and prevent duplicate production rates per product', function (): void {
    $prodAdmin = User::factory()->create();
    $prodAdmin->assignRole('prod_admin');

    $product = Product::create([
        'code' => 'PRD-TEST-RATE-001',
        'name' => 'Rokok Test Tarif Produksi',
        'unit' => 'batang',
        'product_type' => 'semi-finished',
        'status' => 'active',
    ]);

    $this->actingAs($prodAdmin);

    // 1. Tambah tarif produksi baru
    Livewire::test(ListProductionRates::class)
        ->callAction(
            CreateAction::class,
            data: [
                'product_id' => $product->id,
                'amount_per_unit' => 55.50,
            ],
        )
        ->assertHasNoActionErrors();

    $rate = ProductionRate::query()->where('product_id', $product->id)->first();

    expect($rate)->not->toBeNull()
        ->and((float) $rate->amount_per_unit)->toBe(55.5);

    // 2. Mencegah duplikat produk yang sama
    Livewire::test(ListProductionRates::class)
        ->callAction(
            CreateAction::class,
            data: [
                'product_id' => $product->id,
                'amount_per_unit' => 60,
            ],
        )
        ->assertHasActionErrors(['product_id']);

    // 3. Edit tarif produksi yang sudah ada
    Livewire::test(ListProductionRates::class)
        ->searchTable('PRD-TEST-RATE-001')
        ->assertCanSeeTableRecords([$rate])
        ->callAction(
            TestAction::make(EditAction::class)->table($rate),
            data: [
                'product_id' => $product->id,
                'amount_per_unit' => 75,
            ],
        )
        ->assertHasNoActionErrors();

    expect((float) $rate->fresh()->amount_per_unit)->toBe(75.0);
});
