@extends('frontoffice.layouts.app')

@section('title', 'Room Swipe / Transfer - ' . ($folio['reserve_id'] ?? 'Folio'))

@section('content')
@php
  $pg = $folio['primary_guest'] ?? [];
  $rooms = array_values(array_filter($folio['rooms'] ?? [], fn($r) => empty($r['is_checked_out'])));
@endphp

<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 d-flex flex-column gap-3 pms-page-container">

    <!-- Header -->
    <div class="bg-white border pms-border-slate-200 rounded-3 p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between pms-gap-3">
      <div class="d-flex align-items-center pms-gap-3 pms-flex-1 pms-min-w-0">
        <a href="{{ route('frontoffice.folio') }}" class="pms-w-9 pms-h-9 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center pms-transition-colors flex-shrink-0" title="Back to Settlements">
          <i class="fa-solid fa-arrow-left pms-text-xs"></i>
        </a>
        <div class="pms-min-w-0 pms-flex-1">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="pms-text-base pms-sm-text-lg fw-bold pms-text-slate-900 m-0">Room Swipe / Transfer</h1>
            <span class="px-2 pms-py-0-5 rounded-1 pms-bg-slate-100 border pms-border-slate-200 pms-text-slate-700 pms-text-11px font-monospace fw-semibold flex-shrink-0">{{ $folio['reserve_id'] }}</span>
          </div>
          <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5 m-0">
            {{ $pg['name'] ?? 'Guest' }} &bull; Check-In: {{ $folio['checkin_date_fmt'] }} &bull; Check-Out: {{ $folio['checkout_date_fmt'] }}
          </p>
        </div>
      </div>
      <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0">
        <a href="{{ route('frontoffice.folio.view', $folio['id']) }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 bg-white pms-hover-bg-slate-50 border pms-border-slate-200 pms-text-slate-700 pms-text-xs fw-semibold pms-transition-colors">
          <i class="fa-solid fa-eye pms-text-slate-400"></i>
          <span>View Folio</span>
        </a>
      </div>
    </div>

    @if(count($rooms) === 0)
      <div class="bg-white border pms-border-slate-200 rounded-4 pms-p-10 text-center">
        <div class="pms-text-2xl pms-text-slate-400 mb-2"><i class="fa-solid fa-bed"></i></div>
        <div class="pms-text-sm fw-bold pms-text-slate-700">No active rooms available to swipe for this reservation.</div>
      </div>
    @else
      <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-12 gap-3 align-items-start">

        <!-- Left: Source Room & Occupants + Target Room Selection -->
        <div class="pms-lg-col-span-7 pms-space-y-4">

          <!-- Step 1: Select Current Room -->
          <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm">
            <h2 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pms-pb-2-5 pms-mb-3 border-bottom pms-border-slate-100">
              1. Select Source Room
            </h2>
            <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5">
              @foreach($rooms as $idx => $rm)
                <label class="swipe-source-card d-flex align-items-center justify-content-between pms-p-3 rounded-3 border pms-cursor-pointer pms-transition-all {{ $idx === 0 ? 'pms-bg-indigo-50 pms-border-indigo-400 pms-ring-1 pms-ring-indigo-300' : 'pms-bg-slate-50 pms-border-slate-200 pms-hover-bg-slate-100' }}">
                  <div class="d-flex align-items-center pms-gap-2-5">
                    <input type="radio" name="swipe_from_room" value="{{ $rm['room_id'] }}" data-rate="{{ (float)($rm['rate'] ?? 0) }}" {{ $idx === 0 ? 'checked' : '' }} onchange="loadSwipeAvailableRooms({{ $rm['room_id'] }})" class="pms-accent-indigo-600 pms-cursor-pointer">
                    <div>
                      <div class="pms-text-xs fw-bolder pms-text-slate-800">R{{ preg_replace('/^r/i', '', trim((string)($rm['room_number'] ?? ''))) }} &bull; {{ $rm['category'] }}</div>
                      <div class="pms-text-11px pms-text-slate-500">Floor {{ $rm['floor'] }} &bull; ₹{{ number_format($rm['rate'] ?? 0, 2) }}/N</div>
                    </div>
                  </div>
                </label>
              @endforeach
            </div>
          </div>

          <!-- Step 2: Occupants to Transfer -->
          <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm">
            <h2 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pms-pb-2-5 pms-mb-3 border-bottom pms-border-slate-100">
              2. Occupant(s) Moving
            </h2>
            <div id="swipe-occupants-list" class="pms-space-y-2 pms-text-xs pms-text-slate-500">
              Loading occupants...
            </div>
          </div>

          <!-- Step 3: Available Target Rooms -->
          <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm">
            <h2 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pms-pb-2-5 pms-mb-3 border-bottom pms-border-slate-100">
              3. Select Destination Room
            </h2>
            <div id="swipe-target-rooms-list" class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5 pms-text-xs pms-text-slate-500">
              Loading available rooms...
            </div>
          </div>

        </div>

        <!-- Right: Transfer Schedule, Rate & Confirm -->
        <div class="pms-lg-col-span-5 pms-space-y-4 pms-lg-sticky pms-lg-top-18">
          <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm pms-space-y-3-5">
            <h2 class="pms-text-xs fw-bolder pms-text-slate-800 text-uppercase pms-tracking-wider m-0 pms-pb-2-5 border-bottom pms-border-slate-100 d-flex align-items-center gap-2">
              <i class="fa-solid fa-arrow-right-arrow-left pms-text-indigo-600"></i> Transfer Details &amp; Tariff
            </h2>

            <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
              <div>
                <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Transfer Date</label>
                <input type="date" id="swipe-transfer-date" value="{{ now()->toDateString() }}" class="w-100 pms-px-3 py-2 rounded-3 border pms-border-slate-200 pms-text-xs font-monospace fw-bold pms-text-slate-800">
              </div>
              <div>
                <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">New Room Rate (₹/Night)</label>
                <input type="number" step="0.01" min="0" id="swipe-new-rate" value="0" class="w-100 pms-px-3 py-2 rounded-3 border pms-border-indigo-300 pms-bg-indigo-50-40 font-monospace fw-bolder pms-text-sm pms-text-slate-900">
              </div>
            </div>

            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Reason for Room Swipe</label>
              <input type="text" id="swipe-reason" placeholder="e.g. Guest requested upgrade / AC issue..." class="w-100 pms-px-3 py-2 rounded-3 border pms-border-slate-200 pms-text-xs fw-medium pms-text-slate-800">
            </div>

            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Remarks</label>
              <textarea id="swipe-remarks" rows="2" placeholder="Optional note..." class="w-100 pms-px-3 py-2 rounded-3 border pms-border-slate-200 pms-text-xs fw-medium pms-text-slate-800"></textarea>
            </div>

            <button type="button" id="btn-confirm-swipe" onclick="submitRoomSwipePage()" class="w-100 pms-py-2-5 px-3 rounded-3 pms-bg-gradient-to-r pms-from-indigo-600 pms-to-violet-600 pms-hover-from-indigo-700 pms-hover-to-violet-700 text-white fw-bold pms-text-xs pms-sm-text-sm shadow-sm pms-transition-all pms-cursor-pointer d-flex align-items-center justify-content-center gap-2">
              <i class="fa-solid fa-check"></i>
              <span>Confirm Room Swipe</span>
            </button>
          </div>
        </div>

      </div>
    @endif

  </div>
