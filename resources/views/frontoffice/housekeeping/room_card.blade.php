@php
  $latestHk = $room->latestHousekeepingHistory;
  $hkStatus = $latestHk?->housekeepingStatus?->name ?? 'Clean';
  $hkStatusLower = strtolower($hkStatus);
  $taskStatus = strtolower($latestHk?->status ?? 'pending');
  
  $isClean = (bool)preg_match('/clean|sanit|ready|inspected/i', $hkStatusLower);
  $isDirty = (bool)preg_match('/dirty|due|cleaning/i', $hkStatusLower);
  $isInspect = (bool)preg_match('/inspect|touch/i', $hkStatusLower);
  
  $cardStateClass = 'pms-border-slate-200';
  $hkBadgeClass = 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200';
  if ($isDirty) {
      $cardStateClass = 'pms-border-amber-300 pms-bg-amber-50-20';
      $hkBadgeClass = 'pms-bg-amber-50 pms-text-amber-700 pms-border-amber-200';
  } elseif ($isInspect) {
      $cardStateClass = 'pms-border-cyan-300 pms-bg-cyan-50-20';
      $hkBadgeClass = 'pms-bg-cyan-50 pms-text-cyan-700 pms-border-cyan-200';
  }

  $opStatus = $room->latestOperationalHistory?->operationalStatus?->name ?? 'Active';
  $isMaintenance = (bool)preg_match('/maintenance|block|order/i', strtolower($opStatus));
  if ($isMaintenance) {
      $cardStateClass = 'pms-border-rose-300 pms-bg-rose-50-20';
  }

  $isOccupied = !empty($room->currentBooking);
  $guestName = $room->currentBooking?->guest?->guest_name ?? null;
  $guestTitle = $room->currentBooking?->guest?->title?->title ?? '';
  $lastUpdated = $latestHk?->created_at ? $latestHk->created_at->diffForHumans() : 'Recently';

  $cleanStateObj = $housekeepingStates->first(fn($s) => $s->type === 'completed_task') ?? $housekeepingStates->first(fn($s) => preg_match('/clean|ready/i', $s->name)) ?? $housekeepingStates->first();
  $dirtyStateObj = $housekeepingStates->first(fn($s) => $s->type === 'assign_task') ?? $housekeepingStates->first(fn($s) => preg_match('/dirty/i', $s->name)) ?? $housekeepingStates->skip(1)->first();
  $cleanStateId = $cleanStateObj ? $cleanStateObj->id : 1;
  $dirtyStateId = $dirtyStateObj ? $dirtyStateObj->id : 2;
  $isStateCompletedType = ($latestHk?->housekeepingStatus?->type === 'completed_task');
@endphp

