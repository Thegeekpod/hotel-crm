@extends('frontoffice.layouts.app')

@section('title', 'POS Sales - Dining & In-Room Dining - Hotel Sagar Sonnet')

@section('content')
<style>
  /* POS Terminal UX: Classic High-Speed 2-Pane Desktop Layout + Keyboard First */
  .pos-dish-card, .pos-table-grid-card, .pos-cat-pill, .billing-pill, .pos-order-type-btn, .table-filter-btn, .pos-fn-btn {
    -webkit-user-select: none;
    -moz-user-select: none;
    -ms-user-select: none;
    user-select: none;
    -webkit-user-drag: none;
  }
  .pos-desktop-split {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    min-height: calc(100vh - 150px);
  }
  .pos-col-billing {
    min-width: 0;
    background: #f8fafc;
    border-bottom: 1px solid #cbd5e1;
  }
  .pos-col-middle {
    min-width: 0;
    background: #f4ead9;
  }
  @media (min-width: 1024px) {
    .pos-desktop-split {
      grid-template-columns: minmax(430px, 45%) minmax(0, 1fr);
      align-items: stretch;
    }
    .pos-col-billing {
      border-bottom: none;
      border-right: 2px solid #cbd5e1;
    }
  }
  .pos-entry-grid {
    display: grid;
    grid-template-columns: 76px minmax(0, 1fr) 58px 66px 72px 58px;
    gap: 5px;
    align-items: end;
  }
  @media (max-width: 640px) {
    .pos-entry-grid {
      grid-template-columns: 72px minmax(0, 1fr) 56px;
    }
  }
  .pos-floor-tile {
    transition: transform 0.12s ease, box-shadow 0.12s ease, border-color 0.12s ease;
  }
  .pos-floor-tile:focus {
    outline: 3px solid #f59e0b;
    outline-offset: 2px;
  }
  .pos-floor-tile:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(15, 23, 42, 0.18);
  }
  .pos-kb-dropdown-row.active {
    background: #dbeafe !important;
    color: #1e3a8a !important;
  }
  .pos-spreadsheet-table th {
    background: #1e293b;
    color: #f8fafc;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 5px 6px;
    border-right: 1px solid #334155;
  }
  .pos-spreadsheet-table td {
    padding: 4px 6px;
    border-bottom: 1px solid #cbd5e1;
    border-right: 1px solid #e2e8f0;
    font-size: 11.5px;
    vertical-align: middle;
  }
  .pos-spreadsheet-table tbody tr:nth-child(even) {
    background: #f1f5f9;
  }
  .pos-spreadsheet-table tbody tr:nth-child(odd) {
    background: #ffffff;
  }
  .pos-spreadsheet-table tbody tr:hover {
    background: #eff6ff;
  }
</style>

