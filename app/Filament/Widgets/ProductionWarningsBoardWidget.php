<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\PackingLogs\PackingLogResource;
use App\Filament\Resources\ProductionLogs\ProductionLogResource;
use App\Models\PackingLog;
use App\Models\ProductionLog;
use App\Models\ProductionWarning;
use App\Services\ProductionDeviationService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class ProductionWarningsBoardWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Production Warnings Board')
            ->description('Monitoring status dan pesan anomali produksi (Log Giling & Log Kemas) terhadap standar.')
            ->query(fn (): Builder => ProductionWarning::query()
                ->with([
                    'productionDay',
                    'productionLog.station',
                    'packingDay',
                    'packingLog.station',
                    'employee',
                    'product',
                    'resolvedBy',
                ])
                ->orderByRaw("CASE status WHEN 'open' THEN 0 ELSE 1 END")
                ->latest('created_at'))
            ->headerActions([
                Action::make('sync_warnings')
                    ->label('Sinkronkan Anomali')
                    ->icon('heroicon-o-arrow-path')
                    ->color('gray')
                    ->action(function (): void {
                        abort_unless(auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']), 403);

                        $service = app(ProductionDeviationService::class);
                        $detected = 0;

                        ProductionLog::query()
                            ->with(['productionDay.outputProduct.productionStandard', 'employee'])
                            ->whereNotNull('production_day_id')
                            ->where(function (Builder $query): void {
                                $query->where('produced_qty', '>', 0)
                                    ->orWhere('rejected_qty', '>', 0);
                            })
                            ->chunkById(100, function ($logs) use ($service, &$detected): void {
                                foreach ($logs as $log) {
                                    if ($log->productionDay && $service->syncProductionLogWarning($log->productionDay, $log) !== null) {
                                        $detected++;
                                    }
                                }
                            });

                        PackingLog::query()
                            ->with(['packingDay.inputProduct', 'packingDay.outputProduct', 'employee'])
                            ->whereNotNull('packing_day_id')
                            ->where(function (Builder $query): void {
                                $query->where('packed_qty', '>', 0)
                                    ->orWhere('rejected_qty', '>', 0);
                            })
                            ->chunkById(100, function ($logs) use ($service, &$detected): void {
                                foreach ($logs as $log) {
                                    if ($log->packingDay && $service->syncPackingLogWarning($log->packingDay, $log) !== null) {
                                        $detected++;
                                    }
                                }
                            });

                        $this->dispatch('production-warning-updated');

                        Notification::make()
                            ->title('Sinkronisasi anomali selesai')
                            ->body("Terdeteksi {$detected} log produksi yang berada di luar standar.")
                            ->success()
                            ->send();
                    }),
            ])
            ->columns([
                TextColumn::make('source_type')
                    ->label('Sumber')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'giling' => 'Log Giling',
                        'kemas' => 'Log Kemas',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'giling' => 'primary',
                        'kemas' => 'info',
                        default => 'gray',
                    })
                    ->description(function (ProductionWarning $record): string {
                        $date = $record->source_type === 'kemas'
                            ? $record->packingDay?->packing_date
                            : $record->productionDay?->production_date;

                        return $date?->format('d M Y') ?? $record->created_at?->format('d M Y') ?? '-';
                    })
                    ->sortable(),
                TextColumn::make('employee.name')
                    ->label('Karyawan')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-')
                    ->description(function (ProductionWarning $record): string {
                        if ($record->source_type === 'kemas') {
                            $station = $record->packingLog?->station?->name ?? '-';
                            $batch = $record->packingLog?->batch_number ?? '-';

                            return "{$station} • Ambilan #{$batch}";
                        }

                        $station = $record->productionLog?->station?->name ?? '-';
                        $batch = $record->productionLog?->batch_number ?? '-';

                        return "{$station} • Ambilan #{$batch}";
                    }),
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('deviation_type')
                    ->label('Jenis Anomali')
                    ->badge()
                    ->icon(fn (string $state): string => match ($state) {
                        'below_min', 'shortage' => 'heroicon-m-arrow-trending-down',
                        'above_max' => 'heroicon-m-arrow-trending-up',
                        default => 'heroicon-m-exclamation-triangle',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'below_min' => 'Di Bawah Standar',
                        'above_max' => 'Di Atas Standar',
                        'shortage' => 'Kurang (Shortage)',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'below_min', 'shortage' => 'danger',
                        'above_max' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('actual_output')
                    ->label('Aktual / Selisih')
                    ->formatStateUsing(function ($state, ProductionWarning $record): string {
                        $unit = $record->source_type === 'kemas' ? 'btg' : ($record->product?->unit ?? 'btg');
                        $diff = (int) $record->diff;
                        $diffLabel = ($diff > 0 ? '+' : '').number_format($diff, 0, ',', '.');

                        return number_format((int) $state, 0, ',', '.')." {$unit} ({$diffLabel})";
                    })
                    ->description(function (ProductionWarning $record): string {
                        $unit = $record->source_type === 'kemas' ? 'btg' : ($record->product?->unit ?? 'btg');
                        $min = (int) $record->expected_min;
                        $max = (int) $record->expected_max;
                        $target = $min === $max
                            ? number_format($min, 0, ',', '.')
                            : number_format($min, 0, ',', '.').'–'.number_format($max, 0, ',', '.');

                        return "Target: {$target} {$unit}";
                    })
                    ->sortable(),
                TextColumn::make('message')
                    ->label('Pesan Anomali')
                    ->limit(65)
                    ->tooltip(fn (ProductionWarning $record): string => $record->message)
                    ->wrap(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->icon(fn (string $state): string => match ($state) {
                        'open' => 'heroicon-m-exclamation-circle',
                        'resolved' => 'heroicon-m-check-circle',
                        default => 'heroicon-m-question-mark-circle',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'open' => 'Belum Ditinjau',
                        'resolved' => 'Selesai',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'open' => 'danger',
                        'resolved' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('resolvedBy.name')
                    ->label('Ditinjau Oleh')
                    ->placeholder('-')
                    ->description(fn (ProductionWarning $record): ?string => $record->resolved_at?->format('d M Y H:i')),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'open' => 'Belum Ditinjau',
                        'resolved' => 'Selesai',
                    ]),
                SelectFilter::make('source_type')
                    ->label('Sumber')
                    ->options([
                        'giling' => 'Log Giling',
                        'kemas' => 'Log Kemas',
                    ]),
                SelectFilter::make('deviation_type')
                    ->label('Jenis Anomali')
                    ->options([
                        'below_min' => 'Di Bawah Standar',
                        'above_max' => 'Di Atas Standar',
                        'shortage' => 'Kurang (Shortage)',
                    ]),
            ])
            ->recordActions([
                Action::make('view_detail')
                    ->label('Detail')
                    ->icon('heroicon-o-information-circle')
                    ->color('gray')
                    ->modalHeading('Detail Anomali Produksi')
                    ->modalWidth(Width::Large)
                    ->modalContent(function (ProductionWarning $record): HtmlString {
                        $sourceLabel = $record->source_type === 'kemas' ? 'Log Kemas' : 'Log Giling';
                        $date = $record->source_type === 'kemas'
                            ? $record->packingDay?->packing_date?->translatedFormat('l, d M Y')
                            : $record->productionDay?->production_date?->translatedFormat('l, d M Y');
                        $dateText = e($date ?? '-');

                        $station = $record->source_type === 'kemas'
                            ? ($record->packingLog?->station?->name ?? '-')
                            : ($record->productionLog?->station?->name ?? '-');
                        $employee = e($record->employee?->name ?? '-').' ('.e($station).')';
                        $product = e($record->product?->name ?? '-');

                        $inputUnit = $record->source_type === 'kemas' ? 'btg' : 'kg';
                        $outputUnit = $record->source_type === 'kemas' ? 'btg' : ($record->product?->unit ?? 'btg');
                        $used = number_format((float) $record->material_used, floor((float) $record->material_used) == (float) $record->material_used ? 0 : 2, ',', '.');
                        $actual = number_format((int) $record->actual_output, 0, ',', '.');
                        $target = $record->expected_min === $record->expected_max
                            ? number_format((int) $record->expected_min, 0, ',', '.')
                            : number_format((int) $record->expected_min, 0, ',', '.').'–'.number_format((int) $record->expected_max, 0, ',', '.');
                        $diff = ((int) $record->diff > 0 ? '+' : '').number_format((int) $record->diff, 0, ',', '.');

                        $resolverInfo = $record->resolvedBy
                            ? e($record->resolvedBy->name).' ('.$record->resolved_at?->format('d M Y H:i').')'
                            : 'Belum ditinjau';

                        $message = nl2br(e($record->message));

                        $boxClass = in_array($record->deviation_type, ['below_min', 'shortage'], true)
                            ? 'border-red-200 bg-red-50 text-red-900 dark:border-red-500/30 dark:bg-red-950/40 dark:text-red-200'
                            : 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-500/30 dark:bg-amber-950/40 dark:text-amber-200';

                        return new HtmlString(<<<HTML
                            <div class="space-y-4 text-sm">
                                <div class="rounded-xl border p-4 leading-relaxed {$boxClass}">
                                    {$message}
                                </div>
                                <div class="grid grid-cols-2 gap-3 rounded-xl border border-stone-200/80 bg-stone-50/70 p-4 dark:border-white/10 dark:bg-white/5">
                                    <div><span class="text-xs text-stone-500">Sumber & Tanggal</span><div class="font-medium">{$sourceLabel} • {$dateText}</div></div>
                                    <div><span class="text-xs text-stone-500">Karyawan / Meja</span><div class="font-medium">{$employee}</div></div>
                                    <div><span class="text-xs text-stone-500">Produk</span><div class="font-medium">{$product}</div></div>
                                    <div><span class="text-xs text-stone-500">Bahan Diambil</span><div class="font-medium">{$used} {$inputUnit}</div></div>
                                    <div><span class="text-xs text-stone-500">Aktual vs Target</span><div class="font-medium">{$actual} {$outputUnit} (Target: {$target} {$outputUnit}, Selisih: {$diff})</div></div>
                                    <div><span class="text-xs text-stone-500">Ditinjau Oleh</span><div class="font-medium">{$resolverInfo}</div></div>
                                </div>
                            </div>
                        HTML);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Action::make('mark_resolved')
                    ->label('Selesai')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (ProductionWarning $record): bool => $record->isOpen())
                    ->requiresConfirmation()
                    ->modalHeading('Tandai Anomali Selesai')
                    ->modalDescription('Apakah anomali produksi ini sudah ditinjau dan selesai ditindaklanjuti?')
                    ->modalSubmitActionLabel('Ya, Selesai')
                    ->action(function (ProductionWarning $record): void {
                        abort_unless(auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']), 403);

                        $record->update([
                            'status' => 'resolved',
                            'resolved_by' => auth()->id(),
                            'resolved_at' => now(),
                        ]);

                        $this->dispatch('production-warning-updated');

                        Notification::make()
                            ->title('Anomali ditandai selesai')
                            ->success()
                            ->send();
                    }),
                Action::make('open_log')
                    ->label('Buka Log')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('primary')
                    ->visible(fn (ProductionWarning $record): bool => filled($record->production_day_id) || filled($record->packing_day_id))
                    ->url(function (ProductionWarning $record): string {
                        if ($record->source_type === 'kemas' && $record->packing_day_id) {
                            return PackingLogResource::getUrl('sheet', ['record' => $record->packing_day_id]);
                        }

                        return ProductionLogResource::getUrl('sheet', ['record' => $record->production_day_id]);
                    }),
            ])
            ->emptyStateHeading('Tidak ada anomali produksi')
            ->emptyStateDescription('Seluruh catatan produksi yang terekam masih berada dalam batas standar.');
    }
}
