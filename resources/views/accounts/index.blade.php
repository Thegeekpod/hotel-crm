@extends('frontoffice.layouts.app')

@section('title', 'Accounts & Financial Ledgers - Hotel Sagar Sonnet')

@section('content')
<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 d-flex flex-column gap-3 pms-page-container d-print-none">

  <!-- 1. Header & Quick Date Pills -->
  <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm p-3 pms-sm-p-5">
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
      <div>
        <h1 class="pms-text-lg fw-bolder pms-text-slate-900 pms-tracking-tight d-flex align-items-center pms-gap-2-5 m-0">
          <span class="pms-w-8 pms-h-8 rounded-3 pms-bg-indigo-50 border pms-border-indigo-200-60 d-flex align-items-center justify-content-center pms-text-indigo-600 shadow-sm">
            <i class="fa-solid fa-file-invoice-dollar pms-text-sm"></i>
          </span>
          <span>Accounts Summary</span>
        </h1>
        <p class="pms-text-xs pms-text-slate-500 fw-medium mt-1 m-0">
          Click any KPI below to view its live Bar Chart &amp; related bordered ledger table
        </p>
      </div>

      <!-- Quick Preset Date Pills -->
      <div class="d-flex align-items-center pms-gap-1-5 p-1 pms-bg-slate-100-80 border pms-border-slate-200-70 rounded-3 flex-wrap">
        <a href="{{ route('accounts.index', ['date_filter' => 'today', 'search' => $search, 'company' => $companyFilter]) }}"
           class="pms-px-3 pms-py-1-5 pms-text-xs fw-bold rounded-2 pms-transition-all {{ $filterType === 'today' ? 'bg-white pms-text-indigo-600 shadow-sm' : 'pms-text-slate-600 pms-hover-text-slate-900 pms-hover-bg-white-50' }}">
          Today
        </a>
        <a href="{{ route('accounts.index', ['date_filter' => 'yesterday', 'search' => $search, 'company' => $companyFilter]) }}"
           class="pms-px-3 pms-py-1-5 pms-text-xs fw-bold rounded-2 pms-transition-all {{ $filterType === 'yesterday' ? 'bg-white pms-text-indigo-600 shadow-sm' : 'pms-text-slate-600 pms-hover-text-slate-900 pms-hover-bg-white-50' }}">
          Yesterday
        </a>
        <a href="{{ route('accounts.index', ['date_filter' => 'this_week', 'search' => $search, 'company' => $companyFilter]) }}"
           class="pms-px-3 pms-py-1-5 pms-text-xs fw-bold rounded-2 pms-transition-all {{ $filterType === 'this_week' ? 'bg-white pms-text-indigo-600 shadow-sm' : 'pms-text-slate-600 pms-hover-text-slate-900 pms-hover-bg-white-50' }}">
          This Week
        </a>
        <a href="{{ route('accounts.index', ['date_filter' => 'this_month', 'search' => $search, 'company' => $companyFilter]) }}"
           class="pms-px-3 pms-py-1-5 pms-text-xs fw-bold rounded-2 pms-transition-all {{ $filterType === 'this_month' ? 'bg-white pms-text-indigo-600 shadow-sm' : 'pms-text-slate-600 pms-hover-text-slate-900 pms-hover-bg-white-50' }}">
          This Month
        </a>
        <a href="{{ route('accounts.index', ['date_filter' => 'all', 'search' => $search, 'company' => $companyFilter]) }}"
           class="pms-px-3 pms-py-1-5 pms-text-xs fw-bold rounded-2 pms-transition-all {{ $filterType === 'all' ? 'bg-white pms-text-indigo-600 shadow-sm' : 'pms-text-slate-600 pms-hover-text-slate-900 pms-hover-bg-white-50' }}">
          All Time
        </a>
      </div>
    </div>
  </div>

  <!-- 2. Top Compact KPI Cards — Clickable -->
  <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-4 pms-lg-grid-cols-4 pms-gap-2-5">

    <!-- 1. Front Office -->
    <div onclick="switchAccTab('tab-frontoffice', document.getElementById('acc-btn-frontoffice'))" class="bg-white rounded-3 border pms-border-slate-200 pms-hover-border-indigo-400 shadow-sm pms-p-3 d-flex flex-column justify-content-between pms-cursor-pointer pms-transition-all">
      <div class="d-flex align-items-center justify-content-between pms-gap-1-5">
        <span class="pms-text-11px fw-bold pms-text-slate-700 text-truncate">Front Office</span>
        <span class="pms-w-6 pms-h-6 rounded-2 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-10px flex-shrink-0">
          <i class="fa-solid fa-hotel"></i>
        </span>
      </div>
      <div class="pms-text-sm pms-sm-text-base fw-bolder font-monospace pms-text-slate-900 pms-mt-1-5">
        ₹ {{ number_format($foTotalGrossBill, 0) }}
      </div>
      <div class="pms-text-10px pms-text-slate-500 fw-semibold mt-1 pt-1 border-top pms-border-slate-100 text-truncate">
        {{ count($foBookingsLedger) }} Bookings
      </div>
    </div>

    <!-- 2. POS -->
    <div onclick="switchAccTab('tab-pos', document.getElementById('acc-btn-pos'))" class="bg-white rounded-3 border pms-border-slate-200 pms-hover-border-cyan-400 shadow-sm pms-p-3 d-flex flex-column justify-content-between pms-cursor-pointer pms-transition-all">
      <div class="d-flex align-items-center justify-content-between pms-gap-1-5">
        <span class="pms-text-11px fw-bold pms-text-slate-700 text-truncate">POS Sales</span>
        <span class="pms-w-6 pms-h-6 rounded-2 pms-bg-cyan-50 pms-text-cyan-600 d-flex align-items-center justify-content-center pms-text-10px flex-shrink-0">
          <i class="fa-solid fa-utensils"></i>
        </span>
      </div>
      <div class="pms-text-sm pms-sm-text-base fw-bolder font-monospace pms-text-slate-900 pms-mt-1-5">
        ₹ {{ number_format($posGrossSales, 0) }}
      </div>
      <div class="pms-text-10px pms-text-slate-500 fw-semibold mt-1 pt-1 border-top pms-border-slate-100 text-truncate">
        RF: {{ count($posRfOrdersList) }} • RMF: {{ count($posRmfOrdersList) }}
      </div>
    </div>

    <!-- 3. Stock Entry (Store) -->
    <div onclick="switchAccTab('tab-stores', document.getElementById('acc-btn-stores'))" class="bg-white rounded-3 border pms-border-slate-200 pms-hover-border-amber-400 shadow-sm pms-p-3 d-flex flex-column justify-content-between pms-cursor-pointer pms-transition-all">
      <div class="d-flex align-items-center justify-content-between pms-gap-1-5">
        <span class="pms-text-11px fw-bold pms-text-slate-700 text-truncate">Store Stock</span>
        <span class="pms-w-6 pms-h-6 rounded-2 pms-bg-amber-50 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-10px flex-shrink-0">
          <i class="fa-solid fa-boxes-stacked"></i>
        </span>
      </div>
      <div class="pms-text-sm pms-sm-text-base fw-bolder font-monospace pms-text-slate-900 pms-mt-1-5">
        ₹ {{ number_format($storeTotalPurchases, 0) }}
      </div>
      <div class="pms-text-10px pms-text-slate-500 fw-semibold mt-1 pt-1 border-top pms-border-slate-100 text-truncate">
        {{ $storeInwardCount }} Entries
      </div>
    </div>

    <!-- 3B. Banquet -->
    <div onclick="switchAccTab('tab-banquet', document.getElementById('acc-btn-banquet'))" class="bg-white rounded-3 border pms-border-indigo-200 pms-hover-border-indigo-400 shadow-sm pms-p-3 d-flex flex-column justify-content-between pms-cursor-pointer pms-transition-all">
      <div class="d-flex align-items-center justify-content-between pms-gap-1-5">
        <span class="pms-text-11px fw-bold pms-text-indigo-800 text-truncate">Banquet</span>
        <span class="pms-w-6 pms-h-6 rounded-2 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-10px flex-shrink-0">
          <i class="fa-solid fa-champagne-glasses"></i>
        </span>
      </div>
      <div class="pms-text-sm pms-sm-text-base fw-bolder font-monospace pms-text-indigo-700 pms-mt-1-5">
        ₹ {{ number_format($banquetGrossTotal, 0) }}
      </div>
      <div class="pms-text-10px pms-text-indigo-700 fw-semibold mt-1 pt-1 border-top pms-border-slate-100 text-truncate">
        {{ count($banquetList) }} Bookings • Paid ₹{{ number_format($banquetPaidTotal, 0) }}
      </div>
    </div>

    <!-- 4. Settled Only -->
    <div onclick="switchAccTab('tab-settled', document.getElementById('acc-btn-settled'))" class="bg-white rounded-3 border pms-border-emerald-200 pms-hover-border-emerald-400 shadow-sm pms-p-3 d-flex flex-column justify-content-between pms-cursor-pointer pms-transition-all">
      <div class="d-flex align-items-center justify-content-between pms-gap-1-5">
        <span class="pms-text-11px fw-bold pms-text-emerald-800 text-truncate">Settled Bills</span>
        <span class="pms-w-6 pms-h-6 rounded-2 pms-bg-emerald-50 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-10px flex-shrink-0">
          <i class="fa-solid fa-circle-check"></i>
        </span>
      </div>
      <div class="pms-text-sm pms-sm-text-base fw-bolder font-monospace pms-text-emerald-700 pms-mt-1-5">
        ₹ {{ number_format($settledTotalAmt, 0) }}
      </div>
      <div class="pms-text-10px pms-text-emerald-700 fw-semibold mt-1 pt-1 border-top pms-border-slate-100 text-truncate">
        FO: {{ count($foSettledList) }} • POS: {{ count($posSettledList) }} • BNQ: {{ count($banquetSettledList) }}
      </div>
    </div>

    <!-- 5. Unsettled Only -->
    <div onclick="switchAccTab('tab-unsettled', document.getElementById('acc-btn-unsettled'))" class="bg-white rounded-3 border pms-border-rose-200 pms-hover-border-rose-400 shadow-sm pms-p-3 d-flex flex-column justify-content-between pms-cursor-pointer pms-transition-all">
      <div class="d-flex align-items-center justify-content-between pms-gap-1-5">
        <span class="pms-text-11px fw-bold pms-text-rose-800 text-truncate">Unsettled</span>
        <span class="pms-w-6 pms-h-6 rounded-2 pms-bg-rose-50 pms-text-rose-600 d-flex align-items-center justify-content-center pms-text-10px flex-shrink-0">
          <i class="fa-solid fa-clock"></i>
        </span>
      </div>
      <div class="pms-text-sm pms-sm-text-base fw-bolder font-monospace pms-text-rose-600 pms-mt-1-5">
        ₹ {{ number_format($unsettledTotalAmt, 0) }}
      </div>
      <div class="pms-text-10px pms-text-rose-600 fw-semibold mt-1 pt-1 border-top pms-border-slate-100 text-truncate">
        FO: {{ count($foUnsettledList) }} • POS: {{ count($posUnsettledList) }} • BNQ: {{ count($banquetUnsettledList) }}
      </div>
    </div>

    <!-- 6. Company Settled -->
    <div onclick="switchAccTab('tab-company-settled', document.getElementById('acc-btn-company-settled'))" class="bg-white rounded-3 border pms-border-teal-200 pms-hover-border-teal-400 shadow-sm pms-p-3 d-flex flex-column justify-content-between pms-cursor-pointer pms-transition-all">
      <div class="d-flex align-items-center justify-content-between pms-gap-1-5">
        <span class="pms-text-11px fw-bold pms-text-teal-800 text-truncate">Co. Settled</span>
        <span class="pms-w-6 pms-h-6 rounded-2 pms-bg-teal-50 pms-text-teal-600 d-flex align-items-center justify-content-center pms-text-10px flex-shrink-0">
          <i class="fa-solid fa-building-circle-check"></i>
        </span>
      </div>
      <div class="pms-text-sm pms-sm-text-base fw-bolder font-monospace pms-text-teal-700 pms-mt-1-5">
        ₹ {{ number_format($companySettledTotalAmt, 0) }}
      </div>
      <div class="pms-text-10px pms-text-teal-700 fw-semibold mt-1 pt-1 border-top pms-border-slate-100 text-truncate">
        {{ count($companySettledList) }} Folios
      </div>
    </div>

    <!-- 7. Company Unsettled -->
    <div onclick="switchAccTab('tab-company-unsettled', document.getElementById('acc-btn-company-unsettled'))" class="bg-white rounded-3 border pms-border-amber-200 pms-hover-border-amber-400 shadow-sm pms-p-3 d-flex flex-column justify-content-between pms-cursor-pointer pms-transition-all">
      <div class="d-flex align-items-center justify-content-between pms-gap-1-5">
        <span class="pms-text-11px fw-bold pms-text-amber-800 text-truncate">Co. Unsettled</span>
        <span class="pms-w-6 pms-h-6 rounded-2 pms-bg-amber-50 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-10px flex-shrink-0">
          <i class="fa-solid fa-building-circle-exclamation"></i>
        </span>
      </div>
      <div class="pms-text-sm pms-sm-text-base fw-bolder font-monospace pms-text-amber-700 pms-mt-1-5">
        ₹ {{ number_format($companyUnsettledDueAmt, 0) }}
      </div>
      <div class="pms-text-10px pms-text-amber-700 fw-semibold mt-1 pt-1 border-top pms-border-slate-100 text-truncate">
        {{ count($companyUnsettledList) }} Folios
      </div>
    </div>

  </div>

  <!-- 2C. Dynamic Bar Chart Card (Updates on KPI Click & Company Filter) -->
  <div id="acc-bar-chart-card" class="bg-white rounded-4 border pms-border-slate-200 shadow-sm p-3 pms-sm-p-5">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pms-pb-3 pms-mb-3 border-bottom pms-border-slate-100">
      <div class="d-flex align-items-center gap-2">
        <span class="pms-w-7 pms-h-7 rounded-2 pms-bg-indigo-50 border pms-border-indigo-200 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-xs">
          <i class="fa-solid fa-chart-column"></i>
        </span>
        <div>
          <h3 id="acc-chart-title" class="pms-text-xs pms-sm-text-sm fw-bolder pms-text-slate-900 m-0">Front Office Revenue Breakdown</h3>
          <p class="pms-text-11px pms-text-slate-500 m-0">Exact live figures for selected KPI &amp; filters ({{ $filterLabel }})</p>
        </div>
      </div>
      <div id="acc-chart-legend" class="d-flex flex-wrap align-items-center gap-2 pms-text-11px fw-bold"></div>
    </div>
    <div id="acc-bar-chart-container" class="w-100 pms-min-h-250px pms-pt-3 pb-2 pms-px-3 overflow-x-auto border pms-border-slate-100 rounded-3 pms-bg-slate-50-40"></div>
  </div>

  <!-- 2D. Filters Bar (Below Bar Chart, Above Table — matching wireframe) -->
  <form method="GET" action="{{ route('accounts.index') }}" class="bg-white rounded-4 border pms-border-slate-200 shadow-sm pms-p-3-5 pms-sm-p-4 d-flex flex-wrap align-items-end pms-gap-3">
    <input type="hidden" name="date_filter" value="custom">
    <div>
      <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">From</label>
      <input type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}"
             class="pms-h-9 pms-px-3 pms-text-xs fw-medium rounded-2 border pms-border-slate-300 bg-white pms-focus-outline-none pms-focus-border-indigo-500">
    </div>
    <div>
      <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">To</label>
      <input type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}"
             class="pms-h-9 pms-px-3 pms-text-xs fw-medium rounded-2 border pms-border-slate-300 bg-white pms-focus-outline-none pms-focus-border-indigo-500">
    </div>
    <div>
      <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Company Filter</label>
      <select name="company" id="acc-global-company-filter" onchange="this.form.submit()"
              class="pms-h-9 pms-px-3 pms-text-xs fw-bold rounded-2 border pms-border-indigo-300 bg-white pms-text-slate-800 pms-focus-outline-none pms-focus-border-indigo-500 pms-min-w-180px">
        <option value="">All Companies</option>
        @foreach($companyFilterOptions as $cOpt)
          <option value="{{ $cOpt }}" {{ strcasecmp((string)$companyFilter, (string)$cOpt) === 0 ? 'selected' : '' }}>{{ $cOpt }}</option>
        @endforeach
      </select>
    </div>
    <div class="pms-flex-1 pms-min-w-180px">
      <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Search</label>
      <input type="text" name="search" value="{{ $search }}" placeholder="Search guest, company, order, vendor..."
             class="pms-h-9 pms-px-3 pms-text-xs fw-medium rounded-2 border pms-border-slate-300 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100">
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <button type="submit" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-2 pms-cursor-pointer border-0">
        <i class="fa-solid fa-filter"></i> Apply
      </button>
      @if($companyFilter || $search)
        <a href="{{ route('accounts.index', ['date_filter' => $filterType]) }}" class="d-inline-flex align-items-center pms-h-9 pms-px-3 pms-text-xs fw-bold pms-text-rose-700 pms-bg-rose-50 pms-hover-bg-rose-100 border pms-border-rose-200 rounded-2 text-decoration-none">Reset</a>
      @endif
      <a href="{{ route('accounts.export', request()->query()) }}"
         class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 pms-px-3 pms-text-xs fw-bold pms-text-emerald-800 pms-bg-emerald-50 pms-hover-bg-emerald-100 border pms-border-emerald-200 rounded-2 text-decoration-none">
        <i class="fa-solid fa-file-excel pms-text-emerald-600"></i> Export
      </a>
      <button type="button" id="btn-generate-company-bill" onclick="openCombinedCompanyBill()" disabled
              class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 pms-px-3-5 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 rounded-2 pms-cursor-pointer border-0 pms-disabled-opacity-45 pms-disabled-cursor-not-allowed">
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
  <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden acc-tables-wrapper">
    
    <!-- Tab Navigation Ribbon -->
    <div class="pms-p-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 d-flex align-items-center gap-2 overflow-x-auto">
      <button type="button" id="acc-btn-frontoffice"
              class="acc-tab-btn d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer text-nowrap pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80 shadow-sm" 
              onclick="switchAccTab('tab-frontoffice', this)">
        <i class="fa-solid fa-hotel"></i> Front Office
        <span class="pms-px-1-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-indigo-100 pms-text-indigo-800">{{ count($foBookingsLedger) }}</span>
      </button>
      <button type="button" id="acc-btn-pos"
              class="acc-tab-btn d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 pms-text-xs fw-semibold pms-text-slate-600 bg-white border pms-border-slate-200-80 pms-hover-bg-slate-50 pms-transition-all pms-cursor-pointer text-nowrap shadow-sm" 
              onclick="switchAccTab('tab-pos', this)">
        <i class="fa-solid fa-utensils"></i> POS
        <span class="pms-px-1-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-slate-100 pms-text-slate-700">{{ count($posOrdersList) }}</span>
      </button>
      <button type="button" id="acc-btn-stores"
              class="acc-tab-btn d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 pms-text-xs fw-semibold pms-text-slate-600 bg-white border pms-border-slate-200-80 pms-hover-bg-slate-50 pms-transition-all pms-cursor-pointer text-nowrap shadow-sm" 
              onclick="switchAccTab('tab-stores', this)">
        <i class="fa-solid fa-boxes-stacked"></i> Stock Entry (Store)
        <span class="pms-px-1-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-slate-100 pms-text-slate-700">{{ count($storeMovementsList) }}</span>
      </button>
      <button type="button" id="acc-btn-banquet"
              class="acc-tab-btn d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 pms-text-xs fw-semibold pms-text-indigo-700 pms-bg-indigo-50-60 border pms-border-indigo-200-80 pms-hover-bg-indigo-50 pms-transition-all pms-cursor-pointer text-nowrap shadow-sm" 
              onclick="switchAccTab('tab-banquet', this)">
        <i class="fa-solid fa-champagne-glasses"></i> Banquet
        <span class="pms-px-1-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-indigo-100 pms-text-indigo-800">{{ count($banquetList) }}</span>
      </button>
      <button type="button" id="acc-btn-settled"
              class="acc-tab-btn d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 pms-text-xs fw-semibold pms-text-emerald-700 pms-bg-emerald-50-60 border pms-border-emerald-200-80 pms-hover-bg-emerald-50 pms-transition-all pms-cursor-pointer text-nowrap shadow-sm" 
              onclick="switchAccTab('tab-settled', this)">
        <i class="fa-solid fa-circle-check"></i> Settled
        <span class="pms-px-1-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-100 pms-text-emerald-800">{{ $settledTotalCount }}</span>
      </button>
      <button type="button" id="acc-btn-unsettled"
              class="acc-tab-btn d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 pms-text-xs fw-semibold pms-text-rose-700 pms-bg-rose-50-60 border pms-border-rose-200-80 pms-hover-bg-rose-50 pms-transition-all pms-cursor-pointer text-nowrap shadow-sm" 
              onclick="switchAccTab('tab-unsettled', this)">
        <i class="fa-solid fa-clock"></i> Unsettled
        <span class="pms-px-1-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-rose-100 pms-text-rose-800">{{ $unsettledTotalCount }}</span>
      </button>
      <button type="button" id="acc-btn-company-settled"
              class="acc-tab-btn d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 pms-text-xs fw-semibold pms-text-teal-700 pms-bg-teal-50-60 border pms-border-teal-200-80 pms-hover-bg-teal-50 pms-transition-all pms-cursor-pointer text-nowrap shadow-sm" 
              onclick="switchAccTab('tab-company-settled', this)">
        <i class="fa-solid fa-building-circle-check"></i> Company Settled
        <span class="pms-px-1-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-teal-100 pms-text-teal-800">{{ count($companySettledList) }}</span>
      </button>
      <button type="button" id="acc-btn-company-unsettled"
              class="acc-tab-btn d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 pms-text-xs fw-semibold pms-text-amber-800 pms-bg-amber-50-60 border pms-border-amber-200-80 pms-hover-bg-amber-50 pms-transition-all pms-cursor-pointer text-nowrap shadow-sm" 
              onclick="switchAccTab('tab-company-unsettled', this)">
        <i class="fa-solid fa-building-circle-exclamation"></i> Company Unsettled
        <span class="pms-px-1-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-amber-100 pms-text-amber-800">{{ count($companyUnsettledList) }}</span>
      </button>
    </div>

    <!-- TAB 1: FRONT OFFICE FINANCIAL LEDGER -->
    <div id="tab-frontoffice" class="acc-tab-pane">
      <div class="px-4 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 d-flex flex-wrap align-items-center justify-content-between pms-gap-3">
        <div>
          <h3 class="pms-text-xs fw-bold pms-text-slate-900">Room Bookings &amp; Guest Bills</h3>
          <p class="pms-text-11px pms-text-slate-500 fw-medium pms-mt-0-5">Room charges, extra services, payments received &amp; remaining dues</p>
        </div>
        <div class="d-flex align-items-center gap-2">
          <span class="pms-px-2-5 pms-py-0-5 rounded-2 pms-text-xs fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80">{{ count($foBookingsLedger) }} Record(s)</span>
          <a href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'frontoffice'])) }}"
             class="d-inline-flex align-items-center pms-gap-1-5 pms-h-8 pms-px-3 pms-text-11px fw-bold pms-text-emerald-800 bg-white pms-hover-bg-emerald-50 border pms-border-emerald-200 rounded-2 pms-transition-all shadow-sm">
            <i class="fa-solid fa-file-excel pms-text-emerald-600"></i> Export Front Office
          </a>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-100 text-start pms-border-collapse pms-text-xs acc-bordered-table">
          <thead>
            <tr class="pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 pms-text-11px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">
              <th class="pms-py-3 px-2 text-center pms-w-9"><input type="checkbox" onchange="toggleAllAccRows(this, '#tab-frontoffice')" class="pms-accent-indigo-600 pms-cursor-pointer"></th>
              <th class="pms-py-3 pms-px-3 text-center pms-w-10">SL</th>
              <th class="pms-py-3 pms-px-3">Booking #</th>
              <th class="pms-py-3 pms-px-3">Guest</th>
              <th class="pms-py-3 pms-px-3 text-center">Room</th>
              <th class="pms-py-3 pms-px-3 text-end">Total Bill</th>
              <th class="pms-py-3 pms-px-3 text-end">Paid</th>
              <th class="pms-py-3 pms-px-3 text-end">Balance Due</th>
              <th class="pms-py-3 pms-px-3">Payment Mode</th>
              <th class="pms-py-3 pms-px-3 text-center">Status</th>
              <th class="pms-py-3 pms-px-3 text-center">Action</th>
            </tr>
          </thead>
          <tbody class="pms-divide-y pms-divide-slate-100">
            @forelse($foBookingsLedger as $idx => $fb)
              <tr class="pms-hover-bg-slate-50-60 pms-transition-colors">
                <td class="pms-py-3 px-2 text-center"><input type="checkbox" class="acc-row-chk pms-accent-indigo-600 pms-cursor-pointer" data-bill-b64="{{ base64_encode(json_encode($fb)) }}" onchange="updateCompanyBillButtonState()"></td>
                <td class="pms-py-3 pms-px-3 text-center fw-bold pms-text-slate-400 font-monospace">{{ $idx + 1 }}</td>
                <td class="pms-py-3 pms-px-3 fw-bold pms-text-indigo-700 font-monospace pms-text-xs text-nowrap">{{ $fb['booking_number'] }}</td>
                <td class="pms-py-3 pms-px-3 fw-bold pms-text-slate-900">{{ $fb['guest_name'] }}</td>
                <td class="pms-py-3 pms-px-3 text-center text-nowrap">
                  <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-2 pms-text-xs fw-bold font-monospace pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80">
                    {{ $fb['room_number'] }}
                  </span>
                </td>
                <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bolder pms-text-slate-900 text-nowrap">₹ {{ number_format($fb['total_bill'], 2) }}</td>
                <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bold pms-text-emerald-700 text-nowrap">₹ {{ number_format($fb['paid_amount'], 2) }}</td>
                <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bolder text-nowrap {{ $fb['remaining_amount'] > 0.01 ? 'pms-text-rose-600' : 'pms-text-emerald-700' }}">₹ {{ number_format($fb['remaining_amount'], 2) }}</td>
                <td class="pms-py-3 pms-px-3 text-nowrap">
                  <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10-5px fw-bold {{ ($fb['payment_mode'] ?? 'Pending') === 'Pending' ? 'pms-bg-slate-100 pms-text-slate-500 border pms-border-slate-200' : 'pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80' }}">
                    {{ $fb['payment_mode'] ?? 'Pending' }}
                  </span>
                </td>
                <td class="pms-py-3 pms-px-3 text-center text-nowrap">
                  @if($fb['is_settled'])
                    <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">
                      <i class="fa-solid fa-circle-check"></i> Settled
                    </span>
                  @else
                    <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-80">
                      <i class="fa-solid fa-clock"></i> Due
                    </span>
                  @endif
                </td>
                <td class="pms-py-3 pms-px-3 text-center text-nowrap">
                  <button type="button"
                          data-item-b64="{{ base64_encode(json_encode($fb)) }}"
                          onclick="openAccDetailModalFromBtn('fo', this)"
                          class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-2 pms-bg-slate-900 pms-hover-bg-indigo-700 text-white pms-text-11px fw-bold pms-transition-colors pms-cursor-pointer">
                    <i class="fa-solid fa-eye pms-text-10px"></i> View
                  </button>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="10" class="pms-py-8 text-center pms-text-slate-400 fw-medium">
                  No front office bookings recorded for this date filter.
                </td>
              </tr>
            @endforelse
          </tbody>
          @if(count($foBookingsLedger) > 0)
            <tfoot>
              <tr class="pms-bg-slate-50 fw-bold pms-border-t-2 pms-border-slate-200 pms-text-xs pms-text-slate-700">
                <td colspan="4" class="pms-py-3 pms-px-3 text-end text-uppercase pms-tracking-wider pms-text-11px pms-text-slate-500">Front Office Totals:</td>
                <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bolder pms-text-indigo-700 pms-text-sm">₹ {{ number_format($foTotalGrossBill, 2) }}</td>
                <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bolder pms-text-emerald-700 pms-text-sm">₹ {{ number_format($foTotalPaidOverall, 2) }}</td>
                <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bolder pms-text-rose-600 pms-text-sm">₹ {{ number_format($foTotalReceivables, 2) }}</td>
                <td colspan="3"></td>
              </tr>
            </tfoot>
          @endif
        </table>
      </div>
    </div>

    <!-- TAB 2: POS & RESTAURANT SALES LEDGER (SEPARATED RF & RMF) -->
    <div id="tab-pos" class="acc-tab-pane d-none">
      <div class="px-4 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 d-flex flex-wrap align-items-center justify-content-between pms-gap-3">
        <div>
          <h3 class="pms-text-xs fw-bold pms-text-slate-900">Restaurant (/RF) &amp; Room Food (/RMF) Orders — Separated</h3>
          <p class="pms-text-11px pms-text-slate-500 fw-medium pms-mt-0-5">RF and RMF food bills shown separately with payment modes</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <div class="d-inline-flex align-items-center p-1 rounded-3 bg-white border pms-border-slate-200-80 shadow-sm gap-1">
            <button type="button" onclick="switchAccPosGroup('all', this)" class="acc-pos-subbtn pms-px-2-5 py-1 rounded-2 pms-text-11px fw-bold pms-bg-slate-900 text-white pms-cursor-pointer pms-transition-colors">
              All ({{ count($posOrdersList) }})
            </button>
            <button type="button" onclick="switchAccPosGroup('rf', this)" class="acc-pos-subbtn pms-px-2-5 py-1 rounded-2 pms-text-11px fw-semibold pms-text-slate-600 pms-hover-bg-slate-100 pms-cursor-pointer pms-transition-colors">
              RF Restaurant ({{ count($posRfOrdersList) }})
            </button>
            <button type="button" onclick="switchAccPosGroup('rmf', this)" class="acc-pos-subbtn pms-px-2-5 py-1 rounded-2 pms-text-11px fw-semibold pms-text-slate-600 pms-hover-bg-slate-100 pms-cursor-pointer pms-transition-colors">
              RMF Room Food ({{ count($posRmfOrdersList) }})
            </button>
          </div>
          <a href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'pos'])) }}"
             class="d-inline-flex align-items-center pms-gap-1-5 pms-h-8 pms-px-3 pms-text-11px fw-bold pms-text-emerald-800 bg-white pms-hover-bg-emerald-50 border pms-border-emerald-200 rounded-2 pms-transition-all shadow-sm">
            <i class="fa-solid fa-file-excel pms-text-emerald-600"></i> Export POS (RF + RMF)
          </a>
        </div>
      </div>

      @php
        $posSections = [
          [
            'key' => 'rf',
            'title' => '1. POS — RF (Restaurant / Takeaway Bills)',
            'subtitle' => 'Restaurant Dine-In & Takeaway bills (/RF)',
            'badgeClass' => 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200-80',
            'headerBg' => 'pms-bg-emerald-50-50 pms-border-emerald-200-80',
            'icon' => 'fa-utensils pms-text-emerald-600',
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
            'badgeClass' => 'pms-bg-cyan-50 pms-text-cyan-700 pms-border-cyan-200-80',
            'headerBg' => 'pms-bg-cyan-50-50 pms-border-cyan-200-80',
            'icon' => 'fa-bell-concierge pms-text-cyan-600',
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

      <div class="p-3 pms-sm-p-5 pms-space-y-5">
        @foreach($posSections as $sec)
          <div id="acc-pos-section-{{ $sec['key'] }}" class="acc-pos-section rounded-3 border pms-border-slate-200 overflow-hidden bg-white">
            <div class="px-3 pms-py-3 {{ $sec['headerBg'] }} border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
              <div class="d-flex align-items-center gap-2">
                <i class="fa-solid {{ $sec['icon'] }} pms-text-xs"></i>
                <div>
                  <h4 class="pms-text-xs fw-bold pms-text-slate-900">{{ $sec['title'] }}</h4>
                  <p class="pms-text-10-5px pms-text-slate-500 fw-medium">{{ $sec['subtitle'] }}</p>
                </div>
              </div>
              <div class="d-flex align-items-center gap-2">
                <span class="pms-px-2-5 pms-py-0-5 rounded-2 pms-text-xs fw-bold border {{ $sec['badgeClass'] }}">{{ count($sec['rows']) }} Bill(s)</span>
                <a href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => $sec['exportScope']])) }}"
                   class="d-inline-flex align-items-center pms-gap-1-5 pms-h-7 pms-px-2-5 pms-text-11px fw-bold pms-text-emerald-800 bg-white pms-hover-bg-emerald-50 border pms-border-emerald-200 rounded-2 pms-transition-all shadow-sm">
                  <i class="fa-solid fa-file-excel pms-text-emerald-600"></i> {{ $sec['exportLabel'] }}
                </a>
              </div>
            </div>

            <div class="overflow-x-auto">
              <table class="w-100 text-start pms-border-collapse pms-text-xs">
                <thead>
                  <tr class="pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 pms-text-11px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">
                    <th class="pms-py-3 pms-px-3 text-center pms-w-10">SL</th>
                    <th class="pms-py-3 pms-px-3">Order #</th>
                    <th class="pms-py-3 pms-px-3">Type</th>
                    <th class="pms-py-3 pms-px-3">Table / Room</th>
                    <th class="pms-py-3 pms-px-3">Guest</th>
                    <th class="pms-py-3 pms-px-3">Payment Mode</th>
                    <th class="pms-py-3 pms-px-3 text-end">Total Bill</th>
                    <th class="pms-py-3 pms-px-3 text-center">Status</th>
                    <th class="pms-py-3 pms-px-3 text-center">Action</th>
                  </tr>
                </thead>
                <tbody class="pms-divide-y pms-divide-slate-100">
                  @forelse($sec['rows'] as $idx => $po)
                    @php
                      $pmStr = (string)($po['payment_mode'] ?? '-');
                      $pmLow = strtolower($pmStr);
                      $pmBadge = str_contains($pmLow, 'cash')
                        ? 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200-80'
                        : (str_contains($pmLow, 'upi') || str_contains($pmLow, 'card') || str_contains($pmLow, 'qr')
                            ? 'pms-bg-indigo-50 pms-text-indigo-700 pms-border-indigo-200-80'
                            : 'pms-bg-amber-50 pms-text-amber-800 pms-border-amber-200-80');
                    @endphp
                    <tr class="pms-hover-bg-slate-50-60 pms-transition-colors">
                      <td class="pms-py-3 pms-px-3 text-center fw-bold pms-text-slate-400 font-monospace">{{ $idx + 1 }}</td>
                      <td class="pms-py-3 pms-px-3 fw-bold pms-text-cyan-700 font-monospace pms-text-xs text-nowrap">{{ $po['order_number'] }}</td>
                      <td class="pms-py-3 pms-px-3 text-nowrap fw-semibold pms-text-slate-700">{{ $po['order_type'] }}</td>
                      <td class="pms-py-3 pms-px-3 font-monospace fw-bold pms-text-slate-700 text-nowrap">{{ $po['table_number'] !== '-' ? $po['table_number'] : $po['room_number'] }}</td>
                      <td class="pms-py-3 pms-px-3 fw-bold pms-text-slate-900">{{ $po['customer_name'] }}</td>
                      <td class="pms-py-3 pms-px-3 text-nowrap">
                        <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-text-10-5px fw-bold border {{ $pmBadge }}">
                          {{ $pmStr }}
                        </span>
                      </td>
                      <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bolder pms-text-slate-900 text-nowrap">₹ {{ number_format($po['total_amount'], 2) }}</td>
                      <td class="pms-py-3 pms-px-3 text-center text-nowrap">
                        @if(!empty($po['is_settled']))
                          <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">Settled</span>
                        @else
                          <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-80">Unsettled</span>
                        @endif
                      </td>
                      <td class="pms-py-3 pms-px-3 text-center text-nowrap">
                        <button type="button"
                                data-item-b64="{{ base64_encode(json_encode($po)) }}"
                                onclick="openAccDetailModalFromBtn('pos', this)"
                                class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-2 pms-bg-slate-900 pms-hover-bg-cyan-700 text-white pms-text-11px fw-bold pms-transition-colors pms-cursor-pointer">
                          <i class="fa-solid fa-eye pms-text-10px"></i> View
                        </button>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="9" class="py-4 text-center pms-text-slate-400 fw-medium">{{ $sec['emptyMsg'] }}</td>
                    </tr>
                  @endforelse
                </tbody>
                @if(count($sec['rows']) > 0)
                  <tfoot>
                    <tr class="pms-bg-slate-50 fw-bold pms-border-t-2 pms-border-slate-200 pms-text-xs pms-text-slate-700">
                      <td colspan="6" class="pms-py-3 pms-px-3 text-end text-uppercase pms-tracking-wider pms-text-11px pms-text-slate-500">{{ $sec['totalLabel'] }}</td>
                      <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bolder pms-text-cyan-700 pms-text-sm">₹ {{ number_format($sec['gross'], 2) }}</td>
                      <td colspan="2" class="pms-py-3 pms-px-3 pms-text-slate-600 fw-medium pms-text-11px">
                        Direct: <strong class="pms-text-emerald-700 font-monospace">₹{{ number_format($sec['direct'], 2) }}</strong> &bull; Folio: <strong class="pms-text-amber-700 font-monospace">₹{{ number_format($sec['folio'], 2) }}</strong>
                      </td>
                    </tr>
                  </tfoot>
                @endif
              </table>
            </div>
          </div>
        @endforeach

        @if(count($posOrdersList) > 0)
          <div class="px-3 pms-py-3 rounded-3 pms-bg-slate-50 border pms-border-slate-200 d-flex flex-wrap align-items-center justify-content-between gap-2 pms-text-xs">
            <span class="fw-bold text-uppercase pms-tracking-wider pms-text-slate-600">Combined POS Total (RF + RMF):</span>
            <div class="d-flex flex-wrap align-items-center gap-3">
              <span>RF: <strong class="font-monospace pms-text-emerald-700">₹ {{ number_format($posRfGrossSales, 2) }}</strong></span>
              <span>RMF: <strong class="font-monospace pms-text-cyan-700">₹ {{ number_format($posRmfGrossSales, 2) }}</strong></span>
              <span>Grand Total: <strong class="font-monospace fw-bolder pms-text-slate-900 pms-text-sm">₹ {{ number_format($posGrossSales, 2) }}</strong></span>
            </div>
          </div>
        @endif
      </div>
    </div>

    <!-- TAB 3: STORES & PROCUREMENT (EXPENSES) LEDGER -->
    <div id="tab-stores" class="acc-tab-pane d-none">
      <div class="px-4 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 d-flex flex-wrap align-items-center justify-content-between pms-gap-3">
        <div>
          <h3 class="pms-text-xs fw-bold pms-text-slate-900">Kitchen Stock &amp; Purchase Expenses</h3>
          <p class="pms-text-11px pms-text-slate-500 fw-medium pms-mt-0-5">Ingredients purchased, vendor rates &amp; kitchen stock updates</p>
        </div>
        <div class="d-flex align-items-center gap-2">
          <span class="pms-px-2-5 pms-py-0-5 rounded-2 pms-text-xs fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-80">{{ count($storeMovementsList) }} Movement(s)</span>
          <a href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'stores'])) }}"
             class="d-inline-flex align-items-center pms-gap-1-5 pms-h-8 pms-px-3 pms-text-11px fw-bold pms-text-emerald-800 bg-white pms-hover-bg-emerald-50 border pms-border-emerald-200 rounded-2 pms-transition-all shadow-sm">
            <i class="fa-solid fa-file-excel pms-text-emerald-600"></i> Export Store Stock
          </a>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-100 text-start pms-border-collapse pms-text-xs">
          <thead>
            <tr class="pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 pms-text-11px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">
              <th class="pms-py-3 pms-px-3 text-center pms-w-10">SL</th>
              <th class="pms-py-3 pms-px-3">Date</th>
              <th class="pms-py-3 pms-px-3 text-center">Type</th>
              <th class="pms-py-3 pms-px-3">Item</th>
              <th class="pms-py-3 pms-px-3 text-center">Qty</th>
              <th class="pms-py-3 pms-px-3 text-end">Total Cost</th>
              <th class="pms-py-3 pms-px-3 text-center">Action</th>
            </tr>
          </thead>
          <tbody class="pms-divide-y pms-divide-slate-100">
            @forelse($storeMovementsList as $idx => $sm)
              <tr class="pms-hover-bg-slate-50-60 pms-transition-colors">
                <td class="pms-py-3 pms-px-3 text-center fw-bold pms-text-slate-400 font-monospace">{{ $idx + 1 }}</td>
                <td class="pms-py-3 pms-px-3 pms-text-slate-500 text-nowrap">{{ $sm['created_at'] }}</td>
                <td class="pms-py-3 pms-px-3 text-center text-nowrap">
                  @if($sm['type'] === 'IN')
                    <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">
                      <i class="fa-solid fa-arrow-down"></i> INWARD
                    </span>
                  @else
                    <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-slate-100 pms-text-slate-700 border pms-border-slate-200-80">
                      <i class="fa-solid fa-arrow-up"></i> CONSUMED
                    </span>
                  @endif
                </td>
                <td class="pms-py-3 pms-px-3 fw-bold pms-text-slate-900">{{ $sm['item_name'] }}</td>
                <td class="pms-py-3 pms-px-3 text-center fw-bold font-monospace text-nowrap">
                  @if($sm['type'] === 'IN')
                    <span class="pms-text-emerald-700">+{{ $sm['quantity'] }}</span>
                  @else
                    <span class="pms-text-slate-500">&minus;{{ $sm['quantity'] }}</span>
                  @endif
                </td>
                <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bold text-nowrap {{ $sm['total_cost'] ? 'pms-text-rose-600' : 'pms-text-slate-400' }}">
                  {{ $sm['total_cost'] ? '₹ ' . number_format($sm['total_cost'], 2) : '-' }}
                </td>
                <td class="pms-py-3 pms-px-3 text-center text-nowrap">
                  <button type="button"
                          data-item-b64="{{ base64_encode(json_encode($sm)) }}"
                          onclick="openAccDetailModalFromBtn('store', this)"
                          class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-2 pms-bg-slate-900 pms-hover-bg-amber-700 text-white pms-text-11px fw-bold pms-transition-colors pms-cursor-pointer">
                    <i class="fa-solid fa-eye pms-text-10px"></i> View
                  </button>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="pms-py-8 text-center pms-text-slate-400 fw-medium">
                  No store movements or procurement records logged for this period.
                </td>
              </tr>
            @endforelse
          </tbody>
          @if(count($storeMovementsList) > 0)
            <tfoot>
              <tr class="pms-bg-slate-50 fw-bold pms-border-t-2 pms-border-slate-200 pms-text-xs pms-text-slate-700">
                <td colspan="5" class="pms-py-3 pms-px-3 text-end text-uppercase pms-tracking-wider pms-text-11px pms-text-slate-500">Total Store Purchases:</td>
                <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bolder pms-text-rose-600 pms-text-sm">
                  ₹ {{ number_format($storeTotalPurchases, 2) }}
                </td>
                <td class="pms-py-3 pms-px-3 text-center pms-text-11px pms-text-slate-500">
                  IN: {{ $storeInwardCount }}
                </td>
              </tr>
            </tfoot>
          @endif
        </table>
      </div>
    </div>

    <!-- TAB 3B: BANQUET & HALL BOOKINGS -->
    <div id="tab-banquet" class="acc-tab-pane d-none">
      <div class="px-4 py-3 pms-bg-indigo-50-60 border-bottom pms-border-indigo-200-80 d-flex flex-wrap align-items-center justify-content-between pms-gap-3">
        <div>
          <h3 class="pms-text-xs fw-bold pms-text-indigo-900 d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-champagne-glasses pms-text-indigo-600"></i> Banquet &amp; Hall Bookings Ledger
          </h3>
          <p class="pms-text-11px pms-text-indigo-700 fw-medium pms-mt-0-5">Hall tariff, menu food charges, overall discount, payments &amp; dues</p>
        </div>
        <span class="pms-px-3 py-1 rounded-2 pms-text-xs fw-bolder font-monospace bg-white pms-text-indigo-700 border pms-border-indigo-200 shadow-sm">
          {{ count($banquetList) }} Booking(s)
        </span>
      </div>
      <div class="p-3 overflow-x-auto">
        <table class="w-100 pms-text-xs pms-border-collapse" style="border-collapse:collapse;">
          <thead>
            <tr class="pms-bg-slate-50 pms-text-slate-600 pms-text-11px fw-bold text-uppercase">
              <th class="p-2 border pms-border-slate-200 text-center" style="width:42px;">SL</th>
              <th class="p-2 border pms-border-slate-200 text-start">Booking #</th>
              <th class="p-2 border pms-border-slate-200 text-start">Hall</th>
              <th class="p-2 border pms-border-slate-200 text-start">Guest &amp; Company</th>
              <th class="p-2 border pms-border-slate-200 text-start">Date</th>
              <th class="p-2 border pms-border-slate-200 text-end">Hall Total</th>
              <th class="p-2 border pms-border-slate-200 text-end">Menu Food</th>
              <th class="p-2 border pms-border-slate-200 text-end">Discount</th>
              <th class="p-2 border pms-border-slate-200 text-end">Grand Total</th>
              <th class="p-2 border pms-border-slate-200 text-end">Paid</th>
              <th class="p-2 border pms-border-slate-200 text-end">Due</th>
              <th class="p-2 border pms-border-slate-200 text-center">Status</th>
            </tr>
          </thead>
          <tbody>
            @forelse($banquetList as $i => $bnq)
              <tr>
                <td class="p-2 border pms-border-slate-200 text-center font-monospace pms-text-slate-500 fw-bold">{{ $i + 1 }}</td>
                <td class="p-2 border pms-border-slate-200 font-monospace fw-bold">
                  <a href="{{ route('banquet.hall-bookings.show', $bnq['id']) }}" class="pms-text-indigo-700 text-decoration-none">{{ $bnq['booking_number'] }}</a>
                </td>
                <td class="p-2 border pms-border-slate-200 fw-semibold">{{ $bnq['hall_name'] }}</td>
                <td class="p-2 border pms-border-slate-200">
                  <div class="fw-bold pms-text-slate-900">{{ $bnq['guest_name'] }}</div>
                  <div class="pms-text-10px pms-text-slate-500">{{ $bnq['guest_phone'] }}{{ $bnq['company_name'] !== '-' ? ' • ' . $bnq['company_name'] : '' }}</div>
                </td>
                <td class="p-2 border pms-border-slate-200">{{ $bnq['created_at'] }}</td>
                <td class="p-2 border pms-border-slate-200 text-end font-monospace">₹ {{ number_format($bnq['hall_total'], 2) }}</td>
                <td class="p-2 border pms-border-slate-200 text-end font-monospace pms-text-amber-700">₹ {{ number_format($bnq['menu_total'], 2) }}</td>
                <td class="p-2 border pms-border-slate-200 text-end font-monospace pms-text-rose-600">- ₹ {{ number_format($bnq['discount_amount'], 2) }}</td>
                <td class="p-2 border pms-border-slate-200 text-end font-monospace fw-bold">₹ {{ number_format($bnq['total_bill'], 2) }}</td>
                <td class="p-2 border pms-border-slate-200 text-end font-monospace fw-bold pms-text-emerald-700">₹ {{ number_format($bnq['paid_amount'], 2) }}</td>
                <td class="p-2 border pms-border-slate-200 text-end font-monospace fw-bold {{ $bnq['remaining_amount'] > 0 ? 'pms-text-rose-600' : 'pms-text-slate-400' }}">₹ {{ number_format($bnq['remaining_amount'], 2) }}</td>
                <td class="p-2 border pms-border-slate-200 text-center">
                  <span class="pms-px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold {{ $bnq['is_settled'] ? 'pms-bg-emerald-50 pms-text-emerald-700' : 'pms-bg-rose-50 pms-text-rose-700' }}">
                    {{ $bnq['status'] }}
                  </span>
                </td>
              </tr>
            @empty
              <tr><td colspan="12" class="p-4 text-center pms-text-slate-400 border pms-border-slate-200">No banquet bookings found for this period.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <!-- TAB 4: SETTLED ONLY (Front Office & POS separated) -->
    <div id="tab-settled" class="acc-tab-pane d-none">
      <div class="px-4 py-3 pms-bg-emerald-50-70 border-bottom pms-border-emerald-200-80 d-flex flex-wrap align-items-center justify-content-between pms-gap-3">
        <div>
          <h3 class="pms-text-xs fw-bold pms-text-emerald-900 d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-circle-check pms-text-emerald-600"></i> Settled Bills Only
          </h3>
          <p class="pms-text-11px pms-text-emerald-700 fw-medium pms-mt-0-5">All fully cleared Front Office room bookings &amp; POS food orders shown separately (no unsettled dues mixed)</p>
        </div>
        <div class="d-flex align-items-center gap-2">
          <span class="pms-px-3 py-1 rounded-2 pms-text-xs fw-bolder font-monospace bg-white pms-text-emerald-700 border pms-border-emerald-200 shadow-sm">
            {{ $settledTotalCount }} Settled Record(s)
          </span>
          <a href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'settled'])) }}"
             class="d-inline-flex align-items-center pms-gap-1-5 pms-h-8 pms-px-3 pms-text-11px fw-bold pms-text-emerald-800 bg-white pms-hover-bg-emerald-50 border pms-border-emerald-200 rounded-2 pms-transition-all shadow-sm">
            <i class="fa-solid fa-file-excel pms-text-emerald-600"></i> Export Settled
          </a>
        </div>
      </div>

      <div class="p-3 pms-space-y-6">
        <!-- 4A. Front Office Settled -->
        <div class="rounded-3 border pms-border-slate-200 overflow-hidden">
          <div class="px-3 pms-py-3 pms-bg-indigo-50-70 border-bottom pms-border-indigo-200-70 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
              <i class="fa-solid fa-hotel pms-text-indigo-600 pms-text-xs"></i>
              <h4 class="pms-text-xs fw-bold pms-text-slate-900">1. Front Office — Settled Room Folios ({{ count($foSettledList) }})</h4>
            </div>
            <span class="pms-text-xs fw-bolder font-monospace pms-text-emerald-700">Paid: ₹ {{ number_format($settledFoTotalAmt, 2) }}</span>
          </div>
          <div class="overflow-x-auto">
            <table class="w-100 text-start pms-border-collapse pms-text-xs">
              <thead>
                <tr class="pms-bg-slate-50 border-bottom pms-border-slate-200 pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider">
                  <th class="pms-py-2-5 pms-px-3 text-center pms-w-10">SL</th>
                  <th class="pms-py-2-5 pms-px-3">Booking #</th>
                  <th class="pms-py-2-5 pms-px-3">Guest</th>
                  <th class="pms-py-2-5 pms-px-3 text-center">Room</th>
                  <th class="pms-py-2-5 pms-px-3 text-end">Total Bill</th>
                  <th class="pms-py-2-5 pms-px-3 text-end">Paid</th>
                  <th class="pms-py-2-5 pms-px-3">Payment Mode</th>
                  <th class="pms-py-2-5 pms-px-3 text-center">Status</th>
                  <th class="pms-py-2-5 pms-px-3 text-center">Action</th>
                </tr>
              </thead>
              <tbody class="pms-divide-y pms-divide-slate-100">
                @forelse($foSettledList as $idx => $fs)
                  <tr class="pms-hover-bg-emerald-50-30">
                    <td class="pms-py-2-5 pms-px-3 text-center font-monospace pms-text-slate-400">{{ $idx + 1 }}</td>
                    <td class="pms-py-2-5 pms-px-3 font-monospace fw-bold pms-text-indigo-700 text-nowrap">{{ $fs['booking_number'] }}</td>
                    <td class="pms-py-2-5 pms-px-3 fw-bold pms-text-slate-900">{{ $fs['guest_name'] }}</td>
                    <td class="pms-py-2-5 pms-px-3 text-center font-monospace fw-bold pms-text-indigo-700 text-nowrap">{{ $fs['room_number'] }}</td>
                    <td class="pms-py-2-5 pms-px-3 text-end font-monospace fw-bold pms-text-slate-900 text-nowrap">₹ {{ number_format($fs['total_bill'], 2) }}</td>
                    <td class="pms-py-2-5 pms-px-3 text-end font-monospace fw-bolder pms-text-emerald-700 text-nowrap">₹ {{ number_format($fs['paid_amount'], 2) }}</td>
                    <td class="pms-py-2-5 pms-px-3 text-nowrap">
                      <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-text-10-5px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80">{{ $fs['payment_mode'] ?? 'Paid' }}</span>
                    </td>
                    <td class="pms-py-2-5 pms-px-3 text-center text-nowrap">
                      <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">Settled</span>
                    </td>
                    <td class="pms-py-2-5 pms-px-3 text-center text-nowrap">
                      <button type="button"
                              data-item-b64="{{ base64_encode(json_encode($fs)) }}"
                              onclick="openAccDetailModalFromBtn('fo', this)"
                              class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-2 pms-bg-slate-900 pms-hover-bg-indigo-700 text-white pms-text-11px fw-bold pms-transition-colors pms-cursor-pointer">
                        <i class="fa-solid fa-eye pms-text-10px"></i> View
                      </button>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="9" class="py-4 text-center pms-text-slate-400">No settled Front Office bookings in this period.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

        <!-- 4B. POS Settled -->
        <div class="rounded-3 border pms-border-slate-200 overflow-hidden">
          <div class="px-3 pms-py-3 pms-bg-cyan-50-70 border-bottom pms-border-cyan-200-70 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
              <i class="fa-solid fa-utensils pms-text-cyan-600 pms-text-xs"></i>
              <h4 class="pms-text-xs fw-bold pms-text-slate-900">2. POS — Settled Food Orders ({{ count($posSettledList) }})</h4>
            </div>
            <span class="pms-text-xs fw-bolder font-monospace pms-text-emerald-700">Total: ₹ {{ number_format($settledPosTotalAmt, 2) }}</span>
          </div>
          <div class="overflow-x-auto">
            <table class="w-100 text-start pms-border-collapse pms-text-xs">
              <thead>
                <tr class="pms-bg-slate-50 border-bottom pms-border-slate-200 pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider">
                  <th class="pms-py-2-5 pms-px-3 text-center pms-w-10">SL</th>
                  <th class="pms-py-2-5 pms-px-3">Order #</th>
                  <th class="pms-py-2-5 pms-px-3">Group</th>
                  <th class="pms-py-2-5 pms-px-3">Type</th>
                  <th class="pms-py-2-5 pms-px-3">Guest</th>
                  <th class="pms-py-2-5 pms-px-3">Payment Mode</th>
                  <th class="pms-py-2-5 pms-px-3 text-end">Amount</th>
                  <th class="pms-py-2-5 pms-px-3 text-center">Status</th>
                  <th class="pms-py-2-5 pms-px-3 text-center">Action</th>
                </tr>
              </thead>
              <tbody class="pms-divide-y pms-divide-slate-100">
                @forelse($posSettledList as $idx => $ps)
                  <tr class="pms-hover-bg-emerald-50-30">
                    <td class="pms-py-2-5 pms-px-3 text-center font-monospace pms-text-slate-400">{{ $idx + 1 }}</td>
                    <td class="pms-py-2-5 pms-px-3 font-monospace fw-bold pms-text-cyan-700 text-nowrap">{{ $ps['order_number'] }}</td>
                    <td class="pms-py-2-5 pms-px-3 text-nowrap">
                      <span class="px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold {{ ($ps['pos_category'] ?? 'RF') === 'RMF' ? 'pms-bg-cyan-50 pms-text-cyan-700 border pms-border-cyan-200' : 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200' }}">{{ $ps['pos_category'] ?? 'RF' }}</span>
                    </td>
                    <td class="pms-py-2-5 pms-px-3 fw-semibold pms-text-slate-700 text-nowrap">{{ $ps['order_type'] }}</td>
                    <td class="pms-py-2-5 pms-px-3 fw-semibold pms-text-slate-900">{{ $ps['customer_name'] }}</td>
                    <td class="pms-py-2-5 pms-px-3 text-nowrap">
                      <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-text-10-5px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80">{{ $ps['payment_mode'] ?? ($ps['billing_type'] ?? '-') }}</span>
                    </td>
                    <td class="pms-py-2-5 pms-px-3 text-end font-monospace fw-bolder pms-text-emerald-700 text-nowrap">₹ {{ number_format($ps['total_amount'], 2) }}</td>
                    <td class="pms-py-2-5 pms-px-3 text-center text-nowrap">
                      <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">Settled</span>
                    </td>
                    <td class="pms-py-2-5 pms-px-3 text-center text-nowrap">
                      <button type="button"
                              data-item-b64="{{ base64_encode(json_encode($ps)) }}"
                              onclick="openAccDetailModalFromBtn('pos', this)"
                              class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-2 pms-bg-slate-900 pms-hover-bg-cyan-700 text-white pms-text-11px fw-bold pms-transition-colors pms-cursor-pointer">
                        <i class="fa-solid fa-eye pms-text-10px"></i> View
                      </button>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="9" class="py-4 text-center pms-text-slate-400">No settled POS orders in this period.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 5: UNSETTLED ONLY (Front Office & POS separated) -->
    <div id="tab-unsettled" class="acc-tab-pane d-none">
      <div class="px-4 py-3 pms-bg-rose-50-70 border-bottom pms-border-rose-200-80 d-flex flex-wrap align-items-center justify-content-between pms-gap-3">
        <div>
          <h3 class="pms-text-xs fw-bold pms-text-rose-900 d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-clock pms-text-rose-600"></i> Unsettled / Pending Dues Only
          </h3>
          <p class="pms-text-11px pms-text-rose-700 fw-medium pms-mt-0-5">Pending Front Office balances &amp; unpaid POS orders shown separately (no settled bills mixed)</p>
        </div>
        <div class="d-flex align-items-center gap-2">
          <span class="pms-px-3 py-1 rounded-2 pms-text-xs fw-bolder font-monospace bg-white pms-text-rose-700 border pms-border-rose-200 shadow-sm">
            {{ $unsettledTotalCount }} Unsettled Record(s)
          </span>
          <a href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'unsettled'])) }}"
             class="d-inline-flex align-items-center pms-gap-1-5 pms-h-8 pms-px-3 pms-text-11px fw-bold pms-text-emerald-800 bg-white pms-hover-bg-emerald-50 border pms-border-emerald-200 rounded-2 pms-transition-all shadow-sm">
            <i class="fa-solid fa-file-excel pms-text-emerald-600"></i> Export Unsettled
          </a>
        </div>
      </div>

      <div class="p-3 pms-space-y-6">
        <!-- 5A. Front Office Unsettled -->
        <div class="rounded-3 border pms-border-slate-200 overflow-hidden">
          <div class="px-3 pms-py-3 pms-bg-indigo-50-70 border-bottom pms-border-indigo-200-70 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
              <i class="fa-solid fa-hotel pms-text-indigo-600 pms-text-xs"></i>
              <h4 class="pms-text-xs fw-bold pms-text-slate-900">1. Front Office — Unsettled / Due Folios ({{ count($foUnsettledList) }})</h4>
            </div>
            <span class="pms-text-xs fw-bolder font-monospace pms-text-rose-600">Total Due: ₹ {{ number_format($unsettledFoDueAmt, 2) }}</span>
          </div>
          <div class="overflow-x-auto">
            <table class="w-100 text-start pms-border-collapse pms-text-xs">
              <thead>
                <tr class="pms-bg-slate-50 border-bottom pms-border-slate-200 pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider">
                  <th class="pms-py-2-5 pms-px-3 text-center pms-w-10">SL</th>
                  <th class="pms-py-2-5 pms-px-3">Booking #</th>
                  <th class="pms-py-2-5 pms-px-3">Guest</th>
                  <th class="pms-py-2-5 pms-px-3 text-center">Room</th>
                  <th class="pms-py-2-5 pms-px-3 text-end">Total Bill</th>
                  <th class="pms-py-2-5 pms-px-3 text-end">Balance Due</th>
                  <th class="pms-py-2-5 pms-px-3 text-center">Status</th>
                  <th class="pms-py-2-5 pms-px-3 text-center">Action</th>
                </tr>
              </thead>
              <tbody class="pms-divide-y pms-divide-slate-100">
                @forelse($foUnsettledList as $idx => $fu)
                  <tr class="pms-hover-bg-rose-50-30">
                    <td class="pms-py-2-5 pms-px-3 text-center font-monospace pms-text-slate-400">{{ $idx + 1 }}</td>
                    <td class="pms-py-2-5 pms-px-3 font-monospace fw-bold pms-text-indigo-700 text-nowrap">{{ $fu['booking_number'] }}</td>
                    <td class="pms-py-2-5 pms-px-3 fw-bold pms-text-slate-900">{{ $fu['guest_name'] }}</td>
                    <td class="pms-py-2-5 pms-px-3 text-center font-monospace fw-bold pms-text-indigo-700 text-nowrap">{{ $fu['room_number'] }}</td>
                    <td class="pms-py-2-5 pms-px-3 text-end font-monospace fw-bold pms-text-slate-900 text-nowrap">₹ {{ number_format($fu['total_bill'], 2) }}</td>
                    <td class="pms-py-2-5 pms-px-3 text-end font-monospace fw-bolder pms-text-rose-600 text-nowrap">₹ {{ number_format($fu['remaining_amount'], 2) }}</td>
                    <td class="pms-py-2-5 pms-px-3 text-center text-nowrap">
                      <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200">Unsettled</span>
                    </td>
                    <td class="pms-py-2-5 pms-px-3 text-center text-nowrap">
                      <a href="{{ route('frontoffice.folio.view', $fu['id']) }}"
                         class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-2 pms-bg-slate-900 pms-hover-bg-indigo-700 text-white pms-text-11px fw-bold pms-transition-colors text-decoration-none"
                         title="Open Settlement Folio View">
                        <i class="fa-solid fa-eye pms-text-10px"></i> View
                      </a>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="8" class="py-4 text-center pms-text-slate-400">No unsettled Front Office bookings in this period.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

        <!-- 5B. POS Unsettled -->
        <div class="rounded-3 border pms-border-slate-200 overflow-hidden">
          <div class="px-3 pms-py-3 pms-bg-cyan-50-70 border-bottom pms-border-cyan-200-70 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
              <i class="fa-solid fa-utensils pms-text-cyan-600 pms-text-xs"></i>
              <h4 class="pms-text-xs fw-bold pms-text-slate-900">2. POS — Unsettled / Pending Food Orders ({{ count($posUnsettledList) }})</h4>
            </div>
            <span class="pms-text-xs fw-bolder font-monospace pms-text-rose-600">Pending: ₹ {{ number_format($unsettledPosDueAmt, 2) }}</span>
          </div>
          <div class="overflow-x-auto">
            <table class="w-100 text-start pms-border-collapse pms-text-xs">
              <thead>
                <tr class="pms-bg-slate-50 border-bottom pms-border-slate-200 pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider">
                  <th class="pms-py-2-5 pms-px-3 text-center pms-w-10">SL</th>
                  <th class="pms-py-2-5 pms-px-3">Order #</th>
                  <th class="pms-py-2-5 pms-px-3">Group</th>
                  <th class="pms-py-2-5 pms-px-3">Type</th>
                  <th class="pms-py-2-5 pms-px-3">Guest</th>
                  <th class="pms-py-2-5 pms-px-3">Payment Mode</th>
                  <th class="pms-py-2-5 pms-px-3 text-end">Due Amount</th>
                  <th class="pms-py-2-5 pms-px-3 text-center">Status</th>
                  <th class="pms-py-2-5 pms-px-3 text-center">Action</th>
                </tr>
              </thead>
              <tbody class="pms-divide-y pms-divide-slate-100">
                @forelse($posUnsettledList as $idx => $pu)
                  <tr class="pms-hover-bg-rose-50-30">
                    <td class="pms-py-2-5 pms-px-3 text-center font-monospace pms-text-slate-400">{{ $idx + 1 }}</td>
                    <td class="pms-py-2-5 pms-px-3 font-monospace fw-bold pms-text-cyan-700 text-nowrap">{{ $pu['order_number'] }}</td>
                    <td class="pms-py-2-5 pms-px-3 text-nowrap">
                      <span class="px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold {{ ($pu['pos_category'] ?? 'RF') === 'RMF' ? 'pms-bg-cyan-50 pms-text-cyan-700 border pms-border-cyan-200' : 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200' }}">{{ $pu['pos_category'] ?? 'RF' }}</span>
                    </td>
                    <td class="pms-py-2-5 pms-px-3 fw-semibold pms-text-slate-700 text-nowrap">{{ $pu['order_type'] }}</td>
                    <td class="pms-py-2-5 pms-px-3 fw-semibold pms-text-slate-900">{{ $pu['customer_name'] }}</td>
                    <td class="pms-py-2-5 pms-px-3 text-nowrap">
                      <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-text-10-5px fw-bold pms-bg-amber-50 pms-text-amber-800 border pms-border-amber-200-80">{{ $pu['payment_mode'] ?? ($pu['billing_type'] ?? '-') }}</span>
                    </td>
                    <td class="pms-py-2-5 pms-px-3 text-end font-monospace fw-bolder pms-text-rose-600 text-nowrap">₹ {{ number_format($pu['total_amount'], 2) }}</td>
                    <td class="pms-py-2-5 pms-px-3 text-center text-nowrap">
                      <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200">Unsettled</span>
                    </td>
                    <td class="pms-py-2-5 pms-px-3 text-center text-nowrap">
                      <button type="button"
                              data-item-b64="{{ base64_encode(json_encode($pu)) }}"
                              onclick="openAccDetailModalFromBtn('pos', this)"
                              class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-2 pms-bg-slate-900 pms-hover-bg-cyan-700 text-white pms-text-11px fw-bold pms-transition-colors pms-cursor-pointer">
                        <i class="fa-solid fa-eye pms-text-10px"></i> View
                      </button>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="9" class="py-4 text-center pms-text-slate-400">No unsettled POS orders in this period.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 6: COMPANY SETTLED ONLY -->
    <div id="tab-company-settled" class="acc-tab-pane d-none">
      <div class="px-4 py-3 pms-bg-teal-50-70 border-bottom pms-border-teal-200-80 d-flex flex-wrap align-items-center justify-content-between pms-gap-3">
        <div>
          <h3 class="pms-text-xs fw-bold pms-text-teal-900 d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-building-circle-check pms-text-teal-600"></i> Company Settled Folios Only
          </h3>
          <p class="pms-text-11px pms-text-teal-700 fw-medium pms-mt-0-5">Fully cleared Corporate / Company guest folios (no unsettled company bills mixed)</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <div class="position-relative">
            <i class="fa-solid fa-magnifying-glass position-absolute pms-left-2-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-11px"></i>
            <input type="text" id="company-settled-search" value="{{ $companyFilter }}"
                   oninput="filterCompanyTabTable('settled')"
                   placeholder="Search company, guest, booking..."
                   class="pms-h-8 pms-pl-7 pms-pr-3 pms-w-48 pms-sm-w-56 pms-text-11px fw-medium rounded-2 border pms-border-teal-200 bg-white pms-focus-outline-none pms-focus-border-teal-500">
          </div>
          <select id="company-settled-select" onchange="filterCompanyTabTable('settled')"
                  class="pms-h-8 pms-px-2-5 pms-text-11px fw-bold rounded-2 border pms-border-teal-200 bg-white pms-text-slate-700 pms-focus-outline-none pms-focus-border-teal-500 pms-max-w-180px">
            <option value="">All Companies</option>
            @foreach($companyFilterOptions as $cOpt)
              <option value="{{ $cOpt }}" {{ strcasecmp((string)$companyFilter, (string)$cOpt) === 0 ? 'selected' : '' }}>{{ $cOpt }}</option>
            @endforeach
          </select>
          <span id="company-settled-summary-badge" class="pms-px-2-5 py-1 rounded-2 pms-text-xs fw-bold font-monospace bg-white pms-text-teal-800 border pms-border-teal-200">
            {{ count($companySettledList) }} Settled &bull; ₹ {{ number_format($companySettledTotalAmt, 2) }}
          </span>
          <a id="company-settled-export-btn"
             data-base-url="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'company_settled'])) }}"
             href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'company_settled'])) }}"
             class="d-inline-flex align-items-center pms-gap-1-5 pms-h-8 pms-px-3 pms-text-11px fw-bold pms-text-emerald-800 bg-white pms-hover-bg-emerald-50 border pms-border-emerald-200 rounded-2 pms-transition-all shadow-sm">
            <i class="fa-solid fa-file-excel pms-text-emerald-600"></i> Export Company Settled
          </a>
        </div>
      </div>

      <div class="overflow-x-auto pms-p-3 pms-sm-p-4">
        <table class="w-100 text-start pms-border-collapse pms-text-xs border pms-border-slate-200 acc-bordered-table">
          <thead>
            <tr class="pms-bg-slate-100-80 pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider">
              <th class="pms-py-2-5 px-2 border pms-border-slate-200 text-center pms-w-9"><input type="checkbox" onchange="toggleAllAccRows(this, '#tab-company-settled')" class="pms-accent-teal-600 pms-cursor-pointer"></th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-center pms-w-10">SL</th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200">Company Name</th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200">Booking #</th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200">Guest</th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200">Room</th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-end">Total Bill</th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-end">Paid</th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-center">Status</th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-center">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($companySettledList as $idx => $cs)
              <tr class="pms-hover-bg-teal-50-30 company-settled-row"
                  data-company="{{ strtolower((string)($cs['company_name'] ?? '')) }}"
                  data-guest="{{ strtolower((string)($cs['guest_name'] ?? '')) }}"
                  data-booking="{{ strtolower((string)($cs['booking_number'] ?? '')) }}"
                  data-room="{{ strtolower((string)($cs['room_number'] ?? '')) }}"
                  data-amount="{{ (float)($cs['paid_amount'] ?? 0) }}">
                <td class="pms-py-2-5 px-2 border pms-border-slate-200 text-center"><input type="checkbox" class="acc-row-chk pms-accent-teal-600 pms-cursor-pointer" data-bill-b64="{{ base64_encode(json_encode($cs)) }}" onchange="updateCompanyBillButtonState()"></td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-center font-monospace pms-text-slate-500 company-row-sl">{{ $idx + 1 }}</td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 fw-bold pms-text-amber-800 text-nowrap">{{ $cs['company_name'] }}</td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 font-monospace fw-bold pms-text-indigo-700 text-nowrap">{{ $cs['booking_number'] }}</td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 fw-semibold pms-text-slate-800">{{ $cs['guest_name'] }}</td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 font-monospace pms-text-slate-600 text-nowrap">{{ $cs['room_number'] }}</td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-end font-monospace fw-bold pms-text-slate-900 text-nowrap">₹ {{ number_format($cs['total_bill'], 2) }}</td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-end font-monospace fw-bolder pms-text-emerald-700 text-nowrap">₹ {{ number_format($cs['paid_amount'], 2) }}</td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-center text-nowrap">
                  <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">Settled</span>
                </td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-center text-nowrap">
                  <a href="{{ route('frontoffice.folio.view', $cs['id']) }}"
                     class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-2 pms-bg-slate-900 pms-hover-bg-indigo-700 text-white pms-text-11px fw-bold pms-transition-colors text-decoration-none"
                     title="Open Settlement Folio View">
                    <i class="fa-solid fa-eye pms-text-10px"></i> View
                  </a>
                </td>
              </tr>
            @empty
              <tr><td colspan="9" class="pms-py-10 text-center pms-text-slate-400">No settled company records found for this period.</td></tr>
            @endforelse
            <tr id="company-settled-empty-filter" class="d-none"><td colspan="9" class="pms-py-8 text-center pms-text-slate-400 fw-medium">No matching company settled records found.</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- TAB 7: COMPANY UNSETTLED ONLY -->
    <div id="tab-company-unsettled" class="acc-tab-pane d-none">
      <div class="px-4 py-3 pms-bg-amber-50-70 border-bottom pms-border-amber-200-80 d-flex flex-wrap align-items-center justify-content-between pms-gap-3">
        <div>
          <h3 class="pms-text-xs fw-bold pms-text-amber-900 d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-building-circle-exclamation pms-text-amber-600"></i> Company Unsettled Folios Only
          </h3>
          <p class="pms-text-11px pms-text-amber-800 fw-medium pms-mt-0-5">Pending Corporate / Company dues (no settled company bills mixed)</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <div class="position-relative">
            <i class="fa-solid fa-magnifying-glass position-absolute pms-left-2-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-11px"></i>
            <input type="text" id="company-unsettled-search" value="{{ $companyFilter }}"
                   oninput="filterCompanyTabTable('unsettled')"
                   placeholder="Search company, guest, booking..."
                   class="pms-h-8 pms-pl-7 pms-pr-3 pms-w-48 pms-sm-w-56 pms-text-11px fw-medium rounded-2 border pms-border-amber-200 bg-white pms-focus-outline-none pms-focus-border-amber-500">
          </div>
          <select id="company-unsettled-select" onchange="filterCompanyTabTable('unsettled')"
                  class="pms-h-8 pms-px-2-5 pms-text-11px fw-bold rounded-2 border pms-border-amber-200 bg-white pms-text-slate-700 pms-focus-outline-none pms-focus-border-amber-500 pms-max-w-180px">
            <option value="">All Companies</option>
            @foreach($companyFilterOptions as $cOpt)
              <option value="{{ $cOpt }}" {{ strcasecmp((string)$companyFilter, (string)$cOpt) === 0 ? 'selected' : '' }}>{{ $cOpt }}</option>
            @endforeach
          </select>
          <span id="company-unsettled-summary-badge" class="pms-px-2-5 py-1 rounded-2 pms-text-xs fw-bold font-monospace bg-white pms-text-rose-700 border pms-border-rose-200">
            {{ count($companyUnsettledList) }} Unsettled &bull; Due: ₹ {{ number_format($companyUnsettledDueAmt, 2) }}
          </span>
          <a id="company-unsettled-export-btn"
             data-base-url="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'company_unsettled'])) }}"
             href="{{ route('accounts.export', array_merge(request()->query(), ['scope' => 'company_unsettled'])) }}"
             class="d-inline-flex align-items-center pms-gap-1-5 pms-h-8 pms-px-3 pms-text-11px fw-bold pms-text-emerald-800 bg-white pms-hover-bg-emerald-50 border pms-border-emerald-200 rounded-2 pms-transition-all shadow-sm">
            <i class="fa-solid fa-file-excel pms-text-emerald-600"></i> Export Company Unsettled
          </a>
        </div>
      </div>

      <div class="overflow-x-auto pms-p-3 pms-sm-p-4">
        <table class="w-100 text-start pms-border-collapse pms-text-xs border pms-border-slate-200 acc-bordered-table">
          <thead>
            <tr class="pms-bg-slate-100-80 pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider">
              <th class="pms-py-2-5 px-2 border pms-border-slate-200 text-center pms-w-9"><input type="checkbox" onchange="toggleAllAccRows(this, '#tab-company-unsettled')" class="pms-accent-amber-600 pms-cursor-pointer"></th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-center pms-w-10">SL</th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200">Company Name</th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200">Booking #</th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200">Guest</th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200">Room</th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-end">Total Bill</th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-end">Balance Due</th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-center">Status</th>
              <th class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-center">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($companyUnsettledList as $idx => $cu)
              <tr class="pms-hover-bg-rose-50-30 company-unsettled-row"
                  data-company="{{ strtolower((string)($cu['company_name'] ?? '')) }}"
                  data-guest="{{ strtolower((string)($cu['guest_name'] ?? '')) }}"
                  data-booking="{{ strtolower((string)($cu['booking_number'] ?? '')) }}"
                  data-room="{{ strtolower((string)($cu['room_number'] ?? '')) }}"
                  data-amount="{{ (float)($cu['remaining_amount'] ?? 0) }}">
                <td class="pms-py-2-5 px-2 border pms-border-slate-200 text-center"><input type="checkbox" class="acc-row-chk pms-accent-amber-600 pms-cursor-pointer" data-bill-b64="{{ base64_encode(json_encode($cu)) }}" onchange="updateCompanyBillButtonState()"></td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-center font-monospace pms-text-slate-500 company-row-sl">{{ $idx + 1 }}</td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 fw-bold pms-text-amber-800 text-nowrap">{{ $cu['company_name'] }}</td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 font-monospace fw-bold pms-text-indigo-700 text-nowrap">{{ $cu['booking_number'] }}</td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 fw-semibold pms-text-slate-800">{{ $cu['guest_name'] }}</td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 font-monospace pms-text-slate-600 text-nowrap">{{ $cu['room_number'] }}</td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-end font-monospace fw-bold pms-text-slate-900 text-nowrap">₹ {{ number_format($cu['total_bill'], 2) }}</td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-end font-monospace fw-bolder pms-text-rose-600 text-nowrap">₹ {{ number_format($cu['remaining_amount'], 2) }}</td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-center text-nowrap">
                  <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200">Unsettled</span>
                </td>
                <td class="pms-py-2-5 pms-px-3 border pms-border-slate-200 text-center text-nowrap">
                  <a href="{{ route('frontoffice.folio.view', $cu['id']) }}"
                     class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-2 pms-bg-slate-900 pms-hover-bg-indigo-700 text-white pms-text-11px fw-bold pms-transition-colors text-decoration-none"
                     title="Open Settlement Folio View">
                    <i class="fa-solid fa-eye pms-text-10px"></i> View
                  </a>
                </td>
              </tr>
            @empty
              <tr><td colspan="9" class="pms-py-10 text-center pms-text-slate-400">No unsettled company records found for this period.</td></tr>
            @endforelse
            <tr id="company-unsettled-empty-filter" class="d-none"><td colspan="9" class="pms-py-8 text-center pms-text-slate-400 fw-medium">No matching company unsettled records found.</td></tr>
          </tbody>
        </table>
      </div>
    </div>

  </div>

  </div>
