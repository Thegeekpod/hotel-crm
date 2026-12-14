@extends('admin.layouts.app')

@section('title', 'Night Audit History - Hotel Sagar Sonnet Admin')


@section('content')
<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-6">

  <!-- Page Title Header (Matching Administrator Master Pages) -->
  <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm pms-p-5 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
    <div class="d-flex align-items-center pms-gap-3">
      <span class="pms-w-2-5 pms-h-2-5 rounded-pill pms-bg-indigo-500 pms-ring-4 pms-ring-indigo-50 flex-shrink-0"></span>
      <div>
        <h1 class="pms-text-base fw-bold pms-text-slate-900 pms-tracking-tight m-0">Administrator • Master Data Management</h1>
        <p class="pms-text-xs pms-text-slate-500 fw-medium pms-mt-0-5 m-0">Configure, review, and inspect permanent archives of daily hotel night audits.</p>
      </div>
    </div>
    <div class="d-flex align-items-center pms-gap-2-5">
      <a href="{{ route('frontoffice.nightaudit') }}" class="d-inline-flex align-items-center gap-2 pms-h-9-5 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-200-80 rounded-3 pms-hover-bg-slate-50 pms-hover-text-indigo-600 pms-transition-all shadow-sm text-decoration-none" title="Open Front Desk Night Audit Screen">
        <i class="fa-solid fa-table-cells-large pms-text-indigo-600"></i> Front Desk Live Audit
      </a>
    </div>
  </div>

  <!-- Admin Split Layout: Sidebar + Content -->
  <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-280px_1fr gap-4 align-items-start">

    <!-- Administrator Master Sidebar -->
    @include('admin.includes.sidebar')

    <!-- Main Content Pane -->
    <section class="pms-min-w-0 pms-space-y-6">

      <!-- Module Top Card -->
      <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm pms-p-5">
        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3">
          <div>
            <div class="d-flex align-items-center pms-gap-2-5 flex-wrap">
              <h2 class="pms-text-base fw-bold pms-text-slate-900 d-flex align-items-center gap-2 m-0">
                <i class="fa-solid fa-moon pms-text-indigo-600"></i> Night Audit History &amp; Reports
              </h2>
              <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80" id="audit-count">
                <i class="fa-solid fa-database pms-text-10px"></i> {{ $audits->total() }} Archived Audits
              </span>
            </div>
            <div class="pms-text-xs pms-text-slate-500 fw-medium mt-1">
              Permanent immutable archives of daily night audits, revenue reconciliations, and manager sign-offs.
            </div>
          </div>
        </div>
      </div>

      <!-- Top 4 KPI Metrics Row -->
      <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-xl-grid-cols-4 gap-3">
        <!-- Card 1: Completed Audits -->
        <div class="bg-white p-3 pms-sm-p-5 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex align-items-center justify-content-between pms-gap-3 pms-hover-shadow-md pms-transition-all pms-min-w-0">
          <div class="pms-min-w-0">
            <span class="pms-text-11px fw-bold text-uppercase pms-tracking-wider pms-text-slate-400 d-block text-truncate">Completed Audits</span>
            <div class="pms-text-xl pms-xl-text-2xl fw-bolder font-monospace pms-text-purple-600 mt-1 text-truncate">{{ $totalAuditsCount }}</div>
            <div class="pms-text-11px fw-semibold pms-text-slate-500 d-flex align-items-center pms-gap-1-5 mt-1 text-truncate">
              <i class="fa-solid fa-lock pms-text-emerald-500 pms-text-10px flex-shrink-0"></i> <span class="text-truncate">Archived Locked Audits</span>
            </div>
          </div>
          <div class="pms-w-11 pms-h-11 pms-xl-w-12 pms-xl-h-12 rounded-3 pms-bg-purple-50 border pms-border-purple-200-80 pms-text-purple-600 d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0">
            <i class="fa-solid fa-calendar-check"></i>
          </div>
        </div>

        <!-- Card 2: Audited Total Bill -->
        <div class="bg-white p-3 pms-sm-p-5 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex align-items-center justify-content-between pms-gap-3 pms-hover-shadow-md pms-transition-all pms-min-w-0">
          <div class="pms-min-w-0">
            <span class="pms-text-11px fw-bold text-uppercase pms-tracking-wider pms-text-slate-400 d-block text-truncate">Audited Total Bill</span>
            <div class="pms-text-xl pms-xl-text-2xl fw-bolder font-monospace pms-text-indigo-600 mt-1 text-truncate">₹ {{ number_format(round($totalAuditedRevenue), 0) }}</div>
            <div class="pms-text-11px fw-semibold pms-text-slate-500 d-flex align-items-center pms-gap-1-5 mt-1 text-truncate">
              <i class="fa-solid fa-receipt pms-text-indigo-500 pms-text-10px flex-shrink-0"></i> <span class="text-truncate">Total Hotel Billing Recorded</span>
            </div>
          </div>
          <div class="pms-w-11 pms-h-11 pms-xl-w-12 pms-xl-h-12 rounded-3 pms-bg-indigo-50 border pms-border-indigo-200-80 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0">
            <i class="fa-solid fa-receipt"></i>
          </div>
        </div>

        <!-- Card 3: Audited Collections -->
        <div class="bg-white p-3 pms-sm-p-5 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex align-items-center justify-content-between pms-gap-3 pms-hover-shadow-md pms-transition-all pms-min-w-0">
          <div class="pms-min-w-0">
            <span class="pms-text-11px fw-bold text-uppercase pms-tracking-wider pms-text-slate-400 d-block text-truncate">Audited Collections</span>
            <div class="pms-text-xl pms-xl-text-2xl fw-bolder font-monospace pms-text-emerald-600 mt-1 text-truncate">₹ {{ number_format(round($totalAuditedPayments), 0) }}</div>
            <div class="pms-text-11px fw-semibold pms-text-slate-500 d-flex align-items-center pms-gap-1-5 mt-1 text-truncate">
              <i class="fa-solid fa-cash-register pms-text-emerald-500 pms-text-10px flex-shrink-0"></i> <span class="text-truncate">Total Payments Reconciled</span>
            </div>
          </div>
          <div class="pms-w-11 pms-h-11 pms-xl-w-12 pms-xl-h-12 rounded-3 pms-bg-emerald-50 border pms-border-emerald-200-80 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0">
            <i class="fa-solid fa-hand-holding-dollar"></i>
          </div>
        </div>

        <!-- Card 4: Average Occupancy -->
        <div class="bg-white p-3 pms-sm-p-5 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex align-items-center justify-content-between pms-gap-3 pms-hover-shadow-md pms-transition-all pms-min-w-0">
          <div class="pms-min-w-0">
            <span class="pms-text-11px fw-bold text-uppercase pms-tracking-wider pms-text-slate-400 d-block text-truncate">Avg Occupancy</span>
            <div class="pms-text-xl pms-xl-text-2xl fw-bolder font-monospace pms-text-amber-600 mt-1 text-truncate">{{ number_format($avgOccupancy, 1) }}%</div>
            <div class="pms-text-11px fw-semibold pms-text-slate-500 d-flex align-items-center pms-gap-1-5 mt-1 text-truncate">
              <i class="fa-solid fa-percent pms-text-amber-500 pms-text-10px flex-shrink-0"></i> <span class="text-truncate">Overall Historical Average</span>
            </div>
          </div>
          <div class="pms-w-11 pms-h-11 pms-xl-w-12 pms-xl-h-12 rounded-3 pms-bg-amber-50 border pms-border-amber-200-80 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0">
            <i class="fa-solid fa-door-open"></i>
          </div>
        </div>
      </div>

      <!-- Control Toolbar & Filter Form -->
      <div class="bg-white rounded-4 border pms-border-slate-200-80 pms-p-3-5 shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-between pms-gap-3">
        <form action="{{ route('admin.nightaudit.index') }}" method="GET" class="d-flex align-items-center pms-gap-2-5 flex-wrap">
          
          <!-- From Date Chip -->
          <div class="d-inline-flex align-items-center gap-2 pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50-70 pms-focus-within-border-indigo-500 pms-focus-within-bg-white pms-transition-all pms-text-xs">
            <span class="pms-text-slate-500 fw-bold d-flex align-items-center pms-gap-1-5 flex-shrink-0">
              <i class="fa-regular fa-calendar pms-text-indigo-600"></i> From:
            </span>
            <input type="date" name="from_date" value="{{ $fromDate }}" class="pms-border-none bg-transparent pms-text-xs font-monospace fw-bold pms-text-slate-800 pms-focus-outline-none p-0 pms-cursor-pointer">
          </div>

          <!-- To Date Chip -->
          <div class="d-inline-flex align-items-center gap-2 pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50-70 pms-focus-within-border-indigo-500 pms-focus-within-bg-white pms-transition-all pms-text-xs">
            <span class="pms-text-slate-500 fw-bold d-flex align-items-center pms-gap-1-5 flex-shrink-0">
              <i class="fa-regular fa-calendar-check pms-text-indigo-600"></i> To:
            </span>
            <input type="date" name="to_date" value="{{ $toDate }}" class="pms-border-none bg-transparent pms-text-xs font-monospace fw-bold pms-text-slate-800 pms-focus-outline-none p-0 pms-cursor-pointer">
          </div>

          <!-- Search Input -->
          <div class="position-relative w-100 pms-sm-w-56">
            <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
            <input type="text" name="search" value="{{ $search }}" placeholder="Search auditor, remarks, date..." class="pms-h-9-5 pms-pl-8 pms-pr-3 w-100 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 pms-bg-slate-50-70 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-outline-none pms-transition-all pms-placeholder-text-slate-400">
          </div>

          <!-- Submit Filter Button -->
          <button type="submit" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9-5 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer border-0">
            <i class="fa-solid fa-filter pms-text-11px"></i> Filter
          </button>

          <!-- Reset Filter Button -->
          @if($fromDate || $toDate || $search)
            <a href="{{ route('admin.nightaudit.index') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9-5 pms-px-3-5 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm text-decoration-none" title="Clear Filters">
              <i class="fa-solid fa-rotate-left pms-text-11px"></i> Reset
            </a>
          @endif

          <a href="{{ route('admin.nightaudit.export', request()->query()) }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9-5 px-3 pms-text-xs fw-bolder text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 rounded-3 pms-transition-all shadow-sm text-decoration-none" title="Export Filtered Audits to Excel">
            <i class="fa-solid fa-file-excel pms-text-11px"></i> Export Excel
          </a>
        </form>

        <div class="pms-text-xs fw-semibold pms-text-slate-500 text-nowrap align-self-center">
          Showing <strong class="pms-text-slate-800 fw-bold">{{ $audits->count() }}</strong> of <strong class="pms-text-slate-800 fw-bold">{{ $audits->total() }}</strong> Audit Records
        </div>
      </div>

      <!-- Master Audits Table Card -->
      <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-100 text-start pms-border-collapse pms-text-xs">
            <thead>
              <tr class="pms-bg-slate-50-80 pms-text-slate-500 text-uppercase pms-tracking-wider pms-text-11px fw-bold border-bottom pms-border-slate-200-80">
                <th class="pms-px-3-5 pms-py-3 text-center pms-w-12">SL</th>
                <th class="pms-px-3-5 pms-py-3">Audit Date</th>
                <th class="pms-px-3-5 pms-py-3">Completion Time</th>
                <th class="pms-px-3-5 pms-py-3">Auditor Name</th>
                <th class="pms-px-3-5 pms-py-3 text-center">Occupancy</th>
                <th class="pms-px-3-5 pms-py-3 text-end">Total Bill (₹)</th>
                <th class="pms-px-3-5 pms-py-3 text-end">Collections (₹)</th>
                <th class="pms-px-3-5 pms-py-3 text-end">Outstanding (₹)</th>
                <th class="pms-px-3-5 pms-py-3 text-center">Status</th>
                <th class="pms-px-3-5 pms-py-3 text-center pms-w-28">Actions</th>
              </tr>
            </thead>
            <tbody class="pms-divide-y pms-divide-slate-100">
              @forelse($audits as $idx => $a)
                @php
                  $sl = ($audits->currentPage() - 1) * $audits->perPage() + $idx + 1;
                  $occRate = (float)$a->occupancy_rate;
                  $occPillClass = $occRate >= 70 ? 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200-80' : ($occRate >= 30 ? 'pms-bg-indigo-50 pms-text-indigo-700 pms-border-indigo-200-80' : 'pms-bg-amber-50 pms-text-amber-700 pms-border-amber-200-80');

                  // Accurate calculations from snapshot
                  $snap = $a->audit_snapshot;
                  $rowBill = 0;
                  $rowPaid = (float)$a->total_payments;
                  $rowDue = 0;
                  if (!empty($snap['guests_list']) && is_array($snap['guests_list'])) {
                    foreach ($snap['guests_list'] as $g) {
                      $rowBill += (float)($g['total_bill'] ?? 0);
                      $rowDue += (float)($g['remaining_amount'] ?? 0);
                    }
                  }
                  if ($rowBill <= 0) {
                    $rowBill = (float)$a->total_revenue;
                    $rowDue = max(0, $rowBill - $rowPaid);
                  }
                  $isTodayAudit = $a->audit_date ? \Carbon\Carbon::parse($a->audit_date)->isToday() : false;
                @endphp
                <tr class="pms-hover-bg-slate-50-80 pms-transition-colors">
                  <!-- SL -->
                  <td class="pms-px-3-5 pms-py-3 text-center font-monospace fw-bold pms-text-slate-400 pms-text-11px">
                    #{{ sprintf('%02d', $sl) }}
                  </td>

                  <!-- Audit Date -->
                  <td class="pms-px-3-5 pms-py-3">
                    <div class="fw-bold pms-text-slate-900 d-flex align-items-center pms-gap-1-5">
                      <i class="fa-regular fa-calendar-check pms-text-indigo-600 pms-text-11px"></i>
                      {{ $a->audit_date->format('d M Y') }}
                    </div>
                    <div class="pms-text-10px pms-text-slate-400 fw-semibold ps-3">
                      {{ $a->audit_date->format('l') }}
                    </div>
                  </td>

                  <!-- Completion Time -->
                  <td class="pms-px-3-5 pms-py-3 font-monospace pms-text-11px pms-text-slate-500">
                    @if($a->completed_at)
                      <span class="d-inline-flex align-items-center pms-gap-1-5">
                        <i class="fa-regular fa-clock pms-text-slate-400 pms-text-10px"></i>
                        {{ $a->completed_at->format('h:i A') }}
                      </span>
                    @else
                      <span class="pms-text-slate-300">N/A</span>
                    @endif
                  </td>

                  <!-- Auditor Name -->
                  <td class="pms-px-3-5 pms-py-3 fw-semibold pms-text-slate-700">
                    <div class="d-flex align-items-center pms-gap-1-5">
                      <i class="fa-solid fa-user-check pms-text-emerald-500 pms-text-11px"></i>
                      <span>{{ $a->auditor_name ?: ($a->auditor?->name ?? 'Front Office Auditor') }}</span>
                    </div>
                  </td>

                  <!-- Occupancy Pill -->
                  <td class="pms-px-3-5 pms-py-3 text-center">
                    <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold border {{ $occPillClass }}" title="{{ $a->occupied_rooms }} of {{ $a->total_rooms }} rooms occupied">
                      <i class="fa-solid fa-bed pms-text-10px"></i> {{ number_format($a->occupancy_rate, 1) }}%
                    </span>
                  </td>

                  <!-- Total Bill (₹) -->
                  <td class="pms-px-3-5 pms-py-3 text-end fw-bold font-monospace pms-text-indigo-700 pms-text-xs">
                    ₹ {{ number_format(round($rowBill), 0) }}
                  </td>

                  <!-- Collections (₹) -->
                  <td class="pms-px-3-5 pms-py-3 text-end fw-bold font-monospace pms-text-emerald-700 pms-text-xs" title="Cash: ₹{{ number_format(round($a->cash_collection), 0) }} • UPI: ₹{{ number_format(round($a->upi_collection), 0) }} • Card: ₹{{ number_format(round($a->card_collection), 0) }} • Bank: ₹{{ number_format(round($a->bank_collection), 0) }}">
                    ₹ {{ number_format(round($rowPaid), 0) }}
                  </td>

                  <!-- Outstanding (₹) -->
                  <td class="pms-px-3-5 pms-py-3 text-end fw-bold font-monospace pms-text-xs {{ $rowDue > 0 ? 'pms-text-rose-600' : 'pms-text-emerald-600' }}">
                    ₹ {{ number_format(round($rowDue), 0) }}
                  </td>

                  <!-- Status -->
                  <td class="pms-px-3-5 pms-py-3 text-center">
                    <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">
                      <i class="fa-solid fa-lock pms-text-9px"></i> COMPLETED
                    </span>
                  </td>

                  <!-- Actions -->
                  <td class="pms-px-3-5 pms-py-3 text-center">
                    <div class="d-inline-flex align-items-center pms-gap-1-5 justify-content-center">
                      <button type="button" class="pms-w-8 pms-h-8 rounded-2 pms-bg-indigo-50 pms-hover-bg-indigo-100 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-transition-all pms-cursor-pointer shadow-sm border-0" onclick="viewAuditDossier({{ $a->id }})" title="View Details">
                        <i class="fa-solid fa-eye pms-text-xs"></i>
                      </button>
                      <button type="button" class="pms-w-8 pms-h-8 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center pms-transition-all pms-cursor-pointer shadow-sm border-0" onclick="printAuditById({{ $a->id }})" title="Print or Save Night Audit PDF">
                        <i class="fa-solid fa-file-pdf pms-text-rose-600 pms-text-xs"></i>
                      </button>
                      <a href="{{ route('admin.nightaudit.export-single', $a->id) }}" class="pms-w-8 pms-h-8 rounded-2 pms-bg-emerald-50 pms-hover-bg-emerald-100 pms-text-emerald-700 d-flex align-items-center justify-content-center pms-transition-all shadow-sm text-decoration-none" title="Export Night Audit Excel">
                        <i class="fa-solid fa-file-excel pms-text-xs"></i>
                      </a>
                      @if($isTodayAudit)
                        <a href="{{ route('frontoffice.nightaudit') }}" class="pms-w-8 pms-h-8 rounded-2 pms-bg-emerald-50 pms-hover-bg-emerald-100 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-transition-all shadow-sm" title="Re-Run Today's Audit">
                          <i class="fa-solid fa-rotate pms-text-xs"></i>
                        </a>
                      @endif
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="10" class="text-center py-5 px-3 pms-text-slate-400">
                    <div class="pms-w-14 pms-h-14 rounded-pill pms-bg-slate-100 pms-text-slate-400 d-flex align-items-center justify-content-center mx-auto pms-mb-3 pms-text-xl">
                      <i class="fa-solid fa-calendar-xmark"></i>
                    </div>
                    <div class="pms-text-sm fw-bold pms-text-slate-700">No night audit records found</div>
                    <div class="pms-text-xs mt-1 pms-text-slate-500">
                      Try adjusting your date range filters or search keywords above.
                    </div>
                    @if($fromDate || $toDate || $search)
                      <div class="mt-3">
                        <a href="{{ route('admin.nightaudit.index') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-8 pms-px-3-5 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm">
                          <i class="fa-solid fa-rotate-left pms-text-10px"></i> Clear All Filters
                        </a>
                      </div>
                    @endif
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if($audits->hasPages())
          <div class="pms-px-5 pms-py-3-5 border-top pms-border-slate-200-80 bg-white d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3 pms-text-xs pms-text-slate-500">
            <div class="fw-medium">
              Showing {{ $audits->firstItem() }} to {{ $audits->lastItem() }} of {{ $audits->total() }} entries
            </div>
            <div>
              {{ $audits->links() }}
            </div>
          </div>
        @endif
      </div>

    </section>
  </div>
