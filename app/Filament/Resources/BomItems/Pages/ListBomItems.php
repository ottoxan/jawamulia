<?php

namespace App\Filament\Resources\BomItems\Pages;

use App\Filament\Resources\BomItems\BomItemResource;
use App\Models\Product;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ListBomItems extends ListRecords
{
    protected static string $resource = BomItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->using(function (array $data): Model {
                    return DB::transaction(function () use ($data): Model {
                        $product = Product::findOrFail($data['product_id']);

                        foreach ($data['items'] ?? [] as $item) {
                            $product->bomItems()->create([
                                'material_id' => $item['material_id'],
                                'quantity' => $item['quantity'],
                            ]);
                        }

                        return $product;
                    });
                }),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')
                ->badge(Product::query()->whereHas('bomItems')->count()),
            'semi-finished' => Tab::make('Setengah Jadi')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('product_type', 'semi-finished'))
                ->badge(Product::query()->whereHas('bomItems')->where('product_type', 'semi-finished')->count()),
            'finished' => Tab::make('Barang Jadi')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('product_type', 'finished'))
                ->badge(Product::query()->whereHas('bomItems')->where('product_type', 'finished')->count()),
        ];
    }
}
