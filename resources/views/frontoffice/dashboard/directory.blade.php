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

<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-3.5 pms-main-viewport">
  <div class="w-full flex flex-col gap-3.5 pms-page-container">

    <!-- Top Header & Filters -->
    <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col gap-3">
      <!-- Row 1: Title & Room Rack -->
      <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <a href="{{ route('frontoffice.dashboard', ['date' => $selectedDate]) }}"
             class="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors shrink-0"
             title="Back to Front Office Dashboard">
            <i class="fa-solid fa-arrow-left text-xs"></i>
          </a>
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <h1 class="text-sm sm:text-base md:text-lg font-bold text-slate-900 m-0 tracking-tight truncate">{{ $title }}</h1>
              <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200 text-xs font-mono font-bold shrink-0">
                <span id="dir-showing-count">{{ count($items) }}</span>
              </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5 m-0 truncate">{{ $subtitle }}</p>
          </div>
        </div>

        <a href="{{ route('frontoffice.dashboard', ['date' => $selectedDate]) }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white text-slate-700 hover:bg-slate-50 border border-slate-200 text-xs font-semibold transition-colors whitespace-nowrap shrink-0">
          <i class="fa-solid fa-table-cells-large text-slate-500"></i>
          <span>Room Rack</span>
        </a>
      </div>

      <!-- Row 2: Search & Date Range Toolbar -->
      <div class="pt-3 border-t border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-2.5">
        <!-- Search Filter -->
        <div class="relative w-full md:w-80">
          <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
          <input type="text"
                 id="dir-search-input"
                 oninput="filterDirectoryRows(this.value)"
                 placeholder="Search room #, guest name, phone, ref..."
                 class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-slate-400 text-xs font-medium transition-colors">
        </div>

        <!-- Date to End Date Filter -->
        <form method="GET" action="{{ route('frontoffice.directory') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2 w-full md:w-auto">
          <input type="hidden" name="type" value="{{ $type }}">
          <div class="inline-flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs flex-1 sm:flex-none">
            <span class="text-[11px] font-semibold text-slate-400 shrink-0">From</span>
            <input type="date"
                   name="date"
                   value="{{ $selectedDate }}"
                   onchange="this.form.submit()"
                   class="bg-transparent border-none text-slate-700 font-mono font-semibold text-xs focus:outline-none cursor-pointer w-full sm:w-auto">
          </div>
          <span class="text-slate-400 text-xs font-medium shrink-0">to</span>
          <div class="inline-flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs flex-1 sm:flex-none">
            <span class="text-[11px] font-semibold text-slate-400 shrink-0">To</span>
            <input type="date"
                   name="end_date"
                   value="{{ $endDate ?? $selectedDate }}"
                   min="{{ $selectedDate }}"
                   onchange="this.form.submit()"
                   class="bg-transparent border-none text-slate-700 font-mono font-semibold text-xs focus:outline-none cursor-pointer w-full sm:w-auto">
          </div>
        </form>
      </div>
    </div>

    <!-- Category Navigation Tabs -->
    <div class="bg-white border border-slate-200 rounded-xl p-2 flex items-center gap-1.5 overflow-x-auto scrollbar-none touch-pan-x">
      @foreach($tabs as $t)
        @php
          $isActive = ($type === $t['key']) || ($type === 'occ' && $t['key'] === 'occupied') || ($type === 'block' && $t['key'] === 'blocked') || ($type === 'today_in' && $t['key'] === 'checked_in') || ($type === 'today_out' && $t['key'] === 'checked_out');
        @endphp
        <a href="{{ route('frontoffice.directory', ['type' => $t['key'], 'date' => $selectedDate, 'end_date' => $endDate ?? $selectedDate]) }}"
           class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition-colors {{ $isActive ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-slate-200/80' }}">
          <i class="fa-solid {{ $t['icon'] }} {{ $isActive ? 'text-white' : 'text-slate-400' }} text-[11px]"></i>
          <span>{{ $t['label'] }}</span>
          <span class="ml-0.5 px-1.5 py-0.2 rounded font-mono text-[10px] {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
            {{ $t['count'] }}
          </span>
        </a>
      @endforeach
    </div>

    <!-- Records Table -->
    <div id="dir-records-list" class="bg-white border border-slate-200 rounded-xl overflow-hidden">
      @if(count($items) === 0)
        <div class="py-14 px-4 text-center">
          <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center text-xl mb-3">
            <i class="fa-solid fa-inbox"></i>
          </div>
          <h3 class="text-sm font-bold text-slate-700 m-0">No records found</h3>
          <p class="text-xs text-slate-400 mt-1 m-0">There are currently no items under this category for {{ \Carbon\Carbon::parse($selectedDate)->format('d M, Y') }}.</p>
        </div>
      @elseif($viewMode === 'room')
        <div class="overflow-x-auto">
          <table class="w-full min-w-[820px] text-left border-collapse text-xs">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <th class="py-2.5 px-3 w-10 text-center whitespace-nowrap">#</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Room</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Category &amp; Bedding</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap text-right">Rate / Night</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Housekeeping</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Status</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Guest &amp; Stay</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap text-right">Due</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
              @foreach($items as $rm)
                @php
                  $isOcc = !empty($rm['is_occupied']) || ($rm['status'] ?? '') === 'occupied';
                  $isDirty = !empty($rm['is_dirty']) || ($rm['status'] ?? '') === 'dirty';
                  $isBlocked = !empty($rm['is_blocked']) || ($rm['status'] ?? '') === 'blocked';
                  $statusLabel = $isOcc ? 'Occupied' : ($isDirty ? 'Dirty' : ($isBlocked ? 'Blocked' : 'Available'));
                  $searchText = strtolower(($rm['room_number'] ?? '') . ' ' . ($rm['category'] ?? '') . ' ' . ($rm['floor'] ?? '') . ' ' . ($rm['guest_name'] ?? '') . ' ' . ($rm['guest_mobile'] ?? '') . ' ' . ($rm['reserve_id'] ?? ''));
                @endphp
                <tr class="dir-row-item hover:bg-slate-50/80 transition-colors" data-search="{{ $searchText }}">
                  <td class="py-2.5 px-3 text-center font-mono text-slate-400 dir-row-index">{{ $loop->iteration }}</td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap">
                    <div class="font-mono font-bold text-slate-900">{{ $rm['room_number'] }}</div>
                    <div class="text-[11px] text-slate-400">{{ $rm['floor'] ?? '-' }}</div>
                  </td>
                  <td class="py-2.5 px-3.5">
                    <div class="font-semibold text-slate-800">{{ $rm['category'] ?? '-' }}</div>
                    <div class="text-[11px] text-slate-400">{{ $rm['bedding'] ?? '-' }}</div>
                  </td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap text-right font-mono font-semibold text-slate-700">
                    ₹ {{ number_format($rm['rate'] ?? 0, 2) }}
                  </td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap text-slate-600">
                    {{ $rm['housekeeping_status'] ?? '-' }}
                  </td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold border {{ $isOcc ? 'bg-slate-100 text-slate-800 border-slate-300' : ($isDirty ? 'bg-slate-50 text-slate-700 border-slate-300' : ($isBlocked ? 'bg-slate-200/70 text-slate-700 border-slate-300' : 'bg-white text-slate-600 border-slate-200')) }}">
                      {{ $statusLabel }}
                    </span>
                  </td>
                  <td class="py-2.5 px-3.5">
                    @if($isOcc && !empty($rm['guest_name']))
                      <div class="font-semibold text-slate-800">
                        {{ $rm['guest_name'] }}
                        @if(($rm['pax_count'] ?? 1) > 1)
                          <span class="text-[11px] font-normal text-slate-500">({{ $rm['pax_count'] }} Pax)</span>
                        @endif
                      </div>
                      <div class="text-[11px] text-slate-500 font-mono">
                        {{ $rm['guest_mobile'] ?? '-' }}
                        @if(!empty($rm['reserve_id']))
                          &bull; {{ $rm['reserve_id'] }}
                        @endif
                        &bull; {{ $rm['checkin_date'] ?? 'Today' }} → {{ $rm['checkout_date'] ?? 'Tomorrow' }}
                      </div>
                    @else
                      <span class="text-slate-400">-</span>
                    @endif
                  </td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap text-right font-mono font-semibold {{ ($rm['balance'] ?? 0) > 0.01 ? 'text-slate-900' : 'text-slate-400' }}">
                    @if($isOcc)
                      ₹ {{ number_format($rm['balance'] ?? 0, 2) }}
                    @else
                      -
                    @endif
                  </td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap text-right">
                    <div class="inline-flex items-center justify-end gap-1.5">
                      @if($isOcc)
                        <a href="{{ url('front-office/folio') }}?search=R{{ $rm['room_number'] }}&all_dates=1" class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 transition-colors">
                          Folio
                        </a>
                        <a href="{{ url('pos') }}?room_id={{ $rm['id'] }}&room={{ $rm['room_number'] }}" class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 transition-colors">
                          POS
                        </a>
                        <a href="{{ url('front-office/checkout') }}?search=R{{ $rm['room_number'] }}&all_dates=1&booking_id={{ $rm['booking_id'] ?? '' }}&action=settle" class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-slate-800 hover:bg-slate-900 text-white transition-colors">
                          Settle
                        </a>
                      @elseif($isDirty)
                        <button type="button" onclick="dirMarkRoomCleaned('{{ $rm['room_number'] }}')" class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-slate-800 hover:bg-slate-900 text-white transition-colors cursor-pointer">
                          Mark Cleaned
                        </button>
                      @elseif($isBlocked)
                        <button type="button" onclick="dirActivateRoom('{{ $rm['room_number'] }}')" class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-slate-800 hover:bg-slate-900 text-white transition-colors cursor-pointer">
                          Activate
                        </button>
                      @else
                        <a href="{{ route('frontoffice.reserve') }}" class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 transition-colors">
                          Reserve
                        </a>
                      @endif
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @else
        <div class="overflow-x-auto">
          <table class="w-full min-w-[820px] text-left border-collapse text-xs">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <th class="py-2.5 px-3 w-10 text-center whitespace-nowrap">#</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Room</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Guest Name</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Contact &amp; City</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Booking Ref</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Stay Dates</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap text-center">Pax</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Status</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap text-right">Advance / Due</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
              @foreach($items as $g)
                @php
                  $isHold = ($type === 'arrival_hold') || (($g['room_number'] ?? '') === 'Unassigned (Hold)');
                  $isOut = ($type === 'checked_out' || $type === 'today_out');
                  $gName = $g['guest_name'] ?? ($g['primary_guest'] ?? 'Guest');
                  $searchText = strtolower(($g['room_number'] ?? '') . ' ' . $gName . ' ' . ($g['mobile'] ?? '') . ' ' . ($g['reserve_id'] ?? '') . ' ' . ($g['category'] ?? '') . ' ' . ($g['city'] ?? ''));
                @endphp
                <tr class="dir-row-item hover:bg-slate-50/80 transition-colors" data-search="{{ $searchText }}">
                  <td class="py-2.5 px-3 text-center font-mono text-slate-400 dir-row-index">{{ $loop->iteration }}</td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap font-mono font-bold text-slate-900">
                    {{ $isHold ? 'HOLD' : ('R' . ($g['room_number'] ?? '-')) }}
                  </td>
                  <td class="py-2.5 px-3.5">
                    <div class="font-semibold text-slate-800">{{ $gName }}</div>
                    @if(!empty($g['additional_guests']) && count($g['additional_guests']) > 0)
                      <div class="text-[11px] text-slate-400">
                        + {{ collect($g['additional_guests'])->pluck('name')->filter()->implode(', ') ?: (count($g['additional_guests']) . ' Extra Pax') }}
                      </div>
                    @endif
                  </td>
                  <td class="py-2.5 px-3.5">
                    <div class="font-mono text-slate-700">{{ $g['mobile'] ?? '-' }}</div>
                    @if(!empty($g['city']))
                      <div class="text-[11px] text-slate-400">{{ $g['city'] }}</div>
                    @endif
                  </td>
                  <td class="py-2.5 px-3.5">
                    <div class="font-mono font-semibold text-slate-700">{{ $g['reserve_id'] ?? '-' }}</div>
                    <div class="text-[11px] text-slate-400">{{ $g['category'] ?? '-' }}</div>
                  </td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap font-mono text-slate-600">
                    <div>{{ $g['checkin_date'] ?? '-' }} → {{ $g['checkout_date'] ?? '-' }}</div>
                    @if(!empty($g['nights']))
                      <div class="text-[11px] text-slate-400">{{ $g['nights'] }} Night(s)</div>
                    @endif
                  </td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap text-center font-mono text-slate-700">
                    {{ $g['pax_count'] ?? 1 }}
                  </td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                      {{ $g['status'] ?? '-' }}
                    </span>
                  </td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap text-right font-mono">
                    @if(($g['advance'] ?? 0) > 0)
                      <div class="text-[11px] text-slate-500">Adv: ₹ {{ number_format($g['advance'], 2) }}</div>
                    @endif
                    <div class="font-semibold {{ ($g['balance'] ?? 0) > 0.01 ? 'text-slate-900' : 'text-slate-500' }}">
                      {{ ($g['balance'] ?? 0) > 0.01 ? ('Due: ₹ ' . number_format($g['balance'], 2)) : 'Settled' }}
                    </div>
                  </td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap text-right">
                    <div class="inline-flex items-center justify-end gap-1.5">
                      @if($isHold)
                        <a href="{{ url('front-office/arrivals') }}" class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-slate-800 hover:bg-slate-900 text-white transition-colors">
                          Assign Room
                        </a>
                      @elseif($isOut)
                        <a href="{{ url('front-office/checkout') }}?search=R{{ $g['room_number'] ?? '' }}&all_dates=1&booking_id={{ $g['booking_id'] ?? '' }}&action=checkout" class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-slate-800 hover:bg-slate-900 text-white transition-colors">
                          Checkout
                        </a>
                      @else
                        <a href="{{ url('front-office/folio') }}?search={{ urlencode($g['reserve_id'] ?? $gName) }}&all_dates=1" class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 transition-colors">
                          Folio
                        </a>
                        @if(!empty($g['room_number']) && $g['room_number'] !== '-' && $g['room_number'] !== 'Assigned')
                          <a href="{{ url('front-office/checkout') }}?search=R{{ $g['room_number'] }}&all_dates=1&booking_id={{ $g['booking_id'] ?? '' }}&action=settle" class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-slate-800 hover:bg-slate-900 text-white transition-colors">
                            Settle
                          </a>
                        @endif
                      @endif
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
    <div id="dir-search-empty" class="hidden bg-white border border-slate-200/80 rounded-2xl py-12 px-4 text-center shadow-xs">
      <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center text-xl mb-2">
        <i class="fa-solid fa-magnifying-glass"></i>
      </div>
      <h4 class="text-sm font-bold text-slate-700 m-0">No matching records</h4>
      <p class="text-xs text-slate-400 mt-1 m-0">Try another room number, guest name, or phone number.</p>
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
      row.classList.toggle('hidden', !match);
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
      emptyEl.classList.toggle('hidden', visibleCount > 0);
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