</main>

<!-- AUDIT DOSSIER MODAL -->
<div class="position-fixed pms-inset-0 pms-z-60 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-2 pms-sm-p-5 d-none" id="audit-dossier-modal">
  <div class="bg-white w-100 pms-max-w-6xl pms-h-94vh pms-sm-h-90vh pms-max-h-95vh rounded-4 shadow-lg border pms-border-slate-200 d-flex flex-column overflow-hidden">
    
    <!-- Modal Top Header -->
    <div class="pms-bg-gradient-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-4 py-3 d-flex align-items-center justify-content-between flex-shrink-0">
      <div class="d-flex align-items-center pms-gap-3">
        <div class="pms-w-9 pms-h-9 rounded-3 pms-bg-white-10 d-flex align-items-center justify-content-center text-white flex-shrink-0">
          <i class="fa-solid fa-moon pms-text-base"></i>
        </div>
        <div>
          <h3 id="md-title" class="pms-text-base fw-bold text-white">Night Audit Details</h3>
          <div id="md-subtitle" class="pms-text-xs pms-text-indigo-100 fw-medium pms-mt-0-5"></div>
        </div>
      </div>
      <button type="button" onclick="closeAuditModal()" class="pms-w-8 pms-h-8 rounded-2 pms-bg-white-10 pms-hover-bg-white-20 text-white d-flex align-items-center justify-content-center pms-transition-colors pms-text-lg fw-bold pms-cursor-pointer" title="Close Modal">&times;</button>
    </div>

    <!-- Modal Body -->
    <div id="md-content" class="p-0 overflow-hidden pms-bg-slate-50 pms-flex-1 pms-min-h-0 d-flex flex-column">
      <div class="text-center py-5 pms-text-slate-500">
        <i class="fa-solid fa-spinner fa-spin pms-text-2xl pms-text-indigo-600"></i>
        <div class="mt-2 pms-text-xs fw-bold pms-text-slate-600">Loading audit details...</div>
      </div>
    </div>

    <!-- Modal Footer -->
    <div class="px-4 pms-py-3-5 bg-white border-top pms-border-slate-200 d-flex justify-content-end align-items-center pms-gap-2-5 flex-shrink-0">
      <button type="button" id="btn-print-dossier" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer border-0">
        <i class="fa-solid fa-file-pdf pms-text-rose-300"></i> Print / PDF Dossier
      </button>
      <a id="btn-export-dossier-excel" href="#" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bolder text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 rounded-3 pms-transition-all shadow-sm text-decoration-none">
        <i class="fa-solid fa-file-excel"></i> Export Excel
      </a>
      <button type="button" onclick="closeAuditModal()" class="d-inline-flex align-items-center pms-h-9 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer">
        Close
      </button>
    </div>

  </div>
</div>

<!-- HIDDEN PRINT AREA -->
<div id="printable-audit-container" class="d-none d-print-block"></div>

@endsection

