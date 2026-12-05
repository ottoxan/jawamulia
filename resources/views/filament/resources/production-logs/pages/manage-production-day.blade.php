<x-filament-panels::page>
    @php
        /** @var \App\Models\ProductionDay $day */
        $day = $this->record;
        $stations = $this->getStationsData();
        $totals = $this->getDailyTotals();
        $openWarnings = $this->getOpenWarnings();
        $outputUnit = $day->outputProduct?->unit ?? 'btg';
        $standardRangeLabel = $day->getStandardRangeLabel();
        $filteredStations = $this->selectedStationId
            ? $stations->where('id', $this->selectedStationId)
            : $stations;
    @endphp

    <div class="space-y-6">
        {{-- Day Info Box --}}
        <div class="rounded-2xl border border-stone-200/80 bg-white p-4 shadow-sm sm:p-5 dark:border-white/10 dark:bg-stone-900">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="flex items-start gap-3">
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-red-900/10 text-red-900 dark:bg-red-500/15 dark:text-red-400">
                        <x-filament::icon icon="heroicon-o-cube" class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-medium text-stone-500 dark:text-stone-400">Produk</div>
                        <div class="mt-0.5 truncate text-sm font-semibold text-stone-900 dark:text-white">
                            {{ $day->outputProduct?->name ?? '-' }}
                        </div>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                        <x-filament::icon icon="heroicon-o-sparkles" class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-medium text-stone-500 dark:text-stone-400">Bahan Tembakau</div>
                        <div class="mt-0.5 truncate text-sm font-semibold text-stone-900 dark:text-white">
                            {{ $day->tobaccoMaterial?->name ?? '-' }}
                        </div>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-sky-500/10 text-sky-600 dark:bg-sky-500/15 dark:text-sky-400">
                        <x-filament::icon icon="heroicon-o-scale" class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-medium text-stone-500 dark:text-stone-400">Standar Produksi</div>
                        <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-sm font-semibold tabular-nums text-stone-900 dark:text-white">
                            <span>{{ $standardRangeLabel }} {{ $outputUnit }}/kg</span>
                            @if (! $day->hasProductStandard())
                                <span class="text-xs font-normal text-stone-400">(Default)</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-xl {{ $day->isClosed() ? 'bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400' : 'bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400' }}">
                        <x-filament::icon :icon="$day->isClosed() ? 'heroicon-o-check-badge' : 'heroicon-o-lock-open'" class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-medium text-stone-500 dark:text-stone-400">Status</div>
                        <div class="mt-1">
                            <x-filament::badge
                                :color="$day->isClosed() ? 'success' : 'warning'"
                                :icon="$day->isClosed() ? 'heroicon-m-check-badge' : 'heroicon-m-lock-open'"
                            >
                                {{ $day->isClosed() ? 'Ditutup' : 'Terbuka' }}
                            </x-filament::badge>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- KPI Summary Strip --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl p-5 text-white shadow-sm" style="background: linear-gradient(145deg, #63171b 0%, #4a1014 100%);">
                <div class="text-xs font-medium text-white/80">Total Tembakau ({{ $totals['batches'] }}x Ambilan)</div>
                <div class="mt-1 text-2xl font-semibold tabular-nums">{{ $this->formatNumber($totals['kg']) }} KG</div>
                <div class="mt-1 text-xs text-white/75">Standar ({{ $standardRangeLabel }}): {{ $this->formatStandardTarget($totals['std_min'], $totals['std_max']) }} {{ $outputUnit }}</div>
            </div>

            <div class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-stone-900">
                <div class="text-xs font-medium text-stone-500 dark:text-stone-400">Total Batang Bagus (BTG)</div>
                <div class="mt-1 text-2xl font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">
                    {{ number_format($totals['btg'], 0, ',', '.') }} btg
                </div>
                <div class="mt-1 text-xs text-stone-500 dark:text-stone-400">{{ $day->outputProduct?->name }}</div>
            </div>

            <div class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-stone-900">
                <div class="text-xs font-medium text-stone-500 dark:text-stone-400">Total Sortir / Reject (STR)</div>
                <div class="mt-1 text-2xl font-semibold tabular-nums text-amber-600 dark:text-amber-400">
                    {{ number_format($totals['str'], 0, ',', '.') }} btg
                </div>
                <div class="mt-1 text-xs text-stone-500 dark:text-stone-400">Rasio Sortir: {{ $totals['reject_ratio'] }}%</div>
            </div>

            <div class="rounded-2xl border border-stone-200/80 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-stone-900">
                <div class="text-xs font-medium text-stone-500 dark:text-stone-400">Realisasi (BTG + STR)</div>
                <div class="mt-1 text-2xl font-semibold tabular-nums text-stone-900 dark:text-white">
                    {{ number_format($totals['real'], 0, ',', '.') }} btg
                </div>
                @php
                    $totalDiffColor = match ($totals['std_status']) {
                        'below' => 'text-red-600 dark:text-red-400',
                        'above' => 'text-amber-600 dark:text-amber-400',
                        'within' => 'text-emerald-600 dark:text-emerald-400',
                        default => 'text-stone-500 dark:text-stone-400',
                    };
                @endphp
                <div class="mt-1 text-xs font-medium {{ $totalDiffColor }}">
                    Selisih Standar: {{ $this->formatStandardDiff($totals['diff'], $totals['std_status']) }}{{ in_array($totals['std_status'], ['below', 'above'], true) ? " {$outputUnit}" : '' }}
                </div>
            </div>
        </div>

        {{-- Deviation Alert Banner --}}
        @if ($openWarnings->isNotEmpty())
            <div class="rounded-2xl border border-amber-300/80 bg-amber-50/80 p-4 shadow-sm dark:border-amber-500/30 dark:bg-amber-950/30">
                <div class="flex items-start gap-3">
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-amber-500/15 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400">
                        <x-filament::icon icon="heroicon-o-exclamation-triangle" class="size-5" />
                    </div>
                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-sm font-semibold text-amber-950 dark:text-amber-200">
                                Peringatan Deviasi Standar ({{ $openWarnings->count() }})
                            </h3>
                            <span class="text-xs text-amber-800/80 dark:text-amber-300/80">
                                Realisasi produksi berada di luar batas standar {{ $standardRangeLabel }} {{ $outputUnit }}/kg.
                            </span>
                        </div>
                        <ul class="space-y-1.5 text-xs">
                            @foreach ($openWarnings as $warning)
                                <li class="flex flex-wrap items-center gap-2 text-stone-800 dark:text-stone-200">
                                    <x-filament::badge
                                        size="sm"
                                        :color="$warning->deviation_type === 'below_min' ? 'danger' : 'warning'"
                                        :icon="$warning->deviation_type === 'below_min' ? 'heroicon-m-arrow-trending-down' : 'heroicon-m-arrow-trending-up'"
                                    >
                                        {{ $warning->deviation_type === 'below_min' ? 'Di Bawah Standar' : 'Di Atas Standar' }}
                                    </x-filament::badge>
                                    <span>{{ $warning->message }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        {{-- View Tabs + Station Filter --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex items-center gap-1 rounded-full border border-stone-200 bg-white p-1 shadow-xs dark:border-white/10 dark:bg-stone-900">
                <button
                    type="button"
                    wire:click="$set('activeTab', 'detail')"
                    class="rounded-full px-4 py-1.5 text-xs font-semibold transition {{ $activeTab === 'detail' ? 'bg-[#7f1d1d] text-white' : 'text-stone-600 hover:text-stone-900 dark:text-stone-400 dark:hover:text-white' }}"
                >
                    1. Meja & Ambilan Karyawan
                </button>
                <button
                    type="button"
                    wire:click="$set('activeTab', 'rekap')"
                    class="rounded-full px-4 py-1.5 text-xs font-semibold transition {{ $activeTab === 'rekap' ? 'bg-[#7f1d1d] text-white' : 'text-stone-600 hover:text-stone-900 dark:text-stone-400 dark:hover:text-white' }}"
                >
                    2. Rekap Jumlah Meja
                </button>
            </div>

            @if ($activeTab === 'detail')
                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        type="button"
                        wire:click="$set('selectedStationId', null)"
                        class="rounded-full border px-3 py-1 text-xs font-medium transition {{ $selectedStationId === null ? 'border-[#7f1d1d] bg-[#7f1d1d] text-white' : 'border-stone-200 bg-white text-stone-600 hover:border-stone-300 dark:border-white/10 dark:bg-stone-900 dark:text-stone-300' }}"
                    >
                        Semua Meja
                    </button>
                    @foreach ($stations as $station)
                        <button
                            type="button"
                            wire:click="$set('selectedStationId', {{ $station['id'] }})"
                            class="rounded-full border px-3 py-1 text-xs font-medium transition {{ $selectedStationId === $station['id'] ? 'border-[#7f1d1d] bg-[#7f1d1d] text-white' : 'border-stone-200 bg-white text-stone-600 hover:border-stone-300 dark:border-white/10 dark:bg-stone-900 dark:text-stone-300' }}"
                        >
                            {{ $station['name'] }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- TAB 1: Meja & Ambilan Karyawan --}}
        @if ($activeTab === 'detail')
            <div class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm dark:border-white/10 dark:bg-stone-900">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-sm tabular-nums">
                        <thead>
                            <tr class="border-b border-stone-200 bg-stone-50 text-xs font-semibold text-stone-500 dark:border-white/10 dark:bg-white/5 dark:text-stone-400">
                                <th class="px-4 py-3">Karyawan</th>
                                <th class="px-3 py-3">Rincian Ambilan (KG → BTG / STR)</th>
                                <th class="px-3 py-3 text-right">Total KG</th>
                                <th class="px-3 py-3 text-right">Total BTG</th>
                                <th class="px-3 py-3 text-right">Total STR</th>
                                <th class="px-3 py-3 text-right">STD {{ $standardRangeLabel }}</th>
                                <th class="px-3 py-3 text-right">BTG + STR</th>
                                <th class="px-3 py-3 text-right">Selisih</th>
                                @if (! $day->isClosed())
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200/70 dark:divide-white/10">
                            @forelse ($filteredStations as $station)
                                @php
                                    $stationDiffColor = match ($station['std_status']) {
                                        'below' => 'text-red-600 dark:text-red-400',
                                        'above' => 'text-amber-600 dark:text-amber-400',
                                        'within' => 'text-emerald-600 dark:text-emerald-400',
                                        default => 'text-stone-500 dark:text-stone-400',
                                    };
                                @endphp
                                {{-- Station Group Header --}}
                                <tr class="bg-stone-100/80 font-semibold dark:bg-white/5">
                                    <td colspan="2" class="px-4 py-2.5 text-stone-900 dark:text-white">
                                        <span>{{ $station['name'] }}</span>
                                        <span class="ml-2 inline-flex items-center rounded-full bg-red-900/10 px-2.5 py-0.5 text-xs font-medium text-red-900 dark:bg-red-500/20 dark:text-red-300">
                                            {{ $station['batches_count'] }}x Ambilan
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5 text-right">{{ $this->formatNumber($station['kg']) }} kg</td>
                                    <td class="px-3 py-2.5 text-right text-emerald-600 dark:text-emerald-400">{{ number_format($station['btg'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2.5 text-right text-amber-600 dark:text-amber-400">{{ number_format($station['str'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2.5 text-right text-stone-500 dark:text-stone-400">{{ $this->formatStandardTarget($station['std_min'], $station['std_max']) }}</td>
                                    <td class="px-3 py-2.5 text-right">{{ number_format($station['real'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2.5 text-right {{ $stationDiffColor }}">
                                        {{ $this->formatStandardDiff($station['diff'], $station['std_status']) }}
                                    </td>
                                    @if (! $day->isClosed())
                                        <td class="px-4 py-2.5"></td>
                                    @endif
                                </tr>

                                {{-- Employees under this Station --}}
                                @forelse ($station['employees'] as $idx => $emp)
                                    <tr class="{{ empty($emp['batches']) ? 'opacity-60' : '' }} hover:bg-red-900/5">
                                        <td class="px-4 py-2.5 pl-7 font-medium text-stone-800 dark:text-stone-200">
                                            {{ $idx + 1 }}. {{ $emp['name'] }}
                                        </td>
                                        <td class="px-3 py-2.5">
                                            @if (empty($emp['batches']))
                                                <span class="text-xs italic text-stone-400">Belum ada ambilan</span>
                                            @else
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach ($emp['batches'] as $bIdx => $batch)
                                                        @php
                                                            $txStatus = $batch->materialTransaction?->status ?? 'pending';
                                                            [$statusText, $statusColor, $statusIcon] = match ($txStatus) {
                                                                'approved' => ['Disetujui', 'success', 'heroicon-m-check'],
                                                                'rejected' => ['Ditolak', 'danger', 'heroicon-m-x-mark'],
                                                                default => ['Pending', 'warning', 'heroicon-m-clock'],
                                                            };
                                                        @endphp
                                                        <span class="inline-flex items-center gap-1 rounded-md border border-stone-200 bg-stone-50 px-2 py-0.5 text-xs dark:border-white/10 dark:bg-white/5">
                                                            <strong class="text-red-900 dark:text-red-400">#{{ $bIdx + 1 }}:</strong>
                                                            <span>{{ $this->formatNumber((float) $batch->tobacco_used) }}kg</span>
                                                            <span class="text-stone-400">→</span>
                                                            <span class="font-medium text-emerald-600 dark:text-emerald-400">{{ $batch->produced_qty }}</span>/<span class="text-amber-600 dark:text-amber-400">{{ $batch->rejected_qty }}</span>
                                                            <x-filament::badge size="sm" :color="$statusColor" :icon="$statusIcon">
                                                                {{ $statusText }}
                                                            </x-filament::badge>
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 text-right font-medium">{{ $this->formatNumber($emp['kg']) }} kg</td>
                                        <td class="px-3 py-2.5 text-right">{{ number_format($emp['btg'], 0, ',', '.') }}</td>
                                        <td class="px-3 py-2.5 text-right">{{ number_format($emp['str'], 0, ',', '.') }}</td>
                                        @php
                                            $empDiffColor = match ($emp['std_status']) {
                                                'below' => 'text-red-600 dark:text-red-400',
                                                'above' => 'text-amber-600 dark:text-amber-400',
                                                'within' => 'text-emerald-600 dark:text-emerald-400',
                                                default => '',
                                            };
                                        @endphp
                                        <td class="px-3 py-2.5 text-right text-stone-500 dark:text-stone-400">{{ $this->formatStandardTarget($emp['std_min'], $emp['std_max']) }}</td>
                                        <td class="px-3 py-2.5 text-right">{{ number_format($emp['real'], 0, ',', '.') }}</td>
                                        <td class="px-3 py-2.5 text-right font-medium {{ $empDiffColor }}">
                                            {{ $this->formatStandardDiff($emp['diff'], $emp['std_status']) }}
                                        </td>
                                        @if (! $day->isClosed())
                                            <td class="px-4 py-2.5 text-right">
                                                <div class="inline-flex items-center justify-end gap-2 sm:gap-1.5">
                                                    <button
                                                        type="button"
                                                        wire:click="mountAction('takeTobacco', { employee_id: {{ $emp['id'] }}, station_id: {{ $station['id'] }} })"
                                                        class="inline-flex min-h-10 items-center whitespace-nowrap rounded-xl border border-[#7f1d1d]/30 bg-[#7f1d1d]/5 px-3.5 py-2 text-sm font-semibold text-[#7f1d1d] shadow-xs transition hover:border-[#7f1d1d] hover:bg-[#7f1d1d] hover:text-white sm:min-h-0 sm:rounded-lg sm:px-2.5 sm:py-1 sm:text-xs dark:border-red-400/30 dark:bg-red-500/10 dark:text-red-300 dark:hover:bg-red-700 dark:hover:text-white"
                                                    >
                                                        + Ambil
                                                    </button>
                                                    @if (! empty($emp['batches']))
                                                        @if ($emp['has_approved_batches'])
                                                            <button
                                                                type="button"
                                                                wire:click="mountAction('inputDeposit', { employee_id: {{ $emp['id'] }}, station_id: {{ $station['id'] }} })"
                                                                class="inline-flex min-h-10 items-center whitespace-nowrap rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm font-semibold text-stone-700 shadow-xs transition hover:border-emerald-600 hover:text-emerald-700 sm:min-h-0 sm:rounded-lg sm:px-2.5 sm:py-1 sm:text-xs dark:border-white/15 dark:bg-white/5 dark:text-stone-200"
                                                            >
                                                                Setor
                                                            </button>
                                                        @else
                                                            <button
                                                                type="button"
                                                                disabled
                                                                title="Menunggu persetujuan transaksi ambilan"
                                                                class="inline-flex min-h-10 cursor-not-allowed items-center whitespace-nowrap rounded-xl border border-stone-200 bg-stone-100 px-3.5 py-2 text-sm font-semibold text-stone-400 opacity-60 sm:min-h-0 sm:rounded-lg sm:px-2.5 sm:py-1 sm:text-xs dark:border-white/10 dark:bg-white/5 dark:text-stone-500"
                                                            >
                                                                Setor
                                                            </button>
                                                        @endif
                                                    @endif
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $day->isClosed() ? 8 : 9 }}" class="px-7 py-3 text-xs italic text-stone-400">
                                            Belum ada karyawan terdaftar di meja ini.
                                        </td>
                                    </tr>
                                @endforelse
                            @empty
                                <tr>
                                    <td colspan="{{ $day->isClosed() ? 8 : 9 }}" class="px-4 py-8 text-center text-sm text-stone-500">
                                        Belum ada Meja Giling (`station_type = giling`). Silakan atur tipe meja di menu Meja Kerja.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- TAB 2: Rekap Jumlah Meja --}}
        @if ($activeTab === 'rekap')
            <div class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm dark:border-white/10 dark:bg-stone-900">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-sm tabular-nums">
                        <thead>
                            <tr class="border-b border-stone-200 bg-stone-50 text-xs font-semibold text-stone-500 dark:border-white/10 dark:bg-white/5 dark:text-stone-400">
                                <th class="px-4 py-3">Meja Kerja</th>
                                <th class="px-3 py-3 text-right">Jml Ambilan</th>
                                <th class="px-3 py-3 text-right">Total KG</th>
                                <th class="px-3 py-3 text-right">Total BTG</th>
                                <th class="px-3 py-3 text-right">Total STR</th>
                                <th class="px-3 py-3 text-right">STD {{ $standardRangeLabel }}</th>
                                <th class="px-3 py-3 text-right">BTG + STR</th>
                                <th class="px-4 py-3 text-right">Selisih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200/70 dark:divide-white/10">
                            @foreach ($stations as $station)
                                @php
                                    $rekapDiffColor = match ($station['std_status']) {
                                        'below' => 'text-red-600 dark:text-red-400',
                                        'above' => 'text-amber-600 dark:text-amber-400',
                                        'within' => 'text-emerald-600 dark:text-emerald-400',
                                        default => 'text-stone-500 dark:text-stone-400',
                                    };
                                @endphp
                                <tr class="hover:bg-red-900/5">
                                    <td class="px-4 py-2.5 font-semibold text-stone-900 dark:text-white">{{ $station['name'] }}</td>
                                    <td class="px-3 py-2.5 text-right">{{ $station['batches_count'] }}x</td>
                                    <td class="px-3 py-2.5 text-right font-medium">{{ $this->formatNumber($station['kg']) }} kg</td>
                                    <td class="px-3 py-2.5 text-right font-semibold text-emerald-600 dark:text-emerald-400">{{ number_format($station['btg'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2.5 text-right text-amber-600 dark:text-amber-400">{{ number_format($station['str'], 0, ',', '.') }}</td>
                                    <td class="px-3 py-2.5 text-right text-stone-500 dark:text-stone-400">{{ $this->formatStandardTarget($station['std_min'], $station['std_max']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-medium">{{ number_format($station['real'], 0, ',', '.') }}</td>
                                    <td class="px-4 py-2.5 text-right font-semibold {{ $rekapDiffColor }}">
                                        {{ $this->formatStandardDiff($station['diff'], $station['std_status']) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t-2 border-stone-200 bg-red-900/10 font-bold dark:border-white/15 dark:bg-red-950/40">
                                <td class="px-4 py-3">TOTAL HARIAN SEMUA MEJA</td>
                                <td class="px-3 py-3 text-right">{{ $totals['batches'] }}x</td>
                                <td class="px-3 py-3 text-right">{{ $this->formatNumber($totals['kg']) }} kg</td>
                                <td class="px-3 py-3 text-right text-emerald-600 dark:text-emerald-400">{{ number_format($totals['btg'], 0, ',', '.') }}</td>
                                <td class="px-3 py-3 text-right text-amber-600 dark:text-amber-400">{{ number_format($totals['str'], 0, ',', '.') }}</td>
                                <td class="px-3 py-3 text-right">{{ $this->formatStandardTarget($totals['std_min'], $totals['std_max']) }}</td>
                                <td class="px-3 py-3 text-right">{{ number_format($totals['real'], 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right {{ $totalDiffColor }}">
                                    {{ $this->formatStandardDiff($totals['diff'], $totals['std_status']) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>
