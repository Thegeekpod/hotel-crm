@extends('frontoffice.layouts.app')

@section('title', 'Staff Activity Logs - Hotel Sagar Sonnet')

@section('content')
<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 mx-auto d-flex flex-column gap-3 pms-page-container">

    <!-- Header Banner -->
    <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white rounded-4 pms-px-5 py-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3 shadow-sm">
      <div class="d-flex align-items-center pms-gap-3">
        <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-white-15 d-flex align-items-center justify-content-center flex-shrink-0">
          <i class="fa-solid fa-clipboard-list pms-text-base pms-text-amber-300"></i>
        </div>
        <div>
          <h1 class="m-0 pms-text-base pms-sm-text-lg fw-bolder pms-tracking-wide text-white">Staff Activity &amp; Audit Logs</h1>
          <div class="pms-text-11px pms-text-indigo-100 fw-medium">
            Every operation tracked by Staff Name, Module, Date &amp; Time (Zero User IDs stored)
          </div>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2 align-self-start align-self-sm-auto">
        <button type="button" onclick="exportFilteredLogsExcel()"
           class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3-5 py-2 rounded-3 pms-bg-emerald-500 pms-hover-bg-emerald-600 text-white pms-text-xs fw-bolder shadow-sm pms-transition-colors pms-cursor-pointer border-0">
          <i class="fa-solid fa-file-excel"></i> Export Excel
        </button>
      </div>
    </div>

    <!-- Summary KPI Strip -->
    <div class="bs-grid pms-grid-cols-2 pms-lg-grid-cols-4 pms-gap-3">
      <div class="bg-white border pms-border-slate-200 rounded-3 pms-p-3-5 shadow-sm">
        <div class="pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider">Total Operations</div>
        <div class="pms-text-xl fw-bolder pms-text-indigo-700 mt-1 font-monospace">{{ number_format($totalLogs) }}</div>
      </div>
      <div class="bg-white border pms-border-slate-200 rounded-3 pms-p-3-5 shadow-sm">
        <div class="pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider">Active Staff</div>
        <div class="pms-text-xl fw-bolder pms-text-emerald-700 mt-1 font-monospace">{{ number_format($activeStaffCount) }}</div>
      </div>
      <div class="bg-white border pms-border-slate-200 rounded-3 pms-p-3-5 shadow-sm">
        <div class="pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider">Front Office Ops</div>
        <div class="pms-text-xl fw-bolder pms-text-sky-700 mt-1 font-monospace">{{ number_format($frontOfficeLogsCount) }}</div>
      </div>
      <div class="bg-white border pms-border-slate-200 rounded-3 pms-p-3-5 shadow-sm">
        <div class="pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider">POS Operations</div>
        <div class="pms-text-xl fw-bolder pms-text-amber-700 mt-1 font-monospace">{{ number_format($posLogsCount) }}</div>
      </div>
    </div>

    <!-- Filter Bar -->
    <form id="logs-filter-form" method="GET" action="{{ route('logs.index') }}" class="bg-white border pms-border-slate-200 rounded-4 p-3 shadow-sm">
      <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-lg-grid-cols-6 pms-gap-3 align-items-end">
        <div>
          <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">From Date</label>
          <input type="date" name="from_date" value="{{ $fromDate }}" class="pms-input-field w-100 pms-text-xs font-monospace">
        </div>
        <div>
          <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">To Date</label>
          <input type="date" name="to_date" value="{{ $toDate }}" class="pms-input-field w-100 pms-text-xs font-monospace">
        </div>
        <div>
          <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">Staff Name</label>
          <select name="staff_name" class="pms-input-field w-100 pms-text-xs fw-semibold">
            <option value="">-- All Staff --</option>
            @foreach($staffNames as $sn)
              <option value="{{ $sn }}" {{ $staffName === $sn ? 'selected' : '' }}>{{ $sn }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">Operation Module</label>
          <select name="module" class="pms-input-field w-100 pms-text-xs fw-semibold">
            <option value="">-- All Modules --</option>
            @foreach($modules as $mKey => $mLabel)
              <option value="{{ $mKey }}" {{ $module === $mKey ? 'selected' : '' }}>{{ $mLabel }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">Search</label>
          <input type="text" name="search" value="{{ $search }}" placeholder="Ref ID, Room #, Guest, Action..." class="pms-input-field w-100 pms-text-xs">
        </div>
        <div class="d-flex align-items-center gap-2">
          <label class="d-inline-flex align-items-center pms-gap-1-5 pms-text-11px fw-bold pms-text-slate-700 pms-cursor-pointer flex-shrink-0">
            <input type="checkbox" name="all_dates" value="1" {{ $allDates ? 'checked' : '' }} class="pms-accent-indigo-600">
            <span>All Dates</span>
          </label>
          <button type="submit" class="pms-flex-1 pms-h-9 pms-px-3 rounded-2 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold pms-cursor-pointer border-0">
            <i class="fa-solid fa-filter me-1"></i> Filter
          </button>
          <a href="{{ route('logs.index') }}" class="pms-h-9 pms-px-3 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 pms-text-xs fw-bold d-inline-flex align-items-center text-decoration-none">
            Reset
          </a>
        </div>
      </div>
    </form>

    <!-- Logs Table -->
    <div class="bg-white border pms-border-slate-200 rounded-4 shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-100 pms-border-collapse pms-text-xs">
          <thead>
            <tr class="pms-bg-slate-100 pms-text-slate-700 border-bottom pms-border-slate-200">
              <th class="pms-px-3 pms-py-2-5 text-center border-end pms-border-slate-200 pms-w-12 fw-bolder">SL</th>
              <th class="pms-px-3 pms-py-2-5 text-start border-end pms-border-slate-200 fw-bolder text-nowrap">Date &amp; Time</th>
              <th class="pms-px-3 pms-py-2-5 text-start border-end pms-border-slate-200 fw-bolder text-nowrap">Staff Name</th>
              <th class="pms-px-3 pms-py-2-5 text-start border-end pms-border-slate-200 fw-bolder text-nowrap">Module</th>
              <th class="pms-px-3 pms-py-2-5 text-start border-end pms-border-slate-200 fw-bolder">Operation / Action</th>
              <th class="pms-px-3 pms-py-2-5 text-start border-end pms-border-slate-200 fw-bolder text-nowrap">Ref / Folio / KOT</th>
              <th class="pms-px-3 pms-py-2-5 text-center border-end pms-border-slate-200 fw-bolder text-nowrap">Room</th>
              <th class="pms-px-3 pms-py-2-5 text-start border-end pms-border-slate-200 fw-bolder">Guest</th>
              <th class="pms-px-3 pms-py-2-5 text-end border-end pms-border-slate-200 fw-bolder text-nowrap">Amount</th>
              <th class="pms-px-3 pms-py-2-5 text-start border-end pms-border-slate-200 fw-bolder">Details</th>
              <th class="pms-px-3 pms-py-2-5 text-center fw-bolder pms-w-20">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($logs as $idx => $log)
              @php
                $badgeStyle = match($log->module) {
                  'arrivals'       => 'pms-bg-sky-50 pms-text-sky-700 pms-border-sky-200',
                  'room_assign'    => 'pms-bg-indigo-50 pms-text-indigo-700 pms-border-indigo-200',
                  'checkin'        => 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200',
                  'add_guest'      => 'pms-bg-teal-50 pms-text-teal-700 pms-border-teal-200',
                  'extra_services' => 'pms-bg-cyan-50 pms-text-cyan-700 pms-border-cyan-200',
                  'extended_date'  => 'pms-bg-amber-50 pms-text-amber-800 pms-border-amber-200',
                  'pos'            => 'pms-bg-orange-50 pms-text-orange-700 pms-border-orange-200',
                  'settlement'     => 'pms-bg-purple-50 pms-text-purple-700 pms-border-purple-200',
                  'guest_edit'     => 'pms-bg-slate-100 pms-text-slate-700 pms-border-slate-300',
                  'checkout'       => 'pms-bg-rose-50 pms-text-rose-700 pms-border-rose-200',
                  default          => 'pms-bg-slate-100 pms-text-slate-700 pms-border-slate-200',
                };
              @endphp
              <tr class="border-bottom pms-border-slate-200 pms-hover-bg-slate-50-70">
                <td class="pms-px-3 py-2 text-center font-monospace fw-bold pms-text-slate-500 border-end pms-border-slate-200">{{ $logs->firstItem() + $idx }}</td>
                <td class="pms-px-3 py-2 font-monospace pms-text-11px pms-text-slate-700 border-end pms-border-slate-200 text-nowrap">
                  {{ $log->logged_at ? $log->logged_at->format('d M Y, h:i A') : '-' }}
                </td>
                <td class="pms-px-3 py-2 fw-bold pms-text-indigo-900 border-end pms-border-slate-200 text-nowrap">
                  <span class="d-inline-flex align-items-center pms-gap-1-5">
                    <span class="pms-w-2 pms-h-2 rounded-pill pms-bg-indigo-500"></span>
                    {{ $log->staff_name }}
                  </span>
                </td>
                <td class="pms-px-3 py-2 border-end pms-border-slate-200 text-nowrap">
                  <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bolder border {{ $badgeStyle }}">
                    {{ $modules[$log->module] ?? ucfirst(str_replace('_', ' ', $log->module)) }}
                  </span>
                </td>
                <td class="pms-px-3 py-2 fw-bold pms-text-slate-800 border-end pms-border-slate-200">{{ $log->action }}</td>
                <td class="pms-px-3 py-2 font-monospace pms-text-11px pms-text-slate-700 border-end pms-border-slate-200 text-nowrap">{{ $log->reference_no ?: '-' }}</td>
                <td class="pms-px-3 py-2 text-center font-monospace fw-bold pms-text-slate-800 border-end pms-border-slate-200 text-nowrap">{{ $log->room_number ? 'R' . $log->room_number : '-' }}</td>
                <td class="pms-px-3 py-2 fw-semibold pms-text-slate-700 border-end pms-border-slate-200">{{ $log->guest_name ?: '-' }}</td>
                <td class="pms-px-3 py-2 text-end font-monospace fw-bold pms-text-emerald-700 border-end pms-border-slate-200 text-nowrap">
                  {{ $log->amount !== null ? '₹ ' . number_format((float)$log->amount, 2) : '-' }}
                </td>
                <td class="pms-px-3 py-2 pms-text-11px pms-text-slate-600 border-end pms-border-slate-200 pms-max-w-240px text-truncate" title="{{ $log->details ?: '-' }}">{{ $log->details ?: '-' }}</td>
                <td class="pms-px-3 py-2 text-center text-nowrap">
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
                          class="pms-px-2-5 py-1 rounded-2 pms-bg-indigo-50 pms-hover-bg-indigo-100 border pms-border-indigo-200 pms-text-indigo-700 pms-text-11px fw-bold d-inline-flex align-items-center gap-1 pms-cursor-pointer">
                    <i class="fa-solid fa-eye pms-text-10px"></i> View
                  </button>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="11" class="px-3 pms-py-10 text-center pms-text-slate-400 fw-bold">
                  No staff activity logs found for the selected filter.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($logs->hasPages())
        <div class="px-3 pms-py-3 pms-bg-slate-50 border-top pms-border-slate-200">
          {{ $logs->links() }}
        </div>
      @endif
    </div>

  </div>
</main>

<!-- Log Full Details Modal -->
<div id="log-view-modal" onclick="if (event.target === this) closeLogDetailModal()" class="d-none position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs align-items-center justify-content-center p-3">
  <div class="bg-white rounded-4 border pms-border-slate-200 shadow-lg w-100 pms-max-w-lg overflow-hidden">
    <div class="px-4 pms-py-3-5 pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center gap-2">
        <i class="fa-solid fa-clipboard-list pms-text-amber-300"></i>
        <h3 class="pms-text-sm fw-bolder m-0 text-white">Activity Log Details <span id="lvm-id" class="font-monospace pms-text-indigo-200 pms-text-xs ms-1"></span></h3>
      </div>
      <button type="button" onclick="closeLogDetailModal()" class="pms-w-7 pms-h-7 rounded-2 pms-bg-white-15 pms-hover-bg-white-25 text-white border-0 pms-cursor-pointer d-flex align-items-center justify-content-center pms-text-sm fw-bold">&times;</button>
    </div>

    <div class="p-4 pms-space-y-3 pms-text-xs">
      <div class="bs-grid pms-grid-cols-2 gap-3">
        <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 p-2">
          <div class="pms-text-10px fw-bolder pms-text-slate-400 text-uppercase">Date &amp; Time</div>
          <div id="lvm-time" class="font-monospace fw-bold pms-text-slate-800 pms-mt-0-5">-</div>
        </div>
        <div class="pms-bg-indigo-50-70 border pms-border-indigo-200 rounded-3 p-2">
          <div class="pms-text-10px fw-bolder pms-text-indigo-500 text-uppercase">Performed By (Staff)</div>
          <div id="lvm-staff" class="fw-bolder pms-text-indigo-900 pms-mt-0-5">-</div>
        </div>
      </div>

      <div class="bs-grid pms-grid-cols-2 gap-3">
        <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 p-2">
          <div class="pms-text-10px fw-bolder pms-text-slate-400 text-uppercase">Module</div>
          <div id="lvm-module" class="fw-bolder pms-text-slate-800 pms-mt-0-5">-</div>
        </div>
        <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 p-2">
          <div class="pms-text-10px fw-bolder pms-text-slate-400 text-uppercase">Operation / Action</div>
          <div id="lvm-action" class="fw-bolder pms-text-slate-800 pms-mt-0-5">-</div>
        </div>
      </div>

      <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-4 gap-2">
        <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 p-2">
          <div class="pms-text-10px fw-bolder pms-text-slate-400 text-uppercase">Ref / Folio / KOT</div>
          <div id="lvm-ref" class="font-monospace fw-bold pms-text-slate-800 pms-mt-0-5 text-break">-</div>
        </div>
        <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 p-2">
          <div class="pms-text-10px fw-bolder pms-text-slate-400 text-uppercase">Room</div>
          <div id="lvm-room" class="font-monospace fw-bold pms-text-slate-800 pms-mt-0-5">-</div>
        </div>
        <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 p-2">
          <div class="pms-text-10px fw-bolder pms-text-slate-400 text-uppercase">Guest</div>
          <div id="lvm-guest" class="fw-bold pms-text-slate-800 pms-mt-0-5">-</div>
        </div>
        <div class="pms-bg-emerald-50-70 border pms-border-emerald-200 rounded-3 p-2">
          <div class="pms-text-10px fw-bolder pms-text-emerald-700 text-uppercase">Amount</div>
          <div id="lvm-amount" class="font-monospace fw-bolder pms-text-emerald-800 pms-mt-0-5">-</div>
        </div>
      </div>

      <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 p-3">
        <div class="pms-text-10px fw-bolder pms-text-slate-400 text-uppercase mb-1">Full Operation Details</div>
        <pre id="lvm-details" class="m-0 pms-text-xs fw-semibold pms-text-slate-700 lh-base" style="white-space: pre-wrap; word-break: break-word; font-family: inherit;">-</pre>
      </div>
    </div>

    <div class="px-4 py-3 pms-bg-slate-50 border-top pms-border-slate-200 d-flex justify-content-end">
      <button type="button" onclick="closeLogDetailModal()" class="pms-h-9 px-3 rounded-3 bg-white pms-hover-bg-slate-100 border pms-border-slate-300 pms-text-slate-700 pms-text-xs fw-bold pms-cursor-pointer">Close</button>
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
      modal.classList.remove('d-none');
      modal.classList.add('d-flex');
    }
  }

  function closeLogDetailModal() {
    const modal = document.getElementById('log-view-modal');
    if (modal) {
      modal.classList.add('d-none');
      modal.classList.remove('d-flex');
    }
  }
</script>
@endpush
