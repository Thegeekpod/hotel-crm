@extends('frontoffice.layouts.app')

@section('title', 'Raw Food Materials - Restaurant Store')

@section('content')
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    <!-- KPI Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Raw Materials</span>
          <div class="text-2xl font-black font-mono text-indigo-600 mt-1">{{ $totalCount }}</div>
        </div>
        <div class="w-11 h-11 rounded-xl bg-indigo-50 border border-indigo-200/80 text-indigo-600 flex items-center justify-center text-lg"><i class="fa-solid fa-cubes"></i></div>
      </div>

      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Low Stock Alerts</span>
          <div class="text-2xl font-black font-mono text-amber-600 mt-1">{{ $lowCount }}</div>
        </div>
        <div class="w-11 h-11 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-600 flex items-center justify-center text-lg"><i class="fa-solid fa-triangle-exclamation"></i></div>
      </div>

      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
        <div>
          <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Out of Stock</span>
          <div class="text-2xl font-black font-mono text-rose-600 mt-1">{{ $outCount }}</div>
        </div>
        <div class="w-11 h-11 rounded-xl bg-rose-50 border border-rose-200/80 text-rose-600 flex items-center justify-center text-lg"><i class="fa-solid fa-circle-xmark"></i></div>
      </div>
    </div>

    <!-- Main Raw Materials Table Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
      <div class="bg-slate-50/80 px-5 py-4 border-b border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
          <a href="{{ route('stores.index') }}" class="w-9 h-9 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 flex items-center justify-center transition-colors" title="Back to Store & Menu Manager">
            <i class="fa-solid fa-arrow-left"></i>
          </a>
          <div>
            <h1 class="text-base font-extrabold text-slate-900 m-0 flex items-center gap-2">
              <i class="fa-solid fa-cubes text-indigo-600"></i> Raw Kitchen Materials
            </h1>
            <p class="text-xs text-slate-500 m-0 mt-0.5">Add, edit, and replenish raw food stock. Linked menu dish plate counts update automatically.</p>
          </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
          <a href="{{ route('stores.index') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl shadow-xs">
            <i class="fa-solid fa-utensils text-emerald-600"></i> Menu Dishes
          </a>
          <a href="{{ route('stores.inward.page') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-bold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-xl shadow-xs">
            <i class="fa-solid fa-truck-ramp-box"></i> + Add Stock (Inward)
          </a>
          <a href="{{ route('stores.raw.create') }}" class="inline-flex items-center gap-1.5 h-9 px-4 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs">
            <i class="fa-solid fa-plus"></i> + New Raw Material
          </a>
        </div>
      </div>

      <!-- Filter Bar -->
      <form method="GET" action="{{ route('stores.raw.index') }}" class="p-4 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2.5">
        <div class="flex items-center gap-2 flex-wrap">
          <select name="status" onchange="this.form.submit()" class="h-9 px-3 text-xs font-bold rounded-xl border border-slate-200 bg-slate-50 text-slate-700 cursor-pointer">
            <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All Status</option>
            <option value="optimal" {{ request('status') === 'optimal' ? 'selected' : '' }}>Optimal</option>
            <option value="low_stock" {{ request('status') === 'low_stock' ? 'selected' : '' }}>Low Stock</option>
            <option value="out_of_stock" {{ request('status') === 'out_of_stock' ? 'selected' : '' }}>Out of Stock</option>
          </select>
        </div>

        <div class="flex items-center gap-2 flex-1 max-w-md">
          <div class="relative flex-1">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search raw material name or SKU..." class="w-full h-9 pl-8 pr-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-medium">
          </div>
          <button type="submit" class="h-9 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold cursor-pointer">Filter</button>
          @if(request('search') || (request('status') && request('status') !== 'all'))
            <a href="{{ route('stores.raw.index') }}" class="h-9 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-bold inline-flex items-center">Reset</a>
          @endif
        </div>
      </form>

      <!-- Table -->
      <div class="overflow-x-auto p-3 sm:p-4">
        <style>.raw-grid-table th, .raw-grid-table td { border: 1px solid #e2e8f0; }</style>
        <table class="w-full text-left border-collapse text-xs raw-grid-table">
          <thead>
            <tr class="bg-slate-100/80 text-slate-600 uppercase tracking-wider text-[11px] font-bold">
              <th class="px-3 py-2.5 text-center w-12">SL</th>
              <th class="px-4 py-2.5">SKU</th>
              <th class="px-4 py-2.5">Raw Material</th>
              <th class="px-4 py-2.5">Current Stock</th>
              <th class="px-4 py-2.5">Min Threshold</th>
              <th class="px-4 py-2.5">Cost / Unit</th>
              <th class="px-4 py-2.5">Used In Dishes</th>
              <th class="px-4 py-2.5 text-center">Status</th>
              <th class="px-4 py-2.5 text-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            @forelse($rawMaterials as $rm)
              <tr class="hover:bg-slate-50/80 transition-colors">
                <td class="px-3 py-3 text-center font-mono font-bold text-slate-400">{{ $loop->iteration }}</td>
                <td class="px-4 py-3 font-mono text-[11px] text-slate-500">{{ $rm->sku }}</td>
                <td class="px-4 py-3">
                  <strong class="text-slate-900 text-xs block">{{ $rm->name }}</strong>
                  @if($rm->description)
                    <span class="text-[10px] text-slate-400">{{ $rm->description }}</span>
                  @endif
                </td>
                <td class="px-4 py-3 font-mono font-black text-sm {{ $rm->current_stock <= 0 ? 'text-rose-600' : ($rm->current_stock <= $rm->min_threshold ? 'text-amber-600' : 'text-emerald-700') }}">
                  {{ ($rm->current_stock + 0) }} {{ $rm->unit }}
                </td>
                <td class="px-4 py-3 font-mono text-slate-500">{{ ($rm->min_threshold + 0) }} {{ $rm->unit }}</td>
                <td class="px-4 py-3 font-mono text-slate-700">
                  {{ $rm->unit_cost > 0 ? '₹ ' . number_format($rm->unit_cost, 2) . '/' . $rm->unit : '-' }}
                </td>
                <td class="px-4 py-3">
                  <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200/80 text-[10px] font-bold">
                    {{ $rm->recipes_count }} Dish(es)
                  </span>
                </td>
                <td class="px-4 py-3 text-center">
                  <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $rm->current_stock <= 0 ? 'bg-rose-50 text-rose-700 border border-rose-200' : ($rm->current_stock <= $rm->min_threshold ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200') }}">
                    {{ $rm->stock_status }}
                  </span>
                </td>
                <td class="px-4 py-3 text-right">
                  <div class="inline-flex items-center gap-1.5 justify-end">
                    <a href="{{ route('stores.inward.page', ['raw_id' => $rm->id]) }}" class="inline-flex items-center gap-1 h-7 px-2.5 text-[11px] font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-lg" title="Add Stock">
                      <i class="fa-solid fa-plus text-[10px]"></i> Add Stock
                    </a>
                    <a href="{{ route('stores.raw.edit', $rm->id) }}" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center" title="Edit Raw Material">
                      <i class="fa-solid fa-pen text-xs"></i>
                    </a>
                    <button type="button" onclick="deleteRawMaterial({{ $rm->id }}, @js($rm->name))" class="w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center cursor-pointer" title="Delete Raw Material">
                      <i class="fa-solid fa-trash text-xs"></i>
                    </button>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="9" class="text-center py-12 text-slate-400">
                  <i class="fa-solid fa-cubes text-3xl text-slate-300 mb-2 block"></i>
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
