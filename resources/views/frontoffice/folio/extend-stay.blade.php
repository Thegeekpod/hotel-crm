@extends('frontoffice.layouts.app')

@section('title', 'Extend Stay - ' . ($folio['reserve_id'] ?? 'Booking'))

@section('content')
@php
  $pg = $folio['primary_guest'] ?? [];
  $backUrl = ($back === 'arrivals') ? route('frontoffice.arrivals') : route('frontoffice.folio');
  $backLabel = ($back === 'arrivals') ? 'Back to Arrivals' : 'Back to Settlements';
@endphp

<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    <!-- Header -->
    <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
      <div class="flex items-center gap-3 flex-1 min-w-0">
        <a href="{{ $backUrl }}" class="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors shrink-0" title="{{ $backLabel }}">
          <i class="fa-solid fa-arrow-left text-xs"></i>
        </a>
        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-base sm:text-lg font-bold text-slate-900 m-0">Extend Stay Duration</h1>
            <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-mono font-semibold shrink-0">{{ $folio['reserve_id'] }}</span>
          </div>
          <p class="text-xs text-slate-500 mt-0.5 m-0">
            {{ $pg['name'] ?? 'Guest' }} &bull; Current Check-In: {{ $folio['checkin_date_fmt'] }} &bull; Current Check-Out: {{ $folio['checkout_date_fmt'] }}
          </p>
        </div>
      </div>
      <div class="flex items-center gap-2 flex-wrap shrink-0">
        <a href="{{ $back === 'arrivals' ? route('frontoffice.arrivals.view', $folio['id']) : route('frontoffice.folio.view', $folio['id']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition-colors">
          <i class="fa-solid fa-eye text-slate-400"></i>
          <span>View Dossier</span>
        </a>
      </div>
    </div>

    <!-- Main 2-Column Content -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

      <!-- Left: Current Stay + New Date & Live Availability -->
      <div class="lg:col-span-7 space-y-4">
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs space-y-4">
          <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2.5 border-b border-slate-100 flex items-center gap-2">
            <i class="fa-solid fa-calendar-plus text-amber-600"></i> Select Extended Check-Out Date
          </h2>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
              <div class="text-[10px] font-bold text-slate-400 uppercase">Current Check-Out</div>
              <div class="font-mono font-black text-slate-800 mt-0.5" id="ext-curr-checkout-fmt">{{ $folio['checkout_date_fmt'] }}</div>
            </div>
            <div>
              <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">New Check-Out Date <span class="text-rose-500">*</span></label>
              <input type="date" id="ext-new-checkout-date" onchange="checkExtendAvailabilityPage()" class="w-full px-3 py-2 rounded-xl border border-amber-300 bg-amber-50/40 font-mono font-black text-xs text-slate-900 focus:outline-none focus:border-amber-600">
            </div>
            <div class="flex items-end">
              <button type="button" onclick="checkExtendAvailabilityPage()" class="w-full py-2 px-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold cursor-pointer transition-all">
                <i class="fa-solid fa-magnifying-glass mr-1"></i> Check Availability
              </button>
            </div>
          </div>

          <div id="ext-availability-box" class="text-xs text-slate-500 p-3 rounded-xl bg-slate-50 border border-slate-200">
            Loading room availability check...
          </div>

          <!-- Alternate Room Selection (only shown if conflict) -->
          <div id="ext-alt-room-wrap" class="hidden space-y-2 p-3 rounded-xl bg-amber-50 border border-amber-200">
            <div class="text-xs font-extrabold text-amber-900">
              <i class="fa-solid fa-triangle-exclamation mr-1"></i> Select an alternate available room for the extended nights:
            </div>
            <select id="ext-alt-room-select" class="w-full px-3 py-2 rounded-xl border border-amber-300 bg-white text-xs font-bold text-slate-800">
              <option value="">-- Keep Current Room (if available) --</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Right: Costing Recalculation & Confirm -->
      <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-18">
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs space-y-3 text-xs">
          <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider m-0 pb-2.5 border-b border-slate-100 flex items-center gap-2">
            <i class="fa-solid fa-calculator text-indigo-600"></i> Extension Costing Breakdown
          </h2>

          <div id="ext-costing-summary" class="space-y-1.5 text-slate-600">
            <div class="flex justify-between"><span>Additional Nights</span><span class="font-mono font-bold text-slate-900" id="ext-add-nights">-</span></div>
            <div class="flex justify-between"><span>Daily Room Tariff</span><span class="font-mono font-bold text-slate-900" id="ext-daily-rate">-</span></div>
            <div class="flex justify-between"><span>Additional Room Charges</span><span class="font-mono font-bold text-indigo-700" id="ext-add-tariff">-</span></div>
            <div class="flex justify-between pt-2 border-t border-slate-200 font-black text-slate-900 text-sm"><span>New Total Payable</span><span class="font-mono" id="ext-new-payable">-</span></div>
            <div class="flex justify-between font-bold text-rose-700"><span>New Balance Due</span><span class="font-mono" id="ext-new-balance">-</span></div>
          </div>

          <div>
            <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Remarks (Optional)</label>
            <textarea id="ext-remarks" rows="2" placeholder="Reason for extension..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-800"></textarea>
          </div>

          <button type="button" id="btn-confirm-extend" onclick="submitExtendStayPage()" class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-slate-950 font-extrabold text-xs sm:text-sm shadow-sm transition-all cursor-pointer flex items-center justify-center gap-2">
            <i class="fa-solid fa-check-double"></i>
            <span>Confirm Stay Extension</span>
          </button>
        </div>
      </div>

    </div>

  </div>
