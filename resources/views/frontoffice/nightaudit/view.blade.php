@extends('frontoffice.layouts.app')

@section('title', 'Night Audit Booking Details - ' . ($folio['reserve_id'] ?? 'Booking'))

@section('content')
@php
  $pg = $folio['primary_guest'] ?? [];
  $rooms = $folio['rooms'] ?? [];
  $orders = $folio['room_service_orders'] ?? [];
  $extraServices = array_values(array_filter($orders, fn($o) => ($o['order_type'] ?? '') === 'extra_service' && ($o['order_status'] ?? '') !== 'Cancelled'));
  $foodOrders = array_values(array_filter($orders, fn($o) => ($o['order_type'] ?? '') !== 'extra_service' && ($o['order_status'] ?? '') !== 'Cancelled'));
  $settlements = $folio['settlements_history'] ?? [];
  $transfers = $folio['room_transfers'] ?? [];

  $attachOn = !empty($folio['food_bill_attach_flag']);
  $attachSvcCharge = round((float)($folio['food_bill_atatch_service_charge'] ?? 0), 0);
  $afterAttachAmt = round((float)($folio['after_attach_amount'] ?? 0), 0);

  $folioFoodAmt = round((float)($folio['folio_food_amount'] ?? $folio['total_room_service_charges'] ?? $folio['food_balance'] ?? 0), 0);
  $folioExtraSvcAmt = round((float)($folio['folio_extra_services_amount'] ?? $folio['total_extra_services_amount'] ?? 0), 0);

  $grandTotal = round((float)($folio['effective_payable'] ?? $folio['payable_amount'] ?? 0), 0);
  $totalPaid = round((float)($folio['total_paid'] ?? 0), 0);
  $netBalance = max(0, round((float)($folio['balance'] ?? ($grandTotal - $totalPaid)), 0));
  $isSettled = $netBalance <= 0.01;

  $backUrl = ($backSource ?? 'frontoffice') === 'admin'
    ? route('admin.nightaudit.index')
    : route('frontoffice.nightaudit', ['date' => $auditDate ?? now()->format('Y-m-d')]);
  $backLabel = ($backSource ?? 'frontoffice') === 'admin' ? 'Back to Admin Night Audit' : 'Back to Night Audit';
@endphp

