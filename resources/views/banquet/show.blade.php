@extends('frontoffice.layouts.app')

@section('title', 'Banquet Booking ' . $booking->booking_number . ' - Hotel Sagar Sonnet')

@section('content')
@php
  $menuTotal = round((float)$booking->menuItems->sum('total_amount'), 2);
  $grandTotal = round((float)$booking->hall_total + $menuTotal, 2);
  $paidAmount = round((float)$booking->paid_amount, 2);
  $balanceDue = max(0, round($grandTotal - $paidAmount, 2));
@endphp

<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-6">
  <div class="container-fluid px-0 d-flex flex-column gap-4">

    <!-- 1. Top Header & Actions -->
    <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm pms-p-5 d-flex flex-wrap align-items-center justify-content-between gap-3">
      <div class="d-flex align-items-center pms-gap-3">
        <a href="{{ route('banquet.index') }}" class="pms-w-9 pms-h-9 rounded-3 bg-white border pms-border-slate-200-80 d-flex align-items-center justify-content-center pms-text-slate-700 text-decoration-none shadow-sm">
          <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
          <div class="d-flex align-items-center gap-2">
            <h1 class="pms-text-base fw-bold pms-text-slate-900 mb-0 font-monospace">{{ $booking->booking_number }}</h1>
            @if($booking->status === 'Checked Out')
              <span class="pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">Checked Out</span>
            @else
              <span class="pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-80">Booked (Hall Occupied)</span>
            @endif
          </div>
          <p class="pms-text-xs pms-text-slate-500 fw-medium mb-0">
            {{ $booking->hall->name ?? '-' }} • {{ $booking->guest_name }}{{ $booking->invoice_number ? ' • Inv: ' . $booking->invoice_number : '' }}
          </p>
        </div>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <button type="button" onclick="printBanquetBill('overall')" class="pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 border-0 shadow-sm pms-cursor-pointer">
          <i class="fa-solid fa-print me-1"></i> Overall Bill
        </button>
        <button type="button" onclick="printBanquetBill('hall')" class="pms-h-9 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-200-80 rounded-3 shadow-sm pms-cursor-pointer">
          <i class="fa-solid fa-building-columns me-1"></i> Hall Bill
        </button>
        <button type="button" onclick="printBanquetBill('menu')" class="pms-h-9 px-3 pms-text-xs fw-bold pms-text-amber-700 pms-bg-amber-50 border pms-border-amber-200-80 rounded-3 shadow-sm pms-cursor-pointer">
          <i class="fa-solid fa-utensils me-1"></i> Menu Bill
        </button>
        @if($booking->status !== 'Checked Out')
          <button type="button" onclick="openCheckoutModal()" class="pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 rounded-3 border-0 shadow-sm pms-cursor-pointer">
            <i class="fa-solid fa-check-double me-1"></i> Checkout Hall
          </button>
        @endif
      </div>
    </div>

    <!-- 2. Summary KPIs -->
    <div class="row g-3">
      <div class="col-6 col-md-3">
        <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm p-3">
          <div class="pms-text-10px fw-bold pms-text-slate-500 text-uppercase">Hall Total ({{ ucfirst($booking->gst_mode) }} {{ number_format((float)$booking->gst_percentage, 0) }}% GST)</div>
          <div class="fs-5 fw-bold pms-text-slate-900 font-monospace mt-1">₹ {{ number_format((float)$booking->hall_total, 2) }}</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm p-3">
          <div class="pms-text-10px fw-bold pms-text-amber-700 text-uppercase">Menu Food Total ({{ $booking->menuItems->count() }} items)</div>
          <div class="fs-5 fw-bold pms-text-amber-700 font-monospace mt-1">₹ {{ number_format($menuTotal, 2) }}</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm p-3">
          <div class="pms-text-10px fw-bold pms-text-indigo-700 text-uppercase">Grand Total (Hall + Menu)</div>
          <div class="fs-5 fw-bold pms-text-indigo-700 font-monospace mt-1">₹ {{ number_format($grandTotal, 2) }}</div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm p-3">
          <div class="pms-text-10px fw-bold pms-text-emerald-700 text-uppercase">Paid / Balance Due</div>
          <div class="fs-6 fw-bold font-monospace mt-1">
            <span class="pms-text-emerald-700">₹{{ number_format($paidAmount, 2) }}</span>
            <span class="pms-text-slate-300 mx-1">/</span>
            <span class="{{ $balanceDue > 0 ? 'pms-text-rose-600' : 'pms-text-slate-400' }}">₹{{ number_format($balanceDue, 2) }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- 3. Guest, Hall & Schedule Details -->
    <div class="row g-4">
      <div class="col-12 col-lg-6">
        <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm h-100 overflow-hidden">
          <div class="pms-px-5 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 pms-text-xs fw-bold pms-text-slate-800 text-uppercase">
            <i class="fa-solid fa-user pms-text-indigo-600 me-1"></i> Guest &amp; Corporate Details
          </div>
          <div class="p-4 pms-text-xs row g-2.5">
            <div class="col-6"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Guest Name</span><strong>{{ $booking->guest_name }}</strong></div>
            <div class="col-6"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Phone</span><strong class="font-monospace">{{ $booking->guest_phone ?: '-' }}</strong></div>
            <div class="col-6"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Email</span><strong>{{ $booking->guest_email ?: '-' }}</strong></div>
            <div class="col-6"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Event Type</span><strong>{{ $booking->event_type ?: '-' }}</strong></div>
            <div class="col-6"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Company Name</span><strong>{{ $booking->company_name ?: '-' }}</strong></div>
            <div class="col-6"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Company GSTIN</span><strong class="font-monospace">{{ $booking->gst_number ?: '-' }}</strong></div>
            <div class="col-12"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Address</span><strong>{{ $booking->guest_address ?: '-' }}</strong></div>
          </div>
        </div>
      </div>

      <div class="col-12 col-lg-6">
        <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm h-100 overflow-hidden">
          <div class="pms-px-5 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 pms-text-xs fw-bold pms-text-slate-800 text-uppercase">
            <i class="fa-solid fa-clock pms-text-indigo-600 me-1"></i> Hall, Schedule &amp; Tariff Breakdown
          </div>
          <div class="p-4 pms-text-xs row g-2.5">
            <div class="col-6"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Banquet Hall</span><strong>{{ $booking->hall->name ?? '-' }}</strong></div>
            <div class="col-6"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Guest Capacity</span><strong class="font-monospace">{{ $booking->guest_capacity }} Pax</strong></div>
            <div class="col-6"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Event Date</span><strong>{{ $booking->booking_date ? $booking->booking_date->format('d M Y') : '-' }}</strong></div>
            <div class="col-6"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Time &amp; Duration</span><strong class="font-monospace">{{ $booking->start_time }} → {{ $booking->end_time }} ({{ number_format((float)$booking->duration_hours, 1) }} hrs)</strong></div>
            <div class="col-4"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Taxable</span><strong class="font-monospace">₹{{ number_format((float)$booking->hall_subtotal, 2) }}</strong></div>
            <div class="col-4"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">GST ({{ number_format((float)$booking->gst_percentage, 0) }}% {{ $booking->gst_mode }})</span><strong class="font-monospace">₹{{ number_format((float)$booking->hall_gst_amount, 2) }}</strong></div>
            <div class="col-4"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Hall Total</span><strong class="font-monospace pms-text-indigo-700">₹{{ number_format((float)$booking->hall_total, 2) }}</strong></div>
            <div class="col-12"><span class="pms-text-slate-400 d-block pms-text-10px text-uppercase fw-bold">Remarks</span><span>{{ $booking->remarks ?: '-' }}</span></div>
          </div>
        </div>
      </div>
    </div>

    <!-- 4. Advance & Payment History + Receipt Printing -->
    <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
      <div class="pms-px-5 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
          <span class="pms-text-xs fw-bold pms-text-slate-800 text-uppercase">
            <i class="fa-solid fa-receipt pms-text-emerald-600 me-1"></i> Advance &amp; Payment Records ({{ $booking->payments->count() }})
          </span>
          <span class="pms-text-10px pms-text-slate-500 ms-2">Each payment has its own printable Advance / Payment Receipt</span>
        </div>
      </div>

      @if($booking->status !== 'Checked Out')
        <form onsubmit="submitAddAdvance(event)" class="p-3 pms-bg-slate-50-70 border-bottom pms-border-slate-200-80">
          <div class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
              <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Add Advance (₹) *</label>
              <input type="number" id="adv-amount" min="1" step="0.01" required placeholder="Amount" class="form-control form-control-sm rounded-3 font-monospace fw-bold">
            </div>
            <div class="col-6 col-md-3">
              <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Payment Mode *</label>
              <select id="adv-mode" required class="form-select form-select-sm rounded-3">
                @foreach($banquetPaymentModes as $pm)
                  <option value="{{ $pm }}">{{ $pm }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-6 col-md-2">
              <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Reference #</label>
              <input type="text" id="adv-ref" placeholder="UPI / Ref #" class="form-control form-control-sm rounded-3">
            </div>
            <div class="col-6 col-md-3">
              <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Remarks</label>
              <input type="text" id="adv-remarks" placeholder="Note..." class="form-control form-control-sm rounded-3">
            </div>
            <div class="col-12 col-md-2">
              <button type="submit" class="w-100 pms-h-8 pms-text-xs fw-bold text-white pms-bg-emerald-600 pms-hover-bg-emerald-700 rounded-3 border-0 pms-cursor-pointer">
                + Add Advance
              </button>
            </div>
          </div>
        </form>
      @endif

      <div class="table-responsive">
        <table class="w-100 text-start pms-border-collapse pms-text-xs mb-0">
          <thead>
            <tr class="pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 pms-text-11px fw-bold pms-text-slate-500 text-uppercase">
              <th class="py-2.5 px-3 text-center" style="width:45px;">SL</th>
              <th class="py-2.5 px-3">Receipt #</th>
              <th class="py-2.5 px-3">Date &amp; Time</th>
              <th class="py-2.5 px-3">Type</th>
              <th class="py-2.5 px-3">Payment Mode</th>
              <th class="py-2.5 px-3">Ref / Remarks</th>
              <th class="py-2.5 px-3">Received By</th>
              <th class="py-2.5 px-3 text-end">Amount (₹)</th>
              <th class="py-2.5 px-3 text-end">Receipt</th>
            </tr>
          </thead>
          <tbody>
            @forelse($booking->payments as $i => $pay)
              <tr>
                <td class="py-2.5 px-3 text-center font-monospace pms-text-slate-400 fw-bold">{{ $i + 1 }}</td>
                <td class="py-2.5 px-3 font-monospace fw-bold pms-text-indigo-700">{{ $pay->receipt_number }}</td>
                <td class="py-2.5 px-3">{{ $pay->paid_at ? $pay->paid_at->format('d M Y, h:i A') : $pay->created_at->format('d M Y, h:i A') }}</td>
                <td class="py-2.5 px-3">
                  <span class="pms-px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold {{ $pay->payment_type === 'Settlement' ? 'pms-bg-emerald-50 pms-text-emerald-700' : 'pms-bg-indigo-50 pms-text-indigo-700' }}">
                    {{ $pay->payment_type }}
                  </span>
                </td>
                <td class="py-2.5 px-3 fw-semibold">{{ $pay->payment_mode }}</td>
                <td class="py-2.5 px-3 pms-text-slate-600">{{ $pay->reference_no ? $pay->reference_no . ' • ' : '' }}{{ $pay->remarks ?: '-' }}</td>
                <td class="py-2.5 px-3">{{ $pay->received_by ?: '-' }}</td>
                <td class="py-2.5 px-3 text-end font-monospace fw-bold pms-text-emerald-700">₹ {{ number_format((float)$pay->amount, 2) }}</td>
                <td class="py-2.5 px-3 text-end">
                  <button type="button" onclick='printAdvanceReceipt(@json($pay))' class="pms-h-7 px-2.5 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-200-80 rounded-3 pms-cursor-pointer">
                    <i class="fa-solid fa-print me-1"></i> Print Receipt
                  </button>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="9" class="py-4 text-center pms-text-slate-400">No advance or payment records yet.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <!-- 5. Menu / Food Items Section -->
    <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
      <div class="pms-px-5 py-3 pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span class="pms-text-xs fw-bold pms-text-slate-800 text-uppercase">
          <i class="fa-solid fa-utensils pms-text-amber-600 me-1"></i> Banquet Menu / Food Items ({{ $booking->menuItems->count() }})
        </span>
        @if($booking->status !== 'Checked Out')
          <button type="button" onclick="appendMenuDraftRow()" class="pms-h-7 px-2.5 pms-text-xs fw-bold pms-text-indigo-700 pms-bg-indigo-50 border pms-border-indigo-200 rounded-3 pms-cursor-pointer">
            + Add Row
          </button>
        @endif
      </div>

      @if($booking->status !== 'Checked Out')
        <div class="p-3 pms-bg-slate-50-70 border-bottom pms-border-slate-200-80">
          <div id="menu-draft-rows" class="d-flex flex-column gap-2 mb-2"></div>
          <div class="text-end">
            <button type="button" onclick="saveMenuItems()" class="pms-h-8 px-4 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 border-0 pms-cursor-pointer">
              Save Added Menu Items
            </button>
          </div>
        </div>
      @endif

      <div class="table-responsive">
        <table class="w-100 text-start pms-border-collapse pms-text-xs mb-0">
          <thead>
            <tr class="pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 pms-text-11px fw-bold pms-text-slate-500 text-uppercase">
              <th class="py-2.5 px-3 text-center" style="width:45px;">SL</th>
              <th class="py-2.5 px-3">Menu / Food Item</th>
              <th class="py-2.5 px-3 text-center">Qty</th>
              <th class="py-2.5 px-3 text-end">Rate (₹)</th>
              <th class="py-2.5 px-3 text-end">Subtotal</th>
              <th class="py-2.5 px-3 text-end">GST</th>
              <th class="py-2.5 px-3 text-end">Total (₹)</th>
              @if($booking->status !== 'Checked Out')
                <th class="py-2.5 px-3 text-center" style="width:65px;">Del</th>
              @endif
            </tr>
          </thead>
          <tbody>
            @forelse($booking->menuItems as $i => $m)
              <tr>
                <td class="py-2.5 px-3 text-center font-monospace pms-text-slate-400 fw-bold">{{ $i + 1 }}</td>
                <td class="py-2.5 px-3 fw-bold pms-text-slate-900">{{ $m->item_name }}</td>
                <td class="py-2.5 px-3 text-center font-monospace">{{ $m->quantity }}</td>
                <td class="py-2.5 px-3 text-end font-monospace">₹ {{ number_format((float)$m->unit_price, 2) }}</td>
                <td class="py-2.5 px-3 text-end font-monospace">₹ {{ number_format((float)$m->subtotal, 2) }}</td>
                <td class="py-2.5 px-3 text-end font-monospace">{{ number_format((float)$m->gst_percentage, 0) }}% (₹{{ number_format((float)$m->gst_amount, 2) }})</td>
                <td class="py-2.5 px-3 text-end font-monospace fw-bold pms-text-amber-700">₹ {{ number_format((float)$m->total_amount, 2) }}</td>
                @if($booking->status !== 'Checked Out')
                  <td class="py-2.5 px-3 text-center">
                    <button type="button" onclick="deleteMenuItem({{ $m->id }})" class="pms-w-7 pms-h-7 rounded-3 pms-bg-rose-50 pms-text-rose-600 border-0 pms-cursor-pointer"><i class="fa-solid fa-trash pms-text-xs"></i></button>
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
</main>

<!-- Checkout Modal (F-Desk Style) -->
<div id="checkout-hall-modal" class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" onclick="if(event.target===this) closeCheckoutModal()">
  <div class="bg-white rounded-4 shadow-lg border pms-border-slate-100 w-100 overflow-hidden" style="max-width:460px;">
    <div class="pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 text-white px-4 py-3 d-flex justify-content-between align-items-center">
      <div>
        <h4 class="pms-text-base fw-bolder text-white mb-0">Checkout Banquet Hall</h4>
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
          <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Final Payment Receiving (₹) *</label>
          <input type="number" id="co-final-pay" min="0" step="0.01" required value="{{ number_format($balanceDue, 2, '.', '') }}" class="form-control form-control-sm font-monospace fw-bold rounded-3">
        </div>
        <div>
          <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Payment Mode *</label>
          <select id="co-pay-mode" required class="form-select form-select-sm rounded-3">
            @foreach($banquetPaymentModes as $pm)
              <option value="{{ $pm }}">{{ $pm }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="form-label pms-text-10px fw-bold pms-text-slate-500 text-uppercase mb-1">Checkout Remarks</label>
          <input type="text" id="co-remarks" placeholder="Optional settlement note" class="form-control form-control-sm rounded-3">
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

  function appendMenuDraftRow() {
    const container = document.getElementById('menu-draft-rows');
    if (!container) return;
    const posOpts = '<option value="">-- Pick POS Item or Type Custom --</option>' +
      SHOW_POS_ITEMS.map(p => `<option value="${p.id}" data-name="${bEsc(p.name)}" data-price="${p.price}">${bEsc(p.name)} (₹${p.price})</option>`).join('');
    const gstOpts = SHOW_GST_OPTIONS.map(g => `<option value="${g}" ${Number(g) === 5 ? 'selected' : ''}>${Number(g)}% GST</option>`).join('');

    const row = document.createElement('div');
    row.className = 'menu-draft-row row g-2 align-items-center p-2 rounded-3 bg-white border mx-0';
    row.innerHTML = `
      <div class="col-12 col-sm-3"><select onchange="onPosPick(this)" class="form-select form-select-sm">${posOpts}</select></div>
      <div class="col-6 col-sm-3"><input type="text" class="md-name form-control form-control-sm" placeholder="Item Name *" required><input type="hidden" class="md-pos-id" value=""></div>
      <div class="col-3 col-sm-1"><input type="number" class="md-qty form-control form-control-sm font-monospace text-center" min="1" value="1"></div>
      <div class="col-3 col-sm-2"><input type="number" class="md-price form-control form-control-sm font-monospace" min="0" step="0.01" placeholder="Rate ₹"></div>
      <div class="col-8 col-sm-2"><select class="md-gst form-select form-select-sm font-monospace">${gstOpts}</select></div>
      <div class="col-4 col-sm-1 text-end"><button type="button" onclick="this.closest('.menu-draft-row').remove()" class="pms-w-7 pms-h-7 rounded-3 pms-bg-rose-50 pms-text-rose-600 border-0 pms-cursor-pointer"><i class="fa-solid fa-xmark"></i></button></div>
    `;
    container.appendChild(row);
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
    if (items.length === 0) {
      Swal.fire('Info', 'Please enter at least one menu item.', 'info');
      return;
    }
    const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${SHOW_BOOKING.id}/menu-items`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
      body: JSON.stringify({ items }),
    });
    const json = await res.json();
    if (!res.ok || !json.success) { Swal.fire('Error', json.message || 'Failed.', 'error'); return; }
    Swal.fire({ icon: 'success', title: json.message, timer: 1100, showConfirmButton: false }).then(() => window.location.reload());
  }

  async function deleteMenuItem(menuItemId) {
    const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${SHOW_BOOKING.id}/menu-items/${menuItemId}`, {
      method: 'DELETE',
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
    });
    if (res.ok) window.location.reload();
  }

  async function submitAddAdvance(e) {
    e.preventDefault();
    const payload = {
      amount: document.getElementById('adv-amount').value,
      payment_mode: document.getElementById('adv-mode').value,
      reference_no: document.getElementById('adv-ref').value.trim(),
      remarks: document.getElementById('adv-remarks').value.trim(),
    };
    const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${SHOW_BOOKING.id}/payments`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
      body: JSON.stringify(payload),
    });
    const json = await res.json();
    if (!res.ok || !json.success) { Swal.fire('Error', json.message || 'Failed to record advance.', 'error'); return; }
    Swal.fire({ icon: 'success', title: json.message, timer: 1200, showConfirmButton: false }).then(() => window.location.reload());
  }

  function printAdvanceReceipt(pay) {
    const b = SHOW_BOOKING;
    const paidDt = pay.paid_at ? new Date(pay.paid_at).toLocaleString('en-IN') : new Date().toLocaleString('en-IN');
    const renderRcp = (tag) => `
      <div class="a4-wrap">
        <div class="a4-header">
          <div class="a4-logo-box"><img src="${BANQUET_LOGO}" alt="Logo"></div>
          <div class="a4-hotel-info">
            <div class="h-name">HOTEL SAGAR SONNET</div>
            <div class="h-unit">A unit of Narshima Infrastructure Inn Pvt.Ltd</div>
            <div>H.P.L.Link Road, Manjushree, Basudevpur, Haldia</div>
            <div>Purba Medinipur, West Bengal - 721602</div>
            <div>Phone : 9564900677 / 377 / 277</div>
          </div>
          <div class="a4-logo-spacer"></div>
        </div>
        <div class="a4-title-bar">
          <div>GST # 19AAHCN4907F1ZD</div>
          <div class="t-center">BANQUET ${bEsc((pay.payment_type || 'ADVANCE').toUpperCase())} RECEIPT</div>
          <div class="t-right">${tag}</div>
        </div>
        <div class="a4-meta-box">
          <table class="a4-meta-left">
            <tr><td class="lbl">Receipt No.</td><td>: <strong>${bEsc(pay.receipt_number)}</strong></td></tr>
            <tr><td class="lbl">Received From</td><td>: <strong>${bEsc(b.guest_name)}</strong></td></tr>
            <tr><td class="lbl">Company</td><td>: ${bEsc(b.company_name || '-')}</td></tr>
            <tr><td class="lbl">Phone</td><td>: ${bEsc(b.guest_phone || '-')}</td></tr>
          </table>
          <table class="a4-meta-right">
            <tr><td class="lbl">Booking #</td><td>: <strong>${bEsc(b.booking_number)}</strong></td></tr>
            <tr><td class="lbl">Banquet Hall</td><td>: <strong>${bEsc(b.hall?.name || '-')}</strong></td></tr>
            <tr><td class="lbl">Payment Date</td><td>: ${bEsc(paidDt)}</td></tr>
            <tr><td class="lbl">Payment Mode</td><td>: <strong>${bEsc(pay.payment_mode)}</strong></td></tr>
          </table>
        </div>
        <div style="border:1px solid #000;border-top:none;padding:12px 10px;font-size:11.5px;">
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <div>
              <div><strong>Amount Received:</strong></div>
              <div style="margin-top:4px;"><strong>In Words:</strong> ${bEsc(bNumToWords(pay.amount))}</div>
              ${pay.reference_no ? `<div style="margin-top:4px;"><strong>Reference #:</strong> ${bEsc(pay.reference_no)}</div>` : ''}
              ${pay.remarks ? `<div style="margin-top:4px;"><strong>Remarks:</strong> ${bEsc(pay.remarks)}</div>` : ''}
            </div>
            <div style="font-size:18px;font-weight:900;font-family:monospace;border:1.5px solid #000;padding:8px 14px;">
              ${bInr(pay.amount)}
            </div>
          </div>
        </div>
        <div class="a4-sign-row">
          <div>GUEST SIGNATURE</div>
          <div>Received By: ${bEsc(pay.received_by || BANQUET_USER)}</div>
          <div>CASHIER / ACCOUNTS SIGNATURE</div>
        </div>
      </div>
    `;
    const styles = `
      * { box-sizing:border-box; margin:0; padding:0; }
      @page { size: A4 portrait; margin: 0; }
      body { font-family: Arial, Helvetica, sans-serif; color:#000; background:#fff; font-size:11px; }
      .page-break { page-break-before: always; break-before: page; height: 0; }
      .a4-wrap { max-width:794px; margin:0 auto; padding:12mm; }
      .a4-header { display:flex; justify-content:space-between; margin-bottom:6px; }
      .a4-logo-box, .a4-logo-spacer { width:85px; } .a4-logo-box img { width:76px; height:76px; object-fit:contain; }
      .a4-hotel-info { flex:1; text-align:center; font-size:10.5px; line-height:1.35; }
      .h-name { font-size:15px; font-weight:700; } .h-unit { font-weight:700; }
      .a4-title-bar { display:flex; justify-content:space-between; border-top:1px solid #000; border-bottom:1px solid #000; padding:4px; font-weight:700; }
      .a4-meta-box { display:flex; justify-content:space-between; gap:16px; border:1px solid #000; border-top:none; padding:8px; }
      .a4-meta-left, .a4-meta-right { width:49%; border-collapse:collapse; font-size:10.5px; }
      .a4-meta-left td, .a4-meta-right td { padding:2px; } td.lbl { width:105px; }
      .a4-sign-row { display:flex; justify-content:space-between; margin-top:32px; font-size:10px; font-weight:700; }
    `;
    const w = window.open('', '_blank', 'width=920,height=780');
    if (!w) return;
    w.document.open();
    w.document.write('<!DOCTYPE html><html><he' + 'ad><title>Receipt ' + bEsc(pay.receipt_number) + '</title><style>' + styles + '</style></he' + 'ad><bo' + 'dy>' + renderRcp('ORIGINAL') + '<div class="page-break"></div>' + renderRcp('DUPLICATE') + '</bo' + 'dy></html>');
    w.document.close();
  }

  function printBanquetBill(mode) {
    const b = SHOW_BOOKING;
    const menuItems = Array.isArray(b.menu_items) ? b.menu_items : [];
    const hallSub = Number(b.hall_subtotal || 0);
    const hallGst = Number(b.hall_gst_amount || 0);
    const hallTot = Number(b.hall_total || 0);
    const menuSub = menuItems.reduce((s, m) => s + Number(m.subtotal || 0), 0);
    const menuGst = menuItems.reduce((s, m) => s + Number(m.gst_amount || 0), 0);
    const menuTot = menuItems.reduce((s, m) => s + Number(m.total_amount || 0), 0);

    let billTitle = 'BANQUET TAX INVOICE (OVERALL)';
    let taxable = hallSub + menuSub, totalGst = hallGst + menuGst, grandTotal = hallTot + menuTot, rowsHtml = '';
    const bDate = b.booking_date ? String(b.booking_date).slice(0, 10) : '-';

    if (mode === 'hall' || mode === 'overall') {
      rowsHtml += `<tr><td>${bEsc(bDate)}</td><td><strong>Banquet Hall Rental: ${bEsc(b.hall?.name || 'Hall')}</strong><div style="font-size:9.5px;color:#334155;">Capacity: ${b.guest_capacity} Pax | Duration: ${b.duration_hours} hrs (${bEsc(b.start_time || '')} - ${bEsc(b.end_time || '')})</div></td><td class="num">996339</td><td class="num">${bInr(hallSub)}</td><td class="num">${bInr(hallGst)}</td><td class="num"><strong>${bInr(hallTot)}</strong></td></tr>`;
    }
    if (mode === 'menu' || mode === 'overall') {
      menuItems.forEach(m => {
        rowsHtml += `<tr><td>${bEsc(bDate)}</td><td><strong>${bEsc(m.item_name)}</strong> (${m.quantity} &times; ${bInr(m.unit_price)} | GST ${Number(m.gst_percentage)}%)</td><td class="num">996331</td><td class="num">${bInr(m.subtotal)}</td><td class="num">${bInr(m.gst_amount)}</td><td class="num"><strong>${bInr(m.total_amount)}</strong></td></tr>`;
      });
    }
    if (mode === 'hall') { billTitle = 'BANQUET HALL BILL'; taxable = hallSub; totalGst = hallGst; grandTotal = hallTot; }
    else if (mode === 'menu') {
      billTitle = 'BANQUET MENU (FOOD) BILL'; taxable = menuSub; totalGst = menuGst; grandTotal = menuTot;
      if (menuItems.length === 0) rowsHtml = '<tr><td colspan="6" style="text-align:center;padding:18px;color:#64748b;">No menu food items added.</td></tr>';
    }

    const cgst = totalGst / 2, sgst = totalGst / 2, paid = Number(b.paid_amount || 0);
    const due = mode === 'overall' ? Math.max(0, grandTotal - paid) : grandTotal;
    const invNo = b.invoice_number || b.booking_number;
    const invDate = new Date().toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });

    const renderPage = (tag) => `
      <div class="a4-wrap">
        <div class="a4-header">
          <div class="a4-logo-box"><img src="${BANQUET_LOGO}" alt="Logo"></div>
          <div class="a4-hotel-info"><div class="h-name">HOTEL SAGAR SONNET</div><div class="h-unit">A unit of Narshima Infrastructure Inn Pvt.Ltd</div><div>H.P.L.Link Road, Manjushree, Basudevpur, Haldia</div><div>Purba Medinipur, West Bengal - 721602</div><div>Phone : 9564900677 / 377 / 277</div><div>www.hotelsagarsonnet.com</div><div>Email : hotelsagarsonnet777@gmail.com</div></div>
          <div class="a4-logo-spacer"></div>
        </div>
        <div class="a4-title-bar"><div>GST # 19AAHCN4907F1ZD</div><div class="t-center">${billTitle}</div><div class="t-right">${tag}</div></div>
        <div class="a4-meta-box">
          <table class="a4-meta-left"><tr><td class="lbl">Guest Name</td><td>: <strong>${bEsc(b.guest_name)}</strong></td></tr><tr><td class="lbl">Company</td><td>: ${bEsc(b.company_name || '-')}</td></tr><tr><td class="lbl">Address</td><td>: ${bEsc(b.guest_address || '-')}</td></tr><tr><td class="lbl">Phone</td><td>: ${bEsc(b.guest_phone || '-')}</td></tr><tr><td class="lbl">GST #</td><td>: ${bEsc(b.gst_number || '-')}</td></tr></table>
          <table class="a4-meta-right"><tr><td class="lbl">Hall Name</td><td>: <strong>${bEsc(b.hall?.name || '-')}</strong></td></tr><tr><td class="lbl">Booking #</td><td>: <strong>${bEsc(b.booking_number)}</strong></td></tr><tr><td class="lbl">Invoice #</td><td>: <strong>${bEsc(invNo)}</strong></td></tr><tr><td class="lbl">Event Date</td><td>: ${bEsc(bDate)} (${b.duration_hours} hrs)</td></tr><tr><td class="lbl">Bill Date</td><td>: ${bEsc(invDate)}</td></tr></table>
        </div>
        <div class="a4-ledger-box"><table class="a4-ledger"><thead><tr><th style="width:80px;">Date</th><th>Description</th><th class="num" style="width:65px;">HSN/SAC</th><th class="num" style="width:82px;">Taxable</th><th class="num" style="width:72px;">GST</th><th class="num" style="width:88px;">Total</th></tr></thead><tbody>${rowsHtml}</tbody></table></div>
        <div class="a4-summary-box">
          <div class="a4-sum-left"><div class="a4-settle"><strong>Status:</strong> ${bEsc(b.status)}<br><strong>Payment Mode:</strong> ${bEsc(b.payment_mode || '-')}${mode === 'overall' ? `<br>Paid: ${bInr(paid)} | Balance Due: <strong>${bInr(due)}</strong>` : ''}</div></div>
          <div class="a4-sum-right"><table class="a4-tot-tbl"><tr><td>Taxable Amount</td><td class="num">${bInr(taxable)}</td></tr><tr><td>CGST</td><td class="num">${bInr(cgst)}</td></tr><tr><td>SGST</td><td class="num">${bInr(sgst)}</td></tr><tr class="bold-row" style="border-top:1px solid #000;"><td>Total Bill Amount</td><td class="num">${bInr(grandTotal)}</td></tr>${mode === 'overall' ? `<tr><td>Less: Paid / Advance</td><td class="num">- ${bInr(paid)}</td></tr><tr class="bold-row" style="border-top:1px solid #000;"><td>Balance Due</td><td class="num">${bInr(due)}</td></tr>` : ''}</table></div>
        </div>
        <div class="a4-words"><strong>Amount in Words :</strong> ${bEsc(bNumToWords(grandTotal))}</div>
        <div class="a4-decl"><div>Prepared By: ${bEsc(BANQUET_USER)}</div></div>
        <div class="a4-sign-row"><div>GUEST SIGNATURE</div><div style="font-weight:700;font-size:12px;">Thank you for celebrating with us.</div><div>CASHIER / BANQUET SIGNATURE</div></div>
      </div>
    `;
    const styles = `* { box-sizing:border-box; margin:0; padding:0; } @page { size: A4 portrait; margin: 0; } body { font-family: Arial, Helvetica, sans-serif; color:#000; background:#fff; font-size:10.5px; line-height:1.4; } .page-break { page-break-before: always; break-before: page; height: 0; } .a4-wrap { max-width:794px; margin:0 auto; padding:10mm 12mm; } .a4-header { display:flex; justify-content:space-between; margin-bottom:6px; } .a4-logo-box, .a4-logo-spacer { width:85px; } .a4-logo-box img { width:76px; height:76px; object-fit:contain; } .a4-hotel-info { flex:1; text-align:center; font-size:10.5px; line-height:1.35; } .h-name { font-size:15px; font-weight:700; } .h-unit { font-weight:700; } .a4-title-bar { display:flex; justify-content:space-between; border-top:1px solid #000; border-bottom:1px solid #000; padding:3px 4px; font-weight:700; } .a4-meta-box { display:flex; justify-content:space-between; gap:16px; border:1px solid #000; border-top:none; padding:6px 8px; } .a4-meta-left, .a4-meta-right { width:49%; border-collapse:collapse; font-size:10.5px; } .a4-meta-left td, .a4-meta-right td { padding:1.5px 2px; } td.lbl { width:105px; } .a4-ledger-box { border:1px solid #000; border-top:none; min-height:210px; } .a4-ledger { width:100%; border-collapse:collapse; font-size:10px; } .a4-ledger th { border-bottom:1px solid #000; padding:4px 5px; text-align:left; background:#f8fafc; } .a4-ledger td { padding:4px 5px; border-bottom:1px solid #e2e8f0; } .num { text-align:right; font-variant-numeric:tabular-nums; } .a4-summary-box { display:flex; justify-content:space-between; border:1px solid #000; border-top:none; padding:6px 8px; gap:16px; } .a4-sum-left { width:52%; } .a4-sum-right { width:46%; } .a4-tot-tbl { width:100%; border-collapse:collapse; font-size:10.5px; } .a4-tot-tbl td { padding:2px 4px; } .bold-row td { font-weight:700; } .a4-words { border:1px solid #000; border-top:none; padding:4px 8px; font-size:10.5px; } .a4-decl { padding:6px 4px; font-size:10px; } .a4-sign-row { display:flex; justify-content:space-between; margin-top:28px; padding:0 4px; font-size:10px; font-weight:700; }`;
    const w = window.open('', '_blank', 'width=960,height=820');
    if (!w) return;
    w.document.open();
    w.document.write('<!DOCTYPE html><html><he' + 'ad><title>' + bEsc(billTitle) + ' - ' + bEsc(b.booking_number) + '</title><style>' + styles + '</style></he' + 'ad><bo' + 'dy>' + renderPage('ORIGINAL') + '<div class="page-break"></div>' + renderPage('DUPLICATE') + '</bo' + 'dy></html>');
    w.document.close();
  }

  function openCheckoutModal() { document.getElementById('checkout-hall-modal').classList.remove('d-none'); }
  function closeCheckoutModal() { document.getElementById('checkout-hall-modal').classList.add('d-none'); }

  async function submitHallCheckout(e) {
    e.preventDefault();
    const payload = {
      final_payment: document.getElementById('co-final-pay').value || 0,
      payment_mode: document.getElementById('co-pay-mode').value,
      remarks: document.getElementById('co-remarks').value.trim(),
    };
    const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${SHOW_BOOKING.id}/checkout`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
      body: JSON.stringify(payload),
    });
    const json = await res.json();
    if (!res.ok || !json.success) { Swal.fire('Error', json.message || 'Checkout failed.', 'error'); return; }
    Swal.fire({ icon: 'success', title: json.message, timer: 1300, showConfirmButton: false }).then(() => window.location.reload());
  }
</script>
@endpush
@endsection