</main>
<!-- PRINTABLE CONTAINER (Only visible during print) -->
<div id="printable-accounts-area" class="d-none d-print-block">
  <div class="p-4 pms-text-black pms-font-sans">
    <div class="d-flex justify-content-between pms-border-b-2 pms-border-black pms-pb-3 mb-3">
      <div>
        <h1 class="pms-text-lg fw-bold">HOTEL SAGAR SONNET</h1>
        <div class="pms-text-xs mt-1">Comprehensive Accounts &amp; Financial Master Statement</div>
        <div class="pms-text-10px pms-text-gray-600">Station Road, Luxury Wing PMS Reconciliation</div>
      </div>
      <div class="text-end pms-text-xs">
        <div><strong>Accounting Period:</strong> {{ $filterLabel }}</div>
        <div>Generated: {{ now()->format('d M Y, h:i A') }}</div>
        <div>Audited Cashier / System Administrator</div>
      </div>
    </div>

    <!-- 4 Print Summary Boxes -->
    <div class="bs-grid pms-grid-cols-4 pms-gap-3 mb-3">
      <div class="border pms-border-black p-2 text-center">
        <div class="pms-text-9px fw-bold text-uppercase">Total Inflow Collected</div>
        <div class="pms-text-sm fw-bold mt-1">₹ {{ number_format($totalRealizedCollections, 2) }}</div>
      </div>
      <div class="border pms-border-black p-2 text-center">
        <div class="pms-text-9px fw-bold text-uppercase">Gross Billings Incurred</div>
        <div class="pms-text-sm fw-bold mt-1">₹ {{ number_format($totalGrossRevenue, 2) }}</div>
      </div>
      <div class="border pms-border-black p-2 text-center">
        <div class="pms-text-9px fw-bold text-uppercase">Store Procurement Cost</div>
        <div class="pms-text-sm fw-bold mt-1">₹ {{ number_format($storeTotalPurchases, 2) }}</div>
      </div>
      <div class="border pms-border-black p-2 text-center">
        <div class="pms-text-9px fw-bold text-uppercase">Net Operating Position</div>
        <div class="pms-text-sm fw-bold mt-1">₹ {{ number_format($netOperatingPosition, 2) }}</div>
      </div>
    </div>

    <!-- Print Tables Summary -->
    <h3 class="pms-text-xs fw-bold text-uppercase border-bottom pms-border-black pb-1 mb-2">Department Highlights</h3>
    <table class="w-100 pms-border-collapse pms-text-10px mb-3">
      <thead>
        <tr class="border-bottom pms-border-black pms-bg-gray-100 fw-bold">
          <th class="pms-p-1-5 text-start">Department</th>
          <th class="pms-p-1-5 text-end">Transactions</th>
          <th class="pms-p-1-5 text-end">Total Gross</th>
          <th class="pms-p-1-5 text-end">Direct Paid</th>
          <th class="pms-p-1-5 text-end">Balance / Pending</th>
        </tr>
      </thead>
      <tbody>
        <tr class="border-bottom pms-border-gray-200">
          <td class="pms-p-1-5 fw-bold">Front Office Accommodations</td>
          <td class="pms-p-1-5 text-end">{{ count($foBookingsLedger) }} Bookings</td>
          <td class="pms-p-1-5 text-end">₹ {{ number_format($foTotalGrossBill, 2) }}</td>
          <td class="pms-p-1-5 text-end">₹ {{ number_format($foTotalPaidOverall, 2) }}</td>
          <td class="pms-p-1-5 text-end">₹ {{ number_format($foTotalReceivables, 2) }}</td>
        </tr>
        <tr class="border-bottom pms-border-gray-200">
          <td class="pms-p-1-5 fw-bold">POS Restaurant &amp; Takeaway (/RF)</td>
          <td class="pms-p-1-5 text-end">{{ count($posRfOrdersList) }} Orders</td>
          <td class="pms-p-1-5 text-end">₹ {{ number_format($posRfGrossSales, 2) }}</td>
          <td class="pms-p-1-5 text-end">₹ {{ number_format($posRfDirectSales, 2) }}</td>
          <td class="pms-p-1-5 text-end">₹ {{ number_format($posRfFolioCharged, 2) }} (Folio)</td>
        </tr>
        <tr class="border-bottom pms-border-gray-200">
          <td class="pms-p-1-5 fw-bold">POS Room Service / Dining (/RMF)</td>
          <td class="pms-p-1-5 text-end">{{ count($posRmfOrdersList) }} Orders</td>
          <td class="pms-p-1-5 text-end">₹ {{ number_format($posRmfGrossSales, 2) }}</td>
          <td class="pms-p-1-5 text-end">₹ {{ number_format($posRmfDirectSales, 2) }}</td>
          <td class="pms-p-1-5 text-end">₹ {{ number_format($posRmfFolioCharged, 2) }} (Folio)</td>
        </tr>
        <tr class="border-bottom pms-border-gray-200">
          <td class="pms-p-1-5 fw-bold">Kitchen Store Procurements (Expense)</td>
          <td class="pms-p-1-5 text-end">{{ $storeInwardCount }} Shipments</td>
          <td class="pms-p-1-5 text-end">&minus; ₹ {{ number_format($storeTotalPurchases, 2) }}</td>
          <td class="pms-p-1-5 text-end">&minus; ₹ {{ number_format($storeTotalPurchases, 2) }}</td>
          <td class="pms-p-1-5 text-end">0.00</td>
        </tr>
      </tbody>
    </table>

    <div class="pms-text-9px pms-text-gray-500 text-center mt-4 pt-2 border-top pms-border-gray-200">
      Hotel Sagar Sonnet Accounting Management System &bull; Automatically Reconciled PMS Financial Audit Trail
    </div>
  </div>
