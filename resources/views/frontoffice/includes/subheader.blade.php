@php
  $btnBase = "d-inline-flex align-items-center gap-2 pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-transition-all shadow-sm text-nowrap ribbon-btn";
  $btnActive = "bg-white pms-text-indigo-700 border pms-border-indigo-300-80 shadow-sm pms-ring-1 pms-ring-indigo-500-10 active-btn";
  $btnDefault = "pms-bg-white-90 pms-hover-bg-white pms-text-slate-700 border pms-border-slate-200-90 pms-hover-border-slate-300 pms-hover-text-slate-900";
  $subUser = Auth::user();
  $isSubAdm = $subUser && $subUser->isAdmin();
  $canStoresAccess = $isSubAdm || ($subUser && $subUser->hasSection('stores'));
  $canPosAccess = $isSubAdm || ($subUser && $subUser->hasSection('pos'));
  $canBanquetAccess = $isSubAdm || ($subUser && $subUser->hasSection('banquet'));
@endphp

@if(request()->routeIs('banquet.*'))
<!-- Action Sub-Ribbon (Banquet Halls & Events) -->
<div class="pms-bg-slate-50-95 pms-backdrop-blur-xs border-bottom pms-border-slate-200-80 px-3 pms-sm-px-6 py-2 d-flex align-items-center justify-content-between gap-3 overflow-x-auto scrollbar-none pms-sub-ribbon">
  <div class="d-flex align-items-center gap-2 ribbon-left-section">
    <div class="d-flex align-items-center gap-2 ribbon-action-buttons">
      <a href="{{ route('frontoffice.dashboard') }}" class="{{ $btnBase }} bg-white pms-hover-bg-slate-100 pms-text-slate-700 border pms-border-slate-300 shadow-sm">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-slate-100 pms-text-slate-700 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-arrow-left"></i></span>
        <span class="lbl-box">Back</span>
      </a>
      <span class="pms-h-5 pms-w-px pms-bg-slate-200 pms-mx-0-5"></span>
      <a href="{{ route('banquet.index') }}" class="{{ $btnBase }} {{ $btnActive }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-amber-50 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-champagne-glasses"></i></span>
        <span class="lbl-box">Banquet &amp; Events</span>
      </a>
      <a href="{{ route('banquet.hall-bookings.create') }}" class="{{ $btnBase }} {{ request()->routeIs('banquet.hall-bookings.create') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-amber-50 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-calendar-plus"></i></span>
        <span class="lbl-box">Book Event Hall</span>
      </a>
      <button type="button" class="{{ $btnBase }} {{ $btnDefault }}" onclick="switchBanquetTab('bookings')">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-calendar-days"></i></span>
        <span class="lbl-box">Event Bookings</span>
      </button>
      <button type="button" class="{{ $btnBase }} {{ $btnDefault }}" onclick="switchBanquetTab('venues')">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-purple-50 pms-text-purple-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-building-columns"></i></span>
        <span class="lbl-box">Venues &amp; Facilities</span>
      </button>
    </div>
  </div>
  <div class="d-none d-sm-inline-flex align-items-center gap-2 pms-text-xs fw-bold pms-text-amber-600 pms-bg-amber-50-80 pms-px-2-5 py-1 rounded-pill border pms-border-amber-200-80 flex-shrink-0">
    <span class="pms-w-2 pms-h-2 rounded-pill pms-bg-amber-500 pms-animate-pulse"></span>
    Banquet &amp; Event Halls Live
  </div>
</div>
@elseif(request()->routeIs('frontoffice.services.*'))
<!-- Action Sub-Ribbon (Extra Services & Room Dining) -->
<div class="pms-bg-slate-50-95 pms-backdrop-blur-xs border-bottom pms-border-slate-200-80 px-3 pms-sm-px-6 py-2 d-flex align-items-center justify-content-between gap-3 overflow-x-auto scrollbar-none pms-sub-ribbon">
  <div class="d-flex align-items-center gap-2 ribbon-left-section">
    <div class="d-flex align-items-center gap-2 ribbon-action-buttons">
      <a href="{{ route('frontoffice.dashboard') }}" class="{{ $btnBase }} bg-white pms-hover-bg-slate-100 pms-text-slate-700 border pms-border-slate-300 shadow-sm">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-slate-100 pms-text-slate-700 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-arrow-left"></i></span>
        <span class="lbl-box">Back</span>
      </a>
      <span class="pms-h-5 pms-w-px pms-bg-slate-200 pms-mx-0-5"></span>
      <a href="{{ route('frontoffice.services.index') }}" class="{{ $btnBase }} {{ $btnActive }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-emerald-50 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-bell-concierge"></i></span>
        <span class="lbl-box">Active Orders</span>
      </a>
      <button type="button" class="{{ $btnBase }} {{ $btnDefault }}" onclick="openNewRoomOrderModal()">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-emerald-50 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-utensils"></i></span>
        <span class="lbl-box">New Room Order</span>
      </button>
    </div>
  </div>
  <div class="d-none d-sm-inline-flex align-items-center gap-2 pms-text-xs fw-bold pms-text-emerald-600 pms-bg-emerald-50-80 pms-px-2-5 py-1 rounded-pill border pms-border-emerald-200-80 flex-shrink-0">
    <span class="pms-w-2 pms-h-2 rounded-pill pms-bg-emerald-500 pms-animate-pulse"></span>
    Room Service &amp; Extra Services Live
  </div>
