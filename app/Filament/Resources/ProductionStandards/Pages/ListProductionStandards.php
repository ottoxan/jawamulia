<?php

namespace App\Filament\Resources\ProductionStandards\Pages;

use App\Filament\Resources\ProductionStandards\ProductionStandardsResource;
use App\Models\ProductionStandards;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListProductionStandards extends ListRecords
{
    protected static string $resource = ProductionStandardsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')
                ->badge(ProductionStandards::query()->count()),
            'semi-finished' => Tab::make('Setengah Jadi (Giling)')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereRelation('product', 'product_type', 'semi-finished'))
                ->badge(ProductionStandards::query()->whereRelation('product', 'product_type', 'semi-finished')->count()),
            'finished' => Tab::make('Barang Jadi (Kemas)')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereRelation('product', 'product_type', 'finished'))
                ->badge(ProductionStandards::query()->whereRelation('product', 'product_type', 'finished')->count()),
        ];
    }
}
