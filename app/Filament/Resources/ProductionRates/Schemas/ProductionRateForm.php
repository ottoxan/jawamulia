<?php

namespace App\Filament\Resources\ProductionRates\Schemas;

use App\Models\Product;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ProductionRateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_id')
                    ->label('Produk')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->live()
                    ->unique(ignoreRecord: true)
                    ->validationMessages([
                        'unique' => 'Tarif untuk produk ini sudah terdaftar.',
                    ])
                    ->required(),
                TextInput::make('amount_per_unit')
                    ->label('Tarif per Unit')
                    ->numeric()
                    ->minValue(0)
                    ->step('0.01')
                    ->prefix('Rp')
                    ->suffix(function (Get $get): ?string {
                        $unit = Product::find($get('product_id'))?->unit;

                        return filled($unit) ? "/ {$unit}" : null;
                    })
                    ->required(),
            ]);
    }
}
