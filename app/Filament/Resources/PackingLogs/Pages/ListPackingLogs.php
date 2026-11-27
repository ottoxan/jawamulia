<?php

namespace App\Filament\Resources\PackingLogs\Pages;

use App\Filament\Resources\PackingLogs\PackingLogResource;
use App\Models\PackingDay;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPackingLogs extends ListRecords
{
    protected static string $resource = PackingLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tanggal Baru')
                ->icon('heroicon-o-calendar-days')
                ->modalHeading('Buat Lembar Kemas Harian')
                ->successRedirectUrl(fn (PackingDay $record): string => PackingLogResource::getUrl('sheet', ['record' => $record])),
        ];
    }
}
