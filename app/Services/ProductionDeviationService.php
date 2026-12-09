<?php

namespace App\Services;

use App\Models\PackingDay;
use App\Models\PackingLog;
use App\Models\ProductionDay;
use App\Models\ProductionLog;
use App\Models\ProductionWarning;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class ProductionDeviationService
{
    public function syncProductionLogWarning(ProductionDay $day, ProductionLog $log): ?ProductionWarning
    {
        $day->loadMissing('outputProduct.productionStandard');
        $log->loadMissing('employee');

        $produced = (int) $log->produced_qty;
        $rejected = (int) $log->rejected_qty;
        $realOutput = $produced + $rejected;
        $kgUsed = (float) $log->tobacco_used;

        if ($realOutput <= 0 || $kgUsed <= 0) {
            $this->resolveOpenWarningsForProductionLog($log->id);

            return null;
        }

        $eval = $day->evaluateStandard($kgUsed, $realOutput);

        if (! in_array($eval['status'], ['below', 'above'], true)) {
            $this->resolveOpenWarningsForProductionLog($log->id);

            return null;
        }

        $deviationType = $eval['status'] === 'below' ? 'below_min' : 'above_max';
        $unit = $day->outputProduct?->unit ?? 'btg';
        $employeeName = $log->employee?->name ?? 'Karyawan';
        $kgFormatted = $this->formatDecimal($kgUsed);
        $actualFormatted = number_format($realOutput, 0, ',', '.');
        $targetFormatted = $eval['std_min'] === $eval['std_max']
            ? number_format($eval['std_min'], 0, ',', '.')
            : number_format($eval['std_min'], 0, ',', '.').'–'.number_format($eval['std_max'], 0, ',', '.');
        $diffFormatted = ($eval['diff'] > 0 ? '+' : '').number_format($eval['diff'], 0, ',', '.');
        $directionLabel = $deviationType === 'below_min' ? 'di bawah standar' : 'di atas standar';

        $message = "{$employeeName} (Ambilan #{$log->batch_number}, {$kgFormatted} kg): realisasi {$actualFormatted} {$unit} {$directionLabel} ({$targetFormatted} {$unit}, selisih {$diffFormatted} {$unit}).";

        $existing = ProductionWarning::query()
            ->where('source_type', 'giling')
            ->where('production_log_id', $log->id)
            ->open()
            ->first();

        if (! $existing) {
            $latestResolved = ProductionWarning::query()
                ->where('source_type', 'giling')
                ->where('production_log_id', $log->id)
                ->resolved()
                ->latest('id')
                ->first();

            if (
                $latestResolved
                && $latestResolved->deviation_type === $deviationType
                && (int) $latestResolved->actual_output === $realOutput
                && round((float) $latestResolved->material_used, 2) === round($kgUsed, 2)
            ) {
                return null;
            }
        }

        $attributes = [
            'source_type' => 'giling',
            'production_day_id' => $day->id,
            'production_log_id' => $log->id,
            'employee_id' => $log->employee_id,
            'product_id' => $day->output_product_id,
            'deviation_type' => $deviationType,
            'material_used' => $kgUsed,
            'actual_output' => $realOutput,
            'expected_min' => $eval['std_min'],
            'expected_max' => $eval['std_max'],
            'diff' => $eval['diff'],
            'status' => 'open',
            'message' => $message,
            'resolved_at' => null,
            'resolved_by' => null,
        ];

        if ($existing) {
            $existing->update($attributes);

            return $existing->refresh();
        }

        return ProductionWarning::create($attributes);
    }

    public function syncPackingLogWarning(PackingDay $day, PackingLog $log): ?ProductionWarning
    {
        $day->loadMissing(['inputProduct', 'outputProduct']);
        $log->loadMissing('employee');

        $sticksPerPack = max(1, (int) $day->sticks_per_pack);
        $used = (int) $log->product_used;
        $packed = (int) $log->packed_qty;
        $rejected = (int) $log->rejected_qty;
        $realSticks = ($packed * $sticksPerPack) + $rejected;

        if (($packed <= 0 && $rejected <= 0) || $used <= 0 || $realSticks >= $used) {
            $this->resolveOpenWarningsForPackingLog($log->id);

            return null;
        }

        $diff = $realSticks - $used;
        $employeeName = $log->employee?->name ?? 'Karyawan';
        $usedFormatted = number_format($used, 0, ',', '.');
        $realFormatted = number_format($realSticks, 0, ',', '.');
        $diffFormatted = number_format($diff, 0, ',', '.');

        $message = "{$employeeName} (Ambilan #{$log->batch_number}, {$usedFormatted} btg): realisasi {$realFormatted} btg kurang dari batangan diambil (selisih {$diffFormatted} btg).";

        $existing = ProductionWarning::query()
            ->where('source_type', 'kemas')
            ->where('packing_log_id', $log->id)
            ->open()
            ->first();

        if (! $existing) {
            $latestResolved = ProductionWarning::query()
                ->where('source_type', 'kemas')
                ->where('packing_log_id', $log->id)
                ->resolved()
                ->latest('id')
                ->first();

            if (
                $latestResolved
                && $latestResolved->deviation_type === 'shortage'
                && (int) $latestResolved->actual_output === $realSticks
                && round((float) $latestResolved->material_used, 2) === round((float) $used, 2)
            ) {
                return null;
            }
        }

        $attributes = [
            'source_type' => 'kemas',
            'packing_day_id' => $day->id,
            'packing_log_id' => $log->id,
            'employee_id' => $log->employee_id,
            'product_id' => $day->output_product_id,
            'deviation_type' => 'shortage',
            'material_used' => $used,
            'actual_output' => $realSticks,
            'expected_min' => $used,
            'expected_max' => $used,
            'diff' => $diff,
            'status' => 'open',
            'message' => $message,
            'resolved_at' => null,
            'resolved_by' => null,
        ];

        if ($existing) {
            $existing->update($attributes);

            return $existing->refresh();
        }

        return ProductionWarning::create($attributes);
    }

    /**
     * @param  array<int, ProductionWarning>  $warnings
     */
    public function notifyDeviations(string $title, array $warnings, string $sheetUrl): void
    {
        if ($warnings === []) {
            return;
        }

        $recipients = User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['super_admin', 'prod_admin']))
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        $hasCritical = collect($warnings)->contains(
            fn (ProductionWarning $warning): bool => in_array($warning->deviation_type, ['below_min', 'shortage'], true)
        );

        $body = collect($warnings)
            ->map(fn (ProductionWarning $warning): string => '• '.$warning->message)
            ->implode("\n");

        $notification = Notification::make()
            ->title($title)
            ->body($body)
            ->actions([
                Action::make('open_sheet')
                    ->label('Buka Lembar')
                    ->url($sheetUrl)
                    ->markAsRead(),
            ]);

        if ($hasCritical) {
            $notification->danger();
        } else {
            $notification->warning();
        }

        $notification->sendToDatabase($recipients);
    }

    protected function resolveOpenWarningsForProductionLog(int $productionLogId): void
    {
        ProductionWarning::query()
            ->where('source_type', 'giling')
            ->where('production_log_id', $productionLogId)
            ->open()
            ->update([
                'status' => 'resolved',
                'resolved_at' => now(),
                'resolved_by' => auth()->id(),
            ]);
    }

    protected function resolveOpenWarningsForPackingLog(int $packingLogId): void
    {
        ProductionWarning::query()
            ->where('source_type', 'kemas')
            ->where('packing_log_id', $packingLogId)
            ->open()
            ->update([
                'status' => 'resolved',
                'resolved_at' => now(),
                'resolved_by' => auth()->id(),
            ]);
    }

    protected function formatDecimal(float $value): string
    {
        return number_format($value, floor($value) == $value ? 0 : 2, ',', '.');
    }
}
