<?php

namespace App\Filament\Resources\MaterialTransactions\Schemas;

use App\Filament\Resources\MaterialTransactions\Tables\MaterialTransactionsTable;
use App\Models\Material;
use App\Models\MaterialStock;
use App\Models\MaterialTransaction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Size;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

class MaterialTransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('transaction_summary')
                    ->hiddenLabel()
                    ->columnSpan(2)
                    ->visible(fn (Get $get, ?MaterialTransaction $record): bool => filled($get('material_id')) || filled($record?->created_at))
                    ->state(function (Get $get, ?MaterialTransaction $record): HtmlString {
                        $materialId = (int) ($get('material_id') ?? $record?->material_id ?? 0);
                        $material = $materialId > 0 ? Material::find($materialId) : null;
                        $unit = $material?->unit ?? 'unit';
                        $currentStock = self::getCurrentStock($materialId);

                        $stockSection = '';

                        if ($material !== null) {
                            $stockBadge = Blade::render(
                                '<x-filament::badge :color="$color" icon="heroicon-m-cube">{{ $label }}</x-filament::badge>',
                                [
                                    'color' => $currentStock > 0 ? 'success' : 'danger',
                                    'label' => self::formatNumber($currentStock)." {$unit}",
                                ]
                            );

                            $stockSection = '<div class="flex items-center gap-2">'
                                .'<div>'
                                .'<div class="text-[11px] font-medium text-stone-500 dark:text-stone-400">Stok Saat Ini</div>'
                                ."<div class=\"mt-0.5\">{$stockBadge}</div>"
                                .'</div>'
                                .'</div>';
                        }

                        if (! filled($record?->created_at)) {
                            $materialName = e($material?->name ?? 'Bahan');

                            return new HtmlString(
                                '<div class="rounded-xl border border-stone-200/80 bg-stone-50/80 p-3.5 dark:border-white/10 dark:bg-white/5">'
                                .'<div class="flex flex-wrap items-center justify-between gap-3">'
                                .'<div class="min-w-0">'
                                .'<div class="text-[11px] font-medium text-stone-500 dark:text-stone-400">Bahan Dipilih</div>'
                                ."<div class=\"truncate text-xs font-semibold text-stone-800 dark:text-stone-200\">{$materialName}</div>"
                                .'</div>'
                                .$stockSection
                                .'</div>'
                                .'</div>'
                            );
                        }

                        $createdAt = $record->created_at->timezone('Asia/Jakarta');
                        $formattedDate = e($createdAt->translatedFormat('d M Y, H:i').' WIB');
                        $relativeTime = e($createdAt->diffForHumans());
                        $creatorName = e($record->creator?->name ?? '-');

                        [$statusLabel, $statusColor, $statusIcon] = match ($record->status) {
                            'approved' => ['Disetujui', 'success', 'heroicon-m-check'],
                            'rejected' => ['Ditolak', 'danger', 'heroicon-m-x-mark'],
                            default => ['Menunggu Konfirmasi', 'warning', 'heroicon-m-clock'],
                        };

                        $statusBadge = Blade::render(
                            '<x-filament::badge :color="$color" :icon="$icon">{{ $label }}</x-filament::badge>',
                            [
                                'color' => $statusColor,
                                'icon' => $statusIcon,
                                'label' => $statusLabel,
                            ]
                        );

                        $clockIcon = Blade::render('<x-filament::icon icon="heroicon-m-clock" class="size-4 text-stone-400" />');
                        $userIcon = Blade::render('<x-filament::icon icon="heroicon-m-user" class="size-4 text-stone-400" />');

                        return new HtmlString(
                            '<div class="rounded-xl border border-stone-200/80 bg-stone-50/80 p-3.5 dark:border-white/10 dark:bg-white/5">'
                            .'<div class="flex flex-wrap items-center justify-between gap-3">'
                            .'<div class="flex flex-wrap items-center gap-4">'
                            .'<div class="flex items-center gap-2">'
                            .$clockIcon
                            .'<div>'
                            .'<div class="text-[11px] font-medium text-stone-500 dark:text-stone-400">Dibuat Pada</div>'
                            ."<div class=\"text-xs font-semibold text-stone-800 dark:text-stone-200\">{$formattedDate} <span class=\"font-normal text-stone-400\">({$relativeTime})</span></div>"
                            .'</div>'
                            .'</div>'
                            .'<div class="flex items-center gap-2">'
                            .$userIcon
                            .'<div>'
                            .'<div class="text-[11px] font-medium text-stone-500 dark:text-stone-400">Dibuat Oleh</div>'
                            ."<div class=\"text-xs font-semibold text-stone-800 dark:text-stone-200\">{$creatorName}</div>"
                            .'</div>'
                            .'</div>'
                            .'</div>'
                            .'<div class="flex flex-wrap items-center gap-3">'
                            .$stockSection
                            ."<div>{$statusBadge}</div>"
                            .'</div>'
                            .'</div>'
                            .'</div>'
                        );
                    }),
                Select::make('material_id')
                    ->label('Bahan')
                    ->relationship('material', 'name')
                    ->searchable()
                    ->native(false)
                    ->preload()
                    ->columnSpan(2)
                    ->live()
                    ->required(),
                TextInput::make('quantity')
                    ->label('Jumlah')
                    ->required()
                    ->numeric()
                    ->step('any')
                    ->minValue(0.01)
                    ->maxValue(function (Get $get): ?float {
                        if (! filled($get('material_id')) || $get('transaction_type') !== 'out') {
                            return null;
                        }

                        return self::getCurrentStock((int) $get('material_id'));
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
                Actions::make([
                    MaterialTransactionsTable::makeApproveAction(closeParentModal: true)
                        ->size(Size::Large)
                        ->extraAttributes(['class' => 'min-h-12 flex-1 justify-center text-base sm:min-h-10 sm:text-sm']),
                    MaterialTransactionsTable::makeRejectAction(closeParentModal: true)
                        ->size(Size::Large)
                        ->extraAttributes(['class' => 'min-h-12 flex-1 justify-center text-base sm:min-h-10 sm:text-sm']),
                ])
                    ->columnSpan(2)
                    ->fullWidth()
                    ->disabled(false)
                    ->visible(fn (?MaterialTransaction $record): bool => $record?->status === 'pending' && (auth()->user()?->hasAnyRole(['super_admin', 'raw_admin', 'aux_admin']) ?? false)),
                Hidden::make('created_by')
                    ->default(fn (): ?int => auth()->id()),
            ])->columns(2);
    }

    protected static function getCurrentStock(int $materialId): float
    {
        if ($materialId <= 0) {
            return 0.0;
        }

        return round((float) (MaterialStock::query()
            ->where('material_id', $materialId)
            ->value('quantity') ?? 0), 2);
    }

    protected static function formatNumber(float $value): string
    {
        return number_format($value, floor($value) == $value ? 0 : 2, ',', '.');
    }
}
