<x-filament-panels::page>
    @php
        $summary = $this->getSummaryData();
        $employees = $summary['employees'];
        $totals = $summary['totals'];
        $stations = $this->getStations();
        $unpaidEmployeeCount = collect($employees)->filter(fn (array $row): bool => $row['unpaid_ids'] !== [])->count();
        $selectedCount = count($this->selectedEmployeeIds);
    @endphp

    <div class="space-y-5">
        {{-- KPI Summary Strip --}}
        <div class="payout-kpi-grid">
            <div class="payout-kpi-card payout-hero-card payout-kpi-span-mobile rounded-2xl p-4 sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <div class="text-xs font-semibold tracking-wide text-white/85">Total Upah Minggu Ini</div>
                    <div class="payout-hero-icon">
                        <x-filament::icon icon="heroicon-o-banknotes" class="size-4" />
                    </div>
                </div>

                <div class="text-2xl font-bold tracking-tight tabular-nums text-white sm:text-3xl">
                    {{ $this->formatRupiah($totals['total_amount']) }}
                </div>

                <div class="payout-hero-meta">
                    <span class="payout-hero-pill">
                        <x-filament::icon icon="heroicon-m-users" class="size-3" />
                        <span>{{ $totals['employees_count'] }} karyawan</span>
                    </span>
                    <span class="payout-hero-pill">
                        {{ $summary['week_start']->translatedFormat('d M') }} – {{ $summary['week_end']->translatedFormat('d M Y') }}
                    </span>
                </div>
            </div>

            <div class="payout-kpi-card rounded-2xl border border-stone-200/80 bg-white p-4 shadow-sm sm:p-5 dark:border-white/10 dark:bg-stone-900">
                <div class="flex items-center justify-between gap-2">
                    <div class="text-xs font-semibold text-stone-500 dark:text-stone-400">Belum Dibayar</div>
                    <div class="payout-stat-icon payout-stat-icon-amber">
                        <x-filament::icon icon="heroicon-o-clock" class="size-4" />
                    </div>
                </div>
                <div class="text-xl font-bold tracking-tight tabular-nums text-amber-600 sm:text-2xl dark:text-amber-400">
                    {{ $this->formatRupiah($totals['unpaid_amount']) }}
                </div>
                <div class="text-xs text-stone-500 dark:text-stone-400">
                    {{ $totals['unpaid_employees'] + $totals['partial_employees'] }} karyawan menunggu pembayaran
                </div>
            </div>

            <div class="payout-kpi-card rounded-2xl border border-stone-200/80 bg-white p-4 shadow-sm sm:p-5 dark:border-white/10 dark:bg-stone-900">
                <div class="flex items-center justify-between gap-2">
                    <div class="text-xs font-semibold text-stone-500 dark:text-stone-400">Sudah Dibayar</div>
                    <div class="payout-stat-icon payout-stat-icon-emerald">
                        <x-filament::icon icon="heroicon-o-check-badge" class="size-4" />
                    </div>
                </div>
                <div class="text-xl font-bold tracking-tight tabular-nums text-emerald-600 sm:text-2xl dark:text-emerald-400">
                    {{ $this->formatRupiah($totals['paid_amount']) }}
                </div>
                <div class="text-xs text-stone-500 dark:text-stone-400">
                    {{ $totals['paid_employees'] }} karyawan lunas minggu ini
                </div>
            </div>

            <div class="payout-kpi-card payout-kpi-span-mobile rounded-2xl border border-stone-200/80 bg-white p-4 shadow-sm sm:p-5 dark:border-white/10 dark:bg-stone-900">
                <div class="flex items-center justify-between gap-2">
                    <div class="text-xs font-semibold text-stone-500 dark:text-stone-400">Total Output Dihitung</div>
                    <div class="payout-stat-icon payout-stat-icon-stone">
                        <x-filament::icon icon="heroicon-o-cube" class="size-4" />
                    </div>
                </div>
                <div class="payout-output-split">
                    <div class="payout-output-tile payout-output-tile-giling">
                        <div class="payout-output-label">
                            <span class="payout-output-dot payout-output-dot-giling"></span>
                            <span>Giling</span>
                        </div>
                        <div class="payout-output-value">
                            <span class="tabular-nums">{{ number_format($totals['total_giling_qty'], 0, ',', '.') }}</span>
                            <span class="payout-output-unit">btg</span>
                        </div>
                    </div>
                    <div class="payout-output-tile payout-output-tile-kemas">
                        <div class="payout-output-label">
                            <span class="payout-output-dot payout-output-dot-kemas"></span>
                            <span>Kemas</span>
                        </div>
                        <div class="payout-output-value">
                            <span class="tabular-nums">{{ number_format($totals['total_kemas_qty'], 0, ',', '.') }}</span>
                            <span class="payout-output-unit">bks</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Week Navigator & Filter Bar --}}
        <div class="rounded-2xl border border-stone-200/80 bg-white p-4 shadow-sm sm:p-5 dark:border-white/10 dark:bg-stone-900">
            {{-- Row 1: Week Switcher --}}
            <div class="payout-week-row">
                <button type="button" wire:click="previousWeek" class="payout-week-btn">
                    <x-filament::icon icon="heroicon-m-chevron-left" class="size-4" />
                    <span>Minggu Lalu</span>
                </button>

                <div class="payout-date-pill">
                    <input
                        type="date"
                        wire:model.live="weekStart"
                        class="border-0 bg-transparent p-0 text-xs font-semibold text-stone-900 focus:ring-0 sm:text-sm dark:text-white"
                        style="width: 130px;"
                        aria-label="Pilih tanggal dalam minggu"
                    />
                    <span class="border-l border-stone-200 pl-2 text-xs font-medium text-stone-500 dark:border-white/10 dark:text-stone-400">
                        {{ $summary['week_start']->translatedFormat('d M') }} – {{ $summary['week_end']->translatedFormat('d M Y') }}
                    </span>
                </div>

                <button type="button" wire:click="nextWeek" class="payout-week-btn">
                    <span>Minggu Depan</span>
                    <x-filament::icon icon="heroicon-m-chevron-right" class="size-4" />
                </button>

                <button type="button" wire:click="goToCurrentWeek" class="payout-week-btn">
                    Minggu Ini
                </button>
            </div>

            {{-- Row 2: Search & Dropdown Filters --}}
            <div class="payout-filter-grid">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama karyawan..."
                    class="payout-control"
                />

                <select wire:model.live="sourceFilter" class="payout-control">
                    <option value="all">Semua Sumber</option>
                    <option value="giling">Giling</option>
                    <option value="kemas">Kemas</option>
                </select>

                <select wire:model.live="stationFilter" class="payout-control">
                    <option value="">Semua Meja</option>
                    @foreach ($stations as $station)
                        <option value="{{ $station->id }}">
                            {{ $station->name }} ({{ ucfirst($station->station_type ?? '-') }})
                        </option>
                    @endforeach
                </select>

                <select wire:model.live="statusFilter" class="payout-control">
                    <option value="all">Semua Status</option>
                    <option value="unpaid">Belum Dibayar</option>
                    <option value="partial">Dibayar Sebagian</option>
                    <option value="paid">Sudah Dibayar</option>
                </select>
            </div>

            @if ($selectedCount > 0)
                <div class="mt-3.5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                    <div class="text-sm font-medium text-emerald-900 dark:text-emerald-200">
                        {{ $selectedCount }} karyawan dipilih untuk pembayaran massal.
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            wire:click="$set('selectedEmployeeIds', [])"
                            class="payout-week-btn"
                        >
                            Batal Pilih
                        </button>
                        {{ $this->markSelectedPaidAction }}
                    </div>
                </div>
            @endif
        </div>

        {{-- Empty State --}}
        @if ($employees === [])
            <div class="rounded-2xl border border-stone-200/80 bg-white px-6 py-14 text-center shadow-sm dark:border-white/10 dark:bg-stone-900">
                <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400 dark:bg-stone-800">
                    <x-filament::icon icon="heroicon-o-calculator" class="size-6" />
                </div>
                <h3 class="mt-4 text-sm font-semibold text-stone-900 dark:text-white">
                    Belum ada data upah pada minggu ini
                </h3>
                <p class="mx-auto mt-1 max-w-md text-xs text-stone-500 dark:text-stone-400">
                    Upah otomatis dibuat saat Log Giling atau Log Kemas ditutup. Jika ada hari yang sudah ditutup sebelumnya atau tarif baru saja ditambahkan, klik tombol <strong>Hitung / Sinkronkan Upah</strong> di atas.
                </p>
            </div>
        @else
            {{-- MOBILE VIEW (< 768px): Simple Compact Cards (tap to open detail modal) --}}
            <div class="payout-mobile-list">
                @if ($unpaidEmployeeCount > 0)
                    <div class="flex items-center justify-between rounded-xl border border-stone-200/80 bg-white px-4 py-2.5 shadow-xs dark:border-white/10 dark:bg-stone-900">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-stone-700 dark:text-stone-200">
                            <input
                                type="checkbox"
                                wire:click="toggleSelectAllUnpaid"
                                @checked($selectedCount > 0 && $selectedCount === $unpaidEmployeeCount)
                                class="size-4 rounded border-stone-300 text-red-800 focus:ring-red-800 dark:border-white/20 dark:bg-stone-900"
                            />
                            <span>Pilih semua belum dibayar ({{ $unpaidEmployeeCount }})</span>
                        </label>
                        <span class="text-xs font-medium text-stone-500 dark:text-stone-400">
                            {{ $totals['employees_count'] }} karyawan
                        </span>
                    </div>
                @endif

                @foreach ($employees as $row)
                    @php
                        $activeDaysCount = collect($row['daily_qty'])->filter(fn (int $qty): bool => $qty > 0)->count();
                        $primaryUnit = count($row['lines']) === 1 ? $row['lines'][0]['unit'] : 'unit';
                    @endphp

                    <div
                        wire:click="mountAction('viewEmployeeDetail', {{ \Illuminate\Support\Js::from(['employee_id' => $row['employee_id']]) }})"
                        class="payout-row-clickable rounded-2xl border border-stone-200/80 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-stone-900"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-start gap-2.5">
                                @if ($row['unpaid_ids'] !== [])
                                    <input
                                        type="checkbox"
                                        value="{{ $row['employee_id'] }}"
                                        wire:model.live="selectedEmployeeIds"
                                        onclick="event.stopPropagation()"
                                        class="mt-1 size-4 shrink-0 rounded border-stone-300 text-red-800 focus:ring-red-800 dark:border-white/20 dark:bg-stone-900"
                                    />
                                @endif
                                <div class="min-w-0">
                                    <div class="truncate text-base font-semibold text-stone-900 dark:text-white">
                                        {{ $row['employee_name'] }}
                                    </div>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-stone-500 dark:text-stone-400">
                                        <span>{{ $row['station_name'] }}</span>
                                        <span>•</span>
                                        <span>{{ $activeDaysCount }} hari kerja</span>
                                    </div>
                                </div>
                            </div>

                            <div class="shrink-0">
                                @if ($row['status'] === 'paid')
                                    <x-filament::badge size="sm" color="success" icon="heroicon-m-check-badge">
                                        Sudah Dibayar
                                    </x-filament::badge>
                                @elseif ($row['status'] === 'partial')
                                    <x-filament::badge size="sm" color="info" icon="heroicon-m-clock">
                                        Sebagian
                                    </x-filament::badge>
                                @else
                                    <x-filament::badge size="sm" color="warning" icon="heroicon-m-banknotes">
                                        Belum Dibayar
                                    </x-filament::badge>
                                @endif
                            </div>
                        </div>

                        <div class="mt-3 flex items-center justify-between gap-2 rounded-xl bg-stone-50/90 px-3 py-2.5 dark:bg-stone-800/50">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach ($row['source_types'] as $sourceType)
                                    <x-filament::badge
                                        size="sm"
                                        :color="$sourceType === 'giling' ? 'warning' : 'info'"
                                    >
                                        {{ $sourceType === 'giling' ? 'Giling' : 'Kemas' }}
                                    </x-filament::badge>
                                @endforeach
                                <span class="text-xs font-medium tabular-nums text-stone-600 dark:text-stone-300">
                                    {{ number_format($row['total_qty'], 0, ',', '.') }} {{ $primaryUnit }}
                                </span>
                            </div>

                            <div class="text-base font-bold tabular-nums text-stone-900 dark:text-white">
                                {{ $this->formatRupiah($row['total_amount']) }}
                            </div>
                        </div>

                        <div class="payout-card-actions" onclick="event.stopPropagation()">
                            <a
                                href="{{ $this->getEmployeePrintUrl($row['employee_id']) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="payout-week-btn"
                                style="background-color: var(--surface-card);"
                            >
                                <x-filament::icon icon="heroicon-m-printer" class="size-4" />
                                <span>Slip</span>
                            </a>

                            @if ($row['unpaid_ids'] !== [])
                                <div>
                                    {{ ($this->markEmployeePaidAction)(['employee_name' => $row['employee_name'], 'unpaid_ids' => $row['unpaid_ids'], 'unpaid_amount' => $row['unpaid_amount']]) }}
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach

                {{-- Mobile Grand Total Strip --}}
                <div class="flex items-center justify-between rounded-2xl border border-stone-200 bg-stone-50 px-4 py-3.5 dark:border-white/10 dark:bg-stone-800/80">
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                            Grand Total ({{ $totals['employees_count'] }} Karyawan)
                        </div>
                        <div class="text-xs tabular-nums text-stone-600 dark:text-stone-300">
                            {{ number_format($totals['total_giling_qty'], 0, ',', '.') }} btg • {{ number_format($totals['total_kemas_qty'], 0, ',', '.') }} bks
                        </div>
                    </div>
                    <div class="text-lg font-bold tabular-nums text-red-900 dark:text-red-400">
                        {{ $this->formatRupiah($totals['total_amount']) }}
                    </div>
                </div>
            </div>

            {{-- DESKTOP & TABLET VIEW (>= 768px): Simple Clean Table (click row to open detail modal) --}}
            <div class="payout-desktop-table overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm dark:border-white/10 dark:bg-stone-900">
                <div class="flex items-center justify-between border-b border-stone-100 bg-stone-50/50 px-4 py-2 text-xs text-stone-500 dark:border-white/5 dark:bg-stone-800/30 dark:text-stone-400">
                    <span>Klik baris karyawan untuk melihat rincian harian (Sabtu–Jumat) & detail produk.</span>
                    <span class="font-medium">{{ $totals['employees_count'] }} karyawan</span>
                </div>

                <div class="payout-table-wrap">
                    <table class="payout-table">
                        <thead>
                            <tr class="border-b border-stone-200 bg-stone-50/90 text-xs font-semibold uppercase tracking-wider text-stone-600 dark:border-white/10 dark:bg-stone-800/70 dark:text-stone-300">
                                <th class="w-10 px-4 py-3 text-center">
                                    @if ($unpaidEmployeeCount > 0)
                                        <input
                                            type="checkbox"
                                            wire:click="toggleSelectAllUnpaid"
                                            @checked($selectedCount > 0 && $selectedCount === $unpaidEmployeeCount)
                                            class="size-4 rounded border-stone-300 text-red-800 focus:ring-red-800 dark:border-white/20 dark:bg-stone-900"
                                            title="Pilih semua karyawan belum dibayar"
                                        />
                                    @endif
                                </th>
                                <th class="px-4 py-3">Karyawan & Meja</th>
                                <th class="px-4 py-3">Sumber</th>
                                <th class="px-4 py-3 text-right">Total Output</th>
                                <th class="px-4 py-3 text-right">Total Upah</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100 dark:divide-white/5">
                            @foreach ($employees as $row)
                                @php
                                    $activeDaysCount = collect($row['daily_qty'])->filter(fn (int $qty): bool => $qty > 0)->count();
                                    $lineCount = count($row['lines']);
                                    $primaryUnit = $lineCount === 1 ? $row['lines'][0]['unit'] : 'unit';
                                @endphp

                                <tr
                                    wire:click="mountAction('viewEmployeeDetail', {{ \Illuminate\Support\Js::from(['employee_id' => $row['employee_id']]) }})"
                                    class="payout-row-clickable"
                                >
                                    <td class="px-4 py-3.5 text-center align-middle" onclick="event.stopPropagation()">
                                        @if ($row['unpaid_ids'] !== [])
                                            <input
                                                type="checkbox"
                                                value="{{ $row['employee_id'] }}"
                                                wire:model.live="selectedEmployeeIds"
                                                class="size-4 rounded border-stone-300 text-red-800 focus:ring-red-800 dark:border-white/20 dark:bg-stone-900"
                                            />
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5 align-middle">
                                        <div class="font-semibold text-stone-900 dark:text-white">
                                            {{ $row['employee_name'] }}
                                        </div>
                                        <div class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">
                                            {{ $row['station_name'] }} • {{ $activeDaysCount }} hari kerja
                                        </div>
                                    </td>

                                    <td class="px-4 py-3.5 align-middle">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @foreach ($row['source_types'] as $sourceType)
                                                <x-filament::badge
                                                    size="sm"
                                                    :color="$sourceType === 'giling' ? 'warning' : 'info'"
                                                >
                                                    {{ $sourceType === 'giling' ? 'Giling' : 'Kemas' }}
                                                </x-filament::badge>
                                            @endforeach
                                        </div>
                                        @if ($lineCount > 1)
                                            <div class="mt-1 text-xs text-stone-500 dark:text-stone-400">
                                                {{ $lineCount }} produk berbeda
                                            </div>
                                        @else
                                            <div class="mt-1 text-xs text-stone-500 dark:text-stone-400">
                                                {{ $row['lines'][0]['product_name'] }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5 text-right align-middle whitespace-nowrap font-medium tabular-nums text-stone-800 dark:text-stone-200">
                                        {{ number_format($row['total_qty'], 0, ',', '.') }}
                                        <span class="text-xs font-normal text-stone-400">{{ $primaryUnit }}</span>
                                    </td>

                                    <td class="px-4 py-3.5 text-right align-middle whitespace-nowrap font-bold tabular-nums text-stone-900 dark:text-white">
                                        {{ $this->formatRupiah($row['total_amount']) }}
                                    </td>

                                    <td class="px-4 py-3.5 text-center align-middle whitespace-nowrap">
                                        @if ($row['status'] === 'paid')
                                            <x-filament::badge color="success" icon="heroicon-m-check-badge">
                                                Sudah Dibayar
                                            </x-filament::badge>
                                        @elseif ($row['status'] === 'partial')
                                            <x-filament::badge color="info" icon="heroicon-m-clock">
                                                Sebagian ({{ $row['paid_count'] }}/{{ $row['paid_count'] + $row['unpaid_count'] }})
                                            </x-filament::badge>
                                        @else
                                            <x-filament::badge color="warning" icon="heroicon-m-banknotes">
                                                Belum Dibayar
                                            </x-filament::badge>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5 text-right align-middle whitespace-nowrap" onclick="event.stopPropagation()">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <a
                                                href="{{ $this->getEmployeePrintUrl($row['employee_id']) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="payout-week-btn"
                                                style="height: 2rem; background-color: var(--surface-card);"
                                            >
                                                <x-filament::icon icon="heroicon-m-printer" class="size-3.5" />
                                                <span>Slip</span>
                                            </a>

                                            @if ($row['unpaid_ids'] !== [])
                                                {{ ($this->markEmployeePaidAction)(['employee_name' => $row['employee_name'], 'unpaid_ids' => $row['unpaid_ids'], 'unpaid_amount' => $row['unpaid_amount']]) }}
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t-2 border-stone-200 bg-stone-50 font-semibold dark:border-white/10 dark:bg-stone-800/80">
                                <td colspan="3" class="px-4 py-3 text-right text-xs uppercase tracking-wider text-stone-600 dark:text-stone-300">
                                    Grand Total ({{ $totals['employees_count'] }} Karyawan)
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap text-sm font-bold tabular-nums text-stone-900 dark:text-white">
                                    {{ number_format($totals['total_giling_qty'] + $totals['total_kemas_qty'], 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap text-sm font-bold tabular-nums text-red-900 dark:text-red-400">
                                    {{ $this->formatRupiah($totals['total_amount']) }}
                                </td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <x-filament-actions::modals />
</x-filament-panels::page>
