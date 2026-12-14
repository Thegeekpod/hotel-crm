@extends('frontoffice.layouts.app')

@section('title', 'All Checkouts Print Report - Hotel Sagar Sonnet CRM / PMS')

@section('content')
<style>
  @media print {
    header, nav, .pms-topbar, .pms-subheader, .no-print {
      display: none !important;
    }
    body, main, .pms-main-viewport, .pms-page-container {
      background: #ffffff !important;
      padding: 0 !important;
      margin: 0 !important;
      width: 100% !important;
      max-width: 100% !important;
    }
    .print-card {
      border: none !important;
      box-shadow: none !important;
      border-radius: 0 !important;
    }
    table {
      font-size: 11px !important;
    }
  }
</style>

<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column pms-gap-3-5 pms-main-viewport">
  <div class="w-100 d-flex flex-column pms-gap-3-5 pms-page-container">

    <!-- Top Header & Print Toolbar (Hidden on Print) -->
    <div class="no-print bg-white border pms-border-slate-200 rounded-3 p-3 d-flex flex-column pms-gap-3">
      <div class="d-flex align-items-center justify-content-between pms-gap-3">
        <div class="d-flex align-items-center pms-gap-3 pms-min-w-0">
          <a href="{{ route('frontoffice.checkout') }}"
             class="pms-w-9 pms-h-9 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center pms-transition-colors flex-shrink-0"
             title="Back to Checkout">
            <i class="fa-solid fa-arrow-left pms-text-xs"></i>
          </a>
          <div class="pms-min-w-0">
            <div class="d-flex align-items-center gap-2">
              <h1 class="pms-text-base pms-sm-text-lg fw-bold pms-text-slate-900 m-0 pms-tracking-tight text-truncate">All Checkout List &amp; Staff Report</h1>
              <span class="px-2 pms-py-0-5 rounded-1 pms-bg-slate-100 pms-text-slate-700 border pms-border-slate-200 pms-text-xs font-monospace fw-bold flex-shrink-0">
                {{ $checkouts->count() }}
              </span>
            </div>
            <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5 m-0 text-truncate">Complete checkout history with guest details, settlement totals, and staff who checked out the guest</p>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0">
          <button type="button" onclick="window.print()"
                  class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3-5 py-2 rounded-2 pms-bg-slate-800 pms-hover-bg-slate-900 text-white pms-text-xs fw-semibold pms-transition-colors pms-cursor-pointer text-nowrap">
            <i class="fa-solid fa-print"></i>
            <span>Print Report</span>
          </button>
          <a href="{{ route('frontoffice.checkout') }}"
             class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 py-2 rounded-2 bg-white pms-hover-bg-slate-50 border pms-border-slate-200 pms-text-slate-700 pms-text-xs fw-semibold pms-transition-colors text-nowrap">
            <span>Back</span>
          </a>
        </div>
      </div>

      <!-- Filter Form -->
      <form method="GET" action="{{ route('frontoffice.checkout.print') }}" class="pms-pt-3 border-top pms-border-slate-100 d-flex flex-column flex-md-row align-items-md-center justify-content-between pms-gap-2-5">
        <div class="position-relative w-100 pms-md-w-80">
          <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs pe-none"></i>
          <input type="text"
                 name="search"
                 value="{{ $search ?? '' }}"
                 placeholder="Search guest, room #, booking #, staff..."
                 class="w-100 pms-pl-8 pms-pr-3 pms-py-1-5 rounded-2 border pms-border-slate-200 pms-bg-slate-50 pms-focus-bg-white pms-focus-outline-none pms-focus-border-slate-400 pms-text-xs fw-medium">
        </div>

        <div class="d-flex flex-wrap flex-sm-nowrap align-items-center gap-2">
          <div class="d-inline-flex align-items-center pms-gap-1-5 pms-bg-slate-50 border pms-border-slate-200 rounded-2 pms-px-2-5 pms-py-1-5 pms-text-xs">
            <span class="pms-text-11px fw-semibold pms-text-slate-400">From</span>
            <input type="date" name="from_date" value="{{ $fromDate ?? '' }}" class="bg-transparent pms-border-none pms-text-slate-700 font-monospace fw-semibold pms-text-xs pms-focus-outline-none">
          </div>
          <span class="pms-text-slate-400 pms-text-xs">to</span>
          <div class="d-inline-flex align-items-center pms-gap-1-5 pms-bg-slate-50 border pms-border-slate-200 rounded-2 pms-px-2-5 pms-py-1-5 pms-text-xs">
            <span class="pms-text-11px fw-semibold pms-text-slate-400">To</span>
            <input type="date" name="to_date" value="{{ $toDate ?? '' }}" class="bg-transparent pms-border-none pms-text-slate-700 font-monospace fw-semibold pms-text-xs pms-focus-outline-none">
          </div>
          <button type="submit" class="pms-px-3 pms-py-1-5 rounded-2 pms-bg-slate-800 pms-hover-bg-slate-900 text-white pms-text-xs fw-semibold pms-cursor-pointer">
            Filter
          </button>
          <a href="{{ route('frontoffice.checkout.print') }}" class="pms-px-3 pms-py-1-5 rounded-2 bg-white pms-hover-bg-slate-50 border pms-border-slate-200 pms-text-slate-600 pms-text-xs fw-semibold">
            Reset
          </a>
        </div>
      </form>
    </div>

    <!-- Printable Report Card -->
    <div class="print-card bg-white border pms-border-slate-200 rounded-3 overflow-hidden">
      <!-- Print Header -->
      <div class="px-3 pms-py-3-5 border-bottom pms-border-slate-200 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 pms-bg-slate-50-60">
        <div>
          <h2 class="pms-text-sm fw-bold pms-text-slate-900 m-0">Hotel Sagar Sonnet &mdash; Checkout Register</h2>
          <p class="pms-text-11px pms-text-slate-500 pms-mt-0-5 m-0">
            @if(!empty($fromDate) || !empty($toDate))
              Period: {{ $fromDate ? \Carbon\Carbon::parse($fromDate)->format('d M, Y') : 'Start' }} &rarr; {{ $toDate ? \Carbon\Carbon::parse($toDate)->format('d M, Y') : 'Present' }}
            @else
              All Checkout Records
            @endif
            &bull; Printed on {{ now()->format('d M Y, h:i A') }}
          </p>
        </div>
        <div class="d-flex align-items-center gap-3 pms-text-xs font-monospace">
          <span class="pms-text-slate-600">Total Checkouts: <strong class="pms-text-slate-900">{{ $checkouts->count() }}</strong></span>
          <span class="pms-text-slate-600">Total Paid: <strong class="pms-text-slate-900">₹ {{ number_format($checkouts->sum('paid_amount'), 2) }}</strong></span>
        </div>
      </div>

      @if($checkouts->isEmpty())
        <div class="pms-py-14 px-3 text-center">
          <div class="pms-w-12 pms-h-12 rounded-pill pms-bg-slate-100 pms-text-slate-400 mx-auto d-flex align-items-center justify-content-center pms-text-xl pms-mb-3">
            <i class="fa-solid fa-inbox"></i>
          </div>
          <h3 class="pms-text-sm fw-bold pms-text-slate-700 m-0">No checkout records found</h3>
          <p class="pms-text-xs pms-text-slate-400 mt-1 m-0">Try clearing the filters or check back after guests check out.</p>
        </div>
      @else
        <div class="overflow-x-auto">
          <table class="w-100 pms-min-w-920px text-start pms-border-collapse pms-text-xs">
            <thead>
              <tr class="pms-bg-slate-50 border-bottom pms-border-slate-200 pms-text-11px fw-bold text-uppercase pms-tracking-wider pms-text-slate-500">
                <th class="pms-py-2-5 pms-px-3 pms-w-10 text-center text-nowrap">#</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Checkout Date &amp; Time</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Room</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Booking #</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Guest Name &amp; Phone</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap text-center">Nights</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap text-end">Grand Total</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap text-end">Paid</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap text-end">Balance</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Status</th>
                <th class="pms-py-2-5 pms-px-3-5 text-nowrap">Checked Out By (Staff)</th>
              </tr>
            </thead>
            <tbody class="pms-divide-y pms-divide-slate-100 pms-text-slate-700">
              @foreach($checkouts as $co)
                @php
                  $guestTitle = $co->guest?->title?->name ? $co->guest->title->name . ' ' : '';
                  $guestName = $co->guest ? trim($guestTitle . $co->guest->guest_name) : 'Guest';
                  $staffName = $co->checkedOutBy?->name ?? 'System / Front Desk';
                  $coDate = $co->actual_checkout_at
                    ? $co->actual_checkout_at->format('d M Y, h:i A')
                    : (($co->checkout_date ? $co->checkout_date->format('d M Y') : '-') . ($co->checkout_time ? ', ' . $co->checkout_time : ''));
                @endphp
                <tr class="pms-hover-bg-slate-50-80 pms-transition-colors">
                  <td class="pms-py-2-5 pms-px-3 text-center font-monospace pms-text-slate-400">{{ $loop->iteration }}</td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap font-monospace pms-text-slate-700">{{ $coDate }}</td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap">
                    <div class="font-monospace fw-bold pms-text-slate-900">{{ $co->room?->room_number ?? '-' }}</div>
                    @if($co->room?->categoryRelation?->name)
                      <div class="pms-text-11px pms-text-slate-400">{{ $co->room->categoryRelation->name }}</div>
                    @endif
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap font-monospace fw-semibold pms-text-slate-700">
                    {{ $co->booking?->reserve_id ?: ($co->booking_id ? 'RES-' . $co->booking_id : '-') }}
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5">
                    <div class="fw-semibold pms-text-slate-800">{{ $guestName }}</div>
                    <div class="pms-text-11px pms-text-slate-500 font-monospace">{{ $co->guest?->mobile ?? '-' }}</div>
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap text-center font-monospace">{{ $co->total_nights ?? 1 }}</td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap text-end font-monospace fw-semibold pms-text-slate-800">
                    ₹ {{ number_format($co->grand_total ?? 0, 2) }}
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap text-end font-monospace fw-semibold pms-text-slate-800">
                    ₹ {{ number_format($co->paid_amount ?? 0, 2) }}
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap text-end font-monospace {{ ($co->balance_amount ?? 0) > 0.01 ? 'fw-bold pms-text-slate-900' : 'pms-text-slate-400' }}">
                    ₹ {{ number_format($co->balance_amount ?? 0, 2) }}
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap">
                    <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-text-11px fw-semibold pms-bg-slate-100 pms-text-slate-700 border pms-border-slate-200">
                      {{ $co->status ?? 'Checked Out' }}
                    </span>
                  </td>
                  <td class="pms-py-2-5 pms-px-3-5 text-nowrap">
                    <div class="fw-semibold pms-text-slate-800">{{ $staffName }}</div>
                    @if($co->checkedOutBy?->role)
                      <div class="pms-text-11px pms-text-slate-400">{{ ucfirst($co->checkedOutBy->role) }}</div>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>

  </div>
</main>
@endsection
