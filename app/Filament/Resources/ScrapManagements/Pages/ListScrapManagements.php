<?php

namespace App\Filament\Resources\ScrapManagements\Pages;

use App\Filament\Resources\ScrapManagements\ScrapManagementResource;
use App\Models\ProductStock;
use App\Models\ScrapRecord;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListScrapManagements extends ListRecords
{
    protected static string $resource = ScrapManagementResource::class;

    protected function getHeaderActions(): array
    {
        $rejectedCount = ScrapRecord::query()
            ->whereHas('items.materialTransaction', fn (Builder $query): Builder => $query->where('status', 'rejected'))
            ->count();

        return [
            Action::make('needs_revision')
                ->label("Perlu Revisi ({$rejectedCount})")
                ->icon('heroicon-o-exclamation-triangle')
                ->color('danger')
                ->visible($rejectedCount > 0)
                ->url(ScrapManagementResource::getUrl('history', [
                    'tableFilters' => ['status' => ['value' => 'rejected']],
                ])),
            Action::make('history')
                ->label('Riwayat Pembongkaran')
                ->icon('heroicon-o-clock')
                ->color('gray')
                ->url(ScrapManagementResource::getUrl('history')),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')
                ->badge(ProductStock::query()->where('stock_type', 'rejected')->count()),
            'semi-finished' => Tab::make('Setengah Jadi')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereRelation('product', 'product_type', 'semi-finished'))
                ->badge(ProductStock::query()->where('stock_type', 'rejected')->whereRelation('product', 'product_type', 'semi-finished')->count()),
            'finished' => Tab::make('Barang Jadi')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereRelation('product', 'product_type', 'finished'))
                ->badge(ProductStock::query()->where('stock_type', 'rejected')->whereRelation('product', 'product_type', 'finished')->count()),
        ];
    }
}
