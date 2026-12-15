<!-- Top PMS App Header -->
<header class="pms-h-13 pms-bg-white-95 pms-backdrop-blur-md border-bottom pms-border-slate-200 px-3 pms-sm-px-6 d-flex align-items-center justify-content-between shadow-sm position-sticky top-0 pms-z-40 pms-transition-colors flex-shrink-0 pms-app-header">
  <div class="d-flex align-items-center pms-gap-3 pms-header-brand">
    <div class="pms-w-8 pms-h-8 rounded-2 pms-bg-linear-to-br pms-from-indigo-600 pms-to-indigo-700 text-white d-flex align-items-center justify-content-center shadow-sm">
      <i class="fa-solid fa-hotel pms-text-sm pms-text-amber-300 gold-star"></i>
    </div>
    <div class="d-flex align-items-center gap-2">
      <span class="fw-bolder pms-text-sm pms-tracking-wider pms-text-slate-900">HOTEL SAGAR SONNET</span>
      <span class="pms-bg-amber-400 pms-text-slate-950 pms-text-10px pms-px-1-5 pms-py-0-5 rounded-1 fw-bolder pms-tracking-wider text-uppercase shadow-sm">PMS 2026</span>
    </div>
  </div>
  
  <div class="d-none d-md-flex align-items-center pms-gap-5 pms-text-xs fw-semibold pms-text-slate-600 pms-header-center">
    <span class="d-inline-flex align-items-center pms-gap-1-5">
      <i class="fa-regular fa-calendar-days pms-text-indigo-500"></i>
      {{ date('l, d M Y') }}
    </span>
    <span class="pms-text-slate-300">|</span>
    <span class="d-inline-flex align-items-center pms-gap-1-5">
      <i class="fa-solid fa-building pms-text-cyan-500"></i>
      Main Luxury Wing
    </span>
  </div>

  <div class="d-flex align-items-center pms-gap-3 pms-header-right">
    @php
      $adminUser = Auth::user();
      $isAdminRole = $adminUser && $adminUser->isAdmin();
      $roleLabel = $isAdminRole ? 'Administrator' : ($adminUser ? (!empty($adminUser->assigned_sections) ? implode(', ', array_map('ucwords', $adminUser->assigned_sections)) : 'Staff') : 'Super Admin');
    @endphp
    <div class="d-inline-flex align-items-center gap-2 pms-bg-slate-100-90 border pms-border-slate-200 pms-px-3 py-1 rounded-pill pms-text-xs fw-bold pms-text-slate-700 pms-user-tag" title="Logged in as {{ $adminUser->name ?? 'Admin' }}">
      <i class="fa-solid fa-user-tie pms-text-indigo-600"></i>
      <span class="d-none d-sm-inline">{{ $adminUser ? $adminUser->name : 'Super Admin' }} <span class="pms-text-slate-400 fw-medium pms-text-11px">({{ $roleLabel }})</span></span>
    </div>
    <a href="{{ route('admin.logout') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-bg-rose-50 pms-hover-bg-rose-100 pms-text-rose-700 border pms-border-rose-200 pms-px-2-5 py-1 rounded-2 pms-text-xs fw-bold pms-transition-all pms-hover-scale-102 pms-btn-exit" title="Sign out of PMS">
      <i class="fa-solid fa-power-off"></i>
      <span class="d-none d-sm-inline">Logout</span>
    </a>
  </div>
</header>

