@extends('frontoffice.layouts.app')

@section('title', 'Guest Arrivals & Reservations - Hotel Sagar Sonnet CRM / PMS')


@section('content')
@php
  $serializedGuests = $guests->map(function($g) {
    $hasSettled = ($g->settlements && $g->settlements->where('status', 'Settled')->isNotEmpty())
        || ($g->settlements && $g->settlements->isNotEmpty() && (float)$g->balance <= 0.01)
        || ($g->payments && $g->payments->where('payment_type', 'Settlement')->isNotEmpty())
        || strtolower($g->status ?? '') === 'settlement done'
        || ((float)$g->balance <= 0.01 && (float)$g->payable_amount > 0 && ((float)$g->advance_amount > 0 || ($g->payments && $g->payments->isNotEmpty())));
    $currentStatus = ($hasSettled && $g->status !== 'Checked Out') ? 'Settlement Done' : ($g->status ?: 'Confirmed');
    $isLocked = $hasSettled || in_array($currentStatus, ['Settlement Done', 'Checked Out']);

    // Assemble all associated bookings for this reservation dossier
    $allBookings = collect([$g])->concat($g->additionalBookings ?? collect());

    // Group rooms and their registered occupants room-wise
    $roomsMap = [];
    foreach ($allBookings as $b) {
        $r = $b->room;
        $rKey = $r ? $r->id : ('unassigned_' . $b->id);

        if (!isset($roomsMap[$rKey])) {
            $rawRoom = $r?->room_number ?? null;
            $cleanRoomNum = $rawRoom ? preg_replace('/^r[-_\s]?/i', '', trim($rawRoom)) : null;
            $catName = $r?->categoryRelation?->name ?? ($b->categoryRelation?->name ?? ($r?->category ?? 'DELUXE'));
            $roomsMap[$rKey] = [
                'room_id' => $r?->id,
                'room_number' => $cleanRoomNum ? ('R' . $cleanRoomNum) : 'Unassigned',
                'raw_number' => $rawRoom ?: 'Unassigned',
                'floor' => (string)($r?->floorRelation?->floor ?? ($r?->floor ?? '1')),
                'category' => strtoupper($catName),
                'category_id' => $r?->category_id ?? $b->category_id,
                'bedding' => $r?->beddingConfigRelation?->name ?? 'Standard',
                'rate' => (float)($b->room_rate > 0 ? $b->room_rate : ($r?->rate ?? 0)),
                'occupants' => [],
            ];
        }

        $occGuest = $b->guest;
        $gName = ($occGuest?->title?->name ? $occGuest->title->name . ' ' : '') . ($occGuest?->guest_name ?? 'Guest');
        $roomsMap[$rKey]['occupants'][] = [
            'booking_id' => $b->id,
            'guest_id' => $occGuest?->id,
            'is_primary' => ($b->id === $g->id),
            'name' => $gName,
            'mobile' => $occGuest?->mobile ?: 'N/A',
            'email' => $occGuest?->email ?: 'N/A',
            'city' => $occGuest?->city ?: 'N/A',
            'id_card_type' => $occGuest?->idCardType?->name ?? 'ID Proof',
            'id_card_number' => $occGuest?->id_card_number ?: 'N/A',
            'status' => $b->status ?: 'Confirmed',
        ];
    }

    $roomsList = array_values($roomsMap);
    $quotaSummary = $g->getRoomQuotaSummary();
    $totalGuestsCount = max($allBookings->count(), $quotaSummary['requested_guests']);
    $extraGuestsCount = max(0, $totalGuestsCount - 1);

    return [
      'id' => $g->id,
      'guest_id' => $g->guest_id,
      'reserve_id' => $g->reserve_id ?: ('RES-' . $g->id),
      'folio_number' => $g->folio_number ?: ('FOL-' . ($g->room?->room_number ?? '100') . '-' . $g->id),
      'guest_name' => ($g->guest?->title?->name ? $g->guest->title->name . ' ' : '') . ($g->guest?->guest_name ?? 'Guest'),
      'raw_name' => $g->guest?->guest_name ?? '',
      'title' => $g->guest?->title?->name ?? '',
      'mobile' => $g->guest?->mobile ?: 'N/A',
      'email' => $g->guest?->email ?: 'N/A',
      'city' => $g->guest?->city ?: 'N/A',
      'guest_address' => $g->guest?->guest_address ?: 'N/A',
      'nationality' => $g->guest?->nationality?->name ?? 'Indian',
      'id_card_type' => $g->guest?->idCardType?->name ?? 'N/A',
      'id_card_number' => $g->guest?->id_card_number ?: 'N/A',
      'registration_type' => $g->registrationType?->name ?? 'Regular',
      'reservation_mode' => $g->reservationMode?->name ?? 'Front Desk',
      'has_privilege_card' => (bool)$g->guest?->has_privilege_card,
      'privilege_card_no' => $g->guest?->privilege_card_no ?: 'N/A',
      'plan_id' => $g->plan_id,
      'plan_name' => $g->plan_name ?: ($g->plan?->plan_name ?: 'Room Only (EP)'),
      'plan_code' => $g->plan?->plan_code ?: '',
      'plan_price' => (float)($g->plan_price ?? ($g->plan?->price ?? 0)),
      'plan_original_price' => (float)($g->plan_original_price ?? ($g->plan?->price ?? 0)),
      'plan_discount_amount' => (float)($g->plan_discount_amount ?? 0),
      'room_rate' => (float)($g->room_rate ?: ($g->room?->rate ?: 0)),
      'cgst_percentage' => 2.5,
      'sgst_percentage' => 2.5,
      'cgst_amount' => round((float)($g->gst_amount ?? 0) / 2, 2),
      'sgst_amount' => round((float)($g->gst_amount ?? 0) / 2, 2),
      'total_guests_count' => $totalGuestsCount,
      'total_children_count' => (int)($g->requested_children ?? 0),
      'extra_guests_count' => $extraGuestsCount,
      'quota' => $quotaSummary,
      'rooms' => $roomsList,
      'reserve_date' => $g->reserve_date ? $g->reserve_date->format('d M Y') : date('d M Y'),
      'reserve_date_iso' => $g->reserve_date ? $g->reserve_date->format('Y-m-d') : date('Y-m-d'),
      'reserve_time' => $g->reserve_time ? date('h:i A', strtotime($g->reserve_time)) : '12:00 PM',
      'reserve_time_24' => $g->reserve_time ? date('H:i', strtotime($g->reserve_time)) : '12:00',
      'checkout_date' => $g->checkout_date ? $g->checkout_date->format('d M Y') : date('d M Y', strtotime('+1 day')),
      'checkout_date_iso' => $g->checkout_date ? $g->checkout_date->format('Y-m-d') : date('Y-m-d', strtotime('+1 day')),
      'checkout_time' => $g->checkout_time ? date('h:i A', strtotime($g->checkout_time)) : '11:00 AM',
      'checkout_time_24' => $g->checkout_time ? date('H:i', strtotime($g->checkout_time)) : '11:00',
      'total_nights' => (int)($g->total_nights ?: 1),
      'total_amount' => (float)$g->total_amount,
      'discount_percentage' => (float)$g->discount_percentage,
      'discount_amount' => (float)$g->discount_amount,
      'gst_type' => $g->gst_type ?: 'exclusive',
      'gst_percentage' => (float)($g->gst_percentage > 0 ? $g->gst_percentage : 5.0),
      'gst_amount' => (float)$g->gst_amount,
      'payable_amount' => (float)$g->payable_amount,
      'advance_amount' => (float)$g->advance_amount,
      'balance' => (float)$g->balance,
      'payment_mode' => $g->paymentMode?->name ?? 'Cash / Direct',
      'payment_remarks' => $g->payment_remarks ?: 'None',
      'status' => $currentStatus,
      'is_locked' => $isLocked,
      'has_settled' => $hasSettled,
      'has_gst' => (bool)($g->has_gst ?: ($g->guest?->has_gst ?? false)),
      'company_name' => $g->company_name ?: ($g->guest?->company_name ?? ''),
      'company_gst' => $g->company_gst ?: ($g->guest?->company_gst ?? ''),
      'company_address' => $g->company_address ?: ($g->guest?->company_address ?? ''),
      'company' => $g->company ? [
        'name' => $g->company->name,
        'gstin' => $g->company->gstin ?: 'N/A',
        'address' => $g->company->address ?: 'N/A',
        'phone' => $g->company->phone ?: 'N/A',
        'discount_type' => $g->company->discount_type,
        'discount_value' => (float)$g->company->discount_value,
      ] : ($g->new_company_name ? [
        'name' => $g->new_company_name,
        'gstin' => $g->new_company_gstin ?: 'N/A',
        'address' => $g->new_company_address ?: 'N/A',
        'phone' => $g->new_company_phone ?: 'N/A',
        'discount_type' => 'percentage',
        'discount_value' => 0,
      ] : (($g->has_gst || !empty($g->company_name) || !empty($g->company_gst) || ($g->guest && ($g->guest->has_gst || !empty($g->guest->company_name) || !empty($g->guest->company_gst)))) ? [
        'name' => $g->company_name ?: ($g->guest?->company_name ?: 'Registered Business / GST'),
        'gstin' => $g->company_gst ?: ($g->guest?->company_gst ?: 'N/A'),
        'address' => $g->company_address ?: ($g->guest?->company_address ?: 'N/A'),
        'phone' => $g->guest?->mobile ?: 'N/A',
        'discount_type' => 'percentage',
        'discount_value' => 0,
      ] : null)),
    ];
  })->values();
@endphp

<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 d-flex flex-column gap-3 pms-page-container">
    
    <!-- Clean Header (Pill ribbon removed as requested) -->
    <div class="arrivals-header-card">
      <div class="d-flex justify-content-between align-items-center flex-wrap pms-gap-3">
        <div>
          <h2 class="m-0 pms-text-lg fw-bold pms-text-slate-800 d-flex align-items-center pms-gap-2-5 flex-wrap">
            <i class="fa-solid fa-plane-arrival pms-text-indigo-600"></i> 
            Guest Arrivals &amp; Advance Bookings
            @if(!empty($selectedDate) && $selectedDate !== 'all')
              <span class="pms-text-11px fw-bold pms-bg-indigo-100 pms-text-indigo-800 border pms-border-indigo-200 pms-px-2-5 pms-py-0-5 rounded-pill d-inline-flex align-items-center pms-gap-1-5">
                <i class="fa-regular fa-calendar-check"></i> {{ \Carbon\Carbon::parse($selectedDate)->format('D, d M Y') }}
              </span>
            @else
              <span class="pms-text-11px fw-bold pms-bg-slate-100 pms-text-slate-600 border pms-border-slate-200 pms-px-2-5 pms-py-0-5 rounded-pill d-inline-flex align-items-center pms-gap-1-5">
                <i class="fa-solid fa-users-viewfinder"></i> Confirmed &amp; Upcoming Arrivals
              </span>
            @endif
          </h2>
          <div class="pms-text-xs pms-text-slate-500 pms-mt-0-5">
            @if(!empty($selectedDate) && $selectedDate !== 'all')
              Showing guests arriving on <strong>{{ \Carbon\Carbon::parse($selectedDate)->format('l, d F Y') }}</strong>.
            @else
              Confirmed bookings awaiting check-in &amp; upcoming guest arrivals arranged chronologically with indexing, search, status filter, and live reservation dossiers.
            @endif
          </div>
        </div>

        <!-- Add Arrival Quick Action Button -->
        <div class="d-flex align-items-center pms-gap-2-5">
          <a href="{{ route('frontoffice.arrivals.create') }}"
             class="btn-ui-primary px-3 pms-py-2-5 pms-text-xs fw-bolder rounded-3 shadow d-inline-flex align-items-center gap-2 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-cursor-pointer pms-active-scale-98 pms-transition-all text-decoration-none">
            <i class="fa-solid fa-plus pms-text-amber-300 pms-text-sm"></i> 
            <span>Add Arrival</span>
          </a>
        </div>
      </div>
    </div>

    <!-- Toolbar: Search Filter & Status Dropdown Filter -->
    <div class="arrivals-toolbar">
      <div class="d-flex pms-gap-3 align-items-center pms-flex-1 flex-wrap">
        <!-- Search Box -->
        <div class="search-box-wrap">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="text" id="guest-search-input" placeholder="Search by Guest Name, Phone, Room, Reserve ID, Folio..." oninput="onSearchOrFilterChange()">
        </div>

        <!-- Date Choose Filter -->
        <div class="d-inline-flex align-items-center pms-gap-1-5">
          <label for="arrival-date-filter" class="pms-text-11px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider text-nowrap">
            <i class="fa-regular fa-calendar-days pms-text-indigo-600"></i> Arrival Date:
          </label>
          <div class="d-inline-flex align-items-center pms-gap-1-5">
            <input type="date" 
                   id="arrival-date-filter" 
                   class="pms-filter-date" 
                   value="{{ $selectedDate !== 'all' ? ($selectedDate ?? $today) : '' }}" 
                   onchange="onArrivalDateFilterChanged(this.value)"
                   title="Choose date to see guests arriving on that date">
            @if($selectedDate !== 'all')
              <button type="button" 
                      class="btn-ui-secondary pms-px-2-5 pms-py-1-5 pms-text-11px pms-h-38px rounded-2 border pms-border-indigo-200 pms-bg-indigo-50 pms-text-indigo-700 fw-bold d-inline-flex align-items-center gap-1 pms-cursor-pointer" 
                      onclick="clearArrivalDateFilter()" 
                      title="View all upcoming arrivals">
                <i class="fa-solid fa-list"></i> All Arrivals
              </button>
            @else
              <button type="button" 
                      class="btn-ui-secondary pms-px-2-5 pms-py-1-5 pms-text-11px pms-h-38px rounded-2 border pms-border-emerald-200 pms-bg-emerald-50 pms-text-emerald-700 fw-bold d-inline-flex align-items-center gap-1 pms-cursor-pointer" 
                      onclick="goToTodayArrivals()" 
                      title="Jump back to Today's Arrivals">
                <i class="fa-regular fa-calendar-check"></i> Today's Arrivals
              </button>
            @endif
          </div>
        </div>

        <!-- Single Status Filter Dropdown -->
        <div class="d-inline-flex align-items-center pms-gap-1-5">
          <label for="status-filter-select" class="pms-text-11px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider text-nowrap">
            <i class="fa-solid fa-filter pms-text-indigo-600"></i> Status:
          </label>
          <select id="status-filter-select" class="pms-filter-select" onchange="onSearchOrFilterChange()">
            <option value="all">All Statuses</option>
            <option value="Confirmed">Confirm</option>
            <option value="Arrived">Arrived</option>
            <option value="No Show">No Show</option>
            <option value="Cancelled">Cancel</option>
          </select>
        </div>

        <!-- Reset Button -->
        <button type="button" class="btn-ui-secondary pms-px-3-5 py-2 rounded-2 border pms-border-slate-300 bg-white pms-text-11px fw-bold pms-text-slate-600 d-inline-flex align-items-center pms-gap-1-5 pms-hover-bg-slate-50" onclick="resetFilters()">
          <i class="fa-solid fa-rotate-left"></i> Reset
        </button>

        <!-- Export Excel Button (Filter-wise) -->
        <button type="button"
                class="btn-ui-secondary pms-px-3-5 py-2 rounded-2 border pms-border-emerald-300 pms-bg-emerald-50 pms-hover-bg-emerald-100 pms-text-11px fw-bold pms-text-emerald-700 d-inline-flex align-items-center pms-gap-1-5 pms-cursor-pointer pms-transition-all"
                onclick="exportArrivalsExcel()"
                title="Export filtered arrivals list to Excel">
          <i class="fa-solid fa-file-excel pms-text-emerald-600"></i> Export Excel
        </button>
      </div>

      <!-- Page Size Selector -->
      <div class="d-flex pms-gap-3 align-items-center">
        <div class="pms-per-page-wrap">
          <span>Show</span>
          <select class="pms-per-page-select" id="per-page-select" onchange="changePageSize(this.value)">
            <option value="10" selected>10</option>
            <option value="25">25</option>
            <option value="50">50</option>
            <option value="all">All</option>
          </select>
          <span>entries</span>
        </div>
      </div>
    </div>

    <!-- Main Guests Arrivals Table with SL Indexing -->
    <div class="pms-page-content">
      <style>
        #arrivals-guest-table {
          width: 100%;
          border-collapse: collapse;
        }
        #arrivals-guest-table th,
        #arrivals-guest-table td {
          border: 1px solid #cbd5e1 !important;
          padding: 8px 10px !important;
          vertical-align: middle !important;
        }
        #arrivals-guest-table thead th {
          background: #f8fafc;
        }
        #arrivals-guest-table tbody tr:hover td {
          background: #f8fafc;
        }
      </style>
      <div class="pms-table-box rounded-3 shadow-sm bg-white border pms-border-slate-300 overflow-x-auto">
        <table class="pms-table" id="arrivals-guest-table">
          <thead>
            <tr>
              <th class="pms-w-11 text-center">SL</th>
              <th class="pms-min-w-140px">Allotted Room</th>
              <th class="pms-min-w-145px text-nowrap">Booking Ref</th>
              <th class="pms-min-w-175px">Guest Details</th>
              <th class="pms-min-w-140px">Stay Dates</th>
              {{-- <th class="pms-min-w-90px text-end">Total Gross</th>
              <th class="pms-min-w-90px text-end">Advance</th>
              <th class="pms-min-w-90px text-end">Balance</th> --}}
              <th class="pms-min-w-105px text-center">Status</th>
              <th class="pms-w-70px text-center">Action</th>
            </tr>
          </thead>
          <tbody id="arrivals-guest-tbody">
            <!-- Rendered dynamically by renderTable() with SL Indexing & Pagination -->
          </tbody>
        </table>

        <!-- Table Pagination Footer -->
        <div class="pms-table-pagination d-flex justify-content-between align-items-center pms-py-3 pms-px-4-5 border-top pms-border-slate-200 bg-white flex-wrap pms-gap-2-5">
          <div class="pms-pagination-info pms-text-xs fw-semibold pms-text-slate-500" id="pagination-info">
            Showing 0 to 0 of 0 records
          </div>
          <div class="pms-page-nav" id="pagination-nav"></div>
        </div>
      </div>
    </div>

  </div>
</main>

<!-- Bottom Summary Bar -->
<footer class="bg-white border-top pms-border-slate-200 px-3 pms-sm-px-6 pms-py-2-5 d-flex flex-wrap align-items-center justify-content-between pms-gap-3 shadow-sm pms-z-30 flex-shrink-0 pms-bottom-bar">
  <div class="pms-text-11px fw-bold pms-text-slate-500 d-flex align-items-center pms-gap-3-5 flex-wrap">
    <span><i class="fa-solid fa-plane-arrival pms-text-indigo-600"></i> Total Arrivals: <strong id="footer-total" class="pms-text-slate-800">{{ $stats['total'] ?? count($guests) }}</strong></span>
    <span class="pms-text-slate-300">•</span>
    <span><i class="fa-solid fa-circle-check pms-text-indigo-700"></i> Confirmed: <strong id="footer-confirmed" class="pms-text-slate-800">{{ $stats['confirmed'] ?? 0 }}</strong></span>
    <span class="pms-text-slate-300">•</span>
    <span><i class="fa-solid fa-bell-concierge pms-text-emerald-600"></i> Arrived: <strong id="footer-arrived" class="pms-text-slate-800">{{ $stats['arrived'] ?? 0 }}</strong></span>
    <span class="pms-text-slate-300">•</span>
    <span><i class="fa-solid fa-user-clock pms-text-amber-500"></i> No Show: <strong id="footer-no-show" class="pms-text-slate-800">{{ $stats['no_show'] ?? 0 }}</strong></span>
    <span class="pms-text-slate-300">•</span>
    <span><i class="fa-solid fa-ban pms-text-rose-500"></i> Cancelled: <strong id="footer-cancelled" class="pms-text-slate-800">{{ $stats['cancelled'] ?? 0 }}</strong></span>
  </div>
</footer>

