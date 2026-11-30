<?php

namespace App\Filament\Resources\PackingLogs\Schemas;

use App\Models\PackingDay;
use App\Models\Product;
use App\Models\ProductionStandards;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
                    ->live()
                    ->afterStateUpdated(function ($state, Set $set): void {
                        $standard = self::getOutputStandard($state);

                        if ($standard !== null) {
                            $set('sticks_per_pack', $standard);
                        }
                    })
                    ->required(),
                TextInput::make('sticks_per_pack')
                    ->label('Isi per Bungkus')
                    ->integer()
                    ->minValue(1)
                    ->default(12)
                    ->disabled(fn (Get $get): bool => self::getOutputStandard($get('output_product_id')) !== null)
                    ->dehydrated()
                    ->dehydrateStateUsing(function ($state, Get $get, ?PackingDay $record): int {
                        if ($record !== null && (int) $get('output_product_id') === (int) $record->output_product_id) {
                            return (int) $record->sticks_per_pack;
                        }

                        $standard = self::getOutputStandard($get('output_product_id'));

                        return $standard ?? (int) $state;
                    })
                    ->required()
                    ->suffix(function (Get $get): string {
                        $unit = Product::find($get('output_product_id'))?->unit ?? 'bks';

                        return "btg / {$unit}";
                    })
                    ->helperText(function (Get $get): ?string {
                        if (! filled($get('output_product_id'))) {
                            return null;
                        }

                        if (self::getOutputStandard($get('output_product_id')) !== null) {
                            return 'Otomatis mengikuti Standar Produksi produk ini.';
                        }

                        return 'Standar Produksi belum diatur untuk produk ini — silakan isi manual.';
                    }),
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

    protected static function getOutputStandard(mixed $productId): ?int
    {
        if (! filled($productId)) {
            return null;
        }

        $min = ProductionStandards::query()
            ->where('product_id', $productId)
            ->value('min');

        return $min !== null ? (int) $min : null;
    }
}
