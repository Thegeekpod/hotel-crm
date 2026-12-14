<!-- ========================================================================= -->
<!-- FRONT OFFICE DASHBOARD: DYNAMIC RIGHT SIDEBAR STATS DRILL-DOWN MODAL      -->
<!-- Responsive Design with Room-wise & Guest-wise views                       -->
<!-- ========================================================================= -->

<div class="position-fixed pms-inset-0 pms-z-60 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-2 pms-sm-p-4 d-none" id="stats-drilldown-modal">
  <div class="bg-white rounded-4 shadow-lg border pms-border-slate-200-90 w-100 pms-max-w-4xl pms-h-94vh pms-sm-h-88vh d-flex flex-column overflow-hidden pms-animate-in pms-fade-in pms-zoom-in pms-duration-150">
    
    <!-- Modal Header (Gradient changes dynamically based on category) -->
    <div id="sdm-header" class="pms-bg-gradient-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-3 pms-py-3 pms-sm-px-6 pms-sm-py-3-5 d-flex justify-content-between align-items-center flex-shrink-0 pms-transition-colors pms-duration-200">
      <div class="d-flex align-items-center pms-gap-2-5 pms-sm-gap-3 pms-min-w-0">
        <div id="sdm-icon-box" class="pms-w-8 pms-h-8 pms-sm-w-10 pms-sm-h-10 rounded-3 pms-bg-white-20 d-flex align-items-center justify-content-center pms-text-sm pms-sm-text-lg text-white shadow-sm flex-shrink-0">
          <i id="sdm-header-icon" class="fa-solid fa-chart-pie"></i>
        </div>
        <div class="pms-min-w-0">
          <div class="d-flex align-items-center gap-2">
            <h3 id="sdm-title" class="pms-text-sm pms-sm-text-base fw-bolder text-white pms-tracking-tight m-0 lh-sm text-truncate">Live Occupancy Directory</h3>
            <span id="sdm-count-badge" class="pms-text-11px pms-sm-text-xs fw-bolder px-2 pms-py-0-5 rounded-pill pms-bg-white-25 text-white flex-shrink-0">0</span>
          </div>
          <p id="sdm-subtitle" class="pms-text-10px pms-sm-text-xs pms-text-white-80 fw-medium pms-mt-0-5 m-0 lh-sm text-truncate">Detailed list breakdown</p>
        </div>
      </div>
      <button type="button" onclick="closeStatsDrilldownModal()" class="pms-w-7 pms-h-7 pms-sm-w-8 pms-sm-h-8 rounded-pill pms-bg-white-15 pms-hover-bg-white-25 text-white d-flex align-items-center justify-content-center pms-text-lg pms-sm-text-xl pms-transition-all pms-cursor-pointer lh-1 pms-border-none flex-shrink-0 ms-2">
        &times;
      </button>
    </div>

    <!-- Category Tabs Navigation (Easy horizontal touch scrolling) -->
    <div class="pms-bg-slate-100-90 border-bottom pms-border-slate-200 pms-px-3 py-2 pms-sm-px-4 d-flex align-items-center pms-gap-1-5 overflow-x-auto scrollbar-none flex-shrink-0 touch-pan-x" id="sdm-tabs-bar">
      <button type="button" class="sdm-tab-btn pms-px-2-5 py-1 pms-sm-py-1-5 rounded-2 pms-text-11px pms-sm-text-xs fw-bold pms-transition-all pms-cursor-pointer text-nowrap bg-white pms-text-slate-800 shadow-sm border pms-border-slate-200" data-type="occupied" onclick="switchStatsDrilldownTab('occupied')">
        <i class="fa-solid fa-bed pms-text-rose-500 me-1"></i> Occupied <span id="tab-cnt-occupied" class="ms-1 pms-px-1-5 pms-py-0-2 rounded-1 pms-bg-rose-50 pms-text-rose-700 pms-text-10px font-monospace">0</span>
      </button>
      <button type="button" class="sdm-tab-btn pms-px-2-5 py-1 pms-sm-py-1-5 rounded-2 pms-text-11px pms-sm-text-xs fw-bold pms-transition-all pms-cursor-pointer text-nowrap bg-transparent pms-text-slate-600 pms-hover-bg-white pms-hover-text-slate-800 border pms-border-transparent" data-type="dirty" onclick="switchStatsDrilldownTab('dirty')">
        <i class="fa-solid fa-hand-sparkles pms-text-amber-500 me-1"></i> Dirty <span id="tab-cnt-dirty" class="ms-1 pms-px-1-5 pms-py-0-2 rounded-1 pms-bg-amber-50 pms-text-amber-700 pms-text-10px font-monospace">0</span>
      </button>
      <button type="button" class="sdm-tab-btn pms-px-2-5 py-1 pms-sm-py-1-5 rounded-2 pms-text-11px pms-sm-text-xs fw-bold pms-transition-all pms-cursor-pointer text-nowrap bg-transparent pms-text-slate-600 pms-hover-bg-white pms-hover-text-slate-800 border pms-border-transparent" data-type="arrival_hold" onclick="switchStatsDrilldownTab('arrival_hold')">
        <i class="fa-solid fa-clock pms-text-amber-600 me-1"></i> Arrivals Hold <span id="tab-cnt-arrival_hold" class="ms-1 pms-px-1-5 pms-py-0-2 rounded-1 pms-bg-amber-50 pms-text-amber-700 pms-text-10px font-monospace">0</span>
      </button>
      <button type="button" class="sdm-tab-btn pms-px-2-5 py-1 pms-sm-py-1-5 rounded-2 pms-text-11px pms-sm-text-xs fw-bold pms-transition-all pms-cursor-pointer text-nowrap bg-transparent pms-text-slate-600 pms-hover-bg-white pms-hover-text-slate-800 border pms-border-transparent" data-type="checked_in" onclick="switchStatsDrilldownTab('checked_in')">
        <i class="fa-solid fa-arrow-right-to-bracket pms-text-emerald-600 me-1"></i> Today's In <span id="tab-cnt-checked_in" class="ms-1 pms-px-1-5 pms-py-0-2 rounded-1 pms-bg-emerald-50 pms-text-emerald-700 pms-text-10px font-monospace">0</span>
      </button>
      <button type="button" class="sdm-tab-btn pms-px-2-5 py-1 pms-sm-py-1-5 rounded-2 pms-text-11px pms-sm-text-xs fw-bold pms-transition-all pms-cursor-pointer text-nowrap bg-transparent pms-text-slate-600 pms-hover-bg-white pms-hover-text-slate-800 border pms-border-transparent" data-type="checked_out" onclick="switchStatsDrilldownTab('checked_out')">
        <i class="fa-solid fa-arrow-right-from-bracket pms-text-rose-500 me-1"></i> Today's Out <span id="tab-cnt-checked_out" class="ms-1 pms-px-1-5 pms-py-0-2 rounded-1 pms-bg-rose-50 pms-text-rose-700 pms-text-10px font-monospace">0</span>
      </button>
      <button type="button" class="sdm-tab-btn pms-px-2-5 py-1 pms-sm-py-1-5 rounded-2 pms-text-11px pms-sm-text-xs fw-bold pms-transition-all pms-cursor-pointer text-nowrap bg-transparent pms-text-slate-600 pms-hover-bg-white pms-hover-text-slate-800 border pms-border-transparent" data-type="total_pax" onclick="switchStatsDrilldownTab('total_pax')">
        <i class="fa-solid fa-users pms-text-indigo-500 me-1"></i> Total Pax <span id="tab-cnt-total_pax" class="ms-1 pms-px-1-5 pms-py-0-2 rounded-1 pms-bg-indigo-50 pms-text-indigo-700 pms-text-10px font-monospace">0</span>
      </button>
    </div>

    <!-- Live Search & Filter Bar -->
    <div class="pms-px-3-5 py-2 pms-sm-px-4 pms-sm-py-2-5 bg-white border-bottom pms-border-slate-200-80 d-flex align-items-center justify-content-between pms-gap-3 flex-shrink-0">
      <div class="position-relative pms-flex-1 pms-max-w-sm pms-sm-max-w-md">
        <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs pe-none"></i>
        <input type="text" id="sdm-search-input" oninput="filterDrilldownItems(this.value)" placeholder="Search room #, guest, phone..." class="w-100 pms-pl-8 pms-sm-pl-9 pms-pr-3 pms-py-1-5 rounded-2 pms-text-xs fw-medium border pms-border-slate-200 pms-bg-slate-50 pms-focus-bg-white pms-focus-outline-none pms-focus-border-indigo-500 pms-transition-colors">
      </div>
      <div class="d-flex align-items-center gap-2 pms-text-11px pms-sm-text-xs fw-bold pms-text-slate-500 flex-shrink-0">
        <span id="sdm-records-showing">Showing 0 item(s)</span>
      </div>
    </div>

    <!-- Modal Scrollable Content Area (min-h-0 + flex-1 guarantees scrolling on mobile) -->
    <div class="pms-flex-1 pms-min-h-0 overflow-y-auto pms-p-3 pms-sm-p-4 pms-bg-slate-50 pms-space-y-2-5 overscroll-contain" id="sdm-content-area">
      <!-- Loading Skeleton -->
      <div id="sdm-loading" class="pms-space-y-2-5 py-3">
        <div class="pms-h-16 pms-bg-slate-200-80 rounded-3 pms-animate-pulse"></div>
        <div class="pms-h-16 pms-bg-slate-200-80 rounded-3 pms-animate-pulse"></div>
        <div class="pms-h-16 pms-bg-slate-200-80 rounded-3 pms-animate-pulse"></div>
      </div>

      <!-- Container where records render -->
      <div id="sdm-items-container" class="pms-space-y-2-5 d-none"></div>

      <!-- Empty State -->
      <div id="sdm-empty-state" class="py-5 text-center d-none">
        <div class="pms-w-12 pms-h-12 rounded-pill pms-bg-slate-100 pms-text-slate-400 mx-auto d-flex align-items-center justify-content-center pms-text-xl mb-2">
          <i class="fa-solid fa-inbox"></i>
        </div>
        <h4 id="sdm-empty-title" class="pms-text-sm fw-bold pms-text-slate-700 m-0">No records found</h4>
        <p id="sdm-empty-desc" class="pms-text-xs pms-text-slate-400 mt-1 m-0">There are currently no items under this category.</p>
      </div>
    </div>

    <!-- Modal Footer -->
    <div class="bg-white border-top pms-border-slate-200 px-3 pms-py-2-5 pms-sm-px-5 pms-sm-py-3 d-flex align-items-center justify-content-between flex-shrink-0">
      <div class="pms-text-11px pms-sm-text-xs fw-semibold pms-text-slate-500 d-flex align-items-center pms-gap-1-5 text-truncate">
        <i class="fa-solid fa-hotel pms-text-amber-500 flex-shrink-0"></i> <span>Hotel Sagar Sonnet Live Directory</span>
      </div>
      <div class="d-flex align-items-center gap-2 flex-shrink-0">
        <button type="button" onclick="closeStatsDrilldownModal()" class="pms-px-3-5 pms-py-1-5 rounded-2 border pms-border-slate-200 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 pms-text-xs fw-bold pms-cursor-pointer pms-transition-colors">
          Close
        </button>
      </div>
    </div>

  </div>
