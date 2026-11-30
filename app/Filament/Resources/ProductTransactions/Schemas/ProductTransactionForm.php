<?php

namespace App\Filament\Resources\ProductTransactions\Schemas;

use App\Models\Product;
use App\Models\ProductStock;
use App\Models\ProductTransaction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ProductTransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_id')
                    ->label('Produk')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->native(false)
                    ->preload()
                    ->columnSpan(2)
                    ->live()
                    ->required(),
                ToggleButtons::make('stock_type')
                    ->label('Tipe Stok')
                    ->columnSpan(2)
                    ->live()
                    ->default('good')
                    ->options([
                        'good' => 'Bagus (Good)',
                        'rejected' => 'Rusak (Rejected)',
                    ])
                    ->colors([
                        'good' => 'success',
                        'rejected' => 'danger',
                    ])
                    ->inline()
                    ->required(),
                TextEntry::make('available_stock')
                    ->label('Stok Tersedia')
                    ->columnSpan(2)
                    ->visible(fn (Get $get): bool => filled($get('product_id')) && $get('transaction_type') === 'out')
                    ->badge()
                    ->color(fn (Get $get, ?ProductTransaction $record): string => self::getAvailableStock((int) $get('product_id'), (string) ($get('stock_type') ?? 'good'), $record?->id)['available'] > 0 ? 'success' : 'danger')
                    ->state(function (Get $get, ?ProductTransaction $record): string {
                        $product = Product::find($get('product_id'));
                        $unit = $product?->unit ?? 'unit';
                        $stock = self::getAvailableStock((int) $get('product_id'), (string) ($get('stock_type') ?? 'good'), $record?->id);

                        return number_format($stock['current'], 0, ',', '.')." {$unit}";
                    })
                    ->helperText(function (Get $get, ?ProductTransaction $record): ?string {
                        $product = Product::find($get('product_id'));
                        $unit = $product?->unit ?? 'unit';
                        $stock = self::getAvailableStock((int) $get('product_id'), (string) ($get('stock_type') ?? 'good'), $record?->id);

                        if ($stock['pending'] <= 0) {
                            return null;
                        }

                        return 'Pending keluar: '.number_format($stock['pending'], 0, ',', '.')." {$unit} • "
                            .'Estimasi sisa: '.number_format($stock['available'], 0, ',', '.')." {$unit}";
                    }),
                TextInput::make('quantity')
                    ->label('Jumlah')
                    ->required()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(function (Get $get, ?ProductTransaction $record): ?int {
                        if (! filled($get('product_id')) || $get('transaction_type') !== 'out') {
                            return null;
                        }

                        return self::getAvailableStock((int) $get('product_id'), (string) ($get('stock_type') ?? 'good'), $record?->id)['available'];
                    })
                    ->validationMessages([
                        'min' => 'Jumlah harus minimal 1.',
                        'max' => 'Jumlah keluar melebihi stok yang tersedia.',
                    ])
                    ->columnSpan(1)
                    ->suffix(fn (Get $get): ?string => Product::find($get('product_id'))?->unit),
                ToggleButtons::make('transaction_type')
                    ->label('Jenis Transaksi')
                    ->columnSpan(1)
                    ->live()
                    ->options([
                        'in' => 'Masuk',
                        'out' => 'Keluar',
                    ])
                    ->icons([
                        'in' => 'heroicon-m-arrow-right-end-on-rectangle',
                        'out' => 'heroicon-m-arrow-left-start-on-rectangle',
                    ])
                    ->colors([
                        'in' => 'success',
                        'out' => 'danger',
                    ])
                    ->inline()
                    ->required(),
                DatePicker::make('transaction_date')
                    ->label('Tanggal Transaksi')
                    ->native(false)
                    ->default(now())
                    ->columnSpan(2)
                    ->required(),
                Textarea::make('notes')
                    ->columnSpan(2)
                    ->label('Catatan'),
                TextEntry::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d M y H:i')
                    ->visible(fn (?ProductTransaction $record): bool => filled($record?->created_at)),
                Hidden::make('created_by')
                    ->default(fn (): ?int => auth()->id()),
            ])->columns(2);
    }

    /**
     * @return array{current: int, pending: int, available: int}
     */
    protected static function getAvailableStock(int $productId, string $stockType = 'good', ?int $ignoreTransactionId = null): array
    {
        if ($productId <= 0) {
            return ['current' => 0, 'pending' => 0, 'available' => 0];
        }

        $current = (int) (ProductStock::query()
            ->where('product_id', $productId)
            ->where('stock_type', $stockType)
            ->value('quantity') ?? 0);

        $pending = (int) ProductTransaction::query()
            ->where('product_id', $productId)
            ->where('stock_type', $stockType)
            ->where('transaction_type', 'out')
            ->where('status', 'pending')
            ->when($ignoreTransactionId, fn ($query) => $query->whereKeyNot($ignoreTransactionId))
            ->sum('quantity');

        return [
            'current' => $current,
            'pending' => $pending,
            'available' => max(0, $current - $pending),
        ];
    }
}
