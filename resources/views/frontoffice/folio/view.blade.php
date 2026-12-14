@extends('frontoffice.layouts.app')

@section('title', 'Settlement Dossier - ' . ($folio['reserve_id'] ?? 'Folio'))

@section('content')
@php
  $pg = $folio['primary_guest'] ?? [];
  $rooms = $folio['rooms'] ?? [];
  $orders = $folio['room_service_orders'] ?? [];
  $extraServices = array_values(array_filter($orders, fn($o) => ($o['order_type'] ?? '') === 'extra_service' && ($o['order_status'] ?? '') !== 'Cancelled'));
  $foodOrders = array_values(array_filter($orders, fn($o) => ($o['order_type'] ?? '') !== 'extra_service' && ($o['order_status'] ?? '') !== 'Cancelled'));
  $settlements = $folio['settlements_history'] ?? [];
  $transfers = $folio['room_transfers'] ?? [];

  $netBalance = round((float)($folio['balance'] ?? 0), 0);
  $roomDue = round((float)($folio['room_balance'] ?? 0), 0);
  $foodDue = round((float)($folio['food_balance'] ?? 0), 0);
  $extraDue = round((float)($folio['extra_services_balance'] ?? 0), 0);
  $isCheckedOut = ($folio['status'] ?? '') === 'Checked Out';
  $isSettled = $netBalance <= 0.01 || ($folio['status'] ?? '') === 'Settlement Done';
  $gstPct = (float)($folio['gst_percentage'] ?? 0);
  $gstAmt = (float)($folio['gst_amount'] ?? 0);
@endphp

