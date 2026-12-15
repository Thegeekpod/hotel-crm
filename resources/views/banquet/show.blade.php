@extends('frontoffice.layouts.app')

@section('title', 'Banquet Booking ' . $booking->booking_number . ' - Hotel Sagar Sonnet')

@push('styles')
<style>
  .bnq-view-table { width: 100%; border-collapse: collapse; }
  .bnq-view-table th, .bnq-view-table td { border: 1px solid #e2e8f0; vertical-align: middle; }
  .bnq-view-table tbody tr:hover { background: #f8fafc; }
</style>
@endpush

@section('content')
@php
  $menuTotal = round((float)$booking->menuItems->sum('total_amount'), 2);
  $grossTotal = round((float)$booking->hall_total + $menuTotal, 2);
  $discountAmt = round((float)($booking->discount_amount ?? 0), 2);
  $grandTotal = max(0, round($grossTotal - $discountAmt, 2));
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
          <form onsubmit="submitAddAdvance(event)" class="p-3 pms-bg-slate-50-70 border-bottom pms-border-slate-200-80 bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-lg-grid-cols-5 gap-2 align-items-end">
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

        <div class="p-3 overflow-x-auto">
          <table class="bnq-view-table w-100 pms-text-xs pms-border-collapse">
            <thead>
              <tr class="pms-bg-slate-50 pms-text-slate-600 pms-text-11px fw-bold text-uppercase">
                <th class="p-2 text-center" style="width:42px;">SL</th>
                <th class="p-2 text-start">Receipt #</th>
                <th class="p-2 text-start">Date &amp; Time</th>
                <th class="p-2 text-start">Type</th>
                <th class="p-2 text-start">Mode</th>
                <th class="p-2 text-start">Ref / Remarks</th>
                <th class="p-2 text-end">Amount (₹)</th>
                <th class="p-2 text-center" style="width:110px;">Receipt</th>
              </tr>
            </thead>
            <tbody>
              @forelse($booking->payments as $i => $pay)
                <tr>
                  <td class="p-2 text-center font-monospace pms-text-slate-500 fw-bold">{{ $i + 1 }}</td>
                  <td class="p-2 font-monospace fw-bold pms-text-indigo-700">{{ $pay->receipt_number }}</td>
                  <td class="p-2 pms-text-slate-700">{{ $pay->paid_at ? $pay->paid_at->format('d M Y, h:i A') : $pay->created_at->format('d M Y, h:i A') }}</td>
                  <td class="p-2">
                    <span class="pms-px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold {{ $pay->payment_type === 'Settlement' ? 'pms-bg-emerald-50 pms-text-emerald-700' : 'pms-bg-indigo-50 pms-text-indigo-700' }}">
                      {{ $pay->payment_type }}
                    </span>
                  </td>
                  <td class="p-2 fw-semibold pms-text-slate-700">{{ $pay->payment_mode }}</td>
                  <td class="p-2 pms-text-slate-600">{{ $pay->reference_no ? $pay->reference_no . ' • ' : '' }}{{ $pay->remarks ?: '-' }}</td>
                  <td class="p-2 text-end font-monospace fw-bold pms-text-emerald-700">₹ {{ number_format((float)$pay->amount, 2) }}</td>
                  <td class="p-2 text-center">
                    <button type="button" onclick='printAdvanceReceipt(@json($pay))' class="pms-h-7 px-2-5 pms-text-11px fw-bold pms-text-slate-700 bg-white border pms-border-slate-300 rounded-2 pms-cursor-pointer">
                      <i class="fa-solid fa-print me-1"></i> Receipt
                    </button>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="p-3 text-center pms-text-slate-400">No advance or payment records yet.</td>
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
            <a href="{{ route('banquet.hall-bookings.menu', $booking->id) }}" class="pms-h-8 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 d-inline-flex align-items-center text-decoration-none shadow-sm">
              <i class="fa-solid fa-plus me-1"></i> Add Food / Menu Items
            </a>
          @endif
        </div>

        <div class="p-3 overflow-x-auto">
          <table class="bnq-view-table w-100 pms-text-xs pms-border-collapse">
            <thead>
              <tr class="pms-bg-slate-50 pms-text-slate-600 pms-text-11px fw-bold text-uppercase">
                <th class="p-2 text-center" style="width:42px;">SL</th>
                <th class="p-2 text-start">Menu / Food Item</th>
                <th class="p-2 text-center">Qty</th>
                <th class="p-2 text-end">Rate (₹)</th>
                <th class="p-2 text-end">Subtotal</th>
                <th class="p-2 text-end">GST</th>
                <th class="p-2 text-end">Total (₹)</th>
                @if($booking->status !== 'Checked Out')
                  <th class="p-2 text-center" style="width:55px;">Del</th>
                @endif
              </tr>
            </thead>
            <tbody>
              @forelse($booking->menuItems as $i => $m)
                <tr>
                  <td class="p-2 text-center font-monospace pms-text-slate-500 fw-bold">{{ $i + 1 }}</td>
                  <td class="p-2 fw-bold pms-text-slate-900">{{ $m->item_name }}</td>
                  <td class="p-2 text-center font-monospace pms-text-slate-700 text-nowrap">
                    @if($booking->status !== 'Checked Out')
                      <div class="d-inline-flex align-items-center gap-1">
                        <button type="button" onclick="updateMenuItemQty({{ $m->id }}, {{ max(1, (int)$m->quantity - 1) }})" class="pms-w-6 pms-h-6 rounded-2 bg-white border pms-border-slate-300 fw-bold pms-cursor-pointer" {{ (int)$m->quantity <= 1 ? 'disabled' : '' }}>-</button>
                        <input type="number" min="1" value="{{ $m->quantity }}" onchange="updateMenuItemQty({{ $m->id }}, this.value)" class="pms-h-6 px-1 pms-text-xs font-monospace text-center rounded-2 border pms-border-slate-200 bg-white" style="width:46px;">
                        <button type="button" onclick="updateMenuItemQty({{ $m->id }}, {{ (int)$m->quantity + 1 }})" class="pms-w-6 pms-h-6 rounded-2 bg-white border pms-border-slate-300 fw-bold pms-cursor-pointer">+</button>
                      </div>
                    @else
                      {{ $m->quantity }}
                    @endif
                  </td>
                  <td class="p-2 text-end font-monospace pms-text-slate-700">₹{{ number_format((float)$m->unit_price, 2) }}</td>
                  <td class="p-2 text-end font-monospace pms-text-slate-700">₹{{ number_format((float)$m->subtotal, 2) }}</td>
                  <td class="p-2 text-end font-monospace pms-text-slate-600">{{ number_format((float)$m->gst_percentage, 0) }}% (₹{{ number_format((float)$m->gst_amount, 2) }})</td>
                  <td class="p-2 text-end font-monospace fw-bold pms-text-amber-700">₹{{ number_format((float)$m->total_amount, 2) }}</td>
                  @if($booking->status !== 'Checked Out')
                    <td class="p-2 text-center">
                      <button type="button" onclick="deleteMenuItem({{ $m->id }})" class="pms-w-7 pms-h-7 rounded-2 pms-bg-rose-50 pms-text-rose-600 border pms-border-rose-200 pms-cursor-pointer"><i class="fa-solid fa-trash pms-text-10px"></i></button>
                    </td>
                  @endif
                </tr>
              @empty
                <tr>
                  <td colspan="{{ $booking->status !== 'Checked Out' ? 8 : 7 }}" class="p-3 text-center pms-text-slate-400">No menu food items added yet.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

    </div>

    <!-- Right 30%: Financial Summary, 3-Type Bills & Inline Bill Settlement -->
    <div class="w-100 d-flex flex-column gap-4" style="flex: 3 1 0%; min-width: 320px;">
      <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
        <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-4 py-3">
          <div class="pms-text-xs fw-bolder text-uppercase pms-tracking-wider">Billing Summary</div>
          <div class="pms-text-10px pms-text-indigo-100">{{ ucfirst($booking->gst_mode) }} {{ number_format((float)$booking->gst_percentage, 0) }}% GST</div>
        </div>

        <div class="p-4 pms-text-xs d-flex flex-column gap-2">
          <div class="d-flex justify-content-between"><span class="pms-text-slate-500">Hall Taxable</span><strong class="font-monospace">₹ {{ number_format((float)$booking->hall_subtotal, 2) }}</strong></div>
          <div class="d-flex justify-content-between"><span class="pms-text-slate-500">Hall GST ({{ number_format((float)$booking->gst_percentage, 0) }}%)</span><strong class="font-monospace">₹ {{ number_format((float)$booking->hall_gst_amount, 2) }}</strong></div>
          <div class="d-flex justify-content-between"><span class="fw-semibold pms-text-slate-800">Hall Total</span><strong class="font-monospace">₹ {{ number_format((float)$booking->hall_total, 2) }}</strong></div>
          <div class="d-flex justify-content-between"><span class="pms-text-amber-700 fw-semibold">Menu Food Total</span><strong class="font-monospace pms-text-amber-700">₹ {{ number_format($menuTotal, 2) }}</strong></div>
          @if($discountAmt > 0)
            <div class="d-flex justify-content-between pms-text-rose-700">
              <span>Overall Discount ({{ ($booking->discount_type ?? 'amount') === 'percentage' ? number_format((float)$booking->discount_value, 2) . '%' : '₹' }})</span>
              <strong class="font-monospace">- ₹ {{ number_format($discountAmt, 2) }}</strong>
            </div>
          @endif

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
            <div class="bs-grid pms-grid-cols-2 gap-2">
              <button type="button" onclick="printBanquetBill('hall')" class="pms-h-8-5 px-2 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-300 rounded-3 pms-cursor-pointer">
                <i class="fa-solid fa-building-columns me-1"></i> Hall Bill
              </button>
              <button type="button" onclick="printBanquetBill('menu')" class="pms-h-8-5 px-2 pms-text-xs fw-bold pms-text-amber-700 pms-bg-amber-50 border pms-border-amber-200-80 rounded-3 pms-cursor-pointer">
                <i class="fa-solid fa-utensils me-1"></i> Menu Bill
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Inline Bill Settlement & Checkout Card -->
      <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
        <div class="px-4 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 d-flex align-items-center justify-content-between">
          <div class="d-flex align-items-center gap-2">
            <i class="fa-solid fa-file-invoice-dollar pms-text-emerald-600"></i>
            <span class="pms-text-xs fw-bold pms-text-slate-800 text-uppercase pms-tracking-wider">Bill Settlement &amp; Checkout</span>
          </div>
          @if($booking->status === 'Checked Out')
            <span class="pms-px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">Settled</span>
          @endif
        </div>

        @if($booking->status !== 'Checked Out')
          <form onsubmit="submitHallCheckout(event)" class="p-4 pms-text-xs d-flex flex-column gap-3">
            <div class="p-3 rounded-3 pms-bg-slate-50 border pms-border-slate-200-80 d-flex justify-content-between align-items-center">
              <span class="fw-semibold pms-text-slate-600">Payable Balance</span>
              <strong class="font-monospace pms-text-sm pms-text-rose-700">₹ {{ number_format($balanceDue, 2) }}</strong>
            </div>

            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Final Settlement Amount (₹) *</label>
              <input type="number" id="co-final-pay" min="0" step="0.01" required value="{{ number_format($balanceDue, 2, '.', '') }}" class="pms-h-9 px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white w-100">
            </div>

            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Payment Mode *</label>
              <select id="co-pay-mode" required class="pms-h-9 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
                @foreach($banquetPaymentModes as $pm)
                  <option value="{{ $pm }}">{{ $pm }}</option>
                @endforeach
              </select>
            </div>

            <div>
              <label class="d-block pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Settlement Remarks</label>
              <input type="text" id="co-remarks" placeholder="Optional settlement note..." class="pms-h-9 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white w-100">
            </div>

            <!-- Overall Discount (after Settlement fields) -->
            <div class="p-3 rounded-3 pms-bg-amber-50 border pms-border-amber-200-80 d-flex flex-column gap-2">
              <div class="d-flex justify-content-between align-items-center">
                <label class="pms-text-10px fw-bold pms-text-amber-800 text-uppercase m-0">Overall Discount</label>
                <span id="co-disc-preview" class="font-monospace pms-text-11px fw-bold pms-text-rose-700">- ₹ {{ number_format($discountAmt, 2) }}</span>
              </div>
              <div class="bs-grid pms-grid-cols-2 gap-2">
                <select id="co-disc-type" onchange="previewBanquetDiscount()" class="pms-h-8-5 px-2 pms-text-xs fw-semibold rounded-3 border pms-border-slate-200 bg-white w-100">
                  <option value="amount" {{ ($booking->discount_type ?? 'amount') === 'amount' ? 'selected' : '' }}>Rupees (₹)</option>
                  <option value="percentage" {{ ($booking->discount_type ?? 'amount') === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                </select>
                <input type="number" id="co-disc-val" min="0" step="0.01" oninput="previewBanquetDiscount()" value="{{ number_format((float)($booking->discount_value ?? 0), 2, '.', '') }}" placeholder="0.00" class="pms-h-8-5 px-2-5 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white w-100">
              </div>
              <button type="button" onclick="saveBanquetDiscount()" class="w-100 pms-h-8 pms-text-11px fw-bold pms-text-amber-800 bg-white border pms-border-amber-300 rounded-3 pms-cursor-pointer">
                <i class="fa-solid fa-tag me-1"></i> Save Discount to Bill
              </button>
            </div>

            <button type="submit" class="w-100 pms-h-10 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 rounded-3 border-0 shadow-sm pms-cursor-pointer">
              <i class="fa-solid fa-check-double me-1"></i> Settle Bill &amp; Checkout Hall
            </button>
          </form>
        @else
          <div class="p-4 pms-text-xs d-flex flex-column gap-2">
            <div class="p-3 rounded-3 pms-bg-emerald-50 border pms-border-emerald-200 pms-text-emerald-800 fw-semibold">
              <i class="fa-solid fa-circle-check me-1"></i> Bill settled and hall is now Available.
            </div>
            <div class="d-flex justify-content-between"><span class="pms-text-slate-500">Invoice #</span><strong class="font-monospace">{{ $booking->invoice_number ?: '-' }}</strong></div>
            <div class="d-flex justify-content-between"><span class="pms-text-slate-500">Checked Out At</span><strong>{{ $booking->checked_out_at ? $booking->checked_out_at->format('d M Y, h:i A') : '-' }}</strong></div>
            @if($discountAmt > 0)
              <div class="d-flex justify-content-between"><span class="pms-text-slate-500">Overall Discount</span><strong class="font-monospace pms-text-rose-700">- ₹ {{ number_format($discountAmt, 2) }}</strong></div>
            @endif
            <div class="d-flex justify-content-between"><span class="pms-text-slate-500">Total Paid</span><strong class="font-monospace pms-text-emerald-700">₹ {{ number_format($paidAmount, 2) }}</strong></div>
          </div>
        @endif
      </div>
    </div>

  </div>
</main>

@push('scripts')
@include('banquet.includes.bill-print-template')
<script>
  const SHOW_BOOKING = @json($booking, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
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

  async function updateMenuItemQty(menuItemId, newQty) {
    const qty = Math.max(1, Math.floor(Number(newQty || 1)));
    const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${SHOW_BOOKING.id}/menu-items/${menuItemId}`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
      body: JSON.stringify({ quantity: qty }),
    });
    const json = await res.json();
    if (!res.ok || !json.success) {
      Swal.fire('Stock / Qty Error', json.message || 'Could not update quantity.', 'warning').then(() => window.location.reload());
      return;
    }
    window.location.reload();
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
    window.openBanquetPrintWindow(window.buildBanquetPaymentReceiptDocument(SHOW_BOOKING, pay));
  }

  function printBanquetBill(mode) {
    window.openBanquetPrintWindow(window.buildBanquetBillDocument(SHOW_BOOKING, mode));
  }

  function previewBanquetDiscount() {
    const typeEl = document.getElementById('co-disc-type');
    const valEl = document.getElementById('co-disc-val');
    const prevEl = document.getElementById('co-disc-preview');
    const payEl = document.getElementById('co-final-pay');
    if (!typeEl || !valEl) return;

    const gross = {{ number_format($grossTotal, 2, '.', '') }};
    const paid = {{ number_format($paidAmount, 2, '.', '') }};
    const type = typeEl.value;
    const val = Math.max(0, Number(valEl.value || 0));
    const discAmt = type === 'percentage'
      ? Math.round(gross * (Math.min(100, val) / 100) * 100) / 100
      : Math.round(Math.min(gross, val) * 100) / 100;
    const due = Math.max(0, Math.round((gross - discAmt - paid) * 100) / 100);

    if (prevEl) prevEl.textContent = '- ' + bInr(discAmt);
    if (payEl) payEl.value = due.toFixed(2);
  }

  async function saveBanquetDiscount() {
    const type = document.getElementById('co-disc-type')?.value || 'amount';
    const val = Number(document.getElementById('co-disc-val')?.value || 0);
    const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${SHOW_BOOKING.id}/discount`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
      body: JSON.stringify({ discount_type: type, discount_value: val }),
    });
    const json = await res.json();
    if (!res.ok || !json.success) { Swal.fire('Error', json.message || 'Failed to save discount.', 'error'); return; }
    Swal.fire({ icon: 'success', title: json.message, timer: 1100, showConfirmButton: false }).then(() => window.location.reload());
  }

  async function submitHallCheckout(e) {
    e.preventDefault();
    const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${SHOW_BOOKING.id}/checkout`, {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
      body: JSON.stringify({
        final_payment: document.getElementById('co-final-pay').value || 0,
        payment_mode: document.getElementById('co-pay-mode').value,
        remarks: document.getElementById('co-remarks').value.trim(),
        discount_type: document.getElementById('co-disc-type')?.value || 'amount',
        discount_value: document.getElementById('co-disc-val')?.value || 0,
      }),
    });
    const json = await res.json();
    if (!res.ok || !json.success) { Swal.fire('Error', json.message || 'Checkout failed.', 'error'); return; }
    Swal.fire({ icon: 'success', title: json.message, timer: 1300, showConfirmButton: false }).then(() => window.location.reload());
  }
</script>
@endpush
@endsection
