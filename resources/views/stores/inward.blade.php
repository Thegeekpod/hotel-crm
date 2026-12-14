@extends('frontoffice.layouts.app')

@section('title', 'Inward Raw Stock - Restaurant Store')

@section('content')
<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 pms-max-w-3xl mx-auto d-flex flex-column gap-3 pms-page-container">

    <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm d-flex align-items-center justify-content-between pms-gap-3">
      <div class="d-flex align-items-center pms-gap-3">
        <a href="{{ route('stores.index') }}" class="pms-w-9 pms-h-9 rounded-3 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center pms-transition-colors">
          <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
          <h1 class="pms-text-base pms-sm-text-lg fw-bold pms-text-slate-900 m-0 d-flex align-items-center gap-2">
            <i class="fa-solid fa-truck-ramp-box pms-text-amber-600"></i>
            Inward Raw Stock Receiving ("Item Duklo")
          </h1>
          <p class="pms-text-xs pms-text-slate-500 m-0 pms-mt-0-5">Add purchased raw food materials to kitchen stock. Linked menu plate counts update automatically.</p>
        </div>
      </div>
      <a href="{{ route('stores.raw.create') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 pms-px-3 pms-text-xs fw-bold pms-text-indigo-700 pms-bg-indigo-50 pms-hover-bg-indigo-100 border pms-border-indigo-200 rounded-3 pms-transition-all">
        <i class="fa-solid fa-plus"></i> New Raw Material
      </a>
    </div>

    <div class="bg-white border pms-border-slate-200-80 rounded-4 pms-p-5 pms-sm-p-6 shadow-sm">
      <form onsubmit="submitInwardStockPage(event)" class="pms-space-y-4">
        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Select Raw Food Material *</label>
          <select id="inward-raw-id" class="pms-h-10 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100 pms-cursor-pointer" required onchange="onInwardRawSelected()">
            <option value="">-- Choose Raw Material --</option>
            @foreach($rawMaterials as $rm)
              <option value="{{ $rm->id }}"
                      data-unit="{{ $rm->unit }}"
                      data-stock="{{ $rm->current_stock }}"
                      {{ (string)$selectedRawId === (string)$rm->id ? 'selected' : '' }}>
                {{ $rm->name }} (Current Stock: {{ number_format($rm->current_stock, 2) }} {{ $rm->unit }})
              </option>
            @endforeach
          </select>
        </div>

        <div class="pms-bg-slate-50-70 border pms-border-slate-200-80 rounded-4 p-3 pms-space-y-3">
          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1" id="lbl-inward-qty">Inward Quantity *</label>
              <input type="number" id="inward-raw-qty" class="pms-h-10 pms-px-3 pms-text-sm font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" required min="0.001" step="any" placeholder="e.g. 10">
            </div>
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">
                Purchase Price (₹) <span class="pms-text-10px pms-text-slate-400 fw-normal">(Optional)</span>
              </label>
              <div class="position-relative">
                <span class="position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 fw-bold pms-text-slate-400 pms-text-xs">₹</span>
                <input type="number" id="inward-purchase-price" class="pms-h-10 pms-pl-7 pms-pr-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" min="0" step="any" placeholder="e.g. 2400">
              </div>
            </div>
          </div>
          <div id="inward-stock-info" class="pms-text-11px pms-text-slate-500">Select a raw material to see its current stock and unit.</div>
        </div>

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Vendor / Supplier Name</label>
            <input type="text" id="inward-vendor" class="pms-h-10 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" placeholder="e.g. Fresh Chicken Mart">
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Invoice / Challan No</label>
            <input type="text" id="inward-invoice" class="pms-h-10 pms-px-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" placeholder="INV-2026-901">
          </div>
        </div>

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Remarks (Optional)</label>
          <input type="text" id="inward-remarks" class="pms-h-10 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" placeholder="Morning fresh stock received...">
        </div>

        <div class="d-flex justify-content-end align-items-center gap-2 pms-pt-3 border-top pms-border-slate-200">
          <a href="{{ route('stores.index') }}" class="d-inline-flex align-items-center pms-h-9-5 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm">Cancel</a>
          <button type="submit" id="btn-save-inward" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9-5 pms-px-5 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer">
            <i class="fa-solid fa-check"></i> Replenish Raw Stock
          </button>
        </div>
      </form>
    </div>

  </div>
</main>
@endsection

@push('scripts')
<script>
  function onInwardRawSelected() {
    const sel = document.getElementById('inward-raw-id');
    const opt = sel.options[sel.selectedIndex];
    const lbl = document.getElementById('lbl-inward-qty');
    const info = document.getElementById('inward-stock-info');
    if (sel.value && opt) {
      const unit = opt.getAttribute('data-unit') || 'Unit';
      const stock = Number(opt.getAttribute('data-stock') || 0).toFixed(2);
      lbl.textContent = `Inward Quantity (${unit}) *`;
      info.innerHTML = `Current Stock: <strong>${stock} ${unit}</strong> &bull; Adding stock here will automatically recalculate available plates for all linked menu dishes.`;
    } else {
      lbl.textContent = 'Inward Quantity *';
      info.textContent = 'Select a raw material to see its current stock and unit.';
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    onInwardRawSelected();
    if (typeof $ !== 'undefined' && typeof $.fn.select2 !== 'undefined') {
      $('#inward-raw-id').select2({
        width: '100%',
        placeholder: '-- Search Raw Material --',
        allowClear: true
      }).on('change', onInwardRawSelected);
    }
  });

  async function submitInwardStockPage(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-save-inward');
    btn.disabled = true;
    try {
      const res = await fetch(`{{ route('stores.inward') }}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body: JSON.stringify({
          store_item_id: document.getElementById('inward-raw-id').value,
          inward_raw_qty: parseFloat(document.getElementById('inward-raw-qty').value),
          purchase_price: document.getElementById('inward-purchase-price').value || null,
          vendor_name: document.getElementById('inward-vendor').value.trim(),
          invoice_no: document.getElementById('inward-invoice').value.trim(),
          remarks: document.getElementById('inward-remarks').value.trim(),
        })
      });
      const data = await res.json();
      if (data.success) {
        Swal.fire({ icon: 'success', title: 'Stock Replenished!', text: data.message }).then(() => {
          window.location.href = '{{ route('stores.index') }}';
        });
      } else {
        Swal.fire({ icon: 'error', title: 'Failed', text: data.message || 'Could not add inward stock.' });
      }
    } catch (err) {
      Swal.fire({ icon: 'error', title: 'Error', text: 'Network error.' });
    } finally {
      btn.disabled = false;
    }
  }
</script>
@endpush