<main class="pms-flex-1 w-100 p-2 pms-sm-p-3 d-flex flex-column pms-gap-2-5 pms-main-viewport">
  <div class="w-100 d-flex flex-column pms-gap-2-5 pms-page-container">

  <!-- Main POS Terminal Frame -->
  <div class="bg-white rounded-3 border border-2 pms-border-slate-300 shadow-sm overflow-hidden d-flex flex-column">

    <!-- Compact Top Terminal Title + Live KPI Strip + Shortcut Hints -->
    <div class="pms-bg-slate-900 text-white pms-px-3 py-2 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom pms-border-slate-700">
      <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
        <div class="pms-w-7 pms-h-7 rounded-2 pms-bg-emerald-600 text-white d-flex align-items-center justify-content-center pms-text-xs flex-shrink-0 shadow-sm">
          <i class="fa-solid fa-utensils"></i>
        </div>
        <div class="pms-min-w-0">
          <div class="d-flex align-items-center gap-2">
            <h2 class="pms-text-xs pms-sm-text-sm fw-bolder pms-tracking-wider text-uppercase m-0 text-truncate">RESTAURANT &amp; IN-ROOM POS</h2>
            <span class="d-none d-sm-inline-block pms-text-10px font-monospace pms-bg-emerald-500-20 pms-text-emerald-300 border pms-border-emerald-500-40 pms-px-1-5 pms-py-0-2 rounded-1">KEYBOARD MODE</span>
          </div>
        </div>
      </div>

      <!-- Compact Inline KPI Badges -->
      <div class="d-flex align-items-center pms-gap-1-5 pms-sm-gap-2 flex-wrap pms-text-10-5px font-monospace">
        <span class="pms-bg-slate-800 border pms-border-slate-700 px-2 py-1 rounded-1 pms-text-slate-200">
          Orders: <strong class="pms-text-emerald-400" id="metric-today-orders">{{ $todayOrdersCount }}</strong>
        </span>
        <span class="pms-bg-slate-800 border pms-border-slate-700 px-2 py-1 rounded-1 pms-text-slate-200">
          Sales: <strong class="pms-text-cyan-400" id="metric-today-sales">₹{{ number_format($todaySalesTotal, 0) }}</strong>
        </span>
        <span class="pms-bg-slate-800 border pms-border-slate-700 px-2 py-1 rounded-1 pms-text-slate-200">
          Live KOTs: <strong class="pms-text-amber-400" id="metric-active-kots">{{ $activeKotCount }}</strong>
        </span>
        <span class="pms-bg-slate-800 border pms-border-slate-700 px-2 py-1 rounded-1 pms-text-slate-200">
          Room Bills: <strong class="pms-text-indigo-300" id="metric-room-bills">{{ $chargedToRoomCount }}</strong>
        </span>
        <a href="{{ route('pos.orders.index') }}" class="pms-bg-indigo-600 pms-hover-bg-indigo-500 text-white pms-font-sans fw-bold pms-px-2-5 py-1 rounded-1 pms-text-10-5px d-inline-flex align-items-center gap-1 pms-transition-colors text-decoration-none">
          <i class="fa-solid fa-clock-rotate-left pms-text-10px"></i> Bills / KOTs
        </a>
      </div>
    </div>

    <!-- Hidden Internal Selectors preserved for full JS compatibility -->
    <div id="room-select-group" class="d-none" style="display: none !important;">
      <select id="pos-room-select">
        <option value="">-- Choose Room / Deselect --</option>
        @forelse($selectableRooms as $rm)
          <option value="{{ $rm->id }}" data-room="{{ $rm->room_number }}" data-guest="{{ $rm->guest_name }}" data-has-food-adv="{{ $rm->has_food_advance ? 1 : 0 }}" data-food-adv="{{ $rm->food_advance_amount ?? 0 }}" data-rem-adv="{{ $rm->remaining_advance ?? 0 }}" data-used-adv="{{ $rm->used_food_advance ?? 0 }}" data-has-food-discount="{{ $rm->has_food_discount ? 1 : 0 }}" data-food-discount="{{ $rm->food_discount }}" data-food-value="{{ $rm->food_value }}" data-company-id="{{ $rm->company_id ?? '' }}" data-company-name="{{ $rm->company_name ?? '' }}">
            Room {{ $rm->room_number }} - {{ $rm->guest_name }}
          </option>
        @empty
          <option value="">No Checked In Guests</option>
        @endforelse
      </select>
    </div>
    <div id="table-select-group" class="d-none" style="display: none !important;">
      <select id="pos-table-select" onchange="onTableSelectDropdownChange(this.value)">
        <option value="">-- Select Dining Table --</option>
        @foreach($allTables as $tbl)
          @php
            $sess = $tableSessions[$tbl->id] ?? null;
            $isBooked = ($tbl->status === 'booked' || $sess !== null);
          @endphp
          <option value="{{ $tbl->id }}" data-table-id="{{ $tbl->id }}" data-table-num="{{ $tbl->table_number }}" data-table-name="{{ $tbl->table_name }}" data-status="{{ $tbl->status }}" data-is-booked="{{ $isBooked ? '1' : '0' }}">
            {{ $tbl->table_number }} ({{ $tbl->table_name }})
          </option>
        @endforeach
      </select>
    </div>
    <div id="takeaway-name-group" class="d-none"><input type="text" id="pos-takeaway-name"></div>

    <!-- 2-PANE CLASSIC DESKTOP POS WORKSPACE -->
    <div class="pos-desktop-split">

      <!-- ========================================================= -->
      <!-- LEFT PANE: Keyboard Billing Terminal + Ticket + Totals     -->
      <!-- ========================================================= -->
      <div class="pos-col-billing pms-p-2-5 pms-sm-p-3 d-flex flex-column justify-content-between pms-gap-2-5">
        <div class="pms-space-y-2">

          <!-- A. Compact Header Meta Bar (Order / Table / Date / Room / Privilege) -->
          <div class="bg-white rounded-2 border pms-border-slate-300 pms-p-2-5 pms-space-y-2 shadow-sm">
            <!-- Row 1: Table | Bill Date & Time -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 8px; align-items: end;">
              <div style="min-width: 0;">
                <label for="pos-kb-table-select" class="d-block pms-text-9-5px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-500 pms-mb-0-5">Table / Counter</label>
                <select id="pos-kb-table-select" tabindex="1" onchange="onKbTableSelectChange(this.value)"
                        style="width: 100%; box-sizing: border-box;"
                        class="w-100 pms-h-8 px-2 pms-text-xs fw-bold rounded-1 border pms-border-slate-300 bg-white pms-text-slate-900 pms-focus-border-indigo-600 pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-outline-none">
                  <option value="">Takeaway / Walk-in</option>
                  @foreach($allTables as $tbl)
                    @php
                      $sess = $tableSessions[$tbl->id] ?? null;
                      $isBooked = ($tbl->status === 'booked' || $sess !== null);
                    @endphp
                    <option value="{{ $tbl->id }}">{{ $tbl->table_number }}{{ $isBooked ? ' [OCC]' : '' }}</option>
                  @endforeach
                </select>
              </div>
              <div style="min-width: 0;">
                <label class="d-block pms-text-9-5px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-500 pms-mb-0-5">Bill Date &amp; Time</label>
                <div id="pos-live-clock" class="w-100 pms-h-8 px-2 rounded-1 border pms-border-slate-200 pms-bg-slate-100 pms-text-slate-800 pms-text-11px font-monospace fw-bold d-flex align-items-center justify-content-between gap-1">
                  <span class="text-truncate">{{ now()->format('d-m-Y H:i:s') }}</span>
                  <span class="pms-text-9px pms-text-emerald-700 pms-font-sans fw-bold flex-shrink-0">POS-01</span>
                </div>
              </div>
            </div>

            <!-- Row 1B: Takeaway / Walk-in Note (Optional - shown only when Takeaway / Walk-in is selected) -->
            <div id="pos-takeaway-note-box" class="pms-pt-1-5 border-top pms-border-slate-100">
              <label for="pos-takeaway-note" class="d-flex align-items-center justify-content-between gap-2 pms-text-9-5px fw-bolder text-uppercase pms-tracking-wider pms-text-amber-800 pms-mb-0-5">
                <span class="text-truncate"><i class="fa-solid fa-note-sticky pms-text-amber-600 me-1"></i> Takeaway / Walk-in Note (Optional)</span>
                <button type="button" id="btn-new-takeaway-session" onclick="startNewTakeawayOrder()" class="d-none pms-text-9-5px fw-bold pms-text-indigo-700 pms-bg-indigo-50 pms-hover-bg-indigo-100 border pms-border-indigo-200 pms-px-1-5 pms-py-0-5 rounded-1 pms-cursor-pointer flex-shrink-0">
                  + New Takeaway
                </button>
              </label>
              <input type="text" id="pos-takeaway-note" tabindex="2" maxlength="255"
                     placeholder="Customer name, token or pickup note (optional)..."
                     oninput="onTakeawayNoteInput(this.value)"
                     style="box-sizing: border-box;"
                     class="w-100 pms-h-8 px-2 pms-text-xs fw-semibold rounded-1 border pms-border-amber-300 pms-bg-amber-50-40 pms-focus-bg-white pms-text-slate-900 pms-focus-border-amber-500 pms-outline-none">
            </div>

            <!-- Row 2: Residing Guest Room (Full Width Clean Bar) -->
            <div class="pms-pt-1-5 border-top pms-border-slate-100" id="room-folio-picker-box">
              <label for="cart-room-folio-select" id="room-picker-label" class="d-flex align-items-center justify-content-between gap-2 pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-500 mb-1">
                <span id="room-picker-title" class="text-truncate"><i class="fa-solid fa-bed pms-text-indigo-600 me-1"></i> Guest Room (RMF)</span>
                <span id="room-picker-badge" class="pms-text-9px pms-text-emerald-700 fw-bold flex-shrink-0">Optional</span>
              </label>
              <select id="cart-room-folio-select" tabindex="2" onchange="onCartRoomChange(this.value)"
                      style="width: 100%; box-sizing: border-box;"
                      class="w-100 pms-h-8 px-2 pms-text-xs fw-semibold rounded-1 border pms-border-slate-300 bg-white pms-text-slate-900 pms-focus-border-indigo-600 pms-outline-none">
                <option value="">-- Choose Room (Optional) --</option>
                @forelse($selectableRooms as $rm)
                  <option value="{{ $rm->id }}" data-room="{{ $rm->room_number }}" data-guest="{{ $rm->guest_name }}" data-has-food-adv="{{ $rm->has_food_advance ? 1 : 0 }}" data-food-adv="{{ $rm->food_advance_amount ?? 0 }}" data-rem-adv="{{ $rm->remaining_advance ?? 0 }}" data-used-adv="{{ $rm->used_food_advance ?? 0 }}" data-has-food-discount="{{ $rm->has_food_discount ? 1 : 0 }}" data-food-discount="{{ $rm->food_discount }}" data-food-value="{{ $rm->food_value }}" data-has-privilege="{{ $rm->has_privilege_card ? 1 : 0 }}" data-priv-no="{{ $rm->privilege_card_no ?? '' }}" data-priv-food-type="{{ $rm->privilege_food_discount_type ?? 'percentage' }}" data-priv-food-val="{{ $rm->privilege_food_discount_value ?? 0 }}" data-company-id="{{ $rm->company_id ?? '' }}" data-company-name="{{ $rm->company_name ?? '' }}">
                    Rm {{ $rm->room_number }} - {{ $rm->guest_name }}
                  </option>
                @empty
                  <option value="">No Checked In Rooms</option>
                @endforelse
              </select>
              <div id="room-picker-info-note" class="pms-text-10-5px pms-text-slate-500 mt-1 pms-empty-hidden"></div>
            </div>

            <!-- Row 3: Privilege Card ID & Company (Clean 2-Col Responsive Row) -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 8px; align-items: end;" class="pms-pt-1-5 border-top pms-border-slate-100">
              <div style="min-width: 0;">
                <label for="pos-priv-no" class="d-block pms-text-9-5px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-500 pms-mb-0-5">Privilege Card ID</label>
                <input type="checkbox" id="pos-has-privilege" class="d-none" onchange="togglePosPrivilegeBox()">
                <div class="d-flex align-items-center gap-1" id="pos-privilege-wrapper">
                  <input type="text" id="pos-priv-no" tabindex="3" placeholder="Card # / Phone (Enter)"
                         oninput="const chk=document.getElementById('pos-has-privilege'); if(chk){chk.checked=this.value.trim().length>0;}"
                         onkeydown="if(event.key==='Enter'){event.preventDefault(); document.getElementById('pos-has-privilege').checked=true; togglePosPrivilegeBox(); lookupPosPrivilege();}"
                         style="box-sizing: border-box;"
                         class="w-100 pms-h-8 px-2 pms-text-xs font-monospace fw-bold rounded-1 border pms-border-slate-300 bg-white pms-focus-border-amber-500 pms-outline-none">
                  <button type="button" onclick="document.getElementById('pos-has-privilege').checked=true; togglePosPrivilegeBox(); lookupPosPrivilege();" tabindex="-1"
                          class="pms-h-8 pms-px-2-5 rounded-1 pms-bg-amber-500 pms-hover-bg-amber-600 text-white pms-text-10px fw-bold pms-cursor-pointer flex-shrink-0" title="Lookup Privilege">
                    <i class="fa-solid fa-magnifying-glass"></i>
                  </button>
                </div>
                <div id="pos-privilege-box" style="display:none;"></div>
              </div>

              <div style="min-width: 0;">
                <label for="pos-company-select" class="d-block pms-text-9-5px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-500 pms-mb-0-5">Company / Corporate</label>
                <select id="pos-company-select" tabindex="4" onchange="onPosCompanyChange()"
                        style="width: 100%; box-sizing: border-box;"
                        class="w-100 pms-h-8 px-2 pms-text-xs fw-semibold rounded-1 border pms-border-slate-300 bg-white pms-text-slate-900 pms-focus-border-indigo-500 pms-outline-none">
                  <option value="">-- Walk-in --</option>
                  @foreach($companies ?? [] as $comp)
                    @php
                      $cFoodType = $comp->food_discount ?? 'percentage';
                      $cFoodVal = (float)($comp->food_value ?? 0);
                      $cFoodLabel = $cFoodVal > 0 ? ($cFoodType === 'amount' ? '₹' . round($cFoodVal) : $cFoodVal . '%') : '0%';
                    @endphp
                    <option value="{{ $comp->id }}" data-food-discount="{{ $cFoodType }}" data-food-value="{{ $cFoodVal }}">
                      {{ $comp->name }} ({{ $cFoodLabel }})
                    </option>
                  @endforeach
                </select>
              </div>
            </div>

            <!-- Active Destination Indicator -->
            <div id="active-table-left-indicator"></div>
          </div>

          <!-- B. FAST KEYBOARD ITEM ENTRY BAR (Code | Item | Qty | Rate | Amount | [Add]) -->
          <div class="pms-bg-amber-50-90 border border-2 pms-border-amber-300-90 rounded-2 p-2 position-relative shadow-sm" id="pos-quick-food-search-box">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
              <span class="pms-text-9-5px fw-bolder text-uppercase pms-tracking-wider pms-text-amber-950 d-flex align-items-center gap-1">
                <i class="fa-solid fa-keyboard pms-text-amber-700"></i> Fast Item Entry
              </span>
              <span class="pms-text-9-5px font-monospace pms-text-amber-800 fw-bold">
                Code/Item &rarr; Enter &rarr; Qty &rarr; Enter
              </span>
            </div>

            <div class="pos-entry-grid">
              <div>
                <label for="pos-kb-code" class="d-block pms-text-9px fw-bolder pms-text-slate-600 text-uppercase pms-mb-0-5">Code</label>
                <input type="text" id="pos-kb-code" tabindex="5" autocomplete="off" placeholder="MC-01"
                       onkeydown="handleKbCodeKeydown(event)"
                       oninput="handleKbCodeInput(this.value)"
                       class="w-100 pms-h-8 px-2 pms-text-xs font-monospace fw-bolder text-uppercase rounded-1 border pms-border-slate-400 bg-white pms-text-slate-900 pms-focus-border-indigo-600 pms-focus-ring-2 pms-focus-ring-indigo-500-25 pms-outline-none">
              </div>

              <div class="position-relative">
                <label for="pos-quick-food-search" class="d-block pms-text-9px fw-bolder pms-text-slate-600 text-uppercase pms-mb-0-5">Item Name</label>
                <input type="text" id="pos-quick-food-search" tabindex="6" autocomplete="off" placeholder="Type dish name or code..."
                       oninput="handleQuickFoodSearch(this.value)"
                       onkeydown="handleKbItemKeydown(event)"
                       class="w-100 pms-h-8 px-2 pms-text-xs fw-bold rounded-1 border pms-border-slate-400 bg-white pms-text-slate-900 pms-focus-border-indigo-600 pms-focus-ring-2 pms-focus-ring-indigo-500-25 pms-outline-none">
                <button type="button" id="pos-quick-food-clear" onclick="clearQuickFoodEntry()" tabindex="-1"
                        class="d-none position-absolute pms-right-1-5 pms-bottom-1-5 pms-text-slate-400 pms-hover-text-slate-700 pms-text-xs pms-cursor-pointer">
                  <i class="fa-solid fa-xmark"></i>
                </button>
                <div id="pos-quick-food-results" class="d-none position-absolute start-0 end-0 pms-top-full mt-1 pms-z-50 bg-white border border-2 pms-border-indigo-400 rounded-2 shadow-lg pms-max-h-60 overflow-y-auto pms-divide-y pms-divide-slate-100"></div>
              </div>

              <div>
                <label for="pos-kb-qty" class="d-block pms-text-9px fw-bolder pms-text-slate-600 text-uppercase pms-mb-0-5 text-center">Qty</label>
                <input type="number" id="pos-kb-qty" tabindex="7" min="1" value="1"
                       onfocus="this.select()"
                       oninput="recalcKbEntryAmount()"
                       onkeydown="handleKbQtyKeydown(event)"
                       class="w-100 pms-h-8 pms-px-1-5 pms-text-xs font-monospace fw-bolder text-center rounded-1 border pms-border-slate-400 bg-white pms-text-slate-900 pms-focus-border-emerald-600 pms-focus-ring-2 pms-focus-ring-emerald-500-25 pms-outline-none">
              </div>

              <div>
                <label for="pos-kb-rate" class="d-block pms-text-9px fw-bolder pms-text-slate-600 text-uppercase pms-mb-0-5 text-end">Rate</label>
                <input type="text" id="pos-kb-rate" tabindex="-1" readonly value="" placeholder="0"
                       class="w-100 pms-h-8 pms-px-1-5 pms-text-xs font-monospace fw-bold text-end rounded-1 border pms-border-slate-300 pms-bg-slate-100 pms-text-slate-700 pms-outline-none">
              </div>

              <div>
                <label for="pos-kb-amount" class="d-block pms-text-9px fw-bolder pms-text-slate-600 text-uppercase pms-mb-0-5 text-end">Amount</label>
                <input type="text" id="pos-kb-amount" tabindex="-1" readonly value="" placeholder="0"
                       class="w-100 pms-h-8 pms-px-1-5 pms-text-xs font-monospace fw-bolder text-end rounded-1 border pms-border-slate-300 pms-bg-slate-100 pms-text-emerald-800 pms-outline-none">
              </div>

              <div>
                <button type="button" id="pos-kb-add-btn" tabindex="8" onclick="commitKbEntryToCart()"
                        class="w-100 pms-h-8 px-2 rounded-1 pms-bg-indigo-700 pms-hover-bg-indigo-800 text-white pms-text-xs fw-bolder pms-cursor-pointer shadow-sm d-flex align-items-center justify-content-center gap-1 pms-transition-colors">
                  Add
                </button>
              </div>
            </div>
          </div>

          <!-- C. Active Table Session Summary Box (Visible when occupied table/room selected) -->
          <div id="active-table-session-box" class="pms-bg-linear-to-r pms-from-amber-50 pms-to-orange-50 border pms-border-amber-300 rounded-2 pms-p-2-5 pms-space-y-2 d-none shadow-sm">
            <div class="d-flex align-items-center justify-content-between gap-2">
              <div class="d-flex align-items-center pms-gap-1-5 pms-min-w-0">
                <span class="pms-w-2 pms-h-2 rounded-pill pms-bg-amber-500 pms-animate-pulse flex-shrink-0"></span>
                <span class="fw-bold pms-text-xs pms-text-amber-950 text-truncate" id="sess-table-title">Table Active Dining Session</span>
                <span class="pms-bg-amber-200 pms-text-amber-900 pms-text-9-5px fw-bolder pms-px-1-5 pms-py-0-5 rounded-1 border pms-border-amber-300 flex-shrink-0" id="sess-kot-count-badge">0 KOTs</span>
              </div>
              <div class="text-end flex-shrink-0">
                <span class="pms-text-9px fw-bold text-uppercase pms-text-amber-700">Running: </span>
                <span class="pms-text-xs font-monospace fw-bolder pms-text-amber-900" id="sess-running-subtotal">₹ 0</span>
              </div>
            </div>

            <div class="pms-text-10-5px pms-text-amber-900 d-flex align-items-center justify-content-between flex-wrap gap-1 pms-bg-white-80 px-2 py-1 rounded-1 border pms-border-amber-200">
              <span id="sess-guest-line"><i class="fa-solid fa-user pms-text-amber-600 me-1"></i> Guest: Walk-in</span>
              <span id="sess-room-line" class="fw-bold pms-text-indigo-700 pms-bg-indigo-50 pms-px-1-5 pms-py-0-5 rounded-1 border pms-border-indigo-200">Room --</span>
            </div>

            <div id="sess-actions-grid" class="bs-grid pms-grid-cols-2 pms-gap-1-5">
              <button type="button" onclick="openRunningKotsModal()" class="pms-h-7-5 pms-text-10-5px fw-bold pms-text-amber-900 bg-white pms-hover-bg-amber-100 border pms-border-amber-300 rounded-1 d-flex align-items-center justify-content-center gap-1 pms-cursor-pointer">
                <i class="fa-solid fa-list-check pms-text-amber-600"></i> KOTs
              </button>
              <button type="button" id="btn-sess-shift" onclick="openShiftTableModal()" class="pms-h-7-5 pms-text-10-5px fw-bold pms-text-blue-900 pms-bg-blue-50 pms-hover-bg-blue-100 border pms-border-blue-300 rounded-1 d-flex align-items-center justify-content-center gap-1 pms-cursor-pointer">
                <i class="fa-solid fa-arrows-split-up-and-left pms-text-blue-600"></i> Shift
              </button>
            </div>

            <div id="inline-running-kots-section" style="display:none;" class="pms-mt-1-5 pt-2 border-top pms-border-amber-200 pms-space-y-1-5">
              <div class="d-flex align-items-center justify-content-between">
                <span class="pms-text-10-5px fw-bold pms-text-amber-900" id="inline-kots-subtitle">Active KOTs</span>
                <button type="button" onclick="toggleInlineKotsSection(false)" class="pms-w-5 pms-h-5 rounded-1 bg-white pms-text-amber-800 border pms-border-amber-200 pms-text-xs pms-cursor-pointer">&times;</button>
              </div>
              <div id="inline-running-kots-content" class="pms-space-y-1-5 pms-max-h-240px overflow-y-auto"></div>
            </div>
          </div>

          <!-- D. Spreadsheet Order Items Grid (Code | Item Name | Qty | Rate | Amount | Del) -->
          <div class="bg-white rounded-2 border border-2 pms-border-slate-300 overflow-hidden shadow-sm">
            <div class="d-flex align-items-center justify-content-between pms-px-2-5 pms-py-1-5 pms-bg-slate-100 border-bottom pms-border-slate-300">
              <div class="d-flex align-items-center pms-gap-1-5">
                <i class="fa-solid fa-list-ul pms-text-indigo-700 pms-text-xs"></i>
                <span class="fw-bold pms-text-11px text-uppercase pms-tracking-wider pms-text-slate-800" id="cart-header-title">Order Line Items</span>
                <span id="cart-count-badge" class="pms-bg-indigo-700 text-white pms-text-10px fw-bolder pms-px-1-5 pms-py-0-2 rounded-1">0</span>
              </div>
              <button type="button" onclick="clearWholePosPage()" tabindex="-1"
                      class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 pms-text-10px fw-bold pms-text-rose-700 pms-bg-rose-50 pms-hover-bg-rose-100 border pms-border-rose-200 rounded-1 pms-cursor-pointer">
                <i class="fa-solid fa-trash-can pms-text-9px"></i> Reset [Esc]
              </button>
            </div>

            <div class="pms-max-h-235px pms-min-h-155px overflow-y-auto bg-white">
              <table class="w-100 pms-border-collapse pos-spreadsheet-table">
                <thead class="position-sticky top-0 pms-z-10">
                  <tr>
                    <th class="text-start pms-w-16">Code</th>
                    <th class="text-start">Item Name</th>
                    <th class="text-center pms-w-20">Qty</th>
                    <th class="text-end pms-w-16">Rate</th>
                    <th class="text-end pms-w-20">Amount</th>
                    <th class="text-center pms-w-8">Del</th>
                  </tr>
                </thead>
                <tbody id="cart-items">
                  <tr>
                    <td colspan="6" class="text-center pms-text-slate-400 pms-py-10 pms-text-xs">
                      Cart is empty. Enter Code / Item above or select from Menu [F3].
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

        </div>

        <!-- E. Bottom Summary Area (Matching Reference Photo: Left Total Qty + Discount/Notes | Right Ledger Box + Dark Total) -->
        <div class="pms-space-y-2 pt-1">
          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-12 gap-2 align-items-stretch">

            <!-- Left Column inside Totals: Total Qty + Notes + Discounts + Room Billing Mode -->
            <div class="pms-sm-col-span-6 d-flex flex-column justify-content-between pms-gap-1-5 bg-white rounded-2 border pms-border-slate-300 p-2">
              <div class="d-flex align-items-center justify-content-between gap-2 pms-pb-1-5 border-bottom pms-border-slate-100">
                <span class="pms-text-10-5px fw-bolder text-uppercase pms-text-slate-600">Total Qty</span>
                <span id="pos-total-qty-box" class="font-monospace fw-bolder pms-text-sm pms-text-slate-900 pms-bg-slate-100 border pms-border-slate-300 pms-px-3 pms-py-0-5 rounded-1">0</span>
              </div>

              <!-- Food Discount + Extra Discount inline -->
              <div class="bs-grid pms-grid-cols-2 pms-gap-1-5">
                <div>
                  <label class="d-block pms-text-9px fw-bolder pms-text-slate-500 text-uppercase pms-mb-0-5">Food Disc</label>
                  <div class="d-flex align-items-center gap-1">
                    <select id="pos-priv-food-type" onchange="onPosPrivilegeDiscountChange()" class="pms-h-7 px-1 pms-text-10-5px fw-bold rounded-1 border pms-border-slate-300 bg-white">
                      <option value="percentage">%</option>
                      <option value="amount">₹</option>
                    </select>
                    <input type="number" id="pos-priv-food-val" min="0" step="any" value="0" oninput="onPosPrivilegeDiscountChange()" class="w-100 pms-h-7 pms-px-1-5 pms-text-xs font-monospace fw-bold rounded-1 border pms-border-slate-300 bg-white">
                  </div>
                </div>
                <div id="pos-universal-discount-box">
                  <label class="d-block pms-text-9px fw-bolder pms-text-slate-500 text-uppercase pms-mb-0-5">Extra Disc</label>
                  <div class="d-flex align-items-center gap-1">
                    <select id="pos-univ-disc-type" onchange="onUniversalDiscountChange()" class="pms-h-7 px-1 pms-text-10-5px fw-bold rounded-1 border pms-border-slate-300 bg-white">
                      <option value="percentage">%</option>
                      <option value="amount">₹</option>
                    </select>
                    <input type="number" id="pos-univ-disc-val" min="0" step="any" value="0" oninput="onUniversalDiscountChange()" class="w-100 pms-h-7 pms-px-1-5 pms-text-xs font-monospace fw-bold rounded-1 border pms-border-slate-300 bg-white">
                  </div>
                </div>
              </div>

              <!-- Kitchen Instructions -->
              <div>
                <input type="text" id="order-instructions" tabindex="9"
                       class="pms-h-7-5 px-2 pms-text-xs fw-medium rounded-1 border pms-border-slate-300 pms-bg-slate-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-outline-none w-100"
                       placeholder="Kitchen notes / remarks (optional)...">
              </div>
            </div>

            <!-- Right Column inside Totals: Classic Bordered Ledger Box -->
            <div class="pms-sm-col-span-6 bg-white rounded-2 border border-2 pms-border-slate-300 overflow-hidden d-flex flex-column justify-content-between pms-text-xs">
              <div class="p-2 pms-space-y-1">
                <div class="d-flex align-items-center justify-content-between pms-text-slate-700">
                  <span class="fw-bold pms-text-11px">Net Amount</span>
                  <span id="sub-val" class="font-monospace fw-bold pms-text-slate-900 pms-bg-slate-100 border pms-border-slate-200 px-2 pms-py-0-2 rounded-1 pms-min-w-78px text-end">₹ 0</span>
                </div>
                <div id="row-food-discount" class="d-flex align-items-center justify-content-between pms-text-rose-700 fw-bold d-none">
                  <span class="pms-text-11px">Discount (<span id="food-disc-rate-label">0%</span>)</span>
                  <span id="food-disc-val" class="font-monospace">- ₹ 0</span>
                </div>
                <div id="row-food-adv-cut" class="d-flex align-items-center justify-content-between pms-text-emerald-700 fw-bold d-none">
                  <span class="pms-text-11px">Food Advance Cut</span>
                  <span id="food-adv-cut-val" class="font-monospace">- ₹ 0</span>
                </div>
                <div class="d-flex align-items-center justify-content-between pms-text-slate-600" id="row-pos-sgst">
                  <span class="pms-text-11px">State GST (<span id="pos-sgst-label-rate">{{ rtrim(rtrim(number_format(($defaultGstPos ?? 5) / 2, 2), '0'), '.') }}</span>%)</span>
                  <span id="sgst-val" class="font-monospace pms-text-slate-800 pms-bg-slate-50 border pms-border-slate-200 px-2 pms-py-0-2 rounded-1 pms-min-w-78px text-end">₹ 0</span>
                </div>
                <div class="d-flex align-items-center justify-content-between pms-text-slate-600" id="row-pos-cgst">
                  <span class="pms-text-11px">Central GST (<span id="pos-cgst-label-rate">{{ rtrim(rtrim(number_format(($defaultGstPos ?? 5) / 2, 2), '0'), '.') }}</span>%)</span>
                  <span id="cgst-val" class="font-monospace pms-text-slate-800 pms-bg-slate-50 border pms-border-slate-200 px-2 pms-py-0-2 rounded-1 pms-min-w-78px text-end">₹ 0</span>
                </div>
                <div id="row-universal-discount" class="d-flex align-items-center justify-content-between pms-text-amber-800 fw-bold d-none">
                  <span class="pms-text-11px">Extra Disc (<span id="univ-disc-rate-label">0%</span>)</span>
                  <span id="univ-disc-val" class="font-monospace">- ₹ 0</span>
                </div>
                <div class="d-none" id="row-pos-gst">
                  <span id="pos-gst-label-rate">{{ rtrim(rtrim(number_format($defaultGstPos ?? 5, 2), '0'), '.') }}</span>
                  <span id="tax-val">₹ 0</span>
                </div>
                <div id="row-folio-charge-due" class="d-flex align-items-center justify-content-between pms-text-10-5px fw-bolder pms-text-indigo-700 pms-bg-indigo-50 pms-px-1-5 pms-py-0-5 rounded-1 border pms-border-indigo-200 d-none">
                  <span>Charge to Room</span>
                  <span id="folio-charge-due-val" class="font-monospace">₹ 0</span>
                </div>
              </div>

              <!-- Dark High-Contrast Total Readout (Matching Reference) -->
              <div class="pms-bg-slate-900 text-white pms-px-2-5 pms-py-1-5 d-flex align-items-center justify-content-between border-top pms-border-slate-700">
                <span id="tot-label" class="fw-bolder pms-text-xs text-uppercase pms-tracking-wider pms-text-slate-200">Total</span>
                <span id="tot-val" class="font-monospace pms-text-base fw-bolder pms-text-emerald-400">₹ 0</span>
              </div>
            </div>
          </div>

          <!-- F. Bottom Keyboard Action Dock (Matching Reference Photo Toolbar!) -->
          <div class="bs-grid pms-grid-cols-3 pms-sm-grid-cols-6 pms-gap-1-5">
            <button type="button" id="btn-post-order" onclick="postOrder()"
                    class="pos-fn-btn pms-col-span-2 d-flex flex-column align-items-center justify-content-center pms-py-1-5 px-2 rounded-2 pms-bg-emerald-600 pms-hover-bg-emerald-700 text-white border pms-border-emerald-700 pms-cursor-pointer shadow-sm pms-transition-colors"
                    title="Send KOT / Save Order (Insert key)">
              <div class="d-flex align-items-center gap-1 pms-text-11px fw-bolder">
                <i class="fa-solid fa-circle-check" id="btn-order-icon"></i>
                <span id="btn-order-label">Save KOT</span>
              </div>
              <span class="pms-text-9px font-monospace pms-opacity-85">[Insert]</span>
            </button>

            <button type="button" onclick="triggerPosBillingAction()"
                    class="pos-fn-btn d-flex flex-column align-items-center justify-content-center pms-py-1-5 pms-px-1-5 rounded-2 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white border pms-border-indigo-700 pms-cursor-pointer shadow-sm pms-transition-colors"
                    title="Generate Bill / Settle Session (F8)">
              <span class="pms-text-11px fw-bolder"><i class="fa-solid fa-file-invoice-dollar pms-mr-0-5"></i> Bill</span>
              <span class="pms-text-9px font-monospace pms-opacity-85">[F8]</span>
            </button>

            <button type="button" onclick="switchRightView('tables', true)"
                    class="pos-fn-btn d-flex flex-column align-items-center justify-content-center pms-py-1-5 pms-px-1-5 rounded-2 bg-white pms-hover-bg-slate-100 pms-text-slate-800 border pms-border-slate-300 pms-cursor-pointer shadow-sm pms-transition-colors"
                    title="Focus Table Grid (F2)">
              <span class="pms-text-11px fw-bold"><i class="fa-solid fa-chair pms-text-emerald-600 pms-mr-0-5"></i> Table</span>
              <span class="pms-text-9px font-monospace pms-text-slate-500">[F2]</span>
            </button>

            <button type="button" onclick="switchRightView('menu', true)"
                    class="pos-fn-btn d-flex flex-column align-items-center justify-content-center pms-py-1-5 pms-px-1-5 rounded-2 bg-white pms-hover-bg-slate-100 pms-text-slate-800 border pms-border-slate-300 pms-cursor-pointer shadow-sm pms-transition-colors"
                    title="Open Item Catalog & Search (F3)">
              <span class="pms-text-11px fw-bold"><i class="fa-solid fa-utensils pms-text-amber-600 pms-mr-0-5"></i> Item</span>
              <span class="pms-text-9px font-monospace pms-text-slate-500">[F3]</span>
            </button>

            <button type="button" onclick="clearWholePosPage()"
                    class="pos-fn-btn d-flex flex-column align-items-center justify-content-center pms-py-1-5 pms-px-1-5 rounded-2 pms-bg-rose-50 pms-hover-bg-rose-100 pms-text-rose-700 border pms-border-rose-300 pms-cursor-pointer shadow-sm pms-transition-colors"
                    title="Clear / Reset Screen (Esc)">
              <span class="pms-text-11px fw-bold"><i class="fa-solid fa-xmark pms-mr-0-5"></i> Clear</span>
              <span class="pms-text-9px font-monospace pms-text-rose-500">[Esc]</span>
            </button>
          </div>
        </div>
      </div>

      <!-- ========================================================= -->
      <!-- RIGHT PANE: Visual Table Blocks + Rooms + Full Food Menu   -->
      <!-- ========================================================= -->
      <div class="pos-col-middle pms-p-3 d-flex flex-column pms-gap-3">

        <!-- Right Pane View Switcher & Filters -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 bg-white pms-px-2-5 py-2 rounded-2 border pms-border-slate-300 shadow-sm">
          <div class="d-inline-flex flex-wrap pms-p-0-5 pms-bg-slate-100 rounded-2 gap-1">
            <button type="button" id="pos-tab-tables" onclick="switchRightView('tables')" class="pms-px-3 pms-py-1-5 rounded-1 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer d-flex align-items-center pms-gap-1-5 bg-white pms-text-emerald-700 shadow-sm">
              <i class="fa-solid fa-chair pms-text-emerald-600"></i>
              <span>Tables [F2]</span>
              <span class="pms-bg-emerald-100 pms-text-emerald-800 pms-text-10px fw-bolder pms-px-1-5 rounded-1" id="right-tab-tables-count">{{ count($allTables) }}</span>
            </button>
            <button type="button" id="pos-tab-rooms" onclick="switchRightView('rooms')" class="pms-px-3 pms-py-1-5 rounded-1 pms-text-xs fw-semibold pms-text-slate-600 pms-hover-text-slate-900 pms-transition-all pms-cursor-pointer d-flex align-items-center pms-gap-1-5">
              <i class="fa-solid fa-bed pms-text-indigo-600"></i>
              <span>Rooms [F4]</span>
              <span class="pms-bg-slate-200 pms-text-slate-700 pms-text-10px fw-bolder pms-px-1-5 rounded-1" id="right-tab-rooms-count">{{ count($selectableRooms) }}</span>
            </button>
            <button type="button" id="pos-tab-menu" onclick="switchRightView('menu')" class="pms-px-3 pms-py-1-5 rounded-1 pms-text-xs fw-semibold pms-text-slate-600 pms-hover-text-slate-900 pms-transition-all pms-cursor-pointer d-flex align-items-center pms-gap-1-5">
              <i class="fa-solid fa-utensils pms-text-amber-600"></i>
              <span>Menu [F3]</span>
              <span class="pms-bg-slate-200 pms-text-slate-700 pms-text-10px fw-bolder pms-px-1-5 rounded-1">{{ count($menuItems) }}</span>
            </button>
            <button type="button" id="pos-tab-takeaway" onclick="switchRightView('takeaway')" class="pms-px-3 pms-py-1-5 rounded-1 pms-text-xs fw-semibold pms-text-slate-600 pms-hover-text-slate-900 pms-transition-all pms-cursor-pointer d-flex align-items-center pms-gap-1-5">
              <i class="fa-solid fa-bag-shopping pms-text-orange-600"></i>
              <span>Takeaway</span>
              <span class="pms-bg-orange-100 pms-text-orange-800 pms-text-10px fw-bolder pms-px-1-5 rounded-1" id="right-tab-takeaway-count">{{ count($takeawaySessions ?? []) }}</span>
            </button>
            <button type="button" id="pos-tab-unsettled" onclick="switchRightView('unsettled')" class="pms-px-3 pms-py-1-5 rounded-1 pms-text-xs fw-semibold pms-text-slate-600 pms-hover-text-slate-900 pms-transition-all pms-cursor-pointer d-flex align-items-center pms-gap-1-5">
              <i class="fa-solid fa-clock-rotate-left pms-text-rose-600"></i>
              <span>Unsettled Bills</span>
              <span class="pms-bg-rose-100 pms-text-rose-800 pms-text-10px fw-bolder pms-px-1-5 rounded-1" id="right-tab-unsettled-count">{{ count($unsettledBills ?? []) }}</span>
            </button>
          </div>

          <div class="d-flex align-items-center pms-gap-1-5 flex-wrap">
            <!-- Filter Pills for Tables View -->
            <div id="table-filter-pills" class="d-flex align-items-center gap-1 flex-wrap">
              <button type="button" onclick="filterTableGrid('all', this)" class="table-filter-btn px-2 py-1 rounded-1 pms-text-10-5px fw-bold pms-bg-slate-800 text-white pms-cursor-pointer">
                All ({{ count($allTables) }})
              </button>
              <button type="button" onclick="filterTableGrid('available', this)" class="table-filter-btn px-2 py-1 rounded-1 pms-text-10-5px fw-bold pms-bg-emerald-100 pms-text-emerald-800 border pms-border-emerald-300 pms-cursor-pointer">
                Free ({{ $allTables->where('status', 'available')->count() }})
              </button>
              <button type="button" onclick="filterTableGrid('booked', this)" class="table-filter-btn px-2 py-1 rounded-1 pms-text-10-5px fw-bold pms-bg-rose-100 pms-text-rose-800 border pms-border-rose-300 pms-cursor-pointer">
                Occupied ({{ $allTables->where('status', 'booked')->count() }})
              </button>
              <button type="button" onclick="openTableManageModal()" class="px-2 py-1 rounded-1 pms-text-10-5px fw-bold pms-text-purple-800 pms-bg-purple-100 pms-hover-bg-purple-200 border pms-border-purple-300 pms-cursor-pointer" title="Manage Table Status">
                <i class="fa-solid fa-sliders"></i>
              </button>
            </div>

            <!-- Filter Pills for Unsettled Bills View -->
            <div id="unsettled-filter-pills" class="align-items-center gap-1 flex-wrap d-none">
              <button type="button" onclick="filterUnsettledBills('all', this)" class="unsettled-filter-btn px-2 py-1 rounded-1 pms-text-10-5px fw-bold pms-bg-slate-800 text-white pms-cursor-pointer">
                All
              </button>
              <button type="button" onclick="filterUnsettledBills('billed', this)" class="unsettled-filter-btn px-2 py-1 rounded-1 pms-text-10-5px fw-bold pms-bg-emerald-100 pms-text-emerald-800 border pms-border-emerald-300 pms-cursor-pointer">
                Bill Generated
              </button>
              <button type="button" onclick="filterUnsettledBills('kot', this)" class="unsettled-filter-btn px-2 py-1 rounded-1 pms-text-10-5px fw-bold pms-bg-amber-100 pms-text-amber-800 border pms-border-amber-300 pms-cursor-pointer">
                Running KOTs
              </button>
            </div>

            <!-- Instant Search Bar for Menu View -->
            <div id="menu-search-wrapper" class="position-relative w-100 pms-sm-w-52 d-none">
              <i class="fa-solid fa-magnifying-glass position-absolute pms-left-2-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
              <input type="text" id="menu-search-input" placeholder="Search dish, code..." onkeyup="searchMenu(this.value)" class="pms-h-8 pms-pl-7 pe-2 pms-text-xs fw-medium rounded-2 border pms-border-slate-300 pms-bg-slate-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-outline-none w-100">
            </div>
          </div>
        </div>

        <!-- VIEW 1: CLASSIC FLOOR BLOCK TABLE MAP (#pos-right-tables-view) -->
        <div id="pos-right-tables-view" class="pms-flex-1 d-flex flex-column pms-gap-2-5">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-1 pms-text-11px fw-bold pms-text-slate-700">
            <span class="text-uppercase pms-tracking-wider fw-bolder pms-text-slate-800">
              <i class="fa-solid fa-border-all me-1 pms-text-slate-600"></i> Floor Layout (Arrow Keys &amp; Enter to Select)
            </span>
            <div class="d-flex align-items-center pms-gap-3">
              <span class="d-inline-flex align-items-center gap-1"><span class="pms-w-3 pms-h-3 rounded-1 pms-bg-emerald-600 d-inline-block"></span> Free</span>
              <span class="d-inline-flex align-items-center gap-1"><span class="pms-w-3 pms-h-3 rounded-1 pms-bg-rose-600 d-inline-block"></span> Occupied</span>
              <span class="d-inline-flex align-items-center gap-1"><span class="pms-w-3 pms-h-3 rounded-1 pms-bg-blue-700 d-inline-block"></span> Selected</span>
            </div>
          </div>

          <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-md-grid-cols-4 pms-xl-grid-cols-5 pms-gap-3 align-content-start" id="pos-tables-grid">
            @forelse($allTables as $tbl)
              @php
                $sess = $tableSessions[$tbl->id] ?? null;
                $isBooked = ($tbl->status === 'booked' || $sess !== null);
                $isInactive = ($tbl->status === 'inactive');
              @endphp
              <div id="tbl-card-{{ $tbl->id }}"
                   tabindex="{{ $isInactive ? '-1' : '0' }}"
                   data-table-id="{{ $tbl->id }}"
                   data-status="{{ $tbl->status }}"
                   data-is-booked="{{ $isBooked ? '1' : '0' }}"
                   onclick="onTableCardClick({{ $tbl->id }})"
                   ondblclick="onTableCardClick({{ $tbl->id }}, true)"
                   onkeydown="handleFloorTileKeydown(event, {{ $tbl->id }})"
                   class="pos-table-grid-card pos-floor-tile user-select-none position-relative pms-p-3 rounded-1 border border-2 pms-cursor-pointer d-flex flex-column align-items-center justify-content-center text-center pms-min-h-96px shadow-sm {{ $isInactive ? 'pms-bg-slate-300 pms-border-slate-400 pms-text-slate-600 pms-opacity-60 pms-cursor-not-allowed' : ($isBooked ? 'pms-bg-rose-600 pms-border-rose-800 text-white pms-hover-bg-rose-700' : 'pms-bg-emerald-600 pms-border-emerald-800 text-white pms-hover-bg-emerald-700') }}">
                <div class="pms-text-sm pms-sm-text-base fw-bolder pms-tracking-tight lh-sm">{{ $tbl->table_number }}</div>
                <div class="pms-text-10px fw-semibold pms-opacity-90 text-truncate mw-100 pms-mt-0-5">{{ $tbl->table_name }}</div>
                @if($isBooked && $sess)
                  <div class="pms-mt-1-5 d-flex align-items-center pms-gap-1-5 pms-text-10-5px font-monospace fw-bolder pms-bg-black-25 px-2 pms-py-0-5 rounded-1">
                    <span>{{ !empty($sess['is_billed']) && !empty($sess['generated_bill_number']) ? ('BILL ' . $sess['generated_bill_number']) : ($sess['elapsed_hm'] ?? '0:00') }}</span>
                    <span>•</span>
                    <span>₹{{ number_format($sess['total_amount'] ?? 0, 0) }}</span>
                  </div>
                  @if(!empty($sess['room_number']))
                    <div class="pms-text-9-5px fw-bold pms-mt-0-5 pms-bg-white-20 pms-px-1-5 rounded-1">Rm {{ $sess['room_number'] }}</div>
                  @endif
                @elseif($isInactive)
                  <div class="pms-text-9-5px fw-bold mt-1">OFF</div>
                @else
                  <div class="pms-text-9-5px fw-bold text-uppercase pms-tracking-wider pms-opacity-85 mt-1">Available</div>
                @endif
              </div>
            @empty
              <div class="pms-col-span-full text-center py-5 pms-text-slate-500 pms-bg-white-80 rounded-3 border pms-border-dashed pms-border-slate-300">
                <i class="fa-solid fa-chair pms-text-3xl mb-2 d-block pms-opacity-40"></i>
                <div class="pms-text-sm fw-bold">No dining tables found.</div>
              </div>
            @endforelse
          </div>
        </div>

        <!-- VIEW 2: CHECKED-IN ROOMS GRID (#pos-right-rooms-view) -->
        <div id="pos-right-rooms-view" class="pms-space-y-3 d-none">
          <div class="bg-white rounded-3 border pms-border-slate-300 pms-p-3-5">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pms-mb-3 pb-2 border-bottom pms-border-slate-200">
              <div class="d-flex align-items-center gap-2">
                <h3 class="pms-text-xs fw-bolder pms-text-slate-800 text-uppercase pms-tracking-wider m-0">Checked-In Rooms (Room Service / RMF)</h3>
              </div>
              <span class="pms-text-11px fw-semibold pms-text-slate-500">Click or press Enter to select Room &amp; enter items</span>
            </div>

            <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-xl-grid-cols-4 pms-gap-2-5" id="rooms-chooser-grid">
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
                        class="room-grid-card group position-relative d-flex flex-column justify-content-between pms-p-3 rounded-2 border border-2 text-start pms-transition-all pms-cursor-pointer shadow-sm pms-hover-shadow-md {{ $hasActiveKots ? 'pms-bg-rose-50 pms-border-rose-400 pms-hover-border-rose-600' : 'pms-bg-indigo-50-50 pms-border-indigo-300 pms-hover-border-indigo-500' }}">
                  <div class="d-flex align-items-center justify-content-between pms-gap-1-5 w-100">
                    <span class="pms-text-sm fw-bolder pms-text-slate-900">Room {{ $rm->room_number }}</span>
                    <span class="room-status-pill pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9-5px fw-bold {{ $hasActiveKots ? 'pms-bg-rose-600 text-white' : 'pms-bg-indigo-600 text-white' }}">
                      {{ $hasActiveKots ? $rmSession['kots_count'] . ' KOT' : 'Active' }}
                    </span>
                  </div>
                  <div class="pms-text-11px fw-bold pms-text-slate-700 text-truncate mt-1">{{ $rm->guest_name }}</div>
                  <div class="mt-2 pms-pt-1-5 border-top pms-border-slate-200-80 d-flex align-items-center justify-content-between pms-text-10-5px">
                    @if($hasActiveKots)
                      <span class="font-monospace fw-bolder pms-text-rose-800">₹{{ number_format($rmSession['total_amount'] ?? 0, 0) }}</span>
                      <span class="fw-bold pms-text-rose-700">Add / Bill &rarr;</span>
                    @else
                      <span class="fw-bold pms-text-indigo-700">In-Room Folio</span>
                      <span class="fw-bold pms-text-indigo-600">Select &rarr;</span>
                    @endif
                  </div>
                </button>
              @empty
                <div class="pms-col-span-full pms-py-10 text-center pms-text-slate-400 pms-text-xs fw-bold">No checked-in rooms right now.</div>
              @endforelse
            </div>
          </div>
        </div>

        <!-- VIEW 3: MENU CATALOG WITH HORIZONTAL CATEGORY BAR (#pos-right-menu-view) -->
        <div id="pos-right-menu-view" class="pms-space-y-2-5 d-none">
          <!-- Menu Breadcrumb + Category Strip -->
          <div class="bg-white pms-p-2-5 rounded-2 border pms-border-slate-300 pms-space-y-2">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
              <div class="d-flex align-items-center gap-2 pms-min-w-0" id="menu-active-table-breadcrumb">
                <span class="pms-w-2 pms-h-2 rounded-pill pms-bg-emerald-500 flex-shrink-0"></span>
                <div class="text-truncate">
                  <span class="pms-text-xs fw-bolder pms-text-slate-900" id="menu-breadcrumb-table-name">Menu Catalog</span>
                  <span class="pms-text-10-5px pms-text-slate-500 fw-medium pms-ml-1-5" id="menu-breadcrumb-table-status">Click any dish or use Fast Entry on left</span>
                </div>
              </div>
              <button type="button" onclick="switchRightView('tables', true)" class="pms-px-2-5 py-1 rounded-1 pms-text-11px fw-bold pms-text-slate-700 pms-bg-slate-100 pms-hover-bg-slate-200 border pms-border-slate-300 pms-cursor-pointer">
                <i class="fa-solid fa-chair me-1 pms-text-emerald-600"></i> Back to Tables [F2]
              </button>
            </div>

            <div class="d-flex align-items-center pms-gap-1-5 overflow-x-auto pb-1">
              <button type="button" class="pos-cat-pill flex-shrink-0 pms-px-2-5 py-1 rounded-1 pms-text-11px fw-bold pms-cursor-pointer pms-bg-emerald-600 text-white" onclick="filterMenu('all', this)">
                All ({{ count($menuItems) }})
              </button>
              @foreach($menuCategories as $cat)
                @php $catCount = $menuItems->where('category', $cat)->count(); @endphp
                <button type="button" class="pos-cat-pill flex-shrink-0 pms-px-2-5 py-1 rounded-1 pms-text-11px fw-semibold pms-text-slate-700 pms-bg-slate-100 pms-hover-bg-slate-200 border pms-border-slate-200 pms-cursor-pointer" onclick="filterMenu('{{ $cat }}', this)">
                  {{ $cat }} ({{ $catCount }})
                </button>
              @endforeach
            </div>
          </div>

          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-xl-grid-cols-3 pms-gap-2-5 pms-max-h-580px overflow-y-auto pe-1" id="pos-menu-grid">
            @forelse($menuItems as $dish)
              @php
                $plates = $dish->available_plates;
                $isSoldOut = ($plates <= 0);
                $isLow = ($plates > 0 && $plates <= ($dish->min_alert_plates ?: 10));
                $dishCode = $dish->code ?: ($dish->storeItem?->sku ?? '');
                $recipeIngredients = $dish->recipe_ingredients;
                $ingSearchText = $recipeIngredients->pluck('name')->implode(' ');
              @endphp
              <div class="pos-dish-card user-select-none bg-white rounded-2 border border-2 pms-border-slate-200 pms-hover-border-indigo-500 pms-hover-shadow-md pms-transition-all pms-p-2-5 d-flex flex-column justify-content-between pms-cursor-pointer group {{ $isSoldOut ? 'pms-opacity-55 pms-border-rose-200 pms-bg-rose-50-20' : '' }}"
                   data-id="{{ $dish->id }}"
                   data-cat="{{ $dish->category }}"
                   data-name="{{ strtolower($dish->name) }}"
                   data-display-name="{{ $dish->name }}"
                   data-price="{{ (float)$dish->price }}"
                   data-plates="{{ (int)$plates }}"
                   data-code="{{ strtolower($dish->code ?? '') }}"
                   data-sku="{{ strtolower($dish->storeItem?->sku ?? '') }}"
                   data-ingredients="{{ strtolower($ingSearchText) }}"
                   onclick="onDishCardClick({{ $dish->id }}, @js($dish->name), {{ (float) $dish->price }}, {{ (int) $plates }}, {{ $isSoldOut ? 'true' : 'false' }})">
                <div>
                  <div class="d-flex align-items-start justify-content-between pms-gap-1-5">
                    <div class="fw-bold pms-text-xs pms-text-slate-900 pms-group-hover-text-indigo-700 lh-sm">{{ $dish->name }}</div>
                    @if(!empty($dishCode))
                      <span class="pms-text-10px font-monospace fw-bolder pms-text-indigo-700 pms-bg-indigo-50 pms-px-1-5 pms-py-0-5 rounded-1 border pms-border-indigo-200 flex-shrink-0">{{ $dishCode }}</span>
                    @endif
                  </div>
                  <div class="d-flex align-items-center justify-content-between gap-2 pms-mt-1-5">
                    <div class="pms-text-sm fw-bolder font-monospace pms-text-slate-900">₹ {{ number_format($dish->price, 0) }}</div>
                    @if($isSoldOut)
                      <span class="pms-text-9-5px fw-bold pms-text-rose-700 pms-bg-rose-50 pms-px-1-5 pms-py-0-5 rounded-1 border pms-border-rose-200">Sold Out</span>
                    @elseif($isLow)
                      <span class="pms-text-9-5px fw-bold pms-text-amber-700 pms-bg-amber-50 pms-px-1-5 pms-py-0-5 rounded-1 border pms-border-amber-200">Low: {{ $plates }}</span>
                    @else
                      <span class="pms-text-9-5px fw-bold pms-text-emerald-700 pms-bg-emerald-50 pms-px-1-5 pms-py-0-5 rounded-1 border pms-border-emerald-200">{{ $plates }} Plt</span>
                    @endif
                  </div>
                </div>
                <div class="pms-mt-1-5 pt-1 border-top pms-border-slate-100 d-flex align-items-center justify-content-between pms-text-10px pms-text-slate-400">
                  <span class="text-truncate">{{ $dish->category }}</span>
                  <span class="fw-bold pms-text-indigo-600">+ Add</span>
                </div>
              </div>
            @empty
              <div class="pms-col-span-full text-center pms-py-10 pms-text-slate-500 bg-white rounded-2 border pms-border-slate-200 pms-text-xs fw-bold">
                No dishes found in menu catalog.
              </div>
            @endforelse
          </div>
        </div>

        <!-- VIEW 4: TAKEAWAY / WALK-IN ORDERS (#pos-right-takeaway-view) -->
        <div id="pos-right-takeaway-view" class="pms-space-y-3 d-none">
          <div class="bg-white rounded-3 border pms-border-slate-300 pms-p-3-5">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pms-mb-3 pb-2 border-bottom pms-border-slate-200">
              <div>
                <h3 class="pms-text-xs fw-bolder pms-text-slate-800 text-uppercase pms-tracking-wider m-0">
                  <i class="fa-solid fa-bag-shopping pms-text-orange-600 me-1"></i> Takeaway / Walk-in Orders (KOT &rarr; Bill &rarr; Settle)
                </h3>
                <p class="pms-text-11px fw-semibold pms-text-slate-500 m-0 pms-mt-0-5">
                  Click a running Takeaway order to add more KOTs, print Bill, or Settle &mdash; or start a new one.
                </p>
              </div>
              <button type="button" onclick="startNewTakeawayOrder()" class="pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold text-white pms-bg-orange-600 pms-hover-bg-orange-700 shadow-sm pms-cursor-pointer d-flex align-items-center pms-gap-1-5">
                <i class="fa-solid fa-plus"></i> New Takeaway Order
              </button>
            </div>

            <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-xl-grid-cols-3 pms-gap-2-5" id="takeaway-sessions-grid">
              <!-- Rendered dynamically by renderTakeawaySessionsGrid() -->
            </div>
          </div>
        </div>

        <!-- VIEW 5: UNSETTLED BILLS & RUNNING ORDERS (#pos-right-unsettled-view) -->
        <div id="pos-right-unsettled-view" class="pms-space-y-3 d-none">
          <div class="bg-white rounded-3 border pms-border-slate-300 pms-p-3-5">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pms-mb-3 pb-2 border-bottom pms-border-slate-200">
              <div>
                <h3 class="pms-text-xs fw-bolder pms-text-slate-800 text-uppercase pms-tracking-wider m-0">
                  <i class="fa-solid fa-clock-rotate-left pms-text-rose-600 me-1"></i> Unsettled Bills &amp; Active Orders
                </h3>
                <p class="pms-text-11px fw-semibold pms-text-slate-500 m-0 pms-mt-0-5">
                  Select any unsettled bill/order to punch more KOTs, generate Bill, or click Settle directly.
                </p>
              </div>
              <span class="pms-text-11px fw-bold pms-text-rose-700 pms-bg-rose-50 border pms-border-rose-200 pms-px-2-5 py-1 rounded-2" id="unsettled-summary-badge">0 Pending</span>
            </div>

            <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5" id="unsettled-bills-grid">
              <!-- Rendered dynamically by renderUnsettledBillsGrid() -->
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- Bottom Keyboard Shortcut Status Bar -->
    <div class="pms-px-3 pms-py-1-5 pms-bg-slate-100 border-top pms-border-slate-300 pms-text-10-5px fw-semibold pms-text-slate-600 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="d-inline-flex align-items-center gap-1"><span class="pms-w-2 pms-h-2 pms-bg-emerald-500 rounded-pill"></span> Terminal Ready</span>
        <span class="pms-text-slate-300">|</span>
        <span class="font-monospace pms-text-10px"><b>Tab</b> Next</span>
        <span class="font-monospace pms-text-10px"><b>Enter</b> Add/Select</span>
        <span class="font-monospace pms-text-10px"><b>Ins</b> Save KOT</span>
        <span class="font-monospace pms-text-10px"><b>F2</b> Tables</span>
        <span class="font-monospace pms-text-10px"><b>F3</b> Menu</span>
        <span class="font-monospace pms-text-10px"><b>F4</b> Rooms</span>
        <span class="font-monospace pms-text-10px"><b>F7</b> Settle</span>
        <span class="font-monospace pms-text-10px"><b>F8</b> Bill</span>
        <span class="font-monospace pms-text-10px"><b>F9</b> Print</span>
        <span class="font-monospace pms-text-10px"><b>Esc</b> Clear</span>
      </div>
      <div>
        <span>Cashier: <strong class="pms-text-slate-800">{{ auth()->user()?->name ?? 'Debashis Roy' }}</strong></span>
      </div>
    </div>

  </div>
  </div>
</main>

<!-- MODAL 1: KOT & POS Thermal Slip Modal (Supports KOT tickets and Final Bills) -->
<div class="position-fixed pms-inset-0 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center pms-p-3 pms-sm-p-4 d-none" id="kot-modal" style="z-index: 9999;">
  <div class="bg-white w-100 pms-max-w-lg pms-max-h-92vh rounded-4 shadow-lg border pms-border-slate-200 overflow-hidden d-flex flex-column">
    <div class="pms-bg-slate-900 text-white px-3 pms-sm-px-5 pms-py-3 d-flex align-items-center justify-content-between flex-shrink-0">
      <div>
        <h3 class="pms-text-sm fw-bold text-white d-flex align-items-center gap-2" id="kot-modal-title">
          <i class="fa-solid fa-print pms-text-indigo-400"></i> KOT Ticket &amp; POS Guest Bill
        </h3>
        <p class="pms-text-11px pms-text-slate-400 pms-mt-0-5" id="kot-modal-subtitle">Original Copy (Guest) &amp; Duplicate Copy (Kitchen)</p>
      </div>
      <button type="button" onclick="closeKotModal()" class="pms-w-7 pms-h-7 rounded-2 pms-bg-white-10 pms-hover-bg-white-20 text-white d-flex align-items-center justify-content-center pms-text-base pms-cursor-pointer pms-transition-colors">&times;</button>
    </div>

    <!-- Copy Filter Switcher -->
    <div id="kot-preview-switcher-bar" class="d-flex align-items-center justify-content-between px-3 pms-sm-px-5 py-2 pms-bg-slate-100 border-bottom pms-border-slate-200 pms-text-xs flex-shrink-0">
      <span class="fw-bold pms-text-slate-600"><i class="fa-solid fa-copy pms-text-slate-400 me-1"></i> Preview:</span>
      <div class="d-inline-flex pms-p-0-5 bg-white border pms-border-slate-200 rounded-2 shadow-sm">
        <button type="button" id="tab-kot-guest" onclick="switchKotPreview('guest')" class="pms-px-2-5 py-1 rounded-1 pms-text-11px fw-bold pms-bg-indigo-600 text-white shadow-sm pms-cursor-pointer pms-transition-all">Guest Copy</button>
        <button type="button" id="tab-kot-kitchen" onclick="switchKotPreview('kitchen')" class="pms-px-2-5 py-1 rounded-1 pms-text-11px fw-bold pms-bg-indigo-600 text-white shadow-sm pms-cursor-pointer pms-transition-all">Kitchen Copy</button>
      </div>
    </div>

    <div class="pms-p-3 pms-sm-p-5 pms-bg-slate-50 overflow-y-auto pms-flex-1 pms-min-h-0">
      @include('pos.includes.thermal-ticket-body')
    </div>
    
    <!-- Modal Footer Actions -->
    <div class="px-3 pms-sm-px-5 pms-py-3 bg-white border-top pms-border-slate-200 d-flex justify-content-between align-items-center flex-wrap gap-2 flex-shrink-0">
      <button type="button" class="d-inline-flex align-items-center pms-h-9 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" onclick="closeKotModal()">Close</button>
      
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <button type="button" id="btn-kot-modal-print" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" onclick="printThermalTicket('both')">
          <i class="fa-solid fa-kitchen-set"></i> Kitchen Copy
        </button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL 2: Single Final Bill Settlement Modal for Table Dine-In & Takeaway -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="table-settle-modal">
  <div class="bg-white w-100 pms-max-w-xl rounded-4 shadow-lg border pms-border-slate-200 overflow-hidden d-flex flex-column pms-max-h-90vh">
    <!-- Header -->
    <div class="pms-bg-slate-900 text-white px-4 py-3 d-flex align-items-center justify-content-between">
      <div>
        <h3 class="pms-text-sm fw-bold text-white d-flex align-items-center gap-2">
          <i class="fa-solid fa-receipt pms-text-emerald-400"></i> Final Table Bill Settlement
        </h3>
        <p class="pms-text-xs pms-text-slate-400 pms-mt-0-5" id="settle-modal-subtitle">
          Consolidate all running KOTs into a single bill and release table.
        </p>
      </div>
      <button type="button" onclick="closeTableSettleModal()" class="pms-w-7 pms-h-7 rounded-2 pms-bg-white-10 pms-hover-bg-white-20 text-white d-flex align-items-center justify-content-center pms-text-base pms-cursor-pointer">&times;</button>
    </div>

    <!-- Body -->
    <div class="p-4 overflow-y-auto pms-space-y-4">
      <!-- Session Destination Info Card -->
      <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-3-5 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
          <span class="pms-text-10px fw-bold text-uppercase pms-tracking-wider pms-text-slate-400 d-block">Dining Table</span>
          <span class="pms-text-xs fw-bolder pms-text-slate-900" id="settle-dest-label">Table 1</span>
        </div>
        <div id="settle-room-block">
          <span class="pms-text-10px fw-bold text-uppercase pms-tracking-wider pms-text-slate-400 d-block">Guest / Attached Room</span>
          <span class="pms-text-xs fw-bold pms-text-indigo-700" id="settle-guest-label">Room 102 - Saklin Mustak</span>
        </div>
        <div>
          <span class="pms-text-10px fw-bold text-uppercase pms-tracking-wider pms-text-slate-400 d-block">KOTs Consolidated</span>
          <span class="pms-text-xs font-monospace fw-bolder pms-text-amber-700" id="settle-kots-badge">2 KOT Tickets</span>
        </div>
      </div>

      <!-- Optional Checked-In Room Attachment (for Table Dine-In settlement) -->
      <div id="settle-room-picker-wrap" class="pms-bg-indigo-50-70 border pms-border-indigo-200 rounded-3 pms-p-3">
        <label class="d-flex align-items-center justify-content-between pms-text-11px fw-bold pms-text-indigo-900 text-uppercase pms-tracking-wider pms-mb-1-5">
          <span><i class="fa-solid fa-door-closed pms-text-indigo-600 me-1"></i> Optional: Attach Checked-In Room</span>
          <span class="pms-text-10px fw-bold pms-text-indigo-600 pms-normal-case">Auto-applies discount &amp; GSTIN</span>
        </label>
        <select id="settle-room-select" onchange="onSettleRoomChange(this.value)"
                class="w-100 pms-h-9 pms-px-3 pms-text-xs fw-bold rounded-2 border pms-border-indigo-300 bg-white pms-text-slate-800 pms-focus-outline-none pms-focus-border-indigo-600">
          <option value="">-- Walk-in / No Room --</option>
          @foreach($selectableRooms as $rm)
            <option value="{{ $rm->id }}"
                    data-room="{{ $rm->room_number }}"
                    data-guest="{{ $rm->guest_name }}"
                    data-company-id="{{ $rm->company_id }}"
                    data-company-name="{{ $rm->company_name }}"
                    data-company-address="{{ $rm->company_address ?? '' }}"
                    data-gstin="{{ $rm->customer_gstin ?? '' }}"
                    data-has-food-discount="{{ $rm->has_food_discount ? '1' : '0' }}"
                    data-food-discount="{{ $rm->food_discount }}"
                    data-food-value="{{ $rm->food_value }}"
                    data-has-privilege="{{ $rm->has_privilege_card ? '1' : '0' }}"
                    data-priv-no="{{ $rm->privilege_card_no }}"
                    data-priv-food-type="{{ $rm->privilege_food_discount_type }}"
                    data-priv-food-val="{{ $rm->privilege_food_discount_value }}">
              Room {{ $rm->room_number }} — {{ $rm->guest_name }}@if(!empty($rm->company_name)) ({{ $rm->company_name }})@endif @if($rm->has_privilege_card)[Priv {{ $rm->privilege_food_discount_type === 'amount' ? '₹'.number_format(round($rm->privilege_food_discount_value),0) : $rm->privilege_food_discount_value.'%' }}]@elseif($rm->has_food_discount)[Disc {{ $rm->formatted_food_discount }}]@endif
            </option>
          @endforeach
        </select>
      </div>

      <!-- Itemized Table of ALL dishes across all KOTs -->
      <div>
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider">Consolidated Ordered Dishes (All KOTs):</span>
          <span class="pms-text-11px pms-text-slate-400 fw-medium" id="settle-items-total-qty">0 items</span>
        </div>
        <div class="border pms-border-slate-200 rounded-3 overflow-hidden pms-max-h-48 overflow-y-auto">
          <table class="w-100 text-start pms-text-xs pms-border-collapse">
            <thead class="position-sticky top-0 pms-bg-slate-100-90 pms-text-slate-600 fw-bold border-bottom pms-border-slate-200">
              <tr>
                <th class="pms-px-3 py-2">Dish Item</th>
                <th class="pms-px-3 py-2 text-center pms-w-16">Qty</th>
                <th class="pms-px-3 py-2 text-end pms-w-20">Rate</th>
                <th class="pms-px-3 py-2 text-end pms-w-24">Amount</th>
              </tr>
            </thead>
            <tbody id="settle-items-tbody" class="pms-divide-y pms-divide-slate-100">
              <!-- Rendered dynamically -->
            </tbody>
          </table>
        </div>
      </div>

      <!-- Universal Food Discount inside Settlement Modal -->
      <div class="pms-bg-amber-50-70 border pms-border-amber-200 rounded-3 pms-p-3 pms-space-y-1-5">
        <div class="d-flex align-items-center justify-content-between">
          <label class="pms-text-11px fw-bold pms-text-amber-900 text-uppercase pms-tracking-wider d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-tags pms-text-amber-600"></i> Universal Food Discount (Optional)
          </label>
          <span class="pms-text-10px fw-semibold pms-text-amber-700">Applies on top of current bill</span>
        </div>
        <div class="d-flex align-items-center gap-2">
          <select id="settle-univ-disc-type" onchange="onSettleUniversalDiscountChange()" class="pms-h-8-5 pms-px-2-5 pms-text-xs fw-bold rounded-2 border pms-border-amber-300 bg-white pms-text-slate-800 pms-focus-outline-none">
            <option value="percentage">% Off</option>
            <option value="amount">₹ Off</option>
          </select>
          <input type="number" id="settle-univ-disc-val" min="0" step="any" value="0" oninput="onSettleUniversalDiscountChange()" placeholder="0" class="w-100 pms-h-8-5 pms-px-3 pms-text-xs font-monospace fw-bold rounded-2 border pms-border-amber-300 bg-white pms-text-slate-900 pms-focus-outline-none">
        </div>
      </div>

      <!-- Bill Breakdown Card -->
      <div class="pms-bg-slate-50-80 border pms-border-slate-200 rounded-3 pms-p-3-5 pms-space-y-1-5 pms-text-xs">
        <div class="d-flex justify-content-between pms-text-slate-500 fw-medium">
          <span>Subtotal:</span>
          <span id="settle-subtotal-val" class="font-monospace fw-bold pms-text-slate-800">₹ 0.00</span>
        </div>
        <div id="row-settle-discount" class="d-flex justify-content-between pms-text-rose-700 fw-bold d-none">
          <span><i class="fa-solid fa-utensils pms-text-rose-600 me-1"></i> Food Discount (<span id="settle-disc-rate-val">0%</span>):</span>
          <span id="settle-disc-val" class="font-monospace">- ₹ 0.00</span>
        </div>
        <div class="d-flex justify-content-between pms-text-slate-500 fw-medium" id="row-settle-cgst">
          <span>CGST (<span id="settle-cgst-rate-val">2.5</span>%):</span>
          <span id="settle-cgst-val" class="font-monospace">₹ 0.00</span>
        </div>
        <div class="d-flex justify-content-between pms-text-slate-500 fw-medium" id="row-settle-sgst">
          <span>SGST (<span id="settle-sgst-rate-val">2.5</span>%):</span>
          <span id="settle-sgst-val" class="font-monospace">₹ 0.00</span>
        </div>
        <div id="row-settle-universal-discount" class="d-flex justify-content-between pms-text-amber-800 fw-bold d-none">
          <span><i class="fa-solid fa-tags pms-text-amber-600 me-1"></i> Universal Discount (<span id="settle-univ-disc-rate-val">0%</span>):</span>
          <span id="settle-univ-disc-val-display" class="font-monospace">- ₹ 0.00</span>
        </div>
        <div class="d-none">
          <span id="settle-gst-rate-val">5</span>
          <span id="settle-tax-val">₹ 0.00</span>
        </div>
        <div class="d-flex justify-content-between pt-2 border-top pms-border-slate-200 pms-text-sm fw-bolder pms-text-slate-900">
          <span>Final Bill Amount:</span>
          <span id="settle-grand-total-val" class="font-monospace pms-text-emerald-600 pms-text-base">₹ 0.00</span>
        </div>
      </div>

      <!-- Payment / Settlement Mode Selection -->
      <div>
        <label class="d-block pms-text-xs fw-bolder pms-text-slate-800 text-uppercase pms-tracking-wider mb-2">
          Choose Settlement Mode: *
        </label>
        
        <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 gap-2" id="settle-mode-grid">
          <!-- Option 1: Room Attach (Available for Table Dine-In / RMF with room) -->
          <label id="opt-settle-folio" class="settle-mode-card border border-2 pms-border-indigo-500 pms-bg-indigo-50-60 rounded-3 pms-p-2-5 pms-cursor-pointer pms-transition-all d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between pms-gap-1-5">
              <span class="pms-text-11px fw-bolder pms-text-indigo-900 d-flex align-items-center pms-gap-1-5 lh-sm">
                <i class="fa-solid fa-door-closed pms-text-indigo-600 flex-shrink-0"></i>
                <span>Room Attach</span>
              </span>
              <input type="radio" name="settle_billing_type" value="Charged to Room Folio" checked onchange="onSettleModeRadioChange()" class="pms-text-indigo-600 flex-shrink-0">
            </div>
            <div class="pms-mt-1-5 pms-text-10px pms-text-indigo-800-90 lh-sm">
              <strong>Unpaid Bill:</strong> Attached to room folio.
            </div>
          </label>

          <!-- Admin-configured Active Payment Modes -->
          @forelse(($paymentModes ?? collect()) as $pm)
            @php
              $pmLower = strtolower($pm->name);
              if (str_contains($pmLower, 'cash')) {
                  $pmIcon = 'fa-money-bill-wave pms-text-emerald-600';
              } elseif (str_contains($pmLower, 'card') || str_contains($pmLower, 'pos terminal')) {
                  $pmIcon = 'fa-credit-card pms-text-purple-600';
              } elseif (str_contains($pmLower, 'upi') || str_contains($pmLower, 'qr') || str_contains($pmLower, 'phonepe') || str_contains($pmLower, 'google') || str_contains($pmLower, 'paytm')) {
                  $pmIcon = 'fa-qrcode pms-text-cyan-600';
              } elseif (str_contains($pmLower, 'bank') || str_contains($pmLower, 'neft') || str_contains($pmLower, 'rtgs')) {
                  $pmIcon = 'fa-building-columns pms-text-sky-600';
              } elseif (str_contains($pmLower, 'cheque') || str_contains($pmLower, 'draft')) {
                  $pmIcon = 'fa-money-check-dollar pms-text-amber-600';
              } elseif (str_contains($pmLower, 'company') || str_contains($pmLower, 'btc')) {
                  $pmIcon = 'fa-building pms-text-slate-700';
              } else {
                  $pmIcon = 'fa-wallet pms-text-indigo-600';
              }
            @endphp
            <label class="settle-mode-card border pms-border-slate-200 bg-white pms-hover-bg-slate-50 rounded-3 pms-p-2-5 pms-cursor-pointer pms-transition-all d-flex flex-column justify-content-between">
              <div class="d-flex align-items-center justify-content-between pms-gap-1-5">
                <span class="pms-text-11px fw-bolder pms-text-slate-800 d-flex align-items-center pms-gap-1-5 lh-sm">
                  <i class="fa-solid {{ $pmIcon }} flex-shrink-0"></i>
                  <span>{{ $pm->name }}</span>
                </span>
                <input type="radio" name="settle_billing_type" value="{{ $pm->name }}" onchange="onSettleModeRadioChange()" class="settle-admin-mode-radio pms-text-emerald-600 flex-shrink-0">
              </div>
              <div class="settle-mode-note pms-mt-1-5 pms-text-10px pms-text-slate-500 lh-sm" data-mode-name="{{ $pm->name }}">
                Paid via {{ $pm->name }} at counter.
              </div>
            </label>
          @empty
            <label id="opt-settle-cash" class="settle-mode-card border pms-border-slate-200 bg-white pms-hover-bg-slate-50 rounded-3 pms-p-2-5 pms-cursor-pointer pms-transition-all d-flex flex-column justify-content-between">
              <div class="d-flex align-items-center justify-content-between pms-gap-1-5">
                <span class="pms-text-11px fw-bolder pms-text-slate-800 d-flex align-items-center pms-gap-1-5">
                  <i class="fa-solid fa-money-bill-wave pms-text-emerald-600"></i> Cash Paid
                </span>
                <input type="radio" name="settle_billing_type" value="Cash Paid" onchange="onSettleModeRadioChange()" class="settle-admin-mode-radio pms-text-emerald-600">
              </div>
              <div class="settle-mode-note pms-mt-1-5 pms-text-10px pms-text-slate-500 lh-sm" data-mode-name="Cash Paid">
                Paid in Cash at counter.
              </div>
            </label>
            <label id="opt-settle-upi" class="settle-mode-card border pms-border-slate-200 bg-white pms-hover-bg-slate-50 rounded-3 pms-p-2-5 pms-cursor-pointer pms-transition-all d-flex flex-column justify-content-between">
              <div class="d-flex align-items-center justify-content-between pms-gap-1-5">
                <span class="pms-text-11px fw-bolder pms-text-slate-800 d-flex align-items-center pms-gap-1-5">
                  <i class="fa-solid fa-qrcode pms-text-cyan-600"></i> Digital UPI
                </span>
                <input type="radio" name="settle_billing_type" value="Digital UPI / Card Paid" onchange="onSettleModeRadioChange()" class="settle-admin-mode-radio pms-text-cyan-600">
              </div>
              <div class="settle-mode-note pms-mt-1-5 pms-text-10px pms-text-slate-500 lh-sm" data-mode-name="Digital UPI / Card Paid">
                Paid via UPI / Card at counter.
              </div>
            </label>
          @endforelse
        </div>
      </div>

      <!-- Company / GST Invoice Section (Search or Create New; Locked when Data Exists) -->
      <div id="settle-gstin-box" class="pt-2 border-top pms-border-slate-200 pms-space-y-2-5">
        <div class="d-flex align-items-center justify-content-between gap-2">
          <label for="settle-company-search" class="pms-text-11px fw-bold text-uppercase pms-tracking-wide pms-text-slate-600">
            Search Company / GSTIN (Optional)
          </label>
          <div class="d-flex align-items-center gap-2">
            <span id="settle-company-locked-badge" class="d-none pms-text-10px fw-bold px-2 pms-py-0-5 rounded-pill pms-bg-amber-100 pms-text-amber-800 border pms-border-amber-200">
              <i class="fa-solid fa-lock me-1"></i> Locked (Existing Data)
            </span>
            <button type="button" id="settle-company-clear-btn" onclick="clearSettleCompanySearch()" class="d-none pms-text-11px fw-bold pms-text-indigo-600 pms-hover-text-indigo-800 text-decoration-underline">
              Clear
            </button>
          </div>
        </div>
        <select id="settle-company-search" class="w-100 pms-h-9 pms-px-3 pms-text-xs fw-medium rounded-2 border pms-border-slate-300 bg-white pms-focus-outline-none pms-focus-border-indigo-500">
          <option value="">-- Search existing company or enter new details below --</option>
          @foreach($companies as $comp)
            <option value="{{ $comp->id }}"
                    data-name="{{ $comp->name }}"
                    data-gstin="{{ $comp->gstin ?? '' }}"
                    data-address="{{ $comp->address ?? '' }}">
              {{ $comp->name }}@if(!empty($comp->gstin)) ({{ $comp->gstin }})@endif
            </option>
          @endforeach
        </select>

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5">
          <div>
            <label for="settle-company-name" class="d-block pms-text-11px fw-bold text-uppercase pms-tracking-wide pms-text-slate-700 mb-1">
              Company / Entity Name <span class="pms-text-rose-500">*</span>
            </label>
            <input type="text" id="settle-company-name" class="w-100 pms-h-9 pms-px-3 pms-text-xs fw-medium rounded-2 border pms-border-slate-300 bg-white pms-focus-outline-none pms-focus-border-indigo-500" placeholder="e.g. ABC Enterprises">
          </div>
          <div>
            <label for="settle-customer-gstin" class="d-block pms-text-11px fw-bold text-uppercase pms-tracking-wide pms-text-slate-700 mb-1">
              Company GSTIN <span class="pms-text-rose-500">*</span>
            </label>
            <input type="text" id="settle-customer-gstin" class="w-100 pms-h-9 pms-px-3 pms-text-xs fw-medium text-uppercase rounded-2 border pms-border-slate-300 bg-white pms-focus-outline-none pms-focus-border-indigo-500" placeholder="E.G. 19ABCDE1234F1Z5">
          </div>
        </div>

        <div>
          <label for="settle-company-address" class="d-block pms-text-11px fw-bold text-uppercase pms-tracking-wide pms-text-slate-700 mb-1">
            Company / Billing Address
          </label>
          <input type="text" id="settle-company-address" class="w-100 pms-h-9 pms-px-3 pms-text-xs fw-medium rounded-2 border pms-border-slate-300 bg-white pms-focus-outline-none pms-focus-border-indigo-500" placeholder="Full registered company address">
        </div>
      </div>
    </div>

    <!-- Footer -->
    <div class="px-4 py-3 pms-bg-slate-50 border-top pms-border-slate-200 d-flex align-items-center justify-content-between pms-gap-3">
      <button type="button" onclick="closeTableSettleModal()" class="px-3 py-2 rounded-3 pms-text-xs fw-bold pms-text-slate-600 pms-hover-text-slate-900 bg-white border pms-border-slate-200 pms-hover-bg-slate-100 pms-transition-colors pms-cursor-pointer">
        Cancel
      </button>
      <button type="button" onclick="confirmTableSettlement()" id="btn-confirm-settlement" class="pms-px-5 pms-py-2-5 rounded-3 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 shadow pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer">
        <i class="fa-solid fa-check"></i> Confirm Settlement &amp; Print Final Bill
      </button>
    </div>
  </div>
</div>

<!-- MODAL 3: Running KOTs Viewer Modal -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="running-kots-modal">
  <div class="bg-white w-100 pms-max-w-xl rounded-4 shadow-lg border pms-border-slate-200 overflow-hidden d-flex flex-column pms-max-h-85vh">
    <div class="pms-bg-slate-900 text-white px-4 py-3 d-flex align-items-center justify-content-between">
      <div>
        <h3 class="pms-text-sm fw-bold text-white d-flex align-items-center gap-2">
          <i class="fa-solid fa-list-check pms-text-amber-400"></i> Active KOT Tickets on Table
        </h3>
        <p class="pms-text-xs pms-text-slate-400 pms-mt-0-5" id="running-kots-modal-subtitle">
          Breakdown of individual kitchen tokens punched for this dining session.
        </p>
      </div>
      <button type="button" onclick="closeRunningKotsModal()" class="pms-w-7 pms-h-7 rounded-2 pms-bg-white-10 pms-hover-bg-white-20 text-white d-flex align-items-center justify-content-center pms-text-base pms-cursor-pointer">&times;</button>
    </div>

    <div class="p-4 overflow-y-auto pms-space-y-4" id="running-kots-modal-content">
      <!-- Dynamic KOT cards rendered here -->
    </div>

    <div class="px-4 pms-py-3-5 pms-bg-slate-50 border-top pms-border-slate-200 d-flex align-items-center justify-content-between gap-2">
      <button type="button" onclick="closeRunningKotsModal()" class="px-3 py-2 rounded-3 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-200 pms-hover-bg-slate-50 pms-cursor-pointer">
        Close
      </button>
      <div class="d-flex align-items-center gap-2">
        <button type="button" onclick="closeRunningKotsModal(); openShiftTableModal();" class="px-3 py-2 rounded-3 pms-text-xs fw-bold pms-text-blue-800 pms-bg-blue-50 pms-hover-bg-blue-100 border pms-border-blue-200 pms-cursor-pointer d-flex align-items-center pms-gap-1-5">
          <i class="fa-solid fa-arrows-split-up-and-left pms-text-blue-600"></i> Shift Table
        </button>
        <button type="button" onclick="closeRunningKotsModal(); openTableSettleModal();" class="px-3 py-2 rounded-3 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 pms-cursor-pointer d-flex align-items-center pms-gap-1-5">
          <i class="fa-solid fa-receipt"></i> Proceed to Final Settlement
        </button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: Shift / Transfer Table -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="shift-table-modal">
  <div class="bg-white w-100 pms-max-w-md rounded-4 shadow-lg border pms-border-slate-200 overflow-hidden d-flex flex-column">
    <div class="pms-bg-linear-to-r pms-from-blue-700 pms-to-indigo-700 text-white px-4 py-3 d-flex align-items-center justify-content-between">
      <div>
        <h3 class="pms-text-sm fw-bold text-white d-flex align-items-center gap-2">
          <i class="fa-solid fa-arrows-split-up-and-left pms-text-blue-200"></i> Shift Dining Table
        </h3>
        <p class="pms-text-xs pms-text-blue-100 pms-mt-0-5">
          Move active KOTs and guests to another dining table
        </p>
      </div>
      <button type="button" onclick="closeShiftTableModal()" class="pms-w-7 pms-h-7 rounded-2 pms-bg-white-10 pms-hover-bg-white-20 text-white d-flex align-items-center justify-content-center pms-text-base pms-cursor-pointer">&times;</button>
    </div>

    <div class="p-4 pms-space-y-4">
      <div class="pms-bg-blue-50-70 border pms-border-blue-200 rounded-3 pms-p-3-5 pms-space-y-1">
        <div class="pms-text-11px fw-bold pms-text-blue-800 text-uppercase pms-tracking-wide">Current Source Table:</div>
        <div class="pms-text-sm fw-bolder pms-text-blue-950 d-flex align-items-center gap-2">
          <i class="fa-solid fa-chair pms-text-blue-600"></i>
          <span id="shift-source-table-name">Table --</span>
        </div>
        <div class="pms-text-xs pms-text-blue-700" id="shift-source-table-details">-- active KOTs</div>
      </div>

      <div>
        <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
          Select Target Table to Shift To: *
        </label>
        <select id="shift-target-table-select" class="w-100 pms-h-10 pms-px-3 pms-text-xs fw-semibold rounded-3 border pms-border-slate-300 bg-white pms-focus-outline-none pms-focus-border-indigo-500">
          <!-- Populated dynamically -->
        </select>
        <p class="pms-text-11px pms-text-slate-500 mt-1">
          All active kitchen order tickets (KOTs) will be transferred to the chosen table.
        </p>
      </div>
    </div>

    <div class="px-4 pms-py-3-5 pms-bg-slate-50 border-top pms-border-slate-200 d-flex align-items-center justify-content-end gap-2">
      <button type="button" onclick="closeShiftTableModal()" class="px-3 py-2 rounded-3 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-200 pms-hover-bg-slate-50 pms-cursor-pointer">
        Cancel
      </button>
      <button type="button" id="btn-confirm-shift-table" onclick="confirmShiftTable()" class="px-3 py-2 rounded-3 pms-text-xs fw-bold text-white pms-bg-blue-600 pms-hover-bg-blue-700 shadow-sm pms-cursor-pointer d-flex align-items-center pms-gap-1-5">
        <i class="fa-solid fa-arrow-right-arrow-left"></i> Confirm Table Shift
      </button>
    </div>
  </div>
</div>

<!-- MODAL: Edit KOT Items & Quantities -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="edit-kot-modal">
  <div class="bg-white w-100 pms-max-w-lg rounded-4 shadow-lg border pms-border-slate-200 overflow-hidden d-flex flex-column pms-max-h-85vh">
    <div class="pms-bg-slate-900 text-white px-4 py-3 d-flex align-items-center justify-content-between">
      <div>
        <h3 class="pms-text-sm fw-bold text-white d-flex align-items-center gap-2">
          <i class="fa-solid fa-pen-to-square pms-text-amber-400"></i> Edit KOT Items
        </h3>
        <p class="pms-text-xs pms-text-slate-400 pms-mt-0-5" id="edit-kot-modal-subtitle">
          Adjust item quantities or remove food items from this KOT
        </p>
      </div>
      <button type="button" onclick="closeEditKotModal()" class="pms-w-7 pms-h-7 rounded-2 pms-bg-white-10 pms-hover-bg-white-20 text-white d-flex align-items-center justify-content-center pms-text-base pms-cursor-pointer">&times;</button>
    </div>

    <div class="p-4 overflow-y-auto pms-space-y-4">
      <!-- Current Items in this KOT -->
      <div>
        <label class="d-block pms-text-xs fw-bold pms-text-slate-700 mb-2">Items Ordered in this KOT:</label>
        <div id="edit-kot-items-list" class="pms-space-y-2 border pms-border-slate-200 rounded-3 pms-p-3 pms-bg-slate-50-50 pms-max-h-60 overflow-y-auto">
          <!-- Dynamic line items -->
        </div>
      </div>

      <!-- Option to add an item to this KOT -->
      <div class="border-top pms-border-slate-200 pms-pt-3">
        <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">Add Item to this KOT:</label>
        <div class="d-flex gap-2">
          <select id="edit-kot-add-item-select" class="pms-flex-1 pms-h-9 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-300 bg-white">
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
          <button type="button" onclick="addDishToEditKot()" class="pms-px-3-5 pms-h-9 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold d-flex align-items-center gap-1 pms-cursor-pointer">
            <i class="fa-solid fa-plus pms-text-10px"></i> Add
          </button>
        </div>
      </div>
    </div>

    <div class="px-4 pms-py-3-5 pms-bg-slate-50 border-top pms-border-slate-200 d-flex align-items-center justify-content-end gap-2">
      <button type="button" onclick="closeEditKotModal()" class="px-3 py-2 rounded-3 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-200 pms-hover-bg-slate-50 pms-cursor-pointer">
        Cancel
      </button>
      <button type="button" id="btn-save-edit-kot" onclick="saveEditKot()" class="px-3 py-2 rounded-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 shadow-sm pms-cursor-pointer d-flex align-items-center pms-gap-1-5">
        <i class="fa-solid fa-check"></i> Save Changes
      </button>
    </div>
  </div>
</div>

<!-- MODAL 4: Live Table Management & Status -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="table-manage-modal">
  <div class="bg-white w-100 pms-max-w-4xl rounded-4 shadow-lg border pms-border-slate-200 overflow-hidden d-flex flex-column pms-max-h-85vh">
    <div class="pms-bg-slate-50-80 px-4 py-3 border-bottom pms-border-slate-200-80 d-flex align-items-center justify-content-between">
      <div>
        <h3 class="pms-text-sm fw-bold pms-text-slate-900 d-flex align-items-center gap-2">
          <i class="fa-solid fa-chair pms-text-purple-600"></i> Live Restaurant Table Management
        </h3>
        <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5">
          Manage live table occupancy, toggle status between Booked and Available, and track dining capacity in real time.
        </p>
      </div>
      <button type="button" onclick="closeTableManageModal()" class="pms-w-7 pms-h-7 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-600 d-flex align-items-center justify-content-center pms-text-base pms-cursor-pointer pms-transition-colors">&times;</button>
    </div>

    <!-- Live Status Strip -->
    <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-4 pms-gap-3 px-4 pms-py-3-5 pms-bg-slate-50-40 border-bottom pms-border-slate-100">
      <div class="bg-white border pms-border-slate-200 rounded-3 pms-p-3 shadow-sm">
        <span class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider d-block">Total Tables</span>
        <div class="pms-text-xl fw-bold pms-text-slate-900 font-monospace pms-mt-0-5" id="tm-total-count">{{ count($allTables) }}</div>
      </div>
      <div class="pms-bg-emerald-50-60 border pms-border-emerald-200 rounded-3 pms-p-3 shadow-sm">
        <span class="pms-text-10px fw-bold pms-text-emerald-700 text-uppercase pms-tracking-wider d-block">Available</span>
        <div class="pms-text-xl fw-bold pms-text-emerald-700 font-monospace pms-mt-0-5" id="tm-available-count">{{ $allTables->where('status', 'available')->count() }}</div>
      </div>
      <div class="pms-bg-amber-50-60 border pms-border-amber-200 rounded-3 pms-p-3 shadow-sm">
        <span class="pms-text-10px fw-bold pms-text-amber-700 text-uppercase pms-tracking-wider d-block">Booked / Occupied</span>
        <div class="pms-text-xl fw-bold pms-text-amber-700 font-monospace pms-mt-0-5" id="tm-booked-count">{{ $allTables->where('status', 'booked')->count() }}</div>
      </div>
      <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-3 shadow-sm">
        <span class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider d-block">Inactive</span>
        <div class="pms-text-xl fw-bold pms-text-slate-600 font-monospace pms-mt-0-5" id="tm-inactive-count">{{ $allTables->where('status', 'inactive')->count() }}</div>
      </div>
    </div>

    <!-- Tables Table -->
    <div class="p-0 overflow-y-auto pms-flex-1">
      <table class="w-100 text-start pms-border-collapse pms-text-xs">
        <thead class="position-sticky top-0 pms-z-10">
          <tr class="pms-bg-slate-50 pms-text-slate-500 text-uppercase pms-tracking-wider pms-text-11px fw-bold border-bottom pms-border-slate-200">
            <th class="px-3 pms-py-3">Table Number</th>
            <th class="px-3 pms-py-3">Table Name / Area</th>
            <th class="px-3 pms-py-3">Current Status</th>
            <th class="px-3 pms-py-3 text-end">Quick Status Change</th>
          </tr>
        </thead>
        <tbody id="pos-table-manage-tbody" class="pms-divide-y pms-divide-slate-100">
          @forelse($allTables as $t)
            <tr data-table-id="{{ $t->id }}" class="pms-hover-bg-slate-50-80 pms-transition-colors">
              <td class="px-3 pms-py-3 fw-bold pms-text-slate-900 d-flex align-items-center gap-2">
                <i class="fa-solid fa-chair pms-text-xs {{ $t->status === 'available' ? 'pms-text-emerald-500' : ($t->status === 'booked' ? 'pms-text-amber-500' : 'pms-text-slate-400') }}"></i>
                {{ $t->table_number }}
              </td>
              <td class="px-3 pms-py-3 pms-text-slate-700 fw-medium">
                {{ $t->table_name }}
              </td>
              <td class="px-3 pms-py-3" id="tm-badge-td-{{ $t->id }}">
                @if($t->status === 'available')
                  <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">
                    <span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-emerald-500"></span> Available
                  </span>
                @elseif($t->status === 'booked')
                  <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200">
                    <span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-amber-500"></span> Booked
                  </span>
                @else
                  <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-slate-100 pms-text-slate-600 border pms-border-slate-200">
                    <span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-slate-400"></span> Inactive
                  </span>
                @endif
              </td>
              <td class="px-3 pms-py-3 text-end" id="tm-action-td-{{ $t->id }}">
                <div class="d-inline-flex align-items-center gap-2">
                  <select class="pms-h-8 pms-text-xs fw-semibold rounded-2 border pms-border-slate-200 bg-white px-2 py-1 pms-text-slate-700 pms-focus-outline-none pms-focus-border-indigo-500 pms-cursor-pointer" onchange="updateLiveTableStatus({{ $t->id }}, this.value)">
                    <option value="available" {{ $t->status === 'available' ? 'selected' : '' }}>Available (Free)</option>
                    <option value="booked" {{ $t->status === 'booked' ? 'selected' : '' }}>Booked</option>
                    <option value="inactive" {{ $t->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                  </select>
                  @if($t->status === 'booked')
                    <button type="button" class="d-inline-flex align-items-center gap-1 pms-h-8 pms-px-2-5 pms-text-xs fw-bold pms-text-emerald-700 pms-bg-emerald-50 pms-hover-bg-emerald-100 border pms-border-emerald-200 rounded-2 pms-transition-colors pms-cursor-pointer" onclick="updateLiveTableStatus({{ $t->id }}, 'available')">
                      <i class="fa-solid fa-check pms-text-10px"></i> Free Table
                    </button>
                  @elseif($t->status === 'available')
                    <button type="button" class="d-inline-flex align-items-center gap-1 pms-h-8 pms-px-2-5 pms-text-xs fw-bold pms-text-amber-700 pms-bg-amber-50 pms-hover-bg-amber-100 border pms-border-amber-200 rounded-2 pms-transition-colors pms-cursor-pointer" onclick="updateLiveTableStatus({{ $t->id }}, 'booked')">
                      <i class="fa-solid fa-chair pms-text-10px"></i> Mark Booked
                    </button>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="4" class="text-center pms-text-slate-400 pms-py-8">No tables found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="px-4 pms-py-3-5 pms-bg-slate-50-80 border-top pms-border-slate-200-80 d-flex align-items-center justify-content-between">
      <a href="{{ route('admin.utilities.frontoffice.table-manage.index') }}" target="_blank" class="d-inline-flex align-items-center pms-gap-1-5 pms-text-xs fw-bold pms-text-indigo-600 pms-hover-text-indigo-800 pms-transition-colors">
        <i class="fa-solid fa-gear"></i> Open Full Admin Table Master
      </a>
      <button type="button" class="d-inline-flex align-items-center pms-h-9 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" onclick="closeTableManageModal()">Close</button>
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
  let selectedTakeawayKey = null;
  let activeSessionMode = 'table';

  // Active table, room & takeaway sessions data provided from backend
  let tableSessions = @json($tableSessions ?? []);
  let roomSessions = @json($roomSessions ?? []);
  let takeawaySessions = @json($takeawaySessions ?? []);
  let unsettledBills = @json($unsettledBills ?? []);
  let activeUnsettledFilter = 'all';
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
    if (val) {
      selectedTakeawayKey = null;
    }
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
    const takeawayNoteBox = document.getElementById('pos-takeaway-note-box');

    if (folioBox) folioBox.style.display = 'block';

    if (selectedTableId) {
      // Case 3: Table Dine-in (with or without Room Guest)
      currentOrderType = 'Table Dine-in';
      if (billingOpts) billingOpts.style.display = 'none';
      if (tableKotNote) tableKotNote.style.display = 'block';
      if (takeawayNoteBox) takeawayNoteBox.style.display = 'none';
    } else if (roomId) {
      // Case 2: Room Guest selected (no Table) -> Room Dining (Room Attach ONLY)
      currentOrderType = 'Room Dining';
      if (tableKotNote) tableKotNote.style.display = 'none';
      if (takeawayNoteBox) takeawayNoteBox.style.display = 'none';
      if (billingOpts) billingOpts.style.display = 'block';
      if (billFolio) billFolio.style.display = 'block';
      if (billCash) billCash.style.display = 'none';
      if (billDigital) billDigital.style.display = 'none';
      setBillingType('Charged to Room Folio');
    } else {
      // Case 1: No Room & No Table -> Takeaway (KOT -> Bill -> Settle workflow)
      currentOrderType = 'Takeaway';
      if (tableKotNote) tableKotNote.style.display = 'none';
      if (takeawayNoteBox) takeawayNoteBox.style.display = 'block';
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
        box.classList.remove('d-none');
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
        document.getElementById('pos-privilege-box')?.classList.remove('d-none');
        const pBox = document.getElementById('pos-privilege-box');
        if (pBox) pBox.style.display = 'block';
        renderCart();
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
          privBox.classList.remove('d-none');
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
      if (title) title.innerHTML = '<span class="d-flex align-items-center pms-gap-1-5 text-nowrap"><i class="fa-solid fa-bed pms-text-indigo-600"></i> Guest Room (Optional)</span>';
      if (badge) {
        badge.textContent = sess ? 'Active Session Room' : 'Optional';
        badge.className = 'pms-text-10px pms-bg-indigo-100 pms-text-indigo-800 px-2 pms-py-0-5 rounded-pill fw-bold';
      }
      if (note) {
        if (roomId && roomNo) {
          note.innerHTML = `<span class="pms-text-emerald-800 fw-semibold pms-text-xs d-flex align-items-center pms-gap-1-5"><i class="fa-solid fa-circle-check pms-text-emerald-600"></i> Linked to <strong>Room ${roomNo} (${guestName})</strong>. Multiple KOTs can be placed. Single bill will be settled at conclusion.</span>`;
        } else {
          note.innerHTML = `<span class="pms-text-slate-500 fw-medium pms-text-xs d-flex align-items-center pms-gap-1-5"><i class="fa-solid fa-circle-info pms-text-indigo-500"></i> Optional: Select a guest room to tag dining KOTs to their stay.</span>`;
        }
      }
      return;
    }

    if (currentOrderType === 'Takeaway') {
      const twSess = selectedTakeawayKey ? takeawaySessions[selectedTakeawayKey] : null;
      const twKotSeq = twSess ? (twSess.kots_count + 1) : 1;

      if (cart.length > 0) {
        if (btnIcon) btnIcon.className = 'fa-solid fa-kitchen-set';
        if (btnLabel) btnLabel.textContent = `Send KOT #${twKotSeq} to Kitchen (${cart.length} item${cart.length > 1 ? 's' : ''})`;
      } else if (twSess) {
        if (btnIcon) btnIcon.className = 'fa-solid fa-receipt';
        if (btnLabel) btnLabel.textContent = `Settle Takeaway Bill (${twSess.kots_count} KOT${twSess.kots_count > 1 ? 's' : ''} • ₹${Math.round(Number(twSess.total_amount || 0)).toLocaleString('en-IN')})`;
      } else {
        if (btnIcon) btnIcon.className = 'fa-solid fa-kitchen-set';
        if (btnLabel) btnLabel.textContent = `Send KOT #1 to Kitchen`;
      }

      if (box) box.style.display = 'block';
      if (title) title.innerHTML = '<span class="d-flex align-items-center pms-gap-1-5 text-nowrap"><i class="fa-solid fa-bed pms-text-indigo-600"></i> Guest Room (Optional)</span>';
      if (badge) {
        badge.textContent = twSess ? `${twSess.kots_count} KOTs Active` : 'Optional';
        badge.className = 'pms-text-10px pms-bg-emerald-100 pms-text-emerald-800 px-2 pms-py-0-5 rounded-pill fw-bold';
      }
      if (note) {
        note.innerHTML = `<span class="pms-text-amber-700 fw-semibold pms-text-xs d-flex align-items-center pms-gap-1-5"><i class="fa-solid fa-bag-shopping pms-text-amber-600"></i> Takeaway Flow: Send KOT &rarr; Generate Bill &rarr; Settle via Cash or UPI/Card.</span>`;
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
      if (title) title.innerHTML = '<span class="d-flex align-items-center pms-gap-1-5"><i class="fa-solid fa-door-open pms-text-emerald-600"></i> Select Room to Charge Folio: *</span>';
      if (badge) {
        if (hasFoodAdv) {
          badge.textContent = `Food Advance (₹${foodAdvTotal.toLocaleString()})`;
          badge.className = 'pms-text-10px pms-bg-emerald-200 pms-text-emerald-900 px-2 pms-py-0-5 rounded-pill fw-bold border pms-border-emerald-300';
        } else {
          badge.textContent = rmSess ? `${rmSess.kots_count} KOTs Active` : 'Room Folio Ledger';
          badge.className = 'pms-text-10px pms-bg-emerald-100 pms-text-emerald-800 px-2 pms-py-0-5 rounded-pill fw-bold';
        }
      }

      if (note) {
        if (roomId && roomNo) {
          note.innerHTML = '';
        } else {
          note.innerHTML = `<span class="pms-text-rose-600 fw-semibold pms-text-xs d-flex align-items-center pms-gap-1-5"><i class="fa-solid fa-circle-exclamation"></i> Please select a Room (from Rooms tab or dropdown) to punch KOTs.</span>`;
        }
      }
    } else {
      // Cash or UPI
      const isCash = (currentBillingType === 'Cash Paid');
      const modeName = isCash ? 'Cash' : 'UPI / Card';
      if (note) {
        if (roomId && roomNo) {
          note.innerHTML = `<span class="pms-text-emerald-800 fw-semibold pms-text-xs d-flex align-items-center pms-gap-1-5"><i class="fa-solid fa-circle-check pms-text-emerald-600"></i> Room ${roomNo} (${guestName}) • Settlement via ${modeName} when generating bill.</span>`;
        } else {
          note.innerHTML = `<span class="pms-text-slate-500 pms-text-11px"><i class="fa-solid fa-circle-info"></i> Select a Room to punch KOTs and settle via ${modeName}.</span>`;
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
        syncRightTabsAndGrids();
      }, 50);
    } else {
      syncIndirectOrderMode();
      switchRightView('tables');
      syncRightTabsAndGrids();
    }
  });

  // 1. Order Type Switching
  function selectOrderType(type) {
    currentOrderType = type;
    document.querySelectorAll('.pos-order-type-btn').forEach(b => {
      b.className = 'pos-order-type-btn pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-semibold pms-text-slate-600 pms-hover-text-slate-900 pms-transition-all pms-cursor-pointer';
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
      if (btn) btn.className = 'pos-order-type-btn pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-transition-all bg-white pms-text-emerald-700 shadow-sm pms-cursor-pointer';
      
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
      if (btn) btn.className = 'pos-order-type-btn pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-transition-all bg-white pms-text-emerald-700 shadow-sm pms-cursor-pointer';
      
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
      if (btn) btn.className = 'pos-order-type-btn pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-transition-all bg-white pms-text-emerald-700 shadow-sm pms-cursor-pointer';
      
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
      p.className = 'billing-pill pms-px-3 py-2 rounded-3 pms-text-xs fw-semibold pms-text-slate-600 text-center pms-cursor-pointer pms-transition-all border pms-border-slate-200 bg-white pms-hover-bg-slate-50';
    });
    
    const activePillClass = 'billing-pill active pms-px-3 py-2 rounded-3 pms-text-xs fw-bold text-center pms-cursor-pointer pms-transition-all border pms-border-emerald-300 pms-bg-emerald-50 pms-text-emerald-700 shadow-sm';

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
  function onTablePillClick(tableId, autoSwitch = false) {
    selectedTakeawayKey = null;
    if (currentOrderType === 'Room Dining') {
      selectOrderType('Table Dine-in');
    }
    selectedTableId = tableId;

    // Sync hidden & visible table dropdowns
    ['pos-table-select', 'pos-kb-table-select'].forEach(selId => {
      const sel = document.getElementById(selId);
      if (sel) {
        sel.value = tableId || '';
        if (typeof $ !== 'undefined') {
          $(sel).val(tableId || '').trigger('change.select2Sync');
        }
      }
    });

    highlightSelectedTablePill();
    syncIndirectOrderMode();

    if (autoSwitch) {
      switchRightView('menu');
    } else {
      // Keyboard-first mode: keep visual table map visible and focus Code entry immediately
      setTimeout(() => {
        const codeInp = document.getElementById('pos-kb-code');
        if (codeInp) codeInp.focus();
      }, 40);
    }
  }

  function onTableCardClick(tableId, openMenu = false) {
    const tblObj = allTablesData.find(t => t.id == tableId);
    if (tblObj && tblObj.status === 'inactive') return;
    onTablePillClick(tableId, !!openMenu);
  }

  function onKbTableSelectChange(val) {
    const tId = val ? parseInt(val, 10) : null;
    if (!tId) {
      selectedTableId = null;
      const hiddenSel = document.getElementById('pos-table-select');
      if (hiddenSel) hiddenSel.value = '';
      highlightSelectedTablePill();
      syncIndirectOrderMode();
      return;
    }
    onTablePillClick(tId, false);
  }

  function onTableSelectDropdownChange(val) {
    selectedTableId = val ? parseInt(val, 10) : null;
    const kbSel = document.getElementById('pos-kb-table-select');
    if (kbSel) kbSel.value = selectedTableId || '';
    highlightSelectedTablePill();
    syncIndirectOrderMode();
  }

  function switchRightView(view, focusFirst = false) {
    const tablesView = document.getElementById('pos-right-tables-view');
    const roomsView = document.getElementById('pos-right-rooms-view');
    const menuView = document.getElementById('pos-right-menu-view');
    const takeawayView = document.getElementById('pos-right-takeaway-view');
    const unsettledView = document.getElementById('pos-right-unsettled-view');
    const tabTables = document.getElementById('pos-tab-tables');
    const tabRooms = document.getElementById('pos-tab-rooms');
    const tabMenu = document.getElementById('pos-tab-menu');
    const tabTakeaway = document.getElementById('pos-tab-takeaway');
    const tabUnsettled = document.getElementById('pos-tab-unsettled');
    const searchWrapper = document.getElementById('menu-search-wrapper');
    const tableFilterPills = document.getElementById('table-filter-pills');
    const unsettledFilterPills = document.getElementById('unsettled-filter-pills');

    const inactiveTabClass = 'pms-px-3 pms-py-1-5 rounded-1 pms-text-xs fw-semibold pms-text-slate-600 pms-hover-text-slate-900 pms-transition-all pms-cursor-pointer d-flex align-items-center pms-gap-1-5';
    const activeTabClass = 'pms-px-3 pms-py-1-5 rounded-1 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer d-flex align-items-center pms-gap-1-5 bg-white pms-text-emerald-700 shadow-sm';

    if (tablesView) tablesView.style.display = (view === 'tables') ? 'flex' : 'none';
    if (roomsView) roomsView.style.display = (view === 'rooms') ? 'block' : 'none';
    if (menuView) menuView.style.display = (view === 'menu') ? 'block' : 'none';
    if (takeawayView) takeawayView.style.display = (view === 'takeaway') ? 'block' : 'none';
    if (unsettledView) unsettledView.style.display = (view === 'unsettled') ? 'block' : 'none';

    if (tabTables) tabTables.className = (view === 'tables') ? activeTabClass : inactiveTabClass;
    if (tabRooms) tabRooms.className = (view === 'rooms') ? activeTabClass : inactiveTabClass;
    if (tabMenu) tabMenu.className = (view === 'menu') ? activeTabClass : inactiveTabClass;
    if (tabTakeaway) tabTakeaway.className = (view === 'takeaway') ? activeTabClass : inactiveTabClass;
    if (tabUnsettled) tabUnsettled.className = (view === 'unsettled') ? activeTabClass : inactiveTabClass;

    if (searchWrapper) searchWrapper.style.display = (view === 'menu') ? 'block' : 'none';
    if (tableFilterPills) tableFilterPills.style.display = (view === 'tables') ? 'flex' : 'none';
    if (unsettledFilterPills) {
      unsettledFilterPills.style.display = (view === 'unsettled') ? 'flex' : 'none';
    }

    if (view === 'takeaway') renderTakeawaySessionsGrid();
    if (view === 'unsettled') renderUnsettledBillsGrid();

    updateActiveTableIndicator();

    if (focusFirst) {
      setTimeout(() => {
        if (view === 'tables') {
          const activeOrFirst = document.getElementById('tbl-card-' + selectedTableId) || document.querySelector('#pos-tables-grid .pos-floor-tile[tabindex="0"]');
          if (activeOrFirst) activeOrFirst.focus();
        } else if (view === 'menu') {
          const itemInp = document.getElementById('pos-quick-food-search') || document.getElementById('menu-search-input');
          if (itemInp) itemInp.focus();
        } else if (view === 'rooms') {
          const firstRoom = document.querySelector('#rooms-chooser-grid .room-grid-card');
          if (firstRoom) firstRoom.focus();
        }
      }, 40);
    }
  }

  function startNewTakeawayOrder() {
    selectedTableId = null;
    selectedTakeawayKey = null;
    const kbTblSel = document.getElementById('pos-kb-table-select');
    if (kbTblSel) kbTblSel.value = '';
    const hiddenTblSel = document.getElementById('pos-table-select');
    if (hiddenTblSel) hiddenTblSel.value = '';
    if (typeof syncRoomSelectors === 'function') syncRoomSelectors('');
    const noteInp = document.getElementById('pos-takeaway-note');
    if (noteInp) noteInp.value = '';
    highlightSelectedTablePill();
    syncIndirectOrderMode();
    syncRightTabsAndGrids();
    setTimeout(() => {
      if (noteInp) noteInp.focus();
      else document.getElementById('pos-kb-code')?.focus();
    }, 40);
  }

  function onTakeawayNoteInput(val) {
    if (selectedTakeawayKey && takeawaySessions[selectedTakeawayKey]) {
      takeawaySessions[selectedTakeawayKey].takeaway_note = val.trim();
    }
  }

  function onTakeawayCardClick(sessionKey, openMenu = true) {
    const sess = takeawaySessions[sessionKey];
    if (!sess) return;
    selectedTableId = null;
    selectedTakeawayKey = sessionKey;
    const kbTblSel = document.getElementById('pos-kb-table-select');
    if (kbTblSel) kbTblSel.value = '';
    const hiddenTblSel = document.getElementById('pos-table-select');
    if (hiddenTblSel) hiddenTblSel.value = '';
    if (typeof syncRoomSelectors === 'function') syncRoomSelectors('');
    const noteInp = document.getElementById('pos-takeaway-note');
    if (noteInp) noteInp.value = sess.takeaway_note || '';

    highlightSelectedTablePill();
    syncIndirectOrderMode();
    syncRightTabsAndGrids();
    if (openMenu) {
      switchRightView('menu');
      setTimeout(() => document.getElementById('pos-kb-code')?.focus(), 40);
    }
  }

  function onUnsettledBillClick(mode, targetId, openSettleDirectly = false) {
    if (mode === 'table') {
      onTablePillClick(parseInt(targetId, 10), !openSettleDirectly);
      if (openSettleDirectly) {
        setTimeout(() => openTableSettleModal(), 50);
      }
    } else if (mode === 'room') {
      onRoomCardClick(targetId);
      if (openSettleDirectly) {
        setTimeout(() => openRoomSettleModal(), 50);
      }
    } else if (mode === 'takeaway') {
      onTakeawayCardClick(targetId, !openSettleDirectly);
      if (openSettleDirectly) {
        setTimeout(() => openTakeawaySettleModal(), 50);
      }
    }
  }

  function filterUnsettledBills(filter, btn) {
    activeUnsettledFilter = filter || 'all';
    document.querySelectorAll('.unsettled-filter-btn').forEach(b => {
      b.className = 'unsettled-filter-btn px-2 py-1 rounded-1 pms-text-10-5px fw-bold pms-bg-slate-100 pms-text-slate-600 pms-hover-bg-slate-200 pms-cursor-pointer';
    });
    if (btn) {
      btn.className = 'unsettled-filter-btn px-2 py-1 rounded-1 pms-text-10-5px fw-bold pms-bg-slate-800 text-white pms-cursor-pointer';
    }
    renderUnsettledBillsGrid();
  }

  function computeLocalUnsettledList() {
    if (Array.isArray(unsettledBills) && unsettledBills.length > 0) {
      return unsettledBills;
    }
    const list = [];
    Object.values(tableSessions || {}).forEach(s => {
      const qty = (s.raw_items || []).reduce((acc, it) => acc + (parseInt(it.quantity, 10) || 1), 0);
      list.push({
        mode: 'table',
        target_id: String(s.table_id),
        title: `${s.table_number || 'Table'}${s.table_name ? ' (' + s.table_name + ')' : ''}`,
        subtitle: s.room_number ? `Room ${s.room_number} • ${s.customer_name || 'Guest'}` : (s.customer_name || 'Walk-in Guest'),
        is_billed: !!s.is_billed,
        bill_number: s.generated_bill_number || null,
        kots_count: Number(s.kots_count || 0),
        items_count: qty,
        total_amount: Number(s.total_amount || 0),
        elapsed_hm: s.elapsed_hm || '0:00',
        first_kot_at: s.first_kot_at || '',
      });
    });
    Object.values(roomSessions || {}).forEach(s => {
      const qty = (s.raw_items || []).reduce((acc, it) => acc + (parseInt(it.quantity, 10) || 1), 0);
      list.push({
        mode: 'room',
        target_id: String(s.room_id),
        title: `Room ${s.room_number || s.room_id}`,
        subtitle: s.customer_name || 'In-House Guest',
        is_billed: !!s.is_billed,
        bill_number: s.generated_bill_number || null,
        kots_count: Number(s.kots_count || 0),
        items_count: qty,
        total_amount: Number(s.total_amount || 0),
        elapsed_hm: s.elapsed_hm || '',
        first_kot_at: s.first_kot_at || '',
      });
    });
    Object.values(takeawaySessions || {}).forEach(s => {
      const qty = (s.raw_items || []).reduce((acc, it) => acc + (parseInt(it.quantity, 10) || 1), 0);
      list.push({
        mode: 'takeaway',
        target_id: String(s.session_key),
        title: s.display_label || `Takeaway #${s.session_key}`,
        subtitle: s.takeaway_note ? `Note: ${s.takeaway_note}` : (s.customer_name || 'Takeaway Guest'),
        is_billed: !!s.is_billed,
        bill_number: s.generated_bill_number || null,
        kots_count: Number(s.kots_count || 0),
        items_count: qty,
        total_amount: Number(s.total_amount || 0),
        elapsed_hm: s.elapsed_hm || '0:00',
        first_kot_at: s.first_kot_at || '',
      });
    });
    return list;
  }

  function renderTakeawaySessionsGrid() {
    const grid = document.getElementById('takeaway-sessions-grid');
    const countBadge = document.getElementById('right-tab-takeaway-count');
    const sessionsArr = Object.values(takeawaySessions || {});
    if (countBadge) countBadge.textContent = sessionsArr.length;
    if (!grid) return;

    if (sessionsArr.length === 0) {
      grid.innerHTML = `
        <div class="pms-col-span-full pms-py-10 text-center pms-text-slate-500 pms-bg-orange-50-40 rounded-3 border pms-border-dashed pms-border-orange-300">
          <i class="fa-solid fa-bag-shopping pms-text-3xl mb-2 d-block pms-text-orange-400"></i>
          <div class="pms-text-xs fw-bold pms-text-slate-700">No active Takeaway / Walk-in KOT sessions right now.</div>
          <div class="pms-text-11px pms-text-slate-500 pms-mt-0-5">Select Takeaway / Walk-in on the left, add items, and send KOT #1 to Kitchen.</div>
        </div>
      `;
      return;
    }

    grid.innerHTML = sessionsArr.map(s => {
      const isSelected = (selectedTakeawayKey && String(selectedTakeawayKey) === String(s.session_key));
      const amt = Math.round(Number(s.total_amount || 0)).toLocaleString('en-IN');
      const statusText = (s.is_billed && s.generated_bill_number)
        ? `BILL ${escapeHtml(s.generated_bill_number)}`
        : `${s.kots_count} KOT${s.kots_count > 1 ? 's' : ''}`;
      const badgeCls = s.is_billed ? 'pms-bg-rose-600 text-white' : 'pms-bg-orange-600 text-white';
      const ringCls = isSelected ? 'pms-ring-2 pms-ring-indigo-600 pms-border-indigo-600 pms-bg-indigo-50-60' : 'pms-border-orange-300 pms-bg-orange-50-50 pms-hover-border-orange-500';
      return `
        <div onclick="onTakeawayCardClick('${escapeHtml(s.session_key)}')"
             class="pms-p-3 rounded-3 border border-2 text-start pms-transition-all pms-cursor-pointer shadow-sm pms-hover-shadow-md d-flex flex-column justify-content-between gap-2 ${ringCls}">
          <div>
            <div class="d-flex align-items-center justify-content-between pms-gap-1-5">
              <span class="pms-text-xs fw-bolder pms-text-slate-900 text-truncate">${escapeHtml(s.display_label || 'Takeaway')}</span>
              <span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9-5px fw-bold flex-shrink-0 ${badgeCls}">${statusText}</span>
            </div>
            ${s.takeaway_note ? `<div class="pms-text-11px fw-bold pms-text-amber-800 mt-1 text-truncate"><i class="fa-solid fa-note-sticky me-1"></i>${escapeHtml(s.takeaway_note)}</div>` : ''}
            <div class="pms-text-10-5px pms-text-slate-500 mt-1">${s.elapsed_hm ? `Time: ${escapeHtml(s.elapsed_hm)}` : ''}</div>
          </div>
          <div class="pt-2 border-top pms-border-orange-200-80 d-flex align-items-center justify-content-between gap-2">
            <span class="font-monospace pms-text-sm fw-bolder pms-text-slate-900">₹${amt}</span>
            <div class="d-flex align-items-center gap-1">
              <button type="button" onclick="event.stopPropagation(); onTakeawayCardClick('${escapeHtml(s.session_key)}', true)" class="px-2 py-1 rounded-1 pms-text-10px fw-bold bg-white pms-hover-bg-orange-100 pms-text-orange-800 border pms-border-orange-300 pms-cursor-pointer">
                + Add KOT
              </button>
              <button type="button" onclick="event.stopPropagation(); onUnsettledBillClick('takeaway', '${escapeHtml(s.session_key)}', true)" class="px-2 py-1 rounded-1 pms-text-10px fw-bold pms-bg-emerald-600 pms-hover-bg-emerald-700 text-white pms-cursor-pointer">
                Settle
              </button>
            </div>
          </div>
        </div>
      `;
    }).join('');
  }

  function renderUnsettledBillsGrid() {
    const grid = document.getElementById('unsettled-bills-grid');
    const countBadge = document.getElementById('right-tab-unsettled-count');
    const summaryBadge = document.getElementById('unsettled-summary-badge');
    const allItems = computeLocalUnsettledList();
    if (countBadge) countBadge.textContent = allItems.length;

    const filtered = allItems.filter(it => {
      if (activeUnsettledFilter === 'billed') return it.is_billed;
      if (activeUnsettledFilter === 'kot') return !it.is_billed;
      return true;
    });

    if (summaryBadge) {
      summaryBadge.textContent = `${filtered.length} Unsettled${activeUnsettledFilter === 'all' ? '' : ' (Filtered)'}`;
    }
    if (!grid) return;

    if (filtered.length === 0) {
      grid.innerHTML = `
        <div class="pms-col-span-full pms-py-10 text-center pms-text-slate-500 pms-bg-slate-50 rounded-3 border pms-border-dashed pms-border-slate-300">
          <i class="fa-solid fa-circle-check pms-text-3xl mb-2 d-block pms-text-emerald-500"></i>
          <div class="pms-text-xs fw-bold pms-text-slate-700">No unsettled bills or pending KOTs found.</div>
          <div class="pms-text-11px pms-text-slate-500 pms-mt-0-5">All Table, Room &amp; Takeaway orders are settled.</div>
        </div>
      `;
      return;
    }

    grid.innerHTML = filtered.map(it => {
      const amt = Math.round(Number(it.total_amount || 0)).toLocaleString('en-IN');
      const modeBadge = it.mode === 'table'
        ? '<span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9-5px fw-bolder pms-bg-blue-100 pms-text-blue-800 border pms-border-blue-200"><i class="fa-solid fa-chair pms-mr-0-5"></i> Table</span>'
        : (it.mode === 'room'
          ? '<span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9-5px fw-bolder pms-bg-indigo-100 pms-text-indigo-800 border pms-border-indigo-200"><i class="fa-solid fa-bed pms-mr-0-5"></i> Room</span>'
          : '<span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9-5px fw-bolder pms-bg-orange-100 pms-text-orange-800 border pms-border-orange-200"><i class="fa-solid fa-bag-shopping pms-mr-0-5"></i> Takeaway</span>');

      const billBadge = it.is_billed && it.bill_number
        ? `<span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9-5px fw-bolder pms-bg-rose-600 text-white">BILL ${escapeHtml(it.bill_number)} • Unsettled</span>`
        : `<span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9-5px fw-bolder pms-bg-amber-100 pms-text-amber-900 border pms-border-amber-300">${it.kots_count} KOT${it.kots_count > 1 ? 's' : ''} Running</span>`;

      const borderCls = it.is_billed ? 'pms-border-rose-300 pms-bg-rose-50-40 pms-hover-border-rose-500' : 'pms-border-amber-300 pms-bg-amber-50-40 pms-hover-border-amber-500';

      return `
        <div onclick="onUnsettledBillClick('${escapeHtml(it.mode)}', '${escapeHtml(it.target_id)}', false)"
             class="pms-p-3 rounded-3 border border-2 text-start pms-transition-all pms-cursor-pointer shadow-sm pms-hover-shadow-md d-flex flex-column justify-content-between gap-2 ${borderCls}">
          <div>
            <div class="d-flex align-items-center justify-content-between pms-gap-1-5 flex-wrap">
              ${modeBadge}
              ${billBadge}
            </div>
            <div class="pms-text-xs fw-bolder pms-text-slate-900 pms-mt-1-5 text-truncate">${escapeHtml(it.title)}</div>
            <div class="pms-text-11px fw-semibold pms-text-slate-600 text-truncate pms-mt-0-5">${escapeHtml(it.subtitle || '')}</div>
          </div>
          <div class="pt-2 border-top pms-border-slate-200-80 d-flex align-items-center justify-content-between gap-2">
            <div>
              <span class="font-monospace pms-text-sm fw-bolder pms-text-slate-900">₹${amt}</span>
              <span class="pms-text-10px fw-bold pms-text-slate-500 ms-1">(${it.items_count} items)</span>
            </div>
            <div class="d-flex align-items-center gap-1">
              <button type="button" onclick="event.stopPropagation(); onUnsettledBillClick('${escapeHtml(it.mode)}', '${escapeHtml(it.target_id)}', false)" class="px-2 py-1 rounded-1 pms-text-10px fw-bold bg-white pms-hover-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-300 pms-cursor-pointer">
                + Add KOT
              </button>
              <button type="button" onclick="event.stopPropagation(); onUnsettledBillClick('${escapeHtml(it.mode)}', '${escapeHtml(it.target_id)}', true)" class="pms-px-2-5 py-1 rounded-1 pms-text-10px fw-bold pms-bg-emerald-600 pms-hover-bg-emerald-700 text-white pms-cursor-pointer">
                Settle
              </button>
            </div>
          </div>
        </div>
      `;
    }).join('');
  }

  function syncRightTabsAndGrids() {
    renderTakeawaySessionsGrid();
    renderUnsettledBillsGrid();
  }

  function onRoomCardClick(roomId) {
    const rid = String(roomId);
    selectedRoomId = rid;
    selectedTableId = null;
    selectedTakeawayKey = null;

    if (currentOrderType !== 'Room Dining') {
      currentOrderType = 'Room Dining';
      document.querySelectorAll('.pos-order-type-btn').forEach(b => {
        b.className = 'pos-order-type-btn pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-semibold pms-text-slate-600 pms-hover-text-slate-900 pms-transition-all pms-cursor-pointer';
      });
      const btn = document.getElementById('type-room');
      if (btn) btn.className = 'pos-order-type-btn pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-transition-all bg-white pms-text-emerald-700 shadow-sm pms-cursor-pointer';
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
        pill.className = `room-status-pill flex-shrink-0 pms-px-1-5 pms-py-0-5 rounded-pill pms-text-9px fw-bold ${hasKots ? 'pms-bg-amber-200 pms-text-amber-900' : 'pms-bg-indigo-100 pms-text-indigo-800'}`;
      }

      const ringClass = isSelected ? ' ring-2 ring-indigo-500 ring-offset-1' : '';
      card.className = `room-grid-card group position-relative d-flex flex-column justify-content-between pms-p-3-5 rounded-4 border border-2 text-start pms-transition-all pms-cursor-pointer shadow-sm pms-hover-shadow-md ${hasKots ? 'pms-bg-amber-50-80 pms-border-amber-300 pms-hover-border-amber-500' : 'pms-bg-indigo-50-40 pms-border-indigo-200 pms-hover-border-indigo-400'}${ringClass}`;
    });
  }

  function filterTableGrid(filter, btn) {
    document.querySelectorAll('.table-filter-btn').forEach(b => {
      b.className = 'table-filter-btn pms-px-2-5 py-1 rounded-2 pms-text-11px fw-bold pms-bg-slate-100 pms-text-slate-600 pms-hover-bg-slate-200 pms-transition-colors pms-cursor-pointer';
    });
    if (btn) {
      btn.className = 'table-filter-btn pms-px-2-5 py-1 rounded-2 pms-text-11px fw-bold pms-bg-slate-900 text-white shadow-sm pms-transition-colors pms-cursor-pointer';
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
          <div class="d-flex align-items-center justify-content-between pms-p-2-5 rounded-3 border pms-border-emerald-200 pms-bg-emerald-50-70">
            <div class="d-flex align-items-center gap-2">
              <div class="pms-w-8 pms-h-8 rounded-2 pms-bg-emerald-600 text-white d-flex align-items-center justify-content-center pms-text-sm flex-shrink-0">
                <i class="fa-solid fa-bell-concierge"></i>
              </div>
              <div>
                <div class="pms-text-xs fw-bolder pms-text-slate-900">In-Room Dining POS</div>
                <div class="pms-text-10px pms-text-emerald-700 fw-semibold">Billed to Checked-in Guest Room Folio</div>
              </div>
            </div>
            <span class="pms-text-10px fw-bold pms-bg-emerald-200 pms-text-emerald-900 px-2 pms-py-0-5 rounded-pill">Room Mode</span>
          </div>
        `;
      }
      if (breadcrumbName) breadcrumbName.textContent = 'In-Room Dining: Direct Folio / Cash Billing';
      if (breadcrumbStatus) breadcrumbStatus.textContent = 'Select dishes below to add to room bill';
      return;
    }

    if (currentOrderType === 'Takeaway') {
      const twSess = selectedTakeawayKey ? takeawaySessions[selectedTakeawayKey] : null;
      const newTwBtn = document.getElementById('btn-new-takeaway-session');
      if (newTwBtn) {
        if (twSess) newTwBtn.classList.remove('d-none');
        else newTwBtn.classList.add('d-none');
      }
      if (leftInd) {
        leftInd.innerHTML = `
          <div class="d-flex align-items-center justify-content-between pms-p-2-5 rounded-3 border pms-border-amber-200 pms-bg-amber-50-70 pms-cursor-pointer" onclick="switchRightView('takeaway')">
            <div class="d-flex align-items-center gap-2 pms-min-w-0">
              <div class="pms-w-8 pms-h-8 rounded-2 pms-bg-amber-500 text-white d-flex align-items-center justify-content-center pms-text-sm flex-shrink-0">
                <i class="fa-solid fa-bag-shopping"></i>
              </div>
              <div class="text-truncate">
                <div class="pms-text-xs fw-bolder pms-text-slate-900 text-truncate">${twSess ? escapeHtml(twSess.display_label || 'Takeaway Order') : 'New Takeaway / Walk-in'}</div>
                <div class="pms-text-10px pms-text-amber-800 fw-semibold text-truncate">${twSess ? `${twSess.kots_count} KOT${twSess.kots_count > 1 ? 's' : ''} • ₹${Math.round(Number(twSess.total_amount || 0)).toLocaleString('en-IN')}` : 'KOT &rarr; Bill &rarr; Settle • Counter Pickup'}</div>
              </div>
            </div>
            <button type="button" class="flex-shrink-0 px-2 py-1 pms-text-10px fw-bold pms-text-amber-800 bg-white rounded-2 border pms-border-amber-300">
              All Takeaway
            </button>
          </div>
        `;
      }
      if (breadcrumbName) breadcrumbName.textContent = twSess ? `${twSess.display_label} (${twSess.kots_count} KOTs)` : 'New Takeaway / Walk-in Order';
      if (breadcrumbStatus) breadcrumbStatus.textContent = 'Add dishes below & send KOT to kitchen';
      return;
    }

    // Table Dine-in
    const tblObj = selectedTableId ? allTablesData.find(t => t.id == selectedTableId) : null;
    const sess = selectedTableId ? tableSessions[selectedTableId] : null;
    const isBooked = tblObj ? (tblObj.status === 'booked' || sess !== null) : false;

    if (!selectedTableId || !tblObj) {
      if (leftInd) {
        leftInd.innerHTML = `
          <div class="d-flex align-items-center justify-content-between pms-p-2-5 rounded-3 border pms-border-dashed pms-border-purple-300 pms-bg-purple-50-50 pms-cursor-pointer pms-hover-bg-purple-100-60 pms-transition-colors" onclick="switchRightView('tables')">
            <div class="d-flex align-items-center gap-2 pms-min-w-0">
              <div class="pms-w-8 pms-h-8 rounded-2 pms-bg-purple-600 text-white d-flex align-items-center justify-content-center pms-text-sm flex-shrink-0">
                <i class="fa-solid fa-chair"></i>
              </div>
              <div class="text-truncate">
                <div class="pms-text-xs fw-bolder pms-text-purple-950">No Table Selected</div>
                <div class="pms-text-10px pms-text-purple-700 fw-medium">Click here or choose table from the right &rarr;</div>
              </div>
            </div>
            <button type="button" class="flex-shrink-0 pms-px-2-5 py-1 pms-text-11px fw-bold pms-text-purple-700 bg-white pms-hover-bg-purple-50 rounded-2 border pms-border-purple-300 shadow-sm pms-transition-all">
              <i class="fa-solid fa-chair me-1 pms-text-10px"></i> Choose Table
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
        <div class="d-flex align-items-center justify-content-between pms-p-2-5 rounded-3 border ${isBooked ? 'pms-border-amber-300 pms-bg-amber-50-80' : 'pms-border-emerald-300 pms-bg-emerald-50-80'}">
          <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
            <div class="pms-w-8 pms-h-8 rounded-2 ${isBooked ? 'pms-bg-amber-500 text-white' : 'pms-bg-emerald-600 text-white'} d-flex align-items-center justify-content-center pms-text-sm flex-shrink-0">
              <i class="fa-solid fa-chair"></i>
            </div>
            <div class="text-truncate">
              <div class="pms-text-xs fw-bolder pms-text-slate-900 d-flex align-items-center pms-gap-1-5">
                <span>${escapeHtml(tblObj.table_number)}</span>
                <span class="pms-text-10px fw-normal pms-text-slate-500">(${escapeHtml(tblObj.table_name)})</span>
              </div>
              <div class="pms-text-10px fw-bold ${isBooked ? 'pms-text-amber-800' : 'pms-text-emerald-700'} d-flex align-items-center gap-1">
                <span class="pms-w-1-5 pms-h-1-5 rounded-pill ${isBooked ? 'pms-bg-amber-500 pms-animate-pulse' : 'pms-bg-emerald-500'}"></span>
                <span>${isBooked ? `Occupied (${sess ? sess.kots_count : 1} KOT${(sess && sess.kots_count > 1) ? 's' : ''})` : 'Free / Available'}</span>
                ${(sess && sess.room_number) ? `<span class="pms-text-indigo-700 fw-bolder ms-1">• Room ${escapeHtml(sess.room_number)}</span>` : ''}
              </div>
            </div>
          </div>
          <button type="button" onclick="switchRightView('tables')" class="flex-shrink-0 pms-px-2-5 py-1 pms-text-11px fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-100 rounded-2 border pms-border-slate-200 shadow-sm pms-transition-all pms-cursor-pointer">
            <i class="fa-solid fa-arrow-right-arrow-left pms-text-10px me-1 pms-text-slate-400"></i> Change
          </button>
        </div>
      `;
    }

    if (breadcrumbName) {
      breadcrumbName.innerHTML = `Ordering for: <strong>${escapeHtml(tblObj.table_number)} (${escapeHtml(tblObj.table_name)})</strong>`;
    }
    if (breadcrumbStatus) {
      breadcrumbStatus.innerHTML = isBooked 
        ? `<span class="pms-text-amber-800 fw-bold">• Active Session (${sess ? sess.kots_count : 1} KOTs placed) - Add extra dishes or beverages</span>`
        : `<span class="pms-text-emerald-800 fw-bold">• Available Table - Tap dishes below to build KOT #1</span>`;
    }
  }

  function highlightSelectedTablePill() {
    document.querySelectorAll('.pos-table-pill').forEach(btn => {
      btn.classList.remove('pms-ring-2', 'pms-ring-indigo-600', 'pms-scale-105');
    });
    document.querySelectorAll('.pos-table-grid-card').forEach(c => {
      const isBooked = c.getAttribute('data-is-booked') === '1';
      const status = c.getAttribute('data-status');
      const isInactive = status === 'inactive';
      c.classList.remove('pms-bg-blue-700', 'pms-border-blue-900', 'ring-3', 'pms-ring-amber-400', 'pms-ring-indigo-600', 'pms-border-indigo-600', 'shadow-lg');
      if (!isInactive) {
        if (isBooked) {
          c.classList.add('pms-bg-rose-600', 'pms-border-rose-800');
          c.classList.remove('pms-bg-emerald-600', 'pms-border-emerald-800');
        } else {
          c.classList.add('pms-bg-emerald-600', 'pms-border-emerald-800');
          c.classList.remove('pms-bg-rose-600', 'pms-border-rose-800');
        }
      }
    });
    if (selectedTableId) {
      const activePill = document.getElementById('tbl-pill-' + selectedTableId);
      if (activePill) {
        activePill.classList.add('pms-ring-2', 'pms-ring-indigo-600', 'pms-scale-105');
      }
      const activeCard = document.getElementById('tbl-card-' + selectedTableId);
      if (activeCard && activeCard.getAttribute('data-status') !== 'inactive') {
        activeCard.classList.remove('pms-bg-emerald-600', 'pms-border-emerald-800', 'pms-bg-rose-600', 'pms-border-rose-800');
        activeCard.classList.add('pms-bg-blue-700', 'pms-border-blue-900', 'ring-3', 'pms-ring-amber-400', 'shadow-lg');
      }
    }
  }

  function renderActiveTableSessionBox() {
    const box = document.getElementById('active-table-session-box');
    if (!box) return;

    const actionsGrid = document.getElementById('sess-actions-grid');
    const btnShift = document.getElementById('btn-sess-shift');

    if (currentOrderType === 'Room Dining' && selectedRoomId && roomSessions[selectedRoomId] && roomSessions[selectedRoomId].kots_count > 0) {
      activeSessionMode = 'room';
      const sess = roomSessions[selectedRoomId];
      box.style.display = 'block';
      document.getElementById('sess-table-title').textContent = `Room ${sess.room_number}`;
      document.getElementById('sess-kot-count-badge').textContent = sess.is_billed
        ? `BILL ${sess.generated_bill_number} • Unsettled`
        : `${sess.kots_count} KOT${sess.kots_count > 1 ? 's' : ''} Active`;
      document.getElementById('sess-running-subtotal').textContent = '₹ ' + Math.round(Number(sess.net_total || sess.total_amount || 0)).toLocaleString('en-IN');

      if (actionsGrid) actionsGrid.className = 'bs-grid pms-grid-cols-1 gap-2 pt-1';
      if (btnShift) btnShift.classList.add('d-none');

      const inlineKotsSec = document.getElementById('inline-running-kots-section');
      if (inlineKotsSec && inlineKotsSec.style.display === 'block') {
        renderInlineRunningKots();
      }

      document.getElementById('sess-guest-line').innerHTML = `<i class="fa-solid fa-user pms-text-amber-600 me-1"></i> Guest: <strong>${escapeHtml(sess.customer_name || 'Guest')}</strong>`;
      document.getElementById('sess-room-line').textContent = `Room ${sess.room_number}`;
      document.getElementById('sess-room-line').style.display = 'inline-block';
      return;
    }

    if (currentOrderType === 'Takeaway' && selectedTakeawayKey && takeawaySessions[selectedTakeawayKey] && takeawaySessions[selectedTakeawayKey].kots_count > 0) {
      activeSessionMode = 'takeaway';
      const sess = takeawaySessions[selectedTakeawayKey];
      box.style.display = 'block';
      document.getElementById('sess-table-title').textContent = sess.display_label || 'Takeaway Session';
      document.getElementById('sess-kot-count-badge').textContent = sess.is_billed
        ? `BILL ${sess.generated_bill_number} • Unsettled`
        : `${sess.kots_count} KOT${sess.kots_count > 1 ? 's' : ''} Active`;
      document.getElementById('sess-running-subtotal').textContent = '₹ ' + Math.round(Number(sess.total_amount || 0)).toLocaleString('en-IN');

      if (actionsGrid) actionsGrid.className = 'bs-grid pms-grid-cols-1 gap-2 pt-1';
      if (btnShift) btnShift.classList.add('d-none');

      const inlineKotsSec = document.getElementById('inline-running-kots-section');
      if (inlineKotsSec && inlineKotsSec.style.display === 'block') {
        renderInlineRunningKots();
      }

      const noteText = sess.takeaway_note ? sess.takeaway_note : (sess.customer_name || 'Walk-in Guest');
      document.getElementById('sess-guest-line').innerHTML = `<i class="fa-solid fa-bag-shopping pms-text-amber-600 me-1"></i> Note: <strong>${escapeHtml(noteText)}</strong>`;
      document.getElementById('sess-room-line').style.display = 'none';
      return;
    }

    if (!selectedTableId || currentOrderType !== 'Table Dine-in') {
      box.style.display = 'none';
      return;
    }

    const sess = tableSessions[selectedTableId];
    if (!sess || sess.kots_count === 0) {
      box.style.display = 'none';
      return;
    }

    activeSessionMode = 'table';
    if (actionsGrid) actionsGrid.className = 'bs-grid pms-grid-cols-2 gap-2 pt-1';
    if (btnShift) btnShift.classList.remove('d-none');

    box.style.display = 'block';
    document.getElementById('sess-table-title').textContent = `${sess.table_number} (${sess.table_name})`;
    document.getElementById('sess-kot-count-badge').textContent = sess.is_billed
      ? `BILL ${sess.generated_bill_number} • Unsettled`
      : `${sess.kots_count} KOT${sess.kots_count > 1 ? 's' : ''} Active`;
    document.getElementById('sess-running-subtotal').textContent = '₹ ' + Math.round(Number(sess.total_amount || 0)).toLocaleString('en-IN');

    const inlineKotsSec = document.getElementById('inline-running-kots-section');
    if (inlineKotsSec && inlineKotsSec.style.display === 'block') {
      renderInlineRunningKots();
    }
    
    if (sess.room_number) {
      document.getElementById('sess-guest-line').innerHTML = `<i class="fa-solid fa-user pms-text-amber-600 me-1"></i> Guest: <strong>${escapeHtml(sess.customer_name || 'Guest')}</strong>`;
      document.getElementById('sess-room-line').textContent = `Room ${sess.room_number}`;
      document.getElementById('sess-room-line').style.display = 'inline-block';
      // Sync room select
      if (sess.room_id) {
        syncRoomSelectors(sess.room_id.toString());
      }
    } else {
      document.getElementById('sess-guest-line').innerHTML = `<i class="fa-solid fa-user-tag pms-text-amber-600 me-1"></i> Outside Guest: <strong>${escapeHtml(sess.customer_name || 'Walk-in Guest')}</strong>`;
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
  function addToCart(id, name, price, maxPlates, qtyToAdd = 1, itemCode = '') {
    if (maxPlates !== undefined && maxPlates <= 0) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast(`"${name}" is OUT OF STOCK in kitchen store!`, 'warning');
      } else {
        alert(`"${name}" is OUT OF STOCK in kitchen store!`);
      }
      return;
    }
    const addQty = Math.max(1, parseInt(qtyToAdd, 10) || 1);
    let resolvedCode = itemCode || '';
    if (!resolvedCode) {
      const dishEl = document.querySelector(`.pos-dish-card[data-id="${id}"]`);
      if (dishEl) {
        resolvedCode = (dishEl.getAttribute('data-code') || dishEl.getAttribute('data-sku') || '').toUpperCase();
      }
    }
    const existing = cart.find(i => i.id === id);
    if (existing) {
      if (maxPlates !== undefined && (existing.qty + addQty) > maxPlates) {
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(`Cannot add more than ${maxPlates} plates for "${name}" (Kitchen limit reached)`, 'warning');
        } else {
          alert(`Cannot add more than ${maxPlates} plates for "${name}" (Kitchen limit reached)`);
        }
        return;
      }
      existing.qty += addQty;
      if (resolvedCode && !existing.code) existing.code = resolvedCode;
    } else {
      cart.push({ id, code: resolvedCode, name, price: Number(price), qty: addQty, maxPlates: (maxPlates !== undefined ? maxPlates : 999) });
    }
    renderCart();

    if (typeof PmsAlert !== 'undefined') {
      PmsAlert.toast(`Added ${addQty}x ${name}`, 'success');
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
    selectedTakeawayKey = null;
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

    ['takeaway-customer-name', 'takeaway-customer-phone', 'takeaway-customer-gstin', 'pos-takeaway-note'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.value = '';
    });

    if (typeof clearQuickFoodEntry === 'function') {
      clearQuickFoodEntry();
    } else if (typeof clearQuickFoodSearch === 'function') {
      clearQuickFoodSearch();
    }
    const kbTblSel = document.getElementById('pos-kb-table-select');
    if (kbTblSel) kbTblSel.value = '';
    const hiddenTblSel = document.getElementById('pos-table-select');
    if (hiddenTblSel) hiddenTblSel.value = '';

    syncIndirectOrderMode();
    syncRightTabsAndGrids();
    switchRightView('tables');

    if (window.location.search) {
      window.history.replaceState({}, '', '{{ route('pos.index') }}');
    }
  }

  function renderCart() {
    const container = document.getElementById('cart-items');
    const badge = document.getElementById('cart-count-badge');
    const totalQtyBox = document.getElementById('pos-total-qty-box');
    const subVal = document.getElementById('sub-val');
    const taxVal = document.getElementById('tax-val');
    const totVal = document.getElementById('tot-val');

    const totalItems = cart.reduce((acc, i) => acc + i.qty, 0);
    if (badge) badge.textContent = totalItems;
    if (totalQtyBox) totalQtyBox.textContent = totalItems;

    if (cart.length === 0) {
      container.innerHTML = `
        <tr>
          <td colspan="6" class="text-center pms-text-slate-400 pms-py-10 pms-text-xs">
            Cart is empty. Enter <strong>Code / Item</strong> above or choose a Table [F2] / Menu [F3].
          </td>
        </tr>
      `;
      if (subVal) subVal.textContent = '₹ 0';
      if (taxVal) taxVal.textContent = '₹ 0';
      if (totVal) totVal.textContent = '₹ 0';
      const cgstReset = document.getElementById('cgst-val');
      const sgstReset = document.getElementById('sgst-val');
      if (cgstReset) cgstReset.textContent = '₹ 0';
      if (sgstReset) sgstReset.textContent = '₹ 0';
      updateRoomPickerNote();
      return;
    }

    let html = '';
    let subtotal = 0;

    cart.forEach((item, idx) => {
      const lineTotal = item.price * item.qty;
      subtotal += lineTotal;
      html += `
        <tr>
          <td class="font-monospace fw-bold pms-text-10-5px pms-text-indigo-700 text-nowrap">${escapeHtml(item.code || '-')}</td>
          <td class="fw-bold pms-text-slate-900 text-truncate pms-max-w-160px" title="${escapeHtml(item.name)}">${escapeHtml(item.name)}</td>
          <td class="text-center">
            <div class="d-inline-flex align-items-center pms-gap-0-5">
              <button type="button" tabindex="-1" onclick="changeCartQty(${idx}, -1)" class="pms-w-5 pms-h-5 rounded-1 pms-bg-slate-200 pms-hover-bg-slate-300 pms-text-slate-800 pms-text-10px fw-bolder pms-cursor-pointer">-</button>
              <input type="number" min="1" max="${item.maxPlates || 999}" value="${item.qty}"
                     onchange="setCartQty(${idx}, this.value)"
                     onkeydown="if(event.key==='Enter'){event.preventDefault(); document.getElementById('pos-kb-code')?.focus();}"
                     class="pms-w-10 pms-h-5 text-center pms-text-11px font-monospace fw-bolder border pms-border-slate-300 rounded-1 bg-white">
              <button type="button" tabindex="-1" onclick="changeCartQty(${idx}, 1)" class="pms-w-5 pms-h-5 rounded-1 pms-bg-slate-200 pms-hover-bg-slate-300 pms-text-slate-800 pms-text-10px fw-bolder pms-cursor-pointer">+</button>
            </div>
          </td>
          <td class="text-end font-monospace pms-text-slate-700">${Number(item.price).toLocaleString('en-IN')}</td>
          <td class="text-end font-monospace fw-bolder pms-text-slate-900">${lineTotal.toLocaleString('en-IN')}</td>
          <td class="text-center">
            <button type="button" tabindex="-1" onclick="removeFromCart(${idx})" class="pms-w-5 pms-h-5 rounded-1 pms-text-rose-600 pms-hover-bg-rose-100 pms-text-xs fw-bolder pms-cursor-pointer" title="Remove">&times;</button>
          </td>
        </tr>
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
        rowFoodDisc.classList.remove('d-none');
        if (foodDiscRateLabel) foodDiscRateLabel.textContent = discInfo.label;
        if (foodDiscValEl) foodDiscValEl.textContent = '- ₹ ' + discountAmount.toLocaleString('en-IN');
      } else {
        rowFoodDisc.classList.add('d-none');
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
        rowUnivDisc.classList.remove('d-none');
        if (univDiscRateLabel) univDiscRateLabel.textContent = univDiscInfo.label;
        if (univDiscValEl) univDiscValEl.textContent = '- ₹ ' + univDiscInfo.amount.toLocaleString('en-IN');
      } else {
        rowUnivDisc.classList.add('d-none');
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
      b.className = 'pos-cat-pill flex-shrink-0 pms-px-2-5 py-1 rounded-1 pms-text-11px fw-semibold pms-text-slate-700 pms-bg-slate-100 pms-hover-bg-slate-200 border pms-border-slate-200 pms-cursor-pointer';
    });
    if (btn) {
      btn.className = 'pos-cat-pill flex-shrink-0 pms-px-2-5 py-1 rounded-1 pms-text-11px fw-bold pms-cursor-pointer pms-bg-emerald-600 text-white';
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

  // Keyboard-first Item Entry & Global Shortcuts Engine
  let selectedKbDish = null;
  let kbSearchMatches = [];
  let kbActiveMatchIdx = -1;

  function getPosCatalogItems() {
    return Array.from(document.querySelectorAll('.pos-dish-card')).map(card => ({
      id: Number(card.getAttribute('data-id')),
      name: card.getAttribute('data-display-name') || card.getAttribute('data-name') || 'Dish',
      nameLower: (card.getAttribute('data-name') || '').toLowerCase(),
      code: (card.getAttribute('data-code') || '').toUpperCase(),
      codeLower: (card.getAttribute('data-code') || '').toLowerCase(),
      skuLower: (card.getAttribute('data-sku') || '').toLowerCase(),
      price: parseFloat(card.getAttribute('data-price') || '0') || 0,
      plates: parseInt(card.getAttribute('data-plates') || '999', 10),
      soldOut: card.classList.contains('pms-opacity-55'),
    }));
  }

  function populateKbEntryFields(dish, focusQty = false) {
    if (!dish) return;
    selectedKbDish = dish;
    const codeInp = document.getElementById('pos-kb-code');
    const itemInp = document.getElementById('pos-quick-food-search');
    const qtyInp = document.getElementById('pos-kb-qty');
    const rateInp = document.getElementById('pos-kb-rate');
    const resultsBox = document.getElementById('pos-quick-food-results');
    const clearBtn = document.getElementById('pos-quick-food-clear');

    if (codeInp) codeInp.value = dish.code || dish.skuLower.toUpperCase() || '';
    if (itemInp) itemInp.value = dish.name;
    if (rateInp) rateInp.value = dish.price > 0 ? dish.price.toFixed(0) : '0';
    if (qtyInp && (!qtyInp.value || parseInt(qtyInp.value, 10) < 1)) qtyInp.value = 1;
    if (clearBtn) clearBtn.classList.remove('d-none');
    if (resultsBox) {
      resultsBox.classList.add('d-none');
      resultsBox.innerHTML = '';
    }
    recalcKbEntryAmount();
    if (focusQty && qtyInp) {
      qtyInp.focus();
      qtyInp.select();
    }
  }

  function recalcKbEntryAmount() {
    const qtyInp = document.getElementById('pos-kb-qty');
    const rateInp = document.getElementById('pos-kb-rate');
    const amtInp = document.getElementById('pos-kb-amount');
    const q = Math.max(1, parseInt(qtyInp?.value || '1', 10) || 1);
    const r = selectedKbDish ? Number(selectedKbDish.price) : (parseFloat(rateInp?.value || '0') || 0);
    if (amtInp) amtInp.value = r > 0 ? (q * r).toFixed(0) : '';
  }

  function findDishByCodeQuery(rawCode) {
    const q = (rawCode || '').trim().toLowerCase();
    const norm = q.replace(/[^a-z0-9]/g, '');
    if (!q) return null;
    const items = getPosCatalogItems();
    return items.find(d => d.codeLower === q || d.skuLower === q)
        || items.find(d => d.codeLower.replace(/[^a-z0-9]/g, '') === norm && norm.length >= 2)
        || null;
  }

  function handleKbCodeInput(val) {
    const dish = findDishByCodeQuery(val);
    if (dish) {
      selectedKbDish = dish;
      const itemInp = document.getElementById('pos-quick-food-search');
      const rateInp = document.getElementById('pos-kb-rate');
      if (itemInp) itemInp.value = dish.name;
      if (rateInp) rateInp.value = dish.price.toFixed(0);
      recalcKbEntryAmount();
    } else if (selectedKbDish && (val || '').trim().toLowerCase() !== selectedKbDish.codeLower) {
      selectedKbDish = null;
      const rateInp = document.getElementById('pos-kb-rate');
      const amtInp = document.getElementById('pos-kb-amount');
      if (rateInp) rateInp.value = '';
      if (amtInp) amtInp.value = '';
    }
  }

  function handleKbCodeKeydown(e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      const raw = (e.target.value || '').trim();
      if (!raw) {
        document.getElementById('pos-quick-food-search')?.focus();
        return;
      }
      const dish = findDishByCodeQuery(raw);
      if (dish) {
        populateKbEntryFields(dish, true);
      } else {
        // Fallback: filter in item name field
        const itemInp = document.getElementById('pos-quick-food-search');
        if (itemInp) {
          itemInp.value = raw;
          itemInp.focus();
          handleQuickFoodSearch(raw);
        }
      }
    }
  }

  function handleQuickFoodSearch(val) {
    const clearBtn = document.getElementById('pos-quick-food-clear');
    const resultsBox = document.getElementById('pos-quick-food-results');
    const menuInput = document.getElementById('menu-search-input');
    const q = (val || '').trim().toLowerCase();

    if (clearBtn) clearBtn.classList.toggle('d-none', !q);
    if (menuInput) menuInput.value = val || '';
    searchMenu(val || '');

    if (!resultsBox) return;
    if (!q) {
      resultsBox.classList.add('d-none');
      resultsBox.innerHTML = '';
      kbSearchMatches = [];
      kbActiveMatchIdx = -1;
      return;
    }

    const items = getPosCatalogItems();
    kbSearchMatches = items.filter(d => d.nameLower.includes(q) || d.codeLower.includes(q) || d.skuLower.includes(q)).slice(0, 12);
    kbActiveMatchIdx = kbSearchMatches.length > 0 ? 0 : -1;

    if (kbSearchMatches.length === 0) {
      resultsBox.innerHTML = `<div class="pms-p-3 pms-text-xs pms-text-slate-400 text-center fw-semibold">No dish found for "${escapeHtml(val)}"</div>`;
      resultsBox.classList.remove('d-none');
      return;
    }

    renderKbDropdownMatches();
  }

  function renderKbDropdownMatches() {
    const resultsBox = document.getElementById('pos-quick-food-results');
    if (!resultsBox) return;
    resultsBox.innerHTML = kbSearchMatches.map((dish, idx) => {
      const isActive = idx === kbActiveMatchIdx;
      return `
        <button type="button"
                onclick="selectKbDropdownMatch(${idx})"
                class="pos-kb-dropdown-row w-100 pms-px-3 py-2 text-start pms-hover-bg-indigo-50 d-flex align-items-center justify-content-between gap-2 pms-transition-colors pms-cursor-pointer ${isActive ? 'active' : ''} ${dish.soldOut ? 'pms-opacity-60' : ''}">
          <div class="pms-min-w-0">
            <div class="pms-text-xs fw-bold text-truncate">${escapeHtml(dish.name)}</div>
            <div class="d-flex align-items-center pms-gap-1-5 pms-mt-0-5">
              ${dish.code ? `<span class="pms-text-10px font-monospace fw-bold pms-text-indigo-700 pms-bg-indigo-50 pms-px-1-5 rounded-1 border pms-border-indigo-200">${escapeHtml(dish.code)}</span>` : ''}
              <span class="pms-text-11px font-monospace fw-bolder pms-text-slate-700">₹${dish.price.toFixed(0)}</span>
            </div>
          </div>
          <span class="flex-shrink-0 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold ${dish.soldOut ? 'pms-bg-rose-50 pms-text-rose-600 border pms-border-rose-200' : 'pms-bg-emerald-600 text-white'}">
            ${dish.soldOut ? 'Out' : 'Enter ↵'}
          </span>
        </button>
      `;
    }).join('');
    resultsBox.classList.remove('d-none');
  }

  function selectKbDropdownMatch(idx) {
    const dish = kbSearchMatches[idx];
    if (!dish) return;
    populateKbEntryFields(dish, true);
  }

  function handleKbItemKeydown(e) {
    const resultsBox = document.getElementById('pos-quick-food-results');
    const hasDropdown = resultsBox && !resultsBox.classList.contains('d-none') && kbSearchMatches.length > 0;

    if (e.key === 'ArrowDown' && hasDropdown) {
      e.preventDefault();
      kbActiveMatchIdx = (kbActiveMatchIdx + 1) % kbSearchMatches.length;
      renderKbDropdownMatches();
      return;
    }
    if (e.key === 'ArrowUp' && hasDropdown) {
      e.preventDefault();
      kbActiveMatchIdx = (kbActiveMatchIdx - 1 + kbSearchMatches.length) % kbSearchMatches.length;
      renderKbDropdownMatches();
      return;
    }
    if (e.key === 'Enter') {
      e.preventDefault();
      if (hasDropdown && kbActiveMatchIdx >= 0 && kbSearchMatches[kbActiveMatchIdx]) {
        selectKbDropdownMatch(kbActiveMatchIdx);
      } else if (selectedKbDish) {
        const qtyInp = document.getElementById('pos-kb-qty');
        if (qtyInp) { qtyInp.focus(); qtyInp.select(); }
      } else {
        quickAddTopFoodMatch();
      }
      return;
    }
    if (e.key === 'Escape') {
      e.preventDefault();
      clearQuickFoodEntry();
    }
  }

  function handleKbQtyKeydown(e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      commitKbEntryToCart();
    }
  }

  function commitKbEntryToCart() {
    if (!selectedKbDish) {
      const codeDish = findDishByCodeQuery(document.getElementById('pos-kb-code')?.value || '');
      if (codeDish) {
        selectedKbDish = codeDish;
      } else if (kbSearchMatches.length > 0) {
        selectedKbDish = kbSearchMatches[Math.max(0, kbActiveMatchIdx)];
      }
    }
    if (!selectedKbDish) {
      document.getElementById('pos-kb-code')?.focus();
      return;
    }
    if (selectedKbDish.soldOut) {
      if (typeof PmsAlert !== 'undefined') PmsAlert.toast(`"${selectedKbDish.name}" is OUT OF STOCK!`, 'warning');
      return;
    }
    const qty = Math.max(1, parseInt(document.getElementById('pos-kb-qty')?.value || '1', 10) || 1);
    addToCart(selectedKbDish.id, selectedKbDish.name, selectedKbDish.price, selectedKbDish.plates, qty, selectedKbDish.code);
    clearQuickFoodEntry(true);
  }

  function clearQuickFoodEntry(refocusCode = false) {
    selectedKbDish = null;
    kbSearchMatches = [];
    kbActiveMatchIdx = -1;
    const codeInp = document.getElementById('pos-kb-code');
    const itemInp = document.getElementById('pos-quick-food-search');
    const qtyInp = document.getElementById('pos-kb-qty');
    const rateInp = document.getElementById('pos-kb-rate');
    const amtInp = document.getElementById('pos-kb-amount');
    const clearBtn = document.getElementById('pos-quick-food-clear');
    const resultsBox = document.getElementById('pos-quick-food-results');
    const menuInput = document.getElementById('menu-search-input');
    if (codeInp) codeInp.value = '';
    if (itemInp) itemInp.value = '';
    if (qtyInp) qtyInp.value = '1';
    if (rateInp) rateInp.value = '';
    if (amtInp) amtInp.value = '';
    if (menuInput) menuInput.value = '';
    if (clearBtn) clearBtn.classList.add('d-none');
    if (resultsBox) {
      resultsBox.classList.add('d-none');
      resultsBox.innerHTML = '';
    }
    searchMenu('');
    if (refocusCode && codeInp) {
      codeInp.focus();
    }
  }

  function triggerQuickFoodCard(matchIdx, queryLower) {
    if (kbSearchMatches[matchIdx]) {
      selectKbDropdownMatch(matchIdx);
    }
  }

  function quickAddTopFoodMatch() {
    const inp = document.getElementById('pos-quick-food-search');
    const q = (inp?.value || '').trim().toLowerCase();
    if (!q) return;
    const items = getPosCatalogItems();
    const match = items.find(d => d.codeLower === q || d.skuLower === q)
               || items.find(d => d.nameLower.includes(q) || d.codeLower.includes(q) || d.skuLower.includes(q));
    if (match) {
      populateKbEntryFields(match, true);
    }
  }

  function clearQuickFoodSearch() {
    clearQuickFoodEntry(false);
  }

  function handleFloorTileKeydown(e, tableId) {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      onTableCardClick(tableId, false);
      return;
    }
    const tiles = Array.from(document.querySelectorAll('#pos-tables-grid .pos-floor-tile[tabindex="0"]'))
      .filter(el => el.style.display !== 'none');
    const idx = tiles.indexOf(e.currentTarget);
    if (idx < 0 || tiles.length === 0) return;
    const cols = window.innerWidth >= 1280 ? 5 : (window.innerWidth >= 768 ? 4 : (window.innerWidth >= 640 ? 3 : 2));
    let nextIdx = idx;
    if (e.key === 'ArrowRight') nextIdx = (idx + 1) % tiles.length;
    else if (e.key === 'ArrowLeft') nextIdx = (idx - 1 + tiles.length) % tiles.length;
    else if (e.key === 'ArrowDown') nextIdx = Math.min(tiles.length - 1, idx + cols);
    else if (e.key === 'ArrowUp') nextIdx = Math.max(0, idx - cols);
    else return;
    e.preventDefault();
    tiles[nextIdx]?.focus();
  }

  function triggerPosSettleAction() {
    if (currentOrderType === 'Room Dining' && selectedRoomId && roomSessions[selectedRoomId]) {
      openRoomSettleModal();
    } else if (selectedTableId && tableSessions[selectedTableId]) {
      openTableSettleModal();
    } else if (currentOrderType === 'Takeaway' && selectedTakeawayKey && takeawaySessions[selectedTakeawayKey]) {
      openTakeawaySettleModal();
    } else if (cart.length > 0) {
      postOrder();
    } else if (typeof PmsAlert !== 'undefined') {
      PmsAlert.toast('Select an occupied table, room, or takeaway order to settle, or add items first.', 'info');
    }
  }

  function triggerPosBillingAction() {
    if (cart.length > 0) {
      postOrder();
    } else if ((currentOrderType === 'Room Dining' && selectedRoomId && roomSessions[selectedRoomId])
        || (selectedTableId && tableSessions[selectedTableId])
        || (currentOrderType === 'Takeaway' && selectedTakeawayKey && takeawaySessions[selectedTakeawayKey])) {
      printRunningSessionBill();
    } else if (typeof PmsAlert !== 'undefined') {
      PmsAlert.toast('Add items or select a running table/room/takeaway to generate bill.', 'info');
    }
  }

  function triggerPosPrintAction() {
    if ((currentOrderType === 'Room Dining' && selectedRoomId && roomSessions[selectedRoomId])
        || (selectedTableId && tableSessions[selectedTableId])
        || (currentOrderType === 'Takeaway' && selectedTakeawayKey && takeawaySessions[selectedTakeawayKey])) {
      printRunningSessionBill();
    } else if (typeof activeKotOrder !== 'undefined' && activeKotOrder) {
      showKotModal(activeKotOrder);
    } else if (typeof PmsAlert !== 'undefined') {
      PmsAlert.toast('No active bill or recent KOT to print.', 'info');
    }
  }

  function isAnyPosModalOpen() {
    const ids = ['kot-modal', 'table-settle-modal', 'running-kots-modal', 'shift-table-modal', 'edit-kot-modal', 'table-manage-modal'];
    return ids.some(id => {
      const el = document.getElementById(id);
      if (!el) return false;
      return !el.classList.contains('d-none') && el.style.display !== 'none' && window.getComputedStyle(el).display !== 'none';
    });
  }

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      const kotModal = document.getElementById('kot-modal');
      if (kotModal && !kotModal.classList.contains('d-none')) { closeKotModal(); return; }
      const settleModal = document.getElementById('table-settle-modal');
      if (settleModal && settleModal.style.display === 'flex') { if (typeof closeTableSettleModal === 'function') closeTableSettleModal(); return; }
      const runningModal = document.getElementById('running-kots-modal');
      if (runningModal && runningModal.style.display === 'flex') { if (typeof closeRunningKotsModal === 'function') closeRunningKotsModal(); return; }
      const shiftModal = document.getElementById('shift-table-modal');
      if (shiftModal && shiftModal.style.display === 'flex') { if (typeof closeShiftTableModal === 'function') closeShiftTableModal(); return; }
      const editKotModal = document.getElementById('edit-kot-modal');
      if (editKotModal && editKotModal.style.display === 'flex') { if (typeof closeEditKotModal === 'function') closeEditKotModal(); return; }
      const tblManageModal = document.getElementById('table-manage-modal');
      if (tblManageModal && tblManageModal.style.display === 'flex') { closeTableManageModal(); return; }

      const drop = document.getElementById('pos-quick-food-results');
      if (drop && !drop.classList.contains('d-none')) {
        drop.classList.add('d-none');
        return;
      }
      const codeVal = document.getElementById('pos-kb-code')?.value;
      const itemVal = document.getElementById('pos-quick-food-search')?.value;
      if (codeVal || itemVal) {
        clearQuickFoodEntry(true);
      } else {
        clearWholePosPage();
      }
      return;
    }

    if (isAnyPosModalOpen()) return;

    if (e.key === 'Insert') {
      e.preventDefault();
      postOrder();
    } else if (e.key === 'F2') {
      e.preventDefault();
      switchRightView('tables', true);
    } else if (e.key === 'F3') {
      e.preventDefault();
      switchRightView('menu', true);
    } else if (e.key === 'F4') {
      e.preventDefault();
      switchRightView('rooms', true);
    } else if (e.key === 'F7') {
      e.preventDefault();
      triggerPosSettleAction();
    } else if (e.key === 'F8') {
      e.preventDefault();
      triggerPosBillingAction();
    } else if (e.key === 'F9') {
      e.preventDefault();
      triggerPosPrintAction();
    }
  });

  document.addEventListener('click', function(e) {
    const box = document.getElementById('pos-quick-food-search-box');
    const resultsBox = document.getElementById('pos-quick-food-results');
    if (box && resultsBox && !box.contains(e.target)) {
      resultsBox.classList.add('d-none');
    }
  });

  // 6. Post Order or KOT Ticket
  async function postOrder() {
    // If cart is empty and table/room/takeaway has active session, clicking button settles it
    if (cart.length === 0) {
      if (currentOrderType === 'Room Dining' && selectedRoomId && roomSessions[selectedRoomId]) {
        openRoomSettleModal();
        return;
      }
      if (currentOrderType === 'Table Dine-in' && selectedTableId && tableSessions[selectedTableId]) {
        openTableSettleModal();
        return;
      }
      if (currentOrderType === 'Takeaway' && selectedTakeawayKey && takeawaySessions[selectedTakeawayKey]) {
        openTakeawaySettleModal();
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
        const tNumStr = String(tblObj.table_number || '').trim();
        payload.customer_name = /^table\b/i.test(tNumStr) ? `${tNumStr} Guest` : `Table ${tNumStr} Guest`;
      }

    } else if (currentOrderType === 'Takeaway') {
      // Scenario 3: Takeaway / Walk-in -> Same KOT -> Bill -> Settle workflow (supports multiple KOTs!)
      const twNoteVal = document.getElementById('pos-takeaway-note')?.value?.trim() || '';
      payload.action = 'kot';
      payload.is_kot = true;
      payload.billing_type = 'Pending Settlement';
      payload.takeaway_session_key = selectedTakeawayKey || null;
      payload.takeaway_note = twNoteVal || null;
      payload.customer_name = twNoteVal || 'Takeaway Guest';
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
        if (data.tableSessions) {
          tableSessions = data.tableSessions;
        }
        if (data.roomSessions) {
          roomSessions = data.roomSessions;
        }
        if (data.takeawaySessions) {
          takeawaySessions = data.takeawaySessions;
        }
        if (Array.isArray(data.unsettledBills)) {
          unsettledBills = data.unsettledBills;
        }
        if (data.takeaway_session_key && currentOrderType === 'Takeaway') {
          selectedTakeawayKey = data.takeaway_session_key;
        }

        // Direct thermal POS print without blocking modal or Swal alert
        try {
          if (typeof showKotModal === 'function' && data.order) {
            const isKotRes = (data.order.is_kot === true || data.order.is_kot === 1);
            showKotModal(data.order, {
              autoPrintOnly: true,
              printMode: isKotRes ? 'kitchen' : 'kot_and_guest',
            });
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
          if (typeof updateActiveTableIndicator === 'function') updateActiveTableIndicator();
          if (typeof syncRightTabsAndGrids === 'function') syncRightTabsAndGrids();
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
          pill.className = 'pos-table-pill pms-px-3 pms-py-1-5 rounded-3 pms-text-xs fw-bold border pms-transition-all pms-cursor-pointer d-flex align-items-center pms-gap-1-5 text-nowrap pms-bg-amber-50 pms-text-amber-900 pms-border-amber-300 pms-hover-bg-amber-100 shadow-sm';
          pill.innerHTML = `
            <span class="pms-w-2 pms-h-2 rounded-pill pms-bg-amber-500 pms-animate-pulse"></span>
            <span>${escapeHtml(tbl.table_number)}</span>
            <span class="pms-text-10px fw-medium opacity-75">(${escapeHtml(tbl.table_name)})</span>
            <span class="pms-bg-amber-200-80 pms-text-amber-900 pms-text-10px fw-bolder pms-px-1-5 pms-py-0-2 rounded-1">
              ${sess ? sess.kots_count : 1} KOT${(sess && sess.kots_count > 1) ? 's' : ''}
            </span>
            ${(sess && sess.room_number) ? `<span class="pms-text-10px fw-bold pms-text-indigo-700">R-${escapeHtml(sess.room_number)}</span>` : ''}
          `;
        } else {
          pill.className = 'pos-table-pill pms-px-3 pms-py-1-5 rounded-3 pms-text-xs fw-bold border pms-transition-all pms-cursor-pointer d-flex align-items-center pms-gap-1-5 text-nowrap bg-white pms-text-slate-700 pms-border-slate-200 pms-hover-border-emerald-500 pms-hover-text-emerald-700';
          pill.innerHTML = `
            <span class="pms-w-2 pms-h-2 rounded-pill pms-bg-emerald-500"></span>
            <span>${escapeHtml(tbl.table_number)}</span>
            <span class="pms-text-10px fw-medium opacity-75">(${escapeHtml(tbl.table_name)})</span>
            <span class="pms-text-10px fw-semibold pms-text-emerald-600">Free</span>
          `;
        }
      }

      // 2. Update Table Grid Card (Classic Color Blocks: Emerald Free, Crimson Occupied, Royal Blue Selected)
      const card = document.getElementById('tbl-card-' + tbl.id);
      if (card) {
        card.setAttribute('data-is-booked', isBooked ? '1' : '0');
        card.setAttribute('data-status', tbl.status);
        card.setAttribute('tabindex', isInactive ? '-1' : '0');

        if (isInactive) {
          card.className = 'pos-table-grid-card pos-floor-tile user-select-none position-relative pms-p-3 rounded-1 border border-2 pms-cursor-not-allowed d-flex flex-column align-items-center justify-content-center text-center pms-min-h-96px shadow-sm pms-bg-slate-300 pms-border-slate-400 pms-text-slate-600 pms-opacity-60';
          card.innerHTML = `
            <div class="pms-text-sm pms-sm-text-base fw-bolder pms-tracking-tight lh-sm">${escapeHtml(tbl.table_number)}</div>
            <div class="pms-text-10px fw-semibold pms-opacity-90 text-truncate mw-100 pms-mt-0-5">${escapeHtml(tbl.table_name)}</div>
            <div class="pms-text-9-5px fw-bold mt-1">OFF</div>
          `;
        } else if (isBooked) {
          card.className = 'pos-table-grid-card pos-floor-tile user-select-none position-relative pms-p-3 rounded-1 border border-2 pms-cursor-pointer d-flex flex-column align-items-center justify-content-center text-center pms-min-h-96px shadow-sm pms-bg-rose-600 pms-border-rose-800 text-white pms-hover-bg-rose-700';
          const elapsedStr = (sess && sess.is_billed && sess.generated_bill_number)
            ? `BILL ${sess.generated_bill_number}`
            : ((sess && sess.elapsed_hm) ? sess.elapsed_hm : ((sess ? sess.kots_count : 1) + ' KOT'));
          const amtStr = sess ? Number(sess.total_amount || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 }) : '0';
          card.innerHTML = `
            <div class="pms-text-sm pms-sm-text-base fw-bolder pms-tracking-tight lh-sm">${escapeHtml(tbl.table_number)}</div>
            <div class="pms-text-10px fw-semibold pms-opacity-90 text-truncate mw-100 pms-mt-0-5">${escapeHtml(tbl.table_name)}</div>
            <div class="pms-mt-1-5 d-flex align-items-center pms-gap-1-5 pms-text-10-5px font-monospace fw-bolder pms-bg-black-25 px-2 pms-py-0-5 rounded-1">
              <span>${escapeHtml(elapsedStr)}</span>
              <span>•</span>
              <span>₹${amtStr}</span>
            </div>
            ${(sess && sess.room_number) ? `<div class="pms-text-9-5px fw-bold pms-mt-0-5 pms-bg-white-20 pms-px-1-5 rounded-1">Rm ${escapeHtml(sess.room_number)}</div>` : ''}
          `;
        } else {
          card.className = 'pos-table-grid-card pos-floor-tile user-select-none position-relative pms-p-3 rounded-1 border border-2 pms-cursor-pointer d-flex flex-column align-items-center justify-content-center text-center pms-min-h-96px shadow-sm pms-bg-emerald-600 pms-border-emerald-800 text-white pms-hover-bg-emerald-700';
          card.innerHTML = `
            <div class="pms-text-sm pms-sm-text-base fw-bolder pms-tracking-tight lh-sm">${escapeHtml(tbl.table_number)}</div>
            <div class="pms-text-10px fw-semibold pms-opacity-90 text-truncate mw-100 pms-mt-0-5">${escapeHtml(tbl.table_name)}</div>
            <div class="pms-text-9-5px fw-bold text-uppercase pms-tracking-wider pms-opacity-85 mt-1">Available</div>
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

  function openTakeawaySettleModal() {
    if (!selectedTakeawayKey) {
      alert('Please select a Takeaway order to settle.');
      return;
    }
    const sess = takeawaySessions[selectedTakeawayKey];
    if (!sess || sess.kots_count === 0) {
      alert('No active Takeaway KOTs or unsettled bill found.');
      return;
    }
    activeSettleMode = 'takeaway';
    activeSettleSession = sess;
    populateSettleModal(sess, sess.display_label || 'Takeaway / Walk-in', false);
  }

  function populateSettleModal(sess, destLabel, hasRoom) {
    if (!sess._settleSnapTaken) {
      sess._origRoomId = sess.room_id ? String(sess.room_id) : '';
      sess._origRoomNumber = sess.room_number || null;
      sess._origCustomerName = sess.customer_name || '';
      sess._origCustomerGstin = sess.customer_gstin || '';
      sess._origCompanyId = sess.company_id ? String(sess.company_id) : '';
      sess._origCompanyName = sess.company_name || '';
      sess._origCompanyAddress = sess.company_address || '';
      sess._origDiscountType = sess.discount_type || null;
      sess._origDiscountPct = Number(sess.discount_percentage || 0);
      sess._origDiscountAmt = Number(sess.discount_amount || 0);
      sess._settleSnapTaken = true;
    } else {
      sess.room_id = sess._origRoomId || null;
      sess.room_number = sess._origRoomNumber;
      sess.customer_name = sess._origCustomerName;
      sess.customer_gstin = sess._origCustomerGstin;
      sess.company_id = sess._origCompanyId || null;
      sess.company_name = sess._origCompanyName || '';
      sess.company_address = sess._origCompanyAddress || '';
      sess.discount_type = sess._origDiscountType;
      sess.discount_percentage = sess._origDiscountPct;
      sess.discount_amount = sess._origDiscountAmt;
    }
    sess._settleRoomTouched = false;

    const roomPickerWrap = document.getElementById('settle-room-picker-wrap');
    const roomSelect = document.getElementById('settle-room-select');
    if (roomPickerWrap && roomSelect) {
      if (activeSettleMode === 'table') {
        roomPickerWrap.style.display = 'block';
        roomSelect.value = sess._origRoomId || '';
      } else {
        roomPickerWrap.style.display = 'none';
      }
    }

    document.getElementById('settle-dest-label').textContent = destLabel;
    document.getElementById('settle-kots-badge').textContent = `${sess.kots_count} KOT Ticket${sess.kots_count > 1 ? 's' : ''}`;

    const roomBlock = document.getElementById('settle-room-block');

    if (hasRoom && sess.room_number) {
      if (roomBlock) roomBlock.style.display = 'block';
      document.getElementById('settle-guest-label').textContent = `Room ${sess.room_number} - ${sess.customer_name || 'Guest'}`;
      syncSettleModeUi(true, sess.room_number, true);
    } else {
      if (roomBlock) roomBlock.style.display = 'none';
      syncSettleModeUi(false, null, true);
    }

    initSettleCompanySelect2();
    const initCompId = sess.company_id ? String(sess.company_id) : '';
    const initCompName = sess.company_name || '';
    const initGstin = sess.customer_gstin || '';
    let initAddr = sess.company_address || '';
    if (!initAddr && initCompId) {
      const matchOpt = document.querySelector(`#settle-company-search option[value="${initCompId}"]`);
      if (matchOpt) initAddr = matchOpt.getAttribute('data-address') || '';
    }
    const hasExistingCompData = Boolean(initCompId || initCompName || initGstin || initAddr);
    applySettleCompanyFields({
      companyId: initCompId,
      name: initCompName,
      gstin: initGstin,
      address: initAddr
    }, hasExistingCompData, hasExistingCompData);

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
          <td class="pms-px-3 py-2 fw-bold pms-text-slate-900">${escapeHtml(it.item_name)}</td>
          <td class="pms-px-3 py-2 text-center font-monospace fw-bold">${it.quantity}</td>
          <td class="pms-px-3 py-2 text-end font-monospace pms-text-slate-600">₹ ${Number(it.unit_price).toFixed(2)}</td>
          <td class="pms-px-3 py-2 text-end font-monospace fw-bold pms-text-slate-900">₹ ${Number(it.line_total).toFixed(2)}</td>
        </tr>
      `;
    });
    tbody.innerHTML = itemsHtml;
    document.getElementById('settle-items-total-qty').textContent = `${totalQty} items total`;

    onSettleUniversalDiscountChange();
    document.getElementById('table-settle-modal').style.display = 'flex';
  }

  let settleCompanySelect2Ready = false;

  function initSettleCompanySelect2() {
    const $el = window.jQuery ? window.jQuery('#settle-company-search') : null;
    if (!$el || !$el.length || typeof $el.select2 !== 'function') return;
    if (settleCompanySelect2Ready && $el.hasClass('select2-hidden-accessible')) return;

    $el.select2({
      dropdownParent: window.jQuery('#table-settle-modal'),
      placeholder: '-- Search existing company or enter new details below --',
      allowClear: true,
      width: '100%'
    });
    $el.off('change.settleComp').on('change.settleComp', function () {
      onSettleCompanySearchChange(this.value);
    });
    settleCompanySelect2Ready = true;
  }

  function applySettleCompanyFields(data, lockInputs, lockSearch) {
    const nameInput = document.getElementById('settle-company-name');
    const gstinInput = document.getElementById('settle-customer-gstin');
    const addrInput = document.getElementById('settle-company-address');
    const searchSel = document.getElementById('settle-company-search');
    const lockBadge = document.getElementById('settle-company-locked-badge');
    const clearBtn = document.getElementById('settle-company-clear-btn');

    const compId = data && data.companyId ? String(data.companyId) : '';
    const compName = (data && data.name) ? String(data.name) : '';
    const compGstin = (data && data.gstin) ? String(data.gstin) : '';
    const compAddr = (data && data.address) ? String(data.address) : '';

    if (searchSel) {
      searchSel.value = compId;
      searchSel.disabled = Boolean(lockSearch);
      if (window.jQuery && window.jQuery(searchSel).hasClass('select2-hidden-accessible')) {
        window.jQuery(searchSel).val(compId).trigger('change.select2');
        window.jQuery(searchSel).prop('disabled', Boolean(lockSearch));
      }
    }

    const baseEditableCls = 'w-100 pms-h-9 pms-px-3 pms-text-xs fw-medium rounded-2 border pms-border-slate-300 bg-white pms-focus-outline-none pms-focus-border-indigo-500';
    const lockedCls = 'w-100 pms-h-9 pms-px-3 pms-text-xs fw-medium rounded-2 border pms-border-slate-200 pms-bg-slate-100 pms-text-slate-600 pms-cursor-not-allowed pms-focus-outline-none';

    if (nameInput) {
      nameInput.value = compName;
      nameInput.readOnly = Boolean(lockInputs);
      nameInput.className = lockInputs ? lockedCls : baseEditableCls;
    }
    if (gstinInput) {
      gstinInput.value = compGstin;
      gstinInput.readOnly = Boolean(lockInputs);
      gstinInput.className = (lockInputs ? lockedCls : baseEditableCls) + ' uppercase';
    }
    if (addrInput) {
      addrInput.value = compAddr;
      addrInput.readOnly = Boolean(lockInputs);
      addrInput.className = lockInputs ? lockedCls : baseEditableCls;
    }

    if (lockBadge) {
      lockBadge.classList.toggle('d-none', !lockInputs);
    }
    if (clearBtn) {
      clearBtn.classList.toggle('d-none', !(lockInputs && !lockSearch));
    }
  }

  function onSettleCompanySearchChange(companyId) {
    const searchSel = document.getElementById('settle-company-search');
    if (!searchSel) return;
    if (!companyId) {
      applySettleCompanyFields({ companyId: '', name: '', gstin: '', address: '' }, false, false);
      return;
    }
    const opt = Array.from(searchSel.options).find(o => String(o.value) === String(companyId));
    if (!opt) return;
    applySettleCompanyFields({
      companyId: String(companyId),
      name: opt.getAttribute('data-name') || '',
      gstin: opt.getAttribute('data-gstin') || '',
      address: opt.getAttribute('data-address') || ''
    }, true, false);
  }

  function clearSettleCompanySearch() {
    applySettleCompanyFields({ companyId: '', name: '', gstin: '', address: '' }, false, false);
  }

  function refreshSettleCompanyDropdownOptions(companies) {
    if (!Array.isArray(companies)) return;
    const searchSel = document.getElementById('settle-company-search');
    if (searchSel) {
      searchSel.innerHTML = '<option value="">-- Search existing company or enter new details below --</option>';
      companies.forEach(c => {
        const opt = document.createElement('option');
        opt.value = String(c.id);
        opt.setAttribute('data-name', c.name || '');
        opt.setAttribute('data-gstin', c.gstin || '');
        opt.setAttribute('data-address', c.address || '');
        opt.textContent = c.gstin ? `${c.name} (${c.gstin})` : (c.name || '');
        searchSel.appendChild(opt);
      });
      if (window.jQuery && window.jQuery(searchSel).hasClass('select2-hidden-accessible')) {
        window.jQuery(searchSel).trigger('change.select2');
      }
    }
    const posCompSel = document.getElementById('pos-company-select');
    if (posCompSel) {
      const prevVal = posCompSel.value;
      const firstOpt = posCompSel.querySelector('option[value=""]')?.outerHTML || '<option value="">-- No Company / Walk-In --</option>';
      posCompSel.innerHTML = firstOpt;
      companies.forEach(c => {
        const opt = document.createElement('option');
        opt.value = String(c.id);
        opt.setAttribute('data-food-discount', c.food_discount || 'percentage');
        opt.setAttribute('data-food-value', String(c.food_value || 0));
        opt.textContent = c.name || '';
        posCompSel.appendChild(opt);
      });
      if (prevVal) posCompSel.value = prevVal;
    }
  }

  function onSettleModeRadioChange() {
    document.querySelectorAll('#settle-mode-grid .settle-mode-card').forEach(card => {
      const radio = card.querySelector('input[name="settle_billing_type"]');
      if (radio && radio.checked) {
        card.className = 'settle-mode-card border border-2 pms-border-indigo-500 pms-bg-indigo-50-60 rounded-3 pms-p-2-5 pms-cursor-pointer pms-transition-all d-flex flex-column justify-content-between';
      } else {
        card.className = 'settle-mode-card border pms-border-slate-200 bg-white pms-hover-bg-slate-50 rounded-3 pms-p-2-5 pms-cursor-pointer pms-transition-all d-flex flex-column justify-content-between';
      }
    });
  }

  function syncSettleModeUi(hasRoom, roomNo, forceDefaultSelection = false) {
    const optFolio = document.getElementById('opt-settle-folio');
    if (optFolio) optFolio.style.display = hasRoom ? 'flex' : 'none';

    document.querySelectorAll('#settle-mode-grid .settle-mode-note').forEach(noteEl => {
      const mName = noteEl.getAttribute('data-mode-name') || 'Selected mode';
      noteEl.textContent = (hasRoom && roomNo)
        ? `Paid via ${mName}. Attached to Room ${roomNo} as Paid.`
        : `Paid via ${mName} at counter.`;
    });

    if (hasRoom && roomNo) {
      if (forceDefaultSelection) {
        const folioRadio = document.querySelector('input[name="settle_billing_type"][value="Charged to Room Folio"]');
        if (folioRadio) folioRadio.checked = true;
      }
    } else {
      const checkedRadio = document.querySelector('input[name="settle_billing_type"]:checked');
      if (forceDefaultSelection || !checkedRadio || checkedRadio.value === 'Charged to Room Folio') {
        const adminRadios = Array.from(document.querySelectorAll('#settle-mode-grid .settle-admin-mode-radio'));
        const cashRadio = adminRadios.find(r => /cash/i.test(r.value)) || adminRadios[0];
        if (cashRadio) cashRadio.checked = true;
      }
    }

    onSettleModeRadioChange();
  }

  function onSettleRoomChange(roomId) {
    const sess = activeSettleSession;
    if (!sess) return;
    sess._settleRoomTouched = true;

    const sel = document.getElementById('settle-room-select');
    const opt = (sel && sel.selectedIndex >= 0 && roomId) ? sel.options[sel.selectedIndex] : null;
    const roomBlock = document.getElementById('settle-room-block');
    const guestLabel = document.getElementById('settle-guest-label');

    if (opt && roomId) {
      const roomNo = opt.getAttribute('data-room') || '';
      const guestName = opt.getAttribute('data-guest') || 'Guest';
      const compId = opt.getAttribute('data-company-id') || '';
      const compName = opt.getAttribute('data-company-name') || '';
      const compAddress = opt.getAttribute('data-company-address') || '';
      const roomGstin = opt.getAttribute('data-gstin') || '';
      const hasPriv = opt.getAttribute('data-has-privilege') === '1';
      const privNo = opt.getAttribute('data-priv-no') || '';
      const privFoodType = opt.getAttribute('data-priv-food-type') || 'percentage';
      const privFoodVal = parseFloat(opt.getAttribute('data-priv-food-val') || 0);
      const hasFoodDisc = opt.getAttribute('data-has-food-discount') === '1';
      const foodDiscType = opt.getAttribute('data-food-discount') || 'percentage';
      const foodDiscVal = parseFloat(opt.getAttribute('data-food-value') || 0);

      const dType = hasPriv
        ? (privFoodType || foodDiscType || 'percentage')
        : (hasFoodDisc ? (foodDiscType || 'percentage') : 'percentage');
      const dVal = hasPriv
        ? (privFoodVal || foodDiscVal || 0)
        : (hasFoodDisc ? (foodDiscVal || 0) : 0);

      const subtotal = Math.round(Number(sess.subtotal || 0));
      const dAmt = dVal > 0
        ? (dType === 'amount' ? Math.min(subtotal, Math.round(dVal)) : Math.round((subtotal * dVal) / 100))
        : 0;

      sess.room_id = roomId;
      sess.room_number = roomNo;
      sess.discount_type = dVal > 0 ? dType : null;
      sess.discount_percentage = (dType !== 'amount' && dVal > 0) ? dVal : 0;
      sess.discount_amount = dAmt;

      sess._overrideRoomId = roomId;
      sess._overrideCompanyId = compId;
      sess._overrideHasPriv = hasPriv ? 1 : 0;
      sess._overridePrivNo = hasPriv ? privNo : '';
      sess._overrideFoodDiscType = dType;
      sess._overrideFoodDiscVal = dVal > 0 ? dVal : 0;

      if (roomBlock) roomBlock.style.display = 'block';
      if (guestLabel) guestLabel.textContent = `Room ${roomNo} - ${guestName}${compName ? ' (' + compName + ')' : ''}`;
      const hasRoomCompData = Boolean(compId || compName || roomGstin || compAddress);
      applySettleCompanyFields({
        companyId: compId,
        name: compName,
        gstin: roomGstin,
        address: compAddress
      }, hasRoomCompData, hasRoomCompData);
      syncSettleModeUi(true, roomNo, true);
    } else {
      sess.room_id = null;
      sess.room_number = null;
      sess.discount_type = sess._origRoomId ? null : sess._origDiscountType;
      sess.discount_percentage = sess._origRoomId ? 0 : sess._origDiscountPct;
      sess.discount_amount = sess._origRoomId ? 0 : sess._origDiscountAmt;

      sess._overrideRoomId = '';
      sess._overrideCompanyId = '';
      sess._overrideHasPriv = 0;
      sess._overridePrivNo = '';
      sess._overrideFoodDiscType = 'percentage';
      sess._overrideFoodDiscVal = 0;

      if (roomBlock) roomBlock.style.display = 'none';
      if (sess._origRoomId) {
        applySettleCompanyFields({ companyId: '', name: '', gstin: '', address: '' }, false, false);
      } else {
        const hasOrigCompData = Boolean(sess._origCompanyId || sess._origCompanyName || sess._origCustomerGstin || sess._origCompanyAddress);
        applySettleCompanyFields({
          companyId: sess._origCompanyId || '',
          name: sess._origCompanyName || '',
          gstin: sess._origCustomerGstin || '',
          address: sess._origCompanyAddress || ''
        }, hasOrigCompData, hasOrigCompData);
      }
      syncSettleModeUi(false, null, false);
    }

    onSettleUniversalDiscountChange();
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
        rowSettleDisc.classList.remove('d-none');
        const discRate = sess.discount_type === 'amount' ? `₹${discAmt.toLocaleString('en-IN')}` : `${Number(sess.discount_percentage || 0)}%`;
        if (document.getElementById('settle-disc-rate-val')) document.getElementById('settle-disc-rate-val').textContent = discRate;
        if (document.getElementById('settle-disc-val')) document.getElementById('settle-disc-val').textContent = '- ₹ ' + discAmt.toLocaleString('en-IN');
      } else {
        rowSettleDisc.classList.add('d-none');
      }
    }

    const rowSettleUniv = document.getElementById('row-settle-universal-discount');
    if (rowSettleUniv) {
      if (uAmt > 0) {
        rowSettleUniv.classList.remove('d-none');
        if (document.getElementById('settle-univ-disc-rate-val')) document.getElementById('settle-univ-disc-rate-val').textContent = uLabel;
        if (document.getElementById('settle-univ-disc-val-display')) document.getElementById('settle-univ-disc-val-display').textContent = '- ₹ ' + uAmt.toLocaleString('en-IN');
      } else {
        rowSettleUniv.classList.add('d-none');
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
    if (activeSessionMode === 'takeaway') {
      return printRunningTakeawayBill();
    }
    return printRunningTableBill();
  }

  async function printRunningTakeawayBill() {
    if (!selectedTakeawayKey || !takeawaySessions[selectedTakeawayKey]) {
      alert('No active KOTs found for this Takeaway order.');
      return;
    }
    const sess = takeawaySessions[selectedTakeawayKey];
    const billingMode = (currentBillingType === 'Digital UPI / Card Paid') ? 'Digital UPI / Card Paid' : 'Cash Paid';
    await executeDirectSessionSettlement('takeaway', selectedTakeawayKey, billingMode, sess);
  }

  async function printRunningTableBill() {
    if (!selectedTableId || !tableSessions[selectedTableId]) {
      alert('No active KOTs found for this table.');
      return;
    }
    const sess = tableSessions[selectedTableId];
    const hasLinkedRoom = !!(sess.room_id || sess.room_number);
    let billingMode = 'Cash Paid';
    if (hasLinkedRoom) {
      billingMode = (currentBillingType === 'Cash Paid' || currentBillingType === 'Digital UPI / Card Paid')
        ? currentBillingType
        : 'Charged to Room Folio';
    } else if (currentBillingType === 'Digital UPI / Card Paid') {
      billingMode = 'Digital UPI / Card Paid';
    }
    await executeDirectSessionSettlement('table', selectedTableId, billingMode, sess);
  }

  async function printRunningRoomBill() {
    if (!selectedRoomId || !roomSessions[selectedRoomId]) {
      alert('No active KOTs found for this room.');
      return;
    }
    const sess = roomSessions[selectedRoomId];
    const billingMode = (currentBillingType === 'Cash Paid' || currentBillingType === 'Digital UPI / Card Paid')
      ? currentBillingType
      : 'Charged to Room Folio';
    await executeDirectSessionSettlement('room', selectedRoomId, billingMode, sess);
  }

  async function executeDirectSessionSettlement(mode, targetId, billingMode, sess) {
    const endpoint = mode === 'room'
      ? `{{ url('pos/rooms') }}/${targetId}/settle`
      : (mode === 'takeaway'
        ? `{{ url('pos/takeaway') }}/${encodeURIComponent(targetId)}/settle`
        : `{{ url('pos/tables') }}/${targetId}/settle`);

    const cUnivType = document.getElementById('pos-univ-disc-type')?.value || 'percentage';
    const cUnivVal = parseFloat(document.getElementById('pos-univ-disc-val')?.value || 0);
    const uType = Number(sess?.universal_discount_value || 0) > 0 ? (sess.universal_discount_type || cUnivType) : cUnivType;
    const uVal = cUnivVal > 0 ? cUnivVal : (parseFloat(sess?.universal_discount_value || 0) || 0);

    try {
      const billBtn = document.getElementById('btn-sess-bill-print');
      if (billBtn) billBtn.disabled = true;

      const res = await fetch(endpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          action: 'generate_bill',
          billing_type: 'Pending Settlement',
          customer_gstin: sess?.customer_gstin || null,
          has_privilege_card: document.getElementById('pos-has-privilege')?.checked ? 1 : 0,
          privilege_card_no: document.getElementById('pos-priv-no')?.value?.trim() || sess?.privilege_card_no || null,
          company_id: document.getElementById('pos-company-select')?.value || sess?.company_id || null,
          food_discount_type: document.getElementById('pos-priv-food-type')?.value || 'percentage',
          food_discount_value: parseFloat(document.getElementById('pos-priv-food-val')?.value || 0),
          universal_discount_type: uType,
          universal_discount_value: uVal
        })
      });

      const data = await res.json();
      if (billBtn) billBtn.disabled = false;

      if (data.success && data.bill) {
        showKotModal(data.bill);

        if (data.roomSessions) roomSessions = data.roomSessions;
        if (data.tableSessions) tableSessions = data.tableSessions;
        if (data.takeawaySessions) takeawaySessions = data.takeawaySessions;
        if (Array.isArray(data.unsettledBills)) unsettledBills = data.unsettledBills;
        if (mode === 'room') {
          updateRoomCardsDom();
        } else if (mode === 'table') {
          updateTablePillsDom();
        }
        syncRightTabsAndGrids();
        renderActiveTableSessionBox();
        renderCart();
        updateRoomPickerNote();
        updateActiveTableIndicator();
      } else {
        alert(data.message || 'Could not generate bill.');
      }
    } catch (err) {
      console.error(err);
      const billBtn = document.getElementById('btn-sess-bill-print');
      if (billBtn) billBtn.disabled = false;
      alert('Network or server error while generating settle bill.');
    }
  }

  function closeTableSettleModal() {
    document.getElementById('table-settle-modal').style.display = 'none';
  }

  async function confirmTableSettlement() {
    if (activeSettleMode === 'room' && !selectedRoomId) return;
    if (activeSettleMode === 'table' && !selectedTableId) return;
    if (activeSettleMode === 'takeaway' && !selectedTakeawayKey) return;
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

      const compNameVal = document.getElementById('settle-company-name')?.value?.trim() || '';
      const gstinVal = document.getElementById('settle-customer-gstin')?.value?.trim()?.toUpperCase() || '';
      const compAddrVal = document.getElementById('settle-company-address')?.value?.trim() || '';
      const searchCompIdVal = document.getElementById('settle-company-search')?.value || '';
      const targetEndpoint = (activeSettleMode === 'room')
        ? `{{ url('pos/rooms') }}/${selectedRoomId}/settle`
        : (activeSettleMode === 'takeaway'
          ? `{{ url('pos/takeaway') }}/${encodeURIComponent(selectedTakeawayKey)}/settle`
          : `{{ url('pos/tables') }}/${selectedTableId}/settle`);

      const settleRoomEl = document.getElementById('settle-room-select');
      const useOverride = (activeSettleMode === 'table' && activeSettleSession?._settleRoomTouched);
      const resolvedCompId = useOverride
        ? (activeSettleSession._overrideCompanyId || searchCompIdVal || null)
        : (searchCompIdVal || activeSettleSession?.company_id || document.getElementById('pos-company-select')?.value || null);
      const settlePayload = {
        action: 'settle',
        billing_type: selectedMode,
        customer_gstin: gstinVal || null,
        company_name: compNameVal || null,
        company_address: compAddrVal || null,
        has_privilege_card: useOverride ? (activeSettleSession._overrideHasPriv ? 1 : 0) : (document.getElementById('pos-has-privilege')?.checked ? 1 : 0),
        privilege_card_no: useOverride ? (activeSettleSession._overridePrivNo || null) : (document.getElementById('pos-priv-no')?.value?.trim() || null),
        company_id: resolvedCompId,
        food_discount_type: useOverride ? (activeSettleSession._overrideFoodDiscType || 'percentage') : (document.getElementById('pos-priv-food-type')?.value || 'percentage'),
        food_discount_value: useOverride ? Number(activeSettleSession._overrideFoodDiscVal || 0) : parseFloat(document.getElementById('pos-priv-food-val')?.value || 0),
        universal_discount_type: document.getElementById('settle-univ-disc-type')?.value || 'percentage',
        universal_discount_value: parseFloat(document.getElementById('settle-univ-disc-val')?.value || 0)
      };
      if (activeSettleMode === 'table' && settleRoomEl) {
        settlePayload.room_id = settleRoomEl.value || null;
      }

      const res = await fetch(targetEndpoint, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-TOKEN": "{{ csrf_token() }}",
          "Accept": "application/json"
        },
        body: JSON.stringify(settlePayload)
      });

      const data = await res.json();
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check"></i> Confirm Settlement & Print Final Bill';
      }

      if (data.success) {
        if (Array.isArray(data.companies)) {
          refreshSettleCompanyDropdownOptions(data.companies);
        }
        closeTableSettleModal();

        // Instantly print Single Consolidated Final Guest Bill without preview modal
        showKotModal(data.bill, {
          autoPrintOnly: true,
          printMode: 'guest',
        });

        if (activeSettleMode === 'room') {
          if (data.roomSessions) {
            roomSessions = data.roomSessions;
          } else {
            delete roomSessions[selectedRoomId];
          }
          if (data.takeawaySessions) takeawaySessions = data.takeawaySessions;
          if (Array.isArray(data.unsettledBills)) unsettledBills = data.unsettledBills;
          updateRoomCardsDom();
        } else if (activeSettleMode === 'takeaway') {
          if (data.takeawaySessions) {
            takeawaySessions = data.takeawaySessions;
          } else {
            delete takeawaySessions[selectedTakeawayKey];
          }
          if (data.tableSessions) tableSessions = data.tableSessions;
          if (data.roomSessions) roomSessions = data.roomSessions;
          if (Array.isArray(data.unsettledBills)) unsettledBills = data.unsettledBills;
          selectedTakeawayKey = null;
          const twNoteEl = document.getElementById('pos-takeaway-note');
          if (twNoteEl) twNoteEl.value = '';
        } else {
          if (data.tableSessions) {
            tableSessions = data.tableSessions;
          } else {
            delete tableSessions[selectedTableId];
          }
          if (data.takeawaySessions) takeawaySessions = data.takeawaySessions;
          if (Array.isArray(data.unsettledBills)) unsettledBills = data.unsettledBills;
          selectedTableId = null;
          const kbTblSel = document.getElementById('pos-kb-table-select');
          if (kbTblSel) kbTblSel.value = '';
          updateTablePillsDom();
        }
        syncRightTabsAndGrids();
        renderActiveTableSessionBox();
        renderCart();
        updateRoomPickerNote();
        updateActiveTableIndicator();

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
      : (activeSessionMode === 'takeaway' && selectedTakeawayKey
        ? takeawaySessions[selectedTakeawayKey]
        : (selectedTableId ? tableSessions[selectedTableId] : null));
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
          <div class="bg-white border border-2 pms-border-indigo-400 rounded-3 pms-p-3 shadow-sm pms-space-y-2-5">
            <div class="d-flex flex-wrap align-items-center justify-content-between pms-gap-1-5 border-bottom pms-border-indigo-100 pb-2">
              <div class="d-flex align-items-center pms-gap-1-5">
                <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-indigo-600 text-white pms-text-10px fw-bolder d-flex align-items-center justify-content-center">#${idx + 1}</span>
                <span class="font-monospace fw-bold pms-text-11px pms-text-slate-900">${escapeHtml(k.order_number)}</span>
                <span class="pms-text-10px fw-bold pms-text-indigo-700 pms-bg-indigo-50 pms-px-1-5 pms-py-0-5 rounded-1">Editing</span>
              </div>
              <button type="button" onclick="closeInlineEditKot()" class="px-2 pms-py-0-5 pms-text-10-5px fw-bold pms-text-slate-600 pms-bg-slate-100 pms-hover-bg-slate-200 rounded-1 pms-cursor-pointer">
                Cancel
              </button>
            </div>

            <div class="pms-divide-y pms-divide-slate-100 pms-text-11px">
              ${activeEditingKotItems.length === 0
                ? `<div class="text-center pms-py-3 pms-text-xs pms-text-rose-500 fw-bold">No items left. Add an item below or click Cancel.</div>`
                : activeEditingKotItems.map((it, itemIdx) => `
                  <div class="pms-py-1-5 d-flex align-items-center justify-content-between gap-2">
                    <div class="pms-min-w-0 pms-flex-1">
                      <span class="fw-bold pms-text-slate-900 text-truncate d-block">${escapeHtml(it.name)}</span>
                      ${it.instructions ? `<div class="pms-text-9-5px pms-text-slate-400 fst-italic">${escapeHtml(it.instructions)}</div>` : ''}
                    </div>
                    <div class="d-flex align-items-center pms-gap-1-5 flex-shrink-0">
                      <div class="d-flex align-items-center border pms-border-slate-200 rounded-2 overflow-hidden pms-bg-slate-50">
                        <button type="button" onclick="changeEditKotQty(${itemIdx}, -1)" class="pms-w-6 pms-h-6 d-flex align-items-center justify-content-center fw-bold pms-text-slate-700 pms-hover-bg-slate-200 pms-cursor-pointer">-</button>
                        <input type="number" min="1" value="${it.quantity}" onchange="setEditKotQty(${itemIdx}, this.value)" class="pms-w-10 pms-h-6 text-center font-monospace fw-bold pms-text-11px pms-text-slate-900 bg-white border-start border-end pms-border-slate-200 pms-focus-outline-none">
                        <button type="button" onclick="changeEditKotQty(${itemIdx}, 1)" class="pms-w-6 pms-h-6 d-flex align-items-center justify-content-center fw-bold pms-text-slate-700 pms-hover-bg-slate-200 pms-cursor-pointer">+</button>
                      </div>
                      <button type="button" onclick="removeEditKotItem(${itemIdx})" class="pms-w-6 pms-h-6 rounded-2 pms-text-rose-500 pms-hover-bg-rose-50 border pms-border-rose-200 d-flex align-items-center justify-content-center pms-cursor-pointer" title="Delete item">
                        <i class="fa-solid fa-trash-can pms-text-10px"></i>
                      </button>
                    </div>
                  </div>
                `).join('')}
            </div>

            <div class="pt-2 border-top pms-border-slate-100 pms-space-y-2">
              <div class="d-flex align-items-center pms-gap-1-5">
                <select id="inline-edit-kot-add-select" class="pms-flex-1 pms-min-w-0 pms-h-8 px-2 pms-text-11px fw-medium rounded-2 border pms-border-slate-300 bg-white pms-focus-outline-none pms-focus-border-indigo-500">
                  ${menuOptionsHtml}
                </select>
                <button type="button" onclick="addDishToEditKot('inline-edit-kot-add-select')" class="pms-px-2-5 pms-h-8 rounded-2 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-11px fw-bold d-flex align-items-center gap-1 pms-cursor-pointer flex-shrink-0">
                  <i class="fa-solid fa-plus pms-text-9px"></i> Add
                </button>
              </div>
              <div class="d-flex align-items-center justify-content-end pms-gap-1-5">
                <button type="button" onclick="closeInlineEditKot()" class="pms-px-3 pms-py-1-5 rounded-2 pms-text-11px fw-bold pms-text-slate-600 bg-white border pms-border-slate-200 pms-hover-bg-slate-50 pms-cursor-pointer">
                  Cancel
                </button>
                <button type="button" id="btn-save-edit-kot" onclick="saveEditKot()" class="pms-px-3 pms-py-1-5 rounded-2 pms-text-11px fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 pms-cursor-pointer d-flex align-items-center gap-1">
                  <i class="fa-solid fa-check pms-text-10px"></i> Update KOT
                </button>
              </div>
            </div>
          </div>
        `;
        return;
      }

      html += `
        <div class="bg-white border pms-border-amber-200-80 rounded-3 pms-p-2-5 shadow-sm pms-space-y-2">
          <div class="d-flex flex-wrap align-items-center justify-content-between pms-gap-1-5 border-bottom pms-border-slate-100 pms-pb-1-5">
            <div class="d-flex align-items-center pms-gap-1-5">
              <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-amber-100 pms-text-amber-800 pms-text-10px fw-bolder d-flex align-items-center justify-content-center">#${idx + 1}</span>
              <span class="font-monospace fw-bold pms-text-11px pms-text-slate-900">${escapeHtml(k.order_number)}</span>
              <span class="pms-text-10px pms-text-slate-400 fw-medium"><i class="fa-regular fa-clock pms-text-9px"></i> ${k.time}</span>
            </div>
            <div class="d-flex align-items-center pms-gap-1-5">
              <button type="button" onclick="toggleInlineEditKot(${k.id})" class="px-2 pms-py-0-5 pms-text-10-5px fw-bold pms-text-indigo-700 pms-bg-indigo-50 pms-hover-bg-indigo-100 border pms-border-indigo-200 rounded-1 pms-transition-colors pms-cursor-pointer d-flex align-items-center gap-1" title="Edit items in this KOT">
                <i class="fa-solid fa-pen-to-square pms-text-9px"></i> Edit KOT
              </button>
              <button type="button" onclick="reprintOrderKot(${k.id})" class="px-2 pms-py-0-5 pms-text-10-5px fw-bold pms-text-slate-700 pms-bg-slate-50 pms-hover-bg-slate-100 border pms-border-slate-200 rounded-1 pms-transition-colors pms-cursor-pointer d-flex align-items-center gap-1" title="Print KOT Slip">
                <i class="fa-solid fa-print pms-text-9px pms-text-indigo-600"></i> Print
              </button>
              <button type="button" onclick="deleteFullKot(${k.id}, '${escapeHtml(k.order_number)}')" class="px-2 pms-py-0-5 pms-text-10-5px fw-bold pms-text-rose-700 pms-bg-rose-50 pms-hover-bg-rose-100 border pms-border-rose-200 rounded-1 pms-transition-colors pms-cursor-pointer d-flex align-items-center gap-1" title="Delete entire KOT with remarks">
                <i class="fa-solid fa-trash-can pms-text-9px"></i> Delete KOT
              </button>
            </div>
          </div>
          <div class="pms-divide-y pms-divide-slate-100 pms-text-11px">
            ${kotItems.map(it => {
              const resolvedId = it.id || (sess.raw_items || []).find(r => r.kot_id == k.id && r.item_name == it.item_name && r.id)?.id || 0;
              return `
                <div class="pms-py-1-5 d-flex justify-content-between align-items-center gap-2">
                  <div class="pms-min-w-0">
                    <span class="fw-bold pms-text-slate-900 text-truncate d-block">${escapeHtml(it.item_name)}</span>
                    ${it.instructions ? `<div class="pms-text-9-5px pms-text-amber-700 fst-italic">Note: ${escapeHtml(it.instructions)}</div>` : ''}
                  </div>
                  <div class="d-flex align-items-center pms-gap-1-5 flex-shrink-0">
                    <span class="px-2 pms-py-0-5 pms-bg-amber-100 pms-text-amber-900 font-monospace fw-bolder pms-text-10-5px rounded-1">Qty: ${it.quantity}</span>
                    <button type="button" onclick="cancelKotItem(${k.id}, ${resolvedId}, '${escapeHtml(it.item_name)}')" class="pms-px-1-5 pms-py-0-5 pms-text-10px fw-bold pms-text-rose-600 pms-hover-text-rose-800 pms-bg-rose-50 pms-hover-bg-rose-100 border pms-border-rose-200 rounded-1 pms-transition-colors pms-cursor-pointer d-flex align-items-center gap-1" title="Cancel this item from KOT">
                      <i class="fa-solid fa-trash-can pms-text-9px"></i> Cancel
                    </button>
                  </div>
                </div>
              `;
            }).join('')}
          </div>
        </div>
      `;
    });

    container.innerHTML = html || '<div class="text-center pms-text-slate-400 pms-py-3 pms-text-xs">No active KOT items found.</div>';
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

  // Delete entire KOT ticket with mandatory reason/remarks
  async function deleteFullKot(orderId, kotNumber) {
    let remarks = '';
    if (typeof Swal !== 'undefined') {
      const result = await Swal.fire({
        title: `Delete ${kotNumber}?`,
        text: 'Please write why you are deleting this KOT. All items will be cancelled & stock restored.',
        icon: 'warning',
        input: 'textarea',
        inputPlaceholder: 'Enter delete reason / remarks (required)...',
        inputAttributes: { 'aria-label': 'Delete KOT Remarks' },
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Delete Full KOT',
        cancelButtonText: 'Keep KOT',
        preConfirm: (val) => {
          const trimmed = (val || '').trim();
          if (trimmed.length < 2) {
            Swal.showValidationMessage('Please enter remarks (reason) before deleting the KOT.');
            return false;
          }
          return trimmed;
        }
      });
      if (!result.isConfirmed || !result.value) return;
      remarks = result.value;
    } else {
      const p = prompt(`Enter reason / remarks for deleting ${kotNumber}:`);
      if (!p || p.trim().length < 2) return;
      remarks = p.trim();
    }

    try {
      const resp = await fetch(`{{ url('pos/orders') }}/${orderId}/delete-kot`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json',
        },
        body: JSON.stringify({ remarks })
      });
      const data = await resp.json();
      if (!resp.ok || !data.success) {
        alert(data.message || 'Failed to delete KOT.');
        return;
      }

      tableSessions = data.tableSessions || {};
      if (data.roomSessions) roomSessions = data.roomSessions;
      if (data.takeawaySessions) takeawaySessions = data.takeawaySessions;
      if (Array.isArray(data.unsettledBills)) unsettledBills = data.unsettledBills;
      if (Array.isArray(data.allTables)) {
        allTablesData = data.allTables;
      }

      if (activeSessionMode === 'room') {
        if (!roomSessions[selectedRoomId]) {
          closeRunningKotsModal();
          toggleInlineKotsSection(false);
        }
      } else if (activeSessionMode === 'takeaway') {
        if (!takeawaySessions[selectedTakeawayKey]) {
          closeRunningKotsModal();
          toggleInlineKotsSection(false);
          selectedTakeawayKey = null;
        }
      } else if (data.table_released || !tableSessions[selectedTableId]) {
        closeRunningKotsModal();
        toggleInlineKotsSection(false);
        selectedTableId = null;
      }

      try { updateTablePillsDom(); } catch (err) { console.error('updateTablePillsDom:', err); }
      try { updateRoomCardsDom(); } catch (err) { console.error('updateRoomCardsDom:', err); }
      try { syncRightTabsAndGrids(); } catch (err) { console.error('syncRightTabsAndGrids:', err); }
      try { renderActiveTableSessionBox(); } catch (err) { console.error('renderActiveTableSessionBox:', err); }
      try { renderCart(); } catch (err) { console.error('renderCart:', err); }

      if ((activeSessionMode === 'room' && selectedRoomId && roomSessions[selectedRoomId])
          || (activeSessionMode === 'takeaway' && selectedTakeawayKey && takeawaySessions[selectedTakeawayKey])
          || (selectedTableId && tableSessions[selectedTableId])) {
        toggleInlineKotsSection(true);
      }
    } catch (e) {
      console.error('deleteFullKot error:', e);
      alert('Error deleting KOT: ' + (e?.message || 'Network error'));
    }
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
        if (data.takeawaySessions) takeawaySessions = data.takeawaySessions;
        if (Array.isArray(data.unsettledBills)) unsettledBills = data.unsettledBills;
        if (Array.isArray(data.allTables)) {
          allTablesData = data.allTables;
        }

        if (activeSessionMode === 'room') {
          if (!roomSessions[selectedRoomId]) {
            closeRunningKotsModal();
            toggleInlineKotsSection(false);
          }
        } else if (activeSessionMode === 'takeaway') {
          if (!takeawaySessions[selectedTakeawayKey]) {
            closeRunningKotsModal();
            toggleInlineKotsSection(false);
            selectedTakeawayKey = null;
          }
        } else if (data.table_released || !tableSessions[selectedTableId]) {
          closeRunningKotsModal();
          toggleInlineKotsSection(false);
          selectedTableId = null;
        }

        try { updateTablePillsDom(); } catch (err) { console.error('updateTablePillsDom:', err); }
        try { updateRoomCardsDom(); } catch (err) { console.error('updateRoomCardsDom:', err); }
        try { syncRightTabsAndGrids(); } catch (err) { console.error('syncRightTabsAndGrids:', err); }
        try { renderActiveTableSessionBox(); } catch (err) { console.error('renderActiveTableSessionBox:', err); }
        try { renderCart(); } catch (err) { console.error('renderCart:', err); }

        if ((activeSessionMode === 'room' && selectedRoomId && roomSessions[selectedRoomId])
            || (activeSessionMode === 'takeaway' && selectedTakeawayKey && takeawaySessions[selectedTakeawayKey])
            || (selectedTableId && tableSessions[selectedTableId])) {
          toggleInlineKotsSection(true);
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
    const isTakeawayMode = (activeSessionMode === 'takeaway' && selectedTakeawayKey && takeawaySessions[selectedTakeawayKey]);
    const sess = isRoomMode
      ? roomSessions[selectedRoomId]
      : (isTakeawayMode
        ? takeawaySessions[selectedTakeawayKey]
        : (selectedTableId ? tableSessions[selectedTableId] : null));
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
      list.innerHTML = `<div class="text-center py-3 pms-text-xs pms-text-rose-500 fw-bold">No items left in this KOT. Please add an item or cancel using the cancel item button.</div>`;
      return;
    }

    list.innerHTML = activeEditingKotItems.map((it, idx) => `
      <div class="d-flex align-items-center justify-content-between p-2 bg-white rounded-2 border pms-border-slate-200 pms-text-xs">
        <div class="pms-flex-1 pe-2">
          <div class="fw-bold pms-text-slate-800">${escapeHtml(it.name)}</div>
          ${it.instructions ? `<div class="pms-text-10px pms-text-slate-400 fst-italic">${escapeHtml(it.instructions)}</div>` : ''}
        </div>
        <div class="d-flex align-items-center gap-2">
          <div class="d-flex align-items-center border pms-border-slate-200 rounded-2 overflow-hidden pms-bg-slate-50">
            <button type="button" onclick="changeEditKotQty(${idx}, -1)" class="pms-w-6 pms-h-6 d-flex align-items-center justify-content-center fw-bold pms-text-slate-600 pms-hover-bg-slate-200 pms-cursor-pointer">-</button>
            <input type="number" min="1" value="${it.quantity}" onchange="setEditKotQty(${idx}, this.value)" class="pms-w-11 pms-h-6 text-center font-monospace fw-bold pms-text-xs pms-text-slate-900 bg-white border-start border-end pms-border-slate-200 pms-focus-outline-none">
            <button type="button" onclick="changeEditKotQty(${idx}, 1)" class="pms-w-6 pms-h-6 d-flex align-items-center justify-content-center fw-bold pms-text-slate-600 pms-hover-bg-slate-200 pms-cursor-pointer">+</button>
          </div>
          <button type="button" onclick="removeEditKotItem(${idx})" class="pms-w-6 pms-h-6 rounded-2 pms-text-rose-500 pms-hover-bg-rose-50 d-flex align-items-center justify-content-center pms-cursor-pointer" title="Remove item">
            <i class="fa-solid fa-trash-can pms-text-xs"></i>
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
        if (data.takeawaySessions) takeawaySessions = data.takeawaySessions;
        if (Array.isArray(data.unsettledBills)) unsettledBills = data.unsettledBills;
        if (data.allTables) allTablesData = data.allTables;

        closeEditKotModal();
        closeRunningKotsModal();
        updateTablePillsDom();
        updateRoomCardsDom();
        syncRightTabsAndGrids();
        renderActiveTableSessionBox();
        renderCart();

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

  function showKotModal(order, options = {}) {
    closeRunningKotsModal();
    activeKotOrder = order;
    const createdAt = order.created_at ? new Date(order.created_at) : new Date();
    const pad2 = n => String(n).padStart(2, '0');
    const dateTimeStr = `${pad2(createdAt.getDate())}-${pad2(createdAt.getMonth() + 1)}-${createdAt.getFullYear()} ${createdAt.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`;

    let destLabel = 'Table \\ Room :';
    let dest = order.order_type;
    if (order.order_type === 'Takeaway' && !order.table_id && !order.room_id && !order.room_number) {
      const rawTbl = String(order.table_number || '').trim();
      const rawNote = String(order.takeaway_note || '').trim()
        || (/^Takeaway:\s*/i.test(rawTbl) ? rawTbl.replace(/^Takeaway:\s*/i, '').trim() : '');
      if (rawNote) {
        destLabel = 'Note :';
        dest = rawNote;
      } else {
        destLabel = 'Takeaway / Walk-in Note';
        dest = '';
      }
    } else if (order.table_number) {
      dest = order.table_number;
      if (order.room_number) {
        dest += ` (Folio: Room ${order.room_number})`;
      }
    } else if (order.room_number) {
      dest = `Room ${order.room_number}`;
    } else if (order.takeaway_note) {
      destLabel = 'Note :';
      dest = order.takeaway_note;
    }

    const guestName = order.customer_name || 'Guest';
    const isKot = (order.is_kot === true || order.is_kot === 1);
    const billingType = isKot ? 'Pending Settlement' : (order.billing_type || 'Paid');
    const grandTotalFmt = Number(order.total_amount).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const notesStr = order.special_instructions ? `Instructions: ${order.special_instructions}` : 'Instructions: None';

    // Update Modal Title & Badge
    if (isKot) {
      document.getElementById('kot-modal-title').innerHTML = '<i class="fa-solid fa-kitchen-set pms-text-amber-400"></i> Kitchen Order Token (KOT Slip)';
      document.getElementById('kot-modal-subtitle').textContent = `Kitchen copy for order #${order.order_number}`;
      document.getElementById('kot-guest-badge-header').textContent = '*** KOT ORDER SUMMARY ***';
      document.getElementById('kot-kitchen-badge-header').textContent = `*** DUPLICATE COPY (FOR KITCHEN) - KOT #${order.kot_sequence || 1} ***`;
    } else {
      document.getElementById('kot-modal-title').innerHTML = '<i class="fa-solid fa-receipt pms-text-emerald-400"></i> Final POS Guest Bill &amp; Tax Invoice';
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
              <div class="fw-bold pms-text-slate-900">${escapeHtml(it.item_name)}</div>
              ${it.instructions ? `<div class="pms-text-9-5px fst-italic pms-text-slate-500">${escapeHtml(it.instructions)}</div>` : ''}
            </td>
            <td class="text-center fw-bold font-monospace py-1">${q}</td>
          </tr>
        `;
      }

      kitchenItemsHtml += `
        <tr>
          <td class="py-1">
            <div class="fw-bold pms-text-slate-900">${escapeHtml(it.item_name)}</div>
            ${it.instructions ? `<div class="pms-text-10px fw-bold pms-text-rose-700 pms-bg-rose-50 px-1 rounded-1 d-inline-block pms-mt-0-5">Note: ${escapeHtml(it.instructions)}</div>` : ''}
          </td>
          <td class="text-center fw-bolder pms-text-xs font-monospace py-1 pms-text-slate-900">${q}</td>
        </tr>
      `;
    });

    // Populate Guest Ticket
    document.getElementById('kot-guest-order-num').innerHTML = `<strong>${isKot ? 'KOT' : 'BILL'}: ${order.order_number}</strong>`;
    document.getElementById('kot-guest-time').textContent = `Date: ${dateTimeStr}`;
    const guestDestLblEl = document.getElementById('kot-guest-dest-label');
    if (guestDestLblEl) guestDestLblEl.textContent = destLabel;
    document.getElementById('kot-guest-dest').textContent = dest;
    document.getElementById('kot-guest-name').textContent = guestName;
    const guestBillingEl = document.getElementById('kot-guest-billing');
    if (guestBillingEl) guestBillingEl.textContent = billingType;

    // Show / hide GSTIN on guest bill (auto-fallback to company GSTIN if present)
    const gstinRow = document.getElementById('row-kot-guest-gstin');
    const gstinSpan = document.getElementById('kot-guest-gstin');
    const resolvedGstin = order.customer_gstin || order.company_gstin || order.company?.gstin || order.booking?.company?.gstin || order.booking?.company_gst || '';
    if (gstinRow && gstinSpan) {
      if (resolvedGstin) {
        gstinRow.style.display = 'block';
        gstinSpan.textContent = resolvedGstin;
      } else {
        gstinRow.style.display = 'none';
      }
    }

    const primaryTableWrap = document.getElementById('kot-guest-primary-table-wrap');
    const foodItemsSec = document.getElementById('kot-guest-food-items-section');
    const foodItemsTbody = document.getElementById('kot-guest-food-items-tbody');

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
            <td class="pms-py-0-5 fw-semibold pms-text-slate-900">${escapeHtml(it.item_name)}</td>
            <td class="pms-py-0-5 text-center font-monospace">${q}</td>
            <td class="pms-py-0-5 text-end font-monospace">${rate.toFixed(0)}</td>
            <td class="pms-py-0-5 text-end font-monospace fw-bold">${lineAmt.toFixed(0)}</td>
          </tr>
        `;
      }).join('');
      foodItemsSec.classList.remove('d-none');
    } else {
      if (primaryTableWrap) primaryTableWrap.style.display = 'block';
      if (foodItemsTbody) foodItemsTbody.innerHTML = '';
      if (foodItemsSec) foodItemsSec.classList.add('d-none');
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
          rowKotDisc.classList.remove('d-none');
          rowKotDisc.style.display = 'flex';
          const dLabel = order.discount_type === 'amount'
            ? `₹${discAmt.toLocaleString('en-IN')}`
            : `${Number(order.discount_percentage || 0)}%`;
          if (document.getElementById('kot-guest-discount-rate')) document.getElementById('kot-guest-discount-rate').textContent = dLabel;
          if (document.getElementById('kot-guest-discount-amount')) document.getElementById('kot-guest-discount-amount').textContent = discAmt.toLocaleString('en-IN');
        } else {
          rowKotDisc.classList.add('d-none');
          rowKotDisc.style.display = 'none';
        }
      }

      const univDiscAmt = Math.round(Number(order.universal_discount_amount || 0));
      const rowKotUnivDisc = document.getElementById('row-kot-guest-universal-discount');
      if (rowKotUnivDisc) {
        if (univDiscAmt > 0) {
          rowKotUnivDisc.classList.remove('d-none');
          rowKotUnivDisc.style.display = 'flex';
          const uLabel = (order.universal_discount_type === 'percentage' && Number(order.universal_discount_value || 0) > 0)
            ? `${Number(order.universal_discount_value)}%`
            : `₹${univDiscAmt.toLocaleString('en-IN')}`;
          if (document.getElementById('kot-guest-universal-discount-rate')) document.getElementById('kot-guest-universal-discount-rate').textContent = uLabel;
          if (document.getElementById('kot-guest-universal-discount-amount')) document.getElementById('kot-guest-universal-discount-amount').textContent = univDiscAmt.toLocaleString('en-IN');
        } else {
          rowKotUnivDisc.classList.add('d-none');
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
    document.getElementById('kot-kitchen-time').textContent = `Date: ${dateTimeStr}`;
    const kitchenDestLblEl = document.getElementById('kot-kitchen-dest-label');
    if (kitchenDestLblEl) kitchenDestLblEl.textContent = destLabel;
    document.getElementById('kot-kitchen-dest').textContent = dest;
    document.getElementById('kot-kitchen-name').textContent = guestName;
    const kbBillingEl = document.getElementById('kot-kitchen-billing');
    if (kbBillingEl) kbBillingEl.textContent = billingType;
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
    if (options && options.autoPrintOnly) {
      const printMode = options.printMode || (isKot ? 'kitchen' : 'guest');
      printThermalTicket(printMode);
    } else {
      document.getElementById('kot-modal').style.display = 'flex';
    }
  }

  function switchKotPreview(mode) {
    const tGuest = document.getElementById('kot-ticket-guest');
    const tKitchen = document.getElementById('kot-ticket-kitchen');
    const strip = document.getElementById('kot-tear-strip');
    const bBoth = document.getElementById('tab-kot-both');
    const bGuest = document.getElementById('tab-kot-guest');
    const bKitchen = document.getElementById('tab-kot-kitchen');

    [bBoth, bGuest, bKitchen].forEach(b => {
      if (b) b.className = 'pms-px-2-5 py-1 rounded-1 pms-text-11px fw-bold pms-text-slate-600 pms-hover-text-slate-900 pms-cursor-pointer pms-transition-all';
    });

    if (mode === 'guest') {
      if (tGuest) tGuest.style.display = 'block';
      if (tKitchen) tKitchen.style.display = 'none';
      if (strip) strip.style.display = 'none';
      if (bGuest) bGuest.className = 'pms-px-2-5 py-1 rounded-1 pms-text-11px fw-bold pms-bg-indigo-600 text-white shadow-sm pms-cursor-pointer pms-transition-all';
    } else if (mode === 'kitchen') {
      if (tGuest) tGuest.style.display = 'none';
      if (tKitchen) tKitchen.style.display = 'block';
      if (strip) strip.style.display = 'none';
      if (bKitchen) bKitchen.className = 'pms-px-2-5 py-1 rounded-1 pms-text-11px fw-bold pms-bg-indigo-600 text-white shadow-sm pms-cursor-pointer pms-transition-all';
    } else {
      if (tGuest) tGuest.style.display = 'block';
      if (tKitchen) tKitchen.style.display = 'block';
      if (strip) strip.style.display = 'block';
      if (bBoth) bBoth.className = 'pms-px-2-5 py-1 rounded-1 pms-text-11px fw-bold pms-bg-indigo-600 text-white shadow-sm pms-cursor-pointer pms-transition-all';
    }
  }

  function closeKotModal() {
    document.getElementById('kot-modal').style.display = 'none';
  }

  function printThermalTicket(mode = 'both') {
    const tGuest = document.getElementById('kot-ticket-guest');
    const tKitchen = document.getElementById('kot-ticket-kitchen');
    if (!tGuest || !tKitchen) return;

    if (window.__posPrintTimer) {
      clearTimeout(window.__posPrintTimer);
      window.__posPrintTimer = null;
    }
    document.querySelectorAll('iframe.pos-kot-print-frame, #kot-print-frame').forEach(el => el.remove());

    const isKotOrder = activeKotOrder && (activeKotOrder.is_kot === true || activeKotOrder.is_kot === 1);

    let jobs = [];
    if (mode === 'kitchen' || (isKotOrder && mode !== 'kot_and_guest')) {
      // KOT always prints strictly 1 copy everywhere
      jobs = [tKitchen.outerHTML];
    } else if (mode === 'guest') {
      // Bill prints as 2 completely separate single-copy jobs so thermal printer cuts each copy cleanly
      jobs = [tGuest.outerHTML, tGuest.outerHTML];
    } else if (mode === 'kot_and_guest') {
      jobs = [tKitchen.outerHTML, tGuest.outerHTML];
    } else {
      jobs = [tGuest.outerHTML, tGuest.outerHTML];
    }

    const thermalCss = `
      @page { size: 80mm auto; margin: 2mm 0 4mm 0; }
      body { font-family: Arial, Helvetica, sans-serif; padding: 4px 12px !important; font-size: 11px; color: #000; margin: 0 auto !important; width: 100%; max-width: 80mm; box-sizing: border-box; background: #fff; }
      * { color: #000 !important; background: transparent !important; border-color: #000 !important; box-sizing: border-box; }
      .kot-ticket-slip { display: block !important; width: 100% !important; max-width: 100% !important; margin: 0 auto !important; border: none !important; padding: 0 !important; overflow-wrap: break-word; word-break: break-word; }
      h3 { text-align: center; margin: 0 0 2px; font-size: 13.5px; font-weight: 700; text-transform: uppercase; }
      .text-center { text-align: center; }
      .text-end { text-align: right; }
      .fw-bold, .fw-bolder { font-weight: 700; }
      .font-monospace { font-family: monospace; }
      .d-flex { display: flex; }
      .justify-content-between { justify-content: space-between; }
      .d-none { display: none !important; }
      .leading-tight, .lh-sm { line-height: 1.3; }
      .text-uppercase { text-transform: uppercase; }
      .pms-space-y-0-5 > * + * { margin-top: 2px; }
      .pms-space-y-1 > * + * { margin-top: 4px; }
      .pms-w-10 { width: 40px; } .pms-w-14 { width: 56px; } .pms-w-16 { width: 64px; } .pms-w-20 { width: 80px; }
      .pms-text-10px { font-size: 10px; } .pms-text-10-5px { font-size: 10.5px; } .pms-text-11px { font-size: 11px; } .pms-text-xs { font-size: 12px; }
      .divider-line { border-bottom: 1px dashed #000; margin: 5px 0; }
      table { width: 100%; border-collapse: collapse; margin: 4px 0; font-size: 11px; }
      th, td { padding: 2.5px 0; vertical-align: top; }
      th { border-bottom: 1px dashed #000; font-weight: 700; }
      .print-cut-line { text-align: center; font-family: monospace; font-size: 10px; margin: 12px 0; }
      .page-break { display: block; page-break-after: always !important; break-after: page !important; height: 0; margin: 0; padding: 0; border: none; }
    `;

    const printRunId = Date.now();
    const runJob = (idx) => {
      if (idx >= jobs.length) return;

      const iframe = document.createElement('iframe');
      iframe.id = `kot-print-frame-${printRunId}-${idx}`;
      iframe.className = 'pos-kot-print-frame';
      iframe.style.position = 'fixed';
      iframe.style.right = '0';
      iframe.style.bottom = '0';
      iframe.style.width = '0';
      iframe.style.height = '0';
      iframe.style.border = '0';
      document.body.appendChild(iframe);

      const doc = iframe.contentWindow.document;
      doc.open();
      doc.write('<!DOCTYPE html><html><' + 'head><' + 'title>Thermal Ticket Copy ' + (idx + 1) + '</' + 'title><' + 'style>');
      doc.write(thermalCss);
      doc.write('</' + 'style></' + 'head><' + 'body>');
      doc.write(jobs[idx]);
      doc.write('<div style="height:6mm;"></div></' + 'body></' + 'html>');
      doc.close();

      let advanced = false;
      let sawBeforePrint = false;
      const triggerNext = (viaFallback = false) => {
        if (advanced) return;
        advanced = true;
        try {
          if (iframe.contentWindow) {
            iframe.contentWindow.onbeforeprint = null;
            iframe.contentWindow.onafterprint = null;
          }
        } catch (_) {}
        setTimeout(() => { try { iframe.remove(); } catch (_) {} }, 300);
        if (idx + 1 < jobs.length) {
          // Wait between separate single-copy jobs so the thermal printer finishes & cuts Copy 1 before Copy 2 starts
          const nextDelay = viaFallback ? 400 : 2200;
          window.__posPrintTimer = setTimeout(() => runJob(idx + 1), nextDelay);
        }
      };
      try {
        iframe.contentWindow.onbeforeprint = () => { sawBeforePrint = true; };
        iframe.contentWindow.onafterprint = () => triggerNext(false);
      } catch (_) {}

      setTimeout(() => {
        if (!iframe.contentWindow) return;
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
        // Firefox with print.always_print_silent=true often skips iframe afterprint/beforeprint
        if (/Firefox/i.test(navigator.userAgent)) {
          setTimeout(() => {
            if (!advanced && !sawBeforePrint) {
              triggerNext(true);
            }
          }, 2400);
        }
      }, 280);
    };

    runJob(0);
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
    highlightSelectedTablePill();

    // Start live terminal clock
    setInterval(() => {
      const clockSpan = document.querySelector('#pos-live-clock span:first-child');
      if (clockSpan) {
        const d = new Date();
        const pad = n => String(n).padStart(2, '0');
        clockSpan.textContent = `${pad(d.getDate())}-${pad(d.getMonth() + 1)}-${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
      }
    }, 1000);

    // Focus Code entry or Table selector cleanly on open
    setTimeout(() => {
      document.getElementById('pos-kb-table-select')?.focus();
    }, 80);
  });
</script>
@endpush