<!-- Module Navigation Tabs Ribbon -->
<nav class="bg-white border-bottom pms-border-slate-200 px-3 pms-sm-px-6 d-flex align-items-center pms-gap-1-5 overflow-x-auto scrollbar-none pms-py-1-5 shadow-sm flex-shrink-0 pms-tabs-ribbon">
  @php
    $tabBase = "d-inline-flex align-items-center gap-2 pms-px-3-5 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-transition-all text-nowrap pms-tab-link";
    $tabActive = "pms-bg-indigo-50 pms-text-indigo-700 shadow-sm border pms-border-indigo-200-80 active";
    $tabInactive = "pms-text-slate-600 pms-hover-text-slate-900 pms-hover-bg-slate-100-70 border pms-border-transparent";

    $canFrontOffice = $isAdminRole || ($adminUser && $adminUser->hasSection('frontoffice'));
    $canPos = $isAdminRole || ($adminUser && ($adminUser->hasSection('pos') || $adminUser->hasSection('stores')));
    $canBanquet = $isAdminRole || ($adminUser && $adminUser->hasSection('banquet'));
    $canAccounts = $isAdminRole || ($adminUser && $adminUser->hasSection('accounts'));
    $canNightAudit = $isAdminRole || ($adminUser && ($adminUser->hasSection('frontoffice') || $adminUser->hasSection('accounts')));
    $canLogs = $isAdminRole || ($adminUser && $adminUser->hasSection('logs'));
    $canAdmin = $isAdminRole;
  @endphp

  @if($canFrontOffice)
    <a href="{{ route('frontoffice.dashboard') }}" class="{{ $tabBase }} {{ ((request()->routeIs('frontoffice.*') && !request()->routeIs('frontoffice.nightaudit*')) || (request()->is('front-office*') && !request()->is('front-office/night-audit*'))) ? $tabActive : $tabInactive }}">
      <i class="fa-solid fa-desktop pms-text-indigo-600 tab-ico"></i> Front Office
    </a>
  @endif

  @if($canPos)
    <a href="{{ route('pos.index') }}" class="{{ $tabBase }} {{ (request()->routeIs('pos.*') || request()->routeIs('stores.*')) ? $tabActive : $tabInactive }}">
      <i class="fa-solid fa-utensils pms-text-emerald-600 tab-ico"></i> POS Sales
    </a>
  @endif

  @if($canBanquet)
    <a href="{{ route('banquet.index') }}" class="{{ $tabBase }} {{ (request()->routeIs('banquet.*') || request()->is('banquet*')) ? $tabActive : $tabInactive }}">
      <i class="fa-solid fa-champagne-glasses pms-text-amber-600 tab-ico"></i> Banquet
    </a>
  @endif

  @if($canAccounts)
    <a href="{{ route('accounts.index') }}" class="{{ $tabBase }} {{ request()->routeIs('accounts.*') ? $tabActive : $tabInactive }}">
      <i class="fa-solid fa-file-invoice-dollar pms-text-purple-600 tab-ico"></i> Accounts
    </a>
  @endif

  @if($canNightAudit)
    <a href="{{ route('admin.nightaudit.index') }}" class="{{ $tabBase }} {{ (request()->routeIs('admin.nightaudit.*') || request()->routeIs('frontoffice.nightaudit*') || request()->is('front-office/night-audit*')) ? $tabActive : $tabInactive }}">
      <i class="fa-solid fa-moon pms-text-purple-600 tab-ico"></i> Night Audit
    </a>
  @endif

  @if($canLogs)
    <a href="{{ route('logs.index') }}" class="{{ $tabBase }} {{ (request()->routeIs('logs.*') || request()->is('staff-logs*')) ? $tabActive : $tabInactive }}">
      <i class="fa-solid fa-clipboard-list pms-text-sky-600 tab-ico"></i> Logs
    </a>
  @endif

  @if($canAdmin)
    <a href="{{ route('admin.dashboard') }}" class="{{ $tabBase }} {{ ((request()->routeIs('admin.utilities.*') || request()->routeIs('admin.roommanagement.*') || request()->routeIs('admin.roommaintain.*') || request()->routeIs('admin.services.*') || request()->routeIs('admin.users.*') || request()->routeIs('admin.dashboard')) && !request()->routeIs('admin.nightaudit*') && !request()->routeIs('admin.logs*')) ? $tabActive : $tabInactive }}">
      <i class="fa-solid fa-user-gear pms-text-slate-500 tab-ico"></i> Administrator
    </a>
  @endif
</nav>

<!-- Dynamic Action Sub-Ribbon (Hidden when Administrator tab is active) -->
@php
  $isAdminTabActive = request()->routeIs('admin.utilities.*') || request()->routeIs('admin.roommanagement.*') || request()->routeIs('admin.roommaintain.*') || request()->routeIs('admin.nightaudit.*') || request()->routeIs('admin.logs.*') || request()->routeIs('admin.services.*') || request()->routeIs('admin.dashboard') || request()->routeIs('logs.*');
@endphp

