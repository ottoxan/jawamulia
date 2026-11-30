<?php

namespace App\Filament\Resources\ProductionStandards\Schemas;

use App\Models\Product;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class ProductionStandardsForm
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
                    ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                        if (self::isFinishedProduct($state)) {
                            $set('max', $get('min'));
                        }
                    })
                    ->required(),
                TextInput::make('min')
                    ->label(function (Get $get): string {
                        $product = Product::find($get('product_id'));

                        if ($product?->product_type === 'finished') {
                            return 'Standar Isi per '.ucfirst($product->unit ?? 'Bungkus');
                        }

                        return 'Minimal';
                    })
                    ->integer()
                    ->minValue(1)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                        if (self::isFinishedProduct($get('product_id'))) {
                            $set('max', $state);
                        }
                    })
                    ->required()
                    ->suffix(function (Get $get): ?string {
                        $product = Product::find($get('product_id'));

                        if (! $product) {
                            return null;
                        }

                        if ($product->product_type === 'finished') {
                            return 'btg / '.($product->unit ?? 'bks');
                        }

                        return ($product->unit ?? 'btg').' / kg';
                    }),
                TextInput::make('max')
                    ->label('Maksimal')
                    ->integer()
                    ->minValue(1)
                    ->hidden(fn (Get $get): bool => self::isFinishedProduct($get('product_id')))
                    ->dehydrated()
                    ->dehydrateStateUsing(fn ($state, Get $get): mixed => self::isFinishedProduct($get('product_id')) ? $get('min') : $state)
                    ->gte(fn (Get $get): ?string => self::isFinishedProduct($get('product_id')) ? null : 'min')
                    ->required(fn (Get $get): bool => ! self::isFinishedProduct($get('product_id')))
                    ->suffix(function (Get $get): ?string {
                        $product = Product::find($get('product_id'));

                        if (! $product) {
                            return null;
                        }

                        return ($product->unit ?? 'btg').' / kg';
                    }),
            ]);
    }

    protected static function isFinishedProduct(mixed $productId): bool
    {
        if (! filled($productId)) {
            return false;
        }

        return Product::query()
            ->whereKey($productId)
            ->where('product_type', 'finished')
            ->exists();
    }
}
