        <form id="reservation-form" onsubmit="handleReserve(event)" class="w-100 m-0">
          @csrf
          <input type="hidden" name="booking_mode" id="reserve-booking-mode" value="">
          <!-- Dynamic Registration Type Pills -->
          <div class="d-flex flex-wrap gap-2 mb-3 p-2 bg-white border pms-border-slate-200 rounded-3 shadow-sm align-items-center">
            <span class="pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider pms-mr-1-5">Guest Type:</span>
            @php
              $regTypesList = $registrationTypes ?? \App\Models\RegistrationType::where('status', 'Active')->get();
            @endphp
            @forelse($regTypesList as $idx => $rt)
              @php
                $rtName = $rt->name;
                $slug = 'new';
                if (stripos($rtName, 'company') !== false || stripos($rtName, 'corporate') !== false) {
                  $slug = 'company';
                } elseif (stripos($rtName, 'regular') !== false) {
                  $slug = 'regular';
                } elseif (stripos($rtName, 'privilege') !== false || stripos($rtName, 'vip') !== false) {
                  $slug = 'privilege';
                }
              @endphp
              <label class="res-type-pill d-inline-flex align-items-center pms-gap-1-5 fw-bold pms-cursor-pointer pms-text-xs pms-px-3 pms-py-1-5 rounded-2 pms-transition-all {{ $idx === 0 ? 'pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200' : 'bg-transparent pms-text-slate-600 border pms-border-transparent pms-hover-bg-slate-50' }}">
                <input type="radio" name="res_type" value="{{ $rt->id }}" data-slug="{{ $slug }}" data-registration-id="{{ $rt->id }}" data-type-name="{{ $rtName }}" {{ $idx === 0 ? 'checked' : '' }} onchange="toggleResType()" class="pms-accent-indigo-600 m-0"> {{ $rtName }}
              </label>
            @empty
              <label class="res-type-pill d-inline-flex align-items-center pms-gap-1-5 fw-bold pms-cursor-pointer pms-text-xs pms-px-3 pms-py-1-5 rounded-2 pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200">
                <input type="radio" name="res_type" value="8" data-slug="new" data-registration-id="8" checked onchange="toggleResType()" class="pms-accent-indigo-600 m-0"> New
              </label>
            @endforelse
          </div>

          <!-- Main Full-Width Stacked Layout (Left Section 100% + Billing Section Below 100%) -->
          <style>
            .reserve-split-layout { display: grid; grid-template-columns: minmax(0, 1fr); gap: 16px; width: 100%; align-items: start; }
          </style>
          <div class="reserve-split-layout">
            
            <!-- Left Column: Form Fields (80%) -->
            <div class="pms-min-w-0 w-100 d-flex flex-column gap-3">
              
              <!-- Top Row: Stay Schedule (100%, or 50% when Company selected) + Company Section (50%) -->
              <div id="reservation-and-company-row" class="d-flex flex-column flex-lg-row gap-3 w-100 align-items-stretch">
              <!-- Reservation Meta Fields Card -->
              <div id="section-reservation-details" class="pms-flex-1 pms-min-w-0 w-100 bg-white p-3 pms-sm-p-5 border pms-border-slate-200 rounded-3 shadow-sm d-flex flex-column gap-3">
                
                <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
                  <div class="pms-min-w-0">
                    <label class="d-block pms-text-10px fw-bolder pms-mb-1-5 pms-text-slate-500 text-uppercase pms-tracking-wider">Reserve ID</label>
                    <input type="text" id="reserve-id-input" name="reserve_id" class="pms-input-field w-100 font-monospace fw-bold pms-text-indigo-600 pms-bg-slate-50" value="{{ $nextReserveId ?? \App\Models\Guest::generateNextReserveId() }}" readonly>
                  </div>
                  <div class="pms-min-w-0">
                    <label class="d-block pms-text-10px fw-bolder pms-mb-1-5 pms-text-slate-500 text-uppercase pms-tracking-wider">Mode of Reserve</label>
                    <select name="reservation_mode_id" class="pms-input-field w-100 fw-semibold">
                      @foreach($reservationModes ?? \App\Models\ReservationMode::where('status', 'Active')->get() as $rm)
                        <option value="{{ $rm->id }}">{{ $rm->name }}</option>
                      @endforeach
                    </select>
                  </div>
                </div>

                <!-- Stay Schedule & Duration Box -->
                <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-3-5 pms-sm-p-4">
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pms-mb-3">
                    <span class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wide d-flex align-items-center gap-2">
                      <i class="fa-solid fa-calendar-days pms-text-indigo-600"></i> Stay Schedule & Duration
                    </span>
                    <div class="d-flex align-items-center gap-2">
                      <span id="reservation-status-badge" class="pms-text-xs fw-bold pms-bg-emerald-100 pms-text-emerald-800 border pms-border-emerald-300 pms-px-2-5 pms-py-0-5 rounded-pill d-inline-flex align-items-center pms-gap-1-5">
                        <i class="fa-solid fa-key"></i> Status: Checked In
                      </span>
                      <span id="stay-nights-badge" class="pms-text-xs fw-bold pms-bg-indigo-100 pms-text-indigo-800 pms-px-2-5 pms-py-0-5 rounded-pill border pms-border-indigo-200 d-inline-flex align-items-center pms-gap-1-5">
                        <i class="fa-solid fa-moon"></i> 1 Night Stay
                      </span>
                    </div>
                  </div>

                  <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
                    @php
                      $activeCheckInDate = (!empty($selectedDate) && $selectedDate !== 'all') ? $selectedDate : ($fromDate ?? date('Y-m-d'));
                      $activeCheckOutDate = \Carbon\Carbon::parse($activeCheckInDate)->addDay()->toDateString();
                    @endphp
                    <!-- Check-In -->
                    <div class="bg-white border pms-border-slate-200 rounded-2 pms-p-2-5">
                      <label class="d-flex align-items-center pms-gap-1-5 pms-text-10px fw-bolder pms-text-indigo-600 pms-mb-1-5 text-uppercase pms-tracking-wide">
                        <i class="fa-solid fa-plane-arrival"></i> Check-in (Arrival)
                      </label>
                      <div class="d-flex gap-2 align-items-center pms-min-w-0">
                        <input type="date" id="reserve-date-input" name="reserve_date" value="{{ $activeCheckInDate }}" min="{{ $activeCheckInDate }}" class="pms-input-field pms-flex-1 pms-min-w-0" onchange="onCheckInDateChange()">
                        <input type="time" id="reserve-time-input" name="reserve_time" class="pms-input-field pms-w-28 flex-shrink-0">
                      </div>
                    </div>

                    <!-- Check-Out -->
                    <div class="bg-white border pms-border-slate-200 rounded-2 pms-p-2-5">
                      <label class="d-flex align-items-center pms-gap-1-5 pms-text-10px fw-bolder pms-text-emerald-600 pms-mb-1-5 text-uppercase pms-tracking-wide">
                        <i class="fa-solid fa-plane-departure"></i> Check-out (Departure)
                      </label>
                      <div class="d-flex gap-2 align-items-center pms-min-w-0">
                        <input type="date" id="checkout-date-input" name="checkout_date" value="{{ $activeCheckOutDate }}" min="{{ $activeCheckInDate }}" class="pms-input-field pms-flex-1 pms-min-w-0" onchange="onCheckOutDateChange()">
                        <input type="time" id="checkout-time-input" name="checkout_time" class="pms-input-field pms-w-28 flex-shrink-0" value="11:00">
                      </div>
                    </div>
                  </div>

                  <!-- Date Selection Conflict Alert -->
                  <div id="dates-conflict-alert" class="d-none pms-mt-3 pms-bg-red-50 border pms-border-red-300 rounded-2 pms-p-3 shadow-sm">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                      <div class="d-flex align-items-center gap-2 pms-min-w-0 pms-flex-1 pms-text-red-700 pms-text-xs fw-bold">
                        <i class="fa-solid fa-triangle-exclamation pms-text-red-600 flex-shrink-0"></i>
                        <span id="dates-conflict-text" class="lh-sm"></span>
                      </div>
                      <span class="pms-text-10px fw-bolder pms-bg-red-600 text-white px-2 pms-py-0-5 rounded-1 text-uppercase pms-tracking-wider flex-shrink-0">
                        Dates Conflict
                      </span>
                    </div>
                  </div>

                  <!-- Group / Multi-Room & Guest Count Quota -->
                  <div class="pms-mt-3 pms-pt-3 border-top pms-border-slate-200-80 bs-grid pms-grid-cols-1 pms-sm-grid-cols-3 pms-gap-3 align-items-end">
                    <div class="bg-white border pms-border-slate-200 rounded-2 pms-p-2-5">
                      <label for="reserve-requested-guests-input" class="d-flex align-items-center pms-gap-1-5 pms-text-10px fw-bolder pms-text-indigo-600 mb-1 text-uppercase pms-tracking-wider">
                        <i class="fa-solid fa-users"></i> Total Guests
                      </label>
                      <input type="number" id="reserve-requested-guests-input" name="requested_guests" min="1" value="1"
                             oninput="onRequestedGuestsCountChange(event)" onchange="onRequestedGuestsCountChange(event)" onkeyup="onRequestedGuestsCountChange(event)"
                             class="pms-input-field w-100 font-monospace fw-bold pms-text-slate-900">
                    </div>

                    <div class="bg-white border pms-border-slate-200 rounded-2 pms-p-2-5">
                      <label for="reserve-requested-children-input" class="d-flex align-items-center pms-gap-1-5 pms-text-10px fw-bolder pms-text-amber-600 mb-1 text-uppercase pms-tracking-wider">
                        <i class="fa-solid fa-child"></i> Total Child
                      </label>
                      <input type="number" id="reserve-requested-children-input" name="requested_children" min="0" value="0"
                             class="pms-input-field w-100 font-monospace fw-bold pms-text-amber-700">
                    </div>

                    <div class="bg-white border pms-border-slate-200 rounded-2 pms-p-2-5">
                      <label for="reserve-requested-rooms-input" class="d-flex align-items-center pms-gap-1-5 pms-text-10px fw-bolder pms-text-emerald-700 mb-1 text-uppercase pms-tracking-wider">
                        <i class="fa-solid fa-bed"></i> Rooms Needed
                      </label>
                      <input type="number" id="reserve-requested-rooms-input" name="requested_rooms" min="1" value="1"
                             oninput="onRequestedRoomsCountChange()"
                             class="pms-input-field w-100 font-monospace fw-bold pms-text-emerald-800">
                    </div>
                  </div>

                  <!-- Quota Exceeded Error Box -->
                  <div id="rooms-quota-error-alert" class="d-none pms-mt-2-5 pms-bg-red-50 border pms-border-red-300 rounded-2 pms-p-3 shadow-sm">
                    <div class="d-flex align-items-center gap-2 pms-text-red-800 pms-text-xs fw-bold">
                      <i class="fa-solid fa-ban pms-text-red-600 flex-shrink-0"></i>
                      <span id="rooms-quota-error-text"></span>
                    </div>
                  </div>
                </div>

              </div>


              <!-- Regular Guest Search Card (50% alongside Stay Schedule when Regular selected) -->
              @php
                $privMembersAll = \App\Models\PrivilegeMember::where('status', 'Active')->get();
                $privMapByNo = [];
                $privMapByGuestId = [];
                foreach ($privMembersAll as $pmRow) {
                  if (!empty($pmRow->privilege_number)) {
                    $privMapByNo[strtoupper(trim((string)$pmRow->privilege_number))] = $pmRow;
                  }
                  if (!empty($pmRow->guest_id) && !isset($privMapByGuestId[$pmRow->guest_id])) {
                    $privMapByGuestId[$pmRow->guest_id] = $pmRow;
                  }
                }
                $regularDropdownGuests = \App\Models\Guest::with([
                    'title',
                    'company',
                    'latestBooking.company',
                    'bookings' => fn($bq) => $bq->with('room')->orderByDesc('id'),
                  ])
                  ->orderByDesc('id')
                  ->get()
                  ->unique(function ($g) {
                    $mobDigits = preg_replace('/\D+/', '', (string)($g->mobile ?? ''));
                    $nameNorm = mb_strtolower(trim((string)($g->guest_name ?? '')));
                    return ($mobDigits !== '' ? ('mob:' . $mobDigits) : 'nomob') . '|name:' . $nameNorm;
                  })
                  ->values();
                $uniqueGuestGstBusinesses = [];
                foreach ($regularDropdownGuests as $rgItem) {
                  $lbItem = $rgItem->latestBooking;
                  $gHasGst = (bool)($rgItem->has_gst || $lbItem?->has_gst);
                  $gName = trim((string)($rgItem->company_name ?: ($lbItem?->company_name ?: '')));
                  $gNo = trim((string)($rgItem->company_gst ?: ($lbItem?->company_gst ?: '')));
                  if ($gHasGst && ($gName !== '' || $gNo !== '')) {
                    $gKey = md5(mb_strtolower($gName . '|' . $gNo));
                    if (!isset($uniqueGuestGstBusinesses[$gKey])) {
                      $uniqueGuestGstBusinesses[$gKey] = [
                        'key' => $gKey,
                        'label' => $gName !== '' ? ($gName . ($gNo !== '' ? ' (' . $gNo . ')' : '')) : $gNo,
                      ];
                    }
                  }
                }
              @endphp
              <div id="section-regular-search-card" class="section-regular-search d-none pms-flex-1 pms-min-w-0 w-100 p-3 pms-bg-indigo-50-50 border pms-border-dashed pms-border-indigo-300 rounded-3 flex-column justify-content-between pms-gap-3" style="display: none;">
                <div class="pms-space-y-3">
                  <div class="d-flex align-items-center justify-content-between border-bottom pms-border-indigo-200-70 pb-2">
                    <span class="pms-text-xs fw-bolder pms-text-indigo-700 text-uppercase pms-tracking-wider d-flex align-items-center pms-gap-1-5">
                      <i class="fa-solid fa-user-check"></i> Regular Guest Search
                    </span>
                    <span class="pms-text-10px fw-bold pms-text-indigo-600 bg-white border pms-border-indigo-200 px-2 pms-py-0-5 rounded-pill">Search &amp; Add to Table</span>
                  </div>

                  <div>
                    <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-600 text-uppercase pms-tracking-wider">Filter by Company / GST Business</label>
                    <select class="regular-company-filter pms-input-field w-100">
                      <option value="">-- All Companies &amp; Businesses --</option>
                      @foreach($companies ?? \App\Models\Company::where('status', 'Active')->get() as $cmp)
                        <option value="comp:{{ $cmp->id }}" data-filter-type="company" data-company-id="{{ $cmp->id }}">{{ $cmp->name }}{{ !empty($cmp->gstin) ? ' (' . $cmp->gstin . ')' : '' }}</option>
                      @endforeach
                      @foreach($uniqueGuestGstBusinesses as $gstBiz)
                        <option value="gst:{{ $gstBiz['key'] }}" data-filter-type="gst" data-gst-key="{{ $gstBiz['key'] }}">{{ $gstBiz['label'] }}</option>
                      @endforeach
                    </select>
                  </div>

                  <div>
                    <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-600 text-uppercase pms-tracking-wider">Search Regular Guest (Mobile / Name)</label>
                    <select class="regular-guest-select pms-input-field w-100">
                      <option value="">-- Search Mobile Number or Guest Name --</option>
                      @foreach($regularDropdownGuests as $rg)
                        @php
                          $rgFullName = trim(($rg->title?->name ? $rg->title->name . ' ' : '') . ($rg->guest_name ?? ''));
                          $rgLatestBk = $rg->latestBooking;
                          $rgCompObj = $rg->company ?? $rgLatestBk?->company;
                          $rgHasGst = (bool)($rg->has_gst || $rgLatestBk?->has_gst);
                          $rgGstName = $rg->company_name ?: ($rgLatestBk?->company_name ?: '');
                          $rgGstNo = $rg->company_gst ?: ($rgLatestBk?->company_gst ?: '');
                          $rgGstAddr = $rg->company_address ?: ($rgLatestBk?->company_address ?: '');
                          $rgGstKey = ($rgHasGst && (trim((string)$rgGstName) !== '' || trim((string)$rgGstNo) !== '')) ? md5(mb_strtolower(trim((string)$rgGstName) . '|' . trim((string)$rgGstNo))) : '';
                          $rgPrivNo = trim((string)($rg->privilege_card_no ?? ''));
                          $rgPrivRow = ($rgPrivNo !== '' && isset($privMapByNo[strtoupper($rgPrivNo)]))
                            ? $privMapByNo[strtoupper($rgPrivNo)]
                            : ($privMapByGuestId[$rg->id] ?? null);
                          $rgIsPriv = (bool)($rg->has_privilege_card || $rgPrivRow);
                          $rgPrivCode = $rgPrivNo !== '' ? $rgPrivNo : ($rgPrivRow?->privilege_number ?? '');
                          $rgTotalStays = $rg->bookings ? $rg->bookings->count() : 0;
                          $rgLastBk = $rg->bookings ? $rg->bookings->first() : null;
                          $rgLastRoom = $rgLastBk?->room?->room_number ? ('R' . preg_replace('/^r[-_\s]?/i', '', trim((string)$rgLastBk->room->room_number))) : '';
                          $rgLastDate = ($rgLastBk?->checkin_date ?: $rgLastBk?->reserve_date)?->format('d M Y') ?? '';
                        @endphp
                        <option value="{{ $rg->id }}"
                                data-title-id="{{ $rg->title_id ?? '' }}"
                                data-name="{{ $rg->guest_name ?? '' }}"
                                data-fullname="{{ $rgFullName }}"
                                data-mobile="{{ $rg->mobile ?? '' }}"
                                data-email="{{ $rg->email ?? '' }}"
                                data-address="{{ $rg->guest_address ?? '' }}"
                                data-city="{{ $rg->city ?? '' }}"
                                data-nationality-id="{{ $rg->nationality_id ?? '' }}"
                                data-id-type-id="{{ $rg->id_card_type_id ?? '' }}"
                                data-id-number="{{ $rg->id_card_number ?? '' }}"
                                data-has-privilege="{{ $rgIsPriv ? 1 : 0 }}"
                                data-privilege-no="{{ $rgPrivCode }}"
                                data-company-id="{{ $rgCompObj?->id ?? '' }}"
                                data-gst-key="{{ $rgGstKey }}"
                                data-has-gst="{{ $rgHasGst ? 1 : 0 }}"
                                data-gst-no="{{ $rgGstNo }}"
                                data-company-name="{{ $rgGstName }}"
                                data-company-address="{{ $rgGstAddr }}"
                                data-stays-count="{{ $rgTotalStays }}"
                                data-last-room="{{ $rgLastRoom }}"
                                data-last-date="{{ $rgLastDate }}">
                          {{ $rg->mobile ?: 'No Mobile' }} - {{ $rgFullName }}
                        </option>
                      @endforeach
                    </select>
                  </div>

                  <div class="regular-history-bar d-none pms-p-2-5 bg-white border pms-border-indigo-200 rounded-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="regular-history-summary pms-text-11px fw-bold pms-text-indigo-900 d-flex align-items-center pms-gap-1-5">
                      <i class="fa-solid fa-clock-rotate-left pms-text-indigo-600"></i>
                      <span>Select a guest to view history</span>
                    </div>
                    <button type="button" onclick="openRegularGuestHistoryFromBlock(this)" class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-1 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-11px fw-bold pms-cursor-pointer">
                      <i class="fa-solid fa-history"></i> History
                    </button>
                  </div>
                </div>

                <div class="d-flex align-items-center gap-2 pt-2 border-top pms-border-indigo-200-70">
                  <button type="button" onclick="addSearchedRegularGuestToTable()" class="pms-flex-1 pms-h-9 pms-px-3 rounded-2 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold d-inline-flex align-items-center justify-content-center pms-gap-1-5 pms-cursor-pointer shadow-sm">
                    <i class="fa-solid fa-user-plus"></i> Add Guest to Table
                  </button>
                  <button type="button" onclick="clearRegularGuestPicker()" class="pms-h-9 pms-px-3 rounded-2 bg-white pms-hover-bg-slate-100 border pms-border-slate-300 pms-text-slate-700 pms-text-xs fw-bold pms-cursor-pointer">
                    Clear
                  </button>
                </div>
              </div>

              <!-- Company Specific Fields (below Guest section, above Add Another Guest button) -->
              <div id="section-company-fields" class="d-none pms-flex-1 pms-min-w-0 w-100 p-3 pms-bg-emerald-50-50 border pms-border-dashed pms-border-emerald-400 rounded-3">
                <div class="pms-mb-3">
                  <label class="d-block pms-text-10px fw-bolder pms-mb-1-5 pms-text-emerald-700 text-uppercase pms-tracking-wider"><i class="fa-solid fa-building"></i> Company Name</label>
                  <select name="company_id" id="company-select" class="pms-input-field w-100 pms-border-emerald-400 fw-bold" onchange="toggleNewCompany(this)">
                    <option value="">-- Select Corporate Account --</option>
                    @foreach($companies ?? \App\Models\Company::where('status', 'Active')->get() as $cmp)
                      <option value="{{ $cmp->id }}"
                              data-name="{{ $cmp->name }}"
                              data-gstin="{{ $cmp->gstin ?? '' }}"
                              data-phone="{{ $cmp->phone ?? '' }}"
                              data-address="{{ $cmp->address ?? '' }}"
                              data-discount-type="{{ $cmp->discount_type ?? 'percentage' }}"
                              data-discount-value="{{ (float)($cmp->discount_value ?? 0) }}"
                              data-food-discount="{{ $cmp->food_discount ?? 'percentage' }}"
                              data-food-value="{{ (float)($cmp->food_value ?? 0) }}"
                              data-meal-discounts="{{ json_encode($cmp->meal_discounts ?? []) }}">
                        {{ $cmp->name }}{{ !empty($cmp->gstin) ? ' (' . $cmp->gstin . ')' : '' }}
                      </option>
                    @endforeach
                    <option value="new" class="pms-text-indigo-600 fw-bolder">+ Register New Company</option>
                  </select>
                </div>
                <!-- Selected Company Details Preview -->
                <div id="selected-company-details-card" class="d-none pms-mb-3 pms-p-3 bg-white border pms-border-emerald-300 rounded-3 pms-text-xs pms-space-y-1-5 shadow-sm">
                  <div class="d-flex align-items-center justify-content-between gap-2 border-bottom pms-border-emerald-100 pms-pb-1-5">
                    <span class="fw-bold pms-text-emerald-900 d-flex align-items-center pms-gap-1-5">
                      <i class="fa-solid fa-building pms-text-emerald-600"></i>
                      <span id="sel-comp-name">-</span>
                    </span>
                    <span id="sel-comp-disc-badge" class="pms-text-10px fw-bold pms-bg-emerald-100 pms-text-emerald-800 px-2 pms-py-0-5 rounded-pill"></span>
                  </div>
                  <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-1-5 pms-text-11px pms-text-slate-600">
                    <div><span class="fw-bold pms-text-slate-500">GSTIN:</span> <span id="sel-comp-gstin" class="font-monospace fw-bold pms-text-slate-800">-</span></div>
                    <div><span class="fw-bold pms-text-slate-500">Phone:</span> <span id="sel-comp-phone" class="font-monospace fw-semibold pms-text-slate-800">-</span></div>
                  </div>
                  <div class="pms-text-11px pms-text-slate-600"><span class="fw-bold pms-text-slate-500">Address:</span> <span id="sel-comp-address">-</span></div>
                </div>
                <div id="new-company-details" class="d-none border-top pms-border-emerald-200 pms-pt-3">
                  <div class="pms-mb-3">
                    <label class="d-block pms-text-10px fw-bolder pms-mb-1-5 pms-text-slate-500 text-uppercase pms-tracking-wider">New Company Name</label>
                    <input type="text" name="new_company_name" class="pms-input-field w-100" placeholder="Full Corporate Entity Name">
                  </div>
                  <div class="pms-mb-3">
                    <label class="d-block pms-text-10px fw-bolder pms-mb-1-5 pms-text-slate-500 text-uppercase pms-tracking-wider">Company Address</label>
                    <input type="text" name="new_company_address" class="pms-input-field w-100" placeholder="Billing Address">
                  </div>
                  <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3 pms-mb-3">
                    <div>
                      <label class="d-block pms-text-10px fw-bolder pms-mb-1-5 pms-text-slate-500 text-uppercase pms-tracking-wider">GSTIN</label>
                      <input type="text" name="new_company_gstin" class="pms-input-field w-100 font-monospace" placeholder="29ABCDE1234F1Z5">
                    </div>
                    <div>
                      <label class="d-block pms-text-10px fw-bolder pms-mb-1-5 pms-text-slate-500 text-uppercase pms-tracking-wider">Corporate Phone</label>
                      <input type="text" name="new_company_phone" class="pms-input-field w-100" placeholder="Office / Mobile">
                    </div>
                  </div>
                  <!-- New Company Corporate Discount Configuration -->
                  <div class="pms-p-3 bg-white border pms-border-emerald-300 rounded-2">
                    <label class="d-block pms-text-10px fw-bolder pms-mb-1-5 pms-text-emerald-700 text-uppercase pms-tracking-wider">Corporate Discount Rate</label>
                    <div class="d-flex gap-3 align-items-center mb-2">
                      <label class="d-inline-flex align-items-center pms-gap-1-5 pms-text-xs fw-bold pms-text-slate-700 pms-cursor-pointer">
                        <input type="radio" name="new_company_discount_type" value="percentage" checked onchange="toggleNewCompanyDiscountType(this.value)" class="pms-accent-emerald-600">
                        <span>Percentage (%)</span>
                      </label>
                      <label class="d-inline-flex align-items-center pms-gap-1-5 pms-text-xs fw-bold pms-text-slate-700 pms-cursor-pointer">
                        <input type="radio" name="new_company_discount_type" value="amount" onchange="toggleNewCompanyDiscountType(this.value)" class="pms-accent-emerald-600">
                        <span>Amount (₹)</span>
                      </label>
                    </div>
                    <div id="new-company-disc-pct-wrap">
                      <input type="number" name="new_company_discount_pct" id="new-comp-disc-pct" oninput="calculateReservationBilling()" min="0" max="100" step="any" class="pms-input-field w-100" placeholder="Discount Percentage % (e.g. 10)">
                    </div>
                    <div id="new-company-disc-amt-wrap" class="d-none">
                      <input type="number" name="new_company_discount_amt" id="new-comp-disc-amt" oninput="calculateReservationBilling()" min="0" step="any" class="pms-input-field w-100" placeholder="Amount in ₹ (e.g. 500)">
                    </div>
                  </div>

                  <!-- New Company Restaurant Food Discount Configuration -->
                  <div class="pms-mt-3 pms-p-3 bg-white border pms-border-emerald-300 rounded-2">
                    <label class="d-block pms-text-10px fw-bolder pms-mb-1-5 pms-text-emerald-700 text-uppercase pms-tracking-wider">Restaurant Food Discount Rate</label>
                    <div class="bs-grid pms-grid-cols-2 gap-2">
                      <div>
                        <select name="new_company_food_discount" id="new-comp-food-disc-type" onchange="toggleNewCompanyFoodDiscountType(this.value)" class="pms-input-field w-100 pms-text-xs fw-bold">
                          <option value="percentage">Percentage (%)</option>
                          <option value="amount">Solid Amount (₹)</option>
                        </select>
                      </div>
                      <div>
                        <input type="number" name="new_company_food_value" id="new-comp-food-disc-val" oninput="onNewCompanyFoodDiscountChange()" min="0" step="any" class="pms-input-field w-100 pms-text-xs fw-bold" placeholder="Value (e.g. 10)">
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Company Food Advance / Food Allowance -->
                <div class="pms-mt-3 pms-p-3 bg-white border pms-border-emerald-300 rounded-2">
                  <div class="d-flex align-items-center justify-content-between pms-mb-1-5">
                    <label class="d-block pms-text-10px fw-bolder pms-text-emerald-800 text-uppercase pms-tracking-wider">
                      <i class="fa-solid fa-utensils pms-text-emerald-600 me-1"></i> Food (Company Food Advance ₹)
                    </label>
                    <span class="pms-text-9px fw-bold pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-emerald-100 pms-text-emerald-800 text-uppercase pms-tracking-wider">Company Only</span>
                  </div>
                  <div class="position-relative">
                    <span class="position-absolute pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 fw-bold pms-text-xs pe-none" style="left: 11px;">₹</span>
                    <input type="number" name="food_advance_amount" id="company-food-advance-input" min="0" step="any"
                      oninput="calculateReservationBilling()"
                      class="pms-input-field w-100 fw-bold pms-text-emerald-700" style="padding-left: 28px;" placeholder="e.g. 500.00">
                  </div>
                  <p class="pms-text-10px pms-text-slate-500 pms-mt-1-5 lh-sm">
                    <i class="fa-solid fa-circle-info pms-text-emerald-600 pms-mr-0-5"></i>
                    Pre-allocated company food budget. When food is ordered in POS, it deducts from this amount. Unspent amount is deducted (-₹) at settlement; food orders exceeding this limit attract GST 5% (CGST 2.5% + SGST 2.5%) on the excess amount.
                  </p>
                </div>

                <!-- Company Restaurant Food Discount Section -->
                <div class="pms-mt-3 pms-p-3 bg-white border pms-border-rose-300 rounded-2">
                  <div class="d-flex align-items-center justify-content-between pms-mb-1-5">
                    <label class="d-block pms-text-10px fw-bolder pms-text-rose-800 text-uppercase pms-tracking-wider">
                      <i class="fa-solid fa-utensils pms-text-rose-600 me-1"></i> Restaurant Food Discount
                    </label>
                    <span class="pms-text-9px fw-bold pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-rose-100 pms-text-rose-800 text-uppercase pms-tracking-wider">POS Food Discount</span>
                  </div>
                  <div class="bs-grid pms-grid-cols-2 gap-2">
                    <div>
                      <label class="d-block pms-text-9px fw-bold pms-text-slate-500 text-uppercase mb-1">Discount Type (food_discount)</label>
                      <select name="food_discount" id="company-food-discount-select" class="pms-input-field w-100 pms-text-xs fw-bold" onchange="onCompanyFoodDiscountChange()">
                        <option value="percentage">Percentage (%)</option>
                        <option value="amount">Solid Amount (₹)</option>
                      </select>
                    </div>
                    <div>
                      <label class="d-block pms-text-9px fw-bold pms-text-slate-500 text-uppercase mb-1">Discount Value (food_value)</label>
                      <div class="position-relative">
                        <input type="number" name="food_value" id="company-food-value-input" min="0" step="any"
                          oninput="onCompanyFoodDiscountChange()"
                          class="pms-input-field w-100 fw-bold pms-text-rose-700 pe-4" placeholder="0.00">
                        <span id="checkin-food-val-suffix" class="position-absolute pms-right-2-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 fw-bold pms-text-xs pe-none">%</span>
                      </div>
                    </div>
                  </div>
                  <p class="pms-text-10px pms-text-slate-500 pms-mt-1-5 lh-sm">
                    <i class="fa-solid fa-circle-info pms-text-rose-600 pms-mr-0-5"></i>
                    Special food discount granted to this company. Automatically applied to restaurant dining and POS orders.
                  </p>
                </div>
              </div>

              </div>

              <!-- Guest Details Excel-Style Table -->
              <style>
                .guest-excel-table { border-collapse: collapse; width: 100%; table-layout: auto; }
                .guest-excel-table th, .guest-excel-table td { border: 1px solid #cbd5e1; padding: 7px 8px; vertical-align: middle; }
                .guest-excel-table thead th { background: #dbeafe; color: #0f172a; font-size: 11px; font-weight: 800; white-space: nowrap; text-align: left; letter-spacing: 0.02em; }
                .guest-excel-table tbody td { background: #ffffff; }
                .guest-excel-table tbody tr:hover td { background: #f8fafc; }
                .guest-excel-table input[type="text"],
                .guest-excel-table input[type="email"],
                .guest-excel-table input[type="number"],
                .guest-excel-table select {
                  height: 34px !important;
                  min-height: 34px;
                  width: 100%;
                  min-width: 0;
                  max-width: 100%;
                  font-size: 12px !important;
                  padding: 4px 8px !important;
                  border: 1px solid #cbd5e1;
                  border-radius: 6px;
                  background: #f8fafc;
                  box-sizing: border-box;
                }
                .guest-excel-table input:focus,
                .guest-excel-table select:focus {
                  background: #ffffff;
                  border-color: #4f46e5;
                  outline: none;
                  box-shadow: 0 0 0 2px rgba(79, 70, 229, 0.12);
                }
                .guest-excel-table select.pms-select-title { width: 64px !important; flex-shrink: 0; }
                .guest-excel-table .select2-container { width: 100% !important; min-width: 120px; }
                .guest-excel-table .select2-container--default .select2-selection--single {
                  height: 34px !important;
                  border: 1px solid #cbd5e1 !important;
                  border-radius: 6px !important;
                  background: #f8fafc !important;
                  display: flex !important;
                  align-items: center !important;
                }
                .guest-excel-table .select2-container--default .select2-selection--single .select2-selection__rendered {
                  font-size: 12px !important;
                  line-height: 32px !important;
                  padding-left: 8px !important;
                  padding-right: 22px !important;
                  color: #0f172a !important;
                }
                .guest-excel-table .select2-container--default .select2-selection--single .select2-selection__arrow {
                  height: 32px !important;
                }
              </style>
              <div class="bg-white border pms-border-slate-200 rounded-3 shadow-sm overflow-hidden">
                <div class="px-3 pms-py-2-5 pms-bg-slate-50 border-bottom pms-border-slate-200 d-flex flex-wrap align-items-center justify-content-between gap-2">
                  <h4 class="pms-text-xs fw-bolder pms-text-slate-900 text-uppercase pms-tracking-wider m-0 d-flex align-items-center gap-2">
                    <i class="fa-solid fa-users pms-text-indigo-600"></i> Guest Details
                  </h4>
                  <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div class="d-inline-flex flex-wrap align-items-center pms-gap-1-5 bg-white border pms-border-slate-200 rounded-2 p-1">
                      <select id="universal-room-category-select"
                              onchange="onUniversalCategoryChange(this.value)"
                              class="pms-h-7 px-2 pms-text-xs fw-semibold pms-text-slate-700 pms-bg-slate-50 border pms-border-slate-200 rounded-1 pms-focus-outline-none pms-focus-border-indigo-500 pms-max-w-140px">
                        <option value="">All Categories</option>
                        @foreach(($categories ?? \App\Models\RoomCategory::where('status', 'Active')->get()) as $cat)
                          <option value="{{ $cat->id }}" data-category-name="{{ $cat->name }}">{{ $cat->name }}</option>
                        @endforeach
                      </select>
                      <select id="universal-room-floor-select"
                              onchange="onUniversalFloorChange(this.value)"
                              class="pms-h-7 px-2 pms-text-xs fw-semibold pms-text-slate-700 pms-bg-slate-50 border pms-border-slate-200 rounded-1 pms-focus-outline-none pms-focus-border-indigo-500 pms-max-w-120px">
                        <option value="">All Floors</option>
                        @foreach($floors ?? \App\Models\Floor::where('status', 'Active')->orderBy('floor', 'asc')->get() as $fl)
                          <option value="{{ $fl->id }}" data-floor-no="{{ $fl->floor }}">Floor {{ $fl->floor }}</option>
                        @endforeach
                      </select>
                      <input type="number"
                             id="universal-room-tariff-input"
                             min="0"
                             step="any"
                             placeholder="Tariff (₹)"
                             oninput="applyUniversalRoomTariff(true)"
                             class="pms-w-28 pms-h-7 px-2 pms-text-xs font-monospace fw-bold pms-text-emerald-700 pms-bg-slate-50 border pms-border-slate-200 rounded-1 pms-focus-outline-none pms-focus-border-emerald-500">
                      <button type="button"
                              id="btn-clear-guest-table"
                              onclick="clearGuestTableData()"
                              title="Clear all data in Guest Details table"
                              class="pms-px-2-5 pms-h-7 rounded-1 pms-bg-rose-50 pms-hover-bg-rose-100 pms-text-rose-700 border pms-border-rose-200 pms-text-11px fw-bold d-inline-flex align-items-center gap-1 pms-cursor-pointer pms-transition-colors">
                        <i class="fa-solid fa-eraser pms-text-10px"></i> Clear
                      </button>
                    </div>
                    <button type="button"
                            id="btn-add-guest"
                            onclick="addAnotherGuest()"
                            class="pms-px-3 pms-py-1-5 rounded-2 pms-bg-amber-300 pms-hover-bg-amber-400 border pms-border-amber-500 pms-text-slate-900 pms-text-xs fw-bold d-inline-flex align-items-center pms-gap-1-5 pms-cursor-pointer pms-transition-colors pms-disabled-opacity-45 pms-disabled-cursor-not-allowed">
                      <i class="fa-solid fa-user-plus pms-text-11px"></i> Add Guest
                    </button>
                  </div>
                </div>

                @php
                  $privMembersAll = \App\Models\PrivilegeMember::where('status', 'Active')->get();
                  $privMapByNo = [];
                  $privMapByGuestId = [];
                  foreach ($privMembersAll as $pmRow) {
                    if (!empty($pmRow->privilege_number)) {
                      $privMapByNo[strtoupper(trim((string)$pmRow->privilege_number))] = $pmRow;
                    }
                    if (!empty($pmRow->guest_id) && !isset($privMapByGuestId[$pmRow->guest_id])) {
                      $privMapByGuestId[$pmRow->guest_id] = $pmRow;
                    }
                  }

                  $regularDropdownGuests = \App\Models\Guest::with([
                      'title',
                      'company',
                      'latestBooking.company',
                      'bookings' => fn($bq) => $bq->with('room')->orderByDesc('id'),
                    ])
                    ->orderByDesc('id')
                    ->get()
                    ->unique(function ($g) {
                      $mobDigits = preg_replace('/\D+/', '', (string)($g->mobile ?? ''));
                      $nameNorm = mb_strtolower(trim((string)($g->guest_name ?? '')));
                      return ($mobDigits !== '' ? ('mob:' . $mobDigits) : 'nomob') . '|name:' . $nameNorm;
                    })
                    ->values();

                  $uniqueGuestGstBusinesses = [];
                  foreach ($regularDropdownGuests as $rgItem) {
                    $lbItem = $rgItem->latestBooking;
                    $gHasGst = (bool)($rgItem->has_gst || $lbItem?->has_gst);
                    $gName = trim((string)($rgItem->company_name ?: ($lbItem?->company_name ?: '')));
                    $gNo = trim((string)($rgItem->company_gst ?: ($lbItem?->company_gst ?: '')));
                    if ($gHasGst && ($gName !== '' || $gNo !== '')) {
                      $gKey = md5(mb_strtolower($gName . '|' . $gNo));
                      if (!isset($uniqueGuestGstBusinesses[$gKey])) {
                        $uniqueGuestGstBusinesses[$gKey] = [
                          'key' => $gKey,
                          'label' => $gName !== '' ? ($gName . ($gNo !== '' ? ' (' . $gNo . ')' : '')) : $gNo,
                        ];
                      }
                    }
                  }
                  $layoutRoomCategories = (isset($categories) && $categories instanceof \Illuminate\Support\Collection && ($categories->first() instanceof \App\Models\RoomCategory))
                    ? $categories
                    : \App\Models\RoomCategory::where('status', 'Active')->get();
                @endphp

                <style>
                  .guest-excel-table {
                    width: 100%;
                    min-width: 1586px;
                    table-layout: fixed;
                    border-collapse: collapse;
                  }
                  .guest-excel-table th,
                  .guest-excel-table td {
                    vertical-align: top;
                    box-sizing: border-box;
                  }
                  .guest-excel-table .bs-grid > *,
                  .guest-excel-table .grid > * {
                    min-width: 0;
                  }
                  .guest-excel-table .select2-container {
                    width: 100% !important;
                    max-width: 100% !important;
                    min-width: 0 !important;
                  }
                  .guest-excel-table .select2-selection__rendered {
                    overflow: hidden;
                    text-overflow: ellipsis;
                    white-space: nowrap;
                  }
                </style>
                <div class="overflow-x-auto w-100">
                  <table class="guest-excel-table pms-text-xs">
                    <thead>
                      <tr>
                        <th class="text-center" style="width: 44px;">SL</th>
                        <th style="width: 180px;">Name *</th>
                        <th style="width: 180px;">Mobile / Email</th>
                        <th style="width: 200px;">Address / Nationality / City</th>
                        <th style="width: 220px;">Room Cat. / Floor / No.</th>
                        <th style="width: 100px;">Tariff (₹)</th>
                        <th style="width: 226px;">ID Type / Number / QR</th>
                        <th style="width: 200px;">Make / Has Priv.</th>
                        <th style="width: 180px;">Has GST</th>
                        <th class="text-center" style="width: 56px;">Action</th>
                      </tr>
                    </thead>
                    <tbody id="guests-container">
                      <tr class="guest-block section-guest-details pms-hover-bg-slate-50-70">
                        <td class="guest-sl-cell text-center font-monospace fw-bold pms-text-slate-700">1</td>
                        <td>
                          <div class="pms-space-y-1-5 w-100 pms-min-w-0">
                            <select name="title_id" class="pms-select-title pms-input-field w-100 fw-semibold">
                              @foreach($titles ?? \App\Models\Title::where('status', 'Active')->get() as $t)
                                <option value="{{ $t->id }}">{{ $t->name }}</option>
                              @endforeach
                            </select>
                            <input type="text" name="guest_name" class="guest-name-input pms-input-field w-100" placeholder="Guest Name" required>
                          </div>
                        </td>
                        <td>
                          <div class="pms-space-y-1-5 w-100 pms-min-w-0">
                            <input type="text" name="mobile" class="guest-mobile-input pms-input-field w-100 font-monospace" placeholder="+91 9876543210">
                            <input type="email" name="email" class="guest-email-input pms-input-field w-100" placeholder="guest@email.com">
                          </div>
                        </td>
                        <td>
                          <div class="pms-space-y-1-5 w-100 pms-min-w-0">
                            <input type="text" name="guest_address" class="guest-address-input pms-input-field w-100" placeholder="Address">
                            <div class="bs-grid pms-grid-cols-2 pms-gap-1-5">
                              <select name="nationality_id" class="pms-select-nationality pms-input-field w-100 fw-semibold">
                                @foreach($nationalities ?? \App\Models\Nationality::where('status', 'Active')->get() as $nat)
                                  <option value="{{ $nat->id }}">{{ $nat->name }}</option>
                                @endforeach
                              </select>
                              <input type="text" name="city" class="guest-city-input pms-input-field w-100" placeholder="City">
                            </div>
                          </div>
                        </td>
                        <td>
                          <div class="pms-space-y-1-5 w-100 pms-min-w-0">
                            <div class="bs-grid pms-grid-cols-2 pms-gap-1-5">
                              <select name="category_id" class="select-room-category pms-table-searchable pms-input-field w-100 fw-semibold" onchange="onCategoryChange(this)">
                                <option value="">Category</option>
                                @foreach($layoutRoomCategories as $cat)
                                  <option value="{{ $cat->id }}" data-category-name="{{ $cat->name }}">{{ $cat->name }}</option>
                                @endforeach
                              </select>
                              <select name="floor_id" class="select-room-floor pms-table-searchable pms-input-field w-100 fw-semibold" onchange="onFloorChange(this)">
                                <option value="">Floor</option>
                                @foreach($floors ?? \App\Models\Floor::where('status', 'Active')->orderBy('floor', 'asc')->get() as $fl)
                                  <option value="{{ $fl->id }}" data-floor-no="{{ $fl->floor }}">Floor {{ $fl->floor }}</option>
                                @endforeach
                              </select>
                            </div>
                            <div class="room-assignment-grid pms-space-y-1">
                              <select name="room_id" class="select-room-no pms-table-searchable pms-input-field w-100 fw-bold pms-text-slate-900" onchange="onRoomChange(this)">
                                <option value="" data-rate="0">Select Room</option>
                                @foreach($rackRooms ?? [] as $rm)
                                  <option value="{{ $rm['id'] ?? $rm['room'] }}" data-room-no="{{ $rm['room'] }}" data-rate="{{ $rm['rate'] }}" data-bedding="{{ $rm['bedding'] ?? 'King Size Master (72x78)' }}" data-max-adults="{{ $rm['max_adults'] ?? 2 }}" data-max-children="{{ $rm['max_children'] ?? 1 }}" data-max-pax="{{ $rm['max_pax'] ?? 3 }}" data-plan-id="{{ $rm['plan_id'] ?? '' }}" data-plan-name="{{ $rm['plan_name'] ?? '' }}" data-plan-price="{{ $rm['plan_price'] ?? 0 }}">{{ $rm['room'] }} ({{ $rm['type'] }})</option>
                                @endforeach
                              </select>
                              <div class="room-conflict-alert-box d-none pms-text-10px pms-text-red-700 fw-bold">
                                <span class="conflict-message-text"></span>
                              </div>
                              <div class="unassigned-room-notice d-none pms-text-10px pms-text-amber-800 fw-bold">
                                <span>Unassigned</span>
                                <button type="button" class="btn-assign-room-toggle text-decoration-underline pms-text-indigo-700 bg-transparent border-0 pms-cursor-pointer" onclick="toggleRoomAssignmentRow(this)">Choose</button>
                              </div>
                              <div class="room-capacity-banner d-none pms-text-10px pms-text-indigo-700 fw-semibold">
                                <span class="bedding-name-text"></span>
                                <span class="max-pax-count"></span>
                                <span class="max-adults-count"></span>
                                <span class="max-children-count"></span>
                                <span class="room-rate-text"></span>
                              </div>
                            </div>
                            <div class="same-room-checkbox-wrapper d-none">
                              <label class="d-inline-flex align-items-center gap-1 pms-text-10px fw-bold pms-text-indigo-700 pms-cursor-pointer">
                                <input type="checkbox" class="chk-same-room pms-accent-indigo-600" onchange="toggleSameRoom(this)">
                                <span>Same Room</span>
                              </label>
                            </div>
                          </div>
                        </td>
                        <td>
                          <input type="number" name="custom_room_rate" class="custom-room-rate-input pms-input-field w-100 font-monospace fw-bold pms-text-emerald-700" min="0" step="any" placeholder="0" oninput="onCustomRoomRateChange(this)">
                        </td>
                        <td>
                          <div class="d-flex align-items-center pms-gap-1-5 w-100 pms-min-w-0">
                            <div class="pms-space-y-1-5 pms-flex-1 pms-min-w-0">
                              <select name="id_card_type_id" class="pms-select-idtype pms-table-searchable pms-input-field w-100 fw-semibold">
                                <option value="">ID Type</option>
                                @foreach($idCardTypes ?? \App\Models\IdCardType::where('status', 'Active')->get() as $idc)
                                  <option value="{{ $idc->id }}">{{ $idc->name }}</option>
                                @endforeach
                              </select>
                              <input type="text" name="id_card_number" class="guest-id-number pms-input-field w-100 font-monospace" placeholder="Card #">
                            </div>
                            <button type="button" onclick="focusGuestQrPass(this)" class="p-1 rounded-2 pms-bg-indigo-50 pms-hover-bg-indigo-100 border pms-border-indigo-200 pms-text-indigo-700 pms-text-9px fw-bold pms-cursor-pointer d-inline-flex flex-column align-items-center pms-gap-0-5 flex-shrink-0" title="Click to Enlarge / Scan QR &amp; Upload ID Proof">
                              <img class="guest-row-qr-thumb pms-w-11 pms-h-11 rounded-1 bg-white border pms-border-slate-200 pms-object-contain" src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=Guest" alt="QR">
                              <span>Scan QR</span>
                            </button>
                          </div>
                        </td>
                        <td>
                          <div class="privilege-checkbox-container pms-space-y-1" style="display:flex; flex-direction:column; align-items:flex-start; gap:4px;">
                            <label class="d-inline-flex align-items-center gap-1 fw-bold pms-text-11px pms-text-emerald-800 pms-cursor-pointer text-nowrap">
                              <input type="checkbox" class="chk-privilege pms-accent-emerald-600 pms-cursor-pointer" onchange="togglePrivilegeInput(this)">
                              <span class="privilege-label-text">Privilege</span>
                            </label>
                            <span class="privilege-badge-text d-none"></span>
                            <div class="privilege-input-container pms-space-y-1-5 w-100 pms-min-w-0" style="display:none;">
                              <div class="d-flex align-items-center pms-gap-1-5 w-100">
                                <input type="text" name="privilege_card_no" data-mode="make" class="privilege-card-input pms-input-field pms-flex-1 pms-min-w-0 font-monospace text-uppercase pms-text-11px" placeholder="Card #" oninput="handlePrivilegeCodeInput(this)">
                                <button type="button" class="privilege-apply-btn d-none pms-h-34px pms-px-2-5 rounded-1 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-11px fw-bold pms-cursor-pointer flex-shrink-0 d-inline-flex align-items-center justify-content-center border-0" onclick="lookupPrivilegeCard(this)">Go</button>
                              </div>
                              <div class="bs-grid pms-grid-cols-2 gap-1 pms-pt-0-5">
                                <div class="pms-bg-indigo-50-70 border pms-border-indigo-200 rounded-1 p-1 pms-min-w-0">
                                  <div class="pms-text-9px fw-bolder pms-text-indigo-800 text-uppercase pms-mb-0-5 text-truncate">Room Disc.</div>
                                  <div class="pms-space-y-1">
                                    <select name="privilege_room_discount_type" class="priv-room-disc-type pms-input-field w-100 pms-px-1-5 pms-text-11px fw-bold" onchange="onPrivilegeDiscountChange(this)">
                                      <option value="percentage">%</option>
                                      <option value="amount">₹</option>
                                    </select>
                                    <input type="number" name="privilege_room_discount_value" min="0" step="any" value="0" class="priv-room-disc-val pms-input-field w-100 font-monospace pms-text-11px" oninput="onPrivilegeDiscountChange(this)">
                                  </div>
                                </div>
                                <div class="pms-bg-rose-50-70 border pms-border-rose-200 rounded-1 p-1 pms-min-w-0">
                                  <div class="pms-text-9px fw-bolder pms-text-rose-800 text-uppercase pms-mb-0-5 text-truncate">Food (POS)</div>
                                  <div class="pms-space-y-1">
                                    <select name="privilege_food_discount_type" class="priv-food-disc-type pms-input-field w-100 pms-px-1-5 pms-text-11px fw-bold">
                                      <option value="percentage">%</option>
                                      <option value="amount">₹</option>
                                    </select>
                                    <input type="number" name="privilege_food_discount_value" min="0" step="any" value="0" class="priv-food-disc-val pms-input-field w-100 font-monospace pms-text-11px">
                                  </div>
                                </div>
                              </div>
                              <div class="privilege-status-msg pms-text-10px fw-semibold lh-sm d-none"></div>
                            </div>
                          </div>
                        </td>
                        <td>
                          <div class="pms-space-y-1 w-100 pms-min-w-0">
                            <label class="d-inline-flex align-items-center gap-1 fw-bold pms-text-11px pms-text-indigo-800 pms-cursor-pointer text-nowrap">
                              <input type="checkbox" name="has_gst" class="chk-has-gst guest-gst-checkbox pms-accent-indigo-600 pms-cursor-pointer" onchange="toggleHasGstInput(this)">
                              <span>GST</span>
                            </label>
                            <div class="gst-fields-container pms-space-y-1 w-100 pms-min-w-0" style="display:none;">
                              <input type="text" name="company_gst" class="guest-company-gst pms-input-field w-100 font-monospace text-uppercase" placeholder="GSTIN">
                              <input type="text" name="company_name" class="guest-company-name pms-input-field w-100" placeholder="Company Name">
                              <input type="text" name="company_address" class="guest-company-address pms-input-field w-100" placeholder="Company Address">
                            </div>
                          </div>
                        </td>
                        <td class="guest-action-cell text-center">
                          <span class="pms-text-slate-300 pms-text-xs">-</span>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>


            </div>

            <!-- Right Column: Meal Plan, Billing & Settlement (20%) -->
            <div class="bg-white pms-p-3-5 rounded-3 border pms-border-slate-200 shadow-sm d-flex flex-column pms-gap-3 w-100 pms-min-w-0">

              <!-- Hidden token and uploaded documents JSON storage for submission -->
              <input type="hidden" name="guest_upload_token" id="reserve-guest-upload-token" value="">
              <input type="hidden" name="uploaded_documents" id="reserve-uploaded-documents" value="[]">
              
              <!-- Payment & Advance Collection Section -->
              <div class="pt-1 d-flex flex-column pms-gap-3">
                
                <!-- Top Billing Row: Meal Plan, Extra Services, Tariff Summary (auto-fit responsive) -->
                <div class="bs-grid pms-gap-3 align-items-start" style="grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));">
                  <!-- Plan Searchable Dropdown -->
                  <div class="pms-bg-slate-50-70 border pms-border-slate-200 rounded-3 pms-p-2-5">
                    <label class="d-flex align-items-center justify-content-between pms-text-10px fw-bolder pms-mb-1-5 pms-text-slate-500 text-uppercase pms-tracking-wider">
                      <span><i class="fa-solid fa-list-check pms-text-indigo-500 me-1"></i> Meal Plan</span>
                      <span class="pms-text-9px fw-bold pms-text-indigo-600 pms-normal-case"><i class="fa-solid fa-magnifying-glass"></i> Searchable</span>
                    </label>
                    <select name="plan_id" id="plan-id-select" onchange="calculateReservationBilling()" class="pms-input-field w-100 fw-bold">
                      <option value="" data-price="0">-- Select Meal Plan --</option>
                      @foreach($plans ?? \App\Models\Plan::where('status', 'Active')->get() as $p)
                        <option value="{{ $p->id }}" data-price="{{ (float)($p->price ?? 0) }}" data-name="{{ $p->plan_name }}">{{ $p->plan_name }}{{ (float)($p->price ?? 0) > 0 ? ' (₹' . number_format($p->price, 2) . ')' : '' }}</option>
                      @endforeach
                    </select>
                  </div>

                  <!-- Add Extra Services (Searchable Multi-Add) -->
                  <div id="arrival-extra-services-section" class="pms-bg-emerald-50-40 border pms-border-emerald-200-80 rounded-3 pms-p-2-5 pms-space-y-2">
                    <label class="d-flex align-items-center justify-content-between pms-text-10px fw-bolder pms-text-emerald-800 text-uppercase pms-tracking-wider">
                      <span><i class="fa-solid fa-bell-concierge pms-text-emerald-600 me-1"></i> Add Extra Services</span>
                      <span class="pms-text-9px fw-bold pms-text-emerald-700 pms-normal-case"><i class="fa-solid fa-magnifying-glass"></i> Searchable</span>
                    </label>
                    <select id="arrival-extra-service-select" class="pms-input-field w-100 pms-text-xs fw-semibold">
                      <option value="">-- Search &amp; Add Extra Service --</option>
                      @foreach(\App\Models\HotelService::where('status', 'Active')->orderBy('name')->get() as $hs)
                        <option value="{{ $hs->id }}"
                                data-name="{{ $hs->name }}"
                                data-code="{{ $hs->code }}"
                                data-price="{{ (float)($hs->price ?? 0) }}">
                          {{ $hs->name }}{{ $hs->code ? ' [' . $hs->code . ']' : '' }} — ₹{{ number_format((float)($hs->price ?? 0), 2) }}
                        </option>
                      @endforeach
                    </select>
                    <div id="arrival-extra-services-list" class="pms-space-y-1-5 d-none"></div>
                  </div>

                  <!-- Room Tariff & Meal/Extra Totals -->
                  <div class="d-flex flex-column gap-2">
                    <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-2 pms-p-2-5">
                      <div class="d-flex justify-content-between align-items-center pms-mb-0-5 pms-text-9px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wide">
                        <span>Room Tariff</span>
                        <span id="calc-nights-rate-label" class="font-monospace pms-text-slate-600">₹ 0 x 1 Night</span>
                      </div>
                      <div class="d-flex justify-content-between align-items-baseline">
                        <span class="pms-text-xs fw-bold pms-text-slate-800">Total Room Tariff:</span>
                        <span id="calc-gross-display" class="pms-text-sm fw-bolder pms-text-slate-900 font-monospace">₹ 0.00</span>
                      </div>
                      <input type="hidden" name="total_amount" id="calc-total-amount" value="0">
                    </div>

                    <div id="calc-meal-plan-card" class="d-none pms-bg-amber-50-70 border pms-border-amber-200 rounded-2 pms-p-2-5 pms-transition-all">
                      <div class="d-flex justify-content-between align-items-center pms-mb-0-5 pms-text-9px fw-bolder pms-text-amber-800 text-uppercase pms-tracking-wide">
                        <span class="d-flex align-items-center gap-1"><i class="fa-solid fa-utensils pms-text-amber-600"></i> <span id="calc-meal-plan-name">Meal Plan</span></span>
                        <span id="calc-meal-plan-rate-label" class="font-monospace pms-text-amber-700">₹ 0.00 x 1 Night</span>
                      </div>
                      <div class="d-flex justify-content-between align-items-baseline">
                        <span class="pms-text-xs fw-bold pms-text-amber-900">Meal Plan Total:</span>
                        <span id="calc-meal-plan-display" class="pms-text-xs fw-bolder pms-text-amber-800 font-monospace">+ ₹ 0.00</span>
                      </div>
                      <input type="hidden" name="meal_plan_amount" id="calc-meal-plan-amount" value="0">
                    </div>

                    <div id="calc-arrival-extra-services-card" class="d-none pms-bg-emerald-50-70 border pms-border-emerald-200 rounded-2 pms-p-2-5 pms-transition-all">
                      <div class="d-flex justify-content-between align-items-baseline">
                        <span class="pms-text-xs fw-bold pms-text-emerald-900"><i class="fa-solid fa-bell-concierge pms-text-emerald-600 me-1"></i> Extra Services (<span id="calc-arrival-extra-count">0</span>):</span>
                        <span id="calc-arrival-extra-services-display" class="pms-text-xs fw-bolder pms-text-emerald-700 font-monospace">+ ₹ 0.00</span>
                      </div>
                    </div>

                    <div id="calc-combined-gross-card" class="d-none pms-bg-slate-100 border pms-border-slate-200 rounded-2 p-2">
                      <div class="d-flex justify-content-between align-items-baseline">
                        <span class="pms-text-10px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider">Gross Total (Room + Meals):</span>
                        <span id="calc-combined-gross-display" class="pms-text-xs fw-bolder pms-text-slate-900 font-monospace">₹ 0.00</span>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Dynamic Calculation & Billing Breakdown Panel (Auto-fit responsive row wrapping) -->
                <div id="payment-details-container" class="bs-grid pms-gap-3 align-items-start" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));">

                  <!-- Discount Configuration Panel -->
                  <div class="bg-white border pms-border-slate-200 rounded-2 pms-p-2-5">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <label class="d-block pms-text-10px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider m-0">
                        <i class="fa-solid fa-tags pms-text-indigo-500 me-1"></i> Discount
                      </label>
                      <span id="calc-discount-val-label" class="pms-text-xs fw-bolder pms-text-emerald-700 font-monospace">- ₹ 0.00</span>
                    </div>

                    <!-- Discount Type Radio Selector -->
                    <div class="d-flex gap-2 mb-2">
                      <label id="discount-type-pct-label" class="pms-flex-1 d-flex align-items-center justify-content-center pms-gap-1-5 pms-p-1-5 pms-bg-indigo-50 border pms-border-indigo-400 rounded-1 pms-text-11px fw-bold pms-text-indigo-700 pms-cursor-pointer user-select-none">
                        <input type="radio" name="discount_type" value="percentage" checked onchange="onDiscountTypeChange(this.value)" class="pms-accent-indigo-600 m-0 pms-w-3-5 pms-h-3-5">
                        <span>%</span>
                      </label>
                      <label id="discount-type-amt-label" class="pms-flex-1 d-flex align-items-center justify-content-center pms-gap-1-5 pms-p-1-5 bg-white border pms-border-slate-300 rounded-1 pms-text-11px fw-bold pms-text-slate-600 pms-cursor-pointer user-select-none">
                        <input type="radio" name="discount_type" value="amount" onchange="onDiscountTypeChange(this.value)" class="pms-accent-indigo-600 m-0 pms-w-3-5 pms-h-3-5">
                        <span>₹</span>
                      </label>
                    </div>

                    <!-- Percentage Input Box -->
                    <div id="disc-percentage-input-wrapper">
                      <div class="position-relative">
                        <input type="number" name="discount_percentage" id="calc-discount-percentage" oninput="calculateReservationBilling()" min="0" max="100" step="any" value="0" class="pms-input-field w-100 font-monospace pms-pr-7" placeholder="Discount % (e.g. 10)">
                        <span class="position-absolute pms-right-2-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-xs fw-bolder pms-text-slate-400 pe-none">%</span>
                      </div>
                    </div>

                    <!-- Amount Input Box -->
                    <div id="disc-amount-input-wrapper" class="d-none">
                      <div class="position-relative">
                        <span class="position-absolute pms-top-1-2 pms-neg-translate-y-1-2 pms-text-xs fw-bolder pms-text-slate-400 pe-none" style="left: 11px;">₹</span>
                        <input type="number" name="discount_amount" id="calc-discount-amount" oninput="calculateReservationBilling()" min="0" step="any" value="0" class="pms-input-field w-100 font-monospace" style="padding-left: 28px;" placeholder="Amount in ₹ (e.g. 500)">
                      </div>
                    </div>

                    <!-- Corporate Pre-fill Notice Note -->
                    <div id="company-discount-applied-text" class="d-none pms-text-10px fw-bold pms-text-emerald-700 pms-mt-1-5 align-items-center gap-1">
                      <i class="fa-solid fa-building-circle-check"></i> <span id="company-discount-note">Corporate discount auto-applied</span>
                    </div>
                  </div>

                  <!-- GST / Tax Configuration Panel -->
                  <div class="bg-white border pms-border-slate-200 rounded-2 pms-p-2-5">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <label class="d-block pms-text-10px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider m-0">
                        <i class="fa-solid fa-receipt pms-text-indigo-500 me-1"></i> GST / Tax
                      </label>
                      <span id="calc-gst-val-label" class="pms-text-xs fw-bolder pms-text-indigo-700 font-monospace">+ ₹ 0.00 (0%)</span>
                    </div>

                    <!-- GST Type Radio Selector -->
                    <div class="d-flex gap-2 mb-2">
                      <label id="gst-type-inc-label" class="pms-flex-1 d-flex align-items-center justify-content-center pms-gap-1-5 pms-p-1-5 bg-white border pms-border-slate-300 rounded-1 pms-text-11px fw-bold pms-text-slate-600 pms-cursor-pointer user-select-none">
                        <input type="radio" name="gst_type" value="inclusive" onchange="onGstTypeChange(this.value)" class="pms-accent-indigo-600 m-0 pms-w-3-5 pms-h-3-5">
                        <span>Inc. GST</span>
                      </label>
                      <label id="gst-type-excl-label" class="pms-flex-1 d-flex align-items-center justify-content-center pms-gap-1-5 pms-p-1-5 pms-bg-indigo-50 border pms-border-indigo-400 rounded-1 pms-text-11px fw-bold pms-text-indigo-700 pms-cursor-pointer user-select-none">
                        <input type="radio" name="gst_type" value="exclusive" checked onchange="onGstTypeChange(this.value)" class="pms-accent-indigo-600 m-0 pms-w-3-5 pms-h-3-5">
                        <span>Excl. GST</span>
                      </label>
                    </div>

                    @php
                      $defaultRoomGst = (float)\App\Models\AppSetting::get('default_gst_room', 12.00);
                    @endphp
                    <div>
                      <select name="gst_percentage_id" id="calc-gst-rate" onchange="calculateReservationBilling()" class="pms-input-field w-100 font-monospace fw-bold pms-cursor-pointer">
                        <option value="" data-rate="0" {{ $defaultRoomGst == 0 ? 'selected' : '' }}>0% (No GST / Exempted)</option>
                        @foreach($gstPercentages ?? \App\Models\GstPercentage::where('status', 'Active')->orderBy('gst_percentage', 'asc')->get() as $gst)
                          @if((float)$gst->gst_percentage > 0)
                            <option value="{{ $gst->id }}" data-rate="{{ (float)$gst->gst_percentage }}" {{ (float)$gst->gst_percentage == $defaultRoomGst ? 'selected' : '' }}>
                              {{ rtrim(rtrim(number_format($gst->gst_percentage, 2), '0'), '.') }}% GST
                            </option>
                          @endif
                        @endforeach
                      </select>
                    </div>

                    <input type="hidden" name="gst_percentage" id="calc-gst-percentage" value="0">
                    <input type="hidden" name="gst_amount" id="calc-gst-amount" value="0">
                  </div>

                  <!-- Payable + Advance + Payment Type -->
                  <div class="pms-bg-slate-50-70 border pms-border-slate-200 rounded-2 pms-p-2-5 d-flex flex-column gap-2">
                    <div class="pms-bg-linear-to-r pms-from-indigo-50 pms-to-emerald-50 border pms-border-indigo-200 rounded-2 p-2 d-flex justify-content-between align-items-center">
                      <span class="pms-text-10px fw-bolder pms-text-indigo-700 text-uppercase pms-tracking-wider">Payable Amount:</span>
                      <span id="calc-payable-display" class="pms-text-sm fw-bolder pms-text-indigo-800 font-monospace">₹ 0.00</span>
                      <input type="hidden" name="payable_amount" id="calc-payable-amount" value="0">
                    </div>

                    <div class="bs-grid pms-grid-cols-2 gap-2">
                      <div>
                        <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-500 text-uppercase pms-tracking-wider">Advance (₹)</label>
                        <input type="number" name="advance_amount" id="payment-advance-amount" oninput="calculateReservationBilling()" min="0" step="any" class="pms-input-field w-100 font-monospace fw-bold" placeholder="0.00">
                      </div>
                      <div>
                        <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-500 text-uppercase pms-tracking-wider">Payment Type</label>
                        <select name="payment_mode_id" id="payment-type-select" onchange="togglePaymentFields(this)" class="pms-input-field w-100 fw-bold">
                          <option value="None" selected>None</option>
                          @foreach($paymentModes ?? \App\Models\PaymentMode::where('status', 'Active')->get() as $pm)
                            <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                          @endforeach
                        </select>
                      </div>
                    </div>
                  </div>

                  <!-- Balance + Remarks + Company Food Trackers -->
                  <div class="pms-bg-slate-50-70 border pms-border-slate-200 rounded-2 pms-p-2-5 d-flex flex-column gap-2">
                    <div id="calc-balance-box" class="bg-white border pms-border-slate-200 rounded-2 p-2 d-flex justify-content-between align-items-center">
                      <span class="pms-text-10px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider">Remaining Amount:</span>
                      <span id="calc-balance-display" class="pms-text-sm fw-bolder pms-text-slate-800 font-monospace">₹ 0.00</span>
                      <input type="hidden" name="balance" id="calc-balance-amount" value="0">
                    </div>

                    <div>
                      <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-500 text-uppercase pms-tracking-wider">Remarks</label>
                      <input type="text" name="payment_remarks" id="payment-remarks" class="pms-input-field w-100" placeholder="Transaction ID, UPI Ref, or Notes">
                    </div>

                    <!-- Company Restaurant Food Discount Section (Active when Company selected) -->
                    <div id="company-food-discount-card" class="d-none pms-bg-rose-50-70 border pms-border-rose-300 rounded-2 p-2">
                      <div class="d-flex justify-content-between align-items-center pms-mb-0-5">
                        <label class="d-block pms-text-10px fw-bolder pms-text-rose-800 text-uppercase pms-tracking-wider m-0">
                          <i class="fa-solid fa-utensils pms-text-rose-600 me-1"></i> Food Discount
                        </label>
                        <span id="company-food-discount-badge" class="pms-text-xs fw-bolder pms-text-rose-700 font-monospace">0%</span>
                      </div>
                      <strong id="company-food-discount-summary-text" class="pms-text-10px pms-text-rose-700 fw-bold">Auto-applied in POS</strong>
                    </div>

                    <!-- Company Food Allowance Card (Tracking) -->
                    <div id="calc-food-advance-card" class="d-none pms-bg-emerald-50 border pms-border-emerald-300 rounded-2 p-2 d-flex justify-content-between align-items-center">
                      <div class="d-flex align-items-center pms-gap-1-5">
                        <span class="pms-w-2 pms-h-2 rounded-pill pms-bg-emerald-500 flex-shrink-0"></span>
                        <span class="pms-text-10px fw-bolder pms-text-emerald-800 text-uppercase pms-tracking-wider">Food Allowance:</span>
                      </div>
                      <span id="calc-food-advance-display" class="pms-text-xs fw-bolder pms-text-emerald-800 font-monospace">₹ 0.00</span>
                    </div>
                  </div>

                </div>

              </div>
              
              <div class="w-100 pms-pt-3 border-top pms-border-slate-100 d-flex flex-wrap align-items-center justify-content-end pms-gap-2-5">
                <button type="button" class="btn-ui-secondary pms-px-5 pms-h-10 justify-content-center pms-text-xs fw-bold rounded-3" onclick="if(document.getElementById('reserve-page-container')){ window.location.href = (document.getElementById('reserve-booking-mode')?.value === 'arrival') ? '{{ route('frontoffice.arrivals') }}' : '{{ route('frontoffice.reserve') }}'; } else { closeModal('reserve-modal'); }">
                  Cancel
                </button>
                <button type="submit" id="reserve-submit-btn" class="btn-ui-success px-4 pms-h-10 justify-content-center pms-text-xs fw-bolder rounded-3 shadow">
                  @if(($mode ?? 'arrival') === 'arrival')
                    <i class="fa-solid fa-calendar-check"></i> Booking Reservation
                  @else
                    <i class="fa-solid fa-key"></i> Complete Check-In
                  @endif
                </button>
              </div>
            </div>

          </div>
        </form>

        <!-- Guest QR & Mobile KYC Modal (Opened from Table QR Column) -->
        <div id="guest-qr-modal" class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 d-none align-items-center justify-content-center p-3" onclick="if(event.target === this) closeGuestQrModal()">
          <div class="bg-white w-100 pms-max-w-sm rounded-4 shadow-lg border pms-border-slate-200 overflow-hidden p-3 pms-space-y-3">
            <div class="d-flex align-items-center justify-content-between border-bottom pms-border-slate-100 pms-pb-2-5">
              <span class="pms-text-xs fw-bolder pms-text-indigo-600 text-uppercase pms-tracking-wider d-flex align-items-center gap-2">
                <i class="fa-solid fa-qrcode"></i> Digital Pass &amp; Mobile KYC
              </span>
              <div class="d-flex align-items-center gap-2">
                <span id="qr-live-status-pill" class="pms-text-10px fw-bold pms-text-emerald-700 pms-bg-emerald-100-80 px-2 pms-py-0-5 rounded-pill d-inline-flex align-items-center gap-1">
                  <i class="fa-solid fa-circle-check"></i> Live Ready
                </span>
                <button type="button" onclick="closeGuestQrModal()" class="pms-w-7 pms-h-7 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-600 d-flex align-items-center justify-content-center pms-cursor-pointer border-0">&times;</button>
              </div>
            </div>

            <!-- Guest QR Pass Card -->
            <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-3 position-relative" id="guest-qr-pass-card">
              <div class="d-flex justify-content-between align-items-center pms-mb-1-5">
                <span class="d-inline-flex align-items-center gap-1 pms-text-10px fw-bold pms-text-indigo-700 pms-bg-indigo-100 px-2 pms-py-0-5 rounded-1 text-uppercase pms-tracking-wide">
                  <i class="fa-solid fa-user"></i> <span id="pass-guest-badge">Guest #1</span>
                </span>
                <span id="qr-timer-badge" class="pms-text-10px font-monospace fw-bold pms-text-amber-700 pms-bg-amber-100-80 px-2 pms-py-0-5 rounded-1 d-flex align-items-center gap-1">
                  <i class="fa-regular fa-clock"></i> <span id="qr-countdown-text">05:00</span>
                </span>
              </div>

              <div class="pms-text-xs fw-bold pms-text-slate-800 lh-sm" id="pass-guest-name-text">Guest</div>
              <div class="pms-text-11px pms-text-slate-500 font-monospace fw-semibold pms-mt-0-5 d-flex align-items-center gap-1">
                <i class="fa-solid fa-phone pms-text-9px pms-text-indigo-500"></i> <span id="pass-guest-mobile-text">-</span>
              </div>

              <div class="bg-white border pms-border-dashed pms-border-slate-300 rounded-2 pms-p-3 mt-2 d-flex flex-column align-items-center justify-content-center position-relative">
                <div class="position-relative pms-w-52 pms-h-52 d-flex align-items-center justify-content-center">
                  <img id="guest-qr-image" src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=Initializing" alt="Scan QR" class="pms-w-52 pms-h-52 rounded-1 d-block">
                  <div id="qr-expired-overlay" class="position-absolute pms-inset-0 pms-bg-white-95 rounded-1 d-flex flex-column align-items-center justify-content-center text-center p-2 d-none">
                    <i class="fa-solid fa-triangle-exclamation pms-text-amber-500 pms-text-lg mb-1"></i>
                    <div class="pms-text-10px fw-bolder pms-text-slate-800 lh-sm">Link Expired</div>
                    <button type="button" onclick="regenerateGuestQrSession()" class="mt-1 pms-text-9px pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white fw-bold py-1 px-2 rounded-1 pms-cursor-pointer">
                      <i class="fa-solid fa-rotate-right"></i> Refresh QR
                    </button>
                  </div>
                </div>
                <div class="pms-text-9px fw-bold pms-text-slate-500 mt-2 d-flex align-items-center gap-1 text-center">
                  <i class="fa-solid fa-camera pms-text-indigo-600"></i> Scan to open mobile camera &amp; upload KYC
                </div>
              </div>

              <div class="d-flex align-items-center pms-gap-1-5 mt-2">
                <button type="button" onclick="copyGuestUploadLink()" class="pms-flex-1 pms-py-1-5 px-2 pms-text-10px fw-bold bg-white pms-hover-bg-slate-100 border pms-border-slate-200 pms-text-slate-700 rounded-2 d-flex align-items-center justify-content-center gap-1 pms-cursor-pointer">
                  <i class="fa-regular fa-copy"></i> Copy Link
                </button>
                <button type="button" onclick="regenerateGuestQrSession()" class="pms-py-1-5 px-2 pms-text-10px fw-bold pms-bg-indigo-50 pms-hover-bg-indigo-100 border pms-border-indigo-200 pms-text-indigo-700 rounded-2 d-flex align-items-center justify-content-center gap-1 pms-cursor-pointer">
                  <i class="fa-solid fa-rotate"></i> Regenerate
                </button>
              </div>
            </div>

            <!-- Uploaded KYC Documents Preview Gallery -->
            <div id="guest-uploaded-docs-section" class="border pms-border-emerald-200 rounded-3 pms-p-3 pms-bg-emerald-50-40 d-none">
              <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="pms-text-11px fw-bolder pms-text-emerald-800 text-uppercase pms-tracking-wide d-flex align-items-center pms-gap-1-5">
                  <i class="fa-solid fa-circle-check pms-text-emerald-600"></i> Uploaded Documents (<span id="uploaded-docs-count">0</span>)
                </span>
                <span class="pms-text-9px pms-text-emerald-700 fw-bold pms-bg-emerald-100 px-2 pms-py-0-5 rounded-pill">Auto-Attached</span>
              </div>
              <div id="guest-uploaded-docs-grid" class="bs-grid pms-grid-cols-3 gap-2"></div>
            </div>
          </div>
        </div>
