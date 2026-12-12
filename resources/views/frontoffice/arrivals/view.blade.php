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

<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    <!-- Header -->
    <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
      <div class="flex items-center gap-3 flex-1 min-w-0">
        <a href="{{ route('frontoffice.arrivals') }}" class="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors shrink-0" title="Back to Arrivals">
          <i class="fa-solid fa-arrow-left text-xs"></i>
        </a>
        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-base sm:text-lg font-bold text-slate-900 m-0">{{ $primaryName }}</h1>
            <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-mono font-semibold shrink-0">{{ $reserveId }}</span>
            <span class="px-2 py-0.5 rounded bg-slate-800 text-white text-[11px] font-semibold uppercase shrink-0">{{ $booking->status }}</span>
          </div>
          <p class="text-xs text-slate-500 mt-0.5 m-0">
            {{ $booking->registrationType?->name ?? 'Regular' }} &bull; {{ $booking->reservationMode?->name ?? 'Front Desk' }} &bull; {{ $reqGuests }} Guest(s){{ $reqChildren > 0 ? ' + ' . $reqChildren . ' Child' : '' }} &bull; {{ $reqRooms }} Room(s)
          </p>
        </div>
      </div>

      <div class="flex items-center gap-1.5 flex-wrap shrink-0">
        @if(!$isLocked)
          <a href="{{ route('frontoffice.arrivals.assign-room.page', $booking->id) }}"
             class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition-colors no-underline">
            <i class="fa-solid fa-door-open"></i>
            <span>Assign Room / Check-In</span>
          </a>
          <a href="{{ route('frontoffice.folio.extend-stay', ['id' => $booking->id, 'back' => 'arrivals']) }}"
             class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition-colors no-underline">
            <i class="fa-solid fa-calendar-plus text-slate-400"></i>
            <span>Extend Stay</span>
          </a>
        @endif
      </div>
    </div>

    <!-- Main 2-Column Content -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

      <!-- Left Column: Guest Profile, Rooms, Documents -->
      <div class="lg:col-span-7 space-y-4">

        <!-- Primary Guest Profile -->
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
          <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-3 border-b border-slate-100 flex items-center gap-2">
            <i class="fa-solid fa-user-tie text-indigo-600"></i> Primary Guest Details
          </h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 text-xs">
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">Full Name</div>
              <div class="font-extrabold text-slate-800 mt-0.5">{{ $primaryName }}</div>
            </div>
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">Mobile / Phone</div>
              <div class="font-mono font-bold text-slate-800 mt-0.5">{{ $pg?->mobile ?: 'N/A' }}</div>
            </div>
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">Email</div>
              <div class="font-semibold text-slate-700 mt-0.5 truncate">{{ $pg?->email ?: 'N/A' }}</div>
            </div>
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">City</div>
              <div class="font-semibold text-slate-700 mt-0.5">{{ $pg?->city ?: 'N/A' }}</div>
            </div>
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">Nationality</div>
              <div class="font-semibold text-slate-700 mt-0.5">{{ $pg?->nationality?->name ?? 'Indian' }}</div>
            </div>
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">ID Proof</div>
              <div class="font-semibold text-slate-700 mt-0.5">{{ $pg?->idCardType?->name ?? 'ID' }}: {{ $pg?->id_card_number ?: 'N/A' }}</div>
            </div>
            <div class="sm:col-span-2 md:col-span-3">
              <div class="text-[10px] font-bold text-slate-400 uppercase">Address</div>
              <div class="font-medium text-slate-700 mt-0.5">{{ $pg?->guest_address ?: 'N/A' }}</div>
            </div>
          </div>

          @if($pg?->has_privilege_card && $pg?->privilege_card_no)
            <div class="mt-3 p-2.5 rounded-xl bg-amber-50 border border-amber-200 flex flex-wrap items-center justify-between gap-2 text-xs">
              <span class="font-bold text-amber-800"><i class="fa-solid fa-star text-amber-500 mr-1.5"></i>Privilege Member Card</span>
              <div class="flex items-center gap-2">
                <span class="font-mono font-black text-amber-900">{{ $pg->privilege_card_no }}</span>
                @if(($pg->privilege_room_discount_value ?? 0) > 0)
                  <span class="px-1.5 py-0.5 rounded bg-white border border-amber-200 text-[10px] font-bold text-amber-800">
                    Room: {{ ($pg->privilege_room_discount_type ?? 'percentage') === 'amount' ? '₹' : '' }}{{ (float)$pg->privilege_room_discount_value }}{{ ($pg->privilege_room_discount_type ?? 'percentage') === 'percentage' ? '%' : '' }}
                  </span>
                @endif
                @if(($pg->privilege_food_discount_value ?? 0) > 0)
                  <span class="px-1.5 py-0.5 rounded bg-white border border-amber-200 text-[10px] font-bold text-amber-800">
                    Food: {{ ($pg->privilege_food_discount_type ?? 'percentage') === 'amount' ? '₹' : '' }}{{ (float)$pg->privilege_food_discount_value }}{{ ($pg->privilege_food_discount_type ?? 'percentage') === 'percentage' ? '%' : '' }}
                  </span>
                @endif
              </div>
            </div>
          @endif

          @if($companyName || $companyGst || $companyAddr)
            <div class="mt-3 p-3 rounded-xl bg-indigo-50 border border-indigo-200 space-y-1 text-xs">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-bold text-indigo-800"><i class="fa-solid fa-building mr-1.5"></i>Company / GST: {{ $companyName ?: 'Registered Business' }}</span>
                <span class="font-mono font-bold text-indigo-900">GSTIN: {{ $companyGst ?: 'N/A' }}</span>
              </div>
              @if($companyAddr || $companyPhone)
                <div class="text-[11px] text-indigo-700">
                  {{ $companyAddr ? 'Address: ' . $companyAddr : '' }}{{ $companyAddr && $companyPhone ? ' • ' : '' }}{{ $companyPhone ? 'Phone: ' . $companyPhone : '' }}
                </div>
              @endif
            </div>
          @endif
        </div>

        <!-- Rooms & All Occupants Table -->
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
          <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-3 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
            <span class="flex items-center gap-2"><i class="fa-solid fa-bed text-indigo-600"></i> Allotted Rooms &amp; Guests ({{ $allBookings->count() }} Named / {{ $reqGuests }} Guests{{ $reqChildren > 0 ? ' + ' . $reqChildren . ' Child' : '' }})</span>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">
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
          <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="w-full border-collapse text-xs">
              <thead>
                <tr class="bg-slate-50 text-slate-700 border-b border-slate-200 text-[10.5px] uppercase tracking-wider">
                  <th class="py-2 px-2.5 text-center font-extrabold w-10">#</th>
                  <th class="py-2 px-2.5 text-left font-extrabold">Room / Category</th>
                  <th class="py-2 px-2.5 text-left font-extrabold">Guest &amp; Contact</th>
                  <th class="py-2 px-2.5 text-left font-extrabold">ID Proof &amp; Address</th>
                  <th class="py-2 px-2.5 text-right font-extrabold">Tariff / Night</th>
                  <th class="py-2 px-2.5 text-center font-extrabold">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                @foreach($allBookings as $bItem)
                  @php
                    $bGuest = $bItem->guest;
                    $bName = ($bGuest?->title?->name ? $bGuest->title->name . ' ' : '') . ($bGuest?->guest_name ?? 'Guest');
                    $rm = $bItem->room;
                    $rowRate = (float)($bItem->room_rate > 0 ? $bItem->room_rate : ($rm?->rate ?? 0));
                  @endphp
                  <tr class="hover:bg-slate-50/70">
                    <td class="py-2.5 px-2.5 text-center font-mono font-bold text-slate-500">{{ $loop->iteration }}</td>
                    <td class="py-2.5 px-2.5">
                      @if($rm)
                        <span class="px-2 py-0.5 rounded bg-indigo-600 text-white font-mono font-black text-[11px]">R{{ $rm->room_number }}</span>
                        <div class="font-bold text-slate-800 mt-0.5">{{ $rm->categoryRelation?->name ?? 'Standard' }}</div>
                        <div class="text-[10.5px] text-slate-500">Floor {{ $rm->floorRelation?->floor ?? '1' }}{{ $rm->beddingConfigRelation?->name ? ' • ' . $rm->beddingConfigRelation->name : '' }}</div>
                      @else
                        <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 border border-amber-300 font-bold text-[10.5px]">Unassigned</span>
                        <div class="font-bold text-slate-700 mt-0.5">{{ $bItem->categoryRelation?->name ?? 'Standard' }}</div>
                      @endif
                    </td>
                    <td class="py-2.5 px-2.5">
                      <div class="font-extrabold text-slate-800 flex items-center gap-1.5 flex-wrap">
                        <span>{{ $bName }}</span>
                        @if($loop->first)
                          <span class="px-1.5 py-0.2 rounded bg-indigo-100 text-indigo-700 text-[9px] font-black uppercase">Primary</span>
                        @endif
                      </div>
                      <div class="font-mono text-[11px] text-slate-500">{{ $bGuest?->mobile ?: 'N/A' }}</div>
                      @if($bGuest?->email)
                        <div class="text-[10.5px] text-slate-400">{{ $bGuest->email }}</div>
                      @endif
                      @if($bGuest?->has_privilege_card && $bGuest?->privilege_card_no)
                        <span class="inline-block mt-0.5 px-1.5 py-0.2 rounded bg-amber-100 text-amber-800 text-[9.5px] font-bold">Priv: {{ $bGuest->privilege_card_no }}</span>
                      @endif
                    </td>
                    <td class="py-2.5 px-2.5 text-[11px] text-slate-600">
                      <div><strong class="text-slate-700">{{ $bGuest?->idCardType?->name ?? 'ID' }}:</strong> {{ $bGuest?->id_card_number ?: 'N/A' }}</div>
                      @if($bGuest?->city || $bGuest?->guest_address)
                        <div class="text-slate-400 mt-0.5">{{ trim(($bGuest?->guest_address ? $bGuest->guest_address . ', ' : '') . ($bGuest?->city ?: ''), ', ') }}</div>
                      @endif
                    </td>
                    <td class="py-2.5 px-2.5 text-right font-mono font-black text-slate-800 whitespace-nowrap">
                      ₹ {{ number_format($rowRate, 2) }}
                    </td>
                    <td class="py-2.5 px-2.5 text-center">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">{{ $bItem->status }}</span>
                    </td>
                  </tr>
                @endforeach
                @for($sIdx = 0; $sIdx < $pendingSlotCount; $sIdx++)
                  @php
                    $slotNumber = $allBookings->count() + $sIdx + 1;
                    $showSlotRate = ($allBookings->count() + $sIdx) < $reqRooms ? $pendingPerSlotRate : 0;
                  @endphp
                  <tr class="bg-amber-50/30">
                    <td class="py-2 px-2.5 text-center font-mono font-bold text-slate-400">{{ $slotNumber }}</td>
                    <td class="py-2 px-2.5">
                      <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 font-bold text-[10px]">Pending Slot</span>
                    </td>
                    <td class="py-2 px-2.5 text-slate-400 italic">Guest #{{ $slotNumber }} (To be filled at Assign Room)</td>
                    <td class="py-2 px-2.5 text-slate-400">-</td>
                    <td class="py-2 px-2.5 text-right font-mono font-bold text-slate-600">₹ {{ number_format($showSlotRate, 2) }}</td>
                    <td class="py-2 px-2.5 text-center">
                      <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700">Pending</span>
                    </td>
                  </tr>
                @endfor
              </tbody>
            </table>
          </div>
        </div>

        <!-- KYC Documents -->
        @if(count($allDocs) > 0)
          <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
            <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-3 border-b border-slate-100 flex items-center gap-2">
              <i class="fa-solid fa-id-card text-emerald-600"></i> Uploaded KYC Documents ({{ count($allDocs) }})
            </h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
              @foreach($allDocs as $doc)
                <a href="{{ asset($doc['url']) }}" target="_blank" class="block border border-slate-200 rounded-xl overflow-hidden hover:shadow-md transition-shadow bg-slate-50">
                  <img src="{{ asset($doc['url']) }}" alt="KYC Document" class="w-full h-28 object-cover">
                  <div class="px-2 py-1 text-[10px] font-bold text-slate-600 truncate bg-white border-t border-slate-100">{{ $doc['guest'] }}</div>
                </a>
              @endforeach
            </div>
          </div>
        @endif

      </div>

      <!-- Right Column: Schedule & Billing Summary -->
      <div class="lg:col-span-5 space-y-4">

        <!-- Stay Schedule -->
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
          <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-3 border-b border-slate-100 flex items-center gap-2">
            <i class="fa-regular fa-calendar-check text-indigo-600"></i> Stay Schedule &amp; Plan
          </h2>
          <div class="grid grid-cols-2 gap-3 text-xs">
            <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200">
              <div class="text-[10px] font-bold text-emerald-700 uppercase">Check-In</div>
              <div class="font-mono font-black text-emerald-900 mt-0.5">{{ $cIn ? \Carbon\Carbon::parse($cIn)->format('d M Y') : 'N/A' }}</div>
              <div class="text-[11px] font-mono text-emerald-700">{{ $cInTime ? date('h:i A', strtotime($cInTime)) : '-' }}</div>
            </div>
            <div class="p-3 rounded-xl bg-rose-50/70 border border-rose-200">
              <div class="text-[10px] font-bold text-rose-700 uppercase">Check-Out</div>
              <div class="font-mono font-black text-rose-900 mt-0.5">{{ $cOut ? \Carbon\Carbon::parse($cOut)->format('d M Y') : 'N/A' }}</div>
              <div class="text-[11px] font-mono text-rose-700">{{ date('h:i A', strtotime($cOutTime)) }}</div>
            </div>
          </div>
          <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs pt-2 border-t border-slate-100">
            <span class="font-semibold text-slate-500">Duration: <b class="text-slate-800">{{ $booking->total_nights ?: 1 }} Night(s)</b></span>
            <span class="font-semibold text-slate-500">Plan: <b class="text-indigo-700">{{ $booking->plan_name ?: ($booking->plan?->plan_name ?? 'Room Only (EP)') }}</b></span>
          </div>
          <div class="mt-2 grid grid-cols-3 gap-2 pt-2 border-t border-slate-100 text-center text-xs">
            <div class="p-2 rounded-lg bg-indigo-50/70 border border-indigo-100">
              <div class="text-[9.5px] font-bold text-indigo-600 uppercase">Total Guests</div>
              <div class="font-mono font-black text-indigo-900">{{ $reqGuests }}</div>
            </div>
            <div class="p-2 rounded-lg bg-amber-50/70 border border-amber-100">
              <div class="text-[9.5px] font-bold text-amber-600 uppercase">Total Child</div>
              <div class="font-mono font-black text-amber-900">{{ $reqChildren }}</div>
            </div>
            <div class="p-2 rounded-lg bg-emerald-50/70 border border-emerald-100">
              <div class="text-[9.5px] font-bold text-emerald-600 uppercase">Rooms Needed</div>
              <div class="font-mono font-black text-emerald-900">{{ $reqRooms }}</div>
            </div>
          </div>
          <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 pt-2 border-t border-slate-100">
            <span>Folio: <strong class="font-mono text-slate-700">{{ $booking->folio_number ?: 'N/A' }}</strong></span>
            <span>Booked: <strong class="font-mono text-slate-700">{{ $booking->created_at ? $booking->created_at->format('d M Y, h:i A') : '-' }}</strong></span>
          </div>
        </div>

        @if($extraSvcList->count() > 0)
          <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs space-y-2 text-xs">
            <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2 border-b border-slate-100 flex items-center justify-between">
              <span class="flex items-center gap-2"><i class="fa-solid fa-concierge-bell text-amber-600"></i> Extra Services ({{ $extraSvcList->count() }})</span>
              <span class="font-mono font-black text-slate-800">₹ {{ number_format($extraSvcTotal, 2) }}</span>
            </h2>
            <div class="space-y-1.5">
              @foreach($extraSvcList as $es)
                <div class="flex justify-between text-slate-600">
                  <span>{{ $es->service_name }} <span class="text-slate-400">x {{ $es->quantity }}</span></span>
                  <span class="font-mono font-bold text-slate-800">₹ {{ number_format((float)$es->total_amount, 2) }}</span>
                </div>
              @endforeach
            </div>
          </div>
        @endif

        <!-- Billing Summary -->
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs space-y-2 text-xs">
          <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-2 border-b border-slate-100 flex items-center gap-2">
            <i class="fa-solid fa-indian-rupee-sign text-emerald-600"></i> Reservation Billing Summary
          </h2>
          <div class="flex justify-between text-slate-600">
            <span>Gross Room Tariff</span>
            <span class="font-mono font-bold text-slate-800">₹ {{ number_format((float)$booking->total_amount, 2) }}</span>
          </div>
          @if((float)($booking->plan_price ?? 0) > 0)
            <div class="flex justify-between text-slate-600">
              <span>Meal Plan Charges</span>
              <span class="font-mono font-bold text-slate-800">₹ {{ number_format((float)$booking->plan_price, 2) }}</span>
            </div>
          @endif
          @if($extraSvcTotal > 0)
            <div class="flex justify-between text-slate-600">
              <span>Extra Services</span>
              <span class="font-mono font-bold text-slate-800">₹ {{ number_format($extraSvcTotal, 2) }}</span>
            </div>
          @endif
          @if((float)$booking->discount_amount > 0)
            <div class="flex justify-between text-emerald-700">
              <span>Discount ({{ (float)$booking->discount_percentage }}%)</span>
              <span class="font-mono font-bold">- ₹ {{ number_format((float)$booking->discount_amount, 2) }}</span>
            </div>
          @endif
          @if((float)($booking->universal_discount_amount ?? 0) > 0)
            <div class="flex justify-between text-emerald-700">
              <span>Universal Discount</span>
              <span class="font-mono font-bold">- ₹ {{ number_format((float)$booking->universal_discount_amount, 2) }}</span>
            </div>
          @endif
          @if((float)($booking->food_advance ?? 0) > 0 || (float)($booking->food_value ?? 0) > 0)
            <div class="flex justify-between text-indigo-700">
              <span>Company Food Benefit</span>
              <span class="font-mono font-bold">
                @if((float)($booking->food_advance ?? 0) > 0) Adv: ₹{{ number_format((float)$booking->food_advance, 2) }} @endif
                @if((float)($booking->food_value ?? 0) > 0) Disc: {{ ($booking->food_discount ?? 'percentage') === 'amount' ? '₹' : '' }}{{ (float)$booking->food_value }}{{ ($booking->food_discount ?? 'percentage') === 'percentage' ? '%' : '' }} @endif
              </span>
            </div>
          @endif
          <div class="flex justify-between text-slate-600">
            <span>GST ({{ (float)$booking->gst_percentage }}% &bull; {{ ucfirst($booking->gst_type ?: 'exclusive') }})</span>
            <span class="font-mono font-bold text-slate-800">₹ {{ number_format((float)$booking->gst_amount, 2) }}</span>
          </div>
          @if((float)$booking->gst_amount > 0)
            <div class="flex justify-between text-[11px] text-slate-500 pl-3">
              <span>CGST ({{ (float)$booking->gst_percentage / 2 }}%) + SGST ({{ (float)$booking->gst_percentage / 2 }}%)</span>
              <span class="font-mono">₹ {{ number_format((float)$booking->gst_amount / 2, 2) }} + ₹ {{ number_format((float)$booking->gst_amount / 2, 2) }}</span>
            </div>
          @endif
          <div class="flex justify-between pt-2 border-t border-slate-200 text-sm font-black text-slate-900">
            <span>Total Payable</span>
            <span class="font-mono">₹ {{ number_format((float)$booking->payable_amount, 2) }}</span>
          </div>
          <div class="flex justify-between text-emerald-700 font-bold">
            <span>Advance Deposit Paid</span>
            <span class="font-mono">- ₹ {{ number_format((float)$booking->advance_amount, 2) }}</span>
          </div>
          <div class="mt-2 p-3 rounded-xl {{ (float)$booking->balance > 0.01 ? 'bg-rose-50 border border-rose-200 text-rose-800' : 'bg-emerald-50 border border-emerald-200 text-emerald-800' }} flex items-center justify-between font-black">
            <span class="uppercase text-[11px]">Net Balance Due</span>
            <span class="font-mono text-base">₹ {{ number_format((float)$booking->balance, 2) }}</span>
          </div>

          @if(($booking->payments ?? collect())->count() > 0)
            <div class="mt-3 p-3 rounded-xl bg-emerald-50/50 border border-emerald-200 space-y-1.5">
              <div class="text-[10.5px] font-extrabold uppercase tracking-wider text-emerald-800 flex items-center gap-1.5">
                <i class="fa-solid fa-money-bill-wave text-emerald-600"></i> Advance / Payment History ({{ $booking->payments->count() }})
              </div>
              @foreach($booking->payments as $pay)
                <div class="flex items-center justify-between text-[11px] bg-white border border-emerald-100 rounded-lg px-2.5 py-1.5">
                  <div>
                    <span class="font-bold text-slate-800">{{ $pay->paymentMode?->name ?? ($pay->payment_type ?: 'Payment') }}</span>
                    <span class="text-slate-400 font-mono ml-1">{{ $pay->payment_date ? \Carbon\Carbon::parse($pay->payment_date)->format('d M Y') : ($pay->created_at ? $pay->created_at->format('d M Y') : '') }}</span>
                  </div>
                  <span class="font-mono font-black text-emerald-700">₹ {{ number_format((float)$pay->amount, 2) }}</span>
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
            <div class="mt-3 p-3 rounded-xl {{ $isBookingCancelled ? 'bg-rose-50/70 border border-rose-200' : 'bg-slate-50 border border-slate-200' }} space-y-2">
              <div class="text-[10.5px] font-extrabold uppercase tracking-wider {{ $isBookingCancelled ? 'text-rose-700' : 'text-slate-500' }} flex items-center gap-1.5">
                <i class="fa-regular fa-note-sticky {{ $isBookingCancelled ? 'text-rose-600' : 'text-indigo-500' }}"></i> Remarks ({{ count($allRemarks) }})
              </div>
              <div class="space-y-1.5">
                @foreach($allRemarks as $rmk)
                  @php
                    $isCancelRmk = ($rmk['source'] === 'Booking' && $isBookingCancelled) || str_contains(strtolower($rmk['text']), 'cancel remark:');
                  @endphp
                  <div class="flex items-start gap-2 text-[11px] rounded-lg px-2.5 py-1.5 {{ $isCancelRmk ? 'bg-rose-50 border border-rose-300' : 'bg-white border border-slate-200/80' }}">
                    <span class="px-1.5 py-0.5 rounded text-[9.5px] font-extrabold uppercase shrink-0 border {{ $isCancelRmk ? 'bg-rose-100 text-rose-700 border-rose-300' : 'bg-indigo-50 text-indigo-700 border-indigo-200/70' }}">{{ $rmk['source'] }}</span>
                    <div class="{{ $isCancelRmk ? 'text-rose-800 font-semibold' : 'text-slate-700' }} flex-1 min-w-0 break-words">
                      <span>{{ $rmk['text'] }}</span>
                      @if(!empty($rmk['meta']))
                        <span class="text-[10px] {{ $isCancelRmk ? 'text-rose-500' : 'text-slate-400' }} font-mono ml-1">({{ $rmk['meta'] }})</span>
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
