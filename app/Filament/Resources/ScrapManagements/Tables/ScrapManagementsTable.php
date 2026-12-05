<?php

namespace App\Filament\Resources\ScrapManagements\Tables;

use App\Models\Material;
use App\Models\MaterialTransaction;
use App\Models\ProductStock;
use App\Models\ProductTransaction;
use App\Models\ScrapRecord;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

class ScrapManagementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Daftar Produk Rusak (Scrap)')
            ->description('Daftar produk dengan tipe stok rusak yang siap dibongkar. Hasil tembakau akan dikirim ke Transaksi Bahan (Menunggu Konfirmasi) sebelum masuk ke Stok Bahan.')
            ->defaultSort('quantity', 'desc')
            ->columns([
                TextColumn::make('product.code')
                    ->label('Kode Produk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('product.name')
                    ->label('Nama Produk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('product.product_type')
                    ->label('Jenis Produk')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'semi-finished' => 'Setengah Jadi',
                        'finished' => 'Barang Jadi',
                        default => $state,
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('stock_type')
                    ->label('Tipe Stok')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'rejected' => 'Rusak (Rejected)',
                        default => $state,
                    })
                    ->color('danger'),
                TextColumn::make('quantity')
                    ->label('Stok Rusak')
                    ->badge()
                    ->formatStateUsing(fn ($state, ProductStock $record): string => number_format((int) $state, 0, ',', '.').' '.($record->product?->unit ?? ''))
                    ->color(fn ($state): string => (int) $state > 0 ? 'danger' : 'gray')
                    ->sortable(),
                TextColumn::make('scrap_status')
                    ->label('Status Transaksi')
                    ->state(function (ProductStock $record): string {
                        $records = $record->product?->scrapRecords ?? collect();
                        $rejectedCount = $records->filter(fn (ScrapRecord $r): bool => $r->getTransactionStatus() === 'rejected')->count();
                        $pendingCount = $records->filter(fn (ScrapRecord $r): bool => $r->getTransactionStatus() === 'pending')->count();
                        $approvedCount = $records->filter(fn (ScrapRecord $r): bool => $r->getTransactionStatus() === 'approved')->count();

                        if ($rejectedCount > 0) {
                            return $rejectedCount > 1 ? "{$rejectedCount} Ditolak" : 'Ditolak';
                        }

                        if ($pendingCount > 0) {
                            return $pendingCount > 1 ? "{$pendingCount} Menunggu Konfirmasi" : 'Menunggu Konfirmasi';
                        }

                        if ((int) $record->quantity > 0) {
                            return 'Siap Dikelola';
                        }

                        if ($approvedCount > 0) {
                            return 'Disetujui';
                        }

                        return 'Tidak Ada Stok';
                    })
                    ->badge()
                    ->icon(function (ProductStock $record): string {
                        $records = $record->product?->scrapRecords ?? collect();

                        if ($records->contains(fn (ScrapRecord $r): bool => $r->getTransactionStatus() === 'rejected')) {
                            return 'heroicon-m-x-mark';
                        }

                        if ($records->contains(fn (ScrapRecord $r): bool => $r->getTransactionStatus() === 'pending')) {
                            return 'heroicon-m-clock';
                        }

                        if ((int) $record->quantity > 0) {
                            return 'heroicon-m-wrench-screwdriver';
                        }

                        if ($records->contains(fn (ScrapRecord $r): bool => $r->getTransactionStatus() === 'approved')) {
                            return 'heroicon-m-check';
                        }

                        return 'heroicon-m-minus-circle';
                    })
                    ->color(function (ProductStock $record): string {
                        $records = $record->product?->scrapRecords ?? collect();

                        if ($records->contains(fn (ScrapRecord $r): bool => $r->getTransactionStatus() === 'rejected')) {
                            return 'danger';
                        }

                        if ($records->contains(fn (ScrapRecord $r): bool => $r->getTransactionStatus() === 'pending')) {
                            return 'warning';
                        }

                        if ((int) $record->quantity > 0) {
                            return 'info';
                        }

                        if ($records->contains(fn (ScrapRecord $r): bool => $r->getTransactionStatus() === 'approved')) {
                            return 'success';
                        }

                        return 'gray';
                    }),
                TextColumn::make('updated_at')
                    ->label('Terakhir Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('manage_scrap')
                    ->label('Kelola')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->color('primary')
                    ->visible(fn (ProductStock $record): bool => self::resolveLatestRejectedScrapRecord($record) === null)
                    ->disabled(fn (ProductStock $record): bool => (int) $record->quantity <= 0)
                    ->tooltip(fn (ProductStock $record): ?string => (int) $record->quantity <= 0 ? 'Stok rusak kosong (0)' : 'Bongkar produk rusak dan ajukan pengembalian tembakau ke Transaksi Bahan')
                    ->modalHeading(fn (ProductStock $record): string => 'Kelola Scrap — '.($record->product?->name ?? 'Produk'))
                    ->modalDescription(fn (ProductStock $record): string => 'Stok rusak tersedia: '.number_format((int) $record->quantity, 0, ',', '.').' '.($record->product?->unit ?? '').'. Hasil tembakau (gram) akan masuk ke Transaksi Bahan (Menunggu Konfirmasi) untuk disetujui sebelum menambah Stok Bahan.')
                    ->modalWidth(Width::Large)
                    ->modalSubmitActionLabel('Simpan & Kirim ke Transaksi Bahan')
                    ->fillForm(function (ProductStock $record): array {
                        $defaultMaterialId = self::resolveDefaultTobaccoMaterialId($record);

                        return [
                            'rejected_qty' => (int) $record->quantity,
                            'material_id' => $defaultMaterialId,
                            'scrap_date' => now()->toDateString(),
                        ];
                    })
                    ->schema([
                        TextInput::make('rejected_qty')
                            ->label('Jumlah Produk Dibongkar')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(fn (ProductStock $record): int => max(1, (int) $record->quantity))
                            ->suffix(fn (ProductStock $record): ?string => $record->product?->unit)
                            ->required(),
                        Select::make('material_id')
                            ->label('Bahan Tembakau Tujuan')
                            ->options(fn (): array => self::getRawMaterialOptions())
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
                            ->helperText(fn (Get $get): string => self::buildConversionHelperText($get('material_id'), (float) ($get('recovered_qty') ?? 0))),
                        DatePicker::make('scrap_date')
                            ->label('Tanggal Pembongkaran')
                            ->native(false)
                            ->required(),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->placeholder('Contoh: Hasil bongkaran rokok reject meja giling 1')
                            ->rows(3),
                    ])
                    ->action(function (ProductStock $record, array $data): void {
                        abort_unless(auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']), 403);

                        $rejectedQty = (int) $data['rejected_qty'];
                        $recoveredGrams = (float) $data['recovered_qty'];
                        $scrapDate = (string) $data['scrap_date'];
                        $notes = filled($data['notes'] ?? null) ? (string) $data['notes'] : null;

                        DB::transaction(function () use ($record, $data, $rejectedQty, $recoveredGrams, $scrapDate, $notes): void {
                            $lockedProductStock = ProductStock::query()
                                ->whereKey($record->id)
                                ->lockForUpdate()
                                ->first();

                            if (! $lockedProductStock || $lockedProductStock->stock_type !== 'rejected') {
                                Notification::make()
                                    ->title('Data stok rusak tidak ditemukan')
                                    ->danger()
                                    ->send();

                                return;
                            }

                            if ($lockedProductStock->quantity < $rejectedQty) {
                                Notification::make()
                                    ->title('Stok rusak tidak mencukupi')
                                    ->body("Stok rusak saat ini ({$lockedProductStock->quantity} {$lockedProductStock->product?->unit}) kurang dari jumlah yang akan dibongkar ({$rejectedQty} {$lockedProductStock->product?->unit}).")
                                    ->danger()
                                    ->send();

                                return;
                            }

                            $material = Material::findOrFail($data['material_id']);
                            $materialReturnQty = self::calculateMaterialReturnQty($material, $recoveredGrams);

                            if ($materialReturnQty <= 0) {
                                Notification::make()
                                    ->title('Jumlah hasil tembakau terlalu kecil')
                                    ->body("Setelah konversi ke satuan {$material->unit}, jumlah menjadi 0. Harap masukkan minimal 10 gram untuk bahan bersatuan kg.")
                                    ->warning()
                                    ->send();

                                return;
                            }

                            $lockedProductStock->decrement('quantity', $rejectedQty);

                            $scrapRecord = ScrapRecord::create([
                                'product_id' => $lockedProductStock->product_id,
                                'rejected_qty' => $rejectedQty,
                                'scrapped_by' => auth()->id(),
                                'scrap_date' => $scrapDate,
                                'notes' => $notes,
                            ]);

                            $productName = $lockedProductStock->product?->name ?? 'Produk';
                            $productUnit = $lockedProductStock->product?->unit ?? '';
                            $noteSuffix = $notes ? " Catatan: {$notes}" : '';

                            ProductTransaction::create([
                                'product_id' => $lockedProductStock->product_id,
                                'stock_type' => 'rejected',
                                'transaction_type' => 'out',
                                'quantity' => $rejectedQty,
                                'transaction_date' => $scrapDate,
                                'status' => 'approved',
                                'created_by' => auth()->id(),
                                'notes' => "Pembongkaran scrap #{$scrapRecord->id} ({$rejectedQty} {$productUnit}) -> {$recoveredGrams} gram {$material->name}.{$noteSuffix}",
                            ]);

                            $materialTransaction = MaterialTransaction::create([
                                'material_id' => $material->id,
                                'transaction_type' => 'in',
                                'quantity' => $materialReturnQty,
                                'status' => 'pending',
                                'created_by' => auth()->id(),
                                'notes' => "Pengembalian tembakau dari pembongkaran scrap #{$scrapRecord->id} ({$rejectedQty} {$productUnit} {$productName}, hasil {$recoveredGrams} gram).{$noteSuffix}",
                            ]);

                            $scrapRecord->items()->create([
                                'material_id' => $material->id,
                                'material_transaction_id' => $materialTransaction->id,
                                'recovered_qty' => $recoveredGrams,
                            ]);

                            $returnedLabel = self::isKilogramUnit($material->unit)
                                ? number_format($recoveredGrams, 0, ',', '.').' gram ('.number_format($materialReturnQty, 2, ',', '.')." {$material->unit})"
                                : number_format($materialReturnQty, 2, ',', '.')." {$material->unit}";

                            Notification::make()
                                ->title('Scrap berhasil dicatat')
                                ->body("{$rejectedQty} {$productUnit} {$productName} berhasil dibongkar. Transaksi bahan masuk sebesar {$returnedLabel} {$material->name} (Menunggu Konfirmasi) telah dikirim ke Transaksi Bahan.")
                                ->success()
                                ->send();
                        });
                    }),
                Action::make('view_rejection')
                    ->label('Alasan')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('danger')
                    ->visible(fn (ProductStock $record): bool => self::resolveLatestRejectedScrapRecord($record) !== null)
                    ->modalIcon('heroicon-o-exclamation-triangle')
                    ->modalIconColor('danger')
                    ->modalHeading('Alasan Penolakan dari Gudang Bahan')
                    ->modalDescription(function (ProductStock $record): string {
                        $scrapRecord = self::resolveLatestRejectedScrapRecord($record);
                        $unit = $record->product?->unit ?? '';

                        return ($record->product?->name ?? 'Produk').' • '.number_format((int) ($scrapRecord?->rejected_qty ?? 0), 0, ',', '.')." {$unit}";
                    })
                    ->modalWidth(Width::Medium)
                    ->modalContent(function (ProductStock $record): HtmlString {
                        $reason = self::resolveLatestRejectedScrapRecord($record)?->getRejectionReason() ?: 'Tidak ada catatan alasan penolakan.';

                        return new HtmlString(
                            '<div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm leading-relaxed text-red-900 dark:border-red-500/30 dark:bg-red-950/40 dark:text-red-200">'
                            .nl2br(e($reason)).
                            '</div>'
                        );
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Action::make('revise_scrap')
                    ->label('Revisi')
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->visible(fn (ProductStock $record): bool => self::resolveLatestRejectedScrapRecord($record) !== null)
                    ->modalHeading(fn (ProductStock $record): string => 'Revisi Scrap — '.($record->product?->name ?? 'Produk'))
                    ->modalDescription('Perbarui data pembongkaran dan hasil gramasi tembakau sesuai alasan penolakan, lalu kirim ulang ke Transaksi Bahan (Menunggu Konfirmasi).')
                    ->modalWidth(Width::Large)
                    ->modalSubmitActionLabel('Simpan & Kirim Ulang Revisi')
                    ->fillForm(function (ProductStock $record): array {
                        $scrapRecord = self::resolveLatestRejectedScrapRecord($record);
                        $item = $scrapRecord?->getPrimaryItem();

                        return [
                            'rejected_qty' => $scrapRecord?->rejected_qty,
                            'material_id' => $item?->material_id ?? self::resolveDefaultTobaccoMaterialId($record),
                            'recovered_qty' => $item ? (float) $item->recovered_qty : null,
                            'scrap_date' => $scrapRecord?->scrap_date?->toDateString() ?? now()->toDateString(),
                            'notes' => $scrapRecord?->notes,
                        ];
                    })
                    ->schema([
                        TextEntry::make('rejection_reason_notice')
                            ->label('Alasan Penolakan dari Gudang Bahan')
                            ->state(fn (ProductStock $record): string => self::resolveLatestRejectedScrapRecord($record)?->getRejectionReason() ?? '-')
                            ->color('danger')
                            ->visible(fn (ProductStock $record): bool => filled(self::resolveLatestRejectedScrapRecord($record)?->getRejectionReason())),
                        TextInput::make('rejected_qty')
                            ->label('Jumlah Produk Dibongkar')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(function (ProductStock $record): int {
                                $scrapRecord = self::resolveLatestRejectedScrapRecord($record);

                                return max(1, (int) $record->quantity + (int) ($scrapRecord?->rejected_qty ?? 0));
                            })
                            ->suffix(fn (ProductStock $record): ?string => $record->product?->unit)
                            ->required(),
                        Select::make('material_id')
                            ->label('Bahan Tembakau Tujuan')
                            ->options(fn (): array => self::getRawMaterialOptions())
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
                            ->helperText(fn (Get $get): string => self::buildConversionHelperText($get('material_id'), (float) ($get('recovered_qty') ?? 0))),
                        DatePicker::make('scrap_date')
                            ->label('Tanggal Pembongkaran')
                            ->native(false)
                            ->required(),
                        Textarea::make('notes')
                            ->label('Catatan Revisi')
                            ->rows(3),
                    ])
                    ->action(function (ProductStock $record, array $data): void {
                        abort_unless(auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']), 403);

                        $newRejectedQty = (int) $data['rejected_qty'];
                        $recoveredGrams = (float) $data['recovered_qty'];
                        $scrapDate = (string) $data['scrap_date'];
                        $notes = filled($data['notes'] ?? null) ? (string) $data['notes'] : null;

                        DB::transaction(function () use ($record, $data, $newRejectedQty, $recoveredGrams, $scrapDate, $notes): void {
                            $scrapRecord = ScrapRecord::query()
                                ->where('product_id', $record->product_id)
                                ->whereHas('items.materialTransaction', fn ($query) => $query->where('status', 'rejected'))
                                ->with(['product', 'items.materialTransaction'])
                                ->latest('id')
                                ->first();

                            $item = $scrapRecord?->getPrimaryItem();

                            if (! $scrapRecord || ! $item || ! $item->material_transaction_id) {
                                Notification::make()
                                    ->title('Data scrap yang ditolak tidak ditemukan')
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

                            $lockedProductStock = ProductStock::query()
                                ->whereKey($record->id)
                                ->lockForUpdate()
                                ->firstOrFail();

                            $qtyDiff = $newRejectedQty - (int) $scrapRecord->rejected_qty;

                            if ($qtyDiff > 0 && $lockedProductStock->quantity < $qtyDiff) {
                                Notification::make()
                                    ->title('Stok rusak tidak mencukupi')
                                    ->body("Stok rusak tersedia ({$lockedProductStock->quantity} {$lockedProductStock->product?->unit}) tidak cukup untuk tambahan pembongkaran ({$qtyDiff} {$lockedProductStock->product?->unit}).")
                                    ->danger()
                                    ->send();

                                return;
                            }

                            $material = Material::findOrFail($data['material_id']);
                            $materialReturnQty = self::calculateMaterialReturnQty($material, $recoveredGrams);

                            if ($materialReturnQty <= 0) {
                                Notification::make()
                                    ->title('Jumlah hasil tembakau terlalu kecil')
                                    ->body("Setelah konversi ke satuan {$material->unit}, jumlah menjadi 0. Harap masukkan minimal 10 gram untuk bahan bersatuan kg.")
                                    ->warning()
                                    ->send();

                                return;
                            }

                            if ($qtyDiff > 0) {
                                $lockedProductStock->decrement('quantity', $qtyDiff);
                            } elseif ($qtyDiff < 0) {
                                $lockedProductStock->increment('quantity', abs($qtyDiff));
                            }

                            $scrapRecord->update([
                                'rejected_qty' => $newRejectedQty,
                                'scrap_date' => $scrapDate,
                                'notes' => $notes,
                            ]);

                            $item->update([
                                'material_id' => $material->id,
                                'recovered_qty' => $recoveredGrams,
                            ]);

                            $productName = $scrapRecord->product?->name ?? 'Produk';
                            $productUnit = $scrapRecord->product?->unit ?? '';
                            $noteSuffix = $notes ? " Catatan revisi: {$notes}" : '';

                            $lockedTransaction->update([
                                'material_id' => $material->id,
                                'quantity' => $materialReturnQty,
                                'status' => 'pending',
                                'notes' => "Revisi pengembalian tembakau dari pembongkaran scrap #{$scrapRecord->id} ({$newRejectedQty} {$productUnit} {$productName}, hasil {$recoveredGrams} gram).{$noteSuffix}",
                            ]);

                            Notification::make()
                                ->title('Revisi scrap berhasil dikirim ulang')
                                ->body("Transaksi bahan masuk ({$recoveredGrams} gram {$material->name}) telah dikembalikan ke status Menunggu Konfirmasi.")
                                ->success()
                                ->send();
                        });
                    }),
            ])
            ->toolbarActions([
                //
            ]);
    }

    public static function resolveLatestRejectedScrapRecord(ProductStock $record): ?ScrapRecord
    {
        $records = $record->product?->scrapRecords ?? collect();

        return $records
            ->filter(fn (ScrapRecord $scrapRecord): bool => $scrapRecord->getTransactionStatus() === 'rejected')
            ->sortByDesc('id')
            ->first();
    }

    /**
     * @return array<int, string>
     */
    public static function getRawMaterialOptions(): array
    {
        return Material::query()
            ->where('material_type', 'baku')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Material $material): array => [
                $material->id => "{$material->name} ({$material->unit})",
            ])
            ->all();
    }

    public static function calculateMaterialReturnQty(Material $material, float $recoveredGrams): float
    {
        return self::isKilogramUnit($material->unit)
            ? round($recoveredGrams / 1000, 2)
            : round($recoveredGrams, 2);
    }

    public static function buildConversionHelperText(mixed $materialId, float $grams): string
    {
        if (! $materialId) {
            return 'Masukkan hasil tembakau setelah pembongkaran dalam satuan gram.';
        }

        $material = Material::find($materialId);

        if (! $material) {
            return 'Masukkan hasil tembakau setelah pembongkaran dalam satuan gram.';
        }

        if (self::isKilogramUnit($material->unit)) {
            if ($grams > 0) {
                $converted = number_format(round($grams / 1000, 2), 2, ',', '.');

                return "Satuan bahan adalah {$material->unit}. {$grams} gram akan diajukan sebagai {$converted} {$material->unit} di Transaksi Bahan (Masuk).";
            }

            return "Satuan bahan adalah {$material->unit}. Input gram akan otomatis dikonversi ke {$material->unit} (1.000 gram = 1 {$material->unit}) di Transaksi Bahan.";
        }

        return "Akan diajukan ke Transaksi Bahan (Masuk) dalam satuan {$material->unit}.";
    }

    protected static function resolveDefaultTobaccoMaterialId(ProductStock $record): ?int
    {
        $bomMaterials = $record->product?->bomItems
            ?->pluck('material')
            ->filter()
            ->values();

        if ($bomMaterials && $bomMaterials->isNotEmpty()) {
            $tobaccoFromBom = $bomMaterials->first(
                fn (Material $material): bool => $material->material_type === 'baku' && str_contains(strtolower($material->name), 'tembakau')
            );

            if ($tobaccoFromBom) {
                return $tobaccoFromBom->id;
            }

            $rawFromBom = $bomMaterials->first(
                fn (Material $material): bool => $material->material_type === 'baku'
            );

            if ($rawFromBom) {
                return $rawFromBom->id;
            }
        }

        return Material::query()
            ->where('material_type', 'baku')
            ->where('name', 'like', '%tembakau%')
            ->orderBy('name')
            ->value('id')
            ?? Material::query()
                ->where('material_type', 'baku')
                ->orderBy('name')
                ->value('id');
    }

    public static function isKilogramUnit(?string $unit): bool
    {
        return in_array(strtolower(trim((string) $unit)), ['kg', 'kilogram'], true);
    }
}