</div>
@elseif(request()->routeIs('pos.*'))
<!-- Action Sub-Ribbon (POS Sales & Dining) -->
<div class="pms-bg-slate-50-95 pms-backdrop-blur-xs border-bottom pms-border-slate-200-80 px-3 pms-sm-px-6 py-2 d-flex align-items-center justify-content-between gap-3 overflow-x-auto scrollbar-none pms-sub-ribbon">
  <div class="d-flex align-items-center gap-2 ribbon-left-section">
    <div class="d-flex align-items-center gap-2 ribbon-action-buttons">
      <a href="{{ route('pos.index') }}" class="{{ $btnBase }} {{ request()->routeIs('pos.index') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-emerald-50 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-utensils"></i></span>
        <span class="lbl-box">POS Terminal</span>
      </a>
      <a href="{{ route('pos.orders.index') }}" class="{{ $btnBase }} {{ request()->routeIs('pos.orders.*') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-cyan-50 pms-text-cyan-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-clock-rotate-left"></i></span>
        <span class="lbl-box">KOT History</span>
      </a>
      <a href="{{ route('pos.restaurant-report') }}" class="{{ $btnBase }} {{ request()->routeIs('pos.restaurant-report*') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-amber-50 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-file-invoice-dollar"></i></span>
        <span class="lbl-box">Restaurant Report</span>
      </a>
      {{-- <a href="{{ route('pos.reports') }}" class="{{ $btnBase }} {{ request()->routeIs('pos.reports*') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-emerald-50 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-chart-pie"></i></span>
        <span class="lbl-box">POS Reports</span>
      </a> --}}
      <!-- <button type="button" class="{{ $btnBase }} {{ $btnDefault }}" onclick="openTableManageModal()">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-purple-50 pms-text-purple-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-chair"></i></span>
        <span class="lbl-box">Table Manage</span>
      </button> -->
      @if($canStoresAccess)
      <a href="{{ route('stores.index') }}" class="{{ $btnBase }} {{ $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-amber-50 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-boxes-stacked"></i></span>
        <span class="lbl-box">Manage Menus &amp; Stock</span>
      </a>
      @endif
    </div>
  </div>
  <div class="d-none d-sm-inline-flex align-items-center gap-2 pms-text-xs fw-bold pms-text-emerald-600 pms-bg-emerald-50-80 pms-px-2-5 py-1 rounded-pill border pms-border-emerald-200-80 flex-shrink-0">
    <span class="pms-w-2 pms-h-2 rounded-pill pms-bg-emerald-500 pms-animate-pulse"></span>
    Restaurant &amp; In-Room Dining POS Live
  </div>
</div>
@elseif(request()->routeIs('stores.*'))
<!-- Action Sub-Ribbon (Restaurant Kitchen & F&B Store) -->
<div class="pms-bg-slate-50-95 pms-backdrop-blur-xs border-bottom pms-border-slate-200-80 px-3 pms-sm-px-6 py-2 d-flex align-items-center justify-content-between gap-3 overflow-x-auto scrollbar-none pms-sub-ribbon">
  <div class="d-flex align-items-center gap-2 ribbon-left-section">
    <div class="d-flex align-items-center gap-2 ribbon-action-buttons">
      <a href="{{ route('stores.index') }}" class="{{ $btnBase }} {{ request()->routeIs('stores.index') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-emerald-50 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-kitchen-set"></i></span>
        <span class="lbl-box">Store &amp; Menus</span>
      </a>
      <a href="{{ route('stores.categories.create') }}" class="{{ $btnBase }} {{ request()->routeIs('stores.categories.*') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-cyan-50 pms-text-cyan-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-folder-plus"></i></span>
        <span class="lbl-box">+ New Menu</span>
      </a>
      <a href="{{ route('stores.raw.index') }}" class="{{ $btnBase }} {{ request()->routeIs('stores.raw.*') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-cubes"></i></span>
        <span class="lbl-box">Raw Materials</span>
      </a>
      <a href="{{ route('stores.items.create') }}" class="{{ $btnBase }} {{ request()->routeIs('stores.items.*') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-emerald-50 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-plus-circle"></i></span>
        <span class="lbl-box">+ Add Food Item</span>
      </a>
    </div>
  </div>
  <div class="d-none d-sm-inline-flex align-items-center gap-2 pms-text-xs fw-bold pms-text-emerald-600 pms-bg-emerald-50-80 pms-px-2-5 py-1 rounded-pill border pms-border-emerald-200-80 flex-shrink-0">
    <span class="pms-w-2 pms-h-2 rounded-pill pms-bg-emerald-500 pms-animate-pulse"></span>
    Kitchen Store &amp; Recipe Yields Live
  </div>
