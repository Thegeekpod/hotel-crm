@extends('frontoffice.layouts.app')

@section('title', 'Banquet Booking ' . $booking->booking_number . ' - Hotel Sagar Sonnet')

@push('styles')
<style>
  .bnq-table { width: 100%; border-collapse: collapse; }
  .bnq-table th, .bnq-table td { border: 1px solid #cbd5e1 !important; vertical-align: middle; }
  .bnq-table thead th { background: #f8fafc; border-bottom: 1.5px solid #94a3b8 !important; }
  .bnq-table tbody tr:hover { background: #f8fafc; }
</style>
@endpush

@section('content')
@php
  $menuTotal = round((float)$booking->menuItems->sum('total_amount'), 2);
  $grandTotal = round((float)$booking->hall_total + $menuTotal, 2);
  $paidAmount = round((float)$booking->paid_amount, 2);
  $balanceDue = max(0, round($grandTotal - $paidAmount, 2));
@endphp

<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-4">

  <!-- Top Header -->
  <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center pms-gap-3">
      <a href="{{ route('banquet.index') }}" class="pms-w-8-5 pms-h-8-5 rounded-3 bg-white border pms-border-slate-200-80 d-flex align-items-center justify-content-center pms-text-slate-700 text-decoration-none shadow-sm">
        <i class="fa-solid fa-arrow-left pms-text-xs"></i>
      </a>
      <div>
        <div class="d-flex align-items-center gap-2">
          <h1 class="pms-text-base fw-bolder pms-text-slate-900 m-0 font-monospace">{{ $booking->booking_number }}</h1>
          @if($booking->status === 'Checked Out')
            <span class="pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">Checked Out</span>
          @else
            <span class="pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-80">Booked (Hall Occupied)</span>
          @endif
        </div>
        <p class="pms-text-11px pms-text-slate-500 fw-medium m-0">
          {{ $booking->hall->name ?? '-' }} • {{ $booking->guest_name }}{{ $booking->invoice_number ? ' • Invoice: ' . $booking->invoice_number : '' }}
        </p>
      </div>
    </div>

    <a href="{{ route('banquet.index') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-8-5 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 shadow-sm text-decoration-none">
      <i class="fa-solid fa-list pms-text-slate-500"></i> All Bookings
    </a>
  </div>

  <!-- Main 70% Left / 30% Right Layout -->
  <div class="d-flex flex-column flex-lg-row gap-4 align-items-start">

    <!-- Left 70%: Dossier + Advances + Menu Items -->
    <div class="pms-min-w-0 w-100 d-flex flex-column gap-4" style="flex: 7 1 0%;">

      <!-- 1. Booking Dossier (Guest + Hall & Schedule) -->
      <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
        <div class="px-4 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 d-flex align-items-center gap-2">
          <i class="fa-solid fa-id-card pms-text-indigo-600"></i>
          <span class="pms-text-xs fw-bold pms-text-slate-800 text-uppercase pms-tracking-wider">Booking &amp; Event Dossier</span>
        </div>
        <div class="p-4 pms-text-xs bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-lg-grid-cols-4 pms-gap-3">
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Guest Name</span><strong class="pms-text-slate-900">{{ $booking->guest_name }}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Phone</span><strong class="font-monospace">{{ $booking->guest_phone ?: '-' }}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Email</span><strong>{{ $booking->guest_email ?: '-' }}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Event Type</span><strong>{{ $booking->event_type ?: '-' }}</strong></div>

          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Banquet Hall</span><strong class="pms-text-indigo-700">{{ $booking->hall->name ?? '-' }}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Guest Capacity</span><strong class="font-monospace">{{ $booking->guest_capacity }} Pax</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Event Date</span><strong>{{ $booking->booking_date ? $booking->booking_date->format('d M Y') : '-' }}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Time &amp; Hours</span><strong class="font-monospace">{{ $booking->start_time }} → {{ $booking->end_time }} ({{ number_format((float)$booking->duration_hours, 1) }}h)</strong></div>

          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Company Name</span><strong>{{ $booking->company_name ?: '-' }}</strong></div>
          <div><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Company GSTIN</span><strong class="font-monospace">{{ $booking->gst_number ?: '-' }}</strong></div>
          <div class="pms-col-span-2"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Address / Remarks</span><strong>{{ $booking->guest_address ?: '-' }}{{ $booking->remarks ? ' • ' . $booking->remarks : '' }}</strong></div>
        </div>
      </div>

      <!-- 2. Advance & Payment Records -->
      <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
        <div class="px-4 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 d-flex flex-wrap align-items-center justify-content-between gap-2">
          <div class="d-flex align-items-center gap-2">
            <i class="fa-solid fa-receipt pms-text-emerald-600"></i>
            <span class="pms-text-xs fw-bold pms-text-slate-800 text-uppercase pms-tracking-wider">Advance &amp; Payment Records ({{ $booking->payments->count() }})</span>
          </div>
          <span class="pms-text-10px pms-text-slate-500 fw-medium">Print separate Advance / Payment Receipt for each entry</span>
        </div>

        @if($booking->status !== 'Checked Out')
          <form onsubmit="submitAddAdvance(event)" class="p-3 pms-bg-slate-50-70 border-bottom pms-border-slate-200-80 bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-lg-grid-cols-5 pms-gap-2 align-items-end">
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Advance (₹) *</label>
              <input type="number" id="adv-amount" min="1" step="0.01" required placeholder="Amount" class="pms-h-8-5 px-2.5 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white w-100">
            </div>
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Payment Mode *</label>
              <select id="adv-mode" required class="pms-h-8-5 px-2.5 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
                @foreach($banquetPaymentModes as $pm)
                  <option value="{{ $pm }}">{{ $pm }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Ref #</label>
              <input type="text" id="adv-ref" placeholder="UPI / Ref #" class="pms-h-8-5 px-2.5 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
            </div>
            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Remarks</label>
              <input type="text" id="adv-remarks" placeholder="Note..." class="pms-h-8-5 px-2.5 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
            </div>
            <div>
              <button type="submit" class="w-100 pms-h-8-5 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 rounded-3 border-0 pms-cursor-pointer">
                + Add Advance
              </button>
            </div>
          </form>
        @endif

        <div class="overflow-x-auto">
          <table class="bnq-table pms-text-xs">
            <thead>
              <tr class="pms-text-11px fw-bold pms-text-slate-600 text-uppercase">
                <th class="py-2-5 px-2 text-center" style="width:42px;">SL</th>
                <th class="py-2-5 px-3">Receipt #</th>
                <th class="py-2-5 px-3">Date &amp; Time</th>
                <th class="py-2-5 px-3">Type</th>
                <th class="py-2-5 px-3">Mode</th>
                <th class="py-2-5 px-3">Ref / Remarks</th>
                <th class="py-2-5 px-3 text-end">Amount (₹)</th>
                <th class="py-2-5 px-3 text-center" style="width:110px;">Receipt</th>
              </tr>
            </thead>
            <tbody>
              @forelse($booking->payments as $i => $pay)
                <tr>
                  <td class="py-2-5 px-2 text-center font-monospace pms-text-slate-500 fw-bold">{{ $i + 1 }}</td>
                  <td class="py-2-5 px-3 font-monospace fw-bold pms-text-indigo-700">{{ $pay->receipt_number }}</td>
                  <td class="py-2-5 px-3">{{ $pay->paid_at ? $pay->paid_at->format('d M Y, h:i A') : $pay->created_at->format('d M Y, h:i A') }}</td>
                  <td class="py-2-5 px-3">
                    <span class="pms-px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold {{ $pay->payment_type === 'Settlement' ? 'pms-bg-emerald-50 pms-text-emerald-700' : 'pms-bg-indigo-50 pms-text-indigo-700' }}">
                      {{ $pay->payment_type }}
                    </span>
                  </td>
                  <td class="py-2-5 px-3 fw-semibold">{{ $pay->payment_mode }}</td>
                  <td class="py-2-5 px-3 pms-text-slate-600">{{ $pay->reference_no ? $pay->reference_no . ' • ' : '' }}{{ $pay->remarks ?: '-' }}</td>
                  <td class="py-2-5 px-3 text-end font-monospace fw-bold pms-text-emerald-700">₹ {{ number_format((float)$pay->amount, 2) }}</td>
                  <td class="py-2-5 px-2 text-center">
                    <button type="button" onclick='printAdvanceReceipt(@json($pay))' class="pms-h-7 px-2.5 pms-text-11px fw-bold pms-text-slate-700 bg-white border pms-border-slate-300 rounded-2 pms-cursor-pointer">
                      <i class="fa-solid fa-print me-1"></i> Receipt
                    </button>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="py-4 text-center pms-text-slate-400">No advance or payment records yet.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <!-- 3. Banquet Menu / Food Items -->
      <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
        <div class="px-4 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 d-flex flex-wrap align-items-center justify-content-between gap-2">
          <div class="d-flex align-items-center gap-2">
            <i class="fa-solid fa-utensils pms-text-amber-600"></i>
            <span class="pms-text-xs fw-bold pms-text-slate-800 text-uppercase pms-tracking-wider">Banquet Menu / Food Items ({{ $booking->menuItems->count() }})</span>
          </div>
          @if($booking->status !== 'Checked Out')
            <div class="d-flex align-items-center gap-2">
              <a href="{{ route('banquet.hall-bookings.menu', $booking->id) }}" class="pms-h-7 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 d-inline-flex align-items-center text-decoration-none">
                <i class="fa-solid fa-utensils me-1"></i> Open POS Menu Page
              </a>
              <button type="button" onclick="appendMenuDraftRow()" class="pms-h-7 px-2.5 pms-text-xs fw-bold pms-text-indigo-700 pms-bg-indigo-50 border pms-border-indigo-200 rounded-3 pms-cursor-pointer">
                + Add Row
              </button>
            </div>
          @endif
        </div>

        @if($booking->status !== 'Checked Out')
          <div class="p-3 pms-bg-slate-50-70 border-bottom pms-border-slate-200-80">
            <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-7 pms-gap-2 px-2 pb-1 pms-text-10px fw-bold pms-text-slate-500 text-uppercase">
              <span>POS Menu</span>
              <span>Item Name *</span>
              <span class="text-center">Qty *</span>
              <span>Unit Rate (₹) *</span>
              <span>GST %</span>
              <span class="text-end">Line Total (₹)</span>
              <span class="text-center">Del</span>
            </div>
            <div id="menu-draft-rows" class="d-flex flex-column gap-2 mb-2"></div>
            <div class="d-flex align-items-center justify-content-between pt-1">
              <div class="pms-text-xs fw-bold pms-text-slate-700">
                Draft Total: <span id="menu-draft-grand-total" class="font-monospace pms-text-amber-700">₹ 0.00</span>
              </div>
              <button type="button" onclick="saveMenuItems()" class="pms-h-8 px-4 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 border-0 pms-cursor-pointer">
                Save Added Menu Items
              </button>
            </div>
          </div>
        @endif

        <div class="overflow-x-auto">
          <table class="bnq-table pms-text-xs">
            <thead>
              <tr class="pms-text-11px fw-bold pms-text-slate-600 text-uppercase">
                <th class="py-2-5 px-2 text-center" style="width:42px;">SL</th>
                <th class="py-2-5 px-3">Menu / Food Item</th>
                <th class="py-2-5 px-2 text-center">Qty</th>
                <th class="py-2-5 px-3 text-end">Rate (₹)</th>
                <th class="py-2-5 px-3 text-end">Subtotal</th>
                <th class="py-2-5 px-3 text-end">GST</th>
                <th class="py-2-5 px-3 text-end">Total (₹)</th>
                @if($booking->status !== 'Checked Out')
                  <th class="py-2-5 px-2 text-center" style="width:55px;">Del</th>
                @endif
              </tr>
            </thead>
            <tbody>
              @forelse($booking->menuItems as $i => $m)
                <tr>
                  <td class="py-2-5 px-2 text-center font-monospace pms-text-slate-500 fw-bold">{{ $i + 1 }}</td>
                  <td class="py-2-5 px-3 fw-bold pms-text-slate-900">{{ $m->item_name }}</td>
                  <td class="py-2-5 px-2 text-center font-monospace">{{ $m->quantity }}</td>
                  <td class="py-2-5 px-3 text-end font-monospace">₹{{ number_format((float)$m->unit_price, 2) }}</td>
                  <td class="py-2-5 px-3 text-end font-monospace">₹{{ number_format((float)$m->subtotal, 2) }}</td>
                  <td class="py-2-5 px-3 text-end font-monospace">{{ number_format((float)$m->gst_percentage, 0) }}% (₹{{ number_format((float)$m->gst_amount, 2) }})</td>
                  <td class="py-2-5 px-3 text-end font-monospace fw-bold pms-text-amber-700">₹{{ number_format((float)$m->total_amount, 2) }}</td>
                  @if($booking->status !== 'Checked Out')
                    <td class="py-2-5 px-2 text-center">
                      <button type="button" onclick="deleteMenuItem({{ $m->id }})" class="pms-w-7 pms-h-7 rounded-2 pms-bg-rose-50 pms-text-rose-600 border pms-border-rose-200 pms-cursor-pointer"><i class="fa-solid fa-trash pms-text-10px"></i></button>
                    </td>
                  @endif
                </tr>
              @empty
                <tr>
                  <td colspan="{{ $booking->status !== 'Checked Out' ? 8 : 7 }}" class="py-4 text-center pms-text-slate-400">No menu food items added yet.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

    </div>

    <!-- Right 30%: Financial Summary, 3-Type Bills & Checkout -->
    <div class="w-100" style="flex: 3 1 0%; min-width: 310px;">
      <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
        <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-4 py-3">
          <div class="pms-text-xs fw-bolder text-uppercase pms-tracking-wider">Billing &amp; Settlement</div>
          <div class="pms-text-10px pms-text-indigo-100">{{ ucfirst($booking->gst_mode) }} {{ number_format((float)$booking->gst_percentage, 0) }}% GST</div>
        </div>

        <div class="p-4 pms-text-xs d-flex flex-column gap-2.5">
          <div class="d-flex justify-content-between"><span class="pms-text-slate-500">Hall Taxable</span><strong class="font-monospace">₹ {{ number_format((float)$booking->hall_subtotal, 2) }}</strong></div>
          <div class="d-flex justify-content-between"><span class="pms-text-slate-500">Hall GST ({{ number_format((float)$booking->gst_percentage, 0) }}%)</span><strong class="font-monospace">₹ {{ number_format((float)$booking->hall_gst_amount, 2) }}</strong></div>
          <div class="d-flex justify-content-between"><span class="fw-semibold pms-text-slate-800">Hall Total</span><strong class="font-monospace">₹ {{ number_format((float)$booking->hall_total, 2) }}</strong></div>
          <div class="d-flex justify-content-between"><span class="pms-text-amber-700 fw-semibold">Menu Food Total</span><strong class="font-monospace pms-text-amber-700">₹ {{ number_format($menuTotal, 2) }}</strong></div>

          <div class="d-flex justify-content-between border-top pms-border-slate-200 pt-2 pms-text-sm">
            <span class="fw-bold pms-text-slate-900">Grand Total</span>
            <strong class="font-monospace pms-text-indigo-700">₹ {{ number_format($grandTotal, 2) }}</strong>
          </div>
          <div class="d-flex justify-content-between pms-text-emerald-700">
            <span>Total Paid / Advance</span>
            <strong class="font-monospace">- ₹ {{ number_format($paidAmount, 2) }}</strong>
          </div>
          <div class="d-flex justify-content-between border-top pms-border-slate-200 pt-2 pms-text-sm pms-text-rose-700">
            <span class="fw-bold">Balance Due</span>
            <strong class="font-monospace">₹ {{ number_format($balanceDue, 2) }}</strong>
          </div>

          <!-- Print Bills -->
          <div class="border-top pms-border-slate-200 pt-3 mt-1 d-flex flex-column gap-2">
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Print A4 Tax Invoices (Original + Duplicate)</div>
            <button type="button" onclick="printBanquetBill('overall')" class="w-100 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 border-0 shadow-sm pms-cursor-pointer">
              <i class="fa-solid fa-print me-1"></i> Overall Bill (Hall + Menu)
            </button>
            <div class="bs-grid pms-grid-cols-2 pms-gap-2">
              <button type="button" onclick="printBanquetBill('hall')" class="pms-h-8-5 px-2 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-300 rounded-3 pms-cursor-pointer">
                <i class="fa-solid fa-building-columns me-1"></i> Hall Bill
              </button>
              <button type="button" onclick="printBanquetBill('menu')" class="pms-h-8-5 px-2 pms-text-xs fw-bold pms-text-amber-700 pms-bg-amber-50 border pms-border-amber-200-80 rounded-3 pms-cursor-pointer">
                <i class="fa-solid fa-utensils me-1"></i> Menu Bill
              </button>
            </div>
          </div>

          @if($booking->status !== 'Checked Out')
            <button type="button" onclick="openCheckoutModal()" class="w-100 pms-h-10 mt-2 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 rounded-3 border-0 shadow-sm pms-cursor-pointer">
              <i class="fa-solid fa-check-double me-1"></i> Checkout &amp; Free Hall
            </button>
          @endif
        </div>
      </div>
    </div>

  </div>
</main>

<!-- Checkout Modal -->
<div id="checkout-hall-modal" class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" onclick="if(event.target===this) closeCheckoutModal()">
  <div class="bg-white rounded-4 shadow-lg border pms-border-slate-100 w-100 pms-max-w-md overflow-hidden">
    <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-4 py-3 d-flex justify-content-between align-items-center">
      <div>
        <h4 class="pms-text-base fw-bolder text-white m-0">Checkout Banquet Hall</h4>
        <div class="pms-text-xs pms-text-indigo-100 fw-medium">{{ $booking->booking_number }} • {{ $booking->hall->name ?? '' }}</div>
      </div>
      <button type="button" onclick="closeCheckoutModal()" class="pms-w-8 pms-h-8 rounded-2 pms-bg-white-10 text-white border-0 pms-text-xl pms-cursor-pointer lh-1">&times;</button>
    </div>
    <form onsubmit="submitHallCheckout(event)" class="p-4 pms-bg-slate-50 d-flex flex-column gap-3">
      <div class="p-3 rounded-3 bg-white border pms-border-slate-200-80 pms-text-xs d-flex flex-column gap-1.5 shadow-sm">
        <div class="d-flex justify-content-between"><span>Hall Total:</span><strong class="font-monospace">₹ {{ number_format((float)$booking->hall_total, 2) }}</strong></div>
        <div class="d-flex justify-content-between"><span>Menu Food Total:</span><strong class="font-monospace">₹ {{ number_format($menuTotal, 2) }}</strong></div>
        <div class="d-flex justify-content-between border-top pt-1.5"><span>Grand Total:</span><strong class="font-monospace">₹ {{ number_format($grandTotal, 2) }}</strong></div>
        <div class="d-flex justify-content-between pms-text-emerald-700"><span>Already Paid:</span><strong class="font-monospace">₹ {{ number_format($paidAmount, 2) }}</strong></div>
        <div class="d-flex justify-content-between pms-text-rose-700 fw-bold pms-text-sm border-top pt-1.5"><span>Balance Due:</span><strong class="font-monospace">₹ {{ number_format($balanceDue, 2) }}</strong></div>
      </div>
      <div class="bg-white border pms-border-slate-200-80 rounded-3 p-3 d-flex flex-column gap-2.5 shadow-sm">
        <div>
          <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Final Payment Receiving (₹) *</label>
          <input type="number" id="co-final-pay" min="0" step="0.01" required value="{{ number_format($balanceDue, 2, '.', '') }}" class="pms-h-9-5 px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white w-100">
        </div>
        <div>
          <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Payment Mode *</label>
          <select id="co-pay-mode" required class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
            @foreach($banquetPaymentModes as $pm)
              <option value="{{ $pm }}">{{ $pm }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Checkout Remarks</label>
          <input type="text" id="co-remarks" placeholder="Optional settlement note" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
        </div>
      </div>
      <div class="d-flex justify-content-end gap-2 pt-1">
        <button type="button" onclick="closeCheckoutModal()" class="pms-h-9 px-4 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-200-80 rounded-3 pms-cursor-pointer">Cancel</button>
        <button type="submit" class="pms-h-9 px-4 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 rounded-3 border-0 shadow-sm pms-cursor-pointer">Confirm Checkout &amp; Free Hall</button>
      </div>
    </form>
  </div>
</div>

@push('scripts')
<script>
  const SHOW_BOOKING = @json($booking, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
  const SHOW_POS_ITEMS = @json($posItems, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
  const SHOW_GST_OPTIONS = @json($gstOptions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
  const BANQUET_BASE_URL = @json(url('banquet'));
  const BANQUET_CSRF = @json(csrf_token());
  const BANQUET_LOGO = @json(asset('bill-logo.png'));
  const BANQUET_USER = @json(auth()->user()->name ?? 'Banquet Desk');

  const bEsc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
  const bInr = (n) => '₹ ' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  function bNumToWords(num) {
    const n = Math.round(Number(num || 0));
    if (n <= 0) return 'Rupees Zero Only';
    const a = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    const b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    const two = (v) => v < 20 ? a[v] : b[Math.floor(v / 10)] + (v % 10 ? ' ' + a[v % 10] : '');
    const three = (v) => (Math.floor(v / 100) ? a[Math.floor(v / 100)] + ' Hundred' + (v % 100 ? ' ' : '') : '') + (v % 100 ? two(v % 100) : '');
    let rem = n, parts = [];
    const crore = Math.floor(rem / 10000000); rem %= 10000000;
    const lakh = Math.floor(rem / 100000); rem %= 100000;
    const thou = Math.floor(rem / 1000); rem %= 1000;
    if (crore) parts.push(three(crore) + ' Crore');
    if (lakh) parts.push(two(lakh) + ' Lakh');
    if (thou) parts.push(two(thou) + ' Thousand');
    if (rem) parts.push(three(rem));
    return 'Rupees ' + parts.join(' ').trim() + ' and Zero Paise Only';
  }

  function recalcMenuDraftRow(el) {
    const row = el ? el.closest('.menu-draft-row') : null;
    if (row) {
      const qty = Number(row.querySelector('.md-qty')?.value || 0);
      const price = Number(row.querySelector('.md-price')?.value || 0);
      const gst = Number(row.querySelector('.md-gst')?.value || 0);
      const sub = qty * price;
      const tot = sub + (sub * (gst / 100));
      const out = row.querySelector('.md-line-total');
      if (out) out.textContent = bInr(tot);
    }
    let grand = 0;
    document.querySelectorAll('#menu-draft-rows .menu-draft-row').forEach(r => {
      const q = Number(r.querySelector('.md-qty')?.value || 0);
      const p = Number(r.querySelector('.md-price')?.value || 0);
      const g = Number(r.querySelector('.md-gst')?.value || 0);
      const s = q * p;
      grand += s + (s * (g / 100));
    });
    const grandEl = document.getElementById('menu-draft-grand-total');
    if (grandEl) grandEl.textContent = bInr(grand);
  }

  function appendMenuDraftRow() {
    const container = document.getElementById('menu-draft-rows');
    if (!container) return;
    const posOpts = '<option value="">-- Pick POS Item or Custom --</option>' +
      SHOW_POS_ITEMS.map(p => `<option value="${p.id}" data-name="${bEsc(p.name)}" data-price="${p.price}">${bEsc(p.name)} (₹${p.price})</option>`).join('');
    const gstOpts = SHOW_GST_OPTIONS.map(g => `<option value="${g}" ${Number(g) === 5 ? 'selected' : ''}>${Number(g)}% GST</option>`).join('');
    const row = document.createElement('div');
    row.className = 'menu-draft-row bs-grid pms-grid-cols-1 pms-lg-grid-cols-7 pms-gap-2 align-items-center p-2 rounded-3 bg-white border pms-border-slate-200-80';
    row.innerHTML = `
      <select onchange="onPosPick(this)" class="pms-h-8 px-2 pms-text-xs rounded-3 border pms-border-slate-200 bg-white">${posOpts}</select>
      <input type="text" class="md-name pms-h-8 px-2 pms-text-xs rounded-3 border pms-border-slate-200 bg-white" placeholder="Item Name *" required>
      <input type="hidden" class="md-pos-id" value="">
      <input type="number" oninput="recalcMenuDraftRow(this)" onchange="recalcMenuDraftRow(this)" class="md-qty pms-h-8 px-2 pms-text-xs font-monospace text-center rounded-3 border pms-border-slate-200 bg-white" min="1" value="1">
      <input type="number" oninput="recalcMenuDraftRow(this)" onchange="recalcMenuDraftRow(this)" class="md-price pms-h-8 px-2 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white" min="0" step="0.01" placeholder="Rate ₹">
      <select onchange="recalcMenuDraftRow(this)" class="md-gst pms-h-8 px-2 pms-text-xs font-monospace rounded-3 border pms-border-slate-200 bg-white">${gstOpts}</select>
      <div class="md-line-total pms-h-8 px-2 d-flex align-items-center justify-content-end pms-text-xs font-monospace fw-bold pms-text-amber-700 pms-bg-amber-50 rounded-3 border pms-border-amber-200-80">₹ 0.00</div>
      <div class="text-center"><button type="button" onclick="const p=this.closest('.menu-draft-row'); p.remove(); recalcMenuDraftRow(null);" class="pms-h-8 px-2 rounded-3 pms-bg-rose-50 pms-text-rose-600 border-0 pms-cursor-pointer"><i class="fa-solid fa-xmark"></i></button></div>
    `;
    container.appendChild(row);
    recalcMenuDraftRow(row.querySelector('.md-qty'));
  }

  function onPosPick(sel) {
    const opt = sel.options[sel.selectedIndex];
    const row = sel.closest('.menu-draft-row');
    if (opt && opt.value) {
      row.querySelector('.md-pos-id').value = opt.value;
      row.querySelector('.md-name').value = opt.dataset.name || '';
      row.querySelector('.md-price').value = opt.dataset.price || '0';
    } else {
      row.querySelector('.md-pos-id').value = '';
    }
    recalcMenuDraftRow(sel);
  }

  document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('menu-draft-rows')) appendMenuDraftRow();
  });

  async function saveMenuItems() {
    const rows = Array.from(document.querySelectorAll('#menu-draft-rows .menu-draft-row'));
    const items = [];
    rows.forEach(r => {
      const name = r.querySelector('.md-name').value.trim();
      const qty = Number(r.querySelector('.md-qty').value || 0);
      const price = Number(r.querySelector('.md-price').value || 0);
      const gst = Number(r.querySelector('.md-gst').value || 0);
      const posId = r.querySelector('.md-pos-id').value || null;
      if (name && qty > 0) items.push({ pos_item_id: posId ? Number(posId) : null, item_name: name, quantity: qty, unit_price: price, gst_percentage: gst });
    });
    if (items.length === 0) { Swal.fire('Info', 'Please enter at least one menu item.', 'info'); return; }
    const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${SHOW_BOOKING.id}/menu-items`, {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF }, body: JSON.stringify({ items }),
    });
    const json = await res.json();
    if (!res.ok || !json.success) { Swal.fire('Error', json.message || 'Failed.', 'error'); return; }
    Swal.fire({ icon: 'success', title: json.message, timer: 1100, showConfirmButton: false }).then(() => window.location.reload());
  }

  async function deleteMenuItem(menuItemId) {
    const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${SHOW_BOOKING.id}/menu-items/${menuItemId}`, {
      method: 'DELETE', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
    });
    if (res.ok) window.location.reload();
  }

  async function submitAddAdvance(e) {
    e.preventDefault();
    const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${SHOW_BOOKING.id}/payments`, {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
      body: JSON.stringify({
        amount: document.getElementById('adv-amount').value,
        payment_mode: document.getElementById('adv-mode').value,
        reference_no: document.getElementById('adv-ref').value.trim(),
        remarks: document.getElementById('adv-remarks').value.trim(),
      }),
    });
    const json = await res.json();
    if (!res.ok || !json.success) { Swal.fire('Error', json.message || 'Failed.', 'error'); return; }
    Swal.fire({ icon: 'success', title: json.message, timer: 1200, showConfirmButton: false }).then(() => window.location.reload());
  }

  function printAdvanceReceipt(pay) {
    const b = SHOW_BOOKING, paidDt = pay.paid_at ? new Date(pay.paid_at).toLocaleString('en-IN') : new Date().toLocaleString('en-IN');
    const renderRcp = (tag) => `<div class="a4-wrap"><div class="a4-header"><div class="a4-logo-box"><img src="${BANQUET_LOGO}" alt="Logo"></div><div class="a4-hotel-info"><div class="h-name">HOTEL SAGAR SONNET</div><div class="h-unit">A unit of Narshima Infrastructure Inn Pvt.Ltd</div><div>H.P.L.Link Road, Manjushree, Basudevpur, Haldia</div><div>Purba Medinipur, West Bengal - 721602</div><div>Phone : 9564900677 / 377 / 277</div></div><div class="a4-logo-spacer"></div></div><div class="a4-title-bar"><div>GST # 19AAHCN4907F1ZD</div><div class="t-center">BANQUET ${bEsc((pay.payment_type || 'ADVANCE').toUpperCase())} RECEIPT</div><div class="t-right">${tag}</div></div><div class="a4-meta-box"><table class="a4-meta-left"><tr><td class="lbl">Receipt No.</td><td>: <strong>${bEsc(pay.receipt_number)}</strong></td></tr><tr><td class="lbl">Received From</td><td>: <strong>${bEsc(b.guest_name)}</strong></td></tr><tr><td class="lbl">Company</td><td>: ${bEsc(b.company_name || '-')}</td></tr><tr><td class="lbl">Phone</td><td>: ${bEsc(b.guest_phone || '-')}</td></tr></table><table class="a4-meta-right"><tr><td class="lbl">Booking #</td><td>: <strong>${bEsc(b.booking_number)}</strong></td></tr><tr><td class="lbl">Banquet Hall</td><td>: <strong>${bEsc(b.hall?.name || '-')}</strong></td></tr><tr><td class="lbl">Payment Date</td><td>: ${bEsc(paidDt)}</td></tr><tr><td class="lbl">Payment Mode</td><td>: <strong>${bEsc(pay.payment_mode)}</strong></td></tr></table></div><div style="border:1px solid #000;border-top:none;padding:12px 10px;font-size:11.5px;"><div style="display:flex;justify-content:space-between;align-items:center;"><div><div><strong>Amount Received:</strong></div><div style="margin-top:4px;"><strong>In Words:</strong> ${bEsc(bNumToWords(pay.amount))}</div>${pay.reference_no ? `<div style="margin-top:4px;"><strong>Reference #:</strong> ${bEsc(pay.reference_no)}</div>` : ''}${pay.remarks ? `<div style="margin-top:4px;"><strong>Remarks:</strong> ${bEsc(pay.remarks)}</div>` : ''}</div><div style="font-size:18px;font-weight:900;font-family:monospace;border:1.5px solid #000;padding:8px 14px;">${bInr(pay.amount)}</div></div></div><div class="a4-sign-row"><div>GUEST SIGNATURE</div><div>Received By: ${bEsc(pay.received_by || BANQUET_USER)}</div><div>CASHIER / ACCOUNTS SIGNATURE</div></div></div>`;
    const styles = `* { box-sizing:border-box; margin:0; padding:0; } @page { size: A4 portrait; margin: 0; } body { font-family: Arial, Helvetica, sans-serif; color:#000; background:#fff; font-size:11px; } .page-break { page-break-before: always; break-before: page; height: 0; } .a4-wrap { max-width:794px; margin:0 auto; padding:12mm; } .a4-header { display:flex; justify-content:space-between; margin-bottom:6px; } .a4-logo-box, .a4-logo-spacer { width:85px; } .a4-logo-box img { width:76px; height:76px; object-fit:contain; } .a4-hotel-info { flex:1; text-align:center; font-size:10.5px; line-height:1.35; } .h-name { font-size:15px; font-weight:700; } .h-unit { font-weight:700; } .a4-title-bar { display:flex; justify-content:space-between; border-top:1px solid #000; border-bottom:1px solid #000; padding:4px; font-weight:700; } .a4-meta-box { display:flex; justify-content:space-between; gap:16px; border:1px solid #000; border-top:none; padding:8px; } .a4-meta-left, .a4-meta-right { width:49%; border-collapse:collapse; font-size:10.5px; } .a4-meta-left td, .a4-meta-right td { padding:2px; } td.lbl { width:105px; } .a4-sign-row { display:flex; justify-content:space-between; margin-top:32px; font-size:10px; font-weight:700; }`;
    const w = window.open('', '_blank', 'width=920,height=780');
    if (!w) return;
    w.document.open();
    w.document.write('<!DOCTYPE html><html><he' + 'ad><title>Receipt ' + bEsc(pay.receipt_number) + '</title><style>' + styles + '</style></he' + 'ad><bo' + 'dy>' + renderRcp('ORIGINAL') + '<div class="page-break"></div>' + renderRcp('DUPLICATE') + '</bo' + 'dy></html>');
    w.document.close();
  }

  function printBanquetBill(mode) {
    const b = SHOW_BOOKING, menuItems = Array.isArray(b.menu_items) ? b.menu_items : [];
    const hallSub = Number(b.hall_subtotal || 0), hallGst = Number(b.hall_gst_amount || 0), hallTot = Number(b.hall_total || 0);
    const menuSub = menuItems.reduce((s, m) => s + Number(m.subtotal || 0), 0), menuGst = menuItems.reduce((s, m) => s + Number(m.gst_amount || 0), 0), menuTot = menuItems.reduce((s, m) => s + Number(m.total_amount || 0), 0);
    let billTitle = 'BANQUET TAX INVOICE (OVERALL)', taxable = hallSub + menuSub, totalGst = hallGst + menuGst, grandTotal = hallTot + menuTot, rowsHtml = '';
    const bDate = b.booking_date ? String(b.booking_date).slice(0, 10) : '-';
    if (mode === 'hall' || mode === 'overall') rowsHtml += `<tr><td>${bEsc(bDate)}</td><td><strong>Banquet Hall Rental: ${bEsc(b.hall?.name || 'Hall')}</strong><div style="font-size:9.5px;color:#334155;">Capacity: ${b.guest_capacity} Pax | Duration: ${b.duration_hours} hrs</div></td><td class="num">996339</td><td class="num">${bInr(hallSub)}</td><td class="num">${bInr(hallGst)}</td><td class="num"><strong>${bInr(hallTot)}</strong></td></tr>`;
    if (mode === 'menu' || mode === 'overall') menuItems.forEach(m => { rowsHtml += `<tr><td>${bEsc(bDate)}</td><td><strong>${bEsc(m.item_name)}</strong> (${m.quantity} &times; ${bInr(m.unit_price)})</td><td class="num">996331</td><td class="num">${bInr(m.subtotal)}</td><td class="num">${bInr(m.gst_amount)}</td><td class="num"><strong>${bInr(m.total_amount)}</strong></td></tr>`; });
    if (mode === 'hall') { billTitle = 'BANQUET HALL BILL'; taxable = hallSub; totalGst = hallGst; grandTotal = hallTot; }
    else if (mode === 'menu') { billTitle = 'BANQUET MENU (FOOD) BILL'; taxable = menuSub; totalGst = menuGst; grandTotal = menuTot; if (!menuItems.length) rowsHtml = '<tr><td colspan="6" style="text-align:center;padding:18px;">No menu items.</td></tr>'; }
    const cgst = totalGst / 2, sgst = totalGst / 2, paid = Number(b.paid_amount || 0), due = mode === 'overall' ? Math.max(0, grandTotal - paid) : grandTotal;
    const effPct = taxable > 0 ? ((totalGst / taxable) * 100) : 0;
    const halfPctLbl = (effPct / 2).toFixed(2);
    const invNo = b.invoice_number || b.booking_number, invDate = new Date().toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
    const renderPage = (tag) => `<div class="a4-wrap"><div class="a4-header"><div class="a4-logo-box"><img src="${BANQUET_LOGO}" alt="Logo"></div><div class="a4-hotel-info"><div class="h-name">HOTEL SAGAR SONNET</div><div class="h-unit">A unit of Narshima Infrastructure Inn Pvt.Ltd</div><div>H.P.L.Link Road, Manjushree, Basudevpur, Haldia</div><div>Purba Medinipur, West Bengal - 721602</div><div>Phone : 9564900677 / 377 / 277</div></div><div class="a4-logo-spacer"></div></div><div class="a4-title-bar"><div>GST # 19AAHCN4907F1ZD</div><div class="t-center">${billTitle}</div><div class="t-right">${tag}</div></div><div class="a4-meta-box"><table class="a4-meta-left"><tr><td class="lbl">Guest Name</td><td>: <strong>${bEsc(b.guest_name)}</strong></td></tr><tr><td class="lbl">Company</td><td>: ${bEsc(b.company_name || '-')}</td></tr><tr><td class="lbl">Phone</td><td>: ${bEsc(b.guest_phone || '-')}</td></tr><tr><td class="lbl">GST #</td><td>: ${bEsc(b.gst_number || '-')}</td></tr></table><table class="a4-meta-right"><tr><td class="lbl">Hall Name</td><td>: <strong>${bEsc(b.hall?.name || '-')}</strong></td></tr><tr><td class="lbl">Booking #</td><td>: <strong>${bEsc(b.booking_number)}</strong></td></tr><tr><td class="lbl">Invoice #</td><td>: <strong>${bEsc(invNo)}</strong></td></tr><tr><td class="lbl">Bill Date</td><td>: ${bEsc(invDate)}</td></tr></table></div><div class="a4-ledger-box"><table class="a4-ledger"><thead><tr><th style="width:80px;">Date</th><th>Description</th><th class="num" style="width:65px;">HSN/SAC</th><th class="num" style="width:82px;">Taxable</th><th class="num" style="width:72px;">GST</th><th class="num" style="width:88px;">Total</th></tr></thead><tbody>${rowsHtml}</tbody></table></div><div class="a4-summary-box"><div class="a4-sum-left"><div class="a4-settle"><strong>Status:</strong> ${bEsc(b.status)}<br><strong>Payment Mode:</strong> ${bEsc(b.payment_mode || '-')}</div></div><div class="a4-sum-right"><table class="a4-tot-tbl"><tr><td>Taxable Amount</td><td class="num">${bInr(taxable)}</td></tr><tr><td>CGST (${halfPctLbl}%)</td><td class="num">${bInr(cgst)}</td></tr><tr><td>SGST (${halfPctLbl}%)</td><td class="num">${bInr(sgst)}</td></tr><tr class="bold-row" style="border-top:1px solid #000;"><td>Total Bill Amount</td><td class="num">${bInr(grandTotal)}</td></tr>${mode === 'overall' ? `<tr><td>Less: Paid / Advance</td><td class="num">- ${bInr(paid)}</td></tr><tr class="bold-row" style="border-top:1px solid #000;"><td>Balance Due</td><td class="num">${bInr(due)}</td></tr>` : ''}</table></div></div><div class="a4-words"><strong>Amount in Words :</strong> ${bEsc(bNumToWords(grandTotal))}</div><div class="a4-decl"><div>Prepared By: ${bEsc(BANQUET_USER)}</div></div><div class="a4-sign-row"><div>GUEST SIGNATURE</div><div style="font-weight:700;font-size:12px;">Thank you for celebrating with us.</div><div>CASHIER / BANQUET SIGNATURE</div></div></div>`;
    const styles = `* { box-sizing:border-box; margin:0; padding:0; } @page { size: A4 portrait; margin: 0; } body { font-family: Arial, Helvetica, sans-serif; color:#000; background:#fff; font-size:10.5px; line-height:1.4; } .page-break { page-break-before: always; break-before: page; height: 0; } .a4-wrap { max-width:794px; margin:0 auto; padding:10mm 12mm; } .a4-header { display:flex; justify-content:space-between; margin-bottom:6px; } .a4-logo-box, .a4-logo-spacer { width:85px; } .a4-logo-box img { width:76px; height:76px; object-fit:contain; } .a4-hotel-info { flex:1; text-align:center; font-size:10.5px; line-height:1.35; } .h-name { font-size:15px; font-weight:700; } .h-unit { font-weight:700; } .a4-title-bar { display:flex; justify-content:space-between; border-top:1px solid #000; border-bottom:1px solid #000; padding:3px 4px; font-weight:700; } .a4-meta-box { display:flex; justify-content:space-between; gap:16px; border:1px solid #000; border-top:none; padding:6px 8px; } .a4-meta-left, .a4-meta-right { width:49%; border-collapse:collapse; font-size:10.5px; } .a4-meta-left td, .a4-meta-right td { padding:1.5px 2px; } td.lbl { width:105px; } .a4-ledger-box { border:1px solid #000; border-top:none; min-height:210px; } .a4-ledger { width:100%; border-collapse:collapse; font-size:10px; } .a4-ledger th { border-bottom:1px solid #000; padding:4px 5px; text-align:left; background:#f8fafc; } .a4-ledger td { padding:4px 5px; border-bottom:1px solid #e2e8f0; } .num { text-align:right; font-variant-numeric:tabular-nums; } .a4-summary-box { display:flex; justify-content:space-between; border:1px solid #000; border-top:none; padding:6px 8px; gap:16px; } .a4-sum-left { width:52%; } .a4-sum-right { width:46%; } .a4-tot-tbl { width:100%; border-collapse:collapse; font-size:10.5px; } .a4-tot-tbl td { padding:2px 4px; } .bold-row td { font-weight:700; } .a4-words { border:1px solid #000; border-top:none; padding:4px 8px; font-size:10.5px; } .a4-decl { padding:6px 4px; font-size:10px; } .a4-sign-row { display:flex; justify-content:space-between; margin-top:28px; padding:0 4px; font-size:10px; font-weight:700; }`;
    const w = window.open('', '_blank', 'width=960,height=820');
    if (!w) return;
    w.document.open();
    w.document.write('<!DOCTYPE html><html><he' + 'ad><title>' + bEsc(billTitle) + '</title><style>' + styles + '</style></he' + 'ad><bo' + 'dy>' + renderPage('ORIGINAL') + '<div class="page-break"></div>' + renderPage('DUPLICATE') + '</bo' + 'dy></html>');
    w.document.close();
  }

  function openCheckoutModal() { document.getElementById('checkout-hall-modal').classList.remove('d-none'); }
  function closeCheckoutModal() { document.getElementById('checkout-hall-modal').classList.add('d-none'); }

  async function submitHallCheckout(e) {
    e.preventDefault();
    const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${SHOW_BOOKING.id}/checkout`, {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
      body: JSON.stringify({ final_payment: document.getElementById('co-final-pay').value || 0, payment_mode: document.getElementById('co-pay-mode').value, remarks: document.getElementById('co-remarks').value.trim() }),
    });
    const json = await res.json();
    if (!res.ok || !json.success) { Swal.fire('Error', json.message || 'Checkout failed.', 'error'); return; }
    Swal.fire({ icon: 'success', title: json.message, timer: 1300, showConfirmButton: false }).then(() => window.location.reload());
  }
</script>
@endpush
@endsection
