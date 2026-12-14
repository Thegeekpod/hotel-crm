@extends('frontoffice.layouts.app')

@section('title', ($payload['title'] ?? 'Directory') . ' - Hotel Sagar Sonnet CRM / PMS')

@section('content')
@php
  $viewMode = $payload['view_mode'] ?? 'room';
  $items = $payload['items'] ?? [];
  $counts = $payload['counts'] ?? [];
  $title = $payload['title'] ?? 'Live Directory';
  $subtitle = $payload['subtitle'] ?? '';

  $tabs = [
    ['key' => 'occupancy', 'label' => 'All Rooms', 'icon' => 'fa-chart-pie', 'count' => $counts['total_rooms'] ?? 0],
    ['key' => 'occupied', 'label' => 'Occupied', 'icon' => 'fa-bed', 'count' => $counts['physical_occupied'] ?? 0],
    ['key' => 'dirty', 'label' => 'Dirty', 'icon' => 'fa-hand-sparkles', 'count' => $counts['dirty'] ?? 0],
    ['key' => 'blocked', 'label' => 'Blocked', 'icon' => 'fa-ban', 'count' => $counts['blocked'] ?? 0],
    ['key' => 'arrival_hold', 'label' => 'Arrivals Hold', 'icon' => 'fa-clock', 'count' => $counts['arrival_hold'] ?? 0],
    ['key' => 'checked_in', 'label' => "Today's In", 'icon' => 'fa-arrow-right-to-bracket', 'count' => $counts['checked_in'] ?? 0],
    ['key' => 'checked_out', 'label' => "Today's Out", 'icon' => 'fa-arrow-right-from-bracket', 'count' => $counts['checked_out'] ?? 0],
    ['key' => 'total_pax', 'label' => 'Total Pax', 'icon' => 'fa-users', 'count' => $counts['total_pax'] ?? 0],
  ];
@endphp

