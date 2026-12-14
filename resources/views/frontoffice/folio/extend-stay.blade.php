@extends('frontoffice.layouts.app')

@section('title', 'Extend Stay - ' . ($folio['reserve_id'] ?? 'Booking'))

@section('content')
@php
  $pg = $folio['primary_guest'] ?? [];
  $backUrl = ($back === 'arrivals') ? route('frontoffice.arrivals') : route('frontoffice.folio');
  $backLabel = ($back === 'arrivals') ? 'Back to Arrivals' : 'Back to Settlements';
@endphp

<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 d-flex flex-column gap-3 pms-page-container">

    <!-- Header -->
    <div class="bg-white border pms-border-slate-200 rounded-3 p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between pms-gap-3">
      <div class="d-flex align-items-center pms-gap-3 pms-flex-1 pms-min-w-0">
        <a href="{{ $backUrl }}" class="pms-w-9 pms-h-9 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center pms-transition-colors flex-shrink-0" title="{{ $backLabel }}">
          <i class="fa-solid fa-arrow-left pms-text-xs"></i>
        </a>
        <div class="pms-min-w-0 pms-flex-1">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="pms-text-base pms-sm-text-lg fw-bold pms-text-slate-900 m-0">Extend Stay Duration</h1>
            <span class="px-2 pms-py-0-5 rounded-1 pms-bg-slate-100 border pms-border-slate-200 pms-text-slate-700 pms-text-11px font-monospace fw-semibold flex-shrink-0">{{ $folio['reserve_id'] }}</span>
          </div>
          <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5 m-0">
            {{ $pg['name'] ?? 'Guest' }} &bull; Current Check-In: {{ $folio['checkin_date_fmt'] }} &bull; Current Check-Out: {{ $folio['checkout_date_fmt'] }}
          </p>
        </div>
      </div>
      <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0">
        <a href="{{ $back === 'arrivals' ? route('frontoffice.arrivals.view', $folio['id']) : route('frontoffice.folio.view', $folio['id']) }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 bg-white pms-hover-bg-slate-50 border pms-border-slate-200 pms-text-slate-700 pms-text-xs fw-semibold pms-transition-colors">
          <i class="fa-solid fa-eye pms-text-slate-400"></i>
          <span>View Dossier</span>
        </a>
      </div>
    </div>

    <!-- Main 2-Column Content -->
    <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-12 gap-3 align-items-start">

      <!-- Left: Current Stay + New Date & Live Availability -->
      <div class="pms-lg-col-span-7 pms-space-y-4">
        <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm pms-space-y-4">
          <h2 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pms-pb-2-5 border-bottom pms-border-slate-100 d-flex align-items-center gap-2">
            <i class="fa-solid fa-calendar-plus pms-text-amber-600"></i> Select Extended Check-Out Date
          </h2>

          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-3 pms-gap-3 pms-text-xs">
            <div class="pms-p-3 rounded-3 pms-bg-slate-50 border pms-border-slate-200">
              <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Current Check-Out</div>
              <div class="font-monospace fw-bolder pms-text-slate-800 pms-mt-0-5" id="ext-curr-checkout-fmt">{{ $folio['checkout_date_fmt'] }}</div>
            </div>
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">New Check-Out Date <span class="pms-text-rose-500">*</span></label>
              <input type="date" id="ext-new-checkout-date" onchange="checkExtendAvailabilityPage()" class="w-100 pms-px-3 py-2 rounded-3 border pms-border-amber-300 pms-bg-amber-50-40 font-monospace fw-bolder pms-text-xs pms-text-slate-900 pms-focus-outline-none pms-focus-border-amber-600">
            </div>
            <div class="d-flex align-items-end">
              <button type="button" onclick="checkExtendAvailabilityPage()" class="w-100 py-2 pms-px-3 rounded-3 pms-bg-slate-900 pms-hover-bg-slate-800 text-white pms-text-xs fw-bold pms-cursor-pointer pms-transition-all">
                <i class="fa-solid fa-magnifying-glass me-1"></i> Check Availability
              </button>
            </div>
          </div>

          <div id="ext-availability-box" class="pms-text-xs pms-text-slate-500 pms-p-3 rounded-3 pms-bg-slate-50 border pms-border-slate-200">
            Loading room availability check...
          </div>

          <!-- Alternate Room Selection (only shown if conflict) -->
          <div id="ext-alt-room-wrap" class="d-none pms-space-y-2 pms-p-3 rounded-3 pms-bg-amber-50 border pms-border-amber-200">
            <div class="pms-text-xs fw-bold pms-text-amber-900">
              <i class="fa-solid fa-triangle-exclamation me-1"></i> Select an alternate available room for the extended nights:
            </div>
            <select id="ext-alt-room-select" class="w-100 pms-px-3 py-2 rounded-3 border pms-border-amber-300 bg-white pms-text-xs fw-bold pms-text-slate-800">
              <option value="">-- Keep Current Room (if available) --</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Right: Costing Recalculation & Confirm -->
      <div class="pms-lg-col-span-5 pms-space-y-4 pms-lg-sticky pms-lg-top-18">
        <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm pms-space-y-3 pms-text-xs">
          <h2 class="pms-text-xs fw-bolder pms-text-slate-800 text-uppercase pms-tracking-wider m-0 pms-pb-2-5 border-bottom pms-border-slate-100 d-flex align-items-center gap-2">
            <i class="fa-solid fa-calculator pms-text-indigo-600"></i> Extension Costing Breakdown
          </h2>

          <div id="ext-costing-summary" class="pms-space-y-1-5 pms-text-slate-600">
            <div class="d-flex justify-content-between"><span>Additional Nights</span><span class="font-monospace fw-bold pms-text-slate-900" id="ext-add-nights">-</span></div>
            <div class="d-flex justify-content-between"><span>Daily Room Tariff</span><span class="font-monospace fw-bold pms-text-slate-900" id="ext-daily-rate">-</span></div>
            <div class="d-flex justify-content-between"><span>Additional Room Charges</span><span class="font-monospace fw-bold pms-text-indigo-700" id="ext-add-tariff">-</span></div>
            <div class="d-flex justify-content-between pt-2 border-top pms-border-slate-200 fw-bolder pms-text-slate-900 pms-text-sm"><span>New Total Payable</span><span class="font-monospace" id="ext-new-payable">-</span></div>
            <div class="d-flex justify-content-between fw-bold pms-text-rose-700"><span>New Balance Due</span><span class="font-monospace" id="ext-new-balance">-</span></div>
          </div>

          <div>
            <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Remarks (Optional)</label>
            <textarea id="ext-remarks" rows="2" placeholder="Reason for extension..." class="w-100 pms-px-3 py-2 rounded-3 border pms-border-slate-200 pms-text-xs fw-medium pms-text-slate-800"></textarea>
          </div>

          <button type="button" id="btn-confirm-extend" onclick="submitExtendStayPage()" class="w-100 pms-py-2-5 px-3 rounded-3 pms-bg-gradient-to-r pms-from-amber-500 pms-to-orange-600 pms-hover-from-amber-600 pms-hover-to-orange-700 pms-text-slate-950 fw-bold pms-text-xs pms-sm-text-sm shadow-sm pms-transition-all pms-cursor-pointer d-flex align-items-center justify-content-center gap-2">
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

    if (box) box.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Checking room availability...';

    try {
      const res = await fetch(`{{ route('frontoffice.extend-stay.check') }}?booking_id=${extBookingId}&new_checkout_date=${encodeURIComponent(newOut)}`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();

      if (!data.success) {
        if (box) box.innerHTML = `<span class="pms-text-rose-600 fw-bold">${data.message || 'Invalid extension date.'}</span>`;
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
          box.className = 'pms-text-xs pms-text-emerald-800 pms-p-3 rounded-3 pms-bg-emerald-50 border pms-border-emerald-200 fw-bold';
          box.innerHTML = `<i class="fa-solid fa-circle-check pms-mr-1-5"></i> ${data.message || ('Stay dates can be extended through ' + newOut + '.')}`;
        }
        if (altWrap) altWrap.classList.add('d-none');
        if (altSel) altSel.value = '';
      } else if (isAvailable) {
        if (box) {
          box.className = 'pms-text-xs pms-text-emerald-800 pms-p-3 rounded-3 pms-bg-emerald-50 border pms-border-emerald-200 fw-bold';
          box.innerHTML = `<i class="fa-solid fa-circle-check pms-mr-1-5"></i> ${data.message || ('All current rooms are available through ' + newOut + '!')}`;
        }
        if (altWrap) altWrap.classList.add('d-none');
        if (altSel) altSel.value = '';
      } else {
        if (box) {
          box.className = 'pms-text-xs pms-text-rose-800 pms-p-3 rounded-3 pms-bg-rose-50 border pms-border-rose-200 fw-bold';
          box.innerHTML = `<i class="fa-solid fa-triangle-exclamation pms-mr-1-5"></i> ${data.message || 'Conflict detected on current room(s) for the extended dates. Please pick an alternate room below.'}`;
        }
        if (altWrap && altSel) {
          altWrap.classList.remove('d-none');
          const alts = data.available_rooms || data.alternate_rooms || [];
          altSel.innerHTML = '<option value="">-- Select Alternate Available Room --</option>' + alts.map(r => `<option value="${r.id}">R${r.room_number} (${r.category}) - ₹${r.rate}/N</option>`).join('');
        }
      }
    } catch (e) {
      if (box) box.innerHTML = '<span class="pms-text-rose-600 fw-bold">Error checking availability.</span>';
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
