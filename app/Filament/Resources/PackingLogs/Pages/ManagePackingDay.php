<?php

namespace App\Filament\Resources\PackingLogs\Pages;

use App\Filament\Resources\PackingLogs\PackingLogResource;
use App\Models\Employee;
use App\Models\PackingDay;
use App\Models\PackingLog;
use App\Models\ProductionWarning;
use App\Models\ProductStock;
use App\Models\ProductTransaction;
use App\Models\WorkingStation;
use App\Services\ProductionDeviationService;
use App\Services\ProductionPayoutService;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

class ManagePackingDay extends Page
{
    use InteractsWithRecord;

    protected static string $resource = PackingLogResource::class;

    protected string $view = 'filament.resources.packing-logs.pages.manage-packing-day';

    public string $activeTab = 'detail';

    public ?int $selectedStationId = null;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->record->load(['inputProduct', 'outputProduct', 'closedBy']);
    }

    public function getTitle(): string|Htmlable
    {
        /** @var PackingDay $day */
        $day = $this->record;

        return 'Log Kemas — '.$day->packing_date->translatedFormat('l, d M Y');
    }

    public function getSubheading(): ?string
    {
        return null;
    }

    protected function getHeaderActions(): array
    {
        /** @var PackingDay $day */
        $day = $this->record;

        return [
            Action::make('back')
                ->label('Kembali ke Daftar')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(PackingLogResource::getUrl('index')),
            Action::make('close_day')
                ->label('Tutup Hari / Setujui')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn (): bool => ! $day->isClosed())
                ->requiresConfirmation()
                ->modalHeading('Tutup Hari & Buat Transaksi Produk Jadi?')
                ->modalDescription(function () use ($day): string {
                    $totals = $this->getDailyTotals();
                    $packed = number_format($totals['packed'], 0, ',', '.');
                    $rejected = number_format($totals['rejected'], 0, ',', '.');
                    $unit = $day->outputProduct?->unit ?? 'bungkus';

                    $pendingCount = $day->logs()
                        ->whereHas('inputProductTransaction', fn ($query) => $query->where('status', 'pending'))
                        ->count();

                    $unreportedCount = $day->logs()
                        ->whereHas('inputProductTransaction', fn ($query) => $query->where('status', 'approved'))
                        ->where('packed_qty', 0)
                        ->where('rejected_qty', 0)
                        ->count();

                    $warnings = [];

                    if ($pendingCount > 0) {
                        $warnings[] = "⚠️ Masih ada {$pendingCount} ambilan yang berstatus Menunggu Konfirmasi.";
                    }

                    if ($unreportedCount > 0) {
                        $warnings[] = "⚠️ Masih ada {$unreportedCount} ambilan disetujui yang belum diinput setorannya (hasil & sortir 0).";
                    }

                    $openWarningsCount = $this->getOpenWarnings()->count();

                    if ($openWarningsCount > 0) {
                        $warnings[] = "⚠️ Terdapat {$openWarningsCount} peringatan selisih batangan yang masih terbuka pada hari ini.";
                    }

                    $prefix = $warnings !== [] ? implode("\n", $warnings)."\n\n" : '';

                    return $prefix."Menutup hari ini akan mengunci seluruh input ambilan & setoran kemas, serta membuat:\n"
                        ."1. Transaksi Produk Jadi Bagus Masuk (Pending): {$packed} {$unit} {$day->outputProduct?->name}\n"
                        ."2. Transaksi Produk Rusak/Reject Masuk (Pending): {$rejected} {$day->inputProduct?->unit} {$day->inputProduct?->name}.\n"
                        .'(Transaksi keluar batangan setengah jadi sudah otomatis dibuat setiap kali ambilan disimpan.)';
                })
                ->modalSubmitActionLabel('Ya, Tutup & Setujui')
                ->action(function () use ($day): void {
                    $pendingCount = $day->logs()
                        ->whereHas('inputProductTransaction', fn ($query) => $query->where('status', 'pending'))
                        ->count();

                    if ($pendingCount > 0) {
                        Notification::make()
                            ->title('Masih ada ambilan menunggu konfirmasi')
                            ->body("Terdapat {$pendingCount} ambilan yang belum disetujui atau ditolak. Harap selesaikan semua transaksi ambilan terlebih dahulu.")
                            ->danger()
                            ->send();

                        return;
                    }

                    $unreportedCount = $day->logs()
                        ->whereHas('inputProductTransaction', fn ($query) => $query->where('status', 'approved'))
                        ->where('packed_qty', 0)
                        ->where('rejected_qty', 0)
                        ->count();

                    if ($unreportedCount > 0) {
                        Notification::make()
                            ->title('Masih ada setoran yang belum diinput')
                            ->body("Terdapat {$unreportedCount} ambilan yang sudah disetujui tetapi hasil kemas & sortirnya masih 0. Harap input setoran terlebih dahulu.")
                            ->warning()
                            ->send();

                        return;
                    }

                    $totals = $this->getDailyTotals();

                    if ($totals['used'] <= 0 && $totals['packed'] <= 0) {
                        Notification::make()
                            ->title('Belum ada data pengemasan')
                            ->body('Silakan input minimal satu ambilan batangan yang disetujui sebelum menutup hari.')
                            ->warning()
                            ->send();

                        return;
                    }

                    $payoutResult = null;

                    DB::transaction(function () use ($day, $totals, &$payoutResult): void {
                        $dateLabel = $day->packing_date->format('d M Y');

                        if ($totals['packed'] > 0) {
                            ProductTransaction::create([
                                'product_id' => $day->output_product_id,
                                'stock_type' => 'good',
                                'transaction_type' => 'in',
                                'quantity' => $totals['packed'],
                                'transaction_date' => $day->packing_date->toDateString(),
                                'status' => 'pending',
                                'notes' => "Hasil kemas tanggal {$dateLabel} (Hasil: {$totals['packed']} {$day->outputProduct?->unit} [Pelekatan: {$totals['pelekatan']}, Non Pita: {$totals['non_pita']}], Batangan dipakai: {$totals['used']} btg, Sortir: {$totals['rejected']} btg).",
                                'created_by' => auth()->id(),
                            ]);
                        }

                        if ($totals['rejected'] > 0) {
                            ProductTransaction::create([
                                'product_id' => $day->input_product_id,
                                'stock_type' => 'rejected',
                                'transaction_type' => 'in',
                                'quantity' => $totals['rejected'],
                                'transaction_date' => $day->packing_date->toDateString(),
                                'status' => 'pending',
                                'notes' => "Hasil sortir / reject kemas tanggal {$dateLabel} ({$totals['rejected']} {$day->inputProduct?->unit}, Output: {$day->outputProduct?->name}).",
                                'created_by' => auth()->id(),
                            ]);
                        }

                        $day->update([
                            'status' => 'closed',
                            'closed_at' => now(),
                            'closed_by' => auth()->id(),
                        ]);

                        $payoutResult = app(ProductionPayoutService::class)->generateForPackingDay($day);
                    });

                    $day->refresh();

                    $payoutCount = ($payoutResult['created'] ?? 0) + ($payoutResult['updated'] ?? 0);
                    $body = 'Transaksi produk jadi masuk (pending) telah dibuat dan lembar harian telah dikunci.';

                    if ($payoutCount > 0) {
                        $body .= " Upah harian untuk {$payoutCount} karyawan otomatis dihitung.";
                    }

                    Notification::make()
                        ->title('Hari kemas berhasil ditutup')
                        ->body($body)
                        ->success()
                        ->send();

                    if (($payoutResult['missing_rate'] ?? false) === true) {
                        $productName = $payoutResult['product_name'] ?? $day->outputProduct?->name ?? 'produk ini';

                        Notification::make()
                            ->title('Tarif produksi belum diatur')
                            ->body("Upah untuk {$productName} belum dihitung karena tarif belum terdaftar. Silakan atur di menu Tarif Produksi lalu klik Sinkronkan Upah pada Kalkulator Upah.")
                            ->warning()
                            ->persistent()
                            ->send();
                    }
                }),
        ];
    }

    public function takeProductAction(): Action
    {
        return Action::make('takeProduct')
            ->label('Ambil Batangan')
            ->modalWidth(Width::Large)
            ->modalHeading(function (array $arguments): string {
                $employee = Employee::find($arguments['employee_id'] ?? null);

                return 'Ambil Batangan — '.($employee?->name ?? 'Karyawan');
            })
            ->modalDescription(function (): string {
                /** @var PackingDay $day */
                $day = $this->record;

                return "Produk Input: {$day->inputProduct?->name} • Setelah disimpan, jumlah batang terkunci & otomatis membuat Transaksi Produk Keluar (Pending).";
            })
            ->modalSubmitActionLabel('Simpan & Buat Transaksi')
            ->schema(function (array $arguments): array {
                /** @var PackingDay $day */
                $day = $this->record;
                $unit = $day->inputProduct?->unit ?? 'btg';
                $employeeId = (int) ($arguments['employee_id'] ?? 0);

                $goodStock = (int) (ProductStock::query()
                    ->where('product_id', $day->input_product_id)
                    ->where('stock_type', 'good')
                    ->value('quantity') ?? 0);

                $pendingOut = (int) ProductTransaction::query()
                    ->where('product_id', $day->input_product_id)
                    ->where('stock_type', 'good')
                    ->where('transaction_type', 'out')
                    ->where('status', 'pending')
                    ->sum('quantity');

                $availableAfterPending = max(0, $goodStock - $pendingOut);

                $stockEntry = TextEntry::make('available_stock')
                    ->label('Stok Tersedia ('.($day->inputProduct?->name ?? 'Batangan').')')
                    ->state(number_format($goodStock, 0, ',', '.')." {$unit}")
                    ->badge()
                    ->color($goodStock > 0 ? 'success' : 'danger');

                if ($pendingOut > 0) {
                    $stockEntry->helperText(
                        'Pending keluar: '.number_format($pendingOut, 0, ',', '.')." {$unit} • "
                        .'Estimasi sisa: '.number_format($availableAfterPending, 0, ',', '.')." {$unit}"
                    );
                }

                $employeeLogs = $day->logs()
                    ->with('inputProductTransaction')
                    ->where('employee_id', $employeeId)
                    ->orderBy('batch_number')
                    ->orderBy('id')
                    ->get();

                $rowsHtml = '';

                if ($employeeLogs->isEmpty()) {
                    $rowsHtml = '<tr><td colspan="3" class="px-3 py-3 text-center text-xs italic text-stone-400">Belum ada ambilan hari ini.</td></tr>';
                } else {
                    foreach ($employeeLogs as $log) {
                        $txStatus = $log->inputProductTransaction?->status ?? 'pending';
                        [$statusLabel, $statusColor, $statusIcon] = match ($txStatus) {
                            'approved' => ['Disetujui', 'success', 'heroicon-m-check'],
                            'rejected' => ['Ditolak', 'danger', 'heroicon-m-x-mark'],
                            default => ['Menunggu Konfirmasi', 'warning', 'heroicon-m-clock'],
                        };

                        $statusBadge = Blade::render(
                            '<x-filament::badge :color="$color" :icon="$icon">{{ $label }}</x-filament::badge>',
                            [
                                'color' => $statusColor,
                                'icon' => $statusIcon,
                                'label' => $statusLabel,
                            ]
                        );

                        $reviseButton = ($txStatus === 'rejected' && ! $day->isClosed())
                            ? Blade::render(
                                '<x-filament::button size="xs" color="warning" icon="heroicon-m-pencil-square" type="button" wire:click="replaceMountedAction(\'reviseBatch\', { log_id: {{ $logId }} })">Revisi</x-filament::button>',
                                ['logId' => $log->id]
                            )
                            : '';

                        $qtyFormatted = e(number_format((int) $log->product_used, 0, ',', '.')." {$unit}");
                        $batchLabel = e('#'.$log->batch_number);

                        $rowsHtml .= '<tr class="border-t border-stone-200/70 dark:border-white/10">'
                            ."<td class=\"px-3 py-2 font-medium text-stone-800 dark:text-stone-200\">{$batchLabel}</td>"
                            ."<td class=\"px-3 py-2 text-right tabular-nums text-stone-700 dark:text-stone-300\">{$qtyFormatted}</td>"
                            ."<td class=\"px-3 py-2\"><div class=\"flex items-center justify-end gap-2\">{$statusBadge}{$reviseButton}</div></td>"
                            .'</tr>';

                        if ($txStatus === 'rejected') {
                            $rejectionNote = trim((string) ($log->inputProductTransaction?->notes ?? ''));
                            $noteHtml = filled($rejectionNote)
                                ? '<p class="text-[11px] leading-snug text-red-600 dark:text-red-400"><strong>Catatan:</strong> '.nl2br(e($rejectionNote)).'</p>'
                                : '<p class="text-[11px] italic text-stone-400">Tidak ada catatan penolakan.</p>';

                            $rowsHtml .= '<tr class="bg-red-50/40 dark:bg-red-500/5">'
                                ."<td colspan=\"3\" class=\"px-3 pb-2.5 pt-1\">{$noteHtml}</td>"
                                .'</tr>';
                        }
                    }
                }

                $historyTableHtml = new HtmlString(
                    '<div class="overflow-hidden rounded-xl border border-stone-200/80 dark:border-white/10">'
                    .'<table class="w-full border-collapse text-left text-xs">'
                    .'<thead class="bg-stone-50 text-stone-500 dark:bg-white/5 dark:text-stone-400">'
                    .'<tr>'
                    .'<th class="px-3 py-2 font-semibold">Ambilan</th>'
                    .'<th class="px-3 py-2 text-right font-semibold">Jumlah</th>'
                    .'<th class="px-3 py-2 text-right font-semibold">Status</th>'
                    .'</tr>'
                    .'</thead>'
                    ."<tbody class=\"bg-white dark:bg-stone-900\">{$rowsHtml}</tbody>"
                    .'</table>'
                    .'</div>'
                );

                return [
                    $stockEntry,
                    TextInput::make('product_used')
                        ->label('Jumlah Batangan Diambil')
                        ->integer()
                        ->minValue(1)
                        ->maxValue($availableAfterPending)
                        ->default($availableAfterPending > 0 ? min(0, $availableAfterPending) : null)
                        ->required()
                        ->suffix($unit)
                        ->validationMessages([
                            'max' => 'Jumlah melebihi stok tersedia ('.number_format($availableAfterPending, 0, ',', '.')." {$unit}).",
                        ])
                        ->helperText($availableAfterPending > 0
                            ? 'Maksimal dapat diambil: '.number_format($availableAfterPending, 0, ',', '.')." {$unit}. Jumlah ini tidak dapat diubah setelah disimpan."
                            : 'Stok tidak tersedia untuk diambil saat ini.'),
                    TextEntry::make('existing_batches')
                        ->label('Daftar Ambilan Hari Ini')
                        ->state($historyTableHtml),
                ];
            })
            ->action(function (array $data, array $arguments): void {
                /** @var PackingDay $day */
                $day = $this->record;

                if ($day->isClosed()) {
                    Notification::make()
                        ->title('Hari kemas sudah ditutup')
                        ->danger()
                        ->send();

                    return;
                }

                $employee = Employee::findOrFail((int) ($arguments['employee_id'] ?? 0));
                $station = WorkingStation::findOrFail((int) ($arguments['station_id'] ?? 0));
                $used = (int) ($data['product_used'] ?? 0);

                if ($used <= 0) {
                    return;
                }

                $batchNumber = 1;
                $insufficientStock = false;
                $availableAfterPending = 0;

                DB::transaction(function () use ($day, $employee, $station, $used, &$batchNumber, &$insufficientStock, &$availableAfterPending): void {
                    $goodStock = (int) (ProductStock::query()
                        ->where('product_id', $day->input_product_id)
                        ->where('stock_type', 'good')
                        ->lockForUpdate()
                        ->value('quantity') ?? 0);

                    $pendingOut = (int) ProductTransaction::query()
                        ->where('product_id', $day->input_product_id)
                        ->where('transaction_type', 'out')
                        ->where('status', 'pending')
                        ->sum('quantity');

                    $availableAfterPending = max(0, $goodStock - $pendingOut);

                    if ($used > $availableAfterPending) {
                        $insufficientStock = true;

                        return;
                    }

                    $batchNumber = ((int) $day->logs()
                        ->where('employee_id', $employee->id)
                        ->max('batch_number')) + 1;

                    $dateLabel = $day->packing_date->format('d M Y');

                    $transaction = ProductTransaction::create([
                        'product_id' => $day->input_product_id,
                        'stock_type' => 'good',
                        'transaction_type' => 'out',
                        'quantity' => $used,
                        'transaction_date' => $day->packing_date->toDateString(),
                        'status' => 'pending',
                        'notes' => "Ambilan kemas #{$batchNumber} — {$employee->name} ({$station->name}), Log Kemas {$dateLabel} ({$day->outputProduct?->name}).",
                        'created_by' => auth()->id(),
                    ]);

                    $day->logs()->create([
                        'employee_id' => $employee->id,
                        'station_id' => $station->id,
                        'batch_number' => $batchNumber,
                        'input_product_id' => $day->input_product_id,
                        'output_product_id' => $day->output_product_id,
                        'input_product_transaction_id' => $transaction->id,
                        'product_used' => $used,
                        'packed_qty' => 0,
                        'rejected_qty' => 0,
                        'packing_date' => $day->packing_date->toDateString(),
                    ]);
                });

                if ($insufficientStock) {
                    $unit = $day->inputProduct?->unit ?? 'btg';

                    Notification::make()
                        ->title('Stok tidak mencukupi')
                        ->body('Sisa stok yang bisa diambil hanya '.number_format($availableAfterPending, 0, ',', '.')." {$unit}.")
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title("Ambilan #{$batchNumber} berhasil dicatat")
                    ->body(number_format($used, 0, ',', '.').' batang terkunci & transaksi produk keluar (pending) telah dibuat.')
                    ->success()
                    ->send();
            });
    }

    public function reviseBatchAction(): Action
    {
        return Action::make('reviseBatch')
            ->label('Revisi Ambilan')
            ->modalWidth(Width::Medium)
            ->modalHeading(function (array $arguments): string {
                $log = PackingLog::with('employee')->find($arguments['log_id'] ?? null);

                if (! $log) {
                    return 'Revisi Ambilan Batangan';
                }

                return "Revisi Ambilan #{$log->batch_number} — ".($log->employee?->name ?? 'Karyawan');
            })
            ->modalDescription(function (): string {
                /** @var PackingDay $day */
                $day = $this->record;

                return "Produk Input: {$day->inputProduct?->name} • Setelah disimpan, status transaksi kembali menjadi Menunggu Konfirmasi (Pending).";
            })
            ->modalSubmitActionLabel('Simpan Revisi & Ajukan Ulang')
            ->fillForm(function (array $arguments): array {
                $log = PackingLog::find($arguments['log_id'] ?? null);

                return [
                    'product_used' => $log ? (int) $log->product_used : null,
                ];
            })
            ->schema(function (array $arguments): array {
                /** @var PackingDay $day */
                $day = $this->record;
                $unit = $day->inputProduct?->unit ?? 'btg';
                $log = PackingLog::with('inputProductTransaction')->find($arguments['log_id'] ?? null);

                $goodStock = (int) (ProductStock::query()
                    ->where('product_id', $day->input_product_id)
                    ->where('stock_type', 'good')
                    ->value('quantity') ?? 0);

                $pendingOut = (int) ProductTransaction::query()
                    ->where('product_id', $day->input_product_id)
                    ->where('stock_type', 'good')
                    ->where('transaction_type', 'out')
                    ->where('status', 'pending')
                    ->sum('quantity');

                $availableAfterPending = max(0, $goodStock - $pendingOut);

                $stockEntry = TextEntry::make('available_stock')
                    ->label('Stok Tersedia ('.($day->inputProduct?->name ?? 'Batangan').')')
                    ->state(number_format($goodStock, 0, ',', '.')." {$unit}")
                    ->badge()
                    ->color($goodStock > 0 ? 'success' : 'danger');

                if ($pendingOut > 0) {
                    $stockEntry->helperText(
                        'Pending keluar: '.number_format($pendingOut, 0, ',', '.')." {$unit} • "
                        .'Estimasi sisa: '.number_format($availableAfterPending, 0, ',', '.')." {$unit}"
                    );
                }

                $components = [];
                $rejectionNote = trim((string) ($log?->inputProductTransaction?->notes ?? ''));

                if (filled($rejectionNote)) {
                    $components[] = TextEntry::make('rejection_note')
                        ->label('Catatan / Alasan Penolakan')
                        ->state($rejectionNote)
                        ->color('danger');
                }

                $components[] = $stockEntry;
                $components[] = TextInput::make('product_used')
                    ->label('Jumlah Batangan (Revisi)')
                    ->integer()
                    ->minValue(1)
                    ->maxValue($availableAfterPending)
                    ->required()
                    ->suffix($unit)
                    ->validationMessages([
                        'max' => 'Jumlah melebihi stok tersedia ('.number_format($availableAfterPending, 0, ',', '.')." {$unit}).",
                    ])
                    ->helperText($availableAfterPending > 0
                        ? 'Maksimal dapat diambil: '.number_format($availableAfterPending, 0, ',', '.')." {$unit}."
                        : 'Stok tidak tersedia untuk diambil saat ini.');

                return $components;
            })
            ->action(function (array $data, array $arguments): void {
                /** @var PackingDay $day */
                $day = $this->record;

                if ($day->isClosed()) {
                    Notification::make()
                        ->title('Hari kemas sudah ditutup')
                        ->danger()
                        ->send();

                    return;
                }

                $logId = (int) ($arguments['log_id'] ?? 0);
                $used = (int) ($data['product_used'] ?? 0);

                if ($logId <= 0 || $used <= 0) {
                    return;
                }

                $insufficientStock = false;
                $notRejected = false;
                $availableAfterPending = 0;
                $batchNumber = 1;

                DB::transaction(function () use ($day, $logId, $used, &$insufficientStock, &$notRejected, &$availableAfterPending, &$batchNumber): void {
                    $log = $day->logs()
                        ->with(['employee', 'station', 'inputProductTransaction'])
                        ->whereKey($logId)
                        ->lockForUpdate()
                        ->first();

                    if (! $log || ! $log->inputProductTransaction || $log->inputProductTransaction->status !== 'rejected') {
                        $notRejected = true;

                        return;
                    }

                    $goodStock = (int) (ProductStock::query()
                        ->where('product_id', $day->input_product_id)
                        ->where('stock_type', 'good')
                        ->lockForUpdate()
                        ->value('quantity') ?? 0);

                    $pendingOut = (int) ProductTransaction::query()
                        ->where('product_id', $day->input_product_id)
                        ->where('transaction_type', 'out')
                        ->where('status', 'pending')
                        ->sum('quantity');

                    $availableAfterPending = max(0, $goodStock - $pendingOut);

                    if ($used > $availableAfterPending) {
                        $insufficientStock = true;

                        return;
                    }

                    $batchNumber = (int) $log->batch_number;
                    $dateLabel = $day->packing_date->format('d M Y');

                    $log->update([
                        'product_used' => $used,
                    ]);

                    $log->inputProductTransaction->update([
                        'quantity' => $used,
                        'status' => 'pending',
                        'notes' => "Revisi ambilan kemas #{$batchNumber} — {$log->employee?->name} ({$log->station?->name}), Log Kemas {$dateLabel} ({$day->outputProduct?->name}).",
                    ]);
                });

                if ($notRejected) {
                    Notification::make()
                        ->title('Ambilan tidak dapat direvisi')
                        ->body('Hanya ambilan berstatus Ditolak yang dapat direvisi.')
                        ->warning()
                        ->send();

                    return;
                }

                if ($insufficientStock) {
                    $unit = $day->inputProduct?->unit ?? 'btg';

                    Notification::make()
                        ->title('Stok tidak mencukupi')
                        ->body('Sisa stok yang bisa diambil hanya '.number_format($availableAfterPending, 0, ',', '.')." {$unit}.")
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title("Revisi ambilan #{$batchNumber} berhasil diajukan")
                    ->body(number_format($used, 0, ',', '.').' batang telah diperbarui & status kembali Menunggu Konfirmasi.')
                    ->success()
                    ->send();
            });
    }

    public function inputDepositAction(): Action
    {
        return Action::make('inputDeposit')
            ->label('Input Setoran')
            ->modalWidth(Width::TwoExtraLarge)
            ->modalHeading(function (array $arguments): string {
                $employee = Employee::find($arguments['employee_id'] ?? null);

                return 'Input Setoran Kemas — '.($employee?->name ?? 'Karyawan');
            })
            ->modalDescription(function (): string {
                /** @var PackingDay $day */
                $day = $this->record;

                return $day->packing_date->translatedFormat('l, d M Y')." • {$day->outputProduct?->name} ({$day->sticks_per_pack} btg/bks) • Jumlah batangan terkunci.";
            })
            ->modalSubmitActionLabel('Simpan Setoran')
            ->fillForm(function (array $arguments): array {
                /** @var PackingDay $day */
                $day = $this->record;
                $employeeId = (int) ($arguments['employee_id'] ?? 0);

                $existing = $day->logs()
                    ->with('inputProductTransaction')
                    ->where('employee_id', $employeeId)
                    ->whereHas('inputProductTransaction', fn ($query) => $query->where('status', 'approved'))
                    ->orderBy('batch_number')
                    ->orderBy('id')
                    ->get()
                    ->map(fn (PackingLog $log): array => [
                        'id' => $log->id,
                        'batch_number' => $log->batch_number,
                        'transaction_status' => $log->inputProductTransaction?->status ?? 'pending',
                        'locked_product_used' => (int) $log->product_used,
                        'product_used' => (int) $log->product_used,
                        'pelekatan_qty' => (int) $log->pelekatan_qty,
                        'non_pita_qty' => (int) $log->non_pita_qty,
                        'packed_qty' => (int) $log->packed_qty,
                        'rejected_qty' => (int) $log->rejected_qty,
                    ])
                    ->all();

                return [
                    'batches' => $existing,
                ];
            })
            ->schema([
                Repeater::make('batches')
                    ->label('Daftar Ambilan & Setoran Kemas Hari Ini')
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->itemLabel(function (array $state): string {
                        $statusText = match ($state['transaction_status'] ?? 'pending') {
                            'approved' => 'Disetujui',
                            'rejected' => 'Ditolak',
                            default => 'Pending',
                        };

                        $used = (int) ($state['locked_product_used'] ?? $state['product_used'] ?? 0);

                        return 'Ambilan #'.((int) ($state['batch_number'] ?? 1)).' — '.number_format($used, 0, ',', '.')." btg ({$statusText})";
                    })
                    ->schema([
                        Hidden::make('id'),
                        Hidden::make('batch_number'),
                        Hidden::make('transaction_status'),
                        Hidden::make('locked_product_used'),
                        TextInput::make('product_used')
                            ->label('Batangan Diambil')
                            ->disabled()
                            ->dehydrated(false)
                            ->suffix('btg'),
                        TextInput::make('packed_qty')
                            ->label('Total Kemas')
                            ->integer()
                            ->disabled()
                            ->dehydrated(false)
                            ->suffix('bks')
                            ->helperText(function (Get $get): ?string {
                                if ($get('transaction_status') === 'rejected') {
                                    return 'Ambilan ditolak — tidak bisa input setoran.';
                                }

                                if ($get('transaction_status') !== 'approved') {
                                    return 'Menunggu persetujuan transaksi ambilan.';
                                }

                                $used = (int) ($get('locked_product_used') ?? $get('product_used') ?? 0);
                                $sticksPerPack = max(1, (int) $this->record->sticks_per_pack);
                                $maxPacks = (int) floor($used / $sticksPerPack);
                                $unit = $this->record->outputProduct?->unit ?? 'bks';

                                return 'Maksimal: '.number_format($maxPacks, 0, ',', '.')." {$unit}";
                            }),
                        TextInput::make('pelekatan_qty')
                            ->label('Pelekatan')
                            ->integer()
                            ->minValue(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set): void {
                                $set('packed_qty', (int) ($get('pelekatan_qty') ?? 0) + (int) ($get('non_pita_qty') ?? 0));
                            })
                            ->default(0)
                            ->disabled(fn (Get $get): bool => $get('transaction_status') !== 'approved')
                            ->dehydrated(fn (Get $get): bool => $get('transaction_status') === 'approved')
                            ->required(fn (Get $get): bool => $get('transaction_status') === 'approved')
                            ->suffix('bks')
                            ->rule(function (Get $get): \Closure {
                                return function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                                    $used = (int) ($get('locked_product_used') ?? $get('product_used') ?? 0);
                                    $sticksPerPack = max(1, (int) $this->record->sticks_per_pack);
                                    $packed = (int) $value + (int) ($get('non_pita_qty') ?? 0);
                                    $rejected = (int) ($get('rejected_qty') ?? 0);
                                    $realSticks = ($packed * $sticksPerPack) + $rejected;

                                    if ($realSticks > $used) {
                                        $fail('Total realisasi ('.number_format($realSticks, 0, ',', '.').' btg) melebihi batangan diambil ('.number_format($used, 0, ',', '.').' btg).');
                                    }
                                };
                            }),
                        TextInput::make('non_pita_qty')
                            ->label('TOD / Non Pita')
                            ->integer()
                            ->minValue(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set): void {
                                $set('packed_qty', (int) ($get('pelekatan_qty') ?? 0) + (int) ($get('non_pita_qty') ?? 0));
                            })
                            ->default(0)
                            ->disabled(fn (Get $get): bool => $get('transaction_status') !== 'approved')
                            ->dehydrated(fn (Get $get): bool => $get('transaction_status') === 'approved')
                            ->required(fn (Get $get): bool => $get('transaction_status') === 'approved')
                            ->suffix('bks'),
                        TextInput::make('rejected_qty')
                            ->label('Sortir / Reject')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(function (Get $get): int {
                                $used = (int) ($get('locked_product_used') ?? $get('product_used') ?? 0);
                                $packed = (int) ($get('pelekatan_qty') ?? 0) + (int) ($get('non_pita_qty') ?? 0);
                                $sticksPerPack = max(1, (int) $this->record->sticks_per_pack);

                                return max(0, $used - ($packed * $sticksPerPack));
                            })
                            ->default(0)
                            ->disabled(fn (Get $get): bool => $get('transaction_status') !== 'approved')
                            ->dehydrated(fn (Get $get): bool => $get('transaction_status') === 'approved')
                            ->required(fn (Get $get): bool => $get('transaction_status') === 'approved')
                            ->validationMessages([
                                'max' => 'Total hasil kemas + sortir melebihi jumlah batangan yang diambil.',
                            ])
                            ->suffix('btg')
                            ->columnSpan(['default' => 1, 'sm' => 2]),
                    ]),
            ])
            ->action(function (array $data, array $arguments): void {
                /** @var PackingDay $day */
                $day = $this->record;

                if ($day->isClosed()) {
                    Notification::make()
                        ->title('Hari kemas sudah ditutup')
                        ->danger()
                        ->send();

                    return;
                }

                $employeeId = (int) ($arguments['employee_id'] ?? 0);
                $batches = $data['batches'] ?? [];
                $sticksPerPack = max(1, (int) $day->sticks_per_pack);
                $updatedCount = 0;
                $exceededBatch = null;
                $triggeredWarnings = [];
                $deviationService = app(ProductionDeviationService::class);

                DB::transaction(function () use ($day, $employeeId, $batches, $sticksPerPack, $deviationService, &$updatedCount, &$exceededBatch, &$triggeredWarnings): void {
                    foreach ($batches as $batch) {
                        $logId = (int) ($batch['id'] ?? 0);

                        if ($logId <= 0 || ($batch['transaction_status'] ?? null) !== 'approved') {
                            continue;
                        }

                        $log = $day->logs()
                            ->with('employee')
                            ->whereKey($logId)
                            ->where('employee_id', $employeeId)
                            ->whereHas('inputProductTransaction', fn ($query) => $query->where('status', 'approved'))
                            ->first();

                        if (! $log) {
                            continue;
                        }

                        $pelekatanQty = (int) ($batch['pelekatan_qty'] ?? 0);
                        $nonPitaQty = (int) ($batch['non_pita_qty'] ?? 0);
                        $packedQty = $pelekatanQty + $nonPitaQty;
                        $rejectedQty = (int) ($batch['rejected_qty'] ?? 0);
                        $realSticks = ($packedQty * $sticksPerPack) + $rejectedQty;

                        if ($realSticks > (int) $log->product_used) {
                            $exceededBatch = [
                                'batch_number' => $log->batch_number,
                                'real' => $realSticks,
                                'used' => (int) $log->product_used,
                            ];

                            return;
                        }

                        $log->update([
                            'pelekatan_qty' => $pelekatanQty,
                            'non_pita_qty' => $nonPitaQty,
                            'packed_qty' => $packedQty,
                            'rejected_qty' => $rejectedQty,
                        ]);

                        $updatedCount++;

                        $warning = $deviationService->syncPackingLogWarning($day, $log->refresh());

                        if ($warning !== null) {
                            $triggeredWarnings[] = $warning;
                        }
                    }
                });

                if ($exceededBatch !== null) {
                    Notification::make()
                        ->title("Setoran Ambilan #{$exceededBatch['batch_number']} melebihi batangan diambil")
                        ->body('Total realisasi ('.number_format($exceededBatch['real'], 0, ',', '.').' btg) melebihi batangan diambil ('.number_format($exceededBatch['used'], 0, ',', '.').' btg).')
                        ->danger()
                        ->send();

                    return;
                }

                if ($updatedCount === 0) {
                    Notification::make()
                        ->title('Belum ada ambilan yang disetujui')
                        ->body('Setoran hanya dapat diinput untuk ambilan yang transaksinya sudah disetujui.')
                        ->warning()
                        ->send();

                    return;
                }

                if ($triggeredWarnings !== []) {
                    $summaryBody = collect($triggeredWarnings)
                        ->map(fn (ProductionWarning $warning): string => '• '.$warning->message)
                        ->implode("\n");

                    Notification::make()
                        ->title('Setoran tersimpan dengan peringatan selisih batangan')
                        ->body($summaryBody)
                        ->danger()
                        ->send();

                    $deviationService->notifyDeviations(
                        'Deviasi Log Kemas — '.$day->packing_date->format('d M Y'),
                        $triggeredWarnings,
                        PackingLogResource::getUrl('sheet', ['record' => $day])
                    );

                    return;
                }

                Notification::make()
                    ->title('Setoran kemas berhasil disimpan')
                    ->success()
                    ->send();
            });
    }

    /**
     * @return Collection<int, ProductionWarning>
     */
    public function getOpenWarnings(): Collection
    {
        /** @var PackingDay $day */
        $day = $this->record;

        return ProductionWarning::query()
            ->with(['employee', 'packingLog'])
            ->where('source_type', 'kemas')
            ->where('packing_day_id', $day->id)
            ->open()
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getStationsData(): Collection
    {
        /** @var PackingDay $day */
        $day = $this->record;
        $sticksPerPack = max(1, (int) $day->sticks_per_pack);

        $stations = $day->workingStations()
            ->with(['employees' => fn ($query) => $query->orderBy('name')])
            ->orderBy('name')
            ->get();

        if ($stations->isEmpty()) {
            $stations = WorkingStation::query()
                ->where('station_type', 'kemas')
                ->with(['employees' => fn ($query) => $query->orderBy('name')])
                ->orderBy('name')
                ->get();
        }

        $logsByEmployee = $day->logs()
            ->with('inputProductTransaction')
            ->whereHas('inputProductTransaction', fn ($query) => $query->where('status', 'approved'))
            ->orderBy('batch_number')
            ->orderBy('id')
            ->get()
            ->groupBy('employee_id');

        return $stations->map(function (WorkingStation $station) use ($logsByEmployee, $sticksPerPack): array {
            $stationUsed = 0;
            $stationPelekatan = 0;
            $stationNonPita = 0;
            $stationPacked = 0;
            $stationRejected = 0;
            $stationBatches = 0;

            $employees = $station->employees->map(function (Employee $employee) use ($logsByEmployee, $sticksPerPack, &$stationUsed, &$stationPelekatan, &$stationNonPita, &$stationPacked, &$stationRejected, &$stationBatches): array {
                /** @var Collection<int, PackingLog> $empLogs */
                $empLogs = $logsByEmployee->get($employee->id, collect());

                $empUsed = (int) $empLogs->sum('product_used');
                $empPelekatan = (int) $empLogs->sum('pelekatan_qty');
                $empNonPita = (int) $empLogs->sum('non_pita_qty');
                $empPacked = (int) $empLogs->sum('packed_qty');
                $empRejected = (int) $empLogs->sum('rejected_qty');
                $empRealSticks = ($empPacked * $sticksPerPack) + $empRejected;
                $empDiff = $empRealSticks - $empUsed;

                $stationUsed += $empUsed;
                $stationPelekatan += $empPelekatan;
                $stationNonPita += $empNonPita;
                $stationPacked += $empPacked;
                $stationRejected += $empRejected;
                $stationBatches += $empLogs->count();

                return [
                    'id' => $employee->id,
                    'name' => $employee->name,
                    'batches' => $empLogs->values()->all(),
                    'has_approved_batches' => $empLogs->contains(fn (PackingLog $log): bool => $log->inputProductTransaction?->status === 'approved'),
                    'used' => $empUsed,
                    'pelekatan' => $empPelekatan,
                    'non_pita' => $empNonPita,
                    'packed' => $empPacked,
                    'rejected' => $empRejected,
                    'target_packs' => (int) floor($empUsed / $sticksPerPack),
                    'real_sticks' => $empRealSticks,
                    'diff' => $empDiff,
                ];
            });

            $stationRealSticks = ($stationPacked * $sticksPerPack) + $stationRejected;

            return [
                'id' => $station->id,
                'name' => $station->name,
                'job' => $station->job,
                'employees' => $employees,
                'batches_count' => $stationBatches,
                'used' => $stationUsed,
                'pelekatan' => $stationPelekatan,
                'non_pita' => $stationNonPita,
                'packed' => $stationPacked,
                'rejected' => $stationRejected,
                'target_packs' => (int) floor($stationUsed / $sticksPerPack),
                'real_sticks' => $stationRealSticks,
                'diff' => $stationRealSticks - $stationUsed,
            ];
        });
    }

    /**
     * @return array{used: int, pelekatan: int, non_pita: int, packed: int, rejected: int, target_packs: int, real_sticks: int, diff: int, batches: int, reject_ratio: float}
     */
    public function getDailyTotals(): array
    {
        /** @var PackingDay $day */
        $day = $this->record;
        $sticksPerPack = max(1, (int) $day->sticks_per_pack);
        $stations = $this->getStationsData();

        $used = (int) $stations->sum('used');
        $pelekatan = (int) $stations->sum('pelekatan');
        $nonPita = (int) $stations->sum('non_pita');
        $packed = (int) $stations->sum('packed');
        $rejected = (int) $stations->sum('rejected');
        $batches = (int) $stations->sum('batches_count');
        $realSticks = ($packed * $sticksPerPack) + $rejected;

        return [
            'used' => $used,
            'pelekatan' => $pelekatan,
            'non_pita' => $nonPita,
            'packed' => $packed,
            'rejected' => $rejected,
            'target_packs' => (int) floor($used / $sticksPerPack),
            'real_sticks' => $realSticks,
            'diff' => $realSticks - $used,
            'batches' => $batches,
            'reject_ratio' => $realSticks > 0 ? round(($rejected / $realSticks) * 100, 1) : 0.0,
        ];
    }
}