<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="pms-max-w-6xl w-100 mx-auto d-flex flex-column gap-3 pms-page-container">

    <!-- Header -->
    <div class="bg-white border pms-border-slate-200 rounded-3 p-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3">
      <div class="d-flex align-items-center pms-gap-3 pms-min-w-0">
        <a href="{{ $backUrl }}" class="pms-w-9 pms-h-9 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center flex-shrink-0" title="{{ $backLabel }}">
          <i class="fa-solid fa-arrow-left pms-text-xs"></i>
        </a>
        <div class="pms-min-w-0">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="pms-text-base pms-sm-text-lg fw-bold pms-text-slate-900 m-0">{{ $pg['name'] ?? 'Guest' }}</h1>
            <span class="px-2 pms-py-0-5 rounded-1 pms-bg-slate-100 border pms-border-slate-200 pms-text-slate-700 pms-text-11px font-monospace fw-bold">{{ $folio['reserve_id'] }}</span>
            <span class="px-2 pms-py-0-5 rounded-1 pms-bg-indigo-50 border pms-border-indigo-200 pms-text-indigo-700 pms-text-11px font-monospace fw-bold">{{ $folio['settle_number'] }}</span>
            <span class="px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold {{ $isSettled ? 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200' : 'pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200' }}">
              {{ $isSettled ? 'Settled' : 'Unsettled' }}
            </span>
          </div>
          <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5 m-0">
            Status: <strong>{{ $folio['status'] }}</strong> &bull; Check-In: {{ $folio['checkin_date_fmt'] }} &bull; Check-Out: {{ $folio['checkout_date_fmt'] }} ({{ $folio['total_nights'] }} Night{{ $folio['total_nights'] > 1 ? 's' : '' }})
          </p>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2 flex-shrink-0 flex-wrap">
        <a href="{{ route('frontoffice.folio.view', $folio['id']) }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 bg-white pms-hover-bg-slate-50 border pms-border-slate-200 pms-text-slate-700 pms-text-xs fw-semibold text-decoration-none">
          <i class="fa-solid fa-file-invoice pms-text-slate-400"></i> Open Folio
        </a>
        <a href="{{ $backUrl }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 pms-py-1-5 rounded-2 pms-bg-slate-900 pms-hover-bg-slate-800 text-white pms-text-xs fw-bold text-decoration-none">
          {{ $backLabel }}
        </a>
      </div>
    </div>

    <!-- Top Summary Strip -->
    <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-4 pms-gap-3">
      <div class="bg-white border pms-border-slate-200 rounded-3 pms-p-3-5">
        <div class="pms-text-11px fw-bold pms-text-slate-500 text-uppercase">Room Payable</div>
        <div class="pms-text-lg fw-bold font-monospace pms-text-slate-900 pms-mt-0-5">₹ {{ number_format(round((float)($folio['room_payable_amount'] ?? $folio['payable_amount'] ?? 0)), 0) }}</div>
      </div>
      <div class="bg-white border pms-border-slate-200 rounded-3 pms-p-3-5">
        <div class="pms-text-11px fw-bold pms-text-slate-500 text-uppercase">Food &amp; Extra Services</div>
        <div class="pms-text-lg fw-bold font-monospace pms-text-amber-700 pms-mt-0-5">₹ {{ number_format($folioFoodAmt + $folioExtraSvcAmt, 0) }}</div>
      </div>
      <div class="bg-white border pms-border-slate-200 rounded-3 pms-p-3-5">
        <div class="pms-text-11px fw-bold pms-text-slate-500 text-uppercase">Grand Total / Paid</div>
        <div class="pms-text-lg fw-bold font-monospace pms-text-emerald-700 pms-mt-0-5">₹ {{ number_format($grandTotal, 0) }} / ₹ {{ number_format($totalPaid, 0) }}</div>
      </div>
      <div class="bg-white border pms-border-slate-200 rounded-3 pms-p-3-5">
        <div class="pms-text-11px fw-bold pms-text-slate-500 text-uppercase">Remaining Balance</div>
        <div class="pms-text-lg fw-bold font-monospace {{ $netBalance > 0 ? 'pms-text-rose-600' : 'pms-text-emerald-600' }} pms-mt-0-5">₹ {{ number_format($netBalance, 0) }}</div>
      </div>
    </div>

    <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-12 gap-3 align-items-start">
      <!-- Left Column -->
      <div class="pms-lg-col-span-7 d-flex flex-column gap-3">

        <!-- Guest & Stay Info -->
        <div class="bg-white border pms-border-slate-200 rounded-3 p-3">
          <h2 class="pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-500 pms-mb-3 pb-2 border-bottom pms-border-slate-100">
            <i class="fa-solid fa-user pms-text-indigo-500 pms-mr-1-5"></i> Guest &amp; Stay Information
          </h2>
          <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-gap-3 pms-text-xs">
            <div><span class="pms-text-slate-400 d-block pms-text-11px">Guest Name</span><strong class="pms-text-slate-900">{{ $pg['name'] ?? '-' }}</strong></div>
            <div><span class="pms-text-slate-400 d-block pms-text-11px">Mobile</span><strong class="font-monospace pms-text-slate-800">{{ $pg['mobile'] ?? 'N/A' }}</strong></div>
            <div><span class="pms-text-slate-400 d-block pms-text-11px">Email</span><strong class="pms-text-slate-800">{{ $pg['email'] ?? 'N/A' }}</strong></div>
            <div><span class="pms-text-slate-400 d-block pms-text-11px">ID Proof</span><strong class="pms-text-slate-800">{{ $pg['id_card_type'] ?? 'ID' }}: {{ $pg['id_card_number'] ?? 'N/A' }}</strong></div>
            <div><span class="pms-text-slate-400 d-block pms-text-11px">Meal Plan</span><strong class="pms-text-slate-800">{{ $folio['plan_name'] ?? 'EP' }}</strong></div>
            <div><span class="pms-text-slate-400 d-block pms-text-11px">Company / GSTIN</span><strong class="pms-text-slate-800">{{ $pg['company_name'] ?: '-' }} {{ !empty($pg['company_gst']) ? '(' . $pg['company_gst'] . ')' : '' }}</strong></div>
            <div class="pms-col-span-2 pms-sm-col-span-3"><span class="pms-text-slate-400 d-block pms-text-11px">Address</span><strong class="pms-text-slate-700">{{ $pg['address'] ?? 'N/A' }}</strong></div>
          </div>
        </div>

        <!-- Rooms & Transfers -->
        <div class="bg-white border pms-border-slate-200 rounded-3 p-3">
          <h2 class="pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-500 pms-mb-3 pb-2 border-bottom pms-border-slate-100">
            <i class="fa-solid fa-bed pms-text-indigo-500 pms-mr-1-5"></i> Rooms &amp; Occupants ({{ count($rooms) }})
          </h2>
          <div class="overflow-x-auto">
            <table class="w-100 pms-text-xs pms-border-collapse" style="border-collapse:collapse;">
              <thead>
                <tr class="pms-bg-slate-50 pms-text-slate-600">
                  <th class="p-2 border pms-border-slate-200 text-start">Room</th>
                  <th class="p-2 border pms-border-slate-200 text-start">Category &amp; Floor</th>
                  <th class="p-2 border pms-border-slate-200 text-start">Occupants</th>
                  <th class="p-2 border pms-border-slate-200 text-end">Rate / Night</th>
                </tr>
              </thead>
              <tbody>
                @forelse($rooms as $rm)
                  <tr>
                    <td class="p-2 border pms-border-slate-200 font-monospace fw-bold pms-text-indigo-700">{{ $rm['room_number'] ?? 'Unassigned' }}</td>
                    <td class="p-2 border pms-border-slate-200 pms-text-slate-700">{{ $rm['category'] ?? '-' }} (Floor {{ $rm['floor'] ?? '1' }})</td>
                    <td class="p-2 border pms-border-slate-200 pms-text-slate-700">{{ collect($rm['occupants'] ?? [])->pluck('name')->implode(', ') ?: ($pg['name'] ?? '-') }}</td>
                    <td class="p-2 border pms-border-slate-200 text-end font-monospace fw-bold">₹ {{ number_format(round((float)($rm['rate'] ?? 0)), 0) }}</td>
                  </tr>
                @empty
                  <tr><td colspan="4" class="pms-p-3 border pms-border-slate-200 text-center pms-text-slate-400">No rooms assigned.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          @if(count($transfers) > 0)
            <div class="pms-mt-3 pms-text-xs pms-text-amber-800 pms-bg-amber-50 border pms-border-amber-200 rounded-2 pms-p-2-5">
              <strong>Room Swipes / Transfers:</strong>
              @foreach($transfers as $tf)
                <span class="d-inline-block ms-2 font-monospace">R{{ $tf['from_room'] ?? $tf['from'] ?? '' }} &rarr; R{{ $tf['to_room'] ?? $tf['to'] ?? '' }} ({{ $tf['date'] ?? '' }})</span>
              @endforeach
            </div>
          @endif
        </div>

        <!-- Food Orders -->
        <div class="bg-white border pms-border-slate-200 rounded-3 p-3">
          <h2 class="pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-500 pms-mb-3 pb-2 border-bottom pms-border-slate-100">
            <i class="fa-solid fa-utensils pms-text-amber-600 pms-mr-1-5"></i> Food &amp; Dining Orders ({{ count($foodOrders) }})
          </h2>
          <div class="overflow-x-auto">
            <table class="w-100 pms-text-xs pms-border-collapse" style="border-collapse:collapse;">
              <thead>
                <tr class="pms-bg-slate-50 pms-text-slate-600">
                  <th class="p-2 border pms-border-slate-200 text-start">Bill #</th>
                  <th class="p-2 border pms-border-slate-200 text-start">Date</th>
                  <th class="p-2 border pms-border-slate-200 text-start">Items</th>
                  <th class="p-2 border pms-border-slate-200 text-center">Payment</th>
                  <th class="p-2 border pms-border-slate-200 text-end">Amount</th>
                </tr>
              </thead>
              <tbody>
                @forelse($foodOrders as $fo)
                  <tr>
                    <td class="p-2 border pms-border-slate-200 font-monospace fw-bold pms-text-slate-800">{{ $fo['order_number'] }}</td>
                    <td class="p-2 border pms-border-slate-200 pms-text-slate-500">{{ $fo['date_short'] ?? $fo['date'] ?? '-' }}</td>
                    <td class="p-2 border pms-border-slate-200 pms-text-slate-700">{{ $fo['items_summary'] ?: '-' }}</td>
                    <td class="p-2 border pms-border-slate-200 text-center pms-text-11px">{{ $fo['payment_status'] }}</td>
                    <td class="p-2 border pms-border-slate-200 text-end font-monospace fw-bold">₹ {{ number_format(round((float)($fo['total_amount'] ?? 0)), 0) }}</td>
                  </tr>
                @empty
                  <tr><td colspan="5" class="pms-p-3 border pms-border-slate-200 text-center pms-text-slate-400">No food orders recorded.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

        <!-- Extra Services -->
        <div class="bg-white border pms-border-slate-200 rounded-3 p-3">
          <h2 class="pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-500 pms-mb-3 pb-2 border-bottom pms-border-slate-100">
            <i class="fa-solid fa-bell-concierge pms-text-purple-600 pms-mr-1-5"></i> Extra Services ({{ count($extraServices) }})
          </h2>
          <div class="overflow-x-auto">
            <table class="w-100 pms-text-xs pms-border-collapse" style="border-collapse:collapse;">
              <thead>
                <tr class="pms-bg-slate-50 pms-text-slate-600">
                  <th class="p-2 border pms-border-slate-200 text-start">Order #</th>
                  <th class="p-2 border pms-border-slate-200 text-start">Service Items</th>
                  <th class="p-2 border pms-border-slate-200 text-center">Payment</th>
                  <th class="p-2 border pms-border-slate-200 text-end">Amount</th>
                </tr>
              </thead>
              <tbody>
                @forelse($extraServices as $es)
                  <tr>
                    <td class="p-2 border pms-border-slate-200 font-monospace fw-bold pms-text-slate-800">{{ $es['order_number'] }}</td>
                    <td class="p-2 border pms-border-slate-200 pms-text-slate-700">{{ $es['items_summary'] ?: '-' }}</td>
                    <td class="p-2 border pms-border-slate-200 text-center pms-text-11px">{{ $es['payment_status'] }}</td>
                    <td class="p-2 border pms-border-slate-200 text-end font-monospace fw-bold">₹ {{ number_format(round((float)($es['total_amount'] ?? 0)), 0) }}</td>
                  </tr>
                @empty
                  <tr><td colspan="4" class="pms-p-3 border pms-border-slate-200 text-center pms-text-slate-400">No extra services recorded.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

      </div>

      <!-- Right Column: Billing & Payments -->
      <div class="pms-lg-col-span-5 d-flex flex-column gap-3">

        <!-- Costing & Tax Breakdown -->
        <div class="bg-white border pms-border-slate-200 rounded-3 p-3">
          <h2 class="pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-500 pms-mb-3 pb-2 border-bottom pms-border-slate-100">
            <i class="fa-solid fa-calculator pms-text-emerald-600 pms-mr-1-5"></i> Costing &amp; Tax Breakdown
          </h2>
          <div class="pms-space-y-2 pms-text-xs">
            <div class="d-flex justify-content-between"><span class="pms-text-slate-600">Room Tariff ({{ $folio['total_nights'] }}N)</span><strong class="font-monospace">₹ {{ number_format(round((float)($folio['room_total_amount'] ?? 0)), 0) }}</strong></div>
            @if(($folio['discount_amount'] ?? 0) > 0)
              <div class="d-flex justify-content-between pms-text-rose-600"><span>Room Discount</span><strong class="font-monospace">- ₹ {{ number_format(round((float)$folio['discount_amount']), 0) }}</strong></div>
            @endif
            <div class="d-flex justify-content-between"><span class="pms-text-slate-600">Room GST ({{ $folio['gst_percentage'] ?? 0 }}%)</span><strong class="font-monospace">₹ {{ number_format(round((float)($folio['gst_amount'] ?? 0)), 0) }}</strong></div>
            <div class="d-flex justify-content-between"><span class="pms-text-slate-600">Food &amp; Dining (Folio)</span><strong class="font-monospace">₹ {{ number_format($folioFoodAmt, 0) }}</strong></div>
            <div class="d-flex justify-content-between"><span class="pms-text-slate-600">Extra Services</span><strong class="font-monospace">₹ {{ number_format($folioExtraSvcAmt, 0) }}</strong></div>

            @if($attachOn)
              <div class="mt-2 pms-p-2-5 rounded-2 pms-bg-amber-50 border pms-border-amber-200 pms-text-amber-900 pms-space-y-1">
                <div class="fw-bold pms-text-11px text-uppercase"><i class="fa-solid fa-link me-1"></i> Food Bill Attached to Room Tariff (Flag = 1)</div>
                <div class="d-flex justify-content-between pms-text-11px"><span>After Attach Amount:</span><strong class="font-monospace">₹ {{ number_format($afterAttachAmt, 0) }}</strong></div>
                <div class="d-flex justify-content-between pms-text-11px"><span>Attach Service Charge:</span><strong class="font-monospace">₹ {{ number_format($attachSvcCharge, 0) }}</strong></div>
              </div>
            @endif

            <div class="pt-2 border-top pms-border-slate-200 d-flex justify-content-between pms-text-sm fw-bold pms-text-slate-900">
              <span>Grand Total</span>
              <span class="font-monospace">₹ {{ number_format($grandTotal, 0) }}</span>
            </div>
            <div class="d-flex justify-content-between pms-text-emerald-700 fw-semibold">
              <span>Total Paid (Advance + Settlements)</span>
              <span class="font-monospace">₹ {{ number_format($totalPaid, 0) }}</span>
            </div>
            <div class="pt-2 border-top pms-border-slate-200 d-flex justify-content-between pms-text-sm fw-bold {{ $netBalance > 0 ? 'pms-text-rose-600' : 'pms-text-emerald-600' }}">
              <span>Remaining Balance</span>
              <span class="font-monospace">₹ {{ number_format($netBalance, 0) }}</span>
            </div>
          </div>
        </div>

        <!-- Settlements & Payment History -->
        <div class="bg-white border pms-border-slate-200 rounded-3 p-3">
          <h2 class="pms-text-xs fw-bold text-uppercase pms-tracking-wider pms-text-slate-500 pms-mb-3 pb-2 border-bottom pms-border-slate-100">
            <i class="fa-solid fa-money-bill-wave pms-text-emerald-600 pms-mr-1-5"></i> Payments &amp; Settlements ({{ count($settlements) }})
          </h2>
          <div class="overflow-x-auto">
            <table class="w-100 pms-text-xs pms-border-collapse" style="border-collapse:collapse;">
              <thead>
                <tr class="pms-bg-slate-50 pms-text-slate-600">
                  <th class="p-2 border pms-border-slate-200 text-start">Receipt #</th>
                  <th class="p-2 border pms-border-slate-200 text-start">Mode</th>
                  <th class="p-2 border pms-border-slate-200 text-start">Date</th>
                  <th class="p-2 border pms-border-slate-200 text-end">Amount</th>
                </tr>
              </thead>
              <tbody>
                @forelse($settlements as $st)
                  <tr>
                    <td class="p-2 border pms-border-slate-200 font-monospace fw-bold pms-text-slate-800">{{ $st['settlement_number'] ?? $st['receipt_number'] ?? '-' }}</td>
                    <td class="p-2 border pms-border-slate-200 pms-text-slate-700">{{ $st['payment_mode'] ?? 'Cash' }}</td>
                    <td class="p-2 border pms-border-slate-200 pms-text-slate-500">{{ $st['date'] ?? '-' }}</td>
                    <td class="p-2 border pms-border-slate-200 text-end font-monospace fw-bold pms-text-emerald-700">₹ {{ number_format(round((float)($st['amount'] ?? $st['paid_amount'] ?? 0)), 0) }}</td>
                  </tr>
                @empty
                  <tr><td colspan="4" class="pms-p-3 border pms-border-slate-200 text-center pms-text-slate-400">No settlement receipts recorded.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>

  </div>
</main>
@endsection
