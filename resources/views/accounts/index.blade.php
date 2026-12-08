@extends('frontoffice.layouts.app')

@section('title', 'Accounts & Financial Ledgers - Hotel Sagar Sonnet')

@section('content')
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container print:hidden">

  <!-- 1. Header & Date Range Filter Bar -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
      <div>
        <h1 class="text-lg font-black text-slate-900 tracking-tight flex items-center gap-2.5">
          <span class="w-8 h-8 rounded-xl bg-indigo-50 border border-indigo-200/60 flex items-center justify-center text-indigo-600 shadow-xs">
            <i class="fa-solid fa-file-invoice-dollar text-sm"></i>
          </span>
          <span>Accounts Summary</span>
        </h1>
        <p class="text-xs text-slate-500 font-medium mt-1">
          Simple view of money collected, room &amp; food bills, and kitchen expenses
        </p>
      </div>

      <!-- Quick Preset Date Pills -->
      <div class="flex items-center gap-1.5 p-1 bg-slate-100/80 border border-slate-200/70 rounded-xl flex-wrap">
        <a href="{{ route('accounts.index', ['date_filter' => 'today', 'search' => $search]) }}"
           class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $filterType === 'today' ? 'bg-white text-indigo-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white/50' }}">
          Today
        </a>
        <a href="{{ route('accounts.index', ['date_filter' => 'yesterday', 'search' => $search]) }}"
           class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $filterType === 'yesterday' ? 'bg-white text-indigo-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white/50' }}">
          Yesterday
        </a>
        <a href="{{ route('accounts.index', ['date_filter' => 'this_week', 'search' => $search]) }}"
           class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $filterType === 'this_week' ? 'bg-white text-indigo-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white/50' }}">
          This Week
        </a>
        <a href="{{ route('accounts.index', ['date_filter' => 'this_month', 'search' => $search]) }}"
           class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $filterType === 'this_month' ? 'bg-white text-indigo-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white/50' }}">
          This Month
        </a>
        <a href="{{ route('accounts.index', ['date_filter' => 'all', 'search' => $search]) }}"
           class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $filterType === 'all' ? 'bg-white text-indigo-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white/50' }}">
          All Time
        </a>
      </div>
    </div>

    <!-- Custom Date Range & Search Form -->
    <form method="GET" action="{{ route('accounts.index') }}" class="mt-4 pt-4 border-t border-slate-100 flex flex-wrap items-center gap-3">
      <input type="hidden" name="date_filter" value="custom">
      <div class="flex items-center gap-2">
        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">From:</span>
        <input type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}"
               class="h-9.5 px-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500">
      </div>
      <div class="flex items-center gap-2">
        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">To:</span>
        <input type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}"
               class="h-9.5 px-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500">
      </div>
      <div class="relative flex-1 min-w-[200px] max-w-xs">
        <i class="fa-solid fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" name="search" value="{{ $search }}" placeholder="Search guest, order, vendor..."
               class="h-9.5 pl-8 pr-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full">
      </div>
      <div class="flex items-center gap-2 ml-auto flex-wrap">
        <button type="submit"
                class="inline-flex items-center gap-1.5 h-9.5 px-4 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl transition-all shadow-xs cursor-pointer">
          <i class="fa-solid fa-filter"></i> Apply Filter
        </button>
        <a href="{{ route('accounts.export', request()->query()) }}"
           class="inline-flex items-center gap-1.5 h-9.5 px-3.5 text-xs font-bold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl transition-all shadow-xs"
           title="Export current view to Excel">
          <i class="fa-solid fa-file-excel text-emerald-600"></i> Export Excel
        </a>
      </div>
    </form>
  </div>

  <!-- Active Date Filter Pill Banner -->
  <div class="flex flex-wrap items-center justify-between gap-3 px-1">
    <div class="flex items-center gap-2 text-xs font-semibold text-slate-600 flex-wrap">
      <i class="fa-regular fa-calendar-check text-indigo-500"></i>
      <span>Showing Period:</span>
      <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">{{ $filterLabel }}</span>
      @if($search)
        <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200/80">Search: "{{ $search }}"</span>
        <a href="{{ route('accounts.index', ['date_filter' => $filterType]) }}" class="text-xs font-bold text-rose-600 hover:text-rose-700 hover:underline">Clear &times;</a>
      @endif
    </div>
  </div>

  @php
    $settledItems = [];
    $settledTotalAmt = 0;
    $unsettledTotalAmt = 0;
    foreach ($foBookingsLedger as $r) {
        $isSet = !empty($r['is_settled']) || (float)($r['remaining_amount'] ?? 0) <= 0.01;
        $settledTotalAmt += (float)($r['paid_amount'] ?? 0);
        $unsettledTotalAmt += (float)($r['remaining_amount'] ?? 0);
        $settledItems[] = [
            'source' => 'Front Office',
            'ref' => $r['booking_number'] . ' / ' . $r['folio_number'],
            'party' => $r['guest_name'] . ' (Room ' . $r['room_number'] . ')',
            'date' => $r['checkin_date'] . ' - ' . $r['checkout_date'],
            'total' => (float)($r['total_bill'] ?? 0),
            'paid' => (float)($r['paid_amount'] ?? 0),
            'due' => (float)($r['remaining_amount'] ?? 0),
            'is_settled' => $isSet,
        ];
    }
    foreach ($posOrdersList as $o) {
        $ps = strtolower((string)($o['payment_status'] ?? ''));
        $isPosSet = in_array($ps, ['paid', 'settled', 'transferred to room', 'transferred to rf', 'paid direct']);
        $amt = (float)($o['total_amount'] ?? 0);
        if ($isPosSet) {
            $settledTotalAmt += $amt;
        } else {
            $unsettledTotalAmt += $amt;
        }
        $settledItems[] = [
            'source' => 'POS (' . ($o['order_type'] ?? 'Food') . ')',
            'ref' => $o['order_number'] ?? '-',
            'party' => ($o['customer_name'] ?? 'Guest') . ($o['table_number'] ? ' (' . $o['table_number'] . ')' : ($o['room_number'] ? ' (Room ' . $o['room_number'] . ')' : '')),
            'date' => $o['created_at'] ?? '-',
            'total' => $amt,
            'paid' => $isPosSet ? $amt : 0,
            'due' => $isPosSet ? 0 : $amt,
            'is_settled' => $isPosSet,
        ];
    }
    $settledCount = collect($settledItems)->where('is_settled', true)->count();
    $unsettledCount = collect($settledItems)->where('is_settled', false)->count();

    $companyItems = [];
    foreach ($foBookingsLedger as $r) {
        if (empty($r['is_company'])) {
            continue;
        }
        $isSet = !empty($r['is_settled']) || (float)($r['remaining_amount'] ?? 0) <= 0.01;
        $companyItems[] = [
            'company_name' => $r['company_name'] ?? '-',
            'booking_number' => $r['booking_number'],
            'folio_number' => $r['folio_number'],
            'guest_name' => $r['guest_name'],
            'room_number' => $r['room_number'],
            'checkin_date' => $r['checkin_date'],
            'checkout_date' => $r['checkout_date'],
            'status' => $r['status'],
            'total_bill' => (float)($r['total_bill'] ?? 0),
            'paid_amount' => (float)($r['paid_amount'] ?? 0),
            'remaining_amount' => (float)($r['remaining_amount'] ?? 0),
            'is_settled' => $isSet,
        ];
    }
    $companySettledCount = collect($companyItems)->where('is_settled', true)->count();
    $companyUnsettledCount = collect($companyItems)->where('is_settled', false)->count();
  @endphp

  <!-- 2. Top 4 Minimalistic Accounting Cards (Clickable to open tab) -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">

    <!-- 1. Front Office -->
    <div onclick="switchAccTab('tab-frontoffice', document.getElementById('acc-btn-frontoffice'))" class="bg-white rounded-2xl border border-slate-200/80 hover:border-indigo-300 shadow-2xs p-4 flex flex-col justify-between cursor-pointer transition-all">
      <div class="flex items-start justify-between gap-2">
        <div>
          <span class="text-xs font-bold text-slate-700 block">Front Office</span>
          <span class="text-[10.5px] text-slate-400 font-medium">Room &amp; Stay Bills</span>
        </div>
        <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs shrink-0">
          <i class="fa-solid fa-hotel"></i>
        </span>
      </div>
      <div class="text-xl font-black font-mono text-slate-900 mt-2.5">
        ₹ {{ number_format($foTotalGrossBill, 2) }}
      </div>
      <div class="text-[11px] text-slate-500 font-medium mt-2 pt-2 border-t border-slate-100 truncate">
        {{ count($foBookingsLedger) }} Booking(s) &bull; Paid: ₹{{ number_format($foTotalPaidOverall, 0) }}
      </div>
    </div>

    <!-- 2. POS -->
    <div onclick="switchAccTab('tab-pos', document.getElementById('acc-btn-pos'))" class="bg-white rounded-2xl border border-slate-200/80 hover:border-cyan-300 shadow-2xs p-4 flex flex-col justify-between cursor-pointer transition-all">
      <div class="flex items-start justify-between gap-2">
        <div>
          <span class="text-xs font-bold text-slate-700 block">POS Sales</span>
          <span class="text-[10.5px] text-slate-400 font-medium">Restaurant, Room Food &amp; Takeaway</span>
        </div>
        <span class="w-8 h-8 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center text-xs shrink-0">
          <i class="fa-solid fa-utensils"></i>
        </span>
      </div>
      <div class="text-xl font-black font-mono text-slate-900 mt-2.5">
        ₹ {{ number_format($posGrossSales, 2) }}
      </div>
      <div class="text-[11px] text-slate-500 font-medium mt-2 pt-2 border-t border-slate-100 truncate">
        {{ count($posOrdersList) }} Order(s) &bull; Direct Paid: ₹{{ number_format($posDirectSales, 0) }}
      </div>
    </div>

    <!-- 3. Stock Entry (Store) -->
    <div onclick="switchAccTab('tab-stores', document.getElementById('acc-btn-stores'))" class="bg-white rounded-2xl border border-slate-200/80 hover:border-amber-300 shadow-2xs p-4 flex flex-col justify-between cursor-pointer transition-all">
      <div class="flex items-start justify-between gap-2">
        <div>
          <span class="text-xs font-bold text-slate-700 block">Stock Entry (Store)</span>
          <span class="text-[10.5px] text-slate-400 font-medium">Raw Material &amp; Inward Purchases</span>
        </div>
        <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xs shrink-0">
          <i class="fa-solid fa-boxes-stacked"></i>
        </span>
      </div>
      <div class="text-xl font-black font-mono text-slate-900 mt-2.5">
        ₹ {{ number_format($storeTotalPurchases, 2) }}
      </div>
      <div class="text-[11px] text-slate-500 font-medium mt-2 pt-2 border-t border-slate-100 truncate">
        {{ $storeInwardCount }} Stock Entry (+{{ $storeTotalPlatesInward }} Plates)
      </div>
    </div>

    <!-- 4. Settled & Unsettled -->
    <div onclick="switchAccTab('tab-settled', document.getElementById('acc-btn-settled'))" class="bg-white rounded-2xl border border-slate-200/80 hover:border-rose-300 shadow-2xs p-4 flex flex-col justify-between cursor-pointer transition-all">
      <div class="flex items-start justify-between gap-2">
        <div>
          <span class="text-xs font-bold text-slate-700 block">Settled &amp; Unsettled</span>
          <span class="text-[10.5px] text-slate-400 font-medium">Cleared vs Pending Due</span>
        </div>
        <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs shrink-0">
          <i class="fa-solid fa-scale-balanced"></i>
        </span>
      </div>
      <div class="text-xl font-black font-mono text-emerald-700 mt-2.5">
        ₹ {{ number_format($settledTotalAmt, 2) }}
      </div>
      <div class="text-[11px] text-rose-600 font-bold mt-2 pt-2 border-t border-slate-100 truncate">
        Unsettled Due: ₹{{ number_format($unsettledTotalAmt, 0) }} ({{ $unsettledCount }})
      </div>
    </div>

  </div>

  <!-- 3. Main Workspace Tabbed Container (Only 4 Minimalistic Tabs) -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
    
    <!-- Tab Navigation Ribbon -->
    <div class="p-3 bg-slate-50/80 border-b border-slate-200/80 flex items-center gap-2 overflow-x-auto">
      <button type="button" id="acc-btn-frontoffice"
              class="acc-tab-btn inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer whitespace-nowrap bg-indigo-50 text-indigo-700 border border-indigo-200/80 shadow-xs" 
              onclick="switchAccTab('tab-frontoffice', this)">
        <i class="fa-solid fa-hotel"></i> Front Office
        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-800">{{ count($foBookingsLedger) }}</span>
      </button>
      <button type="button" id="acc-btn-pos"
              class="acc-tab-btn inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-200/80 hover:bg-slate-50 transition-all cursor-pointer whitespace-nowrap shadow-xs" 
              onclick="switchAccTab('tab-pos', this)">
        <i class="fa-solid fa-utensils"></i> POS
        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">{{ count($posOrdersList) }}</span>
      </button>
      <button type="button" id="acc-btn-stores"
              class="acc-tab-btn inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-200/80 hover:bg-slate-50 transition-all cursor-pointer whitespace-nowrap shadow-xs" 
              onclick="switchAccTab('tab-stores', this)">
        <i class="fa-solid fa-boxes-stacked"></i> Stock Entry (Store)
        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">{{ count($storeMovementsList) }}</span>
      </button>
      <button type="button" id="acc-btn-settled"
              class="acc-tab-btn inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-200/80 hover:bg-slate-50 transition-all cursor-pointer whitespace-nowrap shadow-xs" 
              onclick="switchAccTab('tab-settled', this)">
        <i class="fa-solid fa-scale-balanced"></i> Settled &amp; Unsettled
        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">{{ count($settledItems) }}</span>
      </button>
      <button type="button" id="acc-btn-company"
              class="acc-tab-btn inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-200/80 hover:bg-slate-50 transition-all cursor-pointer whitespace-nowrap shadow-xs" 
              onclick="switchAccTab('tab-company-settled', this)">
        <i class="fa-solid fa-building"></i> Company Settled &amp; Unsettled
        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">{{ count($companyItems) }}</span>
      </button>
    </div>

    <!-- TAB 2: FRONT OFFICE FINANCIAL LEDGER -->
    <div id="tab-frontoffice" class="acc-tab-pane">
      <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200/80 flex items-center justify-between">
        <div>
          <h3 class="text-xs font-extrabold text-slate-900">Room Bookings &amp; Guest Bills</h3>
          <p class="text-[11px] text-slate-500 font-medium mt-0.5">Room charges, extra services, payments received &amp; remaining dues</p>
        </div>
        <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">{{ count($foBookingsLedger) }} Record(s)</span>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
              <th class="py-3 px-3 text-center w-10">SL</th>
              <th class="py-3 px-3">Booking / Folio #</th>
              <th class="py-3 px-3">Primary Guest &amp; Mobile</th>
              <th class="py-3 px-3 text-center">Room</th>
              <th class="py-3 px-3">Stay Dates</th>
              <th class="py-3 px-3 text-right">Room Tariff</th>
              <th class="py-3 px-3 text-right">Extra Serv.</th>
              <th class="py-3 px-3 text-right">Total Bill</th>
              <th class="py-3 px-3 text-right">Paid Amt</th>
              <th class="py-3 px-3 text-right">Balance Due</th>
              <th class="py-3 px-3 text-center">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @forelse($foBookingsLedger as $idx => $fb)
              <tr class="hover:bg-slate-50/60 transition-colors">
                <td class="py-3 px-3 text-center font-bold text-slate-400 font-mono">{{ $idx + 1 }}</td>
                <td class="py-3 px-3">
                  <div class="font-extrabold text-indigo-700 font-mono text-xs">{{ $fb['booking_number'] }}</div>
                  <div class="text-[10px] text-slate-500 font-medium mt-0.5">Folio: {{ $fb['folio_number'] }}</div>
                </td>
                <td class="py-3 px-3">
                  <div class="font-bold text-slate-900">{{ $fb['guest_name'] }}</div>
                  <div class="text-[11px] text-slate-500 font-mono mt-0.5 flex items-center gap-1">
                    <i class="fa-solid fa-phone text-[9px] opacity-60"></i> {{ $fb['mobile'] }}
                  </div>
                </td>
                <td class="py-3 px-3 text-center">
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-xs font-bold font-mono bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                    <i class="fa-solid fa-door-open text-[9px]"></i> {{ $fb['room_number'] }}
                  </span>
                </td>
                <td class="py-3 px-3 whitespace-nowrap text-slate-600">
                  <div class="flex items-center gap-1 text-[11px]"><i class="fa-regular fa-calendar-check text-[10px] text-emerald-600"></i> {{ $fb['checkin_date'] }}</div>
                  <div class="flex items-center gap-1 text-[10px] text-slate-400 mt-0.5"><i class="fa-regular fa-calendar-xmark text-[10px] text-rose-500"></i> {{ $fb['checkout_date'] }}</div>
                </td>
                <td class="py-3 px-3 text-right font-mono font-bold text-slate-700">
                  ₹ {{ number_format($fb['room_charges'], 2) }}
                </td>
                <td class="py-3 px-3 text-right font-mono whitespace-nowrap">
                  @if(($fb['extra_orders_count'] ?? 0) > 0)
                    @if($fb['extra_charged'] > 0)
                      <div class="font-bold text-amber-600" title="Added to Folio & Total Bill">
                        + ₹ {{ number_format($fb['extra_charged'], 2) }}
                      </div>
                    @endif
                    @if($fb['extra_paid_direct'] > 0)
                      <div class="text-[10px] text-emerald-700 font-bold">
                        <i class="fa-solid fa-check"></i> ₹ {{ number_format($fb['extra_paid_direct'], 2) }} (Paid)
                      </div>
                    @endif
                    <div class="text-[10px] text-amber-700 font-bold mt-0.5">
                      <i class="fa-solid fa-bell-concierge text-[9px]"></i> {{ $fb['extra_orders_count'] }} extra bill(s)
                    </div>
                    @if(!empty($fb['extra_orders_detailed']))
                      <div class="flex flex-col gap-1 mt-1 items-end">
                        @foreach($fb['extra_orders_detailed'] as $eOrd)
                          @if(!empty($eOrd['is_paid']))
                            <div class="text-[9px] text-emerald-800 bg-emerald-50 border border-emerald-200/80 rounded-md px-1.5 py-0.5 inline-flex items-center gap-1" title="{{ $eOrd['order_number'] }}: {{ $eOrd['items_summary'] }}">
                              <span>{{ $eOrd['date_short'] }}: ₹{{ number_format($eOrd['total_amount'], 2) }} (PAID)</span>
                              @if(!empty($eOrd['table_number']))
                                <span class="bg-emerald-100 text-emerald-800 px-1 rounded text-[8px] font-bold">{{ $eOrd['table_number'] }}</span>
                              @endif
                            </div>
                          @else
                            <div class="text-[9px] text-amber-800 bg-amber-50 border border-amber-200/80 rounded-md px-1.5 py-0.5 inline-flex items-center gap-1" title="{{ $eOrd['order_number'] }}: {{ $eOrd['items_summary'] }} (Added to Folio & Total Bill)">
                              <span><i class="fa-solid fa-plus text-[7px]"></i> {{ $eOrd['date_short'] }}: ₹{{ number_format($eOrd['total_amount'], 2) }}</span>
                              @if(!empty($eOrd['table_number']))
                                <span class="bg-amber-100 text-amber-800 px-1 rounded text-[8px] font-bold">{{ $eOrd['table_number'] }}</span>
                              @endif
                            </div>
                          @endif
                        @endforeach
                      </div>
                    @endif
                  @else
                    <span class="text-slate-400">₹ 0.00</span>
                  @endif
                </td>
                <td class="py-3 px-3 text-right font-mono font-black text-slate-900">
                  <div>₹ {{ number_format($fb['total_bill'], 2) }}</div>
                  @if($fb['extra_charged'] > 0)
                    <div class="text-[10px] text-amber-700 font-bold mt-0.5" title="Tariff (₹{{ number_format($fb['room_charges'], 2) }}) + Extra Services (₹{{ number_format($fb['extra_charged'], 2) }})">
                      (Room + Extra)
                    </div>
                  @endif
                </td>
                <td class="py-3 px-3 text-right font-mono font-bold text-emerald-700">
                  ₹ {{ number_format($fb['paid_amount'], 2) }}
                </td>
                <td class="py-3 px-3 text-right font-mono font-black {{ $fb['remaining_amount'] > 0.01 ? 'text-rose-600' : 'text-emerald-700' }}">
                  <div>₹ {{ number_format($fb['remaining_amount'], 2) }}</div>
                  @if($fb['extra_charged'] > 0 && $fb['remaining_amount'] > 0.01)
                    <div class="text-[9px] text-amber-700 font-bold mt-0.5">
                      (incl. +₹{{ number_format($fb['extra_charged'], 2) }} extra)
                    </div>
                  @endif
                </td>
                <td class="py-3 px-3 text-center whitespace-nowrap">
                  @if($fb['is_settled'])
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                      <i class="fa-solid fa-circle-check"></i> Settled
                    </span>
                  @else
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200/80">
                      <i class="fa-solid fa-clock"></i> Due
                    </span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="11" class="py-8 text-center text-slate-400 font-medium">
                  No front office bookings recorded for this date filter.
                </td>
              </tr>
            @endforelse
          </tbody>
          @if(count($foBookingsLedger) > 0)
            <tfoot>
              <tr class="bg-slate-50 font-bold border-t-2 border-slate-200 text-xs text-slate-700">
                <td colspan="5" class="py-3 px-3 text-right uppercase tracking-wider text-[11px] text-slate-500">Front Office Totals:</td>
                <td class="py-3 px-3 text-right font-mono">₹ {{ number_format($foTotalRoomTariffs, 2) }}</td>
                <td class="py-3 px-3 text-right font-mono text-amber-700">+₹ {{ number_format($foTotalExtraCharged, 2) }}</td>
                <td class="py-3 px-3 text-right font-mono font-black text-indigo-700 text-sm">₹ {{ number_format($foTotalGrossBill, 2) }}</td>
                <td class="py-3 px-3 text-right font-mono font-black text-emerald-700 text-sm">₹ {{ number_format($foTotalPaidOverall, 2) }}</td>
                <td class="py-3 px-3 text-right font-mono font-black text-rose-600 text-sm">₹ {{ number_format($foTotalReceivables, 2) }}</td>
                <td></td>
              </tr>
            </tfoot>
          @endif
        </table>
      </div>
    </div>

    <!-- TAB 3: POS & RESTAURANT SALES LEDGER -->
    <div id="tab-pos" class="acc-tab-pane hidden">
      <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200/80 flex items-center justify-between">
        <div>
          <h3 class="text-xs font-extrabold text-slate-900">Restaurant &amp; Room Food Orders</h3>
          <p class="text-[11px] text-slate-500 font-medium mt-0.5">All food bills, dishes ordered, GST &amp; payment modes</p>
        </div>
        <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-cyan-50 text-cyan-700 border border-cyan-200/80">{{ count($posOrdersList) }} POS Order(s)</span>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
              <th class="py-3 px-3 text-center w-10">SL</th>
              <th class="py-3 px-3">Order #</th>
              <th class="py-3 px-3">Order Type</th>
              <th class="py-3 px-3">Table / Room</th>
              <th class="py-3 px-3">Customer / Guest</th>
              <th class="py-3 px-3">Ordered Items</th>
              <th class="py-3 px-3 text-right">Subtotal</th>
              <th class="py-3 px-3 text-right">CGST &amp; SGST (2.5%+2.5%)</th>
              <th class="py-3 px-3 text-right">Total Bill</th>
              <th class="py-3 px-3 text-center">Billing Mode</th>
              <th class="py-3 px-3 text-center">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @forelse($posOrdersList as $idx => $po)
              <tr class="hover:bg-slate-50/60 transition-colors">
                <td class="py-3 px-3 text-center font-bold text-slate-400 font-mono">{{ $idx + 1 }}</td>
                <td class="py-3 px-3">
                  <div class="font-extrabold text-cyan-700 font-mono text-xs">{{ $po['order_number'] }}</div>
                  <div class="text-[10px] text-slate-500 font-medium mt-0.5">{{ $po['created_at'] }}</div>
                </td>
                <td class="py-3 px-3">
                  @if($po['order_type'] === 'Room Dining')
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                      <i class="fa-solid fa-bell-concierge"></i> Room Dining
                    </span>
                  @elseif($po['order_type'] === 'Table Dine-in')
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                      <i class="fa-solid fa-chair"></i> Table Dine-in
                    </span>
                  @else
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200/80">
                      <i class="fa-solid fa-bag-shopping"></i> Takeaway
                    </span>
                  @endif
                </td>
                <td class="py-3 px-3">
                  @if($po['table_number'] !== '-')
                    <div class="font-bold text-slate-900 flex items-center gap-1 text-xs">
                      <i class="fa-solid fa-chair text-emerald-600 text-[9px]"></i> {{ $po['table_number'] }}
                    </div>
                  @endif
                  @if($po['room_number'] !== '-')
                    <div class="text-[11px] text-indigo-700 font-bold font-mono mt-0.5 flex items-center gap-1">
                      <i class="fa-solid fa-door-open text-[9px]"></i> {{ $po['room_number'] }}
                    </div>
                  @endif
                  @if($po['table_number'] === '-' && $po['room_number'] === '-')
                    <span class="text-slate-400">-</span>
                  @endif
                </td>
                <td class="py-3 px-3">
                  <div class="font-bold text-slate-900">{{ $po['customer_name'] }}</div>
                  @if($po['customer_phone'] !== '-')
                    <div class="text-[11px] text-slate-500 font-mono mt-0.5 flex items-center gap-1">
                      <i class="fa-solid fa-phone text-[8px] opacity-60"></i> {{ $po['customer_phone'] }}
                    </div>
                  @endif
                </td>
                <td class="py-3 px-3 max-w-[240px]">
                  <div class="text-xs text-slate-800 font-semibold line-clamp-2">{{ $po['items_summary'] }}</div>
                  <div class="text-[10px] text-slate-500 font-medium mt-0.5">{{ $po['total_plates'] }} plate(s) served</div>
                </td>
                <td class="py-3 px-3 text-right font-mono font-bold text-slate-700">
                  ₹ {{ number_format($po['subtotal'], 2) }}
                </td>
                <td class="py-3 px-3 text-right font-mono text-slate-500">
                  @php
                    $cgstAmt = round($po['tax_amount'] / 2, 2);
                    $sgstAmt = round($po['tax_amount'] - $cgstAmt, 2);
                  @endphp
                  <div class="text-[11px] font-bold text-slate-700">₹ {{ number_format($po['tax_amount'], 2) }}</div>
                  <div class="text-[9.5px] text-slate-400 font-mono">C: ₹{{ number_format($cgstAmt, 2) }} | S: ₹{{ number_format($sgstAmt, 2) }}</div>
                </td>
                <td class="py-3 px-3 text-right font-mono font-black text-slate-900 text-xs">
                  ₹ {{ number_format($po['total_amount'], 2) }}
                  @if(!empty($po['special_instructions']) && str_contains($po['special_instructions'], 'Food Advance:'))
                    @php
                      preg_match('/\[Food Advance: (₹[0-9,.]+ cut from advance[^\]]*)\]/', $po['special_instructions'], $fam);
                      $faCutText = $fam[1] ?? 'Cut from Food Advance';
                    @endphp
                    <div class="mt-0.5">
                      <span class="inline-block text-[9px] font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 rounded px-1.5 py-0.2 whitespace-nowrap" title="{{ $po['special_instructions'] }}">
                        {{ $faCutText }}
                      </span>
                    </div>
                  @endif
                </td>
                <td class="py-3 px-3 text-center whitespace-nowrap">
                  @if($po['billing_type'] === 'Cash Paid')
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                      <i class="fa-solid fa-money-bill-wave"></i> Cash Paid
                    </span>
                  @elseif($po['billing_type'] === 'Digital UPI / Card Paid')
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                      <i class="fa-solid fa-qrcode"></i> UPI Paid
                    </span>
                  @else
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200/80">
                      <i class="fa-solid fa-file-invoice"></i> Room Folio
                    </span>
                    @if(!empty($po['special_instructions']) && str_contains($po['special_instructions'], 'Food Advance:'))
                      <div class="text-[9.5px] font-bold text-emerald-700 mt-1 flex items-center justify-center gap-1">
                        <i class="fa-solid fa-circle-check text-emerald-600 text-[8px]"></i> Co. Food Advance
                      </div>
                    @endif
                  @endif
                </td>
                <td class="py-3 px-3 text-center">
                  <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700">{{ $po['status'] }}</span>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="11" class="py-8 text-center text-slate-400 font-medium">
                  No POS dining orders found for this date filter.
                </td>
              </tr>
            @endforelse
          </tbody>
          @if(count($posOrdersList) > 0)
            <tfoot>
              <tr class="bg-slate-50 font-bold border-t-2 border-slate-200 text-xs text-slate-700">
                <td colspan="6" class="py-3 px-3 text-right uppercase tracking-wider text-[11px] text-slate-500">POS Sales Totals:</td>
                <td class="py-3 px-3 text-right font-mono">₹ {{ number_format($posSubtotal, 2) }}</td>
                <td class="py-3 px-3 text-right font-mono text-slate-500">₹ {{ number_format($posTaxCollected, 2) }}</td>
                <td class="py-3 px-3 text-right font-mono font-black text-cyan-700 text-sm">₹ {{ number_format($posGrossSales, 2) }}</td>
                <td colspan="2" class="py-3 px-3 text-slate-600 font-medium text-xs">
                  Direct Cash/UPI: <strong class="text-emerald-700 font-mono">₹{{ number_format($posDirectSales, 2) }}</strong> &bull; Folio: <strong class="text-amber-700 font-mono">₹{{ number_format($posFolioCharged, 2) }}</strong>
                </td>
              </tr>
            </tfoot>
          @endif
        </table>
      </div>
    </div>

    <!-- TAB 4: STORES & PROCUREMENT (EXPENSES) LEDGER -->
    <div id="tab-stores" class="acc-tab-pane hidden">
      <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200/80 flex items-center justify-between">
        <div>
          <h3 class="text-xs font-extrabold text-slate-900">Kitchen Stock &amp; Purchase Expenses</h3>
          <p class="text-[11px] text-slate-500 font-medium mt-0.5">Ingredients purchased, vendor rates &amp; kitchen stock updates</p>
        </div>
        <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200/80">{{ count($storeMovementsList) }} Movement(s)</span>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
              <th class="py-3 px-3 text-center w-10">SL</th>
              <th class="py-3 px-3">Date &amp; Time</th>
              <th class="py-3 px-3 text-center">Type</th>
              <th class="py-3 px-3">Dish / Raw Ingredient</th>
              <th class="py-3 px-3">Category</th>
              <th class="py-3 px-3 text-center">Quantity / Plates</th>
              <th class="py-3 px-3">Reference / Invoice #</th>
              <th class="py-3 px-3 text-right">Unit Rate</th>
              <th class="py-3 px-3 text-right">Procurement Expense</th>
              <th class="py-3 px-3">Issued / Remarks</th>
              <th class="py-3 px-3">Performed By</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @forelse($storeMovementsList as $idx => $sm)
              <tr class="hover:bg-slate-50/60 transition-colors">
                <td class="py-3 px-3 text-center font-bold text-slate-400 font-mono">{{ $idx + 1 }}</td>
                <td class="py-3 px-3 text-slate-500 whitespace-nowrap">{{ $sm['created_at'] }}</td>
                <td class="py-3 px-3 text-center">
                  @if($sm['type'] === 'IN')
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                      <i class="fa-solid fa-arrow-down"></i> INWARD
                    </span>
                  @else
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200/80">
                      <i class="fa-solid fa-arrow-up"></i> CONSUMED
                    </span>
                  @endif
                </td>
                <td class="py-3 px-3 font-bold text-slate-900">{{ $sm['item_name'] }}</td>
                <td class="py-3 px-3"><span class="px-2 py-0.5 rounded text-[11px] font-medium bg-slate-100 text-slate-700">{{ $sm['category'] }}</span></td>
                <td class="py-3 px-3 text-center font-bold font-mono">
                  @if($sm['type'] === 'IN')
                    <span class="text-emerald-700">+{{ $sm['quantity'] }}</span>
                  @else
                    <span class="text-slate-500">&minus;{{ $sm['quantity'] }}</span>
                  @endif
                </td>
                <td class="py-3 px-3 font-mono font-bold text-indigo-700 text-xs">
                  {{ $sm['reference_no'] }}
                </td>
                <td class="py-3 px-3 text-right font-mono text-slate-500">
                  {{ $sm['unit_cost'] ? '₹ ' . number_format($sm['unit_cost'], 2) : '-' }}
                </td>
                <td class="py-3 px-3 text-right font-mono font-bold {{ $sm['total_cost'] ? 'text-rose-600' : 'text-slate-400' }}">
                  {{ $sm['total_cost'] ? '₹ ' . number_format($sm['total_cost'], 2) : '-' }}
                </td>
                <td class="py-3 px-3 max-w-[200px] text-slate-600 truncate">
                  {{ $sm['remarks'] }}
                </td>
                <td class="py-3 px-3 text-slate-500 whitespace-nowrap">
                  {{ $sm['performed_by'] }}
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="11" class="py-8 text-center text-slate-400 font-medium">
                  No store movements or procurement records logged for this period.
                </td>
              </tr>
            @endforelse
          </tbody>
          @if(count($storeMovementsList) > 0)
            <tfoot>
              <tr class="bg-slate-50 font-bold border-t-2 border-slate-200 text-xs text-slate-700">
                <td colspan="8" class="py-3 px-3 text-right uppercase tracking-wider text-[11px] text-slate-500">Total Store Procurement Purchases:</td>
                <td class="py-3 px-3 text-right font-mono font-black text-rose-600 text-sm">
                  ₹ {{ number_format($storeTotalPurchases, 2) }}
                </td>
                <td colspan="2" class="py-3 px-3 text-slate-600 font-medium text-xs">
                  Inward Shipments: <strong>{{ $storeInwardCount }}</strong> &bull; Plates Yielded: <strong>{{ $storeTotalPlatesInward }}</strong>
                </td>
              </tr>
            </tfoot>
          @endif
        </table>
      </div>
    </div>

    <!-- TAB 4: SETTLED & UNSETTLED LEDGER -->
    <div id="tab-settled" class="acc-tab-pane hidden">
      <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-xs font-extrabold text-slate-900">Settled &amp; Unsettled Ledger</h3>
          <p class="text-[11px] text-slate-500 font-medium mt-0.5">Clear view of settled bills vs pending / unsettled dues across Front Office &amp; POS</p>
        </div>
        <div class="flex items-center gap-1.5">
          <button type="button" onclick="filterSettledLedger('all', this)" class="settled-filter-btn px-3 py-1 rounded-lg text-[11px] font-bold bg-slate-900 text-white cursor-pointer">
            All ({{ count($settledItems) }})
          </button>
          <button type="button" onclick="filterSettledLedger('settled', this)" class="settled-filter-btn px-3 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 cursor-pointer">
            Settled ({{ $settledCount }})
          </button>
          <button type="button" onclick="filterSettledLedger('unsettled', this)" class="settled-filter-btn px-3 py-1 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 cursor-pointer">
            Unsettled ({{ $unsettledCount }})
          </button>
        </div>
      </div>

      <div class="overflow-x-auto p-3 sm:p-4">
        <table class="w-full text-left border-collapse text-xs border border-slate-200">
          <thead>
            <tr class="bg-slate-100/80 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
              <th class="py-2.5 px-3 border border-slate-200 text-center w-10">SL</th>
              <th class="py-2.5 px-3 border border-slate-200">Source</th>
              <th class="py-2.5 px-3 border border-slate-200">Ref / Folio #</th>
              <th class="py-2.5 px-3 border border-slate-200">Guest / Party</th>
              <th class="py-2.5 px-3 border border-slate-200">Date / Period</th>
              <th class="py-2.5 px-3 border border-slate-200 text-right">Total Bill</th>
              <th class="py-2.5 px-3 border border-slate-200 text-right">Paid / Settled</th>
              <th class="py-2.5 px-3 border border-slate-200 text-right">Balance Due</th>
              <th class="py-2.5 px-3 border border-slate-200 text-center">Status</th>
            </tr>
          </thead>
          <tbody>
            @forelse($settledItems as $idx => $si)
              <tr class="settled-row hover:bg-slate-50/70" data-state="{{ $si['is_settled'] ? 'settled' : 'unsettled' }}">
                <td class="py-2.5 px-3 border border-slate-200 text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                <td class="py-2.5 px-3 border border-slate-200 font-bold text-slate-800 whitespace-nowrap">{{ $si['source'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 font-mono font-bold text-indigo-700 whitespace-nowrap">{{ $si['ref'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 font-semibold text-slate-800">{{ $si['party'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 text-slate-500 whitespace-nowrap">{{ $si['date'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 text-right font-mono font-bold text-slate-900 whitespace-nowrap">₹ {{ number_format($si['total'], 2) }}</td>
                <td class="py-2.5 px-3 border border-slate-200 text-right font-mono font-bold text-emerald-700 whitespace-nowrap">₹ {{ number_format($si['paid'], 2) }}</td>
                <td class="py-2.5 px-3 border border-slate-200 text-right font-mono font-black whitespace-nowrap {{ $si['due'] > 0 ? 'text-rose-600' : 'text-slate-400' }}">₹ {{ number_format($si['due'], 2) }}</td>
                <td class="py-2.5 px-3 border border-slate-200 text-center whitespace-nowrap">
                  @if($si['is_settled'])
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Settled</span>
                  @else
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Unsettled</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="9" class="py-10 text-center text-slate-400">No settled or unsettled records found for this period.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <!-- TAB 5: COMPANY SETTLED & UNSETTLED LEDGER -->
    <div id="tab-company-settled" class="acc-tab-pane hidden">
      <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-xs font-extrabold text-slate-900">Company Settled &amp; Unsettled Details</h3>
          <p class="text-[11px] text-slate-500 font-medium mt-0.5">Corporate / Company guest folios with settled vs pending balances</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
          <div class="flex items-center gap-1.5">
            <button type="button" onclick="filterCompanySettledLedger('all', this)" class="company-settled-filter-btn px-3 py-1 rounded-lg text-[11px] font-bold bg-slate-900 text-white cursor-pointer">
              All ({{ count($companyItems) }})
            </button>
            <button type="button" onclick="filterCompanySettledLedger('settled', this)" class="company-settled-filter-btn px-3 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 cursor-pointer">
              Settled ({{ $companySettledCount }})
            </button>
            <button type="button" onclick="filterCompanySettledLedger('unsettled', this)" class="company-settled-filter-btn px-3 py-1 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 cursor-pointer">
              Unsettled ({{ $companyUnsettledCount }})
            </button>
          </div>
          <a href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'company'])) }}"
             class="inline-flex items-center gap-1.5 h-8 px-3 text-[11px] font-bold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg transition-all shadow-2xs">
            <i class="fa-solid fa-file-excel text-emerald-600"></i> Export Company Excel
          </a>
        </div>
      </div>

      <div class="overflow-x-auto p-3 sm:p-4">
        <table class="w-full text-left border-collapse text-xs border border-slate-200">
          <thead>
            <tr class="bg-slate-100/80 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
              <th class="py-2.5 px-3 border border-slate-200 text-center w-10">SL</th>
              <th class="py-2.5 px-3 border border-slate-200">Company Name</th>
              <th class="py-2.5 px-3 border border-slate-200">Booking / Folio #</th>
              <th class="py-2.5 px-3 border border-slate-200">Guest</th>
              <th class="py-2.5 px-3 border border-slate-200">Room</th>
              <th class="py-2.5 px-3 border border-slate-200">Stay Dates</th>
              <th class="py-2.5 px-3 border border-slate-200 text-right">Grand Bill</th>
              <th class="py-2.5 px-3 border border-slate-200 text-right">Paid</th>
              <th class="py-2.5 px-3 border border-slate-200 text-right">Balance Due</th>
              <th class="py-2.5 px-3 border border-slate-200 text-center">Status</th>
            </tr>
          </thead>
          <tbody>
            @forelse($companyItems as $idx => $ci)
              <tr class="company-settled-row hover:bg-slate-50/70" data-state="{{ $ci['is_settled'] ? 'settled' : 'unsettled' }}">
                <td class="py-2.5 px-3 border border-slate-200 text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                <td class="py-2.5 px-3 border border-slate-200 font-extrabold text-amber-800 whitespace-nowrap">{{ $ci['company_name'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 font-mono font-bold text-indigo-700 whitespace-nowrap">{{ $ci['booking_number'] }} / {{ $ci['folio_number'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 font-semibold text-slate-800">{{ $ci['guest_name'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 font-mono text-slate-600 whitespace-nowrap">{{ $ci['room_number'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 text-slate-500 whitespace-nowrap">{{ $ci['checkin_date'] }} - {{ $ci['checkout_date'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 text-right font-mono font-bold text-slate-900 whitespace-nowrap">₹ {{ number_format($ci['total_bill'], 2) }}</td>
                <td class="py-2.5 px-3 border border-slate-200 text-right font-mono font-bold text-emerald-700 whitespace-nowrap">₹ {{ number_format($ci['paid_amount'], 2) }}</td>
                <td class="py-2.5 px-3 border border-slate-200 text-right font-mono font-black whitespace-nowrap {{ $ci['remaining_amount'] > 0 ? 'text-rose-600' : 'text-slate-400' }}">₹ {{ number_format($ci['remaining_amount'], 2) }}</td>
                <td class="py-2.5 px-3 border border-slate-200 text-center whitespace-nowrap">
                  @if($ci['is_settled'])
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Settled</span>
                  @else
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Unsettled</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="10" class="py-10 text-center text-slate-400">No company settled or unsettled records found for this period.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

  </div>

  </div>
</main>
<!-- PRINTABLE CONTAINER (Only visible during print) -->
<div id="printable-accounts-area" class="hidden print:block">
  <div class="p-6 text-black font-sans">
    <div class="flex justify-between border-b-2 border-black pb-3 mb-4">
      <div>
        <h1 class="text-lg font-bold">HOTEL SAGAR SONNET</h1>
        <div class="text-xs mt-1">Comprehensive Accounts &amp; Financial Master Statement</div>
        <div class="text-[10px] text-gray-600">Station Road, Luxury Wing PMS Reconciliation</div>
      </div>
      <div class="text-right text-xs">
        <div><strong>Accounting Period:</strong> {{ $filterLabel }}</div>
        <div>Generated: {{ now()->format('d M Y, h:i A') }}</div>
        <div>Audited Cashier / System Administrator</div>
      </div>
    </div>

    <!-- 4 Print Summary Boxes -->
    <div class="grid grid-cols-4 gap-3 mb-4">
      <div class="border border-black p-2 text-center">
        <div class="text-[9px] font-bold uppercase">Total Inflow Collected</div>
        <div class="text-sm font-bold mt-1">₹ {{ number_format($totalRealizedCollections, 2) }}</div>
      </div>
      <div class="border border-black p-2 text-center">
        <div class="text-[9px] font-bold uppercase">Gross Billings Incurred</div>
        <div class="text-sm font-bold mt-1">₹ {{ number_format($totalGrossRevenue, 2) }}</div>
      </div>
      <div class="border border-black p-2 text-center">
        <div class="text-[9px] font-bold uppercase">Store Procurement Cost</div>
        <div class="text-sm font-bold mt-1">₹ {{ number_format($storeTotalPurchases, 2) }}</div>
      </div>
      <div class="border border-black p-2 text-center">
        <div class="text-[9px] font-bold uppercase">Net Operating Position</div>
        <div class="text-sm font-bold mt-1">₹ {{ number_format($netOperatingPosition, 2) }}</div>
      </div>
    </div>

    <!-- Print Tables Summary -->
    <h3 class="text-xs font-bold uppercase border-b border-black pb-1 mb-2">Department Highlights</h3>
    <table class="w-full border-collapse text-[10px] mb-4">
      <thead>
        <tr class="border-b border-black bg-gray-100 font-bold">
          <th class="p-1.5 text-left">Department</th>
          <th class="p-1.5 text-right">Transactions</th>
          <th class="p-1.5 text-right">Total Gross</th>
          <th class="p-1.5 text-right">Direct Paid</th>
          <th class="p-1.5 text-right">Balance / Pending</th>
        </tr>
      </thead>
      <tbody>
        <tr class="border-b border-gray-200">
          <td class="p-1.5 font-bold">Front Office Accommodations</td>
          <td class="p-1.5 text-right">{{ count($foBookingsLedger) }} Bookings</td>
          <td class="p-1.5 text-right">₹ {{ number_format($foTotalGrossBill, 2) }}</td>
          <td class="p-1.5 text-right">₹ {{ number_format($foTotalPaidOverall, 2) }}</td>
          <td class="p-1.5 text-right">₹ {{ number_format($foTotalReceivables, 2) }}</td>
        </tr>
        <tr class="border-b border-gray-200">
          <td class="p-1.5 font-bold">POS Restaurant &amp; Dining</td>
          <td class="p-1.5 text-right">{{ count($posOrdersList) }} Orders</td>
          <td class="p-1.5 text-right">₹ {{ number_format($posGrossSales, 2) }}</td>
          <td class="p-1.5 text-right">₹ {{ number_format($posDirectSales, 2) }}</td>
          <td class="p-1.5 text-right">₹ {{ number_format($posFolioCharged, 2) }} (Folio)</td>
        </tr>
        <tr class="border-b border-gray-200">
          <td class="p-1.5 font-bold">Kitchen Store Procurements (Expense)</td>
          <td class="p-1.5 text-right">{{ $storeInwardCount }} Shipments</td>
          <td class="p-1.5 text-right">&minus; ₹ {{ number_format($storeTotalPurchases, 2) }}</td>
          <td class="p-1.5 text-right">&minus; ₹ {{ number_format($storeTotalPurchases, 2) }}</td>
          <td class="p-1.5 text-right">0.00</td>
        </tr>
      </tbody>
    </table>

    <div class="text-[9px] text-gray-500 text-center mt-6 pt-2 border-t border-gray-200">
      Hotel Sagar Sonnet Accounting Management System &bull; Automatically Reconciled PMS Financial Audit Trail
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  function switchAccTab(tabId, btn) {
    document.querySelectorAll('.acc-tab-btn').forEach(b => {
      b.className = 'acc-tab-btn inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-200/80 hover:bg-slate-50 transition-all cursor-pointer whitespace-nowrap shadow-xs';
    });
    document.querySelectorAll('.acc-tab-pane').forEach(p => p.classList.add('hidden'));

    if (btn) {
      btn.className = 'acc-tab-btn inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer whitespace-nowrap bg-indigo-50 text-indigo-700 border border-indigo-200/80 shadow-xs';
    }
    const pane = document.getElementById(tabId);
    if (pane) pane.classList.remove('hidden');
  }

  function filterSettledLedger(state, btn) {
    document.querySelectorAll('.settled-filter-btn').forEach(b => {
      b.className = 'settled-filter-btn px-3 py-1 rounded-lg text-[11px] font-bold bg-white text-slate-600 border border-slate-200 cursor-pointer';
    });
    if (btn) {
      btn.className = 'settled-filter-btn px-3 py-1 rounded-lg text-[11px] font-bold bg-slate-900 text-white cursor-pointer';
    }
    document.querySelectorAll('.settled-row').forEach(row => {
      if (state === 'all' || row.dataset.state === state) {
        row.style.display = '';
      } else {
        row.style.display = 'none';
      }
    });
  }

  function filterCompanySettledLedger(state, btn) {
    document.querySelectorAll('.company-settled-filter-btn').forEach(b => {
      b.className = 'company-settled-filter-btn px-3 py-1 rounded-lg text-[11px] font-bold bg-white text-slate-600 border border-slate-200 cursor-pointer';
    });
    if (btn) {
      btn.className = 'company-settled-filter-btn px-3 py-1 rounded-lg text-[11px] font-bold bg-slate-900 text-white cursor-pointer';
    }
    document.querySelectorAll('.company-settled-row').forEach(row => {
      if (state === 'all' || row.dataset.state === state) {
        row.style.display = '';
      } else {
        row.style.display = 'none';
      }
    });
  }
</script>
@endpush
