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

    @if($canAdmin)
      <a href="{{ route('admin.dashboard') }}" class="{{ $tabBase }} {{ (request()->routeIs('admin.*') && !request()->routeIs('admin.nightaudit*')) ? $tabActive : $tabInactive }}">
        <i class="fa-solid fa-user-gear text-slate-500 tab-ico"></i> Administrator
      </a>
    @endif
  </nav>

  <!-- Subheader Component -->
  @if(!request()->routeIs('accounts.*') && !request()->is('accounts*') && !request()->routeIs('frontoffice.nightaudit*') && !request()->is('front-office/night-audit*'))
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
        <form id="reservation-form" onsubmit="handleReserve(event)" class="w-full m-0">
          @csrf
          <input type="hidden" name="booking_mode" id="reserve-booking-mode" value="">
          <!-- Dynamic Registration Type Pills -->
          <div class="flex flex-wrap gap-2 mb-4 p-2 bg-white border border-slate-200 rounded-xl shadow-2xs items-center">
            <span class="text-[10px] font-black text-slate-500 uppercase tracking-wider mr-1.5">Guest Type:</span>
            @php
              $regTypesList = $registrationTypes ?? \App\Models\RegistrationType::where('status', 'Active')->get();
            @endphp
            @forelse($regTypesList as $idx => $rt)
              @php
                $rtName = $rt->name;
                $slug = 'new';
                if (stripos($rtName, 'company') !== false || stripos($rtName, 'corporate') !== false) {
                  $slug = 'company';
                } elseif (stripos($rtName, 'regular') !== false) {
                  $slug = 'regular';
                } elseif (stripos($rtName, 'privilege') !== false || stripos($rtName, 'vip') !== false) {
                  $slug = 'privilege';
                }
              @endphp
              <label class="res-type-pill inline-flex items-center gap-1.5 font-bold cursor-pointer text-xs px-3 py-1.5 rounded-lg transition-all {{ $idx === 0 ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-transparent text-slate-600 border border-transparent hover:bg-slate-50' }}">
                <input type="radio" name="res_type" value="{{ $rt->id }}" data-slug="{{ $slug }}" data-registration-id="{{ $rt->id }}" data-type-name="{{ $rtName }}" {{ $idx === 0 ? 'checked' : '' }} onchange="toggleResType()" class="accent-indigo-600 m-0"> {{ $rtName }}
              </label>
            @empty
              <label class="res-type-pill inline-flex items-center gap-1.5 font-bold cursor-pointer text-xs px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200">
                <input type="radio" name="res_type" value="8" data-slug="new" data-registration-id="8" checked onchange="toggleResType()" class="accent-indigo-600 m-0"> New
              </label>
            @endforelse
          </div>

          <!-- Main 2-Column Responsive Grid -->
          <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 w-full items-start">
            
            <!-- Left Column: Form Fields (2 Cols on lg) -->
            <div class="lg:col-span-2 min-w-0 w-full flex flex-col gap-4">
              
              <!-- Reservation Meta Fields Card -->
              <div id="section-reservation-details" class="bg-white p-4 sm:p-5 border border-slate-200 rounded-xl shadow-2xs flex flex-col gap-4">
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div class="min-w-0">
                    <label class="block text-[10px] font-black mb-1.5 text-slate-500 uppercase tracking-wider">Reserve ID</label>
                    <input type="text" id="reserve-id-input" name="reserve_id" class="pms-input-field w-full font-mono font-bold text-indigo-600 bg-slate-50" value="{{ $nextReserveId ?? \App\Models\Guest::generateNextReserveId() }}" readonly>
                  </div>
                  <div class="min-w-0">
                    <label class="block text-[10px] font-black mb-1.5 text-slate-500 uppercase tracking-wider">Mode of Reserve</label>
                    <select name="reservation_mode_id" class="pms-input-field w-full font-semibold">
                      @foreach($reservationModes ?? \App\Models\ReservationMode::where('status', 'Active')->get() as $rm)
                        <option value="{{ $rm->id }}">{{ $rm->name }}</option>
                      @endforeach
                    </select>
                  </div>
                </div>

                <!-- Stay Schedule & Duration Box -->
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 sm:p-4">
                  <div class="flex flex-wrap justify-between items-center gap-2 mb-3">
                    <span class="text-xs font-black text-slate-700 uppercase tracking-wide flex items-center gap-2">
                      <i class="fa-solid fa-calendar-days text-indigo-600"></i> Stay Schedule & Duration
                    </span>
                    <div class="flex items-center gap-2">
                      <span id="reservation-status-badge" class="text-xs font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300 px-2.5 py-0.5 rounded-full inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-key"></i> Status: Checked In
                      </span>
                      <span id="stay-nights-badge" class="text-xs font-extrabold bg-indigo-100 text-indigo-800 px-2.5 py-0.5 rounded-full border border-indigo-200 inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-moon"></i> 1 Night Stay
                      </span>
                    </div>
                  </div>

                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @php
                      $activeCheckInDate = (!empty($selectedDate) && $selectedDate !== 'all') ? $selectedDate : ($fromDate ?? date('Y-m-d'));
                      $activeCheckOutDate = \Carbon\Carbon::parse($activeCheckInDate)->addDay()->toDateString();
                    @endphp
                    <!-- Check-In -->
                    <div class="bg-white border border-slate-200 rounded-lg p-2.5">
                      <label class="flex items-center gap-1.5 text-[10px] font-black text-indigo-600 mb-1.5 uppercase tracking-wide">
                        <i class="fa-solid fa-plane-arrival"></i> Check-in (Arrival)
                      </label>
                      <div class="flex gap-2 items-center">
                        <input type="date" id="reserve-date-input" name="reserve_date" value="{{ $activeCheckInDate }}" min="{{ $activeCheckInDate }}" class="pms-input-field flex-3" onchange="onCheckInDateChange()">
                        <input type="time" id="reserve-time-input" name="reserve_time" class="pms-input-field flex-2">
                      </div>
                    </div>

                    <!-- Check-Out -->
                    <div class="bg-white border border-slate-200 rounded-lg p-2.5">
                      <label class="flex items-center gap-1.5 text-[10px] font-black text-emerald-600 mb-1.5 uppercase tracking-wide">
                        <i class="fa-solid fa-plane-departure"></i> Check-out (Departure)
                      </label>
                      <div class="flex gap-2 items-center">
                        <input type="date" id="checkout-date-input" name="checkout_date" value="{{ $activeCheckOutDate }}" min="{{ $activeCheckInDate }}" class="pms-input-field flex-3" onchange="onCheckOutDateChange()">
                        <input type="time" id="checkout-time-input" name="checkout_time" class="pms-input-field flex-2" value="11:00">
                      </div>
                    </div>
                  </div>

                  <!-- Date Selection Conflict Alert -->
                  <div id="dates-conflict-alert" class="hidden mt-3 bg-red-50 border border-red-300 rounded-lg p-3 shadow-2xs">
                    <div class="flex items-center justify-between gap-2">
                      <div class="flex items-center gap-2 min-w-0 flex-1 text-red-700 text-xs font-bold">
                        <i class="fa-solid fa-triangle-exclamation text-red-600 shrink-0"></i>
                        <span id="dates-conflict-text" class="leading-snug"></span>
                      </div>
                      <span class="text-[10px] font-black bg-red-600 text-white px-2 py-0.5 rounded uppercase tracking-wider shrink-0">
                        Dates Conflict
                      </span>
                    </div>
                  </div>

                  <!-- Group / Multi-Room & Guest Count Quota -->
                  <div class="mt-3 pt-3 border-t border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                    <div class="bg-white border border-slate-200 rounded-lg p-2.5">
                      <label for="reserve-requested-guests-input" class="flex items-center gap-1.5 text-[10px] font-black text-indigo-600 mb-1 uppercase tracking-wider">
                        <i class="fa-solid fa-users"></i> Total Guests
                      </label>
                      <input type="number" id="reserve-requested-guests-input" name="requested_guests" min="1" value="1"
                             class="pms-input-field w-full font-mono font-bold text-slate-900">
                    </div>

                    <div class="bg-white border border-slate-200 rounded-lg p-2.5">
                      <label for="reserve-requested-rooms-input" class="flex items-center gap-1.5 text-[10px] font-black text-emerald-700 mb-1 uppercase tracking-wider">
                        <i class="fa-solid fa-bed"></i> Rooms Needed
                      </label>
                      <input type="number" id="reserve-requested-rooms-input" name="requested_rooms" min="1" value="1"
                             oninput="onRequestedRoomsCountChange()"
                             class="pms-input-field w-full font-mono font-bold text-emerald-800">
                    </div>
                  </div>

                  <!-- Quota Exceeded Error Box -->
                  <div id="rooms-quota-error-alert" class="hidden mt-2.5 bg-red-50 border border-red-300 rounded-lg p-3 shadow-2xs">
                    <div class="flex items-center gap-2 text-red-800 text-xs font-bold">
                      <i class="fa-solid fa-ban text-red-600 shrink-0"></i>
                      <span id="rooms-quota-error-text"></span>
                    </div>
                  </div>
                </div>

              </div>

              <!-- Guests Container -->
              <div id="guests-container">
                <div class="guest-block mb-4">
                  <!-- Guest Details Card -->
                  <div class="section-guest-details bg-white p-4 sm:p-5 border border-slate-200 rounded-xl shadow-2xs flex flex-col gap-3">
                    
                    <div class="flex justify-between items-center border-b border-slate-100 pb-2.5 mb-1">
                      <h4 class="guest-heading text-xs font-black text-indigo-600 uppercase tracking-wider flex items-center gap-2 m-0">
                        <i class="fa-solid fa-user"></i> Guest #1
                      </h4>
                    </div>

                    <!-- Regular Guest Searchable Dropdown -->
                    @php
                      $privMembersAll = \App\Models\PrivilegeMember::where('status', 'Active')->get();
                      $privMapByNo = [];
                      $privMapByGuestId = [];
                      foreach ($privMembersAll as $pmRow) {
                        if (!empty($pmRow->privilege_number)) {
                          $privMapByNo[strtoupper(trim((string)$pmRow->privilege_number))] = $pmRow;
                        }
                        if (!empty($pmRow->guest_id) && !isset($privMapByGuestId[$pmRow->guest_id])) {
                          $privMapByGuestId[$pmRow->guest_id] = $pmRow;
                        }
                      }

                      $regularDropdownGuests = \App\Models\Guest::with([
                          'title',
                          'company',
                          'latestBooking.company',
                          'bookings' => fn($bq) => $bq->with('room')->orderByDesc('id'),
                        ])
                        ->orderByDesc('id')
                        ->get()
                        ->unique(function ($g) {
                          $mobDigits = preg_replace('/\D+/', '', (string)($g->mobile ?? ''));
                          $nameNorm = mb_strtolower(trim((string)($g->guest_name ?? '')));
                          return ($mobDigits !== '' ? ('mob:' . $mobDigits) : 'nomob') . '|name:' . $nameNorm;
                        })
                        ->values();
                    @endphp
                    <style>
                      .select2-results__option .reg-opt-mob { color: #0f172a; }
                      .select2-results__option .reg-opt-mob.reg-opt-muted { color: #64748b; }
                      .select2-results__option .reg-opt-name { color: #475569; }
                      .select2-results__option--highlighted .reg-opt-mob,
                      .select2-results__option--highlighted .reg-opt-mob.reg-opt-muted,
                      .select2-results__option--highlighted .reg-opt-name {
                        color: #ffffff !important;
                      }
                      .select2-results__option--selected .reg-opt-mob,
                      .select2-results__option--selected .reg-opt-name {
                        color: #1e293b;
                      }
                    </style>
                    @php
                      $uniqueGuestGstBusinesses = [];
                      foreach ($regularDropdownGuests as $rgItem) {
                        $lbItem = $rgItem->latestBooking;
                        $gHasGst = (bool)($rgItem->has_gst || $lbItem?->has_gst);
                        $gName = trim((string)($rgItem->company_name ?: ($lbItem?->company_name ?: '')));
                        $gNo = trim((string)($rgItem->company_gst ?: ($lbItem?->company_gst ?: '')));
                        if ($gHasGst && ($gName !== '' || $gNo !== '')) {
                          $gKey = md5(mb_strtolower($gName . '|' . $gNo));
                          if (!isset($uniqueGuestGstBusinesses[$gKey])) {
                            $uniqueGuestGstBusinesses[$gKey] = [
                              'key' => $gKey,
                              'label' => $gName !== '' ? ($gName . ($gNo !== '' ? ' (' . $gNo . ')' : '')) : $gNo,
                            ];
                          }
                        }
                      }
                    @endphp
                    <div class="section-regular-search hidden mb-3 p-3 bg-indigo-50/50 border border-dashed border-indigo-300 rounded-lg">
                      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                          <label class="block text-[10px] font-black mb-1.5 text-slate-500 uppercase tracking-wider">Select Regular Guest (Mobile / Name)</label>
                          <select class="regular-guest-select pms-input-field w-full">
                            <option value="">-- Search Mobile Number or Guest Name --</option>
                            @foreach($regularDropdownGuests as $rg)
                              @php
                                $rgFullName = trim(($rg->title?->name ? $rg->title->name . ' ' : '') . ($rg->guest_name ?? ''));
                                $rgMob = trim((string)($rg->mobile ?? ''));
                                $rgLastStatus = trim((string)($rg->latestBooking?->status ?? ''));
                                $lb = $rg->latestBooking;

                                // Privilege resolution
                                $pm = (!empty($rg->privilege_card_no) ? ($privMapByNo[strtoupper(trim((string)$rg->privilege_card_no))] ?? null) : null)
                                    ?? ($privMapByGuestId[$rg->id] ?? null);
                                $rgHasPriv = (bool)($rg->has_privilege_card || $pm);
                                $rgPrivNo = $rg->privilege_card_no ?: ($pm?->privilege_number ?? '');
                                $rgPrivRoomType = $pm?->room_discount_type ?? 'percentage';
                                $rgPrivRoomVal = (float)($pm?->room_discount_value ?? 0);
                                $rgPrivFoodType = $pm?->food_discount_type ?? 'percentage';
                                $rgPrivFoodVal = (float)($pm?->food_discount_value ?? 0);

                                // Corporate Company resolution (separate from personal Has GST)
                                $rgCompId = $rg->company_id ?: ($lb?->company_id ?? '');

                                // Personal / Guest Has GST resolution (strictly independent of Corporate Company)
                                $rgGstName = $rg->company_name ?: ($lb?->company_name ?: '');
                                $rgGstNo = $rg->company_gst ?: ($lb?->company_gst ?: '');
                                $rgGstAddr = $rg->company_address ?: ($lb?->company_address ?: '');
                                $rgHasGst = (bool)($rg->has_gst || $lb?->has_gst);
                                $rgGstKey = ($rgHasGst && (trim((string)$rgGstName) !== '' || trim((string)$rgGstNo) !== ''))
                                    ? md5(mb_strtolower(trim((string)$rgGstName) . '|' . trim((string)$rgGstNo)))
                                    : '';

                                // Last room assignment resolution
                                $lastRoomBooking = $rg->bookings->first(fn($bk) => !empty($bk->room_id) || !empty($bk->category_id));
                                $lastRoomId = $lastRoomBooking?->room_id ?? '';
                                $lastRoomNo = $lastRoomBooking?->room?->room_number ?? '';
                                $lastCategoryId = $lastRoomBooking?->category_id ?: ($lastRoomBooking?->room?->category_id ?? '');
                                $lastFloorId = $lastRoomBooking?->room?->floor_id ?: ($lastRoomBooking?->room?->floor ?? '');
                                $lastRoomRate = ($lastRoomBooking && (float)$lastRoomBooking->room_rate > 0)
                                    ? (float)$lastRoomBooking->room_rate
                                    : ($lastRoomBooking?->room?->rate ? (float)$lastRoomBooking->room->rate : '');
                                $lastPlanId = $lastRoomBooking?->plan_id ?? '';
                              @endphp
                              <option value="{{ $rg->id }}"
                                      data-mobile="{{ $rgMob }}"
                                      data-name="{{ $rg->guest_name ?? '' }}"
                                      data-fullname="{{ $rgFullName }}"
                                      data-last-status="{{ $rgLastStatus }}"
                                      data-title-id="{{ $rg->title_id ?? '' }}"
                                      data-address="{{ $rg->guest_address ?? '' }}"
                                      data-city="{{ $rg->city ?? '' }}"
                                      data-email="{{ $rg->email ?? '' }}"
                                      data-nationality-id="{{ $rg->nationality_id ?? '' }}"
                                      data-id-card-type-id="{{ $rg->id_card_type_id ?? '' }}"
                                      data-id-card-number="{{ $rg->id_card_number ?? '' }}"
                                      data-has-privilege="{{ $rgHasPriv ? '1' : '0' }}"
                                      data-privilege-no="{{ $rgPrivNo }}"
                                      data-priv-room-type="{{ $rgPrivRoomType }}"
                                      data-priv-room-val="{{ $rgPrivRoomVal }}"
                                      data-priv-food-type="{{ $rgPrivFoodType }}"
                                      data-priv-food-val="{{ $rgPrivFoodVal }}"
                                      data-has-gst="{{ $rgHasGst ? '1' : '0' }}"
                                      data-gst-key="{{ $rgGstKey }}"
                                      data-company-id="{{ $rgCompId }}"
                                      data-company-name="{{ $rgGstName }}"
                                      data-company-address="{{ $rgGstAddr }}"
                                      data-company-gst="{{ $rgGstNo }}"
                                      data-last-room-id="{{ $lastRoomId }}"
                                      data-last-room-no="{{ $lastRoomNo }}"
                                      data-last-category-id="{{ $lastCategoryId }}"
                                      data-last-floor-id="{{ $lastFloorId }}"
                                      data-last-room-rate="{{ $lastRoomRate }}"
                                      data-last-plan-id="{{ $lastPlanId }}">
                                {{ $rgMob !== '' ? $rgMob : 'No Mobile' }}{{ $rgFullName !== '' ? ' - ' . $rgFullName : '' }}{{ $rgLastStatus !== '' ? ' (' . $rgLastStatus . ')' : '' }}
                              </option>
                            @endforeach
                          </select>
                        </div>

                        <div>
                          <label class="block text-[10px] font-black mb-1.5 text-slate-500 uppercase tracking-wider">Filter by Company / GST Business</label>
                          <select class="regular-company-filter pms-input-field w-full">
                            <option value="">-- All Companies &amp; Businesses --</option>
                            @foreach($companies ?? \App\Models\Company::where('status', 'Active')->get() as $cmp)
                              <option value="comp:{{ $cmp->id }}" data-filter-type="company" data-company-id="{{ $cmp->id }}">
                                {{ $cmp->name }}{{ !empty($cmp->gstin) ? ' (' . $cmp->gstin . ')' : '' }}
                              </option>
                            @endforeach
                            @foreach($uniqueGuestGstBusinesses as $gstBiz)
                              <option value="gst:{{ $gstBiz['key'] }}" data-filter-type="gst" data-gst-key="{{ $gstBiz['key'] }}">
                                {{ $gstBiz['label'] }}
                              </option>
                            @endforeach
                          </select>
                        </div>
                      </div>
                      <div class="regular-history-bar hidden mt-2.5 pt-2.5 border-t border-indigo-200/70 flex flex-wrap items-center justify-between gap-2">
                        <div class="regular-history-summary text-[11px] font-bold text-indigo-900 flex items-center gap-1.5">
                          <i class="fa-solid fa-clock-rotate-left text-indigo-600"></i>
                          <span>Loading previous stay history...</span>
                        </div>
                        <button type="button" onclick="openRegularGuestHistoryFromBlock(this)" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold shadow-xs transition-all cursor-pointer">
                          <i class="fa-solid fa-history"></i> View Previous Stays
                        </button>
                      </div>
                    </div>

                    <!-- Row 1: Title + Guest Name -->
                    <div class="flex gap-3">
                      <div class="w-24 shrink-0">
                        <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Title</label>
                        <select name="title_id" class="pms-select-title pms-input-field w-full font-semibold">
                          @foreach($titles ?? \App\Models\Title::where('status', 'Active')->get() as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="flex-1 min-w-0">
                        <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Guest Name <span class="text-rose-600">*</span></label>
                        <input type="text" name="guest_name" class="guest-name-input pms-input-field w-full" placeholder="First and Last Name" required>
                      </div>
                    </div>

                    <!-- Row 2: Address -->
                    <div>
                      <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Guest Address</label>
                      <input type="text" name="guest_address" class="guest-address-input pms-input-field w-full" placeholder="House No, Street, Landmark">
                    </div>

                    <!-- Row 3: Nationality + City -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                      <div>
                        <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Nationality</label>
                        <select name="nationality_id" class="pms-select-nationality pms-input-field w-full font-semibold">
                          @foreach($nationalities ?? \App\Models\Nationality::where('status', 'Active')->get() as $nat)
                            <option value="{{ $nat->id }}" {{ strtolower($nat->name) === 'indian' ? 'selected' : '' }}>{{ $nat->name }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div>
                        <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">City</label>
                        <input type="text" name="city" class="guest-city-input pms-input-field w-full" placeholder="e.g. Kolkata">
                      </div>
                    </div>

                    <!-- Row 4: Mobile + Email -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                      <div>
                        <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Telephone / Mobile</label>
                        <input type="text" name="mobile" class="guest-mobile-input pms-input-field w-full font-mono" placeholder="+91 9876543210">
                      </div>
                      <div>
                        <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Email ID</label>
                        <input type="email" name="email" class="guest-email-input pms-input-field w-full" placeholder="guest@email.com">
                      </div>
                    </div>

                    <!-- Privilege Card Row (Has Privilege Card on Privilege tab, Make Privilege on all other tabs) -->
                    <div class="privilege-checkbox-container flex flex-col gap-2 p-3 bg-emerald-50/50 border border-emerald-200 rounded-lg">
                      <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 font-bold text-xs cursor-pointer text-emerald-800">
                          <input type="checkbox" class="chk-privilege accent-emerald-600 cursor-pointer" onchange="togglePrivilegeInput(this)">
                          <span class="privilege-label-text">Make Privilege</span>
                        </label>
                        <span class="privilege-badge-text text-[9px] font-extrabold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-full uppercase tracking-wider">New Membership</span>
                      </div>
                      
                      <div class="privilege-input-container hidden w-full space-y-2 pt-1 border-t border-emerald-200/60">
                        <div>
                          <label class="privilege-card-label block text-[10px] font-black mb-1 text-emerald-900 uppercase tracking-wider">
                            Privilege Card Number <span class="text-slate-400 font-normal">(Auto if blank)</span>
                          </label>
                          <div class="flex gap-2">
                            <input type="text" name="privilege_card_no" data-mode="make" class="privilege-card-input pms-input-field flex-1 border-emerald-400 font-mono font-black uppercase text-emerald-800" placeholder="Auto-generated (e.g. PRV-1001) or enter custom" oninput="handlePrivilegeCodeInput(this)">
                            <button type="button" class="privilege-apply-btn hidden btn-ui-primary px-3 text-xs font-bold" onclick="lookupPrivilegeCard(this)">
                              <i class="fa-solid fa-magnifying-glass"></i> Apply
                            </button>
                          </div>
                          <div class="privilege-status-msg text-[10px] font-bold mt-1 hidden"></div>
                        </div>

                        <!-- Editable Privilege Discounts -->
                        <div class="privilege-discounts-grid grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                          <!-- Room Discount -->
                          <div class="p-2 bg-white border border-indigo-200 rounded-lg">
                            <div class="flex justify-between items-center mb-1">
                              <label class="text-[10px] font-black text-indigo-700 uppercase">Room Discount</label>
                              <span class="text-[8.5px] font-bold text-indigo-400 lowercase">(editable)</span>
                            </div>
                            <div class="grid grid-cols-2 gap-1.5">
                              <select name="privilege_room_discount_type" class="priv-room-disc-type pms-input-field text-xs font-bold" onchange="onPrivilegeDiscountChange(this)">
                                <option value="percentage">Percentage (%)</option>
                                <option value="amount">Amount (₹)</option>
                              </select>
                              <input type="number" name="privilege_room_discount_value" class="priv-room-disc-val pms-input-field text-xs font-bold font-mono" min="0" step="any" placeholder="0" value="0" oninput="onPrivilegeDiscountChange(this)">
                            </div>
                          </div>

                          <!-- Food Discount -->
                          <div class="p-2 bg-white border border-rose-200 rounded-lg">
                            <div class="flex justify-between items-center mb-1">
                              <label class="text-[10px] font-black text-rose-700 uppercase">Food Discount (POS)</label>
                              <span class="text-[8.5px] font-bold text-rose-400 lowercase">(editable)</span>
                            </div>
                            <div class="grid grid-cols-2 gap-1.5">
                              <select name="privilege_food_discount_type" class="priv-food-disc-type pms-input-field text-xs font-bold" onchange="onPrivilegeDiscountChange(this)">
                                <option value="percentage">Percentage (%)</option>
                                <option value="amount">Amount (₹)</option>
                              </select>
                              <input type="number" name="privilege_food_discount_value" class="priv-food-disc-val pms-input-field text-xs font-bold font-mono" min="0" step="any" placeholder="0" value="0" oninput="onPrivilegeDiscountChange(this)">
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>

                    <!-- Has GST / Business Details Section (For all types EXCEPT Company) -->
                    <div class="guest-gst-container flex flex-col gap-2 p-3 bg-slate-50 border border-slate-200 rounded-lg">
                      <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 font-bold text-xs cursor-pointer text-slate-800">
                          <input type="checkbox" name="has_gst" class="chk-has-gst accent-indigo-600 cursor-pointer" onchange="toggleHasGstInput(this)"> Has GST / Business Details
                        </label>
                        <span class="text-[9px] font-extrabold text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded-full uppercase tracking-wider">GST Invoice</span>
                      </div>
                      
                      <div class="gst-fields-container hidden flex flex-col gap-2.5 pt-2 border-t border-slate-200">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                          <div>
                            <label class="block text-[10px] font-black mb-1 text-slate-600 uppercase tracking-wider">Company / Entity Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="company_name" class="guest-company-name pms-input-field w-full" placeholder="e.g. ABC Enterprises">
                          </div>
                          <div>
                            <label class="block text-[10px] font-black mb-1 text-slate-600 uppercase tracking-wider">Company GSTIN <span class="text-rose-500">*</span></label>
                            <input type="text" name="company_gst" class="guest-company-gst pms-input-field w-full font-mono uppercase" placeholder="e.g. 19ABCDE1234F1Z5">
                          </div>
                        </div>
                        <div>
                          <label class="block text-[10px] font-black mb-1 text-slate-600 uppercase tracking-wider">Company / Billing Address</label>
                          <input type="text" name="company_address" class="guest-company-address pms-input-field w-full" placeholder="Full registered company address">
                        </div>
                      </div>
                    </div>

                    <!-- Dynamic Cascading Room Assign: Category -> Floor -> Room No -->
                    <div class="border-t border-slate-100 pt-3 room-assignment-section">
                      <div class="room-assign-header-row flex justify-between items-center mb-2.5">
                        <div class="flex items-center gap-2">
                          <h4 class="text-[11px] font-black text-indigo-600 uppercase tracking-wider m-0 flex items-center gap-1.5">
                            <i class="fa-solid fa-hotel"></i> Room Assignment
                          </h4>
                          <span class="room-lock-indicator hidden items-center gap-1 text-[10px] font-bold text-indigo-700 bg-indigo-100 border border-indigo-200 px-2 py-0.5 rounded-md">
                            <i class="fa-solid fa-lock text-[9px]"></i> <span class="room-lock-text">Room Locked</span>
                          </span>
                        </div>
                        <div class="same-room-checkbox-wrapper hidden">
                          <label class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-700 cursor-pointer bg-indigo-50 px-2 py-1 rounded-md border border-indigo-200">
                            <input type="checkbox" class="chk-same-room accent-indigo-600" onchange="toggleSameRoom(this)">
                            <span>Same Room</span>
                          </label>
                        </div>
                      </div>

                      <!-- Notice when room selection is not needed / unassigned -->
                      <div class="unassigned-room-notice hidden bg-amber-50/90 border border-amber-200 rounded-xl p-3 mb-3 text-xs flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2.5">
                          <div class="w-8 h-8 rounded-lg bg-amber-500 text-white flex items-center justify-center text-sm shadow-xs shrink-0">
                            <i class="fa-solid fa-bed"></i>
                          </div>
                          <div>
                            <div class="text-[10px] font-black uppercase tracking-wider text-amber-800 flex items-center gap-1.5">
                              <i class="fa-solid fa-circle-info"></i> Room Assignment: Unassigned
                            </div>
                            <div class="text-xs font-bold text-amber-950 mt-0.5">Booking without room selection • Room will be allocated upon arrival</div>
                          </div>
                        </div>
                        <button type="button" class="btn-assign-room-toggle text-[11px] font-bold text-indigo-700 hover:text-indigo-900 underline cursor-pointer bg-transparent border-0 inline-flex items-center gap-1" onclick="toggleRoomAssignmentRow(this)">
                          <i class="fa-solid fa-hotel text-[10px]"></i> Choose Room (Optional)
                        </button>
                      </div>

                      <div class="room-assignment-grid grid grid-cols-1 sm:grid-cols-4 gap-3 mb-3">
                        <div>
                          <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Room Category</label>
                          <select name="category_id" class="select-room-category pms-input-field w-full font-semibold" onchange="onCategoryChange(this)">
                            <option value="">Select Category</option>
                            @php
                              $layoutRoomCategories = (isset($categories) && $categories instanceof \Illuminate\Support\Collection && ($categories->first() instanceof \App\Models\RoomCategory))
                                ? $categories 
                                : \App\Models\RoomCategory::where('status', 'Active')->get();
                            @endphp
                            @foreach($layoutRoomCategories as $cat)
                              <option value="{{ $cat->id }}" data-category-name="{{ $cat->name }}">{{ $cat->name }}</option>
                            @endforeach
                          </select>
                        </div>
                        <div>
                          <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Floor</label>
                          <select name="floor_id" class="select-room-floor pms-input-field w-full font-semibold" onchange="onFloorChange(this)">
                            <option value="">Select Floor</option>
                            @foreach($floors ?? \App\Models\Floor::where('status', 'Active')->orderBy('floor', 'asc')->get() as $fl)
                              <option value="{{ $fl->id }}" data-floor-no="{{ $fl->floor }}">Floor {{ $fl->floor }}</option>
                            @endforeach
                          </select>
                        </div>
                        <div>
                          <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Room No.</label>
                          <select name="room_id" class="select-room-no pms-input-field w-full font-bold text-slate-900" onchange="onRoomChange(this)">
                            <option value="" data-rate="0">Select Room No. (or Unassigned)</option>
                            @foreach($rackRooms ?? [] as $rm)
                              <option value="{{ $rm['id'] ?? $rm['room'] }}" data-room-no="{{ $rm['room'] }}" data-rate="{{ $rm['rate'] }}" data-bedding="{{ $rm['bedding'] ?? 'King Size Master (72x78)' }}" data-max-adults="{{ $rm['max_adults'] ?? 2 }}" data-max-children="{{ $rm['max_children'] ?? 1 }}" data-max-pax="{{ $rm['max_pax'] ?? 3 }}" data-plan-id="{{ $rm['plan_id'] ?? '' }}" data-plan-name="{{ $rm['plan_name'] ?? '' }}" data-plan-price="{{ $rm['plan_price'] ?? 0 }}">{{ $rm['room'] }} ({{ $rm['type'] }})</option>
                            @endforeach
                          </select>
                        </div>
                        <div>
                          <label class="block text-[10px] font-black mb-1 text-emerald-700 uppercase tracking-wider flex items-center justify-between">
                            <span>Room Tariff (₹)</span>
                            <span class="text-[8.5px] font-bold text-slate-400 lowercase">(editable)</span>
                          </label>
                          <div class="relative">
                            <span class="absolute top-1/2 -translate-y-1/2 text-slate-400 font-bold text-xs pointer-events-none" style="left: 11px;">₹</span>
                            <input type="number" name="custom_room_rate" class="custom-room-rate-input pms-input-field w-full font-mono font-bold text-emerald-700 border-emerald-300 focus:border-emerald-500" style="padding-left: 28px;" min="0" step="any" placeholder="0.00" oninput="onCustomRoomRateChange(this)">
                          </div>
                        </div>
                      </div>

                      <!-- Dynamic Bedding Configuration & Pax Capacity Info Box -->
                      <div class="room-capacity-banner hidden bg-indigo-50/50 border border-indigo-200 rounded-xl p-3 mb-3">
                        <div class="flex justify-between items-center flex-wrap gap-2">
                          <div class="flex items-center gap-2.5">
                            <div class="w-7 h-7 rounded-md bg-indigo-600 text-white flex items-center justify-center text-xs shadow-xs">
                              <i class="fa-solid fa-bed"></i>
                            </div>
                            <div>
                              <div class="text-[9px] font-black text-slate-500 uppercase tracking-wider">Bedding Configuration</div>
                              <div class="bedding-name-text text-xs font-bold text-slate-800">-</div>
                            </div>
                          </div>
                          
                          <div class="flex items-center gap-2 flex-wrap">
                            <div class="inline-flex items-center gap-1 text-[10px] font-bold text-indigo-700 bg-indigo-100/80 px-2 py-0.5 rounded-md">
                              <i class="fa-solid fa-user-group"></i>
                              <span>Max: <strong class="max-pax-count">3 Pax</strong></span>
                            </div>
                            <div class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-md">
                              <i class="fa-solid fa-person"></i>
                              <span>Adults: <strong class="max-adults-count">2</strong></span>
                            </div>
                            <div class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-700 bg-amber-100/80 px-2 py-0.5 rounded-md">
                              <i class="fa-solid fa-child"></i>
                              <span>Kids: <strong class="max-children-count">1</strong></span>
                            </div>
                            <div class="inline-flex items-center gap-1 text-xs font-extrabold text-emerald-700 bg-white border border-emerald-300 px-2.5 py-0.5 rounded-md">
                              <i class="fa-solid fa-tag"></i>
                              <span class="room-rate-text">₹ 4,500/night</span>
                            </div>
                          </div>
                        </div>
                      </div>

                      <!-- Real-Time Room Booking Conflict & Matching Alternatives Alert Box -->
                      <div class="room-conflict-alert-box hidden mb-3 rounded-xl overflow-hidden border border-red-300 bg-red-50/70 shadow-xs">
                        <div class="bg-linear-to-r from-red-600 to-red-700 text-white px-3.5 py-2 flex items-center justify-between">
                          <div class="flex items-center gap-2 text-xs font-black uppercase tracking-wider">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span>Room Already Booked / Conflict Detected!</span>
                          </div>
                          <span class="conflict-badge bg-white/20 text-[10px] font-extrabold px-2 py-0.5 rounded uppercase">Not Available</span>
                        </div>
                        <div class="p-3 text-red-900 text-xs">
                          <div class="conflict-message-text font-bold mb-1"></div>
                          <div class="conflict-sub-text text-[11px] text-red-700">Please choose an alternative room or adjust your check-in / check-out dates.</div>
                        </div>
                        <div class="conflict-alternatives-section bg-white border-t border-red-200 p-3">
                          <div class="text-[11px] font-black text-slate-800 uppercase tracking-wide flex items-center gap-2 mb-2">
                            <i class="fa-solid fa-wand-magic-sparkles text-indigo-600"></i>
                            <span>Available Alternative Rooms Matching Your Stay Schedule:</span>
                          </div>
                          <div class="conflict-alt-rooms-list flex flex-col gap-2 max-h-56 overflow-y-auto pr-1"></div>
                        </div>
                      </div>
                    </div>

                    <!-- Identity Details -->
                    <div class="border-t border-slate-100 pt-3">
                      <h4 class="text-[11px] font-black text-indigo-600 uppercase tracking-wider flex items-center gap-1.5 mb-2.5 m-0">
                        <i class="fa-solid fa-id-card"></i> Identity Details
                      </h4>
                      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                          <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Identity Card Type</label>
                          <select name="id_card_type_id" class="pms-select-idtype pms-input-field w-full font-semibold">
                            <option value="">Select ID Type</option>
                            @foreach($idCardTypes ?? \App\Models\IdCardType::where('status', 'Active')->get() as $idc)
                              <option value="{{ $idc->id }}">{{ $idc->name }}</option>
                            @endforeach
                          </select>
                        </div>
                        <div>
                          <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Card Number</label>
                          <input type="text" name="id_card_number" class="guest-id-number pms-input-field w-full font-mono" placeholder="ID Card Number">
                        </div>
                      </div>
                    </div>

                  </div>
                </div>
              </div>

              <!-- Company Specific Fields (below Guest section, above Add Another Guest button) -->
              <div id="section-company-fields" class="hidden p-4 bg-emerald-50/50 border border-dashed border-emerald-400 rounded-xl mb-4">
                <div class="mb-3">
                  <label class="block text-[10px] font-black mb-1.5 text-emerald-700 uppercase tracking-wider"><i class="fa-solid fa-building"></i> Company Name</label>
                  <select name="company_id" id="company-select" class="pms-input-field w-full border-emerald-400 font-bold" onchange="toggleNewCompany(this)">
                    <option value="">-- Select Corporate Account --</option>
                    @foreach($companies ?? \App\Models\Company::where('status', 'Active')->get() as $cmp)
                      <option value="{{ $cmp->id }}"
                              data-name="{{ $cmp->name }}"
                              data-gstin="{{ $cmp->gstin ?? '' }}"
                              data-phone="{{ $cmp->phone ?? '' }}"
                              data-address="{{ $cmp->address ?? '' }}"
                              data-discount-type="{{ $cmp->discount_type ?? 'percentage' }}"
                              data-discount-value="{{ (float)($cmp->discount_value ?? 0) }}"
                              data-food-discount="{{ $cmp->food_discount ?? 'percentage' }}"
                              data-food-value="{{ (float)($cmp->food_value ?? 0) }}"
                              data-meal-discounts="{{ json_encode($cmp->meal_discounts ?? []) }}">
                        {{ $cmp->name }}{{ !empty($cmp->gstin) ? ' (' . $cmp->gstin . ')' : '' }}
                      </option>
                    @endforeach
                    <option value="new" class="text-indigo-600 font-black">+ Register New Company</option>
                  </select>
                </div>
                <!-- Selected Company Details Preview -->
                <div id="selected-company-details-card" class="hidden mb-3 p-3 bg-white border border-emerald-300 rounded-xl text-xs space-y-1.5 shadow-2xs">
                  <div class="flex items-center justify-between gap-2 border-b border-emerald-100 pb-1.5">
                    <span class="font-extrabold text-emerald-900 flex items-center gap-1.5">
                      <i class="fa-solid fa-building text-emerald-600"></i>
                      <span id="sel-comp-name">-</span>
                    </span>
                    <span id="sel-comp-disc-badge" class="text-[10px] font-bold bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full"></span>
                  </div>
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-[11px] text-slate-600">
                    <div><span class="font-bold text-slate-500">GSTIN:</span> <span id="sel-comp-gstin" class="font-mono font-bold text-slate-800">-</span></div>
                    <div><span class="font-bold text-slate-500">Phone:</span> <span id="sel-comp-phone" class="font-mono font-semibold text-slate-800">-</span></div>
                  </div>
                  <div class="text-[11px] text-slate-600"><span class="font-bold text-slate-500">Address:</span> <span id="sel-comp-address">-</span></div>
                </div>
                <div id="new-company-details" class="hidden border-t border-emerald-200 pt-3">
                  <div class="mb-3">
                    <label class="block text-[10px] font-black mb-1.5 text-slate-500 uppercase tracking-wider">New Company Name</label>
                    <input type="text" name="new_company_name" class="pms-input-field w-full" placeholder="Full Corporate Entity Name">
                  </div>
                  <div class="mb-3">
                    <label class="block text-[10px] font-black mb-1.5 text-slate-500 uppercase tracking-wider">Company Address</label>
                    <input type="text" name="new_company_address" class="pms-input-field w-full" placeholder="Billing Address">
                  </div>
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                    <div>
                      <label class="block text-[10px] font-black mb-1.5 text-slate-500 uppercase tracking-wider">GSTIN</label>
                      <input type="text" name="new_company_gstin" class="pms-input-field w-full font-mono" placeholder="29ABCDE1234F1Z5">
                    </div>
                    <div>
                      <label class="block text-[10px] font-black mb-1.5 text-slate-500 uppercase tracking-wider">Corporate Phone</label>
                      <input type="text" name="new_company_phone" class="pms-input-field w-full" placeholder="Office / Mobile">
                    </div>
                  </div>
                  <!-- New Company Corporate Discount Configuration -->
                  <div class="p-3 bg-white border border-emerald-300 rounded-lg">
                    <label class="block text-[10px] font-black mb-1.5 text-emerald-700 uppercase tracking-wider">Corporate Discount Rate</label>
                    <div class="flex gap-4 items-center mb-2">
                      <label class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="radio" name="new_company_discount_type" value="percentage" checked onchange="toggleNewCompanyDiscountType(this.value)" class="accent-emerald-600">
                        <span>Percentage (%)</span>
                      </label>
                      <label class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="radio" name="new_company_discount_type" value="amount" onchange="toggleNewCompanyDiscountType(this.value)" class="accent-emerald-600">
                        <span>Amount (₹)</span>
                      </label>
                    </div>
                    <div id="new-company-disc-pct-wrap">
                      <input type="number" name="new_company_discount_pct" id="new-comp-disc-pct" oninput="calculateReservationBilling()" min="0" max="100" step="any" class="pms-input-field w-full" placeholder="Discount Percentage % (e.g. 10)">
                    </div>
                    <div id="new-company-disc-amt-wrap" class="hidden">
                      <input type="number" name="new_company_discount_amt" id="new-comp-disc-amt" oninput="calculateReservationBilling()" min="0" step="any" class="pms-input-field w-full" placeholder="Amount in ₹ (e.g. 500)">
                    </div>
                  </div>

                  <!-- New Company Restaurant Food Discount Configuration -->
                  <div class="mt-3 p-3 bg-white border border-emerald-300 rounded-lg">
                    <label class="block text-[10px] font-black mb-1.5 text-emerald-700 uppercase tracking-wider">Restaurant Food Discount Rate</label>
                    <div class="grid grid-cols-2 gap-2">
                      <div>
                        <select name="new_company_food_discount" id="new-comp-food-disc-type" onchange="toggleNewCompanyFoodDiscountType(this.value)" class="pms-input-field w-full text-xs font-bold">
                          <option value="percentage">Percentage (%)</option>
                          <option value="amount">Solid Amount (₹)</option>
                        </select>
                      </div>
                      <div>
                        <input type="number" name="new_company_food_value" id="new-comp-food-disc-val" oninput="onNewCompanyFoodDiscountChange()" min="0" step="any" class="pms-input-field w-full text-xs font-bold" placeholder="Value (e.g. 10)">
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Company Food Advance / Food Allowance -->
                <div class="mt-3 p-3 bg-white border border-emerald-300 rounded-lg">
                  <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-[10px] font-black text-emerald-800 uppercase tracking-wider">
                      <i class="fa-solid fa-utensils text-emerald-600 mr-1"></i> Food (Company Food Advance ₹)
                    </label>
                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 uppercase tracking-wider">Company Only</span>
                  </div>
                  <div class="relative">
                    <span class="absolute top-1/2 -translate-y-1/2 text-slate-400 font-bold text-xs pointer-events-none" style="left: 11px;">₹</span>
                    <input type="number" name="food_advance_amount" id="company-food-advance-input" min="0" step="any"
                      oninput="calculateReservationBilling()"
                      class="pms-input-field w-full font-bold text-emerald-700" style="padding-left: 28px;" placeholder="e.g. 500.00">
                  </div>
                  <p class="text-[10px] text-slate-500 mt-1.5 leading-tight">
                    <i class="fa-solid fa-circle-info text-emerald-600 mr-0.5"></i>
                    Pre-allocated company food budget. When food is ordered in POS, it deducts from this amount. Unspent amount is deducted (-₹) at settlement; food orders exceeding this limit attract GST 5% (CGST 2.5% + SGST 2.5%) on the excess amount.
                  </p>
                </div>

                <!-- Company Restaurant Food Discount Section -->
                <div class="mt-3 p-3 bg-white border border-rose-300 rounded-lg">
                  <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-[10px] font-black text-rose-800 uppercase tracking-wider">
                      <i class="fa-solid fa-utensils text-rose-600 mr-1"></i> Restaurant Food Discount
                    </label>
                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 uppercase tracking-wider">POS Food Discount</span>
                  </div>
                  <div class="grid grid-cols-2 gap-2">
                    <div>
                      <label class="block text-[9px] font-bold text-slate-500 uppercase mb-1">Discount Type (food_discount)</label>
                      <select name="food_discount" id="company-food-discount-select" class="pms-input-field w-full text-xs font-bold" onchange="onCompanyFoodDiscountChange()">
                        <option value="percentage">Percentage (%)</option>
                        <option value="amount">Solid Amount (₹)</option>
                      </select>
                    </div>
                    <div>
                      <label class="block text-[9px] font-bold text-slate-500 uppercase mb-1">Discount Value (food_value)</label>
                      <div class="relative">
                        <input type="number" name="food_value" id="company-food-value-input" min="0" step="any"
                          oninput="onCompanyFoodDiscountChange()"
                          class="pms-input-field w-full font-bold text-rose-700 pr-6" placeholder="0.00">
                        <span id="checkin-food-val-suffix" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 font-bold text-xs pointer-events-none">%</span>
                      </div>
                    </div>
                  </div>
                  <p class="text-[10px] text-slate-500 mt-1.5 leading-tight">
                    <i class="fa-solid fa-circle-info text-rose-600 mr-0.5"></i>
                    Special food discount granted to this company. Automatically applied to restaurant dining and POS orders.
                  </p>
                </div>
              </div>

              <button type="button" class="btn-ui-secondary w-full h-10 border-dashed border-indigo-400 text-indigo-600 bg-indigo-50/70 hover:bg-indigo-100/70 font-bold text-xs rounded-xl flex items-center justify-center gap-2 transition-all shadow-none mb-4" onclick="addAnotherGuest()">
                <i class="fa-solid fa-user-plus"></i> Add Another Guest
              </button>

            </div>

            <!-- Right Column: Digital Passes & Payment Settlement -->
            <div class="bg-white p-4 sm:p-5 rounded-xl border border-slate-200 shadow-2xs flex flex-col gap-4 w-full">
              
              <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <span class="text-xs font-black text-indigo-600 uppercase tracking-wider flex items-center gap-2">
                  <i class="fa-solid fa-qrcode"></i> Digital Passes & Mobile KYC
                </span>
                <span id="qr-live-status-pill" class="text-[10px] font-extrabold text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                  <i class="fa-solid fa-circle-check"></i> Live Ready
                </span>
              </div>

              <!-- Guest QR Pass Card -->
              <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 relative" id="guest-qr-pass-card">
                <div class="flex justify-between items-center mb-1.5">
                  <span class="inline-flex items-center gap-1 text-[10px] font-extrabold text-indigo-700 bg-indigo-100 px-2 py-0.5 rounded uppercase tracking-wide">
                    <i class="fa-solid fa-user"></i> <span id="pass-guest-badge">Guest #1</span>
                  </span>
                  <div class="flex items-center gap-1.5">
                    <span id="qr-timer-badge" class="text-[10px] font-mono font-bold text-amber-700 bg-amber-100/80 px-2 py-0.5 rounded flex items-center gap-1">
                      <i class="fa-regular fa-clock"></i> <span id="qr-countdown-text">05:00</span>
                    </span>
                  </div>
                </div>
                
                <div class="text-xs font-extrabold text-slate-800 leading-tight" id="pass-guest-name-text">Souvik Paul</div>
                <div class="text-[11px] text-slate-500 font-mono font-semibold mt-0.5 flex items-center gap-1">
                  <i class="fa-solid fa-phone text-[9px] text-indigo-500"></i> <span id="pass-guest-mobile-text">+91 62955 87845</span>
                </div>

                <!-- QR Container with Expiry Overlay -->
                <div class="bg-white border border-dashed border-slate-300 rounded-lg p-2.5 mt-2 flex flex-col items-center justify-center relative">
                  <div class="relative w-28 h-28 flex items-center justify-center">
                    <img id="guest-qr-image" src="https://api.qrserver.com/v1/create-qr-code/?size=110x110&data=Initializing" alt="Scan QR" class="w-28 h-28 rounded block">
                    <!-- Expired Overlay -->
                    <div id="qr-expired-overlay" class="absolute inset-0 bg-white/95 backdrop-blur-xs rounded flex flex-col items-center justify-center text-center p-2 hidden">
                      <i class="fa-solid fa-triangle-exclamation text-amber-500 text-lg mb-1"></i>
                      <div class="text-[10px] font-black text-slate-800 leading-tight">Link Expired</div>
                      <div class="text-[8px] text-slate-500 mb-1.5">5m Security Window</div>
                      <button type="button" onclick="regenerateGuestQrSession()" class="text-[9px] bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-1 px-2 rounded flex items-center gap-1 shadow-xs cursor-pointer">
                        <i class="fa-solid fa-rotate-right"></i> Refresh QR
                      </button>
                    </div>
                  </div>

                  <div class="text-[9px] font-bold text-slate-500 mt-2 flex items-center gap-1 text-center">
                    <i class="fa-solid fa-camera text-indigo-600"></i> Scan to open mobile camera & upload KYC
                  </div>
                </div>

                <!-- Actions: Copy Link & Regenerate QR -->
                <div class="flex items-center gap-1.5 mt-2">
                  <button type="button" onclick="copyGuestUploadLink()" class="flex-1 py-1 px-2 text-[10px] font-bold bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-lg flex items-center justify-center gap-1 transition-all cursor-pointer">
                    <i class="fa-regular fa-copy"></i> Copy Link
                  </button>
                  <button type="button" onclick="regenerateGuestQrSession()" class="py-1 px-2 text-[10px] font-bold bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 rounded-lg flex items-center justify-center gap-1 transition-all cursor-pointer" title="Generate New QR">
                    <i class="fa-solid fa-rotate"></i> Regenerate
                  </button>
                </div>
              </div>

              <!-- Uploaded KYC Documents Preview Gallery in Desktop Modal -->
              <div id="guest-uploaded-docs-section" class="border border-emerald-200 rounded-xl p-3 bg-emerald-50/40 hidden">
                <div class="flex items-center justify-between mb-2">
                  <span class="text-[11px] font-black text-emerald-800 uppercase tracking-wide flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-check text-emerald-600"></i> Uploaded Documents (<span id="uploaded-docs-count">0</span>)
                  </span>
                  <span class="text-[9px] text-emerald-700 font-extrabold bg-emerald-100 px-2 py-0.5 rounded-full">Auto-Attached</span>
                </div>
                <div id="guest-uploaded-docs-grid" class="grid grid-cols-3 gap-2">
                  <!-- Real-time uploaded thumbnail images appear here -->
                </div>
              </div>

              <!-- Hidden token and uploaded documents JSON storage for submission -->
              <input type="hidden" name="guest_upload_token" id="reserve-guest-upload-token" value="">
              <input type="hidden" name="uploaded_documents" id="reserve-uploaded-documents" value="[]">
              
              <!-- Payment & Advance Collection Section -->
              <div class="border-t border-slate-100 pt-3 flex flex-col gap-3">
                
                <!-- Plan Searchable Dropdown -->
                <div>
                  <label class="flex items-center justify-between text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">
                    <span><i class="fa-solid fa-list-check text-indigo-500 mr-1"></i> Meal Plan</span>
                    <span class="text-[9px] font-bold text-indigo-600 normal-case"><i class="fa-solid fa-magnifying-glass"></i> Searchable</span>
                  </label>
                  <select name="plan_id" id="plan-id-select" onchange="calculateReservationBilling()" class="pms-input-field w-full font-bold">
                    <option value="" data-price="0">-- Select Meal Plan --</option>
                    @foreach($plans ?? \App\Models\Plan::where('status', 'Active')->get() as $p)
                      <option value="{{ $p->id }}" data-price="{{ (float)($p->price ?? 0) }}" data-name="{{ $p->plan_name }}">{{ $p->plan_name }}{{ (float)($p->price ?? 0) > 0 ? ' (₹' . number_format($p->price, 2) . ')' : '' }}</option>
                    @endforeach
                  </select>
                </div>

                <!-- Add Extra Services (Searchable Multi-Add) -->
                <div id="arrival-extra-services-section" class="bg-emerald-50/40 border border-emerald-200/80 rounded-xl p-2.5 space-y-2">
                  <label class="flex items-center justify-between text-[10px] font-black text-emerald-800 uppercase tracking-wider">
                    <span><i class="fa-solid fa-bell-concierge text-emerald-600 mr-1"></i> Add Extra Services</span>
                    <span class="text-[9px] font-bold text-emerald-700 normal-case"><i class="fa-solid fa-magnifying-glass"></i> Searchable</span>
                  </label>
                  <select id="arrival-extra-service-select" class="pms-input-field w-full text-xs font-semibold">
                    <option value="">-- Search &amp; Add Extra Service --</option>
                    @foreach(\App\Models\HotelService::where('status', 'Active')->orderBy('name')->get() as $hs)
                      <option value="{{ $hs->id }}"
                              data-name="{{ $hs->name }}"
                              data-code="{{ $hs->code }}"
                              data-price="{{ (float)($hs->price ?? 0) }}">
                        {{ $hs->name }}{{ $hs->code ? ' [' . $hs->code . ']' : '' }} — ₹{{ number_format((float)($hs->price ?? 0), 2) }}
                      </option>
                    @endforeach
                  </select>
                  <div id="arrival-extra-services-list" class="space-y-1.5 hidden"></div>
                </div>

                <!-- Dynamic Calculation & Billing Breakdown Panel -->
                <div id="payment-details-container" class="flex flex-col gap-2">
                  
                  <!-- Total Gross Tariff Card -->
                  <div class="bg-slate-50 border border-slate-200 rounded-lg p-2.5">
                    <div class="flex justify-between items-center mb-0.5 text-[9px] font-black text-slate-500 uppercase tracking-wide">
                      <span>Room Tariff</span>
                      <span id="calc-nights-rate-label" class="font-mono text-slate-600">₹ 0 x 1 Night</span>
                    </div>
                    <div class="flex justify-between items-baseline">
                      <span class="text-xs font-bold text-slate-800">Total Room Tariff:</span>
                      <span id="calc-gross-display" class="text-sm font-black text-slate-900 font-mono">₹ 0.00</span>
                    </div>
                    <input type="hidden" name="total_amount" id="calc-total-amount" value="0">
                  </div>

                  <!-- Meal Plan Price Card -->
                  <div id="calc-meal-plan-card" class="hidden bg-amber-50/70 border border-amber-200 rounded-lg p-2.5 transition-all">
                    <div class="flex justify-between items-center mb-0.5 text-[9px] font-black text-amber-800 uppercase tracking-wide">
                      <span class="flex items-center gap-1"><i class="fa-solid fa-utensils text-amber-600"></i> <span id="calc-meal-plan-name">Meal Plan</span></span>
                      <span id="calc-meal-plan-rate-label" class="font-mono text-amber-700">₹ 0.00 x 1 Night</span>
                    </div>
                    <div class="flex justify-between items-baseline">
                      <span class="text-xs font-bold text-amber-900">Meal Plan Total:</span>
                      <span id="calc-meal-plan-display" class="text-xs font-black text-amber-800 font-mono">+ ₹ 0.00</span>
                    </div>
                    <input type="hidden" name="meal_plan_amount" id="calc-meal-plan-amount" value="0">
                  </div>

                  <!-- Extra Services Summary Card -->
                  <div id="calc-arrival-extra-services-card" class="hidden bg-emerald-50/70 border border-emerald-200 rounded-lg p-2.5 transition-all">
                    <div class="flex justify-between items-baseline">
                      <span class="text-xs font-bold text-emerald-900"><i class="fa-solid fa-bell-concierge text-emerald-600 mr-1"></i> Extra Services (<span id="calc-arrival-extra-count">0</span>):</span>
                      <span id="calc-arrival-extra-services-display" class="text-xs font-black text-emerald-700 font-mono">+ ₹ 0.00</span>
                    </div>
                  </div>

                  <!-- Combined Gross -->
                  <div id="calc-combined-gross-card" class="hidden bg-slate-100 border border-slate-200 rounded-lg p-2">
                    <div class="flex justify-between items-baseline">
                      <span class="text-[10px] font-black text-slate-600 uppercase tracking-wider">Gross Total (Room + Meals):</span>
                      <span id="calc-combined-gross-display" class="text-xs font-black text-slate-900 font-mono">₹ 0.00</span>
                    </div>
                  </div>

                  <!-- Discount Configuration Panel -->
                  <div class="bg-white border border-slate-200 rounded-lg p-2.5">
                    <div class="flex justify-between items-center mb-2">
                      <label class="block text-[10px] font-black text-slate-600 uppercase tracking-wider m-0">
                        <i class="fa-solid fa-tags text-indigo-500 mr-1"></i> Discount
                      </label>
                      <span id="calc-discount-val-label" class="text-xs font-black text-emerald-700 font-mono">- ₹ 0.00</span>
                    </div>

                    <!-- Discount Type Radio Selector -->
                    <div class="flex gap-2 mb-2">
                      <label id="discount-type-pct-label" class="flex-1 flex items-center justify-center gap-1.5 p-1.5 bg-indigo-50 border border-indigo-400 rounded-md text-[11px] font-extrabold text-indigo-700 cursor-pointer select-none">
                        <input type="radio" name="discount_type" value="percentage" checked onchange="onDiscountTypeChange(this.value)" class="accent-indigo-600 m-0 w-3.5 h-3.5">
                        <span>%</span>
                      </label>
                      <label id="discount-type-amt-label" class="flex-1 flex items-center justify-center gap-1.5 p-1.5 bg-white border border-slate-300 rounded-md text-[11px] font-bold text-slate-600 cursor-pointer select-none">
                        <input type="radio" name="discount_type" value="amount" onchange="onDiscountTypeChange(this.value)" class="accent-indigo-600 m-0 w-3.5 h-3.5">
                        <span>₹</span>
                      </label>
                    </div>

                    <!-- Percentage Input Box -->
                    <div id="disc-percentage-input-wrapper">
                      <div class="relative">
                        <input type="number" name="discount_percentage" id="calc-discount-percentage" oninput="calculateReservationBilling()" min="0" max="100" step="any" value="0" class="pms-input-field w-full font-mono pr-7" placeholder="Discount % (e.g. 10)">
                        <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-black text-slate-400 pointer-events-none">%</span>
                      </div>
                    </div>

                    <!-- Amount Input Box -->
                    <div id="disc-amount-input-wrapper" class="hidden">
                      <div class="relative">
                        <span class="absolute top-1/2 -translate-y-1/2 text-xs font-black text-slate-400 pointer-events-none" style="left: 11px;">₹</span>
                        <input type="number" name="discount_amount" id="calc-discount-amount" oninput="calculateReservationBilling()" min="0" step="any" value="0" class="pms-input-field w-full font-mono" style="padding-left: 28px;" placeholder="Amount in ₹ (e.g. 500)">
                      </div>
                    </div>

                    <!-- Corporate Pre-fill Notice Note -->
                    <div id="company-discount-applied-text" class="hidden text-[10px] font-bold text-emerald-700 mt-1.5 items-center gap-1">
                      <i class="fa-solid fa-building-circle-check"></i> <span id="company-discount-note">Corporate discount auto-applied</span>
                    </div>
                  </div>

                  <!-- Company Restaurant Food Discount Section (Active when Company selected) -->
                  <div id="company-food-discount-card" class="hidden bg-rose-50/70 border border-rose-300 rounded-lg p-2.5">
                    <div class="flex justify-between items-center mb-1">
                      <label class="block text-[10px] font-black text-rose-800 uppercase tracking-wider m-0">
                        <i class="fa-solid fa-utensils text-rose-600 mr-1"></i> Restaurant Food Discount
                      </label>
                      <span id="company-food-discount-badge" class="text-xs font-black text-rose-700 font-mono">0%</span>
                    </div>
                    <div class="flex justify-between items-center text-[11px]">
                      <span class="text-slate-600 font-medium">POS Food Orders Discount:</span>
                      <strong id="company-food-discount-summary-text" class="text-rose-700 font-bold">Auto-applied in POS</strong>
                    </div>
                  </div>

                  <!-- GST / Tax Configuration Panel -->
                  <div class="bg-white border border-slate-200 rounded-lg p-2.5">
                    <div class="flex justify-between items-center mb-2">
                      <label class="block text-[10px] font-black text-slate-600 uppercase tracking-wider m-0">
                        <i class="fa-solid fa-receipt text-indigo-500 mr-1"></i> GST / Tax
                      </label>
                      <span id="calc-gst-val-label" class="text-xs font-black text-indigo-700 font-mono">+ ₹ 0.00 (0%)</span>
                    </div>

                    <!-- GST Type Radio Selector -->
                    <div class="flex gap-2 mb-2">
                      <label id="gst-type-inc-label" class="flex-1 flex items-center justify-center gap-1.5 p-1.5 bg-white border border-slate-300 rounded-md text-[11px] font-bold text-slate-600 cursor-pointer select-none">
                        <input type="radio" name="gst_type" value="inclusive" onchange="onGstTypeChange(this.value)" class="accent-indigo-600 m-0 w-3.5 h-3.5">
                        <span>Inc. GST</span>
                      </label>
                      <label id="gst-type-excl-label" class="flex-1 flex items-center justify-center gap-1.5 p-1.5 bg-indigo-50 border border-indigo-400 rounded-md text-[11px] font-extrabold text-indigo-700 cursor-pointer select-none">
                        <input type="radio" name="gst_type" value="exclusive" checked onchange="onGstTypeChange(this.value)" class="accent-indigo-600 m-0 w-3.5 h-3.5">
                        <span>Excl. GST</span>
                      </label>
                    </div>

                    @php
                      $defaultRoomGst = (float)\App\Models\AppSetting::get('default_gst_room', 12.00);
                    @endphp
                    <div>
                      <select name="gst_percentage_id" id="calc-gst-rate" onchange="calculateReservationBilling()" class="pms-input-field w-full font-mono font-bold cursor-pointer">
                        <option value="" data-rate="0" {{ $defaultRoomGst == 0 ? 'selected' : '' }}>0% (No GST / Exempted)</option>
                        @foreach($gstPercentages ?? \App\Models\GstPercentage::where('status', 'Active')->orderBy('gst_percentage', 'asc')->get() as $gst)
                          @if((float)$gst->gst_percentage > 0)
                            <option value="{{ $gst->id }}" data-rate="{{ (float)$gst->gst_percentage }}" {{ (float)$gst->gst_percentage == $defaultRoomGst ? 'selected' : '' }}>
                              {{ rtrim(rtrim(number_format($gst->gst_percentage, 2), '0'), '.') }}% GST
                            </option>
                          @endif
                        @endforeach
                      </select>
                    </div>

                    <input type="hidden" name="gst_percentage" id="calc-gst-percentage" value="0">
                    <input type="hidden" name="gst_amount" id="calc-gst-amount" value="0">
                  </div>

                  <!-- Net Payable Amount -->
                  <div class="bg-linear-to-r from-indigo-50 to-emerald-50 border border-indigo-200 rounded-lg p-2.5 flex justify-between items-center">
                    <span class="text-[10px] font-black text-indigo-700 uppercase tracking-wider">Payable Amount:</span>
                    <span id="calc-payable-display" class="text-sm font-black text-indigo-800 font-mono">₹ 0.00</span>
                    <input type="hidden" name="payable_amount" id="calc-payable-amount" value="0">
                  </div>

                  <!-- Company Food Allowance Card (Tracking) -->
                  <div id="calc-food-advance-card" class="hidden bg-emerald-50 border border-emerald-300 rounded-lg p-2.5 flex justify-between items-center">
                    <div class="flex items-center gap-1.5">
                      <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                      <div>
                        <span class="block text-[10px] font-black text-emerald-800 uppercase tracking-wider">Food (Company Allowance):</span>
                        <span class="block text-[9px] text-emerald-600 font-semibold">POS food orders auto-deducted</span>
                      </div>
                    </div>
                    <span id="calc-food-advance-display" class="text-xs font-black text-emerald-800 font-mono">₹ 0.00</span>
                  </div>

                  <!-- Advance Amount Input -->
                  <div>
                    <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Advance Amount (₹)</label>
                    <input type="number" name="advance_amount" id="payment-advance-amount" oninput="calculateReservationBilling()" min="0" step="any" class="pms-input-field w-full font-mono font-bold" placeholder="0.00">
                  </div>

                  <!-- Payment Type (Moved below Advance Amount) -->
                  <div>
                    <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Payment Type</label>
                    <select name="payment_mode_id" id="payment-type-select" onchange="togglePaymentFields(this)" class="pms-input-field w-full font-bold">
                      <option value="None" selected>None</option>
                      @foreach($paymentModes ?? \App\Models\PaymentMode::where('status', 'Active')->get() as $pm)
                        <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                      @endforeach
                    </select>
                  </div>

                  <!-- Remaining / Balance Amount Display -->
                  <div id="calc-balance-box" class="bg-slate-50 border border-slate-200 rounded-lg p-2.5 flex justify-between items-center">
                    <span class="text-[10px] font-black text-slate-600 uppercase tracking-wider">Remaining Amount:</span>
                    <span id="calc-balance-display" class="text-sm font-black text-slate-800 font-mono">₹ 0.00</span>
                    <input type="hidden" name="balance" id="calc-balance-amount" value="0">
                  </div>

                  <!-- Remarks -->
                  <div>
                    <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Remarks</label>
                    <input type="text" name="payment_remarks" id="payment-remarks" class="pms-input-field w-full" placeholder="Transaction ID, UPI Ref, or Notes">
                  </div>

                </div>

              </div>
              
              <div class="w-full mt-auto pt-2 flex flex-col gap-2">
                <button type="submit" id="reserve-submit-btn" class="btn-ui-success w-full h-11 justify-center text-xs font-black rounded-xl shadow-md">
                  <i class="fa-solid fa-key"></i> Complete Check-In
                </button>
                <button type="button" class="btn-ui-secondary w-full h-9 justify-center text-xs font-bold rounded-xl" onclick="closeModal('reserve-modal')">
                  Cancel
                </button>
              </div>
            </div>

          </div>
        </form>
      </div>
    </div>
  </div>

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
