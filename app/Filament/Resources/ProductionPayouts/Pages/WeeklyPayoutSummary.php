<?php

namespace App\Filament\Resources\ProductionPayouts\Pages;

use App\Filament\Resources\ProductionPayouts\ProductionPayoutResource;
use App\Models\ProductionPayout;
use App\Models\User;
use App\Models\WorkingStation;
use App\Services\ProductionPayoutService;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Url;

class WeeklyPayoutSummary extends Page
{
    protected static string $resource = ProductionPayoutResource::class;

    protected static ?string $breadcrumb = 'Rekap Mingguan';

    protected string $view = 'filament.resources.production-payouts.pages.weekly-payout-summary';

    #[Url(as: 'minggu')]
    public string $weekStart = '';

    #[Url(as: 'sumber')]
    public string $sourceFilter = 'all';

    #[Url(as: 'meja')]
    public ?string $stationFilter = null;

    #[Url(as: 'status')]
    public string $statusFilter = 'all';

    #[Url(as: 'cari')]
    public string $search = '';

    /**
     * @var array<int, int>
     */
    public array $selectedEmployeeIds = [];

    public function mount(): void
    {
        abort_unless(ProductionPayoutResource::canViewAny(), 403);

        $service = app(ProductionPayoutService::class);
        $anchor = filled($this->weekStart)
            ? CarbonImmutable::parse($this->weekStart)
            : CarbonImmutable::today();

        $range = $service->resolveWeekRange($anchor);
        $this->weekStart = $range['start']->toDateString();
    }

    public function getTitle(): string|Htmlable
    {
        return 'Kalkulator Upah';
    }

    public function getSubheading(): string|Htmlable|null
    {
        $range = $this->getWeekRange();
        $period = e($range['start']->translatedFormat('d M Y').' – '.$range['end']->translatedFormat('d M Y'));

        return new HtmlString(
            '<span class="payout-subheading-wrap">'
            .'<span class="payout-subheading-badge">Rekap Mingguan • Sabtu–Jumat</span>'
            .'<span class="payout-subheading-period">'
            .'<svg class="payout-subheading-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">'
            .'<path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />'
            .'</svg>'
            ."<span>{$period}</span>"
            .'</span>'
            .'</span>'
        );
    }

    /**
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    public function getWeekRange(): array
    {
        $service = app(ProductionPayoutService::class);
        $anchor = filled($this->weekStart)
            ? CarbonImmutable::parse($this->weekStart)
            : CarbonImmutable::today();

        return $service->resolveWeekRange($anchor);
    }

    public function previousWeek(): void
    {
        $range = $this->getWeekRange();
        $this->weekStart = $range['start']->subWeek()->toDateString();
        $this->selectedEmployeeIds = [];
    }

    public function nextWeek(): void
    {
        $range = $this->getWeekRange();
        $this->weekStart = $range['start']->addWeek()->toDateString();
        $this->selectedEmployeeIds = [];
    }

    public function goToCurrentWeek(): void
    {
        $range = app(ProductionPayoutService::class)->resolveWeekRange(CarbonImmutable::today());
        $this->weekStart = $range['start']->toDateString();
        $this->selectedEmployeeIds = [];
    }

    public function updatedWeekStart(string $value): void
    {
        if (blank($value)) {
            $this->goToCurrentWeek();

            return;
        }

        $range = app(ProductionPayoutService::class)->resolveWeekRange(CarbonImmutable::parse($value));
        $this->weekStart = $range['start']->toDateString();
        $this->selectedEmployeeIds = [];
    }

    public function updatedSourceFilter(): void
    {
        $this->selectedEmployeeIds = [];
    }

    public function updatedStationFilter(): void
    {
        $this->selectedEmployeeIds = [];
    }

    public function updatedStatusFilter(): void
    {
        $this->selectedEmployeeIds = [];
    }

    public function toggleSelectAllUnpaid(): void
    {
        $summary = $this->getSummaryData();
        $unpaidEmployeeIds = collect($summary['employees'])
            ->filter(fn (array $row): bool => $row['unpaid_ids'] !== [])
            ->pluck('employee_id')
            ->values()
            ->all();

        $current = array_map('intval', $this->selectedEmployeeIds);

        if ($unpaidEmployeeIds !== [] && count(array_intersect($unpaidEmployeeIds, $current)) === count($unpaidEmployeeIds)) {
            $this->selectedEmployeeIds = [];

            return;
        }

        $this->selectedEmployeeIds = $unpaidEmployeeIds;
    }

    /**
     * @return array<string, mixed>
     */
    public function getSummaryData(): array
    {
        $range = $this->getWeekRange();

        return app(ProductionPayoutService::class)->buildWeeklySummary(
            weekStart: $range['start'],
            weekEnd: $range['end'],
            sourceType: $this->sourceFilter,
            stationId: filled($this->stationFilter) ? (int) $this->stationFilter : null,
            status: $this->statusFilter,
            search: $this->search,
        );
    }

