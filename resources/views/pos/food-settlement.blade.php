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
            <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-sm shrink-0">
              <i class="fa-solid fa-file-invoice-dollar"></i>
            </span>
            <span>Food Settlement &amp; Sales Register</span>
            <span class="text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 px-2.5 py-0.5 rounded-full">
              {{ $restaurantBills->count() + $roomServiceBills->count() }} Bills
            </span>
          </h1>
          <p class="text-xs text-slate-500 mt-1 m-0">
            Latest bills shown first &bull; Restaurant (<strong>/RF</strong>) and Room Service (<strong>/RMF</strong>) settled food register with instant Room Transfer.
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
      <form method="GET" action="{{ route('pos.food-settlement') }}" id="food-settlement-filter-form" class="flex flex-wrap items-center gap-2.5">
        <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 text-xs font-bold text-slate-700 cursor-pointer hover:bg-slate-100">
          <input type="checkbox" name="zero_only" value="1" {{ $zeroOnly ? 'checked' : '' }} onchange="this.form.submit()" class="accent-rose-600 w-3.5 h-3.5 cursor-pointer">
          <span>Zero / Cancelled Only</span>
        </label>

        <select name="outlet" onchange="this.form.submit()" class="h-9 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-700 focus:outline-none focus:border-indigo-500">
          <option value="all" {{ $outlet === 'all' ? 'selected' : '' }}>All Outlets (RF &amp; RMF)</option>
          <option value="RF" {{ $outlet === 'RF' ? 'selected' : '' }}>Restaurant (/RF)</option>
          <option value="RMF" {{ $outlet === 'RMF' ? 'selected' : '' }}>Room Service (/RMF)</option>
        </select>

        <select name="billing_type" onchange="this.form.submit()" class="h-9 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-700 focus:outline-none focus:border-indigo-500">
          <option value="all" {{ $billingType === 'all' ? 'selected' : '' }}>All Payment Modes</option>
          <option value="Charged to Room Folio" {{ $billingType === 'Charged to Room Folio' ? 'selected' : '' }}>Charged to Room Folio</option>
          <option value="Cash Paid" {{ $billingType === 'Cash Paid' ? 'selected' : '' }}>Cash Paid</option>
          <option value="Digital UPI / Card Paid" {{ $billingType === 'Digital UPI / Card Paid' ? 'selected' : '' }}>Digital UPI / Card Paid</option>
        </select>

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

        <div class="inline-flex items-center gap-1.5 h-9 px-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs">
          <span class="font-bold text-slate-500">From:</span>
          <input type="date" name="from_date" id="fs-from-date" value="{{ $fromDate }}" class="bg-transparent border-none font-mono font-bold text-xs text-slate-800 focus:outline-none">
        </div>

        <div class="inline-flex items-center gap-1.5 h-9 px-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs">
          <span class="font-bold text-slate-500">To:</span>
          <input type="date" name="to_date" id="fs-to-date" value="{{ $toDate }}" class="bg-transparent border-none font-mono font-bold text-xs text-slate-800 focus:outline-none">
        </div>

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
      </form>
    </div>

    <!-- Summary KPI Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
      <div class="bg-white border border-indigo-100 rounded-2xl p-4 shadow-xs flex items-center justify-between">
        <div>
          <div class="text-[11px] font-bold uppercase text-indigo-500">Restaurant (/RF)</div>
          <div class="text-lg font-black font-mono text-indigo-700 mt-0.5">₹ {{ number_format(round($restaurantBillTotal), 0) }}</div>
          <div class="text-[11px] text-slate-500">{{ $restaurantBills->count() }} Bill(s) &bull; Net: ₹{{ number_format(round($restaurantNetTotal), 0) }}</div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center"><i class="fa-solid fa-chair"></i></div>
      </div>

      <div class="bg-white border border-emerald-100 rounded-2xl p-4 shadow-xs flex items-center justify-between">
        <div>
          <div class="text-[11px] font-bold uppercase text-emerald-600">Room Service (/RMF)</div>
          <div class="text-lg font-black font-mono text-emerald-700 mt-0.5">₹ {{ number_format(round($roomBillTotal), 0) }}</div>
          <div class="text-[11px] text-slate-500">{{ $roomServiceBills->count() }} Bill(s) &bull; Net: ₹{{ number_format(round($roomNetTotal), 0) }}</div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-bell-concierge"></i></div>
      </div>

      <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-xs flex items-center justify-between">
        <div>
          <div class="text-[11px] font-bold uppercase text-slate-400">Total Net Amount</div>
          <div class="text-lg font-black font-mono text-slate-900 mt-0.5">₹ {{ number_format(round($grandNetTotal), 0) }}</div>
          <div class="text-[11px] text-slate-500">Before GST / Taxes</div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center"><i class="fa-solid fa-calculator"></i></div>
      </div>

      <div class="bg-white border border-amber-200 rounded-2xl p-4 shadow-xs flex items-center justify-between">
        <div>
          <div class="text-[11px] font-bold uppercase text-amber-600">Grand Bill Amount</div>
          <div class="text-lg font-black font-mono text-amber-700 mt-0.5">₹ {{ number_format(round($grandBillTotal), 0) }}</div>
          <div class="text-[11px] text-slate-500">Combined RF + RMF Total</div>
        </div>
        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center"><i class="fa-solid fa-indian-rupee-sign"></i></div>
      </div>
    </div>

    {{-- SECTION 1: RESTAURANT (/RF) --}}
    @if($outlet === 'all' || $outlet === 'RF')
      <div class="bg-white border border-indigo-200/80 rounded-2xl shadow-xs overflow-hidden">
        <div class="bg-gradient-to-r from-indigo-50 to-white px-4 py-3 border-b border-indigo-100 flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-xs"><i class="fa-solid fa-chair"></i></span>
            <div>
              <h2 class="text-xs sm:text-sm font-black text-indigo-950 m-0 uppercase tracking-wide">Restaurant (/RF)</h2>
              <p class="text-[11px] text-indigo-600/80 m-0 font-medium">Table Dine-In &amp; Takeaway Bills &bull; Transfer to Guest Room if requested</p>
            </div>
          </div>
          <div class="text-xs font-mono font-black text-indigo-800 bg-white px-3 py-1 rounded-xl border border-indigo-200">
            Subtotal: ₹ {{ number_format(round($restaurantBillTotal), 0) }} ({{ $restaurantBills->count() }} Bills)
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">
                <th class="py-2.5 px-4 whitespace-nowrap">Bill No</th>
                <th class="py-2.5 px-4 whitespace-nowrap">Date &amp; Time</th>
                <th class="py-2.5 px-4 whitespace-nowrap">Table</th>
                <th class="py-2.5 px-4 whitespace-nowrap">Guest &amp; Payment</th>
                <th class="py-2.5 px-4 min-w-[180px]">Remarks</th>
                <th class="py-2.5 px-4 text-right whitespace-nowrap">Net Amount</th>
                <th class="py-2.5 px-4 text-right whitespace-nowrap">Bill Amount</th>
                <th class="py-2.5 px-4 text-center whitespace-nowrap print:hidden">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              @forelse($restaurantBills as $row)
                <tr class="hover:bg-slate-50/80 transition-colors {{ $row->is_zero ? 'bg-rose-50/40 text-rose-600' : 'text-slate-800' }}">
                  <td class="py-3 px-4 font-mono font-black whitespace-nowrap">
                    {{ $row->bill_no }}
                    @if($row->is_zero)
                      <span class="ml-1 px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[9px] font-black uppercase">Cancelled</span>
                    @endif
                  </td>
                  <td class="py-3 px-4 font-mono whitespace-nowrap">
                    <div class="font-bold">{{ $row->bill_date }}</div>
                    <div class="text-[10px] opacity-75">{{ $row->bill_time }}</div>
                  </td>
                  <td class="py-3 px-4 font-bold whitespace-nowrap">{{ $row->table_or_room }}</td>
                  <td class="py-3 px-4 whitespace-nowrap">
                    <div class="font-bold">{{ $row->guest_name }}</div>
                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $row->is_zero ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                      {{ $row->is_transferred ? 'Transferred to Room' : $row->billing_type }}
                    </span>
                  </td>
                  <td class="py-3 px-4 text-[11px] font-medium {{ $row->is_zero ? 'text-rose-600 font-bold' : 'text-slate-500' }}">
                    {{ $row->remarks ?: '-' }}
                  </td>
                  <td class="py-3 px-4 text-right font-mono font-bold whitespace-nowrap">₹ {{ number_format(round($row->net_amount), 0) }}</td>
                  <td class="py-3 px-4 text-right font-mono font-black whitespace-nowrap">₹ {{ number_format(round($row->bill_amount), 0) }}</td>
                  <td class="py-3 px-4 text-center whitespace-nowrap print:hidden">
                    @if($row->is_zero)
                      <span class="text-[10px] font-bold text-rose-500 uppercase">Transferred</span>
                    @elseif($row->can_transfer_to_room)
                      <button type="button"
                              onclick="openTransferToRoomModal({{ $row->id }}, @js($row->bill_no), {{ $row->bill_amount }}, @js($row->table_or_room), {{ $row->room_id ?: 'null' }})"
                              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 text-[11px] font-extrabold transition-all cursor-pointer shadow-2xs"
                              title="Attach this Restaurant bill to a Guest's Room Folio">
                        <i class="fa-solid fa-door-open"></i>
                        <span>Attach to Room</span>
                      </button>
                    @elseif($row->billing_type === 'Charged to Room Folio')
                      <span class="text-[10px] font-bold text-indigo-600">In Room Folio</span>
                    @else
                      <span class="text-slate-300">-</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="8" class="py-8 px-4 text-center text-slate-400 italic">No Restaurant (/RF) bills found for this filter.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    @endif

    {{-- SECTION 2: ROOM SERVICE (/RMF) --}}
    @if($outlet === 'all' || $outlet === 'RMF')
      <div class="bg-white border border-emerald-200/80 rounded-2xl shadow-xs overflow-hidden">
        <div class="bg-gradient-to-r from-emerald-50 to-white px-4 py-3 border-b border-emerald-100 flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <span class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-xs"><i class="fa-solid fa-bell-concierge"></i></span>
            <div>
              <h2 class="text-xs sm:text-sm font-black text-emerald-950 m-0 uppercase tracking-wide">Room Service (/RMF)</h2>
              <p class="text-[11px] text-emerald-700/80 m-0 font-medium">In-Room Dining &amp; Transferred Room Folio Food Bills</p>
            </div>
          </div>
          <div class="text-xs font-mono font-black text-emerald-800 bg-white px-3 py-1 rounded-xl border border-emerald-200">
            Subtotal: ₹ {{ number_format(round($roomBillTotal), 0) }} ({{ $roomServiceBills->count() }} Bills)
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">
                <th class="py-2.5 px-4 whitespace-nowrap">Bill No</th>
                <th class="py-2.5 px-4 whitespace-nowrap">Date &amp; Time</th>
                <th class="py-2.5 px-4 whitespace-nowrap">Room</th>
                <th class="py-2.5 px-4 whitespace-nowrap">Guest &amp; Payment</th>
                <th class="py-2.5 px-4 min-w-[180px]">Remarks</th>
                <th class="py-2.5 px-4 text-right whitespace-nowrap">Net Amount</th>
                <th class="py-2.5 px-4 text-right whitespace-nowrap">Bill Amount</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              @forelse($roomServiceBills as $row)
                <tr class="hover:bg-slate-50/80 transition-colors {{ $row->is_zero ? 'bg-rose-50/40 text-rose-600' : 'text-slate-800' }}">
                  <td class="py-3 px-4 font-mono font-black whitespace-nowrap">{{ $row->bill_no }}</td>
                  <td class="py-3 px-4 font-mono whitespace-nowrap">
                    <div class="font-bold">{{ $row->bill_date }}</div>
                    <div class="text-[10px] opacity-75">{{ $row->bill_time }}</div>
                  </td>
                  <td class="py-3 px-4 font-bold whitespace-nowrap">
                    <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-mono">R{{ $row->table_or_room }}</span>
                  </td>
                  <td class="py-3 px-4 whitespace-nowrap">
                    <div class="font-bold">{{ $row->guest_name }}</div>
                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">{{ $row->billing_type }}</span>
                  </td>
                  <td class="py-3 px-4 text-[11px] font-medium text-slate-600">
                    {{ $row->remarks ?: '-' }}
                  </td>
                  <td class="py-3 px-4 text-right font-mono font-bold whitespace-nowrap">₹ {{ number_format(round($row->net_amount), 0) }}</td>
                  <td class="py-3 px-4 text-right font-mono font-black whitespace-nowrap">₹ {{ number_format(round($row->bill_amount), 0) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="py-8 px-4 text-center text-slate-400 italic">No Room Service (/RMF) bills found for this filter.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    @endif

  </div>
</main>

<!-- TRANSFER TO ROOM CONFIRMATION MODAL -->
<div id="transfer-to-room-modal" class="fixed inset-0 z-[65] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 hidden">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden animate-in fade-in zoom-in-95 duration-150">
    <div class="bg-gradient-to-r from-indigo-600 to-violet-700 text-white px-5 py-3.5 flex items-center justify-between">
      <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-white/20 flex items-center justify-center text-sm">
          <i class="fa-solid fa-door-open"></i>
        </div>
        <div>
          <h3 class="text-sm font-black text-white m-0">Attach Bill to Room Folio</h3>
          <div class="text-[11px] text-indigo-100 font-mono" id="trm-bill-subtitle">Bill #</div>
        </div>
      </div>
      <button type="button" onclick="closeTransferToRoomModal()" class="w-7 h-7 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-lg cursor-pointer border-none">&times;</button>
    </div>

    <div class="p-4 sm:p-5 space-y-3.5 text-xs">
      <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 font-medium leading-relaxed">
        <i class="fa-solid fa-circle-info text-amber-600 mr-1"></i>
        This bill will be attached to the selected guest's room bill. A new <strong>Room Service (/RMF)</strong> entry will be created, and the original <strong>/RF</strong> bill will be marked cancelled (<strong>₹ 0.00</strong>).
      </div>

      <div>
        <label class="block text-[11px] font-extrabold text-slate-600 uppercase mb-1">
          Select Residing Guest Room <span class="text-rose-500">*</span>
        </label>
        <select id="trm-room-select" onchange="onTrmRoomSelectChange(this)" class="w-full h-10 px-3 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800 focus:outline-none focus:border-indigo-500">
          <option value="">-- Choose Room Number --</option>
          @foreach($activeRooms as $rm)
            <option value="{{ $rm->id }}" data-room="{{ $rm->room_number }}">Room {{ $rm->room_number }} - {{ $rm->guest_name }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block text-[11px] font-extrabold text-slate-600 uppercase mb-1">
          Transfer Remarks
        </label>
        <input type="text" id="trm-remarks" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-indigo-500" placeholder="Auto-filled when room is selected...">
      </div>
    </div>

    <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
      <button type="button" onclick="closeTransferToRoomModal()" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer">
        Cancel
      </button>
      <button type="button" id="trm-confirm-btn" onclick="submitTransferToRoom()" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow-xs cursor-pointer flex items-center gap-1.5">
        <i class="fa-solid fa-check"></i>
        <span>Confirm Transfer to Room</span>
      </button>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  let trmOrderId = null;
  let trmBillNo = '';

  function onFoodSettlePresetChange(sel) {
    const fromInp = document.getElementById('fs-from-date');
    const toInp = document.getElementById('fs-to-date');
    if (fromInp) fromInp.value = '';
    if (toInp) toInp.value = '';
    sel.form.submit();
  }

  function openTransferToRoomModal(orderId, billNo, amount, tableName, defaultRoomId = null) {
    trmOrderId = orderId;
    trmBillNo = billNo;
    document.getElementById('trm-bill-subtitle').textContent = `${billNo} • ${tableName} • ₹ ${Math.round(Number(amount || 0)).toLocaleString('en-IN')}`;
    const sel = document.getElementById('trm-room-select');
    sel.value = defaultRoomId ? String(defaultRoomId) : '';
    document.getElementById('trm-remarks').value = '';
    if (sel.value) {
      onTrmRoomSelectChange(sel);
    }
    document.getElementById('transfer-to-room-modal').classList.remove('hidden');
  }

  function closeTransferToRoomModal() {
    document.getElementById('transfer-to-room-modal').classList.add('hidden');
  }

  function onTrmRoomSelectChange(sel) {
    sel = sel || document.getElementById('trm-room-select');
    if (!sel) return;
    const opt = sel.options[sel.selectedIndex];
    const roomNo = opt ? opt.getAttribute('data-room') : '';
    const remInp = document.getElementById('trm-remarks');
    if (remInp) {
      remInp.value = roomNo ? `Transferred to Room #${roomNo} bill from ${trmBillNo}` : '';
    }
  }

  async function submitTransferToRoom() {
    const roomId = document.getElementById('trm-room-select')?.value;
    const remarks = document.getElementById('trm-remarks')?.value?.trim() || '';
    const btn = document.getElementById('trm-confirm-btn');

    if (!roomId) {
      Swal.fire({ icon: 'warning', title: 'Room Required', text: 'Please select a residing guest room number.' });
      return;
    }

    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Transferring...';
    }

    try {
      const res = await fetch(`{{ url('pos/food-settlement') }}/${trmOrderId}/transfer-to-room`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ room_id: roomId, remarks: remarks })
      });
      const data = await res.json();
      if (data.success) {
        closeTransferToRoomModal();
        Swal.fire({ icon: 'success', title: 'Transferred!', text: data.message }).then(() => {
          window.location.reload();
        });
      } else {
        Swal.fire({ icon: 'error', title: 'Failed', text: data.message || 'Could not transfer bill.' });
      }
    } catch (e) {
      Swal.fire({ icon: 'error', title: 'Error', text: 'Network error during transfer.' });
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-check"></i><span>Confirm Transfer to Room</span>';
      }
    }
  }
</script>
@endpush