<!-- ========================================== -->
<!-- UNIFORM GUEST & RESERVATION DETAILS MODAL  -->
<!-- ========================================== -->
<div class="modal-backdrop" id="guest-details-modal">
  <div class="modal-window pms-max-w-4xl w-100 pms-max-h-92vh d-flex flex-column rounded-4 overflow-hidden shadow-lg border pms-border-slate-200">
    
    <!-- Modal Header -->
    <div class="modal-top pms-bg-gradient-to-r pms-from-indigo-600 pms-to-indigo-800 text-white pms-px-5 pms-py-3-5 d-flex justify-content-between align-items-center border-bottom pms-border-indigo-500-30">
      <div class="d-flex align-items-center pms-gap-3">
        <div class="pms-w-9 pms-h-9 rounded-3 pms-bg-white-20 d-flex align-items-center justify-content-center pms-text-base text-white flex-shrink-0">
          <i class="fa-solid fa-plane-arrival"></i>
        </div>
        <div>
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <h3 id="mdl-guest-name" class="m-0 pms-text-base fw-bold text-white">Guest Profile &amp; Arrival Dossier</h3>
            <span id="mdl-status-badge" class="status-badge bg-white pms-text-indigo-700 fw-bold shadow-sm">Confirmed</span>
          </div>
          <div class="pms-text-11px pms-text-indigo-100 font-monospace pms-mt-0-5">
            Reserve Ref: <span id="mdl-reserve-id" class="fw-bold">-</span> &nbsp;|&nbsp; Folio: <span id="mdl-folio-number" class="fw-bold">-</span>
          </div>
        </div>
      </div>
      <button type="button" class="modal-close pms-bg-white-20 pms-hover-bg-white-30 text-white pms-w-8 pms-h-8 rounded-pill pms-text-lg pms-cursor-pointer d-flex align-items-center justify-content-center pms-transition pms-border-none" onclick="closeModal('guest-details-modal')">&times;</button>
    </div>

    <!-- Modal Body Area -->
    <div class="modal-content-area pms-p-5 pms-bg-slate-50 overflow-y-auto pms-max-h-calc-92vh-130px" id="arrival-modal-body">
      
      <!-- Top Highlight Banner -->
      <div class="dossier-highlight-box pms-bg-gradient-to-r pms-from-slate-50 pms-to-slate-100 border pms-border-slate-200 rounded-3 pms-p-3-5 mb-3 d-flex justify-content-between align-items-center flex-wrap pms-gap-3">
        <div class="d-flex align-items-center pms-gap-3">
          <div class="pms-w-11 pms-h-11 rounded-3 pms-bg-indigo-100 pms-text-indigo-700 d-flex align-items-center justify-content-center pms-text-xl flex-shrink-0">
            <i class="fa-solid fa-door-open"></i>
          </div>
          <div>
            <div class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Allotted Room(s) &amp; Category</div>
            <div class="pms-text-sm fw-bolder pms-text-slate-900 pms-mt-0-5" id="mdl-highlight-rooms">
              -
            </div>
          </div>
        </div>

        <div class="d-flex gap-2 align-items-center flex-wrap">
          <span class="pms-text-xs fw-bold bg-white border pms-border-slate-300 pms-px-2-5 py-1 rounded-1 pms-text-slate-700 d-inline-flex align-items-center pms-gap-1-5 shadow-sm">
            <i class="fa-solid fa-users pms-text-indigo-600"></i> <span id="mdl-total-guests">1 Person</span>
          </span>
          <span class="pms-text-xs fw-bold pms-bg-orange-50 border pms-border-orange-200 pms-px-2-5 py-1 rounded-1 pms-text-orange-800 d-inline-flex align-items-center pms-gap-1-5 shadow-sm">
            <i class="fa-solid fa-utensils pms-text-orange-600"></i> <span id="mdl-plan-name">Room Only (EP)</span>
          </span>
          <span class="pms-text-xs fw-bold pms-bg-indigo-50 border pms-border-indigo-200 pms-px-2-5 py-1 rounded-1 pms-text-indigo-800 d-inline-flex align-items-center pms-gap-1-5 shadow-sm">
            <i class="fa-solid fa-moon pms-text-indigo-600"></i> <span id="mdl-total-nights">1</span> Night(s) Stay
          </span>
          <span class="pms-text-xs fw-bold pms-bg-emerald-50 border pms-border-emerald-200 pms-px-2-5 py-1 rounded-1 pms-text-emerald-800 d-inline-flex align-items-center pms-gap-1-5 shadow-sm">
            <i class="fa-solid fa-headset pms-text-emerald-600"></i> <span id="mdl-reservation-mode">Front Desk</span>
          </span>
        </div>
      </div>

      <!-- 2-Column Uniform Dossier Grid -->
      <div class="dossier-grid">
        
        <!-- CARD 1: Primary Guest Profile Information -->
        <div class="dossier-card">
          <div class="dossier-card-title">
            <i class="fa-solid fa-user-check"></i> Primary Guest Profile Details
          </div>

          <div class="dossier-field-row">
            <span class="dossier-label">Full Name</span>
            <span class="dossier-val" id="mdl-card-name">-</span>
          </div>

          <div class="dossier-field-row">
            <span class="dossier-label">Registration Type</span>
            <span class="dossier-val pms-text-indigo-700 fw-bold" id="mdl-card-regtype">-</span>
          </div>

          <div class="dossier-field-row">
            <span class="dossier-label">Mobile Number</span>
            <span class="dossier-val mono" id="mdl-card-phone">-</span>
          </div>

          <div class="dossier-field-row">
            <span class="dossier-label">Email Address</span>
            <span class="dossier-val" id="mdl-card-email">-</span>
          </div>

          <div class="dossier-field-row">
            <span class="dossier-label">City / Location</span>
            <span class="dossier-val" id="mdl-card-city">-</span>
          </div>

          <div class="dossier-field-row">
            <span class="dossier-label">Full Address</span>
            <span class="dossier-val pms-max-w-220px text-wrap" id="mdl-card-address">-</span>
          </div>

          <div class="dossier-field-row">
            <span class="dossier-label">Nationality</span>
            <span class="dossier-val" id="mdl-card-nationality">-</span>
          </div>

          <div class="dossier-field-row">
            <span class="dossier-label">Identity Proof</span>
            <span class="dossier-val" id="mdl-card-idproof">-</span>
          </div>

          <div class="dossier-field-row d-none" id="mdl-card-privilege-row">
            <span class="dossier-label">Privilege / VIP Card</span>
            <span class="dossier-val mono pms-text-amber-700 fw-bold" id="mdl-card-privilege">-</span>
          </div>
        </div>

        <!-- CARD 2: Stay Schedule & Corporate Account -->
        <div class="dossier-card">
          <div class="dossier-card-title d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
              <i class="fa-solid fa-calendar-days"></i> Stay &amp; Corporate Details
            </div>
            <button type="button" 
                    id="mdl-btn-extend-stay" 
                    onclick="if(currentActiveGuest) openExtendStayModal(currentActiveGuest.id)" 
                    class="border pms-border-indigo-200 pms-bg-indigo-50 pms-text-indigo-700 pms-text-10px fw-bold px-2 pms-py-0-5 rounded-1 pms-cursor-pointer d-inline-flex align-items-center gap-1 pms-hover-bg-indigo-100 pms-transition" 
                    title="Extend Stay Duration (Live Room Availability Check)">
              <i class="fa-solid fa-calendar-plus"></i> Extend Stay
            </button>
          </div>

          <div class="dossier-field-row">
            <span class="dossier-label">Check-In (Arrival)</span>
            <span class="dossier-val mono pms-text-indigo-600 fw-bold" id="mdl-card-checkin">-</span>
          </div>

          <div class="dossier-field-row">
            <span class="dossier-label">Check-Out (Departure)</span>
            <span class="dossier-val mono pms-text-emerald-600 fw-bold" id="mdl-card-checkout">-</span>
          </div>

          <div class="dossier-field-row">
            <span class="dossier-label">Duration of Stay</span>
            <span class="dossier-val" id="mdl-card-duration">-</span>
          </div>

          <div class="dossier-field-row">
            <span class="dossier-label">Reservation Mode</span>
            <span class="dossier-val" id="mdl-card-resmode">-</span>
          </div>

          <div class="dossier-field-row">
            <span class="dossier-label">Meal Plan</span>
            <span class="dossier-val pms-text-orange-700 fw-bold" id="mdl-card-mealplan">-</span>
          </div>

          <!-- Corporate Account Block -->
          <div id="mdl-corporate-card-section" class="pms-mt-2-5 pms-p-2-5 rounded-2 pms-bg-indigo-50-50 border pms-border-indigo-100 d-none">
            <div class="pms-text-10px fw-bold pms-text-indigo-800 text-uppercase pms-mb-1-5 d-flex align-items-center pms-gap-1-5">
              <i class="fa-solid fa-building"></i> Corporate Account
            </div>
            <div class="dossier-field-row py-1">
              <span class="dossier-label">Company Name</span>
              <span class="dossier-val pms-text-indigo-700 fw-bold" id="mdl-company-name">-</span>
            </div>
            <div class="dossier-field-row py-1">
              <span class="dossier-label">Company GSTIN</span>
              <span class="dossier-val mono" id="mdl-company-gstin">-</span>
            </div>
            <div class="dossier-field-row py-1">
              <span class="dossier-label">Corporate Discount</span>
              <span class="dossier-val pms-text-emerald-600 fw-bold" id="mdl-company-discount">-</span>
            </div>
          </div>
        </div>

      </div>

      <!-- CARD 2.5: Pricing & Billing Breakdown with SGST 2.5% + CGST 2.5% -->
      <div class="dossier-card mb-3">
        <div class="dossier-card-title d-flex justify-content-between align-items-center">
          <div class="d-flex align-items-center gap-2">
            <i class="fa-solid fa-file-invoice-dollar pms-text-indigo-600"></i> Pricing &amp; Billing Breakdown
          </div>
          <span class="pms-text-10px fw-bold pms-bg-indigo-50 border pms-border-indigo-200 pms-text-indigo-700 px-2 pms-py-0-5 rounded-1">
            SGST 2.5% + CGST 2.5% (5% GST)
          </span>
        </div>

        <!-- 4-Stat Metric Summary Cards with Distinct Colors -->
        <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-4 pms-gap-2-5 pms-mb-3">
          <div class="pms-bg-sky-50 border pms-border-sky-200 rounded-3 pms-p-2-5 text-center shadow-sm">
            <div class="pms-text-10px fw-bold pms-text-sky-700 text-uppercase pms-tracking-wider">Per-Night Rent</div>
            <div class="pms-text-sm fw-bolder pms-text-sky-900 font-monospace pms-mt-0-5" id="mdl-stat-room-rate">₹ 0.00</div>
          </div>
          <div class="pms-bg-indigo-50 border pms-border-indigo-200 rounded-3 pms-p-2-5 text-center shadow-sm">
            <div class="pms-text-10px fw-bold pms-text-indigo-700 text-uppercase pms-tracking-wider">Gross Total</div>
            <div class="pms-text-sm fw-bolder pms-text-indigo-900 font-monospace pms-mt-0-5" id="mdl-stat-gross">₹ 0.00</div>
          </div>
          <div class="pms-bg-emerald-50 border pms-border-emerald-200 rounded-3 pms-p-2-5 text-center shadow-sm">
            <div class="pms-text-10px fw-bold pms-text-emerald-700 text-uppercase pms-tracking-wider">Advance Paid</div>
            <div class="pms-text-sm fw-bolder pms-text-emerald-900 font-monospace pms-mt-0-5" id="mdl-stat-advance">₹ 0.00</div>
          </div>
          <div class="pms-bg-rose-50 border pms-border-rose-200 rounded-3 pms-p-2-5 text-center shadow-sm">
            <div class="pms-text-10px fw-bold pms-text-rose-700 text-uppercase pms-tracking-wider">Balance Due</div>
            <div class="pms-text-sm fw-bolder pms-text-rose-900 font-monospace pms-mt-0-5" id="mdl-stat-balance">₹ 0.00</div>
          </div>
        </div>

        <!-- Line items -->
        <div class="pms-space-y-1-5 pms-text-xs pms-text-slate-700 pt-1">
          <div class="dossier-field-row py-1">
            <span class="dossier-label">Room Tariff (<span id="mdl-bill-nights">1</span> Night(s))</span>
            <span class="dossier-val font-monospace" id="mdl-bill-room-tariff">₹ 0.00</span>
          </div>
          <div class="dossier-field-row py-1">
            <span class="dossier-label">Meal Plan (<span id="mdl-bill-meal-name">Room Only (EP)</span>)</span>
            <span class="dossier-val font-monospace pms-text-orange-700 fw-bold" id="mdl-bill-meal-amount">₹ 0.00</span>
          </div>
          <div class="dossier-field-row py-1 d-none" id="mdl-bill-discount-row">
            <span class="dossier-label pms-text-emerald-700">Less Discount</span>
            <span class="dossier-val font-monospace pms-text-emerald-700 fw-bold" id="mdl-bill-discount">- ₹ 0.00</span>
          </div>
          <div class="dossier-field-row py-1">
            <span class="dossier-label pms-text-indigo-800">CGST (2.5%)</span>
            <span class="dossier-val font-monospace pms-text-indigo-700 fw-bold" id="mdl-bill-cgst">+ ₹ 0.00</span>
          </div>
          <div class="dossier-field-row py-1">
            <span class="dossier-label pms-text-indigo-800">SGST (2.5%)</span>
            <span class="dossier-val font-monospace pms-text-indigo-700 fw-bold" id="mdl-bill-sgst">+ ₹ 0.00</span>
          </div>
          <div class="dossier-field-row pms-py-1-5 border-top pms-border-slate-200 fw-bolder pms-text-slate-900">
            <span>Grand Total Net Payable</span>
            <span class="font-monospace pms-text-indigo-700 pms-text-sm" id="mdl-bill-payable">₹ 0.00</span>
          </div>
          <div class="dossier-field-row py-1 fw-bold pms-text-emerald-700">
            <span>Less Advance Deposit Paid</span>
            <span class="font-monospace" id="mdl-bill-advance">- ₹ 0.00</span>
          </div>
          <div class="dossier-field-row pms-py-1-5 border-top pms-border-slate-200 fw-bolder pms-text-rose-700">
            <span>Net Balance Due</span>
            <span class="font-monospace pms-text-sm" id="mdl-bill-balance">₹ 0.00</span>
          </div>
        </div>
      </div>

      <!-- CARD 3: Allocated Rooms & Registered Occupants (Room-Wise) -->
      <div class="dossier-card mb-0">
        <div class="dossier-card-title">
          <i class="fa-solid fa-bed"></i> Allocated Rooms &amp; Registered Occupants (Room-Wise)
        </div>
        <div id="mdl-rooms-container">
          <!-- Populated dynamically room-wise -->
        </div>
      </div>

    </div>

    <!-- Modal Footer Actions -->
    <div class="modal-bot pms-py-3 pms-px-5 bg-white border-top pms-border-slate-200 d-flex justify-content-between align-items-center flex-wrap pms-gap-2-5">
      
      <!-- Quick Status Changer or Locked Badge from inside Modal -->
      <div id="mdl-status-control-container" class="d-flex align-items-center gap-2">
        <span class="pms-text-11px fw-bold pms-text-slate-500 text-uppercase">Status:</span>
        <div id="mdl-status-control-wrapper" class="d-inline-flex align-items-center">
          <select class="status-quick-select" id="mdl-quick-status-select" onchange="onModalStatusChange(this.value)">
            <option value="Confirmed">Confirm</option>
            <option value="Checked In">Checkin</option>
            <option value="No Show">No Show</option>
            <option value="Cancelled">Cancel</option>
          </select>
          <span id="mdl-status-locked-indicator" class="badge-locked settled d-none py-1 pms-px-2-5 pms-text-xs fw-bold">
            <i class="fa-solid fa-lock"></i> <span id="mdl-status-locked-text">Settlement Done (Locked)</span>
          </span>
        </div>
      </div>

      <div class="d-flex gap-2 align-items-center">
        <button type="button" 
                id="mdl-btn-direct-checkin"
                class="btn-ui-primary pms-px-3-5 pms-py-1-5 rounded-2 pms-text-xs fw-bolder d-inline-flex align-items-center pms-gap-1-5 pms-bg-emerald-600 pms-hover-bg-emerald-700 text-white pms-cursor-pointer shadow-sm pms-transition" 
                onclick="directCheckinFromModal()"
                title="Check In this reservation (choose room if unassigned)">
          <i class="fa-solid fa-door-open"></i> Check In
        </button>
        <a id="mdl-btn-goto-crm" href="{{ url('front-office/guest') }}" class="btn-ui-secondary d-none pms-px-3-5 pms-py-1-5 rounded-2 border pms-border-indigo-200 pms-bg-indigo-50 pms-text-indigo-700 pms-text-xs fw-bold text-decoration-none align-items-center pms-gap-1-5 pms-hover-bg-indigo-100 pms-transition" title="Open Guest Profile & Folio in CRM">
          <i class="fa-solid fa-users"></i> Guest CRM
        </a>
        <button type="button" class="btn-ui-secondary px-3 pms-py-1-5 rounded-2 border pms-border-emerald-300 pms-bg-emerald-50 pms-text-emerald-700 pms-text-xs fw-bold d-inline-flex align-items-center pms-gap-1-5 pms-hover-bg-emerald-100 pms-transition pms-cursor-pointer" onclick="shareArrivalAdvanceBill(currentModalGuest?.id, this)">
          <i class="fa-solid fa-share-nodes"></i> Share
        </button>
        <button type="button" class="btn-ui-secondary px-3 pms-py-1-5 rounded-2 border pms-border-slate-300 pms-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold d-inline-flex align-items-center pms-gap-1-5 pms-hover-bg-slate-100 pms-transition" onclick="printGuestDossier()">
          <i class="fa-solid fa-print"></i> Print Dossier
        </button>
        <button type="button" class="btn-ui-primary pms-px-5 pms-py-1-5 rounded-2 pms-text-xs fw-bold" onclick="closeModal('guest-details-modal')">
          Close
        </button>
      </div>

    </div>

  </div>
</div>

  </div>
</div>

<!-- ========================================================================= -->
<!-- ROOM SWIPE / SHIFT MODAL                                                  -->
<!-- ========================================================================= -->
<div class="modal-backdrop" id="room-swipe-modal" style="z-index: 100150 !important; background-color: rgba(15, 23, 42, 0.75) !important;">
  <div class="room-swipe-card pms-max-w-xl w-100 pms-max-h-90vh bg-white rounded-4 shadow-lg overflow-hidden d-flex flex-column border pms-border-slate-200 position-relative" style="z-index: 100160 !important;">
    <div class="room-swipe-header pms-bg-gradient-to-r pms-from-indigo-700 pms-to-indigo-900 pms-px-5 pms-py-3-5 d-flex justify-content-between align-items-center text-white">
      <div class="d-flex align-items-center pms-gap-2-5">
        <div class="pms-w-8-5 pms-h-8-5 rounded-2 pms-bg-white-20 d-flex align-items-center justify-content-center pms-text-sm text-white">
          <i class="fa-solid fa-arrow-right-arrow-left"></i>
        </div>
        <div>
          <h4 class="m-0 pms-text-sm fw-bold text-white">Room Swipe / Shift Manager</h4>
          <div class="pms-text-10px pms-text-indigo-100 pms-opacity-90">Transfer room mid-stay with prorated tariff &amp; housekeeping sync</div>
        </div>
      </div>
      <button type="button" onclick="closeRoomSwipeModal()" class="pms-bg-white-20 pms-hover-bg-white-30 pms-border-none text-white pms-w-7 pms-h-7 rounded-pill pms-text-base pms-cursor-pointer d-flex align-items-center justify-content-center pms-transition">&times;</button>
    </div>

    <!-- Hidden state inputs -->
    <input type="hidden" id="rswipe-master-booking-id">
    <input type="hidden" id="rswipe-from-room-id">
    <input type="hidden" id="rswipe-old-rate">
    <input type="hidden" id="rswipe-checkout-date">

    <div class="room-swipe-body pms-p-4-5 overflow-y-auto d-flex flex-column pms-gap-3-5">
      <!-- Loading state -->
      <div id="rswipe-loading" class="d-flex flex-column align-items-center justify-content-center pms-py-10 pms-px-5 pms-gap-2-5 pms-text-indigo-700">
        <i class="fa-solid fa-circle-notch fa-spin pms-text-2xl"></i>
        <span class="pms-text-xs fw-semibold">Fetching available rooms and stay info...</span>
      </div>

      <!-- Content wrapper -->
      <div id="rswipe-content" class="d-none flex-column pms-gap-3-5">
        
        <!-- Reservation Dossier & Source Room Info Box -->
        <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-3">
          <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap pms-gap-1-5">
            <div class="d-flex align-items-center pms-gap-1-5">
              <span class="pms-text-10px fw-bold text-uppercase pms-text-slate-500">Reservation:</span>
              <span id="rswipe-reserve-id" class="font-monospace fw-bold pms-text-indigo-700 pms-text-xs">-</span>
            </div>
            <div class="pms-text-11px pms-text-slate-500">
              <i class="fa-regular fa-calendar pms-text-indigo-600"></i> Stay: <strong id="rswipe-stay-dates" class="pms-text-slate-900">-</strong>
            </div>
          </div>
          <div class="d-flex justify-content-between align-items-center border-top pms-border-dashed pms-border-slate-200 pt-2 flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
              <span class="room-tag status-cyan pms-text-xs py-1 pms-px-2-5">
                <i class="fa-solid fa-door-open"></i> Current Room: <strong id="rswipe-from-room-num">-</strong>
              </span>
              <span id="rswipe-from-room-meta" class="pms-text-11px pms-text-slate-600">-</span>
            </div>
            <div class="pms-text-xs font-monospace fw-bold pms-text-indigo-700">
              Current Rate: <span id="rswipe-from-room-rate">₹ 0.00</span> / night
            </div>
          </div>
        </div>

        <!-- Occupants to Transfer Checkbox Box -->
        <div>
          <div class="d-flex justify-content-between align-items-center pms-mb-1-5">
            <label class="pms-text-11px fw-bold pms-text-slate-900 text-uppercase pms-tracking-wide">
              <i class="fa-solid fa-users"></i> Select Occupant(s) to Shift:
            </label>
            <label class="pms-text-11px pms-text-indigo-700 pms-cursor-pointer fw-bold d-inline-flex align-items-center gap-1">
              <input type="checkbox" id="rswipe-select-all-occ" onchange="toggleAllSwipeOccupants(this)"> All in Room
            </label>
          </div>
          <div id="rswipe-occupants-list" class="d-flex flex-column pms-gap-1-5">
            <!-- Populated via JS -->
          </div>
          <div id="rswipe-shift-mode-hint" class="pms-text-10px pms-text-slate-500 fst-italic mt-1">
            Whole room shift: Old room vacated &amp; scheduled for cleaning.
          </div>
        </div>

        <!-- Stay Dates & Transfer Date Input Grid -->
        <div class="bs-grid pms-grid-cols-2 pms-gap-3">
          <div>
            <label class="d-block pms-text-11px fw-bold pms-text-slate-700 mb-1">
              <i class="fa-regular fa-calendar-check pms-text-indigo-700"></i> Effective Shift Date:
            </label>
            <input type="date" id="rswipe-transfer-date" class="form-input w-100 pms-py-1-5 pms-px-2-5 rounded-2 border pms-border-slate-300 pms-text-xs fw-bold pms-text-slate-900" onchange="onSwipeTransferDateChange()">
          </div>
          <div>
            <label class="d-block pms-text-11px fw-bold pms-text-slate-700 mb-1">
              <i class="fa-solid fa-clock-rotate-left pms-text-indigo-600"></i> Nights Partition:
            </label>
            <div class="pms-bg-slate-100 border pms-border-slate-200 rounded-2 pms-py-1-5 pms-px-2-5 pms-text-xs fw-bold pms-text-slate-700 d-flex justify-content-between">
              <span>Past: <strong id="rswipe-past-nights">1</strong>n</span>
              <span class="pms-text-slate-300">|</span>
              <span class="pms-text-indigo-700">Remaining: <strong id="rswipe-rem-nights">1</strong>n</span>
            </div>
          </div>
        </div>

        <!-- New Destination Room Selection -->
        <div class="bs-grid pms-grid-cols-3 pms-gap-3 align-items-start">
          <div class="pms-col-span-2">
            <label class="d-flex justify-content-between align-items-center pms-text-11px fw-bold pms-text-slate-700 mb-1">
              <span><i class="fa-solid fa-door-open pms-text-emerald-500"></i> Destination Room (Available Only):</span>
              <span id="rswipe-avail-count-badge" class="pms-text-10px fw-bold pms-text-emerald-700 pms-bg-emerald-50 border pms-border-emerald-200 pms-py-0-5 px-2 rounded-pill">Available Rooms Only</span>
            </label>
            <select id="rswipe-target-room-select" class="form-input w-100 pms-select">
              <option value="">-- Search &amp; Choose Available Room --</option>
            </select>
          </div>
          <div>
            <label class="d-block pms-text-11px fw-bold pms-text-slate-700 mb-1">
              <i class="fa-solid fa-indian-rupee-sign pms-text-emerald-500"></i> New Daily Rate:
            </label>
            <input type="number" id="rswipe-new-rate-input" step="0.01" min="0" class="form-input w-100 pms-py-1-5 pms-px-2-5 rounded-2 border pms-border-slate-300 pms-text-xs fw-bold font-monospace pms-text-slate-900" oninput="calculateSwipePricing()">
          </div>
        </div>

        <!-- Live Tariff Recalculation & Impact Preview Box -->
        <div class="swipe-preview-box" id="rswipe-preview-box">
          <div class="d-flex justify-content-between align-items-center fw-bold pms-text-xs pms-text-slate-900 border-bottom pms-border-dashed pms-border-slate-300 pms-pb-1-5">
            <span><i class="fa-solid fa-calculator pms-text-indigo-700"></i> Tariff Impact Breakdown:</span>
            <span id="rswipe-preview-tag" class="pms-bg-indigo-100 pms-text-indigo-700 pms-py-0-5 px-2 rounded-1 pms-text-10px">Shift Calculations</span>
          </div>
          <div class="d-flex flex-column gap-1 pms-text-11px">
            <div class="d-flex justify-content-between pms-text-slate-600">
              <span>Past Stay in Room <span id="rswipe-prev-src-room">302</span>:</span>
              <strong id="rswipe-prev-past-calc" class="font-monospace">-</strong>
            </div>
            <div class="d-flex justify-content-between pms-text-slate-600">
              <span>New Stay in Room <span id="rswipe-prev-dst-room">-</span>:</span>
              <strong id="rswipe-prev-new-calc" class="font-monospace">-</strong>
            </div>
            <div class="d-flex justify-content-between border-top pms-border-dashed pms-border-slate-300 pt-1 fw-bold">
              <span>Net Tariff Difference (<span id="rswipe-prev-rem-n">1</span> nights):</span>
              <span id="rswipe-prev-diff" class="font-monospace pms-text-xs pms-text-indigo-700">₹ 0.00</span>
            </div>
          </div>
          <!-- Housekeeping Notification Alert -->
          <div id="rswipe-hk-notice" class="pms-bg-red-50 border pms-border-red-200 rounded-1 p-2 pms-text-10px pms-text-red-700 d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-broom"></i>
            <span>Room <strong id="rswipe-hk-room-name">-</strong> will be automatically marked <strong>Dirty (Pending Cleaning)</strong> in Housekeeping history.</span>
          </div>
        </div>

        <!-- Reason & Remarks -->
        <div class="bs-grid pms-grid-cols-2 pms-gap-3">
          <div>
            <label class="d-block pms-text-11px fw-bold pms-text-slate-700 mb-1">
              Reason for Shift:
            </label>
            <select id="rswipe-reason" class="form-input w-100 pms-select pms-text-xs">
              <option value="Guest Upgrade">Guest Upgrade / Preference</option>
              <option value="Guest Request">Guest Request (View/Location)</option>
              <option value="AC / Electrical Issue">AC / Electrical Issue</option>
              <option value="Plumbing Issue">Plumbing / Water Issue</option>
              <option value="Noise Complaint">Noise / Disturbance Complaint</option>
              <option value="Operational Shift">Operational Front Desk Shift</option>
              <option value="Other">Other Reason</option>
            </select>
          </div>
          <div>
            <label class="d-block pms-text-11px fw-bold pms-text-slate-700 mb-1">
              Staff Remarks (Optional):
            </label>
            <input type="text" id="rswipe-remarks" placeholder="Optional notes for transfer dossier..." class="form-input w-100 pms-input pms-text-xs">
          </div>
        </div>

      </div>
    </div>

    <!-- Modal Footer Actions -->
    <div class="pms-bg-slate-50 border-top pms-border-slate-200 pms-py-3 pms-px-5 d-flex justify-content-end pms-gap-2-5 align-items-center">
      <button type="button" onclick="closeRoomSwipeModal()" class="btn-ui-secondary pms-px-3-5 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-cursor-pointer">
        Cancel
      </button>
      <button type="button" id="btn-submit-room-swipe" onclick="submitRoomSwipe()" class="btn-ui-primary pms-px-4-5 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-cursor-pointer d-inline-flex align-items-center pms-gap-1-5">
        <i class="fa-solid fa-arrow-right-arrow-left"></i> Confirm Room Swipe
      </button>
    </div>

  </div>
</div>

