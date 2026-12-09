@extends('frontoffice.layouts.app')

@section('title', 'Restaurant Report & Sales Register - Hotel Sagar Sonnet PMS')

@section('content')
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    <!-- Top Header Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-2xl bg-linear-to-br from-amber-500 to-orange-600 flex items-center justify-center text-white shadow-xs shrink-0">
            <i class="fa-solid fa-file-invoice-dollar text-base"></i>
          </div>
          <div>
            <div class="flex items-center gap-2.5 flex-wrap">
              <h1 class="text-base font-extrabold text-slate-900 tracking-tight m-0">Restaurant Report</h1>
              <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200/80">
                {{ $restaurantBills->count() + $roomServiceBills->count() }} Bills
              </span>
            </div>
            <p class="text-xs text-slate-500 font-medium mt-0.5 m-0">
              Latest bills shown first &bull; Restaurant (<strong>/RF</strong>) and Room Service (<strong>/RMF</strong>) settled food register with instant Room Transfer.
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
          
          <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/80 rounded-xl transition-all shadow-xs cursor-pointer" title="Export RF & RMF Bills to Excel">
            <i class="fa-solid fa-file-excel text-emerald-600"></i> Export Excel
          </a>
        </div>
      </div>
    </div>

    <!-- Filter Toolbar -->
    <div class="bg-white border border-slate-200/80 rounded-2xl p-3.5 sm:p-4 shadow-xs print:hidden">
      <form method="GET" action="{{ route('pos.restaurant-report') }}" id="food-settlement-filter-form" class="flex flex-wrap items-center gap-2.5">
        <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 text-xs font-bold text-slate-700 cursor-pointer hover:bg-slate-100">
          <input type="checkbox" name="zero_only" value="1" {{ $zeroOnly ? 'checked' : '' }} onchange="this.form.submit()" class="accent-rose-600 w-3.5 h-3.5 cursor-pointer">
          <span>Zero / Cancelled Only</span>
        </label>

        <select name="outlet" id="fs-outlet-select" onchange="this.form.submit()" class="h-9 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-700 focus:outline-none focus:border-indigo-500">
          <option value="all" {{ $outlet === 'all' ? 'selected' : '' }}>All Outlets (RF &amp; RMF)</option>
          <option value="RF" {{ $outlet === 'RF' ? 'selected' : '' }}>Restaurant (/RF)</option>
          <option value="RMF" {{ $outlet === 'RMF' ? 'selected' : '' }}>Room Service (/RMF)</option>
          <option value="TAKEAWAY" {{ $outlet === 'TAKEAWAY' ? 'selected' : '' }}>Takeaway Sale</option>
        </select>

        <select name="billing_type" onchange="this.form.submit()" class="h-9 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-700 focus:outline-none focus:border-indigo-500">
          <option value="all" {{ $billingType === 'all' ? 'selected' : '' }}>All Payment Modes</option>
          <option value="Charged to Room Folio" {{ $billingType === 'Charged to Room Folio' ? 'selected' : '' }}>Charged to Room Folio</option>
          <option value="Cash Paid" {{ $billingType === 'Cash Paid' ? 'selected' : '' }}>Cash Paid</option>
          <option value="Digital UPI / Card Paid" {{ $billingType === 'Digital UPI / Card Paid' ? 'selected' : '' }}>Digital UPI / Card Paid</option>
        </select>

        <select name="preset" onchange="onFoodSettlePresetChange(this)" class="h-9 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-700 focus:outline-none focus:border-indigo-500">
          <option value="today" {{ $preset === 'today' ? 'selected' : '' }}>Today</option>
          <option value="yesterday" {{ $preset === 'yesterday' ? 'selected' : '' }}>Yesterday</option>
          <option value="this_week" {{ $preset === 'this_week' ? 'selected' : '' }}>This Week</option>
          <option value="this_month" {{ $preset === 'this_month' ? 'selected' : '' }}>This Month</option>
          <option value="all" {{ $preset === 'all' ? 'selected' : '' }}>All Dates</option>
          @if($preset === 'custom')
            <option value="custom" selected>Custom Range</option>
          @endif
        </select>

        <div class="inline-flex items-center gap-1.5 h-9 px-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs">
          <span class="font-bold text-slate-500">From:</span>
          <input type="date" name="from_date" id="fs-from-date" value="{{ $fromDate }}" class="bg-transparent border-none font-mono font-bold text-xs text-slate-800 focus:outline-none">
        </div>

        <div class="inline-flex items-center gap-1.5 h-9 px-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs">
          <span class="font-bold text-slate-500">To:</span>
          <input type="date" name="to_date" id="fs-to-date" value="{{ $toDate }}" class="bg-transparent border-none font-mono font-bold text-xs text-slate-800 focus:outline-none">
        </div>

        <div class="relative flex-1 min-w-[200px]">
          <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
          <input type="text" name="search" value="{{ $search }}" placeholder="Search Bill #, Table, Room, Guest..." class="w-full h-9 pl-8 pr-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-medium">
        </div>

        <button type="submit" class="h-9 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold text-xs shadow-xs transition-all cursor-pointer">
          SHOW
        </button>

        <a href="{{ route('pos.restaurant-report') }}" class="h-9 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs inline-flex items-center gap-1">
          <i class="fa-solid fa-rotate-left text-[10px]"></i> Reset
        </a>
      </form>
    </div>

    <!-- Summary KPI Strip (Clickable to filter table) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
      <div onclick="filterByFoodSettlementKpi('RF')" class="bg-white rounded-2xl p-4 shadow-xs flex items-center justify-between cursor-pointer transition-all hover:shadow-md {{ $outlet === 'RF' ? 'border-2 border-indigo-500 ring-2 ring-indigo-200' : 'border border-indigo-100 hover:border-indigo-300' }}" title="Click to filter Restaurant (/RF) bills">
        <div>
          <div class="text-[11px] font-bold uppercase text-indigo-500">Restaurant (/RF)</div>
          <div class="text-lg font-black font-mono text-indigo-700 mt-0.5">₹ {{ number_format(round($kpiRfBillTotal ?? $restaurantBillTotal), 0) }}</div>
          <div class="text-[11px] text-slate-500">{{ $kpiRfCount ?? $restaurantBills->count() }} Bill(s) &bull; Net: ₹{{ number_format(round($kpiRfNetTotal ?? $restaurantNetTotal), 0) }}</div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center"><i class="fa-solid fa-chair"></i></div>
      </div>

      <div onclick="filterByFoodSettlementKpi('RMF')" class="bg-white rounded-2xl p-4 shadow-xs flex items-center justify-between cursor-pointer transition-all hover:shadow-md {{ $outlet === 'RMF' ? 'border-2 border-emerald-500 ring-2 ring-emerald-200' : 'border border-emerald-100 hover:border-emerald-300' }}" title="Click to filter Room Service (/RMF) bills">
        <div>
          <div class="text-[11px] font-bold uppercase text-emerald-600">Room Service (/RMF)</div>
          <div class="text-lg font-black font-mono text-emerald-700 mt-0.5">₹ {{ number_format(round($kpiRmfBillTotal ?? $roomBillTotal), 0) }}</div>
          <div class="text-[11px] text-slate-500">{{ $kpiRmfCount ?? $roomServiceBills->count() }} Bill(s) &bull; Net: ₹{{ number_format(round($kpiRmfNetTotal ?? $roomNetTotal), 0) }}</div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-bell-concierge"></i></div>
      </div>

      <div onclick="filterByFoodSettlementKpi('TAKEAWAY')" class="bg-white rounded-2xl p-4 shadow-xs flex items-center justify-between cursor-pointer transition-all hover:shadow-md {{ $outlet === 'TAKEAWAY' ? 'border-2 border-orange-500 ring-2 ring-orange-200' : 'border border-orange-200/80 hover:border-orange-300' }}" title="Click to filter Takeaway Sale bills">
        <div>
          <div class="text-[11px] font-bold uppercase text-orange-600">Takeaway Sale</div>
          <div class="text-lg font-black font-mono text-orange-700 mt-0.5">₹ {{ number_format(round($takeawayBillTotal ?? 0), 0) }}</div>
          <div class="text-[11px] text-slate-500">{{ $takeawayCount ?? 0 }} Bill(s) &bull; Net: ₹{{ number_format(round($takeawayNetTotal ?? 0), 0) }}</div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center"><i class="fa-solid fa-bag-shopping"></i></div>
      </div>

      <div onclick="filterByFoodSettlementKpi('all')" class="bg-white rounded-2xl p-4 shadow-xs flex items-center justify-between cursor-pointer transition-all hover:shadow-md {{ $outlet === 'all' ? 'border-2 border-amber-500 ring-2 ring-amber-200' : 'border border-amber-200 hover:border-amber-300' }}" title="Click to show all RF + RMF bills">
        <div>
          <div class="text-[11px] font-bold uppercase text-amber-600">Grand Bill Amount</div>
          <div class="text-lg font-black font-mono text-amber-700 mt-0.5">₹ {{ number_format(round($kpiGrandBillTotal ?? $grandBillTotal), 0) }}</div>
          <div class="text-[11px] text-slate-500">Combined RF + RMF Total</div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center"><i class="fa-solid fa-indian-rupee-sign"></i></div>
      </div>
    </div>

    <script>
      function filterByFoodSettlementKpi(outletVal) {
        const sel = document.getElementById('fs-outlet-select');
        const form = document.getElementById('food-settlement-filter-form');
        if (sel) sel.value = outletVal;
        if (form) form.submit();
      }
    </script>

    {{-- SECTION 1: RESTAURANT (/RF) / TAKEAWAY --}}
    @if($outlet === 'all' || $outlet === 'RF' || $outlet === 'TAKEAWAY')
      <div class="bg-white border border-indigo-200/80 rounded-2xl shadow-xs overflow-hidden">
        <div class="bg-gradient-to-r from-indigo-50 to-white px-4 py-3 border-b border-indigo-100 flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-xs"><i class="fa-solid {{ $outlet === 'TAKEAWAY' ? 'fa-bag-shopping' : 'fa-chair' }}"></i></span>
            <div>
              <h2 class="text-xs sm:text-sm font-black text-indigo-950 m-0 uppercase tracking-wide">{{ $outlet === 'TAKEAWAY' ? 'Takeaway Sale (/RF)' : 'Restaurant (/RF)' }}</h2>
              <p class="text-[11px] text-indigo-600/80 m-0 font-medium">{{ $outlet === 'TAKEAWAY' ? 'Takeaway Bills Only • Transfer to Guest Room if requested' : 'Table Dine-In & Takeaway Bills • Transfer to Guest Room if requested' }}</p>
            </div>
          </div>
          <div class="text-xs font-mono font-black text-indigo-800 bg-white px-3 py-1 rounded-xl border border-indigo-200">
            Subtotal: ₹ {{ number_format(round($restaurantBillTotal), 0) }} ({{ $restaurantBills->count() }} Bills)
          </div>
        </div>

        <div class="overflow-x-auto p-3">
          <table class="w-full text-left border-collapse text-xs border border-slate-200 rounded-xl overflow-hidden">
            <thead>
              <tr class="bg-slate-100/90 text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                <th class="py-2.5 px-3.5 border border-slate-200 whitespace-nowrap">Bill No</th>
                <th class="py-2.5 px-3.5 border border-slate-200 whitespace-nowrap">Date &amp; Time</th>
                <th class="py-2.5 px-3.5 border border-slate-200 whitespace-nowrap">Table</th>
                <th class="py-2.5 px-3.5 border border-slate-200 whitespace-nowrap">Guest &amp; Payment</th>
                <th class="py-2.5 px-3.5 border border-slate-200 min-w-[180px]">Remarks</th>
                <th class="py-2.5 px-3.5 border border-slate-200 text-right whitespace-nowrap">Net Amount</th>
                <th class="py-2.5 px-3.5 border border-slate-200 text-right whitespace-nowrap">Bill Amount</th>
                <th class="py-2.5 px-3.5 border border-slate-200 text-center whitespace-nowrap print:hidden">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse($restaurantBills as $row)
                <tr class="even:bg-slate-50/40 hover:bg-indigo-50/30 transition-colors {{ $row->is_zero ? 'bg-rose-50/50 text-rose-600' : 'text-slate-800' }}">
                  <td class="py-2.5 px-3.5 border border-slate-200 font-mono font-black whitespace-nowrap">
                    {{ $row->bill_no }}
                    @if($row->is_zero)
                      <span class="ml-1 px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[9px] font-black uppercase">Cancelled</span>
                    @endif
                  </td>
                  <td class="py-2.5 px-3.5 border border-slate-200 font-mono whitespace-nowrap">
                    <div class="font-bold">{{ $row->bill_date }}</div>
                    <div class="text-[10px] opacity-75">{{ $row->bill_time }}</div>
                  </td>
                  <td class="py-2.5 px-3.5 border border-slate-200 font-bold whitespace-nowrap">{{ $row->table_or_room }}</td>
                  <td class="py-2.5 px-3.5 border border-slate-200 whitespace-nowrap">
                    <div class="font-bold">{{ $row->guest_name }}</div>
                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $row->is_zero ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                      {{ $row->is_transferred ? 'Transferred to Room' : $row->billing_type }}
                    </span>
                  </td>
                  <td class="py-2.5 px-3.5 border border-slate-200 text-[11px] font-medium {{ $row->is_zero ? 'text-rose-600 font-bold' : 'text-slate-500' }}">
                    {{ $row->remarks ?: '-' }}
                  </td>
                  <td class="py-2.5 px-3.5 border border-slate-200 text-right font-mono font-bold whitespace-nowrap">₹ {{ number_format(round($row->net_amount), 0) }}</td>
                  <td class="py-2.5 px-3.5 border border-slate-200 text-right font-mono font-black whitespace-nowrap">₹ {{ number_format(round($row->bill_amount), 0) }}</td>
                  <td class="py-2.5 px-3.5 border border-slate-200 text-center whitespace-nowrap print:hidden">
                    <div class="inline-flex items-center justify-center gap-1.5">
                      @if(!$row->is_zero)
                        <button type="button"
                                onclick="printFoodSettlementA4Bill({{ $row->id }})"
                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 text-[11px] font-extrabold transition-all cursor-pointer shadow-2xs"
                                title="Print A4 Original & Duplicate Food Bill">
                          <i class="fa-solid fa-print"></i>
                          <span>Bill</span>
                        </button>
                      @endif
                      @if($row->is_zero)
                        <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-700 text-[10px] font-black uppercase">Cancelled</span>
                      @elseif($row->can_transfer_to_room)
                        <button type="button"
                                onclick="openTransferToRoomModal({{ $row->id }}, @js($row->bill_no), {{ $row->bill_amount }}, @js($row->table_or_room), {{ $row->room_id ?: 'null' }})"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 text-[11px] font-extrabold transition-all cursor-pointer shadow-2xs"
                                title="Attach this Restaurant bill to a Guest's Room Folio & Room Tariff">
                          <i class="fa-solid fa-door-open"></i>
                          <span>Attach to Room</span>
                        </button>
                      @elseif($row->billing_type === 'Charged to Room Folio')
                        <span class="text-[10px] font-bold text-indigo-600">In Room Folio</span>
                      @endif
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="py-8 px-4 text-center text-slate-400 italic">No Restaurant (/RF) bills found for this filter.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    @endif

    {{-- SECTION 2: ROOM SERVICE (/RMF) --}}
    @if($outlet === 'all' || $outlet === 'RMF')
      <div class="bg-white border border-emerald-200/80 rounded-2xl shadow-xs overflow-hidden">
        <div class="bg-gradient-to-r from-emerald-50 to-white px-4 py-3 border-b border-emerald-100 flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-xs"><i class="fa-solid fa-bell-concierge"></i></span>
            <div>
              <h2 class="text-xs sm:text-sm font-black text-emerald-950 m-0 uppercase tracking-wide">Room Service (/RMF)</h2>
              <p class="text-[11px] text-emerald-700/80 m-0 font-medium">In-Room Dining &amp; Transferred Room Folio Food Bills</p>
            </div>
          </div>
          <div class="text-xs font-mono font-black text-emerald-800 bg-white px-3 py-1 rounded-xl border border-emerald-200">
            Subtotal: ₹ {{ number_format(round($roomBillTotal), 0) }} ({{ $roomServiceBills->count() }} Bills)
          </div>
        </div>

        <div class="overflow-x-auto p-3">
          <table class="w-full text-left border-collapse text-xs border border-slate-200 rounded-xl overflow-hidden">
            <thead>
              <tr class="bg-slate-100/90 text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
                <th class="py-2.5 px-3.5 border border-slate-200 whitespace-nowrap">Bill No</th>
                <th class="py-2.5 px-3.5 border border-slate-200 whitespace-nowrap">Date &amp; Time</th>
                <th class="py-2.5 px-3.5 border border-slate-200 whitespace-nowrap">Room</th>
                <th class="py-2.5 px-3.5 border border-slate-200 whitespace-nowrap">Guest &amp; Payment</th>
                <th class="py-2.5 px-3.5 border border-slate-200 min-w-[180px]">Remarks</th>
                <th class="py-2.5 px-3.5 border border-slate-200 text-right whitespace-nowrap">Net Amount</th>
                <th class="py-2.5 px-3.5 border border-slate-200 text-right whitespace-nowrap">Bill Amount</th>
                <th class="py-2.5 px-3.5 border border-slate-200 text-center whitespace-nowrap print:hidden">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse($roomServiceBills as $row)
                <tr class="even:bg-slate-50/40 hover:bg-emerald-50/30 transition-colors {{ $row->is_zero ? 'bg-rose-50/50 text-rose-600' : 'text-slate-800' }}">
                  <td class="py-2.5 px-3.5 border border-slate-200 font-mono font-black whitespace-nowrap">
                    {{ $row->bill_no }}
                    @if($row->is_zero)
                      <span class="ml-1 px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[9px] font-black uppercase">Cancelled</span>
                    @endif
                  </td>
                  <td class="py-2.5 px-3.5 border border-slate-200 font-mono whitespace-nowrap">
                    <div class="font-bold">{{ $row->bill_date }}</div>
                    <div class="text-[10px] opacity-75">{{ $row->bill_time }}</div>
                  </td>
                  <td class="py-2.5 px-3.5 border border-slate-200 font-bold whitespace-nowrap">
                    <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-mono">R{{ $row->table_or_room }}</span>
                  </td>
                  <td class="py-2.5 px-3.5 border border-slate-200 whitespace-nowrap">
                    <div class="font-bold">{{ $row->guest_name }}</div>
                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $row->is_zero ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' }}">
                      {{ $row->is_transferred ? $row->payment_status : $row->billing_type }}
                    </span>
                  </td>
                  <td class="py-2.5 px-3.5 border border-slate-200 text-[11px] font-medium {{ $row->is_zero ? 'text-rose-600 font-bold' : 'text-slate-600' }}">
                    {{ $row->remarks ?: '-' }}
                  </td>
                  <td class="py-2.5 px-3.5 border border-slate-200 text-right font-mono font-bold whitespace-nowrap">₹ {{ number_format(round($row->net_amount), 0) }}</td>
                  <td class="py-2.5 px-3.5 border border-slate-200 text-right font-mono font-black whitespace-nowrap">₹ {{ number_format(round($row->bill_amount), 0) }}</td>
                  <td class="py-2.5 px-3.5 border border-slate-200 text-center whitespace-nowrap print:hidden">
                    <div class="inline-flex items-center justify-center gap-1.5">
                      @if(!$row->is_zero)
                        <button type="button"
                                onclick="printFoodSettlementA4Bill({{ $row->id }})"
                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 text-[11px] font-extrabold transition-all cursor-pointer shadow-2xs"
                                title="Print A4 Original & Duplicate Food Bill">
                          <i class="fa-solid fa-print"></i>
                          <span>Bill</span>
                        </button>
                      @endif
                      @if($row->is_zero)
                        <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-700 text-[10px] font-black uppercase">Cancelled</span>
                      @elseif($row->can_transfer_to_rf)
                        <button type="button"
                                onclick="openTransferToRfModal({{ $row->id }}, @js($row->bill_no), {{ $row->bill_amount }}, @js($row->table_or_room))"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-600 text-amber-800 hover:text-white border border-amber-200 text-[11px] font-extrabold transition-all cursor-pointer shadow-2xs"
                                title="Transfer this Room Service (/RMF) bill to Restaurant (/RF)">
                          <i class="fa-solid fa-utensils"></i>
                          <span>Transfer to /RF</span>
                        </button>
                      @endif
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="py-8 px-4 text-center text-slate-400 italic">No Room Service (/RMF) bills found for this filter.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    @endif

  </div>
