<!-- ========================================================================= -->
<!-- FRONT OFFICE DASHBOARD: DYNAMIC RIGHT SIDEBAR STATS DRILL-DOWN MODAL      -->
<!-- Responsive Design with Room-wise & Guest-wise views                       -->
<!-- ========================================================================= -->

<div class="fixed inset-0 z-[60] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-2 sm:p-4 hidden" id="stats-drilldown-modal">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200/90 w-full max-w-4xl h-[94vh] sm:h-[88vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-150">
    
    <!-- Modal Header (Gradient changes dynamically based on category) -->
    <div id="sdm-header" class="bg-gradient-to-r from-indigo-600 to-indigo-700 text-white px-4 py-3 sm:px-6 sm:py-3.5 flex justify-between items-center shrink-0 transition-colors duration-200">
      <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
        <div id="sdm-icon-box" class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-white/20 flex items-center justify-center text-sm sm:text-lg text-white shadow-xs shrink-0">
          <i id="sdm-header-icon" class="fa-solid fa-chart-pie"></i>
        </div>
        <div class="min-w-0">
          <div class="flex items-center gap-2">
            <h3 id="sdm-title" class="text-sm sm:text-base font-black text-white tracking-tight m-0 leading-tight truncate">Live Occupancy Directory</h3>
            <span id="sdm-count-badge" class="text-[11px] sm:text-xs font-black px-2 py-0.5 rounded-full bg-white/25 text-white shrink-0">0</span>
          </div>
          <p id="sdm-subtitle" class="text-[10px] sm:text-xs text-white/80 font-medium mt-0.5 m-0 leading-tight truncate">Detailed list breakdown</p>
        </div>
      </div>
      <button type="button" onclick="closeStatsDrilldownModal()" class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-lg sm:text-xl transition-all cursor-pointer leading-none border-none shrink-0 ml-2">
        &times;
      </button>
    </div>

    <!-- Category Tabs Navigation (Easy horizontal touch scrolling) -->
    <div class="bg-slate-100/90 border-b border-slate-200 px-3 py-2 sm:px-4 flex items-center gap-1.5 overflow-x-auto scrollbar-none shrink-0 touch-pan-x" id="sdm-tabs-bar">
      <button type="button" class="sdm-tab-btn px-2.5 py-1 sm:py-1.5 rounded-lg text-[11px] sm:text-xs font-bold transition-all cursor-pointer whitespace-nowrap bg-white text-slate-800 shadow-2xs border border-slate-200" data-type="occupied" onclick="switchStatsDrilldownTab('occupied')">
        <i class="fa-solid fa-bed text-rose-500 mr-1"></i> Occupied <span id="tab-cnt-occupied" class="ml-1 px-1.5 py-0.2 rounded-md bg-rose-50 text-rose-700 text-[10px] font-mono">0</span>
      </button>
      <button type="button" class="sdm-tab-btn px-2.5 py-1 sm:py-1.5 rounded-lg text-[11px] sm:text-xs font-bold transition-all cursor-pointer whitespace-nowrap bg-transparent text-slate-600 hover:bg-white hover:text-slate-800 border border-transparent" data-type="dirty" onclick="switchStatsDrilldownTab('dirty')">
        <i class="fa-solid fa-hand-sparkles text-amber-500 mr-1"></i> Dirty <span id="tab-cnt-dirty" class="ml-1 px-1.5 py-0.2 rounded-md bg-amber-50 text-amber-700 text-[10px] font-mono">0</span>
      </button>
      <button type="button" class="sdm-tab-btn px-2.5 py-1 sm:py-1.5 rounded-lg text-[11px] sm:text-xs font-bold transition-all cursor-pointer whitespace-nowrap bg-transparent text-slate-600 hover:bg-white hover:text-slate-800 border border-transparent" data-type="blocked" onclick="switchStatsDrilldownTab('blocked')">
        <i class="fa-solid fa-ban text-slate-500 mr-1"></i> Blocked <span id="tab-cnt-blocked" class="ml-1 px-1.5 py-0.2 rounded-md bg-slate-200 text-slate-700 text-[10px] font-mono">0</span>
      </button>
      <button type="button" class="sdm-tab-btn px-2.5 py-1 sm:py-1.5 rounded-lg text-[11px] sm:text-xs font-bold transition-all cursor-pointer whitespace-nowrap bg-transparent text-slate-600 hover:bg-white hover:text-slate-800 border border-transparent" data-type="arrival_hold" onclick="switchStatsDrilldownTab('arrival_hold')">
        <i class="fa-solid fa-clock text-amber-600 mr-1"></i> Arrivals Hold <span id="tab-cnt-arrival_hold" class="ml-1 px-1.5 py-0.2 rounded-md bg-amber-50 text-amber-700 text-[10px] font-mono">0</span>
      </button>
      <button type="button" class="sdm-tab-btn px-2.5 py-1 sm:py-1.5 rounded-lg text-[11px] sm:text-xs font-bold transition-all cursor-pointer whitespace-nowrap bg-transparent text-slate-600 hover:bg-white hover:text-slate-800 border border-transparent" data-type="expected_arrival" onclick="switchStatsDrilldownTab('expected_arrival')">
        <i class="fa-solid fa-plane-arrival text-cyan-500 mr-1"></i> Expected Arrival <span id="tab-cnt-expected_arrival" class="ml-1 px-1.5 py-0.2 rounded-md bg-cyan-50 text-cyan-700 text-[10px] font-mono">0</span>
      </button>
      <button type="button" class="sdm-tab-btn px-2.5 py-1 sm:py-1.5 rounded-lg text-[11px] sm:text-xs font-bold transition-all cursor-pointer whitespace-nowrap bg-transparent text-slate-600 hover:bg-white hover:text-slate-800 border border-transparent" data-type="checked_in" onclick="switchStatsDrilldownTab('checked_in')">
        <i class="fa-solid fa-arrow-right-to-bracket text-emerald-600 mr-1"></i> Today's In <span id="tab-cnt-checked_in" class="ml-1 px-1.5 py-0.2 rounded-md bg-emerald-50 text-emerald-700 text-[10px] font-mono">0</span>
      </button>
      <button type="button" class="sdm-tab-btn px-2.5 py-1 sm:py-1.5 rounded-lg text-[11px] sm:text-xs font-bold transition-all cursor-pointer whitespace-nowrap bg-transparent text-slate-600 hover:bg-white hover:text-slate-800 border border-transparent" data-type="checked_out" onclick="switchStatsDrilldownTab('checked_out')">
        <i class="fa-solid fa-arrow-right-from-bracket text-rose-500 mr-1"></i> Today's Out <span id="tab-cnt-checked_out" class="ml-1 px-1.5 py-0.2 rounded-md bg-rose-50 text-rose-700 text-[10px] font-mono">0</span>
      </button>
      <button type="button" class="sdm-tab-btn px-2.5 py-1 sm:py-1.5 rounded-lg text-[11px] sm:text-xs font-bold transition-all cursor-pointer whitespace-nowrap bg-transparent text-slate-600 hover:bg-white hover:text-slate-800 border border-transparent" data-type="total_pax" onclick="switchStatsDrilldownTab('total_pax')">
        <i class="fa-solid fa-users text-indigo-500 mr-1"></i> Total Pax <span id="tab-cnt-total_pax" class="ml-1 px-1.5 py-0.2 rounded-md bg-indigo-50 text-indigo-700 text-[10px] font-mono">0</span>
      </button>
    </div>

    <!-- Live Search & Filter Bar -->
    <div class="px-3.5 py-2 sm:px-4 sm:py-2.5 bg-white border-b border-slate-200/80 flex items-center justify-between gap-3 shrink-0">
      <div class="relative flex-1 max-w-sm sm:max-w-md">
        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
        <input type="text" id="sdm-search-input" oninput="filterDrilldownItems(this.value)" placeholder="Search room #, guest, phone..." class="w-full pl-8 sm:pl-9 pr-3 py-1.5 rounded-lg text-xs font-medium border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-indigo-500 transition-colors">
      </div>
      <div class="flex items-center gap-2 text-[11px] sm:text-xs font-bold text-slate-500 shrink-0">
        <span id="sdm-records-showing">Showing 0 item(s)</span>
      </div>
    </div>

    <!-- Modal Scrollable Content Area (min-h-0 + flex-1 guarantees scrolling on mobile) -->
    <div class="flex-1 min-h-0 overflow-y-auto p-3 sm:p-4 bg-slate-50 space-y-2.5 overscroll-contain" id="sdm-content-area">
      <!-- Loading Skeleton -->
      <div id="sdm-loading" class="space-y-2.5 py-4">
        <div class="h-16 bg-slate-200/80 rounded-xl animate-pulse"></div>
        <div class="h-16 bg-slate-200/80 rounded-xl animate-pulse"></div>
        <div class="h-16 bg-slate-200/80 rounded-xl animate-pulse"></div>
      </div>

      <!-- Container where records render -->
      <div id="sdm-items-container" class="space-y-2.5 hidden"></div>

      <!-- Empty State -->
      <div id="sdm-empty-state" class="py-12 text-center hidden">
        <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center text-xl mb-2">
          <i class="fa-solid fa-inbox"></i>
        </div>
        <h4 id="sdm-empty-title" class="text-sm font-bold text-slate-700 m-0">No records found</h4>
        <p id="sdm-empty-desc" class="text-xs text-slate-400 mt-1 m-0">There are currently no items under this category.</p>
      </div>
    </div>

    <!-- Modal Footer -->
    <div class="bg-white border-t border-slate-200 px-4 py-2.5 sm:px-5 sm:py-3 flex items-center justify-between shrink-0">
      <div class="text-[11px] sm:text-xs font-semibold text-slate-500 flex items-center gap-1.5 truncate">
        <i class="fa-solid fa-hotel text-amber-500 shrink-0"></i> <span>Hotel Sagar Sonnet Live Directory</span>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" onclick="closeStatsDrilldownModal()" class="px-3.5 py-1.5 rounded-lg border border-slate-200 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer transition-colors">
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

    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';

    // Reset search input
    const searchInput = document.getElementById('sdm-search-input');
    if (searchInput) searchInput.value = '';

    // Show loading skeleton
    document.getElementById('sdm-loading').classList.remove('hidden');
    document.getElementById('sdm-items-container').classList.add('hidden');
    document.getElementById('sdm-empty-state').classList.add('hidden');

    applyDrilldownHeaderTheme(type);
    highlightActiveDrilldownTab(type);

    await fetchAndRenderDrilldownData(type);
  }

  function closeStatsDrilldownModal() {
    const modal = document.getElementById('stats-drilldown-modal');
    if (modal) modal.classList.add('hidden');
    document.body.style.overflow = '';
  }

  function switchStatsDrilldownTab(type) {
    if (currentDrilldownType === type) return;
    currentDrilldownType = type;
    applyDrilldownHeaderTheme(type);
    highlightActiveDrilldownTab(type);

    const searchInput = document.getElementById('sdm-search-input');
    if (searchInput) searchInput.value = '';

    document.getElementById('sdm-loading').classList.remove('hidden');
    document.getElementById('sdm-items-container').classList.add('hidden');
    document.getElementById('sdm-empty-state').classList.add('hidden');

    fetchAndRenderDrilldownData(type);
  }

  function highlightActiveDrilldownTab(type) {
    document.querySelectorAll('.sdm-tab-btn').forEach(btn => {
      const bType = btn.getAttribute('data-type');
      if (bType === type) {
        btn.className = 'sdm-tab-btn px-2.5 py-1 sm:py-1.5 rounded-lg text-[11px] sm:text-xs font-bold transition-all cursor-pointer whitespace-nowrap bg-white text-slate-800 shadow-2xs border border-slate-300 ring-2 ring-indigo-400';
      } else {
        btn.className = 'sdm-tab-btn px-2.5 py-1 sm:py-1.5 rounded-lg text-[11px] sm:text-xs font-bold transition-all cursor-pointer whitespace-nowrap bg-transparent text-slate-600 hover:bg-white hover:text-slate-800 border border-transparent';
      }
    });
  }

  function applyDrilldownHeaderTheme(type) {
    const header = document.getElementById('sdm-header');
    const icon = document.getElementById('sdm-header-icon');
    const conf = categoryThemeConfig[type] || categoryThemeConfig.occupancy;

    if (header) {
      header.className = `bg-gradient-to-r ${conf.gradient} text-white px-4 py-3 sm:px-6 sm:py-3.5 flex justify-between items-center shrink-0 transition-colors duration-200`;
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
      document.getElementById('sdm-loading').classList.add('hidden');
      document.getElementById('sdm-items-container').classList.add('hidden');
      document.getElementById('sdm-empty-state').classList.remove('hidden');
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
    document.getElementById('sdm-loading').classList.add('hidden');
    const container = document.getElementById('sdm-items-container');
    const emptyState = document.getElementById('sdm-empty-state');
    const showingEl = document.getElementById('sdm-records-showing');

    if (showingEl) showingEl.textContent = `Showing ${items.length} item(s)`;

    if (!items || items.length === 0) {
      container.classList.add('hidden');
      emptyState.classList.remove('hidden');
      document.getElementById('sdm-empty-title').textContent = 'No records found';
      document.getElementById('sdm-empty-desc').textContent = 'There are currently no items under this category.';
      return;
    }

    emptyState.classList.add('hidden');
    container.classList.remove('hidden');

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
      statusPill = `<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-50 text-rose-700 border border-rose-200">Occupied</span>`;
    } else if (isClean) {
      statusPill = `<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200">Clean & Ready</span>`;
    } else if (isDirty) {
      statusPill = `<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-50 text-amber-700 border border-amber-200">Dirty / Cleaning Due</span>`;
    } else {
      statusPill = `<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-700 border border-slate-200">Blocked / Maintenance</span>`;
    }

    let guestContent = '';
    if (isOcc && rm.guest_name) {
      guestContent = `
        <div class="mt-2 pt-2 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-1.5 text-xs">
          <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
            <span class="font-extrabold text-slate-800 flex items-center gap-1"><i class="fa-solid fa-user text-indigo-500 text-[11px]"></i>${sdmEscape(rm.guest_name)}</span>
            <span class="text-slate-300">•</span>
            <span class="font-mono text-slate-600 flex items-center gap-1"><i class="fa-solid fa-phone text-emerald-600 text-[10px]"></i>${sdmEscape(rm.guest_mobile || '-')}</span>
            ${rm.pax_count > 1 ? `<span class="text-[10px] font-bold px-1.5 py-0.2 rounded bg-indigo-50 text-indigo-700">${rm.pax_count} Pax</span>` : ''}
          </div>
          <div class="flex flex-wrap items-center gap-2 sm:gap-3 font-mono text-[11px]">
            <span class="text-slate-500">In: <b>${rm.checkin_date || 'Today'}</b></span>
            <span class="text-slate-300">•</span>
            <span class="text-slate-500">Out: <b>${rm.checkout_date || 'Tomorrow'}</b></span>
            <span class="text-slate-300">•</span>
            <span class="font-bold ${rm.balance > 0.01 ? 'text-rose-600' : 'text-emerald-600'}">Due: ₹ ${Number(rm.balance || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})}</span>
          </div>
        </div>
      `;
    }

    let actions = '';
    if (isOcc) {
      actions = `
        <div class="flex items-center gap-1 shrink-0 flex-wrap sm:flex-nowrap">
          <button type="button" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition-colors cursor-pointer" onclick="openRoomDossierDirect('${rm.room_number}')" title="View Guest Dossier">
            Dossier
          </button>
          <a href="{{ url('pos') }}?room_id=${rm.id}&room=${rm.room_number}" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 transition-colors cursor-pointer" title="Direct POS Order">
            Direct POS
          </a>
          <a href="{{ url('front-office/checkout') }}?search=R${rm.room_number}&all_dates=1&booking_id=${rm.booking_id || ''}&action=settle" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200 transition-colors cursor-pointer" title="Settlement / Check-Out">
            Settle
          </a>
        </div>
      `;
    } else if (isClean) {
      actions = `
        <div class="flex items-center gap-1 shrink-0">
          <button type="button" class="px-3 py-1 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition-colors cursor-pointer shadow-2xs" onclick="openReservationFromDrilldown('${rm.room_number}')">
            New Check-In
          </button>
        </div>
      `;
    } else if (isDirty) {
      actions = `
        <div class="flex items-center gap-1 shrink-0">
          <button type="button" class="px-3 py-1 rounded-lg text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white transition-colors cursor-pointer shadow-2xs" onclick="quickMarkRoomCleaned('${rm.room_number}')">
            Mark Cleaned
          </button>
        </div>
      `;
    } else if (isBlocked) {
      actions = `
        <div class="flex items-center gap-1 shrink-0">
          <button type="button" class="px-3 py-1 rounded-lg text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition-colors cursor-pointer shadow-2xs" onclick="quickActivateRoom('${rm.room_number}')">
            Activate Room
          </button>
        </div>
      `;
    }

    return `
      <div class="bg-white border border-slate-200/90 rounded-xl p-3 sm:p-3.5 shadow-2xs hover:shadow-xs transition-shadow">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div class="flex items-center gap-2.5 min-w-0">
            <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-slate-100 font-mono font-black text-xs sm:text-sm text-slate-800 flex items-center justify-center border border-slate-200 shadow-2xs shrink-0">
              ${rm.room_number}
            </span>
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                <span class="text-xs font-extrabold text-slate-800 truncate">${sdmEscape(rm.category)}</span>
                <span class="text-slate-400">•</span>
                <span class="text-[11px] font-semibold text-slate-500">${sdmEscape(rm.floor)}</span>
                <span class="text-slate-400">•</span>
                <span class="text-[11px] font-mono text-slate-500">₹ ${rm.rate}/night</span>
              </div>
              <div class="text-[10px] text-slate-400 font-medium mt-0.5 truncate">
                Bedding: ${sdmEscape(rm.bedding)} &nbsp;|&nbsp; HK: <span class="font-bold text-slate-600">${sdmEscape(rm.housekeeping_status)}</span>
              </div>
            </div>
          </div>
          <div class="flex items-center justify-between sm:justify-end gap-2 shrink-0 pt-1.5 sm:pt-0 border-t sm:border-t-0 border-slate-100">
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
        <div class="mt-1.5 flex flex-wrap gap-1 items-center">
          <span class="text-[10px] font-bold text-slate-400">Extra Pax:</span>
          ${g.additional_guests.map(ag => `<span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-medium">${sdmEscape(ag.name)}</span>`).join('')}
        </div>
      `;
    }

    let actions = '';
    if (isHold) {
      actions = `
        <a href="{{ url('front-office/arrivals') }}" class="px-3 py-1 rounded-lg text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white transition-colors cursor-pointer shadow-2xs">
          Assign Room
        </a>
      `;
    } else if (currentDrilldownType === 'expected_arrival') {
      actions = `
        <a href="{{ url('front-office/arrivals') }}" class="px-3 py-1 rounded-lg text-xs font-bold bg-cyan-600 hover:bg-cyan-700 text-white transition-colors cursor-pointer shadow-2xs">
          Check-In
        </a>
      `;
    } else if (isOut) {
      actions = `
        <a href="{{ url('front-office/checkout') }}?search=R${g.room_number}&all_dates=1&booking_id=${g.booking_id || ''}&action=checkout" class="px-3 py-1 rounded-lg text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white transition-colors cursor-pointer shadow-2xs">
          Checkout / Folio
        </a>
      `;
    } else {
      actions = `
        <button type="button" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition-colors cursor-pointer" onclick="openRoomDossierDirect('${g.room_number}')" title="View Guest Dossier">
          Dossier
        </button>
      `;
    }

    return `
      <div class="bg-white border border-slate-200/90 rounded-xl p-3 sm:p-3.5 shadow-2xs hover:shadow-xs transition-shadow">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl ${isHold ? 'bg-amber-50 text-amber-600 border-amber-200' : 'bg-indigo-50 text-indigo-600 border-indigo-200'} font-mono font-black text-xs flex items-center justify-center border shadow-2xs shrink-0">
              ${isHold ? 'HOLD' : ('R' + (g.room_number || '-'))}
            </div>
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                <span class="text-xs font-extrabold text-slate-800 truncate">${sdmEscape(g.guest_name || g.primary_guest || 'Guest')}</span>
                <span class="text-slate-400">•</span>
                <span class="text-[11px] font-mono text-slate-600 flex items-center gap-1"><i class="fa-solid fa-phone text-emerald-600 text-[10px]"></i>${sdmEscape(g.mobile || '-')}</span>
                ${g.city ? `<span class="text-slate-400">•</span><span class="text-[10px] text-slate-500 truncate">${sdmEscape(g.city)}</span>` : ''}
              </div>
              <div class="text-[10px] text-slate-400 font-mono mt-0.5 truncate">
                Ref: <span class="font-bold text-indigo-600">${sdmEscape(g.reserve_id || '-')}</span> &nbsp;|&nbsp; Category: <span class="font-semibold text-slate-600">${sdmEscape(g.category || '-')}</span>
              </div>
            </div>
          </div>
          <div class="flex items-center justify-end gap-2 shrink-0 pt-1 sm:pt-0">
            ${actions}
          </div>
        </div>

        <div class="mt-2 pt-2 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-1.5 text-xs font-mono">
          <div class="flex flex-wrap items-center gap-2 sm:gap-3 text-slate-500 text-[11px]">
            <span>In: <b>${g.checkin_date || '-'}</b></span>
            <span class="text-slate-300">•</span>
            <span>Out: <b>${g.checkout_date || '-'}</b></span>
            ${g.nights ? `<span class="text-slate-300">•</span><span>${g.nights} Night(s)</span>` : ''}
            ${g.pax_count ? `<span class="text-slate-300">•</span><span class="font-bold text-indigo-700">${g.pax_count} Pax</span>` : ''}
          </div>
          <div class="flex items-center gap-2 text-xs">
            ${g.advance > 0 ? `<span class="text-[11px] text-emerald-600 font-bold">Adv: ₹${Number(g.advance).toLocaleString('en-IN')}</span>` : ''}
            <span class="font-bold ${g.balance > 0.01 ? 'text-rose-600' : 'text-emerald-600'}">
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
        if (modal && !modal.classList.contains('hidden')) {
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
