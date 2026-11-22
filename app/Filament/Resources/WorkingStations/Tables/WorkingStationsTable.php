<?php

namespace App\Filament\Resources\WorkingStations\Tables;

use App\Models\WorkingStation;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WorkingStationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Meja')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('station_type')
                    ->label('Tipe Meja')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'giling' => 'Meja Giling',
                        'kemas' => 'Meja Kemas',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'giling' => 'primary',
                        'kemas' => 'info',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('job')
                    ->label('Pekerjaan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('max_employees')
                    ->label('Maksimal Karyawan')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('employees_count')
                    ->counts('employees')
                    ->label('Jumlah Karyawan')
                    ->formatStateUsing(fn ($state, WorkingStation $record): string => "{$state} / {$record->max_employees}")
                    ->badge()
                    ->color(fn ($state, WorkingStation $record): string => $state >= $record->max_employees ? 'danger' : 'success'),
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
