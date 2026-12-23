<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\MaterialStocks\MaterialStockResource;
use App\Filament\Resources\ProductStocks\ProductStockResource;
use App\Models\MaterialStock;
use App\Models\PackingLog;
use App\Models\ProductionLog;
use App\Models\ProductStock;
use App\Services\ProductionPayoutService;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Enums\Width;
use Filament\Widgets\Widget;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ExecutiveMetricsWidget extends Widget implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public const string PERIOD_ALL = 'all';

    public const string PERIOD_TODAY = 'today';

    public const string PERIOD_THIS_WEEK = 'this_week';

    public const string PERIOD_THIS_MONTH = 'this_month';

    public const string PERIOD_SINGLE_DATE = 'single_date';

    public const string PERIOD_DATE_RANGE = 'date_range';

    /**
     * Period options for the standalone production date filter modal.
     *
     * @var array<string, string>
     */
    public const array PERIOD_OPTIONS = [
        self::PERIOD_ALL => 'Semua Tanggal (Keseluruhan)',
        self::PERIOD_TODAY => 'Hari Ini',
        self::PERIOD_THIS_WEEK => 'Minggu Ini (Sabtu–Jumat)',
        self::PERIOD_THIS_MONTH => 'Bulan Ini',
        self::PERIOD_SINGLE_DATE => 'Tanggal Tertentu',
        self::PERIOD_DATE_RANGE => 'Rentang Tanggal',
    ];

    /**
     * Preset minimum stock thresholds for the inline dropdown filter.
     *
     * @var array<int, string>
     */
    public const array THRESHOLD_OPTIONS = [
        10 => '≤ 10 unit',
        25 => '≤ 25 unit',
        50 => '≤ 50 unit',
        100 => '≤ 100 unit',
        250 => '≤ 250 unit',
        500 => '≤ 500 unit',
        1000 => '≤ 1.000 unit',
    ];

    private const string SESSION_KEY = 'executive_metrics_widget.filters';

    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.executive-metrics-widget';

    public string $periodMode = self::PERIOD_TODAY;

    public string $selectedDate = '';

    public string $startDate = '';

    public string $endDate = '';

    public int $minStockThreshold = 100;

    public static function canView(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']) ?? false;
    }

    public function mount(): void
    {
        $today = CarbonImmutable::today();
        $week = app(ProductionPayoutService::class)->resolveWeekRange($today);
        $saved = session()->get(self::SESSION_KEY, []);

        $mode = is_array($saved) ? (string) ($saved['period_mode'] ?? self::PERIOD_TODAY) : self::PERIOD_TODAY;
        $this->periodMode = array_key_exists($mode, self::PERIOD_OPTIONS) ? $mode : self::PERIOD_TODAY;

        $this->selectedDate = is_array($saved) && filled($saved['selected_date'] ?? null)
            ? (string) $saved['selected_date']
            : $today->toDateString();

        $this->startDate = is_array($saved) && filled($saved['start_date'] ?? null)
            ? (string) $saved['start_date']
            : $week['start']->toDateString();

        $this->endDate = is_array($saved) && filled($saved['end_date'] ?? null)
            ? (string) $saved['end_date']
            : $week['end']->toDateString();

        $threshold = is_array($saved) ? (int) ($saved['min_stock_threshold'] ?? 100) : 100;
        $this->minStockThreshold = array_key_exists($threshold, self::THRESHOLD_OPTIONS) ? $threshold : 100;
    }

    public function updatedMinStockThreshold(int|string $value): void
    {
        $parsed = (int) $value;
        $this->minStockThreshold = array_key_exists($parsed, self::THRESHOLD_OPTIONS) ? $parsed : 100;
        $this->persistFilters();
    }

    public function setMinStockThreshold(int $value): void
    {
        $this->updatedMinStockThreshold($value);
    }

    public function showAllDates(): void
    {
        $this->periodMode = self::PERIOD_ALL;
        $this->persistFilters();
    }

    public function filterPeriodAction(): Action
    {
        return Action::make('filterPeriod')
            ->label(fn (): string => 'Filter: '.$this->getShortPeriodBadge())
            ->icon('heroicon-o-funnel')
            ->color(fn (): string => $this->periodMode === self::PERIOD_ALL ? 'primary' : 'gray')
            ->size('sm')
            ->modalWidth(Width::Medium)
            ->modalHeading('Filter Tanggal Produksi')
            ->modalDescription('Pilih periode untuk menghitung total produksi Giling & Kemas, termasuk opsi Semua Tanggal.')
            ->fillForm(fn (): array => [
                'period_mode' => $this->periodMode,
                'selected_date' => filled($this->selectedDate) ? $this->selectedDate : CarbonImmutable::today()->toDateString(),
                'start_date' => filled($this->startDate) ? $this->startDate : CarbonImmutable::today()->startOfMonth()->toDateString(),
                'end_date' => filled($this->endDate) ? $this->endDate : CarbonImmutable::today()->toDateString(),
            ])
            ->schema([
                Select::make('period_mode')
                    ->label('Periode Produksi')
                    ->options(self::PERIOD_OPTIONS)
                    ->native(false)
                    ->live()
                    ->required(),
                DatePicker::make('selected_date')
                    ->label('Tanggal Produksi')
                    ->native(false)
                    ->visible(fn (Get $get): bool => $get('period_mode') === self::PERIOD_SINGLE_DATE)
                    ->required(fn (Get $get): bool => $get('period_mode') === self::PERIOD_SINGLE_DATE),
                DatePicker::make('start_date')
                    ->label('Dari Tanggal')
                    ->native(false)
                    ->visible(fn (Get $get): bool => $get('period_mode') === self::PERIOD_DATE_RANGE)
                    ->required(fn (Get $get): bool => $get('period_mode') === self::PERIOD_DATE_RANGE),
                DatePicker::make('end_date')
                    ->label('Sampai Tanggal')
                    ->native(false)
                    ->afterOrEqual('start_date')
                    ->visible(fn (Get $get): bool => $get('period_mode') === self::PERIOD_DATE_RANGE)
                    ->required(fn (Get $get): bool => $get('period_mode') === self::PERIOD_DATE_RANGE),
            ])
            ->modalSubmitActionLabel('Terapkan Filter')
            ->extraModalFooterActions([
                Action::make('select_all_dates')
                    ->label('Semua Tanggal')
                    ->icon('heroicon-o-calendar-days')
                    ->color('gray')
                    ->cancelParentActions()
                    ->action(function (): void {
                        $this->periodMode = self::PERIOD_ALL;
                        $this->persistFilters();
                    }),
            ])
            ->action(function (array $data): void {
                $mode = (string) ($data['period_mode'] ?? self::PERIOD_TODAY);
                $this->periodMode = array_key_exists($mode, self::PERIOD_OPTIONS) ? $mode : self::PERIOD_TODAY;

                if ($this->periodMode === self::PERIOD_SINGLE_DATE && filled($data['selected_date'] ?? null)) {
                    $this->selectedDate = CarbonImmutable::parse((string) $data['selected_date'])->toDateString();
                }

                if ($this->periodMode === self::PERIOD_DATE_RANGE) {
                    $this->startDate = CarbonImmutable::parse((string) ($data['start_date'] ?? CarbonImmutable::today()->toDateString()))->toDateString();
                    $this->endDate = CarbonImmutable::parse((string) ($data['end_date'] ?? $this->startDate))->toDateString();
                }

                $this->persistFilters();
            });
    }

    /**
     * @return array{
     *     mode: string,
     *     label: string,
     *     short_label: string,
     *     comparison_label: ?string,
     *     giling_title: string,
     *     kemas_title: string,
     *     giling: array{
     *         qty: int,
     *         rejected: int,
     *         batches: int,
     *         active_days: int,
     *         previous_qty: ?int,
     *         delta_percent: ?float,
     *         trend: string,
     *     },
     *     kemas: array{
     *         qty: int,
     *         pelekatan: int,
     *         non_pita: int,
     *         batches: int,
     *         active_days: int,
     *         previous_qty: ?int,
     *         delta_percent: ?float,
     *         trend: string,
     *     },
     *     low_stock: array{
     *         total: int,
     *         materials_count: int,
     *         products_count: int,
     *         out_of_stock_count: int,
     *         threshold: int,
     *     },
     * }
     */
    public function getMetrics(): array
    {
        $period = $this->resolvePeriodWindow();

        $approvedGiling = ProductionLog::query()
            ->whereHas('materialTransaction', fn (Builder $query): Builder => $query->where('status', 'approved'));

        $approvedKemas = PackingLog::query()
            ->whereHas('inputProductTransaction', fn (Builder $query): Builder => $query->where('status', 'approved'));

        if ($period['start'] !== null && $period['end'] !== null) {
            $startStr = $period['start']->toDateString();
            $endStr = $period['end']->toDateString();

            $approvedGiling
                ->whereDate('production_date', '>=', $startStr)
                ->whereDate('production_date', '<=', $endStr);

            $approvedKemas
                ->whereDate('packing_date', '>=', $startStr)
                ->whereDate('packing_date', '<=', $endStr);
        }

        $gilingQty = (int) (clone $approvedGiling)->sum('produced_qty');
        $gilingRejected = (int) (clone $approvedGiling)->sum('rejected_qty');
        $gilingBatches = (clone $approvedGiling)->count();
        $gilingActiveDays = (clone $approvedGiling)->distinct('production_date')->count('production_date');

        $kemasQty = (int) (clone $approvedKemas)->sum('packed_qty');
        $kemasPelekatan = (int) (clone $approvedKemas)->sum('pelekatan_qty');
        $kemasNonPita = (int) (clone $approvedKemas)->sum('non_pita_qty');
        $kemasBatches = (clone $approvedKemas)->count();
        $kemasActiveDays = (clone $approvedKemas)->distinct('packing_date')->count('packing_date');

        $previousGilingQty = null;
        $previousKemasQty = null;
        $gilingDelta = ['percent' => null, 'trend' => 'none'];
        $kemasDelta = ['percent' => null, 'trend' => 'none'];

        if ($period['prev_start'] !== null && $period['prev_end'] !== null) {
            $prevStartStr = $period['prev_start']->toDateString();
            $prevEndStr = $period['prev_end']->toDateString();

            $previousGilingQty = (int) ProductionLog::query()
                ->whereDate('production_date', '>=', $prevStartStr)
                ->whereDate('production_date', '<=', $prevEndStr)
                ->whereHas('materialTransaction', fn (Builder $query): Builder => $query->where('status', 'approved'))
                ->sum('produced_qty');

            $previousKemasQty = (int) PackingLog::query()
                ->whereDate('packing_date', '>=', $prevStartStr)
                ->whereDate('packing_date', '<=', $prevEndStr)
                ->whereHas('inputProductTransaction', fn (Builder $query): Builder => $query->where('status', 'approved'))
                ->sum('packed_qty');

            $gilingDelta = $this->calculateDelta($gilingQty, $previousGilingQty);
            $kemasDelta = $this->calculateDelta($kemasQty, $previousKemasQty);
        }

        $threshold = $this->minStockThreshold;

        $lowMaterialsQuery = MaterialStock::query()
            ->where('quantity', '<=', $threshold)
            ->whereHas('material');

        $lowProductsQuery = ProductStock::query()
            ->where('stock_type', 'good')
            ->where('quantity', '<=', $threshold)
            ->whereHas('product', fn (Builder $query): Builder => $query->where('status', 'active'));

        $lowMaterialsCount = (clone $lowMaterialsQuery)->count();
        $lowProductsCount = (clone $lowProductsQuery)->count();
        $outOfStockCount = (clone $lowMaterialsQuery)->where('quantity', '<=', 0)->count()
            + (clone $lowProductsQuery)->where('quantity', '<=', 0)->count();

        $isSingleDay = in_array($this->periodMode, [self::PERIOD_TODAY, self::PERIOD_SINGLE_DATE], true);

        return [
            'mode' => $this->periodMode,
            'label' => $period['label'],
            'short_label' => $this->getShortPeriodBadge(),
            'comparison_label' => $period['comparison_label'],
            'giling_title' => $isSingleDay ? 'Produksi Giling Harian' : 'Total Produksi Giling',
            'kemas_title' => $isSingleDay ? 'Produksi Kemas Harian' : 'Total Produksi Kemas',
            'giling' => [
                'qty' => $gilingQty,
                'rejected' => $gilingRejected,
                'batches' => $gilingBatches,
                'active_days' => $gilingActiveDays,
                'previous_qty' => $previousGilingQty,
                'delta_percent' => $gilingDelta['percent'],
                'trend' => $gilingDelta['trend'],
            ],
            'kemas' => [
                'qty' => $kemasQty,
                'pelekatan' => $kemasPelekatan,
                'non_pita' => $kemasNonPita,
                'batches' => $kemasBatches,
                'active_days' => $kemasActiveDays,
                'previous_qty' => $previousKemasQty,
                'delta_percent' => $kemasDelta['percent'],
                'trend' => $kemasDelta['trend'],
            ],
            'low_stock' => [
                'total' => $lowMaterialsCount + $lowProductsCount,
                'materials_count' => $lowMaterialsCount,
                'products_count' => $lowProductsCount,
                'out_of_stock_count' => $outOfStockCount,
                'threshold' => $threshold,
            ],
        ];
    }

    public function viewLowStockAction(): Action
    {
        return Action::make('viewLowStock')
            ->label('Daftar Stok Minimum')
            ->modalWidth(Width::ThreeExtraLarge)
            ->modalHeading(fn (): string => 'Peringatan Stok Minimum (≤ '.number_format($this->minStockThreshold, 0, ',', '.').' unit)')
            ->modalDescription('Daftar bahan baku/penolong dan produk bagus dengan stok saat ini di bawah atau sama dengan batas minimum yang dipilih.')
            ->modalContent(function (): View {
                return view('filament.widgets.partials.low-stock-modal', [
                    'threshold' => $this->minStockThreshold,
                    'lowMaterials' => $this->getLowStockMaterials(),
                    'lowProducts' => $this->getLowStockProducts(),
                    'materialStockUrl' => MaterialStockResource::getUrl('index'),
                    'productStockUrl' => ProductStockResource::getUrl('index'),
                ]);
            })
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }

    public function getShortPeriodBadge(): string
    {
        return match ($this->periodMode) {
            self::PERIOD_ALL => 'Semua Tanggal',
            self::PERIOD_TODAY => 'Hari Ini',
            self::PERIOD_THIS_WEEK => 'Minggu Ini',
            self::PERIOD_THIS_MONTH => 'Bulan Ini',
            self::PERIOD_SINGLE_DATE => filled($this->selectedDate)
                ? CarbonImmutable::parse($this->selectedDate)->translatedFormat('d M Y')
                : 'Tanggal Tertentu',
            self::PERIOD_DATE_RANGE => filled($this->startDate) && filled($this->endDate)
                ? CarbonImmutable::parse($this->startDate)->translatedFormat('d M').' – '.CarbonImmutable::parse($this->endDate)->translatedFormat('d M Y')
                : 'Rentang Tanggal',
            default => 'Hari Ini',
        };
    }

    /**
     * @return array{
     *     start: ?CarbonImmutable,
     *     end: ?CarbonImmutable,
     *     prev_start: ?CarbonImmutable,
     *     prev_end: ?CarbonImmutable,
     *     label: string,
     *     comparison_label: ?string,
     * }
     */
    private function resolvePeriodWindow(): array
    {
        $today = CarbonImmutable::today();

        return match ($this->periodMode) {
            self::PERIOD_ALL => [
                'start' => null,
                'end' => null,
                'prev_start' => null,
                'prev_end' => null,
                'label' => 'Semua Tanggal Produksi (Keseluruhan)',
                'comparison_label' => null,
            ],
            self::PERIOD_THIS_WEEK => (function () use ($today): array {
                $week = app(ProductionPayoutService::class)->resolveWeekRange($today);

                return [
                    'start' => $week['start'],
                    'end' => $week['end'],
                    'prev_start' => $week['start']->subWeek(),
                    'prev_end' => $week['end']->subWeek(),
                    'label' => 'Minggu Ini ('.$week['start']->translatedFormat('d M').' – '.$week['end']->translatedFormat('d M Y').')',
                    'comparison_label' => 'vs minggu lalu',
                ];
            })(),
            self::PERIOD_THIS_MONTH => [
                'start' => $today->startOfMonth(),
                'end' => $today->endOfMonth(),
                'prev_start' => $today->subMonthNoOverflow()->startOfMonth(),
                'prev_end' => $today->subMonthNoOverflow()->endOfMonth(),
                'label' => 'Bulan '.$today->translatedFormat('F Y'),
                'comparison_label' => 'vs bulan lalu',
            ],
            self::PERIOD_SINGLE_DATE => (function () use ($today): array {
                $date = filled($this->selectedDate)
                    ? CarbonImmutable::parse($this->selectedDate)->startOfDay()
                    : $today;

                return [
                    'start' => $date,
                    'end' => $date,
                    'prev_start' => $date->subDay(),
                    'prev_end' => $date->subDay(),
                    'label' => $date->translatedFormat('l, d M Y'),
                    'comparison_label' => 'vs kemarin',
                ];
            })(),
            self::PERIOD_DATE_RANGE => (function () use ($today): array {
                $start = filled($this->startDate)
                    ? CarbonImmutable::parse($this->startDate)->startOfDay()
                    : $today->startOfMonth();
                $end = filled($this->endDate)
                    ? CarbonImmutable::parse($this->endDate)->startOfDay()
                    : $today;

                if ($end->lt($start)) {
                    [$start, $end] = [$end, $start];
                }

                $daysSpan = (int) $start->diffInDays($end) + 1;

                return [
                    'start' => $start,
                    'end' => $end,
                    'prev_start' => $start->subDays($daysSpan),
                    'prev_end' => $start->subDay(),
                    'label' => $start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y'),
                    'comparison_label' => 'vs periode sebelumnya',
                ];
            })(),
            default => [
                'start' => $today,
                'end' => $today,
                'prev_start' => $today->subDay(),
                'prev_end' => $today->subDay(),
                'label' => $today->translatedFormat('l, d M Y'),
                'comparison_label' => 'vs kemarin',
            ],
        };
    }

    private function persistFilters(): void
    {
        session()->put(self::SESSION_KEY, [
            'period_mode' => $this->periodMode,
            'selected_date' => $this->selectedDate,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'min_stock_threshold' => $this->minStockThreshold,
        ]);
    }

    /**
     * @return Collection<int, MaterialStock>
     */
    private function getLowStockMaterials(): Collection
    {
        return MaterialStock::query()
            ->with('material')
            ->where('quantity', '<=', $this->minStockThreshold)
            ->whereHas('material')
            ->orderBy('quantity')
            ->get();
    }

    /**
     * @return Collection<int, ProductStock>
     */
    private function getLowStockProducts(): Collection
    {
        return ProductStock::query()
            ->with('product')
            ->where('stock_type', 'good')
            ->where('quantity', '<=', $this->minStockThreshold)
            ->whereHas('product', fn (Builder $query): Builder => $query->where('status', 'active'))
            ->orderBy('quantity')
            ->get();
    }

    /**
     * @return array{percent: ?float, trend: string}
     */
    private function calculateDelta(int $current, int $previous): array
    {
        if ($previous === 0) {
            if ($current === 0) {
                return ['percent' => 0.0, 'trend' => 'flat'];
            }

            return ['percent' => null, 'trend' => 'up'];
        }

        $percent = round((($current - $previous) / $previous) * 100, 1);

        $trend = match (true) {
            $percent > 0 => 'up',
            $percent < 0 => 'down',
            default => 'flat',
        };

        return ['percent' => $percent, 'trend' => $trend];
    }
}
