@extends('frontoffice.layouts.app')

@section('title', ($payload['title'] ?? 'Directory') . ' - Hotel Sagar Sonnet CRM / PMS')

@section('content')
@php
  $viewMode = $payload['view_mode'] ?? 'room';
  $items = $payload['items'] ?? [];
  $counts = $payload['counts'] ?? [];
  $title = $payload['title'] ?? 'Live Directory';
  $subtitle = $payload['subtitle'] ?? '';
  $badgeColor = $payload['badge_color'] ?? 'indigo';

  $headerGradients = [
    'rose' => 'from-rose-600 to-rose-700',
    'emerald' => 'from-emerald-600 to-teal-700',
    'amber' => 'from-amber-600 to-amber-700',
    'cyan' => 'from-cyan-600 to-blue-600',
    'slate' => 'from-slate-700 to-slate-800',
    'indigo' => 'from-indigo-600 to-violet-700',
  ];
  $headerGrad = $headerGradients[$badgeColor] ?? $headerGradients['indigo'];

  $tabs = [
    ['key' => 'occupancy', 'label' => 'All Rooms', 'icon' => 'fa-chart-pie', 'color' => 'indigo', 'count' => $counts['total_rooms'] ?? 0],
    ['key' => 'occupied', 'label' => 'Occupied', 'icon' => 'fa-bed', 'color' => 'rose', 'count' => $counts['physical_occupied'] ?? 0],
    ['key' => 'dirty', 'label' => 'Dirty', 'icon' => 'fa-hand-sparkles', 'color' => 'amber', 'count' => $counts['dirty'] ?? 0],
    ['key' => 'blocked', 'label' => 'Blocked', 'icon' => 'fa-ban', 'color' => 'slate', 'count' => $counts['blocked'] ?? 0],
    ['key' => 'arrival_hold', 'label' => 'Arrivals Hold', 'icon' => 'fa-clock', 'color' => 'amber', 'count' => $counts['arrival_hold'] ?? 0],
    ['key' => 'checked_in', 'label' => "Today's In", 'icon' => 'fa-arrow-right-to-bracket', 'color' => 'emerald', 'count' => $counts['checked_in'] ?? 0],
    ['key' => 'checked_out', 'label' => "Today's Out", 'icon' => 'fa-arrow-right-from-bracket', 'color' => 'rose', 'count' => $counts['checked_out'] ?? 0],
    ['key' => 'total_pax', 'label' => 'Total Pax', 'icon' => 'fa-users', 'color' => 'indigo', 'count' => $counts['total_pax'] ?? 0],
  ];
@endphp

