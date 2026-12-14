@php $isPage = $isPage ?? false; @endphp
<!-- ========================================================================= -->
<!-- DIRECT CHECKOUT & SETTLEMENT {{ $isPage ? 'PAGE' : 'MODAL' }}              -->
<!-- ========================================================================= -->
@if($isPage)
<main class="pms-flex-1 w-100 mw-100 pms-p-2-5 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 overflow-x-hidden pms-main-viewport">
  <div class="w-100 d-flex flex-column gap-3 pms-min-w-0 pms-page-container">
    <div class="bg-white rounded-4 shadow-sm border pms-border-slate-200-90 w-100 d-flex flex-column pms-min-w-0">
@else
<div class="position-fixed pms-inset-0 pms-z-65 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-2 pms-sm-p-4 d-none" id="direct-checkout-modal">
  <div class="bg-white rounded-4 shadow-lg border pms-border-slate-200-90 w-100 pms-max-w-6xl pms-h-95vh pms-sm-h-90vh d-flex flex-column overflow-hidden pms-animate-in pms-fade-in pms-zoom-in pms-duration-150">
@endif

    <!-- Modal / Page Header -->
    <div class="bg-white border-bottom pms-border-slate-200 pms-px-3-5 pms-py-3 pms-sm-px-6 pms-sm-py-3-5 d-flex justify-content-between align-items-center gap-2 flex-shrink-0 {{ $isPage ? 'pms-rounded-t-2xl' : '' }}">
      <div class="d-flex align-items-center pms-gap-2-5 pms-sm-gap-3 pms-min-w-0 pms-flex-1">
        @if($isPage)
          <a href="{{ route('frontoffice.checkout') }}" class="pms-w-8 pms-h-8 pms-sm-w-9 pms-sm-h-9 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 d-flex align-items-center justify-content-center pms-text-xs pms-text-slate-700 flex-shrink-0 pms-transition-colors" title="Back to Checkout">
            <i class="fa-solid fa-arrow-left"></i>
          </a>
        @else
          <div class="pms-w-9 pms-h-9 rounded-2 pms-bg-slate-100 border pms-border-slate-200 d-flex align-items-center justify-content-center pms-text-sm pms-text-slate-700 flex-shrink-0">
            <i class="fa-solid fa-bolt"></i>
          </div>
        @endif
        <div class="pms-min-w-0 pms-flex-1">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <h3 class="pms-text-sm pms-sm-text-lg fw-bold pms-text-slate-900 pms-tracking-tight m-0 lh-sm">Direct Checkout &amp; Settlement</h3>
            <span id="dcm-header-status-badge" class="d-none pms-text-10px fw-bold px-2 pms-py-0-5 rounded-1 pms-bg-slate-100 pms-text-slate-700 border pms-border-slate-200 text-uppercase pms-tracking-wide flex-shrink-0">-</span>
          </div>
          <p class="pms-text-11px pms-sm-text-xs pms-text-slate-500 pms-mt-0-5 m-0 lh-sm">
            Instant lookup by Room, Booking #, or Phone &bull; Complete Stay, POS, Room Services &amp; GST Settlement
          </p>
        </div>
      </div>
      @if($isPage)
        <a href="{{ route('frontoffice.checkout') }}" class="d-none d-sm-inline-flex pms-px-3 pms-py-1-5 rounded-2 bg-white pms-hover-bg-slate-50 border pms-border-slate-200 pms-text-slate-700 pms-text-xs fw-semibold align-items-center pms-gap-1-5 pms-transition-colors flex-shrink-0 ms-2">
          <i class="fa-solid fa-arrow-left pms-text-slate-400"></i>
          <span>Back to Checkout</span>
        </a>
      @else
        <button type="button" onclick="closeDirectCheckoutModal()" class="pms-w-8 pms-h-8 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-600 d-flex align-items-center justify-content-center pms-text-lg pms-transition-colors pms-cursor-pointer lh-1 pms-border-none flex-shrink-0 ms-2" title="Close">
          &times;
        </button>
      @endif
    </div>

    <!-- Search Controls Bar (Radios + Input) -->
    <div class="pms-bg-slate-50-70 border-bottom pms-border-slate-200 pms-px-3-5 pms-py-3 pms-sm-px-6 flex-shrink-0 pms-space-y-2-5">
      <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between pms-gap-2-5">
        <!-- Search Type Radios -->
        <div class="d-flex flex-wrap align-items-center pms-gap-1-5 pms-sm-gap-2" role="radiogroup" aria-label="Search booking by">
          <span class="pms-text-11px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider me-1">Search By:</span>

          <label class="dcm-radio-pill d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-sm-px-3 pms-py-1-5 rounded-2 border pms-text-xs fw-semibold pms-cursor-pointer pms-transition-colors pms-bg-slate-800 pms-border-slate-800 text-white">
            <input type="radio" name="dcm_search_by" value="room" checked onchange="onDcmSearchTypeChange(this.value)" class="pms-accent-slate-800 pms-cursor-pointer d-none">
            <i class="fa-solid fa-door-open pms-text-11px"></i>
            <span>Room Number</span>
          </label>

          <label class="dcm-radio-pill d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-sm-px-3 pms-py-1-5 rounded-2 border pms-text-xs fw-semibold pms-cursor-pointer pms-transition-colors bg-white pms-border-slate-200 pms-text-slate-700 pms-hover-bg-slate-100">
            <input type="radio" name="dcm_search_by" value="booking" onchange="onDcmSearchTypeChange(this.value)" class="pms-accent-slate-800 pms-cursor-pointer d-none">
            <i class="fa-solid fa-receipt pms-text-11px"></i>
            <span>Booking Number</span>
          </label>

          <label class="dcm-radio-pill d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-sm-px-3 pms-py-1-5 rounded-2 border pms-text-xs fw-semibold pms-cursor-pointer pms-transition-colors bg-white pms-border-slate-200 pms-text-slate-700 pms-hover-bg-slate-100">
            <input type="radio" name="dcm_search_by" value="phone" onchange="onDcmSearchTypeChange(this.value)" class="pms-accent-slate-800 pms-cursor-pointer d-none">
            <i class="fa-solid fa-phone pms-text-11px"></i>
            <span>Phone Number</span>
          </label>
        </div>

        <!-- Search Input & Submit Button -->
        <div class="d-flex align-items-center gap-2 w-100 pms-lg-flex-1 pms-lg-max-w-md pms-min-w-0">
          <div class="position-relative pms-flex-1 pms-min-w-0">
            <i id="dcm-search-input-icon" class="fa-solid fa-door-open position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs pe-none"></i>
            <input type="text"
                   id="dcm-search-input"
                   placeholder="Enter Room Number (e.g. 105)..."
                   oninput="onDcmSearchInputDebounce(this.value)"
                   onkeydown="if(event.key==='Enter'){event.preventDefault(); performDirectCheckoutLookup();}"
                   autocomplete="off"
                   class="w-100 pms-pl-9 pms-pr-8 pms-py-1-5 rounded-2 border pms-border-slate-200 bg-white pms-text-xs pms-sm-text-sm fw-semibold pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-border-slate-400 pms-transition-colors">
            <button type="button" id="dcm-clear-search-btn" onclick="clearDcmSearch()" class="d-none position-absolute pms-right-2-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-hover-text-slate-600 pms-text-xs pms-cursor-pointer" title="Clear">
              <i class="fa-solid fa-xmark"></i>
            </button>
          </div>
          <button type="button" onclick="performDirectCheckoutLookup()" id="dcm-search-btn" class="pms-px-3-5 pms-sm-px-4 pms-py-1-5 rounded-2 pms-bg-slate-800 pms-hover-bg-slate-900 text-white pms-text-xs fw-semibold pms-transition-colors pms-cursor-pointer text-nowrap flex-shrink-0 d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-magnifying-glass"></i>
            <span>Find</span>
          </button>
        </div>
      </div>

      <!-- Multiple Matches Switcher (visible if >1 bookings match) -->
      <div id="dcm-matches-bar" class="d-none pt-1 border-top pms-border-slate-200-80 d-flex align-items-center pms-gap-1-5 overflow-x-auto scrollbar-none">
        <span class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider flex-shrink-0">Matches:</span>
        <div id="dcm-matches-list" class="d-flex align-items-center pms-gap-1-5"></div>
      </div>
    </div>

    <!-- Body Container (natural flow on Page, scrollable container on Modal) -->
    <div class="{{ $isPage ? 'pms-p-3 pms-sm-p-4 pms-lg-p-5 pms-bg-slate-50-40 pms-min-w-0' : 'pms-flex-1 pms-min-h-0 overflow-y-auto pms-p-3 pms-sm-p-5 pms-bg-slate-50-40 overscroll-contain' }}" id="dcm-body-scroll">

      <!-- Initial Prompt State -->
      <div id="dcm-initial-state" class="h-100 pms-min-h-260px d-flex flex-column align-items-center justify-content-center text-center px-3 pms-py-10">
        <div class="pms-w-14 pms-h-14 rounded-3 pms-bg-slate-100 border pms-border-slate-200 pms-text-slate-500 d-flex align-items-center justify-content-center pms-text-xl pms-mb-3">
          <i class="fa-solid fa-magnifying-glass-dollar"></i>
        </div>
        <h4 class="pms-text-sm pms-sm-text-base fw-bold pms-text-slate-800 m-0">Enter Room, Booking #, or Phone Number</h4>
        <p class="pms-text-xs pms-text-slate-500 pms-max-w-md pms-mt-1-5 m-0">
          Select a search option above and type the guest's Room Number, Booking Number, or Phone Number to load complete stay details, Room Services, POS Food bills, and GST Settlement breakdown.
        </p>
      </div>

      <!-- Loading Skeleton -->
      <div id="dcm-loading-state" class="d-none bs-grid pms-grid-cols-1 pms-lg-grid-cols-12 gap-3 py-2">
        <div class="pms-lg-col-span-7 pms-space-y-3">
          <div class="pms-h-28 pms-bg-slate-200-80 rounded-4 pms-animate-pulse"></div>
          <div class="pms-h-36 pms-bg-slate-200-80 rounded-4 pms-animate-pulse"></div>
          <div class="pms-h-32 pms-bg-slate-200-80 rounded-4 pms-animate-pulse"></div>
        </div>
        <div class="pms-lg-col-span-5 pms-space-y-3">
          <div class="pms-h-64 pms-bg-slate-200-80 rounded-4 pms-animate-pulse"></div>
          <div class="pms-h-44 pms-bg-slate-200-80 rounded-4 pms-animate-pulse"></div>
        </div>
      </div>

      <!-- Not Found / Error State -->
      <div id="dcm-error-state" class="d-none h-100 pms-min-h-240px d-flex flex-column align-items-center justify-content-center text-center px-3 pms-py-10">
        <div class="pms-w-14 pms-h-14 rounded-pill pms-bg-amber-50 border pms-border-amber-200 pms-text-amber-500 d-flex align-items-center justify-content-center pms-text-xl pms-mb-3">
          <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <h4 class="pms-text-sm fw-bold pms-text-slate-800 m-0" id="dcm-error-title">No Reservation Found</h4>
        <p class="pms-text-xs pms-text-slate-500 pms-max-w-md mt-1 m-0" id="dcm-error-desc">Please verify the room number, booking number, or phone number and try again.</p>
      </div>

      <!-- Loaded 2-Column Content (Left: Whole Details, Right: Settlement & GST Breakdown) -->
      <div id="dcm-loaded-content" class="d-none bs-grid pms-grid-cols-1 pms-lg-grid-cols-12 gap-3 align-items-start w-100 pms-min-w-0">

        <!-- LEFT SIDE (7 Cols): Guest, Rooms, Room Services, POS Food, Other History -->
        <div class="pms-lg-col-span-7 pms-min-w-0 w-100 pms-space-y-3-5" id="dcm-left-details">
          <!-- Populated dynamically via JS -->
        </div>

        <!-- RIGHT SIDE (5 Cols): Total Costing Breakdown, GSTs, & Settlement Action -->
        <div class="pms-lg-col-span-5 pms-min-w-0 w-100 pms-space-y-3-5 {{ $isPage ? 'pms-lg-sticky pms-lg-top-28' : 'pms-lg-sticky pms-lg-top-0' }}" id="dcm-right-settlement">
          <!-- Populated dynamically via JS -->
        </div>

      </div>
    </div>

    <!-- Modal Footer -->
    <div class="bg-white border-top pms-border-slate-200 pms-px-3-5 pms-py-2-5 pms-sm-px-6 d-flex flex-wrap align-items-center justify-content-between gap-2 flex-shrink-0 {{ $isPage ? 'rounded-b-2xl' : '' }}">
      <div class="pms-text-11px fw-semibold pms-text-slate-500 d-flex align-items-center pms-gap-1-5 text-truncate">
        <i class="fa-solid fa-shield-check pms-text-emerald-600"></i>
        <span>Live Folio & GST Verified Settlement</span>
      </div>
      <div class="d-flex align-items-center gap-2 flex-shrink-0">
        <button type="button" id="dcm-footer-print-btn" onclick="printDirectCheckoutInvoice()" class="d-none pms-px-3-5 pms-py-1-5 rounded-2 border pms-border-indigo-200 pms-bg-indigo-50 pms-hover-bg-indigo-100 pms-text-indigo-700 pms-text-xs fw-bold pms-cursor-pointer pms-transition-colors align-items-center pms-gap-1-5">
          <i class="fa-solid fa-print"></i> Print Bill
        </button>
        @if($isPage)
          <a href="{{ route('frontoffice.checkout') }}" class="pms-px-3-5 pms-py-1-5 rounded-2 border pms-border-slate-200 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 pms-text-xs fw-bold pms-transition-colors">
            Back to Checkout
          </a>
        @else
          <button type="button" onclick="closeDirectCheckoutModal()" class="pms-px-3-5 pms-py-1-5 rounded-2 border pms-border-slate-200 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 pms-text-xs fw-bold pms-cursor-pointer pms-transition-colors">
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
    modal.classList.remove('d-none');
    document.body.style.overflow = 'hidden';

    setTimeout(() => {
      const inp = document.getElementById('dcm-search-input');
      if (inp) inp.focus();
    }, 100);
  }

  function closeDirectCheckoutModal() {
    const modal = document.getElementById('direct-checkout-modal');
    if (modal) modal.classList.add('d-none');
    document.body.style.overflow = '';
  }

  function onDcmSearchTypeChange(type) {
    // Update radio pill styles
    document.querySelectorAll('.dcm-radio-pill').forEach(pill => {
      const radio = pill.querySelector('input[type="radio"]');
      if (radio && radio.checked) {
        pill.className = 'dcm-radio-pill d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 border pms-text-xs fw-semibold pms-cursor-pointer pms-transition-colors pms-bg-slate-800 pms-border-slate-800 text-white';
      } else {
        pill.className = 'dcm-radio-pill d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 border pms-text-xs fw-semibold pms-cursor-pointer pms-transition-colors bg-white pms-border-slate-200 pms-text-slate-700 pms-hover-bg-slate-100';
      }
    });

    const input = document.getElementById('dcm-search-input');
    const icon = document.getElementById('dcm-search-input-icon');
    if (type === 'room') {
      input.placeholder = 'Enter Room Number (e.g. 105)...';
      icon.className = 'fa-solid fa-door-open position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs pe-none';
    } else if (type === 'booking') {
      input.placeholder = 'Enter Booking / Reserve # (e.g. 863\\2026-2027)...';
      icon.className = 'fa-solid fa-receipt position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs pe-none';
    } else {
      input.placeholder = 'Enter Guest Phone Number (e.g. 9876543210)...';
      icon.className = 'fa-solid fa-phone position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs pe-none';
    }

    input.focus();
    if (input.value.trim().length > 0) {
      performDirectCheckoutLookup();
    }
  }

  function onDcmSearchInputDebounce(val) {
    const clearBtn = document.getElementById('dcm-clear-search-btn');
    if (clearBtn) {
      clearBtn.classList.toggle('d-none', !val || val.trim().length === 0);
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
    document.getElementById('dcm-clear-search-btn')?.classList.add('d-none');
    document.getElementById('dcm-matches-bar')?.classList.add('d-none');
    document.getElementById('dcm-header-status-badge')?.classList.add('d-none');
    document.getElementById('dcm-footer-print-btn')?.classList.add('d-none');
    dcmActiveFolio = null;
    showDcmState('initial');
  }

  function showDcmState(state) {
    document.getElementById('dcm-initial-state').classList.toggle('d-none', state !== 'initial');
    document.getElementById('dcm-loading-state').classList.toggle('d-none', state !== 'loading');
    document.getElementById('dcm-error-state').classList.toggle('d-none', state !== 'error');
    document.getElementById('dcm-loaded-content').classList.toggle('d-none', state !== 'loaded');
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
        document.getElementById('dcm-header-status-badge')?.classList.add('d-none');
        document.getElementById('dcm-footer-print-btn')?.classList.add('d-none');
        if (!bookingIdOverride) {
          document.getElementById('dcm-matches-bar')?.classList.add('d-none');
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
      bar.classList.add('d-none');
      list.innerHTML = '';
      return;
    }

    bar.classList.remove('d-none');
    list.innerHTML = matches.map(m => {
      const isActive = m.id === activeId;
      return `
        <button type="button"
                data-match-id="${m.id}"
                onclick="performDirectCheckoutLookup(${m.id})"
                class="dcm-match-pill pms-px-2-5 py-1 rounded-2 pms-text-11px fw-bold border text-nowrap pms-cursor-pointer pms-transition-all ${isActive ? 'pms-bg-rose-600 text-white pms-border-rose-600 shadow-sm' : 'bg-white pms-text-slate-700 pms-border-slate-200 pms-hover-bg-slate-100'}">
          <span>${dcmEscape(m.reserve_id)}</span>
          <span class="pms-opacity-80">(${dcmEscape(m.rooms)} &bull; ${dcmEscape(m.guest_name)})</span>
        </button>
      `;
    }).join('');
  }

  function highlightDcmMatchPill(activeId) {
    document.querySelectorAll('.dcm-match-pill').forEach(btn => {
      const id = Number(btn.getAttribute('data-match-id'));
      if (id === Number(activeId)) {
        btn.className = 'dcm-match-pill pms-px-2-5 py-1 rounded-2 pms-text-11px fw-bold border text-nowrap pms-cursor-pointer pms-transition-all pms-bg-rose-600 text-white pms-border-rose-600 shadow-sm';
      } else {
        btn.className = 'dcm-match-pill pms-px-2-5 py-1 rounded-2 pms-text-11px fw-bold border text-nowrap pms-cursor-pointer pms-transition-all bg-white pms-text-slate-700 pms-border-slate-200 pms-hover-bg-slate-100';
      }
    });
  }

  function renderDirectCheckoutView(f) {
    const badge = document.getElementById('dcm-header-status-badge');
    if (badge) {
      badge.textContent = `${f.reserve_id} • ${f.status}`;
      badge.classList.remove('d-none');
    }

    const printBtn = document.getElementById('dcm-footer-print-btn');
    if (printBtn) {
      printBtn.classList.remove('d-none');
      printBtn.classList.add('d-inline-flex');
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
      <div class="pms-mt-2-5 pms-pt-2-5 border-top pms-border-slate-100 d-flex flex-wrap align-items-center pms-gap-3 pms-text-11px pms-bg-indigo-50-60 pms-px-2-5 py-2 rounded-2 border pms-border-indigo-100 pms-min-w-0">
        <span class="fw-bold pms-text-indigo-800 text-break"><i class="fa-solid fa-building pms-mr-1-5"></i>${dcmEscape(f.company.name)}</span>
        <span class="font-monospace pms-text-indigo-700 text-break">GSTIN: <b>${dcmEscape(f.company.gstin || 'N/A')}</b></span>
      </div>
    ` : '';

    const guestHtml = `
      <div class="bg-white border pms-border-slate-200-90 rounded-4 pms-p-3-5 pms-sm-p-4 shadow-sm pms-min-w-0">
        <div class="d-flex align-items-center justify-content-between gap-2 pms-pb-2-5 pms-mb-2-5 border-bottom pms-border-slate-100 pms-min-w-0">
          <div class="d-flex align-items-center gap-2 pms-min-w-0 pms-flex-1">
            <span class="pms-w-8 pms-h-8 rounded-3 pms-bg-indigo-50 pms-text-indigo-600 border pms-border-indigo-100 d-flex align-items-center justify-content-center pms-text-sm flex-shrink-0">
              <i class="fa-solid fa-user-tie"></i>
            </span>
            <div class="pms-min-w-0 pms-flex-1">
              <h4 class="pms-text-xs pms-sm-text-sm fw-bolder pms-text-slate-800 m-0 text-truncate">${dcmEscape(pg.name || 'Guest')}</h4>
              <div class="pms-text-11px pms-text-slate-500 font-monospace text-truncate">
                Booking: <b class="pms-text-indigo-600">${dcmEscape(f.reserve_id)}</b>
                ${f.settle_number ? ` &bull; Settle #: <b>${dcmEscape(f.settle_number)}</b>` : ''}
              </div>
            </div>
          </div>
          <span class="pms-px-2-5 py-1 rounded-pill pms-text-10px fw-bolder text-uppercase pms-tracking-wide flex-shrink-0 ${
            f.status === 'Checked Out' ? 'pms-bg-slate-100 pms-text-slate-700 border pms-border-slate-200' :
            f.status === 'Settlement Done' ? 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200' :
            'pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200'
          }">${dcmEscape(f.status)}</span>
        </div>

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-md-grid-cols-3 pms-gap-2-5 pms-text-xs">
          <div class="pms-min-w-0">
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Mobile</div>
            <div class="font-monospace fw-bold pms-text-slate-700 pms-mt-0-5 text-break">${dcmEscape(pg.mobile || 'N/A')}</div>
          </div>
          <div class="pms-min-w-0">
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">City / Address</div>
            <div class="fw-semibold pms-text-slate-700 pms-mt-0-5 text-truncate" title="${dcmEscape(pg.address || pg.city)}">${dcmEscape(pg.city || pg.address || 'N/A')}</div>
          </div>
          <div class="pms-min-w-0">
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">ID Proof</div>
            <div class="fw-semibold pms-text-slate-700 pms-mt-0-5 text-truncate">${dcmEscape(pg.id_card_type || 'ID')}: ${dcmEscape(pg.id_card_number || 'N/A')}</div>
          </div>
          <div class="pms-min-w-0">
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Check-In</div>
            <div class="font-monospace fw-bold pms-text-emerald-700 pms-mt-0-5">${dcmEscape(f.checkin_date_fmt)} <span class="pms-text-10px pms-text-slate-400">${dcmEscape(f.checkin_time_fmt)}</span></div>
          </div>
          <div class="pms-min-w-0">
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Check-Out</div>
            <div class="font-monospace fw-bold pms-text-rose-700 pms-mt-0-5">${dcmEscape(f.checkout_date_fmt)} <span class="pms-text-10px pms-text-slate-400">${dcmEscape(f.checkout_time_fmt)}</span></div>
          </div>
          <div class="pms-min-w-0">
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Duration & Plan</div>
            <div class="fw-bold pms-text-slate-700 pms-mt-0-5 text-break">${f.total_nights} Night(s) &bull; ${dcmEscape(f.plan_name)}</div>
          </div>
        </div>
        ${companyHtml}
      </div>
    `;

    // 2. Rooms & Occupants Card
    const roomsListHtml = rooms.length > 0 ? rooms.map(rm => {
      const occs = (rm.occupants || []).map(o => `
        <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-bg-slate-100 pms-text-slate-700 pms-text-10px fw-semibold">
          <i class="fa-solid fa-user pms-text-slate-400 pms-text-9px"></i> ${dcmEscape(o.name)}
        </span>
      `).join('');
      return `
        <div class="pms-p-2-5 rounded-3 pms-bg-slate-50 border pms-border-slate-200-80 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 pms-min-w-0">
          <div class="pms-min-w-0 pms-flex-1">
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span class="px-2 pms-py-0-5 rounded-2 pms-bg-indigo-600 text-white font-monospace fw-bolder pms-text-xs flex-shrink-0">R${dcmEscape(rm.room_number)}</span>
              <span class="pms-text-xs fw-bold pms-text-slate-800">${dcmEscape(rm.category)}</span>
              <span class="pms-text-11px pms-text-slate-500 text-break">Floor ${dcmEscape(rm.floor)} &bull; ${dcmEscape(rm.bedding || '')}</span>
            </div>
            ${occs ? `<div class="pms-mt-1-5 d-flex flex-wrap gap-1">${occs}</div>` : ''}
          </div>
          <div class="text-start text-sm-end flex-shrink-0">
            <div class="font-monospace fw-bolder pms-text-xs pms-text-slate-800">${dcmFormatINR(rm.rate)}<span class="pms-text-10px fw-normal pms-text-slate-500">/night</span></div>
            <div class="pms-text-10px fw-bold ${rm.is_checked_out ? 'pms-text-slate-400' : 'pms-text-emerald-600'}">${rm.is_checked_out ? 'Checked Out' : 'Active'}</div>
          </div>
        </div>
      `;
    }).join('') : `<div class="pms-text-xs pms-text-slate-400 fst-italic">No rooms assigned yet.</div>`;

    const roomsCardHtml = `
      <div class="bg-white border pms-border-slate-200-90 rounded-4 pms-p-3-5 pms-sm-p-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between pb-2 pms-mb-2-5 border-bottom pms-border-slate-100">
          <h5 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-bed pms-text-indigo-500"></i> Room Details (${rooms.length})
          </h5>
          <span class="pms-text-11px fw-bold pms-text-slate-500">${f.total_guests_count || 1} Guest(s)${Number(f.total_children_count || 0) > 0 ? ` + ${f.total_children_count} Child` : ''}</span>
        </div>
        <div class="pms-space-y-2">${roomsListHtml}</div>
      </div>
    `;

    // 3. Room Services / Extra Services Card
    const extraRowsHtml = extraServices.length > 0 ? extraServices.map(o => `
      <div class="pms-p-2-5 rounded-3 pms-bg-slate-50 border pms-border-slate-200-80 d-flex align-items-start justify-content-between gap-2 pms-text-xs">
        <div class="pms-min-w-0">
          <div class="d-flex align-items-center pms-gap-1-5 flex-wrap">
            <span class="font-monospace fw-bold pms-text-indigo-700">#${dcmEscape(o.order_number)}</span>
            <span class="pms-text-10px pms-text-slate-400">${dcmEscape(o.date)}</span>
            <span class="pms-px-1-5 pms-py-0-2 rounded-1 pms-text-9px fw-bold ${o.payment_status === 'Charged to Room Folio' ? 'pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200' : 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200'}">${dcmEscape(o.payment_status)}</span>
          </div>
          <div class="pms-text-11px pms-text-slate-700 fw-medium pms-mt-0-5">${dcmEscape(o.items_summary || 'Room Service')}</div>
        </div>
        <div class="font-monospace fw-bolder pms-text-slate-800 flex-shrink-0">${dcmFormatINR(o.total_amount)}</div>
      </div>
    `).join('') : `<div class="pms-text-xs pms-text-slate-400 py-2 text-center">No extra room service charges recorded.</div>`;

    const extraCardHtml = `
      <div class="bg-white border pms-border-slate-200-90 rounded-4 pms-p-3-5 pms-sm-p-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between pb-2 pms-mb-2-5 border-bottom pms-border-slate-100">
          <h5 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-bell-concierge pms-text-amber-500"></i> Room & Extra Services (${extraServices.length})
          </h5>
          <span class="font-monospace pms-text-xs fw-bolder pms-text-slate-800">${dcmFormatINR(f.total_extra_services_amount)}</span>
        </div>
        <div class="${DCM_IS_PAGE ? 'pms-space-y-2' : 'pms-space-y-2 pms-max-h-48 overflow-y-auto pe-1'}">${extraRowsHtml}</div>
      </div>
    `;

    // 4. POS / Food Orders Card
    const fa = f.food_advance || {};
    const foodAdvBanner = fa.has_food_advance ? `
      <div class="mb-2 p-2 rounded-3 pms-bg-emerald-50 border pms-border-emerald-200 pms-text-11px d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span class="fw-bold pms-text-emerald-800"><i class="fa-solid fa-utensils me-1"></i>Food Advance Deposit: <b>${dcmFormatINR(fa.advance_amount)}</b></span>
        <span class="font-monospace fw-bold pms-text-emerald-700">Used: ${dcmFormatINR(fa.used_from_advance)} &bull; Unused Credit: ${dcmFormatINR(fa.unused_advance)}</span>
      </div>
    ` : '';

    const foodRowsHtml = foodOrders.length > 0 ? foodOrders.map(o => `
      <div class="pms-p-2-5 rounded-3 pms-bg-slate-50 border pms-border-slate-200-80 d-flex align-items-start justify-content-between gap-2 pms-text-xs">
        <div class="pms-min-w-0">
          <div class="d-flex align-items-center pms-gap-1-5 flex-wrap">
            <span class="font-monospace fw-bold pms-text-emerald-700">#${dcmEscape(o.order_number)}</span>
            ${o.table_number ? `<span class="pms-px-1-5 pms-py-0-2 rounded-1 pms-bg-slate-200 pms-text-slate-700 pms-text-9px fw-bold">Table ${dcmEscape(o.table_number)}</span>` : ''}
            <span class="pms-text-10px pms-text-slate-400">${dcmEscape(o.date)}</span>
            <span class="pms-px-1-5 pms-py-0-2 rounded-1 pms-text-9px fw-bold ${o.payment_status === 'Charged to Room Folio' ? 'pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200' : 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200'}">${dcmEscape(o.payment_status)}</span>
          </div>
          <div class="pms-text-11px pms-text-slate-700 fw-medium pms-mt-0-5">${dcmEscape(o.items_summary || 'POS Order')}</div>
          <div class="pms-text-10px pms-text-slate-400 font-monospace pms-mt-0-5">
            Sub: ${dcmFormatINR(o.subtotal)} ${o.discount_amount > 0 ? `&bull; Disc: -${dcmFormatINR(o.discount_amount)}` : ''} ${o.tax_amount > 0 ? `&bull; Tax: ${dcmFormatINR(o.tax_amount)}` : ''}
          </div>
        </div>
        <div class="font-monospace fw-bolder pms-text-slate-800 flex-shrink-0">${dcmFormatINR(o.total_amount)}</div>
      </div>
    `).join('') : `<div class="pms-text-xs pms-text-slate-400 py-2 text-center">No POS / In-Room Dining food orders recorded.</div>`;

    const foodCardHtml = `
      <div class="bg-white border pms-border-slate-200-90 rounded-4 pms-p-3-5 pms-sm-p-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between pb-2 pms-mb-2-5 border-bottom pms-border-slate-100">
          <h5 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-utensils pms-text-emerald-600"></i> POS & Dining Food Orders (${foodOrders.length})
          </h5>
          <span class="font-monospace pms-text-xs fw-bolder pms-text-slate-800">${dcmFormatINR(f.total_food_amount)}</span>
        </div>
        ${foodAdvBanner}
        <div class="${DCM_IS_PAGE ? 'pms-space-y-2' : 'pms-space-y-2 pms-max-h-48 overflow-y-auto pe-1'}">${foodRowsHtml}</div>
      </div>
    `;

    // 5. Others: Previous Settlements, Transfers & Remarks
    let othersHtml = '';
    if (settlements.length > 0 || transfers.length > 0 || (f.payment_remarks && f.payment_remarks !== 'None')) {
      const stlRows = settlements.map(s => `
        <div class="d-flex align-items-center justify-content-between pms-text-11px py-1 border-bottom pms-border-slate-100 pms-last-border-0">
          <div>
            <span class="font-monospace fw-bold pms-text-slate-700">${dcmEscape(s.settlement_number)}</span>
            <span class="pms-text-slate-400 ms-1">(${dcmEscape(s.payment_mode)} &bull; ${dcmEscape(s.date)})</span>
          </div>
          <span class="font-monospace fw-bold pms-text-emerald-700">${dcmFormatINR(s.paid_amount)}</span>
        </div>
      `).join('');

      const trfRows = transfers.map(t => `
        <div class="pms-text-11px py-1 pms-text-slate-600 border-bottom pms-border-slate-100 pms-last-border-0">
          <i class="fa-solid fa-right-left pms-text-indigo-500 me-1"></i>
          Swapped <b>R${dcmEscape(String(t.from_room || '').replace(/^r/i, ''))}</b> &rarr; <b>R${dcmEscape(String(t.to_room || '').replace(/^r/i, ''))}</b> (${dcmEscape(t.transfer_date || t.date || 'N/A')})
        </div>
      `).join('');

      othersHtml = `
        <div class="bg-white border pms-border-slate-200-90 rounded-4 pms-p-3-5 pms-sm-p-4 shadow-sm">
          <h5 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pb-2 mb-2 border-bottom pms-border-slate-100 d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-clock-rotate-left pms-text-slate-500"></i> Payments History & Other Info
          </h5>
          ${stlRows ? `<div class="mb-2">${stlRows}</div>` : ''}
          ${trfRows ? `<div class="mb-2">${trfRows}</div>` : ''}
          ${f.payment_remarks && f.payment_remarks !== 'None' ? `<div class="pms-text-11px pms-text-slate-600 pms-bg-slate-50 p-2 rounded-2"><b>Remarks:</b> ${dcmEscape(f.payment_remarks)}</div>` : ''}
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
      <div class="bg-white border pms-border-slate-200-90 rounded-4 pms-p-3-5 pms-sm-p-4 shadow-sm">
        <div class="d-flex align-items-center justify-content-between pms-pb-2-5 pms-mb-3 border-bottom pms-border-slate-100">
          <h5 class="pms-text-xs fw-bolder pms-text-slate-800 text-uppercase pms-tracking-wider m-0 d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-file-invoice-dollar pms-text-rose-600"></i> Costing & GST Breakdown
          </h5>
          <span class="pms-text-10px fw-bold px-2 pms-py-0-5 rounded-1 pms-bg-slate-100 pms-text-slate-600">GST: ${gstPct}% (${gstTypeLabel})</span>
        </div>

        <div class="pms-space-y-1-5 pms-text-xs">
          <div class="d-flex justify-content-between pms-text-slate-600">
            <span>Gross Room Tariff (${f.total_nights} Night${f.total_nights > 1 ? 's' : ''})</span>
            <span class="font-monospace fw-bold pms-text-slate-800">${dcmFormatINR(roomGross)}</span>
          </div>

          ${planPrice > 0 ? `
          <div class="d-flex justify-content-between pms-text-slate-600">
            <span>Meal Plan (${dcmEscape(f.plan_name)})</span>
            <span class="font-monospace fw-bold pms-text-slate-800">${dcmFormatINR(planPrice)}</span>
          </div>` : ''}

          ${roomDisc > 0 ? `
          <div class="d-flex justify-content-between pms-text-emerald-700">
            <span>Room Discount (${Number(f.discount_percentage || 0)}%)</span>
            <span class="font-monospace fw-bold">- ${dcmFormatINR(roomDisc)}</span>
          </div>` : ''}

          <div class="d-flex justify-content-between pms-text-slate-600">
            <span>Room GST (${gstPct}% &bull; ${gstTypeLabel})</span>
            <span class="font-monospace fw-bold pms-text-slate-800">${dcmFormatINR(gstAmt)}</span>
          </div>

          ${gstAmt > 0 ? `
          <div class="d-flex justify-content-between pms-text-10px pms-text-slate-400 pms-pl-3">
            <span>CGST (${(gstPct / 2).toFixed(2)}%) + SGST (${(gstPct / 2).toFixed(2)}%)</span>
            <span class="font-monospace">${dcmFormatINR(halfGst)} + ${dcmFormatINR(halfGst)}</span>
          </div>` : ''}

          <div class="d-flex justify-content-between pms-pt-1-5 border-top pms-border-dashed pms-border-slate-200 fw-bold pms-text-slate-800">
            <span>Net Room Charges</span>
            <span class="font-monospace">${dcmFormatINR(roomPayable)}</span>
          </div>

          <div class="d-flex justify-content-between pms-text-slate-600 pt-1">
            <span>Room & Extra Services</span>
            <span class="font-monospace fw-bold pms-text-slate-800">${dcmFormatINR(extraTotal)}</span>
          </div>
          ${extraDirect > 0 ? `
          <div class="d-flex justify-content-between pms-text-10px pms-text-emerald-600 pms-pl-3">
            <span>Paid Direct at Service</span>
            <span class="font-monospace">- ${dcmFormatINR(extraDirect)}</span>
          </div>` : ''}

          <div class="d-flex justify-content-between pms-text-slate-600">
            <span>POS & Dining Food Orders</span>
            <span class="font-monospace fw-bold pms-text-slate-800">${dcmFormatINR(foodTotal)}</span>
          </div>
          ${foodDirect > 0 ? `
          <div class="d-flex justify-content-between pms-text-10px pms-text-emerald-600 pms-pl-3">
            <span>Paid Direct at POS</span>
            <span class="font-monospace">- ${dcmFormatINR(foodDirect)}</span>
          </div>` : ''}
          ${foodDiscount > 0 ? `
          <div class="d-flex justify-content-between pms-text-10px pms-text-emerald-600 pms-pl-3">
            <span>Corporate Food Discount</span>
            <span class="font-monospace">- ${dcmFormatINR(foodDiscount)}</span>
          </div>` : ''}

          <div class="d-flex justify-content-between pt-2 mt-1 border-top pms-border-slate-200 pms-text-sm fw-bolder pms-text-slate-900">
            <span>Total Folio Payable</span>
            <span class="font-monospace">${dcmFormatINR(grandPayable)}</span>
          </div>

          ${advPaid > 0 ? `
          <div class="d-flex justify-content-between pms-text-emerald-700 fw-semibold">
            <span>Less: Advance Deposit</span>
            <span class="font-monospace">- ${dcmFormatINR(advPaid)}</span>
          </div>` : ''}

          ${settlePaid > 0 ? `
          <div class="d-flex justify-content-between pms-text-emerald-700 fw-semibold">
            <span>Less: Previous Settlements</span>
            <span class="font-monospace">- ${dcmFormatINR(settlePaid)}</span>
          </div>` : ''}

          <div id="dcm-row-universal-discount" class="d-flex justify-content-between pms-text-amber-800 fw-bold ${Number(f.universal_discount_amount || 0) > 0 ? '' : 'd-none'}">
            <span><i class="fa-solid fa-tags pms-text-amber-600 me-1"></i> Universal Discount (<span id="dcm-univ-disc-rate-label">${f.universal_discount_type === 'amount' ? ('₹' + Math.round(Number(f.universal_discount_amount || 0))) : (Number(f.universal_discount_value || 0) + '%')}</span>)</span>
            <span id="dcm-univ-disc-val-display" class="font-monospace">- ${dcmFormatINR(Number(f.universal_discount_amount || 0))}</span>
          </div>

          <div class="mt-2 pms-p-3 rounded-3 border ${netBalance > 0.01 ? 'pms-bg-rose-50 pms-border-rose-200' : 'pms-bg-emerald-50 pms-border-emerald-200'} d-flex align-items-center justify-content-between">
            <div>
              <div class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider ${netBalance > 0.01 ? 'pms-text-rose-700' : 'pms-text-emerald-700'}">
                ${netBalance > 0.01 ? 'Net Balance Due' : 'All Payments Settled'}
              </div>
              ${netBalance > 0.01 ? `
              <div class="pms-text-10px font-monospace pms-text-rose-600 pms-mt-0-5">
                Room: ${dcmFormatINR(roomDue)} &bull; Food: ${dcmFormatINR(foodDue)} &bull; Svc: ${dcmFormatINR(extraDue)}
              </div>` : ''}
            </div>
            <div id="dcm-net-balance-due" class="font-monospace pms-text-base pms-sm-text-lg fw-bolder ${netBalance > 0.01 ? 'pms-text-rose-700' : 'pms-text-emerald-700'}">
              ${dcmFormatINR(netBalance)}
            </div>
          </div>
        </div>
      </div>
    `;

    let actionHtml = '';
    const isAttachOn = Boolean(f.food_bill_attach_flag || window.attachFoodToRoomTariffFlag);
    const dcmBillOptionsCard = `
      <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-4 pms-p-3 pms-space-y-2 text-start">
        <div class="d-flex flex-wrap pms-sm-grid pms-sm-grid-cols-3 pms-gap-1-5">
          <button type="button" onclick="printDirectCheckoutInvoice('combined')" class="pms-flex-1 pms-min-w-90px pms-py-1-5 px-2 rounded-2 border pms-border-indigo-200 pms-bg-indigo-50 pms-hover-bg-indigo-100 pms-text-indigo-800 pms-text-11px fw-bold pms-cursor-pointer">
            <i class="fa-solid fa-receipt me-1"></i>Combined
          </button>
          <button type="button" onclick="printDirectCheckoutInvoice('room')" class="pms-flex-1 pms-min-w-90px pms-py-1-5 px-2 rounded-2 border pms-border-sky-200 pms-bg-sky-50 pms-hover-bg-sky-100 pms-text-sky-800 pms-text-11px fw-bold pms-cursor-pointer">
            <i class="fa-solid fa-bed me-1"></i>Room Bill
          </button>
          <button type="button" onclick="printDirectCheckoutInvoice('food')" class="pms-flex-1 pms-min-w-90px pms-py-1-5 px-2 rounded-2 border pms-border-amber-200 pms-bg-amber-50 pms-hover-bg-amber-100 pms-text-amber-800 pms-text-11px fw-bold pms-cursor-pointer">
            <i class="fa-solid fa-utensils me-1"></i>Food Bill
          </button>
        </div>
      </div>
    `;
    if (isCheckedOut) {
      actionHtml = dcmBillOptionsCard + `
        <div class="pms-bg-slate-800 text-white rounded-4 p-3 shadow-sm text-center pms-space-y-2">
          <div class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 py-1 rounded-pill pms-bg-emerald-500-20 pms-text-emerald-300 pms-text-xs fw-bold">
            <i class="fa-solid fa-circle-check"></i> Guest Already Checked Out
          </div>
          <p class="pms-text-11px pms-text-slate-300 m-0">This reservation is completed and locked. You can print the final bill below.</p>
          <button type="button" onclick="printDirectCheckoutInvoice('combined')" class="w-100 pms-py-2-5 rounded-3 bg-white pms-text-slate-900 pms-hover-bg-slate-100 fw-bold pms-text-xs pms-cursor-pointer pms-transition-colors">
            <i class="fa-solid fa-print pms-mr-1-5"></i> Print Final GST Invoice
          </button>
        </div>
      `;
    } else if (!isSettled) {
      actionHtml = dcmBillOptionsCard + `
        <div class="bg-white border border-2 pms-border-emerald-200 rounded-4 pms-p-3-5 pms-sm-p-4 shadow-sm pms-space-y-3">
          <div class="d-flex align-items-center justify-content-between">
            <h5 class="pms-text-xs fw-bolder pms-text-emerald-800 text-uppercase pms-tracking-wider m-0 d-flex align-items-center pms-gap-1-5">
              <i class="fa-solid fa-money-bill-wave pms-text-emerald-600"></i> Settlement & Direct Checkout
            </h5>
            <div class="d-flex align-items-center gap-1 flex-wrap">
              <button type="button" onclick="dcmFillAmount(${netBalance})" class="px-2 pms-py-0-5 rounded-1 pms-bg-emerald-100 pms-hover-bg-emerald-200 pms-text-emerald-800 pms-text-10px fw-bold pms-cursor-pointer">Full</button>
              ${roomDue > 0.01 && foodDue > 0.01 ? `
                <button type="button" onclick="dcmFillAmount(${roomDue})" class="px-2 pms-py-0-5 rounded-1 pms-bg-indigo-100 pms-hover-bg-indigo-200 pms-text-indigo-800 pms-text-10px fw-bold pms-cursor-pointer">Room</button>
                <button type="button" onclick="dcmFillAmount(${foodDue})" class="px-2 pms-py-0-5 rounded-1 pms-bg-amber-100 pms-hover-bg-amber-200 pms-text-amber-800 pms-text-10px fw-bold pms-cursor-pointer">Food</button>
              ` : ''}
            </div>
          </div>

          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5">
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Settlement Amount (₹)</label>
              <input type="number" step="0.01" min="0" id="dcm-settle-amount" value="${netBalance.toFixed(2)}" class="w-100 pms-h-9 pms-px-3 rounded-3 border pms-border-emerald-300 pms-bg-emerald-50-40 font-monospace fw-bolder pms-text-sm pms-text-slate-900 pms-focus-outline-none pms-focus-border-emerald-600">
            </div>
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-amber-800 text-uppercase mb-1 d-flex align-items-center gap-1">
                <i class="fa-solid fa-tags pms-text-amber-600"></i> Universal Discount
              </label>
              <div class="d-flex align-items-center pms-gap-1-5">
                <select id="dcm-univ-disc-type" onchange="onDcmUniversalDiscountChange()" class="pms-h-9 px-2 rounded-3 border pms-border-amber-300 pms-bg-amber-50-70 pms-text-xs fw-bold pms-text-amber-900 pms-focus-outline-none pms-focus-border-amber-500">
                  <option value="percentage">% Off</option>
                  <option value="amount">₹ Off</option>
                </select>
                <input type="number" id="dcm-univ-disc-val" value="0" min="0" step="any" oninput="onDcmUniversalDiscountChange()" placeholder="0" class="pms-h-9 pms-flex-1 pms-min-w-0 pms-px-2-5 rounded-3 border pms-border-amber-300 pms-bg-amber-50-40 pms-text-xs fw-bold pms-text-slate-900 pms-focus-outline-none pms-focus-border-amber-500">
              </div>
            </div>
          </div>

          <div>
            <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Payment Mode</label>
            <select id="dcm-settle-mode" class="w-100 pms-h-9 pms-px-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-bold pms-text-slate-800 pms-focus-outline-none pms-focus-border-emerald-600">
              @foreach($paymentModes ?? [] as $pm)
                <option value="{{ $pm->id }}">{{ $pm->name }}</option>
              @endforeach
            </select>
          </div>

          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5">
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Txn / Ref # (Optional)</label>
              <input type="text" id="dcm-settle-txn" placeholder="UPI / Card / Ref #" class="w-100 pms-px-3 pms-py-1-5 rounded-3 border pms-border-slate-200 pms-text-xs fw-medium pms-text-slate-800 pms-focus-outline-none pms-focus-border-emerald-600">
            </div>
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Remarks</label>
              <input type="text" id="dcm-settle-remarks" placeholder="Settlement note..." class="w-100 pms-px-3 pms-py-1-5 rounded-3 border pms-border-slate-200 pms-text-xs fw-medium pms-text-slate-800 pms-focus-outline-none pms-focus-border-emerald-600">
            </div>
          </div>

          <label class="d-flex align-items-center gap-2 pms-p-2-5 rounded-3 pms-bg-rose-50-80 border pms-border-rose-200 pms-cursor-pointer pms-text-xs fw-bold pms-text-rose-800">
            <input type="checkbox" id="dcm-auto-checkout" checked class="pms-accent-rose-600 pms-w-4 pms-h-4 pms-cursor-pointer">
            <span>Complete Check-Out immediately after settlement</span>
          </label>

          <button type="button" id="dcm-btn-settle-submit" onclick="executeDirectCheckoutSettlement()" class="w-100 pms-py-2-5 px-3 rounded-3 pms-bg-gradient-to-r pms-from-emerald-600 pms-to-teal-600 pms-hover-from-emerald-700 pms-hover-to-teal-700 text-white fw-bold pms-text-xs pms-sm-text-sm shadow-sm pms-transition-all pms-cursor-pointer d-flex align-items-center justify-content-center gap-2">
            <i class="fa-solid fa-check-double"></i>
            <span>Settle & Direct Check-Out</span>
          </button>
        </div>
      `;
    } else {
      actionHtml = dcmBillOptionsCard + `
        <div class="bg-white border border-2 pms-border-rose-200 rounded-4 p-3 shadow-sm pms-space-y-3">
          <div class="d-flex align-items-center gap-2 pms-text-emerald-700 pms-text-xs fw-bold">
            <i class="fa-solid fa-circle-check pms-text-base"></i>
            <span>Balance is ₹ 0.00 — Ready for Direct Check-Out!</span>
          </div>
          <button type="button" id="dcm-btn-only-checkout" onclick="executeDirectOnlyCheckout()" class="w-100 pms-py-2-5 px-3 rounded-3 pms-bg-gradient-to-r pms-from-rose-600 pms-to-rose-700 pms-hover-from-rose-700 pms-hover-to-rose-800 text-white fw-bold pms-text-xs pms-sm-text-sm shadow-sm pms-transition-all pms-cursor-pointer d-flex align-items-center justify-content-center gap-2">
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
        row.classList.remove('d-none');
        if (lbl) lbl.textContent = u.label;
        if (disp) disp.textContent = '- ' + dcmFormatINR(u.amount);
      } else {
        row.classList.add('d-none');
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
        if (modal && !modal.classList.contains('d-none')) {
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
