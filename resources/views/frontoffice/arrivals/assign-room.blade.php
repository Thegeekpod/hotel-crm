@extends('frontoffice.layouts.app')

@section('title', 'Assign Room to Guest - ' . ($assignData['guest_name'] ?? 'Arrival'))

@section('content')
  @php
    $d = $assignData;
    $hasPriv = !empty($d['has_privilege_card']) || !empty($d['privilege_card_no']);
  @endphp
  <main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-5 d-flex flex-column gap-3 pms-main-viewport">
    <div class="w-100 mx-auto d-flex flex-column gap-3 pms-page-container">

      <!-- Page Header (Exact Match to Arrivals Add Form) -->
      <div
        class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white rounded-4 pms-px-5 py-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3 shadow-sm">
        <div class="d-flex align-items-center pms-gap-3 pms-min-w-0">
          <a href="{{ route('frontoffice.arrivals') }}"
            class="pms-w-9 pms-h-9 rounded-3 pms-bg-white-15 pms-hover-bg-white-25 text-white d-flex align-items-center justify-content-center pms-transition-colors flex-shrink-0 text-decoration-none"
            title="Back to Arrivals">
            <i class="fa-solid fa-arrow-left pms-text-xs"></i>
          </a>
          <div class="pms-min-w-0">
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <h1 class="m-0 pms-text-base pms-sm-text-lg fw-bolder pms-tracking-wide text-white text-truncate">Assign Room to Guest:
                {{ $d['guest_name'] ?? 'Guest' }}
              </h1>
              <span
                class="px-2 pms-py-0-5 rounded-pill pms-bg-amber-400 pms-text-slate-900 pms-text-10px fw-bolder text-uppercase">Arrival</span>
              <span
                class="px-2 pms-py-0-5 rounded-pill pms-bg-white-20 text-white pms-text-11px font-monospace fw-bold">{{ $d['reserve_id'] ?? '-' }}</span>
            </div>
            <div class="pms-text-11px pms-text-indigo-100 fw-medium">
              Hotel Sagar Sonnet &bull; Stay: {{ $d['checkin_date'] ?? '' }} &rarr; {{ $d['checkout_date'] ?? '' }}
              ({{ $d['nights'] ?? 1 }} {{ ($d['nights'] ?? 1) == 1 ? 'Night' : 'Nights' }}) &bull; Folio: <span
                class="font-monospace">{{ $d['folio_number'] ?: '-' }}</span>
            </div>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2 align-self-start align-self-sm-auto flex-shrink-0">
          @if(!empty($d['booking_id']))
            <a href="{{ route('frontoffice.folio.view', $d['booking_id']) }}"
              class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3-5 py-2 rounded-3 pms-bg-emerald-500 pms-hover-bg-emerald-600 text-white pms-text-xs fw-bold shadow-sm pms-transition-colors text-decoration-none">
              <i class="fa-solid fa-file-invoice pms-text-11px"></i> View Folio / Generate Bill
            </a>
          @endif
          <a href="{{ route('frontoffice.arrivals') }}"
            class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3-5 py-2 rounded-3 pms-bg-white-15 pms-hover-bg-white-25 text-white pms-text-xs fw-bold pms-transition-colors text-decoration-none">
            <i class="fa-solid fa-arrow-left pms-text-10px"></i> Back to Arrivals
          </a>
        </div>
      </div>

      <!-- Full-Page Form Container (Exact Match to Arrivals Add Form) -->
      <div class="bg-white border pms-border-slate-200 rounded-4 p-3 pms-sm-p-6 shadow-sm pms-space-y-4">

        <input type="hidden" id="assign-booking-id" value="{{ $d['booking_id'] }}">

        @php
          $qData = $d['quota'] ?? ['requested_guests' => 1, 'requested_rooms' => 1, 'checked_in_rooms_count' => 0, 'checked_in_guests_count' => 0, 'remaining_rooms' => 1];
          $curRegTypeId = (string) ($d['registration_type_id'] ?? '');
          $curRegTypeName = strtolower((string) ($d['registration_type_name'] ?? ''));
          $isCorporateInit = str_contains($curRegTypeName, 'corporate') || str_contains($curRegTypeName, 'company') || !empty($d['company_id']) || !empty($d['new_company_name']);
          $isRegularInit = str_contains($curRegTypeName, 'regular');
          $isPrivilegeInit = str_contains($curRegTypeName, 'privilege');
          $isNewCompInit = !empty($d['new_company_name']) && empty($d['company_id']);
        @endphp

        <!-- Dynamic Registration Type Pills (Exact Match to Arrivals Add Form) -->
        <div class="d-flex flex-wrap gap-2 p-2 bg-white border pms-border-slate-200 rounded-3 shadow-sm align-items-center">
          <span class="pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider pms-mr-1-5">Guest Type:</span>
          @foreach($d['registration_types'] ?? [] as $idx => $rt)
            @php
              $isActivePill = $curRegTypeId !== '' ? ($curRegTypeId === (string) $rt['id']) : ($idx === 0);
            @endphp
            <label
              class="assign-res-type-pill d-inline-flex align-items-center pms-gap-1-5 fw-bold pms-cursor-pointer pms-text-xs pms-px-3 pms-py-1-5 rounded-2 pms-transition-all {{ $isActivePill ? 'pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200' : 'bg-transparent pms-text-slate-600 border pms-border-transparent pms-hover-bg-slate-50' }}">
              <input type="radio" name="assign_res_type" value="{{ $rt['id'] }}" data-name="{{ strtolower($rt['name']) }}"
                {{ $isActivePill ? 'checked' : '' }} onchange="selectAssignGuestTypePill('{{ $rt['id'] }}')"
                class="pms-accent-indigo-600 m-0"> {{ $rt['name'] }}
            </label>
          @endforeach
          <select id="assign-reg-type-select" onchange="onAssignGuestTypeChange()" class="d-none">
            @foreach($d['registration_types'] ?? [] as $rt)
              <option value="{{ $rt['id'] }}" data-name="{{ strtolower($rt['name']) }}" {{ $curRegTypeId === (string) $rt['id'] ? 'selected' : '' }}>{{ $rt['name'] }}</option>
            @endforeach
          </select>
        </div>

        <!-- Top Row: Stay Schedule & Quota (Left) + Company Section (Right when Company selected) -->
        <div class="d-flex flex-column flex-lg-row gap-3 w-100 align-items-stretch">

          <!-- Stay Schedule & Booking Quota Card -->
          <div
            class="pms-flex-1 pms-min-w-0 w-100 bg-white p-3 pms-sm-p-5 border pms-border-slate-200 rounded-3 shadow-sm d-flex flex-column gap-3">
            <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-3 pms-gap-3">
              <div class="pms-min-w-0">
                <label class="d-block pms-text-10px fw-bolder pms-mb-1-5 pms-text-slate-500 text-uppercase pms-tracking-wider">Reserve
                  ID</label>
                <input type="text" class="pms-input-field w-100 font-monospace fw-bold pms-text-indigo-600 pms-bg-slate-50"
                  value="{{ $d['reserve_id'] ?? '-' }}" readonly>
              </div>
              <div class="pms-min-w-0">
                <label class="d-block pms-text-10px fw-bolder pms-mb-1-5 pms-text-slate-500 text-uppercase pms-tracking-wider">Folio
                  Number</label>
                <input type="text" class="pms-input-field w-100 font-monospace fw-bold pms-text-slate-700 pms-bg-slate-50"
                  value="{{ $d['folio_number'] ?: '-' }}" readonly>
              </div>
              <div class="pms-min-w-0">
                <label class="d-block pms-text-10px fw-bolder pms-mb-1-5 pms-text-slate-500 text-uppercase pms-tracking-wider">Room
                  Inventory</label>
                <div class="pms-input-field w-100 d-flex align-items-center justify-content-between pms-bg-emerald-50-60 pms-border-emerald-200">
                  <span class="pms-text-xs fw-bold pms-text-emerald-800">Available</span>
                  <span id="assign-room-count-badge"
                    class="pms-text-10px pms-text-emerald-700 bg-white border pms-border-emerald-200 px-2 pms-py-0-5 rounded-pill fw-bold">Loading...</span>
                </div>
              </div>
            </div>

            <!-- Stay Schedule & Quota Box -->
            <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-3-5 pms-sm-p-4">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pms-mb-3">
                <span class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wide d-flex align-items-center gap-2">
                  <i class="fa-solid fa-calendar-days pms-text-indigo-600"></i> Stay Schedule &amp; Quota
                </span>
                <div class="d-flex flex-wrap align-items-center gap-2">
                  <span
                    class="pms-text-xs fw-bold pms-bg-amber-100 pms-text-amber-800 border pms-border-amber-300 pms-px-2-5 pms-py-0-5 rounded-pill d-inline-flex align-items-center pms-gap-1-5">
                    <i class="fa-solid fa-users"></i> Checked In:
                    {{ $qData['checked_in_rooms_count'] }}/{{ $qData['requested_rooms'] }} Rooms &bull;
                    {{ $qData['checked_in_guests_count'] }}/{{ $qData['requested_guests'] }}
                    Guests{{ ($qData['requested_children'] ?? 0) > 0 ? ' + ' . $qData['requested_children'] . ' Child' : '' }}
                  </span>
                  <span
                    class="pms-text-xs fw-bold pms-bg-indigo-100 pms-text-indigo-800 pms-px-2-5 pms-py-0-5 rounded-pill border pms-border-indigo-200 d-inline-flex align-items-center pms-gap-1-5">
                    <i class="fa-solid fa-moon"></i> {{ $d['nights'] ?? 1 }}
                    {{ ($d['nights'] ?? 1) == 1 ? 'Night' : 'Nights' }} Stay
                  </span>
                </div>
              </div>

              <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
                <div class="bg-white border pms-border-slate-200 rounded-2 pms-p-2-5">
                  <label
                    class="d-flex align-items-center pms-gap-1-5 pms-text-10px fw-bolder pms-text-indigo-600 mb-1 text-uppercase pms-tracking-wide">
                    <i class="fa-solid fa-plane-arrival"></i> Check-in (Arrival)
                  </label>
                  <div class="pms-text-xs font-monospace fw-bold pms-text-slate-800">{{ $d['checkin_date'] ?? '-' }}</div>
                </div>
                <div class="bg-white border pms-border-slate-200 rounded-2 pms-p-2-5">
                  <label
                    class="d-flex align-items-center pms-gap-1-5 pms-text-10px fw-bolder pms-text-emerald-600 mb-1 text-uppercase pms-tracking-wide">
                    <i class="fa-solid fa-plane-departure"></i> Check-out (Departure)
                  </label>
                  <div class="pms-text-xs font-monospace fw-bold pms-text-slate-800">{{ $d['checkout_date'] ?? '-' }}</div>
                </div>
              </div>

              <!-- Group / Multi-Room & Guest Count Quota -->
              <div class="pms-mt-3 pms-pt-3 border-top pms-border-slate-200-80 bs-grid pms-grid-cols-1 pms-sm-grid-cols-3 pms-gap-3 align-items-end">
                <div class="bg-white border pms-border-slate-200 rounded-2 pms-p-2-5">
                  <label for="assign-requested-guests"
                    class="d-flex align-items-center pms-gap-1-5 pms-text-10px fw-bolder pms-text-indigo-700 mb-1 text-uppercase pms-tracking-wide">
                    <i class="fa-solid fa-users"></i> Total Guests
                  </label>
                  <input type="number" id="assign-requested-guests" min="1"
                    value="{{ max(1, (int) $qData['requested_guests']) }}" oninput="onAssignGuestsCountChange(event)"
                    onchange="onAssignGuestsCountChange(event)" onkeyup="onAssignGuestsCountChange(event)"
                    class="pms-input-field w-100 font-monospace fw-bold pms-text-slate-800">
                </div>
                <div class="bg-white border pms-border-slate-200 rounded-2 pms-p-2-5">
                  <label for="assign-requested-children"
                    class="d-flex align-items-center pms-gap-1-5 pms-text-10px fw-bolder pms-text-amber-700 mb-1 text-uppercase pms-tracking-wide">
                    <i class="fa-solid fa-child"></i> Total Child
                  </label>
                  <input type="number" id="assign-requested-children" min="0"
                    value="{{ max(0, (int) ($d['requested_children'] ?? ($qData['requested_children'] ?? 0))) }}"
                    class="pms-input-field w-100 font-monospace fw-bold pms-text-amber-800">
                </div>
                <div class="bg-white border pms-border-slate-200 rounded-2 pms-p-2-5">
                  <label for="assign-requested-rooms"
                    class="d-flex align-items-center pms-gap-1-5 pms-text-10px fw-bolder pms-text-emerald-700 mb-1 text-uppercase pms-tracking-wide">
                    <i class="fa-solid fa-bed"></i> Rooms Needed
                  </label>
                  <input type="number" id="assign-requested-rooms" min="1"
                    value="{{ max(1, (int) $qData['requested_rooms']) }}" oninput="validateAssignRoomsQuota()"
                    class="pms-input-field w-100 font-monospace fw-bold pms-text-emerald-800">
                </div>
              </div>

              <div id="assign-quota-warning"
                class="d-none pms-mt-3 pms-p-2-5 rounded-2 pms-bg-rose-50 border pms-border-rose-300 pms-text-rose-800 pms-text-11px fw-bold d-flex align-items-center pms-gap-1-5">
                <i class="fa-solid fa-triangle-exclamation pms-text-rose-600 flex-shrink-0"></i>
                <span id="assign-quota-warning-text"></span>
              </div>

              @if(!empty($d['checked_in_rooms']))
                <div class="pms-mt-3 pms-pt-2-5 border-top pms-border-slate-200-80 d-flex flex-wrap align-items-center pms-gap-1-5">
                  <span class="pms-text-10px fw-bolder pms-text-emerald-800 text-uppercase">Already Checked-In:</span>
                  @foreach($d['checked_in_rooms'] as $cir)
                    <span
                      class="pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-800 border pms-border-emerald-300 px-2 pms-py-0-5 rounded-1">
                      R{{ $cir['room_number'] }}{{ !empty($cir['guest_names']) ? ' (' . $cir['guest_names'] . ')' : '' }}
                    </span>
                  @endforeach
                </div>
              @endif
            </div>

            @php
              $uniqueAssignGstBusinesses = [];
              foreach ($d['regular_guests'] ?? [] as $rgItem) {
                $lbItem = $rgItem['latest_booking'] ?? null;
                $gHasGst = !empty($rgItem['has_gst']) || !empty($lbItem['has_gst']);
                $gName = trim((string) ($rgItem['company_name'] ?? ($lbItem['company_name'] ?? '')));
                $gNo = trim((string) ($rgItem['company_gst'] ?? ($lbItem['company_gst'] ?? '')));
                if ($gHasGst && ($gName !== '' || $gNo !== '')) {
                  $gKey = md5(mb_strtolower($gName . '|' . $gNo));
                  if (!isset($uniqueAssignGstBusinesses[$gKey])) {
                    $uniqueAssignGstBusinesses[$gKey] = [
                      'key' => $gKey,
                      'label' => $gName !== '' ? ($gName . ($gNo !== '' ? ' (' . $gNo . ')' : '')) : $gNo,
                    ];
                  }
                }
              }
            @endphp
          </div>

          <!-- Regular Guest Search Card (Right Card when Guest Type = Regular, Exact Match to Arrivals Add Form) -->
          <div id="assign-regular-box"
            class="{{ $isRegularInit ? '' : 'd-none' }} pms-flex-1 pms-min-w-0 w-100 p-3 pms-bg-indigo-50-50 border pms-border-dashed pms-border-indigo-300 rounded-3 d-flex flex-column justify-content-between pms-gap-3">
            <div class="pms-space-y-3">
              <div class="d-flex align-items-center justify-content-between border-bottom pms-border-indigo-200-70 pb-2">
                <span class="pms-text-xs fw-bolder pms-text-indigo-700 text-uppercase pms-tracking-wider d-flex align-items-center pms-gap-1-5">
                  <i class="fa-solid fa-user-check"></i> Regular Guest Search
                </span>
                <span
                  class="pms-text-10px fw-bold pms-text-indigo-600 bg-white border pms-border-indigo-200 px-2 pms-py-0-5 rounded-pill">Search
                  &amp; Add to Table</span>
              </div>

              <div>
                <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-600 text-uppercase pms-tracking-wider">Filter by Company
                  / GST Business</label>
                <select id="assign-regular-company-filter" class="pms-input-field w-100">
                  <option value="">-- All Companies &amp; Businesses --</option>
                  @foreach($d['companies'] ?? [] as $comp)
                    <option value="comp:{{ $comp['id'] }}" data-filter-type="company" data-company-id="{{ $comp['id'] }}">
                      {{ $comp['name'] }}{{ !empty($comp['gstin']) ? ' (' . $comp['gstin'] . ')' : '' }}
                    </option>
                  @endforeach
                  @foreach($uniqueAssignGstBusinesses as $gstBiz)
                    <option value="gst:{{ $gstBiz['key'] }}" data-filter-type="gst" data-gst-key="{{ $gstBiz['key'] }}">
                      {{ $gstBiz['label'] }}
                    </option>
                  @endforeach
                </select>
              </div>

              <div>
                <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-600 text-uppercase pms-tracking-wider">Search Regular
                  Guest (Mobile / Name)</label>
                <select id="assign-regular-guest-select" onchange="onAssignRegularGuestChange(this)"
                  class="pms-input-field w-100 fw-semibold">
                  <option value="">-- Search Mobile Number or Guest Name --</option>
                  @foreach($d['regular_guests'] ?? [] as $rg)
                    @php
                      $rgLb = $rg['latest_booking'] ?? null;
                      $rgCompId = $rg['company_id'] ?? ($rg['company']['id'] ?? ($rgLb['company_id'] ?? ($rgLb['company']['id'] ?? '')));
                      $rgCompObj = $rg['company'] ?? ($rgLb['company'] ?? null);
                      $rgHasGst = !empty($rg['has_gst']) || !empty($rgLb['has_gst']);
                      $rgGstName = $rg['company_name'] ?? ($rgLb['company_name'] ?? '');
                      $rgGstNo = $rg['company_gst'] ?? ($rgLb['company_gst'] ?? '');
                      $rgGstAddr = $rg['company_address'] ?? ($rgLb['company_address'] ?? '');
                      $rgGstKey = ($rgHasGst && (trim((string) $rgGstName) !== '' || trim((string) $rgGstNo) !== '')) ? md5(mb_strtolower(trim((string) $rgGstName) . '|' . trim((string) $rgGstNo))) : '';
                      $rgFullName = trim((($rg['title']['name'] ?? '') ? $rg['title']['name'] . ' ' : '') . ($rg['guest_name'] ?? ''));
                    @endphp
                    <option value="{{ $rg['id'] }}" data-title-id="{{ $rg['title_id'] ?? '' }}"
                      data-name="{{ $rg['guest_name'] ?? '' }}" data-fullname="{{ $rgFullName }}"
                      data-mobile="{{ $rg['mobile'] ?? '' }}" data-email="{{ $rg['email'] ?? '' }}"
                      data-city="{{ $rg['city'] ?? '' }}" data-address="{{ $rg['guest_address'] ?? '' }}"
                      data-nationality-id="{{ $rg['nationality_id'] ?? '' }}" data-has-gst="{{ $rgHasGst ? '1' : '0' }}"
                      data-gst-key="{{ $rgGstKey }}" data-comp-name="{{ $rgGstName }}" data-comp-gst="{{ $rgGstNo }}"
                      data-comp-addr="{{ $rgGstAddr }}" data-company-id="{{ $rgCompId }}"
                      data-company-name-ref="{{ $rgCompObj['name'] ?? '' }}"
                      data-company-gstin-ref="{{ $rgCompObj['gstin'] ?? '' }}"
                      data-company-addr-ref="{{ $rgCompObj['address'] ?? '' }}"
                      data-company-disc-type="{{ $rgCompObj['discount_type'] ?? 'percentage' }}"
                      data-company-disc-val="{{ (float) ($rgCompObj['discount_value'] ?? 0) }}"
                      data-id-type="{{ $rg['id_card_type_id'] ?? '' }}" data-id-num="{{ $rg['id_card_number'] ?? '' }}"
                      data-has-priv="{{ !empty($rg['has_privilege_card']) ? '1' : '0' }}"
                      data-priv-no="{{ $rg['privilege_card_no'] ?? '' }}" {{ (string) ($d['guest_id'] ?? '') === (string) $rg['id'] ? 'selected' : '' }}>
                      {{ $rg['mobile'] ?: 'No Mobile' }} — {{ $rgFullName }}
                    </option>
                  @endforeach
                </select>
              </div>

              <div
                class="regular-history-bar d-none pms-p-2-5 bg-white border pms-border-indigo-200 rounded-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="regular-history-summary pms-text-11px fw-bold pms-text-indigo-900 d-flex align-items-center pms-gap-1-5">
                  <i class="fa-solid fa-clock-rotate-left pms-text-indigo-600"></i>
                  <span>Select a guest to view history</span>
                </div>
                <button type="button" onclick="openRegularGuestHistoryFromBlock(this)"
                  class="d-inline-flex align-items-center gap-1 pms-px-2-5 py-1 rounded-1 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-11px fw-bold pms-cursor-pointer">
                  <i class="fa-solid fa-history"></i> History
                </button>
              </div>
            </div>

            <div class="d-flex align-items-center gap-2 pt-2 border-top pms-border-indigo-200-70">
              <button type="button" onclick="addAssignRegularGuestToTable()"
                class="pms-flex-1 pms-h-9 pms-px-3 rounded-2 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold d-inline-flex align-items-center justify-content-center pms-gap-1-5 pms-cursor-pointer shadow-sm">
                <i class="fa-solid fa-user-plus"></i> Add Guest to Table
              </button>
              <button type="button" onclick="clearAssignRegularGuestPicker()"
                class="pms-h-9 pms-px-3 rounded-2 bg-white pms-hover-bg-slate-100 border pms-border-slate-300 pms-text-slate-700 pms-text-xs fw-bold pms-cursor-pointer">
                Clear
              </button>
            </div>
          </div>

          <!-- Corporate Company Picker (Right Card when Guest Type = Corporate / Company) -->
          <div id="assign-corporate-box"
            class="{{ $isCorporateInit ? '' : 'd-none' }} pms-flex-1 pms-min-w-0 w-100 p-3 pms-sm-p-5 pms-bg-emerald-50-50 border pms-border-dashed pms-border-emerald-400 rounded-3 pms-space-y-3">
            <div>
              <div class="d-flex align-items-center justify-content-between gap-2 pms-mb-1-5">
                <label class="d-block pms-text-10-5px fw-bolder pms-text-emerald-800 text-uppercase pms-tracking-wider">
                  <i class="fa-solid fa-building me-1"></i> Company Name
                </label>
                <span id="assign-company-discount-notice"
                  class="d-none pms-text-10px fw-bold pms-text-emerald-700 pms-bg-emerald-100 border pms-border-emerald-300 px-2 pms-py-0-5 rounded-pill"></span>
              </div>
              <select id="assign-company-select" onchange="onAssignCompanyChange(this)"
                class="pms-input-field w-100 fw-semibold pms-border-emerald-400">
                <option value="">-- Select Corporate Account --</option>
                @foreach($d['companies'] ?? [] as $comp)
                  <option value="{{ $comp['id'] }}" data-name="{{ $comp['name'] }}" data-gstin="{{ $comp['gstin'] ?? '' }}"
                    data-address="{{ $comp['address'] ?? '' }}"
                    data-disc-type="{{ $comp['discount_type'] ?? 'percentage' }}"
                    data-disc-val="{{ (float) ($comp['discount_value'] ?? 0) }}"
                    data-food-type="{{ $comp['food_discount'] ?? 'percentage' }}"
                    data-food-val="{{ (float) ($comp['food_value'] ?? 0) }}" {{ (string) ($d['company_id'] ?? '') === (string) $comp['id'] ? 'selected' : '' }}>
                    {{ $comp['name'] }}{{ !empty($comp['gstin']) ? ' (' . $comp['gstin'] . ')' : '' }}
                  </option>
                @endforeach
                <option value="new" {{ $isNewCompInit ? 'selected' : '' }}>+ Register New Company</option>
              </select>
            </div>

            <!-- New Company Registration Fields -->
            <div id="assign-new-company-fields"
              class="{{ $isNewCompInit ? '' : 'd-none' }} border-top pms-border-emerald-200 pms-pt-3 pms-space-y-2-5">
              <div>
                <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-600 text-uppercase pms-tracking-wider">New Company
                  Name</label>
                <input type="text" id="assign-new-comp-name" value="{{ $d['new_company_name'] ?? '' }}"
                  class="pms-input-field w-100" placeholder="Full Corporate Entity Name">
              </div>
              <div>
                <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-600 text-uppercase pms-tracking-wider">Company
                  Address</label>
                <input type="text" id="assign-new-comp-address" value="{{ $d['new_company_address'] ?? '' }}"
                  class="pms-input-field w-100" placeholder="Billing Address">
              </div>
              <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5">
                <div>
                  <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-600 text-uppercase pms-tracking-wider">GSTIN</label>
                  <input type="text" id="assign-new-comp-gstin" value="{{ $d['new_company_gstin'] ?? '' }}"
                    class="pms-input-field w-100 font-monospace" placeholder="29ABCDE1234F1Z5">
                </div>
                <div>
                  <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-600 text-uppercase pms-tracking-wider">Corporate
                    Phone</label>
                  <input type="text" id="assign-new-comp-phone" value="{{ $d['new_company_phone'] ?? '' }}"
                    class="pms-input-field w-100" placeholder="Office / Mobile">
                </div>
              </div>
              <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5">
                <div class="pms-p-2-5 bg-white border pms-border-emerald-300 rounded-2">
                  <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-emerald-700 text-uppercase pms-tracking-wider">Corporate
                    Room Discount</label>
                  <div class="d-flex align-items-center pms-gap-1-5">
                    <select id="assign-new-comp-disc-type" onchange="syncNewCompanyAssignDiscount()"
                      class="pms-h-8 px-2 pms-text-xs fw-bold rounded-2 border pms-border-slate-300 bg-white">
                      <option value="percentage">%</option>
                      <option value="amount">₹</option>
                    </select>
                    <input type="number" id="assign-new-comp-disc-val" min="0" step="any"
                      oninput="syncNewCompanyAssignDiscount()"
                      class="w-100 pms-h-8 pms-px-2-5 pms-text-xs font-monospace fw-bold rounded-2 border pms-border-slate-300 bg-white"
                      placeholder="e.g. 10">
                  </div>
                </div>
                <div class="pms-p-2-5 bg-white border pms-border-emerald-300 rounded-2">
                  <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-emerald-700 text-uppercase pms-tracking-wider">Restaurant
                    Food Discount</label>
                  <div class="d-flex align-items-center pms-gap-1-5">
                    <select id="assign-new-comp-food-type" onchange="syncNewCompanyAssignFoodDiscount()"
                      class="pms-h-8 px-2 pms-text-xs fw-bold rounded-2 border pms-border-slate-300 bg-white">
                      <option value="percentage">%</option>
                      <option value="amount">₹</option>
                    </select>
                    <input type="number" id="assign-new-comp-food-val" min="0" step="any"
                      oninput="syncNewCompanyAssignFoodDiscount()"
                      class="w-100 pms-h-8 pms-px-2-5 pms-text-xs font-monospace fw-bold rounded-2 border pms-border-slate-300 bg-white"
                      placeholder="e.g. 10">
                  </div>
                </div>
              </div>
            </div>

            <!-- Corporate Food Advance & Food Discount -->
            <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5 pt-1">
              <div class="pms-p-2-5 bg-white border pms-border-emerald-300 rounded-2">
                <label class="d-block pms-text-10px fw-bolder pms-text-emerald-800 text-uppercase pms-tracking-wider mb-1">
                  <i class="fa-solid fa-utensils pms-text-emerald-600 me-1"></i> Company Food Advance (₹)
                </label>
                <input type="number" id="assign-company-food-advance" min="0" step="any"
                  value="{{ (float) ($d['food_advance'] ?? 0) }}"
                  class="w-100 pms-h-8 pms-px-2-5 pms-text-xs font-monospace fw-bold rounded-2 border pms-border-slate-300 bg-white"
                  placeholder="0">
              </div>
              <div class="pms-p-2-5 bg-white border pms-border-emerald-300 rounded-2">
                <label class="d-block pms-text-10px fw-bolder pms-text-emerald-800 text-uppercase pms-tracking-wider mb-1">
                  <i class="fa-solid fa-percent pms-text-emerald-600 me-1"></i> Company Food Discount
                </label>
                <div class="d-flex align-items-center pms-gap-1-5">
                  <select id="assign-company-food-discount-type"
                    class="pms-h-8 px-2 pms-text-xs fw-bold rounded-2 border pms-border-slate-300 bg-white">
                    <option value="percentage" {{ ($d['food_discount'] ?? 'percentage') === 'percentage' ? 'selected' : '' }}>%</option>
                    <option value="amount" {{ ($d['food_discount'] ?? '') === 'amount' ? 'selected' : '' }}>₹</option>
                  </select>
                  <input type="number" id="assign-company-food-discount-val" min="0" step="any"
                    value="{{ (float) ($d['food_value'] ?? 0) }}"
                    class="w-100 pms-h-8 pms-px-2-5 pms-text-xs font-monospace fw-bold rounded-2 border pms-border-slate-300 bg-white"
                    placeholder="0">
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Excel-Style Multi-Guest & Room Allocation Table (Exact Match to Arrivals Add Form) -->
        <style>
          .assign-guest-excel-table {
            width: 100%;
            min-width: 1586px;
            table-layout: fixed;
            border-collapse: collapse;
            font-size: 12px;
          }

          .assign-guest-excel-table th,
          .assign-guest-excel-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 8px;
            vertical-align: top;
            box-sizing: border-box;
          }

          .assign-guest-excel-table thead th {
            background: #dbeafe;
            color: #0f172a;
            font-weight: 800;
            font-size: 11px;
            white-space: nowrap;
            text-align: left;
            letter-spacing: 0.02em;
          }

          .assign-guest-excel-table tbody td {
            background: #ffffff;
          }

          .assign-guest-excel-table tbody tr:hover td {
            background: #f8fafc;
          }

          .assign-guest-excel-table input[type="text"],
          .assign-guest-excel-table input[type="email"],
          .assign-guest-excel-table input[type="number"],
          .assign-guest-excel-table select {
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

          .assign-guest-excel-table input:focus,
          .assign-guest-excel-table select:focus {
            background: #ffffff;
            border-color: #4f46e5;
            outline: none;
            box-shadow: 0 0 0 2px rgba(79, 70, 229, 0.12);
          }

          .assign-guest-excel-table select.assign-g-title {
            width: 64px !important;
            flex-shrink: 0;
          }

          .assign-guest-excel-table .bs-grid>*,
          .assign-guest-excel-table .grid>* {
            min-width: 0;
          }

          .assign-guest-excel-table .select2-container {
            width: 100% !important;
            max-width: 100% !important;
            min-width: 0 !important;
          }
        </style>
        <div class="bg-white border pms-border-slate-200 rounded-3 shadow-sm overflow-hidden">
          <div
            class="px-3 pms-py-2-5 pms-bg-slate-50 border-bottom pms-border-slate-200 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h4 class="pms-text-xs fw-bolder pms-text-slate-900 text-uppercase pms-tracking-wider m-0 d-flex align-items-center gap-2">
              <i class="fa-solid fa-users pms-text-indigo-600"></i> Guest Details
            </h4>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <div class="d-inline-flex flex-wrap align-items-center pms-gap-1-5 bg-white border pms-border-slate-200 rounded-2 p-1">
                <select id="assign-universal-category-select" onchange="onAssignUniversalCategoryChange(this.value)"
                  class="pms-h-7 px-2 pms-text-xs fw-semibold pms-text-slate-700 pms-bg-slate-50 border pms-border-slate-200 rounded-1 pms-focus-outline-none pms-focus-border-indigo-500 pms-max-w-140px">
                  <option value="">All Categories</option>
                  @foreach(($categories ?? \App\Models\RoomCategory::where('status', 'Active')->get()) as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                  @endforeach
                </select>
                <select id="assign-universal-floor-select" onchange="onAssignUniversalFloorChange(this.value)"
                  class="pms-h-7 px-2 pms-text-xs fw-semibold pms-text-slate-700 pms-bg-slate-50 border pms-border-slate-200 rounded-1 pms-focus-outline-none pms-focus-border-indigo-500 pms-max-w-120px">
                  <option value="">All Floors</option>
                  @foreach(($floors ?? \App\Models\Floor::where('status', 'Active')->orderBy('floor', 'asc')->get()) as $fl)
                    <option value="{{ $fl->id }}">Floor {{ $fl->floor }}</option>
                  @endforeach
                </select>
                <input type="number" id="assign-universal-tariff-input" min="0" step="any" placeholder="Tariff (₹)"
                  oninput="applyAssignUniversalTariff(true)"
                  class="pms-w-28 pms-h-7 px-2 pms-text-xs font-monospace fw-bold pms-text-emerald-700 pms-bg-slate-50 border pms-border-slate-200 rounded-1 pms-focus-outline-none pms-focus-border-emerald-500">
                <button type="button" id="btn-assign-clear-guest-table" onclick="clearAssignGuestTableData()"
                  title="Clear all data in Guest Details table"
                  class="pms-px-2-5 pms-h-7 rounded-1 pms-bg-rose-50 pms-hover-bg-rose-100 pms-text-rose-700 border pms-border-rose-200 pms-text-11px fw-bold d-inline-flex align-items-center gap-1 pms-cursor-pointer pms-transition-colors">
                  <i class="fa-solid fa-eraser pms-text-10px"></i> Clear
                </button>
              </div>
              <button type="button" id="btn-assign-add-guest" onclick="addAssignGuestRow()"
                class="pms-px-3 pms-py-1-5 rounded-2 bg-white pms-hover-bg-amber-50 border pms-border-amber-400 pms-text-slate-900 pms-text-xs fw-bold d-inline-flex align-items-center pms-gap-1-5 pms-cursor-pointer pms-transition-colors pms-disabled-opacity-45 pms-disabled-cursor-not-allowed shadow-sm">
                <i class="fa-solid fa-user-plus pms-text-11px"></i> Add Guest
              </button>
            </div>
          </div>

          <div class="overflow-x-auto w-100">
            <table id="assign-guests-table" class="assign-guest-excel-table">
              <thead>
                <tr>
                  <th class="text-center" style="width: 44px;">SL</th>
                  <th style="width: 180px;">Name <span class="pms-text-rose-600">*</span></th>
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
              <tbody id="assign-guests-container"></tbody>
            </table>
          </div>
        </div>

        <!-- Selected Company Details Preview (Below Guest Details, matching Arrivals Add Form) -->
        <div id="assign-regular-company-preview"
          class="d-none pms-p-3-5 pms-bg-emerald-50-60 border pms-border-emerald-300 rounded-3 pms-text-xs pms-space-y-1-5 shadow-sm">
          <div class="d-flex align-items-center justify-content-between gap-2 border-bottom pms-border-emerald-200 pms-pb-1-5">
            <span class="fw-bold pms-text-emerald-900 d-flex align-items-center pms-gap-1-5">
              <i class="fa-solid fa-building pms-text-emerald-600"></i>
              <span id="assign-reg-comp-name">-</span>
            </span>
            <span id="assign-reg-comp-disc-badge"
              class="pms-text-10px fw-bold pms-bg-emerald-100 pms-text-emerald-800 px-2 pms-py-0-5 rounded-pill"></span>
          </div>
          <div class="d-flex flex-wrap pms-gap-x-4 pms-gap-y-1 pms-text-11px pms-text-slate-700">
            <span><strong>GSTIN:</strong> <span id="assign-reg-comp-gstin" class="font-monospace">-</span></span>
            <span><strong>Address:</strong> <span id="assign-reg-comp-addr">-</span></span>
          </div>
        </div>

        <!-- Bottom Section: Meal Plan, Extra Services, Billing & Settlement (Exact Match to Arrivals Add Form) -->
        <div
          class="bg-white pms-p-3-5 pms-sm-p-4 rounded-3 border pms-border-slate-200 shadow-sm d-flex flex-column pms-gap-3 w-100 pms-min-w-0">

          <!-- Top Billing Row: Meal Plan, Extra Services, Tariff Summary (auto-fit responsive) -->
          <div class="bs-grid pms-gap-3 align-items-start" style="grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));">
            <!-- Meal Plan Searchable Dropdown -->
            <div class="pms-bg-slate-50-70 border pms-border-slate-200 rounded-3 pms-p-2-5">
              <label for="assign-plan-select"
                class="d-flex align-items-center justify-content-between pms-text-10px fw-bolder pms-mb-1-5 pms-text-slate-500 text-uppercase pms-tracking-wider">
                <span><i class="fa-solid fa-list-check pms-text-indigo-500 me-1"></i> Meal Plan</span>
                <span id="assign-plan-rate-label" class="pms-text-9px fw-bold font-monospace pms-text-indigo-600">+₹ 0 /
                  night</span>
              </label>
              <select id="assign-plan-select" onchange="onAssignRateOrPlanChange()"
                class="pms-input-field w-100 fw-bold pms-cursor-pointer">
                <option value="" data-price="0">None / Room Only (EP) - ₹ 0</option>
                @foreach($d['plans'] ?? [] as $pl)
                  <option value="{{ $pl['id'] }}" data-price="{{ (float) $pl['price'] }}" {{ (string) ($d['plan_id'] ?? '') === (string) $pl['id'] ? 'selected' : '' }}>
                    {{ $pl['plan_name'] }} (₹ {{ number_format(round((float) $pl['price'])) }}/night)
                  </option>
                @endforeach
              </select>
            </div>

            <!-- Add Extra Services (Searchable Multi-Add) -->
            <div id="assign-extra-services-section"
              class="pms-bg-emerald-50-40 border pms-border-emerald-200-80 rounded-3 pms-p-2-5 pms-space-y-2">
              <label for="assign-extra-service-select"
                class="d-flex align-items-center justify-content-between pms-text-10px fw-bolder pms-text-emerald-800 text-uppercase pms-tracking-wider">
                <span><i class="fa-solid fa-bell-concierge pms-text-emerald-600 me-1"></i> Add Extra Services</span>
                <span class="pms-text-9px fw-bold pms-text-emerald-700 pms-normal-case"><i
                    class="fa-solid fa-magnifying-glass"></i> Searchable</span>
              </label>
              <select id="assign-extra-service-select" class="pms-input-field w-100 pms-text-xs fw-semibold">
                <option value="">-- Search &amp; Add Extra Service --</option>
                @foreach($d['hotel_services'] ?? [] as $hs)
                  <option value="{{ $hs['id'] }}" data-name="{{ $hs['name'] }}" data-code="{{ $hs['code'] ?? '' }}"
                    data-price="{{ (float) ($hs['price'] ?? 0) }}">
                    {{ $hs['name'] }}{{ !empty($hs['code']) ? ' [' . $hs['code'] . ']' : '' }} —
                    ₹{{ number_format((float) ($hs['price'] ?? 0), 2) }}
                  </option>
                @endforeach
              </select>
              <div id="assign-extra-services-list" class="pms-space-y-1-5 d-none"></div>
            </div>

            <!-- Room Tariff, Meal Plan, Extra Services & Subtotal Summary -->
            <div class="d-flex flex-column gap-2">
              <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-2 pms-p-2-5">
                <div
                  class="d-flex justify-content-between align-items-center pms-mb-0-5 pms-text-9px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wide">
                  <span>Room Tariff (<span id="assign-calc-nights">{{ $d['nights'] ?? 1 }}</span>N)</span>
                  <span id="assign-calc-rate-label" class="font-monospace pms-text-slate-600">₹ 0 / night</span>
                </div>
                <div class="d-flex justify-content-between align-items-baseline">
                  <span class="pms-text-xs fw-bold pms-text-slate-800">Total Room Tariff:</span>
                  <span id="assign-calc-tariff" class="pms-text-sm fw-bolder pms-text-slate-900 font-monospace">₹ 0</span>
                </div>
              </div>

              <div class="pms-bg-amber-50-70 border pms-border-amber-200 rounded-2 pms-p-2-5">
                <div class="d-flex justify-content-between align-items-baseline">
                  <span class="pms-text-xs fw-bold pms-text-amber-900"><i class="fa-solid fa-utensils pms-text-amber-600 me-1"></i>
                    Meal Plan (<span id="assign-calc-plan-name">None</span>):</span>
                  <span id="assign-calc-meal" class="pms-text-xs fw-bolder pms-text-amber-800 font-monospace">+ ₹ 0</span>
                </div>
              </div>

              <div id="assign-calc-extra-services-row"
                class="d-none pms-bg-emerald-50-70 border pms-border-emerald-200 rounded-2 pms-p-2-5">
                <div class="d-flex justify-content-between align-items-baseline">
                  <span class="pms-text-xs fw-bold pms-text-emerald-900"><i
                      class="fa-solid fa-bell-concierge pms-text-emerald-600 me-1"></i> Extra Services (<span
                      id="assign-calc-extra-services-count">0</span>):</span>
                  <span id="assign-calc-extra-services-total" class="pms-text-xs fw-bolder pms-text-emerald-700 font-monospace">+ ₹
                    0</span>
                </div>
              </div>

              <div class="pms-bg-slate-100 border pms-border-slate-200 rounded-2 p-2 d-flex justify-content-between align-items-baseline">
                <span class="pms-text-10px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider">Subtotal (Room +
                  Meal):</span>
                <span id="assign-calc-subtotal" class="pms-text-xs fw-bolder pms-text-slate-900 font-monospace">₹ 0</span>
              </div>
            </div>
          </div>

          <!-- Privilege Club Discount Override (when applicable) -->
          <div id="assign-privilege-box"
            class="{{ ($hasPriv || $isPrivilegeInit) ? '' : 'd-none' }} pms-bg-emerald-50-60 border pms-border-emerald-200 rounded-3 pms-p-3 pms-space-y-2">
            <div class="d-flex align-items-center justify-content-between gap-2">
              <span class="pms-text-xs fw-bold pms-text-emerald-900 d-inline-flex align-items-center pms-gap-1-5">
                <i class="fa-solid fa-crown pms-text-amber-500"></i> Privilege Club Discount Applied
              </span>
              <span id="assign-priv-card-badge"
                class="pms-text-10px font-monospace fw-bold pms-text-emerald-800 bg-white border pms-border-emerald-200 px-2 pms-py-0-5 rounded-1">{{ $d['privilege_card_no'] ?: 'Privilege' }}</span>
            </div>
            <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5">
              <div>
                <label class="d-block pms-text-10px fw-bold pms-text-emerald-800 text-uppercase mb-1">Room Discount</label>
                <div class="d-flex align-items-center pms-gap-1-5">
                  <select id="assign-priv-room-type"
                    class="pms-h-8 px-2 pms-text-xs fw-bold rounded-2 border pms-border-emerald-300 bg-white"
                    onchange="syncPrivilegeRoomDiscount()">
                    <option value="percentage" {{ ($d['privilege_room_discount_type'] ?? 'percentage') === 'percentage' ? 'selected' : '' }}>%</option>
                    <option value="amount" {{ ($d['privilege_room_discount_type'] ?? '') === 'amount' ? 'selected' : '' }}>₹
                    </option>
                  </select>
                  <input type="number" id="assign-priv-room-val" min="0" step="any"
                    value="{{ $d['privilege_room_discount_value'] ?? 0 }}"
                    class="w-100 pms-h-8 pms-px-2-5 pms-text-xs font-monospace fw-bold rounded-2 border pms-border-emerald-300 bg-white"
                    oninput="syncPrivilegeRoomDiscount()">
                </div>
              </div>
              <div>
                <label class="d-block pms-text-10px fw-bold pms-text-emerald-800 text-uppercase mb-1">Food Discount</label>
                <div class="d-flex align-items-center pms-gap-1-5">
                  <select id="assign-priv-food-type"
                    class="pms-h-8 px-2 pms-text-xs fw-bold rounded-2 border pms-border-emerald-300 bg-white"
                    onchange="calculateAssignBilling()">
                    <option value="percentage" {{ ($d['privilege_food_discount_type'] ?? 'percentage') === 'percentage' ? 'selected' : '' }}>%</option>
                    <option value="amount" {{ ($d['privilege_food_discount_type'] ?? '') === 'amount' ? 'selected' : '' }}>₹
                    </option>
                  </select>
                  <input type="number" id="assign-priv-food-val" min="0" step="any"
                    value="{{ $d['privilege_food_discount_value'] ?? 0 }}"
                    class="w-100 pms-h-8 pms-px-2-5 pms-text-xs font-monospace fw-bold rounded-2 border pms-border-emerald-300 bg-white"
                    oninput="calculateAssignBilling()">
                </div>
              </div>
            </div>
          </div>

          <!-- Dynamic Calculation & Billing Breakdown Panel (Auto-fit responsive row wrapping) -->
          <div class="bs-grid pms-gap-3 align-items-start" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));">

            <!-- Discount Configuration Panel -->
            <div class="bg-white border pms-border-slate-200 rounded-2 pms-p-2-5">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="d-block pms-text-10px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider m-0">
                  <i class="fa-solid fa-tags pms-text-indigo-500 me-1"></i> Discount
                </label>
                <div id="assign-calc-disc-row" class="pms-text-xs fw-bolder pms-text-emerald-700 font-monospace d-none">
                  <span id="assign-calc-discount">- ₹ 0</span>
                </div>
              </div>

              @php $isPctInit = ($d['discount_percentage'] ?? 0) > 0 || (($d['discount_amount'] ?? 0) <= 0); @endphp
              <div class="d-flex gap-2 mb-2">
                <label id="assign-disc-pct-pill"
                  class="pms-flex-1 d-flex align-items-center justify-content-center pms-gap-1-5 pms-p-1-5 rounded-1 pms-text-11px pms-cursor-pointer user-select-none {{ $isPctInit ? 'pms-bg-indigo-50 border pms-border-indigo-400 fw-bold pms-text-indigo-700' : 'bg-white border pms-border-slate-300 fw-bold pms-text-slate-600' }}">
                  <input type="radio" name="assign_disc_radio" value="pct" {{ $isPctInit ? 'checked' : '' }}
                    onchange="onAssignDiscModePillChange('pct')" class="pms-accent-indigo-600 m-0 pms-w-3-5 pms-h-3-5">
                  <span>%</span>
                </label>
                <label id="assign-disc-amt-pill"
                  class="pms-flex-1 d-flex align-items-center justify-content-center pms-gap-1-5 pms-p-1-5 rounded-1 pms-text-11px pms-cursor-pointer user-select-none {{ !$isPctInit ? 'pms-bg-indigo-50 border pms-border-indigo-400 fw-bold pms-text-indigo-700' : 'bg-white border pms-border-slate-300 fw-bold pms-text-slate-600' }}">
                  <input type="radio" name="assign_disc_radio" value="amt" {{ !$isPctInit ? 'checked' : '' }}
                    onchange="onAssignDiscModePillChange('amt')" class="pms-accent-indigo-600 m-0 pms-w-3-5 pms-h-3-5">
                  <span>₹</span>
                </label>
              </div>
              <select id="assign-disc-mode" class="d-none" onchange="calculateAssignBilling()">
                <option value="pct" {{ $isPctInit ? 'selected' : '' }}>%</option>
                <option value="amt" {{ !$isPctInit ? 'selected' : '' }}>₹</option>
              </select>

              <input type="number" id="assign-discount-input" min="0" step="any"
                value="{{ ($d['discount_percentage'] ?? 0) > 0 ? $d['discount_percentage'] : round((float) ($d['discount_amount'] ?? 0)) }}"
                class="pms-input-field w-100 font-monospace fw-bold" oninput="calculateAssignBilling()">

              <div id="assign-calc-food-priv-row"
                class="d-none pms-text-10px fw-bold pms-text-amber-700 pms-mt-1-5 d-flex align-items-center justify-content-between">
                <span><i class="fa-solid fa-crown pms-text-amber-500 me-1"></i> Food Priv:</span>
                <strong id="assign-calc-food-priv" class="font-monospace">-</strong>
              </div>
            </div>

            <!-- GST / Tax Configuration Panel -->
            <div class="bg-white border pms-border-slate-200 rounded-2 pms-p-2-5">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="d-block pms-text-10px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider m-0">
                  <i class="fa-solid fa-receipt pms-text-indigo-500 me-1"></i> GST / Tax (<span
                    id="assign-calc-gst-pct">0</span>% <span id="assign-calc-gst-mode">Excl.</span>)
                </label>
                <span id="assign-calc-gst" class="pms-text-xs fw-bolder pms-text-indigo-700 font-monospace">+ ₹ 0</span>
              </div>

              @php $isIncGstInit = ($d['gst_type'] ?? 'exclusive') === 'inclusive'; @endphp
              <div class="d-flex gap-2 mb-2">
                <label id="assign-gst-inc-pill"
                  class="pms-flex-1 d-flex align-items-center justify-content-center pms-gap-1-5 pms-p-1-5 rounded-1 pms-text-11px pms-cursor-pointer user-select-none {{ $isIncGstInit ? 'pms-bg-indigo-50 border pms-border-indigo-400 fw-bold pms-text-indigo-700' : 'bg-white border pms-border-slate-300 fw-bold pms-text-slate-600' }}">
                  <input type="radio" name="assign_gst_type" id="assign-gst-inc" value="inclusive" {{ $isIncGstInit ? 'checked' : '' }} onchange="onAssignGstPillChange()" class="pms-accent-indigo-600 m-0 pms-w-3-5 pms-h-3-5">
                  <span>Inc. GST</span>
                </label>
                <label id="assign-gst-excl-pill"
                  class="pms-flex-1 d-flex align-items-center justify-content-center pms-gap-1-5 pms-p-1-5 rounded-1 pms-text-11px pms-cursor-pointer user-select-none {{ !$isIncGstInit ? 'pms-bg-indigo-50 border pms-border-indigo-400 fw-bold pms-text-indigo-700' : 'bg-white border pms-border-slate-300 fw-bold pms-text-slate-600' }}">
                  <input type="radio" name="assign_gst_type" id="assign-gst-excl" value="exclusive" {{ !$isIncGstInit ? 'checked' : '' }} onchange="onAssignGstPillChange()" class="pms-accent-indigo-600 m-0 pms-w-3-5 pms-h-3-5">
                  <span>Excl. GST</span>
                </label>
              </div>

              <select id="assign-gst-select" class="pms-input-field w-100 font-monospace fw-bold pms-cursor-pointer"
                onchange="calculateAssignBilling()">
                <option value="0" data-id="">0% GST (Exempt)</option>
                @foreach($d['gst_percentages'] ?? [] as $g)
                  <option value="{{ (float) $g['gst_percentage'] }}" data-id="{{ $g['id'] }}" {{ (float) ($d['gst_percentage'] ?? 0) == (float) $g['gst_percentage'] ? 'selected' : '' }}>
                    {{ (float) $g['gst_percentage'] }}% GST
                  </option>
                @endforeach
              </select>

              <div
                class="d-flex justify-content-between align-items-center pms-text-10px pms-text-slate-500 pms-mt-1-5 pt-1 border-top pms-border-slate-100 font-monospace">
                <span>CGST (<span id="assign-calc-cgst-pct">0</span>%): <strong id="assign-calc-cgst"
                    class="pms-text-indigo-700">+ ₹ 0</strong></span>
                <span>SGST (<span id="assign-calc-sgst-pct">0</span>%): <strong id="assign-calc-sgst"
                    class="pms-text-indigo-700">+ ₹ 0</strong></span>
              </div>
            </div>

            <!-- Payable + Advance -->
            <div class="pms-bg-slate-50-70 border pms-border-slate-200 rounded-2 pms-p-2-5 d-flex flex-column gap-2">
              <div
                class="pms-bg-linear-to-r pms-from-indigo-50 pms-to-emerald-50 border pms-border-indigo-200 rounded-2 p-2 d-flex justify-content-between align-items-center">
                <span class="pms-text-10px fw-bolder pms-text-indigo-700 text-uppercase pms-tracking-wider">Payable Amount:</span>
                <span id="assign-calc-payable" class="pms-text-sm fw-bolder pms-text-indigo-800 font-monospace">₹ 0</span>
              </div>
              <div class="bs-grid pms-grid-cols-2 gap-2">
                <div>
                  <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-500 text-uppercase pms-tracking-wider">Advance
                    (₹)</label>
                  <input type="number" id="assign-advance-input" min="0" step="1"
                    value="{{ round((float) ($d['advance_amount'] ?? 0)) }}"
                    class="pms-input-field w-100 font-monospace fw-bold" oninput="calculateAssignBilling()">
                </div>
                <div>
                  <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-500 text-uppercase pms-tracking-wider">Less
                    Advance</label>
                  <div
                    class="pms-input-field w-100 d-flex align-items-center justify-content-end font-monospace fw-bold pms-text-emerald-700 bg-white">
                    <span id="assign-calc-advance">- ₹ 0</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Balance + Remarks -->
            <div class="pms-bg-slate-50-70 border pms-border-slate-200 rounded-2 pms-p-2-5 d-flex flex-column gap-2">
              <div class="bg-white border pms-border-slate-200 rounded-2 p-2 d-flex justify-content-between align-items-center">
                <span class="pms-text-10px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider">Remaining Amount:</span>
                <span id="assign-calc-balance" class="pms-text-sm fw-bolder pms-text-rose-700 font-monospace">₹ 0</span>
              </div>
              <div>
                <label class="d-block pms-text-10px fw-bolder mb-1 pms-text-slate-500 text-uppercase pms-tracking-wider">Remarks</label>
                <input type="text" id="assign-remarks-input" value="{{ $d['remarks'] ?? '' }}"
                  class="pms-input-field w-100" placeholder="Transaction ID, UPI Ref, or Notes">
              </div>
            </div>

          </div>

          <!-- Info + Action Buttons Footer (Exact Match to Arrivals Add Form) -->
          <div class="w-100 pms-pt-3 border-top pms-border-slate-100 d-flex flex-wrap align-items-center justify-content-between pms-gap-2-5">
            <div
              class="pms-text-11px pms-text-indigo-900 pms-bg-indigo-50-70 border pms-border-indigo-200-80 rounded-2 pms-px-3 pms-py-1-5 d-flex align-items-center gap-2">
              <i class="fa-solid fa-circle-info pms-text-indigo-600 flex-shrink-0"></i>
              <span>Select only a <strong>Room Category</strong> to save pricing, or allocate a room and <strong>Assign
                  Room &amp; Check In</strong>.</span>
            </div>
            <div class="d-flex flex-wrap align-items-center justify-content-end pms-gap-2-5">
              <a href="{{ route('frontoffice.arrivals') }}"
                class="btn-ui-secondary pms-px-5 pms-h-10 justify-content-center pms-text-xs fw-bold rounded-3 text-decoration-none d-inline-flex align-items-center">
                Cancel
              </a>
              <button type="button" id="btn-assign-room-only" onclick="submitRoomAssignmentPage('Confirmed')"
                class="pms-h-10 px-3 rounded-3 border pms-border-indigo-200 pms-bg-indigo-50 pms-hover-bg-indigo-100 pms-text-indigo-700 pms-text-xs fw-bold d-inline-flex align-items-center pms-gap-1-5 pms-cursor-pointer">
                <i class="fa-solid fa-save"></i> Save Category / Room Only
              </button>
              <button type="button" id="btn-assign-and-checkin" onclick="submitRoomAssignmentPage('Checked In')"
                class="btn-ui-success px-4 pms-h-10 justify-content-center pms-text-xs fw-bolder rounded-3 shadow d-inline-flex align-items-center pms-gap-1-5 pms-cursor-pointer {{ $autoCheckIn ? 'pms-ring-2 pms-ring-amber-400' : '' }}">
                <i class="fa-solid fa-door-open"></i> Assign Room &amp; Check In
              </button>
            </div>
          </div>

        </div>

      </div>
    </div>
  </main>

  <!-- Guest QR Document Upload / View Modal -->
  <div id="assign-qr-modal" onclick="if (event.target === this) closeAssignQrModal()"
    class="d-none position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs align-items-center justify-content-center p-3">
    <div class="bg-white rounded-4 border pms-border-slate-200 shadow-lg w-100 pms-max-w-md overflow-hidden">
      <div
        class="pms-px-5 pms-py-3-5 pms-bg-gradient-to-r pms-from-indigo-700 pms-to-indigo-900 text-white d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2 pms-min-w-0">
          <i class="fa-solid fa-qrcode pms-text-amber-300"></i>
          <h3 id="assign-qr-modal-title" class="pms-text-sm fw-bolder m-0 text-truncate">Guest KYC / Documents</h3>
        </div>
        <button type="button" onclick="closeAssignQrModal()"
          class="pms-w-7 pms-h-7 rounded-2 pms-bg-white-15 pms-hover-bg-white-25 text-white border-0 pms-cursor-pointer d-flex align-items-center justify-content-center pms-text-sm fw-bold">&times;</button>
      </div>

      <div class="p-3 pms-space-y-4 pms-max-h-80vh overflow-y-auto">
        <div class="pms-text-xs pms-text-slate-600 pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-px-3 py-2">
          Guest: <strong id="assign-qr-guest-label" class="pms-text-slate-900">-</strong>
        </div>

        <!-- Uploaded Documents List -->
        <div id="assign-qr-uploaded-section" class="d-none pms-space-y-2-5">
          <div class="d-flex align-items-center justify-content-between">
            <span class="pms-text-xs fw-bolder pms-text-emerald-700 text-uppercase pms-tracking-wider d-flex align-items-center pms-gap-1-5">
              <i class="fa-solid fa-circle-check"></i> Uploaded Documents (<span id="assign-qr-docs-count">0</span>)
            </span>
            <button type="button" onclick="showAssignQrUploadSection()"
              class="pms-px-2-5 py-1 rounded-2 pms-bg-indigo-50 pms-hover-bg-indigo-100 pms-text-indigo-700 border pms-border-indigo-200 pms-text-11px fw-bold pms-cursor-pointer">
              <i class="fa-solid fa-qrcode me-1"></i> Upload More via QR
            </button>
          </div>
          <div id="assign-qr-docs-list" class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5"></div>
        </div>

        <!-- QR Code Upload Section -->
        <div id="assign-qr-upload-section" class="pms-space-y-3">
          <div class="d-flex align-items-center justify-content-between">
            <span class="pms-text-xs fw-bolder pms-text-indigo-800 text-uppercase pms-tracking-wider">Scan QR from Mobile to Upload</span>
            <button type="button" id="assign-qr-back-to-docs-btn" onclick="showAssignQrDocsOnly()"
              class="d-none px-2 pms-py-0-5 rounded-1 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 pms-text-11px fw-bold border pms-border-slate-200 pms-cursor-pointer">
              View Uploaded
            </button>
          </div>

          <div id="assign-qr-loading" class="pms-py-8 text-center pms-text-xs fw-bold pms-text-slate-500">
            <i class="fa-solid fa-spinner fa-spin pms-mr-1-5 pms-text-indigo-600"></i> Generating QR Code...
          </div>

          <div id="assign-qr-body" class="d-none d-flex flex-column align-items-center pms-gap-3">
            <div class="pms-p-3 bg-white border border-2 pms-border-indigo-100 rounded-4 shadow-sm">
              <img id="assign-qr-img" src="" alt="QR Code" class="pms-w-48 pms-h-48 pms-object-contain">
            </div>
            <div id="assign-qr-status-pill"
              class="pms-px-3 py-1 rounded-pill pms-bg-amber-50 border pms-border-amber-200 pms-text-amber-800 pms-text-11px fw-bold d-flex align-items-center pms-gap-1-5">
              <i class="fa-solid fa-clock"></i> Waiting for guest upload...
            </div>
            <div class="w-100 d-flex align-items-center pms-gap-1-5">
              <input type="text" id="assign-qr-link-input" readonly
                class="pms-flex-1 pms-h-8 pms-px-2-5 pms-text-11px font-monospace pms-bg-slate-50 border pms-border-slate-200 rounded-2 pms-text-slate-600">
              <button type="button" onclick="copyAssignQrLink()"
                class="pms-h-8 pms-px-3 rounded-2 pms-bg-slate-800 pms-hover-bg-slate-900 text-white pms-text-11px fw-bold border-0 pms-cursor-pointer flex-shrink-0">
                <i class="fa-regular fa-copy"></i> Copy
              </button>
            </div>
          </div>

          <div id="assign-qr-error"
            class="d-none pms-p-3 rounded-3 pms-bg-rose-50 border pms-border-rose-200 pms-text-rose-700 pms-text-xs fw-bold text-center">
          </div>
        </div>
      </div>

      <div class="pms-px-5 pms-py-3 pms-bg-slate-50 border-top pms-border-slate-200 d-flex justify-content-end">
        <button type="button" onclick="closeAssignQrModal()"
          class="pms-h-9 px-3 rounded-3 bg-white pms-hover-bg-slate-100 border pms-border-slate-300 pms-text-slate-700 pms-text-xs fw-bold pms-cursor-pointer">Close</button>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    const currentAssignData = @json($assignData);

    function toggleAssignPrivilegeBox() {
      const chk = document.getElementById('assign-has-privilege');
      const box = document.getElementById('assign-privilege-box');
      if (chk && box) {
        box.classList.toggle('d-none', !chk.checked);
      }
      calculateAssignBilling();
    }

    async function lookupAssignPrivilege() {
      const code = document.getElementById('assign-priv-no')?.value?.trim();
      if (!code) {
        Swal.fire({ icon: 'warning', title: 'Card # Required', text: 'Please enter Privilege Card number or mobile.' });
        return;
      }
      try {
        const res = await fetch(`{{ route('frontoffice.reserve.lookup-privilege') }}?privilege_number=${encodeURIComponent(code)}`, {
          headers: { 'Accept': 'application/json' }
        });
        const data = await res.json();
        const m = data.member || data.data;
        if (data.success && m) {
          document.getElementById('assign-priv-no').value = m.privilege_number || code;
          document.getElementById('assign-priv-room-type').value = m.room_discount_type || 'percentage';
          document.getElementById('assign-priv-room-val').value = m.room_discount_value || 0;
          document.getElementById('assign-priv-food-type').value = m.food_discount_type || 'percentage';
          document.getElementById('assign-priv-food-val').value = m.food_discount_value || 0;

          if (row.querySelector('.assign-g-priv-room-type')) row.querySelector('.assign-g-priv-room-type').value = m.room_discount_type || 'percentage';
          if (row.querySelector('.assign-g-priv-room-val')) row.querySelector('.assign-g-priv-room-val').value = m.room_discount_value || 0;
          if (row.querySelector('.assign-g-priv-food-type')) row.querySelector('.assign-g-priv-food-type').value = m.food_discount_type || 'percentage';
          if (row.querySelector('.assign-g-priv-food-val')) row.querySelector('.assign-g-priv-food-val').value = m.food_discount_value || 0;
          syncPrivilegeRoomDiscount();
          Swal.fire({ icon: 'success', title: 'Privilege Applied!', text: `Card ${m.privilege_number} loaded.`, timer: 1400, showConfirmButton: false });
        } else {
          Swal.fire({ icon: 'info', title: 'Not Found', text: data.message || 'Privilege card not found. You can still enter discounts manually.' });
        }
      } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Failed to lookup privilege card.' });
      }
    }

    function syncPrivilegeRoomDiscount() {
      const anyPriv = !!document.querySelector('#assign-guests-container .assign-g-priv-chk:checked');
      if (anyPriv) {
        const rType = document.getElementById('assign-priv-room-type')?.value || 'percentage';
        const rVal = parseFloat(document.getElementById('assign-priv-room-val')?.value || 0);
        const modeVal = rType === 'amount' ? 'amt' : 'pct';
        const discMode = document.getElementById('assign-disc-mode');
        const discInp = document.getElementById('assign-discount-input');
        if (discMode) discMode.value = modeVal;
        if (discInp) discInp.value = rVal;
        onAssignDiscModePillChange(modeVal);
      } else {
        calculateAssignBilling();
      }
    }

    function onAssignRowPrivilegeDiscountChange(elem) {
      const row = elem?.closest('.assign-guest-row');
      if (!row) return;
      const rType = row.querySelector('.assign-g-priv-room-type')?.value || 'percentage';
      const rVal = parseFloat(row.querySelector('.assign-g-priv-room-val')?.value || 0) || 0;
      const fType = row.querySelector('.assign-g-priv-food-type')?.value || 'percentage';
      const fVal = parseFloat(row.querySelector('.assign-g-priv-food-val')?.value || 0) || 0;

      const privBox = document.getElementById('assign-privilege-box');
      if (privBox) privBox.classList.remove('d-none');
      const rtEl = document.getElementById('assign-priv-room-type');
      const rvEl = document.getElementById('assign-priv-room-val');
      const ftEl = document.getElementById('assign-priv-food-type');
      const fvEl = document.getElementById('assign-priv-food-val');
      if (rtEl) rtEl.value = rType;
      if (rvEl) rvEl.value = rVal;
      if (ftEl) ftEl.value = fType;
      if (fvEl) fvEl.value = fVal;

      syncPrivilegeRoomDiscount();
    }

    function escAssignHtml(str) {
      return String(str ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }

    function buildAssignOptionsHtml(items, valueKey, labelKey, selectedVal, placeholder) {
      let html = placeholder ? `<option value="">${escAssignHtml(placeholder)}</option>` : '';
      (items || []).forEach(it => {
        const v = String(it[valueKey] ?? '');
        const sel = (selectedVal !== null && selectedVal !== undefined && String(selectedVal) === v) ? ' selected' : '';
        html += `<option value="${escAssignHtml(v)}"${sel}>${escAssignHtml(it[labelKey] ?? '')}</option>`;
      });
      return html;
    }

    function buildAssignFloorSelectHtml(catId, selectedFloorId) {
      const rooms = currentAssignData?.available_rooms || [];
      let floors = (currentAssignData?.floors || []).slice();
      if (catId) {
        const validFloorIds = new Set(
          rooms.filter(r => String(r.category_id) === String(catId) && r.floor_id).map(r => String(r.floor_id))
        );
        if (validFloorIds.size > 0) {
          floors = floors.filter(f => validFloorIds.has(String(f.id)));
        }
      }
      let html = '<option value="">Floor</option>';
      floors.forEach(f => {
        const sel = (selectedFloorId !== null && selectedFloorId !== undefined && String(selectedFloorId) === String(f.id)) ? ' selected' : '';
        html += `<option value="${escAssignHtml(f.id)}"${sel}>Floor ${escAssignHtml(f.floor ?? '')}</option>`;
      });
      return html;
    }

    function buildAssignRoomSelectHtml(catId, floorId, selectedRoomId, rowBookingRoomData = null) {
      let rooms = (currentAssignData?.available_rooms || []).slice();
      if (rowBookingRoomData && rowBookingRoomData.room_id && !rooms.some(r => String(r.id) === String(rowBookingRoomData.room_id))) {
        rooms.unshift({
          id: rowBookingRoomData.room_id,
          room_number: rowBookingRoomData.room_number || ('#' + rowBookingRoomData.room_id),
          category_id: rowBookingRoomData.category_id,
          category: rowBookingRoomData.category || 'Room',
          floor_id: rowBookingRoomData.floor_id,
          floor: rowBookingRoomData.floor || '1',
          rate: rowBookingRoomData.room_rate || 0,
        });
      }
      const filtered = rooms.filter(r => {
        if (catId && String(r.category_id) !== String(catId)) return false;
        if (floorId && String(r.floor_id) !== String(floorId)) return false;
        return true;
      });
      const listToShow = filtered.length > 0 ? filtered : (catId || floorId ? [] : rooms);
      let html = '<option value="">-- Select Room --</option>';
      listToShow.forEach(r => {
        const sel = (selectedRoomId && String(r.id) === String(selectedRoomId)) ? ' selected' : '';
        html += `<option value="${r.id}" data-rate="${Math.round(Number(r.rate || 0))}" data-category-id="${r.category_id || ''}" data-floor-id="${r.floor_id || ''}"${sel}>Room #${escAssignHtml(r.room_number)} • Fl ${escAssignHtml(r.floor)} • ${escAssignHtml(r.category)} (₹${Math.round(Number(r.rate || 0))})</option>`;
      });
      return html;
    }

    function updateAssignAvailableCountBadge() {
      const countBadge = document.getElementById('assign-room-count-badge');
      const avail = (currentAssignData?.available_rooms || []).length;
      if (countBadge) countBadge.textContent = `${avail} Rooms Available`;
    }

    function createAssignGuestRowElement(guestData = {}, index = 0) {
      const tr = document.createElement('tr');
      tr.className = 'assign-guest-row pms-hover-bg-slate-50-70';
      tr.dataset.bookingId = guestData.booking_id ? String(guestData.booking_id) : '';
      tr.dataset.guestId = guestData.guest_id ? String(guestData.guest_id) : '';

      const isPrimary = index === 0;
      const isSameRoom = !isPrimary && !!guestData.same_room;
      const isPrivMode = isAssignPrivilegeTypeSelected();
      const hasPriv = isPrivMode || !!guestData.has_privilege_card || !!guestData.privilege_card_no;
      const hasGst = !!guestData.has_gst || !!guestData.company_name || !!guestData.company_gst;

      const titleOpts = buildAssignOptionsHtml(currentAssignData?.titles, 'id', 'name', guestData.title_id || '', 'Title');
      const natOpts = buildAssignOptionsHtml(currentAssignData?.nationalities, 'id', 'name', guestData.nationality_id || (currentAssignData?.nationalities?.[0]?.id || ''), 'Nationality');
      const catOpts = buildAssignOptionsHtml(currentAssignData?.categories, 'id', 'name', guestData.category_id || '', 'Category');
      const floorOpts = buildAssignFloorSelectHtml(guestData.category_id || '', guestData.floor_id || '');
      const idTypeOpts = buildAssignOptionsHtml(currentAssignData?.id_card_types, 'id', 'name', guestData.id_card_type_id || '', 'ID Type');
      const roomOpts = buildAssignRoomSelectHtml(guestData.category_id || '', guestData.floor_id || '', guestData.room_id || '', guestData.room_id ? {
        room_id: guestData.room_id,
        room_number: currentAssignData?.current_room_number,
        category_id: guestData.category_id,
        floor_id: guestData.floor_id,
        room_rate: guestData.room_rate,
      } : null);

    tr.innerHTML = `
      <td class="assign-sl-cell text-center font-monospace fw-bold pms-text-slate-700">${index + 1}</td>
      <td>
        <div class="pms-space-y-1-5 w-100 pms-min-w-0">
          <select class="assign-g-title pms-input-field w-100 pms-px-1-5 rounded-2 border pms-border-slate-300 bg-white fw-semibold">${titleOpts}</select>
          <input type="text" class="assign-g-name pms-input-field w-100 pms-px-2-5 rounded-2 border pms-border-slate-300 bg-white fw-bold" placeholder="Guest Name" value="${escAssignHtml(guestData.guest_name || '')}">
        </div>
      </td>
      <td>
        <div class="pms-space-y-1-5 w-100 pms-min-w-0">
          <input type="text" class="assign-g-mobile pms-input-field w-100 px-2 rounded-2 border pms-border-slate-300 bg-white font-monospace" placeholder="+91 9876543210" value="${escAssignHtml(guestData.mobile || '')}">
          <input type="email" class="assign-g-email pms-input-field w-100 px-2 rounded-2 border pms-border-slate-300 bg-white" placeholder="guest@email.com" value="${escAssignHtml(guestData.email || '')}">
        </div>
      </td>
      <td>
        <div class="pms-space-y-1-5 w-100 pms-min-w-0">
          <input type="text" class="assign-g-address pms-input-field w-100 px-2 rounded-2 border pms-border-slate-300 bg-white" placeholder="Address" value="${escAssignHtml(guestData.guest_address || '')}">
          <div class="bs-grid pms-grid-cols-2 pms-gap-1-5">
            <select class="assign-g-nationality pms-input-field w-100 px-2 rounded-2 border pms-border-slate-300 bg-white fw-semibold">${natOpts}</select>
            <input type="text" class="assign-g-city pms-input-field w-100 px-2 rounded-2 border pms-border-slate-300 bg-white" placeholder="City" value="${escAssignHtml(guestData.city || '')}">
          </div>
        </div>
      </td>
      <td>
        <div class="pms-space-y-1-5 w-100 pms-min-w-0">
          <div class="bs-grid pms-grid-cols-2 pms-gap-1-5">
            <select class="assign-g-cat pms-input-field w-100 px-2 rounded-2 border pms-border-slate-300 bg-white fw-semibold" onchange="onAssignRowCatFloorChange(this)">${catOpts}</select>
            <select class="assign-g-floor pms-input-field w-100 px-2 rounded-2 border pms-border-slate-300 bg-white fw-semibold" onchange="onAssignRowCatFloorChange(this)">${floorOpts}</select>
          </div>
          <select class="assign-g-room pms-input-field w-100 px-2 rounded-2 border pms-border-slate-300 bg-white fw-bold" onchange="onAssignRowRoomChange(this)">${roomOpts}</select>
          <label class="assign-same-room-wrap ${isPrimary ? 'd-none' : 'd-inline-flex'} align-items-center gap-1 pms-text-10-5px fw-bold pms-text-indigo-700 pms-cursor-pointer">
            <input type="checkbox" class="assign-g-same-room pms-accent-indigo-600" ${isSameRoom ? 'checked' : ''} onchange="toggleAssignRowSameRoom(this)">
            <span>Same Room</span>
          </label>
        </div>
      </td>
      <td>
        <input type="number" class="assign-rate-inp pms-input-field w-100 px-2 rounded-2 border pms-border-slate-300 bg-white font-monospace fw-bold pms-text-emerald-700" min="0" step="1" placeholder="0" value="${guestData.room_rate ? Math.round(Number(guestData.room_rate)) : 0}" oninput="calculateAssignBilling()">
      </td>
      <td>
        <div class="d-flex align-items-center pms-gap-1-5 w-100 pms-min-w-0">
          <div class="pms-space-y-1-5 pms-flex-1 pms-min-w-0">
            <select class="assign-g-id-type pms-input-field w-100 px-2 rounded-2 border pms-border-slate-300 bg-white fw-semibold">${idTypeOpts}</select>
            <input type="text" class="assign-g-id-num pms-input-field w-100 px-2 rounded-2 border pms-border-slate-300 bg-white font-monospace" placeholder="Card #" value="${escAssignHtml(guestData.id_card_number || '')}">
          </div>
          <button type="button" onclick="openAssignQrModal(this)" class="assign-qr-btn p-1 rounded-2 pms-bg-indigo-50 pms-hover-bg-indigo-100 border pms-border-indigo-200 pms-text-indigo-700 pms-text-9px fw-bold pms-cursor-pointer d-inline-flex flex-column align-items-center pms-gap-0-5 flex-shrink-0" title="View / Upload Guest Documents via QR"></button>
        </div>
      </td>
      <td>
        <div class="pms-space-y-1 w-100 pms-min-w-0">
          <label class="d-inline-flex align-items-center pms-gap-1-5 pms-text-11px fw-bold pms-text-emerald-700 pms-cursor-pointer text-nowrap">
            <input type="checkbox" class="assign-g-priv-chk pms-accent-emerald-600" ${hasPriv ? 'checked' : ''} onchange="toggleAssignRowPrivilege(this)">
            <span class="assign-g-priv-label">${(isPrivMode || !!guestData.has_privilege_card || !!guestData.privilege_card_no) ? 'Has Privilege Card' : 'Make Privilege'}</span>
          </label>
          <div class="assign-g-priv-box ${hasPriv ? '' : 'd-none'} pms-space-y-1-5 w-100 pms-min-w-0">
            <div class="d-flex align-items-center gap-1 w-100">
              <input type="text" class="assign-g-priv-no pms-input-field pms-flex-1 pms-min-w-0 px-2 rounded-2 border pms-border-emerald-300 bg-white font-monospace text-uppercase pms-text-11px" placeholder="${isPrivMode ? 'e.g. PRV-1001' : 'PRV-...'}" value="${escAssignHtml(guestData.privilege_card_no || '')}">
              <button type="button" onclick="lookupAssignRowPrivilege(this)" class="assign-g-priv-go-btn pms-h-34px pms-px-2-5 rounded-1 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-11px fw-bold border-0 pms-cursor-pointer flex-shrink-0 d-inline-flex align-items-center justify-content-center lh-1">Go</button>
            </div>
            <div class="bs-grid pms-grid-cols-2 gap-1">
              <div class="pms-bg-indigo-50-70 border pms-border-indigo-200 rounded-1 p-1 pms-min-w-0">
                <div class="pms-text-9px fw-bolder pms-text-indigo-800 text-uppercase pms-mb-0-5 text-truncate">Room Disc.</div>
                <div class="pms-space-y-1">
                  <select class="assign-g-priv-room-type pms-input-field w-100 pms-px-1-5 pms-text-11px fw-bold" onchange="onAssignRowPrivilegeDiscountChange(this)">
                    <option value="percentage" ${(currentAssignData?.privilege_room_discount_type || 'percentage') === 'percentage' ? 'selected' : ''}>%</option>
                    <option value="amount" ${currentAssignData?.privilege_room_discount_type === 'amount' ? 'selected' : ''}>₹</option>
                  </select>
                  <input type="number" min="0" step="any" value="${isPrimary ? (currentAssignData?.privilege_room_discount_value || 0) : 0}" class="assign-g-priv-room-val pms-input-field w-100 font-monospace pms-text-11px" oninput="onAssignRowPrivilegeDiscountChange(this)">
                </div>
              </div>
              <div class="pms-bg-rose-50-70 border pms-border-rose-200 rounded-1 p-1 pms-min-w-0">
                <div class="pms-text-9px fw-bolder pms-text-rose-800 text-uppercase pms-mb-0-5 text-truncate">Food (POS)</div>
                <div class="pms-space-y-1">
                  <select class="assign-g-priv-food-type pms-input-field w-100 pms-px-1-5 pms-text-11px fw-bold" onchange="onAssignRowPrivilegeDiscountChange(this)">
                    <option value="percentage" ${(currentAssignData?.privilege_food_discount_type || 'percentage') === 'percentage' ? 'selected' : ''}>%</option>
                    <option value="amount" ${currentAssignData?.privilege_food_discount_type === 'amount' ? 'selected' : ''}>₹</option>
                  </select>
                  <input type="number" min="0" step="any" value="${isPrimary ? (currentAssignData?.privilege_food_discount_value || 0) : 0}" class="assign-g-priv-food-val pms-input-field w-100 font-monospace pms-text-11px" oninput="onAssignRowPrivilegeDiscountChange(this)">
                </div>
              </div>
            </div>
            <div class="assign-g-priv-msg pms-text-10px fw-bold d-none"></div>
          </div>
        </div>
      </td>
      <td>
        <div class="pms-space-y-1 w-100 pms-min-w-0">
          <label class="d-inline-flex align-items-center pms-gap-1-5 pms-text-11px fw-bold pms-text-indigo-700 pms-cursor-pointer text-nowrap">
            <input type="checkbox" class="assign-g-gst-chk pms-accent-indigo-600" ${hasGst ? 'checked' : ''} onchange="toggleAssignRowGst(this)">
            <span>GST</span>
          </label>
          <div class="assign-g-gst-box pms-space-y-1 w-100 pms-min-w-0 ${hasGst ? '' : 'd-none'}">
            <input type="text" class="assign-g-gstin pms-input-field w-100 px-2 rounded-2 border pms-border-slate-300 bg-white font-monospace text-uppercase pms-text-11px" placeholder="GSTIN" value="${escAssignHtml(guestData.company_gst || '')}">
            <input type="text" class="assign-g-comp-name pms-input-field w-100 px-2 rounded-2 border pms-border-slate-300 bg-white pms-text-11px" placeholder="Company Name" value="${escAssignHtml(guestData.company_name || '')}">
            <input type="text" class="assign-g-comp-addr pms-input-field w-100 px-2 rounded-2 border pms-border-slate-300 bg-white pms-text-11px" placeholder="Company Address" value="${escAssignHtml(guestData.company_address || '')}">
          </div>
        </div>
      </td>
      <td class="assign-action-cell text-center">
              ${isPrimary ? '<span class="pms-text-slate-300 pms-text-xs">-</span>' : '<button type="button" onclick="removeAssignGuestRow(this)" class="px-2 py-1 rounded-1 pms-bg-rose-50 pms-hover-bg-rose-100 border pms-border-rose-200 pms-text-rose-600 pms-text-10px fw-bold pms-cursor-pointer" title="Remove Guest"><i class="fa-solid fa-trash"></i></button>'}
            </td>
          `;

      tr._guestDocuments = Array.isArray(guestData.documents) ? guestData.documents.slice() : [];
      updateAssignRowQrButton(tr);

      if (isSameRoom) {
        applySameRoomLockToRow(tr, true);
      }
      return tr;
    }

    function getAssignChosenRooms(excludeRow) {
      const chosen = new Map();
      document.querySelectorAll('#assign-guests-container .assign-guest-row').forEach(r => {
        if (r === excludeRow) return;
        if (r.querySelector('.assign-g-same-room')?.checked) return;
        const rmSel = r.querySelector('.assign-g-room');
        if (!rmSel || !rmSel.value) return;
        const val = String(rmSel.value);
        if (chosen.has(val)) return;
        const opt = rmSel.options[rmSel.selectedIndex];
        chosen.set(val, {
          value: val,
          text: opt ? opt.text : ('Room ' + val),
          categoryId: opt?.dataset?.categoryId || r.querySelector('.assign-g-cat')?.value || '',
          floorId: opt?.dataset?.floorId || r.querySelector('.assign-g-floor')?.value || '',
          rate: opt?.dataset?.rate || '0'
        });
      });
      return Array.from(chosen.values());
    }

    function applySameRoomLockToRow(row, locked) {
      const catSel = row.querySelector('.assign-g-cat');
      const flSel = row.querySelector('.assign-g-floor');
      const rmSel = row.querySelector('.assign-g-room');
      const rateInp = row.querySelector('.assign-rate-inp');
      if (rmSel && !rmSel._allRoomOptionsHtml) {
        rmSel._allRoomOptionsHtml = rmSel.innerHTML;
      }

      if (locked) {
        const prevVal = rmSel?.value ? String(rmSel.value) : '';
        const chosenRooms = getAssignChosenRooms(row);
        if (rmSel) {
          rmSel.innerHTML = '<option value="">-- Choose Shared Room --</option>';
          chosenRooms.forEach(r => {
            const opt = document.createElement('option');
            opt.value = r.value;
            opt.textContent = r.text;
            opt.dataset.categoryId = r.categoryId;
            opt.dataset.floorId = r.floorId;
            opt.dataset.rate = '0';
            rmSel.appendChild(opt);
          });
          if (prevVal && chosenRooms.some(r => r.value === prevVal)) {
            rmSel.value = prevVal;
          } else if (chosenRooms.length === 1) {
            rmSel.value = chosenRooms[0].value;
          } else {
            rmSel.value = '';
          }
          rmSel.disabled = false;
        }
        if (rateInp) rateInp.value = '0';
        [catSel, flSel, rateInp].forEach(el => {
          if (el) el.disabled = true;
        });
      } else {
        if (rmSel) {
          if (rmSel._allRoomOptionsHtml) rmSel.innerHTML = rmSel._allRoomOptionsHtml;
          rmSel.value = '';
          rmSel.disabled = false;
        }
        [catSel, flSel, rateInp].forEach(el => {
          if (el) el.disabled = false;
        });
      }
    }

    function countAssignIndependentRooms(excludeRow = null) {
      const ids = new Set();
      document.querySelectorAll('#assign-guests-container .assign-guest-row').forEach(r => {
        if (excludeRow && r === excludeRow) return;
        if (r.querySelector('.assign-g-same-room')?.checked) return;
        const rmSel = r.querySelector('.assign-g-room');
        if (rmSel && rmSel.value) ids.add(String(rmSel.value));
      });
      return ids.size;
    }

    function enforceAssignRoomSelectionQuota() {
      const roomsNeeded = Math.max(1, parseInt(document.getElementById('assign-requested-rooms')?.value || '1', 10) || 1);
      const selectedCount = countAssignIndependentRooms();
      if (selectedCount >= roomsNeeded) {
        document.querySelectorAll('#assign-guests-container .assign-guest-row').forEach((r, idx) => {
          if (idx === 0) return;
          const sameChk = r.querySelector('.assign-g-same-room');
          const rmSel = r.querySelector('.assign-g-room');
          if (sameChk && !sameChk.checked && (!rmSel || !rmSel.value)) {
            sameChk.checked = true;
            applySameRoomLockToRow(r, true);
          }
        });
      }
      const univRaw = document.getElementById('assign-universal-tariff-input')?.value?.trim() || '';
      if (univRaw !== '' && !isNaN(parseFloat(univRaw))) {
        applyAssignUniversalTariff(true);
      }
    }

    function toggleAssignRowSameRoom(chk) {
      const row = chk.closest('.assign-guest-row');
      if (!row) return;
      if (!chk.checked) {
        const roomsNeeded = Math.max(1, parseInt(document.getElementById('assign-requested-rooms')?.value || '1', 10) || 1);
        if (countAssignIndependentRooms(row) >= roomsNeeded) {
          chk.checked = true;
          Swal.fire({ icon: 'warning', title: 'Room Limit Reached', text: `Maximum ${roomsNeeded} room(s) allowed. Additional guests must share one of the selected rooms.` });
          return;
        }
      }
      applySameRoomLockToRow(row, chk.checked);
      const univRaw = document.getElementById('assign-universal-tariff-input')?.value?.trim() || '';
      if (univRaw !== '' && !isNaN(parseFloat(univRaw))) {
        applyAssignUniversalTariff(true);
      }
      calculateAssignBilling();
    }

    function toggleAssignRowPrivilege(chk) {
      const row = chk.closest('.assign-guest-row');
      if (!row) return;
      const box = row.querySelector('.assign-g-priv-box');
      if (box) {
        box.classList.toggle('d-none', !chk.checked);
      }
      const anyPriv = !!document.querySelector('#assign-guests-container .assign-g-priv-chk:checked');
      const privBox = document.getElementById('assign-privilege-box');
      if (privBox) privBox.classList.toggle('d-none', !anyPriv);
      calculateAssignBilling();
    }

    function toggleAssignRowGst(chk) {
      const row = chk.closest('.assign-guest-row');
      if (!row) return;
      const box = row.querySelector('.assign-g-gst-box');
      if (box) {
        box.classList.toggle('d-none', !chk.checked);
      }
    }

    async function lookupAssignRowPrivilege(btn) {
      const row = btn.closest('.assign-guest-row');
      if (!row) return;
      const code = row.querySelector('.assign-g-priv-no')?.value?.trim() || '';
      const mobile = row.querySelector('.assign-g-mobile')?.value?.trim() || '';
      const msgEl = row.querySelector('.assign-g-priv-msg');
      if (!code && !mobile) {
        Swal.fire({ icon: 'warning', title: 'Card # Required', text: 'Please enter Privilege Card number or mobile.' });
        return;
      }
      try {
        const res = await fetch(`{{ route('frontoffice.reserve.lookup-privilege', [], false) }}?code=${encodeURIComponent(code)}&mobile=${encodeURIComponent(mobile)}`, {
          headers: { 'Accept': 'application/json' }
        });
        const data = await res.json();
        const m = data.data || data.member;
        if (data.success && m) {
          if (row.querySelector('.assign-g-priv-no')) row.querySelector('.assign-g-priv-no').value = m.privilege_number || code;
          const nameInp = row.querySelector('.assign-g-name');
          if (nameInp && !nameInp.value.trim() && m.guest_name) nameInp.value = m.guest_name;
          const mobInp = row.querySelector('.assign-g-mobile');
          if (mobInp && !mobInp.value.trim() && m.guest_phone) mobInp.value = m.guest_phone;

          document.getElementById('assign-privilege-box')?.classList.remove('d-none');
          const badge = document.getElementById('assign-priv-card-badge');
          if (badge) badge.textContent = m.privilege_number || code;
          document.getElementById('assign-priv-room-type').value = m.room_discount_type || 'percentage';
          document.getElementById('assign-priv-room-val').value = m.room_discount_value || 0;
          document.getElementById('assign-priv-food-type').value = m.food_discount_type || 'percentage';
          document.getElementById('assign-priv-food-val').value = m.food_discount_value || 0;

          if (row.querySelector('.assign-g-priv-room-type')) row.querySelector('.assign-g-priv-room-type').value = m.room_discount_type || 'percentage';
          if (row.querySelector('.assign-g-priv-room-val')) row.querySelector('.assign-g-priv-room-val').value = m.room_discount_value || 0;
          if (row.querySelector('.assign-g-priv-food-type')) row.querySelector('.assign-g-priv-food-type').value = m.food_discount_type || 'percentage';
          if (row.querySelector('.assign-g-priv-food-val')) row.querySelector('.assign-g-priv-food-val').value = m.food_discount_value || 0;

          const rType = m.room_discount_type || 'percentage';
          const rVal = parseFloat(m.room_discount_value || 0);
          if (rVal > 0) {
            document.getElementById('assign-disc-mode').value = rType === 'amount' ? 'amt' : 'pct';
            document.getElementById('assign-discount-input').value = rVal;
          }
          if (msgEl) {
            msgEl.className = 'assign-g-priv-msg pms-text-10px fw-bold pms-text-emerald-700 d-block';
            msgEl.textContent = `Applied: Room ${rVal}${rType === 'percentage' ? '%' : '₹'}`;
          }
          calculateAssignBilling();
          Swal.fire({ icon: 'success', title: 'Privilege Card Applied!', text: `Card ${m.privilege_number} verified & applied.`, timer: 1400, showConfirmButton: false });
        } else {
          if (msgEl) {
            msgEl.className = 'assign-g-priv-msg pms-text-10px fw-bold pms-text-rose-600 d-block';
            msgEl.textContent = data.message || 'Not found';
          }
          Swal.fire({ icon: 'info', title: 'Not Found', text: data.message || 'Privilege card not found or inactive.' });
        }
      } catch (e) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Could not verify privilege card.' });
      }
    }

    function onAssignRowCatFloorChange(el) {
      const row = el.closest('.assign-guest-row');
      if (!row) return;
      const catSel = row.querySelector('.assign-g-cat');
      const flSel = row.querySelector('.assign-g-floor');
      const rmSel = row.querySelector('.assign-g-room');
      const catId = catSel?.value || '';
      if (el.classList.contains('assign-g-cat') && flSel) {
        const prevFl = flSel.value;
        flSel.innerHTML = buildAssignFloorSelectHtml(catId, prevFl);
      }
      const flId = flSel?.value || '';
      if (!rmSel) return;
      const prevVal = rmSel.value;
      rmSel.innerHTML = buildAssignRoomSelectHtml(catId, flId, prevVal);
      calculateAssignBilling();
    }

    function onAssignRowRoomChange(sel) {
      const row = sel.closest('.assign-guest-row');
      if (!row) return;
      const opt = sel.options[sel.selectedIndex];
      const rateInp = row.querySelector('.assign-rate-inp');
      const univRaw = document.getElementById('assign-universal-tariff-input')?.value?.trim() || '';
      const univVal = parseFloat(univRaw);
      const hasUnivTariff = univRaw !== '' && !isNaN(univVal) && univVal >= 0;
      const isSameRm = Boolean(row.querySelector('.assign-g-same-room')?.checked);
      if (rateInp) {
        if (isSameRm) {
          rateInp.value = '0';
        } else if (hasUnivTariff) {
          rateInp.value = Math.round(univVal);
        } else if (opt && opt.value && opt.dataset.rate && !(Number(rateInp.value) > 0)) {
          rateInp.value = Math.round(Number(opt.dataset.rate));
        }
      }
      if (opt && opt.value) {
        const catSel = row.querySelector('.assign-g-cat');
        const flSel = row.querySelector('.assign-g-floor');
        if (catSel && opt.dataset.categoryId && !catSel.value) catSel.value = opt.dataset.categoryId;
        if (flSel && opt.dataset.floorId && !flSel.value) flSel.value = opt.dataset.floorId;
      }
      // Sync Same Room rows to latest chosen rooms
      if (!row.querySelector('.assign-g-same-room')?.checked) {
        document.querySelectorAll('#assign-guests-container .assign-guest-row').forEach(r => {
          if (r !== row && r.querySelector('.assign-g-same-room')?.checked) {
            applySameRoomLockToRow(r, true);
          }
        });
      }
      enforceAssignRoomSelectionQuota();
      calculateAssignBilling();
    }

    function onAssignUniversalCategoryChange(catId) {
      const flSel = document.getElementById('assign-universal-floor-select');
      if (flSel && typeof buildAssignFloorSelectHtml === 'function') {
        flSel.innerHTML = buildAssignFloorSelectHtml(catId || '', '');
      }
      document.querySelectorAll('#assign-guests-container .assign-guest-row').forEach(row => {
        if (row.querySelector('.assign-g-same-room')?.checked) return;
        const catSel = row.querySelector('.assign-g-cat');
        if (catSel) {
          catSel.value = catId || '';
          onAssignRowCatFloorChange(catSel);
        }
      });
    }

    function onAssignUniversalFloorChange(floorId) {
      document.querySelectorAll('#assign-guests-container .assign-guest-row').forEach(row => {
        if (row.querySelector('.assign-g-same-room')?.checked) return;
        const flSel = row.querySelector('.assign-g-floor');
        if (flSel) {
          flSel.value = floorId || '';
          onAssignRowCatFloorChange(flSel);
        }
      });
    }

    function applyAssignUniversalTariff(silent = false) {
      const univCatVal = document.getElementById('assign-universal-category-select')?.value || '';
      const univFloorVal = document.getElementById('assign-universal-floor-select')?.value || '';
      const inp = document.getElementById('assign-universal-tariff-input');
      const raw = inp ? String(inp.value).trim() : '';
      const val = parseFloat(raw);
      const hasTariff = raw !== '' && !isNaN(val) && val >= 0;

      if (!hasTariff && !univCatVal && !univFloorVal) {
        if (!silent) {
          Swal.fire({ icon: 'warning', title: 'Input Required', text: 'Please select Category, Floor or enter Room Tariff.' });
        }
        return;
      }

      if (!silent && univCatVal) onAssignUniversalCategoryChange(univCatVal);
      if (!silent && univFloorVal) onAssignUniversalFloorChange(univFloorVal);

      if (!hasTariff) {
        calculateAssignBilling();
        return;
      }
      const roomsNeeded = Math.max(1, parseInt(document.getElementById('assign-requested-rooms')?.value || '1', 10) || 1);
      let appliedRoomsCount = 0;
      const seenRoomIds = new Set();

      document.querySelectorAll('#assign-guests-container .assign-guest-row').forEach(row => {
        const rateInp = row.querySelector('.assign-rate-inp');
        if (row.querySelector('.assign-g-same-room')?.checked) {
          if (rateInp) rateInp.value = '0';
          return;
        }
        const rmId = row.querySelector('.assign-g-room')?.value || '';
        let shouldApply = false;
        if (rmId) {
          if (!seenRoomIds.has(String(rmId)) && appliedRoomsCount < roomsNeeded) {
            seenRoomIds.add(String(rmId));
            shouldApply = true;
          }
        } else if (appliedRoomsCount < roomsNeeded) {
          shouldApply = true;
        }

        if (shouldApply) {
          if (rateInp) rateInp.value = Math.round(val);
          appliedRoomsCount++;
        } else {
          if (rateInp) rateInp.value = '0';
        }
      });
      calculateAssignBilling();
    }

    function updateAssignAddGuestButtonState() {
      const btn = document.getElementById('btn-assign-add-guest');
      if (btn) btn.disabled = false;
    }

    function renumberAssignGuestRows() {
      document.querySelectorAll('#assign-guests-container .assign-guest-row').forEach((row, idx) => {
        const sl = row.querySelector('.assign-sl-cell');
        if (sl) sl.textContent = String(idx + 1);
        const sameWrap = row.querySelector('.assign-same-room-wrap');
        if (sameWrap) {
          sameWrap.classList.toggle('d-none', idx === 0);
          sameWrap.classList.toggle('d-inline-flex', idx > 0);
        }
      });
      updateAssignAddGuestButtonState();
    }

    function addAssignGuestRow(guestData = {}, skipBilling = false) {
      const container = document.getElementById('assign-guests-container');
      if (!container) return;
      const curRows = container.querySelectorAll('.assign-guest-row').length;
      const tr = createAssignGuestRowElement(guestData, curRows);
      container.appendChild(tr);
      if (!guestData.__force) {
        const reqG = document.getElementById('assign-requested-guests');
        const newCount = curRows + 1;
        if (reqG && newCount > (parseInt(reqG.value || '1', 10) || 1)) {
          reqG.value = String(newCount);
        }
      }
      renumberAssignGuestRows();
      if (!skipBilling) {
        enforceAssignRoomSelectionQuota();
        calculateAssignBilling();
      }
      if (!guestData.__force && !skipBilling && typeof Swal !== 'undefined') {
        Swal.fire({
          toast: true,
          position: 'top-end',
          icon: 'success',
          title: `Guest Row #${curRows + 1} added!`,
          showConfirmButton: false,
          timer: 1800
        });
      }
    }

    function removeAssignGuestRow(btn) {
      const row = btn.closest('.assign-guest-row');
      if (!row) return;
      row.remove();
      renumberAssignGuestRows();
      calculateAssignBilling();
    }

    function onAssignGuestsCountChange(evt) {
      const reqG = document.getElementById('assign-requested-guests');
      const container = document.getElementById('assign-guests-container');
      if (!reqG || !container) return;
      let targetCount = parseInt(reqG.value, 10);
      if (isNaN(targetCount) || targetCount < 1) {
        if (evt && evt.type === 'change') {
          reqG.value = '1';
          targetCount = 1;
        } else {
          updateAssignAddGuestButtonState();
          return;
        }
      }
      if (targetCount > 100) targetCount = 100;
      let rows = container.querySelectorAll('.assign-guest-row');
      const needed = targetCount - rows.length;
      for (let i = 0; i < needed; i++) {
        addAssignGuestRow({}, true);
      }
      rows = container.querySelectorAll('.assign-guest-row');
      while (rows.length > targetCount && rows.length > 1) {
        rows[rows.length - 1].remove();
        rows = container.querySelectorAll('.assign-guest-row');
      }
      renumberAssignGuestRows();
      calculateAssignBilling();
    }

    function renderAssignGuestsInitial() {
      const container = document.getElementById('assign-guests-container');
      if (!container) return;
      container.innerHTML = '';
      const existing = Array.isArray(currentAssignData?.existing_guests) && currentAssignData.existing_guests.length > 0
        ? currentAssignData.existing_guests
        : [{
          booking_id: currentAssignData?.booking_id,
          guest_id: currentAssignData?.guest_id,
          title_id: currentAssignData?.title_id,
          guest_name: currentAssignData?.guest_name,
          mobile: currentAssignData?.mobile,
          email: currentAssignData?.email,
          guest_address: currentAssignData?.guest_address,
          nationality_id: currentAssignData?.nationality_id,
          city: currentAssignData?.city,
          has_privilege_card: currentAssignData?.has_privilege_card,
          privilege_card_no: currentAssignData?.privilege_card_no,
          has_gst: currentAssignData?.has_gst,
          company_name: currentAssignData?.company_name,
          company_gst: currentAssignData?.company_gst,
          company_address: currentAssignData?.company_address,
          category_id: currentAssignData?.current_category_id,
          room_id: currentAssignData?.current_room_id,
          room_rate: currentAssignData?.current_room_rate,
          id_card_type_id: currentAssignData?.id_card_type_id,
          id_card_number: currentAssignData?.id_card_number,
        }];

      const defaultCatId = existing[0]?.category_id || currentAssignData?.current_category_id || '';
      const nonZeroRates = existing.map(g => Number(g.room_rate || 0)).filter(r => r > 0);
      const defaultUnivTariff = nonZeroRates.length > 0 ? Math.round(nonZeroRates[0]) : 0;

      // Pre-fill Universal Category & Universal Tariff from saved arrival booking
      const univCatSel = document.getElementById('assign-universal-category-select');
      if (univCatSel && defaultCatId) {
        const allSameCat = existing.every(g => !g.category_id || String(g.category_id) === String(defaultCatId));
        if (allSameCat) {
          univCatSel.value = String(defaultCatId);
          const univFlSel = document.getElementById('assign-universal-floor-select');
          if (univFlSel && typeof buildAssignFloorSelectHtml === 'function') {
            univFlSel.innerHTML = buildAssignFloorSelectHtml(String(defaultCatId), '');
          }
        }
      }
      const univTariffInp = document.getElementById('assign-universal-tariff-input');
      if (univTariffInp && defaultUnivTariff > 0) {
        const allSameRate = nonZeroRates.every(r => Math.round(r) === defaultUnivTariff);
        if (allSameRate) {
          univTariffInp.value = String(defaultUnivTariff);
        }
      }

      existing.forEach((g, idx) => {
        if (!g.category_id && defaultCatId) g.category_id = defaultCatId;
        g.__force = true;
        addAssignGuestRow(g, true);
      });

      const reqG = Math.max(existing.length, parseInt(document.getElementById('assign-requested-guests')?.value || '1', 10) || 1);
      const reqRooms = Math.max(1, parseInt(document.getElementById('assign-requested-rooms')?.value || '1', 10) || 1);
      const totalNightlyFromBooking = (Number(currentAssignData?.total_amount || 0)) / Math.max(1, Number(currentAssignData?.nights || 1));
      const existingRateSum = existing.reduce((s, g) => s + (Number(g.room_rate) || 0), 0);
      const remainingSlots = Math.max(1, reqG - existing.length);
      const perSlotRate = totalNightlyFromBooking > existingRateSum
        ? Math.round((totalNightlyFromBooking - existingRateSum) / remainingSlots)
        : defaultUnivTariff;

      for (let i = existing.length; i < reqG; i++) {
        const isExtraBeyondRooms = i >= reqRooms;
        addAssignGuestRow({
          category_id: defaultCatId,
          room_rate: isExtraBeyondRooms ? 0 : perSlotRate,
          same_room: isExtraBeyondRooms,
          __force: true
        }, true);
      }
      updateAssignAvailableCountBadge();
      renumberAssignGuestRows();
      enforceAssignRoomSelectionQuota();
      calculateAssignBilling();
    }

    function onAssignRateOrPlanChange() {
      const planSelect = document.getElementById('assign-plan-select');
      const planRateLabel = document.getElementById('assign-plan-rate-label');
      if (planSelect && planRateLabel) {
        const opt = planSelect.options[planSelect.selectedIndex];
        const p = Math.round(parseFloat(opt?.dataset?.price) || 0);
        planRateLabel.textContent = `+₹ ${p.toLocaleString('en-IN')} / night`;
      }
      calculateAssignBilling();
    }

    function validateAssignRoomsQuota() {
      const reqRooms = Math.max(1, parseInt(document.getElementById('assign-requested-rooms')?.value || '1', 10) || 1);
      const maxAvail = Number(currentAssignData?.inventory?.available_for_new_booking ?? (currentAssignData?.available_rooms || []).length);
      const curHeldBySelf = Number(currentAssignData?.quota?.held_unassigned_slots || 0) + Number(currentAssignData?.quota?.assigned_rooms_count || 0);
      const effectiveMax = Math.max(maxAvail, curHeldBySelf, (currentAssignData?.available_rooms || []).length);
      const warnBox = document.getElementById('assign-quota-warning');
      const warnText = document.getElementById('assign-quota-warning-text');

      if (reqRooms > effectiveMax) {
        if (warnText) warnText.textContent = `Only ${effectiveMax} room(s) available for these dates! You requested ${reqRooms} room(s). Maximum you can take is ${effectiveMax} room(s).`;
        warnBox?.classList.remove('d-none');
        return false;
      }
      warnBox?.classList.add('d-none');
      return true;
    }

    function calculateAssignBilling() {
      const nights = currentAssignData.nights || 1;
      const uniqueRoomRates = new Map();
      document.querySelectorAll('#assign-guests-container .assign-guest-row').forEach((row, rIdx) => {
        if (row.querySelector('.assign-g-same-room')?.checked) return;
        const rmId = row.querySelector('.assign-g-room')?.value || '';
        const rRate = Math.round(parseFloat(row.querySelector('.assign-rate-inp')?.value) || 0);
        if (!rmId && rRate <= 0) return;
        const rId = rmId || ('slot_' + rIdx);
        if (!uniqueRoomRates.has(String(rId))) {
          uniqueRoomRates.set(String(rId), rRate);
        }
      });

      let roomRate = 0;
      uniqueRoomRates.forEach(v => { roomRate += v; });
      const roomsBillCount = Math.max(1, uniqueRoomRates.size);
      const roomTariff = Math.round(roomRate * nights);

      const planSelect = document.getElementById('assign-plan-select');
      let planPrice = 0, planName = 'Room Only (EP)';
      if (planSelect && planSelect.selectedIndex >= 0) {
        const opt = planSelect.options[planSelect.selectedIndex];
        planPrice = Math.round(parseFloat(opt.dataset.price) || 0);
        planName = opt.text.split('(')[0].trim() || 'Room Only (EP)';
      }
      const mealPlanTotal = Math.round(planPrice * nights * roomsBillCount);
      const subtotal = Math.round(roomTariff + mealPlanTotal);

      const discMode = document.getElementById('assign-disc-mode')?.value || 'pct';
      const discVal = parseFloat(document.getElementById('assign-discount-input')?.value || 0);
      let discount = 0;
      if (discVal > 0) {
        discount = discMode === 'pct' ? Math.round((subtotal * discVal) / 100) : Math.min(subtotal, Math.round(discVal));
      }
      const taxable = Math.max(0, Math.round(subtotal - discount));

      const gstType = document.getElementById('assign-gst-inc')?.checked ? 'inclusive' : 'exclusive';
      const gstPct = parseFloat(document.getElementById('assign-gst-select')?.value || 0);
      const halfPct = (gstPct / 2).toFixed(2).replace(/\.00$/, '');

      let totalGst = 0, payable = taxable;
      if (gstType === 'inclusive') {
        payable = Math.round(taxable);
        totalGst = gstPct > 0 ? Math.round(payable - (payable / (1 + (gstPct / 100)))) : 0;
      } else {
        totalGst = gstPct > 0 ? Math.round((taxable * gstPct) / 100) : 0;
        payable = Math.round(taxable + totalGst);
      }
      const cgst = Math.round((totalGst / 2) * 100) / 100;
      const sgst = cgst;

      const extraSrvTotal = getAssignExtraServicesTotal();
      const extraSrvRow = document.getElementById('assign-calc-extra-services-row');
      if (extraSrvRow) {
        if (extraSrvTotal > 0 || (window.assignExtraServices && window.assignExtraServices.length > 0)) {
          extraSrvRow.classList.remove('d-none');
          document.getElementById('assign-calc-extra-services-count').textContent = (window.assignExtraServices || []).length;
          document.getElementById('assign-calc-extra-services-total').textContent = `+ ₹ ${extraSrvTotal.toLocaleString('en-IN')}`;
        } else {
          extraSrvRow.classList.add('d-none');
        }
      }

      const combinedPayable = Math.round(payable + extraSrvTotal);
      const advance = Math.round(parseFloat(document.getElementById('assign-advance-input')?.value || 0));
      const balance = Math.max(0, Math.round(combinedPayable - advance));

      document.getElementById('assign-calc-rate-label').textContent = `₹ ${roomRate.toLocaleString('en-IN')} / night`;
      document.getElementById('assign-calc-nights').textContent = nights;
      document.getElementById('assign-calc-tariff').textContent = `₹ ${roomTariff.toLocaleString('en-IN')}`;
      document.getElementById('assign-calc-plan-name').textContent = planName;
      document.getElementById('assign-calc-meal').textContent = `+ ₹ ${mealPlanTotal.toLocaleString('en-IN')}`;
      document.getElementById('assign-calc-subtotal').textContent = `₹ ${subtotal.toLocaleString('en-IN')}`;

      const discRow = document.getElementById('assign-calc-disc-row');
      if (discRow) {
        if (discount > 0) {
          discRow.classList.remove('d-none');
          document.getElementById('assign-calc-discount').textContent = `- ₹ ${discount.toLocaleString('en-IN')}`;
        } else {
          discRow.classList.add('d-none');
        }
      }

      const foodPrivRow = document.getElementById('assign-calc-food-priv-row');
      const hasPriv = !!document.querySelector('#assign-guests-container .assign-g-priv-chk:checked');
      const fVal = parseFloat(document.getElementById('assign-priv-food-val')?.value || 0);
      const fType = document.getElementById('assign-priv-food-type')?.value || 'percentage';
      if (foodPrivRow) {
        if (hasPriv && fVal > 0) {
          foodPrivRow.classList.remove('d-none');
          document.getElementById('assign-calc-food-priv').textContent = fType === 'percentage' ? `${fVal}% Off on Food` : `₹ ${Math.round(fVal)} Off on Food`;
        } else {
          foodPrivRow.classList.add('d-none');
        }
      }

      document.getElementById('assign-calc-cgst-pct').textContent = halfPct;
      document.getElementById('assign-calc-sgst-pct').textContent = halfPct;
      document.getElementById('assign-calc-gst-pct').textContent = gstPct;
      document.getElementById('assign-calc-gst-mode').textContent = gstType === 'inclusive' ? 'Inc.' : 'Excl.';
      document.getElementById('assign-calc-cgst').textContent = `+ ₹ ${cgst.toLocaleString('en-IN')}`;
      document.getElementById('assign-calc-sgst').textContent = `+ ₹ ${sgst.toLocaleString('en-IN')}`;
      document.getElementById('assign-calc-gst').textContent = `+ ₹ ${totalGst.toLocaleString('en-IN')}`;
      document.getElementById('assign-calc-payable').textContent = `₹ ${combinedPayable.toLocaleString('en-IN')}`;
      document.getElementById('assign-calc-advance').textContent = `- ₹ ${advance.toLocaleString('en-IN')}`;
      document.getElementById('assign-calc-balance').textContent = `₹ ${balance.toLocaleString('en-IN')}`;
    }

    function selectAssignGuestTypePill(regTypeId) {
      const sel = document.getElementById('assign-reg-type-select');
      if (sel) {
        sel.value = String(regTypeId);
      }
      document.querySelectorAll('.assign-res-type-pill').forEach(pill => {
        const radio = pill.querySelector('input[type="radio"]');
        const active = radio && String(radio.value) === String(regTypeId);
        pill.className = `assign-res-type-pill d-inline-flex align-items-center pms-gap-1-5 fw-bold pms-cursor-pointer pms-text-xs pms-px-3 pms-py-1-5 rounded-2 pms-transition-all ${active ? 'pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200' : 'bg-transparent pms-text-slate-600 border pms-border-transparent pms-hover-bg-slate-50'}`;
      });
      onAssignGuestTypeChange();
    }

    function onAssignDiscModePillChange(mode) {
      const sel = document.getElementById('assign-disc-mode');
      if (sel) sel.value = mode;
      const pctPill = document.getElementById('assign-disc-pct-pill');
      const amtPill = document.getElementById('assign-disc-amt-pill');
      if (pctPill) {
        pctPill.className = `pms-flex-1 d-flex align-items-center justify-content-center pms-gap-1-5 pms-p-1-5 rounded-1 pms-text-11px pms-cursor-pointer user-select-none ${mode === 'pct' ? 'pms-bg-indigo-50 border pms-border-indigo-400 fw-bold pms-text-indigo-700' : 'bg-white border pms-border-slate-300 fw-bold pms-text-slate-600'}`;
      }
      if (amtPill) {
        amtPill.className = `pms-flex-1 d-flex align-items-center justify-content-center pms-gap-1-5 pms-p-1-5 rounded-1 pms-text-11px pms-cursor-pointer user-select-none ${mode === 'amt' ? 'pms-bg-indigo-50 border pms-border-indigo-400 fw-bold pms-text-indigo-700' : 'bg-white border pms-border-slate-300 fw-bold pms-text-slate-600'}`;
      }
      calculateAssignBilling();
    }

    function onAssignGstPillChange() {
      const isInc = document.getElementById('assign-gst-inc')?.checked;
      const incPill = document.getElementById('assign-gst-inc-pill');
      const exclPill = document.getElementById('assign-gst-excl-pill');
      if (incPill) {
        incPill.className = `pms-flex-1 d-flex align-items-center justify-content-center pms-gap-1-5 pms-p-1-5 rounded-1 pms-text-11px pms-cursor-pointer user-select-none ${isInc ? 'pms-bg-indigo-50 border pms-border-indigo-400 fw-bold pms-text-indigo-700' : 'bg-white border pms-border-slate-300 fw-bold pms-text-slate-600'}`;
      }
      if (exclPill) {
        exclPill.className = `pms-flex-1 d-flex align-items-center justify-content-center pms-gap-1-5 pms-p-1-5 rounded-1 pms-text-11px pms-cursor-pointer user-select-none ${!isInc ? 'pms-bg-indigo-50 border pms-border-indigo-400 fw-bold pms-text-indigo-700' : 'bg-white border pms-border-slate-300 fw-bold pms-text-slate-600'}`;
      }
      calculateAssignBilling();
    }

    function isAssignPrivilegeTypeSelected() {
      const sel = document.getElementById('assign-reg-type-select');
      const opt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex] : null;
      const typeName = (opt?.dataset?.name || opt?.textContent || '').toLowerCase();
      return typeName.includes('privilege');
    }

    function onAssignGuestTypeChange() {
      const sel = document.getElementById('assign-reg-type-select');
      const opt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex] : null;
      const typeName = (opt?.dataset?.name || opt?.textContent || '').toLowerCase();

      const isRegular = typeName.includes('regular');
      const isCorporate = typeName.includes('corporate') || typeName.includes('company');
      const isPrivilege = typeName.includes('privilege');

      const regBox = document.getElementById('assign-regular-box');
      const corpBox = document.getElementById('assign-corporate-box');
      const regCompPreview = document.getElementById('assign-regular-company-preview');

      if (regBox) regBox.classList.toggle('d-none', !isRegular);
      if (corpBox) corpBox.classList.toggle('d-none', !isCorporate);
      if (!isRegular && regCompPreview) regCompPreview.classList.add('d-none');

      initAssignSearchableSelects();

      if (isCorporate) {
        onAssignCompanyChange(document.getElementById('assign-company-select'));
      } else {
        const notice = document.getElementById('assign-company-discount-notice');
        if (notice) notice.classList.add('d-none');
      }

      // Apply Has Privilege / Make Privilege uniformly to ALL rows in the Guest Details table
      document.querySelectorAll('#assign-guests-container .assign-guest-row').forEach(row => {
        const chk = row.querySelector('.assign-g-priv-chk');
        const lbl = row.querySelector('.assign-g-priv-label');
        const box = row.querySelector('.assign-g-priv-box');
        const inp = row.querySelector('.assign-g-priv-no');
        const goBtn = row.querySelector('.assign-g-priv-go-btn');

        if (isPrivilege) {
          if (chk) chk.checked = true;
          if (lbl) lbl.textContent = 'Has Privilege Card';
          if (box) { box.classList.remove('d-none'); }
          if (inp) inp.placeholder = 'e.g. PRV-1001';
          if (goBtn) { goBtn.classList.remove('d-none'); goBtn.classList.add('d-inline-flex', 'align-items-center', 'justify-content-center'); }
        } else {
          const hasExistingCode = !!(inp && inp.value.trim());
          if (lbl) lbl.textContent = (chk && chk.checked && hasExistingCode) ? 'Has Privilege Card' : 'Make Privilege';
          if (inp) inp.placeholder = 'PRV-...';
        }
      });
    }

    function fillAssignGuestRowFromOption(row, opt) {
      if (!row || !opt) return;
      if (opt.value) row.dataset.guestId = opt.value;
      if (opt.dataset.titleId && row.querySelector('.assign-g-title')) row.querySelector('.assign-g-title').value = opt.dataset.titleId;
      if (opt.dataset.name && row.querySelector('.assign-g-name')) row.querySelector('.assign-g-name').value = opt.dataset.name;
      if (opt.dataset.mobile !== undefined && row.querySelector('.assign-g-mobile')) row.querySelector('.assign-g-mobile').value = opt.dataset.mobile || '';
      if (opt.dataset.email !== undefined && row.querySelector('.assign-g-email')) row.querySelector('.assign-g-email').value = opt.dataset.email || '';
      if (opt.dataset.city !== undefined && row.querySelector('.assign-g-city')) row.querySelector('.assign-g-city').value = opt.dataset.city || '';
      if (opt.dataset.address !== undefined && row.querySelector('.assign-g-address')) row.querySelector('.assign-g-address').value = opt.dataset.address || '';
      if (opt.dataset.nationalityId && row.querySelector('.assign-g-nationality')) row.querySelector('.assign-g-nationality').value = opt.dataset.nationalityId;
      if (opt.dataset.idType && row.querySelector('.assign-g-id-type')) row.querySelector('.assign-g-id-type').value = opt.dataset.idType;
      if (opt.dataset.idNum && row.querySelector('.assign-g-id-num')) row.querySelector('.assign-g-id-num').value = opt.dataset.idNum;

      if (opt.dataset.hasGst === '1') {
        const gstChk = row.querySelector('.assign-g-gst-chk');
        if (gstChk) { gstChk.checked = true; toggleAssignRowGst(gstChk); }
        if (opt.dataset.compName && row.querySelector('.assign-g-comp-name')) row.querySelector('.assign-g-comp-name').value = opt.dataset.compName;
        if (opt.dataset.compGst && row.querySelector('.assign-g-gstin')) row.querySelector('.assign-g-gstin').value = opt.dataset.compGst;
        if (opt.dataset.compAddr && row.querySelector('.assign-g-comp-addr')) row.querySelector('.assign-g-comp-addr').value = opt.dataset.compAddr;
      }

      const privChk = row.querySelector('.assign-g-priv-chk');
      const privLbl = row.querySelector('.assign-g-priv-label');
      const privNoInp = row.querySelector('.assign-g-priv-no');
      if (opt.dataset.hasPriv === '1') {
        if (privChk) { privChk.checked = true; toggleAssignRowPrivilege(privChk); }
        if (privLbl) privLbl.textContent = 'Has Priv.';
        if (opt.dataset.privNo && privNoInp) {
          privNoInp.value = opt.dataset.privNo;
          const goBtn = row.querySelector('.assign-g-priv-go-btn');
          if (goBtn) lookupAssignRowPrivilege(goBtn);
        }
      }

      showAssignRegularCompanyPreview(opt);
    }

    function showAssignRegularCompanyPreview(opt) {
      const preview = document.getElementById('assign-regular-company-preview');
      if (!preview) return;
      const compId = opt?.dataset?.companyId || '';
      const compName = opt?.dataset?.companyNameRef || '';
      if (!compId || !compName) {
        preview.classList.add('d-none');
        return;
      }
      document.getElementById('assign-reg-comp-name').textContent = compName;
      document.getElementById('assign-reg-comp-gstin').textContent = opt.dataset.companyGstinRef || '-';
      document.getElementById('assign-reg-comp-addr').textContent = opt.dataset.companyAddrRef || '-';
      const dVal = parseFloat(opt.dataset.companyDiscVal || '0') || 0;
      const dType = opt.dataset.companyDiscType || 'percentage';
      const badge = document.getElementById('assign-reg-comp-disc-badge');
      if (badge) {
        badge.textContent = dVal > 0 ? (`Corp. Disc: ${dType === 'amount' ? '₹' + dVal : dVal + '%'}`) : 'Corporate Linked';
      }
      preview.classList.remove('d-none');
    }

    function onAssignRegularGuestChange(sel) {
      const opt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex] : null;
      const regBox = document.getElementById('assign-regular-box');
      if (!opt || !opt.value) {
        if (regBox) regBox.querySelector('.regular-history-bar')?.classList.add('d-none');
        return;
      }
      if (typeof loadRegularGuestHistoryForScope === 'function') {
        loadRegularGuestHistoryForScope(opt.value, opt.dataset.name || opt.textContent?.trim() || 'Regular Guest', regBox, true);
      }
    }

    function addAssignRegularGuestToTable() {
      const sel = document.getElementById('assign-regular-guest-select');
      if (!sel || !sel.value) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({ toast: true, position: 'top-end', icon: 'warning', title: 'Please select a regular guest first!', showConfirmButton: false, timer: 2000 });
        }
        return;
      }
      const opt = sel.options[sel.selectedIndex];
      if (!opt) return;

      let targetRow = Array.from(document.querySelectorAll('#assign-guests-container .assign-guest-row')).find(r => {
        const n = r.querySelector('.assign-g-name')?.value?.trim() || '';
        return !n || /^guest\s*#\d+$/i.test(n);
      });
      if (!targetRow) {
        addAssignGuestRow();
        const all = document.querySelectorAll('#assign-guests-container .assign-guest-row');
        targetRow = all[all.length - 1];
      }
      if (!targetRow) return;
      fillAssignGuestRowFromOption(targetRow, opt);
      calculateAssignBilling();

      const rowIdx = Array.from(document.querySelectorAll('#assign-guests-container .assign-guest-row')).indexOf(targetRow) + 1;
      if (typeof $ !== 'undefined' && $(sel).hasClass('select2-hidden-accessible')) {
        $(sel).val('').trigger('change.select2');
      } else {
        sel.value = '';
      }
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          toast: true,
          position: 'top-end',
          icon: 'success',
          title: `${opt.dataset.name || 'Guest'} added to Row #${rowIdx}!`,
          showConfirmButton: false,
          timer: 2000
        });
      }
    }

    function clearAssignRegularGuestPicker() {
      const cf = document.getElementById('assign-regular-company-filter');
      const sel = document.getElementById('assign-regular-guest-select');
      if (cf) {
        if (typeof $ !== 'undefined' && $(cf).hasClass('select2-hidden-accessible')) $(cf).val('').trigger('change');
        else cf.value = '';
      }
      if (sel) {
        if (typeof $ !== 'undefined' && $(sel).hasClass('select2-hidden-accessible')) $(sel).val('').trigger('change.select2');
        else sel.value = '';
      }
      document.querySelector('#assign-regular-box .regular-history-bar')?.classList.add('d-none');
      document.getElementById('assign-regular-company-preview')?.classList.add('d-none');
    }

    function syncNewCompanyAssignDiscount() {
      const compSel = document.getElementById('assign-company-select');
      if (!compSel || compSel.value !== 'new') return;
      const dType = document.getElementById('assign-new-comp-disc-type')?.value || 'percentage';
      const dVal = parseFloat(document.getElementById('assign-new-comp-disc-val')?.value || 0);
      const modeSel = document.getElementById('assign-disc-mode');
      const discInp = document.getElementById('assign-discount-input');
      if (modeSel) modeSel.value = (dType === 'amount') ? 'amt' : 'pct';
      if (discInp) discInp.value = dVal;
      const notice = document.getElementById('assign-company-discount-notice');
      if (notice) {
        notice.classList.remove('d-none');
        notice.textContent = `New Corporate Rate: ${dType === 'amount' ? '₹ ' + dVal : dVal + '%'}`;
      }
      calculateAssignBilling();
    }

    function syncNewCompanyAssignFoodDiscount() {
      const compSel = document.getElementById('assign-company-select');
      if (!compSel || compSel.value !== 'new') return;
      const fType = document.getElementById('assign-new-comp-food-type')?.value || 'percentage';
      const fVal = parseFloat(document.getElementById('assign-new-comp-food-val')?.value || 0);
      const fTypeSel = document.getElementById('assign-company-food-discount-type');
      const fValInp = document.getElementById('assign-company-food-discount-val');
      if (fTypeSel) fTypeSel.value = fType;
      if (fValInp) fValInp.value = fVal;

      // Also mirror company entity / GSTIN / address into Has GST / Business Details box
      const gstChk = document.getElementById('assign-has-gst');
      const gstFields = document.getElementById('assign-gst-fields');
      const gstCompInp = document.getElementById('assign-gst-company-name');
      const gstNumInp = document.getElementById('assign-gst-number');
      const gstAddrInp = document.getElementById('assign-gst-address');
      if (opt.dataset.name && gstCompInp && !gstCompInp.value.trim()) gstCompInp.value = opt.dataset.name;
      if (opt.dataset.gstin && gstNumInp && !gstNumInp.value.trim()) gstNumInp.value = opt.dataset.gstin;
      if (opt.dataset.address && gstAddrInp && !gstAddrInp.value.trim()) gstAddrInp.value = opt.dataset.address;
      if ((opt.dataset.name || opt.dataset.gstin) && gstChk && gstFields) {
        gstChk.checked = true;
        gstFields.classList.remove('d-none');
      }
    }

    function onAssignCompanyChange(sel) {
      const newWrap = document.getElementById('assign-new-company-fields');
      const notice = document.getElementById('assign-company-discount-notice');
      const val = sel ? sel.value : '';

      if (val === 'new') {
        if (newWrap) newWrap.classList.remove('d-none');
        syncNewCompanyAssignDiscount();
        syncNewCompanyAssignFoodDiscount();
        return;
      }

      if (newWrap) newWrap.classList.add('d-none');
      const opt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex] : null;
      if (!opt || !opt.value) {
        if (notice) notice.classList.add('d-none');
        return;
      }

      const dType = opt.dataset.discType || 'percentage';
      const dVal = parseFloat(opt.dataset.discVal || 0);
      const modeSel = document.getElementById('assign-disc-mode');
      const discInp = document.getElementById('assign-discount-input');
      if (modeSel) modeSel.value = (dType === 'amount') ? 'amt' : 'pct';
      if (discInp) discInp.value = dVal;
      calculateAssignBilling();

      if (notice) {
        notice.classList.remove('d-none');
        notice.textContent = `Corporate discount: ${opt.dataset.name || ''} (${dType === 'amount' ? '₹ ' + dVal : dVal + '%'})`;
      }

      const fType = opt.dataset.foodType || 'percentage';
      const fVal = parseFloat(opt.dataset.foodVal || 0);
      const fTypeSel = document.getElementById('assign-company-food-discount-type');
      const fValInp = document.getElementById('assign-company-food-discount-val');
      if (fTypeSel) fTypeSel.value = fType;
      if (fValInp) fValInp.value = fVal;

      // Also mirror company entity / GSTIN / address into Has GST / Business Details box
      const gstChk = document.getElementById('assign-has-gst');
      const gstFields = document.getElementById('assign-gst-fields');
      const gstCompInp = document.getElementById('assign-gst-company-name');
      const gstNumInp = document.getElementById('assign-gst-number');
      const gstAddrInp = document.getElementById('assign-gst-address');
      if (opt.dataset.name && gstCompInp && !gstCompInp.value.trim()) gstCompInp.value = opt.dataset.name;
      if (opt.dataset.gstin && gstNumInp && !gstNumInp.value.trim()) gstNumInp.value = opt.dataset.gstin;
      if (opt.dataset.address && gstAddrInp && !gstAddrInp.value.trim()) gstAddrInp.value = opt.dataset.address;
      if ((opt.dataset.name || opt.dataset.gstin) && gstChk && gstFields) {
        gstChk.checked = true;
        gstFields.classList.remove('d-none');
      }
    }

    async function submitRoomAssignmentPage(status = 'Confirmed') {
      const bookingId = document.getElementById('assign-booking-id').value;
      const rows = Array.from(document.querySelectorAll('#assign-guests-container .assign-guest-row'));
      const row1 = rows[0];
      if (!row1) return;

      const primaryName = row1.querySelector('.assign-g-name')?.value?.trim() || '';
      if (!primaryName) {
        Swal.fire({ icon: 'warning', title: 'Guest Name Required', text: 'Please enter the primary guest name in Row #1.' });
        return;
      }

      const roomId = row1.querySelector('.assign-g-room')?.value || null;
      const categoryId = row1.querySelector('.assign-g-cat')?.value || null;
      const roomRate = Math.round(parseFloat(row1.querySelector('.assign-rate-inp')?.value) || 0);
      const planId = document.getElementById('assign-plan-select')?.value || null;
      const discMode = document.getElementById('assign-disc-mode')?.value || 'pct';
      const discVal = parseFloat(document.getElementById('assign-discount-input')?.value || 0);
      const gstType = document.getElementById('assign-gst-inc')?.checked ? 'inclusive' : 'exclusive';
      const gstSel = document.getElementById('assign-gst-select');
      const gstPct = parseFloat(gstSel?.value || 0);
      const gstPctId = gstSel?.options[gstSel.selectedIndex]?.dataset?.id || null;
      const advanceAmt = Math.round(parseFloat(document.getElementById('assign-advance-input')?.value || 0));
      const remarks = document.getElementById('assign-remarks-input')?.value?.trim() || '';

      const hasPriv = row1.querySelector('.assign-g-priv-chk')?.checked ? 1 : 0;
      const privNo = row1.querySelector('.assign-g-priv-no')?.value?.trim() || '';
      const privRoomType = document.getElementById('assign-priv-room-type')?.value || 'percentage';
      const privRoomVal = parseFloat(document.getElementById('assign-priv-room-val')?.value || 0);
      const privFoodType = document.getElementById('assign-priv-food-type')?.value || 'percentage';
      const privFoodVal = parseFloat(document.getElementById('assign-priv-food-val')?.value || 0);
      const idCardTypeId = row1.querySelector('.assign-g-id-type')?.value || null;
      const idCardNumber = row1.querySelector('.assign-g-id-num')?.value?.trim() || '';

      const regSel = document.getElementById('assign-reg-type-select');
      const regOpt = regSel && regSel.selectedIndex >= 0 ? regSel.options[regSel.selectedIndex] : null;
      const regTypeName = (regOpt?.dataset?.name || regOpt?.textContent || '').toLowerCase();
      const isRegularType = regTypeName.includes('regular');
      const isCorporateType = regTypeName.includes('corporate') || regTypeName.includes('company');
      const selectedGuestId = isRegularType ? (document.getElementById('assign-regular-guest-select')?.value || null) : null;
      const companyId = isCorporateType ? (document.getElementById('assign-company-select')?.value || null) : null;

      if (status === 'Checked In' && !roomId) {
        Swal.fire({ icon: 'warning', title: 'Room Required', text: 'Please choose a vacant room in Row #1 to check in!' });
        return;
      }

      if (!validateAssignRoomsQuota()) {
        const msg = document.getElementById('assign-quota-warning-text')?.textContent || 'Requested rooms exceed available rooms.';
        Swal.fire({ icon: 'error', title: 'Room Availability Exceeded', text: msg });
        return;
      }

      // Validate all rows uniformly (GST, Check-In Room, Extra Guests)
      for (let i = 0; i < rows.length; i++) {
        const r = rows[i];
        const gName = r.querySelector('.assign-g-name')?.value?.trim() || '';
        const gstChecked = r.querySelector('.assign-g-gst-chk')?.checked || false;
        if (gstChecked && gName) {
          const cName = r.querySelector('.assign-g-comp-name')?.value?.trim() || '';
          const cGstin = r.querySelector('.assign-g-gstin')?.value?.trim() || '';
          if (!cName && !cGstin) {
            Swal.fire({ icon: 'warning', title: 'GST Details Required', text: `Please enter Company Name or GSTIN for Guest #${i + 1}.` });
            return;
          }
        }
        if (i > 0 && status === 'Checked In' && gName) {
          const sameRm = r.querySelector('.assign-g-same-room')?.checked || false;
          const rRoomId = r.querySelector('.assign-g-room')?.value || '';
          if (!sameRm && !rRoomId) {
            Swal.fire({ icon: 'warning', title: 'Room Required', text: `Please select a Room No. for Guest #${i + 1} (${gName}), or check "Same Room".` });
            return;
          }
        }
      }

      const additionalGuests = [];
      rows.slice(1).forEach(r => {
        const gName = r.querySelector('.assign-g-name')?.value?.trim() || '';
        const sameRm = r.querySelector('.assign-g-same-room')?.checked || false;
        const rRoomId = sameRm ? null : (r.querySelector('.assign-g-room')?.value || null);
        const rRate = sameRm ? 0 : (parseFloat(r.querySelector('.assign-rate-inp')?.value) || 0);
        if (!gName && !rRoomId) return;

        additionalGuests.push({
          booking_id: r.dataset.bookingId || null,
          guest_id: r.dataset.guestId || null,
          title_id: r.querySelector('.assign-g-title')?.value || null,
          guest_name: gName || 'Guest',
          mobile: r.querySelector('.assign-g-mobile')?.value?.trim() || null,
          email: r.querySelector('.assign-g-email')?.value?.trim() || null,
          guest_address: r.querySelector('.assign-g-address')?.value?.trim() || null,
          nationality_id: r.querySelector('.assign-g-nationality')?.value || null,
          city: r.querySelector('.assign-g-city')?.value?.trim() || null,
          has_privilege_card: r.querySelector('.assign-g-priv-chk')?.checked ? 1 : 0,
          privilege_card_no: r.querySelector('.assign-g-priv-no')?.value?.trim() || null,
          has_gst: r.querySelector('.assign-g-gst-chk')?.checked ? 1 : 0,
          company_name: r.querySelector('.assign-g-comp-name')?.value?.trim() || null,
          company_gst: r.querySelector('.assign-g-gstin')?.value?.trim() || null,
          company_address: r.querySelector('.assign-g-comp-addr')?.value?.trim() || null,
          id_card_type_id: r.querySelector('.assign-g-id-type')?.value || null,
          id_card_number: r.querySelector('.assign-g-id-num')?.value?.trim() || null,
          documents: Array.isArray(r._guestDocuments) ? r._guestDocuments : [],
          category_id: r.querySelector('.assign-g-cat')?.value || null,
          room_mode: sameRm ? 'same_room' : 'new_room',
          room_id: rRoomId,
          room_rate: rRate,
        });
      });

      const reqGuestsVal = Math.max(1 + additionalGuests.length, parseInt(document.getElementById('assign-requested-guests')?.value || '1', 10) || 1);
      const reqChildrenVal = Math.max(0, parseInt(document.getElementById('assign-requested-children')?.value || '0', 10) || 0);
      const reqRoomsVal = Math.max(1, parseInt(document.getElementById('assign-requested-rooms')?.value || '1', 10) || 1);

      const btnOnly = document.getElementById('btn-assign-room-only');
      const btnCheckin = document.getElementById('btn-assign-and-checkin');
      if (btnOnly) btnOnly.disabled = true;
      if (btnCheckin) btnCheckin.disabled = true;

      try {
        const res = await fetch(`{{ url('front-office/arrivals') }}/${bookingId}/assign-room`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
          body: JSON.stringify({
            room_id: roomId,
            category_id: categoryId,
            room_rate: roomRate,
            plan_id: planId,
            gst_type: gstType,
            gst_percentage: gstPct,
            gst_percentage_id: gstPctId,
            discount_percentage: discMode === 'pct' ? discVal : 0,
            discount_amount: discMode === 'amt' ? discVal : 0,
            advance_amount: advanceAmt,
            remarks: remarks,
            has_privilege_card: hasPriv,
            privilege_card_no: privNo,
            privilege_room_discount_type: privRoomType,
            privilege_room_discount_value: privRoomVal,
            privilege_food_discount_type: privFoodType,
            privilege_food_discount_value: privFoodVal,
            id_card_type_id: idCardTypeId,
            id_card_number: idCardNumber,
            documents: Array.isArray(row1?._guestDocuments) ? row1._guestDocuments : [],
            guest_id: selectedGuestId,
            title_id: row1.querySelector('.assign-g-title')?.value || null,
            guest_name: primaryName,
            mobile: row1.querySelector('.assign-g-mobile')?.value?.trim() || null,
            email: row1.querySelector('.assign-g-email')?.value?.trim() || null,
            city: row1.querySelector('.assign-g-city')?.value?.trim() || null,
            guest_address: row1.querySelector('.assign-g-address')?.value?.trim() || null,
            nationality_id: row1.querySelector('.assign-g-nationality')?.value || null,
            registration_type_id: regSel?.value || null,
            company_id: companyId,
            new_company_name: companyId === 'new' ? (document.getElementById('assign-new-comp-name')?.value?.trim() || null) : null,
            new_company_address: companyId === 'new' ? (document.getElementById('assign-new-comp-address')?.value?.trim() || null) : null,
            new_company_gstin: companyId === 'new' ? (document.getElementById('assign-new-comp-gstin')?.value?.trim() || null) : null,
            new_company_phone: companyId === 'new' ? (document.getElementById('assign-new-comp-phone')?.value?.trim() || null) : null,
            new_company_discount_type: companyId === 'new' ? (document.getElementById('assign-new-comp-disc-type')?.value || 'percentage') : null,
            new_company_discount_value: companyId === 'new' ? (parseFloat(document.getElementById('assign-new-comp-disc-val')?.value || 0)) : 0,
            new_company_food_discount: companyId === 'new' ? (document.getElementById('assign-new-comp-food-type')?.value || 'percentage') : null,
            new_company_food_value: companyId === 'new' ? (parseFloat(document.getElementById('assign-new-comp-food-val')?.value || 0)) : 0,
            food_discount: isCorporateType ? (document.getElementById('assign-company-food-discount-type')?.value || 'percentage') : privFoodType,
            food_value: isCorporateType ? (parseFloat(document.getElementById('assign-company-food-discount-val')?.value || 0)) : privFoodVal,
            food_advance: isCorporateType ? (parseFloat(document.getElementById('assign-company-food-advance')?.value || 0)) : 0,
            has_gst: row1.querySelector('.assign-g-gst-chk')?.checked ? 1 : 0,
            company_name: row1.querySelector('.assign-g-gst-chk')?.checked ? (row1.querySelector('.assign-g-comp-name')?.value?.trim() || null) : null,
            company_gst: row1.querySelector('.assign-g-gst-chk')?.checked ? (row1.querySelector('.assign-g-gstin')?.value?.trim() || null) : null,
            company_address: row1.querySelector('.assign-g-gst-chk')?.checked ? (row1.querySelector('.assign-g-comp-addr')?.value?.trim() || null) : null,
            requested_guests: reqGuestsVal,
            requested_children: reqChildrenVal,
            requested_rooms: reqRoomsVal,
            additional_guests: additionalGuests,
            arraival_services: Array.isArray(window.assignExtraServices) ? window.assignExtraServices : [],
            status: status
          })
        });
        const data = await res.json();
        if (data.success) {
          Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: data.message,
            allowOutsideClick: false,
            allowEscapeKey: false,
          }).then(() => {
            window.location.href = '{{ route('frontoffice.arrivals') }}';
          });
        } else {
          Swal.fire({ icon: 'error', title: 'Failed', text: data.message || data.error || 'Failed to assign room.' });
        }
      } catch (err) {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Network error during room assignment.' });
      } finally {
        if (btnOnly) btnOnly.disabled = false;
        if (btnCheckin) btnCheckin.disabled = false;
      }
    }

    function initAssignSearchableSelects() {
      if (typeof $ === 'undefined' || typeof $.fn.select2 === 'undefined') return;
      if ($('#assign-company-select').length && !$('#assign-company-select').hasClass('select2-hidden-accessible')) {
        $('#assign-company-select').select2({
          width: '100%',
          placeholder: 'Search Company by name or GSTIN...',
          allowClear: true
        }).on('change', function () {
          onAssignCompanyChange(this);
        });
      }
      if ($('#assign-regular-company-filter').length && !$('#assign-regular-company-filter').hasClass('select2-hidden-accessible')) {
        $('#assign-regular-company-filter').select2({
          width: '100%',
          placeholder: '-- All Companies & Businesses --',
          allowClear: true
        }).on('change', function () {
          const guestSel = document.getElementById('assign-regular-guest-select');
          if (!guestSel) return;
          if (!guestSel._allRegularGuestOptions) {
            guestSel._allRegularGuestOptions = Array.from(guestSel.options).map(o => o.cloneNode(true));
          }
          const val = (this.value || '').trim();
          const isComp = val.startsWith('comp:');
          const isGst = val.startsWith('gst:');
          const targetId = isComp ? val.slice(5) : (isGst ? val.slice(4) : '');

          guestSel.innerHTML = '';
          guestSel._allRegularGuestOptions.forEach(origOpt => {
            if (!origOpt.value) {
              guestSel.appendChild(origOpt.cloneNode(true));
              return;
            }
            if (!val) {
              guestSel.appendChild(origOpt.cloneNode(true));
            } else if (isComp && String(origOpt.getAttribute('data-company-id') || '') === targetId) {
              guestSel.appendChild(origOpt.cloneNode(true));
            } else if (isGst && String(origOpt.getAttribute('data-gst-key') || '') === targetId) {
              guestSel.appendChild(origOpt.cloneNode(true));
            }
          });
          $('#assign-regular-guest-select').val('').trigger('change.select2');
        });
      }
      if ($('#assign-regular-guest-select').length && !$('#assign-regular-guest-select').hasClass('select2-hidden-accessible')) {
        $('#assign-regular-guest-select').select2({
          width: '100%',
          placeholder: 'Search Regular Guest by mobile or name...',
          allowClear: true,
          matcher: function (params, data) {
            if (!params.term || !params.term.trim()) return data;
            if (typeof data.text === 'undefined') return null;
            const term = params.term.toLowerCase().trim();
            const el = data.element;
            const blob = [data.text || '', el ? (el.getAttribute('data-id-num') || '') : ''].join(' ').toLowerCase();
            if (blob.includes(term)) return data;
            const termDigits = term.replace(/\D+/g, '');
            if (termDigits.length >= 3 && (data.text || '').replace(/\D+/g, '').includes(termDigits)) return data;
            return null;
          }
        }).on('change', function () {
          onAssignRegularGuestChange(this);
        });
      }
    }

    window.assignExtraServices = [];

    function initAssignExtraServicesSelect2() {
      if (typeof $ === 'undefined' || typeof $.fn.select2 === 'undefined') return;
      const $sel = $('#assign-extra-service-select');
      if ($sel.length && !$sel.hasClass('select2-hidden-accessible')) {
        $sel.select2({
          width: '100%',
          placeholder: '-- Search & Add Extra Service --',
          allowClear: true
        }).on('change', function () {
          const val = this.value;
          if (!val) return;
          const opt = this.options[this.selectedIndex];
          const name = opt?.getAttribute('data-name') || opt?.text || 'Service';
          const price = parseFloat(opt?.getAttribute('data-price') || 0) || 0;
          addAssignExtraServiceItem(val, name, price);
          $sel.val('').trigger('change.select2');
        });
      }
    }

    function addAssignExtraServiceItem(serviceId, name, price) {
      const existing = window.assignExtraServices.find(s => String(s.hotel_service_id) === String(serviceId));
      if (existing) {
        existing.quantity = (parseInt(existing.quantity, 10) || 1) + 1;
        existing.total_amount = Math.round(existing.price * existing.quantity * 100) / 100;
      } else {
        window.assignExtraServices.push({
          hotel_service_id: Number(serviceId),
          service_name: name,
          price: Number(price) || 0,
          quantity: 1,
          total_amount: Number(price) || 0
        });
      }
      renderAssignExtraServicesList();
      calculateAssignBilling();
    }

    function updateAssignExtraServiceQty(idx, qty) {
      const item = window.assignExtraServices[idx];
      if (!item) return;
      item.quantity = Math.max(1, parseInt(qty, 10) || 1);
      item.total_amount = Math.round(item.price * item.quantity * 100) / 100;
      renderAssignExtraServicesList();
      calculateAssignBilling();
    }

    function updateAssignExtraServicePrice(idx, price) {
      const item = window.assignExtraServices[idx];
      if (!item) return;
      item.price = Math.max(0, parseFloat(price) || 0);
      item.total_amount = Math.round(item.price * item.quantity * 100) / 100;
      renderAssignExtraServicesList();
      calculateAssignBilling();
    }

    function removeAssignExtraService(idx) {
      window.assignExtraServices.splice(idx, 1);
      renderAssignExtraServicesList();
      calculateAssignBilling();
    }

    function getAssignExtraServicesTotal() {
      return (window.assignExtraServices || []).reduce((sum, s) => sum + (Number(s.total_amount) || 0), 0);
    }

    function renderAssignExtraServicesList() {
      const box = document.getElementById('assign-extra-services-list');
      if (!box) return;
      if (!window.assignExtraServices || window.assignExtraServices.length === 0) {
        box.innerHTML = '';
        box.classList.add('d-none');
        return;
      }
      box.classList.remove('d-none');
      const esc = (typeof escapeHtml === 'function')
        ? escapeHtml
        : (str => String(str ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m])));
      box.innerHTML = window.assignExtraServices.map((s, idx) => `
            <div class="d-flex align-items-center justify-content-between gap-2 bg-white border pms-border-emerald-200 rounded-2 pms-px-2-5 py-2 pms-text-xs">
              <div class="pms-min-w-0 pms-flex-1 fw-bold pms-text-slate-800 text-truncate" title="${esc(s.service_name)}">${esc(s.service_name)}</div>
              <div class="d-flex align-items-center pms-gap-1-5 flex-shrink-0">
                <input type="number" min="1" value="${s.quantity}" onchange="updateAssignExtraServiceQty(${idx}, this.value)" class="pms-w-12 pms-h-7 px-1 text-center font-monospace fw-bold border pms-border-slate-200 rounded-1 pms-text-xs" title="Qty">
                <input type="number" min="0" step="any" value="${s.price}" onchange="updateAssignExtraServicePrice(${idx}, this.value)" class="pms-w-20 pms-h-7 pms-px-1-5 text-end font-monospace fw-bold border pms-border-slate-200 rounded-1 pms-text-xs" title="Price">
                <span class="font-monospace fw-bold pms-text-emerald-700 pms-w-20 text-end flex-shrink-0">₹${Number(s.total_amount || 0).toLocaleString('en-IN')}</span>
                <button type="button" onclick="removeAssignExtraService(${idx})" class="pms-text-rose-500 pms-hover-text-rose-700 fw-bolder pms-px-1-5 pms-cursor-pointer bg-transparent pms-border-none pms-text-sm">&times;</button>
              </div>
            </div>
          `).join('');
    }

    let activeAssignQrRow = null;
    let assignQrPollTimer = null;
    let activeAssignQrToken = null;

    function clearAssignGuestTableData() {
      const uCat = document.getElementById('assign-universal-category-select');
      const uFloor = document.getElementById('assign-universal-floor-select');
      const uTariff = document.getElementById('assign-universal-tariff-input');
      if (uCat) uCat.value = '';
      if (uFloor) uFloor.value = '';
      if (uTariff) uTariff.value = '';

      document.querySelectorAll('#assign-guests-container .assign-guest-row').forEach((row, idx) => {
        if (idx > 0) {
          const nameInp = row.querySelector('.assign-g-name');
          if (nameInp) nameInp.value = `Guest #${idx + 1}`;
        }
        ['.assign-g-mobile', '.assign-g-email', '.assign-g-address', '.assign-g-city', '.assign-g-id-num', '.assign-g-priv-no', '.assign-g-gstin', '.assign-g-comp-name', '.assign-g-comp-addr'].forEach(sel => {
          const el = row.querySelector(sel);
          if (el) el.value = '';
        });
        const rateInp = row.querySelector('.assign-rate-inp');
        if (rateInp) rateInp.value = '0';
        const rmSel = row.querySelector('.assign-g-room');
        if (rmSel) rmSel.value = '';
      });
      calculateAssignBilling();
    }

    function updateAssignRowQrButton(tr) {
      if (!tr) return;
      const btn = tr.querySelector('.assign-qr-btn');
      if (!btn) return;
      const docs = Array.isArray(tr._guestDocuments) ? tr._guestDocuments : [];
      if (docs.length > 0) {
        btn.className = 'assign-qr-btn p-1 rounded-2 pms-bg-emerald-50 pms-hover-bg-emerald-100 border pms-border-emerald-300 pms-text-emerald-700 pms-text-9px fw-bold pms-cursor-pointer d-inline-flex flex-column align-items-center justify-content-center pms-gap-0-5 flex-shrink-0 pms-w-54px pms-min-h-64px';
        btn.innerHTML = `<i class="fa-solid fa-file-circle-check pms-text-lg pms-text-emerald-600"></i><span>Uploaded</span><span class="pms-px-1-5 rounded-pill pms-bg-emerald-600 text-white pms-text-9px lh-sm">${docs.length}</span>`;
      } else {
        btn.className = 'assign-qr-btn p-1 rounded-2 pms-bg-indigo-50 pms-hover-bg-indigo-100 border pms-border-indigo-200 pms-text-indigo-700 pms-text-9px fw-bold pms-cursor-pointer d-inline-flex flex-column align-items-center pms-gap-0-5 flex-shrink-0';
        btn.innerHTML = `<img class="pms-w-11 pms-h-11 rounded-1 bg-white border pms-border-slate-200 pms-object-contain" src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=Guest" alt="QR"><span>Scan QR</span>`;
      }
    }

    function openAssignQrModal(btn) {
      const tr = btn.closest('.assign-guest-row');
      if (!tr) return;
      activeAssignQrRow = tr;

      const gName = tr.querySelector('.assign-g-name')?.value?.trim() || 'Guest';
      const gMobile = tr.querySelector('.assign-g-mobile')?.value?.trim() || '';
      const labelEl = document.getElementById('assign-qr-guest-label');
      if (labelEl) labelEl.textContent = gMobile ? `${gName} (${gMobile})` : gName;

      const docs = Array.isArray(tr._guestDocuments) ? tr._guestDocuments : [];
      if (docs.length > 0) {
        showAssignQrDocsOnly();
      } else {
        showAssignQrUploadSection();
      }

      const modal = document.getElementById('assign-qr-modal');
      if (modal) {
        modal.classList.remove('d-none');
        modal.classList.add('d-flex');
      }
    }

    function closeAssignQrModal() {
      const modal = document.getElementById('assign-qr-modal');
      if (modal) {
        modal.classList.add('d-none');
        modal.classList.remove('d-flex');
      }
      if (assignQrPollTimer) {
        clearInterval(assignQrPollTimer);
        assignQrPollTimer = null;
      }
      activeAssignQrToken = null;
    }

    function showAssignQrDocsOnly() {
      const uploadedSec = document.getElementById('assign-qr-uploaded-section');
      const uploadSec = document.getElementById('assign-qr-upload-section');
      if (uploadedSec) uploadedSec.classList.remove('d-none');
      if (uploadSec) uploadSec.classList.add('d-none');
      if (assignQrPollTimer) {
        clearInterval(assignQrPollTimer);
        assignQrPollTimer = null;
      }
      renderAssignQrDocs();
    }

    function showAssignQrUploadSection() {
      const uploadedSec = document.getElementById('assign-qr-uploaded-section');
      const uploadSec = document.getElementById('assign-qr-upload-section');
      const backBtn = document.getElementById('assign-qr-back-to-docs-btn');
      const docs = Array.isArray(activeAssignQrRow?._guestDocuments) ? activeAssignQrRow._guestDocuments : [];
      if (docs.length > 0) {
        uploadedSec?.classList.remove('d-none');
        backBtn?.classList.remove('d-none');
        renderAssignQrDocs();
      } else {
        uploadedSec?.classList.add('d-none');
        backBtn?.classList.add('d-none');
      }
      uploadSec?.classList.remove('d-none');
      initAssignQrUploadSession();
    }

    function renderAssignQrDocs() {
      const listEl = document.getElementById('assign-qr-docs-list');
      const countEl = document.getElementById('assign-qr-docs-count');
      const docs = Array.isArray(activeAssignQrRow?._guestDocuments) ? activeAssignQrRow._guestDocuments : [];
      if (countEl) countEl.textContent = String(docs.length);
      if (!listEl) return;

      const baseAsset = "{{ rtrim(config('app.image_path') ?: asset(''), '/') }}/";
      listEl.innerHTML = docs.map((doc, idx) => {
        const rawUrl = typeof doc === 'string' ? doc : (doc?.url || doc?.path || '');
        const url = (typeof window.resolveAppAsset === 'function')
          ? window.resolveAppAsset(rawUrl)
          : (rawUrl.startsWith('http://') || rawUrl.startsWith('https://') || rawUrl.startsWith('//') || rawUrl.startsWith('/')
            ? rawUrl
            : (baseAsset + rawUrl.replace(/^\/+/, '')));
        const name = (typeof doc === 'object' && doc?.name) ? doc.name : `Document #${idx + 1}`;
        const isPdf = /\.pdf(\?|$)/i.test(url);
        return `
              <a href="${escAssignHtml(url)}" target="_blank" rel="noopener"
                 class="group d-block border pms-border-slate-200 pms-hover-border-indigo-400 rounded-3 overflow-hidden pms-bg-slate-50 pms-transition-all text-decoration-none">
                <div class="pms-h-28 pms-bg-slate-100 d-flex align-items-center justify-content-center overflow-hidden">
                  ${isPdf
            ? '<div class="d-flex flex-column align-items-center pms-text-rose-600"><i class="fa-solid fa-file-pdf pms-text-3xl"></i><span class="pms-text-10px fw-bold mt-1">PDF Document</span></div>'
            : `<img src="${escAssignHtml(url)}" alt="${escAssignHtml(name)}" class="w-100 h-100 pms-object-cover pms-group-hover-scale-105 pms-transition-transform">`
          }
                </div>
                <div class="pms-px-2-5 pms-py-1-5 bg-white border-top pms-border-slate-200 d-flex align-items-center justify-content-between gap-1">
                  <span class="pms-text-11px fw-bold pms-text-slate-700 text-truncate">${escAssignHtml(name)}</span>
                  <i class="fa-solid fa-arrow-up-right-from-square pms-text-10px pms-text-indigo-600 flex-shrink-0"></i>
                </div>
              </a>
            `;
      }).join('');
    }

    async function initAssignQrUploadSession() {
      if (!activeAssignQrRow) return;
      if (assignQrPollTimer) {
        clearInterval(assignQrPollTimer);
        assignQrPollTimer = null;
      }

      const loadingEl = document.getElementById('assign-qr-loading');
      const bodyEl = document.getElementById('assign-qr-body');
      const errEl = document.getElementById('assign-qr-error');
      const statusPill = document.getElementById('assign-qr-status-pill');

      loadingEl?.classList.remove('d-none');
      bodyEl?.classList.add('d-none');
      errEl?.classList.add('d-none');
      if (statusPill) {
        statusPill.className = 'pms-px-3 py-1 rounded-pill pms-bg-amber-50 border pms-border-amber-200 pms-text-amber-800 pms-text-11px fw-bold d-flex align-items-center pms-gap-1-5';
        statusPill.innerHTML = '<i class="fa-solid fa-clock"></i> Waiting for guest upload...';
      }

      const gName = activeAssignQrRow.querySelector('.assign-g-name')?.value?.trim() || 'Guest';
      const gMobile = activeAssignQrRow.querySelector('.assign-g-mobile')?.value?.trim() || '';
      const rmSel = activeAssignQrRow.querySelector('.assign-g-room');
      const roomLabel = rmSel && rmSel.value ? (rmSel.options[rmSel.selectedIndex]?.text || rmSel.value) : '';

      try {
        const res = await fetch(`{{ route('frontoffice.guest-upload.init') }}`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
          body: JSON.stringify({
            guest_name: gName,
            mobile: gMobile,
            room: roomLabel,
            reserve_id: currentAssignData?.reserve_id || ''
          })
        });
        const data = await res.json();
        if (!data.success || !data.token) {
          throw new Error(data.message || 'Could not initialize QR upload session.');
        }

        activeAssignQrToken = data.token;
        const qrImg = document.getElementById('assign-qr-img');
        const linkInp = document.getElementById('assign-qr-link-input');
        if (qrImg) qrImg.src = data.qr_image_url;
        if (linkInp) linkInp.value = data.upload_url || '';

        loadingEl?.classList.add('d-none');
        bodyEl?.classList.remove('d-none');

        assignQrPollTimer = setInterval(() => pollAssignQrStatus(data.token), 2500);
      } catch (e) {
        loadingEl?.classList.add('d-none');
        if (errEl) {
          errEl.textContent = e.message || 'Failed to generate QR code.';
          errEl.classList.remove('d-none');
        }
      }
    }

    async function pollAssignQrStatus(token) {
      if (!token || token !== activeAssignQrToken || !activeAssignQrRow) return;
      try {
        const res = await fetch(`{{ url('front-office/guest-upload/status') }}/${encodeURIComponent(token)}`, {
          headers: { 'Accept': 'application/json' }
        });
        const data = await res.json();
        if (!data.success) return;

        if (data.status === 'completed' && Array.isArray(data.documents) && data.documents.length > 0) {
          clearInterval(assignQrPollTimer);
          assignQrPollTimer = null;

          const existing = Array.isArray(activeAssignQrRow._guestDocuments) ? activeAssignQrRow._guestDocuments : [];
          const existingUrls = new Set(existing.map(d => (typeof d === 'string' ? d : (d?.url || d?.path || ''))));
          data.documents.forEach(d => {
            const u = typeof d === 'string' ? d : (d?.url || d?.path || '');
            if (u && !existingUrls.has(u)) {
              existing.push(d);
              existingUrls.add(u);
            }
          });
          activeAssignQrRow._guestDocuments = existing;
          updateAssignRowQrButton(activeAssignQrRow);

          if (data.id_card_type) {
            const idSelect = activeAssignQrRow.querySelector('.assign-g-id-type');
            if (idSelect) {
              const needle = String(data.id_card_type).toLowerCase().trim();
              const keywords = ['aadhaar', 'aadhar', 'passport', 'driving', 'license', 'voter', 'pan', 'govt', 'government', 'other'];
              for (const opt of idSelect.options) {
                if (!opt.value) continue;
                const hay = opt.text.toLowerCase().trim();
                if (!hay) continue;
                if (hay === needle || hay.includes(needle) || needle.includes(hay)
                  || keywords.some(k => needle.includes(k) && hay.includes(k))
                  || (needle.includes('aadhar') && hay.includes('aadhaar'))
                  || (needle.includes('aadhaar') && hay.includes('aadhar'))
                  || (needle.includes('govt') && hay.includes('government'))) {
                  idSelect.value = opt.value;
                  break;
                }
              }
              idSelect.dispatchEvent(new Event('change', { bubbles: true }));
              if (window.jQuery && window.jQuery(idSelect).hasClass('select2-hidden-accessible')) {
                window.jQuery(idSelect).trigger('change');
              }
            }
          }
          if (data.id_card_number) {
            const idInput = activeAssignQrRow.querySelector('.assign-g-id-num');
            if (idInput) {
              idInput.value = data.id_card_number;
            }
          }

          const statusPill = document.getElementById('assign-qr-status-pill');
          if (statusPill) {
            statusPill.className = 'pms-px-3 py-1 rounded-pill pms-bg-emerald-50 border pms-border-emerald-200 pms-text-emerald-700 pms-text-11px fw-bold d-flex align-items-center pms-gap-1-5';
            statusPill.innerHTML = `<i class="fa-solid fa-circle-check"></i> ${data.documents.length} document(s) received!`;
          }
          showAssignQrDocsOnly();
        } else if (data.status === 'expired') {
          clearInterval(assignQrPollTimer);
          assignQrPollTimer = null;
          const statusPill = document.getElementById('assign-qr-status-pill');
          if (statusPill) {
            statusPill.className = 'pms-px-3 py-1 rounded-pill pms-bg-rose-50 border pms-border-rose-200 pms-text-rose-700 pms-text-11px fw-bold d-flex align-items-center pms-gap-1-5';
            statusPill.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> QR Expired. Reopen to regenerate.';
          }
        }
      } catch (e) {
        // silent poll retry
      }
    }

    function copyAssignQrLink() {
      const inp = document.getElementById('assign-qr-link-input');
      if (!inp || !inp.value) return;
      navigator.clipboard?.writeText(inp.value).then(() => {
        if (typeof Swal !== 'undefined') {
          Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Upload link copied', showConfirmButton: false, timer: 1500 });
        }
      });
    }

    document.addEventListener('DOMContentLoaded', function () {
      window.assignExtraServices = Array.isArray(currentAssignData?.extra_services)
        ? currentAssignData.extra_services.map(s => ({
          hotel_service_id: s.hotel_service_id ? Number(s.hotel_service_id) : null,
          service_name: s.service_name || 'Service',
          price: Number(s.price || 0),
          quantity: Math.max(1, parseInt(s.quantity || 1, 10)),
          total_amount: Number(s.total_amount || 0),
        }))
        : [];
      renderAssignExtraServicesList();
      renderAssignGuestsInitial();
      onAssignRateOrPlanChange();
      initAssignSearchableSelects();
      initAssignExtraServicesSelect2();
    });
  </script>
@endpush