@extends('frontoffice.layouts.app')

@section('title', 'Banquet Halls & Event Management - Hotel Sagar Sonnet')

@section('content')
<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 d-flex flex-column gap-3 pms-page-container">

  <!-- KPI Overview Cards -->
  <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-lg-grid-cols-4 gap-3">
    <div class="bg-white pms-p-4-5 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex align-items-center pms-gap-3-5 pms-hover-shadow-md pms-transition-all">
      <div class="pms-w-12 pms-h-12 rounded-3 pms-bg-amber-50 border pms-border-amber-200-80 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0">
        <i class="fa-solid fa-champagne-glasses"></i>
      </div>
      <div class="pms-min-w-0">
        <h4 class="pms-text-xs fw-semibold pms-text-slate-500 text-uppercase pms-tracking-wider text-truncate">Banquet Venues &amp; Lawns</h4>
        <div class="pms-text-xl fw-bold font-monospace pms-text-slate-900 pms-mt-0-5">{{ $totalHalls }} <span class="pms-text-xs pms-text-slate-500 pms-font-sans fw-medium">Venues</span></div>
      </div>
    </div>

    <div class="bg-white pms-p-4-5 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex align-items-center pms-gap-3-5 pms-hover-shadow-md pms-transition-all">
      <div class="pms-w-12 pms-h-12 rounded-3 pms-bg-emerald-50 border pms-border-emerald-200-80 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0">
        <i class="fa-solid fa-calendar-check"></i>
      </div>
      <div class="pms-min-w-0">
        <h4 class="pms-text-xs fw-semibold pms-text-slate-500 text-uppercase pms-tracking-wider text-truncate">Confirmed Bookings</h4>
        <div class="pms-text-xl fw-bold font-monospace pms-text-slate-900 pms-mt-0-5">{{ $totalEventsBooked }} <span class="pms-text-xs pms-text-slate-500 pms-font-sans fw-medium">Events</span></div>
      </div>
    </div>

    <div class="bg-white pms-p-4-5 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex align-items-center pms-gap-3-5 pms-hover-shadow-md pms-transition-all">
      <div class="pms-w-12 pms-h-12 rounded-3 pms-bg-indigo-50 border pms-border-indigo-200-80 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0">
        <i class="fa-solid fa-users"></i>
      </div>
      <div class="pms-min-w-0">
        <h4 class="pms-text-xs fw-semibold pms-text-slate-500 text-uppercase pms-tracking-wider text-truncate">Guests (Pax) Hosted</h4>
        <div class="pms-text-xl fw-bold font-monospace pms-text-slate-900 pms-mt-0-5">{{ number_format($totalPaxBooked) }} <span class="pms-text-xs pms-text-slate-500 pms-font-sans fw-medium">Pax</span></div>
      </div>
    </div>

    <div class="bg-white pms-p-4-5 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex align-items-center pms-gap-3-5 pms-hover-shadow-md pms-transition-all">
      <div class="pms-w-12 pms-h-12 rounded-3 pms-bg-purple-50 border pms-border-purple-200-80 pms-text-purple-600 d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0">
        <i class="fa-solid fa-indian-rupee-sign"></i>
      </div>
      <div class="pms-min-w-0">
        <h4 class="pms-text-xs fw-semibold pms-text-slate-500 text-uppercase pms-tracking-wider text-truncate">Banquet Revenue</h4>
        <div class="pms-text-xl fw-bold font-monospace pms-text-purple-600 pms-mt-0-5">₹ {{ number_format($totalBanquetRevenue, 2) }}</div>
      </div>
    </div>
  </div>

  <!-- Header Action Banner -->
  <div class="bg-white pms-p-5 pms-sm-p-6 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
      <div class="pms-w-12 pms-h-12 rounded-3 pms-bg-amber-500-10 pms-text-amber-600 border pms-border-amber-200-60 d-flex align-items-center justify-content-center pms-text-xl flex-shrink-0 shadow-sm">
        <i class="fa-solid fa-champagne-glasses"></i>
      </div>
      <div>
        <h2 class="pms-text-lg fw-bold pms-text-slate-900 pms-tracking-tight">Banquet Halls, Venues &amp; Event Management</h2>
        <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5">Manage event halls, conference facilities, weddings, catering function sheets &amp; reservations</p>
      </div>
    </div>
    <div class="d-flex align-items-center pms-gap-2-5 flex-wrap">
      <button type="button" class="d-inline-flex align-items-center gap-2 px-3 pms-py-2-5 rounded-3 pms-bg-amber-600 pms-hover-bg-amber-700 text-white fw-semibold pms-text-xs pms-transition-all shadow-sm pms-cursor-pointer" onclick="openNewBanquetModal()">
        <i class="fa-solid fa-calendar-plus"></i> Book Event Hall
      </button>
    </div>
  </div>

  <!-- Segmented Tabs Navigation -->
  <div class="d-flex align-items-center gap-2 border-bottom pms-border-slate-200-80 pms-pb-3 overflow-x-auto scrollbar-none">
    <button type="button" class="bnq-tab-btn active d-inline-flex align-items-center pms-gap-2-5 px-3 pms-py-2-5 rounded-3 pms-text-xs fw-bold pms-transition-all pms-bg-slate-900 text-white shadow-sm pms-cursor-pointer" id="tab-btn-bookings" onclick="switchBanquetTab('bookings')">
      <i class="fa-solid fa-calendar-days"></i> Event Reservations &amp; Function Sheets
      <span class="d-inline-flex align-items-center justify-content-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-amber-500-20 pms-text-amber-200">{{ $banquetBookings->count() }} Booked</span>
    </button>
    <button type="button" class="bnq-tab-btn d-inline-flex align-items-center pms-gap-2-5 px-3 pms-py-2-5 rounded-3 pms-text-xs fw-bold pms-transition-all bg-white border pms-border-slate-200-80 pms-text-slate-600 pms-hover-text-slate-900 pms-hover-bg-slate-50 pms-cursor-pointer" id="tab-btn-venues" onclick="switchBanquetTab('venues')">
      <i class="fa-solid fa-building-columns"></i> Banquet Venues &amp; Facilities
      <span class="d-inline-flex align-items-center justify-content-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-slate-100 pms-text-slate-600 border pms-border-slate-200">{{ $halls->count() }} Venues</span>
    </button>
  </div>

  <!-- TAB 1: EVENT RESERVATIONS & FUNCTION SHEETS -->
  <div id="bnq-tab-bookings" class="bnq-tab-pane pms-space-y-4">
    <!-- Toolbar -->
    <div class="bg-white p-3 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-between pms-gap-3">
      <div class="d-flex align-items-center pms-gap-3 flex-wrap pms-flex-1">
        <div class="position-relative pms-flex-1 pms-min-w-240px pms-max-w-md">
          <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
          <input type="text" id="booking-search-box" placeholder="Search Ref #, Event, Client, Phone, Hall..." onkeyup="filterBanquetBookings()" class="w-100 pms-pl-9 pe-3 py-2 border pms-border-slate-300 rounded-3 pms-text-xs pms-placeholder-text-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-amber-500-20 pms-focus-border-amber-500 pms-transition-all">
        </div>

        <select id="filter-booking-status" class="pms-px-3 py-2 border pms-border-slate-300 rounded-3 pms-text-xs fw-semibold pms-text-slate-700 pms-bg-slate-50-50 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-amber-500-20 pms-focus-border-amber-500 pms-cursor-pointer" onchange="filterBanquetBookings()">
          <option value="all">All Event Statuses</option>
          <option value="Confirmed">Confirmed</option>
          <option value="Tentative">Tentative</option>
          <option value="Completed">Completed</option>
          <option value="Cancelled">Cancelled</option>
        </select>

        <select id="filter-booking-hall" class="pms-px-3 py-2 border pms-border-slate-300 rounded-3 pms-text-xs fw-semibold pms-text-slate-700 pms-bg-slate-50-50 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-amber-500-20 pms-focus-border-amber-500 pms-cursor-pointer" onchange="filterBanquetBookings()">
          <option value="all">All Venues &amp; Halls</option>
          @foreach($halls as $hl)
            <option value="{{ strtolower($hl->name) }}">{{ $hl->name }}</option>
          @endforeach
        </select>
      </div>

      <div class="d-flex align-items-center gap-2">
        <button type="button" class="d-inline-flex align-items-center gap-2 pms-px-3-5 py-2 rounded-3 pms-bg-amber-600 pms-hover-bg-amber-700 text-white fw-semibold pms-text-xs pms-transition-all shadow-sm flex-shrink-0 pms-cursor-pointer" onclick="openNewBanquetModal()">
          <i class="fa-solid fa-plus"></i> Book Event Hall
        </button>
      </div>
    </div>

    <!-- Bookings Table -->
    <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="pms-min-w-full pms-divide-y pms-divide-slate-200-70 pms-text-xs">
          <thead>
            <tr class="pms-bg-slate-50-75 border-bottom pms-border-slate-200-70">
              <th class="pms-py-3 px-3 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Ref. No</th>
              <th class="pms-py-3 px-3 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Hall / Venue</th>
              <th class="pms-py-3 px-3 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Event Name &amp; Client</th>
              <th class="pms-py-3 px-3 text-start fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Event Date &amp; Slot</th>
              <th class="pms-py-3 px-3 text-center fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Pax</th>
              <th class="pms-py-3 px-3 text-end fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Rental &amp; Catering</th>
              <th class="pms-py-3 px-3 text-end fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Total Contract</th>
              <th class="pms-py-3 px-3 text-end fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Advance / Due</th>
              <th class="pms-py-3 px-3 text-center fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Status</th>
              <th class="pms-py-3 px-3 text-end fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody id="bookings-table-body" class="pms-divide-y pms-divide-slate-100 bg-white">
            @forelse($banquetBookings as $bk)
              <tr data-ref="{{ strtolower($bk->booking_reference) }}"
                  data-hall="{{ strtolower($bk->hall?->name ?? '') }}"
                  data-event="{{ strtolower($bk->event_name) }}"
                  data-client="{{ strtolower($bk->client_name) }}"
                  data-phone="{{ strtolower($bk->phone ?? '') }}"
                  data-status="{{ $bk->status }}"
                  class="pms-hover-bg-slate-50-80 pms-transition-colors">
                <td class="pms-py-3 px-3 font-monospace fw-bold pms-text-amber-600 text-nowrap">
                  {{ $bk->booking_reference }}
                </td>
                <td class="pms-py-3 px-3 fw-bold pms-text-slate-900 text-nowrap">
                  <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 py-1 rounded-2 pms-bg-amber-50 border pms-border-amber-200-80 pms-text-amber-800 pms-text-11px fw-bold">
                    <i class="fa-solid fa-building-columns pms-text-10px"></i>
                    {{ $bk->hall?->name ?? 'Grand Ballroom' }}
                  </span>
                </td>
                <td class="pms-py-3 px-3">
                  <div class="fw-bold pms-text-slate-900">{{ $bk->event_name }}</div>
                  <div class="pms-text-11px pms-text-slate-600 fw-medium d-flex align-items-center pms-gap-1-5 pms-mt-0-5">
                    <span><i class="fa-solid fa-user pms-text-10px pms-text-slate-400"></i> {{ $bk->client_name }}</span>
                    @if($bk->phone)
                      <span class="font-monospace pms-text-10px pms-text-slate-400">({{ $bk->phone }})</span>
                    @endif
                  </div>
                  @if($bk->company_name)
                    <div class="pms-text-10px pms-text-slate-400 pms-mt-0-5"><i class="fa-solid fa-briefcase pms-text-9px"></i> {{ $bk->company_name }}</div>
                  @endif
                </td>
                <td class="pms-py-3 px-3 text-nowrap">
                  <div class="fw-bold pms-text-slate-900">{{ $bk->event_date ? $bk->event_date->format('d M Y') : '-' }}</div>
                  <div class="pms-text-10px pms-text-slate-500 fw-medium">{{ $bk->time_slot }}</div>
                </td>
                <td class="pms-py-3 px-3 text-center font-monospace fw-bold pms-text-slate-800">
                  <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-slate-100 pms-text-slate-700">
                    <i class="fa-solid fa-users pms-text-10px pms-text-slate-500"></i> {{ $bk->guaranteed_pax }}
                  </span>
                </td>
                <td class="pms-py-3 px-3 text-end font-monospace pms-text-11px pms-text-slate-600 text-nowrap">
                  <div>Hall: ₹ {{ number_format($bk->hall_rental, 2) }}</div>
                  <div class="pms-text-slate-400 pms-text-10px">Plate: ₹ {{ number_format($bk->catering_per_plate, 2) }}</div>
                </td>
                <td class="pms-py-3 px-3 text-end font-monospace fw-bold pms-text-slate-900 text-nowrap">
                  ₹ {{ number_format($bk->total_amount, 2) }}
                </td>
                <td class="pms-py-3 px-3 text-end font-monospace pms-text-xs text-nowrap">
                  <div class="fw-bold pms-text-emerald-600">Paid: ₹ {{ number_format($bk->advance_paid, 2) }}</div>
                  <div class="pms-text-10px pms-text-amber-700 fw-semibold">Due: ₹ {{ number_format($bk->balance_due, 2) }}</div>
                </td>
                <td class="pms-py-3 px-3 text-center text-nowrap">
                  @if($bk->status === 'Confirmed')
                    <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">
                      <i class="fa-solid fa-circle-check pms-text-10px"></i> Confirmed
                    </span>
                  @elseif($bk->status === 'Completed')
                    <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-blue-50 pms-text-blue-700 border pms-border-blue-200">
                      <i class="fa-solid fa-flag-checkered pms-text-10px"></i> Completed
                    </span>
                  @elseif($bk->status === 'Tentative')
                    <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200">
                      <i class="fa-solid fa-clock pms-text-10px"></i> Tentative
                    </span>
                  @else
                    <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200">
                      Cancelled
                    </span>
                  @endif
                </td>
                <td class="pms-py-3 px-3 text-end text-nowrap">
                  <button type="button" class="d-inline-flex align-items-center gap-1 pms-px-3 pms-py-1-5 rounded-3 border pms-border-slate-300 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-semibold shadow-sm pms-transition-all pms-cursor-pointer" onclick="viewFunctionSheet({{ $bk->id }})">
                    <i class="fa-solid fa-file-lines pms-text-11px pms-text-amber-600"></i> Function Sheet
                  </button>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="10" class="py-5 px-3 text-center pms-text-slate-500">
                  <div class="d-flex flex-column align-items-center justify-content-center">
                    <i class="fa-solid fa-calendar-xmark pms-text-3xl pms-text-slate-300 mb-2"></i>
                    <p class="fw-medium pms-text-slate-600">No banquet event bookings recorded.</p>
                    <p class="pms-text-xs pms-text-slate-400 mt-1">Click <strong class="fw-semibold pms-text-slate-700">"Book Event Hall"</strong> above to schedule an upcoming banquet reservation.</p>
                  </div>
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- TAB 2: BANQUET VENUES & FACILITIES -->
  <div id="bnq-tab-venues" class="bnq-tab-pane pms-space-y-6 d-none">
    <div>
      <div class="pms-text-xs fw-bold pms-text-slate-900 pms-mb-3 d-flex align-items-center justify-content-between text-uppercase pms-tracking-wider">
        <span class="d-flex align-items-center gap-2">
          <i class="fa-solid fa-building-columns pms-text-amber-600"></i> Banquet Venues &amp; Conference Facilities
        </span>
        <button type="button" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-3 pms-bg-amber-600 pms-hover-bg-amber-700 text-white fw-semibold pms-text-xs pms-transition-all shadow-sm pms-cursor-pointer" onclick="openNewBanquetModal()">
          <i class="fa-solid fa-plus pms-text-10px"></i> Book Event Hall
        </button>
      </div>

      <div class="bs-grid pms-grid-cols-1 pms-md-grid-cols-2 pms-lg-grid-cols-3 gap-3">
        @foreach($halls as $hall)
          <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm pms-hover-shadow-md pms-transition-all pms-p-5 d-flex flex-column justify-content-between">
            <div class="pms-space-y-3">
              <div class="d-flex align-items-start justify-content-between pms-gap-3">
                <div>
                  <h3 class="pms-text-sm fw-bold pms-text-slate-900">{{ $hall->name }}</h3>
                  <span class="pms-text-11px fw-medium pms-text-slate-500">{{ $hall->type }}</span>
                </div>
                <span class="d-inline-flex align-items-center pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold {{ $hall->status === 'Available' ? 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200' : 'pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200' }}">
                  {{ $hall->status }}
                </span>
              </div>
              <div class="d-flex align-items-center pms-gap-3 pms-text-xs pms-text-slate-600 flex-wrap">
                <span class="d-inline-flex align-items-center pms-gap-1-5"><i class="fa-solid fa-users pms-text-indigo-500"></i> Up to <strong class="fw-bold pms-text-slate-800">{{ $hall->capacity_pax }} Pax</strong></span>
                <span class="d-inline-flex align-items-center pms-gap-1-5"><i class="fa-solid fa-snowflake pms-text-cyan-600"></i> Air Conditioned</span>
              </div>
              <div class="pms-text-xs pms-text-slate-600 d-flex align-items-start pms-gap-1-5 lh-lg pms-bg-slate-50 pms-p-2-5 rounded-3 border pms-border-slate-100">
                <i class="fa-solid fa-circle-check pms-text-emerald-600 pms-mt-0-5 flex-shrink-0 pms-text-xs"></i>
                <span>{{ $hall->amenities ?? 'Projector, Stage, Audio System, Ambient Lighting' }}</span>
              </div>
            </div>
            <div class="d-flex align-items-center justify-content-between pt-3 mt-3 border-top pms-border-slate-100">
              <div>
                <div class="pms-text-10px pms-text-slate-400 text-uppercase fw-bold pms-tracking-wider">Base Hall Rental</div>
                <div class="font-monospace fw-bold pms-text-slate-900 pms-text-sm">₹ {{ number_format($hall->base_tariff, 2) }}</div>
              </div>
              <button type="button" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-3 pms-bg-amber-600 pms-hover-bg-amber-700 text-white fw-semibold pms-text-xs pms-transition-all shadow-sm pms-cursor-pointer" onclick="openBookSpecificHallModal({{ $hall->id }}, '{{ addslashes($hall->name) }}', {{ $hall->base_tariff }})">
                <i class="fa-solid fa-calendar-plus pms-text-11px"></i> Reserve Hall
              </button>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  </div>