    /**
     * @return Collection<int, WorkingStation>
     */
    public function getStations(): Collection
    {
        return WorkingStation::query()
            ->orderBy('station_type')
            ->orderBy('name')
            ->get(['id', 'name', 'station_type']);
    }

    public function getPrintAllUrl(): string
    {
        $range = $this->getWeekRange();

        return route('production-payouts.print-slip', array_filter([
            'week_start' => $range['start']->toDateString(),
            'source_type' => $this->sourceFilter !== 'all' ? $this->sourceFilter : null,
            'station_id' => filled($this->stationFilter) ? (int) $this->stationFilter : null,
            'status' => $this->statusFilter !== 'all' ? $this->statusFilter : null,
            'search' => filled($this->search) ? $this->search : null,
        ], fn ($value): bool => $value !== null && $value !== ''));
    }

    public function getEmployeePrintUrl(int $employeeId): string
    {
        $range = $this->getWeekRange();

        return route('production-payouts.print-slip', array_filter([
            'week_start' => $range['start']->toDateString(),
            'employee_id' => $employeeId,
            'source_type' => $this->sourceFilter !== 'all' ? $this->sourceFilter : null,
        ], fn ($value): bool => $value !== null && $value !== ''));
    }

    public function formatRupiah(float|int|string $amount, bool $withDecimals = false): string
    {
        return app(ProductionPayoutService::class)->formatRupiah($amount, $withDecimals);
    }

