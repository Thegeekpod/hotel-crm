@extends('frontoffice.layouts.app')

@section('title', 'Staff Activity Logs - Hotel Sagar Sonnet')

@section('content')
<main class="flex-1 w-full p-3 sm:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full mx-auto flex flex-col gap-4 pms-page-container">

    <!-- Header Banner -->
    <div class="bg-linear-to-r from-indigo-600 to-indigo-700 text-white rounded-2xl px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
          <i class="fa-solid fa-clipboard-list text-base text-amber-300"></i>
        </div>
        <div>
          <h1 class="m-0 text-base sm:text-lg font-black tracking-wide text-white">Staff Activity &amp; Audit Logs</h1>
          <div class="text-[11px] text-indigo-100 font-medium">
            Every operation tracked by Staff Name, Module, Date &amp; Time (Zero User IDs stored)
          </div>
        </div>
      </div>

      <div class="flex items-center gap-2 self-start sm:self-auto">
        <button type="button" onclick="exportFilteredLogsExcel()"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold shadow-xs transition-colors cursor-pointer border-0">
          <i class="fa-solid fa-file-excel"></i> Export Excel
        </button>
      </div>
    </div>

    <!-- Summary KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="bg-white border border-slate-200 rounded-xl p-3.5 shadow-2xs">
        <div class="text-[10px] font-black text-slate-500 uppercase tracking-wider">Total Operations</div>
        <div class="text-xl font-black text-indigo-700 mt-1 font-mono">{{ number_format($totalLogs) }}</div>
      </div>
      <div class="bg-white border border-slate-200 rounded-xl p-3.5 shadow-2xs">
        <div class="text-[10px] font-black text-slate-500 uppercase tracking-wider">Active Staff</div>
        <div class="text-xl font-black text-emerald-700 mt-1 font-mono">{{ number_format($activeStaffCount) }}</div>
      </div>
      <div class="bg-white border border-slate-200 rounded-xl p-3.5 shadow-2xs">
        <div class="text-[10px] font-black text-slate-500 uppercase tracking-wider">Front Office Ops</div>
        <div class="text-xl font-black text-sky-700 mt-1 font-mono">{{ number_format($frontOfficeLogsCount) }}</div>
      </div>
      <div class="bg-white border border-slate-200 rounded-xl p-3.5 shadow-2xs">
        <div class="text-[10px] font-black text-slate-500 uppercase tracking-wider">POS Operations</div>
        <div class="text-xl font-black text-amber-700 mt-1 font-mono">{{ number_format($posLogsCount) }}</div>
      </div>
    </div>

    <!-- Filter Bar -->
    <form id="logs-filter-form" method="GET" action="{{ route('logs.index') }}" class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        <div>
          <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">From Date</label>
          <input type="date" name="from_date" value="{{ $fromDate }}" class="pms-input-field w-full text-xs font-mono">
        </div>
        <div>
          <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">To Date</label>
          <input type="date" name="to_date" value="{{ $toDate }}" class="pms-input-field w-full text-xs font-mono">
        </div>
        <div>
          <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Staff Name</label>
          <select name="staff_name" class="pms-input-field w-full text-xs font-semibold">
            <option value="">-- All Staff --</option>
            @foreach($staffNames as $sn)
              <option value="{{ $sn }}" {{ $staffName === $sn ? 'selected' : '' }}>{{ $sn }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Operation Module</label>
          <select name="module" class="pms-input-field w-full text-xs font-semibold">
            <option value="">-- All Modules --</option>
            @foreach($modules as $mKey => $mLabel)
              <option value="{{ $mKey }}" {{ $module === $mKey ? 'selected' : '' }}>{{ $mLabel }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Search</label>
          <input type="text" name="search" value="{{ $search }}" placeholder="Ref ID, Room #, Guest, Action..." class="pms-input-field w-full text-xs">
        </div>
        <div class="flex items-center gap-2">
          <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-slate-700 cursor-pointer shrink-0">
            <input type="checkbox" name="all_dates" value="1" {{ $allDates ? 'checked' : '' }} class="accent-indigo-600">
            <span>All Dates</span>
          </label>
          <button type="submit" class="flex-1 h-9 px-3 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold cursor-pointer border-0">
            <i class="fa-solid fa-filter mr-1"></i> Filter
          </button>
          <a href="{{ route('logs.index') }}" class="h-9 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold inline-flex items-center no-underline">
            Reset
          </a>
        </div>
      </div>
    </form>

    <!-- Logs Table -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full border-collapse text-xs">
          <thead>
            <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
              <th class="px-3 py-2.5 text-center border-r border-slate-200 w-12 font-black">SL</th>
              <th class="px-3 py-2.5 text-left border-r border-slate-200 font-black whitespace-nowrap">Date &amp; Time</th>
              <th class="px-3 py-2.5 text-left border-r border-slate-200 font-black whitespace-nowrap">Staff Name</th>
              <th class="px-3 py-2.5 text-left border-r border-slate-200 font-black whitespace-nowrap">Module</th>
              <th class="px-3 py-2.5 text-left border-r border-slate-200 font-black">Operation / Action</th>
              <th class="px-3 py-2.5 text-left border-r border-slate-200 font-black whitespace-nowrap">Ref / Folio / KOT</th>
              <th class="px-3 py-2.5 text-center border-r border-slate-200 font-black whitespace-nowrap">Room</th>
              <th class="px-3 py-2.5 text-left border-r border-slate-200 font-black">Guest</th>
              <th class="px-3 py-2.5 text-right border-r border-slate-200 font-black whitespace-nowrap">Amount</th>
              <th class="px-3 py-2.5 text-left border-r border-slate-200 font-black">Details</th>
              <th class="px-3 py-2.5 text-center font-black w-20">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($logs as $idx => $log)
              @php
                $badgeStyle = match($log->module) {
                  'arrivals'       => 'bg-sky-50 text-sky-700 border-sky-200',
                  'room_assign'    => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                  'checkin'        => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                  'add_guest'      => 'bg-teal-50 text-teal-700 border-teal-200',
                  'extra_services' => 'bg-cyan-50 text-cyan-700 border-cyan-200',
                  'extended_date'  => 'bg-amber-50 text-amber-800 border-amber-200',
                  'pos'            => 'bg-orange-50 text-orange-700 border-orange-200',
                  'settlement'     => 'bg-purple-50 text-purple-700 border-purple-200',
                  'guest_edit'     => 'bg-slate-100 text-slate-700 border-slate-300',
                  'checkout'       => 'bg-rose-50 text-rose-700 border-rose-200',
                  default          => 'bg-slate-100 text-slate-700 border-slate-200',
                };
              @endphp
              <tr class="border-b border-slate-200 hover:bg-slate-50/70">
                <td class="px-3 py-2 text-center font-mono font-bold text-slate-500 border-r border-slate-200">{{ $logs->firstItem() + $idx }}</td>
                <td class="px-3 py-2 font-mono text-[11px] text-slate-700 border-r border-slate-200 whitespace-nowrap">
                  {{ $log->logged_at ? $log->logged_at->format('d M Y, h:i A') : '-' }}
                </td>
                <td class="px-3 py-2 font-extrabold text-indigo-900 border-r border-slate-200 whitespace-nowrap">
                  <span class="inline-flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                    {{ $log->staff_name }}
                  </span>
                </td>
                <td class="px-3 py-2 border-r border-slate-200 whitespace-nowrap">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-black border {{ $badgeStyle }}">
                    {{ $modules[$log->module] ?? ucfirst(str_replace('_', ' ', $log->module)) }}
                  </span>
                </td>
                <td class="px-3 py-2 font-bold text-slate-800 border-r border-slate-200">{{ $log->action }}</td>
                <td class="px-3 py-2 font-mono text-[11px] text-slate-700 border-r border-slate-200 whitespace-nowrap">{{ $log->reference_no ?: '-' }}</td>
                <td class="px-3 py-2 text-center font-mono font-bold text-slate-800 border-r border-slate-200 whitespace-nowrap">{{ $log->room_number ? 'R' . $log->room_number : '-' }}</td>
                <td class="px-3 py-2 font-semibold text-slate-700 border-r border-slate-200">{{ $log->guest_name ?: '-' }}</td>
                <td class="px-3 py-2 text-right font-mono font-bold text-emerald-700 border-r border-slate-200 whitespace-nowrap">
                  {{ $log->amount !== null ? '₹ ' . number_format((float)$log->amount, 2) : '-' }}
                </td>
                <td class="px-3 py-2 text-[11px] text-slate-600 border-r border-slate-200 max-w-[240px] truncate" title="{{ $log->details ?: '-' }}">{{ $log->details ?: '-' }}</td>
                <td class="px-3 py-2 text-center whitespace-nowrap">
                  @php
                    $logPayload = [
                      'id' => $log->id,
                      'logged_at' => $log->logged_at ? $log->logged_at->format('d M Y, h:i:s A') : '-',
                      'staff_name' => $log->staff_name,
                      'module' => $modules[$log->module] ?? ucfirst(str_replace('_', ' ', $log->module)),
                      'action' => $log->action,
                      'reference_no' => $log->reference_no ?: '-',
                      'room_number' => $log->room_number ? ('R' . $log->room_number) : '-',
                      'guest_name' => $log->guest_name ?: '-',
                      'amount' => $log->amount !== null ? ('₹ ' . number_format((float)$log->amount, 2)) : '-',
                      'details' => $log->details ?: '-',
                    ];
                  @endphp
                  <button type="button"
                          data-log='@json($logPayload)'
                          onclick="openLogDetailModal(this)"
                          class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer">
                    <i class="fa-solid fa-eye text-[10px]"></i> View
                  </button>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="11" class="px-4 py-10 text-center text-slate-400 font-bold">
                  No staff activity logs found for the selected filter.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($logs->hasPages())
        <div class="px-4 py-3 bg-slate-50 border-t border-slate-200">
          {{ $logs->links() }}
        </div>
      @endif
    </div>

  </div>
</main>

<!-- Log Full Details Modal -->
<div id="log-view-modal" onclick="if (event.target === this) closeLogDetailModal()" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs items-center justify-center p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
    <div class="px-5 py-3.5 bg-linear-to-r from-indigo-600 to-indigo-700 text-white flex items-center justify-between">
      <div class="flex items-center gap-2">
        <i class="fa-solid fa-clipboard-list text-amber-300"></i>
        <h3 class="text-sm font-black m-0">Activity Log Details <span id="lvm-id" class="font-mono text-indigo-200 text-xs ml-1"></span></h3>
      </div>
      <button type="button" onclick="closeLogDetailModal()" class="w-7 h-7 rounded-lg bg-white/15 hover:bg-white/25 text-white border-0 cursor-pointer flex items-center justify-center text-sm font-bold">&times;</button>
    </div>

    <div class="p-5 space-y-3 text-xs">
      <div class="grid grid-cols-2 gap-3">
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5">
          <div class="text-[10px] font-black text-slate-400 uppercase">Date &amp; Time</div>
          <div id="lvm-time" class="font-mono font-bold text-slate-800 mt-0.5">-</div>
        </div>
        <div class="bg-indigo-50/70 border border-indigo-200 rounded-xl p-2.5">
          <div class="text-[10px] font-black text-indigo-500 uppercase">Performed By (Staff)</div>
          <div id="lvm-staff" class="font-black text-indigo-900 mt-0.5">-</div>
        </div>
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5">
          <div class="text-[10px] font-black text-slate-400 uppercase">Module</div>
          <div id="lvm-module" class="font-extrabold text-slate-800 mt-0.5">-</div>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5">
          <div class="text-[10px] font-black text-slate-400 uppercase">Operation / Action</div>
          <div id="lvm-action" class="font-extrabold text-slate-800 mt-0.5">-</div>
        </div>
      </div>

      <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5">
          <div class="text-[10px] font-black text-slate-400 uppercase">Ref / Folio / KOT</div>
          <div id="lvm-ref" class="font-mono font-bold text-slate-800 mt-0.5 break-all">-</div>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5">
          <div class="text-[10px] font-black text-slate-400 uppercase">Room</div>
          <div id="lvm-room" class="font-mono font-bold text-slate-800 mt-0.5">-</div>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5">
          <div class="text-[10px] font-black text-slate-400 uppercase">Guest</div>
          <div id="lvm-guest" class="font-bold text-slate-800 mt-0.5">-</div>
        </div>
        <div class="bg-emerald-50/70 border border-emerald-200 rounded-xl p-2.5">
          <div class="text-[10px] font-black text-emerald-700 uppercase">Amount</div>
          <div id="lvm-amount" class="font-mono font-black text-emerald-800 mt-0.5">-</div>
        </div>
      </div>

      <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
        <div class="text-[10px] font-black text-slate-400 uppercase mb-1">Full Operation Details</div>
        <pre id="lvm-details" class="m-0 whitespace-pre-wrap break-words font-sans text-xs font-semibold text-slate-700 leading-relaxed">-</pre>
      </div>
    </div>

    <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex justify-end">
      <button type="button" onclick="closeLogDetailModal()" class="h-9 px-4 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-xs font-bold cursor-pointer">Close</button>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  function exportFilteredLogsExcel() {
    const form = document.getElementById('logs-filter-form');
    const baseUrl = "{{ route('logs.export') }}";
    if (!form) {
      window.location.href = baseUrl;
      return;
    }
    const params = new URLSearchParams(new FormData(form)).toString();
    window.location.href = params ? `${baseUrl}?${params}` : baseUrl;
  }

  function openLogDetailModal(btn) {
    let data = {};
    try {
      data = JSON.parse(btn.getAttribute('data-log') || '{}');
    } catch (e) {}

    document.getElementById('lvm-id').textContent = data.id ? `#${data.id}` : '';
    document.getElementById('lvm-time').textContent = data.logged_at || '-';
    document.getElementById('lvm-staff').textContent = data.staff_name || '-';
    document.getElementById('lvm-module').textContent = data.module || '-';
    document.getElementById('lvm-action').textContent = data.action || '-';
    document.getElementById('lvm-ref').textContent = data.reference_no || '-';
    document.getElementById('lvm-room').textContent = data.room_number || '-';
    document.getElementById('lvm-guest').textContent = data.guest_name || '-';
    document.getElementById('lvm-amount').textContent = data.amount || '-';

    let detailsText = data.details || '-';
    try {
      if (detailsText.startsWith('{') || detailsText.startsWith('[')) {
        detailsText = JSON.stringify(JSON.parse(detailsText), null, 2);
      }
    } catch (e) {}
    document.getElementById('lvm-details').textContent = detailsText;

    const modal = document.getElementById('log-view-modal');
    if (modal) {
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    }
  }

  function closeLogDetailModal() {
    const modal = document.getElementById('log-view-modal');
    if (modal) {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }
  }
</script>
@endpush
