<div class="space-y-5">
    {{-- Bahan (MaterialStock) --}}
    <div class="space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-stone-600 dark:text-stone-300">
                    Stok Bahan Menipis ({{ $lowMaterials->count() }})
                </span>
            </div>
            <a
                href="{{ $materialStockUrl }}"
                class="text-xs font-semibold text-red-800 hover:underline dark:text-red-400"
            >
                Buka Stok Bahan →
            </a>
        </div>

        @if ($lowMaterials->isEmpty())
            <div class="rounded-xl border border-stone-200/80 bg-stone-50/70 px-4 py-4 text-center text-xs text-stone-500 dark:border-white/10 dark:bg-stone-800/40 dark:text-stone-400">
                Tidak ada bahan baku/penolong dengan stok ≤ {{ number_format($threshold, 0, ',', '.') }}.
            </div>
        @else
            <div class="overflow-hidden rounded-xl border border-stone-200/80 dark:border-white/10">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-stone-200 bg-stone-50 text-[11px] font-semibold uppercase text-stone-500 dark:border-white/10 dark:bg-stone-800/70 dark:text-stone-400">
                                <th class="px-3 py-2">Bahan</th>
                                <th class="px-3 py-2">Jenis</th>
                                <th class="px-3 py-2 text-right">Stok Saat Ini</th>
                                <th class="px-3 py-2 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100 dark:divide-white/5">
                            @foreach ($lowMaterials as $stock)
                                @php
                                    $qty = (float) $stock->quantity;
                                    $formattedQty = rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',');
                                    $isEmpty = $qty <= 0;
                                @endphp
                                <tr>
                                    <td class="px-3 py-2.5">
                                        <div class="font-semibold text-stone-900 dark:text-white">
                                            {{ $stock->material?->name ?? '-' }}
                                        </div>
                                        @if (filled($stock->material?->code))
                                            <div class="text-[11px] text-stone-400">{{ $stock->material->code }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <x-filament::badge
                                            size="sm"
                                            :color="$stock->material?->material_type === 'penolong' ? 'info' : 'warning'"
                                        >
                                            {{ $stock->material?->material_type === 'penolong' ? 'Penolong' : 'Baku' }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-3 py-2.5 text-right whitespace-nowrap font-bold tabular-nums {{ $isEmpty ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400' }}">
                                        {{ $formattedQty }} {{ $stock->material?->unit ?? '' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                        <x-filament::badge size="sm" :color="$isEmpty ? 'danger' : 'warning'">
                                            {{ $isEmpty ? 'Habis' : 'Menipis' }}
                                        </x-filament::badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    {{-- Produk Bagus (ProductStock good) --}}
    <div class="space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-stone-600 dark:text-stone-300">
                    Stok Produk Bagus Menipis ({{ $lowProducts->count() }})
                </span>
            </div>
            <a
                href="{{ $productStockUrl }}"
                class="text-xs font-semibold text-red-800 hover:underline dark:text-red-400"
            >
                Buka Stok Produk →
            </a>
        </div>

        @if ($lowProducts->isEmpty())
            <div class="rounded-xl border border-stone-200/80 bg-stone-50/70 px-4 py-4 text-center text-xs text-stone-500 dark:border-white/10 dark:bg-stone-800/40 dark:text-stone-400">
                Tidak ada produk bagus dengan stok ≤ {{ number_format($threshold, 0, ',', '.') }}.
            </div>
        @else
            <div class="overflow-hidden rounded-xl border border-stone-200/80 dark:border-white/10">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-stone-200 bg-stone-50 text-[11px] font-semibold uppercase text-stone-500 dark:border-white/10 dark:bg-stone-800/70 dark:text-stone-400">
                                <th class="px-3 py-2">Produk</th>
                                <th class="px-3 py-2">Jenis</th>
                                <th class="px-3 py-2 text-right">Stok Bagus</th>
                                <th class="px-3 py-2 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100 dark:divide-white/5">
                            @foreach ($lowProducts as $stock)
                                @php
                                    $qty = (int) $stock->quantity;
                                    $isEmpty = $qty <= 0;
                                @endphp
                                <tr>
                                    <td class="px-3 py-2.5">
                                        <div class="font-semibold text-stone-900 dark:text-white">
                                            {{ $stock->product?->name ?? '-' }}
                                        </div>
                                        @if (filled($stock->product?->code))
                                            <div class="text-[11px] text-stone-400">{{ $stock->product->code }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <x-filament::badge
                                            size="sm"
                                            :color="$stock->product?->product_type === 'finished' ? 'success' : 'warning'"
                                        >
                                            {{ $stock->product?->product_type === 'finished' ? 'Barang Jadi' : 'Setengah Jadi' }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="px-3 py-2.5 text-right whitespace-nowrap font-bold tabular-nums {{ $isEmpty ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400' }}">
                                        {{ number_format($qty, 0, ',', '.') }} {{ $stock->product?->unit ?? '' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                        <x-filament::badge size="sm" :color="$isEmpty ? 'danger' : 'warning'">
                                            {{ $isEmpty ? 'Habis' : 'Menipis' }}
                                        </x-filament::badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>
