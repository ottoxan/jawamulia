<?php

namespace App\Filament\Resources\ProductStocks\Pages;

use App\Filament\Resources\ProductStocks\ProductStockResource;
use App\Models\ProductStock;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class ListProductStocks extends ListRecords
{
    protected static string $resource = ProductStockResource::class;

    #[Url(as: 'jenis')]
    public string $productTypeTab = 'all';

    #[Url(as: 'tipe')]
    public string $stockTypeTab = 'all';

    public function setProductTypeTab(string $tab): void
    {
        $this->productTypeTab = in_array($tab, ['all', 'semi-finished', 'finished'], true) ? $tab : 'all';
        $this->resetPage();
    }

    public function setStockTypeTab(string $tab): void
    {
        $this->stockTypeTab = in_array($tab, ['all', 'good', 'rejected'], true) ? $tab : 'all';
        $this->resetPage();
    }

    public function resetTabFilters(): void
    {
        $this->productTypeTab = 'all';
        $this->stockTypeTab = 'all';
        $this->resetPage();
    }

    public function hasActiveTabFilters(): bool
    {
        return $this->productTypeTab !== 'all' || $this->stockTypeTab !== 'all';
    }

    /**
     * @return array{
     *     product_types: array<string, int>,
     *     stock_types: array<string, int>,
     * }
     */
    public function getTabCounts(): array
    {
        $productTypeBase = ProductStock::query()
            ->when(
                $this->stockTypeTab !== 'all',
                fn (Builder $query): Builder => $query->where('stock_type', $this->stockTypeTab),
            );

        $stockTypeBase = ProductStock::query()
            ->when(
                $this->productTypeTab !== 'all',
                fn (Builder $query): Builder => $query->whereRelation('product', 'product_type', $this->productTypeTab),
            );

        return [
            'product_types' => [
                'all' => (clone $productTypeBase)->count(),
                'semi-finished' => (clone $productTypeBase)->whereRelation('product', 'product_type', 'semi-finished')->count(),
                'finished' => (clone $productTypeBase)->whereRelation('product', 'product_type', 'finished')->count(),
            ],
            'stock_types' => [
                'all' => (clone $stockTypeBase)->count(),
                'good' => (clone $stockTypeBase)->where('stock_type', 'good')->count(),
                'rejected' => (clone $stockTypeBase)->where('stock_type', 'rejected')->count(),
            ],
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                View::make('filament.resources.product-stocks.partials.dual-tabs'),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
                EmbeddedTable::make(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
            ]);
    }

    protected function modifyQueryWithActiveTab(Builder $query, bool $isResolvingRecord = false): Builder
    {
        if ($isResolvingRecord) {
            return $query;
        }

        return $query
            ->when(
                $this->productTypeTab !== 'all',
                fn (Builder $q): Builder => $q->whereRelation('product', 'product_type', $this->productTypeTab),
            )
            ->when(
                $this->stockTypeTab !== 'all',
                fn (Builder $q): Builder => $q->where('stock_type', $this->stockTypeTab),
            );
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Stok Produk'),
        ];
    }
}
