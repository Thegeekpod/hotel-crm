@extends('frontoffice.layouts.app')

@section('title', 'Banquet & Hall Bookings - Hotel Sagar Sonnet')

@push('styles')
<style>
  .bnq-table { width: 100%; border-collapse: collapse; }
  .bnq-table th, .bnq-table td { border: 1px solid #e2e8f0; vertical-align: middle; }
  .bnq-table thead th { background: #f8fafc; }
  .bnq-table tbody tr:hover { background: #f8fafc; }
</style>
@endpush

@section('content')
<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-4">

  <!-- 1. Page Header -->
  <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm px-4 py-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
    <div class="d-flex align-items-center pms-gap-3">
      <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-amber-50 pms-text-amber-600 border pms-border-amber-200-80 d-flex align-items-center justify-content-center flex-shrink-0">
        <i class="fa-solid fa-champagne-glasses"></i>
      </div>
      <div>
        <h1 class="pms-text-base fw-bold pms-text-slate-900 pms-tracking-tight m-0">Banquet &amp; Hall Management</h1>
        <p class="pms-text-xs pms-text-slate-500 fw-medium m-0">Manage banquet halls, bookings, multiple food menus, advances &amp; bills.</p>
      </div>
    </div>
    <div class="d-flex align-items-center gap-2">
      @if(auth()->user() && auth()->user()->role === 'admin')
        <a href="{{ route('admin.utilities.banquet-halls.index') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 shadow-sm text-decoration-none">
          <i class="fa-solid fa-sliders pms-text-slate-500"></i> Manage Halls (Admin)
        </a>
      @endif
      <a href="{{ route('banquet.hall-bookings.create') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 shadow-sm text-decoration-none">
        <i class="fa-solid fa-plus"></i> New Hall Booking
      </a>
    </div>
  </div>

  <!-- 2. KPI Strip -->
  <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-lg-grid-cols-5 pms-gap-3">
    <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm p-3">
      <div class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Total Halls</div>
      <div class="pms-text-xl fw-bolder pms-text-slate-900 font-monospace mt-1">{{ $totalHalls }}</div>
    </div>
    <div class="bg-white rounded-4 border pms-border-emerald-200-80 shadow-sm p-3">
      <div class="pms-text-10px fw-bold pms-text-emerald-700 text-uppercase pms-tracking-wider">Available Halls</div>
      <div class="pms-text-xl fw-bolder pms-text-emerald-700 font-monospace mt-1">{{ $availableHalls }}</div>
    </div>
    <div class="bg-white rounded-4 border pms-border-rose-200-80 shadow-sm p-3">
      <div class="pms-text-10px fw-bold pms-text-rose-700 text-uppercase pms-tracking-wider">Occupied Halls</div>
      <div class="pms-text-xl fw-bolder pms-text-rose-700 font-monospace mt-1">{{ $occupiedHalls }}</div>
    </div>
    <div class="bg-white rounded-4 border pms-border-indigo-200-80 shadow-sm p-3">
      <div class="pms-text-10px fw-bold pms-text-indigo-700 text-uppercase pms-tracking-wider">Active Bookings</div>
      <div class="pms-text-xl fw-bolder pms-text-indigo-700 font-monospace mt-1">{{ $activeBookingsCount }}</div>
    </div>
    <div class="bg-white rounded-4 border pms-border-amber-200-80 shadow-sm p-3">
      <div class="pms-text-10px fw-bold pms-text-amber-700 text-uppercase pms-tracking-wider">Banquet Revenue</div>
      <div class="pms-text-xl fw-bolder pms-text-amber-700 font-monospace mt-1">₹ {{ number_format($totalBanquetRevenue, 2) }}</div>
    </div>
  </div>

  <!-- 3. Banquet Halls Live Rack -->
  <div id="banquet-venues-section" class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
    <div class="px-4 py-3 border-bottom pms-border-slate-200-80 pms-bg-slate-50-70 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div class="d-flex align-items-center gap-2">
        <i class="fa-solid fa-building-columns pms-text-indigo-600"></i>
        <h2 class="pms-text-sm fw-bold pms-text-slate-900 m-0">Banquet Halls Live Rack</h2>
      </div>
      <span class="pms-text-11px pms-text-slate-500 fw-medium">Occupied halls automatically unlock to Available after Checkout</span>
    </div>

    <div class="p-3 pms-bg-slate-50-50">
      @if($halls->isEmpty())
        <div class="p-4 text-center pms-text-xs pms-text-slate-500 bg-white rounded-3 border pms-border-slate-200-80">
          No banquet halls configured yet.
          @if(auth()->user() && auth()->user()->role === 'admin')
            <a href="{{ route('admin.utilities.banquet-halls.index') }}" class="fw-bold pms-text-indigo-600 ms-1">Add Halls in Admin &rarr;</a>
          @endif
        </div>
      @else
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-lg-grid-cols-4 pms-gap-3">
          @foreach($halls as $hall)
            @php
              $isOcc = $hall->status === 'Occupied';
              $isMaint = $hall->status === 'Maintenance';
              $activeB = $hall->activeHallBooking;
            @endphp
            <div class="bg-white rounded-3 border p-3 d-flex flex-column justify-content-between pms-gap-2-5 shadow-sm {{ $isOcc ? 'pms-border-rose-300' : ($isMaint ? 'pms-border-amber-300' : 'pms-border-emerald-200-80') }}">
              <div>
                <div class="d-flex align-items-start justify-content-between gap-2">
                  <div>
                    <div class="pms-text-sm fw-bold pms-text-slate-900">{{ $hall->name }}</div>
                    <div class="pms-text-11px pms-text-slate-500">{{ $hall->type ?? 'Banquet Hall' }}{{ $hall->location ? ' • ' . $hall->location : '' }}</div>
                  </div>
                  @if($isOcc)
                    <span class="d-inline-flex align-items-center pms-px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-80">Occupied</span>
                  @elseif($isMaint)
                    <span class="d-inline-flex align-items-center pms-px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200-80">Maintenance</span>
                  @else
                    <span class="d-inline-flex align-items-center pms-px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">Available</span>
                  @endif
                </div>

                <div class="d-flex justify-content-between align-items-center border-top pms-border-slate-100 pt-2 mt-2 pms-text-xs">
                  <span class="pms-text-slate-600 fw-semibold"><i class="fa-solid fa-users pms-text-slate-400 me-1"></i>{{ $hall->capacity_pax }} Pax</span>
                  <span class="font-monospace fw-bold pms-text-indigo-700">₹ {{ number_format((float)$hall->base_tariff, 2) }}</span>
                </div>

                @if($isOcc && $activeB)
                  <div class="mt-2 p-2 rounded-3 pms-bg-rose-50 border pms-border-rose-200-80 pms-text-11px">
                    <div class="fw-bold pms-text-slate-900 text-truncate">{{ $activeB->guest_name }}</div>
                    <div class="pms-text-slate-500 font-monospace pms-text-10px">{{ $activeB->booking_number }} • {{ $activeB->duration_hours }} hrs</div>
                  </div>
                @endif
              </div>

              <div class="d-flex align-items-center gap-2 pt-2">
                @if(!$isOcc && !$isMaint)
                  <a href="{{ route('banquet.hall-bookings.create', ['hall_id' => $hall->id]) }}" class="pms-flex-1 pms-h-8 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 d-flex align-items-center justify-content-center text-decoration-none shadow-sm">
                    <i class="fa-solid fa-calendar-plus me-1"></i> Book Hall
                  </a>
                @elseif($isOcc && $activeB)
                  <a href="{{ route('banquet.hall-bookings.show', $activeB->id) }}" class="pms-flex-1 pms-h-8 px-2 pms-text-xs fw-bold pms-text-indigo-700 pms-bg-indigo-50 border pms-border-indigo-200 rounded-3 d-inline-flex align-items-center justify-content-center text-decoration-none">
                    <i class="fa-solid fa-eye me-1"></i> View
                  </a>
                  <a href="{{ route('banquet.hall-bookings.menu', $activeB->id) }}" class="pms-flex-1 pms-h-8 px-2 pms-text-xs fw-bold pms-text-amber-700 pms-bg-amber-50 border pms-border-amber-200-80 rounded-3 d-inline-flex align-items-center justify-content-center text-decoration-none">
                    <i class="fa-solid fa-utensils me-1"></i> Menu
                  </a>
                  <button type="button" onclick="openCheckoutModal({{ $activeB->id }})" class="pms-flex-1 pms-h-8 px-2 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 rounded-3 border-0 d-inline-flex align-items-center justify-content-center pms-cursor-pointer shadow-sm">
                    <i class="fa-solid fa-check me-1"></i> Checkout
                  </button>
                @else
                  <button type="button" disabled class="pms-flex-1 pms-h-8 px-3 pms-text-xs fw-bold pms-text-slate-400 pms-bg-slate-100 rounded-3 border-0">Maintenance</button>
                @endif
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </div>
  </div>

  <!-- 4. Banquet Bookings Table (Bordered + Live Filter + Pagination) -->
  <div id="banquet-bookings-section" class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
    <div class="px-4 py-3 border-bottom pms-border-slate-200-80 d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div class="d-flex align-items-center gap-2">
        <i class="fa-solid fa-table-list pms-text-indigo-600"></i>
        <h2 class="pms-text-sm fw-bold pms-text-slate-900 m-0">Banquet Hall Bookings</h2>
        <span id="bnq-count-pill" class="pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200">{{ $hallBookings->count() }} Records</span>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="p-3 pms-bg-slate-50-70 border-bottom pms-border-slate-200-80 d-flex flex-wrap align-items-end justify-content-between gap-3">
      <div class="d-flex flex-wrap align-items-end gap-2">
        <div>
          <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Search</label>
          <div class="position-relative">
            <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
            <input type="text" id="bnq-search" oninput="applyBnqFilters()" placeholder="Booking #, Guest, Hall, Phone..." class="pms-h-8-5 pms-pl-8 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white" style="width:220px;">
          </div>
        </div>
        <div>
          <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Hall</label>
          <select id="bnq-hall-filter" onchange="applyBnqFilters()" class="pms-h-8-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white">
            <option value="">All Halls</option>
            @foreach($halls as $h)
              <option value="{{ strtolower($h->name) }}">{{ $h->name }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Status</label>
          <select id="bnq-status-filter" onchange="applyBnqFilters()" class="pms-h-8-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white">
            <option value="">All Statuses</option>
            <option value="booked">Booked (Occupied)</option>
            <option value="checked out">Checked Out</option>
          </select>
        </div>
        <button type="button" onclick="resetBnqFilters()" class="pms-h-8-5 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-200-80 rounded-3 pms-cursor-pointer">
          <i class="fa-solid fa-rotate-left me-1"></i> Reset
        </button>
      </div>

      <div class="d-flex align-items-center gap-2 pms-text-xs pms-text-slate-600 fw-semibold">
        <span>Show</span>
        <select id="bnq-page-size" onchange="changeBnqPageSize(this.value)" class="pms-h-8 px-2 pms-text-xs fw-bold rounded-3 border pms-border-slate-200 bg-white">
          <option value="10" selected>10</option>
          <option value="25">25</option>
          <option value="50">50</option>
          <option value="all">All</option>
        </select>
        <span>entries</span>
      </div>
    </div>

    <div class="p-3 overflow-x-auto">
      <table class="bnq-table w-100 pms-text-xs pms-border-collapse">
        <thead>
          <tr class="pms-bg-slate-50 pms-text-slate-600 pms-text-11px fw-bold text-uppercase">
            <th class="p-2 text-center" style="width:44px;">SL</th>
            <th class="p-2 text-start">Booking #</th>
            <th class="p-2 text-start">Hall Name</th>
            <th class="p-2 text-start">Guest &amp; Company</th>
            <th class="p-2 text-start">Event Date &amp; Time</th>
            <th class="p-2 text-center">Pax</th>
            <th class="p-2 text-end">Hall Total</th>
            <th class="p-2 text-end">Menu Food</th>
            <th class="p-2 text-end">Grand Total</th>
            <th class="p-2 text-end">Paid / Due</th>
            <th class="p-2 text-center">Status</th>
            <th class="p-2 text-center" style="width:190px;">Actions</th>
          </tr>
        </thead>
        <tbody id="bnq-tbody">
          @forelse($hallBookings as $idx => $b)
            @php
              $menuTotal = round((float)$b->menuItems->sum('total_amount'), 2);
              $grandTotal = round((float)$b->hall_total + $menuTotal, 2);
              $due = max(0, round($grandTotal - (float)$b->paid_amount, 2));
              $searchBlob = strtolower($b->booking_number . ' ' . $b->guest_name . ' ' . ($b->guest_phone ?? '') . ' ' . ($b->company_name ?? '') . ' ' . ($b->hall->name ?? ''));
            @endphp
            <tr class="bnq-data-row"
                data-search="{{ $searchBlob }}"
                data-hall="{{ strtolower($b->hall->name ?? '') }}"
                data-status="{{ strtolower($b->status) }}">
              <td class="p-2 text-center font-monospace pms-text-slate-500 fw-bold bnq-sl">{{ $idx + 1 }}</td>
              <td class="p-2">
                <a href="{{ route('banquet.hall-bookings.show', $b->id) }}" class="font-monospace fw-bold pms-text-indigo-700 text-decoration-none">{{ $b->booking_number }}</a>
                @if($b->invoice_number)
                  <div class="font-monospace pms-text-slate-400 pms-text-10px">{{ $b->invoice_number }}</div>
                @endif
              </td>
              <td class="p-2 fw-bold pms-text-slate-900">{{ $b->hall->name ?? '-' }}</td>
              <td class="p-2">
                <div class="fw-bold pms-text-slate-900">{{ $b->guest_name }}</div>
                <div class="pms-text-slate-500 pms-text-10px">{{ $b->guest_phone ?? '-' }}{{ $b->company_name ? ' • ' . $b->company_name : '' }}</div>
              </td>
              <td class="p-2">
                <div class="fw-semibold pms-text-slate-800">{{ $b->booking_date ? $b->booking_date->format('d M Y') : '-' }}</div>
                <div class="font-monospace pms-text-slate-500 pms-text-10px">{{ $b->start_time ?? '-' }}{{ $b->end_time ? ' → ' . $b->end_time : '' }} ({{ number_format((float)$b->duration_hours, 1) }}h)</div>
              </td>
              <td class="p-2 text-center font-monospace fw-bold">{{ $b->guest_capacity }}</td>
              <td class="p-2 text-end font-monospace">₹{{ number_format((float)$b->hall_total, 2) }}</td>
              <td class="p-2 text-end font-monospace pms-text-amber-700 fw-semibold">₹{{ number_format($menuTotal, 2) }}</td>
              <td class="p-2 text-end font-monospace fw-bold pms-text-slate-900">₹{{ number_format($grandTotal, 2) }}</td>
              <td class="p-2 text-end font-monospace">
                <div class="pms-text-emerald-700 fw-bold">₹{{ number_format((float)$b->paid_amount, 2) }}</div>
                <div class="pms-text-10px {{ $due > 0 ? 'pms-text-rose-600 fw-bold' : 'pms-text-slate-400' }}">Due: ₹{{ number_format($due, 2) }}</div>
              </td>
              <td class="p-2 text-center">
                @if($b->status === 'Checked Out')
                  <span class="d-inline-flex align-items-center pms-px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">Checked Out</span>
                @else
                  <span class="d-inline-flex align-items-center pms-px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-80">Booked</span>
                @endif
              </td>
              <td class="p-2 text-center text-nowrap">
                <div class="d-inline-flex align-items-center gap-1">
                  <a href="{{ route('banquet.hall-bookings.show', $b->id) }}" class="pms-w-7 pms-h-7 rounded-2 pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200 d-inline-flex align-items-center justify-content-center text-decoration-none" title="View Booking, Advances & Receipts">
                    <i class="fa-solid fa-eye pms-text-11px"></i>
                  </a>
                  @if($b->status !== 'Checked Out')
                    <a href="{{ route('banquet.hall-bookings.menu', $b->id) }}" class="pms-w-7 pms-h-7 rounded-2 pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200-80 d-inline-flex align-items-center justify-content-center text-decoration-none" title="Add Menu Items (POS View)">
                      <i class="fa-solid fa-utensils pms-text-11px"></i>
                    </a>
                  @endif
                  <button type="button" onclick="openBillChoiceModal({{ $b->id }})" class="pms-w-7 pms-h-7 rounded-2 pms-bg-slate-100 pms-text-slate-700 border pms-border-slate-300 d-inline-flex align-items-center justify-content-center pms-cursor-pointer" title="Print Bills (Overall / Hall / Menu)">
                    <i class="fa-solid fa-print pms-text-11px"></i>
                  </button>
                  @if($b->status !== 'Checked Out')
                    <button type="button" onclick="openCheckoutModal({{ $b->id }})" class="pms-h-7 px-2 rounded-2 pms-bg-emerald-600 pms-hover-bg-emerald-700 text-white pms-text-10px fw-bold border-0 pms-cursor-pointer" title="Checkout Hall">
                      Checkout
                    </button>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr id="bnq-empty-db-row">
              <td colspan="12" class="py-5 text-center pms-text-slate-400 fw-medium">
                No banquet hall bookings found. Click <strong>"+ New Hall Booking"</strong> to create one.
              </td>
            </tr>
          @endforelse
          <tr id="bnq-empty-filter-row" class="d-none">
            <td colspan="12" class="py-5 text-center pms-text-slate-400 fw-medium">
              No matching banquet bookings found for the selected filters.
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination Footer -->
    <div class="px-4 py-3 pms-bg-slate-50-70 border-top pms-border-slate-200-80 d-flex flex-wrap align-items-center justify-content-between gap-3 pms-text-xs">
      <div id="bnq-page-info" class="pms-text-slate-500 fw-semibold">Showing 0 to 0 of 0 entries</div>
      <div id="bnq-page-nav" class="d-flex align-items-center gap-1"></div>
    </div>
  </div>

</main>

<!-- Menu Items Modal -->
<div id="menu-items-modal" class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" onclick="if(event.target===this) closeMenuModal()">
  <div class="bg-white rounded-4 shadow-lg border pms-border-slate-100 w-100 pms-max-w-3xl pms-max-h-90vh d-flex flex-column overflow-hidden">
    <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-4 py-3 d-flex justify-content-between align-items-center">
      <div>
        <h4 class="pms-text-base fw-bolder text-white m-0">Banquet Menu / Food Items</h4>
        <div id="menu-mdl-sub" class="pms-text-xs pms-text-indigo-100 fw-medium"></div>
      </div>
      <button type="button" onclick="closeMenuModal()" class="pms-w-8 pms-h-8 rounded-2 pms-bg-white-10 text-white border-0 pms-text-xl pms-cursor-pointer lh-1">&times;</button>
    </div>
    <div class="p-4 overflow-y-auto pms-flex-1 d-flex flex-column gap-3 pms-bg-slate-50">
      <div class="bg-white border pms-border-slate-200-80 rounded-3 p-3 shadow-sm">
        <div class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-2">Added Menu Items</div>
        <div id="menu-existing-list"></div>
      </div>
      <div class="bg-white border pms-border-slate-200-80 rounded-3 p-3 shadow-sm">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="pms-text-10px fw-bold pms-text-indigo-600 text-uppercase">Add Multiple Food / Menu Items</span>
          <div class="d-flex align-items-center gap-3">
            <span class="pms-text-xs fw-bold pms-text-slate-700">Draft Total: <span id="menu-draft-grand-total" class="font-monospace pms-text-amber-700">₹ 0.00</span></span>
            <button type="button" onclick="appendMenuDraftRow()" class="pms-h-7 px-2.5 pms-text-xs fw-bold pms-text-indigo-700 pms-bg-indigo-50 border pms-border-indigo-200 rounded-3 pms-cursor-pointer">+ Add Row</button>
          </div>
        </div>
        <div id="menu-draft-rows" class="d-flex flex-column gap-2"></div>
      </div>
    </div>
    <div class="px-4 py-3 bg-white border-top pms-border-slate-200-80 d-flex justify-content-end gap-2">
      <button type="button" onclick="closeMenuModal()" class="pms-h-9 px-4 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-200-80 rounded-3 pms-cursor-pointer">Close</button>
      <button type="button" onclick="saveMenuItems()" class="pms-h-9 px-4 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 border-0 shadow-sm pms-cursor-pointer">Save Menu Items</button>
    </div>
  </div>
</div>

<!-- Bill Choice Modal -->
<div id="bill-choice-modal" class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" onclick="if(event.target===this) closeBillChoiceModal()">
  <div class="bg-white rounded-4 shadow-lg border pms-border-slate-100 w-100 pms-max-w-md overflow-hidden">
    <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-4 py-3 d-flex justify-content-between align-items-center">
      <div>
        <h4 class="pms-text-base fw-bolder text-white m-0">Print Banquet Bill</h4>
        <div id="bill-choice-sub" class="pms-text-xs pms-text-indigo-100 fw-medium"></div>
      </div>
      <button type="button" onclick="closeBillChoiceModal()" class="pms-w-8 pms-h-8 rounded-2 pms-bg-white-10 text-white border-0 pms-text-xl pms-cursor-pointer lh-1">&times;</button>
    </div>
    <div class="p-4 pms-bg-slate-50 d-flex flex-column gap-2.5">
      <button type="button" onclick="printBanquetBill('overall')" class="bg-white border pms-border-indigo-200 pms-hover-bg-indigo-50 rounded-3 p-3 d-flex align-items-center justify-content-between text-start pms-cursor-pointer shadow-sm">
        <div>
          <div class="pms-text-xs fw-bold pms-text-indigo-700">1. Overall Bill (Hall + Menu Food)</div>
          <div class="pms-text-10px pms-text-slate-500">Combined 2-Page A4 Original &amp; Duplicate Invoice</div>
        </div>
        <i class="fa-solid fa-print pms-text-indigo-600"></i>
      </button>
      <button type="button" onclick="printBanquetBill('hall')" class="bg-white border pms-border-slate-200-80 pms-hover-bg-slate-50 rounded-3 p-3 d-flex align-items-center justify-content-between text-start pms-cursor-pointer shadow-sm">
        <div>
          <div class="pms-text-xs fw-bold pms-text-slate-900">2. Hall Bill Only</div>
          <div class="pms-text-10px pms-text-slate-500">Hall rental, duration, capacity &amp; GST breakdown</div>
        </div>
        <i class="fa-solid fa-building-columns pms-text-slate-600"></i>
      </button>
      <button type="button" onclick="printBanquetBill('menu')" class="bg-white border pms-border-amber-200-80 pms-hover-bg-amber-50 rounded-3 p-3 d-flex align-items-center justify-content-between text-start pms-cursor-pointer shadow-sm">
        <div>
          <div class="pms-text-xs fw-bold pms-text-amber-700">3. Menu (Food) Bill Only</div>
          <div class="pms-text-10px pms-text-slate-500">Itemized food &amp; menu charges with CGST / SGST</div>
        </div>
        <i class="fa-solid fa-utensils pms-text-amber-600"></i>
      </button>
    </div>
  </div>
</div>

<!-- Checkout Modal -->
<div id="checkout-hall-modal" class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" onclick="if(event.target===this) closeCheckoutModal()">
  <div class="bg-white rounded-4 shadow-lg border pms-border-slate-100 w-100 pms-max-w-md overflow-hidden">
    <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-4 py-3 d-flex justify-content-between align-items-center">
      <div>
        <h4 class="pms-text-base fw-bolder text-white m-0">Checkout Banquet Hall</h4>
        <div id="co-sub" class="pms-text-xs pms-text-indigo-100 fw-medium"></div>
      </div>
      <button type="button" onclick="closeCheckoutModal()" class="pms-w-8 pms-h-8 rounded-2 pms-bg-white-10 text-white border-0 pms-text-xl pms-cursor-pointer lh-1">&times;</button>
    </div>
    <form onsubmit="submitHallCheckout(event)" class="p-4 pms-bg-slate-50 d-flex flex-column gap-3">
      <div class="p-3 rounded-3 bg-white border pms-border-slate-200-80 pms-text-xs d-flex flex-column gap-1.5 shadow-sm">
        <div class="d-flex justify-content-between"><span>Hall Total:</span><strong id="co-hall-tot" class="font-monospace">₹0.00</strong></div>
        <div class="d-flex justify-content-between"><span>Menu Food Total:</span><strong id="co-menu-tot" class="font-monospace">₹0.00</strong></div>
        <div class="d-flex justify-content-between border-top pt-1.5"><span>Grand Total:</span><strong id="co-grand-tot" class="font-monospace">₹0.00</strong></div>
        <div class="d-flex justify-content-between pms-text-emerald-700"><span>Already Paid:</span><strong id="co-paid" class="font-monospace">₹0.00</strong></div>
        <div class="d-flex justify-content-between pms-text-rose-700 fw-bold pms-text-sm border-top pt-1.5"><span>Balance Due:</span><strong id="co-due" class="font-monospace">₹0.00</strong></div>
      </div>
      <div class="bg-white border pms-border-slate-200-80 rounded-3 p-3 d-flex flex-column gap-2.5 shadow-sm">
        <div>
          <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Final Payment Receiving (₹) *</label>
          <input type="number" id="co-final-pay" min="0" step="0.01" required class="pms-h-9-5 px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white w-100">
        </div>
        <div>
          <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Payment Mode *</label>
          <select id="co-pay-mode" required class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
            @foreach($banquetPaymentModes as $pm)
              <option value="{{ $pm }}">{{ $pm }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Checkout Remarks</label>
          <input type="text" id="co-remarks" placeholder="Optional settlement note" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
        </div>
      </div>
      <div class="d-flex justify-content-end gap-2 pt-1">
        <button type="button" onclick="closeCheckoutModal()" class="pms-h-9 px-4 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-200-80 rounded-3 pms-cursor-pointer">Cancel</button>
        <button type="submit" class="pms-h-9 px-4 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 rounded-3 border-0 shadow-sm pms-cursor-pointer">Confirm Checkout &amp; Free Hall</button>
      </div>
    </form>
  </div>
</div>

@push('scripts')
<script>
  const BANQUET_BOOKINGS = @json($hallBookings->keyBy('id'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
  const BANQUET_POS_ITEMS = @json($posItems, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
  const BANQUET_BASE_URL = @json(url('banquet'));
  const BANQUET_CREATE_PAGE = @json(route('banquet.hall-bookings.create'));
  const BANQUET_CSRF = @json(csrf_token());
  const BANQUET_LOGO = @json(asset('bill-logo.png'));
  const BANQUET_USER = @json(auth()->user()->name ?? 'Banquet Desk');

  let bnqCurrentPage = 1;
  let bnqPageSize = 10;
  let activeMenuBookingId = null;
  let activeBillBookingId = null;
  let activeCheckoutBookingId = null;

  const bEsc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
  const bInr = (n) => '₹ ' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  window.openNewBanquetModal = function () { window.location.href = BANQUET_CREATE_PAGE; };
  window.switchBanquetTab = function (tab) {
    const el = tab === 'venues' ? document.getElementById('banquet-venues-section') : document.getElementById('banquet-bookings-section');
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
  };

  // --- Client-Side Filter + Pagination ---
  function applyBnqFilters(resetPage = true) {
    if (resetPage) bnqCurrentPage = 1;
    const q = (document.getElementById('bnq-search')?.value || '').trim().toLowerCase();
    const hall = (document.getElementById('bnq-hall-filter')?.value || '').trim().toLowerCase();
    const status = (document.getElementById('bnq-status-filter')?.value || '').trim().toLowerCase();

    const allRows = Array.from(document.querySelectorAll('.bnq-data-row'));
    const matched = allRows.filter(tr => {
      const mSearch = !q || (tr.dataset.search || '').includes(q);
      const mHall = !hall || (tr.dataset.hall || '') === hall;
      const mStatus = !status || (tr.dataset.status || '') === status;
      return mSearch && mHall && mStatus;
    });

    const total = matched.length;
    const perPage = bnqPageSize === 'all' ? Math.max(1, total) : Number(bnqPageSize);
    const totalPages = Math.max(1, Math.ceil(total / perPage));
    if (bnqCurrentPage > totalPages) bnqCurrentPage = totalPages;

    const startIdx = (bnqCurrentPage - 1) * perPage;
    const endIdx = startIdx + perPage;

    allRows.forEach(tr => tr.classList.add('d-none'));
    matched.forEach((tr, i) => {
      if (i >= startIdx && i < endIdx) {
        tr.classList.remove('d-none');
        const sl = tr.querySelector('.bnq-sl');
        if (sl) sl.textContent = String(i + 1);
      }
    });

    const emptyFilterRow = document.getElementById('bnq-empty-filter-row');
    if (emptyFilterRow) emptyFilterRow.classList.toggle('d-none', allRows.length === 0 || total > 0);
    const pill = document.getElementById('bnq-count-pill');
    if (pill) pill.textContent = `${total} Records`;

    const info = document.getElementById('bnq-page-info');
    if (info) {
      info.textContent = total === 0
        ? 'Showing 0 to 0 of 0 entries'
        : `Showing ${startIdx + 1} to ${Math.min(endIdx, total)} of ${total} entries`;
    }

    const nav = document.getElementById('bnq-page-nav');
    if (nav) {
      let btns = '';
      btns += `<button type="button" onclick="goBnqPage(${bnqCurrentPage - 1})" ${bnqCurrentPage <= 1 ? 'disabled' : ''} class="pms-h-7 px-2.5 pms-text-xs fw-bold rounded-2 border pms-border-slate-200 bg-white pms-cursor-pointer">Prev</button>`;
      for (let p = 1; p <= totalPages; p++) {
        const activeCls = p === bnqCurrentPage ? 'pms-bg-indigo-600 text-white pms-border-indigo-600' : 'bg-white pms-text-slate-700 pms-border-slate-200';
        btns += `<button type="button" onclick="goBnqPage(${p})" class="pms-h-7 px-2.5 pms-text-xs fw-bold rounded-2 border ${activeCls} pms-cursor-pointer">${p}</button>`;
      }
      btns += `<button type="button" onclick="goBnqPage(${bnqCurrentPage + 1})" ${bnqCurrentPage >= totalPages ? 'disabled' : ''} class="pms-h-7 px-2.5 pms-text-xs fw-bold rounded-2 border pms-border-slate-200 bg-white pms-cursor-pointer">Next</button>`;
      nav.innerHTML = btns;
    }
  }

  function goBnqPage(p) {
    bnqCurrentPage = Math.max(1, p);
    applyBnqFilters(false);
  }

  function changeBnqPageSize(val) {
    bnqPageSize = val;
    applyBnqFilters(true);
  }

  function resetBnqFilters() {
    document.getElementById('bnq-search').value = '';
    document.getElementById('bnq-hall-filter').value = '';
    document.getElementById('bnq-status-filter').value = '';
    applyBnqFilters(true);
  }

  document.addEventListener('DOMContentLoaded', () => { applyBnqFilters(true); });

  function bNumToWords(num) {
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

  function openMenuModal(bookingId) {
    activeMenuBookingId = bookingId;
    const b = BANQUET_BOOKINGS[bookingId];
    if (!b) return;
    document.getElementById('menu-mdl-sub').textContent = `${b.booking_number} • ${b.hall?.name || ''} • ${b.guest_name}`;
    renderExistingMenuItems(b);
    document.getElementById('menu-draft-rows').innerHTML = '';
    appendMenuDraftRow();
    document.getElementById('menu-items-modal').classList.remove('d-none');
  }
  function closeMenuModal() { document.getElementById('menu-items-modal').classList.add('d-none'); }

  function renderExistingMenuItems(b) {
    const items = Array.isArray(b.menu_items) ? b.menu_items : [];
    const wrap = document.getElementById('menu-existing-list');
    if (items.length === 0) {
      wrap.innerHTML = '<div class="p-3 text-center pms-text-slate-400 pms-text-xs">No menu items added yet.</div>';
      return;
    }
    wrap.innerHTML = `<table class="bnq-table pms-text-xs"><thead><tr><th class="py-2 px-2">Item</th><th class="py-2 px-2 text-center">Qty</th><th class="py-2 px-2 text-end">Rate</th><th class="py-2 px-2 text-end">GST</th><th class="py-2 px-2 text-end">Total</th><th class="py-2 px-2 text-center">Del</th></tr></thead><tbody>${items.map(it => `<tr><td class="py-2 px-2 fw-semibold">${bEsc(it.item_name)}</td><td class="py-2 px-2 text-center font-monospace">${it.quantity}</td><td class="py-2 px-2 text-end font-monospace">${bInr(it.unit_price)}</td><td class="py-2 px-2 text-end font-monospace">${Number(it.gst_percentage)}%</td><td class="py-2 px-2 text-end font-monospace fw-bold">${bInr(it.total_amount)}</td><td class="py-2 px-2 text-center"><button type="button" onclick="deleteMenuItem(${b.id}, ${it.id})" class="pms-w-6 pms-h-6 rounded-2 pms-bg-rose-50 pms-text-rose-600 border-0 pms-cursor-pointer"><i class="fa-solid fa-trash pms-text-10px"></i></button></td></tr>`).join('')}</tbody></table>`;
  }

  function recalcMenuDraftRow(el) {
    const row = el ? el.closest('.menu-draft-row') : null;
    if (row) {
      const qty = Number(row.querySelector('.md-qty')?.value || 0);
      const price = Number(row.querySelector('.md-price')?.value || 0);
      const gst = Number(row.querySelector('.md-gst')?.value || 0);
      const sub = qty * price;
      const tot = sub + (sub * (gst / 100));
      const out = row.querySelector('.md-line-total');
      if (out) out.textContent = bInr(tot);
    }
    let grand = 0;
    document.querySelectorAll('#menu-draft-rows .menu-draft-row').forEach(r => {
      const q = Number(r.querySelector('.md-qty')?.value || 0);
      const p = Number(r.querySelector('.md-price')?.value || 0);
      const g = Number(r.querySelector('.md-gst')?.value || 0);
      const s = q * p;
      grand += s + (s * (g / 100));
    });
    const grandEl = document.getElementById('menu-draft-grand-total');
    if (grandEl) grandEl.textContent = bInr(grand);
  }

  function appendMenuDraftRow() {
    const container = document.getElementById('menu-draft-rows');
    const optionsHtml = '<option value="">-- Custom / Pick POS Item --</option>' +
      BANQUET_POS_ITEMS.map(p => `<option value="${p.id}" data-name="${bEsc(p.name)}" data-price="${p.price}">${bEsc(p.name)} (₹${p.price})</option>`).join('');
    const row = document.createElement('div');
    row.className = 'menu-draft-row bs-grid pms-grid-cols-1 pms-lg-grid-cols-7 pms-gap-2 align-items-center p-2 rounded-3 pms-bg-slate-50 border pms-border-slate-200-80';
    row.innerHTML = `
      <select onchange="onPosItemPick(this)" class="pms-h-8 px-2 pms-text-xs rounded-3 border pms-border-slate-200 bg-white">${optionsHtml}</select>
      <input type="text" class="md-name pms-h-8 px-2 pms-text-xs rounded-3 border pms-border-slate-200 bg-white" placeholder="Item Name *" required>
      <input type="hidden" class="md-pos-id" value="">
      <input type="number" oninput="recalcMenuDraftRow(this)" onchange="recalcMenuDraftRow(this)" class="md-qty pms-h-8 px-2 pms-text-xs font-monospace text-center rounded-3 border pms-border-slate-200 bg-white" min="1" value="1" placeholder="Qty">
      <input type="number" oninput="recalcMenuDraftRow(this)" onchange="recalcMenuDraftRow(this)" class="md-price pms-h-8 px-2 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white" min="0" step="0.01" placeholder="Rate ₹">
      <input type="number" oninput="recalcMenuDraftRow(this)" onchange="recalcMenuDraftRow(this)" class="md-gst pms-h-8 px-2 pms-text-xs font-monospace text-center rounded-3 border pms-border-slate-200 bg-white" min="0" max="100" step="0.01" value="5" title="GST %">
      <div class="md-line-total pms-h-8 px-2 d-flex align-items-center justify-content-end pms-text-xs font-monospace fw-bold pms-text-amber-700 pms-bg-amber-50 rounded-3 border pms-border-amber-200-80">₹ 0.00</div>
      <button type="button" onclick="this.closest('.menu-draft-row').remove(); recalcMenuDraftRow(null);" class="pms-h-8 px-2 rounded-3 pms-bg-rose-50 pms-text-rose-600 border-0 pms-cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
    `;
    container.appendChild(row);
    recalcMenuDraftRow(row.querySelector('.md-qty'));
  }

  function onPosItemPick(sel) {
    const opt = sel.options[sel.selectedIndex];
    const row = sel.closest('.menu-draft-row');
    if (opt && opt.value) {
      row.querySelector('.md-pos-id').value = opt.value;
      row.querySelector('.md-name').value = opt.dataset.name || '';
      row.querySelector('.md-price').value = opt.dataset.price || '0';
    } else {
      row.querySelector('.md-pos-id').value = '';
    }
    recalcMenuDraftRow(sel);
  }

  async function saveMenuItems() {
    if (!activeMenuBookingId) return;
    const rows = Array.from(document.querySelectorAll('#menu-draft-rows .menu-draft-row'));
    const items = [];
    rows.forEach(r => {
      const name = r.querySelector('.md-name').value.trim();
      const qty = Number(r.querySelector('.md-qty').value || 0);
      const price = Number(r.querySelector('.md-price').value || 0);
      const gst = Number(r.querySelector('.md-gst').value || 0);
      const posId = r.querySelector('.md-pos-id').value || null;
      if (name && qty > 0) items.push({ pos_item_id: posId ? Number(posId) : null, item_name: name, quantity: qty, unit_price: price, gst_percentage: gst });
    });
    if (items.length === 0) { Swal.fire('Info', 'Please enter at least one menu item.', 'info'); return; }
    const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${activeMenuBookingId}/menu-items`, {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF }, body: JSON.stringify({ items }),
    });
    const json = await res.json();
    if (!res.ok || !json.success) { Swal.fire('Error', json.message || 'Failed.', 'error'); return; }
    Swal.fire({ icon: 'success', title: json.message, timer: 1100, showConfirmButton: false }).then(() => window.location.reload());
  }

  async function deleteMenuItem(bookingId, menuItemId) {
    const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${bookingId}/menu-items/${menuItemId}`, {
      method: 'DELETE', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
    });
    const json = await res.json();
    if (res.ok && json.success) { BANQUET_BOOKINGS[bookingId] = json.data; renderExistingMenuItems(json.data); }
  }

  function openBillChoiceModal(bookingId) {
    activeBillBookingId = bookingId;
    const b = BANQUET_BOOKINGS[bookingId];
    if (!b) return;
    document.getElementById('bill-choice-sub').textContent = `${b.booking_number} • ${b.hall?.name || ''} • ${b.guest_name}`;
    document.getElementById('bill-choice-modal').classList.remove('d-none');
  }
  function closeBillChoiceModal() { document.getElementById('bill-choice-modal').classList.add('d-none'); }

  function printBanquetBill(mode) {
    const b = BANQUET_BOOKINGS[activeBillBookingId];
    if (!b) return;
    closeBillChoiceModal();
    const menuItems = Array.isArray(b.menu_items) ? b.menu_items : [];
    const hallSub = Number(b.hall_subtotal || 0), hallGst = Number(b.hall_gst_amount || 0), hallTot = Number(b.hall_total || 0);
    const menuSub = menuItems.reduce((s, m) => s + Number(m.subtotal || 0), 0);
    const menuGst = menuItems.reduce((s, m) => s + Number(m.gst_amount || 0), 0);
    const menuTot = menuItems.reduce((s, m) => s + Number(m.total_amount || 0), 0);
    let billTitle = 'BANQUET TAX INVOICE (OVERALL)', taxable = hallSub + menuSub, totalGst = hallGst + menuGst, grandTotal = hallTot + menuTot, rowsHtml = '';
    const bDate = b.booking_date ? String(b.booking_date).slice(0, 10) : '-';
    if (mode === 'hall' || mode === 'overall') {
      rowsHtml += `<tr><td>${bEsc(bDate)}</td><td><strong>Banquet Hall Rental: ${bEsc(b.hall?.name || 'Hall')}</strong><div style="font-size:9.5px;color:#334155;">Capacity: ${b.guest_capacity} Pax | Duration: ${b.duration_hours} hrs</div></td><td class="num">996339</td><td class="num">${bInr(hallSub)}</td><td class="num">${bInr(hallGst)}</td><td class="num"><strong>${bInr(hallTot)}</strong></td></tr>`;
    }
    if (mode === 'menu' || mode === 'overall') {
      menuItems.forEach(m => { rowsHtml += `<tr><td>${bEsc(bDate)}</td><td><strong>${bEsc(m.item_name)}</strong> (${m.quantity} &times; ${bInr(m.unit_price)})</td><td class="num">996331</td><td class="num">${bInr(m.subtotal)}</td><td class="num">${bInr(m.gst_amount)}</td><td class="num"><strong>${bInr(m.total_amount)}</strong></td></tr>`; });
    }
    if (mode === 'hall') { billTitle = 'BANQUET HALL BILL'; taxable = hallSub; totalGst = hallGst; grandTotal = hallTot; }
    else if (mode === 'menu') { billTitle = 'BANQUET MENU (FOOD) BILL'; taxable = menuSub; totalGst = menuGst; grandTotal = menuTot; if (!menuItems.length) rowsHtml = '<tr><td colspan="6" style="text-align:center;padding:18px;">No menu items.</td></tr>'; }
    const cgst = totalGst / 2, sgst = totalGst / 2, paid = Number(b.paid_amount || 0), due = mode === 'overall' ? Math.max(0, grandTotal - paid) : grandTotal;
    const effPct = taxable > 0 ? ((totalGst / taxable) * 100) : 0;
    const halfPctLbl = (effPct / 2).toFixed(2);
    const invNo = b.invoice_number || b.booking_number, invDate = new Date().toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    const renderPage = (tag) => `<div class="a4-wrap"><div class="a4-header"><div class="a4-logo-box"><img src="${BANQUET_LOGO}" alt="Logo"></div><div class="a4-hotel-info"><div class="h-name">HOTEL SAGAR SONNET</div><div class="h-unit">A unit of Narshima Infrastructure Inn Pvt.Ltd</div><div>H.P.L.Link Road, Manjushree, Basudevpur, Haldia</div><div>Purba Medinipur, West Bengal - 721602</div><div>Phone : 9564900677 / 377 / 277</div></div><div class="a4-logo-spacer"></div></div><div class="a4-title-bar"><div>GST # 19AAHCN4907F1ZD</div><div class="t-center">${billTitle}</div><div class="t-right">${tag}</div></div><div class="a4-meta-box"><table class="a4-meta-left"><tr><td class="lbl">Guest Name</td><td>: <strong>${bEsc(b.guest_name)}</strong></td></tr><tr><td class="lbl">Company</td><td>: ${bEsc(b.company_name || '-')}</td></tr><tr><td class="lbl">Phone</td><td>: ${bEsc(b.guest_phone || '-')}</td></tr><tr><td class="lbl">GST #</td><td>: ${bEsc(b.gst_number || '-')}</td></tr></table><table class="a4-meta-right"><tr><td class="lbl">Hall Name</td><td>: <strong>${bEsc(b.hall?.name || '-')}</strong></td></tr><tr><td class="lbl">Booking #</td><td>: <strong>${bEsc(b.booking_number)}</strong></td></tr><tr><td class="lbl">Invoice #</td><td>: <strong>${bEsc(invNo)}</strong></td></tr><tr><td class="lbl">Bill Date</td><td>: ${bEsc(invDate)}</td></tr></table></div><div class="a4-ledger-box"><table class="a4-ledger"><thead><tr><th style="width:80px;">Date</th><th>Description</th><th class="num" style="width:65px;">HSN/SAC</th><th class="num" style="width:82px;">Taxable</th><th class="num" style="width:72px;">GST</th><th class="num" style="width:88px;">Total</th></tr></thead><tbody>${rowsHtml}</tbody></table></div><div class="a4-summary-box"><div class="a4-sum-left"><div class="a4-settle"><strong>Status:</strong> ${bEsc(b.status)}<br><strong>Payment Mode:</strong> ${bEsc(b.payment_mode || '-')}</div></div><div class="a4-sum-right"><table class="a4-tot-tbl"><tr><td>Taxable Amount</td><td class="num">${bInr(taxable)}</td></tr><tr><td>CGST (${halfPctLbl}%)</td><td class="num">${bInr(cgst)}</td></tr><tr><td>SGST (${halfPctLbl}%)</td><td class="num">${bInr(sgst)}</td></tr><tr class="bold-row" style="border-top:1px solid #000;"><td>Total Bill Amount</td><td class="num">${bInr(grandTotal)}</td></tr>${mode === 'overall' ? `<tr><td>Less: Paid / Advance</td><td class="num">- ${bInr(paid)}</td></tr><tr class="bold-row" style="border-top:1px solid #000;"><td>Balance Due</td><td class="num">${bInr(due)}</td></tr>` : ''}</table></div></div><div class="a4-words"><strong>Amount in Words :</strong> ${bEsc(bNumToWords(grandTotal))}</div><div class="a4-decl"><div>Prepared By: ${bEsc(BANQUET_USER)}</div></div><div class="a4-sign-row"><div>GUEST SIGNATURE</div><div style="font-weight:700;font-size:12px;">Thank you for celebrating with us.</div><div>CASHIER / BANQUET SIGNATURE</div></div></div>`;
    const styles = `* { box-sizing:border-box; margin:0; padding:0; } @page { size: A4 portrait; margin: 0; } body { font-family: Arial, Helvetica, sans-serif; color:#000; background:#fff; font-size:10.5px; line-height:1.4; } .page-break { page-break-before: always; break-before: page; height: 0; } .a4-wrap { max-width:794px; margin:0 auto; padding:10mm 12mm; } .a4-header { display:flex; justify-content:space-between; margin-bottom:6px; } .a4-logo-box, .a4-logo-spacer { width:85px; } .a4-logo-box img { width:76px; height:76px; object-fit:contain; } .a4-hotel-info { flex:1; text-align:center; font-size:10.5px; line-height:1.35; } .h-name { font-size:15px; font-weight:700; } .h-unit { font-weight:700; } .a4-title-bar { display:flex; justify-content:space-between; border-top:1px solid #000; border-bottom:1px solid #000; padding:3px 4px; font-weight:700; } .a4-meta-box { display:flex; justify-content:space-between; gap:16px; border:1px solid #000; border-top:none; padding:6px 8px; } .a4-meta-left, .a4-meta-right { width:49%; border-collapse:collapse; font-size:10.5px; } .a4-meta-left td, .a4-meta-right td { padding:1.5px 2px; } td.lbl { width:105px; } .a4-ledger-box { border:1px solid #000; border-top:none; min-height:210px; } .a4-ledger { width:100%; border-collapse:collapse; font-size:10px; } .a4-ledger th { border-bottom:1px solid #000; padding:4px 5px; text-align:left; background:#f8fafc; } .a4-ledger td { padding:4px 5px; border-bottom:1px solid #e2e8f0; } .num { text-align:right; font-variant-numeric:tabular-nums; } .a4-summary-box { display:flex; justify-content:space-between; border:1px solid #000; border-top:none; padding:6px 8px; gap:16px; } .a4-sum-left { width:52%; } .a4-sum-right { width:46%; } .a4-tot-tbl { width:100%; border-collapse:collapse; font-size:10.5px; } .a4-tot-tbl td { padding:2px 4px; } .bold-row td { font-weight:700; } .a4-words { border:1px solid #000; border-top:none; padding:4px 8px; font-size:10.5px; } .a4-decl { padding:6px 4px; font-size:10px; } .a4-sign-row { display:flex; justify-content:space-between; margin-top:28px; padding:0 4px; font-size:10px; font-weight:700; }`;
    const w = window.open('', '_blank', 'width=960,height=820');
    if (!w) return;
    w.document.open();
    w.document.write('<!DOCTYPE html><html><he' + 'ad><title>' + bEsc(billTitle) + '</title><style>' + styles + '</style></he' + 'ad><bo' + 'dy>' + renderPage('ORIGINAL') + '<div class="page-break"></div>' + renderPage('DUPLICATE') + '</bo' + 'dy></html>');
    w.document.close();
  }

  function openCheckoutModal(bookingId) {
    activeCheckoutBookingId = bookingId;
    const b = BANQUET_BOOKINGS[bookingId];
    if (!b) return;
    const hallTot = Number(b.hall_total || 0), menuTot = (Array.isArray(b.menu_items) ? b.menu_items : []).reduce((s, m) => s + Number(m.total_amount || 0), 0);
    const grand = hallTot + menuTot, paid = Number(b.paid_amount || 0), due = Math.max(0, grand - paid);
    document.getElementById('co-sub').textContent = `${b.booking_number} • ${b.hall?.name || ''} • ${b.guest_name}`;
    document.getElementById('co-hall-tot').textContent = bInr(hallTot);
    document.getElementById('co-menu-tot').textContent = bInr(menuTot);
    document.getElementById('co-grand-tot').textContent = bInr(grand);
    document.getElementById('co-paid').textContent = bInr(paid);
    document.getElementById('co-due').textContent = bInr(due);
    document.getElementById('co-final-pay').value = due.toFixed(2);
    document.getElementById('co-remarks').value = '';
    document.getElementById('checkout-hall-modal').classList.remove('d-none');
  }
  function closeCheckoutModal() { document.getElementById('checkout-hall-modal').classList.add('d-none'); }

  async function submitHallCheckout(e) {
    e.preventDefault();
    if (!activeCheckoutBookingId) return;
    const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${activeCheckoutBookingId}/checkout`, {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
      body: JSON.stringify({ final_payment: document.getElementById('co-final-pay').value || 0, payment_mode: document.getElementById('co-pay-mode').value, remarks: document.getElementById('co-remarks').value.trim() }),
    });
    const json = await res.json();
    if (!res.ok || !json.success) { Swal.fire('Error', json.message || 'Checkout failed.', 'error'); return; }
    Swal.fire({ icon: 'success', title: json.message, timer: 1300, showConfirmButton: false }).then(() => window.location.reload());
  }
</script>
@endpush
@endsection
