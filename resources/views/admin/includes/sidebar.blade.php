<!-- Administrator Master Sidebar -->
<aside class="bg-white border pms-border-slate-200-90 rounded-4 shadow-sm d-flex flex-column w-100 admin-sidebar">
  
  <!-- Sidebar Brand / Title Header -->
  <div class="px-3 pms-py-3-5 border-bottom pms-border-slate-100 d-flex align-items-center justify-content-between pms-gap-3 pms-bg-gradient-to-r pms-from-slate-50-90 pms-via-slate-50-50 pms-to-white flex-shrink-0">
    <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
      <div class="pms-w-8 pms-h-8 rounded-3 pms-bg-gradient-to-br pms-from-indigo-600 pms-to-indigo-700 text-white d-flex align-items-center justify-content-center pms-text-xs shadow-sm fw-bold flex-shrink-0">
        <i class="fa-solid fa-sliders"></i>
      </div>
      <div class="pms-min-w-0">
        <div class="pms-text-xs fw-bolder text-uppercase pms-tracking-wider pms-text-slate-800 text-truncate">Master Setup</div>
        <div class="pms-text-10px pms-text-slate-400 fw-semibold text-truncate">Settings &amp; Utilities</div>
      </div>
    </div>
    <div class="d-flex align-items-center gap-2 flex-shrink-0">
      <span class="d-none d-sm-inline-flex align-items-center pms-gap-1-5 px-2 pms-py-0-5 rounded-pill pms-text-9-5px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80 flex-shrink-0">
        <span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-emerald-500 pms-animate-pulse"></span>
        Online
      </span>
      <button type="button" id="admin-sidebar-mobile-toggle" onclick="toggleAdminSidebarMobile()" class="admin-sidebar-toggle-btn pms-h-7 px-2-5 rounded-2 border pms-border-slate-200 bg-white pms-text-slate-700 pms-text-11px fw-bold align-items-center gap-1 pms-cursor-pointer">
        <i class="fa-solid fa-bars"></i> Menu
      </button>
    </div>
  </div>

  <!-- Collapsible Body (always open on desktop, toggled on mobile/tablet) -->
  <div id="admin-sidebar-body" class="admin-sidebar-body d-flex flex-column" style="flex: 1 1 auto; min-height: 0; overflow: hidden;">

  <!-- Live Quick Search Filter Bar -->
  <div class="pms-px-3-5 pms-pt-3 pb-2 border-bottom pms-border-slate-100-80 bg-white flex-shrink-0">
    <div class="position-relative">
      <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-11px"></i>
      <input type="text" 
             id="admin-sidebar-search" 
             placeholder="Search masters &amp; settings..." 
             class="w-100 pms-pl-8 pms-pr-7 pms-py-1-5 pms-bg-slate-50 pms-hover-bg-slate-100-70 pms-focus-bg-white border pms-border-slate-200 pms-focus-border-indigo-400 pms-focus-ring-2 pms-focus-ring-indigo-100 rounded-3 pms-text-xs pms-text-slate-700 pms-placeholder-slate-400 pms-outline-none pms-transition-all fw-medium"
             onkeyup="filterAdminSidebar(this.value)">
      <button type="button" 
              id="admin-sidebar-search-clear" 
              class="d-none position-absolute pms-right-2-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-w-4 pms-h-4 rounded-pill pms-bg-slate-200 pms-hover-bg-slate-300 pms-text-slate-600 d-flex align-items-center justify-content-center pms-text-9px pms-transition-all pms-cursor-pointer" 
              onclick="clearSidebarSearch()" 
              title="Clear Search">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>
  </div>

  <!-- Scrollable Nav Groups Container -->
  <div class="pms-p-3 pms-space-y-2-5 pms-scrollbar-thin pms-scrollbar-thumb-slate-200-80" id="admin-sidebar-nav-container" style="flex: 1 1 auto; min-height: 0; overflow-y: auto; overscroll-behavior: contain; -webkit-overflow-scrolling: touch;">

    <!-- Section Heading -->
    <div class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-400 px-2 pms-pt-0-5 d-flex align-items-center justify-content-between user-select-none">
      <span>Master Registries</span>
    </div>

    <!-- Group 1: Front Office Master -->
    <div class="admin-nav-group rounded-3 overflow-hidden border pms-border-slate-100 pms-transition-all bg-white" data-group-name="front-office">
      @php
        $isFoActive = request()->routeIs('admin.utilities.frontoffice.*');
      @endphp
      <div class="pms-px-3 pms-py-2-5 d-flex align-items-center justify-content-between pms-cursor-pointer pms-transition-all user-select-none admin-nav-header group {{ $isFoActive ? 'pms-bg-indigo-50-80 pms-text-indigo-900 fw-bold active' : 'pms-bg-slate-50-60 pms-text-slate-700 pms-hover-bg-indigo-50-40 pms-hover-text-indigo-700' }}" onclick="toggleNavGroup(this)">
        <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
          <div class="pms-w-7 pms-h-7 rounded-2 pms-bg-indigo-100-80 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-xs flex-shrink-0 pms-group-hover-scale-105 pms-transition-transform shadow-sm">
            <i class="fa-solid fa-desktop"></i>
          </div>
          <span class="pms-text-xs fw-bold pms-tracking-tight text-truncate">Front Office</span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
          <span class="pms-text-9-5px fw-bold pms-px-1-5 pms-py-0-5 rounded-1 bg-white border pms-border-slate-200-80 pms-text-slate-500 pms-group-hover-border-indigo-200 pms-group-hover-text-indigo-600 pms-transition-colors">12</span>
          <i class="fa-solid fa-chevron-right pms-text-10px pms-text-slate-400 pms-transition-transform pms-duration-200 {{ $isFoActive ? 'pms-rotate-90 pms-text-indigo-600' : '' }}"></i>
        </div>
      </div>
      <ul class="admin-sub-list d-flex flex-column pms-gap-1-5 mt-2 pms-pt-3 pms-pb-2-5 pms-px-2-5 list-unstyled border-top pms-border-slate-100 pms-bg-slate-50-40 {{ $isFoActive ? '' : 'd-none' }}">
        <li>
          <a href="{{ route('admin.utilities.frontoffice.registration-type.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.frontoffice.registration-type.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-indigo-50 pms-hover-text-indigo-700' }}">
            <i class="fa-solid fa-address-card pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.frontoffice.registration-type.*') ? 'pms-text-indigo-600' : 'pms-text-slate-400 pms-group-hover-text-indigo-600' }}"></i>
            <span class="text-truncate">Registration Type</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.utilities.frontoffice.reservation-mode.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.frontoffice.reservation-mode.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-indigo-50 pms-hover-text-indigo-700' }}">
            <i class="fa-solid fa-clipboard-check pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.frontoffice.reservation-mode.*') ? 'pms-text-indigo-600' : 'pms-text-slate-400 pms-group-hover-text-indigo-600' }}"></i>
            <span class="text-truncate">Mode of Reserve</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.utilities.frontoffice.title.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.frontoffice.title.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-indigo-50 pms-hover-text-indigo-700' }}">
            <i class="fa-solid fa-user-tag pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.frontoffice.title.*') ? 'pms-text-indigo-600' : 'pms-text-slate-400 pms-group-hover-text-indigo-600' }}"></i>
            <span class="text-truncate">Titles</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.utilities.frontoffice.nationality.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.frontoffice.nationality.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-indigo-50 pms-hover-text-indigo-700' }}">
            <i class="fa-solid fa-flag pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.frontoffice.nationality.*') ? 'pms-text-indigo-600' : 'pms-text-slate-400 pms-group-hover-text-indigo-600' }}"></i>
            <span class="text-truncate">Nationality</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.utilities.frontoffice.idcard-type.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.frontoffice.idcard-type.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-indigo-50 pms-hover-text-indigo-700' }}">
            <i class="fa-solid fa-id-card pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.frontoffice.idcard-type.*') ? 'pms-text-indigo-600' : 'pms-text-slate-400 pms-group-hover-text-indigo-600' }}"></i>
            <span class="text-truncate">ID Card Type</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.utilities.frontoffice.payment-mode.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.frontoffice.payment-mode.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-indigo-50 pms-hover-text-indigo-700' }}">
            <i class="fa-solid fa-cash-register pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.frontoffice.payment-mode.*') ? 'pms-text-indigo-600' : 'pms-text-slate-400 pms-group-hover-text-indigo-600' }}"></i>
            <span class="text-truncate">Payment Modes</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.utilities.frontoffice.gst-percentage.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.frontoffice.gst-percentage.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-indigo-50 pms-hover-text-indigo-700' }}">
            <i class="fa-solid fa-percent pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.frontoffice.gst-percentage.*') ? 'pms-text-indigo-600' : 'pms-text-slate-400 pms-group-hover-text-indigo-600' }}"></i>
            <span class="text-truncate">GST Percentage</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.utilities.frontoffice.invoice-config.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.frontoffice.invoice-config.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-indigo-50 pms-hover-text-indigo-700' }}">
            <i class="fa-solid fa-file-invoice pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.frontoffice.invoice-config.*') ? 'pms-text-indigo-600' : 'pms-text-slate-400 pms-group-hover-text-indigo-600' }}"></i>
            <span class="text-truncate">Invoice Number Config</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.utilities.frontoffice.company.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.frontoffice.company.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-indigo-50 pms-hover-text-indigo-700' }}">
            <i class="fa-solid fa-building pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.frontoffice.company.*') ? 'pms-text-indigo-600' : 'pms-text-slate-400 pms-group-hover-text-indigo-600' }}"></i>
            <span class="text-truncate">Company Manage</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.utilities.frontoffice.privilege.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.frontoffice.privilege.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-indigo-50 pms-hover-text-indigo-700' }}">
            <i class="fa-solid fa-id-card-clip pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.frontoffice.privilege.*') ? 'pms-text-indigo-600' : 'pms-text-slate-400 pms-group-hover-text-indigo-600' }}"></i>
            <span class="text-truncate">Privilege Manage</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.utilities.frontoffice.plans.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.frontoffice.plans.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-indigo-50 pms-hover-text-indigo-700' }}">
            <i class="fa-solid fa-utensils pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.frontoffice.plans.*') ? 'pms-text-indigo-600' : 'pms-text-slate-400 pms-group-hover-text-indigo-600' }}"></i>
            <span class="text-truncate">Meal Plans</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.utilities.frontoffice.table-manage.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.frontoffice.table-manage.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-indigo-50 pms-hover-text-indigo-700' }}">
            <i class="fa-solid fa-chair pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.frontoffice.table-manage.*') ? 'pms-text-indigo-600' : 'pms-text-slate-400 pms-group-hover-text-indigo-600' }}"></i>
            <span class="text-truncate">Table Manage</span>
          </a>
        </li>
      </ul>
    </div>

    <!-- Group 2: Room Management Master -->
    <div class="admin-nav-group rounded-3 overflow-hidden border pms-border-slate-100 pms-transition-all bg-white" data-group-name="room-management">
      @php
        $isRmActive = request()->routeIs('admin.utilities.roommanage.*') || request()->routeIs('admin.roommanagement.*') || request()->routeIs('admin.roommaintain.*');
      @endphp
      <div class="pms-px-3 pms-py-2-5 d-flex align-items-center justify-content-between pms-cursor-pointer pms-transition-all user-select-none admin-nav-header group {{ $isRmActive ? 'pms-bg-purple-50-80 pms-text-purple-900 fw-bold active' : 'pms-bg-slate-50-60 pms-text-slate-700 pms-hover-bg-purple-50-40 pms-hover-text-purple-700' }}" onclick="toggleNavGroup(this)">
        <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
          <div class="pms-w-7 pms-h-7 rounded-2 pms-bg-purple-100-80 pms-text-purple-600 d-flex align-items-center justify-content-center pms-text-xs flex-shrink-0 pms-group-hover-scale-105 pms-transition-transform shadow-sm">
            <i class="fa-solid fa-door-open"></i>
          </div>
          <span class="pms-text-xs fw-bold pms-tracking-tight text-truncate">Room Management</span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
          <span class="pms-text-9-5px fw-bold pms-px-1-5 pms-py-0-5 rounded-1 bg-white border pms-border-slate-200-80 pms-text-slate-500 pms-group-hover-border-purple-200 pms-group-hover-text-purple-600 pms-transition-colors">6</span>
          <i class="fa-solid fa-chevron-right pms-text-10px pms-text-slate-400 pms-transition-transform pms-duration-200 {{ $isRmActive ? 'pms-rotate-90 pms-text-purple-600' : '' }}"></i>
        </div>
      </div>
      <ul class="admin-sub-list d-flex flex-column pms-gap-1-5 mt-2 pms-pt-3 pms-pb-2-5 pms-px-2-5 list-unstyled border-top pms-border-slate-100 pms-bg-slate-50-40 {{ $isRmActive ? '' : 'd-none' }}">
        <li>
          <a href="{{ route('admin.utilities.roommanage.category.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.roommanage.category.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-purple-50 pms-hover-text-purple-700' }}">
            <i class="fa-solid fa-tags pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.roommanage.category.*') ? 'pms-text-purple-600' : 'pms-text-slate-400 pms-group-hover-text-purple-600' }}"></i>
            <span class="text-truncate">Room Categories</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.utilities.banquet-halls.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.banquet-halls.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-purple-50 pms-hover-text-purple-700' }}">
            <i class="fa-solid fa-champagne-glasses pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.banquet-halls.*') ? 'pms-text-purple-600' : 'pms-text-slate-400 pms-group-hover-text-purple-600' }}"></i>
            <span class="text-truncate">Banquet Halls</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.utilities.roommanage.floor.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.roommanage.floor.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-purple-50 pms-hover-text-purple-700' }}">
            <i class="fa-solid fa-layer-group pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.roommanage.floor.*') ? 'pms-text-purple-600' : 'pms-text-slate-400 pms-group-hover-text-purple-600' }}"></i>
            <span class="text-truncate">Floors Manage</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.utilities.roommanage.bedding-config.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.roommanage.bedding-config.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-purple-50 pms-hover-text-purple-700' }}">
            <i class="fa-solid fa-bed pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.roommanage.bedding-config.*') ? 'pms-text-purple-600' : 'pms-text-slate-400 pms-group-hover-text-purple-600' }}"></i>
            <span class="text-truncate">Bedding Config</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.utilities.roommanage.amenity.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.roommanage.amenity.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-purple-50 pms-hover-text-purple-700' }}">
            <i class="fa-solid fa-wifi pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.roommanage.amenity.*') ? 'pms-text-purple-600' : 'pms-text-slate-400 pms-group-hover-text-purple-600' }}"></i>
            <span class="text-truncate">Amenities Master</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.roommanagement.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.roommanagement.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-purple-50 pms-hover-text-purple-700' }}">
            <i class="fa-solid fa-door-closed pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.roommanagement.*') ? 'pms-text-purple-600' : 'pms-text-slate-400 pms-group-hover-text-purple-600' }}"></i>
            <span class="text-truncate">Rooms Add / Inventory</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.roommaintain.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.roommaintain.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-purple-50 pms-hover-text-purple-700' }}">
            <i class="fa-solid fa-screwdriver-wrench pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.roommaintain.*') ? 'pms-text-purple-600' : 'pms-text-slate-400 pms-group-hover-text-purple-600' }}"></i>
            <span class="text-truncate">Room Maintenance</span>
          </a>
        </li>
      </ul>
    </div>

    <!-- Group 3: Housekeeping Master -->
    <div class="admin-nav-group rounded-3 overflow-hidden border pms-border-slate-100 pms-transition-all bg-white" data-group-name="housekeeping">
      @php
        $isHkActive = request()->routeIs('admin.utilities.housekeeping.*') || request()->routeIs('frontoffice.housekeeping*');
      @endphp
      <div class="pms-px-3 pms-py-2-5 d-flex align-items-center justify-content-between pms-cursor-pointer pms-transition-all user-select-none admin-nav-header group {{ $isHkActive ? 'pms-bg-amber-50-80 pms-text-amber-900 fw-bold active' : 'pms-bg-slate-50-60 pms-text-slate-700 pms-hover-bg-amber-50-40 pms-hover-text-amber-700' }}" onclick="toggleNavGroup(this)">
        <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
          <div class="pms-w-7 pms-h-7 rounded-2 pms-bg-amber-100-80 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-xs flex-shrink-0 pms-group-hover-scale-105 pms-transition-transform shadow-sm">
            <i class="fa-solid fa-broom"></i>
          </div>
          <span class="pms-text-xs fw-bold pms-tracking-tight text-truncate">Housekeeping</span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
          <span class="pms-text-9-5px fw-bold pms-px-1-5 pms-py-0-5 rounded-1 bg-white border pms-border-slate-200-80 pms-text-slate-500 pms-group-hover-border-amber-200 pms-group-hover-text-amber-600 pms-transition-colors">3</span>
          <i class="fa-solid fa-chevron-right pms-text-10px pms-text-slate-400 pms-transition-transform pms-duration-200 {{ $isHkActive ? 'pms-rotate-90 pms-text-amber-600' : '' }}"></i>
        </div>
      </div>
      <ul class="admin-sub-list d-flex flex-column pms-gap-1-5 mt-2 pms-pt-3 pms-pb-2-5 pms-px-2-5 list-unstyled border-top pms-border-slate-100 pms-bg-slate-50-40 {{ $isHkActive ? '' : 'd-none' }}">
        <li>
          <a href="{{ route('admin.utilities.housekeeping.state.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.housekeeping.state.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-amber-50 pms-hover-text-amber-700' }}">
            <i class="fa-solid fa-spray-can-sparkles pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.housekeeping.state.*') ? 'pms-text-amber-600' : 'pms-text-slate-400 pms-group-hover-text-amber-600' }}"></i>
            <span class="text-truncate">Housekeeping State</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.utilities.housekeeping.operational.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('admin.utilities.housekeeping.operational.*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-amber-50 pms-hover-text-amber-700' }}">
            <i class="fa-solid fa-circle-nodes pms-text-xs pms-w-4 text-center {{ request()->routeIs('admin.utilities.housekeeping.operational.*') ? 'pms-text-amber-600' : 'pms-text-slate-400 pms-group-hover-text-amber-600' }}"></i>
            <span class="text-truncate">Operational Status</span>
          </a>
        </li>
        <li>
          <a href="{{ route('frontoffice.housekeeping') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ request()->routeIs('frontoffice.housekeeping*') ? 'active' : 'pms-text-slate-600 pms-hover-bg-amber-50 pms-hover-text-amber-700' }}">
            <i class="fa-solid fa-table-cells pms-text-xs pms-w-4 text-center {{ request()->routeIs('frontoffice.housekeeping*') ? 'pms-text-amber-600' : 'pms-text-slate-400 pms-group-hover-text-amber-600' }}"></i>
            <span class="text-truncate">Live HK Dashboard</span>
          </a>
        </li>
      </ul>
    </div>

    <!-- Section Heading: Operations & Audit -->
    <div class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-400 px-2 pt-2 border-top pms-border-slate-100 d-flex align-items-center justify-content-between user-select-none">
      <span>Operational Services</span>
    </div>

    <!-- Group: Extra Services (Collapsible) -->
    <div class="admin-nav-group rounded-3 overflow-hidden border pms-border-slate-100 pms-transition-all bg-white" data-group-name="extra-services">
      @php
        $isServicesGroupActive = request()->routeIs('admin.services.*');
        $isServicesMainActive = request()->routeIs('admin.services.*') && !request()->routeIs('admin.services.categories.*');
        $isServiceCatActive = request()->routeIs('admin.services.categories.*');
      @endphp
      <div class="pms-px-3 pms-py-2-5 d-flex align-items-center justify-content-between pms-cursor-pointer pms-transition-all user-select-none admin-nav-header group {{ $isServicesGroupActive ? 'pms-bg-indigo-50-80 pms-text-indigo-900 fw-bold active' : 'pms-bg-slate-50-60 pms-text-slate-700 pms-hover-bg-indigo-50-40 pms-hover-text-indigo-700' }}" onclick="toggleNavGroup(this)">
        <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
          <div class="pms-w-7 pms-h-7 rounded-2 pms-bg-indigo-100-80 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-xs flex-shrink-0 pms-group-hover-scale-105 pms-transition-transform shadow-sm">
            <i class="fa-solid fa-bell-concierge"></i>
          </div>
          <span class="pms-text-xs fw-bold pms-tracking-tight text-truncate">Extra Services</span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
          <span class="pms-text-9-5px fw-bold pms-px-1-5 pms-py-0-5 rounded-1 bg-white border pms-border-slate-200-80 pms-text-slate-500 pms-group-hover-border-indigo-200 pms-group-hover-text-indigo-600 pms-transition-colors">2</span>
          <i class="fa-solid fa-chevron-right pms-text-10px pms-text-slate-400 pms-transition-transform pms-duration-200 {{ $isServicesGroupActive ? 'pms-rotate-90 pms-text-indigo-600' : '' }}"></i>
        </div>
      </div>
      <ul class="admin-sub-list d-flex flex-column pms-gap-1-5 mt-2 pms-pt-3 pms-pb-2-5 pms-px-2-5 list-unstyled border-top pms-border-slate-100 pms-bg-slate-50-40 {{ $isServicesGroupActive ? '' : 'd-none' }}">
        <li>
          <a href="{{ route('admin.services.categories.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ $isServiceCatActive ? 'active' : 'pms-text-slate-600 pms-hover-bg-indigo-50 pms-hover-text-indigo-700' }}">
            <i class="fa-solid fa-tags pms-text-xs pms-w-4 text-center {{ $isServiceCatActive ? 'pms-text-indigo-600' : 'pms-text-slate-400 pms-group-hover-text-indigo-600' }}"></i>
            <span class="text-truncate">Categories</span>
          </a>
        </li>
        <li>
          <a href="{{ route('admin.services.index') }}" class="d-flex align-items-center pms-gap-2-5 pms-px-3 py-2 pms-text-xs fw-semibold rounded-2 pms-transition-all admin-sub-item {{ $isServicesMainActive ? 'active' : 'pms-text-slate-600 pms-hover-bg-indigo-50 pms-hover-text-indigo-700' }}">
            <i class="fa-solid fa-bell-concierge pms-text-xs pms-w-4 text-center {{ $isServicesMainActive ? 'pms-text-indigo-600' : 'pms-text-slate-400 pms-group-hover-text-indigo-600' }}"></i>
            <span class="text-truncate">Services</span>
          </a>
        </li>
      </ul>
    </div>

    <!-- Main Item: Night Audit Master Dossier -->
    <a href="{{ route('admin.nightaudit.index') }}" class="d-flex align-items-center justify-content-between pms-px-3 pms-py-2-5 pms-text-xs fw-bold rounded-3 pms-transition-all border pms-border-slate-100 user-select-none admin-nav-flat group {{ request()->routeIs('admin.nightaudit.*') ? 'pms-bg-indigo-600 text-white pms-border-indigo-600 shadow-sm active' : 'pms-bg-slate-50-60 pms-text-slate-700 pms-hover-bg-indigo-50-60 pms-hover-text-indigo-700 pms-hover-border-indigo-100' }}">
      <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
        <div class="pms-w-7 pms-h-7 rounded-2 d-flex align-items-center justify-content-center pms-text-xs flex-shrink-0 pms-group-hover-scale-105 pms-transition-transform shadow-sm {{ request()->routeIs('admin.nightaudit.*') ? 'pms-bg-white-20 text-white' : 'pms-bg-purple-100-80 pms-text-purple-600' }}">
          <i class="fa-solid fa-moon"></i>
        </div>
        <span class="text-truncate fw-bold">Night Audit History</span>
      </div>
      <span class="pms-text-9px fw-bold text-uppercase pms-px-1-5 pms-py-0-5 rounded-1 {{ request()->routeIs('admin.nightaudit.*') ? 'pms-bg-white-20 text-white' : 'pms-bg-purple-50 pms-text-purple-700 border pms-border-purple-200-60' }}">Dossier</span>
    </a>

    <!-- Main Item: System Activity Logs -->
    <a href="{{ route('admin.logs.index') }}" class="d-flex align-items-center justify-content-between pms-px-3 pms-py-2-5 pms-text-xs fw-bold rounded-3 pms-transition-all border pms-border-slate-100 user-select-none admin-nav-flat group {{ request()->routeIs('admin.logs.*') ? 'pms-bg-indigo-600 text-white pms-border-indigo-600 shadow-sm active' : 'pms-bg-slate-50-60 pms-text-slate-700 pms-hover-bg-indigo-50-60 pms-hover-text-indigo-700 pms-hover-border-indigo-100' }}">
      <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
        <div class="pms-w-7 pms-h-7 rounded-2 d-flex align-items-center justify-content-center pms-text-xs flex-shrink-0 pms-group-hover-scale-105 pms-transition-transform shadow-sm {{ request()->routeIs('admin.logs.*') ? 'pms-bg-white-20 text-white' : 'pms-bg-emerald-100-80 pms-text-emerald-600' }}">
          <i class="fa-solid fa-clock-rotate-left"></i>
        </div>
        <span class="text-truncate fw-bold">Activity Logs</span>
      </div>
      <span class="pms-text-9px fw-bold text-uppercase pms-px-1-5 pms-py-0-5 rounded-1 {{ request()->routeIs('admin.logs.*') ? 'pms-bg-white-20 text-white' : 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60' }}">Audit</span>
    </a>

    <!-- Main Item: User & Employee Management CRUD -->
    <a href="{{ route('admin.users.index') }}" class="d-flex align-items-center justify-content-between pms-px-3 pms-py-2-5 pms-text-xs fw-bold rounded-3 pms-transition-all border pms-border-slate-100 user-select-none admin-nav-flat group {{ request()->routeIs('admin.users.*') ? 'pms-bg-indigo-600 text-white pms-border-indigo-600 shadow-sm active' : 'pms-bg-slate-50-60 pms-text-slate-700 pms-hover-bg-indigo-50-60 pms-hover-text-indigo-700 pms-hover-border-indigo-100' }}">
      <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
        <div class="pms-w-7 pms-h-7 rounded-2 d-flex align-items-center justify-content-center pms-text-xs flex-shrink-0 pms-group-hover-scale-105 pms-transition-transform shadow-sm {{ request()->routeIs('admin.users.*') ? 'pms-bg-white-20 text-white' : 'pms-bg-indigo-100-80 pms-text-indigo-600' }}">
          <i class="fa-solid fa-users-gear"></i>
        </div>
        <span class="text-truncate fw-bold">User Management</span>
      </div>
      <span class="pms-text-9px fw-bold text-uppercase pms-px-1-5 pms-py-0-5 rounded-1 {{ request()->routeIs('admin.users.*') ? 'pms-bg-white-20 text-white' : 'pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-60' }}">Access</span>
    </a>

    <!-- Main Item: Banquet Halls CRUD -->
    <a href="{{ route('admin.utilities.banquet-halls.index') }}" class="d-flex align-items-center justify-content-between pms-px-3 pms-py-2-5 pms-text-xs fw-bold rounded-3 pms-transition-all border pms-border-slate-100 user-select-none admin-nav-flat group {{ request()->routeIs('admin.utilities.banquet-halls.*') ? 'pms-bg-indigo-600 text-white pms-border-indigo-600 shadow-sm active' : 'pms-bg-slate-50-60 pms-text-slate-700 pms-hover-bg-indigo-50-60 pms-hover-text-indigo-700 pms-hover-border-indigo-100' }}">
      <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
        <div class="pms-w-7 pms-h-7 rounded-2 d-flex align-items-center justify-content-center pms-text-xs flex-shrink-0 pms-group-hover-scale-105 pms-transition-transform shadow-sm {{ request()->routeIs('admin.utilities.banquet-halls.*') ? 'pms-bg-white-20 text-white' : 'pms-bg-amber-100-80 pms-text-amber-600' }}">
          <i class="fa-solid fa-champagne-glasses"></i>
        </div>
        <span class="text-truncate fw-bold">Banquet Halls</span>
      </div>
      <span class="pms-text-9px fw-bold text-uppercase pms-px-1-5 pms-py-0-5 rounded-1 {{ request()->routeIs('admin.utilities.banquet-halls.*') ? 'pms-bg-white-20 text-white' : 'pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200-60' }}">Banquet</span>
    </a>

  </div>

  <!-- Micro Footer -->
  <div class="px-3 pms-py-2-5 pms-bg-slate-50-80 border-top pms-border-slate-100 d-flex align-items-center justify-content-between pms-text-10px pms-text-slate-500 flex-shrink-0">
    <div class="d-flex align-items-center pms-gap-1-5">
      <i class="fa-solid fa-circle-check pms-text-emerald-500 pms-text-9px"></i>
      <span class="fw-bold">Hotel Sagar Sonnet</span>
    </div>
    <span class="font-monospace pms-text-9-5px fw-bold pms-text-slate-400">PMS v2026.1</span>
  </div>

  </div><!-- /#admin-sidebar-body -->
