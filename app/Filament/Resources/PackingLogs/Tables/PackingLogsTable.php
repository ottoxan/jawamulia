<?php

namespace App\Filament\Resources\PackingLogs\Tables;

use App\Filament\Resources\PackingLogs\PackingLogResource;
use App\Models\PackingDay;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PackingLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('packing_date', 'desc')
            ->recordUrl(fn (PackingDay $record): string => PackingLogResource::getUrl('sheet', ['record' => $record]))
            ->columns([
                TextColumn::make('packing_date')
                    ->label('Tanggal Kemas')
                    ->date('l, d M Y')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('inputProduct.name')
                    ->label('Batangan (Input)')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('outputProduct.name')
                    ->label('Produk Jadi (Output)')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('total_used')
                    ->label('Batang Diambil')
                    ->state(fn (PackingDay $record): int => (int) ($record->total_used ?? 0))
                    ->numeric()
                    ->suffix(' btg')
                    ->sortable(),
                TextColumn::make('total_packed')
                    ->label('Hasil Kemas')
                    ->state(fn (PackingDay $record): int => (int) ($record->total_packed ?? 0))
                    ->formatStateUsing(fn ($state, PackingDay $record): string => number_format((int) $state, 0, ',', '.').' '.($record->outputProduct?->unit ?? 'bks'))
                    ->sortable(),
                TextColumn::make('total_rejected')
                    ->label('Sortir / Reject')
                    ->state(fn (PackingDay $record): int => (int) ($record->total_rejected ?? 0))
                    ->numeric()
                    ->suffix(' btg')
                    ->sortable(),
                TextColumn::make('selisih')
                    ->label('Selisih Batang')
                    ->state(function (PackingDay $record): int {
                        $used = (int) ($record->total_used ?? 0);
                        $real = ((int) ($record->total_packed ?? 0) * $record->sticks_per_pack) + (int) ($record->total_rejected ?? 0);

                        return $real - $used;
                    })
                    ->badge()
                    ->color(fn (int $state): string => $state < 0 ? 'danger' : 'success'),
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
                    ->url(fn (PackingDay $record): string => PackingLogResource::getUrl('sheet', ['record' => $record])),

                ActionGroup::make([
                    EditAction::make()
                        ->visible(fn (PackingDay $record): bool => ! $record->isClosed()),
                    DeleteAction::make()
                        ->visible(fn (PackingDay $record): bool => ! $record->isClosed()),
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
