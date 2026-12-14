@php
  $latestHk = $room->latestHousekeepingHistory;
  $hkStatus = $latestHk?->housekeepingStatus?->name ?? 'Clean';
  $hkStatusLower = strtolower($hkStatus);
  $taskStatus = strtolower($latestHk?->status ?? 'pending');
  $isClean = (bool)preg_match('/clean|sanit|ready|inspected/i', $hkStatusLower);
  $isDirty = (bool)preg_match('/dirty|due|cleaning/i', $hkStatusLower);
  $isOccupied = !empty($room->currentBooking);
  $opStatus = $room->latestOperationalHistory?->operationalStatus?->name ?? 'Active';

  $cleanStateObj = $housekeepingStates->first(fn($s) => $s->type === 'completed_task') ?? $housekeepingStates->first(fn($s) => preg_match('/clean|ready/i', $s->name)) ?? $housekeepingStates->first();
  $dirtyStateObj = $housekeepingStates->first(fn($s) => $s->type === 'assign_task') ?? $housekeepingStates->first(fn($s) => preg_match('/dirty/i', $s->name)) ?? $housekeepingStates->skip(1)->first();
  $cleanStateId = $cleanStateObj ? $cleanStateObj->id : 1;
  $dirtyStateId = $dirtyStateObj ? $dirtyStateObj->id : 2;
  $isStateCompletedType = ($latestHk?->housekeepingStatus?->type === 'completed_task');
@endphp

<tr class="border-bottom pms-border-slate-100 pms-hover-bg-slate-50-80 pms-transition-colors pms-text-xs pms-text-slate-700" id="roomRow-{{ $room->id }}">
  <td class="pms-p-3 text-center">
    <input type="checkbox" class="pms-w-4 pms-h-4 rounded-1 pms-border-slate-300 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-cursor-pointer hk-check-box room-select-box" value="{{ $room->id }}" onchange="onRoomCheckboxChange()">
  </td>
  <td class="pms-p-3 font-monospace fw-bolder pms-text-slate-900 pms-text-sm">
    Room {{ $room->room_number }}
  </td>
  <td class="pms-p-3 fw-medium pms-text-slate-600">Floor {{ $room->floorRelation?->floor ?? '1' }}</td>
  <td class="pms-p-3 fw-semibold pms-text-slate-800">{{ $room->categoryRelation?->name ?? 'Standard' }}</td>
  <td class="pms-p-3">
    <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold text-uppercase border hk-badge {{ $isOccupied ? 'pms-bg-rose-50 pms-text-rose-700 pms-border-rose-200' : 'pms-bg-slate-100 pms-text-slate-600 pms-border-slate-200' }}">
      {{ $isOccupied ? 'Occupied' : 'Vacant' }}
    </span>
    @if($isOccupied && $room->currentBooking?->guest)
      <div class="pms-text-11px pms-text-slate-500 fw-medium pms-mt-0-5">{{ $room->currentBooking->guest->guest_name }}</div>
    @endif
  </td>
  <td class="pms-p-3">
    <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold text-uppercase border hk-badge {{ $isClean ? 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200' : ($isDirty ? 'pms-bg-amber-50 pms-text-amber-700 pms-border-amber-200' : 'pms-bg-cyan-50 pms-text-cyan-700 pms-border-cyan-200') }}">
      {{ $hkStatus }}
    </span>
  </td>
  <td class="pms-p-3">
    <span class="text-capitalize d-flex align-items-center gap-1 fw-bold pms-text-xs {{ $taskStatus === 'complete' ? 'pms-text-emerald-700' : 'pms-text-amber-700' }}">
      <i class="fa-solid {{ $taskStatus === 'complete' ? 'fa-check pms-text-emerald-500' : 'fa-clock pms-text-amber-500' }}"></i>
      {{ $taskStatus }}
    </span>
  </td>
  <td class="pms-p-3 pms-text-11px pms-text-slate-400 font-monospace">
    {{ $latestHk?->completion_time ? \Carbon\Carbon::parse($latestHk->completion_time)->format('h:i A') : ($latestHk?->created_at ? $latestHk->created_at->diffForHumans() : 'Recently') }}
  </td>
  <td class="pms-p-3 text-end">
    <div class="d-inline-flex align-items-center pms-gap-1-5 justify-content-end">
      @if($isCompleteSection === true || $isStateCompletedType)
        <button type="button" class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 pms-text-xs fw-bold rounded-2 border pms-border-amber-200 pms-bg-amber-50 pms-hover-bg-amber-100 pms-text-amber-800 pms-transition-all hk-btn-quick btn-mark-dirty" onclick="quickUpdateStatus({{ $room->id }}, {{ $dirtyStateId }}, 'Dirty')">
          <i class="fa-solid fa-rotate-left pms-text-amber-600"></i> To Tasks
        </button>
      @else
        <button type="button" class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 pms-text-xs fw-bold rounded-2 border pms-border-emerald-200 pms-bg-emerald-50 pms-hover-bg-emerald-100 pms-text-emerald-800 pms-transition-all hk-btn-quick btn-mark-clean" onclick="quickUpdateStatus({{ $room->id }}, {{ $cleanStateId }}, 'Clean')">
          <i class="fa-solid fa-check pms-text-emerald-600"></i> Complete
        </button>
      @endif

      <button type="button" class="pms-w-7 pms-h-7 rounded-2 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-600 d-flex align-items-center justify-content-center pms-text-xs pms-transition-all hk-btn-quick" onclick="openRoomStatusModal({{ $room->id }}, '{{ $room->room_number }}', {{ $latestHk?->housekeeping_status_id ?? $cleanStateId }}, '{{ $taskStatus }}')">
        <i class="fa-solid fa-ellipsis"></i>
      </button>

      <button type="button" class="pms-w-7 pms-h-7 rounded-2 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-600 d-flex align-items-center justify-content-center pms-text-xs pms-transition-all hk-btn-history" onclick="viewRoomHistory({{ $room->id }}, '{{ $room->room_number }}')">
        <i class="fa-solid fa-clock-rotate-left"></i>
      </button>
    </div>
  </td>
</tr>
