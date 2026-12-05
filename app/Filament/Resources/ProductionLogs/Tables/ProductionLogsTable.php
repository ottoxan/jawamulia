<?php

namespace App\Filament\Resources\ProductionLogs\Tables;

use App\Filament\Resources\ProductionLogs\ProductionLogResource;
use App\Models\ProductionDay;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductionLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('production_date', 'desc')
            ->recordUrl(fn (ProductionDay $record): string => ProductionLogResource::getUrl('sheet', ['record' => $record]))
            ->columns([
                TextColumn::make('production_date')
                    ->label('Tanggal Produksi')
                    ->date('l, d M Y')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('outputProduct.name')
                    ->label('Produk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tobaccoMaterial.name')
                    ->label('Bahan Tembakau')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('total_kg')
                    ->label('Total KG')
                    ->state(fn (ProductionDay $record): float => (float) ($record->total_kg ?? 0))
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, (floor((float) $state) == (float) $state) ? 0 : 2, ',', '.').' kg')
                    ->sortable(),
                TextColumn::make('total_btg')
                    ->label('Total BTG')
                    ->state(fn (ProductionDay $record): int => (int) ($record->total_btg ?? 0))
                    ->numeric()
                    ->suffix(' btg')
                    ->sortable(),
                TextColumn::make('total_str')
                    ->label('Total STR')
                    ->state(fn (ProductionDay $record): int => (int) ($record->total_str ?? 0))
                    ->numeric()
                    ->suffix(' btg')
                    ->sortable(),
                TextColumn::make('selisih')
                    ->label('Selisih Standar')
                    ->state(function (ProductionDay $record): string {
                        $kg = (float) ($record->total_kg ?? 0);
                        $real = (int) ($record->total_btg ?? 0) + (int) ($record->total_str ?? 0);
                        $eval = $record->evaluateStandard($kg, $real);

                        return match ($eval['status']) {
                            'below' => number_format($eval['diff'], 0, ',', '.'),
                            'above' => '+'.number_format($eval['diff'], 0, ',', '.'),
                            'within' => 'Sesuai',
                            default => '0',
                        };
                    })
                    ->badge()
                    ->color(function (ProductionDay $record): string {
                        $kg = (float) ($record->total_kg ?? 0);
                        $real = (int) ($record->total_btg ?? 0) + (int) ($record->total_str ?? 0);
                        $eval = $record->evaluateStandard($kg, $real);

                        return match ($eval['status']) {
                            'below' => 'danger',
                            'above' => 'warning',
                            'within' => 'success',
                            default => 'gray',
                        };
                    })
                    ->tooltip(function (ProductionDay $record): string {
                        $kg = (float) ($record->total_kg ?? 0);
                        $real = (int) ($record->total_btg ?? 0) + (int) ($record->total_str ?? 0);
                        $eval = $record->evaluateStandard($kg, $real);
                        $unit = $record->outputProduct?->unit ?? 'btg';
                        $targetText = $eval['std_min'] === $eval['std_max']
                            ? number_format($eval['std_min'], 0, ',', '.')
                            : number_format($eval['std_min'], 0, ',', '.').'–'.number_format($eval['std_max'], 0, ',', '.');

                        return "Target: {$targetText} {$unit} (Standar: {$record->getStandardRangeLabel()} {$unit}/kg)";
                    }),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->icon(fn (string $state): string => match ($state) {
                        'open' => 'heroicon-m-lock-open',
                        'closed' => 'heroicon-m-check-badge',
                        default => 'heroicon-m-question-mark-circle',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'open' => 'Terbuka',
                        'closed' => 'Ditutup',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'open' => 'warning',
                        'closed' => 'success',
                        default => 'gray',
                    }),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('open_sheet')
                    ->label('Buka Lembar')
                    ->icon('heroicon-o-table-cells')
                    ->color('primary')
                    ->url(fn (ProductionDay $record): string => ProductionLogResource::getUrl('sheet', ['record' => $record])),
                ActionGroup::make([
                    EditAction::make()
                        ->visible(fn (ProductionDay $record): bool => ! $record->isClosed()),
                    DeleteAction::make()
                        ->visible(fn (ProductionDay $record): bool => ! $record->isClosed()),
                ])
                    ->label('Aksi')
                    ->color('primary')
                    ->link(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
