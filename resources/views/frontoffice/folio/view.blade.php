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

<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    <!-- Top Header -->
    @php
      $backUrl = request('back') === 'checkout' ? route('frontoffice.checkout') : route('frontoffice.folio');
      $backLabel = request('back') === 'checkout' ? 'Back to Checkout' : 'Back to Settlements';
    @endphp
    <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col gap-3">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-3 flex-1 min-w-0">
          <a href="{{ $backUrl }}" class="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors shrink-0" title="{{ $backLabel }}">
            <i class="fa-solid fa-arrow-left text-xs"></i>
          </a>
          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-2 flex-wrap">
              <h1 class="text-base sm:text-lg font-bold text-slate-900 m-0">{{ $pg['name'] ?? 'Guest' }}</h1>
              <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-mono font-semibold shrink-0">{{ $folio['reserve_id'] }}</span>
              <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-mono shrink-0">{{ $folio['settle_number'] }}</span>
              <span class="px-2 py-0.5 rounded bg-slate-800 text-white text-[11px] font-semibold uppercase shrink-0">{{ $folio['status'] }}</span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5 m-0">
              {{ $folio['registration_type'] ?? 'Regular' }} &bull; Check-In: {{ $folio['checkin_date_fmt'] }} &bull; Check-Out: {{ $folio['checkout_date_fmt'] }} ({{ $folio['total_nights'] }} Night{{ $folio['total_nights'] > 1 ? 's' : '' }})
            </p>
          </div>
        </div>

        <div class="flex items-center gap-1.5 flex-wrap shrink-0">
          @php $fvAttachOn = !empty($folio['food_bill_attach_flag']); @endphp
          <button type="button" id="fv-attach-food-btn" onclick="confirmToggleFvAttachFood()" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg {{ $fvAttachOn ? 'bg-emerald-600 hover:bg-emerald-700 border-emerald-700 text-white' : 'bg-amber-50 hover:bg-amber-100 border-amber-300 text-amber-900' }} border text-xs font-bold transition-colors cursor-pointer" title="Merge Food Bill into Room Tariff & hide KOTs on Room/Combined Bill">
            <i class="fa-solid fa-link {{ $fvAttachOn ? 'text-white' : 'text-amber-600' }}"></i>
            <span id="fv-attach-food-label">{{ $fvAttachOn ? 'Food Attached to Room Tariff (Edit / Detach)' : 'Food Bill Attach to Room Tariff' }}</span>
          </button>
          <button type="button" onclick="printViewPageBill('combined')" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition-colors cursor-pointer">
            <i class="fa-solid fa-receipt text-slate-400"></i>
            <span>Combined Bill</span>
          </button>
          <button type="button" onclick="printViewPageBill('room')" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition-colors cursor-pointer">
            <i class="fa-solid fa-bed text-slate-400"></i>
            <span>Room Bill</span>
          </button>
          <button type="button" onclick="printViewPageBill('food')" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition-colors cursor-pointer">
            <i class="fa-solid fa-utensils text-slate-400"></i>
            <span>Food Bill</span>
          </button>
          <button type="button" onclick="printViewPageBill('extra')" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition-colors cursor-pointer">
            <i class="fa-solid fa-bell-concierge text-slate-400"></i>
            <span>Extra Services</span>
          </button>
          @if(!empty($pg['id']))
            <a href="{{ route('frontoffice.guest.edit', ['id' => $pg['id'], 'back' => url()->full()]) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 border border-blue-200 text-blue-700 text-xs font-semibold transition-colors">
              <i class="fa-solid fa-user-pen text-blue-600"></i>
              <span>Edit Guest</span>
            </a>
          @endif
          @if(!$isCheckedOut && ($folio['status'] ?? '') !== 'Cancelled')
            <a href="{{ route('frontoffice.folio.swipe', $folio['id']) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition-colors">
              <i class="fa-solid fa-arrow-right-arrow-left text-slate-400"></i>
              <span>Swipe Room</span>
            </a>
            <a href="{{ route('frontoffice.folio.extend-stay', ['id' => $folio['id'], 'back' => request('back', 'folio')]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition-colors">
              <i class="fa-solid fa-calendar-plus"></i>
              <span>Extend Stay</span>
            </a>
          @endif
        </div>
      </div>
    </div>

    <!-- Main 2-Column Content -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

      <!-- LEFT COLUMN (7 Cols): Guest, Rooms, Room Services, POS Food, History -->
      <div class="lg:col-span-7 space-y-4">

        <!-- Guest Info -->
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
          <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-3 border-b border-slate-100 flex items-center gap-2">
            <i class="fa-solid fa-user-tie text-indigo-600"></i> Primary Guest &amp; Stay Info
          </h2>
          <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">Mobile</div>
              <div class="font-mono font-bold text-slate-800 mt-0.5">{{ $pg['mobile'] ?? 'N/A' }}</div>
            </div>
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">City / Address</div>
              <div class="font-semibold text-slate-700 mt-0.5 truncate">{{ $pg['city'] ?? ($pg['address'] ?? 'N/A') }}</div>
            </div>
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">ID Proof</div>
              <div class="font-semibold text-slate-700 mt-0.5 truncate">{{ $pg['id_card_type'] ?? 'ID' }}: {{ $pg['id_card_number'] ?? 'N/A' }}</div>
            </div>
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">Meal Plan</div>
              <div class="font-bold text-indigo-700 mt-0.5">{{ $folio['plan_name'] ?? 'Room Only (EP)' }}</div>
            </div>
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">Check-In</div>
              <div class="font-mono font-bold text-emerald-700 mt-0.5">{{ $folio['checkin_date_fmt'] }} <span class="text-[10px] text-slate-400">{{ $folio['checkin_time_fmt'] }}</span></div>
            </div>
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">Check-Out</div>
              <div class="font-mono font-bold text-rose-700 mt-0.5">{{ $folio['checkout_date_fmt'] }} <span class="text-[10px] text-slate-400">{{ $folio['checkout_time_fmt'] }}</span></div>
            </div>
          </div>

          @if(!empty($folio['company']))
            <div class="mt-3 p-2.5 rounded-xl bg-indigo-50 border border-indigo-200 flex flex-wrap items-center justify-between gap-2 text-xs">
              <span class="font-bold text-indigo-800"><i class="fa-solid fa-building mr-1.5"></i>{{ $folio['company']['name'] }}</span>
              <span class="font-mono font-bold text-indigo-900">GSTIN: {{ $folio['company']['gstin'] ?? 'N/A' }}</span>
            </div>
          @endif
        </div>

        <!-- Rooms & Occupants -->
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
          <div class="flex items-center justify-between pb-2.5 mb-3 border-b border-slate-100">
            <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 flex items-center gap-2">
              <i class="fa-solid fa-bed text-indigo-600"></i> Rooms &amp; Occupants ({{ count($rooms) }})
            </h2>
            @if(!$isCheckedOut && count($rooms) > 0)
              <a href="{{ route('frontoffice.folio.swipe', $folio['id']) }}" class="text-xs font-bold text-indigo-600 hover:underline">
                <i class="fa-solid fa-arrow-right-arrow-left mr-1"></i>Swipe Room
              </a>
            @endif
          </div>
          <div class="space-y-2.5">
            @forelse($rooms as $rm)
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                  <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-lg bg-indigo-600 text-white font-mono font-black text-xs">R{{ $rm['room_number'] }}</span>
                    <span class="text-xs font-extrabold text-slate-800">{{ $rm['category'] }}</span>
                    <span class="text-[11px] text-slate-500">Floor {{ $rm['floor'] }} &bull; {{ $rm['bedding'] ?? '' }}</span>
                  </div>
                  @if(!empty($rm['occupants']))
                    <div class="mt-2 flex flex-wrap gap-1.5">
                      @foreach($rm['occupants'] as $occ)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-700 text-[11px] font-semibold">
                          <i class="fa-solid fa-user text-indigo-400 text-[9px]"></i> {{ $occ['name'] }}
                        </span>
                      @endforeach
                    </div>
                  @endif
                </div>
                <div class="text-left sm:text-right shrink-0">
                  <div class="font-mono font-black text-xs text-slate-800">₹ {{ number_format($rm['rate'] ?? 0, 2) }}<span class="text-[10px] font-normal text-slate-500">/night</span></div>
                  <div class="text-[10px] font-bold {{ !empty($rm['is_checked_out']) ? 'text-slate-400' : 'text-emerald-600' }}">{{ !empty($rm['is_checked_out']) ? 'Checked Out' : 'Active' }}</div>
                </div>
              </div>
            @empty
              <div class="text-xs text-slate-400 italic py-2">No rooms assigned yet.</div>
            @endforelse
          </div>
        </div>

        <!-- Room & Extra Services -->
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
          <div class="flex items-center justify-between pb-2.5 mb-3 border-b border-slate-100">
            <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 flex items-center gap-2">
              <i class="fa-solid fa-bell-concierge text-amber-500"></i> Room &amp; Extra Services ({{ count($extraServices) }})
            </h2>
            <span class="font-mono text-xs font-black text-slate-800">₹ {{ number_format($folio['total_extra_services_amount'] ?? 0, 2) }}</span>
          </div>
          <div class="space-y-2">
            @forelse($extraServices as $o)
              <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-start justify-between gap-2 text-xs">
                <div>
                  <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="font-mono font-bold text-indigo-700">#{{ $o['order_number'] }}</span>
                    <span class="text-[10px] text-slate-400">{{ $o['date'] }}</span>
                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold {{ ($o['payment_status'] ?? '') === 'Charged to Room Folio' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">{{ $o['payment_status'] }}</span>
                  </div>
                  <div class="text-[11px] text-slate-700 font-medium mt-0.5">{{ $o['items_summary'] ?? 'Room Service' }}</div>
                </div>
                <div class="font-mono font-black text-slate-800 shrink-0">₹ {{ number_format($o['total_amount'] ?? 0, 2) }}</div>
              </div>
            @empty
              <div class="text-xs text-slate-400 py-2 text-center">No extra room service charges recorded.</div>
            @endforelse
          </div>
        </div>

        <!-- POS & In-Room Dining Food Orders -->
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
          <div class="flex items-center justify-between pb-2.5 mb-3 border-b border-slate-100">
            <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 flex items-center gap-2">
              <i class="fa-solid fa-utensils text-emerald-600"></i> POS &amp; Dining Food Orders ({{ count($foodOrders) }})
            </h2>
            <span class="font-mono text-xs font-black text-slate-800">₹ {{ number_format($folio['total_food_amount'] ?? 0, 2) }}</span>
          </div>
          @if(!empty($folio['food_advance']['has_food_advance']))
            <div class="mb-2.5 p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs flex flex-wrap items-center justify-between gap-2">
              <span class="font-bold text-emerald-800">Food Advance: <b>₹ {{ number_format($folio['food_advance']['advance_amount'] ?? 0, 2) }}</b></span>
              <span class="font-mono text-emerald-700">Used: ₹ {{ number_format($folio['food_advance']['used_from_advance'] ?? 0, 2) }} &bull; Unused Credit: ₹ {{ number_format($folio['food_advance']['unused_advance'] ?? 0, 2) }}</span>
            </div>
          @endif
          <div class="space-y-2">
            @forelse($foodOrders as $o)
              <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-start justify-between gap-2 text-xs">
                <div>
                  <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="font-mono font-bold text-emerald-700">#{{ $o['order_number'] }}</span>
                    @if(!empty($o['table_number']))
                      <span class="px-1.5 py-0.2 rounded bg-slate-200 text-slate-700 text-[9px] font-bold">Table {{ $o['table_number'] }}</span>
                    @endif
                    <span class="text-[10px] text-slate-400">{{ $o['date'] }}</span>
                    <span class="px-1.5 py-0.2 rounded text-[9px] font-bold {{ ($o['payment_status'] ?? '') === 'Charged to Room Folio' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">{{ $o['payment_status'] }}</span>
                  </div>
                  <div class="text-[11px] text-slate-700 font-medium mt-0.5">{{ $o['items_summary'] ?? 'POS Order' }}</div>
                </div>
                <div class="font-mono font-black text-slate-800 shrink-0">₹ {{ number_format($o['total_amount'] ?? 0, 2) }}</div>
              </div>
            @empty
              <div class="text-xs text-slate-400 py-2 text-center">No POS / Dining food orders recorded.</div>
            @endforelse
          </div>
        </div>

        <!-- Settlements & Room Transfer History -->
        @if(count($settlements) > 0 || ($folio['advance_amount'] ?? 0) > 0 || count($transfers) > 0)
          <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs space-y-3">
            <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2 border-b border-slate-100 flex items-center gap-2">
              <i class="fa-solid fa-clock-rotate-left text-slate-500"></i> Settlements &amp; Payment Receipts
            </h2>
            @if(($folio['advance_amount'] ?? 0) > 0)
              <div class="flex items-center justify-between text-xs py-1.5 border-b border-slate-100 gap-2">
                <div>
                  <span class="font-mono font-bold text-indigo-800">ADVANCE</span>
                  <span class="text-slate-400 ml-1.5">(Check-In Advance &bull; {{ $folio['checkin_date_fmt'] ?? '' }})</span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                  <span class="font-mono font-bold text-emerald-700">₹ {{ number_format(round($folio['advance_amount'] ?? 0), 0) }}</span>
                  <button type="button"
                          onclick="printPartialPaymentReceipt({ settlement_number: 'ADV-{{ $folio['reserve_id'] }}', payment_mode: 'Advance Deposit', date: '{{ $folio['checkin_date_fmt'] ?? '' }}', paid_amount: {{ round($folio['advance_amount'] ?? 0) }}, remarks: 'Check-In Advance Deposit' })"
                          class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-indigo-600 text-slate-600 hover:text-white inline-flex items-center justify-center transition-colors cursor-pointer"
                          title="Print Receipt for this Payment">
                    <i class="fa-solid fa-print text-[11px]"></i>
                  </button>
                </div>
              </div>
            @endif
            @foreach($settlements as $s)
              <div class="flex items-center justify-between text-xs py-1.5 border-b border-slate-100 last:border-0 gap-2">
                <div>
                  <span class="font-mono font-bold text-slate-800">{{ $s['settlement_number'] }}</span>
                  <span class="text-slate-400 ml-1.5">({{ $s['payment_mode'] }} &bull; {{ $s['date'] }})</span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                  <span class="font-mono font-bold text-emerald-700">₹ {{ number_format(round($s['paid_amount'] ?? 0), 0) }}</span>
                  <button type="button"
                          onclick="printPartialPaymentReceipt(@js($s))"
                          class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-indigo-600 text-slate-600 hover:text-white inline-flex items-center justify-center transition-colors cursor-pointer"
                          title="Print Receipt for this Payment">
                    <i class="fa-solid fa-print text-[11px]"></i>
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
              <div class="text-xs py-1 text-slate-600">
                <i class="fa-solid fa-right-left text-indigo-500 mr-1.5"></i>
                Swapped <b>{{ $fromRm }}</b> &rarr; <b>{{ $toRm }}</b> ({{ $tDate }})
              </div>
            @endforeach
          </div>
        @endif

      </div>

      <!-- RIGHT COLUMN (5 Cols): Costing & GST Breakdown + Settlement Form -->
      <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-18">

        <!-- Costing & GST Breakdown -->
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs space-y-2 text-xs">
          <div class="flex items-center justify-between pb-2.5 mb-2 border-b border-slate-100">
            <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider m-0 flex items-center gap-1.5">
              <i class="fa-solid fa-file-invoice-dollar text-indigo-600"></i> Costing &amp; GST Breakdown
            </h2>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-600">GST: {{ $gstPct }}% ({{ ucfirst($folio['gst_type'] ?? 'exclusive') }})</span>
          </div>

          <div class="flex justify-between text-slate-600">
            <span>Gross Room Tariff ({{ $folio['total_nights'] }} Night{{ $folio['total_nights'] > 1 ? 's' : '' }})</span>
            <span class="font-mono font-bold text-slate-800">₹ {{ number_format(round($folio['room_total_amount'] ?? 0), 0) }}</span>
          </div>
          @if(!empty($folio['tariff_segments']) && count($folio['tariff_segments']) > 1)
            @foreach($folio['tariff_segments'] as $seg)
              <div class="flex justify-between text-[10.5px] text-slate-500 pl-3">
                <span>• {{ $seg['date_fmt'] }} ({{ $seg['nights'] }} Night{{ $seg['nights'] > 1 ? 's' : '' }} @ ₹{{ number_format($seg['rate'], 0) }})</span>
                <span class="font-mono font-semibold text-slate-700">₹ {{ number_format(round($seg['amount']), 0) }}</span>
              </div>
            @endforeach
          @endif
          @if(($folio['plan_price'] ?? 0) > 0)
            <div class="flex justify-between text-slate-600">
              <span>Meal Plan ({{ $folio['plan_name'] }})</span>
              <span class="font-mono font-bold text-slate-800">₹ {{ number_format(round($folio['plan_price']), 0) }}</span>
            </div>
          @endif
          @if(($folio['discount_amount'] ?? 0) > 0)
            <div class="flex justify-between text-emerald-700">
              <span>Room Discount ({{ ($folio['discount_percentage'] ?? 0) > 0 ? ($folio['discount_percentage'] . '%') : ('₹' . number_format(round($folio['discount_amount']), 0)) }})</span>
              <span class="font-mono font-bold">- ₹ {{ number_format(round($folio['discount_amount']), 0) }}</span>
            </div>
          @endif
          <div class="flex justify-between text-slate-600">
            <span>Room GST ({{ $gstPct }}%)</span>
            <span class="font-mono font-bold text-slate-800">₹ {{ number_format(round($gstAmt), 0) }}</span>
          </div>
          @if($gstAmt > 0)
            @php
              $halfGstAmt = round((float)$gstAmt / 2, 2);
              $halfGstFmt = fmod($halfGstAmt, 1.0) == 0.0 ? number_format($halfGstAmt, 0) : number_format($halfGstAmt, 2);
            @endphp
            <div class="flex justify-between text-[10px] text-slate-400 pl-3">
              <span>CGST ({{ number_format($gstPct / 2, 2) }}%) + SGST ({{ number_format($gstPct / 2, 2) }}%)</span>
              <span class="font-mono">₹ {{ $halfGstFmt }} + ₹ {{ $halfGstFmt }}</span>
            </div>
          @endif
          <div class="flex justify-between pt-1.5 border-t border-dashed border-slate-200 font-bold text-slate-800">
            <span>Net Room Payable</span>
            <span class="font-mono">₹ {{ number_format(round($folio['room_payable_amount'] ?? 0), 0) }}</span>
          </div>

          <div class="flex justify-between text-slate-600 pt-1">
            <span>Room &amp; Extra Services</span>
            <span class="font-mono font-bold text-slate-800">₹ {{ number_format(round($folio['total_extra_services_amount'] ?? 0), 0) }}</span>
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
          <div class="flex justify-between text-slate-600">
            <span>POS &amp; Dining Food Orders</span>
            <span class="font-mono font-bold text-slate-800">₹ {{ number_format(round($folio['total_food_amount'] ?? 0), 0) }}</span>
          </div>
          @if($fvFoodGst > 0)
            <div class="flex justify-between text-[10px] text-slate-400 pl-3">
              <span>Incl. Food GST (CGST + SGST)</span>
              <span class="font-mono">₹ {{ number_format($fvFoodCgst, 0) }} + ₹ {{ number_format($fvFoodSgst, 0) }}</span>
            </div>
          @endif
          @if(($folio['total_food_discount'] ?? 0) > 0)
            <div class="flex justify-between text-emerald-700 text-[11px]">
              <span>Overall Food Discount</span>
              <span class="font-mono font-bold">- ₹ {{ number_format(round($folio['total_food_discount']), 0) }}</span>
            </div>
          @endif

          <div class="flex justify-between pt-2 border-t border-slate-200 text-sm font-black text-slate-900">
            <span>Total Folio Payable</span>
            <span class="font-mono">₹ {{ number_format(round($folio['effective_payable'] ?? 0), 0) }}</span>
          </div>
          @if(($folio['advance_amount'] ?? 0) > 0)
            <div class="flex justify-between text-emerald-700 font-semibold">
              <span>Less: Advance Deposit</span>
              <span class="font-mono">- ₹ {{ number_format(round($folio['advance_amount']), 0) }}</span>
            </div>
          @endif
          @if(($folio['settlement_paid'] ?? 0) > 0)
            <div class="flex justify-between text-emerald-700 font-semibold">
              <span>Less: Previous Settlements</span>
              <span class="font-mono">- ₹ {{ number_format($folio['settlement_paid'], 2) }}</span>
            </div>
          @endif
          @php $existingFolioUniDisc = (float)($folio['universal_discount_amount'] ?? 0); @endphp
          <div id="fv-row-universal-discount" class="flex justify-between text-amber-800 font-bold {{ $existingFolioUniDisc > 0 ? '' : 'hidden' }}">
            <span><i class="fa-solid fa-tags text-amber-600 mr-1"></i> Universal Discount (<span id="fv-univ-disc-rate-label">{{ ($folio['universal_discount_type'] ?? '') === 'amount' ? '₹' . number_format($existingFolioUniDisc, 0) : ((float)($folio['universal_discount_value'] ?? 0) . '%') }}</span>)</span>
            <span id="fv-univ-disc-val-display" class="font-mono">- ₹ {{ number_format($existingFolioUniDisc, 2) }}</span>
          </div>

          <div class="mt-2 p-3 rounded-xl border {{ $netBalance > 0.01 ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800' }} flex items-center justify-between">
            <div>
              <div class="text-[10px] font-black uppercase">{{ $netBalance > 0.01 ? 'Net Balance Due' : 'All Payments Settled' }}</div>
              @if($netBalance > 0.01)
                <div class="text-[10px] font-mono text-rose-600 mt-0.5">
                  Room: ₹{{ number_format($roomDue, 2) }} &bull; Food: ₹{{ number_format($foodDue, 2) }} &bull; Svc: ₹{{ number_format($extraDue, 2) }}
                </div>
              @endif
            </div>
            <div id="fv-net-balance-due" class="font-mono text-base font-black">₹ {{ number_format($netBalance, 2) }}</div>
          </div>
        </div>

        <!-- Settlement & Checkout Action Card -->
        @if($isCheckedOut && $isSettled)
          <div class="bg-slate-800 text-white rounded-2xl p-4 shadow-xs text-center space-y-2">
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-extrabold">
              <i class="fa-solid fa-circle-check"></i> Guest Checked Out
            </div>
            <p class="text-xs text-slate-300 m-0">This reservation has been checked out and locked.</p>
          </div>
        @elseif(!$isSettled)
          <div id="fv-settlement-card" class="bg-white border-2 border-emerald-200 rounded-2xl p-4 shadow-xs space-y-3">
            <div class="flex items-center justify-between">
              <h3 class="text-xs font-black text-emerald-800 uppercase tracking-wider m-0 flex items-center gap-1.5">
                <i class="fa-solid fa-money-bill-wave text-emerald-600"></i> Record Settlement
              </h3>
              <div class="flex items-center gap-1">
                <button type="button" onclick="fillSettleAmt({{ $netBalance }})" class="px-2 py-0.5 rounded bg-emerald-100 hover:bg-emerald-200 text-emerald-800 text-[10px] font-bold cursor-pointer">Full</button>
                @if($roomDue > 0.01 && $foodDue > 0.01)
                  <button type="button" onclick="fillSettleAmt({{ $roomDue }})" class="px-2 py-0.5 rounded bg-indigo-100 hover:bg-indigo-200 text-indigo-800 text-[10px] font-bold cursor-pointer">Room</button>
                  <button type="button" onclick="fillSettleAmt({{ $foodDue }})" class="px-2 py-0.5 rounded bg-amber-100 hover:bg-amber-200 text-amber-800 text-[10px] font-bold cursor-pointer">Food</button>
                @endif
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
              <div>
                <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Amount (₹)</label>
                <input type="number" step="1" min="0" id="fv-settle-amount" value="{{ round($netBalance, 0) }}" class="w-full h-9 px-3 rounded-xl border border-emerald-300 bg-emerald-50/40 font-mono font-black text-sm text-slate-900 focus:outline-none focus:border-emerald-600">
              </div>
              <div>
                <label class="block text-[10px] font-extrabold text-amber-800 uppercase mb-1 flex items-center gap-1">
                  <i class="fa-solid fa-tags text-amber-600"></i> Universal Discount
                </label>
                <div class="flex items-center gap-1.5">
                  <select id="fv-univ-disc-type" onchange="onFvUniversalDiscountChange()" class="h-9 px-2 rounded-xl border border-amber-300 bg-amber-50/70 text-xs font-bold text-amber-900 focus:outline-none focus:border-amber-500">
                    <option value="percentage">% Off</option>
                    <option value="amount">₹ Off</option>
                  </select>
                  <input type="number" id="fv-univ-disc-val" value="0" min="0" step="any" oninput="onFvUniversalDiscountChange()" placeholder="0" class="h-9 flex-1 min-w-0 px-2.5 rounded-xl border border-amber-300 bg-amber-50/40 text-xs font-bold text-slate-900 focus:outline-none focus:border-amber-500">
                </div>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
              <div>
                <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Payment Mode</label>
                <select id="fv-settle-mode" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-800 focus:outline-none focus:border-emerald-600">
                  @foreach($paymentModes as $pm)
                    <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                  @endforeach
                </select>
              </div>
              <div>
                <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Settlement Date</label>
                <input type="date" id="fv-settle-date" value="{{ date('Y-m-d') }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-800 focus:outline-none focus:border-emerald-600">
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
              <div>
                <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Txn / Ref #</label>
                <input type="text" id="fv-settle-txn" placeholder="UPI / Card / Ref #" class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-medium text-slate-800">
              </div>
              <div>
                <label class="block text-[10px] font-extrabold text-slate-500 uppercase mb-1">Remarks</label>
                <input type="text" id="fv-settle-remarks" placeholder="Note..." class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-medium text-slate-800">
              </div>
            </div>

            @if(!$isCheckedOut)
              <label class="flex items-center gap-2 p-2.5 rounded-xl bg-rose-50/80 border border-rose-200 cursor-pointer text-xs font-bold text-rose-800">
                <input type="checkbox" id="fv-auto-checkout" class="accent-rose-600 w-4 h-4 cursor-pointer">
                <span>Check-out guest immediately after settlement</span>
              </label>
            @endif

            <button type="button" id="fv-btn-settle" onclick="submitPageSettlement({{ $folio['id'] }}, {{ $netBalance }})" class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-extrabold text-xs sm:text-sm shadow-sm transition-all cursor-pointer flex items-center justify-center gap-2">
              <i class="fa-solid fa-check-double"></i>
              <span>Submit Settlement</span>
            </button>
          </div>
        @else
          <div class="bg-white border-2 border-rose-200 rounded-2xl p-4 shadow-xs space-y-3">
            <div class="flex items-center gap-2 text-emerald-700 text-xs font-extrabold">
              <i class="fa-solid fa-circle-check text-base"></i>
              <span>Payments Settled! Ready for Check-Out.</span>
            </div>
            <button type="button" id="fv-btn-checkout" onclick="submitPageCheckout({{ $folio['id'] }})" class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-rose-600 to-rose-700 hover:from-rose-700 hover:to-rose-800 text-white font-extrabold text-xs sm:text-sm shadow-sm transition-all cursor-pointer flex items-center justify-center gap-2">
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

  function confirmToggleFvAttachFood() {
    if (!viewFolioData || typeof window.openAttachFoodBillModal !== 'function') return;
    window.openAttachFoodBillModal(viewFolioData, () => {
      const btn = document.getElementById('fv-attach-food-btn');
      const lbl = document.getElementById('fv-attach-food-label');
      const on = Boolean(viewFolioData.food_bill_attach_flag);
      if (btn) {
        btn.className = on
          ? 'inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 border border-emerald-700 text-white text-xs font-bold transition-colors cursor-pointer'
          : 'inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-900 text-xs font-bold transition-colors cursor-pointer';
      }
      if (lbl) lbl.textContent = on ? 'Food Attached to Room Tariff (Edit / Detach)' : 'Food Bill Attach to Room Tariff';
    });
  }

  function printViewPageBill(mode = 'combined') {
    if (!viewFolioData || typeof window.buildSagarSonnetBillDocument !== 'function') return;
    const attachFlag = Boolean(viewFolioData.food_bill_attach_flag || window.attachFoodToRoomTariffFlag);
    const built = window.buildSagarSonnetBillDocument(viewFolioData, mode, {
      attachFoodToRoomTariff: attachFlag,
      food_bill_atatch_service_charge: viewFolioData.food_bill_atatch_service_charge || 0,
    });
    let iframe = document.getElementById('folio-print-frame');
    if (iframe) iframe.remove();
    iframe = document.createElement('iframe');
    iframe.id = 'folio-print-frame';
    iframe.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:1px;height:1px;border:none;opacity:0;';
    document.body.appendChild(iframe);
    const isSettledDoc = ['settlement done', 'settled', 'checked out'].includes((viewFolioData.status || '').toLowerCase().trim());
    const splitInvLabel = (viewFolioData.split_invoices && viewFolioData.split_invoices[mode]) ? viewFolioData.split_invoices[mode] : (viewFolioData.invoice_number || viewFolioData.latest_settlement_id || viewFolioData.id);
    const docLabel = isSettledDoc ? 'Tax Invoice - ' + splitInvLabel : 'Proforma Invoice (PI)';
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

  const fvBaseBalance = {{ round((float)$netBalance, 2) }};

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
        row.classList.remove('hidden');
        if (lbl) lbl.textContent = u.label;
        if (disp) disp.textContent = '- ₹ ' + u.amount.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      } else {
        row.classList.add('hidden');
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
