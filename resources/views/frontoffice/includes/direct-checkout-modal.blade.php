@php $isPage = $isPage ?? false; @endphp
<!-- ========================================================================= -->
<!-- DIRECT CHECKOUT & SETTLEMENT {{ $isPage ? 'PAGE' : 'MODAL' }}              -->
<!-- ========================================================================= -->
@if($isPage)
<main class="flex-1 w-full max-w-full p-2.5 sm:p-4 lg:p-5 flex flex-col gap-4 overflow-x-hidden pms-main-viewport">
  <div class="w-full flex flex-col gap-4 min-w-0 pms-page-container">
    <div class="bg-white rounded-2xl shadow-xs border border-slate-200/90 w-full flex flex-col min-w-0">
@else
<div class="fixed inset-0 z-[65] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-2 sm:p-4 hidden" id="direct-checkout-modal">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200/90 w-full max-w-6xl h-[95vh] sm:h-[90vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-150">
@endif

    <!-- Modal / Page Header -->
    <div class="bg-white border-b border-slate-200 px-3.5 py-3 sm:px-6 sm:py-3.5 flex justify-between items-center gap-2 shrink-0 {{ $isPage ? 'rounded-t-2xl' : '' }}">
      <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
        @if($isPage)
          <a href="{{ route('frontoffice.checkout') }}" class="w-8 h-8 sm:w-9 sm:h-9 rounded-lg bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-xs text-slate-700 shrink-0 transition-colors" title="Back to Checkout">
            <i class="fa-solid fa-arrow-left"></i>
          </a>
        @else
          <div class="w-9 h-9 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-sm text-slate-700 shrink-0">
            <i class="fa-solid fa-bolt"></i>
          </div>
        @endif
        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-2 flex-wrap">
            <h3 class="text-sm sm:text-lg font-bold text-slate-900 tracking-tight m-0 leading-tight">Direct Checkout &amp; Settlement</h3>
            <span id="dcm-header-status-badge" class="hidden text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 uppercase tracking-wide shrink-0">-</span>
          </div>
          <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5 m-0 leading-snug">
            Instant lookup by Room, Booking #, or Phone &bull; Complete Stay, POS, Room Services &amp; GST Settlement
          </p>
        </div>
      </div>
      @if($isPage)
        <a href="{{ route('frontoffice.checkout') }}" class="hidden sm:inline-flex px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold items-center gap-1.5 transition-colors shrink-0 ml-2">
          <i class="fa-solid fa-arrow-left text-slate-400"></i>
          <span>Back to Checkout</span>
        </a>
      @else
        <button type="button" onclick="closeDirectCheckoutModal()" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-lg transition-colors cursor-pointer leading-none border-none shrink-0 ml-2" title="Close">
          &times;
        </button>
      @endif
    </div>

    <!-- Search Controls Bar (Radios + Input) -->
    <div class="bg-slate-50/70 border-b border-slate-200 px-3.5 py-3 sm:px-6 shrink-0 space-y-2.5">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
        <!-- Search Type Radios -->
        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2" role="radiogroup" aria-label="Search booking by">
          <span class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mr-1">Search By:</span>

          <label class="dcm-radio-pill inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer transition-colors bg-slate-800 border-slate-800 text-white">
            <input type="radio" name="dcm_search_by" value="room" checked onchange="onDcmSearchTypeChange(this.value)" class="accent-slate-800 cursor-pointer hidden">
            <i class="fa-solid fa-door-open text-[11px]"></i>
            <span>Room Number</span>
          </label>

          <label class="dcm-radio-pill inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer transition-colors bg-white border-slate-200 text-slate-700 hover:bg-slate-100">
            <input type="radio" name="dcm_search_by" value="booking" onchange="onDcmSearchTypeChange(this.value)" class="accent-slate-800 cursor-pointer hidden">
            <i class="fa-solid fa-receipt text-[11px]"></i>
            <span>Booking Number</span>
          </label>

          <label class="dcm-radio-pill inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer transition-colors bg-white border-slate-200 text-slate-700 hover:bg-slate-100">
            <input type="radio" name="dcm_search_by" value="phone" onchange="onDcmSearchTypeChange(this.value)" class="accent-slate-800 cursor-pointer hidden">
            <i class="fa-solid fa-phone text-[11px]"></i>
            <span>Phone Number</span>
          </label>
        </div>

        <!-- Search Input & Submit Button -->
        <div class="flex items-center gap-2 w-full lg:flex-1 lg:max-w-md min-w-0">
          <div class="relative flex-1 min-w-0">
            <i id="dcm-search-input-icon" class="fa-solid fa-door-open absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
            <input type="text"
                   id="dcm-search-input"
                   placeholder="Enter Room Number (e.g. 105)..."
                   oninput="onDcmSearchInputDebounce(this.value)"
                   onkeydown="if(event.key==='Enter'){event.preventDefault(); performDirectCheckoutLookup();}"
                   autocomplete="off"
                   class="w-full pl-9 pr-8 py-1.5 rounded-lg border border-slate-200 bg-white text-xs sm:text-sm font-semibold text-slate-800 placeholder-slate-400 focus:outline-none focus:border-slate-400 transition-colors">
            <button type="button" id="dcm-clear-search-btn" onclick="clearDcmSearch()" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs cursor-pointer" title="Clear">
              <i class="fa-solid fa-xmark"></i>
            </button>
          </div>
          <button type="button" onclick="performDirectCheckoutLookup()" id="dcm-search-btn" class="px-3.5 sm:px-4 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap shrink-0 flex items-center gap-1.5">
            <i class="fa-solid fa-magnifying-glass"></i>
            <span>Find</span>
          </button>
        </div>
      </div>

      <!-- Multiple Matches Switcher (visible if >1 bookings match) -->
      <div id="dcm-matches-bar" class="hidden pt-1 border-t border-slate-200/80 flex items-center gap-1.5 overflow-x-auto scrollbar-none">
        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider shrink-0">Matches:</span>
        <div id="dcm-matches-list" class="flex items-center gap-1.5"></div>
      </div>
    </div>

    <!-- Body Container (natural flow on Page, scrollable container on Modal) -->
    <div class="{{ $isPage ? 'p-3 sm:p-4 lg:p-5 bg-slate-50/40 min-w-0' : 'flex-1 min-h-0 overflow-y-auto p-3 sm:p-5 bg-slate-50/40 overscroll-contain' }}" id="dcm-body-scroll">

      <!-- Initial Prompt State -->
      <div id="dcm-initial-state" class="h-full min-h-[260px] flex flex-col items-center justify-center text-center px-4 py-10">
        <div class="w-14 h-14 rounded-xl bg-slate-100 border border-slate-200 text-slate-500 flex items-center justify-center text-xl mb-3">
          <i class="fa-solid fa-magnifying-glass-dollar"></i>
        </div>
        <h4 class="text-sm sm:text-base font-bold text-slate-800 m-0">Enter Room, Booking #, or Phone Number</h4>
        <p class="text-xs text-slate-500 max-w-md mt-1.5 m-0">
          Select a search option above and type the guest's Room Number, Booking Number, or Phone Number to load complete stay details, Room Services, POS Food bills, and GST Settlement breakdown.
        </p>
      </div>

      <!-- Loading Skeleton -->
      <div id="dcm-loading-state" class="hidden grid grid-cols-1 lg:grid-cols-12 gap-4 py-2">
        <div class="lg:col-span-7 space-y-3">
          <div class="h-28 bg-slate-200/80 rounded-2xl animate-pulse"></div>
          <div class="h-36 bg-slate-200/80 rounded-2xl animate-pulse"></div>
          <div class="h-32 bg-slate-200/80 rounded-2xl animate-pulse"></div>
        </div>
        <div class="lg:col-span-5 space-y-3">
          <div class="h-64 bg-slate-200/80 rounded-2xl animate-pulse"></div>
          <div class="h-44 bg-slate-200/80 rounded-2xl animate-pulse"></div>
        </div>
      </div>

      <!-- Not Found / Error State -->
      <div id="dcm-error-state" class="hidden h-full min-h-[240px] flex flex-col items-center justify-center text-center px-4 py-10">
        <div class="w-14 h-14 rounded-full bg-amber-50 border border-amber-200 text-amber-500 flex items-center justify-center text-xl mb-3">
          <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <h4 class="text-sm font-extrabold text-slate-800 m-0" id="dcm-error-title">No Reservation Found</h4>
        <p class="text-xs text-slate-500 max-w-md mt-1 m-0" id="dcm-error-desc">Please verify the room number, booking number, or phone number and try again.</p>
      </div>

      <!-- Loaded 2-Column Content (Left: Whole Details, Right: Settlement & GST Breakdown) -->
      <div id="dcm-loaded-content" class="hidden grid grid-cols-1 lg:grid-cols-12 gap-4 items-start w-full min-w-0">

        <!-- LEFT SIDE (7 Cols): Guest, Rooms, Room Services, POS Food, Other History -->
        <div class="lg:col-span-7 min-w-0 w-full space-y-3.5" id="dcm-left-details">
          <!-- Populated dynamically via JS -->
        </div>

        <!-- RIGHT SIDE (5 Cols): Total Costing Breakdown, GSTs, & Settlement Action -->
        <div class="lg:col-span-5 min-w-0 w-full space-y-3.5 {{ $isPage ? 'lg:sticky lg:top-28' : 'lg:sticky lg:top-0' }}" id="dcm-right-settlement">
          <!-- Populated dynamically via JS -->
        </div>

      </div>
    </div>

    <!-- Modal Footer -->
    <div class="bg-white border-t border-slate-200 px-3.5 py-2.5 sm:px-6 flex flex-wrap items-center justify-between gap-2 shrink-0 {{ $isPage ? 'rounded-b-2xl' : '' }}">
      <div class="text-[11px] font-semibold text-slate-500 flex items-center gap-1.5 truncate">
        <i class="fa-solid fa-shield-check text-emerald-600"></i>
        <span>Live Folio & GST Verified Settlement</span>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" id="dcm-footer-print-btn" onclick="printDirectCheckoutInvoice()" class="hidden px-3.5 py-1.5 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold cursor-pointer transition-colors items-center gap-1.5">
          <i class="fa-solid fa-print"></i> Print Bill
        </button>
        @if($isPage)
          <a href="{{ route('frontoffice.checkout') }}" class="px-3.5 py-1.5 rounded-lg border border-slate-200 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
            Back to Checkout
          </a>
        @else
          <button type="button" onclick="closeDirectCheckoutModal()" class="px-3.5 py-1.5 rounded-lg border border-slate-200 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer transition-colors">
            Close
          </button>
        @endif
      </div>
    </div>

  </div>
@if($isPage)
  </div>
</main>
@else
</div>
@endif

<script>
  const DCM_IS_PAGE = {{ $isPage ? 'true' : 'false' }};
  let dcmActiveFolio = null;
  let dcmSearchTimer = null;

  function dcmEscape(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function dcmFormatINR(val) {
    const num = Number(val || 0);
    return '₹ ' + num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function openDirectCheckoutModal() {
    const modal = document.getElementById('direct-checkout-modal');
    if (!modal) return;
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';

    setTimeout(() => {
      const inp = document.getElementById('dcm-search-input');
      if (inp) inp.focus();
    }, 100);
  }

  function closeDirectCheckoutModal() {
    const modal = document.getElementById('direct-checkout-modal');
    if (modal) modal.classList.add('hidden');
    document.body.style.overflow = '';
  }

  function onDcmSearchTypeChange(type) {
    // Update radio pill styles
    document.querySelectorAll('.dcm-radio-pill').forEach(pill => {
      const radio = pill.querySelector('input[type="radio"]');
      if (radio && radio.checked) {
        pill.className = 'dcm-radio-pill inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer transition-colors bg-slate-800 border-slate-800 text-white';
      } else {
        pill.className = 'dcm-radio-pill inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer transition-colors bg-white border-slate-200 text-slate-700 hover:bg-slate-100';
      }
    });

    const input = document.getElementById('dcm-search-input');
    const icon = document.getElementById('dcm-search-input-icon');
    if (type === 'room') {
      input.placeholder = 'Enter Room Number (e.g. 105)...';
      icon.className = 'fa-solid fa-door-open absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none';
    } else if (type === 'booking') {
      input.placeholder = 'Enter Booking / Reserve # (e.g. 863\\2026-2027)...';
      icon.className = 'fa-solid fa-receipt absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none';
    } else {
      input.placeholder = 'Enter Guest Phone Number (e.g. 9876543210)...';
      icon.className = 'fa-solid fa-phone absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none';
    }

    input.focus();
    if (input.value.trim().length > 0) {
      performDirectCheckoutLookup();
    }
  }

  function onDcmSearchInputDebounce(val) {
    const clearBtn = document.getElementById('dcm-clear-search-btn');
    if (clearBtn) {
      clearBtn.classList.toggle('hidden', !val || val.trim().length === 0);
    }

    if (dcmSearchTimer) clearTimeout(dcmSearchTimer);
    const trimmed = (val || '').trim();
    if (!trimmed) {
      showDcmState('initial');
      return;
    }

    const by = document.querySelector('input[name="dcm_search_by"]:checked')?.value || 'room';
    const minLen = by === 'phone' ? 4 : 2;
    if (trimmed.length >= minLen) {
      dcmSearchTimer = setTimeout(() => {
        performDirectCheckoutLookup();
      }, 450);
    }
  }

  function clearDcmSearch() {
    const input = document.getElementById('dcm-search-input');
    if (input) {
      input.value = '';
      input.focus();
    }
    document.getElementById('dcm-clear-search-btn')?.classList.add('hidden');
    document.getElementById('dcm-matches-bar')?.classList.add('hidden');
    document.getElementById('dcm-header-status-badge')?.classList.add('hidden');
    document.getElementById('dcm-footer-print-btn')?.classList.add('hidden');
    dcmActiveFolio = null;
    showDcmState('initial');
  }

  function showDcmState(state) {
    document.getElementById('dcm-initial-state').classList.toggle('hidden', state !== 'initial');
    document.getElementById('dcm-loading-state').classList.toggle('hidden', state !== 'loading');
    document.getElementById('dcm-error-state').classList.toggle('hidden', state !== 'error');
    document.getElementById('dcm-loaded-content').classList.toggle('hidden', state !== 'loaded');
  }

  async function performDirectCheckoutLookup(bookingIdOverride = null) {
    if (dcmSearchTimer) clearTimeout(dcmSearchTimer);

    const by = document.querySelector('input[name="dcm_search_by"]:checked')?.value || 'room';
    const query = (document.getElementById('dcm-search-input')?.value || '').trim();

    if (!bookingIdOverride && !query) {
      showDcmState('initial');
      return;
    }

    showDcmState('loading');
    const searchBtn = document.getElementById('dcm-search-btn');
    if (searchBtn) {
      searchBtn.disabled = true;
      searchBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
    }

    try {
      let url;
      if (bookingIdOverride) {
        url = `{{ url('front-office/checkout') }}/${bookingIdOverride}/details`;
      } else {
        url = `{{ route('frontoffice.checkout.lookup') }}?by=${encodeURIComponent(by)}&query=${encodeURIComponent(query)}`;
      }

      const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
      const data = await res.json().catch(() => null);

      if (!res.ok || !data?.success || !data?.folio) {
        document.getElementById('dcm-error-title').textContent = 'No Matching Reservation';
        document.getElementById('dcm-error-desc').textContent = data?.message || 'Could not find any reservation matching your input.';
        document.getElementById('dcm-header-status-badge')?.classList.add('hidden');
        document.getElementById('dcm-footer-print-btn')?.classList.add('hidden');
        if (!bookingIdOverride) {
          document.getElementById('dcm-matches-bar')?.classList.add('hidden');
        }
        dcmActiveFolio = null;
        showDcmState('error');
        return;
      }

      dcmActiveFolio = data.folio;
      if (!bookingIdOverride) {
        renderDcmMatchesBar(data.matches || [], dcmActiveFolio.id);
      } else {
        highlightDcmMatchPill(dcmActiveFolio.id);
      }

      renderDirectCheckoutView(dcmActiveFolio);
      showDcmState('loaded');
    } catch (err) {
      console.error('Direct checkout lookup error:', err);
      document.getElementById('dcm-error-title').textContent = 'Lookup Failed';
      document.getElementById('dcm-error-desc').textContent = err.message || 'Network or server error occurred.';
      showDcmState('error');
    } finally {
      if (searchBtn) {
        searchBtn.disabled = false;
        searchBtn.innerHTML = '<i class="fa-solid fa-magnifying-glass"></i><span>Find</span>';
      }
    }
  }

  function renderDcmMatchesBar(matches, activeId) {
    const bar = document.getElementById('dcm-matches-bar');
    const list = document.getElementById('dcm-matches-list');
    if (!bar || !list) return;

    if (!matches || matches.length <= 1) {
      bar.classList.add('hidden');
      list.innerHTML = '';
      return;
    }

    bar.classList.remove('hidden');
    list.innerHTML = matches.map(m => {
      const isActive = m.id === activeId;
      return `
        <button type="button"
                data-match-id="${m.id}"
                onclick="performDirectCheckoutLookup(${m.id})"
                class="dcm-match-pill px-2.5 py-1 rounded-lg text-[11px] font-bold border whitespace-nowrap cursor-pointer transition-all ${isActive ? 'bg-rose-600 text-white border-rose-600 shadow-2xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'}">
          <span>${dcmEscape(m.reserve_id)}</span>
          <span class="opacity-80">(${dcmEscape(m.rooms)} &bull; ${dcmEscape(m.guest_name)})</span>
        </button>
      `;
    }).join('');
  }

  function highlightDcmMatchPill(activeId) {
    document.querySelectorAll('.dcm-match-pill').forEach(btn => {
      const id = Number(btn.getAttribute('data-match-id'));
      if (id === Number(activeId)) {
        btn.className = 'dcm-match-pill px-2.5 py-1 rounded-lg text-[11px] font-bold border whitespace-nowrap cursor-pointer transition-all bg-rose-600 text-white border-rose-600 shadow-2xs';
      } else {
        btn.className = 'dcm-match-pill px-2.5 py-1 rounded-lg text-[11px] font-bold border whitespace-nowrap cursor-pointer transition-all bg-white text-slate-700 border-slate-200 hover:bg-slate-100';
      }
    });
  }

  function renderDirectCheckoutView(f) {
    const badge = document.getElementById('dcm-header-status-badge');
    if (badge) {
      badge.textContent = `${f.reserve_id} • ${f.status}`;
      badge.classList.remove('hidden');
    }

    const printBtn = document.getElementById('dcm-footer-print-btn');
    if (printBtn) {
      printBtn.classList.remove('hidden');
      printBtn.classList.add('inline-flex');
    }

    renderDcmLeftDetails(f);
    renderDcmRightSettlement(f);
  }

  function renderDcmLeftDetails(f) {
    const container = document.getElementById('dcm-left-details');
    if (!container) return;

    const pg = f.primary_guest || {};
    const rooms = f.rooms || [];
    const orders = f.room_service_orders || [];
    const extraServices = orders.filter(o => o.order_type === 'extra_service' && o.order_status !== 'Cancelled');
    const foodOrders = orders.filter(o => o.order_type !== 'extra_service' && o.order_status !== 'Cancelled');
    const settlements = f.settlements_history || [];
    const transfers = f.room_transfers || [];

    // 1. Primary Guest Card
    const companyHtml = f.company ? `
      <div class="mt-2.5 pt-2.5 border-t border-slate-100 flex flex-wrap items-center gap-3 text-[11px] bg-indigo-50/60 px-2.5 py-2 rounded-lg border border-indigo-100 min-w-0">
        <span class="font-extrabold text-indigo-800 break-words"><i class="fa-solid fa-building mr-1.5"></i>${dcmEscape(f.company.name)}</span>
        <span class="font-mono text-indigo-700 break-all">GSTIN: <b>${dcmEscape(f.company.gstin || 'N/A')}</b></span>
      </div>
    ` : '';

    const guestHtml = `
      <div class="bg-white border border-slate-200/90 rounded-2xl p-3.5 sm:p-4 shadow-2xs min-w-0">
        <div class="flex items-center justify-between gap-2 pb-2.5 mb-2.5 border-b border-slate-100 min-w-0">
          <div class="flex items-center gap-2 min-w-0 flex-1">
            <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-sm shrink-0">
              <i class="fa-solid fa-user-tie"></i>
            </span>
            <div class="min-w-0 flex-1">
              <h4 class="text-xs sm:text-sm font-black text-slate-800 m-0 truncate">${dcmEscape(pg.name || 'Guest')}</h4>
              <div class="text-[11px] text-slate-500 font-mono truncate">
                Booking: <b class="text-indigo-600">${dcmEscape(f.reserve_id)}</b>
                ${f.settle_number ? ` &bull; Settle #: <b>${dcmEscape(f.settle_number)}</b>` : ''}
              </div>
            </div>
          </div>
          <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wide shrink-0 ${
            f.status === 'Checked Out' ? 'bg-slate-100 text-slate-700 border border-slate-200' :
            f.status === 'Settlement Done' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
            'bg-indigo-50 text-indigo-700 border border-indigo-200'
          }">${dcmEscape(f.status)}</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5 text-xs">
          <div class="min-w-0">
            <div class="text-[10px] font-bold text-slate-400 uppercase">Mobile</div>
            <div class="font-mono font-bold text-slate-700 mt-0.5 break-all">${dcmEscape(pg.mobile || 'N/A')}</div>
          </div>
          <div class="min-w-0">
            <div class="text-[10px] font-bold text-slate-400 uppercase">City / Address</div>
            <div class="font-semibold text-slate-700 mt-0.5 truncate" title="${dcmEscape(pg.address || pg.city)}">${dcmEscape(pg.city || pg.address || 'N/A')}</div>
          </div>
          <div class="min-w-0">
            <div class="text-[10px] font-bold text-slate-400 uppercase">ID Proof</div>
            <div class="font-semibold text-slate-700 mt-0.5 truncate">${dcmEscape(pg.id_card_type || 'ID')}: ${dcmEscape(pg.id_card_number || 'N/A')}</div>
          </div>
          <div class="min-w-0">
            <div class="text-[10px] font-bold text-slate-400 uppercase">Check-In</div>
            <div class="font-mono font-bold text-emerald-700 mt-0.5">${dcmEscape(f.checkin_date_fmt)} <span class="text-[10px] text-slate-400">${dcmEscape(f.checkin_time_fmt)}</span></div>
          </div>
          <div class="min-w-0">
            <div class="text-[10px] font-bold text-slate-400 uppercase">Check-Out</div>
            <div class="font-mono font-bold text-rose-700 mt-0.5">${dcmEscape(f.checkout_date_fmt)} <span class="text-[10px] text-slate-400">${dcmEscape(f.checkout_time_fmt)}</span></div>
          </div>
          <div class="min-w-0">
            <div class="text-[10px] font-bold text-slate-400 uppercase">Duration & Plan</div>
            <div class="font-bold text-slate-700 mt-0.5 break-words">${f.total_nights} Night(s) &bull; ${dcmEscape(f.plan_name)}</div>
          </div>
        </div>
        ${companyHtml}
      </div>
    `;

    // 2. Rooms & Occupants Card
    const roomsListHtml = rooms.length > 0 ? rooms.map(rm => {
      const occs = (rm.occupants || []).map(o => `
        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-semibold">
          <i class="fa-solid fa-user text-slate-400 text-[9px]"></i> ${dcmEscape(o.name)}
        </span>
      `).join('');
      return `
        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2 min-w-0">
          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="px-2 py-0.5 rounded-lg bg-indigo-600 text-white font-mono font-black text-xs shrink-0">R${dcmEscape(rm.room_number)}</span>
              <span class="text-xs font-extrabold text-slate-800">${dcmEscape(rm.category)}</span>
              <span class="text-[11px] text-slate-500 break-words">Floor ${dcmEscape(rm.floor)} &bull; ${dcmEscape(rm.bedding || '')}</span>
            </div>
            ${occs ? `<div class="mt-1.5 flex flex-wrap gap-1">${occs}</div>` : ''}
          </div>
          <div class="text-left sm:text-right shrink-0">
            <div class="font-mono font-black text-xs text-slate-800">${dcmFormatINR(rm.rate)}<span class="text-[10px] font-normal text-slate-500">/night</span></div>
            <div class="text-[10px] font-bold ${rm.is_checked_out ? 'text-slate-400' : 'text-emerald-600'}">${rm.is_checked_out ? 'Checked Out' : 'Active'}</div>
          </div>
        </div>
      `;
    }).join('') : `<div class="text-xs text-slate-400 italic">No rooms assigned yet.</div>`;

    const roomsCardHtml = `
      <div class="bg-white border border-slate-200/90 rounded-2xl p-3.5 sm:p-4 shadow-2xs">
        <div class="flex items-center justify-between pb-2 mb-2.5 border-b border-slate-100">
          <h5 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 flex items-center gap-1.5">
            <i class="fa-solid fa-bed text-indigo-500"></i> Room Details (${rooms.length})
          </h5>
          <span class="text-[11px] font-bold text-slate-500">${f.total_guests_count || 1} Guest(s)</span>
        </div>
        <div class="space-y-2">${roomsListHtml}</div>
      </div>
    `;

    // 3. Room Services / Extra Services Card
    const extraRowsHtml = extraServices.length > 0 ? extraServices.map(o => `
      <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-start justify-between gap-2 text-xs">
        <div class="min-w-0">
          <div class="flex items-center gap-1.5 flex-wrap">
            <span class="font-mono font-bold text-indigo-700">#${dcmEscape(o.order_number)}</span>
            <span class="text-[10px] text-slate-400">${dcmEscape(o.date)}</span>
            <span class="px-1.5 py-0.2 rounded text-[9px] font-bold ${o.payment_status === 'Charged to Room Folio' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'}">${dcmEscape(o.payment_status)}</span>
          </div>
          <div class="text-[11px] text-slate-700 font-medium mt-0.5">${dcmEscape(o.items_summary || 'Room Service')}</div>
        </div>
        <div class="font-mono font-black text-slate-800 shrink-0">${dcmFormatINR(o.total_amount)}</div>
      </div>
    `).join('') : `<div class="text-xs text-slate-400 py-2 text-center">No extra room service charges recorded.</div>`;

    const extraCardHtml = `
      <div class="bg-white border border-slate-200/90 rounded-2xl p-3.5 sm:p-4 shadow-2xs">
        <div class="flex items-center justify-between pb-2 mb-2.5 border-b border-slate-100">
          <h5 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 flex items-center gap-1.5">
            <i class="fa-solid fa-bell-concierge text-amber-500"></i> Room & Extra Services (${extraServices.length})
          </h5>
          <span class="font-mono text-xs font-black text-slate-800">${dcmFormatINR(f.total_extra_services_amount)}</span>
        </div>
        <div class="${DCM_IS_PAGE ? 'space-y-2' : 'space-y-2 max-h-48 overflow-y-auto pr-1'}">${extraRowsHtml}</div>
      </div>
    `;

    // 4. POS / Food Orders Card
    const fa = f.food_advance || {};
    const foodAdvBanner = fa.has_food_advance ? `
      <div class="mb-2 p-2 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] flex flex-wrap items-center justify-between gap-2">
        <span class="font-bold text-emerald-800"><i class="fa-solid fa-utensils mr-1"></i>Food Advance Deposit: <b>${dcmFormatINR(fa.advance_amount)}</b></span>
        <span class="font-mono font-bold text-emerald-700">Used: ${dcmFormatINR(fa.used_from_advance)} &bull; Unused Credit: ${dcmFormatINR(fa.unused_advance)}</span>
      </div>
    ` : '';

    const foodRowsHtml = foodOrders.length > 0 ? foodOrders.map(o => `
      <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-start justify-between gap-2 text-xs">
        <div class="min-w-0">
          <div class="flex items-center gap-1.5 flex-wrap">
            <span class="font-mono font-bold text-emerald-700">#${dcmEscape(o.order_number)}</span>
            ${o.table_number ? `<span class="px-1.5 py-0.2 rounded bg-slate-200 text-slate-700 text-[9px] font-bold">Table ${dcmEscape(o.table_number)}</span>` : ''}
            <span class="text-[10px] text-slate-400">${dcmEscape(o.date)}</span>
            <span class="px-1.5 py-0.2 rounded text-[9px] font-bold ${o.payment_status === 'Charged to Room Folio' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'}">${dcmEscape(o.payment_status)}</span>
          </div>
          <div class="text-[11px] text-slate-700 font-medium mt-0.5">${dcmEscape(o.items_summary || 'POS Order')}</div>
          <div class="text-[10px] text-slate-400 font-mono mt-0.5">
            Sub: ${dcmFormatINR(o.subtotal)} ${o.discount_amount > 0 ? `&bull; Disc: -${dcmFormatINR(o.discount_amount)}` : ''} ${o.tax_amount > 0 ? `&bull; Tax: ${dcmFormatINR(o.tax_amount)}` : ''}
          </div>
        </div>
        <div class="font-mono font-black text-slate-800 shrink-0">${dcmFormatINR(o.total_amount)}</div>
      </div>
    `).join('') : `<div class="text-xs text-slate-400 py-2 text-center">No POS / In-Room Dining food orders recorded.</div>`;

    const foodCardHtml = `
      <div class="bg-white border border-slate-200/90 rounded-2xl p-3.5 sm:p-4 shadow-2xs">
        <div class="flex items-center justify-between pb-2 mb-2.5 border-b border-slate-100">
          <h5 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 flex items-center gap-1.5">
            <i class="fa-solid fa-utensils text-emerald-600"></i> POS & Dining Food Orders (${foodOrders.length})
          </h5>
          <span class="font-mono text-xs font-black text-slate-800">${dcmFormatINR(f.total_food_amount)}</span>
        </div>
        ${foodAdvBanner}
        <div class="${DCM_IS_PAGE ? 'space-y-2' : 'space-y-2 max-h-48 overflow-y-auto pr-1'}">${foodRowsHtml}</div>
      </div>
    `;

    // 5. Others: Previous Settlements, Transfers & Remarks
    let othersHtml = '';
    if (settlements.length > 0 || transfers.length > 0 || (f.payment_remarks && f.payment_remarks !== 'None')) {
      const stlRows = settlements.map(s => `
        <div class="flex items-center justify-between text-[11px] py-1 border-b border-slate-100 last:border-0">
          <div>
            <span class="font-mono font-bold text-slate-700">${dcmEscape(s.settlement_number)}</span>
            <span class="text-slate-400 ml-1">(${dcmEscape(s.payment_mode)} &bull; ${dcmEscape(s.date)})</span>
          </div>
          <span class="font-mono font-bold text-emerald-700">${dcmFormatINR(s.paid_amount)}</span>
        </div>
      `).join('');

      const trfRows = transfers.map(t => `
        <div class="text-[11px] py-1 text-slate-600 border-b border-slate-100 last:border-0">
          <i class="fa-solid fa-right-left text-indigo-500 mr-1"></i>
          Swapped <b>R${dcmEscape(String(t.from_room || '').replace(/^r/i, ''))}</b> &rarr; <b>R${dcmEscape(String(t.to_room || '').replace(/^r/i, ''))}</b> (${dcmEscape(t.transfer_date || t.date || 'N/A')})
        </div>
      `).join('');

      othersHtml = `
        <div class="bg-white border border-slate-200/90 rounded-2xl p-3.5 sm:p-4 shadow-2xs">
          <h5 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2 mb-2 border-b border-slate-100 flex items-center gap-1.5">
            <i class="fa-solid fa-clock-rotate-left text-slate-500"></i> Payments History & Other Info
          </h5>
          ${stlRows ? `<div class="mb-2">${stlRows}</div>` : ''}
          ${trfRows ? `<div class="mb-2">${trfRows}</div>` : ''}
          ${f.payment_remarks && f.payment_remarks !== 'None' ? `<div class="text-[11px] text-slate-600 bg-slate-50 p-2 rounded-lg"><b>Remarks:</b> ${dcmEscape(f.payment_remarks)}</div>` : ''}
        </div>
      `;
    }

    container.innerHTML = guestHtml + roomsCardHtml + extraCardHtml + foodCardHtml + othersHtml;
  }

  function renderDcmRightSettlement(f) {
    const container = document.getElementById('dcm-right-settlement');
    if (!container) return;

    const gstPct = Number(f.gst_percentage || 0);
    const gstAmt = Number(f.gst_amount || 0);
    const halfGst = gstAmt / 2;
    const gstTypeLabel = f.gst_type === 'inclusive' ? 'Inclusive' : 'Exclusive';

    const roomGross = Number(f.room_total_amount || 0);
    const planPrice = Number(f.plan_price || 0);
    const roomDisc = Number(f.discount_amount || 0);
    const roomPayable = Number(f.room_payable_amount || 0);

    const extraTotal = Number(f.total_extra_services_amount || 0);
    const extraDirect = Number(f.extra_paid_direct || 0);
    const extraDue = Number(f.extra_services_balance || 0);

    const foodTotal = Number(f.total_food_amount || 0);
    const foodDirect = Number(f.food_paid_direct || 0);
    const foodDiscount = Number(f.total_food_discount || 0);
    const foodDue = Number(f.food_balance || 0);

    const grandPayable = Number(f.effective_payable || 0);
    const advPaid = Number(f.advance_amount || 0);
    const settlePaid = Number(f.settlement_paid || 0);
    const totalPaid = Number(f.total_paid || 0);
    const netBalance = Number(f.balance || 0);
    const roomDue = Number(f.room_balance || 0);

    const isCheckedOut = f.status === 'Checked Out';
    const isSettled = netBalance <= 0.01 || f.status === 'Settlement Done';

    const breakdownHtml = `
      <div class="bg-white border border-slate-200/90 rounded-2xl p-3.5 sm:p-4 shadow-xs">
        <div class="flex items-center justify-between pb-2.5 mb-3 border-b border-slate-100">
          <h5 class="text-xs font-black text-slate-800 uppercase tracking-wider m-0 flex items-center gap-1.5">
            <i class="fa-solid fa-file-invoice-dollar text-rose-600"></i> Costing & GST Breakdown
          </h5>
          <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-600">GST: ${gstPct}% (${gstTypeLabel})</span>
        </div>

        <div class="space-y-1.5 text-xs">
          <div class="flex justify-between text-slate-600">
            <span>Gross Room Tariff (${f.total_nights} Night${f.total_nights > 1 ? 's' : ''})</span>
            <span class="font-mono font-bold text-slate-800">${dcmFormatINR(roomGross)}</span>
          </div>

          ${planPrice > 0 ? `
          <div class="flex justify-between text-slate-600">
            <span>Meal Plan (${dcmEscape(f.plan_name)})</span>
            <span class="font-mono font-bold text-slate-800">${dcmFormatINR(planPrice)}</span>
          </div>` : ''}

          ${roomDisc > 0 ? `
          <div class="flex justify-between text-emerald-700">
            <span>Room Discount (${Number(f.discount_percentage || 0)}%)</span>
            <span class="font-mono font-bold">- ${dcmFormatINR(roomDisc)}</span>
          </div>` : ''}

          <div class="flex justify-between text-slate-600">
            <span>Room GST (${gstPct}% &bull; ${gstTypeLabel})</span>
            <span class="font-mono font-bold text-slate-800">${dcmFormatINR(gstAmt)}</span>
          </div>

          ${gstAmt > 0 ? `
          <div class="flex justify-between text-[10px] text-slate-400 pl-3">
            <span>CGST (${(gstPct / 2).toFixed(2)}%) + SGST (${(gstPct / 2).toFixed(2)}%)</span>
            <span class="font-mono">${dcmFormatINR(halfGst)} + ${dcmFormatINR(halfGst)}</span>
          </div>` : ''}

          <div class="flex justify-between pt-1.5 border-t border-dashed border-slate-200 font-bold text-slate-800">
            <span>Net Room Charges</span>
            <span class="font-mono">${dcmFormatINR(roomPayable)}</span>
          </div>

          <div class="flex justify-between text-slate-600 pt-1">
            <span>Room & Extra Services</span>
            <span class="font-mono font-bold text-slate-800">${dcmFormatINR(extraTotal)}</span>
          </div>
          ${extraDirect > 0 ? `
          <div class="flex justify-between text-[10px] text-emerald-600 pl-3">
            <span>Paid Direct at Service</span>
            <span class="font-mono">- ${dcmFormatINR(extraDirect)}</span>
          </div>` : ''}

          <div class="flex justify-between text-slate-600">
            <span>POS & Dining Food Orders</span>
            <span class="font-mono font-bold text-slate-800">${dcmFormatINR(foodTotal)}</span>
          </div>
          ${foodDirect > 0 ? `
          <div class="flex justify-between text-[10px] text-emerald-600 pl-3">
            <span>Paid Direct at POS</span>
            <span class="font-mono">- ${dcmFormatINR(foodDirect)}</span>
          </div>` : ''}
          ${foodDiscount > 0 ? `
          <div class="flex justify-between text-[10px] text-emerald-600 pl-3">
            <span>Corporate Food Discount</span>
            <span class="font-mono">- ${dcmFormatINR(foodDiscount)}</span>
          </div>` : ''}

          <div class="flex justify-between pt-2 mt-1 border-t border-slate-200 text-sm font-black text-slate-900">
            <span>Total Folio Payable</span>
            <span class="font-mono">${dcmFormatINR(grandPayable)}</span>
          </div>

          ${advPaid > 0 ? `
          <div class="flex justify-between text-emerald-700 font-semibold">
            <span>Less: Advance Deposit</span>
            <span class="font-mono">- ${dcmFormatINR(advPaid)}</span>
          </div>` : ''}

          ${settlePaid > 0 ? `
          <div class="flex justify-between text-emerald-700 font-semibold">
            <span>Less: Previous Settlements</span>
            <span class="font-mono">- ${dcmFormatINR(settlePaid)}</span>
          </div>` : ''}

          <div id="dcm-row-universal-discount" class="flex justify-between text-amber-800 font-bold ${Number(f.universal_discount_amount || 0) > 0 ? '' : 'hidden'}">
            <span><i class="fa-solid fa-tags text-amber-600 mr-1"></i> Universal Discount (<span id="dcm-univ-disc-rate-label">${f.universal_discount_type === 'amount' ? ('₹' + Math.round(Number(f.universal_discount_amount || 0))) : (Number(f.universal_discount_value || 0) + '%')}</span>)</span>
            <span id="dcm-univ-disc-val-display" class="font-mono">- ${dcmFormatINR(Number(f.universal_discount_amount || 0))}</span>
          </div>

          <div class="mt-2 p-3 rounded-xl border ${netBalance > 0.01 ? 'bg-rose-50 border-rose-200' : 'bg-emerald-50 border-emerald-200'} flex items-center justify-between">
            <div>
              <div class="text-[10px] font-black uppercase tracking-wider ${netBalance > 0.01 ? 'text-rose-700' : 'text-emerald-700'}">
                ${netBalance > 0.01 ? 'Net Balance Due' : 'All Payments Settled'}
              </div>
              ${netBalance > 0.01 ? `
              <div class="text-[10px] font-mono text-rose-600 mt-0.5">
                Room: ${dcmFormatINR(roomDue)} &bull; Food: ${dcmFormatINR(foodDue)} &bull; Svc: ${dcmFormatINR(extraDue)}
              </div>` : ''}
            </div>
            <div id="dcm-net-balance-due" class="font-mono text-base sm:text-lg font-black ${netBalance > 0.01 ? 'text-rose-700' : 'text-emerald-700'}">
              ${dcmFormatINR(netBalance)}
            </div>
          </div>
        </div>
      </div>
    `;

    let actionHtml = '';
    const isAttachOn = Boolean(f.food_bill_attach_flag || window.attachFoodToRoomTariffFlag);
    const dcmBillOptionsCard = `
      <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3 space-y-2 text-left">
        <button type="button" id="dcm-btn-attach-food" onclick="confirmToggleDcmAttachFood()" class="w-full py-2 px-3 rounded-xl border ${isAttachOn ? 'bg-emerald-600 hover:bg-emerald-700 border-emerald-700 text-white' : 'bg-amber-50 hover:bg-amber-100 border-amber-300 text-amber-950'} text-xs font-extrabold cursor-pointer flex items-center justify-between transition-colors">
          <span class="flex items-center gap-1.5">
            <i class="fa-solid ${isAttachOn ? 'fa-check-circle' : 'fa-link'}"></i>
            <span id="dcm-attach-food-label">${isAttachOn ? 'Food Attached to Room Tariff (Detach)' : 'Food Bill Attach to Room Tariff'}</span>
          </span>
          <span class="text-[10px] font-bold opacity-80">${isAttachOn ? 'ON' : 'OFF'}</span>
        </button>
        <div class="flex flex-wrap sm:grid sm:grid-cols-3 gap-1.5">
          <button type="button" onclick="printDirectCheckoutInvoice('combined')" class="flex-1 min-w-[90px] py-1.5 px-2 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-800 text-[11px] font-bold cursor-pointer">
            <i class="fa-solid fa-receipt mr-1"></i>Combined
          </button>
          <button type="button" onclick="printDirectCheckoutInvoice('room')" class="flex-1 min-w-[90px] py-1.5 px-2 rounded-lg border border-sky-200 bg-sky-50 hover:bg-sky-100 text-sky-800 text-[11px] font-bold cursor-pointer">
            <i class="fa-solid fa-bed mr-1"></i>Room Bill
          </button>
          <button type="button" onclick="printDirectCheckoutInvoice('food')" class="flex-1 min-w-[90px] py-1.5 px-2 rounded-lg border border-amber-200 bg-amber-50 hover:bg-amber-100 text-amber-800 text-[11px] font-bold cursor-pointer">
            <i class="fa-solid fa-utensils mr-1"></i>Food Bill
          </button>
        </div>
      </div>
    `;
    if (isCheckedOut) {
      actionHtml = dcmBillOptionsCard + `
        <div class="bg-slate-800 text-white rounded-2xl p-4 shadow-xs text-center space-y-2">
          <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-extrabold">
            <i class="fa-solid fa-circle-check"></i> Guest Already Checked Out
          </div>
          <p class="text-[11px] text-slate-300 m-0">This reservation is completed and locked. You can print the final bill below.</p>
          <button type="button" onclick="printDirectCheckoutInvoice('combined')" class="w-full py-2.5 rounded-xl bg-white text-slate-900 hover:bg-slate-100 font-extrabold text-xs cursor-pointer transition-colors">
            <i class="fa-solid fa-print mr-1.5"></i> Print Final GST Invoice
          </button>
        </div>
      `;
    } else if (!isSettled) {
      actionHtml = dcmBillOptionsCard + `
        <div class="bg-white border-2 border-emerald-200 rounded-2xl p-3.5 sm:p-4 shadow-xs space-y-3">
          <div class="flex items-center justify-between">
            <h5 class="text-xs font-black text-emerald-800 uppercase tracking-wider m-0 flex items-center gap-1.5">
              <i class="fa-solid fa-money-bill-wave text-emerald-600"></i> Settlement & Direct Checkout
            </h5>
            <div class="flex items-center gap-1 flex-wrap">
              <button type="button" onclick="dcmFillAmount(${netBalance})" class="px-2 py-0.5 rounded bg-emerald-100 hover:bg-emerald-200 text-emerald-800 text-[10px] font-bold cursor-pointer">Full</button>
              ${roomDue > 0.01 && foodDue > 0.01 ? `
                <button type="button" onclick="dcmFillAmount(${roomDue})" class="px-2 py-0.5 rounded bg-indigo-100 hover:bg-indigo-200 text-indigo-800 text-[10px] font-bold cursor-pointer">Room</button>
                <button type="button" onclick="dcmFillAmount(${foodDue})" class="px-2 py-0.5 rounded bg-amber-100 hover:bg-amber-200 text-amber-800 text-[10px] font-bold cursor-pointer">Food</button>
              ` : ''}
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div>
              <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Settlement Amount (₹)</label>
              <input type="number" step="0.01" min="0" id="dcm-settle-amount" value="${netBalance.toFixed(2)}" class="w-full h-9 px-3 rounded-xl border border-emerald-300 bg-emerald-50/40 font-mono font-black text-sm text-slate-900 focus:outline-none focus:border-emerald-600">
            </div>
            <div>
              <label class="block text-[10px] font-extrabold text-amber-800 uppercase mb-1 flex items-center gap-1">
                <i class="fa-solid fa-tags text-amber-600"></i> Universal Discount
              </label>
              <div class="flex items-center gap-1.5">
                <select id="dcm-univ-disc-type" onchange="onDcmUniversalDiscountChange()" class="h-9 px-2 rounded-xl border border-amber-300 bg-amber-50/70 text-xs font-bold text-amber-900 focus:outline-none focus:border-amber-500">
                  <option value="percentage">% Off</option>
                  <option value="amount">₹ Off</option>
                </select>
                <input type="number" id="dcm-univ-disc-val" value="0" min="0" step="any" oninput="onDcmUniversalDiscountChange()" placeholder="0" class="h-9 flex-1 min-w-0 px-2.5 rounded-xl border border-amber-300 bg-amber-50/40 text-xs font-bold text-slate-900 focus:outline-none focus:border-amber-500">
              </div>
            </div>
          </div>

          <div>
            <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Payment Mode</label>
            <select id="dcm-settle-mode" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-800 focus:outline-none focus:border-emerald-600">
              @foreach($paymentModes ?? [] as $pm)
                <option value="{{ $pm->id }}">{{ $pm->name }}</option>
              @endforeach
            </select>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div>
              <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Txn / Ref # (Optional)</label>
              <input type="text" id="dcm-settle-txn" placeholder="UPI / Card / Ref #" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-medium text-slate-800 focus:outline-none focus:border-emerald-600">
            </div>
            <div>
              <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Remarks</label>
              <input type="text" id="dcm-settle-remarks" placeholder="Settlement note..." class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-medium text-slate-800 focus:outline-none focus:border-emerald-600">
            </div>
          </div>

          <label class="flex items-center gap-2 p-2.5 rounded-xl bg-rose-50/80 border border-rose-200 cursor-pointer text-xs font-bold text-rose-800">
            <input type="checkbox" id="dcm-auto-checkout" checked class="accent-rose-600 w-4 h-4 cursor-pointer">
            <span>Complete Check-Out immediately after settlement</span>
          </label>

          <button type="button" id="dcm-btn-settle-submit" onclick="executeDirectCheckoutSettlement()" class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-extrabold text-xs sm:text-sm shadow-sm transition-all cursor-pointer flex items-center justify-center gap-2">
            <i class="fa-solid fa-check-double"></i>
            <span>Settle & Direct Check-Out</span>
          </button>
        </div>
      `;
    } else {
      actionHtml = dcmBillOptionsCard + `
        <div class="bg-white border-2 border-rose-200 rounded-2xl p-4 shadow-xs space-y-3">
          <div class="flex items-center gap-2 text-emerald-700 text-xs font-extrabold">
            <i class="fa-solid fa-circle-check text-base"></i>
            <span>Balance is ₹ 0.00 — Ready for Direct Check-Out!</span>
          </div>
          <button type="button" id="dcm-btn-only-checkout" onclick="executeDirectOnlyCheckout()" class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-rose-600 to-rose-700 hover:from-rose-700 hover:to-rose-800 text-white font-extrabold text-xs sm:text-sm shadow-sm transition-all cursor-pointer flex items-center justify-center gap-2">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Complete Direct Check-Out</span>
          </button>
        </div>
      `;
    }

    container.innerHTML = breakdownHtml + actionHtml;
  }

  function getDcmUniversalDiscount() {
    const baseBal = Number(dcmActiveFolio?.balance || 0);
    const type = document.getElementById('dcm-univ-disc-type')?.value || 'percentage';
    const val = parseFloat(document.getElementById('dcm-univ-disc-val')?.value || 0);
    if (!(val > 0) || baseBal <= 0) {
      return { amount: 0, type, value: 0, label: '0%' };
    }
    const amount = type === 'amount'
      ? Math.min(baseBal, Math.round(val))
      : Math.min(baseBal, Math.round((baseBal * val) / 100));
    const label = type === 'amount' ? `₹${Math.round(val).toLocaleString('en-IN')}` : `${val}%`;
    return { amount, type, value: val, label };
  }

  function onDcmUniversalDiscountChange() {
    if (!dcmActiveFolio) return;
    const baseBal = Number(dcmActiveFolio.balance || 0);
    const u = getDcmUniversalDiscount();
    const effectiveDue = Math.max(0, Math.round(baseBal - u.amount));

    const row = document.getElementById('dcm-row-universal-discount');
    const lbl = document.getElementById('dcm-univ-disc-rate-label');
    const disp = document.getElementById('dcm-univ-disc-val-display');
    if (row) {
      if (u.amount > 0) {
        row.classList.remove('hidden');
        if (lbl) lbl.textContent = u.label;
        if (disp) disp.textContent = '- ' + dcmFormatINR(u.amount);
      } else {
        row.classList.add('hidden');
      }
    }

    const dueEl = document.getElementById('dcm-net-balance-due');
    if (dueEl) dueEl.textContent = dcmFormatINR(effectiveDue);

    const amtInp = document.getElementById('dcm-settle-amount');
    if (amtInp) amtInp.value = effectiveDue.toFixed(2);
  }

  function dcmFillAmount(amt) {
    const baseBal = Number(dcmActiveFolio?.balance || 0);
    const u = getDcmUniversalDiscount();
    const targetVal = Math.max(0, Number(amt || 0) - (Number(amt || 0) >= baseBal ? u.amount : 0));
    const inp = document.getElementById('dcm-settle-amount');
    if (inp) inp.value = targetVal.toFixed(2);
  }

  async function executeDirectCheckoutSettlement() {
    if (!dcmActiveFolio) return;

    const amount = parseFloat(document.getElementById('dcm-settle-amount')?.value || 0);
    const modeId = document.getElementById('dcm-settle-mode')?.value;
    const txn = document.getElementById('dcm-settle-txn')?.value || '';
    const remarks = document.getElementById('dcm-settle-remarks')?.value || '';
    const autoCheckout = document.getElementById('dcm-auto-checkout')?.checked ? 1 : 0;
    const u = getDcmUniversalDiscount();
    const effectiveMaxBal = Math.max(0, Math.round(Number(dcmActiveFolio.balance || 0) - u.amount));
    const btn = document.getElementById('dcm-btn-settle-submit');

    if (isNaN(amount) || (amount <= 0 && effectiveMaxBal > 0)) {
      Swal.fire({ icon: 'warning', title: 'Invalid Amount', text: 'Please enter a settlement amount greater than 0.' });
      return;
    }

    if (amount > (effectiveMaxBal + 0.01)) {
      Swal.fire({ icon: 'warning', title: 'Amount Exceeded', text: `Cannot exceed due balance of ${dcmFormatINR(effectiveMaxBal)}.` });
      return;
    }

    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';
    }

    try {
      const res = await fetch(`{{ url('front-office/folio') }}/${dcmActiveFolio.id}/settle`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          amount: amount,
          payment_mode_id: modeId,
          transaction_reference: txn,
          remarks: remarks,
          auto_checkout: autoCheckout,
          universal_discount_type: u.type,
          universal_discount_value: u.value
        })
      });

      const data = await res.json();
      if (data.success) {
        if (data.folio) {
          dcmActiveFolio = data.folio;
        } else {
          const detRes = await fetch(`{{ url('front-office/folio') }}/${dcmActiveFolio.id}/details`, {
            headers: { 'Accept': 'application/json' }
          });
          const detData = await detRes.json();
          if (detData?.success && detData.folio) dcmActiveFolio = detData.folio;
        }
        renderDirectCheckoutView(dcmActiveFolio);

        if (typeof Swal !== 'undefined') {
          Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: (autoCheckout || data.is_checked_out) ? 'Settled & Checked Out!' : 'Payment Settled!',
            text: data.message || 'Operation completed successfully.',
            showConfirmButton: false,
            timer: 4000,
            timerProgressBar: true
          });
        }
        printDirectCheckoutInvoice('combined');
      } else {
        Swal.fire({ icon: 'error', title: 'Failed', text: data.error || data.message || 'Settlement failed.' });
      }
    } catch (err) {
      console.error(err);
      Swal.fire({ icon: 'error', title: 'Error', text: 'Network error while processing settlement.' });
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check-double"></i><span>Settle & Direct Check-Out</span>';
      }
    }
  }

  async function executeDirectOnlyCheckout() {
    if (!dcmActiveFolio) return;

    const btn = document.getElementById('dcm-btn-only-checkout');
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Checking Out...';
    }

    try {
      const res = await fetch(`{{ url('front-office/folio') }}/${dcmActiveFolio.id}/checkout`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ force_company_checkout: true })
      });

      const data = await res.json();
      if (data.success) {
        if (data.folio) {
          dcmActiveFolio = data.folio;
        } else {
          const detRes = await fetch(`{{ url('front-office/folio') }}/${dcmActiveFolio.id}/details`, {
            headers: { 'Accept': 'application/json' }
          });
          const detData = await detRes.json();
          if (detData?.success && detData.folio) dcmActiveFolio = detData.folio;
        }
        renderDirectCheckoutView(dcmActiveFolio);

        if (typeof Swal !== 'undefined') {
          Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: 'Checked Out!',
            text: data.message || 'Guest checked out successfully.',
            showConfirmButton: false,
            timer: 4000,
            timerProgressBar: true
          });
        }
        printDirectCheckoutInvoice('combined');
      } else {
        Swal.fire({ icon: 'error', title: 'Checkout Failed', text: data.error || data.message || 'Unable to checkout.' });
      }
    } catch (err) {
      console.error(err);
      Swal.fire({ icon: 'error', title: 'Error', text: 'Network error during checkout.' });
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-right-from-bracket"></i><span>Complete Direct Check-Out</span>';
      }
    }
  }

  function confirmToggleDcmAttachFood() {
    if (!dcmActiveFolio || typeof window.openAttachFoodBillModal !== 'function') return;
    window.openAttachFoodBillModal(dcmActiveFolio, () => {
      if (typeof renderDirectCheckoutView === 'function') {
        renderDirectCheckoutView(dcmActiveFolio);
      }
    });
  }

  function printDirectCheckoutInvoice(mode = 'combined') {
    if (!dcmActiveFolio) return;
    const attachFlag = Boolean(dcmActiveFolio.food_bill_attach_flag || window.attachFoodToRoomTariffFlag);
    if (typeof window.buildSagarSonnetBillDocument === 'function') {
      const built = window.buildSagarSonnetBillDocument(dcmActiveFolio, mode, {
        attachFoodToRoomTariff: attachFlag,
        food_bill_atatch_service_charge: dcmActiveFolio.food_bill_atatch_service_charge || 0,
      });
      let iframe = document.getElementById('folio-print-frame');
      if (iframe) iframe.remove();
      iframe = document.createElement('iframe');
      iframe.id = 'folio-print-frame';
      iframe.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:1px;height:1px;border:none;opacity:0;';
      document.body.appendChild(iframe);
      const doc = iframe.contentWindow.document;
      doc.open();
      doc.write('<!DOCTYPE html><html><' + 'head><title>Tax Invoice</title><style>' + built.styles + '</style></' + 'head><' + 'body>' + built.html + '</' + 'body></html>');
      doc.close();
      setTimeout(() => {
        try { iframe.contentWindow.focus(); iframe.contentWindow.print(); } catch (err) { console.error(err); }
        setTimeout(() => { if (iframe && iframe.parentNode) iframe.parentNode.removeChild(iframe); }, 2500);
      }, 200);
      return;
    }
    if (typeof printFolioInvoice === 'function') {
      printFolioInvoice(mode, dcmActiveFolio);
    }
  }

  // Close on backdrop click or ESC (modal mode) or auto-focus search (page mode)
  document.addEventListener('DOMContentLoaded', function() {
    @if($isPage)
      const inp = document.getElementById('dcm-search-input');
      if (inp) inp.focus();
    @endif
    const backdrop = document.getElementById('direct-checkout-modal');
    if (backdrop) {
      backdrop.addEventListener('click', function(e) {
        if (e.target === this) closeDirectCheckoutModal();
      });
    }
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        const modal = document.getElementById('direct-checkout-modal');
        if (modal && !modal.classList.contains('hidden')) {
          closeDirectCheckoutModal();
        }
      }
    });
  });

  window.openDirectCheckoutModal = openDirectCheckoutModal;
  window.closeDirectCheckoutModal = closeDirectCheckoutModal;
  window.onDcmSearchTypeChange = onDcmSearchTypeChange;
  window.onDcmSearchInputDebounce = onDcmSearchInputDebounce;
  window.clearDcmSearch = clearDcmSearch;
  window.performDirectCheckoutLookup = performDirectCheckoutLookup;
  window.dcmFillAmount = dcmFillAmount;
  window.executeDirectCheckoutSettlement = executeDirectCheckoutSettlement;
  window.executeDirectOnlyCheckout = executeDirectOnlyCheckout;
  window.printDirectCheckoutInvoice = printDirectCheckoutInvoice;
</script>