</div>
@elseif(!request()->routeIs('accounts.*') && !request()->is('accounts*'))
<!-- Action Sub-Ribbon (Only Front Office Options) -->
<div class="pms-bg-slate-50-95 pms-backdrop-blur-xs border-bottom pms-border-slate-200-80 px-3 pms-sm-px-6 py-2 d-flex align-items-center justify-content-between gap-3 overflow-x-auto scrollbar-none pms-sub-ribbon">
  <div class="d-flex align-items-center gap-2 ribbon-left-section">
    <div class="d-flex align-items-center gap-2 ribbon-action-buttons">
      <a href="{{ route('frontoffice.dashboard') }}" class="{{ $btnBase }} {{ request()->routeIs('frontoffice.dashboard') || request()->routeIs('frontoffice.index') || request()->routeIs('frontoffice.fdesk') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-emerald-50 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-table-cells-large"></i></span>
        <span class="lbl-box">F Desk</span>
      </a>
      <a href="{{ route('frontoffice.arrivals') }}" class="{{ $btnBase }} {{ request()->routeIs('frontoffice.arrivals') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-rose-50 pms-text-rose-500 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-plane-arrival"></i></span>
        <span class="lbl-box">Arrivals</span>
      </a>
      <a href="{{ route('frontoffice.guest') }}" class="{{ $btnBase }} {{ request()->routeIs('frontoffice.guest-crm') || request()->routeIs('frontoffice.guest') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-amber-50 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-address-card"></i></span>
        <span class="lbl-box">Guest</span>
      </a>
      <a href="{{ route('frontoffice.services.index') }}" class="{{ $btnBase }} {{ request()->routeIs('frontoffice.services*') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-emerald-50 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-bell-concierge"></i></span>
        <span class="lbl-box">Extra Services</span>
      </a>
      <a href="{{ route('frontoffice.folio') }}" class="{{ $btnBase }} {{ request()->routeIs('frontoffice.folio*') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-file-invoice-dollar"></i></span>
        <span class="lbl-box">Settlements</span>
      </a>
      <a href="{{ route('frontoffice.housekeeping') }}" class="{{ $btnBase }} {{ request()->routeIs('frontoffice.housekeeping*') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-amber-50 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-broom"></i></span>
        <span class="lbl-box">House Keeping</span>
      </a>
      <!-- @if($canBanquetAccess)
      <a href="{{ route('banquet.index') }}" class="{{ $btnBase }} {{ request()->routeIs('banquet*') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-amber-50 pms-text-amber-500 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-champagne-glasses"></i></span>
        <span class="lbl-box">Banquet</span>
      </a>
      @endif -->
      <a href="{{ route('frontoffice.checkout') }}" class="{{ $btnBase }} {{ request()->routeIs('frontoffice.checkout*') ? $btnActive : $btnDefault }}">
        <span class="pms-w-5 pms-h-5 rounded-1 pms-bg-rose-50 pms-text-rose-600 d-flex align-items-center justify-content-center pms-text-xs ico-box"><i class="fa-solid fa-person-walking-dashed-line-arrow-right"></i></span>
        <span class="lbl-box">Checkout</span>
      </a>
    </div>
  </div>
  <div class="d-none d-sm-inline-flex align-items-center gap-2 pms-text-xs fw-bold pms-text-emerald-600 pms-bg-emerald-50-80 pms-px-2-5 py-1 rounded-pill border pms-border-emerald-200-80 flex-shrink-0">
    <span class="pms-w-2 pms-h-2 rounded-pill pms-bg-emerald-500 pms-animate-pulse"></span>
    Hotel Sagar Sonnet Live PMS
  </div>
</div>
@endif
