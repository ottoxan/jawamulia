@php
    $shortDayLabels = [
        0 => 'Sab',
        1 => 'Min',
        2 => 'Sen',
        3 => 'Sel',
        4 => 'Rab',
        5 => 'Kam',
        6 => 'Jum',
    ];
    $days = $summary['days'];
@endphp

@if ($employee === null)
    <div class="py-6 text-center text-sm text-stone-500 dark:text-stone-400">
        Data upah karyawan tidak ditemukan pada periode ini.
    </div>
@else
    <div class="space-y-5">
        {{-- Top Summary Strip --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-stone-200/80 bg-stone-50/80 p-3.5 dark:border-white/10 dark:bg-stone-800/50">
                <div class="text-xs font-medium text-stone-500 dark:text-stone-400">Total Upah Mingguan</div>
                <div class="mt-1 text-lg font-bold tabular-nums text-red-900 dark:text-red-400">
                    {{ $payoutService->formatRupiah($employee['total_amount']) }}
                </div>
                <div class="mt-1">
                    @if ($employee['status'] === 'paid')
                        <x-filament::badge size="sm" color="success" icon="heroicon-m-check-badge">
                            Sudah Dibayar
                        </x-filament::badge>
                    @elseif ($employee['status'] === 'partial')
                        <x-filament::badge size="sm" color="info" icon="heroicon-m-clock">
                            Sebagian ({{ $employee['paid_count'] }}/{{ $employee['paid_count'] + $employee['unpaid_count'] }})
                        </x-filament::badge>
                    @else
                        <x-filament::badge size="sm" color="warning" icon="heroicon-m-banknotes">
                            Belum Dibayar
                        </x-filament::badge>
                    @endif
                </div>
            </div>

            <div class="rounded-xl border border-stone-200/80 bg-stone-50/80 p-3.5 dark:border-white/10 dark:bg-stone-800/50">
                <div class="text-xs font-medium text-stone-500 dark:text-stone-400">Belum Dibayar</div>
                <div class="mt-1 text-lg font-semibold tabular-nums text-amber-600 dark:text-amber-400">
                    {{ $payoutService->formatRupiah($employee['unpaid_amount']) }}
                </div>
                <div class="mt-1 text-xs text-stone-500 dark:text-stone-400">
                    {{ $employee['unpaid_count'] }} hari kerja belum lunas
                </div>
            </div>

            <div class="rounded-xl border border-stone-200/80 bg-stone-50/80 p-3.5 dark:border-white/10 dark:bg-stone-800/50">
                <div class="text-xs font-medium text-stone-500 dark:text-stone-400">Sudah Dibayar</div>
                <div class="mt-1 text-lg font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">
                    {{ $payoutService->formatRupiah(round($employee['total_amount'] - $employee['unpaid_amount'], 2)) }}
                </div>
                <div class="mt-1 text-xs text-stone-500 dark:text-stone-400">
                    {{ $employee['paid_count'] }} hari kerja sudah lunas
                </div>
            </div>
        </div>

        {{-- Per-Product 7-Day (Sabtu–Jumat) Breakdown --}}
        <div class="space-y-3">
            <div class="text-xs font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">
                Rincian Per Produk (Sabtu – Jumat)
            </div>

            @foreach ($employee['lines'] as $line)
                <div class="rounded-xl border border-stone-200/80 bg-white p-3.5 dark:border-white/10 dark:bg-stone-900">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <x-filament::badge
                                size="sm"
                                :color="$line['source_type'] === 'giling' ? 'warning' : 'info'"
                            >
                                {{ $line['source_type'] === 'giling' ? 'Giling' : 'Kemas' }}
                            </x-filament::badge>
                            <span class="text-sm font-semibold text-stone-900 dark:text-white">
                                {{ $line['product_name'] }}
                            </span>
                        </div>
                        <span class="text-xs font-medium tabular-nums text-stone-500 dark:text-stone-400">
                            Tarif: {{ $payoutService->formatRupiah($line['rate']) }} / {{ $line['unit'] }}
                        </span>
                    </div>

                    <div class="payout-days-grid">
                        @foreach ($line['daily'] as $dayOffset => $dayQty)
                            <div class="payout-day-cell {{ $dayQty > 0 ? 'is-active' : '' }}">
                                <div class="text-[10px] font-semibold uppercase text-stone-500 dark:text-stone-400">
                                    {{ $shortDayLabels[$dayOffset] }}
                                </div>
                                <div class="text-[10px] tabular-nums text-stone-400">
                                    {{ $days[$dayOffset]['date']->format('d/m') }}
                                </div>
                                <div class="mt-0.5 text-xs tabular-nums {{ $dayQty > 0 ? 'font-bold text-stone-900 dark:text-white' : 'text-stone-400 dark:text-stone-600' }}">
                                    {{ $dayQty > 0 ? number_format($dayQty, 0, ',', '.') : ($dayOffset === 1 ? '–' : '0') }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-3 flex items-center justify-between border-t border-stone-100 pt-2.5 text-xs dark:border-white/10">
                        <span class="text-stone-500 dark:text-stone-400">
                            Total Output:
                            <strong class="tabular-nums text-stone-900 dark:text-white">
                                {{ number_format($line['total_qty'], 0, ',', '.') }} {{ $line['unit'] }}
                            </strong>
                        </span>
                        <span class="text-sm font-bold tabular-nums text-stone-900 dark:text-white">
                            {{ $payoutService->formatRupiah($line['total_amount']) }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Daily Records Log for This Week --}}
        <div class="space-y-2">
            <div class="text-xs font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">
                Riwayat Harian Minggu Ini ({{ $dailyPayouts->count() }} Catatan)
            </div>

            <div class="overflow-hidden rounded-xl border border-stone-200/80 dark:border-white/10">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-stone-200 bg-stone-50 text-[11px] font-semibold uppercase text-stone-500 dark:border-white/10 dark:bg-stone-800/70 dark:text-stone-400">
                                <th class="px-3 py-2">Tanggal</th>
                                <th class="px-3 py-2">Produk</th>
                                <th class="px-3 py-2 text-right">Output</th>
                                <th class="px-3 py-2 text-right">Upah</th>
                                <th class="px-3 py-2 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100 dark:divide-white/5">
                            @foreach ($dailyPayouts as $payout)
                                <tr>
                                    <td class="px-3 py-2 whitespace-nowrap font-medium text-stone-800 dark:text-stone-200">
                                        {{ $payout->work_date->translatedFormat('D, d M Y') }}
                                    </td>
                                    <td class="px-3 py-2 text-stone-700 dark:text-stone-300">
                                        <div>{{ $payout->product?->name ?? '-' }}</div>
                                        <div class="text-[11px] text-stone-400">
                                            {{ ucfirst($payout->source_type) }} • {{ $payoutService->formatRupiah($payout->rate) }}/{{ $payout->product?->unit ?? 'unit' }}
                                        </div>
                                    </td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap tabular-nums text-stone-800 dark:text-stone-200">
                                        {{ number_format((int) $payout->produced_qty, 0, ',', '.') }} {{ $payout->product?->unit ?? '' }}
                                    </td>
                                    <td class="px-3 py-2 text-right whitespace-nowrap font-semibold tabular-nums text-stone-900 dark:text-white">
                                        {{ $payoutService->formatRupiah($payout->total_amount) }}
                                    </td>
                                    <td class="px-3 py-2 text-center whitespace-nowrap">
                                        @if ($payout->isPaid())
                                            <x-filament::badge size="sm" color="success">
                                                Dibayar
                                            </x-filament::badge>
                                            @if ($payout->paid_at !== null)
                                                <div class="mt-0.5 text-[10px] text-stone-400">
                                                    {{ $payout->paid_at->format('d/m H:i') }}
                                                </div>
                                            @endif
                                        @else
                                            <x-filament::badge size="sm" color="warning">
                                                Belum
                                            </x-filament::badge>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif
