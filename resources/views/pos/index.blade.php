@extends('frontoffice.layouts.app')

@section('title', 'POS Sales - Dining & In-Room Dining - Hotel Sagar Sonnet')

@section('content')
<style>
  /* POS Terminal UX: Prevent text selection & caret cursor on tap/click */
  .pos-dish-card, .pos-table-grid-card, .pos-cat-pill, .billing-pill, .pos-order-type-btn, .table-filter-btn {
    -webkit-user-select: none;
    -moz-user-select: none;
    -ms-user-select: none;
    user-select: none;
    -webkit-user-drag: none;
  }
</style>
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

  <!-- 1. Top KPI Summary Cards (Minimalistic & Compact) -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
    <!-- Today's Orders -->
    <div class="bg-white px-3.5 py-2.5 rounded-xl border border-slate-200/80 flex items-center justify-between gap-2">
      <div class="min-w-0">
        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block truncate">Today's Orders</span>
        <div class="text-lg sm:text-xl font-black font-mono text-emerald-600 mt-0.5">{{ $todayOrdersCount }}</div>
      </div>
      <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs shrink-0">
        <i class="fa-solid fa-receipt"></i>
      </div>
    </div>

    <!-- Today's POS Sales -->
    <div class="bg-white px-3.5 py-2.5 rounded-xl border border-slate-200/80 flex items-center justify-between gap-2">
      <div class="min-w-0">
        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block truncate">Today's Sales</span>
        <div class="text-lg sm:text-xl font-black font-mono text-cyan-600 mt-0.5 truncate">₹ {{ number_format($todaySalesTotal, 2) }}</div>
      </div>
      <div class="w-8 h-8 rounded-lg bg-cyan-50 text-cyan-600 flex items-center justify-center text-xs shrink-0">
        <i class="fa-solid fa-indian-rupee-sign"></i>
      </div>
    </div>

    <!-- KOTs in Kitchen -->
    <div class="bg-white px-3.5 py-2.5 rounded-xl border border-slate-200/80 flex items-center justify-between gap-2">
      <div class="min-w-0">
        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block truncate">Live KOTs</span>
        <div class="text-lg sm:text-xl font-black font-mono text-amber-600 mt-0.5">{{ $activeKotCount }}</div>
      </div>
      <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs shrink-0">
        <i class="fa-solid fa-fire-burner"></i>
      </div>
    </div>

    <!-- Room Folio Bills -->
    <div class="bg-white px-3.5 py-2.5 rounded-xl border border-slate-200/80 flex items-center justify-between gap-2">
      <div class="min-w-0">
        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block truncate">Room Folio Bills</span>
        <div class="text-lg sm:text-xl font-black font-mono text-indigo-600 mt-0.5">{{ $chargedToRoomCount }}</div>
      </div>
      <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs shrink-0">
        <i class="fa-solid fa-door-open"></i>
      </div>
    </div>
  </div>

  <!-- 2. Main POS Workspace Card -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
    
    <!-- Top Header Bar -->
    <div class="bg-white px-4 sm:px-5 py-3.5 border-b border-slate-200/80 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-600 flex items-center justify-center text-sm shrink-0">
          <i class="fa-solid fa-utensils"></i>
        </div>
        <div class="min-w-0">
          <h2 class="text-sm sm:text-base font-extrabold text-slate-900 truncate">Sea Breeze Dining &amp; In-Room Dining POS</h2>
          <p class="text-[11px] text-slate-500 font-medium truncate">Multiple KOT Kitchen Routing with Single Final Bill Reconciliation</p>
        </div>
      </div>

      <div class="flex items-center gap-2 flex-wrap">
        {{-- Order Type Switcher Tabs (Room Dining / Table Dine-in / Takeaway) removed as requested --}}

        <!-- Room Selector (Used for syncing) -->
        <div id="room-select-group" class="hidden" style="display: none !important;">
          <select class="h-9.5 text-xs font-medium rounded-xl border border-slate-200 bg-white min-w-[240px]" id="pos-room-select">
            <option value="">-- Choose Room / Deselect --</option>
            @forelse($selectableRooms as $rm)
              <option value="{{ $rm->id }}" data-room="{{ $rm->room_number }}" data-guest="{{ $rm->guest_name }}" data-has-food-adv="{{ $rm->has_food_advance ? 1 : 0 }}" data-food-adv="{{ $rm->food_advance_amount ?? 0 }}" data-rem-adv="{{ $rm->remaining_advance ?? 0 }}" data-used-adv="{{ $rm->used_food_advance ?? 0 }}" data-has-food-discount="{{ $rm->has_food_discount ? 1 : 0 }}" data-food-discount="{{ $rm->food_discount }}" data-food-value="{{ $rm->food_value }}" data-company-id="{{ $rm->company_id ?? '' }}" data-company-name="{{ $rm->company_name ?? '' }}">
                Room {{ $rm->room_number }} - {{ $rm->guest_name }}{{ $rm->has_food_discount ? ' [Disc: ' . $rm->formatted_food_discount . ']' : '' }}{{ $rm->has_food_advance ? ' [Food Allowance: ₹' . number_format($rm->food_advance_amount, 0) . ']' : '' }}
              </option>
            @empty
              <option value="">No Checked In Guests</option>
            @endforelse
          </select>
        </div>

        <!-- Table Selector (Used internally for syncing, hidden from header) -->
        <div id="table-select-group" class="hidden" style="display: none !important;">
          <select id="pos-table-select" onchange="onTableSelectDropdownChange(this.value)">
            <option value="">-- Select Dining Table --</option>
            @foreach($allTables as $tbl)
              @php
                $sess = $tableSessions[$tbl->id] ?? null;
                $isBooked = ($tbl->status === 'booked' || $sess !== null);
              @endphp
              <option value="{{ $tbl->id }}" 
                      data-table-id="{{ $tbl->id }}" 
                      data-table-num="{{ $tbl->table_number }}" 
                      data-table-name="{{ $tbl->table_name }}"
                      data-status="{{ $tbl->status }}"
                      data-is-booked="{{ $isBooked ? '1' : '0' }}">
                {{ $tbl->table_number }} ({{ $tbl->table_name }}) - {{ $isBooked ? '[Occupied - ' . ($sess['kots_count'] ?? 1) . ' KOTs]' : '[Available]' }}
              </option>
            @endforeach
          </select>
        </div>

        <!-- Customer Name for Takeaway -->
        <div id="takeaway-name-group" class="items-center gap-2 hidden">
          <span class="font-bold text-xs text-slate-500 whitespace-nowrap">Customer:</span>
          <input type="text" id="pos-takeaway-name" class="h-9.5 px-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-44" placeholder="Guest Name / Phone">
        </div>

        <!-- Quick Action Buttons -->
          <!-- <a href="{{ route('stores.index') }}" class="inline-flex items-center gap-1.5 h-9.5 px-3.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs" title="Manage Store & Menus">
            <i class="fa-solid fa-boxes-stacked text-emerald-600"></i> Store
          </a>
          <a href="{{ route('pos.orders.index') }}" class="inline-flex items-center gap-1.5 h-9.5 px-3.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs" title="View All KOT Tickets & Orders">
            <i class="fa-solid fa-clock-rotate-left text-cyan-600"></i> KOT History
          </a>
          <a href="{{ route('pos.restaurant-report') }}" class="inline-flex items-center gap-1.5 h-9.5 px-3.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs" title="Restaurant Report & Sales Register">
            <i class="fa-solid fa-file-invoice-dollar text-amber-600"></i> Restaurant Report
          </a> -->
        {{-- <a href="{{ route('pos.reports') }}" class="inline-flex items-center gap-1.5 h-9.5 px-3.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs" title="POS Analytics & Sales Reports">
          <i class="fa-solid fa-chart-pie text-emerald-600"></i> POS Reports
        </a> --}}
      </div>
    </div>



    <!-- Responsive POS Body: Left Billing | Middle Table/Food | Right Menu Category -->
    <style>
      .pos-3col-body {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        min-height: 700px;
      }
      .pos-col-billing {
        min-width: 0;
        border-bottom: 1px solid #e2e8f0;
      }
      .pos-col-middle {
        min-width: 0;
        border-bottom: 1px solid #e2e8f0;
      }
      .pos-col-cats {
        min-width: 0;
        background: #fff;
        padding: 12px 14px;
      }
      .pos-cats-list {
        display: flex;
        flex-direction: row;
        overflow-x: auto;
        gap: 6px;
        padding-bottom: 4px;
        scrollbar-width: thin;
      }
      .pos-cats-list .pos-cat-pill {
        width: auto !important;
        flex-shrink: 0;
        white-space: nowrap;
      }
      @media (min-width: 1024px) {
        .pos-3col-body {
          grid-template-columns: minmax(360px, 42%) minmax(0, 1fr);
          align-items: stretch;
        }
        .pos-col-billing {
          border-bottom: none;
          border-right: 1px solid #e2e8f0;
        }
        .pos-col-middle {
          border-bottom: 1px solid #e2e8f0;
        }
        .pos-col-cats {
          grid-column: 1 / -1;
          border-top: 1px solid #e2e8f0;
          padding: 10px 16px;
        }
      }
      @media (min-width: 1280px) {
        .pos-3col-body {
          grid-template-columns: minmax(390px, 38%) minmax(0, 1fr) 185px;
        }
        .pos-col-middle {
          border-bottom: none;
          border-right: 1px solid #e2e8f0;
        }
        .pos-col-cats {
          grid-column: auto;
          border-top: none;
          padding: 14px 10px;
        }
        .pos-cats-list {
          flex-direction: column;
          overflow-x: visible;
          gap: 5px;
          padding-bottom: 0;
        }
        .pos-cats-list .pos-cat-pill {
          width: 100% !important;
          white-space: normal;
        }
      }
    </style>

    <div class="pos-3col-body">
      
      <!-- ========================================================= -->
      <!-- LEFT COLUMN: Order Ticket & Billing Console               -->
      <!-- ========================================================= -->
      <div class="pos-col-billing p-3.5 sm:p-4 bg-white flex flex-col justify-between space-y-3">
        <div class="space-y-3">

          <!-- 1. Ticket Header & Destination Indicator (Full-width clean bar) -->
          <div class="bg-slate-50/80 rounded-xl border border-slate-200/80 p-3 space-y-2.5 min-w-0">
            <div class="flex items-center justify-between gap-2 flex-wrap">
              <div class="flex items-center gap-2 min-w-0">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                <span class="font-extrabold text-[11px] text-slate-800 tracking-wide uppercase">Active Order Ticket</span>
                <span class="text-[10px] font-mono font-semibold text-slate-500 bg-white px-1.5 py-0.5 rounded border border-slate-200 shrink-0">
                  {{ now()->format('d M, H:i') }}
                </span>
              </div>
              <div class="text-[10px] font-bold text-slate-500 flex items-center gap-1 shrink-0">
                <i class="fa-solid fa-desktop text-emerald-600 text-[10px]"></i> POS-01
              </div>
            </div>

            <!-- Destination / Table Indicator -->
            <div id="active-table-left-indicator">
              <!-- Rendered dynamically by updateActiveTableIndicator() -->
              <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl border border-dashed border-emerald-300 bg-emerald-50/50 cursor-pointer hover:bg-emerald-50 transition-colors" onclick="switchRightView('tables')">
                <div class="flex items-center gap-2.5 min-w-0">
                  <div class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-xs shrink-0">
                    <i class="fa-solid fa-chair"></i>
                  </div>
                  <div class="min-w-0">
                    <div class="text-xs font-black text-slate-900 truncate" id="indicator-table-label">No Table Selected</div>
                    <div class="text-[10.5px] text-slate-500 font-medium truncate" id="indicator-table-sub">Choose table or room from right</div>
                  </div>
                </div>
                <button type="button" class="shrink-0 px-2.5 py-1 text-[10.5px] font-bold text-emerald-700 bg-white hover:bg-emerald-100 rounded-lg border border-emerald-300 transition-all">
                  Choose
                </button>
              </div>
            </div>
          </div>

          <!-- 1B. Quick Food Search (Full-width clean bar) -->
          <div class="relative min-w-0" id="pos-quick-food-search-box">
            <div class="relative">
              <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
              <input type="text"
                     id="pos-quick-food-search"
                     placeholder="Quick add food by code or name (Enter)..."
                     oninput="handleQuickFoodSearch(this.value)"
                     onkeydown="if(event.key==='Enter'){event.preventDefault(); quickAddTopFoodMatch();}"
                     autocomplete="off"
                     class="w-full h-10 pl-8 pr-20 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white text-xs font-semibold text-slate-800 placeholder-slate-400 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 transition-all">
              <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[9.5px] font-bold text-indigo-600 bg-indigo-50 px-1.5 py-0.5 rounded border border-indigo-200/80 pointer-events-none">Quick Add</span>
              <button type="button"
                      id="pos-quick-food-clear"
                      onclick="clearQuickFoodSearch()"
                      class="hidden absolute right-20 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs cursor-pointer"
                      title="Clear search">
                <i class="fa-solid fa-xmark"></i>
              </button>
            </div>

            <!-- Live Quick Search Dropdown -->
            <div id="pos-quick-food-results" class="hidden absolute left-0 right-0 top-full mt-1.5 z-40 bg-white border border-slate-200 rounded-xl shadow-xl max-h-64 overflow-y-auto divide-y divide-slate-100"></div>
          </div>

          <!-- 2. Active Table Session Summary Box (Visible when an occupied table is selected) -->
          <div id="active-table-session-box" class="bg-linear-to-r from-amber-50 to-orange-50 border border-amber-300 rounded-2xl p-3.5 space-y-2.5 hidden shadow-xs">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                <span class="font-extrabold text-xs text-amber-950" id="sess-table-title">Table Active Dining Session</span>
                <span class="bg-amber-200 text-amber-900 text-[10px] font-black px-2 py-0.5 rounded-full border border-amber-300" id="sess-kot-count-badge">0 KOTs</span>
              </div>
              <div class="text-right">
                <span class="text-[10px] font-bold uppercase tracking-wider text-amber-700 block">Running Bill:</span>
                <span class="text-sm font-mono font-black text-amber-900" id="sess-running-subtotal">₹ 0.00</span>
              </div>
            </div>

            <div class="text-[11px] text-amber-900 flex items-center justify-between flex-wrap gap-1 bg-white/80 p-2 rounded-xl border border-amber-200">
              <span id="sess-guest-line"><i class="fa-solid fa-user text-amber-600 mr-1"></i> Guest: In-House Guest</span>
              <span id="sess-room-line" class="font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-200">Room --</span>
            </div>

            <div id="sess-actions-grid" class="grid grid-cols-4 gap-2 pt-1">
              <button type="button" onclick="openRunningKotsModal()" class="h-8.5 text-[11px] font-bold text-amber-900 bg-white hover:bg-amber-100 border border-amber-300 rounded-xl transition-colors flex items-center justify-center gap-1 cursor-pointer" title="View Active KOTs">
                <i class="fa-solid fa-list-check text-amber-600"></i> KOTs
              </button>
              <button type="button" id="btn-sess-shift" onclick="openShiftTableModal()" class="h-8.5 text-[11px] font-bold text-blue-900 bg-blue-50 hover:bg-blue-100 border border-blue-300 rounded-xl transition-colors flex items-center justify-center gap-1 cursor-pointer" title="Shift Table">
                <i class="fa-solid fa-arrows-split-up-and-left text-blue-600"></i> Shift
              </button>
              <button type="button" id="btn-sess-bill-print" onclick="printRunningSessionBill()" class="hidden h-8.5 text-[11px] font-bold text-indigo-900 bg-indigo-50 hover:bg-indigo-100 border border-indigo-300 rounded-xl transition-colors items-center justify-center gap-1 cursor-pointer" title="Print Running Bill">
                <i class="fa-solid fa-print text-indigo-600"></i> Bill Print
              </button>
              <button type="button" id="btn-sess-settle" onclick="openTableSettleModal()" class="h-8.5 text-[11px] font-black text-white bg-linear-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 rounded-xl shadow-xs transition-all flex items-center justify-center gap-1 cursor-pointer" title="Settle Bill">
                <i class="fa-solid fa-receipt"></i> Settle
              </button>
              <button type="button" id="btn-sess-generate-bill" onclick="openRoomSettleModal()" class="hidden h-8.5 text-[11px] font-black text-white bg-linear-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 rounded-xl shadow-xs transition-all items-center justify-center gap-1 cursor-pointer" title="Generate Single RMF Bill">
                <i class="fa-solid fa-file-invoice-dollar"></i> Generate Bill
              </button>
            </div>

            <!-- Inline Expandable KOTs Section (toggled by KOTs button) -->
            <div id="inline-running-kots-section" style="display:none;" class="mt-2 pt-2.5 border-t border-amber-200/80 space-y-2">
              <div class="flex items-center justify-between">
                <div class="text-[11px] font-extrabold text-amber-900 flex items-center gap-1.5">
                  <i class="fa-solid fa-list-check text-amber-600"></i>
                  <span id="inline-kots-subtitle">Active KOTs</span>
                </div>
                <button type="button" onclick="toggleInlineKotsSection(false)" class="w-6 h-6 rounded-lg bg-white hover:bg-amber-100 text-amber-800 border border-amber-200 flex items-center justify-center text-xs cursor-pointer" title="Collapse KOTs">
                  <i class="fa-solid fa-chevron-up text-[10px]"></i>
                </button>
              </div>
              <div id="inline-running-kots-content" class="space-y-2 max-h-[380px] overflow-y-auto pr-0.5"></div>
            </div>
          </div>

          <!-- 3. Cart / Ticket Items Table -->
          <div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <!-- Header -->
            <div class="flex items-center justify-between px-3.5 py-2.5 bg-slate-50 border-b border-slate-200">
              <div class="flex items-center gap-2">
                <i class="fa-solid fa-cart-shopping text-emerald-600 text-xs"></i>
                <span class="font-extrabold text-xs text-slate-900" id="cart-header-title">Active Order / KOT Items</span>
                <span id="cart-count-badge" class="bg-emerald-600 text-white text-[10px] font-black px-2 py-0.5 rounded-full">0</span>
              </div>
              <button type="button" class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200/80 rounded-lg transition-all cursor-pointer" onclick="clearWholePosPage()" title="Clear whole POS page">
                <i class="fa-solid fa-trash-can text-[10px]"></i> Clear
              </button>
            </div>

            <!-- Table Header Row -->
            <div class="grid grid-cols-12 px-3.5 py-1.5 bg-slate-100/70 border-b border-slate-200/70 text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
              <div class="col-span-6">Item</div>
              <div class="col-span-3 text-center">Qty</div>
              <div class="col-span-3 text-right">Amount</div>
            </div>

            <!-- Scrollable Cart Line Items -->
            <div id="cart-items" class="max-h-[220px] sm:max-h-[240px] overflow-y-auto divide-y divide-slate-100 px-3.5 py-1">
              <div class="text-center text-slate-400 py-10 text-xs">
                <i class="fa-solid fa-basket-shopping text-3xl block mb-2 text-slate-300"></i>
                Cart is empty.<br>Choose a table or select dishes from the right side.
              </div>
            </div>
          </div>

          <!-- 4. Special Kitchen Instructions -->
          <div class="relative">
            <i class="fa-solid fa-pen-to-square absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input type="text" id="order-instructions" class="h-9.5 pl-8 pr-3 text-xs font-medium rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:outline-none focus:border-indigo-500 w-full placeholder:text-slate-400 transition-all" placeholder="Kitchen instructions (e.g., Less spicy, no onion, extra crispy)...">
          </div>

          <!-- 5. Section: Billing Mode & Guest Assignment -->
          <div id="billing-mode-container" class="space-y-3">
            <!-- Room Dining Immediate Billing Mode -->
            <div id="room-dining-billing-options" style="display: none;">
              <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Billing &amp; Payment Mode</label>
              <div class="grid grid-cols-3 gap-2">
                <div class="billing-pill active px-3 py-2 rounded-xl text-xs font-bold text-center cursor-pointer transition-all border border-emerald-300 bg-emerald-50 text-emerald-700 shadow-xs" id="bill-folio" onclick="setBillingType('Charged to Room Folio')">
                  <i class="fa-solid fa-door-closed mr-1"></i> Room Folio
                </div>
                <div class="billing-pill px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 text-center cursor-pointer transition-all border border-slate-200 bg-white hover:bg-slate-50" id="bill-cash" onclick="setBillingType('Cash Paid')">
                  <i class="fa-solid fa-money-bill-wave mr-1"></i> Cash Paid
                </div>
                <div class="billing-pill px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 text-center cursor-pointer transition-all border border-slate-200 bg-white hover:bg-slate-50" id="bill-digital" onclick="setBillingType('Digital UPI / Card Paid')">
                  <i class="fa-solid fa-qrcode mr-1"></i> UPI / Card
                </div>
              </div>
            </div>

            {{-- Running Table KOT Mode tutorial note removed as requested --}}

            <!-- Room Folio Picker (Always Visible & Optional) -->
            <div id="room-folio-picker-box" class="bg-slate-50/80 border border-slate-200/90 rounded-xl p-2.5 space-y-1.5">
              <label id="room-picker-label" class="text-[11px] font-bold text-slate-700 flex items-center justify-between gap-2">
                <span id="room-picker-title" class="flex items-center gap-1.5 truncate"><i class="fa-solid fa-door-open text-emerald-600"></i> Residing Guest Room <span class="text-[10px] font-medium text-slate-400">(Optional)</span></span>
                <span id="room-picker-badge" class="text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded-full font-bold shrink-0">Optional</span>
              </label>
              <select class="w-full h-8.5 px-2.5 text-xs font-medium rounded-lg border border-slate-200 bg-white focus:outline-none focus:border-indigo-500" id="cart-room-folio-select" onchange="onCartRoomChange(this.value)">
                <option value="">-- Choose Room / Deselect --</option>
                @forelse($selectableRooms as $rm)
                  <option value="{{ $rm->id }}" data-room="{{ $rm->room_number }}" data-guest="{{ $rm->guest_name }}" data-has-food-adv="{{ $rm->has_food_advance ? 1 : 0 }}" data-food-adv="{{ $rm->food_advance_amount ?? 0 }}" data-rem-adv="{{ $rm->remaining_advance ?? 0 }}" data-used-adv="{{ $rm->used_food_advance ?? 0 }}" data-has-food-discount="{{ $rm->has_food_discount ? 1 : 0 }}" data-food-discount="{{ $rm->food_discount }}" data-food-value="{{ $rm->food_value }}" data-has-privilege="{{ $rm->has_privilege_card ? 1 : 0 }}" data-priv-no="{{ $rm->privilege_card_no ?? '' }}" data-priv-food-type="{{ $rm->privilege_food_discount_type ?? 'percentage' }}" data-priv-food-val="{{ $rm->privilege_food_discount_value ?? 0 }}" data-company-id="{{ $rm->company_id ?? '' }}" data-company-name="{{ $rm->company_name ?? '' }}">
                    Room {{ $rm->room_number }} - {{ $rm->guest_name }}{{ $rm->has_food_discount ? ' [Disc: ' . $rm->formatted_food_discount . ']' : '' }}{{ $rm->has_food_advance ? ' [Food Allowance: ₹' . number_format($rm->food_advance_amount, 0) . ']' : '' }}
                  </option>
                @empty
                  <option value="">No Checked In Guests Found</option>
                @endforelse
              </select>
              <div id="room-picker-info-note" class="text-[11px] text-slate-500"></div>
            </div>

            <!-- Optional Company & Privilege Card / Food Discount Box -->
            <div id="pos-privilege-wrapper" class="bg-slate-50/80 border border-slate-200/90 rounded-xl p-2.5 space-y-2">
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div>
                  <label class="text-[10.5px] font-bold text-slate-600 flex items-center gap-1 mb-1">
                    <i class="fa-solid fa-building text-indigo-500"></i> Company <span class="text-[9.5px] font-normal text-slate-400">(Opt)</span>
                  </label>
                  <select id="pos-company-select" class="w-full h-8 px-2 text-xs font-medium rounded-lg border border-slate-200 bg-white focus:outline-none focus:border-indigo-500" onchange="onPosCompanyChange()">
                    <option value="">-- Select Company --</option>
                    @foreach($companies ?? [] as $comp)
                      @php
                        $cFoodType = $comp->food_discount ?? 'percentage';
                        $cFoodVal = (float)($comp->food_value ?? 0);
                        $cFoodLabel = $cFoodVal > 0 ? ($cFoodType === 'amount' ? '₹' . round($cFoodVal) : $cFoodVal . '%') : 'No Disc';
                      @endphp
                      <option value="{{ $comp->id }}" data-food-discount="{{ $cFoodType }}" data-food-value="{{ $cFoodVal }}">
                        {{ $comp->name }} ({{ $cFoodLabel }})
                      </option>
                    @endforeach
                  </select>
                </div>

                <div>
                  <label class="block text-[10.5px] font-bold text-slate-600 mb-1">Food Discount <span class="text-[9.5px] font-normal text-slate-400">(Opt)</span></label>
                  <div class="flex items-center gap-1">
                    <select id="pos-priv-food-type" class="h-8 px-1.5 text-xs font-bold rounded-lg border border-slate-200 bg-white" onchange="onPosPrivilegeDiscountChange()">
                      <option value="percentage">%</option>
                      <option value="amount">₹</option>
                    </select>
                    <input type="number" id="pos-priv-food-val" min="0" step="any" value="0" class="w-full h-8 px-2 text-xs font-mono font-bold rounded-lg border border-slate-200 bg-white" oninput="onPosPrivilegeDiscountChange()">
                  </div>
                </div>
              </div>

              <div class="flex items-center justify-between gap-2 pt-1.5 border-t border-slate-200/70">
                <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-slate-700 cursor-pointer">
                  <input type="checkbox" id="pos-has-privilege" class="w-3.5 h-3.5 accent-amber-600 cursor-pointer" onchange="togglePosPrivilegeBox()">
                  <span><i class="fa-solid fa-crown text-amber-500 mr-0.5"></i> Has Privilege Card</span>
                </label>
                <span class="text-[10px] font-semibold text-slate-400">Optional</span>
              </div>

              <div id="pos-privilege-box" style="display:none;" class="pt-1">
                <div class="flex items-center gap-1.5">
                  <input type="text" id="pos-priv-no" placeholder="Privilege Card # or Phone..." class="flex-1 h-8 px-2.5 text-xs font-mono font-bold rounded-lg border border-amber-300 bg-white focus:outline-none focus:border-amber-600">
                  <button type="button" onclick="lookupPosPrivilege()" class="h-8 px-2.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-bold cursor-pointer shrink-0">
                    <i class="fa-solid fa-magnifying-glass mr-1"></i> Apply
                  </button>
                </div>
              </div>
            </div>

            {{-- Takeaway customer name/phone box removed: indirect takeaway requires no guest name/phone --}}
          </div>

        </div>

        <!-- Bottom: Financial Totals & Action Button -->
        <div class="pt-2.5 border-t border-slate-200/80 space-y-2.5">
          <!-- Universal Food Discount (Applies to ALL guests: Company, Privilege, or Walk-in) -->
          <div id="pos-universal-discount-box" class="bg-slate-50/80 border border-slate-200/90 rounded-xl px-2.5 py-2 flex items-center justify-between gap-2">
            <label class="text-[10.5px] font-bold text-slate-700 flex items-center gap-1.5 shrink-0">
              <i class="fa-solid fa-tags text-amber-500"></i> Extra Discount
            </label>
            <div class="flex items-center gap-1.5 w-44">
              <select id="pos-univ-disc-type" onchange="onUniversalDiscountChange()" class="h-7.5 px-1.5 text-[11px] font-bold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-none focus:border-amber-500 cursor-pointer">
                <option value="percentage">% Off</option>
                <option value="amount">₹ Off</option>
              </select>
              <input type="number" id="pos-univ-disc-val" min="0" step="any" value="0" oninput="onUniversalDiscountChange()" placeholder="0" class="w-full h-7.5 px-2 text-xs font-mono font-bold rounded-lg border border-slate-200 bg-white text-slate-900 focus:outline-none focus:border-amber-500">
            </div>
          </div>

          <!-- Cart Calculation Breakdown -->
          <div class="bg-slate-50/80 rounded-2xl border border-slate-200/80 p-3.5 space-y-2 text-xs">
            <div class="flex items-center justify-between text-slate-600 font-medium">
              <span>Subtotal:</span>
              <span id="sub-val" class="font-mono font-bold text-slate-800">₹ 0</span>
            </div>
            <div id="row-food-discount" class="flex items-center justify-between text-rose-700 font-bold hidden">
              <span><i class="fa-solid fa-utensils text-rose-600 mr-1"></i> Food Discount (<span id="food-disc-rate-label">0%</span>):</span>
              <span id="food-disc-val" class="font-mono">- ₹ 0</span>
            </div>
            <div id="row-food-adv-cut" class="flex items-center justify-between text-emerald-700 font-bold hidden">
              <span><i class="fa-solid fa-utensils text-emerald-600 mr-1"></i> Cut from Food Advance:</span>
              <span id="food-adv-cut-val" class="font-mono">- ₹ 0</span>
            </div>
            <div class="flex items-center justify-between text-slate-500 font-medium" id="row-pos-cgst">
              <span>CGST (<span id="pos-cgst-label-rate">{{ rtrim(rtrim(number_format(($defaultGstPos ?? 5) / 2, 2), '0'), '.') }}</span>%):</span>
              <span id="cgst-val" class="font-mono text-slate-600">₹ 0</span>
            </div>
            <div class="flex items-center justify-between text-slate-500 font-medium" id="row-pos-sgst">
              <span>SGST (<span id="pos-sgst-label-rate">{{ rtrim(rtrim(number_format(($defaultGstPos ?? 5) / 2, 2), '0'), '.') }}</span>%):</span>
              <span id="sgst-val" class="font-mono text-slate-600">₹ 0</span>
            </div>
            <div id="row-universal-discount" class="flex items-center justify-between text-amber-800 font-bold hidden">
              <span><i class="fa-solid fa-tags text-amber-600 mr-1"></i> Universal Discount (<span id="univ-disc-rate-label">0%</span>):</span>
              <span id="univ-disc-val" class="font-mono">- ₹ 0</span>
            </div>
            <div class="hidden" id="row-pos-gst">
              <span id="pos-gst-label-rate">{{ rtrim(rtrim(number_format($defaultGstPos ?? 5, 2), '0'), '.') }}</span>
              <span id="tax-val">₹ 0</span>
            </div>
            <div class="flex items-center justify-between pt-2 border-t border-slate-200 text-sm font-black text-slate-900">
              <span id="tot-label">Net Total:</span>
              <span id="tot-val" class="font-mono text-base font-black text-emerald-600">₹ 0</span>
            </div>
            <div id="row-folio-charge-due" class="flex items-center justify-between text-xs font-black text-indigo-700 bg-indigo-50/70 p-2 rounded-xl border border-indigo-200 hidden">
              <span>Net Charge to Room Folio:</span>
              <span id="folio-charge-due-val" class="font-mono">₹ 0</span>
            </div>
          </div>

          <!-- Main Submission Button -->
          <button type="button" class="w-full h-11 text-xs font-extrabold text-white bg-linear-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 rounded-xl shadow-md transition-all flex items-center justify-center gap-2 cursor-pointer" id="btn-post-order" onclick="postOrder()">
            <i class="fa-solid fa-kitchen-set text-sm" id="btn-order-icon"></i> <span id="btn-order-label">Send KOT #1 to Kitchen</span>
          </button>
        </div>

      </div>

      <!-- ========================================================= -->
      <!-- MIDDLE COLUMN: Table Chooser & Food Menu                  -->
      <!-- ========================================================= -->
      <div class="pos-col-middle p-3.5 sm:p-4 bg-slate-50/40 flex flex-col space-y-3.5">
        
        <!-- Right Header Toolbar & View Switcher -->
        <div class="flex flex-wrap items-center justify-between gap-2.5 bg-white p-2.5 rounded-xl border border-slate-200/80">
          <!-- View Switcher Tabs -->
          <div class="inline-flex flex-wrap p-1 bg-slate-100 rounded-xl gap-1">
            <button type="button" id="pos-tab-tables" onclick="switchRightView('tables')" class="px-3 py-1.5 rounded-lg text-xs font-extrabold transition-all cursor-pointer flex items-center gap-1.5 bg-white text-emerald-700 shadow-xs">
              <i class="fa-solid fa-chair text-purple-600"></i>
              <span>Tables</span>
              <span class="bg-emerald-100 text-emerald-800 text-[10px] font-black px-1.5 py-0.2 rounded-md" id="right-tab-tables-count">{{ count($allTables) }}</span>
            </button>
            <button type="button" id="pos-tab-rooms" onclick="switchRightView('rooms')" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition-all cursor-pointer flex items-center gap-1.5">
              <i class="fa-solid fa-bed text-indigo-600"></i>
              <span>Rooms</span>
              <span class="bg-slate-200 text-slate-700 text-[10px] font-black px-1.5 py-0.2 rounded-md" id="right-tab-rooms-count">{{ count($selectableRooms) }}</span>
            </button>
            <button type="button" id="pos-tab-menu" onclick="switchRightView('menu')" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition-all cursor-pointer flex items-center gap-1.5">
              <i class="fa-solid fa-utensils text-emerald-600"></i>
              <span>Menu</span>
              <span class="bg-slate-200 text-slate-700 text-[10px] font-black px-1.5 py-0.2 rounded-md">{{ count($menuItems) }}</span>
            </button>
          </div>

          <!-- Dynamic Right Header Status / Search -->
          <div class="flex items-center gap-2 flex-wrap">
            <!-- Filter Pills for Tables View -->
            <div id="table-filter-pills" class="flex items-center gap-1 flex-wrap">
              <button type="button" onclick="filterTableGrid('all', this)" class="table-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-200 text-slate-800 hover:bg-slate-300 transition-colors cursor-pointer whitespace-nowrap">
                All ({{ count($allTables) }})
              </button>
              <button type="button" onclick="filterTableGrid('available', this)" class="table-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition-colors cursor-pointer whitespace-nowrap">
                Free ({{ $allTables->where('status', 'available')->count() }})
              </button>
              <button type="button" onclick="filterTableGrid('booked', this)" class="table-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 transition-colors cursor-pointer whitespace-nowrap">
                Occupied ({{ $allTables->where('status', 'booked')->count() }})
              </button>
            </div>

            <!-- Instant Search Bar for Menu View (Visible on Menu) -->
            <div id="menu-search-wrapper" class="relative w-full sm:w-52 hidden">
              <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
              <input type="text" id="menu-search-input" placeholder="Search dish, code, SKU..." onkeyup="searchMenu(this.value)" class="h-8.5 pl-8 pr-3 text-xs font-medium rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none transition-all w-full">
            </div>
          </div>
        </div>

        <!-- ========================================================= -->
        <!-- VIEW R: ROOM CHOOSER GRID (#pos-right-rooms-view)         -->
        <!-- ========================================================= -->
        <div id="pos-right-rooms-view" class="space-y-4 hidden">
          <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
              <div class="flex items-center gap-2">
                <h2 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Checked-In Rooms</h2>
                <span class="text-[11px] font-semibold text-slate-400">• Tap a room to select guest &amp; add KOTs</span>
              </div>
              <div class="flex items-center gap-3 text-[11px] font-bold">
                <span class="flex items-center gap-1.5 text-indigo-700">
                  <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span> Checked-In
                </span>
                <span class="flex items-center gap-1.5 text-amber-700">
                  <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> KOT Active
                </span>
              </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 2xl:grid-cols-4 gap-3" id="rooms-chooser-grid">
              @forelse($selectableRooms as $rm)
                @php
                  $rmSession = $roomSessions[$rm->id] ?? null;
                  $hasActiveKots = !empty($rmSession);
                @endphp
                <button type="button"
                        id="room-card-{{ $rm->id }}"
                        data-room-id="{{ $rm->id }}"
                        data-room-number="{{ $rm->room_number }}"
                        data-has-kots="{{ $hasActiveKots ? '1' : '0' }}"
                        onclick="onRoomCardClick({{ $rm->id }})"
                        class="room-grid-card group relative flex flex-col justify-between p-3.5 rounded-2xl border-2 text-left transition-all cursor-pointer shadow-2xs hover:shadow-md {{ $hasActiveKots ? 'bg-amber-50/80 border-amber-300 hover:border-amber-500' : 'bg-indigo-50/40 border-indigo-200 hover:border-indigo-400' }}">
                  <div class="flex items-center justify-between gap-2 w-full">
                    <span class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 text-sm {{ $hasActiveKots ? 'bg-amber-500 text-white' : 'bg-indigo-600 text-white' }}">
                      <i class="fa-solid fa-bed"></i>
                    </span>
                    <span class="room-status-pill shrink-0 px-2 py-0.5 rounded-full text-[9.5px] font-extrabold {{ $hasActiveKots ? 'bg-amber-200 text-amber-900' : 'bg-indigo-100 text-indigo-800' }}">
                      {{ $hasActiveKots ? '● KOT (' . $rmSession['kots_count'] . ')' : '● Active' }}
                    </span>
                  </div>

                  <div class="mt-2.5">
                    <div class="text-sm sm:text-[15px] font-black text-slate-900 leading-snug break-words">Room {{ $rm->room_number }}</div>
                  </div>

                  <div class="mt-3 pt-2 border-t {{ $hasActiveKots ? 'border-amber-200/80' : 'border-indigo-100' }} flex items-center justify-between text-[11px]">
                    @if($hasActiveKots)
                      <span class="font-extrabold text-amber-900">₹{{ number_format($rmSession['total_amount'] ?? 0, 0) }}</span>
                      <span class="text-[10px] font-bold text-amber-700 group-hover:translate-x-0.5 transition-transform">Add KOT / Bill &rarr;</span>
                    @else
                      <span class="font-bold text-indigo-700">Ready</span>
                      <span class="text-[10px] font-bold text-indigo-600 group-hover:translate-x-0.5 transition-transform">Select &rarr;</span>
                    @endif
                  </div>
                </button>
              @empty
                <div class="col-span-full py-12 text-center text-slate-400">
                  <i class="fa-solid fa-bed text-3xl mb-2 block opacity-40"></i>
                  <p class="text-xs font-bold">No checked-in rooms right now.</p>
                </div>
              @endforelse
            </div>
          </div>
        </div>

        <!-- ========================================================= -->
        <!-- VIEW B: TABLE CHOOSER GRID (#pos-right-tables-view)       -->
        <!-- ========================================================= -->
        <div id="pos-right-tables-view" class="space-y-3.5">
          <!-- Floor Guide Banner -->
          <div class="flex flex-wrap items-center justify-between gap-2 px-1">
            <div class="flex items-center gap-2">
              <span class="text-xs font-black uppercase tracking-wider text-slate-700">Dining Floor Layout</span>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 text-[11px] font-semibold text-slate-500">
              <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Free</span>
              <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span> Occupied</span>
              <button type="button" onclick="openTableManageModal()" class="inline-flex items-center gap-1 text-[11px] font-bold text-purple-700 bg-purple-50 hover:bg-purple-100 border border-purple-200/80 px-2.5 py-1 rounded-lg transition-all cursor-pointer" title="Manage Table Status">
                <i class="fa-solid fa-sliders text-purple-600"></i> Table Status
              </button>
            </div>
          </div>

          <!-- The Table Cards Grid (Ordered serial-wise from Admin) -->
          <div class="grid grid-cols-2 sm:grid-cols-3 2xl:grid-cols-4 gap-3" id="pos-tables-grid">
            @forelse($allTables as $tbl)
              @php
                $sess = $tableSessions[$tbl->id] ?? null;
                $isBooked = ($tbl->status === 'booked' || $sess !== null);
                $isInactive = ($tbl->status === 'inactive');
              @endphp
              <div id="tbl-card-{{ $tbl->id }}" 
                   data-table-id="{{ $tbl->id }}"
                   data-status="{{ $tbl->status }}"
                   data-is-booked="{{ $isBooked ? '1' : '0' }}"
                   onclick="onTableCardClick({{ $tbl->id }})"
                   class="pos-table-grid-card select-none relative p-3 rounded-xl border transition-all cursor-pointer flex flex-col justify-between min-h-[108px] min-w-0 overflow-hidden group {{ $isInactive ? 'bg-slate-100 border-slate-200 text-slate-400 opacity-60 cursor-not-allowed' : ($isBooked ? 'bg-amber-50/70 border-amber-300 hover:border-amber-500 hover:shadow-sm' : 'bg-white border-slate-200 hover:border-emerald-500 hover:bg-emerald-50/30 hover:shadow-sm') }}">
                
                <!-- Card Top: Table Number & Status Pill -->
                <div class="min-w-0">
                  <div class="flex items-start justify-between gap-1.5">
                    <div class="flex items-center gap-2 min-w-0">
                      <div class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-black shrink-0 {{ $isBooked ? 'bg-amber-200 text-amber-900' : 'bg-emerald-100 text-emerald-700' }}">
                        <i class="fa-solid fa-chair"></i>
                      </div>
                      <div class="min-w-0">
                        <div class="text-xs sm:text-sm font-black truncate {{ $isBooked ? 'text-amber-950' : 'text-slate-900' }} group-hover:text-emerald-700 transition-colors">
                          {{ $tbl->table_number }}
                        </div>
                        <div class="text-[10px] font-semibold text-slate-400 truncate">
                          {{ $tbl->table_name }}
                        </div>
                      </div>
                    </div>

                    @if($isBooked)
                      <span class="bg-amber-500 text-white text-[9.5px] font-black px-1.5 py-0.5 rounded-full inline-flex items-center gap-1 shrink-0 whitespace-nowrap">
                        <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
                        {{ $sess['kots_count'] ?? 1 }} KOT
                      </span>
                    @elseif($isInactive)
                      <span class="bg-slate-200 text-slate-600 text-[9.5px] font-bold px-1.5 py-0.5 rounded-full shrink-0 whitespace-nowrap">Off</span>
                    @else
                      <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 text-[9.5px] font-extrabold px-1.5 py-0.5 rounded-full inline-flex items-center gap-1 shrink-0 whitespace-nowrap">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Free
                      </span>
                    @endif
                  </div>
                </div>

                <!-- Card Bottom: Running Details or Free CTA -->
                <div class="mt-2.5 pt-2 border-t {{ $isBooked ? 'border-amber-200/80' : 'border-slate-100' }}">
                  @if($isBooked && $sess)
                    <div class="flex items-center justify-between gap-1 text-[11px]">
                      <span class="font-bold text-amber-800 truncate">
                        @if(!empty($sess['room_number']))
                          <span class="text-indigo-700 font-extrabold">Rm {{ $sess['room_number'] }}</span>
                        @else
                          <span>Walk-in</span>
                        @endif
                      </span>
                      <span class="font-mono font-black text-amber-950 shrink-0">
                        ₹ {{ number_format($sess['total_amount'] ?? 0, 0) }}
                      </span>
                    </div>
                  @elseif($isInactive)
                    <div class="text-[10.5px] text-slate-400 font-medium">Not in service</div>
                  @else
                    <div class="flex items-center justify-between gap-1 text-[10.5px] font-bold text-emerald-700">
                      <span>Available</span>
                      <span class="whitespace-nowrap opacity-80 group-hover:opacity-100">Order &rarr;</span>
                    </div>
                  @endif
                </div>

              </div>
            @empty
              <div class="col-span-full text-center py-12 text-slate-400 bg-white rounded-2xl border border-dashed border-slate-200">
                <i class="fa-solid fa-chair text-4xl mb-2 text-slate-300 block"></i>
                <div class="text-sm font-bold text-slate-600">No dining tables found.</div>
                <div class="text-xs text-slate-400 mt-1">Please create tables in <a href="{{ route('admin.utilities.frontoffice.table-manage.index') }}" target="_blank" class="text-indigo-600 font-bold hover:underline">Admin Table Master</a>.</div>
              </div>
            @endforelse
          </div>
        </div>

        <!-- ========================================================= -->
        <!-- VIEW B: FOOD MENU CATALOG (#pos-right-menu-view)          -->
        <!-- ========================================================= -->
        <div id="pos-right-menu-view" class="space-y-4 hidden">
          
          <!-- Menu Top Bar: Active Table Breadcrumb & Back Button -->
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-linear-to-r from-emerald-50 to-teal-50 p-3 rounded-2xl border border-emerald-200">
            <div class="flex items-center gap-2.5 min-w-0" id="menu-active-table-breadcrumb">
              <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
              <div class="truncate">
                <span class="text-xs font-bold text-emerald-950" id="menu-breadcrumb-table-name">Ordering for Table: Selected Table</span>
                <span class="text-[11px] text-emerald-700 font-medium block" id="menu-breadcrumb-table-status">Tap any dish below to add to ticket</span>
              </div>
            </div>

            <button type="button" onclick="switchRightView('tables')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 bg-white hover:bg-slate-100 border border-slate-200 shadow-2xs transition-all cursor-pointer shrink-0">
              <i class="fa-solid fa-arrow-left text-[11px] text-slate-500"></i>
              <i class="fa-solid fa-chair text-purple-600"></i>
              <span>Back to Tables</span>
            </button>
          </div>

          <!-- Food Grid (Smart Cards, No Emojis) -->
          <div class="grid grid-cols-1 sm:grid-cols-2 2xl:grid-cols-3 gap-3 max-h-[640px] overflow-y-auto pr-1" id="pos-menu-grid">
            @forelse($menuItems as $dish)
              @php
                $plates = $dish->available_plates;
                $isSoldOut = ($plates <= 0);
                $isLow = ($plates > 0 && $plates <= ($dish->min_alert_plates ?: 10));
                $dishCode = $dish->code ?: ($dish->storeItem?->sku ?? '');
                $recipeIngredients = $dish->recipe_ingredients;
                $ingSearchText = $recipeIngredients->pluck('name')->implode(' ');
              @endphp
              <div class="pos-dish-card select-none bg-white rounded-xl border border-slate-200 hover:border-emerald-500 hover:shadow-md transition-all p-3 flex flex-col justify-between cursor-pointer group {{ $isSoldOut ? 'opacity-55 border-rose-200 bg-rose-50/20' : '' }}" 
                   data-cat="{{ $dish->category }}" 
                   data-name="{{ strtolower($dish->name) }}"
                   data-code="{{ strtolower($dish->code ?? '') }}"
                   data-sku="{{ strtolower($dish->storeItem?->sku ?? '') }}"
                   data-ingredients="{{ strtolower($ingSearchText) }}"
                   onclick="onDishCardClick({{ $dish->id }}, @js($dish->name), {{ (float) $dish->price }}, {{ (int) $plates }}, {{ $isSoldOut ? 'true' : 'false' }})">
                <div>
                  <!-- Top Row: Dish Name + Code -->
                  <div class="flex items-start justify-between gap-2">
                    <div class="font-extrabold text-xs text-slate-900 group-hover:text-emerald-700 transition-colors leading-snug" title="{{ $dish->name }}">{{ $dish->name }}</div>
                    @if(!empty($dishCode))
                      <span class="text-[9.5px] font-mono font-bold text-indigo-600 bg-indigo-50 px-1.5 py-0.5 rounded border border-indigo-100 shrink-0">{{ $dishCode }}</span>
                    @endif
                  </div>

                  <!-- Second Row: Price + Plates Status -->
                  <div class="flex items-center justify-between gap-2 mt-2">
                    <div class="text-sm font-black font-mono text-slate-900">₹ {{ number_format($dish->price, 0) }}</div>
                    @if($isSoldOut)
                      <span class="text-[10px] font-bold font-mono text-rose-700 bg-rose-50 px-2 py-0.5 rounded-full border border-rose-200 whitespace-nowrap">Sold Out</span>
                    @elseif($isLow)
                      <span class="text-[10px] font-bold font-mono text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200 whitespace-nowrap">Low: {{ $plates }}</span>
                    @else
                      <span class="text-[10px] font-bold font-mono text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200 whitespace-nowrap">{{ $plates }} Plates</span>
                    @endif
                  </div>

                  <!-- Ingredients Per Plate -->
                  @if($recipeIngredients->isNotEmpty())
                    <div class="mt-2 pt-2 border-t border-slate-100 flex flex-wrap gap-1">
                      @foreach($recipeIngredients as $ing)
                        <span class="inline-flex items-center text-[10px] font-medium text-slate-700 bg-slate-50 border border-slate-200/80 px-1.5 py-0.5 rounded leading-tight" title="{{ $ing['full_name'] }} ({{ $ing['qty'] }} {{ $ing['unit'] }} / plate)">
                          <span class="font-semibold text-slate-800">{{ $ing['name'] }}:</span>&nbsp;<span class="text-emerald-700 font-mono font-bold">{{ $ing['qty'] }}{{ $ing['unit'] }}</span>
                        </span>
                      @endforeach
                    </div>
                  @elseif(!empty($dish->ingredient_name))
                    <div class="mt-2 pt-2 border-t border-slate-100 flex flex-wrap gap-1">
                      <span class="inline-flex items-center text-[10px] font-medium text-slate-700 bg-slate-50 border border-slate-200/80 px-1.5 py-0.5 rounded leading-tight">
                        <span class="font-semibold text-slate-800">{{ $dish->ingredient_name }}:</span>&nbsp;<span class="text-emerald-700 font-mono font-bold">{{ (float)$dish->per_plate_qty }}{{ $dish->per_plate_unit }}</span>
                      </span>
                    </div>
                  @endif
                </div>

                <div class="mt-2 pt-1.5 border-t border-slate-100 flex items-center justify-between text-[10px]">
                  <span class="font-semibold text-slate-500 truncate">{{ $dish->category }}</span>
                  <span class="font-bold text-emerald-600 opacity-0 group-hover:opacity-100 transition-opacity shrink-0">+ Add</span>
                </div>
              </div>
            @empty
              <div class="col-span-full text-center py-12 text-slate-400">
                <i class="fa-solid fa-utensils text-4xl mb-3 text-slate-300 block"></i>
                <div class="text-sm font-bold text-slate-600">No dishes found in menu catalog.</div>
                <div class="text-xs text-slate-400 mt-1">Please create items in <a href="{{ route('stores.index') }}" class="text-emerald-600 font-bold hover:underline">Kitchen Store</a>.</div>
              </div>
            @endforelse
          </div>

        </div>

      </div>

      <!-- ========================================================= -->
      <!-- RIGHT COLUMN: Menu Categories Sidebar                     -->
      <!-- ========================================================= -->
      <aside class="pos-col-cats">
        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 px-1 mb-2">Categories</div>
        <div class="pos-cats-list">
          <button type="button" class="pos-cat-pill w-full text-left flex items-center justify-between gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition-all cursor-pointer bg-emerald-600 text-white shadow-xs" onclick="filterMenu('all', this)">
            <span class="truncate">All Menu</span>
            <span class="text-[9.5px] font-mono opacity-80">{{ count($menuItems) }}</span>
          </button>
          @foreach($menuCategories as $cat)
            @php $catCount = $menuItems->where('category', $cat)->count(); @endphp
            <button type="button" class="pos-cat-pill w-full text-left flex items-center justify-between gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold text-slate-700 bg-slate-50 hover:bg-slate-100 border border-slate-200/80 transition-all cursor-pointer" onclick="filterMenu('{{ $cat }}', this)" title="{{ $cat }} ({{ $catCount }})">
              <span class="truncate">{{ $cat }}</span>
              <span class="text-[9.5px] font-mono opacity-80 shrink-0">{{ $catCount }}</span>
            </button>
          @endforeach
        </div>
      </aside>

    </div>

    <!-- Footer Bar -->
    <div class="px-5 py-3 bg-slate-50/80 border-t border-slate-200/80 text-xs font-semibold text-slate-500 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
      <div class="flex items-center gap-2">
        <span class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse"></span>
        <span>Hotel Sagar Sonnet Kitchen Order Routing: KOT Active &amp; Ready</span>
      </div>
      <div>
        <span>Cashier: <strong class="text-slate-700">Debashis Roy</strong> | Terminal: POS-01 (Sea Breeze Dining)</span>
      </div>
    </div>

  </div>

  </div>
</main>

<!-- MODAL 1: KOT & POS Thermal Slip Modal (Supports KOT tickets and Final Bills) -->
<div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 hidden" id="kot-modal" style="z-index: 9999;">
  <div class="bg-white w-full max-w-lg max-h-[92vh] rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col">
    <div class="bg-slate-900 text-white px-4 sm:px-5 py-3 flex items-center justify-between shrink-0">
      <div>
        <h3 class="text-sm font-extrabold text-white flex items-center gap-2" id="kot-modal-title">
          <i class="fa-solid fa-print text-indigo-400"></i> KOT Ticket &amp; POS Guest Bill
        </h3>
        <p class="text-[11px] text-slate-400 mt-0.5" id="kot-modal-subtitle">Original Copy (Guest) &amp; Duplicate Copy (Kitchen)</p>
      </div>
      <button type="button" onclick="closeKotModal()" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-base cursor-pointer transition-colors">&times;</button>
    </div>

    <!-- Copy Filter Switcher -->
    <div id="kot-preview-switcher-bar" class="flex items-center justify-between px-4 sm:px-5 py-2 bg-slate-100 border-b border-slate-200 text-xs shrink-0">
      <span class="font-bold text-slate-600"><i class="fa-solid fa-copy text-slate-400 mr-1"></i> Preview:</span>
      <div class="inline-flex p-0.5 bg-white border border-slate-200 rounded-lg shadow-2xs">
        <button type="button" id="tab-kot-guest" onclick="switchKotPreview('guest')" class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-indigo-600 text-white shadow-xs cursor-pointer transition-all">Guest Copy</button>
        <button type="button" id="tab-kot-kitchen" onclick="switchKotPreview('kitchen')" class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-indigo-600 text-white shadow-xs cursor-pointer transition-all">Kitchen Copy</button>
      </div>
    </div>

    <div class="p-3 sm:p-5 bg-slate-50 overflow-y-auto flex-1 min-h-0">
      @include('pos.includes.thermal-ticket-body')
    </div>
    
    <!-- Modal Footer Actions -->
    <div class="px-4 sm:px-5 py-3 bg-white border-t border-slate-200 flex justify-between items-center flex-wrap gap-2 shrink-0">
      <button type="button" class="inline-flex items-center h-9 px-4 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs cursor-pointer" onclick="closeKotModal()">Close</button>
      
      <div class="flex items-center gap-2 flex-wrap">
        <button type="button" id="btn-kot-modal-print" class="inline-flex items-center gap-1.5 h-9 px-4 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl transition-all shadow-xs cursor-pointer" onclick="printThermalTicket('both')">
          <i class="fa-solid fa-kitchen-set"></i> Kitchen Copy
        </button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL 2: Single Final Bill Settlement Modal for Table Dine-In & Takeaway -->
<div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden" id="table-settle-modal">
  <div class="bg-white w-full max-w-xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
    <!-- Header -->
    <div class="bg-slate-900 text-white px-6 py-4 flex items-center justify-between">
      <div>
        <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
          <i class="fa-solid fa-receipt text-emerald-400"></i> Final Table Bill Settlement
        </h3>
        <p class="text-xs text-slate-400 mt-0.5" id="settle-modal-subtitle">
          Consolidate all running KOTs into a single bill and release table.
        </p>
      </div>
      <button type="button" onclick="closeTableSettleModal()" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-base cursor-pointer">&times;</button>
    </div>

    <!-- Body -->
    <div class="p-6 overflow-y-auto space-y-4">
      <!-- Session Destination Info Card -->
      <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 flex items-center justify-between flex-wrap gap-2">
        <div>
          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Dining Table</span>
          <span class="text-xs font-black text-slate-900" id="settle-dest-label">Table 1</span>
        </div>
        <div id="settle-room-block">
          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Guest / Attached Room</span>
          <span class="text-xs font-bold text-indigo-700" id="settle-guest-label">Room 102 - Saklin Mustak</span>
        </div>
        <div>
          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">KOTs Consolidated</span>
          <span class="text-xs font-mono font-black text-amber-700" id="settle-kots-badge">2 KOT Tickets</span>
        </div>
      </div>

      <!-- Itemized Table of ALL dishes across all KOTs -->
      <div>
        <div class="flex items-center justify-between mb-2">
          <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">Consolidated Ordered Dishes (All KOTs):</span>
          <span class="text-[11px] text-slate-400 font-medium" id="settle-items-total-qty">0 items</span>
        </div>
        <div class="border border-slate-200 rounded-xl overflow-hidden max-h-48 overflow-y-auto">
          <table class="w-full text-left text-xs border-collapse">
            <thead class="sticky top-0 bg-slate-100/90 text-slate-600 font-bold border-b border-slate-200">
              <tr>
                <th class="px-3 py-2">Dish Item</th>
                <th class="px-3 py-2 text-center w-16">Qty</th>
                <th class="px-3 py-2 text-right w-20">Rate</th>
                <th class="px-3 py-2 text-right w-24">Amount</th>
              </tr>
            </thead>
            <tbody id="settle-items-tbody" class="divide-y divide-slate-100">
              <!-- Rendered dynamically -->
            </tbody>
          </table>
        </div>
      </div>

      <!-- Universal Food Discount inside Settlement Modal -->
      <div class="bg-amber-50/70 border border-amber-200 rounded-xl p-3 space-y-1.5">
        <div class="flex items-center justify-between">
          <label class="text-[11px] font-extrabold text-amber-900 uppercase tracking-wider flex items-center gap-1.5">
            <i class="fa-solid fa-tags text-amber-600"></i> Universal Food Discount (Optional)
          </label>
          <span class="text-[10px] font-semibold text-amber-700">Applies on top of current bill</span>
        </div>
        <div class="flex items-center gap-2">
          <select id="settle-univ-disc-type" onchange="onSettleUniversalDiscountChange()" class="h-8.5 px-2.5 text-xs font-bold rounded-lg border border-amber-300 bg-white text-slate-800 focus:outline-none">
            <option value="percentage">% Off</option>
            <option value="amount">₹ Off</option>
          </select>
          <input type="number" id="settle-univ-disc-val" min="0" step="any" value="0" oninput="onSettleUniversalDiscountChange()" placeholder="0" class="w-full h-8.5 px-3 text-xs font-mono font-bold rounded-lg border border-amber-300 bg-white text-slate-900 focus:outline-none">
        </div>
      </div>

      <!-- Bill Breakdown Card -->
      <div class="bg-slate-50/80 border border-slate-200 rounded-xl p-3.5 space-y-1.5 text-xs">
        <div class="flex justify-between text-slate-500 font-medium">
          <span>Subtotal:</span>
          <span id="settle-subtotal-val" class="font-mono font-bold text-slate-800">₹ 0.00</span>
        </div>
        <div id="row-settle-discount" class="flex justify-between text-rose-700 font-bold hidden">
          <span><i class="fa-solid fa-utensils text-rose-600 mr-1"></i> Food Discount (<span id="settle-disc-rate-val">0%</span>):</span>
          <span id="settle-disc-val" class="font-mono">- ₹ 0.00</span>
        </div>
        <div class="flex justify-between text-slate-500 font-medium" id="row-settle-cgst">
          <span>CGST (<span id="settle-cgst-rate-val">2.5</span>%):</span>
          <span id="settle-cgst-val" class="font-mono">₹ 0.00</span>
        </div>
        <div class="flex justify-between text-slate-500 font-medium" id="row-settle-sgst">
          <span>SGST (<span id="settle-sgst-rate-val">2.5</span>%):</span>
          <span id="settle-sgst-val" class="font-mono">₹ 0.00</span>
        </div>
        <div id="row-settle-universal-discount" class="flex justify-between text-amber-800 font-bold hidden">
          <span><i class="fa-solid fa-tags text-amber-600 mr-1"></i> Universal Discount (<span id="settle-univ-disc-rate-val">0%</span>):</span>
          <span id="settle-univ-disc-val-display" class="font-mono">- ₹ 0.00</span>
        </div>
        <div class="hidden">
          <span id="settle-gst-rate-val">5</span>
          <span id="settle-tax-val">₹ 0.00</span>
        </div>
        <div class="flex justify-between pt-2 border-t border-slate-200 text-sm font-black text-slate-900">
          <span>Final Bill Amount:</span>
          <span id="settle-grand-total-val" class="font-mono text-emerald-600 text-base">₹ 0.00</span>
        </div>
      </div>

      <!-- Payment / Settlement Mode Selection -->
      <div>
        <label class="block text-xs font-black text-slate-800 uppercase tracking-wider mb-2">
          Choose Settlement Mode: *
        </label>
        
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5" id="settle-mode-grid">
          <!-- Option 1: Room Attach (Available for Table Dine-In with room) -->
          <label id="opt-settle-folio" class="settle-mode-card border-2 border-indigo-500 bg-indigo-50/60 rounded-xl p-3 cursor-pointer transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between">
              <span class="text-xs font-black text-indigo-900 flex items-center gap-1.5">
                <i class="fa-solid fa-door-closed text-indigo-600"></i> Room Attach
              </span>
              <input type="radio" name="settle_billing_type" value="Charged to Room Folio" checked class="text-indigo-600">
            </div>
            <div class="mt-2 text-[10.5px] text-indigo-800/90 leading-tight">
              <strong>Unpaid Bill:</strong> Attached to guest room folio. Settle during room checkout.
            </div>
          </label>

          <!-- Option 2: Cash -->
          <label id="opt-settle-cash" class="settle-mode-card border border-slate-200 bg-white hover:bg-slate-50 rounded-xl p-3 cursor-pointer transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between">
              <span class="text-xs font-black text-slate-800 flex items-center gap-1.5">
                <i class="fa-solid fa-money-bill-wave text-emerald-600"></i> Cash Paid
              </span>
              <input type="radio" name="settle_billing_type" value="Cash Paid" class="text-emerald-600">
            </div>
            <div class="mt-2 text-[10.5px] text-slate-500 leading-tight" id="settle-cash-note">
              Paid in Cash on spot. Attached to room as Paid.
            </div>
          </label>

          <!-- Option 3: UPI -->
          <label id="opt-settle-upi" class="settle-mode-card border border-slate-200 bg-white hover:bg-slate-50 rounded-xl p-3 cursor-pointer transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between">
              <span class="text-xs font-black text-slate-800 flex items-center gap-1.5">
                <i class="fa-solid fa-qrcode text-cyan-600"></i> Digital UPI
              </span>
              <input type="radio" name="settle_billing_type" value="Digital UPI / Card Paid" class="text-cyan-600">
            </div>
            <div class="mt-2 text-[10.5px] text-slate-500 leading-tight" id="settle-upi-note">
              Paid via UPI / Card on spot. Attached to room as Paid.
            </div>
          </label>
        </div>
      </div>

      <!-- Optional Customer GSTIN field for Tax Invoice -->
      <div id="settle-gstin-box" class="pt-1">
        <label class="block text-xs font-bold text-slate-700 mb-1">
          Guest / Company GSTIN (Optional for Tax Invoice):
        </label>
        <input type="text" id="settle-customer-gstin" class="w-full h-8.5 px-3 text-xs font-medium uppercase rounded-lg border border-slate-300 bg-white focus:outline-none focus:border-indigo-500" placeholder="e.g. 19ABCDE1234F1Z5">
      </div>
    </div>

    <!-- Footer -->
    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-3">
      <button type="button" onclick="closeTableSettleModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-900 bg-white border border-slate-200 hover:bg-slate-100 transition-colors cursor-pointer">
        Cancel
      </button>
      <button type="button" onclick="confirmTableSettlement()" id="btn-confirm-settlement" class="px-5 py-2.5 rounded-xl text-xs font-extrabold text-white bg-emerald-600 hover:bg-emerald-700 shadow-md transition-all flex items-center gap-2 cursor-pointer">
        <i class="fa-solid fa-check"></i> Confirm Settlement &amp; Print Final Bill
      </button>
    </div>
  </div>
</div>

<!-- MODAL 3: Running KOTs Viewer Modal -->
<div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden" id="running-kots-modal">
  <div class="bg-white w-full max-w-xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[85vh]">
    <div class="bg-slate-900 text-white px-6 py-4 flex items-center justify-between">
      <div>
        <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
          <i class="fa-solid fa-list-check text-amber-400"></i> Active KOT Tickets on Table
        </h3>
        <p class="text-xs text-slate-400 mt-0.5" id="running-kots-modal-subtitle">
          Breakdown of individual kitchen tokens punched for this dining session.
        </p>
      </div>
      <button type="button" onclick="closeRunningKotsModal()" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-base cursor-pointer">&times;</button>
    </div>

    <div class="p-6 overflow-y-auto space-y-4" id="running-kots-modal-content">
      <!-- Dynamic KOT cards rendered here -->
    </div>

    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-2">
      <button type="button" onclick="closeRunningKotsModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 cursor-pointer">
        Close
      </button>
      <div class="flex items-center gap-2">
        <button type="button" onclick="closeRunningKotsModal(); openShiftTableModal();" class="px-4 py-2 rounded-xl text-xs font-bold text-blue-800 bg-blue-50 hover:bg-blue-100 border border-blue-200 cursor-pointer flex items-center gap-1.5">
          <i class="fa-solid fa-arrows-split-up-and-left text-blue-600"></i> Shift Table
        </button>
        <button type="button" onclick="closeRunningKotsModal(); openTableSettleModal();" class="px-4 py-2 rounded-xl text-xs font-extrabold text-white bg-emerald-600 hover:bg-emerald-700 cursor-pointer flex items-center gap-1.5">
          <i class="fa-solid fa-receipt"></i> Proceed to Final Settlement
        </button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: Shift / Transfer Table -->
<div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden" id="shift-table-modal">
  <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col">
    <div class="bg-linear-to-r from-blue-700 to-indigo-700 text-white px-6 py-4 flex items-center justify-between">
      <div>
        <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
          <i class="fa-solid fa-arrows-split-up-and-left text-blue-200"></i> Shift Dining Table
        </h3>
        <p class="text-xs text-blue-100 mt-0.5">
          Move active KOTs and guests to another dining table
        </p>
      </div>
      <button type="button" onclick="closeShiftTableModal()" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-base cursor-pointer">&times;</button>
    </div>

    <div class="p-6 space-y-4">
      <div class="bg-blue-50/70 border border-blue-200 rounded-xl p-3.5 space-y-1">
        <div class="text-[11px] font-bold text-blue-800 uppercase tracking-wide">Current Source Table:</div>
        <div class="text-sm font-black text-blue-950 flex items-center gap-2">
          <i class="fa-solid fa-chair text-blue-600"></i>
          <span id="shift-source-table-name">Table --</span>
        </div>
        <div class="text-xs text-blue-700" id="shift-source-table-details">-- active KOTs</div>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">
          Select Target Table to Shift To: *
        </label>
        <select id="shift-target-table-select" class="w-full h-10 px-3 text-xs font-semibold rounded-xl border border-slate-300 bg-white focus:outline-none focus:border-indigo-500">
          <!-- Populated dynamically -->
        </select>
        <p class="text-[11px] text-slate-500 mt-1">
          All active kitchen order tickets (KOTs) will be transferred to the chosen table.
        </p>
      </div>
    </div>

    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
      <button type="button" onclick="closeShiftTableModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 cursor-pointer">
        Cancel
      </button>
      <button type="button" id="btn-confirm-shift-table" onclick="confirmShiftTable()" class="px-4 py-2 rounded-xl text-xs font-extrabold text-white bg-blue-600 hover:bg-blue-700 shadow-xs cursor-pointer flex items-center gap-1.5">
        <i class="fa-solid fa-arrow-right-arrow-left"></i> Confirm Table Shift
      </button>
    </div>
  </div>
</div>

<!-- MODAL: Edit KOT Items & Quantities -->
<div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden" id="edit-kot-modal">
  <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[85vh]">
    <div class="bg-slate-900 text-white px-6 py-4 flex items-center justify-between">
      <div>
        <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
          <i class="fa-solid fa-pen-to-square text-amber-400"></i> Edit KOT Items
        </h3>
        <p class="text-xs text-slate-400 mt-0.5" id="edit-kot-modal-subtitle">
          Adjust item quantities or remove food items from this KOT
        </p>
      </div>
      <button type="button" onclick="closeEditKotModal()" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-base cursor-pointer">&times;</button>
    </div>

    <div class="p-6 overflow-y-auto space-y-4">
      <!-- Current Items in this KOT -->
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-2">Items Ordered in this KOT:</label>
        <div id="edit-kot-items-list" class="space-y-2 border border-slate-200 rounded-xl p-3 bg-slate-50/50 max-h-60 overflow-y-auto">
          <!-- Dynamic line items -->
        </div>
      </div>

      <!-- Option to add an item to this KOT -->
      <div class="border-t border-slate-200 pt-3">
        <label class="block text-xs font-bold text-slate-700 mb-1.5">Add Item to this KOT:</label>
        <div class="flex gap-2">
          <select id="edit-kot-add-item-select" class="flex-1 h-9 px-3 text-xs font-medium rounded-xl border border-slate-300 bg-white">
            <option value="">-- Choose Menu Item to Add --</option>
            @foreach($menuItems as $mi)
              @php
                $miCode = $mi->code ?: ($mi->storeItem?->sku ?? '');
              @endphp
              <option value="{{ $mi->id }}" data-name="{{ $mi->name }}" data-code="{{ strtolower($mi->code ?? '') }}" data-sku="{{ strtolower($mi->storeItem?->sku ?? '') }}" data-price="{{ $mi->price }}">
                {{ $mi->name }} {{ !empty($miCode) ? '[' . $miCode . ']' : '' }} (₹{{ number_format($mi->price, 0) }})
              </option>
            @endforeach
          </select>
          <button type="button" onclick="addDishToEditKot()" class="px-3.5 h-9 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold flex items-center gap-1 cursor-pointer">
            <i class="fa-solid fa-plus text-[10px]"></i> Add
          </button>
        </div>
      </div>
    </div>

    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
      <button type="button" onclick="closeEditKotModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 cursor-pointer">
        Cancel
      </button>
      <button type="button" id="btn-save-edit-kot" onclick="saveEditKot()" class="px-4 py-2 rounded-xl text-xs font-extrabold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs cursor-pointer flex items-center gap-1.5">
        <i class="fa-solid fa-check"></i> Save Changes
      </button>
    </div>
  </div>
</div>

<!-- MODAL 4: Live Table Management & Status -->
<div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden" id="table-manage-modal">
  <div class="bg-white w-full max-w-4xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[85vh]">
    <div class="bg-slate-50/80 px-6 py-4 border-b border-slate-200/80 flex items-center justify-between">
      <div>
        <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
          <i class="fa-solid fa-chair text-purple-600"></i> Live Restaurant Table Management
        </h3>
        <p class="text-xs text-slate-500 mt-0.5">
          Manage live table occupancy, toggle status between Booked and Available, and track dining capacity in real time.
        </p>
      </div>
      <button type="button" onclick="closeTableManageModal()" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-base cursor-pointer transition-colors">&times;</button>
    </div>

    <!-- Live Status Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 px-6 py-3.5 bg-slate-50/40 border-b border-slate-100">
      <div class="bg-white border border-slate-200 rounded-xl p-3 shadow-2xs">
        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Total Tables</span>
        <div class="text-xl font-extrabold text-slate-900 font-mono mt-0.5" id="tm-total-count">{{ count($allTables) }}</div>
      </div>
      <div class="bg-emerald-50/60 border border-emerald-200 rounded-xl p-3 shadow-2xs">
        <span class="text-[10px] font-bold text-emerald-700 uppercase tracking-wider block">Available</span>
        <div class="text-xl font-extrabold text-emerald-700 font-mono mt-0.5" id="tm-available-count">{{ $allTables->where('status', 'available')->count() }}</div>
      </div>
      <div class="bg-amber-50/60 border border-amber-200 rounded-xl p-3 shadow-2xs">
        <span class="text-[10px] font-bold text-amber-700 uppercase tracking-wider block">Booked / Occupied</span>
        <div class="text-xl font-extrabold text-amber-700 font-mono mt-0.5" id="tm-booked-count">{{ $allTables->where('status', 'booked')->count() }}</div>
      </div>
      <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 shadow-2xs">
        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Inactive</span>
        <div class="text-xl font-extrabold text-slate-600 font-mono mt-0.5" id="tm-inactive-count">{{ $allTables->where('status', 'inactive')->count() }}</div>
      </div>
    </div>

    <!-- Tables Table -->
    <div class="p-0 overflow-y-auto flex-1">
      <table class="w-full text-left border-collapse text-xs">
        <thead class="sticky top-0 z-10">
          <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[11px] font-bold border-b border-slate-200">
            <th class="px-4 py-3">Table Number</th>
            <th class="px-4 py-3">Table Name / Area</th>
            <th class="px-4 py-3">Current Status</th>
            <th class="px-4 py-3 text-right">Quick Status Change</th>
          </tr>
        </thead>
        <tbody id="pos-table-manage-tbody" class="divide-y divide-slate-100">
          @forelse($allTables as $t)
            <tr data-table-id="{{ $t->id }}" class="hover:bg-slate-50/80 transition-colors">
              <td class="px-4 py-3 font-extrabold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-chair text-xs {{ $t->status === 'available' ? 'text-emerald-500' : ($t->status === 'booked' ? 'text-amber-500' : 'text-slate-400') }}"></i>
                {{ $t->table_number }}
              </td>
              <td class="px-4 py-3 text-slate-700 font-medium">
                {{ $t->table_name }}
              </td>
              <td class="px-4 py-3" id="tm-badge-td-{{ $t->id }}">
                @if($t->status === 'available')
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Available
                  </span>
                @elseif($t->status === 'booked')
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Booked
                  </span>
                @else
                  <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Inactive
                  </span>
                @endif
              </td>
              <td class="px-4 py-3 text-right" id="tm-action-td-{{ $t->id }}">
                <div class="inline-flex items-center gap-2">
                  <select class="h-8 text-xs font-semibold rounded-lg border border-slate-200 bg-white px-2 py-1 text-slate-700 focus:outline-none focus:border-indigo-500 cursor-pointer" onchange="updateLiveTableStatus({{ $t->id }}, this.value)">
                    <option value="available" {{ $t->status === 'available' ? 'selected' : '' }}>Available (Free)</option>
                    <option value="booked" {{ $t->status === 'booked' ? 'selected' : '' }}>Booked</option>
                    <option value="inactive" {{ $t->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                  </select>
                  @if($t->status === 'booked')
                    <button type="button" class="inline-flex items-center gap-1 h-8 px-2.5 text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg transition-colors cursor-pointer" onclick="updateLiveTableStatus({{ $t->id }}, 'available')">
                      <i class="fa-solid fa-check text-[10px]"></i> Free Table
                    </button>
                  @elseif($t->status === 'available')
                    <button type="button" class="inline-flex items-center gap-1 h-8 px-2.5 text-xs font-bold text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-lg transition-colors cursor-pointer" onclick="updateLiveTableStatus({{ $t->id }}, 'booked')">
                      <i class="fa-solid fa-chair text-[10px]"></i> Mark Booked
                    </button>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="4" class="text-center text-slate-400 py-8">No tables found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="px-6 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex items-center justify-between">
      <a href="{{ route('admin.utilities.frontoffice.table-manage.index') }}" target="_blank" class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 hover:text-indigo-800 transition-colors">
        <i class="fa-solid fa-gear"></i> Open Full Admin Table Master
      </a>
      <button type="button" class="inline-flex items-center h-9 px-4 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs cursor-pointer" onclick="closeTableManageModal()">Close</button>
    </div>
  </div>
</div>

@endsection

@push('scripts')
<script>
  // State variables
  const posGstRate = {{ (float) ($defaultGstPos ?? 5.00) }};
  let cart = [];
  let currentOrderType = 'Room Dining';
  let currentBillingType = 'Charged to Room Folio';
  let selectedTableId = null;
  let selectedRoomId = null;
  let activeSessionMode = 'table';

  // Active table & room sessions data provided from backend
  let tableSessions = @json($tableSessions ?? []);
  let roomSessions = @json($roomSessions ?? []);
  let allTablesData = @json($allTables ?? []);
  let isSyncingRooms = false;

  // Sync room selectors between Header and Cart
  function syncRoomSelectors(val) {
    if (isSyncingRooms) return;
    isSyncingRooms = true;
    try {
      const strVal = (val !== null && val !== undefined) ? String(val) : '';
      selectedRoomId = strVal || null;
      if (typeof $ !== 'undefined') {
        if ($('#pos-room-select').length && $('#pos-room-select').val() !== strVal) {
          $('#pos-room-select').val(strVal).trigger('change');
        }
        if ($('#cart-room-folio-select').length && $('#cart-room-folio-select').val() !== strVal) {
          $('#cart-room-folio-select').val(strVal).trigger('change');
        }
      } else {
        const headRm = document.getElementById('pos-room-select');
        const cartRm = document.getElementById('cart-room-folio-select');
        if (headRm && headRm.value !== strVal) headRm.value = strVal;
        if (cartRm && cartRm.value !== strVal) cartRm.value = strVal;
      }
    } finally {
      isSyncingRooms = false;
    }
    if (typeof updateRoomCardsDom === 'function') updateRoomCardsDom();
    if (typeof renderActiveTableSessionBox === 'function') renderActiveTableSessionBox();
    renderCart();
    syncIndirectOrderMode();
  }

  function onCartRoomChange(val) {
    const privChk = document.getElementById('pos-has-privilege');
    const compSel = document.getElementById('pos-company-select');
    if (compSel) {
      delete compSel.dataset.manualOverride;
      if (!val) compSel.value = '';
    }
    if (privChk) {
      delete privChk.dataset.manualOverride;
      if (!val) {
        privChk.checked = false;
        const pBox = document.getElementById('pos-privilege-box');
        if (pBox) pBox.style.display = 'none';
        const pNo = document.getElementById('pos-priv-no');
        const pVal = document.getElementById('pos-priv-food-val');
        if (pNo) pNo.value = '';
        if (pVal) pVal.value = '0';
      }
    }
    syncRoomSelectors(val);
    renderCart();
  }

  function getSelectedRoomId() {
    const cartRm = document.getElementById('cart-room-folio-select');
    const headRm = document.getElementById('pos-room-select');
    return (cartRm && cartRm.value) ? cartRm.value : (headRm && headRm.value ? headRm.value : null);
  }

  function syncIndirectOrderMode() {
    const roomId = getSelectedRoomId();
    const billingOpts = document.getElementById('room-dining-billing-options');
    const billFolio = document.getElementById('bill-folio');
    const billCash = document.getElementById('bill-cash');
    const billDigital = document.getElementById('bill-digital');
    const tableKotNote = document.getElementById('table-kot-mode-note');
    const folioBox = document.getElementById('room-folio-picker-box');

    if (folioBox) folioBox.style.display = 'block';

    if (selectedTableId) {
      // Case 3: Table Dine-in (with or without Room Guest)
      currentOrderType = 'Table Dine-in';
      if (billingOpts) billingOpts.style.display = 'none';
      if (tableKotNote) tableKotNote.style.display = 'block';
    } else if (roomId) {
      // Case 2: Room Guest selected (no Table) -> Room Dining (Room Attach ONLY)
      currentOrderType = 'Room Dining';
      if (tableKotNote) tableKotNote.style.display = 'none';
      if (billingOpts) billingOpts.style.display = 'block';
      if (billFolio) billFolio.style.display = 'block';
      if (billCash) billCash.style.display = 'none';
      if (billDigital) billDigital.style.display = 'none';
      setBillingType('Charged to Room Folio');
    } else {
      // Case 1: No Room & No Table -> Takeaway (All settlement options EXCEPT Room Attach)
      currentOrderType = 'Takeaway';
      if (tableKotNote) tableKotNote.style.display = 'none';
      if (billingOpts) billingOpts.style.display = 'block';
      if (billFolio) billFolio.style.display = 'none';
      if (billCash) billCash.style.display = 'block';
      if (billDigital) billDigital.style.display = 'block';
      if (currentBillingType === 'Charged to Room Folio') {
        setBillingType('Cash Paid');
      }
    }

    renderActiveTableSessionBox();
    updateRoomPickerNote();
    updateActiveTableIndicator();
  }

  function togglePosPrivilegeBox() {
    const chk = document.getElementById('pos-has-privilege');
    const box = document.getElementById('pos-privilege-box');
    if (chk) {
      chk.dataset.manualOverride = '1';
      if (box) {
        box.classList.remove('hidden');
        box.style.display = chk.checked ? 'block' : 'none';
      }
    }
    renderCart();
  }

  function onPosCompanyChange() {
    const sel = document.getElementById('pos-company-select');
    if (sel) sel.dataset.manualOverride = '1';
    const opt = (sel && sel.selectedIndex >= 0) ? sel.options[sel.selectedIndex] : null;
    const typeSel = document.getElementById('pos-priv-food-type');
    const valInp = document.getElementById('pos-priv-food-val');
    if (opt && opt.value) {
      const fType = opt.getAttribute('data-food-discount') || 'percentage';
      const fVal = parseFloat(opt.getAttribute('data-food-value') || 0);
      if (typeSel) typeSel.value = fType;
      if (valInp) valInp.value = fVal > 0 ? fVal : 0;
    } else if (valInp) {
      valInp.value = 0;
    }
    renderCart();
  }

  async function lookupPosPrivilege() {
    const code = document.getElementById('pos-priv-no')?.value?.trim();
    if (!code) {
      if (typeof Swal !== 'undefined') Swal.fire({ icon: 'warning', title: 'Card # Required', text: 'Please enter Privilege Card number or mobile.' });
      return;
    }
    try {
      const res = await fetch(`{{ route('frontoffice.reserve.lookup-privilege') }}?privilege_number=${encodeURIComponent(code)}`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      const m = data.member || data.data;
      if (data.success && m) {
        document.getElementById('pos-priv-no').value = m.privilege_number || code;
        document.getElementById('pos-priv-food-type').value = m.food_discount_type || 'percentage';
        document.getElementById('pos-priv-food-val').value = m.food_discount_value || 0;
        const chk = document.getElementById('pos-has-privilege');
        if (chk) {
          chk.checked = true;
          chk.dataset.manualOverride = '1';
        }
        document.getElementById('pos-privilege-box')?.classList.remove('hidden');
        const pBox = document.getElementById('pos-privilege-box');
        if (pBox) pBox.style.display = 'block';
        renderCart();
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'success', title: 'Privilege Applied!', text: `Card ${m.privilege_number} food discount applied.`, timer: 1400, showConfirmButton: false });
        }
      } else {
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'info', title: 'Not Found', text: data.message || 'Privilege card not found. You can enter Food Discount manually.' });
        }
      }
    } catch (e) {
      if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: 'Error', text: 'Failed to lookup privilege card.' });
    }
  }

  function onPosPrivilegeDiscountChange() {
    renderCart();
  }

  function getPosFoodDiscount(subtotal) {
    const type = document.getElementById('pos-priv-food-type')?.value || 'percentage';
    const val = parseFloat(document.getElementById('pos-priv-food-val')?.value || 0);
    if (!(val > 0)) {
      return { amount: 0, type, value: 0, label: '0%' };
    }
    const amount = type === 'amount'
      ? Math.min(subtotal, Math.round(val))
      : Math.round((subtotal * val) / 100);
    const label = type === 'amount' ? `₹${Math.round(val).toLocaleString('en-IN')}` : `${val}%`;
    return { amount, type, value: val, label };
  }

  function getUniversalDiscount(grossTotal) {
    const type = document.getElementById('pos-univ-disc-type')?.value || 'percentage';
    const val = parseFloat(document.getElementById('pos-univ-disc-val')?.value || 0);
    if (!(val > 0) || grossTotal <= 0) {
      return { amount: 0, type, value: 0, label: '0%' };
    }
    const amount = type === 'amount'
      ? Math.min(grossTotal, Math.round(val))
      : Math.min(grossTotal, Math.round((grossTotal * val) / 100));
    const label = type === 'amount' ? `₹${Math.round(val).toLocaleString('en-IN')}` : `${val}%`;
    return { amount, type, value: val, label };
  }

  function onUniversalDiscountChange() {
    renderCart();
  }

  // Live note updating for Room Folio vs Cash/UPI Direct
  function updateRoomPickerNote() {
    const box = document.getElementById('room-folio-picker-box');
    const title = document.getElementById('room-picker-title');
    const badge = document.getElementById('room-picker-badge');
    const note = document.getElementById('room-picker-info-note');
    const cartRm = document.getElementById('cart-room-folio-select');
    const selectedOpt = (cartRm && cartRm.selectedIndex >= 0) ? cartRm.options[cartRm.selectedIndex] : null;
    const roomId = cartRm ? cartRm.value : '';
    const roomNo = selectedOpt ? selectedOpt.getAttribute('data-room') : '';
    const guestName = selectedOpt ? selectedOpt.getAttribute('data-guest') : '';
    const hasFoodAdv = selectedOpt && selectedOpt.getAttribute('data-has-food-adv') === '1';
    const foodAdvTotal = hasFoodAdv ? (parseFloat(selectedOpt.getAttribute('data-food-adv')) || 0) : 0;
    const remAdv = hasFoodAdv ? (parseFloat(selectedOpt.getAttribute('data-rem-adv')) || 0) : 0;

    const hasFoodDisc = selectedOpt && selectedOpt.getAttribute('data-has-food-discount') === '1';
    const foodDiscType = hasFoodDisc ? (selectedOpt.getAttribute('data-food-discount') || 'percentage') : null;
    const foodDiscVal = hasFoodDisc ? (parseFloat(selectedOpt.getAttribute('data-food-value')) || 0) : 0;

    let subtotal = Math.round(cart.reduce((acc, i) => acc + (i.price * i.qty), 0));

    // Auto-populate Company, Privilege & Food Discount if room is selected
    const compSel = document.getElementById('pos-company-select');
    const privChk = document.getElementById('pos-has-privilege');
    const privBox = document.getElementById('pos-privilege-box');
    const privNoInp = document.getElementById('pos-priv-no');
    const privTypeSel = document.getElementById('pos-priv-food-type');
    const privValInp = document.getElementById('pos-priv-food-val');

    const roomCompanyId = (selectedOpt && selectedOpt.value) ? (selectedOpt.getAttribute('data-company-id') || '') : '';
    const roomHasPrivilege = (selectedOpt && selectedOpt.value && selectedOpt.getAttribute('data-has-privilege') === '1');

    if (compSel && !compSel.dataset.manualOverride) {
      compSel.value = roomCompanyId;
      if (roomCompanyId && (!compSel.value || compSel.value !== roomCompanyId)) {
        compSel.value = '';
      }
    }

    if (selectedOpt && selectedOpt.value && (roomHasPrivilege || roomCompanyId || hasFoodDisc)) {
      const pNo = selectedOpt.getAttribute('data-priv-no') || '';
      const pType = roomHasPrivilege
        ? (selectedOpt.getAttribute('data-priv-food-type') || foodDiscType || 'percentage')
        : (foodDiscType || 'percentage');
      const pVal = roomHasPrivilege
        ? (parseFloat(selectedOpt.getAttribute('data-priv-food-val')) || foodDiscVal || 0)
        : (foodDiscVal || 0);

      if (privChk && !privChk.dataset.manualOverride) {
        privChk.checked = roomHasPrivilege;
        if (privBox) {
          privBox.classList.remove('hidden');
          privBox.style.display = roomHasPrivilege ? 'block' : 'none';
        }
        if (privNoInp) privNoInp.value = roomHasPrivilege ? pNo : '';
        if (privTypeSel) privTypeSel.value = pType;
        if (privValInp) privValInp.value = pVal > 0 ? pVal : 0;
      }
    } else if (privChk && !privChk.dataset.manualOverride) {
      privChk.checked = false;
      if (privBox) privBox.style.display = 'none';
      if (privNoInp) privNoInp.value = '';
      if (privValInp && !(compSel && compSel.value)) privValInp.value = 0;
    }

    const discInfo = getPosFoodDiscount(subtotal);
    const taxableSubtotal = Math.max(0, Math.round(subtotal - discInfo.amount));
    const tax = Math.round((taxableSubtotal * posGstRate) / 100);
    const grossTotal = Math.round(taxableSubtotal + tax);
    const univDiscInfo = getUniversalDiscount(grossTotal);
    const actualTotal = Math.max(0, Math.round(grossTotal - univDiscInfo.amount));
    const grandFmt = '₹ ' + actualTotal.toLocaleString('en-IN');
    const btnLabel = document.getElementById('btn-order-label');
    const btnIcon = document.getElementById('btn-order-icon');

    // 1. Scenario: Table Dine-in (Multiple KOT flow)
    if (currentOrderType === 'Table Dine-in') {
      const sess = selectedTableId ? tableSessions[selectedTableId] : null;
      const kotSeq = sess ? (sess.kots_count + 1) : 1;

      if (btnIcon) btnIcon.className = 'fa-solid fa-kitchen-set';

      if (cart.length > 0) {
        if (btnLabel) btnLabel.textContent = `Send KOT #${kotSeq} to Kitchen (${cart.length} item${cart.length > 1 ? 's' : ''})`;
      } else if (sess) {
        if (btnLabel) btnLabel.textContent = `Settle Table Bill & Free Table (${sess.kots_count} KOTs • ₹${Number(sess.total_amount).toLocaleString('en-IN')})`;
      } else {
        if (btnLabel) btnLabel.textContent = `Send KOT #1 to Kitchen`;
      }

      if (box) box.style.display = 'block';
      if (title) title.innerHTML = '<span class="flex items-center gap-1.5"><i class="fa-solid fa-door-open text-emerald-600"></i> Residing Guest Room (for Table KOT) <span class="text-[10px] font-semibold text-slate-500">(Optional)</span></span>';
      if (badge) {
        badge.textContent = sess ? 'Active Session Room' : 'Optional';
        badge.className = 'text-[10px] bg-indigo-100 text-indigo-800 px-2 py-0.5 rounded-full font-bold';
      }
      if (note) {
        if (roomId && roomNo) {
          note.innerHTML = `<span class="text-emerald-800 font-semibold text-xs flex items-center gap-1.5"><i class="fa-solid fa-circle-check text-emerald-600"></i> Linked to <strong>Room ${roomNo} (${guestName})</strong>. Multiple KOTs can be placed. Single bill will be settled at conclusion.</span>`;
        } else {
          note.innerHTML = `<span class="text-slate-500 font-medium text-xs flex items-center gap-1.5"><i class="fa-solid fa-circle-info text-indigo-500"></i> Optional: Select a guest room to tag dining KOTs to their stay.</span>`;
        }
      }
      return;
    }

    if (currentOrderType === 'Takeaway') {
      if (btnIcon) btnIcon.className = 'fa-solid fa-bag-shopping';
      if (btnLabel) btnLabel.textContent = `Place Takeaway Order (${grandFmt})`;
      if (box) box.style.display = 'block';
      if (title) title.innerHTML = '<span class="flex items-center gap-1.5"><i class="fa-solid fa-door-open text-emerald-600"></i> Residing Guest Room (for Table KOT) <span class="text-[10px] font-semibold text-slate-500">(Optional)</span></span>';
      if (badge) {
        badge.textContent = 'Optional';
        badge.className = 'text-[10px] bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full font-bold';
      }
      if (note) {
        note.innerHTML = `<span class="text-amber-700 font-semibold text-xs flex items-center gap-1.5"><i class="fa-solid fa-bag-shopping text-amber-600"></i> Takeaway Mode: Settle via Cash or UPI/Card (No Room Attach).</span>`;
      }
      return;
    }

    // 2. Scenario: Room Dining (Multiple KOTs per Room -> Single RMF Bill)
    const rmSess = roomId ? roomSessions[roomId] : null;
    const rmKotSeq = rmSess ? (rmSess.kots_count + 1) : 1;

    if (cart.length > 0) {
      if (btnIcon) btnIcon.className = 'fa-solid fa-kitchen-set';
      if (btnLabel) btnLabel.textContent = `Send KOT #${rmKotSeq} to Room (${cart.length} item${cart.length > 1 ? 's' : ''})`;
    } else if (rmSess) {
      if (btnIcon) btnIcon.className = 'fa-solid fa-file-invoice-dollar';
      if (btnLabel) btnLabel.textContent = `Generate RMF Bill (${rmSess.kots_count} KOTs • ₹${Math.round(Number(rmSess.net_total || rmSess.total_amount || 0)).toLocaleString('en-IN')})`;
    } else {
      if (btnIcon) btnIcon.className = 'fa-solid fa-kitchen-set';
      if (btnLabel) btnLabel.textContent = `Send KOT #1 to Kitchen`;
    }

    if (currentBillingType === 'Charged to Room Folio') {
      if (box) box.style.display = 'block';
      if (title) title.innerHTML = '<span class="flex items-center gap-1.5"><i class="fa-solid fa-door-open text-emerald-600"></i> Select Room to Charge Folio: *</span>';
      if (badge) {
        if (hasFoodAdv) {
          badge.textContent = `Food Advance (₹${foodAdvTotal.toLocaleString()})`;
          badge.className = 'text-[10px] bg-emerald-200 text-emerald-900 px-2 py-0.5 rounded-full font-bold border border-emerald-300';
        } else {
          badge.textContent = rmSess ? `${rmSess.kots_count} KOTs Active` : 'Room Folio Ledger';
          badge.className = 'text-[10px] bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full font-bold';
        }
      }

      if (note) {
        if (roomId && roomNo) {
          note.innerHTML = '';
        } else {
          note.innerHTML = `<span class="text-rose-600 font-semibold text-xs flex items-center gap-1.5"><i class="fa-solid fa-circle-exclamation"></i> Please select a Room (from Rooms tab or dropdown) to punch KOTs.</span>`;
        }
      }
    } else {
      // Cash or UPI
      const isCash = (currentBillingType === 'Cash Paid');
      const modeName = isCash ? 'Cash' : 'UPI / Card';
      if (note) {
        if (roomId && roomNo) {
          note.innerHTML = `<span class="text-emerald-800 font-semibold text-xs flex items-center gap-1.5"><i class="fa-solid fa-circle-check text-emerald-600"></i> Room ${roomNo} (${guestName}) • Settlement via ${modeName} when generating bill.</span>`;
        } else {
          note.innerHTML = `<span class="text-slate-500 text-[11px]"><i class="fa-solid fa-circle-info"></i> Select a Room to punch KOTs and settle via ${modeName}.</span>`;
        }
      }
    }
  }

  // Initialize Select2 Dropdowns
  $(document).ready(function() {
    if (typeof $.fn.select2 !== 'undefined') {
      $('#pos-room-select').select2({
        width: '280px',
        placeholder: 'Search Room # or Guest Name...',
        allowClear: true
      }).on('change', function(e) {
        if (!isSyncingRooms) {
          syncRoomSelectors($(this).val() || '');
        }
      });

      $('#cart-room-folio-select').select2({
        width: '100%',
        placeholder: 'Search Room # or Guest Name...',
        allowClear: true
      }).on('change', function(e) {
        if (!isSyncingRooms) {
          syncRoomSelectors($(this).val() || '');
        }
      });

      $('#edit-kot-add-item-select').select2({
        width: '100%',
        placeholder: 'Search food by name or code...',
        allowClear: true,
        dropdownParent: $('#edit-kot-modal'),
        matcher: posFoodSelect2Matcher
      });
    }

    const urlParams = new URLSearchParams(window.location.search);
    const qRoomId = urlParams.get('room_id');
    const qRoomNo = urlParams.get('room');
    let targetRoomVal = null;
    if (qRoomId && $(`#pos-room-select option[value="${qRoomId}"]`).length) {
      targetRoomVal = qRoomId;
    } else if (qRoomNo) {
      const opt = $(`#pos-room-select option[data-room="${qRoomNo}"]`);
      if (opt.length) {
        targetRoomVal = opt.val();
      }
    } else if (qRoomId) {
      targetRoomVal = qRoomId;
    }

    if (targetRoomVal) {
      setTimeout(() => {
        syncRoomSelectors(targetRoomVal);
        switchRightView('menu');
      }, 50);
    } else {
      syncIndirectOrderMode();
      switchRightView('tables');
    }
  });

  // 1. Order Type Switching
  function selectOrderType(type) {
    currentOrderType = type;
    document.querySelectorAll('.pos-order-type-btn').forEach(b => {
      b.className = 'pos-order-type-btn px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition-all cursor-pointer';
    });
    
    const tableGrp = document.getElementById('table-select-group');
    const takeawayGrp = document.getElementById('takeaway-name-group');
    const folioBox = document.getElementById('room-folio-picker-box');
    const takeawayCustBox = document.getElementById('takeaway-customer-box');
    const roomDiningBillingOpts = document.getElementById('room-dining-billing-options');
    const tableKotNote = document.getElementById('table-kot-mode-note');

    if (type === 'Room Dining') {
      // Room Dining: Multiple KOTs per room -> Single RMF Bill
      const btn = document.getElementById('type-room');
      if (btn) btn.className = 'pos-order-type-btn px-3 py-1.5 rounded-lg text-xs font-bold transition-all bg-white text-emerald-700 shadow-xs cursor-pointer';
      
      if (tableGrp) tableGrp.style.display = 'none';
      if (takeawayGrp) takeawayGrp.style.display = 'none';
      if (takeawayCustBox) takeawayCustBox.style.display = 'none';
      if (folioBox) folioBox.style.display = 'block';
      if (roomDiningBillingOpts) roomDiningBillingOpts.style.display = 'block';
      if (tableKotNote) tableKotNote.style.display = 'none';
      
      selectedTableId = null;
      const cartRm = document.getElementById('cart-room-folio-select');
      selectedRoomId = (cartRm && cartRm.value) ? cartRm.value : selectedRoomId;
      renderActiveTableSessionBox();
      setBillingType('Charged to Room Folio');
      if (!selectedRoomId) {
        switchRightView('rooms');
      } else {
        switchRightView('menu');
      }
      updateActiveTableIndicator();

    } else if (type === 'Table Dine-in') {
      // Scenario 2: Room-wise guest with table, supports multiple KOTs, settled at end
      const btn = document.getElementById('type-dinein');
      if (btn) btn.className = 'pos-order-type-btn px-3 py-1.5 rounded-lg text-xs font-bold transition-all bg-white text-emerald-700 shadow-xs cursor-pointer';
      
      if (tableGrp) tableGrp.style.display = 'none';
      if (takeawayGrp) takeawayGrp.style.display = 'none';
      if (takeawayCustBox) takeawayCustBox.style.display = 'none';
      if (folioBox) folioBox.style.display = 'block';
      if (roomDiningBillingOpts) roomDiningBillingOpts.style.display = 'none';
      if (tableKotNote) tableKotNote.style.display = 'block';

      renderActiveTableSessionBox();
      updateRoomPickerNote();
      if (!selectedTableId) {
        switchRightView('tables');
      } else {
        switchRightView('menu');
      }
      updateActiveTableIndicator();

    } else if (type === 'Takeaway') {
      // Scenario 3: Outside guest with table, supports multiple KOTs, settled via Cash/UPI
      const btn = document.getElementById('type-takeaway');
      if (btn) btn.className = 'pos-order-type-btn px-3 py-1.5 rounded-lg text-xs font-bold transition-all bg-white text-emerald-700 shadow-xs cursor-pointer';
      
      if (tableGrp) tableGrp.style.display = 'none';
      if (takeawayGrp) takeawayGrp.style.display = 'none';
      if (folioBox) folioBox.style.display = 'block';
      if (takeawayCustBox) takeawayCustBox.style.display = 'block';
      if (roomDiningBillingOpts) roomDiningBillingOpts.style.display = 'none';
      if (tableKotNote) tableKotNote.style.display = 'block';

      renderActiveTableSessionBox();
      updateRoomPickerNote();
      updateActiveTableIndicator();
    }
  }

  // 2. Billing Type Switching (for Room Dining)
  function setBillingType(bType) {
    currentBillingType = bType;
    document.querySelectorAll('.billing-pill').forEach(p => {
      p.className = 'billing-pill px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 text-center cursor-pointer transition-all border border-slate-200 bg-white hover:bg-slate-50';
    });
    
    const activePillClass = 'billing-pill active px-3 py-2 rounded-xl text-xs font-bold text-center cursor-pointer transition-all border border-emerald-300 bg-emerald-50 text-emerald-700 shadow-xs';

    if (bType === 'Charged to Room Folio') {
      const el = document.getElementById('bill-folio');
      if (el) el.className = activePillClass;
    } else if (bType === 'Cash Paid') {
      const el = document.getElementById('bill-cash');
      if (el) el.className = activePillClass;
    } else if (bType === 'Digital UPI / Card Paid') {
      const el = document.getElementById('bill-digital');
      if (el) el.className = activePillClass;
    }
    updateRoomPickerNote();
  }

  // 3. Table Pill / Card / Dropdown Interaction
  function onTablePillClick(tableId, autoSwitch = true) {
    if (currentOrderType === 'Room Dining') {
      selectOrderType('Table Dine-in');
    }
    selectedTableId = tableId;

    // Sync select dropdown
    const sel = document.getElementById('pos-table-select');
    if (sel) {
      sel.value = tableId;
      if (typeof $ !== 'undefined') {
        $(sel).val(tableId).trigger('change.select2Sync');
      }
    }

    highlightSelectedTablePill();
    syncIndirectOrderMode();

    if (autoSwitch) {
      switchRightView('menu');
      if (typeof PmsAlert !== 'undefined') {
        const tblObj = allTablesData.find(t => t.id == tableId);
        const name = tblObj ? `${tblObj.table_number} (${tblObj.table_name})` : `Table #${tableId}`;
        PmsAlert.toast(`Selected ${name} - Select dishes from menu`, 'info');
      }
    }
  }

  function onTableCardClick(tableId) {
    onTablePillClick(tableId, true);
  }

  function onTableSelectDropdownChange(val) {
    selectedTableId = val ? parseInt(val, 10) : null;
    highlightSelectedTablePill();
    syncIndirectOrderMode();
    if (selectedTableId) {
      switchRightView('menu');
    }
  }

  function switchRightView(view) {
    const tablesView = document.getElementById('pos-right-tables-view');
    const roomsView = document.getElementById('pos-right-rooms-view');
    const menuView = document.getElementById('pos-right-menu-view');
    const tabTables = document.getElementById('pos-tab-tables');
    const tabRooms = document.getElementById('pos-tab-rooms');
    const tabMenu = document.getElementById('pos-tab-menu');
    const searchWrapper = document.getElementById('menu-search-wrapper');
    const tableFilterPills = document.getElementById('table-filter-pills');

    const inactiveTabClass = 'px-3.5 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition-all cursor-pointer flex items-center gap-1.5';
    const activeTabClass = 'px-3.5 py-1.5 rounded-lg text-xs font-extrabold transition-all cursor-pointer flex items-center gap-1.5 bg-white text-emerald-700 shadow-xs';

    if (tablesView) tablesView.style.display = (view === 'tables') ? 'block' : 'none';
    if (roomsView) roomsView.style.display = (view === 'rooms') ? 'block' : 'none';
    if (menuView) menuView.style.display = (view === 'menu') ? 'block' : 'none';

    if (tabTables) tabTables.className = (view === 'tables') ? activeTabClass : inactiveTabClass;
    if (tabRooms) tabRooms.className = (view === 'rooms') ? activeTabClass : inactiveTabClass;
    if (tabMenu) tabMenu.className = (view === 'menu') ? activeTabClass : inactiveTabClass;

    if (searchWrapper) searchWrapper.style.display = (view === 'menu') ? 'block' : 'none';
    if (tableFilterPills) tableFilterPills.style.display = (view === 'tables') ? 'flex' : 'none';
    updateActiveTableIndicator();
  }

  function onRoomCardClick(roomId) {
    const rid = String(roomId);
    selectedRoomId = rid;
    selectedTableId = null;

    if (currentOrderType !== 'Room Dining') {
      currentOrderType = 'Room Dining';
      document.querySelectorAll('.pos-order-type-btn').forEach(b => {
        b.className = 'pos-order-type-btn px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-600 hover:text-slate-900 transition-all cursor-pointer';
      });
      const btn = document.getElementById('type-room');
      if (btn) btn.className = 'pos-order-type-btn px-3 py-1.5 rounded-lg text-xs font-bold transition-all bg-white text-emerald-700 shadow-xs cursor-pointer';
      const tableGrp = document.getElementById('table-select-group');
      const takeawayGrp = document.getElementById('takeaway-name-group');
      const takeawayCustBox = document.getElementById('takeaway-customer-box');
      const folioBox = document.getElementById('room-folio-picker-box');
      const roomDiningBillingOpts = document.getElementById('room-dining-billing-options');
      const tableKotNote = document.getElementById('table-kot-mode-note');
      if (tableGrp) tableGrp.style.display = 'none';
      if (takeawayGrp) takeawayGrp.style.display = 'none';
      if (takeawayCustBox) takeawayCustBox.style.display = 'none';
      if (folioBox) folioBox.style.display = 'block';
      if (roomDiningBillingOpts) roomDiningBillingOpts.style.display = 'block';
      if (tableKotNote) tableKotNote.style.display = 'none';
      setBillingType('Charged to Room Folio');
    }

    syncRoomSelectors(rid);
    renderActiveTableSessionBox();
    updateRoomCardsDom();
    switchRightView('menu');
  }

  function updateRoomCardsDom() {
    document.querySelectorAll('.room-grid-card').forEach(card => {
      const rid = card.getAttribute('data-room-id');
      const sess = roomSessions[rid];
      const hasKots = !!(sess && sess.kots_count > 0);
      const isSelected = (selectedRoomId && String(selectedRoomId) === String(rid));
      card.setAttribute('data-has-kots', hasKots ? '1' : '0');

      const pill = card.querySelector('.room-status-pill');
      if (pill) {
        pill.textContent = hasKots ? `● KOT (${sess.kots_count})` : '● Active';
        pill.className = `room-status-pill shrink-0 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold ${hasKots ? 'bg-amber-200 text-amber-900' : 'bg-indigo-100 text-indigo-800'}`;
      }

      const ringClass = isSelected ? ' ring-2 ring-indigo-500 ring-offset-1' : '';
      card.className = `room-grid-card group relative flex flex-col justify-between p-3.5 rounded-2xl border-2 text-left transition-all cursor-pointer shadow-2xs hover:shadow-md ${hasKots ? 'bg-amber-50/80 border-amber-300 hover:border-amber-500' : 'bg-indigo-50/40 border-indigo-200 hover:border-indigo-400'}${ringClass}`;
    });
  }

  function filterTableGrid(filter, btn) {
    document.querySelectorAll('.table-filter-btn').forEach(b => {
      b.className = 'table-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition-colors cursor-pointer';
    });
    if (btn) {
      btn.className = 'table-filter-btn px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-900 text-white shadow-2xs transition-colors cursor-pointer';
    }
    const cards = document.querySelectorAll('.pos-table-grid-card');
    cards.forEach(card => {
      const isBooked = card.getAttribute('data-is-booked') === '1';
      const status = card.getAttribute('data-status');
      if (filter === 'all') {
        card.style.display = 'flex';
      } else if (filter === 'available') {
        card.style.display = (!isBooked && status === 'available') ? 'flex' : 'none';
      } else if (filter === 'booked') {
        card.style.display = isBooked ? 'flex' : 'none';
      }
    });
  }

  function updateActiveTableIndicator() {
    const leftInd = document.getElementById('active-table-left-indicator');
    const breadcrumbName = document.getElementById('menu-breadcrumb-table-name');
    const breadcrumbStatus = document.getElementById('menu-breadcrumb-table-status');

    if (currentOrderType === 'Room Dining') {
      if (leftInd) {
        leftInd.innerHTML = `
          <div class="flex items-center justify-between p-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70">
            <div class="flex items-center gap-2">
              <div class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-sm shrink-0">
                <i class="fa-solid fa-bell-concierge"></i>
              </div>
              <div>
                <div class="text-xs font-black text-slate-900">In-Room Dining POS</div>
                <div class="text-[10px] text-emerald-700 font-semibold">Billed to Checked-in Guest Room Folio</div>
              </div>
            </div>
            <span class="text-[10px] font-extrabold bg-emerald-200 text-emerald-900 px-2 py-0.5 rounded-full">Room Mode</span>
          </div>
        `;
      }
      if (breadcrumbName) breadcrumbName.textContent = 'In-Room Dining: Direct Folio / Cash Billing';
      if (breadcrumbStatus) breadcrumbStatus.textContent = 'Select dishes below to add to room bill';
      return;
    }

    if (currentOrderType === 'Takeaway') {
      const tblObj = selectedTableId ? allTablesData.find(t => t.id == selectedTableId) : null;
      if (leftInd) {
        leftInd.innerHTML = `
          <div class="flex items-center justify-between p-2.5 rounded-xl border border-amber-200 bg-amber-50/70 cursor-pointer" onclick="switchRightView('tables')">
            <div class="flex items-center gap-2">
              <div class="w-8 h-8 rounded-lg bg-amber-500 text-white flex items-center justify-center text-sm shrink-0">
                <i class="fa-solid fa-bag-shopping"></i>
              </div>
              <div>
                <div class="text-xs font-black text-slate-900">Takeaway / Counter Pickup</div>
                <div class="text-[10px] text-amber-800 font-semibold">${tblObj ? `Linked: ${escapeHtml(tblObj.table_number)}` : 'Walk-in Guest • Counter Billing'}</div>
              </div>
            </div>
            <button type="button" class="shrink-0 px-2 py-1 text-[10px] font-bold text-amber-800 bg-white rounded-lg border border-amber-300">
              ${tblObj ? 'Change' : 'Assign Table'}
            </button>
          </div>
        `;
      }
      if (breadcrumbName) breadcrumbName.textContent = `Takeaway Order ${tblObj ? `(Host Table: ${tblObj.table_number})` : ''}`;
      if (breadcrumbStatus) breadcrumbStatus.textContent = 'Select dishes below for takeaway packaging';
      return;
    }

    // Table Dine-in
    const tblObj = selectedTableId ? allTablesData.find(t => t.id == selectedTableId) : null;
    const sess = selectedTableId ? tableSessions[selectedTableId] : null;
    const isBooked = tblObj ? (tblObj.status === 'booked' || sess !== null) : false;

    if (!selectedTableId || !tblObj) {
      if (leftInd) {
        leftInd.innerHTML = `
          <div class="flex items-center justify-between p-2.5 rounded-xl border border-dashed border-purple-300 bg-purple-50/50 cursor-pointer hover:bg-purple-100/60 transition-colors" onclick="switchRightView('tables')">
            <div class="flex items-center gap-2 min-w-0">
              <div class="w-8 h-8 rounded-lg bg-purple-600 text-white flex items-center justify-center text-sm shrink-0">
                <i class="fa-solid fa-chair"></i>
              </div>
              <div class="truncate">
                <div class="text-xs font-black text-purple-950">No Table Selected</div>
                <div class="text-[10px] text-purple-700 font-medium">Click here or choose table from the right &rarr;</div>
              </div>
            </div>
            <button type="button" class="shrink-0 px-2.5 py-1 text-[11px] font-bold text-purple-700 bg-white hover:bg-purple-50 rounded-lg border border-purple-300 shadow-2xs transition-all">
              <i class="fa-solid fa-chair mr-1 text-[10px]"></i> Choose Table
            </button>
          </div>
        `;
      }
      if (breadcrumbName) breadcrumbName.textContent = 'No Table Selected';
      if (breadcrumbStatus) breadcrumbStatus.textContent = 'Please choose a dining table to send KOT';
      return;
    }

    // Table is selected!
    if (leftInd) {
      leftInd.innerHTML = `
        <div class="flex items-center justify-between p-2.5 rounded-xl border ${isBooked ? 'border-amber-300 bg-amber-50/80' : 'border-emerald-300 bg-emerald-50/80'}">
          <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-8 h-8 rounded-lg ${isBooked ? 'bg-amber-500 text-white' : 'bg-emerald-600 text-white'} flex items-center justify-center text-sm shrink-0">
              <i class="fa-solid fa-chair"></i>
            </div>
            <div class="truncate">
              <div class="text-xs font-black text-slate-900 flex items-center gap-1.5">
                <span>${escapeHtml(tblObj.table_number)}</span>
                <span class="text-[10px] font-normal text-slate-500">(${escapeHtml(tblObj.table_name)})</span>
              </div>
              <div class="text-[10px] font-bold ${isBooked ? 'text-amber-800' : 'text-emerald-700'} flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full ${isBooked ? 'bg-amber-500 animate-pulse' : 'bg-emerald-500'}"></span>
                <span>${isBooked ? `Occupied (${sess ? sess.kots_count : 1} KOT${(sess && sess.kots_count > 1) ? 's' : ''})` : 'Free / Available'}</span>
                ${(sess && sess.room_number) ? `<span class="text-indigo-700 font-black ml-1">• Room ${escapeHtml(sess.room_number)}</span>` : ''}
              </div>
            </div>
          </div>
          <button type="button" onclick="switchRightView('tables')" class="shrink-0 px-2.5 py-1 text-[11px] font-bold text-slate-700 bg-white hover:bg-slate-100 rounded-lg border border-slate-200 shadow-2xs transition-all cursor-pointer">
            <i class="fa-solid fa-arrow-right-arrow-left text-[10px] mr-1 text-slate-400"></i> Change
          </button>
        </div>
      `;
    }

    if (breadcrumbName) {
      breadcrumbName.innerHTML = `Ordering for: <strong>${escapeHtml(tblObj.table_number)} (${escapeHtml(tblObj.table_name)})</strong>`;
    }
    if (breadcrumbStatus) {
      breadcrumbStatus.innerHTML = isBooked 
        ? `<span class="text-amber-800 font-bold">• Active Session (${sess ? sess.kots_count : 1} KOTs placed) - Add extra dishes or beverages</span>`
        : `<span class="text-emerald-800 font-bold">• Available Table - Tap dishes below to build KOT #1</span>`;
    }
  }

  function highlightSelectedTablePill() {
    document.querySelectorAll('.pos-table-pill').forEach(btn => {
      btn.classList.remove('ring-2', 'ring-indigo-600', 'scale-105');
    });
    document.querySelectorAll('.pos-table-grid-card').forEach(c => {
      c.classList.remove('ring-3', 'ring-indigo-600', 'border-indigo-600', 'shadow-lg');
    });
    if (selectedTableId) {
      const activePill = document.getElementById('tbl-pill-' + selectedTableId);
      if (activePill) {
        activePill.classList.add('ring-2', 'ring-indigo-600', 'scale-105');
      }
      const activeCard = document.getElementById('tbl-card-' + selectedTableId);
      if (activeCard) {
        activeCard.classList.add('ring-3', 'ring-indigo-600', 'border-indigo-600', 'shadow-lg');
      }
    }
  }

  function renderActiveTableSessionBox() {
    const box = document.getElementById('active-table-session-box');
    if (!box) return;

    const actionsGrid = document.getElementById('sess-actions-grid');
    const btnShift = document.getElementById('btn-sess-shift');
    const btnSettle = document.getElementById('btn-sess-settle');
    const btnBillPrint = document.getElementById('btn-sess-bill-print');
    const btnGenBill = document.getElementById('btn-sess-generate-bill');

    if (currentOrderType === 'Room Dining' && selectedRoomId && roomSessions[selectedRoomId] && roomSessions[selectedRoomId].kots_count > 0) {
      activeSessionMode = 'room';
      const sess = roomSessions[selectedRoomId];
      box.style.display = 'block';
      document.getElementById('sess-table-title').textContent = `Room ${sess.room_number}`;
      document.getElementById('sess-kot-count-badge').textContent = `${sess.kots_count} KOT${sess.kots_count > 1 ? 's' : ''} Active`;
      document.getElementById('sess-running-subtotal').textContent = '₹ ' + Math.round(Number(sess.net_total || sess.total_amount || 0)).toLocaleString('en-IN');

      if (actionsGrid) actionsGrid.className = 'grid grid-cols-3 gap-2 pt-1';
      if (btnShift) btnShift.classList.add('hidden');
      if (btnSettle) btnSettle.classList.add('hidden');
      if (btnBillPrint) { btnBillPrint.classList.remove('hidden'); btnBillPrint.classList.add('flex'); }
      if (btnGenBill) { btnGenBill.classList.remove('hidden'); btnGenBill.classList.add('flex'); }

      const inlineKotsSec = document.getElementById('inline-running-kots-section');
      if (inlineKotsSec && inlineKotsSec.style.display === 'block') {
        renderInlineRunningKots();
      }

      document.getElementById('sess-guest-line').innerHTML = `<i class="fa-solid fa-user text-amber-600 mr-1"></i> Guest: <strong>${escapeHtml(sess.customer_name || 'Guest')}</strong>`;
      document.getElementById('sess-room-line').textContent = `Room ${sess.room_number}`;
      document.getElementById('sess-room-line').style.display = 'inline-block';
      return;
    }

    if (!selectedTableId || (currentOrderType !== 'Table Dine-in' && currentOrderType !== 'Takeaway')) {
      box.style.display = 'none';
      return;
    }

    const sess = tableSessions[selectedTableId];
    if (!sess || sess.kots_count === 0) {
      box.style.display = 'none';
      return;
    }

    activeSessionMode = 'table';
    if (actionsGrid) actionsGrid.className = 'grid grid-cols-4 gap-2 pt-1';
    if (btnShift) btnShift.classList.remove('hidden');
    if (btnSettle) btnSettle.classList.remove('hidden');
    if (btnBillPrint) { btnBillPrint.classList.remove('hidden'); btnBillPrint.classList.add('flex'); }
    if (btnGenBill) { btnGenBill.classList.add('hidden'); btnGenBill.classList.remove('flex'); }

    box.style.display = 'block';
    document.getElementById('sess-table-title').textContent = `${sess.table_number} (${sess.table_name})`;
    document.getElementById('sess-kot-count-badge').textContent = `${sess.kots_count} KOT${sess.kots_count > 1 ? 's' : ''} Active`;
    document.getElementById('sess-running-subtotal').textContent = '₹ ' + Math.round(Number(sess.total_amount || 0)).toLocaleString('en-IN');

    const inlineKotsSec = document.getElementById('inline-running-kots-section');
    if (inlineKotsSec && inlineKotsSec.style.display === 'block') {
      renderInlineRunningKots();
    }
    
    if (sess.room_number) {
      document.getElementById('sess-guest-line').innerHTML = `<i class="fa-solid fa-user text-amber-600 mr-1"></i> Guest: <strong>${escapeHtml(sess.customer_name || 'Guest')}</strong>`;
      document.getElementById('sess-room-line').textContent = `Room ${sess.room_number}`;
      document.getElementById('sess-room-line').style.display = 'inline-block';
      // Sync room select
      if (sess.room_id) {
        syncRoomSelectors(sess.room_id.toString());
      }
    } else {
      document.getElementById('sess-guest-line').innerHTML = `<i class="fa-solid fa-user-tag text-amber-600 mr-1"></i> Outside Guest: <strong>${escapeHtml(sess.customer_name || 'Walk-in Guest')}</strong>`;
      document.getElementById('sess-room-line').style.display = 'none';
      if (document.getElementById('takeaway-customer-name') && sess.customer_name) {
        document.getElementById('takeaway-customer-name').value = sess.customer_name;
      }
    }
  }

  function onDishCardClick(id, name, price, maxPlates, isSoldOut) {
    if (isSoldOut) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast(`"${name}" is OUT OF STOCK in kitchen store!`, 'warning');
      } else {
        alert(`"${name}" is OUT OF STOCK in kitchen store!`);
      }
      return;
    }
    addToCart(id, name, price, maxPlates);
  }

  // 4. Cart Operations
  function addToCart(id, name, price, maxPlates) {
    if (maxPlates !== undefined && maxPlates <= 0) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast(`"${name}" is OUT OF STOCK in kitchen store!`, 'warning');
      } else {
        alert(`"${name}" is OUT OF STOCK in kitchen store!`);
      }
      return;
    }
    const existing = cart.find(i => i.id === id);
    if (existing) {
      if (maxPlates !== undefined && existing.qty >= maxPlates) {
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(`Cannot add more than ${maxPlates} plates for "${name}" (Kitchen limit reached)`, 'warning');
        } else {
          alert(`Cannot add more than ${maxPlates} plates for "${name}" (Kitchen limit reached)`);
        }
        return;
      }
      existing.qty++;
    } else {
      cart.push({ id, name, price: Number(price), qty: 1, maxPlates: (maxPlates !== undefined ? maxPlates : 999) });
    }
    renderCart();

    if (typeof PmsAlert !== 'undefined') {
      PmsAlert.toast(`Added ${name} to cart`, 'success');
    }
  }

  function changeCartQty(idx, delta) {
    if (cart[idx]) {
      if (delta > 0 && cart[idx].maxPlates !== undefined && cart[idx].qty >= cart[idx].maxPlates) {
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(`Only ${cart[idx].maxPlates} plates available in kitchen stock!`, 'warning');
        } else {
          alert(`Only ${cart[idx].maxPlates} plates available in kitchen stock!`);
        }
        return;
      }
      cart[idx].qty += delta;
      if (cart[idx].qty <= 0) {
        cart.splice(idx, 1);
      }
    }
    renderCart();
  }

  function setCartQty(idx, rawVal) {
    if (!cart[idx]) return;
    let q = parseInt(rawVal, 10);
    if (isNaN(q) || q < 1) q = 1;
    if (cart[idx].maxPlates !== undefined && q > cart[idx].maxPlates) {
      q = cart[idx].maxPlates;
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast(`Only ${cart[idx].maxPlates} plates available in kitchen stock!`, 'warning');
      } else {
        alert(`Only ${cart[idx].maxPlates} plates available in kitchen stock!`);
      }
    }
    cart[idx].qty = q;
    renderCart();
  }

  function removeFromCart(idx) {
    cart.splice(idx, 1);
    renderCart();
  }

  function clearCart() {
    cart = [];
    renderCart();
  }

  function clearWholePosPage() {
    cart = [];
    selectedTableId = null;
    renderCart();

    if (typeof syncRoomSelectors === 'function') {
      syncRoomSelectors('');
    }
    const cartRoomSel = document.getElementById('cart-room-folio-select');
    if (cartRoomSel) {
      cartRoomSel.value = '';
      if (window.$ && $(cartRoomSel).data('select2')) {
        $(cartRoomSel).val('').trigger('change.select2');
      }
    }

    const instr = document.getElementById('order-instructions');
    if (instr) instr.value = '';

    ['takeaway-customer-name', 'takeaway-customer-phone', 'takeaway-customer-gstin'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.value = '';
    });

    if (typeof clearQuickFoodSearch === 'function') {
      clearQuickFoodSearch();
    }

    syncIndirectOrderMode();
    switchRightView('tables');

    if (window.location.search) {
      window.history.replaceState({}, '', '{{ route('pos.index') }}');
    }
  }

  function renderCart() {
    const container = document.getElementById('cart-items');
    const badge = document.getElementById('cart-count-badge');
    const subVal = document.getElementById('sub-val');
    const taxVal = document.getElementById('tax-val');
    const totVal = document.getElementById('tot-val');

    const totalItems = cart.reduce((acc, i) => acc + i.qty, 0);
    if (badge) badge.textContent = totalItems;

    if (cart.length === 0) {
      container.innerHTML = `
        <div class="text-center text-slate-400 py-12 text-xs">
          <i class="fa-solid fa-basket-shopping text-3xl block mb-2 text-slate-300"></i>
          Cart is empty.<br>Click any food card on the left to add items.
        </div>
      `;
      if (subVal) subVal.textContent = '₹ 0';
      if (taxVal) taxVal.textContent = '₹ 0';
      if (totVal) totVal.textContent = '₹ 0';
      updateRoomPickerNote();
      return;
    }

    let html = '';
    let subtotal = 0;

    cart.forEach((item, idx) => {
      const lineTotal = item.price * item.qty;
      subtotal += lineTotal;
      html += `
        <div class="py-2.5 flex items-center justify-between gap-2">
          <div class="flex-1 min-w-0">
            <div class="font-bold text-xs text-slate-900 truncate" title="${escapeHtml(item.name)}">${escapeHtml(item.name)}</div>
            <div class="text-[11px] font-mono text-slate-500">₹ ${item.price.toLocaleString()} × ${item.qty}</div>
          </div>
          <div class="flex items-center gap-1.5 shrink-0">
            <button type="button" class="w-6 h-6 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center text-xs font-bold transition-colors cursor-pointer" onclick="changeCartQty(${idx}, -1)">-</button>
            <input type="number" min="1" max="${item.maxPlates || 999}" value="${item.qty}" onchange="setCartQty(${idx}, this.value)" class="w-11 h-6 text-center text-xs font-bold font-mono text-slate-900 border border-slate-200 rounded-md bg-white focus:outline-none focus:border-indigo-500">
            <button type="button" class="w-6 h-6 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center text-xs font-bold transition-colors cursor-pointer" onclick="changeCartQty(${idx}, 1)">+</button>
            <span class="w-16 text-right font-bold font-mono text-xs text-slate-900 ml-1">₹ ${lineTotal.toLocaleString()}</span>
            <button type="button" class="w-6 h-6 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 flex items-center justify-center text-xs transition-colors cursor-pointer ml-1" onclick="removeFromCart(${idx})" title="Remove">
              <i class="fa-solid fa-xmark"></i>
            </button>
          </div>
        </div>
      `;
    });

    container.innerHTML = html;

    // Privilege & Food Discount calculation (Round Figure)
    const subtotalRounded = Math.round(subtotal);
    const discInfo = getPosFoodDiscount(subtotalRounded);
    const discountAmount = discInfo.amount;
    const rowFoodDisc = document.getElementById('row-food-discount');
    const foodDiscRateLabel = document.getElementById('food-disc-rate-label');
    const foodDiscValEl = document.getElementById('food-disc-val');
    if (rowFoodDisc) {
      if (discountAmount > 0) {
        rowFoodDisc.classList.remove('hidden');
        if (foodDiscRateLabel) foodDiscRateLabel.textContent = discInfo.label;
        if (foodDiscValEl) foodDiscValEl.textContent = '- ₹ ' + discountAmount.toLocaleString('en-IN');
      } else {
        rowFoodDisc.classList.add('hidden');
      }
    }

    const taxableSubtotal = Math.max(0, Math.round(subtotalRounded - discountAmount));
    const tax = Math.round((taxableSubtotal * posGstRate) / 100);
    const cgst = Math.round((tax / 2) * 100) / 100;
    const sgst = cgst;
    const fmtHalfGst = v => Number.isInteger(v) ? v.toLocaleString('en-IN') : v.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const halfRate = posGstRate / 2;
    const grossTotal = Math.round(taxableSubtotal + tax);

    const univDiscInfo = getUniversalDiscount(grossTotal);
    const rowUnivDisc = document.getElementById('row-universal-discount');
    const univDiscRateLabel = document.getElementById('univ-disc-rate-label');
    const univDiscValEl = document.getElementById('univ-disc-val');
    if (rowUnivDisc) {
      if (univDiscInfo.amount > 0) {
        rowUnivDisc.classList.remove('hidden');
        if (univDiscRateLabel) univDiscRateLabel.textContent = univDiscInfo.label;
        if (univDiscValEl) univDiscValEl.textContent = '- ₹ ' + univDiscInfo.amount.toLocaleString('en-IN');
      } else {
        rowUnivDisc.classList.add('hidden');
      }
    }

    const grandTotal = Math.max(0, Math.round(grossTotal - univDiscInfo.amount));

    const cgstVal = document.getElementById('cgst-val');
    const sgstVal = document.getElementById('sgst-val');
    const posCgstLabelRate = document.getElementById('pos-cgst-label-rate');
    const posSgstLabelRate = document.getElementById('pos-sgst-label-rate');

    if (subVal) subVal.textContent = '₹ ' + subtotalRounded.toLocaleString('en-IN');
    if (cgstVal) cgstVal.textContent = '₹ ' + fmtHalfGst(cgst);
    if (sgstVal) sgstVal.textContent = '₹ ' + fmtHalfGst(sgst);
    if (posCgstLabelRate) posCgstLabelRate.textContent = (halfRate % 1 === 0 ? halfRate.toString() : halfRate.toFixed(1));
    if (posSgstLabelRate) posSgstLabelRate.textContent = (halfRate % 1 === 0 ? halfRate.toString() : halfRate.toFixed(1));
    if (taxVal) taxVal.textContent = '₹ ' + tax.toLocaleString('en-IN');
    if (totVal) totVal.textContent = '₹ ' + grandTotal.toLocaleString('en-IN');

    updateRoomPickerNote();
  }

  // 5. Menu Filters and Search
  function filterMenu(cat, btn) {
    if (typeof switchRightView === 'function') {
      switchRightView('menu');
    }
    document.querySelectorAll('.pos-cat-pill').forEach(b => {
      b.className = 'pos-cat-pill w-full text-left flex items-center justify-between gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold text-slate-700 bg-slate-50 hover:bg-slate-100 border border-slate-200/80 transition-all cursor-pointer';
    });
    if (btn) {
      btn.className = 'pos-cat-pill w-full text-left flex items-center justify-between gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition-all cursor-pointer bg-emerald-600 text-white shadow-xs';
    }

    const cards = document.querySelectorAll('.pos-dish-card');
    cards.forEach(card => {
      const cardCat = card.getAttribute('data-cat');
      if (cat === 'all' || cardCat === cat) {
        card.style.display = 'flex';
      } else {
        card.style.display = 'none';
      }
    });
  }

  function searchMenu(query) {
    const q = query.trim().toLowerCase();
    const cards = document.querySelectorAll('.pos-dish-card');
    cards.forEach(card => {
      const name = (card.getAttribute('data-name') || '').toLowerCase();
      const code = (card.getAttribute('data-code') || '').toLowerCase();
      const sku = (card.getAttribute('data-sku') || '').toLowerCase();
      const cat = (card.getAttribute('data-cat') || '').toLowerCase();
      const ing = (card.getAttribute('data-ingredients') || '').toLowerCase();
      if (!q || name.includes(q) || code.includes(q) || sku.includes(q) || cat.includes(q) || ing.includes(q)) {
        card.style.display = 'flex';
      } else {
        card.style.display = 'none';
      }
    });
  }

  function handleQuickFoodSearch(val) {
    const clearBtn = document.getElementById('pos-quick-food-clear');
    const resultsBox = document.getElementById('pos-quick-food-results');
    const menuInput = document.getElementById('menu-search-input');
    const q = (val || '').trim().toLowerCase();

    if (clearBtn) clearBtn.classList.toggle('hidden', !q);
    if (menuInput) menuInput.value = val || '';
    searchMenu(val || '');

    if (!resultsBox) return;
    if (!q) {
      resultsBox.classList.add('hidden');
      resultsBox.innerHTML = '';
      return;
    }

    const cards = Array.from(document.querySelectorAll('.pos-dish-card'));
    const matches = cards.filter(card => {
      const name = (card.getAttribute('data-name') || '').toLowerCase();
      const code = (card.getAttribute('data-code') || '').toLowerCase();
      const sku = (card.getAttribute('data-sku') || '').toLowerCase();
      return name.includes(q) || code.includes(q) || sku.includes(q);
    }).slice(0, 12);

    if (matches.length === 0) {
      resultsBox.innerHTML = `<div class="p-3 text-xs text-slate-400 text-center font-semibold">No dish found for "${escapeHtml(val)}"</div>`;
      resultsBox.classList.remove('hidden');
      return;
    }

    resultsBox.innerHTML = matches.map((card, idx) => {
      const titleEl = card.querySelector('.font-bold.text-xs');
      const priceEl = card.querySelector('.text-sm.font-black');
      const nameText = titleEl ? titleEl.textContent.trim() : (card.getAttribute('data-name') || 'Dish');
      const codeText = (card.getAttribute('data-code') || card.getAttribute('data-sku') || '').toUpperCase();
      const priceText = priceEl ? priceEl.textContent.trim() : '';
      const isSoldOut = card.classList.contains('opacity-55');

      return `
        <button type="button"
                onclick="triggerQuickFoodCard(${idx}, '${escapeHtml(q).replace(/'/g, "\\'")}')"
                class="w-full px-3 py-2 text-left hover:bg-indigo-50/70 flex items-center justify-between gap-2 transition-colors cursor-pointer ${isSoldOut ? 'opacity-60' : ''}">
          <div class="min-w-0">
            <div class="text-xs font-bold text-slate-800 truncate">${escapeHtml(nameText)}</div>
            <div class="flex items-center gap-1.5 mt-0.5">
              ${codeText ? `<span class="text-[10px] font-mono font-bold text-indigo-700 bg-indigo-50 px-1.5 py-0.2 rounded border border-indigo-200">${escapeHtml(codeText)}</span>` : ''}
              <span class="text-[11px] font-mono font-black text-slate-700">${escapeHtml(priceText)}</span>
            </div>
          </div>
          <span class="shrink-0 px-2 py-1 rounded-lg text-[10px] font-extrabold ${isSoldOut ? 'bg-rose-50 text-rose-600 border border-rose-200' : 'bg-emerald-600 text-white'}">
            ${isSoldOut ? 'Sold Out' : '+ Add'}
          </span>
        </button>
      `;
    }).join('');
    resultsBox.classList.remove('hidden');
  }

  function triggerQuickFoodCard(matchIdx, queryLower) {
    const cards = Array.from(document.querySelectorAll('.pos-dish-card'));
    const matches = cards.filter(card => {
      const name = (card.getAttribute('data-name') || '').toLowerCase();
      const code = (card.getAttribute('data-code') || '').toLowerCase();
      const sku = (card.getAttribute('data-sku') || '').toLowerCase();
      return name.includes(queryLower) || code.includes(queryLower) || sku.includes(queryLower);
    });
    if (matches[matchIdx]) {
      matches[matchIdx].click();
    }
    clearQuickFoodSearch();
  }

  function quickAddTopFoodMatch() {
    const inp = document.getElementById('pos-quick-food-search');
    const q = (inp?.value || '').trim().toLowerCase();
    if (!q) return;
    const cards = Array.from(document.querySelectorAll('.pos-dish-card'));
    const exactCode = cards.find(c => (c.getAttribute('data-code') || '').toLowerCase() === q || (c.getAttribute('data-sku') || '').toLowerCase() === q);
    const firstMatch = exactCode || cards.find(c => {
      const name = (c.getAttribute('data-name') || '').toLowerCase();
      const code = (c.getAttribute('data-code') || '').toLowerCase();
      const sku = (c.getAttribute('data-sku') || '').toLowerCase();
      return name.includes(q) || code.includes(q) || sku.includes(q);
    });
    if (firstMatch) {
      firstMatch.click();
      clearQuickFoodSearch();
    }
  }

  function clearQuickFoodSearch() {
    const inp = document.getElementById('pos-quick-food-search');
    const clearBtn = document.getElementById('pos-quick-food-clear');
    const resultsBox = document.getElementById('pos-quick-food-results');
    const menuInput = document.getElementById('menu-search-input');
    if (inp) inp.value = '';
    if (menuInput) menuInput.value = '';
    if (clearBtn) clearBtn.classList.add('hidden');
    if (resultsBox) {
      resultsBox.classList.add('hidden');
      resultsBox.innerHTML = '';
    }
    searchMenu('');
  }

  document.addEventListener('click', function(e) {
    const box = document.getElementById('pos-quick-food-search-box');
    const resultsBox = document.getElementById('pos-quick-food-results');
    if (box && resultsBox && !box.contains(e.target)) {
      resultsBox.classList.add('hidden');
    }
  });

  // 6. Post Order or KOT Ticket
  async function postOrder() {
    // If cart is empty and table/room has active session, clicking button settles it
    if (cart.length === 0) {
      if (currentOrderType === 'Room Dining' && selectedRoomId && roomSessions[selectedRoomId]) {
        openRoomSettleModal();
        return;
      }
      if ((currentOrderType === 'Table Dine-in' || currentOrderType === 'Takeaway') && selectedTableId && tableSessions[selectedTableId]) {
        openTableSettleModal();
        return;
      }
      if (typeof Swal !== 'undefined') {
        Swal.fire({ icon: 'warning', title: 'Cart is empty', text: 'Please add dishes or beverages before placing an order!' });
      } else {
        alert('Please add dishes or beverages before placing an order.');
      }
      return;
    }

    const payload = {
      order_type: currentOrderType,
      special_instructions: document.getElementById('order-instructions')?.value?.trim() || null,
      has_privilege_card: document.getElementById('pos-has-privilege')?.checked ? 1 : 0,
      privilege_card_no: document.getElementById('pos-priv-no')?.value?.trim() || null,
      company_id: document.getElementById('pos-company-select')?.value || null,
      food_discount_type: document.getElementById('pos-priv-food-type')?.value || 'percentage',
      food_discount_value: parseFloat(document.getElementById('pos-priv-food-val')?.value || 0),
      universal_discount_type: document.getElementById('pos-univ-disc-type')?.value || 'percentage',
      universal_discount_value: parseFloat(document.getElementById('pos-univ-disc-val')?.value || 0),
      items: cart.map(i => ({
        pos_item_id: i.id,
        name: i.name,
        price: i.price,
        quantity: i.qty,
      }))
    };

    if (currentOrderType === 'Room Dining') {
      // Room Dining: Multiple KOTs per Room -> Single RMF Bill
      payload.action = 'kot';
      payload.is_kot = true;
      payload.billing_type = currentBillingType;

      const cartRm = document.getElementById('cart-room-folio-select');
      const headRm = document.getElementById('pos-room-select');
      const chosenRoomId = (cartRm && cartRm.value) ? cartRm.value : (headRm && headRm.value ? headRm.value : selectedRoomId);

      if (!chosenRoomId) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'warning', title: 'Room Required', text: 'Please select a Room (from Rooms tab or dropdown) before sending KOT!' });
        } else {
          alert('Please select a Room before sending KOT!');
        }
        return;
      }
      payload.room_id = chosenRoomId;
      selectedRoomId = String(chosenRoomId);

    } else if (currentOrderType === 'Table Dine-in') {
      // Scenario 2: Room-wise or Walk-in guest with table -> Send KOT
      payload.action = 'kot';
      payload.is_kot = true;

      if (!selectedTableId) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'warning', title: 'Table Required', text: 'Please select a dining table for Dine-in!' });
        } else {
          alert('Please select a dining table for Dine-in!');
        }
        return;
      }
      payload.table_id = selectedTableId;

      const cartRm = document.getElementById('cart-room-folio-select');
      const headRm = document.getElementById('pos-room-select');
      const chosenRoomId = (cartRm && cartRm.value) ? cartRm.value : (headRm ? headRm.value : null);

      // Residing Guest Room is optional for Table Dine-in KOT
      payload.room_id = chosenRoomId || tableSessions[selectedTableId]?.room_id || null;
      const tblObj = allTablesData.find(t => t.id == selectedTableId);
      if (!payload.room_id && tblObj) {
        payload.customer_name = `Table ${tblObj.table_number} Guest`;
      }

    } else if (currentOrderType === 'Takeaway') {
      // Scenario 3: No Room & No Table -> Direct Takeaway Settlement (no name/phone required, no Room Attach)
      payload.action = 'bill';
      payload.is_kot = false;
      payload.billing_type = (currentBillingType === 'Charged to Room Folio') ? 'Cash Paid' : currentBillingType;
      payload.customer_name = 'Takeaway Guest';
    }

    try {
      const btn = document.getElementById('btn-post-order');
      if (btn) btn.disabled = true;

      const res = await fetch("{{ route('pos.orders.store') }}", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": "{{ csrf_token() }}",
          "Accept": "application/json"
        },
        body: JSON.stringify(payload)
      });

      const data = await res.json();
      if (btn) btn.disabled = false;

      if (data.success) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'success',
            title: data.is_kot ? `KOT #${data.kot_sequence} Sent to Kitchen!` : 'Order Placed Successfully!',
            text: data.message,
            timer: 2000,
            showConfirmButton: false
          });
        }

        if (data.tableSessions) {
          tableSessions = data.tableSessions;
        }
        if (data.roomSessions) {
          roomSessions = data.roomSessions;
        }

        // Show KOT thermal slip modal & refresh UI safely (never trigger network error alert after server success)
        try {
          if (typeof showKotModal === 'function' && data.order) {
            showKotModal(data.order);
          }

          cart = [];
          renderCart();
          const instrEl = document.getElementById('order-instructions');
          if (instrEl) instrEl.value = '';

          if (data.table_id && typeof refreshTableSessionFromServer === 'function') {
            await refreshTableSessionFromServer(data.table_id);
          }
          if (typeof updateRoomCardsDom === 'function') updateRoomCardsDom();
          if (typeof renderActiveTableSessionBox === 'function') renderActiveTableSessionBox();
          if (typeof updateRoomPickerNote === 'function') updateRoomPickerNote();
        } catch (uiErr) {
          console.error('Post-order UI update warning:', uiErr);
        }
      } else {
        alert(data.message || 'Error posting order.');
      }
    } catch (e) {
      console.error(e);
      alert('Network or server error while placing order.');
      const btn = document.getElementById('btn-post-order');
      if (btn) btn.disabled = false;
    }
  }

  // Fetch updated table session from server
  async function refreshTableSessionFromServer(tableId) {
    try {
      const res = await fetch(`{{ url('pos/tables') }}/${tableId}/session`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      if (data.success && data.has_active_session) {
        tableSessions[tableId] = {
          table_id: data.table.id,
          table_number: data.table.table_number,
          table_name: data.table.table_name,
          order_type: data.order_type,
          room_id: data.room_id,
          room_number: data.room_number,
          customer_name: data.customer_name,
          customer_phone: data.customer_phone,
          kots_count: data.kots_count,
          kots: data.kots,
          raw_items: data.raw_items,
          consolidated_items: data.consolidated_items,
          subtotal: data.subtotal,
          gst_rate: data.gst_rate,
          tax_amount: data.tax_amount,
          total_amount: data.total_amount,
        };
      } else {
        delete tableSessions[tableId];
      }
      updateTablePillsDom();
      renderActiveTableSessionBox();
      updateRoomPickerNote();
    } catch(e) {
      console.error('Error refreshing table session', e);
    }
  }

  // Update UI table pills and cards with latest session info
  function updateTablePillsDom() {
    let availableCount = 0;
    let bookedCount = 0;
    let totalCount = allTablesData.length;

    allTablesData.forEach((tbl, idx) => {
      const sess = tableSessions[tbl.id];
      const isBooked = (tbl.status === 'booked' || (sess && sess.kots_count > 0));
      const isInactive = (tbl.status === 'inactive');

      if (isBooked) bookedCount++;
      else if (!isInactive) availableCount++;

      // 1. Update quick pill (if present in DOM)
      const pill = document.getElementById('tbl-pill-' + tbl.id);
      if (pill) {
        if (isBooked) {
          pill.className = 'pos-table-pill px-3 py-1.5 rounded-xl text-xs font-bold border transition-all cursor-pointer flex items-center gap-1.5 whitespace-nowrap bg-amber-50 text-amber-900 border-amber-300 hover:bg-amber-100 shadow-2xs';
          pill.innerHTML = `
            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
            <span>${escapeHtml(tbl.table_number)}</span>
            <span class="text-[10px] font-medium opacity-75">(${escapeHtml(tbl.table_name)})</span>
            <span class="bg-amber-200/80 text-amber-900 text-[10px] font-black px-1.5 py-0.2 rounded-md">
              ${sess ? sess.kots_count : 1} KOT${(sess && sess.kots_count > 1) ? 's' : ''}
            </span>
            ${(sess && sess.room_number) ? `<span class="text-[10px] font-bold text-indigo-700">R-${escapeHtml(sess.room_number)}</span>` : ''}
          `;
        } else {
          pill.className = 'pos-table-pill px-3 py-1.5 rounded-xl text-xs font-bold border transition-all cursor-pointer flex items-center gap-1.5 whitespace-nowrap bg-white text-slate-700 border-slate-200 hover:border-emerald-500 hover:text-emerald-700';
          pill.innerHTML = `
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <span>${escapeHtml(tbl.table_number)}</span>
            <span class="text-[10px] font-medium opacity-75">(${escapeHtml(tbl.table_name)})</span>
            <span class="text-[10px] font-semibold text-emerald-600">Free</span>
          `;
        }
      }

      // 2. Update Table Grid Card
      const card = document.getElementById('tbl-card-' + tbl.id);
      if (card) {
        card.setAttribute('data-is-booked', isBooked ? '1' : '0');
        card.setAttribute('data-status', tbl.status);

        if (isInactive) {
          card.className = 'pos-table-grid-card select-none relative p-3.5 rounded-2xl border-2 transition-all cursor-pointer flex flex-col justify-between min-h-[115px] group bg-slate-100 border-slate-200 text-slate-400 opacity-60 cursor-not-allowed';
          card.innerHTML = `
            <div>
              <div class="flex items-center justify-between gap-1.5">
                <div class="flex items-center gap-2">
                  <div class="w-8 h-8 rounded-xl flex items-center justify-center text-sm font-black bg-slate-200 text-slate-500">
                    <i class="fa-solid fa-chair"></i>
                  </div>
                  <div>
                    <div class="text-sm font-black text-slate-600">${escapeHtml(tbl.table_number)}</div>
                    <div class="text-[10px] font-bold text-slate-400">#${idx + 1}</div>
                  </div>
                </div>
                <span class="bg-slate-200 text-slate-600 text-[10px] font-bold px-2 py-0.5 rounded-full">Inactive</span>
              </div>
              <div class="text-xs font-semibold text-slate-500 truncate mt-2">${escapeHtml(tbl.table_name)}</div>
            </div>
            <div class="mt-2.5 pt-2 border-t border-slate-200 text-[11px] text-slate-400 font-medium">Table not in service</div>
          `;
        } else if (isBooked) {
          card.className = 'pos-table-grid-card select-none relative p-3.5 rounded-2xl border-2 transition-all cursor-pointer flex flex-col justify-between min-h-[115px] group bg-linear-to-b from-amber-50/90 to-orange-50/80 border-amber-300 hover:border-amber-500 hover:shadow-md';
          card.innerHTML = `
            <div>
              <div class="flex items-center justify-between gap-1.5">
                <div class="flex items-center gap-2">
                  <div class="w-8 h-8 rounded-xl flex items-center justify-center text-sm font-black bg-amber-200 text-amber-900">
                    <i class="fa-solid fa-chair"></i>
                  </div>
                  <div>
                    <div class="text-sm font-black text-amber-950 group-hover:text-emerald-700 transition-colors">${escapeHtml(tbl.table_number)}</div>
                    <div class="text-[10px] font-bold text-slate-400">#${idx + 1}</div>
                  </div>
                </div>
                <span class="bg-amber-500 text-white text-[10px] font-black px-2 py-0.5 rounded-full flex items-center gap-1 shadow-2xs">
                  <span class="w-1.5 h-1.5 rounded-full bg-white animate-ping"></span>
                  ${sess ? sess.kots_count : 1} KOT${(sess && sess.kots_count > 1) ? 's' : ''}
                </span>
              </div>
              <div class="text-xs font-semibold text-amber-900 truncate mt-2">${escapeHtml(tbl.table_name)}</div>
            </div>
            <div class="mt-2.5 pt-2 border-t border-amber-200/80">
              <div class="flex items-center justify-between text-[11px]">
                <span class="font-bold text-amber-800">
                  ${(sess && sess.room_number) ? `<span class="text-indigo-700 font-extrabold">Room ${escapeHtml(sess.room_number)}</span>` : '<span>Walk-in</span>'}
                </span>
                <span class="font-mono font-black text-amber-950">
                  ₹ ${sess ? Number(sess.total_amount).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 0 }) : '0'}
                </span>
              </div>
            </div>
          `;
        } else {
          card.className = 'pos-table-grid-card select-none relative p-3.5 rounded-2xl border-2 transition-all cursor-pointer flex flex-col justify-between min-h-[115px] group bg-linear-to-b from-white to-emerald-50/40 border-emerald-200/90 hover:from-emerald-50 hover:to-emerald-100/70 hover:border-emerald-500 hover:shadow-md';
          card.innerHTML = `
            <div>
              <div class="flex items-center justify-between gap-1.5">
                <div class="flex items-center gap-2">
                  <div class="w-8 h-8 rounded-xl flex items-center justify-center text-sm font-black bg-emerald-100 text-emerald-800">
                    <i class="fa-solid fa-chair"></i>
                  </div>
                  <div>
                    <div class="text-sm font-black text-slate-900 group-hover:text-emerald-700 transition-colors">${escapeHtml(tbl.table_number)}</div>
                    <div class="text-[10px] font-bold text-slate-400">#${idx + 1}</div>
                  </div>
                </div>
                <span class="bg-emerald-100 text-emerald-800 border border-emerald-300 text-[10px] font-extrabold px-2 py-0.5 rounded-full flex items-center gap-1">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Free
                </span>
              </div>
              <div class="text-xs font-semibold text-slate-600 truncate mt-2">${escapeHtml(tbl.table_name)}</div>
            </div>
            <div class="mt-2.5 pt-2 border-t border-emerald-100/80">
              <div class="flex items-center justify-between text-[11px] font-bold text-emerald-700">
                <span>Available</span>
                <span class="text-[10px] opacity-80 group-hover:opacity-100">Tap to Order &rarr;</span>
              </div>
            </div>
          `;
        }
      }
    });

    const tmTotal = document.getElementById('tm-total-count');
    if (tmTotal) tmTotal.textContent = totalCount;
    const tmAvail = document.getElementById('tm-available-count');
    if (tmAvail) tmAvail.textContent = availableCount;
    const tmBooked = document.getElementById('tm-booked-count');
    if (tmBooked) tmBooked.textContent = bookedCount;

    highlightSelectedTablePill();
    updateActiveTableIndicator();
  }

  // 7. Settlement Modal Logic (Single Bill from Multiple KOTs - Table or Room)
  let activeSettleMode = 'table';
  let activeSettleSession = null;

  function openTableSettleModal() {
    if (!selectedTableId) {
      alert('Please select a table to settle.');
      return;
    }
    const sess = tableSessions[selectedTableId];
    if (!sess || sess.kots_count === 0) {
      alert('No active running KOTs found on this table.');
      return;
    }
    activeSettleMode = 'table';
    activeSettleSession = sess;
    populateSettleModal(sess, `${sess.table_number} (${sess.table_name})`, !!sess.room_number);
  }

  function openRoomSettleModal() {
    if (!selectedRoomId) {
      alert('Please select a room to generate RMF bill.');
      return;
    }
    const sess = roomSessions[selectedRoomId];
    if (!sess || sess.kots_count === 0) {
      alert('No active running KOTs found for this room.');
      return;
    }
    activeSettleMode = 'room';
    activeSettleSession = sess;
    populateSettleModal(sess, `Room ${sess.room_number} (RMF)`, true);
  }

  function populateSettleModal(sess, destLabel, hasRoom) {
    document.getElementById('settle-dest-label').textContent = destLabel;
    document.getElementById('settle-kots-badge').textContent = `${sess.kots_count} KOT Ticket${sess.kots_count > 1 ? 's' : ''}`;

    const roomBlock = document.getElementById('settle-room-block');
    const optFolio = document.getElementById('opt-settle-folio');
    const cashNote = document.getElementById('settle-cash-note');
    const upiNote = document.getElementById('settle-upi-note');

    if (hasRoom && sess.room_number) {
      if (roomBlock) roomBlock.style.display = 'block';
      document.getElementById('settle-guest-label').textContent = `Room ${sess.room_number} - ${sess.customer_name || 'Guest'}`;
      if (optFolio) optFolio.style.display = 'flex';
      if (cashNote) cashNote.textContent = `Paid in Cash now. Attached to Room ${sess.room_number} as Paid.`;
      if (upiNote) upiNote.textContent = `Paid via UPI now. Attached to Room ${sess.room_number} as Paid.`;

      const folioRadio = document.querySelector('input[name="settle_billing_type"][value="Charged to Room Folio"]');
      if (folioRadio) folioRadio.checked = true;
    } else {
      if (roomBlock) roomBlock.style.display = 'none';
      if (optFolio) optFolio.style.display = 'none';
      if (cashNote) cashNote.textContent = `Paid in Cash at restaurant counter.`;
      if (upiNote) upiNote.textContent = `Paid via UPI / Card at counter.`;

      const cashRadio = document.querySelector('input[name="settle_billing_type"][value="Cash Paid"]');
      if (cashRadio) cashRadio.checked = true;
    }

    const gstinInput = document.getElementById('settle-customer-gstin');
    if (gstinInput) {
      gstinInput.value = sess.customer_gstin || '';
    }

    // Seed Universal Discount inputs in modal from session or cart input
    const sUnivType = document.getElementById('settle-univ-disc-type');
    const sUnivVal = document.getElementById('settle-univ-disc-val');
    const cUnivType = document.getElementById('pos-univ-disc-type');
    const cUnivVal = document.getElementById('pos-univ-disc-val');
    if (sUnivType) {
      sUnivType.value = sess.universal_discount_type || (cUnivType ? cUnivType.value : 'percentage');
    }
    if (sUnivVal) {
      const initVal = Number(sess.universal_discount_value || (cUnivVal ? cUnivVal.value : 0) || 0);
      sUnivVal.value = initVal;
    }

    // Populate Consolidated Items
    const tbody = document.getElementById('settle-items-tbody');
    let itemsHtml = '';
    let totalQty = 0;

    (sess.consolidated_items || []).forEach(it => {
      totalQty += it.quantity;
      itemsHtml += `
        <tr>
          <td class="px-3 py-2 font-bold text-slate-900">${escapeHtml(it.item_name)}</td>
          <td class="px-3 py-2 text-center font-mono font-bold">${it.quantity}</td>
          <td class="px-3 py-2 text-right font-mono text-slate-600">₹ ${Number(it.unit_price).toFixed(2)}</td>
          <td class="px-3 py-2 text-right font-mono font-bold text-slate-900">₹ ${Number(it.line_total).toFixed(2)}</td>
        </tr>
      `;
    });
    tbody.innerHTML = itemsHtml;
    document.getElementById('settle-items-total-qty').textContent = `${totalQty} items total`;

    onSettleUniversalDiscountChange();
    document.getElementById('table-settle-modal').style.display = 'flex';
  }

  function onSettleUniversalDiscountChange() {
    const sess = activeSettleSession;
    if (!sess) return;

    const subtotalRounded = Math.round(Number(sess.subtotal || 0));
    const discAmt = Math.round(Number(sess.discount_amount || 0));
    const taxableSubtotal = Math.max(0, Math.round(subtotalRounded - discAmt));
    const gstRate = parseFloat(sess.gst_rate || 5);
    const halfRate = gstRate / 2;
    const taxAmt = Math.round((taxableSubtotal * gstRate) / 100);
    const cgstAmt = Math.round((taxAmt / 2) * 100) / 100;
    const sgstAmt = cgstAmt;
    const fmtHalfGstModal = v => Number.isInteger(v) ? v.toLocaleString('en-IN') : v.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const grossTotal = Math.round(taxableSubtotal + taxAmt);

    const uType = document.getElementById('settle-univ-disc-type')?.value || 'percentage';
    const uVal = parseFloat(document.getElementById('settle-univ-disc-val')?.value || 0);
    let uAmt = 0;
    if (uVal > 0 && grossTotal > 0) {
      uAmt = uType === 'amount'
        ? Math.min(grossTotal, Math.round(uVal))
        : Math.min(grossTotal, Math.round((grossTotal * uVal) / 100));
    }
    const uLabel = uType === 'amount' ? `₹${Math.round(uVal || 0).toLocaleString('en-IN')}` : `${uVal || 0}%`;

    const grandTotal = Math.max(0, Math.round(grossTotal - uAmt));

    document.getElementById('settle-subtotal-val').textContent = '₹ ' + subtotalRounded.toLocaleString('en-IN');

    const rowSettleDisc = document.getElementById('row-settle-discount');
    if (rowSettleDisc) {
      if (discAmt > 0) {
        rowSettleDisc.classList.remove('hidden');
        const discRate = sess.discount_type === 'amount' ? `₹${discAmt.toLocaleString('en-IN')}` : `${Number(sess.discount_percentage || 0)}%`;
        if (document.getElementById('settle-disc-rate-val')) document.getElementById('settle-disc-rate-val').textContent = discRate;
        if (document.getElementById('settle-disc-val')) document.getElementById('settle-disc-val').textContent = '- ₹ ' + discAmt.toLocaleString('en-IN');
      } else {
        rowSettleDisc.classList.add('hidden');
      }
    }

    const rowSettleUniv = document.getElementById('row-settle-universal-discount');
    if (rowSettleUniv) {
      if (uAmt > 0) {
        rowSettleUniv.classList.remove('hidden');
        if (document.getElementById('settle-univ-disc-rate-val')) document.getElementById('settle-univ-disc-rate-val').textContent = uLabel;
        if (document.getElementById('settle-univ-disc-val-display')) document.getElementById('settle-univ-disc-val-display').textContent = '- ₹ ' + uAmt.toLocaleString('en-IN');
      } else {
        rowSettleUniv.classList.add('hidden');
      }
    }

    if (document.getElementById('settle-cgst-rate-val')) document.getElementById('settle-cgst-rate-val').textContent = (halfRate % 1 === 0 ? halfRate.toString() : halfRate.toFixed(1));
    if (document.getElementById('settle-sgst-rate-val')) document.getElementById('settle-sgst-rate-val').textContent = (halfRate % 1 === 0 ? halfRate.toString() : halfRate.toFixed(1));
    if (document.getElementById('settle-cgst-val')) document.getElementById('settle-cgst-val').textContent = '₹ ' + fmtHalfGstModal(cgstAmt);
    if (document.getElementById('settle-sgst-val')) document.getElementById('settle-sgst-val').textContent = '₹ ' + fmtHalfGstModal(sgstAmt);
    if (document.getElementById('settle-gst-rate-val')) document.getElementById('settle-gst-rate-val').textContent = gstRate;
    if (document.getElementById('settle-tax-val')) document.getElementById('settle-tax-val').textContent = '₹ ' + taxAmt.toLocaleString('en-IN');
    document.getElementById('settle-grand-total-val').textContent = '₹ ' + grandTotal.toLocaleString('en-IN');
  }

  function printRunningSessionBill() {
    if (activeSessionMode === 'room') {
      return printRunningRoomBill();
    }
    return printRunningTableBill();
  }

  function printRunningTableBill() {
    if (!selectedTableId || !tableSessions[selectedTableId]) {
      alert('No active KOTs found for this table.');
      return;
    }
    const sess = tableSessions[selectedTableId];
    const subtotalRounded = Math.round(Number(sess.subtotal || 0));
    const discAmt = Math.round(Number(sess.discount_amount || 0));
    const taxableSubtotal = Math.max(0, Math.round(subtotalRounded - discAmt));
    const gstRate = parseFloat(sess.gst_rate || 5);
    const taxAmt = Math.round((taxableSubtotal * gstRate) / 100);
    const grossTotal = Math.round(taxableSubtotal + taxAmt);
    const univ = getUniversalDiscount(grossTotal);
    const uAmt = univ.amount > 0 ? univ.amount : Math.round(Number(sess.universal_discount_amount || 0));
    const grandTotal = Math.max(0, Math.round(grossTotal - uAmt));

    showKotModal({
      order_number: `PREVIEW-RF-${sess.table_number || selectedTableId}`,
      order_type: sess.order_type || currentOrderType || 'Table Dine-in',
      table_number: sess.table_number || null,
      room_number: sess.room_number || null,
      customer_name: sess.customer_name || 'Guest',
      billing_type: 'Running Table Bill (Preview)',
      is_kot: false,
      kot_orders: (sess.kots || []).map(k => ({
        order_number: k.order_number,
        kot_number: k.order_number,
        subtotal: k.subtotal || 0,
        table_number: sess.table_number || null,
        room_number: sess.room_number || null,
      })),
      items: sess.consolidated_items || [],
      subtotal: subtotalRounded,
      discount_type: sess.discount_type || 'percentage',
      discount_percentage: sess.discount_percentage || 0,
      discount_amount: discAmt,
      universal_discount_type: univ.amount > 0 ? univ.type : (sess.universal_discount_type || 'percentage'),
      universal_discount_value: univ.amount > 0 ? univ.value : (sess.universal_discount_value || 0),
      universal_discount_amount: uAmt,
      tax_percentage: gstRate,
      tax_amount: taxAmt,
      total_amount: grandTotal,
    });
  }

  function printRunningRoomBill() {
    if (!selectedRoomId || !roomSessions[selectedRoomId]) {
      alert('No active KOTs found for this room.');
      return;
    }
    const sess = roomSessions[selectedRoomId];
    const subtotalRounded = Math.round(Number(sess.subtotal || 0));
    const discAmt = Math.round(Number(sess.discount_amount || 0));
    const taxableSubtotal = Math.max(0, Math.round(subtotalRounded - discAmt));
    const gstRate = parseFloat(sess.gst_rate || 5);
    const taxAmt = Math.round((taxableSubtotal * gstRate) / 100);
    const grossTotal = Math.round(taxableSubtotal + taxAmt);
    const univ = getUniversalDiscount(grossTotal);
    const uAmt = univ.amount > 0 ? univ.amount : Math.round(Number(sess.universal_discount_amount || 0));
    const grandTotal = Math.max(0, Math.round(grossTotal - uAmt));

    showKotModal({
      order_number: `PREVIEW-RM-${sess.room_number}`,
      order_type: 'Room Dining',
      room_number: sess.room_number,
      customer_name: sess.customer_name || 'Guest',
      billing_type: 'Running Room Bill (Preview)',
      is_kot: false,
      kot_orders: (sess.kots || []).map(k => ({
        order_number: k.order_number,
        kot_number: k.order_number,
        subtotal: k.subtotal || 0,
        room_number: sess.room_number,
      })),
      items: sess.consolidated_items || [],
      subtotal: subtotalRounded,
      discount_type: sess.discount_type || 'percentage',
      discount_percentage: sess.discount_percentage || 0,
      discount_amount: discAmt,
      universal_discount_type: univ.amount > 0 ? univ.type : (sess.universal_discount_type || 'percentage'),
      universal_discount_value: univ.amount > 0 ? univ.value : (sess.universal_discount_value || 0),
      universal_discount_amount: uAmt,
      tax_percentage: gstRate,
      tax_amount: taxAmt,
      total_amount: grandTotal,
    });
  }

  function closeTableSettleModal() {
    document.getElementById('table-settle-modal').style.display = 'none';
  }

  async function confirmTableSettlement() {
    if (activeSettleMode === 'room' && !selectedRoomId) return;
    if (activeSettleMode === 'table' && !selectedTableId) return;
    const selectedMode = document.querySelector('input[name="settle_billing_type"]:checked')?.value;
    if (!selectedMode) {
      alert('Please choose a settlement mode.');
      return;
    }

    try {
      const btn = document.getElementById('btn-confirm-settlement');
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing Settlement...';
      }

      const gstinVal = document.getElementById('settle-customer-gstin')?.value?.trim();
      const targetEndpoint = (activeSettleMode === 'room')
        ? `{{ url('pos/rooms') }}/${selectedRoomId}/settle`
        : `{{ url('pos/tables') }}/${selectedTableId}/settle`;

      const res = await fetch(targetEndpoint, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": "{{ csrf_token() }}",
          "Accept": "application/json"
        },
        body: JSON.stringify({
          billing_type: selectedMode,
          customer_gstin: gstinVal || null,
          has_privilege_card: document.getElementById('pos-has-privilege')?.checked ? 1 : 0,
          privilege_card_no: document.getElementById('pos-priv-no')?.value?.trim() || null,
          company_id: document.getElementById('pos-company-select')?.value || null,
          food_discount_type: document.getElementById('pos-priv-food-type')?.value || 'percentage',
          food_discount_value: parseFloat(document.getElementById('pos-priv-food-val')?.value || 0),
          universal_discount_type: document.getElementById('settle-univ-disc-type')?.value || 'percentage',
          universal_discount_value: parseFloat(document.getElementById('settle-univ-disc-val')?.value || 0)
        })
      });

      const data = await res.json();
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check"></i> Confirm Settlement & Print Final Bill';
      }

      if (data.success) {
        closeTableSettleModal();

        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'success',
            title: activeSettleMode === 'room' ? 'RMF Bill Generated!' : 'Table Settled & Bill Generated!',
            text: data.message,
            timer: 2500,
            showConfirmButton: false
          });
        }

        // Show Single Consolidated Final Bill
        showKotModal(data.bill);

        if (activeSettleMode === 'room') {
          if (data.roomSessions) {
            roomSessions = data.roomSessions;
          } else {
            delete roomSessions[selectedRoomId];
          }
          updateRoomCardsDom();
        } else {
          if (data.tableSessions) {
            tableSessions = data.tableSessions;
          } else {
            delete tableSessions[selectedTableId];
          }
          selectedTableId = null;
          updateTablePillsDom();
        }
        renderActiveTableSessionBox();
        renderCart();
        updateRoomPickerNote();

      } else {
        alert(data.message || 'Settlement failed.');
      }
    } catch(e) {
      console.error(e);
      alert('Network or server error during settlement.');
      const btn = document.getElementById('btn-confirm-settlement');
      if (btn) btn.disabled = false;
    }
  }

  // 8. Inline Running KOTs Viewer Section (below KOTs button)
  function toggleInlineKotsSection(forceShow = null) {
    const sec = document.getElementById('inline-running-kots-section');
    if (!sec) return;
    const shouldShow = forceShow !== null ? forceShow : (sec.style.display === 'none' || sec.style.display === '');
    if (shouldShow) {
      renderInlineRunningKots();
      sec.style.display = 'block';
    } else {
      sec.style.display = 'none';
    }
  }

  function renderInlineRunningKots() {
    const sess = (activeSessionMode === 'room' && selectedRoomId)
      ? roomSessions[selectedRoomId]
      : (selectedTableId ? tableSessions[selectedTableId] : null);
    if (!sess) return;
    const totalQty = (sess.raw_items || []).reduce((acc, ri) => acc + (parseInt(ri.quantity) || 1), 0);

    const sub = document.getElementById('inline-kots-subtitle');
    if (sub) sub.textContent = `Running KOTs (${sess.kots_count}) • Total Items: ${totalQty}`;

    const container = document.getElementById('inline-running-kots-content');
    if (!container) return;
    let html = '';

    const isEditingThisKot = (kot) => (activeEditingKotId !== null && String(activeEditingKotId) === String(kot.id));
    const menuSelectEl = document.getElementById('edit-kot-add-item-select');
    const menuOptionsHtml = menuSelectEl ? menuSelectEl.innerHTML : '<option value="">-- Choose Menu Item to Add --</option>';

    (sess.kots || []).forEach((k, idx) => {
      const kotItems = (k.items && k.items.length > 0)
        ? k.items
        : (sess.raw_items || []).filter(ri => ri.kot_id === k.id);

      const editing = isEditingThisKot(k);

      if (editing) {
        html += `
          <div class="bg-white border-2 border-indigo-400 rounded-xl p-3 shadow-sm space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-1.5 border-b border-indigo-100 pb-2">
              <div class="flex items-center gap-1.5">
                <span class="w-5 h-5 rounded-md bg-indigo-600 text-white text-[10px] font-black flex items-center justify-center">#${idx + 1}</span>
                <span class="font-mono font-bold text-[11px] text-slate-900">${escapeHtml(k.order_number)}</span>
                <span class="text-[10px] font-bold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded">Editing</span>
              </div>
              <button type="button" onclick="closeInlineEditKot()" class="px-2 py-0.5 text-[10.5px] font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-md cursor-pointer">
                Cancel
              </button>
            </div>

            <div class="divide-y divide-slate-100 text-[11px]">
              ${activeEditingKotItems.length === 0
                ? `<div class="text-center py-3 text-xs text-rose-500 font-bold">No items left. Add an item below or click Cancel.</div>`
                : activeEditingKotItems.map((it, itemIdx) => `
                  <div class="py-1.5 flex items-center justify-between gap-2">
                    <div class="min-w-0 flex-1">
                      <span class="font-bold text-slate-900 truncate block">${escapeHtml(it.name)}</span>
                      ${it.instructions ? `<div class="text-[9.5px] text-slate-400 italic">${escapeHtml(it.instructions)}</div>` : ''}
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                      <div class="flex items-center border border-slate-200 rounded-lg overflow-hidden bg-slate-50">
                        <button type="button" onclick="changeEditKotQty(${itemIdx}, -1)" class="w-6 h-6 flex items-center justify-center font-bold text-slate-700 hover:bg-slate-200 cursor-pointer">-</button>
                        <input type="number" min="1" value="${it.quantity}" onchange="setEditKotQty(${itemIdx}, this.value)" class="w-10 h-6 text-center font-mono font-bold text-[11px] text-slate-900 bg-white border-x border-slate-200 focus:outline-none">
                        <button type="button" onclick="changeEditKotQty(${itemIdx}, 1)" class="w-6 h-6 flex items-center justify-center font-bold text-slate-700 hover:bg-slate-200 cursor-pointer">+</button>
                      </div>
                      <button type="button" onclick="removeEditKotItem(${itemIdx})" class="w-6 h-6 rounded-lg text-rose-500 hover:bg-rose-50 border border-rose-200 flex items-center justify-center cursor-pointer" title="Delete item">
                        <i class="fa-solid fa-trash-can text-[10px]"></i>
                      </button>
                    </div>
                  </div>
                `).join('')}
            </div>

            <div class="pt-2 border-t border-slate-100 space-y-2">
              <div class="flex items-center gap-1.5">
                <select id="inline-edit-kot-add-select" class="flex-1 min-w-0 h-8 px-2 text-[11px] font-medium rounded-lg border border-slate-300 bg-white focus:outline-none focus:border-indigo-500">
                  ${menuOptionsHtml}
                </select>
                <button type="button" onclick="addDishToEditKot('inline-edit-kot-add-select')" class="px-2.5 h-8 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold flex items-center gap-1 cursor-pointer shrink-0">
                  <i class="fa-solid fa-plus text-[9px]"></i> Add
                </button>
              </div>
              <div class="flex items-center justify-end gap-1.5">
                <button type="button" onclick="closeInlineEditKot()" class="px-3 py-1.5 rounded-lg text-[11px] font-bold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 cursor-pointer">
                  Cancel
                </button>
                <button type="button" id="btn-save-edit-kot" onclick="saveEditKot()" class="px-3 py-1.5 rounded-lg text-[11px] font-extrabold text-white bg-emerald-600 hover:bg-emerald-700 cursor-pointer flex items-center gap-1">
                  <i class="fa-solid fa-check text-[10px]"></i> Update KOT
                </button>
              </div>
            </div>
          </div>
        `;
        return;
      }

      html += `
        <div class="bg-white border border-amber-200/80 rounded-xl p-2.5 shadow-2xs space-y-2">
          <div class="flex flex-wrap items-center justify-between gap-1.5 border-b border-slate-100 pb-1.5">
            <div class="flex items-center gap-1.5">
              <span class="w-5 h-5 rounded-md bg-amber-100 text-amber-800 text-[10px] font-black flex items-center justify-center">#${idx + 1}</span>
              <span class="font-mono font-bold text-[11px] text-slate-900">${escapeHtml(k.order_number)}</span>
              <span class="text-[10px] text-slate-400 font-medium"><i class="fa-regular fa-clock text-[9px]"></i> ${k.time}</span>
            </div>
            <div class="flex items-center gap-1.5">
              <button type="button" onclick="toggleInlineEditKot(${k.id})" class="px-2 py-0.5 text-[10.5px] font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-md transition-colors cursor-pointer flex items-center gap-1" title="Edit items in this KOT">
                <i class="fa-solid fa-pen-to-square text-[9px]"></i> Edit KOT
              </button>
              <button type="button" onclick="reprintOrderKot(${k.id})" class="px-2 py-0.5 text-[10.5px] font-bold text-slate-700 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-md transition-colors cursor-pointer flex items-center gap-1" title="Print KOT Slip">
                <i class="fa-solid fa-print text-[9px] text-indigo-600"></i> Print
              </button>
            </div>
          </div>
          <div class="divide-y divide-slate-100 text-[11px]">
            ${kotItems.map(it => {
              const resolvedId = it.id || (sess.raw_items || []).find(r => r.kot_id == k.id && r.item_name == it.item_name && r.id)?.id || 0;
              return `
                <div class="py-1.5 flex justify-between items-center gap-2">
                  <div class="min-w-0">
                    <span class="font-bold text-slate-900 truncate block">${escapeHtml(it.item_name)}</span>
                    ${it.instructions ? `<div class="text-[9.5px] text-amber-700 italic">Note: ${escapeHtml(it.instructions)}</div>` : ''}
                  </div>
                  <div class="flex items-center gap-1.5 shrink-0">
                    <span class="px-2 py-0.5 bg-amber-100 text-amber-900 font-mono font-black text-[10.5px] rounded">Qty: ${it.quantity}</span>
                    <button type="button" onclick="cancelKotItem(${k.id}, ${resolvedId}, '${escapeHtml(it.item_name)}')" class="px-1.5 py-0.5 text-[10px] font-bold text-rose-600 hover:text-rose-800 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded transition-colors cursor-pointer flex items-center gap-1" title="Cancel this item from KOT">
                      <i class="fa-solid fa-trash-can text-[9px]"></i> Cancel
                    </button>
                  </div>
                </div>
              `;
            }).join('')}
          </div>
        </div>
      `;
    });

    container.innerHTML = html || '<div class="text-center text-slate-400 py-3 text-xs">No active KOT items found.</div>';
    initInlineEditKotSelect2();
  }

  function posFoodSelect2Matcher(params, data) {
    if ($.trim(params.term) === '') {
      return data;
    }
    if (typeof data.text === 'undefined') {
      return null;
    }
    const term = params.term.toLowerCase();
    const el = data.element;
    const text = (data.text || '').toLowerCase();
    const code = el ? (el.getAttribute('data-code') || '').toLowerCase() : '';
    const sku = el ? (el.getAttribute('data-sku') || '').toLowerCase() : '';
    const name = el ? (el.getAttribute('data-name') || '').toLowerCase() : '';
    if (text.includes(term) || code.includes(term) || sku.includes(term) || name.includes(term)) {
      return data;
    }
    return null;
  }

  function initInlineEditKotSelect2() {
    if (typeof $ === 'undefined' || typeof $.fn.select2 === 'undefined') return;
    const $sel = $('#inline-edit-kot-add-select');
    if ($sel.length && !$sel.hasClass('select2-hidden-accessible')) {
      $sel.select2({
        width: '100%',
        placeholder: 'Search food by name or code...',
        allowClear: true,
        matcher: posFoodSelect2Matcher
      });
    }
  }

  function openRunningKotsModal() {
    toggleInlineKotsSection();
  }

  function closeRunningKotsModal() {
    const modal = document.getElementById('running-kots-modal');
    if (modal) modal.style.display = 'none';
  }

  // Cancel an individual food item inside a KOT
  async function cancelKotItem(orderId, itemId, itemName) {
    const result = (typeof Swal !== 'undefined')
      ? await Swal.fire({
          title: 'Cancel Item from KOT?',
          text: `Are you sure you want to cancel "${itemName}" from this KOT? Kitchen store inventory will be restored.`,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#e11d48',
          cancelButtonColor: '#64748b',
          confirmButtonText: 'Yes, Cancel Item',
          cancelButtonText: 'No, Keep'
        })
      : { isConfirmed: confirm(`Cancel "${itemName}" from KOT?`) };

    if (!result.isConfirmed) return;

    try {
      const targetUrl = (itemId && itemId !== 'undefined' && parseInt(itemId) > 0)
        ? `{{ url('pos/orders') }}/${orderId}/items/${itemId}/cancel`
        : `{{ url('pos/orders') }}/${orderId}/cancel-item`;

      const resp = await fetch(targetUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json',
        },
        body: JSON.stringify({
          item_id: itemId,
          item_name: itemName
        })
      });
      if (!resp.ok) {
        const errText = await resp.text();
        let errMsg = 'Failed to cancel item.';
        try { errMsg = JSON.parse(errText).message || errMsg; } catch (_) {}
        alert(errMsg);
        return;
      }

      const data = await resp.json();

      if (data.success) {
        tableSessions = data.tableSessions || {};
        if (data.roomSessions) roomSessions = data.roomSessions;
        if (Array.isArray(data.allTables)) {
          allTablesData = data.allTables;
        }

        if (activeSessionMode === 'room') {
          if (!roomSessions[selectedRoomId]) {
            closeRunningKotsModal();
            toggleInlineKotsSection(false);
          }
        } else if (data.table_released || !tableSessions[selectedTableId]) {
          closeRunningKotsModal();
          toggleInlineKotsSection(false);
          selectedTableId = null;
        }

        try { updateTablePillsDom(); } catch (err) { console.error('updateTablePillsDom:', err); }
        try { updateRoomCardsDom(); } catch (err) { console.error('updateRoomCardsDom:', err); }
        try { renderActiveTableSessionBox(); } catch (err) { console.error('renderActiveTableSessionBox:', err); }
        try { renderCart(); } catch (err) { console.error('renderCart:', err); }

        if ((activeSessionMode === 'room' && selectedRoomId && roomSessions[selectedRoomId]) || (selectedTableId && tableSessions[selectedTableId])) {
          toggleInlineKotsSection(true);
        }

        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'success',
            title: 'Item Cancelled',
            text: data.message,
            timer: 1800,
            showConfirmButton: false
          });
        }
      } else {
        alert(data.message || 'Failed to cancel item.');
      }
    } catch (e) {
      console.error('cancelKotItem error:', e);
      alert('Error cancelling item: ' + (e?.message || 'Network error'));
    }
  }

  // Edit KOT Items & Quantities Modal
  let activeEditingKotId = null;
  let activeEditingKotItems = [];

  function toggleInlineEditKot(orderId) {
    if (activeEditingKotId !== null && String(activeEditingKotId) === String(orderId)) {
      closeInlineEditKot();
      return;
    }
    const isRoomMode = (activeSessionMode === 'room' && selectedRoomId && roomSessions[selectedRoomId]);
    const sess = isRoomMode
      ? roomSessions[selectedRoomId]
      : (selectedTableId ? tableSessions[selectedTableId] : null);
    if (!sess) return;
    const kot = (sess.kots || []).find(k => k.id == orderId);
    if (!kot) return;

    activeEditingKotId = orderId;
    const rawItems = (kot.items && kot.items.length > 0)
      ? kot.items
      : (sess.raw_items || []).filter(ri => ri.kot_id == orderId);

    activeEditingKotItems = rawItems.map(it => ({
      id: it.id || null,
      pos_item_id: it.pos_item_id || null,
      name: it.item_name,
      price: parseFloat(it.unit_price) || 0,
      quantity: parseInt(it.quantity) || 1,
      instructions: it.instructions || '',
    }));

    renderInlineRunningKots();
  }

  function closeInlineEditKot() {
    activeEditingKotId = null;
    activeEditingKotItems = [];
    renderInlineRunningKots();
  }

  function openEditKotModal(orderId) {
    toggleInlineEditKot(orderId);
  }

  function closeEditKotModal() {
    const modal = document.getElementById('edit-kot-modal');
    if (modal) modal.style.display = 'none';
    activeEditingKotId = null;
    activeEditingKotItems = [];
  }

  function renderEditKotItemsList() {
    renderInlineRunningKots();
    const list = document.getElementById('edit-kot-items-list');
    if (!list) return;

    if (activeEditingKotItems.length === 0) {
      list.innerHTML = `<div class="text-center py-4 text-xs text-rose-500 font-bold">No items left in this KOT. Please add an item or cancel using the cancel item button.</div>`;
      return;
    }

    list.innerHTML = activeEditingKotItems.map((it, idx) => `
      <div class="flex items-center justify-between p-2 bg-white rounded-lg border border-slate-200 text-xs">
        <div class="flex-1 pr-2">
          <div class="font-bold text-slate-800">${escapeHtml(it.name)}</div>
          ${it.instructions ? `<div class="text-[10px] text-slate-400 italic">${escapeHtml(it.instructions)}</div>` : ''}
        </div>
        <div class="flex items-center gap-2">
          <div class="flex items-center border border-slate-200 rounded-lg overflow-hidden bg-slate-50">
            <button type="button" onclick="changeEditKotQty(${idx}, -1)" class="w-6 h-6 flex items-center justify-center font-bold text-slate-600 hover:bg-slate-200 cursor-pointer">-</button>
            <input type="number" min="1" value="${it.quantity}" onchange="setEditKotQty(${idx}, this.value)" class="w-11 h-6 text-center font-mono font-bold text-xs text-slate-900 bg-white border-x border-slate-200 focus:outline-none">
            <button type="button" onclick="changeEditKotQty(${idx}, 1)" class="w-6 h-6 flex items-center justify-center font-bold text-slate-600 hover:bg-slate-200 cursor-pointer">+</button>
          </div>
          <button type="button" onclick="removeEditKotItem(${idx})" class="w-6 h-6 rounded-lg text-rose-500 hover:bg-rose-50 flex items-center justify-center cursor-pointer" title="Remove item">
            <i class="fa-solid fa-trash-can text-xs"></i>
          </button>
        </div>
      </div>
    `).join('');
  }

  function changeEditKotQty(idx, delta) {
    if (!activeEditingKotItems[idx]) return;
    activeEditingKotItems[idx].quantity = Math.max(1, activeEditingKotItems[idx].quantity + delta);
    renderEditKotItemsList();
  }

  function setEditKotQty(idx, rawVal) {
    if (!activeEditingKotItems[idx]) return;
    const q = parseInt(rawVal, 10);
    activeEditingKotItems[idx].quantity = (!isNaN(q) && q >= 1) ? q : 1;
    renderEditKotItemsList();
  }

  function removeEditKotItem(idx) {
    if (!activeEditingKotItems[idx]) return;
    activeEditingKotItems.splice(idx, 1);
    renderEditKotItemsList();
  }

  function addDishToEditKot(selectId = 'edit-kot-add-item-select') {
    const select = document.getElementById(selectId);
    if (!select || !select.value) return;

    const opt = select.options[select.selectedIndex];
    const dishId = select.value;
    const name = opt.getAttribute('data-name');
    const price = parseFloat(opt.getAttribute('data-price')) || 0;

    const existing = activeEditingKotItems.find(it => it.pos_item_id == dishId);
    if (existing) {
      existing.quantity += 1;
    } else {
      activeEditingKotItems.push({
        id: null,
        pos_item_id: dishId,
        name: name,
        price: price,
        quantity: 1,
        instructions: ''
      });
    }

    select.value = '';
    if (typeof $ !== 'undefined' && $(select).data('select2')) {
      $(select).val('').trigger('change.select2');
    }
    renderEditKotItemsList();
  }

  async function saveEditKot() {
    if (!activeEditingKotId) return;

    if (activeEditingKotItems.length === 0) {
      alert('KOT must have at least 1 item! To cancel the entire KOT, use the Cancel Item button in the running KOTs modal.');
      return;
    }

    const btn = document.getElementById('btn-save-edit-kot');
    if (btn) btn.disabled = true;

    try {
      const resp = await fetch(`{{ url('pos/orders') }}/${activeEditingKotId}/update-items`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json',
        },
        body: JSON.stringify({
          items: activeEditingKotItems
        })
      });

      const data = await resp.json();
      if (data.success) {
        tableSessions = data.tableSessions;
        if (data.roomSessions) roomSessions = data.roomSessions;
        if (data.allTables) allTablesData = data.allTables;

        closeEditKotModal();
        closeRunningKotsModal();
        updateTablePillsDom();
        updateRoomCardsDom();
        renderActiveTableSessionBox();
        renderCart();

        if (typeof Swal !== 'undefined') {
          await Swal.fire({
            icon: 'success',
            title: 'KOT Updated',
            text: data.message,
            timer: 1500,
            showConfirmButton: false
          });
        } else {
          alert(data.message || 'KOT Updated');
        }

        if (data.order) {
          showKotModal(data.order);
        } else {
          openRunningKotsModal();
        }
      } else {
        alert(data.message || 'Failed to update KOT.');
      }
    } catch(e) {
      console.error(e);
      alert('Error saving KOT changes.');
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  // Shift Dining Table (Table A -> Table B)
  function openShiftTableModal(tableId = null) {
    const tid = tableId || selectedTableId;
    if (!tid || !tableSessions[tid]) {
      alert('Please select an active table session to shift!');
      return;
    }
    const sess = tableSessions[tid];

    document.getElementById('shift-source-table-name').textContent = `Table ${sess.table_number} (${sess.table_name})`;
    document.getElementById('shift-source-table-details').textContent = 
      `${sess.kots_count} active KOT(s) • Guest: ${sess.customer_name || 'Walk-in'}`;

    const select = document.getElementById('shift-target-table-select');
    select.innerHTML = '<option value="">-- Choose Target Table --</option>';

    allTablesData.forEach(tbl => {
      if (tbl.id == tid) return; // Skip current table
      const isAvailable = tbl.status === 'available';
      const isOccupied = tbl.status === 'booked';
      const label = `Table ${tbl.table_number} (${tbl.table_name}) - ${isAvailable ? 'Available' : (isOccupied ? 'Occupied (Merge KOTs)' : 'Inactive')}`;
      if (tbl.status !== 'inactive') {
        select.innerHTML += `<option value="${tbl.id}">${label}</option>`;
      }
    });

    document.getElementById('shift-table-modal').setAttribute('data-source-table-id', tid);
    document.getElementById('shift-table-modal').style.display = 'flex';
  }

  function closeShiftTableModal() {
    document.getElementById('shift-table-modal').style.display = 'none';
  }

  async function confirmShiftTable() {
    const modal = document.getElementById('shift-table-modal');
    const sourceTableId = modal.getAttribute('data-source-table-id') || selectedTableId;
    const targetTableId = document.getElementById('shift-target-table-select').value;

    if (!targetTableId) {
      alert('Please select a target table to shift to!');
      return;
    }

    const btn = document.getElementById('btn-confirm-shift-table');
    if (btn) btn.disabled = true;

    try {
      const resp = await fetch(`{{ url('pos/tables') }}/${sourceTableId}/shift`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json',
        },
        body: JSON.stringify({
          target_table_id: targetTableId
        })
      });

      const data = await resp.json();
      if (data.success) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'success',
            title: 'Table Shifted!',
            text: data.message,
            timer: 2500,
            showConfirmButton: false
          });
        }

        tableSessions = data.tableSessions;
        allTablesData = data.allTables;

        closeShiftTableModal();

        // Switch selection to new table
        selectedTableId = parseInt(data.new_table_id);
        const tblSelect = document.getElementById('pos-table-select');
        if (tblSelect) {
          tblSelect.value = selectedTableId.toString();
          if (typeof $ !== 'undefined' && $(tblSelect).data('select2')) {
            $(tblSelect).trigger('change.select2Sync');
          }
        }

        updateTablePillsDom();
        renderActiveTableSessionBox();
        renderCart();
        updateRoomPickerNote();
      } else {
        alert(data.message || 'Failed to shift table.');
      }
    } catch(e) {
      console.error(e);
      alert('Error shifting table.');
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  // 9. KOT Thermal Slip Modal Handling (Supports KOT tickets and Final Bills)
  let activeKotOrder = null;

  function showKotModal(order) {
    closeRunningKotsModal();
    activeKotOrder = order;
    const timeStr = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

    let dest = order.order_type;
    if (order.table_number) {
      dest = order.table_number;
      if (order.room_number) {
        dest += ` (Folio: Room ${order.room_number})`;
      }
    } else if (order.room_number) {
      dest = `Room ${order.room_number}`;
    }

    const guestName = order.customer_name || 'Guest';
    const isKot = (order.is_kot === true || order.is_kot === 1);
    const billingType = isKot ? 'Pending Settlement' : (order.billing_type || 'Paid');
    const grandTotalFmt = Number(order.total_amount).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const notesStr = order.special_instructions ? `Instructions: ${order.special_instructions}` : 'Instructions: None';

    // Update Modal Title & Badge
    if (isKot) {
      document.getElementById('kot-modal-title').innerHTML = '<i class="fa-solid fa-kitchen-set text-amber-400"></i> Kitchen Order Token (KOT Slip)';
      document.getElementById('kot-modal-subtitle').textContent = `Kitchen copy for order #${order.order_number}`;
      document.getElementById('kot-guest-badge-header').textContent = '*** KOT ORDER SUMMARY ***';
      document.getElementById('kot-kitchen-badge-header').textContent = `*** DUPLICATE COPY (FOR KITCHEN) - KOT #${order.kot_sequence || 1} ***`;
    } else {
      document.getElementById('kot-modal-title').innerHTML = '<i class="fa-solid fa-receipt text-emerald-400"></i> Final POS Guest Bill &amp; Tax Invoice';
      document.getElementById('kot-modal-subtitle').textContent = `Consolidated bill #${order.order_number} for customer`;
      document.getElementById('kot-guest-badge-header').textContent = '*** ORIGINAL BILL (FOR GUEST) ***';
      document.getElementById('kot-kitchen-badge-header').textContent = '*** DUPLICATE COPY (RESTAURANT AUDIT) ***';
    }

    let guestItemsHtml = '';
    let kitchenItemsHtml = '';
    let totQty = 0;

    (order.items || []).forEach(it => {
      const q = parseInt(it.quantity, 10);
      totQty += q;

      if (isKot) {
        guestItemsHtml += `
          <tr>
            <td class="py-1">
              <div class="font-bold text-slate-900">${escapeHtml(it.item_name)}</div>
              ${it.instructions ? `<div class="text-[9.5px] italic text-slate-500">${escapeHtml(it.instructions)}</div>` : ''}
            </td>
            <td class="text-center font-bold font-mono py-1">${q}</td>
          </tr>
        `;
      }

      kitchenItemsHtml += `
        <tr>
          <td class="py-1">
            <div class="font-bold text-slate-900">${escapeHtml(it.item_name)}</div>
            ${it.instructions ? `<div class="text-[10px] font-bold text-rose-700 bg-rose-50 px-1 rounded inline-block mt-0.5">Note: ${escapeHtml(it.instructions)}</div>` : ''}
          </td>
          <td class="text-center font-black text-xs font-mono py-1 text-slate-900">${q}</td>
        </tr>
      `;
    });

    // Populate Guest Ticket
    document.getElementById('kot-guest-order-num').innerHTML = `<strong>${isKot ? 'KOT' : 'BILL'}: ${order.order_number}</strong>`;
    document.getElementById('kot-guest-time').textContent = `Time: ${timeStr}`;
    document.getElementById('kot-guest-dest').textContent = dest;
    document.getElementById('kot-guest-name').textContent = guestName;
    document.getElementById('kot-guest-billing').textContent = billingType;

    // Show / hide GSTIN on guest bill
    const gstinRow = document.getElementById('row-kot-guest-gstin');
    const gstinSpan = document.getElementById('kot-guest-gstin');
    if (gstinRow && gstinSpan) {
      if (order.customer_gstin) {
        gstinRow.style.display = 'block';
        gstinSpan.textContent = order.customer_gstin;
      } else {
        gstinRow.style.display = 'none';
      }
    }

    const kotsRow = document.getElementById('row-kot-guest-kots');
    const kotsListSpan = document.getElementById('kot-guest-kots-list');
    const primaryTableWrap = document.getElementById('kot-guest-primary-table-wrap');
    const foodItemsSec = document.getElementById('kot-guest-food-items-section');
    const foodItemsTbody = document.getElementById('kot-guest-food-items-tbody');

    if (!isKot) {
      const kotsList = Array.isArray(order.kot_orders) && order.kot_orders.length > 0
        ? order.kot_orders
        : (order.kot_number ? [{ order_number: order.kot_number, kot_number: order.kot_number }] : []);
      const kotNumbersCsv = kotsList
        .map(k => k.kot_number || k.order_number)
        .filter(Boolean)
        .join(', ');

      if (kotsRow && kotsListSpan) {
        if (kotNumbersCsv) {
          kotsListSpan.textContent = kotNumbersCsv;
          kotsRow.style.display = 'block';
        } else {
          kotsRow.style.display = 'none';
        }
      }
    } else if (kotsRow) {
      kotsRow.style.display = 'none';
    }

    const col1 = document.getElementById('kot-guest-col-1');
    const col2 = document.getElementById('kot-guest-col-2');
    const totLbl = document.getElementById('kot-guest-total-label');
    if (col1) col1.textContent = 'Item(s)';
    if (col2) col2.textContent = 'Qty';
    if (totLbl) totLbl.textContent = 'Total Qty';

    document.getElementById('kot-guest-items-table').innerHTML = guestItemsHtml;

    if (!isKot && Array.isArray(order.items) && order.items.length > 0 && foodItemsSec && foodItemsTbody) {
      if (primaryTableWrap) primaryTableWrap.style.display = 'none';
      foodItemsTbody.innerHTML = order.items.map(it => {
        const q = parseInt(it.quantity || 1, 10);
        const rate = Number(it.unit_price ?? it.price ?? 0);
        const lineAmt = Number(it.line_total ?? (rate * q));
        return `
          <tr>
            <td class="py-0.5 font-semibold text-slate-900">${escapeHtml(it.item_name)}</td>
            <td class="py-0.5 text-center font-mono">${q}</td>
            <td class="py-0.5 text-right font-mono">${rate.toFixed(0)}</td>
            <td class="py-0.5 text-right font-mono font-bold">${lineAmt.toFixed(0)}</td>
          </tr>
        `;
      }).join('');
      foodItemsSec.classList.remove('hidden');
    } else {
      if (primaryTableWrap) primaryTableWrap.style.display = 'block';
      if (foodItemsTbody) foodItemsTbody.innerHTML = '';
      if (foodItemsSec) foodItemsSec.classList.add('hidden');
    }

    document.getElementById('kot-guest-total-qty').textContent = totQty;
    document.getElementById('kot-guest-grand-total').textContent = Math.round(Number(order.total_amount || 0)).toLocaleString('en-IN');
    document.getElementById('kot-guest-notes-line').textContent = notesStr;

    const compRow = document.getElementById('row-kot-guest-company');
    const compSpan = document.getElementById('kot-guest-company');
    if (compRow && compSpan) {
      if (!isKot && order.company_name) {
        compSpan.textContent = order.company_name;
        compRow.style.display = 'block';
      } else {
        compRow.style.display = 'none';
      }
    }

    // KOT ticket: Hide rates, taxes, grand totals (only quantities shown)
    // Bill invoice: Show rates, taxes, grand totals
    const amountHeader = document.getElementById('kot-guest-amount-header');
    const dividerTax = document.getElementById('divider-kot-guest-tax');
    const taxBreakdownRow = document.getElementById('kot-guest-tax-breakdown');
    const dividerTotal = document.getElementById('divider-kot-guest-total');
    const wrapGrandTotal = document.getElementById('wrap-kot-guest-grand-total');
    const kotUnsettledNote = document.getElementById('kot-guest-unsettled-note');

    if (isKot) {
      if (amountHeader) amountHeader.style.display = 'none';
      if (dividerTax) dividerTax.style.display = 'none';
      if (taxBreakdownRow) taxBreakdownRow.style.display = 'none';
      if (dividerTotal) dividerTotal.style.display = 'none';
      if (wrapGrandTotal) wrapGrandTotal.style.display = 'none';
      if (kotUnsettledNote) kotUnsettledNote.style.display = 'block';
    } else {
      if (amountHeader) amountHeader.style.display = 'table-cell';
      if (dividerTax) dividerTax.style.display = 'block';
      if (taxBreakdownRow) taxBreakdownRow.style.display = 'block';
      if (dividerTotal) dividerTotal.style.display = 'block';
      if (wrapGrandTotal) wrapGrandTotal.style.display = 'inline';
      if (kotUnsettledNote) kotUnsettledNote.style.display = 'none';

      // Tax breakdown for food bill (CGST 2.5% + SGST 2.5%)
      const taxAmt = Math.round(Number(order.tax_amount || 0));
      const taxRate = parseFloat(order.tax_percentage || 5);
      const halfRate = taxRate / 2;
      const cgstAmt = Math.round((taxAmt / 2) * 100) / 100;
      const sgstAmt = cgstAmt;
      const subtotalRounded = Math.round(Number(order.subtotal || (Number(order.total_amount) - taxAmt)));
      const subtotalFmt = subtotalRounded.toLocaleString('en-IN');
      const fmtKotHalf = v => Number.isInteger(v) ? v.toLocaleString('en-IN') : v.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      const cgstFmt = fmtKotHalf(cgstAmt);
      const sgstFmt = fmtKotHalf(sgstAmt);

      const privRow = document.getElementById('row-kot-guest-privilege');
      const privSpan = document.getElementById('kot-guest-privilege');
      if (privRow && privSpan) {
        if (order.privilege_card_no) {
          privSpan.textContent = order.privilege_card_no;
          privRow.style.display = 'block';
        } else {
          privRow.style.display = 'none';
        }
      }

      if (document.getElementById('kot-guest-subtotal')) document.getElementById('kot-guest-subtotal').textContent = subtotalFmt;

      const discAmt = Math.round(Number(order.discount_amount || 0));
      const rowKotDisc = document.getElementById('row-kot-guest-discount');
      if (rowKotDisc) {
        if (discAmt > 0) {
          rowKotDisc.classList.remove('hidden');
          rowKotDisc.style.display = 'flex';
          const dLabel = order.discount_type === 'amount'
            ? `₹${discAmt.toLocaleString('en-IN')}`
            : `${Number(order.discount_percentage || 0)}%`;
          if (document.getElementById('kot-guest-discount-rate')) document.getElementById('kot-guest-discount-rate').textContent = dLabel;
          if (document.getElementById('kot-guest-discount-amount')) document.getElementById('kot-guest-discount-amount').textContent = discAmt.toLocaleString('en-IN');
        } else {
          rowKotDisc.classList.add('hidden');
          rowKotDisc.style.display = 'none';
        }
      }

      const univDiscAmt = Math.round(Number(order.universal_discount_amount || 0));
      const rowKotUnivDisc = document.getElementById('row-kot-guest-universal-discount');
      if (rowKotUnivDisc) {
        if (univDiscAmt > 0) {
          rowKotUnivDisc.classList.remove('hidden');
          rowKotUnivDisc.style.display = 'flex';
          const uLabel = (order.universal_discount_type === 'percentage' && Number(order.universal_discount_value || 0) > 0)
            ? `${Number(order.universal_discount_value)}%`
            : `₹${univDiscAmt.toLocaleString('en-IN')}`;
          if (document.getElementById('kot-guest-universal-discount-rate')) document.getElementById('kot-guest-universal-discount-rate').textContent = uLabel;
          if (document.getElementById('kot-guest-universal-discount-amount')) document.getElementById('kot-guest-universal-discount-amount').textContent = univDiscAmt.toLocaleString('en-IN');
        } else {
          rowKotUnivDisc.classList.add('hidden');
          rowKotUnivDisc.style.display = 'none';
        }
      }
      if (document.getElementById('kot-guest-cgst-rate')) document.getElementById('kot-guest-cgst-rate').textContent = (halfRate % 1 === 0 ? halfRate.toString() : halfRate.toFixed(1));
      if (document.getElementById('kot-guest-sgst-rate')) document.getElementById('kot-guest-sgst-rate').textContent = (halfRate % 1 === 0 ? halfRate.toString() : halfRate.toFixed(1));
      if (document.getElementById('kot-guest-cgst-amount')) document.getElementById('kot-guest-cgst-amount').textContent = cgstFmt;
      if (document.getElementById('kot-guest-sgst-amount')) document.getElementById('kot-guest-sgst-amount').textContent = sgstFmt;
      if (document.getElementById('kot-guest-grand-total')) document.getElementById('kot-guest-grand-total').textContent = Math.round(Number(order.total_amount || 0)).toLocaleString('en-IN');
    }

    // Populate Kitchen Ticket (Only quantities, no amount)
    document.getElementById('kot-kitchen-order-num').innerHTML = `<strong>${isKot ? 'KOT' : 'BILL'}: ${order.order_number}</strong>`;
    document.getElementById('kot-kitchen-time').textContent = `Time: ${timeStr}`;
    document.getElementById('kot-kitchen-dest').textContent = dest;
    document.getElementById('kot-kitchen-name').textContent = guestName;
    document.getElementById('kot-kitchen-billing').textContent = billingType;
    document.getElementById('kot-kitchen-items-table').innerHTML = kitchenItemsHtml;
    document.getElementById('kot-kitchen-total-qty').textContent = totQty;
    document.getElementById('kot-kitchen-notes-line').textContent = notesStr;

    // If KOT: show only Kitchen Copy. If Bill (after settlement): show only Guest Copy
    const printBtn = document.getElementById('btn-kot-modal-print');
    const tabGuest = document.getElementById('tab-kot-guest');
    const tabKitchen = document.getElementById('tab-kot-kitchen');
    if (isKot) {
      if (tabGuest) tabGuest.style.display = 'none';
      if (tabKitchen) tabKitchen.style.display = 'inline-block';
      if (printBtn) {
        printBtn.innerHTML = '<i class="fa-solid fa-kitchen-set"></i> Kitchen Copy';
        printBtn.setAttribute('onclick', "printThermalTicket('kitchen')");
      }
      switchKotPreview('kitchen');
    } else {
      if (tabGuest) tabGuest.style.display = 'inline-block';
      if (tabKitchen) tabKitchen.style.display = 'none';
      if (printBtn) {
        printBtn.innerHTML = '<i class="fa-solid fa-receipt"></i> Guest Copy';
        printBtn.setAttribute('onclick', "printThermalTicket('guest')");
      }
      switchKotPreview('guest');
    }
    document.getElementById('kot-modal').style.display = 'flex';
  }

  function switchKotPreview(mode) {
    const tGuest = document.getElementById('kot-ticket-guest');
    const tKitchen = document.getElementById('kot-ticket-kitchen');
    const strip = document.getElementById('kot-tear-strip');
    const bBoth = document.getElementById('tab-kot-both');
    const bGuest = document.getElementById('tab-kot-guest');
    const bKitchen = document.getElementById('tab-kot-kitchen');

    [bBoth, bGuest, bKitchen].forEach(b => {
      if (b) b.className = 'px-2.5 py-1 rounded-md text-[11px] font-bold text-slate-600 hover:text-slate-900 cursor-pointer transition-all';
    });

    if (mode === 'guest') {
      if (tGuest) tGuest.style.display = 'block';
      if (tKitchen) tKitchen.style.display = 'none';
      if (strip) strip.style.display = 'none';
      if (bGuest) bGuest.className = 'px-2.5 py-1 rounded-md text-[11px] font-bold bg-indigo-600 text-white shadow-xs cursor-pointer transition-all';
    } else if (mode === 'kitchen') {
      if (tGuest) tGuest.style.display = 'none';
      if (tKitchen) tKitchen.style.display = 'block';
      if (strip) strip.style.display = 'none';
      if (bKitchen) bKitchen.className = 'px-2.5 py-1 rounded-md text-[11px] font-bold bg-indigo-600 text-white shadow-xs cursor-pointer transition-all';
    } else {
      if (tGuest) tGuest.style.display = 'block';
      if (tKitchen) tKitchen.style.display = 'block';
      if (strip) strip.style.display = 'block';
      if (bBoth) bBoth.className = 'px-2.5 py-1 rounded-md text-[11px] font-bold bg-indigo-600 text-white shadow-xs cursor-pointer transition-all';
    }
  }

  function closeKotModal() {
    document.getElementById('kot-modal').style.display = 'none';
  }

  function printThermalTicket(mode = 'both') {
    const tGuest = document.getElementById('kot-ticket-guest');
    const tKitchen = document.getElementById('kot-ticket-kitchen');
    if (!tGuest || !tKitchen) return;

    const isKotOrder = activeKotOrder && (activeKotOrder.is_kot === true || activeKotOrder.is_kot === 1);
    const pageBreak = '<div class="page-break"></div>';

    let printHtml = '';
    if (mode === 'guest') {
      printHtml = `${tGuest.outerHTML}${pageBreak}${tGuest.outerHTML}`;
    } else if (mode === 'kitchen') {
      printHtml = `${tKitchen.outerHTML}${pageBreak}${tKitchen.outerHTML}`;
    } else {
      // 'both' -> 2 copies (2 pages) of KOT when KOT, or 2 copies (2 pages) of Thermal Bill when settled
      if (isKotOrder) {
        printHtml = `${tKitchen.outerHTML}${pageBreak}${tKitchen.outerHTML}`;
      } else {
        printHtml = `${tGuest.outerHTML}${pageBreak}${tGuest.outerHTML}`;
      }
    }

    let iframe = document.getElementById('kot-print-frame');
    if (!iframe) {
      iframe = document.createElement('iframe');
      iframe.id = 'kot-print-frame';
      iframe.style.position = 'fixed';
      iframe.style.right = '0';
      iframe.style.bottom = '0';
      iframe.style.width = '0';
      iframe.style.height = '0';
      iframe.style.border = '0';
      document.body.appendChild(iframe);
    }
    const doc = iframe.contentWindow.document;
    doc.open();
    doc.write('<!DOCTYPE html><html><' + 'head><' + 'title>Thermal Ticket</' + 'title><' + 'style>');
    doc.write(`
      @page { size: 80mm auto; margin: 2mm; }
      body { font-family: Arial, Helvetica, sans-serif; padding: 2mm; font-size: 11px; color: #000; margin: 0; background: #fff; }
      * { color: #000 !important; background: transparent !important; border-color: #000 !important; box-sizing: border-box; }
      .kot-ticket-slip { width: 100%; max-width: 310px; margin: 0 auto; border: none !important; padding: 0 !important; }
      h3 { text-align: center; margin: 0 0 2px; font-size: 13.5px; font-weight: 700; text-transform: uppercase; }
      .text-center { text-align: center; }
      .text-right { text-align: right; }
      .font-bold, .font-black { font-weight: 700; }
      .font-mono { font-family: monospace; }
      .flex { display: flex; }
      .justify-between { justify-content: space-between; }
      .hidden { display: none !important; }
      .leading-tight { line-height: 1.3; }
      .divider-line { border-bottom: 1px dashed #000; margin: 5px 0; }
      table { width: 100%; border-collapse: collapse; margin: 4px 0; font-size: 11px; }
      th, td { padding: 2.5px 0; vertical-align: top; }
      th { border-bottom: 1px dashed #000; font-weight: 700; }
      .print-cut-line { text-align: center; font-family: monospace; font-size: 10px; margin: 12px 0; }
      .page-break { display: block; page-break-after: always !important; break-after: page !important; height: 0; margin: 0; padding: 0; border: none; }
    `);
    doc.write('</' + 'style></' + 'head><' + 'body>');
    doc.write(printHtml);
    doc.write('</' + 'body></' + 'html>');
    doc.close();

    setTimeout(() => {
      iframe.contentWindow.focus();
      iframe.contentWindow.print();
    }, 350);
  }

  // 10. Table Manage Modal functions
  function openTableManageModal() {
    document.getElementById('table-manage-modal').style.display = 'flex';
  }

  function closeTableManageModal() {
    document.getElementById('table-manage-modal').style.display = 'none';
  }

  async function updateLiveTableStatus(tableId, status) {
    try {
      const res = await fetch(`{{ url('pos/tables') }}/${tableId}/status`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": "{{ csrf_token() }}",
          "Accept": "application/json"
        },
        body: JSON.stringify({ status })
      });
      const data = await res.json();
      if (data.success) {
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(data.message, 'success');
        } else {
          alert(data.message);
        }
        allTablesData = data.tables;
        updateTablePillsDom();
        if (status === 'available') {
          delete tableSessions[tableId];
          renderActiveTableSessionBox();
        }
      }
    } catch(e) {
      alert('Failed to update table status.');
    }
  }

  function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, function(m) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
    });
  }

  async function reprintOrderKot(orderId) {
    try {
      const url = "{{ url('pos/orders') }}/" + orderId;
      const res = await fetch(url, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      if (data.success && data.order) {
        showKotModal(data.order);
      } else {
        alert(data.message || 'Unable to retrieve KOT.');
      }
    } catch(e) {
      alert('Unable to retrieve KOT.');
    }
  }

  document.addEventListener('DOMContentLoaded', function() {
    const chk = document.getElementById('pos-has-privilege');
    const box = document.getElementById('pos-privilege-box');
    if (chk && box) {
      box.style.display = chk.checked ? 'block' : 'none';
    }
    const roomSel = document.getElementById('cart-room-folio-select');
    if (roomSel && roomSel.value) {
      updateRoomPickerNote();
    }
    renderCart();
  });
</script>
@endpush
