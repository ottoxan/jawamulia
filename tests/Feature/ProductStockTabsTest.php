<?php

use App\Filament\Resources\ProductStocks\Pages\ListProductStocks;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('app.env', 'local');

    $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

    foreach (['ViewAny:ProductStock', 'View:ProductStock', 'Create:ProductStock', 'Update:ProductStock'] as $permission) {
        $perm = Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
    }
});

it('filters Stok Produk by combining Jenis Produk and Tipe Stok tabs simultaneously', function (): void {
    $user = User::factory()->create();
    $user->assignRole('super_admin');

    $semiProduct = Product::create([
        'code' => 'PRD-TAB-SF',
        'name' => 'Batangan Tab Test',
        'unit' => 'batang',
        'product_type' => 'semi-finished',
        'status' => 'active',
    ]);

    $finishedProduct = Product::create([
        'code' => 'PRD-TAB-FN',
        'name' => 'Kretek 12 Tab Test',
        'unit' => 'bungkus',
        'product_type' => 'finished',
        'status' => 'active',
    ]);

    $sfGood = ProductStock::create([
        'product_id' => $semiProduct->id,
        'stock_type' => 'good',
        'quantity' => 500,
    ]);
    $sfRejected = ProductStock::create([
        'product_id' => $semiProduct->id,
        'stock_type' => 'rejected',
        'quantity' => 25,
    ]);
    $fnGood = ProductStock::create([
        'product_id' => $finishedProduct->id,
        'stock_type' => 'good',
        'quantity' => 120,
    ]);
    $fnRejected = ProductStock::create([
        'product_id' => $finishedProduct->id,
        'stock_type' => 'rejected',
        'quantity' => 8,
    ]);

    $this->actingAs($user);

    // Default: all 4 records visible
    Livewire::test(ListProductStocks::class)
        ->assertCanSeeTableRecords([$sfGood, $sfRejected, $fnGood, $fnRejected])
        // Select Jenis Produk = Setengah Jadi
        ->call('setProductTypeTab', 'semi-finished')
        ->assertCanSeeTableRecords([$sfGood, $sfRejected])
        ->assertCanNotSeeTableRecords([$fnGood, $fnRejected])
        // Also select Tipe Stok = Bagus (Good) -> only sfGood remains
        ->call('setStockTypeTab', 'good')
        ->assertCanSeeTableRecords([$sfGood])
        ->assertCanNotSeeTableRecords([$sfRejected, $fnGood, $fnRejected])
        // Switch Jenis Produk = Barang Jadi while keeping Tipe Stok = Bagus -> only fnGood
        ->call('setProductTypeTab', 'finished')
        ->assertCanSeeTableRecords([$fnGood])
        ->assertCanNotSeeTableRecords([$sfGood, $sfRejected, $fnRejected])
        // Switch Tipe Stok = Rusak -> only fnRejected
        ->call('setStockTypeTab', 'rejected')
        ->assertCanSeeTableRecords([$fnRejected])
        ->assertCanNotSeeTableRecords([$sfGood, $sfRejected, $fnGood])
        // Reset brings all 4 back
        ->call('resetTabFilters')
        ->assertCanSeeTableRecords([$sfGood, $sfRejected, $fnGood, $fnRejected]);
});
