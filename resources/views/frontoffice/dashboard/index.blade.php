@extends('frontoffice.layouts.app')

@section('title', 'Front Office - Hotel Sagar Sonnet CRM / PMS')

@section('content')
<!-- Main Viewport: Room Rack Grid & Right Sidebar -->
<main class="pms-flex-1 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column flex-lg-row align-items-start gap-3 pms-main-viewport">
  
  <!-- Left: All Rooms Rack Panel -->
  <div class="pms-flex-1 bg-white border pms-border-slate-200 rounded-4 shadow-sm d-flex flex-column overflow-hidden pms-rack-panel">
    <div class="pms-p-3-5 pms-sm-px-5 border-bottom pms-border-slate-200 d-flex flex-wrap align-items-center justify-content-between pms-gap-3 pms-bg-slate-50-70 rack-title-bar">
      <div>
        <h2 class="pms-text-sm pms-sm-text-base fw-bolder pms-text-slate-900 d-flex align-items-center gap-2 m-0">
          <i class="fa-solid fa-th-large pms-text-indigo-600"></i> All Rooms
        </h2>
        <span class="pms-text-11px pms-text-slate-500 fw-bold">Hotel Sagar Sonnet • {{ $stats['total'] }} Total Rooms</span>
      </div>

      <!-- Real-Time Date Filter Navigator & Search -->
      <div class="d-flex align-items-center gap-2 pms-date-filter-group flex-wrap">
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

        <div class="d-flex align-items-center bg-white border pms-border-slate-300 rounded-3 px-1 pms-py-0-5 shadow-sm">
          <button type="button" class="pms-w-7 pms-h-7 rounded-2 d-flex align-items-center justify-content-center pms-text-slate-500 pms-hover-bg-slate-100 pms-hover-text-slate-800 pms-transition-all btn-date-step" onclick="changeDateFilter(-1)" title="Previous Day ({{ \Carbon\Carbon::parse($prevDate)->format('d M') }})">
            <i class="fa-solid fa-chevron-left pms-text-11px"></i>
          </button>
          
          <button type="button" class="pms-px-2-5 py-1 pms-text-xs fw-bolder rounded-2 pms-transition-all btn-date-today {{ $isToday ? 'pms-bg-emerald-100 pms-text-emerald-800' : 'pms-text-slate-600 pms-hover-bg-slate-100' }}" onclick="setDateFilterToday()" title="Jump to Today">
            Today
          </button>
          
          <div class="d-flex align-items-center pms-gap-1-5 px-2 border-start border-end pms-border-slate-200">
            <i class="fa-regular fa-calendar-days pms-text-indigo-500 pms-text-xs"></i>
            <input type="date" id="pms-calendar-input" value="{{ $selectedDate }}" onchange="onDateFilterChanged(this.value)" class="pms-border-none bg-transparent fw-bold pms-text-xs pms-text-slate-800 pms-cursor-pointer pms-outline-none pms-font-sans">
          </div>

          <button type="button" class="pms-w-7 pms-h-7 rounded-2 d-flex align-items-center justify-content-center pms-text-slate-500 pms-hover-bg-slate-100 pms-hover-text-slate-800 pms-transition-all btn-date-step" onclick="changeDateFilter(1)" title="Next Day ({{ \Carbon\Carbon::parse($nextDate)->format('d M') }})">
            <i class="fa-solid fa-chevron-right pms-text-11px"></i>
          </button>
        </div>

        @if($isToday)
          <span class="d-inline-flex align-items-center pms-gap-1-5 pms-bg-emerald-50 pms-text-emerald-700 fw-bold pms-text-11px pms-px-2-5 py-1 rounded-3 border pms-border-emerald-200">
            <span class="pms-w-2 pms-h-2 rounded-pill pms-bg-emerald-500 pms-animate-pulse"></span>
            Live Today
          </span>
        @else
          <span class="d-inline-flex align-items-center pms-gap-1-5 pms-bg-indigo-50 pms-text-indigo-700 fw-bold pms-text-11px pms-px-2-5 py-1 rounded-3 border pms-border-indigo-200">
            <i class="fa-solid fa-calendar-day pms-text-11px"></i>
            {{ \Carbon\Carbon::parse($selectedDate)->format('D, d M Y') }}
          </span>
        @endif
      </div>
    </div>

    <div class="pms-flex-1 overflow-y-auto p-3 pms-bg-slate-50-50 rack-grid-viewport">
      @if(!empty($stats['arrival_hold']) && $stats['arrival_hold'] > 0)
        <div class="pms-mb-3 pms-px-3-5 pms-py-2-5 pms-bg-linear-to-r pms-from-amber-50 pms-to-orange-50 border pms-border-amber-200 rounded-3 d-flex align-items-center justify-content-between gap-2 shadow-sm">
          <div class="d-flex align-items-center pms-gap-2-5 pms-text-xs pms-text-amber-950 fw-bold">
            <span class="pms-w-6 pms-h-6 rounded-pill pms-bg-amber-500 text-white d-flex align-items-center justify-content-center pms-text-10px flex-shrink-0 shadow-sm">
              <i class="fa-solid fa-shield-halved"></i>
            </span>
            <span>
              <strong>Inventory Protection Active:</strong>
              {{ $stats['arrival_hold'] }} Confirmed Arrival(s) are holding rooms today. You can book any vacant room, but at least {{ $stats['arrival_hold'] }} room(s) will remain held for these arrivals.
            </span>
          </div>
          <a href="{{ url('front-office/arrivals') }}" class="btn-ui-secondary pms-text-11px fw-bold pms-px-3 py-1 rounded-2 border pms-border-amber-300 bg-white pms-text-amber-900 pms-hover-bg-amber-100 pms-transition d-inline-flex align-items-center pms-gap-1-5 text-decoration-none flex-shrink-0 shadow-sm">
            <i class="fa-solid fa-list-check"></i> View Arrivals
          </a>
        </div>
      @endif
      <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-md-grid-cols-4 pms-lg-grid-cols-6 pms-gap-2-5 rack-rooms-container" id="rooms-grid">
        
        @foreach($rackRooms as $rm)
          @php
            $cardClass = 'c-available';
            $badgeText = $rm['cleaning'];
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
              @if(!empty($rm['guest']['name']))
                <div class="rack-guest-name text-truncate" title="{{ $rm['guest']['name'] }}">{{ $rm['guest']['name'] }}</div>
              @elseif($rm['status'] === 'blocked')
                <div class="rack-guest-name pms-text-indigo-600" title="Blocked">Blocked</div>
              @endif
            </div>
            <div class="rack-card-bot d-flex justify-content-end">
              <div class="rack-badge" onclick="openRoomStatusPopover(event, this)" title="Click to update Housekeeping / Operational status">
                <span class="rack-badge-label">{{ $badgeText }}</span>
                <i class="fa-solid fa-chevron-down rack-badge-arrow pms-text-8px pms-opacity-70"></i>
              </div>
            </div>
          </div>
        @endforeach

      </div>
    </div>
  </div>

  <!-- Right Sidebar: Statistics & Occupancy Pie Chart (Sticky on Desktop) -->
  <aside class="w-100 pms-lg-w-72 bg-white border pms-border-slate-200 rounded-4 shadow-sm p-3 d-flex flex-column pms-gap-3 flex-shrink-0 pms-lg-sticky pms-lg-top-18 pms-lg-self-start pms-max-h-calc-100vh-5-5rem overflow-y-auto scrollbar-none pms-z-20 pms-stats-sidebar">
    <a href="{{ route('frontoffice.directory', ['type' => 'occupancy', 'date' => $selectedDate]) }}" class="pms-bg-linear-to-r pms-from-amber-500 pms-to-amber-600 pms-hover-from-amber-600 pms-hover-to-amber-700 pms-text-slate-950 fw-bolder pms-text-xs text-uppercase pms-tracking-wider pms-px-3 py-2 rounded-3 d-flex align-items-center justify-content-center pms-gap-1-5 shadow-sm stats-gold-top pms-cursor-pointer pms-transition-all pms-active-scale-0-99 text-decoration-none" title="Click to view full room occupancy directory">
      <i class="fa-solid fa-crown pms-text-amber-100"></i> SAGAR SONNET
    </a>

    <div class="d-flex flex-column pms-gap-1-5 stats-rows-list">
      <!-- Occupied -->
      <a href="{{ route('frontoffice.directory', ['type' => 'occupied', 'date' => $selectedDate]) }}" class="d-flex align-items-center justify-content-between pms-px-3 py-2 rounded-3 pms-bg-slate-50 pms-hover-bg-rose-50-80 border pms-border-slate-100 pms-hover-border-rose-200 pms-text-xs fw-bold stat-strip pms-cursor-pointer pms-transition-all pms-active-scale-0-98 group text-decoration-none" title="Click to view all Occupied Rooms & Residing Guests">
        <span class="d-flex align-items-center gap-2 pms-text-slate-600 pms-group-hover-text-rose-700 lbl"><i class="fa-solid fa-bed pms-text-rose-500"></i>Occupied</span>
        <span class="font-monospace pms-text-slate-900 pms-group-hover-text-rose-700 fw-bold val">{{ $stats['occupied'] }}</span>
      </a>

      <!-- Arrivals Hold (visible if there are unassigned confirmed arrivals) -->
      @if(!empty($stats['arrival_hold']) && $stats['arrival_hold'] > 0)
      <a href="{{ route('frontoffice.directory', ['type' => 'arrival_hold', 'date' => $selectedDate]) }}" class="d-flex align-items-center justify-content-between pms-px-3 py-2 rounded-3 pms-bg-amber-50 pms-hover-bg-amber-100-80 border pms-border-amber-200 pms-hover-border-amber-300 pms-text-xs fw-bold stat-strip pms-cursor-pointer pms-transition-all pms-active-scale-0-98 group text-decoration-none" title="{{ $stats['arrival_hold'] }} unassigned arrival(s) holding room inventory - Click to view">
        <span class="d-flex align-items-center gap-2 pms-text-amber-800 pms-group-hover-text-amber-950 lbl"><i class="fa-solid fa-clock pms-text-amber-600"></i>Arrivals Hold</span>
        <span class="font-monospace pms-text-amber-900 pms-group-hover-text-amber-950 fw-bolder val">{{ $stats['arrival_hold'] }}</span>
      </a>
      @endif

      <!-- Today's In -->
      <a href="{{ route('frontoffice.directory', ['type' => 'checked_in', 'date' => $selectedDate]) }}" class="d-flex align-items-center justify-content-between pms-px-3 py-2 rounded-3 pms-bg-slate-50 pms-hover-bg-emerald-50-80 border pms-border-slate-100 pms-hover-border-emerald-200 pms-text-xs fw-bold stat-strip pms-cursor-pointer pms-transition-all pms-active-scale-0-98 group text-decoration-none" title="Click to view guests who checked in today">
        <span class="d-flex align-items-center gap-2 pms-text-slate-600 pms-group-hover-text-emerald-700 lbl"><i class="fa-solid fa-arrow-right-to-bracket pms-text-emerald-600"></i>Today's In</span>
        <span class="font-monospace pms-text-slate-900 pms-group-hover-text-emerald-700 fw-bold val">{{ $stats['checked_in'] }}</span>
      </a>

      <!-- Today's Out -->
      <a href="{{ route('frontoffice.directory', ['type' => 'checked_out', 'date' => $selectedDate]) }}" class="d-flex align-items-center justify-content-between pms-px-3 py-2 rounded-3 pms-bg-slate-50 pms-hover-bg-rose-50-80 border pms-border-slate-100 pms-hover-border-rose-200 pms-text-xs fw-bold stat-strip pms-cursor-pointer pms-transition-all pms-active-scale-0-98 group text-decoration-none" title="Click to view guests departing today">
        <span class="d-flex align-items-center gap-2 pms-text-slate-600 pms-group-hover-text-rose-700 lbl"><i class="fa-solid fa-arrow-right-from-bracket pms-text-rose-500"></i>Today's Out</span>
        <span class="font-monospace pms-text-slate-900 pms-group-hover-text-rose-700 fw-bold val">{{ $stats['checked_out'] }}</span>
      </a>

      <!-- Total Pax -->
      <a href="{{ route('frontoffice.directory', ['type' => 'total_pax', 'date' => $selectedDate]) }}" class="d-flex align-items-center justify-content-between pms-px-3 py-2 rounded-3 pms-bg-slate-50 pms-hover-bg-indigo-50-80 border pms-border-slate-100 pms-hover-border-indigo-200 pms-text-xs fw-bold stat-strip pms-cursor-pointer pms-transition-all pms-active-scale-0-98 group text-decoration-none" title="Click to view total in-house occupants & pax directory">
        <span class="d-flex align-items-center gap-2 pms-text-slate-600 pms-group-hover-text-indigo-700 lbl"><i class="fa-solid fa-user-group pms-text-indigo-500"></i>Total Pax</span>
        <span class="font-monospace pms-text-slate-900 pms-group-hover-text-indigo-700 fw-bold val">{{ $stats['total_pax'] }}</span>
      </a>

      <!-- Cleaned (Static Info) -->
      <div class="d-flex align-items-center justify-content-between pms-px-3 py-2 rounded-3 pms-bg-slate-50 border pms-border-slate-100 pms-text-xs fw-bold stat-strip user-select-none" title="Cleaned Rooms: {{ $stats['cleaned_ratio'] }}">
        <span class="d-flex align-items-center gap-2 pms-text-slate-600 lbl"><i class="fa-solid fa-broom pms-text-emerald-500"></i>Cleaned</span>
        <span class="font-monospace pms-text-slate-900 fw-bold val">{{ $stats['cleaned_ratio'] }}</span>
      </div>
    </div>

    <!-- Occupancy & Status Pie Chart Section -->
    <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-3 d-flex flex-column align-items-center stats-pie-section">
      <a href="{{ route('frontoffice.directory', ['type' => 'occupancy', 'date' => $selectedDate]) }}" class="w-100 d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom pms-border-slate-200 pms-cursor-pointer group text-decoration-none" title="Click to open Occupancy Directory">
        <span class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-600 pms-group-hover-text-indigo-600 d-flex align-items-center pms-gap-1-5 pms-transition-colors">
          <i class="fa-solid fa-chart-pie pms-text-indigo-500"></i> Room Occupancy
        </span>
        <span class="pms-text-xs fw-bolder pms-text-indigo-700 font-monospace pms-group-hover-underline">
          {{ $stats['occupied'] }}/{{ $stats['total'] }}
        </span>
      </a>

      <!-- Donut Chart (Clickable) -->
      <a href="{{ route('frontoffice.directory', ['type' => 'occupancy', 'date' => $selectedDate]) }}" class="position-relative pms-w-28 pms-h-28 my-1 d-flex align-items-center justify-content-center pie-donut-container pms-cursor-pointer pms-hover-scale-105 pms-transition-transform text-decoration-none" title="Click to inspect all room statuses">
        <div class="w-100 h-100 rounded-pill shadow-sm" style="background: conic-gradient(
            #e11d48 0% {{ $stats['percentages']['occupied'] }}%,
            #10b981 {{ $stats['percentages']['occupied'] }}% {{ $stats['percentages']['occupied'] + $stats['percentages']['available'] }}%,
            #f59e0b {{ $stats['percentages']['occupied'] + $stats['percentages']['available'] }}% {{ $stats['percentages']['occupied'] + $stats['percentages']['available'] + $stats['percentages']['dirty'] }}%,
            #6366f1 {{ $stats['percentages']['occupied'] + $stats['percentages']['available'] + $stats['percentages']['dirty'] }}% 100%
          );">
        </div>
        <!-- Center Hole -->
        <div class="position-absolute pms-w-14 pms-h-14 rounded-pill bg-white d-flex flex-column align-items-center justify-content-center shadow-sm">
          <span class="pms-text-sm fw-bolder pms-text-slate-900 font-monospace lh-1">{{ $stats['percentages']['occupied'] }}%</span>
          <span class="pms-text-8px fw-bold pms-text-slate-400 text-uppercase pms-tracking-tight pms-mt-0-5">Occupied</span>
        </div>
      </a>

      <!-- Breakdown Grid -->
      <div class="bs-grid pms-grid-cols-2 pms-gap-1-5 w-100 mt-2">
        <!-- Occ Card (Clickable) -->
        <a href="{{ route('frontoffice.directory', ['type' => 'occupied', 'date' => $selectedDate]) }}" class="pms-bg-rose-50-80 pms-hover-bg-rose-100 border pms-border-rose-200 rounded-2 pms-p-1-5 d-flex flex-column pms-cursor-pointer pms-transition-all pms-active-scale-0-98 text-decoration-none" title="View Occupied Rooms">
          <div class="d-flex align-items-center justify-content-between pms-text-10px fw-bold pms-text-rose-800">
            <span class="d-flex align-items-center gap-1"><span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-rose-500"></span> Occ</span>
            <span class="font-monospace fw-bolder pms-text-rose-700">{{ $stats['occupied'] }}</span>
          </div>
          <div class="pms-text-9px fw-bold pms-text-rose-600 text-end pms-opacity-80">{{ $stats['percentages']['occupied'] }}%</div>
        </a>

        <!-- Clean Card (Static, No link) -->
        <div class="pms-bg-emerald-50-80 border pms-border-emerald-200 rounded-2 pms-p-1-5 d-flex flex-column user-select-none" title="Cleaned & Ready Rooms: {{ $stats['available'] }}">
          <div class="d-flex align-items-center justify-content-between pms-text-10px fw-bold pms-text-emerald-800">
            <span class="d-flex align-items-center gap-1"><span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-emerald-500"></span> Clean</span>
            <span class="font-monospace fw-bolder pms-text-emerald-700">{{ $stats['available'] }}</span>
          </div>
          <div class="pms-text-9px fw-bold pms-text-emerald-600 text-end pms-opacity-80">{{ $stats['percentages']['available'] }}%</div>
        </div>

        <!-- Dirty Card (Clickable) -->
        <a href="{{ route('frontoffice.directory', ['type' => 'dirty', 'date' => $selectedDate]) }}" class="pms-bg-amber-50-80 pms-hover-bg-amber-100 border pms-border-amber-200 rounded-2 pms-p-1-5 d-flex flex-column pms-cursor-pointer pms-transition-all pms-active-scale-0-98 text-decoration-none" title="View Dirty / Housekeeping Due Rooms">
          <div class="d-flex align-items-center justify-content-between pms-text-10px fw-bold pms-text-amber-800">
            <span class="d-flex align-items-center gap-1"><span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-amber-500"></span> Dirty</span>
            <span class="font-monospace fw-bolder pms-text-amber-700">{{ $stats['dirty'] }}</span>
          </div>
          <div class="pms-text-9px fw-bold pms-text-amber-600 text-end pms-opacity-80">{{ $stats['percentages']['dirty'] }}%</div>
        </a>

        <!-- Block Card (Clickable) -->
        <a href="{{ route('frontoffice.directory', ['type' => 'blocked', 'date' => $selectedDate]) }}" class="pms-bg-indigo-50-80 pms-hover-bg-indigo-100 border pms-border-indigo-200 rounded-2 pms-p-1-5 d-flex flex-column pms-cursor-pointer pms-transition-all pms-active-scale-0-98 text-decoration-none" title="View Blocked / Maintenance Rooms">
          <div class="d-flex align-items-center justify-content-between pms-text-10px fw-bold pms-text-indigo-800">
            <span class="d-flex align-items-center gap-1"><span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-indigo-500"></span> Block</span>
            <span class="font-monospace fw-bolder pms-text-indigo-700">{{ $stats['blocked'] }}</span>
          </div>
          <div class="pms-text-9px fw-bold pms-text-indigo-600 text-end pms-opacity-80">{{ $stats['percentages']['blocked'] }}%</div>
        </a>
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
    <div class="{{ $chipBase }} {{ $selectedStatus === 'occupied' ? 'pms-bg-rose-50 pms-border-rose-300 pms-text-rose-700 pms-ring-2 pms-ring-rose-400 active-chip' : 'pms-bg-slate-50 pms-border-slate-200 pms-text-slate-700 pms-hover-bg-slate-100' }} chip-occ" onclick="applyBackendFilter('occupied')">
      <span class="chip-lbl">Reserved</span>
      <span class="pms-h-5 pms-px-1-5 rounded-1 bg-white border font-monospace pms-text-10px d-inline-flex align-items-center justify-content-center chip-cnt">{{ $stats['occupied'] }}</span>
    </div>
    <div class="{{ $chipBase }} {{ $selectedStatus === 'blocked' ? 'pms-bg-indigo-50 pms-border-indigo-300 pms-text-indigo-700 pms-ring-2 pms-ring-indigo-400 active-chip' : 'pms-bg-slate-50 pms-border-slate-200 pms-text-slate-700 pms-hover-bg-slate-100' }} chip-blk" onclick="applyBackendFilter('blocked')">
      <span class="chip-lbl">Blocked</span>
      <span class="pms-h-5 pms-px-1-5 rounded-1 bg-white border font-monospace pms-text-10px d-inline-flex align-items-center justify-content-center chip-cnt">{{ $stats['blocked'] }}</span>
    </div>
    <div class="{{ $chipBase }} {{ $selectedStatus === 'vacant' ? 'pms-bg-cyan-50 pms-border-cyan-300 pms-text-cyan-700 pms-ring-2 pms-ring-cyan-400 active-chip' : 'pms-bg-slate-50 pms-border-slate-200 pms-text-slate-700 pms-hover-bg-slate-100' }} chip-vac" onclick="applyBackendFilter('vacant')">
      <span class="chip-lbl">Vacant</span>
      <span class="pms-h-5 pms-px-1-5 rounded-1 bg-white border font-monospace pms-text-10px d-inline-flex align-items-center justify-content-center chip-cnt">{{ $stats['vacant'] }}</span>
    </div>
    <div class="{{ $chipBase }} {{ $selectedStatus === 'dirty' ? 'pms-bg-amber-50 pms-border-amber-300 pms-text-amber-700 pms-ring-2 pms-ring-amber-400 active-chip' : 'pms-bg-slate-50 pms-border-slate-200 pms-text-slate-700 pms-hover-bg-slate-100' }} chip-drt" onclick="applyBackendFilter('dirty')">
      <span class="chip-lbl">Dirty</span>
      <span class="pms-h-5 pms-px-1-5 rounded-1 bg-white border font-monospace pms-text-10px d-inline-flex align-items-center justify-content-center chip-cnt">{{ $stats['dirty'] }}</span>
    </div>
    <div class="{{ $chipBase }} {{ $selectedStatus === 'available' ? 'pms-bg-emerald-50 pms-border-emerald-300 pms-text-emerald-700 pms-ring-2 pms-ring-emerald-400 active-chip' : 'pms-bg-slate-50 pms-border-slate-200 pms-text-slate-700 pms-hover-bg-slate-100' }} chip-avl" onclick="applyBackendFilter('available')">
      <span class="chip-lbl">Available</span>
      <span class="pms-h-5 pms-px-1-5 rounded-1 bg-white border font-monospace pms-text-10px d-inline-flex align-items-center justify-content-center chip-cnt">{{ $stats['available'] }}</span>
    </div>
    <div class="{{ $chipBase }} {{ in_array($selectedStatus, ['all', '']) ? 'pms-bg-slate-900 pms-border-slate-900 text-white active-chip' : 'pms-bg-slate-50 pms-border-slate-200 pms-text-slate-700 pms-hover-bg-slate-100' }} chip-all" onclick="applyBackendFilter('all')">
      <span class="chip-lbl">All</span>
      <span class="pms-h-5 pms-px-1-5 rounded-1 pms-bg-slate-800 text-white font-monospace pms-text-10px d-inline-flex align-items-center justify-content-center chip-cnt">{{ $stats['total'] }}</span>
    </div>
  </div>

  <form method="GET" action="{{ route('frontoffice.dashboard') }}" id="backend-filter-form" class="d-flex align-items-center pms-gap-1-5 flex-shrink-0 flex-nowrap bottom-actions">
    <input type="hidden" name="date" id="filter-date-val" value="{{ $selectedDate }}">
    <input type="hidden" name="status" id="filter-status-val" value="{{ $selectedStatus ?? 'all' }}">
    <input type="hidden" name="search" id="filter-search-val" value="{{ $searchQuery ?? '' }}">

    <button type="button" class="btn-ui-secondary pms-h-8-5 pms-px-3 pms-text-xs d-inline-flex align-items-center pms-gap-1-5 fw-bold rounded-2 border lh-1 text-nowrap pms-cursor-pointer pms-btn-action" onclick="if(typeof PmsAlert !== 'undefined') PmsAlert.toast('Notification sent to floor supervisors!', 'info'); else alert('Notification sent to floor supervisors!');">
      <i class="fa-solid fa-bell pms-text-indigo-600"></i> Notify
    </button>
    <a href="{{ route('frontoffice.dashboard') }}" class="btn-ui-secondary pms-h-8-5 pms-px-3 pms-text-xs d-inline-flex align-items-center pms-gap-1-5 fw-bold rounded-2 border lh-1 text-nowrap pms-cursor-pointer pms-btn-action">
      <i class="fa-solid fa-rotate pms-text-cyan-600"></i> Refresh
    </a>
    
    <select name="type" class="pms-select pms-h-8-5 pms-text-xs pms-pl-3 pms-pr-7-5 rounded-2 border pms-border-slate-200 bg-white fw-semibold pms-cursor-pointer lh-1" id="filter-type" onchange="submitBackendFilter()" title="Filter by Room Type">
      <option value="ALL" {{ ($selectedType ?? 'ALL') === 'ALL' ? 'selected' : '' }}>All Types</option>
      @foreach($categories as $cat)
        <option value="{{ strtoupper($cat->name) }}" {{ ($selectedType ?? '') === strtoupper($cat->name) ? 'selected' : '' }}>{{ $cat->name }}</option>
      @endforeach
      @if($categories->isEmpty())
        <option value="DELUXE" {{ ($selectedType ?? '') === 'DELUXE' ? 'selected' : '' }}>Deluxe</option>
        <option value="SUPER DELUXE" {{ ($selectedType ?? '') === 'SUPER DELUXE' ? 'selected' : '' }}>Super Deluxe</option>
        <option value="SUITE" {{ ($selectedType ?? '') === 'SUITE' ? 'selected' : '' }}>Suite</option>
        <option value="EXECUTIVE" {{ ($selectedType ?? '') === 'EXECUTIVE' ? 'selected' : '' }}>Executive</option>
      @endif
    </select>

    <select name="floor" class="pms-select pms-h-8-5 pms-text-xs pms-pl-3 pms-pr-7-5 rounded-2 border pms-border-slate-200 bg-white fw-semibold pms-cursor-pointer lh-1" id="filter-floor" onchange="submitBackendFilter()" title="Filter by Floor">
      <option value="ALL" {{ ($selectedFloor ?? 'ALL') === 'ALL' ? 'selected' : '' }}>All Floor</option>
      @foreach($floors as $fl)
        <option value="{{ $fl->floor }}" {{ strval($selectedFloor ?? '') === strval($fl->floor) ? 'selected' : '' }}>Floor {{ $fl->floor }}</option>
      @endforeach
      @if($floors->isEmpty())
        <option value="1" {{ strval($selectedFloor ?? '') === '1' ? 'selected' : '' }}>Floor 1</option>
        <option value="2" {{ strval($selectedFloor ?? '') === '2' ? 'selected' : '' }}>Floor 2</option>
        <option value="3" {{ strval($selectedFloor ?? '') === '3' ? 'selected' : '' }}>Floor 3</option>
        <option value="4" {{ strval($selectedFloor ?? '') === '4' ? 'selected' : '' }}>Floor 4</option>
        <option value="5" {{ strval($selectedFloor ?? '') === '5' ? 'selected' : '' }}>Floor 5</option>
      @endif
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

@include('frontoffice.includes.stats-drilldown-modal')
@endsection
