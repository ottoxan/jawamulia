<?php

namespace App\Filament\Resources\ProductionLogs\Schemas;

use App\Models\Material;
use App\Models\Product;
use App\Models\ProductionDay;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ProductionLogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('production_date')
                    ->label('Tanggal Produksi')
                    ->default(today())
                    ->native(false)
                    ->required()
                    ->unique(
                        table: ProductionDay::class,
                        column: 'production_date',
                        ignorable: fn (?ProductionDay $record): ?ProductionDay => $record,
                    ),
                Select::make('output_product_id')
                    ->label('Produk Setengah Jadi')
                    ->options(fn (): array => Product::query()
                        ->where('product_type', 'semi-finished')
                        ->where('status', 'active')
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->native(false)
                    ->preload()
                    ->required(),
                Select::make('tobacco_material_id')
                    ->label('Bahan Tembakau')
                    ->options(fn (): array => Material::query()
                        ->where('material_type', 'baku')
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->native(false)
                    ->preload()
                    ->required(),
                Select::make('workingStations')
                    ->label('Meja Giling Aktif')
                    ->relationship(
                        name: 'workingStations',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query
                            ->where('station_type', 'giling')
                            ->orderBy('name'),
                    )
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->required()
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }
}
