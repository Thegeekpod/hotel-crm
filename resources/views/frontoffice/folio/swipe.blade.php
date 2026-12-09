@extends('frontoffice.layouts.app')

@section('title', 'Room Swipe / Transfer - ' . ($folio['reserve_id'] ?? 'Folio'))

@section('content')
@php
  $pg = $folio['primary_guest'] ?? [];
  $rooms = array_values(array_filter($folio['rooms'] ?? [], fn($r) => empty($r['is_checked_out'])));
@endphp

<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    <!-- Header -->
    <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
      <div class="flex items-center gap-3 flex-1 min-w-0">
        <a href="{{ route('frontoffice.folio') }}" class="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors shrink-0" title="Back to Settlements">
          <i class="fa-solid fa-arrow-left text-xs"></i>
        </a>
        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-base sm:text-lg font-bold text-slate-900 m-0">Room Swipe / Transfer</h1>
            <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-mono font-semibold shrink-0">{{ $folio['reserve_id'] }}</span>
          </div>
          <p class="text-xs text-slate-500 mt-0.5 m-0">
            {{ $pg['name'] ?? 'Guest' }} &bull; Check-In: {{ $folio['checkin_date_fmt'] }} &bull; Check-Out: {{ $folio['checkout_date_fmt'] }}
          </p>
        </div>
      </div>
      <div class="flex items-center gap-2 flex-wrap shrink-0">
        <a href="{{ route('frontoffice.folio.view', $folio['id']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition-colors">
          <i class="fa-solid fa-eye text-slate-400"></i>
          <span>View Folio</span>
        </a>
      </div>
    </div>

    @if(count($rooms) === 0)
      <div class="bg-white border border-slate-200 rounded-2xl p-10 text-center">
        <div class="text-2xl text-slate-400 mb-2"><i class="fa-solid fa-bed"></i></div>
        <div class="text-sm font-bold text-slate-700">No active rooms available to swipe for this reservation.</div>
      </div>
    @else
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

        <!-- Left: Source Room & Occupants + Target Room Selection -->
        <div class="lg:col-span-7 space-y-4">

          <!-- Step 1: Select Current Room -->
          <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
            <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-3 border-b border-slate-100">
              1. Select Source Room
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
              @foreach($rooms as $idx => $rm)
                <label class="swipe-source-card flex items-center justify-between p-3 rounded-xl border cursor-pointer transition-all {{ $idx === 0 ? 'bg-indigo-50 border-indigo-400 ring-1 ring-indigo-300' : 'bg-slate-50 border-slate-200 hover:bg-slate-100' }}">
                  <div class="flex items-center gap-2.5">
                    <input type="radio" name="swipe_from_room" value="{{ $rm['room_id'] }}" data-rate="{{ (float)($rm['rate'] ?? 0) }}" {{ $idx === 0 ? 'checked' : '' }} onchange="loadSwipeAvailableRooms({{ $rm['room_id'] }})" class="accent-indigo-600 cursor-pointer">
                    <div>
                      <div class="text-xs font-black text-slate-800">R{{ preg_replace('/^r/i', '', trim((string)($rm['room_number'] ?? ''))) }} &bull; {{ $rm['category'] }}</div>
                      <div class="text-[11px] text-slate-500">Floor {{ $rm['floor'] }} &bull; ₹{{ number_format($rm['rate'] ?? 0, 2) }}/N</div>
                    </div>
                  </div>
                </label>
              @endforeach
            </div>
          </div>

          <!-- Step 2: Occupants to Transfer -->
          <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
            <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-3 border-b border-slate-100">
              2. Occupant(s) Moving
            </h2>
            <div id="swipe-occupants-list" class="space-y-2 text-xs text-slate-500">
              Loading occupants...
            </div>
          </div>

          <!-- Step 3: Available Target Rooms -->
          <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
            <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-3 border-b border-slate-100">
              3. Select Destination Room
            </h2>
            <div id="swipe-target-rooms-list" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs text-slate-500">
              Loading available rooms...
            </div>
          </div>

        </div>

        <!-- Right: Transfer Schedule, Rate & Confirm -->
        <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-18">
          <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs space-y-3.5">
            <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider m-0 pb-2.5 border-b border-slate-100 flex items-center gap-2">
              <i class="fa-solid fa-arrow-right-arrow-left text-indigo-600"></i> Transfer Details &amp; Tariff
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Transfer Date</label>
                <input type="date" id="swipe-transfer-date" value="{{ now()->toDateString() }}" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono font-bold text-slate-800">
              </div>
              <div>
                <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">New Room Rate (₹/Night)</label>
                <input type="number" step="0.01" min="0" id="swipe-new-rate" value="0" class="w-full px-3 py-2 rounded-xl border border-indigo-300 bg-indigo-50/40 font-mono font-black text-sm text-slate-900">
              </div>
            </div>

            <div>
              <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Reason for Room Swipe</label>
              <input type="text" id="swipe-reason" placeholder="e.g. Guest requested upgrade / AC issue..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-800">
            </div>

            <div>
              <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Remarks</label>
              <textarea id="swipe-remarks" rows="2" placeholder="Optional note..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-800"></textarea>
            </div>

            <button type="button" id="btn-confirm-swipe" onclick="submitRoomSwipePage()" class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white font-extrabold text-xs sm:text-sm shadow-sm transition-all cursor-pointer flex items-center justify-center gap-2">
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
        lbl.className = 'swipe-source-card flex items-center justify-between p-3 rounded-xl border cursor-pointer transition-all bg-indigo-50 border-indigo-400 ring-1 ring-indigo-300';
      } else {
        lbl.className = 'swipe-source-card flex items-center justify-between p-3 rounded-xl border cursor-pointer transition-all bg-slate-50 border-slate-200 hover:bg-slate-100';
      }
    });

    const occList = document.getElementById('swipe-occupants-list');
    const targetList = document.getElementById('swipe-target-rooms-list');
    if (occList) occList.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Loading occupants...';
    if (targetList) targetList.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Loading available rooms...';
    swipeSelectedToRoomId = null;

    try {
      const url = `{{ route('frontoffice.room-swipe.available') }}?booking_id=${swipeMasterBookingId}&from_room_id=${fromRoomId}`;
      const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
      const data = await res.json();

      if (!data.success) {
        if (targetList) targetList.innerHTML = `<div class="col-span-2 text-rose-600 font-bold">${data.message || 'Failed to load rooms.'}</div>`;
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
          <label class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
            <span class="flex items-center gap-2 font-bold text-slate-800">
              <input type="checkbox" name="swipe_occupant_ids[]" value="${o.booking_id}" checked class="accent-indigo-600 w-4 h-4 cursor-pointer">
              <span>${o.guest_name}</span>
              ${o.is_primary ? '<span class="px-1.5 py-0.2 rounded bg-indigo-100 text-indigo-700 text-[9px] font-black uppercase">Primary</span>' : ''}
            </span>
            <span class="font-mono text-slate-500 text-[11px]">${o.mobile || ''}</span>
          </label>
        `).join('') : '<div class="text-slate-400">No active occupants found in this room.</div>';
      }

      const avail = data.available_rooms || [];
      if (targetList) {
        if (avail.length === 0) {
          targetList.innerHTML = '<div class="col-span-2 text-amber-700 bg-amber-50 border border-amber-200 p-3 rounded-xl font-bold">No vacant rooms available for the stay window.</div>';
        } else {
          targetList.innerHTML = avail.map(rm => `
            <label class="swipe-target-card flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-emerald-50/50 cursor-pointer transition-all">
              <div class="flex items-center gap-2.5">
                <input type="radio" name="swipe_to_room" value="${rm.id}" data-rate="${rm.rate}" onchange="onSelectTargetSwipeRoom(this)" class="accent-emerald-600 cursor-pointer">
                <div>
                  <div class="text-xs font-black text-slate-800">R${String(rm.room_number || '').replace(/^r/i, '')} &bull; ${rm.category}</div>
                  <div class="text-[11px] text-slate-500">Floor ${rm.floor} &bull; ${rm.bedding || ''}</div>
                </div>
              </div>
              <div class="text-right font-mono font-black text-xs text-emerald-700">₹${Number(rm.rate || 0).toLocaleString('en-IN')}</div>
            </label>
          `).join('');
        }
      }
    } catch (e) {
      if (targetList) targetList.innerHTML = '<div class="col-span-2 text-rose-600 font-bold">Error loading available rooms.</div>';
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
        lbl.className = 'swipe-target-card flex items-center justify-between p-3 rounded-xl border border-emerald-400 bg-emerald-50 ring-1 ring-emerald-300 cursor-pointer transition-all';
      } else {
        lbl.className = 'swipe-target-card flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-emerald-50/50 cursor-pointer transition-all';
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
