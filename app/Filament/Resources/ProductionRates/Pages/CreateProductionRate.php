<?php

namespace App\Filament\Resources\ProductionRates\Pages;

use App\Filament\Resources\ProductionRates\ProductionRateResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProductionRate extends CreateRecord
{
    protected static string $resource = ProductionRateResource::class;
}
