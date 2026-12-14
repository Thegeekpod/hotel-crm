@extends('frontoffice.layouts.app')

@section('title', 'Booked & Reserved Rooms - Hotel Sagar Sonnet CRM / PMS')

@section('content')
<!-- Main Viewport: Booked & Reserved Rooms Rack Grid & Right Statistics -->
<main class="pms-flex-1 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column flex-lg-row align-items-start gap-3 pms-main-viewport">
  
  <!-- Left: Reserved Rooms Rack Panel -->
  <div class="pms-flex-1 bg-white border pms-border-slate-200 rounded-4 shadow-sm d-flex flex-column overflow-hidden pms-rack-panel">
    <div class="pms-p-3-5 pms-sm-px-5 border-bottom pms-border-slate-200 d-flex flex-wrap align-items-center justify-content-between pms-gap-3 pms-bg-slate-50-70 rack-title-bar">
      <div>
        <h2 class="pms-text-sm pms-sm-text-base fw-bolder pms-text-slate-900 d-flex align-items-center gap-2 m-0">
          <i class="fa-solid fa-calendar-check pms-text-purple-600"></i> Booked & Reserved Rooms
        </h2>
        <span class="pms-text-11px pms-text-slate-500 fw-bold">
          Hotel Sagar Sonnet • {{ $stats['total_booked'] }} Active Booked Rooms (Check-ins & Stay-overs)
        </span>
      </div>

      <!-- Real-Time From & To Date Filter Navigator -->
      <div class="d-flex align-items-center gap-2 flex-wrap pms-date-filter-group">
        <!-- Redesigned Search Input (Moved before Date Filter) -->
        <div class="position-relative d-flex align-items-center">
          <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3 pms-text-slate-400 pms-text-xs pe-none"></i>
          <input type="text" 
                 id="top-room-search" 
                 placeholder="Search room no, guest..." 
                 value="{{ $searchQuery ?? '' }}" 
                 oninput="onLiveRoomSearch(this.value)" 
                 onkeydown="if(event.key === 'Enter'){ event.preventDefault(); submitTopRoomSearch(this.value); }" 
                 class="pms-h-8-5 pms-pl-8-5 pms-pr-8 pms-text-xs fw-semibold rounded-3 border pms-border-slate-200 bg-white pms-hover-border-slate-300 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-ring-2 pms-focus-ring-indigo-500-15 pms-focus-outline-none pms-transition-all shadow-sm pms-w-44 pms-sm-w-56 pms-text-slate-800 pms-placeholder-text-slate-400">
          <button type="button" 
                  id="top-search-clear-btn" 
                  onclick="clearTopRoomSearch()" 
                  class="position-absolute pms-right-2-5 pms-text-slate-400 pms-hover-text-slate-600 pms-text-xs pms-cursor-pointer {{ empty($searchQuery) ? 'd-none' : '' }}" 
                  title="Clear search">
            <i class="fa-solid fa-circle-xmark"></i>
          </button>
        </div>

        <form method="GET" action="{{ route('frontoffice.reserve') }}" id="reserve-date-filter-form" class="d-flex align-items-center gap-2 flex-wrap m-0">
          <!-- Preserved filters -->
          <input type="hidden" name="status" value="{{ $selectedStatus ?? 'all' }}">
          <input type="hidden" name="type" value="{{ $selectedType ?? 'ALL' }}">
          <input type="hidden" name="floor" value="{{ $selectedFloor ?? 'ALL' }}">
          <input type="hidden" name="bedding" value="{{ $selectedBedding ?? 'ALL' }}">
          <input type="hidden" name="pax" value="{{ $selectedPax ?? 'ALL' }}">
          <input type="hidden" name="amenity" value="{{ $selectedAmenity ?? 'ALL' }}">
          @if(!empty($searchQuery))
            <input type="hidden" name="search" value="{{ $searchQuery }}">
          @endif

          <div class="d-flex align-items-center bg-white border pms-border-slate-300 rounded-3 pms-px-2-5 py-1 shadow-sm gap-2">
            <label for="reserve-from-date" class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-500 d-flex align-items-center pms-gap-1-5 text-nowrap">
              <i class="fa-regular fa-calendar-days pms-text-indigo-500"></i> From:
            </label>
            <input type="date" 
                   name="from_date" 
                   id="reserve-from-date" 
                   class="pms-border-none bg-transparent fw-bold pms-text-xs pms-text-slate-800 pms-cursor-pointer pms-outline-none pms-font-sans" 
                   value="{{ $fromDate }}" 
                   onchange="this.form.submit()" 
                   title="Check-in / Reservation From Date">

            <span class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-400">To:</span>
            <input type="date" 
                   name="to_date" 
                   id="reserve-to-date" 
                   class="pms-border-none bg-transparent fw-bold pms-text-xs pms-text-slate-800 pms-cursor-pointer pms-outline-none pms-font-sans" 
                   value="{{ $toDate }}" 
                   onchange="this.form.submit()" 
                   title="Check-in / Reservation To Date">
          </div>

          <button type="button" 
                  onclick="setReserveDatesToday()" 
                  title="Reset date filter to today" 
                  class="pms-px-2-5 pms-py-1-5 pms-text-xs fw-bold rounded-3 pms-transition-all border pms-cursor-pointer {{ $isToday ? 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-300' : 'bg-white pms-text-slate-600 pms-border-slate-300 pms-hover-bg-slate-50' }}">
            <i class="fa-solid fa-rotate-left"></i> Today
          </button>

          @if($isToday)
            <span class="d-inline-flex align-items-center pms-gap-1-5 pms-bg-emerald-50 pms-text-emerald-700 fw-bold pms-text-11px pms-px-2-5 pms-py-1-5 rounded-3 border pms-border-emerald-200 text-nowrap">
              <span class="pms-w-2 pms-h-2 rounded-pill pms-bg-emerald-500 pms-animate-pulse"></span>
              Live Today ({{ \Carbon\Carbon::parse($fromDate)->format('d M Y') }})
            </span>
          @else
            <span class="d-inline-flex align-items-center pms-gap-1-5 pms-bg-indigo-50 pms-text-indigo-700 fw-bold pms-text-11px pms-px-2-5 pms-py-1-5 rounded-3 border pms-border-indigo-200 text-nowrap">
              <i class="fa-solid fa-calendar-check pms-text-11px"></i>
              {{ \Carbon\Carbon::parse($fromDate)->format('d M Y') }} &rarr; {{ \Carbon\Carbon::parse($toDate)->format('d M Y') }}
            </span>
          @endif
        </form>

        <a href="{{ route('frontoffice.checkin.create') }}" class="d-inline-flex align-items-center gap-2 pms-px-3-5 pms-py-1-5 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 shadow-sm pms-transition-all pms-cursor-pointer ms-auto text-decoration-none">
          <i class="fa-solid fa-calendar-plus"></i> New Reservation
        </a>
      </div>
    </div>

    <!-- Rooms Grid Viewport -->
    <div class="pms-flex-1 overflow-y-auto p-3 pms-bg-slate-50-50 rack-grid-viewport">
      <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-md-grid-cols-4 pms-lg-grid-cols-6 pms-gap-2-5 rack-rooms-container" id="rooms-grid">
        
        @forelse($rackRooms as $rm)
          @php
            $cardClass = 'c-available';
            $badgeText = $rm['cleaning'] ?? 'Available';
            if ($rm['status'] === 'occupied') {
              $cardClass = 'c-occupied';
              $badgeText = $rm['guest']['state'] ?? 'Occupied';
            } elseif ($rm['status'] === 'dirty') {
              $cardClass = 'c-dirty';
              $badgeText = 'Dirty';
            } elseif ($rm['status'] === 'blocked') {
              $cardClass = 'c-blocked';
              $badgeText = 'Blocked';
            } elseif ($rm['status'] === 'available') {
              $cardClass = 'c-cleaned';
              $badgeText = 'Cleaned';
            }
            $roomJsonData = htmlspecialchars(json_encode($rm), ENT_QUOTES, 'UTF-8');
          @endphp

          <div class="rack-card {{ $cardClass }}" 
               onclick="openRoomDetailsModal(this)" 
               data-room-json="{!! $roomJsonData !!}"
               data-room="{{ $rm['room'] }}" 
               data-room-id="{{ $rm['id'] ?? '' }}"
               data-floor="{{ $rm['floor'] }}" 
               data-type="{{ $rm['type'] }}" 
               data-category="{{ $rm['category'] }}"
               data-guest="{{ $rm['guest']['name'] ?? '' }}"
               data-status="{{ $rm['status'] }}"
               data-cleaning="{{ $rm['cleaning'] }}"
               data-operational="{{ $rm['operational_status'] ?? '' }}"
               data-operational-id="{{ $rm['operational_status_id'] ?? '' }}"
               data-housekeeping="{{ $rm['housekeeping_status'] ?? '' }}"
               data-housekeeping-id="{{ $rm['housekeeping_status_id'] ?? '' }}">
            <div class="rack-card-top d-flex justify-content-between align-items-baseline">
              <div class="rack-room-num">{{ $rm['room'] }}</div>
              <div class="rack-room-type text-truncate pms-max-w-120px" title="{{ $rm['type'] }}">{{ $rm['type'] }}</div>
            </div>
            <div class="rack-card-mid my-1 pms-min-h-1-2rem">
              @if($rm['status'] === 'blocked')
                <div class="rack-guest-name pms-text-indigo-600" title="Blocked">Blocked</div>
              @elseif(!empty($rm['guest']['name']))
                <div class="rack-guest-name text-truncate" title="{{ $rm['guest']['name'] }}">{{ $rm['guest']['name'] }}</div>
              @endif
            </div>
            <div class="rack-card-bot d-flex justify-content-end">
              <div class="rack-badge" onclick="openRoomStatusPopover(event, this)" title="Click to update Housekeeping / Operational status">
                <span class="rack-badge-label">{{ $badgeText }}</span>
                <i class="fa-solid fa-chevron-down rack-badge-arrow pms-text-8px pms-opacity-70"></i>
              </div>
            </div>
          </div>
        @empty
          <div class="pms-col-span-full bg-white rounded-4 border border-2 pms-border-dashed pms-border-slate-200 p-5 text-center my-3">
            <div class="pms-text-4xl pms-text-slate-300 pms-mb-3">
              <i class="fa-solid fa-calendar-xmark"></i>
            </div>
            <div class="pms-text-base fw-bold pms-text-slate-800">No Booked / Checked-in Rooms Found</div>
            <div class="pms-text-xs pms-text-slate-500 mt-1 pms-max-w-md mx-auto lh-lg">
              There are no active guest bookings or check-ins recorded for the selected date range 
              <strong class="pms-text-slate-700">({{ \Carbon\Carbon::parse($fromDate)->format('d M Y') }} to {{ \Carbon\Carbon::parse($toDate)->format('d M Y') }})</strong>.
            </div>
            <div class="mt-3 d-flex justify-content-center pms-gap-2-5">
              <button type="button" class="pms-px-3-5 py-2 pms-text-xs fw-bold pms-text-slate-600 bg-white border pms-border-slate-300 pms-hover-bg-slate-50 rounded-3 pms-transition-all pms-cursor-pointer" onclick="setReserveDatesToday()">
                <i class="fa-solid fa-rotate-left"></i> Reset to Today
              </button>
              <a href="{{ route('frontoffice.checkin.create') }}" class="pms-px-3-5 py-2 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 shadow-sm pms-transition-all pms-cursor-pointer text-decoration-none d-inline-flex align-items-center pms-gap-1-5">
                <i class="fa-solid fa-calendar-plus"></i> New Reservation
              </a>
            </div>
          </div>
        @endforelse

      </div>
    </div>
  </div>

  <!-- Right Sidebar: Statistics & Occupancy Pie Chart (Sticky on Desktop) -->
  <aside class="w-100 pms-lg-w-72 bg-white border pms-border-slate-200 rounded-4 shadow-sm p-3 d-flex flex-column pms-gap-3 flex-shrink-0 pms-lg-sticky pms-lg-top-18 pms-lg-self-start pms-max-h-calc-100vh-5-5rem overflow-y-auto scrollbar-none pms-z-20 pms-stats-sidebar">
    <div class="pms-bg-linear-to-r pms-from-amber-500 pms-to-amber-600 pms-text-slate-950 fw-bolder pms-text-xs text-uppercase pms-tracking-wider pms-px-3 py-2 rounded-3 d-flex align-items-center justify-content-center pms-gap-1-5 shadow-sm stats-gold-top">
      <i class="fa-solid fa-crown pms-text-amber-100"></i> SAGAR SONNET
    </div>

    <div class="d-flex flex-column pms-gap-1-5 stats-rows-list">
      <div class="d-flex align-items-center justify-content-between pms-px-3 pms-py-1-5 rounded-2 pms-bg-slate-50 border pms-border-slate-100 pms-text-xs fw-bold stat-strip">
        <span class="d-flex align-items-center gap-2 pms-text-slate-600 lbl"><i class="fa-solid fa-bed pms-text-rose-700"></i>Booked Rooms</span>
        <span class="font-monospace pms-text-slate-900 val">{{ $stats['total_booked'] }}</span>
      </div>
      <div class="d-flex align-items-center justify-content-between pms-px-3 pms-py-1-5 rounded-2 pms-bg-slate-50 border pms-border-slate-100 pms-text-xs fw-bold stat-strip">
        <span class="d-flex align-items-center gap-2 pms-text-slate-600 lbl"><i class="fa-solid fa-key pms-text-emerald-600"></i>Checked In</span>
        <span class="font-monospace pms-text-slate-900 val">{{ $stats['checked_in'] }}</span>
      </div>
      <div class="d-flex align-items-center justify-content-between pms-px-3 pms-py-1-5 rounded-2 pms-bg-slate-50 border pms-border-slate-100 pms-text-xs fw-bold stat-strip">
        <span class="d-flex align-items-center gap-2 pms-text-slate-600 lbl"><i class="fa-solid fa-hotel pms-text-amber-500"></i>Stay Over</span>
        <span class="font-monospace pms-text-slate-900 val">{{ $stats['stay_over'] }}</span>
      </div>
      <div class="d-flex align-items-center justify-content-between pms-px-3 pms-py-1-5 rounded-2 pms-bg-slate-50 border pms-border-slate-100 pms-text-xs fw-bold stat-strip">
        <span class="d-flex align-items-center gap-2 pms-text-slate-600 lbl"><i class="fa-solid fa-calendar-check pms-text-indigo-500"></i>Confirmed</span>
        <span class="font-monospace pms-text-slate-900 val">{{ $stats['confirmed'] }}</span>
      </div>
      <div class="d-flex align-items-center justify-content-between pms-px-3 pms-py-1-5 rounded-2 pms-bg-slate-50 border pms-border-slate-100 pms-text-xs fw-bold stat-strip">
        <span class="d-flex align-items-center gap-2 pms-text-slate-600 lbl"><i class="fa-solid fa-user-check pms-text-cyan-600"></i>Arrived</span>
        <span class="font-monospace pms-text-slate-900 val">{{ $stats['arrived'] }}</span>
      </div>
      <div class="d-flex align-items-center justify-content-between pms-px-3 pms-py-1-5 rounded-2 pms-bg-slate-50 border pms-border-slate-100 pms-text-xs fw-bold stat-strip">
        <span class="d-flex align-items-center gap-2 pms-text-slate-600 lbl"><i class="fa-solid fa-plane-arrival pms-text-cyan-500"></i>Expected Arrival</span>
        <span class="font-monospace pms-text-slate-900 val">{{ $stats['expected_arrival'] }}</span>
      </div>
      <div class="d-flex align-items-center justify-content-between pms-px-3 pms-py-1-5 rounded-2 pms-bg-slate-50 border pms-border-slate-100 pms-text-xs fw-bold stat-strip">
        <span class="d-flex align-items-center gap-2 pms-text-slate-600 lbl"><i class="fa-solid fa-plane-departure pms-text-amber-500"></i>Expected Departure</span>
        <span class="font-monospace pms-text-slate-900 val">{{ $stats['expected_departure'] }}</span>
      </div>
      <div class="d-flex align-items-center justify-content-between pms-px-3 pms-py-1-5 rounded-2 pms-bg-slate-50 border pms-border-slate-100 pms-text-xs fw-bold stat-strip">
        <span class="d-flex align-items-center gap-2 pms-text-slate-600 lbl"><i class="fa-solid fa-user-group pms-text-indigo-600"></i>In-House Pax</span>
        <span class="font-monospace pms-text-slate-900 val">{{ $stats['total_pax'] }}</span>
      </div>
      <div class="d-flex align-items-center justify-content-between pms-px-3 pms-py-1-5 rounded-2 pms-bg-slate-50 border pms-border-slate-100 pms-text-xs fw-bold stat-strip">
        <span class="d-flex align-items-center gap-2 pms-text-slate-600 lbl"><i class="fa-solid fa-percent pms-text-emerald-600"></i>Occupancy</span>
        <span class="font-monospace pms-text-slate-900 val">{{ $stats['occupancy_percentage'] }}%</span>
      </div>
    </div>

    <!-- Occupancy & Status Pie Chart Section -->
    <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-3 d-flex flex-column align-items-center stats-pie-section">
      <div class="w-100 d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom pms-border-slate-200">
        <span class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-600 d-flex align-items-center pms-gap-1-5">
          <i class="fa-solid fa-chart-pie pms-text-indigo-500"></i> Booked Status
        </span>
        <span class="pms-text-xs fw-bolder pms-text-indigo-700 font-monospace">
          {{ $stats['total_booked'] }}/{{ $stats['total_rooms'] }} Rooms
        </span>
      </div>

      <!-- Perfect Circular Donut Pie Chart -->
      @php
        $pCheckedIn = $stats['percentages']['checked_in'];
        $pStayOver = $stats['percentages']['stay_over'];
        $pConfirmed = $stats['percentages']['confirmed'];
        $pArrived = $stats['percentages']['arrived'];

        $stop1 = $pCheckedIn;
        $stop2 = $stop1 + $pStayOver;
        $stop3 = $stop2 + $pConfirmed;
      @endphp
      <div class="position-relative pms-w-28 pms-h-28 my-1 d-flex align-items-center justify-content-center pie-donut-container">
        <div class="w-100 h-100 rounded-pill shadow-sm" style="background: conic-gradient(
            #10b981 0% {{ $stop1 }}%,
            #f59e0b {{ $stop1 }}% {{ $stop2 }}%,
            #6366f1 {{ $stop2 }}% {{ $stop3 }}%,
            #06b6d4 {{ $stop3 }}% 100%
          );">
        </div>
        <!-- Center Hole for Donut Style -->
        <div class="position-absolute pms-w-14 pms-h-14 rounded-pill bg-white d-flex flex-column align-items-center justify-content-center shadow-sm">
          <span class="pms-text-sm fw-bolder pms-text-slate-900 font-monospace lh-1">{{ $stats['total_booked'] }}</span>
          <span class="pms-text-8px fw-bold pms-text-slate-400 text-uppercase pms-tracking-tight pms-mt-0-5">Booked</span>
        </div>
      </div>

      <!-- Status Breakdown Grid (2x2 Clean Stacked Design) -->
      <div class="bs-grid pms-grid-cols-2 pms-gap-1-5 w-100 mt-2">
        <div class="pms-bg-emerald-50-80 border pms-border-emerald-200 rounded-2 pms-p-1-5 d-flex flex-column">
          <div class="d-flex align-items-center justify-content-between pms-text-10px fw-bold pms-text-emerald-800">
            <span class="d-flex align-items-center gap-1"><span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-emerald-500"></span> Checked In</span>
            <span class="font-monospace fw-bolder pms-text-emerald-700">{{ $stats['checked_in'] }}</span>
          </div>
          <div class="pms-text-9px fw-bold pms-text-emerald-600 text-end pms-opacity-80">{{ $stats['percentages']['checked_in'] }}%</div>
        </div>

        <div class="pms-bg-amber-50-80 border pms-border-amber-200 rounded-2 pms-p-1-5 d-flex flex-column">
          <div class="d-flex align-items-center justify-content-between pms-text-10px fw-bold pms-text-amber-800">
            <span class="d-flex align-items-center gap-1"><span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-amber-500"></span> Stay Over</span>
            <span class="font-monospace fw-bolder pms-text-amber-700">{{ $stats['stay_over'] }}</span>
          </div>
          <div class="pms-text-9px fw-bold pms-text-amber-600 text-end pms-opacity-80">{{ $stats['percentages']['stay_over'] }}%</div>
        </div>

        <div class="pms-bg-indigo-50-80 border pms-border-indigo-200 rounded-2 pms-p-1-5 d-flex flex-column">
          <div class="d-flex align-items-center justify-content-between pms-text-10px fw-bold pms-text-indigo-800">
            <span class="d-flex align-items-center gap-1"><span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-indigo-500"></span> Confirmed</span>
            <span class="font-monospace fw-bolder pms-text-indigo-700">{{ $stats['confirmed'] }}</span>
          </div>
          <div class="pms-text-9px fw-bold pms-text-indigo-600 text-end pms-opacity-80">{{ $stats['percentages']['confirmed'] }}%</div>
        </div>

        <div class="pms-bg-cyan-50-80 border pms-border-cyan-200 rounded-2 pms-p-1-5 d-flex flex-column">
          <div class="d-flex align-items-center justify-content-between pms-text-10px fw-bold pms-text-cyan-800">
            <span class="d-flex align-items-center gap-1"><span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-cyan-500"></span> Arrived</span>
            <span class="font-monospace fw-bolder pms-text-cyan-700">{{ $stats['arrived'] }}</span>
          </div>
          <div class="pms-text-9px fw-bold pms-text-cyan-600 text-end pms-opacity-80">{{ $stats['percentages']['arrived'] }}%</div>
        </div>
      </div>
    </div>
  </aside>

