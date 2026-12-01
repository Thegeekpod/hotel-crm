@extends('frontoffice.layouts.app')

@section('title', 'Food Settlement & Sales Register - Hotel Sagar Sonnet PMS')

@section('content')
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    <!-- Top Header Card -->
    <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
          <h1 class="m-0 text-base sm:text-lg font-extrabold text-slate-900 flex items-center gap-2.5 flex-wrap">
            <i class="fa-solid fa-file-invoice-dollar text-amber-600"></i>
            <span>Food Settlement &amp; Sales Register</span>
            <span class="text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 px-2.5 py-0.5 rounded-full">
              {{ $restaurantBills->count() + $roomServiceBills->count() }} Bills
            </span>
          </h1>
          <p class="text-xs text-slate-500 mt-1 m-0">
            Restaurant (<strong>/RF</strong>) &amp; Room Service (<strong>/RMF</strong>) settled food bills register with net and gross GST totals.
          </p>
        </div>
        <div class="w-full md:w-auto flex items-center gap-2 flex-wrap">
          <a href="{{ route('pos.index') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl transition-all shadow-xs">
            <i class="fa-solid fa-utensils"></i> POS Terminal
          </a>
          <a href="{{ route('pos.orders.index') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs">
            <i class="fa-solid fa-clock-rotate-left text-cyan-600"></i> KOT History
          </a>
          <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs cursor-pointer">
            <i class="fa-solid fa-print text-indigo-600"></i> Print
          </button>
        </div>
      </div>
    </div>

    <!-- Filter Toolbar -->
    <div class="bg-white border border-slate-200/80 rounded-2xl p-3.5 sm:p-4 shadow-xs print:hidden">
      <form method="GET" action="{{ route('pos.food-settlement') }}" id="food-settlement-filter-form" class="flex flex-col gap-3">
        <div class="flex flex-wrap items-center gap-2.5">

          <!-- Show zero amount bill only -->
          <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 text-xs font-bold text-slate-700 cursor-pointer hover:bg-slate-100">
            <input type="checkbox" name="zero_only" value="1" {{ $zeroOnly ? 'checked' : '' }} onchange="this.form.submit()" class="accent-rose-600 w-3.5 h-3.5 cursor-pointer">
            <span>Show zero amount bill only</span>
          </label>

          <!-- Outlet Dropdown -->
          <select name="outlet" onchange="this.form.submit()" class="h-9 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-700 focus:outline-none focus:border-indigo-500">
            <option value="all" {{ $outlet === 'all' ? 'selected' : '' }}>All Outlets (RF &amp; RMF)</option>
            <option value="RF" {{ $outlet === 'RF' ? 'selected' : '' }}>Restaurant (/RF)</option>
            <option value="RMF" {{ $outlet === 'RMF' ? 'selected' : '' }}>Room Service (/RMF)</option>
          </select>

          <!-- Billing Mode Dropdown -->
          <select name="billing_type" onchange="this.form.submit()" class="h-9 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-700 focus:outline-none focus:border-indigo-500">
            <option value="all" {{ $billingType === 'all' ? 'selected' : '' }}>All Billing Modes</option>
            <option value="Charged to Room Folio" {{ $billingType === 'Charged to Room Folio' ? 'selected' : '' }}>Charged to Room Folio</option>
            <option value="Cash Paid" {{ $billingType === 'Cash Paid' ? 'selected' : '' }}>Cash Paid</option>
            <option value="Digital UPI / Card Paid" {{ $billingType === 'Digital UPI / Card Paid' ? 'selected' : '' }}>Digital UPI / Card Paid</option>
          </select>

          <!-- Date Preset Dropdown -->
          <select name="preset" onchange="onFoodSettlePresetChange(this)" class="h-9 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-700 focus:outline-none focus:border-indigo-500">
            <option value="today" {{ $preset === 'today' ? 'selected' : '' }}>Today</option>
            <option value="yesterday" {{ $preset === 'yesterday' ? 'selected' : '' }}>Yesterday</option>
            <option value="this_week" {{ $preset === 'this_week' ? 'selected' : '' }}>This Week</option>
            <option value="this_month" {{ $preset === 'this_month' ? 'selected' : '' }}>This Month</option>
            <option value="all" {{ $preset === 'all' ? 'selected' : '' }}>All Dates</option>
            @if($preset === 'custom')
              <option value="custom" selected>Custom Range</option>
            @endif
          </select>

          <!-- From Date -->
          <div class="inline-flex items-center gap-1.5 h-9 px-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs">
            <span class="font-bold text-slate-500">From:</span>
            <input type="date" name="from_date" id="fs-from-date" value="{{ $fromDate }}" class="bg-transparent border-none font-mono font-bold text-xs text-slate-800 focus:outline-none">
          </div>

          <!-- To Date -->
          <div class="inline-flex items-center gap-1.5 h-9 px-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs">
            <span class="font-bold text-slate-500">To:</span>
            <input type="date" name="to_date" id="fs-to-date" value="{{ $toDate }}" class="bg-transparent border-none font-mono font-bold text-xs text-slate-800 focus:outline-none">
          </div>

          <!-- Search Box -->
          <div class="relative flex-1 min-w-[200px]">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
            <input type="text" name="search" value="{{ $search }}" placeholder="Search Bill #, Table, Room, Guest..." class="w-full h-9 pl-8 pr-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-medium">
          </div>

          <button type="submit" class="h-9 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold text-xs shadow-xs transition-all cursor-pointer">
            SHOW
          </button>

          <a href="{{ route('pos.food-settlement') }}" class="h-9 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs inline-flex items-center gap-1">
            <i class="fa-solid fa-rotate-left text-[10px]"></i> Reset
          </a>
        </div>
      </form>
    </div>

    <!-- Summary KPI Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
      <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-xs flex items-center justify-between">
        <div>
          <div class="text-[11px] font-bold uppercase text-slate-400">Restaurant (/RF)</div>
          <div class="text-lg font-black font-mono text-indigo-700 mt-0.5">₹ {{ number_format($restaurantBillTotal, 2) }}</div>
          <div class="text-[11px] text-slate-500">{{ $restaurantBills->count() }} Bill(s) &bull; Net: ₹{{ number_format($restaurantNetTotal, 2) }}</div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center"><i class="fa-solid fa-chair"></i></div>
      </div>

      <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-xs flex items-center justify-between">
        <div>
          <div class="text-[11px] font-bold uppercase text-slate-400">Room Service (/RMF)</div>
          <div class="text-lg font-black font-mono text-emerald-700 mt-0.5">₹ {{ number_format($roomBillTotal, 2) }}</div>
          <div class="text-[11px] text-slate-500">{{ $roomServiceBills->count() }} Bill(s) &bull; Net: ₹{{ number_format($roomNetTotal, 2) }}</div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-bell-concierge"></i></div>
      </div>

      <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-xs flex items-center justify-between">
        <div>
          <div class="text-[11px] font-bold uppercase text-slate-400">Total Net Amount</div>
          <div class="text-lg font-black font-mono text-slate-900 mt-0.5">₹ {{ number_format($grandNetTotal, 2) }}</div>
          <div class="text-[11px] text-slate-500">Before GST / Taxes</div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center"><i class="fa-solid fa-calculator"></i></div>
      </div>

      <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-xs flex items-center justify-between">
        <div>
          <div class="text-[11px] font-bold uppercase text-slate-400">Grand Bill Amount</div>
          <div class="text-lg font-black font-mono text-amber-700 mt-0.5">₹ {{ number_format($grandBillTotal, 2) }}</div>
          <div class="text-[11px] text-slate-500">Combined RF + RMF Total</div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center"><i class="fa-solid fa-indian-rupee-sign"></i></div>
      </div>
    </div>

    <!-- Grouped Sales Register Table -->
    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-xs overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-slate-100/90 border-b border-slate-200 text-[11px] font-extrabold text-slate-600 uppercase tracking-wider">
              <th class="py-3 px-4 whitespace-nowrap">Bill No</th>
              <th class="py-3 px-4 whitespace-nowrap">Bill Date</th>
              <th class="py-3 px-4 whitespace-nowrap">Bill Time</th>
              <th class="py-3 px-4 whitespace-nowrap">Table / Room</th>
              <th class="py-3 px-4 whitespace-nowrap">Guest &amp; Payment Mode</th>
              <th class="py-3 px-4 text-right whitespace-nowrap">Net Amount</th>
              <th class="py-3 px-4 text-right whitespace-nowrap">Bill Amount</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">

            {{-- SECTION 1: RESTAURANT (/RF) --}}
            @if($outlet === 'all' || $outlet === 'RF')
              <tr class="bg-indigo-50/70 border-y border-indigo-100">
                <td colspan="7" class="py-2 px-4 font-black text-indigo-800 uppercase tracking-wider text-xs">
                  RESTAURANT (/RF)
                </td>
              </tr>
              @forelse($restaurantBills as $row)
                <tr class="hover:bg-slate-50/80 transition-colors {{ $row->is_zero ? 'text-rose-600' : 'text-slate-800' }}">
                  <td class="py-2.5 px-4 font-mono font-extrabold whitespace-nowrap">{{ $row->bill_no }}</td>
                  <td class="py-2.5 px-4 font-mono whitespace-nowrap">{{ $row->bill_date }}</td>
                  <td class="py-2.5 px-4 font-mono whitespace-nowrap">{{ $row->bill_time }}</td>
                  <td class="py-2.5 px-4 font-bold whitespace-nowrap">{{ $row->table_or_room }}</td>
                  <td class="py-2.5 px-4 whitespace-nowrap">
                    <span class="font-semibold">{{ $row->guest_name }}</span>
                    <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">{{ $row->billing_type }}</span>
                  </td>
                  <td class="py-2.5 px-4 text-right font-mono font-bold whitespace-nowrap">{{ number_format($row->net_amount, 2) }}</td>
                  <td class="py-2.5 px-4 text-right font-mono font-black whitespace-nowrap">{{ number_format($row->bill_amount, 2) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="py-4 px-4 text-center text-slate-400 italic">No Restaurant (/RF) bills found for this filter.</td>
                </tr>
              @endforelse
              @if($restaurantBills->count() > 0)
                <tr class="bg-slate-50 font-black border-t border-slate-200">
                  <td colspan="5" class="py-2 px-4 text-right text-[11px] uppercase text-slate-600">Restaurant Subtotal ({{ $restaurantBills->count() }} Bills):</td>
                  <td class="py-2 px-4 text-right font-mono text-slate-800">₹ {{ number_format($restaurantNetTotal, 2) }}</td>
                  <td class="py-2 px-4 text-right font-mono text-indigo-700">₹ {{ number_format($restaurantBillTotal, 2) }}</td>
                </tr>
              @endif
            @endif

            {{-- SECTION 2: ROOM SERVICE (/RMF) --}}
            @if($outlet === 'all' || $outlet === 'RMF')
              <tr class="bg-emerald-50/70 border-y border-emerald-100">
                <td colspan="7" class="py-2 px-4 font-black text-emerald-800 uppercase tracking-wider text-xs">
                  ROOM SERVICE (/RMF)
                </td>
              </tr>
              @forelse($roomServiceBills as $row)
                <tr class="hover:bg-slate-50/80 transition-colors {{ $row->is_zero ? 'text-rose-600' : 'text-slate-800' }}">
                  <td class="py-2.5 px-4 font-mono font-extrabold whitespace-nowrap">{{ $row->bill_no }}</td>
                  <td class="py-2.5 px-4 font-mono whitespace-nowrap">{{ $row->bill_date }}</td>
                  <td class="py-2.5 px-4 font-mono whitespace-nowrap">{{ $row->bill_time }}</td>
                  <td class="py-2.5 px-4 font-bold whitespace-nowrap">{{ $row->table_or_room }}</td>
                  <td class="py-2.5 px-4 whitespace-nowrap">
                    <span class="font-semibold">{{ $row->guest_name }}</span>
                    <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">{{ $row->billing_type }}</span>
                  </td>
                  <td class="py-2.5 px-4 text-right font-mono font-bold whitespace-nowrap">{{ number_format($row->net_amount, 2) }}</td>
                  <td class="py-2.5 px-4 text-right font-mono font-black whitespace-nowrap">{{ number_format($row->bill_amount, 2) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="py-4 px-4 text-center text-slate-400 italic">No Room Service (/RMF) bills found for this filter.</td>
                </tr>
              @endforelse
              @if($roomServiceBills->count() > 0)
                <tr class="bg-slate-50 font-black border-t border-slate-200">
                  <td colspan="5" class="py-2 px-4 text-right text-[11px] uppercase text-slate-600">Room Service Subtotal ({{ $roomServiceBills->count() }} Bills):</td>
                  <td class="py-2 px-4 text-right font-mono text-slate-800">₹ {{ number_format($roomNetTotal, 2) }}</td>
                  <td class="py-2 px-4 text-right font-mono text-emerald-700">₹ {{ number_format($roomBillTotal, 2) }}</td>
                </tr>
              @endif
            @endif

          </tbody>
          <tfoot>
            <tr class="bg-slate-900 text-white font-black text-xs">
              <td colspan="5" class="py-3 px-4 text-right uppercase tracking-wider">Grand Total ({{ $restaurantBills->count() + $roomServiceBills->count() }} Bills):</td>
              <td class="py-3 px-4 text-right font-mono">₹ {{ number_format($grandNetTotal, 2) }}</td>
              <td class="py-3 px-4 text-right font-mono text-amber-300">₹ {{ number_format($grandBillTotal, 2) }}</td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>

  </div>
</main>
@endsection

@push('scripts')
<script>
  function onFoodSettlePresetChange(sel) {
    // Clear explicit from/to dates when choosing a preset so controller applies the preset cleanly
    const fromInp = document.getElementById('fs-from-date');
    const toInp = document.getElementById('fs-to-date');
    if (fromInp) fromInp.value = '';
    if (toInp) toInp.value = '';
    sel.form.submit();
  }
</script>
@endpush
