<?php

namespace App\Filament\Resources\ProductionLogs\Pages;

use App\Filament\Resources\ProductionLogs\ProductionLogResource;
use App\Models\Employee;
use App\Models\MaterialStock;
use App\Models\MaterialTransaction;
use App\Models\ProductionDay;
use App\Models\ProductionLog;
use App\Models\ProductionWarning;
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
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

class ManageProductionDay extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ProductionLogResource::class;

    protected string $view = 'filament.resources.production-logs.pages.manage-production-day';

    public string $activeTab = 'detail';

    public ?int $selectedStationId = null;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->record->load(['outputProduct.productionStandard', 'tobaccoMaterial', 'closedBy']);
    }

    public function getTitle(): string|Htmlable
    {
        /** @var ProductionDay $day */
        $day = $this->record;

        return 'Log Giling — '.$day->production_date->translatedFormat('l, d M Y');
    }

    public function getSubheading(): ?string
    {
        return null;
    }

    protected function getHeaderActions(): array
    {
        /** @var ProductionDay $day */
        $day = $this->record;

        return [
            Action::make('back')
                ->label('Kembali ke Daftar')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(ProductionLogResource::getUrl('index')),
            Action::make('close_day')
                ->label('Tutup Hari / Setujui')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn (): bool => ! $day->isClosed())
                ->requiresConfirmation()
                ->modalHeading('Tutup Hari & Buat Transaksi Produk?')
                ->modalDescription(function () use ($day): string {
                    $totals = $this->getDailyTotals();
                    $btg = number_format($totals['btg'], 0, ',', '.');
                    $str = number_format($totals['str'], 0, ',', '.');
                    $unlinkedKg = (float) $day->logs()->whereNull('material_transaction_id')->sum('tobacco_used');

                    $pendingCount = $day->logs()
                        ->whereHas('materialTransaction', fn ($query) => $query->where('status', 'pending'))
                        ->count();

                    $unreportedCount = $day->logs()
                        ->whereHas('materialTransaction', fn ($query) => $query->where('status', 'approved'))
                        ->where('produced_qty', 0)
                        ->where('rejected_qty', 0)
                        ->count();

                    $lines = [];

                    if ($pendingCount > 0) {
                        $lines[] = "⚠️ Masih ada {$pendingCount} ambilan tembakau yang berstatus Menunggu Konfirmasi.";
                    }

                    if ($unreportedCount > 0) {
                        $lines[] = "⚠️ Masih ada {$unreportedCount} ambilan disetujui yang belum diinput setorannya (BTG & STR 0).";
                    }

                    $openWarningsCount = $this->getOpenWarnings()->count();

                    if ($openWarningsCount > 0) {
                        $lines[] = "⚠️ Terdapat {$openWarningsCount} peringatan deviasi standar yang masih terbuka pada hari ini.";
                    }

                    if ($lines !== []) {
                        $lines[] = '';
                    }

                    $lines[] = 'Menutup hari ini akan mengunci seluruh input ambilan & setoran, serta membuat:';
                    $lines[] = "1. Transaksi Produk Bagus Masuk (Pending): {$btg} {$day->outputProduct?->unit} {$day->outputProduct?->name}";
                    $lines[] = "2. Transaksi Produk Rusak/Reject Masuk (Pending): {$str} {$day->outputProduct?->unit} {$day->outputProduct?->name}";

                    if ($unlinkedKg > 0) {
                        $lines[] = "3. Transaksi Bahan Keluar (Pending) untuk ambilan yang belum tercatat: {$this->formatNumber($unlinkedKg)} kg {$day->tobaccoMaterial?->name}.";
                    } else {
                        $lines[] = '(Transaksi bahan keluar tembakau sudah otomatis dibuat setiap kali ambilan disimpan.)';
                    }

                    return implode("\n", $lines);
                })
                ->modalSubmitActionLabel('Ya, Tutup & Setujui')
                ->action(function () use ($day): void {
                    $pendingCount = $day->logs()
                        ->whereHas('materialTransaction', fn ($query) => $query->where('status', 'pending'))
                        ->count();

                    if ($pendingCount > 0) {
                        Notification::make()
                            ->title('Masih ada ambilan menunggu konfirmasi')
                            ->body("Terdapat {$pendingCount} ambilan tembakau yang belum disetujui atau ditolak. Harap selesaikan semua transaksi ambilan terlebih dahulu.")
                            ->danger()
                            ->send();

                        return;
                    }

                    $unreportedCount = $day->logs()
                        ->whereHas('materialTransaction', fn ($query) => $query->where('status', 'approved'))
                        ->where('produced_qty', 0)
                        ->where('rejected_qty', 0)
                        ->count();

                    if ($unreportedCount > 0) {
                        Notification::make()
                            ->title('Masih ada setoran yang belum diinput')
                            ->body("Terdapat {$unreportedCount} ambilan yang sudah disetujui tetapi hasil BTG & STR-nya masih 0. Harap input setoran terlebih dahulu.")
                            ->warning()
                            ->send();

                        return;
                    }

                    $totals = $this->getDailyTotals();

                    if ($totals['kg'] <= 0 && $totals['btg'] <= 0) {
                        Notification::make()
                            ->title('Belum ada data produksi')
                            ->body('Silakan input minimal satu ambilan tembakau yang disetujui sebelum menutup hari.')
                            ->warning()
                            ->send();

                        return;
                    }

                    $payoutResult = null;

                    DB::transaction(function () use ($day, $totals, &$payoutResult): void {
                        $dateLabel = $day->production_date->format('d M Y');
                        $unlinkedLogs = $day->logs()->whereNull('material_transaction_id')->get();
                        $unlinkedKg = (float) $unlinkedLogs->sum('tobacco_used');

                        if ($unlinkedKg > 0) {
                            $transaction = MaterialTransaction::create([
                                'material_id' => $day->tobacco_material_id,
                                'transaction_type' => 'out',
                                'quantity' => $unlinkedKg,
                                'status' => 'pending',
                                'notes' => "Pemakaian tembakau Log Giling tanggal {$dateLabel} ({$day->outputProduct?->name}).",
                                'created_by' => auth()->id(),
                            ]);

                            $day->logs()
                                ->whereNull('material_transaction_id')
                                ->update(['material_transaction_id' => $transaction->id]);
                        }

                        if ($totals['btg'] > 0) {
                            ProductTransaction::create([
                                'product_id' => $day->output_product_id,
                                'stock_type' => 'good',
                                'transaction_type' => 'in',
                                'quantity' => $totals['btg'],
                                'transaction_date' => $day->production_date->toDateString(),
                                'status' => 'pending',
                                'notes' => "Hasil giling tanggal {$dateLabel} (Bagus: {$totals['btg']}, Sortir: {$totals['str']}, Tembakau: {$totals['kg']} kg).",
                                'created_by' => auth()->id(),
                            ]);
                        }

                        if ($totals['str'] > 0) {
                            ProductTransaction::create([
                                'product_id' => $day->output_product_id,
                                'stock_type' => 'rejected',
                                'transaction_type' => 'in',
                                'quantity' => $totals['str'],
                                'transaction_date' => $day->production_date->toDateString(),
                                'status' => 'pending',
                                'notes' => "Hasil sortir / reject giling tanggal {$dateLabel} ({$totals['str']} {$day->outputProduct?->unit}).",
                                'created_by' => auth()->id(),
                            ]);
                        }

                        $day->update([
                            'status' => 'closed',
                            'closed_at' => now(),
                            'closed_by' => auth()->id(),
                        ]);

                        $payoutResult = app(ProductionPayoutService::class)->generateForProductionDay($day);
                    });

                    $day->refresh();

                    $payoutCount = ($payoutResult['created'] ?? 0) + ($payoutResult['updated'] ?? 0);
                    $body = 'Transaksi produk masuk (pending) telah dibuat dan lembar harian telah dikunci.';

                    if ($payoutCount > 0) {
                        $body .= " Upah harian untuk {$payoutCount} karyawan otomatis dihitung.";
                    }

                    Notification::make()
                        ->title('Hari produksi berhasil ditutup')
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

    public function takeTobaccoAction(): Action
    {
        return Action::make('takeTobacco')
            ->label('Ambil Tembakau')
            ->modalWidth(Width::Large)
            ->modalHeading(function (array $arguments): string {
                $employee = Employee::find($arguments['employee_id'] ?? null);

                return 'Ambil Tembakau — '.($employee?->name ?? 'Karyawan');
            })
            ->modalDescription(function (): string {
                /** @var ProductionDay $day */
                $day = $this->record;

                return "Bahan: {$day->tobaccoMaterial?->name} • Setelah disimpan, jumlah KG terkunci & otomatis membuat Transaksi Bahan Keluar (Pending).";
            })
            ->modalSubmitActionLabel('Simpan & Buat Transaksi')
            ->schema(function (array $arguments): array {
                /** @var ProductionDay $day */
                $day = $this->record;
                $unit = $day->tobaccoMaterial?->unit ?? 'kg';
                $employeeId = (int) ($arguments['employee_id'] ?? 0);

                $goodStock = (float) (MaterialStock::query()
                    ->where('material_id', $day->tobacco_material_id)
                    ->value('quantity') ?? 0);

                $pendingOut = (float) MaterialTransaction::query()
                    ->where('material_id', $day->tobacco_material_id)
                    ->where('transaction_type', 'out')
                    ->where('status', 'pending')
                    ->sum('quantity');

                $availableAfterPending = round(max(0.0, $goodStock - $pendingOut), 2);

                $stockEntry = TextEntry::make('available_stock')
                    ->label('Stok Tersedia ('.($day->tobaccoMaterial?->name ?? 'Tembakau').')')
                    ->state($this->formatNumber($goodStock)." {$unit}")
                    ->badge()
                    ->color($goodStock > 0 ? 'success' : 'danger');

                if ($pendingOut > 0) {
                    $stockEntry->helperText(
                        'Pending keluar: '.$this->formatNumber($pendingOut)." {$unit} • "
                        .'Estimasi sisa: '.$this->formatNumber($availableAfterPending)." {$unit}"
                    );
                }

                $employeeLogs = $day->logs()
                    ->with('materialTransaction')
                    ->where('employee_id', $employeeId)
                    ->orderBy('batch_number')
                    ->orderBy('id')
                    ->get();

                $rowsHtml = '';

                if ($employeeLogs->isEmpty()) {
                    $rowsHtml = '<tr><td colspan="3" class="px-3 py-3 text-center text-xs italic text-stone-400">Belum ada ambilan hari ini.</td></tr>';
                } else {
                    foreach ($employeeLogs as $log) {
                        $txStatus = $log->materialTransaction?->status ?? 'pending';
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

                        $qtyFormatted = e($this->formatNumber((float) $log->tobacco_used)." {$unit}");
                        $batchLabel = e('#'.$log->batch_number);

                        $rowsHtml .= '<tr class="border-t border-stone-200/70 dark:border-white/10">'
                            ."<td class=\"px-3 py-2 font-medium text-stone-800 dark:text-stone-200\">{$batchLabel}</td>"
                            ."<td class=\"px-3 py-2 text-right tabular-nums text-stone-700 dark:text-stone-300\">{$qtyFormatted}</td>"
                            ."<td class=\"px-3 py-2\"><div class=\"flex items-center justify-end gap-2\">{$statusBadge}{$reviseButton}</div></td>"
                            .'</tr>';

                        if ($txStatus === 'rejected') {
                            $rejectionNote = trim((string) ($log->materialTransaction?->notes ?? ''));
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
                    TextInput::make('tobacco_used')
                        ->label('Jumlah Tembakau Diambil (KG)')
                        ->numeric()
                        ->step('any')
                        ->minValue(0.1)
                        ->maxValue($availableAfterPending)
                        ->default($availableAfterPending >= 0.1 ? min(1, $availableAfterPending) : null)
                        ->required()
                        ->suffix($unit)
                        ->validationMessages([
                            'max' => 'Jumlah melebihi stok tersedia ('.$this->formatNumber($availableAfterPending)." {$unit}).",
                        ])
                        ->helperText($availableAfterPending > 0
                            ? 'Maksimal dapat diambil: '.$this->formatNumber($availableAfterPending)." {$unit}. Jumlah ini tidak dapat diubah setelah disimpan."
                            : 'Stok tidak tersedia untuk diambil saat ini.'),
                    TextEntry::make('existing_batches')
                        ->label('Daftar Ambilan Hari Ini')
                        ->state($historyTableHtml),
                ];
            })
            ->action(function (array $data, array $arguments): void {
                /** @var ProductionDay $day */
                $day = $this->record;

                if ($day->isClosed()) {
                    Notification::make()
                        ->title('Hari produksi sudah ditutup')
                        ->danger()
                        ->send();

                    return;
                }

                $employee = Employee::findOrFail((int) ($arguments['employee_id'] ?? 0));
                $station = WorkingStation::findOrFail((int) ($arguments['station_id'] ?? 0));
                $kg = round((float) ($data['tobacco_used'] ?? 0), 2);

                if ($kg <= 0) {
                    return;
                }

                $batchNumber = 1;
                $insufficientStock = false;
                $availableAfterPending = 0.0;

                DB::transaction(function () use ($day, $employee, $station, $kg, &$batchNumber, &$insufficientStock, &$availableAfterPending): void {
                    $goodStock = (float) (MaterialStock::query()
                        ->where('material_id', $day->tobacco_material_id)
                        ->lockForUpdate()
                        ->value('quantity') ?? 0);

                    $pendingOut = (float) MaterialTransaction::query()
                        ->where('material_id', $day->tobacco_material_id)
                        ->where('transaction_type', 'out')
                        ->where('status', 'pending')
                        ->sum('quantity');

                    $availableAfterPending = round(max(0.0, $goodStock - $pendingOut), 2);

                    if ($kg > $availableAfterPending) {
                        $insufficientStock = true;

                        return;
                    }

                    $batchNumber = ((int) $day->logs()
                        ->where('employee_id', $employee->id)
                        ->max('batch_number')) + 1;

                    $dateLabel = $day->production_date->format('d M Y');

                    $transaction = MaterialTransaction::create([
                        'material_id' => $day->tobacco_material_id,
                        'transaction_type' => 'out',
                        'quantity' => $kg,
                        'status' => 'pending',
                        'notes' => "Ambilan tembakau #{$batchNumber} — {$employee->name} ({$station->name}), Log Giling {$dateLabel} ({$day->outputProduct?->name}).",
                        'created_by' => auth()->id(),
                    ]);

                    $day->logs()->create([
                        'employee_id' => $employee->id,
                        'station_id' => $station->id,
                        'batch_number' => $batchNumber,
                        'output_product_id' => $day->output_product_id,
                        'material_transaction_id' => $transaction->id,
                        'tobacco_used' => $kg,
                        'produced_qty' => 0,
                        'rejected_qty' => 0,
                        'production_date' => $day->production_date->toDateString(),
                    ]);
                });

                if ($insufficientStock) {
                    $unit = $day->tobaccoMaterial?->unit ?? 'kg';

                    Notification::make()
                        ->title('Stok tidak mencukupi')
                        ->body('Sisa stok yang bisa diambil hanya '.$this->formatNumber($availableAfterPending)." {$unit}.")
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title("Ambilan #{$batchNumber} berhasil dicatat")
                    ->body("Tembakau {$this->formatNumber($kg)} kg terkunci & transaksi bahan keluar (pending) telah dibuat.")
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
                $log = ProductionLog::with('employee')->find($arguments['log_id'] ?? null);

                if (! $log) {
                    return 'Revisi Ambilan Tembakau';
                }

                return "Revisi Ambilan #{$log->batch_number} — ".($log->employee?->name ?? 'Karyawan');
            })
            ->modalDescription(function (): string {
                /** @var ProductionDay $day */
                $day = $this->record;

                return "Bahan: {$day->tobaccoMaterial?->name} • Setelah disimpan, status transaksi kembali menjadi Menunggu Konfirmasi (Pending).";
            })
            ->modalSubmitActionLabel('Simpan Revisi & Ajukan Ulang')
            ->fillForm(function (array $arguments): array {
                $log = ProductionLog::find($arguments['log_id'] ?? null);

                return [
                    'tobacco_used' => $log ? (float) $log->tobacco_used : null,
                ];
            })
            ->schema(function (array $arguments): array {
                /** @var ProductionDay $day */
                $day = $this->record;
                $unit = $day->tobaccoMaterial?->unit ?? 'kg';
                $log = ProductionLog::with('materialTransaction')->find($arguments['log_id'] ?? null);

                $goodStock = (float) (MaterialStock::query()
                    ->where('material_id', $day->tobacco_material_id)
                    ->value('quantity') ?? 0);

                $pendingOut = (float) MaterialTransaction::query()
                    ->where('material_id', $day->tobacco_material_id)
                    ->where('transaction_type', 'out')
                    ->where('status', 'pending')
                    ->sum('quantity');

                $availableAfterPending = round(max(0.0, $goodStock - $pendingOut), 2);

                $stockEntry = TextEntry::make('available_stock')
                    ->label('Stok Tersedia ('.($day->tobaccoMaterial?->name ?? 'Tembakau').')')
                    ->state($this->formatNumber($goodStock)." {$unit}")
                    ->badge()
                    ->color($goodStock > 0 ? 'success' : 'danger');

                if ($pendingOut > 0) {
                    $stockEntry->helperText(
                        'Pending keluar: '.$this->formatNumber($pendingOut)." {$unit} • "
                        .'Estimasi sisa: '.$this->formatNumber($availableAfterPending)." {$unit}"
                    );
                }

                $components = [];
                $rejectionNote = trim((string) ($log?->materialTransaction?->notes ?? ''));

                if (filled($rejectionNote)) {
                    $components[] = TextEntry::make('rejection_note')
                        ->label('Catatan / Alasan Penolakan')
                        ->state($rejectionNote)
                        ->color('danger');
                }

                $components[] = $stockEntry;
                $components[] = TextInput::make('tobacco_used')
                    ->label('Jumlah Tembakau (Revisi)')
                    ->numeric()
                    ->step('any')
                    ->minValue(0.1)
                    ->maxValue($availableAfterPending)
                    ->required()
                    ->suffix($unit)
                    ->validationMessages([
                        'max' => 'Jumlah melebihi stok tersedia ('.$this->formatNumber($availableAfterPending)." {$unit}).",
                    ])
                    ->helperText($availableAfterPending > 0
                        ? 'Maksimal dapat diambil: '.$this->formatNumber($availableAfterPending)." {$unit}."
                        : 'Stok tidak tersedia untuk diambil saat ini.');

                return $components;
            })
            ->action(function (array $data, array $arguments): void {
                /** @var ProductionDay $day */
                $day = $this->record;

                if ($day->isClosed()) {
                    Notification::make()
                        ->title('Hari produksi sudah ditutup')
                        ->danger()
                        ->send();

                    return;
                }

                $logId = (int) ($arguments['log_id'] ?? 0);
                $kg = round((float) ($data['tobacco_used'] ?? 0), 2);

                if ($logId <= 0 || $kg <= 0) {
                    return;
                }

                $insufficientStock = false;
                $notRejected = false;
                $availableAfterPending = 0.0;
                $batchNumber = 1;

                DB::transaction(function () use ($day, $logId, $kg, &$insufficientStock, &$notRejected, &$availableAfterPending, &$batchNumber): void {
                    $log = $day->logs()
                        ->with(['employee', 'station', 'materialTransaction'])
                        ->whereKey($logId)
                        ->lockForUpdate()
                        ->first();

                    if (! $log || ! $log->materialTransaction || $log->materialTransaction->status !== 'rejected') {
                        $notRejected = true;

                        return;
                    }

                    $goodStock = (float) (MaterialStock::query()
                        ->where('material_id', $day->tobacco_material_id)
                        ->lockForUpdate()
                        ->value('quantity') ?? 0);

                    $pendingOut = (float) MaterialTransaction::query()
                        ->where('material_id', $day->tobacco_material_id)
                        ->where('transaction_type', 'out')
                        ->where('status', 'pending')
                        ->sum('quantity');

                    $availableAfterPending = round(max(0.0, $goodStock - $pendingOut), 2);

                    if ($kg > $availableAfterPending) {
                        $insufficientStock = true;

                        return;
                    }

                    $batchNumber = (int) $log->batch_number;
                    $dateLabel = $day->production_date->format('d M Y');

                    $log->update([
                        'tobacco_used' => $kg,
                    ]);

                    $log->materialTransaction->update([
                        'quantity' => $kg,
                        'status' => 'pending',
                        'notes' => "Revisi ambilan tembakau #{$batchNumber} — {$log->employee?->name} ({$log->station?->name}), Log Giling {$dateLabel} ({$day->outputProduct?->name}).",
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
                    $unit = $day->tobaccoMaterial?->unit ?? 'kg';

                    Notification::make()
                        ->title('Stok tidak mencukupi')
                        ->body('Sisa stok yang bisa diambil hanya '.$this->formatNumber($availableAfterPending)." {$unit}.")
                        ->danger()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title("Revisi ambilan #{$batchNumber} berhasil diajukan")
                    ->body("Tembakau {$this->formatNumber($kg)} kg telah diperbarui & status kembali Menunggu Konfirmasi.")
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

                return 'Input Setoran Hasil — '.($employee?->name ?? 'Karyawan');
            })
            ->modalDescription(function (): string {
                /** @var ProductionDay $day */
                $day = $this->record;

                return $day->production_date->translatedFormat('l, d M Y').' • '.$day->outputProduct?->name.' • Jumlah KG terkunci, silakan isi hasil BTG & STR.';
            })
            ->modalSubmitActionLabel('Simpan Setoran')
            ->fillForm(function (array $arguments): array {
                /** @var ProductionDay $day */
                $day = $this->record;
                $employeeId = (int) ($arguments['employee_id'] ?? 0);

                $existing = $day->logs()
                    ->with('materialTransaction')
                    ->where('employee_id', $employeeId)
                    ->whereHas('materialTransaction', fn ($query) => $query->where('status', 'approved'))
                    ->orderBy('batch_number')
                    ->orderBy('id')
                    ->get()
                    ->map(fn (ProductionLog $log): array => [
                        'id' => $log->id,
                        'batch_number' => $log->batch_number,
                        'transaction_status' => $log->materialTransaction?->status ?? 'pending',
                        'tobacco_used' => (float) $log->tobacco_used,
                        'produced_qty' => (int) $log->produced_qty,
                        'rejected_qty' => (int) $log->rejected_qty,
                    ])
                    ->all();

                return [
                    'batches' => $existing,
                ];
            })
            ->schema([
                Repeater::make('batches')
                    ->label('Daftar Ambilan & Setoran Hari Ini')
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->columns(3)
                    ->itemLabel(function (array $state): string {
                        $statusText = match ($state['transaction_status'] ?? 'pending') {
                            'approved' => 'Disetujui',
                            'rejected' => 'Ditolak',
                            default => 'Pending',
                        };

                        return 'Ambilan #'.((int) ($state['batch_number'] ?? 1)).' — '.((float) ($state['tobacco_used'] ?? 0))." kg ({$statusText})";
                    })
                    ->schema([
                        Hidden::make('id'),
                        Hidden::make('batch_number'),
                        Hidden::make('transaction_status'),
                        TextInput::make('tobacco_used')
                            ->label('Tembakau (KG)')
                            ->disabled()
                            ->dehydrated(false)
                            ->suffix('kg'),
                        TextInput::make('produced_qty')
                            ->label('Batang Bagus (BTG)')
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->disabled(fn (Get $get): bool => $get('transaction_status') !== 'approved')
                            ->dehydrated(fn (Get $get): bool => $get('transaction_status') === 'approved')
                            ->required(fn (Get $get): bool => $get('transaction_status') === 'approved')
                            ->suffix('btg')
                            ->helperText(fn (Get $get): ?string => match ($get('transaction_status')) {
                                'approved' => null,
                                'rejected' => 'Ambilan ditolak — tidak bisa input setoran.',
                                default => 'Menunggu persetujuan transaksi ambilan.',
                            }),
                        TextInput::make('rejected_qty')
                            ->label('Sortir / Reject (STR)')
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->disabled(fn (Get $get): bool => $get('transaction_status') !== 'approved')
                            ->dehydrated(fn (Get $get): bool => $get('transaction_status') === 'approved')
                            ->required(fn (Get $get): bool => $get('transaction_status') === 'approved')
                            ->suffix('btg'),
                    ]),
            ])
            ->action(function (array $data, array $arguments): void {
                /** @var ProductionDay $day */
                $day = $this->record;

                if ($day->isClosed()) {
                    Notification::make()
                        ->title('Hari produksi sudah ditutup')
                        ->danger()
                        ->send();

                    return;
                }

                $employeeId = (int) ($arguments['employee_id'] ?? 0);
                $batches = $data['batches'] ?? [];
                $updatedCount = 0;
                $triggeredWarnings = [];
                $deviationService = app(ProductionDeviationService::class);

                DB::transaction(function () use ($day, $employeeId, $batches, $deviationService, &$updatedCount, &$triggeredWarnings): void {
                    foreach ($batches as $batch) {
                        $logId = (int) ($batch['id'] ?? 0);

                        if ($logId <= 0 || ($batch['transaction_status'] ?? null) !== 'approved') {
                            continue;
                        }

                        $log = $day->logs()
                            ->with('employee')
                            ->whereKey($logId)
                            ->where('employee_id', $employeeId)
                            ->whereHas('materialTransaction', fn ($query) => $query->where('status', 'approved'))
                            ->first();

                        if (! $log) {
                            continue;
                        }

                        $log->update([
                            'produced_qty' => (int) ($batch['produced_qty'] ?? 0),
                            'rejected_qty' => (int) ($batch['rejected_qty'] ?? 0),
                        ]);

                        $updatedCount++;

                        $warning = $deviationService->syncProductionLogWarning($day, $log->refresh());

                        if ($warning !== null) {
                            $triggeredWarnings[] = $warning;
                        }
                    }
                });

                if ($updatedCount === 0) {
                    Notification::make()
                        ->title('Belum ada ambilan yang disetujui')
                        ->body('Setoran hanya dapat diinput untuk ambilan yang transaksinya sudah disetujui.')
                        ->warning()
                        ->send();

                    return;
                }

                if ($triggeredWarnings !== []) {
                    $hasCritical = collect($triggeredWarnings)->contains(
                        fn (ProductionWarning $warning): bool => $warning->deviation_type === 'below_min'
                    );
                    $summaryBody = collect($triggeredWarnings)
                        ->map(fn (ProductionWarning $warning): string => '• '.$warning->message)
                        ->implode("\n");

                    $toast = Notification::make()
                        ->title('Setoran tersimpan dengan peringatan deviasi standar')
                        ->body($summaryBody);

                    if ($hasCritical) {
                        $toast->danger();
                    } else {
                        $toast->warning();
                    }

                    $toast->send();

                    $deviationService->notifyDeviations(
                        'Deviasi Standar Log Giling — '.$day->production_date->format('d M Y'),
                        $triggeredWarnings,
                        ProductionLogResource::getUrl('sheet', ['record' => $day])
                    );

                    return;
                }

                Notification::make()
                    ->title('Setoran hasil berhasil disimpan')
                    ->success()
                    ->send();
            });
    }

    /**
     * @return Collection<int, ProductionWarning>
     */
    public function getOpenWarnings(): Collection
    {
        /** @var ProductionDay $day */
        $day = $this->record;

        return ProductionWarning::query()
            ->with(['employee', 'productionLog'])
            ->where('source_type', 'giling')
            ->where('production_day_id', $day->id)
            ->open()
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getStationsData(): Collection
    {
        /** @var ProductionDay $day */
        $day = $this->record;

        $stations = $day->workingStations()
            ->with(['employees' => fn ($query) => $query->orderBy('name')])
            ->orderBy('name')
            ->get();

        if ($stations->isEmpty()) {
            $stations = WorkingStation::query()
                ->where('station_type', 'giling')
                ->with(['employees' => fn ($query) => $query->orderBy('name')])
                ->orderBy('name')
                ->get();
        }

        $logsByEmployee = $day->logs()
            ->with('materialTransaction')
            ->whereHas('materialTransaction', fn ($query) => $query->where('status', 'approved'))
            ->orderBy('batch_number')
            ->orderBy('id')
            ->get()
            ->groupBy('employee_id');

        return $stations->map(function (WorkingStation $station) use ($day, $logsByEmployee): array {
            $stationKg = 0.0;
            $stationBtg = 0;
            $stationStr = 0;
            $stationBatches = 0;

            $employees = $station->employees->map(function (Employee $employee) use ($day, $logsByEmployee, &$stationKg, &$stationBtg, &$stationStr, &$stationBatches): array {
                /** @var Collection<int, ProductionLog> $empLogs */
                $empLogs = $logsByEmployee->get($employee->id, collect());

                $empKg = (float) $empLogs->sum('tobacco_used');
                $empBtg = (int) $empLogs->sum('produced_qty');
                $empStr = (int) $empLogs->sum('rejected_qty');
                $empReal = $empBtg + $empStr;
                $empEval = $day->evaluateStandard($empKg, $empReal);

                $stationKg += $empKg;
                $stationBtg += $empBtg;
                $stationStr += $empStr;
                $stationBatches += $empLogs->count();

                return [
                    'id' => $employee->id,
                    'name' => $employee->name,
                    'batches' => $empLogs->values()->all(),
                    'has_approved_batches' => $empLogs->contains(fn (ProductionLog $log): bool => $log->materialTransaction?->status === 'approved'),
                    'kg' => $empKg,
                    'btg' => $empBtg,
                    'str' => $empStr,
                    'std_min' => $empEval['std_min'],
                    'std_max' => $empEval['std_max'],
                    'std_status' => $empEval['status'],
                    'real' => $empReal,
                    'diff' => $empEval['diff'],
                ];
            });

            $stationReal = $stationBtg + $stationStr;
            $stationEval = $day->evaluateStandard($stationKg, $stationReal);

            return [
                'id' => $station->id,
                'name' => $station->name,
                'job' => $station->job,
                'employees' => $employees,
                'batches_count' => $stationBatches,
                'kg' => $stationKg,
                'btg' => $stationBtg,
                'str' => $stationStr,
                'std_min' => $stationEval['std_min'],
                'std_max' => $stationEval['std_max'],
                'std_status' => $stationEval['status'],
                'real' => $stationReal,
                'diff' => $stationEval['diff'],
            ];
        });
    }

    /**
     * @return array{kg: float, btg: int, str: int, std_min: int, std_max: int, std_status: string, real: int, diff: int, batches: int, reject_ratio: float}
     */
    public function getDailyTotals(): array
    {
        /** @var ProductionDay $day */
        $day = $this->record;
        $stations = $this->getStationsData();

        $kg = (float) $stations->sum('kg');
        $btg = (int) $stations->sum('btg');
        $str = (int) $stations->sum('str');
        $batches = (int) $stations->sum('batches_count');
        $real = $btg + $str;
        $eval = $day->evaluateStandard($kg, $real);

        return [
            'kg' => $kg,
            'btg' => $btg,
            'str' => $str,
            'std_min' => $eval['std_min'],
            'std_max' => $eval['std_max'],
            'std_status' => $eval['status'],
            'real' => $real,
            'diff' => $eval['diff'],
            'batches' => $batches,
            'reject_ratio' => $real > 0 ? round(($str / $real) * 100, 1) : 0.0,
        ];
    }

    public function formatStandardTarget(int $min, int $max): string
    {
        if ($min === $max) {
            return number_format($min, 0, ',', '.');
        }

        return number_format($min, 0, ',', '.').'–'.number_format($max, 0, ',', '.');
    }

    public function formatStandardDiff(int $diff, string $status): string
    {
        return match ($status) {
            'below' => number_format($diff, 0, ',', '.'),
            'above' => '+'.number_format($diff, 0, ',', '.'),
            'within' => 'Sesuai',
            default => '0',
        };
    }

    public function formatNumber(float $value): string
    {
        return number_format($value, floor($value) == $value ? 0 : 2, ',', '.');
    }
}