</main>

<!-- Bottom Toolbar (Sticky, Single Line, No Wrapping, Same Height) -->
<footer class="pms-bg-white-95 pms-backdrop-blur-md border-top pms-border-slate-200 pms-px-3 pms-sm-px-4 pms-lg-px-5 py-2 d-flex align-items-center justify-content-between pms-gap-3 shadow-sm pms-z-30 position-sticky bottom-0 flex-shrink-0 overflow-x-auto scrollbar-none flex-nowrap pms-bottom-bar">
  @php
    $chipBase = "pms-h-8-5 pms-px-3 rounded-2 border pms-text-xs fw-bold pms-cursor-pointer pms-transition-all d-inline-flex align-items-center pms-gap-1-5 text-nowrap lh-1 legend-chip";
  @endphp
  <div class="d-flex align-items-center pms-gap-1-5 legend-chips flex-shrink-0 flex-nowrap">
    <div class="{{ $chipBase }} {{ in_array($selectedStatus, ['all', '']) ? 'pms-bg-slate-900 pms-border-slate-900 text-white active-chip' : 'pms-bg-slate-50 pms-border-slate-200 pms-text-slate-700 pms-hover-bg-slate-100' }} chip-all" onclick="applyReserveStatusFilter('all')">
      <span class="chip-lbl">All Booked</span>
      <span class="pms-h-5 pms-px-1-5 rounded-1 {{ in_array($selectedStatus, ['all', '']) ? 'pms-bg-slate-800 text-white' : 'bg-white border' }} font-monospace pms-text-10px d-inline-flex align-items-center justify-content-center chip-cnt">{{ $stats['total_booked'] }}</span>
    </div>
    <div class="{{ $chipBase }} {{ $selectedStatus === 'checked in' ? 'pms-bg-emerald-50 pms-border-emerald-300 pms-text-emerald-700 pms-ring-2 pms-ring-emerald-400 active-chip' : 'pms-bg-slate-50 pms-border-slate-200 pms-text-slate-700 pms-hover-bg-slate-100' }} chip-avl" onclick="applyReserveStatusFilter('checked in')">
      <span class="chip-lbl">Checked In</span>
      <span class="pms-h-5 pms-px-1-5 rounded-1 bg-white border font-monospace pms-text-10px d-inline-flex align-items-center justify-content-center chip-cnt">{{ $stats['checked_in'] }}</span>
    </div>
    <div class="{{ $chipBase }} {{ $selectedStatus === 'stay over' ? 'pms-bg-amber-50 pms-border-amber-300 pms-text-amber-700 pms-ring-2 pms-ring-amber-400 active-chip' : 'pms-bg-slate-50 pms-border-slate-200 pms-text-slate-700 pms-hover-bg-slate-100' }} chip-drt" onclick="applyReserveStatusFilter('stay over')">
      <span class="chip-lbl">Stay Over</span>
      <span class="pms-h-5 pms-px-1-5 rounded-1 bg-white border font-monospace pms-text-10px d-inline-flex align-items-center justify-content-center chip-cnt">{{ $stats['stay_over'] }}</span>
    </div>
    <div class="{{ $chipBase }} {{ $selectedStatus === 'confirmed' ? 'pms-bg-indigo-50 pms-border-indigo-300 pms-text-indigo-700 pms-ring-2 pms-ring-indigo-400 active-chip' : 'pms-bg-slate-50 pms-border-slate-200 pms-text-slate-700 pms-hover-bg-slate-100' }} chip-blk" onclick="applyReserveStatusFilter('confirmed')">
      <span class="chip-lbl">Confirmed</span>
      <span class="pms-h-5 pms-px-1-5 rounded-1 bg-white border font-monospace pms-text-10px d-inline-flex align-items-center justify-content-center chip-cnt">{{ $stats['confirmed'] }}</span>
    </div>
    @if($stats['arrived'] > 0)
      <div class="{{ $chipBase }} {{ $selectedStatus === 'arrived' ? 'pms-bg-cyan-50 pms-border-cyan-300 pms-text-cyan-700 pms-ring-2 pms-ring-cyan-400 active-chip' : 'pms-bg-slate-50 pms-border-slate-200 pms-text-slate-700 pms-hover-bg-slate-100' }} chip-occ" onclick="applyReserveStatusFilter('arrived')">
        <span class="chip-lbl">Arrived</span>
        <span class="pms-h-5 pms-px-1-5 rounded-1 bg-white border font-monospace pms-text-10px d-inline-flex align-items-center justify-content-center chip-cnt">{{ $stats['arrived'] }}</span>
      </div>
    @endif
  </div>

  <form method="GET" action="{{ route('frontoffice.reserve') }}" id="backend-filter-form" class="d-flex align-items-center pms-gap-1-5 flex-shrink-0 flex-nowrap bottom-actions">
    <input type="hidden" name="from_date" value="{{ $fromDate }}">
    <input type="hidden" name="to_date" value="{{ $toDate }}">
    <input type="hidden" name="status" id="filter-status-val" value="{{ $selectedStatus ?? 'all' }}">
    <input type="hidden" name="search" id="filter-search-val" value="{{ $searchQuery ?? '' }}">

    <button type="button" class="btn-ui-secondary pms-h-8-5 pms-px-3 pms-text-xs d-inline-flex align-items-center pms-gap-1-5 fw-bold rounded-2 border lh-1 text-nowrap pms-cursor-pointer pms-btn-action" onclick="if(typeof PmsAlert !== 'undefined') PmsAlert.toast('Notification sent to front desk supervisors!', 'info'); else alert('Notification sent to front desk supervisors!');">
      <i class="fa-solid fa-bell pms-text-indigo-600"></i> Notify
    </button>
    <a href="{{ route('frontoffice.reserve') }}" class="btn-ui-secondary pms-h-8-5 pms-px-3 pms-text-xs d-inline-flex align-items-center pms-gap-1-5 fw-bold rounded-2 border lh-1 text-nowrap pms-cursor-pointer pms-btn-action">
      <i class="fa-solid fa-rotate pms-text-cyan-600"></i> Refresh
    </a>
    
    <select name="type" class="pms-select pms-h-8-5 pms-text-xs pms-pl-3 pms-pr-7-5 rounded-2 border pms-border-slate-200 bg-white fw-semibold pms-cursor-pointer lh-1" id="filter-type" onchange="submitBackendFilter()" title="Filter by Room Type">
      <option value="ALL" {{ ($selectedType ?? 'ALL') === 'ALL' ? 'selected' : '' }}>All Types</option>
      @foreach($categories as $cat)
        <option value="{{ strtoupper($cat->name) }}" {{ ($selectedType ?? '') === strtoupper($cat->name) ? 'selected' : '' }}>{{ $cat->name }}</option>
      @endforeach
    </select>

    <select name="floor" class="pms-select pms-h-8-5 pms-text-xs pms-pl-3 pms-pr-7-5 rounded-2 border pms-border-slate-200 bg-white fw-semibold pms-cursor-pointer lh-1" id="filter-floor" onchange="submitBackendFilter()" title="Filter by Floor">
      <option value="ALL" {{ ($selectedFloor ?? 'ALL') === 'ALL' ? 'selected' : '' }}>All Floor</option>
      @foreach($floors as $fl)
        <option value="{{ $fl->floor }}" {{ strval($selectedFloor ?? '') === strval($fl->floor) ? 'selected' : '' }}>Floor {{ $fl->floor }}</option>
      @endforeach
    </select>

    <select name="bedding" class="pms-select pms-h-8-5 pms-text-xs pms-pl-3 pms-pr-7-5 rounded-2 border pms-border-slate-200 bg-white fw-semibold pms-cursor-pointer lh-1" id="filter-bedding" onchange="submitBackendFilter()" title="Filter by Bedding Configuration">
      <option value="ALL" {{ ($selectedBedding ?? 'ALL') === 'ALL' ? 'selected' : '' }}>All Bedding</option>
      @foreach($beddingConfigs as $bc)
        <option value="{{ $bc->id }}" {{ strval($selectedBedding ?? '') === strval($bc->id) ? 'selected' : '' }}>{{ $bc->name }}</option>
      @endforeach
    </select>

    <select name="pax" class="pms-select pms-h-8-5 pms-text-xs pms-pl-3 pms-pr-7-5 rounded-2 border pms-border-slate-200 bg-white fw-semibold pms-cursor-pointer lh-1" id="filter-pax" onchange="submitBackendFilter()" title="Filter by Pax Capacity">
      <option value="ALL" {{ ($selectedPax ?? 'ALL') === 'ALL' ? 'selected' : '' }}>All Pax</option>
      <option value="1" {{ strval($selectedPax ?? '') === '1' ? 'selected' : '' }}>1 Pax</option>
      <option value="2" {{ strval($selectedPax ?? '') === '2' ? 'selected' : '' }}>2 Pax</option>
      <option value="3" {{ strval($selectedPax ?? '') === '3' ? 'selected' : '' }}>3 Pax</option>
      <option value="4" {{ strval($selectedPax ?? '') === '4' ? 'selected' : '' }}>4 Pax</option>
      <option value="6" {{ strval($selectedPax ?? '') === '6' ? 'selected' : '' }}>6 Pax</option>
    </select>

    <select name="amenity" class="pms-select pms-h-8-5 pms-text-xs pms-pl-3 pms-pr-7-5 rounded-2 border pms-border-slate-200 bg-white fw-semibold pms-cursor-pointer lh-1" id="filter-amenity" onchange="submitBackendFilter()" title="Filter by Amenities">
      <option value="ALL" {{ ($selectedAmenity ?? 'ALL') === 'ALL' ? 'selected' : '' }}>All Amenities</option>
      @foreach($amenitiesList as $amn)
        <option value="{{ $amn->id }}" {{ strval($selectedAmenity ?? '') === strval($amn->id) ? 'selected' : '' }}>{{ $amn->name }}</option>
      @endforeach
    </select>
  </form>
</footer>
@endsection

@push('scripts')
<script>
  function setReserveDatesToday() {
    const today = '{{ $today }}';
    const fromInput = document.getElementById('reserve-from-date');
    const toInput = document.getElementById('reserve-to-date');
    if (fromInput) fromInput.value = today;
    if (toInput) toInput.value = today;
    document.getElementById('reserve-date-filter-form').submit();
  }

  function applyReserveStatusFilter(statusVal) {
    const form = document.getElementById('backend-filter-form');
    const input = document.getElementById('filter-status-val');
    if (form && input) {
      input.value = statusVal;
      form.submit();
    }
  }

  function submitBackendFilter() {
    const form = document.getElementById('backend-filter-form');
    if (form) form.submit();
  }
</script>
@endpush
