<?php

namespace App\Filament\Resources\ScrapManagements;

use App\Filament\Resources\ScrapManagements\Pages\ListScrapHistory;
use App\Filament\Resources\ScrapManagements\Pages\ListScrapManagements;
use App\Filament\Resources\ScrapManagements\Tables\ScrapManagementsTable;
use App\Models\ProductStock;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ScrapManagementResource extends Resource
{
    protected static ?string $model = ProductStock::class;

    protected static ?string $slug = 'scrap-management';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPathRoundedSquare;

    protected static ?string $label = 'Scrap Management';

    protected static ?string $pluralLabel = 'Scrap Management';

    protected static string|UnitEnum|null $navigationGroup = 'Produksi';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('stock_type', 'rejected')
            ->with([
                'product.bomItems.material',
                'product.scrapRecords.items.materialTransaction',
            ]);
    }

    public static function table(Table $table): Table
    {
        return ScrapManagementsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListScrapManagements::route('/'),
            'history' => ListScrapHistory::route('/history'),
        ];
    }
}