</main>

<!-- MODAL: BOOK BANQUET HALL / EVENT -->
<div class="bnq-modal-overlay d-none position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 overflow-y-auto" id="modal-new-banquet">
  <div class="position-relative w-100 pms-max-w-2xl bg-white rounded-4 shadow-lg border pms-border-slate-200-80 overflow-hidden pms-my-8">
    <div class="pms-bg-linear-to-r pms-from-amber-600 pms-to-amber-700 px-4 py-3 d-flex align-items-center justify-content-between text-white">
      <h3 class="pms-text-base fw-bold d-flex align-items-center gap-2 text-white">
        <i class="fa-solid fa-calendar-plus"></i> Reserve Banquet Hall or Lawn
      </h3>
      <button type="button" class="pms-w-8 pms-h-8 rounded-2 d-flex align-items-center justify-content-center pms-text-white-80 pms-hover-text-white pms-hover-bg-white-10 pms-transition-colors pms-text-xl lh-1 pms-cursor-pointer" onclick="closeBnqModal('modal-new-banquet')">&times;</button>
    </div>
    <form id="form-banquet-booking" onsubmit="submitBanquetBooking(event)">
      @csrf
      <div class="p-4 pms-space-y-4 pms-max-h-75vh overflow-y-auto">
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">Select Banquet Hall / Venue *</label>
            <select name="banquet_hall_id" id="bq-hall-select" required onchange="calculateBanquetTariff()" class="w-100 pms-px-3-5 pms-py-2-5 border pms-border-slate-300 rounded-3 pms-text-xs fw-semibold pms-text-slate-800 bg-white pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-amber-500-20 pms-focus-border-amber-500">
              <option value="">Select Venue</option>
              @foreach($halls as $hl)
                <option value="{{ $hl->id }}" data-tariff="{{ $hl->base_tariff }}">
                  {{ $hl->name }} (Up to {{ $hl->capacity_pax }} Pax)
                </option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">Event Name / Occasion *</label>
            <input type="text" name="event_name" required placeholder="e.g. Annual Gala, Wedding, Conference" class="w-100 pms-px-3-5 pms-py-2-5 border pms-border-slate-300 rounded-3 pms-text-xs pms-text-slate-800 bg-white pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-amber-500-20 pms-focus-border-amber-500">
          </div>
        </div>

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">Client / Host Name *</label>
            <input type="text" name="client_name" required placeholder="Full Name" class="w-100 pms-px-3-5 pms-py-2-5 border pms-border-slate-300 rounded-3 pms-text-xs pms-text-slate-800 bg-white pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-amber-500-20 pms-focus-border-amber-500">
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">Company / Organization</label>
            <input type="text" name="company_name" placeholder="Optional Company Name" class="w-100 pms-px-3-5 pms-py-2-5 border pms-border-slate-300 rounded-3 pms-text-xs pms-text-slate-800 bg-white pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-amber-500-20 pms-focus-border-amber-500">
          </div>
        </div>

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">Contact Phone *</label>
            <input type="text" name="phone" required placeholder="+91 XXXXX XXXXX" class="w-100 pms-px-3-5 pms-py-2-5 border pms-border-slate-300 rounded-3 pms-text-xs font-monospace pms-text-slate-800 bg-white pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-amber-500-20 pms-focus-border-amber-500">
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">Contact Email</label>
            <input type="email" name="email" placeholder="client@example.com" class="w-100 pms-px-3-5 pms-py-2-5 border pms-border-slate-300 rounded-3 pms-text-xs pms-text-slate-800 bg-white pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-amber-500-20 pms-focus-border-amber-500">
          </div>
        </div>

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">Event Date *</label>
            <input type="date" name="event_date" required value="{{ date('Y-m-d', strtotime('+3 days')) }}" class="w-100 pms-px-3-5 pms-py-2-5 border pms-border-slate-300 rounded-3 pms-text-xs pms-text-slate-800 bg-white pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-amber-500-20 pms-focus-border-amber-500">
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">Time Slot *</label>
            <select name="time_slot" required class="w-100 pms-px-3-5 pms-py-2-5 border pms-border-slate-300 rounded-3 pms-text-xs fw-semibold pms-text-slate-800 bg-white pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-amber-500-20 pms-focus-border-amber-500">
              <option value="Evening (6:30 PM - 11:30 PM)">Evening (6:30 PM - 11:30 PM)</option>
              <option value="Morning (9:00 AM - 2:00 PM)">Morning (9:00 AM - 2:00 PM)</option>
              <option value="Afternoon (1:00 PM - 5:00 PM)">Afternoon (1:00 PM - 5:00 PM)</option>
              <option value="Full Day (9:00 AM - 10:00 PM)">Full Day (9:00 AM - 10:00 PM)</option>
            </select>
          </div>
        </div>

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">Guaranteed Guest Count (Pax) *</label>
            <input type="number" name="guaranteed_pax" id="bq-pax" required min="10" value="100" onkeyup="calculateBanquetTariff()" onchange="calculateBanquetTariff()" class="w-100 pms-px-3-5 pms-py-2-5 border pms-border-slate-300 rounded-3 pms-text-xs font-monospace fw-bold pms-text-slate-800 bg-white pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-amber-500-20 pms-focus-border-amber-500">
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">Catering Plate Rate (₹)</label>
            <input type="number" name="catering_per_plate" id="bq-plate" placeholder="e.g. 1000" value="1000" onkeyup="calculateBanquetTariff()" onchange="calculateBanquetTariff()" class="w-100 pms-px-3-5 pms-py-2-5 border pms-border-slate-300 rounded-3 pms-text-xs font-monospace fw-bold pms-text-slate-800 bg-white pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-amber-500-20 pms-focus-border-amber-500">
          </div>
        </div>

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">Base Hall Rental (₹) *</label>
            <input type="number" name="hall_rental" id="bq-rental" required value="50000" onkeyup="calculateBanquetTariff()" onchange="calculateBanquetTariff()" class="w-100 pms-px-3-5 pms-py-2-5 border pms-border-slate-300 rounded-3 pms-text-xs font-monospace fw-bold pms-text-slate-800 bg-white pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-amber-500-20 pms-focus-border-amber-500">
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">Advance Payment Paid (₹)</label>
            <input type="number" name="advance_paid" id="bq-advance" value="25000" onkeyup="calculateBanquetTariff()" onchange="calculateBanquetTariff()" class="w-100 pms-px-3-5 pms-py-2-5 border pms-border-slate-300 rounded-3 pms-text-xs font-monospace fw-bold pms-text-slate-800 bg-white pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-amber-500-20 pms-focus-border-amber-500">
          </div>
        </div>

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider pms-mb-1-5">Function Sheet &amp; Audio-Visual Notes</label>
          <textarea name="function_sheet_notes" rows="2" placeholder="Stage setup, buffet menu, projectors, welcome drinks..." class="w-100 pms-px-3-5 py-2 border pms-border-slate-300 rounded-3 pms-text-xs pms-text-slate-800 bg-white pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-amber-500-20 pms-focus-border-amber-500"></textarea>
        </div>

        <div class="pms-bg-slate-50 border pms-border-slate-200-80 rounded-3 p-3 d-flex align-items-center justify-content-between">
          <div>
            <div class="pms-text-11px pms-text-slate-500 fw-medium">Calculated Total Event Estimate:</div>
            <div class="pms-text-lg fw-bold font-monospace pms-text-amber-600" id="bq-total-display">₹ 0.00</div>
          </div>
          <div class="text-end">
            <div class="pms-text-11px pms-text-slate-500 fw-medium">Balance Due at Event:</div>
            <div class="pms-text-sm fw-bold font-monospace pms-text-slate-900" id="bq-balance-display">₹ 0.00</div>
          </div>
        </div>
      </div>
      <div class="px-4 py-3 pms-bg-slate-50 border-top pms-border-slate-200-80 d-flex align-items-center justify-content-end pms-gap-3">
        <button type="button" class="px-3 py-2 rounded-3 border pms-border-slate-300 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-semibold shadow-sm pms-transition-all pms-cursor-pointer" onclick="closeBnqModal('modal-new-banquet')">Cancel</button>
        <button type="submit" class="d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 pms-bg-amber-600 pms-hover-bg-amber-700 text-white pms-text-xs fw-semibold shadow-sm pms-transition-all pms-cursor-pointer">
          <i class="fa-solid fa-calendar-check"></i> Confirm Reservation
        </button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL: VIEW EVENT FUNCTION SHEET -->
