<script>
  function applyBackendFilter(status) {
    const statusInput = document.getElementById('filter-status-val');
    if (statusInput) statusInput.value = status;
    submitBackendFilter();
  }

  function onDateFilterChanged(newDate) {
    const dateInput = document.getElementById('filter-date-val');
    if (dateInput) {
      dateInput.value = newDate;
    }
    submitBackendFilter();
  }

  function setDateFilterToday() {
    const today = new Date().toISOString().split('T')[0];
    onDateFilterChanged(today);
  }

  function changeDateFilter(daysOffset) {
    const curVal = document.getElementById('pms-calendar-input')?.value || document.getElementById('filter-date-val')?.value || new Date().toISOString().split('T')[0];
    const parts = curVal.split('-');
    const d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
    d.setDate(d.getDate() + daysOffset);
    const yr = d.getFullYear();
    const mo = String(d.getMonth() + 1).padStart(2, '0');
    const da = String(d.getDate()).padStart(2, '0');
    const nextVal = `${yr}-${mo}-${da}`;
    onDateFilterChanged(nextVal);
  }

  function submitBackendFilter() {
    const form = document.getElementById('backend-filter-form');
    if (form) {
      form.submit();
    }
  }

  function submitTopRoomSearch(query) {
    const hiddenSearch = document.getElementById('filter-search-val');
    if (hiddenSearch) {
      hiddenSearch.value = query ? query.trim() : '';
    }
    submitBackendFilter();
  }

  function clearTopRoomSearch() {
    const input = document.getElementById('top-room-search');
    const clearBtn = document.getElementById('top-search-clear-btn');
    if (input) input.value = '';
    if (clearBtn) clearBtn.classList.add('d-none');
    const hiddenSearch = document.getElementById('filter-search-val');
    const hadSearch = hiddenSearch && hiddenSearch.value.trim().length > 0;
    if (hiddenSearch) hiddenSearch.value = '';
    
    // Reset cards visibility
    document.querySelectorAll('.rack-card').forEach(c => c.style.display = '');

    if (hadSearch) {
      submitBackendFilter();
    }
  }

  function onLiveRoomSearch(query) {
    const clearBtn = document.getElementById('top-search-clear-btn');
    if (clearBtn) {
      if (query && query.length > 0) {
        clearBtn.classList.remove('d-none');
      } else {
        clearBtn.classList.add('d-none');
      }
    }

    const q = (query || '').toLowerCase().trim();
    const hiddenSearch = document.getElementById('filter-search-val');
    if (hiddenSearch) hiddenSearch.value = q;

    // Instant local filtering
    const cards = document.querySelectorAll('.rack-card');
    cards.forEach(card => {
      if (!q) {
        card.style.display = '';
        return;
      }
      const roomNum = (card.getAttribute('data-room') || '').toLowerCase();
      const guestName = (card.getAttribute('data-guest') || '').toLowerCase();
      const type = (card.getAttribute('data-type') || '').toLowerCase();
      const category = (card.getAttribute('data-category') || '').toLowerCase();

      if (roomNum.includes(q) || guestName.includes(q) || type.includes(q) || category.includes(q)) {
        card.style.display = '';
      } else {
        card.style.display = 'none';
      }
    });
  }

  function printRack() {
    window.print();
  }

  function cleanupSharePdfOverlays() {
    document.querySelectorAll('.html2pdf__overlay, .html2pdf__container, #folio-pdf-render-frame').forEach(node => node.remove());
  }

  function openModal(id) {
    cleanupSharePdfOverlays();
    const el = document.getElementById(id);
    if (el) {
      el.style.display = '';
      el.classList.add('open');
    }
    if (id === 'reserve-modal') {
      try {
        setInitialDateTime();
        initPlanSelect2();
        if (typeof refreshPlanSelectDisplay === 'function') refreshPlanSelectDisplay();
        if (typeof calculateReservationBilling === 'function') calculateReservationBilling();
        if (typeof updateReservationStatusUI === 'function') updateReservationStatusUI();
        if (typeof initGuestUploadSession === 'function') initGuestUploadSession();
      } catch (e) {
        console.error('Error in setInitialDateTime:', e);
      }
    }
  }

  function closeModal(id) {
    cleanupSharePdfOverlays();
    const el = document.getElementById(id);
    if (el) {
      el.classList.remove('open', 'active', 'show');
      el.style.display = '';
    }
    if (id === 'share-bill-preview-modal') {
      const iframe = document.getElementById('share-bill-preview-iframe');
      if (iframe && iframe.contentWindow) {
        try {
          const doc = iframe.contentWindow.document;
          doc.open();
          doc.write('');
          doc.close();
        } catch (e) {}
      }
    }
    if (id === 'reserve-modal') {
      const conflictBox = document.querySelector('.room-conflict-alert-box');
      if (conflictBox) conflictBox.style.display = 'none';
      const datesAlert = document.getElementById('dates-conflict-alert');
      if (datesAlert) datesAlert.style.display = 'none';
      if (typeof stopGuestUploadSession === 'function') stopGuestUploadSession();
    }
    if (id === 'share-guest-modal' && window._reloadAfterShareModalClose) {
      window._reloadAfterShareModalClose = false;
      window.location.reload();
    }
  }

  function checkInFromRoomModal(roomNo) {
    closeModal('room-modal');
    setTimeout(() => {
      openReservationModal(roomNo);
    }, 60);
  }

  function setRoomFieldsLocked(block, isLocked, roomNo = null) {
    if (!block) return;
    const catSel = block.querySelector('.select-room-category');
    const flSel = block.querySelector('.select-room-floor');
    const rmSel = block.querySelector('.select-room-no');
    const lockIndicator = block.querySelector('.room-lock-indicator') || document.querySelector('.room-lock-indicator');

    [catSel, flSel, rmSel].forEach(el => {
      if (!el) return;
      if (isLocked) {
        el.disabled = true;
        el.style.backgroundColor = '#f1f5f9';
        el.style.cursor = 'not-allowed';
        el.style.color = '#475569';
        el.style.borderColor = '#cbd5e1';
        el.setAttribute('title', 'Room details are pre-selected. Cannot be changed manually unless selecting an alternative available room on date conflict.');
      } else {
        el.disabled = false;
        el.style.backgroundColor = '#ffffff';
        el.style.cursor = 'pointer';
        el.style.color = '#1e293b';
        el.style.borderColor = '#cbd5e1';
        el.removeAttribute('title');
      }
    });

    if (lockIndicator) {
      if (isLocked) {
        lockIndicator.style.display = 'inline-flex';
        const lbl = lockIndicator.querySelector('.room-lock-text');
        if (lbl) {
          lbl.textContent = roomNo ? `Room #${roomNo} Locked` : 'Room Locked';
        }
      } else {
        lockIndicator.style.display = 'none';
      }
    }
  }

  function fetchNextReserveId() {
    fetch("{{ route('frontoffice.reserve.next-id') }}")
      .then(res => res.json())
      .then(data => {
        if (data.success && data.reserve_id) {
          const resIdInp = document.getElementById('reserve-id-input');
          if (resIdInp) resIdInp.value = data.reserve_id;
        }
      })
      .catch(err => console.error('Error fetching next reserve ID:', err));
  }

  function openReservationModal(preselectRoomNo = null, preselectCatId = null, preselectFloorId = null) {
    const pageContainer = document.getElementById('reserve-page-container');
    if (!pageContainer) {
      const url = new URL(`{{ route('frontoffice.checkin.create') }}`, window.location.origin);
      if (preselectRoomNo) url.searchParams.set('room', preselectRoomNo);
      if (preselectCatId) url.searchParams.set('category_id', preselectCatId);
      if (preselectFloorId) url.searchParams.set('floor_id', preselectFloorId);
      window.location.href = url.toString();
      return;
    }
    const modeInp = document.getElementById('reserve-booking-mode');
    if (modeInp) modeInp.value = 'checkin';
    if (typeof resetMultiRoomBookingUI === 'function') resetMultiRoomBookingUI();

    try {
      setInitialDateTime();
      if (typeof updateReservationStatusUI === 'function') updateReservationStatusUI();
      if (typeof refreshReserveRoomsQuotaAvailability === 'function') refreshReserveRoomsQuotaAvailability();
    } catch (e) {
      console.error('Error in setInitialDateTime:', e);
    }

    try {
      fetchNextReserveId();
    } catch (e) {
      console.error('Error in fetchNextReserveId:', e);
    }
    
    try {
      const firstGuest = document.querySelector('.guest-block');

      if (preselectRoomNo || preselectCatId || preselectFloorId) {
        // Temporarily unlock to apply option selections smoothly
        if (firstGuest) setRoomFieldsLocked(firstGuest, false);

        let match = null;
        if (preselectRoomNo && window.allPmsRooms) {
          match = window.allPmsRooms.find(r => String(r.room) === String(preselectRoomNo) || String(r.id) === String(preselectRoomNo));
          if (match) {
            preselectCatId = preselectCatId || match.category_id;
            preselectFloorId = preselectFloorId || match.floor_id || match.floor;
          }
        }

        if (firstGuest) {
          const catSel = firstGuest.querySelector('.select-room-category');
          const flSel = firstGuest.querySelector('.select-room-floor');
          const rmSel = firstGuest.querySelector('.select-room-no');

          if (catSel && preselectCatId) {
            catSel.value = preselectCatId;
            if (!catSel.value && match) {
              for (let opt of catSel.options) {
                if (opt.value == match.category_id || 
                    (match.category && opt.text.trim().toLowerCase() === match.category.toLowerCase()) ||
                    (match.type && opt.text.trim().toLowerCase() === match.type.toLowerCase())) {
                  catSel.value = opt.value;
                  break;
                }
              }
            }
            onCategoryChange(catSel);
          }

          if (flSel && (preselectFloorId || match)) {
            const targetFloorId = preselectFloorId || (match ? (match.floor_id || match.floor) : '');
            flSel.value = targetFloorId;
            if (!flSel.value && match) {
              for (let opt of flSel.options) {
                if (opt.value == match.floor_id || opt.value == match.floor || opt.dataset.floorNo == match.floor) {
                  flSel.value = opt.value;
                  break;
                }
              }
            }
            onFloorChange(flSel);
          }

          if (rmSel && (preselectRoomNo || match)) {
            const targetRoomNo = match ? String(match.room) : String(preselectRoomNo);
            const targetRoomId = match ? String(match.id) : String(preselectRoomNo);

            let foundOpt = false;
            for (let opt of rmSel.options) {
              if (opt.value === targetRoomId || opt.value === targetRoomNo || opt.dataset.roomNo === targetRoomNo) {
                rmSel.value = opt.value;
                foundOpt = true;
                break;
              }
            }

            if (!foundOpt && match) {
              const opt = document.createElement('option');
              opt.value = match.id || match.room;
              opt.dataset.roomNo = match.room;
              opt.dataset.rate = match.rate;
              opt.dataset.bedding = match.bedding || 'King Size Master (72x78)';
              opt.dataset.maxAdults = match.max_adults || 2;
              opt.dataset.maxChildren = match.max_children || 1;
              opt.dataset.maxPax = match.max_pax || 3;
              opt.dataset.planId = match.plan_id || '';
              opt.dataset.planName = match.plan_name || '';
              opt.dataset.planPrice = match.plan_price || 0;
              opt.textContent = `Room #${match.room} (₹${Number(match.rate).toLocaleString()}) • ${(match.status || 'available').toUpperCase()}`;
              opt.style.fontWeight = 'bold';
              opt.style.color = (match.status === 'available') ? '#059669' : '#ef4444';
              rmSel.appendChild(opt);
              rmSel.value = opt.value;
            }

            onRoomChange(rmSel);
          }

          // Lock fields since opened through a specific room
          const finalRoomNo = match ? match.room : preselectRoomNo;
          setRoomFieldsLocked(firstGuest, true, finalRoomNo);
          document.querySelectorAll('.unassigned-room-notice').forEach(n => n.classList.add('d-none'));
          document.querySelectorAll('.room-assignment-grid').forEach(g => g.classList.remove('d-none'));
        }
      } else {
        // General reservation: unlock fields so staff can choose room freely
        if (firstGuest) {
          setRoomFieldsLocked(firstGuest, false);
          const catSel = firstGuest.querySelector('.select-room-category');
          const flSel = firstGuest.querySelector('.select-room-floor');
          const rmSel = firstGuest.querySelector('.select-room-no');
          const banner = firstGuest.querySelector('.room-capacity-banner');
          if (catSel) catSel.value = '';
          if (flSel) flSel.value = '';
          if (rmSel) rmSel.value = '';
          if (banner) banner.style.display = 'none';
        }
        document.querySelectorAll('.unassigned-room-notice').forEach(n => n.classList.remove('d-none'));
        document.querySelectorAll('.room-assignment-grid').forEach(g => g.classList.add('d-none'));
        if (typeof $ !== 'undefined' && $('#plan-id-select').length) {
          $('#plan-id-select').val('').trigger('change.select2');
        }
      }
    } catch (e) {
      console.error('Error preselecting room:', e);
    }

    setTimeout(() => {
      try {
        checkSelectedRoomAvailability();
        const checkedResType = document.querySelector('input[name="res_type"]:checked');
        const isComp = (checkedResType?.dataset?.slug || checkedResType?.value || '').toLowerCase() === 'company';
        if (isComp) {
          applyCompanyDiscountFromSelect();
        } else {
          calculateReservationBilling();
        }
      } catch (err) {
        console.error('Error in post-reservation timeout:', err);
      }
    }, 60);
  }

  // Open Add Arrival Page / Form (Without Room Selection)
  function openAddArrivalModal() {
    const pageContainer = document.getElementById('reserve-page-container');
    if (!pageContainer) {
      window.location.href = `{{ route('frontoffice.arrivals.create') }}`;
      return;
    }
    // 1. Initialize the reservation form
    openReservationModal(null, null, null);
    const modeInp = document.getElementById('reserve-booking-mode');
    if (modeInp) modeInp.value = 'arrival';
    if (typeof resetMultiRoomBookingUI === 'function') resetMultiRoomBookingUI();
    if (typeof refreshReserveRoomsQuotaAvailability === 'function') refreshReserveRoomsQuotaAvailability();

    // 2. Configure modal specifically for Arrival without Room Selection
    const modalTitle = document.getElementById('reserve-modal-title');
    const modalSub = document.getElementById('reserve-modal-subtitle');
    const submitBtn = document.getElementById('reserve-submit-btn');
    if (typeof resetArrivalExtraServices === 'function') resetArrivalExtraServices();
    const statusBadge = document.getElementById('reservation-status-badge');

    if (modalTitle) {
      modalTitle.innerHTML = '<i class="fa-solid fa-plane-arrival pms-mr-1-5 pms-text-amber-300"></i> New Guest Arrival / Booking';
    }
    if (modalSub) {
      modalSub.innerHTML = 'Hotel Sagar Sonnet • Advance Arrival (Status: <strong>Confirmed</strong> • Room: <strong>Unassigned</strong>)';
    }
    if (statusBadge) {
      statusBadge.className = 'pms-px-2-5 py-1 rounded-pill pms-text-xs fw-bold d-inline-flex align-items-center pms-gap-1-5 pms-bg-blue-50 pms-text-blue-700 border pms-border-blue-200';
      statusBadge.innerHTML = '<i class="fa-solid fa-calendar-check"></i> Status: Confirmed';
    }
    if (submitBtn && !submitBtn.disabled) {
      submitBtn.innerHTML = '<i class="fa-solid fa-calendar-check"></i> Booking Reservation';
    }

    // 3. Keep room assignment dropdowns visible (defaulting to Unassigned / empty)
    document.querySelectorAll('.guest-block, .section-guest-details').forEach(block => {
      const notice = block.querySelector('.unassigned-room-notice');
      const grid = block.querySelector('.room-assignment-grid');
      const lockInd = block.querySelector('.room-lock-indicator');
      const rmSel = block.querySelector('.select-room-no');
      const catSel = block.querySelector('.select-room-category');
      const flSel = block.querySelector('.select-room-floor');
      const banner = block.querySelector('.room-capacity-banner');

      if (notice) notice.classList.add('d-none');
      if (grid) grid.classList.remove('d-none');
      if (lockInd) lockInd.classList.add('d-none');
      if (banner) banner.style.display = 'none';
      if (catSel) catSel.value = '';
      if (flSel) flSel.value = '';
      if (rmSel) {
        rmSel.value = '';
        rmSel.disabled = false;
      }
    });

    if (typeof $ !== 'undefined' && $('#plan-id-select').length) {
      $('#plan-id-select').val('').trigger('change.select2');
    }

    // 4. Reset date conflict indicators and recalculate billing
    const conflictBox = document.querySelector('.room-conflict-alert-box');
    if (conflictBox) conflictBox.style.display = 'none';
    const datesAlert = document.getElementById('dates-conflict-alert');
    if (datesAlert) datesAlert.style.display = 'none';

    setTimeout(() => {
      if (typeof calculateReservationBilling === 'function') calculateReservationBilling();
    }, 60);
  }

  // Toggle Room Assignment Grid inside the reservation modal
  function toggleRoomAssignmentRow(btn) {
    const section = btn.closest('.room-assignment-section') || document.querySelector('.room-assignment-section');
    if (!section) return;
    const grid = section.querySelector('.room-assignment-grid');
    const notice = section.querySelector('.unassigned-room-notice');
    const rmSel = section.querySelector('.select-room-no');

    if (grid && grid.classList.contains('d-none')) {
      grid.classList.remove('d-none');
      if (notice) notice.classList.add('d-none');
      btn.innerHTML = '<i class="fa-solid fa-xmark pms-text-10px"></i> Keep Unassigned';
    } else if (grid) {
      grid.classList.add('d-none');
      if (notice) notice.classList.remove('d-none');
      if (rmSel) {
        rmSel.value = '';
        if (typeof onRoomChange === 'function') onRoomChange(rmSel);
      }
      btn.innerHTML = '<i class="fa-solid fa-hotel pms-text-10px"></i> Choose Room (Optional)';
      if (typeof calculateReservationBilling === 'function') calculateReservationBilling();
    }
  }

  function getRegistrationTypeRosetteBadgeHtml(typeName, size = 46) {
    const t = (typeName || 'New').toLowerCase();
    let badgeText = 'NEW';
    let c1 = '#10b981'; // Green
    let c2 = '#059669';
    let glowColor = 'rgba(16, 185, 129, 0.35)';

    if (t.includes('regular')) {
      badgeText = 'REGULAR';
      c1 = '#3b82f6'; // Blue
      c2 = '#1d4ed8';
      glowColor = 'rgba(37, 99, 235, 0.35)';
    } else if (t.includes('company') || t.includes('corporate')) {
      badgeText = 'COMPANY';
      c1 = '#8b5cf6'; // Purple
      c2 = '#6d28d9';
      glowColor = 'rgba(124, 58, 237, 0.35)';
    } else if (t.includes('privilege') || t.includes('vip')) {
      badgeText = 'PRIVILEGE';
      c1 = '#f59e0b'; // Amber Gold
      c2 = '#b45309';
      glowColor = 'rgba(217, 119, 6, 0.35)';
    }

    const uid = 'rosette-' + Math.random().toString(36).substring(2, 9);
    const fontSize = badgeText.length > 7 ? 'text-[7px]' : (badgeText.length > 5 ? 'text-[8px]' : 'text-[9.5px]');

    return `
      <div class="rosette-reg-badge position-relative d-inline-flex align-items-center justify-content-center flex-shrink-0 pms-cursor-default user-select-none" style="width: ${size}px; height: ${size}px; filter: drop-shadow(0 3px 6px ${glowColor});" title="Guest Registration: ${badgeText}">
        <svg viewBox="0 0 100 100" class="w-100 h-100 d-block overflow-visible">
          <defs>
            <linearGradient id="${uid}" x1="0%" y1="0%" x2="100%" y2="100%">
              <stop offset="0%" stop-color="${c1}"/>
              <stop offset="100%" stop-color="${c2}"/>
            </linearGradient>
          </defs>
          <!-- 8-Point Smooth Scalloped Rosette Seal Shape -->
          <path d="M 50 2 C 57 2 62 11 68 14 C 74 17 84 13 89 19 C 94 25 90 35 93 41 C 96 47 105 52 105 59 C 105 66 96 71 93 77 C 90 83 94 93 89 99 C 84 105 74 101 68 104 C 62 107 57 116 50 116 C 43 116 38 107 32 104 C 26 101 16 105 11 99 C 6 93 10 83 7 77 C 4 71 -5 66 -5 59 C -5 52 4 47 7 41 C 10 35 6 25 11 19 C 16 13 26 17 32 14 C 38 11 43 2 50 2 Z" transform="scale(0.83) translate(10, 0)" fill="url(#${uid})" stroke="#ffffff" stroke-width="2.2"/>
          <circle cx="50" cy="50" r="30" fill="none" stroke="rgba(255,255,255,0.45)" stroke-dasharray="3,2" stroke-width="1.2"/>
        </svg>
        <span class="position-absolute text-white ${fontSize} fw-bolder pms-tracking-wider text-uppercase text-center lh-1 pe-none px-1 pms-font-sans drop-shadow-sm">
          ${badgeText}
        </span>
      </div>
    `;
  }

  function openRoomDetailsModal(dataOrEl, legacyCat, legacyCleaning, legacyPmsStatus, legacyRate, legacyGuest, legacyOpStatus, legacyHkStatus) {
    let roomData = null;

    if (dataOrEl instanceof HTMLElement) {
      const rawJson = dataOrEl.getAttribute('data-room-json');
      if (rawJson) {
        try {
          roomData = JSON.parse(rawJson);
        } catch (e) {
          console.error('Error parsing data-room-json', e);
        }
      }
      if (!roomData) {
        const rNum = dataOrEl.getAttribute('data-room');
        if (window.allPmsRooms) {
          roomData = window.allPmsRooms.find(r => String(r.room) === String(rNum) || String(r.id) === String(rNum));
        }
      }
    } else if (typeof dataOrEl === 'object' && dataOrEl !== null && dataOrEl.room) {
      roomData = dataOrEl;
    } else if (typeof dataOrEl === 'string' || typeof dataOrEl === 'number') {
      const rNum = String(dataOrEl);
      if (window.allPmsRooms) {
        const found = window.allPmsRooms.find(r => String(r.room) === rNum || String(r.id) === rNum);
        if (found) {
          roomData = Object.assign({}, found);
          if (legacyGuest) roomData.guest = legacyGuest;
          if (legacyRate) roomData.rate = legacyRate;
          if (legacyCat) roomData.category = legacyCat;
        }
      }
      if (!roomData) {
        roomData = {
          room: rNum,
          category: legacyCat || 'Deluxe',
          floor: '1',
          floor_name: 'Floor 1',
          rate: legacyRate || 4500,
          status: (legacyPmsStatus || 'Available').toLowerCase(),
          cleaning: legacyCleaning || 'Cleaned',
          operational_status: legacyOpStatus || 'Active In-Service',
          housekeeping_status: legacyHkStatus || 'Cleaned & Inspected',
          bedding: 'King Size Master (72x78)',
          max_adults: 2,
          max_children: 1,
          max_pax: 3,
          amenities: ['Free Wi-Fi', 'Air Conditioning (AC)', 'Smart 55" TV', '24h Hot & Cold Water'],
          guest: legacyGuest || null
        };
      }
    }

    if (!roomData) return;

    const roomNo = roomData.room;
    const category = roomData.category || roomData.type || 'Deluxe Room';
    const floorName = roomData.floor_name || ('Floor ' + (roomData.floor || '1'));
    const rate = Number(roomData.rate) || 4500;
    const status = (roomData.status || 'available').toLowerCase();
    const guestObj = roomData.guest || null;
    const bedding = roomData.bedding || 'King Size Master (72x78)';
    const maxAdults = roomData.max_adults || 2;
    const maxChildren = roomData.max_children || 1;
    const maxPax = roomData.max_pax || (maxAdults + maxChildren);
    const amenities = Array.isArray(roomData.amenities) && roomData.amenities.length > 0 
      ? roomData.amenities 
      : ['Free Wi-Fi', 'Air Conditioning (AC)', 'Smart 55" TV', '24h Hot & Cold Water'];
    
    const opDisplay = roomData.operational_status || (status === 'blocked' ? 'Out of Order / Blocked' : 'Active In-Service');
    const hkDisplay = roomData.housekeeping_status || (status === 'dirty' ? 'Dirty / Cleaning Due' : 'Cleaned & Inspected');
    const isDirty = status === 'dirty' || (hkDisplay && hkDisplay.toLowerCase().includes('dirty'));
    const isBlocked = status === 'blocked' || (opDisplay && (/block|blok|maintenance/i.test(opDisplay)));
    const isOccupied = status === 'occupied' || !!guestObj;

    let statusBadgeClass = 'green';
    let statusBadgeText = 'Available / Cleaned';
    if (isOccupied) {
      statusBadgeClass = 'red';
      statusBadgeText = guestObj?.state || 'Occupied';
    } else if (isDirty) {
      statusBadgeClass = 'yellow';
      statusBadgeText = 'Dirty / Needs Cleaning';
    } else if (isBlocked) {
      statusBadgeClass = 'blue';
      statusBadgeText = 'Blocked / Maintenance';
    }

    const titleEl = document.getElementById('m-title');
    const bodyEl = document.getElementById('m-body');
    const footerEl = document.getElementById('m-footer');

    if (!titleEl || !bodyEl || !footerEl) return;

    const guestsList = Array.isArray(roomData.guests) && roomData.guests.length > 0
      ? roomData.guests
      : (guestObj ? [guestObj] : []);

    const guestRegType = (guestsList.length > 0 ? guestsList[0].registration_type : null) || roomData.registration_type || 'New';
    const primaryGuest = (isOccupied && guestsList.length > 0) ? guestsList[0] : null;

    // Meal Plan Extraction (Guest-selected plan has definitive precedence when guest is residing)
    let mealPlanName = '';
    let mealPlanPrice = 0;
    let mealPlanOriginalPrice = 0;
    let mealPlanDiscount = 0;

    if (primaryGuest && primaryGuest.plan_name !== undefined && primaryGuest.plan_name !== null && primaryGuest.plan_name !== '') {
      mealPlanName = primaryGuest.plan_name;
      mealPlanPrice = Number(primaryGuest.plan_price || 0);
      mealPlanOriginalPrice = Number(primaryGuest.plan_original_price !== undefined ? primaryGuest.plan_original_price : mealPlanPrice);
      mealPlanDiscount = Number(primaryGuest.plan_discount_amount !== undefined ? primaryGuest.plan_discount_amount : Math.max(0, mealPlanOriginalPrice - mealPlanPrice));
    } else if (primaryGuest) {
      mealPlanName = 'None';
      mealPlanPrice = 0;
      mealPlanOriginalPrice = 0;
      mealPlanDiscount = 0;
    } else if (roomData.plan_name) {
      mealPlanName = roomData.plan_name;
      mealPlanPrice = Number(roomData.plan_price || 0);
      mealPlanOriginalPrice = Number(roomData.plan_original_price !== undefined ? roomData.plan_original_price : mealPlanPrice);
      mealPlanDiscount = 0;
    } else {
      mealPlanName = 'None';
      mealPlanPrice = 0;
      mealPlanOriginalPrice = 0;
      mealPlanDiscount = 0;
    }

    function formatMealPlanDisplay(name, price, origPrice) {
      if (!name) return 'None';
      const clean = String(name).trim();
      const lower = clean.toLowerCase();
      const effPrice = Number(price || 0);
      const original = Number(origPrice !== undefined ? origPrice : effPrice);
      if (lower === 'none' || lower === 'no meal plan' || lower === 'room only (ep)' || lower === 'ep' || (effPrice <= 0 && original <= 0)) {
        return clean;
      }
      return `${clean} (+₹${effPrice.toLocaleString('en-IN')})`;
    }

    function formatMealPlanDisplayHtml(name, price, origPrice) {
      if (!name) return 'None';
      const clean = String(name).trim();
      const lower = clean.toLowerCase();
      const effPrice = Number(price || 0);
      const original = Number(origPrice !== undefined ? origPrice : effPrice);
      if (lower === 'none' || lower === 'no meal plan' || lower === 'room only (ep)' || lower === 'ep' || (effPrice <= 0 && original <= 0)) {
        return escapeHtml(clean);
      }
      if (original > effPrice) {
        return `${escapeHtml(clean)} (+<span class="text-decoration-line-through pms-opacity-65 me-1 fw-semibold">₹${original.toLocaleString('en-IN')}</span><strong class="pms-text-inherit">₹${effPrice.toLocaleString('en-IN')}</strong>)`;
      }
      return `${escapeHtml(clean)} (+₹${effPrice.toLocaleString('en-IN')})`;
    }

    const mealPlanDisplay = formatMealPlanDisplay(mealPlanName, mealPlanPrice, mealPlanOriginalPrice);
    const mealPlanDisplayHtml = formatMealPlanDisplayHtml(mealPlanName, mealPlanPrice, mealPlanOriginalPrice);

    const checkInDisplay = primaryGuest?.checkin_display || roomData.checkin_display || (primaryGuest?.reserve_date ? `${primaryGuest.reserve_date}${primaryGuest.reserve_time ? ' • ' + primaryGuest.reserve_time : ''}` : '');
    const checkOutDisplay = primaryGuest?.checkout_display || roomData.checkout_display || (primaryGuest?.checkout_date ? `${primaryGuest.checkout_date}${primaryGuest.checkout_time ? ' • ' + primaryGuest.checkout_time : ''}` : '');
    const totalNights = primaryGuest?.total_nights || roomData.total_nights || '';

    if (isOccupied) {
      const headerBadge = getRegistrationTypeRosetteBadgeHtml(guestRegType, 34);
      titleEl.innerHTML = `
        <div class="d-flex align-items-center justify-content-between w-100 flex-wrap gap-2">
          <div class="d-flex align-items-center pms-gap-2-5">
            ${headerBadge}
            <span class="pms-text-sm fw-bold text-white">Room Details • Room ${escapeHtml(roomNo)}</span>
          </div>
          ${(checkInDisplay || checkOutDisplay) ? `
            <div class="d-flex align-items-center gap-2 pms-text-11px fw-bold me-2 pms-bg-black-20 pms-px-3 py-1 rounded-pill border pms-border-white-20">
              ${checkInDisplay ? `<span class="d-inline-flex align-items-center pms-gap-1-5 text-white"><i class="fa-solid fa-plane-arrival pms-text-emerald-400"></i> In: <span class="fw-bold">${escapeHtml(checkInDisplay)}</span></span>` : ''}
              ${checkInDisplay && checkOutDisplay ? `<span class="pms-text-white-40">|</span>` : ''}
              ${checkOutDisplay ? `<span class="d-inline-flex align-items-center pms-gap-1-5 text-white"><i class="fa-solid fa-plane-departure pms-text-rose-400"></i> Out: <span class="fw-bold">${escapeHtml(checkOutDisplay)}</span></span>` : ''}
              ${totalNights ? `<span class="pms-bg-amber-400 pms-text-amber-950 pms-px-1-5 pms-py-0-5 rounded-pill pms-text-10px fw-bolder pms-ml-0-5"><i class="fa-solid fa-moon"></i> ${totalNights}N</span>` : ''}
            </div>
          ` : ''}
        </div>
      `;
    } else {
      titleEl.innerHTML = `
        <div class="pms-w-8 pms-h-8 rounded-2 pms-bg-white-20 d-flex align-items-center justify-content-center pms-text-sm">
          <i class="fa-solid fa-door-open"></i>
        </div>
        <span class="pms-text-sm fw-bold text-white">Room Details • Room ${escapeHtml(roomNo)}</span>
      `;
    }

    const topShareBtn = document.getElementById('btn-room-modal-share');
    if (topShareBtn) {
      if (isOccupied) {
        topShareBtn.classList.remove('d-none');
        topShareBtn.classList.add('d-inline-flex');
      } else {
        topShareBtn.classList.add('d-none');
        topShareBtn.classList.remove('d-inline-flex');
      }
    }

    const amenitiesHtml = amenities.map(amn => {
      return `<span class="pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200 pms-text-11px fw-bold pms-px-2-5 py-1 rounded-pill d-inline-flex align-items-center pms-gap-1-5">
        <i class="fa-solid fa-circle-check pms-text-9px pms-text-emerald-600"></i> ${escapeHtml(amn)}
      </span>`;
    }).join('');

    let guestSectionHtml = '';
    let topReservationBadgeHtml = '';

    if (isOccupied && guestsList.length > 0) {
      const primaryGuest = guestsList[0];
      const bookingId = primaryGuest.id || (roomData && roomData.booking_id) || '';
      const roomId = roomData.id || '';
      const reservationId = primaryGuest.reserve_id || ('RES-2026-00' + roomNo);
      const extraServicesTotal = Number(primaryGuest.extra_service_charges || roomData.extra_service_charges || 0);
      const serviceOrders = Array.isArray(primaryGuest.room_service_orders) && primaryGuest.room_service_orders.length > 0
        ? primaryGuest.room_service_orders
        : (Array.isArray(roomData.room_service_orders) ? roomData.room_service_orders : []);

      const baseBalance = primaryGuest.balance !== undefined ? Number(primaryGuest.balance) : 0;
      // Add extra services to Balance Due (Payment Remaining)
      const totalBalance = baseBalance + extraServicesTotal;
      const advancePaid = primaryGuest.advance !== undefined ? Number(primaryGuest.advance) : 0;
      const overallState = primaryGuest.state || 'Confirmed';

      topReservationBadgeHtml = `
        <span class="pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200 px-2 pms-py-0-5 rounded-1 font-monospace pms-text-11px fw-bold d-inline-flex align-items-center gap-1" title="Reservation ID">
          <i class="fa-solid fa-receipt pms-text-indigo-500"></i> ${escapeHtml(reservationId)}
        </span>
        <span class="pms-bg-orange-50 pms-text-orange-700 border pms-border-orange-200 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold d-inline-flex align-items-center gap-1" title="Meal Plan: ${escapeHtml(mealPlanDisplay)}">
          <i class="fa-solid fa-utensils pms-text-orange-600 pms-text-10px"></i> ${mealPlanDisplayHtml}
        </span>
        ${extraServicesTotal > 0 ? `
        <span class="pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold d-inline-flex align-items-center gap-1" title="Extra Services Total">
          <i class="fa-solid fa-bell-concierge pms-text-amber-600 pms-text-10px"></i> Services: +₹${extraServicesTotal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}
        </span>
        ` : ''}
      `;

      const grossAmt = Number(primaryGuest.total_amount || 0);
      const discAmt = Number(primaryGuest.discount_amount || 0);
      const discPct = Number(primaryGuest.discount_percentage || 0);
      const gstType = primaryGuest.gst_type || 'exclusive';
      const gstPct = Number(primaryGuest.gst_percentage || 0);
      const gstAmt = Number(primaryGuest.gst_amount || 0);
      const basePayable = Number(primaryGuest.payable_amount || (grossAmt > 0 ? (grossAmt - discAmt + (gstType === 'inclusive' ? 0 : gstAmt)) : baseBalance + advancePaid));
      const payableAmt = basePayable + extraServicesTotal;

      window.currentModalRoomGuest = primaryGuest;

      let servicesOrdersHtml = '';
      if (serviceOrders.length > 0) {
        const orderRows = serviceOrders.map(ro => {
          const itemsSummary = (ro.items || []).map(it => `${it.quantity}x ${escapeHtml(it.item_name)}`).join(', ') || 'Room Service & Amenity Items';
          const isPaid = (ro.payment_status && ro.payment_status !== 'Charged to Room Folio' && ro.payment_status !== 'Pending');
          return `
            <div class="bg-white border pms-border-orange-200 rounded-2 p-2 pms-px-3 d-flex justify-content-between align-items-center pms-gap-2-5 pms-text-11px">
              <div class="d-flex flex-column pms-gap-0-5 pms-min-w-0">
                <div class="d-flex align-items-center pms-gap-1-5 flex-wrap">
                  <strong class="pms-text-orange-700 font-monospace pms-text-xs">#${escapeHtml(ro.order_number)}</strong>
                  <span class="pms-text-9px pms-px-1-5 pms-py-0-5 rounded-1 fw-bold ${isPaid ? 'pms-bg-emerald-100 pms-text-emerald-800' : 'pms-bg-orange-100 pms-text-orange-800'}">${escapeHtml(ro.payment_status || ro.order_status || 'Received')}</span>
                  <span class="pms-text-10px pms-text-slate-500">${escapeHtml(ro.date)}</span>
                </div>
                <div class="pms-text-slate-700 pms-text-11px text-truncate">${itemsSummary}</div>
              </div>
              <div class="text-end flex-shrink-0">
                <div class="font-monospace fw-bolder pms-text-sm ${isPaid ? 'pms-text-emerald-600' : 'pms-text-orange-600'}">₹ ${Number(ro.total_amount || 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</div>
                ${isPaid 
                  ? `<span class="pms-text-9px pms-text-emerald-600 fw-bold"><i class="fa-solid fa-circle-check"></i> PAID (Direct)</span>`
                  : `<span class="pms-text-9px pms-text-orange-600 fw-bold"><i class="fa-solid fa-file-invoice"></i> Charged to Room</span>`
                }
              </div>
            </div>
          `;
        }).join('');

        servicesOrdersHtml = `
          <div class="pms-bg-amber-50 border pms-border-amber-200 rounded-3 pms-p-3 pms-px-3-5 pms-mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pms-border-dashed pms-border-amber-300 pms-pb-1-5">
              <span class="pms-text-11px fw-bold pms-text-amber-800 text-uppercase pms-tracking-wide d-flex align-items-center pms-gap-1-5">
                <i class="fa-solid fa-bell-concierge"></i> In-Room Dining &amp; Extra Services (${serviceOrders.length} Order${serviceOrders.length > 1 ? 's' : ''})
              </span>
              <strong class="font-monospace pms-text-amber-800 pms-text-sm fw-bolder">
                Total: ₹ ${extraServicesTotal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}
              </strong>
            </div>
            <div class="d-flex flex-column pms-gap-1-5">
              ${orderRows}
            </div>
          </div>
        `;
      }

      const topReservationSummaryBar = `
        <div class="pms-bg-linear-to-br pms-from-slate-50 pms-to-indigo-50-40 border pms-border-indigo-100 rounded-3 pms-p-3 pms-px-3-5 pms-mb-3 shadow-sm">
          <div class="d-flex justify-content-between align-items-center flex-wrap pms-gap-2-5 mb-2">
            <div class="d-flex align-items-center pms-gap-2-5">
              <div class="pms-w-8 pms-h-8 rounded-2 pms-bg-indigo-600 text-white d-flex align-items-center justify-content-center pms-text-xs shadow-sm">
                <i class="fa-solid fa-receipt"></i>
              </div>
              <div>
                <div class="pms-text-9px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Reservation ID</div>
                <div class="font-monospace pms-text-sm fw-bolder pms-text-indigo-950 pms-tracking-wider">${escapeHtml(reservationId)}</div>
              </div>
            </div>
            <div class="d-flex align-items-center pms-gap-3">
              <div class="text-end">
                <div class="pms-text-9px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Advance Paid</div>
                <div class="font-monospace pms-text-xs fw-bold pms-text-emerald-600 lh-sm">₹ ${advancePaid.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</div>
              </div>
              <div class="text-end border-start pms-border-slate-200 pms-pl-2-5">
                <div class="pms-text-9px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Balance Due</div>
                <div class="font-monospace pms-text-sm fw-bolder ${totalBalance > 0 ? 'pms-text-rose-600' : 'pms-text-emerald-600'} lh-sm">₹ ${totalBalance.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</div>
                ${extraServicesTotal > 0 ? `<div class="pms-text-9px fw-bold pms-text-orange-600 pms-mt-0-5">(Extra Services: +₹${extraServicesTotal.toLocaleString('en-IN', {minimumFractionDigits: 2})})</div>` : ''}
              </div>
            </div>
          </div>

          <!-- Clean & Simple Billing Breakdown -->
          <div class="pt-2 border-top pms-border-dashed pms-border-slate-200 d-flex flex-wrap align-items-stretch gap-2 pms-text-11px">
            <div class="pms-flex-1 pms-min-w-70px bg-white pms-p-1-5 px-2 rounded-2 border pms-border-slate-200">
              <span class="pms-text-9px fw-bold pms-text-slate-500 text-uppercase d-block">Gross</span>
              <span class="fw-bold pms-text-slate-800 font-monospace">₹ ${grossAmt > 0 ? grossAmt.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}) : rate.toLocaleString('en-IN', {minimumFractionDigits: 2})}</span>
            </div>
            <div class="pms-flex-1 pms-min-w-70px bg-white pms-p-1-5 px-2 rounded-2 border pms-border-slate-200">
              <span class="pms-text-9px fw-bold pms-text-emerald-600 text-uppercase d-block">Discount</span>
              <span class="fw-bold pms-text-emerald-600 font-monospace">${discAmt > 0 ? `- ₹ ${discAmt.toLocaleString('en-IN', {minimumFractionDigits: 2})} (${discPct}%)` : '₹ 0.00'}</span>
            </div>
            <div class="pms-flex-1 pms-min-w-70px bg-white pms-p-1-5 px-2 rounded-2 border pms-border-slate-200">
              <span class="pms-text-9px fw-bold pms-text-indigo-600 text-uppercase d-block">GST (${gstPct}%)</span>
              <span class="fw-bold pms-text-indigo-600 font-monospace">${gstAmt > 0 ? `${gstType === 'inclusive' ? 'Incl. ' : '+ '}₹ ${gstAmt.toLocaleString('en-IN', {minimumFractionDigits: 2})}` : '₹ 0.00'}</span>
            </div>
            ${extraServicesTotal > 0 ? `
            <div class="pms-flex-1 pms-min-w-90px pms-bg-amber-50 pms-p-1-5 px-2 rounded-2 border pms-border-amber-200">
              <span class="pms-text-9px fw-bold pms-text-amber-800 text-uppercase d-block text-nowrap"><i class="fa-solid fa-bell-concierge"></i> Extra Services</span>
              <span class="fw-bolder pms-text-amber-800 font-monospace text-nowrap">+ ₹ ${extraServicesTotal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
            </div>
            ` : ''}
            <div class="pms-bg-orange-50 pms-p-1-5 pms-px-2-5 rounded-2 border pms-border-orange-200 flex-shrink-0 pms-w-max pms-min-w-max" style="width: max-content; min-width: max-content;">
              <span class="pms-text-9px fw-bold pms-text-orange-800 text-uppercase d-block text-nowrap"><i class="fa-solid fa-utensils"></i> Meal Plan</span>
              <span class="fw-bold pms-text-orange-900 pms-text-11px text-nowrap d-block" title="${escapeHtml(mealPlanDisplay)}">${mealPlanDisplayHtml}</span>
            </div>
            <div class="pms-flex-1 pms-min-w-70px bg-white pms-p-1-5 px-2 rounded-2 border pms-border-slate-200">
              <span class="pms-text-9px fw-bold pms-text-indigo-700 text-uppercase d-block">Payable</span>
              <span class="fw-bolder pms-text-indigo-700 font-monospace">₹ ${payableAmt.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
            </div>
          </div>
        </div>
      `;

      if (guestsList.length === 1) {
        // Single Guest Layout
        const g = primaryGuest;

        guestSectionHtml = `
          <div class="bg-white border pms-border-slate-200 rounded-3 pms-p-3-5 pms-sm-p-4 pms-mb-3-5 shadow-sm">
            <div class="d-flex justify-content-between align-items-center pms-mb-2-5 border-bottom pms-border-slate-100 pb-2">
              <h4 class="m-0 pms-text-xs fw-bolder pms-text-rose-600 text-uppercase pms-tracking-wider d-flex align-items-center pms-gap-1-5">
                <i class="fa-solid fa-user-check"></i> Residing Guest Information
              </h4>
              <div class="d-flex align-items-center pms-gap-1-5">
                <button type="button" class="btn-ui-secondary pms-text-indigo-600 pms-bg-indigo-50-80 pms-hover-bg-indigo-100 border pms-border-indigo-200 pms-px-2-5 py-1 pms-text-11px fw-bold rounded-2 d-flex align-items-center gap-1 pms-cursor-pointer pms-transition-all" onclick="toggleAddOccupiedGuestForm(true)">
                  <i class="fa-solid fa-user-plus"></i> Add Guest
                </button>
                <span class="pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">${escapeHtml(g.state || overallState)}</span>
              </div>
            </div>
            
            ${topReservationSummaryBar}

            ${servicesOrdersHtml}

            <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-3 pms-sm-p-3-5">
              <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
                <div class="pms-text-sm fw-bold pms-text-slate-900">${escapeHtml(g.name)}</div>
                <span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200">Primary Guest</span>
                ${g.company ? `<span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9px fw-bold pms-bg-purple-50 pms-text-purple-700 border pms-border-purple-200"><i class="fa-solid fa-building"></i> ${escapeHtml(g.company)}</span>` : ''}
              </div>
              <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-md-grid-cols-3 pms-gap-1-5 pms-sm-gap-3 pms-text-xs pms-text-slate-500">
                ${g.mobile ? `<div><strong class="pms-text-slate-600"><i class="fa-solid fa-phone pms-text-indigo-500 pms-w-3-5"></i> Mobile:</strong> <span class="pms-text-slate-800 fw-semibold">${escapeHtml(g.mobile)}</span></div>` : ''}
                ${g.email ? `<div><strong class="pms-text-slate-600"><i class="fa-solid fa-envelope pms-text-indigo-500 pms-w-3-5"></i> Email:</strong> <span class="pms-text-slate-800 fw-semibold">${escapeHtml(g.email)}</span></div>` : ''}
                ${g.id_card_number ? `<div><strong class="pms-text-slate-600"><i class="fa-solid fa-id-card pms-text-indigo-500 pms-w-3-5"></i> ${escapeHtml(g.id_card_type || 'ID Card')}:</strong> <span class="font-monospace fw-bold pms-text-slate-900">${escapeHtml(g.id_card_number)}</span></div>` : ''}
                ${g.city || g.address ? `<div><strong class="pms-text-slate-600"><i class="fa-solid fa-location-dot pms-text-indigo-500 pms-w-3-5"></i> City / Address:</strong> <span class="pms-text-slate-800 fw-semibold">${escapeHtml(g.city || g.address)}</span></div>` : ''}
                <div class="pms-col-span-1 pms-sm-col-span-2 pms-md-col-span-2 pms-w-max mw-100"><strong class="pms-text-slate-600"><i class="fa-solid fa-utensils pms-text-orange-600 pms-w-3-5"></i> Meal Plan:</strong> <span class="pms-text-orange-700 fw-bold pms-bg-orange-50 pms-px-1-5 pms-py-0-5 rounded-1 border pms-border-orange-200 d-inline-block text-nowrap">${formatMealPlanDisplayHtml(g.plan_name, g.plan_price, g.plan_original_price)}</span></div>
                ${g.has_privilege_card && g.privilege_card_no ? `<div><strong class="pms-text-slate-600"><i class="fa-solid fa-star pms-text-amber-500 pms-w-3-5"></i> Privilege:</strong> <span class="pms-text-amber-700 fw-bold">${escapeHtml(g.privilege_card_no)}</span></div>` : ''}
              </div>
            </div>

            <!-- Add Another Guest Button (like checkin form) -->
            <button type="button" id="btn-show-add-occupied-guest" class="btn-ui-secondary w-100 pms-h-10 pms-border-dashed pms-border-indigo-400 pms-text-indigo-600 pms-bg-indigo-50-70 pms-hover-bg-indigo-100-70 fw-bold pms-text-xs rounded-3 d-flex align-items-center justify-content-center gap-2 pms-transition-all shadow-none pms-mt-3-5 mb-1 pms-cursor-pointer" onclick="toggleAddOccupiedGuestForm(true)">
              <i class="fa-solid fa-user-plus"></i> Add Another Guest
            </button>

            <!-- Inline Add Guest Form Container (hidden by default) -->
            <div id="add-occupied-guest-form-container" class="d-none pms-mt-3-5">
              ${renderAddOccupiedGuestFormHtml(roomNo, roomId, bookingId, Number((primaryGuest && primaryGuest.room_rate > 0) ? primaryGuest.room_rate : rate))}
            </div>

          </div>
        `;
      } else {
        // Multiple Guests Layout (Rendered one by one)
        const guestCardsHtml = guestsList.map((g, idx) => `
          <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-3 pms-sm-p-3-5 d-flex flex-column pms-gap-1-5">
            <div class="d-flex justify-content-between align-items-center border-bottom pms-border-dashed pms-border-slate-200 pms-pb-1-5">
              <div class="d-flex align-items-center pms-gap-2-5">
                <span class="pms-w-5-5 pms-h-5-5 rounded-pill pms-bg-indigo-100 pms-text-indigo-700 pms-text-11px fw-bolder d-inline-flex align-items-center justify-content-center">${idx + 1}</span>
                <span class="pms-text-sm fw-bold pms-text-slate-900">${escapeHtml(g.name)}</span>
                <span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9px fw-bold ${idx === 0 ? 'pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200' : 'pms-bg-slate-100 pms-text-slate-600 border pms-border-slate-200'}">
                  ${idx === 0 ? 'Primary Guest' : 'Additional Guest'}
                </span>
                ${g.company ? `<span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9px fw-bold pms-bg-purple-50 pms-text-purple-700 border pms-border-purple-200"><i class="fa-solid fa-building"></i> ${escapeHtml(g.company)}</span>` : ''}
              </div>
              <span class="px-2 pms-py-0-5 rounded-pill pms-text-9px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">${escapeHtml(g.state || overallState)}</span>
            </div>

            <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-md-grid-cols-3 pms-gap-1-5 pms-sm-gap-3 pms-text-xs pms-text-slate-500 pms-mt-0-5">
              ${g.mobile ? `<div><strong class="pms-text-slate-600"><i class="fa-solid fa-phone pms-text-indigo-500 pms-w-3-5"></i> Mobile:</strong> <span class="fw-semibold pms-text-slate-800">${escapeHtml(g.mobile)}</span></div>` : ''}
              ${g.email ? `<div><strong class="pms-text-slate-600"><i class="fa-solid fa-envelope pms-text-indigo-500 pms-w-3-5"></i> Email:</strong> <span class="fw-semibold pms-text-slate-800">${escapeHtml(g.email)}</span></div>` : ''}
              ${g.id_card_number ? `<div><strong class="pms-text-slate-600"><i class="fa-solid fa-id-card pms-text-indigo-500 pms-w-3-5"></i> ${escapeHtml(g.id_card_type || 'ID Card')}:</strong> <span class="font-monospace fw-bold pms-text-slate-900">${escapeHtml(g.id_card_number)}</span></div>` : ''}
              ${g.city || g.address ? `<div><strong class="pms-text-slate-600"><i class="fa-solid fa-location-dot pms-text-indigo-500 pms-w-3-5"></i> City / Address:</strong> <span class="fw-semibold pms-text-slate-800">${escapeHtml(g.city || g.address)}</span></div>` : ''}
              <div class="pms-col-span-1 pms-sm-col-span-2 pms-md-col-span-2 pms-w-max mw-100"><strong class="pms-text-slate-600"><i class="fa-solid fa-utensils pms-text-orange-600 pms-w-3-5"></i> Meal Plan:</strong> <span class="pms-text-orange-700 fw-bold pms-bg-orange-50 pms-px-1-5 pms-py-0-5 rounded-1 border pms-border-orange-200 d-inline-block text-nowrap">${formatMealPlanDisplayHtml(g.plan_name, g.plan_price, g.plan_original_price)}</span></div>
              ${g.has_privilege_card && g.privilege_card_no ? `<div><strong class="pms-text-slate-600"><i class="fa-solid fa-star pms-text-amber-500 pms-w-3-5"></i> Privilege:</strong> <span class="pms-text-amber-700 fw-bold">${escapeHtml(g.privilege_card_no)}</span></div>` : ''}
            </div>
          </div>
        `).join('');

        guestSectionHtml = `
          <div class="bg-white border pms-border-slate-200 rounded-3 pms-p-3-5 pms-sm-p-4 pms-mb-3-5 shadow-sm">
            
            <!-- Header with Guest Count Badge -->
            <div class="d-flex justify-content-between align-items-center pms-mb-2-5 border-bottom pms-border-slate-100 pb-2">
              <h4 class="m-0 pms-text-xs fw-bolder pms-text-rose-600 text-uppercase pms-tracking-wider d-flex align-items-center pms-gap-1-5">
                <i class="fa-solid fa-users"></i> Residing Guests (${guestsList.length} Guests)
              </h4>
              <div class="d-flex align-items-center pms-gap-1-5">
                <button type="button" class="btn-ui-secondary pms-text-indigo-600 pms-bg-indigo-50-80 pms-hover-bg-indigo-100 border pms-border-indigo-200 pms-px-2-5 py-1 pms-text-11px fw-bold rounded-2 d-flex align-items-center gap-1 pms-cursor-pointer pms-transition-all" onclick="toggleAddOccupiedGuestForm(true)">
                  <i class="fa-solid fa-user-plus"></i> Add Guest
                </button>
                <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-purple-50 pms-text-purple-700 border pms-border-purple-200">
                  <i class="fa-solid fa-user-group me-1"></i> ${guestsList.length} Guests
                </span>
                <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">${escapeHtml(overallState)}</span>
              </div>
            </div>

            <!-- Prominent Top Reservation & Financials Bar -->
            ${topReservationSummaryBar}

            ${servicesOrdersHtml}

            <!-- List of All Guests One by One -->
            <div class="d-flex flex-column gap-2">
              ${guestCardsHtml}
            </div>

            <!-- Add Another Guest Button (like checkin form) -->
            <button type="button" id="btn-show-add-occupied-guest" class="btn-ui-secondary w-100 pms-h-10 pms-border-dashed pms-border-indigo-400 pms-text-indigo-600 pms-bg-indigo-50-70 pms-hover-bg-indigo-100-70 fw-bold pms-text-xs rounded-3 d-flex align-items-center justify-content-center gap-2 pms-transition-all shadow-none pms-mt-3-5 mb-1 pms-cursor-pointer" onclick="toggleAddOccupiedGuestForm(true)">
              <i class="fa-solid fa-user-plus"></i> Add Another Guest
            </button>

            <!-- Inline Add Guest Form Container (hidden by default) -->
            <div id="add-occupied-guest-form-container" class="d-none pms-mt-3-5">
              ${renderAddOccupiedGuestFormHtml(roomNo, roomId, bookingId, Number((primaryGuest && primaryGuest.room_rate > 0) ? primaryGuest.room_rate : rate))}
            </div>

          </div>
        `;
      }
    }

    bodyEl.innerHTML = `
      <!-- Top Highlights Banner -->
      <div class="pms-bg-linear-to-br pms-from-indigo-50-60 pms-to-emerald-50-40 border pms-border-indigo-100 rounded-4 p-3 pms-sm-p-5 pms-mb-3-5 d-flex justify-content-between align-items-center flex-wrap pms-gap-3-5">
        <div class="d-flex align-items-center pms-gap-3-5">
          <div class="pms-w-12 pms-h-12 rounded-3 pms-bg-linear-to-br pms-from-indigo-600 pms-to-indigo-700 text-white d-flex flex-column align-items-center justify-content-center font-monospace fw-bolder pms-text-base shadow-sm">
            <span class="pms-text-9px pms-opacity-85 pms-font-sans fw-bold lh-1">ROOM</span>
            <span class="lh-sm">${escapeHtml(roomNo)}</span>
          </div>
          <div>
            <div class="pms-text-base fw-bold pms-text-slate-900 d-flex align-items-center gap-2 flex-wrap">
              ${escapeHtml(category)}
              <span class="px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bolder text-uppercase ${statusBadgeClass}">${escapeHtml(statusBadgeText)}</span>
              ${topReservationBadgeHtml}
            </div>
            <div class="pms-text-xs pms-text-slate-500 fw-semibold mt-1 d-flex align-items-center pms-gap-1-5">
              <i class="fa-solid fa-layer-group pms-text-indigo-600"></i> ${escapeHtml(floorName)}
            </div>
          </div>
        </div>

        <!-- Highlighted Right Side Price & State Card -->
        <div class="d-flex flex-column align-items-end justify-content-center gap-1 bg-white pms-p-2-5 pms-px-4-5 rounded-3 border pms-border-slate-200 shadow-sm">
          <div class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">Base Tariff</div>
          <div class="font-monospace pms-text-xl pms-sm-text-2xl fw-bolder pms-text-indigo-600 lh-sm">
            ₹ ${rate.toLocaleString()} <span class="pms-text-xs fw-semibold pms-text-slate-400">/ night</span>
          </div>
          <div class="d-inline-flex align-items-center pms-gap-1-5 ${isBlocked ? 'pms-bg-rose-50 pms-text-rose-700 pms-border-rose-200' : (isOccupied ? 'pms-bg-blue-50 pms-text-blue-700 pms-border-blue-200' : 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200')} border pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-mt-0-5">
            <span class="pms-w-1-5 pms-h-1-5 rounded-pill ${isBlocked ? 'pms-bg-rose-500' : (isOccupied ? 'pms-bg-blue-500' : 'pms-bg-emerald-500')} d-inline-block"></span>
            ${escapeHtml(opDisplay)}
          </div>
        </div>
      </div>

      <!-- Uniform Specifications & Capacity 5-Grid (Including Meal Plan) -->
      <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-lg-grid-cols-5 pms-gap-2-5 pms-mb-3-5">
        <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-2-5 pms-px-3">
          <div class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider"><i class="fa-solid fa-bed pms-text-indigo-600 me-1"></i> Bedding</div>
          <div class="pms-text-xs fw-bold pms-text-slate-900 mt-1 text-truncate" title="${escapeHtml(bedding)}">${escapeHtml(bedding)}</div>
        </div>
        <div class="pms-bg-orange-50 border pms-border-orange-200 rounded-3 pms-p-2-5 pms-px-3">
          <div class="pms-text-10px fw-bold pms-text-orange-700 text-uppercase pms-tracking-wider"><i class="fa-solid fa-utensils pms-text-orange-600 me-1"></i> Meal Plan</div>
          <div class="pms-text-xs fw-bold pms-text-orange-900 mt-1" title="${escapeHtml(mealPlanDisplay)}">${mealPlanDisplayHtml}</div>
        </div>
        <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-2-5 pms-px-3">
          <div class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider"><i class="fa-solid fa-users pms-text-emerald-600 me-1"></i> Pax Capacity</div>
          <div class="pms-text-xs fw-bold pms-text-slate-900 mt-1">${maxAdults}A, ${maxChildren}C (${maxPax} Pax)</div>
        </div>
        <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-2-5 pms-px-3">
          <div class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider"><i class="fa-solid fa-broom pms-text-amber-500 me-1"></i> Housekeeping</div>
          <div class="pms-text-xs fw-bold ${isDirty ? 'pms-text-amber-600' : 'pms-text-emerald-600'} mt-1">${escapeHtml(hkDisplay)}</div>
        </div>
        <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-2-5 pms-px-3 pms-col-span-2 pms-sm-col-span-1">
          <div class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider"><i class="fa-solid fa-shield-halved pms-text-indigo-600 me-1"></i> Operational</div>
          <div class="pms-text-xs fw-bold ${isBlocked ? 'pms-text-rose-600' : 'pms-text-indigo-600'} mt-1">${escapeHtml(opDisplay)}</div>
        </div>
      </div>

      <!-- Residing Guest Info (if any) -->
      ${guestSectionHtml}

      <!-- Amenities Section -->
      <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-3 pms-sm-p-3-5">
        <div class="pms-text-11px fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-2 d-flex align-items-center pms-gap-1-5">
          <i class="fa-solid fa-wand-magic-sparkles pms-text-amber-500"></i> Room Amenities & Services
        </div>
        <div class="d-flex flex-wrap pms-gap-1-5">
          ${amenitiesHtml}
        </div>
      </div>
    `;

    // Action Buttons Footer
    if (isOccupied && guestsList.length > 0) {
      footerEl.style.display = 'flex';
      footerEl.innerHTML = `
        <button type="button" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3-5 py-2 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200 rounded-2 shadow-sm pms-transition-colors pms-cursor-pointer" onclick="closeModal('room-modal')">Close</button>
      `;
    } else {
      footerEl.style.display = 'flex';
      footerEl.innerHTML = `
        <button type="button" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3-5 py-2 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 pms-active-bg-emerald-800 rounded-2 shadow-sm pms-transition-colors pms-cursor-pointer" onclick="checkInFromRoomModal('${roomNo}')"><i class="fa-solid fa-key"></i> New Check-In</button>
        <button type="button" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3-5 py-2 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200 rounded-2 shadow-sm pms-transition-colors pms-cursor-pointer" onclick="closeModal('room-modal')">Close</button>
      `;
    }

    openModal('room-modal');
  }

  function buildOccupiedGuestBlockFieldsHtml(roomNo, guestIndex = 1) {
    const titles = window.pmsTitles || [];
    const nats = window.pmsNationalities || [];
    const idTypes = window.pmsIdCardTypes || [];

    const titlesOptions = titles.map(t => `<option value="${t.id}" ${t.name === 'Mr.' ? 'selected' : ''}>${escapeHtml(t.name)}</option>`).join('');
    const natsOptions = nats.map(n => `<option value="${n.id}" ${n.name.toLowerCase() === 'indian' ? 'selected' : ''}>${escapeHtml(n.name)}</option>`).join('');
    const idTypesOptions = idTypes.map(it => `<option value="${it.id}">${escapeHtml(it.name)}</option>`).join('');

    return `
      <div class="occupied-guest-block bg-white border pms-border-indigo-200 rounded-3 pms-p-3-5 d-flex flex-column pms-gap-3">
        <div class="d-flex justify-content-between align-items-center border-bottom pms-border-indigo-100 pb-2">
          <span class="occ-guest-block-title pms-text-11px fw-bolder pms-text-indigo-700 text-uppercase pms-tracking-wider d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-user-plus pms-text-indigo-600"></i> New Guest #${guestIndex}
          </span>
          ${guestIndex > 1 ? `<button type="button" onclick="this.closest('.occupied-guest-block').remove(); renumberOccupiedGuestBlocks();" class="pms-text-11px fw-bold pms-text-rose-600 pms-hover-text-rose-700 bg-transparent pms-border-none pms-cursor-pointer"><i class="fa-solid fa-trash"></i> Remove</button>` : ''}
        </div>

        <!-- Row 1: Title + Guest Name -->
        <div class="d-flex pms-gap-3">
          <div class="pms-w-28 flex-shrink-0">
            <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-500 text-uppercase pms-tracking-wider">Title</label>
            <select name="title_id" class="pms-input-field w-100 fw-semibold pms-text-xs pms-h-9">
              ${titlesOptions}
            </select>
          </div>
          <div class="pms-flex-1 pms-min-w-0">
            <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-500 text-uppercase pms-tracking-wider">Guest Name <span class="pms-text-rose-600">*</span></label>
            <input type="text" name="guest_name" class="pms-input-field w-100 pms-text-xs pms-h-9" placeholder="First and Last Name as per ID" required>
          </div>
        </div>

        <!-- Row 2: Address -->
        <div>
          <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-500 text-uppercase pms-tracking-wider">Guest Address</label>
          <input type="text" name="guest_address" class="pms-input-field w-100 pms-text-xs pms-h-9" placeholder="House No, Street, Landmark">
        </div>

        <!-- Row 3: Nationality + City -->
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
          <div>
            <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-500 text-uppercase pms-tracking-wider">Nationality</label>
            <select name="nationality_id" class="pms-input-field w-100 fw-semibold pms-text-xs pms-h-9">
              ${natsOptions}
            </select>
          </div>
          <div>
            <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-500 text-uppercase pms-tracking-wider">City</label>
            <input type="text" name="city" class="pms-input-field w-100 pms-text-xs pms-h-9" placeholder="e.g. Kolkata, Mumbai">
          </div>
        </div>

        <!-- Row 4: Mobile + Email -->
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
          <div>
            <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-500 text-uppercase pms-tracking-wider">Telephone / Mobile</label>
            <input type="text" name="mobile" class="pms-input-field w-100 font-monospace pms-text-xs pms-h-9" placeholder="+91 9876543210">
          </div>
          <div>
            <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-500 text-uppercase pms-tracking-wider">Email ID</label>
            <input type="email" name="email" class="pms-input-field w-100 pms-text-xs pms-h-9" placeholder="guest@email.com">
          </div>
        </div>

        <!-- Row 5: ID Card Type + Card Number -->
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
          <div>
            <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-500 text-uppercase pms-tracking-wider">Identity Card Type</label>
            <select name="id_card_type_id" class="pms-input-field w-100 fw-semibold pms-text-xs pms-h-9">
              <option value="">Select ID Type</option>
              ${idTypesOptions}
            </select>
          </div>
          <div>
            <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-500 text-uppercase pms-tracking-wider">Card Number</label>
            <input type="text" name="id_card_number" class="pms-input-field w-100 font-monospace pms-text-xs pms-h-9" placeholder="ID Card Number">
          </div>
        </div>

        <!-- Privilege Card Row -->
        <div class="d-flex flex-column gap-2 pms-p-2-5 pms-bg-emerald-50-50 border pms-border-emerald-200 rounded-2">
          <label class="d-flex align-items-center gap-2 fw-bold pms-text-xs pms-cursor-pointer pms-text-emerald-800">
            <input type="checkbox" name="has_privilege_card" value="1" class="pms-accent-emerald-600 pms-cursor-pointer" onchange="const inp = this.closest('div').querySelector('.priv-input-wrap'); if(inp) inp.style.display = this.checked ? 'block' : 'none';"> Make Privilege
          </label>
          <div class="priv-input-wrap d-none">
            <input type="text" name="privilege_card_no" class="pms-input-field w-100 pms-text-xs pms-h-9" placeholder="Privilege Card Number (Auto if blank)">
          </div>
        </div>
      </div>
    `;
  }

  function renderAddOccupiedGuestFormHtml(roomNo, roomId, bookingId, currentTariff = 0) {
    return `
      <div class="pms-bg-indigo-50-50 border border-2 pms-border-indigo-300 pms-border-dashed rounded-3 p-3 pms-sm-p-5 shadow-sm">
        <div class="d-flex justify-content-between align-items-center border-bottom pms-border-indigo-200 pms-pb-2-5 pms-mb-3-5">
          <h4 class="m-0 pms-text-xs fw-bolder pms-text-indigo-700 text-uppercase pms-tracking-wider d-flex align-items-center gap-2">
            <i class="fa-solid fa-user-plus pms-text-indigo-600"></i> Add Additional Guest(s) to Room ${escapeHtml(roomNo)}
          </h4>
          <span class="pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-indigo-100 pms-text-indigo-800 border pms-border-indigo-300">
            <i class="fa-solid fa-bed me-1"></i> Same Room (${escapeHtml(roomNo)})
          </span>
        </div>

        <form id="form-add-occupied-guest" onsubmit="submitAddOccupiedRoomGuest(event)" class="d-flex flex-column pms-gap-3 m-0">
          <input type="hidden" name="room_id" value="${escapeHtml(roomId)}">
          <input type="hidden" name="room_no" value="${escapeHtml(roomNo)}">
          <input type="hidden" name="booking_id" value="${escapeHtml(bookingId)}">

          <div id="occupied-guest-blocks-list" class="d-flex flex-column pms-gap-3">
            ${buildOccupiedGuestBlockFieldsHtml(roomNo, 1)}
          </div>

          <button type="button" onclick="addAnotherOccupiedGuestBlock()" class="w-100 pms-h-9 border pms-border-dashed pms-border-indigo-400 pms-text-indigo-700 bg-white pms-hover-bg-indigo-50 fw-bold pms-text-xs rounded-3 d-flex align-items-center justify-content-center pms-gap-1-5 pms-cursor-pointer pms-transition-all">
            <i class="fa-solid fa-user-plus"></i> Add Another Guest
          </button>

          <!-- Editable Room Tariff while Adding Guest -->
          <div class="bg-white border pms-border-emerald-200 rounded-3 pms-p-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
              <label for="add-guest-room-tariff-input" class="d-block pms-text-10-5px fw-bolder pms-text-emerald-800 text-uppercase pms-tracking-wider m-0">
                <i class="fa-solid fa-indian-rupee-sign pms-text-emerald-600 me-1"></i> Room Tariff (Per Night)
              </label>
              <div class="pms-text-10px pms-text-slate-500 fw-medium">Earlier day(s) keep old tariff; new rate applies from next day</div>
            </div>
            <div class="d-flex align-items-center pms-gap-1-5">
              <span class="font-monospace pms-text-sm fw-bolder pms-text-emerald-700">₹</span>
              <input type="number" id="add-guest-room-tariff-input" name="room_rate" min="0" step="any" value="${Number(currentTariff || 0)}" class="pms-w-32 pms-h-9 pms-px-2-5 text-end font-monospace pms-text-xs fw-bolder pms-text-emerald-800 border pms-border-emerald-300 rounded-2 pms-bg-emerald-50-40 pms-focus-outline-none pms-focus-border-emerald-600">
              <span class="pms-text-xs fw-semibold pms-text-slate-400">/ night</span>
            </div>
          </div>

          <!-- Actions -->
          <div class="d-flex align-items-center justify-content-end gap-2 pt-2 border-top pms-border-indigo-200 mt-1">
            <button type="button" class="pms-px-3-5 py-2 pms-text-xs fw-bold pms-text-slate-600 pms-hover-text-slate-800 bg-white pms-hover-bg-slate-100 border pms-border-slate-200 rounded-2 pms-cursor-pointer" onclick="toggleAddOccupiedGuestForm(false)">
              Cancel
            </button>
            <button type="submit" id="btn-submit-occupied-guest" class="d-inline-flex align-items-center pms-gap-1-5 px-3 py-2 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 pms-active-bg-emerald-800 rounded-2 shadow-sm pms-transition-colors pms-cursor-pointer">
              <i class="fa-solid fa-check"></i> Save &amp; Add Guest(s)
            </button>
          </div>
        </form>
      </div>
    `;
  }

  function renumberOccupiedGuestBlocks() {
    document.querySelectorAll('#occupied-guest-blocks-list .occupied-guest-block').forEach((blk, idx) => {
      const title = blk.querySelector('.occ-guest-block-title');
      if (title) title.innerHTML = `<i class="fa-solid fa-user-plus pms-text-indigo-600"></i> New Guest #${idx + 1}`;
    });
  }

  function addAnotherOccupiedGuestBlock() {
    const list = document.getElementById('occupied-guest-blocks-list');
    const form = document.getElementById('form-add-occupied-guest');
    if (!list || !form) return;
    const roomNo = form.querySelector('input[name="room_no"]')?.value || '';
    const nextIdx = list.querySelectorAll('.occupied-guest-block').length + 1;
    const wrapper = document.createElement('div');
    wrapper.innerHTML = buildOccupiedGuestBlockFieldsHtml(roomNo, nextIdx).trim();
    const blockEl = wrapper.firstElementChild;
    list.appendChild(blockEl);
    setTimeout(() => {
      blockEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      const nameInput = blockEl.querySelector('input[name="guest_name"]');
      if (nameInput) nameInput.focus();
    }, 50);
  }

  function toggleAddOccupiedGuestForm(show) {
    const container = document.getElementById('add-occupied-guest-form-container');
    const btn = document.getElementById('btn-show-add-occupied-guest');
    if (!container) return;

    if (show) {
      const alreadyOpen = !container.classList.contains('d-none');
      container.classList.remove('d-none');
      if (btn) btn.classList.add('d-none');
      if (alreadyOpen) {
        addAnotherOccupiedGuestBlock();
      } else {
        setTimeout(() => {
          container.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
          const nameInput = container.querySelector('input[name="guest_name"]');
          if (nameInput) nameInput.focus();
        }, 50);
      }
    } else {
      container.classList.add('d-none');
      if (btn) btn.classList.remove('d-none');
    }
  }

  function submitAddOccupiedRoomGuest(e) {
    e.preventDefault();
    const form = e.target;
    const submitBtn = document.getElementById('btn-submit-occupied-guest');
    const origHtml = submitBtn ? submitBtn.innerHTML : '';

    const blocks = form.querySelectorAll('.occupied-guest-block');
    const guests = [];
    blocks.forEach(blk => {
      const gName = blk.querySelector('input[name="guest_name"]')?.value?.trim();
      if (!gName) return;
      guests.push({
        title_id: blk.querySelector('select[name="title_id"]')?.value || null,
        guest_name: gName,
        guest_address: blk.querySelector('input[name="guest_address"]')?.value?.trim() || null,
        nationality_id: blk.querySelector('select[name="nationality_id"]')?.value || null,
        city: blk.querySelector('input[name="city"]')?.value?.trim() || null,
        mobile: blk.querySelector('input[name="mobile"]')?.value?.trim() || null,
        email: blk.querySelector('input[name="email"]')?.value?.trim() || null,
        id_card_type_id: blk.querySelector('select[name="id_card_type_id"]')?.value || null,
        id_card_number: blk.querySelector('input[name="id_card_number"]')?.value?.trim() || null,
        has_privilege_card: blk.querySelector('input[name="has_privilege_card"]')?.checked ? 1 : 0,
        privilege_card_no: blk.querySelector('input[name="privilege_card_no"]')?.value?.trim() || null,
      });
    });

    if (guests.length === 0) {
      if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
        PmsAlert.toast('Please enter guest name!', 'error');
      } else {
        alert('Please enter guest name!');
      }
      return;
    }

    const addGuestTariffRaw = form.querySelector('input[name="room_rate"]')?.value;
    const payload = {
      room_id: form.querySelector('input[name="room_id"]')?.value || null,
      room_no: form.querySelector('input[name="room_no"]')?.value || null,
      booking_id: form.querySelector('input[name="booking_id"]')?.value || null,
      room_rate: (addGuestTariffRaw !== undefined && addGuestTariffRaw !== '' && !isNaN(parseFloat(addGuestTariffRaw)))
        ? parseFloat(addGuestTariffRaw)
        : null,
      guests: guests,
    };

    if (submitBtn) {
      submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
      submitBtn.disabled = true;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const routeUrl = window.pmsAddGuestRoute || "{{ route('frontoffice.room.add-guest') }}";

    fetch(routeUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken || '',
      },
      body: JSON.stringify(payload),
    })
      .then(res => res.json())
      .then(data => {
        if (submitBtn) {
          submitBtn.innerHTML = origHtml;
          submitBtn.disabled = false;
        }

        if (data.success) {
          if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
            PmsAlert.toast(data.message || 'Guest added successfully!', 'success');
          } else {
            alert(data.message || 'Guest added successfully!');
          }
          closeModal('room-modal');
          setTimeout(() => {
            window.location.reload();
          }, 600);
        } else {
          const errMsg = data.message || 'Failed to add guest.';
          if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
            PmsAlert.toast(errMsg, 'error');
          } else {
            alert(errMsg);
          }
        }
      })
      .catch(err => {
        console.error('Error adding guest to occupied room:', err);
        if (submitBtn) {
          submitBtn.innerHTML = origHtml;
          submitBtn.disabled = false;
        }
        if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
          PmsAlert.toast('Failed to add guest. Please try again.', 'error');
        } else {
          alert('Failed to add guest. Please try again.');
        }
      });
  }

  window.toggleAddOccupiedGuestForm = toggleAddOccupiedGuestForm;
  window.submitAddOccupiedRoomGuest = submitAddOccupiedRoomGuest;

  // Aliases & Global Functions
  window.checkInFromRoomModal = checkInFromRoomModal;
  window.openReservationModal = openReservationModal;
  window.openRoomDetails = openRoomDetailsModal;
  window.openRoomStatusPopover = openRoomStatusPopover;
  window.closeRoomStatusPopover = closeRoomStatusPopover;
  window.onRspSelectChanged = onRspSelectChanged;
  window.rspQuickSet = rspQuickSet;

  // Direct Room Popover Actions
  window.handlePopoverCheckout = handlePopoverCheckout;
  window.handlePopoverPOS = handlePopoverPOS;
  window.handlePopoverSettle = handlePopoverSettle;
  window.handlePopoverRoomService = handlePopoverRoomService;
  window.handlePopoverQuickBalance = handlePopoverQuickBalance;
  window.handlePopoverSharePdf = handlePopoverSharePdf;
  window.handlePopoverViewDetails = handlePopoverViewDetails;
  window.handlePopoverExtendStay = handlePopoverExtendStay;
  window.handlePopoverNewCheckin = handlePopoverNewCheckin;

  function openRoomStatusPopover(event, triggerEl) {
    if (event) {
      event.stopPropagation();
      event.preventDefault();
    }

    const card = triggerEl ? triggerEl.closest('.rack-card') : null;
    if (!card) return;

    const popover = document.getElementById('room-card-status-popover');
    if (!popover) return;

    const roomNo = card.getAttribute('data-room') || '';

    // If popover is already open for this exact room, clicking the badge toggles it closed!
    if (popover.dataset.roomNo === roomNo && popover.style.display !== 'none' && !popover.classList.contains('d-none')) {
      closeRoomStatusPopover();
      return;
    }

    // Remove active state from other cards
    document.querySelectorAll('.rack-card.is-popover-active').forEach(c => c.classList.remove('is-popover-active'));
    card.classList.add('is-popover-active');

    let roomData = null;
    try {
      const jsonStr = card.getAttribute('data-room-json');
      if (jsonStr) roomData = JSON.parse(jsonStr);
    } catch (e) {}

    window.currentActiveRoomData = roomData;

    const roomId = card.getAttribute('data-room-id') || '';
    const roomType = card.querySelector('.rack-room-type')?.textContent?.trim() || card.getAttribute('data-type') || '';
    const curHkId = card.getAttribute('data-housekeeping-id') || '';
    const curHkName = card.getAttribute('data-housekeeping') || '';
    const curOpId = card.getAttribute('data-operational-id') || '';
    const curOpName = card.getAttribute('data-operational') || '';

    const isOccupied = (card.getAttribute('data-status') === 'occupied') || (roomData && roomData.status === 'occupied');
    const guestObj = roomData ? roomData.guest : null;
    const bookingId = (guestObj && guestObj.id) || (roomData && roomData.booking_id) || '';
    const guestId = (guestObj && guestObj.guest_id) || '';
    const guestName = (guestObj && guestObj.name) || card.getAttribute('data-guest') || '';
    const balance = parseFloat((guestObj && guestObj.balance) || 0);

    popover.dataset.roomNo = roomNo;
    popover.dataset.roomId = roomId;
    popover.dataset.bookingId = bookingId;
    popover.dataset.guestId = guestId;
    popover.dataset.guestName = guestName;
    popover.dataset.balance = balance;

    const numEl = document.getElementById('rsp-room-num');
    const typeEl = document.getElementById('rsp-room-type');
    const badgeEl = document.getElementById('rsp-status-badge');
    const occInfoEl = document.getElementById('rsp-occupied-info');
    const occActionsEl = document.getElementById('rsp-occupied-actions');
    const vacActionsEl = document.getElementById('rsp-vacant-actions');

    if (numEl) numEl.textContent = roomNo;
    if (typeEl) typeEl.textContent = roomType;

    if (isOccupied) {
      if (badgeEl) {
        badgeEl.textContent = 'Occupied';
        badgeEl.className = 'pms-text-9px fw-bolder text-uppercase px-2 pms-py-0-5 rounded-pill pms-bg-rose-500 text-white';
      }
      if (occInfoEl) {
        occInfoEl.classList.remove('d-none');
        const gNameEl = document.getElementById('rsp-guest-name');
        const nightsEl = document.getElementById('rsp-nights-badge');
        const stayEl = document.getElementById('rsp-stay-dates');
        const balEl = document.getElementById('rsp-balance-badge');
        if (gNameEl) gNameEl.textContent = guestName || 'In-House Guest';
        if (nightsEl) nightsEl.textContent = `${guestObj?.nights || 1} Night(s)`;
        if (stayEl) stayEl.textContent = `In: ${guestObj?.checkin_date || 'Today'}`;
        if (balEl) balEl.textContent = `Due: ₹ ${balance.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
      }
      if (occActionsEl) occActionsEl.classList.remove('d-none');
      if (vacActionsEl) vacActionsEl.classList.add('d-none');
    } else {
      const statusText = card.getAttribute('data-status') || 'Vacant';
      if (badgeEl) {
        badgeEl.textContent = statusText.toUpperCase();
        badgeEl.className = 'pms-text-9px fw-bolder text-uppercase px-2 pms-py-0-5 rounded-pill pms-bg-emerald-500 text-white';
      }
      if (occInfoEl) occInfoEl.classList.add('d-none');
      if (occActionsEl) occActionsEl.classList.add('d-none');
      if (vacActionsEl) vacActionsEl.classList.remove('d-none');
    }

    // Populate Housekeeping Dropdown (Front Office dashboard assigns cleaning tasks to HK team)
    const hkSel = document.getElementById('rsp-hk-select');
    if (hkSel) {
      const allHk = window.allHousekeepingStates || [];
      let hkHtml = '<option value="">Select Housekeeping Status</option>';
      allHk.forEach(hk => {
        const isSel = (String(hk.id) === String(curHkId)) || (hk.name && hk.name.toLowerCase() === curHkName.toLowerCase());
        hkHtml += `<option value="${hk.id}" ${isSel ? 'selected' : ''}>${escapeHtml(hk.name)}</option>`;
      });
      hkSel.innerHTML = hkHtml;
    }

    // Populate Operational Dropdown
    const opSel = document.getElementById('rsp-op-select');
    if (opSel) {
      const opList = window.allOperationalStatuses || [];
      let opHtml = '<option value="">Select Operational Status</option>';
      opList.forEach(op => {
        const isSel = (String(op.id) === String(curOpId)) || (op.name && op.name.toLowerCase() === curOpName.toLowerCase());
        opHtml += `<option value="${op.id}" ${isSel ? 'selected' : ''}>${escapeHtml(op.name)}</option>`;
      });
      opSel.innerHTML = opHtml;
    }

    // Show Popover & Position it relative to the clicked badge trigger
    popover.classList.remove('d-none');
    popover.classList.add('d-flex');
    popover.style.display = 'flex';
    popover.style.flexDirection = 'column';
    popover.style.visibility = 'hidden';
    popover.style.position = 'fixed';
    popover.style.zIndex = '999999';

    const triggerRect = triggerEl.getBoundingClientRect();
    const cardRect = card.getBoundingClientRect();
    const popWidth = Math.min(336, window.innerWidth - 24);

    // Horizontal positioning: centered on trigger, clamped to screen margins
    let left = triggerRect.left + (triggerRect.width / 2) - (popWidth / 2);
    if (left + popWidth > window.innerWidth - 12) {
      left = window.innerWidth - popWidth - 12;
    }
    if (left < 12) left = 12;

    // Reset maxHeight first to accurately measure natural content height
    popover.style.maxHeight = 'none';
    const naturalHeight = popover.scrollHeight || popover.offsetHeight || 420;

    const spaceBelow = window.innerHeight - triggerRect.bottom - 12;
    const spaceAbove = triggerRect.top - 12;

    let top = 12;
    let maxH = window.innerHeight - 24;

    if (naturalHeight <= spaceBelow) {
      // 1. Fits comfortably below the badge
      top = triggerRect.bottom + 6;
      maxH = spaceBelow;
    } else if (naturalHeight <= spaceAbove) {
      // 2. Fits comfortably above the badge
      top = triggerRect.top - naturalHeight - 6;
      maxH = spaceAbove;
    } else if (spaceBelow >= spaceAbove && spaceBelow >= 220) {
      // 3. More space below: open below with max-height constrained so it fits screen
      top = triggerRect.bottom + 6;
      maxH = spaceBelow;
    } else if (spaceAbove > spaceBelow && spaceAbove >= 220) {
      // 4. More space above: open above with max-height constrained
      maxH = spaceAbove;
      top = triggerRect.top - maxH - 6;
    } else {
      // 5. Very compact screen: place from top margin and allow full inner scroll
      top = Math.max(12, Math.min(triggerRect.bottom + 6, window.innerHeight - 280));
      maxH = window.innerHeight - top - 12;
    }

    // Absolute bounds enforcement: never clip top or bottom
    top = Math.max(12, top);
    maxH = Math.max(180, Math.min(maxH, window.innerHeight - top - 12));

    popover.style.width = `${Math.round(popWidth)}px`;
    popover.style.left = `${Math.round(left)}px`;
    popover.style.top = `${Math.round(top)}px`;
    popover.style.maxHeight = `${Math.round(maxH)}px`;
    popover.style.visibility = 'visible';
  }

  function closeRoomStatusPopover(event) {
    if (event) {
      event.stopPropagation();
      event.preventDefault();
    }
    const popover = document.getElementById('room-card-status-popover');
    if (popover) {
      popover.classList.add('d-none');
      popover.classList.remove('d-flex');
      popover.style.display = 'none';
      popover.style.visibility = 'hidden';
      popover.dataset.roomNo = '';
      popover.dataset.roomId = '';
      popover.dataset.bookingId = '';
      popover.dataset.guestName = '';
      popover.dataset.balance = '';
    }
    const spinner = document.getElementById('rsp-spinner');
    if (spinner) spinner.style.display = 'none';
    document.querySelectorAll('.rack-card.is-popover-active').forEach(c => c.classList.remove('is-popover-active'));
  }

  // Action 1: Check-Out Room
  function handlePopoverCheckout(event) {
    if (event) event.stopPropagation();
    const popover = document.getElementById('room-card-status-popover');
    if (!popover) return;
    const roomNo = popover.dataset.roomNo || '';
    const bookingId = popover.dataset.bookingId || '';
    closeRoomStatusPopover();
    window.location.href = `{{ url('front-office/checkout') }}?search=R${encodeURIComponent(roomNo)}&all_dates=1&booking_id=${encodeURIComponent(bookingId)}&room=${encodeURIComponent(roomNo)}&action=checkout`;
  }

  // Action 2: Direct POS
  function handlePopoverPOS(event) {
    if (event) event.stopPropagation();
    const popover = document.getElementById('room-card-status-popover');
    const roomNo = popover?.dataset.roomNo || '';
    const roomId = popover?.dataset.roomId || '';
    closeRoomStatusPopover();
    window.location.href = `{{ url('pos') }}?room_id=${encodeURIComponent(roomId)}&room=${encodeURIComponent(roomNo)}`;
  }

  // Action 3: Direct Settlement
  function handlePopoverSettle(event) {
    if (event) event.stopPropagation();
    const popover = document.getElementById('room-card-status-popover');
    const roomNo = popover?.dataset.roomNo || '';
    const bookingId = popover?.dataset.bookingId || '';
    closeRoomStatusPopover();
    window.location.href = `{{ url('front-office/checkout') }}?search=R${encodeURIComponent(roomNo)}&all_dates=1&booking_id=${encodeURIComponent(bookingId)}&room=${encodeURIComponent(roomNo)}&action=settle`;
  }

  // Action 4: Room Service / Extra Services
  function handlePopoverRoomService(event) {
    if (event) event.stopPropagation();
    const popover = document.getElementById('room-card-status-popover');
    const roomNo = popover?.dataset.roomNo || '';
    const roomId = popover?.dataset.roomId || '';
    closeRoomStatusPopover();
    window.location.href = `{{ url('front-office/services') }}?room_id=${encodeURIComponent(roomId)}&room=${encodeURIComponent(roomNo)}&action=new-order`;
  }

  // Action 5: Quick Balance Breakdown
  async function handlePopoverQuickBalance(event) {
    if (event) event.stopPropagation();
    const popover = document.getElementById('room-card-status-popover');
    const bookingId = popover?.dataset.bookingId;
    const roomNo = popover?.dataset.roomNo || '';
    const guestName = popover?.dataset.guestName || 'Guest';

    if (!bookingId) {
      if (typeof PmsAlert !== 'undefined') PmsAlert.toast('Booking ID not found for this room.', 'warning');
      return;
    }

    closeRoomStatusPopover();
    if (typeof PmsAlert !== 'undefined') PmsAlert.toast('Fetching quick balance...', 'info');

    try {
      const res = await fetch(`{{ url('front-office/folio') }}/${bookingId}/details`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      if (!data.success || !data.folio) throw new Error(data.error || 'Failed to fetch folio details');

      const f = data.folio;
      const formatINR = num => '₹ ' + Number(num || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      const balance = Number(f.balance || 0);
      const roomPayable = Number(f.room_payable_amount !== undefined ? f.room_payable_amount : (f.payable_amount || 0));
      const foodCharges = Number(f.total_room_service_charges || 0);
      const advancePaid = Number(f.advance_amount || 0);
      const netPayable = Number(f.effective_payable !== undefined ? f.effective_payable : (roomPayable + foodCharges));

      Swal.fire({
        title: `Room ${roomNo} - Quick Balance`,
        html: `
          <div class="text-start pms-text-xs pms-text-slate-700 pms-space-y-2-5 p-1">
            <div class="d-flex align-items-center justify-content-between pb-2 border-bottom pms-border-slate-200">
              <span class="fw-bold pms-text-slate-800">${escapeHtml(f.primary_guest?.name || guestName)}</span>
              <span class="pms-text-10px font-monospace pms-text-slate-500">Ref: ${escapeHtml(f.folio_number || f.reserve_id)}</span>
            </div>
            <div class="bs-grid pms-grid-cols-2 gap-2 pms-text-xs">
              <div class="p-2 pms-bg-slate-50 rounded-2 border pms-border-slate-100">
                <span class="pms-text-10px pms-text-slate-400 text-uppercase fw-bold d-block">Room Tariff</span>
                <span class="fw-bold font-monospace pms-text-slate-800">${formatINR(f.room_total_amount || f.total_amount)}</span>
              </div>
              <div class="p-2 pms-bg-slate-50 rounded-2 border pms-border-slate-100">
                <span class="pms-text-10px pms-text-slate-400 text-uppercase fw-bold d-block">Food & Dining POS</span>
                <span class="fw-bold font-monospace pms-text-slate-800">${formatINR(foodCharges)}</span>
              </div>
              <div class="p-2 pms-bg-slate-50 rounded-2 border pms-border-slate-100">
                <span class="pms-text-10px pms-text-slate-400 text-uppercase fw-bold d-block">Advance Paid</span>
                <span class="fw-bold font-monospace pms-text-emerald-600">- ${formatINR(advancePaid)}</span>
              </div>
              <div class="p-2 pms-bg-slate-50 rounded-2 border pms-border-slate-100">
                <span class="pms-text-10px pms-text-slate-400 text-uppercase fw-bold d-block">Net Payable</span>
                <span class="fw-bold font-monospace pms-text-indigo-700">${formatINR(netPayable)}</span>
              </div>
            </div>
            <div class="pms-p-3 ${balance > 0.01 ? 'pms-bg-rose-50 border pms-border-rose-200' : 'pms-bg-emerald-50 border pms-border-emerald-200'} rounded-3 d-flex align-items-center justify-content-between">
              <span class="fw-bold ${balance > 0.01 ? 'pms-text-rose-900' : 'pms-text-emerald-900'}">Outstanding Balance Due:</span>
              <span class="pms-text-base fw-bolder font-monospace ${balance > 0.01 ? 'pms-text-rose-600' : 'pms-text-emerald-600'}">${formatINR(balance)}</span>
            </div>
          </div>
        `,
        icon: balance > 0.01 ? 'info' : 'success',
        showCancelButton: true,
        showDenyButton: true,
        confirmButtonColor: '#4f46e5',
        denyButtonColor: '#059669',
        cancelButtonColor: '#64748b',
        confirmButtonText: '<i class="fa-solid fa-file-invoice-dollar me-1"></i> Settle Folio',
        denyButtonText: '<i class="fa-solid fa-share-nodes me-1"></i> Share',
        cancelButtonText: 'Close'
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.href = `{{ url('front-office/checkout') }}?search=R${roomNo}`;
        } else if (result.isDenied) {
          window.currentModalRoomGuest = { id: bookingId };
          handleShareOccupiedRoomDetails();
        }
      });
    } catch (err) {
      Swal.fire({ icon: 'error', title: 'Error', text: err.message });
    }
  }

  // Action 6: Folio PDF & Share
  function handlePopoverSharePdf(event) {
    if (event) event.stopPropagation();
    const popover = document.getElementById('room-card-status-popover');
    const bookingId = popover?.dataset.bookingId;
    closeRoomStatusPopover();
    if (bookingId) {
      window.currentModalRoomGuest = { id: bookingId };
    }
    handleShareOccupiedRoomDetails();
  }

  // Action 7: Direct Guest Edit Page
  function handlePopoverViewDetails(event) {
    if (event) event.stopPropagation();
    const popover = document.getElementById('room-card-status-popover');
    const roomNo = popover?.dataset.roomNo;
    const guestId = popover?.dataset.guestId;
    closeRoomStatusPopover();
    if (guestId) {
      window.location.href = `{{ url('front-office/guest') }}/${guestId}/edit?back=${encodeURIComponent(window.location.href)}`;
      return;
    }
    const card = document.querySelector(`.rack-card[data-room="${roomNo}"]`);
    if (card) {
      openRoomDetailsModal(card);
    }
  }

  // Action 8: Extend Stay / Departure Date
  function handlePopoverExtendStay(event) {
    if (event) event.stopPropagation();
    const popover = document.getElementById('room-card-status-popover');
    const roomNo = popover?.dataset.roomNo || '';
    const bookingId = popover?.dataset.bookingId || '';
    closeRoomStatusPopover();
    window.location.href = `{{ url('front-office/checkout') }}?search=R${encodeURIComponent(roomNo)}&all_dates=1&booking_id=${encodeURIComponent(bookingId)}&room=${encodeURIComponent(roomNo)}&action=extend`;
  }

  // Action 9: New Check-In This Room
  function handlePopoverNewCheckin(event) {
    if (event) event.stopPropagation();
    const popover = document.getElementById('room-card-status-popover');
    const roomNo = popover?.dataset.roomNo;
    closeRoomStatusPopover();
    openReservationModal(roomNo);
  }

  function onRspSelectChanged(type) {
    const popover = document.getElementById('room-card-status-popover');
    if (!popover) return;
    const roomNo = popover.dataset.roomNo;
    const roomId = popover.dataset.roomId;
    if (!roomNo) return;

    let hkId = document.getElementById('rsp-hk-select')?.value || null;
    let opId = document.getElementById('rsp-op-select')?.value || null;

    // If changing to a clean HK status, and operational was blocked/maintenance, auto-switch operational to Active
    if (type === 'hk' && hkId) {
      const selectedHk = (window.allHousekeepingStates || []).find(h => String(h.id) === String(hkId));
      if (selectedHk && /clean|sanit|ready|inspect/i.test(selectedHk.name)) {
        const curOp = (window.allOperationalStatuses || []).find(o => String(o.id) === String(opId));
        if (curOp && /block|blok|maintenance|order|inactive/i.test(curOp.name)) {
          const activeOp = (window.allOperationalStatuses || []).find(o => /^active/i.test(o.name)) || (window.allOperationalStatuses || []).find(o => !/block|blok|maintenance|order|inactive/i.test(o.name));
          if (activeOp) {
            opId = activeOp.id;
            const opSel = document.getElementById('rsp-op-select');
            if (opSel) opSel.value = activeOp.id;
          }
        }
      }
    }

    updateRoomStatusAjax(roomNo, roomId, hkId, opId, true);
  }

  function rspQuickSet(action, event) {
    if (event) {
      event.stopPropagation();
      event.preventDefault();
    }
    const popover = document.getElementById('room-card-status-popover');
    if (!popover) return;
    const roomNo = popover.dataset.roomNo;
    const roomId = popover.dataset.roomId;
    if (!roomNo) return;

    const hkList = window.allHousekeepingStates || [];
    const opList = window.allOperationalStatuses || [];

    let targetHkId = null;
    let targetOpId = null;

    if (action === 'clean') {
      // Find Cleaned / Clean
      const cleanHk = hkList.find(h => /cleaned|clean|inspected/i.test(h.name)) || hkList.find(h => !/dirty/i.test(h.name));
      const activeOp = opList.find(o => /^active/i.test(o.name)) || opList.find(o => /active/i.test(o.name)) || opList.find(o => !/block|blok|maintenance|order|inactive/i.test(o.name));
      if (cleanHk) targetHkId = cleanHk.id;
      if (activeOp) targetOpId = activeOp.id;
    } else if (action === 'dirty') {
      const dirtyHk = hkList.find(h => /dirty/i.test(h.name));
      if (dirtyHk) targetHkId = dirtyHk.id;
      // If room was currently blocked, unblock it by resetting operational status to active
      const curCard = document.querySelector(`.rack-card[data-room="${roomNo}"]`);
      if (curCard && curCard.getAttribute('data-status') === 'blocked') {
        const activeOp = opList.find(o => /^active/i.test(o.name)) || opList.find(o => /active/i.test(o.name)) || opList.find(o => !/block|blok|maintenance|order|inactive/i.test(o.name));
        if (activeOp) targetOpId = activeOp.id;
      }
    } else if (action === 'maintenance') {
      const maintOp = opList.find(o => /maintenance/i.test(o.name));
      if (maintOp) targetOpId = maintOp.id;
    } else if (action === 'blocked') {
      const blockOp = opList.find(o => /blocked|blok|order/i.test(o.name)) || opList.find(o => /inactive/i.test(o.name));
      if (blockOp) targetOpId = blockOp.id;
    }

    if (targetHkId) {
      const hkSel = document.getElementById('rsp-hk-select');
      if (hkSel) {
        if (!hkSel.querySelector(`option[value="${targetHkId}"]`)) {
          const opt = document.createElement('option');
          opt.value = targetHkId;
          const matched = (window.allHousekeepingStates || []).find(h => String(h.id) === String(targetHkId));
          opt.textContent = (matched ? matched.name : 'Cleaned') + ' (Completed)';
          hkSel.appendChild(opt);
        }
        hkSel.value = targetHkId;
      }
    }
    if (targetOpId) {
      const opSel = document.getElementById('rsp-op-select');
      if (opSel) opSel.value = targetOpId;
    }

    updateRoomStatusAjax(roomNo, roomId, targetHkId, targetOpId, true);
  }

  function updateRoomStatusAjax(roomNo, roomId, hkId, opId, isFromPopover) {
    const popSpinner = document.getElementById('rsp-spinner');
    if (isFromPopover && popSpinner) {
      popSpinner.style.display = 'inline-flex';
    }

    fetch("{{ route('frontoffice.room.update-status') }}", {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': '{{ csrf_token() }}',
        'Accept': 'application/json',
      },
      body: JSON.stringify({
        room_no: roomNo,
        room_id: roomId || null,
        housekeeping_status_id: hkId || null,
        operational_status_id: opId || null,
      })
    })
    .then(res => res.json())
    .then(data => {
      if (popSpinner) popSpinner.style.display = 'none';

      if (data.success && data.room) {
        const rData = data.room;

        // Update live rack cards on dashboard / reserve page
        const cards = document.querySelectorAll(`.rack-card[data-room="${roomNo}"]`);
        cards.forEach(card => {
          let cardClass = 'c-available';
          if (rData.status === 'occupied') cardClass = 'c-occupied';
          else if (rData.status === 'dirty') cardClass = 'c-dirty';
          else if (rData.status === 'blocked') cardClass = 'c-blocked';
          else cardClass = 'c-cleaned';

          card.className = `rack-card ${cardClass}`;
          card.setAttribute('data-status', rData.status);
          card.setAttribute('data-cleaning', rData.cleaning);
          card.setAttribute('data-operational', rData.operational_status || '');
          card.setAttribute('data-operational-id', rData.operational_status_id || '');
          card.setAttribute('data-housekeeping', rData.housekeeping_status || '');
          card.setAttribute('data-housekeeping-id', rData.housekeeping_status_id || '');

          const badge = card.querySelector('.rack-badge');
          if (badge) {
            const label = badge.querySelector('.rack-badge-label');
            const displayText = rData.cleaning || rData.status;
            if (label) {
              label.textContent = displayText;
            } else {
              badge.innerHTML = `<span class="rack-badge-label">${escapeHtml(displayText)}</span> <i class="fa-solid fa-chevron-down rack-badge-arrow"></i>`;
            }
          }

          // Update data-room-json attribute
          try {
            const curJson = JSON.parse(card.getAttribute('data-room-json') || '{}');
            curJson.status = rData.status;
            curJson.cleaning = rData.cleaning;
            curJson.operational_status = rData.operational_status;
            curJson.operational_status_id = rData.operational_status_id;
            curJson.housekeeping_status = rData.housekeeping_status;
            curJson.housekeeping_status_id = rData.housekeeping_status_id;
            card.setAttribute('data-room-json', JSON.stringify(curJson));
          } catch(e) {}
        });

        // Update in global memory window.allPmsRooms
        if (window.allPmsRooms) {
          const m = window.allPmsRooms.find(r => String(r.room) === String(roomNo) || String(r.id) === String(roomId));
          if (m) {
            m.status = rData.status;
            m.cleaning = rData.cleaning;
            m.operational_status = rData.operational_status;
            m.operational_status_id = rData.operational_status_id;
            m.housekeeping_status = rData.housekeeping_status;
            m.housekeeping_status_id = rData.housekeeping_status_id;
          }
        }

        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(data.message || `Room #${roomNo} status updated!`, 'success');
        } else {
          alert(data.message || `Room #${roomNo} status updated!`);
        }

        if (isFromPopover) {
          closeRoomStatusPopover();
        }

        // Must reload page on status change as required
        setTimeout(() => {
          window.location.reload();
        }, 500);
      } else {
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(data.message || 'Error updating status', 'error');
        } else {
          alert(data.message || 'Error updating status');
        }
      }
    })
    .catch(err => {
      if (popSpinner) popSpinner.style.display = 'none';
      console.error('Status update error:', err);
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast('Network error updating room status', 'error');
      }
    });
  }

  // Global listeners for status popover
  document.addEventListener('click', function(e) {
    const pop = document.getElementById('room-card-status-popover');
    if (pop && pop.style.display !== 'none') {
      if (!pop.contains(e.target) && !e.target.closest('.rack-badge') && !e.target.closest('.rack-status-quick-btn')) {
        closeRoomStatusPopover();
      }
    }
  });

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      closeRoomStatusPopover();
    }
  });

  window.addEventListener('scroll', function() {
    const pop = document.getElementById('room-card-status-popover');
    if (pop && pop.style.display !== 'none' && !pop.classList.contains('d-none')) {
      closeRoomStatusPopover();
    }
  }, { passive: true });

  function checkoutGuest(roomNo, guestName) {
    const performCheckout = () => {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast(`Room ${roomNo} checked out successfully. Marked as Dirty.`, 'success');
      } else {
        alert(`Room ${roomNo} checked out successfully. Marked as Dirty.`);
      }
      closeModal('room-modal');
      const card = document.querySelector(`.rack-card[data-room="${roomNo}"]`);
      if (card) {
        card.className = 'rack-card c-dirty';
        card.setAttribute('data-status', 'dirty');
        const mid = card.querySelector('.rack-card-mid');
        if (mid) mid.innerHTML = '';
        const badge = card.querySelector('.rack-badge');
        if (badge) {
          const label = badge.querySelector('.rack-badge-label');
          if (label) {
            label.textContent = 'Dirty';
          } else {
            badge.innerHTML = `<span class="rack-badge-label">Dirty</span> <i class="fa-solid fa-chevron-down rack-badge-arrow"></i>`;
          }
        }
      }
      setTimeout(() => window.location.reload(), 500);
    };

    if (typeof Swal !== 'undefined') {
      Swal.fire({
        title: 'Confirm Room Check-Out',
        html: `
          <div class="pms-text-xs pms-text-slate-600 lh-lg text-start p-1">
            <p class="m-0 pms-mb-2-5">Are you sure you want to check out this guest?</p>
            <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-2-5 pms-px-3-5 mb-2">
              <div class="d-flex justify-content-between mb-1">
                <span class="pms-text-slate-500 pms-text-11px fw-bold">Guest:</span>
                <strong class="pms-text-slate-900 pms-text-xs">${escapeHtml(guestName)}</strong>
              </div>
              <div class="d-flex justify-content-between">
                <span class="pms-text-slate-500 pms-text-11px fw-bold">Room:</span>
                <span class="fw-bold pms-text-indigo-600 pms-text-xs">Room ${escapeHtml(roomNo)}</span>
              </div>
            </div>
            <p class="m-0 pms-text-11px pms-text-slate-400"><i class="fa-solid fa-broom pms-text-amber-500 me-1"></i> Room will be marked as Dirty and scheduled for housekeeping.</p>
          </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#4f46e5',
        cancelButtonColor: '#94a3b8',
        confirmButtonText: '<i class="fa-solid fa-right-from-bracket pms-mr-1-5"></i> Yes, Check Out',
        cancelButtonText: 'Cancel',
        reverseButtons: true,
        heightAuto: false,
        scrollbarPadding: false
      }).then(res => {
        if (res.isConfirmed) performCheckout();
      });
    } else if (confirm(`Check out ${guestName} from Room ${roomNo}?`)) {
      performCheckout();
    }
  }

  function printInvoice(roomNo, guestName, folio, balance) {
    const printArea = document.getElementById('print-area');
    if (!printArea) return;
    const g = window.currentModalRoomGuest || {};
    const grossVal = Number(g.total_amount || (Number(balance) + Number(g.advance || 0)));
    const discVal = Number(g.discount_amount || 0);
    const discPct = Number(g.discount_percentage || 0);
    const gstType = g.gst_type || 'exclusive';
    const gstVal = Number(g.gst_amount || 0);
    const gstPct = Number(g.gst_percentage || 0);
    const payableVal = Number(g.payable_amount || (grossVal - discVal + (gstType === 'inclusive' ? 0 : gstVal)));
    const advVal = Number(g.advance || 0);
    const balVal = Number(balance !== undefined ? balance : (g.balance || 0));
    const formatINR = num => '₹ ' + Number(num || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    printArea.innerHTML = `
      <div class="pms-p-10 pms-font-sans pms-text-slate-800">
        <div class="pms-border-b-2 pms-border-indigo-600 pb-3 mb-4 d-flex justify-content-between">
          <div>
            <h1 class="pms-text-indigo-600 m-0 pms-text-2xl fw-bolder pms-tracking-wide">HOTEL SAGAR SONNET</h1>
            <p class="pms-mt-1-5 pms-text-xs pms-text-slate-500">Luxury Sea Beach Resort & Suites | Phone: +91 98765 43210</p>
          </div>
          <div class="text-end">
            <h2 class="m-0 pms-text-base pms-text-slate-800 fw-bold">TAX INVOICE / FOLIO</h2>
            <p class="mt-1 pms-text-xs"><strong>Folio:</strong> ${escapeHtml(folio)}</p>
            <p class="pms-mt-0-5 pms-text-xs"><strong>Date:</strong> ${new Date().toLocaleDateString()}</p>
          </div>
        </div>
        <div class="mb-4 pms-bg-slate-50 pms-p-3-5 border pms-border-slate-200 rounded-2 pms-text-xs">
          <p class="mb-1"><strong>Guest Name:</strong> ${escapeHtml(guestName)}</p>
          <p class="mb-1"><strong>Room:</strong> ${escapeHtml(roomNo)}</p>
          <p class="m-0"><strong>GSTIN:</strong> 19AAGCS7712K1Z9</p>
        </div>
        <table class="w-100 pms-border-collapse mb-4 pms-text-xs">
          <thead>
            <tr class="pms-bg-indigo-600 text-white">
              <th class="pms-p-2-5 pms-px-3 text-start">Item / Description</th>
              <th class="pms-p-2-5 pms-px-3 text-end">Amount</th>
            </tr>
          </thead>
          <tbody>
            <tr class="border-bottom pms-border-slate-200">
              <td class="pms-p-2-5 pms-px-3">Room Stay Charges</td>
              <td class="pms-p-2-5 pms-px-3 text-end font-monospace fw-bold">${formatINR(grossVal)}</td>
            </tr>
            ${discVal > 0 ? `
            <tr class="border-bottom pms-border-slate-200 pms-text-emerald-600">
              <td class="pms-p-2-5 pms-px-3">Less: Discount (${discPct}%)</td>
              <td class="pms-p-2-5 pms-px-3 text-end font-monospace fw-bold">- ${formatINR(discVal)}</td>
            </tr>` : ''}
            ${gstVal > 0 ? `
            <tr class="border-bottom pms-border-slate-200 pms-text-indigo-600">
              <td class="pms-p-2-5 pms-px-3">GST / Tax (${gstPct}% ${gstType === 'inclusive' ? 'Incl.' : 'Added'})</td>
              <td class="pms-p-2-5 pms-px-3 text-end font-monospace fw-bold">${gstType === 'inclusive' ? 'Incl. ' : '+ '}${formatINR(gstVal)}</td>
            </tr>` : ''}
            <tr class="border-bottom pms-border-slate-200 fw-bold pms-bg-slate-50">
              <td class="pms-p-2-5 pms-px-3">Net Payable Amount</td>
              <td class="pms-p-2-5 pms-px-3 text-end font-monospace fw-bold">${formatINR(payableVal)}</td>
            </tr>
            <tr class="border-bottom pms-border-slate-200 pms-text-emerald-600">
              <td class="pms-p-2-5 pms-px-3">Less: Advance Deposit Paid</td>
              <td class="pms-p-2-5 pms-px-3 text-end font-monospace fw-bold">- ${formatINR(advVal)}</td>
            </tr>
          </tbody>
          <tfoot>
            <tr class="pms-text-sm fw-bold pms-bg-slate-100">
              <td class="pms-p-2-5 pms-px-3">Net Balance Payable:</td>
              <td class="pms-p-2-5 pms-px-3 text-end ${balVal > 0 ? 'pms-text-rose-600' : 'pms-text-emerald-600'} font-monospace">${formatINR(balVal)}</td>
            </tr>
          </tfoot>
        </table>
        <div class="pms-mt-10 d-flex justify-content-between pms-text-xs pms-text-slate-600">
          <div>Guest Signature: __________________</div>
          <div>Cashier Signature: __________________</div>
        </div>
      </div>
    `;
    window.print();
  }

// Helper to construct complete Folio & Invoice printable HTML and styles
  function buildFolioInvoiceHtml(f) {
    if (typeof window.buildSagarSonnetBillDocument === 'function') {
      const stLower = String(f?.status || '').toLowerCase();
      const isArrivalCtx = window.location.pathname.includes('/arrivals') && ['confirmed', 'arrived', 'pending'].includes(stLower);
      return window.buildSagarSonnetBillDocument(f, 'combined', isArrivalCtx ? { arrivalBill: true } : {});
    }
    const pg = f.primary_guest || {};
    const balance = Number(f.balance || 0);
    const isPreSettlement = balance > 0.01 && !['settlement done', 'settled', 'checked out'].includes((f.status || '').toLowerCase());
    const formatINR = num => '₹ ' + Number(num || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const esc = s => (typeof escapeHtml === 'function' ? escapeHtml(s) : String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'));

    // 1. Room rows
    let roomRowsHtml = '';
    (f.rooms || []).forEach(r => {
      const occupantNames = (r.occupants || []).map(o => o.name).join(', ');
      const nights = Number(f.total_nights || 1);
      const roomRate = Number(r.rate || 0);
      const roomTotal = roomRate * nights;
      roomRowsHtml += `
        <tr>
          <td class="p-2 border pms-border-slate-200 fw-bold">${esc(r.room_number)} (Floor ${esc(r.floor)})</td>
          <td class="p-2 border pms-border-slate-200">${esc(r.category)} &bull; ${esc(r.bedding)}</td>
          <td class="p-2 border pms-border-slate-200">${esc(occupantNames || pg.name || 'Primary Guest')}</td>
          <td class="p-2 border pms-border-slate-200 text-end font-monospace">${formatINR(roomRate)} &times; ${nights}N</td>
          <td class="p-2 border pms-border-slate-200 text-end font-monospace fw-bold">${formatINR(roomTotal)}</td>
        </tr>
      `;
    });

    // 2. Extra Services & Food Orders rows
    let serviceRowsHtml = '';
    let serviceTableHtml = '';
    const serviceOrders = f.room_service_orders || [];
    if (serviceOrders.length > 0) {
      serviceOrders.forEach(ro => {
        const itemsList = (ro.items || []).map(i => `${i.quantity}x ${esc(i.item_name)}`).join(', ');
        const dest = ro.table_number ? `Table: ${esc(ro.table_number)}` : (ro.room_number ? `Room ${esc(ro.room_number)}` : 'POS Dining');
        serviceRowsHtml += `
          <tr>
            <td class="pms-p-1-5 px-2 border pms-border-slate-200 font-monospace fw-bold pms-text-slate-800">${esc(ro.order_number)}</td>
            <td class="pms-p-1-5 px-2 border pms-border-slate-200 pms-text-slate-600">${esc(ro.date || '-')}</td>
            <td class="pms-p-1-5 px-2 border pms-border-slate-200 fw-semibold pms-text-slate-700">${dest}</td>
            <td class="pms-p-1-5 px-2 border pms-border-slate-200 pms-text-slate-800">${itemsList || 'Kitchen Provision'}</td>
            <td class="pms-p-1-5 px-2 border pms-border-slate-200 text-end font-monospace fw-bold">${formatINR(ro.total_amount)}</td>
          </tr>
        `;
      });
      serviceTableHtml = `
        <div class="section-title">2. In-Room Dining, Restaurant POS &amp; Extra Services (${serviceOrders.length} Order(s))</div>
        <table class="data-table pms-mb-3">
          <thead>
            <tr>
              <th style="width: 110px;">Order #</th>
              <th style="width: 140px;">Date &amp; Time</th>
              <th style="width: 120px;">Destination</th>
              <th>Ordered Items &amp; Service</th>
              <th style="width: 110px;" class="text-end">Amount</th>
            </tr>
          </thead>
          <tbody>${serviceRowsHtml}</tbody>
        </table>
      `;
    }

    // 3. Company Food Advance Allowance Box
    let foodAdvBoxHtml = '';
    if (f.food_advance && f.food_advance.has_food_advance) {
      const fa = f.food_advance;
      const faCgst = Number(fa.excess_cgst !== undefined ? fa.excess_cgst : (fa.excess_gst ? Math.round((fa.excess_gst / 2) * 100) / 100 : 0));
      const faSgst = Number(fa.excess_sgst !== undefined ? fa.excess_sgst : faCgst);
      foodAdvBoxHtml = `
        <div class="food-adv-card">
          <div class="food-adv-header">
            <strong><i class="fa-solid fa-utensils"></i> Company Pre-Allocated Food Advance Allowance</strong>
            <span class="font-monospace fw-bold">${formatINR(fa.advance_amount)}</span>
          </div>
          <div class="food-adv-body">
            <div>Total Food Consumed: <strong>${formatINR(fa.total_food_subtotal)}</strong></div>
            <div>Covered by Food Advance: <strong class="pms-text-emerald-700 font-monospace">- ${formatINR(fa.used_amount)}</strong></div>
            ${fa.unused_advance > 0 ? `<div class="food-adv-note credit">✓ Unused Food Advance Credit of <strong>${formatINR(fa.unused_advance)}</strong> will be deducted from remaining settlement bill.</div>` : ''}
            ${fa.excess_total > 0 ? `<div class="food-adv-note excess">! Excess Food of ${formatINR(fa.excess_food)} + CGST 2.5% (${formatINR(faCgst)}) &amp; SGST 2.5% (${formatINR(faSgst)}) = <strong>+ ${formatINR(fa.excess_total)}</strong> added to Room Folio.</div>` : ''}
          </div>
        </div>
      `;
    }

    // 4. Financial Calculations
    const grossRoom      = Number(f.room_total_amount !== undefined ? f.room_total_amount : (f.total_amount || 0));
    const serviceChrg    = Number(f.total_room_service_charges || 0);
    const rawServiceChrg = Number(f.raw_room_service_charges || serviceChrg);
    const discAmt        = Number(f.discount_amount || 0);
    const discPct        = Number(f.discount_percentage || 0);
    const gstAmt         = Number(f.gst_amount || 0);
    const gstPct         = Number(f.gst_percentage || 0);
    const roomPayable    = Number(f.room_payable_amount !== undefined ? f.room_payable_amount : (f.payable_amount || 0));
    const advancePaid    = Number(f.advance_amount || 0);
    const settlePaid     = Number(f.settlement_paid || 0);
    const totalPaid      = Number(f.total_paid || 0);
    const netPayable     = Number(f.effective_payable !== undefined ? f.effective_payable : (roomPayable + serviceChrg));

    // 5. Settlements History
    let settlementsHtml = '';
    if (f.settlements_history && f.settlements_history.length > 0) {
      let sRows = '';
      f.settlements_history.forEach(s => {
        sRows += `
          <tr>
            <td class="p-1 px-2 border pms-border-slate-200 font-monospace fw-bold">${esc(s.settlement_number || s.id)}</td>
            <td class="p-1 px-2 border pms-border-slate-200">${esc(s.date || '')} ${esc(s.time || '')}</td>
            <td class="p-1 px-2 border pms-border-slate-200">${esc(s.payment_mode || 'Cash')}</td>
            <td class="p-1 px-2 border pms-border-slate-200 font-monospace">${esc(s.txn_id || '-')}</td>
            <td class="p-1 px-2 border pms-border-slate-200 text-end font-monospace fw-bold">${formatINR(s.amount || s.paid_amount)}</td>
          </tr>
        `;
      });
      settlementsHtml = `
        <div class="section-title">Settlement &amp; Partial Payment History</div>
        <table class="data-table pms-mb-3">
          <thead>
            <tr>
              <th style="width: 120px;">Settlement #</th>
              <th style="width: 140px;">Date &amp; Time</th>
              <th style="width: 120px;">Payment Mode</th>
              <th>Txn Reference</th>
              <th style="width: 120px;" class="text-end">Amount Paid</th>
            </tr>
          </thead>
          <tbody>${sRows}</tbody>
        </table>
      `;
    }

    const companyName = pg.company_name || pg.company || f.company?.name || '';
    const companyGstin = pg.company_gst || f.company?.gstin || '';
    const privilegeNo = pg.privilege_card_no || (pg.has_privilege_card ? 'Yes' : '');

    const invoiceBodyContent = `
<div class="inv-wrap">
  <div class="inv-header">
    <div>
      <div class="hotel-name">HOTEL SAGAR SONNET</div>
      <div class="hotel-sub">Luxury Sea Beach Resort &amp; Suites &bull; Sea Breeze Dining</div>
      <div class="hotel-contact">Phone: +91 98765 43210 &bull; Email: reservations@hotelsagarsonnet.com &bull; GSTIN: 19AAGCS7712K1Z9</div>
    </div>
    <div style="text-align: right;">
      <div class="inv-title">${isPreSettlement ? 'PROFORMA TAX INVOICE &amp; PRE-SETTLEMENT BILL' : 'TAX INVOICE &amp; SETTLEMENT RECEIPT'}</div>
      <div class="inv-ref">Folio #: <strong>${esc(f.folio_number || 'FOL-' + f.id)}</strong></div>
      <div class="inv-ref">Booking Ref: <strong>${esc(f.reserve_id || ('RES-' + f.id))}</strong></div>
      <div class="inv-ref">Generated: <strong>${new Date().toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })}</strong></div>
      <div class="inv-ref" style="margin-top: 4px;">
        Status: <span class="status-chip ${isPreSettlement ? 'unsettled' : 'settled'}">
          ${isPreSettlement ? 'PRE-SETTLEMENT (DUE: ' + formatINR(balance) + ')' : esc(f.status || 'Settled')}
        </span>
      </div>
    </div>
  </div>

  <div class="info-grid">
    <div class="info-block">
      <span class="info-label">Guest Information</span>
      <div class="info-content">
        <strong>${esc(pg.name || 'In-House Guest')}</strong><br>
        ${companyName ? `Company: <strong>${esc(companyName)}</strong>${companyGstin ? ` &bull; GSTIN: <strong>${esc(companyGstin)}</strong>` : ''}<br>` : ''}
        ${privilegeNo ? `<span style="color:#d97706; font-weight: bold;">★ Privilege Card: ${esc(privilegeNo)}</span><br>` : ''}
        Phone: ${esc(pg.mobile || 'N/A')}<br>
        Email: ${esc(pg.email || 'N/A')}<br>
        Address: ${esc(pg.address || 'N/A')}<br>
        ID Proof: ${esc(pg.id_card_type || 'ID Card')} &ndash; ${esc(pg.id_card_number || 'On File')}
      </div>
    </div>
    <div class="info-block right">
      <span class="info-label">Stay Details</span>
      <div class="info-content">
        Check-In: <strong>${esc(f.checkin_date_fmt || '')} ${esc(f.checkin_time_fmt || '')}</strong><br>
        Check-Out: <strong>${esc(f.checkout_date_fmt || '')} ${esc(f.checkout_time_fmt || '')}</strong><br>
        Duration: <strong>${esc(String(f.total_nights || 1))} Night(s)</strong><br>
        Meal Plan: <strong>${esc(f.plan_name || 'Room Only (EP)')}</strong><br>
        Total Occupants: <strong>${esc(String(f.total_guests_count || 1))} Guest(s)${Number(f.total_children_count || 0) > 0 ? ' + ' + esc(String(f.total_children_count)) + ' Child' : ''}</strong><br>
        Booking Mode: <strong>${esc(f.reservation_mode || 'Front Desk')}</strong>
      </div>
    </div>
  </div>

  <div class="section-title">1. Room Stay Charges</div>
  <table class="data-table pms-mb-3">
    <thead>
      <tr>
        <th>Room / Floor</th>
        <th>Category &amp; Bedding</th>
        <th>Occupants</th>
        <th class="text-end">Tariff &times; Nights</th>
        <th class="text-end">Room Total</th>
      </tr>
    </thead>
    <tbody class="bill-table">${roomRowsHtml}</tbody>
  </table>

  ${serviceTableHtml}
  ${foodAdvBoxHtml}
  ${settlementsHtml}

  <div class="summary-wrap">
    <div class="summary-box">
      <table>
        <tr class="s-head"><td colspan="2">Financial Summary Breakdown</td></tr>
        <tr>
          <td>Gross Room Tariff</td>
          <td class="text-end font-monospace">${formatINR(grossRoom)}</td>
        </tr>
        ${serviceChrg > 0 ? `
        <tr>
          <td>In-Room Dining &amp; Restaurant Services</td>
          <td class="text-end font-monospace">+ ${formatINR(rawServiceChrg)}</td>
        </tr>` : ''}
        ${f.food_advance && f.food_advance.has_food_advance && f.food_advance.used_amount > 0 ? `
        <tr style="color: #047857; font-weight: bold;">
          <td>Less: Company Food Advance Covered</td>
          <td class="text-end font-monospace">- ${formatINR(f.food_advance.used_amount)}</td>
        </tr>` : ''}
        ${f.food_advance && f.food_advance.has_food_advance && f.food_advance.unused_advance > 0 ? `
        <tr style="color: #047857; font-weight: bold;">
          <td>Less: Unused Food Credit Adjustment</td>
          <td class="text-end font-monospace">- ${formatINR(f.food_advance.unused_advance)}</td>
        </tr>` : ''}
        ${discAmt > 0 ? `
        <tr style="color: #059669;">
          <td>Less: Special Discount (${discPct}%)</td>
          <td class="text-end font-monospace">- ${formatINR(discAmt)}</td>
        </tr>` : ''}
        ${gstAmt > 0 ? `
        <tr style="color: #4338ca;">
          <td>Taxes (Room GST ${gstPct}%)</td>
          <td class="text-end font-monospace">+ ${formatINR(gstAmt)}</td>
        </tr>` : ''}
        <tr class="s-total">
          <td>Net Payable Amount</td>
          <td class="text-end font-monospace fw-bold">${formatINR(netPayable)}</td>
        </tr>
        <tr class="s-paid">
          <td>Less: Advance Deposit Paid (Check-in)</td>
          <td class="text-end font-monospace">- ${formatINR(advancePaid)}</td>
        </tr>
        ${settlePaid > 0 ? `
        <tr class="s-paid">
          <td>Less: Previous Settlements Paid</td>
          <td class="text-end font-monospace">- ${formatINR(settlePaid)}</td>
        </tr>` : ''}
        <tr class="s-paid">
          <td>Total Amount Paid So Far</td>
          <td class="text-end font-monospace fw-bold">${formatINR(totalPaid)}</td>
        </tr>
        <tr class="s-bal">
          <td>Net Balance Due (To Pay)</td>
          <td class="text-end font-monospace fw-bolder">${formatINR(balance)}</td>
        </tr>
      </table>
    </div>
  </div>

  <div class="footer-notice">
    ${isPreSettlement ? '<strong>PROFORMA NOTICE:</strong> This is a computer-generated pre-settlement folio statement provided for guest review prior to final payment settlement and checkout. All included room charges, meals, POS restaurant dining orders and advance adjustments are subject to final cashier confirmation.' : '<strong>TAX INVOICE:</strong> Thank you for staying with Hotel Sagar Sonnet. We hope you had a pleasant stay!'}
  </div>

  <div class="footer">
    <div>Guest Signature: ________________________</div>
    <div>Authorized Front Desk / Cashier: ________________________</div>
  </div>
</div>`;

    const printStyles = `
      * { box-sizing: border-box; margin: 0; padding: 0; }
      @page { size: A4 portrait; margin: 10mm 12mm; }
      body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; color: #0f172a; background: #fff; padding: 0; font-size: 11px; line-height: 1.4; }
      .inv-wrap { width: 100%; max-width: 800px; margin: 0 auto; background: #fff; padding: 4px; }
      .inv-header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2.5px solid #4f46e5; padding-bottom: 10px; margin-bottom: 12px; }
      .hotel-name { font-size: 20px; font-weight: 900; color: #1e1b4b; text-transform: uppercase; letter-spacing: 0.5px; }
      .hotel-sub { font-size: 10.5px; font-weight: 600; color: #475569; margin-top: 2px; }
      .hotel-contact { font-size: 9.5px; color: #64748b; margin-top: 2px; }
      .inv-title { font-size: 13.5px; font-weight: 900; color: #4f46e5; text-transform: uppercase; }
      .inv-ref { font-size: 10.5px; font-family: monospace; color: #334155; margin-top: 2px; }
      .status-chip { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 9.5px; font-weight: 800; text-transform: uppercase; }
      .status-chip.unsettled { background: #ffe4e6; color: #be123c; border: 1px solid #fecdd3; }
      .status-chip.settled { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
      .info-grid { display: flex; justify-content: space-between; margin-bottom: 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 14px; }
      .info-block { flex: 1; font-size: 10.5px; line-height: 1.6; }
      .info-block.right { text-align: right; }
      .info-label { font-weight: 800; color: #4f46e5; font-size: 10.5px; display: block; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px; }
      .section-title { font-weight: 800; font-size: 11px; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; border-left: 3.5px solid #4f46e5; padding-left: 6px; margin: 12px 0 6px; }
      .data-table { width: 100%; border-collapse: collapse; font-size: 10.5px; margin-bottom: 10px; page-break-inside: avoid; }
      .data-table thead tr { background: #f1f5f9; }
      .data-table th { padding: 6px 8px; border: 1px solid #cbd5e1; text-align: left; font-size: 10px; font-weight: 800; color: #334155; text-transform: uppercase; }
      .data-table td { padding: 5px 8px; border: 1px solid #e2e8f0; }
      .text-end { text-align: right; }
      .font-monospace { font-family: monospace, Courier, monospace; }
      .food-adv-card { background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 8px 12px; margin-bottom: 10px; font-size: 10.5px; page-break-inside: avoid; }
      .food-adv-header { display: flex; justify-content: space-between; font-size: 11px; color: #065f46; border-bottom: 1px dashed #6ee7b7; padding-bottom: 4px; margin-bottom: 6px; }
      .food-adv-body { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; color: #047857; }
      .food-adv-note { grid-column: span 2; font-weight: bold; margin-top: 3px; font-size: 10px; }
      .food-adv-note.credit { color: #065f46; }
      .food-adv-note.excess { color: #9a3412; }
      .summary-wrap { display: flex; justify-content: flex-end; margin: 8px 0 14px; page-break-inside: avoid; }
      .summary-box { width: 360px; font-size: 11px; border: 1px solid #cbd5e1; border-radius: 6px; overflow: hidden; }
      .summary-box table { width: 100%; border-collapse: collapse; margin: 0; }
      .summary-box td { border: 1px solid #e2e8f0; padding: 5px 10px; }
      .s-head td { background: #f1f5f9; font-weight: 800; font-size: 10.5px; color: #334155; text-transform: uppercase; }
      .s-total td { background: #f8fafc; font-weight: 800; font-size: 11.5px; color: #0f172a; border-top: 2px solid #cbd5e1; border-bottom: 2px solid #cbd5e1; }
      .s-paid td { color: #059669; }
      .s-bal td { font-weight: 900; font-size: 13px; background: ${balance > 0.01 ? '#fff1f2' : '#f0fdf4'}; color: ${balance > 0.01 ? '#be123c' : '#15803d'}; }
      .footer-notice { font-size: 9.5px; color: #64748b; background: #f8fafc; border: 1px dashed #cbd5e1; padding: 6px 10px; border-radius: 6px; margin-top: 8px; line-height: 1.4; }
      .footer { border-top: 1px dashed #94a3b8; padding-top: 14px; display: flex; justify-content: space-between; align-items: center; font-size: 10px; color: #475569; margin-top: 18px; }
      @media print {
        body { padding: 0; }
        .no-print { display: none !important; }
      }
    `;

    return { html: invoiceBodyContent, styles: printStyles };
  }

  async function printFolioInvoiceForBooking(bookingId) {
    if (!bookingId) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast('Booking ID not available for this room.', 'warning');
      } else {
        alert('Booking ID not available for this room.');
      }
      return;
    }

    try {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast('Generating comprehensive A4 bill...', 'info');
      }
      const res = await fetch(`{{ url('front-office/folio') }}/${bookingId}/details`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      if (!data.success || !data.folio) {
        throw new Error(data.error || 'Failed to retrieve folio details');
      }

      const f = data.folio;
      const esc = s => (typeof escapeHtml === 'function' ? escapeHtml(s) : String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'));
      const { html, styles } = buildFolioInvoiceHtml(f);

      let iframe = document.getElementById('folio-print-frame');
      if (iframe) iframe.remove();

      iframe = document.createElement('iframe');
      iframe.id = 'folio-print-frame';
      iframe.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:1px;height:1px;border:none;opacity:0;';
      document.body.appendChild(iframe);

      const doc = iframe.contentWindow.document;
      doc.open();
      const docHtml = '<!' + 'DOCTYPE html><html><' + 'head><title>A4 Bill - ' + esc(f.folio_number) + '</title><' + 'style>' + styles + '</' + 'style></' + 'head><' + 'body>' + html + '</' + 'body></' + 'html>';
      doc.write(docHtml);
      doc.close();

      setTimeout(() => {
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
        setTimeout(() => iframe.remove(), 1000);
      }, 250);

    } catch (err) {
      console.error('Error generating pre-settlement bill:', err);
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast('Failed to generate A4 bill: ' + err.message, 'error');
      } else {
        alert('Failed to generate A4 bill: ' + err.message);
      }
    }
  }

  // Global variables to hold last generated statement for Sharing
  let lastGeneratedFolioData = null;
  let lastGeneratedPdfBlob = null;
  let lastGeneratedPdfFilename = '';
  let lastShareRoomLabel = '';

  function resolveShareRoomLabel(f, useModalRoom = true) {
    const rooms = Array.isArray(f?.rooms) ? f.rooms : [];
    const folioRooms = rooms.map(r => r.room_number).filter(r => r && r !== 'Unassigned' && r !== 'Room');
    if (folioRooms.length > 0) return folioRooms.join(', ');
    if (useModalRoom && window.currentActiveRoomData?.room && window.currentActiveRoomData.room !== 'Room') return window.currentActiveRoomData.room;
    const raw = f?.room_number;
    return (raw && raw !== 'Room') ? raw : 'Unassigned';
  }

  async function renderShareFolioPdfBlob(f, filename, autoSave = false) {
    if (typeof html2pdf === 'undefined' || !f) return null;
    const { html, styles } = buildFolioInvoiceHtml(f);
    cleanupSharePdfOverlays();

    const host = document.createElement('div');
    host.id = 'folio-pdf-render-frame';
    host.style.cssText = 'position:fixed;top:0;left:-200vw;width:800px;background:#ffffff;pointer-events:none;z-index:-1;';
    host.innerHTML = `<style>${styles}</style>${html}`;
    document.body.appendChild(host);

    const opt = {
      margin: [8, 8, 8, 8],
      filename: filename,
      image: { type: 'jpeg', quality: 0.98 },
      html2canvas: { scale: 2, useCORS: true, letterRendering: true, logging: false },
      jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
    };

    try {
      const worker = html2pdf().set(opt).from(host);
      const blob = await worker.outputPdf('blob').catch(() => null);
      if (autoSave) {
        await worker.save();
      }
      return blob;
    } finally {
      cleanupSharePdfOverlays();
    }
  }

  // SHARE WORKFLOW (OPENS WHATSAPP / EMAIL MODAL WITHOUT FORCED PDF DOWNLOAD OR BLOCKING OVERLAYS)
  async function handleShareOccupiedRoomDetails(bookingIdOverride = null, triggerBtnEl = null) {
    const useModalContext = !bookingIdOverride;
    const roomData = useModalContext ? window.currentActiveRoomData : null;
    const primaryGuest = useModalContext ? window.currentModalRoomGuest : null;
    const bookingId = bookingIdOverride || primaryGuest?.id || (roomData && roomData.booking_id) || '';

    if (!bookingId) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast('Booking ID not available for this room.', 'warning');
      } else {
        alert('Booking ID not available for this room.');
      }
      return;
    }

    const shareBtn = triggerBtnEl || document.getElementById('btn-room-modal-share');
    const origShareBtnHtml = shareBtn ? shareBtn.innerHTML : '';
    if (shareBtn) {
      const isIconOnly = !shareBtn.textContent.trim();
      shareBtn.innerHTML = isIconOnly
        ? '<i class="fa-solid fa-spinner fa-spin pms-text-xs"></i>'
        : '<i class="fa-solid fa-spinner fa-spin pms-text-xs"></i> <span>Loading...</span>';
      shareBtn.disabled = true;
    }

    try {
      const res = await fetch(`{{ url('front-office/folio') }}/${bookingId}/details`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      if (!data.success || !data.folio) {
        throw new Error(data.error || 'Failed to retrieve folio details');
      }

      const f = data.folio;
      lastGeneratedFolioData = f;
      lastGeneratedPdfBlob = null;

      const roomNo = resolveShareRoomLabel(f, useModalContext);
      lastShareRoomLabel = roomNo;
      const cleanRoomFile = String(roomNo).replace(/[^a-zA-Z0-9_-]+/g, '_');
      const filename = `Hotel_Sagar_Sonnet_Room_${cleanRoomFile}_Folio_${f.folio_number || f.reserve_id || f.id}.pdf`;
      lastGeneratedPdfFilename = filename;

      openShareGuestModal(f, filename, roomNo, useModalContext);
    } catch (err) {
      console.error('Error loading guest details for share:', err);
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'error',
          title: 'Unable to Load Details',
          text: err.message || 'Could not load guest folio details.'
        });
      } else {
        alert('Could not load guest folio details: ' + err.message);
      }
    } finally {
      if (shareBtn) {
        shareBtn.innerHTML = origShareBtnHtml;
        shareBtn.disabled = false;
      }
    }
  }

  function openShareGuestModal(f, filename, roomLabel = null, useModalContext = true) {
    const pg = f.primary_guest || {};
    const roomNo = roomLabel || resolveShareRoomLabel(f, useModalContext);
    const balance = Number(f.balance || 0);
    const cleanField = val => {
      const s = String(val || '').trim();
      return (s && s.toUpperCase() !== 'N/A' && s !== '-') ? s : '';
    };

    const nameEl = document.getElementById('share-modal-guest-name');
    const roomEl = document.getElementById('share-modal-room-badge');
    const balEl = document.getElementById('share-modal-balance-badge');
    const fileEl = document.getElementById('share-modal-pdf-filename');
    const phoneInp = document.getElementById('share-modal-phone-input');
    const emailInp = document.getElementById('share-modal-email-input');

    if (nameEl) nameEl.textContent = pg.name || 'Guest';
    if (roomEl) roomEl.textContent = roomNo === 'Unassigned' ? 'Room Unassigned' : `Room ${roomNo}`;
    if (balEl) {
      balEl.textContent = `Balance Due: ₹ ${balance.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
      balEl.className = `pms-text-xs fw-bolder font-monospace ${balance > 0.01 ? 'pms-text-rose-600' : 'pms-text-emerald-600'}`;
    }
    if (fileEl) fileEl.textContent = filename;
    if (phoneInp) phoneInp.value = cleanField(pg.mobile) || (useModalContext ? cleanField(window.currentModalRoomGuest?.mobile) : '');
    if (emailInp) emailInp.value = cleanField(pg.email) || (useModalContext ? cleanField(window.currentModalRoomGuest?.email) : '');

    // Check if navigator.canShare with files is supported
    const nativeBtn = document.getElementById('share-modal-native-btn');
    if (nativeBtn) {
      try {
        if (navigator.share && lastGeneratedPdfBlob && navigator.canShare && navigator.canShare({ files: [new File([lastGeneratedPdfBlob], filename, { type: 'application/pdf' })] })) {
          nativeBtn.classList.remove('d-none');
        } else {
          nativeBtn.classList.add('d-none');
        }
      } catch (e) {
        nativeBtn.classList.add('d-none');
      }
    }

    openModal('share-guest-modal');
  }

  function executeWhatsAppShare() {
    if (!lastGeneratedFolioData) return;
    const f = lastGeneratedFolioData;
    const pg = f.primary_guest || {};
    const roomNo = lastShareRoomLabel || resolveShareRoomLabel(f, false);
    const phoneInput = document.getElementById('share-modal-phone-input')?.value?.trim();
    const fallbackMobile = (pg.mobile && String(pg.mobile).toUpperCase() !== 'N/A') ? pg.mobile : '';

    // Clean phone: keep only numbers
    let cleanPhone = (phoneInput || fallbackMobile).replace(/[^0-9]/g, '');
    if (cleanPhone.length === 10) {
      cleanPhone = '91' + cleanPhone; // add India code if 10 digits
    }

    const formatINR = num => '₹ ' + Number(num || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const balance = Number(f.balance || 0);
    const advancePaid = Number(f.advance_amount || 0);
    const netPayable = Number(f.effective_payable !== undefined ? f.effective_payable : (f.payable_amount || 0));

    const lines = [
      `🏨 *HOTEL SAGAR SONNET*`,
      `*Guest Stay Folio & Bill Breakdown*`,
      `━━━━━━━━━━━━━━━━━━━━━━━━━`,
      `🔖 *Folio / Ref:* ${f.folio_number || f.reserve_id || f.id}`,
      `👤 *Guest Name:* ${pg.name || 'Valued Guest'}`,
      `🚪 *Room:* ${roomNo} (${f.rooms?.[0]?.category || 'Standard'})`,
      `📅 *Check-In:* ${f.checkin_date_fmt || ''} ${f.checkin_time_fmt || ''}`,
      `📅 *Check-Out:* ${f.checkout_date_fmt || ''} ${f.checkout_time_fmt || ''}`,
      `🌙 *Duration:* ${f.total_nights || 1} Night(s)`,
      `🍽️ *Meal Plan:* ${f.plan_name || 'Room Only (EP)'}`,
      `━━━━━━━━━━━━━━━━━━━━━━━━━`,
      `💰 *FINANCIAL BREAKDOWN:*`,
      `• Gross Room Tariff: ${formatINR(f.room_total_amount || f.total_amount)}`,
      (f.total_room_service_charges > 0) ? `• In-Room Dining & Services: + ${formatINR(f.total_room_service_charges)}` : null,
      (f.discount_amount > 0) ? `• Special Discount: - ${formatINR(f.discount_amount)}` : null,
      (f.gst_amount > 0) ? `• Taxes / GST: + ${formatINR(f.gst_amount)}` : null,
      `• *Total Net Payable:* ${formatINR(netPayable)}`,
      `• *Advance Deposit Paid:* - ${formatINR(advancePaid)}`,
      `• *Outstanding Balance Due:* ${formatINR(balance)}`,
      `━━━━━━━━━━━━━━━━━━━━━━━━━`,
      `Thank you for staying with Hotel Sagar Sonnet!`,
      `📞 Front Desk: +91 98765 43210`
    ].filter(Boolean);

    const message = lines.join('\n');
    const waUrl = cleanPhone
      ? `https://wa.me/${cleanPhone}?text=${encodeURIComponent(message)}`
      : `https://api.whatsapp.com/send?text=${encodeURIComponent(message)}`;

    window.open(waUrl, '_blank');
  }

  function executeEmailShare() {
    if (!lastGeneratedFolioData) return;
    const f = lastGeneratedFolioData;
    const pg = f.primary_guest || {};
    const roomNo = lastShareRoomLabel || resolveShareRoomLabel(f, false);
    const emailInput = document.getElementById('share-modal-email-input')?.value?.trim();
    const fallbackEmail = (pg.email && String(pg.email).toUpperCase() !== 'N/A' && pg.email !== '-') ? String(pg.email).trim() : '';
    const guestEmail = (emailInput && emailInput.toUpperCase() !== 'N/A' && emailInput !== '-') ? emailInput : fallbackEmail;

    const formatINR = num => '₹ ' + Number(num || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const balance = Number(f.balance || 0);
    const advancePaid = Number(f.advance_amount || 0);
    const netPayable = Number(f.effective_payable !== undefined ? f.effective_payable : (f.payable_amount || 0));

    const subject = `Hotel Sagar Sonnet - Guest Folio & Bill Statement [Room ${roomNo} - Ref: ${f.folio_number || f.reserve_id || f.id}]`;

    const bodyLines = [
      `Dear ${pg.name || 'Guest'},`,
      ``,
      `Greetings from Hotel Sagar Sonnet!`,
      ``,
      `Please find below your itemized stay statement and bill breakdown:`,
      `----------------------------------------------------`,
      `Booking Reference: ${f.reserve_id || f.id}`,
      `Folio Number: ${f.folio_number || 'FOL-' + f.id}`,
      `Room Allocated: Room ${roomNo} (${f.rooms?.[0]?.category || 'Standard'})`,
      `Stay Schedule: ${f.checkin_date_fmt || ''} to ${f.checkout_date_fmt || ''} (${f.total_nights || 1} Night(s))`,
      `Meal Plan: ${f.plan_name || 'Room Only (EP)'}`,
      ``,
      `FINANCIAL BREAKDOWN:`,
      `- Gross Room Tariff: ${formatINR(f.room_total_amount || f.total_amount)}`,
      (f.total_room_service_charges > 0) ? `- Restaurant POS & Dining Services: ${formatINR(f.total_room_service_charges)}` : null,
      (f.discount_amount > 0) ? `- Discount: - ${formatINR(f.discount_amount)}` : null,
      (f.gst_amount > 0) ? `- Taxes (GST): + ${formatINR(f.gst_amount)}` : null,
      `- Total Net Payable: ${formatINR(netPayable)}`,
      `- Less Advance Paid: - ${formatINR(advancePaid)}`,
      `- Outstanding Balance Due: ${formatINR(balance)}`,
      `----------------------------------------------------`,
      ``,
      `We hope you enjoy your stay with us!`,
      ``,
      `Warm Regards,`,
      `Front Office & Guest Services`,
      `Hotel Sagar Sonnet`,
      `Phone: +91 98765 43210 | Email: reservations@hotelsagarsonnet.com`
    ].filter(l => l !== null);

    const mailtoUrl = `mailto:${encodeURIComponent(guestEmail)}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(bodyLines.join('\r\n'))}`;
    const mailLink = document.createElement('a');
    mailLink.href = mailtoUrl;
    mailLink.style.display = 'none';
    document.body.appendChild(mailLink);
    mailLink.click();
    mailLink.remove();

    if (typeof PmsAlert !== 'undefined') {
      PmsAlert.toast(guestEmail ? `Opening email draft for ${guestEmail}...` : 'Opening email draft...', 'info');
    }
  }

  async function executeNativeShare() {
    if (!lastGeneratedPdfBlob || !navigator.share) return;
    try {
      const file = new File([lastGeneratedPdfBlob], lastGeneratedPdfFilename, { type: 'application/pdf' });
      const roomLabel = lastShareRoomLabel || resolveShareRoomLabel(lastGeneratedFolioData, false);
      await navigator.share({
        title: 'Guest Folio & Bill - Hotel Sagar Sonnet',
        text: `Guest folio and bill breakdown for ${lastGeneratedFolioData?.primary_guest?.name || 'Guest'} (${roomLabel === 'Unassigned' ? 'Room Unassigned' : 'Room ' + roomLabel})`,
        files: [file]
      });
    } catch (e) {
      if (e.name !== 'AbortError') {
        console.error('Native share error:', e);
      }
    }
  }

  function copyBillSummaryText() {
    if (!lastGeneratedFolioData) return;
    const f = lastGeneratedFolioData;
    const pg = f.primary_guest || {};
    const roomNo = lastShareRoomLabel || resolveShareRoomLabel(f, false);
    const formatINR = num => '₹ ' + Number(num || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const balance = Number(f.balance || 0);

    const summaryText = `Hotel Sagar Sonnet - Guest Bill\nGuest: ${pg.name || 'Guest'} | Room: ${roomNo}\nRef: ${f.folio_number || f.reserve_id || f.id}\nCheck-in: ${f.checkin_date_fmt || ''}\nCheck-out: ${f.checkout_date_fmt || ''}\nNet Payable: ${formatINR(f.effective_payable || f.payable_amount)}\nAdvance Paid: ${formatINR(f.advance_amount)}\nBalance Due: ${formatINR(balance)}`;

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(summaryText).then(() => {
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast('Bill summary copied to clipboard!', 'success');
        } else {
          alert('Bill summary copied to clipboard!');
        }
      });
    }
  }

  async function reDownloadPdf() {
    if (!lastGeneratedFolioData) return;
    const f = lastGeneratedFolioData;
    const filename = lastGeneratedPdfFilename || `Hotel_Sagar_Sonnet_Folio_${f.folio_number || f.reserve_id || f.id}.pdf`;

    if (lastGeneratedPdfBlob) {
      const blobUrl = URL.createObjectURL(lastGeneratedPdfBlob);
      const a = document.createElement('a');
      a.href = blobUrl;
      a.download = filename;
      document.body.appendChild(a);
      a.click();
      a.remove();
      setTimeout(() => URL.revokeObjectURL(blobUrl), 2000);
      return;
    }

    if (typeof html2pdf !== 'undefined') {
      try {
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast('Generating PDF bill statement...', 'info');
        }
        const blob = await renderShareFolioPdfBlob(f, filename, true);
        if (blob) lastGeneratedPdfBlob = blob;
        return;
      } catch (err) {
        console.warn('html2pdf download failed, falling back to print:', err);
      }
    }

    if (f.id && typeof printFolioInvoiceForBooking === 'function') {
      printFolioInvoiceForBooking(f.id);
    }
  }

  function openShareBillPreviewModal() {
    if (!lastGeneratedFolioData) {
      if (typeof PmsAlert !== 'undefined') PmsAlert.toast('Bill details not loaded yet.', 'warning');
      return;
    }
    const f = lastGeneratedFolioData;
    const { html, styles } = buildFolioInvoiceHtml(f);
    const iframe = document.getElementById('share-bill-preview-iframe');
    const subEl = document.getElementById('share-preview-subtitle');
    const roomNo = lastShareRoomLabel || resolveShareRoomLabel(f, false);

    if (subEl) {
      subEl.textContent = `${f.primary_guest?.name || 'Guest'} • ${roomNo === 'Unassigned' ? 'Room Unassigned' : 'Room ' + roomNo} • Ref: ${f.folio_number || f.reserve_id || f.id}`;
    }
    if (iframe) {
      const doc = iframe.contentWindow.document;
      doc.open();
      doc.write('<!' + 'DOCTYPE html><html><' + 'head><meta charset="utf-8"><title>Bill Preview</title><' + 'style>body{padding:16px!important;}' + styles + '</' + 'style></' + 'head><' + 'body>' + html + '</' + 'body></' + 'html>');
      doc.close();
      try { iframe.contentWindow.scrollTo(0, 0); } catch (e) {}
    }
    openModal('share-bill-preview-modal');
  }

  function printSharePreviewBill() {
    const iframe = document.getElementById('share-bill-preview-iframe');
    if (iframe && iframe.contentWindow) {
      iframe.contentWindow.focus();
      iframe.contentWindow.print();
    }
  }

  window.openModal = openModal;
  window.closeModal = closeModal;
  window.printFolioInvoiceForBooking = printFolioInvoiceForBooking;
  window.handleShareOccupiedRoomDetails = handleShareOccupiedRoomDetails;
  window.openShareGuestModal = openShareGuestModal;
  window.openShareBillPreviewModal = openShareBillPreviewModal;
  window.printSharePreviewBill = printSharePreviewBill;
  window.executeWhatsAppShare = executeWhatsAppShare;
  window.executeEmailShare = executeEmailShare;
  window.executeNativeShare = executeNativeShare;
  window.copyBillSummaryText = copyBillSummaryText;
  window.reDownloadPdf = reDownloadPdf;

  // Backdrop click and Escape support for Share & Preview modals
  document.addEventListener('click', function(e) {
    if (e.target && (e.target.id === 'share-bill-preview-modal' || e.target.id === 'share-guest-modal')) {
      closeModal(e.target.id);
    }
  });
  document.addEventListener('keydown', function(e) {
    if (e.key !== 'Escape') return;
    const previewModal = document.getElementById('share-bill-preview-modal');
    if (previewModal && previewModal.classList.contains('open')) {
      closeModal('share-bill-preview-modal');
      return;
    }
    const shareModal = document.getElementById('share-guest-modal');
    if (shareModal && shareModal.classList.contains('open')) {
      closeModal('share-guest-modal');
    }
  });

  // Master Rooms, Floors, Statuses & Categories JSON Data for Dynamic Front Office Controls
  (function() {
    const _fullHotelRooms = @json($allRoomsData ?? []);
    const _rackRooms = @json($rackRooms ?? []);
    const _roomsMap = new Map();
    (_fullHotelRooms || []).forEach(r => _roomsMap.set(String(r.id), Object.assign({}, r)));
    (_rackRooms || []).forEach(r => {
      const key = String(r.id);
      if (_roomsMap.has(key)) {
        _roomsMap.set(key, Object.assign({}, _roomsMap.get(key), r));
      } else {
        _roomsMap.set(key, r);
      }
    });
    window.allPmsRooms = Array.from(_roomsMap.values());
    if (window.allPmsRooms.length === 0) {
      window.allPmsRooms = _rackRooms.length > 0 ? _rackRooms : _fullHotelRooms;
    }
  })();
  window.allPmsFloors = @json($floors ?? []);
  window.allPmsCategories = @json($categories ?? []);
  window.allHousekeepingStates = @json($housekeepingStates ?? \App\Models\HousekeepingState::where('status', 'Active')->orderBy('name', 'asc')->get() ?? []);
  window.allOperationalStatuses = @json($operationalStatuses ?? \App\Models\OperationalStatus::where('status', 'Active')->orderBy('name', 'asc')->get() ?? []);

  function onCategoryChange(catSelect) {
    const block = catSelect.closest('.section-guest-details') || catSelect.closest('.guest-block');
    if (!block) return;
    const floorSelect = block.querySelector('.select-room-floor');
    const roomSelect = block.querySelector('.select-room-no');
    const selectedCatId = catSelect.value;
    const selectedCatName = catSelect.options[catSelect.selectedIndex]?.dataset?.categoryName || catSelect.options[catSelect.selectedIndex]?.text;

    const banner = block.querySelector('.room-capacity-banner');
    if (banner) banner.style.display = 'none';
    if (floorSelect) floorSelect.innerHTML = '<option value="">Select Floor</option>';
    if (roomSelect) roomSelect.innerHTML = '<option value="">Select Room No.</option>';

    if (!selectedCatId) {
      if (floorSelect && Array.isArray(window.allPmsFloors)) {
        window.allPmsFloors.forEach(fl => {
          const opt = document.createElement('option');
          opt.value = fl.id;
          opt.dataset.floorNo = fl.floor;
          opt.textContent = fl.name?.toLowerCase().includes('floor') ? fl.name : `Floor ${fl.floor} (${fl.name})`;
          floorSelect.appendChild(opt);
        });
      }
      return;
    }

    const matchingRooms = (window.allPmsRooms || []).filter(r => {
      return String(r.category_id) === String(selectedCatId) || 
             (r.category && String(r.category).toLowerCase() === String(selectedCatName).toLowerCase()) ||
             (r.type && String(r.type).toLowerCase() === String(selectedCatName).toLowerCase());
    });

    const floorMap = new Map();
    matchingRooms.forEach(r => {
      const flId = r.floor_id || r.floor;
      if (!floorMap.has(String(flId))) {
        let fName = r.floor_name || ('Floor ' + r.floor);
        if (fName.toLowerCase().startsWith('floor ' + r.floor)) {
          // Keep as is e.g. Floor 5 (Royal Penthouse)
        } else {
          fName = `Floor ${r.floor} (${fName})`;
        }
        floorMap.set(String(flId), {
          id: flId,
          floor: r.floor,
          name: fName
        });
      }
    });

    if (floorSelect) {
      floorMap.forEach(fl => {
        const opt = document.createElement('option');
        opt.value = fl.id;
        opt.dataset.floorNo = fl.floor;
        opt.textContent = fl.name;
        floorSelect.appendChild(opt);
      });
    }
  }

  function onFloorChange(floorSelect) {
    const block = floorSelect.closest('.section-guest-details') || floorSelect.closest('.guest-block');
    if (!block) return;
    const catSelect = block.querySelector('.select-room-category');
    const roomSelect = block.querySelector('.select-room-no');
    const banner = block.querySelector('.room-capacity-banner');
    if (banner) banner.style.display = 'none';
    
    const selectedCatId = catSelect ? catSelect.value : '';
    const selectedCatName = catSelect ? (catSelect.options[catSelect.selectedIndex]?.dataset?.categoryName || catSelect.options[catSelect.selectedIndex]?.text) : '';
    const selectedFloorVal = floorSelect.value;
    const selectedFloorNo = floorSelect.options[floorSelect.selectedIndex]?.dataset?.floorNo;

    if (roomSelect) roomSelect.innerHTML = '<option value="">Select Room No.</option>';

    if (!selectedFloorVal) return;

    const matchingRooms = (window.allPmsRooms || []).filter(r => {
      const matchCat = !selectedCatId || 
                       String(r.category_id) === String(selectedCatId) || 
                       (r.category && String(r.category).toLowerCase() === String(selectedCatName).toLowerCase()) ||
                       (r.type && String(r.type).toLowerCase() === String(selectedCatName).toLowerCase());
      
      const matchFloor = String(r.floor_id) === String(selectedFloorVal) || 
                         String(r.floor) === String(selectedFloorVal) || 
                         (selectedFloorNo && String(r.floor) === String(selectedFloorNo));
      
      return matchCat && matchFloor;
    });

    if (roomSelect) {
      matchingRooms.forEach(r => {
        const opt = document.createElement('option');
        opt.value = r.id || r.room;
        opt.dataset.roomNo = r.room;
        opt.dataset.rate = r.rate;
        opt.dataset.bedding = r.bedding || 'King Size Master (72x78)';
        opt.dataset.maxAdults = r.max_adults || 2;
        opt.dataset.maxChildren = r.max_children || 1;
        opt.dataset.maxPax = r.max_pax || 3;
        opt.dataset.planId = r.plan_id || '';
        opt.dataset.planName = r.plan_name || '';
        opt.dataset.planPrice = r.plan_price || 0;

        const isAvail = (r.status === 'available');
        opt.textContent = `Room #${r.room} (₹${Number(r.rate).toLocaleString()}) • ${r.status.toUpperCase()}`;
        if (!isAvail) {
          opt.style.color = '#ef4444';
        } else {
          opt.style.color = '#059669';
          opt.style.fontWeight = 'bold';
        }
        roomSelect.appendChild(opt);
      });
    }
  }

  function onRoomChange(roomSelect) {
    const block = roomSelect.closest('.section-guest-details') || roomSelect.closest('.guest-block');
    if (!block) return;
    const banner = block.querySelector('.room-capacity-banner');
    const selectedOpt = roomSelect.options[roomSelect.selectedIndex];

    if (!roomSelect.value || !selectedOpt || selectedOpt.value === '') {
      if (banner) banner.style.display = 'none';
      return;
    }

    const beddingName = selectedOpt.dataset.bedding || 'King Size Master (72x78)';
    const maxAdults = selectedOpt.dataset.maxAdults || '2';
    const maxChildren = selectedOpt.dataset.maxChildren || '1';
    const maxPax = selectedOpt.dataset.maxPax || '3';
    const rate = selectedOpt.dataset.rate || '4500';

    const beddingEl = banner?.querySelector('.bedding-name-text');
    const paxEl = banner?.querySelector('.max-pax-count');
    const adultsEl = banner?.querySelector('.max-adults-count');
    const kidsEl = banner?.querySelector('.max-children-count');
    const rateEl = banner?.querySelector('.room-rate-text');

    if (beddingEl) beddingEl.textContent = beddingName;
    if (paxEl) paxEl.textContent = maxPax + ' Pax';
    if (adultsEl) adultsEl.textContent = maxAdults;
    if (kidsEl) kidsEl.textContent = maxChildren;
    if (rateEl) rateEl.textContent = '₹ ' + Number(rate).toLocaleString() + '/night';

    // Auto-populate editable custom room rate input (Universal Tariff takes priority, else room rate unless picked from history)
    const customRateInp = block.querySelector('.custom-room-rate-input');
    const univRaw = document.getElementById('universal-room-tariff-input')?.value?.trim() || '';
    const univVal = parseFloat(univRaw);
    const hasUnivTariff = univRaw !== '' && !isNaN(univVal) && univVal >= 0;
    const isSameRm = Boolean(block.querySelector('.chk-same-room')?.checked);
    if (customRateInp) {
      if (isSameRm) {
        customRateInp.value = '0';
        if (rateEl) rateEl.textContent = '₹ 0/night';
      } else if (hasUnivTariff) {
        customRateInp.value = univVal;
        if (rateEl) rateEl.textContent = '₹ ' + Number(univVal).toLocaleString() + '/night';
      } else if (!(customRateInp.dataset.pickedFromHistory === '1' && customRateInp.value !== '')) {
        customRateInp.value = rate;
      }
    }

    if (banner) banner.style.display = 'block';

    // Auto-sync category and floor if they are currently unselected
    const roomVal = roomSelect.value;
    const roomNo = selectedOpt.dataset.roomNo;
    const match = (window.allPmsRooms || []).find(r => String(r.id) === String(roomVal) || String(r.room) === String(roomVal) || String(r.room) === String(roomNo));
    if (match) {
      const catSel = block.querySelector('.select-room-category');
      const flSel = block.querySelector('.select-room-floor');
      if (catSel && !catSel.value && match.category_id) {
        catSel.value = match.category_id;
      }
      if (flSel && !flSel.value && (match.floor_id || match.floor)) {
        flSel.value = match.floor_id || match.floor;
      }
    }

    // Auto-select room's associated meal plan if configured (remains fully choosable / changeable by user)
    const roomPlanId = selectedOpt.dataset.planId || match?.plan_id;
    const planSelect = $('#plan-id-select');
    if (planSelect.length) {
      if (roomPlanId) {
        planSelect.val(String(roomPlanId)).trigger('change');
      } else {
        planSelect.val('').trigger('change');
      }
    }

    // Refresh any 'Same Room' rows so their dropdown lists the latest chosen rooms
    if (!block.querySelector('.chk-same-room')?.checked) {
      document.querySelectorAll('.guest-block').forEach((b) => {
        if (b !== block) {
          const sameChk = b.querySelector('.chk-same-room');
          if (sameChk && sameChk.checked) {
            syncSameRoomForBlock(b);
          }
        }
      });
    }

    if (typeof enforceRoomSelectionQuota === 'function') enforceRoomSelectionQuota();
    calculateReservationBilling();
    checkSelectedRoomAvailability(roomSelect);
  }

  function onCustomRoomRateChange(inputEl) {
    if (inputEl && inputEl.value === '') {
      delete inputEl.dataset.pickedFromHistory;
    }
    const block = inputEl.closest('.guest-block') || inputEl.closest('.section-guest-details');
    const banner = block?.querySelector('.room-capacity-banner');
    const rateEl = banner?.querySelector('.room-rate-text');
    const val = parseFloat(inputEl.value) || 0;
    if (rateEl) {
      rateEl.textContent = '₹ ' + Number(val).toLocaleString() + '/night';
    }
    calculateReservationBilling();
  }

  function onUniversalCategoryChange(catId) {
    const univCatSel = document.getElementById('universal-room-category-select');
    const univFloorSel = document.getElementById('universal-room-floor-select');
    const selectedCatName = univCatSel && univCatSel.selectedIndex >= 0
      ? (univCatSel.options[univCatSel.selectedIndex]?.dataset?.categoryName || univCatSel.options[univCatSel.selectedIndex]?.text || '')
      : '';

    if (univFloorSel) {
      univFloorSel.innerHTML = '<option value="">All Floors</option>';
      if (!catId && Array.isArray(window.allPmsFloors)) {
        window.allPmsFloors.forEach(fl => {
          const opt = document.createElement('option');
          opt.value = fl.id;
          opt.dataset.floorNo = fl.floor;
          opt.textContent = fl.name?.toLowerCase().includes('floor') ? fl.name : `Floor ${fl.floor}`;
          univFloorSel.appendChild(opt);
        });
      } else {
        const matchingRooms = (window.allPmsRooms || []).filter(r =>
          String(r.category_id) === String(catId) ||
          (r.category && String(r.category).toLowerCase() === String(selectedCatName).toLowerCase()) ||
          (r.type && String(r.type).toLowerCase() === String(selectedCatName).toLowerCase())
        );
        const fMap = new Map();
        matchingRooms.forEach(r => {
          const flId = r.floor_id || r.floor;
          if (flId && !fMap.has(String(flId))) {
            fMap.set(String(flId), 'Floor ' + r.floor);
          }
        });
        fMap.forEach((label, id) => {
          const opt = document.createElement('option');
          opt.value = id;
          opt.textContent = label;
          univFloorSel.appendChild(opt);
        });
      }
    }

    document.querySelectorAll('#guests-container .guest-block').forEach(block => {
      if (block.querySelector('.chk-same-room')?.checked) return;
      const catSel = block.querySelector('.select-room-category');
      if (catSel) {
        catSel.value = catId || '';
        onCategoryChange(catSel);
        if (typeof $ !== 'undefined' && $(catSel).hasClass('select2-hidden-accessible')) {
          $(catSel).trigger('change.select2');
        }
      }
    });
  }

  function onUniversalFloorChange(floorId) {
    document.querySelectorAll('#guests-container .guest-block').forEach(block => {
      if (block.querySelector('.chk-same-room')?.checked) return;
      const flSel = block.querySelector('.select-room-floor');
      if (flSel) {
        flSel.value = floorId || '';
        onFloorChange(flSel);
        if (typeof $ !== 'undefined' && $(flSel).hasClass('select2-hidden-accessible')) {
          $(flSel).trigger('change.select2');
        }
      }
    });
  }

  function applyUniversalRoomTariff(silent = false) {
    const univCatVal = document.getElementById('universal-room-category-select')?.value || '';
    const univFloorVal = document.getElementById('universal-room-floor-select')?.value || '';
    const inp = document.getElementById('universal-room-tariff-input');
    const raw = inp ? String(inp.value).trim() : '';
    const val = parseFloat(raw);
    const hasTariff = raw !== '' && !isNaN(val) && val >= 0;

    if (!hasTariff && !univCatVal && !univFloorVal) {
      if (!silent) {
        if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
          PmsAlert.toast('Please choose Category, Floor or enter Tariff.', 'warning');
        } else {
          alert('Please choose Category, Floor or enter Tariff.');
        }
      }
      return;
    }

    if (!silent && univCatVal) onUniversalCategoryChange(univCatVal);
    if (!silent && univFloorVal) onUniversalFloorChange(univFloorVal);

    if (!hasTariff) {
      if (typeof calculateReservationBilling === 'function') calculateReservationBilling();
      if (!silent && typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
        PmsAlert.toast('Universal Category / Floor applied to guest rows.', 'success');
      }
      return;
    }

    const roomsNeeded = Math.max(1, parseInt(document.getElementById('reserve-requested-rooms-input')?.value || '1', 10) || 1);
    const blocks = document.querySelectorAll('#guests-container .guest-block');
    let appliedRoomsCount = 0;
    const seenRoomIds = new Set();

    blocks.forEach((block) => {
      const sameRoomChk = block.querySelector('.chk-same-room');
      const rateInp = block.querySelector('.custom-room-rate-input');
      const banner = block.querySelector('.room-capacity-banner');
      const rateEl = banner?.querySelector('.room-rate-text');

      if (sameRoomChk && sameRoomChk.checked) {
        if (rateInp) rateInp.value = '0';
        if (rateEl) rateEl.textContent = '₹ 0/night';
        return;
      }

      const rmSel = block.querySelector('.select-room-no');
      const rmId = rmSel && rmSel.value ? String(rmSel.value) : '';
      let shouldApply = false;

      if (rmId) {
        if (!seenRoomIds.has(rmId) && appliedRoomsCount < roomsNeeded) {
          seenRoomIds.add(rmId);
          shouldApply = true;
        }
      } else if (appliedRoomsCount < roomsNeeded) {
        shouldApply = true;
      }

      if (shouldApply) {
        if (rateInp) rateInp.value = val;
        if (rateEl) rateEl.textContent = '₹ ' + Number(val).toLocaleString() + '/night';
        appliedRoomsCount++;
      } else {
        if (rateInp) rateInp.value = '0';
        if (rateEl) rateEl.textContent = '₹ 0/night';
      }
    });

    if (typeof calculateReservationBilling === 'function') calculateReservationBilling();

    if (!silent && typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
      const totalPerNight = val * appliedRoomsCount;
      PmsAlert.toast(`Universal Tariff ₹${Number(val).toLocaleString('en-IN')} applied to ${appliedRoomsCount} room(s) (₹${Number(totalPerNight).toLocaleString('en-IN')}/night).`, 'success');
    }
  }

  function clearGuestTableData() {
    if (!confirm('Clear all guest details in the table?')) return;
    const univInp = document.getElementById('universal-room-tariff-input');
    if (univInp) univInp.value = '';
    const univCat = document.getElementById('universal-room-category-select');
    if (univCat) univCat.value = '';
    const univFl = document.getElementById('universal-room-floor-select');
    if (univFl) univFl.value = '';

    document.querySelectorAll('#guests-container .guest-block').forEach((block) => {
      block.querySelectorAll('input:not([type="radio"]):not([type="checkbox"])').forEach(inp => {
        inp.value = '';
      });
      block.querySelectorAll('input[type="checkbox"]').forEach(chk => {
        chk.checked = false;
      });
      const privBox = block.querySelector('.privilege-input-container');
      if (privBox) privBox.style.display = 'none';
      const privMsg = block.querySelector('.privilege-status-msg');
      if (privMsg) {
        privMsg.textContent = '';
        privMsg.className = 'privilege-status-msg pms-text-10px fw-bold mt-1 d-none';
      }
      const gstBox = block.querySelector('.gst-fields-container');
      if (gstBox) gstBox.style.display = 'none';

      const catSel = block.querySelector('.select-room-category');
      const flSel = block.querySelector('.select-room-floor');
      const rmSel = block.querySelector('.select-room-no');
      const idTypeSel = block.querySelector('.pms-select-idtype');
      if (catSel) catSel.value = '';
      if (flSel) flSel.innerHTML = '<option value="">Select Floor</option>';
      if (rmSel) rmSel.innerHTML = '<option value="">Select Room No.</option>';
      if (idTypeSel) idTypeSel.value = '';
      setRoomFieldsLocked(block, false);

      if (typeof $ !== 'undefined' && $.fn.select2) {
        $(block).find('select.pms-table-searchable').trigger('change.select2');
      }
    });

    if (typeof calculateReservationBilling === 'function') calculateReservationBilling();
    if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
      PmsAlert.toast('Guest table data cleared.', 'info');
    }
  }

  function getChosenRoomsForSameRoom(excludeBlock) {
    const chosen = new Map();
    document.querySelectorAll('.guest-block').forEach(b => {
      if (b === excludeBlock) return;
      if (b.querySelector('.chk-same-room')?.checked) return;
      const rmSel = b.querySelector('.select-room-no');
      if (!rmSel || !rmSel.value) return;
      const val = String(rmSel.value);
      if (chosen.has(val)) return;
      const opt = rmSel.options[rmSel.selectedIndex];
      const catSel = b.querySelector('.select-room-category');
      const flSel = b.querySelector('.select-room-floor');
      chosen.set(val, {
        value: val,
        text: opt ? opt.text : ('Room ' + val),
        roomNo: opt?.dataset?.roomNo || val,
        rate: opt?.dataset?.rate || '0',
        bedding: opt?.dataset?.bedding || '',
        maxAdults: opt?.dataset?.maxAdults || '2',
        maxChildren: opt?.dataset?.maxChildren || '1',
        maxPax: opt?.dataset?.maxPax || '3',
        categoryId: catSel?.value || '',
        floorId: flSel?.value || ''
      });
    });
    return Array.from(chosen.values());
  }

  function restoreFullRoomOptionsForBlock(block) {
    const rmSel = block.querySelector('.select-room-no');
    const catSel = block.querySelector('.select-room-category');
    const flSel = block.querySelector('.select-room-floor');
    const rateInp = block.querySelector('.custom-room-rate-input');
    if (catSel) {
      catSel.disabled = false;
      catSel.value = '';
    }
    if (flSel) {
      flSel.disabled = false;
      flSel.innerHTML = '<option value="">Select Floor</option>';
    }
    if (rmSel) {
      rmSel.disabled = false;
      if (rmSel._allRoomOptionsHtml) {
        rmSel.innerHTML = rmSel._allRoomOptionsHtml;
      } else {
        rmSel.innerHTML = '<option value="" data-rate="0">Select Room No.</option>';
      }
      rmSel.value = '';
      if (typeof $ !== 'undefined' && $(rmSel).hasClass('select2-hidden-accessible')) {
        $(rmSel).trigger('change.select2');
      }
    }
    if (rateInp) {
      rateInp.disabled = false;
      rateInp.value = '';
    }
  }

  function countSelectedIndependentRooms(excludeBlock = null) {
    const ids = new Set();
    document.querySelectorAll('#guests-container .guest-block').forEach(b => {
      if (excludeBlock && b === excludeBlock) return;
      if (b.querySelector('.chk-same-room')?.checked) return;
      const rmSel = b.querySelector('.select-room-no');
      if (rmSel && rmSel.value) ids.add(String(rmSel.value));
    });
    return ids.size;
  }

  function enforceRoomSelectionQuota() {
    const roomsNeeded = Math.max(1, parseInt(document.getElementById('reserve-requested-rooms-input')?.value || '1', 10) || 1);
    const selectedCount = countSelectedIndependentRooms();
    if (selectedCount >= roomsNeeded) {
      document.querySelectorAll('#guests-container .guest-block').forEach((b, idx) => {
        if (idx === 0) return;
        const sameChk = b.querySelector('.chk-same-room');
        const rmSel = b.querySelector('.select-room-no');
        if (sameChk && !sameChk.checked && (!rmSel || !rmSel.value)) {
          sameChk.checked = true;
          syncSameRoomForBlock(b);
        }
      });
    }
    const univRaw = document.getElementById('universal-room-tariff-input')?.value?.trim() || '';
    if (univRaw !== '' && !isNaN(parseFloat(univRaw))) {
      applyUniversalRoomTariff(true);
    }
  }

  function toggleSameRoom(checkboxElem) {
    const block = checkboxElem.closest('.guest-block') || checkboxElem.closest('.section-guest-details');
    if (!block) return;

    if (checkboxElem.checked) {
      syncSameRoomForBlock(block);
    } else {
      const roomsNeeded = Math.max(1, parseInt(document.getElementById('reserve-requested-rooms-input')?.value || '1', 10) || 1);
      if (countSelectedIndependentRooms(block) >= roomsNeeded) {
        checkboxElem.checked = true;
        if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
          PmsAlert.toast(`Maximum ${roomsNeeded} room(s) allowed. Additional guests must share one of the selected rooms.`, 'warning');
        } else {
          alert(`Maximum ${roomsNeeded} room(s) allowed. Additional guests must share one of the selected rooms.`);
        }
        return;
      }
      restoreFullRoomOptionsForBlock(block);
      const banner = block.querySelector('.room-capacity-banner');
      if (banner) banner.style.display = 'none';
      const univRaw = document.getElementById('universal-room-tariff-input')?.value?.trim() || '';
      if (univRaw !== '' && !isNaN(parseFloat(univRaw))) {
        applyUniversalRoomTariff(true);
      } else {
        calculateReservationBilling();
      }
    }
  }

  function syncSameRoomForBlock(targetBlock) {
    if (!targetBlock) return;
    const catSel = targetBlock.querySelector('.select-room-category');
    const flSel = targetBlock.querySelector('.select-room-floor');
    const rmSel = targetBlock.querySelector('.select-room-no');
    const rateInp = targetBlock.querySelector('.custom-room-rate-input');
    if (!rmSel) return;

    if (!rmSel._allRoomOptionsHtml) {
      rmSel._allRoomOptionsHtml = rmSel.innerHTML;
    }

    const prevVal = rmSel.value ? String(rmSel.value) : '';
    const chosenRooms = getChosenRoomsForSameRoom(targetBlock);

    rmSel.innerHTML = '<option value="" data-rate="0">-- Choose Shared Room --</option>';
    chosenRooms.forEach(r => {
      const opt = document.createElement('option');
      opt.value = r.value;
      opt.textContent = r.text;
      opt.dataset.roomNo = r.roomNo;
      opt.dataset.rate = '0';
      opt.dataset.bedding = r.bedding;
      opt.dataset.maxAdults = r.maxAdults;
      opt.dataset.maxChildren = r.maxChildren;
      opt.dataset.maxPax = r.maxPax;
      opt.dataset.categoryId = r.categoryId;
      opt.dataset.floorId = r.floorId;
      rmSel.appendChild(opt);
    });

    rmSel.disabled = false;
    if (catSel) catSel.disabled = true;
    if (flSel) flSel.disabled = true;
    if (rateInp) {
      rateInp.value = '0';
      rateInp.disabled = true;
    }

    if (prevVal && chosenRooms.some(r => r.value === prevVal)) {
      rmSel.value = prevVal;
    } else if (chosenRooms.length === 1) {
      rmSel.value = chosenRooms[0].value;
    } else {
      rmSel.value = '';
    }

    const selOpt = rmSel.selectedIndex >= 0 ? rmSel.options[rmSel.selectedIndex] : null;
    if (selOpt && selOpt.value) {
      if (catSel && selOpt.dataset.categoryId) catSel.value = selOpt.dataset.categoryId;
      if (flSel && selOpt.dataset.floorId) flSel.value = selOpt.dataset.floorId;
    }

    if (typeof $ !== 'undefined' && $(rmSel).hasClass('select2-hidden-accessible')) {
      $(rmSel).trigger('change.select2');
    }
    calculateReservationBilling();
  }

  function setPrivilegeBlockState(block, opts = {}) {
    if (!block) return;
    const hasPriv = Boolean(opts.hasPriv);
    const privContainer = block.querySelector('.privilege-checkbox-container');
    if (!privContainer) return;

    const chkPriv = privContainer.querySelector('.chk-privilege');
    const privInput = privContainer.querySelector('.privilege-input-container');
    const labelText = privContainer.querySelector('.privilege-label-text');
    const badgeText = privContainer.querySelector('.privilege-badge-text');
    const cardLabel = privContainer.querySelector('.privilege-card-label');
    const applyBtn = privContainer.querySelector('.privilege-apply-btn');
    const cardInp = privContainer.querySelector('.privilege-card-input');
    const statusMsg = privContainer.querySelector('.privilege-status-msg');
    const rTypeSel = privContainer.querySelector('.priv-room-disc-type');
    const rValInp = privContainer.querySelector('.priv-room-disc-val');
    const fTypeSel = privContainer.querySelector('.priv-food-disc-type');
    const fValInp = privContainer.querySelector('.priv-food-disc-val');

    if (hasPriv) {
      if (chkPriv) chkPriv.checked = true;
      if (labelText) labelText.textContent = 'Has Privilege Card';
      if (badgeText) badgeText.textContent = 'Privilege Member';
      if (cardLabel) cardLabel.innerHTML = 'Privilege Card Number <span class="pms-text-rose-500">*</span>';
      if (applyBtn) {
        applyBtn.classList.remove('d-none');
        applyBtn.style.display = 'inline-flex';
      }
      if (cardInp) {
        cardInp.placeholder = 'e.g. PRV-1001';
        cardInp.dataset.mode = 'has';
        cardInp.dataset.loadedGuest = '1';
        cardInp.value = opts.privilegeNo || '';
      }
      if (privInput) privInput.style.display = 'block';
      const rType = opts.privRoomType || 'percentage';
      const rVal = parseFloat(opts.privRoomVal || 0) || 0;
      const fType = opts.privFoodType || 'percentage';
      const fVal = parseFloat(opts.privFoodVal || 0) || 0;
      if (rTypeSel) rTypeSel.value = rType;
      if (rValInp) rValInp.value = rVal;
      if (fTypeSel) fTypeSel.value = fType;
      if (fValInp) fValInp.value = fVal;

      if (rVal > 0 && typeof applyPrivilegeRoomDiscountToBilling === 'function') {
        applyPrivilegeRoomDiscountToBilling(rType, rVal, opts.privilegeNo || 'Privilege');
      } else if (opts.privilegeNo && typeof lookupPrivilegeCard === 'function') {
        lookupPrivilegeCard(cardInp || privContainer);
      }

      if (statusMsg && opts.privilegeNo) {
        statusMsg.className = 'privilege-status-msg pms-text-10px fw-bold mt-1 pms-text-emerald-700 d-block';
        statusMsg.innerHTML = `<i class="fa-solid fa-circle-check"></i> Existing Privilege Member (${opts.privilegeNo})${rVal > 0 ? ' • Room Disc: <strong>' + (rType === 'amount' ? '₹' : '') + rVal + (rType === 'percentage' ? '%' : '') + '</strong>' : ''}${fVal > 0 ? ' • Food Disc: <strong>' + (fType === 'amount' ? '₹' : '') + fVal + (fType === 'percentage' ? '%' : '') + '</strong>' : ''}`;
      }
    } else {
      if (chkPriv) chkPriv.checked = false;
      if (labelText) labelText.textContent = 'Make Privilege';
      if (badgeText) badgeText.textContent = 'New Membership';
      if (cardLabel) cardLabel.innerHTML = 'Privilege Card Number <span class="pms-text-slate-400 fw-normal">(Auto if blank)</span>';
      if (applyBtn) {
        applyBtn.classList.add('d-none');
        applyBtn.style.display = 'none';
      }
      if (cardInp) {
        cardInp.placeholder = 'Auto-generated (e.g. PRV-1001) or enter custom';
        cardInp.dataset.mode = 'make';
        delete cardInp.dataset.loadedGuest;
        cardInp.value = '';
      }
      if (rTypeSel) rTypeSel.value = 'percentage';
      if (rValInp) rValInp.value = 0;
      if (fTypeSel) fTypeSel.value = 'percentage';
      if (fValInp) fValInp.value = 0;
      if (statusMsg) {
        statusMsg.textContent = '';
        statusMsg.className = 'privilege-status-msg pms-text-10px fw-bold mt-1 d-none';
      }
      if (privInput) privInput.style.display = 'none';

      // Clear previously auto-applied privilege discount if any
      const pctInp = document.getElementById('calc-discount-percentage');
      const amtInp = document.getElementById('calc-discount-amount');
      const appliedText = document.getElementById('company-discount-applied-text');
      const noteSpan = document.getElementById('company-discount-note');
      if (noteSpan && noteSpan.textContent.includes('Privilege')) {
        if (pctInp) pctInp.value = 0;
        if (amtInp) amtInp.value = 0;
        if (appliedText) {
          appliedText.classList.add('d-none');
          appliedText.classList.remove('d-flex');
        }
        noteSpan.textContent = '';
      }
    }
  }

  function syncCompanySectionFromGuestOption(companyId) {
    const compFields = document.getElementById('section-company-fields');
    const compSelect = document.getElementById('company-select');
    const checkedRadio = document.querySelector('input[name="res_type"]:checked');
    const activeType = (checkedRadio?.dataset?.slug || checkedRadio?.value || 'new').toLowerCase();
    const cleanId = (companyId || '').toString().trim();

    if (cleanId && compSelect) {
      if (compFields) compFields.style.display = 'block';
      if (typeof initCompanySelect2 === 'function') initCompanySelect2();
      compSelect.value = cleanId;
      if (typeof $ !== 'undefined' && $.fn.select2 && $(compSelect).hasClass('select2-hidden-accessible')) {
        $(compSelect).val(cleanId).trigger('change.select2');
      }
      if (typeof toggleNewCompany === 'function') toggleNewCompany(compSelect);
    } else if (activeType !== 'company') {
      if (compSelect) {
        compSelect.value = '';
        if (typeof $ !== 'undefined' && $.fn.select2 && $(compSelect).hasClass('select2-hidden-accessible')) {
          $(compSelect).val('').trigger('change.select2');
        }
        if (typeof toggleNewCompany === 'function') toggleNewCompany(compSelect);
      }
      if (compFields) compFields.style.display = 'none';
    }
  }

  function clearGuestBlockFields(block) {
    if (!block) return;
    const histBar = block.querySelector('.regular-history-bar');
    if (histBar) {
      histBar.classList.add('d-none');
      delete histBar.dataset.guestId;
      delete histBar.dataset.guestName;
    }
    const setVal = (sel, val = '') => {
      const el = block.querySelector(sel);
      if (el) el.value = val;
    };
    const titleSel = block.querySelector('.pms-select-title');
    if (titleSel && titleSel.options.length > 0) titleSel.selectedIndex = 0;

    setVal('.guest-name-input', '');
    setVal('.guest-address-input', '');
    setVal('.guest-city-input', '');
    setVal('.guest-mobile-input', '');
    setVal('.guest-email-input', '');
    setVal('.guest-id-number', '');

    const idTypeSel = block.querySelector('.pms-select-idtype');
    if (idTypeSel) idTypeSel.value = '';

    setPrivilegeBlockState(block, { hasPriv: false });

    const chkGst = block.querySelector('.chk-has-gst');
    const gstFields = block.querySelector('.gst-fields-container');
    if (chkGst) chkGst.checked = false;
    if (gstFields) gstFields.style.display = 'none';
    setVal('.guest-company-name', '');
    setVal('.guest-company-address', '');
    setVal('.guest-company-gst', '');

    syncCompanySectionFromGuestOption('');

    const rmSel = block.querySelector('.select-room-no');
    if (rmSel && !rmSel.disabled) {
      const catSel = block.querySelector('.select-room-category');
      const flSel = block.querySelector('.select-room-floor');
      const customRateInp = block.querySelector('.custom-room-rate-input');
      const banner = block.querySelector('.room-capacity-banner');
      if (catSel) catSel.value = '';
      if (flSel) flSel.value = '';
      rmSel.value = '';
      if (customRateInp) {
        customRateInp.value = '';
        delete customRateInp.dataset.pickedFromHistory;
      }
      if (banner) banner.style.display = 'none';
    }
    if (typeof calculateReservationBilling === 'function') calculateReservationBilling();
  }

  function fillGuestBlockFromOption(block, opt) {
    if (!block) return;
    if (!opt || !opt.value) {
      clearGuestBlockFields(block);
      return;
    }

    const d = opt.dataset;
    const setExact = (sel, val) => {
      const el = block.querySelector(sel);
      if (el) el.value = (val !== undefined && val !== null) ? val : '';
    };

    const titleSel = block.querySelector('.pms-select-title');
    if (titleSel) {
      if (d.titleId) titleSel.value = d.titleId;
      else if (titleSel.options.length > 0) titleSel.selectedIndex = 0;
    }

    setExact('.guest-name-input', d.name);
    setExact('.guest-address-input', d.address);
    setExact('.guest-city-input', d.city);
    setExact('.guest-mobile-input', d.mobile);
    setExact('.guest-email-input', d.email);

    const natSel = block.querySelector('.pms-select-nationality');
    if (natSel && d.nationalityId) {
      natSel.value = d.nationalityId;
    }

    setExact('.pms-select-idtype', d.idCardTypeId);
    setExact('.guest-id-number', d.idCardNumber);

    // 1. Privilege: show existing Privilege data if present, else Make Privilege
    const hasPriv = d.hasPrivilege === '1' || Boolean((d.privilegeNo || '').trim());
    setPrivilegeBlockState(block, {
      hasPriv: hasPriv,
      privilegeNo: d.privilegeNo || '',
      privRoomType: d.privRoomType || 'percentage',
      privRoomVal: d.privRoomVal || 0,
      privFoodType: d.privFoodType || 'percentage',
      privFoodVal: d.privFoodVal || 0
    });

    // 2. Personal / Guest GST: strictly separate from Corporate Company
    const chkGst = block.querySelector('.chk-has-gst');
    const gstFields = block.querySelector('.gst-fields-container');
    const hasPersonalGst = d.hasGst === '1';
    if (chkGst) chkGst.checked = hasPersonalGst;
    if (gstFields) {
      gstFields.classList.remove('d-none');
      gstFields.style.display = hasPersonalGst ? 'flex' : 'none';
    }
    setExact('.guest-company-name', hasPersonalGst ? d.companyName : '');
    setExact('.guest-company-address', hasPersonalGst ? d.companyAddress : '');
    setExact('.guest-company-gst', hasPersonalGst ? d.companyGst : '');

    // 2b. Corporate Company: populate #company-select, preview card & discounts if guest belongs to a company
    syncCompanySectionFromGuestOption(d.companyId || '');

    // 3. Auto-fill last Room Category & Plan only (keep Floor & Room No. empty when selecting Regular guest)
    const rmSel = block.querySelector('.select-room-no');
    if (rmSel && !rmSel.disabled) {
      const assignGrid = block.querySelector('.room-assignment-grid');
      const unassignNotice = block.querySelector('.unassigned-room-notice');
      if (assignGrid && assignGrid.classList.contains('d-none')) {
        assignGrid.classList.remove('d-none');
        if (unassignNotice) unassignNotice.classList.add('d-none');
      }

      const catSel = block.querySelector('.select-room-category');
      const flSel = block.querySelector('.select-room-floor');
      const customRateInp = block.querySelector('.custom-room-rate-input');
      const banner = block.querySelector('.room-capacity-banner');

      if (catSel && d.lastCategoryId) {
        catSel.value = d.lastCategoryId;
        if (typeof onCategoryChange === 'function') onCategoryChange(catSel);
      } else {
        if (catSel) catSel.value = '';
        if (flSel) flSel.value = '';
        rmSel.value = '';
        if (banner) banner.style.display = 'none';
      }

      // Explicitly keep Floor, Room No. & Room Tariff empty for Regular guest selection
      if (flSel) flSel.value = '';
      rmSel.value = '';
      if (customRateInp) customRateInp.value = '';
      if (typeof checkRoomAvailabilityConflict === 'function') checkRoomAvailabilityConflict(block);

      if (d.lastPlanId && typeof $ !== 'undefined' && $('#plan-id-select').length) {
        $('#plan-id-select').val(String(d.lastPlanId)).trigger('change');
      }
    }

    if (typeof calculateReservationBilling === 'function') {
      calculateReservationBilling();
    }

    const displayName = d.fullname || d.name || d.mobile || 'Guest';
    loadRegularGuestHistoryForScope(opt.value, displayName, block, true);
  }

  window.pmsGuestHistoryCache = window.pmsGuestHistoryCache || {};

  function escapeHistHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, function(m) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
    });
  }

  function renderRegularHistoryModalContent(data, fallbackName) {
    const titleEl = document.getElementById('reg-hist-modal-title');
    const subEl = document.getElementById('reg-hist-modal-subtitle');
    const visitsEl = document.getElementById('reg-hist-stat-visits');
    const nightsEl = document.getElementById('reg-hist-stat-nights');
    const lastRateEl = document.getElementById('reg-hist-stat-lastrate');
    const lastDateEl = document.getElementById('reg-hist-stat-lastdate');
    const emptyEl = document.getElementById('reg-hist-empty');
    const wrapEl = document.getElementById('reg-hist-table-wrap');
    const tbody = document.getElementById('reg-hist-tbody');

    const stays = Array.isArray(data?.stays) ? data.stays : [];
    const gName = data?.guest?.name || fallbackName || 'Regular Guest';
    const gMob = data?.guest?.mobile || '';

    if (titleEl) titleEl.textContent = `Previous Stay History — ${gName}`;
    if (subEl) subEl.textContent = gMob ? `Mobile: ${gMob} • Past stays, nightly tariff & duration` : 'Past check-ins, room rates & stay duration';
    if (visitsEl) visitsEl.textContent = String(data?.total_stays ?? stays.length);
    if (nightsEl) {
      const tn = Number(data?.total_nights ?? stays.reduce((acc, s) => acc + (Number(s.total_nights) || 0), 0));
      nightsEl.textContent = `${tn} Night${tn === 1 ? '' : 's'}`;
    }

    const latest = stays[0] || null;
    if (lastRateEl) {
      lastRateEl.textContent = latest ? `₹ ${Number(latest.room_rate || 0).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 })}` : '₹ 0';
    }
    if (lastDateEl) {
      lastDateEl.textContent = latest ? (latest.checkin_date || '-') : '-';
    }

    if (!stays.length) {
      if (emptyEl) emptyEl.classList.remove('d-none');
      if (wrapEl) wrapEl.classList.add('d-none');
      if (tbody) tbody.innerHTML = '';
      return;
    }

    if (emptyEl) emptyEl.classList.add('d-none');
    if (wrapEl) wrapEl.classList.remove('d-none');

    const statusBadgeClass = (st) => {
      const s = String(st || '').toLowerCase();
      if (s.includes('out') || s.includes('settle')) return 'pms-bg-slate-100 pms-text-slate-700 pms-border-slate-300';
      if (s.includes('in')) return 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200';
      if (s.includes('cancel') || s.includes('no show')) return 'pms-bg-rose-50 pms-text-rose-700 pms-border-rose-200';
      return 'pms-bg-indigo-50 pms-text-indigo-700 pms-border-indigo-200';
    };

    if (tbody) {
      tbody.innerHTML = stays.map((st, idx) => {
        const nightsNum = Number(st.total_nights || 1);
        const rateNum = Number(st.room_rate || 0);
        const payableNum = Number(st.payable_amount || st.total_amount || 0);
        const tariffHtml = st.tariff_note
          ? `<div class="pms-text-10px pms-text-amber-700 fw-semibold pms-mt-0-5">${escapeHistHtml(st.tariff_note)}</div>`
          : '';
        const catPlan = [st.category_name, st.plan_name].filter(Boolean).join(' • ');
        const compLine = st.company_name
          ? `<div class="pms-text-10px pms-text-emerald-700 fw-semibold pms-mt-0-5"><i class="fa-solid fa-building pms-mr-0-5"></i> ${escapeHistHtml(st.company_name)}</div>`
          : '';
        return `
          <tr class="pms-hover-bg-indigo-50-30 pms-transition-colors">
            <td class="pms-px-3 pms-py-2-5 align-top">
              <div class="fw-bold pms-text-slate-800">${idx + 1}</div>
              <div class="pms-text-10px font-monospace pms-text-slate-400">${escapeHistHtml(st.reserve_id || '')}</div>
            </td>
            <td class="pms-px-3 pms-py-2-5 align-top">
              <div class="fw-bold pms-text-slate-900">${escapeHistHtml(st.checkin_date || '-')}</div>
              ${st.checkin_time ? `<div class="pms-text-10px pms-text-slate-500">${escapeHistHtml(st.checkin_time)}</div>` : ''}
            </td>
            <td class="pms-px-3 pms-py-2-5 align-top">
              <div class="fw-bold pms-text-slate-900">${escapeHistHtml(st.checkout_date || '-')}</div>
              ${st.checkout_time ? `<div class="pms-text-10px pms-text-slate-500">${escapeHistHtml(st.checkout_time)}</div>` : ''}
            </td>
            <td class="pms-px-3 pms-py-2-5 text-center align-top">
              <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200">
                ${nightsNum} Night${nightsNum === 1 ? '' : 's'}
              </span>
            </td>
            <td class="pms-px-3 pms-py-2-5 align-top">
              <div class="fw-bold pms-text-slate-900">${escapeHistHtml(st.room_number || 'Unassigned')}</div>
              ${catPlan ? `<div class="pms-text-10px pms-text-slate-500">${escapeHistHtml(catPlan)}</div>` : ''}
              ${compLine}
            </td>
            <td class="pms-px-3 pms-py-2-5 text-end align-top font-monospace">
              <div class="fw-bold pms-text-emerald-700">₹ ${rateNum.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</div>
              ${tariffHtml}
            </td>
            <td class="pms-px-3 pms-py-2-5 text-end align-top font-monospace fw-bold pms-text-slate-900">
              ₹ ${payableNum.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
            </td>
            <td class="pms-px-3 pms-py-2-5 text-center align-top">
              <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold border ${statusBadgeClass(st.status)}">
                ${escapeHistHtml(st.status || 'Confirmed')}
              </span>
            </td>
            <td class="pms-px-3 pms-py-2-5 text-center align-middle">
              <button type="button"
                      onclick="pickUpTariffFromHistory(${idx})"
                      title="Pick up room tariff ₹ ${rateNum.toLocaleString('en-IN')}"
                      style="display:inline-flex; align-items:center; gap:5px; padding:5px 10px; border-radius:8px; border:1px solid #4f46e5; background:#eef2ff; color:#4338ca; font-size:11px; font-weight:800; cursor:pointer; white-space:nowrap;">
                <i class="fa-solid fa-hand-pointer"></i> Pick Up
              </button>
            </td>
          </tr>
        `;
      }).join('');
    }
  }

  function showRegularGuestHistoryModalSkeleton(guestName) {
    const modal = document.getElementById('pms-regular-history-modal');
    if (!modal) return;
    if (modal.parentNode !== document.body) document.body.appendChild(modal);
    const titleEl = document.getElementById('reg-hist-modal-title');
    if (titleEl) titleEl.textContent = `Previous Stay History — ${guestName || 'Guest'}`;
    document.getElementById('reg-hist-loading')?.classList.remove('d-none');
    document.getElementById('reg-hist-empty')?.classList.add('d-none');
    document.getElementById('reg-hist-table-wrap')?.classList.add('d-none');
    modal.classList.add('is-open');
    modal.style.display = 'flex';
  }

  function openRegularGuestHistoryPopupWithData(data, fallbackName, scopeEl = null) {
    const modal = document.getElementById('pms-regular-history-modal');
    if (!modal) return;
    if (modal.parentNode !== document.body) document.body.appendChild(modal);
    window.pmsCurrentHistoryData = data;
    if (scopeEl) window.pmsActiveHistoryScopeEl = scopeEl;
    document.getElementById('reg-hist-loading')?.classList.add('d-none');
    renderRegularHistoryModalContent(data, fallbackName);
    modal.classList.add('is-open');
    modal.style.display = 'flex';
  }

  function pickUpTariffFromHistory(stayIdx) {
    const stays = window.pmsCurrentHistoryData?.stays;
    if (!Array.isArray(stays) || !stays[stayIdx]) return;
    const stay = stays[stayIdx];
    const rateVal = Number(stay.room_rate || 0);

    // Case 1: Arrivals Assign Room page (#assign-room-rate-input)
    const assignRateInp = document.getElementById('assign-room-rate-input');
    if (assignRateInp) {
      assignRateInp.value = Math.round(rateVal);
      assignRateInp.dataset.pickedFromHistory = '1';
      if (typeof onAssignRateOrPlanChange === 'function') onAssignRateOrPlanChange();
      closeRegularGuestHistoryPopup();
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast('Room tariff set to ₹' + Math.round(rateVal).toLocaleString('en-IN'), 'success');
      }
      return;
    }

    // Case 2: Front Office Guest Check-In / Reservation modal (.guest-block .custom-room-rate-input)
    const scopeEl = window.pmsActiveHistoryScopeEl;
    const guestBlock = (scopeEl && scopeEl.closest)
      ? (scopeEl.closest('.guest-block') || document.querySelector('#reserve-modal .guest-block'))
      : document.querySelector('#reserve-modal .guest-block');
    const customRateInp = guestBlock ? guestBlock.querySelector('.custom-room-rate-input') : null;
    if (customRateInp) {
      customRateInp.value = rateVal;
      customRateInp.dataset.pickedFromHistory = '1';
      onCustomRoomRateChange(customRateInp);
    }

    closeRegularGuestHistoryPopup();
    if (typeof PmsAlert !== 'undefined') {
      PmsAlert.toast('Room tariff set to ₹' + rateVal.toLocaleString('en-IN'), 'success');
    }
  }

  function closeRegularGuestHistoryPopup() {
    const modal = document.getElementById('pms-regular-history-modal');
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.style.display = 'none';
  }

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      const modal = document.getElementById('pms-regular-history-modal');
      if (modal && modal.classList.contains('is-open')) {
        closeRegularGuestHistoryPopup();
      }
    }
  });

  function updateRegularHistoryBar(scopeEl, guestId, guestName, data) {
    if (!scopeEl) return;
    const bar = scopeEl.querySelector('.regular-history-bar');
    if (!bar) return;
    bar.dataset.guestId = String(guestId || '');
    bar.dataset.guestName = String(guestName || '');
    bar.classList.remove('d-none');
    const summaryEl = bar.querySelector('.regular-history-summary span');
    const stays = Array.isArray(data?.stays) ? data.stays : [];
    if (!stays.length) {
      if (summaryEl) summaryEl.textContent = 'No previous stays found in history.';
      return;
    }
    const latest = stays[0];
    const lastRate = `₹${Number(latest.room_rate || 0).toLocaleString('en-IN', { maximumFractionDigits: 0 })}/nt`;
    const nightsStr = `${latest.total_nights}N`;
    if (summaryEl) {
      summaryEl.textContent = `Previous Stays: ${stays.length} • Last: ${latest.checkin_date} (${nightsStr} @ ${lastRate})`;
    }
  }

  function openRegularGuestHistoryFromBlock(btnEl) {
    const bar = btnEl?.closest('.regular-history-bar');
    const scopeEl = btnEl?.closest('.section-regular-search') || btnEl?.closest('#assign-regular-box') || btnEl?.closest('.guest-block');
    const guestId = bar?.dataset?.guestId || scopeEl?.querySelector('.regular-guest-select, #assign-regular-guest-select')?.value;
    const guestName = bar?.dataset?.guestName || 'Regular Guest';
    if (!guestId) return;
    loadRegularGuestHistoryForScope(guestId, guestName, scopeEl, true, true);
  }

  function loadRegularGuestHistoryForScope(guestId, guestName, scopeEl, autoOpenIfFound = true, forceOpenEmpty = false) {
    if (!guestId || !window.pmsGuestHistoryRoute) return;
    if (scopeEl) window.pmsActiveHistoryScopeEl = scopeEl;
    const cacheKey = String(guestId);
    const bar = scopeEl ? scopeEl.querySelector('.regular-history-bar') : null;
    if (bar) {
      bar.dataset.guestId = cacheKey;
      bar.dataset.guestName = guestName || 'Regular Guest';
      bar.classList.remove('d-none');
      const summaryEl = bar.querySelector('.regular-history-summary span');
      if (summaryEl) summaryEl.textContent = 'Loading previous stay history...';
    }

    if (window.pmsGuestHistoryCache[cacheKey]) {
      const cached = window.pmsGuestHistoryCache[cacheKey];
      updateRegularHistoryBar(scopeEl, guestId, guestName, cached);
      if ((autoOpenIfFound && (cached.stays?.length || 0) > 0) || forceOpenEmpty) {
        openRegularGuestHistoryPopupWithData(cached, guestName, scopeEl);
      }
      return;
    }

    if (forceOpenEmpty) {
      showRegularGuestHistoryModalSkeleton(guestName);
    }

    const url = window.pmsGuestHistoryRoute.replace('__ID__', encodeURIComponent(cacheKey));
    fetch(url, { headers: { 'Accept': 'application/json' } })
      .then(r => r.json())
      .then(data => {
        if (!data || !data.success) return;
        window.pmsGuestHistoryCache[cacheKey] = data;
        updateRegularHistoryBar(scopeEl, guestId, guestName, data);
        if ((autoOpenIfFound && (data.stays?.length || 0) > 0) || forceOpenEmpty) {
          openRegularGuestHistoryPopupWithData(data, guestName, scopeEl);
        }
      })
      .catch(err => {
        console.error('Guest history load failed:', err);
        if (bar) {
          const summaryEl = bar.querySelector('.regular-history-summary span');
          if (summaryEl) summaryEl.textContent = 'Unable to load previous stay history.';
        }
      });
  }

  function pmsGuestOptionMatcher(params, data) {
    if (!params.term || !params.term.trim()) return data;
    if (typeof data.text === 'undefined') return null;
    const term = params.term.toLowerCase().trim();
    const el = data.element;
    const blob = [
      data.text || '',
      el ? (el.getAttribute('data-mobile') || '') : '',
      el ? (el.getAttribute('data-fullname') || '') : '',
      el ? (el.getAttribute('data-name') || '') : '',
      el ? (el.getAttribute('data-city') || '') : '',
      el ? (el.getAttribute('data-id-card-number') || '') : ''
    ].join(' ').toLowerCase();
    if (blob.includes(term)) return data;
    const termDigits = term.replace(/\D+/g, '');
    if (termDigits.length >= 3) {
      const mobDigits = (el ? (el.getAttribute('data-mobile') || '') : data.text).replace(/\D+/g, '');
      const idDigits = (el ? (el.getAttribute('data-id-card-number') || '') : '').replace(/\D+/g, '');
      if (mobDigits.includes(termDigits) || idDigits.includes(termDigits)) return data;
    }
    return null;
  }

  function initRegularGuestSelect2(scopeEl = document) {
    if (typeof $ === 'undefined' || !$.fn || !$.fn.select2) return;
    const modalParent = $('#reserve-modal').length ? $('#reserve-modal') : undefined;

    $(scopeEl).find('.regular-guest-select').each(function() {
      const $sel = $(this);
      if ($sel.hasClass('select2-hidden-accessible')) {
        $sel.next('.select2-container').css('width', '100%');
        return;
      }

      $sel.select2({
        width: '100%',
        placeholder: '-- Search Mobile Number or Guest Name --',
        allowClear: true,
        dropdownParent: modalParent,
        matcher: pmsGuestOptionMatcher,
        templateResult: function(item) {
          if (!item.id) return item.text;
          const el = item.element;
          const mob = (el && el.getAttribute('data-mobile')) || '';
          const fullName = (el && el.getAttribute('data-fullname')) || '';
          const lastStatus = (el && el.getAttribute('data-last-status')) || '';
          const mobHtml = mob
            ? `<div class="reg-opt-mob" style="font-family:monospace;font-weight:700;font-size:12px;">${mob}${lastStatus ? ' <span style="font-family:sans-serif;font-size:10px;opacity:0.75;font-weight:600;">• ' + lastStatus + '</span>' : ''}</div>`
            : `<div class="reg-opt-mob reg-opt-muted" style="font-size:12px;font-weight:700;">No Mobile${lastStatus ? ' <span style="font-size:10px;opacity:0.75;font-weight:600;">• ' + lastStatus + '</span>' : ''}</div>`;
          const nameHtml = fullName
            ? `<div class="reg-opt-name" style="font-size:11px;margin-top:1px;">${fullName}</div>`
            : '';
          return $(`<div class="reg-opt-wrap" style="line-height:1.25;padding:2px 0;">${mobHtml}${nameHtml}</div>`);
        },
        templateSelection: function(item) {
          if (!item.id) return item.text;
          const el = item.element;
          const mob = (el && el.getAttribute('data-mobile')) || '';
          const fullName = (el && el.getAttribute('data-fullname')) || '';
          if (mob && fullName) return mob + ' — ' + fullName;
          return mob || fullName || item.text;
        }
      }).on('change', function() {
        const block = this.closest('.guest-block') || this.closest('.section-guest-details');
        const opt = this.options[this.selectedIndex];
        if (block) {
          fillGuestBlockFromOption(block, opt);
          return;
        }
        // Top 50% Regular Guest Search Card: update history preview bar
        const card = this.closest('#section-regular-search-card');
        if (card) {
          const histBar = card.querySelector('.regular-history-bar');
          const histSummary = card.querySelector('.regular-history-summary');
          if (histBar && histSummary && opt && opt.value) {
            const stays = Number(opt.getAttribute('data-stays-count') || 0);
            const lastRoom = opt.getAttribute('data-last-room') || '';
            const lastDate = opt.getAttribute('data-last-date') || '';
            const fullName = opt.getAttribute('data-fullname') || 'Guest';
            histBar.dataset.guestId = opt.value;
            histBar.dataset.guestName = fullName;
            histSummary.textContent = stays > 0
              ? `${stays} previous stay(s)${lastRoom ? ' • Last: ' + lastRoom : ''}${lastDate ? ' (' + lastDate + ')' : ''}`
              : 'No previous stay history yet';
            histBar.classList.remove('d-none');
          } else if (histBar) {
            histBar.classList.add('d-none');
          }
        }
      });

      if (!this._allRegularGuestOptions) {
        this._allRegularGuestOptions = Array.from(this.options).map(o => o.cloneNode(true));
      }
    });

    $(scopeEl).find('.regular-company-filter').each(function() {
      const $cf = $(this);
      if ($cf.hasClass('select2-hidden-accessible')) {
        $cf.next('.select2-container').css('width', '100%');
        return;
      }

      $cf.select2({
        width: '100%',
        placeholder: '-- All Companies & Businesses --',
        allowClear: true,
        dropdownParent: modalParent
      }).on('change', function() {
        const block = this.closest('.section-regular-search') || this.closest('.guest-block') || this.closest('.section-guest-details');
        if (!block) return;
        const guestSel = block.querySelector('.regular-guest-select');
        if (!guestSel) return;
        if (!guestSel._allRegularGuestOptions) {
          guestSel._allRegularGuestOptions = Array.from(guestSel.options).map(o => o.cloneNode(true));
        }

        const val = (this.value || '').trim();
        const isComp = val.startsWith('comp:');
        const isGst = val.startsWith('gst:');
        const targetId = isComp ? val.slice(5) : (isGst ? val.slice(4) : '');

        guestSel.innerHTML = '';
        guestSel._allRegularGuestOptions.forEach(origOpt => {
          if (!origOpt.value) {
            guestSel.appendChild(origOpt.cloneNode(true));
            return;
          }
          if (!val) {
            guestSel.appendChild(origOpt.cloneNode(true));
          } else if (isComp && String(origOpt.getAttribute('data-company-id') || '') === targetId) {
            guestSel.appendChild(origOpt.cloneNode(true));
          } else if (isGst && String(origOpt.getAttribute('data-gst-key') || '') === targetId) {
            guestSel.appendChild(origOpt.cloneNode(true));
          }
        });

        $(guestSel).val('').trigger('change.select2');
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function() {
    initRegularGuestSelect2(document);
  });

  function searchRegularGuest(btnElem) {
    const block = btnElem.closest('.guest-block') || btnElem.closest('.section-guest-details');
    if (!block) return;
    const phoneInput = block.querySelector('.regular-search-input');
    const phone = phoneInput ? phoneInput.value.trim() : '';
    if (!phone) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast('Please enter a mobile number to lookup regular guest!', 'error');
      } else {
        alert('Please enter a mobile number to lookup regular guest!');
      }
      return;
    }

    const origBtnHtml = btnElem.innerHTML;
    btnElem.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Searching...';
    btnElem.disabled = true;

    fetch("{{ route('frontoffice.guest.search') }}?mobile=" + encodeURIComponent(phone))
      .then(res => res.json())
      .then(data => {
        btnElem.innerHTML = origBtnHtml;
        btnElem.disabled = false;

        if (data.success && data.guest) {
          const g = data.guest;
          const nameInp = block.querySelector('.guest-name-input');
          const addrInp = block.querySelector('.guest-address-input');
          const cityInp = block.querySelector('.guest-city-input');
          const mobInp = block.querySelector('.guest-mobile-input');
          const emailInp = block.querySelector('.guest-email-input');
          const idInp = block.querySelector('.guest-id-number');
          const titleSel = block.querySelector('.pms-select-title');
          const natSel = block.querySelector('.pms-select-nationality');
          const idTypeSel = block.querySelector('.pms-select-idtype');
          if (nameInp && g.name) nameInp.value = g.name;
          if (addrInp && g.address) addrInp.value = g.address;
          if (cityInp && g.city) cityInp.value = g.city;
          if (mobInp && g.mobile) mobInp.value = g.mobile;
          if (emailInp && g.email) emailInp.value = g.email;
          if (idInp && g.id_card_number) idInp.value = g.id_card_number;
          if (titleSel && g.title_id) titleSel.value = g.title_id;
          if (natSel && g.nationality_id) natSel.value = g.nationality_id;
          if (idTypeSel && g.id_card_type_id) idTypeSel.value = g.id_card_type_id;

          if (typeof PmsAlert !== 'undefined') {
            PmsAlert.toast('Regular guest profile loaded for ' + g.name, 'success');
          } else {
            alert('Regular guest profile loaded for ' + g.name);
          }
        } else {
          const mobInp = block.querySelector('.guest-mobile-input');
          if (mobInp) mobInp.value = phone;
          if (typeof PmsAlert !== 'undefined') {
            PmsAlert.toast('No prior profile found. New guest details can be entered.', 'info');
          } else {
            alert('No prior profile found.');
          }
        }
      })
      .catch(err => {
        btnElem.innerHTML = origBtnHtml;
        btnElem.disabled = false;
        console.error('Guest search error:', err);
      });
  }

  function toggleResType() {
    const checkedRadio = document.querySelector('input[name="res_type"]:checked');
    if (!checkedRadio) return;
    const type = (checkedRadio.dataset.slug || checkedRadio.value || 'new').toLowerCase();
    const compFields = document.getElementById('section-company-fields');
    const labels = document.querySelectorAll('input[name="res_type"]');
    
    labels.forEach(radio => {
      if (radio.parentElement) {
        if (radio.checked) {
          radio.parentElement.style.background = '#eef2ff';
          radio.parentElement.style.borderColor = '#c7d2fe';
          radio.parentElement.style.color = '#4f46e5';
        } else {
          radio.parentElement.style.background = 'transparent';
          radio.parentElement.style.borderColor = 'transparent';
          radio.parentElement.style.color = '#64748b';
        }
      }
    });

    const compSelEl = document.getElementById('company-select');
    const keepRegularCompany = (type === 'regular' && compSelEl && String(compSelEl.value || '').trim() !== '');

    if (compFields) {
      if (type === 'company' || keepRegularCompany) {
        compFields.classList.remove('d-none');
        compFields.style.display = 'block';
      } else {
        compFields.classList.add('d-none');
        compFields.style.display = 'none';
      }
    }

    const regSearchCard = document.getElementById('section-regular-search-card');
    if (regSearchCard) {
      if (type === 'regular') {
        regSearchCard.classList.remove('d-none');
        regSearchCard.style.display = 'flex';
        try { initRegularGuestSelect2(regSearchCard); } catch (e) { console.error(e); }
      } else {
        regSearchCard.classList.add('d-none');
        regSearchCard.style.display = 'none';
      }
    }

    try {
      if (type === 'company' || keepRegularCompany) {
        applyCompanyDiscountFromSelect();
      } else {
        const noticeWrap = document.getElementById('company-discount-applied-text');
        if (noticeWrap) noticeWrap.style.display = 'none';
        const foodAdvInp = document.getElementById('company-food-advance-input');
        if (foodAdvInp) foodAdvInp.value = '';
        const faCard = document.getElementById('calc-food-advance-card');
        if (faCard) faCard.style.display = 'none';
        const foodDiscCard = document.getElementById('company-food-discount-card');
        if (foodDiscCard) foodDiscCard.classList.add('d-none');
        if (typeof refreshPlanSelectDisplay === 'function') refreshPlanSelectDisplay();
        calculateReservationBilling();
      }
    } catch (e) {
      console.error('toggleResType billing sync error:', e);
    }

    const guestBlocks = document.querySelectorAll('.guest-block');
    guestBlocks.forEach(block => {
      const regSearch = block.querySelector('.section-regular-search');
      const privContainer = block.querySelector('.privilege-checkbox-container');
      const privInput = block.querySelector('.privilege-input-container');
      const chkPriv = block.querySelector('.chk-privilege');
      const gstContainer = block.querySelector('.guest-gst-container');
      
      if (regSearch) {
        regSearch.style.display = (type === 'regular') ? 'block' : 'none';
        if (type === 'regular') {
          initRegularGuestSelect2(block);
        }
      }
      
      // Has GST: Always kept independent & separate from Corporate/Company selection
      if (gstContainer) {
        gstContainer.style.display = 'flex';
      }

      if (type === 'company') {
        initCompanySelect2();
      }

      if (privContainer) {
        const labelText = privContainer.querySelector('.privilege-label-text');
        const badgeText = privContainer.querySelector('.privilege-badge-text');
        const cardLabel = privContainer.querySelector('.privilege-card-label');
        const applyBtn = privContainer.querySelector('.privilege-apply-btn');
        const cardInp = privContainer.querySelector('.privilege-card-input');
        const statusMsg = privContainer.querySelector('.privilege-status-msg');

        privContainer.style.display = 'flex';

        if (type === 'privilege') {
          privContainer.style.order = '-1';
          if (labelText) labelText.textContent = 'Has Privilege Card';
          if (badgeText) badgeText.textContent = 'Privilege Member';
          if (cardLabel) cardLabel.innerHTML = 'Privilege Card Number <span class="pms-text-rose-500">*</span>';
          if (applyBtn) {
            applyBtn.classList.remove('d-none');
            applyBtn.style.display = 'inline-flex';
          }
          if (cardInp) {
            cardInp.placeholder = 'e.g. PRV-1001';
            cardInp.dataset.mode = 'has';
          }
          if (chkPriv) chkPriv.checked = true;
          if (privInput) privInput.style.display = 'block';
        } else if (cardInp && cardInp.dataset.loadedGuest === '1' && chkPriv && chkPriv.checked) {
          privContainer.style.order = '0';
          if (labelText) labelText.textContent = 'Has Privilege Card';
          if (badgeText) badgeText.textContent = 'Privilege Member';
          if (privInput) privInput.style.display = 'block';
        } else {
          privContainer.style.order = '0';
          if (labelText) labelText.textContent = 'Make Privilege';
          if (badgeText) badgeText.textContent = 'New Membership';
          if (cardLabel) cardLabel.innerHTML = 'Privilege Card Number <span class="pms-text-slate-400 fw-normal">(Auto if blank)</span>';
          if (applyBtn) {
            applyBtn.classList.add('d-none');
            applyBtn.style.display = 'none';
          }
          if (cardInp) {
            cardInp.placeholder = 'Auto-generated (e.g. PRV-1001) or enter custom';
            cardInp.dataset.mode = 'make';
          }
          if (statusMsg) statusMsg.classList.add('d-none');
          if (privInput) privInput.style.display = (chkPriv && chkPriv.checked) ? 'block' : 'none';
        }
      }
    });
  }

  function togglePrivilegeInput(checkboxElem) {
    const checkedRadio = document.querySelector('input[name="res_type"]:checked');
    const type = (checkedRadio?.dataset?.slug || checkedRadio?.value || 'new').toLowerCase();
    const block = checkboxElem.closest('.guest-block');
    if (!block) return;
    const privInput = block.querySelector('.privilege-input-container');
    
    if (privInput) {
      privInput.classList.remove('d-none');
      if (type === 'privilege') {
        privInput.style.display = 'block';
      } else {
        privInput.style.display = checkboxElem.checked ? 'block' : 'none';
      }
    }

    if (checkboxElem.checked && type === 'privilege') {
      const codeInp = block.querySelector('.privilege-card-input');
      const mobInp = block.querySelector('input[name="mobile"]');
      if (codeInp && !codeInp.value && mobInp && mobInp.value) {
        lookupPrivilegeCard(codeInp);
      }
    }
  }

  function toggleHasGstInput(checkboxElem) {
    const block = checkboxElem.closest('.guest-block');
    if (!block) return;
    const gstFields = block.querySelector('.gst-fields-container');
    if (gstFields) {
      gstFields.classList.remove('d-none');
      gstFields.style.display = checkboxElem.checked ? 'block' : 'none';
      if (!checkboxElem.checked) {
        gstFields.querySelectorAll('input').forEach(i => i.value = '');
      }
    }
  }
  window.toggleHasGstInput = toggleHasGstInput;
  window.toggleGuestGstFields = toggleHasGstInput;

  let privLookupTimer = null;
  function handlePrivilegeCodeInput(inputEl) {
    if (inputEl?.dataset?.mode === 'make') return;
    clearTimeout(privLookupTimer);
    const code = inputEl.value.trim();
    if (code.length >= 3) {
      privLookupTimer = setTimeout(() => {
        lookupPrivilegeCard(inputEl);
      }, 500);
    }
  }

  function lookupPrivilegeCard(elem) {
    const block = elem.closest('.guest-block') || document.querySelector('.guest-block');
    if (!block) return;
    const inputEl = block.querySelector('.privilege-card-input') || block.querySelector('input[name="privilege_card_no"]');
    const code = inputEl ? inputEl.value.trim() : '';
    const mobileInp = block.querySelector('input[name="mobile"]');
    const mobile = mobileInp ? mobileInp.value.trim() : '';
    const statusMsg = block.querySelector('.privilege-status-msg');

    if (!code && !mobile) {
      if (statusMsg) {
        statusMsg.className = 'privilege-status-msg pms-text-10px fw-bold mt-1 pms-text-amber-700 d-block';
        statusMsg.textContent = 'Please enter a Privilege Number or Mobile number to search.';
      }
      return;
    }

    if (statusMsg) {
      statusMsg.className = 'privilege-status-msg pms-text-10px fw-bold mt-1 pms-text-slate-500 d-block';
      statusMsg.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Checking Privilege Card...';
    }

    fetch(`{{ route('frontoffice.reserve.lookup-privilege', [], false) }}?code=${encodeURIComponent(code)}&mobile=${encodeURIComponent(mobile)}`, {
      headers: { 'Accept': 'application/json' }
    })
    .then(res => res.json())
    .then(res => {
      if (res.success && res.data) {
        const d = res.data;
        if (inputEl) inputEl.value = d.privilege_number;

        const nameInp = block.querySelector('input[name="guest_name"]');
        if (nameInp && !nameInp.value && d.guest_name) {
          nameInp.value = d.guest_name;
        }
        if (mobileInp && !mobileInp.value && d.guest_phone) {
          mobileInp.value = d.guest_phone;
        }

        const rTypeSel = block.querySelector('.priv-room-disc-type');
        const rValInp = block.querySelector('.priv-room-disc-val');
        const fTypeSel = block.querySelector('.priv-food-disc-type');
        const fValInp = block.querySelector('.priv-food-disc-val');

        if (rTypeSel) rTypeSel.value = d.room_discount_type || 'percentage';
        if (rValInp) rValInp.value = d.room_discount_value || 0;
        if (fTypeSel) fTypeSel.value = d.food_discount_type || 'percentage';
        if (fValInp) fValInp.value = d.food_discount_value || 0;

        try {
          applyPrivilegeRoomDiscountToBilling(d.room_discount_type, d.room_discount_value, d.privilege_number);
        } catch (billErr) {
          console.error('Privilege billing apply warning:', billErr);
        }

        const rDiscLabel = `${d.room_discount_type === 'amount' ? '₹' : ''}${d.room_discount_value || 0}${d.room_discount_type === 'percentage' ? '%' : ''}`;
        const fDiscLabel = `${d.food_discount_type === 'amount' ? '₹' : ''}${d.food_discount_value || 0}${d.food_discount_type === 'percentage' ? '%' : ''}`;

        if (statusMsg) {
          statusMsg.className = 'privilege-status-msg pms-text-10px fw-bold mt-1 pms-text-emerald-700 d-block';
          statusMsg.innerHTML = `<i class="fa-solid fa-circle-check"></i> Verified: <strong>${escapeHtml(d.guest_name || '')}</strong> • Room: <strong>${rDiscLabel}</strong> &bull; Food: <strong>${fDiscLabel}</strong>`;
        }

        const appliedMsg = `Privilege Card (${d.privilege_number}) applied! Room Discount: ${rDiscLabel}, Food Discount: ${fDiscLabel}`;
        if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
          PmsAlert.toast(appliedMsg, 'success');
        } else {
          alert(appliedMsg);
        }
      } else {
        const errText = res.message || 'Privilege Card not found or inactive.';
        if (statusMsg) {
          statusMsg.className = 'privilege-status-msg pms-text-10px fw-bold mt-1 pms-text-rose-600 d-block';
          statusMsg.innerHTML = `<i class="fa-solid fa-triangle-exclamation"></i> ${errText}`;
        }
        if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
          PmsAlert.toast(errText, 'error');
        }
      }
    })
    .catch((err) => {
      console.error('Privilege lookup error:', err);
      if (statusMsg) {
        statusMsg.className = 'privilege-status-msg pms-text-10px fw-bold mt-1 pms-text-rose-600 d-block';
        statusMsg.textContent = 'Could not verify privilege card.';
      }
      if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
        PmsAlert.toast('Could not verify privilege card.', 'error');
      }
    });
  }

  function applyPrivilegeRoomDiscountToBilling(type, value, privNo) {
    const form = document.getElementById('reservation-form');
    if (!form) return;

    if (type === 'amount') {
      const amtRadio = form.querySelector('input[name="discount_type"][value="amount"]');
      if (amtRadio) amtRadio.checked = true;
      if (typeof onDiscountTypeChange === 'function') onDiscountTypeChange('amount');
      const amtInp = document.getElementById('calc-discount-amount');
      if (amtInp) amtInp.value = value;
    } else {
      const pctRadio = form.querySelector('input[name="discount_type"][value="percentage"]');
      if (pctRadio) pctRadio.checked = true;
      if (typeof onDiscountTypeChange === 'function') onDiscountTypeChange('percentage');
      const pctInp = document.getElementById('calc-discount-percentage');
      if (pctInp) pctInp.value = value;
    }

    const appliedText = document.getElementById('company-discount-applied-text');
    const noteSpan = document.getElementById('company-discount-note');
    if (appliedText && noteSpan) {
      appliedText.classList.remove('d-none');
      appliedText.classList.add('d-flex');
      noteSpan.textContent = `Privilege Club discount auto-applied (${privNo})`;
    }

    calculateReservationBilling();
  }

  function onPrivilegeDiscountChange(elem) {
    const block = elem.closest('.guest-block') || document.querySelector('.guest-block');
    if (!block) return;
    const rType = block.querySelector('.priv-room-disc-type')?.value || 'percentage';
    const rVal = parseFloat(block.querySelector('.priv-room-disc-val')?.value) || 0;
    const privNo = block.querySelector('.privilege-card-input')?.value || 'Privilege Card';
    applyPrivilegeRoomDiscountToBilling(rType, rVal, privNo);
  }

  function addSearchedRegularGuestToTable() {
    const card = document.getElementById('section-regular-search-card');
    const sel = card ? card.querySelector('.regular-guest-select') : null;
    if (!sel || !sel.value) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast('Please search and select a regular guest first!', 'warning');
      } else {
        alert('Please search and select a regular guest first!');
      }
      return;
    }
    const opt = sel.options[sel.selectedIndex];
    if (!opt) return;

    // Find first empty/placeholder guest row or append a new one
    let targetBlock = Array.from(document.querySelectorAll('#guests-container .guest-block')).find(b => {
      const n = b.querySelector('input[name="guest_name"]')?.value?.trim() || '';
      return !n || /^guest\s*#\d+$/i.test(n);
    });
    if (!targetBlock) {
      const allBlocks = document.querySelectorAll('#guests-container .guest-block');
      const maxGuests = Math.max(1, parseInt(document.getElementById('reserve-requested-guests-input')?.value || '1', 10) || 1);
      if (allBlocks.length >= maxGuests) {
        if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
          PmsAlert.toast(`Total Guests limit (${maxGuests}) reached. Increase Total Guests to add more.`, 'warning');
        } else {
          alert(`Total Guests limit (${maxGuests}) reached.`);
        }
        return;
      }
      addAnotherGuest();
      const all = document.querySelectorAll('#guests-container .guest-block');
      targetBlock = all[all.length - 1];
    }
    if (!targetBlock) return;

    fillGuestBlockFromOption(targetBlock, opt);
    if (typeof $ !== 'undefined' && $.fn.select2) {
      $(targetBlock).find('select.pms-table-searchable').trigger('change.select2');
    }
    if (typeof calculateReservationBilling === 'function') calculateReservationBilling();

    // Clear picker for quick next guest search
    if (typeof $ !== 'undefined' && $(sel).hasClass('select2-hidden-accessible')) {
      $(sel).val('').trigger('change.select2');
    } else {
      sel.value = '';
    }
    const histBar = card?.querySelector('.regular-history-bar');
    if (histBar) histBar.classList.add('d-none');
    const rowIdx = Array.from(document.querySelectorAll('#guests-container .guest-block')).indexOf(targetBlock) + 1;
    if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
      PmsAlert.toast(`${opt.dataset.name || 'Guest'} added to Row #${rowIdx}!`, 'success');
    } else if (typeof Swal !== 'undefined') {
      Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: `${opt.dataset.name || 'Guest'} added to Row #${rowIdx}!`, showConfirmButton: false, timer: 2000 });
    }
  }

  function clearRegularGuestPicker() {
    const card = document.getElementById('section-regular-search-card');
    if (!card) return;
    const sel = card.querySelector('.regular-guest-select');
    const cf = card.querySelector('.regular-company-filter');
    const histBar = card.querySelector('.regular-history-bar');
    if (cf) {
      if (typeof $ !== 'undefined' && $(cf).hasClass('select2-hidden-accessible')) $(cf).val('').trigger('change');
      else cf.value = '';
    }
    if (sel) {
      if (typeof $ !== 'undefined' && $(sel).hasClass('select2-hidden-accessible')) $(sel).val('').trigger('change.select2');
      else sel.value = '';
    }
    if (histBar) histBar.classList.add('d-none');
  }

  window.addSearchedRegularGuestToTable = addSearchedRegularGuestToTable;
  window.clearRegularGuestPicker = clearRegularGuestPicker;

  function addAnotherGuest(opts) {
    const skipSync = !!(opts && opts.skipSync);
    const container = document.getElementById('guests-container');
    if (!container) return;
    const blocks = container.querySelectorAll('.guest-block');
    if (!blocks.length) return;
    const newBlock = blocks[0].cloneNode(true);
    
    const guestNum = blocks.length + 1;
    const slCell = newBlock.querySelector('.guest-sl-cell');
    if (slCell) slCell.innerText = String(guestNum);
    const heading = newBlock.querySelector('h4.guest-heading');
    if (heading) heading.innerText = 'Guest #' + guestNum;
    
    newBlock.querySelectorAll('input:not([type="radio"]):not([type="checkbox"])').forEach(inp => {
      inp.value = '';
      inp.removeAttribute('required');
    });
    const clonedIdTypeSel = newBlock.querySelector('.pms-select-idtype');
    if (clonedIdTypeSel) clonedIdTypeSel.value = '';
    
    // Enable "Same Room" checkbox for Guest #2 and above
    const sameRoomWrap = newBlock.querySelector('.same-room-checkbox-wrapper');
    const sameRoomChk = newBlock.querySelector('.chk-same-room');
    if (sameRoomWrap) {
      sameRoomWrap.style.display = 'inline-flex';
    }
    if (sameRoomChk) {
      sameRoomChk.checked = false;
    }

    // Reset room selects and capacity banner in cloned block
    const catSel = newBlock.querySelector('.select-room-category');
    const flSel = newBlock.querySelector('.select-room-floor');
    const rmSel = newBlock.querySelector('.select-room-no');
    const banner = newBlock.querySelector('.room-capacity-banner');
    if (catSel) catSel.value = '';
    if (flSel) flSel.value = '';
    if (rmSel) {
      const origRmSel = blocks[0].querySelector('.select-room-no');
      if (origRmSel && origRmSel._allRoomOptionsHtml) {
        rmSel.innerHTML = origRmSel._allRoomOptionsHtml;
      }
      rmSel.value = '';
    }
    if (banner) banner.style.display = 'none';
    setRoomFieldsLocked(newBlock, false);

    const actionCell = newBlock.querySelector('.guest-action-cell');
    const headerDiv = actionCell || newBlock.querySelector('.guest-heading')?.parentElement;
    if (headerDiv && !newBlock.querySelector('.btn-remove-guest')) {
      if (actionCell) actionCell.innerHTML = '';
      let removeBtn = document.createElement('button');
      removeBtn.type = 'button';
      removeBtn.className = 'btn-remove-guest px-2 py-1 rounded-1 pms-bg-rose-50 pms-hover-bg-rose-100 border pms-border-rose-200 pms-text-rose-600 pms-text-10px fw-bold pms-cursor-pointer d-inline-flex align-items-center gap-1';
      removeBtn.innerHTML = '<i class="fa-solid fa-trash"></i>';
      removeBtn.title = 'Remove Guest';
      removeBtn.onclick = function() { newBlock.remove(); updateGuestHeadings(); calculateReservationBilling(); };
      headerDiv.appendChild(removeBtn);
    }
    
    const chkPriv = newBlock.querySelector('.chk-privilege');
    const checkedRadio = document.querySelector('input[name="res_type"]:checked');
    const type = (checkedRadio?.dataset?.slug || checkedRadio?.value || 'new').toLowerCase();
    if (chkPriv) {
      chkPriv.checked = (type === 'privilege');
    }
    const privInput = newBlock.querySelector('.privilege-input-container');
    if (privInput && type !== 'privilege') privInput.style.display = 'none';
    const statusMsg = newBlock.querySelector('.privilege-status-msg');
    if (statusMsg) {
      statusMsg.textContent = '';
      statusMsg.className = 'privilege-status-msg pms-text-10px fw-bold mt-1 d-none';
    }

    const chkGst = newBlock.querySelector('.chk-has-gst');
    const gstFields = newBlock.querySelector('.gst-fields-container');
    if (chkGst) chkGst.checked = false;
    if (gstFields) gstFields.style.display = 'none';
    
    // Clean up any cloned Select2 DOM artifacts on searchable table selects & regular-guest-select
    newBlock.querySelectorAll('.select2-container').forEach(c => c.remove());
    newBlock.querySelectorAll('.pms-table-searchable').forEach(sel => {
      sel.classList.remove('select2-hidden-accessible');
      sel.removeAttribute('data-select2-id');
      sel.removeAttribute('tabindex');
      sel.removeAttribute('aria-hidden');
      sel.querySelectorAll('option').forEach(o => o.removeAttribute('data-select2-id'));
    });
    const regSec = newBlock.querySelector('.section-regular-search');
    if (regSec) {
      const histBar = regSec.querySelector('.regular-history-bar');
      if (histBar) {
        histBar.classList.add('d-none');
        delete histBar.dataset.guestId;
        delete histBar.dataset.guestName;
      }
      regSec.querySelectorAll('.select2-container').forEach(c => c.remove());
      regSec.querySelectorAll('.regular-guest-select, .regular-company-filter').forEach(sel => {
        sel.classList.remove('select2-hidden-accessible');
        sel.removeAttribute('data-select2-id');
        sel.removeAttribute('tabindex');
        sel.removeAttribute('aria-hidden');
        sel.querySelectorAll('option').forEach(o => o.removeAttribute('data-select2-id'));
        sel.value = '';
      });
    }

    container.appendChild(newBlock);
    if (!skipSync) {
      const reqG = document.getElementById('reserve-requested-guests-input');
      const totalRowsNow = container.querySelectorAll('.guest-block').length;
      if (reqG && totalRowsNow > (parseInt(reqG.value || '1', 10) || 1)) {
        reqG.value = String(totalRowsNow);
      }
      try { if (typeof toggleResType === 'function') toggleResType(); } catch (e) { console.error(e); }
    }
    try { if (typeof initRegularGuestSelect2 === 'function') initRegularGuestSelect2(newBlock); } catch (e) { console.error(e); }
    try { if (typeof initGuestTableSelect2 === 'function') initGuestTableSelect2(newBlock); } catch (e) { console.error(e); }
    updateAddGuestButtonState();
    if (!skipSync) {
      if (typeof enforceRoomSelectionQuota === 'function') enforceRoomSelectionQuota();
      try { if (typeof calculateReservationBilling === 'function') calculateReservationBilling(); } catch (e) { console.error(e); }
    }
  }

  function updateAddGuestButtonState() {
    const addBtn = document.getElementById('btn-add-guest');
    if (addBtn) addBtn.disabled = false;
  }

  function onRequestedGuestsCountChange(evt) {
    const reqG = document.getElementById('reserve-requested-guests-input');
    const container = document.getElementById('guests-container');
    if (!reqG || !container) return;

    let targetCount = parseInt(reqG.value, 10);
    if (isNaN(targetCount) || targetCount < 1) {
      if (evt && evt.type === 'change') {
        reqG.value = '1';
        targetCount = 1;
      } else {
        updateAddGuestButtonState();
        return;
      }
    }
    if (targetCount > 100) targetCount = 100;

    let currentBlocks = container.querySelectorAll('.guest-block');
    const needed = targetCount - currentBlocks.length;
    for (let i = 0; i < needed; i++) {
      addAnotherGuest({ skipSync: true });
    }
    currentBlocks = container.querySelectorAll('.guest-block');
    while (currentBlocks.length > targetCount && currentBlocks.length > 1) {
      currentBlocks[currentBlocks.length - 1].remove();
      currentBlocks = container.querySelectorAll('.guest-block');
    }

    try { if (typeof toggleResType === 'function') toggleResType(); } catch (e) { console.error(e); }
    updateGuestHeadings();
    updateAddGuestButtonState();
    try { if (typeof calculateReservationBilling === 'function') calculateReservationBilling(); } catch (e) { console.error(e); }
  }

  function focusGuestQrPass(btnEl) {
    const row = btnEl?.closest('.guest-block');
    window.activeQrGuestBlock = row || document.querySelector('.guest-block');
    const allRows = Array.from(document.querySelectorAll('.guest-block'));
    const idx = row ? allRows.indexOf(row) + 1 : 1;
    const badge = document.getElementById('pass-guest-badge');
    const nameEl = document.getElementById('pass-guest-name-text');
    const mobEl = document.getElementById('pass-guest-mobile-text');
    if (badge) badge.textContent = `Guest #${idx}`;
    if (row && nameEl) {
      const gName = row.querySelector('.guest-name-input')?.value?.trim();
      nameEl.textContent = gName || `Guest #${idx}`;
    }
    if (row && mobEl) {
      const gMob = row.querySelector('.guest-mobile-input')?.value?.trim();
      mobEl.textContent = gMob || '-';
    }
    const qrModal = document.getElementById('guest-qr-modal');
    if (qrModal) {
      qrModal.classList.remove('d-none');
      qrModal.classList.add('d-flex');
    }
  }

  function closeGuestQrModal() {
    const qrModal = document.getElementById('guest-qr-modal');
    if (qrModal) {
      qrModal.classList.add('d-none');
      qrModal.classList.remove('d-flex');
    }
  }

  function updateGuestHeadings() {
    const blocks = document.querySelectorAll('.guest-block');
    blocks.forEach((block, index) => {
      const slCell = block.querySelector('.guest-sl-cell');
      if (slCell) slCell.innerText = String(index + 1);
      const heading = block.querySelector('h4.guest-heading');
      if (heading) heading.innerText = 'Guest #' + (index + 1);
      
      const nameInp = block.querySelector('input[name="guest_name"]');
      if (nameInp) {
        if (index === 0) nameInp.setAttribute('required', 'required');
        else nameInp.removeAttribute('required');
      }
      const sameRoomWrap = block.querySelector('.same-room-checkbox-wrapper');
      if (sameRoomWrap) {
        sameRoomWrap.style.display = (index === 0) ? 'none' : 'd-inline-flex';
      }
    });
    updateAddGuestButtonState();
  }

  function onDiscountTypeChange(type) {
    const pctWrap = document.getElementById('disc-percentage-input-wrapper');
    const amtWrap = document.getElementById('disc-amount-input-wrapper');
    const pctLabel = document.getElementById('discount-type-pct-label');
    const amtLabel = document.getElementById('discount-type-amt-label');

    if (type === 'amount') {
      if (pctWrap) pctWrap.style.display = 'none';
      if (amtWrap) amtWrap.style.display = 'block';

      if (amtLabel) {
        amtLabel.style.background = '#ecfdf5';
        amtLabel.style.borderColor = '#10b981';
        amtLabel.style.color = '#059669';
        amtLabel.style.fontWeight = '800';
      }
      if (pctLabel) {
        pctLabel.style.background = '#ffffff';
        pctLabel.style.borderColor = '#cbd5e1';
        pctLabel.style.color = '#64748b';
        pctLabel.style.fontWeight = '700';
      }
    } else {
      if (pctWrap) pctWrap.style.display = 'block';
      if (amtWrap) amtWrap.style.display = 'none';

      if (pctLabel) {
        pctLabel.style.background = '#eef2ff';
        pctLabel.style.borderColor = '#6366f1';
        pctLabel.style.color = '#4f46e5';
        pctLabel.style.fontWeight = '800';
      }
      if (amtLabel) {
        amtLabel.style.background = '#ffffff';
        amtLabel.style.borderColor = '#cbd5e1';
        amtLabel.style.color = '#64748b';
        amtLabel.style.fontWeight = '700';
      }
    }

    calculateReservationBilling();
  }

  function onGstTypeChange(type) {
    const incLabel = document.getElementById('gst-type-inc-label');
    const exclLabel = document.getElementById('gst-type-excl-label');

    if (type === 'inclusive') {
      if (incLabel) {
        incLabel.style.background = '#eef2ff';
        incLabel.style.borderColor = '#6366f1';
        incLabel.style.color = '#4f46e5';
        incLabel.style.fontWeight = '800';
      }
      if (exclLabel) {
        exclLabel.style.background = '#ffffff';
        exclLabel.style.borderColor = '#cbd5e1';
        exclLabel.style.color = '#64748b';
        exclLabel.style.fontWeight = '700';
      }
    } else {
      if (exclLabel) {
        exclLabel.style.background = '#eef2ff';
        exclLabel.style.borderColor = '#6366f1';
        exclLabel.style.color = '#4f46e5';
        exclLabel.style.fontWeight = '800';
      }
      if (incLabel) {
        incLabel.style.background = '#ffffff';
        incLabel.style.borderColor = '#cbd5e1';
        incLabel.style.color = '#64748b';
        incLabel.style.fontWeight = '700';
      }
    }

    calculateReservationBilling();
  }

  function updateCheckinFoodDiscountCard(type, value) {
    const card = document.getElementById('company-food-discount-card');
    const badge = document.getElementById('company-food-discount-badge');
    const text = document.getElementById('company-food-discount-summary-text');
    const suffix = document.getElementById('checkin-food-val-suffix');
    if (suffix) suffix.textContent = type === 'amount' ? '₹' : '%';

    const numVal = parseFloat(value) || 0;
    if (card) {
      const checkedRadio = document.querySelector('input[name="res_type"]:checked');
      const isCompany = (checkedRadio?.dataset?.slug || checkedRadio?.value || '').toLowerCase() === 'company';
      if (isCompany && numVal > 0) {
        card.classList.remove('d-none');
        if (badge) badge.textContent = type === 'amount' ? `₹ ${numVal.toFixed(2)}` : `${numVal}% OFF`;
        if (text) text.textContent = type === 'amount' ? `₹ ${numVal.toFixed(2)} deduction on POS bills` : `${numVal}% off on all POS food orders`;
      } else {
        card.classList.add('d-none');
      }
    }
  }

  function onCompanyFoodDiscountChange() {
    const dType = document.getElementById('company-food-discount-select')?.value || 'percentage';
    const val = parseFloat(document.getElementById('company-food-value-input')?.value) || 0;
    updateCheckinFoodDiscountCard(dType, val);
  }

  function toggleNewCompanyFoodDiscountType(type) {
    const sel = document.getElementById('company-food-discount-select');
    if (sel) sel.value = type;
    onCompanyFoodDiscountChange();
  }

  function onNewCompanyFoodDiscountChange() {
    const dType = document.getElementById('new-comp-food-disc-type')?.value || 'percentage';
    const val = parseFloat(document.getElementById('new-comp-food-disc-val')?.value) || 0;
    const foodInp = document.getElementById('company-food-value-input');
    const foodSel = document.getElementById('company-food-discount-select');
    if (foodSel) foodSel.value = dType;
    if (foodInp) foodInp.value = val > 0 ? val : '';
    updateCheckinFoodDiscountCard(dType, val);
  }

  function applyCompanyDiscountFromSelect() {
    const compSelect = document.getElementById('company-select');
    if (!compSelect) return;

    const noticeWrap = document.getElementById('company-discount-applied-text');
    const noticeSpan = document.getElementById('company-discount-note');

    if (compSelect.value === 'new') {
      const newDiscType = document.querySelector('input[name="new_company_discount_type"]:checked')?.value || 'percentage';
      const newDiscVal = newDiscType === 'amount'
        ? (parseFloat(document.getElementById('new-comp-disc-amt')?.value) || 0)
        : (parseFloat(document.getElementById('new-comp-disc-pct')?.value) || 0);

      setDiscountTypeAndValue(newDiscType, newDiscVal);

      if (noticeWrap && noticeSpan) {
        noticeWrap.style.display = 'inline-flex';
        noticeSpan.textContent = `New Corporate Rate: ${newDiscType === 'amount' ? '₹ ' + newDiscVal : newDiscVal + '%'}`;
      }

      const newFoodDiscType = document.getElementById('new-comp-food-disc-type')?.value || 'percentage';
      const newFoodDiscVal = parseFloat(document.getElementById('new-comp-food-disc-val')?.value) || 0;
      const foodSel = document.getElementById('company-food-discount-select');
      const foodInp = document.getElementById('company-food-value-input');
      if (foodSel) foodSel.value = newFoodDiscType;
      if (foodInp) foodInp.value = newFoodDiscVal > 0 ? newFoodDiscVal : '';
      updateCheckinFoodDiscountCard(newFoodDiscType, newFoodDiscVal);
    } else if (compSelect.selectedIndex >= 0) {
      const opt = compSelect.options[compSelect.selectedIndex];
      if (opt && opt.value) {
        const dType = opt.dataset.discountType || 'percentage';
        const dVal = parseFloat(opt.dataset.discountValue) || 0;
        const compName = opt.text.trim();

        setDiscountTypeAndValue(dType, dVal);

        if (noticeWrap && noticeSpan) {
          noticeWrap.style.display = 'inline-flex';
          noticeSpan.textContent = `Corporate discount auto-applied: ${compName} (${dType === 'amount' ? '₹ ' + dVal : dVal + '%'})`;
        }

        const fDisc = opt.dataset.foodDiscount || 'percentage';
        const fVal = parseFloat(opt.dataset.foodValue) || 0;
        const foodSel = document.getElementById('company-food-discount-select');
        const foodInp = document.getElementById('company-food-value-input');
        if (foodSel) foodSel.value = fDisc;
        if (foodInp) foodInp.value = fVal > 0 ? fVal : '';
        updateCheckinFoodDiscountCard(fDisc, fVal);
      } else {
        if (noticeWrap) noticeWrap.style.display = 'none';
        updateCheckinFoodDiscountCard('percentage', 0);
      }
    } else {
      if (noticeWrap) noticeWrap.style.display = 'none';
      updateCheckinFoodDiscountCard('percentage', 0);
    }

    if (typeof refreshPlanSelectDisplay === 'function') {
      refreshPlanSelectDisplay();
    }
    calculateReservationBilling();
  }

  function setDiscountTypeAndValue(type, value) {
    const pctRadio = document.querySelector('input[name="discount_type"][value="percentage"]');
    const amtRadio = document.querySelector('input[name="discount_type"][value="amount"]');
    const pctInp = document.getElementById('calc-discount-percentage');
    const amtInp = document.getElementById('calc-discount-amount');

    if (type === 'amount') {
      if (amtRadio) amtRadio.checked = true;
      onDiscountTypeChange('amount');
      if (amtInp) amtInp.value = value > 0 ? value : 0;
    } else {
      if (pctRadio) pctRadio.checked = true;
      onDiscountTypeChange('percentage');
      if (pctInp) pctInp.value = value > 0 ? value : 0;
    }
  }

  function toggleNewCompany(selectElem) {
    const newCompDetails = document.getElementById('new-company-details');
    const selCard = document.getElementById('selected-company-details-card');
    const val = selectElem ? selectElem.value : '';

    if (newCompDetails) {
      newCompDetails.style.display = (val === 'new') ? 'block' : 'none';
    }

    if (selCard) {
      if (val && val !== 'new' && selectElem.selectedIndex >= 0) {
        const opt = selectElem.options[selectElem.selectedIndex];
        const cName = opt?.dataset?.name || opt?.text?.trim() || '-';
        const cGstin = opt?.dataset?.gstin || 'N/A';
        const cPhone = opt?.dataset?.phone || 'N/A';
        const cAddr = opt?.dataset?.address || 'N/A';
        const rType = opt?.dataset?.discountType || 'percentage';
        const rVal = parseFloat(opt?.dataset?.discountValue || 0);
        const fType = opt?.dataset?.foodDiscount || 'percentage';
        const fVal = parseFloat(opt?.dataset?.foodValue || 0);
        const rText = rVal > 0 ? `Room: ${rType === 'amount' ? '₹' + rVal : rVal + '%'}` : 'Room: 0%';
        const fText = fVal > 0 ? `Food: ${fType === 'amount' ? '₹' + fVal : fVal + '%'}` : 'Food: 0%';

        if (document.getElementById('sel-comp-name')) document.getElementById('sel-comp-name').textContent = cName;
        if (document.getElementById('sel-comp-gstin')) document.getElementById('sel-comp-gstin').textContent = cGstin;
        if (document.getElementById('sel-comp-phone')) document.getElementById('sel-comp-phone').textContent = cPhone;
        if (document.getElementById('sel-comp-address')) document.getElementById('sel-comp-address').textContent = cAddr;
        if (document.getElementById('sel-comp-disc-badge')) document.getElementById('sel-comp-disc-badge').textContent = `${rText} • ${fText}`;
        selCard.classList.remove('d-none');
      } else {
        selCard.classList.add('d-none');
      }
    }

    applyCompanyDiscountFromSelect();
  }

  function initCompanySelect2() {
    if (typeof $ === 'undefined' || typeof $.fn.select2 === 'undefined') return;
    const $comp = $('#company-select');
    const modalParent = $('#reserve-modal').length ? $('#reserve-modal') : undefined;
    if ($comp.length && !$comp.hasClass('select2-hidden-accessible')) {
      $comp.select2({
        width: '100%',
        placeholder: '-- Search & Select Corporate Account --',
        allowClear: true,
        dropdownParent: modalParent
      });
    }
  }

  function toggleNewCompanyDiscountType(type) {
    const pctWrap = document.getElementById('new-company-disc-pct-wrap');
    const amtWrap = document.getElementById('new-company-disc-amt-wrap');
    if (type === 'amount') {
      if (pctWrap) pctWrap.style.display = 'none';
      if (amtWrap) amtWrap.style.display = 'block';
    } else {
      if (pctWrap) pctWrap.style.display = 'block';
      if (amtWrap) amtWrap.style.display = 'none';
    }
    applyCompanyDiscountFromSelect();
  }

  function getDashboardActiveDate() {
    const pmsCal = document.getElementById('pms-calendar-input');
    if (pmsCal && pmsCal.value && pmsCal.value.trim() !== '') {
      return pmsCal.value.trim();
    }
    const filterDate = document.getElementById('filter-date-val');
    if (filterDate && filterDate.value && filterDate.value.trim() !== '') {
      return filterDate.value.trim();
    }
    const reserveFrom = document.getElementById('reserve-from-date');
    if (reserveFrom && reserveFrom.value && reserveFrom.value.trim() !== '') {
      return reserveFrom.value.trim();
    }
    return null;
  }

  function getNextDayStr(dateStr) {
    if (!dateStr) return null;
    const parts = dateStr.split('-');
    if (parts.length === 3) {
      const d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
      d.setDate(d.getDate() + 1);
      const yr = d.getFullYear();
      const mo = String(d.getMonth() + 1).padStart(2, '0');
      const da = String(d.getDate()).padStart(2, '0');
      return `${yr}-${mo}-${da}`;
    }
    return null;
  }

  function setInitialDateTime() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    const todayStr = `${year}-${month}-${day}`;

    // Priority: Active date selected in dashboard navigator (#pms-calendar-input)
    const activeDashboardDate = getDashboardActiveDate();
    const checkInStr = activeDashboardDate || todayStr;
    const checkoutStr = getNextDayStr(checkInStr) || getNextDayStr(todayStr);

    const dateInput = document.getElementById('reserve-date-input');
    const timeInput = document.getElementById('reserve-time-input');
    const checkoutDateInput = document.getElementById('checkout-date-input');
    const checkoutTimeInput = document.getElementById('checkout-time-input');
    
    if (dateInput) {
      dateInput.value = checkInStr;
      const minDate = (checkInStr < todayStr) ? checkInStr : todayStr;
      dateInput.min = minDate;
    }
    if (timeInput) {
      const hours = String(now.getHours()).padStart(2, '0');
      const minutes = String(now.getMinutes()).padStart(2, '0');
      timeInput.value = `${hours}:${minutes}`;
    }
    if (checkoutDateInput) {
      checkoutDateInput.value = checkoutStr;
      checkoutDateInput.min = checkInStr;
    }
    if (checkoutTimeInput && !checkoutTimeInput.value) {
      checkoutTimeInput.value = '11:00';
    }

    calculateReservationBilling();
    const datesAlert = document.getElementById('dates-conflict-alert');
    if (datesAlert) datesAlert.style.display = 'none';
    if (typeof updateReservationStatusUI === 'function') updateReservationStatusUI();
  }

  function updateReservationStatusUI() {
    const dateInput = document.getElementById('reserve-date-input');
    const badge = document.getElementById('reservation-status-badge');
    const modalTitle = document.getElementById('reserve-modal-title');
    const modalSub = document.getElementById('reserve-modal-subtitle');
    const submitBtn = document.getElementById('reserve-submit-btn');
    if (typeof resetArrivalExtraServices === 'function') resetArrivalExtraServices();

    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    const todayStr = `${year}-${month}-${day}`;

    const checkInVal = (dateInput && dateInput.value) ? dateInput.value : todayStr;
    const isTodayOrPast = checkInVal <= todayStr;

    if (badge) {
      if (isTodayOrPast) {
        badge.className = 'pms-px-2-5 py-1 rounded-pill pms-text-xs fw-bold d-inline-flex align-items-center pms-gap-1-5 pms-bg-emerald-100 pms-text-emerald-800 border pms-border-emerald-300';
        badge.innerHTML = '<i class="fa-solid fa-key"></i> Status: Checked In';
      } else {
        badge.className = 'pms-px-2-5 py-1 rounded-pill pms-text-xs fw-bold d-inline-flex align-items-center pms-gap-1-5 pms-bg-blue-50 pms-text-blue-700 border pms-border-blue-200';
        badge.innerHTML = '<i class="fa-solid fa-calendar-check"></i> Status: Confirmed';
      }
    }

    if (modalTitle) {
      modalTitle.innerHTML = isTodayOrPast 
        ? '<i class="fa-solid fa-key pms-mr-1-5"></i> Guest Check-In' 
        : '<i class="fa-solid fa-calendar-plus pms-mr-1-5"></i> Advance Reservation';
    }

    if (modalSub) {
      modalSub.innerHTML = isTodayOrPast 
        ? 'Hotel Sagar Sonnet • Immediate Check-In (Status: <strong>Checked In</strong>)' 
        : 'Hotel Sagar Sonnet • Future Booking (Status: <strong>Confirmed</strong>)';
    }

    const isArrivalMode = (document.getElementById('reserve-booking-mode')?.value === 'arrival')
      || (document.getElementById('reserve-page-container')?.dataset?.mode === 'arrival');

    if (submitBtn && !submitBtn.disabled) {
      if (isArrivalMode) {
        submitBtn.innerHTML = '<i class="fa-solid fa-calendar-check"></i> Booking Reservation';
      } else {
        submitBtn.innerHTML = isTodayOrPast
          ? '<i class="fa-solid fa-key"></i> Complete Check-In'
          : '<i class="fa-solid fa-calendar-plus"></i> Save Confirmed Reservation';
      }
    }
  }

  function onCheckInDateChange() {
    const dateInput = document.getElementById('reserve-date-input');
    const checkoutDateInput = document.getElementById('checkout-date-input');
    if (dateInput && checkoutDateInput) {
      const checkInVal = dateInput.value;
      if (checkInVal) {
        // Disallow past dates relative to checkin date
        checkoutDateInput.min = checkInVal;
        if (!checkoutDateInput.value || checkoutDateInput.value < checkInVal) {
          const d = new Date(checkInVal + 'T00:00:00');
          d.setDate(d.getDate() + 1);
          const y = d.getFullYear();
          const m = String(d.getMonth() + 1).padStart(2, '0');
          const day = String(d.getDate()).padStart(2, '0');
          checkoutDateInput.value = `${y}-${m}-${day}`;
        }
      }
    }
    calculateReservationBilling();
    checkSelectedRoomAvailability();
    if (typeof refreshReserveRoomsQuotaAvailability === 'function') refreshReserveRoomsQuotaAvailability();
    if (typeof updateReservationStatusUI === 'function') updateReservationStatusUI();
  }

  function onCheckOutDateChange() {
    const dateInput = document.getElementById('reserve-date-input');
    const checkoutDateInput = document.getElementById('checkout-date-input');
    if (dateInput && checkoutDateInput) {
      const checkInVal = dateInput.value;
      const checkOutVal = checkoutDateInput.value;
      if (checkInVal && checkOutVal && checkOutVal < checkInVal) {
        checkoutDateInput.value = checkInVal;
      }
    }
    calculateReservationBilling();
    checkSelectedRoomAvailability();
    if (typeof refreshReserveRoomsQuotaAvailability === 'function') refreshReserveRoomsQuotaAvailability();
  }

  window.reserveAvailableRoomsCache = [];
  window.reserveMaxBookableRooms = null;
  window.reservePreSelectedRoomIds = [];

  function resetMultiRoomBookingUI() {
    window.reservePreSelectedRoomIds = [];
    const reqG = document.getElementById('reserve-requested-guests-input');
    const reqC = document.getElementById('reserve-requested-children-input');
    const reqR = document.getElementById('reserve-requested-rooms-input');
    const wrap = document.getElementById('reserve-multi-rooms-wrap');
    const errBox = document.getElementById('rooms-quota-error-alert');
    const cntLbl = document.getElementById('preassigned-rooms-count-lbl');
    const maxPickLbl = document.getElementById('multi-room-max-pick-lbl');
    if (reqG) reqG.value = '1';
    if (reqC) reqC.value = '0';
    if (reqR) reqR.value = '1';
    if (typeof updateAddGuestButtonState === 'function') updateAddGuestButtonState();
    if (wrap) wrap.classList.add('d-none');
    if (errBox) errBox.classList.add('d-none');
    if (cntLbl) cntLbl.textContent = '0';
    if (maxPickLbl) maxPickLbl.textContent = '1';
  }

  function toggleMultiRoomPicker() {
    const wrap = document.getElementById('reserve-multi-rooms-wrap');
    if (!wrap) return;
    wrap.classList.toggle('d-none');
    renderReserveMultiRoomChips();
  }

  function onRequestedRoomsCountChange() {
    const reqR = document.getElementById('reserve-requested-rooms-input');
    const reqG = document.getElementById('reserve-requested-guests-input');
    const roomsWanted = Math.max(1, parseInt(reqR?.value || '1', 10) || 1);
    const maxPickLbl = document.getElementById('multi-room-max-pick-lbl');
    if (maxPickLbl) maxPickLbl.textContent = String(roomsWanted);

    // Ensure guests count is at least 1
    if (reqG && (parseInt(reqG.value || '0', 10) < 1)) {
      reqG.value = '1';
    }

    // Trim preselected rooms if reduced below current checked count
    if (Array.isArray(window.reservePreSelectedRoomIds) && window.reservePreSelectedRoomIds.length > roomsWanted) {
      window.reservePreSelectedRoomIds = window.reservePreSelectedRoomIds.slice(0, roomsWanted);
      const cntLbl = document.getElementById('preassigned-rooms-count-lbl');
      if (cntLbl) cntLbl.textContent = String(window.reservePreSelectedRoomIds.length);
    }

    validateRequestedRoomsQuota();
    renderReserveMultiRoomChips();
    if (typeof enforceRoomSelectionQuota === 'function') enforceRoomSelectionQuota();
    calculateReservationBilling();
  }

  function validateRequestedRoomsQuota() {
    const reqR = document.getElementById('reserve-requested-rooms-input');
    const pill = document.getElementById('reserve-rooms-availability-pill');
    const errBox = document.getElementById('rooms-quota-error-alert');
    const errText = document.getElementById('rooms-quota-error-text');
    const roomsWanted = Math.max(1, parseInt(reqR?.value || '1', 10) || 1);
    const maxAvail = window.reserveMaxBookableRooms;

    if (maxAvail === null || maxAvail === undefined) {
      if (pill) pill.textContent = 'Checking...';
      if (errBox) errBox.classList.add('d-none');
      return true;
    }

    if (roomsWanted > maxAvail) {
      if (pill) {
        pill.className = 'px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-300';
        pill.textContent = `Max ${maxAvail} Available`;
      }
      if (errBox && errText) {
        errText.textContent = maxAvail > 0
          ? `Only ${maxAvail} room(s) available for these dates! You requested ${roomsWanted} room(s) — maximum you can take is ${maxAvail} room(s).`
          : `No rooms are available for these dates (0 room(s) available). You cannot book ${roomsWanted} room(s).`;
        errBox.classList.remove('d-none');
      }
      return false;
    }

    if (pill) {
      pill.className = 'px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200';
      pill.textContent = `${maxAvail} Room(s) Available`;
    }
    if (errBox) errBox.classList.add('d-none');
    return true;
  }

  function togglePreAssignedRoomChip(roomId) {
    const idStr = String(roomId);
    const reqR = document.getElementById('reserve-requested-rooms-input');
    let roomsWanted = Math.max(1, parseInt(reqR?.value || '1', 10) || 1);
    const idx = window.reservePreSelectedRoomIds.findIndex(x => String(x) === idStr);

    if (idx >= 0) {
      window.reservePreSelectedRoomIds.splice(idx, 1);
    } else {
      if (window.reserveMaxBookableRooms !== null && window.reservePreSelectedRoomIds.length >= window.reserveMaxBookableRooms) {
        const msg = `Only ${window.reserveMaxBookableRooms} room(s) available for these dates.`;
        if (typeof PmsAlert !== 'undefined') PmsAlert.toast(msg, 'error'); else alert(msg);
        renderReserveMultiRoomChips();
        return;
      }
      if (window.reservePreSelectedRoomIds.length >= roomsWanted) {
        const msg = `You specified ${roomsWanted} room(s) needed. Increase "Rooms Needed" first to pick more rooms.`;
        if (typeof PmsAlert !== 'undefined') PmsAlert.toast(msg, 'warning'); else alert(msg);
        renderReserveMultiRoomChips();
        return;
      }
      window.reservePreSelectedRoomIds.push(idStr);
    }

    const cntLbl = document.getElementById('preassigned-rooms-count-lbl');
    if (cntLbl) cntLbl.textContent = String(window.reservePreSelectedRoomIds.length);
    renderReserveMultiRoomChips();
    calculateReservationBilling();
  }

  function renderReserveMultiRoomChips() {
    const grid = document.getElementById('reserve-multi-rooms-grid');
    if (!grid) return;
    const rooms = Array.isArray(window.reserveAvailableRoomsCache) ? window.reserveAvailableRoomsCache : [];
    if (rooms.length === 0) {
      grid.innerHTML = '<div class="pms-col-span-full text-center pms-text-xs fw-semibold pms-text-rose-600 pms-py-3">0 vacant rooms available for selected dates.</div>';
      return;
    }
    grid.innerHTML = rooms.map(r => {
      const checked = window.reservePreSelectedRoomIds.some(x => String(x) === String(r.id));
      return `
        <label onclick="event.preventDefault(); togglePreAssignedRoomChip('${r.id}')"
               class="d-flex align-items-center justify-content-between pms-gap-1-5 pms-px-2-5 py-2 rounded-2 border pms-text-11px pms-cursor-pointer pms-transition-all user-select-none ${checked ? 'pms-bg-indigo-600 text-white pms-border-indigo-700 shadow-sm fw-bold' : 'pms-bg-slate-50 pms-hover-bg-indigo-50 pms-text-slate-800 pms-border-slate-200 fw-semibold'}">
          <div class="d-flex align-items-center pms-gap-1-5 pms-min-w-0">
            <input type="checkbox" ${checked ? 'checked' : ''} class="pe-none pms-accent-white m-0">
            <span class="font-monospace fw-bold text-truncate">R${escapeHtml(r.room)}</span>
          </div>
          <span class="pms-text-9-5px font-monospace ${checked ? 'pms-text-indigo-100' : 'pms-text-slate-500'}">₹${Math.round(Number(r.rate || 0))}</span>
        </label>
      `;
    }).join('');
  }

  let _reserveQuotaCheckCtrl = null;
  function refreshReserveRoomsQuotaAvailability() {
    const checkInVal = document.getElementById('reserve-date-input')?.value || '';
    const checkOutVal = document.getElementById('checkout-date-input')?.value || '';
    if (!checkInVal || !checkOutVal) return;

    if (_reserveQuotaCheckCtrl) _reserveQuotaCheckCtrl.abort();
    _reserveQuotaCheckCtrl = new AbortController();

    const params = new URLSearchParams({ checkin_date: checkInVal, checkout_date: checkOutVal });
    fetch(`{{ route('frontoffice.room.check-availability') }}?${params.toString()}`, {
      signal: _reserveQuotaCheckCtrl.signal,
      headers: { 'Accept': 'application/json' }
    })
      .then(res => res.json())
      .then(data => {
        window.reserveAvailableRoomsCache = Array.isArray(data.available_rooms) ? data.available_rooms : [];
        window.reserveMaxBookableRooms = Number(data.free_sale_count !== undefined ? data.free_sale_count : (data.available_count !== undefined ? data.available_count : window.reserveAvailableRoomsCache.length));
        validateRequestedRoomsQuota();
        renderReserveMultiRoomChips();
      })
      .catch(err => {
        if (err.name !== 'AbortError') console.error('Quota availability error:', err);
      });
  }

  function calculateReservationBilling() {
    const reserveDateVal = document.getElementById('reserve-date-input')?.value;
    const checkoutDateVal = document.getElementById('checkout-date-input')?.value;
    
    let nights = 1;
    if (reserveDateVal && checkoutDateVal) {
      const d1 = new Date(reserveDateVal + 'T00:00:00');
      const d2 = new Date(checkoutDateVal + 'T00:00:00');
      const diffTime = d2.getTime() - d1.getTime();
      const diffDays = Math.round(diffTime / (1000 * 3600 * 24));
      nights = Math.max(1, diffDays);
    }

    const nightsBadge = document.getElementById('stay-nights-badge');
    if (nightsBadge) {
      nightsBadge.textContent = nights + (nights === 1 ? ' Night' : ' Nights');
    }

    // Calculate total room rate across distinct assigned rooms (or custom tariffs)
    const guestBlocks = document.querySelectorAll('.guest-block');
    const assignedRooms = new Map();

    guestBlocks.forEach((block, idx) => {
      const sameRoomChk = block.querySelector('.chk-same-room');
      if (sameRoomChk && sameRoomChk.checked) return;

      const rmSel = block.querySelector('.select-room-no');
      const customRateInp = block.querySelector('.custom-room-rate-input');
      if (rmSel && rmSel.selectedIndex >= 0 && rmSel.value) {
        const opt = rmSel.options[rmSel.selectedIndex];
        let rRate = 0;
        if (customRateInp && customRateInp.value !== '' && !isNaN(parseFloat(customRateInp.value))) {
          rRate = parseFloat(customRateInp.value);
        } else {
          rRate = (opt && opt.dataset.rate) ? parseFloat(opt.dataset.rate) : 0;
        }
        const rKey = (opt && opt.dataset.roomNo) ? opt.dataset.roomNo : (rmSel.value || ('room_' + idx));
        if (rRate >= 0) {
          assignedRooms.set(rKey, rRate);
        }
      } else if (customRateInp && customRateInp.value !== '' && parseFloat(customRateInp.value) > 0) {
        const rRate = parseFloat(customRateInp.value);
        assignedRooms.set('unassigned_' + idx, rRate);
      }
    });

    if (Array.isArray(window.reservePreSelectedRoomIds) && window.reservePreSelectedRoomIds.length > 0 && Array.isArray(window.reserveAvailableRoomsCache)) {
      window.reservePreSelectedRoomIds.forEach(selId => {
        const rmObj = window.reserveAvailableRoomsCache.find(r => String(r.id) === String(selId));
        if (rmObj && !assignedRooms.has(String(rmObj.room))) {
          assignedRooms.set(String(rmObj.room), Number(rmObj.rate || 0));
        }
      });
    }

    let totalNightlyRate = 0;
    if (assignedRooms.size > 0) {
      for (const [rKey, rRate] of assignedRooms.entries()) {
        totalNightlyRate += rRate;
      }
    } else {
      totalNightlyRate = 0;
    }

    const totalRoomTariff = totalNightlyRate * nights;

    // Meal Plan Calculation
    const planSel = document.getElementById('plan-id-select');
    const selectedPlanOpt = (planSel && planSel.selectedIndex >= 0) ? planSel.options[planSel.selectedIndex] : null;
    const planIdVal = planSel ? planSel.value : '';
    const planBasePrice = (selectedPlanOpt && selectedPlanOpt.dataset.price) ? parseFloat(selectedPlanOpt.dataset.price) : 0;
    const planName = (selectedPlanOpt && planIdVal) ? (selectedPlanOpt.dataset.name || selectedPlanOpt.text.split('(')[0].trim()) : '';

    const pricing = typeof getEffectivePlanPricing === 'function' 
      ? getEffectivePlanPricing(planIdVal, planBasePrice) 
      : { hasDiscount: false, originalPrice: planBasePrice, effectivePrice: planBasePrice, discountText: '' };
    const planPrice = pricing.effectivePrice;

    const roomCount = assignedRooms.size > 0 ? assignedRooms.size : 1;
    let totalMealPlan = 0;
    const mealCard = document.getElementById('calc-meal-plan-card');
    const mealRateLabel = document.getElementById('calc-meal-plan-rate-label');
    const mealDisplay = document.getElementById('calc-meal-plan-display');
    const mealAmtInp = document.getElementById('calc-meal-plan-amount');
    const mealNameEl = document.getElementById('calc-meal-plan-name');
    const combinedCard = document.getElementById('calc-combined-gross-card');
    const combinedDisplay = document.getElementById('calc-combined-gross-display');

    if (planIdVal && planName) {
      totalMealPlan = planPrice * nights * roomCount;
      if (mealCard) mealCard.style.display = 'block';
      if (mealNameEl) {
        if (pricing.hasDiscount) {
          mealNameEl.innerHTML = `${escapeHtml(planName)} <span class="pms-text-8px fw-bold pms-bg-emerald-100 pms-text-emerald-800 px-1 pms-py-0-5 rounded-1 border pms-border-emerald-200 text-uppercase"><i class="fa-solid fa-tag"></i> ${pricing.discountText}</span>`;
        } else {
          mealNameEl.textContent = planName;
        }
      }
      if (mealRateLabel) {
        const rmStr = roomCount > 1 ? ` (${roomCount} Rooms)` : '';
        if (pricing.hasDiscount) {
          mealRateLabel.innerHTML = `<span class="text-decoration-line-through pms-opacity-65 me-1 fw-medium">₹ ${pricing.originalPrice.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span><strong class="pms-text-emerald-600 fw-bold">₹ ${pricing.effectivePrice.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong> x ${nights} ${nights === 1 ? 'Night' : 'Nights'}${rmStr}`;
        } else if (planPrice > 0) {
          mealRateLabel.textContent = `₹ ${planPrice.toLocaleString('en-IN')} x ${nights} ${nights === 1 ? 'Night' : 'Nights'}${rmStr}`;
        } else {
          mealRateLabel.textContent = `Complimentary / Included`;
        }
      }
      if (mealDisplay) {
        if (pricing.hasDiscount) {
          const origTotal = pricing.originalPrice * nights * roomCount;
          mealDisplay.innerHTML = `<span class="text-decoration-line-through pms-text-11px pms-opacity-60 pms-mr-1-5 fw-semibold">+ ₹ ${origTotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</span><span class="pms-text-emerald-600 fw-bolder">+ ₹ ${totalMealPlan.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</span>`;
        } else {
          mealDisplay.textContent = planPrice > 0 
            ? `+ ₹ ${totalMealPlan.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
            : `₹ 0.00`;
        }
      }
      if (mealAmtInp) mealAmtInp.value = totalMealPlan.toFixed(2);

      if (planPrice > 0 && combinedCard && combinedDisplay) {
        combinedCard.style.display = 'block';
        combinedDisplay.textContent = `₹ ${(totalRoomTariff + totalMealPlan).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
      } else if (combinedCard) {
        combinedCard.style.display = 'none';
      }
    } else {
      if (mealCard) mealCard.style.display = 'none';
      if (combinedCard) combinedCard.style.display = 'none';
      if (mealAmtInp) mealAmtInp.value = '0';
    }

    const totalGross = totalRoomTariff + totalMealPlan;

    // Update Nights & Gross UI
    const nightsRateLabel = document.getElementById('calc-nights-rate-label');
    if (nightsRateLabel) {
      const roomCountStr = assignedRooms.size > 1 ? ` (${assignedRooms.size} Rooms)` : '';
      nightsRateLabel.textContent = `₹ ${totalNightlyRate.toLocaleString('en-IN')} x ${nights} ${nights === 1 ? 'Night' : 'Nights'}${roomCountStr}`;
    }
    const grossDisplay = document.getElementById('calc-gross-display');
    if (grossDisplay) {
      grossDisplay.textContent = `₹ ${totalRoomTariff.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    }
    const totalAmountInp = document.getElementById('calc-total-amount');
    if (totalAmountInp) {
      totalAmountInp.value = totalGross.toFixed(2);
    }

    // Discount Calculation (Dynamic: % or Solid Amount for all registration types)
    const discType = document.querySelector('input[name="discount_type"]:checked')?.value || 'percentage';
    let discountPct = 0;
    let discountAmount = 0;

    if (discType === 'amount') {
      const solidAmt = parseFloat(document.getElementById('calc-discount-amount')?.value) || 0;
      discountAmount = Math.min(totalGross, Math.max(0, solidAmt));
      discountPct = totalGross > 0 ? Math.round(((discountAmount / totalGross) * 100) * 100) / 100 : 0;

      const pctInp = document.getElementById('calc-discount-percentage');
      if (pctInp && document.activeElement !== pctInp) {
        pctInp.value = discountPct > 0 ? discountPct : '0';
      }
    } else {
      const pctVal = parseFloat(document.getElementById('calc-discount-percentage')?.value) || 0;
      discountPct = Math.min(100, Math.max(0, pctVal));
      discountAmount = Math.round(((totalGross * discountPct) / 100) * 100) / 100;

      const amtInp = document.getElementById('calc-discount-amount');
      if (amtInp && document.activeElement !== amtInp) {
        amtInp.value = discountAmount > 0 ? discountAmount.toFixed(2) : '0';
      }
    }

    const netAfterDiscount = Math.max(0, totalGross - discountAmount);

    const discValLabel = document.getElementById('calc-discount-val-label');
    if (discValLabel) {
      if (discountAmount > 0) {
        discValLabel.textContent = `- ₹ ${discountAmount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} (${discountPct}%)`;
      } else {
        discValLabel.textContent = `- ₹ 0.00`;
      }
    }
    const discAmtInput = document.getElementById('calc-discount-amount');
    if (discAmtInput && discType === 'percentage' && document.activeElement !== discAmtInput) {
      discAmtInput.value = discountAmount > 0 ? discountAmount.toFixed(2) : '0';
    }

    // Dynamic GST / Tax Calculation (Inclusive vs Excluding GST)
    const gstType = document.querySelector('input[name="gst_type"]:checked')?.value || 'exclusive';
    const gstSelect = document.getElementById('calc-gst-rate');
    const selectedGstOpt = gstSelect ? gstSelect.options[gstSelect.selectedIndex] : null;
    const gstRate = selectedGstOpt ? (parseFloat(selectedGstOpt.dataset.rate) || 0) : 0;

    let gstAmount = 0;
    let payableAmount = netAfterDiscount;

    if (gstRate > 0 && netAfterDiscount > 0) {
      if (gstType === 'inclusive') {
        // Room tariff already includes GST: extract GST portion
        gstAmount = Math.round((netAfterDiscount - (netAfterDiscount / (1 + (gstRate / 100)))) * 100) / 100;
        payableAmount = netAfterDiscount;
      } else {
        // GST is added on top of the discounted tariff
        gstAmount = Math.round(((netAfterDiscount * gstRate) / 100) * 100) / 100;
        payableAmount = netAfterDiscount + gstAmount;
      }
    } else {
      gstAmount = 0;
      payableAmount = netAfterDiscount;
    }

    const gstValLabel = document.getElementById('calc-gst-val-label');
    if (gstValLabel) {
      if (gstRate > 0 && netAfterDiscount > 0) {
        if (gstType === 'inclusive') {
          gstValLabel.textContent = `Incl. ₹ ${gstAmount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} (${gstRate}%)`;
        } else {
          gstValLabel.textContent = `+ ₹ ${gstAmount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} (${gstRate}%)`;
        }
      } else if (gstRate > 0) {
        gstValLabel.textContent = `+ ₹ 0.00 (${gstRate}%)`;
      } else {
        gstValLabel.textContent = `+ ₹ 0.00 (0%)`;
      }
    }

    const gstPctInp = document.getElementById('calc-gst-percentage');
    if (gstPctInp) gstPctInp.value = gstRate;
    const gstAmtInp = document.getElementById('calc-gst-amount');
    if (gstAmtInp) gstAmtInp.value = gstAmount.toFixed(2);

    const extraSrvTotal = typeof getArrivalExtraServicesTotal === 'function' ? getArrivalExtraServicesTotal() : 0;
    const extraSrvCard = document.getElementById('calc-arrival-extra-services-card');
    const extraSrvDisp = document.getElementById('calc-arrival-extra-services-display');
    const extraSrvCnt = document.getElementById('calc-arrival-extra-count');
    if (extraSrvCard && extraSrvDisp) {
      if (extraSrvTotal > 0 || (window.arrivalExtraServices && window.arrivalExtraServices.length > 0)) {
        extraSrvCard.style.display = 'block';
        extraSrvDisp.textContent = `+ ₹ ${extraSrvTotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        if (extraSrvCnt) extraSrvCnt.textContent = (window.arrivalExtraServices || []).length;
      } else {
        extraSrvCard.style.display = 'none';
      }
    }

    const combinedPayableDisplay = payableAmount + extraSrvTotal;
    const payableDisplay = document.getElementById('calc-payable-display');
    if (payableDisplay) {
      payableDisplay.textContent = `₹ ${combinedPayableDisplay.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    }
    const payableAmtInp = document.getElementById('calc-payable-amount');
    if (payableAmtInp) payableAmtInp.value = payableAmount.toFixed(2);

    // Advance amount and remaining balance
    const advInput = document.getElementById('payment-advance-amount');
    const advanceVal = parseFloat(advInput?.value) || 0;
    const remainingBalance = Math.max(0, combinedPayableDisplay - advanceVal);
    const roomOnlyRemaining = Math.max(0, payableAmount - advanceVal);

    const balanceDisplay = document.getElementById('calc-balance-display');
    if (balanceDisplay) {
      balanceDisplay.textContent = `₹ ${remainingBalance.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    }
    const balanceInp = document.getElementById('calc-balance-amount');
    if (balanceInp) balanceInp.value = roomOnlyRemaining.toFixed(2);

    // Company Food Advance Allowance display update
    const checkedResRadio = document.querySelector('input[name="res_type"]:checked');
    const isCompanyRes = (checkedResRadio?.dataset?.slug || checkedResRadio?.value || '').toLowerCase() === 'company';
    const foodAdvInp = document.getElementById('company-food-advance-input');
    const foodAdvVal = (isCompanyRes && foodAdvInp) ? (parseFloat(foodAdvInp.value) || 0) : 0;
    const foodAdvCard = document.getElementById('calc-food-advance-card');
    const foodAdvDisplay = document.getElementById('calc-food-advance-display');
    if (foodAdvCard && foodAdvDisplay) {
      if (isCompanyRes && foodAdvVal > 0) {
        foodAdvCard.style.display = 'flex';
        foodAdvDisplay.textContent = `₹ ${foodAdvVal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
      } else {
        foodAdvCard.style.display = 'none';
      }
    }

    const balanceBox = document.getElementById('calc-balance-box');
    if (balanceBox) {
      const boxLabel = balanceBox.querySelector('span');
      if (payableAmount <= 0) {
        balanceBox.style.background = '#f8fafc';
        balanceBox.style.borderColor = '#e2e8f0';
        if (balanceDisplay) {
          balanceDisplay.style.color = '#475569';
          balanceDisplay.textContent = '₹ 0.00';
        }
        if (boxLabel) {
          boxLabel.style.color = '#64748b';
          boxLabel.innerHTML = 'Remaining Amount:';
        }
      } else if (remainingBalance <= 0) {
        balanceBox.style.background = 'rgba(16, 185, 129, 0.08)';
        balanceBox.style.borderColor = 'rgba(16, 185, 129, 0.3)';
        if (balanceDisplay) balanceDisplay.style.color = '#059669';
        if (boxLabel) {
          boxLabel.style.color = '#059669';
          boxLabel.innerHTML = '<i class="fa-solid fa-circle-check"></i> Fully Paid (No Balance):';
        }
      } else {
        balanceBox.style.background = 'rgba(225, 29, 72, 0.06)';
        balanceBox.style.borderColor = 'rgba(225, 29, 72, 0.2)';
        if (balanceDisplay) balanceDisplay.style.color = '#e11d48';
        if (boxLabel) {
          boxLabel.style.color = '#e11d48';
          boxLabel.innerHTML = 'Remaining Amount:';
        }
      }
    }
  }

  function togglePaymentFields(selectElem) {
    const container = document.getElementById('payment-details-container');
    if (container) {
      // Keep visible always, even when 'None' is chosen
      container.style.display = 'flex';
      calculateReservationBilling();
    }
  }

  // Real-Time Room Availability & Booking Conflict Detector
  let roomAvailabilityAbortController = null;

  function checkSelectedRoomAvailability(targetRoomSelect = null) {
    const checkInInput = document.getElementById('reserve-date-input');
    const checkoutDateInput = document.getElementById('checkout-date-input');
    if (!checkInInput || !checkoutDateInput) return;

    const checkInVal = checkInInput.value;
    const checkOutVal = checkoutDateInput.value;
    if (!checkInVal || !checkOutVal) return;

    // Room select element (from target or primary guest block)
    const rmSelect = targetRoomSelect || document.querySelector('.guest-block .select-room-no');
    if (!rmSelect) return;

    const block = rmSelect.closest('.guest-block') || rmSelect.closest('.section-guest-details') || document.querySelector('.guest-block');
    const conflictBox = block ? block.querySelector('.room-conflict-alert-box') : document.querySelector('.room-conflict-alert-box');
    if (!conflictBox) return;

    const roomId = rmSelect.value;
    if (!roomId) {
      conflictBox.style.display = 'none';
      const datesAlert = document.getElementById('dates-conflict-alert');
      if (datesAlert) datesAlert.style.display = 'none';
      return;
    }

    if (roomAvailabilityAbortController) {
      roomAvailabilityAbortController.abort();
    }
    roomAvailabilityAbortController = new AbortController();

    const url = `{{ route('frontoffice.room.check-availability') }}?room_id=${encodeURIComponent(roomId)}&checkin_date=${encodeURIComponent(checkInVal)}&checkout_date=${encodeURIComponent(checkOutVal)}`;

    fetch(url, {
      signal: roomAvailabilityAbortController.signal,
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
    .then(res => res.json())
    .then(data => {
      if (!data) return;

      if (!data.available && data.conflict) {
        // Display conflict alert box
        conflictBox.style.display = 'block';

        const msgEl = conflictBox.querySelector('.conflict-message-text');
        const subEl = conflictBox.querySelector('.conflict-sub-text');
        const altContainer = conflictBox.querySelector('.conflict-alt-rooms-list');

        const opt = rmSelect.options[rmSelect.selectedIndex];
        const roomNoText = opt ? (opt.dataset.roomNo || opt.textContent.trim()) : `Room #${data.room}`;

        if (msgEl) {
          msgEl.innerHTML = `<span class="pms-text-xs fw-bolder pms-text-rose-700"><i class="fa-solid fa-ban me-1"></i> Room #${escapeHtml(data.room)} is already booked</span> from <strong class="pms-text-rose-800 text-decoration-underline">${escapeHtml(data.conflict.checkin_date)}</strong> to <strong class="pms-text-rose-800 text-decoration-underline">${escapeHtml(data.conflict.checkout_date)}</strong> by <strong>${escapeHtml(data.conflict.guest_name)}</strong> (Status: <strong>${escapeHtml(data.conflict.status)}</strong> • Dossier: <strong>${escapeHtml(data.conflict.reserve_id)}</strong>).`;
        }

        if (subEl) {
          subEl.innerHTML = `Your requested stay duration (<strong>${formatDateDisplay(checkInVal)} &rarr; ${formatDateDisplay(checkOutVal)}</strong>) overlaps with this existing booking. Please select one of the matching available rooms below:`;
        }

        // Display dates conflict alert right below checkin & checkout dates
        const datesAlert = document.getElementById('dates-conflict-alert');
        const datesAlertText = document.getElementById('dates-conflict-text');
        if (datesAlert && datesAlertText) {
          datesAlert.style.display = 'block';
          datesAlertText.innerHTML = `Room #${escapeHtml(data.room)} is already booked from <strong class="text-decoration-underline">${escapeHtml(data.conflict.checkin_date)}</strong> to <strong class="text-decoration-underline">${escapeHtml(data.conflict.checkout_date)}</strong> by <strong>${escapeHtml(data.conflict.guest_name)}</strong>! Please change stay dates or select an alternative room.`;
        }

        // Render matching alternative rooms grouped floor-wise
        if (altContainer) {
          if (data.available_rooms && data.available_rooms.length > 0) {
            // Group rooms by floor
            const floorGroups = {};
            data.available_rooms.forEach(r => {
              const floorVal = (r.floor !== null && r.floor !== undefined && String(r.floor).trim() !== '') ? String(r.floor).trim() : '1';
              if (!floorGroups[floorVal]) {
                floorGroups[floorVal] = [];
              }
              floorGroups[floorVal].push(r);
            });

            // Sort floors numerically if possible
            const sortedFloors = Object.keys(floorGroups).sort((a, b) => {
              const numA = parseFloat(a);
              const numB = parseFloat(b);
              if (!isNaN(numA) && !isNaN(numB)) return numA - numB;
              return a.localeCompare(b);
            });

            altContainer.innerHTML = sortedFloors.map(floorKey => {
              const rooms = floorGroups[floorKey];
              // Sort rooms numerically by room number
              rooms.sort((a, b) => {
                const ra = parseFloat(a.room);
                const rb = parseFloat(b.room);
                if (!isNaN(ra) && !isNaN(rb)) return ra - rb;
                return String(a.room).localeCompare(String(b.room));
              });

              const floorTitle = (String(floorKey).toLowerCase().includes('floor'))
                ? floorKey
                : `Floor ${floorKey}`;

              return `
                <div class="conflict-floor-group pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-3">
                  <div class="d-flex align-items-center justify-content-between mb-2 pms-pb-1-5 border-bottom pms-border-dashed pms-border-slate-300">
                    <div class="pms-text-11px fw-bolder pms-text-slate-800 text-uppercase pms-tracking-wide d-flex align-items-center pms-gap-1-5">
                      <i class="fa-solid fa-layer-group pms-text-indigo-500 pms-text-xs"></i>
                      <span>${escapeHtml(floorTitle)}</span>
                    </div>
                    <span class="pms-text-10px fw-bold pms-text-emerald-700 pms-bg-emerald-50 border pms-border-emerald-200 px-2 pms-py-0-5 rounded-pill">
                      ${rooms.length} ${rooms.length === 1 ? 'Room' : 'Rooms'} Available
                    </span>
                  </div>
                  <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-2">
                    ${rooms.map(r => `
                      <div class="d-flex align-items-center justify-content-between bg-white border pms-border-slate-200 rounded-3 pms-p-2-5 shadow-sm pms-transition-all">
                        <div class="pms-min-w-0 pms-flex-1 pe-2">
                          <div class="fw-bold pms-text-slate-900 pms-text-xs d-flex align-items-center pms-gap-1-5">
                            <i class="fa-solid fa-door-open pms-text-emerald-600 pms-text-11px"></i>
                            <span>Room #${escapeHtml(r.room)}</span>
                            <span class="pms-text-9px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200 pms-px-1-5 pms-py-0-5 rounded-1">${escapeHtml(r.category)}</span>
                          </div>
                          <div class="pms-text-10px pms-text-slate-500 pms-mt-0-5">
                            ₹${Number(r.rate).toLocaleString()}/night • Max ${r.max_pax} Pax
                          </div>
                        </div>
                        <button type="button" class="pms-h-7 pms-px-3 pms-text-10px fw-bold rounded-2 text-nowrap flex-shrink-0 pms-cursor-pointer pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-transition-all shadow-sm" onclick="selectAlternativeRoom('${r.id}', '${r.room}', '${r.category_id}', '${r.floor_id}', this)">
                          <i class="fa-solid fa-check"></i> Select
                        </button>
                      </div>
                    `).join('')}
                  </div>
                </div>
              `;
            }).join('');
          } else {
            altContainer.innerHTML = `
              <div class="pms-p-3-5 pms-text-xs fw-bold pms-text-slate-400 text-center pms-bg-slate-50 rounded-3 border pms-border-dashed pms-border-slate-200">
                <i class="fa-solid fa-circle-exclamation me-1"></i> No other alternative rooms are completely free for this date range.
              </div>
            `;
          }
        }

        // Trigger warning notification toast
        if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
          PmsAlert.toast(`Room #${data.room} is already booked for these dates! Alternative matching rooms are listed below.`, 'warning');
        }
      } else if (!data.available && data.arrival_hold) {
        // Display arrival hold alert box
        conflictBox.style.display = 'block';
        const msgEl = conflictBox.querySelector('.conflict-message-text');
        const subEl = conflictBox.querySelector('.conflict-sub-text');
        const altContainer = conflictBox.querySelector('.conflict-alt-rooms-list');
        if (msgEl) {
          msgEl.innerHTML = `<span class="pms-text-xs fw-bolder pms-text-amber-700"><i class="fa-solid fa-shield-halved me-1"></i> Inventory Protection Active</span> &bull; All remaining vacant rooms are held for <strong>${data.unassigned_arrivals_count}</strong> confirmed arrival(s) today.`;
        }
        if (subEl) {
          subEl.innerHTML = `No additional walk-in rooms can be booked. Please assign rooms to the pending arrivals in <a href="/front-office/arrivals" class="text-decoration-underline fw-bold pms-text-indigo-600">Guest Arrivals</a> or cancel them to free up rooms.`;
        }
        if (altContainer) altContainer.innerHTML = '';
        const datesAlert = document.getElementById('dates-conflict-alert');
        const datesAlertText = document.getElementById('dates-conflict-text');
        if (datesAlert && datesAlertText) {
          datesAlert.style.display = 'block';
          datesAlertText.innerHTML = `<i class="fa-solid fa-triangle-exclamation pms-text-amber-600 me-1"></i> All remaining rooms are reserved for <strong>${data.unassigned_arrivals_count} confirmed arrival(s)</strong>.`;
        }
        if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
          PmsAlert.toast(`All remaining vacant rooms are held for ${data.unassigned_arrivals_count} confirmed arrival(s)!`, 'warning');
        }
      } else {
        // Room is available with no conflict!
        conflictBox.style.display = 'none';
        const datesAlert = document.getElementById('dates-conflict-alert');
        if (datesAlert) datesAlert.style.display = 'none';
      }
    })
    .catch(err => {
      if (err.name !== 'AbortError') {
        console.error('Room availability check error:', err);
      }
    });
  }

  function selectAlternativeRoom(roomId, roomNo, categoryId, floorId, btnEl) {
    const block = btnEl.closest('.guest-block') || btnEl.closest('.section-guest-details') || document.querySelector('.guest-block');
    if (!block) return;

    // Temporarily unlock to populate values smoothly
    setRoomFieldsLocked(block, false);

    const catSel = block.querySelector('.select-room-category');
    const flSel = block.querySelector('.select-room-floor');
    const rmSel = block.querySelector('.select-room-no');

    if (catSel && categoryId) {
      catSel.value = categoryId;
      onCategoryChange(catSel);
    }
    if (flSel && floorId) {
      flSel.value = floorId;
      onFloorChange(flSel);
    }

    if (rmSel) {
      let found = false;
      for (let opt of rmSel.options) {
        if (String(opt.value) === String(roomId) || String(opt.value) === String(roomNo) || String(opt.dataset.roomNo) === String(roomNo)) {
          rmSel.value = opt.value;
          found = true;
          break;
        }
      }
      if (!found) {
        const opt = document.createElement('option');
        opt.value = roomId;
        opt.dataset.roomNo = roomNo;
        opt.textContent = `Room #${roomNo}`;
        rmSel.appendChild(opt);
        rmSel.value = roomId;
      }
      onRoomChange(rmSel);
    }

    // Now re-lock to the newly selected alternative room!
    setRoomFieldsLocked(block, true, roomNo);

    // Hide conflict alert box
    const conflictBox = block.querySelector('.room-conflict-alert-box') || document.querySelector('.room-conflict-alert-box');
    if (conflictBox) {
      conflictBox.style.display = 'none';
    }
    const datesAlert = document.getElementById('dates-conflict-alert');
    if (datesAlert) {
      datesAlert.style.display = 'none';
    }

    if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
      PmsAlert.toast(`Room #${roomNo} successfully selected for your stay!`, 'success');
    }
  }

  function formatDateDisplay(dateStr) {
    if (!dateStr) return '';
    try {
      const d = new Date(dateStr + 'T00:00:00');
      return d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
    } catch(e) {
      return dateStr;
    }
  }

  function handleReserve(e) {
    e.preventDefault();
    const form = document.getElementById('reservation-form') || e.target;
    const submitBtn = form.querySelector('button[type="submit"]');
    const origBtnHtml = submitBtn ? submitBtn.innerHTML : '';

    // Guard against submitting double-booked conflict
    const visibleConflict = document.querySelector('.room-conflict-alert-box');
    if (visibleConflict && visibleConflict.style.display !== 'none') {
      if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
        PmsAlert.toast('Please select an available room without booking conflicts before proceeding.', 'error');
      } else {
        alert('Please select an available room without booking conflicts before proceeding.');
      }
      return;
    }

    // Guard against requesting more rooms than available
    if (!validateRequestedRoomsQuota()) {
      const errText = document.getElementById('rooms-quota-error-text')?.textContent || 'Requested rooms exceed available inventory.';
      if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
        PmsAlert.toast(errText, 'error');
      } else {
        alert(errText);
      }
      return;
    }

    // Collect Registration Type ID
    const checkedRadio = form.querySelector('input[name="res_type"]:checked');
    const registrationTypeId = checkedRadio ? (checkedRadio.value || checkedRadio.dataset.registrationId) : null;
    const resTypeSlug = checkedRadio ? (checkedRadio.dataset.slug || 'new') : 'new';

    // Collect Reservation Meta
    const reserveDate = form.querySelector('input[name="reserve_date"]')?.value || '';
    const reserveTime = form.querySelector('input[name="reserve_time"]')?.value || '';
    const checkoutDate = form.querySelector('input[name="checkout_date"]')?.value || '';
    const checkoutTime = form.querySelector('input[name="checkout_time"]')?.value || '';
    const reservationModeId = form.querySelector('select[name="reservation_mode_id"]')?.value || null;

    // Collect Corporate Details
    const companySelect = form.querySelector('select[name="company_id"]');
    const companyId = companySelect ? companySelect.value : null;
    const newCompanyName = form.querySelector('input[name="new_company_name"]')?.value || '';
    const newCompanyAddress = form.querySelector('input[name="new_company_address"]')?.value || '';
    const newCompanyGstin = form.querySelector('input[name="new_company_gstin"]')?.value || '';
    const newCompanyPhone = form.querySelector('input[name="new_company_phone"]')?.value || '';

    // Evaluate date-based autoStatus: Today (or earlier) => 'Checked In', Future => 'Confirmed'
    const todayObj = new Date();
    const curY = todayObj.getFullYear();
    const curM = String(todayObj.getMonth() + 1).padStart(2, '0');
    const curD = String(todayObj.getDate()).padStart(2, '0');
    const todayIso = `${curY}-${curM}-${curD}`;
    const checkInDateVal = reserveDate || todayIso;
    const isTodayOrPast = checkInDateVal <= todayIso;
    const computedStatus = isTodayOrPast ? 'Checked In' : 'Confirmed';

    // Collect Guests
    const guestBlocks = form.querySelectorAll('.guest-block');
    const guests = [];

    guestBlocks.forEach((block, idx) => {
      const titleId = block.querySelector('select[name="title_id"]')?.value;
      const guestName = block.querySelector('input[name="guest_name"]')?.value?.trim();
      const guestAddress = block.querySelector('input[name="guest_address"]')?.value?.trim();
      const nationalityId = block.querySelector('select[name="nationality_id"]')?.value;
      const city = block.querySelector('input[name="city"]')?.value?.trim();
      const mobile = block.querySelector('input[name="mobile"]')?.value?.trim();
      const email = block.querySelector('input[name="email"]')?.value?.trim();
      const statusSelect = block.querySelector('select[name="status"]');
      const status = statusSelect ? statusSelect.value : computedStatus;
      const hasPriv = block.querySelector('.chk-privilege')?.checked || false;
      const privNo = block.querySelector('input[name="privilege_card_no"]')?.value?.trim();
      const categoryId = block.querySelector('select[name="category_id"]')?.value || null;
      const roomId = block.querySelector('select[name="room_id"]')?.value;
      const idCardTypeId = block.querySelector('select[name="id_card_type_id"]')?.value;
      const idCardNumber = block.querySelector('input[name="id_card_number"]')?.value?.trim();
      const customRoomRate = block.querySelector('.custom-room-rate-input')?.value ? parseFloat(block.querySelector('.custom-room-rate-input').value) : null;
      const hasGst = block.querySelector('.chk-has-gst')?.checked || false;
      const compName = block.querySelector('.guest-company-name')?.value?.trim() || '';
      const compAddress = block.querySelector('.guest-company-address')?.value?.trim() || '';
      const compGst = block.querySelector('.guest-company-gst')?.value?.trim() || '';
      const hasRoomOrTariffData = idx > 0 && !!(categoryId || roomId || (customRoomRate !== null && customRoomRate > 0));

      if (guestName || hasRoomOrTariffData) {
        guests.push({
          title_id: titleId,
          guest_name: guestName || (`Guest #${idx + 1}`),
          guest_address: guestAddress,
          nationality_id: nationalityId,
          city: city,
          mobile: mobile,
          email: email,
          status: status,
          has_privilege_card: hasPriv,
          privilege_card_no: privNo,
          category_id: categoryId,
          room_id: roomId,
          id_card_type_id: idCardTypeId,
          id_card_number: idCardNumber,
          custom_room_rate: customRoomRate,
          has_gst: hasGst,
          company_name: compName,
          company_address: compAddress,
          company_gst: compGst,
        });
      }
    });

    if (guests.length === 0) {
      if (typeof PmsAlert !== 'undefined') {
        PmsAlert.toast('Please enter guest name for reservation!', 'error');
      } else {
        alert('Please enter guest name for reservation!');
      }
      return;
    }

    // Auto-attach any mobile scanned uploaded documents to primary guest
    const uploadedDocsJson = document.getElementById('reserve-uploaded-documents')?.value;
    let parsedUploadedDocs = [];
    if (uploadedDocsJson) {
      try {
        parsedUploadedDocs = JSON.parse(uploadedDocsJson);
      } catch (err) {}
    }
    if (Array.isArray(parsedUploadedDocs) && parsedUploadedDocs.length > 0 && guests.length > 0) {
      guests[0].documents = parsedUploadedDocs;
    }

    // Collect Payment & Billing Breakdown
    const planId = form.querySelector('select[name="plan_id"]')?.value || null;
    const paymentModeId = form.querySelector('select[name="payment_mode_id"]')?.value;
    const newCompDiscType = form.querySelector('input[name="new_company_discount_type"]:checked')?.value || 'percentage';
    const newCompDiscValue = newCompDiscType === 'amount'
      ? (parseFloat(form.querySelector('input[name="new_company_discount_amt"]')?.value) || 0)
      : (parseFloat(form.querySelector('input[name="new_company_discount_pct"]')?.value) || 0);
    const discountType = form.querySelector('input[name="discount_type"]:checked')?.value || 'percentage';
    const discountPercentage = parseFloat(form.querySelector('input[name="discount_percentage"]')?.value) || 0;
    const discountAmount = parseFloat(form.querySelector('input[name="discount_amount"]')?.value) || 0;
    const gstType = form.querySelector('input[name="gst_type"]:checked')?.value || 'exclusive';
    const gstPercentageId = form.querySelector('select[name="gst_percentage_id"]')?.value || null;
    const gstPercentage = parseFloat(form.querySelector('input[name="gst_percentage"]')?.value) || 0;
    const gstAmount = parseFloat(form.querySelector('input[name="gst_amount"]')?.value) || 0;
    const totalAmount = form.querySelector('input[name="total_amount"]')?.value || 0;
    const payableAmount = form.querySelector('input[name="payable_amount"]')?.value || 0;
    const advanceAmount = form.querySelector('input[name="advance_amount"]')?.value || 0;
    const paymentRemarks = form.querySelector('input[name="payment_remarks"]')?.value || '';

    const isCompanyRes = resTypeSlug === 'company' || (registrationTypeId && document.querySelector('input[name="res_type"]:checked')?.dataset?.slug === 'company') || Boolean(companyId);
    const hasPrivilegeSelected = resTypeSlug === 'privilege' || guests.some(g => g.has_privilege_card) || (form.querySelector('.chk-privilege')?.checked);
    const privFoodDiscount = form.querySelector('select[name="privilege_food_discount_type"]')?.value || 'percentage';
    const privFoodValue = parseFloat(form.querySelector('input[name="privilege_food_discount_value"]')?.value) || 0;

    let resolvedFoodDiscount = null;
    let resolvedFoodValue = 0;
    if (isCompanyRes) {
      resolvedFoodDiscount = form.querySelector('select[name="food_discount"]')?.value || 'percentage';
      resolvedFoodValue = parseFloat(form.querySelector('input[name="food_value"]')?.value) || 0;
    } else if (hasPrivilegeSelected && privFoodValue > 0) {
      resolvedFoodDiscount = privFoodDiscount;
      resolvedFoodValue = privFoodValue;
    }

    const requestedGuestsCount = Math.max(guests.length, parseInt(document.getElementById('reserve-requested-guests-input')?.value || '1', 10) || 1);
    const requestedChildrenCount = Math.max(0, parseInt(document.getElementById('reserve-requested-children-input')?.value || '0', 10) || 0);
    const requestedRoomsCount = Math.max(
      parseInt(document.getElementById('reserve-requested-rooms-input')?.value || '1', 10) || 1,
      (Array.isArray(window.reservePreSelectedRoomIds) ? window.reservePreSelectedRoomIds.length : 0)
    );
    const bookingModeVal = document.getElementById('reserve-booking-mode')?.value || '';

    const payload = {
      booking_mode: bookingModeVal,
      requested_guests: requestedGuestsCount,
      requested_children: requestedChildrenCount,
      requested_rooms: requestedRoomsCount,
      selected_room_ids: Array.isArray(window.reservePreSelectedRoomIds) ? window.reservePreSelectedRoomIds : [],
      guest_upload_token: document.getElementById('reserve-guest-upload-token')?.value || null,
      uploaded_documents: parsedUploadedDocs,
      registration_type_id: registrationTypeId,
      res_type: resTypeSlug,
      reserve_date: reserveDate,
      reserve_time: reserveTime,
      checkout_date: checkoutDate,
      checkout_time: checkoutTime,
      reservation_mode_id: reservationModeId,
      company_id: companyId,
      new_company_name: newCompanyName,
      new_company_address: newCompanyAddress,
      new_company_gstin: newCompanyGstin,
      new_company_phone: newCompanyPhone,
      new_company_discount_type: newCompDiscType,
      new_company_discount_value: newCompDiscValue,
      new_company_food_discount: form.querySelector('select[name="new_company_food_discount"]')?.value || 'percentage',
      new_company_food_value: parseFloat(form.querySelector('input[name="new_company_food_value"]')?.value) || 0,
      food_discount: resolvedFoodDiscount,
      food_value: resolvedFoodValue,
      food_advance_amount: isCompanyRes
        ? (parseFloat(form.querySelector('input[name="food_advance_amount"]')?.value) || 0)
        : 0,
      has_gst: guests[0]?.has_gst || form.querySelector('.chk-has-gst')?.checked || false,
      company_name: guests[0]?.company_name || form.querySelector('.guest-company-name')?.value || '',
      company_address: guests[0]?.company_address || form.querySelector('.guest-company-address')?.value || '',
      company_gst: guests[0]?.company_gst || form.querySelector('.guest-company-gst')?.value || '',
      custom_room_rate: guests[0]?.custom_room_rate || (form.querySelector('.custom-room-rate-input')?.value ? parseFloat(form.querySelector('.custom-room-rate-input').value) : null),
      category_id: guests[0]?.category_id || form.querySelector('select[name="category_id"]')?.value || null,
      make_privilege: (resTypeSlug !== 'privilege' && hasPrivilegeSelected) ? 1 : 0,
      privilege_card_no: guests[0]?.privilege_card_no || form.querySelector('input[name="privilege_card_no"]')?.value || null,
      privilege_room_discount_type: form.querySelector('select[name="privilege_room_discount_type"]')?.value || 'percentage',
      privilege_room_discount_value: parseFloat(form.querySelector('input[name="privilege_room_discount_value"]')?.value) || 0,
      privilege_food_discount_type: form.querySelector('select[name="privilege_food_discount_type"]')?.value || 'percentage',
      privilege_food_discount_value: parseFloat(form.querySelector('input[name="privilege_food_discount_value"]')?.value) || 0,
      guests: guests,
      arraival_services: Array.isArray(window.arrivalExtraServices) ? window.arrivalExtraServices : [],
      payment_mode_id: paymentModeId,
      plan_id: planId,
      meal_plan_amount: form.querySelector('input[name="meal_plan_amount"]')?.value || 0,
      discount_type: discountType,
      discount_percentage: discountPercentage,
      discount_amount: discountAmount,
      gst_type: gstType,
      gst_percentage_id: gstPercentageId,
      gst_percentage: gstPercentage,
      gst_amount: gstAmount,
      total_amount: totalAmount,
      payable_amount: payableAmount,
      advance_amount: advanceAmount,
      payment_remarks: paymentRemarks,
    };

    if (submitBtn) {
      submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
      submitBtn.disabled = true;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    fetch("{{ route('frontoffice.reserve.store') }}", {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken || '',
      },
      body: JSON.stringify(payload),
    })
      .then(res => res.json())
      .then(data => {
        if (submitBtn) {
          submitBtn.innerHTML = origBtnHtml;
          submitBtn.disabled = false;
        }

        if (data.success) {
          const resId = data.reserve_id;
          const nextId = data.next_reserve_id;
          const primaryBookingId = data.booking_id || (data.guests && data.guests[0] && data.guests[0].id);

          const onPageContainer = document.getElementById('reserve-page-container');
          const afterSaveRedirectUrl = onPageContainer
            ? ((onPageContainer.dataset.mode === 'checkin') ? `{{ route('frontoffice.fdesk') }}` : `{{ route('frontoffice.arrivals') }}`)
            : null;
          if (!onPageContainer) {
            closeModal('reserve-modal');
          }

          if (typeof Swal !== 'undefined') {
            const isCheckInSuccess = data.status === 'Checked In';
            Swal.fire({
              icon: 'success',
              title: isCheckInSuccess ? 'Guest Checked In Successfully!' : 'Reservation Confirmed!',
              html: `<b>Reserve ID:</b> <code class="pms-text-base pms-text-indigo-600 fw-bold">${escapeHtml(resId)}</code><br><br>${escapeHtml(data.message)}`,
              confirmButtonColor: '#10b981',
              confirmButtonText: '<i class="fa-solid fa-check"></i> Great',
              showDenyButton: !!primaryBookingId,
              denyButtonColor: '#4f46e5',
              denyButtonText: '<i class="fa-solid fa-share-nodes me-1"></i> Share (Mail / WhatsApp)',
              heightAuto: false,
              scrollbarPadding: false,
              allowOutsideClick: false,
              allowEscapeKey: false,
            }).then((result) => {
              if (result.isDenied && primaryBookingId) {
                window._reloadAfterShareModalClose = true;
                handleShareOccupiedRoomDetails(primaryBookingId);
              } else if (afterSaveRedirectUrl) {
                window.location.href = afterSaveRedirectUrl;
              } else {
                window.location.reload();
              }
            });
          } else if (typeof PmsAlert !== 'undefined') {
            PmsAlert.toast(`Reservation #${resId} confirmed successfully!`, 'success');
            setTimeout(() => {
              if (afterSaveRedirectUrl) window.location.href = afterSaveRedirectUrl;
              else window.location.reload();
            }, 800);
          } else {
            alert(`Reservation #${resId} confirmed successfully!`);
            window.location.reload();
          }
          form.reset();
          if (typeof $ !== 'undefined' && $('#plan-id-select').data('select2')) {
            $('#plan-id-select').val('').trigger('change');
          }
          setInitialDateTime();

          const resIdInp = document.getElementById('reserve-id-input');
          if (resIdInp && nextId) resIdInp.value = nextId;

          // Update room card in dashboard view if matched
          guests.forEach(g => {
            if (g.room_id) {
              const card = document.querySelector(`.rack-card[data-room="${g.room_id}"]`) || document.querySelector(`.rack-card[data-room-id="${g.room_id}"]`);
              if (card) {
                card.className = 'rack-card c-occupied';
                card.setAttribute('data-status', 'occupied');
                card.setAttribute('data-guest', g.guest_name);
                const mid = card.querySelector('.rack-card-mid');
                if (mid) {
                  mid.innerHTML = `
                    <div class="guest-name pms-text-xs fw-bolder text-white text-truncate">${escapeHtml(g.guest_name)}</div>
                    <div class="guest-state pms-text-10px pms-text-white-85 text-truncate">${escapeHtml(g.status || 'Confirmed')}</div>
                  `;
                }
                const badge = card.querySelector('.rack-badge');
                if (badge) badge.textContent = 'Occupied';
              }
            }
          });
        } else {
          const errMsg = data.message || data.error || (data.errors ? Object.values(data.errors).flat().join('<br>') : 'Unable to store reservation. Please try again.');
          if (typeof Swal !== 'undefined') {
            Swal.fire({
              icon: 'error',
              title: 'Reservation Failed',
              html: errMsg,
            });
          } else {
            alert('Error: ' + errMsg);
          }
        }
      })
      .catch(err => {
        if (submitBtn) {
          submitBtn.innerHTML = origBtnHtml;
          submitBtn.disabled = false;
        }
        console.error('Reservation error:', err);
        alert('Network or server error while submitting reservation.');
      });
  }

  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function getCompanyMealDiscount(planId) {
    if (!planId) return null;
    const checkedRadio = document.querySelector('input[name="res_type"]:checked');
    const type = (checkedRadio?.dataset?.slug || checkedRadio?.value || '').toLowerCase();
    if (type !== 'company') return null;

    const compSelect = document.getElementById('company-select');
    if (!compSelect || compSelect.selectedIndex < 0) return null;
    const opt = compSelect.options[compSelect.selectedIndex];
    if (!opt || !opt.value || opt.value === 'new') return null;

    let discounts = [];
    try {
      const raw = opt.dataset.mealDiscounts;
      if (raw) {
        discounts = typeof raw === 'string' ? JSON.parse(raw) : raw;
      }
    } catch (e) {
      console.error('Error parsing company meal discounts:', e);
    }

    if (!Array.isArray(discounts)) return null;

    const match = discounts.find(d => {
      const pid = d.meal_plan_id !== undefined ? d.meal_plan_id : d.plan_id;
      return String(pid) === String(planId);
    });
    if (!match) return null;

    const val = parseFloat(match.discount_value) || 0;
    if (val <= 0) return null;

    return {
      discount_type: match.discount_type || 'percentage',
      discount_value: val
    };
  }

  function getEffectivePlanPricing(planId, basePrice) {
    const originalPrice = parseFloat(basePrice) || 0;
    const disc = getCompanyMealDiscount(planId);
    if (!disc || originalPrice <= 0) {
      return {
        hasDiscount: false,
        originalPrice: originalPrice,
        effectivePrice: originalPrice,
        discountText: ''
      };
    }

    let effPrice = originalPrice;
    let tag = '';
    if (disc.discount_type === 'percentage') {
      const cut = (originalPrice * disc.discount_value) / 100;
      effPrice = Math.max(0, originalPrice - cut);
      tag = `${disc.discount_value}% OFF`;
    } else {
      effPrice = Math.max(0, originalPrice - disc.discount_value);
      tag = `₹${disc.discount_value} OFF`;
    }

    return {
      hasDiscount: true,
      originalPrice: originalPrice,
      effectivePrice: effPrice,
      discountText: tag,
      discountType: disc.discount_type,
      discountValue: disc.discount_value
    };
  }

  function formatPlanOption(opt) {
    if (!opt.id) return opt.text;
    const elem = opt.element;
    if (!elem) return opt.text;

    const planName = elem.dataset.name || (opt.text ? opt.text.split('(')[0].trim() : 'Meal Plan');
    const basePrice = parseFloat(elem.dataset.price) || 0;
    const pricing = getEffectivePlanPricing(opt.id, basePrice);

    if (basePrice <= 0) {
      return $(`
        <div class="d-flex justify-content-between align-items-center pms-py-0-5 w-100 pms-text-xs">
          <span class="fw-bold pms-text-slate-800">${escapeHtml(planName)}</span>
          <span class="pms-text-10px fw-bold pms-text-slate-500 pms-bg-slate-100 pms-px-1-5 pms-py-0-5 rounded-1">Complimentary</span>
        </div>
      `);
    }

    if (pricing.hasDiscount) {
      return $(`
        <div class="d-flex justify-content-between align-items-center pms-py-0-5 w-100 pms-text-xs">
          <div class="d-flex align-items-center pms-gap-1-5">
            <span class="fw-bold pms-text-slate-800">${escapeHtml(planName)}</span>
            <span class="pms-text-9px fw-bold pms-bg-emerald-50 pms-text-emerald-700 pms-px-1-5 pms-py-0-5 rounded-1 border pms-border-emerald-200">${pricing.discountText}</span>
          </div>
          <div class="d-flex align-items-center pms-gap-1-5 font-monospace">
            <span class="pms-text-11px pms-text-slate-400 text-decoration-line-through">₹ ${pricing.originalPrice.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
            <strong class="pms-text-xs pms-text-emerald-600 fw-bold">₹ ${pricing.effectivePrice.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong>
          </div>
        </div>
      `);
    }

    return $(`
      <div class="d-flex justify-content-between align-items-center pms-py-0-5 w-100 pms-text-xs">
        <span class="fw-bold pms-text-slate-800">${escapeHtml(planName)}</span>
        <strong class="pms-text-xs pms-text-slate-600 fw-bold font-monospace">₹ ${pricing.originalPrice.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</strong>
      </div>
    `);
  }

  function formatPlanSelection(opt) {
    if (!opt || !opt.id) return opt ? (opt.text || '') : '';
    const elem = opt.element;
    if (!elem) return opt.text;

    const planName = elem.dataset.name || (opt.text ? opt.text.split('(')[0].trim() : 'Meal Plan');
    const basePrice = parseFloat(elem.dataset.price) || 0;
    const pricing = getEffectivePlanPricing(opt.id, basePrice);

    if (basePrice <= 0) {
      return $('<span>' + escapeHtml(planName) + ' <span class="pms-text-slate-500 pms-text-11px fw-semibold">(Complimentary)</span></span>');
    }

    if (pricing.hasDiscount) {
      return $(`
        <span class="d-inline-flex align-items-center pms-gap-1-5 fw-bold pms-text-xs">
          <span>${escapeHtml(planName)}</span>
          <span class="font-monospace pms-text-11px pms-text-slate-400 text-decoration-line-through pms-ml-0-5">₹ ${pricing.originalPrice.toFixed(2)}</span>
          <strong class="font-monospace pms-text-xs pms-text-emerald-600 fw-bold">₹ ${pricing.effectivePrice.toFixed(2)}</strong>
          <span class="pms-text-9px fw-bold pms-bg-emerald-50 pms-text-emerald-700 px-1 pms-py-0-5 rounded-1 border pms-border-emerald-200">${pricing.discountText}</span>
        </span>
      `);
    }

    return $('<span>' + escapeHtml(planName) + ' <span class="font-monospace fw-bold pms-text-slate-700 pms-text-xs">(₹ ' + pricing.originalPrice.toFixed(2) + ')</span></span>');
  }

  function initPlanSelect2() {
    if (typeof $ !== 'undefined' && $.fn.select2) {
      const planSelect = $('#plan-id-select');
      if (planSelect.length) {
        if (!planSelect.hasClass('select2-hidden-accessible')) {
          planSelect.select2({
            dropdownParent: $('#reserve-modal'),
            placeholder: '-- Select Meal Plan --',
            allowClear: true,
            width: '100%',
            templateResult: formatPlanOption,
            templateSelection: formatPlanSelection,
            escapeMarkup: function(m) { return m; }
          });
        }
        planSelect.off('change.planCalc').on('change.planCalc', function() {
          calculateReservationBilling();
        });
      }
    }
  }

  function refreshPlanSelectDisplay() {
    // 1. Update native option texts
    const planSelNative = document.getElementById('plan-id-select');
    if (planSelNative) {
      for (let i = 0; i < planSelNative.options.length; i++) {
        const opt = planSelNative.options[i];
        if (!opt.value) continue;
        const basePrice = parseFloat(opt.dataset.price) || 0;
        const pName = opt.dataset.name || opt.text.split('(')[0].trim();
        const pricing = getEffectivePlanPricing(opt.value, basePrice);
        if (pricing.hasDiscount) {
          opt.text = `${pName} (₹${pricing.effectivePrice.toFixed(2)} - was ₹${pricing.originalPrice.toFixed(2)})`;
        } else if (basePrice > 0) {
          opt.text = `${pName} (₹${basePrice.toFixed(2)})`;
        } else {
          opt.text = `${pName} (Complimentary)`;
        }
      }
    }

    // 2. Re-render Select2 if active
    if (typeof $ !== 'undefined' && $.fn.select2) {
      const planSelect = $('#plan-id-select');
      if (planSelect.length && planSelect.hasClass('select2-hidden-accessible')) {
        const currentVal = planSelect.val();
        planSelect.select2('destroy');
        initPlanSelect2();
        if (currentVal) {
          planSelect.val(currentVal).trigger('change.select2');
        }
      }
    }
  }

  window.arrivalExtraServices = [];

  function initArrivalExtraServicesSelect2() {
    if (typeof $ === 'undefined' || !$.fn || !$.fn.select2) return;
    const $sel = $('#arrival-extra-service-select');
    const modalParent = $('#reserve-modal').length ? $('#reserve-modal') : undefined;
    if ($sel.length && !$sel.hasClass('select2-hidden-accessible')) {
      $sel.select2({
        width: '100%',
        placeholder: '-- Search & Add Extra Service --',
        allowClear: true,
        dropdownParent: modalParent
      }).on('change', function() {
        const val = this.value;
        if (!val) return;
        const opt = this.options[this.selectedIndex];
        const name = opt?.getAttribute('data-name') || opt?.text || 'Service';
        const price = parseFloat(opt?.getAttribute('data-price') || 0) || 0;
        addArrivalExtraServiceItem(val, name, price);
        $sel.val('').trigger('change.select2');
      });
    }
  }

  function addArrivalExtraServiceItem(serviceId, name, price) {
    const existing = window.arrivalExtraServices.find(s => String(s.hotel_service_id) === String(serviceId));
    if (existing) {
      existing.quantity = (parseInt(existing.quantity, 10) || 1) + 1;
      existing.total_amount = Math.round(existing.price * existing.quantity * 100) / 100;
    } else {
      window.arrivalExtraServices.push({
        hotel_service_id: Number(serviceId),
        service_name: name,
        price: Number(price) || 0,
        quantity: 1,
        total_amount: Number(price) || 0
      });
    }
    renderArrivalExtraServicesList();
    if (typeof calculateReservationBilling === 'function') calculateReservationBilling();
  }

  function updateArrivalExtraServiceQty(idx, qty) {
    const item = window.arrivalExtraServices[idx];
    if (!item) return;
    item.quantity = Math.max(1, parseInt(qty, 10) || 1);
    item.total_amount = Math.round(item.price * item.quantity * 100) / 100;
    renderArrivalExtraServicesList();
    if (typeof calculateReservationBilling === 'function') calculateReservationBilling();
  }

  function updateArrivalExtraServicePrice(idx, price) {
    const item = window.arrivalExtraServices[idx];
    if (!item) return;
    item.price = Math.max(0, parseFloat(price) || 0);
    item.total_amount = Math.round(item.price * item.quantity * 100) / 100;
    renderArrivalExtraServicesList();
    if (typeof calculateReservationBilling === 'function') calculateReservationBilling();
  }

  function removeArrivalExtraService(idx) {
    window.arrivalExtraServices.splice(idx, 1);
    renderArrivalExtraServicesList();
    if (typeof calculateReservationBilling === 'function') calculateReservationBilling();
  }

  function getArrivalExtraServicesTotal() {
    return (window.arrivalExtraServices || []).reduce((sum, s) => sum + (Number(s.total_amount) || 0), 0);
  }

  function resetArrivalExtraServices() {
    window.arrivalExtraServices = [];
    renderArrivalExtraServicesList();
    initArrivalExtraServicesSelect2();
  }

  function renderArrivalExtraServicesList() {
    const box = document.getElementById('arrival-extra-services-list');
    if (!box) return;
    if (!window.arrivalExtraServices || window.arrivalExtraServices.length === 0) {
      box.innerHTML = '';
      box.classList.add('d-none');
      return;
    }
    box.classList.remove('d-none');
    box.innerHTML = window.arrivalExtraServices.map((s, idx) => `
      <div class="d-flex align-items-center justify-content-between pms-gap-1-5 bg-white border pms-border-emerald-200 rounded-2 px-2 pms-py-1-5 pms-text-11px">
        <div class="pms-min-w-0 pms-flex-1 fw-bold pms-text-slate-800 text-truncate" title="${escapeHtml(s.service_name)}">${escapeHtml(s.service_name)}</div>
        <input type="number" min="1" value="${s.quantity}" onchange="updateArrivalExtraServiceQty(${idx}, this.value)" class="pms-w-11 pms-h-6 px-1 text-center font-monospace fw-bold border pms-border-slate-200 rounded-1 pms-text-11px" title="Qty">
        <input type="number" min="0" step="any" value="${s.price}" onchange="updateArrivalExtraServicePrice(${idx}, this.value)" class="pms-w-16 pms-h-6 px-1 text-end font-monospace fw-bold border pms-border-slate-200 rounded-1 pms-text-11px" title="Price">
        <span class="font-monospace fw-bold pms-text-emerald-700 pms-w-16 text-end flex-shrink-0">₹${Number(s.total_amount || 0).toLocaleString('en-IN')}</span>
        <button type="button" onclick="removeArrivalExtraService(${idx})" class="pms-text-rose-500 pms-hover-text-rose-700 fw-bolder px-1 pms-cursor-pointer bg-transparent pms-border-none">&times;</button>
      </div>
    `).join('');
  }

  window.addEventListener('DOMContentLoaded', () => {
    try {
      setInitialDateTime();
      initPlanSelect2();
      initCompanySelect2();
      initArrivalExtraServicesSelect2();
      if (typeof $ !== 'undefined') {
        $('#company-select').off('change.corpSync').on('change.corpSync', function() {
          toggleNewCompany(this);
        });
      }
    } catch (e) {
      console.warn('PMS Init Error:', e);
    }
  });

  /* ==========================================================================
     Guest QR Code Mobile Document / Camera Upload (5-Minute Security Window)
     ========================================================================== */
  window.currentGuestUploadToken = null;
  window.currentGuestUploadUrl = null;
  window.guestUploadCountdownInterval = null;
  window.guestUploadPollInterval = null;

  async function initGuestUploadSession() {
    stopGuestUploadSession();

    // Reset card UI
    const overlay = document.getElementById('qr-expired-overlay');
    if (overlay) overlay.classList.add('d-none');
    const timerText = document.getElementById('qr-countdown-text');
    if (timerText) timerText.textContent = '05:00';
    const statusPill = document.getElementById('qr-live-status-pill');
    if (statusPill) {
      statusPill.className = 'pms-text-10px fw-bold pms-text-emerald-700 pms-bg-emerald-100-80 px-2 pms-py-0-5 rounded-pill d-inline-flex align-items-center gap-1';
      statusPill.innerHTML = '<i class="fa-solid fa-circle-check"></i> Live Ready';
    }

    // Read current primary guest inputs
    const guestBlock = document.querySelector('.guest-block');
    const gName = guestBlock?.querySelector('input[name="guest_name"]')?.value?.trim() || 'Guest #1';
    const gMobile = guestBlock?.querySelector('input[name="mobile"]')?.value?.trim() || '';
    const roomSelect = guestBlock?.querySelector('select[name="room_id"]');
    const roomNo = roomSelect?.selectedOptions?.[0]?.dataset?.roomNo || roomSelect?.value || '';
    const reserveIdInput = document.getElementById('input-reserve-id');
    const reserveId = reserveIdInput?.value?.trim() || '';

    // Update text labels on the card
    const nameLabel = document.getElementById('pass-guest-name-text');
    if (nameLabel) nameLabel.textContent = gName || 'Guest Primary';
    const mobileLabel = document.getElementById('pass-guest-mobile-text');
    if (mobileLabel) mobileLabel.textContent = gMobile ? `+91 ${gMobile}` : '+91 --';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    try {
      const response = await fetch("{{ route('frontoffice.guest-upload.init') }}", {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrfToken || ''
        },
        body: JSON.stringify({
          guest_name: gName,
          mobile: gMobile,
          room: roomNo,
          reserve_id: reserveId
        })
      });

      const data = await response.json();
      if (!data.success) return;

      window.currentGuestUploadToken = data.token;
      window.currentGuestUploadUrl = data.upload_url;

      const tokenInput = document.getElementById('reserve-guest-upload-token');
      if (tokenInput) tokenInput.value = data.token;

      const qrImg = document.getElementById('guest-qr-image');
      if (qrImg) qrImg.src = data.qr_image_url;
      document.querySelectorAll('.guest-row-qr-thumb').forEach(img => {
        if (data.qr_image_url) img.src = data.qr_image_url;
      });

      // Start 5-Minute Countdown
      let secondsLeft = parseInt(data.expires_in_seconds) || 300;
      window.guestUploadCountdownInterval = setInterval(() => {
        if (secondsLeft <= 0) {
          stopGuestUploadSession(false);
          if (overlay) overlay.classList.remove('d-none');
          if (timerText) timerText.textContent = '00:00 (Expired)';
          if (statusPill) {
            statusPill.className = 'pms-text-10px fw-bold pms-text-amber-700 pms-bg-amber-100-80 px-2 pms-py-0-5 rounded-pill d-inline-flex align-items-center gap-1';
            statusPill.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> Link Expired';
          }
          return;
        }

        const m = Math.floor(secondsLeft / 60);
        const s = secondsLeft % 60;
        if (timerText) {
          timerText.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        }
        secondsLeft--;
      }, 1000);

      // Start Polling for uploads every 2.5 seconds
      window.guestUploadPollInterval = setInterval(async () => {
        if (!window.currentGuestUploadToken) return;
        try {
          const pollRes = await fetch(`{{ url('front-office/guest-upload/status') }}/${window.currentGuestUploadToken}`);
          const pollData = await pollRes.json();

          if (!pollData.success) return;

          if (pollData.status === 'expired') {
            stopGuestUploadSession(false);
            if (overlay) overlay.classList.remove('d-none');
            if (timerText) timerText.textContent = '00:00 (Expired)';
            return;
          }

          if (pollData.status === 'completed' && Array.isArray(pollData.documents) && pollData.documents.length > 0) {
            clearInterval(window.guestUploadPollInterval);
            handleGuestUploadCompleted(pollData);
          }
        } catch (e) {
          console.error('QR Poll Error:', e);
        }
      }, 2500);

    } catch (err) {
      console.error('Error initializing guest upload session:', err);
    }
  }

  function stopGuestUploadSession(clearToken = true) {
    if (window.guestUploadCountdownInterval) {
      clearInterval(window.guestUploadCountdownInterval);
      window.guestUploadCountdownInterval = null;
    }
    if (window.guestUploadPollInterval) {
      clearInterval(window.guestUploadPollInterval);
      window.guestUploadPollInterval = null;
    }
    if (clearToken) {
      window.currentGuestUploadToken = null;
      window.currentGuestUploadUrl = null;
    }
  }

  function regenerateGuestQrSession() {
    stopGuestUploadSession();
    initGuestUploadSession();
    if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
      PmsAlert.toast('New 5-minute QR scan link generated!', 'success');
    }
  }

  function copyGuestUploadLink() {
    if (!window.currentGuestUploadUrl) {
      if (typeof PmsAlert !== 'undefined' && PmsAlert.toast) {
        PmsAlert.toast('Upload QR link is still generating...', 'info');
      }
      return;
    }
    navigator.clipboard.writeText(window.currentGuestUploadUrl).then(() => {
      if (typeof Swal !== 'undefined') {
        const Toast = Swal.mixin({
          toast: true,
          position: 'top-end',
          showConfirmButton: false,
          timer: 2500,
        });
        Toast.fire({
          icon: 'success',
          title: '📋 Mobile KYC Link copied! Share with guest.'
        });
      } else {
        alert('Upload link copied to clipboard!');
      }
    }).catch(err => {
      prompt('Copy this link:', window.currentGuestUploadUrl);
    });
  }

  function handleGuestUploadCompleted(data) {
    // 1. Store in hidden form field
    const docsInput = document.getElementById('reserve-uploaded-documents');
    if (docsInput) docsInput.value = JSON.stringify(data.documents);

    // 2. Update status badge
    const statusPill = document.getElementById('qr-live-status-pill');
    if (statusPill) {
      statusPill.className = 'pms-text-10px fw-bold pms-text-emerald-800 pms-bg-emerald-100 px-2 pms-py-0-5 rounded-pill d-inline-flex align-items-center gap-1';
      statusPill.innerHTML = `<i class="fa-solid fa-circle-check"></i> KYC Received (${data.documents_count})`;
    }

    // 3. Render thumbnails in Desktop Check-in modal
    const section = document.getElementById('guest-uploaded-docs-section');
    const grid = document.getElementById('guest-uploaded-docs-grid');
    const countLabel = document.getElementById('uploaded-docs-count');

    if (section && grid) {
      section.classList.remove('d-none');
      if (countLabel) countLabel.textContent = data.documents_count;

      grid.innerHTML = data.documents.map(doc => {
        const rawUrl = doc.url || '';
        const imgUrl = (typeof window.resolveAppAsset === 'function')
          ? window.resolveAppAsset(rawUrl)
          : (rawUrl.startsWith('http://') || rawUrl.startsWith('https://') || rawUrl.startsWith('//')
              ? rawUrl
              : (("{{ rtrim(config('app.image_path') ?: asset(''), '/') }}/") + rawUrl.replace(/^\/+/, '')));

        return `
        <div class="position-relative group rounded-2 overflow-hidden border pms-border-emerald-300 bg-white p-1 text-center shadow-sm">
          <a href="${imgUrl}" target="_blank" title="View Full Document">
            <img src="${imgUrl}" class="w-100 pms-h-14 pms-object-cover rounded-1 pms-hover-opacity-90 pms-transition-opacity">
          </a>
          <div class="pms-text-9px fw-bold pms-text-slate-700 text-truncate mt-1" title="${doc.name || doc.type}">
            ${doc.type || 'Document'}
          </div>
        </div>
      `;
      }).join('');
    }

    // 4. Auto-populate Identity Card Type & Number in the active guest row (or primary row)
    const targetGuestRow = window.activeQrGuestBlock || document.querySelector('.guest-block');
    if (data.id_card_type && targetGuestRow) {
      const idSelect = targetGuestRow.querySelector('.pms-select-idtype');
      if (idSelect) {
        const needle = String(data.id_card_type).toLowerCase().trim();
        const keywords = ['aadhaar', 'aadhar', 'passport', 'driving', 'license', 'voter', 'pan', 'govt', 'government', 'other'];
        for (let opt of idSelect.options) {
          if (!opt.value) continue;
          const hay = opt.text.toLowerCase().trim();
          if (!hay) continue;
          if (hay === needle || hay.includes(needle) || needle.includes(hay)
            || keywords.some(k => needle.includes(k) && hay.includes(k))
            || (needle.includes('aadhar') && hay.includes('aadhaar'))
            || (needle.includes('aadhaar') && hay.includes('aadhar'))
            || (needle.includes('govt') && hay.includes('government'))) {
            idSelect.value = opt.value;
            break;
          }
        }
        idSelect.dispatchEvent(new Event('change', { bubbles: true }));
        if (window.jQuery && window.jQuery(idSelect).hasClass('select2-hidden-accessible')) {
          window.jQuery(idSelect).trigger('change');
        }
      }
    }
    if (data.id_card_number && targetGuestRow) {
      const idInput = targetGuestRow.querySelector('.guest-id-number');
      if (idInput) {
        idInput.value = data.id_card_number;
      }
    }

    // 5. Toast notification for receptionist
    if (typeof Swal !== 'undefined') {
      const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 4000,
        timerProgressBar: true
      });
      Toast.fire({
        icon: 'success',
        title: `📸 ${data.documents_count} KYC Document(s) Received from Mobile!`
      });
    }
  }

  let syncSessionDebounce = null;
  function syncGuestUploadSessionData() {
    if (!window.currentGuestUploadToken) return;
    clearTimeout(syncSessionDebounce);
    syncSessionDebounce = setTimeout(() => {
      const guestBlock = document.querySelector('.guest-block');
      const gName = guestBlock?.querySelector('input[name="guest_name"]')?.value?.trim();
      const gMobile = guestBlock?.querySelector('input[name="mobile"]')?.value?.trim();
      const roomSelect = guestBlock?.querySelector('select[name="room_id"]');
      const roomNo = roomSelect?.selectedOptions?.[0]?.dataset?.roomNo || roomSelect?.value;
      const reserveIdInput = document.getElementById('input-reserve-id');
      const reserveId = reserveIdInput?.value?.trim();

      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
      fetch(`{{ url('front-office/guest-upload/sync') }}/${window.currentGuestUploadToken}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrfToken || ''
        },
        body: JSON.stringify({
          guest_name: gName,
          mobile: gMobile,
          room: roomNo,
          reserve_id: reserveId
        })
      }).catch(() => {});
    }, 500);
  }

  // Live Sync Primary Guest inputs to Pass Card and Session
  document.addEventListener('input', (e) => {
    if (e.target.matches('input[name="guest_name"]') || e.target.classList.contains('guest-name-input')) {
      const firstGuestBlock = document.querySelector('.guest-block');
      if (firstGuestBlock && firstGuestBlock.contains(e.target)) {
        const passName = document.getElementById('pass-guest-name-text');
        if (passName) passName.textContent = e.target.value.trim() || 'Guest Primary';
        syncGuestUploadSessionData();
      }
    }
    if (e.target.matches('input[name="mobile"]') || e.target.classList.contains('guest-mobile-input')) {
      const firstGuestBlock = document.querySelector('.guest-block');
      if (firstGuestBlock && firstGuestBlock.contains(e.target)) {
        const passMobile = document.getElementById('pass-guest-mobile-text');
        if (passMobile) passMobile.textContent = e.target.value.trim() ? `+91 ${e.target.value.trim()}` : '+91 --';
        syncGuestUploadSessionData();
      }
    }
  });

  document.addEventListener('change', (e) => {
    if (e.target.matches('select[name="room_id"]') || e.target.classList.contains('select-room-no')) {
      syncGuestUploadSessionData();
    }
  });

  window.initGuestUploadSession = initGuestUploadSession;
  window.stopGuestUploadSession = stopGuestUploadSession;
  window.regenerateGuestQrSession = regenerateGuestQrSession;
  window.copyGuestUploadLink = copyGuestUploadLink;
  window.focusGuestQrPass = focusGuestQrPass;
  window.closeGuestQrModal = closeGuestQrModal;

  function initGuestTableSelect2(scopeEl) {
    if (typeof $ === 'undefined' || !$.fn.select2) return;
    const $root = scopeEl ? $(scopeEl) : $('#guests-container');
    $root.find('select.pms-table-searchable').each(function() {
      const $sel = $(this);
      if ($sel.hasClass('select2-hidden-accessible')) {
        $sel.select2('destroy');
      }
      $sel.select2({
        width: '100%',
        dropdownParent: $('body')
      });
    });
  }
  window.initGuestTableSelect2 = initGuestTableSelect2;

  document.addEventListener('DOMContentLoaded', () => {
    const pageContainer = document.getElementById('reserve-page-container');
    if (document.getElementById('guests-container')) {
      initGuestTableSelect2(document.getElementById('guests-container'));
    }
    if (!pageContainer) return;
    const mode = pageContainer.dataset.mode || 'arrival';
    if (mode === 'checkin') {
      const rm = pageContainer.dataset.room || null;
      const cat = pageContainer.dataset.categoryId || null;
      const fl = pageContainer.dataset.floorId || null;
      if (typeof openReservationModal === 'function') {
        openReservationModal(rm, cat, fl);
      }
    } else {
      if (typeof openAddArrivalModal === 'function') {
        openAddArrivalModal();
      }
    }
    if (typeof toggleResType === 'function') {
      toggleResType();
    }
    if (typeof updateAddGuestButtonState === 'function') {
      updateAddGuestButtonState();
    }
  });
</script>
