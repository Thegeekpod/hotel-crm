@extends('frontoffice.layouts.app')

@section('title', 'Inward Raw Stock - Restaurant Store')

@section('content')
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full max-w-3xl mx-auto flex flex-col gap-4 pms-page-container">

    <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs flex items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <a href="{{ route('stores.index') }}" class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors">
          <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
          <h1 class="text-base sm:text-lg font-extrabold text-slate-900 m-0 flex items-center gap-2">
            <i class="fa-solid fa-truck-ramp-box text-amber-600"></i>
            Inward Raw Stock Receiving ("Item Duklo")
          </h1>
          <p class="text-xs text-slate-500 m-0 mt-0.5">Add purchased raw food materials to kitchen stock. Linked menu plate counts update automatically.</p>
        </div>
      </div>
      <a href="{{ route('stores.raw.create') }}" class="inline-flex items-center gap-1.5 h-9 px-3 text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-xl transition-all">
        <i class="fa-solid fa-plus"></i> New Raw Material
      </a>
    </div>

    <div class="bg-white border border-slate-200/80 rounded-2xl p-5 sm:p-6 shadow-xs">
      <form onsubmit="submitInwardStockPage(event)" class="space-y-4">
        <div>
          <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Select Raw Food Material *</label>
          <select id="inward-raw-id" class="h-10 px-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full cursor-pointer" required onchange="onInwardRawSelected()">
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

        <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl p-4 space-y-3">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1" id="lbl-inward-qty">Inward Quantity *</label>
              <input type="number" id="inward-raw-qty" class="h-10 px-3 text-sm font-mono font-bold rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" required min="0.001" step="any" placeholder="e.g. 10">
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                Purchase Price (₹) <span class="text-[10px] text-slate-400 font-normal">(Optional)</span>
              </label>
              <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 font-bold text-slate-400 text-xs">₹</span>
                <input type="number" id="inward-purchase-price" class="h-10 pl-7 pr-3 text-xs font-mono rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" min="0" step="any" placeholder="e.g. 2400">
              </div>
            </div>
          </div>
          <div id="inward-stock-info" class="text-[11px] text-slate-500">Select a raw material to see its current stock and unit.</div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Vendor / Supplier Name</label>
            <input type="text" id="inward-vendor" class="h-10 px-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" placeholder="e.g. Fresh Chicken Mart">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Invoice / Challan No</label>
            <input type="text" id="inward-invoice" class="h-10 px-3 text-xs font-mono rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" placeholder="INV-2026-901">
          </div>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Remarks (Optional)</label>
          <input type="text" id="inward-remarks" class="h-10 px-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" placeholder="Morning fresh stock received...">
        </div>

        <div class="flex justify-end items-center gap-2 pt-3 border-t border-slate-200">
          <a href="{{ route('stores.index') }}" class="inline-flex items-center h-9.5 px-4 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs">Cancel</a>
          <button type="submit" id="btn-save-inward" class="inline-flex items-center gap-1.5 h-9.5 px-5 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl transition-all shadow-xs cursor-pointer">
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
