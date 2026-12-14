@extends('frontoffice.layouts.app')

@section('title', 'Arrival Dossier - ' . ($booking->reserve_id ?: 'RES-' . $booking->id))

@section('content')
@php
  $pg = $booking->guest;
  $primaryName = ($pg?->title?->name ? $pg->title->name . ' ' : '') . ($pg?->guest_name ?? 'Guest');
  $allBookings = collect([$booking])->concat($booking->additionalBookings ?? collect());
  $reserveId = $booking->reserve_id ?: ('RES-' . $booking->id);
  $isLocked = in_array($booking->status, ['Checked Out', 'Cancelled', 'Settlement Done']);
  $cIn = $booking->checkin_date ?: $booking->reserve_date;
  $cInTime = $booking->checkin_time ?: $booking->reserve_time;
  $cOut = $booking->checkout_date;
  $cOutTime = $booking->checkout_time ?: '11:00:00';
  $qSum = $quotaSummary ?? $booking->getRoomQuotaSummary();
  $reqGuests = max($allBookings->count(), (int)($qSum['requested_guests'] ?? 1));
  $reqChildren = (int)($qSum['requested_children'] ?? ($booking->requested_children ?? 0));
  $reqRooms = max(1, (int)($qSum['requested_rooms'] ?? 1));
  $extraSvcList = $extraServices ?? collect();
  $extraSvcTotal = (float)$extraSvcList->sum('total_amount');

  $allDocs = [];
  foreach ($allBookings as $bDocRow) {
    $gDoc = $bDocRow->guest;
    $gDocs = is_array($gDoc?->documents) ? $gDoc->documents : (is_string($gDoc?->documents) ? json_decode($gDoc->documents, true) : []);
    if (is_array($gDocs)) {
      foreach ($gDocs as $dItem) {
        $url = is_array($dItem) ? ($dItem['url'] ?? ($dItem['path'] ?? '')) : $dItem;
        if ($url) {
          $allDocs[] = ['url' => $url, 'guest' => $gDoc?->guest_name ?? 'Guest'];
        }
      }
    }
  }
  $companyName = $booking->company?->name ?: ($booking->new_company_name ?: ($booking->company_name ?: $pg?->company_name));
  $companyGst = $booking->company?->gstin ?: ($booking->new_company_gstin ?: ($booking->company_gst ?: $pg?->company_gst));
  $companyAddr = $booking->company?->address ?: ($booking->new_company_address ?: ($booking->company_address ?: $pg?->company_address));
  $companyPhone = $booking->company?->phone ?: ($booking->new_company_phone ?: null);
@endphp

