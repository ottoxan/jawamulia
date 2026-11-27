<?php

namespace App\Filament\Resources\PackingLogs;

use App\Filament\Resources\PackingLogs\Pages\ListPackingLogs;
use App\Filament\Resources\PackingLogs\Pages\ManagePackingDay;
use App\Filament\Resources\PackingLogs\Schemas\PackingLogForm;
use App\Filament\Resources\PackingLogs\Tables\PackingLogsTable;
use App\Models\PackingDay;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PackingLogResource extends Resource
{
    protected static ?string $model = PackingDay::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBoxArrowDown;

    protected static ?string $label = 'Log Kemas';

    protected static ?string $pluralLabel = 'Log Kemas';

    protected static string|UnitEnum|null $navigationGroup = 'Produksi';

    public static function getEloquentQuery(): Builder
    {
        $approvedLogsScope = fn (Builder $query): Builder => $query->whereHas(
            'inputProductTransaction',
            fn (Builder $transactionQuery): Builder => $transactionQuery->where('status', 'approved')
        );

        return parent::getEloquentQuery()
            ->with(['inputProduct', 'outputProduct'])
            ->withSum(['logs as total_used' => $approvedLogsScope], 'product_used')
            ->withSum(['logs as total_packed' => $approvedLogsScope], 'packed_qty')
            ->withSum(['logs as total_rejected' => $approvedLogsScope], 'rejected_qty')
            ->withCount(['logs as batches_count' => $approvedLogsScope]);
    }

    public static function form(Schema $schema): Schema
    {
        return PackingLogForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PackingLogsTable::configure($table);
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
            'index' => ListPackingLogs::route('/'),
            'sheet' => ManagePackingDay::route('/{record}'),
        ];
    }
}
