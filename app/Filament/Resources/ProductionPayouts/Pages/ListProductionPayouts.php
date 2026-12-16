<?php

namespace App\Filament\Resources\ProductionPayouts\Pages;

use App\Filament\Resources\ProductionPayouts\ProductionPayoutResource;
use App\Models\ProductionPayout;
use App\Services\ProductionPayoutService;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

class ListProductionPayouts extends ListRecords
{
    protected static string $resource = ProductionPayoutResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Rincian Harian Upah Produksi';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back_to_weekly')
                ->label('Rekap Mingguan (Sab–Jum)')
                ->icon('heroicon-o-calendar-days')
                ->color('gray')
                ->url(ProductionPayoutResource::getUrl('index')),
            Action::make('sync_payouts')
                ->label('Hitung / Sinkronkan Upah')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->modalHeading('Sinkronkan Upah Harian')
                ->schema(function (): array {
                    $range = app(ProductionPayoutService::class)->resolveWeekRange(CarbonImmutable::today());

                    return [
                        DatePicker::make('start_date')
                            ->label('Tanggal Mulai')
                            ->default($range['start']->toDateString())
                            ->required(),
                        DatePicker::make('end_date')
                            ->label('Tanggal Selesai')
                            ->default($range['end']->toDateString())
                            ->afterOrEqual('start_date')
                            ->required(),
                    ];
                })
                ->modalSubmitActionLabel('Sinkronkan')
                ->action(function (array $data): void {
                    abort_unless(auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']), 403);

                    $result = app(ProductionPayoutService::class)->syncForDateRange(
                        CarbonImmutable::parse($data['start_date']),
                        CarbonImmutable::parse($data['end_date']),
                    );

                    Notification::make()
                        ->title('Sinkronisasi upah selesai')
                        ->body("Hasil: {$result['created']} dibuat, {$result['updated']} diperbarui, {$result['skipped_paid']} dilewati (sudah dibayar).")
                        ->success()
                        ->send();

                    if ($result['missing_rate_products'] !== []) {
                        Notification::make()
                            ->title('Beberapa produk belum memiliki tarif')
                            ->body('Produk berikut belum memiliki Tarif Produksi: '.implode(', ', $result['missing_rate_products']).'.')
                            ->warning()
                            ->persistent()
                            ->send();
                    }
                }),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')
                ->badge(ProductionPayout::query()->count()),
            'unpaid' => Tab::make('Belum Dibayar')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', ProductionPayout::STATUS_UNPAID))
                ->badge(ProductionPayout::query()->where('status', ProductionPayout::STATUS_UNPAID)->count())
                ->badgeColor('warning'),
            'paid' => Tab::make('Sudah Dibayar')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', ProductionPayout::STATUS_PAID))
                ->badge(ProductionPayout::query()->where('status', ProductionPayout::STATUS_PAID)->count())
                ->badgeColor('success'),
        ];
    }
}
