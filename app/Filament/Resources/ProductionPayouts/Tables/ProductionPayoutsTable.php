<?php

namespace App\Filament\Resources\ProductionPayouts\Tables;

use App\Models\ProductionPayout;
use App\Models\User;
use App\Services\ProductionPayoutService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ProductionPayoutsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('work_date', 'desc')
            ->columns([
                TextColumn::make('work_date')
                    ->label('Tanggal Kerja')
                    ->date('D, d M Y')
                    ->sortable(),
                TextColumn::make('employee.name')
                    ->label('Karyawan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('station.name')
                    ->label('No Meja')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('source_type')
                    ->label('Sumber')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        ProductionPayout::SOURCE_GILING => 'Giling',
                        ProductionPayout::SOURCE_KEMAS => 'Kemas',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        ProductionPayout::SOURCE_GILING => 'warning',
                        ProductionPayout::SOURCE_KEMAS => 'info',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('produced_qty')
                    ->label('Output')
                    ->alignEnd()
                    ->formatStateUsing(function ($state, ProductionPayout $record): string {
                        $unit = $record->product?->unit ?? 'unit';

                        return number_format((int) $state, 0, ',', '.')." {$unit}";
                    })
                    ->sortable(),
                TextColumn::make('rate')
                    ->label('Tarif')
                    ->alignEnd()
                    ->formatStateUsing(fn ($state): string => app(ProductionPayoutService::class)->formatRupiah($state))
                    ->sortable(),
                TextColumn::make('total_amount')
                    ->label('Total Upah')
                    ->alignEnd()
                    ->weight('semibold')
                    ->formatStateUsing(fn ($state): string => app(ProductionPayoutService::class)->formatRupiah($state))
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        ProductionPayout::STATUS_PAID => 'Sudah Dibayar',
                        ProductionPayout::STATUS_UNPAID => 'Belum Dibayar',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        ProductionPayout::STATUS_PAID => 'success',
                        ProductionPayout::STATUS_UNPAID => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('paid_at')
                    ->label('Dibayar Pada')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('paidBy.name')
                    ->label('Dibayar Oleh')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('source_type')
                    ->label('Sumber')
                    ->options([
                        ProductionPayout::SOURCE_GILING => 'Giling',
                        ProductionPayout::SOURCE_KEMAS => 'Kemas',
                    ]),
                SelectFilter::make('station_id')
                    ->label('Meja Kerja')
                    ->relationship('station', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('product_id')
                    ->label('Produk')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload(),
                Filter::make('work_date_range')
                    ->label('Rentang Tanggal')
                    ->schema([
                        DatePicker::make('from')->label('Dari Tanggal'),
                        DatePicker::make('until')->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                filled($data['from'] ?? null),
                                fn (Builder $q): Builder => $q->whereDate('work_date', '>=', $data['from']),
                            )
                            ->when(
                                filled($data['until'] ?? null),
                                fn (Builder $q): Builder => $q->whereDate('work_date', '<=', $data['until']),
                            );
                    }),
            ])
            ->recordActions([
                Action::make('mark_paid')
                    ->label('Tandai Dibayar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (ProductionPayout $record): bool => $record->isUnpaid())
                    ->requiresConfirmation()
                    ->modalHeading('Tandai Catatan Upah Sudah Dibayar?')
                    ->modalDescription(fn (ProductionPayout $record): string => 'Menandai upah '.$record->employee?->name.' tanggal '.$record->work_date->translatedFormat('d M Y').' sebesar '.app(ProductionPayoutService::class)->formatRupiah($record->total_amount).' sebagai Sudah Dibayar.')
                    ->action(function (ProductionPayout $record): void {
                        abort_unless(auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']), 403);

                        /** @var User $user */
                        $user = auth()->user();
                        app(ProductionPayoutService::class)->markAsPaid([$record->id], $user);

                        Notification::make()
                            ->title('Upah ditandai sudah dibayar')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_mark_paid')
                        ->label('Tandai Sudah Dibayar')
                        ->icon('heroicon-o-banknotes')
                        ->color('success')
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records): void {
                            abort_unless(auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']), 403);

                            /** @var User $user */
                            $user = auth()->user();
                            $updated = app(ProductionPayoutService::class)->markAsPaid(
                                $records->pluck('id')->all(),
                                $user,
                            );

                            Notification::make()
                                ->title('Upah ditandai sudah dibayar')
                                ->body("{$updated} catatan harian berhasil ditandai sebagai Sudah Dibayar.")
                                ->success()
                                ->send();
                        }),
                ]),
            ]);
    }
}
