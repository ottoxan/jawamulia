@php
    $counts = $this->getTabCounts();
    $productTypeTabs = [
        'all' => ['label' => 'Semua', 'count' => $counts['product_types']['all'], 'tone' => 'neutral'],
        'semi-finished' => ['label' => 'Setengah Jadi', 'count' => $counts['product_types']['semi-finished'], 'tone' => 'warning'],
        'finished' => ['label' => 'Barang Jadi', 'count' => $counts['product_types']['finished'], 'tone' => 'success'],
    ];
    $stockTypeTabs = [
        'all' => ['label' => 'Semua', 'count' => $counts['stock_types']['all'], 'tone' => 'neutral'],
        'good' => ['label' => 'Bagus (Good)', 'count' => $counts['stock_types']['good'], 'tone' => 'success'],
        'rejected' => ['label' => 'Rusak (Rejected)', 'count' => $counts['stock_types']['rejected'], 'tone' => 'danger'],
    ];
@endphp

<div class="stock-tabs-bar">
    <div class="stock-tabs-groups">
        {{-- Group 1: Jenis Produk --}}
        <div class="stock-tab-group">
            <span class="stock-tab-group-label">Jenis Produk</span>
            <div class="stock-tab-pills" role="tablist" aria-label="Filter Jenis Produk">
                @foreach ($productTypeTabs as $key => $tab)
                    @php($active = $this->productTypeTab === $key)
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $active ? 'true' : 'false' }}"
                        wire:click="setProductTypeTab('{{ $key }}')"
                        class="stock-tab-btn {{ $active ? 'is-active' : '' }}"
                    >
                        <span>{{ $tab['label'] }}</span>
                        <span class="stock-tab-badge stock-tab-badge-{{ $tab['tone'] }} {{ $active ? 'is-active' : '' }}">
                            {{ $tab['count'] }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Group 2: Tipe Stok --}}
        <div class="stock-tab-group">
            <span class="stock-tab-group-label">Tipe Stok</span>
            <div class="stock-tab-pills" role="tablist" aria-label="Filter Tipe Stok">
                @foreach ($stockTypeTabs as $key => $tab)
                    @php($active = $this->stockTypeTab === $key)
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $active ? 'true' : 'false' }}"
                        wire:click="setStockTypeTab('{{ $key }}')"
                        class="stock-tab-btn {{ $active ? 'is-active' : '' }}"
                    >
                        <span>{{ $tab['label'] }}</span>
                        <span class="stock-tab-badge stock-tab-badge-{{ $tab['tone'] }} {{ $active ? 'is-active' : '' }}">
                            {{ $tab['count'] }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    @if ($this->hasActiveTabFilters())
        <button
            type="button"
            wire:click="resetTabFilters"
            class="stock-tabs-reset"
        >
            <x-filament::icon icon="heroicon-m-x-mark" class="size-3.5" />
            <span>Reset</span>
        </button>
    @endif
</div>
