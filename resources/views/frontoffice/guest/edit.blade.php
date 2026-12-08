@extends('frontoffice.layouts.app')

@section('title', 'Edit Guest - ' . ($guest->guest_name ?? 'Guest'))

@section('content')
@php
  $isNewCompany = empty($guest->company_id) && !empty($guest->new_company_name);
  $rawBack = request('back');
  $backUrl = route('frontoffice.guest');
  if ($rawBack === 'arrivals') {
    $backUrl = route('frontoffice.arrivals');
  } elseif ($rawBack && (str_starts_with($rawBack, '/') || str_starts_with($rawBack, url('/')))) {
    $backUrl = $rawBack;
  }
  $redirectAfterSaveUrl = $rawBack ? $backUrl : route('frontoffice.guest.view', $guest->id);
@endphp

<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 pb-10 pms-main-viewport">
  <div class="w-full max-w-7xl mx-auto flex flex-col gap-4 sm:gap-5 pms-page-container">

    <!-- Header -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-4 sm:px-5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="flex items-center gap-3.5 min-w-0">
        <a href="{{ $backUrl }}" class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors shrink-0" title="Back">
          <i class="fa-solid fa-arrow-left text-xs"></i>
        </a>
        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-base sm:text-lg font-black text-slate-900 m-0 truncate">Edit Guest Profile</h1>
            <span class="px-2.5 py-0.5 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 text-[11px] font-mono font-bold">{{ $guest->reserve_id ?: ('RES-' . $guest->id) }}</span>
          </div>
          <p class="text-xs text-slate-500 mt-0.5 m-0 truncate font-medium">{{ ($guest->title?->name ? $guest->title->name . ' ' : '') . $guest->guest_name }}</p>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <a href="{{ route('frontoffice.guest.view', $guest->id) }}" class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold transition-colors flex items-center gap-1.5">
          <i class="fa-solid fa-eye text-slate-400"></i> View Dossier
        </a>
        <a href="{{ $backUrl }}" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
          Back
        </a>
      </div>
    </div>

    <!-- Edit Form -->
    <form id="guest-edit-page-form" onsubmit="submitGuestEditPage(event)" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

      <!-- Left Column: Personal & Contact + Corporate/GST -->
      <div class="lg:col-span-7 space-y-5 min-w-0">
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-5 shadow-2xs space-y-4">
          <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
            <span class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs shrink-0">
              <i class="fa-solid fa-user-pen"></i>
            </span>
            <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider m-0">
              Personal &amp; Contact Information
            </h2>
          </div>

          <div class="space-y-3.5 text-xs">
            <!-- Title + Full Name -->
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
              <div class="sm:col-span-4 md:col-span-3">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Title</label>
                <select id="ge-title-id" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-semibold text-slate-800 transition-colors">
                  <option value="">-- Title --</option>
                  @foreach($titles as $t)
                    <option value="{{ $t->id }}" {{ (string)$guest->title_id === (string)$t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="sm:col-span-8 md:col-span-9 min-w-0">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Full Name <span class="text-rose-500">*</span></label>
                <input type="text" id="ge-guest-name" value="{{ $guest->guest_name }}" required class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-bold text-slate-900 transition-colors">
              </div>
            </div>

            <!-- Mobile + Email -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div class="min-w-0">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Mobile Number</label>
                <input type="text" id="ge-mobile" value="{{ $guest->mobile }}" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-mono font-semibold text-slate-800 transition-colors">
              </div>
              <div class="min-w-0">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Email Address</label>
                <input type="email" id="ge-email" value="{{ $guest->email }}" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs text-slate-800 transition-colors">
              </div>
            </div>

            <!-- City + Nationality -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div class="min-w-0">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">City</label>
                <input type="text" id="ge-city" value="{{ $guest->city }}" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs text-slate-800 transition-colors">
              </div>
              <div class="min-w-0">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Nationality</label>
                <select id="ge-nationality-id" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-semibold text-slate-800 transition-colors">
                  <option value="">-- Select Nationality --</option>
                  @foreach($nationalities as $nat)
                    <option value="{{ $nat->id }}" {{ (string)$guest->nationality_id === (string)$nat->id ? 'selected' : '' }}>{{ $nat->name }}</option>
                  @endforeach
                </select>
              </div>
            </div>

            <!-- Full Address -->
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Full Address</label>
              <textarea id="ge-address" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs text-slate-800 transition-colors resize-none">{{ $guest->guest_address }}</textarea>
            </div>
          </div>
        </div>

        <!-- Corporate / Company & GST Details -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 sm:p-5 shadow-2xs space-y-3.5 text-xs">
          <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
            <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs shrink-0">
              <i class="fa-solid fa-building"></i>
            </span>
            <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider m-0">
              Corporate / Company &amp; GST Details
            </h2>
          </div>

          <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Select Company</label>
            <select id="ge-company-id" onchange="onEditCompanyPageChange(this.value)" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-semibold text-slate-800 transition-colors">
              <option value="">-- Individual / Walk-in (No Company) --</option>
              @foreach($companies as $comp)
                <option value="{{ $comp->id }}" {{ (string)$guest->company_id === (string)$comp->id ? 'selected' : '' }}>{{ $comp->name }}{{ $comp->gstin ? ' (' . $comp->gstin . ')' : '' }}</option>
              @endforeach
              <option value="new" {{ $isNewCompany ? 'selected' : '' }}>+ Enter Custom / New Company</option>
            </select>
          </div>

          <div id="ge-new-company-fields" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-100 {{ $isNewCompany ? '' : 'hidden' }}">
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Company Name</label>
              <input type="text" id="ge-new-comp-name" value="{{ $guest->new_company_name }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-xs">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Company GSTIN</label>
              <input type="text" id="ge-new-comp-gstin" value="{{ $guest->new_company_gstin }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-xs font-mono">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Company Phone</label>
              <input type="text" id="ge-new-comp-phone" value="{{ $guest->new_company_phone }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-xs font-mono">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Company Address</label>
              <input type="text" id="ge-new-comp-address" value="{{ $guest->new_company_address }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-xs">
            </div>
          </div>

          @php
            $hasGstChecked = (bool)($guest->has_gst || !empty($guest->company_name) || !empty($guest->company_gst));
          @endphp
          <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-2.5">
            <label class="inline-flex items-center gap-2 cursor-pointer font-bold text-slate-800">
              <input type="checkbox" id="ge-has-gst" {{ $hasGstChecked ? 'checked' : '' }} onchange="document.getElementById('ge-gst-fields').classList.toggle('hidden', !this.checked)" class="w-4 h-4 accent-indigo-600 rounded border-slate-300 cursor-pointer">
              <span>Has GST / Business Details</span>
            </label>
            <div id="ge-gst-fields" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 {{ $hasGstChecked ? '' : 'hidden' }}">
              <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Business / Company Name</label>
                <input type="text" id="ge-gst-company-name" value="{{ $guest->company_name }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs">
              </div>
              <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">GST Number (GSTIN)</label>
                <input type="text" id="ge-gst-number" value="{{ $guest->company_gst }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs font-mono">
              </div>
              <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Business Address</label>
                <input type="text" id="ge-gst-address" value="{{ $guest->company_address }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs">
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column: Identity, ID Proofs, Privilege & Actions -->
      <div class="lg:col-span-5 space-y-5 min-w-0">

        <!-- Identity & Privilege Card -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
          <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
            <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs">
              <i class="fa-solid fa-id-card"></i>
            </span>
            <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider m-0">
              Identity &amp; Privilege Card
            </h2>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">ID Card Type</label>
              <select id="ge-id-card-type-id" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-semibold text-slate-800 transition-colors">
                <option value="">-- Select ID Type --</option>
                @foreach($idCardTypes as $idt)
                  <option value="{{ $idt->id }}" {{ (string)$guest->id_card_type_id === (string)$idt->id ? 'selected' : '' }}>{{ $idt->name }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">ID Card Number</label>
              <input type="text" id="ge-id-card-number" value="{{ $guest->id_card_number }}" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-mono font-semibold text-slate-800 transition-colors">
            </div>
          </div>

          @php
            $existingDocs = is_array($guest->documents) ? $guest->documents : (is_string($guest->documents) ? json_decode($guest->documents, true) : []);
            if (!is_array($existingDocs)) $existingDocs = [];
          @endphp
          <div class="space-y-3 text-xs">
            <label for="ge-id-proof-files" class="block border-2 border-dashed border-indigo-200 hover:border-indigo-400 bg-indigo-50/30 hover:bg-indigo-50/60 rounded-xl p-4 text-center cursor-pointer transition-all">
              <div class="w-9 h-9 mx-auto mb-1.5 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center text-sm">
                <i class="fa-solid fa-cloud-arrow-up"></i>
              </div>
              <div class="text-xs font-extrabold text-indigo-900">Click to Upload ID Proof(s)</div>
              <div class="text-[10.5px] text-slate-500 font-medium mt-0.5">Supports Images (JPG, PNG, WEBP) &amp; PDF</div>
              <input type="file" id="ge-id-proof-files" multiple accept="image/*,.pdf" onchange="previewEditGuestIdProof(this)" class="hidden">
            </label>

            <div id="ge-id-proof-preview" class="hidden grid grid-cols-2 sm:grid-cols-3 gap-2.5"></div>

            @if(count($existingDocs) > 0)
              <div class="pt-2 border-t border-slate-100 space-y-2">
                <div class="flex items-center justify-between">
                  <span class="text-[10.5px] font-extrabold uppercase tracking-wider text-slate-500">
                    Uploaded Proofs ({{ count($existingDocs) }})
                  </span>
                  <span class="text-[10px] text-slate-400">Click preview to open</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                  @foreach($existingDocs as $dIdx => $doc)
                    @php
                      $dPath = is_array($doc) ? ($doc['path'] ?? ($doc['url'] ?? '')) : $doc;
                      $dClean = ltrim((string)$dPath, '/');
                      $dLabel = is_array($doc) ? ($doc['label'] ?? ('Document #' . ($dIdx + 1))) : ('Document #' . ($dIdx + 1));
                      $dUrl = str_starts_with($dPath, 'http')
                        ? $dPath
                        : ((str_starts_with($dClean, 'uploads/') || file_exists(public_path($dClean)))
                            ? asset($dClean)
                            : asset('storage/' . $dClean));
                      $dExt = strtolower(pathinfo(parse_url($dPath, PHP_URL_PATH) ?: $dPath, PATHINFO_EXTENSION));
                      $isPdf = ($dExt === 'pdf');
                    @endphp
                    <div class="group rounded-xl border border-slate-200 bg-white overflow-hidden shadow-2xs flex flex-col transition-all has-[:checked]:border-rose-400 has-[:checked]:bg-rose-50/40">
                      <a href="{{ $dUrl }}" target="_blank" class="relative block h-24 bg-slate-50 border-b border-slate-100 overflow-hidden" title="Open {{ $dLabel }}">
                        @if($isPdf)
                          <div class="w-full h-full flex flex-col items-center justify-center text-rose-500 gap-1">
                            <i class="fa-solid fa-file-pdf text-2xl"></i>
                            <span class="text-[9.5px] font-bold uppercase text-slate-500">PDF Document</span>
                          </div>
                        @else
                          <img src="{{ $dUrl }}" alt="{{ $dLabel }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200">
                        @endif
                        <span class="absolute top-1.5 right-1.5 px-1.5 py-0.5 rounded-md bg-slate-900/70 text-white text-[9px] font-bold opacity-0 group-hover:opacity-100 transition-opacity">
                          <i class="fa-solid fa-up-right-from-square"></i> View
                        </span>
                      </a>
                      <div class="p-2 flex items-center justify-between gap-1.5 bg-white">
                        <a href="{{ $dUrl }}" target="_blank" class="text-[10.5px] font-bold text-slate-700 hover:text-indigo-700 truncate flex-1" title="{{ $dLabel }}">{{ $dLabel }}</a>
                        <label class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/80 cursor-pointer text-[9.5px] font-extrabold shrink-0" title="Mark to remove on save">
                          <input type="checkbox" class="ge-remove-doc-cb accent-rose-600 w-3 h-3 cursor-pointer" value="{{ $dPath }}">
                          <span>Remove</span>
                        </label>
                      </div>
                    </div>
                  @endforeach
                </div>
              </div>
            @endif
          </div>

          @php
            $pm = $guest->privilegeMember;
            $hasPriv = (bool)($guest->has_privilege_card || !empty($guest->privilege_card_no) || ($pm && $pm->status === 'Active') || $guest->latestBooking?->has_privilege_card || !empty($guest->latestBooking?->privilege_card_no));
            $privNo = $guest->privilege_card_no ?: ($pm?->privilege_number ?: ($guest->latestBooking?->privilege_card_no ?? ''));
            $privRoomType = $pm?->room_discount_type ?? 'percentage';
            $privRoomVal = (float)($pm?->room_discount_value ?? 0);
            $privFoodType = $pm?->food_discount_type ?: ($guest->food_discount ?: ($guest->latestBooking?->food_discount ?? 'percentage'));
            $privFoodVal = (float)(($pm?->food_discount_value > 0) ? $pm->food_discount_value : (($guest->food_value > 0) ? $guest->food_value : ($guest->latestBooking?->food_value ?? 0)));
          @endphp
          <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200 space-y-3 text-xs">
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-emerald-200/70">
              <label class="inline-flex items-center gap-2 cursor-pointer font-bold text-emerald-950">
                <input type="checkbox" id="ge-has-privilege" {{ $hasPriv ? 'checked' : '' }} onchange="onEditPrivilegeToggle(this.checked)" class="w-4 h-4 accent-emerald-600 rounded border-emerald-300 cursor-pointer">
                <span>{{ $hasPriv ? 'Privilege Member' : 'Make Privilege' }}</span>
              </label>
              <span class="px-2.5 py-0.5 rounded-full text-[9.5px] font-extrabold uppercase tracking-wider {{ $hasPriv ? 'bg-emerald-200 text-emerald-900' : 'bg-emerald-100 text-emerald-800' }}">
                {{ $hasPriv ? 'ACTIVE MEMBER' : 'NEW MEMBERSHIP' }}
              </span>
            </div>

            <div id="ge-privilege-wrap" class="space-y-3 {{ $hasPriv ? '' : 'hidden' }}">
              <div>
                <label class="block text-[10px] font-extrabold uppercase tracking-wider text-emerald-900 mb-1">
                  PRIVILEGE CARD NUMBER <span class="text-slate-400 font-semibold">(AUTO IF BLANK)</span>
                </label>
                <div class="flex items-center gap-2">
                  <input type="text" id="ge-privilege-no" value="{{ $privNo }}" placeholder="AUTO-GENERATED (E.G. PRV-1001) OR ENTER CUSTOM" class="h-9.5 flex-1 min-w-0 px-3 rounded-xl border border-slate-300 bg-white focus:border-emerald-500 focus:outline-none text-[11px] font-mono font-bold uppercase text-slate-800">
                  <button type="button" onclick="lookupEditGuestPrivilege()" id="ge-btn-apply-priv" class="h-9.5 px-3.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold cursor-pointer transition-colors shrink-0 inline-flex items-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-magnifying-glass text-[11px]"></i> Apply
                  </button>
                </div>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div class="p-2.5 rounded-xl bg-white border border-indigo-200/80 space-y-1.5">
                  <div class="flex items-center justify-between">
                    <span class="text-[10px] font-extrabold uppercase text-indigo-700">Room Discount</span>
                    <span class="text-[9.5px] font-semibold text-indigo-500">(editable)</span>
                  </div>
                  <div class="flex items-center gap-1.5">
                    <select id="ge-priv-room-type" class="h-8.5 flex-1 min-w-0 px-2 rounded-lg border border-slate-200 bg-white text-[11px] font-semibold text-slate-800 focus:outline-none focus:border-indigo-500">
                      <option value="percentage" {{ $privRoomType === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                      <option value="amount" {{ $privRoomType === 'amount' ? 'selected' : '' }}>Fixed (₹)</option>
                    </select>
                    <input type="number" step="any" min="0" id="ge-priv-room-val" value="{{ $privRoomVal }}" class="h-8.5 w-16 px-2 rounded-lg border border-slate-200 bg-white text-xs font-mono font-bold text-slate-900 focus:outline-none focus:border-indigo-500">
                  </div>
                </div>

                <div class="p-2.5 rounded-xl bg-white border border-rose-200/80 space-y-1.5">
                  <div class="flex items-center justify-between">
                    <span class="text-[10px] font-extrabold uppercase text-rose-700">Food Discount (POS)</span>
                    <span class="text-[9.5px] font-semibold text-rose-500">(editable)</span>
                  </div>
                  <div class="flex items-center gap-1.5">
                    <select id="ge-food-discount" class="h-8.5 flex-1 min-w-0 px-2 rounded-lg border border-slate-200 bg-white text-[11px] font-semibold text-slate-800 focus:outline-none focus:border-rose-500">
                      <option value="percentage" {{ $privFoodType === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                      <option value="amount" {{ $privFoodType === 'amount' ? 'selected' : '' }}>Fixed (₹)</option>
                    </select>
                    <input type="number" step="any" min="0" id="ge-food-value" value="{{ $privFoodVal }}" class="h-8.5 w-16 px-2 rounded-lg border border-slate-200 bg-white text-xs font-mono font-bold text-slate-900 focus:outline-none focus:border-rose-500">
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex flex-wrap items-center justify-end gap-2.5">
          <a href="{{ route('frontoffice.guest.view', $guest->id) }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
            Cancel
          </a>
          <button type="submit" id="btn-save-guest-edit" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white text-xs font-extrabold cursor-pointer shadow-xs transition-all flex items-center gap-1.5">
            <i class="fa-solid fa-check"></i> Save Changes
          </button>
        </div>

      </div>
    </form>

  </div>
</main>
@endsection

@push('scripts')
<script>
  function previewEditGuestIdProof(input) {
    const wrap = document.getElementById('ge-id-proof-preview');
    if (!wrap) return;
    wrap.innerHTML = '';
    const files = input && input.files ? Array.from(input.files) : [];
    if (files.length === 0) {
      wrap.classList.add('hidden');
      return;
    }
    wrap.classList.remove('hidden');
    files.forEach(file => {
      const card = document.createElement('div');
      card.className = 'rounded-lg border border-indigo-200 bg-white overflow-hidden shadow-2xs';
      if (file.type && file.type.startsWith('image/')) {
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.alt = file.name;
        img.className = 'w-full h-20 object-cover border-b border-slate-100';
        card.appendChild(img);
      } else {
        const iconBox = document.createElement('div');
        iconBox.className = 'w-full h-20 flex items-center justify-center bg-slate-50 border-b border-slate-100 text-rose-500 text-xl';
        iconBox.innerHTML = '<i class="fa-solid fa-file-pdf"></i>';
        card.appendChild(iconBox);
      }
      const lbl = document.createElement('div');
      lbl.className = 'px-2 py-1 text-[10px] font-semibold text-slate-700 truncate';
      lbl.textContent = file.name;
      card.appendChild(lbl);
      wrap.appendChild(card);
    });
  }

  function onEditPrivilegeToggle(checked) {
    const wrap = document.getElementById('ge-privilege-wrap');
    if (wrap) wrap.classList.toggle('hidden', !checked);
  }

  async function lookupEditGuestPrivilege() {
    const code = document.getElementById('ge-privilege-no')?.value?.trim() || '';
    const phone = document.getElementById('ge-mobile')?.value?.trim() || '';
    if (!code && !phone) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({ icon: 'info', title: 'Enter Code or Mobile', text: 'Enter a privilege card number or mobile number to lookup.' });
      }
      return;
    }
    const btn = document.getElementById('ge-btn-apply-priv');
    if (btn) btn.disabled = true;
    try {
      const qs = new URLSearchParams();
      if (code) qs.set('privilege_number', code);
      if (phone) qs.set('mobile', phone);
      const res = await fetch(`{{ route('frontoffice.reserve.lookup-privilege') }}?${qs.toString()}`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      if (res.ok && data.success && data.member) {
        const m = data.member;
        document.getElementById('ge-privilege-no').value = m.privilege_number || code;
        document.getElementById('ge-priv-room-type').value = m.room_discount_type || 'percentage';
        document.getElementById('ge-priv-room-val').value = m.room_discount_value ?? 0;
        document.getElementById('ge-food-discount').value = m.food_discount_type || 'percentage';
        document.getElementById('ge-food-value').value = m.food_discount_value ?? 0;
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(`Applied privilege ${m.privilege_number}`, 'success');
        }
      } else {
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(data.message || 'No existing privilege found; new card will be created on save.', 'info');
        }
      }
    } catch (err) {
      console.error(err);
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  function onEditCompanyPageChange(val) {
    const wrap = document.getElementById('ge-new-company-fields');
    if (wrap) wrap.classList.toggle('hidden', val !== 'new');
  }

  async function submitGuestEditPage(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-save-guest-edit');
    if (btn) btn.disabled = true;

    const formData = new FormData();
    const appendIfSet = (k, v) => { if (v !== null && v !== undefined) formData.append(k, v); };
    appendIfSet('title_id', document.getElementById('ge-title-id').value || '');
    appendIfSet('guest_name', document.getElementById('ge-guest-name').value.trim());
    appendIfSet('mobile', document.getElementById('ge-mobile').value.trim());
    appendIfSet('email', document.getElementById('ge-email').value.trim());
    appendIfSet('city', document.getElementById('ge-city').value.trim());
    appendIfSet('guest_address', document.getElementById('ge-address').value.trim());
    appendIfSet('nationality_id', document.getElementById('ge-nationality-id').value || '');
    appendIfSet('id_card_type_id', document.getElementById('ge-id-card-type-id').value || '');
    appendIfSet('id_card_number', document.getElementById('ge-id-card-number').value.trim());
    appendIfSet('has_privilege_card', document.getElementById('ge-has-privilege').checked ? '1' : '0');
    appendIfSet('privilege_card_no', document.getElementById('ge-privilege-no').value.trim());
    appendIfSet('privilege_room_discount_type', document.getElementById('ge-priv-room-type')?.value || 'percentage');
    appendIfSet('privilege_room_discount_value', document.getElementById('ge-priv-room-val')?.value || '0');
    appendIfSet('privilege_food_discount_type', document.getElementById('ge-food-discount')?.value || 'percentage');
    appendIfSet('privilege_food_discount_value', document.getElementById('ge-food-value')?.value || '0');
    appendIfSet('food_discount', document.getElementById('ge-food-discount')?.value || 'percentage');
    appendIfSet('food_value', document.getElementById('ge-food-value')?.value || '0');
    appendIfSet('has_gst', document.getElementById('ge-has-gst')?.checked ? '1' : '0');
    appendIfSet('company_name', document.getElementById('ge-gst-company-name')?.value?.trim() || '');
    appendIfSet('company_gst', document.getElementById('ge-gst-number')?.value?.trim() || '');
    appendIfSet('company_address', document.getElementById('ge-gst-address')?.value?.trim() || '');
    appendIfSet('company_id', document.getElementById('ge-company-id').value || '');
    appendIfSet('new_company_name', document.getElementById('ge-new-comp-name').value.trim());
    appendIfSet('new_company_gstin', document.getElementById('ge-new-comp-gstin').value.trim());
    appendIfSet('new_company_phone', document.getElementById('ge-new-comp-phone').value.trim());
    appendIfSet('new_company_address', document.getElementById('ge-new-comp-address').value.trim());

    const fileInput = document.getElementById('ge-id-proof-files');
    if (fileInput && fileInput.files) {
      for (let i = 0; i < fileInput.files.length; i++) {
        formData.append('id_proof_files[]', fileInput.files[i]);
      }
    }
    document.querySelectorAll('.ge-remove-doc-cb:checked').forEach(cb => {
      formData.append('remove_documents[]', cb.value);
    });

    try {
      const res = await fetch(`{{ route('frontoffice.guest.update', $guest->id) }}`, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json',
        },
        body: formData
      });
      const data = await res.json();
      if (res.ok && data.success) {
        if (typeof Swal !== 'undefined') {
          await Swal.fire({
            icon: 'success',
            title: 'Guest Updated',
            text: data.message || 'Guest details updated successfully!',
            timer: 1400,
            showConfirmButton: false
          });
        }
        window.location.href = @json($redirectAfterSaveUrl);
      } else {
        alert(data.message || 'Failed to update guest details.');
      }
    } catch (err) {
      console.error(err);
      alert('Network error while saving guest details.');
    } finally {
      if (btn) btn.disabled = false;
    }
  }
</script>
@endpush