</main>
@endsection

@push('scripts')
<script>
  const extBookingId = {{ (int)$folio['id'] }};
  const extBackUrl = @json($backUrl);

  document.addEventListener('DOMContentLoaded', async function() {
    try {
      const res = await fetch(`{{ route('frontoffice.extend-stay.info') }}?booking_id=${extBookingId}`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      if (data.success && data.booking) {
        const curOut = data.booking.checkout_date;
        if (curOut) {
          const d = new Date(curOut);
          d.setDate(d.getDate() + 1);
          const nextIso = d.toISOString().split('T')[0];
          const inp = document.getElementById('ext-new-checkout-date');
          if (inp) {
            inp.min = nextIso;
            inp.value = nextIso;
          }
          checkExtendAvailabilityPage();
        }
      }
    } catch (e) {
      console.error(e);
    }
  });

  async function checkExtendAvailabilityPage() {
    const newOut = document.getElementById('ext-new-checkout-date')?.value;
    const box = document.getElementById('ext-availability-box');
    const altWrap = document.getElementById('ext-alt-room-wrap');
    const altSel = document.getElementById('ext-alt-room-select');
    if (!newOut) return;

    if (box) box.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Checking room availability...';

    try {
      const res = await fetch(`{{ route('frontoffice.extend-stay.check') }}?booking_id=${extBookingId}&new_checkout_date=${encodeURIComponent(newOut)}`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();

      if (!data.success) {
        if (box) box.innerHTML = `<span class="text-rose-600 font-bold">${data.message || 'Invalid extension date.'}</span>`;
        return;
      }

      const fin = data.financials || data;
      document.getElementById('ext-add-nights').textContent = `${data.additional_nights || 0} Night(s)`;
      document.getElementById('ext-daily-rate').textContent = `₹ ${Number(fin.daily_tariff || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})}`;
      document.getElementById('ext-add-tariff').textContent = `₹ ${Number(fin.additional_tariff || 0).toLocaleString('en-IN', {minimumFractionDigits: 2})}`;
      document.getElementById('ext-new-payable').textContent = `₹ ${Number(fin.new_payable ?? fin.estimated_payable ?? 0).toLocaleString('en-IN', {minimumFractionDigits: 2})}`;
      document.getElementById('ext-new-balance').textContent = `₹ ${Number(fin.new_balance ?? fin.estimated_balance ?? 0).toLocaleString('en-IN', {minimumFractionDigits: 2})}`;

      const isAvailable = (data.available === true || data.all_available === true);

      if (data.has_rooms === false) {
        if (box) {
          box.className = 'text-xs text-emerald-800 p-3 rounded-xl bg-emerald-50 border border-emerald-200 font-bold';
          box.innerHTML = `<i class="fa-solid fa-circle-check mr-1.5"></i> ${data.message || ('Stay dates can be extended through ' + newOut + '.')}`;
        }
        if (altWrap) altWrap.classList.add('hidden');
        if (altSel) altSel.value = '';
      } else if (isAvailable) {
        if (box) {
          box.className = 'text-xs text-emerald-800 p-3 rounded-xl bg-emerald-50 border border-emerald-200 font-bold';
          box.innerHTML = `<i class="fa-solid fa-circle-check mr-1.5"></i> ${data.message || ('All current rooms are available through ' + newOut + '!')}`;
        }
        if (altWrap) altWrap.classList.add('hidden');
        if (altSel) altSel.value = '';
      } else {
        if (box) {
          box.className = 'text-xs text-rose-800 p-3 rounded-xl bg-rose-50 border border-rose-200 font-bold';
          box.innerHTML = `<i class="fa-solid fa-triangle-exclamation mr-1.5"></i> ${data.message || 'Conflict detected on current room(s) for the extended dates. Please pick an alternate room below.'}`;
        }
        if (altWrap && altSel) {
          altWrap.classList.remove('hidden');
          const alts = data.available_rooms || data.alternate_rooms || [];
          altSel.innerHTML = '<option value="">-- Select Alternate Available Room --</option>' + alts.map(r => `<option value="${r.id}">R${r.room_number} (${r.category}) - ₹${r.rate}/N</option>`).join('');
        }
      }
    } catch (e) {
      if (box) box.innerHTML = '<span class="text-rose-600 font-bold">Error checking availability.</span>';
    }
  }

  async function submitExtendStayPage() {
    const newOut = document.getElementById('ext-new-checkout-date')?.value;
    const altRoomId = document.getElementById('ext-alt-room-select')?.value || null;
    const remarks = document.getElementById('ext-remarks')?.value || '';
    const btn = document.getElementById('btn-confirm-extend');

    if (!newOut) {
      Swal.fire({ icon: 'warning', title: 'Select Date', text: 'Please select a new check-out date.' });
      return;
    }

    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing Extension...';
    }

    try {
      const res = await fetch(`{{ route('frontoffice.extend-stay.process') }}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          booking_id: extBookingId,
          new_checkout_date: newOut,
          extension_room_id: altRoomId,
          remarks: remarks
        })
      });
      const data = await res.json();
      if (data.success) {
        Swal.fire({ icon: 'success', title: 'Stay Extended!', text: data.message || 'Check-out date updated!' }).then(() => {
          window.location.href = extBackUrl;
        });
      } else {
        Swal.fire({ icon: 'error', title: 'Extension Failed', text: data.message || 'Could not extend stay.' });
      }
    } catch (e) {
      Swal.fire({ icon: 'error', title: 'Error', text: 'Network error processing extension.' });
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check-double"></i><span>Confirm Stay Extension</span>';
      }
    }
  }
</script>
@endpush
