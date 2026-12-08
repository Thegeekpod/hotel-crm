@extends('frontoffice.layouts.app')

@section('title', 'Night Audit - Hotel Sagar Sonnet CRM / PMS')


@section('content')
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

  <!-- 1. Header Card -->
  <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
      <div class="flex items-center gap-2.5 flex-wrap">
        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
          <i class="fa-solid fa-moon text-indigo-600"></i>
          Night Audit
        </h2>
        @if($existingAudit)
          <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
            <i class="fa-solid fa-lock text-[10px]"></i> Audit Completed
          </span>
        @elseif($isToday)
          <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
            <i class="fa-solid fa-clock text-[10px]"></i> Today (Pending)
          </span>
        @else
          <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">
            <i class="fa-solid fa-clock-rotate-left text-[10px]"></i> Past Date
          </span>
        @endif
      </div>
      <div class="text-xs text-slate-500 mt-1">
        Audit Date: <strong class="text-slate-800 font-semibold">{{ \Carbon\Carbon::parse($selectedDate)->format('l, d F Y') }}</strong>
        @if($existingAudit)
          • Completed by <strong class="text-slate-800 font-semibold">{{ $existingAudit->auditor_name ?: ($existingAudit->auditor?->name ?? 'Auditor') }}</strong> at {{ $existingAudit->completed_at ? $existingAudit->completed_at->format('h:i A') : 'N/A' }}
        @elseif(!$isToday)
          • <span class="text-slate-400">Historical view (Read-only)</span>
        @endif
      </div>
    </div>

    <!-- Action Controls -->
    <div class="flex items-center gap-2.5 flex-wrap">
      @if($selectedDate !== $today || ($filterMode ?? 'single') !== 'single')
        <a href="{{ route('frontoffice.nightaudit') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-all">
          <i class="fa-solid fa-rotate-left text-[11px]"></i> Today
        </a>
      @endif

      <form method="GET" action="{{ route('frontoffice.nightaudit') }}" class="inline-flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-xl px-2 py-1 flex-wrap">
        <span class="text-[11px] font-bold text-slate-500">From:</span>
        <input type="date" name="from_date" value="{{ $fromDate ?? $selectedDate }}" class="h-7 px-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-800 focus:outline-none focus:border-indigo-500">
        <span class="text-[11px] font-bold text-slate-500">To:</span>
        <input type="date" name="to_date" value="{{ $toDate ?? $selectedDate }}" class="h-7 px-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-800 focus:outline-none focus:border-indigo-500">
        <button type="submit" class="h-7 px-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold cursor-pointer transition-colors">
          Apply
        </button>
      </form>

      <a href="{{ route('frontoffice.nightaudit', ['filter' => 'all']) }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border {{ ($filterMode ?? 'single') === 'all' ? 'border-indigo-500 bg-indigo-50 text-indigo-700 font-extrabold' : 'border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold' }} text-xs shadow-2xs transition-all">
        All
      </a>

      <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold shadow-xs transition-all" title="Export Night Audit to Excel">
        <i class="fa-solid fa-file-excel text-emerald-600"></i> Export Excel
      </a>

      @if($isToday)
        @if($existingAudit)
          <button type="button" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-emerald-300 bg-emerald-50 text-emerald-700 text-xs font-bold shadow-2xs cursor-default" title="Audit is completed at {{ $existingAudit->completed_at ? $existingAudit->completed_at->format('h:i A') : '' }}">
            <i class="fa-solid fa-circle-check text-[11px]"></i> Completed
          </button>
          <button type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-all cursor-pointer" onclick="openCompleteAuditModal()" title="Recalculate and update today's audit with latest transactions">
            <i class="fa-solid fa-rotate text-[11px]"></i> Re-Run Audit
          </button>
        @else
          <button type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-all cursor-pointer" onclick="openCompleteAuditModal()">
            <i class="fa-solid fa-circle-check text-[11px]"></i> Complete Audit
          </button>
        @endif
      @else
        <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-600 text-xs font-semibold cursor-default" title="Night audit can only be performed for today. Past dates are view-only.">
          <i class="fa-solid fa-eye text-[11px]"></i> View-Only Mode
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
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
    <!-- Total Amount -->
    <div id="kpi-card-all" onclick="onKpiFilterClick('all', this)" class="na-kpi-card kpi-active bg-white p-4 rounded-xl border border-slate-200 flex items-center gap-3 hover:border-slate-300" title="Click to show all Today Payments">
      <div class="w-10 h-10 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center text-base shrink-0">
        <i class="fa-solid fa-receipt"></i>
      </div>
      <div class="min-w-0">
        <h4 class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Total Amount</h4>
        <div class="text-lg font-bold font-mono text-emerald-600 mt-0.5">₹ {{ number_format(round($totalBookingsBill), 0) }}</div>
        <div class="text-[11px] text-slate-500 truncate">Collections: ₹ {{ number_format(round($totalPayments), 0) }}</div>
      </div>
    </div>

    <!-- Room Occupancy -->
    <div id="kpi-card-rooms" onclick="onKpiFilterClick('rooms', this)" class="na-kpi-card bg-white p-4 rounded-xl border border-slate-200 flex items-center gap-3 hover:border-slate-300" title="Click to view Occupied Rooms">
      <div class="w-10 h-10 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-600 flex items-center justify-center text-base shrink-0">
        <i class="fa-solid fa-bed"></i>
      </div>
      <div class="min-w-0">
        <h4 class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Room Occupancy</h4>
        <div class="text-lg font-bold font-mono text-indigo-600 mt-0.5">{{ $occupancyRate }}%</div>
        <div class="text-[11px] text-slate-500 truncate">Occ: {{ $occupiedRoomsCount }} • Vac: {{ $vacantRoomsCount }} • Tot: {{ $totalRoomsCount }}</div>
      </div>
    </div>

    <!-- Unsettled Balance -->
    <div id="kpi-card-unsettled" onclick="onKpiFilterClick('unsettled', this)" class="na-kpi-card bg-white p-4 rounded-xl border border-slate-200 flex items-center gap-3 hover:border-slate-300" title="Click to filter Unsettled bookings">
      <div class="w-10 h-10 rounded-lg bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center text-base shrink-0">
        <i class="fa-solid fa-clock-rotate-left"></i>
      </div>
      <div class="min-w-0">
        <h4 class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Unsettled Balance</h4>
        <div class="text-lg font-bold font-mono text-rose-600 mt-0.5">₹ {{ number_format(round($totalUnsettledAmount), 0) }}</div>
        <div class="text-[11px] text-slate-500 truncate"><strong class="text-rose-600 font-semibold">{{ $unsettledBookingsCount }}</strong> unsettled</div>
      </div>
    </div>

    <!-- Settled Balance -->
    <div id="kpi-card-settled" onclick="onKpiFilterClick('settled', this)" class="na-kpi-card bg-white p-4 rounded-xl border border-slate-200 flex items-center gap-3 hover:border-slate-300" title="Click to filter Settled bookings">
      <div class="w-10 h-10 rounded-lg bg-purple-50 border border-purple-200 text-purple-600 flex items-center justify-center text-base shrink-0">
        <i class="fa-solid fa-circle-check"></i>
      </div>
      <div class="min-w-0">
        <h4 class="text-[11px] font-bold text-slate-500 uppercase tracking-wider truncate">Settled Balance</h4>
        <div class="text-lg font-bold font-mono text-purple-600 mt-0.5">₹ {{ number_format(round($totalSettledAmount), 0) }}</div>
        <div class="text-[11px] text-slate-500 truncate"><strong class="text-emerald-600 font-semibold">{{ $settledBookingsCount }}</strong> settled</div>
      </div>
    </div>
  </div>

  @if(($activeDiningTablesCount ?? 0) > 0)
    <!-- Active Dining Tables / Running KOTs Notification Banner -->
    <div class="bg-amber-50 border border-amber-200/90 rounded-2xl p-4 shadow-2xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-amber-100 border border-amber-300 text-amber-700 flex items-center justify-center text-base shrink-0">
          <i class="fa-solid fa-utensils"></i>
        </div>
        <div>
          <div class="text-xs font-bold text-amber-900 flex items-center gap-2">
            <span>Restaurant Dining Sessions Active</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-200/80 text-amber-900">{{ $activeDiningTablesCount }} Table(s) • {{ $activeDiningKotsCount }} Running KOT(s)</span>
          </div>
          <div class="text-[11px] text-amber-700 mt-0.5">
            Running unbilled food tokens total: <strong class="font-mono font-bold text-amber-900">₹ {{ number_format(round($activeDiningTotal), 0) }}</strong>. Settle dining tables in POS before finalizing Night Audit.
          </div>
        </div>
      </div>
      <a href="{{ route('pos.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-amber-700 hover:bg-amber-800 text-white text-xs font-bold shadow-2xs transition-all whitespace-nowrap cursor-pointer">
        <i class="fa-solid fa-cash-register text-[11px]"></i> Manage POS &rarr;
      </a>
    </div>
  @endif

  <!-- 3. Navigation Tabs -->
  @php
    $companyLedgersCount = collect($bookingLedgers)->where('is_company', true)->count();
  @endphp
  <div class="flex items-center gap-2 border-b border-slate-200 pb-3 overflow-x-auto scrollbar-none">
    <button type="button" id="nav-tab-payments" class="audit-nav-tab active inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition-all bg-slate-900 text-white cursor-pointer" onclick="switchAuditTab('tab-payments', this); filterLedgers('all', false);">
      <i class="fa-solid fa-receipt"></i> Today Payments ({{ count($todayAllBookings) }})
    </button>
    <button type="button" id="nav-tab-settled" class="audit-nav-tab inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition-all bg-white border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 cursor-pointer" onclick="switchAuditTab('tab-payments', this); filterLedgers('settled', false);">
      <i class="fa-solid fa-circle-check text-emerald-600"></i> Settled ({{ $settledBookingsCount }})
    </button>
    <button type="button" id="nav-tab-unsettled" class="audit-nav-tab inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition-all bg-white border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 cursor-pointer" onclick="switchAuditTab('tab-payments', this); filterLedgers('unsettled', false);">
      <i class="fa-solid fa-clock text-rose-600"></i> Unsettled ({{ $unsettledBookingsCount }})
    </button>
    <button type="button" id="nav-tab-company" class="audit-nav-tab inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition-all bg-white border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 cursor-pointer" onclick="switchAuditTab('tab-payments', this); filterLedgers('company', true);">
      <i class="fa-solid fa-building text-amber-600"></i> Company ({{ $companyLedgersCount }})
    </button>
    <button type="button" id="nav-tab-rooms" class="audit-nav-tab inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition-all bg-white border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 cursor-pointer" onclick="switchAuditTab('tab-rooms', this)">
      <i class="fa-solid fa-bed"></i> Occupied Rooms ({{ $occupiedRoomsCount }})
    </button>
    <button type="button" id="nav-tab-inward" class="audit-nav-tab inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-bold transition-all bg-white border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 cursor-pointer" onclick="switchAuditTab('tab-stores-inward', this)">
      <i class="fa-solid fa-boxes-stacked"></i> Store Inward Stock ({{ count($inwardStockMovements) }})
      @if($totalInwardAmount > 0)
        <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">₹{{ number_format(round($totalInwardAmount), 0) }}</span>
      @endif
    </button>
  </div>

    <!-- TAB 1 & 2: TODAY PAYMENTS / SETTLED-UNSETTLED -->
    <div id="tab-payments" class="audit-tab-pane space-y-3">
      <!-- Settled / Unsettled Sub-filter Bar -->
      <div id="settled-filter-bar" class="hidden bg-white rounded-xl border border-slate-200 px-3.5 py-2.5 flex items-center justify-between flex-wrap gap-2">
        <div class="text-xs font-bold text-slate-700 flex items-center gap-2">
          <i class="fa-solid fa-filter text-slate-400"></i>
          <span>Filter Settlement Status:</span>
        </div>
        <div class="inline-flex items-center gap-1.5 flex-wrap">
          <button type="button" id="flt-pill-all" onclick="filterLedgers('all', true)" class="px-3 py-1 rounded-lg text-xs font-bold border border-slate-200 bg-white text-slate-700 cursor-pointer">
            All ({{ count($bookingLedgers) }})
          </button>
          <button type="button" id="flt-pill-settled" onclick="filterLedgers('settled', true)" class="px-3 py-1 rounded-lg text-xs font-bold border border-emerald-200 bg-emerald-50 text-emerald-700 cursor-pointer">
            Settled ({{ $settledBookingsCount }})
          </button>
          <button type="button" id="flt-pill-unsettled" onclick="filterLedgers('unsettled', true)" class="px-3 py-1 rounded-lg text-xs font-bold border border-rose-200 bg-rose-50 text-rose-700 cursor-pointer">
            Unsettled ({{ $unsettledBookingsCount }})
          </button>
          <button type="button" id="flt-pill-company" onclick="filterLedgers('company', true)" class="px-3 py-1 rounded-lg text-xs font-bold border border-amber-200 bg-amber-50 text-amber-800 cursor-pointer">
            Company ({{ $companyLedgersCount }})
          </button>
          <a href="{{ request()->fullUrlWithQuery(['export' => 'excel', 'scope' => 'company']) }}" class="px-3 py-1 rounded-lg text-xs font-bold border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 inline-flex items-center gap-1 no-underline">
            <i class="fa-solid fa-file-excel text-emerald-600"></i> Export Company Excel
          </a>
        </div>
      </div>

      <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="na-table text-xs">
            <thead>
              <tr>
                <th class="py-2.5 px-3 text-center uppercase tracking-wider w-12">SL</th>
                <th class="py-2.5 px-3 text-left uppercase tracking-wider whitespace-nowrap">Booking #</th>
                <th class="py-2.5 px-3 text-left uppercase tracking-wider">Room(s)</th>
                <th class="py-2.5 px-3 text-left uppercase tracking-wider">Guest Name</th>
                <th class="py-2.5 px-3 text-left uppercase tracking-wider whitespace-nowrap">Stay Dates</th>
                <th class="py-2.5 px-3 text-center uppercase tracking-wider">Status</th>
                <th class="py-2.5 px-3 text-right uppercase tracking-wider whitespace-nowrap">Total Bill</th>
                <th class="py-2.5 px-3 text-right uppercase tracking-wider whitespace-nowrap">Paid</th>
                <th class="py-2.5 px-3 text-right uppercase tracking-wider whitespace-nowrap">Remaining</th>
                <th class="py-2.5 px-3 text-center uppercase tracking-wider">Settlement</th>
                <th class="py-2.5 px-3 text-center uppercase tracking-wider w-20">Action</th>
              </tr>
            </thead>
            <tbody id="guests-tbody" class="bg-white">
              @forelse($bookingLedgers as $idx => $b)
                @php
                  $remBal = (float)($b['remaining_amount'] ?? 0);
                  $isRowSettled = !empty($b['is_settled']) || $remBal <= 0.01;
                  $validRooms = collect($b['rooms'] ?? [])->filter(fn($rm) => !empty($rm['room_number']) && $rm['room_number'] !== '-' && $rm['room_number'] !== 'N/A');
                @endphp
                <tr class="guest-row hover:bg-slate-50/80 transition-colors"
                    data-settled="{{ $isRowSettled ? '1' : '0' }}"
                    data-company="{{ !empty($b['is_company']) ? '1' : '0' }}"
                    data-bill="{{ round($b['grand_total_bill'] ?? 0) }}"
                    data-paid="{{ round($b['paid_amount'] ?? 0) }}"
                    data-rem="{{ round($remBal) }}">
                  <td class="na-sl-cell py-2.5 px-3 text-center font-bold text-slate-500 font-mono text-[11px]">
                    {{ $idx + 1 }}
                  </td>
                  <td class="py-2.5 px-3 whitespace-nowrap font-mono font-bold text-indigo-600">
                    {{ (!empty($b['booking_number']) && $b['booking_number'] !== '-') ? $b['booking_number'] : 'N/A' }}
                  </td>
                  <td class="py-2.5 px-3 whitespace-nowrap font-mono font-semibold text-slate-700">
                    {{ $validRooms->isNotEmpty() ? $validRooms->pluck('room_number')->implode(', ') : 'N/A' }}
                  </td>
                  <td class="py-2.5 px-3 font-semibold text-slate-900">
                    {{ $b['primary_guest_name'] }}
                    @if(!empty($b['is_company']) && !empty($b['company_name']) && $b['company_name'] !== '-')
                      <div class="text-[10px] font-bold text-amber-700 mt-0.5"><i class="fa-solid fa-building text-[9px] mr-0.5"></i> {{ $b['company_name'] }}</div>
                    @endif
                  </td>
                  <td class="py-2.5 px-3 text-[11px] text-slate-600 whitespace-nowrap">
                    @if(!empty($b['checkin_date']) && $b['checkin_date'] !== '-' && $b['checkin_date'] !== 'N/A')
                      {{ $b['checkin_date'] }} &rarr; {{ $b['checkout_date'] }}
                    @else
                      N/A
                    @endif
                  </td>
                  <td class="py-2.5 px-3 text-center whitespace-nowrap">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                      {{ $b['stay_status'] }}
                    </span>
                  </td>
                  <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                    ₹ {{ number_format(round($b['grand_total_bill'] ?? 0), 0) }}
                  </td>
                  <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-700 whitespace-nowrap">
                    ₹ {{ number_format(round($b['paid_amount'] ?? 0), 0) }}
                  </td>
                  <td class="py-2.5 px-3 text-right font-mono font-bold whitespace-nowrap {{ $remBal > 0.01 ? 'text-rose-600' : 'text-slate-500' }}">
                    ₹ {{ number_format(round($remBal), 0) }}
                  </td>
                  <td class="py-2.5 px-3 text-center whitespace-nowrap">
                    @if($isRowSettled)
                      <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <i class="fa-solid fa-circle-check text-[9px]"></i> Settled
                      </span>
                    @else
                      <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                        <i class="fa-solid fa-clock text-[9px]"></i> Unsettled
                      </span>
                    @endif
                  </td>
                  <td class="py-2.5 px-3 text-center whitespace-nowrap">
                    @if(is_numeric($b['id'] ?? null))
                      <a href="{{ route('frontoffice.nightaudit.booking-view', ['id' => $b['id'], 'date' => $selectedDate]) }}"
                         class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-bold no-underline transition-colors"
                         title="View Complete Details">
                        <i class="fa-solid fa-eye text-[10px]"></i> View
                      </a>
                    @else
                      <span class="text-slate-400 text-[11px]">-</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="11" class="py-10 px-4 text-center text-slate-500">
                    No bookings or payments recorded for this date.
                  </td>
                </tr>
              @endforelse
            </tbody>
            @if(count($bookingLedgers) > 0)
              <tfoot class="bg-slate-50 font-bold text-xs">
                <tr>
                  <td colspan="6" class="py-2.5 px-3 text-right text-[11px] text-slate-600 uppercase tracking-wider">
                    Total (<span id="na-visible-count">{{ count($bookingLedgers) }}</span> Bookings):
                  </td>
                  <td id="na-foot-bill" class="py-2.5 px-3 text-right font-mono text-slate-900 whitespace-nowrap">
                    ₹ {{ number_format(round($totalGrandBillAll), 0) }}
                  </td>
                  <td id="na-foot-paid" class="py-2.5 px-3 text-right font-mono text-emerald-700 whitespace-nowrap">
                    ₹ {{ number_format(round($totalPaidAll), 0) }}
                  </td>
                  <td id="na-foot-rem" class="py-2.5 px-3 text-right font-mono whitespace-nowrap {{ $totalRemainingAll > 0.01 ? 'text-rose-600' : 'text-slate-500' }}">
                    ₹ {{ number_format(round($totalRemainingAll), 0) }}
                  </td>
                  <td colspan="2" id="na-foot-status" class="py-2.5 px-3 text-center text-[11px] font-bold whitespace-nowrap {{ $unsettledBookingsCount > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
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
    <div id="tab-rooms" class="audit-tab-pane space-y-4 hidden">
      <!-- Subtabs Navigation -->
      <div class="flex items-center gap-2 border-b border-slate-200/80 pb-3 overflow-x-auto scrollbar-none">
        <button type="button" class="audit-subtab-btn active inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all bg-slate-900 text-white shadow-sm cursor-pointer" onclick="switchRoomSubView('view-room-inventory', this)">
          <i class="fa-solid fa-bed"></i> Occupied Rooms
          <span class="subtab-count-badge inline-flex items-center justify-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-white/20 text-white">{{ $occupiedRoomsCount }}</span>
        </button>
        <button type="button" class="audit-subtab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all bg-white border border-slate-200/80 text-slate-600 hover:text-slate-900 hover:bg-slate-50 cursor-pointer" onclick="switchRoomSubView('view-hk-history', this)">
          <i class="fa-solid fa-broom"></i> Today's Housekeeping History
          <span class="subtab-count-badge inline-flex items-center justify-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">{{ count($todayHousekeepingHistories) }}</span>
        </button>
        <button type="button" class="audit-subtab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all bg-white border border-slate-200/80 text-slate-600 hover:text-slate-900 hover:bg-slate-50 cursor-pointer" onclick="switchRoomSubView('view-op-history', this)">
          <i class="fa-solid fa-sliders"></i> Today's Operational History
          <span class="subtab-count-badge inline-flex items-center justify-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">{{ count($todayOperationalHistories) }}</span>
        </button>
      </div>

      <!-- SUBVIEW 1: OCCUPIED ROOMS -->
      <div id="view-room-inventory" class="room-subview space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
          <div class="overflow-x-auto">
            <table class="na-table text-xs">
              <thead>
                <tr class="bg-slate-50/75 border-b border-slate-200/70">
                  <th class="py-3 px-3.5 text-center font-bold text-slate-500 uppercase tracking-wider w-12">SL</th>
                  <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Room</th>
                  <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Category</th>
                  <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Floor</th>
                  <th class="py-3 px-3.5 text-center font-bold text-slate-500 uppercase tracking-wider">Occupancy</th>
                  <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Guest &amp; Settle #</th>
                  <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Check-in</th>
                  <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Check-out</th>
                  <th class="py-3 px-3.5 text-center font-bold text-slate-500 uppercase tracking-wider">Operational Status</th>
                  <th class="py-3 px-3.5 text-center font-bold text-slate-500 uppercase tracking-wider">Housekeeping</th>
                  <th class="py-3 px-3.5 text-right font-bold text-slate-500 uppercase tracking-wider">Rate / Day</th>
                </tr>
              </thead>
              <tbody id="rooms-tbody" class="divide-y divide-slate-100 bg-white">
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
                  <tr class="room-row hover:bg-slate-50/80 transition-colors" data-type="{{ $filterType }}" data-dirty="{{ $isDirty ? '1' : '0' }}">
                    <td class="py-3 px-3.5 text-center font-bold text-slate-500 font-mono text-[11px]">
                      {{ $idx + 1 }}
                    </td>
                    <td class="py-3 px-3.5 whitespace-nowrap">
                      <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-100 text-indigo-700 font-bold font-mono text-[11px]">
                        {{ $cleanNum }}
                      </span>
                    </td>
                    <td class="py-3 px-3.5 font-semibold text-slate-800">
                      {{ $rm->categoryRelation?->name ?? 'Standard' }}
                    </td>
                    <td class="py-3 px-3.5 text-slate-500">
                      Floor {{ $rm->floorRelation?->floor ?? '1' }}
                    </td>
                    <!-- Occupancy Status -->
                    <td class="py-3 px-3.5 text-center whitespace-nowrap">
                      @if($isMaint)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                          <i class="fa-solid fa-wrench text-[9px]"></i> Maintenance
                        </span>
                      @elseif($isOccupied)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                          <i class="fa-solid fa-door-closed text-[9px]"></i> Occupied
                        </span>
                      @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                          <i class="fa-solid fa-door-open text-[9px]"></i> Vacant
                        </span>
                      @endif
                    </td>
                    <!-- Guest & Settle # -->
                    <td class="py-3 px-3.5">
                      @if($isOccupied && $activeBooking)
                        @php
                          $roomGroup = isset($activeBookingsGroupedByRoom) ? $activeBookingsGroupedByRoom->get($rm->id, collect([$activeBooking])) : collect([$activeBooking]);
                          $allOccNames = $roomGroup->map(fn($b) => ($b->guest?->title?->name ? $b->guest->title->name . ' ' : '') . ($b->guest?->guest_name ?? 'Guest'))->filter()->unique()->values();
                          $primaryOccName = $allOccNames->first() ?? 'Guest';
                          $extraOccCount = $allOccNames->count() - 1;
                        @endphp
                        <div class="font-bold text-slate-900 leading-tight flex items-center gap-1.5 flex-wrap" title="{{ $allOccNames->implode(', ') }}">
                          <span>{{ $primaryOccName }}</span>
                          @if($extraOccCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[9px] font-black bg-indigo-100 text-indigo-700 border border-indigo-200 inline-flex items-center gap-0.5" title="{{ $allOccNames->implode(', ') }}">
                              <i class="fa-solid fa-user-plus text-[8px]"></i> +{{ $extraOccCount }} Guest{{ $extraOccCount > 1 ? 's' : '' }}
                            </span>
                          @endif
                        </div>
                        <div class="text-[10px] text-indigo-600 font-mono font-bold mt-0.5">
                          {{ $activeSettleNo }}
                        </div>
                      @elseif($isMaint)
                        <span class="text-amber-700 font-semibold text-xs">Out of Service</span>
                      @else
                        <span class="text-slate-400 text-xs">Available</span>
                      @endif
                    </td>
                    <!-- Check-in -->
                    <td class="py-3 px-3.5 text-slate-600 whitespace-nowrap">
                      {{ ($isOccupied && $activeBooking && $activeBooking->reserve_date) ? \Carbon\Carbon::parse($activeBooking->reserve_date)->format('d M Y') : '-' }}
                    </td>
                    <!-- Check-out -->
                    <td class="py-3 px-3.5 text-slate-600 whitespace-nowrap">
                      {{ ($isOccupied && $activeBooking && $activeBooking->checkout_date) ? \Carbon\Carbon::parse($activeBooking->checkout_date)->format('d M Y') : '-' }}
                    </td>
                    <!-- Operational Status -->
                    <td class="py-3 px-3.5 text-center whitespace-nowrap">
                      @if($isOpBlocked)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                          <i class="fa-solid fa-ban text-[9px]"></i> {{ $opName }}
                        </span>
                      @else
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                          <i class="fa-solid fa-circle-check text-[9px]"></i> {{ $opName }}
                        </span>
                      @endif
                    </td>
                    <!-- Housekeeping -->
                    <td class="py-3 px-3.5 text-center whitespace-nowrap">
                      @if($isDirty)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                          <i class="fa-solid fa-broom text-[9px]"></i> {{ $hkName }}
                        </span>
                      @else
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                          <i class="fa-solid fa-check text-[9px]"></i> {{ $hkName }}
                        </span>
                      @endif
                    </td>
                    <!-- Daily Rate -->
                    <td class="py-3 px-3.5 text-right font-bold font-mono text-slate-800 whitespace-nowrap">
                      @if($dayRate > 0)
                        ₹ {{ number_format(round($dayRate), 0) }}
                      @else
                        <span class="text-slate-400 font-normal">-</span>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="11" class="py-12 px-4 text-center text-slate-500">
                      <i class="fa-solid fa-door-open text-3xl text-slate-300 mb-2 block"></i>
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
      <div id="view-hk-history" class="room-subview space-y-4 hidden">
        <div class="flex items-center justify-between flex-wrap gap-2">
          <div>
            <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Today's Housekeeping History Logs</h4>
            <p class="text-[11px] text-slate-500 mt-0.5">Housekeeping states, cleaning events, and inspections recorded on this date.</p>
          </div>
          <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
            {{ count($todayHousekeepingHistories) }} Record(s) Logged
          </span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
          <div class="overflow-x-auto">
            <table class="na-table text-xs">
              <thead>
                <tr class="bg-slate-50/75 border-b border-slate-200/70">
                  <th class="py-3 px-3.5 text-center font-bold text-slate-500 uppercase tracking-wider w-12">SL</th>
                  <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider w-32">Time / Date</th>
                  <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Room Number</th>
                  <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Category</th>
                  <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Floor</th>
                  <th class="py-3 px-3.5 text-center font-bold text-slate-500 uppercase tracking-wider">Housekeeping State</th>
                  <th class="py-3 px-3.5 text-center font-bold text-slate-500 uppercase tracking-wider">Task Status</th>
                  <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Start Time</th>
                  <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Completion Time</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 bg-white">
                @forelse($todayHousekeepingHistories as $hkIdx => $hk)
                  @php
                    $rmNum = $hk->room?->room_number ? ('R' . preg_replace('/^r[-_\s]?/i', '', trim($hk->room->room_number))) : 'Room #' . $hk->room_id;
                    $stateName = $hk->housekeepingStatus?->name ?? 'Clean';
                    $stateRaw = strtolower($stateName);
                    $isDirtyState = str_contains($stateRaw, 'dirty') || str_contains($stateRaw, 'cleaning') || str_contains($stateRaw, 'touch up');
                  @endphp
                  <tr class="hover:bg-slate-50/80 transition-colors">
                    <td class="py-3 px-3.5 text-center font-bold text-slate-500 font-mono text-[11px]">
                      {{ $hkIdx + 1 }}
                    </td>
                    <td class="py-3 px-3.5 font-mono text-slate-700 whitespace-nowrap">
                      {{ $hk->created_at ? $hk->created_at->format('h:i A') : '-' }}
                      <span class="block text-[10px] text-slate-400">{{ $hk->created_at ? $hk->created_at->format('d M Y') : '' }}</span>
                    </td>
                    <td class="py-3 px-3.5 whitespace-nowrap">
                      <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-100 text-indigo-700 font-bold font-mono text-[11px]">
                        {{ $rmNum }}
                      </span>
                    </td>
                    <td class="py-3 px-3.5 font-semibold text-slate-800">
                      {{ $hk->room?->categoryRelation?->name ?? 'Standard' }}
                    </td>
                    <td class="py-3 px-3.5 text-slate-500">
                      Floor {{ $hk->room?->floorRelation?->floor ?? '1' }}
                    </td>
                    <td class="py-3 px-3.5 text-center whitespace-nowrap">
                      @if($isDirtyState)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                          <i class="fa-solid fa-broom text-[9px]"></i> {{ $stateName }}
                        </span>
                      @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                          <i class="fa-solid fa-circle-check text-[9px]"></i> {{ $stateName }}
                        </span>
                      @endif
                    </td>
                    <td class="py-3 px-3.5 text-center whitespace-nowrap">
                      @if(strtolower($hk->status) === 'complete' || strtolower($hk->status) === 'completed')
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                          <i class="fa-solid fa-check text-[9px]"></i> Complete
                        </span>
                      @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                          <i class="fa-solid fa-clock text-[9px]"></i> {{ ucfirst($hk->status ?? 'Pending') }}
                        </span>
                      @endif
                    </td>
                    <td class="py-3 px-3.5 font-mono text-slate-600 whitespace-nowrap">
                      {{ $hk->start_time ? \Carbon\Carbon::parse($hk->start_time)->format('h:i A') : '-' }}
                    </td>
                    <td class="py-3 px-3.5 font-mono text-slate-600 whitespace-nowrap">
                      {{ $hk->completion_time ? \Carbon\Carbon::parse($hk->completion_time)->format('h:i A') : '-' }}
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="9" class="py-12 px-4 text-center text-slate-500">
                      <i class="fa-solid fa-broom text-3xl text-slate-300 mb-2 block"></i>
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
      <div id="view-op-history" class="room-subview space-y-4 hidden">
        <div class="flex items-center justify-between flex-wrap gap-2">
          <div>
            <h4 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Today's Operational History Logs</h4>
            <p class="text-[11px] text-slate-500 mt-0.5">Operational status changes (Active, In-Service, Out of Order, Blocked) logged on this date.</p>
          </div>
          <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
            {{ count($todayOperationalHistories) }} Record(s) Logged
          </span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
          <div class="overflow-x-auto">
            <table class="na-table text-xs">
              <thead>
                <tr class="bg-slate-50/75 border-b border-slate-200/70">
                  <th class="py-3 px-3.5 text-center font-bold text-slate-500 uppercase tracking-wider w-12">SL</th>
                  <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider w-32">Time / Date</th>
                  <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Room Number</th>
                  <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Category</th>
                  <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Floor</th>
                  <th class="py-3 px-3.5 text-center font-bold text-slate-500 uppercase tracking-wider">Operational Status</th>
                  <th class="py-3 px-3.5 text-center font-bold text-slate-500 uppercase tracking-wider">Room Model State</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 bg-white">
                @forelse($todayOperationalHistories as $opIdx => $op)
                  @php
                    $rmNum = $op->room?->room_number ? ('R' . preg_replace('/^r[-_\s]?/i', '', trim($op->room->room_number))) : 'Room #' . $op->room_id;
                    $opStatusName = $op->operationalStatus?->name ?? 'Active';
                    $isOpBlocked = (bool)preg_match('/block|blok|maintenance|order/i', $opStatusName);
                    $roomStatus = $op->room?->status ?? 'Active';
                  @endphp
                  <tr class="hover:bg-slate-50/80 transition-colors">
                    <td class="py-3 px-3.5 text-center font-bold text-slate-500 font-mono text-[11px]">
                      {{ $opIdx + 1 }}
                    </td>
                    <td class="py-3 px-3.5 font-mono text-slate-700 whitespace-nowrap">
                      {{ $op->created_at ? $op->created_at->format('h:i A') : '-' }}
                      <span class="block text-[10px] text-slate-400">{{ $op->created_at ? $op->created_at->format('d M Y') : '' }}</span>
                    </td>
                    <td class="py-3 px-3.5 whitespace-nowrap">
                      <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-100 text-indigo-700 font-bold font-mono text-[11px]">
                        {{ $rmNum }}
                      </span>
                    </td>
                    <td class="py-3 px-3.5 font-semibold text-slate-800">
                      {{ $op->room?->categoryRelation?->name ?? 'Standard' }}
                    </td>
                    <td class="py-3 px-3.5 text-slate-500">
                      Floor {{ $op->room?->floorRelation?->floor ?? '1' }}
                    </td>
                    <td class="py-3 px-3.5 text-center whitespace-nowrap">
                      @if($isOpBlocked)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                          <i class="fa-solid fa-ban text-[9px]"></i> {{ $opStatusName }}
                        </span>
                      @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                          <i class="fa-solid fa-circle-check text-[9px]"></i> {{ $opStatusName }}
                        </span>
                      @endif
                    </td>
                    <td class="py-3 px-3.5 text-center whitespace-nowrap">
                      @if(strtolower($roomStatus) === 'active')
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                          Active
                        </span>
                      @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                          {{ $roomStatus }}
                        </span>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="7" class="py-12 px-4 text-center text-slate-500">
                      <i class="fa-solid fa-sliders text-3xl text-slate-300 mb-2 block"></i>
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
    <div id="tab-stores-inward" class="audit-tab-pane space-y-4 hidden">
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- Table Header Toolbar -->
        <div class="p-4 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3 bg-slate-50/50">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-600 flex items-center justify-center font-bold text-sm">
              <i class="fa-solid fa-boxes-stacked"></i>
            </div>
            <div>
              <h3 class="text-xs font-bold text-slate-800">Store Inward Stock Purchases</h3>
              <p class="text-[11px] text-slate-500">Incoming stock received with entered amounts on {{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}</p>
            </div>
          </div>
          <div class="flex items-center gap-3">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200/80">
              Total Inward Amount: <strong class="font-mono">₹ {{ number_format(round($totalInwardAmount), 0) }}</strong>
            </span>
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700">
              {{ count($inwardStockMovements) }} Entries
            </span>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="na-table text-xs">
            <thead>
              <tr class="bg-slate-50/75 border-b border-slate-200/70">
                <th class="py-3 px-3.5 text-center font-bold text-slate-500 uppercase tracking-wider w-12">SL</th>
                <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Time</th>
                <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Dish / Item Name</th>
                <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Reference / Inv #</th>
                <th class="py-3 px-3.5 text-center font-bold text-slate-500 uppercase tracking-wider">Quantity / Plates Added</th>
                <th class="py-3 px-3.5 text-right font-bold text-slate-500 uppercase tracking-wider">Unit Cost</th>
                <th class="py-3 px-3.5 text-right font-bold text-slate-500 uppercase tracking-wider">Inward Amount</th>
                <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Receiver / Staff</th>
                <th class="py-3 px-3.5 text-left font-bold text-slate-500 uppercase tracking-wider">Remarks</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
              @forelse($inwardStockMovements as $idx => $m)
                @php
                  $itemName = $m->posItem?->name ?? ($m->item?->name ?? 'Kitchen Provision');
                @endphp
                <tr class="hover:bg-slate-50/70 transition-colors">
                  <td class="py-3 px-3.5 text-center font-mono text-slate-500">{{ $idx + 1 }}</td>
                  <td class="py-3 px-3.5 whitespace-nowrap font-mono text-slate-600">
                    {{ $m->created_at ? $m->created_at->format('h:i A') : '-' }}
                  </td>
                  <td class="py-3 px-3.5 font-bold text-slate-900 whitespace-nowrap">
                    <span class="inline-flex items-center gap-1.5">
                      <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                      {{ $itemName }}
                    </span>
                  </td>
                  <td class="py-3 px-3.5 font-mono text-slate-700 whitespace-nowrap">
                    {{ $m->reference_no ?: '-' }}
                  </td>
                  <td class="py-3 px-3.5 text-center whitespace-nowrap">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                      +{{ $m->quantity }} Plates
                    </span>
                  </td>
                  <td class="py-3 px-3.5 text-right font-mono text-slate-600 whitespace-nowrap">
                    {{ $m->unit_cost ? '₹ ' . number_format(round($m->unit_cost), 0) : '-' }}
                  </td>
                  <td class="py-3 px-3.5 text-right font-mono font-bold text-slate-900 whitespace-nowrap">
                    ₹ {{ number_format(round($m->total_cost), 0) }}
                  </td>
                  <td class="py-3 px-3.5 text-slate-700 whitespace-nowrap">
                    {{ $m->performed_by ?: '-' }}
                  </td>
                  <td class="py-3 px-3.5 text-slate-500 max-w-xs truncate" title="{{ $m->remarks }}">
                    {{ $m->remarks ?: '-' }}
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="9" class="py-12 px-4 text-center text-slate-500">
                    <i class="fa-solid fa-boxes-stacked text-3xl text-slate-300 mb-2 block"></i>
                    No store inward stock purchases with entered amounts recorded for this date ({{ \Carbon\Carbon::parse($selectedDate)->format('d M Y') }}).
                  </td>
                </tr>
              @endforelse
            </tbody>
            @if(count($inwardStockMovements) > 0)
            <tfoot class="bg-slate-50/80 font-bold border-t border-slate-200">
              <tr>
                <td colspan="6" class="py-3 px-3.5 text-right uppercase tracking-wider text-slate-600">Total Store Inward Purchases:</td>
                <td class="py-3 px-3.5 text-right font-mono text-amber-900">₹ {{ number_format(round($totalInwardAmount), 0) }}</td>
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
    <div class="modal-backdrop hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto" id="modal-complete-audit">
      <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200/80 overflow-hidden my-8">
        <div class="bg-linear-to-r from-indigo-600 to-indigo-700 px-6 py-4 flex items-center justify-between text-white">
          <h3 class="text-base font-bold flex items-center gap-2 text-white">
            <i class="fa-solid fa-rotate"></i> {{ $existingAudit ? 'Re-Run & Update Today\'s Night Audit' : 'Complete Today\'s Night Audit' }}
          </h3>
          <button type="button" onclick="closeCompleteAuditModal()" class="w-8 h-8 rounded-lg flex items-center justify-center text-white/80 hover:text-white hover:bg-white/10 transition-colors text-xl leading-none cursor-pointer">&times;</button>
        </div>

        <div class="p-6 space-y-4">
          <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3.5 text-xs space-y-2">
            <div class="flex items-center justify-between">
              <span class="text-slate-500">Audit Date:</span>
              <strong class="font-bold text-slate-900">{{ \Carbon\Carbon::parse($today)->format('d M Y') }}</strong>
            </div>
            <div class="flex items-center justify-between">
              <span class="text-slate-500">Total Collections:</span>
              <strong class="font-mono font-bold text-emerald-600">₹ {{ number_format(round($totalPayments), 0) }}</strong>
            </div>
            <div class="flex items-center justify-between">
              <span class="text-slate-500">Occupancy:</span>
              <strong class="font-bold text-indigo-600">{{ $occupancyRate }}% ({{ $occupiedRoomsCount }} Rooms)</strong>
            </div>
            <div class="flex items-center justify-between">
              <span class="text-slate-500">Unsettled Balance:</span>
              <strong class="font-mono font-bold text-rose-600">₹ {{ number_format(round($totalUnsettledAmount), 0) }}</strong>
            </div>
            @if($totalInwardAmount > 0)
            <div class="flex items-center justify-between">
              <span class="text-slate-500">Store Inward Purchases:</span>
              <strong class="font-mono font-bold text-amber-600">₹ {{ number_format(round($totalInwardAmount), 0) }} ({{ count($inwardStockMovements) }})</strong>
            </div>
            @endif
            <div class="flex items-center justify-between pt-1 border-t border-slate-200/70">
              <span class="text-slate-500 font-bold">Total Bill Amount:</span>
              <strong class="font-mono font-bold text-slate-900">₹ {{ number_format(round($totalBookingsBill), 0) }}</strong>
            </div>
          </div>

          @if(($activeDiningTablesCount ?? 0) > 0)
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 text-xs text-amber-800 flex items-start gap-2.5">
              <i class="fa-solid fa-triangle-exclamation text-amber-600 text-sm mt-0.5 shrink-0"></i>
              <div>
                <strong class="font-bold text-amber-900">Active Dining Notice:</strong>
                <div>{{ $activeDiningTablesCount }} table(s) have {{ $activeDiningKotsCount }} unbilled running KOT(s) (₹ {{ number_format(round($activeDiningTotal), 0) }}). Unsettled running KOTs will remain pending until billed in POS.</div>
              </div>
            </div>
          @endif

          <form id="form-complete-audit" onsubmit="submitNightAudit(event)" class="space-y-4">
            <input type="hidden" name="audit_date" value="{{ $today }}">

            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                Auditor Name:
              </label>
              <input type="text" 
                     name="auditor_name" 
                     class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-xs font-bold text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500" 
                     value="{{ auth()->user()?->name ?? 'Front Office Night Auditor' }}" 
                     required>
            </div>

            <div>
              <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                Closing Remarks:
              </label>
              <textarea name="remarks" 
                        rows="2" 
                        class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-xs text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 resize-y" 
                        placeholder="Closing notes (optional)...">{{ $existingAudit?->remarks ?? '' }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
              <button type="button" onclick="closeCompleteAuditModal()" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-all cursor-pointer">
                Cancel
              </button>
              <button type="submit" id="btn-submit-audit" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-all cursor-pointer">
                <i class="fa-solid fa-check"></i> Finalize &amp; Save
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
    @endif

<!-- PRINT REPORT CONTENT (FRONT OFFICE NIGHT AUDIT REPORT) -->
<div id="printable-night-audit-report" class="hidden print:block">
  <div class="w-full mx-auto font-sans p-0 text-slate-900 box-border">
    
    <!-- Header with Hotel Identity -->
    <div class="flex justify-between items-start border-b-2 border-indigo-700 pb-3 mb-3.5">
      <div>
        <h1 class="m-0 text-xl font-black text-indigo-950 uppercase tracking-wide">Hotel Sagar Sonnet</h1>
        <div class="text-[11px] text-slate-600 mt-1">Luxury Hospitality &amp; Premium Suites &bull; Front Office Night Audit</div>
        <div class="text-[10px] text-slate-500 mt-0.5">Station Road &bull; Front Desk Management System</div>
      </div>
      <div class="text-right">
        <div class="text-sm font-black text-indigo-700 uppercase tracking-wide">FRONT OFFICE NIGHT AUDIT REPORT</div>
        <div class="text-[11px] font-mono font-bold text-slate-900 mt-1">
          Audit Date: {{ \Carbon\Carbon::parse($selectedDate)->format('d F Y') }} ({{ \Carbon\Carbon::parse($selectedDate)->format('l') }})
        </div>
        <div class="text-[10px] text-slate-500 mt-0.5">
          Auditor: <strong>{{ $existingAudit?->auditor_name ?? auth()->user()?->name ?? 'Front Office Night Auditor' }}</strong> &bull; Status: <strong class="text-emerald-700">{{ $existingAudit ? 'AUDIT COMPLETED' : 'LIVE AUDIT' }}</strong>
        </div>
      </div>
    </div>

    <!-- 4 Front Office KPI Summary Cards (Exactly matching Front Office screen) -->
    <div class="print-avoid-break grid grid-cols-4 gap-2.5 mb-4">
      <div class="border border-slate-300 border-l-4 border-l-emerald-500 rounded-lg p-2.5 bg-white">
        <div class="text-[9px] font-extrabold text-slate-600 uppercase">TOTAL AMOUNT</div>
        <div class="text-base font-black text-emerald-600 font-mono mt-0.5">₹ {{ number_format(round($totalPayments), 0) }}</div>
        <div class="text-[8.5px] text-slate-500 mt-0.5">Total Collections: ₹ {{ number_format(round($totalPayments), 0) }}</div>
      </div>
      <div class="border border-slate-300 border-l-4 border-l-indigo-600 rounded-lg p-2.5 bg-white">
        <div class="text-[9px] font-extrabold text-slate-600 uppercase">ROOM OCCUPANCY</div>
        <div class="text-base font-black text-indigo-700 font-mono mt-0.5">{{ number_format($occupancyRate, 1) }}%</div>
        <div class="text-[8.5px] text-slate-500 mt-0.5">Occupied: {{ $occupiedRoomsCount }} &bull; Vacant: {{ $vacantRoomsCount }} &bull; Total: {{ $totalRoomsCount }}</div>
      </div>
      <div class="border border-slate-300 border-l-4 border-l-rose-600 rounded-lg p-2.5 bg-white">
        <div class="text-[9px] font-extrabold text-slate-600 uppercase">UNSETTLED BALANCE</div>
        <div class="text-base font-black {{ $totalUnsettledAmount > 0.01 ? 'text-rose-700' : 'text-emerald-700' }} font-mono mt-0.5">₹ {{ number_format(round($totalUnsettledAmount), 0) }}</div>
        <div class="text-[8.5px] {{ $totalUnsettledAmount > 0.01 ? 'text-rose-700' : 'text-slate-500' }} mt-0.5">{{ $unsettledBookingsCount }} unsettled booking(s) pending</div>
      </div>
      <div class="border border-slate-300 border-l-4 border-l-purple-600 rounded-lg p-2.5 bg-white">
        <div class="text-[9px] font-extrabold text-slate-600 uppercase">SETTLED BALANCE</div>
        <div class="text-base font-black text-purple-700 font-mono mt-0.5">₹ {{ number_format(round(max(0, $totalBookingsBill - $totalUnsettledAmount)), 0) }}</div>
        <div class="text-[8.5px] text-slate-500 mt-0.5">{{ $settledBookingsCount }} settled booking(s) cleared</div>
      </div>
    </div>

    <!-- Collections by Payment Mode Strip -->
    <div class="print-avoid-break flex items-center justify-between gap-2 p-2.5 bg-slate-50 border border-slate-300 rounded-lg text-[8.5px] mb-4">
      <div><span class="text-slate-500 font-semibold uppercase text-[7.5px] block">CASH</span> <strong class="font-mono text-slate-900 font-bold">₹ {{ number_format(round($cashCollection ?? 0), 0) }}</strong></div>
      <div class="border-l border-slate-300 pl-2.5"><span class="text-slate-500 font-semibold uppercase text-[7.5px] block">UPI / QR</span> <strong class="font-mono text-slate-900 font-bold">₹ {{ number_format(round($upiCollection ?? 0), 0) }}</strong></div>
      <div class="border-l border-slate-300 pl-2.5"><span class="text-slate-500 font-semibold uppercase text-[7.5px] block">CARD</span> <strong class="font-mono text-slate-900 font-bold">₹ {{ number_format(round($cardCollection ?? 0), 0) }}</strong></div>
      <div class="border-l border-slate-300 pl-2.5"><span class="text-slate-500 font-semibold uppercase text-[7.5px] block">BANK TRANSFER</span> <strong class="font-mono text-slate-900 font-bold">₹ {{ number_format(round($bankCollection ?? 0), 0) }}</strong></div>
      <div class="border-l border-slate-300 pl-2.5"><span class="text-slate-500 font-semibold uppercase text-[7.5px] block">ADVANCE</span> <strong class="font-mono text-emerald-700 font-bold">₹ {{ number_format(round($advancePayments ?? 0), 0) }}</strong></div>
      <div class="border-l border-slate-300 pl-2.5"><span class="text-slate-500 font-semibold uppercase text-[7.5px] block">SETTLEMENTS</span> <strong class="font-mono text-indigo-700 font-bold">₹ {{ number_format(round($settlementPayments ?? 0), 0) }}</strong></div>
      @if(isset($totalInwardAmount) && $totalInwardAmount > 0)
      <div class="border-l border-slate-300 pl-2.5"><span class="text-slate-500 font-semibold uppercase text-[7.5px] block">STORE INWARD</span> <strong class="font-mono text-amber-800 font-bold">₹ {{ number_format(round($totalInwardAmount), 0) }}</strong></div>
      @endif
    </div>

    <!-- Section 1: Today Payments (Booking Billings & Extra Services) -->
    <div class="mb-4">
      <div class="text-[11px] font-black uppercase text-indigo-950 border-b border-slate-300 pb-1 mb-1.5 flex justify-between items-center">
        <span>Today Bookings &amp; Payments ({{ count($bookingLedgers) }})</span>
        <span class="text-[9.5px] text-slate-500 normal-case">Reconciled Booking Accounts (₹ INR)</span>
      </div>
      <table class="print-table text-[8px] w-full border-collapse table-fixed">
        <thead>
          <tr>
            <th class="w-6 text-center">SL</th>
            <th class="w-18">BOOKING #</th>
            <th class="w-16">ROOM(S)</th>
            <th class="w-26">PRIMARY GUEST</th>
            <th class="w-16">SETTLE #</th>
            <th class="w-14">CHECK-IN</th>
            <th class="w-14">CHECK-OUT</th>
            <th class="w-12 text-center">STATUS</th>
            <th class="w-14 text-right">ROOM BILL</th>
            <th class="w-14 text-right">EXTRA SERV.</th>
            <th class="w-16 text-right">TOTAL BILL</th>
            <th class="w-14 text-right">PAID</th>
            <th class="w-14 text-right">REMAINING</th>
            <th class="w-14 text-center">SETTLE</th>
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
              <td class="text-center font-mono">{{ $idx + 1 }}</td>
              <td class="font-mono font-bold text-indigo-700 whitespace-nowrap truncate">{{ $bkNoDisplay }}</td>
              <td class="font-mono font-bold truncate whitespace-nowrap">{{ $roomsStr }}</td>
              <td class="font-bold truncate whitespace-nowrap">
                {{ $b['primary_guest_name'] ?? $b['guest_name'] ?? 'Guest' }}
                @if(!empty($b['customer_gstin']))
                  <span class="block text-[7.5px] font-mono text-amber-800">GSTIN: {{ $b['customer_gstin'] }}</span>
                @endif
                @if(($b['total_occupants'] ?? 1) > 1)
                  <span class="text-[7.5px] opacity-80 font-semibold">(+{{ ($b['total_occupants'] ?? 1) - 1 }})</span>
                @endif
              </td>
              <td class="font-mono font-bold text-[8px] text-teal-700 whitespace-nowrap truncate">{{ $settleDisplay }}</td>
              <td class="text-[8px] text-slate-600 whitespace-nowrap">{{ $inDateDisplay }}</td>
              <td class="text-[8px] text-slate-600 whitespace-nowrap">{{ $outDateDisplay }}</td>
              <td class="text-center text-[7.5px] whitespace-nowrap">{{ $b['stay_status'] ?? $b['status'] ?? 'Active' }}</td>
              <td class="text-right font-mono font-bold whitespace-nowrap">₹ {{ number_format(round($b['room_charges'] ?? 0), 0) }}</td>
              <td class="text-right font-mono font-bold {{ ($b['extra_service_charges'] ?? 0) > 0 ? 'text-amber-700' : 'text-slate-400' }} whitespace-nowrap">
                @if(($b['extra_service_charges'] ?? 0) > 0)
                  +₹ {{ number_format(round($b['extra_service_charges']), 0) }}
                @else
                  ₹ 0
                @endif
              </td>
              <td class="text-right font-mono font-extrabold whitespace-nowrap">₹ {{ number_format(round($b['grand_total_bill'] ?? $b['total_bill'] ?? 0), 0) }}</td>
              <td class="text-right font-mono text-emerald-700 font-bold whitespace-nowrap">₹ {{ number_format(round($pd), 0) }}</td>
              <td class="text-right font-mono font-extrabold {{ $rem > 0.01 ? 'text-rose-700' : 'text-emerald-700' }} whitespace-nowrap">₹ {{ number_format(round($rem), 0) }}</td>
              <td class="text-center text-[7.5px] font-extrabold {{ $isSet ? 'text-emerald-700' : 'text-rose-700' }} whitespace-nowrap">
                {{ $isSet ? 'SETTLED' : 'UNSETTLED' }}
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="14" class="text-center py-3.5 text-slate-400">No booking records recorded for this date.</td>
            </tr>
          @endforelse
        </tbody>
        @if(count($bookingLedgers) > 0)
          <tfoot>
            <tr class="bg-slate-50 font-extrabold">
              <td colspan="8" class="text-right uppercase text-[8px] text-slate-500">TOTALS (ROOMS / EXTRA SERV / GRAND / PAID / REM):</td>
              <td class="text-right font-mono text-[8.5px]">₹ {{ number_format(round($totalRoomChargesAll), 0) }}</td>
              <td class="text-right font-mono text-[8.5px] text-amber-700">+₹ {{ number_format(round($totalExtraChargesAll), 0) }}</td>
              <td class="text-right font-mono text-[9px] font-extrabold">₹ {{ number_format(round($totalGrandBillAll), 0) }}</td>
              <td class="text-right font-mono text-[8.5px] text-emerald-700">₹ {{ number_format(round($totalPaidAll), 0) }}</td>
              <td class="text-right font-mono text-[8.5px] {{ $totalRemainingAll > 0.01 ? 'text-rose-700' : 'text-emerald-700' }}">₹ {{ number_format(round($totalRemainingAll), 0) }}</td>
              <td class="text-center text-[8px] {{ $unsettledBookingsCount > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $unsettledBookingsCount }} Due</td>
            </tr>
          </tfoot>
        @endif
      </table>
    </div>

    <!-- Section 2: Occupied Rooms (Summary & Tariffs) -->
    <div class="print-avoid-break mb-4">
      <div class="text-[11px] font-black uppercase text-indigo-950 border-b border-slate-300 pb-1 mb-1.5 flex justify-between items-center">
        <span>Occupied Rooms ({{ $occupiedRoomsCount }})</span>
        <span class="text-[9.5px] text-slate-500 normal-case">In-House Room Occupancy &amp; Rates</span>
      </div>
      <table class="print-table text-[8px] w-full border-collapse table-fixed">
        <thead>
          <tr>
            <th class="w-6 text-center">SL</th>
            <th class="w-11 text-center">ROOM</th>
            <th class="w-22">CATEGORY</th>
            <th class="w-14">FLOOR</th>
            <th class="w-32">GUEST NAME</th>
            <th class="w-18">SETTLE #</th>
            <th class="w-16">CHECK-IN</th>
            <th class="w-16">CHECK-OUT</th>
            <th class="w-14 text-center">STAY</th>
            <th class="w-22 text-center">HOUSEKEEPING</th>
            <th class="w-20 text-right">DAY TARIFF</th>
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
              <td class="text-center font-mono">{{ $pIdx + 1 }}</td>
              <td class="text-center font-bold font-mono text-indigo-700">{{ $cleanNum }}</td>
              <td class="truncate whitespace-nowrap">{{ $rm->categoryRelation?->name ?? 'Standard' }}</td>
              <td>Floor {{ $rm->floorRelation?->floor ?? '1' }}</td>
              <td class="font-bold truncate whitespace-nowrap">{{ $occGuest }}</td>
              <td class="font-mono font-bold text-[8px] text-indigo-700 break-all">{{ $activeSettleDisplay }}</td>
              <td class="text-[8px] text-slate-600 whitespace-nowrap">{{ $activeBooking?->reserve_date ? \Carbon\Carbon::parse($activeBooking->reserve_date)->format('d M Y') : '-' }}</td>
              <td class="text-[8px] text-slate-600 whitespace-nowrap">{{ $activeBooking?->checkout_date ? \Carbon\Carbon::parse($activeBooking->checkout_date)->format('d M Y') : '-' }}</td>
              <td class="text-center text-[8px]">{{ $activeBooking?->status ?? 'Active' }}</td>
              <td class="text-center font-bold text-[8px]">{{ $hkName }}</td>
              <td class="text-right font-mono font-bold whitespace-nowrap">₹ {{ number_format(round($dayRate), 0) }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="11" class="text-center py-3.5 text-slate-400">No occupied rooms recorded on this date.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if(isset($inwardStockMovements) && $inwardStockMovements->count() > 0)
    <!-- Section: Store Inward Stock Purchases -->
    <div class="print-avoid-break mb-4">
      <div class="text-[11px] font-black uppercase text-indigo-950 border-b border-slate-300 pb-1 mb-1.5 flex justify-between items-center">
        <span>Store Inward Stock Purchases ({{ $inwardStockMovements->count() }} Entries)</span>
        <span class="text-[9.5px] font-bold text-amber-800 normal-case">Total Inward: ₹ {{ number_format(round($totalInwardAmount), 0) }}</span>
      </div>
      <table class="print-table text-[8px] w-full border-collapse table-fixed">
        <thead>
          <tr>
            <th class="w-6 text-center">SL</th>
            <th class="w-16">TIME</th>
            <th class="w-36">DISH / ITEM</th>
            <th class="w-20">REF / INV #</th>
            <th class="w-20 text-center">QTY / PLATES</th>
            <th class="w-20 text-right">UNIT COST</th>
            <th class="w-24 text-right">TOTAL AMOUNT</th>
            <th class="w-28">PERFORMED BY</th>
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
              <td class="font-bold text-slate-800">{{ $itemName }}</td>
              <td class="font-mono text-slate-600">{{ $m->reference_no ?: '-' }}</td>
              <td class="text-center font-bold text-emerald-700">+{{ $m->quantity }} Plates</td>
              <td class="text-right font-mono">{{ $m->unit_cost ? '₹ ' . number_format(round($m->unit_cost), 0) : '-' }}</td>
              <td class="text-right font-mono font-bold text-slate-900">₹ {{ number_format(round($m->total_cost), 0) }}</td>
              <td>{{ $m->performed_by ?: '-' }}</td>
              <td class="text-slate-600 truncate">{{ $m->remarks ?: '-' }}</td>
            </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr class="font-bold bg-slate-100">
            <td colspan="6" class="text-right uppercase">Total Store Inward Purchases:</td>
            <td class="text-right font-mono text-amber-900">₹ {{ number_format(round($totalInwardAmount), 0) }}</td>
            <td colspan="2"></td>
          </tr>
        </tfoot>
      </table>
    </div>
    @endif

    <!-- Auditor Remarks & Sign-off Footer -->
    <div class="print-avoid-break mt-6 pt-2.5 border-t border-slate-300">
      @if($existingAudit && $existingAudit->remarks)
        <div class="text-[10px] text-slate-600 mb-6 bg-slate-50 p-2 border border-slate-200 rounded">
          <strong>Closing Remarks:</strong> {{ $existingAudit->remarks }}
        </div>
      @endif

      <div class="flex justify-between items-end mt-9">
        <div class="text-center w-56">
          <div class="border-b border-slate-900 h-7.5 mb-1.5"></div>
          <div class="text-[11px] font-black text-slate-900">Night Auditor / Front Desk</div>
          <div class="text-[9.5px] text-slate-500">{{ $existingAudit?->auditor_name ?? auth()->user()?->name ?? 'Front Office Auditor' }}</div>
        </div>
        <div class="text-center w-40 text-[9.5px] text-slate-500">
          Hotel Sagar Sonnet PMS<br>
          Verification Stamp
        </div>
        <div class="text-center w-56">
          <div class="border-b border-slate-900 h-7.5 mb-1.5"></div>
          <div class="text-[11px] font-black text-slate-900">Duty Manager / General Manager</div>
          <div class="text-[9.5px] text-slate-500">Signature &amp; Verification</div>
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
      bar.classList.toggle('hidden', !showFilterBar);
    }

    ['all', 'settled', 'unsettled', 'company'].forEach(k => {
      const p = document.getElementById('flt-pill-' + k);
      if (!p) return;
      if (k === mode) {
        p.classList.add('ring-2', 'ring-slate-900');
      } else {
        p.classList.remove('ring-2', 'ring-slate-900');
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
      panes[i].classList.add('hidden');
      panes[i].style.display = 'none';
    }
    var tabs = document.querySelectorAll('.audit-nav-tab');
    for (var j = 0; j < tabs.length; j++) {
      tabs[j].classList.remove('active', 'bg-slate-900', 'text-white', 'shadow-sm');
      tabs[j].classList.add('bg-white', 'border', 'border-slate-200/80', 'text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-50');
    }
    
    var target = document.getElementById(tabId);
    if (target) {
      target.classList.remove('hidden');
      target.style.display = 'block';
    }
    if (el) {
      el.classList.add('active', 'bg-slate-900', 'text-white', 'shadow-sm');
      el.classList.remove('bg-white', 'border', 'border-slate-200/80', 'text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-50');
    }
  }

  function switchRoomSubView(viewId, btn) {
    var container = document.getElementById('tab-rooms');
    if (!container) return;

    var btns = container.querySelectorAll('.audit-subtab-btn');
    btns.forEach(function(b) {
      b.classList.remove('active', 'bg-slate-900', 'text-white', 'shadow-sm');
      b.classList.add('bg-white', 'border', 'border-slate-200/80', 'text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-50');
      var badge = b.querySelector('.subtab-count-badge');
      if (badge) {
        if (b.getAttribute('onclick').includes('room-inventory')) {
          badge.className = 'subtab-count-badge inline-flex items-center justify-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200';
        } else if (b.getAttribute('onclick').includes('hk-history')) {
          badge.className = 'subtab-count-badge inline-flex items-center justify-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
        } else {
          badge.className = 'subtab-count-badge inline-flex items-center justify-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200';
        }
      }
    });

    btn.classList.add('active', 'bg-slate-900', 'text-white', 'shadow-sm');
    btn.classList.remove('bg-white', 'border', 'border-slate-200/80', 'text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-50');
    var activeBadge = btn.querySelector('.subtab-count-badge');
    if (activeBadge) {
      activeBadge.className = 'subtab-count-badge inline-flex items-center justify-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-white/20 text-white';
    }

    var views = container.querySelectorAll('.room-subview');
    views.forEach(function(v) {
      v.classList.add('hidden');
      v.style.display = 'none';
    });

    var target = document.getElementById(viewId);
    if (target) {
      target.classList.remove('hidden');
      target.style.display = 'block';
    }
  }

  function openCompleteAuditModal() {
    var modal = document.getElementById('modal-complete-audit');
    if (modal) {
      modal.classList.remove('hidden');
      modal.style.display = 'flex';
    }
  }

  function closeCompleteAuditModal() {
    var modal = document.getElementById('modal-complete-audit');
    if (modal) {
      modal.classList.add('hidden');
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
        .flex { display: flex !important; }
        .items-center { align-items: center !important; }
        .items-start { align-items: flex-start !important; }
        .items-end { align-items: flex-end !important; }
        .justify-between { justify-content: space-between !important; }
        .justify-end { justify-content: flex-end !important; }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .text-left { text-align: left !important; }
        .font-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important; }
        .font-bold { font-weight: 700 !important; }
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
