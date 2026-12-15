<?php

namespace App\Filament\Resources\ProductionRates\Pages;

use App\Filament\Resources\ProductionRates\ProductionRateResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProductionRate extends EditRecord
{
    protected static string $resource = ProductionRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
