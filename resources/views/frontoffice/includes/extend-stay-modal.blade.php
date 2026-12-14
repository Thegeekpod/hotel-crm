<!-- ========================================================================= -->
<!-- EXTEND GUEST STAY MODAL (SHARED FRONT OFFICE COMPONENT)                   -->
<!-- Real-Time Conflict Detection, Alternative Room Referral & Tariff Updates  -->
<!-- ========================================================================= -->

<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="extend-stay-modal">
  <div class="bg-white rounded-4 shadow-lg border pms-border-slate-100 w-100 pms-max-w-2xl pms-max-h-90vh d-flex flex-column overflow-hidden pms-animate-in pms-fade-in pms-zoom-in pms-duration-150">
    
    <!-- Modal Header -->
    <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-4 py-3 d-flex justify-content-between align-items-center flex-shrink-0">
      <div class="d-flex align-items-center pms-gap-3">
        <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-white-20 d-flex align-items-center justify-content-center pms-text-lg text-white shadow-sm">
          <i class="fa-solid fa-calendar-plus pms-text-amber-300"></i>
        </div>
        <div>
          <h4 class="pms-text-base fw-bolder text-white pms-tracking-tight">Extend Guest Stay</h4>
          <p class="pms-text-xs pms-text-indigo-100 fw-medium pms-mt-0-5">Booking Dossier &amp; Real-Time Room Availability Check</p>
        </div>
      </div>
      <button type="button" onclick="closeExtendStayModal()" class="pms-w-8 pms-h-8 rounded-2 pms-bg-white-10 pms-hover-bg-white-20 text-white d-flex align-items-center justify-content-center pms-text-xl pms-transition-all pms-cursor-pointer lh-1">&times;</button>
    </div>

    <!-- Modal Body (Scrollable) -->
    <div class="p-4 overflow-y-auto pms-flex-1 d-flex flex-column gap-3 pms-bg-slate-50">
      
      <!-- Card 1: Current Booking & Stay Summary -->
      <div class="bg-white border pms-border-slate-200-80 rounded-3 pms-p-4-5 shadow-sm">
        <div class="d-flex justify-content-between align-items-start pms-mb-3 border-bottom pms-border-slate-100 pms-pb-2-5">
          <div>
            <div class="pms-text-sm fw-bold pms-text-slate-800 d-flex align-items-center gap-2">
              <span id="esm-guest-name">Loading...</span>
              <span id="esm-status-badge" class="pms-text-10px fw-bold px-2 pms-py-0-5 rounded-pill pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200">Active</span>
            </div>
            <div class="pms-text-xs pms-text-slate-500 mt-1 d-flex align-items-center gap-2">
              <span class="d-inline-flex align-items-center pms-gap-1-5"><i class="fa-solid fa-phone pms-text-emerald-600 pms-text-10px"></i> <span id="esm-guest-phone">-</span></span>
              <span class="pms-text-slate-300">•</span>
              <span class="d-inline-flex align-items-center pms-gap-1-5 font-monospace fw-bold pms-text-indigo-600"><i class="fa-solid fa-receipt pms-text-10px"></i> <span id="esm-reserve-id">-</span></span>
            </div>
          </div>
          <div class="text-end">
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Current Stay Duration</div>
            <div class="pms-text-xs fw-bolder pms-text-slate-800 pms-mt-0-5">
              <span id="esm-current-nights" class="pms-text-indigo-600">1</span> Night(s)
            </div>
          </div>
        </div>

        <!-- Room(s) & Stay Dates Grid -->
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3 pms-text-xs">
          <div class="pms-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-p-3">
            <div class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider mb-1 d-flex align-items-center pms-gap-1-5">
              <i class="fa-solid fa-door-open pms-text-indigo-500"></i> Allocated Room(s)
            </div>
            <div id="esm-rooms-list" class="fw-bold pms-text-slate-800 pms-text-sm">
              -
            </div>
            <div id="esm-rooms-tariff" class="pms-text-xs pms-text-indigo-600 fw-bold pms-mt-0-5">
              ₹ 0.00 / night
            </div>
          </div>

          <div class="pms-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-p-3">
            <div class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider mb-1 d-flex align-items-center pms-gap-1-5">
              <i class="fa-regular fa-calendar-days pms-text-indigo-500"></i> Current Stay Dates
            </div>
            <div class="fw-bold pms-text-slate-800 pms-text-xs d-flex align-items-center pms-gap-1-5">
              <span id="esm-current-checkin">-</span>
              <span class="pms-text-slate-400">&rarr;</span>
              <span id="esm-current-checkout" class="pms-text-rose-600 text-decoration-underline">-</span>
            </div>
            <div class="pms-text-10px fw-semibold pms-text-slate-400 pms-mt-0-5">
              Standard Checkout: 11:00 AM
            </div>
          </div>
        </div>
      </div>

      <!-- Card 2: Date Selector & Quick Pills -->
      <div class="bg-white border pms-border-slate-200-80 rounded-3 pms-p-4-5 shadow-sm">
        <label class="d-block pms-text-xs fw-bold pms-text-slate-700 mb-2">
          <i class="fa-solid fa-calendar-check pms-text-indigo-600 me-1"></i> Select New Check-Out Date:
        </label>
        
        <div class="d-flex pms-gap-3 align-items-center flex-wrap">
          <input type="date" 
                 id="esm-new-checkout-input" 
                 class="pms-h-10 pms-text-xs fw-bold pms-px-3-5 border pms-border-indigo-400 rounded-3 pms-text-slate-800 bg-white pms-flex-1 pms-min-w-200px pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20" 
                 onchange="onExtendStayDateChanged(this.value)">

          <!-- Quick Extension Pills -->
          <div class="d-flex pms-gap-1-5 align-items-center flex-wrap">
            <button type="button" class="pms-px-3 py-2 rounded-3 border pms-border-slate-200 pms-bg-slate-50 pms-hover-bg-slate-100 pms-hover-border-slate-300 pms-text-xs fw-bold pms-text-slate-700 pms-cursor-pointer pms-transition-all" onclick="quickSetExtendNights(1)">
              +1 Night
            </button>
            <button type="button" class="pms-px-3 py-2 rounded-3 border pms-border-slate-200 pms-bg-slate-50 pms-hover-bg-slate-100 pms-hover-border-slate-300 pms-text-xs fw-bold pms-text-slate-700 pms-cursor-pointer pms-transition-all" onclick="quickSetExtendNights(2)">
              +2 Nights
            </button>
            <button type="button" class="pms-px-3 py-2 rounded-3 border pms-border-slate-200 pms-bg-slate-50 pms-hover-bg-slate-100 pms-hover-border-slate-300 pms-text-xs fw-bold pms-text-slate-700 pms-cursor-pointer pms-transition-all" onclick="quickSetExtendNights(3)">
              +3 Nights
            </button>
            <button type="button" class="pms-px-3 py-2 rounded-3 border pms-border-slate-200 pms-bg-slate-50 pms-hover-bg-slate-100 pms-hover-border-slate-300 pms-text-xs fw-bold pms-text-slate-700 pms-cursor-pointer pms-transition-all" onclick="quickSetExtendNights(5)">
              +5 Nights
            </button>
          </div>
        </div>

        <div class="pms-text-11px pms-text-slate-400 pms-mt-1-5">
          Choose the extended date to check live room availability and financial adjustments.
        </div>
      </div>

      <!-- Card 3: Live Availability & Conflict Box -->
      <div id="esm-availability-container" class="d-none">
        
        <!-- State 1: Available (Green) -->
        <div id="esm-available-box" class="d-none pms-bg-emerald-50-80 border pms-border-emerald-300 rounded-3 p-3 shadow-sm">
          <div class="d-flex align-items-start pms-gap-3">
            <div class="pms-w-9 pms-h-9 rounded-pill pms-bg-emerald-100 pms-text-emerald-700 d-flex align-items-center justify-content-center pms-text-base flex-shrink-0">
              <i class="fa-solid fa-circle-check"></i>
            </div>
            <div class="pms-flex-1">
              <div class="pms-text-xs fw-bolder pms-text-emerald-900 d-flex align-items-center gap-2">
                <span>Room Available For Stay Extension!</span>
                <span id="esm-avail-nights-badge" class="pms-bg-emerald-600 text-white pms-text-10px fw-bold px-2 pms-py-0-5 rounded-pill">+1 Night</span>
              </div>
              <div id="esm-available-msg" class="pms-text-xs pms-text-emerald-700 mt-1 lh-lg">
                Room is completely available for the extended stay dates.
              </div>

              <!-- Financial Breakdown Preview -->
              <div class="pms-mt-3 bg-white border pms-border-emerald-200 rounded-3 pms-p-3">
                <div class="pms-text-10px fw-bolder pms-text-emerald-700 text-uppercase pms-tracking-wider pms-mb-1-5">
                  Billing Adjustment Preview:
                </div>
                <div class="bs-grid pms-grid-cols-3 pms-gap-3 pms-text-xs">
                  <div>
                    <span class="pms-text-slate-400 pms-text-10px d-block">Additional Tariff:</span>
                    <div id="esm-prev-add-tariff" class="font-monospace fw-bolder pms-text-emerald-600 pms-text-xs pms-sm-text-sm">+ ₹ 0.00</div>
                  </div>
                  <div>
                    <span class="pms-text-slate-400 pms-text-10px d-block">New Total Gross:</span>
                    <div id="esm-prev-new-gross" class="font-monospace fw-bolder pms-text-slate-800 pms-text-xs pms-sm-text-sm">₹ 0.00</div>
                  </div>
                  <div>
                    <span class="pms-text-slate-400 pms-text-10px d-block">Estimated Balance Due:</span>
                    <div id="esm-prev-new-balance" class="font-monospace fw-bolder pms-text-rose-600 pms-text-xs pms-sm-text-sm">₹ 0.00</div>
                  </div>
                </div>
              </div>

            </div>
          </div>
        </div>

        <!-- State 2: Conflict Detected (Red/Orange) -->
        <div id="esm-conflict-box" class="d-none pms-bg-rose-50-70 border pms-border-rose-300 rounded-3 overflow-hidden shadow-sm">
          <div class="pms-bg-linear-to-r pms-from-rose-500 pms-to-rose-600 text-white px-3 pms-py-2-5 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
              <i class="fa-solid fa-triangle-exclamation pms-text-sm"></i>
              <span class="pms-text-xs fw-bolder text-uppercase pms-tracking-wider">Current Room Conflict / Already Booked!</span>
            </div>
            <span class="pms-bg-white-20 text-white pms-text-10px fw-bold px-2 pms-py-0-5 rounded-pill text-uppercase">Not Available</span>
          </div>

          <div class="pms-p-3-5 pms-text-rose-800 pms-text-xs lh-lg">
            <div id="esm-conflict-msg" class="fw-bold mb-1">
              Room is already booked for these dates.
            </div>
            <div class="pms-text-11px pms-text-rose-700">
              The current room cannot be extended further. Please select one of the available alternative rooms below for the extended stay:
            </div>
          </div>

          <!-- Alternative Rooms List -->
          <div class="bg-white border-top pms-border-rose-200 pms-p-3-5">
            <div class="pms-text-11px fw-bolder pms-text-slate-800 text-uppercase pms-tracking-wider d-flex align-items-center justify-content-between mb-2">
              <div class="d-flex align-items-center pms-gap-1-5">
                <i class="fa-solid fa-wand-magic-sparkles pms-text-indigo-600"></i>
                <span>Available Alternative Rooms for this Extended Period:</span>
              </div>
              <span id="esm-alt-count-badge" class="pms-text-10px fw-bold pms-text-emerald-700 pms-bg-emerald-50 border pms-border-emerald-200 px-2 pms-py-0-5 rounded-pill">
                0 Available
              </span>
            </div>

            <div id="esm-alt-rooms-list" class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-2 pms-max-h-48 overflow-y-auto pe-1">
              <!-- Injected dynamically -->
            </div>
          </div>

        </div>

        <!-- Selected Alternative Room Display -->
        <div id="esm-selected-alt-display" class="d-none pms-mt-2-5 pms-bg-emerald-50 border pms-border-emerald-300 rounded-3 pms-p-3 d-flex justify-content-between align-items-center">
          <div class="d-flex align-items-center pms-gap-2-5">
            <i class="fa-solid fa-circle-check pms-text-emerald-600 pms-text-base"></i>
            <div>
              <div class="pms-text-xs fw-bold pms-text-emerald-800">
                Alternative Room Selected: <span id="esm-selected-alt-text">Room #-</span>
              </div>
              <div class="pms-text-10px fw-medium pms-text-emerald-700" id="esm-selected-alt-sub">
                Guest will shift to this room for the extended period.
              </div>
            </div>
          </div>
          <button type="button" onclick="clearSelectedAltRoom()" class="pms-px-2-5 py-1 pms-text-10px fw-bold rounded-2 border pms-border-emerald-300 bg-white pms-text-emerald-700 pms-hover-bg-emerald-50 pms-cursor-pointer pms-transition-all">
            Change
          </button>
        </div>

      </div>

      <!-- Remarks / Extension Reason -->
      <div class="bg-white border pms-border-slate-200-80 rounded-3 pms-p-3-5 shadow-sm">
        <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
          Extension Remarks / Special Notes (Optional):
        </label>
        <input type="text" 
               id="esm-remarks-input" 
               class="w-100 pms-px-3 py-2 pms-text-xs fw-medium pms-text-slate-700 bg-white border pms-border-slate-200 rounded-3 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-placeholder-text-slate-400" 
               placeholder="e.g. Guest requested 2 additional nights stay...">
      </div>

    </div>

    <!-- Modal Footer -->
    <div class="px-4 py-3 bg-white border-top pms-border-slate-100 d-flex flex-column flex-sm-row align-items-center justify-content-between pms-gap-3 flex-shrink-0">
      <div class="pms-text-11px pms-text-slate-500 d-flex align-items-center pms-gap-1-5">
        <i class="fa-solid fa-shield-halved pms-text-indigo-500"></i> Master Ledger &amp; Housekeeping updated automatically.
      </div>

      <div class="d-flex align-items-center pms-gap-2-5 w-100 pms-sm-w-auto justify-content-end">
        <button type="button" onclick="closeExtendStayModal()" class="px-3 py-2 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-xs fw-bold pms-text-slate-600 pms-transition-all pms-cursor-pointer">
          Cancel
        </button>
        <button type="button" 
                id="esm-btn-confirm" 
                onclick="submitExtendStay()" 
                class="d-inline-flex align-items-center gap-2 pms-px-5 py-2 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-transition-all pms-cursor-pointer pms-disabled-opacity-50 pms-disabled-cursor-not-allowed" 
                disabled>
          <i class="fa-solid fa-check"></i> Confirm &amp; Extend Stay
        </button>
      </div>
    </div>

  </div>