</main>

<!-- TRANSFER TO ROOM CONFIRMATION MODAL -->
<div id="transfer-to-room-modal" class="fixed inset-0 z-[65] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 hidden">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden animate-in fade-in zoom-in-95 duration-150">
    <div class="bg-gradient-to-r from-indigo-600 to-violet-700 text-white px-5 py-3.5 flex items-center justify-between">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-white/20 flex items-center justify-center text-sm">
          <i class="fa-solid fa-door-open"></i>
        </div>
        <div>
          <h3 class="text-sm font-black text-white m-0">Attach Bill to Room Folio</h3>
          <div class="text-[11px] text-indigo-100 font-mono" id="trm-bill-subtitle">Bill #</div>
        </div>
      </div>
      <button type="button" onclick="closeTransferToRoomModal()" class="w-7 h-7 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-lg cursor-pointer border-none">&times;</button>
    </div>

    <div class="p-4 sm:p-5 space-y-3.5 text-xs">
      <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 font-medium leading-relaxed">
        <i class="fa-solid fa-circle-info text-amber-600 mr-1"></i>
        This bill will be attached to the selected guest's room bill. A new <strong>Room Service (/RMF)</strong> entry will be created, and the original <strong>/RF</strong> bill will be marked cancelled (<strong>₹ 0.00</strong>).
      </div>

      <div>
        <label class="block text-[11px] font-extrabold text-slate-600 uppercase mb-1">
          Select Residing Guest Room <span class="text-rose-500">*</span>
        </label>
        <select id="trm-room-select" onchange="onTrmRoomSelectChange(this)" class="w-full h-10 px-3 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800 focus:outline-none focus:border-indigo-500">
          <option value="">-- Choose Room Number --</option>
          @foreach($activeRooms as $rm)
            <option value="{{ $rm->id }}" data-room="{{ $rm->room_number }}">Room {{ $rm->room_number }} - {{ $rm->guest_name }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block text-[11px] font-extrabold text-slate-600 uppercase mb-1">
          Transfer Remarks
        </label>
        <input type="text" id="trm-remarks" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-indigo-500" placeholder="Auto-filled when room is selected...">
      </div>
    </div>

    <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
      <button type="button" onclick="closeTransferToRoomModal()" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">
        Cancel
      </button>
      <button type="button" id="trm-confirm-btn" onclick="submitTransferToRoom()" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow-xs cursor-pointer flex items-center gap-1.5">
        <i class="fa-solid fa-check"></i>
        <span>Confirm Transfer to Room</span>
      </button>
    </div>
  </div>
</div>

<!-- TRANSFER RMF TO RF CONFIRMATION MODAL -->
<div id="transfer-to-rf-modal" class="fixed inset-0 z-[65] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 hidden">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
    <div class="bg-gradient-to-r from-amber-600 to-orange-600 text-white px-5 py-3.5 flex items-center justify-between">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-white/20 flex items-center justify-center text-sm">
          <i class="fa-solid fa-utensils"></i>
        </div>
        <div>
          <h3 class="text-sm font-black text-white m-0">Transfer Room Service (/RMF) to Restaurant (/RF)</h3>
          <div class="text-[11px] text-amber-100 font-mono" id="trf-bill-subtitle">Bill #</div>
        </div>
      </div>
      <button type="button" onclick="closeTransferToRfModal()" class="w-7 h-7 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-lg cursor-pointer border-none">&times;</button>
    </div>

    <div class="p-4 sm:p-5 space-y-3.5 text-xs">
      <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 font-medium leading-relaxed">
        <i class="fa-solid fa-circle-info text-amber-600 mr-1"></i>
        The original <strong>/RMF</strong> bill will be marked <strong>Cancelled (₹ 0)</strong> (removed from Room Folio/Tariff), and a new separate <strong>Restaurant (/RF)</strong> bill will be generated.
      </div>

      <div>
        <label class="block text-[11px] font-extrabold text-slate-600 uppercase mb-1">
          Payment Mode <span class="text-rose-500">*</span>
        </label>
        <select id="trf-billing-type" class="w-full h-10 px-3 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800 focus:outline-none focus:border-amber-500">
          <option value="Cash Paid">Cash Paid</option>
          <option value="Digital UPI / Card Paid">Digital UPI / Card Paid</option>
        </select>
      </div>

      <div>
        <label class="block text-[11px] font-extrabold text-slate-600 uppercase mb-1">
          Restaurant Table (Optional)
        </label>
        <select id="trf-table-id" class="w-full h-10 px-3 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800 focus:outline-none focus:border-amber-500">
          <option value="">-- Takeaway / Restaurant Desk --</option>
          @foreach($tables ?? [] as $tbl)
            <option value="{{ $tbl->id }}">{{ $tbl->table_number }} ({{ $tbl->table_name }})</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block text-[11px] font-extrabold text-slate-600 uppercase mb-1">
          Transfer Remarks
        </label>
        <input type="text" id="trf-remarks" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-amber-500" placeholder="Reason or notes...">
      </div>
    </div>

    <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
      <button type="button" onclick="closeTransferToRfModal()" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">
        Cancel
      </button>
      <button type="button" id="trf-confirm-btn" onclick="submitTransferToRf()" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-extrabold shadow-xs cursor-pointer flex items-center gap-1.5">
        <i class="fa-solid fa-check"></i>
        <span>Confirm Transfer to /RF</span>
      </button>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  let trmOrderId = null;
  let trmBillNo = '';

  function onFoodSettlePresetChange(sel) {
    const fromInp = document.getElementById('fs-from-date');
    const toInp = document.getElementById('fs-to-date');
    if (fromInp) fromInp.value = '';
    if (toInp) toInp.value = '';
    sel.form.submit();
  }

  function openTransferToRoomModal(orderId, billNo, amount, tableName, defaultRoomId = null) {
    trmOrderId = orderId;
    trmBillNo = billNo;
    document.getElementById('trm-bill-subtitle').textContent = `${billNo} • ${tableName} • ₹ ${Math.round(Number(amount || 0)).toLocaleString('en-IN')}`;
    const sel = document.getElementById('trm-room-select');
    sel.value = defaultRoomId ? String(defaultRoomId) : '';
    document.getElementById('trm-remarks').value = '';
    if (sel.value) {
      onTrmRoomSelectChange(sel);
    }
    document.getElementById('transfer-to-room-modal').classList.remove('hidden');
  }

  function closeTransferToRoomModal() {
    document.getElementById('transfer-to-room-modal').classList.add('hidden');
  }

  function onTrmRoomSelectChange(sel) {
    sel = sel || document.getElementById('trm-room-select');
    if (!sel) return;
    const opt = sel.options[sel.selectedIndex];
    const roomNo = opt ? opt.getAttribute('data-room') : '';
    const remInp = document.getElementById('trm-remarks');
    if (remInp) {
      remInp.value = roomNo ? `Transferred to Room #${roomNo} bill from ${trmBillNo}` : '';
    }
  }

  async function submitTransferToRoom() {
    const roomId = document.getElementById('trm-room-select')?.value;
    const remarks = document.getElementById('trm-remarks')?.value?.trim() || '';
    const btn = document.getElementById('trm-confirm-btn');

    if (!roomId) {
      Swal.fire({ icon: 'warning', title: 'Room Required', text: 'Please select a residing guest room number.' });
      return;
    }

    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Transferring...';
    }

    try {
      const res = await fetch(`{{ url('pos/restaurant-report') }}/${trmOrderId}/transfer-to-room`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ room_id: roomId, remarks: remarks })
      });
      const data = await res.json();
      if (data.success) {
        closeTransferToRoomModal();
        Swal.fire({ icon: 'success', title: 'Transferred!', text: data.message }).then(() => {
          window.location.reload();
        });
      } else {
        Swal.fire({ icon: 'error', title: 'Failed', text: data.message || 'Could not transfer bill.' });
      }
    } catch (e) {
      Swal.fire({ icon: 'error', title: 'Error', text: 'Network error during transfer.' });
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check"></i><span>Confirm Transfer to Room</span>';
      }
    }
  }

  let trfOrderId = null;
  function openTransferToRfModal(orderId, billNo, amount, roomNo) {
    trfOrderId = orderId;
    document.getElementById('trf-bill-subtitle').textContent = `${billNo} • Room ${roomNo} • ₹ ${Math.round(Number(amount || 0)).toLocaleString('en-IN')}`;
    document.getElementById('trf-remarks').value = `Transferred from Room #${roomNo} (${billNo}) to Restaurant (/RF)`;
    document.getElementById('transfer-to-rf-modal').classList.remove('hidden');
  }

  function closeTransferToRfModal() {
    document.getElementById('transfer-to-rf-modal').classList.add('hidden');
  }

  async function submitTransferToRf() {
    const billingType = document.getElementById('trf-billing-type')?.value || 'Cash Paid';
    const tableId = document.getElementById('trf-table-id')?.value || null;
    const remarks = document.getElementById('trf-remarks')?.value?.trim() || '';
    const btn = document.getElementById('trf-confirm-btn');

    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Transferring...';
    }
    try {
      const res = await fetch(`{{ url('pos/restaurant-report') }}/${trfOrderId}/transfer-to-rf`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ billing_type: billingType, table_id: tableId, remarks: remarks })
      });
      const data = await res.json();
      if (data.success) {
        closeTransferToRfModal();
        Swal.fire({ icon: 'success', title: 'Transferred to /RF!', text: data.message }).then(() => {
          window.location.reload();
        });
      } else {
        Swal.fire({ icon: 'error', title: 'Failed', text: data.message || 'Could not transfer bill.' });
      }
    } catch (e) {
      Swal.fire({ icon: 'error', title: 'Error', text: 'Network error during transfer.' });
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check"></i><span>Confirm Transfer to /RF</span>';
      }
    }
  }

  async function printFoodSettlementA4Bill(orderId) {
    try {
      const res = await fetch(`{{ url('pos/orders') }}/${orderId}`, { headers: { 'Accept': 'application/json' } });
      const data = await res.json();
      if (!data.success || !data.order) {
        Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Unable to load bill.' });
        return;
      }
      const built = buildFoodSettlementA4Document(data.order);
      let iframe = document.getElementById('fs-a4-print-frame');
      if (iframe) iframe.remove();
      iframe = document.createElement('iframe');
      iframe.id = 'fs-a4-print-frame';
      iframe.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:1px;height:1px;border:none;opacity:0;';
      document.body.appendChild(iframe);
      const doc = iframe.contentWindow.document;
      doc.open();
      doc.write('<!DOCTYPE html><html><' + 'head><title>Food Bill - ' + built.billNo + '</title><style>' + built.styles + '</style></' + 'head><' + 'body>' + built.html + '</' + 'body></html>');
      doc.close();
      setTimeout(() => {
        try { iframe.contentWindow.focus(); iframe.contentWindow.print(); } catch (err) { console.error(err); }
        setTimeout(() => { if (iframe && iframe.parentNode) iframe.parentNode.removeChild(iframe); }, 3000);
      }, 250);
    } catch (e) {
      console.error('printFoodSettlementA4Bill error:', e);
      Swal.fire({ icon: 'error', title: 'Error', text: 'Failed to open A4 bill print view.' });
    }
  }

  function buildFoodSettlementA4Document(o) {
    const esc = (str) => {
      if (str === null || str === undefined) return '';
      return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
    };
    const r0 = (n) => Math.round(Number(n || 0));
    const r2d = (n) => Math.round(Number(n || 0) * 100) / 100;
    const fmt = (n) => r0(n).toLocaleString('en-IN');
    const fmtTax = (n) => {
      const v = r2d(n);
      return Number.isInteger(v)
        ? v.toLocaleString('en-IN')
        : v.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };
    const numberToWordsINR = (num) => {
      const n = r0(num);
      if (n <= 0) return 'Rupees Zero Only';
      const a = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
      const b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
      const two = (v) => v < 20 ? a[v] : b[Math.floor(v / 10)] + (v % 10 ? ' ' + a[v % 10] : '');
      const three = (v) => (Math.floor(v / 100) ? a[Math.floor(v / 100)] + ' Hundred' + (v % 100 ? ' ' : '') : '') + (v % 100 ? two(v % 100) : '');
      let rem = n, parts = [];
      const crore = Math.floor(rem / 10000000); rem %= 10000000;
      const lakh = Math.floor(rem / 100000); rem %= 100000;
      const thou = Math.floor(rem / 1000); rem %= 1000;
      if (crore) parts.push(three(crore) + ' Crore');
      if (lakh) parts.push(two(lakh) + ' Lakh');
      if (thou) parts.push(two(thou) + ' Thousand');
      if (rem) parts.push(three(rem));
      return 'Rupees ' + parts.join(' ').trim() + ' and Zero Paise Only';
    };

    const logoUrl = @json(asset('bill-logo.png'));
    const preparedBy = @json(auth()->user()->name ?? 'POS Cashier');
    const billNo = o.order_number || ('POS-' + o.id);
    const dt = o.created_at ? new Date(o.created_at) : new Date();
    const invDate = dt.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    const invTime = dt.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    const isRmf = (o.order_type === 'Room Dining') || String(billNo).toUpperCase().endsWith('/RMF');
    const outletName = isRmf ? 'Room Service (/RMF)' : 'Restaurant (/RF)';

    const companyName = o.company_name || o.booking?.company?.name || '';
    const companyGstin = o.customer_gstin || o.booking?.company?.gstin || '';
    const privCardNo = o.privilege_card_no || o.booking?.guest?.privilege_card_no || '';

    const kotsList = (Array.isArray(o.kot_orders) && o.kot_orders.length > 0)
      ? o.kot_orders
      : (o.kot_number ? [{ order_number: o.kot_number, kot_number: o.kot_number }] : []);
    const kotNumbersCsv = kotsList
      .map(k => k.kot_number || k.order_number)
      .filter(Boolean)
      .join(', ');

    // Build consolidated food items list (from o.items or fallback to kot_orders[].items)
    let rawFoodItems = Array.isArray(o.items) && o.items.length > 0 ? o.items : [];
    if (rawFoodItems.length === 0 && Array.isArray(o.kot_orders)) {
      const merged = {};
      o.kot_orders.forEach(k => {
        (k.items || []).forEach(it => {
          const key = (it.pos_item_id ? 'id_' + it.pos_item_id : 'name_' + (it.item_name || '')) + '_' + Number(it.unit_price || 0);
          if (!merged[key]) {
            merged[key] = {
              item_name: it.item_name || 'Item',
              quantity: 0,
              unit_price: Number(it.unit_price || 0),
              line_total: 0,
            };
          }
          const q = parseInt(it.quantity || 1, 10);
          merged[key].quantity += q;
          merged[key].line_total += Number(it.line_total ?? (Number(it.unit_price || 0) * q));
        });
      });
      rawFoodItems = Object.values(merged);
    }

    let itemRows = '';
    let totalItemQty = 0;
    if (rawFoodItems.length > 0) {
      rawFoodItems.forEach((it, idx) => {
        const q = parseInt(it.quantity || 1, 10);
        const rate = Number(it.unit_price ?? it.price ?? 0);
        const lineAmt = r0(it.line_total ?? (rate * q));
        totalItemQty += q;
        itemRows += `
          <tr>
            <td>${idx + 1}</td>
            <td><strong>${esc(it.item_name || 'Food Item')}</strong></td>
            <td class="num">${q}</td>
            <td class="num">${fmt(rate)}</td>
            <td class="num">996331</td>
            <td class="num"><strong>${fmt(lineAmt)}</strong></td>
          </tr>`;
      });
    } else {
      itemRows = `
        <tr>
          <td>1</td>
          <td><strong>${esc(o.order_type || 'Food Bill')}</strong></td>
          <td class="num">1</td>
          <td class="num">${fmt(o.subtotal || o.total_amount || 0)}</td>
          <td class="num">996331</td>
          <td class="num"><strong>${fmt(o.subtotal || o.total_amount || 0)}</strong></td>
        </tr>`;
      totalItemQty = 1;
    }

    const subtotal = r0(o.subtotal || 0);
    const discAmt = r0(o.discount_amount || 0);
    const discRateLabel = o.discount_type === 'amount'
      ? `₹${fmt(discAmt)}`
      : (Number(o.discount_percentage || 0) > 0 ? `${Number(o.discount_percentage)}%` : '');
    const taxable = Math.max(0, r0(subtotal - discAmt));
    const taxAmt = r0(o.tax_amount || 0);
    const taxPct = parseFloat(o.tax_percentage || 5);
    const halfPct = (taxPct / 2).toFixed(2);
    const sgst = r2d(taxAmt / 2);
    const cgst = sgst;
    const uniDiscAmt = r0(o.universal_discount_amount || 0);
    const uniDiscRateLabel = o.universal_discount_type === 'amount'
      ? `₹${fmt(uniDiscAmt)}`
      : (Number(o.universal_discount_value || 0) > 0 ? `${Number(o.universal_discount_value)}%` : '');
    const grandTotal = r0(o.total_amount ?? Math.max(0, taxable + taxAmt - uniDiscAmt));

    const renderA4Page = (copyTag) => `
      <div class="a4-wrap">
        <div class="a4-header">
          <div class="a4-logo-box"><img src="${logoUrl}" alt="Hotel Sagar Sonnet Logo"></div>
          <div class="a4-hotel-info">
            <div class="h-name">HOTEL SAGAR SONNET</div>
            <div class="h-unit">A unit of Narshima Infrastructure Inn Pvt.Ltd</div>
            <div>H.P.L.Link Road, Manjushree, Basudevpur, Haldia</div>
            <div>Purba Medinipur, West Bengal - 721602</div>
            <div>Phone : 9564900677 / 377 / 277</div>
            <div>www.hotelsagarsonnet.com | Email : hotelsagarsonnet777@gmail.com</div>
          </div>
          <div class="a4-logo-spacer"></div>
        </div>

        <div class="a4-title-bar">
          <div>GST # 19AAHCN4907F1ZD</div>
          <div class="t-center">TAX INVOICE - FOOD BILL</div>
          <div class="t-right">${copyTag}</div>
        </div>

        <div class="a4-meta-box">
          <table class="a4-meta-left">
            <tr><td class="lbl">Bill No.</td><td>: <strong>${esc(billNo)}</strong></td></tr>
            <tr><td class="lbl">Outlet</td><td>: ${esc(outletName)}</td></tr>
            <tr><td class="lbl">Guest Name</td><td>: <strong>${esc(o.customer_name || 'Guest')}</strong></td></tr>
            <tr><td class="lbl">Table / Room</td><td>: <strong>${esc(o.room_number ? ('Room ' + o.room_number + (o.table_number ? ' • ' + o.table_number : '')) : (o.table_number || 'Takeaway'))}</strong></td></tr>
            <tr><td class="lbl">Privilege Card</td><td>: ${esc(privCardNo || '-')}</td></tr>
            <tr><td class="lbl">Company Name</td><td>: <strong>${esc(companyName || '-')}</strong></td></tr>
            <tr><td class="lbl">GST #</td><td>: ${esc(companyGstin || '-')}</td></tr>
          </table>
          <table class="a4-meta-right">
            <tr><td class="lbl">Date</td><td>: ${invDate}</td></tr>
            <tr><td class="lbl">Time</td><td>: ${invTime}</td></tr>
            <tr><td class="lbl">KOT Numbers</td><td>: <strong>${esc(kotNumbersCsv || '-')}</strong></td></tr>
            <tr><td class="lbl">Pay Mode</td><td>: ${esc(o.billing_type || 'Paid')}</td></tr>
            <tr><td class="lbl">Status</td><td>: ${esc(o.payment_status || 'Paid')}</td></tr>
            <tr><td class="lbl">HSN/SAC</td><td>: 996331</td></tr>
            <tr><td class="lbl">Place of Supply</td><td>: WEST BENGAL - 19</td></tr>
          </table>
        </div>

        <div class="a4-ledger-box">
          <table class="a4-ledger">
            <thead>
              <tr>
                <th style="width:40px;">Sl.</th>
                <th>Food Item Description</th>
                <th class="num" style="width:55px;">Qty</th>
                <th class="num" style="width:85px;">Rate (₹)</th>
                <th class="num" style="width:75px;">HSN/SAC</th>
                <th class="num" style="width:100px;">Amount (₹)</th>
              </tr>
            </thead>
            <tbody>
              ${itemRows}
            </tbody>
          </table>
        </div>

        <div class="a4-summary-box">
          <div class="a4-sum-left">
            <table class="a4-tax-tbl">
              <tr>
                <th>Tax Type</th>
                <th>SGST%</th>
                <th>CGST%</th>
                <th class="num">Taxable</th>
                <th class="num">Tax Amt.</th>
              </tr>
              <tr>
                <td>Food (SAC 996331)</td>
                <td>${halfPct}%</td>
                <td>${halfPct}%</td>
                <td class="num">${fmt(taxable)}</td>
                <td class="num">${fmt(taxAmt)}</td>
              </tr>
            </table>
            <div class="a4-settle">
              <strong>Billing &amp; Discount Info:</strong><br>
              ${kotNumbersCsv ? `KOTs Included: <strong>${esc(kotNumbersCsv)}</strong><br>` : ''}
              ${privCardNo ? `Privilege Card Applied: <strong>${esc(privCardNo)}</strong><br>` : ''}
              ${companyName ? `Company Applied: <strong>${esc(companyName)}</strong><br>` : ''}
              ${uniDiscAmt > 0 ? `Special Discount: <strong>- ₹${fmt(uniDiscAmt)} ${uniDiscRateLabel ? '(' + esc(uniDiscRateLabel) + ')' : ''}</strong><br>` : ''}
              Payment Mode: ${esc(o.billing_type || 'Paid')}
            </div>
          </div>
          <div class="a4-sum-right">
            <table class="a4-tot-tbl">
              <tr><td>Food Subtotal (${totalItemQty} Items)</td><td class="num">${fmt(subtotal)}</td></tr>
              ${discAmt > 0 ? `<tr><td>Less: Food Discount ${discRateLabel ? '(' + esc(discRateLabel) + ')' : ''}</td><td class="num">- ${fmt(discAmt)}</td></tr>` : ''}
              <tr><td>Taxable Amount</td><td class="num">${fmt(taxable)}</td></tr>
              <tr><td>SGST (${halfPct}%)</td><td class="num">${fmtTax(sgst)}</td></tr>
              <tr><td>CGST (${halfPct}%)</td><td class="num">${fmtTax(cgst)}</td></tr>
              ${uniDiscAmt > 0 ? `<tr><td>Less: Special Discount ${uniDiscRateLabel ? '(' + esc(uniDiscRateLabel) + ')' : ''}</td><td class="num">- ${fmt(uniDiscAmt)}</td></tr>` : ''}
              <tr class="bold-row" style="border-top:1px solid #000;"><td>Total Bill Payable</td><td class="num">₹ ${fmt(grandTotal)}</td></tr>
            </table>
          </div>
        </div>

        <div class="a4-words">
          <strong>Amount in Words :</strong> ${numberToWordsINR(grandTotal)}
        </div>

        <div class="a4-decl">
          <div>Prepared By: ${esc(preparedBy)}</div>
          <div style="font-size:9px; margin-top:3px;">This is a computer-generated food tax invoice showing item-wise charges, discounts, and GST breakdown.</div>
        </div>

        <div class="a4-sign-row">
          <div>GUEST SIGNATURE</div>
          <div style="font-weight:700; font-size:12px;">Thank you for dining with us.</div>
          <div>CASHIER / FO SIGNATURE</div>
        </div>
      </div>
    `;

    const html = renderA4Page('ORIGINAL') + '<div class="page-break"></div>' + renderA4Page('DUPLICATE');
    const styles = `
      * { box-sizing: border-box; margin: 0; padding: 0; }
      @page { size: A4 portrait; margin: 10mm 12mm; }
      body { font-family: Arial, Helvetica, sans-serif; color: #000; background: #fff; font-size: 11px; line-height: 1.4; }
      .page-break { page-break-before: always; break-before: page; height: 0; }
      .a4-wrap { width: 100%; max-width: 780px; margin: 0 auto; color: #000; }
      .a4-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 6px; }
      .a4-logo-box { width: 85px; flex-shrink: 0; }
      .a4-logo-box img { width: 76px; height: 76px; object-fit: contain; display: block; }
      .a4-logo-spacer { width: 85px; flex-shrink: 0; }
      .a4-hotel-info { flex: 1; text-align: center; font-size: 10.5px; line-height: 1.35; }
      .a4-hotel-info .h-name { font-size: 15px; font-weight: 700; letter-spacing: 0.4px; }
      .a4-hotel-info .h-unit { font-weight: 700; }
      .a4-title-bar { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; font-size: 10.5px; font-weight: 700; }
      .a4-title-bar .t-center { font-size: 12px; text-align: center; }
      .a4-title-bar .t-right { text-align: right; }
      .a4-meta-box { display: flex; justify-content: space-between; gap: 16px; border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 6px 8px; }
      .a4-meta-left { width: 58%; border-collapse: collapse; font-size: 10.5px; }
      .a4-meta-right { width: 40%; border-collapse: collapse; font-size: 10.5px; }
      .a4-meta-left td, .a4-meta-right td { padding: 1.5px 2px; vertical-align: top; }
      .a4-meta-left td.lbl { width: 105px; }
      .a4-meta-right td.lbl { width: 95px; }
      .a4-ledger-box { border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; min-height: 220px; }
      .a4-ledger { width: 100%; border-collapse: collapse; font-size: 10.5px; }
      .a4-ledger th { border-bottom: 1px solid #000; padding: 4px 6px; text-align: left; font-weight: 700; }
      .a4-ledger td { padding: 4px 6px; vertical-align: top; }
      .num { text-align: right; font-variant-numeric: tabular-nums; }
      .a4-summary-box { display: flex; justify-content: space-between; border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 6px 8px; gap: 16px; }
      .a4-sum-left { width: 52%; display: flex; flex-direction: column; justify-content: space-between; }
      .a4-sum-right { width: 46%; }
      .a4-tax-tbl { width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 8px; }
      .a4-tax-tbl th, .a4-tax-tbl td { padding: 2px 4px; text-align: left; }
      .a4-tax-tbl th.num, .a4-tax-tbl td.num { text-align: right; }
      .a4-settle { font-size: 10.5px; line-height: 1.4; }
      .a4-tot-tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; }
      .a4-tot-tbl td { padding: 2.5px 4px; }
      .a4-tot-tbl tr.bold-row td { font-weight: 700; padding-top: 4px; }
      .a4-words { border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 8px; font-size: 10.5px; }
      .a4-decl { padding: 6px 4px; font-size: 10px; }
      .a4-sign-row { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 28px; padding: 0 4px; font-size: 10px; font-weight: 700; }
      @media print { body { padding: 0; } }
    `;
    return { html, styles, billNo };
  }
</script>
@endpush
