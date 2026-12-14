@extends('admin.layouts.app')

@section('title', 'Invoice Number Configuration - Hotel Sagar Sonnet PMS')

@section('content')
<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-6">

  <!-- Page Header -->
  <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm pms-p-5 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
    <div class="d-flex align-items-center pms-gap-3">
      <span class="pms-w-2-5 pms-h-2-5 rounded-pill pms-bg-indigo-500 pms-ring-4 pms-ring-indigo-50"></span>
      <div>
        <h1 class="pms-text-base fw-bold pms-text-slate-900 pms-tracking-tight">Administrator • Invoice Number Configuration</h1>
        <p class="pms-text-xs pms-text-slate-500 fw-medium">Customize dynamic Invoice Number format, sequence position, starting number &amp; zero-padding.</p>
      </div>
    </div>
    <div class="d-flex align-items-center gap-2">
      <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-3 pms-text-xs fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200">
        <i class="fa-solid fa-hashtag"></i> Next Sequence: <span id="inv-next-seq-badge" class="font-monospace fw-bolder">#{{ $nextSeq }}</span>
      </span>
    </div>
  </div>

  <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-280px_1fr gap-4 align-items-start">
    @include('admin.includes.sidebar')

    <section class="pms-min-w-0 pms-space-y-6">

      <!-- Live Preview + Quick Presets Card -->
      <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
        <div class="pms-p-5 border-bottom pms-border-slate-200-80 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3 pms-bg-gradient-to-r pms-from-indigo-50-60 pms-to-slate-50">
          <div class="d-flex align-items-center pms-gap-3">
            <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-indigo-600 text-white d-flex align-items-center justify-content-center pms-text-base shadow-sm">
              <i class="fa-solid fa-file-invoice"></i>
            </div>
            <div>
              <h2 class="pms-text-sm fw-bold pms-text-slate-900 pms-tracking-tight">Live Format Preview &amp; Split Sequence</h2>
              <p class="pms-text-xs pms-text-slate-500 fw-medium pms-mt-0-5">Preview updates live as you configure tokens, separators, and padding.</p>
            </div>
          </div>
          <div class="d-flex align-items-center pms-gap-1-5 flex-wrap">
            <button type="button" onclick="applyInvoicePreset('inv_dash')" class="pms-px-2-5 pms-py-1-5 rounded-2 bg-white pms-hover-bg-indigo-50 border pms-border-slate-200 pms-hover-border-indigo-300 pms-text-xs fw-bold pms-text-slate-700 pms-cursor-pointer">
              INV-2026-001
            </button>
            <button type="button" onclick="applyInvoicePreset('seq_first')" class="pms-px-2-5 pms-py-1-5 rounded-2 bg-white pms-hover-bg-indigo-50 border pms-border-slate-200 pms-hover-border-indigo-300 pms-text-xs fw-bold pms-text-slate-700 pms-cursor-pointer">
              001/INV/2026
            </button>
            <button type="button" onclick="applyInvoicePreset('hotel_mid')" class="pms-px-2-5 pms-py-1-5 rounded-2 bg-white pms-hover-bg-indigo-50 border pms-border-slate-200 pms-hover-border-indigo-300 pms-text-xs fw-bold pms-text-slate-700 pms-cursor-pointer">
              HOTEL/001/2026
            </button>
          </div>
        </div>

        <div class="pms-p-5 bs-grid pms-grid-cols-1 pms-md-grid-cols-3 gap-3 pms-bg-slate-50-40">
          <div class="bg-white border border-2 pms-border-indigo-200 rounded-3 p-3 d-flex flex-column justify-content-between">
            <div class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-indigo-600">Next Generated Invoice</div>
            <div id="inv-preview-next" class="pms-text-lg font-monospace fw-bolder pms-text-slate-900 mt-1 text-break">{{ $nextPreview }}</div>
            <div class="pms-text-11px pms-text-slate-500 mt-1">Used when generating next bill</div>
          </div>

          <div class="bg-white border pms-border-slate-200 rounded-3 p-3 d-flex flex-column justify-content-between">
            <div class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-500">Split Bill Sequence Sample</div>
            <div id="inv-preview-split" class="pms-text-xs font-monospace fw-bold pms-text-slate-800 mt-1 pms-space-y-0-5"></div>
          </div>

          <div class="bg-white border pms-border-slate-200 rounded-3 p-3 d-flex flex-column justify-content-between">
            <div class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-500">Starting Number Sample</div>
            <div id="inv-preview-start" class="pms-text-base font-monospace fw-bolder pms-text-emerald-700 mt-1 text-break">{{ $previewStart }}</div>
            <div class="pms-text-11px pms-text-slate-500 mt-1">Starting at #<span id="inv-preview-start-num">{{ $config['starting_number'] }}</span></div>
          </div>
        </div>
      </div>

      <!-- Configuration Form -->
      <form id="invoice-config-form" onsubmit="saveInvoiceConfig(event)" class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
        @csrf
        <div class="pms-p-5 border-bottom pms-border-slate-100 d-flex align-items-center justify-content-between">
          <h3 class="pms-text-sm fw-bold pms-text-slate-900 m-0">Customize Format Structure</h3>
          <button type="submit" id="btn-save-inv-cfg" class="d-inline-flex align-items-center gap-2 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 shadow-sm pms-cursor-pointer">
            <i class="fa-solid fa-floppy-disk"></i> Save Configuration
          </button>
        </div>

        <div class="pms-p-5 bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-lg-grid-cols-3 gap-3">
          <div>
            <label for="cfg-prefix" class="d-block pms-text-11px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider pms-mb-1-5">Prefix</label>
            <input type="text" id="cfg-prefix" name="prefix" value="{{ $config['prefix'] }}" maxlength="20" oninput="updateInvoicePreview()" placeholder="e.g. INV or HOTEL" class="w-100 pms-h-10 pms-px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white pms-text-slate-900 pms-focus-border-indigo-500 pms-outline-none">
            <p class="pms-text-10px pms-text-slate-400 mt-1">Leave blank for no prefix.</p>
          </div>

          <div>
            <label for="cfg-suffix" class="d-block pms-text-11px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider pms-mb-1-5">Suffix (Optional)</label>
            <input type="text" id="cfg-suffix" name="suffix" value="{{ $config['suffix'] }}" maxlength="20" oninput="updateInvoicePreview()" placeholder="e.g. GST or HSS" class="w-100 pms-h-10 pms-px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white pms-text-slate-900 pms-focus-border-indigo-500 pms-outline-none">
            <p class="pms-text-10px pms-text-slate-400 mt-1">Appended token if non-empty.</p>
          </div>

          <div>
            <label for="cfg-separator" class="d-block pms-text-11px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider pms-mb-1-5">Separator</label>
            <select id="cfg-separator" name="separator" onchange="updateInvoicePreview()" class="w-100 pms-h-10 pms-px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white pms-text-slate-900 pms-focus-border-indigo-500 pms-outline-none pms-cursor-pointer">
              <option value="-" {{ $config['separator'] === '-' ? 'selected' : '' }}>Hyphen (-)</option>
              <option value="/" {{ $config['separator'] === '/' ? 'selected' : '' }}>Slash (/)</option>
              <option value="_" {{ $config['separator'] === '_' ? 'selected' : '' }}>Underscore (_)</option>
              <option value="" {{ $config['separator'] === '' ? 'selected' : '' }}>None (No Separator)</option>
            </select>
          </div>

          <div>
            <label for="cfg-year-mode" class="d-block pms-text-11px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider pms-mb-1-5">Year</label>
            <input type="hidden" id="cfg-include-year" name="include_year" value="{{ $config['include_year'] ? '1' : '0' }}">
            <input type="hidden" id="cfg-year-format" name="year_format" value="{{ $config['year_format'] }}">
            <select id="cfg-year-mode" onchange="onYearModeChange(this.value)" class="w-100 pms-h-10 pms-px-3 pms-text-xs fw-bold rounded-3 border pms-border-slate-200 bg-white pms-text-slate-900 pms-focus-border-indigo-500 pms-outline-none pms-cursor-pointer">
              <option value="YYYY" {{ $config['include_year'] && $config['year_format'] === 'YYYY' ? 'selected' : '' }}>Full Year ({{ date('Y') }})</option>
              <option value="YY" {{ $config['include_year'] && $config['year_format'] === 'YY' ? 'selected' : '' }}>Short Year ({{ date('y') }})</option>
              <option value="NONE" {{ !$config['include_year'] ? 'selected' : '' }}>Do Not Include Year</option>
            </select>
          </div>

          <div>
            <label for="cfg-month-mode" class="d-block pms-text-11px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider pms-mb-1-5">Month</label>
            <input type="hidden" id="cfg-include-month" name="include_month" value="{{ $config['include_month'] ? '1' : '0' }}">
            <input type="hidden" id="cfg-month-format" name="month_format" value="{{ $config['month_format'] }}">
            <select id="cfg-month-mode" onchange="onMonthModeChange(this.value)" class="w-100 pms-h-10 pms-px-3 pms-text-xs fw-bold rounded-3 border pms-border-slate-200 bg-white pms-text-slate-900 pms-focus-border-indigo-500 pms-outline-none pms-cursor-pointer">
              <option value="NONE" {{ !$config['include_month'] ? 'selected' : '' }}>Do Not Include Month</option>
              <option value="MM" {{ $config['include_month'] && $config['month_format'] === 'MM' ? 'selected' : '' }}>Numeric Month ({{ date('m') }})</option>
              <option value="MMM" {{ $config['include_month'] && $config['month_format'] === 'MMM' ? 'selected' : '' }}>Short Name ({{ strtoupper(date('M')) }})</option>
            </select>
          </div>

          <div>
            <label for="cfg-seq-pos" class="d-block pms-text-11px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider pms-mb-1-5">Sequence Position</label>
            <select id="cfg-seq-pos" name="sequence_position" onchange="updateInvoicePreview()" class="w-100 pms-h-10 pms-px-3 pms-text-xs fw-bold rounded-3 border pms-border-slate-200 bg-white pms-text-slate-900 pms-focus-border-indigo-500 pms-outline-none pms-cursor-pointer">
              <option value="end" {{ $config['sequence_position'] === 'end' ? 'selected' : '' }}>End (Prefix - Year - Seq) e.g. INV-2026-001</option>
              <option value="middle" {{ $config['sequence_position'] === 'middle' ? 'selected' : '' }}>Middle (Prefix - Seq - Year) e.g. HOTEL/001/2026</option>
              <option value="start" {{ $config['sequence_position'] === 'start' ? 'selected' : '' }}>Start (Seq - Prefix - Year) e.g. 001/INV/2026</option>
              <option value="after_suffix" {{ $config['sequence_position'] === 'after_suffix' ? 'selected' : '' }}>After Suffix (Prefix - Year - Suffix - Seq)</option>
            </select>
          </div>

          <div>
            <label for="cfg-starting-number" class="d-block pms-text-11px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider pms-mb-1-5">Starting Number</label>
            <input type="number" id="cfg-starting-number" name="starting_number" value="{{ $config['starting_number'] }}" min="1" max="9999999" oninput="updateInvoicePreview()" class="w-100 pms-h-10 pms-px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white pms-text-slate-900 pms-focus-border-indigo-500 pms-outline-none">
            <p class="pms-text-10px pms-text-slate-400 mt-1">Minimum sequence seed (next issued = max(starting, current max + 1)).</p>
          </div>

          <div>
            <label for="cfg-padding" class="d-block pms-text-11px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider pms-mb-1-5">Number Padding (Digits)</label>
            <input type="number" id="cfg-padding" name="padding" value="{{ $config['padding'] }}" min="1" max="8" oninput="updateInvoicePreview()" class="w-100 pms-h-10 pms-px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white pms-text-slate-900 pms-focus-border-indigo-500 pms-outline-none">
            <p class="pms-text-10px pms-text-slate-400 mt-1">e.g. 3 produces 001, 4 produces 0001.</p>
          </div>
        </div>
      </form>

    </section>
  </div>
