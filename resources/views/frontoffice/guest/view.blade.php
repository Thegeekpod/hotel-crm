@extends('frontoffice.layouts.app')

@section('title', 'Guest Dossier - ' . ($guest['guest_name'] ?? 'Guest'))

@section('content')
@php
  $isLocked = !empty($guest['is_locked']);
  $balance = (float)($guest['balance'] ?? 0);
  $allRooms = $guest['all_rooms'] ?? [];
  $docs = $guest['documents'] ?? [];
  $company = $guest['company'] ?? null;
@endphp

<style>
  @media print {
    header, nav, .pms-topbar, .pms-subheader, .no-print {
      display: none !important;
    }
    body, main, .pms-main-viewport, .pms-page-container {
      background: #fff !important;
      padding: 0 !important;
      margin: 0 !important;
    }
  }
</style>

<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 d-flex flex-column gap-3 pms-page-container">

    @if(session('error'))
      <div class="pms-bg-rose-50 border pms-border-rose-200 pms-text-rose-800 px-3 pms-py-3 rounded-3 pms-text-xs fw-semibold">
        {{ session('error') }}
      </div>
    @endif

    <!-- Header -->
    <div class="bg-white border pms-border-slate-200 rounded-3 p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between pms-gap-3">
      <div class="d-flex align-items-center pms-gap-3 pms-flex-1 pms-min-w-0">
        <a href="{{ route('frontoffice.guest') }}" class="no-print pms-w-9 pms-h-9 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center pms-transition-colors flex-shrink-0" title="Back to Guest CRM">
          <i class="fa-solid fa-arrow-left pms-text-xs"></i>
        </a>
        <div class="pms-min-w-0 pms-flex-1">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="pms-text-base pms-sm-text-lg fw-bold pms-text-slate-900 m-0">{{ $guest['guest_name'] ?? 'Guest' }}</h1>
            <span class="px-2 pms-py-0-5 rounded-1 pms-bg-slate-100 border pms-border-slate-200 pms-text-slate-700 pms-text-11px font-monospace fw-semibold flex-shrink-0">{{ $guest['reserve_id'] ?? '-' }}</span>
            @if(!empty($guest['folio_number']) && $guest['folio_number'] !== '-')
              <span class="px-2 pms-py-0-5 rounded-1 pms-bg-slate-100 border pms-border-slate-200 pms-text-slate-600 pms-text-11px font-monospace flex-shrink-0">{{ $guest['folio_number'] }}</span>
            @endif
            <span class="px-2 pms-py-0-5 rounded-1 pms-bg-slate-800 text-white pms-text-11px fw-semibold text-uppercase flex-shrink-0">{{ $guest['status'] ?? 'Confirmed' }}</span>
          </div>
          <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5 m-0">
            {{ $guest['registration_type'] ?? 'Regular' }} &bull; {{ $guest['reservation_mode'] ?? 'Front Desk' }} &bull; Registered: {{ $guest['created_at_fmt'] ?? '-' }}
          </p>
        </div>
      </div>

      <div class="no-print d-flex align-items-center pms-gap-1-5 flex-wrap flex-shrink-0">
        <a href="{{ route('frontoffice.guest.edit', $guest['id']) }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 pms-bg-slate-800 pms-hover-bg-slate-900 text-white pms-text-xs fw-semibold pms-transition-colors">
          <i class="fa-solid fa-pen-to-square"></i>
          <span>Edit Guest</span>
        </a>
        <a href="{{ route('frontoffice.guest') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 bg-white pms-hover-bg-slate-50 border pms-border-slate-200 pms-text-slate-700 pms-text-xs fw-semibold pms-transition-colors">
          <span>Back</span>
        </a>
      </div>
    </div>

    <!-- Main 2-Column Content -->
    <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-12 gap-3 align-items-start">

      <!-- Left Column (7 Cols) -->
      <div class="pms-lg-col-span-7 pms-space-y-4">

        <!-- 1. Primary Guest & Identity Details -->
        <div class="bg-white border pms-border-slate-200 rounded-3 p-3 pms-sm-p-5">
          <h2 class="pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pms-pb-2-5 pms-mb-3 border-bottom pms-border-slate-100">
            Guest &amp; Identity Details
          </h2>
          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-md-grid-cols-3 pms-gap-3 pms-text-xs">
            <div>
              <div class="pms-text-11px pms-text-slate-400">Full Name</div>
              <div class="fw-semibold pms-text-slate-800 pms-mt-0-5">{{ $guest['guest_name'] ?? '-' }}</div>
            </div>
            <div>
              <div class="pms-text-11px pms-text-slate-400">Mobile / Phone</div>
              <div class="font-monospace fw-semibold pms-text-slate-800 pms-mt-0-5">{{ $guest['mobile'] ?? 'N/A' }}</div>
            </div>
            <div>
              <div class="pms-text-11px pms-text-slate-400">Email</div>
              <div class="fw-medium pms-text-slate-700 pms-mt-0-5 text-break">{{ $guest['email'] ?? 'N/A' }}</div>
            </div>
            <div>
              <div class="pms-text-11px pms-text-slate-400">City</div>
              <div class="fw-medium pms-text-slate-700 pms-mt-0-5">{{ $guest['city'] ?? 'N/A' }}</div>
            </div>
            <div class="pms-sm-col-span-2">
              <div class="pms-text-11px pms-text-slate-400">Address</div>
              <div class="fw-medium pms-text-slate-700 pms-mt-0-5">{{ $guest['guest_address'] ?? 'N/A' }}</div>
            </div>
            <div>
              <div class="pms-text-11px pms-text-slate-400">Nationality</div>
              <div class="fw-medium pms-text-slate-700 pms-mt-0-5">{{ $guest['nationality'] ?? 'Indian' }}</div>
            </div>
            <div>
              <div class="pms-text-11px pms-text-slate-400">ID Card Type</div>
              <div class="fw-medium pms-text-slate-700 pms-mt-0-5">{{ $guest['id_card_type'] ?? 'ID Proof' }}</div>
            </div>
            <div>
              <div class="pms-text-11px pms-text-slate-400">ID Card Number</div>
              <div class="font-monospace fw-semibold pms-text-slate-800 pms-mt-0-5">{{ $guest['id_card_number'] ?? 'N/A' }}</div>
            </div>
            <div>
              <div class="pms-text-11px pms-text-slate-400">Privilege Card</div>
              <div class="font-monospace fw-semibold pms-text-slate-800 pms-mt-0-5">
                @if(!empty($guest['has_privilege_card']))
                  <span class="pms-text-emerald-700 fw-bold">Yes ({{ $guest['privilege_card_no'] ?: 'Active' }})</span>
                  @if(($guest['food_value'] ?? 0) > 0)
                    <div class="pms-text-10-5px pms-text-emerald-600 pms-font-sans pms-mt-0-5">
                      Food Discount: {{ ($guest['food_discount'] ?? 'percentage') === 'amount' ? '₹ ' . number_format($guest['food_value'], 0) : $guest['food_value'] . '%' }}
                    </div>
                  @endif
                @else
                  No
                @endif
              </div>
            </div>
          </div>
        </div>

        <!-- 2. Stay, Plan & Assigned Rooms -->
        <div class="bg-white border pms-border-slate-200 rounded-3 p-3 pms-sm-p-5">
          <h2 class="pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pms-pb-2-5 pms-mb-3 border-bottom pms-border-slate-100">
            Stay &amp; Room Assignment
          </h2>
          <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-4 pms-gap-3 pms-text-xs mb-3">
            <div>
              <div class="pms-text-11px pms-text-slate-400">Check-In</div>
              <div class="font-monospace fw-semibold pms-text-slate-800 pms-mt-0-5">{{ $guest['reserve_date'] ?? '-' }}</div>
              <div class="pms-text-11px pms-text-slate-500">{{ $guest['reserve_time'] ?? '' }}</div>
            </div>
            <div>
              <div class="pms-text-11px pms-text-slate-400">Check-Out</div>
              <div class="font-monospace fw-semibold pms-text-slate-800 pms-mt-0-5">{{ $guest['checkout_date'] ?? '-' }}</div>
              <div class="pms-text-11px pms-text-slate-500">{{ $guest['checkout_time'] ?? '' }}</div>
            </div>
            <div>
              <div class="pms-text-11px pms-text-slate-400">Total Nights</div>
              <div class="font-monospace fw-semibold pms-text-slate-800 pms-mt-0-5">{{ $guest['total_nights'] ?? 1 }} Night(s)</div>
            </div>
            <div>
              <div class="pms-text-11px pms-text-slate-400">Meal Plan</div>
              <div class="fw-semibold pms-text-slate-800 pms-mt-0-5">{{ $guest['plan_name'] ?? 'EP' }}</div>
              @if(($guest['plan_price'] ?? 0) > 0)
                <div class="pms-text-11px pms-text-slate-500 font-monospace">₹ {{ number_format($guest['plan_price'], 2) }}</div>
              @endif
            </div>
          </div>

          @if(count($allRooms) > 0)
            <div class="overflow-x-auto border pms-border-slate-200 rounded-2">
              <table class="w-100 text-start pms-border-collapse pms-text-xs">
                <thead>
                  <tr class="pms-bg-slate-50 border-bottom pms-border-slate-200 pms-text-11px fw-bold text-uppercase pms-text-slate-500">
                    <th class="py-2 pms-px-3">#</th>
                    <th class="py-2 pms-px-3">Room</th>
                    <th class="py-2 pms-px-3">Category &amp; Bedding</th>
                    <th class="py-2 pms-px-3">Check-In</th>
                    <th class="py-2 pms-px-3">Check-Out</th>
                    <th class="py-2 pms-px-3">Occupant</th>
                    <th class="py-2 pms-px-3">Status</th>
                  </tr>
                </thead>
                <tbody class="pms-divide-y pms-divide-slate-100">
                  @foreach($allRooms as $rm)
                    <tr>
                      <td class="py-2 pms-px-3 font-monospace pms-text-slate-400">{{ $loop->iteration }}</td>
                      <td class="py-2 pms-px-3 font-monospace fw-bold pms-text-slate-900 text-nowrap">{{ $rm['room_number'] }} (F{{ $rm['floor'] }})</td>
                      <td class="py-2 pms-px-3">{{ $rm['category'] }} &bull; {{ $rm['bedding'] }}</td>
                      <td class="py-2 pms-px-3 text-nowrap">
                        <div class="font-monospace fw-semibold pms-text-emerald-700">{{ $rm['checkin_date'] ?? ($guest['reserve_date'] ?? '-') }}</div>
                        @if(!empty($rm['checkin_time'] ?? ($guest['reserve_time'] ?? '')))
                          <div class="pms-text-10-5px pms-text-slate-400 font-monospace">{{ $rm['checkin_time'] ?? ($guest['reserve_time'] ?? '') }}</div>
                        @endif
                      </td>
                      <td class="py-2 pms-px-3 text-nowrap">
                        <div class="font-monospace fw-semibold pms-text-rose-700">{{ $rm['checkout_date'] ?? ($guest['checkout_date'] ?? '-') }}</div>
                        @if(!empty($rm['checkout_time'] ?? ($guest['checkout_time'] ?? '')))
                          <div class="pms-text-10-5px pms-text-slate-400 font-monospace">{{ $rm['checkout_time'] ?? ($guest['checkout_time'] ?? '') }}</div>
                        @endif
                      </td>
                      <td class="py-2 pms-px-3">
                        <div class="fw-semibold pms-text-slate-800">{{ $rm['occupant_name'] }}</div>
                        <div class="pms-text-11px pms-text-slate-500 font-monospace">{{ $rm['occupant_phone'] }}</div>
                      </td>
                      <td class="py-2 pms-px-3 text-nowrap">
                        <span class="px-2 pms-py-0-5 rounded-1 pms-bg-slate-100 border pms-border-slate-200 pms-text-11px fw-semibold">{{ $rm['status'] }}</span>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif

          @if(!empty($guest['remarks']))
            <div class="pms-mt-3 pms-p-3 rounded-2 pms-bg-slate-50 border pms-border-slate-200 pms-text-xs pms-text-slate-600">
              <span class="fw-bold pms-text-slate-700">Remarks:</span> {{ $guest['remarks'] }}
            </div>
          @endif
        </div>

        <!-- 3. Corporate / Company & GST Details (if any) -->
        @php
          $hasGstOrComp = $company || !empty($guest['has_gst']) || !empty($guest['company_name']) || !empty($guest['company_gst']) || !empty($guest['new_company_name']) || !empty($guest['new_company_gstin']);
          $dispCompName = !empty($company['name']) ? $company['name'] : (!empty($guest['new_company_name']) ? $guest['new_company_name'] : (!empty($guest['company_name']) ? $guest['company_name'] : '-'));
          $dispCompGstin = !empty($company['gstin']) ? $company['gstin'] : (!empty($guest['new_company_gstin']) ? $guest['new_company_gstin'] : (!empty($guest['company_gst']) ? $guest['company_gst'] : 'N/A'));
          $dispCompAddr = !empty($guest['new_company_address']) ? $guest['new_company_address'] : (!empty($guest['company_address']) ? $guest['company_address'] : ($company['address'] ?? ''));
          $dispCompPhone = !empty($guest['new_company_phone']) ? $guest['new_company_phone'] : ($company['phone'] ?? '');
        @endphp
        @if($hasGstOrComp)
          <div class="bg-white border pms-border-slate-200 rounded-3 p-3 pms-sm-p-5">
            <h2 class="pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pms-pb-2-5 pms-mb-3 border-bottom pms-border-slate-100">
              Corporate / Company &amp; GST Details
            </h2>
            <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-3 pms-gap-3 pms-text-xs">
              <div>
                <div class="pms-text-11px pms-text-slate-400">Company / Business Name</div>
                <div class="fw-semibold pms-text-slate-800 pms-mt-0-5">{{ $dispCompName ?: '-' }}</div>
              </div>
              <div>
                <div class="pms-text-11px pms-text-slate-400">GSTIN</div>
                <div class="font-monospace fw-semibold pms-text-slate-800 pms-mt-0-5">{{ $dispCompGstin ?: 'N/A' }}</div>
              </div>
              @if($company)
                <div>
                  <div class="pms-text-11px pms-text-slate-400">Corporate Discount</div>
                  <div class="font-monospace fw-semibold pms-text-slate-800 pms-mt-0-5">
                    {{ !empty($company['discount_value']) ? ($company['discount_value'] . ($company['discount_type'] === 'percentage' ? '%' : ' ₹')) : 'None' }}
                  </div>
                </div>
              @elseif(!empty($dispCompPhone))
                <div>
                  <div class="pms-text-11px pms-text-slate-400">Company Phone</div>
                  <div class="font-monospace fw-semibold pms-text-slate-800 pms-mt-0-5">{{ $dispCompPhone }}</div>
                </div>
              @endif
              @if(!empty($dispCompAddr))
                <div class="pms-sm-col-span-3">
                  <div class="pms-text-11px pms-text-slate-400">Business / Company Address</div>
                  <div class="fw-medium pms-text-slate-700 pms-mt-0-5">{{ $dispCompAddr }}</div>
                </div>
              @endif
            </div>
          </div>
        @endif

        <!-- 4. Uploaded ID Proof & Documents -->
        <div class="bg-white border pms-border-slate-200 rounded-3 p-3 pms-sm-p-5">
          <div class="d-flex align-items-center justify-content-between gap-2 pms-pb-2-5 pms-mb-3 border-bottom pms-border-slate-100">
            <h2 class="pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider m-0">
              Uploaded ID Proof &amp; Documents ({{ count($docs) }})
            </h2>
            <a href="{{ route('frontoffice.guest.edit', ['id' => $guest['id'], 'back' => url()->full()]) }}" class="pms-text-11px fw-bold pms-text-indigo-600 pms-hover-underline text-decoration-none">
              <i class="fa-solid fa-cloud-arrow-up me-1"></i> Upload / Manage
            </a>
          </div>
          @if(!empty($docs) && count($docs) > 0)
            <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-gap-3">
              @foreach($docs as $idx => $doc)
                @php
                  $docPath = is_array($doc) ? ($doc['path'] ?? ($doc['url'] ?? '')) : $doc;
                  $docClean = ltrim((string)$docPath, '/');
                  $docLabel = is_array($doc) ? ($doc['label'] ?? ('Document #' . ($idx + 1))) : ('Document #' . ($idx + 1));
                  $docUrl = str_starts_with($docPath, 'http')
                    ? $docPath
                    : ((str_starts_with($docClean, 'uploads/') || file_exists(public_path($docClean)))
                        ? asset($docClean)
                        : asset('storage/' . $docClean));
                  $isImage = preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $docPath);
                @endphp
                <a href="{{ $docUrl }}" target="_blank" class="d-block rounded-2 border pms-border-slate-200 pms-bg-slate-50 pms-hover-bg-slate-100 overflow-hidden pms-transition-colors text-decoration-none">
                  @if($isImage)
                    <img src="{{ $docUrl }}" alt="{{ $docLabel }}" class="w-100 pms-h-24 pms-object-cover border-bottom pms-border-slate-200 bg-white">
                  @else
                    <div class="w-100 pms-h-24 d-flex align-items-center justify-content-center bg-white border-bottom pms-border-slate-200 pms-text-rose-500 pms-text-2xl">
                      <i class="fa-solid fa-file-pdf"></i>
                    </div>
                  @endif
                  <div class="p-2 pms-text-11px fw-semibold pms-text-slate-700 text-truncate">
                    {{ $docLabel }}
                  </div>
                </a>
              @endforeach
            </div>
          @else
            <div class="pms-text-xs pms-text-slate-400 pms-py-3 text-center">
              No ID proof document uploaded yet.
            </div>
          @endif
        </div>

      </div>

      <!-- Right Column (5 Cols): Financials & Actions -->
      <div class="pms-lg-col-span-5 pms-space-y-4">

        <div class="bg-white border pms-border-slate-200 rounded-3 p-3 pms-sm-p-5 pms-text-xs pms-space-y-2-5">
          <h2 class="pms-text-xs fw-bold pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pms-pb-2-5 border-bottom pms-border-slate-100">
            Financial &amp; Payment Summary
          </h2>
          <div class="d-flex justify-content-between pms-text-slate-600">
            <span>Room Rate / Night</span>
            <span class="font-monospace fw-semibold pms-text-slate-800">₹ {{ number_format($guest['room_rate'] ?? 0, 2) }}</span>
          </div>
          <div class="d-flex justify-content-between pms-text-slate-600">
            <span>Total Stay Amount</span>
            <span class="font-monospace fw-semibold pms-text-slate-800">₹ {{ number_format($guest['total_amount'] ?? 0, 2) }}</span>
          </div>
          @if(($guest['discount_amount'] ?? 0) > 0)
            <div class="d-flex justify-content-between pms-text-slate-600">
              <span>Discount ({{ $guest['discount_percentage'] ?? 0 }}%)</span>
              <span class="font-monospace fw-semibold pms-text-slate-800">- ₹ {{ number_format($guest['discount_amount'], 2) }}</span>
            </div>
          @endif
          <div class="d-flex justify-content-between pms-text-slate-600">
            <span>GST ({{ $guest['gst_percentage'] ?? 0 }}% {{ $guest['gst_type'] ?? 'exclusive' }})</span>
            <span class="font-monospace fw-semibold pms-text-slate-800">₹ {{ number_format($guest['gst_amount'] ?? 0, 2) }}</span>
          </div>
          <div class="d-flex justify-content-between pt-2 border-top pms-border-slate-200 fw-bold pms-text-slate-900 pms-text-sm">
            <span>Net Payable</span>
            <span class="font-monospace">₹ {{ number_format($guest['payable_amount'] ?? 0, 2) }}</span>
          </div>
          <div class="d-flex justify-content-between pms-text-slate-600">
            <span>Advance Paid</span>
            <span class="font-monospace fw-semibold pms-text-slate-800">₹ {{ number_format($guest['advance_amount'] ?? 0, 2) }}</span>
          </div>
          <div class="d-flex justify-content-between pms-text-slate-600">
            <span>Settlement Paid</span>
            <span class="font-monospace fw-semibold pms-text-slate-800">₹ {{ number_format($guest['settlement_paid'] ?? 0, 2) }}</span>
          </div>
          <div class="d-flex justify-content-between pt-2 border-top pms-border-slate-200 fw-bold pms-text-sm {{ $balance > 0.01 ? 'pms-text-slate-900' : 'pms-text-slate-600' }}">
            <span>Balance Due</span>
            <span class="font-monospace">₹ {{ number_format($balance, 2) }}</span>
          </div>
          <div class="pt-2 border-top pms-border-slate-100 pms-text-11px pms-text-slate-500">
            <div>Payment Mode: <strong class="pms-text-slate-700">{{ $guest['payment_mode'] ?? 'Cash / Direct' }}</strong></div>
            @if(!empty($guest['payment_remarks']) && $guest['payment_remarks'] !== 'None')
              <div class="pms-mt-0-5">Note: {{ $guest['payment_remarks'] }}</div>
            @endif
          </div>
        </div>

      </div>

    </div>

  </div>
</main>
@endsection
