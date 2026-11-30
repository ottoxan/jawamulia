<?php

namespace App\Filament\Resources\ProductionStandards\Pages;

use App\Filament\Resources\ProductionStandards\ProductionStandardsResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProductionStandards extends EditRecord
{
    protected static string $resource = ProductionStandardsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
