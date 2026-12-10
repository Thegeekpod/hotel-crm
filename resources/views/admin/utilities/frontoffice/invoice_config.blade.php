@extends('admin.layouts.app')

@section('title', 'Invoice Number Configuration - Hotel Sagar Sonnet PMS')

@section('content')
<main class="flex-1 p-4 lg:p-6 space-y-6">

  <!-- Page Header -->
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="flex items-center gap-3">
      <span class="w-2.5 h-2.5 rounded-full bg-indigo-500 ring-4 ring-indigo-50"></span>
      <div>
        <h1 class="text-base font-extrabold text-slate-900 tracking-tight">Administrator • Invoice Number Configuration</h1>
        <p class="text-xs text-slate-500 font-medium">Customize dynamic Invoice Number format, sequence position, starting number &amp; zero-padding.</p>
      </div>
    </div>
    <div class="flex items-center gap-2">
      <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
        <i class="fa-solid fa-hashtag"></i> Next Sequence: <span id="inv-next-seq-badge" class="font-mono font-black">#{{ $nextSeq }}</span>
      </span>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-[280px_1fr] gap-6 items-start">
    @include('admin.includes.sidebar')

    <section class="min-w-0 space-y-6">

      <!-- Live Preview + Quick Presets Card -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-gradient-to-r from-indigo-50/60 to-slate-50">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-base shadow-xs">
              <i class="fa-solid fa-file-invoice"></i>
            </div>
            <div>
              <h2 class="text-sm font-extrabold text-slate-900 tracking-tight">Live Format Preview &amp; Split Sequence</h2>
              <p class="text-xs text-slate-500 font-medium mt-0.5">Preview updates live as you configure tokens, separators, and padding.</p>
            </div>
          </div>
          <div class="flex items-center gap-1.5 flex-wrap">
            <button type="button" onclick="applyInvoicePreset('inv_dash')" class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-indigo-50 border border-slate-200 hover:border-indigo-300 text-xs font-bold text-slate-700 cursor-pointer">
              INV-2026-001
            </button>
            <button type="button" onclick="applyInvoicePreset('seq_first')" class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-indigo-50 border border-slate-200 hover:border-indigo-300 text-xs font-bold text-slate-700 cursor-pointer">
              001/INV/2026
            </button>
            <button type="button" onclick="applyInvoicePreset('hotel_mid')" class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-indigo-50 border border-slate-200 hover:border-indigo-300 text-xs font-bold text-slate-700 cursor-pointer">
              HOTEL/001/2026
            </button>
          </div>
        </div>

        <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-4 bg-slate-50/40">
          <div class="bg-white border-2 border-indigo-200 rounded-xl p-4 flex flex-col justify-between">
            <div class="text-[10px] font-black uppercase tracking-wider text-indigo-600">Next Generated Invoice</div>
            <div id="inv-preview-next" class="text-lg font-mono font-black text-slate-900 mt-1 break-all">{{ $nextPreview }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Used when generating next bill</div>
          </div>

          <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col justify-between">
            <div class="text-[10px] font-black uppercase tracking-wider text-slate-500">Split Bill Sequence Sample</div>
            <div id="inv-preview-split" class="text-xs font-mono font-bold text-slate-800 mt-1 space-y-0.5"></div>
          </div>

          <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col justify-between">
            <div class="text-[10px] font-black uppercase tracking-wider text-slate-500">Starting Number Sample</div>
            <div id="inv-preview-start" class="text-base font-mono font-black text-emerald-700 mt-1 break-all">{{ $previewStart }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Starting at #<span id="inv-preview-start-num">{{ $config['starting_number'] }}</span></div>
          </div>
        </div>
      </div>

      <!-- Configuration Form -->
      <form id="invoice-config-form" onsubmit="saveInvoiceConfig(event)" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        @csrf
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
          <h3 class="text-sm font-extrabold text-slate-900 m-0">Customize Format Structure</h3>
          <button type="submit" id="btn-save-inv-cfg" class="inline-flex items-center gap-2 h-9 px-4 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs cursor-pointer">
            <i class="fa-solid fa-floppy-disk"></i> Save Configuration
          </button>
        </div>

        <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          <div>
            <label for="cfg-prefix" class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1.5">Prefix</label>
            <input type="text" id="cfg-prefix" name="prefix" value="{{ $config['prefix'] }}" maxlength="20" oninput="updateInvoicePreview()" placeholder="e.g. INV or HOTEL" class="w-full h-10 px-3 text-xs font-mono font-bold rounded-xl border border-slate-200 bg-white text-slate-900 focus:border-indigo-500 outline-none">
            <p class="text-[10px] text-slate-400 mt-1">Leave blank for no prefix.</p>
          </div>

          <div>
            <label for="cfg-suffix" class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1.5">Suffix (Optional)</label>
            <input type="text" id="cfg-suffix" name="suffix" value="{{ $config['suffix'] }}" maxlength="20" oninput="updateInvoicePreview()" placeholder="e.g. GST or HSS" class="w-full h-10 px-3 text-xs font-mono font-bold rounded-xl border border-slate-200 bg-white text-slate-900 focus:border-indigo-500 outline-none">
            <p class="text-[10px] text-slate-400 mt-1">Appended token if non-empty.</p>
          </div>

          <div>
            <label for="cfg-separator" class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1.5">Separator</label>
            <select id="cfg-separator" name="separator" onchange="updateInvoicePreview()" class="w-full h-10 px-3 text-xs font-mono font-bold rounded-xl border border-slate-200 bg-white text-slate-900 focus:border-indigo-500 outline-none cursor-pointer">
              <option value="-" {{ $config['separator'] === '-' ? 'selected' : '' }}>Hyphen (-)</option>
              <option value="/" {{ $config['separator'] === '/' ? 'selected' : '' }}>Slash (/)</option>
              <option value="_" {{ $config['separator'] === '_' ? 'selected' : '' }}>Underscore (_)</option>
              <option value="" {{ $config['separator'] === '' ? 'selected' : '' }}>None (No Separator)</option>
            </select>
          </div>

          <div>
            <label for="cfg-year-mode" class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1.5">Year</label>
            <input type="hidden" id="cfg-include-year" name="include_year" value="{{ $config['include_year'] ? '1' : '0' }}">
            <input type="hidden" id="cfg-year-format" name="year_format" value="{{ $config['year_format'] }}">
            <select id="cfg-year-mode" onchange="onYearModeChange(this.value)" class="w-full h-10 px-3 text-xs font-bold rounded-xl border border-slate-200 bg-white text-slate-900 focus:border-indigo-500 outline-none cursor-pointer">
              <option value="YYYY" {{ $config['include_year'] && $config['year_format'] === 'YYYY' ? 'selected' : '' }}>Full Year ({{ date('Y') }})</option>
              <option value="YY" {{ $config['include_year'] && $config['year_format'] === 'YY' ? 'selected' : '' }}>Short Year ({{ date('y') }})</option>
              <option value="NONE" {{ !$config['include_year'] ? 'selected' : '' }}>Do Not Include Year</option>
            </select>
          </div>

          <div>
            <label for="cfg-month-mode" class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1.5">Month</label>
            <input type="hidden" id="cfg-include-month" name="include_month" value="{{ $config['include_month'] ? '1' : '0' }}">
            <input type="hidden" id="cfg-month-format" name="month_format" value="{{ $config['month_format'] }}">
            <select id="cfg-month-mode" onchange="onMonthModeChange(this.value)" class="w-full h-10 px-3 text-xs font-bold rounded-xl border border-slate-200 bg-white text-slate-900 focus:border-indigo-500 outline-none cursor-pointer">
              <option value="NONE" {{ !$config['include_month'] ? 'selected' : '' }}>Do Not Include Month</option>
              <option value="MM" {{ $config['include_month'] && $config['month_format'] === 'MM' ? 'selected' : '' }}>Numeric Month ({{ date('m') }})</option>
              <option value="MMM" {{ $config['include_month'] && $config['month_format'] === 'MMM' ? 'selected' : '' }}>Short Name ({{ strtoupper(date('M')) }})</option>
            </select>
          </div>

          <div>
            <label for="cfg-seq-pos" class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1.5">Sequence Position</label>
            <select id="cfg-seq-pos" name="sequence_position" onchange="updateInvoicePreview()" class="w-full h-10 px-3 text-xs font-bold rounded-xl border border-slate-200 bg-white text-slate-900 focus:border-indigo-500 outline-none cursor-pointer">
              <option value="end" {{ $config['sequence_position'] === 'end' ? 'selected' : '' }}>End (Prefix - Year - Seq) e.g. INV-2026-001</option>
              <option value="middle" {{ $config['sequence_position'] === 'middle' ? 'selected' : '' }}>Middle (Prefix - Seq - Year) e.g. HOTEL/001/2026</option>
              <option value="start" {{ $config['sequence_position'] === 'start' ? 'selected' : '' }}>Start (Seq - Prefix - Year) e.g. 001/INV/2026</option>
              <option value="after_suffix" {{ $config['sequence_position'] === 'after_suffix' ? 'selected' : '' }}>After Suffix (Prefix - Year - Suffix - Seq)</option>
            </select>
          </div>

          <div>
            <label for="cfg-starting-number" class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1.5">Starting Number</label>
            <input type="number" id="cfg-starting-number" name="starting_number" value="{{ $config['starting_number'] }}" min="1" max="9999999" oninput="updateInvoicePreview()" class="w-full h-10 px-3 text-xs font-mono font-bold rounded-xl border border-slate-200 bg-white text-slate-900 focus:border-indigo-500 outline-none">
            <p class="text-[10px] text-slate-400 mt-1">Minimum sequence seed (next issued = max(starting, current max + 1)).</p>
          </div>

          <div>
            <label for="cfg-padding" class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1.5">Number Padding (Digits)</label>
            <input type="number" id="cfg-padding" name="padding" value="{{ $config['padding'] }}" min="1" max="8" oninput="updateInvoicePreview()" class="w-full h-10 px-3 text-xs font-mono font-bold rounded-xl border border-slate-200 bg-white text-slate-900 focus:border-indigo-500 outline-none">
            <p class="text-[10px] text-slate-400 mt-1">e.g. 3 produces 001, 4 produces 0001.</p>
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
        <div>Room Tariff: <span class="text-indigo-700">${formatInvoiceSample(nextSeq)}</span></div>
        <div>Food: <span class="text-amber-700">${formatInvoiceSample(nextSeq + 1)}</span></div>
        <div>Extra Services: <span class="text-emerald-700">${formatInvoiceSample(nextSeq + 2)}</span></div>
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
