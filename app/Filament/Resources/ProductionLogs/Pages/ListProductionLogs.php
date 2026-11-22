<?php

namespace App\Filament\Resources\ProductionLogs\Pages;

use App\Filament\Resources\ProductionLogs\ProductionLogResource;
use App\Models\ProductionDay;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProductionLogs extends ListRecords
{
    protected static string $resource = ProductionLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tanggal Baru')
                ->icon('heroicon-o-calendar-days')
                ->modalHeading('Buat Lembar Giling Harian')
                ->successRedirectUrl(fn (ProductionDay $record): string => ProductionLogResource::getUrl('sheet', ['record' => $record])),
        ];
    }
}
