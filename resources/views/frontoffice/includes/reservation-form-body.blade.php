        <form id="reservation-form" onsubmit="handleReserve(event)" class="w-full m-0">
          @csrf
          <input type="hidden" name="booking_mode" id="reserve-booking-mode" value="">
          <!-- Dynamic Registration Type Pills -->
          <div class="flex flex-wrap gap-2 mb-4 p-2 bg-white border border-slate-200 rounded-xl shadow-2xs items-center">
            <span class="text-[10px] font-black text-slate-500 uppercase tracking-wider mr-1.5">Guest Type:</span>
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
              <label class="res-type-pill inline-flex items-center gap-1.5 font-bold cursor-pointer text-xs px-3 py-1.5 rounded-lg transition-all {{ $idx === 0 ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-transparent text-slate-600 border border-transparent hover:bg-slate-50' }}">
                <input type="radio" name="res_type" value="{{ $rt->id }}" data-slug="{{ $slug }}" data-registration-id="{{ $rt->id }}" data-type-name="{{ $rtName }}" {{ $idx === 0 ? 'checked' : '' }} onchange="toggleResType()" class="accent-indigo-600 m-0"> {{ $rtName }}
              </label>
            @empty
              <label class="res-type-pill inline-flex items-center gap-1.5 font-bold cursor-pointer text-xs px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200">
                <input type="radio" name="res_type" value="8" data-slug="new" data-registration-id="8" checked onchange="toggleResType()" class="accent-indigo-600 m-0"> New
              </label>
            @endforelse
          </div>

          <!-- Main Full-Width Stacked Layout (Left Section 100% + Billing Section Below 100%) -->
          <style>
            .reserve-split-layout { display: grid; grid-template-columns: minmax(0, 1fr); gap: 16px; width: 100%; align-items: start; }
          </style>
          <div class="reserve-split-layout">
            
            <!-- Left Column: Form Fields (80%) -->
            <div class="min-w-0 w-full flex flex-col gap-4">
              
              <!-- Top Row: Stay Schedule (100%, or 50% when Company selected) + Company Section (50%) -->
              <div id="reservation-and-company-row" class="flex flex-col lg:flex-row gap-4 w-full items-stretch">
              <!-- Reservation Meta Fields Card -->
              <div id="section-reservation-details" class="flex-1 min-w-0 w-full bg-white p-4 sm:p-5 border border-slate-200 rounded-xl shadow-2xs flex flex-col gap-4">
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div class="min-w-0">
                    <label class="block text-[10px] font-black mb-1.5 text-slate-500 uppercase tracking-wider">Reserve ID</label>
                    <input type="text" id="reserve-id-input" name="reserve_id" class="pms-input-field w-full font-mono font-bold text-indigo-600 bg-slate-50" value="{{ $nextReserveId ?? \App\Models\Guest::generateNextReserveId() }}" readonly>
                  </div>
                  <div class="min-w-0">
                    <label class="block text-[10px] font-black mb-1.5 text-slate-500 uppercase tracking-wider">Mode of Reserve</label>
                    <select name="reservation_mode_id" class="pms-input-field w-full font-semibold">
                      @foreach($reservationModes ?? \App\Models\ReservationMode::where('status', 'Active')->get() as $rm)
                        <option value="{{ $rm->id }}">{{ $rm->name }}</option>
                      @endforeach
                    </select>
                  </div>
                </div>

                <!-- Stay Schedule & Duration Box -->
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 sm:p-4">
                  <div class="flex flex-wrap justify-between items-center gap-2 mb-3">
                    <span class="text-xs font-black text-slate-700 uppercase tracking-wide flex items-center gap-2">
                      <i class="fa-solid fa-calendar-days text-indigo-600"></i> Stay Schedule & Duration
                    </span>
                    <div class="flex items-center gap-2">
                      <span id="reservation-status-badge" class="text-xs font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300 px-2.5 py-0.5 rounded-full inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-key"></i> Status: Checked In
                      </span>
                      <span id="stay-nights-badge" class="text-xs font-extrabold bg-indigo-100 text-indigo-800 px-2.5 py-0.5 rounded-full border border-indigo-200 inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-moon"></i> 1 Night Stay
                      </span>
                    </div>
                  </div>

                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @php
                      $activeCheckInDate = (!empty($selectedDate) && $selectedDate !== 'all') ? $selectedDate : ($fromDate ?? date('Y-m-d'));
                      $activeCheckOutDate = \Carbon\Carbon::parse($activeCheckInDate)->addDay()->toDateString();
                    @endphp
                    <!-- Check-In -->
                    <div class="bg-white border border-slate-200 rounded-lg p-2.5">
                      <label class="flex items-center gap-1.5 text-[10px] font-black text-indigo-600 mb-1.5 uppercase tracking-wide">
                        <i class="fa-solid fa-plane-arrival"></i> Check-in (Arrival)
                      </label>
                      <div class="flex gap-2 items-center min-w-0">
                        <input type="date" id="reserve-date-input" name="reserve_date" value="{{ $activeCheckInDate }}" min="{{ $activeCheckInDate }}" class="pms-input-field flex-1 min-w-0" onchange="onCheckInDateChange()">
                        <input type="time" id="reserve-time-input" name="reserve_time" class="pms-input-field w-28 shrink-0">
                      </div>
                    </div>

                    <!-- Check-Out -->
                    <div class="bg-white border border-slate-200 rounded-lg p-2.5">
                      <label class="flex items-center gap-1.5 text-[10px] font-black text-emerald-600 mb-1.5 uppercase tracking-wide">
                        <i class="fa-solid fa-plane-departure"></i> Check-out (Departure)
                      </label>
                      <div class="flex gap-2 items-center min-w-0">
                        <input type="date" id="checkout-date-input" name="checkout_date" value="{{ $activeCheckOutDate }}" min="{{ $activeCheckInDate }}" class="pms-input-field flex-1 min-w-0" onchange="onCheckOutDateChange()">
                        <input type="time" id="checkout-time-input" name="checkout_time" class="pms-input-field w-28 shrink-0" value="11:00">
                      </div>
                    </div>
                  </div>

                  <!-- Date Selection Conflict Alert -->
                  <div id="dates-conflict-alert" class="hidden mt-3 bg-red-50 border border-red-300 rounded-lg p-3 shadow-2xs">
                    <div class="flex items-center justify-between gap-2">
                      <div class="flex items-center gap-2 min-w-0 flex-1 text-red-700 text-xs font-bold">
                        <i class="fa-solid fa-triangle-exclamation text-red-600 shrink-0"></i>
                        <span id="dates-conflict-text" class="leading-snug"></span>
                      </div>
                      <span class="text-[10px] font-black bg-red-600 text-white px-2 py-0.5 rounded uppercase tracking-wider shrink-0">
                        Dates Conflict
                      </span>
                    </div>
                  </div>

                  <!-- Group / Multi-Room & Guest Count Quota -->
                  <div class="mt-3 pt-3 border-t border-slate-200/80 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    <div class="bg-white border border-slate-200 rounded-lg p-2.5">
                      <label for="reserve-requested-guests-input" class="flex items-center gap-1.5 text-[10px] font-black text-indigo-600 mb-1 uppercase tracking-wider">
                        <i class="fa-solid fa-users"></i> Total Guests
                      </label>
                      <input type="number" id="reserve-requested-guests-input" name="requested_guests" min="1" value="1"
                             oninput="onRequestedGuestsCountChange(event)" onchange="onRequestedGuestsCountChange(event)" onkeyup="onRequestedGuestsCountChange(event)"
                             class="pms-input-field w-full font-mono font-bold text-slate-900">
                    </div>

                    <div class="bg-white border border-slate-200 rounded-lg p-2.5">
                      <label for="reserve-requested-children-input" class="flex items-center gap-1.5 text-[10px] font-black text-amber-600 mb-1 uppercase tracking-wider">
                        <i class="fa-solid fa-child"></i> Total Child
                      </label>
                      <input type="number" id="reserve-requested-children-input" name="requested_children" min="0" value="0"
                             class="pms-input-field w-full font-mono font-bold text-amber-700">
                    </div>

                    <div class="bg-white border border-slate-200 rounded-lg p-2.5">
                      <label for="reserve-requested-rooms-input" class="flex items-center gap-1.5 text-[10px] font-black text-emerald-700 mb-1 uppercase tracking-wider">
                        <i class="fa-solid fa-bed"></i> Rooms Needed
                      </label>
                      <input type="number" id="reserve-requested-rooms-input" name="requested_rooms" min="1" value="1"
                             oninput="onRequestedRoomsCountChange()"
                             class="pms-input-field w-full font-mono font-bold text-emerald-800">
                    </div>
                  </div>

                  <!-- Quota Exceeded Error Box -->
                  <div id="rooms-quota-error-alert" class="hidden mt-2.5 bg-red-50 border border-red-300 rounded-lg p-3 shadow-2xs">
                    <div class="flex items-center gap-2 text-red-800 text-xs font-bold">
                      <i class="fa-solid fa-ban text-red-600 shrink-0"></i>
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
              <div id="section-regular-search-card" class="section-regular-search hidden flex-1 min-w-0 w-full p-4 bg-indigo-50/50 border border-dashed border-indigo-300 rounded-xl flex-col justify-between gap-3" style="display: none;">
                <div class="space-y-3">
                  <div class="flex items-center justify-between border-b border-indigo-200/70 pb-2">
                    <span class="text-xs font-black text-indigo-700 uppercase tracking-wider flex items-center gap-1.5">
                      <i class="fa-solid fa-user-check"></i> Regular Guest Search
                    </span>
                    <span class="text-[10px] font-bold text-indigo-600 bg-white border border-indigo-200 px-2 py-0.5 rounded-full">Search &amp; Add to Table</span>
                  </div>

                  <div>
                    <label class="block text-[10px] font-black mb-1 text-slate-600 uppercase tracking-wider">Filter by Company / GST Business</label>
                    <select class="regular-company-filter pms-input-field w-full">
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
                    <label class="block text-[10px] font-black mb-1 text-slate-600 uppercase tracking-wider">Search Regular Guest (Mobile / Name)</label>
                    <select class="regular-guest-select pms-input-field w-full">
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

                  <div class="regular-history-bar hidden p-2.5 bg-white border border-indigo-200 rounded-lg flex flex-wrap items-center justify-between gap-2">
                    <div class="regular-history-summary text-[11px] font-bold text-indigo-900 flex items-center gap-1.5">
                      <i class="fa-solid fa-clock-rotate-left text-indigo-600"></i>
                      <span>Select a guest to view history</span>
                    </div>
                    <button type="button" onclick="openRegularGuestHistoryFromBlock(this)" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold cursor-pointer">
                      <i class="fa-solid fa-history"></i> History
                    </button>
                  </div>
                </div>

                <div class="flex items-center gap-2 pt-2 border-t border-indigo-200/70">
                  <button type="button" onclick="addSearchedRegularGuestToTable()" class="flex-1 h-9 px-3 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold inline-flex items-center justify-center gap-1.5 cursor-pointer shadow-xs">
                    <i class="fa-solid fa-user-plus"></i> Add Guest to Table
                  </button>
                  <button type="button" onclick="clearRegularGuestPicker()" class="h-9 px-3 rounded-lg bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-xs font-bold cursor-pointer">
                    Clear
                  </button>
                </div>
              </div>

              <!-- Company Specific Fields (below Guest section, above Add Another Guest button) -->
              <div id="section-company-fields" class="hidden flex-1 min-w-0 w-full p-4 bg-emerald-50/50 border border-dashed border-emerald-400 rounded-xl">
                <div class="mb-3">
                  <label class="block text-[10px] font-black mb-1.5 text-emerald-700 uppercase tracking-wider"><i class="fa-solid fa-building"></i> Company Name</label>
                  <select name="company_id" id="company-select" class="pms-input-field w-full border-emerald-400 font-bold" onchange="toggleNewCompany(this)">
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
                    <option value="new" class="text-indigo-600 font-black">+ Register New Company</option>
                  </select>
                </div>
                <!-- Selected Company Details Preview -->
                <div id="selected-company-details-card" class="hidden mb-3 p-3 bg-white border border-emerald-300 rounded-xl text-xs space-y-1.5 shadow-2xs">
                  <div class="flex items-center justify-between gap-2 border-b border-emerald-100 pb-1.5">
                    <span class="font-extrabold text-emerald-900 flex items-center gap-1.5">
                      <i class="fa-solid fa-building text-emerald-600"></i>
                      <span id="sel-comp-name">-</span>
                    </span>
                    <span id="sel-comp-disc-badge" class="text-[10px] font-bold bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full"></span>
                  </div>
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-[11px] text-slate-600">
                    <div><span class="font-bold text-slate-500">GSTIN:</span> <span id="sel-comp-gstin" class="font-mono font-bold text-slate-800">-</span></div>
                    <div><span class="font-bold text-slate-500">Phone:</span> <span id="sel-comp-phone" class="font-mono font-semibold text-slate-800">-</span></div>
                  </div>
                  <div class="text-[11px] text-slate-600"><span class="font-bold text-slate-500">Address:</span> <span id="sel-comp-address">-</span></div>
                </div>
                <div id="new-company-details" class="hidden border-t border-emerald-200 pt-3">
                  <div class="mb-3">
                    <label class="block text-[10px] font-black mb-1.5 text-slate-500 uppercase tracking-wider">New Company Name</label>
                    <input type="text" name="new_company_name" class="pms-input-field w-full" placeholder="Full Corporate Entity Name">
                  </div>
                  <div class="mb-3">
                    <label class="block text-[10px] font-black mb-1.5 text-slate-500 uppercase tracking-wider">Company Address</label>
                    <input type="text" name="new_company_address" class="pms-input-field w-full" placeholder="Billing Address">
                  </div>
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                    <div>
                      <label class="block text-[10px] font-black mb-1.5 text-slate-500 uppercase tracking-wider">GSTIN</label>
                      <input type="text" name="new_company_gstin" class="pms-input-field w-full font-mono" placeholder="29ABCDE1234F1Z5">
                    </div>
                    <div>
                      <label class="block text-[10px] font-black mb-1.5 text-slate-500 uppercase tracking-wider">Corporate Phone</label>
                      <input type="text" name="new_company_phone" class="pms-input-field w-full" placeholder="Office / Mobile">
                    </div>
                  </div>
                  <!-- New Company Corporate Discount Configuration -->
                  <div class="p-3 bg-white border border-emerald-300 rounded-lg">
                    <label class="block text-[10px] font-black mb-1.5 text-emerald-700 uppercase tracking-wider">Corporate Discount Rate</label>
                    <div class="flex gap-4 items-center mb-2">
                      <label class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="radio" name="new_company_discount_type" value="percentage" checked onchange="toggleNewCompanyDiscountType(this.value)" class="accent-emerald-600">
                        <span>Percentage (%)</span>
                      </label>
                      <label class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="radio" name="new_company_discount_type" value="amount" onchange="toggleNewCompanyDiscountType(this.value)" class="accent-emerald-600">
                        <span>Amount (₹)</span>
                      </label>
                    </div>
                    <div id="new-company-disc-pct-wrap">
                      <input type="number" name="new_company_discount_pct" id="new-comp-disc-pct" oninput="calculateReservationBilling()" min="0" max="100" step="any" class="pms-input-field w-full" placeholder="Discount Percentage % (e.g. 10)">
                    </div>
                    <div id="new-company-disc-amt-wrap" class="hidden">
                      <input type="number" name="new_company_discount_amt" id="new-comp-disc-amt" oninput="calculateReservationBilling()" min="0" step="any" class="pms-input-field w-full" placeholder="Amount in ₹ (e.g. 500)">
                    </div>
                  </div>

                  <!-- New Company Restaurant Food Discount Configuration -->
                  <div class="mt-3 p-3 bg-white border border-emerald-300 rounded-lg">
                    <label class="block text-[10px] font-black mb-1.5 text-emerald-700 uppercase tracking-wider">Restaurant Food Discount Rate</label>
                    <div class="grid grid-cols-2 gap-2">
                      <div>
                        <select name="new_company_food_discount" id="new-comp-food-disc-type" onchange="toggleNewCompanyFoodDiscountType(this.value)" class="pms-input-field w-full text-xs font-bold">
                          <option value="percentage">Percentage (%)</option>
                          <option value="amount">Solid Amount (₹)</option>
                        </select>
                      </div>
                      <div>
                        <input type="number" name="new_company_food_value" id="new-comp-food-disc-val" oninput="onNewCompanyFoodDiscountChange()" min="0" step="any" class="pms-input-field w-full text-xs font-bold" placeholder="Value (e.g. 10)">
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Company Food Advance / Food Allowance -->
                <div class="mt-3 p-3 bg-white border border-emerald-300 rounded-lg">
                  <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-[10px] font-black text-emerald-800 uppercase tracking-wider">
                      <i class="fa-solid fa-utensils text-emerald-600 mr-1"></i> Food (Company Food Advance ₹)
                    </label>
                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 uppercase tracking-wider">Company Only</span>
                  </div>
                  <div class="relative">
                    <span class="absolute top-1/2 -translate-y-1/2 text-slate-400 font-bold text-xs pointer-events-none" style="left: 11px;">₹</span>
                    <input type="number" name="food_advance_amount" id="company-food-advance-input" min="0" step="any"
                      oninput="calculateReservationBilling()"
                      class="pms-input-field w-full font-bold text-emerald-700" style="padding-left: 28px;" placeholder="e.g. 500.00">
                  </div>
                  <p class="text-[10px] text-slate-500 mt-1.5 leading-tight">
                    <i class="fa-solid fa-circle-info text-emerald-600 mr-0.5"></i>
                    Pre-allocated company food budget. When food is ordered in POS, it deducts from this amount. Unspent amount is deducted (-₹) at settlement; food orders exceeding this limit attract GST 5% (CGST 2.5% + SGST 2.5%) on the excess amount.
                  </p>
                </div>

                <!-- Company Restaurant Food Discount Section -->
                <div class="mt-3 p-3 bg-white border border-rose-300 rounded-lg">
                  <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-[10px] font-black text-rose-800 uppercase tracking-wider">
                      <i class="fa-solid fa-utensils text-rose-600 mr-1"></i> Restaurant Food Discount
                    </label>
                    <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 uppercase tracking-wider">POS Food Discount</span>
                  </div>
                  <div class="grid grid-cols-2 gap-2">
                    <div>
                      <label class="block text-[9px] font-bold text-slate-500 uppercase mb-1">Discount Type (food_discount)</label>
                      <select name="food_discount" id="company-food-discount-select" class="pms-input-field w-full text-xs font-bold" onchange="onCompanyFoodDiscountChange()">
                        <option value="percentage">Percentage (%)</option>
                        <option value="amount">Solid Amount (₹)</option>
                      </select>
                    </div>
                    <div>
                      <label class="block text-[9px] font-bold text-slate-500 uppercase mb-1">Discount Value (food_value)</label>
                      <div class="relative">
                        <input type="number" name="food_value" id="company-food-value-input" min="0" step="any"
                          oninput="onCompanyFoodDiscountChange()"
                          class="pms-input-field w-full font-bold text-rose-700 pr-6" placeholder="0.00">
                        <span id="checkin-food-val-suffix" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 font-bold text-xs pointer-events-none">%</span>
                      </div>
                    </div>
                  </div>
                  <p class="text-[10px] text-slate-500 mt-1.5 leading-tight">
                    <i class="fa-solid fa-circle-info text-rose-600 mr-0.5"></i>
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
              <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                  <h4 class="text-xs font-black text-slate-900 uppercase tracking-wider m-0 flex items-center gap-2">
                    <i class="fa-solid fa-users text-indigo-600"></i> Guest Details
                  </h4>
                  <div class="flex items-center gap-2 flex-wrap">
                    <div class="inline-flex flex-wrap items-center gap-1.5 bg-white border border-slate-200 rounded-lg p-1">
                      <select id="universal-room-category-select"
                              onchange="onUniversalCategoryChange(this.value)"
                              class="h-7 px-2 text-xs font-semibold text-slate-700 bg-slate-50 border border-slate-200 rounded focus:outline-none focus:border-indigo-500 max-w-[140px]">
                        <option value="">All Categories</option>
                        @foreach(($categories ?? \App\Models\RoomCategory::where('status', 'Active')->get()) as $cat)
                          <option value="{{ $cat->id }}" data-category-name="{{ $cat->name }}">{{ $cat->name }}</option>
                        @endforeach
                      </select>
                      <select id="universal-room-floor-select"
                              onchange="onUniversalFloorChange(this.value)"
                              class="h-7 px-2 text-xs font-semibold text-slate-700 bg-slate-50 border border-slate-200 rounded focus:outline-none focus:border-indigo-500 max-w-[120px]">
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
                             class="w-28 h-7 px-2 text-xs font-mono font-bold text-emerald-700 bg-slate-50 border border-slate-200 rounded focus:outline-none focus:border-emerald-500">
                      <button type="button"
                              id="btn-clear-guest-table"
                              onclick="clearGuestTableData()"
                              title="Clear all data in Guest Details table"
                              class="px-2.5 h-7 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-extrabold inline-flex items-center gap-1 cursor-pointer transition-colors">
                        <i class="fa-solid fa-eraser text-[10px]"></i> Clear
                      </button>
                    </div>
                    <button type="button"
                            id="btn-add-guest"
                            onclick="addAnotherGuest()"
                            class="px-3 py-1.5 rounded-lg bg-amber-300 hover:bg-amber-400 border border-amber-500 text-slate-900 text-xs font-extrabold inline-flex items-center gap-1.5 cursor-pointer transition-colors disabled:opacity-45 disabled:cursor-not-allowed">
                      <i class="fa-solid fa-user-plus text-[11px]"></i> Add Guest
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
                    min-width: 1320px;
                    table-layout: fixed;
                    border-collapse: collapse;
                  }
                  .guest-excel-table th,
                  .guest-excel-table td {
                    vertical-align: top;
                  }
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
                <div class="overflow-x-auto w-full">
                  <table class="guest-excel-table text-xs">
                    <thead>
                      <tr>
                        <th class="text-center w-10">SL</th>
                        <th class="w-[170px]">Name *</th>
                        <th class="w-[170px]">Mobile / Email</th>
                        <th class="w-[190px]">Address / Nationality / City</th>
                        <th class="w-[185px]">Make / Has Priv.</th>
                        <th class="w-[115px]">Has GST</th>
                        <th class="w-[210px]">Room Cat. / Floor / No.</th>
                        <th class="w-[95px]">Tariff (₹)</th>
                        <th class="w-[205px]">ID Type / Number / QR</th>
                        <th class="text-center w-14">Action</th>
                      </tr>
                    </thead>
                    <tbody id="guests-container">
                      <tr class="guest-block section-guest-details hover:bg-slate-50/70">
                        <td class="guest-sl-cell text-center font-mono font-bold text-slate-700">1</td>
                        <td>
                          <div class="space-y-1.5 w-full min-w-0">
                            <select name="title_id" class="pms-select-title pms-input-field w-full font-semibold">
                              @foreach($titles ?? \App\Models\Title::where('status', 'Active')->get() as $t)
                                <option value="{{ $t->id }}">{{ $t->name }}</option>
                              @endforeach
                            </select>
                            <input type="text" name="guest_name" class="guest-name-input pms-input-field w-full" placeholder="Guest Name" required>
                          </div>
                        </td>
                        <td>
                          <div class="space-y-1.5 w-full min-w-0">
                            <input type="text" name="mobile" class="guest-mobile-input pms-input-field w-full font-mono" placeholder="+91 9876543210">
                            <input type="email" name="email" class="guest-email-input pms-input-field w-full" placeholder="guest@email.com">
                          </div>
                        </td>
                        <td>
                          <div class="space-y-1.5 w-full min-w-0">
                            <input type="text" name="guest_address" class="guest-address-input pms-input-field w-full" placeholder="Address">
                            <div class="grid grid-cols-2 gap-1.5">
                              <select name="nationality_id" class="pms-select-nationality pms-input-field w-full font-semibold">
                                @foreach($nationalities ?? \App\Models\Nationality::where('status', 'Active')->get() as $nat)
                                  <option value="{{ $nat->id }}">{{ $nat->name }}</option>
                                @endforeach
                              </select>
                              <input type="text" name="city" class="guest-city-input pms-input-field w-full" placeholder="City">
                            </div>
                          </div>
                        </td>
                        <td>
                          <div class="privilege-checkbox-container space-y-1" style="display:flex; flex-direction:column; align-items:flex-start; gap:4px;">
                            <label class="inline-flex items-center gap-1 font-bold text-[11px] text-emerald-800 cursor-pointer whitespace-nowrap">
                              <input type="checkbox" class="chk-privilege accent-emerald-600 cursor-pointer" onchange="togglePrivilegeInput(this)">
                              <span class="privilege-label-text">Privilege</span>
                            </label>
                            <span class="privilege-badge-text hidden"></span>
                            <div class="privilege-input-container space-y-1.5 w-full min-w-[175px]" style="display:none;">
                              <div class="flex items-center gap-1.5 w-full">
                                <input type="text" name="privilege_card_no" data-mode="make" class="privilege-card-input pms-input-field flex-1 min-w-0 font-mono uppercase text-[11px]" placeholder="Card #" oninput="handlePrivilegeCodeInput(this)">
                                <button type="button" class="privilege-apply-btn hidden h-[34px] px-2.5 rounded-md bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold cursor-pointer shrink-0 inline-flex items-center justify-center border-0" onclick="lookupPrivilegeCard(this)">Go</button>
                              </div>
                              <div class="grid grid-cols-2 gap-1 pt-0.5">
                                <div class="bg-indigo-50/70 border border-indigo-200 rounded p-1 min-w-0">
                                  <div class="text-[9px] font-black text-indigo-800 uppercase mb-0.5 truncate">Room Disc.</div>
                                  <div class="space-y-1">
                                    <select name="privilege_room_discount_type" class="priv-room-disc-type pms-input-field w-full px-1.5 text-[11px] font-bold" onchange="onPrivilegeDiscountChange(this)">
                                      <option value="percentage">%</option>
                                      <option value="amount">₹</option>
                                    </select>
                                    <input type="number" name="privilege_room_discount_value" min="0" step="any" value="0" class="priv-room-disc-val pms-input-field w-full font-mono text-[11px]" oninput="onPrivilegeDiscountChange(this)">
                                  </div>
                                </div>
                                <div class="bg-rose-50/70 border border-rose-200 rounded p-1 min-w-0">
                                  <div class="text-[9px] font-black text-rose-800 uppercase mb-0.5 truncate">Food (POS)</div>
                                  <div class="space-y-1">
                                    <select name="privilege_food_discount_type" class="priv-food-disc-type pms-input-field w-full px-1.5 text-[11px] font-bold">
                                      <option value="percentage">%</option>
                                      <option value="amount">₹</option>
                                    </select>
                                    <input type="number" name="privilege_food_discount_value" min="0" step="any" value="0" class="priv-food-disc-val pms-input-field w-full font-mono text-[11px]">
                                  </div>
                                </div>
                              </div>
                              <div class="privilege-status-msg text-[10px] font-semibold leading-tight hidden"></div>
                            </div>
                          </div>
                        </td>
                        <td>
                          <div class="space-y-1">
                            <label class="inline-flex items-center gap-1 font-bold text-[11px] text-indigo-800 cursor-pointer whitespace-nowrap">
                              <input type="checkbox" name="has_gst" class="chk-has-gst guest-gst-checkbox accent-indigo-600 cursor-pointer" onchange="toggleHasGstInput(this)">
                              <span>GST</span>
                            </label>
                            <div class="gst-fields-container space-y-1 min-w-[145px]" style="display:none;">
                              <input type="text" name="company_gst" class="guest-company-gst pms-input-field w-full font-mono uppercase" placeholder="GSTIN">
                              <input type="text" name="company_name" class="guest-company-name pms-input-field w-full" placeholder="Company Name">
                              <input type="text" name="company_address" class="guest-company-address pms-input-field w-full" placeholder="Company Address">
                            </div>
                          </div>
                        </td>
                        <td>
                          <div class="space-y-1.5 w-full min-w-0">
                            <div class="grid grid-cols-2 gap-1.5">
                              <select name="category_id" class="select-room-category pms-table-searchable pms-input-field w-full font-semibold" onchange="onCategoryChange(this)">
                                <option value="">Category</option>
                                @foreach($layoutRoomCategories as $cat)
                                  <option value="{{ $cat->id }}" data-category-name="{{ $cat->name }}">{{ $cat->name }}</option>
                                @endforeach
                              </select>
                              <select name="floor_id" class="select-room-floor pms-table-searchable pms-input-field w-full font-semibold" onchange="onFloorChange(this)">
                                <option value="">Floor</option>
                                @foreach($floors ?? \App\Models\Floor::where('status', 'Active')->orderBy('floor', 'asc')->get() as $fl)
                                  <option value="{{ $fl->id }}" data-floor-no="{{ $fl->floor }}">Floor {{ $fl->floor }}</option>
                                @endforeach
                              </select>
                            </div>
                            <div class="room-assignment-grid space-y-1">
                              <select name="room_id" class="select-room-no pms-table-searchable pms-input-field w-full font-bold text-slate-900" onchange="onRoomChange(this)">
                                <option value="" data-rate="0">Select Room</option>
                                @foreach($rackRooms ?? [] as $rm)
                                  <option value="{{ $rm['id'] ?? $rm['room'] }}" data-room-no="{{ $rm['room'] }}" data-rate="{{ $rm['rate'] }}" data-bedding="{{ $rm['bedding'] ?? 'King Size Master (72x78)' }}" data-max-adults="{{ $rm['max_adults'] ?? 2 }}" data-max-children="{{ $rm['max_children'] ?? 1 }}" data-max-pax="{{ $rm['max_pax'] ?? 3 }}" data-plan-id="{{ $rm['plan_id'] ?? '' }}" data-plan-name="{{ $rm['plan_name'] ?? '' }}" data-plan-price="{{ $rm['plan_price'] ?? 0 }}">{{ $rm['room'] }} ({{ $rm['type'] }})</option>
                                @endforeach
                              </select>
                              <div class="room-conflict-alert-box hidden text-[10px] text-red-700 font-bold">
                                <span class="conflict-message-text"></span>
                              </div>
                              <div class="unassigned-room-notice hidden text-[10px] text-amber-800 font-bold">
                                <span>Unassigned</span>
                                <button type="button" class="btn-assign-room-toggle underline text-indigo-700 bg-transparent border-0 cursor-pointer" onclick="toggleRoomAssignmentRow(this)">Choose</button>
                              </div>
                              <div class="room-capacity-banner hidden text-[10px] text-indigo-700 font-semibold">
                                <span class="bedding-name-text"></span>
                                <span class="max-pax-count"></span>
                                <span class="max-adults-count"></span>
                                <span class="max-children-count"></span>
                                <span class="room-rate-text"></span>
                              </div>
                            </div>
                            <div class="same-room-checkbox-wrapper hidden">
                              <label class="inline-flex items-center gap-1 text-[10px] font-bold text-indigo-700 cursor-pointer">
                                <input type="checkbox" class="chk-same-room accent-indigo-600" onchange="toggleSameRoom(this)">
                                <span>Same Room</span>
                              </label>
                            </div>
                          </div>
                        </td>
                        <td>
                          <input type="number" name="custom_room_rate" class="custom-room-rate-input pms-input-field w-full font-mono font-bold text-emerald-700" min="0" step="any" placeholder="0" oninput="onCustomRoomRateChange(this)">
                        </td>
                        <td>
                          <div class="flex items-center gap-1.5 w-full min-w-0">
                            <div class="space-y-1.5 flex-1 min-w-0">
                              <select name="id_card_type_id" class="pms-select-idtype pms-table-searchable pms-input-field w-full font-semibold">
                                <option value="">ID Type</option>
                                @foreach($idCardTypes ?? \App\Models\IdCardType::where('status', 'Active')->get() as $idc)
                                  <option value="{{ $idc->id }}">{{ $idc->name }}</option>
                                @endforeach
                              </select>
                              <input type="text" name="id_card_number" class="guest-id-number pms-input-field w-full font-mono" placeholder="Card #">
                            </div>
                            <button type="button" onclick="focusGuestQrPass(this)" class="p-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 text-[9px] font-bold cursor-pointer inline-flex flex-col items-center gap-0.5 shrink-0" title="Click to Enlarge / Scan QR &amp; Upload ID Proof">
                              <img class="guest-row-qr-thumb w-11 h-11 rounded bg-white border border-slate-200 object-contain" src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=Guest" alt="QR">
                              <span>Scan QR</span>
                            </button>
                          </div>
                        </td>
                        <td class="guest-action-cell text-center">
                          <span class="text-slate-300 text-xs">-</span>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>


            </div>

            <!-- Right Column: Meal Plan, Billing & Settlement (20%) -->
            <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-2xs flex flex-col gap-3 w-full min-w-0">

              <!-- Hidden token and uploaded documents JSON storage for submission -->
              <input type="hidden" name="guest_upload_token" id="reserve-guest-upload-token" value="">
              <input type="hidden" name="uploaded_documents" id="reserve-uploaded-documents" value="[]">
              
              <!-- Payment & Advance Collection Section -->
              <div class="pt-1 flex flex-col gap-3">
                
                <!-- Top Billing Row: Meal Plan, Extra Services, Tariff Summary (auto-fit responsive) -->
                <div class="grid gap-3 items-start" style="grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));">
                  <!-- Plan Searchable Dropdown -->
                  <div class="bg-slate-50/70 border border-slate-200 rounded-xl p-2.5">
                    <label class="flex items-center justify-between text-[10px] font-black mb-1.5 text-slate-500 uppercase tracking-wider">
                      <span><i class="fa-solid fa-list-check text-indigo-500 mr-1"></i> Meal Plan</span>
                      <span class="text-[9px] font-bold text-indigo-600 normal-case"><i class="fa-solid fa-magnifying-glass"></i> Searchable</span>
                    </label>
                    <select name="plan_id" id="plan-id-select" onchange="calculateReservationBilling()" class="pms-input-field w-full font-bold">
                      <option value="" data-price="0">-- Select Meal Plan --</option>
                      @foreach($plans ?? \App\Models\Plan::where('status', 'Active')->get() as $p)
                        <option value="{{ $p->id }}" data-price="{{ (float)($p->price ?? 0) }}" data-name="{{ $p->plan_name }}">{{ $p->plan_name }}{{ (float)($p->price ?? 0) > 0 ? ' (₹' . number_format($p->price, 2) . ')' : '' }}</option>
                      @endforeach
                    </select>
                  </div>

                  <!-- Add Extra Services (Searchable Multi-Add) -->
                  <div id="arrival-extra-services-section" class="bg-emerald-50/40 border border-emerald-200/80 rounded-xl p-2.5 space-y-2">
                    <label class="flex items-center justify-between text-[10px] font-black text-emerald-800 uppercase tracking-wider">
                      <span><i class="fa-solid fa-bell-concierge text-emerald-600 mr-1"></i> Add Extra Services</span>
                      <span class="text-[9px] font-bold text-emerald-700 normal-case"><i class="fa-solid fa-magnifying-glass"></i> Searchable</span>
                    </label>
                    <select id="arrival-extra-service-select" class="pms-input-field w-full text-xs font-semibold">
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
                    <div id="arrival-extra-services-list" class="space-y-1.5 hidden"></div>
                  </div>

                  <!-- Room Tariff & Meal/Extra Totals -->
                  <div class="flex flex-col gap-2">
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-2.5">
                      <div class="flex justify-between items-center mb-0.5 text-[9px] font-black text-slate-500 uppercase tracking-wide">
                        <span>Room Tariff</span>
                        <span id="calc-nights-rate-label" class="font-mono text-slate-600">₹ 0 x 1 Night</span>
                      </div>
                      <div class="flex justify-between items-baseline">
                        <span class="text-xs font-bold text-slate-800">Total Room Tariff:</span>
                        <span id="calc-gross-display" class="text-sm font-black text-slate-900 font-mono">₹ 0.00</span>
                      </div>
                      <input type="hidden" name="total_amount" id="calc-total-amount" value="0">
                    </div>

                    <div id="calc-meal-plan-card" class="hidden bg-amber-50/70 border border-amber-200 rounded-lg p-2.5 transition-all">
                      <div class="flex justify-between items-center mb-0.5 text-[9px] font-black text-amber-800 uppercase tracking-wide">
                        <span class="flex items-center gap-1"><i class="fa-solid fa-utensils text-amber-600"></i> <span id="calc-meal-plan-name">Meal Plan</span></span>
                        <span id="calc-meal-plan-rate-label" class="font-mono text-amber-700">₹ 0.00 x 1 Night</span>
                      </div>
                      <div class="flex justify-between items-baseline">
                        <span class="text-xs font-bold text-amber-900">Meal Plan Total:</span>
                        <span id="calc-meal-plan-display" class="text-xs font-black text-amber-800 font-mono">+ ₹ 0.00</span>
                      </div>
                      <input type="hidden" name="meal_plan_amount" id="calc-meal-plan-amount" value="0">
                    </div>

                    <div id="calc-arrival-extra-services-card" class="hidden bg-emerald-50/70 border border-emerald-200 rounded-lg p-2.5 transition-all">
                      <div class="flex justify-between items-baseline">
                        <span class="text-xs font-bold text-emerald-900"><i class="fa-solid fa-bell-concierge text-emerald-600 mr-1"></i> Extra Services (<span id="calc-arrival-extra-count">0</span>):</span>
                        <span id="calc-arrival-extra-services-display" class="text-xs font-black text-emerald-700 font-mono">+ ₹ 0.00</span>
                      </div>
                    </div>

                    <div id="calc-combined-gross-card" class="hidden bg-slate-100 border border-slate-200 rounded-lg p-2">
                      <div class="flex justify-between items-baseline">
                        <span class="text-[10px] font-black text-slate-600 uppercase tracking-wider">Gross Total (Room + Meals):</span>
                        <span id="calc-combined-gross-display" class="text-xs font-black text-slate-900 font-mono">₹ 0.00</span>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Dynamic Calculation & Billing Breakdown Panel (Auto-fit responsive row wrapping) -->
                <div id="payment-details-container" class="grid gap-3 items-start" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));">

                  <!-- Discount Configuration Panel -->
                  <div class="bg-white border border-slate-200 rounded-lg p-2.5">
                    <div class="flex justify-between items-center mb-2">
                      <label class="block text-[10px] font-black text-slate-600 uppercase tracking-wider m-0">
                        <i class="fa-solid fa-tags text-indigo-500 mr-1"></i> Discount
                      </label>
                      <span id="calc-discount-val-label" class="text-xs font-black text-emerald-700 font-mono">- ₹ 0.00</span>
                    </div>

                    <!-- Discount Type Radio Selector -->
                    <div class="flex gap-2 mb-2">
                      <label id="discount-type-pct-label" class="flex-1 flex items-center justify-center gap-1.5 p-1.5 bg-indigo-50 border border-indigo-400 rounded-md text-[11px] font-extrabold text-indigo-700 cursor-pointer select-none">
                        <input type="radio" name="discount_type" value="percentage" checked onchange="onDiscountTypeChange(this.value)" class="accent-indigo-600 m-0 w-3.5 h-3.5">
                        <span>%</span>
                      </label>
                      <label id="discount-type-amt-label" class="flex-1 flex items-center justify-center gap-1.5 p-1.5 bg-white border border-slate-300 rounded-md text-[11px] font-bold text-slate-600 cursor-pointer select-none">
                        <input type="radio" name="discount_type" value="amount" onchange="onDiscountTypeChange(this.value)" class="accent-indigo-600 m-0 w-3.5 h-3.5">
                        <span>₹</span>
                      </label>
                    </div>

                    <!-- Percentage Input Box -->
                    <div id="disc-percentage-input-wrapper">
                      <div class="relative">
                        <input type="number" name="discount_percentage" id="calc-discount-percentage" oninput="calculateReservationBilling()" min="0" max="100" step="any" value="0" class="pms-input-field w-full font-mono pr-7" placeholder="Discount % (e.g. 10)">
                        <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-black text-slate-400 pointer-events-none">%</span>
                      </div>
                    </div>

                    <!-- Amount Input Box -->
                    <div id="disc-amount-input-wrapper" class="hidden">
                      <div class="relative">
                        <span class="absolute top-1/2 -translate-y-1/2 text-xs font-black text-slate-400 pointer-events-none" style="left: 11px;">₹</span>
                        <input type="number" name="discount_amount" id="calc-discount-amount" oninput="calculateReservationBilling()" min="0" step="any" value="0" class="pms-input-field w-full font-mono" style="padding-left: 28px;" placeholder="Amount in ₹ (e.g. 500)">
                      </div>
                    </div>

                    <!-- Corporate Pre-fill Notice Note -->
                    <div id="company-discount-applied-text" class="hidden text-[10px] font-bold text-emerald-700 mt-1.5 items-center gap-1">
                      <i class="fa-solid fa-building-circle-check"></i> <span id="company-discount-note">Corporate discount auto-applied</span>
                    </div>
                  </div>

                  <!-- GST / Tax Configuration Panel -->
                  <div class="bg-white border border-slate-200 rounded-lg p-2.5">
                    <div class="flex justify-between items-center mb-2">
                      <label class="block text-[10px] font-black text-slate-600 uppercase tracking-wider m-0">
                        <i class="fa-solid fa-receipt text-indigo-500 mr-1"></i> GST / Tax
                      </label>
                      <span id="calc-gst-val-label" class="text-xs font-black text-indigo-700 font-mono">+ ₹ 0.00 (0%)</span>
                    </div>

                    <!-- GST Type Radio Selector -->
                    <div class="flex gap-2 mb-2">
                      <label id="gst-type-inc-label" class="flex-1 flex items-center justify-center gap-1.5 p-1.5 bg-white border border-slate-300 rounded-md text-[11px] font-bold text-slate-600 cursor-pointer select-none">
                        <input type="radio" name="gst_type" value="inclusive" onchange="onGstTypeChange(this.value)" class="accent-indigo-600 m-0 w-3.5 h-3.5">
                        <span>Inc. GST</span>
                      </label>
                      <label id="gst-type-excl-label" class="flex-1 flex items-center justify-center gap-1.5 p-1.5 bg-indigo-50 border border-indigo-400 rounded-md text-[11px] font-extrabold text-indigo-700 cursor-pointer select-none">
                        <input type="radio" name="gst_type" value="exclusive" checked onchange="onGstTypeChange(this.value)" class="accent-indigo-600 m-0 w-3.5 h-3.5">
                        <span>Excl. GST</span>
                      </label>
                    </div>

                    @php
                      $defaultRoomGst = (float)\App\Models\AppSetting::get('default_gst_room', 12.00);
                    @endphp
                    <div>
                      <select name="gst_percentage_id" id="calc-gst-rate" onchange="calculateReservationBilling()" class="pms-input-field w-full font-mono font-bold cursor-pointer">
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
                  <div class="bg-slate-50/70 border border-slate-200 rounded-lg p-2.5 flex flex-col gap-2">
                    <div class="bg-linear-to-r from-indigo-50 to-emerald-50 border border-indigo-200 rounded-lg p-2 flex justify-between items-center">
                      <span class="text-[10px] font-black text-indigo-700 uppercase tracking-wider">Payable Amount:</span>
                      <span id="calc-payable-display" class="text-sm font-black text-indigo-800 font-mono">₹ 0.00</span>
                      <input type="hidden" name="payable_amount" id="calc-payable-amount" value="0">
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                      <div>
                        <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Advance (₹)</label>
                        <input type="number" name="advance_amount" id="payment-advance-amount" oninput="calculateReservationBilling()" min="0" step="any" class="pms-input-field w-full font-mono font-bold" placeholder="0.00">
                      </div>
                      <div>
                        <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Payment Type</label>
                        <select name="payment_mode_id" id="payment-type-select" onchange="togglePaymentFields(this)" class="pms-input-field w-full font-bold">
                          <option value="None" selected>None</option>
                          @foreach($paymentModes ?? \App\Models\PaymentMode::where('status', 'Active')->get() as $pm)
                            <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                          @endforeach
                        </select>
                      </div>
                    </div>
                  </div>

                  <!-- Balance + Remarks + Company Food Trackers -->
                  <div class="bg-slate-50/70 border border-slate-200 rounded-lg p-2.5 flex flex-col gap-2">
                    <div id="calc-balance-box" class="bg-white border border-slate-200 rounded-lg p-2 flex justify-between items-center">
                      <span class="text-[10px] font-black text-slate-600 uppercase tracking-wider">Remaining Amount:</span>
                      <span id="calc-balance-display" class="text-sm font-black text-slate-800 font-mono">₹ 0.00</span>
                      <input type="hidden" name="balance" id="calc-balance-amount" value="0">
                    </div>

                    <div>
                      <label class="block text-[10px] font-black mb-1 text-slate-500 uppercase tracking-wider">Remarks</label>
                      <input type="text" name="payment_remarks" id="payment-remarks" class="pms-input-field w-full" placeholder="Transaction ID, UPI Ref, or Notes">
                    </div>

                    <!-- Company Restaurant Food Discount Section (Active when Company selected) -->
                    <div id="company-food-discount-card" class="hidden bg-rose-50/70 border border-rose-300 rounded-lg p-2">
                      <div class="flex justify-between items-center mb-0.5">
                        <label class="block text-[10px] font-black text-rose-800 uppercase tracking-wider m-0">
                          <i class="fa-solid fa-utensils text-rose-600 mr-1"></i> Food Discount
                        </label>
                        <span id="company-food-discount-badge" class="text-xs font-black text-rose-700 font-mono">0%</span>
                      </div>
                      <strong id="company-food-discount-summary-text" class="text-[10px] text-rose-700 font-bold">Auto-applied in POS</strong>
                    </div>

                    <!-- Company Food Allowance Card (Tracking) -->
                    <div id="calc-food-advance-card" class="hidden bg-emerald-50 border border-emerald-300 rounded-lg p-2 flex justify-between items-center">
                      <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                        <span class="text-[10px] font-black text-emerald-800 uppercase tracking-wider">Food Allowance:</span>
                      </div>
                      <span id="calc-food-advance-display" class="text-xs font-black text-emerald-800 font-mono">₹ 0.00</span>
                    </div>
                  </div>

                </div>

              </div>
              
              <div class="w-full pt-3 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2.5">
                <button type="button" class="btn-ui-secondary px-5 h-10 justify-center text-xs font-bold rounded-xl" onclick="if(document.getElementById('reserve-page-container')){ window.location.href = (document.getElementById('reserve-booking-mode')?.value === 'arrival') ? '{{ route('frontoffice.arrivals') }}' : '{{ route('frontoffice.reserve') }}'; } else { closeModal('reserve-modal'); }">
                  Cancel
                </button>
                <button type="submit" id="reserve-submit-btn" class="btn-ui-success px-6 h-10 justify-center text-xs font-black rounded-xl shadow-md">
                  <i class="fa-solid fa-key"></i> Complete Check-In
                </button>
              </div>
            </div>

          </div>
        </form>

        <!-- Guest QR & Mobile KYC Modal (Opened from Table QR Column) -->
        <div id="guest-qr-modal" class="fixed inset-0 z-50 bg-slate-900/60 hidden items-center justify-center p-4" onclick="if(event.target === this) closeGuestQrModal()">
          <div class="bg-white w-full max-w-sm rounded-2xl shadow-2xl border border-slate-200 overflow-hidden p-4 space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
              <span class="text-xs font-black text-indigo-600 uppercase tracking-wider flex items-center gap-2">
                <i class="fa-solid fa-qrcode"></i> Digital Pass &amp; Mobile KYC
              </span>
              <div class="flex items-center gap-2">
                <span id="qr-live-status-pill" class="text-[10px] font-extrabold text-emerald-700 bg-emerald-100/80 px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                  <i class="fa-solid fa-circle-check"></i> Live Ready
                </span>
                <button type="button" onclick="closeGuestQrModal()" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer border-0">&times;</button>
              </div>
            </div>

            <!-- Guest QR Pass Card -->
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 relative" id="guest-qr-pass-card">
              <div class="flex justify-between items-center mb-1.5">
                <span class="inline-flex items-center gap-1 text-[10px] font-extrabold text-indigo-700 bg-indigo-100 px-2 py-0.5 rounded uppercase tracking-wide">
                  <i class="fa-solid fa-user"></i> <span id="pass-guest-badge">Guest #1</span>
                </span>
                <span id="qr-timer-badge" class="text-[10px] font-mono font-bold text-amber-700 bg-amber-100/80 px-2 py-0.5 rounded flex items-center gap-1">
                  <i class="fa-regular fa-clock"></i> <span id="qr-countdown-text">05:00</span>
                </span>
              </div>

              <div class="text-xs font-extrabold text-slate-800 leading-tight" id="pass-guest-name-text">Guest</div>
              <div class="text-[11px] text-slate-500 font-mono font-semibold mt-0.5 flex items-center gap-1">
                <i class="fa-solid fa-phone text-[9px] text-indigo-500"></i> <span id="pass-guest-mobile-text">-</span>
              </div>

              <div class="bg-white border border-dashed border-slate-300 rounded-lg p-3 mt-2 flex flex-col items-center justify-center relative">
                <div class="relative w-52 h-52 flex items-center justify-center">
                  <img id="guest-qr-image" src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=Initializing" alt="Scan QR" class="w-52 h-52 rounded block">
                  <div id="qr-expired-overlay" class="absolute inset-0 bg-white/95 rounded flex flex-col items-center justify-center text-center p-2 hidden">
                    <i class="fa-solid fa-triangle-exclamation text-amber-500 text-lg mb-1"></i>
                    <div class="text-[10px] font-black text-slate-800 leading-tight">Link Expired</div>
                    <button type="button" onclick="regenerateGuestQrSession()" class="mt-1 text-[9px] bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-1 px-2 rounded cursor-pointer">
                      <i class="fa-solid fa-rotate-right"></i> Refresh QR
                    </button>
                  </div>
                </div>
                <div class="text-[9px] font-bold text-slate-500 mt-2 flex items-center gap-1 text-center">
                  <i class="fa-solid fa-camera text-indigo-600"></i> Scan to open mobile camera &amp; upload KYC
                </div>
              </div>

              <div class="flex items-center gap-1.5 mt-2">
                <button type="button" onclick="copyGuestUploadLink()" class="flex-1 py-1.5 px-2 text-[10px] font-bold bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-lg flex items-center justify-center gap-1 cursor-pointer">
                  <i class="fa-regular fa-copy"></i> Copy Link
                </button>
                <button type="button" onclick="regenerateGuestQrSession()" class="py-1.5 px-2 text-[10px] font-bold bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 rounded-lg flex items-center justify-center gap-1 cursor-pointer">
                  <i class="fa-solid fa-rotate"></i> Regenerate
                </button>
              </div>
            </div>

            <!-- Uploaded KYC Documents Preview Gallery -->
            <div id="guest-uploaded-docs-section" class="border border-emerald-200 rounded-xl p-3 bg-emerald-50/40 hidden">
              <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-black text-emerald-800 uppercase tracking-wide flex items-center gap-1.5">
                  <i class="fa-solid fa-circle-check text-emerald-600"></i> Uploaded Documents (<span id="uploaded-docs-count">0</span>)
                </span>
                <span class="text-[9px] text-emerald-700 font-extrabold bg-emerald-100 px-2 py-0.5 rounded-full">Auto-Attached</span>
              </div>
              <div id="guest-uploaded-docs-grid" class="grid grid-cols-3 gap-2"></div>
            </div>
          </div>
        </div>
