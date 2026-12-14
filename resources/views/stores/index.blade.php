@extends('frontoffice.layouts.app')

@section('title', 'Restaurant Store & Menu Management - Hotel Sagar Sonnet')


@section('content')
<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 d-flex flex-column gap-3 pms-page-container">

  <!-- 1. Top KPI Summary Strip (Compact) -->
  <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-lg-grid-cols-5 pms-gap-3">
    <!-- Total Plates Ready -->
    <div class="bg-white pms-p-3-5 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex align-items-center justify-content-between pms-gap-2-5">
      <div class="pms-min-w-0">
        <span class="pms-text-10-5px fw-bold text-uppercase pms-tracking-wider pms-text-slate-400 d-block text-truncate">Total Plates Ready</span>
        <div class="pms-text-xl fw-bolder font-monospace pms-text-emerald-600 pms-mt-0-5">{{ number_format($totalPlatesAvailable) }}</div>
      </div>
      <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-emerald-50 border pms-border-emerald-200-80 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-base flex-shrink-0">
        <i class="fa-solid fa-utensils"></i>
      </div>
    </div>

    <!-- Total Food Dishes -->
    <div class="bg-white pms-p-3-5 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex align-items-center justify-content-between pms-gap-2-5">
      <div class="pms-min-w-0">
        <span class="pms-text-10-5px fw-bold text-uppercase pms-tracking-wider pms-text-slate-400 d-block text-truncate">Total Food Dishes</span>
        <div class="pms-text-xl fw-bolder font-monospace pms-text-cyan-600 pms-mt-0-5">{{ $totalItemsCount }}</div>
      </div>
      <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-cyan-50 border pms-border-cyan-200-80 pms-text-cyan-600 d-flex align-items-center justify-content-center pms-text-base flex-shrink-0">
        <i class="fa-solid fa-bowl-food"></i>
      </div>
    </div>

    <!-- Active Menu Categories -->
    <div class="bg-white pms-p-3-5 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex align-items-center justify-content-between pms-gap-2-5">
      <div class="pms-min-w-0">
        <span class="pms-text-10-5px fw-bold text-uppercase pms-tracking-wider pms-text-slate-400 d-block text-truncate">Active Menus</span>
        <div class="pms-text-xl fw-bolder font-monospace pms-text-indigo-600 pms-mt-0-5">{{ $totalMenusCount }}</div>
      </div>
      <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-indigo-50 border pms-border-indigo-200-80 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-base flex-shrink-0">
        <i class="fa-solid fa-layer-group"></i>
      </div>
    </div>

    <!-- Low Plate Alerts -->
    <div class="bg-white pms-p-3-5 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex align-items-center justify-content-between pms-gap-2-5">
      <div class="pms-min-w-0">
        <span class="pms-text-10-5px fw-bold text-uppercase pms-tracking-wider pms-text-slate-400 d-block text-truncate">Low Plate Alerts</span>
        <div class="pms-text-xl fw-bolder font-monospace {{ $lowStockCount > 0 ? 'pms-text-amber-600' : 'pms-text-emerald-600' }} pms-mt-0-5">{{ $lowStockCount }}</div>
      </div>
      <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-amber-50 border pms-border-amber-200-80 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-base flex-shrink-0">
        <i class="fa-solid fa-triangle-exclamation"></i>
      </div>
    </div>

    <!-- Sold Out Dishes -->
    <div class="bg-white pms-p-3-5 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex align-items-center justify-content-between pms-gap-2-5">
      <div class="pms-min-w-0">
        <span class="pms-text-10-5px fw-bold text-uppercase pms-tracking-wider pms-text-slate-400 d-block text-truncate">Sold Out Dishes</span>
        <div class="pms-text-xl fw-bolder font-monospace {{ $outOfStockCount > 0 ? 'pms-text-rose-600' : 'pms-text-emerald-600' }} pms-mt-0-5">{{ $outOfStockCount }}</div>
      </div>
      <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-rose-50 border pms-border-rose-200-80 pms-text-rose-600 d-flex align-items-center justify-content-center pms-text-base flex-shrink-0">
        <i class="fa-solid fa-circle-xmark"></i>
      </div>
    </div>
  </div>

  <!-- 2. Main Store & Menu Manager Container -->
  <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
    
    <!-- Header with Action Buttons -->
    <div class="pms-bg-slate-50-80 px-4 pms-py-5 border-bottom pms-border-slate-200-80 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
      <div>
        <div class="d-flex align-items-center pms-gap-2-5">
          <div class="pms-w-9 pms-h-9 rounded-3 pms-bg-emerald-50 border pms-border-emerald-200 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-base flex-shrink-0">
            <i class="fa-solid fa-kitchen-set"></i>
          </div>
          <h2 class="pms-text-base fw-bold pms-text-slate-900">Restaurant Store &amp; POS Menu Manager</h2>
        </div>
        <p class="pms-text-xs pms-text-slate-500 fw-medium mt-1">POS Menus, Dishes, Ingredients &amp; Plate Stock ("Kota Plate Hobe") are managed here.</p>
      </div>


    </div>

    <!-- Navigation Tabs -->
    <div class="px-4 pt-3 border-bottom pms-border-slate-200-80 bg-white">
      <div class="d-flex align-items-center gap-2 overflow-x-auto pms-pb-3">
        <button type="button" class="stores-tab-btn d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer text-nowrap pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80" id="tab-btn-dishes" onclick="switchStoresTab('dishes')">
          <i class="fa-solid fa-utensils pms-text-11px"></i> Menu Dishes &amp; Plate Stock ({{ $totalItemsCount }})
        </button>
        <button type="button" class="stores-tab-btn d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 pms-text-xs fw-semibold pms-text-slate-600 bg-white border pms-border-slate-200-80 pms-hover-bg-slate-50 pms-transition-all pms-cursor-pointer text-nowrap" id="tab-btn-raw" onclick="switchStoresTab('raw')">
          <i class="fa-solid fa-cubes pms-text-11px"></i> Raw Materials Stock ({{ $totalRawCount }})
        </button>
        <button type="button" class="stores-tab-btn d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 pms-text-xs fw-semibold pms-text-slate-600 bg-white border pms-border-slate-200-80 pms-hover-bg-slate-50 pms-transition-all pms-cursor-pointer text-nowrap" id="tab-btn-categories" onclick="switchStoresTab('categories')">
          <i class="fa-solid fa-layer-group pms-text-11px"></i> Menu Categories ({{ $totalMenusCount }})
        </button>
        <button type="button" class="stores-tab-btn d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 pms-text-xs fw-semibold pms-text-slate-600 bg-white border pms-border-slate-200-80 pms-hover-bg-slate-50 pms-transition-all pms-cursor-pointer text-nowrap" id="tab-btn-movements" onclick="switchStoresTab('movements')">
          <i class="fa-solid fa-clock-rotate-left pms-text-11px"></i> Kitchen Stock Movements
        </button>
      </div>
    </div>

    <!-- ========================================== -->
    <!-- TAB 1: MENU DISHES & PLATE STOCK (DEFAULT) -->
    <!-- ========================================== -->
    <div id="tab-pane-dishes">
      <style>
        .store-split-wrap { display: flex; flex-direction: column; }
        .store-cat-sidebar { width: 100%; border-bottom: 1px solid #e2e8f0; background: #f8fafc; padding: 12px; }
        .store-cat-list { display: flex; flex-direction: row; flex-wrap: nowrap; overflow-x: auto; gap: 6px; padding-bottom: 2px; }
        .store-cat-list > a { flex-shrink: 0; }
        .store-menu-main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .store-grid-table th, .store-grid-table td { border: 1px solid #e2e8f0; }
        @media (min-width: 1024px) {
          .store-split-wrap { flex-direction: row; align-items: stretch; }
          .store-cat-sidebar { width: 250px; flex-shrink: 0; border-bottom: none; border-right: 1px solid #e2e8f0; padding: 14px; }
          .store-cat-list { flex-direction: column; overflow-x: visible; gap: 4px; }
        }
      </style>

      <div class="store-split-wrap">
        <!-- LEFT SIDEBAR: MENU CATEGORIES -->
        <aside class="store-cat-sidebar">
          <div class="d-flex align-items-center justify-content-between pms-mb-2-5 px-1">
            <span class="pms-text-11px fw-bold text-uppercase pms-tracking-wider pms-text-slate-500">Menu Categories</span>
            <a href="{{ route('stores.categories.create') }}" class="pms-text-11px fw-bold pms-text-emerald-700 pms-hover-text-emerald-800">+ New</a>
          </div>
          <div class="store-cat-list">
            <a href="{{ route('stores.index', array_filter(['stock_status' => request('stock_status'), 'search' => request('search')])) }}"
               class="d-flex align-items-center justify-content-between pms-px-3 py-2 rounded-3 pms-text-xs fw-bold pms-transition-all {{ !request('category') ? 'pms-bg-emerald-600 text-white shadow-sm' : 'pms-text-slate-700 pms-hover-bg-white' }}">
              <span class="d-flex align-items-center gap-2 text-truncate"><i class="fa-solid fa-border-all pms-text-11px"></i> All Menus</span>
              <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px font-monospace {{ !request('category') ? 'pms-bg-white-20 text-white' : 'pms-bg-slate-200-80 pms-text-slate-600' }}">{{ $totalItemsCount }}</span>
            </a>
            @foreach($categories as $cat)
              @php $isActiveCat = (request('category') == $cat->name); @endphp
              <a href="{{ route('stores.index', array_filter(['category' => $cat->name, 'stock_status' => request('stock_status'), 'search' => request('search')])) }}"
                 class="d-flex align-items-center justify-content-between pms-px-3 py-2 rounded-3 pms-text-xs pms-transition-all {{ $isActiveCat ? 'pms-bg-emerald-600 text-white fw-bold shadow-sm' : 'pms-text-slate-700 fw-semibold pms-hover-bg-white' }}">
                <span class="text-truncate pe-2">{{ $cat->name }}</span>
                <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px font-monospace flex-shrink-0 {{ $isActiveCat ? 'pms-bg-white-20 text-white' : 'pms-bg-slate-200-80 pms-text-slate-600' }}">{{ $cat->pos_items_count }}</span>
              </a>
            @endforeach
          </div>
        </aside>

        <!-- RIGHT SIDE: SEARCH/FILTER + DISHES TABLE -->
        <div class="store-menu-main">
          <!-- Filter & Search Ribbon -->
          <div class="pms-px-5 pms-py-3-5 border-bottom pms-border-slate-200-80 d-flex flex-wrap align-items-center justify-content-between pms-gap-3 bg-white">
            <div class="pms-text-xs fw-bold pms-text-slate-800 d-flex align-items-center gap-2">
              <i class="fa-solid fa-utensils pms-text-emerald-600"></i>
              <span>{{ request('category') ? request('category') : 'All Menu Dishes' }}</span>
              <span class="px-2 pms-py-0-5 rounded-pill pms-bg-slate-100 pms-text-slate-600 pms-text-10px font-monospace">{{ $items->count() }}</span>
            </div>

            <!-- Search & Status Selectors -->
            <div class="d-flex align-items-center pms-gap-2-5 flex-wrap">
              <select class="pms-h-9 pms-text-xs fw-semibold rounded-3 border pms-border-slate-200 pms-bg-slate-50-70 pms-focus-bg-white pms-focus-outline-none pms-focus-border-indigo-500 pms-px-3 pms-cursor-pointer" onchange="filterStockStatus(this.value)">
                <option value="all" {{ !request('stock_status') || request('stock_status') === 'all' ? 'selected' : '' }}>All Stock Status</option>
                <option value="optimal" {{ request('stock_status') === 'optimal' ? 'selected' : '' }}>Optimal Stock</option>
                <option value="low_stock" {{ request('stock_status') === 'low_stock' ? 'selected' : '' }}>Low Stock Alert</option>
                <option value="out_of_stock" {{ request('stock_status') === 'out_of_stock' ? 'selected' : '' }}>Out of Stock</option>
              </select>

              <form action="{{ route('stores.index') }}" method="GET" class="d-flex align-items-center pms-gap-1-5">
                @if(request('category'))
                  <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                @if(request('stock_status'))
                  <input type="hidden" name="stock_status" value="{{ request('stock_status') }}">
                @endif
                <div class="position-relative">
                  <input type="text" name="search" placeholder="Search dish, ingredient..." value="{{ request('search') }}" class="pms-h-9 pms-pl-3 pms-pr-8 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 pms-bg-slate-50-70 pms-focus-bg-white pms-focus-outline-none pms-focus-border-indigo-500 pms-w-52">
                  <button type="submit" class="position-absolute pms-right-2-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-hover-text-slate-700 pms-cursor-pointer pms-text-xs"><i class="fa-solid fa-search"></i></button>
                </div>
              </form>
            </div>
          </div>

          <!-- Dishes Table (No Emoji Column, With SL Index & Cell Borders) -->
          <div class="overflow-x-auto pms-p-3 pms-sm-p-4">
            <table class="w-100 text-start pms-border-collapse pms-text-xs store-grid-table">
              <thead>
                <tr class="pms-bg-slate-100-80 pms-text-slate-600 text-uppercase pms-tracking-wider pms-text-11px fw-bold">
                  <th class="pms-px-3 pms-py-2-5 text-center pms-w-12">SL</th>
                  <th class="pms-px-3-5 pms-py-2-5">Food Dish / Item</th>
                  <th class="pms-px-3-5 pms-py-2-5">Menu Category</th>
                  <th class="pms-px-3-5 pms-py-2-5">Price</th>
                  <th class="pms-px-3-5 pms-py-2-5">Ingredient &amp; Recipe Yield</th>
                  <th class="pms-px-3-5 pms-py-2-5">Raw Kitchen Stock</th>
                  <th class="pms-px-3-5 pms-py-2-5">Available Plates ("Kota Plate Hobe")</th>
                  <th class="pms-px-3-5 pms-py-2-5 text-center">Status</th>
                  <th class="pms-px-3-5 pms-py-2-5 text-end pms-w-40">Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse($items as $dish)
                  @php
                    $plates = $dish->available_plates;
                    $isLow = ($plates <= ($dish->min_alert_plates ?: 10) && $plates > 0);
                    $isOut = ($plates <= 0);
                  @endphp
                  <tr class="pms-hover-bg-slate-50-90 pms-transition-colors">
                    <td class="pms-px-3 pms-py-3 text-center font-monospace fw-bold pms-text-slate-400">{{ $loop->iteration }}</td>
                    <td class="pms-px-3-5 pms-py-3">
                      <strong class="pms-text-slate-900 pms-text-xs d-block">{{ $dish->name }}</strong>
                      @if($dish->code)
                        <span class="font-monospace pms-text-10px pms-text-cyan-600 d-block pms-mt-0-5">{{ $dish->code }}</span>
                      @endif
                    </td>
                <td class="pms-px-3-5 pms-py-3 text-nowrap">
                  <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80">{{ $dish->category }}</span>
                </td>
                <td class="pms-px-3-5 pms-py-3 text-nowrap">
                  <span class="font-monospace fw-bold pms-text-xs pms-text-slate-900">₹ {{ number_format($dish->price, 2) }}</span>
                  @if($dish->last_purchase_price)
                    <span class="pms-text-10px pms-text-slate-400 d-block pms-mt-0-5" title="Last Inward Cost">Last: ₹{{ number_format($dish->last_purchase_price, 2) }}</span>
                  @endif
                </td>
                <td class="pms-px-3-5 pms-py-3">
                  <div class="pms-bg-slate-50-70 border pms-border-slate-200-80 rounded-2 p-2 pms-max-w-260px pms-space-y-1">
                    @if($dish->ingredients && $dish->ingredients->isNotEmpty())
                      @foreach($dish->ingredients as $ing)
                        <div class="pms-text-11px pms-text-slate-700 d-flex align-items-center justify-content-between gap-2">
                          <span class="fw-bold pms-text-slate-800 text-truncate"><i class="fa-solid fa-mortar-pestle pms-text-emerald-600 pms-text-9px me-1"></i>{{ $ing->storeItem?->name ?? 'Raw' }}</span>
                          <span class="font-monospace fw-bold pms-text-indigo-700 flex-shrink-0">{{ $ing->quantity_per_plate + 0 }} {{ $ing->unit }}/plate</span>
                        </div>
                      @endforeach
                    @else
                      <div class="fw-bold pms-text-slate-800 d-flex align-items-center pms-gap-1-5 text-truncate">
                        <i class="fa-solid fa-mortar-pestle pms-text-emerald-600 pms-text-10px"></i> {{ $dish->ingredient_name ?: 'Not configured' }}
                      </div>
                      <div class="pms-text-10px pms-text-slate-500 pms-mt-0-5">
                        Per Plate: <strong class="pms-text-slate-800">{{ $dish->per_plate_qty + 0 }} {{ $dish->per_plate_unit }}</strong> / serving
                      </div>
                    @endif
                  </div>
                </td>
                <td class="pms-px-3-5 pms-py-3 font-monospace fw-bold pms-text-xs pms-text-slate-700">
                  @if($dish->ingredients && $dish->ingredients->isNotEmpty())
                    @foreach($dish->ingredients as $ing)
                      <div class="text-nowrap">{{ ($ing->storeItem?->current_stock ?? 0) + 0 }} {{ $ing->storeItem?->unit }}</div>
                    @endforeach
                  @else
                    {{ $dish->raw_stock_qty + 0 }} {{ $dish->raw_stock_unit }}
                  @endif
                </td>
                <td class="pms-px-3-5 pms-py-3">
                  <div>
                    @if($isOut)
                      <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-80">
                        <i class="fa-solid fa-circle-xmark pms-text-9px"></i> 0 Plates (Sold Out)
                      </span>
                    @elseif($isLow)
                      <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200-80">
                        <i class="fa-solid fa-triangle-exclamation pms-text-9px"></i> Low: {{ $plates }} Plates
                      </span>
                    @else
                      <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">
                        <i class="fa-solid fa-circle-check pms-text-9px"></i> {{ $plates }} Plates Ready
                      </span>
                    @endif
                  </div>
                  <span class="pms-text-10px pms-text-slate-400 d-block mt-1">Min Alert: {{ $dish->min_alert_plates ?: 10 }} plates</span>
                </td>
                <td class="pms-px-3-5 pms-py-3 text-center">
                  @if($dish->status === 'Active' && !$isOut)
                    <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">Active</span>
                  @else
                    <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-80">Out of Stock</span>
                  @endif
                </td>
                <td class="pms-px-3-5 pms-py-3 text-end">
                  @php $firstRawId = $dish->ingredients->first()?->store_item_id; @endphp
                  <div class="d-inline-flex align-items-center gap-1 justify-content-end">
                    <a href="{{ route('stores.inward.page', $firstRawId ? ['raw_id' => $firstRawId] : []) }}" class="d-inline-flex align-items-center gap-1 pms-h-7 px-2 pms-text-11px fw-bold pms-text-emerald-700 pms-bg-emerald-50 pms-hover-bg-emerald-100 border pms-border-emerald-200-80 rounded-2 pms-transition-all" title="Inward Raw Stock">
                      <i class="fa-solid fa-plus pms-text-10px"></i> Inward
                    </a>
                    <a href="{{ route('stores.items.edit', $dish->id) }}" class="pms-w-7 pms-h-7 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-600 d-flex align-items-center justify-content-center pms-transition-all" title="Edit Dish & Recipe">
                      <i class="fa-solid fa-pen pms-text-xs"></i>
                    </a>
                    <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-bg-rose-50 pms-hover-bg-rose-100 pms-text-rose-600 d-flex align-items-center justify-content-center pms-transition-all pms-cursor-pointer" onclick="deleteFoodItem({{ $dish->id }}, '{{ addslashes($dish->name) }}')" title="Delete Dish">
                      <i class="fa-solid fa-trash pms-text-xs"></i>
                    </button>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="9" class="text-center pms-text-slate-400 py-5 pms-text-xs">
                  <i class="fa-solid fa-utensils pms-text-4xl pms-mb-3 pms-text-slate-300 d-block"></i>
                  No dishes found in this menu category. Click <strong>"+ Add Food Item"</strong> to create one.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
        </div>
      </div>
    </div>

    <!-- ========================================== -->
    <!-- TAB 1B: RAW MATERIALS STOCK                -->
    <!-- ========================================== -->
    <div id="tab-pane-raw" class="d-none">
      <div class="px-4 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
          <h4 class="pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-900">Raw Kitchen Materials Stock</h4>
          <p class="pms-text-xs pms-text-slate-500 fw-medium pms-mt-0-5">Live raw material balances. Deducted automatically when POS orders are placed/settled.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
          <a href="{{ route('stores.raw.create') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-8 pms-px-3 pms-text-xs fw-bold pms-text-indigo-700 pms-bg-indigo-50 pms-hover-bg-indigo-100 border pms-border-indigo-200 rounded-3">
            <i class="fa-solid fa-plus"></i> Add Raw Material
          </a>
          <a href="{{ route('stores.inward.page') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-8 pms-px-3-5 pms-text-xs fw-bold text-white pms-bg-amber-600 pms-hover-bg-amber-700 rounded-3 shadow-sm">
            <i class="fa-solid fa-truck-ramp-box"></i> + Inward Stock
          </a>
        </div>
      </div>

      <div class="overflow-x-auto pms-p-3 pms-sm-p-4">
        <table class="w-100 text-start pms-border-collapse pms-text-xs store-grid-table">
          <thead>
            <tr class="pms-bg-slate-100-80 pms-text-slate-600 text-uppercase pms-tracking-wider pms-text-11px fw-bold">
              <th class="pms-px-3-5 pms-py-2-5">SKU</th>
              <th class="pms-px-3-5 pms-py-2-5">Raw Material</th>
              <th class="pms-px-3-5 pms-py-2-5">Current Stock</th>
              <th class="pms-px-3-5 pms-py-2-5">Min Threshold</th>
              <th class="pms-px-3-5 pms-py-2-5">Used In Dishes</th>
              <th class="pms-px-3-5 pms-py-2-5 text-center">Status</th>
              <th class="pms-px-3-5 pms-py-2-5 text-end text-nowrap">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($rawMaterials as $rm)
              <tr class="pms-hover-bg-slate-50-80">
                <td class="pms-px-3-5 pms-py-2-5 font-monospace pms-text-11px pms-text-slate-500 text-nowrap">{{ $rm->sku }}</td>
                <td class="pms-px-3-5 pms-py-2-5 fw-bold pms-text-slate-900">{{ $rm->name }}</td>
                <td class="pms-px-3-5 pms-py-2-5 font-monospace fw-bolder pms-text-slate-900 text-nowrap">{{ ($rm->current_stock + 0) }} {{ $rm->unit }}</td>
                <td class="pms-px-3-5 pms-py-2-5 font-monospace pms-text-slate-500 text-nowrap">{{ ($rm->min_threshold + 0) }} {{ $rm->unit }}</td>
                <td class="pms-px-3-5 pms-py-2-5 text-nowrap"><span class="px-2 pms-py-0-5 rounded-pill pms-bg-indigo-50 pms-text-indigo-700 pms-text-10px fw-bold">{{ $rm->recipes_count }} Dish(es)</span></td>
                <td class="pms-px-3-5 pms-py-2-5 text-center text-nowrap">
                  <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold {{ $rm->current_stock <= 0 ? 'pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200' : ($rm->current_stock <= $rm->min_threshold ? 'pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200' : 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200') }}">
                    {{ $rm->stock_status }}
                  </span>
                </td>
                <td class="pms-px-3-5 pms-py-2-5 text-end text-nowrap">
                  <div class="d-inline-flex align-items-center gap-1 justify-content-end">
                    <a href="{{ route('stores.inward.page', ['raw_id' => $rm->id]) }}" class="d-inline-flex align-items-center gap-1 pms-h-7 pms-px-2-5 pms-text-11px fw-bold pms-text-emerald-700 pms-bg-emerald-50 pms-hover-bg-emerald-100 border pms-border-emerald-200 rounded-2">
                      <i class="fa-solid fa-plus pms-text-10px"></i> Inward
                    </a>
                    <a href="{{ route('stores.raw.edit', $rm->id) }}" class="pms-w-7 pms-h-7 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-600 d-inline-flex align-items-center justify-content-center pms-transition-all" title="Edit Raw Material">
                      <i class="fa-solid fa-pen pms-text-xs"></i>
                    </a>
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="7" class="text-center pms-py-10 pms-text-slate-400">No raw materials registered yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <!-- ========================================== -->
    <!-- TAB 2: MENU CATEGORIES                     -->
    <!-- ========================================== -->
    <div id="tab-pane-categories" class="d-none">
      <div class="px-4 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 d-flex align-items-center justify-content-between">
        <div>
          <h4 class="pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-900">Menu Sections</h4>
          <p class="pms-text-xs pms-text-slate-500 fw-medium pms-mt-0-5">Categories appear as tabs in the POS terminal for ordering.</p>
        </div>
        <a href="{{ route('stores.categories.create') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-8 pms-px-3-5 pms-text-xs fw-bold text-white pms-bg-cyan-600 pms-hover-bg-cyan-700 rounded-3 pms-transition-all shadow-sm">
          <i class="fa-solid fa-circle-plus"></i> + Create New Menu
        </a>
      </div>

      <div class="overflow-x-auto">
        <table class="w-100 text-start pms-border-collapse pms-text-xs">
          <thead>
            <tr class="pms-bg-slate-50-80 pms-text-slate-500 text-uppercase pms-tracking-wider pms-text-11px fw-bold border-bottom pms-border-slate-200-80">
              <th class="pms-px-3-5 pms-py-3 pms-w-28">Code</th>
              <th class="pms-px-3-5 pms-py-3">Menu Name</th>
              <th class="pms-px-3-5 pms-py-3">Total Dishes Inside</th>
              <th class="pms-px-3-5 pms-py-3">Description</th>
              <th class="pms-px-3-5 pms-py-3 text-center">Status</th>
              <th class="pms-px-3-5 pms-py-3 text-end pms-w-36">Actions</th>
            </tr>
          </thead>
          <tbody class="pms-divide-y pms-divide-slate-100">
            @forelse($categories as $cat)
              <tr class="pms-hover-bg-slate-50-80 pms-transition-colors">
                <td class="pms-px-3-5 pms-py-3 font-monospace fw-bold pms-text-cyan-700">
                  {{ $cat->code ?: 'CAT-' . $cat->id }}
                </td>
                <td class="pms-px-3-5 pms-py-3">
                  <strong class="pms-text-slate-900 pms-text-xs">{{ $cat->name }}</strong>
                </td>
                <td class="pms-px-3-5 pms-py-3">
                  <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80">{{ $cat->pos_items_count }} Dishes</span>
                </td>
                <td class="pms-px-3-5 pms-py-3 pms-text-slate-500">
                  {{ $cat->description ?: 'No description' }}
                </td>
                <td class="pms-px-3-5 pms-py-3 text-center">
                  <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold {{ $cat->status === 'Active' ? 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80' : 'pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-80' }}">{{ $cat->status }}</span>
                </td>
                <td class="pms-px-3-5 pms-py-3 text-end">
                  <div class="d-inline-flex align-items-center pms-gap-1-5 justify-content-end">
                    <a href="{{ route('stores.categories.edit', $cat->id) }}" class="pms-w-7 pms-h-7 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-600 d-flex align-items-center justify-content-center pms-transition-all" title="Edit Menu Category">
                      <i class="fa-solid fa-pen pms-text-xs"></i>
                    </a>
                    <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-bg-rose-50 pms-hover-bg-rose-100 pms-text-rose-600 d-flex align-items-center justify-content-center pms-transition-all pms-cursor-pointer" onclick="deleteMenuCategory({{ $cat->id }}, '{{ addslashes($cat->name) }}')" title="Delete Menu Category">
                      <i class="fa-solid fa-trash pms-text-xs"></i>
                    </button>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="text-center pms-text-slate-400 pms-py-10 pms-text-xs">
                  No menus created yet.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <!-- ========================================== -->
    <!-- TAB 3: STOCK MOVEMENTS LOG                 -->
    <!-- ========================================== -->
    <div id="tab-pane-movements" class="d-none">
      <div class="px-4 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80">
        <h4 class="pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-900">Kitchen Inventory Audit Trail</h4>
        <p class="pms-text-xs pms-text-slate-500 fw-medium pms-mt-0-5">Live records of inward receiving and automatic POS order plate deductions.</p>
      </div>

      <div class="overflow-x-auto">
        <table class="w-100 text-start pms-border-collapse pms-text-xs">
          <thead>
            <tr class="pms-bg-slate-50-80 pms-text-slate-500 text-uppercase pms-tracking-wider pms-text-11px fw-bold border-bottom pms-border-slate-200-80">
              <th class="pms-px-3-5 pms-py-3">Date &amp; Time</th>
              <th class="pms-px-3-5 pms-py-3">Type</th>
              <th class="pms-px-3-5 pms-py-3">Dish / Provision</th>
              <th class="pms-px-3-5 pms-py-3">Quantity / Plates</th>
              <th class="pms-px-3-5 pms-py-3">Stock Before &rarr; After</th>
              <th class="pms-px-3-5 pms-py-3">Reference No</th>
              <th class="pms-px-3-5 pms-py-3">Performed By / Remarks</th>
            </tr>
          </thead>
          <tbody class="pms-divide-y pms-divide-slate-100">
            @forelse($movements as $mov)
              <tr class="pms-hover-bg-slate-50-80 pms-transition-colors">
                <td class="pms-px-3-5 pms-py-3 font-monospace pms-text-slate-500 pms-text-xs">
                  {{ $mov->created_at->format('d M Y, h:i A') }}
                </td>
                <td class="pms-px-3-5 pms-py-3">
                  @if($mov->type === 'IN')
                    <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80"><i class="fa-solid fa-arrow-down pms-text-9px"></i> INWARD (+)</span>
                  @else
                    <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-80"><i class="fa-solid fa-arrow-up pms-text-9px"></i> POS SALE (-)</span>
                  @endif
                </td>
                <td class="pms-px-3-5 pms-py-3">
                  @if($mov->store_item_id && $mov->storeItem)
                    <strong class="pms-text-slate-800 pms-text-xs">{{ $mov->storeItem->name }}</strong>
                    <span class="d-block pms-text-10px pms-text-amber-700 fw-semibold">Raw Material</span>
                  @else
                    <strong class="pms-text-slate-800 pms-text-xs">{{ $mov->posItem?->name ?? 'Dish' }}</strong>
                  @endif
                </td>
                <td class="pms-px-3-5 pms-py-3 font-monospace fw-bold pms-text-xs {{ $mov->type === 'IN' ? 'pms-text-emerald-600' : 'pms-text-rose-600' }}">
                  {{ $mov->type === 'IN' ? '+' : '-' }}{{ ($mov->quantity + 0) }} {{ ($mov->store_item_id && $mov->storeItem) ? $mov->storeItem->unit : 'Plates' }}
                  @if($mov->total_cost > 0)
                    <span class="pms-text-10px pms-text-cyan-600 d-block fw-bold">Cost: ₹{{ number_format($mov->total_cost, 2) }}</span>
                  @endif
                </td>
                <td class="pms-px-3-5 pms-py-3 font-monospace pms-text-slate-500 pms-text-xs">
                  {{ $mov->stock_before }} &rarr; <strong class="pms-text-slate-800 fw-bold">{{ $mov->stock_after }}</strong>
                </td>
                <td class="pms-px-3-5 pms-py-3 font-monospace pms-text-xs pms-text-cyan-600 fw-bold">
                  {{ $mov->reference_no }}
                </td>
                <td class="pms-px-3-5 pms-py-3 pms-text-slate-600">
                  {{ $mov->remarks }}
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="text-center pms-text-slate-400 pms-py-10 pms-text-xs">
                  No stock movements recorded yet.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

  </div>
  </div>
</main>

<!-- ======================================================== -->
<!-- MODAL 1: ADD / EDIT FOOD ITEM WITH INGREDIENT & YIELD    -->
<!-- ======================================================== -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="modal-food-item">
  <div class="bg-white w-100 pms-max-w-2xl rounded-4 shadow-lg border pms-border-slate-200 overflow-hidden d-flex flex-column pms-max-h-90vh">
    <div class="pms-bg-slate-50-80 px-4 py-3 border-bottom pms-border-slate-200-80 d-flex align-items-center justify-content-between">
      <h3 id="modal-item-title" class="pms-text-sm fw-bold pms-text-slate-900 d-flex align-items-center gap-2">
        <i class="fa-solid fa-circle-plus pms-text-emerald-600"></i> Add Food Dish &amp; Ingredient Recipe
      </h3>
      <button type="button" onclick="closeFoodItemModal()" class="pms-w-7 pms-h-7 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-600 d-flex align-items-center justify-content-center pms-text-base pms-cursor-pointer pms-transition-colors">&times;</button>
    </div>
    <div class="p-4 overflow-y-auto pms-flex-1">
      <form id="form-food-item" onsubmit="submitFoodItem(event)" class="pms-space-y-4">
        <input type="hidden" id="item-id">

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-3 pms-gap-3">
          <div class="pms-sm-col-span-2">
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Dish Name *</label>
            <input type="text" id="item-name" class="pms-h-9-5 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" required placeholder="e.g. Mughlai Butter Chicken">
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Emoji Icon</label>
            <input type="text" id="item-emoji" class="pms-h-9-5 pms-px-3 pms-text-base text-center rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" placeholder="🍗" value="🍽️">
          </div>
        </div>

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-3 pms-gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Menu Category *</label>
            <select id="item-category" class="pms-h-9-5 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100 pms-cursor-pointer" required>
              <option value="" disabled selected>-- Select Category --</option>
              @foreach($categories as $c)
                <option value="{{ $c->name }}">{{ $c->name }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Selling Price (₹) *</label>
            <input type="number" id="item-price" class="pms-h-9-5 pms-px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" required min="0" step="any" placeholder="450">
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Dish Code / SKU</label>
            <input type="text" id="item-code" class="pms-h-9-5 pms-px-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" placeholder="MC-01">
          </div>
        </div>

        <!-- Recipe & Plate Yield Configuration Box -->
        <div class="pms-bg-slate-50-70 border pms-border-slate-200-80 rounded-4 p-3 pms-space-y-3">
          <div class="pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-800 d-flex align-items-center gap-2 pb-2 border-bottom pms-border-slate-200-60">
            <i class="fa-solid fa-mortar-pestle pms-text-emerald-600"></i> Ingredient Recipe &amp; Plate Yield ("Kota Plate Hobe")
          </div>

          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Main Ingredient Name *</label>
            <input type="text" id="item-ingredient-name" class="pms-h-9-5 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" required placeholder="e.g. Boneless Chicken, Fresh Paneer, Basmati Rice">
          </div>

          <div class="bs-grid pms-grid-cols-2 pms-gap-3">
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Raw Stock in Kitchen *</label>
              <input type="number" id="item-raw-qty" class="pms-h-9-5 pms-px-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" required min="0" step="any" placeholder="20" oninput="autoCalculatePlates()">
            </div>
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Raw Stock Unit *</label>
              <select id="item-raw-unit" class="pms-h-9-5 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100 pms-cursor-pointer" required onchange="autoCalculatePlates()">
                <option value="Kg" selected>Kg</option>
                <option value="Liters">Liters</option>
                <option value="Pcs">Pcs</option>
                <option value="Bottles">Bottles</option>
                <option value="Packets">Packets</option>
              </select>
            </div>
          </div>

          <div class="bs-grid pms-grid-cols-2 pms-gap-3">
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Per Plate Requirement *</label>
              <input type="number" id="item-per-plate-qty" class="pms-h-9-5 pms-px-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" required min="0.001" step="any" placeholder="250" oninput="autoCalculatePlates()">
            </div>
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Per Plate Unit *</label>
              <select id="item-per-plate-unit" class="pms-h-9-5 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100 pms-cursor-pointer" required onchange="autoCalculatePlates()">
                <option value="gm" selected>gm</option>
                <option value="ml">ml</option>
                <option value="pcs">pcs</option>
                <option value="scoops">scoops</option>
                <option value="slices">slices</option>
              </select>
            </div>
          </div>

          <div class="bs-grid pms-grid-cols-2 pms-gap-3 pms-pt-3 border-top pms-border-slate-200-80">
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-emerald-700 text-uppercase pms-tracking-wider mb-1">Available Plates (Stock for POS) *</label>
              <input type="number" id="item-available-plates" class="pms-h-9-5 pms-px-3 pms-text-sm fw-bolder font-monospace pms-text-emerald-700 rounded-3 border pms-border-emerald-300 pms-bg-emerald-50-50 pms-focus-outline-none pms-focus-border-emerald-500 w-100" required min="0" step="1" placeholder="80">
              <span id="plate-calc-hint" class="pms-text-10px pms-text-slate-500 d-block mt-1">Auto-calculated from raw stock</span>
            </div>
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Low Stock Alert Below *</label>
              <input type="number" id="item-min-alert" class="pms-h-9-5 pms-px-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" required min="0" step="1" value="10" placeholder="10">
            </div>
          </div>
        </div>

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Description (Optional)</label>
          <textarea id="item-desc" class="pms-p-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" rows="2" placeholder="Brief preparation notes..."></textarea>
        </div>

        <div class="d-flex justify-content-end align-items-center gap-2 pt-2 border-top pms-border-slate-200">
          <button type="button" class="d-inline-flex align-items-center pms-h-9 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" onclick="closeFoodItemModal()">Cancel</button>
          <button type="submit" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" id="btn-save-item"><i class="fa-solid fa-save"></i> Save Food Item</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ======================================================== -->
<!-- MODAL 2: CREATE / EDIT MENU CATEGORY                     -->
<!-- ======================================================== -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="modal-menu-category">
  <div class="bg-white w-100 pms-max-w-md rounded-4 shadow-lg border pms-border-slate-200 overflow-hidden d-flex flex-column">
    <div class="pms-bg-slate-50-80 px-4 py-3 border-bottom pms-border-slate-200-80 d-flex align-items-center justify-content-between">
      <h3 id="modal-cat-title" class="pms-text-sm fw-bold pms-text-slate-900 d-flex align-items-center gap-2">
        <i class="fa-solid fa-folder-plus pms-text-cyan-600"></i> Create Menu Category
      </h3>
      <button type="button" onclick="closeMenuCategoryModal()" class="pms-w-7 pms-h-7 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-600 d-flex align-items-center justify-content-center pms-text-base pms-cursor-pointer pms-transition-colors">&times;</button>
    </div>
    <div class="p-4">
      <form id="form-menu-category" onsubmit="submitMenuCategory(event)" class="pms-space-y-4">
        <input type="hidden" id="cat-id">

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Menu Name *</label>
          <input type="text" id="cat-name" class="pms-h-9-5 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" required placeholder="e.g. Biryani &amp; Rice, Tandoori Breads, Soups">
        </div>

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Short Code (Optional)</label>
          <input type="text" id="cat-code" class="pms-h-9-5 pms-px-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" placeholder="e.g. BIR, BREAD, SOUP">
        </div>

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Description (Optional)</label>
          <textarea id="cat-desc" class="pms-p-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" rows="2" placeholder="Brief notes about this menu section..."></textarea>
        </div>

        <div class="d-flex justify-content-end align-items-center gap-2 pms-pt-3 border-top pms-border-slate-200">
          <button type="button" class="d-inline-flex align-items-center pms-h-9 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" onclick="closeMenuCategoryModal()">Cancel</button>
          <button type="submit" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer"><i class="fa-solid fa-save"></i> Save Menu</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ======================================================== -->
<!-- MODAL 3: INWARD STOCK RECEIVING ("ITEM DUKLO")           -->
<!-- ======================================================== -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="modal-inward">
  <div class="bg-white w-100 pms-max-w-lg rounded-4 shadow-lg border pms-border-slate-200 overflow-hidden d-flex flex-column">
    <div class="pms-bg-slate-50-80 px-4 py-3 border-bottom pms-border-slate-200-80 d-flex align-items-center justify-content-between">
      <h3 class="pms-text-sm fw-bold pms-text-slate-900 d-flex align-items-center gap-2">
        <i class="fa-solid fa-truck-ramp-box pms-text-amber-600"></i> Inward Stock Receiving ("Item Duklo")
      </h3>
      <button type="button" onclick="closeInwardModal()" class="pms-w-7 pms-h-7 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-600 d-flex align-items-center justify-content-center pms-text-base pms-cursor-pointer pms-transition-colors">&times;</button>
    </div>
    <div class="p-4">
      <form id="form-inward" onsubmit="submitInwardStock(event)" class="pms-space-y-4">
        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Select Dish / Food Item *</label>
          <select id="inward-item-id" class="pms-h-9-5 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100 pms-cursor-pointer" required onchange="onInwardDishSelected()">
            <option value="">-- Choose Food Dish --</option>
            @foreach($items as $dish)
              <option value="{{ $dish->id }}" 
                      data-name="{{ $dish->name }}" 
                      data-ing="{{ $dish->ingredient_name }}" 
                      data-rawunit="{{ $dish->raw_stock_unit }}" 
                      data-perplate="{{ $dish->per_plate_qty }}" 
                      data-plateunit="{{ $dish->per_plate_unit }}">
                {{ $dish->emoji }} {{ $dish->name }} ({{ $dish->ingredient_name ?: 'No ingredient' }} - Current: {{ $dish->available_plates }} plates)
              </option>
            @endforeach
          </select>
        </div>

        <div class="pms-bg-slate-50-70 border pms-border-slate-200-80 rounded-4 p-3 pms-space-y-3">
          <div class="bs-grid pms-grid-cols-2 pms-gap-3">
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1" id="lbl-inward-raw">Raw Inward Quantity *</label>
              <input type="number" id="inward-raw-qty" class="pms-h-9-5 pms-px-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" min="0" step="any" placeholder="e.g. 10" oninput="calculateInwardPlates()">
            </div>
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-emerald-700 text-uppercase pms-tracking-wider mb-1">Plates Added (+ Plates) *</label>
              <input type="number" id="inward-plates" class="pms-h-9-5 pms-px-3 pms-text-sm fw-bolder font-monospace pms-text-emerald-700 rounded-3 border pms-border-emerald-300 pms-bg-emerald-50-50 pms-focus-outline-none pms-focus-border-emerald-500 w-100" required min="1" step="1" placeholder="e.g. 40">
            </div>
          </div>

          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">
              Purchase Price (₹) <span class="pms-text-10px pms-text-slate-400 fw-normal">(Optional - item expense)</span>
            </label>
            <div class="position-relative">
              <span class="position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 fw-bold pms-text-slate-400 pms-text-xs">₹</span>
              <input type="number" id="inward-purchase-price" class="pms-h-9-5 pms-pl-7 pms-pr-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" min="0" step="any" placeholder="e.g. 240 (Optional)" oninput="calculateInwardPlates()">
            </div>
          </div>

          <span id="inward-yield-calc" class="pms-text-11px pms-text-slate-500 d-block pt-1">Select a dish to see recipe yield.</span>
        </div>

        <div class="bs-grid pms-grid-cols-2 pms-gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Vendor / Supplier Name</label>
            <input type="text" id="inward-vendor" class="pms-h-9-5 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" placeholder="e.g. Fresh Chicken Mart">
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Invoice / Challan No</label>
            <input type="text" id="inward-invoice" class="pms-h-9-5 pms-px-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" placeholder="INV-2026-901">
          </div>
        </div>

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Remarks (Optional)</label>
          <input type="text" id="inward-remarks" class="pms-h-9-5 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" placeholder="Morning delivery fresh stock received...">
        </div>

        <div class="d-flex justify-content-end align-items-center gap-2 pms-pt-3 border-top pms-border-slate-200">
          <button type="button" class="d-inline-flex align-items-center pms-h-9 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" onclick="closeInwardModal()">Cancel</button>
          <button type="submit" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer"><i class="fa-solid fa-check"></i> Replenish Stock</button>
        </div>
      </form>
    </div>
  </div>
</div>

@endsection

@push('scripts')
<script>
  // ==========================================
  // TAB SWITCHING LOGIC
  // ==========================================
  function switchStoresTab(tabKey) {
    const tabs = [
      { key: 'dishes', btn: document.getElementById('tab-btn-dishes'), pane: document.getElementById('tab-pane-dishes') },
      { key: 'raw', btn: document.getElementById('tab-btn-raw'), pane: document.getElementById('tab-pane-raw') },
      { key: 'categories', btn: document.getElementById('tab-btn-categories'), pane: document.getElementById('tab-pane-categories') },
      { key: 'movements', btn: document.getElementById('tab-btn-movements'), pane: document.getElementById('tab-pane-movements') }
    ];

    tabs.forEach(t => {
      if (!t.btn || !t.pane) return;
      const isActive = (t.key === tabKey);
      if (isActive) {
        t.pane.classList.remove('d-none');
        t.btn.className = 'stores-tab-btn d-inline-flex align-items-center gap-2 pms-px-3 py-2 rounded-3 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer text-nowrap pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80 shadow-sm';
      } else {
        t.pane.classList.add('d-none');
        t.btn.className = 'stores-tab-btn d-inline-flex align-items-center gap-2 pms-px-3 py-2 rounded-3 pms-text-xs fw-semibold pms-text-slate-600 bg-white border pms-border-slate-200-80 pms-hover-bg-slate-50 pms-transition-all pms-cursor-pointer text-nowrap shadow-sm';
      }
    });
  }

  function filterStockStatus(status) {
    const url = new URL(window.location.href);
    if (status && status !== 'all') {
      url.searchParams.set('stock_status', status);
    } else {
      url.searchParams.delete('stock_status');
    }
    window.location.href = url.toString();
  }

  // ==========================================
  // FOOD ITEM MODAL & AUTO PLATE CALCULATION
  // ==========================================
  function openFoodItemModal() {
    document.getElementById('modal-item-title').innerHTML = '<i class="fa-solid fa-plus-circle pms-text-emerald-500"></i> Add Food Dish &amp; Ingredient Recipe';
    document.getElementById('form-food-item').reset();
    document.getElementById('item-id').value = '';
    document.getElementById('item-emoji').value = '🍽️';
    document.getElementById('item-min-alert').value = '10';
    document.getElementById('modal-food-item').classList.remove('d-none');
  }

  function closeFoodItemModal() {
    document.getElementById('modal-food-item').classList.add('d-none');
  }

  function autoCalculatePlates() {
    const rawQty = parseFloat(document.getElementById('item-raw-qty').value) || 0;
    const rawUnit = (document.getElementById('item-raw-unit').value || '').toLowerCase();
    const perPlateQty = parseFloat(document.getElementById('item-per-plate-qty').value) || 0;
    const perPlateUnit = (document.getElementById('item-per-plate-unit').value || '').toLowerCase();

    if (rawQty <= 0 || perPlateQty <= 0) return;

    let plates = 0;
    if ((rawUnit === 'kg' || rawUnit === 'kgs') && (perPlateUnit === 'gm' || perPlateUnit === 'g' || perPlateUnit === 'grams')) {
      plates = Math.floor((rawQty * 1000) / perPlateQty);
    } else if ((rawUnit === 'liters' || rawUnit === 'liter' || rawUnit === 'l') && (perPlateUnit === 'ml')) {
      plates = Math.floor((rawQty * 1000) / perPlateQty);
    } else {
      plates = Math.floor(rawQty / perPlateQty);
    }

    document.getElementById('item-available-plates').value = plates;
    document.getElementById('plate-calc-hint').textContent = `Yield: ${rawQty} ${rawUnit.toUpperCase()} yields ~${plates} plates (${perPlateQty} ${perPlateUnit}/plate)`;
  }

  function editFoodItem(dish) {
    document.getElementById('modal-item-title').innerHTML = '<i class="fa-solid fa-pen pms-text-cyan-500"></i> Edit Food Dish &amp; Recipe';
    document.getElementById('item-id').value = dish.id;
    document.getElementById('item-name').value = dish.name;
    document.getElementById('item-emoji').value = dish.emoji || '🍽️';
    document.getElementById('item-category').value = dish.category;
    document.getElementById('item-price').value = dish.price;
    document.getElementById('item-code').value = dish.code || '';
    document.getElementById('item-desc').value = dish.description || '';
    
    document.getElementById('item-ingredient-name').value = dish.ingredient_name || '';
    document.getElementById('item-raw-qty').value = parseFloat(dish.raw_stock_qty) || 0;
    document.getElementById('item-raw-unit').value = dish.raw_stock_unit || 'Kg';
    document.getElementById('item-per-plate-qty').value = parseFloat(dish.per_plate_qty) || 1;
    document.getElementById('item-per-plate-unit').value = dish.per_plate_unit || 'gm';
    document.getElementById('item-available-plates').value = dish.available_plates || 0;
    document.getElementById('item-min-alert').value = dish.min_alert_plates || 10;

    document.getElementById('modal-food-item').classList.remove('d-none');
  }

  async function submitFoodItem(e) {
    e.preventDefault();
    const itemId = document.getElementById('item-id').value;
    const isEdit = !!itemId;

    const payload = {
      name: document.getElementById('item-name').value.trim(),
      emoji: document.getElementById('item-emoji').value.trim() || '🍽️',
      category: document.getElementById('item-category').value,
      price: document.getElementById('item-price').value,
      code: document.getElementById('item-code').value.trim() || null,
      description: document.getElementById('item-desc').value.trim() || null,
      ingredient_name: document.getElementById('item-ingredient-name').value.trim(),
      raw_stock_qty: document.getElementById('item-raw-qty').value,
      raw_stock_unit: document.getElementById('item-raw-unit').value,
      per_plate_qty: document.getElementById('item-per-plate-qty').value,
      per_plate_unit: document.getElementById('item-per-plate-unit').value,
      available_plates: document.getElementById('item-available-plates').value,
      min_alert_plates: document.getElementById('item-min-alert').value,
      status: (parseInt(document.getElementById('item-available-plates').value) > 0) ? 'Active' : 'Out of Stock'
    };

    const url = isEdit ? `/stores/items/${itemId}` : `{{ route('stores.items.store') }}`;
    const method = isEdit ? 'PUT' : 'POST';

    try {
      const res = await fetch(url, {
        method: method,
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (data.success) {
        closeFoodItemModal();
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'success', title: 'Saved!', text: data.message, timer: 1500, showConfirmButton: false });
        }
        setTimeout(() => window.location.reload(), 1200);
      } else {
        alert(data.message || 'Error saving food item.');
      }
    } catch(err) {
      alert('Network error saving food item.');
    }
  }

  async function deleteFoodItem(id, name) {
    if (!confirm(`Are you sure you want to delete dish "${name}" from store and POS?`)) return;
    try {
      const res = await fetch(`/stores/items/${id}`, {
        method: 'DELETE',
        headers: {
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        }
      });
      const data = await res.json();
      if (data.success) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'success', title: 'Deleted', text: data.message, timer: 1500, showConfirmButton: false });
        }
        setTimeout(() => window.location.reload(), 1000);
      } else {
        alert(data.message || 'Error deleting dish.');
      }
    } catch(err) {
      alert('Network error deleting dish.');
    }
  }

  // ==========================================
  // MENU CATEGORY MODAL
  // ==========================================
  function openMenuCategoryModal() {
    document.getElementById('modal-cat-title').innerHTML = '<i class="fa-solid fa-folder-plus pms-text-cyan-500"></i> Create Menu Category';
    document.getElementById('form-menu-category').reset();
    document.getElementById('cat-id').value = '';
    document.getElementById('modal-menu-category').classList.remove('d-none');
  }

  function closeMenuCategoryModal() {
    document.getElementById('modal-menu-category').classList.add('d-none');
  }

  function editMenuCategory(cat) {
    document.getElementById('modal-cat-title').innerHTML = '<i class="fa-solid fa-pen pms-text-cyan-500"></i> Edit Menu Category';
    document.getElementById('cat-id').value = cat.id;
    document.getElementById('cat-name').value = cat.name;
    document.getElementById('cat-code').value = cat.code || '';
    document.getElementById('cat-desc').value = cat.description || '';
    document.getElementById('modal-menu-category').classList.remove('d-none');
  }

  async function submitMenuCategory(e) {
    e.preventDefault();
    const catId = document.getElementById('cat-id').value;
    const isEdit = !!catId;

    const payload = {
      name: document.getElementById('cat-name').value.trim(),
      code: document.getElementById('cat-code').value.trim() || null,
      description: document.getElementById('cat-desc').value.trim() || null,
      status: 'Active'
    };

    const url = isEdit ? `/stores/categories/${catId}` : `{{ route('stores.categories.store') }}`;
    const method = isEdit ? 'PUT' : 'POST';

    try {
      const res = await fetch(url, {
        method: method,
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (data.success) {
        closeMenuCategoryModal();
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'success', title: 'Menu Saved!', text: data.message, timer: 1500, showConfirmButton: false });
        }
        setTimeout(() => window.location.reload(), 1200);
      } else {
        alert(data.message || 'Error saving menu.');
      }
    } catch(err) {
      alert('Network error saving menu category.');
    }
  }

  async function deleteMenuCategory(id, name) {
    if (!confirm(`Are you sure you want to delete menu category "${name}"?`)) return;
    try {
      const res = await fetch(`/stores/categories/${id}`, {
        method: 'DELETE',
        headers: {
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        }
      });
      const data = await res.json();
      if (data.success) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'success', title: 'Deleted', text: data.message, timer: 1500, showConfirmButton: false });
        }
        setTimeout(() => window.location.reload(), 1000);
      } else {
        alert(data.message || 'Error deleting menu category.');
      }
    } catch(err) {
      alert('Network error deleting menu category.');
    }
  }

  // ==========================================
  // INWARD STOCK MODAL ("ITEM DUKLO")
  // ==========================================
  function openInwardModal() {
    document.getElementById('form-inward').reset();
    document.getElementById('modal-inward').classList.remove('d-none');
  }

  function closeInwardModal() {
    document.getElementById('modal-inward').classList.add('d-none');
  }

  function quickInwardForItem(id, name, ingName, rawUnit, perPlate, plateUnit) {
    document.getElementById('form-inward').reset();
    document.getElementById('inward-item-id').value = id;
    onInwardDishSelected();
    document.getElementById('modal-inward').classList.remove('d-none');
  }

  function onInwardDishSelected() {
    const sel = document.getElementById('inward-item-id');
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) {
      document.getElementById('inward-yield-calc').textContent = 'Select a dish to see recipe yield.';
      return;
    }

    const ing = opt.getAttribute('data-ing') || 'Main Ingredient';
    const rawUnit = opt.getAttribute('data-rawunit') || 'Kg';
    const perPlate = parseFloat(opt.getAttribute('data-perplate')) || 1;
    const plateUnit = opt.getAttribute('data-plateunit') || 'gm';

    document.getElementById('lbl-inward-raw').textContent = `Inward Raw Quantity (${rawUnit}) *`;
    document.getElementById('inward-yield-calc').textContent = `Recipe: ${ing} (${perPlate} ${plateUnit} per plate). Entering raw ${rawUnit} auto-computes plates.`;
    calculateInwardPlates();
  }

  function calculateInwardPlates() {
    const sel = document.getElementById('inward-item-id');
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;

    const rawQty = parseFloat(document.getElementById('inward-raw-qty').value) || 0;
    const rawUnit = (opt.getAttribute('data-rawunit') || 'Kg');
    const rawUnitLower = rawUnit.toLowerCase();
    const perPlate = parseFloat(opt.getAttribute('data-perplate')) || 1;
    const plateUnit = (opt.getAttribute('data-plateunit') || 'gm');
    const plateUnitLower = plateUnit.toLowerCase();
    const ing = opt.getAttribute('data-ing') || 'Main Ingredient';
    const purchasePrice = parseFloat(document.getElementById('inward-purchase-price').value) || 0;

    let plates = 0;
    if (rawQty > 0) {
      if ((rawUnitLower === 'kg' || rawUnitLower === 'kgs') && (plateUnitLower === 'gm' || plateUnitLower === 'g' || plateUnitLower === 'grams')) {
        plates = Math.floor((rawQty * 1000) / perPlate);
      } else if ((rawUnitLower === 'liters' || rawUnitLower === 'liter' || rawUnitLower === 'l') && (plateUnitLower === 'ml')) {
        plates = Math.floor((rawQty * 1000) / perPlate);
      } else {
        plates = Math.floor(rawQty / perPlate);
      }
      document.getElementById('inward-plates').value = plates;
    }

    let yieldText = `Recipe: ${ing} (${perPlate} ${plateUnit} per plate). Entering raw ${rawUnit} auto-computes plates.`;
    if (purchasePrice > 0) {
      if (rawQty > 0) {
        const ratePerUnit = (purchasePrice / rawQty).toFixed(2);
        yieldText += ` • Rate: ₹${ratePerUnit}/${rawUnit}`;
      }
      const currentPlates = parseInt(document.getElementById('inward-plates').value) || plates;
      if (currentPlates > 0) {
        const costPerPlate = (purchasePrice / currentPlates).toFixed(2);
        yieldText += ` (~₹${costPerPlate}/plate)`;
      }
    }
    document.getElementById('inward-yield-calc').textContent = yieldText;
  }

  async function submitInwardStock(e) {
    e.preventDefault();
    const payload = {
      pos_item_id: document.getElementById('inward-item-id').value,
      inward_raw_qty: document.getElementById('inward-raw-qty').value || 0,
      inward_plates: document.getElementById('inward-plates').value,
      purchase_price: document.getElementById('inward-purchase-price').value || null,
      vendor_name: document.getElementById('inward-vendor').value.trim() || null,
      invoice_no: document.getElementById('inward-invoice').value.trim() || null,
      remarks: document.getElementById('inward-remarks').value.trim() || null
    };

    try {
      const res = await fetch("{{ route('stores.inward') }}", {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (data.success) {
        closeInwardModal();
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'success', title: 'Stock Replenished!', text: data.message, timer: 1800, showConfirmButton: false });
        }
        setTimeout(() => window.location.reload(), 1400);
      } else {
        alert(data.message || 'Error recording inward stock.');
      }
    } catch(err) {
      alert('Network error replenishing stock.');
    }
  }
</script>
@endpush