    public function viewEmployeeDetailAction(): Action
    {
        return Action::make('viewEmployeeDetail')
            ->label('Detail Upah')
            ->modalWidth(Width::ThreeExtraLarge)
            ->modalHeading(function (array $arguments): string {
                $employeeId = (int) ($arguments['employee_id'] ?? 0);
                $summary = $this->getEmployeeDetailSummary($employeeId);
                $employee = $summary['employees'][0] ?? null;

                return 'Detail Upah Mingguan — '.($employee['employee_name'] ?? 'Karyawan');
            })
            ->modalDescription(function (array $arguments): string {
                $employeeId = (int) ($arguments['employee_id'] ?? 0);
                $summary = $this->getEmployeeDetailSummary($employeeId);
                $employee = $summary['employees'][0] ?? null;
                $station = $employee['station_name'] ?? '-';

                return "Meja: {$station} • Periode: {$summary['period_label']}";
            })
            ->modalContent(function (array $arguments): View {
                $employeeId = (int) ($arguments['employee_id'] ?? 0);
                $range = $this->getWeekRange();
                $service = app(ProductionPayoutService::class);
                $summary = $this->getEmployeeDetailSummary($employeeId);
                $employee = $summary['employees'][0] ?? null;

                $dailyPayouts = ProductionPayout::query()
                    ->where('employee_id', $employeeId)
                    ->whereBetween('work_date', [$range['start']->toDateString(), $range['end']->toDateString()])
                    ->when(
                        $this->sourceFilter !== 'all',
                        fn ($query) => $query->where('source_type', $this->sourceFilter),
                    )
                    ->with(['product:id,name,unit', 'paidBy:id,name'])
                    ->orderBy('work_date')
                    ->orderBy('id')
                    ->get();

                return view('filament.resources.production-payouts.partials.employee-weekly-detail', [
                    'summary' => $summary,
                    'employee' => $employee,
                    'dailyPayouts' => $dailyPayouts,
                    'payoutService' => $service,
                ]);
            })
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->extraModalFooterActions(function (array $arguments): array {
                $employeeId = (int) ($arguments['employee_id'] ?? 0);
                $summary = $this->getEmployeeDetailSummary($employeeId);
                $employee = $summary['employees'][0] ?? null;

                $actions = [
                    Action::make('print_employee_slip_from_modal')
                        ->label('Cetak Slip')
                        ->icon('heroicon-o-printer')
                        ->color('gray')
                        ->url($this->getEmployeePrintUrl($employeeId), shouldOpenInNewTab: true),
                ];

                if ($employee !== null && $employee['unpaid_ids'] !== []) {
                    $unpaidIds = $employee['unpaid_ids'];
                    $employeeName = $employee['employee_name'];
                    $unpaidAmount = $this->formatRupiah($employee['unpaid_amount']);

                    $actions[] = Action::make('mark_paid_from_detail')
                        ->label('Tandai Dibayar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Tandai Upah Mingguan Sudah Dibayar?')
                        ->modalDescription("Menandai {$employee['unpaid_count']} catatan harian belum dibayar milik {$employeeName} ({$unpaidAmount}) sebagai Sudah Dibayar dan menguncinya dari sinkronisasi ulang.")
                        ->modalSubmitActionLabel('Ya, Tandai Dibayar')
                        ->cancelParentActions()
                        ->action(function () use ($unpaidIds): void {
                            abort_unless(auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']), 403);

                            /** @var User $user */
                            $user = auth()->user();
                            $updated = app(ProductionPayoutService::class)->markAsPaid($unpaidIds, $user);

                            Notification::make()
                                ->title('Upah ditandai sudah dibayar')
                                ->body("{$updated} catatan harian berhasil ditandai sebagai Sudah Dibayar.")
                                ->success()
                                ->send();
                        });
                }

                return $actions;
            });
    }

    /**
     * @return array<string, mixed>
     */
    private function getEmployeeDetailSummary(int $employeeId): array
    {
        $range = $this->getWeekRange();

        return app(ProductionPayoutService::class)->buildWeeklySummary(
            weekStart: $range['start'],
            weekEnd: $range['end'],
            sourceType: $this->sourceFilter,
            employeeId: $employeeId,
        );
    }

    public function markEmployeePaidAction(): Action
    {
        return Action::make('markEmployeePaid')
            ->label('Tandai Dibayar')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->size('sm')
            ->requiresConfirmation()
            ->modalHeading('Tandai Upah Mingguan Sudah Dibayar?')
            ->modalDescription(function (array $arguments): string {
                $employeeName = $arguments['employee_name'] ?? 'karyawan ini';
                $unpaidIds = $arguments['unpaid_ids'] ?? [];
                $amount = (float) ($arguments['unpaid_amount'] ?? 0);
                $formatted = $this->formatRupiah($amount);
                $count = count($unpaidIds);

                return "Menandai {$count} catatan harian belum dibayar milik {$employeeName} ({$formatted}) sebagai Sudah Dibayar. Data yang sudah dibayar akan terkunci dari sinkronisasi ulang.";
            })
            ->modalSubmitActionLabel('Ya, Tandai Dibayar')
            ->action(function (array $arguments): void {
                abort_unless(auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']), 403);

                $unpaidIds = array_map('intval', $arguments['unpaid_ids'] ?? []);
                /** @var User $user */
                $user = auth()->user();

                $updated = app(ProductionPayoutService::class)->markAsPaid($unpaidIds, $user);

                Notification::make()
                    ->title('Upah ditandai sudah dibayar')
                    ->body("{$updated} catatan harian berhasil ditandai sebagai Sudah Dibayar.")
                    ->success()
                    ->send();
            });
    }

    public function markSelectedPaidAction(): Action
    {
        return Action::make('markSelectedPaid')
            ->label('Tandai Terpilih Dibayar')
            ->icon('heroicon-o-banknotes')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Tandai Karyawan Terpilih Sudah Dibayar?')
            ->modalDescription(function (): string {
                $summary = $this->getSummaryData();
                $selectedIds = array_map('intval', $this->selectedEmployeeIds);
                $matched = collect($summary['employees'])
                    ->filter(fn (array $row): bool => in_array($row['employee_id'], $selectedIds, true) && $row['unpaid_ids'] !== []);

                $employeeCount = $matched->count();
                $payoutIds = $matched->flatMap(fn (array $row): array => $row['unpaid_ids'])->values()->all();
                $totalUnpaid = (float) ProductionPayout::query()->whereIn('id', $payoutIds)->sum('total_amount');

                return "Akan menandai seluruh catatan belum dibayar untuk {$employeeCount} karyawan terpilih (".count($payoutIds)." catatan harian, total {$this->formatRupiah($totalUnpaid)}) sebagai Sudah Dibayar dan menguncinya dari sinkronisasi ulang.";
            })
            ->modalSubmitActionLabel('Ya, Tandai Semua Dibayar')
            ->action(function (): void {
                abort_unless(auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']), 403);

                $summary = $this->getSummaryData();
                $selectedIds = array_map('intval', $this->selectedEmployeeIds);
                $payoutIds = collect($summary['employees'])
                    ->filter(fn (array $row): bool => in_array($row['employee_id'], $selectedIds, true))
                    ->flatMap(fn (array $row): array => $row['unpaid_ids'])
                    ->values()
                    ->all();

                if ($payoutIds === []) {
                    Notification::make()
                        ->title('Tidak ada upah belum dibayar')
                        ->body('Pilih minimal satu karyawan yang masih memiliki upah belum dibayar.')
                        ->warning()
                        ->send();

                    return;
                }

                /** @var User $user */
                $user = auth()->user();
                $updated = app(ProductionPayoutService::class)->markAsPaid($payoutIds, $user);
                $this->selectedEmployeeIds = [];

                Notification::make()
                    ->title('Upah karyawan terpilih ditandai dibayar')
                    ->body("{$updated} catatan harian berhasil ditandai sebagai Sudah Dibayar.")
                    ->success()
                    ->send();
            });
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync_payouts')
                ->label('Hitung / Sinkronkan Upah')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->modalHeading('Sinkronkan Upah dari Log Giling & Kemas')
                ->modalDescription('Menghitung atau memperbarui upah harian dari hari Giling & Kemas yang sudah ditutup (status Closed) dengan ambilan disetujui. Data yang sudah berstatus Dibayar tidak akan diubah.')
                ->schema(function (): array {
                    $range = $this->getWeekRange();

                    return [
                        Select::make('scope')
                            ->label('Rentang Sinkronisasi')
                            ->options([
                                'selected_week' => 'Minggu Terpilih ('.$range['start']->translatedFormat('d M Y').' – '.$range['end']->translatedFormat('d M Y').')',
                                'custom_range' => 'Rentang Tanggal Custom',
                            ])
                            ->default('selected_week')
                            ->native(false)
                            ->live()
                            ->required(),
                        DatePicker::make('start_date')
                            ->label('Tanggal Mulai')
                            ->default($range['start']->toDateString())
                            ->visible(fn (Get $get): bool => $get('scope') === 'custom_range')
                            ->required(fn (Get $get): bool => $get('scope') === 'custom_range'),
                        DatePicker::make('end_date')
                            ->label('Tanggal Selesai')
                            ->default($range['end']->toDateString())
                            ->afterOrEqual('start_date')
                            ->visible(fn (Get $get): bool => $get('scope') === 'custom_range')
                            ->required(fn (Get $get): bool => $get('scope') === 'custom_range'),
                    ];
                })
                ->modalSubmitActionLabel('Sinkronkan Sekarang')
                ->action(function (array $data): void {
                    abort_unless(auth()->user()?->hasAnyRole(['super_admin', 'prod_admin']), 403);

                    $range = $this->getWeekRange();
                    $start = ($data['scope'] ?? 'selected_week') === 'custom_range'
                        ? CarbonImmutable::parse($data['start_date'])
                        : $range['start'];
                    $end = ($data['scope'] ?? 'selected_week') === 'custom_range'
                        ? CarbonImmutable::parse($data['end_date'])
                        : $range['end'];

                    $result = app(ProductionPayoutService::class)->syncForDateRange($start, $end);

                    $parts = [];
                    $parts[] = "{$result['created']} dibuat";
                    $parts[] = "{$result['updated']} diperbarui";

                    if ($result['skipped_paid'] > 0) {
                        $parts[] = "{$result['skipped_paid']} dilewati (sudah dibayar)";
                    }

                    Notification::make()
                        ->title('Sinkronisasi upah selesai')
                        ->body('Hasil: '.implode(', ', $parts).'.')
                        ->success()
                        ->send();

                    if ($result['missing_rate_products'] !== []) {
                        $missingList = implode(', ', $result['missing_rate_products']);

                        Notification::make()
                            ->title('Beberapa produk belum memiliki tarif')
                            ->body("Produk berikut dilewati karena belum memiliki Tarif Produksi: {$missingList}. Atur di menu Tarif Produksi lalu sinkronkan ulang.")
                            ->warning()
                            ->persistent()
                            ->send();
                    }
                }),
            Action::make('print_all_slips')
                ->label('Cetak Semua Slip')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->url(fn (): string => $this->getPrintAllUrl(), shouldOpenInNewTab: true),
            Action::make('daily_audit')
                ->label('Rincian Harian')
                ->icon('heroicon-o-table-cells')
                ->color('gray')
                ->url(ProductionPayoutResource::getUrl('daily')),
        ];
    }
}
