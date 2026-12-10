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
        @endphp
        <!-- Group Guests & Rooms Quota Adjuster (Expandable: e.g., 10 -> 11 guests, increase rooms) -->
        <div class="bg-indigo-50/50 border border-indigo-200 rounded-xl p-3.5 space-y-2.5">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-[11px] font-black text-indigo-900 uppercase tracking-wider flex items-center gap-1.5">
              <i class="fa-solid fa-users-gear text-indigo-600"></i> Booking Guests &amp; Rooms Quota
            </span>
            <span class="text-[10px] font-bold text-indigo-700 bg-white border border-indigo-200 px-2 py-0.5 rounded-full">
              Checked In: {{ $qData['checked_in_rooms_count'] }}/{{ $qData['requested_rooms'] }} Rooms • {{ $qData['checked_in_guests_count'] }}/{{ $qData['requested_guests'] }} Guests
            </span>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div>
              <label for="assign-requested-guests" class="block text-[10px] font-black text-slate-600 uppercase tracking-wider mb-1">
                Total Guests (Can Increase Anytime)
              </label>
              <input type="number" id="assign-requested-guests" min="1" value="{{ max(1, (int)$qData['requested_guests']) }}"
                     class="w-full h-9 px-3 text-xs font-mono font-black rounded-lg border border-indigo-200 bg-white text-slate-900 focus:border-indigo-500 outline-none">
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

        <!-- Guest Type / Registration Type Selector (matching Check-In form) -->
        @php
          $curRegTypeId = (string)($d['registration_type_id'] ?? '');
          $curRegTypeName = strtolower((string)($d['registration_type_name'] ?? ''));
          $isCorporateInit = str_contains($curRegTypeName, 'corporate') || str_contains($curRegTypeName, 'company') || !empty($d['company_id']) || !empty($d['new_company_name']);
          $isRegularInit = str_contains($curRegTypeName, 'regular');
          $isPrivilegeInit = str_contains($curRegTypeName, 'privilege');
          $isNewCompInit = !empty($d['new_company_name']) && empty($d['company_id']);
          $gstCompNameInit = $d['company_name'] ?: ($d['new_company_name'] ?? '');
          $gstNumInit = $d['company_gst'] ?: ($d['new_company_gstin'] ?? '');
          $gstAddrInit = $d['company_address'] ?: ($d['new_company_address'] ?? '');
          $hasGstInit = !empty($d['has_gst']) || !empty($gstCompNameInit) || !empty($gstNumInit) || !empty($gstAddrInit);
        @endphp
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

        <!-- Primary Guest Details Card (Name, Phone, Email, City, Address) -->
        <div class="bg-white border border-indigo-200/80 rounded-xl p-3.5 space-y-3" style="box-sizing: border-box;">
          <div class="flex items-center justify-between gap-2 pb-1.5 border-b border-slate-100">
            <span class="text-xs font-black text-indigo-900 uppercase tracking-wider flex items-center gap-1.5">
              <i class="fa-solid fa-user text-indigo-600"></i> Primary Guest Details
            </span>
            <span class="text-[10px] font-bold text-slate-400">Editable</span>
          </div>
          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px;">
            <div style="min-width: 0;">
              <label for="assign-guest-title" class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Title</label>
              <select id="assign-guest-title" style="width: 100%; box-sizing: border-box;" class="w-full h-9 px-2.5 text-xs font-semibold rounded-lg border border-slate-300 bg-white text-slate-900 focus:border-indigo-500 outline-none">
                <option value="">-- Title --</option>
                @foreach($d['titles'] ?? [] as $ttl)
                  <option value="{{ $ttl['id'] }}" {{ (string)($d['title_id'] ?? '') === (string)$ttl['id'] ? 'selected' : '' }}>{{ $ttl['name'] }}</option>
                @endforeach
              </select>
            </div>
            <div style="min-width: 0;">
              <label for="assign-guest-name" class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Guest Full Name *</label>
              <input type="text" id="assign-guest-name" value="{{ $d['guest_name'] ?? '' }}" placeholder="Guest Full Name" style="width: 100%; box-sizing: border-box;" class="w-full h-9 px-3 text-xs font-bold rounded-lg border border-slate-300 bg-white text-slate-900 focus:border-indigo-500 outline-none">
            </div>
            <div style="min-width: 0;">
              <label for="assign-guest-mobile" class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Phone / Mobile</label>
              <input type="text" id="assign-guest-mobile" value="{{ $d['mobile'] ?? '' }}" placeholder="10-digit mobile number" style="width: 100%; box-sizing: border-box;" class="w-full h-9 px-3 text-xs font-mono font-bold rounded-lg border border-slate-300 bg-white text-slate-900 focus:border-indigo-500 outline-none">
            </div>
          </div>
          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px;">
            <div style="min-width: 0;">
              <label for="assign-guest-email" class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Email ID</label>
              <input type="email" id="assign-guest-email" value="{{ $d['email'] ?? '' }}" placeholder="guest@email.com" style="width: 100%; box-sizing: border-box;" class="w-full h-9 px-3 text-xs font-medium rounded-lg border border-slate-300 bg-white text-slate-900 focus:border-indigo-500 outline-none">
            </div>
            <div style="min-width: 0;">
              <label for="assign-guest-city" class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">City</label>
              <input type="text" id="assign-guest-city" value="{{ $d['city'] ?? '' }}" placeholder="e.g. Kolkata" style="width: 100%; box-sizing: border-box;" class="w-full h-9 px-3 text-xs font-medium rounded-lg border border-slate-300 bg-white text-slate-900 focus:border-indigo-500 outline-none">
            </div>
            <div style="min-width: 0;">
              <label for="assign-guest-address" class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Full Address</label>
              <input type="text" id="assign-guest-address" value="{{ $d['guest_address'] ?? '' }}" placeholder="House No, Street, Landmark" style="width: 100%; box-sizing: border-box;" class="w-full h-9 px-3 text-xs font-medium rounded-lg border border-slate-300 bg-white text-slate-900 focus:border-indigo-500 outline-none">
            </div>
          </div>
        </div>

        <!-- Row 1: Room Category & Vacant Room -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
          <div>
            <label for="assign-category-select" class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1.5">
              Room Category
            </label>
            <select id="assign-category-select" class="w-full h-10 px-3 text-xs font-bold rounded-xl border border-slate-300 bg-white text-slate-900 focus:border-indigo-500 outline-none cursor-pointer" onchange="onAssignCategorySelectChange()">
              <option value="">-- All Categories --</option>
              @foreach($d['categories'] ?? [] as $cat)
                <option value="{{ $cat['id'] }}" {{ (string)($d['current_category_id'] ?? '') === (string)$cat['id'] ? 'selected' : '' }}>{{ $cat['name'] }}</option>
              @endforeach
            </select>
          </div>

          <div>
            <label for="assign-room-select" class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1.5">
              Choose Vacant Room
            </label>
            <select id="assign-room-select" class="w-full h-10 px-3 text-xs font-bold rounded-xl border border-slate-300 bg-white text-slate-900 focus:border-indigo-500 outline-none cursor-pointer" onchange="onAssignRoomSelectChange()">
              <option value="">-- Choose Vacant Room --</option>
            </select>
          </div>
        </div>

        <!-- Row 2: Per-Night Room Rent & Meal Plan -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
          <div>
            <label for="assign-room-rate-input" class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1.5 flex items-center justify-between">
              <span>Per-Night Room Rent (₹)</span>
              <span class="text-[9.5px] text-emerald-700 font-bold bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200">Editable</span>
            </label>
            <div style="position:relative;">
              <span style="position:absolute; left:12px; top:50%; transform:translateY(-50%); font-size:12px; font-weight:700; color:#64748b; pointer-events:none;">₹</span>
              <input type="number" id="assign-room-rate-input" step="1" min="0" value="{{ round((float)($d['current_room_rate'] ?? 0)) }}" style="padding-left:28px;" class="w-full h-10 pr-3 text-xs font-mono font-black rounded-xl border border-slate-300 bg-white text-slate-900 focus:border-emerald-500 outline-none" oninput="onAssignRateOrPlanChange()">
            </div>
          </div>

          <div>
            <label for="assign-plan-select" class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-1.5 flex items-center justify-between">
              <span>Meal Plan</span>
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

        <!-- Multiple Additional Guests & Extra Rooms Entry (Enter multiple guests together, even 11+ guests / extra rooms) -->
        <div class="bg-white border border-indigo-200/90 rounded-xl p-3.5 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
            <div>
              <h3 class="text-xs font-black text-indigo-900 uppercase tracking-wider m-0 flex items-center gap-1.5">
                <i class="fa-solid fa-users-line text-indigo-600"></i> Additional Guests / Extra Rooms
              </h3>
              <p class="text-[10.5px] text-slate-500 m-0 mt-0.5">Add multiple guests together (same room or allot extra vacant rooms)</p>
            </div>
            <button type="button" onclick="addAssignExtraGuestRow()"
                    class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-extrabold cursor-pointer shadow-2xs transition-colors">
              <i class="fa-solid fa-user-plus text-[10px]"></i> Add Another Guest
            </button>
          </div>
          <div id="assign-extra-guests-list" class="space-y-2.5"></div>
          <div id="assign-extra-guests-empty" class="text-[11px] text-slate-400 font-medium text-center py-2">
            Only primary guest selected right now. Click <strong>"Add Another Guest"</strong> to add more guests or extra rooms at once.
          </div>
        </div>

        <!-- Privilege Card Section (matches Check-In form: Make Privilege vs Has Privilege Card) -->
        <div class="bg-emerald-50/60 border border-emerald-200 rounded-xl p-3.5 space-y-3">
          <div class="flex items-center justify-between gap-2">
            <label class="inline-flex items-center gap-2 text-xs font-extrabold text-emerald-900 cursor-pointer">
              <input type="checkbox" id="assign-has-privilege" class="w-4 h-4 accent-emerald-600 cursor-pointer" {{ ($hasPriv || $isPrivilegeInit) ? 'checked' : '' }} onchange="toggleAssignPrivilegeBox()">
              <span id="assign-priv-title"><i class="fa-solid fa-crown text-amber-500 mr-1"></i> {{ ($hasPriv || $isPrivilegeInit) ? 'Has Privilege Card (Room & Food Discount)' : 'Make Privilege' }}</span>
            </label>
            <span id="assign-priv-badge" class="text-[10px] font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded uppercase">{{ ($hasPriv || $isPrivilegeInit) ? 'Privilege Member' : 'New Membership' }}</span>
          </div>

          <div id="assign-privilege-box" class="{{ ($hasPriv || $isPrivilegeInit) ? '' : 'hidden' }} space-y-2.5 pt-2 border-t border-emerald-200/70">
            <div>
              <label id="assign-priv-card-label" class="block text-[10px] font-bold text-emerald-800 uppercase mb-1">
                {!! ($hasPriv || $isPrivilegeInit) ? 'Privilege Card Number <span class="text-rose-500">*</span>' : 'Privilege Card Number <span class="text-slate-400 font-normal">(Auto if blank)</span>' !!}
              </label>
              <div class="flex items-center gap-2">
                <input type="text" id="assign-priv-no" value="{{ $d['privilege_card_no'] ?? '' }}" placeholder="{{ ($hasPriv || $isPrivilegeInit) ? 'e.g. PRV-1001' : 'AUTO-GENERATED (E.G. PRV-1001) OR ENTER CUSTOM' }}" class="flex-1 h-9 px-3 text-xs font-mono font-bold rounded-lg border border-emerald-300 bg-white focus:outline-none focus:border-emerald-600">
                <button type="button" id="assign-priv-lookup-btn" onclick="lookupAssignPrivilege()" class="{{ ($hasPriv || $isPrivilegeInit) ? 'inline-flex' : 'hidden' }} items-center h-9 px-3.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer shrink-0">
                  <i class="fa-solid fa-magnifying-glass mr-1"></i> Lookup
                </button>
              </div>
            </div>

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:10px;">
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
        </div>

        <!-- Guest Identity / ID Proof Section -->
        @php
          $hasGuestId = !empty($d['id_card_number']);
        @endphp
        <div class="bg-indigo-50/50 border border-indigo-200 rounded-xl p-3.5 space-y-2.5">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-extrabold text-indigo-950 inline-flex items-center gap-1.5">
              <i class="fa-solid fa-id-card text-indigo-600"></i> Guest Identity / ID Proof
            </span>
            @if($hasGuestId)
              <span class="text-[10px] font-extrabold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                <i class="fa-solid fa-circle-check mr-1"></i> ID On File{{ !empty($d['id_card_type_name']) ? ': ' . $d['id_card_type_name'] : '' }}
              </span>
            @else
              <span class="text-[10px] font-extrabold text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">
                <i class="fa-solid fa-triangle-exclamation mr-1"></i> Not Provided (Add Below)
              </span>
            @endif
          </div>

          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:10px;">
            <div>
              <label for="assign-id-card-type" class="block text-[10px] font-bold text-indigo-900 uppercase mb-1">ID Card Type</label>
              <select id="assign-id-card-type" class="w-full h-9 px-2.5 text-xs font-bold rounded-lg border border-indigo-200 bg-white text-slate-900 focus:border-indigo-500 outline-none cursor-pointer">
                <option value="">-- Select ID Type --</option>
                @foreach(($d['id_card_types'] ?? []) as $idType)
                  <option value="{{ $idType['id'] }}" {{ (string)($d['id_card_type_id'] ?? '') === (string)$idType['id'] ? 'selected' : '' }}>{{ $idType['name'] }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label for="assign-id-card-number" class="block text-[10px] font-bold text-indigo-900 uppercase mb-1">ID Card Number</label>
              <input type="text" id="assign-id-card-number" value="{{ $d['id_card_number'] ?? '' }}" placeholder="Enter ID Number (e.g. Aadhaar / Passport)..." class="w-full h-9 px-3 text-xs font-mono font-bold rounded-lg border border-indigo-200 bg-white text-slate-900 focus:border-indigo-500 outline-none">
            </div>
          </div>
        </div>

        <!-- GST / Business Details & Tax Mode (always visible & auto-filled when data exists) -->
        <div id="assign-gst-section" class="bg-white border border-slate-200 rounded-xl p-3.5 space-y-2.5">
          <div class="flex items-center justify-between gap-2">
            <label class="inline-flex items-center gap-2 text-xs font-extrabold text-slate-800 cursor-pointer">
              <input type="checkbox" id="assign-has-gst" class="w-4 h-4 accent-indigo-600 cursor-pointer" {{ $hasGstInit ? 'checked' : '' }} onchange="document.getElementById('assign-gst-fields').classList.toggle('hidden', !this.checked)">
              <span>Has GST / Business Details</span>
            </label>
            <span class="px-2 py-0.5 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-700 text-[9.5px] font-extrabold uppercase">GST INVOICE</span>
          </div>
          <div id="assign-gst-fields" class="{{ $hasGstInit ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2 border-t border-slate-100">
            <div>
              <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Company / Entity Name <span class="text-rose-500">*</span></label>
              <input type="text" id="assign-gst-company-name" value="{{ $gstCompNameInit }}" placeholder="e.g. ABC Enterprises" class="w-full h-9 px-3 text-xs rounded-lg border border-slate-300 bg-white">
            </div>
            <div>
              <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Company GSTIN <span class="text-rose-500">*</span></label>
              <input type="text" id="assign-gst-number" value="{{ $gstNumInit }}" placeholder="E.G. 19ABCDE1234F1Z5" class="w-full h-9 px-3 text-xs font-mono uppercase rounded-lg border border-slate-300 bg-white">
            </div>
            <div class="sm:col-span-2">
              <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Company / Billing Address</label>
              <input type="text" id="assign-gst-address" value="{{ $gstAddrInit }}" placeholder="Full registered company address" class="w-full h-9 px-3 text-xs rounded-lg border border-slate-300 bg-white">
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

      <!-- RIGHT COLUMN: Billing Breakdown & Actions -->
      <div class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-xs space-y-4">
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
</main>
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

  function renderAssignRoomOptions(categoryId = '') {
    const roomSelect = document.getElementById('assign-room-select');
    const countBadge = document.getElementById('assign-room-count-badge');
    if (!roomSelect || !currentAssignData) return;

    roomSelect.innerHTML = '<option value="">-- Choose Vacant Room --</option>';
    const prevSelectedVal = roomSelect.dataset.pendingVal || (currentAssignData.current_room_id ? String(currentAssignData.current_room_id) : '');
    let rooms = (currentAssignData.available_rooms || []).slice();
    if (categoryId) {
      rooms = rooms.filter(r => String(r.category_id) === String(categoryId));
    }

    if (currentAssignData.current_room_id && (!categoryId || String(currentAssignData.current_category_id) === String(categoryId))) {
      const exists = rooms.some(r => String(r.id) === String(currentAssignData.current_room_id));
      if (!exists && currentAssignData.current_room_number) {
        const curOpt = document.createElement('option');
        curOpt.value = currentAssignData.current_room_id;
        curOpt.dataset.rate = currentAssignData.current_room_rate;
        curOpt.dataset.categoryId = currentAssignData.current_category_id;
        curOpt.textContent = `Room #${currentAssignData.current_room_number} (Assigned) • ₹ ${Math.round(Number(currentAssignData.current_room_rate || 0)).toLocaleString('en-IN')}/night`;
        roomSelect.appendChild(curOpt);
      }
    }

    if (rooms.length > 0) {
      rooms.forEach(r => {
        const opt = document.createElement('option');
        opt.value = r.id;
        opt.dataset.rate = r.rate;
        opt.dataset.categoryId = r.category_id;
        opt.textContent = `Room #${r.room_number} • Floor ${r.floor} • ${r.category} (₹ ${Math.round(Number(r.rate)).toLocaleString('en-IN')}/night)`;
        roomSelect.appendChild(opt);
      });
      if (countBadge) countBadge.textContent = `${rooms.length} Rooms Available`;
    } else {
      roomSelect.innerHTML = '<option value="">No vacant rooms available</option>';
      if (countBadge) countBadge.textContent = '0 Available';
    }

    if (prevSelectedVal && Array.from(roomSelect.options).some(o => String(o.value) === prevSelectedVal)) {
      roomSelect.value = prevSelectedVal;
    }
    delete roomSelect.dataset.pendingVal;
  }

  function onAssignCategorySelectChange() {
    const catId = document.getElementById('assign-category-select')?.value || '';
    renderAssignRoomOptions(catId);
    const roomSelect = document.getElementById('assign-room-select');
    if (roomSelect && roomSelect.value) {
      onAssignRoomSelectChange();
    } else {
      const rateInput = document.getElementById('assign-room-rate-input');
      if (rateInput && !(Number(currentAssignData.current_room_rate) > 0)) {
        const firstRoom = (currentAssignData.available_rooms || []).find(r => !catId || String(r.category_id) === String(catId));
        if (firstRoom) rateInput.value = Math.round(firstRoom.rate);
      }
      calculateAssignBilling();
    }
  }

  function onAssignRoomSelectChange() {
    const roomSelect = document.getElementById('assign-room-select');
    const opt = roomSelect?.options[roomSelect.selectedIndex];
    if (opt && opt.value) {
      const rateInput = document.getElementById('assign-room-rate-input');
      if (rateInput && opt.dataset.rate && rateInput.dataset.pickedFromHistory !== '1' && !(Number(currentAssignData.current_room_rate) > 0) && !(Number(rateInput.value) > 0)) {
        rateInput.value = Math.round(opt.dataset.rate);
      }
      if (opt.dataset.categoryId) {
        const catSelect = document.getElementById('assign-category-select');
        if (catSelect && !catSelect.value) catSelect.value = opt.dataset.categoryId;
      }
    }
    refreshAllAssignRoomDropdowns('primary');
    syncAssignExtraGuestsCounters();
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

  let assignExtraGuestSeq = 0;

  function getAllottedNewRoomIds(excludeSource = null) {
    const used = new Set();
    if (excludeSource !== 'primary') {
      const pVal = document.getElementById('assign-room-select')?.value;
      if (pVal) used.add(String(pVal));
    }
    document.querySelectorAll('#assign-extra-guests-list .assign-extra-guest-row').forEach(row => {
      if (excludeSource && row === excludeSource) return;
      const mode = row.querySelector('.eg-mode-radio:checked')?.value || 'same_room';
      const val = row.querySelector('.eg-room-select')?.value;
      if (mode === 'new_room' && val) {
        used.add(String(val));
      }
    });
    return used;
  }

  function buildExtraRoomOptionsHtml(takenSet, selectedVal = '') {
    // Show all vacant/group-available rooms so multiple guests can also share any selected room
    const rooms = currentAssignData?.available_rooms || [];
    if (rooms.length === 0) {
      return '<option value="">No vacant rooms available</option>';
    }
    return '<option value="">-- Choose Extra Vacant Room --</option>' + rooms.map(r => {
      const sel = String(r.id) === String(selectedVal) ? ' selected' : '';
      return `<option value="${r.id}" data-rate="${Math.round(Number(r.rate || 0))}"${sel}>Room #${r.room_number} • Floor ${r.floor} • ${r.category} (₹${Math.round(Number(r.rate || 0))})</option>`;
    }).join('');
  }

  function refreshAllAssignRoomDropdowns(changedSource = null) {
    document.querySelectorAll('#assign-extra-guests-list .assign-extra-guest-row').forEach(row => {
      const sel = row.querySelector('.eg-room-select');
      if (!sel) return;
      const prevVal = sel.value ? String(sel.value) : '';
      sel.innerHTML = buildExtraRoomOptionsHtml(new Set(), prevVal);
      sel.value = prevVal;
    });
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

  function addAssignExtraGuestRow() {
    assignExtraGuestSeq++;
    const idx = assignExtraGuestSeq;
    const list = document.getElementById('assign-extra-guests-list');
    const emptyEl = document.getElementById('assign-extra-guests-empty');
    if (!list) return;
    if (emptyEl) emptyEl.classList.add('hidden');

    const rooms = currentAssignData?.available_rooms || [];
    const idTypes = currentAssignData?.id_card_types || [];
    const primaryRate = Math.round(parseFloat(document.getElementById('assign-room-rate-input')?.value || 0));

    const takenNow = getAllottedNewRoomIds(null);
    const roomOptsHtml = buildExtraRoomOptionsHtml(takenNow, '');

    const idTypeOptsHtml = '<option value="">-- Select ID Type --</option>' + idTypes.map(it =>
      `<option value="${it.id}">${it.name}</option>`
    ).join('');

    const card = document.createElement('div');
    card.className = 'assign-extra-guest-row bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-2.5';
    card.dataset.rowIdx = idx;
    card.innerHTML = `
      <div class="flex items-center justify-between gap-2 pb-1.5 border-b border-slate-200/80">
        <span class="assign-eg-title text-[11px] font-black text-indigo-700 uppercase tracking-wider">Additional Guest</span>
        <button type="button" onclick="removeAssignExtraGuestRow(this)" class="text-[11px] font-bold text-rose-600 hover:text-rose-800 bg-transparent border-0 cursor-pointer">
          <i class="fa-solid fa-trash mr-1"></i> Remove
        </button>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
        <div>
          <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Guest Full Name *</label>
          <input type="text" class="eg-name w-full h-8.5 px-2.5 text-xs font-bold rounded-lg border border-slate-300 bg-white" placeholder="Guest Name">
        </div>
        <div>
          <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">Mobile Number</label>
          <input type="text" class="eg-mobile w-full h-8.5 px-2.5 text-xs font-mono rounded-lg border border-slate-300 bg-white" placeholder="Mobile (optional)">
        </div>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
        <div>
          <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">ID Card Type</label>
          <select class="eg-id-type w-full h-8.5 px-2 text-xs font-semibold rounded-lg border border-slate-300 bg-white">${idTypeOptsHtml}</select>
        </div>
        <div>
          <label class="block text-[10px] font-bold text-slate-600 uppercase mb-1">ID Card Number</label>
          <input type="text" class="eg-id-number w-full h-8.5 px-2.5 text-xs font-mono rounded-lg border border-slate-300 bg-white" placeholder="ID Number">
        </div>
      </div>
      <div class="bg-white border border-slate-200 rounded-lg p-2.5 space-y-2">
        <div class="flex flex-wrap items-center gap-3">
          <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-slate-700 cursor-pointer">
            <input type="radio" name="eg_room_mode_${idx}" value="same_room" checked onchange="onExtraGuestRoomModeChange(this)" class="eg-mode-radio accent-indigo-600">
            <span>Share Primary Room (₹0 extra)</span>
          </label>
          <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-800 cursor-pointer">
            <input type="radio" name="eg_room_mode_${idx}" value="new_room" onchange="onExtraGuestRoomModeChange(this)" class="eg-mode-radio accent-emerald-600">
            <span>Allot Extra Vacant Room (+Room)</span>
          </label>
        </div>
        <div class="eg-extra-room-fields hidden grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1.5 border-t border-slate-100">
          <div class="sm:col-span-2">
            <label class="block text-[9.5px] font-bold text-slate-500 uppercase mb-1">Choose Extra Room</label>
            <select class="eg-room-select w-full h-8.5 px-2 text-xs font-bold rounded-lg border border-emerald-300 bg-white" onchange="onExtraGuestRoomSelectChange(this)">${roomOptsHtml}</select>
          </div>
          <div>
            <label class="block text-[9.5px] font-bold text-emerald-700 uppercase mb-1">Room Rent / Night (₹)</label>
            <input type="number" min="0" step="1" value="${primaryRate}" oninput="calculateAssignBilling()" class="eg-room-rate w-full h-8.5 px-2.5 text-xs font-mono font-bold rounded-lg border border-emerald-300 bg-white">
          </div>
        </div>
      </div>
    `;
    list.appendChild(card);
    syncAssignExtraGuestsCounters();
    renumberAssignExtraGuestRows();
  }

  function removeAssignExtraGuestRow(btn) {
    btn.closest('.assign-extra-guest-row')?.remove();
    const list = document.getElementById('assign-extra-guests-list');
    const emptyEl = document.getElementById('assign-extra-guests-empty');
    if (list && emptyEl && list.querySelectorAll('.assign-extra-guest-row').length === 0) {
      emptyEl.classList.remove('hidden');
    }
    renumberAssignExtraGuestRows();
    refreshAllAssignRoomDropdowns(null);
    syncAssignExtraGuestsCounters();
    calculateAssignBilling();
  }

  function renumberAssignExtraGuestRows() {
    document.querySelectorAll('#assign-extra-guests-list .assign-extra-guest-row').forEach((row, i) => {
      const lbl = row.querySelector('.assign-eg-title');
      if (lbl) lbl.textContent = `Guest #${i + 2}`;
    });
  }

  function onExtraGuestRoomModeChange(radio) {
    const row = radio.closest('.assign-extra-guest-row');
    if (!row) return;
    const extraFields = row.querySelector('.eg-extra-room-fields');
    if (extraFields) {
      extraFields.classList.toggle('hidden', radio.value !== 'new_room');
    }
    if (radio.value !== 'new_room') {
      const sel = row.querySelector('.eg-room-select');
      if (sel) sel.value = '';
    }
    refreshAllAssignRoomDropdowns(row);
    syncAssignExtraGuestsCounters();
    calculateAssignBilling();
  }

  function onExtraGuestRoomSelectChange(sel) {
    const row = sel.closest('.assign-extra-guest-row');
    if (!row) return;
    const opt = sel.options[sel.selectedIndex];
    const rateInp = row.querySelector('.eg-room-rate');
    if (opt && opt.dataset.rate && rateInp && (!rateInp.value || Number(rateInp.value) <= 0)) {
      rateInp.value = opt.dataset.rate;
    }
    refreshAllAssignRoomDropdowns(row);
    syncAssignExtraGuestsCounters();
    calculateAssignBilling();
  }

  function syncAssignExtraGuestsCounters() {
    const extraRows = document.querySelectorAll('#assign-extra-guests-list .assign-extra-guest-row');
    const reqGInp = document.getElementById('assign-requested-guests');
    const reqRInp = document.getElementById('assign-requested-rooms');
    const existingGuests = Number(currentAssignData?.quota?.checked_in_guests_count || 0);
    const totalNeededGuests = Math.max(1 + extraRows.length, existingGuests + extraRows.length);
    if (reqGInp && parseInt(reqGInp.value || '1', 10) < totalNeededGuests) {
      reqGInp.value = totalNeededGuests;
    }

    const primaryRoomId = document.getElementById('assign-room-select')?.value || '';
    const extraNewRooms = new Set();
    if (primaryRoomId) extraNewRooms.add(String(primaryRoomId));
    extraRows.forEach(row => {
      const mode = row.querySelector('.eg-mode-radio:checked')?.value || 'same_room';
      const rId = row.querySelector('.eg-room-select')?.value || '';
      if (mode === 'new_room' && rId) extraNewRooms.add(String(rId));
    });
    if (reqRInp && parseInt(reqRInp.value || '1', 10) < extraNewRooms.size) {
      reqRInp.value = extraNewRooms.size;
    }
    validateAssignRoomsQuota();
  }

  function calculateAssignBilling() {
    const primaryRoomRate = Math.round(parseFloat(document.getElementById('assign-room-rate-input')?.value) || 0);
    const primaryRoomId = document.getElementById('assign-room-select')?.value || '';
    const nights = currentAssignData.nights || 1;

    // Include any unique extra rooms added in the multi-guest list
    const uniqueRoomRates = new Map();
    if (primaryRoomId || primaryRoomRate > 0) {
      uniqueRoomRates.set(primaryRoomId ? String(primaryRoomId) : 'primary', primaryRoomRate);
    }
    document.querySelectorAll('#assign-extra-guests-list .assign-extra-guest-row').forEach((row, rIdx) => {
      const mode = row.querySelector('.eg-mode-radio:checked')?.value || 'same_room';
      if (mode === 'new_room') {
        const rId = row.querySelector('.eg-room-select')?.value || ('extra_' + rIdx);
        const rRate = Math.round(parseFloat(row.querySelector('.eg-room-rate')?.value) || 0);
        if (!uniqueRoomRates.has(String(rId))) {
          uniqueRoomRates.set(String(rId), rRate);
        }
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
    if (!opt || !opt.value) {
      if (regBox) regBox.querySelector('.regular-history-bar')?.classList.add('hidden');
      return;
    }
    if (opt.dataset.titleId) document.getElementById('assign-guest-title').value = opt.dataset.titleId;
    if (opt.dataset.name) document.getElementById('assign-guest-name').value = opt.dataset.name;
    if (opt.dataset.mobile !== undefined) document.getElementById('assign-guest-mobile').value = opt.dataset.mobile || '';
    if (opt.dataset.email !== undefined) document.getElementById('assign-guest-email').value = opt.dataset.email || '';
    if (opt.dataset.city !== undefined) document.getElementById('assign-guest-city').value = opt.dataset.city || '';
    if (opt.dataset.address !== undefined) document.getElementById('assign-guest-address').value = opt.dataset.address || '';
    if (opt.dataset.hasGst === '1') {
      const gstChk = document.getElementById('assign-has-gst');
      if (gstChk) { gstChk.checked = true; document.getElementById('assign-gst-fields')?.classList.remove('hidden'); }
      if (opt.dataset.compName) document.getElementById('assign-gst-company-name').value = opt.dataset.compName;
      if (opt.dataset.compGst) document.getElementById('assign-gst-number').value = opt.dataset.compGst;
      if (opt.dataset.compAddr) document.getElementById('assign-gst-address').value = opt.dataset.compAddr;
    }
    if (opt.dataset.idType) document.getElementById('assign-id-card-type').value = opt.dataset.idType;
    if (opt.dataset.idNum) document.getElementById('assign-id-card-number').value = opt.dataset.idNum;

    const privChk = document.getElementById('assign-has-privilege');
    const privTitle = document.getElementById('assign-priv-title');
    const privBadge = document.getElementById('assign-priv-badge');
    const privCardLabel = document.getElementById('assign-priv-card-label');
    const privNoInp = document.getElementById('assign-priv-no');
    const privLookupBtn = document.getElementById('assign-priv-lookup-btn');

    if (opt.dataset.hasPriv === '1') {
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
      if (opt.dataset.privNo) {
        if (privNoInp) privNoInp.value = opt.dataset.privNo;
        lookupAssignPrivilege();
      }
    } else {
      if (privTitle) privTitle.innerHTML = '<i class="fa-solid fa-crown text-amber-500 mr-1"></i> Make Privilege';
      if (privBadge) privBadge.textContent = 'New Membership';
      if (privCardLabel) privCardLabel.innerHTML = 'Privilege Card Number <span class="text-slate-400 font-normal">(Auto if blank)</span>';
      if (privNoInp) {
        privNoInp.value = '';
        privNoInp.placeholder = 'AUTO-GENERATED (E.G. PRV-1001) OR ENTER CUSTOM';
      }
      if (privLookupBtn) {
        privLookupBtn.classList.add('hidden');
        privLookupBtn.classList.remove('inline-flex');
      }
      if (privChk) {
        privChk.checked = false;
        toggleAssignPrivilegeBox();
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
    const roomId = document.getElementById('assign-room-select')?.value || null;
    const categoryId = document.getElementById('assign-category-select')?.value || null;
    const roomRate = Math.round(parseFloat(document.getElementById('assign-room-rate-input')?.value) || 0);
    const planId = document.getElementById('assign-plan-select')?.value || null;
    const discMode = document.getElementById('assign-disc-mode')?.value || 'pct';
    const discVal = parseFloat(document.getElementById('assign-discount-input')?.value || 0);
    const gstType = document.getElementById('assign-gst-inc')?.checked ? 'inclusive' : 'exclusive';
    const gstSel = document.getElementById('assign-gst-select');
    const gstPct = parseFloat(gstSel?.value || 0);
    const gstPctId = gstSel?.options[gstSel.selectedIndex]?.dataset?.id || null;
    const advanceAmt = Math.round(parseFloat(document.getElementById('assign-advance-input')?.value || 0));
    const remarks = document.getElementById('assign-remarks-input')?.value?.trim() || '';

    const hasPriv = document.getElementById('assign-has-privilege')?.checked ? 1 : 0;
    const privNo = document.getElementById('assign-priv-no')?.value?.trim() || '';
    const privRoomType = document.getElementById('assign-priv-room-type')?.value || 'percentage';
    const privRoomVal = parseFloat(document.getElementById('assign-priv-room-val')?.value || 0);
    const privFoodType = document.getElementById('assign-priv-food-type')?.value || 'percentage';
    const privFoodVal = parseFloat(document.getElementById('assign-priv-food-val')?.value || 0);
    const idCardTypeId = document.getElementById('assign-id-card-type')?.value || null;
    const idCardNumber = document.getElementById('assign-id-card-number')?.value?.trim() || '';

    const regSel = document.getElementById('assign-reg-type-select');
    const regOpt = regSel && regSel.selectedIndex >= 0 ? regSel.options[regSel.selectedIndex] : null;
    const regTypeName = (regOpt?.dataset?.name || regOpt?.textContent || '').toLowerCase();
    const isRegularType = regTypeName.includes('regular');
    const isCorporateType = regTypeName.includes('corporate') || regTypeName.includes('company');
    const selectedGuestId = isRegularType ? (document.getElementById('assign-regular-guest-select')?.value || null) : null;
    const companyId = isCorporateType ? (document.getElementById('assign-company-select')?.value || null) : null;

    if (status === 'Checked In' && !roomId) {
      Swal.fire({ icon: 'warning', title: 'Room Required', text: 'Please choose a vacant room to check in the guest!' });
      return;
    }

    if (!validateAssignRoomsQuota()) {
      const msg = document.getElementById('assign-quota-warning-text')?.textContent || 'Requested rooms exceed available rooms.';
      Swal.fire({ icon: 'error', title: 'Room Availability Exceeded', text: msg });
      return;
    }

    const additionalGuests = [];
    let missingNameError = false;
    let missingExtraRoomError = null;

    document.querySelectorAll('#assign-extra-guests-list .assign-extra-guest-row').forEach((row, idx) => {
      const gName = row.querySelector('.eg-name')?.value?.trim() || '';
      if (!gName) {
        missingNameError = true;
        return;
      }
      const rMode = row.querySelector('.eg-mode-radio:checked')?.value || 'same_room';
      const rId = rMode === 'new_room' ? (row.querySelector('.eg-room-select')?.value || null) : null;
      const rRate = rMode === 'new_room' ? (parseFloat(row.querySelector('.eg-room-rate')?.value) || 0) : 0;

      if (rMode === 'new_room' && !rId) {
        missingExtraRoomError = gName || `Guest #${idx + 2}`;
        return;
      }

      additionalGuests.push({
        guest_name: gName,
        mobile: row.querySelector('.eg-mobile')?.value?.trim() || null,
        id_card_type_id: row.querySelector('.eg-id-type')?.value || null,
        id_card_number: row.querySelector('.eg-id-number')?.value?.trim() || null,
        room_mode: rMode,
        room_id: rId,
        room_rate: rRate,
      });
    });

    if (missingNameError) {
      Swal.fire({ icon: 'warning', title: 'Guest Name Required', text: 'Please enter the name for every added guest row (or remove empty rows).' });
      return;
    }
    if (missingExtraRoomError) {
      Swal.fire({ icon: 'warning', title: 'Extra Room Required', text: `Please choose an available room for ${missingExtraRoomError}, or select "Share Primary Room".` });
      return;
    }

    const reqGuestsVal = Math.max(1 + additionalGuests.length, parseInt(document.getElementById('assign-requested-guests')?.value || '1', 10) || 1);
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
          guest_id: selectedGuestId,
          title_id: document.getElementById('assign-guest-title')?.value || null,
          guest_name: document.getElementById('assign-guest-name')?.value?.trim() || null,
          mobile: document.getElementById('assign-guest-mobile')?.value?.trim() || null,
          email: document.getElementById('assign-guest-email')?.value?.trim() || null,
          city: document.getElementById('assign-guest-city')?.value?.trim() || null,
          guest_address: document.getElementById('assign-guest-address')?.value?.trim() || null,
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
          has_gst: document.getElementById('assign-has-gst')?.checked ? 1 : 0,
          company_name: document.getElementById('assign-has-gst')?.checked ? (document.getElementById('assign-gst-company-name')?.value?.trim() || null) : null,
          company_gst: document.getElementById('assign-has-gst')?.checked ? (document.getElementById('assign-gst-number')?.value?.trim() || null) : null,
          company_address: document.getElementById('assign-has-gst')?.checked ? (document.getElementById('assign-gst-address')?.value?.trim() || null) : null,
          requested_guests: reqGuestsVal,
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
    renderAssignRoomOptions(document.getElementById('assign-category-select')?.value || '');
    onAssignRateOrPlanChange();
    initAssignSearchableSelects();
    initAssignExtraServicesSelect2();
  });
</script>
@endpush
