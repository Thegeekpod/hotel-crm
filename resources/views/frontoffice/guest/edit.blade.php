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

<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 pms-pb-10 pms-main-viewport">
  <div class="w-100 pms-max-w-7xl mx-auto d-flex flex-column gap-3 pms-sm-gap-5 pms-page-container">

    <!-- Header -->
    <div class="bg-white border pms-border-slate-200-90 rounded-4 p-3 pms-sm-px-5 shadow-sm d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3">
      <div class="d-flex align-items-center pms-gap-3-5 pms-min-w-0">
        <a href="{{ $backUrl }}" class="pms-w-9 pms-h-9 rounded-3 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center pms-transition-colors flex-shrink-0" title="Back">
          <i class="fa-solid fa-arrow-left pms-text-xs"></i>
        </a>
        <div class="pms-min-w-0 pms-flex-1">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="pms-text-base pms-sm-text-lg fw-bolder pms-text-slate-900 m-0 text-truncate">Edit Guest Profile</h1>
            <span class="pms-px-2-5 pms-py-0-5 rounded-2 pms-bg-indigo-50 border pms-border-indigo-200 pms-text-indigo-700 pms-text-11px font-monospace fw-bold">{{ $guest->reserve_id ?: ('RES-' . $guest->id) }}</span>
          </div>
          <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5 m-0 text-truncate fw-medium">{{ ($guest->title?->name ? $guest->title->name . ' ' : '') . $guest->guest_name }}</p>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2 flex-shrink-0">
        <a href="{{ route('frontoffice.guest.view', $guest->id) }}" class="pms-px-3-5 py-2 rounded-3 bg-white pms-hover-bg-slate-50 border pms-border-slate-200 pms-text-slate-700 pms-text-xs fw-bold pms-transition-colors d-flex align-items-center pms-gap-1-5">
          <i class="fa-solid fa-eye pms-text-slate-400"></i> View Dossier
        </a>
        <a href="{{ $backUrl }}" class="pms-px-3-5 py-2 rounded-3 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 pms-text-xs fw-bold pms-transition-colors">
          Back
        </a>
      </div>
    </div>

    <!-- Edit Form -->
    <form id="guest-edit-page-form" onsubmit="submitGuestEditPage(event)" class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-12 pms-gap-5 align-items-start">

      <!-- Left Column: Personal & Contact + Corporate/GST -->
      <div class="pms-lg-col-span-7 pms-space-y-5 pms-min-w-0">
        <div class="bg-white border pms-border-slate-200-90 rounded-4 p-3 pms-sm-p-5 shadow-sm pms-space-y-4">
          <div class="d-flex align-items-center gap-2 pms-pb-3 border-bottom pms-border-slate-100">
            <span class="pms-w-7 pms-h-7 rounded-2 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-xs flex-shrink-0">
              <i class="fa-solid fa-user-pen"></i>
            </span>
            <h2 class="pms-text-xs fw-bolder pms-text-slate-800 text-uppercase pms-tracking-wider m-0">
              Personal &amp; Contact Information
            </h2>
          </div>

          <div class="pms-space-y-3-5 pms-text-xs">
            <!-- Title + Full Name -->
            <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-12 pms-gap-3">
              <div class="pms-sm-col-span-4 pms-md-col-span-3">
                <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Title</label>
                <select id="ge-title-id" class="w-100 pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-outline-none pms-text-xs fw-semibold pms-text-slate-800 pms-transition-colors">
                  <option value="">-- Title --</option>
                  @foreach($titles as $t)
                    <option value="{{ $t->id }}" {{ (string)$guest->title_id === (string)$t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="pms-sm-col-span-8 pms-md-col-span-9 pms-min-w-0">
                <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Full Name <span class="pms-text-rose-500">*</span></label>
                <input type="text" id="ge-guest-name" value="{{ $guest->guest_name }}" required class="w-100 pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-outline-none pms-text-xs fw-bold pms-text-slate-900 pms-transition-colors">
              </div>
            </div>

            <!-- Mobile + Email -->
            <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
              <div class="pms-min-w-0">
                <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Mobile Number</label>
                <input type="text" id="ge-mobile" value="{{ $guest->mobile }}" class="w-100 pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-outline-none pms-text-xs font-monospace fw-semibold pms-text-slate-800 pms-transition-colors">
              </div>
              <div class="pms-min-w-0">
                <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Email Address</label>
                <input type="email" id="ge-email" value="{{ $guest->email }}" class="w-100 pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-outline-none pms-text-xs pms-text-slate-800 pms-transition-colors">
              </div>
            </div>

            <!-- City + Nationality -->
            <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
              <div class="pms-min-w-0">
                <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">City</label>
                <input type="text" id="ge-city" value="{{ $guest->city }}" class="w-100 pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-outline-none pms-text-xs pms-text-slate-800 pms-transition-colors">
              </div>
              <div class="pms-min-w-0">
                <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Nationality</label>
                <select id="ge-nationality-id" class="w-100 pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-outline-none pms-text-xs fw-semibold pms-text-slate-800 pms-transition-colors">
                  <option value="">-- Select Nationality --</option>
                  @foreach($nationalities as $nat)
                    <option value="{{ $nat->id }}" {{ (string)$guest->nationality_id === (string)$nat->id ? 'selected' : '' }}>{{ $nat->name }}</option>
                  @endforeach
                </select>
              </div>
            </div>

            <!-- Full Address -->
            <div>
              <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Full Address</label>
              <textarea id="ge-address" rows="2" class="w-100 pms-px-3 py-2 rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-outline-none pms-text-xs pms-text-slate-800 pms-transition-colors pms-resize-none">{{ $guest->guest_address }}</textarea>
            </div>
          </div>
        </div>

        <!-- Corporate / Company & GST Details -->
        <div class="bg-white border pms-border-slate-200-90 rounded-4 p-3 pms-sm-p-5 shadow-sm pms-space-y-3-5 pms-text-xs">
          <div class="d-flex align-items-center gap-2 pms-pb-3 border-bottom pms-border-slate-100">
            <span class="pms-w-7 pms-h-7 rounded-2 pms-bg-amber-50 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-xs flex-shrink-0">
              <i class="fa-solid fa-building"></i>
            </span>
            <h2 class="pms-text-xs fw-bolder pms-text-slate-800 text-uppercase pms-tracking-wider m-0">
              Corporate / Company &amp; GST Details
            </h2>
          </div>

          <div>
            <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Select Company</label>
            <select id="ge-company-id" onchange="onEditCompanyPageChange(this.value)" class="w-100 pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-outline-none pms-text-xs fw-semibold pms-text-slate-800 pms-transition-colors">
              <option value="">-- Individual / Walk-in (No Company) --</option>
              @foreach($companies as $comp)
                <option value="{{ $comp->id }}" {{ (string)$guest->company_id === (string)$comp->id ? 'selected' : '' }}>{{ $comp->name }}{{ $comp->gstin ? ' (' . $comp->gstin . ')' : '' }}</option>
              @endforeach
              <option value="new" {{ $isNewCompany ? 'selected' : '' }}>+ Enter Custom / New Company</option>
            </select>
          </div>

          <div id="ge-new-company-fields" class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3 pt-2 border-top pms-border-slate-100 {{ $isNewCompany ? '' : 'd-none' }}">
            <div>
              <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Company Name</label>
              <input type="text" id="ge-new-comp-name" value="{{ $guest->new_company_name }}" class="w-100 pms-h-9 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-text-xs">
            </div>
            <div>
              <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Company GSTIN</label>
              <input type="text" id="ge-new-comp-gstin" value="{{ $guest->new_company_gstin }}" class="w-100 pms-h-9 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-text-xs font-monospace">
            </div>
            <div>
              <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Company Phone</label>
              <input type="text" id="ge-new-comp-phone" value="{{ $guest->new_company_phone }}" class="w-100 pms-h-9 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-text-xs font-monospace">
            </div>
            <div>
              <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Company Address</label>
              <input type="text" id="ge-new-comp-address" value="{{ $guest->new_company_address }}" class="w-100 pms-h-9 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-text-xs">
            </div>
          </div>

          @php
            $hasGstChecked = (bool)($guest->has_gst || !empty($guest->company_name) || !empty($guest->company_gst));
          @endphp
          <div class="pms-p-3 rounded-3 pms-bg-slate-50-80 border pms-border-slate-200-80 pms-space-y-2-5">
            <label class="d-inline-flex align-items-center gap-2 pms-cursor-pointer fw-bold pms-text-slate-800">
              <input type="checkbox" id="ge-has-gst" {{ $hasGstChecked ? 'checked' : '' }} onchange="document.getElementById('ge-gst-fields').classList.toggle('d-none', !this.checked)" class="pms-w-4 pms-h-4 pms-accent-indigo-600 rounded-1 pms-border-slate-300 pms-cursor-pointer">
              <span>Has GST / Business Details</span>
            </label>
            <div id="ge-gst-fields" class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5 {{ $hasGstChecked ? '' : 'd-none' }}">
              <div>
                <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Business / Company Name</label>
                <input type="text" id="ge-gst-company-name" value="{{ $guest->company_name }}" class="w-100 pms-h-9 pms-px-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs">
              </div>
              <div>
                <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">GST Number (GSTIN)</label>
                <input type="text" id="ge-gst-number" value="{{ $guest->company_gst }}" class="w-100 pms-h-9 pms-px-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs font-monospace">
              </div>
              <div class="pms-sm-col-span-2">
                <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Business Address</label>
                <input type="text" id="ge-gst-address" value="{{ $guest->company_address }}" class="w-100 pms-h-9 pms-px-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs">
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column: Identity, ID Proofs, Privilege & Actions -->
      <div class="pms-lg-col-span-5 pms-space-y-5 pms-min-w-0">

        <!-- Identity & Privilege Card -->
        <div class="bg-white border pms-border-slate-200-90 rounded-4 pms-p-5 shadow-sm pms-space-y-4">
          <div class="d-flex align-items-center gap-2 pms-pb-3 border-bottom pms-border-slate-100">
            <span class="pms-w-7 pms-h-7 rounded-2 pms-bg-emerald-50 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-xs">
              <i class="fa-solid fa-id-card"></i>
            </span>
            <h2 class="pms-text-xs fw-bolder pms-text-slate-800 text-uppercase pms-tracking-wider m-0">
              Identity &amp; Privilege Card
            </h2>
          </div>

          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3 pms-text-xs">
            <div>
              <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">ID Card Type</label>
              <select id="ge-id-card-type-id" class="w-100 pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-outline-none pms-text-xs fw-semibold pms-text-slate-800 pms-transition-colors">
                <option value="">-- Select ID Type --</option>
                @foreach($idCardTypes as $idt)
                  <option value="{{ $idt->id }}" {{ (string)$guest->id_card_type_id === (string)$idt->id ? 'selected' : '' }}>{{ $idt->name }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">ID Card Number</label>
              <input type="text" id="ge-id-card-number" value="{{ $guest->id_card_number }}" class="w-100 pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-50-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-outline-none pms-text-xs font-monospace fw-semibold pms-text-slate-800 pms-transition-colors">
            </div>
          </div>

          @php
            $existingDocs = is_array($guest->documents) ? $guest->documents : (is_string($guest->documents) ? json_decode($guest->documents, true) : []);
            if (!is_array($existingDocs)) $existingDocs = [];
          @endphp
          <div class="pms-space-y-3 pms-text-xs">
            <label for="ge-id-proof-files" class="d-block border border-2 pms-border-dashed pms-border-indigo-200 pms-hover-border-indigo-400 pms-bg-indigo-50-30 pms-hover-bg-indigo-50-60 rounded-3 p-3 text-center pms-cursor-pointer pms-transition-all">
              <div class="pms-w-9 pms-h-9 mx-auto pms-mb-1-5 rounded-3 pms-bg-indigo-100 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-sm">
                <i class="fa-solid fa-cloud-arrow-up"></i>
              </div>
              <div class="pms-text-xs fw-bold pms-text-indigo-900">Click to Upload ID Proof(s)</div>
              <div class="pms-text-10-5px pms-text-slate-500 fw-medium pms-mt-0-5">Supports Images (JPG, PNG, WEBP) &amp; PDF</div>
              <input type="file" id="ge-id-proof-files" multiple accept="image/*,.pdf" onchange="previewEditGuestIdProof(this)" class="d-none">
            </label>

            <div id="ge-id-proof-preview" class="d-none bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-gap-2-5"></div>

            @if(count($existingDocs) > 0)
              <div class="pt-2 border-top pms-border-slate-100 pms-space-y-2">
                <div class="d-flex align-items-center justify-content-between">
                  <span class="pms-text-10-5px fw-bold text-uppercase pms-tracking-wider pms-text-slate-500">
                    Uploaded Proofs ({{ count($existingDocs) }})
                  </span>
                  <span class="pms-text-10px pms-text-slate-400">Click preview to open</span>
                </div>
                <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-gap-2-5">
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
                    <div class="group rounded-3 border pms-border-slate-200 bg-white overflow-hidden shadow-sm d-flex flex-column pms-transition-all pms-has-checked-border-rose-400 pms-has-checked-bg-rose-50-40">
                      <a href="{{ $dUrl }}" target="_blank" class="position-relative d-block pms-h-24 pms-bg-slate-50 border-bottom pms-border-slate-100 overflow-hidden" title="Open {{ $dLabel }}">
                        @if($isPdf)
                          <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center pms-text-rose-500 gap-1">
                            <i class="fa-solid fa-file-pdf pms-text-2xl"></i>
                            <span class="pms-text-9-5px fw-bold text-uppercase pms-text-slate-500">PDF Document</span>
                          </div>
                        @else
                          <img src="{{ $dUrl }}" alt="{{ $dLabel }}" class="w-100 h-100 pms-object-cover pms-group-hover-scale-105 pms-transition-transform pms-duration-200">
                        @endif
                        <span class="position-absolute pms-top-1-5 pms-right-1-5 pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-slate-900-70 text-white pms-text-9px fw-bold opacity-0 pms-group-hover-opacity-100 pms-transition-opacity">
                          <i class="fa-solid fa-up-right-from-square"></i> View
                        </span>
                      </a>
                      <div class="p-2 d-flex align-items-center justify-content-between pms-gap-1-5 bg-white">
                        <a href="{{ $dUrl }}" target="_blank" class="pms-text-10-5px fw-bold pms-text-slate-700 pms-hover-text-indigo-700 text-truncate pms-flex-1" title="{{ $dLabel }}">{{ $dLabel }}</a>
                        <label class="d-inline-flex align-items-center gap-1 pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-rose-50 pms-hover-bg-rose-100 pms-text-rose-600 border pms-border-rose-200-80 pms-cursor-pointer pms-text-9-5px fw-bold flex-shrink-0" title="Mark to remove on save">
                          <input type="checkbox" class="ge-remove-doc-cb pms-accent-rose-600 pms-w-3 pms-h-3 pms-cursor-pointer" value="{{ $dPath }}">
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
          <div class="pms-p-3-5 rounded-4 pms-bg-emerald-50-70 border pms-border-emerald-200 pms-space-y-3 pms-text-xs">
            <div class="d-flex align-items-center justify-content-between gap-2 pb-2 border-bottom pms-border-emerald-200-70">
              <label class="d-inline-flex align-items-center gap-2 pms-cursor-pointer fw-bold pms-text-emerald-950">
                <input type="checkbox" id="ge-has-privilege" {{ $hasPriv ? 'checked' : '' }} onchange="onEditPrivilegeToggle(this.checked)" class="pms-w-4 pms-h-4 pms-accent-emerald-600 rounded-1 pms-border-emerald-300 pms-cursor-pointer">
                <span>{{ $hasPriv ? 'Privilege Member' : 'Make Privilege' }}</span>
              </label>
              <span class="pms-px-2-5 pms-py-0-5 rounded-pill pms-text-9-5px fw-bold text-uppercase pms-tracking-wider {{ $hasPriv ? 'pms-bg-emerald-200 pms-text-emerald-900' : 'pms-bg-emerald-100 pms-text-emerald-800' }}">
                {{ $hasPriv ? 'ACTIVE MEMBER' : 'NEW MEMBERSHIP' }}
              </span>
            </div>

            <div id="ge-privilege-wrap" class="pms-space-y-3 {{ $hasPriv ? '' : 'd-none' }}">
              <div>
                <label class="d-block pms-text-10px fw-bold text-uppercase pms-tracking-wider pms-text-emerald-900 mb-1">
                  PRIVILEGE CARD NUMBER <span class="pms-text-slate-400 fw-semibold">(AUTO IF BLANK)</span>
                </label>
                <div class="d-flex align-items-center gap-2">
                  <input type="text" id="ge-privilege-no" value="{{ $privNo }}" placeholder="AUTO-GENERATED (E.G. PRV-1001) OR ENTER CUSTOM" class="pms-h-9-5 pms-flex-1 pms-min-w-0 pms-px-3 rounded-3 border pms-border-slate-300 bg-white pms-focus-border-emerald-500 pms-focus-outline-none pms-text-11px font-monospace fw-bold text-uppercase pms-text-slate-800">
                  <button type="button" onclick="lookupEditGuestPrivilege()" id="ge-btn-apply-priv" class="pms-h-9-5 pms-px-3-5 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold pms-cursor-pointer pms-transition-colors flex-shrink-0 d-inline-flex align-items-center pms-gap-1-5 shadow-sm">
                    <i class="fa-solid fa-magnifying-glass pms-text-11px"></i> Apply
                  </button>
                </div>
              </div>

              <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5">
                <div class="pms-p-2-5 rounded-3 bg-white border pms-border-indigo-200-80 pms-space-y-1-5">
                  <div class="d-flex align-items-center justify-content-between">
                    <span class="pms-text-10px fw-bold text-uppercase pms-text-indigo-700">Room Discount</span>
                    <span class="pms-text-9-5px fw-semibold pms-text-indigo-500">(editable)</span>
                  </div>
                  <div class="d-flex align-items-center pms-gap-1-5">
                    <select id="ge-priv-room-type" class="pms-h-8-5 pms-flex-1 pms-min-w-0 px-2 rounded-2 border pms-border-slate-200 bg-white pms-text-11px fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-border-indigo-500">
                      <option value="percentage" {{ $privRoomType === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                      <option value="amount" {{ $privRoomType === 'amount' ? 'selected' : '' }}>Fixed (₹)</option>
                    </select>
                    <input type="number" step="any" min="0" id="ge-priv-room-val" value="{{ $privRoomVal }}" class="pms-h-8-5 pms-w-16 px-2 rounded-2 border pms-border-slate-200 bg-white pms-text-xs font-monospace fw-bold pms-text-slate-900 pms-focus-outline-none pms-focus-border-indigo-500">
                  </div>
                </div>

                <div class="pms-p-2-5 rounded-3 bg-white border pms-border-rose-200-80 pms-space-y-1-5">
                  <div class="d-flex align-items-center justify-content-between">
                    <span class="pms-text-10px fw-bold text-uppercase pms-text-rose-700">Food Discount (POS)</span>
                    <span class="pms-text-9-5px fw-semibold pms-text-rose-500">(editable)</span>
                  </div>
                  <div class="d-flex align-items-center pms-gap-1-5">
                    <select id="ge-food-discount" class="pms-h-8-5 pms-flex-1 pms-min-w-0 px-2 rounded-2 border pms-border-slate-200 bg-white pms-text-11px fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-border-rose-500">
                      <option value="percentage" {{ $privFoodType === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                      <option value="amount" {{ $privFoodType === 'amount' ? 'selected' : '' }}>Fixed (₹)</option>
                    </select>
                    <input type="number" step="any" min="0" id="ge-food-value" value="{{ $privFoodVal }}" class="pms-h-8-5 pms-w-16 px-2 rounded-2 border pms-border-slate-200 bg-white pms-text-xs font-monospace fw-bold pms-text-slate-900 pms-focus-outline-none pms-focus-border-rose-500">
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="bg-white border pms-border-slate-200-90 rounded-4 p-3 shadow-sm d-flex flex-wrap align-items-center justify-content-end pms-gap-2-5">
          <a href="{{ route('frontoffice.guest.view', $guest->id) }}" class="px-3 pms-py-2-5 rounded-3 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 pms-text-xs fw-bold pms-transition-colors">
            Cancel
          </a>
          <button type="submit" id="btn-save-guest-edit" class="pms-px-5 pms-py-2-5 rounded-3 pms-bg-gradient-to-r pms-from-indigo-600 pms-to-indigo-700 pms-hover-from-indigo-700 pms-hover-to-indigo-800 text-white pms-text-xs fw-bold pms-cursor-pointer shadow-sm pms-transition-all d-flex align-items-center pms-gap-1-5">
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
      wrap.classList.add('d-none');
      return;
    }
    wrap.classList.remove('d-none');
    files.forEach(file => {
      const card = document.createElement('div');
      card.className = 'rounded-2 border pms-border-indigo-200 bg-white overflow-hidden shadow-sm';
      if (file.type && file.type.startsWith('image/')) {
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.alt = file.name;
        img.className = 'w-100 pms-h-20 pms-object-cover border-bottom pms-border-slate-100';
        card.appendChild(img);
      } else {
        const iconBox = document.createElement('div');
        iconBox.className = 'w-100 pms-h-20 d-flex align-items-center justify-content-center pms-bg-slate-50 border-bottom pms-border-slate-100 pms-text-rose-500 pms-text-xl';
        iconBox.innerHTML = '<i class="fa-solid fa-file-pdf"></i>';
        card.appendChild(iconBox);
      }
      const lbl = document.createElement('div');
      lbl.className = 'px-2 py-1 pms-text-10px fw-semibold pms-text-slate-700 text-truncate';
      lbl.textContent = file.name;
      card.appendChild(lbl);
      wrap.appendChild(card);
    });
  }

  function onEditPrivilegeToggle(checked) {
    const wrap = document.getElementById('ge-privilege-wrap');
    if (wrap) wrap.classList.toggle('d-none', !checked);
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
    if (wrap) wrap.classList.toggle('d-none', val !== 'new');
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
