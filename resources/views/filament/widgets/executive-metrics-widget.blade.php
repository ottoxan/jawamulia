<x-filament-widgets::widget>
    @php
        $metrics = $this->getMetrics();
        $giling = $metrics['giling'];
        $kemas = $metrics['kemas'];
        $lowStock = $metrics['low_stock'];
        $comparisonLabel = $metrics['comparison_label'];
    @endphp

    <div class="exec-widget">
        {{-- Compact Header & Inline Controls --}}
        <div class="exec-toolbar">
            <div class="exec-toolbar-title-group">
                <div class="exec-toolbar-eyebrow">Ringkasan Eksekutif • Operasional &amp; Stok</div>
                <div class="exec-toolbar-date">Produksi &amp; Stok — {{ $metrics['label'] }}</div>
            </div>

            <div class="exec-toolbar-controls">
                {{ $this->filterPeriodAction }}

                <div
                    x-data="{ open: false }"
                    x-on:click.outside="open = false"
                    x-on:keydown.escape.window="open = false"
                    class="exec-dropdown"
                >
                    <button
                        type="button"
                        x-on:click="open = !open"
                        x-bind:aria-expanded="open"
                        class="exec-dropdown-trigger"
                    >
                        <span class="exec-control-label">Batas Stok Min</span>
                        <span class="exec-dropdown-divider"></span>
                        <span class="exec-dropdown-current tabular-nums">
                            {{ \App\Filament\Widgets\ExecutiveMetricsWidget::THRESHOLD_OPTIONS[$minStockThreshold] ?? '≤ 100 unit' }}
                        </span>
                        <x-filament::icon
                            icon="heroicon-m-chevron-down"
                            class="exec-dropdown-chevron"
                            x-bind:class="{ 'is-open': open }"
                        />
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                        x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                        class="exec-dropdown-menu"
                        role="listbox"
                    >
                        <div class="exec-dropdown-header">Pilih Batas Minimum</div>
                        @foreach (\App\Filament\Widgets\ExecutiveMetricsWidget::THRESHOLD_OPTIONS as $value => $label)
                            @php($isSelected = $minStockThreshold === $value)
                            <button
                                type="button"
                                wire:click="setMinStockThreshold({{ $value }})"
                                x-on:click="open = false"
                                class="exec-dropdown-item {{ $isSelected ? 'is-selected' : '' }}"
                                role="option"
                                aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                            >
                                <span class="tabular-nums">{{ $label }}</span>
                                @if ($isSelected)
                                    <x-filament::icon icon="heroicon-m-check" class="exec-dropdown-check" />
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- 3 Executive Stat Cards --}}
        <div class="exec-cards-grid">
            {{-- Card 1: Produksi Giling (Hero Burgundy) --}}
            <div class="exec-card exec-card-hero">
                <div class="exec-card-top">
                    <span class="exec-card-label">{{ $metrics['giling_title'] }}</span>
                    <span class="exec-card-icon exec-card-icon-hero">
                        <x-filament::icon icon="heroicon-o-fire" class="size-4" />
                    </span>
                </div>

                <div class="exec-card-value-row">
                    <span class="exec-card-value tabular-nums">
                        {{ number_format($giling['qty'], 0, ',', '.') }}
                    </span>
                    <span class="exec-card-unit exec-card-unit-hero">btg</span>
                </div>

                <div class="exec-card-footer">
                    <span class="exec-hero-pill">
                        @if ($comparisonLabel === null)
                            <x-filament::icon icon="heroicon-m-calendar-days" class="size-3.5" />
                            <span>{{ $giling['active_days'] }} hari produksi</span>
                        @elseif ($giling['trend'] === 'up')
                            <x-filament::icon icon="heroicon-m-arrow-trending-up" class="size-3.5" />
                            <span>
                                {{ $giling['delta_percent'] !== null ? '+'.number_format($giling['delta_percent'], 1, ',', '.')."% {$comparisonLabel}" : "Naik dari 0 {$comparisonLabel}" }}
                            </span>
                        @elseif ($giling['trend'] === 'down')
                            <x-filament::icon icon="heroicon-m-arrow-trending-down" class="size-3.5" />
                            <span>{{ number_format($giling['delta_percent'], 1, ',', '.') }}% {{ $comparisonLabel }}</span>
                        @else
                            <span>Sama {{ $comparisonLabel }}</span>
                        @endif
                    </span>
                    <span class="exec-hero-pill">
                        {{ $giling['batches'] }} ambilan • {{ number_format($giling['rejected'], 0, ',', '.') }} sortir
                    </span>
                </div>
            </div>

            {{-- Card 2: Produksi Kemas --}}
            <div class="exec-card exec-card-default">
                <div class="exec-card-top">
                    <span class="exec-card-label">{{ $metrics['kemas_title'] }}</span>
                    <span class="exec-card-icon exec-card-icon-sky">
                        <x-filament::icon icon="heroicon-o-archive-box" class="size-4" />
                    </span>
                </div>

                <div class="exec-card-value-row">
                    <span class="exec-card-value tabular-nums">
                        {{ number_format($kemas['qty'], 0, ',', '.') }}
                    </span>
                    <span class="exec-card-unit">bks</span>
                </div>

                <div class="exec-card-footer">
                    @if ($comparisonLabel === null)
                        <span class="exec-trend-pill exec-trend-flat">
                            <x-filament::icon icon="heroicon-m-calendar-days" class="size-3.5" />
                            <span>{{ $kemas['active_days'] }} hari kemas</span>
                        </span>
                    @else
                        <span class="exec-trend-pill exec-trend-{{ $kemas['trend'] }}">
                            @if ($kemas['trend'] === 'up')
                                <x-filament::icon icon="heroicon-m-arrow-trending-up" class="size-3.5" />
                                <span>
                                    {{ $kemas['delta_percent'] !== null ? '+'.number_format($kemas['delta_percent'], 1, ',', '.')."% {$comparisonLabel}" : "Naik dari 0 {$comparisonLabel}" }}
                                </span>
                            @elseif ($kemas['trend'] === 'down')
                                <x-filament::icon icon="heroicon-m-arrow-trending-down" class="size-3.5" />
                                <span>{{ number_format($kemas['delta_percent'], 1, ',', '.') }}% {{ $comparisonLabel }}</span>
                            @else
                                <span>Sama {{ $comparisonLabel }}</span>
                            @endif
                        </span>
                    @endif
                    <span class="exec-subtext">
                        {{ $kemas['batches'] }} ambilan ({{ number_format($kemas['pelekatan'], 0, ',', '.') }} pita • {{ number_format($kemas['non_pita'], 0, ',', '.') }} non-pita)
                    </span>
                </div>
            </div>

            {{-- Card 3: Peringatan Stok Minimum (Clickable -> Opens Detail Modal) --}}
            <button
                type="button"
                wire:click="mountAction('viewLowStock')"
                class="exec-card exec-card-default exec-card-clickable {{ $lowStock['total'] > 0 ? 'exec-card-alert' : 'exec-card-safe' }}"
            >
                <div class="exec-card-top">
                    <span class="exec-card-label">Peringatan Stok Minimum</span>
                    <span class="exec-card-icon {{ $lowStock['total'] > 0 ? 'exec-card-icon-danger' : 'exec-card-icon-emerald' }}">
                        <x-filament::icon
                            :icon="$lowStock['total'] > 0 ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-check-circle'"
                            class="size-4"
                        />
                    </span>
                </div>

                <div class="exec-card-value-row">
                    <span class="exec-card-value tabular-nums {{ $lowStock['total'] > 0 ? 'text-red-700 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                        {{ number_format($lowStock['total'], 0, ',', '.') }}
                    </span>
                    <span class="exec-card-unit">item ≤ {{ number_format($lowStock['threshold'], 0, ',', '.') }}</span>
                </div>

                <div class="exec-card-footer">
                    @if ($lowStock['total'] > 0)
                        <span class="exec-trend-pill exec-trend-down">
                            {{ $lowStock['materials_count'] }} bahan • {{ $lowStock['products_count'] }} produk
                        </span>
                        <span class="exec-click-hint">
                            Klik untuk detail
                            <x-filament::icon icon="heroicon-m-chevron-right" class="size-3.5" />
                        </span>
                    @else
                        <span class="exec-trend-pill exec-trend-up">
                            Semua stok aman di atas {{ number_format($lowStock['threshold'], 0, ',', '.') }}
                        </span>
                    @endif
                </div>
            </button>
        </div>
    </div>

    <x-filament-actions::modals />
</x-filament-widgets::widget>
