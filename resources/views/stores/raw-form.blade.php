@extends('frontoffice.layouts.app')

@section('title', ($rawMaterial ? 'Edit Raw Material' : 'Add Raw Material') . ' - Restaurant Store')

@section('content')
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full max-w-2xl mx-auto flex flex-col gap-4 pms-page-container">

    <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs flex items-center gap-3">
      <a href="{{ route('stores.raw.index') }}" class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors">
        <i class="fa-solid fa-arrow-left"></i>
      </a>
      <div>
        <h1 class="text-base sm:text-lg font-extrabold text-slate-900 m-0 flex items-center gap-2">
          <i class="fa-solid fa-cubes text-amber-600"></i>
          {{ $rawMaterial ? 'Edit Raw Food Material' : 'Add New Raw Food Material' }}
        </h1>
        <p class="text-xs text-slate-500 m-0 mt-0.5">Register or update raw kitchen stock (e.g. Chicken, Rice, Paneer). Per-plate usage is set on each Menu Dish.</p>
      </div>
    </div>

    <div class="bg-white border border-slate-200/80 rounded-2xl p-5 sm:p-6 shadow-xs">
      <form onsubmit="submitRawMaterialPage(event)" class="space-y-4">
        <input type="hidden" id="raw-id" value="{{ $rawMaterial?->id ?? '' }}">

        <div>
          <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Raw Material Name *</label>
          <input type="text" id="raw-name" value="{{ $rawMaterial?->name ?? '' }}" class="h-10 px-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" required placeholder="e.g. Basmati Rice, Boneless Chicken, Fresh Paneer">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">{{ $rawMaterial ? 'Current Stock *' : 'Opening Stock *' }}</label>
            <input type="number" id="raw-stock" value="{{ $rawMaterial ? ($rawMaterial->current_stock + 0) : '' }}" class="h-10 px-3 text-xs font-mono font-bold rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" required min="0" step="any" placeholder="e.g. 25">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Stock Unit *</label>
            @php $u = $rawMaterial?->unit ?? 'Kg'; @endphp
            <select id="raw-unit" class="h-10 px-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" required>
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
            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Low Alert Threshold *</label>
            <input type="number" id="raw-min" value="{{ $rawMaterial ? ($rawMaterial->min_threshold + 0) : 2 }}" class="h-10 px-3 text-xs font-mono rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" required min="0" step="any">
          </div>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Cost per Unit (₹) (Optional)</label>
          <input type="number" id="raw-cost" value="{{ $rawMaterial && $rawMaterial->unit_cost > 0 ? ($rawMaterial->unit_cost + 0) : '' }}" class="h-10 px-3 text-xs font-mono rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" min="0" step="any" placeholder="e.g. 240">
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Notes (Optional)</label>
          <textarea id="raw-desc" class="p-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" rows="2" placeholder="Storage location or notes...">{{ $rawMaterial?->description ?? '' }}</textarea>
        </div>

        <div class="flex justify-end items-center gap-2 pt-3 border-t border-slate-200">
          <a href="{{ route('stores.raw.index') }}" class="inline-flex items-center h-9.5 px-4 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs">Cancel</a>
          <button type="submit" id="btn-save-raw" class="inline-flex items-center gap-1.5 h-9.5 px-5 text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 rounded-xl transition-all shadow-xs cursor-pointer">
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
