<?php

namespace App\Filament\Resources\ProductionRates\Tables;

use App\Models\ProductionRate;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductionRatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.code')
                    ->label('Kode Produk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('product.product_type')
                    ->label('Jenis Produk')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'semi-finished' => 'Setengah Jadi (Giling)',
                        'finished' => 'Barang Jadi (Kemas)',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'semi-finished' => 'warning',
                        'finished' => 'success',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('amount_per_unit')
                    ->label('Tarif per Unit')
                    ->formatStateUsing(function ($state, ProductionRate $record): string {
                        $value = (float) $state;
                        $decimals = floor($value) == $value ? 0 : 2;
                        $formatted = number_format($value, $decimals, ',', '.');
                        $unit = $record->product?->unit ?? 'unit';

                        return "Rp {$formatted} / {$unit}";
                    })
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Terakhir Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
