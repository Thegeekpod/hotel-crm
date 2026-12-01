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

<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-3.5 pms-main-viewport">
  <div class="w-full flex flex-col gap-3.5 pms-page-container">

    <!-- Top Header & Print Toolbar (Hidden on Print) -->
    <div class="no-print bg-white border border-slate-200 rounded-xl p-4 flex flex-col gap-3">
      <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <a href="{{ route('frontoffice.checkout') }}"
             class="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors shrink-0"
             title="Back to Checkout">
            <i class="fa-solid fa-arrow-left text-xs"></i>
          </a>
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <h1 class="text-base sm:text-lg font-bold text-slate-900 m-0 tracking-tight truncate">All Checkout List &amp; Staff Report</h1>
              <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200 text-xs font-mono font-bold shrink-0">
                {{ $checkouts->count() }}
              </span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5 m-0 truncate">Complete checkout history with guest details, settlement totals, and staff who checked out the guest</p>
          </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
          <button type="button" onclick="window.print()"
                  class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap">
            <i class="fa-solid fa-print"></i>
            <span>Print Report</span>
          </button>
          <a href="{{ route('frontoffice.checkout') }}"
             class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition-colors whitespace-nowrap">
            <span>Back</span>
          </a>
        </div>
      </div>

      <!-- Filter Form -->
      <form method="GET" action="{{ route('frontoffice.checkout.print') }}" class="pt-3 border-t border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-2.5">
        <div class="relative w-full md:w-80">
          <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
          <input type="text"
                 name="search"
                 value="{{ $search ?? '' }}"
                 placeholder="Search guest, room #, booking #, staff..."
                 class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-slate-400 text-xs font-medium">
        </div>

        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
          <div class="inline-flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs">
            <span class="text-[11px] font-semibold text-slate-400">From</span>
            <input type="date" name="from_date" value="{{ $fromDate ?? '' }}" class="bg-transparent border-none text-slate-700 font-mono font-semibold text-xs focus:outline-none">
          </div>
          <span class="text-slate-400 text-xs">to</span>
          <div class="inline-flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs">
            <span class="text-[11px] font-semibold text-slate-400">To</span>
            <input type="date" name="to_date" value="{{ $toDate ?? '' }}" class="bg-transparent border-none text-slate-700 font-mono font-semibold text-xs focus:outline-none">
          </div>
          <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer">
            Filter
          </button>
          <a href="{{ route('frontoffice.checkout.print') }}" class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-600 text-xs font-semibold">
            Reset
          </a>
        </div>
      </form>
    </div>

    <!-- Printable Report Card -->
    <div class="print-card bg-white border border-slate-200 rounded-xl overflow-hidden">
      <!-- Print Header -->
      <div class="px-4 py-3.5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-slate-50/60">
        <div>
          <h2 class="text-sm font-bold text-slate-900 m-0">Hotel Sagar Sonnet &mdash; Checkout Register</h2>
          <p class="text-[11px] text-slate-500 mt-0.5 m-0">
            @if(!empty($fromDate) || !empty($toDate))
              Period: {{ $fromDate ? \Carbon\Carbon::parse($fromDate)->format('d M, Y') : 'Start' }} &rarr; {{ $toDate ? \Carbon\Carbon::parse($toDate)->format('d M, Y') : 'Present' }}
            @else
              All Checkout Records
            @endif
            &bull; Printed on {{ now()->format('d M Y, h:i A') }}
          </p>
        </div>
        <div class="flex items-center gap-4 text-xs font-mono">
          <span class="text-slate-600">Total Checkouts: <strong class="text-slate-900">{{ $checkouts->count() }}</strong></span>
          <span class="text-slate-600">Total Paid: <strong class="text-slate-900">₹ {{ number_format($checkouts->sum('paid_amount'), 2) }}</strong></span>
        </div>
      </div>

      @if($checkouts->isEmpty())
        <div class="py-14 px-4 text-center">
          <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center text-xl mb-3">
            <i class="fa-solid fa-inbox"></i>
          </div>
          <h3 class="text-sm font-bold text-slate-700 m-0">No checkout records found</h3>
          <p class="text-xs text-slate-400 mt-1 m-0">Try clearing the filters or check back after guests check out.</p>
        </div>
      @else
        <div class="overflow-x-auto">
          <table class="w-full min-w-[920px] text-left border-collapse text-xs">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <th class="py-2.5 px-3 w-10 text-center whitespace-nowrap">#</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Checkout Date &amp; Time</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Room</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Booking #</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Guest Name &amp; Phone</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap text-center">Nights</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap text-right">Grand Total</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap text-right">Paid</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap text-right">Balance</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Status</th>
                <th class="py-2.5 px-3.5 whitespace-nowrap">Checked Out By (Staff)</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
              @foreach($checkouts as $co)
                @php
                  $guestTitle = $co->guest?->title?->name ? $co->guest->title->name . ' ' : '';
                  $guestName = $co->guest ? trim($guestTitle . $co->guest->guest_name) : 'Guest';
                  $staffName = $co->checkedOutBy?->name ?? 'System / Front Desk';
                  $coDate = $co->actual_checkout_at
                    ? $co->actual_checkout_at->format('d M Y, h:i A')
                    : (($co->checkout_date ? $co->checkout_date->format('d M Y') : '-') . ($co->checkout_time ? ', ' . $co->checkout_time : ''));
                @endphp
                <tr class="hover:bg-slate-50/80 transition-colors">
                  <td class="py-2.5 px-3 text-center font-mono text-slate-400">{{ $loop->iteration }}</td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap font-mono text-slate-700">{{ $coDate }}</td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap">
                    <div class="font-mono font-bold text-slate-900">{{ $co->room?->room_number ?? '-' }}</div>
                    @if($co->room?->categoryRelation?->name)
                      <div class="text-[11px] text-slate-400">{{ $co->room->categoryRelation->name }}</div>
                    @endif
                  </td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap font-mono font-semibold text-slate-700">
                    {{ $co->booking?->reserve_id ?: ($co->booking_id ? 'RES-' . $co->booking_id : '-') }}
                  </td>
                  <td class="py-2.5 px-3.5">
                    <div class="font-semibold text-slate-800">{{ $guestName }}</div>
                    <div class="text-[11px] text-slate-500 font-mono">{{ $co->guest?->mobile ?? '-' }}</div>
                  </td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap text-center font-mono">{{ $co->total_nights ?? 1 }}</td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap text-right font-mono font-semibold text-slate-800">
                    ₹ {{ number_format($co->grand_total ?? 0, 2) }}
                  </td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap text-right font-mono font-semibold text-slate-800">
                    ₹ {{ number_format($co->paid_amount ?? 0, 2) }}
                  </td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap text-right font-mono {{ ($co->balance_amount ?? 0) > 0.01 ? 'font-bold text-slate-900' : 'text-slate-400' }}">
                    ₹ {{ number_format($co->balance_amount ?? 0, 2) }}
                  </td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                      {{ $co->status ?? 'Checked Out' }}
                    </span>
                  </td>
                  <td class="py-2.5 px-3.5 whitespace-nowrap">
                    <div class="font-semibold text-slate-800">{{ $staffName }}</div>
                    @if($co->checkedOutBy?->role)
                      <div class="text-[11px] text-slate-400">{{ ucfirst($co->checkedOutBy->role) }}</div>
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
