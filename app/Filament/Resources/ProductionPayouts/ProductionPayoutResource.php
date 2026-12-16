<?php

namespace App\Filament\Resources\ProductionPayouts;

use App\Filament\Resources\ProductionPayouts\Pages\ListProductionPayouts;
use App\Filament\Resources\ProductionPayouts\Pages\WeeklyPayoutSummary;
use App\Filament\Resources\ProductionPayouts\Tables\ProductionPayoutsTable;
use App\Models\ProductionPayout;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ProductionPayoutResource extends Resource
{
    protected static ?string $model = ProductionPayout::class;

    protected static ?string $slug = 'kalkulator-upah';

    protected static ?string $navigationLabel = 'Kalkulator Upah';

    protected static ?string $label = 'Kalkulator Upah';

    protected static ?string $pluralLabel = 'Kalkulator Upah';

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    public static function canViewAny(): bool
    {
        return (auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']) ?? false)
            && parent::canViewAny();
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
            ->with([
                'employee.workingStation',
                'station',
                'product',
                'paidBy',
                'productionDay',
                'packingDay',
            ]);
    }

    public static function table(Table $table): Table
    {
        return ProductionPayoutsTable::configure($table);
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
            'index' => WeeklyPayoutSummary::route('/'),
            'daily' => ListProductionPayouts::route('/harian'),
        ];
    }
}
