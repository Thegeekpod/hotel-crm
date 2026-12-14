@extends('admin.layouts.app')

@section('title', 'System Activity Logs - Admin')

@section('content')
<div class="p-4 sm:p-6 space-y-5">
  <!-- Header -->
  <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
    <div>
      <h1 class="text-lg font-black text-slate-900 m-0 flex items-center gap-2">
        <span class="w-8 h-8 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-600 flex items-center justify-center text-sm">
          <i class="fa-solid fa-clock-rotate-left"></i>
        </span>
        System Activity Logs (Store &amp; POS)
      </h1>
      <p class="text-xs text-slate-500 mt-1 m-0">Complete audit trail of Store (Raw Materials, Stocks, Dishes) and POS (KOTs, Updates, Cancellations, Settlements) with Old &amp; Updated data.</p>
    </div>
  </div>

  <!-- KPI Cards -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
    <a href="{{ route('admin.logs.index', ['module' => 'all']) }}" class="bg-white border {{ $module === 'all' ? 'border-indigo-500 ring-2 ring-indigo-100' : 'border-slate-200' }} rounded-xl p-4 no-underline">
      <div class="text-[11px] font-bold text-slate-500 uppercase">Total Logs</div>
      <div class="text-xl font-black text-slate-900 font-mono mt-1">{{ number_format($stats['total']) }}</div>
    </a>
    <a href="{{ route('admin.logs.index', ['module' => 'Store']) }}" class="bg-white border {{ $module === 'Store' ? 'border-emerald-500 ring-2 ring-emerald-100' : 'border-slate-200' }} rounded-xl p-4 no-underline">
      <div class="text-[11px] font-bold text-emerald-700 uppercase">Store Logs</div>
      <div class="text-xl font-black text-emerald-700 font-mono mt-1">{{ number_format($stats['store']) }}</div>
    </a>
    <a href="{{ route('admin.logs.index', ['module' => 'POS']) }}" class="bg-white border {{ $module === 'POS' ? 'border-amber-500 ring-2 ring-amber-100' : 'border-slate-200' }} rounded-xl p-4 no-underline">
      <div class="text-[11px] font-bold text-amber-700 uppercase">POS Logs</div>
      <div class="text-xl font-black text-amber-700 font-mono mt-1">{{ number_format($stats['pos']) }}</div>
    </a>
    <div class="bg-white border border-slate-200 rounded-xl p-4">
      <div class="text-[11px] font-bold text-indigo-600 uppercase">Today's Activity</div>
      <div class="text-xl font-black text-indigo-700 font-mono mt-1">{{ number_format($stats['today']) }}</div>
    </div>
  </div>

  <!-- Filters -->
  <form method="GET" action="{{ route('admin.logs.index') }}" class="bg-white border border-slate-200 rounded-2xl p-4 flex flex-wrap items-end gap-3">
    <div>
      <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Module</label>
      <select name="module" class="h-9 px-3 text-xs font-bold border border-slate-300 rounded-lg bg-white">
        <option value="all">All Modules</option>
        <option value="Store" {{ $module === 'Store' ? 'selected' : '' }}>Store</option>
        <option value="POS" {{ $module === 'POS' ? 'selected' : '' }}>POS</option>
        @foreach($modules as $m)
          @if(!in_array($m, ['Store', 'POS']))
            <option value="{{ $m }}" {{ $module === $m ? 'selected' : '' }}>{{ $m }}</option>
          @endif
        @endforeach
      </select>
    </div>
    <div>
      <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Action</label>
      <select name="action" class="h-9 px-3 text-xs font-bold border border-slate-300 rounded-lg bg-white">
        <option value="all">All Actions</option>
        @foreach($actions as $act)
          <option value="{{ $act }}" {{ $action === $act ? 'selected' : '' }}>{{ $act }}</option>
        @endforeach
      </select>
    </div>
    <div>
      <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">From</label>
      <input type="date" name="start_date" value="{{ $startDate }}" class="h-9 px-3 text-xs border border-slate-300 rounded-lg bg-white">
    </div>
    <div>
      <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">To</label>
      <input type="date" name="end_date" value="{{ $endDate }}" class="h-9 px-3 text-xs border border-slate-300 rounded-lg bg-white">
    </div>
    <div class="flex-1 min-w-[200px]">
      <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Search</label>
      <input type="text" name="search" value="{{ $search }}" placeholder="Search reference, user, description..." class="w-full h-9 px-3 text-xs border border-slate-300 rounded-lg bg-white">
    </div>
    <button type="submit" class="h-9 px-4 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer border-0">Filter</button>
    <a href="{{ route('admin.logs.index') }}" class="h-9 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold inline-flex items-center no-underline">Reset</a>
  </form>

  <!-- Logs Table -->
  <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
    <div class="overflow-x-auto">
      <table class="w-full border-collapse text-xs">
        <thead>
          <tr class="bg-slate-100 text-slate-800 text-[11px] uppercase tracking-wider">
            <th class="border border-slate-300 py-2.5 px-3 text-center w-12">SL</th>
            <th class="border border-slate-300 py-2.5 px-3 text-left whitespace-nowrap">Date &amp; Time</th>
            <th class="border border-slate-300 py-2.5 px-3 text-left">Module</th>
            <th class="border border-slate-300 py-2.5 px-3 text-left">Action</th>
            <th class="border border-slate-300 py-2.5 px-3 text-left">Reference</th>
            <th class="border border-slate-300 py-2.5 px-3 text-left">Description</th>
            <th class="border border-slate-300 py-2.5 px-3 text-left min-w-[220px]">Old Data</th>
            <th class="border border-slate-300 py-2.5 px-3 text-left min-w-[220px]">Updated / New Data</th>
            <th class="border border-slate-300 py-2.5 px-3 text-left">User</th>
          </tr>
        </thead>
        <tbody>
          @forelse($logs as $idx => $log)
            <tr class="hover:bg-slate-50/70 align-top">
              <td class="border border-slate-200 py-2 px-3 text-center font-mono font-bold text-slate-500">
                {{ ($logs->currentPage() - 1) * $logs->perPage() + $idx + 1 }}
              </td>
              <td class="border border-slate-200 py-2 px-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                {{ $log->created_at?->format('d M Y, h:i A') }}
              </td>
              <td class="border border-slate-200 py-2 px-3">
                <span class="px-2 py-0.5 rounded font-bold text-[10px] uppercase {{ $log->module === 'Store' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($log->module === 'POS' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200') }}">
                  {{ $log->module }}
                </span>
              </td>
              <td class="border border-slate-200 py-2 px-3 font-mono font-bold text-[11px] text-slate-700">{{ $log->action }}</td>
              <td class="border border-slate-200 py-2 px-3 font-mono font-bold text-indigo-700">{{ $log->reference ?: '-' }}</td>
              <td class="border border-slate-200 py-2 px-3 text-slate-800 font-medium">{{ $log->description }}</td>
              <td class="border border-slate-200 py-2 px-3">
                @if(!empty($log->old_values))
                  <div class="bg-rose-50/70 border border-rose-200 rounded p-1.5 text-[10.5px] font-mono text-rose-900 space-y-0.5 max-h-40 overflow-y-auto">
                    @foreach($log->old_values as $k => $v)
                      <div><strong class="text-rose-700">{{ $k }}:</strong> {{ is_array($v) ? json_encode($v) : $v }}</div>
                    @endforeach
                  </div>
                @else
                  <span class="text-slate-400">-</span>
                @endif
              </td>
              <td class="border border-slate-200 py-2 px-3">
                @if(!empty($log->new_values))
                  <div class="bg-emerald-50/70 border border-emerald-200 rounded p-1.5 text-[10.5px] font-mono text-emerald-900 space-y-0.5 max-h-40 overflow-y-auto">
                    @foreach($log->new_values as $k => $v)
                      <div><strong class="text-emerald-700">{{ $k }}:</strong> {{ is_array($v) ? json_encode($v) : $v }}</div>
                    @endforeach
                  </div>
                @else
                  <span class="text-slate-400">-</span>
                @endif
              </td>
              <td class="border border-slate-200 py-2 px-3 text-slate-700 font-semibold whitespace-nowrap">{{ $log->user_name ?: 'System' }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="9" class="border border-slate-200 py-10 text-center text-slate-400 font-semibold">No activity logs found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if($logs->hasPages())
      <div class="p-3 border-t border-slate-200 bg-slate-50">
        {{ $logs->links() }}
      </div>
    @endif
  </div>
</div>
@endsection
