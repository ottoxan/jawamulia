<?php

namespace App\Filament\Resources\MaterialTransactions\Schemas;

use App\Models\Material;
use App\Models\MaterialStock;
use App\Models\MaterialTransaction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class MaterialTransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('material_id')
                    ->label('Bahan')
                    ->relationship('material', 'name')
                    ->searchable()
                    ->native(false)
                    ->preload()
                    ->columnSpan(2)
                    ->live()
                    ->required(),
                TextEntry::make('available_stock')
                    ->label('Stok Tersedia')
                    ->columnSpan(2)
                    ->visible(fn (Get $get): bool => filled($get('material_id')) && $get('transaction_type') === 'out')
                    ->badge()
                    ->color(fn (Get $get, ?MaterialTransaction $record): string => self::getAvailableStock((int) $get('material_id'), $record?->id)['available'] > 0 ? 'success' : 'danger')
                    ->state(function (Get $get, ?MaterialTransaction $record): string {
                        $material = Material::find($get('material_id'));
                        $unit = $material?->unit ?? 'unit';
                        $stock = self::getAvailableStock((int) $get('material_id'), $record?->id);

                        return self::formatNumber($stock['good'])." {$unit}";
                    })
                    ->helperText(function (Get $get, ?MaterialTransaction $record): ?string {
                        $material = Material::find($get('material_id'));
                        $unit = $material?->unit ?? 'unit';
                        $stock = self::getAvailableStock((int) $get('material_id'), $record?->id);

                        if ($stock['pending'] <= 0) {
                            return null;
                        }

                        return 'Pending keluar: '.self::formatNumber($stock['pending'])." {$unit} • "
                            .'Estimasi sisa: '.self::formatNumber($stock['available'])." {$unit}";
                    }),
                TextInput::make('quantity')
                    ->label('Jumlah')
                    ->required()
                    ->numeric()
                    ->step('any')
                    ->minValue(0.01)
                    ->maxValue(function (Get $get, ?MaterialTransaction $record): ?float {
                        if (! filled($get('material_id')) || $get('transaction_type') !== 'out') {
                            return null;
                        }

                        return self::getAvailableStock((int) $get('material_id'), $record?->id)['available'];
                    })
                    ->validationMessages([
                        'min' => 'Jumlah harus lebih besar dari 0.',
                        'max' => 'Jumlah keluar melebihi stok yang tersedia.',
                    ])
                    ->columnSpan(1)
                    ->suffix(fn (Get $get): ?string => Material::find($get('material_id'))?->unit),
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
                Textarea::make('notes')
                    ->columnSpan(2)
                    ->label('Catatan'),
                TextEntry::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d M y H:i')
                    ->visible(fn (?MaterialTransaction $record): bool => filled($record?->created_at)),
                Hidden::make('created_by')
                    ->default(fn (): ?int => auth()->id()),
            ])->columns(2);
    }

    /**
     * @return array{good: float, pending: float, available: float}
     */
    protected static function getAvailableStock(int $materialId, ?int $ignoreTransactionId = null): array
    {
        if ($materialId <= 0) {
            return ['good' => 0.0, 'pending' => 0.0, 'available' => 0.0];
        }

        $good = (float) (MaterialStock::query()
            ->where('material_id', $materialId)
            ->value('quantity') ?? 0);

        $pending = (float) MaterialTransaction::query()
            ->where('material_id', $materialId)
            ->where('transaction_type', 'out')
            ->where('status', 'pending')
            ->when($ignoreTransactionId, fn ($query) => $query->whereKeyNot($ignoreTransactionId))
            ->sum('quantity');

        return [
            'good' => $good,
            'pending' => $pending,
            'available' => round(max(0.0, $good - $pending), 2),
        ];
    }

    protected static function formatNumber(float $value): string
    {
        return number_format($value, floor($value) == $value ? 0 : 2, ',', '.');
    }
}
