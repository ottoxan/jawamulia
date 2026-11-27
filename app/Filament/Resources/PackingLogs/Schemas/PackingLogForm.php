<?php

namespace App\Filament\Resources\PackingLogs\Schemas;

use App\Models\PackingDay;
use App\Models\Product;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class PackingLogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('packing_date')
                    ->label('Tanggal Kemas')
                    ->default(today())
                    ->native(false)
                    ->required()
                    ->unique(
                        table: PackingDay::class,
                        column: 'packing_date',
                        ignorable: fn (?PackingDay $record): ?PackingDay => $record,
                    ),
                Select::make('input_product_id')
                    ->label('Produk Setengah Jadi (Input)')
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
                Select::make('output_product_id')
                    ->label('Produk Barang Jadi (Output)')
                    ->options(fn (): array => Product::query()
                        ->where('product_type', 'finished')
                        ->where('status', 'active')
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->native(false)
                    ->preload()
                    ->required(),
                TextInput::make('sticks_per_pack')
                    ->label('Isi per Bungkus')
                    ->integer()
                    ->minValue(1)
                    ->default(12)
                    ->required()
                    ->suffix('btg / bks'),
                Select::make('workingStations')
                    ->label('Meja Kemas Aktif')
                    ->relationship(
                        name: 'workingStations',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query
                            ->where('station_type', 'kemas')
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
