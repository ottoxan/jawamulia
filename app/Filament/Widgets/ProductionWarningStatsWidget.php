<?php

namespace App\Filament\Widgets;

use App\Models\ProductionWarning;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

class ProductionWarningStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Monitoring Anomali Produksi';

    protected ?string $description = 'Ringkasan deviasi output giling & kemas terhadap standar produksi (keseluruhan).';

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']) ?? false;
    }

    #[On('production-warning-updated')]
    public function refreshStats(): void
    {
        // Triggers Livewire re-render when warnings are resolved or synced.
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $openCount = ProductionWarning::query()->open()->count();

        $criticalOpen = ProductionWarning::query()
            ->open()
            ->whereIn('deviation_type', ['below_min', 'shortage'])
            ->count();

        $aboveMaxOpen = ProductionWarning::query()
            ->open()
            ->where('deviation_type', 'above_max')
            ->count();

        $resolvedCount = ProductionWarning::query()->resolved()->count();

        return [
            Stat::make('Anomali Aktif', number_format($openCount, 0, ',', '.'))
                ->description($openCount > 0 ? 'Perlu segera ditinjau' : 'Semua produksi sesuai standar')
                ->descriptionIcon($openCount > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($openCount > 0 ? 'danger' : 'success'),
            Stat::make('Di Bawah Standar / Kurang', number_format($criticalOpen, 0, ',', '.'))
                ->description('Giling di bawah min & kemas shortage')
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color($criticalOpen > 0 ? 'danger' : 'gray'),
            Stat::make('Di Atas Standar', number_format($aboveMaxOpen, 0, ',', '.'))
                ->description('Output melebihi batas maksimum')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color($aboveMaxOpen > 0 ? 'warning' : 'gray'),
            Stat::make('Sudah Diselesaikan', number_format($resolvedCount, 0, ',', '.'))
                ->description('Total anomali telah ditindaklanjuti')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success'),
        ];
    }
}