<div class="bg-white border rounded-4 p-3 shadow-sm pms-hover-shadow-md pms-transition-all d-flex flex-column justify-content-between pms-gap-3 hk-room-card {{ $cardStateClass }}" id="roomCard-{{ $room->id }}">
  <div class="d-flex align-items-start justify-content-between gap-2 hk-room-header">
    <div class="d-flex align-items-center pms-gap-2-5 hk-room-title-box">
      <input type="checkbox" class="pms-w-4 pms-h-4 rounded-1 pms-border-slate-300 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-cursor-pointer hk-check-box room-select-box" value="{{ $room->id }}" onchange="onRoomCheckboxChange()">
      <div>
        <div class="pms-text-base fw-bolder pms-text-slate-900 font-monospace lh-sm hk-room-number">Room {{ $room->room_number }}</div>
        <div class="pms-text-11px fw-bold pms-text-slate-500 hk-room-cat">{{ $room->categoryRelation?->name ?? 'Standard' }} &bull; Floor {{ $room->floorRelation?->floor ?? '1' }}</div>
      </div>
    </div>
    <div class="d-flex flex-column align-items-end gap-1 hk-badges-col">
      <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold text-uppercase border hk-badge {{ $hkBadgeClass }}">
        <i class="fa-solid {{ $isClean ? 'fa-circle-check pms-text-emerald-500' : ($isDirty ? 'fa-broom pms-text-amber-500' : 'fa-clipboard-check pms-text-cyan-500') }}"></i>
        {{ $hkStatus }}
      </span>
      <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold text-uppercase border hk-badge {{ $isOccupied ? 'pms-bg-rose-50 pms-text-rose-700 pms-border-rose-200' : 'pms-bg-slate-100 pms-text-slate-600 pms-border-slate-200' }}">
        <i class="fa-solid {{ $isOccupied ? 'fa-user-check pms-text-rose-500' : 'fa-door-open pms-text-slate-400' }}"></i>
        {{ $isOccupied ? 'Occupied' : 'Vacant' }}
      </span>
      @if($isMaintenance)
        <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold text-uppercase border pms-bg-purple-50 pms-text-purple-700 pms-border-purple-200 hk-badge">
          <i class="fa-solid fa-wrench pms-text-purple-500"></i> {{ $opStatus }}
        </span>
      @endif
    </div>
  </div>

  <div class="pms-bg-slate-50-80 rounded-3 pms-p-2-5 d-flex flex-column gap-1 pms-text-xs hk-room-body">
    <div class="d-flex justify-content-between align-items-center pms-text-slate-600 hk-detail-row">
      <span class="pms-text-11px fw-bold">Occupant:</span>
      <strong class="pms-text-slate-900 fw-bold text-truncate pms-max-w-140px">{{ $isOccupied ? trim($guestTitle . ' ' . $guestName) : 'Vacant' }}</strong>
    </div>
    <div class="d-flex justify-content-between align-items-center pms-text-slate-600 hk-detail-row">
      <span class="pms-text-11px fw-bold">Bedding:</span>
      <strong class="pms-text-slate-800 fw-semibold pms-text-11px">{{ $room->beddingConfigRelation?->name ?? 'Standard Bed' }}</strong>
    </div>
    <div class="d-flex justify-content-between align-items-center pms-text-slate-600 hk-detail-row">
      <span class="pms-text-11px fw-bold">Task Status:</span>
      <strong class="text-capitalize d-flex align-items-center gap-1 pms-text-11px fw-bold {{ $taskStatus === 'complete' ? 'pms-text-emerald-700' : 'pms-text-amber-700' }}">
        <i class="fa-solid {{ $taskStatus === 'complete' ? 'fa-check pms-text-emerald-500' : 'fa-clock pms-text-amber-500' }}"></i>
        {{ $taskStatus }}
      </strong>
    </div>
    <div class="d-flex justify-content-between align-items-center pms-text-slate-600 hk-detail-row">
      <span class="pms-text-11px fw-bold">Last Updated:</span>
      <strong class="pms-text-slate-400 fw-semibold pms-text-10px">{{ $lastUpdated }}</strong>
    </div>
  </div>

  <div class="d-flex align-items-center justify-content-between pms-gap-1-5 pt-2 border-top pms-border-slate-100 hk-room-actions">
    @if($isCompleteSection === true || $isStateCompletedType)
      <button type="button" class="pms-flex-1 d-inline-flex align-items-center justify-content-center pms-gap-1-5 pms-px-2-5 pms-py-1-5 pms-text-xs fw-bold rounded-2 border pms-border-amber-200 pms-bg-amber-50 pms-hover-bg-amber-100 pms-text-amber-800 pms-transition-all hk-btn-quick btn-mark-dirty" onclick="quickUpdateStatus({{ $room->id }}, {{ $dirtyStateId }}, 'Dirty')">
        <i class="fa-solid fa-rotate-left pms-text-amber-600"></i> <span class="text-truncate">Mark Dirty</span>
      </button>
    @else
      <button type="button" class="pms-flex-1 d-inline-flex align-items-center justify-content-center pms-gap-1-5 pms-px-2-5 pms-py-1-5 pms-text-xs fw-bold rounded-2 border pms-border-emerald-200 pms-bg-emerald-50 pms-hover-bg-emerald-100 pms-text-emerald-800 pms-transition-all hk-btn-quick btn-mark-clean" onclick="quickUpdateStatus({{ $room->id }}, {{ $cleanStateId }}, 'Clean')">
        <i class="fa-solid fa-check-double pms-text-emerald-600"></i> <span class="text-truncate">Mark Clean</span>
      </button>
    @endif

    <button type="button" class="d-inline-flex align-items-center justify-content-center gap-1 pms-px-2-5 pms-py-1-5 pms-text-xs fw-bold rounded-2 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-transition-all hk-btn-quick" onclick="openRoomStatusModal({{ $room->id }}, '{{ $room->room_number }}', {{ $latestHk?->housekeeping_status_id ?? $cleanStateId }}, '{{ $taskStatus }}')" title="Change Status">
      <i class="fa-solid fa-pen-to-square pms-text-indigo-500"></i>
    </button>

    <button type="button" class="pms-w-8 pms-h-8 rounded-2 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-600 d-flex align-items-center justify-content-center pms-text-xs pms-transition-all hk-btn-history" title="Inspection & Cleaning History" onclick="viewRoomHistory({{ $room->id }}, '{{ $room->room_number }}')">
      <i class="fa-solid fa-clock-rotate-left pms-text-cyan-600"></i>
    </button>
  </div>
</div>
