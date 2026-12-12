@extends('frontoffice.layouts.app')

@section('title', 'Assign Room to Guest - ' . ($assignData['guest_name'] ?? 'Arrival'))

@section('content')
@php
  $d = $assignData;
  $hasPriv = !empty($d['has_privilege_card']) || !empty($d['privilege_card_no']);
@endphp
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    <!-- Top Header Banner -->
    <div class="bg-gradient-to-r from-indigo-700 via-indigo-800 to-indigo-900 text-white rounded-2xl p-4 sm:p-5 shadow-sm flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-3 min-w-0">
        <a href="{{ route('frontoffice.arrivals') }}" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition-all shrink-0" title="Back to Arrivals">
          <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-base sm:text-lg font-black text-white m-0 truncate">Assign Room to Guest: {{ $d['guest_name'] ?? 'Guest' }}</h1>
            <span class="px-2.5 py-0.5 rounded-full bg-amber-400 text-slate-900 text-[10px] font-black uppercase">Arrival</span>
            <span class="px-2.5 py-0.5 rounded-full bg-white/20 text-white text-[11px] font-mono font-bold">{{ $d['reserve_id'] ?? '-' }}</span>
            <span class="px-2.5 py-0.5 rounded-full bg-white/20 text-white text-[11px] font-mono">{{ $d['folio_number'] ?: '-' }}</span>
          </div>
          <p class="text-xs text-indigo-100 font-medium mt-0.5 m-0">
            Stay: {{ $d['checkin_date'] ?? '' }} &rarr; {{ $d['checkout_date'] ?? '' }} ({{ $d['nights'] ?? 1 }} {{ ($d['nights'] ?? 1) == 1 ? 'Night' : 'Nights' }})
          </p>
        </div>
      </div>

      <div class="flex items-center gap-2">
        @if(!empty($d['booking_id']))
          <a href="{{ route('frontoffice.folio.view', $d['booking_id']) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold shadow-xs transition-all">
            <i class="fa-solid fa-file-invoice"></i> View Folio / Generate Bill
          </a>
        @endif
        <a href="{{ route('frontoffice.arrivals') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-bold transition-all">
          <i class="fa-solid fa-arrow-left"></i> Back to Arrivals
        </a>
      </div>
    </div>

    <!-- Full-Width Stacked Layout (Top: Room Allocation, Bottom: Billing & Actions) -->
    <div class="flex flex-col gap-4 w-full">

      <!-- LEFT COLUMN: Room, Tariff, Meal Plan, Privilege Card, Discount, GST, Advance -->
      <div class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs space-y-4">
        <div class="pb-3 border-b border-slate-100 flex items-center justify-between">
          <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider m-0 flex items-center gap-2">
            <i class="fa-solid fa-hotel text-indigo-600"></i> Room Allocation &amp; Arrival Details
          </h2>
          <span id="assign-room-count-badge" class="text-[10px] text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full font-bold">Loading...</span>
        </div>

        <input type="hidden" id="assign-booking-id" value="{{ $d['booking_id'] }}">

        @php
          $qData = $d['quota'] ?? ['requested_guests' => 1, 'requested_rooms' => 1, 'checked_in_rooms_count' => 0, 'checked_in_guests_count' => 0, 'remaining_rooms' => 1];
          $curRegTypeId = (string)($d['registration_type_id'] ?? '');
          $curRegTypeName = strtolower((string)($d['registration_type_name'] ?? ''));
          $isCorporateInit = str_contains($curRegTypeName, 'corporate') || str_contains($curRegTypeName, 'company') || !empty($d['company_id']) || !empty($d['new_company_name']);
          $isRegularInit = str_contains($curRegTypeName, 'regular');
          $isPrivilegeInit = str_contains($curRegTypeName, 'privilege');
          $isNewCompInit = !empty($d['new_company_name']) && empty($d['company_id']);
        @endphp

        <!-- TOP 50% / 50% GRID: Quota (Left 50%) + Guest Type & Meal Plan (Right 50%) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-stretch">
        <!-- Group Guests & Rooms Quota Adjuster (Expandable: e.g., 10 -> 11 guests, increase rooms) -->
        <div class="bg-indigo-50/50 border border-indigo-200 rounded-xl p-3.5 space-y-2.5 flex flex-col justify-between">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-[11px] font-black text-indigo-900 uppercase tracking-wider flex items-center gap-1.5">
              <i class="fa-solid fa-users-gear text-indigo-600"></i> Booking Guests &amp; Rooms Quota
            </span>
            <span class="text-[10px] font-bold text-indigo-700 bg-white border border-indigo-200 px-2 py-0.5 rounded-full">
              Checked In: {{ $qData['checked_in_rooms_count'] }}/{{ $qData['requested_rooms'] }} Rooms • {{ $qData['checked_in_guests_count'] }}/{{ $qData['requested_guests'] }} Guests{{ ($qData['requested_children'] ?? 0) > 0 ? ' + ' . $qData['requested_children'] . ' Child' : '' }}
            </span>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
            <div>
              <label for="assign-requested-guests" class="block text-[10px] font-black text-slate-600 uppercase tracking-wider mb-1">
                Total Guests (Auto-syncs Table)
              </label>
              <input type="number" id="assign-requested-guests" min="1" value="{{ max(1, (int)$qData['requested_guests']) }}"
                     oninput="onAssignGuestsCountChange(event)" onchange="onAssignGuestsCountChange(event)" onkeyup="onAssignGuestsCountChange(event)"
                     class="w-full h-9 px-3 text-xs font-mono font-black rounded-lg border border-indigo-200 bg-white text-slate-900 focus:border-indigo-500 outline-none">
            </div>
            <div>
              <label for="assign-requested-children" class="block text-[10px] font-black text-amber-700 uppercase tracking-wider mb-1">
                Total Child
              </label>
              <input type="number" id="assign-requested-children" min="0" value="{{ max(0, (int)($d['requested_children'] ?? ($qData['requested_children'] ?? 0))) }}"
                     class="w-full h-9 px-3 text-xs font-mono font-black rounded-lg border border-amber-200 bg-white text-amber-800 focus:border-amber-500 outline-none">
            </div>
            <div>
              <label for="assign-requested-rooms" class="block text-[10px] font-black text-slate-600 uppercase tracking-wider mb-1">
                Total Rooms Needed (Can Increase If Available)
              </label>
              <input type="number" id="assign-requested-rooms" min="1" value="{{ max(1, (int)$qData['requested_rooms']) }}"
                     oninput="validateAssignRoomsQuota()"
                     class="w-full h-9 px-3 text-xs font-mono font-black rounded-lg border border-emerald-300 bg-white text-emerald-800 focus:border-emerald-500 outline-none">
            </div>
          </div>
          <div id="assign-quota-warning" class="hidden p-2.5 rounded-lg bg-rose-50 border border-rose-300 text-rose-800 text-[11px] font-bold flex items-center gap-1.5">
            <i class="fa-solid fa-triangle-exclamation text-rose-600 shrink-0"></i>
            <span id="assign-quota-warning-text"></span>
          </div>
          @if(!empty($d['checked_in_rooms']))
            <div class="pt-1.5 border-t border-indigo-200/60 flex flex-wrap items-center gap-1.5">
              <span class="text-[10px] font-black text-emerald-800 uppercase">Already Checked-In:</span>
              @foreach($d['checked_in_rooms'] as $cir)
                <span class="text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-300 px-2 py-0.5 rounded-md">
                  R{{ $cir['room_number'] }}{{ !empty($cir['guest_names']) ? ' (' . $cir['guest_names'] . ')' : '' }}
                </span>
              @endforeach
            </div>
          @endif
        </div>

        <!-- Right 50%: Guest Type + Meal Plan -->
        <div class="flex flex-col gap-3">
        <div class="bg-slate-50/90 border border-slate-200/90 rounded-xl p-3.5 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <label for="assign-reg-type-select" class="text-[11px] font-black text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
              <i class="fa-solid fa-user-tag text-indigo-600"></i> Guest Type / Registration Type
            </label>
            <select id="assign-reg-type-select" onchange="onAssignGuestTypeChange()" class="h-9 px-3 text-xs font-bold rounded-xl border border-indigo-300 bg-white text-slate-900 focus:border-indigo-500 outline-none cursor-pointer min-w-[180px]">
              @foreach($d['registration_types'] ?? [] as $rt)
                <option value="{{ $rt['id'] }}" data-name="{{ strtolower($rt['name']) }}" {{ $curRegTypeId === (string)$rt['id'] ? 'selected' : '' }}>
                  {{ $rt['name'] }}
                </option>
              @endforeach
            </select>
          </div>

          <!-- Regular Guest Picker (when Guest Type = Regular) -->
          <div id="assign-regular-box" class="{{ $isRegularInit ? '' : 'hidden' }} pt-2 border-t border-slate-200/80 space-y-1.5">
            <label class="block text-[10.5px] font-bold text-indigo-900 uppercase">Select Regular Guest</label>
            <select id="assign-regular-guest-select" onchange="onAssignRegularGuestChange(this)" class="w-full h-9 px-3 text-xs font-semibold rounded-xl border border-indigo-200 bg-white text-slate-900 focus:border-indigo-500 outline-none">
              <option value="">-- Current Guest ({{ $d['guest_name'] ?? 'Guest' }}) --</option>
              @foreach($d['regular_guests'] ?? [] as $rg)
                <option value="{{ $rg['id'] }}"
                        data-title-id="{{ $rg['title_id'] ?? '' }}"
                        data-name="{{ $rg['guest_name'] ?? '' }}"
                        data-mobile="{{ $rg['mobile'] ?? '' }}"
                        data-email="{{ $rg['email'] ?? '' }}"
                        data-city="{{ $rg['city'] ?? '' }}"
                        data-address="{{ $rg['guest_address'] ?? '' }}"
                        data-has-gst="{{ !empty($rg['has_gst']) ? '1' : '0' }}"
                        data-comp-name="{{ $rg['company_name'] ?? '' }}"
                        data-comp-gst="{{ $rg['company_gst'] ?? '' }}"
                        data-comp-addr="{{ $rg['company_address'] ?? '' }}"
                        data-id-type="{{ $rg['id_card_type_id'] ?? '' }}"
                        data-id-num="{{ $rg['id_card_number'] ?? '' }}"
                        data-has-priv="{{ !empty($rg['has_privilege_card']) ? '1' : '0' }}"
                        data-priv-no="{{ $rg['privilege_card_no'] ?? '' }}"
                        {{ (string)($d['guest_id'] ?? '') === (string)$rg['id'] ? 'selected' : '' }}>
                  {{ $rg['mobile'] ?: 'No Mobile' }} — {{ ($rg['title']['name'] ?? '') ? $rg['title']['name'] . ' ' : '' }}{{ $rg['guest_name'] }}
                </option>
              @endforeach
            </select>
            <div class="regular-history-bar hidden mt-2 pt-2 border-t border-indigo-200/70 flex flex-wrap items-center justify-between gap-2">
              <div class="regular-history-summary text-[11px] font-bold text-indigo-900 flex items-center gap-1.5">
                <i class="fa-solid fa-clock-rotate-left text-indigo-600"></i>
                <span>Loading previous stay history...</span>
              </div>
              <button type="button" onclick="openRegularGuestHistoryFromBlock(this)" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold shadow-xs transition-all cursor-pointer">
                <i class="fa-solid fa-history"></i> View Previous Stays
              </button>
            </div>
          </div>

          <!-- Corporate Company Picker (when Guest Type = Corporate / Company) -->
          <div id="assign-corporate-box" class="{{ $isCorporateInit ? '' : 'hidden' }} p-3.5 bg-emerald-50/50 border border-dashed border-emerald-400 rounded-xl space-y-3">
            <div>
              <div class="flex items-center justify-between gap-2 mb-1.5">
                <label class="block text-[10.5px] font-black text-emerald-800 uppercase tracking-wider">
                  <i class="fa-solid fa-building mr-1"></i> Company Name
                </label>
                <span id="assign-company-discount-notice" class="hidden text-[10px] font-extrabold text-emerald-700 bg-emerald-100 border border-emerald-300 px-2 py-0.5 rounded-full"></span>
              </div>
              <select id="assign-company-select" onchange="onAssignCompanyChange(this)" class="w-full h-9 px-3 text-xs font-semibold rounded-xl border border-emerald-400 bg-white text-slate-900 focus:border-emerald-500 outline-none">
                <option value="">-- Select Corporate Account --</option>
                @foreach($d['companies'] ?? [] as $comp)
                  <option value="{{ $comp['id'] }}"
                          data-name="{{ $comp['name'] }}"
                          data-gstin="{{ $comp['gstin'] ?? '' }}"
                          data-address="{{ $comp['address'] ?? '' }}"
                          data-disc-type="{{ $comp['discount_type'] ?? 'percentage' }}"
                          data-disc-val="{{ (float)($comp['discount_value'] ?? 0) }}"
                          data-food-type="{{ $comp['food_discount'] ?? 'percentage' }}"
                          data-food-val="{{ (float)($comp['food_value'] ?? 0) }}"
                          {{ (string)($d['company_id'] ?? '') === (string)$comp['id'] ? 'selected' : '' }}>
                    {{ $comp['name'] }}{{ !empty($comp['gstin']) ? ' (' . $comp['gstin'] . ')' : '' }}
                  </option>
                @endforeach
                <option value="new" {{ $isNewCompInit ? 'selected' : '' }}>+ Register New Company</option>
              </select>
            </div>

            <!-- New Company Registration Fields -->
            <div id="assign-new-company-fields" class="{{ $isNewCompInit ? '' : 'hidden' }} border-t border-emerald-200 pt-3 space-y-2.5">
              <div>
                <label class="block text-[10px] font-black mb-1 text-slate-600 uppercase tracking-wider">New Company Name</label>
                <input type="text" id="assign-new-comp-name" value="{{ $d['new_company_name'] ?? '' }}" class="w-full h-9 px-3 text-xs rounded-lg border border-slate-300 bg-white" placeholder="Full Corporate Entity Name">
              </div>
              <div>
                <label class="block text-[10px] font-black mb-1 text-slate-600 uppercase tracking-wider">Company Address</label>
                <input type="text" id="assign-new-comp-address" value="{{ $d['new_company_address'] ?? '' }}" class="w-full h-9 px-3 text-xs rounded-lg border border-slate-300 bg-white" placeholder="Billing Address">
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                  <label class="block text-[10px] font-black mb-1 text-slate-600 uppercase tracking-wider">GSTIN</label>
                  <input type="text" id="assign-new-comp-gstin" value="{{ $d['new_company_gstin'] ?? '' }}" class="w-full h-9 px-3 text-xs font-mono rounded-lg border border-slate-300 bg-white" placeholder="29ABCDE1234F1Z5">
                </div>
                <div>
                  <label class="block text-[10px] font-black mb-1 text-slate-600 uppercase tracking-wider">Corporate Phone</label>
                  <input type="text" id="assign-new-comp-phone" value="{{ $d['new_company_phone'] ?? '' }}" class="w-full h-9 px-3 text-xs rounded-lg border border-slate-300 bg-white" placeholder="Office / Mobile">
                </div>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div class="p-2.5 bg-white border border-emerald-300 rounded-lg">
                  <label class="block text-[10px] font-black mb-1 text-emerald-700 uppercase tracking-wider">Corporate Room Discount</label>
                  <div class="flex items-center gap-1.5">
                    <select id="assign-new-comp-disc-type" onchange="syncNewCompanyAssignDiscount()" class="h-8 px-2 text-xs font-bold rounded-lg border border-slate-300 bg-white">
                      <option value="percentage">%</option>
                      <option value="amount">₹</option>
                    </select>
                    <input type="number" id="assign-new-comp-disc-val" min="0" step="any" oninput="syncNewCompanyAssignDiscount()" class="w-full h-8 px-2.5 text-xs font-mono font-bold rounded-lg border border-slate-300 bg-white" placeholder="e.g. 10">
                  </div>
                </div>
                <div class="p-2.5 bg-white border border-emerald-300 rounded-lg">
                  <label class="block text-[10px] font-black mb-1 text-emerald-700 uppercase tracking-wider">Restaurant Food Discount</label>
                  <div class="flex items-center gap-1.5">
                    <select id="assign-new-comp-food-type" onchange="syncNewCompanyAssignFoodDiscount()" class="h-8 px-2 text-xs font-bold rounded-lg border border-slate-300 bg-white">
                      <option value="percentage">%</option>
                      <option value="amount">₹</option>
                    </select>
                    <input type="number" id="assign-new-comp-food-val" min="0" step="any" oninput="syncNewCompanyAssignFoodDiscount()" class="w-full h-8 px-2.5 text-xs font-mono font-bold rounded-lg border border-slate-300 bg-white" placeholder="e.g. 10">
                  </div>
                </div>
              </div>
            </div>

            <!-- Corporate Food Advance & Food Discount -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
              <div class="p-2.5 bg-white border border-emerald-300 rounded-lg">
                <label class="block text-[10px] font-black text-emerald-800 uppercase tracking-wider mb-1">
                  <i class="fa-solid fa-utensils text-emerald-600 mr-1"></i> Company Food Advance (₹)
                </label>
                <input type="number" id="assign-company-food-advance" min="0" step="any" value="{{ (float)($d['food_advance'] ?? 0) }}" class="w-full h-8 px-2.5 text-xs font-mono font-bold rounded-lg border border-slate-300 bg-white" placeholder="0">
              </div>
              <div class="p-2.5 bg-white border border-emerald-300 rounded-lg">
                <label class="block text-[10px] font-black text-emerald-800 uppercase tracking-wider mb-1">
                  <i class="fa-solid fa-percent text-emerald-600 mr-1"></i> Company Food Discount
                </label>
                <div class="flex items-center gap-1.5">
                  <select id="assign-company-food-discount-type" class="h-8 px-2 text-xs font-bold rounded-lg border border-slate-300 bg-white">
                    <option value="percentage" {{ ($d['food_discount'] ?? 'percentage') === 'percentage' ? 'selected' : '' }}>%</option>
                    <option value="amount" {{ ($d['food_discount'] ?? '') === 'amount' ? 'selected' : '' }}>₹</option>
                  </select>
                  <input type="number" id="assign-company-food-discount-val" min="0" step="any" value="{{ (float)($d['food_value'] ?? 0) }}" class="w-full h-8 px-2.5 text-xs font-mono font-bold rounded-lg border border-slate-300 bg-white" placeholder="0">
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Meal Plan Selection -->
        <div class="bg-white border border-slate-200/80 rounded-xl p-3.5">
          <label for="assign-plan-select" class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1.5 flex items-center justify-between">
            <span><i class="fa-solid fa-utensils text-orange-500 mr-1"></i> Meal Plan</span>
            <span id="assign-plan-rate-label" class="text-[10px] font-bold font-mono text-orange-700">+₹ 0 / night</span>
          </label>
          <select id="assign-plan-select" class="w-full h-10 px-3 text-xs font-bold rounded-xl border border-slate-300 bg-white text-slate-900 focus:border-orange-500 outline-none cursor-pointer" onchange="onAssignRateOrPlanChange()">
            <option value="" data-price="0">None / Room Only (EP) - ₹ 0</option>
            @foreach($d['plans'] ?? [] as $pl)
              <option value="{{ $pl['id'] }}" data-price="{{ (float)$pl['price'] }}" {{ (string)($d['plan_id'] ?? '') === (string)$pl['id'] ? 'selected' : '' }}>
                {{ $pl['plan_name'] }} (₹ {{ number_format(round((float)$pl['price'])) }}/night)
              </option>
            @endforeach
          </select>
        </div>
        </div>
        </div>

        <!-- Excel-Style Multi-Guest & Room Allocation Table (Same as Check-In / Arrival Form) -->
        <style>
          .assign-guest-excel-table { width: 100%; min-width: 1340px; border-collapse: collapse; font-size: 12px; }
          .assign-guest-excel-table thead th {
            background: #eef4ff; color: #0f172a; font-weight: 800; font-size: 11px;
            padding: 8px 8px; border: 1px solid #cbd5e1; text-align: left; white-space: nowrap;
          }
          .assign-guest-excel-table tbody td {
            padding: 6px 6px; border: 1px solid #e2e8f0; vertical-align: middle; background: #ffffff;
          }
          .assign-guest-excel-table .pms-input-field { height: 34px; font-size: 12px; }
        </style>
        <div class="bg-white border border-slate-200 rounded-xl shadow-2xs overflow-hidden">
          <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider m-0 flex items-center gap-2">
              <i class="fa-solid fa-users text-indigo-600"></i> Guest Details &amp; Room Allocation
            </h3>
            <div class="flex items-center gap-2 flex-wrap">
              <div class="inline-flex flex-wrap items-center gap-1.5 bg-white border border-slate-200 rounded-lg p-1">
                <select id="assign-universal-category-select" onchange="onAssignUniversalCategoryChange(this.value)"
                        class="h-7 px-2 text-xs font-semibold text-slate-700 bg-slate-50 border border-slate-200 rounded focus:outline-none focus:border-indigo-500 max-w-[140px]">
                  <option value="">All Categories</option>
                  @foreach(($categories ?? \App\Models\RoomCategory::where('status', 'Active')->get()) as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                  @endforeach
                </select>
                <select id="assign-universal-floor-select" onchange="onAssignUniversalFloorChange(this.value)"
                        class="h-7 px-2 text-xs font-semibold text-slate-700 bg-slate-50 border border-slate-200 rounded focus:outline-none focus:border-indigo-500 max-w-[120px]">
                  <option value="">All Floors</option>
                  @foreach(($floors ?? \App\Models\Floor::where('status', 'Active')->orderBy('floor', 'asc')->get()) as $fl)
                    <option value="{{ $fl->id }}">Floor {{ $fl->floor }}</option>
                  @endforeach
                </select>
                <input type="number" id="assign-universal-tariff-input" min="0" step="any" placeholder="Tariff (₹)"
                       class="w-28 h-7 px-2 text-xs font-mono font-bold text-emerald-700 bg-slate-50 border border-slate-200 rounded focus:outline-none focus:border-emerald-500">
                <button type="button" id="btn-assign-universal-tariff" onclick="applyAssignUniversalTariff()"
                        class="px-2.5 h-7 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-extrabold inline-flex items-center gap-1 cursor-pointer transition-colors border-0">
                  <i class="fa-solid fa-check text-[10px]"></i> Universal Apply
                </button>
              </div>
              <button type="button" id="btn-assign-add-guest" onclick="addAssignGuestRow()"
                      class="px-3 py-1.5 rounded-lg bg-amber-300 hover:bg-amber-400 border border-amber-500 text-slate-900 text-xs font-extrabold inline-flex items-center gap-1.5 cursor-pointer transition-colors disabled:opacity-45 disabled:cursor-not-allowed">
                <i class="fa-solid fa-user-plus text-[11px]"></i> Add Guest
              </button>
            </div>
          </div>

          <style>
            .assign-guest-excel-table {
              width: 100%;
              min-width: 1280px;
              table-layout: fixed;
              border-collapse: collapse;
            }
            .assign-guest-excel-table th,
            .assign-guest-excel-table td {
              vertical-align: top;
            }
            .assign-guest-excel-table .grid > * {
              min-width: 0;
            }
            .assign-guest-excel-table .select2-container {
              width: 100% !important;
              max-width: 100% !important;
              min-width: 0 !important;
            }
          </style>
          <div class="overflow-x-auto w-full">
            <table id="assign-guests-table" class="assign-guest-excel-table">
              <thead>
                <tr>
                  <th class="text-center w-10">SL</th>
                  <th class="w-[170px]">Name <span class="text-rose-600">*</span></th>
                  <th class="w-[170px]">Mobile / Email</th>
                  <th class="w-[190px]">Address / Nationality / City</th>
                  <th class="w-[155px]">Make / Has Priv.</th>
                  <th class="w-[145px]">Has GST</th>
                  <th class="w-[210px]">Room Cat. / Floor / No.</th>
                  <th class="w-[95px]">Tariff (₹)</th>
                  <th class="w-[185px]">ID Type / Number / QR</th>
                  <th class="text-center w-14">Action</th>
                </tr>
              </thead>
              <tbody id="assign-guests-container"></tbody>
            </table>
          </div>
        </div>

        <!-- BOTTOM 50% / 50% GRID: Discounts/GST/Advance/Services (Left 50%) + Billing Summary & Actions (Right 50%) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
        <div class="space-y-4">
        <!-- Privilege Club Discount Override (for Room & Food Discount calculation) -->
        <div id="assign-privilege-box" class="{{ ($hasPriv || $isPrivilegeInit) ? '' : 'hidden' }} bg-emerald-50/60 border border-emerald-200 rounded-xl p-3.5 space-y-2.5">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-extrabold text-emerald-900 inline-flex items-center gap-1.5">
              <i class="fa-solid fa-crown text-amber-500"></i> Privilege Club Discount Applied
            </span>
            <span id="assign-priv-card-badge" class="text-[10px] font-mono font-bold text-emerald-800 bg-white border border-emerald-200 px-2 py-0.5 rounded">{{ $d['privilege_card_no'] ?: 'Privilege' }}</span>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div>
              <label class="block text-[10px] font-bold text-emerald-800 uppercase mb-1">Room Discount</label>
              <div class="flex items-center gap-1.5">
                <select id="assign-priv-room-type" class="h-9 px-2 text-xs font-bold rounded-lg border border-emerald-300 bg-white" onchange="syncPrivilegeRoomDiscount()">
                  <option value="percentage" {{ ($d['privilege_room_discount_type'] ?? 'percentage') === 'percentage' ? 'selected' : '' }}>%</option>
                  <option value="amount" {{ ($d['privilege_room_discount_type'] ?? '') === 'amount' ? 'selected' : '' }}>₹</option>
                </select>
                <input type="number" id="assign-priv-room-val" min="0" step="any" value="{{ $d['privilege_room_discount_value'] ?? 0 }}" class="w-full h-9 px-2.5 text-xs font-mono font-bold rounded-lg border border-emerald-300 bg-white" oninput="syncPrivilegeRoomDiscount()">
              </div>
            </div>
            <div>
              <label class="block text-[10px] font-bold text-emerald-800 uppercase mb-1">Food Discount</label>
              <div class="flex items-center gap-1.5">
                <select id="assign-priv-food-type" class="h-9 px-2 text-xs font-bold rounded-lg border border-emerald-300 bg-white" onchange="calculateAssignBilling()">
                  <option value="percentage" {{ ($d['privilege_food_discount_type'] ?? 'percentage') === 'percentage' ? 'selected' : '' }}>%</option>
                  <option value="amount" {{ ($d['privilege_food_discount_type'] ?? '') === 'amount' ? 'selected' : '' }}>₹</option>
                </select>
                <input type="number" id="assign-priv-food-val" min="0" step="any" value="{{ $d['privilege_food_discount_value'] ?? 0 }}" class="w-full h-9 px-2.5 text-xs font-mono font-bold rounded-lg border border-emerald-300 bg-white" oninput="calculateAssignBilling()">
              </div>
            </div>
          </div>
        </div>

        <!-- Discount, Inc/Excl GST, Advance & Remarks -->
        <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-4 space-y-3">
          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
            <div>
              <label class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1.5">Room Discount</label>
              <div class="flex items-center gap-1.5">
                <select id="assign-disc-mode" class="h-9.5 px-2.5 text-xs font-bold rounded-lg border border-slate-300 bg-white" onchange="calculateAssignBilling()">
                  <option value="pct" {{ ($d['discount_percentage'] ?? 0) > 0 ? 'selected' : '' }}>%</option>
                  <option value="amt" {{ ($d['discount_percentage'] ?? 0) <= 0 && ($d['discount_amount'] ?? 0) > 0 ? 'selected' : '' }}>₹</option>
                </select>
                <input type="number" id="assign-discount-input" min="0" step="any" value="{{ ($d['discount_percentage'] ?? 0) > 0 ? $d['discount_percentage'] : round((float)($d['discount_amount'] ?? 0)) }}" class="w-full h-9.5 px-3 text-xs font-mono font-bold rounded-lg border border-slate-300 bg-white" oninput="calculateAssignBilling()">
              </div>
            </div>

            <div>
              <label class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1.5">GST Mode (Inc. / Excl.)</label>
              <div class="flex items-center gap-1.5">
                <label class="flex-1 flex items-center justify-center gap-1.5 h-9.5 px-2 rounded-lg border border-slate-300 bg-white text-xs font-bold cursor-pointer">
                  <input type="radio" name="assign_gst_type" id="assign-gst-inc" value="inclusive" {{ ($d['gst_type'] ?? 'exclusive') === 'inclusive' ? 'checked' : '' }} onchange="calculateAssignBilling()"> Inc. GST
                </label>
                <label class="flex-1 flex items-center justify-center gap-1.5 h-9.5 px-2 rounded-lg border border-slate-300 bg-white text-xs font-bold cursor-pointer">
                  <input type="radio" name="assign_gst_type" id="assign-gst-excl" value="exclusive" {{ ($d['gst_type'] ?? 'exclusive') !== 'inclusive' ? 'checked' : '' }} onchange="calculateAssignBilling()"> Excl. GST
                </label>
              </div>
            </div>
          </div>

          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:12px;">
            <div>
              <label class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1">GST Percentage</label>
              <select id="assign-gst-select" class="w-full h-9.5 px-3 text-xs font-bold rounded-lg border border-slate-300 bg-white" onchange="calculateAssignBilling()">
                <option value="0" data-id="">0% GST (Exempt)</option>
                @foreach($d['gst_percentages'] ?? [] as $g)
                  <option value="{{ (float)$g['gst_percentage'] }}" data-id="{{ $g['id'] }}" {{ (float)($d['gst_percentage'] ?? 0) == (float)$g['gst_percentage'] ? 'selected' : '' }}>
                    {{ (float)$g['gst_percentage'] }}% GST
                  </option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1">Advance Amount (₹)</label>
              <input type="number" id="assign-advance-input" min="0" step="1" value="{{ round((float)($d['advance_amount'] ?? 0)) }}" class="w-full h-9.5 px-3 text-xs font-mono font-bold rounded-lg border border-slate-300 bg-white" oninput="calculateAssignBilling()">
            </div>
            <div>
              <label class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1">Remarks</label>
              <input type="text" id="assign-remarks-input" value="{{ $d['remarks'] ?? '' }}" placeholder="Notes / Txn Ref..." class="w-full h-9.5 px-3 text-xs font-medium rounded-lg border border-slate-300 bg-white">
            </div>
          </div>
        </div>

        <!-- Add Extra Services (Searchable Multi-Add, matching Reserve / Check-In form) -->
        <div id="assign-extra-services-section" class="bg-emerald-50/40 border border-emerald-200/80 rounded-xl p-3.5 space-y-2.5">
          <div class="flex items-center justify-between gap-2">
            <label for="assign-extra-service-select" class="text-[11px] font-black text-emerald-800 uppercase tracking-wider flex items-center gap-1.5 m-0">
              <i class="fa-solid fa-bell-concierge text-emerald-600"></i> Add Extra Services
            </label>
            <span class="text-[10.5px] font-bold text-emerald-700 inline-flex items-center gap-1">
              <i class="fa-solid fa-magnifying-glass"></i> Searchable
            </span>
          </div>
          <select id="assign-extra-service-select" class="w-full h-10 px-3 text-xs font-semibold rounded-xl border border-slate-300 bg-white text-slate-900">
            <option value="">-- Search &amp; Add Extra Service --</option>
            @foreach($d['hotel_services'] ?? [] as $hs)
              <option value="{{ $hs['id'] }}"
                      data-name="{{ $hs['name'] }}"
                      data-code="{{ $hs['code'] ?? '' }}"
                      data-price="{{ (float)($hs['price'] ?? 0) }}">
                {{ $hs['name'] }}{{ !empty($hs['code']) ? ' [' . $hs['code'] . ']' : '' }} — ₹{{ number_format((float)($hs['price'] ?? 0), 2) }}
              </option>
            @endforeach
          </select>
          <div id="assign-extra-services-list" class="space-y-1.5 hidden"></div>
        </div>
        </div>

      <!-- RIGHT 50% COLUMN: Billing Breakdown & Actions -->
      <div class="bg-slate-50/70 border border-slate-200/80 rounded-xl p-4 space-y-4">
        <div class="pb-3 border-b border-slate-100 flex items-center justify-between">
          <h2 class="text-xs font-black text-indigo-900 uppercase tracking-wider m-0 flex items-center gap-2">
            <i class="fa-solid fa-receipt text-indigo-600"></i> Arrival Billing &amp; Tax Breakdown
          </h2>
          <span id="assign-calc-rate-label" class="text-indigo-700 font-mono font-extrabold text-xs">₹ 0 / night</span>
        </div>

        <div class="space-y-2 text-xs">
          <div class="flex justify-between items-center">
            <span class="text-slate-600">Room Rent Tariff (<span id="assign-calc-nights">{{ $d['nights'] ?? 1 }}</span>N):</span>
            <strong id="assign-calc-tariff" class="font-mono text-slate-900">₹ 0</strong>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-slate-600">Meal Plan (<span id="assign-calc-plan-name">None</span>):</span>
            <strong id="assign-calc-meal" class="font-mono text-orange-700">+ ₹ 0</strong>
          </div>
          <div class="flex justify-between items-center pt-1.5 border-t border-slate-200/60 font-semibold text-slate-700">
            <span>Subtotal (Room + Meal):</span>
            <strong id="assign-calc-subtotal" class="font-mono">₹ 0</strong>
          </div>
          <div id="assign-calc-disc-row" class="flex justify-between items-center text-emerald-700 hidden">
            <span>Less Room Discount:</span>
            <strong id="assign-calc-discount" class="font-mono">- ₹ 0</strong>
          </div>

          <div id="assign-calc-food-priv-row" class="flex justify-between items-center text-amber-700 font-bold hidden">
            <span><i class="fa-solid fa-crown text-amber-500 mr-1"></i> Privilege Food Discount:</span>
            <strong id="assign-calc-food-priv" class="font-mono">-</strong>
          </div>

          <div class="bg-indigo-50/50 border border-indigo-100 rounded-xl p-3 space-y-1.5">
            <div class="flex justify-between items-center text-indigo-950 font-bold text-xs">
              <span>CGST (<span id="assign-calc-cgst-pct">0</span>%):</span>
              <strong id="assign-calc-cgst" class="font-mono text-indigo-800">+ ₹ 0</strong>
            </div>
            <div class="flex justify-between items-center text-indigo-950 font-bold text-xs">
              <span>SGST (<span id="assign-calc-sgst-pct">0</span>%):</span>
              <strong id="assign-calc-sgst" class="font-mono text-indigo-800">+ ₹ 0</strong>
            </div>
            <div class="flex justify-between items-center text-[11px] text-slate-500 pt-1 border-t border-indigo-100">
              <span>Total GST (<span id="assign-calc-gst-pct">0</span>% <span id="assign-calc-gst-mode">Excl.</span>):</span>
              <strong id="assign-calc-gst" class="font-mono text-indigo-900">+ ₹ 0</strong>
            </div>
          </div>

          <div id="assign-calc-extra-services-row" class="flex justify-between items-center text-xs font-bold text-emerald-800 bg-emerald-50/70 border border-emerald-200 rounded-lg px-2.5 py-1.5 hidden">
            <span>Extra Services (<span id="assign-calc-extra-services-count">0</span> item(s)):</span>
            <strong id="assign-calc-extra-services-total" class="font-mono">+ ₹ 0</strong>
          </div>

          <div class="flex justify-between items-center pt-2 border-t border-indigo-200 text-sm font-black text-indigo-950">
            <span>Grand Total Net Payable:</span>
            <strong id="assign-calc-payable" class="font-mono text-indigo-700 text-base">₹ 0</strong>
          </div>
          <div class="flex justify-between items-center text-xs font-bold text-emerald-700">
            <span>Less Advance Paid:</span>
            <strong id="assign-calc-advance" class="font-mono">- ₹ 0</strong>
          </div>
          <div class="flex justify-between items-center pt-2 border-t border-slate-200 text-sm font-black text-rose-700">
            <span>Net Balance Due:</span>
            <strong id="assign-calc-balance" class="font-mono text-base">₹ 0</strong>
          </div>
        </div>

        <div class="bg-indigo-50/70 border border-indigo-200/80 rounded-xl p-3 text-[11px] text-indigo-950 flex items-start gap-2">
          <i class="fa-solid fa-circle-info text-indigo-600 mt-0.5 shrink-0"></i>
          <div>You can select only a <strong>Room Category</strong> and save pricing without choosing a room number, or allocate a vacant room and Check In immediately.</div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-slate-100">
          <a href="{{ route('frontoffice.arrivals') }}" class="h-10 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold inline-flex items-center">Cancel</a>
          <button type="button" id="btn-assign-room-only" onclick="submitRoomAssignmentPage('Confirmed')" class="h-10 px-4 rounded-xl border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-extrabold inline-flex items-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-save"></i> Save Category / Room Only
          </button>
          <button type="button" id="btn-assign-and-checkin" onclick="submitRoomAssignmentPage('Checked In')" class="h-10 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold inline-flex items-center gap-1.5 shadow-sm cursor-pointer {{ $autoCheckIn ? 'ring-2 ring-amber-400' : '' }}">
            <i class="fa-solid fa-door-open"></i> Assign Room &amp; Check In
          </button>
        </div>
      </div>
      </div>

    </div>
  </div>
</main>

<!-- Guest QR Document Upload / View Modal -->
<div id="assign-qr-modal" onclick="if (event.target === this) closeAssignQrModal()" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs items-center justify-center p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md overflow-hidden">
    <div class="px-5 py-3.5 bg-gradient-to-r from-indigo-700 to-indigo-900 text-white flex items-center justify-between">
      <div class="flex items-center gap-2 min-w-0">
        <i class="fa-solid fa-qrcode text-amber-300"></i>
        <h3 id="assign-qr-modal-title" class="text-sm font-black m-0 truncate">Guest KYC / Documents</h3>
      </div>
      <button type="button" onclick="closeAssignQrModal()" class="w-7 h-7 rounded-lg bg-white/15 hover:bg-white/25 text-white border-0 cursor-pointer flex items-center justify-center text-sm font-bold">&times;</button>
    </div>

    <div class="p-4 space-y-4 max-h-[80vh] overflow-y-auto">
      <div class="text-xs text-slate-600 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
        Guest: <strong id="assign-qr-guest-label" class="text-slate-900">-</strong>
      </div>

      <!-- Uploaded Documents List -->
      <div id="assign-qr-uploaded-section" class="hidden space-y-2.5">
        <div class="flex items-center justify-between">
          <span class="text-xs font-black text-emerald-700 uppercase tracking-wider flex items-center gap-1.5">
            <i class="fa-solid fa-circle-check"></i> Uploaded Documents (<span id="assign-qr-docs-count">0</span>)
          </span>
          <button type="button" onclick="showAssignQrUploadSection()" class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-[11px] font-bold cursor-pointer">
            <i class="fa-solid fa-qrcode mr-1"></i> Upload More via QR
          </button>
        </div>
        <div id="assign-qr-docs-list" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5"></div>
      </div>

      <!-- QR Code Upload Section -->
      <div id="assign-qr-upload-section" class="space-y-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-black text-indigo-800 uppercase tracking-wider">Scan QR from Mobile to Upload</span>
          <button type="button" id="assign-qr-back-to-docs-btn" onclick="showAssignQrDocsOnly()" class="hidden px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold border border-slate-200 cursor-pointer">
            View Uploaded
          </button>
        </div>

        <div id="assign-qr-loading" class="py-8 text-center text-xs font-bold text-slate-500">
          <i class="fa-solid fa-spinner fa-spin mr-1.5 text-indigo-600"></i> Generating QR Code...
        </div>

        <div id="assign-qr-body" class="hidden flex flex-col items-center gap-3">
          <div class="p-3 bg-white border-2 border-indigo-100 rounded-2xl shadow-xs">
            <img id="assign-qr-img" src="" alt="QR Code" class="w-48 h-48 object-contain">
          </div>
          <div id="assign-qr-status-pill" class="px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-bold flex items-center gap-1.5">
            <i class="fa-solid fa-clock"></i> Waiting for guest upload...
          </div>
          <div class="w-full flex items-center gap-1.5">
            <input type="text" id="assign-qr-link-input" readonly class="flex-1 h-8 px-2.5 text-[11px] font-mono bg-slate-50 border border-slate-200 rounded-lg text-slate-600">
            <button type="button" onclick="copyAssignQrLink()" class="h-8 px-3 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-bold border-0 cursor-pointer shrink-0">
              <i class="fa-regular fa-copy"></i> Copy
            </button>
          </div>
        </div>

        <div id="assign-qr-error" class="hidden p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold text-center"></div>
      </div>
    </div>

    <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex justify-end">
      <button type="button" onclick="closeAssignQrModal()" class="h-9 px-4 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-xs font-bold cursor-pointer">Close</button>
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
      box.classList.toggle('hidden', !chk.checked);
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
    const chk = document.getElementById('assign-has-privilege');
    if (chk && chk.checked) {
      const rType = document.getElementById('assign-priv-room-type')?.value || 'percentage';
      const rVal = parseFloat(document.getElementById('assign-priv-room-val')?.value || 0);
      if (rVal > 0) {
        document.getElementById('assign-disc-mode').value = rType === 'amount' ? 'amt' : 'pct';
        document.getElementById('assign-discount-input').value = rVal;
      }
    }
    calculateAssignBilling();
  }

  function escAssignHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[m]));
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
    tr.className = 'assign-guest-row hover:bg-slate-50/70';
    tr.dataset.bookingId = guestData.booking_id ? String(guestData.booking_id) : '';
    tr.dataset.guestId = guestData.guest_id ? String(guestData.guest_id) : '';

    const isPrimary = index === 0;
    const isSameRoom = !isPrimary && !!guestData.same_room;
    const hasPriv = !!guestData.has_privilege_card || !!guestData.privilege_card_no;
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
      <td class="assign-sl-cell text-center font-mono font-bold text-slate-700">${index + 1}</td>
      <td>
        <div class="space-y-1.5 min-w-[165px]">
          <select class="assign-g-title pms-input-field w-full px-1.5 rounded-lg border border-slate-300 bg-white font-semibold">${titleOpts}</select>
          <input type="text" class="assign-g-name pms-input-field w-full px-2.5 rounded-lg border border-slate-300 bg-white font-bold" placeholder="Guest Name" value="${escAssignHtml(guestData.guest_name || '')}">
        </div>
      </td>
      <td>
        <div class="space-y-1.5 min-w-[160px]">
          <input type="text" class="assign-g-mobile pms-input-field w-full px-2 rounded-lg border border-slate-300 bg-white font-mono" placeholder="+91 9876543210" value="${escAssignHtml(guestData.mobile || '')}">
          <input type="email" class="assign-g-email pms-input-field w-full px-2 rounded-lg border border-slate-300 bg-white" placeholder="guest@email.com" value="${escAssignHtml(guestData.email || '')}">
        </div>
      </td>
      <td>
        <div class="space-y-1.5 min-w-[190px]">
          <input type="text" class="assign-g-address pms-input-field w-full px-2 rounded-lg border border-slate-300 bg-white" placeholder="Address" value="${escAssignHtml(guestData.guest_address || '')}">
          <div class="grid grid-cols-2 gap-1.5">
            <select class="assign-g-nationality pms-input-field w-full px-2 rounded-lg border border-slate-300 bg-white font-semibold">${natOpts}</select>
            <input type="text" class="assign-g-city pms-input-field w-full px-2 rounded-lg border border-slate-300 bg-white" placeholder="City" value="${escAssignHtml(guestData.city || '')}">
          </div>
        </div>
      </td>
      <td>
        <div class="space-y-1">
          <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 cursor-pointer whitespace-nowrap">
            <input type="checkbox" class="assign-g-priv-chk accent-emerald-600" ${hasPriv ? 'checked' : ''} onchange="toggleAssignRowPrivilege(this)">
            <span>${hasPriv ? 'Has Priv.' : 'Make Privilege'}</span>
          </label>
          <div class="assign-g-priv-box ${hasPriv ? 'flex' : 'hidden'} items-center gap-1">
            <input type="text" class="assign-g-priv-no pms-input-field w-28 px-2 rounded-lg border border-emerald-300 bg-white font-mono text-[11px]" placeholder="PRV-..." value="${escAssignHtml(guestData.privilege_card_no || '')}">
            <button type="button" onclick="lookupAssignRowPrivilege(this)" class="h-8 px-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-bold border-0 cursor-pointer shrink-0">Go</button>
          </div>
          <div class="assign-g-priv-msg text-[10px] font-bold hidden"></div>
        </div>
      </td>
      <td>
        <div class="space-y-1">
          <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-indigo-700 cursor-pointer whitespace-nowrap">
            <input type="checkbox" class="assign-g-gst-chk accent-indigo-600" ${hasGst ? 'checked' : ''} onchange="toggleAssignRowGst(this)">
            <span>GST</span>
          </label>
          <div class="assign-g-gst-box ${hasGst ? 'space-y-1' : 'hidden'}">
            <input type="text" class="assign-g-gstin pms-input-field w-full px-2 rounded-lg border border-slate-300 bg-white font-mono uppercase text-[11px]" placeholder="GSTIN" value="${escAssignHtml(guestData.company_gst || '')}">
            <input type="text" class="assign-g-comp-name pms-input-field w-full px-2 rounded-lg border border-slate-300 bg-white text-[11px]" placeholder="Company Name" value="${escAssignHtml(guestData.company_name || '')}">
            <input type="text" class="assign-g-comp-addr pms-input-field w-full px-2 rounded-lg border border-slate-300 bg-white text-[11px]" placeholder="Company Address" value="${escAssignHtml(guestData.company_address || '')}">
          </div>
        </div>
      </td>
      <td>
        <div class="space-y-1.5 min-w-[205px]">
          <div class="grid grid-cols-2 gap-1.5">
            <select class="assign-g-cat pms-input-field w-full px-2 rounded-lg border border-slate-300 bg-white font-semibold" onchange="onAssignRowCatFloorChange(this)">${catOpts}</select>
            <select class="assign-g-floor pms-input-field w-full px-2 rounded-lg border border-slate-300 bg-white font-semibold" onchange="onAssignRowCatFloorChange(this)">${floorOpts}</select>
          </div>
          <select class="assign-g-room pms-input-field w-full px-2 rounded-lg border border-slate-300 bg-white font-bold" onchange="onAssignRowRoomChange(this)">${roomOpts}</select>
          <label class="assign-same-room-wrap ${isPrimary ? 'hidden' : 'inline-flex'} items-center gap-1 text-[10.5px] font-bold text-indigo-700 cursor-pointer">
            <input type="checkbox" class="assign-g-same-room accent-indigo-600" ${isSameRoom ? 'checked' : ''} onchange="toggleAssignRowSameRoom(this)">
            <span>Same Room</span>
          </label>
        </div>
      </td>
      <td>
        <input type="number" class="assign-rate-inp pms-input-field w-full px-2 rounded-lg border border-slate-300 bg-white font-mono font-bold text-emerald-700" min="0" step="1" placeholder="0" value="${guestData.room_rate ? Math.round(Number(guestData.room_rate)) : 0}" oninput="calculateAssignBilling()">
      </td>
      <td>
        <div class="flex items-stretch gap-1.5 min-w-[175px]">
          <div class="space-y-1.5 flex-1 min-w-0">
            <select class="assign-g-id-type pms-input-field w-full px-2 rounded-lg border border-slate-300 bg-white font-semibold">${idTypeOpts}</select>
            <input type="text" class="assign-g-id-num pms-input-field w-full px-2 rounded-lg border border-slate-300 bg-white font-mono" placeholder="Card #" value="${escAssignHtml(guestData.id_card_number || '')}">
          </div>
          <button type="button" onclick="openAssignQrModal(this)" class="assign-qr-btn shrink-0 w-[34px] rounded-lg border flex flex-col items-center justify-center gap-1 py-1.5 cursor-pointer transition-all" title="View / Upload Guest Documents via QR"></button>
        </div>
      </td>
      <td class="assign-action-cell text-center">
        ${isPrimary ? '<span class="text-slate-300 text-xs">-</span>' : '<button type="button" onclick="removeAssignGuestRow(this)" class="px-2 py-1 rounded bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-600 text-[10px] font-bold cursor-pointer" title="Remove Guest"><i class="fa-solid fa-trash"></i></button>'}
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
      box.classList.toggle('hidden', !chk.checked);
      box.classList.toggle('flex', chk.checked);
    }
  }

  function toggleAssignRowGst(chk) {
    const row = chk.closest('.assign-guest-row');
    if (!row) return;
    const box = row.querySelector('.assign-g-gst-box');
    if (box) {
      box.classList.toggle('hidden', !chk.checked);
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

        document.getElementById('assign-privilege-box')?.classList.remove('hidden');
        const badge = document.getElementById('assign-priv-card-badge');
        if (badge) badge.textContent = m.privilege_number || code;
        document.getElementById('assign-priv-room-type').value = m.room_discount_type || 'percentage';
        document.getElementById('assign-priv-room-val').value = m.room_discount_value || 0;
        document.getElementById('assign-priv-food-type').value = m.food_discount_type || 'percentage';
        document.getElementById('assign-priv-food-val').value = m.food_discount_value || 0;

        const rType = m.room_discount_type || 'percentage';
        const rVal = parseFloat(m.room_discount_value || 0);
        if (rVal > 0) {
          document.getElementById('assign-disc-mode').value = rType === 'amount' ? 'amt' : 'pct';
          document.getElementById('assign-discount-input').value = rVal;
        }
        if (msgEl) {
          msgEl.className = 'assign-g-priv-msg text-[10px] font-bold text-emerald-700 block';
          msgEl.textContent = `Applied: Room ${rVal}${rType === 'percentage' ? '%' : '₹'}`;
        }
        calculateAssignBilling();
        Swal.fire({ icon: 'success', title: 'Privilege Card Applied!', text: `Card ${m.privilege_number} verified & applied.`, timer: 1400, showConfirmButton: false });
      } else {
        if (msgEl) {
          msgEl.className = 'assign-g-priv-msg text-[10px] font-bold text-rose-600 block';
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
        sameWrap.classList.toggle('hidden', idx === 0);
        sameWrap.classList.toggle('inline-flex', idx > 0);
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
      warnBox?.classList.remove('hidden');
      return false;
    }
    warnBox?.classList.add('hidden');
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
        extraSrvRow.classList.remove('hidden');
        document.getElementById('assign-calc-extra-services-count').textContent = (window.assignExtraServices || []).length;
        document.getElementById('assign-calc-extra-services-total').textContent = `+ ₹ ${extraSrvTotal.toLocaleString('en-IN')}`;
      } else {
        extraSrvRow.classList.add('hidden');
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
        discRow.classList.remove('hidden');
        document.getElementById('assign-calc-discount').textContent = `- ₹ ${discount.toLocaleString('en-IN')}`;
      } else {
        discRow.classList.add('hidden');
      }
    }

    const foodPrivRow = document.getElementById('assign-calc-food-priv-row');
    const hasPriv = document.getElementById('assign-has-privilege')?.checked;
    const fVal = parseFloat(document.getElementById('assign-priv-food-val')?.value || 0);
    const fType = document.getElementById('assign-priv-food-type')?.value || 'percentage';
    if (foodPrivRow) {
      if (hasPriv && fVal > 0) {
        foodPrivRow.classList.remove('hidden');
        document.getElementById('assign-calc-food-priv').textContent = fType === 'percentage' ? `${fVal}% Off on Food` : `₹ ${Math.round(fVal)} Off on Food`;
      } else {
        foodPrivRow.classList.add('hidden');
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

  function onAssignGuestTypeChange() {
    const sel = document.getElementById('assign-reg-type-select');
    const opt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex] : null;
    const typeName = (opt?.dataset?.name || opt?.textContent || '').toLowerCase();

    const isRegular = typeName.includes('regular');
    const isCorporate = typeName.includes('corporate') || typeName.includes('company');
    const isPrivilege = typeName.includes('privilege');

    const regBox = document.getElementById('assign-regular-box');
    const corpBox = document.getElementById('assign-corporate-box');
    const gstSec = document.getElementById('assign-gst-section');
    const privChk = document.getElementById('assign-has-privilege');
    const privTitle = document.getElementById('assign-priv-title');
    const privBadge = document.getElementById('assign-priv-badge');
    const privCardLabel = document.getElementById('assign-priv-card-label');
    const privNoInp = document.getElementById('assign-priv-no');
    const privLookupBtn = document.getElementById('assign-priv-lookup-btn');

    if (regBox) regBox.classList.toggle('hidden', !isRegular);
    if (corpBox) corpBox.classList.toggle('hidden', !isCorporate);
    if (gstSec) gstSec.classList.remove('hidden');

    initAssignSearchableSelects();

    if (isCorporate) {
      onAssignCompanyChange(document.getElementById('assign-company-select'));
    } else {
      const notice = document.getElementById('assign-company-discount-notice');
      if (notice) notice.classList.add('hidden');
    }

    if (isPrivilege) {
      if (privTitle) privTitle.innerHTML = '<i class="fa-solid fa-crown text-amber-500 mr-1"></i> Has Privilege Card (Room &amp; Food Discount)';
      if (privBadge) privBadge.textContent = 'Privilege Member';
      if (privCardLabel) privCardLabel.innerHTML = 'Privilege Card Number <span class="text-rose-500">*</span>';
      if (privNoInp) privNoInp.placeholder = 'e.g. PRV-1001';
      if (privLookupBtn) {
        privLookupBtn.classList.remove('hidden');
        privLookupBtn.classList.add('inline-flex');
      }
      if (privChk) {
        privChk.checked = true;
        toggleAssignPrivilegeBox();
      }
    } else {
      if (privTitle) privTitle.innerHTML = '<i class="fa-solid fa-crown text-amber-500 mr-1"></i> Make Privilege';
      if (privBadge) privBadge.textContent = 'New Membership';
      if (privCardLabel) privCardLabel.innerHTML = 'Privilege Card Number <span class="text-slate-400 font-normal">(Auto if blank)</span>';
      if (privNoInp) privNoInp.placeholder = 'AUTO-GENERATED (E.G. PRV-1001) OR ENTER CUSTOM';
      if (privLookupBtn) {
        privLookupBtn.classList.add('hidden');
        privLookupBtn.classList.remove('inline-flex');
      }
    }
  }

  function onAssignRegularGuestChange(sel) {
    const opt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex] : null;
    const regBox = document.getElementById('assign-regular-box');
    const row1 = document.querySelector('#assign-guests-container .assign-guest-row');
    if (!opt || !opt.value || !row1) {
      if (regBox) regBox.querySelector('.regular-history-bar')?.classList.add('hidden');
      return;
    }
    if (opt.dataset.titleId && row1.querySelector('.assign-g-title')) row1.querySelector('.assign-g-title').value = opt.dataset.titleId;
    if (opt.dataset.name && row1.querySelector('.assign-g-name')) row1.querySelector('.assign-g-name').value = opt.dataset.name;
    if (opt.dataset.mobile !== undefined && row1.querySelector('.assign-g-mobile')) row1.querySelector('.assign-g-mobile').value = opt.dataset.mobile || '';
    if (opt.dataset.email !== undefined && row1.querySelector('.assign-g-email')) row1.querySelector('.assign-g-email').value = opt.dataset.email || '';
    if (opt.dataset.city !== undefined && row1.querySelector('.assign-g-city')) row1.querySelector('.assign-g-city').value = opt.dataset.city || '';
    if (opt.dataset.address !== undefined && row1.querySelector('.assign-g-address')) row1.querySelector('.assign-g-address').value = opt.dataset.address || '';
    if (opt.dataset.idType && row1.querySelector('.assign-g-id-type')) row1.querySelector('.assign-g-id-type').value = opt.dataset.idType;
    if (opt.dataset.idNum && row1.querySelector('.assign-g-id-num')) row1.querySelector('.assign-g-id-num').value = opt.dataset.idNum;

    if (opt.dataset.hasGst === '1') {
      const gstChk = row1.querySelector('.assign-g-gst-chk');
      if (gstChk) { gstChk.checked = true; toggleAssignRowGst(gstChk); }
      if (opt.dataset.compName && row1.querySelector('.assign-g-comp-name')) row1.querySelector('.assign-g-comp-name').value = opt.dataset.compName;
      if (opt.dataset.compGst && row1.querySelector('.assign-g-gstin')) row1.querySelector('.assign-g-gstin').value = opt.dataset.compGst;
      if (opt.dataset.compAddr && row1.querySelector('.assign-g-comp-addr')) row1.querySelector('.assign-g-comp-addr').value = opt.dataset.compAddr;
    }

    const privChk = row1.querySelector('.assign-g-priv-chk');
    const privNoInp = row1.querySelector('.assign-g-priv-no');
    if (opt.dataset.hasPriv === '1') {
      if (privChk) { privChk.checked = true; toggleAssignRowPrivilege(privChk); }
      if (opt.dataset.privNo && privNoInp) {
        privNoInp.value = opt.dataset.privNo;
        const goBtn = row1.querySelector('.assign-g-priv-box button');
        if (goBtn) lookupAssignRowPrivilege(goBtn);
      }
    }

    if (typeof loadRegularGuestHistoryForScope === 'function') {
      loadRegularGuestHistoryForScope(opt.value, opt.dataset.name || opt.textContent?.trim() || 'Regular Guest', regBox, true);
    }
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
      notice.classList.remove('hidden');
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
      gstFields.classList.remove('hidden');
    }
  }

  function onAssignCompanyChange(sel) {
    const newWrap = document.getElementById('assign-new-company-fields');
    const notice = document.getElementById('assign-company-discount-notice');
    const val = sel ? sel.value : '';

    if (val === 'new') {
      if (newWrap) newWrap.classList.remove('hidden');
      syncNewCompanyAssignDiscount();
      syncNewCompanyAssignFoodDiscount();
      return;
    }

    if (newWrap) newWrap.classList.add('hidden');
    const opt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex] : null;
    if (!opt || !opt.value) {
      if (notice) notice.classList.add('hidden');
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
      notice.classList.remove('hidden');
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
      gstFields.classList.remove('hidden');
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
      }).on('change', function() {
        onAssignCompanyChange(this);
      });
    }
    if ($('#assign-regular-guest-select').length && !$('#assign-regular-guest-select').hasClass('select2-hidden-accessible')) {
      $('#assign-regular-guest-select').select2({
        width: '100%',
        placeholder: 'Search Regular Guest by mobile or name...',
        allowClear: true,
        matcher: function(params, data) {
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
      }).on('change', function() {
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
      }).on('change', function() {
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
      box.classList.add('hidden');
      return;
    }
    box.classList.remove('hidden');
    const esc = (typeof escapeHtml === 'function')
      ? escapeHtml
      : (str => String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])));
    box.innerHTML = window.assignExtraServices.map((s, idx) => `
      <div class="flex items-center justify-between gap-2 bg-white border border-emerald-200 rounded-lg px-2.5 py-2 text-xs">
        <div class="min-w-0 flex-1 font-bold text-slate-800 truncate" title="${esc(s.service_name)}">${esc(s.service_name)}</div>
        <div class="flex items-center gap-1.5 shrink-0">
          <input type="number" min="1" value="${s.quantity}" onchange="updateAssignExtraServiceQty(${idx}, this.value)" class="w-12 h-7 px-1 text-center font-mono font-bold border border-slate-200 rounded text-xs" title="Qty">
          <input type="number" min="0" step="any" value="${s.price}" onchange="updateAssignExtraServicePrice(${idx}, this.value)" class="w-20 h-7 px-1.5 text-right font-mono font-bold border border-slate-200 rounded text-xs" title="Price">
          <span class="font-mono font-extrabold text-emerald-700 w-20 text-right shrink-0">₹${Number(s.total_amount || 0).toLocaleString('en-IN')}</span>
          <button type="button" onclick="removeAssignExtraService(${idx})" class="text-rose-500 hover:text-rose-700 font-black px-1.5 cursor-pointer bg-transparent border-none text-sm">&times;</button>
        </div>
      </div>
    `).join('');
  }

  let activeAssignQrRow = null;
  let assignQrPollTimer = null;
  let activeAssignQrToken = null;

  function updateAssignRowQrButton(tr) {
    if (!tr) return;
    const btn = tr.querySelector('.assign-qr-btn');
    if (!btn) return;
    const docs = Array.isArray(tr._guestDocuments) ? tr._guestDocuments : [];
    if (docs.length > 0) {
      btn.className = 'assign-qr-btn shrink-0 w-[34px] rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 flex flex-col items-center justify-center gap-1 py-1.5 cursor-pointer transition-all';
      btn.innerHTML = `<i class="fa-solid fa-file-circle-check text-xs"></i><span style="writing-mode: vertical-rl; transform: rotate(180deg);" class="text-[10px] font-black tracking-wide leading-none whitespace-nowrap">Docs (${docs.length})</span>`;
    } else {
      btn.className = 'assign-qr-btn shrink-0 w-[34px] rounded-lg border border-indigo-200 bg-indigo-50/70 hover:bg-indigo-100 text-indigo-700 flex flex-col items-center justify-center gap-1 py-1.5 cursor-pointer transition-all';
      btn.innerHTML = `<i class="fa-solid fa-qrcode text-xs"></i><span style="writing-mode: vertical-rl; transform: rotate(180deg);" class="text-[10px] font-black tracking-wide leading-none whitespace-nowrap">Scan QR</span>`;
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
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    }
  }

  function closeAssignQrModal() {
    const modal = document.getElementById('assign-qr-modal');
    if (modal) {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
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
    if (uploadedSec) uploadedSec.classList.remove('hidden');
    if (uploadSec) uploadSec.classList.add('hidden');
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
      uploadedSec?.classList.remove('hidden');
      backBtn?.classList.remove('hidden');
      renderAssignQrDocs();
    } else {
      uploadedSec?.classList.add('hidden');
      backBtn?.classList.add('hidden');
    }
    uploadSec?.classList.remove('hidden');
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
           class="group block border border-slate-200 hover:border-indigo-400 rounded-xl overflow-hidden bg-slate-50 transition-all no-underline">
          <div class="h-28 bg-slate-100 flex items-center justify-center overflow-hidden">
            ${isPdf
              ? '<div class="flex flex-col items-center text-rose-600"><i class="fa-solid fa-file-pdf text-3xl"></i><span class="text-[10px] font-bold mt-1">PDF Document</span></div>'
              : `<img src="${escAssignHtml(url)}" alt="${escAssignHtml(name)}" class="w-full h-full object-cover group-hover:scale-105 transition-transform">`
            }
          </div>
          <div class="px-2.5 py-1.5 bg-white border-t border-slate-200 flex items-center justify-between gap-1">
            <span class="text-[11px] font-bold text-slate-700 truncate">${escAssignHtml(name)}</span>
            <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-indigo-600 shrink-0"></i>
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

    loadingEl?.classList.remove('hidden');
    bodyEl?.classList.add('hidden');
    errEl?.classList.add('hidden');
    if (statusPill) {
      statusPill.className = 'px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-bold flex items-center gap-1.5';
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

      loadingEl?.classList.add('hidden');
      bodyEl?.classList.remove('hidden');

      assignQrPollTimer = setInterval(() => pollAssignQrStatus(data.token), 2500);
    } catch (e) {
      loadingEl?.classList.add('hidden');
      if (errEl) {
        errEl.textContent = e.message || 'Failed to generate QR code.';
        errEl.classList.remove('hidden');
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
          statusPill.className = 'px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold flex items-center gap-1.5';
          statusPill.innerHTML = `<i class="fa-solid fa-circle-check"></i> ${data.documents.length} document(s) received!`;
        }
        showAssignQrDocsOnly();
      } else if (data.status === 'expired') {
        clearInterval(assignQrPollTimer);
        assignQrPollTimer = null;
        const statusPill = document.getElementById('assign-qr-status-pill');
        if (statusPill) {
          statusPill.className = 'px-3 py-1 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-bold flex items-center gap-1.5';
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

  document.addEventListener('DOMContentLoaded', function() {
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
