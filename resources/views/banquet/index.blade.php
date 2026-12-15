@extends('frontoffice.layouts.app')

@section('title', 'Banquet & Hall Bookings - Hotel Sagar Sonnet')

@section('content')
<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-6">
  <div class="container-fluid px-0 d-flex flex-column gap-4">

    <!-- 1. Page Header -->
    <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm pms-p-5 d-flex flex-wrap align-items-center justify-content-between gap-3">
      <div class="d-flex align-items-center pms-gap-3">
        <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-amber-50 pms-text-amber-600 border pms-border-amber-200-80 d-flex align-items-center justify-content-center">
          <i class="fa-solid fa-champagne-glasses"></i>
        </div>
        <div>
          <h1 class="pms-text-base fw-bold pms-text-slate-900 pms-tracking-tight mb-0">Banquet &amp; Hall Management</h1>
          <p class="pms-text-xs pms-text-slate-500 fw-medium mb-0">Book banquet halls, add multiple food menus, print Hall / Menu / Overall bills, and checkout halls</p>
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
    <div class="row g-3">
      <div class="col-6 col-md-4 col-lg">
        <div class="card border shadow-sm rounded-3 h-100">
          <div class="card-body p-3">
            <div class="text-uppercase text-muted fw-bold" style="font-size:11px;">Total Halls</div>
            <div class="fs-4 fw-bold text-dark font-monospace mt-1">{{ $totalHalls }}</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-4 col-lg">
        <div class="card border border-success-subtle shadow-sm rounded-3 h-100">
          <div class="card-body p-3">
            <div class="text-uppercase text-success fw-bold" style="font-size:11px;">Available Halls</div>
            <div class="fs-4 fw-bold text-success font-monospace mt-1">{{ $availableHalls }}</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-4 col-lg">
        <div class="card border border-danger-subtle shadow-sm rounded-3 h-100">
          <div class="card-body p-3">
            <div class="text-uppercase text-danger fw-bold" style="font-size:11px;">Occupied Halls</div>
            <div class="fs-4 fw-bold text-danger font-monospace mt-1">{{ $occupiedHalls }}</div>
          </div>
        </div>
      </div>
      <div class="col-6 col-md-6 col-lg">
        <div class="card border border-primary-subtle shadow-sm rounded-3 h-100">
          <div class="card-body p-3">
            <div class="text-uppercase text-primary fw-bold" style="font-size:11px;">Active Bookings</div>
            <div class="fs-4 fw-bold text-primary font-monospace mt-1">{{ $activeBookingsCount }}</div>
          </div>
        </div>
      </div>
      <div class="col-12 col-md-6 col-lg">
        <div class="card border border-warning-subtle shadow-sm rounded-3 h-100">
          <div class="card-body p-3">
            <div class="text-uppercase text-warning-emphasis fw-bold" style="font-size:11px;">Banquet Revenue</div>
            <div class="fs-4 fw-bold text-warning-emphasis font-monospace mt-1">₹ {{ number_format($totalBanquetRevenue, 2) }}</div>
          </div>
        </div>
      </div>
    </div>

    <!-- 3. Banquet Halls Live Status -->
    <div id="banquet-venues-section" class="card border shadow-sm rounded-3">
      <div class="card-header bg-light py-2.5 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span class="fw-bold text-dark small text-uppercase">
          <i class="fa-solid fa-building-columns text-warning me-1"></i> Banquet Halls Live Status
        </span>
        <span class="text-muted" style="font-size:11px;">Occupied halls automatically become Available after Checkout</span>
      </div>
      <div class="card-body p-3">
        @if($halls->isEmpty())
          <div class="alert alert-light border text-center mb-0 small text-muted">
            No banquet halls configured yet.
            @if(auth()->user() && auth()->user()->role === 'admin')
              <a href="{{ route('admin.utilities.banquet-halls.index') }}" class="fw-bold ms-1">Add Halls in Admin &rarr;</a>
            @else
              Ask Admin to add halls in <strong>Admin &rarr; Banquet Halls</strong>.
            @endif
          </div>
        @else
          <div class="row g-3">
            @foreach($halls as $hall)
              @php
                $isOcc = $hall->status === 'Occupied';
                $isMaint = $hall->status === 'Maintenance';
                $activeB = $hall->activeHallBooking;
              @endphp
              <div class="col-12 col-sm-6 col-lg-3">
                <div class="card h-100 border {{ $isOcc ? 'border-danger bg-danger-subtle bg-opacity-10' : ($isMaint ? 'border-warning bg-warning-subtle bg-opacity-10' : 'border-success') }}">
                  <div class="card-body p-3 d-flex flex-column justify-content-between gap-2">
                    <div>
                      <div class="d-flex align-items-start justify-content-between gap-2">
                        <div>
                          <div class="fw-bold text-dark">{{ $hall->name }}</div>
                          <div class="text-muted" style="font-size:11px;">{{ $hall->type ?? 'Banquet Hall' }}{{ $hall->location ? ' • ' . $hall->location : '' }}</div>
                        </div>
                        <span class="badge {{ $isOcc ? 'text-bg-danger' : ($isMaint ? 'text-bg-warning' : 'text-bg-success') }}">
                          {{ $hall->status }}
                        </span>
                      </div>

                      <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-2 small">
                        <span class="text-secondary fw-semibold"><i class="fa-solid fa-users me-1"></i>{{ $hall->capacity_pax }} Pax</span>
                        <span class="font-monospace fw-bold text-primary">₹ {{ number_format((float)$hall->base_tariff, 2) }}</span>
                      </div>

                      @if($isOcc && $activeB)
                        <div class="mt-2 p-2 rounded bg-white border border-danger-subtle" style="font-size:11px;">
                          <div class="fw-bold text-dark text-truncate">{{ $activeB->guest_name }}</div>
                          <div class="text-muted font-monospace">{{ $activeB->booking_number }} • {{ $activeB->duration_hours }} hrs</div>
                        </div>
                      @endif
                    </div>

                    <div class="d-flex gap-1 pt-1">
                      @if(!$isOcc && !$isMaint)
                        <a href="{{ route('banquet.hall-bookings.create', ['hall_id' => $hall->id]) }}" class="btn btn-primary btn-sm flex-grow-1 fw-bold text-decoration-none">
                          <i class="fa-solid fa-calendar-plus me-1"></i> Book Hall
                        </a>
                      @elseif($isOcc && $activeB)
                        <a href="{{ route('banquet.hall-bookings.show', $activeB->id) }}" class="btn btn-dark btn-sm fw-bold text-decoration-none" title="View Booking">
                          <i class="fa-solid fa-eye"></i>
                        </a>
                        <button type="button" onclick="openMenuModal({{ $activeB->id }})" class="btn btn-warning btn-sm flex-grow-1 fw-bold">
                          + Menu
                        </button>
                        <button type="button" onclick="openBillChoiceModal({{ $activeB->id }})" class="btn btn-outline-dark btn-sm" title="Print Bills">
                          <i class="fa-solid fa-print"></i>
                        </button>
                        <button type="button" onclick="openCheckoutModal({{ $activeB->id }})" class="btn btn-success btn-sm flex-grow-1 fw-bold">
                          Checkout
                        </button>
                      @else
                        <button type="button" disabled class="btn btn-secondary btn-sm flex-grow-1">Maintenance</button>
                      @endif
                    </div>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </div>

    <!-- 4. Bookings Filter & Table -->
    <div id="banquet-bookings-section" class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
      <div class="p-3 pms-bg-slate-50-70 border-bottom pms-border-slate-200-80">
        <form method="GET" action="{{ route('banquet.index') }}" class="row g-2 align-items-end">
          <div class="col-12 col-sm-4 col-md-3">
            <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Booking #, Guest, Hall..." class="form-control form-control-sm rounded-3">
          </div>
          <div class="col-6 col-sm-3 col-md-2">
            <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Hall</label>
            <select name="hall_id" class="form-select form-select-sm rounded-3">
              <option value="all">All Halls</option>
              @foreach($halls as $h)
                <option value="{{ $h->id }}" {{ request('hall_id') == $h->id ? 'selected' : '' }}>{{ $h->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-6 col-sm-3 col-md-2">
            <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Status</label>
            <select name="status" class="form-select form-select-sm rounded-3">
              <option value="all">All Statuses</option>
              <option value="Booked" {{ request('status') === 'Booked' ? 'selected' : '' }}>Booked (Occupied)</option>
              <option value="Checked Out" {{ request('status') === 'Checked Out' ? 'selected' : '' }}>Checked Out</option>
            </select>
          </div>
          <div class="col-12 col-md-auto d-flex gap-2">
            <button type="submit" class="pms-h-8 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 border-0 pms-cursor-pointer">Filter</button>
            <a href="{{ route('banquet.index') }}" class="pms-h-8 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-200-80 rounded-3 d-inline-flex align-items-center text-decoration-none">Reset</a>
          </div>
          <div class="col text-end pms-text-xs fw-bold pms-text-slate-500">
            {{ $hallBookings->count() }} Booking(s)
          </div>
        </form>
      </div>

      <div class="table-responsive">
        <table class="w-100 text-start pms-border-collapse pms-text-xs mb-0">
          <thead>
            <tr class="pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 pms-text-11px fw-bold pms-text-slate-500 text-uppercase">
            <tr>
              <th class="text-center" style="width:42px;">SL</th>
              <th>Booking #</th>
              <th>Hall Name</th>
              <th>Guest Details</th>
              <th>Date / Time / Hours</th>
              <th class="text-center">Capacity</th>
              <th class="text-end">Hall Total</th>
              <th class="text-end">Menu Food</th>
              <th class="text-end">Grand Total</th>
              <th class="text-end">Paid / Due</th>
              <th class="text-center">Status</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            @forelse($hallBookings as $idx => $b)
              @php
                $menuTotal = round((float)$b->menuItems->sum('total_amount'), 2);
                $grandTotal = round((float)$b->hall_total + $menuTotal, 2);
                $due = max(0, round($grandTotal - (float)$b->paid_amount, 2));
              @endphp
              <tr>
                <td class="text-center font-monospace text-muted fw-bold">{{ $idx + 1 }}</td>
                <td>
                  <div class="font-monospace fw-bold text-primary">{{ $b->booking_number }}</div>
                  @if($b->invoice_number)
                    <div class="font-monospace text-muted" style="font-size:10px;">{{ $b->invoice_number }}</div>
                  @endif
                </td>
                <td class="fw-bold text-dark">{{ $b->hall->name ?? '-' }}</td>
                <td>
                  <div class="fw-bold text-dark">{{ $b->guest_name }}</div>
                  <div class="text-muted" style="font-size:10px;">{{ $b->guest_phone ?? '-' }}{{ $b->company_name ? ' • ' . $b->company_name : '' }}</div>
                </td>
                <td>
                  <div class="fw-semibold">{{ $b->booking_date ? $b->booking_date->format('d M Y') : '-' }}</div>
                  <div class="font-monospace text-muted" style="font-size:10px;">
                    {{ $b->start_time ?? '-' }}{{ $b->end_time ? ' → ' . $b->end_time : '' }} ({{ number_format((float)$b->duration_hours, 1) }} hrs)
                  </div>
                </td>
                <td class="text-center font-monospace fw-bold">{{ $b->guest_capacity }}</td>
                <td class="text-end font-monospace">
                  <div class="fw-bold">₹{{ number_format((float)$b->hall_total, 2) }}</div>
                  <div class="text-muted" style="font-size:10px;">{{ ucfirst($b->gst_mode) }} {{ number_format((float)$b->gst_percentage, 0) }}%</div>
                </td>
                <td class="text-end font-monospace">
                  <div class="fw-bold text-warning-emphasis">₹{{ number_format($menuTotal, 2) }}</div>
                  <div class="text-muted" style="font-size:10px;">{{ $b->menuItems->count() }} item(s)</div>
                </td>
                <td class="text-end font-monospace fw-bold text-dark">₹{{ number_format($grandTotal, 2) }}</td>
                <td class="text-end font-monospace">
                  <div class="text-success fw-bold">₹{{ number_format((float)$b->paid_amount, 2) }}</div>
                  <div class="{{ $due > 0 ? 'text-danger fw-bold' : 'text-muted' }}" style="font-size:10px;">Due: ₹{{ number_format($due, 2) }}</div>
                </td>
                <td class="text-center">
                  @if($b->status === 'Checked Out')
                    <span class="badge text-bg-success">Checked Out</span>
                  @else
                    <span class="badge text-bg-danger">Booked</span>
                  @endif
                </td>
                <td class="text-end text-nowrap">
                  <div class="btn-group btn-group-sm">
                    <a href="{{ route('banquet.hall-bookings.show', $b->id) }}" class="btn btn-outline-primary fw-bold text-decoration-none" title="View Booking, Advances & Receipts">
                      <i class="fa-solid fa-eye me-1"></i>View
                    </a>
                    @if($b->status !== 'Checked Out')
                      <button type="button" onclick="openMenuModal({{ $b->id }})" class="btn btn-warning fw-bold">+ Menu</button>
                    @endif
                    <button type="button" onclick="openBillChoiceModal({{ $b->id }})" class="btn btn-dark fw-bold" title="Overall / Hall / Menu Bills">
                      <i class="fa-solid fa-file-invoice me-1"></i>Bills
                    </button>
                    @if($b->status !== 'Checked Out')
                      <button type="button" onclick="openCheckoutModal({{ $b->id }})" class="btn btn-success fw-bold">Checkout</button>
                    @endif
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="12" class="text-center py-4 text-muted">
                  No banquet hall bookings found. Click <strong>"+ New Hall Booking"</strong> to create one.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

  </div>
</main>

<!-- Modal 1: Book Banquet Hall (F-Desk Style) -->
<div id="book-hall-modal" class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" onclick="if(event.target===this) closeBookHallModal()">
  <div class="bg-white rounded-4 shadow-lg border pms-border-slate-100 w-100 pms-max-w-2xl pms-max-h-90vh d-flex flex-column overflow-hidden pms-animate-in pms-fade-in pms-zoom-in pms-duration-150">
    <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-4 py-3 d-flex justify-content-between align-items-center flex-shrink-0">
      <div class="d-flex align-items-center pms-gap-3">
        <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-white-20 d-flex align-items-center justify-content-center pms-text-lg text-white shadow-sm">
          <i class="fa-solid fa-champagne-glasses pms-text-amber-300"></i>
        </div>
        <div>
          <h4 class="pms-text-base fw-bolder text-white pms-tracking-tight mb-0">New Banquet Hall Booking</h4>
          <p class="pms-text-xs pms-text-indigo-100 fw-medium pms-mt-0-5 mb-0">Assign Hall, Guest Capacity, Duration &amp; GST Billing</p>
        </div>
      </div>
      <button type="button" onclick="closeBookHallModal()" class="pms-w-8 pms-h-8 rounded-2 pms-bg-white-10 pms-hover-bg-white-20 text-white d-flex align-items-center justify-content-center pms-text-xl pms-cursor-pointer border-0 lh-1">&times;</button>
    </div>

    <form id="book-hall-form" onsubmit="submitHallBooking(event)" class="p-4 overflow-y-auto pms-flex-1 d-flex flex-column gap-3 pms-bg-slate-50">
      <div class="bg-white border pms-border-slate-200-80 rounded-3 pms-p-4-5 shadow-sm">
        <div class="pms-text-10px fw-bold pms-text-indigo-600 text-uppercase pms-tracking-wider mb-2"><i class="fa-solid fa-user-check me-1"></i> Hall &amp; Guest Details</div>
        <div class="row g-2.5">
          <div class="col-md-6">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Select Hall <span class="text-danger">*</span></label>
            <select id="bk-hall-id" required onchange="onHallSelectChange()" class="form-select form-select-sm rounded-3">
              <option value="">-- Choose Available Hall --</option>
              @foreach($halls as $h)
                <option value="{{ $h->id }}" data-capacity="{{ $h->capacity_pax }}" data-price="{{ $h->base_tariff }}" {{ $h->status !== 'Available' ? 'disabled' : '' }}>
                  {{ $h->name }} ({{ $h->capacity_pax }} Pax • ₹{{ number_format((float)$h->base_tariff, 0) }}) — {{ $h->status }}
                </option>
              @endforeach
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Event Type</label>
            <input type="text" id="bk-event-type" placeholder="e.g. Wedding, Conference, Birthday" class="form-control form-control-sm rounded-3">
          </div>

          <div class="col-md-4">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Guest Name <span class="text-danger">*</span></label>
            <input type="text" id="bk-guest-name" required placeholder="Full Guest Name" class="form-control form-control-sm rounded-3">
          </div>
          <div class="col-md-4">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Phone</label>
            <input type="text" id="bk-guest-phone" placeholder="Mobile Number" class="form-control form-control-sm rounded-3">
          </div>
          <div class="col-md-4">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Guest Capacity (Pax) <span class="text-danger">*</span></label>
            <input type="number" id="bk-capacity" min="1" required placeholder="No. of Guests" class="form-control form-control-sm rounded-3">
          </div>

          <div class="col-md-4">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Company Name</label>
            <input type="text" id="bk-company" placeholder="Optional" class="form-control form-control-sm rounded-3">
          </div>
          <div class="col-md-4">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Company GST #</label>
            <input type="text" id="bk-gst-no" placeholder="Optional" class="form-control form-control-sm rounded-3">
          </div>
          <div class="col-md-4">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Address</label>
            <input type="text" id="bk-address" placeholder="Guest / Company Address" class="form-control form-control-sm rounded-3">
          </div>
        </div>
      </div>

      <div class="bg-white border pms-border-slate-200-80 rounded-3 pms-p-4-5 shadow-sm">
        <div class="pms-text-10px fw-bold pms-text-indigo-600 text-uppercase pms-tracking-wider mb-2"><i class="fa-solid fa-clock me-1"></i> Schedule &amp; Tariff Breakdown</div>
        <div class="row g-2.5">
          <div class="col-md-4">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Booking Date <span class="text-danger">*</span></label>
            <input type="date" id="bk-date" required value="{{ date('Y-m-d') }}" class="form-control form-control-sm rounded-3">
          </div>
          <div class="col-md-4">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Start Time <span class="text-danger">*</span></label>
            <input type="time" id="bk-start-time" required value="10:00" class="form-control form-control-sm rounded-3">
          </div>
          <div class="col-md-4">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Duration (Hours) <span class="text-danger">*</span></label>
            <input type="number" id="bk-hours" min="0.5" step="0.5" required value="4" class="form-control form-control-sm rounded-3">
          </div>

          <div class="col-md-4">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Hall Price (₹) <span class="text-danger">*</span></label>
            <input type="number" id="bk-price" min="0" step="0.01" required oninput="recalcHallBookingPreview()" class="form-control form-control-sm font-monospace fw-bold rounded-3">
          </div>
          <div class="col-md-5">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">GST Mode <span class="text-danger">*</span></label>
            <select id="bk-gst-mode" onchange="recalcHallBookingPreview()" class="form-select form-select-sm fw-bold rounded-3">
              <option value="excluding">Excluding GST (+ GST Extra)</option>
              <option value="including">Including GST (GST Included)</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">GST %</label>
            <input type="number" id="bk-gst-pct" min="0" max="100" step="0.01" value="{{ $defaultGstBanquet }}" oninput="recalcHallBookingPreview()" class="form-control form-control-sm font-monospace rounded-3">
          </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between pms-bg-indigo-50 border pms-border-indigo-200 rounded-3 px-3 py-2 mt-3 pms-text-xs">
          <span>Taxable: <strong id="bk-prev-sub" class="font-monospace">₹0.00</strong></span>
          <span>GST: <strong id="bk-prev-gst" class="font-monospace">₹0.00</strong></span>
          <span>Hall Total: <strong id="bk-prev-total" class="font-monospace pms-text-indigo-700">₹0.00</strong></span>
        </div>
      </div>

      <div class="bg-white border pms-border-slate-200-80 rounded-3 pms-p-4-5 shadow-sm">
        <div class="row g-2.5">
          <div class="col-md-4">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Advance Paid (₹)</label>
            <input type="number" id="bk-advance" min="0" step="0.01" value="0" class="form-control form-control-sm font-monospace rounded-3">
          </div>
          <div class="col-md-4">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Payment Mode</label>
            <select id="bk-pay-mode" class="form-select form-select-sm rounded-3">
              @foreach($banquetPaymentModes as $pm)
                <option value="{{ $pm }}">{{ $pm }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Remarks</label>
            <input type="text" id="bk-remarks" placeholder="Notes..." class="form-control form-control-sm rounded-3">
          </div>
        </div>
      </div>

      <div class="d-flex justify-content-end gap-2 pt-1">
        <button type="button" onclick="closeBookHallModal()" class="pms-h-9 px-4 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-200-80 rounded-3 pms-cursor-pointer">Cancel</button>
        <button type="submit" class="pms-h-9 px-4 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 border-0 shadow-sm pms-cursor-pointer">Confirm Hall Booking</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal 2: Add Multiple Menu Food Items (F-Desk Style) -->
<div id="menu-items-modal" class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" onclick="if(event.target===this) closeMenuModal()">
  <div class="bg-white rounded-4 shadow-lg border pms-border-slate-100 w-100 pms-max-w-3xl pms-max-h-90vh d-flex flex-column overflow-hidden pms-animate-in pms-fade-in pms-zoom-in pms-duration-150">
    <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-4 py-3 d-flex justify-content-between align-items-center flex-shrink-0">
      <div class="d-flex align-items-center pms-gap-3">
        <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-white-20 d-flex align-items-center justify-content-center pms-text-lg text-white shadow-sm">
          <i class="fa-solid fa-utensils pms-text-amber-300"></i>
        </div>
        <div>
          <h4 class="pms-text-base fw-bolder text-white pms-tracking-tight mb-0">Banquet Menu / Food Items</h4>
          <div id="menu-mdl-sub" class="pms-text-xs pms-text-indigo-100 fw-medium"></div>
        </div>
      </div>
      <button type="button" onclick="closeMenuModal()" class="pms-w-8 pms-h-8 rounded-2 pms-bg-white-10 pms-hover-bg-white-20 text-white d-flex align-items-center justify-content-center pms-text-xl pms-cursor-pointer border-0 lh-1">&times;</button>
    </div>
    <div class="p-4 overflow-y-auto pms-flex-1 d-flex flex-column gap-3 pms-bg-slate-50">
      <div class="bg-white border pms-border-slate-200-80 rounded-3 pms-p-4 shadow-sm">
        <div class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-2">Added Menu Items</div>
        <div id="menu-existing-list"></div>
      </div>

      <div class="bg-white border pms-border-slate-200-80 rounded-3 pms-p-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="pms-text-10px fw-bold pms-text-indigo-600 text-uppercase">Add Multiple Food / Menu Items</span>
          <button type="button" onclick="appendMenuDraftRow()" class="pms-h-7 px-2.5 pms-text-xs fw-bold pms-text-indigo-700 pms-bg-indigo-50 border pms-border-indigo-200 rounded-3 pms-cursor-pointer">+ Add Row</button>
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

<!-- Modal 3: Bill Type Choice (F-Desk Style) -->
<div id="bill-choice-modal" class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" onclick="if(event.target===this) closeBillChoiceModal()">
  <div class="bg-white rounded-4 shadow-lg border pms-border-slate-100 w-100 overflow-hidden" style="max-width:460px;">
    <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-4 py-3 d-flex justify-content-between align-items-center">
      <div>
        <h4 class="pms-text-base fw-bolder text-white mb-0">Print Banquet Bill</h4>
        <div id="bill-choice-sub" class="pms-text-xs pms-text-indigo-100 fw-medium"></div>
      </div>
      <button type="button" onclick="closeBillChoiceModal()" class="pms-w-8 pms-h-8 rounded-2 pms-bg-white-10 pms-hover-bg-white-20 text-white d-flex align-items-center justify-content-center pms-text-xl pms-cursor-pointer border-0 lh-1">&times;</button>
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

<!-- Modal 4: Hall Checkout (F-Desk Style) -->
<div id="checkout-hall-modal" class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" onclick="if(event.target===this) closeCheckoutModal()">
  <div class="bg-white rounded-4 shadow-lg border pms-border-slate-100 w-100 overflow-hidden" style="max-width:460px;">
    <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-4 py-3 d-flex justify-content-between align-items-center">
      <div>
        <h4 class="pms-text-base fw-bolder text-white mb-0">Checkout Banquet Hall</h4>
        <div id="co-sub" class="pms-text-xs pms-text-indigo-100 fw-medium"></div>
      </div>
      <button type="button" onclick="closeCheckoutModal()" class="pms-w-8 pms-h-8 rounded-2 pms-bg-white-10 pms-hover-bg-white-20 text-white d-flex align-items-center justify-content-center pms-text-xl pms-cursor-pointer border-0 lh-1">&times;</button>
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
          <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Final Payment Receiving (₹) <span class="text-danger">*</span></label>
          <input type="number" id="co-final-pay" min="0" step="0.01" required class="form-control form-control-sm font-monospace fw-bold rounded-3">
        </div>
        <div>
          <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Payment Mode <span class="text-danger">*</span></label>
          <select id="co-pay-mode" required class="form-select form-select-sm rounded-3">
            @foreach($banquetPaymentModes as $pm)
              <option value="{{ $pm }}">{{ $pm }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Checkout Remarks</label>
          <input type="text" id="co-remarks" placeholder="Optional settlement note" class="form-control form-control-sm rounded-3">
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
  const BANQUET_CSRF = @json(csrf_token());
  const BANQUET_LOGO = @json(asset('bill-logo.png'));
  const BANQUET_USER = @json(auth()->user()->name ?? 'Banquet Desk');

  let activeMenuBookingId = null;
  let activeBillBookingId = null;
  let activeCheckoutBookingId = null;

  const bEsc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
  const bInr = (n) => '₹ ' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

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

  function openBookHallModal(preselectHallId = null) {
    document.getElementById('book-hall-form').reset();
    document.getElementById('bk-date').value = @json(date('Y-m-d'));
    document.getElementById('bk-start-time').value = '10:00';
    document.getElementById('bk-hours').value = '4';
    document.getElementById('bk-gst-pct').value = @json($defaultGstBanquet);
    if (preselectHallId) {
      document.getElementById('bk-hall-id').value = String(preselectHallId);
      onHallSelectChange();
    } else {
      recalcHallBookingPreview();
    }
    document.getElementById('book-hall-modal').classList.remove('d-none');
  }

  function closeBookHallModal() {
    document.getElementById('book-hall-modal').classList.add('d-none');
  }

  // Subheader button compatibility
  window.openNewBanquetModal = function () { openBookHallModal(); };
  window.switchBanquetTab = function (tab) {
    const el = tab === 'venues'
      ? document.getElementById('banquet-venues-section')
      : document.getElementById('banquet-bookings-section');
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
  };

  function onHallSelectChange() {
    const sel = document.getElementById('bk-hall-id');
    const opt = sel.options[sel.selectedIndex];
    if (opt && opt.value) {
      document.getElementById('bk-capacity').value = opt.dataset.capacity || '';
      document.getElementById('bk-price').value = opt.dataset.price || '0';
    }
    recalcHallBookingPreview();
  }

  function recalcHallBookingPreview() {
    const price = Number(document.getElementById('bk-price').value || 0);
    const mode = document.getElementById('bk-gst-mode').value;
    const pct = Number(document.getElementById('bk-gst-pct').value || 0);
    let sub = 0, gst = 0, tot = 0;
    if (mode === 'including') {
      tot = price;
      sub = pct > 0 ? (tot / (1 + pct / 100)) : tot;
      gst = tot - sub;
    } else {
      sub = price;
      gst = sub * (pct / 100);
      tot = sub + gst;
    }
    document.getElementById('bk-prev-sub').textContent = bInr(sub);
    document.getElementById('bk-prev-gst').textContent = bInr(gst);
    document.getElementById('bk-prev-total').textContent = bInr(tot);
  }

  async function submitHallBooking(e) {
    e.preventDefault();
    const payload = {
      banquet_hall_id: document.getElementById('bk-hall-id').value,
      event_type: document.getElementById('bk-event-type').value.trim(),
      guest_name: document.getElementById('bk-guest-name').value.trim(),
      guest_phone: document.getElementById('bk-guest-phone').value.trim(),
      guest_capacity: document.getElementById('bk-capacity').value,
      company_name: document.getElementById('bk-company').value.trim(),
      gst_number: document.getElementById('bk-gst-no').value.trim(),
      guest_address: document.getElementById('bk-address').value.trim(),
      booking_date: document.getElementById('bk-date').value,
      start_time: document.getElementById('bk-start-time').value,
      duration_hours: document.getElementById('bk-hours').value,
      hall_price: document.getElementById('bk-price').value,
      gst_mode: document.getElementById('bk-gst-mode').value,
      gst_percentage: document.getElementById('bk-gst-pct').value,
      advance_amount: document.getElementById('bk-advance').value || 0,
      payment_mode: document.getElementById('bk-pay-mode').value,
      remarks: document.getElementById('bk-remarks').value.trim(),
    };

    try {
      const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
        body: JSON.stringify(payload),
      });
      const json = await res.json();
      if (!res.ok || !json.success) {
        const msg = json.message || (json.errors ? Object.values(json.errors).flat().join('\n') : 'Booking failed.');
        Swal.fire('Error', msg, 'error');
        return;
      }
      Swal.fire({ icon: 'success', title: json.message, timer: 1300, showConfirmButton: false })
        .then(() => window.location.reload());
    } catch (err) {
      Swal.fire('Error', 'Network error while booking hall.', 'error');
    }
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

  function closeMenuModal() {
    document.getElementById('menu-items-modal').classList.add('d-none');
  }

  function renderExistingMenuItems(b) {
    const items = Array.isArray(b.menu_items) ? b.menu_items : [];
    const wrap = document.getElementById('menu-existing-list');
    if (items.length === 0) {
      wrap.innerHTML = '<div class="p-3 text-center text-muted border rounded small">No menu items added yet.</div>';
      return;
    }
    wrap.innerHTML = `
      <table class="table table-bordered table-sm mb-0 align-middle" style="font-size:12px;">
        <thead class="table-light">
          <tr>
            <th>Item</th>
            <th class="text-center">Qty</th>
            <th class="text-end">Rate</th>
            <th class="text-end">GST</th>
            <th class="text-end">Total</th>
            <th class="text-center">Del</th>
          </tr>
        </thead>
        <tbody>
          ${items.map(it => `
            <tr>
              <td class="fw-semibold">${bEsc(it.item_name)}</td>
              <td class="text-center font-monospace">${it.quantity}</td>
              <td class="text-end font-monospace">${bInr(it.unit_price)}</td>
              <td class="text-end font-monospace">${Number(it.gst_percentage)}% (${bInr(it.gst_amount)})</td>
              <td class="text-end font-monospace fw-bold">${bInr(it.total_amount)}</td>
              <td class="text-center">
                <button type="button" onclick="deleteMenuItem(${b.id}, ${it.id})" class="btn btn-outline-danger btn-sm py-0 px-1.5"><i class="fa-solid fa-trash"></i></button>
              </td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    `;
  }

  function appendMenuDraftRow() {
    const container = document.getElementById('menu-draft-rows');
    const optionsHtml = '<option value="">-- Custom / Pick POS Item --</option>' +
      BANQUET_POS_ITEMS.map(p => `<option value="${p.id}" data-name="${bEsc(p.name)}" data-price="${p.price}">${bEsc(p.name)} (₹${p.price})</option>`).join('');

    const row = document.createElement('div');
    row.className = 'menu-draft-row row g-2 align-items-center p-2 rounded bg-light border mx-0';
    row.innerHTML = `
      <div class="col-12 col-sm-4">
        <select onchange="onPosItemPick(this)" class="form-select form-select-sm">${optionsHtml}</select>
      </div>
      <div class="col-6 col-sm-3">
        <input type="text" class="md-name form-control form-control-sm" placeholder="Item Name *" required>
        <input type="hidden" class="md-pos-id" value="">
      </div>
      <div class="col-3 col-sm-1">
        <input type="number" class="md-qty form-control form-control-sm font-monospace text-center" min="1" value="1" placeholder="Qty">
      </div>
      <div class="col-3 col-sm-2">
        <input type="number" class="md-price form-control form-control-sm font-monospace" min="0" step="0.01" placeholder="Rate ₹">
      </div>
      <div class="col-8 col-sm-1">
        <input type="number" class="md-gst form-control form-control-sm font-monospace text-center" min="0" max="100" step="0.01" value="5" title="GST %">
      </div>
      <div class="col-4 col-sm-1 text-end">
        <button type="button" onclick="this.closest('.menu-draft-row').remove()" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-xmark"></i></button>
      </div>
    `;
    container.appendChild(row);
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
      if (name && qty > 0) {
        items.push({ pos_item_id: posId ? Number(posId) : null, item_name: name, quantity: qty, unit_price: price, gst_percentage: gst });
      }
    });
    if (items.length === 0) {
      Swal.fire('Info', 'Please enter at least one menu item.', 'info');
      return;
    }

    try {
      const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${activeMenuBookingId}/menu-items`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
        body: JSON.stringify({ items }),
      });
      const json = await res.json();
      if (!res.ok || !json.success) {
        Swal.fire('Error', json.message || 'Failed to add menu items.', 'error');
        return;
      }
      Swal.fire({ icon: 'success', title: json.message, timer: 1100, showConfirmButton: false })
        .then(() => window.location.reload());
    } catch (err) {
      Swal.fire('Error', 'Network error while saving menu items.', 'error');
    }
  }

  async function deleteMenuItem(bookingId, menuItemId) {
    try {
      const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${bookingId}/menu-items/${menuItemId}`, {
        method: 'DELETE',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
      });
      const json = await res.json();
      if (res.ok && json.success) {
        BANQUET_BOOKINGS[bookingId] = json.data;
        renderExistingMenuItems(json.data);
      }
    } catch (err) {}
  }

  function openBillChoiceModal(bookingId) {
    activeBillBookingId = bookingId;
    const b = BANQUET_BOOKINGS[bookingId];
    if (!b) return;
    document.getElementById('bill-choice-sub').textContent = `${b.booking_number} • ${b.hall?.name || ''} • ${b.guest_name}`;
    document.getElementById('bill-choice-modal').classList.remove('d-none');
  }

  function closeBillChoiceModal() {
    document.getElementById('bill-choice-modal').classList.add('d-none');
  }

  function printBanquetBill(mode) {
    const b = BANQUET_BOOKINGS[activeBillBookingId];
    if (!b) return;
    closeBillChoiceModal();

    const menuItems = Array.isArray(b.menu_items) ? b.menu_items : [];
    const hallSub = Number(b.hall_subtotal || 0);
    const hallGst = Number(b.hall_gst_amount || 0);
    const hallTot = Number(b.hall_total || 0);
    const menuSub = menuItems.reduce((s, m) => s + Number(m.subtotal || 0), 0);
    const menuGst = menuItems.reduce((s, m) => s + Number(m.gst_amount || 0), 0);
    const menuTot = menuItems.reduce((s, m) => s + Number(m.total_amount || 0), 0);

    let billTitle = 'BANQUET TAX INVOICE (OVERALL)';
    let taxable = hallSub + menuSub;
    let totalGst = hallGst + menuGst;
    let grandTotal = hallTot + menuTot;
    let rowsHtml = '';

    const bDate = b.booking_date ? String(b.booking_date).slice(0, 10) : '-';

    if (mode === 'hall' || mode === 'overall') {
      rowsHtml += `
        <tr>
          <td>${bEsc(bDate)}</td>
          <td>
            <strong>Banquet Hall Rental: ${bEsc(b.hall?.name || 'Hall')}</strong>
            <div style="font-size:9.5px;color:#334155;">Capacity: ${b.guest_capacity} Pax | Duration: ${b.duration_hours} hrs (${bEsc(b.start_time || '')} - ${bEsc(b.end_time || '')}) | ${b.gst_mode === 'including' ? 'Incl.' : 'Excl.'} ${Number(b.gst_percentage)}% GST</div>
          </td>
          <td class="num">996339</td>
          <td class="num">${bInr(hallSub)}</td>
          <td class="num">${bInr(hallGst)}</td>
          <td class="num"><strong>${bInr(hallTot)}</strong></td>
        </tr>
      `;
    }

    if (mode === 'menu' || mode === 'overall') {
      menuItems.forEach(m => {
        rowsHtml += `
          <tr>
            <td>${bEsc(bDate)}</td>
            <td><strong>${bEsc(m.item_name)}</strong> (${m.quantity} &times; ${bInr(m.unit_price)} | GST ${Number(m.gst_percentage)}%)</td>
            <td class="num">996331</td>
            <td class="num">${bInr(m.subtotal)}</td>
            <td class="num">${bInr(m.gst_amount)}</td>
            <td class="num"><strong>${bInr(m.total_amount)}</strong></td>
          </tr>
        `;
      });
    }

    if (mode === 'hall') {
      billTitle = 'BANQUET HALL BILL';
      taxable = hallSub; totalGst = hallGst; grandTotal = hallTot;
    } else if (mode === 'menu') {
      billTitle = 'BANQUET MENU (FOOD) BILL';
      taxable = menuSub; totalGst = menuGst; grandTotal = menuTot;
      if (menuItems.length === 0) {
        rowsHtml = '<tr><td colspan="6" style="text-align:center;padding:18px;color:#64748b;">No menu food items added to this booking.</td></tr>';
      }
    }

    const cgst = totalGst / 2;
    const sgst = totalGst / 2;
    const paid = Number(b.paid_amount || 0);
    const due = mode === 'overall' ? Math.max(0, grandTotal - paid) : grandTotal;
    const invNo = b.invoice_number || b.booking_number;
    const invDate = new Date().toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });

    const renderPage = (tag) => `
      <div class="a4-wrap">
        <div class="a4-header">
          <div class="a4-logo-box"><img src="${BANQUET_LOGO}" alt="Logo"></div>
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
          <div class="t-center">${billTitle}</div>
          <div class="t-right">${tag}</div>
        </div>
        <div class="a4-meta-box">
          <table class="a4-meta-left">
            <tr><td class="lbl">Guest Name</td><td>: <strong>${bEsc(b.guest_name)}</strong></td></tr>
            <tr><td class="lbl">Company</td><td>: ${bEsc(b.company_name || '-')}</td></tr>
            <tr><td class="lbl">Address</td><td>: ${bEsc(b.guest_address || '-')}</td></tr>
            <tr><td class="lbl">Phone</td><td>: ${bEsc(b.guest_phone || '-')}</td></tr>
            <tr><td class="lbl">GST #</td><td>: ${bEsc(b.gst_number || '-')}</td></tr>
            <tr><td class="lbl">Place of supply</td><td>: WEST BENGAL - 19</td></tr>
          </table>
          <table class="a4-meta-right">
            <tr><td class="lbl">Hall Name</td><td>: <strong>${bEsc(b.hall?.name || '-')}</strong></td></tr>
            <tr><td class="lbl">Booking #</td><td>: <strong>${bEsc(b.booking_number)}</strong></td></tr>
            <tr><td class="lbl">Invoice #</td><td>: <strong>${bEsc(invNo)}</strong></td></tr>
            <tr><td class="lbl">Event Date</td><td>: ${bEsc(bDate)} (${b.duration_hours} hrs)</td></tr>
            <tr><td class="lbl">Capacity</td><td>: ${b.guest_capacity} Pax</td></tr>
            <tr><td class="lbl">Bill Date</td><td>: ${bEsc(invDate)}</td></tr>
          </table>
        </div>
        <div class="a4-ledger-box">
          <table class="a4-ledger">
            <thead>
              <tr>
                <th style="width:80px;">Date</th>
                <th>Description</th>
                <th class="num" style="width:65px;">HSN/SAC</th>
                <th class="num" style="width:82px;">Taxable</th>
                <th class="num" style="width:72px;">GST</th>
                <th class="num" style="width:88px;">Total</th>
              </tr>
            </thead>
            <tbody>${rowsHtml}</tbody>
          </table>
        </div>
        <div class="a4-summary-box">
          <div class="a4-sum-left">
            <div class="a4-settle">
              <strong>Payment &amp; Status:</strong><br>
              Status: ${bEsc(b.status)}<br>
              Payment Mode: ${bEsc(b.payment_mode || '-')}<br>
              ${mode === 'overall' ? `Paid / Advance: ${bInr(paid)} &nbsp;|&nbsp; Balance Due: <strong>${bInr(due)}</strong>` : ''}
            </div>
          </div>
          <div class="a4-sum-right">
            <table class="a4-tot-tbl">
              <tr><td>Taxable Amount</td><td class="num">${bInr(taxable)}</td></tr>
              <tr><td>CGST</td><td class="num">${bInr(cgst)}</td></tr>
              <tr><td>SGST</td><td class="num">${bInr(sgst)}</td></tr>
              <tr class="bold-row" style="border-top:1px solid #000;"><td>Total Bill Amount</td><td class="num">${bInr(grandTotal)}</td></tr>
              ${mode === 'overall' ? `
                <tr><td>Less: Paid / Advance</td><td class="num">- ${bInr(paid)}</td></tr>
                <tr class="bold-row" style="border-top:1px solid #000;"><td>Balance Due</td><td class="num">${bInr(due)}</td></tr>
              ` : ''}
            </table>
          </div>
        </div>
        <div class="a4-words"><strong>Amount in Words :</strong> ${bEsc(bNumToWords(grandTotal))}</div>
        <div class="a4-decl">
          <div>Prepared By: ${bEsc(BANQUET_USER)}</div>
          <div style="font-size:9px;margin-top:3px;">I AGREE THAT I AM RESPONSIBLE FOR THE FULL PAYMENT OF THIS INVOICE.</div>
        </div>
        <div class="a4-sign-row">
          <div><div>GUEST SIGNATURE</div><div style="font-size:9.5px;margin-top:4px;">Date: ${bEsc(invDate)}</div></div>
          <div style="font-weight:700;font-size:12px;">Thank you for celebrating with us.</div>
          <div>CASHIER / BANQUET SIGNATURE</div>
        </div>
      </div>
    `;

    const styles = `
      * { box-sizing: border-box; margin: 0; padding: 0; }
      @page { size: A4 portrait; margin: 0; }
      body { font-family: Arial, Helvetica, sans-serif; color: #000; background: #fff; font-size: 10.5px; line-height: 1.4; margin: 0; }
      .page-break { page-break-before: always; break-before: page; height: 0; }
      .a4-wrap { width: 100%; max-width: 794px; margin: 0 auto; padding: 10mm 12mm; color: #000; }
      .a4-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 6px; }
      .a4-logo-box, .a4-logo-spacer { width: 85px; flex-shrink: 0; }
      .a4-logo-box img { width: 76px; height: 76px; object-fit: contain; display: block; }
      .a4-hotel-info { flex: 1; text-align: center; font-size: 10.5px; line-height: 1.35; }
      .a4-hotel-info .h-name { font-size: 15px; font-weight: 700; }
      .a4-hotel-info .h-unit { font-weight: 700; }
      .a4-title-bar { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; font-size: 10.5px; font-weight: 700; }
      .a4-meta-box { display: flex; justify-content: space-between; gap: 16px; border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 6px 8px; }
      .a4-meta-left, .a4-meta-right { width: 49%; border-collapse: collapse; font-size: 10.5px; }
      .a4-meta-left td, .a4-meta-right td { padding: 1.5px 2px; vertical-align: top; }
      .a4-meta-left td.lbl, .a4-meta-right td.lbl { width: 105px; white-space: nowrap; }
      .a4-ledger-box { border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; min-height: 210px; }
      .a4-ledger { width: 100%; border-collapse: collapse; font-size: 10px; }
      .a4-ledger th { border-bottom: 1px solid #000; padding: 4px 5px; text-align: left; font-weight: 700; background: #f8fafc; }
      .a4-ledger td { padding: 4px 5px; vertical-align: top; border-bottom: 1px solid #e2e8f0; }
      .num { text-align: right; font-variant-numeric: tabular-nums; }
      .a4-summary-box { display: flex; justify-content: space-between; border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 6px 8px; gap: 16px; }
      .a4-sum-left { width: 52%; } .a4-sum-right { width: 46%; }
      .a4-tot-tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; }
      .a4-tot-tbl td { padding: 2px 4px; }
      .a4-tot-tbl tr.bold-row td { font-weight: 700; }
      .a4-words { border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 8px; font-size: 10.5px; }
      .a4-decl { padding: 6px 4px; font-size: 10px; }
      .a4-sign-row { display: flex; justify-content: space-between; align-items: flex-start; margin-top: 28px; padding: 0 4px; font-size: 10px; font-weight: 700; }
    `;

    const html = renderPage('ORIGINAL') + '<div class="page-break"></div>' + renderPage('DUPLICATE');
    const w = window.open('', '_blank', 'width=960,height=820');
    if (!w) return;
    w.document.open();
    w.document.write('<!DOCTYPE html><html><he' + 'ad><title>' + bEsc(billTitle) + ' - ' + bEsc(b.booking_number) + '</title><style>' + styles + '</style></he' + 'ad><bo' + 'dy>' + html + '</bo' + 'dy></html>');
    w.document.close();
  }

  function openCheckoutModal(bookingId) {
    activeCheckoutBookingId = bookingId;
    const b = BANQUET_BOOKINGS[bookingId];
    if (!b) return;
    const hallTot = Number(b.hall_total || 0);
    const menuTot = (Array.isArray(b.menu_items) ? b.menu_items : []).reduce((s, m) => s + Number(m.total_amount || 0), 0);
    const grand = hallTot + menuTot;
    const paid = Number(b.paid_amount || 0);
    const due = Math.max(0, grand - paid);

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

  function closeCheckoutModal() {
    document.getElementById('checkout-hall-modal').classList.add('d-none');
  }

  async function submitHallCheckout(e) {
    e.preventDefault();
    if (!activeCheckoutBookingId) return;
    const payload = {
      final_payment: document.getElementById('co-final-pay').value || 0,
      payment_mode: document.getElementById('co-pay-mode').value,
      remarks: document.getElementById('co-remarks').value.trim(),
    };

    try {
      const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${activeCheckoutBookingId}/checkout`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
        body: JSON.stringify(payload),
      });
      const json = await res.json();
      if (!res.ok || !json.success) {
        Swal.fire('Error', json.message || 'Checkout failed.', 'error');
        return;
      }
      Swal.fire({ icon: 'success', title: json.message, timer: 1300, showConfirmButton: false })
        .then(() => window.location.reload());
    } catch (err) {
      Swal.fire('Error', 'Network error during checkout.', 'error');
    }
  }
</script>
@endpush
@endsection