<!-- Assign Room & Check In Modal -->
<div class="modal-backdrop" id="assign-room-modal" style="display: none;">
  <div class="modal-dialog bg-white rounded-4 shadow-lg border pms-border-slate-200 w-100 pms-max-w-lg overflow-hidden d-flex flex-column pms-max-h-90vh">
    <!-- Header -->
    <div class="pms-bg-linear-to-r pms-from-indigo-700 pms-to-indigo-900 pms-px-5 py-3 d-flex align-items-center justify-content-between text-white flex-shrink-0">
      <div class="d-flex align-items-center pms-gap-2-5">
        <div class="pms-w-9 pms-h-9 rounded-3 pms-bg-white-10 d-flex align-items-center justify-content-center pms-text-amber-300 pms-text-base shadow-sm">
          <i class="fa-solid fa-hotel"></i>
        </div>
        <div>
          <h3 class="m-0 pms-text-sm fw-bolder pms-tracking-wide text-white d-flex align-items-center gap-2">
            <span>Assign Room to Guest</span>
            <span id="assign-room-badge" class="pms-text-10px pms-bg-amber-400 pms-text-slate-900 fw-bold px-2 pms-py-0-5 rounded-pill text-uppercase">Arrival</span>
          </h3>
          <div class="pms-text-11px pms-text-indigo-100 fw-medium">Hotel Sagar Sonnet • Allocate Room &amp; Check In</div>
        </div>
      </div>
      <button type="button" class="pms-text-white-70 pms-hover-text-white pms-text-lg pms-cursor-pointer bg-transparent border-0" onclick="closeAssignRoomModal()">&times;</button>
    </div>

    <!-- Body -->
    <div class="pms-p-5 overflow-y-auto pms-space-y-4 pms-text-xs">
      <input type="hidden" id="assign-booking-id" value="">
      <input type="hidden" id="assign-auto-checkin" value="false">

      <!-- Guest & Dossier Summary Card -->
      <div class="pms-bg-indigo-50-60 border pms-border-indigo-100 rounded-3 pms-p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <div class="pms-text-10px fw-bolder pms-text-indigo-600 text-uppercase pms-tracking-wider">Guest Dossier</div>
          <div id="assign-guest-name" class="pms-text-sm fw-bolder pms-text-slate-900 pms-mt-0-5">Guest Name</div>
          <div class="pms-text-11px pms-text-slate-500 font-monospace pms-mt-0-5 d-flex align-items-center gap-2">
            <span>Ref: <strong id="assign-reserve-id" class="pms-text-indigo-700">-</strong></span>
            <span>•</span>
            <span>Folio: <strong id="assign-folio-no">-</strong></span>
          </div>
        </div>
        <div class="text-end">
          <div class="pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider">Stay Duration</div>
          <div id="assign-stay-dates" class="pms-text-xs fw-bold pms-text-slate-800 pms-mt-0-5">Dates</div>
          <div id="assign-nights-badge" class="pms-text-10px fw-bold pms-text-indigo-700 pms-mt-0-5">1 Night</div>
        </div>
      </div>

      <!-- 1. Room Category & Choose Room Grid -->
      <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
        <!-- Room Category Selection -->
        <div>
          <label for="assign-category-select" class="d-block pms-text-11px fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">
            <i class="fa-solid fa-layer-group pms-text-indigo-600 me-1"></i> Room Category:
          </label>
          <select id="assign-category-select" class="w-100 pms-h-10 pms-px-3 pms-text-xs fw-bold rounded-3 border pms-border-slate-300 bg-white pms-text-slate-900 pms-focus-border-indigo-500 pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-outline-none pms-transition pms-cursor-pointer" onchange="onAssignCategorySelectChange()">
            <option value="">-- All Categories --</option>
            @foreach($categories as $cat)
              <option value="{{ $cat->id }}">{{ $cat->name }}</option>
            @endforeach
          </select>
        </div>

        <!-- Room Selection Dropdown -->
        <div>
          <label for="assign-room-select" class="d-block pms-text-11px fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5 d-flex align-items-center justify-content-between">
            <span><i class="fa-solid fa-door-open pms-text-indigo-600 me-1"></i> Choose Vacant Room:</span>
            <span id="assign-room-count-badge" class="pms-text-10px pms-text-emerald-700 pms-bg-emerald-50 border pms-border-emerald-200 px-2 pms-py-0-5 rounded-pill fw-bold">Loading...</span>
          </label>
          <select id="assign-room-select" class="w-100 pms-h-10 pms-px-3 pms-text-xs fw-bold rounded-3 border pms-border-slate-300 bg-white pms-text-slate-900 pms-focus-border-indigo-500 pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-outline-none pms-transition pms-cursor-pointer" onchange="onAssignRoomSelectChange()">
            <option value="">-- Select Room Number --</option>
          </select>
        </div>
      </div>

      <!-- 2. Manual Per-Night Room Rent & Meal Plan Grid -->
      <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
        <!-- Per-Night Room Rent (Manual Input) -->
        <div>
          <label for="assign-room-rate-input" class="d-block pms-text-11px fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5 d-flex align-items-center justify-content-between">
            <span><i class="fa-solid fa-indian-rupee-sign pms-text-emerald-600 me-1"></i> Per-Night Room Rent:</span>
            <span class="pms-text-9-5px pms-text-emerald-700 fw-bold pms-bg-emerald-50 pms-px-1-5 pms-py-0-5 rounded-1 border pms-border-emerald-200">Manual Edit</span>
          </label>
          <div class="position-relative">
            <span class="position-absolute pms-top-2-5 pms-text-xs fw-bold pms-text-slate-400 pe-none" style="left: 11px;">₹</span>
            <input type="number" 
                   id="assign-room-rate-input" 
                   step="0.01" 
                   min="0" 
                   placeholder="0.00" 
                   style="padding-left: 28px;"
                   class="w-100 pms-h-10 pms-pr-3 pms-text-xs font-monospace fw-bolder rounded-3 border pms-border-slate-300 bg-white pms-text-slate-900 pms-focus-border-emerald-500 pms-focus-ring-2 pms-focus-ring-emerald-500-20 pms-outline-none pms-transition" 
                   oninput="onAssignRateOrPlanChange()">
          </div>
          <div class="pms-text-9-5px pms-text-slate-500 mt-1">
            Auto-fills from category/room rate. Editable manually.
          </div>
        </div>

        <!-- Meal Plan Selection -->
        <div>
          <label for="assign-plan-select" class="d-block pms-text-11px fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5 d-flex align-items-center justify-content-between">
            <span><i class="fa-solid fa-utensils pms-text-orange-600 me-1"></i> Meal Plan:</span>
            <span id="assign-plan-rate-label" class="pms-text-10px fw-bold font-monospace pms-text-orange-700">+₹ 0 / night</span>
          </label>
          <select id="assign-plan-select" class="w-100 pms-h-10 pms-px-3 pms-text-xs fw-bold rounded-3 border pms-border-slate-300 bg-white pms-text-slate-900 pms-focus-border-orange-500 pms-focus-ring-2 pms-focus-ring-orange-500-20 pms-outline-none pms-transition pms-cursor-pointer" onchange="onAssignRateOrPlanChange()">
            <option value="" data-price="0">None / Room Only (EP) - ₹ 0.00</option>
            @foreach($plans ?? [] as $pl)
              <option value="{{ $pl->id }}" data-price="{{ (float)$pl->price }}">
                {{ $pl->plan_name }} (₹ {{ number_format((float)$pl->price, 2) }}/night)
              </option>
            @endforeach
          </select>
          <div class="pms-text-9-5px pms-text-slate-500 mt-1">
            Added per night to room stay charges.
          </div>
        </div>
      </div>

      <!-- 2B. Discount, Inc/Excl GST & Advance Controls (Matches Arrival Form) -->
      <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3 pms-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-p-3">
        <!-- Discount -->
        <div>
          <label class="d-block pms-text-11px fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">Discount</label>
          <div class="d-flex align-items-center pms-gap-1-5">
            <select id="assign-disc-mode" class="pms-h-9 px-2 pms-text-xs fw-bold rounded-2 border pms-border-slate-300 bg-white" onchange="calculateAssignBilling()">
              <option value="pct">%</option>
              <option value="amt">₹</option>
            </select>
            <input type="number" id="assign-discount-input" min="0" step="any" value="0" class="w-100 pms-h-9 pms-px-2-5 pms-text-xs font-monospace fw-bold rounded-2 border pms-border-slate-300 bg-white" oninput="calculateAssignBilling()">
          </div>
        </div>

        <!-- GST Type (Inc. GST / Excl. GST) + Rate -->
        <div>
          <label class="d-block pms-text-11px fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">GST / Tax</label>
          <div class="d-flex align-items-center pms-gap-1-5 pms-mb-1-5">
            <label class="pms-flex-1 d-flex align-items-center justify-content-center gap-1 pms-h-8 px-2 rounded-2 border pms-border-slate-300 bg-white pms-text-11px fw-bold pms-cursor-pointer">
              <input type="radio" name="assign_gst_type" id="assign-gst-inc" value="inclusive" onchange="calculateAssignBilling()"> Inc. GST
            </label>
            <label class="pms-flex-1 d-flex align-items-center justify-content-center gap-1 pms-h-8 px-2 rounded-2 border pms-border-slate-300 bg-white pms-text-11px fw-bold pms-cursor-pointer">
              <input type="radio" name="assign_gst_type" id="assign-gst-excl" value="exclusive" checked onchange="calculateAssignBilling()"> Excl. GST
            </label>
          </div>
          <select id="assign-gst-select" class="w-100 pms-h-9 pms-px-2-5 pms-text-xs fw-bold rounded-2 border pms-border-slate-300 bg-white" onchange="calculateAssignBilling()">
            <option value="0" data-id="">0% GST (Exempt)</option>
          </select>
        </div>

        <!-- Advance Amount -->
        <div>
          <label class="d-block pms-text-11px fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider mb-1">Advance Amount (₹)</label>
          <input type="number" id="assign-advance-input" min="0" step="1" value="0" class="w-100 pms-h-9 pms-px-2-5 pms-text-xs font-monospace fw-bold rounded-2 border pms-border-slate-300 bg-white" oninput="calculateAssignBilling()">
        </div>

        <!-- Remarks -->
        <div>
          <label class="d-block pms-text-11px fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider mb-1">Remarks</label>
          <input type="text" id="assign-remarks-input" placeholder="Notes / Txn Ref..." class="w-100 pms-h-9 pms-px-2-5 pms-text-xs fw-medium rounded-2 border pms-border-slate-300 bg-white">
        </div>
      </div>

      <!-- 3. Live Billing Summary Card -->
      <div id="assign-calc-card" class="pms-bg-gradient-to-br pms-from-slate-50 pms-to-indigo-50-40 border pms-border-indigo-100 rounded-3 pms-p-3-5 pms-space-y-2-5">
        <div class="pms-text-10-5px fw-bolder pms-text-indigo-900 text-uppercase pms-tracking-wider border-bottom pms-border-indigo-100 pms-pb-1-5 d-flex justify-content-between align-items-center">
          <span class="d-flex align-items-center pms-gap-1-5"><i class="fa-solid fa-receipt pms-text-indigo-600"></i> Arrival Billing &amp; Tax Breakdown</span>
          <span id="assign-calc-rate-label" class="pms-text-indigo-700 font-monospace fw-bold pms-text-xs">₹ 0 / night</span>
        </div>
        
        <div class="pms-space-y-1-5 pms-text-xs">
          <div class="d-flex justify-content-between align-items-center">
            <span class="pms-text-slate-600">Room Rent Tariff (<span id="assign-calc-nights">1</span>N):</span>
            <strong id="assign-calc-tariff" class="font-monospace pms-text-slate-900">₹ 0.00</strong>
          </div>
          <div class="d-flex justify-content-between align-items-center">
            <span class="pms-text-slate-600">Meal Plan (<span id="assign-calc-plan-name">None</span>):</span>
            <strong id="assign-calc-meal" class="font-monospace pms-text-orange-700">₹ 0.00</strong>
          </div>
          <div class="d-flex justify-content-between align-items-center pt-1 border-top pms-border-slate-200-60 fw-semibold pms-text-slate-700">
            <span>Subtotal (Room + Meal):</span>
            <strong id="assign-calc-subtotal" class="font-monospace">₹ 0.00</strong>
          </div>
          <div id="assign-calc-disc-row" class="d-flex justify-content-between align-items-center pms-text-emerald-700 d-none">
            <span>Less Discount:</span>
            <strong id="assign-calc-discount" class="font-monospace">- ₹ 0.00</strong>
          </div>

          <!-- Tax Breakdown: Dynamic CGST & SGST -->
          <div class="pms-bg-white-80 border pms-border-indigo-100-80 rounded-2 p-2 pms-space-y-1">
            <div class="d-flex justify-content-between align-items-center pms-text-indigo-950 fw-bold pms-text-11px">
              <span><i class="fa-solid fa-percent pms-text-indigo-500 pms-text-10px me-1"></i> CGST (<span id="assign-calc-cgst-pct">0</span>%):</span>
              <strong id="assign-calc-cgst" class="font-monospace pms-text-indigo-800">+ ₹ 0</strong>
            </div>
            <div class="d-flex justify-content-between align-items-center pms-text-indigo-950 fw-bold pms-text-11px">
              <span><i class="fa-solid fa-percent pms-text-indigo-500 pms-text-10px me-1"></i> SGST (<span id="assign-calc-sgst-pct">0</span>%):</span>
              <strong id="assign-calc-sgst" class="font-monospace pms-text-indigo-800">+ ₹ 0</strong>
            </div>
            <div class="d-flex justify-content-between align-items-center pms-text-10px pms-text-slate-500 pms-pt-0-5 border-top pms-border-slate-100">
              <span>Total GST (<span id="assign-calc-gst-pct">0</span>% <span id="assign-calc-gst-mode">Excl.</span>):</span>
              <strong id="assign-calc-gst" class="font-monospace pms-text-indigo-900">+ ₹ 0</strong>
            </div>
          </div>

          <div class="d-flex justify-content-between align-items-center pms-pt-1-5 border-top pms-border-indigo-200 pms-text-sm fw-bolder pms-text-indigo-950">
            <span>Grand Total Net Payable:</span>
            <strong id="assign-calc-payable" class="font-monospace pms-text-indigo-700 pms-text-sm">₹ 0.00</strong>
          </div>
          <div class="d-flex justify-content-between align-items-center pms-text-xs fw-bold pms-text-emerald-700">
            <span>Less Advance Paid:</span>
            <strong id="assign-calc-advance" class="font-monospace">- ₹ 0.00</strong>
          </div>
          <div class="d-flex justify-content-between align-items-center pt-1 border-top pms-border-slate-200-80 pms-text-xs fw-bolder pms-text-rose-700">
            <span>Net Balance Due:</span>
            <strong id="assign-calc-balance" class="font-monospace pms-text-sm">₹ 0.00</strong>
          </div>
        </div>
      </div>

      <!-- Notice Alert -->
      <div class="pms-bg-indigo-50-70 border pms-border-indigo-200-80 rounded-3 pms-p-3 pms-text-11px pms-text-indigo-950 d-flex align-items-start gap-2">
        <i class="fa-solid fa-circle-info pms-text-indigo-600 pms-mt-0-5 flex-shrink-0"></i>
        <div>
          You can select only a <strong>Room Category</strong> and save pricing/meal plan without choosing a room number, or allocate a specific vacant room.
        </div>
      </div>
    </div>

    <!-- Footer Actions -->
    <div class="pms-bg-slate-50 border-top pms-border-slate-200 pms-px-5 pms-py-3 d-flex justify-content-between align-items-center gap-2">
      <button type="button" class="btn-ui-secondary pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-cursor-pointer" onclick="closeAssignRoomModal()">
        Cancel
      </button>
      <div class="d-flex align-items-center gap-2">
        <button type="button" id="btn-assign-room-only" class="btn-ui-secondary pms-px-3-5 pms-py-1-5 rounded-2 pms-text-xs fw-bold border pms-border-indigo-300 pms-text-indigo-700 pms-bg-indigo-50 pms-hover-bg-indigo-100 pms-cursor-pointer d-inline-flex align-items-center pms-gap-1-5" onclick="submitRoomAssignment('Confirmed')" title="Save Room Category, Tariff and Meal Plan (room number optional)">
          <i class="fa-solid fa-floppy-disk"></i> Save Category / Room Only
        </button>
        <button type="button" id="btn-assign-and-checkin" class="btn-ui-primary px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-cursor-pointer d-inline-flex align-items-center pms-gap-1-5 shadow-sm" onclick="submitRoomAssignment('Checked In')" title="Allocate room and check in guest">
          <i class="fa-solid fa-door-open"></i> Assign Room &amp; Check In
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Advance Payment Modal -->
<div class="modal-backdrop" id="arrival-advance-modal" style="display: none; position: fixed; inset: 0; width: 100vw; height: 100vh; background-color: rgba(15, 23, 42, 0.72); align-items: center; justify-content: center; padding: 16px; z-index: 100150;">
  <div class="room-swipe-card" style="background: #ffffff; width: 100%; max-width: 440px; border-radius: 16px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.35); border: 1px solid #e2e8f0; overflow: hidden; display: flex; flex-direction: column; position: relative; z-index: 100160;">
    <div class="pms-bg-slate-900 text-white pms-px-5 pms-py-3-5 d-flex align-items-center justify-content-between">
      <div>
        <h3 class="pms-text-sm fw-bold text-white m-0 d-flex align-items-center gap-2">
          <i class="fa-solid fa-indian-rupee-sign pms-text-emerald-400"></i> Record Advance Deposit
        </h3>
        <p class="pms-text-11px pms-text-slate-300 pms-mt-0-5 m-0" id="adv-modal-guest-subtitle">Guest Reservation</p>
      </div>
      <button type="button" onclick="closeArrivalAdvanceModal()" class="pms-w-7 pms-h-7 rounded-2 pms-bg-white-10 pms-hover-bg-white-20 text-white d-flex align-items-center justify-content-center pms-text-base pms-cursor-pointer pms-border-none">&times;</button>
    </div>

    <div class="pms-p-5 pms-space-y-4 pms-text-xs">
      <input type="hidden" id="adv-modal-booking-id" value="">

      <div class="bs-grid pms-grid-cols-3 gap-2 pms-p-3 rounded-3 pms-bg-slate-50 border pms-border-slate-200">
        <div>
          <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Payable</div>
          <div class="font-monospace fw-bold pms-text-slate-800 pms-mt-0-5" id="adv-modal-payable">₹ 0.00</div>
        </div>
        <div>
          <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Current Adv</div>
          <div class="font-monospace fw-bold pms-text-emerald-700 pms-mt-0-5" id="adv-modal-current">₹ 0.00</div>
        </div>
        <div>
          <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Balance</div>
          <div class="font-monospace fw-bold pms-text-rose-700 pms-mt-0-5" id="adv-modal-balance">₹ 0.00</div>
        </div>
      </div>

      <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
        <div>
          <label class="d-block pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Advance Amount (₹) <span class="pms-text-rose-500">*</span></label>
          <input type="number" step="0.01" min="1" id="adv-modal-amount" placeholder="Enter amount..." class="w-100 pms-h-10 pms-px-3 rounded-3 border pms-border-slate-300 font-monospace fw-bold pms-text-sm pms-text-slate-900 pms-focus-outline-none pms-focus-border-indigo-500">
        </div>
        <div>
          <label class="d-block pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Payment Date <span class="pms-text-rose-500">*</span></label>
          <input type="date" id="adv-modal-date" class="w-100 pms-h-10 pms-px-3 rounded-3 border pms-border-slate-300 font-monospace fw-semibold pms-text-xs pms-text-slate-900 pms-focus-outline-none pms-focus-border-indigo-500">
        </div>
      </div>

      <div>
        <label class="d-block pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Payment Mode</label>
        <select id="adv-modal-mode" class="w-100 pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-300 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-border-indigo-500">
          @foreach($paymentModes as $pm)
            <option value="{{ $pm->id }}">{{ $pm->name }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="d-block pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Remarks (Optional)</label>
        <input type="text" id="adv-modal-remarks" placeholder="e.g. Room advance deposit" class="w-100 pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-300 pms-text-xs pms-text-slate-800 pms-focus-outline-none pms-focus-border-indigo-500">
      </div>
    </div>

    <div class="pms-px-5 pms-py-3 pms-bg-slate-50 border-top pms-border-slate-200 d-flex align-items-center justify-content-end gap-2">
      <button type="button" onclick="closeArrivalAdvanceModal()" class="pms-px-3-5 py-2 rounded-3 bg-white pms-hover-bg-slate-100 border pms-border-slate-200 pms-text-slate-700 pms-text-xs fw-bold pms-cursor-pointer">
        Cancel
      </button>
      <button type="button" id="btn-submit-arrival-advance" onclick="submitArrivalAdvance()" class="px-3 py-2 rounded-3 pms-bg-emerald-600 pms-hover-bg-emerald-700 text-white pms-text-xs fw-bold pms-cursor-pointer shadow-sm">
        <i class="fa-solid fa-check me-1"></i> Save Advance
      </button>
    </div>
  </div>
</div>

<!-- Floating Room Status Dropdown Menu Portal (Click room to change status) -->
<div id="floating-room-status-dropdown" class="room-status-dropdown-portal d-none" style="display: none;">
  <div class="room-status-item confirmed" data-status="Confirmed" onclick="selectRoomStatus('Confirmed')">
    <div class="d-flex align-items-center">
      <span class="dot"></span>
      <span>Confirm</span>
    </div>
    <i class="fa-solid fa-check check-icon pms-text-10px opacity-0"></i>
  </div>
  <div class="room-status-item checkedin" data-status="Checked In" onclick="selectRoomStatus('Checked In')">
    <div class="d-flex align-items-center">
      <span class="dot"></span>
      <span>Checkin</span>
    </div>
    <i class="fa-solid fa-check check-icon pms-text-10px opacity-0"></i>
  </div>
  <div class="room-status-item noshow" data-status="No Show" onclick="selectRoomStatus('No Show')">
    <div class="d-flex align-items-center">
      <span class="dot"></span>
      <span>No Show</span>
    </div>
    <i class="fa-solid fa-check check-icon pms-text-10px opacity-0"></i>
  </div>
  <div class="room-status-item cancelled" data-status="Cancelled" onclick="selectRoomStatus('Cancelled')">
    <div class="d-flex align-items-center">
      <span class="dot"></span>
      <span>Cancel</span>
    </div>
    <i class="fa-solid fa-check check-icon pms-text-10px opacity-0"></i>
  </div>
</div>

<!-- Individual Guest Check-In Modal (Decrement Room Quota 1-by-1) -->
<div class="modal-backdrop" id="arrival-checkin-guest-modal" style="display: none;" onclick="if(event.target===this) closeArrivalCheckinGuestModal()">
  <div class="modal-window pms-max-w-xl w-100 rounded-4 overflow-hidden shadow-lg border pms-border-slate-200 bg-white">
    <div class="pms-bg-gradient-to-r pms-from-emerald-600 pms-to-teal-700 text-white pms-px-5 pms-py-3-5 d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
        <span class="pms-w-8 pms-h-8 rounded-3 pms-bg-white-20 d-flex align-items-center justify-content-center pms-text-sm flex-shrink-0">
          <i class="fa-solid fa-user-check"></i>
        </span>
        <div class="pms-min-w-0">
          <h3 class="pms-text-sm fw-bold m-0 text-truncate">Check-In Guest from Arrival</h3>
          <p id="acg-subtitle" class="pms-text-11px pms-text-emerald-100 m-0 pms-mt-0-5 text-truncate">Allot room 1-by-1 &amp; track remaining rooms</p>
        </div>
      </div>
      <button type="button" onclick="closeArrivalCheckinGuestModal()" class="pms-w-8 pms-h-8 rounded-2 pms-bg-white-15 pms-hover-bg-white-25 text-white d-flex align-items-center justify-content-center pms-text-base pms-cursor-pointer border-0">&times;</button>
    </div>

    <form id="arrival-checkin-guest-form" onsubmit="submitArrivalCheckinGuest(event)" class="p-3 pms-sm-p-5 pms-space-y-3-5 pms-text-xs pms-bg-slate-50 pms-max-h-80vh overflow-y-auto">
      <input type="hidden" id="acg-booking-id" value="">

      <!-- Quota Summary Strip -->
      <div class="bs-grid pms-grid-cols-4 gap-2 text-center">
        <div class="p-2 rounded-3 bg-white border pms-border-slate-200">
          <div class="pms-text-9-5px fw-bold pms-text-slate-400 text-uppercase">Booked Rooms</div>
          <div id="acg-q-booked" class="font-monospace fw-bolder pms-text-slate-900 pms-text-sm">1</div>
        </div>
        <div class="p-2 rounded-3 pms-bg-emerald-50 border pms-border-emerald-200">
          <div class="pms-text-9-5px fw-bold pms-text-emerald-700 text-uppercase">Checked In</div>
          <div id="acg-q-checkedin" class="font-monospace fw-bolder pms-text-emerald-700 pms-text-sm">0</div>
        </div>
        <div class="p-2 rounded-3 pms-bg-amber-50 border pms-border-amber-300">
          <div class="pms-text-9-5px fw-bold pms-text-amber-800 text-uppercase">Remaining</div>
          <div id="acg-q-remaining" class="font-monospace fw-bolder pms-text-amber-800 pms-text-sm">1</div>
        </div>
        <div class="p-2 rounded-3 pms-bg-indigo-50 border pms-border-indigo-200">
          <div class="pms-text-9-5px fw-bold pms-text-indigo-700 text-uppercase">Vacant Now</div>
          <div id="acg-q-vacant" class="font-monospace fw-bolder pms-text-indigo-700 pms-text-sm">-</div>
        </div>
      </div>

      <!-- Available Rooms Error Banner -->
      <div id="acg-avail-error" class="d-none pms-p-3 rounded-3 pms-bg-rose-50 border pms-border-rose-300 pms-text-rose-800 fw-bold d-flex align-items-center gap-2">
        <i class="fa-solid fa-triangle-exclamation pms-text-rose-600 flex-shrink-0"></i>
        <span id="acg-avail-error-text"></span>
      </div>

      <!-- Check-in Mode Toggle (shown when >= 1 room already checked in) -->
      <div id="acg-mode-wrap" class="d-none bg-white border pms-border-slate-200 rounded-3 pms-p-2-5">
        <div class="pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider pms-mb-1-5">Room Allocation Option</div>
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-2">
          <label class="d-flex align-items-center gap-2 p-2 rounded-2 border pms-border-emerald-200 pms-bg-emerald-50-50 pms-cursor-pointer fw-bold pms-text-emerald-900">
            <input type="radio" name="acg_checkin_mode" value="new_room" checked onchange="onCheckinGuestModeChange()" class="pms-accent-emerald-600">
            <span>Allot New Room (<span id="acg-rem-inline">1</span>)</span>
          </label>
          <label class="d-flex align-items-center gap-2 p-2 rounded-2 border pms-border-indigo-200 pms-bg-indigo-50-50 pms-cursor-pointer fw-bold pms-text-indigo-900">
            <input type="radio" name="acg_checkin_mode" value="share_room" onchange="onCheckinGuestModeChange()" class="pms-accent-indigo-600">
            <span>Share Checked-In Room</span>
          </label>
        </div>
      </div>

      <!-- Room Selection Card -->
      <div class="bg-white border pms-border-slate-200 rounded-3 pms-p-3 pms-space-y-2-5">
        <div id="acg-new-room-fields" class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5">
          <div>
            <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">Room Category</label>
            <select id="acg-category-filter" onchange="filterCheckinGuestRooms()" class="w-100 pms-h-9 pms-px-2-5 pms-text-xs fw-bold rounded-2 border pms-border-slate-300 bg-white">
              <option value="">-- All Categories --</option>
              @foreach($categories ?? [] as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">Select Vacant Room *</label>
            <select id="acg-room-select" onchange="onCheckinGuestRoomChange()" class="w-100 pms-h-9 pms-px-2-5 pms-text-xs fw-bold rounded-2 border pms-border-slate-300 bg-white">
              <option value="">Loading rooms...</option>
            </select>
          </div>
        </div>

        <div id="acg-share-room-fields" class="d-none">
          <label class="d-block pms-text-10px fw-bolder pms-text-indigo-600 text-uppercase pms-tracking-wider mb-1">Select Already Checked-In Room *</label>
          <select id="acg-share-room-select" class="w-100 pms-h-9 pms-px-2-5 pms-text-xs fw-bold rounded-2 border pms-border-indigo-300 bg-white">
            <option value="">-- Choose Room --</option>
          </select>
        </div>

        <div id="acg-rate-plan-row" class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5 pt-1">
          <div>
            <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">Room Tariff / Night (₹)</label>
            <input type="number" id="acg-room-rate" min="0" step="any" class="w-100 pms-h-9 pms-px-2-5 pms-text-xs font-monospace fw-bold rounded-2 border pms-border-slate-300 bg-white">
          </div>
          <div>
            <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">Meal Plan</label>
            <select id="acg-plan-id" class="w-100 pms-h-9 pms-px-2-5 pms-text-xs fw-bold rounded-2 border pms-border-slate-300 bg-white">
              <option value="">Room Only (EP)</option>
              @foreach($plans ?? [] as $pl)
                <option value="{{ $pl->id }}">{{ $pl->plan_name }} (₹{{ number_format((float)$pl->price, 0) }})</option>
              @endforeach
            </select>
          </div>
        </div>
      </div>

      <!-- Guest Details Card -->
      <div class="bg-white border pms-border-slate-200 rounded-3 pms-p-3 pms-space-y-2-5">
        <div class="pms-text-10px fw-bolder pms-text-indigo-600 text-uppercase pms-tracking-wider d-flex align-items-center justify-content-between">
          <span><i class="fa-solid fa-user me-1"></i> Arriving Guest Details</span>
          <span id="acg-guest-progress" class="pms-text-10px fw-bold pms-text-slate-500"></span>
        </div>
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5">
          <div>
            <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">Guest Full Name *</label>
            <input type="text" id="acg-guest-name" required placeholder="e.g. Rahul Sharma" class="w-100 pms-h-9 pms-px-2-5 pms-text-xs fw-bold rounded-2 border pms-border-slate-300 bg-white">
          </div>
          <div>
            <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">Mobile Number</label>
            <input type="text" id="acg-guest-mobile" placeholder="10-digit mobile" class="w-100 pms-h-9 pms-px-2-5 pms-text-xs font-monospace fw-semibold rounded-2 border pms-border-slate-300 bg-white">
          </div>
        </div>
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5">
          <div>
            <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">ID Card Type</label>
            <select id="acg-id-card-type" class="w-100 pms-h-9 pms-px-2-5 pms-text-xs fw-semibold rounded-2 border pms-border-slate-300 bg-white">
              <option value="">-- Select ID Proof --</option>
              @foreach($idCardTypes ?? [] as $ict)
                <option value="{{ $ict->id }}">{{ $ict->name }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">ID Card Number</label>
            <input type="text" id="acg-id-card-number" placeholder="Aadhaar / Passport / DL" class="w-100 pms-h-9 pms-px-2-5 pms-text-xs font-monospace fw-semibold rounded-2 border pms-border-slate-300 bg-white">
          </div>
        </div>
      </div>

      <div class="d-flex align-items-center justify-content-end gap-2 pt-2 border-top pms-border-slate-200">
        <button type="button" onclick="closeArrivalCheckinGuestModal()" class="pms-h-9 px-3 rounded-3 border pms-border-slate-300 bg-white pms-text-slate-700 fw-bold pms-text-xs pms-cursor-pointer">Cancel</button>
        <button type="submit" id="acg-submit-btn" class="pms-h-9 px-3 rounded-3 pms-bg-emerald-600 pms-hover-bg-emerald-700 text-white fw-bolder pms-text-xs d-inline-flex align-items-center pms-gap-1-5 pms-cursor-pointer shadow-sm">
          <i class="fa-solid fa-key"></i> Check In Guest Now
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Arrival & Stay Dates Modal -->
<div class="modal-backdrop" id="edit-arrival-dates-modal" style="display: none;" onclick="if(event.target===this) closeEditArrivalDatesModal()">
  <div class="modal-window pms-max-w-md w-100 rounded-4 overflow-hidden shadow-lg border pms-border-slate-200 bg-white">
    <div class="pms-bg-gradient-to-r pms-from-indigo-600 pms-to-indigo-800 text-white pms-px-5 pms-py-3-5 d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
        <span class="pms-w-8 pms-h-8 rounded-3 pms-bg-white-20 d-flex align-items-center justify-content-center pms-text-sm flex-shrink-0">
          <i class="fa-regular fa-calendar-days"></i>
        </span>
        <div class="pms-min-w-0">
          <h3 class="pms-text-sm fw-bolder m-0 text-truncate text-white">Change Arrival &amp; Stay Dates</h3>
          <p class="pms-text-11px pms-text-indigo-100 m-0 pms-mt-0-5 text-truncate" id="ead-guest-subtitle">-</p>
        </div>
      </div>
      <button type="button" onclick="closeEditArrivalDatesModal()" class="pms-w-8 pms-h-8 rounded-pill pms-bg-white-20 pms-hover-bg-white-30 text-white d-flex align-items-center justify-content-center pms-text-lg pms-cursor-pointer border-0">&times;</button>
    </div>

    <form id="edit-arrival-dates-form" onsubmit="submitEditArrivalDates(event)" class="pms-p-5 pms-space-y-4 pms-bg-slate-50-70">
      <input type="hidden" id="ead-booking-id" value="">

      <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
        <div>
          <label for="ead-reserve-date" class="d-block pms-text-10-5px fw-bolder pms-text-indigo-700 text-uppercase pms-tracking-wider mb-1">
            Arrival Date <span class="pms-text-rose-500">*</span>
          </label>
          <input type="date" id="ead-reserve-date" required onchange="onEditArrivalCheckinDateChange()" class="w-100 pms-h-10 pms-px-3 pms-text-xs fw-bold rounded-3 border pms-border-slate-300 bg-white pms-text-slate-900 pms-focus-border-indigo-500 pms-outline-none">
        </div>
        <div>
          <label for="ead-reserve-time" class="d-block pms-text-10-5px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">
            Arrival Time
          </label>
          <input type="time" id="ead-reserve-time" class="w-100 pms-h-10 pms-px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-300 bg-white pms-text-slate-900 pms-focus-border-indigo-500 pms-outline-none">
        </div>
      </div>

      <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
        <div>
          <label for="ead-checkout-date" class="d-block pms-text-10-5px fw-bolder pms-text-emerald-700 text-uppercase pms-tracking-wider mb-1">
            Check-Out Date <span class="pms-text-rose-500">*</span>
          </label>
          <input type="date" id="ead-checkout-date" required onchange="updateEditArrivalNightsPreview()" class="w-100 pms-h-10 pms-px-3 pms-text-xs fw-bold rounded-3 border pms-border-slate-300 bg-white pms-text-slate-900 pms-focus-border-emerald-500 pms-outline-none">
        </div>
        <div>
          <label for="ead-checkout-time" class="d-block pms-text-10-5px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">
            Check-Out Time
          </label>
          <input type="time" id="ead-checkout-time" class="w-100 pms-h-10 pms-px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-300 bg-white pms-text-slate-900 pms-focus-border-emerald-500 pms-outline-none">
        </div>
      </div>

      <div class="pms-bg-indigo-50-70 border pms-border-indigo-200 rounded-3 pms-px-3-5 pms-py-2-5 d-flex align-items-center justify-content-between">
        <span class="pms-text-11px fw-bold pms-text-indigo-900">Calculated Stay Duration</span>
        <span id="ead-nights-badge" class="pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bolder pms-bg-indigo-600 text-white">1 Night</span>
      </div>

      <div class="pt-2 border-top pms-border-slate-200 d-flex align-items-center justify-content-end gap-2">
        <button type="button" onclick="closeEditArrivalDatesModal()" class="pms-h-9 px-3 rounded-3 border pms-border-slate-300 bg-white pms-hover-bg-slate-100 pms-text-slate-700 fw-bold pms-text-xs pms-cursor-pointer">
          Cancel
        </button>
        <button type="submit" id="ead-submit-btn" class="pms-h-9 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white fw-bold pms-text-xs d-inline-flex align-items-center pms-gap-1-5 pms-cursor-pointer shadow-sm">
          <i class="fa-solid fa-check"></i> Update Dates
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Shared Extend Stay Modal -->
@include('frontoffice.includes.extend-stay-modal')

@push('scripts')
<script>
  // All guests array loaded from database
  window.allArrivalGuests = @json($serializedGuests);
  let currentActiveGuest = null;
  let activeStatusDropdownGuestId = null;
  let currentPage = 1;
  let pageSize = 10;

  // Open Room Status Dropdown when a room number tag is clicked
  function openRoomStatusDropdown(e, guestId, currentStatus, isLocked) {
    e.stopPropagation();
    e.preventDefault();

    const item = (window.allArrivalGuests || []).find(g => String(g.id) === String(guestId));
    const locked = isLocked || (item && (item.is_locked || ['settlement done', 'checked out'].includes((item.status || '').toLowerCase())));
    if (locked) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast(`Reservation is locked in '${item?.status || currentStatus}' status and cannot be modified.`, 'warning');
      } else {
        alert(`Reservation is locked in '${item?.status || currentStatus}' status and cannot be modified.`);
      }
      return;
    }

    activeStatusDropdownGuestId = guestId;
    const portal = document.getElementById('floating-room-status-dropdown');
    if (!portal) return;

    const btn = e.currentTarget;
    const rect = btn.getBoundingClientRect();

    const effectiveStatus = (item?.status || currentStatus || '').toLowerCase();
    portal.querySelectorAll('.room-status-item').forEach(el => {
      const st = el.getAttribute('data-status').toLowerCase();
      if (st === effectiveStatus || (st === 'checked in' && (effectiveStatus === 'checked in' || effectiveStatus === 'checkedin'))) {
        el.classList.add('active');
      } else {
        el.classList.remove('active');
      }
    });

    portal.style.display = 'flex';
    
    let top = rect.bottom + 4;
    let left = rect.left;
    const portalWidth = 145;
    if (left + portalWidth > window.innerWidth - 10) {
      left = window.innerWidth - portalWidth - 10;
    }
    
    portal.style.top = `${top}px`;
    portal.style.left = `${left}px`;
  }

  // Select a status option (Confirm, Checkin, Cancel)
  function selectRoomStatus(status) {
    const portal = document.getElementById('floating-room-status-dropdown');
    if (portal) portal.style.display = 'none';

    if (!activeStatusDropdownGuestId) return;

    // Disallow Check-In without an assigned room
    if (status === 'Checked In') {
      const item = (window.allArrivalGuests || []).find(g => String(g.id) === String(activeStatusDropdownGuestId));
      const isUnassigned = !item || !item.rooms || item.rooms.length === 0 || item.rooms.some(r => !r.room_id || r.room_number === 'Unassigned');
      if (isUnassigned) {
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast('Room is not assigned yet! Please choose a vacant room to check in.', 'info');
        }
        openAssignRoomModal(activeStatusDropdownGuestId, true);
        return;
      }
    }

    updateGuestStatus(activeStatusDropdownGuestId, status);
  }

  // Close floating dropdown on click outside or page scroll
  window.addEventListener('click', function(e) {
    const portal = document.getElementById('floating-room-status-dropdown');
    if (portal && portal.style.display !== 'none' && !portal.contains(e.target) && !e.target.closest('.room-tag-clickable')) {
      portal.style.display = 'none';
    }
  });

  window.addEventListener('scroll', function() {
    const portal = document.getElementById('floating-room-status-dropdown');
    if (portal && portal.style.display !== 'none') {
      portal.style.display = 'none';
    }
  }, true);

  // HTML escaping helper
  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  // Status badge color mapper
  function getStatusBadgeColor(status) {
    switch (status) {
      case 'Settlement Done': return 'settled';
      case 'Confirmed': return 'confirmed';
      case 'Arrived': return 'arrived';
      case 'No Show': return 'noshow';
      case 'Checked In': return 'checkedin';
      case 'Stay Over': return 'stayover';
      case 'Checked Out': return 'checkedout';
      case 'Cancelled': return 'cancelled';
      default: return 'confirmed';
    }
  }

  // Filter records based on search and status dropdown
  function getFilteredRecords() {
    const query = (document.getElementById('guest-search-input')?.value || '').toLowerCase().trim();
    const selectedStatus = document.getElementById('status-filter-select')?.value || 'all';

    return (window.allArrivalGuests || []).filter(item => {
      // Status dropdown filter
      const matchesStatus = (selectedStatus === 'all') || (item.status && item.status.toLowerCase() === selectedStatus.toLowerCase());
      if (!matchesStatus) return false;

      // Search keyword filter
      if (!query) return true;
      const roomsStr = (item.rooms || []).map(r => `${r.room_number} ${r.category} ${(r.occupants || []).map(o => o.name).join(' ')}`).join(' ');
      const searchBlob = `${item.guest_name} ${item.mobile} ${item.email} ${item.city} ${item.reserve_id} ${item.folio_number} ${item.plan_name} ${roomsStr} ${item.status}`.toLowerCase();
      return searchBlob.includes(query);
    });
  }

  // Render Table with SL Indexing and Pagination
  function renderTable() {
    const filtered = getFilteredRecords();
    const totalRecords = filtered.length;
    let totalPages = 1;
    let paginatedRecords = filtered;

    if (pageSize !== 'all') {
      const limit = parseInt(pageSize, 10);
      totalPages = Math.ceil(totalRecords / limit) || 1;
      if (currentPage > totalPages) currentPage = totalPages;
      if (currentPage < 1) currentPage = 1;
      const startIdx = (currentPage - 1) * limit;
      paginatedRecords = filtered.slice(startIdx, startIdx + limit);
    }

    const tbody = document.getElementById('arrivals-guest-tbody');
    if (!tbody) return;

    if (paginatedRecords.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="10" class="text-center pms-text-slate-400 pms-py-9 pms-px-5">
            <div class="pms-text-2xl pms-text-slate-300 mb-2"><i class="fa-solid fa-users-slash"></i></div>
            <div class="pms-text-xs fw-bold pms-text-slate-500">No matching arrivals found.</div>
            <div class="pms-text-11px pms-text-slate-400 mt-1">Try modifying your search or status filter.</div>
          </td>
        </tr>
      `;
      renderPagination(totalRecords, totalPages, 0, 0);
      return;
    }

    const startIndex = pageSize === 'all' ? 0 : (currentPage - 1) * parseInt(pageSize, 10);

    tbody.innerHTML = paginatedRecords.map((item, idx) => {
      const sl = startIndex + idx + 1;
      const formatINR = val => '₹ ' + Number(val || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      const badgeColor = getStatusBadgeColor(item.status);
      const isCancelled = ['cancelled', 'cancel'].includes((item.status || '').toLowerCase());

      return `
        <tr class="guest-row" id="row-guest-${item.id}">
          <!-- SL Indexing -->
          <td class="text-center font-monospace fw-bold pms-text-slate-500 pms-text-xs">
            ${sl}
          </td>

          <!-- Allotted Room (Clickable Room Number + Multi-Room Quota & Check-In 1-by-1) -->
          <td>
            ${(() => {
              const q = item.quota || { requested_rooms: 1, checked_in_rooms_count: 0, remaining_rooms: 1, requested_guests: item.total_guests_count || 1, requested_children: item.total_children_count || 0, checked_in_guests_count: 0 };
              const showQuotaMeta = (q.requested_rooms > 1 || q.requested_guests > 1 || (q.requested_children || 0) > 0 || q.remaining_rooms > 0);
              const isTerminal = isCancelled || item.is_locked || ['settlement done', 'checked out'].includes((item.status || '').toLowerCase());
              const hasUnassignedRoom = Array.isArray(item.rooms) && item.rooms.some(r => !r.room_id || r.room_number === 'Unassigned');
              const quotaStrip = (!isCancelled && showQuotaMeta) ? `
                <div class="d-flex align-items-center pms-gap-1-5 flex-wrap mt-1">
                  <span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9-5px fw-bold font-monospace ${q.remaining_rooms > 0 ? 'pms-bg-amber-50 pms-text-amber-800 border pms-border-amber-300' : 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200'}">
                    Rooms: ${q.checked_in_rooms_count}/${q.requested_rooms}${q.remaining_rooms > 0 ? ` (${q.remaining_rooms} Left)` : ' (All In)'}
                  </span>
                  <span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9-5px fw-bold font-monospace pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200">
                    Guests: ${q.checked_in_guests_count}/${q.requested_guests}${(q.requested_children || 0) > 0 ? ` + ${q.requested_children} Child` : ''}
                  </span>
                </div>
              ` : '';
              const extraAssignRoomBtn = (!isTerminal && !hasUnassignedRoom && item.rooms && item.rooms.length > 0) ? `
                <div class="mt-1">
                  <button type="button"
                          class="room-tag pms-bg-amber-50 pms-hover-bg-amber-100 pms-text-amber-900 border pms-border-amber-300 fw-bold pms-cursor-pointer pms-px-2-5 pms-py-0-5 rounded-1 d-inline-flex align-items-center pms-gap-1-5 shadow-sm pms-text-10-5px"
                          onclick="openAssignRoomModal(${item.id})"
                          title="Assign Another Room / Add More Guests">
                    <i class="fa-solid fa-bed pms-text-amber-600 pms-text-10px"></i>
                    <span>Assign Room</span>
                    <i class="fa-solid fa-plus pms-text-8px pms-text-amber-600 pms-ml-0-5"></i>
                  </button>
                </div>
              ` : '';

              let roomsHtml = '';
              if (isCancelled) {
                roomsHtml = `
                  <div class="d-flex align-items-center pms-gap-1-5 flex-wrap">
                    <span class="px-2 pms-py-0-5 rounded-1 pms-text-10-5px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200">
                      <i class="fa-solid fa-ban pms-text-9px pms-mr-0-5"></i> Cancelled
                    </span>
                    ${(item.rooms && item.rooms.length > 0) ? `<span class="pms-text-10px pms-text-slate-400 fw-semibold">${escapeHtml(item.rooms[0].category)}</span>` : ''}
                  </div>
                `;
              } else if (item.rooms && item.rooms.length > 0) {
                const assignedRoomsMap = new Map();
                const unassignedCatsMap = new Map();
                item.rooms.forEach(r => {
                  const isUnassigned = !r.room_id || r.room_number === 'Unassigned';
                  if (isUnassigned) {
                    const key = `${r.floor || '1'}|${r.category || 'Standard'}`;
                    const prev = unassignedCatsMap.get(key) || { floor: r.floor || '1', category: r.category || 'Standard', count: 0 };
                    prev.count += 1;
                    unassignedCatsMap.set(key, prev);
                  } else {
                    const rKey = String(r.room_id || r.room_number);
                    if (!assignedRoomsMap.has(rKey)) {
                      assignedRoomsMap.set(rKey, r);
                    }
                  }
                });

                const parts = [];
                if (unassignedCatsMap.size > 0) {
                  const catPills = Array.from(unassignedCatsMap.values()).map(u =>
                    `<span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9-5px fw-semibold pms-bg-slate-100 pms-text-slate-600 border pms-border-slate-200 text-nowrap">Fl ${escapeHtml(u.floor)} • ${escapeHtml(u.category)}${u.count > 1 ? ' ×' + u.count : ''}</span>`
                  ).join('');
                  parts.push(`
                    <div class="d-flex align-items-center pms-gap-1-5 flex-wrap">
                      <button type="button"
                              class="room-tag pms-bg-amber-50 pms-hover-bg-amber-100 pms-text-amber-900 border pms-border-amber-300 fw-bold pms-cursor-pointer px-2 pms-py-0-5 rounded-1 d-inline-flex align-items-center gap-1 shadow-sm pms-text-10-5px"
                              onclick="openAssignRoomModal(${item.id})"
                              title="Click to Choose & Assign Room">
                        <i class="fa-solid fa-bed pms-text-amber-600 pms-text-10px"></i>
                        <span>Assign Room</span>
                        <i class="fa-solid fa-plus pms-text-8px pms-text-amber-600"></i>
                      </button>
                      ${catPills}
                    </div>
                  `);
                }

                if (assignedRoomsMap.size > 0) {
                  const assignedPills = Array.from(assignedRoomsMap.values()).map(r => `
                    <button type="button"
                            class="room-tag room-tag-clickable status-${badgeColor} ${isTerminal ? 'disabled' : ''}"
                            onclick="openRoomStatusDropdown(event, ${item.id}, '${escapeHtml(item.status)}', ${item.is_locked ? 'true' : 'false'})"
                            title="Fl ${escapeHtml(r.floor)} • ${escapeHtml(r.category)} — ${isTerminal ? 'Reservation is locked' : 'Click to change status'}">
                      <i class="fa-solid fa-door-open pms-text-10px"></i>
                      <span>${escapeHtml(r.room_number)}</span>
                      ${isTerminal ? `<i class="fa-solid fa-lock pms-text-8px pms-opacity-60 pms-ml-0-5"></i>` : `<i class="fa-solid fa-chevron-down pms-text-8px pms-opacity-70 pms-ml-0-5"></i>`}
                    </button>
                  `).join('');
                  parts.push(`<div class="d-flex align-items-center pms-gap-1-5 flex-wrap">${assignedPills}</div>`);
                }

                roomsHtml = `<div class="d-flex flex-column gap-1">${parts.join('')}</div>`;
              } else {
                roomsHtml = `
                  <div class="d-flex align-items-center pms-gap-1-5">
                    <button type="button"
                            class="room-tag pms-bg-amber-50 pms-hover-bg-amber-100 pms-text-amber-900 border pms-border-amber-300 fw-bold pms-cursor-pointer pms-px-2-5 py-1 rounded-1 d-inline-flex align-items-center pms-gap-1-5 shadow-sm"
                            onclick="openAssignRoomModal(${item.id})"
                            title="Click to Choose & Assign Room">
                      <i class="fa-solid fa-bed pms-text-amber-600 pms-text-10px"></i>
                      <span>Assign Room</span>
                      <i class="fa-solid fa-plus pms-text-8px pms-text-amber-600 pms-ml-0-5"></i>
                    </button>
                  </div>
                `;
              }
              return roomsHtml + extraAssignRoomBtn + quotaStrip;
            })()}
          </td>

          <!-- Booking Ref & Folio (Not in text wrap) -->
          <td class="text-nowrap">
            <a href="{{ url('front-office/arrivals') }}/${item.id}/view" class="font-monospace fw-bold pms-text-indigo-600 pms-text-xs pms-cursor-pointer text-nowrap d-inline-flex align-items-center gap-1 pms-hover-underline text-decoration-none" title="Click to view Arrival Dossier Page">
              <i class="fa-solid fa-receipt pms-text-indigo-500 pms-text-11px"></i>
              <span>${escapeHtml(item.reserve_id)}</span>
            </a>
            <div class="pms-text-10px pms-text-slate-500 font-monospace pms-mt-0-5 text-nowrap d-flex align-items-center gap-1">
              <i class="fa-regular fa-file-lines"></i>
              <span>${escapeHtml(item.folio_number)}</span>
            </div>
          </td>

          <!-- Guest Details with +N persons -->
          <td>
            <div class="fw-bold pms-text-slate-900 pms-text-xs d-inline-flex align-items-center flex-wrap gap-1">
              <span>${escapeHtml(item.guest_name)}</span>
              ${item.extra_guests_count > 0 ? `
                <span class="badge-extra-guests" title="${item.extra_guests_count} additional person(s) registered under this reservation">
                  <i class="fa-solid fa-user-plus pms-text-9px"></i>
                  +${item.extra_guests_count} ${item.extra_guests_count === 1 ? 'person' : 'persons'}
                </span>
              ` : ''}
            </div>
            <div class="pms-text-11px pms-text-slate-500 d-flex align-items-center gap-2 pms-mt-0-5">
              ${item.mobile && item.mobile !== 'N/A' ? `<span><i class="fa-solid fa-phone pms-text-9px pms-text-emerald-500"></i> ${escapeHtml(item.mobile)}</span>` : ''}
              ${item.registration_type ? `<span class="pms-text-9px pms-py-0-5 pms-px-1-5 rounded-1 pms-bg-slate-200 pms-text-slate-700 fw-bold">${escapeHtml(item.registration_type)}</span>` : ''}
              ${item.city && item.city !== 'N/A' ? `<span class="pms-text-slate-400"><i class="fa-solid fa-location-dot pms-text-9px"></i> ${escapeHtml(item.city)}</span>` : ''}
            </div>
          </td>

          <!-- Stay Dates & Plan -->
          <td>
            <div class="pms-text-11px fw-bold pms-text-slate-800 d-flex align-items-center pms-gap-1-5">
              <span>${escapeHtml(item.reserve_date)}</span>
              ${(!item.is_locked && !isCancelled && !['settlement done', 'checked out', 'checked in'].includes((item.status || '').toLowerCase())) ? `
                <button type="button"
                        onclick="openEditArrivalDatesModal(${item.id})"
                        class="d-inline-flex align-items-center gap-1 pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-indigo-50 pms-hover-bg-indigo-100 pms-text-indigo-700 border pms-border-indigo-200 pms-text-9-5px fw-bold pms-cursor-pointer pms-transition"
                        title="Change Arrival / Stay Dates">
                  <i class="fa-regular fa-calendar-days pms-text-9px"></i> Edit
                </button>
              ` : ''}
            </div>
            <div class="pms-text-10px pms-text-slate-500 d-flex align-items-center gap-1 pms-mt-0-5">
              <span>to ${escapeHtml(item.checkout_date)}</span>
              <span class="pms-bg-slate-100 pms-py-0-5 pms-px-1-5 rounded-1 fw-bold pms-text-9px">
                ${item.total_nights || 1}N
              </span>
            </div>
          </td>

          {{-- Total Gross, Advance Paid & Balance Pending (Commented out)
          <td class="text-end font-monospace fw-bold pms-text-xs pms-text-slate-700">
            ${formatINR(item.total_amount)}
          </td>
          <td class="text-end font-monospace fw-bold pms-text-xs pms-text-emerald-600">
            ${formatINR(item.advance_amount)}
          </td>
          <td class="text-end font-monospace fw-bold pms-text-xs ${item.balance > 0 ? 'pms-text-rose-600' : 'pms-text-emerald-600'}">
            ${formatINR(item.balance)}
          </td>
          --}}

          <!-- Status Dropdown / Badge -->
          <td class="text-center">
            ${(item.is_locked || isCancelled || ['settlement done', 'checked out', 'checked in'].includes((item.status || '').toLowerCase())) ? `
              <span id="badge-status-${item.id}" class="status-badge ${badgeColor}">
                ${(item.is_locked || isCancelled || ['settlement done', 'checked out'].includes((item.status || '').toLowerCase())) ? '<i class="fa-solid fa-lock pms-text-8px"></i>' : '<i class="fa-solid fa-circle pms-text-6px"></i>'}
                <span class="status-text">${escapeHtml(item.status)}</span>
              </span>
            ` : `
              <select id="select-status-${item.id}"
                      onchange="updateGuestStatus(${item.id}, this.value, this)"
                      class="pms-px-2-5 py-1 rounded-pill pms-text-11px fw-bold border pms-cursor-pointer pms-outline-none pms-transition ${((item.status || '').toLowerCase() === 'cancelled') ? 'pms-bg-rose-50 pms-text-rose-700 pms-border-rose-200' : (((item.status || '').toLowerCase() === 'no show') ? 'pms-bg-amber-50 pms-text-amber-800 pms-border-amber-300' : 'pms-bg-indigo-50 pms-text-indigo-700 pms-border-indigo-200')}"
                      title="Change Confirmation Status">
                <option value="Confirmed" ${((item.status || '').toLowerCase() === 'confirmed') ? 'selected' : ''}>Confirm</option>
                <option value="No Show" ${((item.status || '').toLowerCase() === 'no show') ? 'selected' : ''}>No Show</option>
                <option value="Cancelled" ${((item.status || '').toLowerCase() === 'cancelled') ? 'selected' : ''}>Cancel</option>
              </select>
            `}
          </td>

          <!-- Actions: Eye View Page, Guest Edit, Extend Stay, Advance, Bill -->
          <td class="text-center text-nowrap">
            <div class="d-inline-flex align-items-center pms-gap-1-5">
              <a href="{{ url('front-office/arrivals') }}/${item.id}/view"
                 class="btn-action-view d-inline-flex align-items-center justify-content-center text-decoration-none"
                 title="View Complete Arrival Dossier Page">
                <i class="fa-solid fa-eye"></i>
              </a>
              ${item.guest_id && !isCancelled ? `
                <a href="{{ url('front-office/guest') }}/${item.guest_id}/edit?back=${encodeURIComponent(window.location.href)}"
                   class="btn-action-view d-inline-flex align-items-center justify-content-center text-decoration-none"
                   style="background:#eff6ff;color:#2563eb;border-color:#bfdbfe;"
                   title="Edit Guest Profile">
                  <i class="fa-solid fa-user-pen"></i>
                </a>
              ` : ''}
              ${!['checked out', 'cancelled', 'cancel', 'settlement done'].includes((item.status || '').toLowerCase()) ? `
                <a href="{{ url('front-office/folio') }}/${item.id}/extend-stay?back=arrivals"
                   class="btn-action-extend d-inline-flex align-items-center justify-content-center text-decoration-none"
                   title="Extend Stay Duration Page">
                  <i class="fa-solid fa-calendar-plus"></i>
                </a>
                <button type="button"
                        onclick="openArrivalAdvanceModal(${item.id})"
                        class="btn-action-view d-inline-flex align-items-center justify-content-center pms-cursor-pointer"
                        style="background:#ecfdf5;color:#059669;border-color:#a7f3d0;"
                        title="Record Advance Deposit">
                  <i class="fa-solid fa-indian-rupee-sign"></i>
                </button>
              ` : ''}
              ${!isCancelled ? `
                <button type="button"
                        onclick="printArrivalAdvanceBill(${item.id})"
                        class="btn-action-view d-inline-flex align-items-center justify-content-center pms-cursor-pointer"
                        style="background:#eef2ff;color:#4f46e5;border-color:#c7d2fe;"
                        title="Print Reservation / Advance Bill">
                  <i class="fa-solid fa-print"></i>
                </button>
                <button type="button"
                        onclick="shareArrivalAdvanceBill(${item.id}, this)"
                        class="btn-action-view d-inline-flex align-items-center justify-content-center pms-cursor-pointer"
                        style="background:#ecfdf5;color:#059669;border-color:#a7f3d0;"
                        title="Share Reservation / Advance Bill (WhatsApp / Email / PDF)">
                  <i class="fa-solid fa-share-nodes"></i>
                </button>
              ` : ''}
            </div>
          </td>
        </tr>
      `;
    }).join('');

    const fromItem = totalRecords === 0 ? 0 : startIndex + 1;
    const toItem = pageSize === 'all' ? totalRecords : Math.min(startIndex + parseInt(pageSize, 10), totalRecords);
    renderPagination(totalRecords, totalPages, fromItem, toItem);
  }

  // Render Pagination Navigation Controls
  function renderPagination(total, pages, from, to) {
    const info = document.getElementById('pagination-info');
    if (info) {
      info.textContent = total === 0 ? 'Showing 0 records' : `Showing ${from} to ${to} of ${total} records`;
    }

    const nav = document.getElementById('pagination-nav');
    if (!nav) return;

    if (pages <= 1) {
      nav.innerHTML = '';
      return;
    }

    let buttons = `
      <button type="button" class="pms-page-btn" ${currentPage === 1 ? 'disabled' : ''} onclick="goToPage(${currentPage - 1})" title="Previous Page">
        <i class="fa-solid fa-chevron-left"></i>
      </button>
    `;

    for (let p = 1; p <= pages; p++) {
      if (p === 1 || p === pages || (p >= currentPage - 1 && p <= currentPage + 1)) {
        buttons += `
          <button type="button" class="pms-page-btn ${p === currentPage ? 'active' : ''}" onclick="goToPage(${p})">
            ${p}
          </button>
        `;
      } else if (p === currentPage - 2 || p === currentPage + 2) {
        buttons += `<span class="pms-page-btn pms-border-none pms-cursor-default bg-transparent">...</span>`;
      }
    }

    buttons += `
      <button type="button" class="pms-page-btn" ${currentPage === pages ? 'disabled' : ''} onclick="goToPage(${currentPage + 1})" title="Next Page">
        <i class="fa-solid fa-chevron-right"></i>
      </button>
    `;

    nav.innerHTML = buttons;
  }

  // Handle page size change
  function changePageSize(val) {
    pageSize = val === 'all' ? 'all' : parseInt(val, 10);
    currentPage = 1;
    renderTable();
  }

  // Export filtered arrivals list to Excel
  function exportArrivalsExcel() {
    const url = new URL(window.location.href);
    const searchVal = document.getElementById('guest-search-input')?.value?.trim() || '';
    const statusVal = document.getElementById('status-filter-select')?.value || 'all';
    const dateInputVal = document.getElementById('arrival-date-filter')?.value || '';

    url.searchParams.set('export', 'excel');
    if (url.searchParams.get('date') !== 'all' && dateInputVal) {
      url.searchParams.set('date', dateInputVal);
    }
    if (statusVal && statusVal !== 'all') {
      url.searchParams.set('status', statusVal);
    } else {
      url.searchParams.delete('status');
    }
    if (searchVal) {
      url.searchParams.set('search', searchVal);
    } else {
      url.searchParams.delete('search');
    }

    window.location.href = url.toString();
  }

  // Handle page jump
  function goToPage(p) {
    currentPage = p;
    renderTable();
  }

  // Triggered on search input or status dropdown change
  function onSearchOrFilterChange() {
    currentPage = 1;
    renderTable();
  }

  // Export filtered arrivals list to Excel
  function exportArrivalsExcel() {
    const url = new URL(window.location.href);
    const searchVal = document.getElementById('guest-search-input')?.value?.trim() || '';
    const statusVal = document.getElementById('status-filter-select')?.value || 'all';
    const dateInputVal = document.getElementById('arrival-date-filter')?.value || '';

    url.searchParams.set('export', 'excel');
    if (url.searchParams.get('date') !== 'all' && dateInputVal) {
      url.searchParams.set('date', dateInputVal);
    }
    if (statusVal && statusVal !== 'all') {
      url.searchParams.set('status', statusVal);
    } else {
      url.searchParams.delete('status');
    }
    if (searchVal) {
      url.searchParams.set('search', searchVal);
    } else {
      url.searchParams.delete('search');
    }

    window.location.href = url.toString();
  }

  // Date Filter Change Handler
  function onArrivalDateFilterChanged(dateVal) {
    if (!dateVal) {
      clearArrivalDateFilter();
      return;
    }

    const todayStr = '{{ $today ?? date('Y-m-d') }}';
    if (dateVal < todayStr) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast('Past dates cannot be selected for arrivals.', 'warning');
      } else {
        alert('Past dates cannot be selected for arrivals.');
      }
      const el = document.getElementById('arrival-date-filter');
      if (el) el.value = '';
      return;
    }

    const url = new URL(window.location.href);
    url.searchParams.set('date', dateVal);
    window.location.href = url.toString();
  }

  // Clear date filter to view all upcoming future dates
  function clearArrivalDateFilter() {
    const url = new URL(window.location.href);
    url.searchParams.set('date', 'all');
    window.location.href = url.toString();
  }

  // Jump back to Today's Arrivals
  function goToTodayArrivals() {
    const url = new URL(window.location.href);
    url.searchParams.delete('date');
    window.location.href = url.toString();
  }

  // Reset all filters (search, status, and arrival date)
  function resetFilters() {
    const searchInp = document.getElementById('guest-search-input');
    const statusSelect = document.getElementById('status-filter-select');
    if (searchInp) searchInp.value = '';
    if (statusSelect) statusSelect.value = 'all';

    const url = new URL(window.location.href);
    if (url.searchParams.has('date')) {
      url.searchParams.delete('date');
      window.location.href = url.toString();
      return;
    }

    currentPage = 1;
    renderTable();
  }

  // Export filtered arrivals list to Excel
  function exportArrivalsExcel() {
    const url = new URL(window.location.href);
    const searchVal = document.getElementById('guest-search-input')?.value?.trim() || '';
    const statusVal = document.getElementById('status-filter-select')?.value || 'all';
    const dateInputVal = document.getElementById('arrival-date-filter')?.value || '';

    url.searchParams.set('export', 'excel');
    if (url.searchParams.get('date') !== 'all' && dateInputVal) {
      url.searchParams.set('date', dateInputVal);
    }
    if (statusVal && statusVal !== 'all') {
      url.searchParams.set('status', statusVal);
    } else {
      url.searchParams.delete('status');
    }
    if (searchVal) {
      url.searchParams.set('search', searchVal);
    } else {
      url.searchParams.delete('search');
    }

    window.location.href = url.toString();
  }

  // Update guest status via AJAX
  async function updateGuestStatus(guestId, newStatus, selectElement) {
    const item = (window.allArrivalGuests || []).find(g => String(g.id) === String(guestId));
    const isLocked = item && (item.is_locked || ['settlement done', 'checked out', 'cancelled', 'cancel'].includes((item.status || '').toLowerCase()));
    if (isLocked) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast(`This reservation is locked in '${item.status}' status and cannot be modified.`, 'warning');
      } else {
        alert(`This reservation is locked in '${item.status}' status and cannot be modified.`);
      }
      if (selectElement) selectElement.value = item.status;
      return;
    }

    let cancelRemarks = null;
    if (newStatus === 'Cancelled' || newStatus === 'Cancel') {
      if (typeof Swal !== 'undefined') {
        const res = await Swal.fire({
          title: 'Cancel Reservation?',
          html: `<div class="pms-text-xs pms-text-slate-600 mb-2">Are you sure you want to cancel <strong>${escapeHtml(item?.guest_name || 'this guest')}</strong> (${escapeHtml(item?.reserve_id || '')})? This action cannot be undone.</div>`,
          icon: 'warning',
          input: 'textarea',
          inputLabel: 'Cancellation Remarks',
          inputPlaceholder: 'Enter reason / remarks for cancellation...',
          inputAttributes: {
            'aria-label': 'Cancellation Remarks',
            rows: 3
          },
          showCancelButton: true,
          confirmButtonColor: '#e11d48',
          cancelButtonColor: '#64748b',
          confirmButtonText: 'Yes, Cancel Reservation',
          cancelButtonText: 'Keep Confirmed'
        });

        if (!res.isConfirmed) {
          if (selectElement) selectElement.value = item ? item.status : 'Confirmed';
          return;
        }
        cancelRemarks = (res.value || '').trim();
      } else {
        const typed = prompt('Enter cancellation remarks (reason):', '');
        if (typed === null) {
          if (selectElement) selectElement.value = item ? item.status : 'Confirmed';
          return;
        }
        cancelRemarks = typed.trim();
      }
    }

    // Disallow Check-In without an assigned room
    if (newStatus === 'Checked In') {
      const isUnassigned = !item || !item.rooms || item.rooms.length === 0 || item.rooms.every(r => !r.room_id || r.room_number === 'Unassigned');
      if (isUnassigned) {
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast('Room is not assigned yet! Please choose a room to check in.', 'warning');
        } else {
          alert('Room is not assigned yet! Please choose a room to check in.');
        }
        if (selectElement) selectElement.value = item ? item.status : 'Confirmed';
        openAssignRoomModal(guestId, true);
        return;
      }
    }

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    if (selectElement) selectElement.disabled = true;

    fetch(`{{ url('front-office/arrivals') }}/${guestId}/status`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        'Accept': 'application/json'
      },
      body: JSON.stringify({ status: newStatus, remarks: cancelRemarks })
    })
    .then(res => res.json())
    .then(data => {
      if (selectElement) selectElement.disabled = false;
      if (data.success) {
        // If checked in, remove from arrivals list immediately
        if (data.status === 'Checked In') {
          window.allArrivalGuests = (window.allArrivalGuests || []).filter(g => String(g.id) !== String(guestId));
          const totalEl = document.getElementById('footer-total');
          if (totalEl) totalEl.textContent = window.allArrivalGuests.length;
        } else {
          const item = (window.allArrivalGuests || []).find(g => String(g.id) === String(guestId));
          if (item) {
            item.status = data.status;
            item.is_locked = ['Settlement Done', 'Checked Out'].includes(data.status);
            if (Array.isArray(item.rooms)) {
              item.rooms.forEach(r => {
                if (Array.isArray(r.occupants)) {
                  r.occupants.forEach(occ => {
                    occ.status = data.status;
                  });
                }
              });
            }
          }
        }

        // Re-render table
        renderTable();

        // Update modal if currently opened with this guest
        if (currentActiveGuest && String(currentActiveGuest.id) === String(guestId)) {
          currentActiveGuest.status = data.status;
          currentActiveGuest.is_locked = ['Settlement Done', 'Checked Out'].includes(data.status);
          if (Array.isArray(currentActiveGuest.rooms)) {
            currentActiveGuest.rooms.forEach(r => {
              if (Array.isArray(r.occupants)) {
                r.occupants.forEach(occ => {
                  occ.status = data.status;
                });
              }
            });
          }
          const mdlBadge = document.getElementById('mdl-status-badge');
          if (mdlBadge) {
            mdlBadge.textContent = data.status;
            mdlBadge.className = `status-badge ${getStatusBadgeColor(data.status)}`;
          }
          openGuestDetailsModal(currentActiveGuest);
        }

        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(data.message, 'success');
        } else {
          alert(data.message);
        }

        // Reload page on status change to keep room states synced
        setTimeout(() => {
          window.location.reload();
        }, 600);
      } else {
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(data.message || data.error || 'Error updating status', 'error');
        } else {
          alert(data.message || data.error || 'Error updating status');
        }
      }
    })
    .catch(err => {
      if (selectElement) selectElement.disabled = false;
      console.error('Error updating status:', err);
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast('Failed to update status. Please try again.', 'error');
      } else {
        alert('Failed to update status.');
      }
    });
  }

  // Helper to open modal by ID from table row click
  function openGuestDetailsModalById(id) {
    const guest = (window.allArrivalGuests || []).find(g => String(g.id) === String(id));
    if (guest) {
      openGuestDetailsModal(guest);
    }
  }

  // When status changed inside the Eye Details Modal
  function onModalStatusChange(newStatus) {
    if (!currentActiveGuest) return;
    const isLocked = currentActiveGuest.is_locked || ['settlement done', 'checked out'].includes((currentActiveGuest.status || '').toLowerCase());
    if (isLocked) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast(`This reservation is locked in '${currentActiveGuest.status}' status and cannot be modified.`, 'warning');
      } else {
        alert(`This reservation is locked in '${currentActiveGuest.status}' status and cannot be modified.`);
      }
      return;
    }

    if (newStatus === 'Checked In') {
      const hasUnassigned = !currentActiveGuest.rooms || currentActiveGuest.rooms.length === 0 || currentActiveGuest.rooms.some(r => !r.room_id || r.room_number === 'Unassigned');
      if (hasUnassigned) {
        const modalSelect = document.getElementById('mdl-quick-status-select');
        if (modalSelect) modalSelect.value = currentActiveGuest.status || 'Confirmed';
        closeModal('guest-details-modal');
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast('Please choose a vacant room to check in the guest.', 'info');
        }
        openAssignRoomModal(currentActiveGuest.id, true);
        return;
      }
    }

    const guestId = currentActiveGuest.id;
    const rowSelect = document.getElementById(`select-status-${guestId}`) || document.getElementById(`status-select-${guestId}`);
    if (rowSelect) rowSelect.value = newStatus;
    updateGuestStatus(guestId, newStatus, rowSelect);
  }

  let eadCachedNights = 1;
  function openEditArrivalDatesModal(bookingId) {
    const item = (window.allArrivalGuests || []).find(g => String(g.id) === String(bookingId));
    if (!item) return;

    document.getElementById('ead-booking-id').value = String(bookingId);
    document.getElementById('ead-guest-subtitle').textContent = `${item.guest_name} (${item.reserve_id})`;
    document.getElementById('ead-reserve-date').value = item.reserve_date_iso || '';
    document.getElementById('ead-reserve-time').value = item.reserve_time_24 || '12:00';
    document.getElementById('ead-checkout-date').value = item.checkout_date_iso || '';
    document.getElementById('ead-checkout-time').value = item.checkout_time_24 || '11:00';
    eadCachedNights = Math.max(1, parseInt(item.total_nights || 1, 10));
    updateEditArrivalNightsPreview();

    openModal('edit-arrival-dates-modal');
  }

  function closeEditArrivalDatesModal() {
    closeModal('edit-arrival-dates-modal');
  }

  function onEditArrivalCheckinDateChange() {
    const inVal = document.getElementById('ead-reserve-date')?.value;
    const outEl = document.getElementById('ead-checkout-date');
    if (inVal && outEl) {
      const inDt = new Date(inVal + 'T00:00:00');
      const curOutDt = outEl.value ? new Date(outEl.value + 'T00:00:00') : null;
      if (!curOutDt || curOutDt <= inDt) {
        const nextDt = new Date(inDt.getTime());
        nextDt.setDate(nextDt.getDate() + (eadCachedNights || 1));
        const yyyy = nextDt.getFullYear();
        const mm = String(nextDt.getMonth() + 1).padStart(2, '0');
        const dd = String(nextDt.getDate()).padStart(2, '0');
        outEl.value = `${yyyy}-${mm}-${dd}`;
      }
      outEl.min = inVal;
    }
    updateEditArrivalNightsPreview();
  }

  function updateEditArrivalNightsPreview() {
    const inVal = document.getElementById('ead-reserve-date')?.value;
    const outVal = document.getElementById('ead-checkout-date')?.value;
    const badge = document.getElementById('ead-nights-badge');
    if (!badge) return;
    if (inVal && outVal) {
      const diff = Math.round((new Date(outVal + 'T00:00:00') - new Date(inVal + 'T00:00:00')) / 86400000);
      const nights = Math.max(1, diff);
      if (diff > 0) eadCachedNights = nights;
      badge.textContent = diff <= 0 ? 'Check-out must be after arrival' : `${nights} ${nights === 1 ? 'Night' : 'Nights'}`;
      badge.className = diff <= 0
        ? 'pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bolder pms-bg-rose-600 text-white'
        : 'pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bolder pms-bg-indigo-600 text-white';
    }
  }

  async function submitEditArrivalDates(e) {
    e.preventDefault();
    const bookingId = document.getElementById('ead-booking-id')?.value;
    if (!bookingId) return;

    const reserveDate = document.getElementById('ead-reserve-date')?.value;
    const reserveTime = document.getElementById('ead-reserve-time')?.value || '12:00';
    const checkoutDate = document.getElementById('ead-checkout-date')?.value;
    const checkoutTime = document.getElementById('ead-checkout-time')?.value || '11:00';

    if (!reserveDate || !checkoutDate || checkoutDate <= reserveDate) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast('Check-out date must be after Arrival date.', 'error');
      } else {
        alert('Check-out date must be after Arrival date.');
      }
      return;
    }

    const btn = document.getElementById('ead-submit-btn');
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
    }

    try {
      const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
      const res = await fetch(`{{ url('front-office/arrivals') }}/${bookingId}/dates`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': token,
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          reserve_date: reserveDate,
          reserve_time: reserveTime,
          checkout_date: checkoutDate,
          checkout_time: checkoutTime
        })
      });
      const data = await res.json();
      if (res.ok && data.success) {
        closeEditArrivalDatesModal();
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(data.message || 'Arrival dates updated.', 'success');
        }
        setTimeout(() => {
          window.location.reload();
        }, 400);
      } else {
        const msg = data.message || 'Failed to update arrival dates.';
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'error', title: 'Update Failed', text: msg });
        } else {
          alert(msg);
        }
      }
    } catch (err) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast('Network error while updating dates.', 'error');
      } else {
        alert('Network error while updating dates.');
      }
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
      }
    }
  }

  // Direct Check In button click from inside the Eye Details Modal
  function directCheckinFromModal() {
    if (!currentActiveGuest) return;
    const isLocked = currentActiveGuest.is_locked || ['settlement done', 'checked out'].includes((currentActiveGuest.status || '').toLowerCase());
    if (isLocked) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast(`Reservation is locked in '${currentActiveGuest.status}' status.`, 'warning');
      }
      return;
    }

    const hasUnassigned = !currentActiveGuest.rooms || currentActiveGuest.rooms.length === 0 || currentActiveGuest.rooms.some(r => !r.room_id || r.room_number === 'Unassigned');
    if (hasUnassigned) {
      closeModal('guest-details-modal');
      openAssignRoomModal(currentActiveGuest.id, true);
    } else {
      updateGuestStatus(currentActiveGuest.id, 'Checked In');
    }
  }

  // Render Room-wise Allocated Rooms and Occupants in Modal
  function renderRoomsOccupants(rooms) {
    const container = document.getElementById('mdl-rooms-container');
    if (!container) return;
    if (!rooms || rooms.length === 0) {
      container.innerHTML = '<div class="pms-text-slate-400 pms-text-xs fst-italic pms-p-2-5">No specific room allocated.</div>';
      return;
    }

    let html = '';
    rooms.forEach(r => {
      const isUnassigned = !r.room_id || r.room_number === 'Unassigned';
      const canSwipe = currentActiveGuest && currentActiveGuest.status !== 'Checked Out' && currentActiveGuest.status !== 'Cancelled' && r.room_id;
      const swipeBtnMarkup = canSwipe ? `
        <button type="button" 
                class="btn-room-swipe" 
                onclick="openRoomSwipeModal(${currentActiveGuest ? currentActiveGuest.id : 0}, ${r.room_id}, '${escapeHtml(r.room_number).replace(/'/g, "\\'")}')" 
                title="Swipe / Shift Room ${escapeHtml(r.room_number)}">
          <i class="fa-solid fa-arrow-right-arrow-left"></i> Room Swipe
        </button>
      ` : '';

      const canModify = currentActiveGuest && !['checked out', 'cancelled', 'settlement done'].includes((currentActiveGuest.status || '').toLowerCase());
      const assignOrEditBtnMarkup = canModify ? `
        <button type="button" 
                class="btn-ui-primary pms-text-11px fw-bold pms-px-3 py-1 rounded-2 d-inline-flex align-items-center pms-gap-1-5 ${isUnassigned ? 'pms-bg-amber-500 pms-hover-bg-amber-600 pms-text-slate-900 pms-border-amber-600' : 'pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-border-indigo-700'} pms-cursor-pointer shadow-sm border pms-transition" 
                onclick="closeModal('guest-details-modal'); openAssignRoomModal(${currentActiveGuest ? currentActiveGuest.id : 0}, false)" 
                title="${isUnassigned ? 'Choose a vacant room for this guest' : 'Change Room, Category, Per-Night Rate or Meal Plan'}">
          <i class="fa-solid ${isUnassigned ? 'fa-bed' : 'fa-sliders'}"></i> ${isUnassigned ? 'Choose Room' : 'Edit Room / Tariff / Plan'}
        </button>
      ` : '';

      const rateDisplay = Number(r.rate || (currentActiveGuest ? currentActiveGuest.room_rate : 0) || 0);

      html += `
        <div class="room-alloc-card">
          <div class="room-alloc-header">
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span class="room-tag ${currentActiveGuest ? 'status-' + getStatusBadgeColor(currentActiveGuest.status) : ''}">
                <i class="fa-solid fa-door-open"></i> ${escapeHtml(r.room_number)}
              </span>
              <span class="pms-text-xs fw-bold pms-text-slate-900">Floor ${escapeHtml(r.floor)}</span>
              <span class="pms-text-slate-300">•</span>
              <span class="pms-text-11px pms-text-slate-500 fw-semibold">${escapeHtml(r.category)}</span>
              <span class="pms-text-slate-300">•</span>
              <span class="pms-text-11px pms-text-slate-500">${escapeHtml(r.bedding)}</span>
              ${rateDisplay > 0 ? `
                <span class="pms-text-slate-300">•</span>
                <span class="pms-text-xs font-monospace fw-bold pms-text-indigo-700 pms-bg-indigo-50 border pms-border-indigo-200-80 px-2 pms-py-0-5 rounded-1">
                  ₹ ${rateDisplay.toLocaleString('en-IN')}/night
                </span>
              ` : ''}
            </div>
            <div class="d-flex align-items-center gap-2">
              <span class="pms-text-10px fw-bold pms-bg-indigo-100 pms-text-indigo-700 px-2 pms-py-0-5 rounded-1">
                ${(r.occupants || []).length} Occupant(s)
              </span>
              ${swipeBtnMarkup}
              ${assignOrEditBtnMarkup}
            </div>
          </div>
          <div>
            <div class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase pms-mb-1-5 pms-tracking-wide">
              Registered Occupants in this Room:
            </div>
            <div class="d-flex flex-column gap-1">
      `;

      if (r.occupants && r.occupants.length > 0) {
        r.occupants.forEach(occ => {
          const swipeGuestMarkup = (canSwipe && occ.status !== 'Checked Out') ? `
            <button type="button" 
                    class="btn-room-swipe-mini" 
                    onclick="openRoomSwipeModal(${currentActiveGuest ? currentActiveGuest.id : 0}, ${r.room_id}, '${escapeHtml(r.room_number).replace(/'/g, "\\'")}', ${occ.booking_id})" 
                    title="Swipe / Transfer ${escapeHtml(occ.name)} to another room">
              <i class="fa-solid fa-arrow-right-arrow-left"></i> Shift
            </button>
          ` : '';

          html += `
            <div class="occupant-badge-row">
              <div class="d-flex align-items-center pms-gap-1-5">
                <i class="fa-solid ${occ.is_primary ? 'fa-star' : 'fa-user'} ${occ.is_primary ? 'pms-text-amber-500' : 'pms-text-slate-400'}"></i>
                <strong class="pms-text-slate-800">${escapeHtml(occ.name)}</strong>
                ${occ.is_primary ? '<span class="pms-bg-amber-100 pms-text-amber-800 pms-text-9px fw-bold pms-px-1-5 pms-py-0-5 rounded-1">Primary</span>' : ''}
              </div>
              <div class="d-flex align-items-center pms-gap-2-5 pms-text-slate-500 font-monospace pms-text-11px flex-wrap">
                <span><i class="fa-solid fa-phone pms-text-9px pms-text-emerald-500"></i> ${escapeHtml(occ.mobile)}</span>
                <span class="pms-text-slate-300">•</span>
                <span>${escapeHtml(occ.id_card_type)}: ${escapeHtml(occ.id_card_number)}</span>
                <span class="pms-text-slate-300">•</span>
                <span class="status-badge ${getStatusBadgeColor(occ.status || 'Confirmed')} pms-text-9px pms-py-0-5 px-2 fw-bold rounded-1">
                  <i class="fa-solid fa-circle pms-text-5px"></i> ${escapeHtml(occ.status || 'Confirmed')}
                </span>
                ${swipeGuestMarkup}
              </div>
            </div>
          `;
        });
      } else {
        html += '<div class="pms-text-xs pms-text-slate-400 p-1">No occupants assigned yet.</div>';
      }

      html += `
            </div>
          </div>
        </div>
      `;
    });

    container.innerHTML = html;
  }

  // Open Uniform Guest Details Modal (Without Payments Details, With Room-Wise Occupants & Meal Plan)
  function openGuestDetailsModal(g) {
    if (!g) return;
    currentActiveGuest = g;

    // Header info
    document.getElementById('mdl-guest-name').textContent = g.guest_name || 'Guest Details';
    document.getElementById('mdl-reserve-id').textContent = g.reserve_id || '-';
    document.getElementById('mdl-folio-number').textContent = g.folio_number || '-';

    const statusBadge = document.getElementById('mdl-status-badge');
    statusBadge.textContent = g.status || 'Confirmed';
    statusBadge.className = `status-badge ${getStatusBadgeColor(g.status)}`;

    // Top Highlight Info
    const hlRooms = (g.rooms || []).map(r => `${r.room_number} (Floor ${r.floor} • ${r.category})`).join(' • ');
    document.getElementById('mdl-highlight-rooms').textContent = hlRooms || 'Unassigned';

    const elTotalGuests = document.getElementById('mdl-total-guests');
    if (elTotalGuests) {
      const roomCnt = (g.rooms || []).length;
      const childStr = Number(g.total_children_count || 0) > 0 ? ` + ${g.total_children_count} Child` : '';
      elTotalGuests.textContent = `${g.total_guests_count || 1} Person(s)${childStr} (${roomCnt} Room(s))`;
    }

    const elPlan = document.getElementById('mdl-plan-name');
    const formatArrivalMealPlanHtml = (name, price, origPrice) => {
      if (!name) return 'Room Only (EP)';
      const clean = String(name).trim();
      const lower = clean.toLowerCase();
      const effPrice = Number(price || 0);
      const original = Number(origPrice !== undefined ? origPrice : effPrice);
      if (lower === 'none' || lower === 'no meal plan' || lower === 'room only (ep)' || lower === 'ep' || (effPrice <= 0 && original <= 0)) {
        return typeof escapeHtml === 'function' ? escapeHtml(clean) : clean;
      }
      const escName = typeof escapeHtml === 'function' ? escapeHtml(clean) : clean;
      if (original > effPrice) {
        return `${escName} (+<span class="text-decoration-line-through pms-opacity-65 me-1">₹${original.toLocaleString('en-IN')}</span><strong>₹${effPrice.toLocaleString('en-IN')}</strong>)`;
      }
      if (effPrice > 0) {
        return `${escName} (+₹${effPrice.toLocaleString('en-IN')})`;
      }
      return escName;
    };
    if (elPlan) {
      elPlan.innerHTML = formatArrivalMealPlanHtml(g.plan_name, g.plan_price, g.plan_original_price);
    }

    const elNights = document.getElementById('mdl-total-nights');
    if (elNights) {
      elNights.textContent = `${g.total_nights || 1} Night(s) Stay`;
    }

    const elResMode = document.getElementById('mdl-reservation-mode');
    if (elResMode) {
      elResMode.textContent = g.reservation_mode || 'Front Desk';
    }

    // Profile Card (Primary Guest)
    document.getElementById('mdl-card-name').textContent = g.guest_name || '-';
    document.getElementById('mdl-card-phone').textContent = g.mobile || 'N/A';
    document.getElementById('mdl-card-email').textContent = g.email || 'N/A';
    document.getElementById('mdl-card-city').textContent = g.city || 'N/A';
    document.getElementById('mdl-card-address').textContent = g.guest_address || 'N/A';
    document.getElementById('mdl-card-nationality').textContent = g.nationality || 'Indian';
    document.getElementById('mdl-card-idproof').textContent = (g.id_card_type && g.id_card_type !== 'N/A') ? `${g.id_card_type}: ${g.id_card_number}` : (g.id_card_number || 'N/A');
    document.getElementById('mdl-card-regtype').textContent = g.registration_type || 'Regular';

    const privRow = document.getElementById('mdl-card-privilege-row');
    if (g.has_privilege_card && g.privilege_card_no && g.privilege_card_no !== 'N/A') {
      privRow.style.display = 'flex';
      document.getElementById('mdl-card-privilege').textContent = g.privilege_card_no;
    } else {
      privRow.style.display = 'none';
    }

    // Stay Card
    document.getElementById('mdl-card-checkin').textContent = `${g.reserve_date || 'N/A'} (${g.reserve_time || ''})`;
    document.getElementById('mdl-card-checkout').textContent = `${g.checkout_date || 'N/A'} (${g.checkout_time || ''})`;
    document.getElementById('mdl-card-duration').textContent = `${g.total_nights || 1} Night(s) Stay`;
    document.getElementById('mdl-card-resmode').textContent = g.reservation_mode || 'Front Desk';
    document.getElementById('mdl-card-mealplan').innerHTML = formatArrivalMealPlanHtml(g.plan_name, g.plan_price, g.plan_original_price);

    // Corporate Card
    const corpSection = document.getElementById('mdl-corporate-card-section');
    if (g.company && g.company.name) {
      corpSection.style.display = 'block';
      document.getElementById('mdl-company-name').textContent = g.company.name;
      document.getElementById('mdl-company-gstin').textContent = g.company.gstin || 'N/A';
      const discText = g.company.discount_type === 'amount' 
        ? `₹ ${Number(g.company.discount_value || 0).toLocaleString('en-IN')}` 
        : `${g.company.discount_value || 0}% Corporate Discount`;
      document.getElementById('mdl-company-discount').textContent = discText;
    } else {
      corpSection.style.display = 'none';
    }

    // Populate Pricing & Billing Breakdown Card (SGST 2.5% + CGST 2.5%)
    const elRoomRate = document.getElementById('mdl-stat-room-rate');
    const elGross = document.getElementById('mdl-stat-gross');
    const elAdvance = document.getElementById('mdl-stat-advance');
    const elBalance = document.getElementById('mdl-stat-balance');
    const elBillNights = document.getElementById('mdl-bill-nights');
    const elBillTariff = document.getElementById('mdl-bill-room-tariff');
    const elBillMealName = document.getElementById('mdl-bill-meal-name');
    const elBillMealAmount = document.getElementById('mdl-bill-meal-amount');
    const elBillDiscRow = document.getElementById('mdl-bill-discount-row');
    const elBillDiscount = document.getElementById('mdl-bill-discount');
    const elBillCgst = document.getElementById('mdl-bill-cgst');
    const elBillSgst = document.getElementById('mdl-bill-sgst');
    const elBillPayable = document.getElementById('mdl-bill-payable');
    const elBillAdvance = document.getElementById('mdl-bill-advance');
    const elBillBalance = document.getElementById('mdl-bill-balance');

    const nights = Number(g.total_nights || 1);
    const roomRate = Number(g.room_rate || (g.rooms && g.rooms[0] ? g.rooms[0].rate : 0) || 0);
    const roomTariff = roomRate * nights;
    const planPrice = Number(g.plan_price || 0);
    const planTotal = planPrice * nights;
    const grossTotal = Number(g.total_amount > 0 ? g.total_amount : (roomTariff + planTotal));
    const advancePaid = Number(g.advance_amount || 0);
    const payableAmount = Number(g.payable_amount > 0 ? g.payable_amount : grossTotal);
    const balanceDue = Number(g.balance !== undefined ? g.balance : Math.max(0, payableAmount - advancePaid));
    const discountAmt = Number(g.discount_amount || 0);
    const cgstAmt = Number(g.cgst_amount !== undefined ? g.cgst_amount : (g.gst_amount ? (Math.round((g.gst_amount / 2) * 100) / 100) : 0));
    const sgstAmt = Number(g.sgst_amount !== undefined ? g.sgst_amount : cgstAmt);

    if (elRoomRate) elRoomRate.textContent = `₹ ${roomRate.toLocaleString('en-IN', {minimumFractionDigits: 2})}`;
    if (elGross) elGross.textContent = `₹ ${grossTotal.toLocaleString('en-IN', {minimumFractionDigits: 2})}`;
    if (elAdvance) elAdvance.textContent = `₹ ${advancePaid.toLocaleString('en-IN', {minimumFractionDigits: 2})}`;
    if (elBalance) elBalance.textContent = `₹ ${balanceDue.toLocaleString('en-IN', {minimumFractionDigits: 2})}`;

    if (elBillNights) elBillNights.textContent = nights;
    if (elBillTariff) elBillTariff.textContent = `₹ ${roomTariff.toLocaleString('en-IN', {minimumFractionDigits: 2})}`;
    if (elBillMealName) elBillMealName.textContent = g.plan_name || 'Room Only (EP)';
    if (elBillMealAmount) elBillMealAmount.textContent = `+ ₹ ${planTotal.toLocaleString('en-IN', {minimumFractionDigits: 2})}`;
    
    if (elBillDiscRow && elBillDiscount) {
      if (discountAmt > 0) {
        elBillDiscRow.classList.remove('d-none');
        elBillDiscount.textContent = `- ₹ ${discountAmt.toLocaleString('en-IN', {minimumFractionDigits: 2})}`;
      } else {
        elBillDiscRow.classList.add('d-none');
      }
    }

    if (elBillCgst) elBillCgst.textContent = `+ ₹ ${cgstAmt.toLocaleString('en-IN', {minimumFractionDigits: 2})}`;
    if (elBillSgst) elBillSgst.textContent = `+ ₹ ${sgstAmt.toLocaleString('en-IN', {minimumFractionDigits: 2})}`;
    if (elBillPayable) elBillPayable.textContent = `₹ ${payableAmount.toLocaleString('en-IN', {minimumFractionDigits: 2})}`;
    if (elBillAdvance) elBillAdvance.textContent = `- ₹ ${advancePaid.toLocaleString('en-IN', {minimumFractionDigits: 2})}`;
    if (elBillBalance) elBillBalance.textContent = `₹ ${balanceDue.toLocaleString('en-IN', {minimumFractionDigits: 2})}`;

    // Render Allocated Rooms and Registered Occupants Room-Wise
    renderRoomsOccupants(g.rooms || []);

    // Configure quick status changer vs locked badge in modal footer
    const isLocked = g.is_locked || ['settlement done', 'checked out'].includes((g.status || '').toLowerCase());
    const modalSelect = document.getElementById('mdl-quick-status-select');
    const lockedIndicator = document.getElementById('mdl-status-locked-indicator');
    const lockedText = document.getElementById('mdl-status-locked-text');
    const gotoCrmBtn = document.getElementById('mdl-btn-goto-crm');

    if (gotoCrmBtn) {
      gotoCrmBtn.style.display = 'inline-flex';
      gotoCrmBtn.href = `{{ url('front-office/guest') }}?search=${encodeURIComponent(g.raw_name || g.mobile || '')}`;
    }

    if (isLocked) {
      if (modalSelect) modalSelect.style.display = 'none';
      if (lockedIndicator) {
        lockedIndicator.style.display = 'inline-flex';
        lockedIndicator.className = `badge-locked ${g.status === 'Settlement Done' ? 'settled' : ''}`;
        if (lockedText) lockedText.textContent = `${g.status} (Locked)`;
      }
    } else {
      if (modalSelect) {
        modalSelect.style.display = 'inline-block';
        modalSelect.value = g.status || 'Confirmed';
        modalSelect.disabled = false;
        modalSelect.title = 'Change Reservation Status';
      }
      if (lockedIndicator) {
        lockedIndicator.style.display = 'none';
      }
    }

    // Toggle direct checkin button visibility
    const directCheckinBtn = document.getElementById('mdl-btn-direct-checkin');
    if (directCheckinBtn) {
      if (isLocked || ['checked in', 'stay over', 'checked out', 'settlement done', 'cancelled'].includes((g.status || '').toLowerCase())) {
        directCheckinBtn.style.display = 'none';
      } else {
        directCheckinBtn.style.display = 'inline-flex';
      }
    }

    // Reset scroll position to top
    const modalBody = document.getElementById('arrival-modal-body');
    if (modalBody) {
      modalBody.scrollTop = 0;
    }

    // Show modal
    openModal('guest-details-modal');
  }

  // Backdrop and Escape listeners
  document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('guest-details-modal')?.addEventListener('click', function(e) {
      if (e.target === this) {
        closeModal('guest-details-modal');
      }
    });

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        const previewModal = document.getElementById('share-bill-preview-modal');
        if (previewModal && previewModal.classList.contains('open')) {
          return;
        }
        const shareModal = document.getElementById('share-guest-modal');
        if (shareModal && shareModal.classList.contains('open')) {
          return;
        }
        const swipeModal = document.getElementById('room-swipe-modal');
        if (swipeModal && (swipeModal.classList.contains('open') || swipeModal.style.display === 'flex')) {
          closeRoomSwipeModal();
          return;
        }
        const assignModal = document.getElementById('assign-room-modal');
        if (assignModal && (assignModal.classList.contains('open') || assignModal.style.display === 'flex')) {
          closeAssignRoomModal();
          return;
        }
        closeModal('guest-details-modal');
      }
    });

    // Render table on initial load
    renderTable();
  });

  // Print Guest Dossier (Clean Isolated Printable Document)
  function printGuestDossier() {
    if (!currentActiveGuest) return;
    const g = currentActiveGuest;

    const nights = Number(g.total_nights || 1);
    const roomRate = Number(g.room_rate || (g.rooms && g.rooms[0] ? g.rooms[0].rate : 0) || 0);
    const roomTariff = roomRate * nights;
    const planPrice = Number(g.plan_price || 0);
    const planTotal = planPrice * nights;
    const subtotal = roomTariff + planTotal;
    const grossTotal = Number(g.total_amount > 0 ? g.total_amount : subtotal);
    const discountAmt = Number(g.discount_amount || 0);
    const taxable = Math.max(0, grossTotal - discountAmt);
    const cgstAmt = Number(g.cgst_amount !== undefined ? g.cgst_amount : (g.gst_amount ? Math.round((g.gst_amount / 2) * 100) / 100 : Math.round((taxable * 0.025) * 100) / 100));
    const sgstAmt = Number(g.sgst_amount !== undefined ? g.sgst_amount : cgstAmt);
    const totalGst = cgstAmt + sgstAmt;
    const payableAmount = Number(g.payable_amount > 0 ? g.payable_amount : (taxable + totalGst));
    const advancePaid = Number(g.advance_amount || 0);
    const balanceDue = Number(g.balance !== undefined ? g.balance : Math.max(0, payableAmount - advancePaid));

    let roomsHtml = '';
    (g.rooms || []).forEach(r => {
      const isUnassigned = !r.room_id || r.room_number === 'Unassigned';
      const rNum = isUnassigned ? 'Unassigned' : r.room_number;
      const rateStr = r.rate > 0 ? `₹ ${Number(r.rate).toLocaleString('en-IN')}/night` : (roomRate > 0 ? `₹ ${roomRate.toLocaleString('en-IN')}/night` : '');

      roomsHtml += `
        <div class="room-box">
          <div class="room-box-header">
            <div>
              <strong>${isUnassigned ? 'Room: Unassigned' : 'Room ' + escapeHtml(rNum)}</strong>
              <span class="text-muted">(Floor ${escapeHtml(r.floor)} • ${escapeHtml(r.category)} • ${escapeHtml(r.bedding)})</span>
            </div>
            ${rateStr ? `<div class="font-monospace fw-bold">${rateStr}</div>` : ''}
          </div>
          <table class="items-table">
            <thead>
              <tr>
                <th style="width: 35%;">Registered Occupant</th>
                <th style="width: 25%;">Phone / Mobile</th>
                <th style="width: 25%;">Identity Proof</th>
                <th style="width: 15%; text-align: center;">Role</th>
              </tr>
            </thead>
            <tbody>
              ${(r.occupants || []).map(occ => `
                <tr>
                  <td><strong>${escapeHtml(occ.name)}</strong></td>
                  <td class="font-monospace">${escapeHtml(occ.mobile || 'N/A')}</td>
                  <td>${escapeHtml(occ.id_card_type || 'ID')}: <span class="font-monospace">${escapeHtml(occ.id_card_number || 'N/A')}</span></td>
                  <td style="text-align: center;"><span class="badge ${occ.is_primary ? 'badge-primary' : 'badge-sub'}">${occ.is_primary ? 'Primary' : 'Occupant'}</span></td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      `;
    });

    const reportHtml = `
      <div class="dossier-print-wrap">
        
        <!-- Header -->
        <div class="header">
          <div class="brand">HOTEL SAGAR SONNET</div>
          <div class="subtitle">Front Desk Management System • Guest Arrival Dossier &amp; Registration Card</div>
          <div class="address">Station Road, Purulia, West Bengal • Official Verification System</div>
        </div>

        <!-- Info Strip -->
        <div class="info-strip">
          <div><span class="text-muted">RESERVATION REF:</span> <strong class="font-monospace">${escapeHtml(g.reserve_id)}</strong></div>
          <div><span class="text-muted">FOLIO NUMBER:</span> <strong class="font-monospace">${escapeHtml(g.folio_number)}</strong></div>
          <div><span class="text-muted">STATUS:</span> <span class="badge-status">${escapeHtml(g.status || 'Confirmed')}</span></div>
        </div>

        <!-- Two Columns: Guest Details & Stay Details -->
        <div class="grid-2">
          
          <!-- Primary Guest Profile -->
          <div class="section">
            <div class="section-title">Primary Guest Profile</div>
            <table class="data-table">
              <tr><td class="data-label">Full Name:</td><td class="data-val">${escapeHtml(g.guest_name)}</td></tr>
              <tr><td class="data-label">Mobile Number:</td><td class="data-val font-monospace">${escapeHtml(g.mobile || 'N/A')}</td></tr>
              <tr><td class="data-label">Email Address:</td><td class="data-val">${escapeHtml(g.email || 'N/A')}</td></tr>
              <tr><td class="data-label">Address / City:</td><td class="data-val">${escapeHtml(g.guest_address || '')} ${escapeHtml(g.city || 'N/A')}</td></tr>
              <tr><td class="data-label">Nationality:</td><td class="data-val">${escapeHtml(g.nationality || 'Indian')}</td></tr>
              <tr><td class="data-label">Identity Proof:</td><td class="data-val">${escapeHtml(g.id_card_type || 'ID')}: <span class="font-monospace">${escapeHtml(g.id_card_number || 'N/A')}</span></td></tr>
              <tr><td class="data-label">Registration Type:</td><td class="data-val">${escapeHtml(g.registration_type || 'Regular')}</td></tr>
              ${g.company ? `
                <tr><td class="data-label">Corporate / Co:</td><td class="data-val"><strong>${escapeHtml(g.company.name)}</strong> (GSTIN: ${escapeHtml(g.company.gstin || 'N/A')})</td></tr>
              ` : ''}
            </table>
          </div>

          <!-- Stay & Accommodation Info -->
          <div class="section">
            <div class="section-title">Stay &amp; Reservation Details</div>
            <table class="data-table">
              <tr><td class="data-label">Scheduled Check-In:</td><td class="data-val font-monospace">${escapeHtml(g.reserve_date)} (${escapeHtml(g.reserve_time)})</td></tr>
              <tr><td class="data-label">Scheduled Check-Out:</td><td class="data-val font-monospace">${escapeHtml(g.checkout_date)} (${escapeHtml(g.checkout_time)})</td></tr>
              <tr><td class="data-label">Stay Duration:</td><td class="data-val"><strong>${nights} Night(s) Stay</strong></td></tr>
              <tr><td class="data-label">Meal Plan:</td><td class="data-val fw-bold" style="color: #c2410c;">${escapeHtml(g.plan_name || 'Room Only (EP)')}</td></tr>
              <tr><td class="data-label">Reservation Mode:</td><td class="data-val">${escapeHtml(g.reservation_mode || 'Front Desk')}</td></tr>
              <tr><td class="data-label">Total Occupants:</td><td class="data-val">${escapeHtml(g.total_guests_count || 1)} Person(s)${Number(g.total_children_count || 0) > 0 ? ` + ${escapeHtml(g.total_children_count)} Child` : ''}</td></tr>
              <tr><td class="data-label">Payment Mode:</td><td class="data-val">${escapeHtml(g.payment_mode || 'Cash / Direct')}</td></tr>
            </table>
          </div>

        </div>

        <!-- Allocated Rooms & Occupants -->
        <div class="section">
          <div class="section-title">Allocated Room(s) &amp; Registered Occupants</div>
          <div style="padding: 8px 10px;">
            ${roomsHtml || '<div style="color:#64748b; font-size:10px;">No room allocated yet.</div>'}
          </div>
        </div>

        <!-- Pricing & Billing Breakdown -->
        <div class="section">
          <div class="section-title">Pricing &amp; Billing Breakdown (SGST 2.5% + CGST 2.5% - Total 5% GST)</div>
          <div style="padding: 8px 12px;">
            <div class="billing-row">
              <span class="text-muted">Per-Night Room Rent:</span>
              <strong class="font-monospace">₹ ${roomRate.toLocaleString('en-IN', {minimumFractionDigits: 2})}</strong>
            </div>
            <div class="billing-row">
              <span class="text-muted">Room Rent Tariff (${nights} Night(s)):</span>
              <strong class="font-monospace">₹ ${roomTariff.toLocaleString('en-IN', {minimumFractionDigits: 2})}</strong>
            </div>
            <div class="billing-row">
              <span class="text-muted">Meal Plan Charges (${escapeHtml(g.plan_name || 'Room Only (EP)')}):</span>
              <strong class="font-monospace" style="color: #c2410c;">+ ₹ ${planTotal.toLocaleString('en-IN', {minimumFractionDigits: 2})}</strong>
            </div>
            <div class="billing-row border-top" style="font-weight: 700;">
              <span>Subtotal (Room + Meal Plan):</span>
              <strong class="font-monospace">₹ ${subtotal.toLocaleString('en-IN', {minimumFractionDigits: 2})}</strong>
            </div>
            ${discountAmt > 0 ? `
              <div class="billing-row" style="color: #047857; font-weight: 700;">
                <span>Less Special Discount:</span>
                <strong class="font-monospace">- ₹ ${discountAmt.toLocaleString('en-IN', {minimumFractionDigits: 2})}</strong>
              </div>
            ` : ''}
            <div class="billing-row" style="color: #4338ca; font-weight: 700;">
              <span>CGST (2.5%):</span>
              <strong class="font-monospace">+ ₹ ${cgstAmt.toLocaleString('en-IN', {minimumFractionDigits: 2})}</strong>
            </div>
            <div class="billing-row" style="color: #4338ca; font-weight: 700;">
              <span>SGST (2.5%):</span>
              <strong class="font-monospace">+ ₹ ${sgstAmt.toLocaleString('en-IN', {minimumFractionDigits: 2})}</strong>
            </div>
            <div class="billing-row grand-total">
              <span>Grand Total Net Payable:</span>
              <strong class="font-monospace" style="color: #1e1b4b; font-size: 13px;">₹ ${payableAmount.toLocaleString('en-IN', {minimumFractionDigits: 2})}</strong>
            </div>
            <div class="billing-row" style="color: #047857; font-weight: 700;">
              <span>Less Advance Deposit Paid:</span>
              <strong class="font-monospace">- ₹ ${advancePaid.toLocaleString('en-IN', {minimumFractionDigits: 2})}</strong>
            </div>
            <div class="billing-row border-top" style="color: #b91c1c; font-weight: 900; font-size: 12px;">
              <span>Net Balance Due at Checkout:</span>
              <strong class="font-monospace">₹ ${balanceDue.toLocaleString('en-IN', {minimumFractionDigits: 2})}</strong>
            </div>
          </div>
        </div>

        <!-- Hotel Guest Declaration -->
        <div class="declaration">
          <strong>Guest Declaration:</strong> I hereby declare that the details provided above are true and accurate. I agree to abide by the hotel rules, regulations, and payment policies. All outstanding room tariffs, restaurant dining, and extra service bills will be settled prior to or upon departure.
        </div>

        <!-- Signatures & Verification -->
        <div class="signatures">
          <div class="sign-box">
            <div class="sign-line"></div>
            <div class="sign-label">Guest Signature</div>
            <div class="sign-sub">${escapeHtml(g.guest_name)}</div>
          </div>
          <div class="sign-box" style="width: 140px;">
            <div class="seal-box">
              OFFICIAL VERIFICATION<br>
              HOTEL SAGAR SONNET
            </div>
          </div>
          <div class="sign-box">
            <div class="sign-line"></div>
            <div class="sign-label">Front Desk Officer / Manager</div>
            <div class="sign-sub">Signature &amp; Verification</div>
          </div>
        </div>

      </div>
    `;

    // Isolated Hidden Iframe for printing - eliminates any background page or modal leakage
    let iframe = document.getElementById('dossier-print-frame');
    if (iframe) {
      iframe.parentNode.removeChild(iframe);
    }
    iframe = document.createElement('iframe');
    iframe.id = 'dossier-print-frame';
    iframe.style.position = 'fixed';
    iframe.style.right = '0';
    iframe.style.bottom = '0';
    iframe.style.width = '0';
    iframe.style.height = '0';
    iframe.style.border = '0';
    iframe.style.visibility = 'hidden';
    document.body.appendChild(iframe);

    const doc = iframe.contentWindow.document;
    doc.open();
    doc.write('<!DOCTYPE html><html><head><title>Arrival Dossier - ' + escapeHtml(g.guest_name || 'Guest') + ' - Hotel Sagar Sonnet<' + '/title><' + '/head><body><' + '/body><' + '/html>');
    doc.close();

    const styleEl = doc.createElement('style');
    styleEl.textContent = getArrivalDossierPrintStyles();
    doc.head.appendChild(styleEl);

    doc.body.innerHTML = reportHtml;

    setTimeout(function() {
      iframe.contentWindow.focus();
      iframe.contentWindow.print();
      setTimeout(function() {
        if (iframe && iframe.parentNode) {
          iframe.parentNode.removeChild(iframe);
        }
      }, 4000);
    }, 350);
  }

  function getArrivalDossierPrintStyles() {
    return `
      @page {
        size: A4 portrait;
        margin: 10mm 12mm;
      }
      * {
        box-sizing: border-box;
      }
      body {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        color: #0f172a;
        background: #ffffff;
        margin: 0;
        padding: 0;
        font-size: 10px;
        line-height: 1.4;
      }
      .dossier-print-wrap {
        width: 100%;
        max-width: 100%;
      }
      .header {
        text-align: center;
        border-bottom: 2px solid #0f172a;
        padding-bottom: 6px;
        margin-bottom: 8px;
      }
      .brand {
        font-size: 18px;
        font-weight: 900;
        color: #1e1b4b;
        letter-spacing: 1px;
        text-transform: uppercase;
      }
      .subtitle {
        font-size: 10px;
        font-weight: 700;
        color: #4338ca;
        text-transform: uppercase;
        margin-top: 1px;
      }
      .address {
        font-size: 8.5px;
        color: #64748b;
        margin-top: 1px;
      }
      .info-strip {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 5px;
        padding: 5px 10px;
        font-size: 9.5px;
        font-weight: 700;
        margin-bottom: 8px;
      }
      .badge-status {
        padding: 2px 7px;
        border-radius: 3px;
        background: #e0e7ff;
        color: #3730a3;
        font-size: 9px;
        font-weight: 800;
      }
      .grid-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        margin-bottom: 8px;
      }
      .section {
        border: 1px solid #cbd5e1;
        border-radius: 5px;
        margin-bottom: 8px;
        overflow: hidden;
        page-break-inside: avoid;
      }
      .section-title {
        background: #f1f5f9;
        border-bottom: 1px solid #cbd5e1;
        padding: 4px 8px;
        font-size: 9.5px;
        font-weight: 800;
        color: #1e293b;
        text-transform: uppercase;
        letter-spacing: 0.3px;
      }
      .data-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 9.5px;
      }
      .data-table td {
        padding: 3px 6px;
        vertical-align: top;
      }
      .data-table tr:not(:last-child) td {
        border-bottom: 1px solid #f1f5f9;
      }
      .data-label {
        color: #64748b;
        font-weight: 600;
        width: 38%;
      }
      .data-val {
        color: #0f172a;
        font-weight: 700;
      }
      .font-monospace {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
      }
      .fw-bold {
        font-weight: 700;
      }
      .text-muted {
        color: #64748b;
      }
      .room-box {
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        padding: 5px;
        margin-bottom: 5px;
        background: #fafafa;
      }
      .room-box-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 4px;
        font-size: 9.5px;
      }
      .items-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 9px;
        background: #ffffff;
      }
      .items-table th {
        background: #f1f5f9;
        color: #475569;
        font-weight: 800;
        text-transform: uppercase;
        font-size: 8px;
        padding: 3px 5px;
        border: 1px solid #e2e8f0;
        text-align: left;
      }
      .items-table td {
        padding: 3px 5px;
        border: 1px solid #e2e8f0;
      }
      .badge {
        padding: 1px 4px;
        border-radius: 3px;
        font-size: 8px;
        font-weight: 700;
        text-transform: uppercase;
      }
      .badge-primary {
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fde68a;
      }
      .badge-sub {
        background: #f1f5f9;
        color: #475569;
      }
      .billing-row {
        display: flex;
        justify-content: space-between;
        padding: 2.5px 0;
        font-size: 9.5px;
      }
      .billing-row.border-t {
        border-top: 1px solid #cbd5e1;
        padding-top: 4px;
        margin-top: 2px;
      }
      .billing-row.grand-total {
        border-top: 2px solid #0f172a;
        font-size: 11px;
        font-weight: 900;
        color: #1e1b4b;
        padding-top: 4px;
      }
      .declaration {
        font-size: 8px;
        color: #64748b;
        line-height: 1.35;
        margin-top: 6px;
        border: 1px dashed #cbd5e1;
        padding: 5px 8px;
        border-radius: 4px;
        background: #fafafa;
      }
      .signatures {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin-top: 20px;
        padding-top: 4px;
        page-break-inside: avoid;
      }
      .sign-box {
        text-align: center;
        width: 190px;
      }
      .sign-line {
        border-bottom: 1px solid #0f172a;
        height: 20px;
        margin-bottom: 4px;
      }
      .sign-label {
        font-size: 9.5px;
        font-weight: 800;
        color: #0f172a;
      }
      .sign-sub {
        font-size: 8px;
        color: #64748b;
      }
      .seal-box {
        border: 1px dashed #cbd5e1;
        border-radius: 4px;
        padding: 6px;
        text-align: center;
        font-size: 7.5px;
        font-weight: 800;
        color: #94a3b8;
        letter-spacing: 0.5px;
      }
    `;
  }

  /* ========================================================================= */
  /* ROOM SWIPE / TRANSFER FUNCTIONALITY                                       */
  /* ========================================================================= */
  let currentSwipeData = null;

  function openRoomSwipeModal(bookingId, fromRoomId, fromRoomNumber, specificBookingId = null) {
    const modalEl = document.getElementById('room-swipe-modal');
    if (!modalEl) return;

    modalEl.classList.add('open');
    modalEl.style.setProperty('display', 'flex', 'important');
    modalEl.style.setProperty('visibility', 'visible', 'important');
    modalEl.style.setProperty('opacity', '1', 'important');
    modalEl.style.setProperty('z-index', '100150', 'important');

    const loadingEl = document.getElementById('rswipe-loading');
    const contentEl = document.getElementById('rswipe-content');
    if (loadingEl) loadingEl.style.display = 'flex';
    if (contentEl) contentEl.style.display = 'none';

    document.getElementById('rswipe-target-room-select').innerHTML = '<option value="">-- Choose Vacant Room --</option>';
    document.getElementById('rswipe-occupants-list').innerHTML = '';

    fetch(`{{ url('front-office/room-swipe/available-rooms') }}?booking_id=${bookingId}&from_room_id=${fromRoomId}`, {
      headers: { 'Accept': 'application/json' }
    })
    .then(res => res.json())
    .then(data => {
      if (!data.success) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: 'Room Swipe Unavailable',
            text: data.message || 'Could not load room shift information.',
            confirmButtonColor: '#4338ca'
          });
        } else {
          alert(data.message || 'Could not load room shift information.');
        }
        closeRoomSwipeModal();
        return;
      }

      currentSwipeData = data;

      document.getElementById('rswipe-master-booking-id').value = data.master_booking_id;
      document.getElementById('rswipe-from-room-id').value = data.from_room ? data.from_room.id : fromRoomId;
      document.getElementById('rswipe-old-rate').value = data.from_room ? data.from_room.rate : 0;
      document.getElementById('rswipe-checkout-date').value = data.checkout_date || '';

      document.getElementById('rswipe-reserve-id').textContent = data.reserve_id;
      document.getElementById('rswipe-stay-dates').textContent = `${data.checkin_date || 'N/A'} → ${data.checkout_date || 'N/A'}`;
      document.getElementById('rswipe-from-room-num').textContent = data.from_room ? ('R' + data.from_room.room_number) : (fromRoomNumber || 'N/A');
      document.getElementById('rswipe-from-room-meta').textContent = data.from_room ? `Floor ${data.from_room.floor} • ${data.from_room.category}` : '';
      document.getElementById('rswipe-from-room-rate').textContent = formatINR(data.from_room ? data.from_room.rate : 0);
      document.getElementById('rswipe-prev-src-room').textContent = data.from_room ? data.from_room.room_number : fromRoomNumber;
      document.getElementById('rswipe-hk-room-name').textContent = data.from_room ? data.from_room.room_number : fromRoomNumber;

      const transferDateInput = document.getElementById('rswipe-transfer-date');
      transferDateInput.value = data.transfer_date;
      if (data.checkin_date) transferDateInput.min = data.checkin_date;
      if (data.checkout_date) transferDateInput.max = data.checkout_date;

      document.getElementById('rswipe-past-nights').textContent = data.past_nights;
      document.getElementById('rswipe-rem-nights').textContent = data.remaining_nights;
      document.getElementById('rswipe-prev-rem-n').textContent = data.remaining_nights;

      const occList = document.getElementById('rswipe-occupants-list');
      let occHtml = '';
      (data.occupants || []).forEach(occ => {
        const isSelected = (!specificBookingId || Number(occ.booking_id) === Number(specificBookingId));
        occHtml += `
          <label class="swipe-occ-item d-flex align-items-center justify-content-between pms-py-1-5 pms-px-3 bg-white border pms-border-slate-200 rounded-2 pms-cursor-pointer pms-hover-bg-slate-50 pms-transition">
            <div class="d-flex align-items-center gap-2">
              <input type="checkbox" name="rswipe_occupants[]" value="${occ.booking_id}" class="rswipe-occ-chk pms-w-3-5 pms-h-3-5 pms-accent-indigo-600" ${isSelected ? 'checked' : ''} onchange="calculateSwipePricing()">
              <span class="fw-bold pms-text-slate-900 pms-text-xs">${escapeHtml(occ.guest_name)}</span>
              ${occ.is_primary ? '<span class="pms-bg-amber-100 pms-text-amber-800 pms-text-9px fw-bold pms-px-1-5 pms-py-0-5 rounded-1">Primary</span>' : ''}
            </div>
            <div class="pms-text-11px pms-text-slate-500 font-monospace">
              <i class="fa-solid fa-phone pms-text-9px pms-text-emerald-500"></i> ${escapeHtml(occ.mobile)}
            </div>
          </label>
        `;
      });
      occList.innerHTML = occHtml || '<div class="pms-text-xs pms-text-slate-400 pms-p-1-5">No occupants found in this room.</div>';

      const selectAllChk = document.getElementById('rswipe-select-all-occ');
      if (selectAllChk) selectAllChk.checked = !specificBookingId;

      populateSwipeAvailableRooms(data.available_rooms || []);

      if (loadingEl) loadingEl.style.display = 'none';
      if (contentEl) contentEl.style.display = 'flex';

      const prevRoomRateInp = document.getElementById('rswipe-new-rate-input');
      if (prevRoomRateInp && data.from_room && data.from_room.rate !== undefined) {
        prevRoomRateInp.value = Number(data.from_room.rate || 0);
      }

      calculateSwipePricing();
    })
    .catch(err => {
      console.error(err);
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'error',
          title: 'Connection Error',
          text: 'Failed to communicate with hotel server.',
          confirmButtonColor: '#4338ca'
        });
      } else {
        alert('Failed to communicate with hotel server.');
      }
      closeRoomSwipeModal();
    });
  }

  function populateSwipeAvailableRooms(rooms) {
    const $select = $('#rswipe-target-room-select');
    if ($select.data('select2')) {
      $select.select2('destroy');
    }

    $select.empty();
    $select.append('<option value="">-- Search & Choose Available Room --</option>');

    const availList = rooms || [];
    const availBadge = document.getElementById('rswipe-avail-count-badge');
    if (availBadge) {
      availBadge.innerHTML = `<i class="fa-solid fa-circle-check pms-text-emerald-500"></i> ${availList.length} Available Rooms`;
    }

    if (availList.length === 0) {
      $select.append('<option value="" disabled>No vacant/available rooms found for this stay period</option>');
    } else {
      availList.forEach(rm => {
        const $opt = $('<option></option>')
          .val(rm.id)
          .attr('data-rate', rm.rate)
          .attr('data-number', rm.room_number)
          .attr('data-category', rm.category)
          .attr('data-floor', rm.floor)
          .attr('data-bedding', rm.bedding)
          .text(`Room ${rm.room_number} (Floor ${rm.floor} • ${rm.category} • ₹ ${Number(rm.rate).toLocaleString('en-IN')}/night)`);
        $select.append($opt);
      });
    }

    $select.select2({
      dropdownParent: $('#room-swipe-modal'),
      dropdownCssClass: 'rswipe-select2-drop',
      placeholder: '-- Search by Room No, Floor, Category or Rate --',
      allowClear: true,
      width: '100%',
      templateResult: formatSwipeRoomOption,
      templateSelection: formatSwipeRoomSelection,
      matcher: customSwipeRoomMatcher
    });

    $select.off('.rswipe').on('select2:select.rswipe select2:clear.rswipe change.rswipe', function() {
      onSwipeRoomSelected();
    });
  }

  function formatSwipeRoomOption(opt) {
    if (!opt.id) return opt.text;
    const elem = opt.element;
    if (!elem) return opt.text;

    const roomNum = elem.dataset.number || '';
    const floor = elem.dataset.floor || '1';
    const cat = elem.dataset.category || 'Standard';
    const rate = Number(elem.dataset.rate || 0);
    const bedding = elem.dataset.bedding || '';

    const container = document.createElement('div');
    container.className = 'd-flex justify-content-between align-items-center py-1 pms-px-0-5';
    container.innerHTML = `
      <div class="d-flex align-items-center gap-2">
        <span class="fw-bold font-monospace pms-text-xs pms-text-indigo-700 pms-bg-indigo-100 px-2 pms-py-0-5 rounded-1">
          <i class="fa-solid fa-door-open pms-text-9px"></i> R${roomNum}
        </span>
        <span class="fw-bold pms-text-slate-800 pms-text-xs">Floor ${floor} • ${cat}</span>
        ${bedding ? `<span class="pms-text-10px pms-text-slate-500 pms-bg-slate-100 pms-px-1-5 pms-py-0-5 rounded-1">${bedding}</span>` : ''}
      </div>
      <div class="d-flex align-items-center pms-gap-1-5">
        <span class="fw-bold font-monospace pms-text-emerald-700 pms-text-xs">₹ ${rate.toLocaleString('en-IN')}/n</span>
        <span class="pms-bg-emerald-50 pms-text-emerald-600 pms-text-9px fw-bold pms-px-1-5 pms-py-0-5 rounded-pill border pms-border-emerald-200">Vacant</span>
      </div>
    `;
    return $(container);
  }

  function formatSwipeRoomSelection(opt) {
    if (!opt || !opt.id) return opt ? opt.text : '';
    const elem = opt.element;
    if (elem && elem.dataset && elem.dataset.number) {
      const roomNum = elem.dataset.number;
      const floor = elem.dataset.floor || '1';
      const cat = elem.dataset.category || 'Standard';
      const rate = Number(elem.dataset.rate || 0);
      return `Room ${roomNum} (Floor ${floor} • ${cat} • ₹ ${rate.toLocaleString('en-IN')}/night)`;
    }
    return opt.text;
  }

  function customSwipeRoomMatcher(params, data) {
    if ($.trim(params.term) === '') {
      return data;
    }
    if (typeof data.text === 'undefined') {
      return null;
    }
    const term = params.term.toLowerCase().trim();
    const elem = data.element;
    if (!elem) {
      return data.text.toLowerCase().indexOf(term) > -1 ? data : null;
    }
    const roomNum = String(elem.dataset.number || '').toLowerCase();
    const category = String(elem.dataset.category || '').toLowerCase();
    const floor = String(elem.dataset.floor || '').toLowerCase();
    const bedding = String(elem.dataset.bedding || '').toLowerCase();
    const rate = String(elem.dataset.rate || '').toLowerCase();
    const fullText = (data.text || '').toLowerCase();

    if (
      roomNum.indexOf(term) > -1 ||
      category.indexOf(term) > -1 ||
      floor.indexOf(term) > -1 ||
      ('floor ' + floor).indexOf(term) > -1 ||
      ('fl ' + floor).indexOf(term) > -1 ||
      bedding.indexOf(term) > -1 ||
      rate.indexOf(term) > -1 ||
      fullText.indexOf(term) > -1
    ) {
      return data;
    }
    return null;
  }

  function onSwipeTransferDateChange() {
    if (!currentSwipeData) return;
    const masterBookingId = document.getElementById('rswipe-master-booking-id').value;
    const fromRoomId = document.getElementById('rswipe-from-room-id').value;
    const newTransferDate = document.getElementById('rswipe-transfer-date').value;

    if (!newTransferDate) return;

    const availBadge = document.getElementById('rswipe-avail-count-badge');
    if (availBadge) {
      availBadge.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Checking availability...';
    }

    fetch(`{{ route('frontoffice.room-swipe.available') }}?booking_id=${masterBookingId}&from_room_id=${fromRoomId}&transfer_date=${newTransferDate}`, {
      headers: { 'Accept': 'application/json' }
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        currentSwipeData.transfer_date = data.transfer_date;
        currentSwipeData.past_nights = data.past_nights;
        currentSwipeData.remaining_nights = data.remaining_nights;
        currentSwipeData.available_rooms = data.available_rooms;

        document.getElementById('rswipe-past-nights').textContent = data.past_nights;
        document.getElementById('rswipe-rem-nights').textContent = data.remaining_nights;
        document.getElementById('rswipe-prev-rem-n').textContent = data.remaining_nights;

        populateSwipeAvailableRooms(data.available_rooms);
        calculateSwipePricing();
      }
    })
    .catch(() => {
      calculateSwipePricing();
    });
  }

  function closeRoomSwipeModal() {
    const modalEl = document.getElementById('room-swipe-modal');
    if (modalEl) {
      modalEl.classList.remove('open');
      modalEl.style.setProperty('display', 'none', 'important');
    }
    const $roomSelect = $('#rswipe-target-room-select');
    if ($roomSelect.data('select2')) {
      $roomSelect.select2('close');
    }
    currentSwipeData = null;
  }

  function toggleAllSwipeOccupants(masterCheckbox) {
    const chks = document.querySelectorAll('.rswipe-occ-chk');
    chks.forEach(c => c.checked = masterCheckbox.checked);
    calculateSwipePricing();
  }

  function onSwipeRoomSelected() {
    const select = document.getElementById('rswipe-target-room-select');
    if (!select) return;
    const rateInp = document.getElementById('rswipe-new-rate-input');
    if (rateInp && (rateInp.value === '' || Number(rateInp.value) === 0) && currentSwipeData?.from_room?.rate !== undefined) {
      rateInp.value = Number(currentSwipeData.from_room.rate || 0);
    }
    calculateSwipePricing();
  }

  function calculateSwipePricing() {
    if (!currentSwipeData) return;

    const select = document.getElementById('rswipe-target-room-select');
    const val = select ? select.value : '';
    const selectedOpt = val ? select.querySelector(`option[value="${val}"]`) : null;
    const dstRoomNum = (selectedOpt && selectedOpt.dataset.number) ? selectedOpt.dataset.number : '-';
    document.getElementById('rswipe-prev-dst-room').textContent = dstRoomNum;

    const transferDateStr = document.getElementById('rswipe-transfer-date').value;
    const checkoutDateStr = document.getElementById('rswipe-checkout-date').value;
    const checkinDateStr = currentSwipeData.checkin_date;

    let remNights = 1;
    let pastNights = 0;
    if (transferDateStr && checkoutDateStr) {
      const dTransfer = new Date(transferDateStr);
      const dCheckout = new Date(checkoutDateStr);
      const diffTime = dCheckout - dTransfer;
      const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
      remNights = Math.max(1, diffDays);
    }
    if (transferDateStr && checkinDateStr) {
      const dTransfer = new Date(transferDateStr);
      const dCheckin = new Date(checkinDateStr);
      const diffTime = dTransfer - dCheckin;
      const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
      pastNights = Math.max(0, diffDays);
    }

    document.getElementById('rswipe-past-nights').textContent = pastNights;
    document.getElementById('rswipe-rem-nights').textContent = remNights;
    document.getElementById('rswipe-prev-rem-n').textContent = remNights;

    const oldRate = Number(document.getElementById('rswipe-old-rate').value || 0);
    const newRate = Number(document.getElementById('rswipe-new-rate-input').value || 0);

    const allChks = document.querySelectorAll('.rswipe-occ-chk');
    const checkedChks = document.querySelectorAll('.rswipe-occ-chk:checked');
    const isWholeRoom = (checkedChks.length >= allChks.length);

    const hintEl = document.getElementById('rswipe-shift-mode-hint');
    const hkNotice = document.getElementById('rswipe-hk-notice');
    if (isWholeRoom) {
      if (hintEl) hintEl.textContent = 'Whole Room Shift: Old room will be completely vacated & scheduled for Housekeeping cleaning.';
      if (hkNotice) hkNotice.style.display = 'flex';
    } else {
      if (hintEl) hintEl.textContent = 'Partial Split Shift: Remaining occupant(s) will stay in old room. New room is added to booking.';
      if (hkNotice) hkNotice.style.display = 'none';
    }

    const pastStayTotal = pastNights * oldRate;
    document.getElementById('rswipe-prev-past-calc').textContent = `${pastNights} night(s) × ${formatINR(oldRate)} = ${formatINR(pastStayTotal)}`;

    const newStayTotal = remNights * newRate;
    document.getElementById('rswipe-prev-new-calc').textContent = (dstRoomNum !== '-') ? `${remNights} night(s) × ${formatINR(newRate)} = ${formatINR(newStayTotal)}` : 'Select a destination room';

    let diffTotal = 0;
    if (isWholeRoom) {
      const rateDiff = newRate - oldRate;
      diffTotal = rateDiff * remNights;
    } else {
      diffTotal = newStayTotal;
    }

    const diffEl = document.getElementById('rswipe-prev-diff');
    const diffPrefix = diffTotal >= 0 ? '+' : '';
    diffEl.textContent = `${diffPrefix}${formatINR(diffTotal)}`;
    diffEl.style.color = diffTotal > 0 ? '#4338ca' : (diffTotal < 0 ? '#059669' : '#0f172a');
  }

  function submitRoomSwipe() {
    const masterBookingId = document.getElementById('rswipe-master-booking-id').value;
    const fromRoomId = document.getElementById('rswipe-from-room-id').value;
    const toRoomSelect = document.getElementById('rswipe-target-room-select');
    const toRoomId = toRoomSelect.value;
    const transferDate = document.getElementById('rswipe-transfer-date').value;
    const newRate = document.getElementById('rswipe-new-rate-input').value;
    const reason = document.getElementById('rswipe-reason').value;
    const remarks = document.getElementById('rswipe-remarks').value;

    const checkedChks = document.querySelectorAll('.rswipe-occ-chk:checked');
    const transferredBookingIds = Array.from(checkedChks).map(c => c.value);

    if (!toRoomId) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'warning',
          title: 'Destination Room Required',
          text: 'Please select a clean/vacant destination room from the dropdown.',
          confirmButtonColor: '#4338ca'
        });
      } else {
        alert('Please select a clean/vacant destination room.');
      }
      return;
    }

    if (transferredBookingIds.length === 0) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'warning',
          title: 'Select Occupant(s)',
          text: 'Please check at least one occupant to shift to the new room.',
          confirmButtonColor: '#4338ca'
        });
      } else {
        alert('Please check at least one occupant to shift.');
      }
      return;
    }

    const btn = document.getElementById('btn-submit-room-swipe');
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing Room Swipe...';
    }

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    fetch(`{{ url('front-office/room-swipe') }}`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        master_booking_id: masterBookingId,
        from_room_id: fromRoomId,
        to_room_id: toRoomId,
        transfer_date: transferDate,
        transferred_booking_ids: transferredBookingIds,
        new_room_rate: newRate,
        reason: reason,
        remarks: remarks
      })
    })
    .then(res => res.json())
    .then(data => {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-arrow-right-arrow-left"></i> Confirm Room Swipe';
      }

      if (data.success) {
        closeRoomSwipeModal();
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'success',
            title: 'Room Swipe Complete!',
            text: data.message || 'Room successfully transferred and billing updated.',
            confirmButtonColor: '#10b981',
            confirmButtonText: 'OK'
          }).then(() => {
            window.location.reload();
          });
        } else {
          alert(data.message || 'Room successfully transferred and billing updated.');
          window.location.reload();
        }
      } else {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: 'Room Swipe Notice',
            text: data.message || 'Room shift could not be completed.',
            confirmButtonColor: '#4338ca'
          });
        } else {
          alert(data.message || 'Room shift could not be completed.');
        }
      }
    })
    .catch(err => {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-arrow-right-arrow-left"></i> Confirm Room Swipe';
      }
      console.error(err);
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'error',
          title: 'System Error',
          text: 'Network error while executing room swipe. Please try again.',
          confirmButtonColor: '#4338ca'
        });
      } else {
        alert('Network error while executing room swipe.');
      }
    });
  }

  // Backdrop click listener for room swipe modal
  document.addEventListener('DOMContentLoaded', function() {
    const swipeModalBackdrop = document.getElementById('room-swipe-modal');
    if (swipeModalBackdrop) {
      swipeModalBackdrop.addEventListener('click', function(e) {
        if (e.target === this) {
          closeRoomSwipeModal();
        }
      });
    }

    const assignModalBackdrop = document.getElementById('assign-room-modal');
    if (assignModalBackdrop) {
      assignModalBackdrop.addEventListener('click', function(e) {
        if (e.target === this) {
          closeAssignRoomModal();
        }
      });
    }
  });

  /* ========================================================================= */
  /* ASSIGN ROOM MODAL FUNCTIONALITY                                           */
  /* ========================================================================= */
  let currentAssignData = null;

  function openAssignRoomModal(bookingId, autoCheckIn = false) {
    if (!bookingId) return;
    window.location.href = `{{ url('front-office/arrivals') }}/${bookingId}/assign-room${autoCheckIn ? '?checkin=1' : ''}`;
  }

  function closeAssignRoomModal() {
    const modal = document.getElementById('assign-room-modal');
    if (modal) {
      modal.classList.add('opacity-0', 'pe-none');
      modal.classList.remove('opacity-100', 'pe-auto', 'open');
      modal.style.setProperty('display', 'none', 'important');
    }
  }

  function renderAssignRoomOptions(categoryId = '') {
    const roomSelect = document.getElementById('assign-room-select');
    const countBadge = document.getElementById('assign-room-count-badge');
    if (!roomSelect || !currentAssignData) return;

    roomSelect.disabled = false;
    roomSelect.innerHTML = '<option value="">-- Choose Vacant Room --</option>';

    let rooms = currentAssignData.available_rooms || [];
    if (categoryId) {
      rooms = rooms.filter(r => String(r.category_id) === String(categoryId));
    }

    // If currently assigned room exists and matches filter, prepend it
    if (currentAssignData.current_room_id && (!categoryId || String(currentAssignData.current_category_id) === String(categoryId))) {
      const exists = rooms.some(r => String(r.id) === String(currentAssignData.current_room_id));
      if (!exists && currentAssignData.current_room_number) {
        const curOpt = document.createElement('option');
        curOpt.value = currentAssignData.current_room_id;
        curOpt.dataset.rate = currentAssignData.current_room_rate;
        curOpt.dataset.categoryId = currentAssignData.current_category_id;
        curOpt.dataset.roomNo = currentAssignData.current_room_number;
        curOpt.textContent = `Room #${currentAssignData.current_room_number} (Currently Assigned) • ₹ ${Number(currentAssignData.current_room_rate).toLocaleString('en-IN')}/night`;
        roomSelect.appendChild(curOpt);
      }
    }

    if (rooms.length > 0) {
      rooms.forEach(r => {
        const opt = document.createElement('option');
        opt.value = r.id;
        opt.dataset.rate = r.rate;
        opt.dataset.category = r.category;
        opt.dataset.categoryId = r.category_id;
        opt.dataset.floor = r.floor;
        opt.dataset.roomNo = r.room_number;
        opt.textContent = `Room #${r.room_number} • Floor ${r.floor} • ${r.category} (₹ ${Number(r.rate).toLocaleString('en-IN')}/night)`;
        roomSelect.appendChild(opt);
      });
      if (countBadge) countBadge.textContent = `${rooms.length} Rooms Available`;
    } else {
      roomSelect.innerHTML = '<option value="">No vacant rooms available for these dates</option>';
      if (countBadge) countBadge.textContent = '0 Available';
    }

    // Re-select current room if available in list
    if (currentAssignData.current_room_id) {
      roomSelect.value = currentAssignData.current_room_id;
    }
  }

  function onAssignCategorySelectChange() {
    const catSelect = document.getElementById('assign-category-select');
    const catId = catSelect ? catSelect.value : '';
    renderAssignRoomOptions(catId);

    const roomSelect = document.getElementById('assign-room-select');
    if (roomSelect && roomSelect.value) {
      onAssignRoomSelectChange();
    } else {
      // Only fill category default rate if Arrival did not already specify a tariff
      const rateInput = document.getElementById('assign-room-rate-input');
      if (rateInput && !(currentAssignData && Number(currentAssignData.current_room_rate) > 0)) {
        const firstRoom = (currentAssignData?.available_rooms || []).find(r => !catId || String(r.category_id) === String(catId));
        if (firstRoom) {
          rateInput.value = Math.round(firstRoom.rate);
        }
      }
      calculateAssignBilling();
    }
  }

  function onAssignRoomSelectChange() {
    const roomSelect = document.getElementById('assign-room-select');
    if (!roomSelect || !currentAssignData) return;

    const opt = roomSelect.options[roomSelect.selectedIndex];
    if (opt && opt.value) {
      const rateInput = document.getElementById('assign-room-rate-input');
      // Keep Arrival's tariff if set; only use room's default rate if Arrival tariff is 0/empty
      if (rateInput && opt.dataset.rate && !(Number(currentAssignData.current_room_rate) > 0) && !(Number(rateInput.value) > 0)) {
        rateInput.value = Math.round(opt.dataset.rate);
      }
      if (opt.dataset.categoryId) {
        const catSelect = document.getElementById('assign-category-select');
        if (catSelect && !catSelect.value) {
          catSelect.value = opt.dataset.categoryId;
        }
      }
    }
    calculateAssignBilling();
  }

  function onAssignRateOrPlanChange() {
    const planSelect = document.getElementById('assign-plan-select');
    const planRateLabel = document.getElementById('assign-plan-rate-label');
    if (planSelect && planRateLabel) {
      const opt = planSelect.options[planSelect.selectedIndex];
      const p = parseFloat(opt?.dataset?.price) || 0;
      planRateLabel.textContent = `+₹ ${p.toLocaleString('en-IN', {minimumFractionDigits: 2})} / night`;
    }
    calculateAssignBilling();
  }

  function calculateAssignBilling() {
    const calcCard = document.getElementById('assign-calc-card');
    if (!calcCard || !currentAssignData) return;

    const rateInput = document.getElementById('assign-room-rate-input');
    const roomRate = Math.round(parseFloat(rateInput?.value) || 0);
    const nights = currentAssignData.nights || 1;
    const roomTariff = Math.round(roomRate * nights);

    const planSelect = document.getElementById('assign-plan-select');
    let planPrice = 0;
    let planName = 'Room Only (EP)';
    if (planSelect && planSelect.selectedIndex >= 0) {
      const opt = planSelect.options[planSelect.selectedIndex];
      planPrice = Math.round(parseFloat(opt.dataset.price) || 0);
      planName = opt.text.split('(')[0].trim() || 'Room Only (EP)';
    }
    const mealPlanTotal = Math.round(planPrice * nights);
    const subtotal = Math.round(roomTariff + mealPlanTotal);

    const discMode = document.getElementById('assign-disc-mode')?.value || 'pct';
    const discVal = parseFloat(document.getElementById('assign-discount-input')?.value || 0);
    let discount = 0;
    if (discVal > 0) {
      discount = discMode === 'pct' ? Math.round((subtotal * discVal) / 100) : Math.min(subtotal, Math.round(discVal));
    }
    const taxable = Math.max(0, Math.round(subtotal - discount));

    const gstType = document.getElementById('assign-gst-inc')?.checked ? 'inclusive' : 'exclusive';
    const gstPct = parseFloat(document.getElementById('assign-gst-select')?.value || 0);
    const halfPct = (gstPct / 2).toFixed(2).replace(/\.00$/, '');

    let totalGst = 0, payable = taxable;
    if (gstType === 'inclusive') {
      payable = Math.round(taxable);
      totalGst = gstPct > 0 ? Math.round(payable - (payable / (1 + (gstPct / 100)))) : 0;
    } else {
      totalGst = gstPct > 0 ? Math.round((taxable * gstPct) / 100) : 0;
      payable = Math.round(taxable + totalGst);
    }
    const cgst = Math.round((totalGst / 2) * 100) / 100;
    const sgst = cgst;

    const advance = Math.round(parseFloat(document.getElementById('assign-advance-input')?.value || 0));
    const balance = Math.max(0, Math.round(payable - advance));

    document.getElementById('assign-calc-rate-label').textContent = `₹ ${roomRate.toLocaleString('en-IN')} / night`;
    document.getElementById('assign-calc-nights').textContent = nights;
    document.getElementById('assign-calc-tariff').textContent = `₹ ${roomTariff.toLocaleString('en-IN')}`;
    document.getElementById('assign-calc-plan-name').textContent = planName;
    document.getElementById('assign-calc-meal').textContent = `+ ₹ ${mealPlanTotal.toLocaleString('en-IN')}`;
    document.getElementById('assign-calc-subtotal').textContent = `₹ ${subtotal.toLocaleString('en-IN')}`;

    const discRow = document.getElementById('assign-calc-disc-row');
    if (discRow) {
      if (discount > 0) {
        discRow.classList.remove('d-none');
        document.getElementById('assign-calc-discount').textContent = `- ₹ ${discount.toLocaleString('en-IN')}`;
      } else {
        discRow.classList.add('d-none');
      }
    }

    document.getElementById('assign-calc-cgst-pct').textContent = halfPct;
    document.getElementById('assign-calc-sgst-pct').textContent = halfPct;
    document.getElementById('assign-calc-gst-pct').textContent = gstPct;
    document.getElementById('assign-calc-gst-mode').textContent = gstType === 'inclusive' ? 'Inc.' : 'Excl.';
    document.getElementById('assign-calc-cgst').textContent = `+ ₹ ${cgst.toLocaleString('en-IN')}`;
    document.getElementById('assign-calc-sgst').textContent = `+ ₹ ${sgst.toLocaleString('en-IN')}`;
    document.getElementById('assign-calc-gst').textContent = `+ ₹ ${totalGst.toLocaleString('en-IN')}`;
    document.getElementById('assign-calc-payable').textContent = `₹ ${payable.toLocaleString('en-IN')}`;
    document.getElementById('assign-calc-advance').textContent = `- ₹ ${advance.toLocaleString('en-IN')}`;
    document.getElementById('assign-calc-balance').textContent = `₹ ${balance.toLocaleString('en-IN')}`;

    calcCard.classList.remove('d-none');
  }

  function roundBillingVal(val) {
    return Math.round(Number(val) + Number.EPSILON);
  }

  function submitRoomAssignment(status = 'Confirmed') {
    const bookingId = document.getElementById('assign-booking-id')?.value;
    const roomSelect = document.getElementById('assign-room-select');
    const catSelect = document.getElementById('assign-category-select');
    const roomId = roomSelect?.value || null;
    const categoryId = catSelect?.value || null;
    const roomRate = Math.round(parseFloat(document.getElementById('assign-room-rate-input')?.value) || 0);
    const planId = document.getElementById('assign-plan-select')?.value || null;

    const discMode = document.getElementById('assign-disc-mode')?.value || 'pct';
    const discVal = parseFloat(document.getElementById('assign-discount-input')?.value || 0);
    const gstType = document.getElementById('assign-gst-inc')?.checked ? 'inclusive' : 'exclusive';
    const gstSel = document.getElementById('assign-gst-select');
    const gstPct = parseFloat(gstSel?.value || 0);
    const gstPctId = gstSel?.options[gstSel.selectedIndex]?.dataset?.id || null;
    const advanceAmt = Math.round(parseFloat(document.getElementById('assign-advance-input')?.value || 0));
    const remarks = document.getElementById('assign-remarks-input')?.value?.trim() || '';

    if (status === 'Checked In' && !roomId) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast('Please choose a vacant room to check in the guest! Or click "Save Category / Room Only" to save room category and tariff.', 'warning');
      } else {
        alert('Please choose a vacant room to check in the guest!');
      }
      return;
    }

    if (!roomId && !categoryId && (!currentAssignData || !currentAssignData.current_category_id)) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast('Please choose a Room Category or a Vacant Room first!', 'warning');
      } else {
        alert('Please choose a Room Category or a Vacant Room first!');
      }
      return;
    }

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    const btnOnly = document.getElementById('btn-assign-room-only');
    const btnCheckin = document.getElementById('btn-assign-and-checkin');

    if (btnOnly) btnOnly.disabled = true;
    if (btnCheckin) btnCheckin.disabled = true;

    fetch(`{{ url('front-office/arrivals') }}/${bookingId}/assign-room`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        room_id: roomId,
        category_id: categoryId,
        room_rate: roomRate,
        plan_id: planId,
        gst_type: gstType,
        gst_percentage: gstPct,
        gst_percentage_id: gstPctId,
        discount_percentage: discMode === 'pct' ? discVal : 0,
        discount_amount: discMode === 'amt' ? discVal : 0,
        advance_amount: advanceAmt,
        remarks: remarks,
        status: status
      })
    })
    .then(res => res.json())
    .then(data => {
      if (btnOnly) btnOnly.disabled = false;
      if (btnCheckin) btnCheckin.disabled = false;

      if (data.success) {
        closeAssignRoomModal();
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(data.message, 'success');
        } else {
          alert(data.message);
        }
        setTimeout(() => {
          window.location.reload();
        }, 500);
      } else {
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(data.message || data.error || 'Failed to assign room', 'error');
        } else {
          alert(data.message || data.error || 'Failed to assign room');
        }
      }
    })
    .catch(err => {
      if (btnOnly) btnOnly.disabled = false;
      if (btnCheckin) btnCheckin.disabled = false;
      console.error('Error assigning room:', err);
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast('Server error assigning room. Please try again.', 'error');
      } else {
        alert('Server error assigning room.');
      }
    });
  }

  /* ===================================================================== */
  /* ADVANCE PAYMENT MODAL & ADVANCE BILL PRINT                            */
  /* ===================================================================== */
  function openArrivalAdvanceModal(bookingId) {
    const item = (window.allArrivalGuests || []).find(g => String(g.id) === String(bookingId));
    if (!item) {
      alert('Unable to load reservation details for advance payment.');
      return;
    }

    const mdl = document.getElementById('arrival-advance-modal');
    if (!mdl) {
      alert('Advance modal element not found.');
      return;
    }
    if (mdl.parentElement !== document.body) {
      document.body.appendChild(mdl);
    }

    const fmtInr = (v) => '₹ ' + Number(v || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    document.getElementById('adv-modal-booking-id').value = item.id;
    document.getElementById('adv-modal-guest-subtitle').textContent = `${item.guest_name} (${item.reserve_id})`;
    document.getElementById('adv-modal-payable').textContent = fmtInr(item.payable_amount || item.total_amount || 0);
    document.getElementById('adv-modal-current').textContent = fmtInr(item.advance_amount || 0);
    document.getElementById('adv-modal-balance').textContent = fmtInr(item.balance || 0);
    document.getElementById('adv-modal-amount').value = '';
    document.getElementById('adv-modal-remarks').value = '';
    const advDateEl = document.getElementById('adv-modal-date');
    if (advDateEl) {
      const nowD = new Date();
      advDateEl.value = `${nowD.getFullYear()}-${String(nowD.getMonth() + 1).padStart(2, '0')}-${String(nowD.getDate()).padStart(2, '0')}`;
    }

    mdl.classList.remove('d-none');
    mdl.classList.add('open');
    mdl.style.cssText = 'position:fixed;inset:0;width:100vw;height:100vh;background-color:rgba(15,23,42,0.72);display:flex;align-items:center;justify-content:center;padding:16px;z-index:100150;visibility:visible;opacity:1;';
  }

  function closeArrivalAdvanceModal() {
    const mdl = document.getElementById('arrival-advance-modal');
    if (mdl) {
      mdl.classList.remove('open');
      mdl.style.setProperty('display', 'none', 'important');
    }
  }

  async function submitArrivalAdvance() {
    const bookingId = document.getElementById('adv-modal-booking-id').value;
    const amount = parseFloat(document.getElementById('adv-modal-amount').value || 0);
    const paymentDate = document.getElementById('adv-modal-date')?.value || '';
    const modeId = document.getElementById('adv-modal-mode').value || null;
    const remarks = document.getElementById('adv-modal-remarks').value.trim();

    if (!bookingId || isNaN(amount) || amount <= 0) {
      alert('Please enter a valid advance amount.');
      return;
    }

    const btn = document.getElementById('btn-submit-arrival-advance');
    if (btn) btn.disabled = true;

    try {
      const res = await fetch(`{{ url('front-office/arrivals') }}/${bookingId}/advance`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          amount: amount,
          payment_date: paymentDate || null,
          payment_mode_id: modeId,
          remarks: remarks || 'Advance deposit from Arrivals'
        })
      });
      const data = await res.json();
      if (res.ok && data.success) {
        const list = window.allArrivalGuests || [];
        const idx = list.findIndex(g => String(g.id) === String(bookingId));
        if (idx !== -1) {
          list[idx].advance_amount = Number(data.advance_amount);
          list[idx].balance = Number(data.balance);
        }
        closeArrivalAdvanceModal();
        renderTable();

        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(data.message || 'Advance recorded!', 'success');
        } else {
          alert(data.message || 'Advance recorded!');
        }
      } else {
        alert(data.message || 'Failed to record advance.');
      }
    } catch (e) {
      console.error(e);
      alert('Network error while saving advance.');
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  async function printArrivalAdvanceBill(bookingId) {
    try {
      const res = await fetch(`{{ url('front-office/folio') }}/${bookingId}/details`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      if (!data.success || !data.folio || typeof window.buildSagarSonnetBillDocument !== 'function') {
        alert('Unable to load reservation bill details for print.');
        return;
      }

      const { html, styles } = window.buildSagarSonnetBillDocument(data.folio, 'combined', { arrivalBill: true });
      let iframe = document.getElementById('folio-print-frame');
      if (iframe) iframe.remove();
      iframe = document.createElement('iframe');
      iframe.id = 'folio-print-frame';
      iframe.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:1px;height:1px;border:none;opacity:0;';
      document.body.appendChild(iframe);

      const doc = iframe.contentWindow.document;
      doc.open();
      doc.write('<!DOCTYPE html><html><' + 'head><title>A4 Bill</title><' + 'style>' + styles + '</' + 'style></' + 'head><' + 'body>' + html + '</' + 'body></' + 'html>');
      doc.close();

      setTimeout(() => {
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
        setTimeout(() => iframe.remove(), 1000);
      }, 250);
    } catch (e) {
      console.error(e);
      alert('Failed to print reservation bill.');
    }
  }

  async function shareArrivalAdvanceBill(bookingId, btnEl = null) {
    if (!bookingId) return;
    if (typeof window.handleShareOccupiedRoomDetails === 'function') {
      return await window.handleShareOccupiedRoomDetails(bookingId, btnEl);
    }
    alert('Share module is not ready.');
  }

  // Explicit window bindings
  window.openArrivalAdvanceModal = openArrivalAdvanceModal;
  window.closeArrivalAdvanceModal = closeArrivalAdvanceModal;
  window.submitArrivalAdvance = submitArrivalAdvance;
  window.printArrivalAdvanceBill = printArrivalAdvanceBill;
  window.shareArrivalAdvanceBill = shareArrivalAdvanceBill;
  window.openRoomSwipeModal = openRoomSwipeModal;
  window.closeRoomSwipeModal = closeRoomSwipeModal;
  window.toggleAllSwipeOccupants = toggleAllSwipeOccupants;
  window.onSwipeRoomSelected = onSwipeRoomSelected;
  window.calculateSwipePricing = calculateSwipePricing;
  window.submitRoomSwipe = submitRoomSwipe;
  window.openAssignRoomModal = openAssignRoomModal;
  window.closeAssignRoomModal = closeAssignRoomModal;
  window.onAssignCategorySelectChange = onAssignCategorySelectChange;
  window.onAssignRoomSelectChange = onAssignRoomSelectChange;
  window.onAssignRateOrPlanChange = onAssignRateOrPlanChange;
  window.calculateAssignBilling = calculateAssignBilling;
  window.submitRoomAssignment = submitRoomAssignment;
  window.closeRoomSwipeModal = closeRoomSwipeModal;
  window.toggleAllSwipeOccupants = toggleAllSwipeOccupants;
  window.onSwipeRoomSelected = onSwipeRoomSelected;
  window.calculateSwipePricing = calculateSwipePricing;
  window.submitRoomSwipe = submitRoomSwipe;
  window.openAssignRoomModal = openAssignRoomModal;
  window.closeAssignRoomModal = closeAssignRoomModal;
  window.onAssignRoomSelectChange = onAssignRoomSelectChange;
  window.submitRoomAssignment = submitRoomAssignment;
  window.goToTodayArrivals = goToTodayArrivals;
  window.printGuestDossier = printGuestDossier;
  let currentAcgData = null;

  async function openArrivalCheckinGuestModal(bookingId) {
    const item = (window.allArrivalGuests || []).find(g => String(g.id) === String(bookingId));
    document.getElementById('acg-booking-id').value = bookingId;
    document.getElementById('acg-avail-error')?.classList.add('d-none');
    document.getElementById('acg-subtitle').textContent = item
      ? `${item.reserve_id} • ${item.company?.name || item.guest_name} (${item.reserve_date} → ${item.checkout_date})`
      : 'Loading...';

    openModal('arrival-checkin-guest-modal');

    try {
      const res = await fetch(`{{ url('front-office/arrivals') }}/${bookingId}/available-rooms`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        alert(data.message || 'Could not load room availability.');
        return;
      }
      currentAcgData = data;
      const quota = data.quota || { requested_rooms: 1, checked_in_rooms_count: 0, remaining_rooms: 1, requested_guests: 1, checked_in_guests_count: 0 };
      const inv = data.inventory || {};
      const availRooms = data.available_rooms || [];
      const checkedInRooms = data.checked_in_rooms || [];

      document.getElementById('acg-q-booked').textContent = quota.requested_rooms;
      document.getElementById('acg-q-checkedin').textContent = quota.checked_in_rooms_count;
      document.getElementById('acg-q-remaining').textContent = quota.remaining_rooms;
      document.getElementById('acg-q-vacant').textContent = availRooms.length;
      document.getElementById('acg-rem-inline').textContent = quota.remaining_rooms > 0 ? `${quota.remaining_rooms} Left` : '+1 Extra';
      document.getElementById('acg-guest-progress').textContent = `Guests: ${quota.checked_in_guests_count} / ${quota.requested_guests}${(quota.requested_children || 0) > 0 ? ` + ${quota.requested_children} Child` : ''}`;

      // Pre-fill guest details on 1st check-in (when 0 checked in yet), else leave empty for next person
      const gNameInp = document.getElementById('acg-guest-name');
      const gMobInp = document.getElementById('acg-guest-mobile');
      const gIdType = document.getElementById('acg-id-card-type');
      const gIdNum = document.getElementById('acg-id-card-number');
      if (quota.checked_in_guests_count === 0) {
        gNameInp.value = data.guest_name || '';
        gMobInp.value = data.mobile || '';
        if (gIdType && data.id_card_type_id) gIdType.value = String(data.id_card_type_id);
        if (gIdNum) gIdNum.value = data.id_card_number || '';
      } else {
        gNameInp.value = '';
        gMobInp.value = '';
        if (gIdType) gIdType.value = '';
        if (gIdNum) gIdNum.value = '';
      }

      document.getElementById('acg-room-rate').value = Number(data.current_room_rate || 0) > 0 ? Math.round(data.current_room_rate) : '';
      if (data.plan_id) document.getElementById('acg-plan-id').value = String(data.plan_id);

      // Mode toggle (if already >= 1 checked in room)
      const modeWrap = document.getElementById('acg-mode-wrap');
      const newRoomRadio = document.querySelector('input[name="acg_checkin_mode"][value="new_room"]');
      const shareRadio = document.querySelector('input[name="acg_checkin_mode"][value="share_room"]');
      if (checkedInRooms.length > 0) {
        modeWrap.classList.remove('d-none');
        const shareSel = document.getElementById('acg-share-room-select');
        shareSel.innerHTML = checkedInRooms.map(cr =>
          `<option value="${cr.room_id}">Room #${escapeHtml(cr.room_number)} (${escapeHtml(cr.category)}) — ${escapeHtml(cr.guest_names || 'Occupied')}</option>`
        ).join('');
        if (newRoomRadio) newRoomRadio.disabled = false;
        if (quota.remaining_rooms <= 0 && shareRadio) {
          shareRadio.checked = true;
        } else if (newRoomRadio) {
          newRoomRadio.checked = true;
        }
      } else {
        modeWrap.classList.add('d-none');
        if (newRoomRadio) { newRoomRadio.disabled = false; newRoomRadio.checked = true; }
      }

      filterCheckinGuestRooms();
      onCheckinGuestModeChange();
    } catch (err) {
      console.error(err);
      alert('Network error loading arrival check-in details.');
    }
  }

  function closeArrivalCheckinGuestModal() {
    closeModal('arrival-checkin-guest-modal');
  }

  function onCheckinGuestModeChange() {
    const mode = document.querySelector('input[name="acg_checkin_mode"]:checked')?.value || 'new_room';
    const newFields = document.getElementById('acg-new-room-fields');
    const shareFields = document.getElementById('acg-share-room-fields');
    const rateRow = document.getElementById('acg-rate-plan-row');
    const errBox = document.getElementById('acg-avail-error');
    const errText = document.getElementById('acg-avail-error-text');
    const submitBtn = document.getElementById('acg-submit-btn');

    if (mode === 'share_room') {
      newFields?.classList.add('d-none');
      rateRow?.classList.add('d-none');
      shareFields?.classList.remove('d-none');
      errBox?.classList.add('d-none');
      if (submitBtn) submitBtn.disabled = false;
    } else {
      newFields?.classList.remove('d-none');
      rateRow?.classList.remove('d-none');
      shareFields?.classList.add('d-none');
      const availCount = (currentAcgData?.available_rooms || []).length;
      if (availCount === 0) {
        if (errText) errText.textContent = `0 vacant room(s) available for these dates! You can take 0 more room(s).`;
        errBox?.classList.remove('d-none');
        if (submitBtn) submitBtn.disabled = true;
      } else {
        errBox?.classList.add('d-none');
        if (submitBtn) submitBtn.disabled = false;
      }
    }
  }

  function filterCheckinGuestRooms() {
    const sel = document.getElementById('acg-room-select');
    const catId = document.getElementById('acg-category-filter')?.value || '';
    if (!sel || !currentAcgData) return;

    let rooms = currentAcgData.available_rooms || [];
    if (catId) {
      rooms = rooms.filter(r => String(r.category_id) === String(catId));
    }

    if (rooms.length === 0) {
      sel.innerHTML = '<option value="">No vacant rooms available</option>';
      return;
    }

    sel.innerHTML = '<option value="">-- Choose Room (' + rooms.length + ' available) --</option>' +
      rooms.map(r => `<option value="${r.id}" data-rate="${r.rate}">Room #${escapeHtml(r.room_number)} • Floor ${escapeHtml(r.floor)} • ${escapeHtml(r.category)} (₹${Math.round(Number(r.rate || 0))})</option>`).join('');

    if (currentAcgData.current_room_id && rooms.some(r => String(r.id) === String(currentAcgData.current_room_id))) {
      sel.value = String(currentAcgData.current_room_id);
      onCheckinGuestRoomChange();
    }
  }

  function onCheckinGuestRoomChange() {
    const sel = document.getElementById('acg-room-select');
    const opt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex] : null;
    const rateInp = document.getElementById('acg-room-rate');
    if (opt && opt.dataset.rate && rateInp && (!rateInp.value || Number(rateInp.value) <= 0)) {
      rateInp.value = Math.round(Number(opt.dataset.rate));
    }
  }

  async function submitArrivalCheckinGuest(e) {
    e.preventDefault();
    const bookingId = document.getElementById('acg-booking-id').value;
    const mode = document.querySelector('input[name="acg_checkin_mode"]:checked')?.value || 'new_room';
    const roomId = mode === 'share_room'
      ? document.getElementById('acg-share-room-select')?.value
      : document.getElementById('acg-room-select')?.value;

    if (!roomId) {
      alert('Please select a room.');
      return;
    }

    const guestName = document.getElementById('acg-guest-name').value.trim();
    if (!guestName) {
      alert('Please enter arriving guest name.');
      return;
    }

    const btn = document.getElementById('acg-submit-btn');
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Checking In...';
    }

    try {
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      const res = await fetch(`{{ url('front-office/arrivals') }}/${bookingId}/checkin-guest`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({
          checkin_mode: mode,
          room_id: roomId,
          guest_name: guestName,
          mobile: document.getElementById('acg-guest-mobile').value.trim() || null,
          id_card_type_id: document.getElementById('acg-id-card-type').value || null,
          id_card_number: document.getElementById('acg-id-card-number').value.trim() || null,
          room_rate: document.getElementById('acg-room-rate').value || null,
          plan_id: document.getElementById('acg-plan-id').value || null,
        })
      });
      const data = await res.json();
      if (res.ok && data.success) {
        closeArrivalCheckinGuestModal();
        if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
          PmsAlert.toast(data.message || 'Guest checked in!', 'success');
        } else {
          alert(data.message || 'Guest checked in!');
        }
        setTimeout(() => window.location.reload(), 700);
      } else {
        const errBox = document.getElementById('acg-avail-error');
        const errText = document.getElementById('acg-avail-error-text');
        if (errText) errText.textContent = data.message || 'Failed to check in guest.';
        errBox?.classList.remove('d-none');
      }
    } catch (err) {
      console.error(err);
      alert('Network error while checking in guest.');
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
      }
    }
  }

  window.openEditArrivalDatesModal = openEditArrivalDatesModal;
  window.closeEditArrivalDatesModal = closeEditArrivalDatesModal;
  window.onEditArrivalCheckinDateChange = onEditArrivalCheckinDateChange;
  window.updateEditArrivalNightsPreview = updateEditArrivalNightsPreview;
  window.submitEditArrivalDates = submitEditArrivalDates;
  window.openArrivalCheckinGuestModal = openArrivalCheckinGuestModal;
  window.closeArrivalCheckinGuestModal = closeArrivalCheckinGuestModal;
  window.onCheckinGuestModeChange = onCheckinGuestModeChange;
  window.filterCheckinGuestRooms = filterCheckinGuestRooms;
  window.onCheckinGuestRoomChange = onCheckinGuestRoomChange;
  window.submitArrivalCheckinGuest = submitArrivalCheckinGuest;
</script>
@endpush

@push('styles')
<style>
  #room-swipe-modal {
    z-index: 100150 !important;
  }
  #room-swipe-modal .room-swipe-card {
    position: relative !important;
    z-index: 100160 !important;
  }
  .rswipe-select2-drop {
    z-index: 100200 !important;
  }
  @media print {
    body > *:not(#dossier-print-frame) {
      display: none !important;
    }
  }
</style>
@endpush
@endsection