</aside>

<script>
  function toggleNavGroup(headerElem) {
    const parentGroup = headerElem.closest('.admin-nav-group');
    if (!parentGroup) return;
    const subList = parentGroup.querySelector('.admin-sub-list');
    const chevron = headerElem.querySelector('.fa-chevron-right, .fa-chevron-down');
    
    if (subList) {
      const isHidden = subList.classList.contains('d-none') || subList.style.display === 'none';
      if (isHidden) {
        subList.classList.remove('d-none');
        subList.style.display = 'flex';
        if (chevron) {
          chevron.classList.add('pms-rotate-90');
          chevron.classList.add('pms-text-indigo-600');
        }
      } else {
        subList.classList.add('d-none');
        subList.style.display = 'none';
        if (chevron) {
          chevron.classList.remove('pms-rotate-90');
          chevron.classList.remove('pms-text-indigo-600');
        }
      }
    }
  }

  function filterAdminSidebar(query) {
    const term = (query || '').trim().toLowerCase();
    const clearBtn = document.getElementById('admin-sidebar-search-clear');
    if (clearBtn) {
      if (term.length > 0) {
        clearBtn.classList.remove('d-none');
      } else {
        clearBtn.classList.add('d-none');
      }
    }

    const groups = document.querySelectorAll('.admin-nav-group');
    const flatLinks = document.querySelectorAll('.admin-nav-flat');

    if (!term) {
      // Reset view to original state
      groups.forEach(g => {
        g.style.display = 'block';
        const subList = g.querySelector('.admin-sub-list');
        const header = g.querySelector('.admin-nav-header');
        const chevron = header ? header.querySelector('.fa-chevron-right, .fa-chevron-down') : null;
        const isActive = header && header.classList.contains('active');
        
        if (subList) {
          if (isActive) {
            subList.classList.remove('d-none');
            subList.style.display = 'flex';
            if (chevron) chevron.classList.add('pms-rotate-90');
          } else {
            subList.classList.add('d-none');
            subList.style.display = 'none';
            if (chevron) chevron.classList.remove('pms-rotate-90');
          }
          subList.querySelectorAll('li').forEach(li => li.style.display = 'block');
        }
      });
      flatLinks.forEach(fl => fl.style.display = 'flex');
      return;
    }

    // Filter sub items and groups
    groups.forEach(g => {
      const subList = g.querySelector('.admin-sub-list');
      const header = g.querySelector('.admin-nav-header');
      const chevron = header ? header.querySelector('.fa-chevron-right, .fa-chevron-down') : null;
      let groupHasMatch = false;

      if (subList) {
        const items = subList.querySelectorAll('li');
        items.forEach(li => {
          const txt = (li.textContent || '').toLowerCase();
          if (txt.includes(term)) {
            li.style.display = 'block';
            groupHasMatch = true;
          } else {
            li.style.display = 'none';
          }
        });

        if (groupHasMatch) {
          g.style.display = 'block';
          subList.classList.remove('d-none');
          subList.style.display = 'flex';
          if (chevron) chevron.classList.add('pms-rotate-90');
        } else {
          // Check if header itself matches
          const headerTxt = (header ? header.textContent : '').toLowerCase();
          if (headerTxt.includes(term)) {
            g.style.display = 'block';
            subList.classList.remove('d-none');
            subList.style.display = 'flex';
            items.forEach(li => li.style.display = 'block');
            if (chevron) chevron.classList.add('pms-rotate-90');
          } else {
            g.style.display = 'none';
          }
        }
      }
    });

    flatLinks.forEach(fl => {
      const txt = (fl.textContent || '').toLowerCase();
      if (txt.includes(term)) {
        fl.style.display = 'flex';
      } else {
        fl.style.display = 'none';
      }
    });
  }

  function clearSidebarSearch() {
    const input = document.getElementById('admin-sidebar-search');
    if (input) {
      input.value = '';
      filterAdminSidebar('');
      input.focus();
    }
  }

  function toggleAdminSidebarMobile() {
    const aside = document.querySelector('.admin-sidebar');
    if (!aside) return;
    aside.classList.toggle('is-mobile-open');
    const btn = document.getElementById('admin-sidebar-mobile-toggle');
    if (btn) {
      const open = aside.classList.contains('is-mobile-open');
      btn.innerHTML = open ? '<i class="fa-solid fa-xmark"></i> Close' : '<i class="fa-solid fa-bars"></i> Menu';
    }
  }
</script>