</main>
@endsection

@push('scripts')
<script>
  const currentMaxSeq = {{ max(0, $nextSeq - 1) }};
  const nowYear4 = "{{ date('Y') }}";
  const nowYear2 = "{{ date('y') }}";
  const nowMonthNum = "{{ date('m') }}";
  const nowMonthName = "{{ strtoupper(date('M')) }}";

  function onYearModeChange(val) {
    document.getElementById('cfg-include-year').value = (val === 'NONE') ? '0' : '1';
    if (val !== 'NONE') document.getElementById('cfg-year-format').value = val;
    updateInvoicePreview();
  }

  function onMonthModeChange(val) {
    document.getElementById('cfg-include-month').value = (val === 'NONE') ? '0' : '1';
    if (val !== 'NONE') document.getElementById('cfg-month-format').value = val;
    updateInvoicePreview();
  }

  function formatInvoiceSample(seqNum) {
    const prefix = (document.getElementById('cfg-prefix')?.value || '').trim();
    const suffix = (document.getElementById('cfg-suffix')?.value || '').trim();
    const sep = document.getElementById('cfg-separator')?.value ?? '-';
    const incYear = document.getElementById('cfg-include-year')?.value === '1';
    const yearFmt = document.getElementById('cfg-year-format')?.value || 'YYYY';
    const incMonth = document.getElementById('cfg-include-month')?.value === '1';
    const monthFmt = document.getElementById('cfg-month-format')?.value || 'MM';
    const pos = document.getElementById('cfg-seq-pos')?.value || 'end';
    const pad = Math.max(1, Math.min(8, parseInt(document.getElementById('cfg-padding')?.value || '3', 10) || 3));

    const seqStr = String(Math.max(1, seqNum)).padStart(pad, '0');
    const yearPart = incYear ? (yearFmt === 'YY' ? nowYear2 : nowYear4) : '';
    const monthPart = incMonth ? (monthFmt === 'MMM' ? nowMonthName : nowMonthNum) : '';
    const dateParts = [yearPart, monthPart].filter(Boolean);

    const tokens = [];
    if (pos === 'start') {
      tokens.push(seqStr);
      if (prefix) tokens.push(prefix);
      dateParts.forEach(p => tokens.push(p));
      if (suffix) tokens.push(suffix);
    } else if (pos === 'middle') {
      if (prefix) tokens.push(prefix);
      tokens.push(seqStr);
      dateParts.forEach(p => tokens.push(p));
      if (suffix) tokens.push(suffix);
    } else if (pos === 'after_suffix') {
      if (prefix) tokens.push(prefix);
      dateParts.forEach(p => tokens.push(p));
      if (suffix) tokens.push(suffix);
      tokens.push(seqStr);
    } else {
      if (prefix) tokens.push(prefix);
      dateParts.forEach(p => tokens.push(p));
      tokens.push(seqStr);
      if (suffix) tokens.push(suffix);
    }
    return tokens.join(sep);
  }

  function updateInvoicePreview() {
    const startNum = Math.max(1, parseInt(document.getElementById('cfg-starting-number')?.value || '1', 10) || 1);
    const nextSeq = Math.max(startNum, currentMaxSeq + 1);

    const nextEl = document.getElementById('inv-preview-next');
    const startEl = document.getElementById('inv-preview-start');
    const startNumEl = document.getElementById('inv-preview-start-num');
    const splitEl = document.getElementById('inv-preview-split');
    const badgeEl = document.getElementById('inv-next-seq-badge');

    if (nextEl) nextEl.textContent = formatInvoiceSample(nextSeq);
    if (startEl) startEl.textContent = formatInvoiceSample(startNum);
    if (startNumEl) startNumEl.textContent = String(startNum);
    if (badgeEl) badgeEl.textContent = '#' + nextSeq;
    if (splitEl) {
      splitEl.innerHTML = `
        <div>Room Tariff: <span class="pms-text-indigo-700">${formatInvoiceSample(nextSeq)}</span></div>
        <div>Food: <span class="pms-text-amber-700">${formatInvoiceSample(nextSeq + 1)}</span></div>
        <div>Extra Services: <span class="pms-text-emerald-700">${formatInvoiceSample(nextSeq + 2)}</span></div>
      `;
    }
  }

  function applyInvoicePreset(preset) {
    if (preset === 'inv_dash') {
      document.getElementById('cfg-prefix').value = 'INV';
      document.getElementById('cfg-suffix').value = '';
      document.getElementById('cfg-separator').value = '-';
      document.getElementById('cfg-year-mode').value = 'YYYY';
      onYearModeChange('YYYY');
      document.getElementById('cfg-month-mode').value = 'NONE';
      onMonthModeChange('NONE');
      document.getElementById('cfg-seq-pos').value = 'end';
      document.getElementById('cfg-padding').value = '3';
    } else if (preset === 'seq_first') {
      document.getElementById('cfg-prefix').value = 'INV';
      document.getElementById('cfg-suffix').value = '';
      document.getElementById('cfg-separator').value = '/';
      document.getElementById('cfg-year-mode').value = 'YYYY';
      onYearModeChange('YYYY');
      document.getElementById('cfg-month-mode').value = 'NONE';
      onMonthModeChange('NONE');
      document.getElementById('cfg-seq-pos').value = 'start';
      document.getElementById('cfg-padding').value = '3';
    } else if (preset === 'hotel_mid') {
      document.getElementById('cfg-prefix').value = 'HOTEL';
      document.getElementById('cfg-suffix').value = '';
      document.getElementById('cfg-separator').value = '/';
      document.getElementById('cfg-year-mode').value = 'YYYY';
      onYearModeChange('YYYY');
      document.getElementById('cfg-month-mode').value = 'NONE';
      onMonthModeChange('NONE');
      document.getElementById('cfg-seq-pos').value = 'middle';
      document.getElementById('cfg-padding').value = '3';
    }
    updateInvoicePreview();
  }

  async function saveInvoiceConfig(e) {
    e.preventDefault();
    const form = document.getElementById('invoice-config-form');
    const btn = document.getElementById('btn-save-inv-cfg');
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
    }
    try {
      const formData = new FormData(form);
      const res = await fetch("{{ route('admin.utilities.frontoffice.invoice-config.update') }}", {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: formData
      });
      const data = await res.json();
      if (data.success) {
        if (typeof PmsAlert !== 'undefined') PmsAlert.toast(data.message, 'success');
      } else {
        if (typeof PmsAlert !== 'undefined') PmsAlert.error('Error', data.message || 'Could not save config.');
      }
    } catch (err) {
      if (typeof PmsAlert !== 'undefined') PmsAlert.error('Network Error', 'Failed to save configuration.');
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Save Configuration';
      }
    }
  }

  document.addEventListener('DOMContentLoaded', updateInvoicePreview);
</script>
@endpush
