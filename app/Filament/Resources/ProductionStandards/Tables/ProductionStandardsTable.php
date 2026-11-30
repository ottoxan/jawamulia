<?php

namespace App\Filament\Resources\ProductionStandards\Tables;

use App\Models\ProductionStandards;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductionStandardsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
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
                TextColumn::make('min')
                    ->label('Minimal / Standar')
                    ->formatStateUsing(function ($state, ProductionStandards $record): string {
                        $formatted = number_format((int) $state, 0, ',', '.');
                        $unit = $record->product?->unit ?? 'btg';

                        if ($record->product?->product_type === 'finished') {
                            return "{$formatted} btg/{$unit}";
                        }

                        return "{$formatted} {$unit}/kg";
                    })
                    ->sortable(),
                TextColumn::make('max')
                    ->label('Maksimal')
                    ->formatStateUsing(function ($state, ProductionStandards $record): string {
                        if ($record->product?->product_type === 'finished') {
                            return '—';
                        }

                        $formatted = number_format((int) $state, 0, ',', '.');
                        $unit = $record->product?->unit ?? 'btg';

                        return "{$formatted} {$unit}/kg";
                    })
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
