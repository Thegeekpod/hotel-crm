@extends('frontoffice.layouts.app')

@section('title', 'Accounts & Financial Ledgers - Hotel Sagar Sonnet')

@section('content')
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container print:hidden">

  <!-- 1. Header & Quick Date Pills -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 sm:p-5">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
      <div>
        <h1 class="text-lg font-black text-slate-900 tracking-tight flex items-center gap-2.5 m-0">
          <span class="w-8 h-8 rounded-xl bg-indigo-50 border border-indigo-200/60 flex items-center justify-center text-indigo-600 shadow-xs">
            <i class="fa-solid fa-file-invoice-dollar text-sm"></i>
          </span>
          <span>Accounts Summary</span>
        </h1>
        <p class="text-xs text-slate-500 font-medium mt-1 m-0">
          Click any KPI below to view its live Bar Chart &amp; related bordered ledger table
        </p>
      </div>

      <!-- Quick Preset Date Pills -->
      <div class="flex items-center gap-1.5 p-1 bg-slate-100/80 border border-slate-200/70 rounded-xl flex-wrap">
        <a href="{{ route('accounts.index', ['date_filter' => 'today', 'search' => $search, 'company' => $companyFilter]) }}"
           class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $filterType === 'today' ? 'bg-white text-indigo-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white/50' }}">
          Today
        </a>
        <a href="{{ route('accounts.index', ['date_filter' => 'yesterday', 'search' => $search, 'company' => $companyFilter]) }}"
           class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $filterType === 'yesterday' ? 'bg-white text-indigo-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white/50' }}">
          Yesterday
        </a>
        <a href="{{ route('accounts.index', ['date_filter' => 'this_week', 'search' => $search, 'company' => $companyFilter]) }}"
           class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $filterType === 'this_week' ? 'bg-white text-indigo-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white/50' }}">
          This Week
        </a>
        <a href="{{ route('accounts.index', ['date_filter' => 'this_month', 'search' => $search, 'company' => $companyFilter]) }}"
           class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $filterType === 'this_month' ? 'bg-white text-indigo-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white/50' }}">
          This Month
        </a>
        <a href="{{ route('accounts.index', ['date_filter' => 'all', 'search' => $search, 'company' => $companyFilter]) }}"
           class="px-3 py-1.5 text-xs font-bold rounded-lg transition-all {{ $filterType === 'all' ? 'bg-white text-indigo-600 shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white/50' }}">
          All Time
        </a>
      </div>
    </div>
  </div>

  <!-- 2. Top Compact KPI Cards — Single Row, Clickable -->
  <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2.5">

    <!-- 1. Front Office -->
    <div onclick="switchAccTab('tab-frontoffice', document.getElementById('acc-btn-frontoffice'))" class="bg-white rounded-xl border border-slate-200 hover:border-indigo-400 shadow-2xs p-3 flex flex-col justify-between cursor-pointer transition-all">
      <div class="flex items-center justify-between gap-1.5">
        <span class="text-[11px] font-extrabold text-slate-700 truncate">Front Office</span>
        <span class="w-6 h-6 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-[10px] shrink-0">
          <i class="fa-solid fa-hotel"></i>
        </span>
      </div>
      <div class="text-sm sm:text-base font-black font-mono text-slate-900 mt-1.5">
        ₹ {{ number_format($foTotalGrossBill, 0) }}
      </div>
      <div class="text-[10px] text-slate-500 font-semibold mt-1 pt-1 border-t border-slate-100 truncate">
        {{ count($foBookingsLedger) }} Bookings
      </div>
    </div>

    <!-- 2. POS -->
    <div onclick="switchAccTab('tab-pos', document.getElementById('acc-btn-pos'))" class="bg-white rounded-xl border border-slate-200 hover:border-cyan-400 shadow-2xs p-3 flex flex-col justify-between cursor-pointer transition-all">
      <div class="flex items-center justify-between gap-1.5">
        <span class="text-[11px] font-extrabold text-slate-700 truncate">POS Sales</span>
        <span class="w-6 h-6 rounded-lg bg-cyan-50 text-cyan-600 flex items-center justify-center text-[10px] shrink-0">
          <i class="fa-solid fa-utensils"></i>
        </span>
      </div>
      <div class="text-sm sm:text-base font-black font-mono text-slate-900 mt-1.5">
        ₹ {{ number_format($posGrossSales, 0) }}
      </div>
      <div class="text-[10px] text-slate-500 font-semibold mt-1 pt-1 border-t border-slate-100 truncate">
        RF: {{ count($posRfOrdersList) }} • RMF: {{ count($posRmfOrdersList) }}
      </div>
    </div>

    <!-- 3. Stock Entry (Store) -->
    <div onclick="switchAccTab('tab-stores', document.getElementById('acc-btn-stores'))" class="bg-white rounded-xl border border-slate-200 hover:border-amber-400 shadow-2xs p-3 flex flex-col justify-between cursor-pointer transition-all">
      <div class="flex items-center justify-between gap-1.5">
        <span class="text-[11px] font-extrabold text-slate-700 truncate">Store Stock</span>
        <span class="w-6 h-6 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-[10px] shrink-0">
          <i class="fa-solid fa-boxes-stacked"></i>
        </span>
      </div>
      <div class="text-sm sm:text-base font-black font-mono text-slate-900 mt-1.5">
        ₹ {{ number_format($storeTotalPurchases, 0) }}
      </div>
      <div class="text-[10px] text-slate-500 font-semibold mt-1 pt-1 border-t border-slate-100 truncate">
        {{ $storeInwardCount }} Entries
      </div>
    </div>

    <!-- 4. Settled Only -->
    <div onclick="switchAccTab('tab-settled', document.getElementById('acc-btn-settled'))" class="bg-white rounded-xl border border-emerald-200 hover:border-emerald-400 shadow-2xs p-3 flex flex-col justify-between cursor-pointer transition-all">
      <div class="flex items-center justify-between gap-1.5">
        <span class="text-[11px] font-extrabold text-emerald-800 truncate">Settled Bills</span>
        <span class="w-6 h-6 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-[10px] shrink-0">
          <i class="fa-solid fa-circle-check"></i>
        </span>
      </div>
      <div class="text-sm sm:text-base font-black font-mono text-emerald-700 mt-1.5">
        ₹ {{ number_format($settledTotalAmt, 0) }}
      </div>
      <div class="text-[10px] text-emerald-700 font-semibold mt-1 pt-1 border-t border-slate-100 truncate">
        FO: {{ count($foSettledList) }} • POS: {{ count($posSettledList) }}
      </div>
    </div>

    <!-- 5. Unsettled Only -->
    <div onclick="switchAccTab('tab-unsettled', document.getElementById('acc-btn-unsettled'))" class="bg-white rounded-xl border border-rose-200 hover:border-rose-400 shadow-2xs p-3 flex flex-col justify-between cursor-pointer transition-all">
      <div class="flex items-center justify-between gap-1.5">
        <span class="text-[11px] font-extrabold text-rose-800 truncate">Unsettled</span>
        <span class="w-6 h-6 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-[10px] shrink-0">
          <i class="fa-solid fa-clock"></i>
        </span>
      </div>
      <div class="text-sm sm:text-base font-black font-mono text-rose-600 mt-1.5">
        ₹ {{ number_format($unsettledTotalAmt, 0) }}
      </div>
      <div class="text-[10px] text-rose-600 font-semibold mt-1 pt-1 border-t border-slate-100 truncate">
        FO: {{ count($foUnsettledList) }} • POS: {{ count($posUnsettledList) }}
      </div>
    </div>

    <!-- 6. Company Settled -->
    <div onclick="switchAccTab('tab-company-settled', document.getElementById('acc-btn-company-settled'))" class="bg-white rounded-xl border border-teal-200 hover:border-teal-400 shadow-2xs p-3 flex flex-col justify-between cursor-pointer transition-all">
      <div class="flex items-center justify-between gap-1.5">
        <span class="text-[11px] font-extrabold text-teal-800 truncate">Co. Settled</span>
        <span class="w-6 h-6 rounded-lg bg-teal-50 text-teal-600 flex items-center justify-center text-[10px] shrink-0">
          <i class="fa-solid fa-building-circle-check"></i>
        </span>
      </div>
      <div class="text-sm sm:text-base font-black font-mono text-teal-700 mt-1.5">
        ₹ {{ number_format($companySettledTotalAmt, 0) }}
      </div>
      <div class="text-[10px] text-teal-700 font-semibold mt-1 pt-1 border-t border-slate-100 truncate">
        {{ count($companySettledList) }} Folios
      </div>
    </div>

    <!-- 7. Company Unsettled -->
    <div onclick="switchAccTab('tab-company-unsettled', document.getElementById('acc-btn-company-unsettled'))" class="bg-white rounded-xl border border-amber-200 hover:border-amber-400 shadow-2xs p-3 flex flex-col justify-between cursor-pointer transition-all">
      <div class="flex items-center justify-between gap-1.5">
        <span class="text-[11px] font-extrabold text-amber-800 truncate">Co. Unsettled</span>
        <span class="w-6 h-6 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-[10px] shrink-0">
          <i class="fa-solid fa-building-circle-exclamation"></i>
        </span>
      </div>
      <div class="text-sm sm:text-base font-black font-mono text-amber-700 mt-1.5">
        ₹ {{ number_format($companyUnsettledDueAmt, 0) }}
      </div>
      <div class="text-[10px] text-amber-700 font-semibold mt-1 pt-1 border-t border-slate-100 truncate">
        {{ count($companyUnsettledList) }} Folios
      </div>
    </div>

  </div>

  <!-- 2C. Dynamic Bar Chart Card (Updates on KPI Click & Company Filter) -->
  <div id="acc-bar-chart-card" class="bg-white rounded-2xl border border-slate-200 shadow-xs p-4 sm:p-5">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-3 border-b border-slate-100">
      <div class="flex items-center gap-2">
        <span class="w-7 h-7 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-600 flex items-center justify-center text-xs">
          <i class="fa-solid fa-chart-column"></i>
        </span>
        <div>
          <h3 id="acc-chart-title" class="text-xs sm:text-sm font-black text-slate-900 m-0">Front Office Revenue Breakdown</h3>
          <p class="text-[11px] text-slate-500 m-0">Exact live figures for selected KPI &amp; filters ({{ $filterLabel }})</p>
        </div>
      </div>
      <div id="acc-chart-legend" class="flex flex-wrap items-center gap-2 text-[11px] font-bold"></div>
    </div>
    <div id="acc-bar-chart-container" class="w-full min-h-[250px] pt-3 pb-2 px-3 overflow-x-auto border border-slate-100 rounded-xl bg-slate-50/40"></div>
  </div>

  <!-- 2D. Filters Bar (Below Bar Chart, Above Table — matching wireframe) -->
  <form method="GET" action="{{ route('accounts.index') }}" class="bg-white rounded-2xl border border-slate-200 shadow-xs p-3.5 sm:p-4 flex flex-wrap items-end gap-3">
    <input type="hidden" name="date_filter" value="custom">
    <div>
      <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">From</label>
      <input type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}"
             class="h-9 px-3 text-xs font-medium rounded-lg border border-slate-300 bg-white focus:outline-none focus:border-indigo-500">
    </div>
    <div>
      <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">To</label>
      <input type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}"
             class="h-9 px-3 text-xs font-medium rounded-lg border border-slate-300 bg-white focus:outline-none focus:border-indigo-500">
    </div>
    <div>
      <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Company Filter</label>
      <select name="company" id="acc-global-company-filter" onchange="this.form.submit()"
              class="h-9 px-3 text-xs font-bold rounded-lg border border-indigo-300 bg-white text-slate-800 focus:outline-none focus:border-indigo-500 min-w-[180px]">
        <option value="">All Companies</option>
        @foreach($companyFilterOptions as $cOpt)
          <option value="{{ $cOpt }}" {{ strcasecmp((string)$companyFilter, (string)$cOpt) === 0 ? 'selected' : '' }}>{{ $cOpt }}</option>
        @endforeach
      </select>
    </div>
    <div class="flex-1 min-w-[180px]">
      <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Search</label>
      <input type="text" name="search" value="{{ $search }}" placeholder="Search guest, company, order, vendor..."
             class="h-9 px-3 text-xs font-medium rounded-lg border border-slate-300 bg-white focus:outline-none focus:border-indigo-500 w-full">
    </div>
    <div class="flex items-center gap-2 flex-wrap">
      <button type="submit" class="inline-flex items-center gap-1.5 h-9 px-4 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg cursor-pointer border-0">
        <i class="fa-solid fa-filter"></i> Apply
      </button>
      @if($companyFilter || $search)
        <a href="{{ route('accounts.index', ['date_filter' => $filterType]) }}" class="inline-flex items-center h-9 px-3 text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg no-underline">Reset</a>
      @endif
      <a href="{{ route('accounts.export', request()->query()) }}"
         class="inline-flex items-center gap-1.5 h-9 px-3 text-xs font-bold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg no-underline">
        <i class="fa-solid fa-file-excel text-emerald-600"></i> Export
      </a>
      <button type="button" id="btn-generate-company-bill" onclick="openCombinedCompanyBill()" disabled
              class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-extrabold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg cursor-pointer border-0 disabled:opacity-45 disabled:cursor-not-allowed">
        <i class="fa-solid fa-file-invoice"></i> Combined Company Bill (<span id="acc-selected-count">0</span>)
      </button>
    </div>
  </form>

  <style>
    .acc-bordered-table { border-collapse: collapse !important; width: 100%; }
    .acc-bordered-table th, .acc-bordered-table td { border: 1px solid #cbd5e1 !important; }
    .acc-bordered-table thead th { background: #eef4ff; color: #0f172a; }
  </style>

  <!-- 3. Main Workspace Tabbed Container (7 Separated Tabs) -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden acc-tables-wrapper">
    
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
              class="acc-tab-btn inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold text-emerald-700 bg-emerald-50/60 border border-emerald-200/80 hover:bg-emerald-50 transition-all cursor-pointer whitespace-nowrap shadow-xs" 
              onclick="switchAccTab('tab-settled', this)">
        <i class="fa-solid fa-circle-check"></i> Settled
        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">{{ $settledTotalCount }}</span>
      </button>
      <button type="button" id="acc-btn-unsettled"
              class="acc-tab-btn inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold text-rose-700 bg-rose-50/60 border border-rose-200/80 hover:bg-rose-50 transition-all cursor-pointer whitespace-nowrap shadow-xs" 
              onclick="switchAccTab('tab-unsettled', this)">
        <i class="fa-solid fa-clock"></i> Unsettled
        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">{{ $unsettledTotalCount }}</span>
      </button>
      <button type="button" id="acc-btn-company-settled"
              class="acc-tab-btn inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold text-teal-700 bg-teal-50/60 border border-teal-200/80 hover:bg-teal-50 transition-all cursor-pointer whitespace-nowrap shadow-xs" 
              onclick="switchAccTab('tab-company-settled', this)">
        <i class="fa-solid fa-building-circle-check"></i> Company Settled
        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-teal-100 text-teal-800">{{ count($companySettledList) }}</span>
      </button>
      <button type="button" id="acc-btn-company-unsettled"
              class="acc-tab-btn inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold text-amber-800 bg-amber-50/60 border border-amber-200/80 hover:bg-amber-50 transition-all cursor-pointer whitespace-nowrap shadow-xs" 
              onclick="switchAccTab('tab-company-unsettled', this)">
        <i class="fa-solid fa-building-circle-exclamation"></i> Company Unsettled
        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">{{ count($companyUnsettledList) }}</span>
      </button>
    </div>

    <!-- TAB 1: FRONT OFFICE FINANCIAL LEDGER -->
    <div id="tab-frontoffice" class="acc-tab-pane">
      <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-xs font-extrabold text-slate-900">Room Bookings &amp; Guest Bills</h3>
          <p class="text-[11px] text-slate-500 font-medium mt-0.5">Room charges, extra services, payments received &amp; remaining dues</p>
        </div>
        <div class="flex items-center gap-2">
          <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">{{ count($foBookingsLedger) }} Record(s)</span>
          <a href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'frontoffice'])) }}"
             class="inline-flex items-center gap-1.5 h-8 px-3 text-[11px] font-bold text-emerald-800 bg-white hover:bg-emerald-50 border border-emerald-200 rounded-lg transition-all shadow-2xs">
            <i class="fa-solid fa-file-excel text-emerald-600"></i> Export Front Office
          </a>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs acc-bordered-table">
          <thead>
            <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
              <th class="py-3 px-2 text-center w-9"><input type="checkbox" onchange="toggleAllAccRows(this, '#tab-frontoffice')" class="accent-indigo-600 cursor-pointer"></th>
              <th class="py-3 px-3 text-center w-10">SL</th>
              <th class="py-3 px-3">Booking #</th>
              <th class="py-3 px-3">Guest</th>
              <th class="py-3 px-3 text-center">Room</th>
              <th class="py-3 px-3 text-right">Total Bill</th>
              <th class="py-3 px-3 text-right">Paid</th>
              <th class="py-3 px-3 text-right">Balance Due</th>
              <th class="py-3 px-3">Payment Mode</th>
              <th class="py-3 px-3 text-center">Status</th>
              <th class="py-3 px-3 text-center">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @forelse($foBookingsLedger as $idx => $fb)
              <tr class="hover:bg-slate-50/60 transition-colors">
                <td class="py-3 px-2 text-center"><input type="checkbox" class="acc-row-chk accent-indigo-600 cursor-pointer" data-bill-b64="{{ base64_encode(json_encode($fb)) }}" onchange="updateCompanyBillButtonState()"></td>
                <td class="py-3 px-3 text-center font-bold text-slate-400 font-mono">{{ $idx + 1 }}</td>
                <td class="py-3 px-3 font-extrabold text-indigo-700 font-mono text-xs whitespace-nowrap">{{ $fb['booking_number'] }}</td>
                <td class="py-3 px-3 font-bold text-slate-900">{{ $fb['guest_name'] }}</td>
                <td class="py-3 px-3 text-center whitespace-nowrap">
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-xs font-bold font-mono bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                    {{ $fb['room_number'] }}
                  </span>
                </td>
                <td class="py-3 px-3 text-right font-mono font-black text-slate-900 whitespace-nowrap">₹ {{ number_format($fb['total_bill'], 2) }}</td>
                <td class="py-3 px-3 text-right font-mono font-bold text-emerald-700 whitespace-nowrap">₹ {{ number_format($fb['paid_amount'], 2) }}</td>
                <td class="py-3 px-3 text-right font-mono font-black whitespace-nowrap {{ $fb['remaining_amount'] > 0.01 ? 'text-rose-600' : 'text-emerald-700' }}">₹ {{ number_format($fb['remaining_amount'], 2) }}</td>
                <td class="py-3 px-3 whitespace-nowrap">
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10.5px] font-bold {{ ($fb['payment_mode'] ?? 'Pending') === 'Pending' ? 'bg-slate-100 text-slate-500 border border-slate-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200/80' }}">
                    {{ $fb['payment_mode'] ?? 'Pending' }}
                  </span>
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
                <td class="py-3 px-3 text-center whitespace-nowrap">
                  <button type="button"
                          data-item-b64="{{ base64_encode(json_encode($fb)) }}"
                          onclick="openAccDetailModalFromBtn('fo', this)"
                          class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-indigo-700 text-white text-[11px] font-bold transition-colors cursor-pointer">
                    <i class="fa-solid fa-eye text-[10px]"></i> View
                  </button>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="10" class="py-8 text-center text-slate-400 font-medium">
                  No front office bookings recorded for this date filter.
                </td>
              </tr>
            @endforelse
          </tbody>
          @if(count($foBookingsLedger) > 0)
            <tfoot>
              <tr class="bg-slate-50 font-bold border-t-2 border-slate-200 text-xs text-slate-700">
                <td colspan="4" class="py-3 px-3 text-right uppercase tracking-wider text-[11px] text-slate-500">Front Office Totals:</td>
                <td class="py-3 px-3 text-right font-mono font-black text-indigo-700 text-sm">₹ {{ number_format($foTotalGrossBill, 2) }}</td>
                <td class="py-3 px-3 text-right font-mono font-black text-emerald-700 text-sm">₹ {{ number_format($foTotalPaidOverall, 2) }}</td>
                <td class="py-3 px-3 text-right font-mono font-black text-rose-600 text-sm">₹ {{ number_format($foTotalReceivables, 2) }}</td>
                <td colspan="3"></td>
              </tr>
            </tfoot>
          @endif
        </table>
      </div>
    </div>

    <!-- TAB 2: POS & RESTAURANT SALES LEDGER (SEPARATED RF & RMF) -->
    <div id="tab-pos" class="acc-tab-pane hidden">
      <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-xs font-extrabold text-slate-900">Restaurant (/RF) &amp; Room Food (/RMF) Orders — Separated</h3>
          <p class="text-[11px] text-slate-500 font-medium mt-0.5">RF and RMF food bills shown separately with payment modes</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <div class="inline-flex items-center p-1 rounded-xl bg-white border border-slate-200/80 shadow-2xs gap-1">
            <button type="button" onclick="switchAccPosGroup('all', this)" class="acc-pos-subbtn px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-900 text-white cursor-pointer transition-colors">
              All ({{ count($posOrdersList) }})
            </button>
            <button type="button" onclick="switchAccPosGroup('rf', this)" class="acc-pos-subbtn px-2.5 py-1 rounded-lg text-[11px] font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer transition-colors">
              RF Restaurant ({{ count($posRfOrdersList) }})
            </button>
            <button type="button" onclick="switchAccPosGroup('rmf', this)" class="acc-pos-subbtn px-2.5 py-1 rounded-lg text-[11px] font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer transition-colors">
              RMF Room Food ({{ count($posRmfOrdersList) }})
            </button>
          </div>
          <a href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'pos'])) }}"
             class="inline-flex items-center gap-1.5 h-8 px-3 text-[11px] font-bold text-emerald-800 bg-white hover:bg-emerald-50 border border-emerald-200 rounded-lg transition-all shadow-2xs">
            <i class="fa-solid fa-file-excel text-emerald-600"></i> Export POS (RF + RMF)
          </a>
        </div>
      </div>

      @php
        $posSections = [
          [
            'key' => 'rf',
            'title' => '1. POS — RF (Restaurant / Takeaway Bills)',
            'subtitle' => 'Restaurant Dine-In & Takeaway bills (/RF)',
            'badgeClass' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
            'headerBg' => 'bg-emerald-50/50 border-emerald-200/80',
            'icon' => 'fa-utensils text-emerald-600',
            'exportScope' => 'pos_rf',
            'exportLabel' => 'Export RF',
            'totalLabel' => 'RF Sales Total:',
            'rows' => $posRfOrdersList,
            'gross' => $posRfGrossSales,
            'direct' => $posRfDirectSales,
            'folio' => $posRfFolioCharged,
            'emptyMsg' => 'No RF restaurant/takeaway bills found for this date filter.',
          ],
          [
            'key' => 'rmf',
            'title' => '2. POS — RMF (Room Service / Room Food Bills)',
            'subtitle' => 'Room Dining food bills (/RMF)',
            'badgeClass' => 'bg-cyan-50 text-cyan-700 border-cyan-200/80',
            'headerBg' => 'bg-cyan-50/50 border-cyan-200/80',
            'icon' => 'fa-bell-concierge text-cyan-600',
            'exportScope' => 'pos_rmf',
            'exportLabel' => 'Export RMF',
            'totalLabel' => 'RMF Sales Total:',
            'rows' => $posRmfOrdersList,
            'gross' => $posRmfGrossSales,
            'direct' => $posRmfDirectSales,
            'folio' => $posRmfFolioCharged,
            'emptyMsg' => 'No RMF room food bills found for this date filter.',
          ],
        ];
      @endphp

      <div class="p-4 sm:p-5 space-y-5">
        @foreach($posSections as $sec)
          <div id="acc-pos-section-{{ $sec['key'] }}" class="acc-pos-section rounded-xl border border-slate-200 overflow-hidden bg-white">
            <div class="px-4 py-3 {{ $sec['headerBg'] }} border-b flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2">
                <i class="fa-solid {{ $sec['icon'] }} text-xs"></i>
                <div>
                  <h4 class="text-xs font-extrabold text-slate-900">{{ $sec['title'] }}</h4>
                  <p class="text-[10.5px] text-slate-500 font-medium">{{ $sec['subtitle'] }}</p>
                </div>
              </div>
              <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold border {{ $sec['badgeClass'] }}">{{ count($sec['rows']) }} Bill(s)</span>
                <a href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => $sec['exportScope']])) }}"
                   class="inline-flex items-center gap-1.5 h-7 px-2.5 text-[11px] font-bold text-emerald-800 bg-white hover:bg-emerald-50 border border-emerald-200 rounded-lg transition-all shadow-2xs">
                  <i class="fa-solid fa-file-excel text-emerald-600"></i> {{ $sec['exportLabel'] }}
                </a>
              </div>
            </div>

            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse text-xs">
                <thead>
                  <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-3 px-3 text-center w-10">SL</th>
                    <th class="py-3 px-3">Order #</th>
                    <th class="py-3 px-3">Type</th>
                    <th class="py-3 px-3">Table / Room</th>
                    <th class="py-3 px-3">Guest</th>
                    <th class="py-3 px-3">Payment Mode</th>
                    <th class="py-3 px-3 text-right">Total Bill</th>
                    <th class="py-3 px-3 text-center">Status</th>
                    <th class="py-3 px-3 text-center">Action</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  @forelse($sec['rows'] as $idx => $po)
                    @php
                      $pmStr = (string)($po['payment_mode'] ?? '-');
                      $pmLow = strtolower($pmStr);
                      $pmBadge = str_contains($pmLow, 'cash')
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80'
                        : (str_contains($pmLow, 'upi') || str_contains($pmLow, 'card') || str_contains($pmLow, 'qr')
                            ? 'bg-indigo-50 text-indigo-700 border-indigo-200/80'
                            : 'bg-amber-50 text-amber-800 border-amber-200/80');
                    @endphp
                    <tr class="hover:bg-slate-50/60 transition-colors">
                      <td class="py-3 px-3 text-center font-bold text-slate-400 font-mono">{{ $idx + 1 }}</td>
                      <td class="py-3 px-3 font-extrabold text-cyan-700 font-mono text-xs whitespace-nowrap">{{ $po['order_number'] }}</td>
                      <td class="py-3 px-3 whitespace-nowrap font-semibold text-slate-700">{{ $po['order_type'] }}</td>
                      <td class="py-3 px-3 font-mono font-bold text-slate-700 whitespace-nowrap">{{ $po['table_number'] !== '-' ? $po['table_number'] : $po['room_number'] }}</td>
                      <td class="py-3 px-3 font-bold text-slate-900">{{ $po['customer_name'] }}</td>
                      <td class="py-3 px-3 whitespace-nowrap">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10.5px] font-bold border {{ $pmBadge }}">
                          {{ $pmStr }}
                        </span>
                      </td>
                      <td class="py-3 px-3 text-right font-mono font-black text-slate-900 whitespace-nowrap">₹ {{ number_format($po['total_amount'], 2) }}</td>
                      <td class="py-3 px-3 text-center whitespace-nowrap">
                        @if(!empty($po['is_settled']))
                          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">Settled</span>
                        @else
                          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200/80">Unsettled</span>
                        @endif
                      </td>
                      <td class="py-3 px-3 text-center whitespace-nowrap">
                        <button type="button"
                                data-item-b64="{{ base64_encode(json_encode($po)) }}"
                                onclick="openAccDetailModalFromBtn('pos', this)"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-cyan-700 text-white text-[11px] font-bold transition-colors cursor-pointer">
                          <i class="fa-solid fa-eye text-[10px]"></i> View
                        </button>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="9" class="py-6 text-center text-slate-400 font-medium">{{ $sec['emptyMsg'] }}</td>
                    </tr>
                  @endforelse
                </tbody>
                @if(count($sec['rows']) > 0)
                  <tfoot>
                    <tr class="bg-slate-50 font-bold border-t-2 border-slate-200 text-xs text-slate-700">
                      <td colspan="6" class="py-3 px-3 text-right uppercase tracking-wider text-[11px] text-slate-500">{{ $sec['totalLabel'] }}</td>
                      <td class="py-3 px-3 text-right font-mono font-black text-cyan-700 text-sm">₹ {{ number_format($sec['gross'], 2) }}</td>
                      <td colspan="2" class="py-3 px-3 text-slate-600 font-medium text-[11px]">
                        Direct: <strong class="text-emerald-700 font-mono">₹{{ number_format($sec['direct'], 2) }}</strong> &bull; Folio: <strong class="text-amber-700 font-mono">₹{{ number_format($sec['folio'], 2) }}</strong>
                      </td>
                    </tr>
                  </tfoot>
                @endif
              </table>
            </div>
          </div>
        @endforeach

        @if(count($posOrdersList) > 0)
          <div class="px-4 py-3 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="font-extrabold uppercase tracking-wider text-slate-600">Combined POS Total (RF + RMF):</span>
            <div class="flex flex-wrap items-center gap-4">
              <span>RF: <strong class="font-mono text-emerald-700">₹ {{ number_format($posRfGrossSales, 2) }}</strong></span>
              <span>RMF: <strong class="font-mono text-cyan-700">₹ {{ number_format($posRmfGrossSales, 2) }}</strong></span>
              <span>Grand Total: <strong class="font-mono font-black text-slate-900 text-sm">₹ {{ number_format($posGrossSales, 2) }}</strong></span>
            </div>
          </div>
        @endif
      </div>
    </div>

    <!-- TAB 3: STORES & PROCUREMENT (EXPENSES) LEDGER -->
    <div id="tab-stores" class="acc-tab-pane hidden">
      <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-xs font-extrabold text-slate-900">Kitchen Stock &amp; Purchase Expenses</h3>
          <p class="text-[11px] text-slate-500 font-medium mt-0.5">Ingredients purchased, vendor rates &amp; kitchen stock updates</p>
        </div>
        <div class="flex items-center gap-2">
          <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200/80">{{ count($storeMovementsList) }} Movement(s)</span>
          <a href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'stores'])) }}"
             class="inline-flex items-center gap-1.5 h-8 px-3 text-[11px] font-bold text-emerald-800 bg-white hover:bg-emerald-50 border border-emerald-200 rounded-lg transition-all shadow-2xs">
            <i class="fa-solid fa-file-excel text-emerald-600"></i> Export Store Stock
          </a>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
              <th class="py-3 px-3 text-center w-10">SL</th>
              <th class="py-3 px-3">Date</th>
              <th class="py-3 px-3 text-center">Type</th>
              <th class="py-3 px-3">Item</th>
              <th class="py-3 px-3 text-center">Qty</th>
              <th class="py-3 px-3 text-right">Total Cost</th>
              <th class="py-3 px-3 text-center">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @forelse($storeMovementsList as $idx => $sm)
              <tr class="hover:bg-slate-50/60 transition-colors">
                <td class="py-3 px-3 text-center font-bold text-slate-400 font-mono">{{ $idx + 1 }}</td>
                <td class="py-3 px-3 text-slate-500 whitespace-nowrap">{{ $sm['created_at'] }}</td>
                <td class="py-3 px-3 text-center whitespace-nowrap">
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
                <td class="py-3 px-3 text-center font-bold font-mono whitespace-nowrap">
                  @if($sm['type'] === 'IN')
                    <span class="text-emerald-700">+{{ $sm['quantity'] }}</span>
                  @else
                    <span class="text-slate-500">&minus;{{ $sm['quantity'] }}</span>
                  @endif
                </td>
                <td class="py-3 px-3 text-right font-mono font-bold whitespace-nowrap {{ $sm['total_cost'] ? 'text-rose-600' : 'text-slate-400' }}">
                  {{ $sm['total_cost'] ? '₹ ' . number_format($sm['total_cost'], 2) : '-' }}
                </td>
                <td class="py-3 px-3 text-center whitespace-nowrap">
                  <button type="button"
                          data-item-b64="{{ base64_encode(json_encode($sm)) }}"
                          onclick="openAccDetailModalFromBtn('store', this)"
                          class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-amber-700 text-white text-[11px] font-bold transition-colors cursor-pointer">
                    <i class="fa-solid fa-eye text-[10px]"></i> View
                  </button>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="py-8 text-center text-slate-400 font-medium">
                  No store movements or procurement records logged for this period.
                </td>
              </tr>
            @endforelse
          </tbody>
          @if(count($storeMovementsList) > 0)
            <tfoot>
              <tr class="bg-slate-50 font-bold border-t-2 border-slate-200 text-xs text-slate-700">
                <td colspan="5" class="py-3 px-3 text-right uppercase tracking-wider text-[11px] text-slate-500">Total Store Purchases:</td>
                <td class="py-3 px-3 text-right font-mono font-black text-rose-600 text-sm">
                  ₹ {{ number_format($storeTotalPurchases, 2) }}
                </td>
                <td class="py-3 px-3 text-center text-[11px] text-slate-500">
                  IN: {{ $storeInwardCount }}
                </td>
              </tr>
            </tfoot>
          @endif
        </table>
      </div>
    </div>

    <!-- TAB 4: SETTLED ONLY (Front Office & POS separated) -->
    <div id="tab-settled" class="acc-tab-pane hidden">
      <div class="px-6 py-4 bg-emerald-50/70 border-b border-emerald-200/80 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-xs font-extrabold text-emerald-900 flex items-center gap-1.5">
            <i class="fa-solid fa-circle-check text-emerald-600"></i> Settled Bills Only
          </h3>
          <p class="text-[11px] text-emerald-700 font-medium mt-0.5">All fully cleared Front Office room bookings &amp; POS food orders shown separately (no unsettled dues mixed)</p>
        </div>
        <div class="flex items-center gap-2">
          <span class="px-3 py-1 rounded-lg text-xs font-black font-mono bg-white text-emerald-700 border border-emerald-200 shadow-2xs">
            {{ $settledTotalCount }} Settled Record(s)
          </span>
          <a href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'settled'])) }}"
             class="inline-flex items-center gap-1.5 h-8 px-3 text-[11px] font-bold text-emerald-800 bg-white hover:bg-emerald-50 border border-emerald-200 rounded-lg transition-all shadow-2xs">
            <i class="fa-solid fa-file-excel text-emerald-600"></i> Export Settled
          </a>
        </div>
      </div>

      <div class="p-4 space-y-6">
        <!-- 4A. Front Office Settled -->
        <div class="rounded-xl border border-slate-200 overflow-hidden">
          <div class="px-4 py-3 bg-indigo-50/70 border-b border-indigo-200/70 flex items-center justify-between">
            <div class="flex items-center gap-2">
              <i class="fa-solid fa-hotel text-indigo-600 text-xs"></i>
              <h4 class="text-xs font-extrabold text-slate-900">1. Front Office — Settled Room Folios ({{ count($foSettledList) }})</h4>
            </div>
            <span class="text-xs font-black font-mono text-emerald-700">Paid: ₹ {{ number_format($settledFoTotalAmt, 2) }}</span>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                  <th class="py-2.5 px-3 text-center w-10">SL</th>
                  <th class="py-2.5 px-3">Booking #</th>
                  <th class="py-2.5 px-3">Guest</th>
                  <th class="py-2.5 px-3 text-center">Room</th>
                  <th class="py-2.5 px-3 text-right">Total Bill</th>
                  <th class="py-2.5 px-3 text-right">Paid</th>
                  <th class="py-2.5 px-3">Payment Mode</th>
                  <th class="py-2.5 px-3 text-center">Status</th>
                  <th class="py-2.5 px-3 text-center">Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                @forelse($foSettledList as $idx => $fs)
                  <tr class="hover:bg-emerald-50/30">
                    <td class="py-2.5 px-3 text-center font-mono text-slate-400">{{ $idx + 1 }}</td>
                    <td class="py-2.5 px-3 font-mono font-bold text-indigo-700 whitespace-nowrap">{{ $fs['booking_number'] }}</td>
                    <td class="py-2.5 px-3 font-bold text-slate-900">{{ $fs['guest_name'] }}</td>
                    <td class="py-2.5 px-3 text-center font-mono font-bold text-indigo-700 whitespace-nowrap">{{ $fs['room_number'] }}</td>
                    <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">₹ {{ number_format($fs['total_bill'], 2) }}</td>
                    <td class="py-2.5 px-3 text-right font-mono font-black text-emerald-700 whitespace-nowrap">₹ {{ number_format($fs['paid_amount'], 2) }}</td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                      <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10.5px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">{{ $fs['payment_mode'] ?? 'Paid' }}</span>
                    </td>
                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Settled</span>
                    </td>
                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                      <button type="button"
                              data-item-b64="{{ base64_encode(json_encode($fs)) }}"
                              onclick="openAccDetailModalFromBtn('fo', this)"
                              class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-indigo-700 text-white text-[11px] font-bold transition-colors cursor-pointer">
                        <i class="fa-solid fa-eye text-[10px]"></i> View
                      </button>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="9" class="py-6 text-center text-slate-400">No settled Front Office bookings in this period.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

        <!-- 4B. POS Settled -->
        <div class="rounded-xl border border-slate-200 overflow-hidden">
          <div class="px-4 py-3 bg-cyan-50/70 border-b border-cyan-200/70 flex items-center justify-between">
            <div class="flex items-center gap-2">
              <i class="fa-solid fa-utensils text-cyan-600 text-xs"></i>
              <h4 class="text-xs font-extrabold text-slate-900">2. POS — Settled Food Orders ({{ count($posSettledList) }})</h4>
            </div>
            <span class="text-xs font-black font-mono text-emerald-700">Total: ₹ {{ number_format($settledPosTotalAmt, 2) }}</span>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                  <th class="py-2.5 px-3 text-center w-10">SL</th>
                  <th class="py-2.5 px-3">Order #</th>
                  <th class="py-2.5 px-3">Group</th>
                  <th class="py-2.5 px-3">Type</th>
                  <th class="py-2.5 px-3">Guest</th>
                  <th class="py-2.5 px-3">Payment Mode</th>
                  <th class="py-2.5 px-3 text-right">Amount</th>
                  <th class="py-2.5 px-3 text-center">Status</th>
                  <th class="py-2.5 px-3 text-center">Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                @forelse($posSettledList as $idx => $ps)
                  <tr class="hover:bg-emerald-50/30">
                    <td class="py-2.5 px-3 text-center font-mono text-slate-400">{{ $idx + 1 }}</td>
                    <td class="py-2.5 px-3 font-mono font-bold text-cyan-700 whitespace-nowrap">{{ $ps['order_number'] }}</td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                      <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold {{ ($ps['pos_category'] ?? 'RF') === 'RMF' ? 'bg-cyan-50 text-cyan-700 border border-cyan-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">{{ $ps['pos_category'] ?? 'RF' }}</span>
                    </td>
                    <td class="py-2.5 px-3 font-semibold text-slate-700 whitespace-nowrap">{{ $ps['order_type'] }}</td>
                    <td class="py-2.5 px-3 font-semibold text-slate-900">{{ $ps['customer_name'] }}</td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                      <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10.5px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">{{ $ps['payment_mode'] ?? ($ps['billing_type'] ?? '-') }}</span>
                    </td>
                    <td class="py-2.5 px-3 text-right font-mono font-black text-emerald-700 whitespace-nowrap">₹ {{ number_format($ps['total_amount'], 2) }}</td>
                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Settled</span>
                    </td>
                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                      <button type="button"
                              data-item-b64="{{ base64_encode(json_encode($ps)) }}"
                              onclick="openAccDetailModalFromBtn('pos', this)"
                              class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-cyan-700 text-white text-[11px] font-bold transition-colors cursor-pointer">
                        <i class="fa-solid fa-eye text-[10px]"></i> View
                      </button>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="9" class="py-6 text-center text-slate-400">No settled POS orders in this period.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 5: UNSETTLED ONLY (Front Office & POS separated) -->
    <div id="tab-unsettled" class="acc-tab-pane hidden">
      <div class="px-6 py-4 bg-rose-50/70 border-b border-rose-200/80 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-xs font-extrabold text-rose-900 flex items-center gap-1.5">
            <i class="fa-solid fa-clock text-rose-600"></i> Unsettled / Pending Dues Only
          </h3>
          <p class="text-[11px] text-rose-700 font-medium mt-0.5">Pending Front Office balances &amp; unpaid POS orders shown separately (no settled bills mixed)</p>
        </div>
        <div class="flex items-center gap-2">
          <span class="px-3 py-1 rounded-lg text-xs font-black font-mono bg-white text-rose-700 border border-rose-200 shadow-2xs">
            {{ $unsettledTotalCount }} Unsettled Record(s)
          </span>
          <a href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'unsettled'])) }}"
             class="inline-flex items-center gap-1.5 h-8 px-3 text-[11px] font-bold text-emerald-800 bg-white hover:bg-emerald-50 border border-emerald-200 rounded-lg transition-all shadow-2xs">
            <i class="fa-solid fa-file-excel text-emerald-600"></i> Export Unsettled
          </a>
        </div>
      </div>

      <div class="p-4 space-y-6">
        <!-- 5A. Front Office Unsettled -->
        <div class="rounded-xl border border-slate-200 overflow-hidden">
          <div class="px-4 py-3 bg-indigo-50/70 border-b border-indigo-200/70 flex items-center justify-between">
            <div class="flex items-center gap-2">
              <i class="fa-solid fa-hotel text-indigo-600 text-xs"></i>
              <h4 class="text-xs font-extrabold text-slate-900">1. Front Office — Unsettled / Due Folios ({{ count($foUnsettledList) }})</h4>
            </div>
            <span class="text-xs font-black font-mono text-rose-600">Total Due: ₹ {{ number_format($unsettledFoDueAmt, 2) }}</span>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                  <th class="py-2.5 px-3 text-center w-10">SL</th>
                  <th class="py-2.5 px-3">Booking #</th>
                  <th class="py-2.5 px-3">Guest</th>
                  <th class="py-2.5 px-3 text-center">Room</th>
                  <th class="py-2.5 px-3 text-right">Total Bill</th>
                  <th class="py-2.5 px-3 text-right">Balance Due</th>
                  <th class="py-2.5 px-3 text-center">Status</th>
                  <th class="py-2.5 px-3 text-center">Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                @forelse($foUnsettledList as $idx => $fu)
                  <tr class="hover:bg-rose-50/30">
                    <td class="py-2.5 px-3 text-center font-mono text-slate-400">{{ $idx + 1 }}</td>
                    <td class="py-2.5 px-3 font-mono font-bold text-indigo-700 whitespace-nowrap">{{ $fu['booking_number'] }}</td>
                    <td class="py-2.5 px-3 font-bold text-slate-900">{{ $fu['guest_name'] }}</td>
                    <td class="py-2.5 px-3 text-center font-mono font-bold text-indigo-700 whitespace-nowrap">{{ $fu['room_number'] }}</td>
                    <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">₹ {{ number_format($fu['total_bill'], 2) }}</td>
                    <td class="py-2.5 px-3 text-right font-mono font-black text-rose-600 whitespace-nowrap">₹ {{ number_format($fu['remaining_amount'], 2) }}</td>
                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Unsettled</span>
                    </td>
                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                      <a href="{{ route('frontoffice.folio.view', $fu['id']) }}"
                         class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-indigo-700 text-white text-[11px] font-bold transition-colors no-underline"
                         title="Open Settlement Folio View">
                        <i class="fa-solid fa-eye text-[10px]"></i> View
                      </a>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="8" class="py-6 text-center text-slate-400">No unsettled Front Office bookings in this period.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

        <!-- 5B. POS Unsettled -->
        <div class="rounded-xl border border-slate-200 overflow-hidden">
          <div class="px-4 py-3 bg-cyan-50/70 border-b border-cyan-200/70 flex items-center justify-between">
            <div class="flex items-center gap-2">
              <i class="fa-solid fa-utensils text-cyan-600 text-xs"></i>
              <h4 class="text-xs font-extrabold text-slate-900">2. POS — Unsettled / Pending Food Orders ({{ count($posUnsettledList) }})</h4>
            </div>
            <span class="text-xs font-black font-mono text-rose-600">Pending: ₹ {{ number_format($unsettledPosDueAmt, 2) }}</span>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                  <th class="py-2.5 px-3 text-center w-10">SL</th>
                  <th class="py-2.5 px-3">Order #</th>
                  <th class="py-2.5 px-3">Group</th>
                  <th class="py-2.5 px-3">Type</th>
                  <th class="py-2.5 px-3">Guest</th>
                  <th class="py-2.5 px-3">Payment Mode</th>
                  <th class="py-2.5 px-3 text-right">Due Amount</th>
                  <th class="py-2.5 px-3 text-center">Status</th>
                  <th class="py-2.5 px-3 text-center">Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                @forelse($posUnsettledList as $idx => $pu)
                  <tr class="hover:bg-rose-50/30">
                    <td class="py-2.5 px-3 text-center font-mono text-slate-400">{{ $idx + 1 }}</td>
                    <td class="py-2.5 px-3 font-mono font-bold text-cyan-700 whitespace-nowrap">{{ $pu['order_number'] }}</td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                      <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold {{ ($pu['pos_category'] ?? 'RF') === 'RMF' ? 'bg-cyan-50 text-cyan-700 border border-cyan-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">{{ $pu['pos_category'] ?? 'RF' }}</span>
                    </td>
                    <td class="py-2.5 px-3 font-semibold text-slate-700 whitespace-nowrap">{{ $pu['order_type'] }}</td>
                    <td class="py-2.5 px-3 font-semibold text-slate-900">{{ $pu['customer_name'] }}</td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                      <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10.5px] font-bold bg-amber-50 text-amber-800 border border-amber-200/80">{{ $pu['payment_mode'] ?? ($pu['billing_type'] ?? '-') }}</span>
                    </td>
                    <td class="py-2.5 px-3 text-right font-mono font-black text-rose-600 whitespace-nowrap">₹ {{ number_format($pu['total_amount'], 2) }}</td>
                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Unsettled</span>
                    </td>
                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                      <button type="button"
                              data-item-b64="{{ base64_encode(json_encode($pu)) }}"
                              onclick="openAccDetailModalFromBtn('pos', this)"
                              class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-cyan-700 text-white text-[11px] font-bold transition-colors cursor-pointer">
                        <i class="fa-solid fa-eye text-[10px]"></i> View
                      </button>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="9" class="py-6 text-center text-slate-400">No unsettled POS orders in this period.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 6: COMPANY SETTLED ONLY -->
    <div id="tab-company-settled" class="acc-tab-pane hidden">
      <div class="px-6 py-4 bg-teal-50/70 border-b border-teal-200/80 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-xs font-extrabold text-teal-900 flex items-center gap-1.5">
            <i class="fa-solid fa-building-circle-check text-teal-600"></i> Company Settled Folios Only
          </h3>
          <p class="text-[11px] text-teal-700 font-medium mt-0.5">Fully cleared Corporate / Company guest folios (no unsettled company bills mixed)</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <div class="relative">
            <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-[11px]"></i>
            <input type="text" id="company-settled-search" value="{{ $companyFilter }}"
                   oninput="filterCompanyTabTable('settled')"
                   placeholder="Search company, guest, booking..."
                   class="h-8 pl-7 pr-3 w-48 sm:w-56 text-[11px] font-medium rounded-lg border border-teal-200 bg-white focus:outline-none focus:border-teal-500">
          </div>
          <select id="company-settled-select" onchange="filterCompanyTabTable('settled')"
                  class="h-8 px-2.5 text-[11px] font-bold rounded-lg border border-teal-200 bg-white text-slate-700 focus:outline-none focus:border-teal-500 max-w-[180px]">
            <option value="">All Companies</option>
            @foreach($companyFilterOptions as $cOpt)
              <option value="{{ $cOpt }}" {{ strcasecmp((string)$companyFilter, (string)$cOpt) === 0 ? 'selected' : '' }}>{{ $cOpt }}</option>
            @endforeach
          </select>
          <span id="company-settled-summary-badge" class="px-2.5 py-1 rounded-lg text-xs font-bold font-mono bg-white text-teal-800 border border-teal-200">
            {{ count($companySettledList) }} Settled &bull; ₹ {{ number_format($companySettledTotalAmt, 2) }}
          </span>
          <a id="company-settled-export-btn"
             data-base-url="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'company_settled'])) }}"
             href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'company_settled'])) }}"
             class="inline-flex items-center gap-1.5 h-8 px-3 text-[11px] font-bold text-emerald-800 bg-white hover:bg-emerald-50 border border-emerald-200 rounded-lg transition-all shadow-2xs">
            <i class="fa-solid fa-file-excel text-emerald-600"></i> Export Company Settled
          </a>
        </div>
      </div>

      <div class="overflow-x-auto p-3 sm:p-4">
        <table class="w-full text-left border-collapse text-xs border border-slate-200 acc-bordered-table">
          <thead>
            <tr class="bg-slate-100/80 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
              <th class="py-2.5 px-2 border border-slate-200 text-center w-9"><input type="checkbox" onchange="toggleAllAccRows(this, '#tab-company-settled')" class="accent-teal-600 cursor-pointer"></th>
              <th class="py-2.5 px-3 border border-slate-200 text-center w-10">SL</th>
              <th class="py-2.5 px-3 border border-slate-200">Company Name</th>
              <th class="py-2.5 px-3 border border-slate-200">Booking #</th>
              <th class="py-2.5 px-3 border border-slate-200">Guest</th>
              <th class="py-2.5 px-3 border border-slate-200">Room</th>
              <th class="py-2.5 px-3 border border-slate-200 text-right">Total Bill</th>
              <th class="py-2.5 px-3 border border-slate-200 text-right">Paid</th>
              <th class="py-2.5 px-3 border border-slate-200 text-center">Status</th>
              <th class="py-2.5 px-3 border border-slate-200 text-center">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($companySettledList as $idx => $cs)
              <tr class="hover:bg-teal-50/30 company-settled-row"
                  data-company="{{ strtolower((string)($cs['company_name'] ?? '')) }}"
                  data-guest="{{ strtolower((string)($cs['guest_name'] ?? '')) }}"
                  data-booking="{{ strtolower((string)($cs['booking_number'] ?? '')) }}"
                  data-room="{{ strtolower((string)($cs['room_number'] ?? '')) }}"
                  data-amount="{{ (float)($cs['paid_amount'] ?? 0) }}">
                <td class="py-2.5 px-2 border border-slate-200 text-center"><input type="checkbox" class="acc-row-chk accent-teal-600 cursor-pointer" data-bill-b64="{{ base64_encode(json_encode($cs)) }}" onchange="updateCompanyBillButtonState()"></td>
                <td class="py-2.5 px-3 border border-slate-200 text-center font-mono text-slate-500 company-row-sl">{{ $idx + 1 }}</td>
                <td class="py-2.5 px-3 border border-slate-200 font-extrabold text-amber-800 whitespace-nowrap">{{ $cs['company_name'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 font-mono font-bold text-indigo-700 whitespace-nowrap">{{ $cs['booking_number'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 font-semibold text-slate-800">{{ $cs['guest_name'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 font-mono text-slate-600 whitespace-nowrap">{{ $cs['room_number'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 text-right font-mono font-bold text-slate-900 whitespace-nowrap">₹ {{ number_format($cs['total_bill'], 2) }}</td>
                <td class="py-2.5 px-3 border border-slate-200 text-right font-mono font-black text-emerald-700 whitespace-nowrap">₹ {{ number_format($cs['paid_amount'], 2) }}</td>
                <td class="py-2.5 px-3 border border-slate-200 text-center whitespace-nowrap">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Settled</span>
                </td>
                <td class="py-2.5 px-3 border border-slate-200 text-center whitespace-nowrap">
                  <a href="{{ route('frontoffice.folio.view', $cs['id']) }}"
                     class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-indigo-700 text-white text-[11px] font-bold transition-colors no-underline"
                     title="Open Settlement Folio View">
                    <i class="fa-solid fa-eye text-[10px]"></i> View
                  </a>
                </td>
              </tr>
            @empty
              <tr><td colspan="9" class="py-10 text-center text-slate-400">No settled company records found for this period.</td></tr>
            @endforelse
            <tr id="company-settled-empty-filter" class="hidden"><td colspan="9" class="py-8 text-center text-slate-400 font-medium">No matching company settled records found.</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- TAB 7: COMPANY UNSETTLED ONLY -->
    <div id="tab-company-unsettled" class="acc-tab-pane hidden">
      <div class="px-6 py-4 bg-amber-50/70 border-b border-amber-200/80 flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 class="text-xs font-extrabold text-amber-900 flex items-center gap-1.5">
            <i class="fa-solid fa-building-circle-exclamation text-amber-600"></i> Company Unsettled Folios Only
          </h3>
          <p class="text-[11px] text-amber-800 font-medium mt-0.5">Pending Corporate / Company dues (no settled company bills mixed)</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <div class="relative">
            <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-[11px]"></i>
            <input type="text" id="company-unsettled-search" value="{{ $companyFilter }}"
                   oninput="filterCompanyTabTable('unsettled')"
                   placeholder="Search company, guest, booking..."
                   class="h-8 pl-7 pr-3 w-48 sm:w-56 text-[11px] font-medium rounded-lg border border-amber-200 bg-white focus:outline-none focus:border-amber-500">
          </div>
          <select id="company-unsettled-select" onchange="filterCompanyTabTable('unsettled')"
                  class="h-8 px-2.5 text-[11px] font-bold rounded-lg border border-amber-200 bg-white text-slate-700 focus:outline-none focus:border-amber-500 max-w-[180px]">
            <option value="">All Companies</option>
            @foreach($companyFilterOptions as $cOpt)
              <option value="{{ $cOpt }}" {{ strcasecmp((string)$companyFilter, (string)$cOpt) === 0 ? 'selected' : '' }}>{{ $cOpt }}</option>
            @endforeach
          </select>
          <span id="company-unsettled-summary-badge" class="px-2.5 py-1 rounded-lg text-xs font-bold font-mono bg-white text-rose-700 border border-rose-200">
            {{ count($companyUnsettledList) }} Unsettled &bull; Due: ₹ {{ number_format($companyUnsettledDueAmt, 2) }}
          </span>
          <a id="company-unsettled-export-btn"
             data-base-url="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'company_unsettled'])) }}"
             href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'company_unsettled'])) }}"
             class="inline-flex items-center gap-1.5 h-8 px-3 text-[11px] font-bold text-emerald-800 bg-white hover:bg-emerald-50 border border-emerald-200 rounded-lg transition-all shadow-2xs">
            <i class="fa-solid fa-file-excel text-emerald-600"></i> Export Company Unsettled
          </a>
        </div>
      </div>

      <div class="overflow-x-auto p-3 sm:p-4">
        <table class="w-full text-left border-collapse text-xs border border-slate-200 acc-bordered-table">
          <thead>
            <tr class="bg-slate-100/80 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
              <th class="py-2.5 px-2 border border-slate-200 text-center w-9"><input type="checkbox" onchange="toggleAllAccRows(this, '#tab-company-unsettled')" class="accent-amber-600 cursor-pointer"></th>
              <th class="py-2.5 px-3 border border-slate-200 text-center w-10">SL</th>
              <th class="py-2.5 px-3 border border-slate-200">Company Name</th>
              <th class="py-2.5 px-3 border border-slate-200">Booking #</th>
              <th class="py-2.5 px-3 border border-slate-200">Guest</th>
              <th class="py-2.5 px-3 border border-slate-200">Room</th>
              <th class="py-2.5 px-3 border border-slate-200 text-right">Total Bill</th>
              <th class="py-2.5 px-3 border border-slate-200 text-right">Balance Due</th>
              <th class="py-2.5 px-3 border border-slate-200 text-center">Status</th>
              <th class="py-2.5 px-3 border border-slate-200 text-center">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($companyUnsettledList as $idx => $cu)
              <tr class="hover:bg-rose-50/30 company-unsettled-row"
                  data-company="{{ strtolower((string)($cu['company_name'] ?? '')) }}"
                  data-guest="{{ strtolower((string)($cu['guest_name'] ?? '')) }}"
                  data-booking="{{ strtolower((string)($cu['booking_number'] ?? '')) }}"
                  data-room="{{ strtolower((string)($cu['room_number'] ?? '')) }}"
                  data-amount="{{ (float)($cu['remaining_amount'] ?? 0) }}">
                <td class="py-2.5 px-2 border border-slate-200 text-center"><input type="checkbox" class="acc-row-chk accent-amber-600 cursor-pointer" data-bill-b64="{{ base64_encode(json_encode($cu)) }}" onchange="updateCompanyBillButtonState()"></td>
                <td class="py-2.5 px-3 border border-slate-200 text-center font-mono text-slate-500 company-row-sl">{{ $idx + 1 }}</td>
                <td class="py-2.5 px-3 border border-slate-200 font-extrabold text-amber-800 whitespace-nowrap">{{ $cu['company_name'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 font-mono font-bold text-indigo-700 whitespace-nowrap">{{ $cu['booking_number'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 font-semibold text-slate-800">{{ $cu['guest_name'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 font-mono text-slate-600 whitespace-nowrap">{{ $cu['room_number'] }}</td>
                <td class="py-2.5 px-3 border border-slate-200 text-right font-mono font-bold text-slate-900 whitespace-nowrap">₹ {{ number_format($cu['total_bill'], 2) }}</td>
                <td class="py-2.5 px-3 border border-slate-200 text-right font-mono font-black text-rose-600 whitespace-nowrap">₹ {{ number_format($cu['remaining_amount'], 2) }}</td>
                <td class="py-2.5 px-3 border border-slate-200 text-center whitespace-nowrap">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Unsettled</span>
                </td>
                <td class="py-2.5 px-3 border border-slate-200 text-center whitespace-nowrap">
                  <a href="{{ route('frontoffice.folio.view', $cu['id']) }}"
                     class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-indigo-700 text-white text-[11px] font-bold transition-colors no-underline"
                     title="Open Settlement Folio View">
                    <i class="fa-solid fa-eye text-[10px]"></i> View
                  </a>
                </td>
              </tr>
            @empty
              <tr><td colspan="9" class="py-10 text-center text-slate-400">No unsettled company records found for this period.</td></tr>
            @endforelse
            <tr id="company-unsettled-empty-filter" class="hidden"><td colspan="9" class="py-8 text-center text-slate-400 font-medium">No matching company unsettled records found.</td></tr>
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
          <td class="p-1.5 font-bold">POS Restaurant &amp; Takeaway (/RF)</td>
          <td class="p-1.5 text-right">{{ count($posRfOrdersList) }} Orders</td>
          <td class="p-1.5 text-right">₹ {{ number_format($posRfGrossSales, 2) }}</td>
          <td class="p-1.5 text-right">₹ {{ number_format($posRfDirectSales, 2) }}</td>
          <td class="p-1.5 text-right">₹ {{ number_format($posRfFolioCharged, 2) }} (Folio)</td>
        </tr>
        <tr class="border-b border-gray-200">
          <td class="p-1.5 font-bold">POS Room Service / Dining (/RMF)</td>
          <td class="p-1.5 text-right">{{ count($posRmfOrdersList) }} Orders</td>
          <td class="p-1.5 text-right">₹ {{ number_format($posRmfGrossSales, 2) }}</td>
          <td class="p-1.5 text-right">₹ {{ number_format($posRmfDirectSales, 2) }}</td>
          <td class="p-1.5 text-right">₹ {{ number_format($posRmfFolioCharged, 2) }} (Folio)</td>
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

<!-- Accounts Detail Modal (View Full Details) -->
<div id="acc-detail-modal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4" onclick="if(event.target===this) closeAccDetailModal()">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
    <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between gap-3">
      <div>
        <h3 id="acc-mdl-title" class="text-sm font-extrabold text-slate-900 m-0">Record Details</h3>
        <p id="acc-mdl-sub" class="text-[11px] text-slate-500 m-0 mt-0.5"></p>
      </div>
      <button type="button" onclick="closeAccDetailModal()" class="w-8 h-8 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 flex items-center justify-center text-base cursor-pointer">&times;</button>
    </div>
    <div id="acc-mdl-body" class="p-4 sm:p-5 overflow-y-auto space-y-4 text-xs"></div>
    <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
      <a id="acc-mdl-folio-link" href="#" class="hidden inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold no-underline">
        <i class="fa-solid fa-file-invoice"></i> Open Full Folio
      </a>
      <button type="button" onclick="closeAccDetailModal()" class="px-3.5 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-bold cursor-pointer">Close</button>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  function filterCompanyTabTable(kind) {
    const searchEl = document.getElementById(`company-${kind}-search`);
    const selectEl = document.getElementById(`company-${kind}-select`);
    const badgeEl = document.getElementById(`company-${kind}-summary-badge`);
    const exportEl = document.getElementById(`company-${kind}-export-btn`);
    const emptyEl = document.getElementById(`company-${kind}-empty-filter`);
    const rows = document.querySelectorAll(`.company-${kind}-row`);

    const q = (searchEl ? searchEl.value : '').trim().toLowerCase();
    const sel = (selectEl ? selectEl.value : '').trim().toLowerCase();

    let visibleCount = 0;
    let visibleTotal = 0;

    rows.forEach(tr => {
      const comp = tr.dataset.company || '';
      const guest = tr.dataset.guest || '';
      const booking = tr.dataset.booking || '';
      const room = tr.dataset.room || '';
      const matchesSelect = !sel || comp === sel;
      const matchesQuery = !q || comp.includes(q) || guest.includes(q) || booking.includes(q) || room.includes(q);
      const show = matchesSelect && matchesQuery;

      tr.classList.toggle('hidden', !show);
      if (show) {
        visibleCount++;
        visibleTotal += Number(tr.dataset.amount || 0);
        const slCell = tr.querySelector('.company-row-sl');
        if (slCell) slCell.textContent = visibleCount;
      }
    });

    if (emptyEl) {
      emptyEl.classList.toggle('hidden', rows.length === 0 || visibleCount > 0);
    }
    if (badgeEl) {
      const amtFmt = visibleTotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      badgeEl.textContent = kind === 'settled'
        ? `${visibleCount} Settled • ₹ ${amtFmt}`
        : `${visibleCount} Unsettled • Due: ₹ ${amtFmt}`;
    }
    if (exportEl && exportEl.dataset.baseUrl) {
      const url = new URL(exportEl.dataset.baseUrl, window.location.origin);
      const activeCompFilter = (selectEl && selectEl.value.trim()) || (searchEl && searchEl.value.trim()) || '';
      if (activeCompFilter) url.searchParams.set('company', activeCompFilter);
      else url.searchParams.delete('company');
      exportEl.href = url.toString();
    }
  }

  function switchAccPosGroup(group, btn) {
    document.querySelectorAll('.acc-pos-subbtn').forEach(b => {
      b.className = 'acc-pos-subbtn px-2.5 py-1 rounded-lg text-[11px] font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer transition-colors';
    });
    if (btn) {
      btn.className = 'acc-pos-subbtn px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-900 text-white cursor-pointer transition-colors';
    }
    const rfEl = document.getElementById('acc-pos-section-rf');
    const rmfEl = document.getElementById('acc-pos-section-rmf');
    if (rfEl) rfEl.classList.toggle('hidden', group === 'rmf');
    if (rmfEl) rmfEl.classList.toggle('hidden', group === 'rf');
  }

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
    if (typeof renderAccBarChart === 'function') renderAccBarChart(tabId);
  }

  const accChartDatasets = @json($chartDatasets ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
  const accCompanyDetailsMap = @json($companyDetailsMap ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

  function renderAccBarChart(tabId) {
    const ds = accChartDatasets[tabId] || accChartDatasets['tab-frontoffice'];
    const titleEl = document.getElementById('acc-chart-title');
    const container = document.getElementById('acc-bar-chart-container');
    const legendEl = document.getElementById('acc-chart-legend');
    if (!ds || !container) return;

    if (titleEl) titleEl.textContent = ds.title || 'Monthly Settled vs Unsettled';
    const months = Array.isArray(ds.months) ? ds.months : [];
    const series = Array.isArray(ds.series) ? ds.series : [];

    let allVals = [];
    series.forEach(s => {
      (s.data || []).forEach(v => allVals.push(Number(v || 0)));
    });
    const rawMax = Math.max(0, ...allVals);
    const maxVal = rawMax > 0 ? rawMax : 100;
    const chartHeight = 180;

    if (legendEl) {
      legendEl.innerHTML = series.map(s => {
        const sum = (s.data || []).reduce((acc, v) => acc + Number(v || 0), 0);
        return `
          <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700">
            <span class="w-2.5 h-2.5 rounded-xs inline-block" style="background:${s.color || '#4f46e5'}"></span>
            <span>${accEsc(s.name)}: <strong class="font-mono">${accInr(sum)}</strong></span>
          </span>
        `;
      }).join('');
    }

    if (months.length === 0 || series.length === 0) {
      container.innerHTML = '<div class="text-xs text-slate-400 font-semibold py-12 text-center">No monthly chart data available for this selection.</div>';
      return;
    }

    const fmtCompact = (n) => {
      if (n >= 100000) return '₹' + (n / 100000).toFixed(1).replace(/\.0$/, '') + 'L';
      if (n >= 1000) return '₹' + (n / 1000).toFixed(1).replace(/\.0$/, '') + 'k';
      return '₹' + Math.round(n);
    };

    const ticks = [1, 0.75, 0.5, 0.25, 0].map(ratio => ({
      ratio,
      label: fmtCompact(rawMax * ratio)
    }));

    const gridHtml = ticks.map(t => {
      const topPx = Math.round((1 - t.ratio) * chartHeight);
      return `
        <div class="absolute left-0 right-0 flex items-center pointer-events-none" style="top:${topPx}px;">
          <span class="w-12 pr-2 text-right text-[10px] font-mono text-slate-400 shrink-0 -translate-y-1/2">${t.label}</span>
          <div class="flex-1 border-t border-slate-200/80"></div>
        </div>
      `;
    }).join('');

    const colsHtml = months.map((mLabel, mIdx) => {
      const barsHtml = series.map(s => {
        const val = Number((s.data && s.data[mIdx]) || 0);
        const barH = val > 0 ? Math.max(4, Math.round((val / maxVal) * chartHeight)) : 2;
        const opacityClass = val > 0 ? 'opacity-100' : 'opacity-25';
        return `
          <div class="relative flex flex-col items-center justify-end h-full group/bar">
            <div class="hidden group-hover/bar:block absolute -top-7 left-1/2 -translate-x-1/2 z-20 px-2 py-0.5 rounded bg-slate-900 text-white text-[10px] font-mono font-bold whitespace-nowrap shadow-md pointer-events-none">
              ${accEsc(mLabel)} • ${accEsc(s.name)}: ${accInr(val)}
            </div>
            <div class="w-3 sm:w-4 rounded-t-sm transition-all duration-200 hover:brightness-110 ${opacityClass}"
                 style="height:${barH}px; background:${s.color || '#4f46e5'};"
                 title="${accEsc(mLabel)} — ${accEsc(s.name)}: ${accInr(val)}"></div>
          </div>
        `;
      }).join('');

      return `
        <div class="flex-1 min-w-[54px] flex flex-col items-center">
          <div class="w-full flex items-end justify-center gap-1" style="height:${chartHeight}px;">
            ${barsHtml}
          </div>
          <div class="mt-2 text-[10px] sm:text-[11px] font-bold text-slate-600 whitespace-nowrap">${accEsc(mLabel)}</div>
        </div>
      `;
    }).join('');

    container.innerHTML = `
      <div class="min-w-[680px] w-full pt-4 pb-1">
        <div class="relative" style="height:${chartHeight + 28}px;">
          ${gridHtml}
          <div class="relative z-10 flex items-start pl-12 pr-2" style="height:${chartHeight + 28}px;">
            ${colsHtml}
          </div>
        </div>
      </div>
    `;
  }

  function toggleAllAccRows(masterChk, scopeSelector) {
    const root = scopeSelector ? document.querySelector(scopeSelector) : document;
    if (!root) return;
    root.querySelectorAll('.acc-row-chk').forEach(chk => {
      const tr = chk.closest('tr');
      if (tr && tr.classList.contains('hidden')) return;
      chk.checked = masterChk.checked;
    });
    updateCompanyBillButtonState();
  }

  function updateCompanyBillButtonState() {
    const checked = document.querySelectorAll('.acc-row-chk:checked').length;
    const btn = document.getElementById('btn-generate-company-bill');
    const cnt = document.getElementById('acc-selected-count');
    if (cnt) cnt.textContent = String(checked);
    if (btn) btn.disabled = checked === 0;
  }

  function accNumberToWordsINR(num) {
    const n = Math.round(Number(num || 0));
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
  }

  function openCombinedCompanyBill() {
    const checkedBoxes = Array.from(document.querySelectorAll('.acc-row-chk:checked'));
    if (checkedBoxes.length === 0) return;

    const rows = [];
    const seenIds = new Set();
    checkedBoxes.forEach(chk => {
      try {
        const b64 = chk.getAttribute('data-bill-b64') || '';
        const item = b64 ? JSON.parse(decodeURIComponent(escape(atob(b64)))) : {};
        const key = String(item.id || item.booking_number || Math.random());
        if (!seenIds.has(key)) {
          seenIds.add(key);
          rows.push(item);
        }
      } catch (e) {}
    });
    if (rows.length === 0) return;

    const selectedCompFilter = document.getElementById('acc-global-company-filter')?.value?.trim() || '';
    const compName = selectedCompFilter || (rows.find(r => r.company_name && r.company_name !== '-')?.company_name || 'Corporate / Consolidated Bill');
    const compMeta = accCompanyDetailsMap[compName.toLowerCase()] || {};
    const logoUrl = @json(asset('bill-logo.png'));
    const preparedBy = @json(auth()->user()->name ?? 'Accounts Desk');
    const now = new Date();
    const invDate = now.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    const invNo = `CB-${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}${String(now.getDate()).padStart(2, '0')}-${rows.length}`;

    let sumRoom = 0, sumExtra = 0, sumTotal = 0, sumPaid = 0, sumDue = 0;
    const uniqueRooms = new Set();
    const uniqueGuests = new Set();
    const payModes = new Set();

    const rowsHtml = rows.map((r, i) => {
      const rm = Number(r.room_charges || 0);
      const ex = Number(r.extra_charged || 0);
      const tot = Number(r.total_bill || 0);
      const pd = Number(r.paid_amount || 0);
      const due = Number(r.remaining_amount || 0);
      sumRoom += rm; sumExtra += ex; sumTotal += tot; sumPaid += pd; sumDue += due;
      if (r.room_number && r.room_number !== '-') uniqueRooms.add(r.room_number);
      if (r.guest_name && r.guest_name !== '-') uniqueGuests.add(r.guest_name);
      if (r.payment_mode && r.payment_mode !== '-' && r.payment_mode !== 'Pending') payModes.add(r.payment_mode);

      const extrasNote = Array.isArray(r.extra_orders_detailed) && r.extra_orders_detailed.length > 0
        ? `<div style="font-size:9px;color:#334155;margin-top:2px;">Extras: ${r.extra_orders_detailed.map(e => accEsc(e.items_summary || e.order_number)).join('; ')}</div>`
        : '';

      return `
        <tr>
          <td style="text-align:center;">${i + 1}</td>
          <td>
            <strong>${accEsc(r.booking_number)}</strong>
            <div style="font-size:9px;color:#475569;">Folio: ${accEsc(r.folio_number || '-')}</div>
          </td>
          <td>
            <strong>${accEsc(r.guest_name)}</strong>
            ${r.mobile && r.mobile !== '-' ? `<div style="font-size:9px;color:#475569;">${accEsc(r.mobile)}</div>` : ''}
            ${extrasNote}
          </td>
          <td style="text-align:center;">${accEsc(r.room_number || '-')}</td>
          <td style="font-size:9.5px;">${accEsc(r.checkin_date || '-')} &rarr; ${accEsc(r.checkout_date || '-')}</td>
          <td class="num">996311</td>
          <td class="num">${accInr(rm)}</td>
          <td class="num">${accInr(ex)}</td>
          <td class="num"><strong>${accInr(tot)}</strong></td>
          <td class="num">${accInr(pd)}</td>
          <td class="num"><strong>${accInr(due)}</strong></td>
        </tr>
      `;
    }).join('');

    const periodText = rows.length === 1
      ? `${rows[0].checkin_date || '-'} to ${rows[0].checkout_date || '-'}`
      : `${rows[rows.length - 1].checkin_date || '-'} to ${rows[0].checkout_date || '-'}`;
    const primaryPhone = compMeta.phone && compMeta.phone !== 'N/A' ? compMeta.phone : (rows.find(r => r.mobile && r.mobile !== '-')?.mobile || '-');

    const renderA4Copy = (recipientTag) => `
      <div class="a4-wrap">
        <div class="a4-header">
          <div class="a4-logo-box">
            <img src="${logoUrl}" alt="Hotel Sagar Sonnet Logo">
          </div>
          <div class="a4-hotel-info">
            <div class="h-name">HOTEL SAGAR SONNET</div>
            <div class="h-unit">A unit of Narshima Infrastructure Inn Pvt.Ltd</div>
            <div>H.P.L.Link Road, Manjushree, Basudevpur, Haldia</div>
            <div>Purba Medinipur, West Bengal - 721602</div>
            <div>Phone : 9564900677 / 377 / 277</div>
            <div>www.hotelsagarsonnet.com</div>
            <div>Email : hotelsagarsonnet777@gmail.com</div>
          </div>
          <div class="a4-logo-spacer"></div>
        </div>

        <div class="a4-title-bar">
          <div>GST # 19AAHCN4907F1ZD</div>
          <div class="t-center">CONSOLIDATED TAX INVOICE</div>
          <div class="t-right">${recipientTag}</div>
        </div>

        <div class="a4-meta-box">
          <table class="a4-meta-left">
            <tr><td class="lbl">Company / Billed To</td><td>: <strong>${accEsc(compName)}</strong></td></tr>
            <tr><td class="lbl">Address</td><td>: ${accEsc(compMeta.address || '-')}</td></tr>
            <tr><td class="lbl">Phone</td><td>: ${accEsc(primaryPhone)}</td></tr>
            <tr><td class="lbl">GST #</td><td>: ${accEsc(compMeta.gstin || '-')}</td></tr>
            <tr><td class="lbl">Place of supply</td><td>: WEST BENGAL - 19</td></tr>
            <tr><td class="lbl">Billing Period</td><td>: ${accEsc(periodText)}</td></tr>
          </table>
          <table class="a4-meta-right">
            <tr><td class="lbl">Invoice No.</td><td>: <strong>${accEsc(invNo)}</strong></td></tr>
            <tr><td class="lbl">Invoice Date</td><td>: ${accEsc(invDate)}</td></tr>
            <tr><td class="lbl">Total Bookings</td><td>: <strong>${rows.length}</strong></td></tr>
            <tr><td class="lbl">Rooms Covered</td><td>: ${accEsc(Array.from(uniqueRooms).join(', ') || '-')}</td></tr>
            <tr><td class="lbl">Total Guests</td><td>: ${uniqueGuests.size || rows.length}</td></tr>
            <tr><td class="lbl">Payment Status</td><td>: <strong>${sumDue <= 0.01 ? 'Settled' : (sumPaid > 0 ? 'Partially Paid' : 'Unsettled / Due')}</strong></td></tr>
          </table>
        </div>

        <div class="a4-ledger-box">
          <table class="a4-ledger">
            <thead>
              <tr>
                <th style="width:28px;text-align:center;">SL</th>
                <th style="width:105px;">Booking / Folio</th>
                <th>Guest &amp; Details</th>
                <th style="width:52px;text-align:center;">Room</th>
                <th style="width:118px;">Stay Dates</th>
                <th class="num" style="width:52px;">HSN/SAC</th>
                <th class="num" style="width:68px;">Room</th>
                <th class="num" style="width:68px;">Extra/Food</th>
                <th class="num" style="width:74px;">Total Bill</th>
                <th class="num" style="width:68px;">Paid</th>
                <th class="num" style="width:74px;">Balance</th>
              </tr>
            </thead>
            <tbody>
              ${rowsHtml}
            </tbody>
          </table>
        </div>

        <div class="a4-summary-box">
          <div class="a4-sum-left">
            <div class="a4-settle">
              <strong>Settlement &amp; Payment Summary:</strong><br>
              Records Included: ${rows.length} Booking(s)<br>
              Payment Modes: ${accEsc(Array.from(payModes).join(', ') || (sumPaid > 0 ? 'Paid' : 'Pending Settlement'))}<br>
              Total Realized: ${accInr(sumPaid)} &nbsp;|&nbsp; Net Due: <strong>${accInr(sumDue)}</strong>
            </div>
          </div>
          <div class="a4-sum-right">
            <table class="a4-tot-tbl">
              <tr><td>Room Tariff Total</td><td class="num">${accInr(sumRoom)}</td></tr>
              <tr><td>Extra Services &amp; Food Total</td><td class="num">${accInr(sumExtra)}</td></tr>
              <tr class="bold-row" style="border-top:1px solid #000;"><td>Gross Invoice Amount</td><td class="num">${accInr(sumTotal)}</td></tr>
              <tr><td>Less: Total Paid / Advance</td><td class="num">- ${accInr(sumPaid)}</td></tr>
              <tr class="bold-row" style="border-top:1px solid #000;"><td>Net Balance Due</td><td class="num">${accInr(sumDue)}</td></tr>
            </table>
          </div>
        </div>

        <div class="a4-words">
          <strong>Amount in Words :</strong> ${accEsc(accNumberToWordsINR(sumTotal))}
        </div>

        <div class="a4-decl">
          <div>Prepared By: ${accEsc(preparedBy)}</div>
          <div style="font-size:9px; margin-top:3px; line-height:1.35;">
            I AGREE THAT I AM RESPONSIBLE FOR THE FULL PAYMENT OF THIS CONSOLIDATED INVOICE, IN THE EVENT IT IS NOT PAID BY THE COMPANY, ORGANISATION OR PERSON INDICATED ABOVE.
          </div>
        </div>

        <div class="a4-sign-row">
          <div>
            <div>COMPANY / GUEST SIGNATURE</div>
            <div style="font-size:9.5px; font-weight:600; margin-top:4px;">Date: ${accEsc(invDate)}</div>
          </div>
          <div style="font-weight:700; font-size:12px;">Thank you for staying with us.</div>
          <div>CASHIER / ACCOUNTS SIGNATURE</div>
        </div>
      </div>
    `;

    const styles = `
      * { box-sizing: border-box; margin: 0; padding: 0; }
      @page { size: A4 portrait; margin: 0; }
      body { font-family: Arial, Helvetica, sans-serif; color: #000; background: #fff; font-size: 10.5px; line-height: 1.38; margin: 0; }
      .page-break { page-break-before: always; break-before: page; height: 0; }
      .a4-wrap { width: 100%; max-width: 794px; margin: 0 auto; padding: 10mm 12mm; color: #000; }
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
      .a4-meta-box { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 6px 8px; }
      .a4-meta-left { width: 52%; border-collapse: collapse; font-size: 10.5px; }
      .a4-meta-right { width: 46%; border-collapse: collapse; font-size: 10.5px; }
      .a4-meta-left td, .a4-meta-right td { padding: 1.5px 2px; vertical-align: top; }
      .a4-meta-left td.lbl { width: 118px; white-space: nowrap; }
      .a4-meta-right td.lbl { width: 105px; white-space: nowrap; }
      .a4-ledger-box { border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; min-height: 220px; }
      .a4-ledger { width: 100%; border-collapse: collapse; font-size: 10px; }
      .a4-ledger th { border-bottom: 1px solid #000; border-right: 1px solid #cbd5e1; padding: 4px 5px; text-align: left; font-weight: 700; background: #f8fafc; }
      .a4-ledger th:last-child { border-right: none; }
      .a4-ledger td { padding: 4px 5px; vertical-align: top; border-bottom: 1px solid #e2e8f0; border-right: 1px solid #e2e8f0; }
      .a4-ledger td:last-child { border-right: none; }
      .a4-ledger th.num, .a4-ledger td.num, .num { text-align: right; font-variant-numeric: tabular-nums; }
      .a4-summary-box { display: flex; justify-content: space-between; border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 6px 8px; gap: 16px; }
      .a4-sum-left { width: 52%; display: flex; flex-direction: column; justify-content: space-between; }
      .a4-sum-right { width: 46%; }
      .a4-settle { font-size: 10.5px; line-height: 1.5; }
      .a4-tot-tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; }
      .a4-tot-tbl td { padding: 2.5px 4px; }
      .a4-tot-tbl tr.bold-row td { font-weight: 700; }
      .a4-words { border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 8px; font-size: 10.5px; }
      .a4-decl { padding: 6px 4px; font-size: 10px; }
      .a4-sign-row { display: flex; justify-content: space-between; align-items: flex-start; margin-top: 28px; padding: 0 4px; font-size: 10px; font-weight: 700; }
    `;

    const billHtml = renderA4Copy('ORIGINAL') + '<div class="page-break"></div>' + renderA4Copy('DUPLICATE');
    const w = window.open('', '_blank', 'width=960,height=820');
    if (!w) return;
    w.document.open();
    w.document.write('<!DOCTYPE html><html><he' + 'ad><title>Consolidated Tax Invoice - ' + accEsc(compName) + '</title><style>' + styles + '</style></he' + 'ad><bo' + 'dy>' + billHtml + '</bo' + 'dy></html>');
    w.document.close();
    setTimeout(function() { try { w.focus(); w.print(); } catch (e) {} }, 250);
  }

  try {
    renderAccBarChart('tab-frontoffice');
    updateCompanyBillButtonState();
  } catch (e) { console.error('Accounts chart init error:', e); }
  document.addEventListener('DOMContentLoaded', function() {
    try {
      renderAccBarChart('tab-frontoffice');
      updateCompanyBillButtonState();
    } catch (e) { console.error('Accounts chart init error:', e); }
  });

  function openAccDetailModalFromBtn(type, btn) {
    try {
      const b64 = btn ? (btn.getAttribute('data-item-b64') || '') : '';
      const item = b64 ? JSON.parse(decodeURIComponent(escape(atob(b64)))) : {};
      openAccDetailModal(type, item);
    } catch (e) {
      console.error('Detail modal parse error:', e);
    }
  }

  window.filterCompanyTabTable = filterCompanyTabTable;
  window.switchAccPosGroup = switchAccPosGroup;
  window.switchAccTab = switchAccTab;
  window.renderAccBarChart = renderAccBarChart;
  window.toggleAllAccRows = toggleAllAccRows;
  window.updateCompanyBillButtonState = updateCompanyBillButtonState;
  window.openCombinedCompanyBill = openCombinedCompanyBill;
  window.openAccDetailModal = openAccDetailModal;
  window.openAccDetailModalFromBtn = openAccDetailModalFromBtn;
  window.closeAccDetailModal = closeAccDetailModal;

  function accEsc(v) {
    if (v === null || v === undefined) return '-';
    return String(v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function accInr(n) {
    return '₹ ' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function openAccDetailModal(type, item) {
    const modal = document.getElementById('acc-detail-modal');
    const titleEl = document.getElementById('acc-mdl-title');
    const subEl = document.getElementById('acc-mdl-sub');
    const bodyEl = document.getElementById('acc-mdl-body');
    const folioLink = document.getElementById('acc-mdl-folio-link');
    if (!modal || !bodyEl) return;

    if (folioLink) folioLink.classList.add('hidden');

    if (type === 'fo') {
      titleEl.textContent = `${item.booking_number || 'Booking'} — ${item.guest_name || 'Guest'}`;
      subEl.textContent = `Folio: ${item.folio_number || '-'} • Room: ${item.room_number || '-'} (${item.category || '-'})`;
      if (folioLink && item.id) {
        folioLink.href = `{{ url('front-office/folio') }}/${item.id}/view`;
        folioLink.classList.remove('hidden');
      }

      const extras = (item.extra_orders_detailed || []).map(e => `
        <div class="flex items-center justify-between gap-2 p-2 rounded-lg bg-slate-50 border border-slate-200">
          <div>
            <div class="font-bold text-slate-800">${accEsc(e.order_number)} <span class="text-[10px] text-slate-400">(${accEsc(e.date_short)})</span></div>
            <div class="text-[11px] text-slate-600">${accEsc(e.items_summary || '-')}</div>
          </div>
          <div class="text-right shrink-0">
            <div class="font-mono font-bold text-slate-900">${accInr(e.total_amount)}</div>
            <div class="text-[10px] font-bold ${e.is_paid ? 'text-emerald-600' : 'text-amber-600'}">${accEsc(e.payment_status || (e.is_paid ? 'Paid' : 'Folio'))}</div>
          </div>
        </div>
      `).join('') || '<div class="text-slate-400 text-center py-2">No extra services or food orders.</div>';

      bodyEl.innerHTML = `
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 bg-slate-50 p-3 rounded-xl border border-slate-200">
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Mobile</span><strong class="font-mono">${accEsc(item.mobile)}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Check-In</span><strong>${accEsc(item.checkin_date)}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Check-Out</span><strong>${accEsc(item.checkout_date)}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Company</span><strong>${accEsc(item.company_name || '-')}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Payment Mode</span><strong>${accEsc(item.payment_mode || '-')}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Room Tariff</span><strong class="font-mono">${accInr(item.room_charges)}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Extra / Food</span><strong class="font-mono text-amber-700">${accInr(item.extra_charged)}</strong></div>
        </div>
        <div class="grid grid-cols-3 gap-2 text-center">
          <div class="p-2.5 rounded-xl bg-indigo-50 border border-indigo-200"><div class="text-[10px] font-bold text-indigo-600 uppercase">Total Bill</div><div class="font-mono font-black text-indigo-900 text-sm">${accInr(item.total_bill)}</div></div>
          <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200"><div class="text-[10px] font-bold text-emerald-600 uppercase">Paid</div><div class="font-mono font-black text-emerald-900 text-sm">${accInr(item.paid_amount)}</div></div>
          <div class="p-2.5 rounded-xl bg-rose-50 border border-rose-200"><div class="text-[10px] font-bold text-rose-600 uppercase">Balance Due</div><div class="font-mono font-black text-rose-700 text-sm">${accInr(item.remaining_amount)}</div></div>
        </div>
        <div>
          <div class="text-[11px] font-bold text-slate-600 uppercase mb-1.5">Extra / Food Orders (${(item.extra_orders_detailed || []).length})</div>
          <div class="space-y-1.5">${extras}</div>
        </div>
      `;
    } else if (type === 'pos') {
      titleEl.textContent = `POS Order ${item.order_number || ''}`;
      subEl.textContent = `${item.order_type || '-'} • ${item.created_at || '-'}`;
      const cgst = Math.round((Number(item.tax_amount || 0) / 2) * 100) / 100;
      const sgst = cgst;
      bodyEl.innerHTML = `
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 bg-slate-50 p-3 rounded-xl border border-slate-200">
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Guest</span><strong>${accEsc(item.customer_name)}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Phone</span><strong class="font-mono">${accEsc(item.customer_phone)}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Table / Room</span><strong class="font-mono">${accEsc(item.table_number !== '-' ? item.table_number : item.room_number)}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Billing Mode</span><strong>${accEsc(item.billing_type)}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Payment Mode</span><strong>${accEsc(item.payment_mode || item.billing_type)}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Payment Status</span><strong>${accEsc(item.payment_status)}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Plates</span><strong>${accEsc(item.total_plates)}</strong></div>
        </div>
        <div class="p-3 rounded-xl border border-slate-200 bg-white">
          <div class="text-[10px] font-bold text-slate-400 uppercase mb-1">Ordered Items</div>
          <div class="font-semibold text-slate-800">${accEsc(item.items_summary || '-')}</div>
          ${item.special_instructions ? `<div class="text-[11px] text-emerald-700 mt-1.5 font-medium">${accEsc(item.special_instructions)}</div>` : ''}
        </div>
        <div class="grid grid-cols-3 gap-2 text-center">
          <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200"><div class="text-[10px] font-bold text-slate-500 uppercase">Subtotal</div><div class="font-mono font-bold text-slate-900">${accInr(item.subtotal)}</div></div>
          <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200"><div class="text-[10px] font-bold text-slate-500 uppercase">CGST + SGST</div><div class="font-mono font-bold text-slate-700">${accInr(cgst)} + ${accInr(sgst)}</div></div>
          <div class="p-2.5 rounded-xl bg-cyan-50 border border-cyan-200"><div class="text-[10px] font-bold text-cyan-700 uppercase">Total Bill</div><div class="font-mono font-black text-cyan-900">${accInr(item.total_amount)}</div></div>
        </div>
      `;
    } else if (type === 'store') {
      titleEl.textContent = `${item.item_name || 'Stock Movement'} (${item.type === 'IN' ? 'INWARD' : 'CONSUMED'})`;
      subEl.textContent = `${item.created_at || '-'} • Ref: ${item.reference_no || '-'}`;
      bodyEl.innerHTML = `
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 bg-slate-50 p-3 rounded-xl border border-slate-200">
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Category</span><strong>${accEsc(item.category)}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Reference #</span><strong class="font-mono text-indigo-700">${accEsc(item.reference_no)}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Department</span><strong>${accEsc(item.department)}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Quantity</span><strong class="font-mono">${item.type === 'IN' ? '+' : '-'}${accEsc(item.quantity)}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Unit Rate</span><strong class="font-mono">${item.unit_cost ? accInr(item.unit_cost) : '-'}</strong></div>
          <div><span class="text-slate-400 block text-[10px] uppercase font-bold">Total Cost</span><strong class="font-mono text-rose-600">${item.total_cost ? accInr(item.total_cost) : '-'}</strong></div>
          <div class="col-span-2 sm:col-span-3"><span class="text-slate-400 block text-[10px] uppercase font-bold">Performed By</span><strong>${accEsc(item.performed_by)}</strong></div>
          <div class="col-span-2 sm:col-span-3"><span class="text-slate-400 block text-[10px] uppercase font-bold">Remarks</span><div class="text-slate-700 mt-0.5">${accEsc(item.remarks)}</div></div>
        </div>
      `;
    }

    modal.classList.remove('hidden');
  }

  function closeAccDetailModal() {
    const modal = document.getElementById('acc-detail-modal');
    if (modal) modal.classList.add('hidden');
  }
</script>
@endpush
