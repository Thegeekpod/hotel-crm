<!DOCTYPE html>
<html lang="en" class="h-100 pms-bg-slate-100">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Front Office - Hotel Sagar Sonnet CRM / PMS')</title>
  <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
  <link rel="icon" href="{{ asset('favicon.svg') }}?v=2" type="image/svg+xml">
  <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">
  
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
  <script>
    window.APP_ASSET_BASE = "{{ rtrim(config('app.image_path') ?: asset(''), '/') }}/";
    window.resolveAppAsset = function(path) {
      if (!path) return '';
      if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('//')) {
        return path;
      }
      return window.APP_ASSET_BASE + path.replace(/^\/+/, '');
    };
  </script>
  @stack('styles')
  <style>
    @media screen {
      main table:not(.no-table-border):not(.a4-no-border) {
        border-collapse: collapse !important;
      }
      main table:not(.no-table-border):not(.a4-no-border) th,
      main table:not(.no-table-border):not(.a4-no-border) td {
        border: 1px solid #cbd5e1 !important;
      }
      main table:not(.no-table-border):not(.a4-no-border) thead th {
        border-bottom: 1.5px solid #94a3b8 !important;
      }
    }
  </style>
</head>
<body class="min-vh-100 d-flex flex-column pms-font-sans pms-text-slate-800 pms-bg-slate-100 pms-antialiased overflow-x-hidden">

  <!-- Top System Header Bar -->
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
        {{ (isset($selectedDate) && $selectedDate !== 'all') ? \Carbon\Carbon::parse($selectedDate)->format('l, d M Y') : date('l, d M Y') }}
        @if(isset($isToday) && $isToday)
          <span class="pms-text-emerald-600 fw-bold pms-text-10px text-uppercase ms-1 pms-bg-emerald-50 pms-px-1-5 pms-py-0-5 rounded-1 border pms-border-emerald-200">(Today)</span>
        @endif
      </span>
      <span class="pms-text-slate-300">|</span>
      <span class="d-inline-flex align-items-center pms-gap-1-5">
        <i class="fa-solid {{ $shiftIcon ?? 'fa-sun' }} pms-text-amber-500"></i>
        {{ $currentShift ?? 'Morning Shift (07:00 - 15:00)' }}
      </span>
      <span class="pms-text-slate-300">|</span>
      <span class="d-inline-flex align-items-center pms-gap-1-5">
        <i class="fa-solid fa-location-dot pms-text-cyan-500"></i>
        Main Luxury Wing
      </span>
    </div>

    <div class="d-flex align-items-center pms-gap-3 pms-header-right">
      @php
        $authUser = Auth::user();
        $isSuperAdmin = $authUser && $authUser->isAdmin();
        $roleLabel = $isSuperAdmin ? 'Administrator' : ($authUser ? (!empty($authUser->assigned_sections) ? implode(', ', array_map('ucwords', $authUser->assigned_sections)) : 'Staff') : 'Front Desk');
      @endphp
      <div class="d-inline-flex align-items-center gap-2 pms-bg-slate-100-90 border pms-border-slate-200 pms-px-3 py-1 rounded-pill pms-text-xs fw-bold pms-text-slate-700 pms-user-tag" title="Logged in as {{ $authUser->name ?? 'Guest' }}">
        <i class="fa-solid fa-user-tie pms-text-indigo-600"></i>
        <span class="d-none d-sm-inline">{{ $authUser ? $authUser->name : 'Debashis Roy' }} <span class="pms-text-slate-400 fw-medium pms-text-11px">({{ $roleLabel }})</span></span>
      </div>
      <a href="{{ route('admin.logout') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-bg-rose-50 pms-hover-bg-rose-100 pms-text-rose-700 border pms-border-rose-200 pms-px-2-5 py-1 rounded-2 pms-text-xs fw-bold pms-transition-all pms-hover-scale-102 btn-pms-logout" title="Sign out of PMS">
        <i class="fa-solid fa-power-off"></i>
        <span class="d-none d-sm-inline">Logout</span>
      </a>
    </div>
  </header>

  <!-- Top Module Navigation Tabs Ribbon -->
  <nav class="bg-white border-bottom pms-border-slate-200 px-3 pms-sm-px-6 d-flex align-items-center pms-gap-1-5 overflow-x-auto scrollbar-none pms-py-1-5 shadow-sm flex-shrink-0 pms-tabs-ribbon">
    @php
      $tabBase = "d-inline-flex align-items-center gap-2 pms-px-3-5 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-transition-all text-nowrap pms-tab-link";
      $tabActive = "pms-bg-indigo-50 pms-text-indigo-700 shadow-sm border pms-border-indigo-200-80 active";
      $tabInactive = "pms-text-slate-600 pms-hover-text-slate-900 pms-hover-bg-slate-100-70 border pms-border-transparent";
      
      $canFrontOffice = $isSuperAdmin || ($authUser && $authUser->hasSection('frontoffice'));
      $canPos = $isSuperAdmin || ($authUser && ($authUser->hasSection('pos') || $authUser->hasSection('stores')));
      $canBanquet = $isSuperAdmin || ($authUser && $authUser->hasSection('banquet'));
      $canAccounts = $isSuperAdmin || ($authUser && $authUser->hasSection('accounts'));
      $canNightAudit = $isSuperAdmin || ($authUser && ($authUser->hasSection('frontoffice') || $authUser->hasSection('accounts')));
      $canLogs = $isSuperAdmin || ($authUser && $authUser->hasSection('logs'));
      $canAdmin = $isSuperAdmin;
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
      <a href="{{ route('frontoffice.nightaudit') }}" class="{{ $tabBase }} {{ (request()->routeIs('frontoffice.nightaudit*') || request()->is('front-office/night-audit*') || request()->routeIs('admin.nightaudit*')) ? $tabActive : $tabInactive }}">
        <i class="fa-solid fa-moon pms-text-purple-600 tab-ico"></i> Night Audit
      </a>
    @endif

    @if($canLogs)
      <a href="{{ route('logs.index') }}" class="{{ $tabBase }} {{ (request()->routeIs('logs.*') || request()->is('staff-logs*')) ? $tabActive : $tabInactive }}">
        <i class="fa-solid fa-clipboard-list pms-text-sky-600 tab-ico"></i> Logs
      </a>
    @endif

    @if($canAdmin)
      <a href="{{ route('admin.dashboard') }}" class="{{ $tabBase }} {{ (request()->routeIs('admin.*') && !request()->routeIs('admin.nightaudit*') && !request()->routeIs('admin.logs*')) ? $tabActive : $tabInactive }}">
        <i class="fa-solid fa-user-gear pms-text-slate-500 tab-ico"></i> Administrator
      </a>
    @endif
  </nav>

  <!-- Subheader Component -->
  @if(!request()->routeIs('accounts.*') && !request()->is('accounts*') && !request()->routeIs('frontoffice.nightaudit*') && !request()->is('front-office/night-audit*') && !request()->routeIs('logs.*') && !request()->is('staff-logs*'))
    @include('frontoffice.includes.subheader')
  @endif

  <!-- Main Content Viewport -->
  <div class="pms-flex-1 d-flex flex-column pms-min-w-0">
    @yield('content')
  </div>

  <!-- ROOM ACTION MODAL -->
  <div class="modal-backdrop" id="room-modal">
    <div class="modal-window w-100 pms-max-w-3xl rounded-4 shadow-lg border pms-border-slate-100 overflow-hidden d-flex flex-column pms-max-h-90vh">
      <div class="modal-top pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white pms-px-5 pms-py-3-5 d-flex justify-content-between align-items-center flex-shrink-0">
        <div id="m-title" class="m-0 pms-text-sm fw-bold d-flex align-items-center gap-2 text-white pms-flex-1 pms-min-w-0">
          <i class="fa-solid fa-door-open"></i> Room Details
        </div>
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
          <button type="button" id="btn-room-modal-share" class="d-none align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 pms-text-xs fw-bold text-white pms-bg-white-20 pms-hover-bg-white-30 border pms-border-white-30 rounded-2 shadow-sm pms-transition-all pms-cursor-pointer" onclick="handleShareOccupiedRoomDetails()" title="Share Guest Details via WhatsApp / Email">
            <i class="fa-solid fa-share-nodes pms-text-11px"></i>
            <span>Share</span>
          </button>
          <button type="button" class="modal-close" onclick="closeModal('room-modal')">&times;</button>
        </div>
      </div>
      <div class="modal-content-area pms-p-5 pms-bg-slate-50 pms-flex-1 overflow-y-auto" id="m-body"></div>
      <div class="modal-bot pms-px-5 pms-py-3 bg-white border-top pms-border-slate-200 d-flex justify-content-end gap-2 flex-shrink-0" id="m-footer">
        <button type="button" class="btn-ui-secondary" onclick="closeModal('room-modal')">Close</button>
      </div>
    </div>
  </div>

  <!-- GUEST SHARE & FOLIO MODAL -->
  <div class="modal-backdrop" id="share-guest-modal" style="z-index: 100050 !important;">
    <div class="modal-window w-100 pms-max-w-lg rounded-4 shadow-lg border pms-border-slate-100 overflow-hidden d-flex flex-column bg-white pms-animate-in pms-fade-in pms-zoom-in pms-duration-150">
      
      <!-- Modal Header -->
      <div class="modal-top pms-bg-linear-to-r pms-from-emerald-600 pms-via-teal-600 pms-to-indigo-600 text-white pms-px-5 py-3 d-flex justify-content-between align-items-center flex-shrink-0">
        <div class="d-flex align-items-center pms-gap-3 pms-min-w-0">
          <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-white-20 border pms-border-white-30 text-white d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0 shadow-sm">
            <i class="fa-solid fa-share-nodes"></i>
          </div>
          <div class="pms-min-w-0">
            <h3 class="pms-text-sm fw-bolder text-white lh-sm">Share Guest Folio &amp; Bill</h3>
            <p class="pms-text-11px pms-text-emerald-100-90 pms-mt-0-5 text-truncate">Choose WhatsApp or Email to share stay &amp; bill details</p>
          </div>
        </div>
        <button type="button" class="pms-w-8 pms-h-8 rounded-3 pms-bg-white-20 pms-hover-bg-white-30 border pms-border-white-30 text-white d-flex align-items-center justify-content-center pms-text-sm pms-transition-all pms-cursor-pointer" onclick="closeModal('share-guest-modal')">&times;</button>
      </div>

      <!-- Modal Body -->
      <div class="pms-p-5 pms-space-y-4 pms-bg-slate-50-70 pms-max-h-80vh overflow-y-auto">

        <!-- Share Ready Banner -->
        <div class="pms-p-3 pms-bg-emerald-50 border pms-border-emerald-200 rounded-3 d-flex align-items-center pms-gap-3">
          <div class="pms-w-8 pms-h-8 rounded-2 pms-bg-emerald-600 text-white d-flex align-items-center justify-content-center flex-shrink-0 pms-text-sm shadow-sm">
            <i class="fa-solid fa-paper-plane"></i>
          </div>
          <div class="pms-min-w-0 pms-flex-1">
            <div class="pms-text-xs fw-bolder pms-text-emerald-950 d-flex align-items-center pms-gap-1-5">
              <span>Ready to Share Statement</span>
              <span class="pms-text-9-5px fw-bold pms-text-emerald-700 pms-bg-emerald-100 pms-px-1-5 pms-py-0-2 rounded-1 font-monospace text-truncate pms-max-w-170px" id="share-modal-pdf-filename">Folio.pdf</span>
            </div>
            <p class="pms-text-11px pms-text-emerald-800 pms-mt-0-5">Send stay &amp; billing details directly via WhatsApp or Email, or download PDF below.</p>
          </div>
        </div>

        <!-- Guest & Room Summary Card -->
        <div class="pms-p-3-5 bg-white border pms-border-slate-200 rounded-3 shadow-sm pms-space-y-2-5">
          <div class="d-flex align-items-center justify-content-between border-bottom pms-border-slate-100 pb-2">
            <div class="d-flex align-items-center gap-2">
              <span class="pms-text-xs fw-bolder pms-text-slate-800" id="share-modal-guest-name">Mr. Guest</span>
              <span class="pms-text-9-5px fw-bold px-2 pms-py-0-5 rounded-pill pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200" id="share-modal-room-badge">Room 105</span>
            </div>
            <span class="pms-text-xs fw-bolder font-monospace" id="share-modal-balance-badge">Due: ₹ 0.00</span>
          </div>
          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5 pms-text-xs pms-text-slate-600">
            <div>
              <label class="pms-text-10px text-uppercase fw-bold pms-text-slate-500 d-block mb-1">WhatsApp / Mobile Number</label>
              <input type="text" id="share-modal-phone-input" class="w-100 pms-h-8-5 pms-px-2-5 pms-text-xs rounded-2 border pms-border-slate-200 pms-bg-slate-50 pms-text-slate-800 font-monospace fw-bold pms-focus-bg-white pms-focus-outline-none pms-focus-border-emerald-500" placeholder="+91 Phone number">
            </div>
            <div>
              <label class="pms-text-10px text-uppercase fw-bold pms-text-slate-500 d-block mb-1">Email Address</label>
              <input type="email" id="share-modal-email-input" class="w-100 pms-h-8-5 pms-px-2-5 pms-text-xs rounded-2 border pms-border-slate-200 pms-bg-slate-50 pms-text-slate-800 fw-bold pms-focus-bg-white pms-focus-outline-none pms-focus-border-indigo-500" placeholder="guest@example.com">
            </div>
          </div>
        </div>

        <!-- Share Options Grid -->
        <div class="pms-space-y-2-5">
          <div class="pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-500">Direct Share Channels</div>

          <!-- WhatsApp Option -->
          <button type="button" onclick="executeWhatsAppShare()" class="w-100 pms-p-3-5 bg-white pms-hover-bg-emerald-50-70 border border-2 pms-border-emerald-300 pms-hover-border-emerald-500 rounded-3 shadow-sm d-flex align-items-center justify-content-between pms-transition-all group pms-cursor-pointer text-start">
            <div class="d-flex align-items-center pms-gap-3">
              <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-emerald-500 text-white d-flex align-items-center justify-content-center pms-text-xl flex-shrink-0 shadow-sm pms-group-hover-scale-105 pms-transition-transform">
                <i class="fa-brands fa-whatsapp"></i>
              </div>
              <div>
                <div class="pms-text-xs fw-bolder pms-text-slate-900 pms-group-hover-text-emerald-900 d-flex align-items-center pms-gap-1-5">
                  <span>Share on WhatsApp</span>
                  <span class="pms-text-9px fw-bold pms-text-emerald-700 pms-bg-emerald-100 pms-px-1-5 pms-py-0-5 rounded-pill text-uppercase">Instant</span>
                </div>
                <div class="pms-text-11px pms-text-slate-500 pms-group-hover-text-emerald-800 pms-mt-0-5">Opens WhatsApp with pre-filled guest folio &amp; bill breakdown</div>
              </div>
            </div>
            <i class="fa-solid fa-arrow-right pms-text-slate-300 pms-group-hover-text-emerald-600 pms-transition-colors"></i>
          </button>

          <!-- Email Option -->
          <button type="button" onclick="executeEmailShare()" class="w-100 pms-p-3-5 bg-white pms-hover-bg-indigo-50-70 border border-2 pms-border-indigo-200 pms-hover-border-indigo-400 rounded-3 shadow-sm d-flex align-items-center justify-content-between pms-transition-all group pms-cursor-pointer text-start">
            <div class="d-flex align-items-center pms-gap-3">
              <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-indigo-600 text-white d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0 shadow-sm pms-group-hover-scale-105 pms-transition-transform">
                <i class="fa-solid fa-envelope"></i>
              </div>
              <div>
                <div class="pms-text-xs fw-bolder pms-text-slate-900 pms-group-hover-text-indigo-950 d-flex align-items-center pms-gap-1-5">
                  <span>Send via Email</span>
                  <span class="pms-text-9px fw-bold pms-text-indigo-700 pms-bg-indigo-100 pms-px-1-5 pms-py-0-5 rounded-pill text-uppercase">Email Client</span>
                </div>
                <div class="pms-text-11px pms-text-slate-500 pms-group-hover-text-indigo-800 pms-mt-0-5">Opens email draft pre-filled with guest email &amp; statement</div>
              </div>
            </div>
            <i class="fa-solid fa-arrow-right pms-text-slate-300 pms-group-hover-text-indigo-600 pms-transition-colors"></i>
          </button>

          <!-- Native System Share (if supported) -->
          <button type="button" id="share-modal-native-btn" onclick="executeNativeShare()" class="w-100 pms-p-3-5 bg-white pms-hover-bg-purple-50-70 border border-2 pms-border-purple-200 pms-hover-border-purple-400 rounded-3 shadow-sm d-flex align-items-center justify-content-between pms-transition-all group pms-cursor-pointer text-start d-none">
            <div class="d-flex align-items-center pms-gap-3">
              <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-purple-600 text-white d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0 shadow-sm pms-group-hover-scale-105 pms-transition-transform">
                <i class="fa-solid fa-paper-plane"></i>
              </div>
              <div>
                <div class="pms-text-xs fw-bolder pms-text-slate-900 pms-group-hover-text-purple-950 d-flex align-items-center pms-gap-1-5">
                  <span>Share PDF File Directly</span>
                  <span class="pms-text-9px fw-bold pms-text-purple-700 pms-bg-purple-100 pms-px-1-5 pms-py-0-5 rounded-pill text-uppercase">Device Share</span>
                </div>
                <div class="pms-text-11px pms-text-slate-500 pms-group-hover-text-purple-800 pms-mt-0-5">Attach and share downloaded PDF via installed device apps</div>
              </div>
            </div>
            <i class="fa-solid fa-arrow-right pms-text-slate-300 pms-group-hover-text-purple-600 pms-transition-colors"></i>
          </button>

          <!-- Copy Bill Summary -->
          <button type="button" onclick="copyBillSummaryText()" class="w-100 pms-p-3 bg-white pms-hover-bg-slate-100 border pms-border-slate-200 rounded-3 pms-text-xs fw-bold pms-text-slate-700 d-flex align-items-center justify-content-center gap-2 pms-transition-colors pms-cursor-pointer">
            <i class="fa-regular fa-copy pms-text-indigo-600"></i>
            <span>Copy Bill Summary Text to Clipboard</span>
          </button>
        </div>

      </div>

      <!-- Modal Footer -->
      <div class="pms-px-5 pms-py-3-5 pms-bg-slate-100-80 border-top pms-border-slate-200 d-flex justify-content-between align-items-center gap-2 flex-wrap flex-shrink-0">
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <button type="button" onclick="reDownloadPdf()" class="pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-300 d-inline-flex align-items-center pms-gap-1-5 pms-cursor-pointer pms-transition">
            <i class="fa-solid fa-arrow-down pms-text-indigo-600"></i> Download PDF
          </button>
        </div>
        <button type="button" class="btn-ui-secondary pms-text-xs fw-bold px-3 pms-py-1-5" onclick="closeModal('share-guest-modal')">Close</button>
      </div>

    </div>
  </div>

  <!-- BILL PREVIEW MODAL (FOR VIEWING BILL BEFORE SHARING) -->
  <div class="modal-backdrop" id="share-bill-preview-modal" style="z-index: 100080 !important;">
    <div class="modal-window w-100 pms-max-w-4xl rounded-4 shadow-lg border pms-border-slate-200 overflow-hidden d-flex flex-column bg-white" style="height: 92vh; max-height: 94vh;">
      <div class="modal-top pms-bg-linear-to-r pms-from-slate-800 pms-via-indigo-900 pms-to-slate-900 text-white pms-px-5 pms-py-3-5 d-flex justify-content-between align-items-center flex-shrink-0">
        <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
          <div class="pms-w-8 pms-h-8 rounded-2 pms-bg-white-15 border pms-border-white-25 text-white d-flex align-items-center justify-content-center pms-text-sm flex-shrink-0">
            <i class="fa-solid fa-file-invoice"></i>
          </div>
          <div class="pms-min-w-0">
            <h3 class="pms-text-sm fw-bolder text-white lh-sm m-0">Bill Statement Preview</h3>
            <p class="pms-text-11px pms-text-slate-200 pms-mt-0-5 text-truncate" id="share-preview-subtitle">Review itemized charges before sharing</p>
          </div>
        </div>
        <button type="button" class="pms-w-8 pms-h-8 rounded-3 pms-bg-white-15 pms-hover-bg-white-25 border pms-border-white-25 text-white d-flex align-items-center justify-content-center pms-text-sm pms-transition-all pms-cursor-pointer" onclick="closeModal('share-bill-preview-modal')">&times;</button>
      </div>

      <div class="pms-flex-1 pms-bg-slate-200-80 pms-p-3 pms-sm-p-4 d-flex flex-column" style="min-height: 0;">
        <iframe id="share-bill-preview-iframe" class="w-100 pms-flex-1 bg-white rounded-3 shadow border pms-border-slate-300" style="width: 100%; height: 100%; min-height: 480px;" title="Guest Bill Preview"></iframe>
      </div>

      <div class="pms-px-5 pms-py-3 bg-white border-top pms-border-slate-200 d-flex justify-content-between align-items-center gap-2 flex-wrap flex-shrink-0">
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <button type="button" onclick="printSharePreviewBill()" class="pms-px-3-5 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-text-indigo-700 pms-bg-indigo-50 pms-hover-bg-indigo-100 border pms-border-indigo-200 d-inline-flex align-items-center pms-gap-1-5 pms-cursor-pointer pms-transition">
            <i class="fa-solid fa-print"></i> Print Bill
          </button>
          <button type="button" onclick="reDownloadPdf()" class="pms-px-3-5 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-text-emerald-700 pms-bg-emerald-50 pms-hover-bg-emerald-100 border pms-border-emerald-200 d-inline-flex align-items-center pms-gap-1-5 pms-cursor-pointer pms-transition">
            <i class="fa-solid fa-file-arrow-down"></i> Download PDF
          </button>
        </div>
        <button type="button" class="btn-ui-secondary pms-text-xs fw-bold px-3 pms-py-1-5" onclick="closeModal('share-bill-preview-modal')">Back to Share</button>
      </div>
    </div>
  </div>

  <!-- ROOM STATUS QUICK POPOVER (HOUSEKEEPING & OPERATIONAL & DIRECT ACTIONS) -->
  <div id="room-card-status-popover" class="position-fixed pms-z-999999 pms-w-84 bg-white border pms-border-slate-200-90 rounded-4 shadow-lg overflow-hidden d-none flex-column pms-transition-all pms-duration-150 pms-ring-1 pms-ring-black-5" style="display: none;" onclick="event.stopPropagation()">
    <!-- Header (Fixed Top) -->
    <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-via-indigo-700 pms-to-purple-700 text-white pms-px-3-5 pms-py-2-5 d-flex align-items-center justify-content-between shadow-sm flex-shrink-0">
      <div class="d-flex align-items-center gap-2 pms-min-w-0">
        <div class="pms-w-6-5 pms-h-6-5 rounded-2 pms-bg-white-20 d-flex align-items-center justify-content-center pms-text-xs shadow-sm flex-shrink-0">
          <i class="fa-solid fa-door-open pms-text-amber-300 pms-text-11px"></i>
        </div>
        <div class="d-flex align-items-center pms-gap-1-5 pms-min-w-0">
          <span class="pms-text-xs fw-bolder pms-tracking-wide text-white">Room <strong id="rsp-room-num" class="font-monospace pms-text-amber-300">--</strong></span>
          <span id="rsp-room-type" class="pms-text-9-5px fw-bold pms-text-indigo-100 pms-bg-white-15 pms-px-1-5 pms-py-0-2 rounded-pill text-truncate pms-max-w-100px">--</span>
        </div>
      </div>
      <div class="d-flex align-items-center pms-gap-1-5 flex-shrink-0">
        <span id="rsp-status-badge" class="pms-text-9px fw-bolder text-uppercase pms-tracking-wider px-2 pms-py-0-5 rounded-pill pms-bg-white-20 text-white shadow-sm">--</span>
        <button type="button" onclick="closeRoomStatusPopover(event)" class="pms-w-6 pms-h-6 rounded-2 pms-bg-white-15 pms-hover-bg-white-25 pms-active-scale-95 text-white d-flex align-items-center justify-content-center pms-text-sm pms-transition-all pms-cursor-pointer fw-bold lh-1">&times;</button>
      </div>
    </div>

    <!-- Scrollable Body (Smooth scrolling, never gets cut off) -->
    <div class="pms-p-3 pms-space-y-2-5 pms-bg-slate-50-60 overflow-y-auto pms-flex-1 pms-min-h-0 pms-text-xs">
      
      <!-- Occupied Guest Info Banner -->
      <div id="rsp-occupied-info" class="p-2 pms-bg-linear-to-br pms-from-indigo-50 pms-to-purple-50 border pms-border-indigo-200-80 rounded-3 shadow-sm pms-space-y-1 d-none">
        <div class="d-flex align-items-center justify-content-between gap-2">
          <div class="pms-text-11-5px fw-bolder pms-text-slate-900 text-truncate d-flex align-items-center pms-gap-1-5 pms-min-w-0">
            <i class="fa-solid fa-user pms-text-indigo-600 pms-text-9-5px flex-shrink-0"></i>
            <span id="rsp-guest-name" class="text-truncate">--</span>
          </div>
          <span class="pms-text-9px fw-bold pms-px-1-5 pms-py-0-2 rounded-1 pms-bg-indigo-600 text-white shadow-sm flex-shrink-0" id="rsp-nights-badge">1 Night</span>
        </div>
        <div class="d-flex align-items-center justify-content-between pms-text-9-5px pms-text-slate-500 pt-1 border-top pms-border-indigo-100-80">
          <span id="rsp-stay-dates" class="fw-medium pms-text-slate-600 d-flex align-items-center gap-1 text-truncate">
            <i class="fa-solid fa-plane-arrival pms-text-emerald-600 pms-text-8-5px"></i> --
          </span>
          <span id="rsp-balance-badge" class="fw-bolder font-monospace pms-text-rose-600 pms-bg-rose-50 pms-px-1-5 pms-py-0-2 rounded-1 border pms-border-rose-200 flex-shrink-0">Due: ₹ 0.00</span>
        </div>
      </div>

      <!-- Occupied Operations (visible if room is occupied) -->
      <!-- Occupied Guest Quick Operations -->
      <div id="rsp-occupied-actions" class="d-flex flex-column pms-gap-1-5 d-none">
        <div class="d-flex align-items-center justify-content-between pms-text-9-5px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-500 pms-px-0-5">
          <span class="pms-text-indigo-700 fw-bold">Room Operations</span>
          <span class="pms-text-8-5px pms-text-slate-400 fw-semibold pms-bg-slate-200-70 pms-px-1-5 pms-py-0-2 rounded-1">1-Click</span>
        </div>
        
        <div class="bs-grid pms-grid-cols-2 pms-gap-1-5">
          <!-- Check-Out -->
          <button type="button" class="w-100 pms-h-8 pms-px-2-5 rounded-2 border pms-border-rose-200 pms-bg-rose-50 pms-hover-bg-rose-100 pms-active-bg-rose-200 pms-text-rose-700 fw-bold pms-text-xs d-flex align-items-center justify-content-center pms-transition-all pms-cursor-pointer text-center" onclick="handlePopoverCheckout(event)" title="Check-Out this Room">
            Check-Out
          </button>

          <!-- Direct POS -->
          <button type="button" class="w-100 pms-h-8 pms-px-2-5 rounded-2 border pms-border-emerald-200 pms-bg-emerald-50 pms-hover-bg-emerald-100 pms-active-bg-emerald-200 pms-text-emerald-800 fw-bold pms-text-xs d-flex align-items-center justify-content-center pms-transition-all pms-cursor-pointer text-center" onclick="handlePopoverPOS(event)" title="Direct POS In-Room Dining">
            Direct POS
          </button>

          <!-- Folio Settlement -->
          <button type="button" class="w-100 pms-h-8 pms-px-2-5 rounded-2 border pms-border-purple-200 pms-bg-purple-50 pms-hover-bg-purple-100 pms-active-bg-purple-200 pms-text-purple-800 fw-bold pms-text-xs d-flex align-items-center justify-content-center pms-transition-all pms-cursor-pointer text-center" onclick="handlePopoverSettle(event)" title="Direct Folio Settlement">
            Settlement
          </button>

          <!-- Room Service -->
          <button type="button" class="w-100 pms-h-8 pms-px-2-5 rounded-2 border pms-border-blue-200 pms-bg-blue-50 pms-hover-bg-blue-100 pms-active-bg-blue-200 pms-text-blue-800 fw-bold pms-text-xs d-flex align-items-center justify-content-center pms-transition-all pms-cursor-pointer text-center" onclick="handlePopoverRoomService(event)" title="Room Service / Extra Amenities">
            Room Service
          </button>

          <!-- Quick Balance -->
          <button type="button" class="w-100 pms-h-8 pms-px-2-5 rounded-2 border pms-border-amber-200 pms-bg-amber-50 pms-hover-bg-amber-100 pms-active-bg-amber-200 pms-text-amber-800 fw-bold pms-text-xs d-flex align-items-center justify-content-center pms-transition-all pms-cursor-pointer text-center" onclick="handlePopoverQuickBalance(event)" title="View Quick Balance Breakdown">
            Quick Balance
          </button>

          <!-- Share (WhatsApp / Email) -->
          <button type="button" class="w-100 pms-h-8 pms-px-2-5 rounded-2 border pms-border-indigo-200 pms-bg-indigo-50 pms-hover-bg-indigo-100 pms-active-bg-indigo-200 pms-text-indigo-700 fw-bold pms-text-xs d-flex align-items-center justify-content-center pms-transition-all pms-cursor-pointer text-center" onclick="handlePopoverSharePdf(event)" title="Share Guest Details via WhatsApp / Email">
            Share
          </button>

          <!-- Guest Edit -->
          <button type="button" class="w-100 pms-h-8 pms-px-2-5 rounded-2 border pms-border-slate-200 pms-bg-slate-50 pms-hover-bg-slate-100 pms-active-bg-slate-200 pms-text-slate-700 fw-bold pms-text-xs d-flex align-items-center justify-content-center pms-transition-all pms-cursor-pointer text-center" onclick="handlePopoverViewDetails(event)" title="Edit Residing Guest Details">
            Guest Edit
          </button>

          <!-- Extend Stay -->
          <button type="button" class="w-100 pms-h-8 pms-px-2-5 rounded-2 border pms-border-teal-200 pms-bg-teal-50 pms-hover-bg-teal-100 pms-active-bg-teal-200 pms-text-teal-800 fw-bold pms-text-xs d-flex align-items-center justify-content-center pms-transition-all pms-cursor-pointer text-center" onclick="handlePopoverExtendStay(event)" title="Extend Stay / Change Departure Date">
            Extend Stay
          </button>
        </div>
      </div>

      <!-- Vacant Operations (visible if room is vacant/dirty/clean/blocked) -->
      <div id="rsp-vacant-actions" class="d-flex flex-column pms-gap-1-5 d-none">
        <button type="button" class="w-100 pms-h-8-5 pms-px-3 rounded-2 border pms-border-emerald-300 pms-bg-emerald-600 pms-hover-bg-emerald-700 text-white fw-bold pms-text-xs d-flex align-items-center justify-content-center shadow-sm pms-hover-shadow-sm pms-transition-all pms-active-scale-0-98 pms-cursor-pointer" onclick="handlePopoverNewCheckin(event)">
          New Check-In This Room
        </button>
      </div>

      <!-- Housekeeping & Operational Status Dropdowns -->
      <div class="border-top pms-border-slate-200 pt-2 pms-space-y-1-5">
        <div>
          <label class="d-block pms-text-9-5px fw-bold text-uppercase pms-tracking-wider pms-text-slate-500 pms-mb-0-5 d-flex align-items-center gap-1">
            <i class="fa-solid fa-broom pms-text-amber-500"></i> Housekeeping Status
          </label>
          <select id="rsp-hk-select" class="w-100 pms-h-8 px-2 pms-text-11px fw-bold rounded-2 border pms-border-slate-300 bg-white pms-text-slate-800 shadow-sm pms-focus-outline-none pms-focus-border-indigo-500 pms-cursor-pointer" onchange="onRspSelectChanged('hk')">
            <option value="">Select Housekeeping Status</option>
          </select>
        </div>

        <div>
          <label class="d-block pms-text-9-5px fw-bold text-uppercase pms-tracking-wider pms-text-slate-500 pms-mb-0-5 d-flex align-items-center gap-1">
            <i class="fa-solid fa-shield-halved pms-text-indigo-500"></i> Operational Status
          </label>
          <select id="rsp-op-select" class="w-100 pms-h-8 px-2 pms-text-11px fw-bold rounded-2 border pms-border-slate-300 bg-white pms-text-slate-800 shadow-sm pms-focus-outline-none pms-focus-border-indigo-500 pms-cursor-pointer" onchange="onRspSelectChanged('op')">
            <option value="">Select Operational Status</option>
          </select>
        </div>
      </div>

      <!-- Quick Shortcuts -->
      <div class="border-top pms-border-slate-200 pt-2 pms-space-y-1">
        <div class="pms-text-9-5px fw-bold text-uppercase pms-tracking-wider pms-text-slate-500 d-flex align-items-center gap-1">
          <i class="fa-solid fa-sparkles pms-text-amber-500"></i> Quick Housekeeping
        </div>
        <div class="bs-grid pms-grid-cols-4 gap-1">
          <button type="button" class="d-flex align-items-center justify-content-center gap-1 py-1 pms-text-9-5px fw-bolder rounded-2 border pms-border-emerald-300 pms-bg-emerald-50 pms-hover-bg-emerald-600 pms-hover-text-white pms-text-emerald-800 pms-transition-all pms-cursor-pointer shadow-sm" onclick="rspQuickSet('clean', event)" title="Mark Clean & Active">
            <i class="fa-solid fa-check pms-text-8-5px"></i> Clean
          </button>
          <button type="button" class="d-flex align-items-center justify-content-center gap-1 py-1 pms-text-9-5px fw-bolder rounded-2 border pms-border-amber-300 pms-bg-amber-50 pms-hover-bg-amber-600 pms-hover-text-white pms-text-amber-800 pms-transition-all pms-cursor-pointer shadow-sm" onclick="rspQuickSet('dirty', event)" title="Mark Dirty">
            <i class="fa-solid fa-broom pms-text-8-5px"></i> Dirty
          </button>
          <button type="button" class="d-flex align-items-center justify-content-center gap-1 py-1 pms-text-9-5px fw-bolder rounded-2 border pms-border-blue-300 pms-bg-blue-50 pms-hover-bg-blue-600 pms-hover-text-white pms-text-blue-800 pms-transition-all pms-cursor-pointer shadow-sm" onclick="rspQuickSet('maintenance', event)" title="Under Maintenance">
            <i class="fa-solid fa-wrench pms-text-8-5px"></i> Maint.
          </button>
          <button type="button" class="d-flex align-items-center justify-content-center gap-1 py-1 pms-text-9-5px fw-bolder rounded-2 border pms-border-rose-300 pms-bg-rose-50 pms-hover-bg-rose-600 pms-hover-text-white pms-text-rose-800 pms-transition-all pms-cursor-pointer shadow-sm" onclick="rspQuickSet('blocked', event)" title="Out of Order / Blocked">
            <i class="fa-solid fa-ban pms-text-8-5px"></i> Block
          </button>
        </div>
      </div>
    </div>

    <!-- Footer (Fixed Bottom) -->
    <div class="pms-px-3 pms-py-1-5 pms-bg-slate-100 border-top pms-border-slate-200 d-flex align-items-center justify-content-between pms-text-9-5px pms-text-slate-500 fw-semibold flex-shrink-0">
      <span class="d-flex align-items-center gap-1"><i class="fa-solid fa-clock-rotate-left pms-text-slate-400"></i> Updates status history</span>
      <span class="d-none align-items-center pms-gap-1-5 pms-text-indigo-600 fw-bold" id="rsp-spinner">
        <i class="fa-solid fa-spinner fa-spin"></i> Saving...
      </span>
    </div>
  </div>

  <!-- NEW RESERVATION MODAL -->
  <!-- NEW RESERVATION MODAL (Skipped on dedicated Arrival / Check-In pages) -->
  @if(!request()->routeIs("frontoffice.arrivals.create", "frontoffice.checkin.create"))
  <div class="modal-backdrop" id="reserve-modal">
    <div class="modal-window w-100 pms-max-w-6xl pms-max-h-94vh d-flex flex-column rounded-4 shadow-lg border pms-border-slate-100 overflow-hidden">
      <div class="modal-top pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-4 py-3 d-flex justify-content-between align-items-center flex-shrink-0">
        <div class="d-flex align-items-center pms-gap-3">
          <div class="pms-w-8 pms-h-8 rounded-2 pms-bg-white-20 d-flex align-items-center justify-content-center pms-text-sm shadow-sm">
            <i class="fa-solid fa-calendar-plus pms-text-amber-300"></i>
          </div>
          <div>
            <h3 id="reserve-modal-title" class="m-0 pms-text-sm fw-bolder pms-tracking-wide text-white">Guest Check-In</h3>
            <div id="reserve-modal-subtitle" class="pms-text-11px pms-text-indigo-100 fw-medium">Hotel Sagar Sonnet • Immediate Check-In (Status: <strong>Checked In</strong>)</div>
          </div>
        </div>
        <button type="button" class="modal-close" onclick="closeModal('reserve-modal')">&times;</button>
      </div>
      <div class="modal-content-area pms-flex-1 overflow-y-auto pms-p-5 pms-sm-p-6 pms-bg-slate-50">
        @include('frontoffice.includes.reservation-form-body')
      </div>
    </div>
  </div>
  @endif

  <!-- Regular Guest Previous Stay History Popup Modal -->
  <style>
    #pms-regular-history-modal {
      position: fixed !important;
      inset: 0 !important;
      z-index: 200000 !important;
      display: none;
      align-items: center !important;
      justify-content: center !important;
      padding: 16px !important;
      background: rgba(15, 23, 42, 0.65) !important;
      backdrop-filter: blur(4px) !important;
      -webkit-backdrop-filter: blur(4px) !important;
    }
    #pms-regular-history-modal.is-open {
      display: flex !important;
    }
    #pms-regular-history-modal .reg-hist-dialog {
      background: #ffffff;
      border-radius: 16px;
      border: 1px solid #e2e8f0;
      box-shadow: 0 25px 60px -12px rgba(15, 23, 42, 0.4);
      width: 100%;
      max-width: 920px;
      max-height: 86vh;
      display: flex;
      flex-direction: column;
      overflow: hidden;
      position: relative;
      z-index: 200001;
    }
    #pms-regular-history-modal .reg-hist-header {
      padding: 14px 20px;
      background: linear-gradient(135deg, #4f46e5 0%, #6d28d9 100%);
      color: #ffffff;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-shrink: 0;
    }
    #pms-regular-history-modal .reg-hist-close-x {
      width: 32px;
      height: 32px;
      border-radius: 9999px;
      background: rgba(255, 255, 255, 0.18);
      color: #ffffff;
      border: 0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      flex-shrink: 0;
      transition: background 0.15s ease;
    }
    #pms-regular-history-modal .reg-hist-close-x:hover {
      background: rgba(255, 255, 255, 0.3);
    }
    #pms-regular-history-modal .reg-hist-stats {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 10px;
      padding: 12px 20px;
      background: #f8fafc;
      border-bottom: 1px solid #e2e8f0;
      flex-shrink: 0;
    }
    @media (max-width: 640px) {
      #pms-regular-history-modal .reg-hist-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }
    #pms-regular-history-modal .reg-hist-stat-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 8px 12px;
    }
    #pms-regular-history-modal .reg-hist-body {
      padding: 16px 20px;
      overflow-y: auto;
      flex: 1 1 auto;
    }
    #pms-regular-history-modal .reg-hist-table-wrap {
      overflow-x: auto;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      background: #ffffff;
    }
    #pms-regular-history-modal table.reg-hist-table {
      width: 100%;
      min-width: 700px;
      border-collapse: collapse;
      text-align: left;
    }
    #pms-regular-history-modal table.reg-hist-table thead th {
      background: #f1f5f9;
      border-bottom: 1px solid #e2e8f0;
      padding: 10px 12px;
      font-size: 10px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #475569;
      white-space: nowrap;
    }
    #pms-regular-history-modal table.reg-hist-table tbody td {
      padding: 10px 12px;
      font-size: 12px;
      border-bottom: 1px solid #f1f5f9;
      vertical-align: top;
    }
    #pms-regular-history-modal .reg-hist-footer {
      padding: 12px 20px;
      background: #f8fafc;
      border-top: 1px solid #e2e8f0;
      display: flex;
      align-items: center;
      justify-content: flex-end;
      flex-shrink: 0;
    }
  </style>
  <div id="pms-regular-history-modal" onclick="if (event.target === this) closeRegularGuestHistoryPopup();">
    <div class="reg-hist-dialog" onclick="event.stopPropagation()">
      <div class="reg-hist-header">
        <div style="display:flex; align-items:center; gap:10px; min-width:0;">
          <div style="width:36px; height:36px; border-radius:10px; background:rgba(255,255,255,0.16); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
            <i class="fa-solid fa-clock-rotate-left" style="font-size:15px;"></i>
          </div>
          <div style="min-width:0;">
            <h3 id="reg-hist-modal-title" style="margin:0; font-size:14px; font-weight:800; color:#ffffff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">Previous Stay History</h3>
            <p id="reg-hist-modal-subtitle" style="margin:2px 0 0; font-size:11px; color:#e0e7ff; font-weight:500; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">Past check-ins, room rates &amp; stay duration</p>
          </div>
        </div>
        <button type="button" onclick="closeRegularGuestHistoryPopup()" class="reg-hist-close-x" title="Close">
          <i class="fa-solid fa-xmark" style="font-size:14px;"></i>
        </button>
      </div>

      <div id="reg-hist-summary-strip" class="reg-hist-stats">
        <div class="reg-hist-stat-card">
          <div style="font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:0.05em; color:#94a3b8;">Total Visits</div>
          <div id="reg-hist-stat-visits" style="font-size:15px; font-weight:900; color:#0f172a; margin-top:2px;">0</div>
        </div>
        <div class="reg-hist-stat-card">
          <div style="font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:0.05em; color:#94a3b8;">Total Nights</div>
          <div id="reg-hist-stat-nights" style="font-size:15px; font-weight:900; color:#4338ca; margin-top:2px;">0 Nights</div>
        </div>
        <div class="reg-hist-stat-card">
          <div style="font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:0.05em; color:#94a3b8;">Last Room Rate</div>
          <div id="reg-hist-stat-lastrate" style="font-size:15px; font-weight:900; color:#047857; margin-top:2px;">₹ 0</div>
        </div>
        <div class="reg-hist-stat-card">
          <div style="font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:0.05em; color:#94a3b8;">Last Visit Date</div>
          <div id="reg-hist-stat-lastdate" style="font-size:13px; font-weight:800; color:#1e293b; margin-top:4px;">-</div>
        </div>
      </div>

      <div class="reg-hist-body">
        <div id="reg-hist-loading" class="d-none" style="padding:36px 0; text-align:center; font-size:12px; font-weight:700; color:#64748b;">
          <i class="fa-solid fa-spinner fa-spin" style="color:#4f46e5; margin-right:6px;"></i> Loading previous stay records...
        </div>
        <div id="reg-hist-empty" class="d-none" style="padding:36px 0; text-align:center; font-size:12px; font-weight:700; color:#64748b;">
          No previous stays found for this guest.
        </div>
        <div id="reg-hist-table-wrap" class="reg-hist-table-wrap">
          <table class="reg-hist-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Check-In</th>
                <th>Check-Out</th>
                <th style="text-align:center;">Nights</th>
                <th>Room &amp; Plan</th>
                <th style="text-align:right;">Rate / Night</th>
                <th style="text-align:right;">Bill Total</th>
                <th style="text-align:center;">Status</th>
                <th style="text-align:center;">Pick Up</th>
              </tr>
            </thead>
            <tbody id="reg-hist-tbody"></tbody>
          </table>
        </div>
      </div>

      <div class="reg-hist-footer">
        <button type="button" onclick="closeRegularGuestHistoryPopup()" style="padding:8px 18px; border-radius:10px; background:#0f172a; color:#ffffff; border:0; font-size:12px; font-weight:700; cursor:pointer;">
          Close
        </button>
      </div>
    </div>
  </div>

  <div id="print-area" class="d-none"></div>

  <!-- SweetAlert2 and Scripts -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
  <script>
    const PmsAlert = {
      toast: function(title, icon = 'success') {
        Swal.fire({
          toast: true,
          position: 'top-end',
          icon: icon,
          title: title,
          showConfirmButton: false,
          timer: 3000,
          timerProgressBar: true
        });
      }
    };

    window.pmsTitles = @json(\App\Models\Title::where('status', 'Active')->select('id', 'name')->get());
    window.pmsNationalities = @json(\App\Models\Nationality::where('status', 'Active')->select('id', 'name')->get());
    window.pmsIdCardTypes = @json(\App\Models\IdCardType::where('status', 'Active')->select('id', 'name')->get());
    window.pmsAddGuestRoute = "{{ route('frontoffice.room.add-guest') }}";
    window.pmsGuestHistoryRoute = "{{ route('frontoffice.guest.history', ['id' => '__ID__']) }}";
  </script>

  @include('frontoffice.includes.bill-print-template')
  @include('frontoffice.includes.script')
  @stack('scripts')

</body>
</html>
