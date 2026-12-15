@extends('frontoffice.layouts.app')

@section('title', 'New Banquet Hall Booking - Hotel Sagar Sonnet')

@section('content')
<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-4">

  <!-- Top Header -->
  <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center pms-gap-3">
      <a href="{{ route('banquet.index') }}" class="pms-w-8-5 pms-h-8-5 rounded-3 bg-white border pms-border-slate-200-80 d-flex align-items-center justify-content-center pms-text-slate-700 text-decoration-none shadow-sm">
        <i class="fa-solid fa-arrow-left pms-text-xs"></i>
      </a>
      <div>
        <h1 class="pms-text-sm fw-bolder pms-text-slate-900 pms-tracking-tight m-0">New Banquet Hall Booking</h1>
        <p class="pms-text-11px pms-text-slate-500 fw-medium m-0">Select Hall, Guest, Schedule, Dynamic GST &amp; Advance Payment</p>
      </div>
    </div>
    <a href="{{ route('banquet.index') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-8-5 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 shadow-sm text-decoration-none">
      <i class="fa-solid fa-list pms-text-slate-500"></i> Back to Banquet
    </a>
  </div>

  <form id="create-banquet-form" onsubmit="submitCreateBooking(event)">
    <div class="d-flex flex-column flex-lg-row gap-4 align-items-start">

      <!-- Left 70% Form Sections (3 fields per row) -->
      <div class="pms-min-w-0 w-100 d-flex flex-column gap-4" style="flex: 7 1 0%;">

        <!-- 1. Hall & Guest Details -->
        <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
          <div class="px-4 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 d-flex align-items-center gap-2">
            <i class="fa-solid fa-building-columns pms-text-indigo-600"></i>
            <span class="pms-text-xs fw-bold pms-text-slate-800 text-uppercase pms-tracking-wider">1. Hall &amp; Guest Details</span>
          </div>
          <div class="p-4 bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-lg-grid-cols-3 pms-gap-3">
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Banquet Hall <span class="pms-text-rose-500">*</span></label>
              <select id="bk-hall-id" required onchange="onHallSelectChange()" class="pms-h-9-5 px-3 pms-text-xs fw-bold rounded-3 border pms-border-slate-200 bg-white w-100">
                <option value="">-- Choose Available Hall --</option>
                @foreach($halls as $h)
                  <option value="{{ $h->id }}" data-capacity="{{ $h->capacity_pax }}" data-price="{{ $h->base_tariff }}" {{ (string)$selectedHallId === (string)$h->id ? 'selected' : '' }} {{ $h->status !== 'Available' ? 'disabled' : '' }}>
                    {{ $h->name }} ({{ $h->capacity_pax }} Pax • ₹{{ number_format((float)$h->base_tariff, 0) }}) — {{ $h->status }}
                  </option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Guest Name <span class="pms-text-rose-500">*</span></label>
              <input type="text" id="bk-guest-name" required placeholder="Full Guest Name" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
            </div>
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Mobile / Phone</label>
              <input type="text" id="bk-guest-phone" placeholder="10-digit mobile" class="pms-h-9-5 px-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white w-100">
            </div>

            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Guest Capacity (Pax) <span class="pms-text-rose-500">*</span></label>
              <input type="number" id="bk-capacity" min="1" required placeholder="No. of Guests" class="pms-h-9-5 px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white w-100">
            </div>
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Event Type</label>
              <input type="text" id="bk-event-type" placeholder="Wedding / Conference / Birthday" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
            </div>
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Email</label>
              <input type="email" id="bk-guest-email" placeholder="guest@email.com" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
            </div>

            <div class="pms-col-span-full">
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Guest / Billing Address</label>
              <input type="text" id="bk-address" placeholder="Full address" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
            </div>
          </div>
        </div>

        <!-- 2. Corporate / Company Details -->
        <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
          <div class="px-4 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 d-flex align-items-center gap-2">
            <i class="fa-solid fa-building pms-text-indigo-600"></i>
            <span class="pms-text-xs fw-bold pms-text-slate-800 text-uppercase pms-tracking-wider">2. Corporate / Company Details (Optional)</span>
          </div>
          <div class="p-4 bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-lg-grid-cols-3 pms-gap-3">
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Registered Company (Admin Master)</label>
              <select id="bk-company-select" onchange="onCompanyPick(this)" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
                <option value="">-- Walk-in / Manual Entry --</option>
                @foreach($companies as $c)
                  <option value="{{ $c->id }}" data-name="{{ $c->name }}" data-gst="{{ $c->gstin }}" data-addr="{{ $c->address }}">{{ $c->name }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Company Name</label>
              <input type="text" id="bk-company" placeholder="Company Name" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
            </div>
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Company GSTIN #</label>
              <input type="text" id="bk-gst-no" placeholder="e.g. 19AAHCN4907F1ZD" class="pms-h-9-5 px-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white w-100">
            </div>
          </div>
        </div>

        <!-- 3. Event Schedule & Hall Price -->
        <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
          <div class="px-4 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 d-flex align-items-center gap-2">
            <i class="fa-solid fa-clock pms-text-indigo-600"></i>
            <span class="pms-text-xs fw-bold pms-text-slate-800 text-uppercase pms-tracking-wider">3. Event Schedule &amp; Hall Tariff</span>
          </div>
          <div class="p-4 bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-lg-grid-cols-3 pms-gap-3">
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Booking Date <span class="pms-text-rose-500">*</span></label>
              <input type="date" id="bk-date" required value="{{ date('Y-m-d') }}" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
            </div>
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Start Time <span class="pms-text-rose-500">*</span></label>
              <input type="time" id="bk-start-time" required value="10:00" oninput="recalcPreview()" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
            </div>
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Duration (Hours) &amp; End Time <span class="pms-text-rose-500">*</span></label>
              <div class="d-flex gap-2">
                <input type="number" id="bk-hours" min="0.5" step="0.5" required value="4" oninput="recalcPreview()" class="pms-h-9-5 px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white w-50">
                <input type="text" id="bk-end-time-preview" readonly class="pms-h-9-5 px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 pms-bg-slate-50 w-50" title="Calculated End Time">
              </div>
            </div>
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Hall Price (₹) <span class="pms-text-rose-500">*</span></label>
              <input type="number" id="bk-price" min="0" step="0.01" required oninput="recalcPreview()" class="pms-h-9-5 px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white w-100">
            </div>
          </div>
        </div>

      </div>

      <!-- Right 30% Billing, GST, Advance & Live Summary -->
      <div class="w-100" style="flex: 3 1 0%; min-width: 320px;">
        <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
          <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-4 py-3">
            <div class="pms-text-xs fw-bolder text-uppercase pms-tracking-wider">Billing, GST &amp; Advance</div>
            <div class="pms-text-10px pms-text-indigo-100">Live Tariff, GST &amp; Advance Calculation</div>
          </div>

          <div class="p-4 pms-text-xs d-flex flex-column gap-3">
            <!-- GST Mode Radio Tabs -->
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1.5">GST Mode <span class="pms-text-rose-500">*</span></label>
              <div class="bs-grid pms-grid-cols-2 pms-gap-2 p-1 pms-bg-slate-100 rounded-3 border pms-border-slate-200-80">
                <label class="d-flex align-items-center justify-content-center gap-1.5 py-2 px-2 rounded-2 pms-cursor-pointer m-0 fw-bold pms-text-11px gst-mode-tab pms-bg-indigo-600 text-white shadow-sm" data-mode="excluding" onclick="selectGstMode('excluding', this)">
                  <input type="radio" name="gst_mode_radio" value="excluding" checked class="d-none">
                  <span>Excluding GST</span>
                </label>
                <label class="d-flex align-items-center justify-content-center gap-1.5 py-2 px-2 rounded-2 pms-cursor-pointer m-0 fw-bold pms-text-11px gst-mode-tab pms-text-slate-600" data-mode="including" onclick="selectGstMode('including', this)">
                  <input type="radio" name="gst_mode_radio" value="including" class="d-none">
                  <span>Including GST</span>
                </label>
              </div>
              <input type="hidden" id="bk-gst-mode" value="excluding">
            </div>

            <!-- Searchable GST Rate Dropdown -->
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">GST Rate (Searchable) <span class="pms-text-rose-500">*</span></label>
              <select id="bk-gst-pct" onchange="recalcPreview()" class="pms-h-9-5 px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white w-100">
                @foreach($gstOptions as $gp)
                  <option value="{{ $gp }}" {{ (float)$gp === (float)$defaultGstBanquet ? 'selected' : '' }}>
                    {{ number_format((float)$gp, 0) }}% GST ({{ number_format((float)$gp / 2, 2) }}% CGST + {{ number_format((float)$gp / 2, 2) }}% SGST)
                  </option>
                @endforeach
              </select>
            </div>

            <!-- Advance Payment & Notes -->
            <div class="border-top pms-border-slate-200 pt-3 d-flex flex-column gap-2.5">
              <div class="pms-text-10px fw-bold pms-text-emerald-700 text-uppercase pms-tracking-wider">
                <i class="fa-solid fa-indian-rupee-sign me-1"></i> Advance Payment
              </div>
              <div class="bs-grid pms-grid-cols-2 pms-gap-2">
                <div>
                  <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Advance (₹)</label>
                  <input type="number" id="bk-advance" min="0" step="0.01" value="0" oninput="recalcPreview()" class="pms-h-9 px-2.5 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white w-100">
                </div>
                <div>
                  <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Payment Mode</label>
                  <select id="bk-pay-mode" class="pms-h-9 px-2.5 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
                    @foreach($banquetPaymentModes as $pm)
                      <option value="{{ $pm }}">{{ $pm }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
              <div class="bs-grid pms-grid-cols-2 pms-gap-2">
                <div>
                  <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Ref #</label>
                  <input type="text" id="bk-pay-ref" placeholder="UPI / Ref #" class="pms-h-9 px-2.5 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
                </div>
                <div>
                  <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Remarks</label>
                  <input type="text" id="bk-remarks" placeholder="Notes..." class="pms-h-9 px-2.5 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
                </div>
              </div>
            </div>

            <!-- Live Totals -->
            <div class="border-top pms-border-slate-200 pt-3 d-flex flex-column gap-2 pms-bg-slate-50 p-3 rounded-3 border">
              <div class="d-flex justify-content-between"><span class="pms-text-slate-500">Taxable Hall Tariff</span><strong id="sum-sub" class="font-monospace">₹ 0.00</strong></div>
              <div class="d-flex justify-content-between"><span class="pms-text-slate-500">CGST</span><strong id="sum-cgst" class="font-monospace">₹ 0.00</strong></div>
              <div class="d-flex justify-content-between"><span class="pms-text-slate-500">SGST</span><strong id="sum-sgst" class="font-monospace">₹ 0.00</strong></div>
              <div class="d-flex justify-content-between border-top pms-border-slate-200 pt-2 pms-text-sm">
                <span class="fw-bold pms-text-slate-900">Hall Total</span>
                <strong id="sum-total" class="font-monospace pms-text-indigo-700">₹ 0.00</strong>
              </div>
              <div class="d-flex justify-content-between pms-text-emerald-700">
                <span>Advance Paid</span>
                <strong id="sum-adv" class="font-monospace">- ₹ 0.00</strong>
              </div>
              <div class="d-flex justify-content-between border-top pms-border-slate-200 pt-2 pms-text-sm pms-text-rose-700">
                <span class="fw-bold">Balance Due</span>
                <strong id="sum-due" class="font-monospace">₹ 0.00</strong>
              </div>
            </div>

            <button type="submit" class="w-100 pms-h-10 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 border-0 shadow-sm pms-cursor-pointer">
              <i class="fa-solid fa-check-circle me-1"></i> Confirm Hall Booking
            </button>
            <a href="{{ route('banquet.index') }}" class="w-100 pms-h-9 pms-text-xs fw-bold pms-text-slate-600 bg-white border pms-border-slate-200-80 rounded-3 d-flex align-items-center justify-content-center text-decoration-none">
              Cancel
            </a>
          </div>
        </div>
      </div>

    </div>
  </form>

</main>

@push('scripts')
<script>
  const BANQUET_CREATE_URL = @json(route('banquet.hall-bookings.store'));
  const BANQUET_SHOW_BASE = @json(url('banquet/hall-bookings'));
  const BANQUET_CSRF = @json(csrf_token());
  const fmtInr = (n) => '₹ ' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  function selectGstMode(mode, labelEl) {
    document.getElementById('bk-gst-mode').value = mode;
    document.querySelectorAll('.gst-mode-tab').forEach(el => {
      const isSelected = el.dataset.mode === mode;
      el.classList.toggle('pms-bg-indigo-600', isSelected);
      el.classList.toggle('text-white', isSelected);
      el.classList.toggle('shadow-sm', isSelected);
      el.classList.toggle('pms-text-slate-600', !isSelected);
    });
    recalcPreview();
  }

  function onHallSelectChange() {
    const sel = document.getElementById('bk-hall-id');
    const opt = sel.options[sel.selectedIndex];
    if (opt && opt.value) {
      document.getElementById('bk-capacity').value = opt.dataset.capacity || '';
      document.getElementById('bk-price').value = opt.dataset.price || '0';
    }
    recalcPreview();
  }

  function onCompanyPick(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (opt && opt.value) {
      document.getElementById('bk-company').value = opt.dataset.name || '';
      document.getElementById('bk-gst-no').value = opt.dataset.gst || '';
      if (!document.getElementById('bk-address').value && opt.dataset.addr) {
        document.getElementById('bk-address').value = opt.dataset.addr;
      }
    }
  }

  function recalcPreview() {
    const price = Number(document.getElementById('bk-price').value || 0);
    const mode = document.getElementById('bk-gst-mode').value;
    const pct = Number(document.getElementById('bk-gst-pct').value || 0);
    const adv = Number(document.getElementById('bk-advance').value || 0);
    let sub = 0, gst = 0, tot = 0;
    if (mode === 'including') {
      tot = price; sub = pct > 0 ? (tot / (1 + pct / 100)) : tot; gst = tot - sub;
    } else {
      sub = price; gst = sub * (pct / 100); tot = sub + gst;
    }
    const due = Math.max(0, tot - adv);
    document.getElementById('sum-sub').textContent = fmtInr(sub);
    document.getElementById('sum-cgst').textContent = fmtInr(gst / 2);
    document.getElementById('sum-sgst').textContent = fmtInr(gst / 2);
    document.getElementById('sum-total').textContent = fmtInr(tot);
    document.getElementById('sum-adv').textContent = '- ' + fmtInr(adv);
    document.getElementById('sum-due').textContent = fmtInr(due);

    const startTime = document.getElementById('bk-start-time').value;
    const hrs = Number(document.getElementById('bk-hours').value || 0);
    if (startTime && hrs > 0) {
      const [hh, mm] = startTime.split(':').map(Number);
      const totalMins = hh * 60 + mm + Math.round(hrs * 60);
      document.getElementById('bk-end-time-preview').value =
        String(Math.floor((totalMins % 1440) / 60)).padStart(2, '0') + ':' + String(totalMins % 60).padStart(2, '0');
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    onHallSelectChange();
    if (window.jQuery && $.fn.select2) {
      $('#bk-gst-pct').select2({ width: '100%', placeholder: 'Search GST rate...' }).on('change', recalcPreview);
      $('#bk-company-select').select2({ width: '100%', placeholder: 'Search company...' });
    }
  });

  async function submitCreateBooking(e) {
    e.preventDefault();
    const payload = {
      banquet_hall_id: document.getElementById('bk-hall-id').value,
      event_type: document.getElementById('bk-event-type').value.trim(),
      guest_name: document.getElementById('bk-guest-name').value.trim(),
      guest_phone: document.getElementById('bk-guest-phone').value.trim(),
      guest_email: document.getElementById('bk-guest-email').value.trim(),
      guest_capacity: document.getElementById('bk-capacity').value,
      company_name: document.getElementById('bk-company').value.trim(),
      gst_number: document.getElementById('bk-gst-no').value.trim(),
      guest_address: document.getElementById('bk-address').value.trim(),
      booking_date: document.getElementById('bk-date').value,
      start_time: document.getElementById('bk-start-time').value,
      duration_hours: document.getElementById('bk-hours').value,
      hall_price: document.getElementById('bk-price').value,
      gst_mode: document.getElementById('bk-gst-mode').value,
      gst_percentage: document.getElementById('bk-gst-pct').value,
      advance_amount: document.getElementById('bk-advance').value || 0,
      payment_mode: document.getElementById('bk-pay-mode').value,
      payment_reference: document.getElementById('bk-pay-ref').value.trim(),
      remarks: document.getElementById('bk-remarks').value.trim(),
    };
    try {
      const res = await fetch(BANQUET_CREATE_URL, {
        method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF }, body: JSON.stringify(payload),
      });
      const json = await res.json();
      if (!res.ok || !json.success) {
        const msg = json.message || (json.errors ? Object.values(json.errors).flat().join('\n') : 'Booking failed.');
        Swal.fire('Error', msg, 'error');
        return;
      }
      Swal.fire({ icon: 'success', title: json.message, timer: 1300, showConfirmButton: false })
        .then(() => { window.location.href = `${BANQUET_SHOW_BASE}/${json.data.id}`; });
    } catch (err) {
      Swal.fire('Error', 'Network error while saving booking.', 'error');
    }
  }
</script>
@endpush
@endsection