<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 d-flex flex-column gap-3 pms-page-container">

    <!-- Top Header -->
    @php
      $backUrl = request('back') === 'checkout' ? route('frontoffice.checkout') : route('frontoffice.folio');
      $backLabel = request('back') === 'checkout' ? 'Back to Checkout' : 'Back to Settlements';
    @endphp
    <div class="bg-white border pms-border-slate-200 rounded-3 p-3 d-flex flex-column pms-gap-3">
      <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between pms-gap-3">
        <div class="d-flex align-items-center pms-gap-3 pms-flex-1 pms-min-w-0">
          <a href="{{ $backUrl }}" class="pms-w-9 pms-h-9 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center pms-transition-colors flex-shrink-0" title="{{ $backLabel }}">
            <i class="fa-solid fa-arrow-left pms-text-xs"></i>
          </a>
          <div class="pms-min-w-0 pms-flex-1">
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <h1 class="pms-text-base pms-sm-text-lg fw-bold pms-text-slate-900 m-0">{{ $pg['name'] ?? 'Guest' }}</h1>
              <span class="px-2 pms-py-0-5 rounded-1 pms-bg-slate-100 border pms-border-slate-200 pms-text-slate-700 pms-text-11px font-monospace fw-semibold flex-shrink-0">{{ $folio['reserve_id'] }}</span>
              <span class="px-2 pms-py-0-5 rounded-1 pms-bg-slate-100 border pms-border-slate-200 pms-text-slate-600 pms-text-11px font-monospace flex-shrink-0">{{ $folio['settle_number'] }}</span>
              <span class="px-2 pms-py-0-5 rounded-1 pms-bg-slate-800 text-white pms-text-11px fw-semibold text-uppercase flex-shrink-0">{{ $folio['status'] }}</span>
            </div>
            <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5 m-0">
              {{ $folio['registration_type'] ?? 'Regular' }} &bull; Check-In: {{ $folio['checkin_date_fmt'] }} &bull; Check-Out: {{ $folio['checkout_date_fmt'] }} ({{ $folio['total_nights'] }} Night{{ $folio['total_nights'] > 1 ? 's' : '' }})
            </p>
          </div>
        </div>

        <div class="d-flex align-items-center pms-gap-1-5 flex-wrap flex-shrink-0">
          <button type="button" id="fv-generate-bill-btn" onclick="openFvBillGeneratorModal()" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 pms-bg-indigo-600 pms-hover-bg-indigo-700 border pms-border-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-transition-colors pms-cursor-pointer" title="Generate Pre-Settlement Bill & Issue Sequential Invoice Numbers">
            <i class="fa-solid fa-file-invoice"></i>
            <span>{{ !empty($folio['generated_invoices']) ? 'Generated Invoices (' . count($folio['generated_invoices']) . ')' : 'Generate Bill' }}</span>
          </button>

          <!-- Print Bill Dropdown (Combined / Room / Food / Extra Services) -->
          <div id="fv-print-bill-dropdown-wrap" style="position:relative; display:inline-block;">
            <button type="button" id="fv-print-bill-btn" onclick="toggleFvPrintBillMenu(event)" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 bg-white pms-hover-bg-slate-50 border pms-border-slate-300 pms-text-slate-700 pms-text-xs fw-bold shadow-sm pms-transition-colors pms-cursor-pointer">
              <i class="fa-solid fa-print pms-text-indigo-600"></i>
              <span>Print Bill</span>
              <i class="fa-solid fa-chevron-down pms-text-10px pms-text-slate-400"></i>
            </button>
            <div id="fv-print-bill-menu" class="d-none" style="position:absolute; right:0; top:calc(100% + 6px); min-width:190px; background:#ffffff; border:1px solid #cbd5e1; border-radius:12px; box-shadow:0 12px 28px -6px rgba(15,23,42,0.18); padding:6px; z-index:90;">
              <button type="button" onclick="closeFvPrintBillMenu(); printViewPageBill('combined');" style="width:100%; display:flex; align-items:center; gap:8px; padding:8px 10px; border-radius:8px; border:0; background:transparent; text-align:left; font-size:12px; font-weight:700; color:#1e293b; cursor:pointer;" onmouseover="this.style.background='#eef2ff'" onmouseout="this.style.background='transparent'">
                <i class="fa-solid fa-receipt pms-text-indigo-600 pms-w-4 text-center"></i>
                <span>Combined Bill</span>
              </button>
              <button type="button" onclick="closeFvPrintBillMenu(); printViewPageBill('room');" style="width:100%; display:flex; align-items:center; gap:8px; padding:8px 10px; border-radius:8px; border:0; background:transparent; text-align:left; font-size:12px; font-weight:700; color:#1e293b; cursor:pointer;" onmouseover="this.style.background='#e0f2fe'" onmouseout="this.style.background='transparent'">
                <i class="fa-solid fa-bed pms-text-sky-600 pms-w-4 text-center"></i>
                <span>Room Bill</span>
              </button>
              <button type="button" onclick="closeFvPrintBillMenu(); printViewPageBill('food');" style="width:100%; display:flex; align-items:center; gap:8px; padding:8px 10px; border-radius:8px; border:0; background:transparent; text-align:left; font-size:12px; font-weight:700; color:#1e293b; cursor:pointer;" onmouseover="this.style.background='#fef3c7'" onmouseout="this.style.background='transparent'">
                <i class="fa-solid fa-utensils pms-text-amber-600 pms-w-4 text-center"></i>
                <span>Food Bill</span>
              </button>
              <button type="button" onclick="closeFvPrintBillMenu(); printViewPageBill('extra');" style="width:100%; display:flex; align-items:center; gap:8px; padding:8px 10px; border-radius:8px; border:0; background:transparent; text-align:left; font-size:12px; font-weight:700; color:#1e293b; cursor:pointer;" onmouseover="this.style.background='#ecfdf5'" onmouseout="this.style.background='transparent'">
                <i class="fa-solid fa-bell-concierge pms-text-emerald-600 pms-w-4 text-center"></i>
                <span>Extra Services</span>
              </button>
            </div>
          </div>
          @if(!empty($pg['id']))
            <a href="{{ route('frontoffice.guest.edit', ['id' => $pg['id'], 'back' => url()->full()]) }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-1-5 rounded-2 pms-bg-blue-50 pms-hover-bg-blue-100 border pms-border-blue-200 pms-text-blue-700 pms-text-xs fw-semibold pms-transition-colors">
              <i class="fa-solid fa-user-pen pms-text-blue-600"></i>
              <span>Edit Guest</span>
            </a>
          @endif
          @if(!$isCheckedOut && ($folio['status'] ?? '') !== 'Cancelled')
            <a href="{{ route('frontoffice.folio.swipe', $folio['id']) }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-1-5 rounded-2 bg-white pms-hover-bg-slate-50 border pms-border-slate-200 pms-text-slate-700 pms-text-xs fw-semibold pms-transition-colors">
              <i class="fa-solid fa-arrow-right-arrow-left pms-text-slate-400"></i>
              <span>Swipe Room</span>
            </a>
            <a href="{{ route('frontoffice.folio.extend-stay', ['id' => $folio['id'], 'back' => request('back', 'folio')]) }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 pms-bg-slate-800 pms-hover-bg-slate-900 text-white pms-text-xs fw-semibold pms-transition-colors">
              <i class="fa-solid fa-calendar-plus"></i>
              <span>Extend Stay</span>
            </a>
          @endif
        </div>
      </div>
    </div>

    <!-- Main 2-Column Content -->
    <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-12 gap-3 align-items-start">

      <!-- LEFT COLUMN (7 Cols): Guest, Rooms, Room Services, POS Food, History -->
      <div class="pms-lg-col-span-7 pms-space-y-4">

        <!-- Guest Info -->
        <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm">
          <h2 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pms-pb-2-5 pms-mb-3 border-bottom pms-border-slate-100 d-flex align-items-center gap-2">
            <i class="fa-solid fa-user-tie pms-text-indigo-600"></i> Primary Guest &amp; Stay Info
          </h2>
          <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-gap-3 pms-text-xs">
            <div>
              <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Mobile</div>
              <div class="font-monospace fw-bold pms-text-slate-800 pms-mt-0-5">{{ $pg['mobile'] ?? 'N/A' }}</div>
            </div>
            <div>
              <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">City / Address</div>
              <div class="fw-semibold pms-text-slate-700 pms-mt-0-5 text-truncate">{{ $pg['city'] ?? ($pg['address'] ?? 'N/A') }}</div>
            </div>
            <div>
              <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">ID Proof</div>
              <div class="fw-semibold pms-text-slate-700 pms-mt-0-5 text-truncate">{{ $pg['id_card_type'] ?? 'ID' }}: {{ $pg['id_card_number'] ?? 'N/A' }}</div>
            </div>
            <div>
              <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Meal Plan</div>
              <div class="fw-bold pms-text-indigo-700 pms-mt-0-5">{{ $folio['plan_name'] ?? 'Room Only (EP)' }}</div>
            </div>
            <div>
              <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Check-In</div>
              <div class="font-monospace fw-bold pms-text-emerald-700 pms-mt-0-5">{{ $folio['checkin_date_fmt'] }} <span class="pms-text-10px pms-text-slate-400">{{ $folio['checkin_time_fmt'] }}</span></div>
            </div>
            <div>
              <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase">Check-Out</div>
              <div class="font-monospace fw-bold pms-text-rose-700 pms-mt-0-5">{{ $folio['checkout_date_fmt'] }} <span class="pms-text-10px pms-text-slate-400">{{ $folio['checkout_time_fmt'] }}</span></div>
            </div>
          </div>

          @if(!empty($folio['company']))
            <div class="pms-mt-3 pms-p-2-5 rounded-3 pms-bg-indigo-50 border pms-border-indigo-200 d-flex flex-wrap align-items-center justify-content-between gap-2 pms-text-xs">
              <span class="fw-bold pms-text-indigo-800"><i class="fa-solid fa-building pms-mr-1-5"></i>{{ $folio['company']['name'] }}</span>
              <span class="font-monospace fw-bold pms-text-indigo-900">GSTIN: {{ $folio['company']['gstin'] ?? 'N/A' }}</span>
            </div>
          @endif
        </div>

        <!-- Rooms & Occupants -->
        <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm">
          <div class="d-flex align-items-center justify-content-between pms-pb-2-5 pms-mb-3 border-bottom pms-border-slate-100">
            <h2 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 d-flex align-items-center gap-2">
              <i class="fa-solid fa-bed pms-text-indigo-600"></i> Rooms &amp; Occupants ({{ count($rooms) }})
            </h2>
            @if(!$isCheckedOut && count($rooms) > 0)
              <a href="{{ route('frontoffice.folio.swipe', $folio['id']) }}" class="pms-text-xs fw-bold pms-text-indigo-600 pms-hover-underline">
                <i class="fa-solid fa-arrow-right-arrow-left me-1"></i>Swipe Room
              </a>
            @endif
          </div>
          <div class="pms-space-y-2-5">
            @forelse($rooms as $rm)
              <div class="pms-p-3 rounded-3 pms-bg-slate-50 border pms-border-slate-200-80 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
                <div>
                  <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="pms-px-2-5 pms-py-0-5 rounded-2 pms-bg-indigo-600 text-white font-monospace fw-bolder pms-text-xs">R{{ $rm['room_number'] }}</span>
                    <span class="pms-text-xs fw-bold pms-text-slate-800">{{ $rm['category'] }}</span>
                    <span class="pms-text-11px pms-text-slate-500">Floor {{ $rm['floor'] }} &bull; {{ $rm['bedding'] ?? '' }}</span>
                  </div>
                  @if(!empty($rm['occupants']))
                    <div class="mt-2 d-flex flex-wrap pms-gap-1-5">
                      @foreach($rm['occupants'] as $occ)
                        <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 bg-white border pms-border-slate-200 pms-text-slate-700 pms-text-11px fw-semibold">
                          <i class="fa-solid fa-user pms-text-indigo-400 pms-text-9px"></i> {{ $occ['name'] }}
                        </span>
                      @endforeach
                    </div>
                  @endif
                </div>
                <div class="text-start text-sm-end flex-shrink-0">
                  <div class="font-monospace fw-bolder pms-text-xs pms-text-slate-800">₹ {{ number_format($rm['rate'] ?? 0, 2) }}<span class="pms-text-10px fw-normal pms-text-slate-500">/night</span></div>
                  <div class="pms-text-10px fw-bold {{ !empty($rm['is_checked_out']) ? 'pms-text-slate-400' : 'pms-text-emerald-600' }}">{{ !empty($rm['is_checked_out']) ? 'Checked Out' : 'Active' }}</div>
                </div>
              </div>
            @empty
              <div class="pms-text-xs pms-text-slate-400 fst-italic py-2">No rooms assigned yet.</div>
            @endforelse
          </div>
        </div>

        <!-- Room & Extra Services -->
        <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm">
          <div class="d-flex align-items-center justify-content-between pms-pb-2-5 pms-mb-3 border-bottom pms-border-slate-100">
            <h2 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 d-flex align-items-center gap-2">
              <i class="fa-solid fa-bell-concierge pms-text-amber-500"></i> Room &amp; Extra Services ({{ count($extraServices) }})
            </h2>
            <span class="font-monospace pms-text-xs fw-bolder pms-text-slate-800">₹ {{ number_format($folio['total_extra_services_amount'] ?? 0, 2) }}</span>
          </div>
          <div class="pms-space-y-2">
            @forelse($extraServices as $o)
              <div class="pms-p-2-5 rounded-3 pms-bg-slate-50 border pms-border-slate-200-80 d-flex align-items-start justify-content-between gap-2 pms-text-xs">
                <div>
                  <div class="d-flex align-items-center pms-gap-1-5 flex-wrap">
                    <span class="font-monospace fw-bold pms-text-indigo-700">#{{ $o['order_number'] }}</span>
                    <span class="pms-text-10px pms-text-slate-400">{{ $o['date'] }}</span>
                    <span class="pms-px-1-5 pms-py-0-2 rounded-1 pms-text-9px fw-bold {{ ($o['payment_status'] ?? '') === 'Charged to Room Folio' ? 'pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200' : 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200' }}">{{ $o['payment_status'] }}</span>
                  </div>
                  <div class="pms-text-11px pms-text-slate-700 fw-medium pms-mt-0-5">{{ $o['items_summary'] ?? 'Room Service' }}</div>
                </div>
                <div class="font-monospace fw-bolder pms-text-slate-800 flex-shrink-0">₹ {{ number_format($o['total_amount'] ?? 0, 2) }}</div>
              </div>
            @empty
              <div class="pms-text-xs pms-text-slate-400 py-2 text-center">No extra room service charges recorded.</div>
            @endforelse
          </div>
        </div>

        <!-- POS & In-Room Dining Food Orders -->
        <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm">
          <div class="d-flex align-items-center justify-content-between pms-pb-2-5 pms-mb-3 border-bottom pms-border-slate-100">
            <h2 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 d-flex align-items-center gap-2">
              <i class="fa-solid fa-utensils pms-text-emerald-600"></i> POS &amp; Dining Food Orders ({{ count($foodOrders) }})
            </h2>
            <span class="font-monospace pms-text-xs fw-bolder pms-text-slate-800">₹ {{ number_format($folio['total_food_amount'] ?? 0, 2) }}</span>
          </div>
          @if(!empty($folio['food_advance']['has_food_advance']))
            <div class="pms-mb-2-5 pms-p-2-5 rounded-3 pms-bg-emerald-50 border pms-border-emerald-200 pms-text-xs d-flex flex-wrap align-items-center justify-content-between gap-2">
              <span class="fw-bold pms-text-emerald-800">Food Advance: <b>₹ {{ number_format($folio['food_advance']['advance_amount'] ?? 0, 2) }}</b></span>
              <span class="font-monospace pms-text-emerald-700">Used: ₹ {{ number_format($folio['food_advance']['used_from_advance'] ?? 0, 2) }} &bull; Unused Credit: ₹ {{ number_format($folio['food_advance']['unused_advance'] ?? 0, 2) }}</span>
            </div>
          @endif
          <div class="pms-space-y-2">
            @forelse($foodOrders as $o)
              <div class="pms-p-2-5 rounded-3 pms-bg-slate-50 border pms-border-slate-200-80 d-flex align-items-start justify-content-between gap-2 pms-text-xs">
                <div>
                  <div class="d-flex align-items-center pms-gap-1-5 flex-wrap">
                    <span class="font-monospace fw-bold pms-text-emerald-700">#{{ $o['order_number'] }}</span>
                    @if(!empty($o['table_number']))
                      <span class="pms-px-1-5 pms-py-0-2 rounded-1 pms-bg-slate-200 pms-text-slate-700 pms-text-9px fw-bold">Table {{ $o['table_number'] }}</span>
                    @endif
                    <span class="pms-text-10px pms-text-slate-400">{{ $o['date'] }}</span>
                    <span class="pms-px-1-5 pms-py-0-2 rounded-1 pms-text-9px fw-bold {{ ($o['payment_status'] ?? '') === 'Charged to Room Folio' ? 'pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200' : 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200' }}">{{ $o['payment_status'] }}</span>
                  </div>
                  <div class="pms-text-11px pms-text-slate-700 fw-medium pms-mt-0-5">{{ $o['items_summary'] ?? 'POS Order' }}</div>
                </div>
                <div class="font-monospace fw-bolder pms-text-slate-800 flex-shrink-0">₹ {{ number_format($o['total_amount'] ?? 0, 2) }}</div>
              </div>
            @empty
              <div class="pms-text-xs pms-text-slate-400 py-2 text-center">No POS / Dining food orders recorded.</div>
            @endforelse
          </div>
        </div>

        <!-- Settlements & Room Transfer History -->
        @if(count($settlements) > 0 || ($folio['advance_amount'] ?? 0) > 0 || count($transfers) > 0)
          <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm pms-space-y-3">
            <h2 class="pms-text-xs fw-bolder pms-text-slate-700 text-uppercase pms-tracking-wider m-0 pb-2 border-bottom pms-border-slate-100 d-flex align-items-center gap-2">
              <i class="fa-solid fa-clock-rotate-left pms-text-slate-500"></i> Settlements &amp; Payment Receipts
            </h2>
            @if(($folio['advance_amount'] ?? 0) > 0)
              <div class="d-flex align-items-center justify-content-between pms-text-xs pms-py-1-5 border-bottom pms-border-slate-100 gap-2">
                <div>
                  <span class="font-monospace fw-bold pms-text-indigo-800">ADVANCE</span>
                  <span class="pms-text-slate-400 pms-ml-1-5">(Check-In Advance &bull; {{ $folio['checkin_date_fmt'] ?? '' }})</span>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                  <span class="font-monospace fw-bold pms-text-emerald-700">₹ {{ number_format(round($folio['advance_amount'] ?? 0), 0) }}</span>
                  <button type="button"
                          onclick="printPartialPaymentReceipt({ settlement_number: 'ADV-{{ $folio['reserve_id'] }}', payment_mode: 'Advance Deposit', date: '{{ $folio['checkin_date_fmt'] ?? '' }}', paid_amount: {{ round($folio['advance_amount'] ?? 0) }}, remarks: 'Check-In Advance Deposit' })"
                          class="pms-w-7 pms-h-7 rounded-2 pms-bg-slate-100 pms-hover-bg-indigo-600 pms-text-slate-600 pms-hover-text-white d-inline-flex align-items-center justify-content-center pms-transition-colors pms-cursor-pointer"
                          title="Print Receipt for this Payment">
                    <i class="fa-solid fa-print pms-text-11px"></i>
                  </button>
                </div>
              </div>
            @endif
            @foreach($settlements as $s)
              <div class="d-flex align-items-center justify-content-between pms-text-xs pms-py-1-5 border-bottom pms-border-slate-100 pms-last-border-0 gap-2">
                <div>
                  <span class="font-monospace fw-bold pms-text-slate-800">{{ $s['settlement_number'] }}</span>
                  <span class="pms-text-slate-400 pms-ml-1-5">({{ $s['payment_mode'] }} &bull; {{ $s['date'] }})</span>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                  <span class="font-monospace fw-bold pms-text-emerald-700">₹ {{ number_format(round($s['paid_amount'] ?? 0), 0) }}</span>
                  <button type="button"
                          onclick="printPartialPaymentReceipt(@js($s))"
                          class="pms-w-7 pms-h-7 rounded-2 pms-bg-slate-100 pms-hover-bg-indigo-600 pms-text-slate-600 pms-hover-text-white d-inline-flex align-items-center justify-content-center pms-transition-colors pms-cursor-pointer"
                          title="Print Receipt for this Payment">
                    <i class="fa-solid fa-print pms-text-11px"></i>
                  </button>
                </div>
              </div>
            @endforeach
            @foreach($transfers as $t)
              @php
                $tDate = $t['transfer_date'] ?? ($t['date'] ?? 'N/A');
                $fromRm = 'R' . preg_replace('/^r/i', '', trim((string)($t['from_room'] ?? 'N/A')));
                $toRm = 'R' . preg_replace('/^r/i', '', trim((string)($t['to_room'] ?? 'N/A')));
              @endphp
              <div class="pms-text-xs py-1 pms-text-slate-600">
                <i class="fa-solid fa-right-left pms-text-indigo-500 pms-mr-1-5"></i>
                Swapped <b>{{ $fromRm }}</b> &rarr; <b>{{ $toRm }}</b> ({{ $tDate }})
              </div>
            @endforeach
          </div>
        @endif

      </div>

      <!-- RIGHT COLUMN (5 Cols): Generated Invoices + Costing & GST Breakdown + Settlement Form -->
      <div class="pms-lg-col-span-5 pms-space-y-4 pms-lg-sticky pms-lg-top-18">

        <!-- Generated Invoices Card (Pre-Settlement / Settled) -->
        @php
          $genInvs = $folio['generated_invoices'] ?? [];
          $genMode = $folio['bill_generation_mode'] ?? null;
          $genModeLabel = $genMode && isset(\App\Models\FolioInvoice::BILLING_OPTIONS[$genMode])
            ? \App\Models\FolioInvoice::BILLING_OPTIONS[$genMode]['label']
            : null;
        @endphp
        <div id="fv-generated-invoices-card" class="bg-white border {{ !empty($genInvs) ? 'pms-border-indigo-200' : 'pms-border-slate-200-80' }} rounded-4 p-3 shadow-sm pms-space-y-2-5">
          <div class="d-flex align-items-center justify-content-between gap-2 pb-2 border-bottom pms-border-slate-100">
            <div class="d-flex align-items-center gap-2 pms-min-w-0">
              <i class="fa-solid fa-file-invoice pms-text-indigo-600"></i>
              <h2 class="pms-text-xs fw-bolder pms-text-slate-800 text-uppercase pms-tracking-wider m-0 text-truncate">Bill &amp; Invoice Numbers</h2>
            </div>
            <div class="d-flex align-items-center pms-gap-1-5 flex-shrink-0">
              @if($genModeLabel)
                <span id="fv-gen-mode-badge" class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200">{{ $genModeLabel }}</span>
              @else
                <span id="fv-gen-mode-badge" class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200">Not Generated Yet</span>
              @endif
              <button type="button" onclick="openFvBillGeneratorModal()" class="pms-px-2-5 py-1 rounded-2 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-11px fw-bold pms-cursor-pointer">
                {{ !empty($genInvs) ? 'Manage' : 'Generate Bill' }}
              </button>
            </div>
          </div>

          <div id="fv-generated-invoices-body">
            @if(!empty($genInvs))
              <div class="pms-space-y-1-5">
                @foreach($genInvs as $gInv)
                  <div class="d-flex align-items-center justify-content-between gap-2 pms-px-3 py-2 rounded-3 pms-bg-slate-50 border pms-border-slate-200 pms-text-xs">
                    <div class="pms-min-w-0">
                      <div class="font-monospace fw-bolder pms-text-indigo-700">{{ $gInv['invoice_number'] }}</div>
                      <div class="pms-text-10-5px fw-bold pms-text-slate-600 text-truncate">{{ $gInv['category_label'] }}</div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                      <span class="font-monospace fw-bold pms-text-slate-800">₹ {{ number_format(round((float)($gInv['amount'] ?? 0)), 0) }}</span>
                      <button type="button" onclick="printViewPageBill('{{ $gInv['bill_mode'] }}')" class="px-2 py-1 rounded-1 bg-white pms-hover-bg-indigo-50 border pms-border-indigo-200 pms-text-indigo-700 pms-text-10-5px fw-bold pms-cursor-pointer" title="Print Tax Invoice">
                        <i class="fa-solid fa-print"></i>
                      </button>
                    </div>
                  </div>
                @endforeach
              </div>
              @if(((float)($folio['merge_charge_amount'] ?? 0) > 0) || !empty($folio['merge_remarks']))
                <div class="pms-mt-2-5 pms-p-2-5 rounded-3 pms-bg-amber-50-90 border pms-border-amber-200 pms-text-11px pms-text-amber-950 pms-space-y-1">
                  <div class="d-flex align-items-center justify-content-between fw-bold">
                    <span><i class="fa-solid fa-note-sticky pms-text-amber-600 me-1"></i> Internal Charge Record (Hidden on Bill)</span>
                    @if((float)($folio['merge_charge_amount'] ?? 0) > 0)
                      <span class="font-monospace pms-text-amber-800">+ ₹ {{ number_format((float)$folio['merge_charge_amount'], 0) }}</span>
                    @endif
                  </div>
                  @if((float)($folio['merge_charge_amount'] ?? 0) > 0)
                    <div class="pms-text-10px font-monospace pms-text-amber-800">
                      Divided: Room +₹{{ number_format((float)($folio['merge_room_share'] ?? 0), 0) }} &bull; Food +₹{{ number_format((float)($folio['merge_food_share'] ?? 0), 0) }} &bull; Extra +₹{{ number_format((float)($folio['merge_extra_share'] ?? 0), 0) }}
                    </div>
                  @endif
                  @if(!empty($folio['merge_remarks']))
                    <div class="pms-text-11px fw-semibold pms-text-slate-800">
                      <strong>Remarks:</strong> {{ $folio['merge_remarks'] }}
                    </div>
                  @endif
                </div>
              @endif
            @else
              <div class="pms-text-xs pms-text-slate-500 py-1">
                Click <strong>Generate Bill</strong> to choose Split / Combined / Merge format and issue sequential Invoice Number(s) before settlement.
              </div>
            @endif
          </div>
        </div>

        <!-- Costing & GST Breakdown -->
        <div class="bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm pms-space-y-2 pms-text-xs">
          <div class="d-flex align-items-center justify-content-between pms-pb-2-5 mb-2 border-bottom pms-border-slate-100">
            <h2 class="pms-text-xs fw-bolder pms-text-slate-800 text-uppercase pms-tracking-wider m-0 d-flex align-items-center pms-gap-1-5">
              <i class="fa-solid fa-file-invoice-dollar pms-text-indigo-600"></i> Costing &amp; GST Breakdown
            </h2>
            <span class="pms-text-10px fw-bold px-2 pms-py-0-5 rounded-1 pms-bg-slate-100 pms-text-slate-600">GST: {{ $gstPct }}% ({{ ucfirst($folio['gst_type'] ?? 'exclusive') }})</span>
          </div>

          <div class="d-flex justify-content-between pms-text-slate-600">
            <span>Gross Room Tariff ({{ $folio['total_nights'] }} Night{{ $folio['total_nights'] > 1 ? 's' : '' }})</span>
            <span class="font-monospace fw-bold pms-text-slate-800">₹ {{ number_format(round($folio['room_total_amount'] ?? 0), 0) }}</span>
          </div>
          @if(!empty($folio['tariff_segments']) && count($folio['tariff_segments']) > 1)
            @foreach($folio['tariff_segments'] as $seg)
              <div class="d-flex justify-content-between pms-text-10-5px pms-text-slate-500 pms-pl-3">
                <span>• {{ $seg['date_fmt'] }} ({{ $seg['nights'] }} Night{{ $seg['nights'] > 1 ? 's' : '' }} @ ₹{{ number_format($seg['rate'], 0) }})</span>
                <span class="font-monospace fw-semibold pms-text-slate-700">₹ {{ number_format(round($seg['amount']), 0) }}</span>
              </div>
            @endforeach
          @endif
          @if(($folio['plan_price'] ?? 0) > 0)
            <div class="d-flex justify-content-between pms-text-slate-600">
              <span>Meal Plan ({{ $folio['plan_name'] }})</span>
              <span class="font-monospace fw-bold pms-text-slate-800">₹ {{ number_format(round($folio['plan_price']), 0) }}</span>
            </div>
          @endif
          @if(($folio['discount_amount'] ?? 0) > 0)
            <div class="d-flex justify-content-between pms-text-emerald-700">
              <span>Room Discount ({{ ($folio['discount_percentage'] ?? 0) > 0 ? ($folio['discount_percentage'] . '%') : ('₹' . number_format(round($folio['discount_amount']), 0)) }})</span>
              <span class="font-monospace fw-bold">- ₹ {{ number_format(round($folio['discount_amount']), 0) }}</span>
            </div>
          @endif
          <div class="d-flex justify-content-between pms-text-slate-600">
            <span>Room GST ({{ $gstPct }}%)</span>
            <span class="font-monospace fw-bold pms-text-slate-800">₹ {{ number_format(round($gstAmt), 0) }}</span>
          </div>
          @if($gstAmt > 0)
            @php
              $halfGstAmt = round((float)$gstAmt / 2, 2);
              $halfGstFmt = fmod($halfGstAmt, 1.0) == 0.0 ? number_format($halfGstAmt, 0) : number_format($halfGstAmt, 2);
            @endphp
            <div class="d-flex justify-content-between pms-text-10px pms-text-slate-400 pms-pl-3">
              <span>CGST ({{ number_format($gstPct / 2, 2) }}%) + SGST ({{ number_format($gstPct / 2, 2) }}%)</span>
              <span class="font-monospace">₹ {{ $halfGstFmt }} + ₹ {{ $halfGstFmt }}</span>
            </div>
          @endif
          <div class="d-flex justify-content-between pms-pt-1-5 border-top pms-border-dashed pms-border-slate-200 fw-bold pms-text-slate-800">
            <span>Net Room Payable</span>
            <span class="font-monospace">₹ {{ number_format(round($folio['room_payable_amount'] ?? 0), 0) }}</span>
          </div>

          <div class="d-flex justify-content-between pms-text-slate-600 pt-1">
            <span>Room &amp; Extra Services</span>
            <span class="font-monospace fw-bold pms-text-slate-800">₹ {{ number_format(round($folio['total_extra_services_amount'] ?? 0), 0) }}</span>
          </div>
          @php
            $fvFoodGst = round(collect($folio['room_service_orders'] ?? [])
              ->where('order_type', 'food')
              ->where('order_status', '!=', 'Cancelled')
              ->whereIn('payment_status', ['Charged to Room Folio', 'Settled in Folio'])
              ->sum('tax_amount'));
            $fvFoodCgst = round($fvFoodGst / 2);
            $fvFoodSgst = round($fvFoodGst - $fvFoodCgst);
          @endphp
          <div class="d-flex justify-content-between pms-text-slate-600">
            <span>POS &amp; Dining Food Orders</span>
            <span class="font-monospace fw-bold pms-text-slate-800">₹ {{ number_format(round($folio['total_food_amount'] ?? 0), 0) }}</span>
          </div>
          @if($fvFoodGst > 0)
            <div class="d-flex justify-content-between pms-text-10px pms-text-slate-400 pms-pl-3">
              <span>Incl. Food GST (CGST + SGST)</span>
              <span class="font-monospace">₹ {{ number_format($fvFoodCgst, 0) }} + ₹ {{ number_format($fvFoodSgst, 0) }}</span>
            </div>
          @endif
          @if(($folio['total_food_discount'] ?? 0) > 0)
            <div class="d-flex justify-content-between pms-text-emerald-700 pms-text-11px">
              <span>Overall Food Discount</span>
              <span class="font-monospace fw-bold">- ₹ {{ number_format(round($folio['total_food_discount']), 0) }}</span>
            </div>
          @endif

          <div class="d-flex justify-content-between pt-2 border-top pms-border-slate-200 pms-text-sm fw-bolder pms-text-slate-900">
            <span>Total Folio Payable</span>
            <span class="font-monospace">₹ {{ number_format(round($folio['effective_payable'] ?? 0), 0) }}</span>
          </div>
          @if(($folio['advance_amount'] ?? 0) > 0)
            <div class="d-flex justify-content-between pms-text-emerald-700 fw-semibold">
              <span>Less: Advance Deposit</span>
              <span class="font-monospace">- ₹ {{ number_format(round($folio['advance_amount']), 0) }}</span>
            </div>
          @endif
          @if(($folio['settlement_paid'] ?? 0) > 0)
            <div class="d-flex justify-content-between pms-text-emerald-700 fw-semibold">
              <span>Less: Previous Settlements</span>
              <span class="font-monospace">- ₹ {{ number_format($folio['settlement_paid'], 2) }}</span>
            </div>
          @endif
          @php $existingFolioUniDisc = (float)($folio['universal_discount_amount'] ?? 0); @endphp
          <div id="fv-row-universal-discount" class="d-flex justify-content-between pms-text-amber-800 fw-bold {{ $existingFolioUniDisc > 0 ? '' : 'd-none' }}">
            <span><i class="fa-solid fa-tags pms-text-amber-600 me-1"></i> Universal Discount (<span id="fv-univ-disc-rate-label">{{ ($folio['universal_discount_type'] ?? '') === 'amount' ? '₹' . number_format($existingFolioUniDisc, 0) : ((float)($folio['universal_discount_value'] ?? 0) . '%') }}</span>)</span>
            <span id="fv-univ-disc-val-display" class="font-monospace">- ₹ {{ number_format($existingFolioUniDisc, 2) }}</span>
          </div>

          <div class="mt-2 pms-p-3 rounded-3 border {{ $netBalance > 0.01 ? 'pms-bg-rose-50 pms-border-rose-200 pms-text-rose-800' : 'pms-bg-emerald-50 pms-border-emerald-200 pms-text-emerald-800' }} d-flex align-items-center justify-content-between">
            <div>
              <div class="pms-text-10px fw-bolder text-uppercase">{{ $netBalance > 0.01 ? 'Net Balance Due' : 'All Payments Settled' }}</div>
              @if($netBalance > 0.01)
                <div class="pms-text-10px font-monospace pms-text-rose-600 pms-mt-0-5">
                  Room: ₹{{ number_format($roomDue, 2) }} &bull; Food: ₹{{ number_format($foodDue, 2) }} &bull; Svc: ₹{{ number_format($extraDue, 2) }}
                </div>
              @endif
            </div>
            <div id="fv-net-balance-due" class="font-monospace pms-text-base fw-bolder">₹ {{ number_format($netBalance, 2) }}</div>
          </div>
        </div>

        <!-- Settlement & Checkout Action Card -->
        @if($isCheckedOut && $isSettled)
          <div class="pms-bg-slate-800 text-white rounded-4 p-3 shadow-sm text-center pms-space-y-2">
            <div class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 py-1 rounded-pill pms-bg-emerald-500-20 pms-text-emerald-300 pms-text-xs fw-bold">
              <i class="fa-solid fa-circle-check"></i> Guest Checked Out
            </div>
            <p class="pms-text-xs pms-text-slate-300 m-0">This reservation has been checked out and locked.</p>
          </div>
        @elseif(!$isSettled)
          <div id="fv-settlement-card" class="bg-white border border-2 pms-border-emerald-200 rounded-4 p-3 shadow-sm pms-space-y-3">
            <div class="d-flex align-items-center justify-content-between">
              <h3 class="pms-text-xs fw-bolder pms-text-emerald-800 text-uppercase pms-tracking-wider m-0 d-flex align-items-center pms-gap-1-5">
                <i class="fa-solid fa-money-bill-wave pms-text-emerald-600"></i> Record Settlement
              </h3>
              <div class="d-flex align-items-center gap-1">
                <button type="button" onclick="fillSettleAmt({{ $netBalance }})" class="px-2 pms-py-0-5 rounded-1 pms-bg-emerald-100 pms-hover-bg-emerald-200 pms-text-emerald-800 pms-text-10px fw-bold pms-cursor-pointer">Full</button>
                @if($roomDue > 0.01 && $foodDue > 0.01)
                  <button type="button" onclick="fillSettleAmt({{ $roomDue }})" class="px-2 pms-py-0-5 rounded-1 pms-bg-indigo-100 pms-hover-bg-indigo-200 pms-text-indigo-800 pms-text-10px fw-bold pms-cursor-pointer">Room</button>
                  <button type="button" onclick="fillSettleAmt({{ $foodDue }})" class="px-2 pms-py-0-5 rounded-1 pms-bg-amber-100 pms-hover-bg-amber-200 pms-text-amber-800 pms-text-10px fw-bold pms-cursor-pointer">Food</button>
                @endif
              </div>
            </div>

            <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5">
              <div>
                <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Amount (₹)</label>
                <input type="number" step="1" min="0" id="fv-settle-amount" value="{{ round($netBalance, 0) }}" class="w-100 pms-h-9 pms-px-3 rounded-3 border pms-border-emerald-300 pms-bg-emerald-50-40 font-monospace fw-bolder pms-text-sm pms-text-slate-900 pms-focus-outline-none pms-focus-border-emerald-600">
              </div>
              <div>
                <label class="d-block pms-text-10px fw-bold pms-text-amber-800 text-uppercase mb-1 d-flex align-items-center gap-1">
                  <i class="fa-solid fa-tags pms-text-amber-600"></i> Universal Discount
                </label>
                <div class="d-flex align-items-center pms-gap-1-5">
                  <select id="fv-univ-disc-type" onchange="onFvUniversalDiscountChange()" class="pms-h-9 px-2 rounded-3 border pms-border-amber-300 pms-bg-amber-50-70 pms-text-xs fw-bold pms-text-amber-900 pms-focus-outline-none pms-focus-border-amber-500">
                    <option value="percentage">% Off</option>
                    <option value="amount">₹ Off</option>
                  </select>
                  <input type="number" id="fv-univ-disc-val" value="0" min="0" step="any" oninput="onFvUniversalDiscountChange()" placeholder="0" class="pms-h-9 pms-flex-1 pms-min-w-0 pms-px-2-5 rounded-3 border pms-border-amber-300 pms-bg-amber-50-40 pms-text-xs fw-bold pms-text-slate-900 pms-focus-outline-none pms-focus-border-amber-500">
                </div>
              </div>
            </div>

            <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5">
              <div>
                <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Payment Mode</label>
                <select id="fv-settle-mode" class="w-100 pms-h-9 pms-px-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-bold pms-text-slate-800 pms-focus-outline-none pms-focus-border-emerald-600">
                  @foreach($paymentModes as $pm)
                    <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                  @endforeach
                </select>
              </div>
              <div>
                <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Settlement Date</label>
                <input type="date" id="fv-settle-date" value="{{ date('Y-m-d') }}" class="w-100 pms-h-9 pms-px-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-bold pms-text-slate-800 pms-focus-outline-none pms-focus-border-emerald-600">
              </div>
            </div>

            <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-2-5">
              <div>
                <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Txn / Ref #</label>
                <input type="text" id="fv-settle-txn" placeholder="UPI / Card / Ref #" class="w-100 pms-px-3 pms-py-1-5 rounded-3 border pms-border-slate-200 pms-text-xs fw-medium pms-text-slate-800">
              </div>
              <div>
                <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Remarks</label>
                <input type="text" id="fv-settle-remarks" placeholder="Note..." class="w-100 pms-px-3 pms-py-1-5 rounded-3 border pms-border-slate-200 pms-text-xs fw-medium pms-text-slate-800">
              </div>
            </div>

            @if(!$isCheckedOut)
              <label class="d-flex align-items-center gap-2 pms-p-2-5 rounded-3 pms-bg-rose-50-80 border pms-border-rose-200 pms-cursor-pointer pms-text-xs fw-bold pms-text-rose-800">
                <input type="checkbox" id="fv-auto-checkout" class="pms-accent-rose-600 pms-w-4 pms-h-4 pms-cursor-pointer">
                <span>Check-out guest immediately after settlement</span>
              </label>
            @endif

            <button type="button" id="fv-btn-settle" onclick="submitPageSettlement({{ $folio['id'] }}, {{ $netBalance }})" class="w-100 pms-py-2-5 px-3 rounded-3 pms-bg-gradient-to-r pms-from-emerald-600 pms-to-teal-600 pms-hover-from-emerald-700 pms-hover-to-teal-700 text-white fw-bold pms-text-xs pms-sm-text-sm shadow-sm pms-transition-all pms-cursor-pointer d-flex align-items-center justify-content-center gap-2">
              <i class="fa-solid fa-check-double"></i>
              <span>Submit Settlement</span>
            </button>
          </div>
        @else
          <div class="bg-white border border-2 pms-border-rose-200 rounded-4 p-3 shadow-sm pms-space-y-3">
            <div class="d-flex align-items-center gap-2 pms-text-emerald-700 pms-text-xs fw-bold">
              <i class="fa-solid fa-circle-check pms-text-base"></i>
              <span>Payments Settled! Ready for Check-Out.</span>
            </div>
            <button type="button" id="fv-btn-checkout" onclick="submitPageCheckout({{ $folio['id'] }})" class="w-100 pms-py-2-5 px-3 rounded-3 pms-bg-gradient-to-r pms-from-rose-600 pms-to-rose-700 pms-hover-from-rose-700 pms-hover-to-rose-800 text-white fw-bold pms-text-xs pms-sm-text-sm shadow-sm pms-transition-all pms-cursor-pointer d-flex align-items-center justify-content-center gap-2">
              <i class="fa-solid fa-right-from-bracket"></i>
              <span>Complete Check-Out</span>
            </button>
          </div>
        @endif

      </div>
    </div>

  </div>