</div>

<script>
  // Safe HTML Escaping (always defined locally so no dependency errors)
  function sdmEscape(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  let currentDrilldownType = 'occupied';
  let drilldownRawData = null;
  let drilldownActiveItems = [];

  const categoryThemeConfig = {
    occupied: {
      gradient: 'from-rose-600 to-rose-700',
      icon: 'fa-bed',
      badge: 'rose'
    },
    cleaned: {
      gradient: 'from-emerald-600 to-teal-700',
      icon: 'fa-broom',
      badge: 'emerald'
    },
    dirty: {
      gradient: 'from-amber-600 to-amber-700',
      icon: 'fa-hand-sparkles',
      badge: 'amber'
    },
    blocked: {
      gradient: 'from-slate-700 to-slate-800',
      icon: 'fa-ban',
      badge: 'slate'
    },
    arrival_hold: {
      gradient: 'from-amber-600 to-amber-700',
      icon: 'fa-clock',
      badge: 'amber'
    },
    expected_arrival: {
      gradient: 'from-cyan-600 to-blue-600',
      icon: 'fa-plane-arrival',
      badge: 'cyan'
    },
    checked_in: {
      gradient: 'from-emerald-600 to-teal-600',
      icon: 'fa-arrow-right-to-bracket',
      badge: 'emerald'
    },
    checked_out: {
      gradient: 'from-red-600 to-rose-700',
      icon: 'fa-arrow-right-from-bracket',
      badge: 'rose'
    },
    total_pax: {
      gradient: 'from-indigo-600 to-purple-700',
      icon: 'fa-users',
      badge: 'indigo'
    },
    occupancy: {
      gradient: 'from-indigo-600 to-violet-700',
      icon: 'fa-chart-pie',
      badge: 'indigo'
    }
  };

  /**
   * Main entrypoint to open drill-down modal from right sidebar
   */
  async function openStatsDrilldownModal(type = 'occupied') {
    currentDrilldownType = type;
    const modal = document.getElementById('stats-drilldown-modal');
    if (!modal) return;

    modal.classList.remove('d-none');
    document.body.style.overflow = 'hidden';

    // Reset search input
    const searchInput = document.getElementById('sdm-search-input');
    if (searchInput) searchInput.value = '';

    // Show loading skeleton
    document.getElementById('sdm-loading').classList.remove('d-none');
    document.getElementById('sdm-items-container').classList.add('d-none');
    document.getElementById('sdm-empty-state').classList.add('d-none');

    applyDrilldownHeaderTheme(type);
    highlightActiveDrilldownTab(type);

    await fetchAndRenderDrilldownData(type);
  }

  function closeStatsDrilldownModal() {
    const modal = document.getElementById('stats-drilldown-modal');
    if (modal) modal.classList.add('d-none');
    document.body.style.overflow = '';
  }

  function switchStatsDrilldownTab(type) {
    if (currentDrilldownType === type) return;
    currentDrilldownType = type;
    applyDrilldownHeaderTheme(type);
    highlightActiveDrilldownTab(type);

    const searchInput = document.getElementById('sdm-search-input');
    if (searchInput) searchInput.value = '';

    document.getElementById('sdm-loading').classList.remove('d-none');
    document.getElementById('sdm-items-container').classList.add('d-none');
    document.getElementById('sdm-empty-state').classList.add('d-none');

    fetchAndRenderDrilldownData(type);
  }

  function highlightActiveDrilldownTab(type) {
    document.querySelectorAll('.sdm-tab-btn').forEach(btn => {
      const bType = btn.getAttribute('data-type');
      if (bType === type) {
        btn.className = 'sdm-tab-btn pms-px-2-5 py-1 pms-sm-py-1-5 rounded-2 pms-text-11px pms-sm-text-xs fw-bold pms-transition-all pms-cursor-pointer text-nowrap bg-white pms-text-slate-800 shadow-sm border pms-border-slate-300 pms-ring-2 pms-ring-indigo-400';
      } else {
        btn.className = 'sdm-tab-btn pms-px-2-5 py-1 pms-sm-py-1-5 rounded-2 pms-text-11px pms-sm-text-xs fw-bold pms-transition-all pms-cursor-pointer text-nowrap bg-transparent pms-text-slate-600 pms-hover-bg-white pms-hover-text-slate-800 border pms-border-transparent';
      }
    });
  }

  function applyDrilldownHeaderTheme(type) {
    const header = document.getElementById('sdm-header');
    const icon = document.getElementById('sdm-header-icon');
    const conf = categoryThemeConfig[type] || categoryThemeConfig.occupancy;

    if (header) {
      header.className = `pms-bg-gradient-to-r ${conf.gradient} text-white px-3 pms-py-3 pms-sm-px-6 pms-sm-py-3-5 d-flex justify-content-between align-items-center flex-shrink-0 pms-transition-colors pms-duration-200`;
    }
    if (icon) {
      icon.className = `fa-solid ${conf.icon}`;
    }
  }

  async function fetchAndRenderDrilldownData(type) {
    try {
      const urlParams = new URLSearchParams(window.location.search);
      const selDate = urlParams.get('date') || '';
      const endpoint = `{{ route('frontoffice.dashboard.drilldown') }}?type=${encodeURIComponent(type)}&date=${encodeURIComponent(selDate)}`;
      
      const res = await fetch(endpoint, {
        headers: { 'Accept': 'application/json' }
      });
      
      const data = await res.json().catch(() => null);
      if (!res.ok || !data?.success) {
        throw new Error(data?.message || `HTTP error ${res.status}: ${res.statusText}`);
      }

      drilldownRawData = data;
      drilldownActiveItems = data.items || [];

      // Update Header Titles
      document.getElementById('sdm-title').textContent = data.title || 'Directory';
      document.getElementById('sdm-subtitle').textContent = data.subtitle || '';
      document.getElementById('sdm-count-badge').textContent = drilldownActiveItems.length;

      // Update Counts on all tabs
      if (data.counts) {
        Object.keys(data.counts).forEach(k => {
          const el = document.getElementById(`tab-cnt-${k}`);
          if (el) el.textContent = data.counts[k];
        });
      }

      renderDrilldownItemsList(drilldownActiveItems, data.view_mode);
    } catch (err) {
      console.error('Drilldown fetch error:', err);
      document.getElementById('sdm-loading').classList.add('d-none');
      document.getElementById('sdm-items-container').classList.add('d-none');
      document.getElementById('sdm-empty-state').classList.remove('d-none');
      document.getElementById('sdm-empty-title').textContent = 'Unable to load records';
      document.getElementById('sdm-empty-desc').textContent = err.message || 'An error occurred while loading records.';
    }
  }

  function filterDrilldownItems(keyword) {
    if (!drilldownActiveItems) return;
    const q = (keyword || '').toLowerCase().trim();
    const mode = drilldownRawData?.view_mode || 'guest';

    if (!q) {
      renderDrilldownItemsList(drilldownActiveItems, mode);
      return;
    }

    const filtered = drilldownActiveItems.filter(item => {
      const rm = String(item.room_number || '').toLowerCase();
      const gName = String(item.guest_name || item.primary_guest || '').toLowerCase();
      const phone = String(item.mobile || item.guest_mobile || '').toLowerCase();
      const cat = String(item.category || '').toLowerCase();
      const flr = String(item.floor || '').toLowerCase();
      const resId = String(item.reserve_id || '').toLowerCase();

      return rm.includes(q) || gName.includes(q) || phone.includes(q) || cat.includes(q) || flr.includes(q) || resId.includes(q);
    });

    renderDrilldownItemsList(filtered, mode);
  }

  function renderDrilldownItemsList(items, viewMode) {
    document.getElementById('sdm-loading').classList.add('d-none');
    const container = document.getElementById('sdm-items-container');
    const emptyState = document.getElementById('sdm-empty-state');
    const showingEl = document.getElementById('sdm-records-showing');

    if (showingEl) showingEl.textContent = `Showing ${items.length} item(s)`;

    if (!items || items.length === 0) {
      container.classList.add('d-none');
      emptyState.classList.remove('d-none');
      document.getElementById('sdm-empty-title').textContent = 'No records found';
      document.getElementById('sdm-empty-desc').textContent = 'There are currently no items under this category.';
      return;
    }

    emptyState.classList.add('d-none');
    container.classList.remove('d-none');

    let html = '';
    if (viewMode === 'room') {
      html = items.map(rm => renderRoomWiseRow(rm)).join('');
    } else {
      html = items.map(g => renderGuestWiseRow(g)).join('');
    }

    container.innerHTML = html;
  }

  /**
   * Mode A: Room-wise row rendering (Occupied, Clean, Dirty, Blocked)
   * Fully responsive across mobile & desktop
   */
  function renderRoomWiseRow(rm) {
    const isOcc = rm.is_occupied || rm.status === 'occupied';
    const isClean = rm.is_clean || rm.status === 'available';
    const isDirty = rm.is_dirty || rm.status === 'dirty';
    const isBlocked = rm.is_blocked || rm.status === 'blocked';

    let statusPill = '';
    if (isOcc) {
      statusPill = `<span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bolder pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200">Occupied</span>`;
    } else if (isClean) {
      statusPill = `<span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bolder pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">Clean & Ready</span>`;
    } else if (isDirty) {
      statusPill = `<span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bolder pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200">Dirty / Cleaning Due</span>`;
    } else {
      statusPill = `<span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bolder pms-bg-slate-100 pms-text-slate-700 border pms-border-slate-200">Blocked / Maintenance</span>`;
    }

    let guestContent = '';
    if (isOcc && rm.guest_name) {
      guestContent = `
        <div class="mt-2 pt-2 border-top pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-1-5 pms-text-xs">
          <div class="d-flex flex-wrap align-items-center pms-gap-1-5 pms-sm-gap-2">
            <span class="fw-bold pms-text-slate-800 d-flex align-items-center gap-1"><i class="fa-solid fa-user pms-text-indigo-500 pms-text-11px"></i>${sdmEscape(rm.guest_name)}</span>
            <span class="pms-text-slate-300">•</span>
            <span class="font-monospace pms-text-slate-600 d-flex align-items-center gap-1"><i class="fa-solid fa-phone pms-text-emerald-600 pms-text-10px"></i>${sdmEscape(rm.guest_mobile || '-')}</span>
            ${rm.pax_count > 1 ? `<span class="pms-text-10px fw-bold pms-px-1-5 pms-py-0-2 rounded-1 pms-bg-indigo-50 pms-text-indigo-700">${rm.pax_count} Pax</span>` : ''}
          </div>
          <div class="d-flex flex-wrap align-items-center gap-2 pms-sm-gap-3 font-monospace pms-text-11px">
            <span class="pms-text-slate-500">In: <b>${rm.checkin_date || 'Today'}</b></span>
            <span class="pms-text-slate-300">•</span>
            <span class="pms-text-slate-500">Out: <b>${rm.checkout_date || 'Tomorrow'}</b></span>
            <span class="pms-text-slate-300">•</span>
            <span class="fw-bold ${rm.balance > 0.01 ? 'pms-text-rose-600' : 'pms-text-emerald-600'}">Due: ₹ ${Number(rm.balance || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})}</span>
          </div>
        </div>
      `;
    }

    let actions = '';
    if (isOcc) {
      actions = `
        <div class="d-flex align-items-center gap-1 flex-shrink-0 flex-wrap flex-sm-nowrap">
          <button type="button" class="pms-px-2-5 py-1 rounded-2 pms-text-xs fw-bold pms-bg-indigo-50 pms-hover-bg-indigo-100 pms-text-indigo-700 border pms-border-indigo-200 pms-transition-colors pms-cursor-pointer" onclick="openRoomDossierDirect('${rm.room_number}')" title="View Guest Dossier">
            Dossier
          </button>
          <a href="{{ url('pos') }}?room_id=${rm.id}&room=${rm.room_number}" class="pms-px-2-5 py-1 rounded-2 pms-text-xs fw-bold pms-bg-emerald-50 pms-hover-bg-emerald-100 pms-text-emerald-800 border pms-border-emerald-200 pms-transition-colors pms-cursor-pointer" title="Direct POS Order">
            Direct POS
          </a>
          <a href="{{ url('front-office/checkout') }}?search=R${rm.room_number}&all_dates=1&booking_id=${rm.booking_id || ''}&action=settle" class="pms-px-2-5 py-1 rounded-2 pms-text-xs fw-bold pms-bg-purple-50 pms-hover-bg-purple-100 pms-text-purple-800 border pms-border-purple-200 pms-transition-colors pms-cursor-pointer" title="Settlement / Check-Out">
            Settle
          </a>
        </div>
      `;
    } else if (isClean) {
      actions = `
        <div class="d-flex align-items-center gap-1 flex-shrink-0">
          <button type="button" class="pms-px-3 py-1 rounded-2 pms-text-xs fw-bold pms-bg-emerald-600 pms-hover-bg-emerald-700 text-white pms-transition-colors pms-cursor-pointer shadow-sm" onclick="openReservationFromDrilldown('${rm.room_number}')">
            New Check-In
          </button>
        </div>
      `;
    } else if (isDirty) {
      actions = `
        <div class="d-flex align-items-center gap-1 flex-shrink-0">
          <button type="button" class="pms-px-3 py-1 rounded-2 pms-text-xs fw-bold pms-bg-amber-500 pms-hover-bg-amber-600 text-white pms-transition-colors pms-cursor-pointer shadow-sm" onclick="quickMarkRoomCleaned('${rm.room_number}')">
            Mark Cleaned
          </button>
        </div>
      `;
    } else if (isBlocked) {
      actions = `
        <div class="d-flex align-items-center gap-1 flex-shrink-0">
          <button type="button" class="pms-px-3 py-1 rounded-2 pms-text-xs fw-bold pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-transition-colors pms-cursor-pointer shadow-sm" onclick="quickActivateRoom('${rm.room_number}')">
            Activate Room
          </button>
        </div>
      `;
    }

    return `
      <div class="bg-white border pms-border-slate-200-90 rounded-3 pms-p-3 pms-sm-p-3-5 shadow-sm pms-hover-shadow-xs pms-transition-shadow">
        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
          <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
            <span class="pms-w-8 pms-h-8 pms-sm-w-9 pms-sm-h-9 rounded-3 pms-bg-slate-100 font-monospace fw-bolder pms-text-xs pms-sm-text-sm pms-text-slate-800 d-flex align-items-center justify-content-center border pms-border-slate-200 shadow-sm flex-shrink-0">
              ${rm.room_number}
            </span>
            <div class="pms-min-w-0">
              <div class="d-flex flex-wrap align-items-center pms-gap-1-5 pms-sm-gap-2">
                <span class="pms-text-xs fw-bold pms-text-slate-800 text-truncate">${sdmEscape(rm.category)}</span>
                <span class="pms-text-slate-400">•</span>
                <span class="pms-text-11px fw-semibold pms-text-slate-500">${sdmEscape(rm.floor)}</span>
                <span class="pms-text-slate-400">•</span>
                <span class="pms-text-11px font-monospace pms-text-slate-500">₹ ${rm.rate}/night</span>
              </div>
              <div class="pms-text-10px pms-text-slate-400 fw-medium pms-mt-0-5 text-truncate">
                Bedding: ${sdmEscape(rm.bedding)} &nbsp;|&nbsp; HK: <span class="fw-bold pms-text-slate-600">${sdmEscape(rm.housekeeping_status)}</span>
              </div>
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between justify-content-sm-end gap-2 flex-shrink-0 pms-pt-1-5 pms-sm-pt-0 border-top pms-sm-border-t-0 pms-border-slate-100">
            ${statusPill}
            ${actions}
          </div>
        </div>
        ${guestContent}
      </div>
    `;
  }

  /**
   * Mode B: Guest-wise row rendering (Arrivals Hold, Expected Arrival, Today's In, Today's Out, Total Pax)
   * Fully responsive across mobile & desktop
   */
  function renderGuestWiseRow(g) {
    const isOut = currentDrilldownType === 'checked_out';
    const isHold = currentDrilldownType === 'arrival_hold' || g.room_number === 'Unassigned (Hold)';

    let extraOccupants = '';
    if (g.additional_guests && g.additional_guests.length > 0) {
      extraOccupants = `
        <div class="pms-mt-1-5 d-flex flex-wrap gap-1 align-items-center">
          <span class="pms-text-10px fw-bold pms-text-slate-400">Extra Pax:</span>
          ${g.additional_guests.map(ag => `<span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-slate-100 pms-text-slate-700 pms-text-10px fw-medium">${sdmEscape(ag.name)}</span>`).join('')}
        </div>
      `;
    }

    let actions = '';
    if (isHold) {
      actions = `
        <a href="{{ url('front-office/arrivals') }}" class="pms-px-3 py-1 rounded-2 pms-text-xs fw-bold pms-bg-amber-500 pms-hover-bg-amber-600 text-white pms-transition-colors pms-cursor-pointer shadow-sm">
          Assign Room
        </a>
      `;
    } else if (currentDrilldownType === 'expected_arrival') {
      actions = `
        <a href="{{ url('front-office/arrivals') }}" class="pms-px-3 py-1 rounded-2 pms-text-xs fw-bold pms-bg-cyan-600 pms-hover-bg-cyan-700 text-white pms-transition-colors pms-cursor-pointer shadow-sm">
          Check-In
        </a>
      `;
    } else if (isOut) {
      actions = `
        <a href="{{ url('front-office/checkout') }}?search=R${g.room_number}&all_dates=1&booking_id=${g.booking_id || ''}&action=checkout" class="pms-px-3 py-1 rounded-2 pms-text-xs fw-bold pms-bg-rose-600 pms-hover-bg-rose-700 text-white pms-transition-colors pms-cursor-pointer shadow-sm">
          Checkout / Folio
        </a>
      `;
    } else {
      actions = `
        <button type="button" class="pms-px-2-5 py-1 rounded-2 pms-text-xs fw-bold pms-bg-indigo-50 pms-hover-bg-indigo-100 pms-text-indigo-700 border pms-border-indigo-200 pms-transition-colors pms-cursor-pointer" onclick="openRoomDossierDirect('${g.room_number}')" title="View Guest Dossier">
          Dossier
        </button>
      `;
    }

    return `
      <div class="bg-white border pms-border-slate-200-90 rounded-3 pms-p-3 pms-sm-p-3-5 shadow-sm pms-hover-shadow-xs pms-transition-shadow">
        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
          <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
            <div class="pms-w-8 pms-h-8 pms-sm-w-9 pms-sm-h-9 rounded-3 ${isHold ? 'pms-bg-amber-50 pms-text-amber-600 pms-border-amber-200' : 'pms-bg-indigo-50 pms-text-indigo-600 pms-border-indigo-200'} font-monospace fw-bolder pms-text-xs d-flex align-items-center justify-content-center border shadow-sm flex-shrink-0">
              ${isHold ? 'HOLD' : ('R' + (g.room_number || '-'))}
            </div>
            <div class="pms-min-w-0">
              <div class="d-flex flex-wrap align-items-center pms-gap-1-5 pms-sm-gap-2">
                <span class="pms-text-xs fw-bold pms-text-slate-800 text-truncate">${sdmEscape(g.guest_name || g.primary_guest || 'Guest')}</span>
                <span class="pms-text-slate-400">•</span>
                <span class="pms-text-11px font-monospace pms-text-slate-600 d-flex align-items-center gap-1"><i class="fa-solid fa-phone pms-text-emerald-600 pms-text-10px"></i>${sdmEscape(g.mobile || '-')}</span>
                ${g.city ? `<span class="pms-text-slate-400">•</span><span class="pms-text-10px pms-text-slate-500 text-truncate">${sdmEscape(g.city)}</span>` : ''}
              </div>
              <div class="pms-text-10px pms-text-slate-400 font-monospace pms-mt-0-5 text-truncate">
                Ref: <span class="fw-bold pms-text-indigo-600">${sdmEscape(g.reserve_id || '-')}</span> &nbsp;|&nbsp; Category: <span class="fw-semibold pms-text-slate-600">${sdmEscape(g.category || '-')}</span>
              </div>
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-end gap-2 flex-shrink-0 pt-1 pms-sm-pt-0">
            ${actions}
          </div>
        </div>

        <div class="mt-2 pt-2 border-top pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-1-5 pms-text-xs font-monospace">
          <div class="d-flex flex-wrap align-items-center gap-2 pms-sm-gap-3 pms-text-slate-500 pms-text-11px">
            <span>In: <b>${g.checkin_date || '-'}</b></span>
            <span class="pms-text-slate-300">•</span>
            <span>Out: <b>${g.checkout_date || '-'}</b></span>
            ${g.nights ? `<span class="pms-text-slate-300">•</span><span>${g.nights} Night(s)</span>` : ''}
            ${g.pax_count ? `<span class="pms-text-slate-300">•</span><span class="fw-bold pms-text-indigo-700">${g.pax_count} Pax</span>` : ''}
          </div>
          <div class="d-flex align-items-center gap-2 pms-text-xs">
            ${g.advance > 0 ? `<span class="pms-text-11px pms-text-emerald-600 fw-bold">Adv: ₹${Number(g.advance).toLocaleString('en-IN')}</span>` : ''}
            <span class="fw-bold ${g.balance > 0.01 ? 'pms-text-rose-600' : 'pms-text-emerald-600'}">
              ${g.balance > 0.01 ? 'Due: ₹ ' + Number(g.balance).toLocaleString('en-IN', {minimumFractionDigits: 2}) : '✓ Settled'}
            </span>
          </div>
        </div>
        ${extraOccupants}
      </div>
    `;
  }

  // Quick Action Helpers from inside Drilldown Modal
  function openRoomDossierDirect(roomNo) {
    if (!roomNo || roomNo.includes('Hold') || roomNo === '-') return;
    closeStatsDrilldownModal();
    const card = document.querySelector(`.rack-card[data-room="${roomNo}"]`);
    if (card && typeof openRoomDetailsModal === 'function') {
      openRoomDetailsModal(card);
    }
  }

  function openReservationFromDrilldown(roomNo) {
    closeStatsDrilldownModal();
    if (typeof openReservationModal === 'function') {
      openReservationModal(roomNo);
    }
  }

  async function quickMarkRoomCleaned(roomNo) {
    const cleanState = (window.allHousekeepingStates || []).find(h => /clean|sanit|ready|inspect/i.test(h.name));
    if (!cleanState) {
      if (typeof PmsAlert !== 'undefined') PmsAlert.toast('Clean housekeeping status not found.', 'warning');
      return;
    }

    try {
      const res = await fetch(`{{ route('frontoffice.room.update-status') }}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          room_number: roomNo,
          housekeeping_status_id: cleanState.id
        })
      });
      const data = await res.json();
      if (data.success) {
        if (typeof PmsAlert !== 'undefined') PmsAlert.toast(`Room ${roomNo} marked as Cleaned!`, 'success');
        // Refresh drilldown data
        fetchAndRenderDrilldownData(currentDrilldownType);
      } else {
        alert(data.message || 'Could not update status');
      }
    } catch (err) {
      console.error(err);
      alert('Error updating room status.');
    }
  }

  async function quickActivateRoom(roomNo) {
    const activeOp = (window.allOperationalStatuses || []).find(o => /^active/i.test(o.name)) || (window.allOperationalStatuses || []).find(o => !/block|blok|maintenance|order|inactive/i.test(o.name));
    if (!activeOp) {
      if (typeof PmsAlert !== 'undefined') PmsAlert.toast('Active operational status not found.', 'warning');
      return;
    }

    try {
      const res = await fetch(`{{ route('frontoffice.room.update-status') }}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          room_number: roomNo,
          operational_status_id: activeOp.id
        })
      });
      const data = await res.json();
      if (data.success) {
        if (typeof PmsAlert !== 'undefined') PmsAlert.toast(`Room ${roomNo} activated!`, 'success');
        fetchAndRenderDrilldownData(currentDrilldownType);
      } else {
        alert(data.message || 'Could not update status');
      }
    } catch (err) {
      console.error(err);
      alert('Error updating room status.');
    }
  }

  // Close drilldown on ESC or backdrop click
  document.addEventListener('DOMContentLoaded', function() {
    const modalBackdrop = document.getElementById('stats-drilldown-modal');
    if (modalBackdrop) {
      modalBackdrop.addEventListener('click', function(e) {
        if (e.target === this) {
          closeStatsDrilldownModal();
        }
      });
    }

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        const modal = document.getElementById('stats-drilldown-modal');
        if (modal && !modal.classList.contains('d-none')) {
          closeStatsDrilldownModal();
        }
      }
    });
  });

  window.openStatsDrilldownModal = openStatsDrilldownModal;
  window.closeStatsDrilldownModal = closeStatsDrilldownModal;
  window.switchStatsDrilldownTab = switchStatsDrilldownTab;
  window.filterDrilldownItems = filterDrilldownItems;
  window.openRoomDossierDirect = openRoomDossierDirect;
  window.openReservationFromDrilldown = openReservationFromDrilldown;
  window.quickMarkRoomCleaned = quickMarkRoomCleaned;
  window.quickActivateRoom = quickActivateRoom;
</script>
