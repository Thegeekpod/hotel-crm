@extends('frontoffice.layouts.app')

@section('title', 'Raw Food Materials - Restaurant Store')

@section('content')
<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 d-flex flex-column gap-3 pms-page-container">

    <!-- KPI Strip -->
    <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-3 gap-3">
      <div class="bg-white p-3 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex align-items-center justify-content-between">
        <div>
          <span class="pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-400">Total Raw Materials</span>
          <div class="pms-text-2xl fw-bolder font-monospace pms-text-indigo-600 mt-1">{{ $totalCount }}</div>
        </div>
        <div class="pms-w-11 pms-h-11 rounded-3 pms-bg-indigo-50 border pms-border-indigo-200-80 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-lg"><i class="fa-solid fa-cubes"></i></div>
      </div>

      <div class="bg-white p-3 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex align-items-center justify-content-between">
        <div>
          <span class="pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-400">Low Stock Alerts</span>
          <div class="pms-text-2xl fw-bolder font-monospace pms-text-amber-600 mt-1">{{ $lowCount }}</div>
        </div>
        <div class="pms-w-11 pms-h-11 rounded-3 pms-bg-amber-50 border pms-border-amber-200-80 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-lg"><i class="fa-solid fa-triangle-exclamation"></i></div>
      </div>

      <div class="bg-white p-3 rounded-4 border pms-border-slate-200-80 shadow-sm d-flex align-items-center justify-content-between">
        <div>
          <span class="pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-400">Out of Stock</span>
          <div class="pms-text-2xl fw-bolder font-monospace pms-text-rose-600 mt-1">{{ $outCount }}</div>
        </div>
        <div class="pms-w-11 pms-h-11 rounded-3 pms-bg-rose-50 border pms-border-rose-200-80 pms-text-rose-600 d-flex align-items-center justify-content-center pms-text-lg"><i class="fa-solid fa-circle-xmark"></i></div>
      </div>
    </div>

    <!-- Main Raw Materials Table Card -->
    <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
      <div class="pms-bg-slate-50-80 pms-px-5 py-3 border-bottom pms-border-slate-200-80 d-flex flex-column flex-md-row align-items-md-center justify-content-between pms-gap-3">
        <div class="d-flex align-items-center pms-gap-3">
          <a href="{{ route('stores.index') }}" class="pms-w-9 pms-h-9 rounded-3 bg-white pms-hover-bg-slate-100 border pms-border-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center pms-transition-colors" title="Back to Store & Menu Manager">
            <i class="fa-solid fa-arrow-left"></i>
          </a>
          <div>
            <h1 class="pms-text-base fw-bold pms-text-slate-900 m-0 d-flex align-items-center gap-2">
              <i class="fa-solid fa-cubes pms-text-indigo-600"></i> Raw Kitchen Materials
            </h1>
            <p class="pms-text-xs pms-text-slate-500 m-0 pms-mt-0-5">Add, edit, and replenish raw food stock. Linked menu dish plate counts update automatically.</p>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
          
          <a href="{{ route('stores.raw.create') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 shadow-sm">
            <i class="fa-solid fa-plus"></i> + New Raw Material
          </a>
        </div>
      </div>

      <!-- Filter Bar -->
      <form method="GET" action="{{ route('stores.raw.index') }}" class="p-3 border-bottom pms-border-slate-200-80 d-flex flex-wrap align-items-center justify-content-between pms-gap-2-5">
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <select name="status" onchange="this.form.submit()" class="pms-h-9 pms-px-3 pms-text-xs fw-bold rounded-3 border pms-border-slate-200 pms-bg-slate-50 pms-text-slate-700 pms-cursor-pointer">
            <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All Status</option>
            <option value="optimal" {{ request('status') === 'optimal' ? 'selected' : '' }}>Optimal</option>
            <option value="low_stock" {{ request('status') === 'low_stock' ? 'selected' : '' }}>Low Stock</option>
            <option value="out_of_stock" {{ request('status') === 'out_of_stock' ? 'selected' : '' }}>Out of Stock</option>
          </select>
        </div>

        <div class="d-flex align-items-center gap-2 pms-flex-1 pms-max-w-md">
          <div class="position-relative pms-flex-1">
            <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search raw material name or SKU..." class="w-100 pms-h-9 pms-pl-8 pms-pr-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-outline-none pms-text-xs fw-medium">
          </div>
          <button type="submit" class="pms-h-9 px-3 rounded-3 pms-bg-slate-900 pms-hover-bg-slate-800 text-white pms-text-xs fw-bold pms-cursor-pointer">Filter</button>
          @if(request('search') || (request('status') && request('status') !== 'all'))
            <a href="{{ route('stores.raw.index') }}" class="pms-h-9 pms-px-3 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-600 pms-text-xs fw-bold d-inline-flex align-items-center">Reset</a>
          @endif
        </div>
      </form>

      <!-- Table -->
      <div class="overflow-x-auto pms-p-3 pms-sm-p-4">
        <style>.raw-grid-table th, .raw-grid-table td { border: 1px solid #e2e8f0; }</style>
        <table class="w-100 text-start pms-border-collapse pms-text-xs raw-grid-table">
          <thead>
            <tr class="pms-bg-slate-100-80 pms-text-slate-600 text-uppercase pms-tracking-wider pms-text-11px fw-bold">
              <th class="pms-px-3 pms-py-2-5 text-center pms-w-12">SL</th>
              <th class="px-3 pms-py-2-5">SKU</th>
              <th class="px-3 pms-py-2-5">Raw Material</th>
              <th class="px-3 pms-py-2-5">Current Stock</th>
              <th class="px-3 pms-py-2-5">Min Threshold</th>
              <th class="px-3 pms-py-2-5">Cost / Unit</th>
              <th class="px-3 pms-py-2-5">Used In Dishes</th>
              <th class="px-3 pms-py-2-5 text-center">Status</th>
              <th class="px-3 pms-py-2-5 text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            @forelse($rawMaterials as $rm)
              <tr class="pms-hover-bg-slate-50-80 pms-transition-colors">
                <td class="pms-px-3 pms-py-3 text-center font-monospace fw-bold pms-text-slate-400">{{ $loop->iteration }}</td>
                <td class="px-3 pms-py-3 font-monospace pms-text-11px pms-text-slate-500">{{ $rm->sku }}</td>
                <td class="px-3 pms-py-3">
                  <strong class="pms-text-slate-900 pms-text-xs d-block">{{ $rm->name }}</strong>
                  @if($rm->description)
                    <span class="pms-text-10px pms-text-slate-400">{{ $rm->description }}</span>
                  @endif
                </td>
                <td class="px-3 pms-py-3 font-monospace fw-bolder pms-text-sm {{ $rm->current_stock <= 0 ? 'pms-text-rose-600' : ($rm->current_stock <= $rm->min_threshold ? 'pms-text-amber-600' : 'pms-text-emerald-700') }}">
                  {{ ($rm->current_stock + 0) }} {{ $rm->unit }}
                </td>
                <td class="px-3 pms-py-3 font-monospace pms-text-slate-500">{{ ($rm->min_threshold + 0) }} {{ $rm->unit }}</td>
                <td class="px-3 pms-py-3 font-monospace pms-text-slate-700">
                  {{ $rm->unit_cost > 0 ? '₹ ' . number_format($rm->unit_cost, 2) . '/' . $rm->unit : '-' }}
                </td>
                <td class="px-3 pms-py-3">
                  <span class="pms-px-2-5 pms-py-0-5 rounded-pill pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80 pms-text-10px fw-bold">
                    {{ $rm->recipes_count }} Dish(es)
                  </span>
                </td>
                <td class="px-3 pms-py-3 text-center">
                  <span class="pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold {{ $rm->current_stock <= 0 ? 'pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200' : ($rm->current_stock <= $rm->min_threshold ? 'pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200' : 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200') }}">
                    {{ $rm->stock_status }}
                  </span>
                </td>
                <td class="px-3 pms-py-3 text-end">
                  <div class="d-inline-flex align-items-center pms-gap-1-5 justify-content-end">
                    <a href="{{ route('stores.inward.page', ['raw_id' => $rm->id]) }}" class="d-inline-flex align-items-center gap-1 pms-h-7 pms-px-2-5 pms-text-11px fw-bold pms-text-emerald-700 pms-bg-emerald-50 pms-hover-bg-emerald-100 border pms-border-emerald-200 rounded-2" title="Add Stock">
                      <i class="fa-solid fa-plus pms-text-10px"></i> Add Stock
                    </a>
                    <a href="{{ route('stores.raw.edit', $rm->id) }}" class="pms-w-7 pms-h-7 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center" title="Edit Raw Material">
                      <i class="fa-solid fa-pen pms-text-xs"></i>
                    </a>
                    <button type="button" onclick="deleteRawMaterial({{ $rm->id }}, @js($rm->name))" class="pms-w-7 pms-h-7 rounded-2 pms-bg-rose-50 pms-hover-bg-rose-100 pms-text-rose-600 d-flex align-items-center justify-content-center pms-cursor-pointer" title="Delete Raw Material">
                      <i class="fa-solid fa-trash pms-text-xs"></i>
                    </button>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="9" class="text-center py-5 pms-text-slate-400">
                  <i class="fa-solid fa-cubes pms-text-3xl pms-text-slate-300 mb-2 d-block"></i>
                  No raw materials found. Click <strong>"+ New Raw Material"</strong> to add one.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

  </div>
</main>
@endsection

@push('scripts')
<script>
  async function deleteRawMaterial(id, name) {
    if (!confirm(`Delete raw material "${name}"?`)) return;
    try {
      const res = await fetch(`{{ url('stores/raw-materials') }}/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
      });
      const data = await res.json();
      if (data.success) {
        Swal.fire({ icon: 'success', title: 'Deleted', text: data.message, timer: 1400, showConfirmButton: false }).then(() => window.location.reload());
      } else {
        Swal.fire({ icon: 'warning', title: 'Cannot Delete', text: data.message || 'Unable to delete.' });
      }
    } catch (e) {
      Swal.fire({ icon: 'error', title: 'Error', text: 'Network error.' });
    }
  }
</script>
@endpush