<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column pms-gap-3-5 pms-main-viewport">
  <div class="w-100 d-flex flex-column pms-gap-3-5 pms-page-container">

    <!-- Top Header & Filters -->
    <div class="bg-white border pms-border-slate-200 rounded-3 p-3 d-flex flex-column pms-gap-3">
      <!-- Row 1: Title & Room Rack -->
      <div class="d-flex align-items-center justify-content-between pms-gap-3">
        <div class="d-flex align-items-center pms-gap-3 pms-min-w-0">
          <a href="{{ route('frontoffice.dashboard', ['date' => $selectedDate]) }}"
             class="pms-w-9 pms-h-9 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center pms-transition-colors flex-shrink-0"
             title="Back to Front Office Dashboard">
            <i class="fa-solid fa-arrow-left pms-text-xs"></i>
          </a>
          <div class="pms-min-w-0">
            <div class="d-flex align-items-center gap-2">
              <h1 class="pms-text-sm pms-sm-text-base pms-md-text-lg fw-bold pms-text-slate-900 m-0 pms-tracking-tight text-truncate">{{ $title }}</h1>
              <span class="px-2 pms-py-0-5 rounded-1 pms-bg-slate-100 pms-text-slate-700 border pms-border-slate-200 pms-text-xs font-monospace fw-bold flex-shrink-0">
                <span id="dir-showing-count">{{ count($items) }}</span>
              </span>
            </div>
            <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5 m-0 text-truncate">{{ $subtitle }}</p>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0">
          <a id="dir-export-excel-btn"
             href="{{ route('frontoffice.directory', ['type' => $type, 'date' => $selectedDate, 'end_date' => $endDate ?? $selectedDate, 'export' => 'excel']) }}"
             data-base-url="{{ route('frontoffice.directory', ['type' => $type, 'date' => $selectedDate, 'end_date' => $endDate ?? $selectedDate, 'export' => 'excel']) }}"
             class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 pms-bg-emerald-50 pms-hover-bg-emerald-100 pms-text-emerald-800 border pms-border-emerald-200 pms-text-xs fw-bold pms-transition-colors text-nowrap flex-shrink-0"
             title="Export current filtered data to Excel">
            <i class="fa-solid fa-file-excel pms-text-emerald-600"></i>
            <span>Export Excel</span>
          </a>
          <a href="{{ route('frontoffice.dashboard', ['date' => $selectedDate]) }}"
             class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 bg-white pms-text-slate-700 pms-hover-bg-slate-50 border pms-border-slate-200 pms-text-xs fw-semibold pms-transition-colors text-nowrap flex-shrink-0">
            <i class="fa-solid fa-table-cells-large pms-text-slate-500"></i>
            <span>Room Rack</span>
          </a>
        </div>
      </div>

      <!-- Row 2: Search & Date Range Toolbar -->
      <div class="pms-pt-3 border-top pms-border-slate-100 d-flex flex-column flex-md-row align-items-md-center justify-content-between pms-gap-2-5">
        <!-- Search Filter -->
        <div class="position-relative w-100 pms-md-w-80">
          <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs pe-none"></i>
          <input type="text"
                 id="dir-search-input"
                 oninput="filterDirectoryRows(this.value)"
                 placeholder="Search room #, guest name, phone, ref..."
                 class="w-100 pms-pl-8 pms-pr-3 pms-py-1-5 rounded-2 border pms-border-slate-200 pms-bg-slate-50 pms-focus-bg-white pms-focus-outline-none pms-focus-border-slate-400 pms-text-xs fw-medium pms-transition-colors">
        </div>

        <!-- Date to End Date Filter -->
        <form method="GET" action="{{ route('frontoffice.directory') }}" class="d-flex flex-wrap flex-sm-nowrap align-items-center gap-2 w-100 pms-md-w-auto">
          <input type="hidden" name="type" value="{{ $type }}">
          <div class="d-inline-flex align-items-center pms-gap-1-5 pms-bg-slate-50 border pms-border-slate-200 rounded-2 pms-px-2-5 pms-py-1-5 pms-text-xs pms-flex-1 pms-sm-flex-none">
            <span class="pms-text-11px fw-semibold pms-text-slate-400 flex-shrink-0">From</span>
            <input type="date"
                   name="date"
                   value="{{ $selectedDate }}"
                   onchange="this.form.submit()"
                   class="bg-transparent pms-border-none pms-text-slate-700 font-monospace fw-semibold pms-text-xs pms-focus-outline-none pms-cursor-pointer w-100 pms-sm-w-auto">
          </div>
          <span class="pms-text-slate-400 pms-text-xs fw-medium flex-shrink-0">to</span>
          <div class="d-inline-flex align-items-center pms-gap-1-5 pms-bg-slate-50 border pms-border-slate-200 rounded-2 pms-px-2-5 pms-py-1-5 pms-text-xs pms-flex-1 pms-sm-flex-none">
            <span class="pms-text-11px fw-semibold pms-text-slate-400 flex-shrink-0">To</span>
            <input type="date"
                   name="end_date"
                   value="{{ $endDate ?? $selectedDate }}"
                   min="{{ $selectedDate }}"
                   onchange="this.form.submit()"
                   class="bg-transparent pms-border-none pms-text-slate-700 font-monospace fw-semibold pms-text-xs pms-focus-outline-none pms-cursor-pointer w-100 pms-sm-w-auto">
          </div>
        </form>
      </div>
    </div>

    <!-- Category Navigation Tabs -->
    <div class="bg-white border pms-border-slate-200 rounded-3 p-2 d-flex align-items-center pms-gap-1-5 overflow-x-auto scrollbar-none touch-pan-x">
      @foreach($tabs as $t)
        @php
          $isActive = ($type === $t['key']) || ($type === 'occ' && $t['key'] === 'occupied') || ($type === 'block' && $t['key'] === 'blocked') || ($type === 'today_in' && $t['key'] === 'checked_in') || ($type === 'today_out' && $t['key'] === 'checked_out');
        @endphp
        <a href="{{ route('frontoffice.directory', ['type' => $t['key'], 'date' => $selectedDate, 'end_date' => $endDate ?? $selectedDate]) }}"
           class="flex-shrink-0 d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 pms-text-xs fw-semibold text-nowrap pms-transition-colors {{ $isActive ? 'pms-bg-slate-800 text-white' : 'bg-white pms-text-slate-600 pms-hover-bg-slate-100 pms-hover-text-slate-900 border pms-border-slate-200-80' }}">
          <i class="fa-solid {{ $t['icon'] }} {{ $isActive ? 'text-white' : 'pms-text-slate-400' }} pms-text-11px"></i>
          <span>{{ $t['label'] }}</span>
          <span class="pms-ml-0-5 pms-px-1-5 pms-py-0-2 rounded-1 font-monospace pms-text-10px {{ $isActive ? 'pms-bg-white-20 text-white' : 'pms-bg-slate-100 pms-text-slate-600' }}">
            {{ $t['count'] }}
          </span>
        </a>
      @endforeach
    </div>

    <!-- Records Table -->
    <div id="dir-records-list" class="bg-white border pms-border-slate-200 rounded-3 overflow-hidden">
      @if(count($items) === 0)
        <div class="pms-py-14 px-3 text-center">
          <div class="pms-w-12 pms-h-12 rounded-pill pms-bg-slate-100 pms-text-slate-400 mx-auto d-flex align-items-center justify-content-center pms-text-xl pms-mb-3">
            <i class="fa-solid fa-inbox"></i>
          </div>
          <h3 class="pms-text-sm fw-bold pms-text-slate-700 m-0">No records found</h3>
          <p class="pms-text-xs pms-text-slate-400 mt-1 m-0">There are currently no items under this category for {{ \Carbon\Carbon::parse($selectedDate)->format('d M, Y') }}.</p>
        </div>
      @elseif($viewMode === 'room')
        <div class="overflow-x-auto">
          <table class="w-100 pms-min-w-820px text-start pms-border-collapse pms-text-xs">
            <thead>
              <tr class="pms-bg-slate-50 border-bottom pms-border-slate-200 pms-text-11px fw-bold text-uppercase pms-tracking-wider pms-text-slate-500">
                <th class="pms-py-2-5 pms-px-3 pms-w-10 text-center text-nowrap">#</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Room</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Category &amp; Bedding</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap text-end">Rate / Night</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Housekeeping</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Status</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Guest &amp; Stay</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap text-end">Due</th>
              </tr>
            </thead>
            <tbody class="pms-divide-y pms-divide-slate-100 pms-text-slate-700">
              @foreach($items as $rm)
                @php
                  $isOcc = !empty($rm['is_occupied']) || ($rm['status'] ?? '') === 'occupied';
                  $isDirty = !empty($rm['is_dirty']) || ($rm['status'] ?? '') === 'dirty';
                  $isBlocked = !empty($rm['is_blocked']) || ($rm['status'] ?? '') === 'blocked';
                  $statusLabel = $isOcc ? 'Occupied' : ($isDirty ? 'Dirty' : ($isBlocked ? 'Blocked' : 'Available'));
                  $searchText = strtolower(($rm['room_number'] ?? '') . ' ' . ($rm['category'] ?? '') . ' ' . ($rm['floor'] ?? '') . ' ' . ($rm['guest_name'] ?? '') . ' ' . ($rm['guest_mobile'] ?? '') . ' ' . ($rm['reserve_id'] ?? ''));
                @endphp
                <tr class="dir-row-item pms-hover-bg-slate-50-80 pms-transition-colors" data-search="{{ $searchText }}">
                  <td class="pms-py-2-5 pms-px-3 text-center font-monospace pms-text-slate-400 dir-row-index">{{ $loop->iteration }}</td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap">
                    <div class="font-monospace fw-bold pms-text-slate-900">{{ $rm['room_number'] }}</div>
                    <div class="pms-text-11px pms-text-slate-400">{{ $rm['floor'] ?? '-' }}</div>
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5">
                    <div class="fw-semibold pms-text-slate-800">{{ $rm['category'] ?? '-' }}</div>
                    <div class="pms-text-11px pms-text-slate-400">{{ $rm['bedding'] ?? '-' }}</div>
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap text-end font-monospace fw-semibold pms-text-slate-700">
                    ₹ {{ number_format($rm['rate'] ?? 0, 2) }}
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap pms-text-slate-600">
                    {{ $rm['housekeeping_status'] ?? '-' }}
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap">
                    <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-text-11px fw-semibold border {{ $isOcc ? 'pms-bg-slate-100 pms-text-slate-800 pms-border-slate-300' : ($isDirty ? 'pms-bg-slate-50 pms-text-slate-700 pms-border-slate-300' : ($isBlocked ? 'pms-bg-slate-200-70 pms-text-slate-700 pms-border-slate-300' : 'bg-white pms-text-slate-600 pms-border-slate-200')) }}">
                      {{ $statusLabel }}
                    </span>
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5">
                    @if($isOcc && !empty($rm['guest_name']))
                      <div class="fw-semibold pms-text-slate-800">
                        {{ $rm['guest_name'] }}
                        @if(($rm['pax_count'] ?? 1) > 1)
                          <span class="pms-text-11px fw-normal pms-text-slate-500">({{ $rm['pax_count'] }} Pax)</span>
                        @endif
                      </div>
                      <div class="pms-text-11px pms-text-slate-500 font-monospace">
                        {{ $rm['guest_mobile'] ?? '-' }}
                        @if(!empty($rm['reserve_id']))
                          &bull; {{ $rm['reserve_id'] }}
                        @endif
                        &bull; {{ $rm['checkin_date'] ?? 'Today' }} → {{ $rm['checkout_date'] ?? 'Tomorrow' }}
                      </div>
                    @else
                      <span class="pms-text-slate-400">-</span>
                    @endif
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap text-end font-monospace fw-semibold {{ ($rm['balance'] ?? 0) > 0.01 ? 'pms-text-slate-900' : 'pms-text-slate-400' }}">
                    @if($isOcc)
                      ₹ {{ number_format($rm['balance'] ?? 0, 2) }}
                    @else
                      -
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @else
        <div class="overflow-x-auto">
          <table class="w-100 pms-min-w-820px text-start pms-border-collapse pms-text-xs">
            <thead>
              <tr class="pms-bg-slate-50 border-bottom pms-border-slate-200 pms-text-11px fw-bold text-uppercase pms-tracking-wider pms-text-slate-500">
                <th class="pms-py-2-5 pms-px-3 pms-w-10 text-center text-nowrap">#</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Room</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Guest Name</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Contact &amp; City</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Booking Ref</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Stay Dates</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap text-center">Pax</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Status</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap text-end">Advance / Due</th>
              </tr>
            </thead>
            <tbody class="pms-divide-y pms-divide-slate-100 pms-text-slate-700">
              @foreach($items as $g)
                @php
                  $isHold = ($type === 'arrival_hold') || (($g['room_number'] ?? '') === 'Unassigned (Hold)');
                  $isOut = ($type === 'checked_out' || $type === 'today_out');
                  $gName = $g['guest_name'] ?? ($g['primary_guest'] ?? 'Guest');
                  $searchText = strtolower(($g['room_number'] ?? '') . ' ' . $gName . ' ' . ($g['mobile'] ?? '') . ' ' . ($g['reserve_id'] ?? '') . ' ' . ($g['category'] ?? '') . ' ' . ($g['city'] ?? ''));
                @endphp
                <tr class="dir-row-item pms-hover-bg-slate-50-80 pms-transition-colors" data-search="{{ $searchText }}">
                  <td class="pms-py-2-5 pms-px-3 text-center font-monospace pms-text-slate-400 dir-row-index">{{ $loop->iteration }}</td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap font-monospace fw-bold pms-text-slate-900">
                    {{ $isHold ? 'HOLD' : ('R' . ($g['room_number'] ?? '-')) }}
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5">
                    <div class="fw-semibold pms-text-slate-800">{{ $gName }}</div>
                    @if(!empty($g['additional_guests']) && count($g['additional_guests']) > 0)
                      <div class="pms-text-11px pms-text-slate-400">
                        + {{ collect($g['additional_guests'])->pluck('name')->filter()->implode(', ') ?: (count($g['additional_guests']) . ' Extra Pax') }}
                      </div>
                    @endif
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5">
                    <div class="font-monospace pms-text-slate-700">{{ $g['mobile'] ?? '-' }}</div>
                    @if(!empty($g['city']))
                      <div class="pms-text-11px pms-text-slate-400">{{ $g['city'] }}</div>
                    @endif
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5">
                    <div class="font-monospace fw-semibold pms-text-slate-700">{{ $g['reserve_id'] ?? '-' }}</div>
                    <div class="pms-text-11px pms-text-slate-400">{{ $g['category'] ?? '-' }}</div>
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap font-monospace pms-text-slate-600">
                    <div>{{ $g['checkin_date'] ?? '-' }} → {{ $g['checkout_date'] ?? '-' }}</div>
                    @if(!empty($g['nights']))
                      <div class="pms-text-11px pms-text-slate-400">{{ $g['nights'] }} Night(s)</div>
                    @endif
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap text-center font-monospace pms-text-slate-700">
                    {{ $g['pax_count'] ?? 1 }}
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap">
                    <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-text-11px fw-semibold pms-bg-slate-100 pms-text-slate-700 border pms-border-slate-200">
                      {{ $g['status'] ?? '-' }}
                    </span>
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap text-end font-monospace">
                    @if(($g['advance'] ?? 0) > 0)
                      <div class="pms-text-11px pms-text-slate-500">Adv: ₹ {{ number_format($g['advance'], 2) }}</div>
                    @endif
                    <div class="fw-semibold {{ ($g['balance'] ?? 0) > 0.01 ? 'pms-text-slate-900' : 'pms-text-slate-500' }}">
                      {{ ($g['balance'] ?? 0) > 0.01 ? ('Due: ₹ ' . number_format($g['balance'], 2)) : 'Settled' }}
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>

    <!-- Search Empty Fallback -->
    <div id="dir-search-empty" class="d-none bg-white border pms-border-slate-200-80 rounded-4 py-5 px-3 text-center shadow-sm">
      <div class="pms-w-12 pms-h-12 rounded-pill pms-bg-slate-100 pms-text-slate-400 mx-auto d-flex align-items-center justify-content-center pms-text-xl mb-2">
        <i class="fa-solid fa-magnifying-glass"></i>
      </div>
      <h4 class="pms-text-sm fw-bold pms-text-slate-700 m-0">No matching records</h4>
      <p class="pms-text-xs pms-text-slate-400 mt-1 m-0">Try another room number, guest name, or phone number.</p>
    </div>

  </div>