</div>

<!-- Accounts Detail Modal (View Full Details) -->
<div id="acc-detail-modal" class="position-fixed pms-inset-0 pms-z-50 d-none pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center pms-p-3 pms-sm-p-4" onclick="if(event.target===this) closeAccDetailModal()">
  <div class="bg-white rounded-4 shadow-lg border pms-border-slate-200 w-100 pms-max-w-2xl pms-max-h-90vh d-flex flex-column overflow-hidden">
    <div class="pms-px-5 pms-py-3-5 pms-bg-slate-50 border-bottom pms-border-slate-200 d-flex align-items-center justify-content-between pms-gap-3">
      <div>
        <h3 id="acc-mdl-title" class="pms-text-sm fw-bold pms-text-slate-900 m-0">Record Details</h3>
        <p id="acc-mdl-sub" class="pms-text-11px pms-text-slate-500 m-0 pms-mt-0-5"></p>
      </div>
      <button type="button" onclick="closeAccDetailModal()" class="pms-w-8 pms-h-8 rounded-2 bg-white border pms-border-slate-200 pms-hover-bg-slate-100 pms-text-slate-600 d-flex align-items-center justify-content-center pms-text-base pms-cursor-pointer">&times;</button>
    </div>
    <div id="acc-mdl-body" class="p-3 pms-sm-p-5 overflow-y-auto pms-space-y-4 pms-text-xs"></div>
    <div class="pms-px-5 pms-py-3 pms-bg-slate-50 border-top pms-border-slate-200 d-flex align-items-center justify-content-end gap-2">
      <a id="acc-mdl-folio-link" href="#" class="d-none d-inline-flex align-items-center pms-gap-1-5 pms-px-3-5 pms-py-1-5 rounded-2 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold text-decoration-none">
        <i class="fa-solid fa-file-invoice"></i> Open Full Folio
      </a>
      <button type="button" onclick="closeAccDetailModal()" class="pms-px-3-5 pms-py-1-5 rounded-2 pms-bg-slate-200 pms-hover-bg-slate-300 pms-text-slate-800 pms-text-xs fw-bold pms-cursor-pointer">Close</button>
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

      tr.classList.toggle('d-none', !show);
      if (show) {
        visibleCount++;
        visibleTotal += Number(tr.dataset.amount || 0);
        const slCell = tr.querySelector('.company-row-sl');
        if (slCell) slCell.textContent = visibleCount;
      }
    });

    if (emptyEl) {
      emptyEl.classList.toggle('d-none', rows.length === 0 || visibleCount > 0);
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
      b.className = 'acc-pos-subbtn pms-px-2-5 py-1 rounded-2 pms-text-11px fw-semibold pms-text-slate-600 pms-hover-bg-slate-100 pms-cursor-pointer pms-transition-colors';
    });
    if (btn) {
      btn.className = 'acc-pos-subbtn pms-px-2-5 py-1 rounded-2 pms-text-11px fw-bold pms-bg-slate-900 text-white pms-cursor-pointer pms-transition-colors';
    }
    const rfEl = document.getElementById('acc-pos-section-rf');
    const rmfEl = document.getElementById('acc-pos-section-rmf');
    if (rfEl) rfEl.classList.toggle('d-none', group === 'rmf');
    if (rmfEl) rmfEl.classList.toggle('d-none', group === 'rf');
  }

  function switchAccTab(tabId, btn) {
    document.querySelectorAll('.acc-tab-btn').forEach(b => {
      b.className = 'acc-tab-btn d-inline-flex align-items-center gap-2 pms-px-3 py-2 rounded-3 pms-text-xs fw-semibold pms-text-slate-600 bg-white border pms-border-slate-200-80 pms-hover-bg-slate-50 pms-transition-all pms-cursor-pointer text-nowrap shadow-sm';
    });
    document.querySelectorAll('.acc-tab-pane').forEach(p => p.classList.add('d-none'));

    if (btn) {
      btn.className = 'acc-tab-btn d-inline-flex align-items-center gap-2 pms-px-3 py-2 rounded-3 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer text-nowrap pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80 shadow-sm';
    }
    const pane = document.getElementById(tabId);
    if (pane) pane.classList.remove('d-none');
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
          <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 py-1 rounded-2 pms-bg-slate-100 pms-text-slate-700">
            <span class="pms-w-2-5 pms-h-2-5 rounded-1 d-inline-block" style="background:${s.color || '#4f46e5'}"></span>
            <span>${accEsc(s.name)}: <strong class="font-monospace">${accInr(sum)}</strong></span>
          </span>
        `;
      }).join('');
    }

    if (months.length === 0 || series.length === 0) {
      container.innerHTML = '<div class="pms-text-xs pms-text-slate-400 fw-semibold py-5 text-center">No monthly chart data available for this selection.</div>';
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
        <div class="position-absolute start-0 end-0 d-flex align-items-center pe-none" style="top:${topPx}px;">
          <span class="pms-w-12 pe-2 text-end pms-text-10px font-monospace pms-text-slate-400 flex-shrink-0 pms-neg-translate-y-1-2">${t.label}</span>
          <div class="pms-flex-1 border-top pms-border-slate-200-80"></div>
        </div>
      `;
    }).join('');

    const colsHtml = months.map((mLabel, mIdx) => {
      const barsHtml = series.map(s => {
        const val = Number((s.data && s.data[mIdx]) || 0);
        const barH = val > 0 ? Math.max(4, Math.round((val / maxVal) * chartHeight)) : 2;
        const opacityClass = val > 0 ? 'opacity-100' : 'opacity-25';
        return `
          <div class="position-relative d-flex flex-column align-items-center justify-content-end h-100 group/bar">
            <div class="d-none group position-absolute pms-neg-top-7 pms-left-1-2 pms-neg-translate-x-1-2 pms-z-20 px-2 pms-py-0-5 rounded-1 pms-bg-slate-900 text-white pms-text-10px font-monospace fw-bold text-nowrap shadow pe-none">
              ${accEsc(mLabel)} • ${accEsc(s.name)}: ${accInr(val)}
            </div>
            <div class="pms-w-3 pms-sm-w-4 pms-rounded-t-sm pms-transition-all pms-duration-200 pms-hover-brightness-110 ${opacityClass}"
                 style="height:${barH}px; background:${s.color || '#4f46e5'};"
                 title="${accEsc(mLabel)} — ${accEsc(s.name)}: ${accInr(val)}"></div>
          </div>
        `;
      }).join('');

      return `
        <div class="pms-flex-1 pms-min-w-54px d-flex flex-column align-items-center">
          <div class="w-100 d-flex align-items-end justify-content-center gap-1" style="height:${chartHeight}px;">
            ${barsHtml}
          </div>
          <div class="mt-2 pms-text-10px pms-sm-text-11px fw-bold pms-text-slate-600 text-nowrap">${accEsc(mLabel)}</div>
        </div>
      `;
    }).join('');

    container.innerHTML = `
      <div class="pms-min-w-680px w-100 pt-3 pb-1">
        <div class="position-relative" style="height:${chartHeight + 28}px;">
          ${gridHtml}
          <div class="position-relative pms-z-10 d-flex align-items-start ps-5 pe-2" style="height:${chartHeight + 28}px;">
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
      if (tr && tr.classList.contains('d-none')) return;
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

    if (folioLink) folioLink.classList.add('d-none');

    if (type === 'fo') {
      titleEl.textContent = `${item.booking_number || 'Booking'} — ${item.guest_name || 'Guest'}`;
      subEl.textContent = `Folio: ${item.folio_number || '-'} • Room: ${item.room_number || '-'} (${item.category || '-'})`;
      if (folioLink && item.id) {
        folioLink.href = `{{ url('front-office/folio') }}/${item.id}/view`;
        folioLink.classList.remove('d-none');
      }

      const extras = (item.extra_orders_detailed || []).map(e => `
        <div class="d-flex align-items-center justify-content-between gap-2 p-2 rounded-2 pms-bg-slate-50 border pms-border-slate-200">
          <div>
            <div class="fw-bold pms-text-slate-800">${accEsc(e.order_number)} <span class="pms-text-10px pms-text-slate-400">(${accEsc(e.date_short)})</span></div>
            <div class="pms-text-11px pms-text-slate-600">${accEsc(e.items_summary || '-')}</div>
          </div>
          <div class="text-end flex-shrink-0">
            <div class="font-monospace fw-bold pms-text-slate-900">${accInr(e.total_amount)}</div>
            <div class="pms-text-10px fw-bold ${e.is_paid ? 'pms-text-emerald-600' : 'pms-text-amber-600'}">${accEsc(e.payment_status || (e.is_paid ? 'Paid' : 'Folio'))}</div>
          </div>
        </div>
      `).join('') || '<div class="pms-text-slate-400 text-center py-2">No extra services or food orders.</div>';

      bodyEl.innerHTML = `
        <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-gap-3 pms-bg-slate-50 pms-p-3 rounded-3 border pms-border-slate-200">
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Mobile</span><strong class="font-monospace">${accEsc(item.mobile)}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Check-In</span><strong>${accEsc(item.checkin_date)}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Check-Out</span><strong>${accEsc(item.checkout_date)}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Company</span><strong>${accEsc(item.company_name || '-')}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Payment Mode</span><strong>${accEsc(item.payment_mode || '-')}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Room Tariff</span><strong class="font-monospace">${accInr(item.room_charges)}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Extra / Food</span><strong class="font-monospace pms-text-amber-700">${accInr(item.extra_charged)}</strong></div>
        </div>
        <div class="bs-grid pms-grid-cols-3 gap-2 text-center">
          <div class="pms-p-2-5 rounded-3 pms-bg-indigo-50 border pms-border-indigo-200"><div class="pms-text-10px fw-bold pms-text-indigo-600 text-uppercase">Total Bill</div><div class="font-monospace fw-bolder pms-text-indigo-900 pms-text-sm">${accInr(item.total_bill)}</div></div>
          <div class="pms-p-2-5 rounded-3 pms-bg-emerald-50 border pms-border-emerald-200"><div class="pms-text-10px fw-bold pms-text-emerald-600 text-uppercase">Paid</div><div class="font-monospace fw-bolder pms-text-emerald-900 pms-text-sm">${accInr(item.paid_amount)}</div></div>
          <div class="pms-p-2-5 rounded-3 pms-bg-rose-50 border pms-border-rose-200"><div class="pms-text-10px fw-bold pms-text-rose-600 text-uppercase">Balance Due</div><div class="font-monospace fw-bolder pms-text-rose-700 pms-text-sm">${accInr(item.remaining_amount)}</div></div>
        </div>
        <div>
          <div class="pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-mb-1-5">Extra / Food Orders (${(item.extra_orders_detailed || []).length})</div>
          <div class="pms-space-y-1-5">${extras}</div>
        </div>
      `;
    } else if (type === 'pos') {
      titleEl.textContent = `POS Order ${item.order_number || ''}`;
      subEl.textContent = `${item.order_type || '-'} • ${item.created_at || '-'}`;
      const cgst = Math.round((Number(item.tax_amount || 0) / 2) * 100) / 100;
      const sgst = cgst;
      bodyEl.innerHTML = `
        <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-gap-3 pms-bg-slate-50 pms-p-3 rounded-3 border pms-border-slate-200">
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Guest</span><strong>${accEsc(item.customer_name)}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Phone</span><strong class="font-monospace">${accEsc(item.customer_phone)}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Table / Room</span><strong class="font-monospace">${accEsc(item.table_number !== '-' ? item.table_number : item.room_number)}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Billing Mode</span><strong>${accEsc(item.billing_type)}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Payment Mode</span><strong>${accEsc(item.payment_mode || item.billing_type)}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Payment Status</span><strong>${accEsc(item.payment_status)}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Plates</span><strong>${accEsc(item.total_plates)}</strong></div>
        </div>
        <div class="pms-p-3 rounded-3 border pms-border-slate-200 bg-white">
          <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase mb-1">Ordered Items</div>
          <div class="fw-semibold pms-text-slate-800">${accEsc(item.items_summary || '-')}</div>
          ${item.special_instructions ? `<div class="pms-text-11px pms-text-emerald-700 pms-mt-1-5 fw-medium">${accEsc(item.special_instructions)}</div>` : ''}
        </div>
        <div class="bs-grid pms-grid-cols-3 gap-2 text-center">
          <div class="pms-p-2-5 rounded-3 pms-bg-slate-50 border pms-border-slate-200"><div class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase">Subtotal</div><div class="font-monospace fw-bold pms-text-slate-900">${accInr(item.subtotal)}</div></div>
          <div class="pms-p-2-5 rounded-3 pms-bg-slate-50 border pms-border-slate-200"><div class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase">CGST + SGST</div><div class="font-monospace fw-bold pms-text-slate-700">${accInr(cgst)} + ${accInr(sgst)}</div></div>
          <div class="pms-p-2-5 rounded-3 pms-bg-cyan-50 border pms-border-cyan-200"><div class="pms-text-10px fw-bold pms-text-cyan-700 text-uppercase">Total Bill</div><div class="font-monospace fw-bolder pms-text-cyan-900">${accInr(item.total_amount)}</div></div>
        </div>
      `;
    } else if (type === 'store') {
      titleEl.textContent = `${item.item_name || 'Stock Movement'} (${item.type === 'IN' ? 'INWARD' : 'CONSUMED'})`;
      subEl.textContent = `${item.created_at || '-'} • Ref: ${item.reference_no || '-'}`;
      bodyEl.innerHTML = `
        <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-gap-3 pms-bg-slate-50 pms-p-3 rounded-3 border pms-border-slate-200">
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Category</span><strong>${accEsc(item.category)}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Reference #</span><strong class="font-monospace pms-text-indigo-700">${accEsc(item.reference_no)}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Department</span><strong>${accEsc(item.department)}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Quantity</span><strong class="font-monospace">${item.type === 'IN' ? '+' : '-'}${accEsc(item.quantity)}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Unit Rate</span><strong class="font-monospace">${item.unit_cost ? accInr(item.unit_cost) : '-'}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Total Cost</span><strong class="font-monospace pms-text-rose-600">${item.total_cost ? accInr(item.total_cost) : '-'}</strong></div>
          <div class="pms-col-span-2 pms-sm-col-span-3"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Performed By</span><strong>${accEsc(item.performed_by)}</strong></div>
          <div class="pms-col-span-2 pms-sm-col-span-3"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Remarks</span><div class="pms-text-slate-700 pms-mt-0-5">${accEsc(item.remarks)}</div></div>
        </div>
      `;
    }

    modal.classList.remove('d-none');
  }

  function closeAccDetailModal() {
    const modal = document.getElementById('acc-detail-modal');
    if (modal) modal.classList.add('d-none');
  }
</script>
@endpush