</div>

<script>
  let activeExtendStayData = null;
  let activeExtendStayAvailability = null;
  let selectedAlternativeRoomId = null;
  let extendStayAbortController = null;

  function openExtendStayModal(bookingId) {
    if (!bookingId) return;

    const modal = document.getElementById('extend-stay-modal');
    if (!modal) return;

    // Reset fields
    activeExtendStayData = null;
    activeExtendStayAvailability = null;
    selectedAlternativeRoomId = null;

    document.getElementById('esm-guest-name').textContent = 'Loading guest dossier...';
    document.getElementById('esm-guest-phone').textContent = '-';
    document.getElementById('esm-reserve-id').textContent = '-';
    document.getElementById('esm-current-nights').textContent = '-';
    document.getElementById('esm-rooms-list').textContent = '-';
    document.getElementById('esm-rooms-tariff').textContent = '₹ 0.00 / night';
    document.getElementById('esm-current-checkin').textContent = '-';
    document.getElementById('esm-current-checkout').textContent = '-';
    document.getElementById('esm-new-checkout-input').value = '';
    document.getElementById('esm-remarks-input').value = '';

    const availContainer = document.getElementById('esm-availability-container');
    if (availContainer) availContainer.classList.add('d-none');
    const selAltDisplay = document.getElementById('esm-selected-alt-display');
    if (selAltDisplay) selAltDisplay.classList.add('d-none');

    const confirmBtn = document.getElementById('esm-btn-confirm');
    if (confirmBtn) {
      confirmBtn.disabled = true;
      confirmBtn.innerHTML = '<i class="fa-solid fa-check"></i> Confirm &amp; Extend Stay';
    }

    modal.classList.remove('d-none');

    // Fetch initial dossier
    const url = `{{ route('frontoffice.extend-stay.info') }}?booking_id=${bookingId}`;
    fetch(url, {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
    .then(res => res.json())
    .then(data => {
      if (!data.success) {
        if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
          PmsAlert.toast(data.message || 'Error loading booking info', 'error');
        } else {
          alert(data.message || 'Error loading booking info');
        }
        closeExtendStayModal();
        return;
      }

      activeExtendStayData = data;

      document.getElementById('esm-guest-name').textContent = data.guest_name;
      document.getElementById('esm-guest-phone').textContent = data.mobile || 'N/A';
      document.getElementById('esm-reserve-id').textContent = data.reserve_id;
      document.getElementById('esm-current-nights').textContent = data.total_nights;
      document.getElementById('esm-current-checkin').textContent = data.checkin_date_fmt;
      document.getElementById('esm-current-checkout').textContent = data.checkout_date_fmt;

      const roomNumbers = (data.rooms || []).map(r => `Room #${r.room_number} (${r.category})`).join(', ');
      document.getElementById('esm-rooms-list').textContent = roomNumbers || 'Standard';
      document.getElementById('esm-rooms-tariff').textContent = `₹ ${Number(data.active_tariff_per_night || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})} / night`;

      // Set min date and default +1 night
      const dateInp = document.getElementById('esm-new-checkout-input');
      if (dateInp) {
        dateInp.min = data.min_checkout_date;
        dateInp.value = data.min_checkout_date;
        onExtendStayDateChanged(data.min_checkout_date);
      }
    })
    .catch(err => {
      console.error('Error fetching extend stay info:', err);
      closeExtendStayModal();
    });
  }

  function closeExtendStayModal() {
    const modal = document.getElementById('extend-stay-modal');
    if (modal) modal.classList.add('d-none');
    if (extendStayAbortController) {
      extendStayAbortController.abort();
    }
  }

  function quickSetExtendNights(extraNights) {
    if (!activeExtendStayData || !activeExtendStayData.checkout_date) return;
    
    const curCheckout = new Date(activeExtendStayData.checkout_date + 'T00:00:00');
    curCheckout.setDate(curCheckout.getDate() + extraNights);

    const y = curCheckout.getFullYear();
    const m = String(curCheckout.getMonth() + 1).padStart(2, '0');
    const d = String(curCheckout.getDate()).padStart(2, '0');
    const newDateStr = `${y}-${m}-${d}`;

    const dateInp = document.getElementById('esm-new-checkout-input');
    if (dateInp) {
      dateInp.value = newDateStr;
      onExtendStayDateChanged(newDateStr);
    }
  }

  function onExtendStayDateChanged(newDateVal) {
    if (!activeExtendStayData || !newDateVal) return;

    if (newDateVal <= activeExtendStayData.checkout_date) {
      if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
        PmsAlert.toast(`New check-out date must be after ${activeExtendStayData.checkout_date_fmt}.`, 'warning');
      }
      return;
    }

    selectedAlternativeRoomId = null;
    const selAltDisplay = document.getElementById('esm-selected-alt-display');
    if (selAltDisplay) selAltDisplay.classList.add('d-none');

    if (extendStayAbortController) {
      extendStayAbortController.abort();
    }
    extendStayAbortController = new AbortController();

    const availContainer = document.getElementById('esm-availability-container');
    const availBox = document.getElementById('esm-available-box');
    const confBox = document.getElementById('esm-conflict-box');
    const confirmBtn = document.getElementById('esm-btn-confirm');

    if (confirmBtn) confirmBtn.disabled = true;

    const url = `{{ route('frontoffice.extend-stay.check') }}?booking_id=${activeExtendStayData.booking_id}&new_checkout_date=${encodeURIComponent(newDateVal)}`;

    fetch(url, {
      signal: extendStayAbortController.signal,
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
    .then(res => res.json())
    .then(data => {
      if (!data) return;
      activeExtendStayAvailability = data;

      if (availContainer) availContainer.classList.remove('d-none');

      if (data.available) {
        // Available!
        if (availBox) availBox.classList.remove('d-none');
        if (confBox) confBox.classList.add('d-none');

        const nightBadge = document.getElementById('esm-avail-nights-badge');
        if (nightBadge) nightBadge.textContent = `+${data.additional_nights} Night${data.additional_nights > 1 ? 's' : ''}`;

        const msgEl = document.getElementById('esm-available-msg');
        if (msgEl) msgEl.textContent = data.message;

        const addTariffEl = document.getElementById('esm-prev-add-tariff');
        if (addTariffEl) addTariffEl.textContent = `+ ₹ ${Number(data.additional_tariff || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})}`;

        const newGrossEl = document.getElementById('esm-prev-new-gross');
        if (newGrossEl) newGrossEl.textContent = `₹ ${Number(data.estimated_gross || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})}`;

        const newBalEl = document.getElementById('esm-prev-new-balance');
        if (newBalEl) newBalEl.textContent = `₹ ${Number(data.estimated_balance || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})}`;

        if (confirmBtn) confirmBtn.disabled = false;

      } else {
        // Conflict!
        if (availBox) availBox.classList.add('d-none');
        if (confBox) confBox.classList.remove('d-none');

        const confMsgEl = document.getElementById('esm-conflict-msg');
        if (confMsgEl) confMsgEl.textContent = data.message;

        const altCountEl = document.getElementById('esm-alt-count-badge');
        if (altCountEl) altCountEl.textContent = `${data.available_count || 0} Available`;

        const altListEl = document.getElementById('esm-alt-rooms-list');
        if (altListEl) {
          if (data.available_rooms && data.available_rooms.length > 0) {
            altListEl.innerHTML = data.available_rooms.map(r => `
              <div class="d-flex align-items-center justify-content-between pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-2-5">
                <div>
                  <div class="fw-bold pms-text-slate-800 pms-text-xs d-flex align-items-center pms-gap-1-5">
                    <i class="fa-solid fa-door-open pms-text-emerald-600 pms-text-11px"></i>
                    <span>Room #${r.room_number}</span>
                    <span class="pms-text-9px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200 pms-px-1-5 pms-py-0-5 rounded-1">${r.category}</span>
                  </div>
                  <div class="pms-text-10px pms-text-slate-500 pms-mt-0-5">
                    Floor ${r.floor} • ₹${Number(r.rate).toLocaleString()}/night
                  </div>
                </div>
                <button type="button" 
                        class="pms-h-7 pms-px-2-5 pms-text-10px fw-bold rounded-2 text-nowrap pms-cursor-pointer pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-transition-all shadow-sm"
                        onclick="selectAlternativeExtendRoom(${r.id}, '${r.room_number}', '${r.category}', ${r.rate})">
                  <i class="fa-solid fa-check"></i> Select
                </button>
              </div>
            `).join('');
          } else {
            altListEl.innerHTML = `
              <div class="pms-col-span-full p-3 pms-text-xs fw-bold pms-text-slate-400 text-center bg-white rounded-3 border pms-border-dashed pms-border-slate-200">
                <i class="fa-solid fa-circle-exclamation me-1"></i> No alternative rooms are completely free for this extended window.
              </div>
            `;
          }
        }

        if (confirmBtn) confirmBtn.disabled = true; // Wait for alternative room selection
      }
    })
    .catch(err => {
      if (err.name !== 'AbortError') {
        console.error('Error checking room availability:', err);
      }
    });
  }

  function selectAlternativeExtendRoom(roomId, roomNo, category, rate) {
    selectedAlternativeRoomId = roomId;

    const selDisplay = document.getElementById('esm-selected-alt-display');
    const selText = document.getElementById('esm-selected-alt-text');
    const selSub = document.getElementById('esm-selected-alt-sub');
    const confirmBtn = document.getElementById('esm-btn-confirm');

    if (selText) selText.textContent = `Room #${roomNo} (${category} • ₹${Number(rate).toLocaleString()}/night)`;
    if (selSub) selSub.textContent = `Guest will shift to Room #${roomNo} for the extended period.`;
    if (selDisplay) selDisplay.classList.remove('d-none');

    if (confirmBtn) confirmBtn.disabled = false;

    if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
      PmsAlert.toast(`Alternative Room #${roomNo} selected for the extended stay!`, 'success');
    }
  }

  function clearSelectedAltRoom() {
    selectedAlternativeRoomId = null;
    const selDisplay = document.getElementById('esm-selected-alt-display');
    if (selDisplay) selDisplay.classList.add('d-none');

    const confirmBtn = document.getElementById('esm-btn-confirm');
    if (confirmBtn && activeExtendStayAvailability && !activeExtendStayAvailability.available) {
      confirmBtn.disabled = true;
    }
  }

  function submitExtendStay() {
    if (!activeExtendStayData) return;

    const newDate = document.getElementById('esm-new-checkout-input')?.value;
    if (!newDate) {
      if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
        PmsAlert.toast('Please select a valid new check-out date.', 'warning');
      } else {
        alert('Please select a valid new check-out date.');
      }
      return;
    }

    const remarks = document.getElementById('esm-remarks-input')?.value || '';
    const confirmBtn = document.getElementById('esm-btn-confirm');
    const originalBtnText = confirmBtn ? confirmBtn.innerHTML : '';

    if (confirmBtn) {
      confirmBtn.disabled = true;
      confirmBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing Extension...';
    }

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    fetch(`{{ route('frontoffice.extend-stay.process') }}`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        booking_id: activeExtendStayData.booking_id,
        new_checkout_date: newDate,
        extension_room_id: selectedAlternativeRoomId,
        remarks: remarks
      })
    })
    .then(res => res.json())
    .then(data => {
      if (confirmBtn) {
        confirmBtn.disabled = false;
        confirmBtn.innerHTML = originalBtnText;
      }

      if (data.success) {
        closeExtendStayModal();

        if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
          PmsAlert.toast(data.message, 'success');
        } else {
          alert(data.message);
        }

        // Refresh active views / modals
        if (typeof openFolioModalById === 'function' && document.getElementById('folio-modal')?.classList.contains('d-none') === false) {
          openFolioModalById(activeExtendStayData.master_booking_id || activeExtendStayData.booking_id);
        }

        setTimeout(() => {
          window.location.reload();
        }, 800);

      } else {
        if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
          PmsAlert.toast(data.message || data.error || 'Failed to extend stay', 'error');
        } else {
          alert(data.message || data.error || 'Failed to extend stay');
        }
      }
    })
    .catch(err => {
      if (confirmBtn) {
        confirmBtn.disabled = false;
        confirmBtn.innerHTML = originalBtnText;
      }
      console.error('Error extending stay:', err);
      if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
        PmsAlert.toast('An unexpected error occurred while extending stay.', 'error');
      } else {
        alert('An unexpected error occurred.');
      }
    });
  }

  // Explicit window bindings
  window.openExtendStayModal = openExtendStayModal;
  window.closeExtendStayModal = closeExtendStayModal;
  window.quickSetExtendNights = quickSetExtendNights;
  window.onExtendStayDateChanged = onExtendStayDateChanged;
  window.selectAlternativeExtendRoom = selectAlternativeExtendRoom;
  window.clearSelectedAltRoom = clearSelectedAltRoom;
  window.submitExtendStay = submitExtendStay;
</script>