@push('scripts')
<script>
  let currentLoadedAudit = null;

  function viewAuditDossier(auditId) {
    const modal = document.getElementById('audit-dossier-modal');
    const content = document.getElementById('md-content');
    const title = document.getElementById('md-title');
    const subtitle = document.getElementById('md-subtitle');
    const printBtn = document.getElementById('btn-print-dossier');
    const exportBtn = document.getElementById('btn-export-dossier-excel');
    if (exportBtn) {
      exportBtn.href = `{{ url('admin/nightaudit') }}/${auditId}/export`;
    }

    if (modal) {
      modal.classList.remove('d-none');
      modal.classList.add('d-flex');
    }
    content.innerHTML = `
      <div class="text-center py-5 pms-text-slate-500">
        <i class="fa-solid fa-spinner fa-spin pms-text-2xl pms-text-indigo-600"></i>
        <div class="mt-2 pms-text-xs fw-bold pms-text-slate-600">Loading audit details...</div>
      </div>
    `;

    fetch(`{{ url('/admin/nightaudit') }}/${auditId}`)
      .then(res => res.json())
      .then(data => {
        if (!data.success || !data.audit) {
          content.innerHTML = `<div class="text-center pms-py-10 pms-text-rose-500 fw-bold pms-text-xs">Failed to load audit record.</div>`;
          return;
        }

        const a = data.audit;
        currentLoadedAudit = a;

        const auditDateFormatted = a.audit_date ? new Date(a.audit_date).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : 'N/A';
        const auditDay = a.audit_date ? new Date(a.audit_date).toLocaleDateString('en-US', { weekday: 'long' }) : '';
        const completedTime = a.completed_at ? new Date(a.completed_at).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }) : 'N/A';
        const auditorName = a.auditor_name || (a.auditor ? a.auditor.name : 'Auditor');

        title.textContent = `Night Audit Details • ${auditDateFormatted}`;
        subtitle.textContent = `${auditorName} • ${completedTime}`;

        const snapshot = a.audit_snapshot || {};
        const payments = snapshot.payments_list || [];
        const occupiedRooms = snapshot.occupied_rooms || [];
        const hkHistories = snapshot.housekeeping_histories || [];
        const opHistories = snapshot.operational_histories || [];
        const guestsList = snapshot.guests_list || [];
        const unsettled = snapshot.unsettled_summary || {};
        const inwardStock = snapshot.inward_stock || [];
        const totalInwardAmount = Number(snapshot.total_inward_amount || 0);

        let totalRoomBill = 0;
        let totalExtraServices = 0;
        let totalGrandBill = 0;
        let totalPaid = 0;
        let totalDue = 0;
        let settledCount = 0;
        let unsettledCount = 0;

        if (guestsList && guestsList.length > 0) {
          guestsList.forEach(g => {
            const r = Number(g.room_charges !== undefined ? g.room_charges : ((g.total_bill || 0) - Number(g.extra_service_charges || 0)));
            const e = Number(g.extra_service_charges || 0);
            const b = Number(g.grand_total_bill !== undefined ? g.grand_total_bill : (g.total_bill || 0));
            const p = Number(g.paid_amount || 0);
            const d = Number(g.remaining_amount || 0);
            totalRoomBill += r;
            totalExtraServices += e;
            totalGrandBill += b;
            totalPaid += p;
            totalDue += d;
            if (d <= 0.01) {
              settledCount++;
            } else {
              unsettledCount++;
            }
          });
        } else {
          totalGrandBill = Number(a.total_revenue || a.room_revenue || 0);
          totalRoomBill = Number(a.room_revenue || totalGrandBill);
          totalExtraServices = Math.max(0, totalGrandBill - totalRoomBill);
          totalPaid = Number(a.total_payments || 0);
          totalDue = Math.max(0, totalGrandBill - totalPaid);
        }

        content.innerHTML = `
          <!-- Fixed Modal Navigation Tabs -->
          <div class="d-flex align-items-center gap-2 pms-p-3 bg-white border-bottom pms-border-slate-200-80 overflow-x-auto flex-shrink-0">
            <button type="button" class="dossier-tab-btn d-inline-flex align-items-center gap-2 pms-px-3-5 py-2 rounded-3 pms-text-xs fw-bold pms-transition-all text-nowrap pms-cursor-pointer pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80" onclick="switchDossierTab('md-tab-summary', this)">
              <i class="fa-solid fa-chart-pie pms-text-11px"></i> Summary &amp; Reconciliations
            </button>
            <button type="button" class="dossier-tab-btn d-inline-flex align-items-center gap-2 pms-px-3-5 py-2 rounded-3 pms-text-xs fw-semibold pms-text-slate-600 bg-white border pms-border-slate-200-80 pms-hover-bg-slate-50 pms-transition-all text-nowrap pms-cursor-pointer" onclick="switchDossierTab('md-tab-payments', this)">
              <i class="fa-solid fa-receipt pms-text-11px"></i> Today Bookings / Payments (${guestsList.length})
            </button>
            <button type="button" class="dossier-tab-btn d-inline-flex align-items-center gap-2 pms-px-3-5 py-2 rounded-3 pms-text-xs fw-semibold pms-text-slate-600 bg-white border pms-border-slate-200-80 pms-hover-bg-slate-50 pms-transition-all text-nowrap pms-cursor-pointer" onclick="switchDossierTab('md-tab-rooms', this)">
              <i class="fa-solid fa-bed pms-text-11px"></i> Occupied Rooms (${occupiedRooms.length})
            </button>
            <button type="button" class="dossier-tab-btn d-inline-flex align-items-center gap-2 pms-px-3-5 py-2 rounded-3 pms-text-xs fw-semibold pms-text-slate-600 bg-white border pms-border-slate-200-80 pms-hover-bg-slate-50 pms-transition-all text-nowrap pms-cursor-pointer" onclick="switchDossierTab('md-tab-hk', this)">
              <i class="fa-solid fa-broom pms-text-11px"></i> Housekeeping (${hkHistories.length})
            </button>
            <button type="button" class="dossier-tab-btn d-inline-flex align-items-center gap-2 pms-px-3-5 py-2 rounded-3 pms-text-xs fw-semibold pms-text-slate-600 bg-white border pms-border-slate-200-80 pms-hover-bg-slate-50 pms-transition-all text-nowrap pms-cursor-pointer" onclick="switchDossierTab('md-tab-op', this)">
              <i class="fa-solid fa-sliders pms-text-11px"></i> Operational (${opHistories.length})
            </button>
            <button type="button" class="dossier-tab-btn d-inline-flex align-items-center gap-2 pms-px-3-5 py-2 rounded-3 pms-text-xs fw-semibold pms-text-slate-600 bg-white border pms-border-slate-200-80 pms-hover-bg-slate-50 pms-transition-all text-nowrap pms-cursor-pointer" onclick="switchDossierTab('md-tab-inward', this)">
              <i class="fa-solid fa-boxes-stacked pms-text-11px"></i> Store Inward (${inwardStock.length})
              ${totalInwardAmount > 0 ? `<span class="d-inline-flex align-items-center pms-px-1-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-amber-100 pms-text-amber-800">₹${totalInwardAmount.toFixed(2)}</span>` : ''}
            </button>
          </div>

          <!-- Scrollable Tab Panes Container -->
          <div class="overflow-y-auto pms-p-3-5 pms-sm-p-5 pms-flex-1 pms-min-h-0 pms-space-y-4 overscroll-contain">

            <!-- TAB 1: SUMMARY & RECONCILIATIONS -->
            <div id="md-tab-summary" class="dossier-tab-pane pms-space-y-4">
              
              <!-- Top Key Data Strip -->
              <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 shadow-sm bs-grid pms-grid-cols-2 pms-md-grid-cols-4 gap-3 pms-text-xs">
                <div>
                  <div class="pms-text-11px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Audit Date</div>
                  <div class="pms-text-sm fw-bold pms-text-slate-900 pms-mt-0-5">${auditDateFormatted} <span class="pms-text-xs pms-text-slate-400 fw-medium">(${auditDay})</span></div>
                </div>
                <div>
                  <div class="pms-text-11px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Completion Time</div>
                  <div class="pms-text-sm fw-bold font-monospace pms-text-slate-900 pms-mt-0-5">${completedTime}</div>
                </div>
                <div>
                  <div class="pms-text-11px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Auditor Name</div>
                  <div class="pms-text-sm fw-bold pms-text-slate-900 pms-mt-0-5">${escapeHtml(auditorName)}</div>
                </div>
                <div>
                  <div class="pms-text-11px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Status</div>
                  <div class="pms-mt-0-5">
                    <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">
                      <i class="fa-solid fa-lock pms-text-9px"></i> ${escapeHtml(a.status || 'COMPLETED')}
                    </span>
                  </div>
                </div>
              </div>

              <!-- Collections & Revenue 2-Columns Grid -->
              <div class="bs-grid pms-grid-cols-1 pms-md-grid-cols-2 gap-3">
                
                <!-- Collections Box -->
                <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 shadow-sm">
                  <div class="d-flex align-items-center gap-2 pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-700 pms-pb-2-5 border-bottom pms-border-slate-100">
                    <i class="fa-solid fa-cash-register pms-text-emerald-600"></i> Collections Breakdown
                  </div>
                  <div class="pms-divide-y pms-divide-slate-100 pms-text-xs">
                    <div class="d-flex align-items-center justify-content-between py-2"><span class="pms-text-slate-500 fw-semibold">Cash:</span><span class="fw-bold font-monospace pms-text-emerald-600">₹ ${fmt(a.cash_collection)}</span></div>
                    <div class="d-flex align-items-center justify-content-between py-2"><span class="pms-text-slate-500 fw-semibold">UPI / Digital:</span><span class="fw-bold font-monospace pms-text-indigo-600">₹ ${fmt(a.upi_collection)}</span></div>
                    <div class="d-flex align-items-center justify-content-between py-2"><span class="pms-text-slate-500 fw-semibold">Card / POS:</span><span class="fw-bold font-monospace pms-text-amber-600">₹ ${fmt(a.card_collection)}</span></div>
                    <div class="d-flex align-items-center justify-content-between py-2"><span class="pms-text-slate-500 fw-semibold">Bank Transfer:</span><span class="fw-bold font-monospace pms-text-sky-600">₹ ${fmt(a.bank_collection)}</span></div>
                    <div class="d-flex align-items-center justify-content-between pms-pt-2-5 pms-border-t-2 pms-border-slate-200 pms-text-sm fw-bold">
                      <span class="pms-text-slate-900">Total Collections:</span>
                      <span class="font-monospace pms-text-emerald-600 fw-bolder">₹ ${fmt(a.total_payments)}</span>
                    </div>
                  </div>
                </div>

                <!-- Revenue Box -->
                <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 shadow-sm">
                  <div class="d-flex align-items-center gap-2 pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-700 pms-pb-2-5 border-bottom pms-border-slate-100">
                    <i class="fa-solid fa-chart-line pms-text-indigo-600"></i> Revenue Reconciliation
                  </div>
                  <div class="pms-divide-y pms-divide-slate-100 pms-text-xs">
                    <div class="d-flex align-items-center justify-content-between py-2"><span class="pms-text-slate-500 fw-semibold">Room Tariff Revenue:</span><span class="fw-bold font-monospace pms-text-indigo-600">₹ ${fmt(a.room_revenue)}</span></div>
                    ${Number(a.food_revenue || 0) > 0 ? `<div class="d-flex align-items-center justify-content-between py-2"><span class="pms-text-slate-500 fw-semibold">Food / Meal Plans:</span><span class="fw-bold font-monospace pms-text-slate-800">₹ ${fmt(a.food_revenue)}</span></div>` : ''}
                    <div class="d-flex align-items-center justify-content-between py-2"><span class="pms-text-slate-500 fw-semibold">Tax / GST:</span><span class="fw-bold font-monospace pms-text-slate-800">₹ ${fmt(a.tax_amount)}</span></div>
                    <div class="d-flex align-items-center justify-content-between py-2"><span class="pms-text-slate-500 fw-semibold">Discount:</span><span class="fw-bold font-monospace pms-text-rose-600">- ₹ ${fmt(a.discount_amount)}</span></div>
                    <div class="d-flex align-items-center justify-content-between pms-pt-2-5 pms-border-t-2 pms-border-slate-200 pms-text-sm fw-bold">
                      <span class="pms-text-slate-900">Total Revenue:</span>
                      <span class="font-monospace pms-text-purple-600 fw-bolder">₹ ${fmt(a.total_revenue)}</span>
                    </div>
                  </div>
                </div>

              </div>

              <!-- Rooms & Occupancy KPI Grid -->
              <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 shadow-sm">
                <div class="d-flex align-items-center gap-2 pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-700 pms-pb-2-5 border-bottom pms-border-slate-100">
                  <i class="fa-solid fa-bed pms-text-indigo-600"></i> Rooms &amp; Occupancy
                </div>
                <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-4 pms-gap-3 text-center pms-mt-3">
                  <div class="pms-bg-slate-50-70 border pms-border-slate-200-80 rounded-3 pms-p-3">
                    <div class="pms-text-11px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Occupancy Rate</div>
                    <div class="pms-text-lg fw-bolder font-monospace pms-text-indigo-600 mt-1">${Number(a.occupancy_rate || 0).toFixed(1)}%</div>
                  </div>
                  <div class="pms-bg-slate-50-70 border pms-border-slate-200-80 rounded-3 pms-p-3">
                    <div class="pms-text-11px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Occupied Rooms</div>
                    <div class="pms-text-lg fw-bolder font-monospace pms-text-slate-800 mt-1">${a.occupied_rooms || 0} / ${a.total_rooms || 0}</div>
                  </div>
                  <div class="pms-bg-slate-50-70 border pms-border-slate-200-80 rounded-3 pms-p-3">
                    <div class="pms-text-11px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Vacant Rooms</div>
                    <div class="pms-text-lg fw-bolder font-monospace pms-text-emerald-600 mt-1">${a.vacant_rooms || 0}</div>
                  </div>
                  <div class="pms-bg-slate-50-70 border pms-border-slate-200-80 rounded-3 pms-p-3">
                    <div class="pms-text-11px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">ADR / RevPAR</div>
                    <div class="pms-text-base fw-bolder font-monospace pms-text-slate-800 mt-1">₹ ${Number(a.adr || 0).toFixed(0)} / ₹ ${Number(a.revpar || 0).toFixed(0)}</div>
                  </div>
                </div>
              </div>

              <!-- Unsettled Folio Balances Box -->
              <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 shadow-sm">
                <div class="d-flex align-items-center gap-2 pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-700 pms-pb-2-5 border-bottom pms-border-slate-100">
                  <i class="fa-solid fa-clock pms-text-amber-600"></i> Folio Reconciliations
                </div>
                <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-3 pms-gap-3 text-center pms-mt-3">
                  <div class="pms-bg-rose-50-60 border pms-border-rose-200-80 rounded-3 pms-p-3">
                    <div class="pms-text-11px fw-bold pms-text-rose-700 text-uppercase pms-tracking-wider">Outstanding Unsettled Due</div>
                    <div class="pms-text-lg fw-bolder font-monospace pms-text-rose-700 mt-1">₹ ${fmt(unsettled.total_unsettled_amount || 0)}</div>
                  </div>
                  <div class="pms-bg-slate-50-70 border pms-border-slate-200-80 rounded-3 pms-p-3">
                    <div class="pms-text-11px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Unsettled Folios</div>
                    <div class="pms-text-lg fw-bolder font-monospace pms-text-rose-600 mt-1">${unsettled.unsettled_bookings_count || 0} Folio(s)</div>
                  </div>
                  <div class="pms-bg-emerald-50-60 border pms-border-emerald-200-80 rounded-3 pms-p-3">
                    <div class="pms-text-11px fw-bold pms-text-emerald-700 text-uppercase pms-tracking-wider">Settled Folios</div>
                    <div class="pms-text-lg fw-bolder font-monospace pms-text-emerald-700 mt-1">${unsettled.settled_bookings_count || 0} Folio(s)</div>
                  </div>
                </div>
              </div>

              ${(snapshot.summary && snapshot.summary.active_dining_tables_count > 0) ? `
                <div class="pms-bg-amber-50 border pms-border-amber-200-90 rounded-4 pms-p-3-5 shadow-sm d-flex align-items-center pms-gap-3">
                  <div class="pms-w-9 pms-h-9 rounded-3 pms-bg-amber-100 pms-text-amber-800 d-flex align-items-center justify-content-center flex-shrink-0">
                    <i class="fa-solid fa-utensils pms-text-sm"></i>
                  </div>
                  <div class="pms-text-xs">
                    <div class="fw-bold pms-text-amber-900">Active Restaurant Dining Sessions at Audit Time</div>
                    <div class="pms-text-amber-700 pms-mt-0-5">${snapshot.summary.active_dining_tables_count} table(s) had ${snapshot.summary.active_dining_kots_count || 0} active running KOT(s) pending settlement.</div>
                  </div>
                </div>
              ` : ''}

              <!-- Remarks -->
              ${a.remarks ? `
                <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 shadow-sm">
                  <div class="d-flex align-items-center gap-2 pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-700 pb-2 border-bottom pms-border-slate-100">
                    <i class="fa-solid fa-comment-dots pms-text-indigo-600"></i> Auditor Remarks
                  </div>
                  <div class="pms-text-xs pms-text-slate-600 lh-lg mt-2">${escapeHtml(a.remarks)}</div>
                </div>
              ` : ''}

            </div>

            <!-- TAB 2: TODAY PAYMENTS (Clean Minimalistic Bordered Ledger) -->
            <div id="md-tab-payments" class="dossier-tab-pane d-none pms-space-y-2-5">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-px-3 py-2">
                <div class="d-flex align-items-center pms-gap-1-5 flex-wrap">
                  <button type="button" onclick="filterAdminAuditLedgers('all', this)" class="admin-audit-flt-btn pms-px-2-5 py-1 rounded-2 pms-text-11px fw-bold pms-bg-slate-900 text-white pms-cursor-pointer">All (${guestsList.length})</button>
                  <button type="button" onclick="filterAdminAuditLedgers('settled', this)" class="admin-audit-flt-btn pms-px-2-5 py-1 rounded-2 pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200 pms-cursor-pointer">Settled (${settledCount})</button>
                  <button type="button" onclick="filterAdminAuditLedgers('unsettled', this)" class="admin-audit-flt-btn pms-px-2-5 py-1 rounded-2 pms-text-11px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200 pms-cursor-pointer">Unsettled (${unsettledCount})</button>
                  <button type="button" onclick="filterAdminAuditLedgers('company', this)" class="admin-audit-flt-btn pms-px-2-5 py-1 rounded-2 pms-text-11px fw-bold pms-bg-amber-50 pms-text-amber-800 border pms-border-amber-200 pms-cursor-pointer">Company (${guestsList.filter(x => x.is_company).length})</button>
                </div>
              </div>
              <div class="bg-white border pms-border-slate-200 rounded-3 overflow-x-auto">
                <table class="w-100 text-start pms-border-collapse pms-text-xs" style="border-collapse:collapse;">
                  <thead>
                    <tr class="pms-bg-slate-50 pms-text-slate-600 text-uppercase pms-tracking-wider pms-text-11px fw-bold">
                      <th class="pms-px-3 pms-py-2-5 text-center pms-w-11 border pms-border-slate-200">SL</th>
                      <th class="pms-px-3 pms-py-2-5 border pms-border-slate-200">Booking #</th>
                      <th class="pms-px-3 pms-py-2-5 border pms-border-slate-200">Room(s)</th>
                      <th class="pms-px-3 pms-py-2-5 border pms-border-slate-200">Guest Name</th>
                      <th class="pms-px-3 pms-py-2-5 border pms-border-slate-200">Stay Dates</th>
                      <th class="pms-px-3 pms-py-2-5 text-center border pms-border-slate-200">Status</th>
                      <th class="pms-px-3 pms-py-2-5 text-end border pms-border-slate-200">Total Bill</th>
                      <th class="pms-px-3 pms-py-2-5 text-end border pms-border-slate-200">Paid</th>
                      <th class="pms-px-3 pms-py-2-5 text-end border pms-border-slate-200">Remaining</th>
                      <th class="pms-px-3 pms-py-2-5 text-center border pms-border-slate-200">Settlement</th>
                      <th class="pms-px-3 pms-py-2-5 text-center border pms-border-slate-200 pms-w-20">Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    ${guestsList.length > 0 ? guestsList.map((g, idx) => {
                      const roomsList = Array.isArray(g.rooms) && g.rooms.length > 0 ? g.rooms : [{ room_number: g.room_number || 'Room', floor: '1' }];
                      const pName = g.primary_guest_name || g.guest_name || 'Guest';
                      const validRooms = roomsList.filter(r => r.room_number && r.room_number !== '-' && r.room_number !== 'N/A');
                      const bkNo = (g.booking_number && g.booking_number !== '-' && g.booking_number !== 'N/A') ? g.booking_number : (g.booking_id ? ('RES-' + g.booking_id) : 'N/A');
                      const inDate = (g.checkin_date && g.checkin_date !== '-' && g.checkin_date !== 'N/A') ? g.checkin_date : 'N/A';
                      const outDate = (g.checkout_date && g.checkout_date !== '-' && g.checkout_date !== 'N/A') ? g.checkout_date : 'N/A';
                      const bid = g.booking_id || g.id;
                      const isNumericId = bid && /^\d+$/.test(String(bid));
                      const auditDateParam = a.audit_date ? String(a.audit_date).slice(0, 10) : '';

                      return `
                        <tr class="admin-ledger-row pms-hover-bg-slate-50-80 pms-transition-colors" data-settled="${g.is_settled ? '1' : '0'}" data-company="${g.is_company ? '1' : '0'}">
                          <td class="pms-px-3 pms-py-2-5 text-center font-monospace fw-bold pms-text-slate-500 pms-text-xs border pms-border-slate-200">${idx + 1}</td>
                          <td class="pms-px-3 pms-py-2-5 fw-bold pms-text-indigo-700 font-monospace pms-text-xs text-nowrap border pms-border-slate-200">
                            ${bkNo !== 'N/A' ? escapeHtml(bkNo) : '<span class="pms-text-slate-400">N/A</span>'}
                          </td>
                          <td class="pms-px-3 pms-py-2-5 font-monospace fw-semibold pms-text-slate-700 text-nowrap border pms-border-slate-200">
                            ${validRooms.length > 0 ? validRooms.map(r => escapeHtml(r.room_number)).join(', ') : '<span class="pms-text-slate-400">N/A</span>'}
                          </td>
                          <td class="pms-px-3 pms-py-2-5 fw-semibold pms-text-slate-900 border pms-border-slate-200">
                            ${escapeHtml(pName)}
                            ${g.is_company && g.company_name && g.company_name !== '-' ? `<div class="pms-text-10px fw-bold pms-text-amber-700 pms-mt-0-5"><i class="fa-solid fa-building pms-text-9px pms-mr-0-5"></i> ${escapeHtml(g.company_name)}</div>` : ''}
                          </td>
                          <td class="pms-px-3 pms-py-2-5 pms-text-11px pms-text-slate-600 text-nowrap border pms-border-slate-200">
                            ${inDate !== 'N/A' ? `${escapeHtml(inDate)} &rarr; ${escapeHtml(outDate)}` : 'N/A'}
                          </td>
                          <td class="pms-px-3 pms-py-2-5 text-center text-nowrap border pms-border-slate-200">
                            <span class="px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-slate-100 pms-text-slate-700 border pms-border-slate-200">
                              ${escapeHtml(g.stay_status || g.status || 'Active')}
                            </span>
                          </td>
                          <td class="pms-px-3 pms-py-2-5 text-end font-monospace fw-bold pms-text-slate-900 text-nowrap border pms-border-slate-200">
                            ₹ ${fmt(g.grand_total_bill !== undefined ? g.grand_total_bill : g.total_bill)}
                          </td>
                          <td class="pms-px-3 pms-py-2-5 text-end font-monospace pms-text-emerald-700 fw-bold text-nowrap border pms-border-slate-200">
                            ₹ ${fmt(g.paid_amount)}
                          </td>
                          <td class="pms-px-3 pms-py-2-5 text-end font-monospace fw-bold ${Number(g.remaining_amount || 0) > 0.01 ? 'pms-text-rose-600' : 'pms-text-slate-500'} text-nowrap border pms-border-slate-200">
                            ₹ ${fmt(g.remaining_amount)}
                          </td>
                          <td class="pms-px-3 pms-py-2-5 text-center text-nowrap border pms-border-slate-200">
                            ${g.is_settled ? `
                              <span class="pms-text-10px fw-bold px-2 pms-py-0-5 rounded-pill pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200 d-inline-flex align-items-center gap-1">
                                <i class="fa-solid fa-circle-check pms-text-9px"></i> Settled
                              </span>
                            ` : `
                              <span class="pms-text-10px fw-bold px-2 pms-py-0-5 rounded-pill pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200 d-inline-flex align-items-center gap-1">
                                <i class="fa-solid fa-clock pms-text-9px"></i> Unsettled
                              </span>
                            `}
                          </td>
                          <td class="pms-px-3 pms-py-2-5 text-center text-nowrap border pms-border-slate-200">
                            ${isNumericId ? `
                              <a href="{{ url('front-office/night-audit/booking') }}/${bid}?date=${encodeURIComponent(auditDateParam)}&from=admin"
                                 class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-1 pms-bg-slate-900 pms-hover-bg-slate-800 text-white pms-text-11px fw-bold text-decoration-none">
                                <i class="fa-solid fa-eye pms-text-10px"></i> View
                              </a>
                            ` : '<span class="pms-text-slate-400">-</span>'}
                          </td>
                        </tr>
                      `;
                    }).join('') : `
                      <tr>
                        <td colspan="11" class="text-center pms-py-8 pms-text-slate-400 border pms-border-slate-200">No booking payment records recorded for this audit date.</td>
                      </tr>
                    `}
                  </tbody>
                  ${guestsList.length > 0 ? `
                    <tfoot class="pms-bg-slate-50 fw-bold pms-text-xs">
                      <tr>
                        <td colspan="6" class="pms-px-3 pms-py-2-5 text-end pms-text-slate-600 text-uppercase pms-tracking-wider pms-text-11px border pms-border-slate-200">
                          Total (${guestsList.length} Bookings):
                        </td>
                        <td class="pms-px-3 pms-py-2-5 text-end font-monospace pms-text-slate-900 text-nowrap border pms-border-slate-200">
                          ₹ ${fmt(totalGrandBill)}
                        </td>
                        <td class="pms-px-3 pms-py-2-5 text-end font-monospace pms-text-emerald-700 text-nowrap border pms-border-slate-200">
                          ₹ ${fmt(totalPaid)}
                        </td>
                        <td class="pms-px-3 pms-py-2-5 text-end font-monospace ${totalDue > 0.01 ? 'pms-text-rose-600' : 'pms-text-slate-600'} text-nowrap border pms-border-slate-200">
                          ₹ ${fmt(totalDue)}
                        </td>
                        <td colspan="2" class="pms-px-3 pms-py-2-5 text-center pms-text-xs ${unsettledCount > 0 ? 'pms-text-rose-600' : 'pms-text-emerald-600'} text-nowrap border pms-border-slate-200">
                          ${unsettledCount} Unsettled
                        </td>
                      </tr>
                    </tfoot>
                  ` : ''}
                </table>
              </div>
            </div>

            <!-- TAB 3: OCCUPIED ROOMS -->
            <div id="md-tab-rooms" class="dossier-tab-pane d-none">
              <div class="bg-white border pms-border-slate-200-80 rounded-4 shadow-sm overflow-x-auto">
                <table class="w-100 text-start pms-border-collapse pms-text-xs">
                  <thead>
                    <tr class="pms-bg-slate-50-80 pms-text-slate-500 text-uppercase pms-tracking-wider pms-text-11px fw-bold border-bottom pms-border-slate-200-80">
                      <th class="pms-px-3-5 pms-py-3 text-center pms-w-11">SL</th>
                      <th class="pms-px-3-5 pms-py-3">Room</th>
                      <th class="pms-px-3-5 pms-py-3">Category</th>
                      <th class="pms-px-3-5 pms-py-3">Floor</th>
                      <th class="pms-px-3-5 pms-py-3">Guest &amp; Settle #</th>
                      <th class="pms-px-3-5 pms-py-3">Check-in</th>
                      <th class="pms-px-3-5 pms-py-3">Check-out</th>
                      <th class="pms-px-3-5 pms-py-3 text-center">Operational Status</th>
                      <th class="pms-px-3-5 pms-py-3 text-center">Housekeeping</th>
                      <th class="pms-px-3-5 pms-py-3 text-end">Rate / Day</th>
                    </tr>
                  </thead>
                  <tbody class="pms-divide-y pms-divide-slate-100">
                    ${occupiedRooms.length > 0 ? occupiedRooms.map((rm, idx) => `
                      <tr class="pms-hover-bg-slate-50-80 pms-transition-colors">
                        <td class="pms-px-3-5 pms-py-2-5 text-center font-monospace fw-bold pms-text-slate-400 pms-text-xs">${idx + 1}</td>
                        <td class="pms-px-3-5 pms-py-2-5"><span class="d-inline-flex align-items-center gap-1 fw-bold pms-text-indigo-700 pms-bg-indigo-50 px-2 pms-py-0-5 rounded-2 font-monospace pms-text-xs border pms-border-indigo-200-60"><i class="fa-solid fa-door-open pms-text-9px"></i> ${escapeHtml(rm.room_number)}</span></td>
                        <td class="pms-px-3-5 pms-py-2-5 fw-semibold pms-text-slate-700">${escapeHtml(rm.category || 'Standard')}</td>
                        <td class="pms-px-3-5 pms-py-2-5 pms-text-slate-500 pms-text-xs">${escapeHtml(rm.floor || 'Floor 1')}</td>
                        <td class="pms-px-3-5 pms-py-2-5">
                          <div class="fw-bold pms-text-slate-800 pms-text-xs">${escapeHtml(rm.guest_name || 'Guest')}</div>
                          <div class="pms-text-11px pms-text-indigo-600 fw-bold font-monospace pms-mt-0-5">${escapeHtml(rm.settle_number || rm.folio_number || '-')}</div>
                        </td>
                        <td class="pms-px-3-5 pms-py-2-5 pms-text-slate-600 pms-text-xs">${escapeHtml(rm.checkin_date || '-')}</td>
                        <td class="pms-px-3-5 pms-py-2-5 pms-text-slate-600 pms-text-xs">${escapeHtml(rm.checkout_date || '-')}</td>
                        <td class="pms-px-3-5 pms-py-2-5 text-center">
                          <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">
                            ${escapeHtml(rm.operational_status || 'Active')}
                          </span>
                        </td>
                        <td class="pms-px-3-5 pms-py-2-5 text-center">
                          <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-teal-50 pms-text-teal-700 border pms-border-teal-200-80">
                            ${escapeHtml(rm.housekeeping_status || 'Clean')}
                          </span>
                        </td>
                        <td class="pms-px-3-5 pms-py-2-5 text-end fw-bold font-monospace pms-text-slate-800">₹ ${fmt(rm.day_rate)}</td>
                      </tr>
                    `).join('') : `
                      <tr>
                        <td colspan="10" class="text-center pms-py-8 pms-text-slate-400">No occupied rooms recorded on this date.</td>
                      </tr>
                    `}
                  </tbody>
                </table>
              </div>
            </div>

            <!-- TAB 4: HOUSEKEEPING HISTORY -->
            <div id="md-tab-hk" class="dossier-tab-pane d-none">
              <div class="bg-white border pms-border-slate-200-80 rounded-4 shadow-sm overflow-x-auto">
                <table class="w-100 text-start pms-border-collapse pms-text-xs">
                  <thead>
                    <tr class="pms-bg-slate-50-80 pms-text-slate-500 text-uppercase pms-tracking-wider pms-text-11px fw-bold border-bottom pms-border-slate-200-80">
                      <th class="pms-px-3-5 pms-py-3 text-center pms-w-11">SL</th>
                      <th class="pms-px-3-5 pms-py-3 pms-w-32">Time / Date</th>
                      <th class="pms-px-3-5 pms-py-3">Room</th>
                      <th class="pms-px-3-5 pms-py-3">Category</th>
                      <th class="pms-px-3-5 pms-py-3">Floor</th>
                      <th class="pms-px-3-5 pms-py-3 text-center">Housekeeping State</th>
                      <th class="pms-px-3-5 pms-py-3 text-center">Task Status</th>
                      <th class="pms-px-3-5 pms-py-3">Start Time</th>
                      <th class="pms-px-3-5 pms-py-3">Completion Time</th>
                    </tr>
                  </thead>
                  <tbody class="pms-divide-y pms-divide-slate-100">
                    ${hkHistories.length > 0 ? hkHistories.map((hk, idx) => `
                      <tr class="pms-hover-bg-slate-50-80 pms-transition-colors">
                        <td class="pms-px-3-5 pms-py-2-5 text-center font-monospace fw-bold pms-text-slate-400 pms-text-xs">${idx + 1}</td>
                        <td class="pms-px-3-5 pms-py-2-5 font-monospace pms-text-xs pms-text-slate-600">
                          ${escapeHtml(hk.time || '-')}
                          <span class="d-block pms-text-10px pms-text-slate-400">${escapeHtml(hk.date || '')}</span>
                        </td>
                        <td class="pms-px-3-5 pms-py-2-5"><span class="d-inline-flex align-items-center gap-1 fw-bold pms-text-indigo-700 pms-bg-indigo-50 px-2 pms-py-0-5 rounded-2 font-monospace pms-text-xs border pms-border-indigo-200-60">${escapeHtml(hk.room_number)}</span></td>
                        <td class="pms-px-3-5 pms-py-2-5 fw-semibold pms-text-slate-700">${escapeHtml(hk.category || 'Standard')}</td>
                        <td class="pms-px-3-5 pms-py-2-5 pms-text-slate-500 pms-text-xs">${escapeHtml(hk.floor || 'Floor 1')}</td>
                        <td class="pms-px-3-5 pms-py-2-5 text-center">
                          <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-teal-50 pms-text-teal-700 border pms-border-teal-200-80">
                            <i class="fa-solid fa-broom pms-text-9px"></i> ${escapeHtml(hk.housekeeping_status || 'Clean')}
                          </span>
                        </td>
                        <td class="pms-px-3-5 pms-py-2-5 text-center">
                          <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">
                            ${escapeHtml(hk.status || 'Complete')}
                          </span>
                        </td>
                        <td class="pms-px-3-5 pms-py-2-5 font-monospace pms-text-xs pms-text-slate-600">${escapeHtml(hk.start_time || '-')}</td>
                        <td class="pms-px-3-5 pms-py-2-5 font-monospace pms-text-xs pms-text-slate-600">${escapeHtml(hk.completion_time || '-')}</td>
                      </tr>
                    `).join('') : `
                      <tr>
                        <td colspan="9" class="text-center pms-py-8 pms-text-slate-400">No housekeeping events recorded on this date.</td>
                      </tr>
                    `}
                  </tbody>
                </table>
              </div>
            </div>

            <!-- TAB 5: OPERATIONAL HISTORY -->
            <div id="md-tab-op" class="dossier-tab-pane d-none">
              <div class="bg-white border pms-border-slate-200-80 rounded-4 shadow-sm overflow-x-auto">
                <table class="w-100 text-start pms-border-collapse pms-text-xs">
                  <thead>
                    <tr class="pms-bg-slate-50-80 pms-text-slate-500 text-uppercase pms-tracking-wider pms-text-11px fw-bold border-bottom pms-border-slate-200-80">
                      <th class="pms-px-3-5 pms-py-3 text-center pms-w-11">SL</th>
                      <th class="pms-px-3-5 pms-py-3 pms-w-32">Time / Date</th>
                      <th class="pms-px-3-5 pms-py-3">Room</th>
                      <th class="pms-px-3-5 pms-py-3">Category</th>
                      <th class="pms-px-3-5 pms-py-3">Floor</th>
                      <th class="pms-px-3-5 pms-py-3 text-center">Operational Status</th>
                      <th class="pms-px-3-5 pms-py-3 text-center">Room Model State</th>
                    </tr>
                  </thead>
                  <tbody class="pms-divide-y pms-divide-slate-100">
                    ${opHistories.length > 0 ? opHistories.map((op, idx) => `
                      <tr class="pms-hover-bg-slate-50-80 pms-transition-colors">
                        <td class="pms-px-3-5 pms-py-2-5 text-center font-monospace fw-bold pms-text-slate-400 pms-text-xs">${idx + 1}</td>
                        <td class="pms-px-3-5 pms-py-2-5 font-monospace pms-text-xs pms-text-slate-600">
                          ${escapeHtml(op.time || '-')}
                          <span class="d-block pms-text-10px pms-text-slate-400">${escapeHtml(op.date || '')}</span>
                        </td>
                        <td class="pms-px-3-5 pms-py-2-5"><span class="d-inline-flex align-items-center gap-1 fw-bold pms-text-indigo-700 pms-bg-indigo-50 px-2 pms-py-0-5 rounded-2 font-monospace pms-text-xs border pms-border-indigo-200-60">${escapeHtml(op.room_number)}</span></td>
                        <td class="pms-px-3-5 pms-py-2-5 fw-semibold pms-text-slate-700">${escapeHtml(op.category || 'Standard')}</td>
                        <td class="pms-px-3-5 pms-py-2-5 pms-text-slate-500 pms-text-xs">${escapeHtml(op.floor || 'Floor 1')}</td>
                        <td class="pms-px-3-5 pms-py-2-5 text-center">
                          <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">
                            <i class="fa-solid fa-circle-check pms-text-9px"></i> ${escapeHtml(op.operational_status || 'Active')}
                          </span>
                        </td>
                        <td class="pms-px-3-5 pms-py-2-5 text-center">
                          <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-slate-100 pms-text-slate-700 border pms-border-slate-200">
                            ${escapeHtml(op.room_status || 'Active')}
                          </span>
                        </td>
                      </tr>
                    `).join('') : `
                      <tr>
                        <td colspan="7" class="text-center pms-py-8 pms-text-slate-400">No operational status changes logged on this date.</td>
                      </tr>
                    `}
                  </tbody>
                </table>
              </div>
            </div>

            <!-- TAB 6: STORE INWARD STOCK PURCHASES -->
            <div id="md-tab-inward" class="dossier-tab-pane d-none pms-space-y-4">
              <div class="bg-white border pms-border-slate-200-80 rounded-4 overflow-hidden shadow-sm">
                <div class="pms-p-3-5 border-bottom pms-border-slate-200-80 d-flex align-items-center justify-content-between pms-bg-slate-50-50">
                  <div class="d-flex align-items-center gap-2">
                    <span class="pms-w-2-5 pms-h-2-5 rounded-pill pms-bg-amber-500"></span>
                    <span class="pms-text-xs fw-bold pms-text-slate-900">Store Inward Stock Purchases (${inwardStock.length})</span>
                  </div>
                  <div class="d-flex align-items-center gap-2">
                    <span class="pms-text-xs fw-bold pms-text-amber-800 pms-bg-amber-50 pms-px-2-5 py-1 rounded-3 border pms-border-amber-200">
                      Total Inward: ₹${totalInwardAmount.toFixed(2)}
                    </span>
                  </div>
                </div>
                <table class="pms-min-w-full pms-divide-y pms-divide-slate-200-80 pms-text-xs">
                  <thead class="pms-bg-slate-50-80 pms-text-slate-600 fw-semibold pms-text-11px text-uppercase pms-tracking-wider">
                    <tr>
                      <th class="pms-px-3-5 pms-py-2-5 text-center pms-w-12">SL</th>
                      <th class="pms-px-3-5 pms-py-2-5 text-start">Time</th>
                      <th class="pms-px-3-5 pms-py-2-5 text-start">Dish / Item Name</th>
                      <th class="pms-px-3-5 pms-py-2-5 text-start">Reference #</th>
                      <th class="pms-px-3-5 pms-py-2-5 text-center">Plates Added</th>
                      <th class="pms-px-3-5 pms-py-2-5 text-end">Unit Cost</th>
                      <th class="pms-px-3-5 pms-py-2-5 text-end">Total Amount</th>
                      <th class="pms-px-3-5 pms-py-2-5 text-start">Receiver</th>
                      <th class="pms-px-3-5 pms-py-2-5 text-start">Remarks</th>
                    </tr>
                  </thead>
                  <tbody class="pms-divide-y pms-divide-slate-100">
                    ${inwardStock.length > 0 ? inwardStock.map((m, idx) => `
                      <tr class="pms-hover-bg-slate-50-70 pms-transition-colors">
                        <td class="pms-px-3-5 pms-py-2-5 text-center font-monospace pms-text-slate-500">${idx + 1}</td>
                        <td class="pms-px-3-5 pms-py-2-5 font-monospace pms-text-slate-600 text-nowrap">
                          ${escapeHtml(m.time || '-')}
                          <span class="d-block pms-text-10px pms-text-slate-400">${escapeHtml(m.date || '')}</span>
                        </td>
                        <td class="pms-px-3-5 pms-py-2-5 fw-bold pms-text-slate-900 text-nowrap">
                          <span class="d-inline-flex align-items-center pms-gap-1-5">
                            <span class="pms-w-2 pms-h-2 rounded-pill pms-bg-amber-500"></span>
                            ${escapeHtml(m.item_name || 'Item')}
                          </span>
                        </td>
                        <td class="pms-px-3-5 pms-py-2-5 font-monospace pms-text-slate-700 text-nowrap">${escapeHtml(m.reference_no || '-')}</td>
                        <td class="pms-px-3-5 pms-py-2-5 text-center text-nowrap">
                          <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">
                            +${m.quantity} Plates
                          </span>
                        </td>
                        <td class="pms-px-3-5 pms-py-2-5 text-end font-monospace pms-text-slate-600 text-nowrap">
                          ${m.unit_cost ? '₹' + Number(m.unit_cost).toFixed(2) : '-'}
                        </td>
                        <td class="pms-px-3-5 pms-py-2-5 text-end font-monospace fw-bold pms-text-slate-900 text-nowrap">
                          ₹${Number(m.total_cost || 0).toFixed(2)}
                        </td>
                        <td class="pms-px-3-5 pms-py-2-5 pms-text-slate-700 text-nowrap">${escapeHtml(m.performed_by || '-')}</td>
                        <td class="pms-px-3-5 pms-py-2-5 pms-text-slate-500 pms-max-w-xs text-truncate" title="${escapeHtml(m.remarks || '')}">
                          ${escapeHtml(m.remarks || '-')}
                        </td>
                      </tr>
                    `).join('') : `
                      <tr>
                        <td colspan="9" class="text-center pms-py-8 pms-text-slate-400">No store inward stock purchases with entered amounts logged on this date.</td>
                      </tr>
                    `}
                  </tbody>
                  ${inwardStock.length > 0 ? `
                    <tfoot class="pms-bg-slate-50-80 fw-bold border-top pms-border-slate-200">
                      <tr>
                        <td colspan="6" class="pms-px-3-5 pms-py-2-5 text-end text-uppercase pms-tracking-wider pms-text-slate-600">Total Store Inward Purchases:</td>
                        <td class="pms-px-3-5 pms-py-2-5 text-end font-monospace pms-text-amber-900">₹${totalInwardAmount.toFixed(2)}</td>
                        <td colspan="2"></td>
                      </tr>
                    </tfoot>
                  ` : ''}
                </table>
              </div>
            </div>

          </div>
        `;
        if (printBtn) {
          printBtn.onclick = () => printAuditObject(a);
        }
        const exportBtn = document.getElementById('btn-export-dossier-excel');
        if (exportBtn) {
          exportBtn.href = `{{ url('admin/nightaudit') }}/${a.id}/export`;
        }
      })
      .catch(err => {
        content.innerHTML = `<div class="text-center pms-py-10 pms-text-rose-500 fw-bold pms-text-xs">Error: ${err.message}</div>`;
      });
  }

  function switchDossierTab(tabId, btn) {
    const modal = document.getElementById('audit-dossier-modal');
    if (!modal) return;
    modal.querySelectorAll('.dossier-tab-btn').forEach(t => {
      t.className = 'dossier-tab-btn d-inline-flex align-items-center gap-2 pms-px-3-5 py-2 rounded-3 pms-text-xs fw-semibold pms-text-slate-600 bg-white border pms-border-slate-200-80 pms-hover-bg-slate-50 pms-transition-all text-nowrap pms-cursor-pointer';
    });
    btn.className = 'dossier-tab-btn d-inline-flex align-items-center gap-2 pms-px-3-5 py-2 rounded-3 pms-text-xs fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80 pms-transition-all text-nowrap pms-cursor-pointer';
    modal.querySelectorAll('.dossier-tab-pane').forEach(p => p.classList.add('d-none'));
    const target = document.getElementById(tabId);
    if (target) target.classList.remove('d-none');
  }

  function fmt(val) {
    const n = parseFloat(val);
    return isNaN(n) ? '0.00' : n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function filterAdminAuditLedgers(mode, btn) {
    document.querySelectorAll('.admin-audit-flt-btn').forEach(b => {
      b.className = 'admin-audit-flt-btn pms-px-2-5 py-1 rounded-2 pms-text-11px fw-bold bg-white pms-text-slate-600 border pms-border-slate-200 pms-cursor-pointer';
    });
    if (btn) {
      btn.className = 'admin-audit-flt-btn pms-px-2-5 py-1 rounded-2 pms-text-11px fw-bold pms-bg-slate-900 text-white pms-cursor-pointer';
    }
    document.querySelectorAll('#md-tab-payments tr.admin-ledger-row').forEach(tr => {
      const isSet = tr.dataset.settled === '1';
      const isComp = tr.dataset.company === '1';
      const show = (mode === 'all') || (mode === 'settled' && isSet) || (mode === 'unsettled' && !isSet) || (mode === 'company' && isComp);
      tr.style.display = show ? '' : 'none';
    });
  }

  function closeAuditModal() {
    const modal = document.getElementById('audit-dossier-modal');
    if (modal) {
      modal.classList.add('d-none');
      modal.classList.remove('d-flex');
    }
  }

  // Close modal when clicking outside
  window.addEventListener('click', function(e) {
    const modal = document.getElementById('audit-dossier-modal');
    if (e.target === modal) {
      closeAuditModal();
    }
  });

  function printAuditById(auditId) {
    var toast = document.createElement('div');
    toast.id = 'print-loading-toast';
    toast.innerHTML = '<div class="position-fixed pms-bottom-6 pms-right-6 pms-bg-slate-900 text-white pms-px-5 pms-py-3 rounded-3 shadow-lg pms-z-50 d-flex align-items-center pms-gap-3 pms-text-xs fw-bold"><i class="fa-solid fa-spinner fa-spin pms-text-indigo-400"></i> Preparing audit print dossier...</div>';
    document.body.appendChild(toast);

    fetch(`{{ url('/admin/nightaudit') }}/${auditId}`, {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
      .then(res => res.json())
      .then(data => {
        var t = document.getElementById('print-loading-toast');
        if (t) t.remove();
        if (data.success && data.audit) {
          printAuditObject(data.audit);
        } else {
          alert(data.error || 'Failed to load audit record for printing.');
        }
      })
      .catch(err => {
        var t = document.getElementById('print-loading-toast');
        if (t) t.remove();
        console.error(err);
        alert('Could not connect to server to print night audit.');
      });
  }

  function getAdminNightAuditReportStyles() {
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
          width: 100% !important;
          max-width: 100% !important;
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

  function printAuditObject(a) {
    const snap = a.audit_snapshot || {};
    const payments = snap.payments_list || [];
    const occupied = snap.occupied_rooms || [];
    const hks = snap.housekeeping_histories || [];
    const ops = snap.operational_histories || [];
    const guests = snap.guests_list || [];
    const unsettled = snap.unsettled_summary || {};
    const inward = snap.inward_stock || [];
    const totalInward = Number(snap.total_inward_amount || 0);

    let totalRoomBill = 0;
    let totalExtraBill = 0;
    let totalBill = 0;
    let totalDue = 0;
    let settledCount = 0;
    let unsettledCount = 0;

    if (guests && guests.length > 0) {
      guests.forEach(g => {
        const rm = Number(g.room_charges || 0);
        const ex = Number(g.extra_service_charges || 0);
        const tb = Number(g.grand_total_bill || g.total_bill || (rm + ex));
        const due = Number(g.remaining_amount || 0);
        totalRoomBill += rm;
        totalExtraBill += ex;
        totalBill += tb;
        totalDue += due;
        if (due <= 0.01) settledCount++;
        else unsettledCount++;
      });
    } else {
      totalBill = Number(a.total_revenue || 0);
      totalDue = Math.max(0, totalBill - Number(a.total_payments || 0));
    }

    const totalPaid = Number(a.total_payments || 0);
    const occupancyRate = Number(a.occupancy_rate || 0).toFixed(1);
    const totalRooms = a.total_rooms || 0;
    const occupiedCount = a.occupied_rooms || occupied.length || 0;
    const vacantCount = a.vacant_rooms || 0;
    const maintCount = a.maintenance_rooms || 0;
    const hkCount = hks.length;
    const opCount = ops.length;

    const auditDateFormatted = a.audit_date ? new Date(a.audit_date).toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' }) : 'N/A';
    const auditDay = a.audit_date ? new Date(a.audit_date).toLocaleDateString('en-US', { weekday: 'long' }) : '';
    const completedTime = a.completed_at ? new Date(a.completed_at).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }) : 'N/A';
    const auditorName = a.auditor_name || (a.auditor ? a.auditor.name : 'Front Office Night Auditor');

    let totalOccupiedTariff = 0;
    if (occupied && occupied.length > 0) {
      occupied.forEach(rm => {
        totalOccupiedTariff += Number(rm.day_rate || 0);
      });
    }

    const reportHtml = `
      <div class="pdf-container pms-font-sans pms-text-slate-900 lh-base">
        
        <!-- Header -->
        <div class="pms-border-b-2 pms-border-slate-900 pms-pb-3 pms-mb-3-5 d-flex justify-content-between align-items-start">
          <div>
            <h1 class="m-0 pms-text-xl fw-bolder pms-tracking-wide text-uppercase pms-text-slate-900">Hotel Sagar Sonnet</h1>
            <div class="pms-text-11px fw-bold pms-text-indigo-700 text-uppercase pms-tracking-wider pms-mt-0-5">Administrative Daily Night Audit Executive Dossier &amp; Reconciliation</div>
            <div class="pms-text-9-5px pms-text-slate-500 pms-mt-0-5">Station Road, Hotel Sagar Sonnet PMS Verification System</div>
          </div>
          <div class="text-end">
            <div class="pms-text-xs fw-bolder pms-text-slate-900">Audit Date: ${auditDateFormatted} (${auditDay})</div>
            <div class="pms-text-10px pms-text-slate-600 pms-mt-0-5">Completed at: <strong>${completedTime}</strong></div>
            <div class="pms-text-10px pms-text-slate-600">Auditor: <strong>${escapeHtml(auditorName)}</strong></div>
            <span class="d-inline-block pms-text-9px fw-bold px-2 pms-py-0-5 rounded-1 pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200 mt-1 text-uppercase">
              Audit Completed &amp; Verified
            </span>
          </div>
        </div>

        <!-- 1. 4 Clean Financial KPI Cards -->
        <div class="print-avoid-break bs-grid pms-grid-cols-4 pms-gap-2-5 pms-mb-3-5">
          <div class="border pms-border-slate-300 pms-border-l-4 pms-border-l-emerald-500 rounded-2 pms-p-2-5 bg-white">
            <div class="pms-text-9px fw-bold pms-text-slate-600 text-uppercase">TOTAL COLLECTIONS</div>
            <div class="pms-text-base fw-bolder pms-text-emerald-600 font-monospace pms-mt-0-5">₹ ${fmt(totalPaid)}</div>
            <div class="pms-text-8px pms-text-slate-500 pms-mt-0-5">Reconciled on date</div>
          </div>
          <div class="border pms-border-slate-300 pms-border-l-4 pms-border-l-indigo-600 rounded-2 pms-p-2-5 bg-white">
            <div class="pms-text-9px fw-bold pms-text-slate-600 text-uppercase">ROOM OCCUPANCY</div>
            <div class="pms-text-base fw-bolder pms-text-indigo-700 font-monospace pms-mt-0-5">${occupancyRate}%</div>
            <div class="pms-text-8px pms-text-slate-500 pms-mt-0-5">${occupiedCount} / ${totalRooms} rooms occupied</div>
          </div>
          <div class="border pms-border-slate-300 pms-border-l-4 pms-border-l-rose-600 rounded-2 pms-p-2-5 bg-white">
            <div class="pms-text-9px fw-bold pms-text-slate-600 text-uppercase">UNSETTLED BALANCE</div>
            <div class="pms-text-base fw-bolder ${totalDue > 0.01 ? 'pms-text-rose-700' : 'pms-text-emerald-700'} font-monospace pms-mt-0-5">₹ ${fmt(totalDue)}</div>
            <div class="pms-text-8px pms-text-slate-500 pms-mt-0-5">${unsettledCount} pending folio(s)</div>
          </div>
          <div class="border pms-border-slate-300 pms-border-l-4 pms-border-l-purple-600 rounded-2 pms-p-2-5 bg-white">
            <div class="pms-text-9px fw-bold pms-text-slate-600 text-uppercase">TOTAL BILL / REVENUE</div>
            <div class="pms-text-base fw-bolder pms-text-purple-700 font-monospace pms-mt-0-5">₹ ${fmt(totalBill)}</div>
            <div class="pms-text-8px pms-text-slate-500 pms-mt-0-5">${guests.length} booking folio(s)</div>
          </div>
        </div>

        <!-- 2. Collections by Payment Mode Strip -->
        <div class="print-avoid-break d-flex align-items-center justify-content-between gap-2 pms-p-2-5 pms-bg-slate-50 border pms-border-slate-300 rounded-2 pms-text-8-5px pms-mb-3-5">
          <div><span class="pms-text-slate-500 fw-semibold text-uppercase pms-text-7-5px d-block">CASH</span> <strong class="font-monospace pms-text-slate-900 fw-bold">₹ ${fmt(a.cash_collection)}</strong></div>
          <div class="border-start pms-border-slate-300 pms-pl-2-5"><span class="pms-text-slate-500 fw-semibold text-uppercase pms-text-7-5px d-block">UPI / QR</span> <strong class="font-monospace pms-text-slate-900 fw-bold">₹ ${fmt(a.upi_collection)}</strong></div>
          <div class="border-start pms-border-slate-300 pms-pl-2-5"><span class="pms-text-slate-500 fw-semibold text-uppercase pms-text-7-5px d-block">CARD</span> <strong class="font-monospace pms-text-slate-900 fw-bold">₹ ${fmt(a.card_collection)}</strong></div>
          <div class="border-start pms-border-slate-300 pms-pl-2-5"><span class="pms-text-slate-500 fw-semibold text-uppercase pms-text-7-5px d-block">BANK TRANSFER</span> <strong class="font-monospace pms-text-slate-900 fw-bold">₹ ${fmt(a.bank_collection)}</strong></div>
          <div class="border-start pms-border-slate-300 pms-pl-2-5"><span class="pms-text-slate-500 fw-semibold text-uppercase pms-text-7-5px d-block">ADVANCE</span> <strong class="font-monospace pms-text-emerald-700 fw-bold">₹ ${fmt(a.advance_payments || 0)}</strong></div>
          <div class="border-start pms-border-slate-300 pms-pl-2-5"><span class="pms-text-slate-500 fw-semibold text-uppercase pms-text-7-5px d-block">SETTLEMENTS</span> <strong class="font-monospace pms-text-indigo-700 fw-bold">₹ ${fmt(a.settlement_payments || 0)}</strong></div>
          ${totalInward > 0 ? `
          <div class="border-start pms-border-slate-300 pms-pl-2-5"><span class="pms-text-slate-500 fw-semibold text-uppercase pms-text-7-5px d-block">STORE INWARD</span> <strong class="font-monospace pms-text-amber-800 fw-bold">₹ ${fmt(totalInward)}</strong></div>
          ` : ''}
        </div>

        <!-- 3. Operational Snapshot (2 columns) -->
        <div class="bs-grid pms-grid-cols-2 pms-gap-2-5 pms-mb-3-5 print-avoid-break">
          <!-- Collections Table -->
          <div>
            <div class="pms-text-10px fw-bolder text-uppercase pms-text-indigo-950 border-bottom pms-border-slate-300 pb-1 pms-mb-1-5">
              Reconciled Collections By Mode
            </div>
            <table class="print-table pms-text-8-5px w-100">
              <thead>
                <tr>
                  <th>Payment Mode</th>
                  <th class="text-end">Amount (₹)</th>
                </tr>
              </thead>
              <tbody>
                <tr><td>Cash Collection</td><td class="text-end font-monospace fw-bold pms-text-emerald-600">₹ ${fmt(a.cash_collection)}</td></tr>
                <tr><td>UPI / Digital (GPay/PhonePe)</td><td class="text-end font-monospace fw-bold pms-text-indigo-700">₹ ${fmt(a.upi_collection)}</td></tr>
                <tr><td>Card / POS Machine</td><td class="text-end font-monospace fw-bold pms-text-amber-700">₹ ${fmt(a.card_collection)}</td></tr>
                <tr><td>Bank Transfer (NEFT/RTGS)</td><td class="text-end font-monospace fw-bold pms-text-sky-700">₹ ${fmt(a.bank_collection)}</td></tr>
                ${Number(a.other_collection || 0) > 0 ? `<tr><td>Other Modes</td><td class="text-end font-monospace fw-bold">₹ ${fmt(a.other_collection)}</td></tr>` : ''}
              </tbody>
              <tfoot>
                <tr class="pms-bg-slate-100 fw-bold">
                  <td>Total Collections Reconciled:</td>
                  <td class="text-end font-monospace pms-text-emerald-700">₹ ${fmt(totalPaid)}</td>
                </tr>
              </tfoot>
            </table>
          </div>

          <!-- Room & Inventory Metrics -->
          <div>
            <div class="pms-text-10px fw-bolder text-uppercase pms-text-indigo-950 border-bottom pms-border-slate-300 pb-1 pms-mb-1-5">
              Rooms &amp; Operational Statistics
            </div>
            <table class="print-table pms-text-8-5px w-100">
              <tbody>
                <tr><td>Total Hotel Rooms Inventory</td><td class="text-end font-monospace fw-bold">${totalRooms} Rooms</td></tr>
                <tr><td>Occupied Rooms Sold</td><td class="text-end font-monospace fw-bold pms-text-indigo-700">${occupiedCount} Rooms (${occupancyRate}%)</td></tr>
                <tr><td>Vacant Available Rooms</td><td class="text-end font-monospace fw-bold pms-text-emerald-600">${vacantCount} Rooms</td></tr>
                <tr><td>Maintenance / Out of Order</td><td class="text-end font-monospace fw-bold pms-text-amber-600">${maintCount} Rooms</td></tr>
                <tr><td>Average Daily Rate (ADR) / RevPAR</td><td class="text-end font-monospace fw-bold">₹ ${fmt(a.adr)} / ₹ ${fmt(a.revpar)}</td></tr>
                <tr class="pms-bg-slate-100 fw-bold">
                  <td>Active Meal Plans (EP/CP/MAP/AP)</td>
                  <td class="text-end font-monospace">${a.ep_plan_count || 0} / ${a.cp_plan_count || 0} / ${a.map_plan_count || 0} / ${a.ap_plan_count || 0}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- 4. Section 1: Guest Billings, Folio Accounts & Settlements Table -->
        <div class="mb-3">
          <div class="pms-text-11px fw-bolder text-uppercase pms-text-indigo-950 border-bottom pms-border-slate-300 pb-1 pms-mb-1-5 d-flex justify-content-between align-items-center">
            <span>Section 1: Guest Billings, Folio Accounts &amp; Settlements (${guests.length} Bookings)</span>
            <span class="pms-text-9px pms-text-slate-500 pms-normal-case">All amounts in INR (₹)</span>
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
              ${guests.length > 0 ? guests.map((g, idx) => {
                const rem = Number(g.remaining_amount || 0);
                const pd = Number(g.paid_amount || 0);
                const rmCharges = Number(g.room_charges || 0);
                const exCharges = Number(g.extra_service_charges || 0);
                const tb = Number(g.grand_total_bill || g.total_bill || (rmCharges + exCharges));
                const isSet = g.is_settled || (rem <= 0.01);
                
                let roomsStr = 'N/A';
                if (Array.isArray(g.rooms) && g.rooms.length > 0) {
                  const vr = g.rooms.filter(r => r.room_number && r.room_number !== '-' && r.room_number !== 'N/A');
                  if (vr.length > 0) {
                    roomsStr = vr.map(r => r.label || r.room_number).join(', ');
                  }
                } else if (g.room_number && g.room_number !== '-' && g.room_number !== 'N/A') {
                  roomsStr = g.room_number;
                }

                const bkNo = (g.booking_number && g.booking_number !== '-' && g.booking_number !== 'N/A') ? g.booking_number : (g.booking_id ? ('RES-' + g.booking_id) : 'N/A');
                const settleNo = (g.settle_number && g.settle_number !== '-' && g.settle_number !== 'N/A') ? g.settle_number : ((g.folio_number && g.folio_number !== '-' && g.folio_number !== 'N/A') ? g.folio_number : 'N/A');
                const inDate = (g.checkin_date && g.checkin_date !== '-' && g.checkin_date !== 'N/A') ? g.checkin_date : 'N/A';
                const outDate = (g.checkout_date && g.checkout_date !== '-' && g.checkout_date !== 'N/A') ? g.checkout_date : 'N/A';

                const occBonus = (g.total_occupants && g.total_occupants > 1) ? ` <span class="pms-text-7-5px pms-opacity-80 fw-semibold">(+${g.total_occupants - 1})</span>` : '';

                return `
                  <tr>
                    <td class="text-center font-monospace">${idx + 1}</td>
                    <td class="font-monospace fw-bold pms-text-indigo-700 text-nowrap text-truncate">${escapeHtml(bkNo)}</td>
                    <td class="font-monospace fw-bold text-truncate text-nowrap">${escapeHtml(roomsStr)}</td>
                    <td class="fw-bold text-truncate text-nowrap">
                      ${escapeHtml(g.primary_guest_name || g.guest_name || 'Guest')}${occBonus}
                      ${g.customer_gstin ? `<span class="d-block pms-text-7-5px font-monospace pms-text-amber-800">GSTIN: ${escapeHtml(g.customer_gstin)}</span>` : ''}
                    </td>
                    <td class="font-monospace fw-bold pms-text-8px pms-text-teal-700 text-nowrap text-truncate">${escapeHtml(settleNo)}</td>
                    <td class="pms-text-8px pms-text-slate-600 text-nowrap">${escapeHtml(inDate)}</td>
                    <td class="pms-text-8px pms-text-slate-600 text-nowrap">${escapeHtml(outDate)}</td>
                    <td class="text-center pms-text-7-5px text-nowrap">${escapeHtml(g.stay_status || g.status || 'Active')}</td>
                    <td class="text-end font-monospace text-nowrap pms-text-8px">
                      <div class="fw-bold">₹ ${fmt(rmCharges)}</div>
                      ${g.category && g.category !== 'N/A' ? `<div class="pms-text-7px pms-text-indigo-700 fw-semibold">${escapeHtml(g.category)}</div>` : ''}
                      ${g.plan_name && !['none', 'room only (ep)', 'ep', 'no meal plan'].includes(String(g.plan_name).toLowerCase()) ? `<div class="pms-text-7px pms-text-orange-800 fw-semibold">${escapeHtml(g.plan_name)}</div>` : ''}
                      ${(Number(g.cgst_amount || 0) > 0 || Number(g.sgst_amount || 0) > 0) ? `<div class="pms-text-6-5px pms-text-slate-500">GST 5%: ₹${fmt(g.cgst_amount)} + ₹${fmt(g.sgst_amount)}</div>` : ''}
                    </td>
                    <td class="text-end font-monospace fw-bold ${exCharges > 0 ? 'pms-text-amber-700' : 'pms-text-slate-400'} text-nowrap">
                      ${exCharges > 0 ? '+₹ ' + fmt(exCharges) : '₹ 0'}
                    </td>
                    <td class="text-end font-monospace fw-bold text-nowrap">₹ ${fmt(tb)}</td>
                    <td class="text-end font-monospace pms-text-emerald-700 fw-bold text-nowrap">₹ ${fmt(pd)}</td>
                    <td class="text-end font-monospace fw-bold ${rem > 0.01 ? 'pms-text-rose-700' : 'pms-text-emerald-700'} text-nowrap">₹ ${fmt(rem)}</td>
                    <td class="text-center pms-text-7-5px fw-bold ${isSet ? 'pms-text-emerald-700' : 'pms-text-rose-700'} text-nowrap">${isSet ? 'SETTLED' : 'UNSETTLED'}</td>
                  </tr>
                `;
              }).join('') : `
                <tr><td colspan="14" class="text-center pms-py-3 pms-text-slate-400">No guest settlement records logged for this audit date.</td></tr>
              `}
            </tbody>
            ${guests.length > 0 ? `
              <tfoot>
                <tr class="pms-bg-slate-50 fw-bold">
                  <td colspan="8" class="text-end text-uppercase pms-text-8px pms-text-slate-500">AUDIT GRAND TOTALS:</td>
                  <td class="text-end font-monospace pms-text-8-5px">₹ ${fmt(totalRoomBill)}</td>
                  <td class="text-end font-monospace pms-text-8-5px pms-text-amber-700">+₹ ${fmt(totalExtraBill)}</td>
                  <td class="text-end font-monospace pms-text-9px fw-bold">₹ ${fmt(totalBill)}</td>
                  <td class="text-end font-monospace pms-text-8-5px pms-text-emerald-700">₹ ${fmt(totalPaid)}</td>
                  <td class="text-end font-monospace pms-text-8-5px ${totalDue > 0.01 ? 'pms-text-rose-700' : 'pms-text-emerald-700'}">₹ ${fmt(totalDue)}</td>
                  <td class="text-center pms-text-8px ${unsettledCount > 0 ? 'pms-text-rose-700' : 'pms-text-emerald-700'}">${unsettledCount} Due</td>
                </tr>
              </tfoot>
            ` : ''}
          </table>
        </div>

        <!-- 5. Section 2: Occupied Rooms Sold Inventory & Day Tariffs -->
        ${occupied.length > 0 ? `
          <div class="print-avoid-break mb-3">
            <div class="pms-text-11px fw-bolder text-uppercase pms-text-indigo-950 border-bottom pms-border-slate-300 pb-1 pms-mb-1-5 d-flex justify-content-between align-items-center">
              <span>Section 2: Occupied Rooms Sold Inventory (${occupied.length} Rooms)</span>
              <span class="pms-text-9px pms-text-slate-500 pms-normal-case">In-House Room Occupancy &amp; Rates</span>
            </div>
            <table class="print-table pms-text-8px w-100 pms-border-collapse pms-table-fixed">
              <thead>
                <tr>
                  <th class="pms-w-6 text-center">SL</th>
                  <th class="pms-w-11 text-center">ROOM</th>
                  <th class="pms-w-22">CATEGORY</th>
                  <th class="pms-w-14">FLOOR</th>
                  <th class="pms-w-32">PRIMARY GUEST</th>
                  <th class="pms-w-18">SETTLE #</th>
                  <th class="pms-w-16">CHECK-IN</th>
                  <th class="pms-w-16">CHECK-OUT</th>
                  <th class="pms-w-14 text-center">STAY</th>
                  <th class="pms-w-22 text-center">HOUSEKEEPING</th>
                  <th class="pms-w-20 text-end">DAY TARIFF</th>
                </tr>
              </thead>
              <tbody>
                ${occupied.map((rm, idx) => `
                  <tr>
                    <td class="text-center font-monospace">${idx + 1}</td>
                    <td class="text-center fw-bold font-monospace pms-text-indigo-700">${escapeHtml(rm.room_number)}</td>
                    <td class="text-truncate text-nowrap">${escapeHtml(rm.category || 'Standard')}</td>
                    <td>${escapeHtml(rm.floor || 'Floor 1')}</td>
                    <td class="fw-bold text-truncate text-nowrap">${escapeHtml(rm.guest_name || 'Guest')}</td>
                    <td class="font-monospace fw-bold pms-text-8px pms-text-indigo-700 text-break">${escapeHtml(rm.settle_number || rm.folio_number || '-')}</td>
                    <td class="pms-text-8px pms-text-slate-600 text-nowrap">${escapeHtml(rm.checkin_date || '-')}</td>
                    <td class="pms-text-8px pms-text-slate-600 text-nowrap">${escapeHtml(rm.checkout_date || '-')}</td>
                    <td class="text-center pms-text-8px">${escapeHtml(rm.stay_status || rm.status || 'Active')}</td>
                    <td class="text-center fw-bold pms-text-8px">${escapeHtml(rm.housekeeping_status || 'Clean')}</td>
                    <td class="text-end font-monospace fw-bold text-nowrap">₹ ${fmt(rm.day_rate)}</td>
                  </tr>
                `).join('')}
              </tbody>
              <tfoot>
                <tr class="pms-bg-slate-100 fw-bold">
                  <td colspan="10" class="text-end text-uppercase pms-text-8px">Total In-House Occupied Day Tariffs:</td>
                  <td class="text-end font-monospace pms-text-8-5px pms-text-indigo-900">₹ ${fmt(totalOccupiedTariff)}</td>
                </tr>
              </tfoot>
            </table>
          </div>
        ` : ''}

        <!-- 6. Section 3: Store Inward Stock Purchases (only when inward exists and amount > 0) -->
        ${inward.length > 0 && totalInward > 0 ? `
          <div class="print-avoid-break mb-3">
            <div class="pms-text-11px fw-bolder text-uppercase pms-text-indigo-950 border-bottom pms-border-slate-300 pb-1 pms-mb-1-5 d-flex justify-content-between align-items-center">
              <span>Section 3: Store Inward Stock Purchases (${inward.length} Entries)</span>
              <span class="pms-text-9-5px fw-bold pms-text-amber-800 pms-normal-case">Total Inward: ₹ ${fmt(totalInward)}</span>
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
                ${inward.map((m, idx) => `
                  <tr>
                    <td class="text-center font-monospace">${idx + 1}</td>
                    <td>${escapeHtml(m.time || '-')}</td>
                    <td class="fw-bold pms-text-slate-800 text-truncate">${escapeHtml(m.item_name || 'Item')}</td>
                    <td class="font-monospace pms-text-slate-600">${escapeHtml(m.reference_no || '-')}</td>
                    <td class="text-center fw-bold pms-text-emerald-700">+${m.quantity} Plates</td>
                    <td class="text-end font-monospace">${m.unit_cost ? '₹ ' + Number(m.unit_cost).toFixed(2) : '-'}</td>
                    <td class="text-end font-monospace fw-bold pms-text-slate-900">₹ ${Number(m.total_cost || 0).toFixed(2)}</td>
                    <td>${escapeHtml(m.performed_by || '-')}</td>
                    <td class="pms-text-slate-600 text-truncate">${escapeHtml(m.remarks || '-')}</td>
                  </tr>
                `).join('')}
              </tbody>
              <tfoot>
                <tr class="fw-bold pms-bg-slate-100">
                  <td colspan="6" class="text-end text-uppercase pms-text-8px">Total Store Inward Purchases:</td>
                  <td class="text-end font-monospace pms-text-8-5px pms-text-amber-900">₹ ${fmt(totalInward)}</td>
                  <td colspan="2"></td>
                </tr>
              </tfoot>
            </table>
          </div>
        ` : ''}

        <!-- 7. Section 4: Housekeeping Activity Logs -->
        ${hks.length > 0 ? `
          <div class="print-avoid-break mb-3">
            <div class="pms-text-11px fw-bolder text-uppercase pms-text-indigo-950 border-bottom pms-border-slate-300 pb-1 pms-mb-1-5 d-flex justify-content-between align-items-center">
              <span>Section 4: Housekeeping Activity &amp; Status Logs (${hks.length} Records)</span>
              <span class="pms-text-9px pms-text-slate-500 pms-normal-case">Audited date room maintenance</span>
            </div>
            <table class="print-table pms-text-8px w-100 pms-border-collapse pms-table-fixed">
              <thead>
                <tr>
                  <th class="pms-w-6 text-center">SL</th>
                  <th class="pms-w-16">TIME</th>
                  <th class="pms-w-14">ROOM</th>
                  <th class="pms-w-24">CATEGORY</th>
                  <th class="pms-w-16">FLOOR</th>
                  <th class="pms-w-24 text-center">HK STATE</th>
                  <th class="pms-w-20 text-center">STATUS</th>
                  <th class="pms-w-20">START TIME</th>
                  <th class="pms-w-20">COMPLETE</th>
                </tr>
              </thead>
              <tbody>
                ${hks.map((hk, idx) => `
                  <tr>
                    <td class="text-center font-monospace">${idx + 1}</td>
                    <td class="font-monospace">${escapeHtml(hk.time || '-')}</td>
                    <td class="fw-bold font-monospace pms-text-indigo-700">${escapeHtml(hk.room_number)}</td>
                    <td class="text-truncate">${escapeHtml(hk.category || 'Standard')}</td>
                    <td>${escapeHtml(hk.floor || 'Floor 1')}</td>
                    <td class="text-center fw-bold">${escapeHtml(hk.housekeeping_status || 'Clean')}</td>
                    <td class="text-center text-uppercase">${escapeHtml(hk.status || 'Complete')}</td>
                    <td class="font-monospace">${escapeHtml(hk.start_time || '-')}</td>
                    <td class="font-monospace">${escapeHtml(hk.completion_time || '-')}</td>
                  </tr>
                `).join('')}
              </tbody>
            </table>
          </div>
        ` : ''}

        <!-- 8. Section 5: Operational Room Status Logs -->
        ${ops.length > 0 ? `
          <div class="print-avoid-break mb-3">
            <div class="pms-text-11px fw-bolder text-uppercase pms-text-indigo-950 border-bottom pms-border-slate-300 pb-1 pms-mb-1-5 d-flex justify-content-between align-items-center">
              <span>Section 5: Operational Room Status Logs (${ops.length} Records)</span>
              <span class="pms-text-9px pms-text-slate-500 pms-normal-case">Service &amp; Maintenance Tracking</span>
            </div>
            <table class="print-table pms-text-8px w-100 pms-border-collapse pms-table-fixed">
              <thead>
                <tr>
                  <th class="pms-w-6 text-center">SL</th>
                  <th class="pms-w-16">TIME</th>
                  <th class="pms-w-16">ROOM</th>
                  <th class="pms-w-28">CATEGORY</th>
                  <th class="pms-w-20">FLOOR</th>
                  <th class="pms-w-28 text-center">OPERATIONAL STATUS</th>
                  <th class="text-center">ROOM STATE</th>
                </tr>
              </thead>
              <tbody>
                ${ops.map((op, idx) => `
                  <tr>
                    <td class="text-center font-monospace">${idx + 1}</td>
                    <td class="font-monospace">${escapeHtml(op.time || '-')}</td>
                    <td class="fw-bold font-monospace pms-text-indigo-700">${escapeHtml(op.room_number)}</td>
                    <td class="text-truncate">${escapeHtml(op.category || 'Standard')}</td>
                    <td>${escapeHtml(op.floor || 'Floor 1')}</td>
                    <td class="text-center fw-bold">${escapeHtml(op.operational_status || 'Active')}</td>
                    <td class="text-center text-uppercase">${escapeHtml(op.room_status || 'Active')}</td>
                  </tr>
                `).join('')}
              </tbody>
            </table>
          </div>
        ` : ''}

        <!-- 9. Closing Remarks & Sign-off Footer -->
        <div class="print-avoid-break mt-4 pms-pt-2-5 border-top pms-border-slate-300">
          ${a.remarks ? `
            <div class="pms-text-10px pms-text-slate-600 mb-4 pms-bg-slate-50 pms-p-2-5 border pms-border-slate-200 rounded-1">
              <strong>Closing Remarks:</strong> ${escapeHtml(a.remarks)}
            </div>
          ` : ''}

          <div class="d-flex justify-content-between align-items-end pms-mt-9">
            <div class="text-center pms-w-56">
              <div class="border-bottom pms-border-slate-900 pms-h-7-5 pms-mb-1-5"></div>
              <div class="pms-text-11px fw-bolder pms-text-slate-900">Night Auditor / Front Desk</div>
              <div class="pms-text-9-5px pms-text-slate-500">${escapeHtml(auditorName)}</div>
            </div>
            <div class="text-center pms-w-40 pms-text-9-5px pms-text-slate-500">
              Hotel Sagar Sonnet PMS<br>
              Official Verification Stamp
            </div>
            <div class="text-center pms-w-56">
              <div class="border-bottom pms-border-slate-900 pms-h-7-5 pms-mb-1-5"></div>
              <div class="pms-text-11px fw-bolder pms-text-slate-900">Duty Manager / General Manager</div>
              <div class="pms-text-9-5px pms-text-slate-500">Signature &amp; Verification</div>
            </div>
          </div>
        </div>

      </div>
    `;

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
    doc.write('<!DOCTYPE html><html><head><title>Admin Night Audit Dossier - ' + escapeHtml(auditDateFormatted) + ' - Hotel Sagar Sonnet</title>');
    document.querySelectorAll('link[rel="stylesheet"]').forEach(function(l) {
      doc.write(l.outerHTML);
    });
    document.querySelectorAll('style').forEach(function(s) {
      doc.write(s.outerHTML);
    });
    doc.write(getAdminNightAuditReportStyles());
    doc.write('</' + 'head><' + 'body>');
    doc.write(reportHtml);
    doc.write('</' + 'body></' + 'html>');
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

  function escapeHtml(text) {
    if (!text) return '';
    return text.toString()
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }
</script>
@endpush
