@extends('frontoffice.layouts.app')

@section('title', ($rawMaterial ? 'Edit Raw Material' : 'Add Raw Material') . ' - Restaurant Store')

@section('content')
<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 pms-max-w-2xl mx-auto d-flex flex-column gap-3 pms-page-container">

    <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm d-flex align-items-center pms-gap-3">
      <a href="{{ route('stores.raw.index') }}" class="pms-w-9 pms-h-9 rounded-3 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center pms-transition-colors">
        <i class="fa-solid fa-arrow-left"></i>
      </a>
      <div>
        <h1 class="pms-text-base pms-sm-text-lg fw-bold pms-text-slate-900 m-0 d-flex align-items-center gap-2">
          <i class="fa-solid fa-cubes pms-text-amber-600"></i>
          {{ $rawMaterial ? 'Edit Raw Food Material' : 'Add New Raw Food Material' }}
        </h1>
        <p class="pms-text-xs pms-text-slate-500 m-0 pms-mt-0-5">Register or update raw kitchen stock (e.g. Chicken, Rice, Paneer). Per-plate usage is set on each Menu Dish.</p>
      </div>
    </div>

    <div class="bg-white border pms-border-slate-200-80 rounded-4 pms-p-5 pms-sm-p-6 shadow-sm">
      <form onsubmit="submitRawMaterialPage(event)" class="pms-space-y-4">
        <input type="hidden" id="raw-id" value="{{ $rawMaterial?->id ?? '' }}">

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Raw Material Name *</label>
          <input type="text" id="raw-name" value="{{ $rawMaterial?->name ?? '' }}" class="pms-h-10 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" required placeholder="e.g. Basmati Rice, Boneless Chicken, Fresh Paneer">
        </div>

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-3 pms-gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">{{ $rawMaterial ? 'Current Stock *' : 'Opening Stock *' }}</label>
            <input type="number" id="raw-stock" value="{{ $rawMaterial ? ($rawMaterial->current_stock + 0) : '' }}" class="pms-h-10 pms-px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" required min="0" step="any" placeholder="e.g. 25">
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Stock Unit *</label>
            @php $u = $rawMaterial?->unit ?? 'Kg'; @endphp
            <select id="raw-unit" class="pms-h-10 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" required>
              <option value="Kg" {{ $u === 'Kg' ? 'selected' : '' }}>Kg</option>
              <option value="gm" {{ $u === 'gm' ? 'selected' : '' }}>gm</option>
              <option value="Liters" {{ $u === 'Liters' ? 'selected' : '' }}>Liters</option>
              <option value="ml" {{ $u === 'ml' ? 'selected' : '' }}>ml</option>
              <option value="Pcs" {{ $u === 'Pcs' ? 'selected' : '' }}>Pcs</option>
              <option value="Packets" {{ $u === 'Packets' ? 'selected' : '' }}>Packets</option>
              <option value="Bottles" {{ $u === 'Bottles' ? 'selected' : '' }}>Bottles</option>
            </select>
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Low Alert Threshold *</label>
            <input type="number" id="raw-min" value="{{ $rawMaterial ? ($rawMaterial->min_threshold + 0) : 2 }}" class="pms-h-10 pms-px-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" required min="0" step="any">
          </div>
        </div>

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Cost per Unit (₹) (Optional)</label>
          <input type="number" id="raw-cost" value="{{ $rawMaterial && $rawMaterial->unit_cost > 0 ? ($rawMaterial->unit_cost + 0) : '' }}" class="pms-h-10 pms-px-3 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" min="0" step="any" placeholder="e.g. 240">
        </div>

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Notes (Optional)</label>
          <textarea id="raw-desc" class="pms-p-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" rows="2" placeholder="Storage location or notes...">{{ $rawMaterial?->description ?? '' }}</textarea>
        </div>

        <div class="d-flex justify-content-end align-items-center gap-2 pms-pt-3 border-top pms-border-slate-200">
          <a href="{{ route('stores.raw.index') }}" class="d-inline-flex align-items-center pms-h-9-5 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm">Cancel</a>
          <button type="submit" id="btn-save-raw" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9-5 pms-px-5 pms-text-xs fw-bold text-white pms-bg-amber-600 pms-hover-bg-amber-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer">
            <i class="fa-solid fa-save"></i> {{ $rawMaterial ? 'Update Raw Material' : 'Save Raw Material' }}
          </button>
        </div>
      </form>
    </div>

  </div>
</main>
@endsection

@push('scripts')
<script>
  async function submitRawMaterialPage(e) {
    e.preventDefault();
    const id = document.getElementById('raw-id').value;
    const btn = document.getElementById('btn-save-raw');
    btn.disabled = true;
    try {
      const url = id ? `{{ url('stores/raw-materials') }}/${id}` : `{{ route('stores.raw.store') }}`;
      const method = id ? 'PUT' : 'POST';
      const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
        body: JSON.stringify({
          name: document.getElementById('raw-name').value.trim(),
          unit: document.getElementById('raw-unit').value,
          current_stock: parseFloat(document.getElementById('raw-stock').value || 0),
          min_threshold: parseFloat(document.getElementById('raw-min').value || 2),
          unit_cost: document.getElementById('raw-cost').value || 0,
          description: document.getElementById('raw-desc').value.trim(),
        })
      });
      const data = await res.json();
      if (data.success) {
        Swal.fire({ icon: 'success', title: 'Saved!', text: data.message }).then(() => {
          window.location.href = '{{ route('stores.raw.index') }}';
        });
      } else {
        Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Could not save raw material.' });
      }
    } catch (err) {
      Swal.fire({ icon: 'error', title: 'Error', text: 'Network error.' });
    } finally {
      btn.disabled = false;
    }
  }
</script>
@endpush
