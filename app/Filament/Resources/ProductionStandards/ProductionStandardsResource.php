<?php

namespace App\Filament\Resources\ProductionStandards;

use App\Filament\Resources\ProductionStandards\Pages\CreateProductionStandards;
use App\Filament\Resources\ProductionStandards\Pages\EditProductionStandards;
use App\Filament\Resources\ProductionStandards\Pages\ListProductionStandards;
use App\Filament\Resources\ProductionStandards\Schemas\ProductionStandardsForm;
use App\Filament\Resources\ProductionStandards\Tables\ProductionStandardsTable;
use App\Models\ProductionStandards;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ProductionStandardsResource extends Resource
{
    protected static ?string $model = ProductionStandards::class;

    protected static ?string $navigationLabel = 'Standar Produksi';

    protected static ?string $label = 'Standar Produksi';

    protected static string|UnitEnum|null $navigationGroup = 'Master data';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    public static function form(Schema $schema): Schema
    {
        return ProductionStandardsForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductionStandardsTable::configure($table);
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
            'index' => ListProductionStandards::route('/'),
            // 'create' => CreateProductionStandards::route('/create'),
            // 'edit' => EditProductionStandards::route('/{record}/edit'),
        ];
    }
}