</main>
@endsection

@push('scripts')
<script>
  const viewFolioData = @json($folio);

  function printPartialPaymentReceipt(paymentObj) {
    if (!viewFolioData || typeof window.buildPartialPaymentReceiptDocument !== 'function') return;
    const built = window.buildPartialPaymentReceiptDocument(viewFolioData, paymentObj);
    let iframe = document.getElementById('folio-print-frame');
    if (iframe) iframe.remove();
    iframe = document.createElement('iframe');
    iframe.id = 'folio-print-frame';
    iframe.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:1px;height:1px;border:none;opacity:0;';
    document.body.appendChild(iframe);
    const doc = iframe.contentWindow.document;
    doc.open();
    doc.write('<!DOCTYPE html><html><' + 'head><title>Payment Receipt</title><style>' + built.styles + '</style></' + 'head><' + 'body>' + built.html + '</' + 'body></html>');
    doc.close();
    setTimeout(() => {
      try { iframe.contentWindow.focus(); iframe.contentWindow.print(); } catch (err) { console.error(err); }
      setTimeout(() => { if (iframe && iframe.parentNode) iframe.parentNode.removeChild(iframe); }, 2500);
    }, 200);
  }

  function toggleFvPrintBillMenu(ev) {
    if (ev) ev.stopPropagation();
    const menu = document.getElementById('fv-print-bill-menu');
    if (!menu) return;
    menu.classList.toggle('d-none');
  }

  function closeFvPrintBillMenu() {
    document.getElementById('fv-print-bill-menu')?.classList.add('d-none');
  }

  document.addEventListener('click', function(ev) {
    const wrap = document.getElementById('fv-print-bill-dropdown-wrap');
    if (wrap && !wrap.contains(ev.target)) {
      closeFvPrintBillMenu();
    }
  });

  function openFvBillGeneratorModal() {
    if (!viewFolioData || typeof window.openPreSettlementBillGeneratorModal !== 'function') return;
    const prevBal = Number(viewFolioData.balance || 0);
    window.openPreSettlementBillGeneratorModal(
      viewFolioData,
      (updatedFolio) => {
        Object.assign(viewFolioData, updatedFolio);
        const newBal = Number(updatedFolio.balance || 0);
        if (Math.abs(newBal - prevBal) > 0.01) {
          fvBaseBalance = Math.round(newBal * 100) / 100;
          onFvUniversalDiscountChange();
        }
        renderFvGeneratedInvoicesCard();
      },
      (mode) => {
        printViewPageBill(mode);
      }
    );
  }

  function renderFvGeneratedInvoicesCard() {
    const body = document.getElementById('fv-generated-invoices-body');
    const badge = document.getElementById('fv-gen-mode-badge');
    const topBtn = document.getElementById('fv-generate-bill-btn');
    const list = Array.isArray(viewFolioData?.generated_invoices) ? viewFolioData.generated_invoices : [];
    const optKey = viewFolioData?.bill_generation_mode;
    const optMeta = optKey && window.BILL_GENERATION_OPTION_META ? window.BILL_GENERATION_OPTION_META[optKey] : null;

    if (badge) {
      if (optMeta) {
        badge.className = 'px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200';
        badge.textContent = optMeta.label;
      } else {
        badge.className = 'px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200';
        badge.textContent = 'Not Generated Yet';
      }
    }
    if (topBtn) {
      topBtn.querySelector('span').textContent = list.length > 0 ? `Generated Invoices (${list.length})` : 'Generate Bill';
    }
    if (!body) return;
    if (!list.length) {
      body.innerHTML = '<div class="pms-text-xs pms-text-slate-500 py-1">Click <strong>Generate Bill</strong> to choose Split / Combined / Merge format and issue sequential Invoice Number(s) before settlement.</div>';
      return;
    }
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
    const mAmt = Number(viewFolioData?.merge_charge_amount || 0);
    const mRem = String(viewFolioData?.merge_remarks || '').trim();
    const internalRecHtml = (mAmt > 0 || mRem) ? `
      <div class="pms-mt-2-5 pms-p-2-5 rounded-3 pms-bg-amber-50-90 border pms-border-amber-200 pms-text-11px pms-text-amber-950 pms-space-y-1">
        <div class="d-flex align-items-center justify-content-between fw-bold">
          <span><i class="fa-solid fa-note-sticky pms-text-amber-600 me-1"></i> Internal Charge Record (Hidden on Bill)</span>
          ${mAmt > 0 ? `<span class="font-monospace pms-text-amber-800">+ ₹ ${Math.round(mAmt).toLocaleString('en-IN')}</span>` : ''}
        </div>
        ${mAmt > 0 ? `<div class="pms-text-10px font-monospace pms-text-amber-800">Divided: Room +₹${Math.round(Number(viewFolioData.merge_room_share || 0)).toLocaleString('en-IN')} &bull; Food +₹${Math.round(Number(viewFolioData.merge_food_share || 0)).toLocaleString('en-IN')} &bull; Extra +₹${Math.round(Number(viewFolioData.merge_extra_share || 0)).toLocaleString('en-IN')}</div>` : ''}
        ${mRem ? `<div class="pms-text-11px fw-semibold pms-text-slate-800"><strong>Remarks:</strong> ${esc(mRem)}</div>` : ''}
      </div>
    ` : '';
    body.innerHTML = `<div class="pms-space-y-1-5">` + list.map(gInv => `
      <div class="d-flex align-items-center justify-content-between gap-2 pms-px-3 py-2 rounded-3 pms-bg-slate-50 border pms-border-slate-200 pms-text-xs">
        <div class="pms-min-w-0">
          <div class="font-monospace fw-bolder pms-text-indigo-700">${esc(gInv.invoice_number)}</div>
          <div class="pms-text-10-5px fw-bold pms-text-slate-600 text-truncate">${esc(gInv.category_label)}</div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
          <span class="font-monospace fw-bold pms-text-slate-800">₹ ${Math.round(Number(gInv.amount || 0)).toLocaleString('en-IN')}</span>
          <button type="button" onclick="printViewPageBill('${esc(gInv.bill_mode)}')" class="px-2 py-1 rounded-1 bg-white pms-hover-bg-indigo-50 border pms-border-indigo-200 pms-text-indigo-700 pms-text-10-5px fw-bold pms-cursor-pointer" title="Print Tax Invoice">
            <i class="fa-solid fa-print"></i>
          </button>
        </div>
      </div>
    `).join('') + `</div>` + internalRecHtml;
  }

  function printViewPageBill(mode = 'combined') {
    if (!viewFolioData || typeof window.buildSagarSonnetBillDocument !== 'function') return;
    const genOpt = viewFolioData.bill_generation_mode || null;
    if (mode === 'combined' && ['all_merge', 'food_merge', 'extra_merge'].includes(genOpt) && !(viewFolioData.split_invoices && viewFolioData.split_invoices.combined)) {
      mode = 'room';
    }
    const attachFlag = Boolean(viewFolioData.food_bill_attach_flag || window.attachFoodToRoomTariffFlag);
    const built = window.buildSagarSonnetBillDocument(viewFolioData, mode, {
      attachFoodToRoomTariff: attachFlag,
      food_bill_atatch_service_charge: viewFolioData.food_bill_atatch_service_charge || 0,
      billing_option: viewFolioData.bill_generation_mode || null,
    });
    let iframe = document.getElementById('folio-print-frame');
    if (iframe) iframe.remove();
    iframe = document.createElement('iframe');
    iframe.id = 'folio-print-frame';
    iframe.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:1px;height:1px;border:none;opacity:0;';
    document.body.appendChild(iframe);
    const isSettledDoc = ['settlement done', 'settled', 'checked out'].includes((viewFolioData.status || '').toLowerCase().trim());
    const splitInvLabel = (viewFolioData.split_invoices && viewFolioData.split_invoices[mode]) ? viewFolioData.split_invoices[mode] : (viewFolioData.invoice_number || viewFolioData.latest_settlement_id || viewFolioData.id);
    const hasGen = Boolean(viewFolioData.split_invoices && viewFolioData.split_invoices[mode]);
    const docLabel = (hasGen || isSettledDoc) ? 'Tax Invoice - ' + splitInvLabel : 'Proforma Invoice (PI)';
    const doc = iframe.contentWindow.document;
    doc.open();
    doc.write('<!DOCTYPE html><html><' + 'head><title>' + docLabel + '</title><style>' + built.styles + '</style></' + 'head><' + 'body>' + built.html + '</' + 'body></html>');
    doc.close();
    setTimeout(() => {
      try { iframe.contentWindow.focus(); iframe.contentWindow.print(); } catch (err) { console.error(err); }
      setTimeout(() => { if (iframe && iframe.parentNode) iframe.parentNode.removeChild(iframe); }, 2500);
    }, 200);
  }

  document.addEventListener('DOMContentLoaded', function() {
    @if(request('focus') === 'settle' || request()->routeIs('frontoffice.folio.settle-page'))
      const sc = document.getElementById('fv-settlement-card');
      if (sc) {
        sc.scrollIntoView({ behavior: 'smooth', block: 'center' });
        const amt = document.getElementById('fv-settle-amount');
        if (amt) setTimeout(() => amt.focus(), 300);
      }
    @endif
  });

  let fvBaseBalance = {{ round((float)$netBalance, 2) }};

  function getFvUniversalDiscount() {
    const type = document.getElementById('fv-univ-disc-type')?.value || 'percentage';
    const val = parseFloat(document.getElementById('fv-univ-disc-val')?.value || 0);
    if (!(val > 0) || fvBaseBalance <= 0) {
      return { amount: 0, type, value: 0, label: '0%' };
    }
    const amount = type === 'amount'
      ? Math.min(fvBaseBalance, Math.round(val))
      : Math.min(fvBaseBalance, Math.round((fvBaseBalance * val) / 100));
    const label = type === 'amount' ? `₹${Math.round(val).toLocaleString('en-IN')}` : `${val}%`;
    return { amount, type, value: val, label };
  }

  function onFvUniversalDiscountChange() {
    const u = getFvUniversalDiscount();
    const effectiveDue = Math.max(0, Math.round(fvBaseBalance - u.amount));

    const row = document.getElementById('fv-row-universal-discount');
    const lbl = document.getElementById('fv-univ-disc-rate-label');
    const disp = document.getElementById('fv-univ-disc-val-display');
    if (row) {
      if (u.amount > 0) {
        row.classList.remove('d-none');
        if (lbl) lbl.textContent = u.label;
        if (disp) disp.textContent = '- ₹ ' + u.amount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      } else {
        row.classList.add('d-none');
      }
    }

    const dueEl = document.getElementById('fv-net-balance-due');
    if (dueEl) dueEl.textContent = '₹ ' + effectiveDue.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const amtInp = document.getElementById('fv-settle-amount');
    if (amtInp) amtInp.value = effectiveDue;
  }

  function fillSettleAmt(val) {
    const u = getFvUniversalDiscount();
    const targetVal = Math.max(0, Math.round(Number(val || 0) - (Number(val || 0) >= fvBaseBalance ? u.amount : 0)));
    const inp = document.getElementById('fv-settle-amount');
    if (inp) inp.value = targetVal;
  }

  async function submitPageSettlement(bookingId, maxBal) {
    const amount = parseFloat(document.getElementById('fv-settle-amount')?.value || 0);
    const modeId = document.getElementById('fv-settle-mode')?.value;
    const txn = document.getElementById('fv-settle-txn')?.value || '';
    const remarks = document.getElementById('fv-settle-remarks')?.value || '';
    const autoCheckout = document.getElementById('fv-auto-checkout')?.checked ? 1 : 0;
    const u = getFvUniversalDiscount();
    const effectiveMaxBal = Math.max(0, Math.round(maxBal - u.amount));
    const btn = document.getElementById('fv-btn-settle');

    if (isNaN(amount) || (amount <= 0 && effectiveMaxBal > 0)) {
      Swal.fire({ icon: 'warning', title: 'Invalid Amount', text: 'Please enter a valid amount greater than 0.' });
      return;
    }
    if (amount > effectiveMaxBal + 0.01) {
      Swal.fire({ icon: 'warning', title: 'Amount Exceeded', text: 'Settlement amount cannot exceed due balance.' });
      return;
    }

    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';
    }

    try {
      const res = await fetch(`{{ url('front-office/folio') }}/${bookingId}/settle`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          amount: amount,
          payment_mode_id: modeId,
          settlement_date: document.getElementById('fv-settle-date')?.value || '',
          transaction_reference: txn,
          remarks: remarks,
          auto_checkout: autoCheckout,
          universal_discount_type: u.type,
          universal_discount_value: u.value
        })
      });
      const data = await res.json();
      if (data.success) {
        Swal.fire({ icon: 'success', title: 'Success', text: data.message || 'Settlement recorded!' }).then(() => {
          window.location.reload();
        });
      } else {
        Swal.fire({ icon: 'error', title: 'Failed', text: data.error || data.message || 'Could not settle.' });
      }
    } catch (e) {
      Swal.fire({ icon: 'error', title: 'Error', text: 'Network error during settlement.' });
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check-double"></i><span>Submit Settlement</span>';
      }
    }
  }

  async function submitPageCheckout(bookingId) {
    const btn = document.getElementById('fv-btn-checkout');
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Checking Out...';
    }
    try {
      const res = await fetch(`{{ url('front-office/folio') }}/${bookingId}/checkout`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ force_company_checkout: true })
      });
      const data = await res.json();
      if (data.success) {
        Swal.fire({ icon: 'success', title: 'Checked Out!', text: data.message || 'Guest checked out!' }).then(() => {
          window.location.reload();
        });
      } else {
        Swal.fire({ icon: 'error', title: 'Failed', text: data.error || data.message || 'Could not checkout.' });
      }
    } catch (e) {
      Swal.fire({ icon: 'error', title: 'Error', text: 'Network error during checkout.' });
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-right-from-bracket"></i><span>Complete Check-Out</span>';
      }
    }
  }
</script>
@endpush
