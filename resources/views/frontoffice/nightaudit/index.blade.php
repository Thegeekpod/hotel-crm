@extends('frontoffice.layouts.app')

@section('title', 'Night Audit - Hotel Sagar Sonnet CRM / PMS')


@section('content')
<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 d-flex flex-column gap-3 pms-page-container">

  <!-- 1. Header Card -->
  <div class="bg-white pms-p-5 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div>
      <div class="d-flex align-items-center pms-gap-2-5 flex-wrap">
        <h2 class="pms-text-lg fw-bold pms-text-slate-900 d-flex align-items-center gap-2">
          <i class="fa-solid fa-moon pms-text-indigo-600"></i>
          Night Audit
        </h2>
        @if($existingAudit)
          <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">
            <i class="fa-solid fa-lock pms-text-10px"></i> Audit Completed
          </span>
        @elseif($isToday)
          <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200">
            <i class="fa-solid fa-clock pms-text-10px"></i> Today (Pending)
          </span>
        @else
          <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-slate-100 pms-text-slate-600 border pms-border-slate-200">
            <i class="fa-solid fa-clock-rotate-left pms-text-10px"></i> Past Date
          </span>
        @endif
      </div>
      <div class="pms-text-xs pms-text-slate-500 mt-1">
        Audit Date: <strong class="pms-text-slate-800 fw-semibold">{{ \Carbon\Carbon::parse($selectedDate)->format('l, d F Y') }}</strong>
        @if($existingAudit)
          • Completed by <strong class="pms-text-slate-800 fw-semibold">{{ $existingAudit->auditor_name ?: ($existingAudit->auditor?->name ?? 'Auditor') }}</strong> at {{ $existingAudit->completed_at ? $existingAudit->completed_at->format('h:i A') : 'N/A' }}
        @elseif(!$isToday)
          • <span class="pms-text-slate-400">Historical view (Read-only)</span>
        @endif
      </div>
    </div>

    <!-- Action Controls -->
    <div class="d-flex align-items-center pms-gap-2-5 flex-wrap">
      @if($selectedDate !== $today || ($filterMode ?? 'single') !== 'single')
        <a href="{{ route('frontoffice.nightaudit') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 py-2 rounded-3 border pms-border-slate-300 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-semibold shadow-sm pms-transition-all">
          <i class="fa-solid fa-rotate-left pms-text-11px"></i> Today
        </a>
      @endif

      <form method="GET" action="{{ route('frontoffice.nightaudit') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-bg-slate-50 border pms-border-slate-200 rounded-3 px-2 py-1 flex-wrap">
        <span class="pms-text-11px fw-bold pms-text-slate-500">From:</span>
        <input type="date" name="from_date" value="{{ $fromDate ?? $selectedDate }}" class="pms-h-7 px-2 rounded-2 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-focus-outline-none pms-focus-border-indigo-500">
        <span class="pms-text-11px fw-bold pms-text-slate-500">To:</span>
        <input type="date" name="to_date" value="{{ $toDate ?? $selectedDate }}" class="pms-h-7 px-2 rounded-2 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-focus-outline-none pms-focus-border-indigo-500">
        <button type="submit" class="pms-h-7 pms-px-2-5 rounded-2 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-11px fw-bold pms-cursor-pointer pms-transition-colors">
          Apply
        </button>
      </form>

      <a href="{{ route('frontoffice.nightaudit', ['filter' => 'all']) }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 py-2 rounded-3 border {{ ($filterMode ?? 'single') === 'all' ? 'pms-border-indigo-500 pms-bg-indigo-50 pms-text-indigo-700 fw-bold' : 'pms-border-slate-300 bg-white pms-hover-bg-slate-50 pms-text-slate-700 fw-semibold' }} pms-text-xs shadow-sm pms-transition-all">
        All
      </a>

      <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3-5 py-2 rounded-3 border pms-border-emerald-200 pms-bg-emerald-50 pms-hover-bg-emerald-100 pms-text-emerald-800 pms-text-xs fw-bold shadow-sm pms-transition-all" title="Export Night Audit to Excel">
        <i class="fa-solid fa-file-excel pms-text-emerald-600"></i> Export Excel
      </a>

      @if($isToday)
        @if($existingAudit)
          <button type="button" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 py-2 rounded-3 border pms-border-emerald-300 pms-bg-emerald-50 pms-text-emerald-700 pms-text-xs fw-bold shadow-sm pms-cursor-default" title="Audit is completed at {{ $existingAudit->completed_at ? $existingAudit->completed_at->format('h:i A') : '' }}">
            <i class="fa-solid fa-circle-check pms-text-11px"></i> Completed
          </button>
          <button type="button" class="d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-transition-all pms-cursor-pointer" onclick="openCompleteAuditModal()" title="Recalculate and update today's audit with latest transactions">
            <i class="fa-solid fa-rotate pms-text-11px"></i> Re-Run Audit
          </button>
        @else
          <button type="button" class="d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-transition-all pms-cursor-pointer" onclick="openCompleteAuditModal()">
            <i class="fa-solid fa-circle-check pms-text-11px"></i> Complete Audit
          </button>
        @endif
      @else
        <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 py-2 rounded-3 border pms-border-slate-200 pms-bg-slate-50 pms-text-slate-600 pms-text-xs fw-semibold pms-cursor-default" title="Night audit can only be performed for today. Past dates are view-only.">
          <i class="fa-solid fa-eye pms-text-11px"></i> View-Only Mode
        </span>
      @endif
    </div>
  </div>

  <!-- 2. Clean Minimalistic 4 KPI Cards (Clickable Filters) -->
  <style>
    .na-table { border-collapse: collapse; width: 100%; }
    .na-table th, .na-table td { border: 1px solid #e2e8f0; }
    .na-table thead th { background: #f8fafc; color: #475569; }
    .na-kpi-card { cursor: pointer; transition: all 0.15s ease; }
    .na-kpi-card.kpi-active { border-color: #0f172a; box-shadow: 0 0 0 2px rgba(15, 23, 42, 0.12); }
  </style>
  <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-lg-grid-cols-4 pms-gap-3-5">
    <!-- Total Amount -->
    <div id="kpi-card-all" onclick="onKpiFilterClick('all', this)" class="na-kpi-card kpi-active bg-white p-3 rounded-3 border pms-border-slate-200 d-flex align-items-center pms-gap-3 pms-hover-border-slate-300" title="Click to show all Today Payments">
      <div class="pms-w-10 pms-h-10 rounded-2 pms-bg-emerald-50 border pms-border-emerald-200 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-base flex-shrink-0">
        <i class="fa-solid fa-receipt"></i>
      </div>
      <div class="pms-min-w-0">
        <h4 class="pms-text-11px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider text-truncate">Total Amount</h4>
        <div class="pms-text-lg fw-bold font-monospace pms-text-emerald-600 pms-mt-0-5">₹ {{ number_format(round($totalBookingsBill), 0) }}</div>
        <div class="pms-text-11px pms-text-slate-500 text-truncate">Collections: ₹ {{ number_format(round($totalPayments), 0) }}</div>
      </div>
    </div>

    <!-- Room Occupancy -->
    <div id="kpi-card-rooms" onclick="onKpiFilterClick('rooms', this)" class="na-kpi-card bg-white p-3 rounded-3 border pms-border-slate-200 d-flex align-items-center pms-gap-3 pms-hover-border-slate-300" title="Click to view Occupied Rooms">
      <div class="pms-w-10 pms-h-10 rounded-2 pms-bg-indigo-50 border pms-border-indigo-200 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-base flex-shrink-0">
        <i class="fa-solid fa-bed"></i>
      </div>
      <div class="pms-min-w-0">
        <h4 class="pms-text-11px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider text-truncate">Room Occupancy</h4>
        <div class="pms-text-lg fw-bold font-monospace pms-text-indigo-600 pms-mt-0-5">{{ $occupancyRate }}%</div>
        <div class="pms-text-11px pms-text-slate-500 text-truncate">Occ: {{ $occupiedRoomsCount }} • Vac: {{ $vacantRoomsCount }} • Tot: {{ $totalRoomsCount }}</div>
      </div>
    </div>

    <!-- Unsettled Balance -->
    <div id="kpi-card-unsettled" onclick="onKpiFilterClick('unsettled', this)" class="na-kpi-card bg-white p-3 rounded-3 border pms-border-slate-200 d-flex align-items-center pms-gap-3 pms-hover-border-slate-300" title="Click to filter Unsettled bookings">
      <div class="pms-w-10 pms-h-10 rounded-2 pms-bg-rose-50 border pms-border-rose-200 pms-text-rose-600 d-flex align-items-center justify-content-center pms-text-base flex-shrink-0">
        <i class="fa-solid fa-clock-rotate-left"></i>
      </div>
      <div class="pms-min-w-0">
        <h4 class="pms-text-11px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider text-truncate">Unsettled Balance</h4>
        <div class="pms-text-lg fw-bold font-monospace pms-text-rose-600 pms-mt-0-5">₹ {{ number_format(round($totalUnsettledAmount), 0) }}</div>
        <div class="pms-text-11px pms-text-slate-500 text-truncate"><strong class="pms-text-rose-600 fw-semibold">{{ $unsettledBookingsCount }}</strong> unsettled</div>
      </div>
    </div>

    <!-- Settled Balance -->
    <div id="kpi-card-settled" onclick="onKpiFilterClick('settled', this)" class="na-kpi-card bg-white p-3 rounded-3 border pms-border-slate-200 d-flex align-items-center pms-gap-3 pms-hover-border-slate-300" title="Click to filter Settled bookings">
      <div class="pms-w-10 pms-h-10 rounded-2 pms-bg-purple-50 border pms-border-purple-200 pms-text-purple-600 d-flex align-items-center justify-content-center pms-text-base flex-shrink-0">
        <i class="fa-solid fa-circle-check"></i>
      </div>
      <div class="pms-min-w-0">
        <h4 class="pms-text-11px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider text-truncate">Settled Balance</h4>
        <div class="pms-text-lg fw-bold font-monospace pms-text-purple-600 pms-mt-0-5">₹ {{ number_format(round($totalSettledAmount), 0) }}</div>
        <div class="pms-text-11px pms-text-slate-500 text-truncate"><strong class="pms-text-emerald-600 fw-semibold">{{ $settledBookingsCount }}</strong> settled</div>
      </div>
    </div>
  </div>

  @if(($activeDiningTablesCount ?? 0) > 0)
    <!-- Active Dining Tables / Running KOTs Notification Banner -->
    <div class="pms-bg-amber-50 border pms-border-amber-200-90 rounded-4 p-3 shadow-sm d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between pms-gap-3">
      <div class="d-flex align-items-center pms-gap-3">
        <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-amber-100 border pms-border-amber-300 pms-text-amber-700 d-flex align-items-center justify-content-center pms-text-base flex-shrink-0">
          <i class="fa-solid fa-utensils"></i>
        </div>
        <div>
          <div class="pms-text-xs fw-bold pms-text-amber-900 d-flex align-items-center gap-2">
            <span>Restaurant Dining Sessions Active</span>
            <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-amber-200-80 pms-text-amber-900">{{ $activeDiningTablesCount }} Table(s) • {{ $activeDiningKotsCount }} Running KOT(s)</span>
          </div>
          <div class="pms-text-11px pms-text-amber-700 pms-mt-0-5">
            Running unbilled food tokens total: <strong class="font-monospace fw-bold pms-text-amber-900">₹ {{ number_format(round($activeDiningTotal), 0) }}</strong>. Settle dining tables in POS before finalizing Night Audit.
          </div>
        </div>
      </div>
      <a href="{{ route('pos.index') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3-5 pms-py-1-5 rounded-3 pms-bg-amber-700 pms-hover-bg-amber-800 text-white pms-text-xs fw-bold shadow-sm pms-transition-all text-nowrap pms-cursor-pointer">
        <i class="fa-solid fa-cash-register pms-text-11px"></i> Manage POS &rarr;
      </a>
    </div>
  @endif

  <!-- 3. Navigation Tabs -->
  @php
    $companyLedgersCount = collect($bookingLedgers)->where('is_company', true)->count();
  @endphp
  <div class="d-flex align-items-center gap-2 border-bottom pms-border-slate-200 pms-pb-3 overflow-x-auto scrollbar-none">
    <button type="button" id="nav-tab-payments" class="audit-nav-tab active d-inline-flex align-items-center gap-2 px-3 py-2 rounded-2 pms-text-xs fw-bold pms-transition-all pms-bg-slate-900 text-white pms-cursor-pointer" onclick="switchAuditTab('tab-payments', this); filterLedgers('all', false);">
      <i class="fa-solid fa-receipt"></i> Today Payments ({{ count($todayAllBookings) }})
    </button>
    <button type="button" id="nav-tab-settled" class="audit-nav-tab d-inline-flex align-items-center gap-2 px-3 py-2 rounded-2 pms-text-xs fw-bold pms-transition-all bg-white border pms-border-slate-200 pms-text-slate-600 pms-hover-text-slate-900 pms-hover-bg-slate-50 pms-cursor-pointer" onclick="switchAuditTab('tab-payments', this); filterLedgers('settled', false);">
      <i class="fa-solid fa-circle-check pms-text-emerald-600"></i> Settled ({{ $settledBookingsCount }})
    </button>
    <button type="button" id="nav-tab-unsettled" class="audit-nav-tab d-inline-flex align-items-center gap-2 px-3 py-2 rounded-2 pms-text-xs fw-bold pms-transition-all bg-white border pms-border-slate-200 pms-text-slate-600 pms-hover-text-slate-900 pms-hover-bg-slate-50 pms-cursor-pointer" onclick="switchAuditTab('tab-payments', this); filterLedgers('unsettled', false);">
      <i class="fa-solid fa-clock pms-text-rose-600"></i> Unsettled ({{ $unsettledBookingsCount }})
    </button>
    <button type="button" id="nav-tab-company" class="audit-nav-tab d-inline-flex align-items-center gap-2 px-3 py-2 rounded-2 pms-text-xs fw-bold pms-transition-all bg-white border pms-border-slate-200 pms-text-slate-600 pms-hover-text-slate-900 pms-hover-bg-slate-50 pms-cursor-pointer" onclick="switchAuditTab('tab-payments', this); filterLedgers('company', true);">
      <i class="fa-solid fa-building pms-text-amber-600"></i> Company ({{ $companyLedgersCount }})
    </button>
    <button type="button" id="nav-tab-rooms" class="audit-nav-tab d-inline-flex align-items-center gap-2 px-3 py-2 rounded-2 pms-text-xs fw-bold pms-transition-all bg-white border pms-border-slate-200 pms-text-slate-600 pms-hover-text-slate-900 pms-hover-bg-slate-50 pms-cursor-pointer" onclick="switchAuditTab('tab-rooms', this)">
      <i class="fa-solid fa-bed"></i> Occupied Rooms ({{ $occupiedRoomsCount }})
    </button>
    <button type="button" id="nav-tab-inward" class="audit-nav-tab d-inline-flex align-items-center gap-2 px-3 py-2 rounded-2 pms-text-xs fw-bold pms-transition-all bg-white border pms-border-slate-200 pms-text-slate-600 pms-hover-text-slate-900 pms-hover-bg-slate-50 pms-cursor-pointer" onclick="switchAuditTab('tab-stores-inward', this)">
      <i class="fa-solid fa-boxes-stacked"></i> Store Inward Stock ({{ count($inwardStockMovements) }})
      @if($totalInwardAmount > 0)
        <span class="d-inline-flex align-items-center pms-px-1-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-amber-100 pms-text-amber-800">₹{{ number_format(round($totalInwardAmount), 0) }}</span>
      @endif
    </button>
  </div>

    <!-- TAB 1 & 2: TODAY PAYMENTS / SETTLED-UNSETTLED -->
    <div id="tab-payments" class="audit-tab-pane pms-space-y-3">
      <!-- Settled / Unsettled Sub-filter Bar -->
      <div id="settled-filter-bar" class="d-none bg-white rounded-3 border pms-border-slate-200 pms-px-3-5 pms-py-2-5 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="pms-text-xs fw-bold pms-text-slate-700 d-flex align-items-center gap-2">
          <i class="fa-solid fa-filter pms-text-slate-400"></i>
          <span>Filter Settlement Status:</span>
        </div>
        <div class="d-inline-flex align-items-center pms-gap-1-5 flex-wrap">
          <button type="button" id="flt-pill-all" onclick="filterLedgers('all', true)" class="pms-px-3 py-1 rounded-2 pms-text-xs fw-bold border pms-border-slate-200 bg-white pms-text-slate-700 pms-cursor-pointer">
            All ({{ count($bookingLedgers) }})
          </button>
          <button type="button" id="flt-pill-settled" onclick="filterLedgers('settled', true)" class="pms-px-3 py-1 rounded-2 pms-text-xs fw-bold border pms-border-emerald-200 pms-bg-emerald-50 pms-text-emerald-700 pms-cursor-pointer">
            Settled ({{ $settledBookingsCount }})
          </button>
          <button type="button" id="flt-pill-unsettled" onclick="filterLedgers('unsettled', true)" class="pms-px-3 py-1 rounded-2 pms-text-xs fw-bold border pms-border-rose-200 pms-bg-rose-50 pms-text-rose-700 pms-cursor-pointer">
            Unsettled ({{ $unsettledBookingsCount }})
          </button>
          <button type="button" id="flt-pill-company" onclick="filterLedgers('company', true)" class="pms-px-3 py-1 rounded-2 pms-text-xs fw-bold border pms-border-amber-200 pms-bg-amber-50 pms-text-amber-800 pms-cursor-pointer">
            Company ({{ $companyLedgersCount }})
          </button>
          <a href="{{ request()->fullUrlWithQuery(['export' => 'excel', 'scope' => 'company']) }}" class="pms-px-3 py-1 rounded-2 pms-text-xs fw-bold border pms-border-emerald-300 pms-bg-emerald-50 pms-hover-bg-emerald-100 pms-text-emerald-800 d-inline-flex align-items-center gap-1 text-decoration-none">
            <i class="fa-solid fa-file-excel pms-text-emerald-600"></i> Export Company Excel
          </a>
        </div>
      </div>

      <div class="bg-white rounded-3 border pms-border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="na-table pms-text-xs">
            <thead>
              <tr>
                <th class="pms-py-2-5 pms-px-3 text-center text-uppercase pms-tracking-wider pms-w-12">SL</th>
                <th class="pms-py-2-5 pms-px-3 text-start text-uppercase pms-tracking-wider text-nowrap">Booking #</th>
                <th class="pms-py-2-5 pms-px-3 text-start text-uppercase pms-tracking-wider">Room(s)</th>
                <th class="pms-py-2-5 pms-px-3 text-start text-uppercase pms-tracking-wider">Guest Name</th>
                <th class="pms-py-2-5 pms-px-3 text-start text-uppercase pms-tracking-wider text-nowrap">Stay Dates</th>
                <th class="pms-py-2-5 pms-px-3 text-center text-uppercase pms-tracking-wider">Status</th>
                <th class="pms-py-2-5 pms-px-3 text-end text-uppercase pms-tracking-wider text-nowrap">Total Bill</th>
                <th class="pms-py-2-5 pms-px-3 text-end text-uppercase pms-tracking-wider text-nowrap">Paid</th>
                <th class="pms-py-2-5 pms-px-3 text-end text-uppercase pms-tracking-wider text-nowrap">Remaining</th>
                <th class="pms-py-2-5 pms-px-3 text-center text-uppercase pms-tracking-wider">Settlement</th>
                <th class="pms-py-2-5 pms-px-3 text-center text-uppercase pms-tracking-wider pms-w-20">Action</th>
              </tr>
            </thead>
            <tbody id="guests-tbody" class="bg-white">
              @forelse($bookingLedgers as $idx => $b)
                @php
                  $remBal = (float)($b['remaining_amount'] ?? 0);
                  $isRowSettled = !empty($b['is_settled']) || $remBal <= 0.01;
                  $validRooms = collect($b['rooms'] ?? [])->filter(fn($rm) => !empty($rm['room_number']) && $rm['room_number'] !== '-' && $rm['room_number'] !== 'N/A');
                @endphp
                <tr class="guest-row pms-hover-bg-slate-50-80 pms-transition-colors"
                    data-settled="{{ $isRowSettled ? '1' : '0' }}"
                    data-company="{{ !empty($b['is_company']) ? '1' : '0' }}"
                    data-bill="{{ round($b['grand_total_bill'] ?? 0) }}"
                    data-paid="{{ round($b['paid_amount'] ?? 0) }}"
                    data-rem="{{ round($remBal) }}">
                  <td class="na-sl-cell pms-py-2-5 pms-px-3 text-center fw-bold pms-text-slate-500 font-monospace pms-text-11px">
                    {{ $idx + 1 }}
                  </td>
                  <td class="pms-py-2-5 pms-px-3 text-nowrap font-monospace fw-bold pms-text-indigo-600">
                    {{ (!empty($b['booking_number']) && $b['booking_number'] !== '-') ? $b['booking_number'] : 'N/A' }}
                  </td>
                  <td class="pms-py-2-5 pms-px-3 text-nowrap font-monospace fw-semibold pms-text-slate-700">
                    {{ $validRooms->isNotEmpty() ? $validRooms->pluck('room_number')->implode(', ') : 'N/A' }}
                  </td>
                  <td class="pms-py-2-5 pms-px-3 fw-semibold pms-text-slate-900">
                    {{ $b['primary_guest_name'] }}
                    @if(!empty($b['is_company']) && !empty($b['company_name']) && $b['company_name'] !== '-')
                      <div class="pms-text-10px fw-bold pms-text-amber-700 pms-mt-0-5"><i class="fa-solid fa-building pms-text-9px pms-mr-0-5"></i> {{ $b['company_name'] }}</div>
                    @endif
                  </td>
                  <td class="pms-py-2-5 pms-px-3 pms-text-11px pms-text-slate-600 text-nowrap">
                    @if(!empty($b['checkin_date']) && $b['checkin_date'] !== '-' && $b['checkin_date'] !== 'N/A')
                      {{ $b['checkin_date'] }} &rarr; {{ $b['checkout_date'] }}
                    @else
                      N/A
                    @endif
                  </td>
                  <td class="pms-py-2-5 pms-px-3 text-center text-nowrap">
                    <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-slate-100 pms-text-slate-700 border pms-border-slate-200">
                      {{ $b['stay_status'] }}
                    </span>
                  </td>
                  <td class="pms-py-2-5 pms-px-3 text-end font-monospace fw-bold pms-text-slate-900 text-nowrap">
                    ₹ {{ number_format(round($b['grand_total_bill'] ?? 0), 0) }}
                  </td>
                  <td class="pms-py-2-5 pms-px-3 text-end font-monospace fw-bold pms-text-emerald-700 text-nowrap">
                    ₹ {{ number_format(round($b['paid_amount'] ?? 0), 0) }}
                  </td>
                  <td class="pms-py-2-5 pms-px-3 text-end font-monospace fw-bold text-nowrap {{ $remBal > 0.01 ? 'pms-text-rose-600' : 'pms-text-slate-500' }}">
                    ₹ {{ number_format(round($remBal), 0) }}
                  </td>
                  <td class="pms-py-2-5 pms-px-3 text-center text-nowrap">
                    @if($isRowSettled)
                      <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">
                        <i class="fa-solid fa-circle-check pms-text-9px"></i> Settled
                      </span>
                    @else
                      <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200">
                        <i class="fa-solid fa-clock pms-text-9px"></i> Unsettled
                      </span>
                    @endif
                  </td>
                  <td class="pms-py-2-5 pms-px-3 text-center text-nowrap">
                    @if(is_numeric($b['id'] ?? null))
                      <a href="{{ route('frontoffice.nightaudit.booking-view', ['id' => $b['id'], 'date' => $selectedDate]) }}"
                         class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-1 pms-bg-slate-900 pms-hover-bg-slate-800 text-white pms-text-11px fw-bold text-decoration-none pms-transition-colors"
                         title="View Complete Details">
                        <i class="fa-solid fa-eye pms-text-10px"></i> View
                      </a>
                    @elseif(!empty($b['banquet_booking_id']))
                      <a href="{{ route('banquet.hall-bookings.show', $b['banquet_booking_id']) }}"
                         class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-1 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-11px fw-bold text-decoration-none pms-transition-colors"
                         title="View Banquet Booking">
                        <i class="fa-solid fa-eye pms-text-10px"></i> View
                      </a>
                    @else
                      <span class="pms-text-slate-400 pms-text-11px">-</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="11" class="pms-py-10 px-3 text-center pms-text-slate-500">
                    No bookings or payments recorded for this date.
                  </td>
                </tr>
              @endforelse
            </tbody>
            @if(count($bookingLedgers) > 0)
              <tfoot class="pms-bg-slate-50 fw-bold pms-text-xs">
                <tr>
                  <td colspan="6" class="pms-py-2-5 pms-px-3 text-end pms-text-11px pms-text-slate-600 text-uppercase pms-tracking-wider">
                    Total (<span id="na-visible-count">{{ count($bookingLedgers) }}</span> Bookings):
                  </td>
                  <td id="na-foot-bill" class="pms-py-2-5 pms-px-3 text-end font-monospace pms-text-slate-900 text-nowrap">
                    ₹ {{ number_format(round($totalGrandBillAll), 0) }}
                  </td>
                  <td id="na-foot-paid" class="pms-py-2-5 pms-px-3 text-end font-monospace pms-text-emerald-700 text-nowrap">
                    ₹ {{ number_format(round($totalPaidAll), 0) }}
                  </td>
                  <td id="na-foot-rem" class="pms-py-2-5 pms-px-3 text-end font-monospace text-nowrap {{ $totalRemainingAll > 0.01 ? 'pms-text-rose-600' : 'pms-text-slate-500' }}">
                    ₹ {{ number_format(round($totalRemainingAll), 0) }}
                  </td>
                  <td colspan="2" id="na-foot-status" class="pms-py-2-5 pms-px-3 text-center pms-text-11px fw-bold text-nowrap {{ $unsettledBookingsCount > 0 ? 'pms-text-rose-600' : 'pms-text-emerald-700' }}">
                    {{ $unsettledBookingsCount }} Unsettled
                  </td>
                </tr>
              </tfoot>
            @endif
          </table>
        </div>
      </div>
    </div>

    <!-- TAB 2: TODAY ROOMS (Complete Hotel Room Inventory & Occupancy + Housekeeping & Operational Histories) -->
    <div id="tab-rooms" class="audit-tab-pane pms-space-y-4 d-none">
      <!-- Subtabs Navigation -->
      <div class="d-flex align-items-center gap-2 border-bottom pms-border-slate-200-80 pms-pb-3 overflow-x-auto scrollbar-none">
        <button type="button" class="audit-subtab-btn active d-inline-flex align-items-center gap-2 pms-px-3-5 py-2 rounded-3 pms-text-xs fw-bold pms-transition-all pms-bg-slate-900 text-white shadow-sm pms-cursor-pointer" onclick="switchRoomSubView('view-room-inventory', this)">
          <i class="fa-solid fa-bed"></i> Occupied Rooms
          <span class="subtab-count-badge d-inline-flex align-items-center justify-content-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-white-20 text-white">{{ $occupiedRoomsCount }}</span>
        </button>
        <button type="button" class="audit-subtab-btn d-inline-flex align-items-center gap-2 pms-px-3-5 py-2 rounded-3 pms-text-xs fw-bold pms-transition-all bg-white border pms-border-slate-200-80 pms-text-slate-600 pms-hover-text-slate-900 pms-hover-bg-slate-50 pms-cursor-pointer" onclick="switchRoomSubView('view-hk-history', this)">
          <i class="fa-solid fa-broom"></i> Today's Housekeeping History
          <span class="subtab-count-badge d-inline-flex align-items-center justify-content-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">{{ count($todayHousekeepingHistories) }}</span>
        </button>
        <button type="button" class="audit-subtab-btn d-inline-flex align-items-center gap-2 pms-px-3-5 py-2 rounded-3 pms-text-xs fw-bold pms-transition-all bg-white border pms-border-slate-200-80 pms-text-slate-600 pms-hover-text-slate-900 pms-hover-bg-slate-50 pms-cursor-pointer" onclick="switchRoomSubView('view-op-history', this)">
          <i class="fa-solid fa-sliders"></i> Today's Operational History
          <span class="subtab-count-badge d-inline-flex align-items-center justify-content-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200">{{ count($todayOperationalHistories) }}</span>
        </button>
      </div>

      <!-- SUBVIEW 1: OCCUPIED ROOMS -->
      <div id="view-room-inventory" class="room-subview pms-space-y-4">
        <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
          <div class="overflow-x-auto">
            <table class="na-table pms-text-xs">
              <thead>
                <tr class="pms-bg-slate-50-75 border-bottom pms-border-slate-200-70">
                  <th class="pms-py-3 pms-px-3-5 text-center fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider pms-w-12">SL</th>
                  <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Room</th>
                  <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Category</th>
                  <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Floor</th>
                  <th class="pms-py-3 pms-px-3-5 text-center fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Occupancy</th>
                  <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Guest &amp; Settle #</th>
                  <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Check-in</th>
                  <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Check-out</th>
                  <th class="pms-py-3 pms-px-3-5 text-center fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Operational Status</th>
                  <th class="pms-py-3 pms-px-3-5 text-center fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Housekeeping</th>
                  <th class="pms-py-3 pms-px-3-5 text-end fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Rate / Day</th>
                </tr>
              </thead>
              <tbody id="rooms-tbody" class="pms-divide-y pms-divide-slate-100 bg-white">
                @php
                  $displayOccupiedRooms = isset($occupiedRooms) ? $occupiedRooms : $allRooms->filter(function($rm) use ($activeBookingsByRoom, $activeMaintenanceRooms) {
                    return $activeBookingsByRoom->has($rm->id) && !in_array($rm->id, $activeMaintenanceRooms ?? []);
                  });
                @endphp
                @forelse($displayOccupiedRooms as $idx => $rm)
                  @php
                    $cleanNum = 'R' . preg_replace('/^r[-_\s]?/i', '', trim($rm->room_number));
                    $isMaint = in_array($rm->id, $activeMaintenanceRooms ?? []);
                    $activeBooking = $activeBookingsByRoom->get($rm->id);
                    $isOccupied = ($activeBooking && !$isMaint);

                    // Housekeeping State
                    $latestHk = $rm->housekeepingHistories ? $rm->housekeepingHistories->sortByDesc('id')->first() : null;
                    $hkName = $latestHk?->housekeepingStatus?->name ?? ($latestHk?->housekeepingState?->name ?? 'Clean');
                    $hkRaw = strtolower($hkName);
                    $isDirty = str_contains($hkRaw, 'dirty') || str_contains($hkRaw, 'cleaning') || str_contains($hkRaw, 'touch up');

                    // Operational State
                    $latestOp = $rm->operationalHistories ? $rm->operationalHistories->sortByDesc('id')->first() : null;
                    $opName = $latestOp?->operationalStatus?->name ?? 'Active';
                    $isOpBlocked = (bool)preg_match('/block|blok|maintenance|order/i', $opName);

                    $n = $activeBooking ? max(1, (int)$activeBooking->total_nights) : 1;
                    $dayRate = $activeBooking ? (float)($activeBooking->room_rate ?: ($activeBooking->total_amount / $n)) : 0.00;

                    $filterType = $isMaint ? 'maintenance' : ($isOccupied ? 'occupied' : 'vacant');
                    $rmPart = preg_replace('/^r[-_\s]?/i', '', trim($rm->room_number)) ?: '100';
                    $activeSettleNo = $activeBooking ? ($activeBooking->settle_number ?: ($activeBooking->folio_number ?: ($activeBooking->primary_booking_id ?: ('SET-' . $rmPart . '-' . $activeBooking->id)))) : '-';
                  @endphp
                  <tr class="room-row pms-hover-bg-slate-50-80 pms-transition-colors" data-type="{{ $filterType }}" data-dirty="{{ $isDirty ? '1' : '0' }}">
                    <td class="pms-py-3 pms-px-3-5 text-center fw-bold pms-text-slate-500 font-monospace pms-text-11px">
                      {{ $idx + 1 }}
                    </td>
                    <td class="pms-py-3 pms-px-3-5 text-nowrap">
                      <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-bg-indigo-50 border pms-border-indigo-100 pms-text-indigo-700 fw-bold font-monospace pms-text-11px">
                        {{ $cleanNum }}
                      </span>
                    </td>
                    <td class="pms-py-3 pms-px-3-5 fw-semibold pms-text-slate-800">
                      {{ $rm->categoryRelation?->name ?? 'Standard' }}
                    </td>
                    <td class="pms-py-3 pms-px-3-5 pms-text-slate-500">
                      Floor {{ $rm->floorRelation?->floor ?? '1' }}
                    </td>
                    <!-- Occupancy Status -->
                    <td class="pms-py-3 pms-px-3-5 text-center text-nowrap">
                      @if($isMaint)
                        <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200">
                          <i class="fa-solid fa-wrench pms-text-9px"></i> Maintenance
                        </span>
                      @elseif($isOccupied)
                        <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200">
                          <i class="fa-solid fa-door-closed pms-text-9px"></i> Occupied
                        </span>
                      @else
                        <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">
                          <i class="fa-solid fa-door-open pms-text-9px"></i> Vacant
                        </span>
                      @endif
                    </td>
                    <!-- Guest & Settle # -->
                    <td class="pms-py-3 pms-px-3-5">
                      @if($isOccupied && $activeBooking)
                        @php
                          $roomGroup = isset($activeBookingsGroupedByRoom) ? $activeBookingsGroupedByRoom->get($rm->id, collect([$activeBooking])) : collect([$activeBooking]);
                          $allOccNames = $roomGroup->map(fn($b) => ($b->guest?->title?->name ? $b->guest->title->name . ' ' : '') . ($b->guest?->guest_name ?? 'Guest'))->filter()->unique()->values();
                          $primaryOccName = $allOccNames->first() ?? 'Guest';
                          $extraOccCount = $allOccNames->count() - 1;
                        @endphp
                        <div class="fw-bold pms-text-slate-900 lh-sm d-flex align-items-center pms-gap-1-5 flex-wrap" title="{{ $allOccNames->implode(', ') }}">
                          <span>{{ $primaryOccName }}</span>
                          @if($extraOccCount > 0)
                            <span class="pms-px-1-5 pms-py-0-5 rounded-pill pms-text-9px fw-bolder pms-bg-indigo-100 pms-text-indigo-700 border pms-border-indigo-200 d-inline-flex align-items-center pms-gap-0-5" title="{{ $allOccNames->implode(', ') }}">
                              <i class="fa-solid fa-user-plus pms-text-8px"></i> +{{ $extraOccCount }} Guest{{ $extraOccCount > 1 ? 's' : '' }}
                            </span>
                          @endif
                        </div>
                        <div class="pms-text-10px pms-text-indigo-600 font-monospace fw-bold pms-mt-0-5">
                          {{ $activeSettleNo }}
                        </div>
                      @elseif($isMaint)
                        <span class="pms-text-amber-700 fw-semibold pms-text-xs">Out of Service</span>
                      @else
                        <span class="pms-text-slate-400 pms-text-xs">Available</span>
                      @endif
                    </td>
                    <!-- Check-in -->
                    <td class="pms-py-3 pms-px-3-5 pms-text-slate-600 text-nowrap">
                      {{ ($isOccupied && $activeBooking && $activeBooking->reserve_date) ? \Carbon\Carbon::parse($activeBooking->reserve_date)->format('d M Y') : '-' }}
                    </td>
                    <!-- Check-out -->
                    <td class="pms-py-3 pms-px-3-5 pms-text-slate-600 text-nowrap">
                      {{ ($isOccupied && $activeBooking && $activeBooking->checkout_date) ? \Carbon\Carbon::parse($activeBooking->checkout_date)->format('d M Y') : '-' }}
                    </td>
                    <!-- Operational Status -->
                    <td class="pms-py-3 pms-px-3-5 text-center text-nowrap">
                      @if($isOpBlocked)
                        <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200">
                          <i class="fa-solid fa-ban pms-text-9px"></i> {{ $opName }}
                        </span>
                      @else
                        <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">
                          <i class="fa-solid fa-circle-check pms-text-9px"></i> {{ $opName }}
                        </span>
                      @endif
                    </td>
                    <!-- Housekeeping -->
                    <td class="pms-py-3 pms-px-3-5 text-center text-nowrap">
                      @if($isDirty)
                        <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200">
                          <i class="fa-solid fa-broom pms-text-9px"></i> {{ $hkName }}
                        </span>
                      @else
                        <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">
                          <i class="fa-solid fa-check pms-text-9px"></i> {{ $hkName }}
                        </span>
                      @endif
                    </td>
                    <!-- Daily Rate -->
                    <td class="pms-py-3 pms-px-3-5 text-end fw-bold font-monospace pms-text-slate-800 text-nowrap">
                      @if($dayRate > 0)
                        ₹ {{ number_format(round($dayRate), 0) }}
                      @else
                        <span class="pms-text-slate-400 fw-normal">-</span>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="11" class="py-5 px-3 text-center pms-text-slate-500">
                      <i class="fa-solid fa-door-open pms-text-3xl pms-text-slate-300 mb-2 d-block"></i>
                      No rooms are currently occupied on this date ({{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}).
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- SUBVIEW 2: TODAY'S HOUSEKEEPING HISTORIES -->
      <div id="view-hk-history" class="room-subview pms-space-y-4 d-none">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
          <div>
            <h4 class="pms-text-xs fw-bold pms-text-slate-900 text-uppercase pms-tracking-wider">Today's Housekeeping History Logs</h4>
            <p class="pms-text-11px pms-text-slate-500 pms-mt-0-5">Housekeeping states, cleaning events, and inspections recorded on this date.</p>
          </div>
          <span class="d-inline-flex align-items-center pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200">
            {{ count($todayHousekeepingHistories) }} Record(s) Logged
          </span>
        </div>

        <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
          <div class="overflow-x-auto">
            <table class="na-table pms-text-xs">
              <thead>
                <tr class="pms-bg-slate-50-75 border-bottom pms-border-slate-200-70">
                  <th class="pms-py-3 pms-px-3-5 text-center fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider pms-w-12">SL</th>
                  <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider pms-w-32">Time / Date</th>
                  <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Room Number</th>
                  <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Category</th>
                  <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Floor</th>
                  <th class="pms-py-3 pms-px-3-5 text-center fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Housekeeping State</th>
                  <th class="pms-py-3 pms-px-3-5 text-center fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Task Status</th>
                  <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Start Time</th>
                  <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Completion Time</th>
                </tr>
              </thead>
              <tbody class="pms-divide-y pms-divide-slate-100 bg-white">
                @forelse($todayHousekeepingHistories as $hkIdx => $hk)
                  @php
                    $rmNum = $hk->room?->room_number ? ('R' . preg_replace('/^r[-_\s]?/i', '', trim($hk->room->room_number))) : 'Room #' . $hk->room_id;
                    $stateName = $hk->housekeepingStatus?->name ?? 'Clean';
                    $stateRaw = strtolower($stateName);
                    $isDirtyState = str_contains($stateRaw, 'dirty') || str_contains($stateRaw, 'cleaning') || str_contains($stateRaw, 'touch up');
                  @endphp
                  <tr class="pms-hover-bg-slate-50-80 pms-transition-colors">
                    <td class="pms-py-3 pms-px-3-5 text-center fw-bold pms-text-slate-500 font-monospace pms-text-11px">
                      {{ $hkIdx + 1 }}
                    </td>
                    <td class="pms-py-3 pms-px-3-5 font-monospace pms-text-slate-700 text-nowrap">
                      {{ $hk->created_at ? $hk->created_at->format('h:i A') : '-' }}
                      <span class="d-block pms-text-10px pms-text-slate-400">{{ $hk->created_at ? $hk->created_at->format('d M Y') : '' }}</span>
                    </td>
                    <td class="pms-py-3 pms-px-3-5 text-nowrap">
                      <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-bg-indigo-50 border pms-border-indigo-100 pms-text-indigo-700 fw-bold font-monospace pms-text-11px">
                        {{ $rmNum }}
                      </span>
                    </td>
                    <td class="pms-py-3 pms-px-3-5 fw-semibold pms-text-slate-800">
                      {{ $hk->room?->categoryRelation?->name ?? 'Standard' }}
                    </td>
                    <td class="pms-py-3 pms-px-3-5 pms-text-slate-500">
                      Floor {{ $hk->room?->floorRelation?->floor ?? '1' }}
                    </td>
                    <td class="pms-py-3 pms-px-3-5 text-center text-nowrap">
                      @if($isDirtyState)
                        <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200">
                          <i class="fa-solid fa-broom pms-text-9px"></i> {{ $stateName }}
                        </span>
                      @else
                        <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">
                          <i class="fa-solid fa-circle-check pms-text-9px"></i> {{ $stateName }}
                        </span>
                      @endif
                    </td>
                    <td class="pms-py-3 pms-px-3-5 text-center text-nowrap">
                      @if(strtolower($hk->status) === 'complete' || strtolower($hk->status) === 'completed')
                        <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">
                          <i class="fa-solid fa-check pms-text-9px"></i> Complete
                        </span>
                      @else
                        <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200">
                          <i class="fa-solid fa-clock pms-text-9px"></i> {{ ucfirst($hk->status ?? 'Pending') }}
                        </span>
                      @endif
                    </td>
                    <td class="pms-py-3 pms-px-3-5 font-monospace pms-text-slate-600 text-nowrap">
                      {{ $hk->start_time ? \Carbon\Carbon::parse($hk->start_time)->format('h:i A') : '-' }}
                    </td>
                    <td class="pms-py-3 pms-px-3-5 font-monospace pms-text-slate-600 text-nowrap">
                      {{ $hk->completion_time ? \Carbon\Carbon::parse($hk->completion_time)->format('h:i A') : '-' }}
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="9" class="py-5 px-3 text-center pms-text-slate-500">
                      <i class="fa-solid fa-broom pms-text-3xl pms-text-slate-300 mb-2 d-block"></i>
                      No housekeeping history logs recorded for this date ({{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}).
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- SUBVIEW 3: TODAY'S OPERATIONAL HISTORIES -->
      <div id="view-op-history" class="room-subview pms-space-y-4 d-none">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
          <div>
            <h4 class="pms-text-xs fw-bold pms-text-slate-900 text-uppercase pms-tracking-wider">Today's Operational History Logs</h4>
            <p class="pms-text-11px pms-text-slate-500 pms-mt-0-5">Operational status changes (Active, In-Service, Out of Order, Blocked) logged on this date.</p>
          </div>
          <span class="d-inline-flex align-items-center pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200">
            {{ count($todayOperationalHistories) }} Record(s) Logged
          </span>
        </div>

        <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
          <div class="overflow-x-auto">
            <table class="na-table pms-text-xs">
              <thead>
                <tr class="pms-bg-slate-50-75 border-bottom pms-border-slate-200-70">
                  <th class="pms-py-3 pms-px-3-5 text-center fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider pms-w-12">SL</th>
                  <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider pms-w-32">Time / Date</th>
                  <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Room Number</th>
                  <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Category</th>
                  <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Floor</th>
                  <th class="pms-py-3 pms-px-3-5 text-center fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Operational Status</th>
                  <th class="pms-py-3 pms-px-3-5 text-center fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Room Model State</th>
                </tr>
              </thead>
              <tbody class="pms-divide-y pms-divide-slate-100 bg-white">
                @forelse($todayOperationalHistories as $opIdx => $op)
                  @php
                    $rmNum = $op->room?->room_number ? ('R' . preg_replace('/^r[-_\s]?/i', '', trim($op->room->room_number))) : 'Room #' . $op->room_id;
                    $opStatusName = $op->operationalStatus?->name ?? 'Active';
                    $isOpBlocked = (bool)preg_match('/block|blok|maintenance|order/i', $opStatusName);
                    $roomStatus = $op->room?->status ?? 'Active';
                  @endphp
                  <tr class="pms-hover-bg-slate-50-80 pms-transition-colors">
                    <td class="pms-py-3 pms-px-3-5 text-center fw-bold pms-text-slate-500 font-monospace pms-text-11px">
                      {{ $opIdx + 1 }}
                    </td>
                    <td class="pms-py-3 pms-px-3-5 font-monospace pms-text-slate-700 text-nowrap">
                      {{ $op->created_at ? $op->created_at->format('h:i A') : '-' }}
                      <span class="d-block pms-text-10px pms-text-slate-400">{{ $op->created_at ? $op->created_at->format('d M Y') : '' }}</span>
                    </td>
                    <td class="pms-py-3 pms-px-3-5 text-nowrap">
                      <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-bg-indigo-50 border pms-border-indigo-100 pms-text-indigo-700 fw-bold font-monospace pms-text-11px">
                        {{ $rmNum }}
                      </span>
                    </td>
                    <td class="pms-py-3 pms-px-3-5 fw-semibold pms-text-slate-800">
                      {{ $op->room?->categoryRelation?->name ?? 'Standard' }}
                    </td>
                    <td class="pms-py-3 pms-px-3-5 pms-text-slate-500">
                      Floor {{ $op->room?->floorRelation?->floor ?? '1' }}
                    </td>
                    <td class="pms-py-3 pms-px-3-5 text-center text-nowrap">
                      @if($isOpBlocked)
                        <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200">
                          <i class="fa-solid fa-ban pms-text-9px"></i> {{ $opStatusName }}
                        </span>
                      @else
                        <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">
                          <i class="fa-solid fa-circle-check pms-text-9px"></i> {{ $opStatusName }}
                        </span>
                      @endif
                    </td>
                    <td class="pms-py-3 pms-px-3-5 text-center text-nowrap">
                      @if(strtolower($roomStatus) === 'active')
                        <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">
                          Active
                        </span>
                      @else
                        <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-slate-100 pms-text-slate-600 border pms-border-slate-200">
                          {{ $roomStatus }}
                        </span>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="7" class="py-5 px-3 text-center pms-text-slate-500">
                      <i class="fa-solid fa-sliders pms-text-3xl pms-text-slate-300 mb-2 d-block"></i>
                      No operational history changes recorded for this date ({{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}).
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB 3: STORE INWARD STOCK (Purchases / Received Stock with amounts) -->
    <div id="tab-stores-inward" class="audit-tab-pane pms-space-y-4 d-none">
      <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
        <!-- Table Header Toolbar -->
        <div class="p-3 border-bottom pms-border-slate-200-80 d-flex flex-wrap align-items-center justify-content-between pms-gap-3 pms-bg-slate-50-50">
          <div class="d-flex align-items-center pms-gap-2-5">
            <div class="pms-w-8 pms-h-8 rounded-2 pms-bg-amber-500-10 pms-text-amber-600 d-flex align-items-center justify-content-center fw-bold pms-text-sm">
              <i class="fa-solid fa-boxes-stacked"></i>
            </div>
            <div>
              <h3 class="pms-text-xs fw-bold pms-text-slate-800">Store Inward Stock Purchases</h3>
              <p class="pms-text-11px pms-text-slate-500">Incoming stock received with entered amounts on {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}</p>
            </div>
          </div>
          <div class="d-flex align-items-center pms-gap-3">
            <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 py-1 rounded-3 pms-text-xs fw-bold pms-bg-amber-50 pms-text-amber-800 border pms-border-amber-200-80">
              Total Inward Amount: <strong class="font-monospace">₹ {{ number_format(round($totalInwardAmount), 0) }}</strong>
            </span>
            <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-3 pms-text-xs fw-semibold pms-bg-slate-100 pms-text-slate-700">
              {{ count($inwardStockMovements) }} Entries
            </span>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="na-table pms-text-xs">
            <thead>
              <tr class="pms-bg-slate-50-75 border-bottom pms-border-slate-200-70">
                <th class="pms-py-3 pms-px-3-5 text-center fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider pms-w-12">SL</th>
                <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Time</th>
                <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Dish / Item Name</th>
                <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Reference / Inv #</th>
                <th class="pms-py-3 pms-px-3-5 text-center fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Quantity / Plates Added</th>
                <th class="pms-py-3 pms-px-3-5 text-end fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Unit Cost</th>
                <th class="pms-py-3 pms-px-3-5 text-end fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Inward Amount</th>
                <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Receiver / Staff</th>
                <th class="pms-py-3 pms-px-3-5 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Remarks</th>
              </tr>
            </thead>
            <tbody class="pms-divide-y pms-divide-slate-100 bg-white">
              @forelse($inwardStockMovements as $idx => $m)
                @php
                  $itemName = $m->posItem?->name ?? ($m->item?->name ?? 'Kitchen Provision');
                @endphp
                <tr class="pms-hover-bg-slate-50-70 pms-transition-colors">
                  <td class="pms-py-3 pms-px-3-5 text-center font-monospace pms-text-slate-500">{{ $idx + 1 }}</td>
                  <td class="pms-py-3 pms-px-3-5 text-nowrap font-monospace pms-text-slate-600">
                    {{ $m->created_at ? $m->created_at->format('h:i A') : '-' }}
                  </td>
                  <td class="pms-py-3 pms-px-3-5 fw-bold pms-text-slate-900 text-nowrap">
                    <span class="d-inline-flex align-items-center pms-gap-1-5">
                      <span class="pms-w-2 pms-h-2 rounded-pill pms-bg-amber-500"></span>
                      {{ $itemName }}
                    </span>
                  </td>
                  <td class="pms-py-3 pms-px-3-5 font-monospace pms-text-slate-700 text-nowrap">
                    {{ $m->reference_no ?: '-' }}
                  </td>
                  <td class="pms-py-3 pms-px-3-5 text-center text-nowrap">
                    <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">
                      +{{ $m->quantity }} Plates
                    </span>
                  </td>
                  <td class="pms-py-3 pms-px-3-5 text-end font-monospace pms-text-slate-600 text-nowrap">
                    {{ $m->unit_cost ? '₹ ' . number_format(round($m->unit_cost), 0) : '-' }}
                  </td>
                  <td class="pms-py-3 pms-px-3-5 text-end font-monospace fw-bold pms-text-slate-900 text-nowrap">
                    ₹ {{ number_format(round($m->total_cost), 0) }}
                  </td>
                  <td class="pms-py-3 pms-px-3-5 pms-text-slate-700 text-nowrap">
                    {{ $m->performed_by ?: '-' }}
                  </td>
                  <td class="pms-py-3 pms-px-3-5 pms-text-slate-500 pms-max-w-xs text-truncate" title="{{ $m->remarks }}">
                    {{ $m->remarks ?: '-' }}
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="9" class="py-5 px-3 text-center pms-text-slate-500">
                    <i class="fa-solid fa-boxes-stacked pms-text-3xl pms-text-slate-300 mb-2 d-block"></i>
                    No store inward stock purchases with entered amounts recorded for this date ({{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}).
                  </td>
                </tr>
              @endforelse
            </tbody>
            @if(count($inwardStockMovements) > 0)
            <tfoot class="pms-bg-slate-50-80 fw-bold border-top pms-border-slate-200">
              <tr>
                <td colspan="6" class="pms-py-3 pms-px-3-5 text-end text-uppercase pms-tracking-wider pms-text-slate-600">Total Store Inward Purchases:</td>
                <td class="pms-py-3 pms-px-3-5 text-end font-monospace pms-text-amber-900">₹ {{ number_format(round($totalInwardAmount), 0) }}</td>
                <td colspan="2"></td>
              </tr>
            </tfoot>
            @endif
          </table>
        </div>
      </div>
    </div>



    @if($isToday)
    <!-- SIMPLE COMPLETE / RE-AUDIT MODAL -->
    <div class="modal-backdrop d-none position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 overflow-y-auto" id="modal-complete-audit">
      <div class="position-relative w-100 pms-max-w-md bg-white rounded-4 shadow-lg border pms-border-slate-200-80 overflow-hidden pms-my-8">
        <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 px-4 py-3 d-flex align-items-center justify-content-between text-white">
          <h3 class="pms-text-base fw-bold d-flex align-items-center gap-2 text-white">
            <i class="fa-solid fa-rotate"></i> {{ $existingAudit ? 'Re-Run & Update Today\'s Night Audit' : 'Complete Today\'s Night Audit' }}
          </h3>
          <button type="button" onclick="closeCompleteAuditModal()" class="pms-w-8 pms-h-8 rounded-2 d-flex align-items-center justify-content-center pms-text-white-80 pms-hover-text-white pms-hover-bg-white-10 pms-transition-colors pms-text-xl lh-1 pms-cursor-pointer">&times;</button>
        </div>

        <div class="p-4 pms-space-y-4">
          <div class="pms-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-p-3-5 pms-text-xs pms-space-y-2">
            <div class="d-flex align-items-center justify-content-between">
              <span class="pms-text-slate-500">Audit Date:</span>
              <strong class="fw-bold pms-text-slate-900">{{ \Carbon\Carbon::parse($today)->format('d M Y') }}</strong>
            </div>
            <div class="d-flex align-items-center justify-content-between">
              <span class="pms-text-slate-500">Total Collections:</span>
              <strong class="font-monospace fw-bold pms-text-emerald-600">₹ {{ number_format(round($totalPayments), 0) }}</strong>
            </div>
            <div class="d-flex align-items-center justify-content-between">
              <span class="pms-text-slate-500">Occupancy:</span>
              <strong class="fw-bold pms-text-indigo-600">{{ $occupancyRate }}% ({{ $occupiedRoomsCount }} Rooms)</strong>
            </div>
            <div class="d-flex align-items-center justify-content-between">
              <span class="pms-text-slate-500">Unsettled Balance:</span>
              <strong class="font-monospace fw-bold pms-text-rose-600">₹ {{ number_format(round($totalUnsettledAmount), 0) }}</strong>
            </div>
            @if($totalInwardAmount > 0)
            <div class="d-flex align-items-center justify-content-between">
              <span class="pms-text-slate-500">Store Inward Purchases:</span>
              <strong class="font-monospace fw-bold pms-text-amber-600">₹ {{ number_format(round($totalInwardAmount), 0) }} ({{ count($inwardStockMovements) }})</strong>
            </div>
            @endif
            <div class="d-flex align-items-center justify-content-between pt-1 border-top pms-border-slate-200-70">
              <span class="pms-text-slate-500 fw-bold">Total Bill Amount:</span>
              <strong class="font-monospace fw-bold pms-text-slate-900">₹ {{ number_format(round($totalBookingsBill), 0) }}</strong>
            </div>
          </div>

          @if(($activeDiningTablesCount ?? 0) > 0)
            <div class="pms-bg-amber-50 border pms-border-amber-200 rounded-3 pms-p-3 pms-text-xs pms-text-amber-800 d-flex align-items-start pms-gap-2-5">
              <i class="fa-solid fa-triangle-exclamation pms-text-amber-600 pms-text-sm pms-mt-0-5 flex-shrink-0"></i>
              <div>
                <strong class="fw-bold pms-text-amber-900">Active Dining Notice:</strong>
                <div>{{ $activeDiningTablesCount }} table(s) have {{ $activeDiningKotsCount }} unbilled running KOT(s) (₹ {{ number_format(round($activeDiningTotal), 0) }}). Unsettled running KOTs will remain pending until billed in POS.</div>
              </div>
            </div>
          @endif

          <form id="form-complete-audit" onsubmit="submitNightAudit(event)" class="pms-space-y-4">
            <input type="hidden" name="audit_date" value="{{ $today }}">

            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">
                Auditor Name:
              </label>
              <input type="text" 
                     name="auditor_name" 
                     class="w-100 pms-px-3-5 py-2 border pms-border-slate-300 rounded-3 pms-text-xs fw-bold pms-text-slate-800 bg-white pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500" 
                     value="{{ auth()->user()?->name ?? 'Front Office Night Auditor' }}" 
                     required>
            </div>

            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">
                Closing Remarks:
              </label>
              <textarea name="remarks" 
                        rows="2" 
                        class="w-100 pms-px-3-5 py-2 border pms-border-slate-300 rounded-3 pms-text-xs pms-text-slate-800 bg-white pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-resize-y" 
                        placeholder="Closing notes (optional)...">{{ $existingAudit?->remarks ?? '' }}</textarea>
            </div>

            <div class="d-flex align-items-center justify-content-end pms-gap-2-5 pt-2">
              <button type="button" onclick="closeCompleteAuditModal()" class="px-3 py-2 rounded-3 border pms-border-slate-300 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-semibold shadow-sm pms-transition-all pms-cursor-pointer">
                Cancel
              </button>
              <button type="submit" id="btn-submit-audit" class="d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-transition-all pms-cursor-pointer">
                <i class="fa-solid fa-check"></i> Finalize &amp; Save
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
    @endif

<!-- PRINT REPORT CONTENT (FRONT OFFICE NIGHT AUDIT REPORT) -->
<div id="printable-night-audit-report" class="d-none d-print-block">
  <div class="w-100 mx-auto pms-font-sans p-0 pms-text-slate-900 pms-box-border">
    
    <!-- Header with Hotel Identity -->
    <div class="d-flex justify-content-between align-items-start pms-border-b-2 pms-border-indigo-700 pms-pb-3 pms-mb-3-5">
      <div>
        <h1 class="m-0 pms-text-xl fw-bolder pms-text-indigo-950 text-uppercase pms-tracking-wide">Hotel Sagar Sonnet</h1>
        <div class="pms-text-11px pms-text-slate-600 mt-1">Luxury Hospitality &amp; Premium Suites &bull; Front Office Night Audit</div>
        <div class="pms-text-10px pms-text-slate-500 pms-mt-0-5">Station Road &bull; Front Desk Management System</div>
      </div>
      <div class="text-end">
        <div class="pms-text-sm fw-bolder pms-text-indigo-700 text-uppercase pms-tracking-wide">FRONT OFFICE NIGHT AUDIT REPORT</div>
        <div class="pms-text-11px font-monospace fw-bold pms-text-slate-900 mt-1">
          Audit Date: {{ \Carbon\Carbon::parse($selectedDate)->format('d F Y') }} ({{ \Carbon\Carbon::parse($selectedDate)->format('l') }})
        </div>
        <div class="pms-text-10px pms-text-slate-500 pms-mt-0-5">
          Auditor: <strong>{{ $existingAudit?->auditor_name ?? auth()->user()?->name ?? 'Front Office Night Auditor' }}</strong> &bull; Status: <strong class="pms-text-emerald-700">{{ $existingAudit ? 'AUDIT COMPLETED' : 'LIVE AUDIT' }}</strong>
        </div>
      </div>
    </div>

    <!-- 4 Front Office KPI Summary Cards (Exactly matching Front Office screen) -->
    <div class="print-avoid-break bs-grid pms-grid-cols-4 pms-gap-2-5 mb-3">
      <div class="border pms-border-slate-300 pms-border-l-4 pms-border-l-emerald-500 rounded-2 pms-p-2-5 bg-white">
        <div class="pms-text-9px fw-bold pms-text-slate-600 text-uppercase">TOTAL AMOUNT</div>
        <div class="pms-text-base fw-bolder pms-text-emerald-600 font-monospace pms-mt-0-5">₹ {{ number_format(round($totalPayments), 0) }}</div>
        <div class="pms-text-8-5px pms-text-slate-500 pms-mt-0-5">Total Collections: ₹ {{ number_format(round($totalPayments), 0) }}</div>
      </div>
      <div class="border pms-border-slate-300 pms-border-l-4 pms-border-l-indigo-600 rounded-2 pms-p-2-5 bg-white">
        <div class="pms-text-9px fw-bold pms-text-slate-600 text-uppercase">ROOM OCCUPANCY</div>
        <div class="pms-text-base fw-bolder pms-text-indigo-700 font-monospace pms-mt-0-5">{{ number_format($occupancyRate, 1) }}%</div>
        <div class="pms-text-8-5px pms-text-slate-500 pms-mt-0-5">Occupied: {{ $occupiedRoomsCount }} &bull; Vacant: {{ $vacantRoomsCount }} &bull; Total: {{ $totalRoomsCount }}</div>
      </div>
      <div class="border pms-border-slate-300 pms-border-l-4 pms-border-l-rose-600 rounded-2 pms-p-2-5 bg-white">
        <div class="pms-text-9px fw-bold pms-text-slate-600 text-uppercase">UNSETTLED BALANCE</div>
        <div class="pms-text-base fw-bolder {{ $totalUnsettledAmount > 0.01 ? 'pms-text-rose-700' : 'pms-text-emerald-700' }} font-monospace pms-mt-0-5">₹ {{ number_format(round($totalUnsettledAmount), 0) }}</div>
        <div class="pms-text-8-5px {{ $totalUnsettledAmount > 0.01 ? 'pms-text-rose-700' : 'pms-text-slate-500' }} pms-mt-0-5">{{ $unsettledBookingsCount }} unsettled booking(s) pending</div>
      </div>
      <div class="border pms-border-slate-300 pms-border-l-4 pms-border-l-purple-600 rounded-2 pms-p-2-5 bg-white">
        <div class="pms-text-9px fw-bold pms-text-slate-600 text-uppercase">SETTLED BALANCE</div>
        <div class="pms-text-base fw-bolder pms-text-purple-700 font-monospace pms-mt-0-5">₹ {{ number_format(round(max(0, $totalBookingsBill - $totalUnsettledAmount)), 0) }}</div>
        <div class="pms-text-8-5px pms-text-slate-500 pms-mt-0-5">{{ $settledBookingsCount }} settled booking(s) cleared</div>
      </div>
    </div>

    <!-- Collections by Payment Mode Strip -->
    <div class="print-avoid-break d-flex align-items-center justify-content-between gap-2 pms-p-2-5 pms-bg-slate-50 border pms-border-slate-300 rounded-2 pms-text-8-5px mb-3">
      <div><span class="pms-text-slate-500 fw-semibold text-uppercase pms-text-7-5px d-block">CASH</span> <strong class="font-monospace pms-text-slate-900 fw-bold">₹ {{ number_format(round($cashCollection ?? 0), 0) }}</strong></div>
      <div class="border-start pms-border-slate-300 pms-pl-2-5"><span class="pms-text-slate-500 fw-semibold text-uppercase pms-text-7-5px d-block">UPI / QR</span> <strong class="font-monospace pms-text-slate-900 fw-bold">₹ {{ number_format(round($upiCollection ?? 0), 0) }}</strong></div>
      <div class="border-start pms-border-slate-300 pms-pl-2-5"><span class="pms-text-slate-500 fw-semibold text-uppercase pms-text-7-5px d-block">CARD</span> <strong class="font-monospace pms-text-slate-900 fw-bold">₹ {{ number_format(round($cardCollection ?? 0), 0) }}</strong></div>
      <div class="border-start pms-border-slate-300 pms-pl-2-5"><span class="pms-text-slate-500 fw-semibold text-uppercase pms-text-7-5px d-block">BANK TRANSFER</span> <strong class="font-monospace pms-text-slate-900 fw-bold">₹ {{ number_format(round($bankCollection ?? 0), 0) }}</strong></div>
      <div class="border-start pms-border-slate-300 pms-pl-2-5"><span class="pms-text-slate-500 fw-semibold text-uppercase pms-text-7-5px d-block">ADVANCE</span> <strong class="font-monospace pms-text-emerald-700 fw-bold">₹ {{ number_format(round($advancePayments ?? 0), 0) }}</strong></div>
      <div class="border-start pms-border-slate-300 pms-pl-2-5"><span class="pms-text-slate-500 fw-semibold text-uppercase pms-text-7-5px d-block">SETTLEMENTS</span> <strong class="font-monospace pms-text-indigo-700 fw-bold">₹ {{ number_format(round($settlementPayments ?? 0), 0) }}</strong></div>
      @if(isset($totalInwardAmount) && $totalInwardAmount > 0)
      <div class="border-start pms-border-slate-300 pms-pl-2-5"><span class="pms-text-slate-500 fw-semibold text-uppercase pms-text-7-5px d-block">STORE INWARD</span> <strong class="font-monospace pms-text-amber-800 fw-bold">₹ {{ number_format(round($totalInwardAmount), 0) }}</strong></div>
      @endif
    </div>

    <!-- Section 1: Today Payments (Booking Billings & Extra Services) -->
    <div class="mb-3">
      <div class="pms-text-11px fw-bolder text-uppercase pms-text-indigo-950 border-bottom pms-border-slate-300 pb-1 pms-mb-1-5 d-flex justify-content-between align-items-center">
        <span>Today Bookings &amp; Payments ({{ count($bookingLedgers) }})</span>
        <span class="pms-text-9-5px pms-text-slate-500 pms-normal-case">Reconciled Booking Accounts (₹ INR)</span>
      </div>
      <table class="print-table pms-text-8px w-100 pms-border-collapse pms-table-fixed">
        <thead>
          <tr>
            <th class="pms-w-6 text-center">SL</th>
            <th class="pms-w-18">BOOKING #</th>
            <th class="pms-w-16">ROOM(S)</th>
            <th class="pms-w-26">PRIMARY GUEST</th>
            <th class="pms-w-16">SETTLE #</th>
            <th class="pms-w-14">CHECK-IN</th>
            <th class="pms-w-14">CHECK-OUT</th>
            <th class="pms-w-12 text-center">STATUS</th>
            <th class="pms-w-14 text-end">ROOM BILL</th>
            <th class="pms-w-14 text-end">EXTRA SERV.</th>
            <th class="pms-w-16 text-end">TOTAL BILL</th>
            <th class="pms-w-14 text-end">PAID</th>
            <th class="pms-w-14 text-end">REMAINING</th>
            <th class="pms-w-14 text-center">SETTLE</th>
          </tr>
        </thead>
        <tbody>
          @forelse($bookingLedgers as $idx => $b)
            @php
              $rem = (float)($b['remaining_balance'] ?? $b['remaining_amount'] ?? 0);
              $pd = (float)($b['total_paid'] ?? $b['paid_amount'] ?? 0);
              $isSet = !empty($b['is_settled']) || ($rem <= 0.01);
              $validRoomsCol = collect($b['rooms'] ?? [])->filter(fn($r) => !empty($r['room_number']) && $r['room_number'] !== '-' && $r['room_number'] !== 'N/A');
              $roomsStr = $validRoomsCol->map(fn($r) => $r['room_number'] . ' (Fl ' . $r['floor'] . ')')->implode(', ');
              if (empty($roomsStr)) {
                $roomsStr = (!empty($b['room_number']) && $b['room_number'] !== '-' && $b['room_number'] !== 'N/A') ? $b['room_number'] : 'N/A';
              }
              $bkNoDisplay = (!empty($b['booking_number']) && $b['booking_number'] !== '-' && $b['booking_number'] !== 'N/A') ? $b['booking_number'] : 'N/A';
              $settleDisplay = (!empty($b['settle_number']) && $b['settle_number'] !== '-' && $b['settle_number'] !== 'N/A') ? $b['settle_number'] : ((!empty($b['folio_number']) && $b['folio_number'] !== '-' && $b['folio_number'] !== 'N/A') ? $b['folio_number'] : 'N/A');
              $inDateDisplay = (!empty($b['checkin_date']) && $b['checkin_date'] !== '-' && $b['checkin_date'] !== 'N/A') ? $b['checkin_date'] : 'N/A';
              $outDateDisplay = (!empty($b['checkout_date']) && $b['checkout_date'] !== '-' && $b['checkout_date'] !== 'N/A') ? $b['checkout_date'] : 'N/A';
            @endphp
            <tr>
              <td class="text-center font-monospace">{{ $idx + 1 }}</td>
              <td class="font-monospace fw-bold pms-text-indigo-700 text-nowrap text-truncate">{{ $bkNoDisplay }}</td>
              <td class="font-monospace fw-bold text-truncate text-nowrap">{{ $roomsStr }}</td>
              <td class="fw-bold text-truncate text-nowrap">
                {{ $b['primary_guest_name'] ?? $b['guest_name'] ?? 'Guest' }}
                @if(!empty($b['customer_gstin']))
                  <span class="d-block pms-text-7-5px font-monospace pms-text-amber-800">GSTIN: {{ $b['customer_gstin'] }}</span>
                @endif
                @if(($b['total_occupants'] ?? 1) > 1)
                  <span class="pms-text-7-5px pms-opacity-80 fw-semibold">(+{{ ($b['total_occupants'] ?? 1) - 1 }})</span>
                @endif
              </td>
              <td class="font-monospace fw-bold pms-text-8px pms-text-teal-700 text-nowrap text-truncate">{{ $settleDisplay }}</td>
              <td class="pms-text-8px pms-text-slate-600 text-nowrap">{{ $inDateDisplay }}</td>
              <td class="pms-text-8px pms-text-slate-600 text-nowrap">{{ $outDateDisplay }}</td>
              <td class="text-center pms-text-7-5px text-nowrap">{{ $b['stay_status'] ?? $b['status'] ?? 'Active' }}</td>
              <td class="text-end font-monospace fw-bold text-nowrap">₹ {{ number_format(round($b['room_charges'] ?? 0), 0) }}</td>
              <td class="text-end font-monospace fw-bold {{ ($b['extra_service_charges'] ?? 0) > 0 ? 'pms-text-amber-700' : 'pms-text-slate-400' }} text-nowrap">
                @if(($b['extra_service_charges'] ?? 0) > 0)
                  +₹ {{ number_format(round($b['extra_service_charges']), 0) }}
                @else
                  ₹ 0
                @endif
              </td>
              <td class="text-end font-monospace fw-bold text-nowrap">₹ {{ number_format(round($b['grand_total_bill'] ?? $b['total_bill'] ?? 0), 0) }}</td>
              <td class="text-end font-monospace pms-text-emerald-700 fw-bold text-nowrap">₹ {{ number_format(round($pd), 0) }}</td>
              <td class="text-end font-monospace fw-bold {{ $rem > 0.01 ? 'pms-text-rose-700' : 'pms-text-emerald-700' }} text-nowrap">₹ {{ number_format(round($rem), 0) }}</td>
              <td class="text-center pms-text-7-5px fw-bold {{ $isSet ? 'pms-text-emerald-700' : 'pms-text-rose-700' }} text-nowrap">
                {{ $isSet ? 'SETTLED' : 'UNSETTLED' }}
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="14" class="text-center pms-py-3-5 pms-text-slate-400">No booking records recorded for this date.</td>
            </tr>
          @endforelse
        </tbody>
        @if(count($bookingLedgers) > 0)
          <tfoot>
            <tr class="pms-bg-slate-50 fw-bold">
              <td colspan="8" class="text-end text-uppercase pms-text-8px pms-text-slate-500">TOTALS (ROOMS / EXTRA SERV / GRAND / PAID / REM):</td>
              <td class="text-end font-monospace pms-text-8-5px">₹ {{ number_format(round($totalRoomChargesAll), 0) }}</td>
              <td class="text-end font-monospace pms-text-8-5px pms-text-amber-700">+₹ {{ number_format(round($totalExtraChargesAll), 0) }}</td>
              <td class="text-end font-monospace pms-text-9px fw-bold">₹ {{ number_format(round($totalGrandBillAll), 0) }}</td>
              <td class="text-end font-monospace pms-text-8-5px pms-text-emerald-700">₹ {{ number_format(round($totalPaidAll), 0) }}</td>
              <td class="text-end font-monospace pms-text-8-5px {{ $totalRemainingAll > 0.01 ? 'pms-text-rose-700' : 'pms-text-emerald-700' }}">₹ {{ number_format(round($totalRemainingAll), 0) }}</td>
              <td class="text-center pms-text-8px {{ $unsettledBookingsCount > 0 ? 'pms-text-rose-700' : 'pms-text-emerald-700' }}">{{ $unsettledBookingsCount }} Due</td>
            </tr>
          </tfoot>
        @endif
      </table>
    </div>

    <!-- Section 2: Occupied Rooms (Summary & Tariffs) -->
    <div class="print-avoid-break mb-3">
      <div class="pms-text-11px fw-bolder text-uppercase pms-text-indigo-950 border-bottom pms-border-slate-300 pb-1 pms-mb-1-5 d-flex justify-content-between align-items-center">
        <span>Occupied Rooms ({{ $occupiedRoomsCount }})</span>
        <span class="pms-text-9-5px pms-text-slate-500 pms-normal-case">In-House Room Occupancy &amp; Rates</span>
      </div>
      <table class="print-table pms-text-8px w-100 pms-border-collapse pms-table-fixed">
        <thead>
          <tr>
            <th class="pms-w-6 text-center">SL</th>
            <th class="pms-w-11 text-center">ROOM</th>
            <th class="pms-w-22">CATEGORY</th>
            <th class="pms-w-14">FLOOR</th>
            <th class="pms-w-32">GUEST NAME</th>
            <th class="pms-w-18">SETTLE #</th>
            <th class="pms-w-16">CHECK-IN</th>
            <th class="pms-w-16">CHECK-OUT</th>
            <th class="pms-w-14 text-center">STAY</th>
            <th class="pms-w-22 text-center">HOUSEKEEPING</th>
            <th class="pms-w-20 text-end">DAY TARIFF</th>
          </tr>
        </thead>
        <tbody>
          @php
            $printOccupiedList = isset($occupiedRooms) ? $occupiedRooms : $allRooms->filter(function($rm) use ($activeBookingsByRoom, $activeMaintenanceRooms) {
              return $activeBookingsByRoom->has($rm->id) && !in_array($rm->id, $activeMaintenanceRooms ?? []);
            });
          @endphp
          @forelse($printOccupiedList as $pIdx => $rm)
            @php
              $cleanNum = 'R' . preg_replace('/^r[-_\s]?/i', '', trim($rm->room_number));
              $activeBooking = $activeBookingsByRoom->get($rm->id);
              $latestHk = $rm->housekeepingHistories ? $rm->housekeepingHistories->sortByDesc('id')->first() : null;
              $hkName = $latestHk?->housekeepingStatus?->name ?? 'Clean';
              $n = $activeBooking ? max(1, (int)$activeBooking->total_nights) : 1;
              $dayRate = $activeBooking ? (float)($activeBooking->room_rate ?: ($activeBooking->total_amount / $n)) : 0.00;
              $rmPart = preg_replace('/^r[-_\s]?/i', '', trim($rm->room_number)) ?: '100';
              $activeSettleDisplay = $activeBooking ? ($activeBooking->settle_number ?: ($activeBooking->folio_number ?: ($activeBooking->primary_booking_id ?: ('SET-' . $rmPart . '-' . $activeBooking->id)))) : '-';
              $pRoomGroup = isset($activeBookingsGroupedByRoom) ? $activeBookingsGroupedByRoom->get($rm->id, collect([$activeBooking])) : collect([$activeBooking]);
              $occGuest = $pRoomGroup->filter()->map(fn($b) => ($b->guest?->title?->name ? $b->guest->title->name . ' ' : '') . ($b->guest?->guest_name ?? 'Guest'))->unique()->implode(', ') ?: ($activeBooking ? 'Guest' : '-');
            @endphp
            <tr>
              <td class="text-center font-monospace">{{ $pIdx + 1 }}</td>
              <td class="text-center fw-bold font-monospace pms-text-indigo-700">{{ $cleanNum }}</td>
              <td class="text-truncate text-nowrap">{{ $rm->categoryRelation?->name ?? 'Standard' }}</td>
              <td>Floor {{ $rm->floorRelation?->floor ?? '1' }}</td>
              <td class="fw-bold text-truncate text-nowrap">{{ $occGuest }}</td>
              <td class="font-monospace fw-bold pms-text-8px pms-text-indigo-700 text-break">{{ $activeSettleDisplay }}</td>
              <td class="pms-text-8px pms-text-slate-600 text-nowrap">{{ $activeBooking?->reserve_date ? \Carbon\Carbon::parse($activeBooking->reserve_date)->format('d M Y') : '-' }}</td>
              <td class="pms-text-8px pms-text-slate-600 text-nowrap">{{ $activeBooking?->checkout_date ? \Carbon\Carbon::parse($activeBooking->checkout_date)->format('d M Y') : '-' }}</td>
              <td class="text-center pms-text-8px">{{ $activeBooking?->status ?? 'Active' }}</td>
              <td class="text-center fw-bold pms-text-8px">{{ $hkName }}</td>
              <td class="text-end font-monospace fw-bold text-nowrap">₹ {{ number_format(round($dayRate), 0) }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="11" class="text-center pms-py-3-5 pms-text-slate-400">No occupied rooms recorded on this date.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if(isset($inwardStockMovements) && $inwardStockMovements->count() > 0)
    <!-- Section: Store Inward Stock Purchases -->
    <div class="print-avoid-break mb-3">
      <div class="pms-text-11px fw-bolder text-uppercase pms-text-indigo-950 border-bottom pms-border-slate-300 pb-1 pms-mb-1-5 d-flex justify-content-between align-items-center">
        <span>Store Inward Stock Purchases ({{ $inwardStockMovements->count() }} Entries)</span>
        <span class="pms-text-9-5px fw-bold pms-text-amber-800 pms-normal-case">Total Inward: ₹ {{ number_format(round($totalInwardAmount), 0) }}</span>
      </div>
      <table class="print-table pms-text-8px w-100 pms-border-collapse pms-table-fixed">
        <thead>
          <tr>
            <th class="pms-w-6 text-center">SL</th>
            <th class="pms-w-16">TIME</th>
            <th class="pms-w-36">DISH / ITEM</th>
            <th class="pms-w-20">REF / INV #</th>
            <th class="pms-w-20 text-center">QTY / PLATES</th>
            <th class="pms-w-20 text-end">UNIT COST</th>
            <th class="pms-w-24 text-end">TOTAL AMOUNT</th>
            <th class="pms-w-28">PERFORMED BY</th>
            <th>REMARKS</th>
          </tr>
        </thead>
        <tbody>
          @foreach($inwardStockMovements as $idx => $m)
            @php
              $itemName = $m->posItem?->name ?? ($m->item?->name ?? 'Kitchen Provision');
            @endphp
            <tr>
              <td class="text-center">{{ $idx + 1 }}</td>
              <td>{{ $m->created_at ? $m->created_at->format('h:i A') : '-' }}</td>
              <td class="fw-bold pms-text-slate-800">{{ $itemName }}</td>
              <td class="font-monospace pms-text-slate-600">{{ $m->reference_no ?: '-' }}</td>
              <td class="text-center fw-bold pms-text-emerald-700">+{{ $m->quantity }} Plates</td>
              <td class="text-end font-monospace">{{ $m->unit_cost ? '₹ ' . number_format(round($m->unit_cost), 0) : '-' }}</td>
              <td class="text-end font-monospace fw-bold pms-text-slate-900">₹ {{ number_format(round($m->total_cost), 0) }}</td>
              <td>{{ $m->performed_by ?: '-' }}</td>
              <td class="pms-text-slate-600 text-truncate">{{ $m->remarks ?: '-' }}</td>
            </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr class="fw-bold pms-bg-slate-100">
            <td colspan="6" class="text-end text-uppercase">Total Store Inward Purchases:</td>
            <td class="text-end font-monospace pms-text-amber-900">₹ {{ number_format(round($totalInwardAmount), 0) }}</td>
            <td colspan="2"></td>
          </tr>
        </tfoot>
      </table>
    </div>
    @endif

    <!-- Auditor Remarks & Sign-off Footer -->
    <div class="print-avoid-break mt-4 pms-pt-2-5 border-top pms-border-slate-300">
      @if($existingAudit && $existingAudit->remarks)
        <div class="pms-text-10px pms-text-slate-600 mb-4 pms-bg-slate-50 p-2 border pms-border-slate-200 rounded-1">
          <strong>Closing Remarks:</strong> {{ $existingAudit->remarks }}
        </div>
      @endif

      <div class="d-flex justify-content-between align-items-end pms-mt-9">
        <div class="text-center pms-w-56">
          <div class="border-bottom pms-border-slate-900 pms-h-7-5 pms-mb-1-5"></div>
          <div class="pms-text-11px fw-bolder pms-text-slate-900">Night Auditor / Front Desk</div>
          <div class="pms-text-9-5px pms-text-slate-500">{{ $existingAudit?->auditor_name ?? auth()->user()?->name ?? 'Front Office Auditor' }}</div>
        </div>
        <div class="text-center pms-w-40 pms-text-9-5px pms-text-slate-500">
          Hotel Sagar Sonnet PMS<br>
          Verification Stamp
        </div>
        <div class="text-center pms-w-56">
          <div class="border-bottom pms-border-slate-900 pms-h-7-5 pms-mb-1-5"></div>
          <div class="pms-text-11px fw-bolder pms-text-slate-900">Duty Manager / General Manager</div>
          <div class="pms-text-9-5px pms-text-slate-500">Signature &amp; Verification</div>
        </div>
      </div>
    </div>

  </div>
</div>

</div>
</div>
</main>
@endsection

@push('scripts')
<script>
  function onKpiFilterClick(mode, kpiEl) {
    document.querySelectorAll('.na-kpi-card').forEach(c => c.classList.remove('kpi-active'));
    if (kpiEl) kpiEl.classList.add('kpi-active');

    if (mode === 'rooms') {
      switchAuditTab('tab-rooms', document.getElementById('nav-tab-rooms'));
      return;
    }
    if (mode === 'settled') {
      switchAuditTab('tab-payments', document.getElementById('nav-tab-settled'));
      filterLedgers('settled', false);
      return;
    }
    if (mode === 'unsettled') {
      switchAuditTab('tab-payments', document.getElementById('nav-tab-unsettled'));
      filterLedgers('unsettled', false);
      return;
    }
    switchAuditTab('tab-payments', document.getElementById('nav-tab-payments'));
    filterLedgers('all', false);
  }

  function filterLedgers(mode, showFilterBar) {
    const bar = document.getElementById('settled-filter-bar');
    if (bar) {
      bar.classList.toggle('d-none', !showFilterBar);
    }

    ['all', 'settled', 'unsettled', 'company'].forEach(k => {
      const p = document.getElementById('flt-pill-' + k);
      if (!p) return;
      if (k === mode) {
        p.classList.add('pms-ring-2', 'pms-ring-slate-900');
      } else {
        p.classList.remove('pms-ring-2', 'pms-ring-slate-900');
      }
    });

    const rows = document.querySelectorAll('#guests-tbody tr.guest-row');
    let sl = 0;
    let sumBill = 0;
    let sumPaid = 0;
    let sumRem = 0;
    let unsettledCnt = 0;

    rows.forEach(tr => {
      const isSettled = tr.getAttribute('data-settled') === '1';
      const isCompany = tr.getAttribute('data-company') === '1';
      const show = (mode === 'all') || (mode === 'settled' && isSettled) || (mode === 'unsettled' && !isSettled) || (mode === 'company' && isCompany);
      tr.style.display = show ? '' : 'none';
      if (show) {
        sl++;
        const slCell = tr.querySelector('.na-sl-cell');
        if (slCell) slCell.textContent = sl;
        sumBill += Number(tr.getAttribute('data-bill') || 0);
        sumPaid += Number(tr.getAttribute('data-paid') || 0);
        const rVal = Number(tr.getAttribute('data-rem') || 0);
        sumRem += rVal;
        if (!isSettled) unsettledCnt++;
      }
    });

    const fmtRs = n => '₹ ' + Math.round(n).toLocaleString('en-IN');
    const cEl = document.getElementById('na-visible-count');
    const bEl = document.getElementById('na-foot-bill');
    const pEl = document.getElementById('na-foot-paid');
    const rEl = document.getElementById('na-foot-rem');
    const sEl = document.getElementById('na-foot-status');
    if (cEl) cEl.textContent = sl;
    if (bEl) bEl.textContent = fmtRs(sumBill);
    if (pEl) pEl.textContent = fmtRs(sumPaid);
    if (rEl) rEl.textContent = fmtRs(sumRem);
    if (sEl) sEl.textContent = mode === 'settled' ? `${sl} Settled` : `${unsettledCnt} Unsettled`;
  }

  function switchAuditTab(tabId, el) {
    var panes = document.querySelectorAll('.audit-tab-pane');
    for (var i = 0; i < panes.length; i++) {
      panes[i].classList.add('d-none');
      panes[i].style.display = 'none';
    }
    var tabs = document.querySelectorAll('.audit-nav-tab');
    for (var j = 0; j < tabs.length; j++) {
      tabs[j].classList.remove('active', 'pms-bg-slate-900', 'text-white', 'shadow-sm');
      tabs[j].classList.add('bg-white', 'border', 'pms-border-slate-200-80', 'pms-text-slate-600', 'pms-hover-text-slate-900', 'pms-hover-bg-slate-50');
    }
    
    var target = document.getElementById(tabId);
    if (target) {
      target.classList.remove('d-none');
      target.style.display = 'block';
    }
    if (el) {
      el.classList.add('active', 'pms-bg-slate-900', 'text-white', 'shadow-sm');
      el.classList.remove('bg-white', 'border', 'pms-border-slate-200-80', 'pms-text-slate-600', 'pms-hover-text-slate-900', 'pms-hover-bg-slate-50');
    }
  }

  function switchRoomSubView(viewId, btn) {
    var container = document.getElementById('tab-rooms');
    if (!container) return;

    var btns = container.querySelectorAll('.audit-subtab-btn');
    btns.forEach(function(b) {
      b.classList.remove('active', 'pms-bg-slate-900', 'text-white', 'shadow-sm');
      b.classList.add('bg-white', 'border', 'pms-border-slate-200-80', 'pms-text-slate-600', 'pms-hover-text-slate-900', 'pms-hover-bg-slate-50');
      var badge = b.querySelector('.subtab-count-badge');
      if (badge) {
        if (b.getAttribute('onclick').includes('room-inventory')) {
          badge.className = 'subtab-count-badge d-inline-flex align-items-center justify-content-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200';
        } else if (b.getAttribute('onclick').includes('hk-history')) {
          badge.className = 'subtab-count-badge d-inline-flex align-items-center justify-content-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200';
        } else {
          badge.className = 'subtab-count-badge d-inline-flex align-items-center justify-content-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200';
        }
      }
    });

    btn.classList.add('active', 'pms-bg-slate-900', 'text-white', 'shadow-sm');
    btn.classList.remove('bg-white', 'border', 'pms-border-slate-200-80', 'pms-text-slate-600', 'pms-hover-text-slate-900', 'pms-hover-bg-slate-50');
    var activeBadge = btn.querySelector('.subtab-count-badge');
    if (activeBadge) {
      activeBadge.className = 'subtab-count-badge d-inline-flex align-items-center justify-content-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-white-20 text-white';
    }

    var views = container.querySelectorAll('.room-subview');
    views.forEach(function(v) {
      v.classList.add('d-none');
      v.style.display = 'none';
    });

    var target = document.getElementById(viewId);
    if (target) {
      target.classList.remove('d-none');
      target.style.display = 'block';
    }
  }

  function openCompleteAuditModal() {
    var modal = document.getElementById('modal-complete-audit');
    if (modal) {
      modal.classList.remove('d-none');
      modal.style.display = 'flex';
    }
  }

  function closeCompleteAuditModal() {
    var modal = document.getElementById('modal-complete-audit');
    if (modal) {
      modal.classList.add('d-none');
      modal.style.display = 'none';
    }
  }

  function getNightAuditReportStyles() {
    return `
      <style>
        @page {
          size: A4 landscape;
          margin: 8mm 10mm;
        }
        * {
          box-sizing: border-box;
          -webkit-print-color-adjust: exact !important;
          print-color-adjust: exact !important;
        }
        body {
          font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
          color: #0f172a;
          background: #ffffff;
          margin: 0;
          padding: 0;
          font-size: 8.5px;
          line-height: 1.35;
        }
        .pdf-container {
          width: 100%;
          max-width: 100%;
          margin: 0 auto;
        }
        .print-avoid-break {
          page-break-inside: avoid !important;
          break-inside: avoid !important;
        }
        .grid { display: grid !important; }
        .grid-cols-4 { grid-template-columns: repeat(4, minmax(0, 1fr)) !important; }
        .grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
        .gap-2 { gap: 8px !important; }
        .gap-2\\.5 { gap: 10px !important; }
        .d-flex { display: flex !important; }
        .items-center { align-items: center !important; }
        .items-start { align-items: flex-start !important; }
        .items-end { align-items: flex-end !important; }
        .justify-content-between { justify-content: space-between !important; }
        .justify-end { justify-content: flex-end !important; }
        .text-center { text-align: center !important; }
        .text-end { text-align: right !important; }
        .text-left { text-align: left !important; }
        .font-monospace { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important; }
        .fw-bold { font-weight: 700 !important; }
        .font-extrabold { font-weight: 800 !important; }
        .font-black { font-weight: 900 !important; }
        .uppercase { text-transform: uppercase !important; }
        .border { border: 1px solid #cbd5e1 !important; }
        .border-t { border-top: 1px solid #cbd5e1 !important; }
        .border-b { border-bottom: 1px solid #cbd5e1 !important; }
        .border-b-2 { border-bottom: 2px solid #0f172a !important; }
        .border-l-4 { border-left-width: 4px !important; border-left-style: solid !important; }
        .rounded { border-radius: 4px !important; }
        .rounded-lg { border-radius: 6px !important; }
        .bg-white { background-color: #ffffff !important; }
        .bg-slate-50 { background-color: #f8fafc !important; }
        .bg-slate-100 { background-color: #f1f5f9 !important; }
        .text-slate-900 { color: #0f172a !important; }
        .text-slate-600 { color: #475569 !important; }
        .text-slate-500 { color: #64748b !important; }
        .text-emerald-600 { color: #059669 !important; }
        .text-emerald-700 { color: #047857 !important; }
        .text-indigo-700 { color: #4338ca !important; }
        .text-indigo-950 { color: #1e1b4b !important; }
        .text-rose-700 { color: #be123c !important; }
        .text-purple-700 { color: #7e22ce !important; }
        .text-amber-700 { color: #b45309 !important; }
        .text-amber-800 { color: #92400e !important; }
        .border-l-emerald-500 { border-left-color: #10b981 !important; }
        .border-l-indigo-600 { border-left-color: #4f46e5 !important; }
        .border-l-rose-600 { border-left-color: #e11d48 !important; }
        .border-l-purple-600 { border-left-color: #9333ea !important; }
        .print-table {
          width: 100% !important;
          border-collapse: collapse !important;
          margin-bottom: 12px !important;
          font-size: 8px !important;
          table-layout: fixed !important;
        }
        .print-table th {
          background: #f1f5f9 !important;
          color: #1e293b !important;
          font-weight: 800 !important;
          text-transform: uppercase !important;
          padding: 4px 5px !important;
          border: 1px solid #cbd5e1 !important;
          font-size: 7.5px !important;
          letter-spacing: 0.3px !important;
        }
        .print-table td {
          padding: 3.5px 5px !important;
          border: 1px solid #e2e8f0 !important;
          color: #0f172a !important;
          vertical-align: middle !important;
        }
        .print-table tbody tr:nth-child(even) {
          background-color: #f8fafc !important;
        }
        .print-table tfoot td {
          background: #e2e8f0 !important;
          font-weight: 900 !important;
          border: 1px solid #cbd5e1 !important;
          padding: 4.5px 5px !important;
          font-size: 8px !important;
        }
        .truncate {
          overflow: hidden !important;
          text-overflow: ellipsis !important;
          white-space: nowrap !important;
        }
        .break-all {
          word-break: break-all !important;
        }
      </style>
    `;
  }

  function openPrintReportModal() {
    var report = document.getElementById('printable-night-audit-report');
    if (!report) return;

    var iframe = document.createElement('iframe');
    iframe.style.position = 'fixed';
    iframe.style.right = '0';
    iframe.style.bottom = '0';
    iframe.style.width = '0';
    iframe.style.height = '0';
    iframe.style.border = '0';
    document.body.appendChild(iframe);

    var doc = iframe.contentWindow.document;
    doc.open();
    doc.write('<!DOCTYPE html><html><head><title>Night Audit - ' + @json(\Carbon\Carbon::parse($selectedDate)->format('d M Y')) + ' - Hotel Sagar Sonnet</title>');
    document.querySelectorAll('link[rel="stylesheet"]').forEach(function(l) {
      doc.write(l.outerHTML);
    });
    document.querySelectorAll('style').forEach(function(s) {
      doc.write(s.outerHTML);
    });
    doc.write(getNightAuditReportStyles());
    doc.write('</' + 'head><' + 'body><div class="pdf-container">');
    doc.write(report.innerHTML);
    doc.write('</div></' + 'body></' + 'html>');
    doc.close();

    setTimeout(function() {
      iframe.contentWindow.focus();
      iframe.contentWindow.print();
      setTimeout(function() {
        if (iframe.parentNode) {
          iframe.parentNode.removeChild(iframe);
        }
      }, 1000);
    }, 400);
  }

  function submitNightAudit(e) {
    e.preventDefault();
    var btn = document.getElementById('btn-submit-audit');
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
    }

    var form = document.getElementById('form-complete-audit');
    var formData = new FormData(form);
    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
    var token = tokenMeta ? tokenMeta.getAttribute('content') : '';

    fetch('{{ route("frontoffice.night-audit.complete") }}', {
      method: 'POST',
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': token
      },
      body: formData
    })
    .then(function(res) {
      return res.json();
    })
    .then(function(data) {
      if (btn) btn.disabled = false;
      if (data.success) {
        closeCompleteAuditModal();
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'success',
            title: 'Audit Saved!',
            text: data.message,
            confirmButtonColor: '#4f46e5',
            confirmButtonText: 'OK'
          }).then(function() {
            window.location.reload();
          });
        } else {
          alert(data.message);
          window.location.reload();
        }
      } else {
        if (btn) btn.innerHTML = '<i class="fa-solid fa-check"></i> Finalize &amp; Save';
        alert(data.error || 'Failed to complete night audit.');
      }
    })
    .catch(function(err) {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check"></i> Finalize &amp; Save';
      }
      console.error(err);
      alert('Network or server error while completing night audit.');
    });
  }

  document.addEventListener('click', function(e) {
    var modal = document.getElementById('modal-complete-audit');
    if (e.target === modal) {
      closeCompleteAuditModal();
    }
  });
</script>
@endpush
