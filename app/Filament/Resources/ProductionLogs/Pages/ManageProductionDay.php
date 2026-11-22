<?php

namespace App\Filament\Resources\ProductionLogs\Pages;

use App\Filament\Resources\ProductionLogs\ProductionLogResource;
use App\Models\Employee;
use App\Models\MaterialTransaction;
use App\Models\ProductionDay;
use App\Models\ProductionLog;
use App\Models\ProductStock;
use App\Models\ProductTransaction;
use App\Models\WorkingStation;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
        $this->record->load(['outputProduct', 'tobaccoMaterial', 'closedBy']);
    }

    public function getTitle(): string|Htmlable
    {
        /** @var ProductionDay $day */
        $day = $this->record;

        return 'Log Giling — '.$day->production_date->translatedFormat('l, d M Y');
    }

    public function getSubheading(): ?string
    {
        /** @var ProductionDay $day */
        $day = $this->record;
        $statusText = $day->isClosed() ? 'Ditutup' : 'Terbuka';

        return "Produk: {$day->outputProduct?->name} • Bahan Tembakau: {$day->tobaccoMaterial?->name} • Status: {$statusText}";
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

                    $lines = [
                        'Menutup hari ini akan mengunci seluruh input ambilan & setoran, serta membuat:',
                        "1. Transaksi Produk Masuk (Pending): {$btg} {$day->outputProduct?->unit} {$day->outputProduct?->name}",
                        "2. Menambah stok reject produk sebanyak {$str} {$day->outputProduct?->unit}.",
                    ];

                    if ($unlinkedKg > 0) {
                        $lines[] = "3. Transaksi Bahan Keluar (Pending) untuk ambilan yang belum tercatat: {$this->formatNumber($unlinkedKg)} kg {$day->tobaccoMaterial?->name}.";
                    } else {
                        $lines[] = '(Transaksi bahan keluar tembakau sudah otomatis dibuat setiap kali ambilan disimpan.)';
                    }

                    return implode("\n", $lines);
                })
                ->modalSubmitActionLabel('Ya, Tutup & Setujui')
                ->action(function () use ($day): void {
                    $totals = $this->getDailyTotals();

                    if ($totals['kg'] <= 0 && $totals['btg'] <= 0) {
                        Notification::make()
                            ->title('Belum ada data produksi')
                            ->body('Silakan input minimal satu ambilan tembakau sebelum menutup hari.')
                            ->warning()
                            ->send();

                        return;
                    }

                    DB::transaction(function () use ($day, $totals): void {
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
                                'transaction_type' => 'in',
                                'quantity' => $totals['btg'],
                                'transaction_date' => $day->production_date->toDateString(),
                                'status' => 'pending',
                                'notes' => "Hasil giling tanggal {$dateLabel} (Bagus: {$totals['btg']}, Sortir: {$totals['str']}, Tembakau: {$totals['kg']} kg).",
                                'created_by' => auth()->id(),
                            ]);
                        }

                        if ($totals['str'] > 0) {
                            $rejectedStock = ProductStock::firstOrCreate(
                                [
                                    'product_id' => $day->output_product_id,
                                    'stock_type' => 'rejected',
                                ],
                                ['quantity' => 0]
                            );
                            $rejectedStock->increment('quantity', $totals['str']);
                        }

                        $day->update([
                            'status' => 'closed',
                            'closed_at' => now(),
                            'closed_by' => auth()->id(),
                        ]);
                    });

                    $day->refresh();

                    Notification::make()
                        ->title('Hari produksi berhasil ditutup')
                        ->body('Transaksi produk masuk (pending) telah dibuat dan lembar harian telah dikunci.')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function takeTobaccoAction(): Action
    {
        return Action::make('takeTobacco')
            ->label('Ambil Tembakau')
            ->modalWidth(Width::Medium)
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
            ->schema([
                TextInput::make('tobacco_used')
                    ->label('Jumlah Tembakau Diambil (KG)')
                    ->numeric()
                    ->step('any')
                    ->minValue(0.1)
                    ->default(1)
                    ->required()
                    ->suffix('kg')
                    ->helperText('Jumlah ini tidak dapat diubah setelah disimpan.'),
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

                $employee = Employee::findOrFail((int) ($arguments['employee_id'] ?? 0));
                $station = WorkingStation::findOrFail((int) ($arguments['station_id'] ?? 0));
                $kg = (float) ($data['tobacco_used'] ?? 0);

                if ($kg <= 0) {
                    return;
                }

                $batchNumber = 1;

                DB::transaction(function () use ($day, $employee, $station, $kg, &$batchNumber): void {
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

                Notification::make()
                    ->title("Ambilan #{$batchNumber} berhasil dicatat")
                    ->body("Tembakau {$this->formatNumber($kg)} kg terkunci & transaksi bahan keluar (pending) telah dibuat.")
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
                    ->where('employee_id', $employeeId)
                    ->orderBy('batch_number')
                    ->orderBy('id')
                    ->get()
                    ->map(fn (ProductionLog $log): array => [
                        'id' => $log->id,
                        'batch_number' => $log->batch_number,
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
                    ->itemLabel(fn (array $state): string => 'Ambilan #'.((int) ($state['batch_number'] ?? 1)).' — '.((float) ($state['tobacco_used'] ?? 0)).' kg (Terkunci)')
                    ->schema([
                        Hidden::make('id'),
                        Hidden::make('batch_number'),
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
                            ->required()
                            ->suffix('btg'),
                        TextInput::make('rejected_qty')
                            ->label('Sortir / Reject (STR)')
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->required()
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

                DB::transaction(function () use ($day, $employeeId, $batches): void {
                    foreach ($batches as $batch) {
                        $logId = (int) ($batch['id'] ?? 0);

                        if ($logId <= 0) {
                            continue;
                        }

                        $day->logs()
                            ->whereKey($logId)
                            ->where('employee_id', $employeeId)
                            ->update([
                                'produced_qty' => (int) ($batch['produced_qty'] ?? 0),
                                'rejected_qty' => (int) ($batch['rejected_qty'] ?? 0),
                            ]);
                    }
                });

                Notification::make()
                    ->title('Setoran hasil berhasil disimpan')
                    ->success()
                    ->send();
            });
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
            ->orderBy('batch_number')
            ->orderBy('id')
            ->get()
            ->groupBy('employee_id');

        return $stations->map(function (WorkingStation $station) use ($logsByEmployee): array {
            $stationKg = 0.0;
            $stationBtg = 0;
            $stationStr = 0;
            $stationBatches = 0;

            $employees = $station->employees->map(function (Employee $employee) use ($logsByEmployee, &$stationKg, &$stationBtg, &$stationStr, &$stationBatches): array {
                /** @var Collection<int, ProductionLog> $empLogs */
                $empLogs = $logsByEmployee->get($employee->id, collect());

                $empKg = (float) $empLogs->sum('tobacco_used');
                $empBtg = (int) $empLogs->sum('produced_qty');
                $empStr = (int) $empLogs->sum('rejected_qty');
                $empStd = (int) round($empKg * ProductionDay::STANDARD_STICKS_PER_KG);
                $empReal = $empBtg + $empStr;
                $empDiff = $empReal - $empStd;

                $stationKg += $empKg;
                $stationBtg += $empBtg;
                $stationStr += $empStr;
                $stationBatches += $empLogs->count();

                return [
                    'id' => $employee->id,
                    'name' => $employee->name,
                    'batches' => $empLogs->values()->all(),
                    'kg' => $empKg,
                    'btg' => $empBtg,
                    'str' => $empStr,
                    'std' => $empStd,
                    'real' => $empReal,
                    'diff' => $empDiff,
                ];
            });

            $stationStd = (int) round($stationKg * ProductionDay::STANDARD_STICKS_PER_KG);
            $stationReal = $stationBtg + $stationStr;

            return [
                'id' => $station->id,
                'name' => $station->name,
                'job' => $station->job,
                'employees' => $employees,
                'batches_count' => $stationBatches,
                'kg' => $stationKg,
                'btg' => $stationBtg,
                'str' => $stationStr,
                'std' => $stationStd,
                'real' => $stationReal,
                'diff' => $stationReal - $stationStd,
            ];
        });
    }

    /**
     * @return array{kg: float, btg: int, str: int, std: int, real: int, diff: int, batches: int, reject_ratio: float}
     */
    public function getDailyTotals(): array
    {
        $stations = $this->getStationsData();

        $kg = (float) $stations->sum('kg');
        $btg = (int) $stations->sum('btg');
        $str = (int) $stations->sum('str');
        $batches = (int) $stations->sum('batches_count');
        $std = (int) round($kg * ProductionDay::STANDARD_STICKS_PER_KG);
        $real = $btg + $str;

        return [
            'kg' => $kg,
            'btg' => $btg,
            'str' => $str,
            'std' => $std,
            'real' => $real,
            'diff' => $real - $std,
            'batches' => $batches,
            'reject_ratio' => $real > 0 ? round(($str / $real) * 100, 1) : 0.0,
        ];
    }

    public function formatNumber(float $value): string
    {
        return number_format($value, floor($value) == $value ? 0 : 2, ',', '.');
    }
}