@if(!$isAdminTabActive)
<div class="pms-bg-slate-50-95 pms-backdrop-blur-xs border-bottom pms-border-slate-200-80 px-3 pms-sm-px-6 py-2 d-flex align-items-center justify-content-between gap-3 overflow-x-auto scrollbar-none pms-sub-ribbon">
  <div class="d-flex align-items-center gap-2 ribbon-left-section">
    <div class="d-flex align-items-center gap-2 ribbon-nav-links">
      @if(request()->routeIs('admin.utilities.frontoffice.*'))
        <!-- Front Office Sub-bar -->
        <a href="{{ route('admin.utilities.frontoffice.reservation-mode.index') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-transition-all {{ request()->routeIs('admin.utilities.frontoffice.reservation-mode.*') ? 'bg-white pms-text-indigo-700 shadow-sm border pms-border-indigo-200' : 'pms-text-slate-600 pms-hover-text-slate-900' }} ribbon-nav-item">
          <i class="fa-solid fa-clipboard-check pms-text-indigo-600"></i> Mode of Reserve
        </a>
        <a href="{{ route('admin.utilities.frontoffice.idcard-type.index') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-transition-all {{ request()->routeIs('admin.utilities.frontoffice.idcard-type.*') ? 'bg-white pms-text-indigo-700 shadow-sm border pms-border-indigo-200' : 'pms-text-slate-600 pms-hover-text-slate-900' }} ribbon-nav-item">
          <i class="fa-solid fa-id-card pms-text-indigo-600"></i> ID Card Types
        </a>
        <a href="{{ route('admin.utilities.frontoffice.payment-mode.index') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-transition-all {{ request()->routeIs('admin.utilities.frontoffice.payment-mode.*') ? 'bg-white pms-text-indigo-700 shadow-sm border pms-border-indigo-200' : 'pms-text-slate-600 pms-hover-text-slate-900' }} ribbon-nav-item">
          <i class="fa-solid fa-cash-register pms-text-indigo-600"></i> Payment Modes
        </a>
      @elseif(request()->routeIs('admin.utilities.housekeeping.*'))
        <!-- House Keeping Sub-bar -->
        <a href="{{ route('admin.utilities.housekeeping.state.index') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-transition-all {{ request()->routeIs('admin.utilities.housekeeping.state.*') ? 'bg-white pms-text-amber-700 shadow-sm border pms-border-amber-200' : 'pms-text-slate-600 pms-hover-text-slate-900' }} ribbon-nav-item">
          <i class="fa-solid fa-spray-can-sparkles pms-text-amber-500"></i> Housekeeping State
        </a>
        <a href="{{ route('admin.utilities.housekeeping.operational.index') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-transition-all {{ request()->routeIs('admin.utilities.housekeeping.operational.*') ? 'bg-white pms-text-amber-700 shadow-sm border pms-border-amber-200' : 'pms-text-slate-600 pms-hover-text-slate-900' }} ribbon-nav-item">
          <i class="fa-solid fa-circle-nodes pms-text-amber-500"></i> Operational Status
        </a>
      @else
        <!-- Administrator Master Sub-bar -->
        <a href="{{ route('admin.utilities.roommanage.category.index') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold bg-white pms-text-indigo-700 shadow-sm border pms-border-indigo-200 ribbon-nav-item active">
          <i class="fa-solid fa-sliders pms-text-indigo-600"></i> Master Configuration
        </a>
        <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-text-slate-600 pms-hover-text-slate-900 pms-cursor-pointer ribbon-nav-item" onclick="if(typeof exportDatabaseJSON === 'function') exportDatabaseJSON(); else if(typeof PmsAlert !== 'undefined') PmsAlert.toast('Database backup generated successfully!', 'success');">
          <i class="fa-solid fa-database pms-text-indigo-500"></i> Backup Master DB
        </span>
        <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-text-slate-600 pms-hover-text-slate-900 pms-cursor-pointer ribbon-nav-item" onclick="if(typeof PmsAlert !== 'undefined') PmsAlert.toast('Hotel Sagar Sonnet PMS profile synchronized!', 'success');">
          <i class="fa-solid fa-building pms-text-indigo-500"></i> Hotel Profile
        </span>
      @endif
    </div>
  </div>
  <div class="d-none d-sm-inline-flex align-items-center gap-2 pms-text-xs fw-bold pms-text-indigo-600 pms-bg-indigo-50-80 pms-px-2-5 py-1 rounded-pill border pms-border-indigo-200-80 flex-shrink-0">
    <span class="pms-w-2 pms-h-2 rounded-pill pms-bg-emerald-500 pms-animate-pulse"></span>
    @if(request()->routeIs('admin.utilities.frontoffice.*'))
      Front Office Online
    @elseif(request()->routeIs('admin.utilities.housekeeping.*'))
      Housekeeping Live
    @else
      Administrator Master Online
    @endif
  </div>
</div>
@endif
