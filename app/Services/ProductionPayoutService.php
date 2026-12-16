<?php

namespace App\Services;

use App\Models\PackingDay;
use App\Models\PackingLog;
use App\Models\ProductionDay;
use App\Models\ProductionLog;
use App\Models\ProductionPayout;
use App\Models\ProductionRate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProductionPayoutService
{
    /**
     * Ordered day labels for the Saturday–Friday weekly payout cycle.
     *
     * @var array<int, string>
     */
    public const array WEEK_DAY_LABELS = [
        0 => 'SABTU',
        1 => 'MINGGU',
        2 => 'SENIN',
        3 => 'SELASA',
        4 => 'RABU',
        5 => 'KAMIS',
        6 => 'JUMAT',
    ];

    /**
     * Indonesian uppercase month names for slip headers.
     *
     * @var array<int, string>
     */
    private const array INDONESIAN_MONTHS = [
        1 => 'JANUARI',
        2 => 'FEBRUARI',
        3 => 'MARET',
        4 => 'APRIL',
        5 => 'MEI',
        6 => 'JUNI',
        7 => 'JULI',
        8 => 'AGUSTUS',
        9 => 'SEPTEMBER',
        10 => 'OKTOBER',
        11 => 'NOVEMBER',
        12 => 'DESEMBER',
    ];

    /**
     * Resolve the Saturday–Friday pay week containing the given date.
     *
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    public function resolveWeekRange(?CarbonInterface $date = null): array
    {
        $anchor = $date !== null
            ? CarbonImmutable::instance($date)->startOfDay()
            : CarbonImmutable::today();

        $start = $anchor->isSaturday()
            ? $anchor
            : $anchor->previous(CarbonInterface::SATURDAY)->startOfDay();

        return [
            'start' => $start,
            'end' => $start->addDays(6)->startOfDay(),
        ];
    }

    /**
     * Format the Saturday–Friday period label for slip headers.
     */
    public function formatSlipPeriodHeader(CarbonInterface $weekStart, CarbonInterface $weekEnd): string
    {
        $startMonth = self::INDONESIAN_MONTHS[$weekStart->month];
        $endMonth = self::INDONESIAN_MONTHS[$weekEnd->month];

        if ($weekStart->year !== $weekEnd->year) {
            return "{$weekStart->day} {$startMonth} {$weekStart->year} - {$weekEnd->day} {$endMonth} {$weekEnd->year}";
        }

        if ($weekStart->month !== $weekEnd->month) {
            return "{$weekStart->day} {$startMonth} - {$weekEnd->day} {$endMonth} / {$weekEnd->year}";
        }

        return "{$weekStart->day}-{$weekEnd->day} {$endMonth} / {$weekEnd->year}";
    }

    /**
     * Format currency in Indonesian Rupiah format.
     */
    public function formatRupiah(float|int|string $amount, bool $withDecimals = false): string
    {
        $numeric = (float) $amount;

        if ($withDecimals) {
            return 'Rp '.number_format($numeric, 2, ',', '.');
        }

        $decimals = floor($numeric) == $numeric ? 0 : 2;

        return 'Rp '.number_format($numeric, $decimals, ',', '.');
    }

    /**
     * Generate or update unpaid payouts for a closed ProductionDay (Giling).
     *
     * @return array{created: int, updated: int, skipped_paid: int, missing_rate: bool, product_name: ?string}
     */
    public function generateForProductionDay(ProductionDay $day): array
    {
        $day->loadMissing('outputProduct');
        $productName = $day->outputProduct?->name;

        if (! $day->isClosed()) {
            return [
                'created' => 0,
                'updated' => 0,
                'skipped_paid' => 0,
                'missing_rate' => false,
                'product_name' => $productName,
            ];
        }

        $rate = ProductionRate::query()
            ->where('product_id', $day->output_product_id)
            ->first();

        if ($rate === null) {
            return [
                'created' => 0,
                'updated' => 0,
                'skipped_paid' => 0,
                'missing_rate' => true,
                'product_name' => $productName,
            ];
        }

        $logs = ProductionLog::query()
            ->where('production_day_id', $day->id)
            ->whereHas('materialTransaction', fn (Builder $query): Builder => $query->where('status', 'approved'))
            ->with('employee:id,station_id')
            ->get(['id', 'employee_id', 'station_id', 'produced_qty']);

        $aggregated = $logs
            ->groupBy('employee_id')
            ->map(function (Collection $employeeLogs): array {
                /** @var ProductionLog $firstLog */
                $firstLog = $employeeLogs->first();

                return [
                    'employee_id' => (int) $firstLog->employee_id,
                    'station_id' => $firstLog->station_id ?? $firstLog->employee?->station_id,
                    'qty' => (int) $employeeLogs->sum('produced_qty'),
                ];
            })
            ->filter(fn (array $row): bool => $row['qty'] > 0);

        return $this->upsertDayPayouts(
            sourceType: ProductionPayout::SOURCE_GILING,
            dayColumn: 'production_day_id',
            dayId: $day->id,
            productId: (int) $day->output_product_id,
            workDate: $day->production_date->toDateString(),
            rateAmount: (float) $rate->amount_per_unit,
            aggregatedByEmployee: $aggregated,
            productName: $productName,
        );
    }

    /**
     * Generate or update unpaid payouts for a closed PackingDay (Kemas).
     *
     * @return array{created: int, updated: int, skipped_paid: int, missing_rate: bool, product_name: ?string}
     */
    public function generateForPackingDay(PackingDay $day): array
    {
        $day->loadMissing('outputProduct');
        $productName = $day->outputProduct?->name;

        if (! $day->isClosed()) {
            return [
                'created' => 0,
                'updated' => 0,
                'skipped_paid' => 0,
                'missing_rate' => false,
                'product_name' => $productName,
            ];
        }

        $rate = ProductionRate::query()
            ->where('product_id', $day->output_product_id)
            ->first();

        if ($rate === null) {
            return [
                'created' => 0,
                'updated' => 0,
                'skipped_paid' => 0,
                'missing_rate' => true,
                'product_name' => $productName,
            ];
        }

        $logs = PackingLog::query()
            ->where('packing_day_id', $day->id)
            ->whereHas('inputProductTransaction', fn (Builder $query): Builder => $query->where('status', 'approved'))
            ->with('employee:id,station_id')
            ->get(['id', 'employee_id', 'station_id', 'packed_qty']);

        $aggregated = $logs
            ->groupBy('employee_id')
            ->map(function (Collection $employeeLogs): array {
                /** @var PackingLog $firstLog */
                $firstLog = $employeeLogs->first();

                return [
                    'employee_id' => (int) $firstLog->employee_id,
                    'station_id' => $firstLog->station_id ?? $firstLog->employee?->station_id,
                    'qty' => (int) $employeeLogs->sum('packed_qty'),
                ];
            })
            ->filter(fn (array $row): bool => $row['qty'] > 0);

        return $this->upsertDayPayouts(
            sourceType: ProductionPayout::SOURCE_KEMAS,
            dayColumn: 'packing_day_id',
            dayId: $day->id,
            productId: (int) $day->output_product_id,
            workDate: $day->packing_date->toDateString(),
            rateAmount: (float) $rate->amount_per_unit,
            aggregatedByEmployee: $aggregated,
            productName: $productName,
        );
    }

    /**
     * Synchronize payouts for all closed ProductionDay and PackingDay records within a date range.
     *
     * @return array{created: int, updated: int, skipped_paid: int, missing_rate_products: array<int, string>}
     */
    public function syncForDateRange(CarbonInterface $startDate, CarbonInterface $endDate): array
    {
        $start = $startDate->toDateString();
        $end = $endDate->toDateString();

        $created = 0;
        $updated = 0;
        $skippedPaid = 0;
        $missingRateProducts = [];

        DB::transaction(function () use ($start, $end, &$created, &$updated, &$skippedPaid, &$missingRateProducts): void {
            $productionDays = ProductionDay::query()
                ->where('status', 'closed')
                ->whereBetween('production_date', [$start, $end])
                ->with('outputProduct')
                ->get();

            foreach ($productionDays as $productionDay) {
                $result = $this->generateForProductionDay($productionDay);
                $created += $result['created'];
                $updated += $result['updated'];
                $skippedPaid += $result['skipped_paid'];

                if ($result['missing_rate'] && filled($result['product_name'])) {
                    $missingRateProducts[$productionDay->output_product_id] = $result['product_name'];
                }
            }

            $packingDays = PackingDay::query()
                ->where('status', 'closed')
                ->whereBetween('packing_date', [$start, $end])
                ->with('outputProduct')
                ->get();

            foreach ($packingDays as $packingDay) {
                $result = $this->generateForPackingDay($packingDay);
                $created += $result['created'];
                $updated += $result['updated'];
                $skippedPaid += $result['skipped_paid'];

                if ($result['missing_rate'] && filled($result['product_name'])) {
                    $missingRateProducts[$packingDay->output_product_id] = $result['product_name'];
                }
            }
        });

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped_paid' => $skippedPaid,
            'missing_rate_products' => array_values($missingRateProducts),
        ];
    }

    /**
     * Mark a list of unpaid ProductionPayout IDs as paid.
     *
     * @param  array<int, int>|Collection<int, int>  $payoutIds
     */
    public function markAsPaid(array|Collection $payoutIds, User $paidBy): int
    {
        $ids = collect($payoutIds)->filter()->unique()->values()->all();

        if ($ids === []) {
            return 0;
        }

        return ProductionPayout::query()
            ->whereIn('id', $ids)
            ->where('status', ProductionPayout::STATUS_UNPAID)
            ->update([
                'status' => ProductionPayout::STATUS_PAID,
                'paid_at' => now(),
                'paid_by' => $paidBy->id,
            ]);
    }

    /**
     * Build the Saturday–Friday weekly payout summary grouped per employee and per product line.
     *
     * @return array{
     *     week_start: CarbonImmutable,
     *     week_end: CarbonImmutable,
     *     period_label: string,
     *     days: array<int, array{offset: int, label: string, date: CarbonImmutable}>,
     *     employees: array<int, array{
     *         employee_id: int,
     *         employee_name: string,
     *         station_id: ?int,
     *         station_name: string,
     *         job: ?string,
     *         source_types: array<int, string>,
     *         lines: array<int, array{
     *             source_type: string,
     *             product_id: int,
     *             product_name: string,
     *             unit: string,
     *             unit_header: string,
     *             rate: float,
     *             daily: array<int, int>,
     *             total_qty: int,
     *             total_amount: float,
     *         }>,
     *         daily_qty: array<int, int>,
     *         total_qty: int,
     *         total_amount: float,
     *         unit_header: string,
     *         payout_ids: array<int, int>,
     *         unpaid_ids: array<int, int>,
     *         unpaid_amount: float,
     *         paid_count: int,
     *         unpaid_count: int,
     *         status: string,
     *     }>,
     *     totals: array{
     *         employees_count: int,
     *         total_amount: float,
     *         paid_amount: float,
     *         unpaid_amount: float,
     *         paid_employees: int,
     *         unpaid_employees: int,
     *         partial_employees: int,
     *         total_giling_qty: int,
     *         total_kemas_qty: int,
     *     }
     * }
     */
    public function buildWeeklySummary(
        CarbonInterface $weekStart,
        CarbonInterface $weekEnd,
        ?string $sourceType = null,
        ?int $stationId = null,
        ?string $status = null,
        ?string $search = null,
        ?int $employeeId = null,
    ): array {
        $start = CarbonImmutable::instance($weekStart)->startOfDay();
        $end = CarbonImmutable::instance($weekEnd)->startOfDay();

        $days = [];
        for ($offset = 0; $offset < 7; $offset++) {
            $days[$offset] = [
                'offset' => $offset,
                'label' => self::WEEK_DAY_LABELS[$offset],
                'date' => $start->addDays($offset),
            ];
        }

        $query = ProductionPayout::query()
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->with([
                'employee:id,name,job,station_id',
                'employee.workingStation:id,name',
                'station:id,name',
                'product:id,code,name,unit',
            ])
            ->orderBy('work_date')
            ->orderBy('id');

        if (filled($sourceType) && $sourceType !== 'all') {
            $query->where('source_type', $sourceType);
        }

        if ($stationId !== null) {
            $query->where('station_id', $stationId);
        }

        if ($employeeId !== null) {
            $query->where('employee_id', $employeeId);
        }

        if (filled($search)) {
            $term = trim($search);
            $query->whereHas('employee', fn (Builder $employeeQuery): Builder => $employeeQuery->where('name', 'like', "%{$term}%"));
        }

        $payouts = $query->get();

        $employees = [];
        $totalAmount = 0.0;
        $paidAmount = 0.0;
        $unpaidAmount = 0.0;
        $paidEmployees = 0;
        $unpaidEmployees = 0;
        $partialEmployees = 0;
        $totalGilingQty = 0;
        $totalKemasQty = 0;

        foreach ($payouts->groupBy('employee_id') as $empId => $employeePayouts) {
            /** @var ProductionPayout $firstPayout */
            $firstPayout = $employeePayouts->first();
            /** @var ProductionPayout $latestPayout */
            $latestPayout = $employeePayouts->last();

            $paidCount = $employeePayouts->where('status', ProductionPayout::STATUS_PAID)->count();
            $unpaidCount = $employeePayouts->where('status', ProductionPayout::STATUS_UNPAID)->count();

            $employeeStatus = match (true) {
                $unpaidCount === 0 => 'paid',
                $paidCount === 0 => 'unpaid',
                default => 'partial',
            };

            if (filled($status) && $status !== 'all' && $employeeStatus !== $status) {
                continue;
            }

            $dailyTotals = array_fill(0, 7, 0);
            $linesMap = [];

            foreach ($employeePayouts as $payout) {
                $offset = (int) $start->diffInDays($payout->work_date->startOfDay(), false);

                if ($offset < 0 || $offset > 6) {
                    continue;
                }

                $unit = $payout->product?->unit ?? ($payout->source_type === ProductionPayout::SOURCE_KEMAS ? 'bungkus' : 'batang');
                $lineKey = "{$payout->source_type}|{$payout->product_id}|{$payout->rate}";

                if (! isset($linesMap[$lineKey])) {
                    $linesMap[$lineKey] = [
                        'source_type' => $payout->source_type,
                        'product_id' => (int) $payout->product_id,
                        'product_name' => $payout->product?->name ?? '-',
                        'unit' => $unit,
                        'unit_header' => $this->resolveUnitHeader($unit),
                        'rate' => (float) $payout->rate,
                        'daily' => array_fill(0, 7, 0),
                        'total_qty' => 0,
                        'total_amount' => 0.0,
                    ];
                }

                $qty = (int) $payout->produced_qty;
                $amount = (float) $payout->total_amount;

                $linesMap[$lineKey]['daily'][$offset] += $qty;
                $linesMap[$lineKey]['total_qty'] += $qty;
                $linesMap[$lineKey]['total_amount'] = round($linesMap[$lineKey]['total_amount'] + $amount, 2);

                $dailyTotals[$offset] += $qty;

                if ($payout->source_type === ProductionPayout::SOURCE_GILING) {
                    $totalGilingQty += $qty;
                } else {
                    $totalKemasQty += $qty;
                }

                if ($payout->isPaid()) {
                    $paidAmount = round($paidAmount + $amount, 2);
                } else {
                    $unpaidAmount = round($unpaidAmount + $amount, 2);
                }
            }

            $lines = array_values($linesMap);
            $employeeTotalAmount = round((float) $employeePayouts->sum('total_amount'), 2);
            $employeeTotalQty = (int) $employeePayouts->sum('produced_qty');
            $totalAmount = round($totalAmount + $employeeTotalAmount, 2);

            if ($employeeStatus === 'paid') {
                $paidEmployees++;
            } elseif ($employeeStatus === 'unpaid') {
                $unpaidEmployees++;
            } else {
                $partialEmployees++;
            }

            $uniqueHeaders = collect($lines)->pluck('unit_header')->unique()->values();
            $unitHeader = $uniqueHeaders->count() === 1 ? (string) $uniqueHeaders->first() : 'TOTAL OUTPUT';

            $stationName = $latestPayout->station?->name
                ?? $firstPayout->employee?->workingStation?->name
                ?? '-';

            $employees[] = [
                'employee_id' => (int) $empId,
                'employee_name' => $firstPayout->employee?->name ?? 'Karyawan',
                'station_id' => $latestPayout->station_id ?? $firstPayout->employee?->station_id,
                'station_name' => $stationName,
                'job' => $firstPayout->employee?->job,
                'source_types' => $employeePayouts->pluck('source_type')->unique()->values()->all(),
                'lines' => $lines,
                'daily_qty' => $dailyTotals,
                'total_qty' => $employeeTotalQty,
                'total_amount' => $employeeTotalAmount,
                'unit_header' => $unitHeader,
                'payout_ids' => $employeePayouts->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
                'unpaid_ids' => $employeePayouts
                    ->where('status', ProductionPayout::STATUS_UNPAID)
                    ->pluck('id')
                    ->map(fn ($id): int => (int) $id)
                    ->values()
                    ->all(),
                'unpaid_amount' => round((float) $employeePayouts
                    ->where('status', ProductionPayout::STATUS_UNPAID)
                    ->sum('total_amount'), 2),
                'paid_count' => $paidCount,
                'unpaid_count' => $unpaidCount,
                'status' => $employeeStatus,
            ];
        }

        usort($employees, function (array $a, array $b): int {
            $stationCompare = strnatcasecmp($a['station_name'], $b['station_name']);

            if ($stationCompare !== 0) {
                return $stationCompare;
            }

            return strnatcasecmp($a['employee_name'], $b['employee_name']);
        });

        return [
            'week_start' => $start,
            'week_end' => $end,
            'period_label' => $this->formatSlipPeriodHeader($start, $end),
            'days' => $days,
            'employees' => $employees,
            'totals' => [
                'employees_count' => count($employees),
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'unpaid_amount' => $unpaidAmount,
                'paid_employees' => $paidEmployees,
                'unpaid_employees' => $unpaidEmployees,
                'partial_employees' => $partialEmployees,
                'total_giling_qty' => $totalGilingQty,
                'total_kemas_qty' => $totalKemasQty,
            ],
        ];
    }

    /**
     * Upsert daily payouts for a single day while preserving already-paid rows.
     *
     * @param  Collection<int, array{employee_id: int, station_id: ?int, qty: int}>  $aggregatedByEmployee
     * @return array{created: int, updated: int, skipped_paid: int, missing_rate: bool, product_name: ?string}
     */
    private function upsertDayPayouts(
        string $sourceType,
        string $dayColumn,
        int $dayId,
        int $productId,
        string $workDate,
        float $rateAmount,
        Collection $aggregatedByEmployee,
        ?string $productName,
    ): array {
        $existingPayouts = ProductionPayout::query()
            ->where($dayColumn, $dayId)
            ->get()
            ->keyBy('employee_id');

        $created = 0;
        $updated = 0;
        $skippedPaid = 0;
        $activeEmployeeIds = [];

        foreach ($aggregatedByEmployee as $row) {
            $employeeId = $row['employee_id'];
            $activeEmployeeIds[] = $employeeId;
            $qty = $row['qty'];
            $totalAmount = round($qty * $rateAmount, 2);

            /** @var ProductionPayout|null $existing */
            $existing = $existingPayouts->get($employeeId);

            if ($existing !== null) {
                if ($existing->isPaid()) {
                    $skippedPaid++;

                    continue;
                }

                $existing->update([
                    'source_type' => $sourceType,
                    'station_id' => $row['station_id'],
                    'product_id' => $productId,
                    'work_date' => $workDate,
                    'produced_qty' => $qty,
                    'rate' => $rateAmount,
                    'total_amount' => $totalAmount,
                ]);
                $updated++;

                continue;
            }

            ProductionPayout::create([
                'source_type' => $sourceType,
                'production_day_id' => $dayColumn === 'production_day_id' ? $dayId : null,
                'packing_day_id' => $dayColumn === 'packing_day_id' ? $dayId : null,
                'employee_id' => $employeeId,
                'station_id' => $row['station_id'],
                'product_id' => $productId,
                'work_date' => $workDate,
                'produced_qty' => $qty,
                'rate' => $rateAmount,
                'total_amount' => $totalAmount,
                'status' => ProductionPayout::STATUS_UNPAID,
            ]);
            $created++;
        }

        ProductionPayout::query()
            ->where($dayColumn, $dayId)
            ->where('status', ProductionPayout::STATUS_UNPAID)
            ->when($activeEmployeeIds !== [], fn (Builder $query): Builder => $query->whereNotIn('employee_id', $activeEmployeeIds))
            ->delete();

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped_paid' => $skippedPaid,
            'missing_rate' => false,
            'product_name' => $productName,
        ];
    }

    /**
     * Resolve the short uppercase column header label for a product unit.
     */
    private function resolveUnitHeader(string $unit): string
    {
        $normalized = strtolower(trim($unit));

        return match ($normalized) {
            'batang', 'btg' => 'TOTAL BTG',
            'bungkus', 'bks', 'pack', 'pak' => 'TOTAL BKS',
            default => 'TOTAL '.strtoupper($normalized),
        };
    }
}