<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    <!-- Top Header Banner -->
    <div class="bg-gradient-to-r {{ $headerGrad }} text-white rounded-2xl p-4 sm:p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
      <div class="flex items-center gap-3 min-w-0">
        <a href="{{ route('frontoffice.dashboard', ['date' => $selectedDate]) }}"
           class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/20 hover:bg-white/30 text-white flex items-center justify-center transition-all shrink-0"
           title="Back to Front Office Dashboard">
          <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-base sm:text-lg font-black text-white m-0 tracking-tight truncate">{{ $title }}</h1>
            <span class="px-2.5 py-0.5 rounded-full bg-white/25 text-white text-xs font-black font-mono shrink-0">
              {{ count($items) }}
            </span>
          </div>
          <p class="text-xs text-white/85 font-medium mt-0.5 m-0 truncate">{{ $subtitle }}</p>
        </div>
      </div>

      <div class="w-full md:w-auto flex items-center gap-2 flex-wrap">
        <form method="GET" action="{{ route('frontoffice.directory') }}" class="flex items-center gap-2">
          <input type="hidden" name="type" value="{{ $type }}">
          <div class="inline-flex items-center gap-1.5 bg-white/15 border border-white/25 rounded-xl px-3 py-1.5 text-xs">
            <i class="fa-regular fa-calendar text-white/90"></i>
            <input type="date"
                   name="date"
                   value="{{ $selectedDate }}"
                   onchange="this.form.submit()"
                   class="bg-transparent border-none text-white font-mono font-bold text-xs focus:outline-none cursor-pointer [color-scheme:dark]">
          </div>
        </form>
        <a href="{{ route('frontoffice.dashboard', ['date' => $selectedDate]) }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white text-slate-800 hover:bg-slate-100 text-xs font-extrabold shadow-xs transition-all">
          <i class="fa-solid fa-table-cells-large text-indigo-600"></i>
          <span>Room Rack</span>
        </a>
      </div>
    </div>

    <!-- Category Navigation Tabs -->
    <div class="bg-white border border-slate-200/80 rounded-2xl p-2 sm:p-2.5 shadow-xs flex items-center gap-1.5 overflow-x-auto scrollbar-none touch-pan-x">
      @foreach($tabs as $t)
        @php
          $isActive = ($type === $t['key']) || ($type === 'occ' && $t['key'] === 'occupied') || ($type === 'block' && $t['key'] === 'blocked') || ($type === 'today_in' && $t['key'] === 'checked_in') || ($type === 'today_out' && $t['key'] === 'checked_out');
        @endphp
        <a href="{{ route('frontoffice.directory', ['type' => $t['key'], 'date' => $selectedDate]) }}"
           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all {{ $isActive ? 'bg-slate-900 text-white shadow-xs' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 hover:text-slate-900 border border-slate-200/60' }}">
          <i class="fa-solid {{ $t['icon'] }} {{ $isActive ? 'text-white' : 'text-' . $t['color'] . '-500' }}"></i>
          <span>{{ $t['label'] }}</span>
          <span class="ml-0.5 px-1.5 py-0.2 rounded-md font-mono text-[10px] {{ $isActive ? 'bg-white/20 text-white' : 'bg-white text-slate-700 border border-slate-200' }}">
            {{ $t['count'] }}
          </span>
        </a>
      @endforeach
    </div>

    <!-- Search & Summary Bar -->
    <div class="bg-white border border-slate-200/80 rounded-2xl p-3 sm:p-4 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="relative w-full sm:flex-1 sm:max-w-md">
        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
        <input type="text"
               id="dir-search-input"
               oninput="filterDirectoryRows(this.value)"
               placeholder="Search room #, guest name, phone, booking ref..."
               class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-indigo-500 text-xs font-medium transition-colors">
      </div>
      <div class="text-xs font-bold text-slate-500">
        Showing <span id="dir-showing-count" class="text-slate-900 font-black">{{ count($items) }}</span> record(s)
      </div>
    </div>

    <!-- Records List -->
    <div id="dir-records-list" class="space-y-3">
      @if(count($items) === 0)
        <div class="bg-white border border-slate-200/80 rounded-2xl py-16 px-4 text-center shadow-xs">
          <div class="w-14 h-14 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center text-2xl mb-3">
            <i class="fa-solid fa-inbox"></i>
          </div>
          <h3 class="text-sm font-extrabold text-slate-700 m-0">No records found</h3>
          <p class="text-xs text-slate-400 mt-1 m-0">There are currently no items under this category for {{ \Carbon\Carbon::parse($selectedDate)->format('d M, Y') }}.</p>
        </div>
      @elseif($viewMode === 'room')
        @foreach($items as $rm)
          @php
            $isOcc = !empty($rm['is_occupied']) || ($rm['status'] ?? '') === 'occupied';
            $isDirty = !empty($rm['is_dirty']) || ($rm['status'] ?? '') === 'dirty';
            $isBlocked = !empty($rm['is_blocked']) || ($rm['status'] ?? '') === 'blocked';
            $isClean = !$isOcc && !$isDirty && !$isBlocked;
            $searchText = strtolower(($rm['room_number'] ?? '') . ' ' . ($rm['category'] ?? '') . ' ' . ($rm['floor'] ?? '') . ' ' . ($rm['guest_name'] ?? '') . ' ' . ($rm['guest_mobile'] ?? '') . ' ' . ($rm['reserve_id'] ?? ''));
          @endphp
          <div class="dir-row-item bg-white border border-slate-200/90 rounded-2xl p-3.5 sm:p-4 shadow-2xs hover:shadow-xs transition-shadow" data-search="{{ $searchText }}">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div class="flex items-center gap-3 min-w-0">
                <span class="w-11 h-11 rounded-xl {{ $isOcc ? 'bg-rose-50 text-rose-700 border-rose-200' : ($isDirty ? 'bg-amber-50 text-amber-700 border-amber-200' : ($isBlocked ? 'bg-slate-100 text-slate-700 border-slate-300' : 'bg-emerald-50 text-emerald-700 border-emerald-200')) }} font-mono font-black text-sm flex items-center justify-center border shrink-0">
                  {{ $rm['room_number'] }}
                </span>
                <div class="min-w-0">
                  <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-extrabold text-slate-800">{{ $rm['category'] }}</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-xs font-semibold text-slate-500">{{ $rm['floor'] }}</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-xs font-mono font-bold text-slate-600">₹ {{ number_format($rm['rate'] ?? 0, 2) }}/night</span>
                  </div>
                  <div class="text-xs text-slate-400 font-medium mt-0.5">
                    Bedding: {{ $rm['bedding'] ?? '-' }} &nbsp;|&nbsp; HK: <span class="font-bold text-slate-600">{{ $rm['housekeeping_status'] ?? '-' }}</span>
                  </div>
                </div>
              </div>

              <div class="w-full sm:w-auto flex items-center justify-start sm:justify-end gap-2 flex-wrap pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-100">
                @if($isOcc)
                  <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-rose-50 text-rose-700 border border-rose-200">Occupied</span>
                  <a href="{{ url('front-office/folio') }}?search=R{{ $rm['room_number'] }}&all_dates=1" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition-colors">
                    Folio
                  </a>
                  <a href="{{ url('pos') }}?room_id={{ $rm['id'] }}&room={{ $rm['room_number'] }}" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 transition-colors">
                    Direct POS
                  </a>
                  <a href="{{ url('front-office/checkout') }}?search=R{{ $rm['room_number'] }}&all_dates=1&booking_id={{ $rm['booking_id'] ?? '' }}&action=settle" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200 transition-colors">
                    Settle / Check-Out
                  </a>
                @elseif($isDirty)
                  <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-amber-50 text-amber-700 border border-amber-200">Dirty / Cleaning Due</span>
                  <button type="button" onclick="dirMarkRoomCleaned('{{ $rm['room_number'] }}')" class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white transition-colors cursor-pointer shadow-2xs">
                    Mark Cleaned
                  </button>
                @elseif($isBlocked)
                  <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-slate-100 text-slate-700 border border-slate-300">Blocked / Maintenance</span>
                  <button type="button" onclick="dirActivateRoom('{{ $rm['room_number'] }}')" class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition-colors cursor-pointer shadow-2xs">
                    Activate Room
                  </button>
                @else
                  <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200">Clean &amp; Ready</span>
                  <a href="{{ route('frontoffice.reserve') }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition-colors shadow-2xs">
                    New Reservation
                  </a>
                @endif
              </div>
            </div>

            @if($isOcc && !empty($rm['guest_name']))
              <div class="mt-3 pt-2.5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="font-extrabold text-slate-800 flex items-center gap-1.5">
                    <i class="fa-solid fa-user text-indigo-500"></i>{{ $rm['guest_name'] }}
                  </span>
                  <span class="text-slate-300">&bull;</span>
                  <span class="font-mono text-slate-600 flex items-center gap-1">
                    <i class="fa-solid fa-phone text-emerald-600 text-[10px]"></i>{{ $rm['guest_mobile'] ?? '-' }}
                  </span>
                  @if(!empty($rm['reserve_id']))
                    <span class="text-slate-300">&bull;</span>
                    <span class="font-mono font-bold text-indigo-600">{{ $rm['reserve_id'] }}</span>
                  @endif
                  @if(($rm['pax_count'] ?? 1) > 1)
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-indigo-50 text-indigo-700">{{ $rm['pax_count'] }} Pax</span>
                  @endif
                </div>
                <div class="flex flex-wrap items-center gap-2.5 font-mono text-xs">
                  <span class="text-slate-500">In: <b class="text-slate-800">{{ $rm['checkin_date'] ?? 'Today' }}</b></span>
                  <span class="text-slate-300">&bull;</span>
                  <span class="text-slate-500">Out: <b class="text-slate-800">{{ $rm['checkout_date'] ?? 'Tomorrow' }}</b></span>
                  <span class="text-slate-300">&bull;</span>
                  <span class="font-black {{ ($rm['balance'] ?? 0) > 0.01 ? 'text-rose-600' : 'text-emerald-600' }}">
                    Due: ₹ {{ number_format($rm['balance'] ?? 0, 2) }}
                  </span>
                </div>
              </div>
            @endif
          </div>
        @endforeach
      @else
        @foreach($items as $g)
          @php
            $isHold = ($type === 'arrival_hold') || (($g['room_number'] ?? '') === 'Unassigned (Hold)');
            $isOut = ($type === 'checked_out' || $type === 'today_out');
            $gName = $g['guest_name'] ?? ($g['primary_guest'] ?? 'Guest');
            $searchText = strtolower(($g['room_number'] ?? '') . ' ' . $gName . ' ' . ($g['mobile'] ?? '') . ' ' . ($g['reserve_id'] ?? '') . ' ' . ($g['category'] ?? '') . ' ' . ($g['city'] ?? ''));
          @endphp
          <div class="dir-row-item bg-white border border-slate-200/90 rounded-2xl p-3.5 sm:p-4 shadow-2xs hover:shadow-xs transition-shadow" data-search="{{ $searchText }}">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div class="flex items-center gap-3 min-w-0">
                <div class="w-12 h-11 rounded-xl {{ $isHold ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-indigo-50 text-indigo-700 border-indigo-200' }} font-mono font-black text-xs flex items-center justify-center border shrink-0">
                  {{ $isHold ? 'HOLD' : ('R' . ($g['room_number'] ?? '-')) }}
                </div>
                <div class="min-w-0">
                  <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-extrabold text-slate-800">{{ $gName }}</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-xs font-mono text-slate-600 flex items-center gap-1">
                      <i class="fa-solid fa-phone text-emerald-600 text-[10px]"></i>{{ $g['mobile'] ?? '-' }}
                    </span>
                    @if(!empty($g['city']))
                      <span class="text-slate-300">&bull;</span>
                      <span class="text-xs text-slate-500">{{ $g['city'] }}</span>
                    @endif
                  </div>
                  <div class="text-xs text-slate-400 font-mono mt-0.5">
                    Ref: <span class="font-bold text-indigo-600">{{ $g['reserve_id'] ?? '-' }}</span>
                    &nbsp;|&nbsp; Category: <span class="font-semibold text-slate-600">{{ $g['category'] ?? '-' }}</span>
                    @if(!empty($g['status']))
                      &nbsp;|&nbsp; Status: <span class="font-bold text-slate-700">{{ $g['status'] }}</span>
                    @endif
                  </div>
                </div>
              </div>

              <div class="w-full sm:w-auto flex items-center justify-start sm:justify-end gap-2 flex-wrap pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-100">
                @if($isHold)
                  <a href="{{ url('front-office/arrivals') }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white transition-colors shadow-2xs">
                    Assign Room
                  </a>
                @elseif($isOut)
                  <a href="{{ url('front-office/checkout') }}?search=R{{ $g['room_number'] ?? '' }}&all_dates=1&booking_id={{ $g['booking_id'] ?? '' }}&action=checkout" class="px-3.5 py-1.5 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white transition-colors shadow-2xs">
                    Checkout / Folio
                  </a>
                @else
                  <a href="{{ url('front-office/folio') }}?search={{ urlencode($g['reserve_id'] ?? $gName) }}&all_dates=1" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition-colors">
                    View Folio
                  </a>
                  @if(!empty($g['room_number']) && $g['room_number'] !== '-' && $g['room_number'] !== 'Assigned')
                    <a href="{{ url('front-office/checkout') }}?search=R{{ $g['room_number'] }}&all_dates=1&booking_id={{ $g['booking_id'] ?? '' }}&action=settle" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-purple-50 hover:bg-purple-100 text-purple-800 border border-purple-200 transition-colors">
                      Settle
                    </a>
                  @endif
                @endif
              </div>
            </div>

            <div class="mt-3 pt-2.5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs font-mono">
              <div class="flex flex-wrap items-center gap-2.5 text-slate-500">
                <span>In: <b class="text-slate-800">{{ $g['checkin_date'] ?? '-' }}</b></span>
                <span class="text-slate-300">&bull;</span>
                <span>Out: <b class="text-slate-800">{{ $g['checkout_date'] ?? '-' }}</b></span>
                @if(!empty($g['nights']))
                  <span class="text-slate-300">&bull;</span>
                  <span>{{ $g['nights'] }} Night(s)</span>
                @endif
                @if(!empty($g['pax_count']))
                  <span class="text-slate-300">&bull;</span>
                  <span class="font-bold text-indigo-700">{{ $g['pax_count'] }} Pax</span>
                @endif
              </div>
              <div class="flex items-center gap-3">
                @if(($g['advance'] ?? 0) > 0)
                  <span class="text-emerald-600 font-bold">Adv: ₹ {{ number_format($g['advance'], 2) }}</span>
                @endif
                <span class="font-black {{ ($g['balance'] ?? 0) > 0.01 ? 'text-rose-600' : 'text-emerald-600' }}">
                  {{ ($g['balance'] ?? 0) > 0.01 ? ('Due: ₹ ' . number_format($g['balance'], 2)) : '✓ Settled' }}
                </span>
              </div>
            </div>

            @if(!empty($g['additional_guests']) && count($g['additional_guests']) > 0)
              <div class="mt-2 flex flex-wrap gap-1.5 items-center">
                <span class="text-[11px] font-bold text-slate-400">Extra Pax:</span>
                @foreach($g['additional_guests'] as $ag)
                  <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[11px] font-semibold">{{ $ag['name'] ?? 'Guest' }}</span>
                @endforeach
              </div>
            @endif
          </div>
        @endforeach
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
      if (match) visibleCount++;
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
