<?php

namespace App\Filament\Resources\ProductionLogs;

use App\Filament\Resources\ProductionLogs\Pages\ListProductionLogs;
use App\Filament\Resources\ProductionLogs\Pages\ManageProductionDay;
use App\Filament\Resources\ProductionLogs\Schemas\ProductionLogForm;
use App\Filament\Resources\ProductionLogs\Tables\ProductionLogsTable;
use App\Models\ProductionDay;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ProductionLogResource extends Resource
{
    protected static ?string $model = ProductionDay::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $label = 'Log Giling';

    protected static ?string $pluralLabel = 'Log Giling';

    protected static string|UnitEnum|null $navigationGroup = 'Produksi';

    public static function getEloquentQuery(): Builder
    {
        $approvedLogsScope = fn (Builder $query): Builder => $query->whereHas(
            'materialTransaction',
            fn (Builder $transactionQuery): Builder => $transactionQuery->where('status', 'approved')
        );

        return parent::getEloquentQuery()
            ->with(['outputProduct.productionStandard', 'tobaccoMaterial'])
            ->withSum(['logs as total_kg' => $approvedLogsScope], 'tobacco_used')
            ->withSum(['logs as total_btg' => $approvedLogsScope], 'produced_qty')
            ->withSum(['logs as total_str' => $approvedLogsScope], 'rejected_qty')
            ->withCount(['logs as batches_count' => $approvedLogsScope]);
    }

    public static function form(Schema $schema): Schema
    {
        return ProductionLogForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductionLogsTable::configure($table);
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
            'index' => ListProductionLogs::route('/'),
            'sheet' => ManageProductionDay::route('/{record}'),
        ];
    }
}
