<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">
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
<body class="min-h-full flex flex-col font-sans text-slate-800 bg-slate-100 antialiased overflow-x-hidden">

  <!-- Top System Header Bar -->
  <header class="h-13 bg-white/95 backdrop-blur-md border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between shadow-2xs sticky top-0 z-40 transition-colors shrink-0 pms-app-header">
    <div class="flex items-center gap-3 pms-header-brand">
      <div class="w-8 h-8 rounded-lg bg-linear-to-br from-indigo-600 to-indigo-700 text-white flex items-center justify-center shadow-xs">
        <i class="fa-solid fa-hotel text-sm text-amber-300 gold-star"></i>
      </div>
      <div class="flex items-center gap-2">
        <span class="font-black text-sm tracking-wider text-slate-900">HOTEL SAGAR SONNET</span>
        <span class="bg-amber-400 text-slate-950 text-[10px] px-1.5 py-0.5 rounded font-black tracking-wider uppercase shadow-2xs">PMS 2026</span>
      </div>
    </div>
    
    <div class="hidden md:flex items-center gap-5 text-xs font-semibold text-slate-600 pms-header-center">
      <span class="inline-flex items-center gap-1.5">
        <i class="fa-regular fa-calendar-days text-indigo-500"></i>
        {{ (isset($selectedDate) && $selectedDate !== 'all') ? \Carbon\Carbon::parse($selectedDate)->format('l, d M Y') : date('l, d M Y') }}
        @if(isset($isToday) && $isToday)
          <span class="text-emerald-600 font-extrabold text-[10px] uppercase ml-1 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">(Today)</span>
        @endif
      </span>
      <span class="text-slate-300">|</span>
      <span class="inline-flex items-center gap-1.5">
        <i class="fa-solid {{ $shiftIcon ?? 'fa-sun' }} text-amber-500"></i>
        {{ $currentShift ?? 'Morning Shift (07:00 - 15:00)' }}
      </span>
      <span class="text-slate-300">|</span>
      <span class="inline-flex items-center gap-1.5">
        <i class="fa-solid fa-location-dot text-cyan-500"></i>
        Main Luxury Wing
      </span>
    </div>

    <div class="flex items-center gap-3 pms-header-right">
      @php
        $authUser = Auth::user();
        $isSuperAdmin = $authUser && $authUser->isAdmin();
        $roleLabel = $isSuperAdmin ? 'Administrator' : ($authUser ? (!empty($authUser->assigned_sections) ? implode(', ', array_map('ucwords', $authUser->assigned_sections)) : 'Staff') : 'Front Desk');
      @endphp
      <div class="inline-flex items-center gap-2 bg-slate-100/90 border border-slate-200 px-3 py-1 rounded-full text-xs font-bold text-slate-700 pms-user-tag" title="Logged in as {{ $authUser->name ?? 'Guest' }}">
        <i class="fa-solid fa-user-tie text-indigo-600"></i>
        <span class="hidden sm:inline">{{ $authUser ? $authUser->name : 'Debashis Roy' }} <span class="text-slate-400 font-medium text-[11px]">({{ $roleLabel }})</span></span>
      </div>
      <a href="{{ route('admin.logout') }}" class="inline-flex items-center gap-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-2.5 py-1 rounded-lg text-xs font-bold transition-all hover:scale-102 btn-pms-logout" title="Sign out of PMS">
        <i class="fa-solid fa-power-off"></i>
        <span class="hidden sm:inline">Logout</span>
      </a>
    </div>
  </header>

  <!-- Top Module Navigation Tabs Ribbon -->
  <nav class="bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center gap-1.5 overflow-x-auto scrollbar-none py-1.5 shadow-2xs shrink-0 pms-tabs-ribbon">
    @php
      $tabBase = "inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all whitespace-nowrap pms-tab-link";
      $tabActive = "bg-indigo-50 text-indigo-700 shadow-2xs border border-indigo-200/80 active";
      $tabInactive = "text-slate-600 hover:text-slate-900 hover:bg-slate-100/70 border border-transparent";
      
      $canFrontOffice = $isSuperAdmin || ($authUser && $authUser->hasSection('frontoffice'));
      $canPos = $isSuperAdmin || ($authUser && ($authUser->hasSection('pos') || $authUser->hasSection('stores')));
      $canAccounts = $isSuperAdmin || ($authUser && $authUser->hasSection('accounts'));
      $canNightAudit = $isSuperAdmin || ($authUser && ($authUser->hasSection('frontoffice') || $authUser->hasSection('accounts')));
      $canLogs = $isSuperAdmin || ($authUser && $authUser->hasSection('logs'));
      $canAdmin = $isSuperAdmin;
    @endphp

    @if($canFrontOffice)
      <a href="{{ route('frontoffice.dashboard') }}" class="{{ $tabBase }} {{ (((request()->routeIs('frontoffice.*') && !request()->routeIs('frontoffice.nightaudit*')) || (request()->is('front-office*') && !request()->is('front-office/night-audit*'))) || request()->routeIs('banquet*')) ? $tabActive : $tabInactive }}">
        <i class="fa-solid fa-desktop text-indigo-600 tab-ico"></i> Front Office
      </a>
    @endif

    @if($canPos)
      <a href="{{ route('pos.index') }}" class="{{ $tabBase }} {{ (request()->routeIs('pos.*') || request()->routeIs('stores.*')) ? $tabActive : $tabInactive }}">
        <i class="fa-solid fa-utensils text-emerald-600 tab-ico"></i> POS Sales
      </a>
    @endif

    @if($canAccounts)
      <a href="{{ route('accounts.index') }}" class="{{ $tabBase }} {{ request()->routeIs('accounts.*') ? $tabActive : $tabInactive }}">
        <i class="fa-solid fa-file-invoice-dollar text-purple-600 tab-ico"></i> Accounts
      </a>
    @endif

    @if($canNightAudit)
      <a href="{{ route('frontoffice.nightaudit') }}" class="{{ $tabBase }} {{ (request()->routeIs('frontoffice.nightaudit*') || request()->is('front-office/night-audit*') || request()->routeIs('admin.nightaudit*')) ? $tabActive : $tabInactive }}">
        <i class="fa-solid fa-moon text-purple-600 tab-ico"></i> Night Audit
      </a>
    @endif

    @if($canLogs)
      <a href="{{ route('logs.index') }}" class="{{ $tabBase }} {{ (request()->routeIs('logs.*') || request()->is('staff-logs*')) ? $tabActive : $tabInactive }}">
        <i class="fa-solid fa-clipboard-list text-sky-600 tab-ico"></i> Logs
      </a>
    @endif

    @if($canAdmin)
      <a href="{{ route('admin.dashboard') }}" class="{{ $tabBase }} {{ (request()->routeIs('admin.*') && !request()->routeIs('admin.nightaudit*') && !request()->routeIs('admin.logs*')) ? $tabActive : $tabInactive }}">
        <i class="fa-solid fa-user-gear text-slate-500 tab-ico"></i> Administrator
      </a>
    @endif
  </nav>

  <!-- Subheader Component -->
  @if(!request()->routeIs('accounts.*') && !request()->is('accounts*') && !request()->routeIs('frontoffice.nightaudit*') && !request()->is('front-office/night-audit*') && !request()->routeIs('logs.*') && !request()->is('staff-logs*'))
    @include('frontoffice.includes.subheader')
  @endif

  <!-- Main Content Viewport -->
  <div class="flex-1 flex flex-col min-w-0">
    @yield('content')
  </div>

  <!-- ROOM ACTION MODAL -->
  <div class="modal-backdrop" id="room-modal">
    <div class="modal-window w-full max-w-3xl rounded-2xl shadow-2xl border border-slate-100 overflow-hidden flex flex-col max-h-[90vh]">
      <div class="modal-top bg-linear-to-r from-indigo-600 to-indigo-700 text-white px-5 py-3.5 flex justify-between items-center shrink-0">
        <div id="m-title" class="m-0 text-sm font-extrabold flex items-center gap-2 text-white flex-1 min-w-0">
          <i class="fa-solid fa-door-open"></i> Room Details
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <button type="button" id="btn-room-modal-share" class="hidden items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-white/20 hover:bg-white/30 border border-white/30 rounded-lg shadow-2xs transition-all cursor-pointer" onclick="handleShareOccupiedRoomDetails()" title="Share Guest Details via WhatsApp / Email">
            <i class="fa-solid fa-share-nodes text-[11px]"></i>
            <span>Share</span>
          </button>
          <button type="button" class="modal-close" onclick="closeModal('room-modal')">&times;</button>
        </div>
      </div>
      <div class="modal-content-area p-5 bg-slate-50 flex-1 overflow-y-auto" id="m-body"></div>
      <div class="modal-bot px-5 py-3 bg-white border-t border-slate-200 flex justify-end gap-2 shrink-0" id="m-footer">
        <button type="button" class="btn-ui-secondary" onclick="closeModal('room-modal')">Close</button>
      </div>
    </div>
  </div>

  <!-- GUEST SHARE & FOLIO MODAL -->
  <div class="modal-backdrop" id="share-guest-modal" style="z-index: 100050 !important;">
    <div class="modal-window w-full max-w-lg rounded-2xl shadow-2xl border border-slate-100 overflow-hidden flex flex-col bg-white animate-in fade-in zoom-in-95 duration-150">
      
      <!-- Modal Header -->
      <div class="modal-top bg-linear-to-r from-emerald-600 via-teal-600 to-indigo-600 text-white px-5 py-4 flex justify-between items-center shrink-0">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-10 h-10 rounded-xl bg-white/20 border border-white/30 text-white flex items-center justify-center text-lg shrink-0 shadow-xs">
            <i class="fa-solid fa-share-nodes"></i>
          </div>
          <div class="min-w-0">
            <h3 class="text-sm font-black text-white leading-tight">Share Guest Folio &amp; Bill</h3>
            <p class="text-[11px] text-emerald-100/90 mt-0.5 truncate">Choose WhatsApp or Email to share stay &amp; bill details</p>
          </div>
        </div>
        <button type="button" class="w-8 h-8 rounded-xl bg-white/20 hover:bg-white/30 border border-white/30 text-white flex items-center justify-center text-sm transition-all cursor-pointer" onclick="closeModal('share-guest-modal')">&times;</button>
      </div>

      <!-- Modal Body -->
      <div class="p-5 space-y-4 bg-slate-50/70 max-h-[80vh] overflow-y-auto">

        <!-- Share Ready Banner -->
        <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center gap-3">
          <div class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0 text-sm shadow-2xs">
            <i class="fa-solid fa-paper-plane"></i>
          </div>
          <div class="min-w-0 flex-1">
            <div class="text-xs font-black text-emerald-950 flex items-center gap-1.5">
              <span>Ready to Share Statement</span>
              <span class="text-[9.5px] font-bold text-emerald-700 bg-emerald-100 px-1.5 py-0.2 rounded font-mono truncate max-w-[170px]" id="share-modal-pdf-filename">Folio.pdf</span>
            </div>
            <p class="text-[11px] text-emerald-800 mt-0.5">Send stay &amp; billing details directly via WhatsApp or Email, or download PDF below.</p>
          </div>
        </div>

        <!-- Guest & Room Summary Card -->
        <div class="p-3.5 bg-white border border-slate-200 rounded-xl shadow-2xs space-y-2.5">
          <div class="flex items-center justify-between border-b border-slate-100 pb-2">
            <div class="flex items-center gap-2">
              <span class="text-xs font-black text-slate-800" id="share-modal-guest-name">Mr. Guest</span>
              <span class="text-[9.5px] font-bold px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200" id="share-modal-room-badge">Room 105</span>
            </div>
            <span class="text-xs font-black font-mono" id="share-modal-balance-badge">Due: ₹ 0.00</span>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs text-slate-600">
            <div>
              <label class="text-[10px] uppercase font-bold text-slate-500 block mb-1">WhatsApp / Mobile Number</label>
              <input type="text" id="share-modal-phone-input" class="w-full h-8.5 px-2.5 text-xs rounded-lg border border-slate-200 bg-slate-50 text-slate-800 font-mono font-bold focus:bg-white focus:outline-none focus:border-emerald-500" placeholder="+91 Phone number">
            </div>
            <div>
              <label class="text-[10px] uppercase font-bold text-slate-500 block mb-1">Email Address</label>
              <input type="email" id="share-modal-email-input" class="w-full h-8.5 px-2.5 text-xs rounded-lg border border-slate-200 bg-slate-50 text-slate-800 font-bold focus:bg-white focus:outline-none focus:border-indigo-500" placeholder="guest@example.com">
            </div>
          </div>
        </div>

        <!-- Share Options Grid -->
        <div class="space-y-2.5">
          <div class="text-[11px] font-black uppercase tracking-wider text-slate-500">Direct Share Channels</div>

          <!-- WhatsApp Option -->
          <button type="button" onclick="executeWhatsAppShare()" class="w-full p-3.5 bg-white hover:bg-emerald-50/70 border-2 border-emerald-300 hover:border-emerald-500 rounded-xl shadow-xs flex items-center justify-between transition-all group cursor-pointer text-left">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl bg-emerald-500 text-white flex items-center justify-center text-xl shrink-0 shadow-xs group-hover:scale-105 transition-transform">
                <i class="fa-brands fa-whatsapp"></i>
              </div>
              <div>
                <div class="text-xs font-black text-slate-900 group-hover:text-emerald-900 flex items-center gap-1.5">
                  <span>Share on WhatsApp</span>
                  <span class="text-[9px] font-extrabold text-emerald-700 bg-emerald-100 px-1.5 py-0.5 rounded-full uppercase">Instant</span>
                </div>
                <div class="text-[11px] text-slate-500 group-hover:text-emerald-800 mt-0.5">Opens WhatsApp with pre-filled guest folio &amp; bill breakdown</div>
              </div>
            </div>
            <i class="fa-solid fa-arrow-right text-slate-300 group-hover:text-emerald-600 transition-colors"></i>
          </button>

          <!-- Email Option -->
          <button type="button" onclick="executeEmailShare()" class="w-full p-3.5 bg-white hover:bg-indigo-50/70 border-2 border-indigo-200 hover:border-indigo-400 rounded-xl shadow-xs flex items-center justify-between transition-all group cursor-pointer text-left">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-lg shrink-0 shadow-xs group-hover:scale-105 transition-transform">
                <i class="fa-solid fa-envelope"></i>
              </div>
              <div>
                <div class="text-xs font-black text-slate-900 group-hover:text-indigo-950 flex items-center gap-1.5">
                  <span>Send via Email</span>
                  <span class="text-[9px] font-extrabold text-indigo-700 bg-indigo-100 px-1.5 py-0.5 rounded-full uppercase">Email Client</span>
                </div>
                <div class="text-[11px] text-slate-500 group-hover:text-indigo-800 mt-0.5">Opens email draft pre-filled with guest email &amp; statement</div>
              </div>
            </div>
            <i class="fa-solid fa-arrow-right text-slate-300 group-hover:text-indigo-600 transition-colors"></i>
          </button>

          <!-- Native System Share (if supported) -->
          <button type="button" id="share-modal-native-btn" onclick="executeNativeShare()" class="w-full p-3.5 bg-white hover:bg-purple-50/70 border-2 border-purple-200 hover:border-purple-400 rounded-xl shadow-xs flex items-center justify-between transition-all group cursor-pointer text-left hidden">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl bg-purple-600 text-white flex items-center justify-center text-lg shrink-0 shadow-xs group-hover:scale-105 transition-transform">
                <i class="fa-solid fa-paper-plane"></i>
              </div>
              <div>
                <div class="text-xs font-black text-slate-900 group-hover:text-purple-950 flex items-center gap-1.5">
                  <span>Share PDF File Directly</span>
                  <span class="text-[9px] font-extrabold text-purple-700 bg-purple-100 px-1.5 py-0.5 rounded-full uppercase">Device Share</span>
                </div>
                <div class="text-[11px] text-slate-500 group-hover:text-purple-800 mt-0.5">Attach and share downloaded PDF via installed device apps</div>
              </div>
            </div>
            <i class="fa-solid fa-arrow-right text-slate-300 group-hover:text-purple-600 transition-colors"></i>
          </button>

          <!-- Copy Bill Summary -->
          <button type="button" onclick="copyBillSummaryText()" class="w-full p-3 bg-white hover:bg-slate-100 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 flex items-center justify-center gap-2 transition-colors cursor-pointer">
            <i class="fa-regular fa-copy text-indigo-600"></i>
            <span>Copy Bill Summary Text to Clipboard</span>
          </button>
        </div>

      </div>

      <!-- Modal Footer -->
      <div class="px-5 py-3.5 bg-slate-100/80 border-t border-slate-200 flex justify-between items-center gap-2 flex-wrap shrink-0">
        <div class="flex items-center gap-2 flex-wrap">
          <button type="button" onclick="reDownloadPdf()" class="px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-300 inline-flex items-center gap-1.5 cursor-pointer transition">
            <i class="fa-solid fa-arrow-down text-indigo-600"></i> Download PDF
          </button>
        </div>
        <button type="button" class="btn-ui-secondary text-xs font-bold px-4 py-1.5" onclick="closeModal('share-guest-modal')">Close</button>
      </div>

    </div>
  </div>

  <!-- BILL PREVIEW MODAL (FOR VIEWING BILL BEFORE SHARING) -->
  <div class="modal-backdrop" id="share-bill-preview-modal" style="z-index: 100080 !important;">
    <div class="modal-window w-full max-w-4xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col bg-white" style="height: 92vh; max-height: 94vh;">
      <div class="modal-top bg-linear-to-r from-slate-800 via-indigo-900 to-slate-900 text-white px-5 py-3.5 flex justify-between items-center shrink-0">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="w-8 h-8 rounded-lg bg-white/15 border border-white/25 text-white flex items-center justify-center text-sm shrink-0">
            <i class="fa-solid fa-file-invoice"></i>
          </div>
          <div class="min-w-0">
            <h3 class="text-sm font-black text-white leading-tight m-0">Bill Statement Preview</h3>
            <p class="text-[11px] text-slate-200 mt-0.5 truncate" id="share-preview-subtitle">Review itemized charges before sharing</p>
          </div>
        </div>
        <button type="button" class="w-8 h-8 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white flex items-center justify-center text-sm transition-all cursor-pointer" onclick="closeModal('share-bill-preview-modal')">&times;</button>
      </div>

      <div class="flex-1 bg-slate-200/80 p-3 sm:p-4 flex flex-col" style="min-height: 0;">
        <iframe id="share-bill-preview-iframe" class="w-full flex-1 bg-white rounded-xl shadow-md border border-slate-300" style="width: 100%; height: 100%; min-height: 480px;" title="Guest Bill Preview"></iframe>
      </div>

      <div class="px-5 py-3 bg-white border-t border-slate-200 flex justify-between items-center gap-2 flex-wrap shrink-0">
        <div class="flex items-center gap-2 flex-wrap">
          <button type="button" onclick="printSharePreviewBill()" class="px-3.5 py-1.5 rounded-lg text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 inline-flex items-center gap-1.5 cursor-pointer transition">
            <i class="fa-solid fa-print"></i> Print Bill
          </button>
          <button type="button" onclick="reDownloadPdf()" class="px-3.5 py-1.5 rounded-lg text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 inline-flex items-center gap-1.5 cursor-pointer transition">
            <i class="fa-solid fa-file-arrow-down"></i> Download PDF
          </button>
        </div>
        <button type="button" class="btn-ui-secondary text-xs font-bold px-4 py-1.5" onclick="closeModal('share-bill-preview-modal')">Back to Share</button>
      </div>
    </div>
  </div>

  <!-- ROOM STATUS QUICK POPOVER (HOUSEKEEPING & OPERATIONAL & DIRECT ACTIONS) -->
  <div id="room-card-status-popover" class="fixed z-[999999] w-84 bg-white border border-slate-200/90 rounded-2xl shadow-2xl overflow-hidden hidden flex-col transition-all duration-150 ring-1 ring-black/5" style="display: none;" onclick="event.stopPropagation()">
    <!-- Header (Fixed Top) -->
    <div class="bg-linear-to-r from-indigo-600 via-indigo-700 to-purple-700 text-white px-3.5 py-2.5 flex items-center justify-between shadow-xs shrink-0">
      <div class="flex items-center gap-2 min-w-0">
        <div class="w-6.5 h-6.5 rounded-lg bg-white/20 flex items-center justify-center text-xs shadow-2xs shrink-0">
          <i class="fa-solid fa-door-open text-amber-300 text-[11px]"></i>
        </div>
        <div class="flex items-center gap-1.5 min-w-0">
          <span class="text-xs font-black tracking-wide text-white">Room <strong id="rsp-room-num" class="font-mono text-amber-300">--</strong></span>
          <span id="rsp-room-type" class="text-[9.5px] font-bold text-indigo-100 bg-white/15 px-1.5 py-0.2 rounded-full truncate max-w-[100px]">--</span>
        </div>
      </div>
      <div class="flex items-center gap-1.5 shrink-0">
        <span id="rsp-status-badge" class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-white/20 text-white shadow-2xs">--</span>
        <button type="button" onclick="closeRoomStatusPopover(event)" class="w-6 h-6 rounded-lg bg-white/15 hover:bg-white/25 active:scale-95 text-white flex items-center justify-center text-sm transition-all cursor-pointer font-bold leading-none">&times;</button>
      </div>
    </div>

    <!-- Scrollable Body (Smooth scrolling, never gets cut off) -->
    <div class="p-3 space-y-2.5 bg-slate-50/60 overflow-y-auto flex-1 min-h-0 text-xs">
      
      <!-- Occupied Guest Info Banner -->
      <div id="rsp-occupied-info" class="p-2 bg-linear-to-br from-indigo-50 to-purple-50 border border-indigo-200/80 rounded-xl shadow-2xs space-y-1 hidden">
        <div class="flex items-center justify-between gap-2">
          <div class="text-[11.5px] font-black text-slate-900 truncate flex items-center gap-1.5 min-w-0">
            <i class="fa-solid fa-user text-indigo-600 text-[9.5px] shrink-0"></i>
            <span id="rsp-guest-name" class="truncate">--</span>
          </div>
          <span class="text-[9px] font-extrabold px-1.5 py-0.2 rounded-md bg-indigo-600 text-white shadow-2xs shrink-0" id="rsp-nights-badge">1 Night</span>
        </div>
        <div class="flex items-center justify-between text-[9.5px] text-slate-500 pt-1 border-t border-indigo-100/80">
          <span id="rsp-stay-dates" class="font-medium text-slate-600 flex items-center gap-1 truncate">
            <i class="fa-solid fa-plane-arrival text-emerald-600 text-[8.5px]"></i> --
          </span>
          <span id="rsp-balance-badge" class="font-black font-mono text-rose-600 bg-rose-50 px-1.5 py-0.2 rounded border border-rose-200 shrink-0">Due: ₹ 0.00</span>
        </div>
      </div>

      <!-- Occupied Operations (visible if room is occupied) -->
      <!-- Occupied Guest Quick Operations -->
      <div id="rsp-occupied-actions" class="flex flex-col gap-1.5 hidden">
        <div class="flex items-center justify-between text-[9.5px] font-black uppercase tracking-wider text-slate-500 px-0.5">
          <span class="text-indigo-700 font-extrabold">Room Operations</span>
          <span class="text-[8.5px] text-slate-400 font-semibold bg-slate-200/70 px-1.5 py-0.2 rounded">1-Click</span>
        </div>
        
        <div class="grid grid-cols-2 gap-1.5">
          <!-- Check-Out -->
          <button type="button" class="w-full h-8 px-2.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 active:bg-rose-200 text-rose-700 font-bold text-xs flex items-center justify-center transition-all cursor-pointer text-center" onclick="handlePopoverCheckout(event)" title="Check-Out this Room">
            Check-Out
          </button>

          <!-- Direct POS -->
          <button type="button" class="w-full h-8 px-2.5 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 active:bg-emerald-200 text-emerald-800 font-bold text-xs flex items-center justify-center transition-all cursor-pointer text-center" onclick="handlePopoverPOS(event)" title="Direct POS In-Room Dining">
            Direct POS
          </button>

          <!-- Folio Settlement -->
          <button type="button" class="w-full h-8 px-2.5 rounded-lg border border-purple-200 bg-purple-50 hover:bg-purple-100 active:bg-purple-200 text-purple-800 font-bold text-xs flex items-center justify-center transition-all cursor-pointer text-center" onclick="handlePopoverSettle(event)" title="Direct Folio Settlement">
            Settlement
          </button>

          <!-- Room Service -->
          <button type="button" class="w-full h-8 px-2.5 rounded-lg border border-blue-200 bg-blue-50 hover:bg-blue-100 active:bg-blue-200 text-blue-800 font-bold text-xs flex items-center justify-center transition-all cursor-pointer text-center" onclick="handlePopoverRoomService(event)" title="Room Service / Extra Amenities">
            Room Service
          </button>

          <!-- Quick Balance -->
          <button type="button" class="w-full h-8 px-2.5 rounded-lg border border-amber-200 bg-amber-50 hover:bg-amber-100 active:bg-amber-200 text-amber-800 font-bold text-xs flex items-center justify-center transition-all cursor-pointer text-center" onclick="handlePopoverQuickBalance(event)" title="View Quick Balance Breakdown">
            Quick Balance
          </button>

          <!-- Share (WhatsApp / Email) -->
          <button type="button" class="w-full h-8 px-2.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 active:bg-indigo-200 text-indigo-700 font-bold text-xs flex items-center justify-center transition-all cursor-pointer text-center" onclick="handlePopoverSharePdf(event)" title="Share Guest Details via WhatsApp / Email">
            Share
          </button>

          <!-- Guest Edit -->
          <button type="button" class="w-full h-8 px-2.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 active:bg-slate-200 text-slate-700 font-bold text-xs flex items-center justify-center transition-all cursor-pointer text-center" onclick="handlePopoverViewDetails(event)" title="Edit Residing Guest Details">
            Guest Edit
          </button>

          <!-- Extend Stay -->
          <button type="button" class="w-full h-8 px-2.5 rounded-lg border border-teal-200 bg-teal-50 hover:bg-teal-100 active:bg-teal-200 text-teal-800 font-bold text-xs flex items-center justify-center transition-all cursor-pointer text-center" onclick="handlePopoverExtendStay(event)" title="Extend Stay / Change Departure Date">
            Extend Stay
          </button>
        </div>
      </div>

      <!-- Vacant Operations (visible if room is vacant/dirty/clean/blocked) -->
      <div id="rsp-vacant-actions" class="flex flex-col gap-1.5 hidden">
        <button type="button" class="w-full h-8.5 px-3 rounded-lg border border-emerald-300 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs flex items-center justify-center shadow-xs hover:shadow-sm transition-all active:scale-[0.98] cursor-pointer" onclick="handlePopoverNewCheckin(event)">
          New Check-In This Room
        </button>
      </div>

      <!-- Housekeeping & Operational Status Dropdowns -->
      <div class="border-t border-slate-200 pt-2 space-y-1.5">
        <div>
          <label class="block text-[9.5px] font-extrabold uppercase tracking-wider text-slate-500 mb-0.5 flex items-center gap-1">
            <i class="fa-solid fa-broom text-amber-500"></i> Housekeeping Status
          </label>
          <select id="rsp-hk-select" class="w-full h-8 px-2 text-[11px] font-bold rounded-lg border border-slate-300 bg-white text-slate-800 shadow-2xs focus:outline-none focus:border-indigo-500 cursor-pointer" onchange="onRspSelectChanged('hk')">
            <option value="">Select Housekeeping Status</option>
          </select>
        </div>

        <div>
          <label class="block text-[9.5px] font-extrabold uppercase tracking-wider text-slate-500 mb-0.5 flex items-center gap-1">
            <i class="fa-solid fa-shield-halved text-indigo-500"></i> Operational Status
          </label>
          <select id="rsp-op-select" class="w-full h-8 px-2 text-[11px] font-bold rounded-lg border border-slate-300 bg-white text-slate-800 shadow-2xs focus:outline-none focus:border-indigo-500 cursor-pointer" onchange="onRspSelectChanged('op')">
            <option value="">Select Operational Status</option>
          </select>
        </div>
      </div>

      <!-- Quick Shortcuts -->
      <div class="border-t border-slate-200 pt-2 space-y-1">
        <div class="text-[9.5px] font-extrabold uppercase tracking-wider text-slate-500 flex items-center gap-1">
          <i class="fa-solid fa-sparkles text-amber-500"></i> Quick Housekeeping
        </div>
        <div class="grid grid-cols-4 gap-1">
          <button type="button" class="flex items-center justify-center gap-1 py-1 text-[9.5px] font-black rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-600 hover:text-white text-emerald-800 transition-all cursor-pointer shadow-2xs" onclick="rspQuickSet('clean', event)" title="Mark Clean & Active">
            <i class="fa-solid fa-check text-[8.5px]"></i> Clean
          </button>
          <button type="button" class="flex items-center justify-center gap-1 py-1 text-[9.5px] font-black rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-600 hover:text-white text-amber-800 transition-all cursor-pointer shadow-2xs" onclick="rspQuickSet('dirty', event)" title="Mark Dirty">
            <i class="fa-solid fa-broom text-[8.5px]"></i> Dirty
          </button>
          <button type="button" class="flex items-center justify-center gap-1 py-1 text-[9.5px] font-black rounded-lg border border-blue-300 bg-blue-50 hover:bg-blue-600 hover:text-white text-blue-800 transition-all cursor-pointer shadow-2xs" onclick="rspQuickSet('maintenance', event)" title="Under Maintenance">
            <i class="fa-solid fa-wrench text-[8.5px]"></i> Maint.
          </button>
          <button type="button" class="flex items-center justify-center gap-1 py-1 text-[9.5px] font-black rounded-lg border border-rose-300 bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-800 transition-all cursor-pointer shadow-2xs" onclick="rspQuickSet('blocked', event)" title="Out of Order / Blocked">
            <i class="fa-solid fa-ban text-[8.5px]"></i> Block
          </button>
        </div>
      </div>
    </div>

    <!-- Footer (Fixed Bottom) -->
    <div class="px-3 py-1.5 bg-slate-100 border-t border-slate-200 flex items-center justify-between text-[9.5px] text-slate-500 font-semibold shrink-0">
      <span class="flex items-center gap-1"><i class="fa-solid fa-clock-rotate-left text-slate-400"></i> Updates status history</span>
      <span class="hidden items-center gap-1.5 text-indigo-600 font-bold" id="rsp-spinner">
        <i class="fa-solid fa-spinner fa-spin"></i> Saving...
      </span>
    </div>
  </div>

  <!-- NEW RESERVATION MODAL -->
  <!-- NEW RESERVATION MODAL (Skipped on dedicated Arrival / Check-In pages) -->
  @if(!request()->routeIs("frontoffice.arrivals.create", "frontoffice.checkin.create"))
  <div class="modal-backdrop" id="reserve-modal">
    <div class="modal-window w-full max-w-6xl max-h-[94vh] flex flex-col rounded-2xl shadow-2xl border border-slate-100 overflow-hidden">
      <div class="modal-top bg-linear-to-r from-indigo-600 to-indigo-700 text-white px-6 py-4 flex justify-between items-center shrink-0">
        <div class="flex items-center gap-3">
          <div class="w-8 h-8 rounded-lg bg-white/20 flex items-center justify-center text-sm shadow-xs">
            <i class="fa-solid fa-calendar-plus text-amber-300"></i>
          </div>
          <div>
            <h3 id="reserve-modal-title" class="m-0 text-sm font-black tracking-wide text-white">Guest Check-In</h3>
            <div id="reserve-modal-subtitle" class="text-[11px] text-indigo-100 font-medium">Hotel Sagar Sonnet • Immediate Check-In (Status: <strong>Checked In</strong>)</div>
          </div>
        </div>
        <button type="button" class="modal-close" onclick="closeModal('reserve-modal')">&times;</button>
      </div>
      <div class="modal-content-area flex-1 overflow-y-auto p-5 sm:p-6 bg-slate-50">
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
        <div id="reg-hist-loading" class="hidden" style="padding:36px 0; text-align:center; font-size:12px; font-weight:700; color:#64748b;">
          <i class="fa-solid fa-spinner fa-spin" style="color:#4f46e5; margin-right:6px;"></i> Loading previous stay records...
        </div>
        <div id="reg-hist-empty" class="hidden" style="padding:36px 0; text-align:center; font-size:12px; font-weight:700; color:#64748b;">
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

  <div id="print-area" class="hidden"></div>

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