<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 d-flex flex-column gap-3 pms-page-container">

    <!-- Header -->
    <div class="bg-white border pms-border-slate-200 rounded-3 p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between pms-gap-3">
      <div class="d-flex align-items-center pms-gap-3 pms-flex-1 pms-min-w-0">
        <a href="{{ route('frontoffice.arrivals') }}" class="pms-w-9 pms-h-9 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center pms-transition-colors flex-shrink-0" title="Back to Arrivals">
          <i class="fa-solid fa-arrow-left pms-text-xs"></i>
        </a>
        <div class="pms-min-w-0 pms-flex-1">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="pms-text-base pms-sm-text-lg fw-bold pms-text-slate-900 m-0">{{ $primaryName }}</h1>
            <span class="px-2 pms-py-0-5 rounded-1 pms-bg-slate-100 border pms-border-slate-200 pms-text-slate-700 pms-text-11px font-monospace fw-semibold flex-shrink-0">{{ $reserveId }}</span>
            <span class="px-2 pms-py-0-5 rounded-1 pms-bg-slate-800 text-white pms-text-11px fw-semibold text-uppercase flex-shrink-0">{{ $booking->status }}</span>
          </div>
          <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5 m-0">
            {{ $booking->registrationType?->name ?? 'Regular' }} &bull; {{ $booking->reservationMode?->name ?? 'Front Desk' }} &bull; {{ $reqGuests }} Guest(s){{ $reqChildren > 0 ? ' + ' . $reqChildren . ' Child' : '' }} &bull; {{ $reqRooms }} Room(s)
          </p>
        </div>
      </div>

      <div class="d-flex align-items-center pms-gap-1-5 flex-wrap flex-shrink-0">
        @if(!$isLocked)
          <a href="{{ route('frontoffice.arrivals.assign-room.page', $booking->id) }}"
             class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold pms-transition-colors text-decoration-none">
            <i class="fa-solid fa-door-open"></i>
            <span>Assign Room / Check-In</span>
          </a>
          <a href="{{ route('frontoffice.folio.extend-stay', ['id' => $booking->id, 'back' => 'arrivals']) }}"
             class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 bg-white pms-hover-bg-slate-50 border pms-border-slate-200 pms-text-slate-700 pms-text-xs fw-semibold pms-transition-colors text-decoration-none">
            <i class="fa-solid fa-calendar-plus pms-text-slate-400"></i>
            <span>Extend Stay</span>
          </a>
        @endif
      </div>
    </div>

    <!-- Main 2-Column Content -->
    <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-12 gap-3 align-items-start">

      <!-- Left Column: Guest Profile, Rooms, Documents -->
      <div class="pms-lg-col-span-7 pms-space-y-4">

        <!-- Primary Guest Profile -->
        <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm">
          <h2 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pms-pb-2-5 pms-mb-3 border-bottom pms-border-slate-100 d-flex align-items-center gap-2">
            <i class="fa-solid fa-user-tie pms-text-indigo-600"></i> Primary Guest Details
          </h2>
          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-md-grid-cols-3 pms-gap-3 pms-text-xs">
            <div>
              <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Full Name</div>
              <div class="fw-bold pms-text-slate-800 pms-mt-0-5">{{ $primaryName }}</div>
            </div>
            <div>
              <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Mobile / Phone</div>
              <div class="font-monospace fw-bold pms-text-slate-800 pms-mt-0-5">{{ $pg?->mobile ?: 'N/A' }}</div>
            </div>
            <div>
              <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Email</div>
              <div class="fw-semibold pms-text-slate-700 pms-mt-0-5 text-truncate">{{ $pg?->email ?: 'N/A' }}</div>
            </div>
            <div>
              <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">City</div>
              <div class="fw-semibold pms-text-slate-700 pms-mt-0-5">{{ $pg?->city ?: 'N/A' }}</div>
            </div>
            <div>
              <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Nationality</div>
              <div class="fw-semibold pms-text-slate-700 pms-mt-0-5">{{ $pg?->nationality?->name ?? 'Indian' }}</div>
            </div>
            <div>
              <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">ID Proof</div>
              <div class="fw-semibold pms-text-slate-700 pms-mt-0-5">{{ $pg?->idCardType?->name ?? 'ID' }}: {{ $pg?->id_card_number ?: 'N/A' }}</div>
            </div>
            <div class="pms-sm-col-span-2 pms-md-col-span-3">
              <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Address</div>
              <div class="fw-medium pms-text-slate-700 pms-mt-0-5">{{ $pg?->guest_address ?: 'N/A' }}</div>
            </div>
          </div>

          @if($pg?->has_privilege_card && $pg?->privilege_card_no)
            <div class="pms-mt-3 pms-p-2-5 rounded-3 pms-bg-amber-50 border pms-border-amber-200 d-flex flex-wrap align-items-center justify-content-between gap-2 pms-text-xs">
              <span class="fw-bold pms-text-amber-800"><i class="fa-solid fa-star pms-text-amber-500 pms-mr-1-5"></i>Privilege Member Card</span>
              <div class="d-flex align-items-center gap-2">
                <span class="font-monospace fw-bolder pms-text-amber-900">{{ $pg->privilege_card_no }}</span>
                @if(($pg->privilege_room_discount_value ?? 0) > 0)
                  <span class="pms-px-1-5 pms-py-0-5 rounded-1 bg-white border pms-border-amber-200 pms-text-10px fw-bold pms-text-amber-800">
                    Room: {{ ($pg->privilege_room_discount_type ?? 'percentage') === 'amount' ? '₹' : '' }}{{ (float)$pg->privilege_room_discount_value }}{{ ($pg->privilege_room_discount_type ?? 'percentage') === 'percentage' ? '%' : '' }}
                  </span>
                @endif
                @if(($pg->privilege_food_discount_value ?? 0) > 0)
                  <span class="pms-px-1-5 pms-py-0-5 rounded-1 bg-white border pms-border-amber-200 pms-text-10px fw-bold pms-text-amber-800">
                    Food: {{ ($pg->privilege_food_discount_type ?? 'percentage') === 'amount' ? '₹' : '' }}{{ (float)$pg->privilege_food_discount_value }}{{ ($pg->privilege_food_discount_type ?? 'percentage') === 'percentage' ? '%' : '' }}
                  </span>
                @endif
              </div>
            </div>
          @endif

          @if($companyName || $companyGst || $companyAddr)
            <div class="pms-mt-3 pms-p-3 rounded-3 pms-bg-indigo-50 border pms-border-indigo-200 pms-space-y-1 pms-text-xs">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="fw-bold pms-text-indigo-800"><i class="fa-solid fa-building pms-mr-1-5"></i>Company / GST: {{ $companyName ?: 'Registered Business' }}</span>
                <span class="font-monospace fw-bold pms-text-indigo-900">GSTIN: {{ $companyGst ?: 'N/A' }}</span>
              </div>
              @if($companyAddr || $companyPhone)
                <div class="pms-text-11px pms-text-indigo-700">
                  {{ $companyAddr ? 'Address: ' . $companyAddr : '' }}{{ $companyAddr && $companyPhone ? ' • ' : '' }}{{ $companyPhone ? 'Phone: ' . $companyPhone : '' }}
                </div>
              @endif
            </div>
          @endif
        </div>

        <!-- Rooms & All Occupants Table -->
        <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm">
          <h2 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pms-pb-2-5 pms-mb-3 border-bottom pms-border-slate-100 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <span class="d-flex align-items-center gap-2"><i class="fa-solid fa-bed pms-text-indigo-600"></i> Allotted Rooms &amp; Guests ({{ $allBookings->count() }} Named / {{ $reqGuests }} Guests{{ $reqChildren > 0 ? ' + ' . $reqChildren . ' Child' : '' }})</span>
            <span class="pms-text-10px fw-bold px-2 pms-py-0-5 rounded-pill pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200">
              Rooms: {{ $qSum['checked_in_rooms_count'] ?? 0 }}/{{ $reqRooms }} Checked In
            </span>
          </h2>
          @php
            $nightsCnt = max(1, (int)($booking->total_nights ?: 1));
            $namedNightlySum = $allBookings->sum(fn($x) => (float)($x->room_rate > 0 ? $x->room_rate : ($x->room?->rate ?? 0)));
            $expectedNightlyFromTotal = round((float)$booking->total_amount / $nightsCnt, 2);
            $pendingSlotCount = max(0, max($reqRooms, $reqGuests) - $allBookings->count());
            $pendingPerSlotRate = ($pendingSlotCount > 0 && $expectedNightlyFromTotal > $namedNightlySum)
              ? round(($expectedNightlyFromTotal - $namedNightlySum) / max(1, max($reqRooms - $allBookings->count(), 1)), 2)
              : 0;
          @endphp
          <div class="overflow-x-auto border pms-border-slate-200 rounded-3">
            <table class="w-100 pms-border-collapse pms-text-xs">
              <thead>
                <tr class="pms-bg-slate-50 pms-text-slate-700 border-bottom pms-border-slate-200 pms-text-10-5px text-uppercase pms-tracking-wider">
                  <th class="py-2 pms-px-2-5 text-center fw-bold pms-w-10">#</th>
                  <th class="py-2 pms-px-2-5 text-start fw-bold">Room / Category</th>
                  <th class="py-2 pms-px-2-5 text-start fw-bold">Guest &amp; Contact</th>
                  <th class="py-2 pms-px-2-5 text-start fw-bold">ID Proof &amp; Address</th>
                  <th class="py-2 pms-px-2-5 text-end fw-bold">Tariff / Night</th>
                  <th class="py-2 pms-px-2-5 text-center fw-bold">Status</th>
                </tr>
              </thead>
              <tbody class="pms-divide-y pms-divide-slate-100">
                @foreach($allBookings as $bItem)
                  @php
                    $bGuest = $bItem->guest;
                    $bName = ($bGuest?->title?->name ? $bGuest->title->name . ' ' : '') . ($bGuest?->guest_name ?? 'Guest');
                    $rm = $bItem->room;
                    $rowRate = (float)($bItem->room_rate > 0 ? $bItem->room_rate : ($rm?->rate ?? 0));
                  @endphp
                  <tr class="pms-hover-bg-slate-50-70">
                    <td class="pms-py-2-5 pms-px-2-5 text-center font-monospace fw-bold pms-text-slate-500">{{ $loop->iteration }}</td>
                    <td class="pms-py-2-5 pms-px-2-5">
                      @if($rm)
                        <span class="px-2 pms-py-0-5 rounded-1 pms-bg-indigo-600 text-white font-monospace fw-bolder pms-text-11px">R{{ $rm->room_number }}</span>
                        <div class="fw-bold pms-text-slate-800 pms-mt-0-5">{{ $rm->categoryRelation?->name ?? 'Standard' }}</div>
                        <div class="pms-text-10-5px pms-text-slate-500">Floor {{ $rm->floorRelation?->floor ?? '1' }}{{ $rm->beddingConfigRelation?->name ? ' • ' . $rm->beddingConfigRelation->name : '' }}</div>
                      @else
                        <span class="px-2 pms-py-0-5 rounded-1 pms-bg-amber-100 pms-text-amber-800 border pms-border-amber-300 fw-bold pms-text-10-5px">Unassigned</span>
                        <div class="fw-bold pms-text-slate-700 pms-mt-0-5">{{ $bItem->categoryRelation?->name ?? 'Standard' }}</div>
                      @endif
                    </td>
                    <td class="pms-py-2-5 pms-px-2-5">
                      <div class="fw-bold pms-text-slate-800 d-flex align-items-center pms-gap-1-5 flex-wrap">
                        <span>{{ $bName }}</span>
                        @if($loop->first)
                          <span class="pms-px-1-5 pms-py-0-2 rounded-1 pms-bg-indigo-100 pms-text-indigo-700 pms-text-9px fw-bolder text-uppercase">Primary</span>
                        @endif
                      </div>
                      <div class="font-monospace pms-text-11px pms-text-slate-500">{{ $bGuest?->mobile ?: 'N/A' }}</div>
                      @if($bGuest?->email)
                        <div class="pms-text-10-5px pms-text-slate-400">{{ $bGuest->email }}</div>
                      @endif
                      @if($bGuest?->has_privilege_card && $bGuest?->privilege_card_no)
                        <span class="d-inline-block pms-mt-0-5 pms-px-1-5 pms-py-0-2 rounded-1 pms-bg-amber-100 pms-text-amber-800 pms-text-9-5px fw-bold">Priv: {{ $bGuest->privilege_card_no }}</span>
                      @endif
                    </td>
                    <td class="pms-py-2-5 pms-px-2-5 pms-text-11px pms-text-slate-600">
                      <div><strong class="pms-text-slate-700">{{ $bGuest?->idCardType?->name ?? 'ID' }}:</strong> {{ $bGuest?->id_card_number ?: 'N/A' }}</div>
                      @if($bGuest?->city || $bGuest?->guest_address)
                        <div class="pms-text-slate-400 pms-mt-0-5">{{ trim(($bGuest?->guest_address ? $bGuest->guest_address . ', ' : '') . ($bGuest?->city ?: ''), ', ') }}</div>
                      @endif
                    </td>
                    <td class="pms-py-2-5 pms-px-2-5 text-end font-monospace fw-bolder pms-text-slate-800 text-nowrap">
                      ₹ {{ number_format($rowRate, 2) }}
                    </td>
                    <td class="pms-py-2-5 pms-px-2-5 text-center">
                      <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-slate-100 pms-text-slate-700">{{ $bItem->status }}</span>
                    </td>
                  </tr>
                @endforeach
                @for($sIdx = 0; $sIdx < $pendingSlotCount; $sIdx++)
                  @php
                    $slotNumber = $allBookings->count() + $sIdx + 1;
                    $showSlotRate = ($allBookings->count() + $sIdx) < $reqRooms ? $pendingPerSlotRate : 0;
                  @endphp
                  <tr class="pms-bg-amber-50-30">
                    <td class="py-2 pms-px-2-5 text-center font-monospace fw-bold pms-text-slate-400">{{ $slotNumber }}</td>
                    <td class="py-2 pms-px-2-5">
                      <span class="px-2 pms-py-0-5 rounded-1 pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200 fw-bold pms-text-10px">Pending Slot</span>
                    </td>
                    <td class="py-2 pms-px-2-5 pms-text-slate-400 fst-italic">Guest #{{ $slotNumber }} (To be filled at Assign Room)</td>
                    <td class="py-2 pms-px-2-5 pms-text-slate-400">-</td>
                    <td class="py-2 pms-px-2-5 text-end font-monospace fw-bold pms-text-slate-600">₹ {{ number_format($showSlotRate, 2) }}</td>
                    <td class="py-2 pms-px-2-5 text-center">
                      <span class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-amber-50 pms-text-amber-700">Pending</span>
                    </td>
                  </tr>
                @endfor
              </tbody>
            </table>
          </div>
        </div>

        <!-- KYC Documents -->
        @if(count($allDocs) > 0)
          <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm">
            <h2 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pms-pb-2-5 pms-mb-3 border-bottom pms-border-slate-100 d-flex align-items-center gap-2">
              <i class="fa-solid fa-id-card pms-text-emerald-600"></i> Uploaded KYC Documents ({{ count($allDocs) }})
            </h2>
            <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-gap-3">
              @foreach($allDocs as $doc)
                <a href="{{ asset($doc['url']) }}" target="_blank" class="d-block border pms-border-slate-200 rounded-3 overflow-hidden pms-hover-shadow-md pms-transition-shadow pms-bg-slate-50">
                  <img src="{{ asset($doc['url']) }}" alt="KYC Document" class="w-100 pms-h-28 pms-object-cover">
                  <div class="px-2 py-1 pms-text-10px fw-bold pms-text-slate-600 text-truncate bg-white border-top pms-border-slate-100">{{ $doc['guest'] }}</div>
                </a>
              @endforeach
            </div>
          </div>
        @endif

      </div>

      <!-- Right Column: Schedule & Billing Summary -->
      <div class="pms-lg-col-span-5 pms-space-y-4">

        <!-- Stay Schedule -->
        <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm">
          <h2 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pms-pb-2-5 pms-mb-3 border-bottom pms-border-slate-100 d-flex align-items-center gap-2">
            <i class="fa-regular fa-calendar-check pms-text-indigo-600"></i> Stay Schedule &amp; Plan
          </h2>
          <div class="bs-grid pms-grid-cols-2 pms-gap-3 pms-text-xs">
            <div class="pms-p-3 rounded-3 pms-bg-emerald-50-70 border pms-border-emerald-200">
              <div class="pms-text-10px fw-bold pms-text-emerald-700 text-uppercase">Check-In</div>
              <div class="font-monospace fw-bolder pms-text-emerald-900 pms-mt-0-5">{{ $cIn ? \Carbon\Carbon::parse($cIn)->format('d M Y') : 'N/A' }}</div>
              <div class="pms-text-11px font-monospace pms-text-emerald-700">{{ $cInTime ? date('h:i A', strtotime($cInTime)) : '-' }}</div>
            </div>
            <div class="pms-p-3 rounded-3 pms-bg-rose-50-70 border pms-border-rose-200">
              <div class="pms-text-10px fw-bold pms-text-rose-700 text-uppercase">Check-Out</div>
              <div class="font-monospace fw-bolder pms-text-rose-900 pms-mt-0-5">{{ $cOut ? \Carbon\Carbon::parse($cOut)->format('d M Y') : 'N/A' }}</div>
              <div class="pms-text-11px font-monospace pms-text-rose-700">{{ date('h:i A', strtotime($cOutTime)) }}</div>
            </div>
          </div>
          <div class="pms-mt-3 d-flex flex-wrap align-items-center justify-content-between gap-2 pms-text-xs pt-2 border-top pms-border-slate-100">
            <span class="fw-semibold pms-text-slate-500">Duration: <b class="pms-text-slate-800">{{ $booking->total_nights ?: 1 }} Night(s)</b></span>
            <span class="fw-semibold pms-text-slate-500">Plan: <b class="pms-text-indigo-700">{{ $booking->plan_name ?: ($booking->plan?->plan_name ?? 'Room Only (EP)') }}</b></span>
          </div>
          <div class="mt-2 bs-grid pms-grid-cols-3 gap-2 pt-2 border-top pms-border-slate-100 text-center pms-text-xs">
            <div class="p-2 rounded-2 pms-bg-indigo-50-70 border pms-border-indigo-100">
              <div class="pms-text-9-5px fw-bold pms-text-indigo-600 text-uppercase">Total Guests</div>
              <div class="font-monospace fw-bolder pms-text-indigo-900">{{ $reqGuests }}</div>
            </div>
            <div class="p-2 rounded-2 pms-bg-amber-50-70 border pms-border-amber-100">
              <div class="pms-text-9-5px fw-bold pms-text-amber-600 text-uppercase">Total Child</div>
              <div class="font-monospace fw-bolder pms-text-amber-900">{{ $reqChildren }}</div>
            </div>
            <div class="p-2 rounded-2 pms-bg-emerald-50-70 border pms-border-emerald-100">
              <div class="pms-text-9-5px fw-bold pms-text-emerald-600 text-uppercase">Rooms Needed</div>
              <div class="font-monospace fw-bolder pms-text-emerald-900">{{ $reqRooms }}</div>
            </div>
          </div>
          <div class="mt-2 d-flex flex-wrap align-items-center justify-content-between gap-2 pms-text-11px pms-text-slate-500 pt-2 border-top pms-border-slate-100">
            <span>Folio: <strong class="font-monospace pms-text-slate-700">{{ $booking->folio_number ?: 'N/A' }}</strong></span>
            <span>Booked: <strong class="font-monospace pms-text-slate-700">{{ $booking->created_at ? $booking->created_at->format('d M Y, h:i A') : '-' }}</strong></span>
          </div>
        </div>

        @if($extraSvcList->count() > 0)
          <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm pms-space-y-2 pms-text-xs">
            <h2 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pb-2 border-bottom pms-border-slate-100 d-flex align-items-center justify-content-between">
              <span class="d-flex align-items-center gap-2"><i class="fa-solid fa-concierge-bell pms-text-amber-600"></i> Extra Services ({{ $extraSvcList->count() }})</span>
              <span class="font-monospace fw-bolder pms-text-slate-800">₹ {{ number_format($extraSvcTotal, 2) }}</span>
            </h2>
            <div class="pms-space-y-1-5">
              @foreach($extraSvcList as $es)
                <div class="d-flex justify-content-between pms-text-slate-600">
                  <span>{{ $es->service_name }} <span class="pms-text-slate-400">x {{ $es->quantity }}</span></span>
                  <span class="font-monospace fw-bold pms-text-slate-800">₹ {{ number_format((float)$es->total_amount, 2) }}</span>
                </div>
              @endforeach
            </div>
          </div>
        @endif

        <!-- Billing Summary -->
        <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm pms-space-y-2 pms-text-xs">
          <h2 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pms-pb-2-5 mb-2 border-bottom pms-border-slate-100 d-flex align-items-center gap-2">
            <i class="fa-solid fa-indian-rupee-sign pms-text-emerald-600"></i> Reservation Billing Summary
          </h2>
          <div class="d-flex justify-content-between pms-text-slate-600">
            <span>Gross Room Tariff</span>
            <span class="font-monospace fw-bold pms-text-slate-800">₹ {{ number_format((float)$booking->total_amount, 2) }}</span>
          </div>
          @if((float)($booking->plan_price ?? 0) > 0)
            <div class="d-flex justify-content-between pms-text-slate-600">
              <span>Meal Plan Charges</span>
              <span class="font-monospace fw-bold pms-text-slate-800">₹ {{ number_format((float)$booking->plan_price, 2) }}</span>
            </div>
          @endif
          @if($extraSvcTotal > 0)
            <div class="d-flex justify-content-between pms-text-slate-600">
              <span>Extra Services</span>
              <span class="font-monospace fw-bold pms-text-slate-800">₹ {{ number_format($extraSvcTotal, 2) }}</span>
            </div>
          @endif
          @if((float)$booking->discount_amount > 0)
            <div class="d-flex justify-content-between pms-text-emerald-700">
              <span>Discount ({{ (float)$booking->discount_percentage }}%)</span>
              <span class="font-monospace fw-bold">- ₹ {{ number_format((float)$booking->discount_amount, 2) }}</span>
            </div>
          @endif
          @if((float)($booking->universal_discount_amount ?? 0) > 0)
            <div class="d-flex justify-content-between pms-text-emerald-700">
              <span>Universal Discount</span>
              <span class="font-monospace fw-bold">- ₹ {{ number_format((float)$booking->universal_discount_amount, 2) }}</span>
            </div>
          @endif
          @if((float)($booking->food_advance ?? 0) > 0 || (float)($booking->food_value ?? 0) > 0)
            <div class="d-flex justify-content-between pms-text-indigo-700">
              <span>Company Food Benefit</span>
              <span class="font-monospace fw-bold">
                @if((float)($booking->food_advance ?? 0) > 0) Adv: ₹{{ number_format((float)$booking->food_advance, 2) }} @endif
                @if((float)($booking->food_value ?? 0) > 0) Disc: {{ ($booking->food_discount ?? 'percentage') === 'amount' ? '₹' : '' }}{{ (float)$booking->food_value }}{{ ($booking->food_discount ?? 'percentage') === 'percentage' ? '%' : '' }} @endif
              </span>
            </div>
          @endif
          <div class="d-flex justify-content-between pms-text-slate-600">
            <span>GST ({{ (float)$booking->gst_percentage }}% &bull; {{ ucfirst($booking->gst_type ?: 'exclusive') }})</span>
            <span class="font-monospace fw-bold pms-text-slate-800">₹ {{ number_format((float)$booking->gst_amount, 2) }}</span>
          </div>
          @if((float)$booking->gst_amount > 0)
            <div class="d-flex justify-content-between pms-text-11px pms-text-slate-500 pms-pl-3">
              <span>CGST ({{ (float)$booking->gst_percentage / 2 }}%) + SGST ({{ (float)$booking->gst_percentage / 2 }}%)</span>
              <span class="font-monospace">₹ {{ number_format((float)$booking->gst_amount / 2, 2) }} + ₹ {{ number_format((float)$booking->gst_amount / 2, 2) }}</span>
            </div>
          @endif
          <div class="d-flex justify-content-between pt-2 border-top pms-border-slate-200 pms-text-sm fw-bolder pms-text-slate-900">
            <span>Total Payable</span>
            <span class="font-monospace">₹ {{ number_format((float)$booking->payable_amount, 2) }}</span>
          </div>
          <div class="d-flex justify-content-between pms-text-emerald-700 fw-bold">
            <span>Advance Deposit Paid</span>
            <span class="font-monospace">- ₹ {{ number_format((float)$booking->advance_amount, 2) }}</span>
          </div>
          <div class="mt-2 pms-p-3 rounded-3 {{ (float)$booking->balance > 0.01 ? 'pms-bg-rose-50 border pms-border-rose-200 pms-text-rose-800' : 'pms-bg-emerald-50 border pms-border-emerald-200 pms-text-emerald-800' }} d-flex align-items-center justify-content-between fw-bolder">
            <span class="text-uppercase pms-text-11px">Net Balance Due</span>
            <span class="font-monospace pms-text-base">₹ {{ number_format((float)$booking->balance, 2) }}</span>
          </div>

          @if(($booking->payments ?? collect())->count() > 0)
            <div class="pms-mt-3 pms-p-3 rounded-3 pms-bg-emerald-50-50 border pms-border-emerald-200 pms-space-y-1-5">
              <div class="pms-text-10-5px fw-bold text-uppercase pms-tracking-wider pms-text-emerald-800 d-flex align-items-center pms-gap-1-5">
                <i class="fa-solid fa-money-bill-wave pms-text-emerald-600"></i> Advance / Payment History ({{ $booking->payments->count() }})
              </div>
              @foreach($booking->payments as $pay)
                <div class="d-flex align-items-center justify-content-between pms-text-11px bg-white border pms-border-emerald-100 rounded-2 pms-px-2-5 pms-py-1-5">
                  <div>
                    <span class="fw-bold pms-text-slate-800">{{ $pay->paymentMode?->name ?? ($pay->payment_type ?: 'Payment') }}</span>
                    <span class="pms-text-slate-400 font-monospace ms-1">{{ $pay->payment_date ? \Carbon\Carbon::parse($pay->payment_date)->format('d M Y') : ($pay->created_at ? $pay->created_at->format('d M Y') : '') }}</span>
                  </div>
                  <span class="font-monospace fw-bolder pms-text-emerald-700">₹ {{ number_format((float)$pay->amount, 2) }}</span>
                </div>
              @endforeach
            </div>
          @endif

          @php
            $allRemarks = [];
            $isMeaningful = fn ($val) => !empty($val) && !in_array(strtolower(trim((string)$val)), ['none', '-', 'n/a', 'null']);

            if ($isMeaningful($booking->remarks)) {
                $allRemarks[] = ['source' => 'Booking', 'text' => trim((string)$booking->remarks), 'meta' => null];
            }
            foreach ($booking->payments ?? [] as $pay) {
                if ($isMeaningful($pay->payment_remarks)) {
                    $pAmt = (float)($pay->amount ?? 0);
                    $pDate = $pay->payment_date ? \Carbon\Carbon::parse($pay->payment_date)->format('d M') : ($pay->created_at ? $pay->created_at->format('d M') : '');
                    $meta = ($pAmt > 0 ? '₹' . number_format($pAmt, 0) : '') . ($pDate ? ($pAmt > 0 ? ' • ' : '') . $pDate : '');
                    $allRemarks[] = [
                        'source' => $pay->payment_type ?: 'Payment',
                        'text' => trim((string)$pay->payment_remarks),
                        'meta' => $meta ?: null,
                    ];
                }
            }
            foreach ($booking->settlements ?? [] as $stl) {
                if ($isMeaningful($stl->remarks)) {
                    $allRemarks[] = ['source' => 'Settlement', 'text' => trim((string)$stl->remarks), 'meta' => null];
                }
            }
            foreach ($booking->additionalBookings ?? [] as $ab) {
                if ($isMeaningful($ab->remarks)) {
                    $allRemarks[] = ['source' => 'Additional Room', 'text' => trim((string)$ab->remarks), 'meta' => null];
                }
            }
          @endphp
          @if(count($allRemarks) > 0)
            @php
              $isBookingCancelled = in_array(strtolower($booking->status ?? ''), ['cancelled', 'cancel']);
            @endphp
            <div class="pms-mt-3 pms-p-3 rounded-3 {{ $isBookingCancelled ? 'pms-bg-rose-50-70 border pms-border-rose-200' : 'pms-bg-slate-50 border pms-border-slate-200' }} pms-space-y-2">
              <div class="pms-text-10-5px fw-bold text-uppercase pms-tracking-wider {{ $isBookingCancelled ? 'pms-text-rose-700' : 'pms-text-slate-500' }} d-flex align-items-center pms-gap-1-5">
                <i class="fa-regular fa-note-sticky {{ $isBookingCancelled ? 'pms-text-rose-600' : 'pms-text-indigo-500' }}"></i> Remarks ({{ count($allRemarks) }})
              </div>
              <div class="pms-space-y-1-5">
                @foreach($allRemarks as $rmk)
                  @php
                    $isCancelRmk = ($rmk['source'] === 'Booking' && $isBookingCancelled) || str_contains(strtolower($rmk['text']), 'cancel remark:');
                  @endphp
                  <div class="d-flex align-items-start gap-2 pms-text-11px rounded-2 pms-px-2-5 pms-py-1-5 {{ $isCancelRmk ? 'pms-bg-rose-50 border pms-border-rose-300' : 'bg-white border pms-border-slate-200-80' }}">
                    <span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9-5px fw-bold text-uppercase flex-shrink-0 border {{ $isCancelRmk ? 'pms-bg-rose-100 pms-text-rose-700 pms-border-rose-300' : 'pms-bg-indigo-50 pms-text-indigo-700 pms-border-indigo-200-70' }}">{{ $rmk['source'] }}</span>
                    <div class="{{ $isCancelRmk ? 'pms-text-rose-800 fw-semibold' : 'pms-text-slate-700' }} pms-flex-1 pms-min-w-0 text-break">
                      <span>{{ $rmk['text'] }}</span>
                      @if(!empty($rmk['meta']))
                        <span class="pms-text-10px {{ $isCancelRmk ? 'pms-text-rose-500' : 'pms-text-slate-400' }} font-monospace ms-1">({{ $rmk['meta'] }})</span>
                      @endif
                    </div>
                  </div>
                @endforeach
              </div>
            </div>
          @endif
        </div>

      </div>
    </div>

  </div>
</main>
@endsection

@push('scripts')
<script>
  async function updateArrivalStatusPage(bookingId, newStatus) {
    try {
      const res = await fetch(`{{ url('front-office/arrivals') }}/${bookingId}/status`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ status: newStatus })
      });
      const data = await res.json();
      if (data.success) {
        window.location.reload();
      } else {
        alert(data.message || 'Could not update status.');
      }
    } catch (e) {
      alert('Network error updating status.');
    }
  }
</script>
@endpush
