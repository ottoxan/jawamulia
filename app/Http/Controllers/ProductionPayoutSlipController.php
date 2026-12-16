<?php

namespace App\Http\Controllers;

use App\Filament\Resources\ProductionPayouts\ProductionPayoutResource;
use App\Services\ProductionPayoutService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProductionPayoutSlipController extends Controller
{
    public function __invoke(Request $request, ProductionPayoutService $payoutService): View
    {
        abort_unless(ProductionPayoutResource::canViewAny(), 403);

        $anchor = $request->filled('week_start')
            ? CarbonImmutable::parse((string) $request->query('week_start'))
            : CarbonImmutable::today();

        $range = $payoutService->resolveWeekRange($anchor);

        $summary = $payoutService->buildWeeklySummary(
            weekStart: $range['start'],
            weekEnd: $range['end'],
            sourceType: $request->filled('source_type') ? (string) $request->query('source_type') : null,
            stationId: $request->filled('station_id') ? (int) $request->query('station_id') : null,
            status: $request->filled('status') ? (string) $request->query('status') : null,
            search: $request->filled('search') ? (string) $request->query('search') : null,
            employeeId: $request->filled('employee_id') ? (int) $request->query('employee_id') : null,
        );

        return view('payouts.print-slip', [
            'summary' => $summary,
            'payoutService' => $payoutService,
        ]);
    }
}
