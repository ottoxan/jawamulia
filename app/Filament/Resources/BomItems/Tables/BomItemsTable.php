<?php

namespace App\Filament\Resources\BomItems\Tables;

use App\Models\BomItem;
use App\Models\Product;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;

class BomItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Bill of Material')
            ->description('Bill of Material adalah daftar bahan dan jumlah yang digunakan untuk membuat sebuah produk.')
            ->columns([
                TextColumn::make('name')
                    ->label('Produk')
                    ->weight('semibold')
                    ->description(fn (Product $record): ?string => $record->code)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('product_type')
                    ->label('Jenis Produk')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'semi-finished' => 'Setengah Jadi',
                        'finished' => 'Barang Jadi',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'semi-finished' => 'warning',
                        'finished' => 'success',
                        default => 'gray',
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('bom_materials')
                    ->label('Bahan')
                    ->state(fn (Product $record): HtmlString => self::renderMaterialsList($record))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas(
                            'bomItems.material',
                            fn (Builder $materialQuery): Builder => $materialQuery
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('code', 'like', "%{$search}%"),
                        );
                    }),
                TextColumn::make('bom_quantities')
                    ->label('Jumlah')
                    ->state(fn (Product $record): HtmlString => self::renderQuantitiesList($record)),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(fn (Collection $records) => $records->each(
                            fn (Product $record) => $record->bomItems()->delete()
                        )),
                ]),
            ]);
    }

    private static function renderMaterialsList(Product $record): HtmlString
    {
        $rows = $record->bomItems->map(function (BomItem $item): string {
            $material = $item->material;
            $name = e($material?->name ?? '-');
            $code = filled($material?->code) ? '<span class="bom-material-code">'.e($material->code).'</span>' : '';
            $typeClass = $material?->material_type === 'penolong' ? 'is-penolong' : 'is-baku';

            return '<div class="bom-list-row">'
                ."<span class=\"bom-type-dot {$typeClass}\"></span>"
                ."<span class=\"bom-material-name\">{$name}</span>"
                .$code
                .'</div>';
        })->implode('');

        return new HtmlString("<div class=\"bom-list\">{$rows}</div>");
    }

    private static function renderQuantitiesList(Product $record): HtmlString
    {
        $rows = $record->bomItems->map(function (BomItem $item): string {
            $numeric = (float) $item->quantity;
            $formattedQty = rtrim(rtrim(number_format($numeric, 2, ',', '.'), '0'), ',');
            $unit = e($item->material?->unit ?? '');
            $unitHtml = $unit !== '' ? "<span class=\"bom-qty-unit\">{$unit}</span>" : '';

            return '<div class="bom-list-row bom-list-row-qty">'
                .'<span class="bom-qty-pill">'
                ."<span class=\"bom-qty-value\">{$formattedQty}</span>"
                .$unitHtml
                .'</span>'
                .'</div>';
        })->implode('');

        return new HtmlString("<div class=\"bom-list\">{$rows}</div>");
    }
}