<div class="bnq-modal-overlay d-none position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 overflow-y-auto" id="modal-function-sheet">
  <div class="position-relative w-100 pms-max-w-xl bg-white rounded-4 shadow-lg border pms-border-slate-200-80 overflow-hidden pms-my-8">
    <div class="pms-bg-linear-to-r pms-from-amber-600 pms-to-amber-700 px-4 py-3 d-flex align-items-center justify-content-between text-white">
      <h3 class="pms-text-base fw-bold d-flex align-items-center gap-2 text-white" id="fs-modal-title">
        <i class="fa-solid fa-file-lines"></i> Event Function Sheet
      </h3>
      <button type="button" class="pms-w-8 pms-h-8 rounded-2 d-flex align-items-center justify-content-center pms-text-white-80 pms-hover-text-white pms-hover-bg-white-10 pms-transition-colors pms-text-xl lh-1 pms-cursor-pointer" onclick="closeBnqModal('modal-function-sheet')">&times;</button>
    </div>
    <div class="p-4 pms-max-h-75vh overflow-y-auto pms-space-y-4" id="fs-modal-content">
      <!-- Loaded dynamically via AJAX -->
    </div>
    <div class="px-4 pms-py-3-5 pms-bg-slate-50 border-top pms-border-slate-200-80 d-flex justify-content-between align-items-center">
      <button type="button" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 border pms-border-slate-300 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-semibold pms-cursor-pointer" onclick="window.print()">
        <i class="fa-solid fa-print"></i> Print Function Sheet
      </button>
      <button type="button" class="px-3 py-2 rounded-3 border pms-border-slate-300 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-semibold shadow-sm pms-transition-all pms-cursor-pointer" onclick="closeBnqModal('modal-function-sheet')">Close</button>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  // Tab switching
  function switchBanquetTab(tabName) {
    document.querySelectorAll('.bnq-tab-pane').forEach(el => {
      el.classList.add('d-none');
      el.style.display = 'none';
    });
    document.querySelectorAll('.bnq-tab-btn').forEach(btn => {
      btn.classList.remove('active', 'pms-bg-slate-900', 'text-white', 'shadow-sm');
      btn.classList.add('bg-white', 'border', 'pms-border-slate-200-80', 'pms-text-slate-600', 'pms-hover-text-slate-900', 'pms-hover-bg-slate-50');
      const badge = btn.querySelector('span');
      if (badge) {
        if (btn.id === 'tab-btn-bookings') {
          badge.className = 'd-inline-flex align-items-center justify-content-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200';
        } else {
          badge.className = 'd-inline-flex align-items-center justify-content-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-slate-100 pms-text-slate-600 border pms-border-slate-200';
        }
      }
    });

    const targetPane = document.getElementById('bnq-tab-' + tabName);
    const targetBtn = document.getElementById('tab-btn-' + tabName);

    if (targetPane) {
      targetPane.classList.remove('d-none');
      targetPane.style.display = 'block';
    }
    if (targetBtn) {
      targetBtn.classList.add('active', 'pms-bg-slate-900', 'text-white', 'shadow-sm');
      targetBtn.classList.remove('bg-white', 'border', 'pms-border-slate-200-80', 'pms-text-slate-600', 'pms-hover-text-slate-900', 'pms-hover-bg-slate-50');
      const badge = targetBtn.querySelector('span');
      if (badge) {
        badge.className = 'd-inline-flex align-items-center justify-content-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-white-20 text-white';
      }
    }
  }

  // Modal helpers
  function openBnqModal(id) {
    const el = document.getElementById(id);
    if (el) {
      el.classList.remove('d-none');
      el.style.display = 'flex';
    }
  }

  function closeBnqModal(id) {
    const el = document.getElementById(id);
    if (el) {
      el.classList.add('d-none');
      el.style.display = 'none';
    }
  }

  function openNewBanquetModal() {
    document.getElementById('form-banquet-booking').reset();
    calculateBanquetTariff();
    openBnqModal('modal-new-banquet');
  }

  function openBookSpecificHallModal(hallId, hallName, baseTariff) {
    openNewBanquetModal();
    const sel = document.getElementById('bq-hall-select');
    if (sel) {
      sel.value = hallId;
    }
    const rentalInput = document.getElementById('bq-rental');
    if (rentalInput) {
      rentalInput.value = baseTariff;
    }
    calculateBanquetTariff();
  }

  // Calculate banquet tariff
  function calculateBanquetTariff() {
    const hallSelect = document.getElementById('bq-hall-select');
    const opt = hallSelect ? hallSelect.options[hallSelect.selectedIndex] : null;
    const rentalInput = document.getElementById('bq-rental');

    if (opt && opt.value && rentalInput && (!rentalInput.value || rentalInput.value == '50000')) {
      rentalInput.value = opt.getAttribute('data-tariff') || 50000;
    }

    const rental = parseFloat(document.getElementById('bq-rental')?.value) || 0;
    const pax = parseInt(document.getElementById('bq-pax')?.value) || 0;
    const plate = parseFloat(document.getElementById('bq-plate')?.value) || 0;
    const advance = parseFloat(document.getElementById('bq-advance')?.value) || 0;

    const total = rental + (pax * plate);
    const balance = Math.max(0, total - advance);

    const totElem = document.getElementById('bq-total-display');
    const balElem = document.getElementById('bq-balance-display');
    if (totElem) totElem.innerText = `₹ ${total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    if (balElem) balElem.innerText = `₹ ${balance.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  }

  // Filter Bookings Table
  function filterBanquetBookings() {
    const q = (document.getElementById('booking-search-box')?.value || '').toLowerCase().trim();
    const st = document.getElementById('filter-booking-status')?.value || 'all';
    const hl = (document.getElementById('filter-booking-hall')?.value || 'all').toLowerCase();

    const rows = document.querySelectorAll('#bookings-table-body tr[data-ref]');
    rows.forEach(r => {
      const ref = r.getAttribute('data-ref') || '';
      const hall = r.getAttribute('data-hall') || '';
      const ev = r.getAttribute('data-event') || '';
      const client = r.getAttribute('data-client') || '';
      const phone = r.getAttribute('data-phone') || '';
      const status = r.getAttribute('data-status') || '';

      const matchQ = !q || ref.includes(q) || hall.includes(q) || ev.includes(q) || client.includes(q) || phone.includes(q);
      const matchSt = (st === 'all') || (status === st);
      const matchHl = (hl === 'all') || (hall.includes(hl));

      r.style.display = (matchQ && matchSt && matchHl) ? '' : 'none';
    });
  }

  // AJAX Submit Banquet Booking
  async function submitBanquetBooking(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);

    try {
      const response = await fetch("{{ route('banquet.bookings.store') }}", {
        method: "POST",
        headers: {
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
          'Accept': 'application/json'
        },
        body: formData
      });

      const res = await response.json();
      if (response.ok && res.success) {
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(res.message, 'success');
        } else {
          alert(res.message);
        }
        closeBnqModal('modal-new-banquet');
        setTimeout(() => location.reload(), 800);
      } else {
        const msg = res.message || (res.errors ? Object.values(res.errors).flat().join('<br>') : 'Error creating event booking.');
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(msg, 'error');
        } else {
          alert(msg);
        }
      }
    } catch (err) {
      console.error(err);
      alert('Network error.');
    }
  }

  // View Function Sheet
  async function viewFunctionSheet(id) {
    try {
      const res = await fetch(`/banquet/bookings/${id}/function-sheet`);
      const data = await res.json();
      if (data.success && data.booking) {
        const b = data.booking;
        const modalTitle = document.getElementById('fs-modal-title');
        if (modalTitle) {
          modalTitle.innerHTML = `<i class="fa-solid fa-file-lines"></i> Function Sheet - ${b.event_name}`;
        }

        const dateStr = b.event_date ? new Date(b.event_date).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '-';

        document.getElementById('fs-modal-content').innerHTML = `
          <div class="bs-grid pms-grid-cols-2 pms-gap-2-5 pms-bg-slate-50 border pms-border-slate-200-80 pms-p-3-5 rounded-3 pms-text-xs">
            <div class="pms-text-slate-600"><span class="fw-semibold pms-text-slate-800">Booking Ref:</span> <span class="font-monospace fw-bold pms-text-amber-700">${b.booking_reference}</span></div>
            <div class="pms-text-slate-600"><span class="fw-semibold pms-text-slate-800">Venue / Hall:</span> <strong class="pms-text-slate-900">${b.hall ? b.hall.name : 'Grand Hall'}</strong></div>
            <div class="pms-text-slate-600"><span class="fw-semibold pms-text-slate-800">Client / Host:</span> ${b.client_name}</div>
            <div class="pms-text-slate-600"><span class="fw-semibold pms-text-slate-800">Contact:</span> <span class="font-monospace">${b.phone || '-'}</span></div>
            <div class="pms-text-slate-600"><span class="fw-semibold pms-text-slate-800">Event Date:</span> ${dateStr}</div>
            <div class="pms-text-slate-600"><span class="fw-semibold pms-text-slate-800">Time Slot:</span> ${b.time_slot}</div>
            <div class="pms-text-slate-600"><span class="fw-semibold pms-text-slate-800">Guaranteed Pax:</span> <strong class="pms-text-slate-900 font-monospace">${b.guaranteed_pax} Guests</strong></div>
            <div class="pms-text-slate-600"><span class="fw-semibold pms-text-slate-800">Booking Status:</span> <span class="text-capitalize fw-bold pms-text-emerald-700">${b.status}</span></div>
          </div>
          <div class="fw-bold pms-text-xs pms-text-slate-800 text-uppercase pms-tracking-wider pt-2">Event Setup &amp; AV Notes</div>
          <div class="bg-white border pms-border-slate-200-80 rounded-3 pms-p-3-5 pms-text-xs lh-lg pms-text-slate-700 shadow-sm">
            ${b.function_sheet_notes || 'Standard banquet cluster setup with audio-visual system, projectors and stage lighting.'}
          </div>
          <div class="d-flex align-items-center justify-content-between pms-bg-amber-50 border pms-border-amber-200 rounded-3 pms-p-3-5 pms-text-xs fw-bold">
            <div>Contract Total: <span class="font-monospace pms-text-slate-900">₹ ${parseFloat(b.total_amount).toFixed(2)}</span></div>
            <div class="pms-text-emerald-700">Advance Paid: <span class="font-monospace">₹ ${parseFloat(b.advance_paid).toFixed(2)}</span></div>
            <div class="pms-text-amber-800">Balance Due: <span class="font-monospace">₹ ${parseFloat(b.balance_due).toFixed(2)}</span></div>
          </div>
        `;

        openBnqModal('modal-function-sheet');
      }
    } catch (err) {
      console.error(err);
      alert('Unable to load function sheet.');
    }
  }
</script>
@endpush
