@extends('admin.layouts.app')

@section('title', 'System Activity Logs - Admin')

@section('content')
<div class="p-3 pms-sm-p-6 pms-space-y-5">
  <!-- Header -->
  <div class="bg-white border pms-border-slate-200 rounded-4 p-3 pms-sm-p-5 d-flex flex-wrap align-items-center justify-content-between pms-gap-3">
    <div>
      <h1 class="pms-text-lg fw-bolder pms-text-slate-900 m-0 d-flex align-items-center gap-2">
        <span class="pms-w-8 pms-h-8 rounded-3 pms-bg-indigo-50 border pms-border-indigo-200 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-sm">
          <i class="fa-solid fa-clock-rotate-left"></i>
        </span>
        System Activity Logs (Store &amp; POS)
      </h1>
      <p class="pms-text-xs pms-text-slate-500 mt-1 m-0">Complete audit trail of Store (Raw Materials, Stocks, Dishes) and POS (KOTs, Updates, Cancellations, Settlements) with Old &amp; Updated data.</p>
    </div>
  </div>

  <!-- KPI Cards -->
  <div class="bs-grid pms-grid-cols-2 pms-lg-grid-cols-4 pms-gap-3-5">
    <a href="{{ route('admin.logs.index', ['module' => 'all']) }}" class="bg-white border {{ $module === 'all' ? 'pms-border-indigo-500 pms-ring-2 pms-ring-indigo-100' : 'pms-border-slate-200' }} rounded-3 p-3 text-decoration-none">
      <div class="pms-text-11px fw-bold pms-text-slate-500 text-uppercase">Total Logs</div>
      <div class="pms-text-xl fw-bolder pms-text-slate-900 font-monospace mt-1">{{ number_format($stats['total']) }}</div>
    </a>
    <a href="{{ route('admin.logs.index', ['module' => 'Store']) }}" class="bg-white border {{ $module === 'Store' ? 'pms-border-emerald-500 pms-ring-2 pms-ring-emerald-100' : 'pms-border-slate-200' }} rounded-3 p-3 text-decoration-none">
      <div class="pms-text-11px fw-bold pms-text-emerald-700 text-uppercase">Store Logs</div>
      <div class="pms-text-xl fw-bolder pms-text-emerald-700 font-monospace mt-1">{{ number_format($stats['store']) }}</div>
    </a>
    <a href="{{ route('admin.logs.index', ['module' => 'POS']) }}" class="bg-white border {{ $module === 'POS' ? 'pms-border-amber-500 pms-ring-2 pms-ring-amber-100' : 'pms-border-slate-200' }} rounded-3 p-3 text-decoration-none">
      <div class="pms-text-11px fw-bold pms-text-amber-700 text-uppercase">POS Logs</div>
      <div class="pms-text-xl fw-bolder pms-text-amber-700 font-monospace mt-1">{{ number_format($stats['pos']) }}</div>
    </a>
    <div class="bg-white border pms-border-slate-200 rounded-3 p-3">
      <div class="pms-text-11px fw-bold pms-text-indigo-600 text-uppercase">Today's Activity</div>
      <div class="pms-text-xl fw-bolder pms-text-indigo-700 font-monospace mt-1">{{ number_format($stats['today']) }}</div>
    </div>
  </div>

  <!-- Filters -->
  <form method="GET" action="{{ route('admin.logs.index') }}" class="bg-white border pms-border-slate-200 rounded-4 p-3 d-flex flex-wrap align-items-end pms-gap-3">
    <div>
      <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Module</label>
      <select name="module" class="pms-h-9 pms-px-3 pms-text-xs fw-bold border pms-border-slate-300 rounded-2 bg-white">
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
      <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Action</label>
      <select name="action" class="pms-h-9 pms-px-3 pms-text-xs fw-bold border pms-border-slate-300 rounded-2 bg-white">
        <option value="all">All Actions</option>
        @foreach($actions as $act)
          <option value="{{ $act }}" {{ $action === $act ? 'selected' : '' }}>{{ $act }}</option>
        @endforeach
      </select>
    </div>
    <div>
      <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">From</label>
      <input type="date" name="start_date" value="{{ $startDate }}" class="pms-h-9 pms-px-3 pms-text-xs border pms-border-slate-300 rounded-2 bg-white">
    </div>
    <div>
      <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">To</label>
      <input type="date" name="end_date" value="{{ $endDate }}" class="pms-h-9 pms-px-3 pms-text-xs border pms-border-slate-300 rounded-2 bg-white">
    </div>
    <div class="pms-flex-1 pms-min-w-200px">
      <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Search</label>
      <input type="text" name="search" value="{{ $search }}" placeholder="Search reference, user, description..." class="w-100 pms-h-9 pms-px-3 pms-text-xs border pms-border-slate-300 rounded-2 bg-white">
    </div>
    <button type="submit" class="pms-h-9 px-3 rounded-2 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold pms-cursor-pointer border-0">Filter</button>
    <a href="{{ route('admin.logs.index') }}" class="pms-h-9 pms-px-3 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 pms-text-xs fw-bold d-inline-flex align-items-center text-decoration-none">Reset</a>
  </form>

  <!-- Logs Table -->
  <div class="bg-white border pms-border-slate-200 rounded-4 overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-100 pms-border-collapse pms-text-xs">
        <thead>
          <tr class="pms-bg-slate-100 pms-text-slate-800 pms-text-11px text-uppercase pms-tracking-wider">
            <th class="border pms-border-slate-300 pms-py-2-5 pms-px-3 text-center pms-w-12">SL</th>
            <th class="border pms-border-slate-300 pms-py-2-5 pms-px-3 text-start text-nowrap">Date &amp; Time</th>
            <th class="border pms-border-slate-300 pms-py-2-5 pms-px-3 text-start">Module</th>
            <th class="border pms-border-slate-300 pms-py-2-5 pms-px-3 text-start">Action</th>
            <th class="border pms-border-slate-300 pms-py-2-5 pms-px-3 text-start">Reference</th>
            <th class="border pms-border-slate-300 pms-py-2-5 pms-px-3 text-start">Description</th>
            <th class="border pms-border-slate-300 pms-py-2-5 pms-px-3 text-start pms-min-w-220px">Old Data</th>
            <th class="border pms-border-slate-300 pms-py-2-5 pms-px-3 text-start pms-min-w-220px">Updated / New Data</th>
            <th class="border pms-border-slate-300 pms-py-2-5 pms-px-3 text-start">User</th>
          </tr>
        </thead>
        <tbody>
          @forelse($logs as $idx => $log)
            <tr class="pms-hover-bg-slate-50-70 align-top">
              <td class="border pms-border-slate-200 py-2 pms-px-3 text-center font-monospace fw-bold pms-text-slate-500">
                {{ ($logs->currentPage() - 1) * $logs->perPage() + $idx + 1 }}
              </td>
              <td class="border pms-border-slate-200 py-2 pms-px-3 font-monospace pms-text-11px pms-text-slate-600 text-nowrap">
                {{ $log->created_at?->format('d M Y, h:i A') }}
              </td>
              <td class="border pms-border-slate-200 py-2 pms-px-3">
                <span class="px-2 pms-py-0-5 rounded-1 fw-bold pms-text-10px text-uppercase {{ $log->module === 'Store' ? 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200' : ($log->module === 'POS' ? 'pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200' : 'pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200') }}">
                  {{ $log->module }}
                </span>
              </td>
              <td class="border pms-border-slate-200 py-2 pms-px-3 font-monospace fw-bold pms-text-11px pms-text-slate-700">{{ $log->action }}</td>
              <td class="border pms-border-slate-200 py-2 pms-px-3 font-monospace fw-bold pms-text-indigo-700">{{ $log->reference ?: '-' }}</td>
              <td class="border pms-border-slate-200 py-2 pms-px-3 pms-text-slate-800 fw-medium">{{ $log->description }}</td>
              <td class="border pms-border-slate-200 py-2 pms-px-3">
                @if(!empty($log->old_values))
                  <div class="pms-bg-rose-50-70 border pms-border-rose-200 rounded-1 pms-p-1-5 pms-text-10-5px font-monospace pms-text-rose-900 pms-space-y-0-5 pms-max-h-40 overflow-y-auto">
                    @foreach($log->old_values as $k => $v)
                      <div><strong class="pms-text-rose-700">{{ $k }}:</strong> {{ is_array($v) ? json_encode($v) : $v }}</div>
                    @endforeach
                  </div>
                @else
                  <span class="pms-text-slate-400">-</span>
                @endif
              </td>
              <td class="border pms-border-slate-200 py-2 pms-px-3">
                @if(!empty($log->new_values))
                  <div class="pms-bg-emerald-50-70 border pms-border-emerald-200 rounded-1 pms-p-1-5 pms-text-10-5px font-monospace pms-text-emerald-900 pms-space-y-0-5 pms-max-h-40 overflow-y-auto">
                    @foreach($log->new_values as $k => $v)
                      <div><strong class="pms-text-emerald-700">{{ $k }}:</strong> {{ is_array($v) ? json_encode($v) : $v }}</div>
                    @endforeach
                  </div>
                @else
                  <span class="pms-text-slate-400">-</span>
                @endif
              </td>
              <td class="border pms-border-slate-200 py-2 pms-px-3 pms-text-slate-700 fw-semibold text-nowrap">{{ $log->user_name ?: 'System' }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="9" class="border pms-border-slate-200 pms-py-10 text-center pms-text-slate-400 fw-semibold">No activity logs found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if($logs->hasPages())
      <div class="pms-p-3 border-top pms-border-slate-200 pms-bg-slate-50">
        {{ $logs->links() }}
      </div>
    @endif
  </div>
</div>
@endsection