</main>
@endsection

@push('scripts')
<script>
  const swipeMasterBookingId = {{ (int)$folio['id'] }};
  let swipeSelectedToRoomId = null;

  document.addEventListener('DOMContentLoaded', function() {
    const firstChecked = document.querySelector('input[name="swipe_from_room"]:checked');
    if (firstChecked) {
      loadSwipeAvailableRooms(firstChecked.value);
    }
  });

  async function loadSwipeAvailableRooms(fromRoomId) {
    // Highlight selected source card
    document.querySelectorAll('.swipe-source-card').forEach(lbl => {
      const r = lbl.querySelector('input[type="radio"]');
      if (r && r.checked) {
        lbl.className = 'swipe-source-card d-flex align-items-center justify-content-between pms-p-3 rounded-3 border pms-cursor-pointer pms-transition-all pms-bg-indigo-50 pms-border-indigo-400 pms-ring-1 pms-ring-indigo-300';
      } else {
        lbl.className = 'swipe-source-card d-flex align-items-center justify-content-between pms-p-3 rounded-3 border pms-cursor-pointer pms-transition-all pms-bg-slate-50 pms-border-slate-200 pms-hover-bg-slate-100';
      }
    });

    const occList = document.getElementById('swipe-occupants-list');
    const targetList = document.getElementById('swipe-target-rooms-list');
    if (occList) occList.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Loading occupants...';
    if (targetList) targetList.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Loading available rooms...';
    swipeSelectedToRoomId = null;

    try {
      const url = `{{ route('frontoffice.room-swipe.available') }}?booking_id=${swipeMasterBookingId}&from_room_id=${fromRoomId}`;
      const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
      const data = await res.json();

      if (!data.success) {
        if (targetList) targetList.innerHTML = `<div class="pms-col-span-2 pms-text-rose-600 fw-bold">${data.message || 'Failed to load rooms.'}</div>`;
        return;
      }

      // Auto-fill New Room Rate with the previous (source) room's current rent
      const sourceRadio = document.querySelector(`input[name="swipe_from_room"][value="${fromRoomId}"]`);
      const prevRate = Number(data.from_room?.rate ?? sourceRadio?.dataset.rate ?? 0);
      const rateInp = document.getElementById('swipe-new-rate');
      if (rateInp) {
        rateInp.value = prevRate.toFixed(2);
      }

      const occs = data.occupants || [];
      if (occList) {
        occList.innerHTML = occs.length > 0 ? occs.map(o => `
          <label class="d-flex align-items-center justify-content-between pms-p-2-5 rounded-3 pms-bg-slate-50 border pms-border-slate-200 pms-cursor-pointer">
            <span class="d-flex align-items-center gap-2 fw-bold pms-text-slate-800">
              <input type="checkbox" name="swipe_occupant_ids[]" value="${o.booking_id}" checked class="pms-accent-indigo-600 pms-w-4 pms-h-4 pms-cursor-pointer">
              <span>${o.guest_name}</span>
              ${o.is_primary ? '<span class="pms-px-1-5 pms-py-0-2 rounded-1 pms-bg-indigo-100 pms-text-indigo-700 pms-text-9px fw-bolder text-uppercase">Primary</span>' : ''}
            </span>
            <span class="font-monospace pms-text-slate-500 pms-text-11px">${o.mobile || ''}</span>
          </label>
        `).join('') : '<div class="pms-text-slate-400">No active occupants found in this room.</div>';
      }

      const avail = data.available_rooms || [];
      if (targetList) {
        if (avail.length === 0) {
          targetList.innerHTML = '<div class="pms-col-span-2 pms-text-amber-700 pms-bg-amber-50 border pms-border-amber-200 pms-p-3 rounded-3 fw-bold">No vacant rooms available for the stay window.</div>';
        } else {
          targetList.innerHTML = avail.map(rm => `
            <label class="swipe-target-card d-flex align-items-center justify-content-between pms-p-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50 pms-hover-bg-emerald-50-50 pms-cursor-pointer pms-transition-all">
              <div class="d-flex align-items-center pms-gap-2-5">
                <input type="radio" name="swipe_to_room" value="${rm.id}" data-rate="${rm.rate}" onchange="onSelectTargetSwipeRoom(this)" class="pms-accent-emerald-600 pms-cursor-pointer">
                <div>
                  <div class="pms-text-xs fw-bolder pms-text-slate-800">R${String(rm.room_number || '').replace(/^r/i, '')} &bull; ${rm.category}</div>
                  <div class="pms-text-11px pms-text-slate-500">Floor ${rm.floor} &bull; ${rm.bedding || ''}</div>
                </div>
              </div>
              <div class="text-end font-monospace fw-bolder pms-text-xs pms-text-emerald-700">₹${Number(rm.rate || 0).toLocaleString('en-IN')}</div>
            </label>
          `).join('');
        }
      }
    } catch (e) {
      if (targetList) targetList.innerHTML = '<div class="pms-col-span-2 pms-text-rose-600 fw-bold">Error loading available rooms.</div>';
    }
  }

  function onSelectTargetSwipeRoom(radio) {
    swipeSelectedToRoomId = radio.value;
    // Preserve previous room's rent in #swipe-new-rate (user can edit manually if desired)
    const rateInp = document.getElementById('swipe-new-rate');
    if (rateInp && (rateInp.value === '' || Number(rateInp.value) === 0)) {
      const srcRadio = document.querySelector('input[name="swipe_from_room"]:checked');
      const fallbackRate = Number(srcRadio?.dataset.rate || 0);
      if (fallbackRate > 0) {
        rateInp.value = fallbackRate.toFixed(2);
      }
    }
    document.querySelectorAll('.swipe-target-card').forEach(lbl => {
      const r = lbl.querySelector('input[type="radio"]');
      if (r && r.checked) {
        lbl.className = 'swipe-target-card d-flex align-items-center justify-content-between pms-p-3 rounded-3 border pms-border-emerald-400 pms-bg-emerald-50 pms-ring-1 pms-ring-emerald-300 pms-cursor-pointer pms-transition-all';
      } else {
        lbl.className = 'swipe-target-card d-flex align-items-center justify-content-between pms-p-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50 pms-hover-bg-emerald-50-50 pms-cursor-pointer pms-transition-all';
      }
    });
  }

  async function submitRoomSwipePage() {
    const fromRoomId = document.querySelector('input[name="swipe_from_room"]:checked')?.value;
    const toRoomId = swipeSelectedToRoomId || document.querySelector('input[name="swipe_to_room"]:checked')?.value;
    const occIds = Array.from(document.querySelectorAll('input[name="swipe_occupant_ids[]"]:checked')).map(c => Number(c.value));
    const transferDate = document.getElementById('swipe-transfer-date')?.value;
    const newRate = parseFloat(document.getElementById('swipe-new-rate')?.value || 0);
    const reason = document.getElementById('swipe-reason')?.value || '';
    const remarks = document.getElementById('swipe-remarks')?.value || '';

    if (!fromRoomId || !toRoomId) {
      Swal.fire({ icon: 'warning', title: 'Select Rooms', text: 'Please select both source and destination rooms.' });
      return;
    }
    if (occIds.length === 0) {
      Swal.fire({ icon: 'warning', title: 'Select Occupant', text: 'Please select at least one occupant to transfer.' });
      return;
    }

    const btn = document.getElementById('btn-confirm-swipe');
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing Swipe...';
    }

    try {
      const res = await fetch(`{{ route('frontoffice.room-swipe.process') }}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          master_booking_id: swipeMasterBookingId,
          from_room_id: fromRoomId,
          to_room_id: toRoomId,
          transfer_date: transferDate,
          transferred_booking_ids: occIds,
          new_room_rate: newRate,
          reason: reason,
          remarks: remarks
        })
      });
      const data = await res.json();
      if (data.success) {
        Swal.fire({ icon: 'success', title: 'Room Swiped!', text: data.message || 'Room transferred successfully!' }).then(() => {
          window.location.href = `{{ route('frontoffice.folio.view', $folio['id']) }}`;
        });
      } else {
        Swal.fire({ icon: 'error', title: 'Swipe Failed', text: data.message || 'Could not swipe room.' });
      }
    } catch (e) {
      Swal.fire({ icon: 'error', title: 'Error', text: 'Network error during room swipe.' });
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check"></i><span>Confirm Room Swipe</span>';
      }
    }
  }
</script>
@endpush
