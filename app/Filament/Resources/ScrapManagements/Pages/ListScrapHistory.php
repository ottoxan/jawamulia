<?php

namespace App\Filament\Resources\ScrapManagements\Pages;

use App\Filament\Resources\ScrapManagements\ScrapManagementResource;
use App\Filament\Resources\ScrapManagements\Tables\ScrapManagementsTable;
use App\Models\Material;
use App\Models\MaterialTransaction;
use App\Models\ScrapItem;
use App\Models\ScrapRecord;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

class ListScrapHistory extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = ScrapManagementResource::class;

    protected string $view = 'filament.resources.scrap-managements.pages.list-scrap-history';

    public function getTitle(): string|Htmlable
    {
        return 'Riwayat Pembongkaran Scrap';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali ke Scrap Management')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(ScrapManagementResource::getUrl('index')),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                ScrapRecord::query()->with(['product', 'scrappedBy', 'items.material', 'items.materialTransaction'])
            )
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('scrap_date')
                    ->label('Tanggal Bongkar')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('product.code')
                    ->label('Kode Produk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('product.name')
                    ->label('Nama Produk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('rejected_qty')
                    ->label('Jumlah Dibongkar')
                    ->formatStateUsing(fn ($state, ScrapRecord $record): string => number_format((int) $state, 0, ',', '.').' '.($record->product?->unit ?? ''))
                    ->badge()
                    ->color('danger')
                    ->sortable(),
                TextColumn::make('items.material.name')
                    ->label('Bahan Dikembalikan')
                    ->listWithLineBreaks()
                    ->searchable(),
                TextColumn::make('recovered_quantities')
                    ->label('Hasil Tembakau')
                    ->getStateUsing(fn (ScrapRecord $record): array => $record->items
                        ->map(fn (ScrapItem $item): string => number_format((float) $item->recovered_qty, (floor((float) $item->recovered_qty) == (float) $item->recovered_qty) ? 0 : 2, ',', '.').' gram')
                        ->all())
                    ->listWithLineBreaks()
                    ->badge()
                    ->color('success'),
                TextColumn::make('transaction_status')
                    ->label('Status')
                    ->state(fn (ScrapRecord $record): string => $record->getTransactionStatus())
                    ->badge()
                    ->icon(fn (string $state): string => match ($state) {
                        'pending' => 'heroicon-m-clock',
                        'approved' => 'heroicon-m-check',
                        'rejected' => 'heroicon-m-x-mark',
                        default => 'heroicon-m-clock',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Menunggu Konfirmasi',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('rejection_reason')
                    ->label('Alasan Penolakan')
                    ->state(fn (ScrapRecord $record): ?string => $record->getRejectionReason())
                    ->limit(40)
                    ->color('danger')
                    ->placeholder('-'),
                TextColumn::make('scrappedBy.name')
                    ->label('Dikelola Oleh')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('notes')
                    ->label('Catatan')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->label('Dibuat Pada')
                    ->dateTime('d M Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Transaksi')
                    ->options([
                        'pending' => 'Menunggu Konfirmasi',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak (Perlu Revisi)',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (blank($data['value'] ?? null)) {
                            return $query;
                        }

                        return $query->whereHas(
                            'items.materialTransaction',
                            fn (Builder $txQuery): Builder => $txQuery->where('status', $data['value'])
                        );
                    }),
            ])
            ->recordActions([
                Action::make('view_rejection')
                    ->label('Alasan')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('danger')
                    ->visible(fn (ScrapRecord $record): bool => $record->getTransactionStatus() === 'rejected' && filled($record->getRejectionReason()))
                    ->modalIcon('heroicon-o-exclamation-triangle')
                    ->modalIconColor('danger')
                    ->modalHeading('Alasan Penolakan dari Gudang Bahan')
                    ->modalDescription(fn (ScrapRecord $record): string => "{$record->product?->name} • {$record->rejected_qty} {$record->product?->unit}")
                    ->modalWidth(Width::Medium)
                    ->modalContent(fn (ScrapRecord $record): HtmlString => new HtmlString(
                        '<div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm leading-relaxed text-red-900 dark:border-red-500/30 dark:bg-red-950/40 dark:text-red-200">'
                        .nl2br(e((string) $record->getRejectionReason())).
                        '</div>'
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Action::make('revise_scrap')
                    ->label('Revisi')
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->visible(fn (ScrapRecord $record): bool => $record->getTransactionStatus() === 'rejected' && (auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']) ?? false))
                    ->modalHeading(fn (ScrapRecord $record): string => 'Revisi Scrap — '.($record->product?->name ?? 'Produk'))
                    ->modalDescription('Perbarui bahan tujuan atau hasil gramasi tembakau sesuai alasan penolakan, lalu kirim ulang ke Transaksi Bahan.')
                    ->modalWidth(Width::Large)
                    ->modalSubmitActionLabel('Kirim Ulang Revisi')
                    ->fillForm(function (ScrapRecord $record): array {
                        $item = $record->getPrimaryItem();

                        return [
                            'material_id' => $item?->material_id,
                            'recovered_qty' => $item ? (float) $item->recovered_qty : null,
                            'notes' => $record->notes,
                        ];
                    })
                    ->schema([
                        TextEntry::make('rejection_reason_notice')
                            ->label('Alasan Penolakan')
                            ->state(fn (ScrapRecord $record): string => $record->getRejectionReason() ?? '-')
                            ->color('danger')
                            ->visible(fn (ScrapRecord $record): bool => filled($record->getRejectionReason())),
                        Select::make('material_id')
                            ->label('Bahan Tembakau Tujuan')
                            ->options(fn (): array => Material::query()
                                ->where('material_type', 'baku')
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (Material $material): array => [
                                    $material->id => "{$material->name} ({$material->unit})",
                                ])
                                ->all())
                            ->native(false)
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required(),
                        TextInput::make('recovered_qty')
                            ->label('Hasil Tembakau (gram)')
                            ->numeric()
                            ->minValue(0.01)
                            ->step('0.01')
                            ->suffix('gram')
                            ->live(onBlur: true)
                            ->required()
                            ->helperText(fn (Get $get): string => ScrapManagementsTable::buildConversionHelperText($get('material_id'), (float) ($get('recovered_qty') ?? 0))),
                        Textarea::make('notes')
                            ->label('Catatan Revisi')
                            ->rows(3),
                    ])
                    ->action(function (ScrapRecord $record, array $data): void {
                        abort_unless(auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']), 403);

                        $recoveredGrams = (float) $data['recovered_qty'];
                        $notes = filled($data['notes'] ?? null) ? (string) $data['notes'] : null;

                        DB::transaction(function () use ($record, $data, $recoveredGrams, $notes): void {
                            $item = $record->items()->with('materialTransaction')->first();

                            if (! $item || ! $item->material_transaction_id) {
                                Notification::make()
                                    ->title('Data transaksi bahan tidak ditemukan')
                                    ->danger()
                                    ->send();

                                return;
                            }

                            $lockedTransaction = MaterialTransaction::query()
                                ->whereKey($item->material_transaction_id)
                                ->lockForUpdate()
                                ->first();

                            if (! $lockedTransaction || $lockedTransaction->status !== 'rejected') {
                                Notification::make()
                                    ->title('Transaksi tidak berstatus ditolak')
                                    ->warning()
                                    ->send();

                                return;
                            }

                            $material = Material::findOrFail($data['material_id']);
                            $materialReturnQty = ScrapManagementsTable::calculateMaterialReturnQty($material, $recoveredGrams);

                            if ($materialReturnQty <= 0) {
                                Notification::make()
                                    ->title('Jumlah hasil tembakau terlalu kecil')
                                    ->body("Setelah konversi ke satuan {$material->unit}, jumlah menjadi 0. Harap masukkan minimal 10 gram untuk bahan bersatuan kg.")
                                    ->warning()
                                    ->send();

                                return;
                            }

                            $record->update([
                                'notes' => $notes,
                            ]);

                            $item->update([
                                'material_id' => $material->id,
                                'recovered_qty' => $recoveredGrams,
                            ]);

                            $productName = $record->product?->name ?? 'Produk';
                            $productUnit = $record->product?->unit ?? '';
                            $noteSuffix = $notes ? " Catatan revisi: {$notes}" : '';

                            $lockedTransaction->update([
                                'material_id' => $material->id,
                                'quantity' => $materialReturnQty,
                                'status' => 'pending',
                                'notes' => "Revisi pengembalian tembakau dari pembongkaran scrap #{$record->id} ({$record->rejected_qty} {$productUnit} {$productName}, hasil {$recoveredGrams} gram).{$noteSuffix}",
                            ]);

                            Notification::make()
                                ->title('Revisi scrap berhasil dikirim ulang')
                                ->body("Transaksi bahan masuk ({$recoveredGrams} gram {$material->name}) telah dikembalikan ke status Menunggu Konfirmasi.")
                                ->success()
                                ->send();
                        });
                    }),
            ]);
    }
}
