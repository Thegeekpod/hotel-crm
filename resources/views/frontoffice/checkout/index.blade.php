@extends('frontoffice.layouts.app')

@section('title', 'Checkout Management - Hotel Sagar Sonnet CRM / PMS')


@section('content')
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    <!-- Clean Header Card (like guest CRM) -->
    <div class="folio-header-card bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs mb-4">
      <div class="flex justify-between items-center flex-wrap gap-3">
        <div>
          <h2 class="m-0 text-lg font-extrabold text-slate-800 flex items-center gap-2.5 flex-wrap">
            <i class="fa-solid fa-person-walking-dashed-line-arrow-right text-rose-500"></i> 
            Checkout Management
            <span class="text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-200 px-2.5 py-0.5 rounded-full">
              {{ $folios->total() }} Records
            </span>
            @if(!empty($fromDate) && !empty($toDate) && $fromDate === $toDate)
              <span class="text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-0.5 rounded-full">
                <i class="fa-regular fa-calendar-check"></i> {{ $fromDate === $today ? "Today's Check-ins (" . \Carbon\Carbon::parse($fromDate)->format('d M Y') . ")" : "Check-in: " . \Carbon\Carbon::parse($fromDate)->format('d M Y') }}
              </span>
            @elseif(!empty($fromDate) || !empty($toDate))
              <span class="text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-0.5 rounded-full">
                <i class="fa-regular fa-calendar-check"></i> Check-in: {{ !empty($fromDate) ? \Carbon\Carbon::parse($fromDate)->format('d M Y') : 'Start' }} &rarr; {{ !empty($toDate) ? \Carbon\Carbon::parse($toDate)->format('d M Y') : 'End' }}
              </span>
            @else
              <span class="text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200 px-2.5 py-0.5 rounded-full">
                <i class="fa-regular fa-calendar"></i> All Check-in Dates
              </span>
            @endif
          </h2>
          <div class="text-xs text-slate-500 mt-1">
            @if(!empty($fromDate) && !empty($toDate) && $fromDate === $toDate)
              Showing checkout records with check-in on <strong class="text-slate-700">{{ \Carbon\Carbon::parse($fromDate)->format('D, d F Y') }}</strong> ({{ $fromDate === $today ? 'Today' : 'Selected Date' }}).
            @elseif(!empty($fromDate) || !empty($toDate))
              Showing checkout records with check-in between <strong class="text-slate-700">{{ !empty($fromDate) ? \Carbon\Carbon::parse($fromDate)->format('d M Y') : 'Start' }}</strong> and <strong class="text-slate-700">{{ !empty($toDate) ? \Carbon\Carbon::parse($toDate)->format('d M Y') : 'End' }}</strong>.
            @else
              Guest departures and check-out directory with room status, settlement verification, and checkout control.
            @endif
          </div>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
          <button type="button"
                  onclick="exportCheckoutExcel()"
                  class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700 text-xs font-extrabold shadow-2xs transition-all cursor-pointer active:scale-[0.98]"
                  title="Export filtered checkout list to Excel">
            <i class="fa-solid fa-file-excel text-emerald-600"></i>
            <span>Export Excel</span>
          </button>
          <button type="button"
                  id="btn-print-all-checkouts"
                  onclick="printAllCheckoutsReport()"
                  class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-extrabold shadow-2xs transition-all cursor-pointer active:scale-[0.98]"
                  title="Print Black & White PDF Checkout Register with Staff Details">
            <i class="fa-solid fa-print text-slate-500"></i>
            <span>Print</span>
          </button>
          <a href="{{ route('frontoffice.checkout.direct') }}"
             class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-rose-600 to-rose-700 hover:from-rose-700 hover:to-rose-800 text-white text-xs font-extrabold shadow-sm hover:shadow transition-all cursor-pointer active:scale-[0.98] no-underline">
            <i class="fa-solid fa-bolt"></i>
            <span>Direct Checkout</span>
          </a>
        </div>
      </div>
    </div>

    <!-- ========================================== -->
    <!-- Search & Filter Controls Toolbar (like guest) -->
    <!-- ========================================== -->
    <form method="GET" action="{{ route('frontoffice.checkout') }}" id="folio-filter-form" class="folio-toolbar bg-white border border-slate-200/80 rounded-2xl p-3 sm:p-4 shadow-xs mb-4">
      <div class="flex justify-between items-center flex-wrap gap-3 w-full">
        <div class="flex gap-3 items-center flex-1 flex-wrap">
          
          <!-- Search Box with Clear Button -->
          <div class="search-box-wrap relative min-w-[280px] max-w-md flex-1">
            <i class="fa-solid fa-magnifying-glass search-icon absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input type="text" 
                   name="search" 
                   id="folio-search-input"
                   value="{{ request('search') }}" 
                   placeholder="Search by Booking #, Settlement #, Guest, Phone, Room..." 
                   class="w-full pl-8 pr-8 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-medium text-slate-800 placeholder-slate-400 focus:bg-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 focus:outline-hidden transition-all"
                   onkeydown="if(event.key==='Enter'){this.form.submit();}"
                   autocomplete="off">
            @if(request()->filled('search'))
              <a href="{{ route('frontoffice.checkout', request()->except('search', 'page')) }}" 
                 title="Clear search" 
                 class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs">
                <i class="fa-solid fa-xmark"></i>
              </a>
            @endif
          </div>

          <!-- Date Range: From & To Date Filter -->
          <div class="inline-flex items-center gap-1.5">
            <label for="folio-from-date" class="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider whitespace-nowrap">
              <i class="fa-regular fa-calendar-days text-indigo-500"></i> Check-in From:
            </label>
            <input type="date" 
                   name="from_date" 
                   id="folio-from-date"
                   class="pms-filter-date text-xs py-1.5 px-2 bg-slate-50 border border-slate-200 rounded-lg font-medium text-slate-700 focus:bg-white focus:border-indigo-500 focus:outline-hidden" 
                   value="{{ $fromDate ?? '' }}" 
                   onchange="this.form.submit()"
                   title="Filter by Check-in Date From">

            <label for="folio-to-date" class="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider whitespace-nowrap">
              To:
            </label>
            <input type="date" 
                   name="to_date" 
                   id="folio-to-date"
                   class="pms-filter-date text-xs py-1.5 px-2 bg-slate-50 border border-slate-200 rounded-lg font-medium text-slate-700 focus:bg-white focus:border-indigo-500 focus:outline-hidden" 
                   value="{{ $toDate ?? '' }}" 
                   onchange="this.form.submit()"
                   title="Filter by Check-in Date To">
          </div>

          <!-- Status Filter Dropdown (Guest Status & Settlement Status) -->
          <div class="inline-flex items-center gap-1.5">
            <label for="folio-status-filter" class="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider whitespace-nowrap">
              <i class="fa-solid fa-filter text-indigo-500"></i> Status:
            </label>
            <select name="status" id="folio-status-filter" class="pms-filter-select text-xs py-1.5 px-2.5 bg-slate-50 border border-slate-200 rounded-lg font-medium text-slate-700 focus:bg-white focus:border-indigo-500 focus:outline-hidden" onchange="this.form.submit()">
              <option value="all" {{ request('status') === 'all' || !request()->filled('status') ? 'selected' : '' }}>All Statuses</option>
              <optgroup label="Guest / Reservation Status">
                <option value="Checked In" {{ request('status') === 'Checked In' ? 'selected' : '' }}>Checked In</option>
                <option value="Checked Out" {{ request('status') === 'Checked Out' ? 'selected' : '' }}>Checked Out</option>
                <option value="Stay Over" {{ request('status') === 'Stay Over' ? 'selected' : '' }}>Stay Over</option>
                <option value="Confirmed" {{ request('status') === 'Confirmed' ? 'selected' : '' }}>Confirmed</option>
                <option value="Arrived" {{ request('status') === 'Arrived' ? 'selected' : '' }}>Arrived</option>
                <option value="Settlement Done" {{ request('status') === 'Settlement Done' ? 'selected' : '' }}>Settlement Done</option>
                <option value="Cancelled" {{ request('status') === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
              </optgroup>
              <optgroup label="Settlement Payment Status">
                <option value="Settled" {{ in_array(strtolower(request('status') ?? ''), ['settled', 'sattled']) ? 'selected' : '' }}>Settled (Payments Clear)</option>
                <option value="Unsettled" {{ in_array(strtolower(request('status') ?? ''), ['unsettled', 'unsattled']) ? 'selected' : '' }}>Unsettled (Payment Due)</option>
              </optgroup>
            </select>
          </div>

          <!-- Registration Type Filter -->
          <div class="inline-flex items-center gap-1.5">
            <label for="folio-regtype-filter" class="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider whitespace-nowrap">
              <i class="fa-solid fa-id-badge text-indigo-500"></i> Reg Type:
            </label>
            <select name="registration_type" id="folio-regtype-filter" class="pms-filter-select text-xs py-1.5 px-2.5 bg-slate-50 border border-slate-200 rounded-lg font-medium text-slate-700 focus:bg-white focus:border-indigo-500 focus:outline-hidden" onchange="this.form.submit()">
              <option value="all" {{ request('registration_type') === 'all' || !request()->filled('registration_type') ? 'selected' : '' }}>All Reg Types</option>
              @foreach($registrationTypes ?? [] as $rt)
                <option value="{{ $rt->name }}" {{ request('registration_type') === $rt->name ? 'selected' : '' }}>{{ $rt->name }}</option>
              @endforeach
            </select>
          </div>

          <!-- All Dates Quick Button (if date filter active) -->
          @if(!empty($fromDate) || !empty($toDate))
            <a href="{{ route('frontoffice.checkout', array_merge(request()->except(['from_date', 'to_date', 'page']), ['all_dates' => 1])) }}" 
               class="btn-ui-secondary text-xs font-bold py-1.5 px-3 bg-white border border-slate-200 rounded-lg text-slate-600 hover:bg-slate-50 hover:border-slate-300 inline-flex items-center gap-1.5 transition-colors" 
               title="View all records without date restrictions">
              <i class="fa-regular fa-calendar"></i> All Dates
            </a>
          @endif

          <!-- Today / Reset Button (resets to today's data) -->
          <a href="{{ route('frontoffice.checkout') }}" 
             class="btn-ui-secondary text-xs font-bold py-1.5 px-3 bg-white border border-slate-200 rounded-lg text-slate-600 hover:bg-slate-50 hover:border-slate-300 inline-flex items-center gap-1.5 transition-colors" 
             title="Reset filters to today's check-ins">
            <i class="fa-solid fa-rotate-left"></i> Today / Reset
          </a>
        </div>

        <!-- Page Size Selector -->
        <div class="flex gap-3 items-center">
          <div class="pms-per-page-wrap flex items-center gap-1.5 text-xs text-slate-500 font-medium">
            <span>Show</span>
            <select name="per_page" class="pms-per-page-select text-xs py-1 px-2 bg-slate-50 border border-slate-200 rounded-md font-semibold text-slate-700 focus:bg-white focus:outline-hidden" id="folio-per-page-select" onchange="this.form.submit()">
              <option value="10" {{ request('per_page') == '10' || !request()->filled('per_page') ? 'selected' : '' }}>10</option>
              <option value="25" {{ request('per_page') == '25' ? 'selected' : '' }}>25</option>
              <option value="50" {{ request('per_page') == '50' ? 'selected' : '' }}>50</option>
              <option value="all" {{ request('per_page') == 'all' ? 'selected' : '' }}>All</option>
            </select>
            <span>entries</span>
          </div>
        </div>

      </div>
    </form>

    <!-- Main Settlement Master Table with SL Indexing -->
    <div class="pms-page-content">
      <div class="pms-table-box bg-white border border-slate-200/80 rounded-2xl shadow-xs overflow-x-auto">
        <table class="pms-table w-full text-left border-collapse" id="folio-master-table">
          <thead>
            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">
              <th class="w-[45px] text-center whitespace-nowrap py-3 px-2">SL</th>
              <th class="min-w-[160px] whitespace-nowrap py-3 px-3">Room(s) &amp; Floor</th>
              <th class="min-w-[140px] text-left whitespace-nowrap py-3 px-3">Booking Number</th>
              <th class="min-w-[180px] whitespace-nowrap py-3 px-3">Primary Guest Details</th>
              <th class="min-w-[130px] whitespace-nowrap py-3 px-3">Mobile / Phone</th>
              {{-- <th class="min-w-[120px] text-right whitespace-nowrap py-3 px-3">Paid Amount</th>
              <th class="min-w-[130px] text-right whitespace-nowrap py-3 px-3">Remaining Amount</th> --}}
              <th class="min-w-[135px] whitespace-nowrap py-3 px-3">Check-in</th>
              <th class="min-w-[135px] whitespace-nowrap py-3 px-3">Check-out</th>
              <th class="min-w-[100px] text-center whitespace-nowrap py-3 px-3">Status</th>
              <th class="min-w-[175px] text-center whitespace-nowrap py-3 px-3">Actions</th>
            </tr>
          </thead>
          <tbody id="folio-table-tbody">
            @forelse($folios as $index => $item)
              @php
                $sl = ($folios->currentPage() - 1) * $folios->perPage() + $loop->iteration;

                // Additional guests count for dynamic "+N persons"
                $extraCount = $item->additionalBookings?->count() ?? 0;
                $primaryGuestName = ($item->guest?->title?->name ? $item->guest->title->name . ' ' : '') . ($item->guest?->guest_name ?? 'Guest');

                // Collect all unique rooms under this reservation
                $allReservationBookings = collect([$item])->concat($item->additionalBookings ?? []);
                $uniqueRooms = $allReservationBookings->map(function($b) {
                  return $b->room;
                })->filter()->unique('id');

                // Financials
                $advAmount = (float)$item->advance_amount;
                $settleAmount = (float)($item->settlements?->sum('paid_amount') ?: $item->payments?->where('payment_type', 'Settlement')->sum('amount'));
                $totalPaid = round($advAmount + $settleAmount, 2);
                $balanceVal = (float)($item->balance ?? 0);

                // Status in table: Only Settled (payments all clear) & Unsettled (payment not cleared)
                $isSettled = ($balanceVal <= 0.01) || in_array(strtolower($item->status ?? ''), ['settlement done', 'settled']);

                // Checkin / Checkout date & time
                $cInDate = $item->checkin_date ?: $item->reserve_date;
                $cInTime = $item->checkin_time ?: $item->reserve_time;
                $cOutDate = $item->checkout_date;
                $cOutTime = $item->checkout_time;
              @endphp
              <tr class="folio-row hover:bg-slate-50/70 border-b border-slate-100 transition-colors" id="row-folio-{{ $item->id }}" data-booking-id="{{ $item->id }}" data-room-numbers="{{ $uniqueRooms->pluck('room_number')->join(',') }}">
                
                <!-- 0. SL -->
                <td class="text-center font-mono font-extrabold text-slate-500 text-[11px] py-3 px-2">
                  {{ $sl }}
                </td>

                <!-- 1. Room(s) & Floor (First) -->
                <td class="whitespace-nowrap py-3 px-3">
                  @if($uniqueRooms->isNotEmpty())
                    <div class="flex flex-col gap-1">
                      @foreach($uniqueRooms as $uRoom)
                        @php
                          $cleanRNum = preg_replace('/^r[-_\s]?/i', '', trim($uRoom->room_number));
                          $rDisp = 'R' . $cleanRNum;
                          $flrDisp = $uRoom->floorRelation?->floor ?? ($uRoom->floor ?? '1');
                          $catDisp = $uRoom->categoryRelation?->name ?? ($uRoom->category ?? 'Standard');
                        @endphp
                        <div class="inline-flex items-center gap-1.5 flex-row">
                          <span class="room-tag inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-mono font-extrabold text-xs bg-indigo-50 text-indigo-700 border border-indigo-200">
                            <i class="fa-solid fa-door-open text-[10px]"></i>
                            {{ $rDisp }}
                          </span>
                          <span class="text-[10px] text-slate-500 font-bold ml-0.5">
                            Floor {{ $flrDisp }}
                          </span>
                        </div>
                      @endforeach
                    </div>
                  @else
                    <span class="text-[11px] text-slate-400 italic">
                      <i class="fa-solid fa-hourglass-half text-[10px]"></i> Unassigned
                    </span>
                  @endif
                </td>

                <!-- 2. Booking Number (Then Booking Number) -->
                <td class="whitespace-nowrap py-3 px-3">
                  <a href="{{ route('frontoffice.folio.view', ['id' => $item->id, 'back' => 'checkout']) }}" class="folio-id-text text-xs font-mono font-extrabold text-indigo-600 hover:text-indigo-800 cursor-pointer block no-underline" data-booking-id="{{ $item->id }}" title="Click to open Settlement Dossier Page">
                    <i class="fa-solid fa-receipt text-indigo-500 mr-1 text-[11px] pointer-events-none"></i>
                    {{ $item->reserve_id ?: ('RES-' . $item->id) }}
                  </a>
                  <a href="{{ route('frontoffice.folio.view', ['id' => $item->id, 'back' => 'checkout']) }}" class="folio-number-sub text-[10px] font-mono text-slate-400 cursor-pointer mt-0.5 block no-underline" data-booking-id="{{ $item->id }}" title="Click to open Settlement Dossier Page">
                    Settlement: {{ $item->folio_number ?: '-' }}
                  </a>
                </td>

                <!-- 3. Primary Guest Details with Dynamic +N persons and Settled / Unsettled Badge -->
                <td class="whitespace-nowrap py-3 px-3">
                  <div class="font-extrabold text-slate-900 text-xs inline-flex items-center gap-1.5 flex-wrap">
                    <span>{{ $primaryGuestName }}</span>
                    @if($extraCount > 0)
                      <span class="badge-extra-guests" title="{{ $extraCount }} additional person(s) registered under this booking">
                        <i class="fa-solid fa-user-plus text-[9px]"></i>
                        +{{ $extraCount }} {{ $extraCount === 1 ? 'person' : 'persons' }}
                      </span>
                    @endif
                    @if($isSettled)
                      <span class="badge-settle-pill settled" title="Settled: All payments cleared (Balance ₹0.00)">
                        <i class="fa-solid fa-circle-check text-[8px]"></i>
                        <span>Settled</span>
                      </span>
                    @else
                      <span class="badge-settle-pill unsettled" title="Unsettled: Pending balance ₹{{ number_format($balanceVal, 2) }}">
                        <i class="fa-solid fa-clock text-[8px]"></i>
                        <span>Unsettled</span>
                      </span>
                    @endif
                  </div>
                  <div class="text-[10px] text-slate-500 mt-0.5 flex items-center gap-1.5">
                    @if($item->registrationType?->name)
                      <span class="bg-slate-100 px-1.5 py-0.5 rounded font-bold text-slate-600">
                        {{ $item->registrationType->name }}
                      </span>
                    @endif
                    @if($item->guest?->city)
                      <span class="text-slate-300">•</span>
                      <span class="text-slate-400"><i class="fa-solid fa-location-dot text-[9px]"></i> {{ $item->guest->city }}</span>
                    @endif
                  </div>
                </td>

                <!-- 4. Primary Mobile / Phone -->
                <td class="whitespace-nowrap py-3 px-3">
                  <div class="font-mono font-bold text-xs text-slate-700 inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-phone text-[10px] text-emerald-500"></i>
                    <span>{{ $item->guest?->mobile ?: 'N/A' }}</span>
                  </div>
                </td>

                {{-- 5. Paid Amount & 6. Remaining Amount (Commented out)
                <td class="text-right whitespace-nowrap py-3 px-3">
                  <div class="font-mono font-extrabold text-xs text-emerald-600">
                    ₹ {{ number_format($totalPaid, 2) }}
                  </div>
                  <div class="text-[10px] text-slate-500 mt-0.5">
                    @if($settleAmount > 0)
                      <span class="text-indigo-600 font-bold">(Incl. ₹{{ number_format($settleAmount, 0) }} Settle)</span>
                    @else
                      <span>Advance Deposit</span>
                    @endif
                  </div>
                </td>

                <td class="text-right whitespace-nowrap py-3 px-3">
                  <div class="font-mono font-extrabold text-xs {{ $balanceVal > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                    ₹ {{ number_format($balanceVal, 2) }}
                  </div>
                  <div class="mt-0.5">
                    @if($balanceVal > 0)
                      <span class="text-rose-700 bg-rose-50 border border-rose-200 px-1.5 py-0.5 rounded text-[9px] font-extrabold inline-flex items-center gap-0.5">
                        <i class="fa-solid fa-triangle-exclamation text-[8px]"></i> Due
                      </span>
                    @else
                      <span class="text-emerald-700 bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 rounded text-[9px] font-extrabold inline-flex items-center gap-0.5">
                        <i class="fa-solid fa-check text-[8px]"></i> Cleared
                      </span>
                    @endif
                  </div>
                </td>
                --}}

                <!-- 7. Check-in Date & Time -->
                <td class="whitespace-nowrap py-3 px-3">
                  <div class="font-bold text-slate-800 text-xs inline-flex items-center gap-1">
                    <i class="fa-regular fa-calendar-check text-indigo-500 text-[11px]"></i>
                    <span>{{ $cInDate ? \Carbon\Carbon::parse($cInDate)->format('d M Y') : 'N/A' }}</span>
                  </div>
                  @if($cInTime)
                    <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                      <i class="fa-regular fa-clock text-[9px] text-slate-400"></i> {{ date('h:i A', strtotime($cInTime)) }}
                    </div>
                  @endif
                </td>

                <!-- 8. Check-out Date & Time -->
                <td class="whitespace-nowrap py-3 px-3">
                  <div class="font-bold text-slate-800 text-xs inline-flex items-center gap-1">
                    <i class="fa-regular fa-calendar-xmark text-rose-500 text-[11px]"></i>
                    <span>{{ $cOutDate ? \Carbon\Carbon::parse($cOutDate)->format('d M Y') : 'N/A' }}</span>
                  </div>
                  @if($cOutTime)
                    <div class="text-[10px] text-slate-400 font-mono mt-0.5">
                      <i class="fa-regular fa-clock text-[9px] text-slate-400"></i> {{ date('h:i A', strtotime($cOutTime)) }}
                    </div>
                  @endif
                </td>

                <!-- 9. Actual Guest / Reservation Status -->
                <td class="text-center whitespace-nowrap py-3 px-3">
                  @php
                    $guestStatusNormalized = strtolower($item->status ?? 'confirmed');
                    $guestStatusClass = match($guestStatusNormalized) {
                      'settlement done', 'settled' => 'settled',
                      'confirmed' => 'confirmed',
                      'arrived' => 'arrived',
                      'checked in', 'checked-in', 'checkedin' => 'checkedin',
                      'stay over', 'stayover' => 'stayover',
                      'checked out', 'checked-out', 'checkedout' => 'checkedout',
                      'cancelled' => 'cancelled',
                      default => 'confirmed'
                    };
                  @endphp
                  <span class="status-badge {{ $guestStatusClass }}">
                    @if(in_array($guestStatusNormalized, ['checked out', 'checked-out', 'checkedout']))
                      <i class="fa-solid fa-right-from-bracket text-[8px]"></i>
                    @elseif(in_array($guestStatusNormalized, ['checked in', 'checked-in', 'checkedin']))
                      <i class="fa-solid fa-key text-[8px]"></i>
                    @elseif(in_array($guestStatusNormalized, ['settlement done', 'settled']))
                      <i class="fa-solid fa-lock text-[8px]"></i>
                    @elseif(in_array($guestStatusNormalized, ['arrived']))
                      <i class="fa-solid fa-plane-arrival text-[8px]"></i>
                    @elseif(in_array($guestStatusNormalized, ['stay over', 'stayover']))
                      <i class="fa-solid fa-bed text-[8px]"></i>
                    @elseif(in_array($guestStatusNormalized, ['cancelled']))
                      <i class="fa-solid fa-ban text-[8px]"></i>
                    @else
                      <i class="fa-solid fa-circle text-[6px]"></i>
                    @endif
                    <span>{{ $item->status ?? 'Confirmed' }}</span>
                  </span>
                </td>

                <!-- 10. Actions: Quick Check-Out & Early Check-Out (View Button Commented) -->
                <td class="text-center whitespace-nowrap py-3 px-3">
                  <div class="inline-flex items-center gap-1.5 justify-center">

                    <button type="button" 
                            class="w-7 h-7 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 flex items-center justify-center text-xs transition cursor-pointer shadow-2xs" 
                            onclick="promptPrintBillModal({{ $item->id }})" 
                            title="Print Customer Bill (Combined / Room / Food)">
                      <i class="fa-solid fa-print pointer-events-none"></i>
                    </button>
                    <a href="{{ route('frontoffice.folio.view', ['id' => $item->id, 'back' => 'checkout']) }}" 
                       class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 flex items-center justify-center text-xs transition cursor-pointer shadow-2xs no-underline" 
                       title="View Full Settlement Dossier Page">
                      <i class="fa-solid fa-eye pointer-events-none"></i>
                    </a>

                    <!-- Quick Checkout Button -->
                    @if(in_array(strtolower($item->status ?? ''), ['checked out', 'checkedout']))
                      <button type="button" 
                              class="btn-action-checkout checked-out" 
                              disabled 
                              title="Reservation is already Checked Out">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Checked Out</span>
                      </button>
                    @else
                      @php
                        $isCompanyReg = (strtolower($item->registrationType?->name ?? '') === 'company' || !empty($item->company_id));
                      @endphp
                      <button type="button" 
                              class="btn-action-checkout" 
                              onclick="handleRowCheckout({{ $item->id }}, {{ $isSettled ? 'true' : 'false' }}, {{ $balanceVal }}, '{{ addslashes($primaryGuestName) }}', '{{ $item->reserve_id ?: ('RES-' . $item->id) }}', '{{ $item->status }}', {{ $isCompanyReg ? 'true' : 'false' }})" 
                              title="Check out booking">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span>Checkout</span>
                      </button>
                    @endif

                    <!-- Early Checkout Button (Opens Room & Floor wise Occupants Modal) -->
                    @if(!in_array(strtolower($item->status ?? ''), ['checked out', 'checkedout']))
                      <button type="button" 
                              class="btn-action-early-co" 
                              onclick="openEarlyCheckoutRoomsModalById({{ $item->id }})" 
                              title="Early Check-Out for Individual Guests (Room &amp; Floor Wise)">
                        <i class="fa-solid fa-person-walking-arrow-right"></i>
                        <span>Early CO</span>
                      </button>
                    @endif

                  </div>
                </td>

              </tr>
            @empty
              <tr>
                <td colspan="11" class="text-center text-slate-400 py-10 px-4">
                  <div class="text-3xl text-slate-300 mb-2"><i class="fa-solid fa-person-walking-dashed-line-arrow-right"></i></div>
                  <div class="text-sm font-bold text-slate-600">No matching checkout records found for this filter.</div>
                  <div class="text-xs text-slate-400 mt-1">
                    Showing check-ins for {{ $fromDate ? \Carbon\Carbon::parse($fromDate)->format('d M Y') : 'selected dates' }}. 
                    @if(!empty($fromDate) || !empty($toDate))
                      <a href="{{ route('frontoffice.checkout', ['all_dates' => 1]) }}" class="text-indigo-600 font-extrabold underline hover:text-indigo-800">Click here to view All Dates</a>.
                    @endif
                  </div>
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>

        <!-- Backend Table Pagination Footer -->
        <div class="pms-table-pagination flex justify-between items-center px-4 py-3 border-t border-slate-200/80 bg-white flex-wrap gap-2.5">
          <div class="pms-pagination-info text-xs font-semibold text-slate-500">
            Showing {{ $folios->firstItem() ?? 0 }} to {{ $folios->lastItem() ?? 0 }} of {{ $folios->total() }} records
          </div>
          <div class="pms-page-nav flex items-center gap-1">
            @if ($folios->hasPages())
              {{-- Previous Page Link --}}
              @if ($folios->onFirstPage())
                <span class="pms-page-btn opacity-40 cursor-not-allowed" title="First Page"><i class="fa-solid fa-chevron-left"></i></span>
              @else
                <a href="{{ $folios->previousPageUrl() }}" class="pms-page-btn" title="Previous Page"><i class="fa-solid fa-chevron-left"></i></a>
              @endif

              {{-- Pagination Number Elements --}}
              @foreach ($folios->getUrlRange(max(1, $folios->currentPage() - 2), min($folios->lastPage(), $folios->currentPage() + 2)) as $page => $url)
                @if ($page == $folios->currentPage())
                  <span class="pms-page-btn active">{{ $page }}</span>
                @else
                  <a href="{{ $url }}" class="pms-page-btn">{{ $page }}</a>
                @endif
              @endforeach

              {{-- Next Page Link --}}
              @if ($folios->hasMorePages())
                <a href="{{ $folios->nextPageUrl() }}" class="pms-page-btn" title="Next Page"><i class="fa-solid fa-chevron-right"></i></a>
              @else
                <span class="pms-page-btn opacity-40 cursor-not-allowed" title="Last Page"><i class="fa-solid fa-chevron-right"></i></span>
              @endif
            @endif
          </div>
        </div>
      </div>
    </div>

  </div>
</main>

<!-- Bottom Summary Bar (like guest CRM) -->
<footer class="bg-white border-t border-slate-200 px-4 sm:px-6 py-2.5 flex flex-wrap items-center justify-between gap-3 shadow-2xs z-30 shrink-0 pms-bottom-bar">
  <div class="text-[11px] font-bold text-slate-500 flex items-center gap-3.5 flex-wrap">
    <span><i class="fa-solid fa-receipt text-indigo-500"></i> Total Settlements: <strong class="text-slate-800">{{ $stats['total_folios'] ?? 0 }}</strong></span>
    <span class="text-slate-300">•</span>
    <span><i class="fa-solid fa-file-invoice text-cyan-600"></i> Total Receivable: <strong class="text-slate-800">₹ {{ number_format($stats['total_receivable'] ?? 0, 2) }}</strong></span>
    <span class="text-slate-300">•</span>
    <span><i class="fa-solid fa-circle-check text-emerald-600"></i> Total Paid: <strong class="text-slate-800">₹ {{ number_format($stats['total_paid'] ?? 0, 2) }}</strong></span>
    <span class="text-slate-300">•</span>
    <span><i class="fa-solid fa-triangle-exclamation {{ ($stats['total_outstanding'] ?? 0) > 0 ? 'text-rose-600' : 'text-emerald-600' }}"></i> Remaining Due: <strong class="text-slate-800">₹ {{ number_format($stats['total_outstanding'] ?? 0, 2) }}</strong></span>
    <span class="text-slate-300">•</span>
    <span><i class="fa-solid fa-circle-check text-emerald-600"></i> Settled: <strong class="text-slate-800">{{ $stats['settled_count'] ?? 0 }}</strong></span>
    <span class="text-slate-300">•</span>
    <span><i class="fa-solid fa-clock text-rose-500"></i> Unsettled: <strong class="text-slate-800">{{ $stats['pending_settle_count'] ?? 0 }}</strong></span>
  </div>
</footer>

<!-- ========================================================================= -->
<!-- EXTENSIVE SETTLEMENT DOSSIER MODAL (Design matching guest CRM)             -->
<!-- ========================================================================= -->
<div class="modal-backdrop" id="folio-details-modal">
  <div class="modal-window large w-[900px] max-w-[95vw] max-h-[92vh] flex flex-col rounded-2xl overflow-hidden shadow-2xl border border-slate-200/80 box-border bg-white">
    
    <!-- Modal Header (Gradient style matching guest CRM) -->
    <div class="modal-top bg-gradient-to-r from-indigo-600 to-indigo-700 p-4 sm:p-5 flex justify-between items-center text-white shrink-0">
      <div class="flex items-center gap-3">
        <div class="w-9.5 h-9.5 rounded-xl bg-white/20 flex items-center justify-center text-base text-white">
          <i class="fa-solid fa-receipt"></i>
        </div>
        <div>
          <div class="flex items-center gap-2 flex-wrap">
            <h3 id="fmdl-guest-name" class="m-0 text-base font-extrabold text-white">Guest Profile &amp; Settlement Dossier</h3>
            <span id="fmdl-status-badge" class="status-badge bg-white text-indigo-700 font-extrabold text-xs px-2.5 py-0.5 rounded-full">Confirmed</span>
          </div>
          <div class="text-xs opacity-85 mt-0.5 font-mono text-indigo-100">
            Booking Ref: <span id="fmdl-reserve-id" class="font-bold">-</span> &nbsp;|&nbsp; Settlement: <span id="fmdl-folio-number" class="font-bold">-</span>
          </div>
        </div>
      </div>
      <button type="button" class="modal-close bg-white/20 hover:bg-white/30 text-white w-8 h-8 rounded-full flex items-center justify-center text-lg transition-colors cursor-pointer border-none" onclick="closeFolioModal()">&times;</button>
    </div>

    <!-- Modal Content Area -->
    <div class="modal-content-area p-4 sm:p-5 overflow-y-auto flex-1 bg-slate-50" id="folio-modal-body">
      
      <!-- Top Highlight Banner (like guest CRM) -->
      <div class="dossier-highlight-box bg-white border border-slate-200/80 rounded-xl p-3.5 sm:p-4 mb-4 shadow-2xs flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
          <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl">
            <i class="fa-solid fa-door-open"></i>
          </div>
          <div>
            <div class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider">Allotted Room(s) &amp; Status</div>
            <div class="text-base font-black text-slate-900 mt-0.5" id="fmdl-highlight-rooms">
              -
            </div>
          </div>
        </div>

        <div class="flex gap-2 items-center flex-wrap">
          <span class="text-xs font-bold bg-white border border-slate-200 px-2.5 py-1 rounded-lg text-slate-700 inline-flex items-center gap-1.5">
            <i class="fa-solid fa-users text-indigo-500"></i> <span id="fmdl-total-guests-count">1 Person</span>
          </span>
          <span class="text-xs font-bold bg-orange-50 border border-orange-200 px-2.5 py-1 rounded-lg text-orange-700 inline-flex items-center gap-1.5">
            <i class="fa-solid fa-utensils text-orange-500"></i> <span id="fmdl-plan-name">EP</span>
          </span>
          <span class="text-xs font-bold bg-indigo-50 border border-indigo-200 px-2.5 py-1 rounded-lg text-indigo-700 inline-flex items-center gap-1.5">
            <i class="fa-solid fa-moon"></i> <span id="fmdl-nights-sched">1 Night(s) Stay</span>
          </span>
          <span class="text-xs font-bold bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-lg text-emerald-700 inline-flex items-center gap-1.5">
            <i class="fa-solid fa-headset text-emerald-600"></i> <span id="fmdl-reservation-mode">Front Desk</span>
          </span>
        </div>
      </div>

      <!-- 2-Column Uniform Dossier Grid (like guest CRM) -->
      <div class="dossier-grid grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
        
        <!-- CARD 1: Primary Guest Profile Details -->
        <div class="dossier-card bg-white border border-slate-200/80 rounded-xl p-4 shadow-2xs">
          <div class="dossier-card-title text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3 flex items-center gap-2 pb-2 border-b border-slate-100">
            <i class="fa-solid fa-user-check text-indigo-500"></i> Primary Guest Profile Details
          </div>

          <div class="dossier-field-row flex justify-between items-center py-1.5 border-b border-slate-50 text-xs">
            <span class="dossier-label text-slate-500 font-medium">Full Name</span>
            <span class="dossier-val font-semibold text-slate-800 text-right" id="fmdl-card-name">-</span>
          </div>

          <div class="dossier-field-row flex justify-between items-center py-1.5 border-b border-slate-50 text-xs">
            <span class="dossier-label text-slate-500 font-medium">Registration Type</span>
            <span class="dossier-val text-indigo-600 font-extrabold text-right" id="fmdl-card-regtype">-</span>
          </div>

          <div class="dossier-field-row flex justify-between items-center py-1.5 border-b border-slate-50 text-xs">
            <span class="dossier-label text-slate-500 font-medium">Mobile Number</span>
            <span class="dossier-val mono font-mono font-semibold text-slate-800 text-right" id="fmdl-guest-mobile">-</span>
          </div>

          <div class="dossier-field-row flex justify-between items-center py-1.5 border-b border-slate-50 text-xs">
            <span class="dossier-label text-slate-500 font-medium">Email Address</span>
            <span class="dossier-val font-semibold text-slate-800 text-right" id="fmdl-guest-email">-</span>
          </div>

          <div class="dossier-field-row flex justify-between items-center py-1.5 border-b border-slate-50 text-xs">
            <span class="dossier-label text-slate-500 font-medium">City / Location</span>
            <span class="dossier-val font-semibold text-slate-800 text-right" id="fmdl-guest-city">-</span>
          </div>

          <div class="dossier-field-row flex justify-between items-center py-1.5 border-b border-slate-50 text-xs">
            <span class="dossier-label text-slate-500 font-medium">Full Address</span>
            <span class="dossier-val font-semibold text-slate-800 text-right max-w-[220px] whitespace-normal" id="fmdl-guest-address">-</span>
          </div>

          <div class="dossier-field-row flex justify-between items-center py-1.5 border-b border-slate-50 text-xs">
            <span class="dossier-label text-slate-500 font-medium">Nationality</span>
            <span class="dossier-val font-semibold text-slate-800 text-right" id="fmdl-guest-nationality">-</span>
          </div>

          <div class="dossier-field-row flex justify-between items-center py-1.5 border-b border-slate-50 text-xs">
            <span class="dossier-label text-slate-500 font-medium">Identity Proof</span>
            <span class="dossier-val font-semibold text-slate-800 text-right" id="fmdl-guest-idproof">-</span>
          </div>

          <div class="dossier-field-row flex justify-between items-center py-1.5 border-b border-slate-50 text-xs hidden" id="fmdl-card-privilege-row">
            <span class="dossier-label text-slate-500 font-medium">Privilege / VIP Card</span>
            <span class="dossier-val mono font-mono font-bold text-amber-700 text-right" id="fmdl-card-privilege">-</span>
          </div>
        </div>

        <!-- CARD 2: Stay Schedule & Corporate Account -->
        <div class="dossier-card bg-white border border-slate-200/80 rounded-xl p-4 shadow-2xs">
          <div class="dossier-card-title text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3 flex items-center gap-2 pb-2 border-b border-slate-100">
            <i class="fa-solid fa-calendar-days text-indigo-500"></i> Stay &amp; Corporate Details
          </div>

          <div class="dossier-field-row flex justify-between items-center py-1.5 border-b border-slate-50 text-xs">
            <span class="dossier-label text-slate-500 font-medium">Check-In (Arrival)</span>
            <span class="dossier-val mono font-mono font-bold text-indigo-600 text-right" id="fmdl-checkin-sched">-</span>
          </div>

          <div class="dossier-field-row flex justify-between items-center py-1.5 border-b border-slate-50 text-xs">
            <span class="dossier-label text-slate-500 font-medium">Check-Out (Departure)</span>
            <span class="dossier-val mono font-mono font-bold text-emerald-600 text-right" id="fmdl-checkout-sched">-</span>
          </div>

          <div class="dossier-field-row flex justify-between items-center py-1.5 border-b border-slate-50 text-xs">
            <span class="dossier-label text-slate-500 font-medium">Duration of Stay</span>
            <span class="dossier-val font-semibold text-slate-800 text-right" id="fmdl-duration-stay">-</span>
          </div>

          <div class="dossier-field-row flex justify-between items-center py-1.5 border-b border-slate-50 text-xs">
            <span class="dossier-label text-slate-500 font-medium">Reservation Mode</span>
            <span class="dossier-val font-semibold text-slate-800 text-right" id="fmdl-resmode-val">-</span>
          </div>

          <div class="dossier-field-row flex justify-between items-center py-1.5 border-b border-slate-50 text-xs">
            <span class="dossier-label text-slate-500 font-medium">Meal Plan</span>
            <span class="dossier-val text-orange-700 font-extrabold text-right" id="fmdl-mealplan-val">-</span>
          </div>

          <!-- Corporate Account Block -->
          <div id="fmdl-company-row" class="mt-2.5 p-2.5 rounded-lg bg-indigo-50/50 border border-indigo-100 hidden">
            <div class="text-[10px] font-extrabold text-indigo-700 uppercase mb-1.5 flex items-center gap-1.5">
              <i class="fa-solid fa-building"></i> Corporate Account
            </div>
            <div class="dossier-field-row flex justify-between items-center py-1 text-xs">
              <span class="dossier-label text-slate-500 font-medium">Company Name</span>
              <span class="dossier-val font-bold text-indigo-700 text-right" id="fmdl-company-name">-</span>
            </div>
            <div class="dossier-field-row flex justify-between items-center py-1 text-xs">
              <span class="dossier-label text-slate-500 font-medium">Company GSTIN</span>
              <span class="dossier-val mono font-mono font-semibold text-slate-800 text-right" id="fmdl-company-gstin">-</span>
            </div>
            <div class="dossier-field-row flex justify-between items-center py-1 text-xs">
              <span class="dossier-label text-slate-500 font-medium">Phone</span>
              <span class="dossier-val mono font-mono font-semibold text-slate-800 text-right" id="fmdl-company-phone">-</span>
            </div>
          </div>
        </div>

      </div>

      <!-- CARD 3: Allocated Rooms & Registered Occupants Details -->
      <div class="dossier-card bg-white border border-slate-200/80 rounded-xl p-4 shadow-2xs mb-4">
        <div class="dossier-card-title text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3 flex items-center gap-2 pb-2 border-b border-slate-100">
          <i class="fa-solid fa-bed text-indigo-500"></i> Allocated Rooms &amp; Registered Occupants
        </div>
        <div id="fmdl-rooms-container">
          <!-- Room cards & occupant badges populated dynamically -->
        </div>
      </div>

      <!-- CARD 4: Pricing & Billing Breakdown (like guest CRM) -->
      <div class="dossier-card bg-white border border-slate-200/80 rounded-xl p-4 shadow-2xs">
        
        <!-- Customer Bill Presentation & Print Bar (Age Bill Berobe) -->
        <div class="bg-indigo-50/80 border border-indigo-200 rounded-xl p-3 mb-3.5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2.5">
          <div>
            <div class="text-xs font-extrabold text-indigo-950 flex items-center gap-1.5">
              <i class="fa-solid fa-file-invoice text-indigo-600"></i> Customer Bill Presentation &amp; Print
            </div>
            <div class="text-[11px] text-indigo-700/80 font-medium mt-0.5">
              Present bill to customer before payment settlement. Choose combined or split format:
            </div>
          </div>
          <div class="flex items-center gap-1.5 flex-wrap">
            <button type="button" 
                    onclick="printFolioInvoice('combined')" 
                    class="py-1.5 px-3 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-xs inline-flex items-center gap-1.5 shadow-xs transition cursor-pointer border-none"
                    title="Print Combined Room + Food Bill (All-in-One)">
              <i class="fa-solid fa-receipt text-indigo-200"></i> Combined Bill
            </button>
            <button type="button" 
                    onclick="printFolioInvoice('room')" 
                    class="py-1.5 px-3 rounded-lg text-white font-extrabold text-xs inline-flex items-center gap-1.5 shadow-xs transition cursor-pointer border-none hover:opacity-90"
                    style="background-color: #0284c7 !important; color: #ffffff !important;"
                    title="Print Room Stay Bill Only">
              <i class="fa-solid fa-bed text-sky-100"></i> Room Bill Only
            </button>
            <button type="button" 
                    id="fmdl-bar-print-food"
                    onclick="printFolioInvoice('food')" 
                    class="py-1.5 px-3 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-extrabold text-xs inline-flex items-center gap-1.5 shadow-xs transition cursor-pointer border-none"
                    title="Print Food &amp; Dining Bill Only">
              <i class="fa-solid fa-utensils text-amber-200"></i> Food Bill Only
            </button>
            <button type="button" 
                    onclick="printFolioInvoice('extra')" 
                    class="py-1.5 px-3 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-extrabold text-xs inline-flex items-center gap-1.5 shadow-xs transition cursor-pointer border-none"
                    title="Print Extra Services Bill Only">
              <i class="fa-solid fa-bell-concierge text-slate-300"></i> Extra Services Bill
            </button>
          </div>
        </div>

        <div class="dossier-card-title text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3 flex items-center gap-2 pb-2 border-b border-slate-100">
          <i class="fa-solid fa-file-invoice-dollar text-indigo-500"></i> Pricing &amp; Billing Breakdown
        </div>

        <!-- 4-Stat Metric Summary Cards with Distinct Colors -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mb-3.5">
          <div class="bg-sky-50 border border-sky-200 rounded-xl p-2.5 text-center shadow-xs">
            <div class="text-[10px] font-black uppercase text-sky-800 tracking-wider mb-0.5">Daily Room Rate</div>
            <div class="font-mono text-sm font-black text-sky-950" id="fmdl-bill-rate">₹ 0.00</div>
          </div>

          <div class="bg-indigo-50 border border-indigo-200 rounded-xl p-2.5 text-center shadow-xs">
            <div class="text-[10px] font-black uppercase text-indigo-800 tracking-wider mb-0.5">Gross Amount</div>
            <div class="font-mono text-sm font-black text-indigo-950" id="fmdl-gross-amount">₹ 0.00</div>
          </div>

          <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-2.5 text-center shadow-xs">
            <div class="text-[10px] font-black uppercase text-emerald-800 tracking-wider mb-0.5">Total Amount Paid</div>
            <div class="font-mono text-sm font-black text-emerald-700" id="fmdl-totalpaid-amount">₹ 0.00</div>
          </div>

          <div class="bg-rose-50 border border-rose-200 rounded-xl p-2.5 text-center shadow-xs" id="fmdl-balance-box">
            <div class="text-[10px] font-black uppercase text-rose-800 tracking-wider mb-0.5" id="fmdl-balance-label">Balance Due</div>
            <div class="font-mono text-sm font-black text-rose-600" id="fmdl-balance-amount">₹ 0.00</div>
          </div>
        </div>

        <!-- 3 Distinct Colored Section Boxes (Room, Food, Extra Services) followed by Grand Total -->
        <div id="fmdl-billing-sections-container" class="mt-3.5 space-y-3">
          <!-- Dynamically populated via renderBillingsLedger(folio) with high visibility and distinct colors -->
        </div>

        <!-- Room Service & Restaurant Dining Orders Box -->
        <div class="mt-3.5 hidden" id="fmdl-room-services-box">
          <div class="text-[11px] font-extrabold text-amber-700 uppercase tracking-wider mb-1.5 flex justify-between items-center">
            <span><i class="fa-solid fa-bell-concierge"></i> Restaurant &amp; In-Room Dining Bills (<span id="fmdl-services-count">0</span> Orders)</span>
            <span class="text-[10px] text-slate-500 normal-case font-semibold">Billing Breakdown</span>
          </div>
          <div id="fmdl-room-services-list" class="text-xs">
            <!-- Populated via JS -->
          </div>
        </div>

        <!-- Settlement Receipts History List -->
        <div class="mt-3.5" id="fmdl-settle-history-box">
          <div class="text-[11px] font-extrabold text-slate-600 uppercase tracking-wider mb-1.5">
            <i class="fa-solid fa-clock-rotate-left"></i> Settlement Receipts History
          </div>
          <div id="fmdl-settle-history-list" class="text-xs">
            <!-- Populated via JS -->
          </div>
        </div>

        <!-- Interactive Inline Settlement Panel -->
        <div id="fmdl-settlement-interactive-panel" class="settlement-panel bg-emerald-50/70 border border-emerald-200 rounded-xl p-3.5 mt-3.5 hidden">
          <div class="flex justify-between items-center mb-2.5 flex-wrap gap-2">
            <div class="text-xs font-extrabold text-emerald-800 uppercase tracking-wider flex items-center gap-1.5">
              <i class="fa-solid fa-calculator"></i> Process Settlement &amp; Checkout
            </div>
            <div class="flex items-center gap-1.5 flex-wrap text-[11px]">
              <span class="text-slate-500 font-medium">Quick Fill:</span>
              <button type="button" onclick="setFullFolioSettlementAmount()" class="px-2 py-0.5 rounded-md bg-emerald-100 hover:bg-emerald-200 text-emerald-800 font-bold border border-emerald-300 cursor-pointer transition">
                Full Due: <span id="fmdl-btn-payfull-val">₹ 0.00</span>
              </button>
              <button type="button" id="fmdl-btn-payroom" onclick="setRoomFolioSettlementAmount()" class="hidden px-2 py-0.5 rounded-md bg-sky-100 hover:bg-sky-200 text-sky-800 font-bold border border-sky-300 cursor-pointer transition">
                Room: <span id="fmdl-btn-payroom-val">₹ 0.00</span>
              </button>
              <button type="button" id="fmdl-btn-payfood" onclick="setFoodFolioSettlementAmount()" class="hidden px-2 py-0.5 rounded-md bg-amber-100 hover:bg-amber-200 text-amber-800 font-bold border border-amber-300 cursor-pointer transition">
                Food: <span id="fmdl-btn-payfood-val">₹ 0.00</span>
              </button>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 mb-2.5">
            <div>
              <label class="block text-[11px] font-extrabold text-slate-800 mb-1">
                Settlement Amount (₹) <span class="text-rose-600">*</span>
              </label>
              <div class="relative">
                <span class="absolute left-2.5 top-1/2 -translate-y-1/2 font-extrabold text-slate-400 text-xs">₹</span>
                <input type="number" 
                       step="0.01" 
                       min="0.01" 
                       id="fmdl-input-settle-amount" 
                       class="w-full pl-6 pr-2.5 py-1.5 rounded-lg border border-emerald-300 text-xs font-extrabold font-mono text-slate-900 bg-white focus:outline-hidden focus:ring-1 focus:ring-emerald-500">
              </div>
            </div>

            <div>
              <label class="block text-[11px] font-extrabold text-slate-800 mb-1">
                Payment Method <span class="text-rose-600">*</span>
              </label>
              <select id="fmdl-select-settle-mode" class="w-full px-2.5 py-1.5 rounded-lg border border-emerald-300 text-xs font-bold text-slate-800 bg-white focus:outline-hidden focus:ring-1 focus:ring-emerald-500">
                @foreach($paymentModes ?? [] as $pm)
                  <option value="{{ $pm->id }}" {{ strtolower($pm->name) === 'cash' ? 'selected' : '' }}>{{ $pm->name }}</option>
                @endforeach
              </select>
            </div>

            <div>
              <label class="block text-[11px] font-extrabold text-slate-800 mb-1">
                Txn / Reference ID (Optional)
              </label>
              <input type="text" 
                     id="fmdl-input-settle-txn" 
                     placeholder="e.g. UPI-998234, CARD-1049" 
                     class="w-full px-2.5 py-1.5 rounded-lg border border-emerald-300 text-xs font-mono text-slate-800 bg-white focus:outline-hidden focus:ring-1 focus:ring-emerald-500">
            </div>
          </div>

          <div class="mb-2.5">
            <label class="block text-[11px] font-extrabold text-slate-800 mb-1">
              Settlement Notes / Remarks
            </label>
            <input type="text" 
                   id="fmdl-input-settle-remarks" 
                   placeholder="e.g. Counter settlement finalized with primary guest." 
                   class="w-full px-2.5 py-1.5 rounded-lg border border-emerald-300 text-xs text-slate-800 bg-white focus:outline-hidden focus:ring-1 focus:ring-emerald-500">
          </div>

          <div class="mb-3 p-2 bg-emerald-100/60 border border-emerald-200 rounded-lg">
            <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-bold text-emerald-900 select-none">
              <input type="checkbox" id="fmdl-check-auto-checkout" checked class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 border-emerald-300 cursor-pointer">
              <span>Automatically complete Check-Out when balance is fully cleared</span>
            </label>
          </div>

          <div class="flex justify-between items-center gap-2 flex-wrap">
            <div class="flex items-center gap-1.5 flex-wrap">
              <button type="button" 
                      onclick="printFolioInvoice('combined')" 
                      class="py-1.5 px-3 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-extrabold text-xs inline-flex items-center gap-1.5 shadow-xs transition-colors cursor-pointer"
                      title="Print combined A4 bill (Room + Food)">
                <i class="fa-solid fa-receipt text-indigo-600"></i> Combined Bill
              </button>
              <button type="button" 
                      onclick="printFolioInvoice('room')" 
                      class="py-1.5 px-3 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 font-extrabold text-xs inline-flex items-center gap-1.5 shadow-xs transition-colors cursor-pointer"
                      title="Print room stay bill only">
                <i class="fa-solid fa-bed text-sky-600"></i> Room Bill
              </button>
              <button type="button" 
                      id="fmdl-settle-print-food"
                      onclick="printFolioInvoice('food')" 
                      class="py-1.5 px-3 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 font-extrabold text-xs inline-flex items-center gap-1.5 shadow-xs transition-colors cursor-pointer"
                      title="Print food &amp; dining bill only">
                <i class="fa-solid fa-utensils text-amber-600"></i> Food Bill
              </button>
            </div>
            <button type="button" 
                    id="fmdl-btn-confirm-settlement" 
                    onclick="executeFolioSettlement()" 
                    class="py-2 px-5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors cursor-pointer border-none">
              <i class="fa-solid fa-check-circle"></i> Settle Payment &amp; Check Out
            </button>
          </div>
        </div>
      </div>

    </div>

    <!-- Modal Footer Actions (matches guest CRM) -->
    <div class="modal-bot bg-white border-t border-slate-200/80 px-4 py-3 flex justify-between items-center flex-wrap gap-2.5 shrink-0">
      <div class="text-xs text-slate-500 font-medium">
        <i class="fa-solid fa-clock-rotate-left"></i> Record Registered: <span id="fmdl-created-at">-</span>
      </div>

      <div class="flex gap-2 items-center flex-wrap">
        <!-- Settle Balance Button -->
        <button type="button" 
                id="fmdl-action-btn-settle" 
                onclick="toggleFolioSettlementPanel()" 
                class="py-1.5 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs inline-flex items-center gap-1.5 shadow-xs transition-colors cursor-pointer border-none">
          <i class="fa-solid fa-calculator"></i> Settle Balance
        </button>

        <!-- Check Out Button -->
        <button type="button" 
                id="fmdl-action-btn-checkout" 
                onclick="executeFolioCheckout()" 
                class="py-1.5 px-4 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-xs inline-flex items-center gap-1.5 shadow-xs transition-colors cursor-pointer border-none hidden">
          <i class="fa-solid fa-right-from-bracket"></i> Check Out
        </button>

        <!-- Locked Badge -->
        <div id="fmdl-badge-locked" 
             class="hidden py-1.5 px-3 rounded-lg bg-slate-100 border border-slate-200 text-slate-600 text-xs font-extrabold items-center gap-1.5">
          <i class="fa-solid fa-lock text-slate-500"></i> Stay Finalized &amp; Checked Out (Locked)
        </div>

        <!-- Print Buttons -->
        <div class="inline-flex items-center gap-1">
          <button type="button" class="btn-ui-secondary py-1.5 px-2.5 rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 font-bold text-xs inline-flex items-center gap-1 cursor-pointer" onclick="printFolioInvoice('combined')" title="Print Combined Room + Food Bill">
            <i class="fa-solid fa-receipt"></i> Combined Bill
          </button>
          <button type="button" class="btn-ui-secondary py-1.5 px-2.5 rounded-lg border border-sky-200 bg-sky-50 text-sky-700 hover:bg-sky-100 font-bold text-xs inline-flex items-center gap-1 cursor-pointer" onclick="printFolioInvoice('room')" title="Print Room Stay Bill Only">
            <i class="fa-solid fa-bed"></i> Room Bill
          </button>
          <button type="button" id="fmdl-footer-print-food" class="btn-ui-secondary py-1.5 px-2.5 rounded-lg border border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100 font-bold text-xs inline-flex items-center gap-1 cursor-pointer" onclick="printFolioInvoice('food')" title="Print Food Bill Only">
            <i class="fa-solid fa-utensils"></i> Food Bill
          </button>
          <button type="button" class="btn-ui-secondary py-1.5 px-2.5 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 font-bold text-xs inline-flex items-center gap-1 cursor-pointer" onclick="printFolioInvoice('extra')" title="Print Extra Services Bill Only">
            <i class="fa-solid fa-bell-concierge"></i> Extra Services
          </button>
        </div>

        <!-- Close Button -->
        <button type="button" class="btn-ui-secondary py-1.5 px-3.5 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 font-bold text-xs cursor-pointer" onclick="closeFolioModal()">
          Close
        </button>
      </div>
    </div>

  </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: EARLY CHECK-OUT (ROOM & FLOOR WISE OCCUPANTS)                     -->
<!-- ========================================================================= -->
<div class="modal-backdrop" id="early-checkout-rooms-modal">
  <div class="modal-window large w-[820px] max-w-[95vw] max-h-[90vh] flex flex-col rounded-2xl overflow-hidden shadow-2xl border border-slate-200/80 box-border bg-white">
    
    <!-- Modal Top Header -->
    <div class="bg-gradient-to-r from-orange-500 to-orange-600 p-4 sm:p-5 flex justify-between items-center text-white shrink-0">
      <div class="flex items-center gap-3">
        <div class="w-9.5 h-9.5 rounded-xl bg-white/20 flex items-center justify-center text-base text-white">
          <i class="fa-solid fa-person-walking-arrow-right"></i>
        </div>
        <div>
          <div class="flex items-center gap-2">
            <h3 class="m-0 text-base font-extrabold text-white">Early Check-Out Manager</h3>
            <span id="ecrm-status-badge" class="badge-settle-pill settled text-[10px]">Settled</span>
          </div>
          <div class="text-xs opacity-95 text-orange-100 mt-0.5">
            Reservation <strong id="ecrm-reserve-id" class="font-mono text-white">-</strong> 
            • Primary Guest: <strong id="ecrm-primary-guest" class="text-white">-</strong>
          </div>
        </div>
      </div>
      <button type="button" onclick="closeEarlyCheckoutRoomsModal()" class="bg-white/20 hover:bg-white/30 text-white w-7.5 h-7.5 rounded-full text-lg cursor-pointer flex items-center justify-center transition-colors border-none" title="Close Modal">&times;</button>
    </div>

    <!-- Modal Body: Scrollable -->
    <div class="p-4 sm:p-5 overflow-y-auto flex-1 bg-slate-50">
      
      <!-- Notice Bar -->
      <div id="ecrm-settle-notice" class="mb-3.5 p-3 rounded-xl text-xs flex items-center justify-between gap-2.5">
      </div>

      <!-- Rooms and Occupants Grid -->
      <div>
        <div class="text-xs font-extrabold text-slate-600 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
          <i class="fa-solid fa-door-closed text-orange-500"></i> Allocated Room(s), Floor &amp; Occupants
        </div>
        
        <div id="ecrm-rooms-card-grid" class="rooms-alloc-grid flex flex-col gap-3">
          <!-- Dynamically populated via JS -->
        </div>
      </div>

    </div>

    <!-- Modal Footer -->
    <div class="p-3 sm:px-5 bg-white border-t border-slate-200 flex justify-between items-center shrink-0">
      <div class="text-xs text-slate-500">
        <i class="fa-solid fa-circle-info text-indigo-500"></i> Individual occupants checked out early will schedule their respective room for housekeeping when vacated.
      </div>
      <button type="button" onclick="closeEarlyCheckoutRoomsModal()" class="btn-ui-secondary py-1.5 px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 font-bold text-xs cursor-pointer">
        Close
      </button>
    </div>

  </div>
</div>

<!-- ========================================================================= -->
<!-- CONFIRMATION MODAL: EARLY CHECK-OUT INDIVIDUAL GUEST                     -->
<!-- ========================================================================= -->
<div class="modal-backdrop" id="early-checkout-confirm-modal">
  <div class="modal-window w-[480px] max-w-[95vw] rounded-2xl overflow-hidden shadow-2xl border border-slate-200/80 bg-white">
    
    <div class="bg-gradient-to-r from-rose-500 to-rose-700 p-4 flex justify-between items-center text-white">
      <div class="flex items-center gap-2.5">
        <div class="w-8.5 h-8.5 rounded-lg bg-white/20 flex items-center justify-center text-sm text-white">
          <i class="fa-solid fa-person-walking-arrow-right"></i>
        </div>
        <div>
          <h4 class="m-0 text-sm font-extrabold text-white">Early Check-Out Confirmation</h4>
          <div class="text-[10px] opacity-90 text-rose-100">Individual Occupant Check-Out</div>
        </div>
      </div>
      <button type="button" onclick="closeEarlyCheckoutConfirmModal()" class="bg-white/20 hover:bg-white/30 text-white w-7 h-7 rounded-full text-base cursor-pointer flex items-center justify-center transition-colors border-none">&times;</button>
    </div>

    <div class="p-5 bg-white">
      <div class="flex gap-3.5 items-start mb-4">
        <div class="w-10 h-10 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center text-lg shrink-0">
          <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        <div>
          <div class="text-sm font-extrabold text-slate-900 mb-1">
            Are you sure you want to early check-out this guest?
          </div>
          <div class="text-xs text-slate-500 leading-relaxed">
            Only this particular occupant will be marked as checked out. Other occupants and room billing stay active.
          </div>
        </div>
      </div>

      <!-- Guest and Checkout Info Box -->
      <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 text-xs flex flex-col gap-2">
        <div class="flex justify-between items-center">
          <span class="text-slate-500 font-semibold">Guest Name:</span>
          <strong id="eccm-guest-name" class="text-slate-900 font-bold text-sm">-</strong>
        </div>
        <div class="flex justify-between items-center border-t border-dashed border-slate-200 pt-2">
          <span class="text-slate-500 font-semibold">Allotted Room:</span>
          <strong id="eccm-room-no" class="text-indigo-600 font-extrabold">-</strong>
        </div>
        <div class="flex justify-between items-center border-t border-dashed border-slate-200 pt-2">
          <span class="text-slate-500 font-semibold">Check-Out Date:</span>
          <span id="eccm-checkout-date" class="font-mono font-extrabold text-emerald-700">-</span>
        </div>
        <div class="flex justify-between items-center border-t border-dashed border-slate-200 pt-2">
          <span class="text-slate-500 font-semibold">Check-Out Time:</span>
          <span id="eccm-checkout-time" class="font-mono font-extrabold text-emerald-700">-</span>
        </div>
      </div>

      <input type="hidden" id="eccm-booking-id" value="">
    </div>

    <div class="py-3 px-5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2.5 items-center">
      <button type="button" onclick="closeEarlyCheckoutConfirmModal()" class="btn-ui-secondary py-1.5 px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 font-bold text-xs cursor-pointer">
        Cancel
      </button>
      <button type="button" id="eccm-btn-confirm" onclick="executeEarlyCheckout()" class="py-1.5 px-5 rounded-lg border-none bg-gradient-to-r from-rose-500 to-rose-600 hover:from-rose-600 hover:to-rose-700 text-white text-xs font-extrabold cursor-pointer inline-flex items-center gap-1.5 shadow-sm transition-all">
        <i class="fa-solid fa-check"></i> Yes, Early Check Out
      </button>
    </div>

  </div>
</div>

<!-- Hidden Clean Print Template Area -->
<div id="folio-print-area" class="hidden"></div>

@include('frontoffice.includes.extend-stay-modal')
@include('frontoffice.includes.direct-checkout-modal')

@endsection

@push('scripts')
<script>
  window.allFoliosData = @json($serializedFolios);
  let activeFolioData = null;

  // Currency helper
  function formatINR(val) {
    return '₹ ' + Number(val || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  // HTML escaping helper
  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  // Open Folio Modal by Booking ID (forceFresh = true fetches fresh DB data via AJAX)
  function openFolioModalById(bookingId, forceFresh = false, autoOpenSettlement = false) {
    let folio = (!forceFresh && Array.isArray(window.allFoliosData)) 
      ? window.allFoliosData.find(f => Number(f.id) === Number(bookingId)) 
      : null;

    if (folio) {
      populateAndOpenFolioModal(folio);
      if (autoOpenSettlement) {
        setTimeout(() => toggleFolioSettlementPanel(), 200);
      }
    } else {
      // Fetch fresh via AJAX
      fetch(`{{ url('front-office/folio') }}/${bookingId}/details`, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
      })
      .then(res => res.json())
      .then(data => {
        if (data.success && data.folio) {
          if (!Array.isArray(window.allFoliosData)) {
            window.allFoliosData = [];
          }
          const idx = window.allFoliosData.findIndex(f => Number(f.id) === Number(bookingId));
          if (idx !== -1) {
            window.allFoliosData[idx] = data.folio;
          } else {
            window.allFoliosData.push(data.folio);
          }
          populateAndOpenFolioModal(data.folio);
          if (autoOpenSettlement) {
            setTimeout(() => toggleFolioSettlementPanel(), 200);
          }
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Settlement Notice',
            text: 'Could not fetch settlement details.',
            confirmButtonColor: '#4f46e5'
          });
        }
      })
      .catch(err => {
        console.error('Error fetching settlement details:', err);
        Swal.fire({
          icon: 'error',
          title: 'System Error',
          text: 'Failed to load settlement details. Please try again.',
          confirmButtonColor: '#4f46e5'
        });
      });
    }
  }

  function populateAndOpenFolioModal(folio) {
    if (!folio) return;
    activeFolioData = folio;

    try {
      // Header info
      const elResId = document.getElementById('fmdl-reserve-id');
      if (elResId) elResId.textContent = folio.reserve_id || ('RES-' + folio.id);
      const elFolioNo = document.getElementById('fmdl-folio-number');
      if (elFolioNo) elFolioNo.textContent = folio.folio_number || '-';
      const elCreatedAt = document.getElementById('fmdl-created-at');
      if (elCreatedAt) elCreatedAt.textContent = folio.created_at_fmt || 'N/A';

      // Status Badge
      const statusBadge = document.getElementById('fmdl-status-badge');
      if (statusBadge) {
        const normStatus = (folio.status || 'Confirmed').toLowerCase();
        statusBadge.textContent = folio.status || 'Confirmed';
        statusBadge.className = 'status-badge ' + (
          ['settlement done', 'settled'].includes(normStatus) ? 'settled' :
          ['checked out', 'checkedout'].includes(normStatus) ? 'checkedout' :
          ['checked in', 'checkedin'].includes(normStatus) ? 'checkedin' :
          normStatus
        );
      }

      // Top highlight banner
      const hlRooms = document.getElementById('fmdl-highlight-rooms');
      if (hlRooms) {
        const roomsList = (folio.rooms || []).map(r => `${escapeHtml(r.room_number)} (Floor ${escapeHtml(r.floor)} • ${escapeHtml(r.category)})`).join(' • ');
        hlRooms.textContent = roomsList || 'Unassigned';
      }
      const elGuests = document.getElementById('fmdl-total-guests-count');
      if (elGuests) elGuests.textContent = `${folio.total_guests_count || 1} Person(s) (${(folio.rooms || []).length} Room(s))`;

      const formatCheckoutMealPlanHtml = (name, price, origPrice) => {
        if (!name) return 'EP';
        const clean = String(name).trim();
        const lower = clean.toLowerCase();
        const effPrice = Number(price || 0);
        const original = Number(origPrice !== undefined ? origPrice : effPrice);
        if (lower === 'none' || lower === 'no meal plan' || lower === 'room only (ep)' || lower === 'ep' || (effPrice <= 0 && original <= 0)) {
          return typeof escapeHtml === 'function' ? escapeHtml(clean) : clean;
        }
        const esc = typeof escapeHtml === 'function' ? escapeHtml(clean) : clean;
        if (original > effPrice) {
          return `${esc} (+<span class="line-through opacity-65 mr-1">₹${original.toLocaleString('en-IN')}</span><strong>₹${effPrice.toLocaleString('en-IN')}</strong>)`;
        }
        if (effPrice > 0) {
          return `${esc} (+₹${effPrice.toLocaleString('en-IN')})`;
        }
        return esc;
      };

      const elPlan = document.getElementById('fmdl-plan-name');
      if (elPlan) elPlan.innerHTML = formatCheckoutMealPlanHtml(folio.plan_name, folio.plan_price, folio.plan_original_price);
      const elNights = document.getElementById('fmdl-nights-sched');
      if (elNights) elNights.textContent = `${folio.total_nights || 1} Night(s) Stay`;
      const elResMode = document.getElementById('fmdl-reservation-mode');
      if (elResMode) elResMode.textContent = folio.reservation_mode || 'Front Desk';

      // Primary Guest Profile
      const pg = folio.primary_guest || {};
      const elName = document.getElementById('fmdl-guest-name');
      if (elName) elName.textContent = pg.name || 'Guest Profile Dossier';
      const cardName = document.getElementById('fmdl-card-name');
      if (cardName) cardName.textContent = pg.name || 'Guest';
      const cardRegType = document.getElementById('fmdl-card-regtype');
      if (cardRegType) cardRegType.textContent = folio.registration_type || 'Regular';
      const elMobile = document.getElementById('fmdl-guest-mobile');
      if (elMobile) elMobile.textContent = pg.mobile || 'N/A';
      const elEmail = document.getElementById('fmdl-guest-email');
      if (elEmail) elEmail.textContent = pg.email || 'N/A';
      const elCity = document.getElementById('fmdl-guest-city');
      if (elCity) elCity.textContent = pg.city || 'N/A';
      const elAddress = document.getElementById('fmdl-guest-address');
      if (elAddress) elAddress.textContent = pg.address || 'N/A';
      const elNat = document.getElementById('fmdl-guest-nationality');
      if (elNat) elNat.textContent = pg.nationality || 'Indian';
      const elIdProof = document.getElementById('fmdl-guest-idproof');
      if (elIdProof) elIdProof.textContent = (pg.id_card_type || 'ID Proof') + ': ' + (pg.id_card_number || 'N/A');

      // Privilege / VIP Card
      const privRow = document.getElementById('fmdl-card-privilege-row');
      const privVal = document.getElementById('fmdl-card-privilege');
      if (privRow && privVal) {
        if (pg.has_privilege_card && pg.privilege_card_no) {
          privRow.style.display = 'flex';
          privVal.textContent = pg.privilege_card_no;
        } else {
          privRow.style.display = 'none';
        }
      }

      // Stay schedule
      const elCin = document.getElementById('fmdl-checkin-sched');
      if (elCin) elCin.textContent = `${folio.checkin_date_fmt || ''} at ${folio.checkin_time_fmt || ''}`;
      const elCout = document.getElementById('fmdl-checkout-sched');
      if (elCout) elCout.textContent = `${folio.checkout_date_fmt || ''} at ${folio.checkout_time_fmt || ''}`;
      const elDur = document.getElementById('fmdl-duration-stay');
      if (elDur) elDur.textContent = `${folio.total_nights || 1} Night(s)`;
      const elResModeVal = document.getElementById('fmdl-resmode-val');
      if (elResModeVal) elResModeVal.textContent = folio.reservation_mode || 'Front Desk';
      const elMealVal = document.getElementById('fmdl-mealplan-val');
      if (elMealVal) elMealVal.innerHTML = formatCheckoutMealPlanHtml(folio.plan_name, folio.plan_price, folio.plan_original_price);

      // Corporate Account Block
      const compRow = document.getElementById('fmdl-company-row');
      const compName = document.getElementById('fmdl-company-name');
      const compGstin = document.getElementById('fmdl-company-gstin');
      const compPhone = document.getElementById('fmdl-company-phone');
      if (compRow) {
        if (folio.company && folio.company.name) {
          compRow.style.display = 'block';
          if (compName) compName.textContent = folio.company.name;
          if (compGstin) compGstin.textContent = folio.company.gstin || 'N/A';
          if (compPhone) compPhone.textContent = folio.company.phone || 'N/A';
        } else {
          compRow.style.display = 'none';
        }
      }

      // Rooms & Occupants breakdown
      renderRoomsOccupants(folio.rooms || []);

      // Billings & Financial Ledger
      renderBillingsLedger(folio);

      // Configure Settle vs Checkout Buttons
      configureFolioActions(folio);

      // Reset settlement interactive panel
      const setPanel = document.getElementById('fmdl-settlement-interactive-panel');
      if (setPanel) setPanel.style.display = 'none';
    } catch (e) {
      console.error('Error populating folio modal details:', e);
    }

    // Reliably open modal window
    const modalEl = document.getElementById('folio-details-modal');
    if (modalEl) {
      modalEl.classList.add('open');
      modalEl.style.setProperty('display', 'flex', 'important');
      modalEl.style.setProperty('visibility', 'visible', 'important');
      modalEl.style.setProperty('opacity', '1', 'important');
      modalEl.style.setProperty('z-index', '100050', 'important');
    }
    if (typeof openModal === 'function') {
      try { openModal('folio-details-modal'); } catch (_) {}
    }
    document.body.style.overflow = 'hidden';

    // Reset scroll to top
    const modalBody = document.getElementById('folio-modal-body');
    if (modalBody) {
      modalBody.scrollTop = 0;
    }
  }

  function renderRoomsOccupants(rooms) {
    const container = document.getElementById('fmdl-rooms-container');
    if (!rooms || rooms.length === 0) {
      container.innerHTML = '<div class="text-slate-400 text-[11px] italic">No specific room allocated.</div>';
      return;
    }

    // Total occupants registered across all rooms under this reservation
    let totalReservationOccupants = 0;
    rooms.forEach(r => {
      totalReservationOccupants += (r.occupants ? r.occupants.length : 0);
    });

    // Check if reservation has multiple guests and if settlement is complete
    const hasMultiple = totalReservationOccupants > 1;
    const isSettled = activeFolioData && (Number(activeFolioData.balance) <= 0.01 || (activeFolioData.status || '').toLowerCase() === 'settlement done');

    let html = '';
    rooms.forEach(r => {
      const isVacated = r.is_vacated === true;
      const roomStatusBadge = isVacated
        ? `<span class="bg-rose-50 text-rose-600 border border-rose-200 text-[10px] font-extrabold px-2 py-0.5 rounded-md inline-flex items-center gap-1"><i class="fa-solid fa-broom"></i> Vacated (Housekeeping Dirty)</span>`
        : `<span class="bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-extrabold px-2 py-0.5 rounded-md inline-flex items-center gap-1"><i class="fa-solid fa-bed"></i> Reserved / Occupied</span>`;

      html += `
        <div class="room-alloc-card bg-slate-50/70 border border-slate-200/80 rounded-xl p-3 mb-2.5">
          <div class="room-alloc-header flex justify-between items-center pb-2 mb-2 border-b border-slate-200/60 flex-wrap gap-2">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="room-tag inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-mono font-extrabold text-xs bg-indigo-50 text-indigo-700 border border-indigo-200">
                <i class="fa-solid fa-door-open text-[10px]"></i> ${escapeHtml(r.room_number)}
              </span>
              <span class="text-xs font-extrabold text-slate-900">Floor ${escapeHtml(r.floor)}</span>
              <span class="text-slate-300">•</span>
              <span class="text-[11px] text-slate-500 font-semibold">${escapeHtml(r.category)}</span>
              <span class="text-slate-300">•</span>
              <span class="text-[11px] text-slate-500">${escapeHtml(r.bedding)}</span>
              ${roomStatusBadge}
            </div>
            <div class="text-[11px] font-mono font-extrabold text-indigo-600">
              ${formatINR(r.rate)} / night
            </div>
          </div>
          <div>
            <div class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider mb-1.5">
              Registered Occupants in this Room:
            </div>
            <div class="flex flex-col gap-1.5">
      `;

      if (r.occupants && r.occupants.length > 0) {
        r.occupants.forEach(occ => {
          const isCheckedOut = occ.is_checked_out || (occ.status === 'Checked Out');
          
          let actionMarkup = '';
          if (hasMultiple) {
            if (isCheckedOut) {
              const dtParts = [];
              if (occ.checkout_date) dtParts.push(occ.checkout_date);
              if (occ.checkout_time) dtParts.push(occ.checkout_time);
              const dtText = dtParts.join(' ');
              actionMarkup = `
                <span class="badge-checked-out-occupant text-[10px] font-extrabold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-md inline-flex items-center gap-1" title="This occupant is checked out">
                  <i class="fa-solid fa-circle-check text-emerald-500"></i> Checked Out ${dtText ? '(' + escapeHtml(dtText) + ')' : ''}
                </span>
              `;
            } else if (isSettled && activeFolioData && activeFolioData.status !== 'Checked Out' && activeFolioData.status !== 'Cancelled') {
              actionMarkup = `
                <button type="button" 
                        class="btn-early-checkout" 
                        onclick="openEarlyCheckoutConfirmModal(${occ.booking_id}, '${escapeHtml(occ.name).replace(/'/g, "\\'")}', '${escapeHtml(r.room_number).replace(/'/g, "\\'")}')" 
                        title="Early Check-out this specific guest from Room ${escapeHtml(r.room_number)}">
                  <i class="fa-solid fa-person-walking-arrow-right"></i> Early Checkout
                </button>
              `;
            }
          } else if (isCheckedOut) {
            const dtParts = [];
            if (occ.checkout_date) dtParts.push(occ.checkout_date);
            if (occ.checkout_time) dtParts.push(occ.checkout_time);
            const dtText = dtParts.join(' ');
            actionMarkup = `
              <span class="badge-checked-out-occupant text-[10px] font-extrabold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-md inline-flex items-center gap-1" title="This occupant is checked out">
                <i class="fa-solid fa-circle-check text-emerald-500"></i> Checked Out ${dtText ? '(' + escapeHtml(dtText) + ')' : ''}
              </span>
            `;
          }

          html += `
            <div class="occupant-badge-row flex items-center justify-between py-1.5 px-2.5 bg-white border border-slate-200/80 rounded-lg text-xs ${isCheckedOut ? 'opacity-70 bg-slate-50' : ''}">
              <div class="flex items-center gap-1.5">
                <i class="fa-solid ${occ.is_primary ? 'fa-star text-amber-500' : 'fa-user text-indigo-500'}"></i>
                <strong class="${isCheckedOut ? 'text-slate-500 line-through' : 'text-slate-800'} font-bold">${escapeHtml(occ.name)}</strong>
                ${occ.is_primary ? '<span class="bg-amber-100 text-amber-800 text-[9px] font-extrabold px-1.5 py-0.5 rounded">Primary</span>' : ''}
              </div>
              <div class="flex items-center gap-2.5 text-slate-500 font-mono text-[11px]">
                <span><i class="fa-solid fa-phone text-[9px] text-emerald-500"></i> ${escapeHtml(occ.mobile)}</span>
                <span class="text-slate-300">•</span>
                <span>${escapeHtml(occ.id_card_type)}: ${escapeHtml(occ.id_card_number)}</span>
                ${actionMarkup}
              </div>
            </div>
          `;
        });
      } else {
        html += '<div class="text-[11px] text-slate-400">No occupants assigned yet.</div>';
      }

      html += `
            </div>
          </div>
        </div>
      `;
    });

    container.innerHTML = html;
  }

  function renderBillingsLedger(folio) {
    const totalServiceCost = Number(folio.total_room_service_charges || 0);
    const roomGross = Number(folio.room_total_amount !== undefined ? folio.room_total_amount : (folio.total_amount || 0));
    const roomPayable = Number(folio.room_payable_amount !== undefined ? folio.room_payable_amount : (folio.payable_amount || 0));
    const roomDiscountAmt = Number(folio.discount_amount || 0);
    const roomGstAmt = Number(folio.gst_amount || 0);
    const advancePaid = Number(folio.advance_amount || 0);
    const settlePaid = Number(folio.settlement_paid || 0);
    const totalPaid = Number(folio.total_paid || 0);
    const roomBalance = Number(folio.room_balance !== undefined ? folio.room_balance : Math.max(0, roomPayable - advancePaid));
    const balanceDue = Number(folio.balance || 0);

    const grossTotal = roomGross + (folio.raw_room_service_charges || totalServiceCost);
    const netPayableTotal = Number(folio.effective_payable !== undefined ? folio.effective_payable : (roomPayable + totalServiceCost));

    // Update 4 top metric cards
    const billRateEl = document.getElementById('fmdl-bill-rate');
    if (billRateEl) billRateEl.textContent = formatINR(folio.room_rate);
    const grossEl = document.getElementById('fmdl-gross-amount');
    if (grossEl) grossEl.textContent = formatINR(grossTotal);
    const paidEl = document.getElementById('fmdl-totalpaid-amount');
    if (paidEl) paidEl.textContent = formatINR(totalPaid);

    const balanceAmountEl = document.getElementById('fmdl-balance-amount');
    const balanceLabelEl = document.getElementById('fmdl-balance-label');
    if (balanceAmountEl) balanceAmountEl.textContent = formatINR(balanceDue);
    if (balanceLabelEl) {
      if (balanceDue > 0.01) {
        balanceAmountEl.style.color = '#e11d48';
        balanceLabelEl.textContent = 'Balance Due';
      } else {
        balanceAmountEl.style.color = '#059669';
        balanceLabelEl.textContent = 'Fully Settled';
      }
    }

    // Split orders into Food and Extra Services
    const allOrders = folio.room_service_orders || [];
    const isExtraOrder = o => Boolean(o.is_extra_service || o.order_type === 'extra_service' || (o.items && o.items.some(it => it.hotel_service_id)) || (o.served_by && o.served_by !== 'POS Cashier' && !o.table_number));
    const foodOrders = allOrders.filter(o => !isExtraOrder(o));
    const extraOrders = allOrders.filter(isExtraOrder);

    const totalFoodGross = foodOrders.reduce((sum, o) => sum + Number(o.total_amount || 0), 0);
    const extraSubtotal = extraOrders.reduce((sum, o) => sum + Number(o.subtotal || o.total_amount || 0), 0);
    const extraTax = extraOrders.reduce((sum, o) => sum + Number(o.tax_amount || 0), 0);
    let extraHalfRateModal = 2.5;
    if (extraOrders.length > 0) {
      const firstTaxPct = Number(extraOrders[0].tax_percentage || 0);
      if (firstTaxPct > 0) {
        extraHalfRateModal = Math.round((firstTaxPct / 2) * 100) / 100;
      } else if (extraSubtotal > 0 && extraTax > 0) {
        extraHalfRateModal = Math.round(((extraTax / extraSubtotal) * 100 / 2) * 100) / 100;
      }
    }
    const extraHalfRateModalStr = (extraHalfRateModal % 1 === 0 ? extraHalfRateModal.toString() : extraHalfRateModal.toFixed(1));
    const extraBalance = Number(folio.extra_services_balance !== undefined ? folio.extra_services_balance : extraOrders.reduce((sum, o) => sum + Number(o.total_amount || 0), 0));
    const foodBalance = Number(folio.food_balance !== undefined ? folio.food_balance : (folio.total_food_amount !== undefined ? folio.total_food_amount : totalFoodGross));
    const cfd = folio.corporate_food_discount || {};
    const fa = folio.food_advance;
    const faCgst = (fa && fa.has_food_advance) ? Number(fa.excess_cgst !== undefined ? fa.excess_cgst : (fa.excess_gst ? Math.round((fa.excess_gst / 2) * 100) / 100 : 0)) : 0;
    const faSgst = (fa && fa.has_food_advance) ? Number(fa.excess_sgst !== undefined ? fa.excess_sgst : (fa.excess_gst ? Math.round((fa.excess_gst - faCgst) * 100) / 100 : 0)) : 0;

    // Render 4 Distinct Colored Section Boxes
    const container = document.getElementById('fmdl-billing-sections-container');
    if (container) {
      container.innerHTML = `
        <!-- BOX 1: Room Stay Charges (Sky/Blue) -->
        <div class="bg-sky-50/80 border border-sky-300 rounded-xl p-3.5 shadow-xs">
          <div class="flex items-center justify-between pb-2 mb-2 border-b border-sky-200">
            <span class="text-xs font-black text-sky-950 uppercase tracking-wide flex items-center gap-1.5">
              <i class="fa-solid fa-bed text-sky-600"></i> 1. Room Stay Charges
            </span>
            <span class="text-[10px] font-black bg-sky-200 text-sky-900 px-2.5 py-0.5 rounded-full border border-sky-300">
              ${folio.total_nights || 1} Night${(folio.total_nights || 1) > 1 ? 's' : ''} Stay
            </span>
          </div>
          <div class="space-y-1.5 text-xs">
            <div class="flex justify-between items-center text-slate-700">
              <span class="font-medium">Room Rate &times; Nights:</span>
              <span class="font-mono font-bold text-slate-900">${formatINR(folio.room_rate)} &times; ${folio.total_nights || 1}N = ${formatINR(roomGross)}</span>
            </div>
            ${roomDiscountAmt > 0 ? `
            <div class="flex justify-between items-center text-emerald-700 font-semibold">
              <span>Less: Room Special Discount (${folio.discount_percentage}%):</span>
              <span class="font-mono font-bold">- ${formatINR(roomDiscountAmt)}</span>
            </div>` : ''}
            ${roomGstAmt > 0 ? `
            <div class="flex justify-between items-center text-indigo-700 font-semibold">
              <span>Room GST / Tax (${folio.gst_percentage}% ${escapeHtml(folio.gst_type || 'exclusive')}):</span>
              <span class="font-mono font-bold">+ ${formatINR(roomGstAmt)}</span>
            </div>` : ''}
            <div class="flex justify-between items-center pt-1.5 mt-1 border-t border-sky-200/80 font-bold text-sky-950">
              <span>Net Room Tariff Payable:</span>
              <span class="font-mono font-black text-sky-900 text-[13px]">${formatINR(roomPayable)}</span>
            </div>
            ${advancePaid > 0 ? `
            <div class="flex justify-between items-center text-emerald-700 font-semibold">
              <span>Less: Check-in Advance Deposit Paid:</span>
              <span class="font-mono font-bold">- ${formatINR(advancePaid)}</span>
            </div>` : ''}
            <div class="flex justify-between items-center pt-1 mt-1 border-t border-dashed border-sky-300 font-black text-sky-900">
              <span>Room Balance Outstanding:</span>
              <span class="font-mono font-black text-sky-950">${formatINR(roomBalance)}</span>
            </div>
          </div>
        </div>

        <!-- BOX 2: Restaurant POS & Dining (Amber/Orange) -->
        <div class="bg-amber-50/80 border border-amber-300 rounded-xl p-3.5 shadow-xs">
          <div class="flex items-center justify-between pb-2 mb-2 border-b border-amber-200">
            <span class="text-xs font-black text-amber-950 uppercase tracking-wide flex items-center gap-1.5">
              <i class="fa-solid fa-utensils text-amber-600"></i> 2. Restaurant POS &amp; Dining Charges
            </span>
            <span class="text-[10px] font-black bg-amber-200 text-amber-900 px-2.5 py-0.5 rounded-full border border-amber-300">
              ${foodOrders.length} Food Order${foodOrders.length === 1 ? '' : 's'}
            </span>
          </div>
          <div class="space-y-1.5 text-xs">
            ${foodOrders.length > 0 ? `
            <div class="flex justify-between items-center text-slate-700">
              <span class="font-medium">Total Restaurant Food Consumed:</span>
              <span class="font-mono font-bold text-slate-900">${formatINR(totalFoodGross)}</span>
            </div>
            ` : `
            <div class="text-[11px] text-amber-800/70 italic py-0.5">No restaurant food orders charged to this room folio.</div>
            `}

            ${(fa && fa.has_food_advance) ? `
            <div class="bg-amber-100/70 border border-amber-200/90 rounded-lg p-2.5 my-1 text-[11px] text-amber-950 space-y-1">
              <div class="flex justify-between font-bold">
                <span><i class="fa-solid fa-receipt text-amber-700"></i> Company Pre-Allocated Food Allowance:</span>
                <span class="font-mono">${formatINR(fa.advance_amount)}</span>
              </div>
              <div class="flex justify-between text-emerald-800 font-semibold">
                <span>Covered by Food Advance:</span>
                <span class="font-mono font-bold">- ${formatINR(fa.used_amount)}</span>
              </div>
              ${fa.excess_food > 0 ? `
              <div class="flex justify-between text-amber-900 font-black pt-1 border-t border-amber-200">
                <span>Excess Food (+CGST 2.5% [${formatINR(faCgst)}], SGST 2.5% [${formatINR(faSgst)}]):</span>
                <span class="font-mono font-black">+ ${formatINR(fa.excess_total)}</span>
              </div>` : `
              <div class="flex justify-between text-emerald-800 font-black pt-1 border-t border-amber-200">
                <span>Unused Food Credit Adjustment:</span>
                <span class="font-mono font-black">- ${formatINR(fa.unused_advance)}</span>
              </div>`}
            </div>
            ` : ''}

            ${(cfd && cfd.has_discount) ? `
            <div class="flex justify-between items-center bg-emerald-100/80 border border-emerald-300 rounded-lg px-2.5 py-1.5 text-emerald-900 font-bold">
              <span><i class="fa-solid fa-tag text-emerald-700 mr-1"></i> Less: Corporate Food Discount (${escapeHtml(cfd.label)} on overall dining):</span>
              <span class="font-mono font-black text-emerald-800 text-[12.5px]">- ${formatINR(cfd.amount)}</span>
            </div>` : ''}

            <div class="flex justify-between items-center pt-1.5 mt-1 border-t border-amber-200/90 font-black text-amber-950">
              <span>Net Food Charges Due:</span>
              <span class="font-mono font-black text-amber-900 text-[13px]">${formatINR(foodBalance)}</span>
            </div>
          </div>
        </div>

        <!-- BOX 3: Hotel Extra Services & Amenities (Purple/Violet) -->
        <div class="bg-purple-50/80 border border-purple-300 rounded-xl p-3.5 shadow-xs">
          <div class="flex items-center justify-between pb-2 mb-2 border-b border-purple-200">
            <span class="text-xs font-black text-purple-950 uppercase tracking-wide flex items-center gap-1.5">
              <i class="fa-solid fa-bell-concierge text-purple-600"></i> 3. Hotel Extra Services &amp; Amenities
            </span>
            <span class="text-[10px] font-black bg-purple-200 text-purple-900 px-2.5 py-0.5 rounded-full border border-purple-300">
              ${extraOrders.length} Service${extraOrders.length === 1 ? '' : 's'}
            </span>
          </div>
          <div class="space-y-1.5 text-xs">
            ${extraOrders.length > 0 ? `
            <div class="flex justify-between items-center text-slate-700">
              <span class="font-medium">Extra Services Subtotal (${extraOrders.length} services):</span>
              <span class="font-mono font-bold text-slate-900">${formatINR(extraSubtotal)}</span>
            </div>
            ${extraTax > 0 ? `
            <div class="flex justify-between items-center text-purple-800 font-semibold">
              <span>CGST (${extraHalfRateModalStr}%) &amp; SGST (${extraHalfRateModalStr}%):</span>
              <span class="font-mono font-bold">+ ${formatINR(extraTax)}</span>
            </div>` : ''}
            <div class="flex justify-between items-center pt-1.5 mt-1 border-t border-purple-200 font-black text-purple-950">
              <span>Net Extra Services Due:</span>
              <span class="font-mono font-black text-purple-900 text-[13px]">${formatINR(extraBalance)}</span>
            </div>
            ` : `
            <div class="text-[11px] text-purple-800/70 italic py-0.5">No extra hotel services recorded (Laundry, Spa, Tour, etc.)</div>
            `}
          </div>
        </div>

        <!-- BOX 4: Final Grand Total & Net Balance Due (Emerald/Teal) -->
        <div class="bg-gradient-to-br from-emerald-50 via-teal-50 to-white border-2 border-emerald-400 rounded-xl p-3.5 shadow-sm">
          <div class="flex items-center justify-between pb-2 mb-2.5 border-b border-emerald-300">
            <span class="text-xs font-black text-emerald-950 uppercase tracking-wide flex items-center gap-1.5">
              <i class="fa-solid fa-receipt text-emerald-700"></i> 4. Final Grand Total &amp; Balance Breakdown
            </span>
            <span class="text-[10px] font-black uppercase px-2.5 py-0.5 rounded-full ${balanceDue > 0.01 ? 'bg-rose-100 text-rose-800 border border-rose-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200'}">
              ${balanceDue > 0.01 ? 'Payment Due' : 'Fully Settled'}
            </span>
          </div>

          <div class="space-y-1.5 text-xs">
            <div class="flex justify-between items-center text-slate-800 font-extrabold text-[12.5px]">
              <span>Grand Total Net Payable:</span>
              <span class="font-mono font-black text-slate-950">${formatINR(netPayableTotal)}</span>
            </div>
            <div class="text-[10.5px] text-slate-500 pl-2 bg-slate-50/80 p-1.5 rounded border border-slate-200/80 font-mono">
              Room: <strong>${formatINR(roomPayable)}</strong>
              + Food: <strong class="text-amber-800">${formatINR(foodBalance)}</strong>
              ${extraBalance > 0 ? `+ Services: <strong class="text-purple-800">${formatINR(extraBalance)}</strong>` : ''}
            </div>

            ${advancePaid > 0 ? `
            <div class="flex justify-between items-center text-emerald-800 font-semibold pt-1">
              <span>Less: Check-in Advance Deposit Paid:</span>
              <span class="font-mono font-bold">- ${formatINR(advancePaid)}</span>
            </div>` : ''}

            ${settlePaid > 0 ? `
            <div class="flex justify-between items-center text-indigo-700 font-semibold">
              <span>Less: Previous Settlements Paid:</span>
              <span class="font-mono font-bold">- ${formatINR(settlePaid)}</span>
            </div>` : ''}

            <div class="flex justify-between items-center pt-1 font-bold text-emerald-900 border-t border-emerald-200/70">
              <span>Total Amount Paid So Far:</span>
              <span class="font-mono font-black text-emerald-700">${formatINR(totalPaid)}</span>
            </div>

            <div class="flex justify-between items-center bg-white p-3 rounded-xl border-2 border-emerald-400 mt-2 shadow-xs">
              <span class="text-xs font-black text-slate-900 uppercase tracking-wide">
                <i class="fa-solid fa-cash-register text-emerald-600 mr-1"></i> Net Outstanding Balance Due:
              </span>
              <span class="font-mono text-lg font-black ${balanceDue > 0.01 ? 'text-rose-600' : 'text-emerald-600'}">
                ${formatINR(balanceDue)}
              </span>
            </div>

            <div class="pt-2 mt-2 border-t border-emerald-200/70 flex justify-between items-center text-[11px] text-slate-600 flex-wrap gap-2">
              <span><i class="fa-solid fa-wallet text-slate-400"></i> Mode: <strong class="text-slate-800">${escapeHtml(folio.payment_mode || 'Cash / Direct')}</strong></span>
              <span>Remarks: <strong class="text-slate-800">${escapeHtml(folio.payment_remarks || 'None')}</strong></span>
            </div>
          </div>
        </div>
      `;
    }

    // Also populate legacy hidden IDs if any other code looks for them
    const payableEl = document.getElementById('fmdl-payable-amount');
    if (payableEl) payableEl.textContent = formatINR(netPayableTotal);

    // Render itemized In-Room Dining / Restaurant orders list
    if (folio.room_service_orders && folio.room_service_orders.length > 0) {
      if (servicesBox) servicesBox.style.display = 'block';
      if (servicesCount) servicesCount.textContent = folio.room_service_orders.length;

      const totalFolioCharged = folio.room_service_orders
        .filter(ro => ro.payment_status === 'Charged to Room Folio')
        .reduce((sum, ro) => sum + Number(ro.total_amount || 0), 0);
      const totalDirectPaid = folio.room_service_orders
        .filter(ro => ro.payment_status && ro.payment_status !== 'Charged to Room Folio')
        .reduce((sum, ro) => sum + Number(ro.total_amount || 0), 0);

      let ordHtml = `
        <table class="w-full border-collapse bg-white border border-amber-200 rounded-lg overflow-hidden mb-1">
          <thead>
            <tr class="bg-amber-50 border-b border-amber-200 text-left">
              <th class="py-1.5 px-2 text-[10px] text-amber-800 w-[35px] text-center font-bold">SL</th>
              <th class="py-1.5 px-2.5 text-[10px] text-amber-800 font-bold">Order #</th>
              <th class="py-1.5 px-2.5 text-[10px] text-amber-800 font-bold">Date &amp; Time</th>
              <th class="py-1.5 px-2.5 text-[10px] text-amber-800 font-bold">Ordered Items</th>
              <th class="py-1.5 px-2.5 text-[10px] text-amber-800 text-center font-bold">Status</th>
              <th class="py-1.5 px-2.5 text-[10px] text-amber-800 text-right font-bold">Bill Amount</th>
            </tr>
          </thead>
          <tbody>
      `;

      folio.room_service_orders.forEach((ro, oIdx) => {
        let itemsDetail = (ro.items || []).map(i => `${i.quantity}x ${escapeHtml(i.item_name)} (${formatINR(i.unit_price)})`).join(', ');
        const isPaid = (ro.payment_status && ro.payment_status !== 'Charged to Room Folio' && ro.payment_status !== 'Pending');
        const isFolio = (ro.payment_status === 'Charged to Room Folio');

        let statusBadge = '';
        let amountCol = '';

        if (isPaid) {
          statusBadge = `<span class="inline-flex items-center gap-1 py-0.5 px-1.5 rounded text-[10px] font-extrabold bg-emerald-100 text-emerald-700 border border-emerald-200"><i class="fa-solid fa-circle-check"></i> PAID (${escapeHtml(ro.payment_status)})</span>`;
          amountCol = `<div class="font-mono font-extrabold text-emerald-600 text-[11px]">${formatINR(ro.total_amount)}</div><span class="text-[9px] text-emerald-600 font-bold">(Settled Direct)</span>`;
        } else if (isFolio) {
          statusBadge = `<span class="inline-flex items-center gap-1 py-0.5 px-1.5 rounded text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200"><i class="fa-solid fa-clock"></i> UNPAID (Charged to Room)</span>`;
          amountCol = `<div class="font-mono font-extrabold text-orange-600 text-[11px]">+ ${formatINR(ro.total_amount)}</div><span class="text-[9px] text-orange-700 font-bold">(Due at Checkout)</span>`;
        } else {
          statusBadge = `<span class="inline-block py-0.5 px-1.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600">${escapeHtml(ro.payment_status || ro.order_status || 'Pending')}</span>`;
          amountCol = `<span class="font-mono font-extrabold text-slate-600">${formatINR(ro.total_amount)}</span>`;
        }

        ordHtml += `
          <tr class="border-b border-orange-100">
            <td class="py-1.5 px-2 text-center font-extrabold font-mono text-amber-800 text-[10px]">${oIdx + 1}</td>
            <td class="py-1.5 px-2.5 font-mono font-bold text-orange-700">
              ${escapeHtml(ro.order_number)}
              ${ro.table_number ? `<span class="text-[9px] bg-indigo-100 text-indigo-700 border border-indigo-200 py-px px-1.5 rounded font-bold ml-1 font-sans inline-flex items-center gap-0.5"><i class="fa-solid fa-chair text-[8px]"></i> ${escapeHtml(ro.table_number)}</span>` : ''}
              ${Number(ro.discount_amount || 0) > 0 ? `<div class="text-[9px] text-emerald-700 font-bold mt-0.5"><i class="fa-solid fa-tag"></i> Food Disc: -${formatINR(ro.discount_amount)} (${ro.discount_type === 'percentage' ? ro.discount_percentage + '%' : 'Flat'})</div>` : ''}
            </td>
            <td class="py-1.5 px-2.5 text-slate-600 whitespace-nowrap">
              <i class="fa-regular fa-calendar-days text-[9px] text-amber-600"></i> ${escapeHtml(ro.date)}
            </td>
            <td class="py-1.5 px-2.5 text-slate-800 text-[10.5px]">${itemsDetail || escapeHtml(ro.items_summary) || 'Room Dining Service'}</td>
            <td class="py-1.5 px-2.5 text-center">
              ${statusBadge}
            </td>
            <td class="py-1.5 px-2.5 text-right whitespace-nowrap">${amountCol}</td>
          </tr>
        `;
      });
      ordHtml += `
          </tbody>
          <tfoot>
            <tr class="bg-amber-50 font-extrabold border-t-[1.5px] border-amber-200">
              <td colspan="4" class="p-2 text-[10px] text-amber-900">
                <strong>TOTAL DINING &amp; EXTRA SERVICES: ${folio.room_service_orders.length} ORDER(S)</strong>
                ${totalDirectPaid > 0 ? `<span class="ml-2.5 text-[9.5px] text-emerald-700 font-extrabold bg-emerald-100 py-0.5 px-1.5 rounded"><i class="fa-solid fa-circle-check"></i> Direct Settled: ${formatINR(totalDirectPaid)}</span>` : ''}
              </td>
              <td class="p-2 text-center text-[10px] text-amber-900 uppercase">
                Folio Due:
              </td>
              <td class="p-2 text-right font-mono text-orange-700 text-[11.5px] whitespace-nowrap">
                + ${formatINR(totalFolioCharged)}
              </td>
            </tr>
          </tfoot>
        </table>
      `;
      if (servicesList) servicesList.innerHTML = ordHtml;
    } else {
      if (servicesBox) servicesBox.style.display = 'none';
      if (servicesList) servicesList.innerHTML = '';
    }

    // Settlement History List
    const historyBox = document.getElementById('fmdl-settle-history-box');
    const historyList = document.getElementById('fmdl-settle-history-list');
    if (folio.settlements_history && folio.settlements_history.length > 0) {
      historyBox.style.display = 'block';
      let hHtml = `
        <table class="w-full border-collapse bg-white border border-slate-200 rounded-lg overflow-hidden text-xs">
          <thead>
            <tr class="bg-slate-50 border-b border-slate-200 text-left">
              <th class="py-1.5 px-2.5 text-[10px] text-slate-500 font-bold">Receipt #</th>
              <th class="py-1.5 px-2.5 text-[10px] text-slate-500 font-bold">Date &amp; Time</th>
              <th class="py-1.5 px-2.5 text-[10px] text-slate-500 font-bold">Method</th>
              <th class="py-1.5 px-2.5 text-[10px] text-slate-500 text-right font-bold">Amount Paid</th>
              <th class="py-1.5 px-2.5 text-[10px] text-slate-500 font-bold">Remarks</th>
            </tr>
          </thead>
          <tbody>
      `;
      folio.settlements_history.forEach(sh => {
        hHtml += `
          <tr class="border-b border-slate-100">
            <td class="py-1.5 px-2.5 font-mono font-bold text-indigo-600">${escapeHtml(sh.settlement_number)}</td>
            <td class="py-1.5 px-2.5 text-slate-700">${escapeHtml(sh.date)} ${escapeHtml(sh.time)}</td>
            <td class="py-1.5 px-2.5 font-bold text-slate-900">${escapeHtml(sh.payment_mode)}</td>
            <td class="py-1.5 px-2.5 text-right font-mono font-extrabold text-emerald-600">${formatINR(sh.amount)}</td>
            <td class="py-1.5 px-2.5 text-slate-500">${escapeHtml(sh.remarks)}</td>
          </tr>
        `;
      });
      hHtml += '</tbody></table>';
      historyList.innerHTML = hHtml;
    } else {
      historyBox.style.display = 'none';
      historyList.innerHTML = '';
    }
  }

  function configureFolioActions(folio) {
    const btnSettle = document.getElementById('fmdl-action-btn-settle');
    const btnCheckout = document.getElementById('fmdl-action-btn-checkout');
    const badgeLocked = document.getElementById('fmdl-badge-locked');

    const isCheckedOut = (folio.is_all_checked_out !== undefined) 
      ? folio.is_all_checked_out 
      : ((folio.status || '').toLowerCase() === 'checked out');
    const isSettled = (folio.status || '').toLowerCase() === 'settlement done' || Number(folio.balance) <= 0.01;

    // Toggle visibility of Food Bill Only print buttons based on whether food orders exist
    const foodOrders = folio.room_service_orders || [];
    const hasFood = foodOrders.length > 0 || Number(folio.total_food_amount || 0) > 0;
    ['fmdl-bar-print-food', 'fmdl-settle-print-food', 'fmdl-footer-print-food'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.style.display = hasFood ? 'inline-flex' : 'none';
    });

    if (isCheckedOut) {
      btnSettle.style.display = 'none';
      btnCheckout.style.display = 'none';
      badgeLocked.style.display = 'inline-flex';
      badgeLocked.innerHTML = '<i class="fa-solid fa-lock text-slate-500"></i> Stay Finalized &amp; Checked Out (Locked)';
    } else if (folio.balance > 0.01) {
      // Balance Due: Show Settle Button, Hide Checkout
      btnSettle.style.display = 'inline-flex';
      btnSettle.innerHTML = `<i class="fa-solid fa-calculator"></i> Settle Balance (${formatINR(folio.balance)})`;
      btnCheckout.style.display = 'none';
      badgeLocked.style.display = 'none';
    } else {
      // Balance is Cleared: Settlement is Done -> Show Check Out Button!
      btnSettle.style.display = 'none';
      btnCheckout.style.display = 'inline-flex';
      btnCheckout.innerHTML = '<i class="fa-solid fa-right-from-bracket"></i> Check Out';
      badgeLocked.style.display = 'none';
    }
  }

  function toggleFolioSettlementPanel() {
    const panel = document.getElementById('fmdl-settlement-interactive-panel');
    if (panel.style.display === 'none' || panel.style.display === '') {
      panel.style.display = 'block';
      if (activeFolioData) {
        document.getElementById('fmdl-input-settle-amount').value = Number(activeFolioData.balance || 0).toFixed(2);
        document.getElementById('fmdl-btn-payfull-val').textContent = formatINR(activeFolioData.balance);

        const roomBal = Number(activeFolioData.room_balance || 0);
        const foodBal = Number(activeFolioData.food_balance || 0);

        const btnRoom = document.getElementById('fmdl-btn-payroom');
        const valRoom = document.getElementById('fmdl-btn-payroom-val');
        if (btnRoom && valRoom) {
          if (roomBal > 0.01 && foodBal > 0.01) {
            btnRoom.classList.remove('hidden');
            valRoom.textContent = formatINR(roomBal);
          } else {
            btnRoom.classList.add('hidden');
          }
        }

        const btnFood = document.getElementById('fmdl-btn-payfood');
        const valFood = document.getElementById('fmdl-btn-payfood-val');
        if (btnFood && valFood) {
          if (foodBal > 0.01 && roomBal > 0.01) {
            btnFood.classList.remove('hidden');
            valFood.textContent = formatINR(foodBal);
          } else {
            btnFood.classList.add('hidden');
          }
        }
      }
      panel.scrollIntoView({ behavior: 'smooth' });
    } else {
      panel.style.display = 'none';
    }
  }

  function setFullFolioSettlementAmount() {
    if (activeFolioData && activeFolioData.balance > 0) {
      document.getElementById('fmdl-input-settle-amount').value = Number(activeFolioData.balance).toFixed(2);
    }
  }

  function setRoomFolioSettlementAmount() {
    if (activeFolioData && activeFolioData.room_balance !== undefined) {
      document.getElementById('fmdl-input-settle-amount').value = Number(activeFolioData.room_balance).toFixed(2);
    }
  }

  function setFoodFolioSettlementAmount() {
    if (activeFolioData && activeFolioData.food_balance !== undefined) {
      document.getElementById('fmdl-input-settle-amount').value = Number(activeFolioData.food_balance).toFixed(2);
    }
  }

  function executeFolioSettlement() {
    if (!activeFolioData) return;

    const amountInput = document.getElementById('fmdl-input-settle-amount');
    const settleAmount = parseFloat(amountInput.value);
    const modeSelect = document.getElementById('fmdl-select-settle-mode');
    const txnInput = document.getElementById('fmdl-input-settle-txn');
    const remarksInput = document.getElementById('fmdl-input-settle-remarks');
    const confirmBtn = document.getElementById('fmdl-btn-confirm-settlement');
    const autoCheckoutCheck = document.getElementById('fmdl-check-auto-checkout');
    const autoCheckout = autoCheckoutCheck && autoCheckoutCheck.checked ? 1 : 0;

    if (isNaN(settleAmount) || settleAmount <= 0) {
      Swal.fire({
        icon: 'warning',
        title: 'Invalid Amount',
        text: 'Please enter a valid settlement amount greater than 0.',
        confirmButtonColor: '#4f46e5'
      });
      amountInput.focus();
      return;
    }

    if (settleAmount > (Number(activeFolioData.balance) + 0.01)) {
      Swal.fire({
        icon: 'warning',
        title: 'Amount Exceeded',
        text: `Settlement amount cannot exceed the current balance of ${formatINR(activeFolioData.balance)}.`,
        confirmButtonColor: '#4f46e5'
      });
      amountInput.focus();
      return;
    }

    confirmBtn.disabled = true;
    confirmBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';

    fetch(`{{ url('front-office/folio') }}/${activeFolioData.id}/settle`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': '{{ csrf_token() }}',
        'Accept': 'application/json',
      },
      body: JSON.stringify({
        amount: settleAmount,
        payment_mode_id: modeSelect.value,
        transaction_id: txnInput.value.trim(),
        remarks: remarksInput.value.trim(),
        auto_checkout: autoCheckout,
      })
    })
    .then(res => res.json())
    .then(data => {
      confirmBtn.disabled = false;
      confirmBtn.innerHTML = '<i class="fa-solid fa-check-circle"></i> Settle Payment &amp; Check Out';

      if (data.success) {
        if (data.is_checked_out) {
          Swal.fire({
            icon: 'success',
            title: 'Settled & Checked Out!',
            html: `${data.message || 'Payment settled and reservation checked out successfully!'}<br><br><strong>Would you like to print the settled bill now?</strong>`,
            showCancelButton: true,
            confirmButtonColor: '#4f46e5',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fa-solid fa-print"></i> Print Bill Options',
            cancelButtonText: 'Done / Close'
          }).then(result => {
            if (result.isConfirmed) {
              promptPrintBillModal(activeFolioData.id, () => window.location.reload());
            } else {
              window.location.reload();
            }
          });
        } else {
          Swal.fire({
            icon: 'success',
            title: 'Settlement Saved!',
            html: `${data.message || 'Settlement processed successfully!'}<br><br>Would you like to print the updated bill for customer?`,
            showCancelButton: true,
            confirmButtonColor: '#4f46e5',
            cancelButtonColor: '#10b981',
            confirmButtonText: '<i class="fa-solid fa-print"></i> Print Bill',
            cancelButtonText: 'OK'
          }).then((res) => {
            if (res.isConfirmed) {
              promptPrintBillModal(activeFolioData.id, () => window.location.reload());
            } else {
              window.location.reload();
            }
          });
        }
      } else {
        Swal.fire({
          icon: 'warning',
          title: 'Settlement Notice',
          text: data.error || data.message || 'Settlement failed. Please check your inputs.',
          confirmButtonColor: '#4f46e5'
        });
      }
    })
    .catch(err => {
      confirmBtn.disabled = false;
      confirmBtn.innerHTML = '<i class="fa-solid fa-check-circle"></i> Settle Payment &amp; Check Out';
      console.error(err);
      Swal.fire({
        icon: 'error',
        title: 'System Error',
        text: 'An error occurred during settlement submission. Please try again.',
        confirmButtonColor: '#4f46e5'
      });
    });
  }

  function executeFolioCheckout() {
    if (!activeFolioData) return;

    const isCompanyFolio = (activeFolioData.registration_type || '').toLowerCase() === 'company' || !!activeFolioData.company;

    if (activeFolioData.balance > 0.01 && !isCompanyFolio) {
      Swal.fire({
        icon: 'warning',
        title: 'Outstanding Balance Due',
        html: `Cannot check out reservation with outstanding balance of <strong class="text-rose-600 font-extrabold">${formatINR(activeFolioData.balance)}</strong>.<br><br>Please complete settlement first before checking out.`,
        confirmButtonColor: '#4f46e5',
        confirmButtonText: 'OK'
      });
      return;
    }

    const companyNote = (isCompanyFolio && activeFolioData.balance > 0.01)
      ? `<div class="bg-fuchsia-50 border border-fuchsia-300 text-fuchsia-800 p-2 px-2.5 rounded-lg text-xs font-bold mb-2.5 text-left"><i class="fa-solid fa-building mr-1"></i> Company Billing Account: Outstanding balance of ${formatINR(activeFolioData.balance)} will remain on corporate ledger without pre-settlement.</div>`
      : '';

    Swal.fire({
      title: 'Confirm Room Check-Out',
      html: `
        ${companyNote}
        Are you sure you want to Check Out Booking <strong>#${escapeHtml(activeFolioData.reserve_id)}</strong> for <strong>${escapeHtml(activeFolioData.primary_guest?.name || 'Guest')}</strong>?<br><br><span class="text-xs text-slate-500">The room status will be automatically scheduled for Housekeeping.</span>
      `,
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: '#10b981',
      cancelButtonColor: '#64748b',
      confirmButtonText: '<i class="fa-solid fa-check"></i> Yes, Check Out',
      cancelButtonText: 'Cancel'
    }).then(result => {
      if (!result.isConfirmed) return;

      const btn = document.getElementById('fmdl-action-btn-checkout');
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing Check Out...';
      }

      fetch(`{{ url('front-office/folio') }}/${activeFolioData.id}/checkout`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json',
        },
        body: JSON.stringify({
          remarks: 'Checked out from Settlement Manager Counter'
        })
      })
      .then(res => res.json())
      .then(data => {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<i class="fa-solid fa-right-from-bracket"></i> Check Out';
        }
        if (data.success) {
          Swal.fire({
            icon: 'success',
            title: 'Check Out Complete!',
            text: data.message || 'Reservation successfully checked out! Room(s) scheduled for housekeeping.',
            confirmButtonColor: '#10b981',
            confirmButtonText: 'OK'
          }).then(() => {
            window.location.reload();
          });
        } else {
          Swal.fire({
            icon: 'warning',
            title: 'Check Out Notice',
            text: data.error || data.message || 'Check out failed.',
            confirmButtonColor: '#4f46e5'
          });
        }
      })
      .catch(err => {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<i class="fa-solid fa-right-from-bracket"></i> Check Out';
        }
        console.error(err);
        Swal.fire({
          icon: 'error',
          title: 'System Error',
          text: 'Network error while processing check out. Please try again.',
          confirmButtonColor: '#4f46e5'
        });
      });
    });
  }

  function closeFolioModal() {
    const modalEl = document.getElementById('folio-details-modal');
    if (modalEl) {
      modalEl.classList.remove('open');
      modalEl.style.setProperty('display', 'none', 'important');
    }
    document.body.style.overflow = '';
    if (typeof closeModal === 'function') {
      try { closeModal('folio-details-modal'); } catch (_) {}
    }
  }

  function openEarlyCheckoutConfirmModal(bookingId, guestName, roomNumber) {
    document.getElementById('eccm-booking-id').value = bookingId;
    document.getElementById('eccm-guest-name').textContent = guestName;
    document.getElementById('eccm-room-no').textContent = roomNumber;
    
    // Format current date and time
    const now = new Date();
    const dateFormatted = now.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
    const timeFormatted = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });

    document.getElementById('eccm-checkout-date').textContent = dateFormatted;
    document.getElementById('eccm-checkout-time').textContent = timeFormatted;

    const btn = document.getElementById('eccm-btn-confirm');
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-check"></i> Yes, Early Check Out';
    }

    const modalEl = document.getElementById('early-checkout-confirm-modal');
    if (modalEl) {
      modalEl.classList.add('open');
      modalEl.style.setProperty('display', 'flex', 'important');
    }
  }

  function closeEarlyCheckoutConfirmModal() {
    const modalEl = document.getElementById('early-checkout-confirm-modal');
    if (modalEl) {
      modalEl.classList.remove('open');
      modalEl.style.setProperty('display', 'none', 'important');
    }
    if (typeof closeModal === 'function') {
      try { closeModal('early-checkout-confirm-modal'); } catch (_) {}
    }
  }

  function executeEarlyCheckout() {
    const bookingId = document.getElementById('eccm-booking-id').value;
    if (!bookingId) return;

    const btn = document.getElementById('eccm-btn-confirm');
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Checking Out...';
    }

    fetch(`{{ url('front-office/folio/early-checkout-guest') }}/${bookingId}`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': '{{ csrf_token() }}',
        'Accept': 'application/json',
      },
      body: JSON.stringify({
        remarks: 'Early checked out via view dossier'
      })
    })
    .then(res => res.json())
    .then(data => {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check"></i> Yes, Early Check Out';
      }
      closeEarlyCheckoutConfirmModal();

      if (data.success) {
        Swal.fire({
          icon: 'success',
          title: 'Guest Checked Out Early!',
          text: data.message || 'Guest checked out successfully.',
          confirmButtonColor: '#10b981',
          confirmButtonText: 'OK'
        }).then(() => {
          if (data.is_all_checked_out) {
            window.location.reload();
          } else if (activeFolioData && activeFolioData.id) {
            openEarlyCheckoutRoomsModalById(activeFolioData.id);
            if (document.getElementById('folio-details-modal')?.classList.contains('open')) {
              openFolioModalById(activeFolioData.id, true);
            }
          }
        });
      } else {
        Swal.fire({
          icon: 'warning',
          title: 'Notice',
          text: data.error || data.message || 'Early check out could not be completed.',
          confirmButtonColor: '#4f46e5'
        });
      }
    })
    .catch(err => {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check"></i> Yes, Early Check Out';
      }
      console.error(err);
      Swal.fire({
        icon: 'error',
        title: 'System Error',
        text: 'Network error while processing early check out. Please try again.',
        confirmButtonColor: '#4f46e5'
      });
    });
  }

  /**
   * Action: Quick Check-Out Button
   * Age Bill Berobe Then Settlement workflow:
   * - If not settled: offers guest bill review and direct settlement modal
   * - If settled: confirms checkout with option to print final bill first
   */
  function handleRowCheckout(bookingId, isSettled, balanceVal, primaryGuestName, reserveId, status, isCompany) {
    if (status === 'Checked Out') {
      Swal.fire({
        icon: 'info',
        title: 'Already Checked Out',
        text: 'This reservation is already checked out.',
        confirmButtonColor: '#4f46e5'
      });
      return;
    }

    const canCheckoutDirect = isSettled || !!isCompany;

    if (!canCheckoutDirect && balanceVal > 0.01) {
      // Customer wants to see bill first ("age bill berobe then settlement")
      Swal.fire({
        title: 'Review Bill & Settle',
        html: `
          <div class="text-left text-xs text-slate-600 mb-3 leading-relaxed">
            Guest <strong>${escapeHtml(primaryGuestName)}</strong> has an outstanding balance of <strong class="text-rose-600 text-sm font-extrabold font-mono">${formatINR(balanceVal)}</strong>.
            <div class="mt-2 text-slate-500">
              Customer needs to verify the bill before payment. You can print the bill (Combined, Room or Food) or open the settlement counter to review &amp; auto-checkout.
            </div>
          </div>
        `,
        icon: 'info',
        showCancelButton: true,
        showDenyButton: true,
        confirmButtonColor: '#4f46e5',
        denyButtonColor: '#0284c7',
        cancelButtonColor: '#64748b',
        confirmButtonText: '<i class="fa-solid fa-calculator"></i> Review Bill &amp; Settle',
        denyButtonText: '<i class="fa-solid fa-print"></i> Print Bill Options',
        cancelButtonText: 'Cancel'
      }).then(result => {
        if (result.isConfirmed) {
          window.location.href = `{{ url('front-office/folio') }}/${bookingId}/settle?back=checkout`;
        } else if (result.isDenied) {
          promptPrintBillModal(bookingId);
        }
      });
      return;
    }

    const companyNote = (isCompany && balanceVal > 0.01)
      ? `<div class="bg-fuchsia-50 border border-fuchsia-300 text-fuchsia-800 p-2 px-2.5 rounded-lg text-xs font-bold mb-2.5 text-left"><i class="fa-solid fa-building mr-1"></i> Company Billing: Balance of ${formatINR(balanceVal)} will remain on corporate ledger.</div>`
      : 'Guest payments are fully settled.<br><br>';

    Swal.fire({
      title: 'Confirm Room Check-Out',
      html: `
        ${companyNote}Proceed to check out Booking <strong>#${escapeHtml(reserveId)}</strong> for <strong>${escapeHtml(primaryGuestName)}</strong>?<br><br>
        <span class="text-xs text-slate-500">You can print the final customer receipt or check out immediately. All assigned room(s) will be automatically scheduled for Housekeeping.</span>
      `,
      icon: 'question',
      showCancelButton: true,
      showDenyButton: true,
      confirmButtonColor: '#10b981',
      denyButtonColor: '#4f46e5',
      cancelButtonColor: '#64748b',
      confirmButtonText: '<i class="fa-solid fa-right-from-bracket"></i> Check Out Now',
      denyButtonText: '<i class="fa-solid fa-print"></i> Print Bill First',
      cancelButtonText: 'Cancel'
    }).then(result => {
      if (result.isDenied) {
        promptPrintBillModal(bookingId);
        return;
      }
      if (!result.isConfirmed) return;

      Swal.fire({
        title: 'Processing Check-Out...',
        text: 'Scheduling room housekeeping & finalizing departure.',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
      });

      fetch(`{{ url('front-office/checkout') }}/${bookingId}/checkout`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json',
        },
        body: JSON.stringify({
          remarks: 'Direct checkout from Checkout Counter'
        })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          Swal.fire({
            icon: 'success',
            title: 'Checked Out Successfully!',
            text: data.message || 'Reservation successfully checked out! Room(s) scheduled for housekeeping.',
            confirmButtonColor: '#10b981',
            confirmButtonText: 'OK'
          }).then(() => {
            window.location.reload();
          });
        } else {
          Swal.fire({
            icon: 'warning',
            title: 'Checkout Notice',
            text: data.error || data.message || 'Checkout failed.',
            confirmButtonColor: '#4f46e5'
          });
        }
      })
      .catch(err => {
        console.error(err);
        Swal.fire({
          icon: 'error',
          title: 'System Error',
          text: 'Network error while processing checkout. Please try again.',
          confirmButtonColor: '#4f46e5'
        });
      });
    });
  }

  /**
   * Action: Early Check-Out Button
   * Opens room and floor wise occupants modal
   */
  function openEarlyCheckoutRoomsModalById(bookingId) {
    Swal.fire({
      title: 'Loading Guest Details...',
      text: 'Fetching room & occupant details.',
      allowOutsideClick: false,
      didOpen: () => { Swal.showLoading(); }
    });

    fetch(`{{ url('front-office/checkout') }}/${bookingId}/details`)
      .then(res => res.json())
      .then(data => {
        Swal.close();
        if (!data.success || !data.folio) {
          Swal.fire({
            icon: 'error',
            title: 'Not Found',
            text: 'Could not load reservation details.',
            confirmButtonColor: '#4f46e5'
          });
          return;
        }

        activeFolioData = data.folio;
        populateEarlyCheckoutRoomsModal(data.folio);
      })
      .catch(err => {
        Swal.close();
        console.error(err);
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: 'Failed to fetch reservation dossier.',
          confirmButtonColor: '#4f46e5'
        });
      });
  }

  function populateEarlyCheckoutRoomsModal(folio) {
    document.getElementById('ecrm-reserve-id').textContent = folio.reserve_id || ('RES-' + folio.id);
    document.getElementById('ecrm-primary-guest').textContent = folio.primary_guest?.name || 'Guest';

    const isCompanyFolio = (folio.registration_type || '').toLowerCase() === 'company' || !!folio.company;
    const isSettled = (Number(folio.balance) <= 0.01) || (folio.status || '').toLowerCase() === 'settlement done';
    const canEarlyCheckout = isSettled || isCompanyFolio;
    const statusBadge = document.getElementById('ecrm-status-badge');
    const noticeEl = document.getElementById('ecrm-settle-notice');

    if (isSettled) {
      statusBadge.className = 'badge-settle-pill settled';
      statusBadge.innerHTML = '<i class="fa-solid fa-circle-check text-emerald-500"></i> Settled (Clear)';
      noticeEl.className = 'mb-3.5 p-3 rounded-xl text-xs flex items-center justify-between gap-2.5 bg-emerald-50 border border-emerald-200 text-emerald-800';
      noticeEl.innerHTML = '<div><i class="fa-solid fa-check-circle text-emerald-600"></i> <strong>Payments Cleared:</strong> All dues are settled. You can early check-out individual occupants below.</div>';
    } else if (isCompanyFolio) {
      statusBadge.className = 'badge-settle-pill bg-fuchsia-50 text-fuchsia-800 border border-fuchsia-200';
      statusBadge.innerHTML = `<i class="fa-solid fa-building text-fuchsia-600"></i> Company Account (₹ ${Number(folio.balance).toFixed(2)} Billed)`;
      noticeEl.className = 'mb-3.5 p-3 rounded-xl text-xs flex items-center justify-between gap-2.5 bg-fuchsia-50 border border-fuchsia-200 text-fuchsia-800';
      noticeEl.innerHTML = `<div><i class="fa-solid fa-building text-fuchsia-600"></i> <strong>Company Corporate Account:</strong> Outstanding balance of <strong>₹ ${Number(folio.balance).toFixed(2)}</strong> is retained on corporate ledger. Occupants can early check-out without pre-settlement.</div>`;
    } else {
      statusBadge.className = 'badge-settle-pill unsettled';
      statusBadge.innerHTML = `<i class="fa-solid fa-clock text-rose-500"></i> Unsettled (₹ ${Number(folio.balance).toFixed(2)} Due)`;
      noticeEl.className = 'mb-3.5 p-3 rounded-xl text-xs flex items-center justify-between gap-2.5 bg-rose-50 border border-rose-200 text-rose-800';
      noticeEl.innerHTML = `<div><i class="fa-solid fa-triangle-exclamation text-rose-600"></i> <strong>Payment Due:</strong> Outstanding balance of <strong>₹ ${Number(folio.balance).toFixed(2)}</strong> is not settled yet. Complete settlement before early check-out.</div>`;
    }

    const grid = document.getElementById('ecrm-rooms-card-grid');
    const rooms = folio.rooms || [];
    if (rooms.length === 0) {
      grid.innerHTML = '<div class="text-slate-400 text-xs italic p-2.5">No allocated rooms found for this booking.</div>';
    } else {
      let totalOccupants = 0;
      rooms.forEach(r => totalOccupants += (r.occupants ? r.occupants.length : 0));
      const hasMultiple = totalOccupants > 1;

      let html = '';
      rooms.forEach(r => {
        const isVacated = r.is_vacated === true;
        const roomStatusBadge = isVacated
          ? `<span class="bg-rose-50 text-rose-600 border border-rose-200 text-[10px] font-extrabold px-2 py-0.5 rounded-md inline-flex items-center gap-1"><i class="fa-solid fa-broom"></i> Vacated (Housekeeping Dirty)</span>`
          : `<span class="bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-extrabold px-2 py-0.5 rounded-md inline-flex items-center gap-1"><i class="fa-solid fa-bed"></i> Reserved / Occupied</span>`;

        html += `
          <div class="room-alloc-card bg-white border border-slate-200 rounded-xl p-3.5 mb-3 shadow-2xs">
            <div class="room-alloc-header flex justify-between items-center border-b border-slate-100 pb-2.5 mb-2.5 flex-wrap gap-2">
              <div class="flex items-center gap-2 flex-wrap">
                <span class="room-tag inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-mono font-extrabold text-xs bg-indigo-50 text-indigo-700 border border-indigo-200">
                  <i class="fa-solid fa-door-open text-[10px]"></i> ${escapeHtml(r.room_number)}
                </span>
                <span class="text-xs font-extrabold text-slate-900">Floor ${escapeHtml(r.floor)}</span>
                <span class="text-slate-300">•</span>
                <span class="text-[11px] text-slate-500 font-semibold">${escapeHtml(r.category)}</span>
                <span class="text-slate-300">•</span>
                <span class="text-[11px] text-slate-500">${escapeHtml(r.bedding)}</span>
                ${roomStatusBadge}
              </div>
              <div class="text-[11px] font-mono font-extrabold text-indigo-600">
                ${formatINR(r.rate)} / night
              </div>
            </div>
            <div>
              <div class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider mb-1.5">
                Registered Occupants in this Room:
              </div>
              <div class="flex flex-col gap-1.5">
        `;

        if (r.occupants && r.occupants.length > 0) {
          r.occupants.forEach(occ => {
            const isCheckedOut = occ.is_checked_out || (occ.status === 'Checked Out');
            let actionMarkup = '';

            if (isCheckedOut) {
              const dtParts = [];
              if (occ.checkout_date) dtParts.push(occ.checkout_date);
              if (occ.checkout_time) dtParts.push(occ.checkout_time);
              const dtText = dtParts.join(' ');
              actionMarkup = `
                <span class="badge-checked-out-occupant text-[10px] font-extrabold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-md inline-flex items-center gap-1" title="This occupant is checked out">
                  <i class="fa-solid fa-circle-check text-emerald-500"></i> Checked Out ${dtText ? '(' + escapeHtml(dtText) + ')' : ''}
                </span>
              `;
            } else if (!canEarlyCheckout) {
              actionMarkup = `
                <button type="button" 
                        class="btn-early-checkout bg-slate-100 text-slate-500 border-slate-300 cursor-not-allowed" 
                        onclick="Swal.fire({icon: 'warning', title: 'Not Settled Yet', html: 'Cannot early check out this occupant. Reservation balance of <strong>₹ ${Number(folio.balance).toFixed(2)}</strong> is not settled yet.<br><br>Please settle all dues first.', confirmButtonColor: '#4f46e5'})" 
                        title="Dues not settled yet">
                  <i class="fa-solid fa-lock"></i> Settle Dues First
                </button>
              `;
            } else if (hasMultiple) {
              actionMarkup = `
                <button type="button" 
                        class="btn-early-checkout" 
                        onclick="openEarlyCheckoutConfirmModal(${occ.booking_id}, '${escapeHtml(occ.name).replace(/'/g, "\\'")}', '${escapeHtml(r.room_number).replace(/'/g, "\\'")}')" 
                        title="Early Check-out this specific occupant from Room ${escapeHtml(r.room_number)}">
                  <i class="fa-solid fa-person-walking-arrow-right"></i> Early Checkout
                </button>
              `;
            } else {
              actionMarkup = `
                <button type="button" 
                        class="btn-early-checkout bg-rose-50 text-rose-600 border-rose-300 hover:bg-rose-600 hover:text-white hover:border-rose-600" 
                        onclick="closeEarlyCheckoutRoomsModal(); handleRowCheckout(${folio.id}, true, 0, '${escapeHtml(occ.name).replace(/'/g, "\\'")}', '${escapeHtml(folio.reserve_id).replace(/'/g, "\\'")}', '${escapeHtml(folio.status).replace(/'/g, "\\'")}')" 
                        title="Check out this single-occupant reservation">
                  <i class="fa-solid fa-right-from-bracket"></i> Check Out
                </button>
              `;
            }

            html += `
              <div class="occupant-badge-row flex items-center justify-between py-1.5 px-2.5 bg-slate-50 border border-slate-200/80 rounded-lg text-xs ${isCheckedOut ? 'opacity-70' : ''}">
                <div class="flex items-center gap-1.5">
                  <i class="fa-solid ${occ.is_primary ? 'fa-star text-amber-500' : 'fa-user text-indigo-500'}"></i>
                  <strong class="${isCheckedOut ? 'text-slate-500 line-through' : 'text-slate-800'} font-bold">${escapeHtml(occ.name)}</strong>
                  ${occ.is_primary ? '<span class="bg-amber-100 text-amber-800 text-[9px] font-extrabold px-1.5 py-0.5 rounded">Primary</span>' : ''}
                </div>
                <div class="flex items-center gap-2.5 text-slate-500 font-mono text-[11px]">
                  <span><i class="fa-solid fa-phone text-[9px] text-emerald-500"></i> ${escapeHtml(occ.mobile || 'N/A')}</span>
                  <span class="text-slate-300">•</span>
                  <span>${escapeHtml(occ.id_card_type || 'ID')}: ${escapeHtml(occ.id_card_number || 'N/A')}</span>
                  ${actionMarkup}
                </div>
              </div>
            `;
          });
        } else {
          html += '<div class="text-[11px] text-slate-400">No occupants assigned yet.</div>';
        }

        html += `
              </div>
            </div>
          </div>
        `;
      });
      grid.innerHTML = html;
    }

    const modal = document.getElementById('early-checkout-rooms-modal');
    if (modal) {
      modal.classList.add('open');
      modal.style.setProperty('display', 'flex', 'important');
      document.body.style.overflow = 'hidden';
    }
  }

  function closeEarlyCheckoutRoomsModal() {
    const modal = document.getElementById('early-checkout-rooms-modal');
    if (modal) {
      modal.classList.remove('open');
      modal.style.setProperty('display', 'none', 'important');
    }
    document.body.style.overflow = '';
  }

  // Close on backdrop click & ESC key + Event Delegation for View Action Buttons
  document.addEventListener('DOMContentLoaded', function() {
    const modalBackdrop = document.getElementById('folio-details-modal');
    if (modalBackdrop) {
      modalBackdrop.addEventListener('click', function(e) {
        if (e.target === this) {
          closeFolioModal();
        }
      });
    }

    const ecrmModalBackdrop = document.getElementById('early-checkout-rooms-modal');
    if (ecrmModalBackdrop) {
      ecrmModalBackdrop.addEventListener('click', function(e) {
        if (e.target === this) {
          closeEarlyCheckoutRoomsModal();
        }
      });
    }

    const earlyModalBackdrop = document.getElementById('early-checkout-confirm-modal');
    if (earlyModalBackdrop) {
      earlyModalBackdrop.addEventListener('click', function(e) {
        if (e.target === this) {
          closeEarlyCheckoutConfirmModal();
        }
      });
    }

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        closeEarlyCheckoutConfirmModal();
        closeEarlyCheckoutRoomsModal();
        closeFolioModal();
      }
    });

    // Delegated click handler for booking numbers
    // Auto-redirect to dedicated page when redirected with query action (settle, details, etc.)
    const urlParams = new URLSearchParams(window.location.search);
    const qBookingId = urlParams.get('booking_id');
    const qRoom = urlParams.get('room');
    const qAction = urlParams.get('action');

    let targetBookingId = qBookingId;
    if (!targetBookingId && qRoom) {
      const cleanR = qRoom.replace(/^r/i, '');
      const rowMatch = document.querySelector(`tr[data-room-numbers*="${cleanR}"]`) || document.querySelector(`tr.folio-row`);
      if (rowMatch) {
        targetBookingId = rowMatch.getAttribute('data-booking-id');
      }
    }
    if (!targetBookingId && (urlParams.has('search') || qAction)) {
      const firstRow = document.querySelector('tr.folio-row[data-booking-id]');
      if (firstRow) {
        targetBookingId = firstRow.getAttribute('data-booking-id');
      }
    }

    if (targetBookingId && qAction) {
      setTimeout(() => {
        if (qAction === 'settle' || qAction === 'settlement') {
          window.location.href = `{{ url('front-office/folio') }}/${targetBookingId}/settle?back=checkout`;
        } else if (qAction === 'checkout') {
          const rowBtn = document.querySelector(`#row-folio-${targetBookingId} .btn-action-checkout`);
          if (rowBtn) {
            rowBtn.click();
          } else {
            window.location.href = `{{ url('front-office/folio') }}/${targetBookingId}/settle?back=checkout`;
          }
        } else if (qAction === 'extend') {
          if (typeof openExtendStayModal === 'function') {
            openExtendStayModal(targetBookingId);
          }
        } else if (qAction === 'early-checkout') {
          if (typeof openEarlyCheckoutRoomsModalById === 'function') {
            openEarlyCheckoutRoomsModalById(targetBookingId);
          }
        } else if (qAction === 'details') {
          window.location.href = `{{ url('front-office/folio') }}/${targetBookingId}/view?back=checkout`;
        }
      }, 400);
    }
  });

  /**
   * Print Folio Invoice with 3 Bill Modes:
   * - 'combined': Consolidated bill with both Room Stay Charges & Food Dining Orders
   * - 'room': Room Stay charges, Room GST, Advance and Room balance due only
   * - 'food': Restaurant POS & In-Room Dining orders, food GST and food balance due only
   */
  function printFolioInvoice(mode = 'combined', customFolio = null, options = {}) {
    const f = customFolio || activeFolioData;
    if (!f) return;
    if (typeof window.buildSagarSonnetBillDocument === 'function') {
      const built = window.buildSagarSonnetBillDocument(f, mode, {
        attachFoodToRoomTariff: Boolean(options?.attachFoodToRoomTariff !== undefined ? options.attachFoodToRoomTariff : window.attachFoodToRoomTariffFlag)
      });
      let iframe = document.getElementById('folio-print-frame');
      if (iframe) iframe.remove();
      iframe = document.createElement('iframe');
      iframe.id = 'folio-print-frame';
      iframe.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:1px;height:1px;border:none;opacity:0;';
      document.body.appendChild(iframe);
      const doc = iframe.contentWindow.document;
      doc.open();
      doc.write('<!DOCTYPE html><html><' + 'head><title>Tax Invoice - ' + escapeHtml(f.folio_number || f.id) + '</title><style>' + built.styles + '</style></' + 'head><' + 'body>' + built.html + '</' + 'body></html>');
      doc.close();
      setTimeout(function() {
        try { iframe.contentWindow.focus(); iframe.contentWindow.print(); } catch (err) { console.error('Print iframe error:', err); }
        setTimeout(function() { if (iframe && iframe.parentNode) iframe.parentNode.removeChild(iframe); }, 2500);
      }, 200);
      return;
    }
    const pg = f.primary_guest || {};
    const balance = Number(f.balance || 0);

    const isExtraOrder = o => Boolean(o.is_extra_service || o.order_type === 'extra_service' || (o.items && o.items.some(it => it.hotel_service_id)) || (o.served_by && o.served_by !== 'POS Cashier' && !o.table_number));
    const allOrders = f.room_service_orders || [];
    const foodOrders = allOrders.filter(o => !isExtraOrder(o));
    const extraOrders = allOrders.filter(isExtraOrder);

    const roomBalance = Number(f.room_balance !== undefined ? f.room_balance : Math.max(0, (f.room_payable_amount || 0) - (f.advance_amount || 0)));
    const foodBalance = Number(f.food_balance !== undefined ? f.food_balance : (f.effective_extra_charges !== undefined ? f.effective_extra_charges : foodOrders.reduce((sum, o) => sum + Number(o.total_amount || 0), 0)));
    const extraBalance = Number(f.extra_services_balance !== undefined ? f.extra_services_balance : extraOrders.reduce((sum, o) => sum + Number(o.total_amount || 0), 0));
    const isPreSettlement = balance > 0.01 && !['settlement done', 'settled', 'checked out'].includes((f.status || '').toLowerCase());

    // Format INR helper
    const formatINR = num => '₹ ' + Number(num || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    // Mode title & subtitle
    let billTypeTitle = 'CONSOLIDATED TAX INVOICE & SETTLEMENT RECEIPT';
    let billTypeBadge = 'COMBINED (ROOM + FOOD + SERVICES)';
    let displayBalance = balance;

    if (mode === 'room') {
      billTypeTitle = isPreSettlement ? 'PROFORMA TAX INVOICE - ROOM CHARGES' : 'TAX INVOICE - ROOM CHARGES';
      billTypeBadge = 'ROOM STAY BILL ONLY';
      displayBalance = roomBalance;
    } else if (mode === 'food') {
      billTypeTitle = isPreSettlement ? 'PROFORMA FOOD & RESTAURANT DINING BILL' : 'TAX INVOICE - RESTAURANT & DINING';
      billTypeBadge = 'FOOD & DINING BILL ONLY';
      displayBalance = foodBalance;
    } else if (mode === 'extra') {
      billTypeTitle = isPreSettlement ? 'PROFORMA TAX INVOICE - HOTEL EXTRA SERVICES' : 'TAX INVOICE - HOTEL EXTRA SERVICES';
      billTypeBadge = 'EXTRA SERVICES BILL ONLY';
      displayBalance = extraBalance;
    } else {
      billTypeTitle = isPreSettlement ? 'PROFORMA TAX INVOICE & PRE-SETTLEMENT BILL' : 'TAX INVOICE & SETTLEMENT RECEIPT';
      billTypeBadge = 'COMBINED BILL';
      displayBalance = balance;
    }

    // 1. Build room rows
    let roomRowsHtml = '';
    (f.rooms || []).forEach(r => {
      const occupantNames = (r.occupants || []).map(o => o.name).join(', ');
      const nights = Number(f.total_nights || 1);
      const roomRate = Number(r.rate || 0);
      const roomTotal = roomRate * nights;
      roomRowsHtml += `
        <tr>
          <td class="p-2 border border-slate-200 font-bold">${escapeHtml(r.room_number)} (Floor ${escapeHtml(r.floor)})</td>
          <td class="p-2 border border-slate-200">${escapeHtml(r.category)} &bull; ${escapeHtml(r.bedding)}</td>
          <td class="p-2 border border-slate-200">${escapeHtml(occupantNames || pg.name || 'Primary Guest')}</td>
          <td class="p-2 border border-slate-200 text-right font-mono">${formatINR(roomRate)} &times; ${nights}N</td>
          <td class="p-2 border border-slate-200 text-right font-mono font-bold">${formatINR(roomTotal)}</td>
        </tr>
      `;
    });

    let roomTableHtml = `
      <div class="section-title">1. Room Stay Charges</div>
      <table class="data-table mb-3">
        <thead>
          <tr>
            <th>Room / Floor</th>
            <th>Category &amp; Bedding</th>
            <th>Occupants</th>
            <th class="text-right">Tariff &times; Nights</th>
            <th class="text-right">Room Total</th>
          </tr>
        </thead>
        <tbody class="bill-table">${roomRowsHtml}</tbody>
      </table>
    `;

    // 2. Build Extra Services & Food Orders rows
    let serviceRowsHtml = '';
    let serviceTableHtml = '';
    const targetOrders = mode === 'extra' ? extraOrders : (mode === 'food' ? foodOrders : allOrders);
    let calculatedFoodSubtotal = 0;

    if (targetOrders.length > 0) {
      targetOrders.forEach(ro => {
        const roTotal = Number(ro.total_amount || 0);
        const roDisc = Number(ro.discount_amount || 0);
        calculatedFoodSubtotal += roTotal;
        const itemsList = (ro.items || []).map(i => `${i.quantity}x ${escapeHtml(i.item_name)} (${formatINR(i.unit_price)})`).join(', ');
        const dest = ro.table_number ? `Table: ${escapeHtml(ro.table_number)}` : (ro.room_number ? `Room ${escapeHtml(ro.room_number)}` : (ro.served_by || 'Extra Services Desk'));
        const discBadge = roDisc > 0 ? `<div style="font-size: 9.5px; color: #047857; font-weight: bold; margin-top: 2px;"><i class="fa-solid fa-tag"></i> Corporate Food Discount: -${formatINR(roDisc)} (${ro.discount_type === 'percentage' ? ro.discount_percentage + '%' : 'Flat'})</div>` : '';
        serviceRowsHtml += `
          <tr>
            <td class="p-1.5 px-2 border border-slate-200 font-mono font-bold text-slate-800">${escapeHtml(ro.order_number)}</td>
            <td class="p-1.5 px-2 border border-slate-200 text-slate-600">${escapeHtml(ro.date || '-')}</td>
            <td class="p-1.5 px-2 border border-slate-200 font-semibold text-slate-700">${dest}</td>
            <td class="p-1.5 px-2 border border-slate-200 text-slate-800">${itemsList || 'Service Provision'}${discBadge}</td>
            <td class="p-1.5 px-2 border border-slate-200 text-right font-mono font-bold">${formatINR(roTotal)}</td>
          </tr>
        `;
      });

      const secTitle = mode === 'extra'
        ? '1. Hotel Extra Services &amp; Amenities'
        : (mode === 'food' ? '1. Restaurant POS &amp; In-Room Dining Orders' : '2. In-Room Dining, Restaurant POS &amp; Extra Services');

      serviceTableHtml = `
        <div class="section-title">${secTitle} (${targetOrders.length} Order(s))</div>
        <table class="data-table mb-3">
          <thead>
            <tr>
              <th style="width: 110px;">Order #</th>
              <th style="width: 130px;">Date &amp; Time</th>
              <th style="width: 120px;">${mode === 'extra' ? 'Service Desk / Room' : 'Destination'}</th>
              <th>Ordered Items &amp; Rate</th>
              <th style="width: 110px;" class="text-right">Amount</th>
            </tr>
          </thead>
          <tbody>${serviceRowsHtml}</tbody>
        </table>
      `;
    } else if (mode === 'extra') {
      serviceTableHtml = `
        <div class="section-title">1. Hotel Extra Services &amp; Amenities</div>
        <div style="padding: 15px; border: 1px dashed #cbd5e1; border-radius: 6px; text-align: center; color: #64748b; margin-bottom: 12px;">
          No extra hotel services (laundry, spa, amenities) recorded for this reservation.
        </div>
      `;
    } else if (mode === 'food') {
      serviceTableHtml = `
        <div class="section-title">1. Restaurant POS &amp; In-Room Dining Orders</div>
        <div style="padding: 15px; border: 1px dashed #cbd5e1; border-radius: 6px; text-align: center; color: #64748b; margin-bottom: 12px;">
          No restaurant POS or food orders registered for this reservation.
        </div>
      `;
    }

    // 3. Company Food Advance Allowance Box (if applicable)
    let foodAdvBoxHtml = '';
    const fa = f.food_advance;
    const faCgst = (fa && fa.has_food_advance) ? Number(fa.excess_cgst !== undefined ? fa.excess_cgst : (fa.excess_gst ? Math.round((fa.excess_gst / 2) * 100) / 100 : 0)) : 0;
    const faSgst = (fa && fa.has_food_advance) ? Number(fa.excess_sgst !== undefined ? fa.excess_sgst : (fa.excess_gst ? Math.round((fa.excess_gst - faCgst) * 100) / 100 : 0)) : 0;
    const foodOrdersTax = foodOrders.reduce((sum, ro) => sum + Number(ro.tax_amount || 0), 0);
    const foodOrdersCgst = Math.round((foodOrdersTax / 2) * 100) / 100;
    const foodOrdersSgst = Math.round((foodOrdersTax - foodOrdersCgst) * 100) / 100;
    const foodOrdersTaxableSubtotal = foodOrders.reduce((sum, ro) => sum + Number(ro.subtotal || (Number(ro.total_amount || 0) - Number(ro.tax_amount || 0))), 0);
    let foodHalfRate = 2.5;
    if (foodOrders.length > 0) {
      const firstTaxPct = Number(foodOrders[0].tax_percentage || 0);
      if (firstTaxPct > 0) {
        foodHalfRate = Math.round((firstTaxPct / 2) * 100) / 100;
      } else if (foodOrdersTaxableSubtotal > 0 && foodOrdersTax > 0) {
        foodHalfRate = Math.round(((foodOrdersTax / foodOrdersTaxableSubtotal) * 100 / 2) * 100) / 100;
      }
    }
    const foodHalfRateStr = (foodHalfRate % 1 === 0 ? foodHalfRate.toString() : foodHalfRate.toFixed(1));

    if (fa && fa.has_food_advance && mode !== 'room' && mode !== 'extra') {
      foodAdvBoxHtml = `
        <div class="food-adv-card">
          <div class="food-adv-header">
            <strong><i class="fa-solid fa-utensils"></i> Company Pre-Allocated Food Advance Allowance</strong>
            <span class="font-mono font-bold">${formatINR(fa.advance_amount)}</span>
          </div>
          <div class="food-adv-body">
            <div>Total Food Consumed: <strong>${formatINR(fa.total_food_subtotal)}</strong></div>
            <div>Covered by Food Advance: <strong class="text-emerald-700 font-mono">- ${formatINR(fa.used_amount)}</strong></div>
            ${fa.unused_advance > 0 ? `<div class="food-adv-note credit">✓ Unused Food Advance Credit of <strong>${formatINR(fa.unused_advance)}</strong> will be deducted from remaining settlement bill.</div>` : ''}
            ${fa.excess_total > 0 ? `<div class="food-adv-note excess">! Excess Food of ${formatINR(fa.excess_food)} + CGST 2.5% (${formatINR(faCgst)}) &amp; SGST 2.5% (${formatINR(faSgst)}) = <strong>+ ${formatINR(fa.excess_total)}</strong> added to Room Folio.</div>` : ''}
          </div>
        </div>
      `;
    }

    // 4. Financial Calculations
    const grossRoom      = Number(f.room_total_amount !== undefined ? f.room_total_amount : (f.total_amount || 0));
    const serviceChrg    = Number(f.total_room_service_charges || 0);
    const rawServiceChrg = Number(f.raw_room_service_charges || calculatedFoodSubtotal || serviceChrg);
    const discAmt        = Number(f.discount_amount || 0);
    const discPct        = Number(f.discount_percentage || 0);
    const gstAmt         = Number(f.gst_amount || 0);
    const gstPct         = Number(f.gst_percentage || 0);
    const roomPayable    = Number(f.room_payable_amount !== undefined ? f.room_payable_amount : (f.payable_amount || 0));
    const advancePaid    = Number(f.advance_amount || 0);
    const settlePaid     = Number(f.settlement_paid || 0);
    const totalPaid      = Number(f.total_paid || 0);
    const netPayable     = Number(f.effective_payable !== undefined ? f.effective_payable : (roomPayable + serviceChrg));

    // 5. Settlements History (if any)
    let settlementsHtml = '';
    if (f.settlements_history && f.settlements_history.length > 0 && mode !== 'food' && mode !== 'extra') {
      let sRows = '';
      f.settlements_history.forEach(s => {
        sRows += `
          <tr>
            <td class="p-1 px-2 border border-slate-200 font-mono font-bold">${escapeHtml(s.settlement_number || s.id)}</td>
            <td class="p-1 px-2 border border-slate-200">${escapeHtml(s.date || '')} ${escapeHtml(s.time || '')}</td>
            <td class="p-1 px-2 border border-slate-200">${escapeHtml(s.payment_mode || 'Cash')}</td>
            <td class="p-1 px-2 border border-slate-200 font-mono">${escapeHtml(s.txn_id || '-')}</td>
            <td class="p-1 px-2 border border-slate-200 text-right font-mono font-bold">${formatINR(s.amount || s.paid_amount)}</td>
          </tr>
        `;
      });
      settlementsHtml = `
        <div class="section-title">Settlement &amp; Partial Payment History</div>
        <table class="data-table mb-3">
          <thead>
            <tr>
              <th style="width: 120px;">Settlement #</th>
              <th style="width: 140px;">Date &amp; Time</th>
              <th style="width: 120px;">Payment Mode</th>
              <th>Txn Reference</th>
              <th style="width: 120px;" class="text-right">Amount Paid</th>
            </tr>
          </thead>
          <tbody>${sRows}</tbody>
        </table>
      `;
    }

    // 6. Mode-specific summary box
    let summaryBoxHtml = '';
    if (mode === 'room') {
      // ROOM ONLY SUMMARY
      const roomSettledPortion = Math.min(Math.max(0, roomPayable - advancePaid), settlePaid);
      summaryBoxHtml = `
        <div class="summary-wrap">
          <div class="summary-box">
            <table>
              <tr class="s-head"><td colspan="2">Room Stay Financial Summary</td></tr>
              <tr>
                <td>Gross Room Tariff (${f.total_nights || 1} Night(s))</td>
                <td class="text-right font-mono">${formatINR(grossRoom)}</td>
              </tr>
              ${discAmt > 0 ? `
              <tr style="color: #059669;">
                <td>Less: Room Discount (${discPct}%)</td>
                <td class="text-right font-mono">- ${formatINR(discAmt)}</td>
              </tr>` : ''}
              ${gstAmt > 0 ? `
              <tr style="color: #4338ca;">
                <td>Room GST (${gstPct}%)</td>
                <td class="text-right font-mono">+ ${formatINR(gstAmt)}</td>
              </tr>` : ''}
              <tr class="s-total">
                <td>Net Room Tariff Payable</td>
                <td class="text-right font-mono font-bold">${formatINR(roomPayable)}</td>
              </tr>
              <tr class="s-paid">
                <td>Less: Advance Deposit Paid (Check-in)</td>
                <td class="text-right font-mono">- ${formatINR(advancePaid)}</td>
              </tr>
              ${roomSettledPortion > 0 ? `
              <tr class="s-paid">
                <td>Less: Room Settlements Applied</td>
                <td class="text-right font-mono">- ${formatINR(roomSettledPortion)}</td>
              </tr>` : ''}
              <tr class="s-bal">
                <td>Net Room Balance Due</td>
                <td class="text-right font-mono font-black">${formatINR(roomBalance)}</td>
              </tr>
            </table>
          </div>
        </div>
      `;
    } else if (mode === 'extra') {
      // EXTRA SERVICES ONLY SUMMARY
      const extraSubtotal = extraOrders.reduce((sum, ro) => sum + Number(ro.subtotal || ro.total_amount || 0), 0);
      const extraTax = extraOrders.reduce((sum, ro) => sum + Number(ro.tax_amount || 0), 0);
      const extraCgst = Math.round((extraTax / 2) * 100) / 100;
      const extraSgst = Math.round((extraTax - extraCgst) * 100) / 100;
      let extraHalfRate = 2.5;
      if (extraOrders.length > 0) {
        const firstTaxPct = Number(extraOrders[0].tax_percentage || 0);
        if (firstTaxPct > 0) {
          extraHalfRate = Math.round((firstTaxPct / 2) * 100) / 100;
        } else if (extraSubtotal > 0 && extraTax > 0) {
          extraHalfRate = Math.round(((extraTax / extraSubtotal) * 100 / 2) * 100) / 100;
        }
      }
      const extraHalfRateStr = (extraHalfRate % 1 === 0 ? extraHalfRate.toString() : extraHalfRate.toFixed(1));
      summaryBoxHtml = `
        <div class="summary-wrap">
          <div class="summary-box">
            <table>
              <tr class="s-head"><td colspan="2">Hotel Extra Services Financial Summary</td></tr>
              <tr>
                <td>Total Extra Services Subtotal (${extraOrders.length} Service(s))</td>
                <td class="text-right font-mono">${formatINR(extraSubtotal)}</td>
              </tr>
              ${extraTax > 0 ? `
              <tr style="color: #4338ca;">
                <td>CGST (${extraHalfRateStr}%)</td>
                <td class="text-right font-mono">+ ${formatINR(extraCgst)}</td>
              </tr>
              <tr style="color: #4338ca;">
                <td>SGST (${extraHalfRateStr}%)</td>
                <td class="text-right font-mono">+ ${formatINR(extraSgst)}</td>
              </tr>` : ''}
              <tr class="s-total">
                <td>Net Extra Services Payable</td>
                <td class="text-right font-mono font-bold">${formatINR(extraBalance)}</td>
              </tr>
              <tr class="s-bal">
                <td>Net Extra Services Balance Due</td>
                <td class="text-right font-mono font-black">${formatINR(extraBalance)}</td>
              </tr>
            </table>
          </div>
        </div>
      `;
    } else if (mode === 'food') {
      // FOOD ONLY SUMMARY
      const faUsed = (f.food_advance && f.food_advance.has_food_advance) ? Number(f.food_advance.used_amount || 0) : 0;
      const netFoodDue = foodBalance;
      const foodSubtotal = foodOrders.reduce((sum, ro) => sum + Number(ro.subtotal || ro.total_amount || 0), 0);
      const cfd = f.corporate_food_discount || {};
      const foodDiscount = Number(cfd.amount !== undefined ? cfd.amount : (f.total_food_discount || 0));
      summaryBoxHtml = `
        <div class="summary-wrap">
          <div class="summary-box">
            <table>
              <tr class="s-head"><td colspan="2">Food &amp; Dining Financial Summary</td></tr>
              <tr>
                <td>Total Food / Dining Subtotal (${foodOrders.length} Order(s))</td>
                <td class="text-right font-mono">${formatINR(foodSubtotal || rawServiceChrg)}</td>
              </tr>
              ${foodDiscount > 0 ? `
              <tr style="color: #047857; font-weight: bold;">
                <td>Less: Corporate Food Discount (${escapeHtml(cfd.label || '')})</td>
                <td class="text-right font-mono">- ${formatINR(foodDiscount)}</td>
              </tr>` : ''}
              ${faUsed > 0 ? `
              <tr style="color: #047857; font-weight: bold;">
                <td>Less: Company Food Advance Covered</td>
                <td class="text-right font-mono">- ${formatINR(faUsed)}</td>
              </tr>` : ''}
              ${(fa && fa.has_food_advance && fa.excess_food > 0) ? `
              <tr style="color: #4338ca;">
                <td>CGST (2.5% on Excess Food)</td>
                <td class="text-right font-mono">+ ${formatINR(faCgst)}</td>
              </tr>
              <tr style="color: #4338ca;">
                <td>SGST (2.5% on Excess Food)</td>
                <td class="text-right font-mono">+ ${formatINR(faSgst)}</td>
              </tr>` : (foodOrdersTax > 0 ? `
              <tr style="color: #4338ca;">
                <td>Food CGST (${foodHalfRateStr}%)</td>
                <td class="text-right font-mono">+ ${formatINR(foodOrdersCgst)}</td>
              </tr>
              <tr style="color: #4338ca;">
                <td>Food SGST (${foodHalfRateStr}%)</td>
                <td class="text-right font-mono">+ ${formatINR(foodOrdersSgst)}</td>
              </tr>` : '')}
              <tr class="s-total">
                <td>Net Food Charges Payable</td>
                <td class="text-right font-mono font-bold">${formatINR(netFoodDue)}</td>
              </tr>
              <tr class="s-bal">
                <td>Net Food Balance Due</td>
                <td class="text-right font-mono font-black">${formatINR(foodBalance)}</td>
              </tr>
            </table>
          </div>
        </div>
      `;
    } else {
      // COMBINED SUMMARY
      const cfd = f.corporate_food_discount || {};
      const allFoodDiscount = Number(cfd.amount !== undefined ? cfd.amount : (f.total_food_discount || 0));
      summaryBoxHtml = `
        <div class="summary-wrap">
          <div class="summary-box">
            <table>
              <tr class="s-head"><td colspan="2">Financial Summary Breakdown</td></tr>
              <tr>
                <td>Gross Room Tariff</td>
                <td class="text-right font-mono">${formatINR(grossRoom)}</td>
              </tr>
              ${serviceChrg > 0 ? `
              <tr>
                <td>In-Room Dining &amp; Restaurant Services</td>
                <td class="text-right font-mono">+ ${formatINR(rawServiceChrg)}</td>
              </tr>` : ''}
              ${allFoodDiscount > 0 ? `
              <tr style="color: #047857; font-weight: bold;">
                <td>Less: Corporate Food Discount (${escapeHtml(cfd.label || '')})</td>
                <td class="text-right font-mono">- ${formatINR(allFoodDiscount)}</td>
              </tr>` : ''}
              ${f.food_advance && f.food_advance.has_food_advance && f.food_advance.used_amount > 0 ? `
              <tr style="color: #047857; font-weight: bold;">
                <td>Less: Company Food Advance Covered</td>
                <td class="text-right font-mono">- ${formatINR(f.food_advance.used_amount)}</td>
              </tr>` : ''}
              ${f.food_advance && f.food_advance.has_food_advance && f.food_advance.unused_advance > 0 ? `
              <tr style="color: #047857; font-weight: bold;">
                <td>Less: Unused Food Credit Adjustment</td>
                <td class="text-right font-mono">- ${formatINR(f.food_advance.unused_advance)}</td>
              </tr>` : ''}
              ${discAmt > 0 ? `
              <tr style="color: #059669;">
                <td>Less: Special Discount (${discPct}%)</td>
                <td class="text-right font-mono">- ${formatINR(discAmt)}</td>
              </tr>` : ''}
              ${gstAmt > 0 ? `
              <tr style="color: #4338ca;">
                <td>Taxes (Room GST ${gstPct}%)</td>
                <td class="text-right font-mono">+ ${formatINR(gstAmt)}</td>
              </tr>` : ''}
              <tr class="s-total">
                <td>Net Payable Amount</td>
                <td class="text-right font-mono font-bold">${formatINR(netPayable)}</td>
              </tr>
              <tr class="s-paid">
                <td>Less: Advance Deposit Paid (Check-in)</td>
                <td class="text-right font-mono">- ${formatINR(advancePaid)}</td>
              </tr>
              ${settlePaid > 0 ? `
              <tr class="s-paid">
                <td>Less: Previous Settlements Paid</td>
                <td class="text-right font-mono">- ${formatINR(settlePaid)}</td>
              </tr>` : ''}
              <tr class="s-paid">
                <td>Total Amount Paid So Far</td>
                <td class="text-right font-mono font-bold">${formatINR(totalPaid)}</td>
              </tr>
              <tr class="s-bal">
                <td>Net Balance Due (To Pay)</td>
                <td class="text-right font-mono font-black">${formatINR(balance)}</td>
              </tr>
            </table>
          </div>
        </div>
      `;
    }

    // Compose section bodies based on mode
    let mainTablesHtml = '';
    if (mode === 'room') {
      mainTablesHtml = roomTableHtml + settlementsHtml + summaryBoxHtml;
    } else if (mode === 'food') {
      mainTablesHtml = serviceTableHtml + foodAdvBoxHtml + summaryBoxHtml;
    } else if (mode === 'extra') {
      mainTablesHtml = serviceTableHtml + summaryBoxHtml;
    } else {
      mainTablesHtml = roomTableHtml + serviceTableHtml + foodAdvBoxHtml + settlementsHtml + summaryBoxHtml;
    }

    // Build full invoice body HTML for print iframe
    const invoiceBodyContent = `
<div class="inv-wrap">

  <!-- Header -->
  <div class="inv-header">
    <div>
      <div class="hotel-name">HOTEL SAGAR SONNET</div>
      <div class="hotel-sub">Luxury Sea Beach Resort &amp; Suites &bull; Sea Breeze Dining</div>
      <div class="hotel-contact">Phone: +91 98765 43210 &bull; Email: reservations@hotelsagarsonnet.com &bull; GSTIN: 19AAGCS7712K1Z9</div>
    </div>
    <div style="text-align: right;">
      <div class="inv-title">${billTypeTitle}</div>
      <div class="inv-ref"><span class="status-chip mode-chip">${billTypeBadge}</span></div>
      <div class="inv-ref">Folio #: <strong>${escapeHtml(f.folio_number || 'FOL-' + f.id)}</strong></div>
      <div class="inv-ref">Booking Ref: <strong>${escapeHtml(f.reserve_id || ('RES-' + f.id))}</strong></div>
      <div class="inv-ref">Generated: <strong>${new Date().toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })}</strong></div>
      <div class="inv-ref" style="margin-top: 4px;">
        Status: <span class="status-chip ${displayBalance > 0.01 ? 'unsettled' : 'settled'}">
          ${displayBalance > 0.01 ? 'BALANCE DUE: ' + formatINR(displayBalance) : 'SETTLED (NIL DUE)'}
        </span>
      </div>
    </div>
  </div>

  <!-- Guest Details & Stay Information Grid -->
  <div class="info-grid">
    <div class="info-block">
      <span class="info-label">Guest Information</span>
      <div class="info-content">
        <strong>${escapeHtml(pg.name || 'In-House Guest')}</strong><br>
        ${(f.company?.name || pg.company) ? `Company: <strong>${escapeHtml(f.company?.name || pg.company)}</strong>${f.company?.gstin ? ` &bull; GSTIN: <strong>${escapeHtml(f.company.gstin)}</strong>` : ''} (${escapeHtml(f.registration_type || pg.registration_type || 'Corporate')})<br>` : ''}
        Phone: ${escapeHtml(pg.mobile || 'N/A')}<br>
        Email: ${escapeHtml(pg.email || 'N/A')}<br>
        Address: ${escapeHtml(pg.address || 'N/A')}<br>
        ID Proof: ${escapeHtml(pg.id_card_type || 'ID Card')} &ndash; ${escapeHtml(pg.id_card_number || 'On File')}
      </div>
    </div>
    <div class="info-block right">
      <span class="info-label">Stay Details</span>
      <div class="info-content">
        Check-In: <strong>${escapeHtml(f.checkin_date_fmt || '')} ${escapeHtml(f.checkin_time_fmt || '')}</strong><br>
        Check-Out: <strong>${escapeHtml(f.checkout_date_fmt || '')} ${escapeHtml(f.checkout_time_fmt || '')}</strong><br>
        Duration: <strong>${escapeHtml(String(f.total_nights || 1))} Night(s)</strong><br>
        Meal Plan: <strong>${escapeHtml(f.plan_name || 'Room Only (EP)')}</strong><br>
        Total Occupants: <strong>${escapeHtml(String(f.total_guests_count || 1))} Guest(s)</strong><br>
        Booking Mode: <strong>${escapeHtml(f.reservation_mode || 'Front Desk')}</strong>
      </div>
    </div>
  </div>

  <!-- Tables & Summary -->
  ${mainTablesHtml}

  <!-- Pre-settlement Notice & Signature -->
  <div class="footer-notice">
    ${displayBalance > 0.01 ? '<strong>PROFORMA NOTICE:</strong> This is a computer-generated pre-settlement statement provided for guest review prior to final cashier payment and checkout.' : '<strong>TAX INVOICE:</strong> Thank you for staying with Hotel Sagar Sonnet. We hope you had a pleasant stay!'}
  </div>

  <div class="footer">
    <div>Guest Signature: ________________________</div>
    <div>Authorized Front Desk / Cashier: ________________________</div>
  </div>

</div>`;

    const printStyles = `
      * { box-sizing: border-box; margin: 0; padding: 0; }
      @page { size: A4 portrait; margin: 10mm 12mm; }
      body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; color: #0f172a; background: #fff; padding: 0; font-size: 11px; line-height: 1.4; }
      .inv-wrap { width: 100%; max-width: 800px; margin: 0 auto; }
      .inv-header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2.5px solid #4f46e5; padding-bottom: 10px; margin-bottom: 12px; }
      .hotel-name { font-size: 20px; font-weight: 900; color: #1e1b4b; text-transform: uppercase; letter-spacing: 0.5px; }
      .hotel-sub { font-size: 10.5px; font-weight: 600; color: #475569; margin-top: 2px; }
      .hotel-contact { font-size: 9.5px; color: #64748b; margin-top: 2px; }
      .inv-title { font-size: 13px; font-weight: 900; color: #4f46e5; text-transform: uppercase; }
      .inv-ref { font-size: 10.5px; font-family: monospace; color: #334155; margin-top: 2px; }
      .status-chip { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 9.5px; font-weight: 800; text-transform: uppercase; }
      .status-chip.mode-chip { background: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe; margin-bottom: 3px; }
      .status-chip.unsettled { background: #ffe4e6; color: #be123c; border: 1px solid #fecdd3; }
      .status-chip.settled { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
      .info-grid { display: flex; justify-content: space-between; margin-bottom: 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 14px; }
      .info-block { flex: 1; font-size: 10.5px; line-height: 1.6; }
      .info-block.right { text-align: right; }
      .info-label { font-weight: 800; color: #4f46e5; font-size: 10.5px; display: block; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px; }
      .section-title { font-weight: 800; font-size: 11px; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; border-left: 3.5px solid #4f46e5; padding-left: 6px; margin: 12px 0 6px; }
      .data-table { width: 100%; border-collapse: collapse; font-size: 10.5px; margin-bottom: 10px; page-break-inside: avoid; }
      .data-table thead tr { background: #f1f5f9; }
      .data-table th { padding: 6px 8px; border: 1px solid #cbd5e1; text-align: left; font-size: 10px; font-weight: 800; color: #334155; text-transform: uppercase; }
      .data-table td { padding: 5px 8px; border: 1px solid #e2e8f0; }
      .text-right { text-align: right; }
      .font-mono { font-family: monospace, Courier, monospace; }
      .food-adv-card { background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 8px; padding: 8px 12px; margin-bottom: 10px; font-size: 10.5px; page-break-inside: avoid; }
      .food-adv-header { display: flex; justify-content: space-between; font-size: 11px; color: #065f46; border-bottom: 1px dashed #6ee7b7; padding-bottom: 4px; margin-bottom: 6px; }
      .food-adv-body { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; color: #047857; }
      .food-adv-note { grid-column: span 2; font-weight: bold; margin-top: 3px; font-size: 10px; }
      .food-adv-note.credit { color: #065f46; }
      .food-adv-note.excess { color: #9a3412; }
      .summary-wrap { display: flex; justify-content: flex-end; margin: 8px 0 14px; page-break-inside: avoid; }
      .summary-box { width: 360px; font-size: 11px; border: 1px solid #cbd5e1; border-radius: 6px; overflow: hidden; }
      .summary-box table { width: 100%; border-collapse: collapse; margin: 0; }
      .summary-box td { border: 1px solid #e2e8f0; padding: 5px 10px; }
      .s-head td { background: #f1f5f9; font-weight: 800; font-size: 10.5px; color: #334155; text-transform: uppercase; }
      .s-total td { background: #f8fafc; font-weight: 800; font-size: 11.5px; color: #0f172a; border-top: 2px solid #cbd5e1; border-bottom: 2px solid #cbd5e1; }
      .s-paid td { color: #059669; }
      .s-bal td { font-weight: 900; font-size: 13px; background: ${displayBalance > 0.01 ? '#fff1f2' : '#f0fdf4'}; color: ${displayBalance > 0.01 ? '#be123c' : '#15803d'}; }
      .footer-notice { font-size: 9.5px; color: #64748b; background: #f8fafc; border: 1px dashed #cbd5e1; padding: 6px 10px; border-radius: 6px; margin-top: 8px; line-height: 1.4; }
      .footer { border-top: 1px dashed #94a3b8; padding-top: 14px; display: flex; justify-content: space-between; align-items: center; font-size: 10px; color: #475569; margin-top: 18px; }
      @media print {
        body { padding: 0; }
        .no-print { display: none !important; }
      }
    `;

    // Use a hidden iframe to print directly without opening a new window
    let iframe = document.getElementById('folio-print-frame');
    if (iframe) iframe.remove();

    iframe = document.createElement('iframe');
    iframe.id = 'folio-print-frame';
    iframe.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:1px;height:1px;border:none;opacity:0;';
    document.body.appendChild(iframe);

    const doc = iframe.contentWindow.document;
    doc.open();
    // Split tag strings to avoid regex/server HTML interceptor matches
    doc.write('<!DOCTYPE html><html><' + 'head><title>' + escapeHtml(billTypeTitle) + ' - ' + escapeHtml(f.folio_number) + '</title><style>' + printStyles + '</style></' + 'head><' + 'body>' + invoiceBodyContent + '</' + 'body></html>');
    doc.close();

    setTimeout(function() {
      try {
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
      } catch (err) {
        console.error('Print iframe error:', err);
      }
      setTimeout(function() {
        if (iframe && iframe.parentNode) iframe.parentNode.removeChild(iframe);
      }, 2500);
    }, 150);
  }

  /**
   * Action: Prompt Print Bill Modal
   * Displays 3 options (Combined Bill, Room Bill Only, Food Bill Only)
   */
  async function promptPrintBillModal(bookingId, onDone) {
    Swal.fire({
      title: 'Preparing Bill...',
      text: 'Fetching folio ledger details.',
      allowOutsideClick: false,
      didOpen: () => { Swal.showLoading(); }
    });

    try {
      const res = await fetch(`{{ url('front-office/folio') }}/${bookingId}/details`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      Swal.close();

      if (!data.success || !data.folio) {
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: data.error || 'Failed to load folio details.',
          confirmButtonColor: '#4f46e5'
        });
        return;
      }

      activeFolioData = data.folio;
      const f = data.folio;
      const isExtraOrder = o => Boolean(o.is_extra_service || o.order_type === 'extra_service' || (o.items && o.items.some(it => it.hotel_service_id)) || (o.served_by && o.served_by !== 'POS Cashier' && !o.table_number));
      const allOrders = f.room_service_orders || [];
      const foodOrders = allOrders.filter(o => !isExtraOrder(o));
      const extraOrders = allOrders.filter(isExtraOrder);

      const foodCount = foodOrders.length;
      const extraCount = extraOrders.length;

      const roomTotal = Number(f.room_payable_amount || f.payable_amount || f.total_amount || 0);
      const foodTotal = Number(f.total_food_amount !== undefined ? f.total_food_amount : (f.effective_food_charges !== undefined ? f.effective_food_charges : foodOrders.reduce((sum, o) => sum + Number(o.total_amount || 0), 0)));
      const extraTotal = Number(f.total_extra_services_amount !== undefined ? f.total_extra_services_amount : extraOrders.reduce((sum, o) => sum + Number(o.total_amount || 0), 0));
      const combinedTotal = Number(f.effective_payable !== undefined ? f.effective_payable : (f.grand_total_bill ?? (roomTotal + foodTotal + extraTotal)));
      const isSettled = Number(f.balance || 0) <= 0.01 || ['settlement done', 'settled', 'checked out'].includes((f.status || '').toLowerCase());

      window.attachFoodToRoomTariffFlag = Boolean(f.food_bill_attach_flag);
      const attachFlagInit = Boolean(f.food_bill_attach_flag);
      const initRoomDispTotal = attachFlagInit ? (roomTotal + foodTotal) : roomTotal;

      Swal.fire({
        title: 'Choose Bill Format to Print',
        html: `
          <div class="text-left text-xs text-slate-600 mb-4">
            Guest: <strong>${escapeHtml(f.primary_guest?.name || 'Guest')}</strong> &bull; Booking: <strong>#${escapeHtml(f.reserve_id)}</strong>
            <div class="mt-1 text-slate-500">Choose which bill format you would like to generate &amp; print:</div>
          </div>

          <div class="flex flex-col gap-2.5 text-left">
            <button type="button" id="swal-btn-print-combined" class="p-3 rounded-xl border border-indigo-200 bg-indigo-50/70 hover:bg-indigo-100 flex items-center justify-between cursor-pointer transition text-indigo-950">
              <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center font-bold text-xs shadow-xs"><i class="fa-solid fa-receipt"></i></div>
                <div>
                  <div class="font-extrabold text-xs">Combined Bill (All-in-One)</div>
                  <div id="swal-combined-bill-desc" class="text-[10.5px] text-indigo-700">${attachFlagInit ? 'Food merged into Room Tariff • KOTs hidden' : 'Consolidated Room + Food &amp; Dining + Extra Services in single bill'}</div>
                </div>
              </div>
              <div class="text-right">
                <div class="font-mono font-extrabold text-xs text-indigo-800">${formatINR(combinedTotal)}</div>
                ${isSettled ? '<div class="text-[9.5px] font-bold text-emerald-600">Settled (₹ 0 Due)</div>' : '<div class="text-[9.5px] font-bold text-rose-500">Due: ' + formatINR(f.balance) + '</div>'}
              </div>
            </button>

            <button type="button" id="swal-btn-print-room" class="p-3 rounded-xl border border-sky-200 bg-sky-50/70 hover:bg-sky-100 flex items-center justify-between cursor-pointer transition text-sky-950">
              <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg text-white flex items-center justify-center font-bold text-xs shadow-xs" style="background-color: #0284c7 !important;"><i class="fa-solid fa-bed"></i></div>
                <div>
                  <div class="font-extrabold text-xs">Room Bill Only</div>
                  <div id="swal-room-bill-desc" class="text-[10.5px] text-sky-700">${attachFlagInit ? 'Room Stay Tariff + Merged Food Bill (KOTs hidden)' : 'Room Stay Tariff, GST, Advance &amp; Room charges'}</div>
                </div>
              </div>
              <div class="text-right">
                <div id="swal-room-bill-amt" class="font-mono font-extrabold text-xs text-sky-800">${formatINR(initRoomDispTotal)}</div>
                ${isSettled ? '<div class="text-[9.5px] font-bold text-emerald-600">Settled (₹ 0 Due)</div>' : '<div class="text-[9.5px] font-semibold text-slate-500">Gross Tariff &amp; Tax</div>'}
              </div>
            </button>

            <button type="button" id="swal-btn-print-food" class="p-3 rounded-xl border border-amber-200 bg-amber-50/70 hover:bg-amber-100 flex items-center justify-between cursor-pointer transition text-amber-950">
              <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-amber-600 text-white flex items-center justify-center font-bold text-xs shadow-xs"><i class="fa-solid fa-utensils"></i></div>
                <div>
                  <div class="font-extrabold text-xs">Food Bill Only (${foodCount} Orders)</div>
                  <div class="text-[10.5px] text-amber-700">Restaurant POS &amp; In-Room Dining items and food total</div>
                </div>
              </div>
              <div class="text-right">
                <div class="font-mono font-extrabold text-xs text-amber-800">${formatINR(foodTotal)}</div>
                ${foodTotal <= 0.01 ? '<div class="text-[9.5px] text-slate-400">0 Items</div>' : (isSettled ? '<div class="text-[9.5px] font-bold text-emerald-600">Settled</div>' : '<div class="text-[9.5px] font-semibold text-slate-500">' + foodCount + ' Order(s)</div>')}
              </div>
            </button>

            <button type="button" id="swal-btn-print-extra" class="p-3 rounded-xl border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-100 flex items-center justify-between cursor-pointer transition text-emerald-950">
              <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center font-bold text-xs shadow-xs"><i class="fa-solid fa-bell-concierge"></i></div>
                <div>
                  <div class="font-extrabold text-xs">Extra Services Bill Only (${extraCount} Services)</div>
                  <div class="text-[10.5px] text-emerald-700">Laundry, Spa, Paid Amenities &amp; Services separate bill</div>
                </div>
              </div>
              <div class="text-right">
                <div class="font-mono font-extrabold text-xs text-emerald-800">${formatINR(extraTotal)}</div>
                ${extraTotal <= 0.01 ? '<div class="text-[9.5px] text-slate-400">0 Services</div>' : (isSettled ? '<div class="text-[9.5px] font-bold text-emerald-600">Settled</div>' : '<div class="text-[9.5px] font-semibold text-slate-500">' + extraCount + ' Service(s)</div>')}
              </div>
            </button>
          </div>
          <div id="swal-print-status" class="mt-3.5 p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold text-center hidden"></div>
        `,
        showConfirmButton: false,
        showCancelButton: true,
        cancelButtonText: onDone ? '<i class="fa-solid fa-check"></i> Done &amp; Close' : 'Close',
        cancelButtonColor: '#4f46e5',
        didOpen: () => {
          const statusDiv = document.getElementById('swal-print-status');
          const actionsEl = Swal.getActions();
          if (actionsEl && !document.getElementById('swal-btn-attach-food-to-room')) {
            const attachBtn = document.createElement('button');
            attachBtn.type = 'button';
            attachBtn.id = 'swal-btn-attach-food-to-room';
            const syncAttachBtnUI = (on) => {
              attachBtn.style.cssText = on
                ? 'background:#059669;color:#fff;border:none;border-radius:6px;padding:9px 14px;font-size:12px;font-weight:700;cursor:pointer;margin-right:8px;display:inline-flex;align-items:center;gap:6px;'
                : 'background:#d97706;color:#fff;border:none;border-radius:6px;padding:9px 14px;font-size:12px;font-weight:700;cursor:pointer;margin-right:8px;display:inline-flex;align-items:center;gap:6px;';
              attachBtn.innerHTML = on
                ? '<i class="fa-solid fa-check-circle"></i> Food Attached to Room Tariff (Detach)'
                : '<i class="fa-solid fa-link"></i> Food Bill Attach to Room Tariff';
            };
            syncAttachBtnUI(Boolean(f.food_bill_attach_flag));

            attachBtn.addEventListener('click', () => {
              if (typeof window.openAttachFoodBillModal === 'function') {
                window.openAttachFoodBillModal(f, () => {
                  openPrintBillModal(bookingId, onDone);
                });
              }
            });

            actionsEl.insertBefore(attachBtn, actionsEl.firstChild);
          }

          const doPrint = (mode, label) => {
            const flagOn = Boolean(f.food_bill_attach_flag || window.attachFoodToRoomTariffFlag);
            printFolioInvoice(mode, f, {
              attachFoodToRoomTariff: flagOn,
              food_bill_atatch_service_charge: f.food_bill_atatch_service_charge || 0,
            });
            if (statusDiv) {
              statusDiv.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-600"></i> <strong>${label}</strong> print preview generated! You may print another format or click <strong>Done &amp; Close</strong> below.`;
              statusDiv.classList.remove('hidden');
            }
          };

          document.getElementById('swal-btn-print-combined')?.addEventListener('click', () => {
            doPrint('combined', 'Combined Bill');
          });
          document.getElementById('swal-btn-print-room')?.addEventListener('click', () => {
            doPrint('room', 'Room Bill');
          });
          document.getElementById('swal-btn-print-food')?.addEventListener('click', () => {
            doPrint('food', 'Food Bill');
          });
          document.getElementById('swal-btn-print-extra')?.addEventListener('click', () => {
            doPrint('extra', 'Extra Services Bill');
          });
        }
      }).then(() => {
        if (typeof onDone === 'function') {
          onDone();
        }
      });
    } catch (e) {
      Swal.close();
      console.error(e);
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: 'Failed to retrieve bill details.',
        confirmButtonColor: '#4f46e5'
      });
    }
  }

  // Helper to open and print folio A4 bill directly from table row
  async function openAndPrintFolioById(bookingId) {
    promptPrintBillModal(bookingId);
  }

  // Direct Black & White Document Print for All Checkouts & Staff
  function exportCheckoutExcel() {
    const url = new URL(window.location.href);
    url.searchParams.set('export', 'excel');
    window.location.href = url.toString();
  }

  async function printAllCheckoutsReport() {
    const btn = document.getElementById('btn-print-all-checkouts');
    if (btn) btn.disabled = true;

    try {
      const res = await fetch(`{{ route('frontoffice.checkout.print') }}?format=json`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      if (!data.success) {
        alert('Unable to load checkout list for printing.');
        return;
      }

      const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;' }[m]));
      const fmt = (n) => Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

      const rowsHtml = (data.rows || []).length > 0
        ? data.rows.map((r, idx) => `
            <tr>
              <td class="tc">${idx + 1}</td>
              <td>${esc(r.checkout_at)}</td>
              <td class="tc"><strong>${esc(r.room)}</strong>${r.category ? '<br><small>' + esc(r.category) + '</small>' : ''}</td>
              <td>${esc(r.booking_no)}</td>
              <td><strong>${esc(r.guest_name)}</strong><br><small>${esc(r.mobile)}</small></td>
              <td class="tc">${r.nights}</td>
              <td class="tr">${fmt(r.grand_total)}</td>
              <td class="tr">${fmt(r.paid_amount)}</td>
              <td class="tr">${fmt(r.balance_amount)}</td>
              <td class="tc">${esc(r.status)}</td>
              <td><strong>${esc(r.staff_name)}</strong></td>
            </tr>
          `).join('')
        : '<tr><td colspan="11" class="tc" style="padding:18px;">No checkout records found.</td></tr>';

      let iframe = document.getElementById('checkout-print-frame');
      if (!iframe) {
        iframe = document.createElement('iframe');
        iframe.id = 'checkout-print-frame';
        iframe.style.position = 'fixed';
        iframe.style.right = '0';
        iframe.style.bottom = '0';
        iframe.style.width = '0';
        iframe.style.height = '0';
        iframe.style.border = '0';
        document.body.appendChild(iframe);
      }

      const doc = iframe.contentWindow.document;
      doc.open();
      doc.write('<!DOCTYPE html><html><' + 'head><title>Checkout Register - Hotel Sagar Sonnet</title><' + 'style>');
      doc.write(`
        @page { size: A4 landscape; margin: 10mm; }
        * { box-sizing: border-box; color: #000 !important; background: #fff !important; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; margin: 0; padding: 0; color: #000; background: #fff; }
        .doc-header { border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: flex-end; }
        .doc-title { font-size: 16px; font-weight: 700; text-transform: uppercase; margin: 0; letter-spacing: 0.4px; }
        .doc-sub { font-size: 10.5px; margin: 2px 0 0; }
        .doc-meta { text-align: right; font-size: 10.5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #000; padding: 5px 6px; vertical-align: top; text-align: left; font-size: 10.5px; }
        th { font-weight: 700; text-transform: uppercase; font-size: 9.5px; border-bottom: 2px solid #000; }
        .tc { text-align: center; }
        .tr { text-align: right; font-family: 'Courier New', monospace; }
        small { font-size: 9px; }
        .doc-footer { margin-top: 12px; padding-top: 6px; border-top: 1px solid #000; display: flex; justify-content: space-between; font-size: 10px; }
      `);
      doc.write('</' + 'style></' + 'head><' + 'body>');
      doc.write(`
        <div class="doc-header">
          <div>
            <h1 class="doc-title">Hotel Sagar Sonnet &mdash; Checkout Register</h1>
            <p class="doc-sub">Complete Guest Checkout Statement &amp; Staff Audit Report</p>
          </div>
          <div class="doc-meta">
            <div><strong>Printed:</strong> ${esc(data.printed_at)}</div>
            <div><strong>Total Checkouts:</strong> ${data.count} &nbsp;|&nbsp; <strong>Total Paid:</strong> INR ${fmt(data.total_paid)}</div>
          </div>
        </div>
        <table>
          <thead>
            <tr>
              <th class="tc" style="width:28px;">#</th>
              <th>Checkout Date &amp; Time</th>
              <th class="tc">Room</th>
              <th>Booking #</th>
              <th>Guest Name &amp; Mobile</th>
              <th class="tc">Nights</th>
              <th class="tr">Grand Total</th>
              <th class="tr">Paid</th>
              <th class="tr">Balance</th>
              <th class="tc">Status</th>
              <th>Checked Out By (Staff)</th>
            </tr>
          </thead>
          <tbody>
            ${rowsHtml}
          </tbody>
        </table>
        <div class="doc-footer">
          <span>System Generated Official Document</span>
          <span>Authorized Front Office Signature: ___________________________</span>
        </div>
      `);
      doc.write('</' + 'body></' + 'html>');
      doc.close();

      setTimeout(() => {
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
      }, 250);
    } catch (e) {
      console.error(e);
      alert('Failed to generate printable checkout report.');
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  // Explicit window bindings
  window.printAllCheckoutsReport = printAllCheckoutsReport;
  window.openFolioModalById = openFolioModalById;
  window.populateAndOpenFolioModal = populateAndOpenFolioModal;
  window.closeFolioModal = closeFolioModal;
  window.openEarlyCheckoutConfirmModal = openEarlyCheckoutConfirmModal;
  window.closeEarlyCheckoutConfirmModal = closeEarlyCheckoutConfirmModal;
  window.executeEarlyCheckout = executeEarlyCheckout;
  window.executeFolioSettlement = executeFolioSettlement;
  window.executeFolioCheckout = executeFolioCheckout;
  window.toggleFolioSettlementPanel = toggleFolioSettlementPanel;
  window.setFullFolioSettlementAmount = setFullFolioSettlementAmount;
  window.setRoomFolioSettlementAmount = setRoomFolioSettlementAmount;
  window.setFoodFolioSettlementAmount = setFoodFolioSettlementAmount;
  window.printFolioInvoice = printFolioInvoice;
  window.promptPrintBillModal = promptPrintBillModal;
  window.openAndPrintFolioById = openAndPrintFolioById;
</script>
@endpush