</main>
@endsection

@push('scripts')
<script>
  window.dirHousekeepingStates = @json($housekeepingStates);
  window.dirOperationalStatuses = @json($operationalStatuses);

  function filterDirectoryRows(keyword) {
    const q = (keyword || '').toLowerCase().trim();
    const rows = document.querySelectorAll('.dir-row-item');
    let visibleCount = 0;

    rows.forEach(row => {
      const hay = row.getAttribute('data-search') || '';
      const match = !q || hay.includes(q);
      row.classList.toggle('d-none', !match);
      if (match) {
        visibleCount++;
        const idxEl = row.querySelector('.dir-row-index');
        if (idxEl) idxEl.textContent = visibleCount;
      }
    });

    const cntEl = document.getElementById('dir-showing-count');
    if (cntEl) cntEl.textContent = visibleCount;

    const emptyEl = document.getElementById('dir-search-empty');
    if (emptyEl && rows.length > 0) {
      emptyEl.classList.toggle('d-none', visibleCount > 0);
    }

    const expBtn = document.getElementById('dir-export-excel-btn');
    if (expBtn) {
      const baseUrl = expBtn.getAttribute('data-base-url');
      if (baseUrl) {
        const url = new URL(baseUrl, window.location.origin);
        if (q) url.searchParams.set('search', q);
        else url.searchParams.delete('search');
        expBtn.href = url.toString();
      }
    }
  }

  async function dirMarkRoomCleaned(roomNo) {
    const cleanState = (window.dirHousekeepingStates || []).find(h => /clean|sanit|ready|inspect/i.test(h.name));
    if (!cleanState) {
      alert('Clean housekeeping status not found.');
      return;
    }

    try {
      const res = await fetch(`{{ route('frontoffice.room.update-status') }}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          room_number: roomNo,
          housekeeping_status_id: cleanState.id
        })
      });
      const data = await res.json();
      if (data.success) {
        window.location.reload();
      } else {
        alert(data.message || 'Could not update room status');
      }
    } catch (err) {
      console.error(err);
      alert('Error updating room status.');
    }
  }

  async function dirActivateRoom(roomNo) {
    const activeOp = (window.dirOperationalStatuses || []).find(o => /^active/i.test(o.name)) ||
                     (window.dirOperationalStatuses || []).find(o => !/block|blok|maintenance|order|inactive/i.test(o.name));
    if (!activeOp) {
      alert('Active operational status not found.');
      return;
    }

    try {
      const res = await fetch(`{{ route('frontoffice.room.update-status') }}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          room_number: roomNo,
          operational_status_id: activeOp.id
        })
      });
      const data = await res.json();
      if (data.success) {
        window.location.reload();
      } else {
        alert(data.message || 'Could not activate room');
      }
    } catch (err) {
      console.error(err);
      alert('Error activating room.');
    }
  }
</script>
@endpush
