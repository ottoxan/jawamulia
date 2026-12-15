<?php

namespace App\Filament\Resources\ProductionRates;

use App\Filament\Resources\ProductionRates\Pages\CreateProductionRate;
use App\Filament\Resources\ProductionRates\Pages\EditProductionRate;
use App\Filament\Resources\ProductionRates\Pages\ListProductionRates;
use App\Filament\Resources\ProductionRates\Schemas\ProductionRateForm;
use App\Filament\Resources\ProductionRates\Tables\ProductionRatesTable;
use App\Models\ProductionRate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ProductionRateResource extends Resource
{
    protected static ?string $model = ProductionRate::class;

    protected static ?string $navigationLabel = 'Tarif Produksi';

    protected static ?string $label = 'Tarif Produksi';

    protected static ?string $pluralLabel = 'Tarif Produksi';

    protected static string|UnitEnum|null $navigationGroup = 'Master data';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    public static function canViewAny(): bool
    {
        return (auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']) ?? false)
            && parent::canViewAny();
    }

    public static function canCreate(): bool
    {
        return (auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']) ?? false)
            && parent::canCreate();
    }

    public static function canEdit(Model $record): bool
    {
        return (auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']) ?? false)
            && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return (auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']) ?? false)
            && parent::canDelete($record);
    }

    public static function canDeleteAny(): bool
    {
        return (auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']) ?? false)
            && parent::canDeleteAny();
    }

    public static function form(Schema $schema): Schema
    {
        return ProductionRateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductionRatesTable::configure($table);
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
            'index' => ListProductionRates::route('/'),
            // 'create' => CreateProductionRate::route('/create'),
            // 'edit' => EditProductionRate::route('/{record}/edit'),
        ];
    }
}
