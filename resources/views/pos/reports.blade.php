@extends('frontoffice.layouts.app')

@section('title', 'POS Sales & Dining Reports - Hotel Sagar Sonnet PMS')

@section('content')
<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 d-flex flex-column gap-3 pms-page-container">

    <!-- 1. Header Card -->
    <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm pms-p-5">
      <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
        <div class="d-flex align-items-center pms-gap-3">
          <div class="pms-w-10 pms-h-10 rounded-4 pms-bg-linear-to-br pms-from-emerald-500 pms-to-teal-700 d-flex align-items-center justify-content-center text-white shadow-sm flex-shrink-0">
            <i class="fa-solid fa-chart-pie pms-text-base"></i>
          </div>
          <div>
            <div class="d-flex align-items-center pms-gap-2-5 flex-wrap">
              <h1 class="pms-text-base fw-bold pms-text-slate-900 pms-tracking-tight">POS Sales &amp; Dining Analytics Report</h1>
              <span class="pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">
                <i class="fa-solid fa-check-circle pms-text-10px me-1"></i> Uniform POS Analytics
              </span>
              @if($dateFilter === 'all')
                <span class="px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-slate-100 pms-text-slate-600 border pms-border-slate-200">
                  <i class="fa-solid fa-calendar-days pms-text-10px me-1"></i> All Time Records
                </span>
              @elseif($dateFilter === 'today')
                <span class="px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-cyan-50 pms-text-cyan-700 border pms-border-cyan-200">
                  <i class="fa-solid fa-clock pms-text-10px me-1"></i> Today's Report
                </span>
              @elseif($dateFilter === 'yesterday')
                <span class="px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200">
                  <i class="fa-solid fa-clock-rotate-left pms-text-10px me-1"></i> Yesterday
                </span>
              @elseif($dateFilter === 'this_week')
                <span class="px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200">
                  <i class="fa-solid fa-calendar-week pms-text-10px me-1"></i> This Week
                </span>
              @elseif($dateFilter === 'this_month')
                <span class="px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-purple-50 pms-text-purple-700 border pms-border-purple-200">
                  <i class="fa-solid fa-calendar pms-text-10px me-1"></i> This Month
                </span>
              @elseif(!empty($startDate) && !empty($endDate))
                <span class="px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-blue-50 pms-text-blue-700 border pms-border-blue-200">
                  <i class="fa-solid fa-calendar-range pms-text-10px me-1"></i> {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}
                </span>
              @endif
            </div>
            <p class="pms-text-xs pms-text-slate-500 fw-medium pms-mt-0-5">
              Comprehensive breakdown of restaurant dining revenue, room service orders, table performances, dish sales, and settlement channels.
            </p>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
          <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 pms-px-3-5 pms-text-xs fw-bold pms-text-emerald-800 pms-bg-emerald-50 pms-hover-bg-emerald-100 border pms-border-emerald-200 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" title="Export current view to Excel">
            <i class="fa-solid fa-file-excel pms-text-emerald-600"></i> Export Excel
          </a>
        </div>
      </div>
    </div>

    <!-- 2. Master Filter Bar (Date Wise All, By Table, By Room, Type, Billing) -->
    <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm p-3 pms-sm-p-5">
      <form method="GET" action="{{ route('pos.reports') }}" id="pos-reports-filter-form" class="d-flex flex-column pms-gap-3-5">
        
        <!-- Row 1: Date Presets & Custom Date Range -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between pms-gap-3 pms-pb-3 border-bottom pms-border-slate-100">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider d-flex align-items-center pms-gap-1-5">
              <i class="fa-solid fa-calendar-day pms-text-indigo-600"></i> Date Filter:
            </span>
            <div class="d-inline-flex align-items-center pms-bg-slate-100 pms-p-0-5 rounded-3 pms-gap-0-5 flex-wrap">
              <button type="button" onclick="setDateFilter('all')" class="pms-px-2-5 py-1 pms-text-xs fw-bold rounded-2 pms-transition-all pms-cursor-pointer {{ $dateFilter === 'all' ? 'bg-white pms-text-indigo-700 shadow-sm' : 'pms-text-slate-600 pms-hover-text-slate-900' }}">All Time</button>
              <button type="button" onclick="setDateFilter('today')" class="pms-px-2-5 py-1 pms-text-xs fw-bold rounded-2 pms-transition-all pms-cursor-pointer {{ $dateFilter === 'today' ? 'bg-white pms-text-indigo-700 shadow-sm' : 'pms-text-slate-600 pms-hover-text-slate-900' }}">Today</button>
              <button type="button" onclick="setDateFilter('yesterday')" class="pms-px-2-5 py-1 pms-text-xs fw-bold rounded-2 pms-transition-all pms-cursor-pointer {{ $dateFilter === 'yesterday' ? 'bg-white pms-text-indigo-700 shadow-sm' : 'pms-text-slate-600 pms-hover-text-slate-900' }}">Yesterday</button>
              <button type="button" onclick="setDateFilter('this_week')" class="pms-px-2-5 py-1 pms-text-xs fw-bold rounded-2 pms-transition-all pms-cursor-pointer {{ $dateFilter === 'this_week' ? 'bg-white pms-text-indigo-700 shadow-sm' : 'pms-text-slate-600 pms-hover-text-slate-900' }}">This Week</button>
              <button type="button" onclick="setDateFilter('this_month')" class="pms-px-2-5 py-1 pms-text-xs fw-bold rounded-2 pms-transition-all pms-cursor-pointer {{ $dateFilter === 'this_month' ? 'bg-white pms-text-indigo-700 shadow-sm' : 'pms-text-slate-600 pms-hover-text-slate-900' }}">This Month</button>
              <button type="button" onclick="setDateFilter('custom')" class="pms-px-2-5 py-1 pms-text-xs fw-bold rounded-2 pms-transition-all pms-cursor-pointer {{ $dateFilter === 'custom' ? 'bg-white pms-text-indigo-700 shadow-sm' : 'pms-text-slate-600 pms-hover-text-slate-900' }}">Custom Range</button>
            </div>
            <input type="hidden" name="date_filter" id="date_filter_input" value="{{ $dateFilter }}">
          </div>

          <!-- Custom Dates Picker (Visible or used when custom) -->
          <div class="d-flex align-items-center gap-2 flex-wrap {{ $dateFilter === 'custom' ? '' : 'd-sm-flex d-none pms-opacity-90' }}" id="custom-date-container">
            <div class="d-flex align-items-center pms-gap-1-5 pms-bg-slate-50 border pms-border-slate-200-90 rounded-3 pms-px-2-5 py-1">
              <span class="pms-text-11px fw-bold pms-text-slate-500 text-uppercase">From:</span>
              <input type="date" name="start_date" id="start_date" value="{{ $startDate }}" class="pms-text-xs fw-semibold pms-text-slate-800 bg-transparent pms-focus-outline-none" onchange="markCustomDate()">
            </div>
            <div class="d-flex align-items-center pms-gap-1-5 pms-bg-slate-50 border pms-border-slate-200-90 rounded-3 pms-px-2-5 py-1">
              <span class="pms-text-11px fw-bold pms-text-slate-500 text-uppercase">To:</span>
              <input type="date" name="end_date" id="end_date" value="{{ $endDate }}" class="pms-text-xs fw-semibold pms-text-slate-800 bg-transparent pms-focus-outline-none" onchange="markCustomDate()">
            </div>
          </div>
        </div>

        <!-- Row 2: Selectable Dropdowns (By Table, By Room, Order Type, Billing Mode, Search) -->
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-md-grid-cols-3 pms-xl-grid-cols-6 pms-gap-2-5">
          
          <!-- By Table Filter -->
          <div>
            <label class="d-block pms-text-11px fw-bold text-uppercase pms-text-slate-500 mb-1">
              <i class="fa-solid fa-chair pms-text-purple-600 me-1"></i> By Table
            </label>
            <select name="table_id" class="w-100 pms-h-9-5 pms-text-xs fw-semibold rounded-3 border pms-border-slate-200 bg-white pms-text-slate-700 pms-px-2-5 pms-focus-outline-none pms-focus-border-indigo-500 shadow-sm">
              <option value="all" {{ $tableId === 'all' || empty($tableId) ? 'selected' : '' }}>-- All Dining Tables --</option>
              @foreach($tablesList as $tbl)
                <option value="{{ $tbl->id }}" {{ (string)$tableId === (string)$tbl->id ? 'selected' : '' }}>
                  {{ $tbl->table_number }} ({{ $tbl->table_name }})
                </option>
              @endforeach
            </select>
          </div>

          <!-- By Room Filter -->
          <div>
            <label class="d-block pms-text-11px fw-bold text-uppercase pms-text-slate-500 mb-1">
              <i class="fa-solid fa-door-open pms-text-indigo-600 me-1"></i> By Room
            </label>
            <select name="room_id" class="w-100 pms-h-9-5 pms-text-xs fw-semibold rounded-3 border pms-border-slate-200 bg-white pms-text-slate-700 pms-px-2-5 pms-focus-outline-none pms-focus-border-indigo-500 shadow-sm">
              <option value="all" {{ $roomId === 'all' || empty($roomId) ? 'selected' : '' }}>-- All Guest Rooms --</option>
              @foreach($roomsList as $rm)
                <option value="{{ $rm->id }}" {{ (string)$roomId === (string)$rm->id ? 'selected' : '' }}>
                  Room {{ $rm->room_number }}
                </option>
              @endforeach
            </select>
          </div>

          <!-- Order Type Filter -->
          <div>
            <label class="d-block pms-text-11px fw-bold text-uppercase pms-text-slate-500 mb-1">
              <i class="fa-solid fa-utensils pms-text-emerald-600 me-1"></i> Order Type
            </label>
            <select name="order_type" class="w-100 pms-h-9-5 pms-text-xs fw-semibold rounded-3 border pms-border-slate-200 bg-white pms-text-slate-700 pms-px-2-5 pms-focus-outline-none pms-focus-border-indigo-500 shadow-sm">
              <option value="all" {{ $orderType === 'all' ? 'selected' : '' }}>All Order Types</option>
              <option value="Room Dining" {{ $orderType === 'Room Dining' ? 'selected' : '' }}>Room Dining</option>
              <option value="Table Dine-in" {{ $orderType === 'Table Dine-in' ? 'selected' : '' }}>Table Dine-in</option>
              <option value="Takeaway" {{ $orderType === 'Takeaway' ? 'selected' : '' }}>Takeaway</option>
            </select>
          </div>

          <!-- Billing Mode Filter -->
          <div>
            <label class="d-block pms-text-11px fw-bold text-uppercase pms-text-slate-500 mb-1">
              <i class="fa-solid fa-credit-card pms-text-blue-600 me-1"></i> Billing Mode
            </label>
            <select name="billing_type" class="w-100 pms-h-9-5 pms-text-xs fw-semibold rounded-3 border pms-border-slate-200 bg-white pms-text-slate-700 pms-px-2-5 pms-focus-outline-none pms-focus-border-indigo-500 shadow-sm">
              <option value="all" {{ $billingType === 'all' ? 'selected' : '' }}>All Billing Modes</option>
              <option value="Charged to Room Folio" {{ $billingType === 'Charged to Room Folio' ? 'selected' : '' }}>Charged to Room Folio</option>
              <option value="Cash Paid" {{ $billingType === 'Cash Paid' ? 'selected' : '' }}>Cash Paid</option>
              <option value="Digital UPI / Card Paid" {{ $billingType === 'Digital UPI / Card Paid' ? 'selected' : '' }}>UPI / Online / Card</option>
              <option value="Pending Settlement" {{ $billingType === 'Pending Settlement' ? 'selected' : '' }}>Pending Settlement</option>
            </select>
          </div>

          <!-- Nature Filter (Bill vs KOT) -->
          <div>
            <label class="d-block pms-text-11px fw-bold text-uppercase pms-text-slate-500 mb-1">
              <i class="fa-solid fa-receipt pms-text-amber-600 me-1"></i> Nature
            </label>
            <select name="nature" class="w-100 pms-h-9-5 pms-text-xs fw-semibold rounded-3 border pms-border-slate-200 bg-white pms-text-slate-700 pms-px-2-5 pms-focus-outline-none pms-focus-border-indigo-500 shadow-sm">
              <option value="all" {{ $nature === 'all' ? 'selected' : '' }}>All (Bills &amp; KOTs)</option>
              <option value="bill" {{ $nature === 'bill' ? 'selected' : '' }}>Final Master Bills Only</option>
              <option value="kot" {{ $nature === 'kot' ? 'selected' : '' }}>Kitchen Tickets (KOT) Only</option>
            </select>
          </div>

          <!-- Search & Submit -->
          <div>
            <label class="d-block pms-text-11px fw-bold text-uppercase pms-text-slate-500 mb-1">
              <i class="fa-solid fa-magnifying-glass pms-text-slate-400 me-1"></i> Search Keyword
            </label>
            <div class="d-flex align-items-center pms-gap-1-5">
              <input type="text" name="search" value="{{ $search }}" placeholder="Order #, guest, item..." class="w-100 pms-h-9-5 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-text-slate-700 pms-px-2-5 pms-focus-outline-none pms-focus-border-indigo-500 shadow-sm">
              <button type="submit" class="pms-h-9-5 pms-px-3-5 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white rounded-3 pms-text-xs fw-bold pms-transition-all shadow-sm flex-shrink-0 pms-cursor-pointer" title="Apply Filters">
                <i class="fa-solid fa-filter"></i>
              </button>
              <a href="{{ route('pos.reports') }}" class="pms-h-9-5 pms-px-2-5 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-600 rounded-3 pms-text-xs fw-bold pms-transition-all d-flex align-items-center justify-content-center flex-shrink-0" title="Reset Filters">
                <i class="fa-solid fa-rotate-left"></i>
              </a>
            </div>
          </div>

        </div>
      </form>
    </div>

    <!-- 3. Minimalistic Clickable KPI Cards -->
    <style>
      .pos-rep-table { border-collapse: collapse; width: 100%; }
      .pos-rep-table th, .pos-rep-table td { border: 1px solid #e2e8f0; }
      .pos-rep-table thead th { background: #f8fafc; color: #475569; }
      .pos-kpi-card { cursor: pointer; transition: all 0.15s ease; }
      .pos-kpi-card.kpi-active { border-color: #0f172a; box-shadow: 0 0 0 2px rgba(15, 23, 42, 0.12); }
    </style>
    <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-2 pms-lg-grid-cols-4 pms-xl-grid-cols-7 pms-gap-3">
      
      <!-- Total Sales -->
      <div onclick="onPosKpiClick('all', 'all', 'bill')"
           class="pos-kpi-card {{ ($orderType === 'all' && $billingType === 'all' && $nature === 'bill') ? 'kpi-active' : '' }} bg-white rounded-3 border pms-border-slate-200 pms-p-3-5 d-flex flex-column justify-content-between pms-hover-border-slate-300"
           title="Click to show Final Bills only">
        <div class="d-flex align-items-center justify-content-between">
          <span class="pms-text-11px fw-bold text-uppercase pms-tracking-wider pms-text-slate-600">Total Sales</span>
          <i class="fa-solid fa-indian-rupee-sign pms-text-emerald-600 pms-text-xs"></i>
        </div>
        <div class="mt-2">
          <div class="pms-text-lg fw-bold font-monospace pms-text-emerald-700">₹ {{ number_format(round($totalRevenue), 0) }}</div>
          <div class="pms-text-11px pms-text-slate-500 pms-mt-0-5">Final Settled Bills</div>
        </div>
      </div>

      <!-- All Bills & KOTs -->
      <div onclick="onPosKpiClick('all', 'all', 'all')"
           class="pos-kpi-card {{ ($orderType === 'all' && $billingType === 'all' && $nature === 'all') ? 'kpi-active' : '' }} bg-white rounded-3 border pms-border-slate-200 pms-p-3-5 d-flex flex-column justify-content-between pms-hover-border-slate-300"
           title="Click to show all Bills &amp; KOTs">
        <div class="d-flex align-items-center justify-content-between">
          <span class="pms-text-11px fw-bold text-uppercase pms-tracking-wider pms-text-slate-600">All Records</span>
          <i class="fa-solid fa-receipt pms-text-slate-500 pms-text-xs"></i>
        </div>
        <div class="mt-2">
          <div class="pms-text-lg fw-bold font-monospace pms-text-slate-900">{{ number_format($totalOrdersCount) }}</div>
          <div class="pms-text-11px pms-text-slate-500 pms-mt-0-5">{{ $masterBillsCount }} Bills • {{ $kotCount }} KOTs</div>
        </div>
      </div>

      <!-- Room Dining Sales -->
      <div onclick="onPosKpiClick('Room Dining', 'all', 'all')"
           class="pos-kpi-card {{ $orderType === 'Room Dining' ? 'kpi-active' : '' }} bg-white rounded-3 border pms-border-slate-200 pms-p-3-5 d-flex flex-column justify-content-between pms-hover-border-slate-300"
           title="Click to filter Room Dining orders">
        <div class="d-flex align-items-center justify-content-between">
          <span class="pms-text-11px fw-bold text-uppercase pms-tracking-wider pms-text-slate-600">Room Dining</span>
          <i class="fa-solid fa-bell-concierge pms-text-indigo-600 pms-text-xs"></i>
        </div>
        <div class="mt-2">
          <div class="pms-text-lg fw-bold font-monospace pms-text-indigo-700">₹ {{ number_format(round($roomDiningRevenue), 0) }}</div>
          <div class="pms-text-11px pms-text-slate-500 pms-mt-0-5">{{ $roomDiningCount }} Room Orders</div>
        </div>
      </div>

      <!-- Table Dine-In Sales -->
      <div onclick="onPosKpiClick('Table Dine-in', 'all', 'all')"
           class="pos-kpi-card {{ $orderType === 'Table Dine-in' ? 'kpi-active' : '' }} bg-white rounded-3 border pms-border-slate-200 pms-p-3-5 d-flex flex-column justify-content-between pms-hover-border-slate-300"
           title="Click to filter Table Dine-In orders">
        <div class="d-flex align-items-center justify-content-between">
          <span class="pms-text-11px fw-bold text-uppercase pms-tracking-wider pms-text-slate-600">Table Dine-In</span>
          <i class="fa-solid fa-chair pms-text-purple-600 pms-text-xs"></i>
        </div>
        <div class="mt-2">
          <div class="pms-text-lg fw-bold font-monospace pms-text-purple-700">₹ {{ number_format(round($tableDineInRevenue), 0) }}</div>
          <div class="pms-text-11px pms-text-slate-500 pms-mt-0-5">{{ $tableDineInCount }} Table Bills</div>
        </div>
      </div>

      <!-- Takeaway Sales -->
      <div onclick="onPosKpiClick('Takeaway', 'all', 'all')"
           class="pos-kpi-card {{ $orderType === 'Takeaway' ? 'kpi-active' : '' }} bg-white rounded-3 border pms-border-slate-200 pms-p-3-5 d-flex flex-column justify-content-between pms-hover-border-slate-300"
           title="Click to filter Takeaway orders">
        <div class="d-flex align-items-center justify-content-between">
          <span class="pms-text-11px fw-bold text-uppercase pms-tracking-wider pms-text-slate-600">Takeaway Sales</span>
          <i class="fa-solid fa-bag-shopping pms-text-cyan-600 pms-text-xs"></i>
        </div>
        <div class="mt-2">
          <div class="pms-text-lg fw-bold font-monospace pms-text-cyan-700">₹ {{ number_format(round($takeawayRevenue), 0) }}</div>
          <div class="pms-text-11px pms-text-slate-500 pms-mt-0-5">{{ $takeawayCount }} Parcels</div>
        </div>
      </div>

      <!-- Room Folio Charges -->
      <div onclick="onPosKpiClick('all', 'Charged to Room Folio', 'all')"
           class="pos-kpi-card {{ $billingType === 'Charged to Room Folio' ? 'kpi-active' : '' }} bg-white rounded-3 border pms-border-slate-200 pms-p-3-5 d-flex flex-column justify-content-between pms-hover-border-slate-300"
           title="Click to filter orders Charged to Room Folio">
        <div class="d-flex align-items-center justify-content-between">
          <span class="pms-text-11px fw-bold text-uppercase pms-tracking-wider pms-text-slate-600">Room Folio</span>
          <i class="fa-solid fa-door-closed pms-text-blue-600 pms-text-xs"></i>
        </div>
        <div class="mt-2">
          <div class="pms-text-lg fw-bold font-monospace pms-text-blue-700">₹ {{ number_format(round($roomFolioRevenue), 0) }}</div>
          <div class="pms-text-11px pms-text-slate-500 pms-mt-0-5">Charged to Room</div>
        </div>
      </div>

      <!-- GST & Discounts -->
      <div onclick="switchReportTab('payments')"
           class="pos-kpi-card bg-white rounded-3 border pms-border-slate-200 pms-p-3-5 d-flex flex-column justify-content-between pms-hover-border-slate-300"
           title="Click to view Payment &amp; Tax Breakdown">
        <div class="d-flex align-items-center justify-content-between">
          <span class="pms-text-11px fw-bold text-uppercase pms-tracking-wider pms-text-slate-600">GST &amp; Discount</span>
          <i class="fa-solid fa-tags pms-text-amber-600 pms-text-xs"></i>
        </div>
        <div class="mt-2">
          <div class="pms-text-base fw-bold font-monospace pms-text-amber-700">₹ {{ number_format(round($totalTax), 0) }}</div>
          <div class="pms-text-11px pms-text-slate-500 pms-mt-0-5">Disc: ₹ {{ number_format(round($totalDiscounts), 0) }}</div>
        </div>
      </div>

    </div>

    <!-- 4. Interactive Report Tabs Container -->
    <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
      
      <!-- Tab Header Switcher -->
      <div class="pms-bg-slate-50-80 px-3 pms-sm-px-6 pms-py-3 border-bottom pms-border-slate-200-80 d-flex align-items-center justify-content-between pms-gap-3 flex-wrap">
        <div class="d-flex align-items-center pms-gap-1-5 flex-wrap">
          <button type="button" onclick="switchReportTab('orders')" id="tab-btn-orders" class="report-tab-btn pms-px-3-5 pms-py-1-5 rounded-3 pms-text-xs fw-bold pms-transition-all pms-bg-indigo-600 text-white shadow-sm pms-cursor-pointer d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-table-list pms-text-11px"></i>
            <span>Orders Ledger</span>
            <span class="pms-bg-white-20 pms-px-1-5 pms-py-0-2 rounded-1 pms-text-10px">{{ $orders->total() }}</span>
          </button>
          
          <button type="button" onclick="switchReportTab('dishes')" id="tab-btn-dishes" class="report-tab-btn pms-px-3-5 pms-py-1-5 rounded-3 pms-text-xs fw-bold pms-transition-all bg-white pms-text-slate-700 pms-hover-bg-slate-100 border pms-border-slate-200-90 pms-cursor-pointer d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-utensils pms-text-emerald-600 pms-text-11px"></i>
            <span>Top Dishes Sold</span>
            <span class="pms-bg-slate-100 pms-text-slate-700 pms-px-1-5 pms-py-0-2 rounded-1 pms-text-10px">{{ $itemSales->count() }}</span>
          </button>

          <button type="button" onclick="switchReportTab('tables')" id="tab-btn-tables" class="report-tab-btn pms-px-3-5 pms-py-1-5 rounded-3 pms-text-xs fw-bold pms-transition-all bg-white pms-text-slate-700 pms-hover-bg-slate-100 border pms-border-slate-200-90 pms-cursor-pointer d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-chair pms-text-purple-600 pms-text-11px"></i>
            <span>Table Performance</span>
            <span class="pms-bg-slate-100 pms-text-slate-700 pms-px-1-5 pms-py-0-2 rounded-1 pms-text-10px">{{ $tableBreakdown->count() }}</span>
          </button>

          <button type="button" onclick="switchReportTab('rooms')" id="tab-btn-rooms" class="report-tab-btn pms-px-3-5 pms-py-1-5 rounded-3 pms-text-xs fw-bold pms-transition-all bg-white pms-text-slate-700 pms-hover-bg-slate-100 border pms-border-slate-200-90 pms-cursor-pointer d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-door-open pms-text-indigo-600 pms-text-11px"></i>
            <span>Room Dining Breakdown</span>
            <span class="pms-bg-slate-100 pms-text-slate-700 pms-px-1-5 pms-py-0-2 rounded-1 pms-text-10px">{{ $roomBreakdown->count() }}</span>
          </button>

          <button type="button" onclick="switchReportTab('payments')" id="tab-btn-payments" class="report-tab-btn pms-px-3-5 pms-py-1-5 rounded-3 pms-text-xs fw-bold pms-transition-all bg-white pms-text-slate-700 pms-hover-bg-slate-100 border pms-border-slate-200-90 pms-cursor-pointer d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-wallet pms-text-amber-600 pms-text-11px"></i>
            <span>Payment Modes</span>
            <span class="pms-bg-slate-100 pms-text-slate-700 pms-px-1-5 pms-py-0-2 rounded-1 pms-text-10px">{{ $paymentBreakdown->count() }}</span>
          </button>
        </div>

        <div class="d-flex align-items-center gap-2">
          <span class="pms-text-xs fw-bold pms-text-slate-500">Showing Rows:</span>
          <select class="pms-h-8 pms-text-xs fw-semibold rounded-2 border pms-border-slate-200 bg-white px-2 pms-focus-outline-none" onchange="changeReportPerPage(this.value)">
            <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25</option>
            <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
            <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
            <option value="all" {{ $perPage === 'all' ? 'selected' : '' }}>All</option>
          </select>
        </div>
      </div>

      <!-- TAB 1: Orders Ledger -->
      <div id="report-content-orders" class="report-tab-content p-3 pms-sm-p-5">
        <div class="overflow-x-auto">
          <table class="pos-rep-table pms-min-w-950px text-start" id="pos-reports-orders-table">
            <thead>
              <tr class="pms-text-11px fw-bold text-uppercase pms-text-slate-600 pms-tracking-wider">
                <th class="pms-py-2-5 pms-px-3 text-center pms-w-11">SL</th>
                <th class="pms-py-2-5 pms-px-3">Bill / KOT #</th>
                <th class="pms-py-2-5 pms-px-3">Date &amp; Time</th>
                <th class="pms-py-2-5 pms-px-3">Order Type</th>
                <th class="pms-py-2-5 pms-px-3">Table / Room</th>
                <th class="pms-py-2-5 pms-px-3">Guest Name</th>
                <th class="pms-py-2-5 pms-px-3">Items</th>
                <th class="pms-py-2-5 pms-px-3 text-end">Subtotal</th>
                <th class="pms-py-2-5 pms-px-3 text-end">Discount</th>
                <th class="pms-py-2-5 pms-px-3 text-end">GST</th>
                <th class="pms-py-2-5 pms-px-3 text-end">Total Amount</th>
                <th class="pms-py-2-5 pms-px-3">Payment Status</th>
                <th class="pms-py-2-5 pms-px-3 text-center">Action</th>
              </tr>
            </thead>
            <tbody class="pms-text-xs">
              @forelse($orders as $ord)
                @php
                  $isKot = (bool)$ord->is_kot;
                  $guestName = $ord->customer_name ?: ($ord->booking?->guest?->name ?? 'Direct Walk-in');
                  $itemsCount = $ord->items->sum('quantity');
                  $slNo = method_exists($orders, 'currentPage') ? (($orders->currentPage() - 1) * $orders->perPage() + $loop->iteration) : $loop->iteration;
                @endphp
                <tr class="pms-hover-bg-slate-50-70 pms-transition-colors">
                  <td class="pms-py-2-5 pms-px-3 text-center font-monospace fw-bold pms-text-slate-500 pms-text-11px">{{ $slNo }}</td>
                  <!-- Order Number -->
                  <td class="pms-py-3 pms-px-3 font-monospace fw-bold pms-text-slate-900 text-nowrap">
                    {{ $ord->order_number ?: $ord->kot_number }}
                    @if($isKot)
                      <span class="d-block pms-text-10px fw-semibold pms-text-cyan-600">KOT Ticket</span>
                    @else
                      <span class="d-block pms-text-10px fw-semibold pms-text-emerald-600">Master Bill</span>
                    @endif
                  </td>

                  <!-- Date & Time -->
                  <td class="pms-py-3 pms-px-3 text-nowrap pms-text-slate-600 fw-medium">
                    <div>{{ $ord->created_at ? $ord->created_at->format('d M Y') : 'N/A' }}</div>
                    <div class="pms-text-11px pms-text-slate-400 font-monospace">{{ $ord->created_at ? $ord->created_at->format('h:i A') : '' }}</div>
                  </td>

                  <!-- Type & Nature -->
                  <td class="pms-py-3 pms-px-3 text-nowrap">
                    @if($ord->order_type === 'Room Dining')
                      <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">
                        <i class="fa-solid fa-bell-concierge pms-text-9px"></i> Room Dining
                      </span>
                    @elseif($ord->order_type === 'Table Dine-in')
                      <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-purple-50 pms-text-purple-700 border pms-border-purple-200">
                        <i class="fa-solid fa-chair pms-text-9px"></i> Table Dine-in
                      </span>
                    @else
                      <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-cyan-50 pms-text-cyan-700 border pms-border-cyan-200">
                        <i class="fa-solid fa-bag-shopping pms-text-9px"></i> Takeaway
                      </span>
                    @endif
                  </td>

                  <!-- Location / Room -->
                  <td class="pms-py-3 pms-px-3 text-nowrap">
                    @if(!empty($ord->room_number) || $ord->room)
                      <span class="d-inline-flex align-items-center gap-1 fw-bold pms-text-indigo-700 pms-bg-indigo-50 px-2 pms-py-0-5 rounded-1 pms-text-xs border pms-border-indigo-200-80">
                        <i class="fa-solid fa-door-open pms-text-10px"></i> Room {{ $ord->room_number ?: $ord->room?->room_number }}
                      </span>
                    @endif
                    @if(!empty($ord->table_number) || $ord->tableManage)
                      <span class="d-inline-flex align-items-center gap-1 fw-bold pms-text-purple-700 pms-bg-purple-50 px-2 pms-py-0-5 rounded-1 pms-text-xs border pms-border-purple-200-80 pms-mt-0-5">
                        <i class="fa-solid fa-chair pms-text-10px"></i> Table {{ $ord->table_number ?: $ord->tableManage?->table_number }}
                      </span>
                    @endif
                    @if(empty($ord->room_number) && empty($ord->table_number) && !$ord->room && !$ord->tableManage)
                      <span class="pms-text-slate-400 fw-medium pms-text-xs">Counter / Direct</span>
                    @endif
                  </td>

                  <!-- Customer / Guest -->
                  <td class="pms-py-3 pms-px-3">
                    <div class="fw-bold pms-text-slate-800">{{ $guestName }}</div>
                    @if(!empty($ord->customer_phone))
                      <div class="pms-text-11px pms-text-slate-500 font-monospace">{{ $ord->customer_phone }}</div>
                    @endif
                    @if(!empty($ord->privilege_card_no))
                      <span class="d-inline-block pms-mt-0-5 pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-amber-50 pms-text-amber-800 border pms-border-amber-200 pms-text-9-5px fw-bold font-monospace"><i class="fa-solid fa-crown pms-text-amber-500 pms-mr-0-5"></i> {{ $ord->privilege_card_no }}</span>
                    @endif
                    @if(!empty($ord->company_name))
                      <span class="d-inline-block pms-mt-0-5 pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-indigo-50 pms-text-indigo-800 border pms-border-indigo-200 pms-text-9-5px fw-bold"><i class="fa-solid fa-building pms-mr-0-5"></i> {{ $ord->company_name }}</span>
                    @endif
                  </td>

                  <!-- Items Summary -->
                  <td class="pms-py-3 pms-px-3 pms-max-w-260px">
                    <div class="pms-text-xs pms-text-slate-700 line-clamp-1">
                      @foreach($ord->items->take(2) as $it)
                        <span class="fw-medium">{{ $it->item_name }} (x{{ $it->quantity }})</span>{{ !$loop->last ? ', ' : '' }}
                      @endforeach
                      @if($ord->items->count() > 2)
                        <span class="pms-text-slate-400 fw-medium">+{{ $ord->items->count() - 2 }} more</span>
                      @endif
                    </div>
                    <div class="pms-text-10px pms-text-slate-400 fw-medium pms-mt-0-5">
                      {{ $itemsCount }} total plate(s)
                    </div>
                  </td>

                  <!-- Subtotal -->
                  <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bold pms-text-slate-700 text-nowrap">
                    ₹ {{ number_format(round($ord->subtotal), 0) }}
                  </td>

                  <!-- Discount -->
                  <td class="pms-py-3 pms-px-3 text-end font-monospace pms-text-emerald-700 text-nowrap">
                    @if($ord->discount_amount > 0)
                      - ₹ {{ number_format(round($ord->discount_amount), 0) }}
                    @else
                      <span class="pms-text-slate-300">₹ 0</span>
                    @endif
                  </td>

                  <!-- Tax (GST) -->
                  <td class="pms-py-3 pms-px-3 text-end font-monospace pms-text-slate-600 text-nowrap">
                    ₹ {{ number_format(round($ord->tax_amount), 0) }}
                  </td>

                  <!-- Grand Total -->
                  <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bolder pms-text-slate-900 text-nowrap pms-text-sm">
                    ₹ {{ number_format(round($ord->total_amount), 0) }}
                  </td>

                  <!-- Billing Mode -->
                  <td class="pms-py-3 pms-px-3 text-nowrap">
                    @if($ord->billing_type === 'Charged to Room Folio')
                      <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-blue-50 pms-text-blue-700 border pms-border-blue-200">
                        <i class="fa-solid fa-door-closed pms-text-9px"></i> Room Folio
                      </span>
                    @elseif($ord->billing_type === 'Cash Paid')
                      <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">
                        <i class="fa-solid fa-money-bill-wave pms-text-9px"></i> Cash Paid
                      </span>
                    @elseif(str_contains($ord->billing_type, 'UPI') || str_contains($ord->billing_type, 'Card'))
                      <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200">
                        <i class="fa-solid fa-qrcode pms-text-9px"></i> Digital / UPI
                      </span>
                    @else
                      <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200">
                        <i class="fa-solid fa-clock pms-text-9px"></i> {{ $ord->billing_type ?: 'Pending' }}
                      </span>
                    @endif
                  </td>

                  <!-- Action -->
                  <td class="pms-py-3 pms-px-3 text-center text-nowrap">
                    <button type="button" onclick="viewOrderDetailsModal({{ $ord->id }})" class="pms-px-2-5 py-1 pms-text-xs fw-bold pms-text-indigo-600 pms-hover-text-indigo-800 pms-bg-indigo-50 pms-hover-bg-indigo-100 rounded-2 pms-transition-all pms-cursor-pointer">
                      <i class="fa-solid fa-eye me-1"></i> View
                    </button>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="13" class="py-5 text-center pms-text-slate-400">
                    <i class="fa-solid fa-receipt pms-text-3xl mb-2 pms-text-slate-300 d-block"></i>
                    <p class="fw-bold pms-text-slate-600">No POS orders match your filter criteria.</p>
                    <p class="pms-text-xs pms-text-slate-400 mt-1">Try broadening your date range, table, or room filters above.</p>
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <!-- Pagination Controls -->
        <div class="mt-3 pms-pt-3 border-top pms-border-slate-100 d-flex flex-column flex-sm-row align-items-center justify-content-between pms-gap-3">
          <div class="pms-text-xs fw-semibold pms-text-slate-500">
            Showing <span class="fw-bold pms-text-slate-800">{{ $orders->firstItem() ?? 0 }}</span> to <span class="fw-bold pms-text-slate-800">{{ $orders->lastItem() ?? 0 }}</span> of <span class="fw-bold pms-text-slate-800">{{ $orders->total() }}</span> records
          </div>
          <div>
            {{ $orders->links() }}
          </div>
        </div>
      </div>

      <!-- TAB 2: Top Selling Dishes -->
      <div id="report-content-dishes" class="report-tab-content p-3 pms-sm-p-5 d-none">
        <div class="d-flex align-items-center justify-content-between pms-mb-3 pb-2 border-bottom pms-border-slate-100">
          <div>
            <h3 class="pms-text-sm fw-bold pms-text-slate-900">Menu Dish Sales Breakdown</h3>
            <p class="pms-text-xs pms-text-slate-500">Sorted by top grossing items sold across all restaurant tables and room services</p>
          </div>
          <span class="pms-text-xs fw-bold pms-text-emerald-700 pms-bg-emerald-50 pms-px-3 py-1 rounded-pill border pms-border-emerald-200">
            {{ $itemSales->count() }} Unique Dishes Sold
          </span>
        </div>

        <div class="overflow-x-auto">
          <table class="pos-rep-table text-start pms-min-w-700px">
            <thead>
              <tr class="border-bottom pms-border-slate-200 pms-text-11px fw-bolder text-uppercase pms-text-slate-500 pms-tracking-wider pms-bg-slate-50-50">
                <th class="pms-py-3 pms-px-3 pms-w-16 text-center">Rank</th>
                <th class="pms-py-3 pms-px-3">Item Name</th>
                <th class="pms-py-3 pms-px-3 text-center">Orders Count</th>
                <th class="pms-py-3 pms-px-3 text-end">Qty Sold</th>
                <th class="pms-py-3 pms-px-3 text-end">Avg Price</th>
                <th class="pms-py-3 pms-px-3 text-end">Total Revenue</th>
                <th class="pms-py-3 pms-px-3 pms-w-44">Revenue Share</th>
              </tr>
            </thead>
            <tbody class="pms-divide-y pms-divide-slate-100 pms-text-xs">
              @php $grandDishRev = $itemSales->sum('total_revenue') ?: 1; @endphp
              @forelse($itemSales as $idx => $dish)
                @php
                  $sharePct = round(($dish->total_revenue / $grandDishRev) * 100, 1);
                @endphp
                <tr class="pms-hover-bg-slate-50-70 pms-transition-colors">
                  <td class="pms-py-3 pms-px-3 text-center">
                    @if($idx === 0)
                      <span class="pms-w-6 pms-h-6 rounded-pill pms-bg-amber-100 pms-text-amber-800 fw-bolder pms-text-xs d-inline-flex align-items-center justify-content-center">1</span>
                    @elseif($idx === 1)
                      <span class="pms-w-6 pms-h-6 rounded-pill pms-bg-slate-200 pms-text-slate-700 fw-bolder pms-text-xs d-inline-flex align-items-center justify-content-center">2</span>
                    @elseif($idx === 2)
                      <span class="pms-w-6 pms-h-6 rounded-pill pms-bg-amber-50 pms-text-amber-900 border pms-border-amber-300 fw-bolder pms-text-xs d-inline-flex align-items-center justify-content-center">3</span>
                    @else
                      <span class="pms-text-xs fw-bold pms-text-slate-400">#{{ $idx + 1 }}</span>
                    @endif
                  </td>
                  <td class="pms-py-3 pms-px-3 fw-bold pms-text-slate-900">
                    {{ $dish->item_name }}
                  </td>
                  <td class="pms-py-3 pms-px-3 text-center fw-semibold pms-text-slate-700">
                    {{ number_format($dish->order_count) }} orders
                  </td>
                  <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bold pms-text-slate-800">
                    {{ number_format($dish->total_qty) }}
                  </td>
                  <td class="pms-py-3 pms-px-3 text-end font-monospace fw-medium pms-text-slate-600">
                    ₹ {{ number_format(round($dish->avg_price), 0) }}
                  </td>
                  <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bolder pms-text-emerald-700 pms-text-sm">
                    ₹ {{ number_format(round($dish->total_revenue), 0) }}
                  </td>
                  <td class="pms-py-3 pms-px-3">
                    <div class="d-flex align-items-center gap-2">
                      <div class="pms-flex-1 pms-bg-slate-100 pms-h-2 rounded-pill overflow-hidden">
                        <div class="pms-bg-emerald-500 h-100 rounded-pill" style="width: {{ min(100, $sharePct) }}%"></div>
                      </div>
                      <span class="pms-text-11px font-monospace fw-bold pms-text-slate-600 pms-w-10 text-end">{{ $sharePct }}%</span>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="pms-py-10 text-center pms-text-slate-400">
                    <i class="fa-solid fa-bowl-food pms-text-2xl mb-1 pms-text-slate-300 d-block"></i>
                    No item sales data found for the current filter.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <!-- TAB 3: Table-wise Performance -->
      <div id="report-content-tables" class="report-tab-content p-3 pms-sm-p-5 d-none">
        <div class="d-flex align-items-center justify-content-between pms-mb-3 pb-2 border-bottom pms-border-slate-100">
          <div>
            <h3 class="pms-text-sm fw-bold pms-text-slate-900">Restaurant Table Revenue Performance</h3>
            <p class="pms-text-xs pms-text-slate-500">Track which dining tables generate highest ticket volume and dining revenues</p>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="pos-rep-table text-start pms-min-w-650px">
            <thead>
              <tr class="border-bottom pms-border-slate-200 pms-text-11px fw-bolder text-uppercase pms-text-slate-500 pms-tracking-wider pms-bg-slate-50-50">
                <th class="pms-py-3 pms-px-3">Table Identifier</th>
                <th class="pms-py-3 pms-px-3 text-center">Orders Served</th>
                <th class="pms-py-3 pms-px-3 text-end">Subtotal</th>
                <th class="pms-py-3 pms-px-3 text-end">Net Revenue</th>
                <th class="pms-py-3 pms-px-3 text-end">Avg Ticket Size</th>
                <th class="pms-py-3 pms-px-3 text-center">Filter By Table</th>
              </tr>
            </thead>
            <tbody class="pms-divide-y pms-divide-slate-100 pms-text-xs">
              @forelse($tableBreakdown as $tbl)
                @php
                  $avgTicket = $tbl->orders_count > 0 ? ($tbl->total_revenue / $tbl->orders_count) : 0;
                @endphp
                <tr class="pms-hover-bg-slate-50-70 pms-transition-colors">
                  <td class="pms-py-3 pms-px-3 fw-bold pms-text-slate-900 d-flex align-items-center gap-2">
                    <span class="pms-w-7 pms-h-7 rounded-2 pms-bg-purple-50 pms-text-purple-700 d-flex align-items-center justify-content-center pms-text-xs">
                      <i class="fa-solid fa-chair"></i>
                    </span>
                    <span>Table {{ $tbl->tbl_num }}</span>
                  </td>
                  <td class="pms-py-3 pms-px-3 text-center font-monospace fw-bold pms-text-slate-700">
                    {{ $tbl->orders_count }}
                  </td>
                  <td class="pms-py-3 pms-px-3 text-end font-monospace fw-medium pms-text-slate-600">
                    ₹ {{ number_format(round($tbl->total_subtotal), 0) }}
                  </td>
                  <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bolder pms-text-purple-700 pms-text-sm">
                    ₹ {{ number_format(round($tbl->total_revenue), 0) }}
                  </td>
                  <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bold pms-text-slate-800">
                    ₹ {{ number_format(round($avgTicket), 0) }}
                  </td>
                  <td class="pms-py-3 pms-px-3 text-center">
                    <a href="{{ route('pos.reports', array_merge(request()->query(), ['table_id' => $tbl->table_id ?: $tbl->tbl_num])) }}" class="d-inline-flex align-items-center gap-1 pms-text-11px fw-bold pms-text-purple-700 pms-hover-text-purple-900 pms-bg-purple-50 pms-hover-bg-purple-100 pms-px-2-5 py-1 rounded-2 pms-transition-all">
                      <i class="fa-solid fa-filter pms-text-10px"></i> View Only This
                    </a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="pms-py-10 text-center pms-text-slate-400">
                    <i class="fa-solid fa-chair pms-text-2xl mb-1 pms-text-slate-300 d-block"></i>
                    No table dine-in orders match the selected filter.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <!-- TAB 4: Room-wise Dining Charges -->
      <div id="report-content-rooms" class="report-tab-content p-3 pms-sm-p-5 d-none">
        <div class="d-flex align-items-center justify-content-between pms-mb-3 pb-2 border-bottom pms-border-slate-100">
          <div>
            <h3 class="pms-text-sm fw-bold pms-text-slate-900">Room Dining &amp; Folio Service Breakdown</h3>
            <p class="pms-text-xs pms-text-slate-500">In-Room dining charges, corporate discounts, and room service billings by room number</p>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="pos-rep-table text-start pms-min-w-650px">
            <thead>
              <tr class="border-bottom pms-border-slate-200 pms-text-11px fw-bolder text-uppercase pms-text-slate-500 pms-tracking-wider pms-bg-slate-50-50">
                <th class="pms-py-3 pms-px-3">Room Number</th>
                <th class="pms-py-3 pms-px-3 text-center">Orders Served</th>
                <th class="pms-py-3 pms-px-3 text-end">Discounts Given</th>
                <th class="pms-py-3 pms-px-3 text-end">Total Food Revenue</th>
                <th class="pms-py-3 pms-px-3 text-center">Filter By Room</th>
              </tr>
            </thead>
            <tbody class="pms-divide-y pms-divide-slate-100 pms-text-xs">
              @forelse($roomBreakdown as $rm)
                <tr class="pms-hover-bg-slate-50-70 pms-transition-colors">
                  <td class="pms-py-3 pms-px-3 fw-bold pms-text-slate-900 d-flex align-items-center gap-2">
                    <span class="pms-w-7 pms-h-7 rounded-2 pms-bg-indigo-50 pms-text-indigo-700 d-flex align-items-center justify-content-center pms-text-xs">
                      <i class="fa-solid fa-door-open"></i>
                    </span>
                    <span>Room {{ $rm->rm_num }}</span>
                  </td>
                  <td class="pms-py-3 pms-px-3 text-center font-monospace fw-bold pms-text-slate-700">
                    {{ $rm->orders_count }}
                  </td>
                  <td class="pms-py-3 pms-px-3 text-end font-monospace fw-medium pms-text-emerald-700">
                    ₹ {{ number_format(round($rm->total_discount), 0) }}
                  </td>
                  <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bolder pms-text-indigo-700 pms-text-sm">
                    ₹ {{ number_format(round($rm->total_revenue), 0) }}
                  </td>
                  <td class="pms-py-3 pms-px-3 text-center">
                    <a href="{{ route('pos.reports', array_merge(request()->query(), ['room_id' => $rm->room_id ?: $rm->rm_num])) }}" class="d-inline-flex align-items-center gap-1 pms-text-11px fw-bold pms-text-indigo-700 pms-hover-text-indigo-900 pms-bg-indigo-50 pms-hover-bg-indigo-100 pms-px-2-5 py-1 rounded-2 pms-transition-all">
                      <i class="fa-solid fa-filter pms-text-10px"></i> View Only This Room
                    </a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" class="pms-py-10 text-center pms-text-slate-400">
                    <i class="fa-solid fa-door-open pms-text-2xl mb-1 pms-text-slate-300 d-block"></i>
                    No room dining orders match the selected filter.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <!-- TAB 5: Payment Modes Breakdown -->
      <div id="report-content-payments" class="report-tab-content p-3 pms-sm-p-5 d-none">
        <div class="d-flex align-items-center justify-content-between pms-mb-3 pb-2 border-bottom pms-border-slate-100">
          <div>
            <h3 class="pms-text-sm fw-bold pms-text-slate-900">Payment Modes &amp; Settlement Channels</h3>
            <p class="pms-text-xs pms-text-slate-500">Breakdown of settled revenue between Room Folio accounts, direct cash collections, and digital UPI/Card</p>
          </div>
        </div>

        <div class="bs-grid pms-grid-cols-1 pms-md-grid-cols-2 gap-3">
          <!-- Table -->
          <div class="overflow-x-auto">
            <table class="pos-rep-table text-start">
              <thead>
                <tr class="border-bottom pms-border-slate-200 pms-text-11px fw-bolder text-uppercase pms-text-slate-500 pms-tracking-wider pms-bg-slate-50-50">
                  <th class="pms-py-3 pms-px-3">Billing Mode</th>
                  <th class="pms-py-3 pms-px-3 text-center">Bills Count</th>
                  <th class="pms-py-3 pms-px-3 text-end">Settled Amount</th>
                  <th class="pms-py-3 pms-px-3 pms-w-32">Share %</th>
                </tr>
              </thead>
              <tbody class="pms-divide-y pms-divide-slate-100 pms-text-xs">
                @php $grandPay = $paymentBreakdown->sum('total_amount') ?: 1; @endphp
                @forelse($paymentBreakdown as $pay)
                  @php
                    $payShare = round(($pay->total_amount / $grandPay) * 100, 1);
                  @endphp
                  <tr class="pms-hover-bg-slate-50-70 pms-transition-colors">
                    <td class="pms-py-3 pms-px-3 fw-bold pms-text-slate-800">
                      {{ $pay->mode }}
                    </td>
                    <td class="pms-py-3 pms-px-3 text-center font-monospace fw-bold pms-text-slate-700">
                      {{ $pay->count }}
                    </td>
                    <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bolder pms-text-slate-900">
                      ₹ {{ number_format(round($pay->total_amount), 0) }}
                    </td>
                    <td class="pms-py-3 pms-px-3">
                      <div class="d-flex align-items-center pms-gap-1-5">
                        <div class="pms-flex-1 pms-bg-slate-100 pms-h-2 rounded-pill overflow-hidden">
                          <div class="pms-bg-indigo-600 h-100 rounded-pill" style="width: {{ min(100, $payShare) }}%"></div>
                        </div>
                        <span class="pms-text-11px font-monospace fw-bold pms-text-slate-600 pms-w-10 text-end">{{ $payShare }}%</span>
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="4" class="pms-py-8 text-center pms-text-slate-400">
                      No payment data available.
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <!-- Summary Highlights -->
          <div class="pms-bg-slate-50 p-3 rounded-3 border pms-border-slate-200 d-flex flex-column justify-content-around pms-gap-3">
            <div>
              <span class="pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-500">Folio vs Immediate Cash/UPI Split</span>
              <div class="mt-2 pms-text-xs pms-text-slate-700 fw-medium">
                • <strong>Room Folio:</strong> ₹ {{ number_format(round($roomFolioRevenue), 0) }} is transferred to front-desk room folios to be settled during guest checkout.<br>
                • <strong>Direct Cash:</strong> ₹ {{ number_format(round($cashRevenue), 0) }} collected at the restaurant counter.<br>
                • <strong>Digital / UPI / Card:</strong> ₹ {{ number_format(round($upiCardRevenue), 0) }} collected digitally.
              </div>
            </div>
            <div class="pms-p-3 bg-white rounded-2 border pms-border-slate-200 pms-text-xs">
              <span class="fw-bold pms-text-slate-700">Night Audit Reconciliation Tip:</span>
              <p class="pms-text-slate-500 mt-1">POS Room Folio charges automatically integrate with front-office Folio &amp; Night Audit daily revenue summary.</p>
            </div>
          </div>
        </div>
      </div>

    </div>

  </div>
</main>

<!-- Order Details Modal (View Bill / Thermal Slip) -->
<div id="pos-report-order-modal" class="position-fixed pms-inset-0 pms-z-50 pms-bg-black-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none">
  <div class="bg-white rounded-4 border pms-border-slate-200 shadow-lg w-100 pms-max-w-lg overflow-hidden d-flex flex-column pms-max-h-90vh">
    <div class="pms-bg-slate-50 pms-px-5 pms-py-3-5 border-bottom pms-border-slate-200 d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center gap-2">
        <i class="fa-solid fa-receipt pms-text-indigo-600"></i>
        <h3 class="pms-text-sm fw-bold pms-text-slate-900" id="modal-order-title">Order Details</h3>
      </div>
      <button type="button" onclick="closeOrderModal()" class="pms-w-7 pms-h-7 rounded-2 pms-bg-slate-200 pms-hover-bg-slate-300 pms-text-slate-700 d-flex align-items-center justify-content-center pms-text-xs pms-transition-colors pms-cursor-pointer">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>
    
    <div class="pms-p-5 overflow-y-auto pms-flex-1 pms-text-xs" id="modal-order-content">
      <div class="pms-py-8 text-center pms-text-slate-400">
        <i class="fa-solid fa-spinner fa-spin pms-text-2xl mb-2 pms-text-indigo-600"></i>
        <p>Loading order details...</p>
      </div>
    </div>

    <div class="pms-bg-slate-50 pms-px-5 pms-py-3 border-top pms-border-slate-200 d-flex align-items-center justify-content-between">
      <button type="button" onclick="printOrderThermal()" class="pms-px-3 pms-py-1-5 rounded-3 pms-bg-slate-200 pms-hover-bg-slate-300 pms-text-slate-700 fw-bold pms-text-xs pms-transition-colors pms-cursor-pointer">
        <i class="fa-solid fa-print me-1"></i> Print Slip
      </button>
      <button type="button" onclick="closeOrderModal()" class="px-3 pms-py-1-5 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white fw-bold pms-text-xs pms-transition-colors pms-cursor-pointer">
        Close
      </button>
    </div>
  </div>
</div>

@endsection

@push('styles')
<style>
  @media print {
    body * {
      visibility: hidden;
    }
    #pos-reports-orders-table, #pos-reports-orders-table * {
      visibility: visible;
    }
    #pos-reports-orders-table {
      position: absolute;
      left: 0;
      top: 0;
      width: 100%;
    }
  }
</style>
@endpush

@push('scripts')
<script>
  // Tab Switcher
  function onPosKpiClick(orderType, billingType, nature) {
    const form = document.getElementById('pos-reports-filter-form');
    if (!form) return;
    const ot = form.querySelector('select[name="order_type"]');
    const bt = form.querySelector('select[name="billing_type"]');
    const nt = form.querySelector('select[name="nature"]');
    if (ot && orderType !== undefined) ot.value = orderType;
    if (bt && billingType !== undefined) bt.value = billingType;
    if (nt && nature !== undefined) nt.value = nature;
    form.submit();
  }

  function switchReportTab(tabKey) {
    const tabs = ['orders', 'dishes', 'tables', 'rooms', 'payments'];
    tabs.forEach(t => {
      const btn = document.getElementById('tab-btn-' + t);
      const content = document.getElementById('report-content-' + t);
      if (t === tabKey) {
        btn.classList.remove('bg-white', 'pms-text-slate-700', 'border', 'pms-border-slate-200-90');
        btn.classList.add('pms-bg-indigo-600', 'text-white', 'shadow-sm');
        content.classList.remove('d-none');
      } else {
        btn.classList.remove('pms-bg-indigo-600', 'text-white', 'shadow-sm');
        btn.classList.add('bg-white', 'pms-text-slate-700', 'border', 'pms-border-slate-200-90');
        content.classList.add('d-none');
      }
    });
  }

  // Quick Date Filter Click
  function setDateFilter(type) {
    document.getElementById('date_filter_input').value = type;
    if (type !== 'custom') {
      document.getElementById('start_date').value = '';
      document.getElementById('end_date').value = '';
    }
    document.getElementById('pos-reports-filter-form').submit();
  }

  function markCustomDate() {
    document.getElementById('date_filter_input').value = 'custom';
  }

  function changeReportPerPage(val) {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', val);
    window.location.href = url.toString();
  }

  // Order Details Modal via Fetch
  async function viewOrderDetailsModal(orderId) {
    const modal = document.getElementById('pos-report-order-modal');
    const content = document.getElementById('modal-order-content');
    const title = document.getElementById('modal-order-title');
    modal.classList.remove('d-none');
    content.innerHTML = `
      <div class="py-5 text-center pms-text-slate-400">
        <i class="fa-solid fa-spinner fa-spin pms-text-2xl mb-2 pms-text-indigo-600"></i>
        <p class="fw-medium pms-text-slate-600">Loading order summary...</p>
      </div>
    `;

    try {
      const res = await fetch("{{ url('pos/orders') }}/" + orderId);
      const data = await res.json();
      if (!data.success) {
        content.innerHTML = `<div class="p-3 text-center pms-text-rose-600 fw-bold">${data.message || 'Failed to load details.'}</div>`;
        return;
      }
      const ord = data.order;
      title.innerText = (ord.order_number || ord.kot_number) + ' - ' + ord.order_type;

      let itemsHtml = '';
      (ord.items || []).forEach(it => {
        itemsHtml += `
          <div class="d-flex align-items-center justify-content-between pms-py-1-5 border-bottom pms-border-slate-100">
            <div>
              <span class="fw-bold pms-text-slate-800">${escapeHtml(it.item_name)}</span>
              <span class="pms-text-slate-500 font-monospace ms-1">x${it.quantity}</span>
              ${it.instructions ? `<div class="pms-text-10px pms-text-amber-600 fst-italic">${escapeHtml(it.instructions)}</div>` : ''}
            </div>
            <div class="font-monospace fw-bold pms-text-slate-800">₹ ${Math.round(parseFloat(it.line_total || (it.unit_price * it.quantity))).toLocaleString('en-IN')}</div>
          </div>
        `;
      });

      const isMasterBill = !(ord.is_kot === true || ord.is_kot === 1);
      const kotsHtml = (isMasterBill && Array.isArray(ord.kot_orders) && ord.kot_orders.length > 0)
        ? ord.kot_orders.map(k => `
            <div class="d-flex align-items-center justify-content-between pms-py-1-5 border-bottom pms-border-slate-100">
              <span class="font-monospace fw-bold pms-text-slate-800">${escapeHtml(k.kot_number || k.order_number)}</span>
              <span class="font-monospace fw-bold pms-text-slate-800">₹ ${Math.round(parseFloat(k.subtotal || 0)).toLocaleString('en-IN')}</span>
            </div>
          `).join('')
        : (isMasterBill && ord.kot_number
            ? `<div class="d-flex align-items-center justify-content-between pms-py-1-5 border-bottom pms-border-slate-100"><span class="font-monospace fw-bold pms-text-slate-800">${escapeHtml(ord.kot_number)}</span><span class="font-monospace fw-bold pms-text-slate-800">₹ ${Math.round(parseFloat(ord.subtotal || 0)).toLocaleString('en-IN')}</span></div>`
            : itemsHtml);

      content.innerHTML = `
        <div class="d-flex flex-column pms-gap-3 pms-font-sans" id="printable-thermal-slip">
          <div class="pms-bg-slate-50 pms-p-3 rounded-3 border pms-border-slate-200">
            <div class="bs-grid pms-grid-cols-2 gap-2 pms-text-11px">
              <div><span class="pms-text-slate-400 fw-bold text-uppercase">Order #</span> <strong class="d-block font-monospace pms-text-slate-800 pms-text-xs">${ord.order_number || ord.kot_number}</strong></div>
              <div><span class="pms-text-slate-400 fw-bold text-uppercase">Date &amp; Time:</span> <strong class="d-block pms-text-slate-800">${ord.created_at ? new Date(ord.created_at).toLocaleString() : 'N/A'}</strong></div>
              <div><span class="pms-text-slate-400 fw-bold text-uppercase">Location:</span> <strong class="d-block pms-text-slate-800">${ord.room_number ? 'Room ' + ord.room_number : (ord.table_number ? 'Table ' + ord.table_number : 'Counter')}</strong></div>
              <div><span class="pms-text-slate-400 fw-bold text-uppercase">Guest / Customer:</span> <strong class="d-block pms-text-slate-800">${escapeHtml(ord.customer_name || 'Direct')}</strong></div>
              ${ord.privilege_card_no ? `<div><span class="pms-text-slate-400 fw-bold text-uppercase">Privilege Card:</span> <strong class="d-block font-monospace pms-text-amber-700">${escapeHtml(ord.privilege_card_no)}</strong></div>` : ''}
              ${ord.company_name ? `<div><span class="pms-text-slate-400 fw-bold text-uppercase">Company:</span> <strong class="d-block pms-text-indigo-700">${escapeHtml(ord.company_name)}</strong></div>` : ''}
            </div>
          </div>

          <div>
            <div class="pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-400 mb-1">${isMasterBill && (ord.kot_orders?.length > 0 || ord.kot_number) ? 'KOTs Breakdown' : 'Ordered Dishes &amp; Items'}</div>
            <div class="bg-white border pms-border-slate-200 rounded-3 pms-p-2-5">
              ${kotsHtml || '<div class="pms-text-slate-400 fst-italic">No items found</div>'}
            </div>
          </div>

          <div class="pms-bg-slate-50 pms-p-3 rounded-3 border pms-border-slate-200 d-flex flex-column gap-1 pms-text-xs">
            <div class="d-flex justify-content-between pms-text-slate-600">
              <span>Subtotal:</span>
              <span class="font-monospace fw-bold">₹ ${Math.round(parseFloat(ord.subtotal || 0)).toLocaleString('en-IN')}</span>
            </div>
            ${ord.discount_amount > 0 ? `
              <div class="d-flex justify-content-between pms-text-emerald-700">
                <span>Food Discount:</span>
                <span class="font-monospace fw-bold">- ₹ ${Math.round(parseFloat(ord.discount_amount)).toLocaleString('en-IN')}</span>
              </div>
            ` : ''}
            <div class="d-flex justify-content-between pms-text-slate-600">
              <span>GST (CGST + SGST):</span>
              <span class="font-monospace fw-bold">₹ ${Math.round(parseFloat(ord.tax_amount || 0)).toLocaleString('en-IN')}</span>
            </div>
            <div class="d-flex justify-content-between pms-text-slate-900 fw-bolder pms-text-sm pms-pt-1-5 border-top pms-border-slate-200 mt-1">
              <span>Grand Total:</span>
              <span class="font-monospace pms-text-emerald-700">₹ ${Math.round(parseFloat(ord.total_amount || 0)).toLocaleString('en-IN')}</span>
            </div>
          </div>

          <div class="pms-text-11px pms-text-slate-500 d-flex align-items-center justify-content-between px-1">
            <span>Billing Mode: <strong class="pms-text-slate-800">${escapeHtml(ord.billing_type || 'N/A')}</strong></span>
            <span>Status: <strong class="pms-text-slate-800">${escapeHtml(ord.status || 'Completed')}</strong></span>
          </div>
        </div>
      `;
    } catch (e) {
      content.innerHTML = `<div class="p-3 text-center pms-text-rose-600 fw-bold">Error loading order details: ${escapeHtml(e.message)}</div>`;
    }
  }

  function closeOrderModal() {
    document.getElementById('pos-report-order-modal').classList.add('d-none');
  }

  function printOrderThermal() {
    const slip = document.getElementById('printable-thermal-slip');
    if (!slip) return;
    const printWin = window.open('', '', 'width=420,height=620');
    const slipHtml = slip.innerHTML;
    printWin.document.open();
    printWin.document.write('<!DOCTYPE html><' + 'html><' + 'head><title>POS Order Slip</title>');
    printWin.document.write('<' + 'style>@page { size: 80mm auto; margin: 2mm 0 4mm 0; } body { font-family: Arial, Helvetica, sans-serif; padding: 4px 12px !important; margin: 0 auto; max-width: 80mm; box-sizing: border-box; font-size: 11.5px; color: #000; background: #fff; } .border-b, .border-bottom { border-bottom: 1px dashed #000; padding-bottom: 5px; margin-bottom: 5px; } .d-flex { display: flex; justify-content: space-between; align-items: center; } .justify-content-between { justify-content: space-between; } .fw-bold, .fw-bolder { font-weight: bold; } .font-monospace { font-family: monospace; } .text-end { text-align: right; } .text-center { text-align: center; } .pms-py-1-5 { padding: 4px 0; } * { color: #000 !important; background: transparent !important; box-sizing: border-box; }<' + '/style>');
    printWin.document.write('<' + '/head><' + 'body>');
    printWin.document.write('<div style="text-align:center;line-height:1.35;margin-bottom:8px;"><strong>HOTEL SAGAR SONNET</strong><br><span style="font-size:10.5px;">A unit of Narshima Infrastructure Inn Pvt.Ltd<br>H.P.L.Link Road, Manjushree, Basudevpur, Haldia<br>Purba Medinipur, West Bengal - 721602<br>RESTAURANT<br>GST NO. 19AAHCN4907F1ZD<br>Phone - 9564900677 / 377 / 277</span></div><div style="border-bottom:1px dashed #000;margin-bottom:6px;"></div>');
    printWin.document.write(slipHtml);
    printWin.document.write('<div style="height:6mm;"></div><' + '/body><' + '/html>');
    printWin.document.close();
    setTimeout(() => {
      printWin.focus();
      printWin.print();
    }, 250);
  }

  function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, function(m) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
    });
  }
</script>
@endpush
