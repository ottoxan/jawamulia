<?php

namespace App\Filament\Resources\ProductionRates\Pages;

use App\Filament\Resources\ProductionRates\ProductionRateResource;
use App\Models\ProductionRate;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListProductionRates extends ListRecords
{
    protected static string $resource = ProductionRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Tarif Produksi'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')
                ->badge(ProductionRate::query()->count()),
            'semi-finished' => Tab::make('Setengah Jadi (Giling)')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereRelation('product', 'product_type', 'semi-finished'))
                ->badge(ProductionRate::query()->whereRelation('product', 'product_type', 'semi-finished')->count()),
            'finished' => Tab::make('Barang Jadi (Kemas)')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereRelation('product', 'product_type', 'finished'))
                ->badge(ProductionRate::query()->whereRelation('product', 'product_type', 'finished')->count()),
        ];
    }
}
