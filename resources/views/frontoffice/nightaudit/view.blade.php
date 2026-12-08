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

<main class="flex-1 w-full p-3 sm:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="max-w-6xl w-full mx-auto flex flex-col gap-4 pms-page-container">

    <!-- Header -->
    <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="flex items-center gap-3 min-w-0">
        <a href="{{ $backUrl }}" class="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center shrink-0" title="{{ $backLabel }}">
          <i class="fa-solid fa-arrow-left text-xs"></i>
        </a>
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-base sm:text-lg font-bold text-slate-900 m-0">{{ $pg['name'] ?? 'Guest' }}</h1>
            <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-mono font-bold">{{ $folio['reserve_id'] }}</span>
            <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 text-indigo-700 text-[11px] font-mono font-bold">{{ $folio['settle_number'] }}</span>
            <span class="px-2 py-0.5 rounded text-[11px] font-bold {{ $isSettled ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
              {{ $isSettled ? 'Settled' : 'Unsettled' }}
            </span>
          </div>
          <p class="text-xs text-slate-500 mt-0.5 m-0">
            Status: <strong>{{ $folio['status'] }}</strong> &bull; Check-In: {{ $folio['checkin_date_fmt'] }} &bull; Check-Out: {{ $folio['checkout_date_fmt'] }} ({{ $folio['total_nights'] }} Night{{ $folio['total_nights'] > 1 ? 's' : '' }})
          </p>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0 flex-wrap">
        <a href="{{ route('frontoffice.folio.view', $folio['id']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold no-underline">
          <i class="fa-solid fa-file-invoice text-slate-400"></i> Open Folio
        </a>
        <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold no-underline">
          {{ $backLabel }}
        </a>
      </div>
    </div>

    <!-- Top Summary Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
      <div class="bg-white border border-slate-200 rounded-xl p-3.5">
        <div class="text-[11px] font-bold text-slate-500 uppercase">Room Payable</div>
        <div class="text-lg font-bold font-mono text-slate-900 mt-0.5">₹ {{ number_format(round((float)($folio['room_payable_amount'] ?? $folio['payable_amount'] ?? 0)), 0) }}</div>
      </div>
      <div class="bg-white border border-slate-200 rounded-xl p-3.5">
        <div class="text-[11px] font-bold text-slate-500 uppercase">Food &amp; Extra Services</div>
        <div class="text-lg font-bold font-mono text-amber-700 mt-0.5">₹ {{ number_format($folioFoodAmt + $folioExtraSvcAmt, 0) }}</div>
      </div>
      <div class="bg-white border border-slate-200 rounded-xl p-3.5">
        <div class="text-[11px] font-bold text-slate-500 uppercase">Grand Total / Paid</div>
        <div class="text-lg font-bold font-mono text-emerald-700 mt-0.5">₹ {{ number_format($grandTotal, 0) }} / ₹ {{ number_format($totalPaid, 0) }}</div>
      </div>
      <div class="bg-white border border-slate-200 rounded-xl p-3.5">
        <div class="text-[11px] font-bold text-slate-500 uppercase">Remaining Balance</div>
        <div class="text-lg font-bold font-mono {{ $netBalance > 0 ? 'text-rose-600' : 'text-emerald-600' }} mt-0.5">₹ {{ number_format($netBalance, 0) }}</div>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
      <!-- Left Column -->
      <div class="lg:col-span-7 flex flex-col gap-4">

        <!-- Guest & Stay Info -->
        <div class="bg-white border border-slate-200 rounded-xl p-4">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3 pb-2 border-b border-slate-100">
            <i class="fa-solid fa-user text-indigo-500 mr-1.5"></i> Guest &amp; Stay Information
          </h2>
          <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
            <div><span class="text-slate-400 block text-[11px]">Guest Name</span><strong class="text-slate-900">{{ $pg['name'] ?? '-' }}</strong></div>
            <div><span class="text-slate-400 block text-[11px]">Mobile</span><strong class="font-mono text-slate-800">{{ $pg['mobile'] ?? 'N/A' }}</strong></div>
            <div><span class="text-slate-400 block text-[11px]">Email</span><strong class="text-slate-800">{{ $pg['email'] ?? 'N/A' }}</strong></div>
            <div><span class="text-slate-400 block text-[11px]">ID Proof</span><strong class="text-slate-800">{{ $pg['id_card_type'] ?? 'ID' }}: {{ $pg['id_card_number'] ?? 'N/A' }}</strong></div>
            <div><span class="text-slate-400 block text-[11px]">Meal Plan</span><strong class="text-slate-800">{{ $folio['plan_name'] ?? 'EP' }}</strong></div>
            <div><span class="text-slate-400 block text-[11px]">Company / GSTIN</span><strong class="text-slate-800">{{ $pg['company_name'] ?: '-' }} {{ !empty($pg['company_gst']) ? '(' . $pg['company_gst'] . ')' : '' }}</strong></div>
            <div class="col-span-2 sm:col-span-3"><span class="text-slate-400 block text-[11px]">Address</span><strong class="text-slate-700">{{ $pg['address'] ?? 'N/A' }}</strong></div>
          </div>
        </div>

        <!-- Rooms & Transfers -->
        <div class="bg-white border border-slate-200 rounded-xl p-4">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3 pb-2 border-b border-slate-100">
            <i class="fa-solid fa-bed text-indigo-500 mr-1.5"></i> Rooms &amp; Occupants ({{ count($rooms) }})
          </h2>
          <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse" style="border-collapse:collapse;">
              <thead>
                <tr class="bg-slate-50 text-slate-600">
                  <th class="p-2 border border-slate-200 text-left">Room</th>
                  <th class="p-2 border border-slate-200 text-left">Category &amp; Floor</th>
                  <th class="p-2 border border-slate-200 text-left">Occupants</th>
                  <th class="p-2 border border-slate-200 text-right">Rate / Night</th>
                </tr>
              </thead>
              <tbody>
                @forelse($rooms as $rm)
                  <tr>
                    <td class="p-2 border border-slate-200 font-mono font-bold text-indigo-700">{{ $rm['room_number'] ?? 'Unassigned' }}</td>
                    <td class="p-2 border border-slate-200 text-slate-700">{{ $rm['category'] ?? '-' }} (Floor {{ $rm['floor'] ?? '1' }})</td>
                    <td class="p-2 border border-slate-200 text-slate-700">{{ collect($rm['occupants'] ?? [])->pluck('name')->implode(', ') ?: ($pg['name'] ?? '-') }}</td>
                    <td class="p-2 border border-slate-200 text-right font-mono font-bold">₹ {{ number_format(round((float)($rm['rate'] ?? 0)), 0) }}</td>
                  </tr>
                @empty
                  <tr><td colspan="4" class="p-3 border border-slate-200 text-center text-slate-400">No rooms assigned.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          @if(count($transfers) > 0)
            <div class="mt-3 text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg p-2.5">
              <strong>Room Swipes / Transfers:</strong>
              @foreach($transfers as $tf)
                <span class="inline-block ml-2 font-mono">R{{ $tf['from_room'] ?? $tf['from'] ?? '' }} &rarr; R{{ $tf['to_room'] ?? $tf['to'] ?? '' }} ({{ $tf['date'] ?? '' }})</span>
              @endforeach
            </div>
          @endif
        </div>

        <!-- Food Orders -->
        <div class="bg-white border border-slate-200 rounded-xl p-4">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3 pb-2 border-b border-slate-100">
            <i class="fa-solid fa-utensils text-amber-600 mr-1.5"></i> Food &amp; Dining Orders ({{ count($foodOrders) }})
          </h2>
          <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse" style="border-collapse:collapse;">
              <thead>
                <tr class="bg-slate-50 text-slate-600">
                  <th class="p-2 border border-slate-200 text-left">Bill #</th>
                  <th class="p-2 border border-slate-200 text-left">Date</th>
                  <th class="p-2 border border-slate-200 text-left">Items</th>
                  <th class="p-2 border border-slate-200 text-center">Payment</th>
                  <th class="p-2 border border-slate-200 text-right">Amount</th>
                </tr>
              </thead>
              <tbody>
                @forelse($foodOrders as $fo)
                  <tr>
                    <td class="p-2 border border-slate-200 font-mono font-bold text-slate-800">{{ $fo['order_number'] }}</td>
                    <td class="p-2 border border-slate-200 text-slate-500">{{ $fo['date_short'] ?? $fo['date'] ?? '-' }}</td>
                    <td class="p-2 border border-slate-200 text-slate-700">{{ $fo['items_summary'] ?: '-' }}</td>
                    <td class="p-2 border border-slate-200 text-center text-[11px]">{{ $fo['payment_status'] }}</td>
                    <td class="p-2 border border-slate-200 text-right font-mono font-bold">₹ {{ number_format(round((float)($fo['total_amount'] ?? 0)), 0) }}</td>
                  </tr>
                @empty
                  <tr><td colspan="5" class="p-3 border border-slate-200 text-center text-slate-400">No food orders recorded.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

        <!-- Extra Services -->
        <div class="bg-white border border-slate-200 rounded-xl p-4">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3 pb-2 border-b border-slate-100">
            <i class="fa-solid fa-bell-concierge text-purple-600 mr-1.5"></i> Extra Services ({{ count($extraServices) }})
          </h2>
          <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse" style="border-collapse:collapse;">
              <thead>
                <tr class="bg-slate-50 text-slate-600">
                  <th class="p-2 border border-slate-200 text-left">Order #</th>
                  <th class="p-2 border border-slate-200 text-left">Service Items</th>
                  <th class="p-2 border border-slate-200 text-center">Payment</th>
                  <th class="p-2 border border-slate-200 text-right">Amount</th>
                </tr>
              </thead>
              <tbody>
                @forelse($extraServices as $es)
                  <tr>
                    <td class="p-2 border border-slate-200 font-mono font-bold text-slate-800">{{ $es['order_number'] }}</td>
                    <td class="p-2 border border-slate-200 text-slate-700">{{ $es['items_summary'] ?: '-' }}</td>
                    <td class="p-2 border border-slate-200 text-center text-[11px]">{{ $es['payment_status'] }}</td>
                    <td class="p-2 border border-slate-200 text-right font-mono font-bold">₹ {{ number_format(round((float)($es['total_amount'] ?? 0)), 0) }}</td>
                  </tr>
                @empty
                  <tr><td colspan="4" class="p-3 border border-slate-200 text-center text-slate-400">No extra services recorded.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

      </div>

      <!-- Right Column: Billing & Payments -->
      <div class="lg:col-span-5 flex flex-col gap-4">

        <!-- Costing & Tax Breakdown -->
        <div class="bg-white border border-slate-200 rounded-xl p-4">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3 pb-2 border-b border-slate-100">
            <i class="fa-solid fa-calculator text-emerald-600 mr-1.5"></i> Costing &amp; Tax Breakdown
          </h2>
          <div class="space-y-2 text-xs">
            <div class="flex justify-between"><span class="text-slate-600">Room Tariff ({{ $folio['total_nights'] }}N)</span><strong class="font-mono">₹ {{ number_format(round((float)($folio['room_total_amount'] ?? 0)), 0) }}</strong></div>
            @if(($folio['discount_amount'] ?? 0) > 0)
              <div class="flex justify-between text-rose-600"><span>Room Discount</span><strong class="font-mono">- ₹ {{ number_format(round((float)$folio['discount_amount']), 0) }}</strong></div>
            @endif
            <div class="flex justify-between"><span class="text-slate-600">Room GST ({{ $folio['gst_percentage'] ?? 0 }}%)</span><strong class="font-mono">₹ {{ number_format(round((float)($folio['gst_amount'] ?? 0)), 0) }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-600">Food &amp; Dining (Folio)</span><strong class="font-mono">₹ {{ number_format($folioFoodAmt, 0) }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-600">Extra Services</span><strong class="font-mono">₹ {{ number_format($folioExtraSvcAmt, 0) }}</strong></div>

            @if($attachOn)
              <div class="mt-2 p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 space-y-1">
                <div class="font-bold text-[11px] uppercase"><i class="fa-solid fa-link mr-1"></i> Food Bill Attached to Room Tariff (Flag = 1)</div>
                <div class="flex justify-between text-[11px]"><span>After Attach Amount:</span><strong class="font-mono">₹ {{ number_format($afterAttachAmt, 0) }}</strong></div>
                <div class="flex justify-between text-[11px]"><span>Attach Service Charge:</span><strong class="font-mono">₹ {{ number_format($attachSvcCharge, 0) }}</strong></div>
              </div>
            @endif

            <div class="pt-2 border-t border-slate-200 flex justify-between text-sm font-bold text-slate-900">
              <span>Grand Total</span>
              <span class="font-mono">₹ {{ number_format($grandTotal, 0) }}</span>
            </div>
            <div class="flex justify-between text-emerald-700 font-semibold">
              <span>Total Paid (Advance + Settlements)</span>
              <span class="font-mono">₹ {{ number_format($totalPaid, 0) }}</span>
            </div>
            <div class="pt-2 border-t border-slate-200 flex justify-between text-sm font-bold {{ $netBalance > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
              <span>Remaining Balance</span>
              <span class="font-mono">₹ {{ number_format($netBalance, 0) }}</span>
            </div>
          </div>
        </div>

        <!-- Settlements & Payment History -->
        <div class="bg-white border border-slate-200 rounded-xl p-4">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3 pb-2 border-b border-slate-100">
            <i class="fa-solid fa-money-bill-wave text-emerald-600 mr-1.5"></i> Payments &amp; Settlements ({{ count($settlements) }})
          </h2>
          <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse" style="border-collapse:collapse;">
              <thead>
                <tr class="bg-slate-50 text-slate-600">
                  <th class="p-2 border border-slate-200 text-left">Receipt #</th>
                  <th class="p-2 border border-slate-200 text-left">Mode</th>
                  <th class="p-2 border border-slate-200 text-left">Date</th>
                  <th class="p-2 border border-slate-200 text-right">Amount</th>
                </tr>
              </thead>
              <tbody>
                @forelse($settlements as $st)
                  <tr>
                    <td class="p-2 border border-slate-200 font-mono font-bold text-slate-800">{{ $st['settlement_number'] ?? $st['receipt_number'] ?? '-' }}</td>
                    <td class="p-2 border border-slate-200 text-slate-700">{{ $st['payment_mode'] ?? 'Cash' }}</td>
                    <td class="p-2 border border-slate-200 text-slate-500">{{ $st['date'] ?? '-' }}</td>
                    <td class="p-2 border border-slate-200 text-right font-mono font-bold text-emerald-700">₹ {{ number_format(round((float)($st['amount'] ?? $st['paid_amount'] ?? 0)), 0) }}</td>
                  </tr>
                @empty
                  <tr><td colspan="4" class="p-3 border border-slate-200 text-center text-slate-400">No settlement receipts recorded.</td></tr>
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
