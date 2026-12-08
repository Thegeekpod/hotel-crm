@extends('frontoffice.layouts.app')

@section('title', 'Arrival Dossier - ' . ($booking->reserve_id ?: 'RES-' . $booking->id))

@section('content')
@php
  $pg = $booking->guest;
  $primaryName = ($pg?->title?->name ? $pg->title->name . ' ' : '') . ($pg?->guest_name ?? 'Guest');
  $allBookings = collect([$booking])->concat($booking->additionalBookings ?? collect());
  $reserveId = $booking->reserve_id ?: ('RES-' . $booking->id);
  $isLocked = in_array($booking->status, ['Checked Out', 'Cancelled', 'Settlement Done']);
  $cIn = $booking->checkin_date ?: $booking->reserve_date;
  $cInTime = $booking->checkin_time ?: $booking->reserve_time;
  $cOut = $booking->checkout_date;
  $cOutTime = $booking->checkout_time ?: '11:00:00';
  $docs = is_array($pg?->documents) ? $pg->documents : (is_string($pg?->documents) ? json_decode($pg->documents, true) : []);
  if (!is_array($docs)) $docs = [];
  $companyName = $booking->company?->name ?: ($booking->new_company_name ?: ($booking->company_name ?: $pg?->company_name));
  $companyGst = $booking->company?->gstin ?: ($booking->new_company_gstin ?: ($booking->company_gst ?: $pg?->company_gst));
@endphp

<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    <!-- Header -->
    <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
      <div class="flex items-center gap-3 flex-1 min-w-0">
        <a href="{{ route('frontoffice.arrivals') }}" class="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors shrink-0" title="Back to Arrivals">
          <i class="fa-solid fa-arrow-left text-xs"></i>
        </a>
        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-base sm:text-lg font-bold text-slate-900 m-0">{{ $primaryName }}</h1>
            <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-mono font-semibold shrink-0">{{ $reserveId }}</span>
            <span class="px-2 py-0.5 rounded bg-slate-800 text-white text-[11px] font-semibold uppercase shrink-0">{{ $booking->status }}</span>
          </div>
          <p class="text-xs text-slate-500 mt-0.5 m-0">
            {{ $booking->registrationType?->name ?? 'Regular' }} &bull; {{ $booking->reservationMode?->name ?? 'Front Desk' }} &bull; {{ $allBookings->count() }} Guest(s)
          </p>
        </div>
      </div>

      <div class="flex items-center gap-1.5 flex-wrap shrink-0">
        @if(!$isLocked)
          <a href="{{ route('frontoffice.folio.extend-stay', ['id' => $booking->id, 'back' => 'arrivals']) }}"
             class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition-colors">
            <i class="fa-solid fa-calendar-plus text-slate-400"></i>
            <span>Extend Stay</span>
          </a>
        @endif
      </div>
    </div>

    <!-- Main 2-Column Content -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

      <!-- Left Column: Guest Profile, Rooms, Documents -->
      <div class="lg:col-span-7 space-y-4">

        <!-- Primary Guest Profile -->
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
          <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-3 border-b border-slate-100 flex items-center gap-2">
            <i class="fa-solid fa-user-tie text-indigo-600"></i> Primary Guest Details
          </h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 text-xs">
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">Full Name</div>
              <div class="font-extrabold text-slate-800 mt-0.5">{{ $primaryName }}</div>
            </div>
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">Mobile / Phone</div>
              <div class="font-mono font-bold text-slate-800 mt-0.5">{{ $pg?->mobile ?: 'N/A' }}</div>
            </div>
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">Email</div>
              <div class="font-semibold text-slate-700 mt-0.5 truncate">{{ $pg?->email ?: 'N/A' }}</div>
            </div>
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">City</div>
              <div class="font-semibold text-slate-700 mt-0.5">{{ $pg?->city ?: 'N/A' }}</div>
            </div>
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">Nationality</div>
              <div class="font-semibold text-slate-700 mt-0.5">{{ $pg?->nationality?->name ?? 'Indian' }}</div>
            </div>
            <div>
              <div class="text-[10px] font-bold text-slate-400 uppercase">ID Proof</div>
              <div class="font-semibold text-slate-700 mt-0.5">{{ $pg?->idCardType?->name ?? 'ID' }}: {{ $pg?->id_card_number ?: 'N/A' }}</div>
            </div>
            <div class="sm:col-span-2 md:col-span-3">
              <div class="text-[10px] font-bold text-slate-400 uppercase">Address</div>
              <div class="font-medium text-slate-700 mt-0.5">{{ $pg?->guest_address ?: 'N/A' }}</div>
            </div>
          </div>

          @if($pg?->has_privilege_card && $pg?->privilege_card_no)
            <div class="mt-3 p-2.5 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-between text-xs">
              <span class="font-bold text-amber-800"><i class="fa-solid fa-star text-amber-500 mr-1.5"></i>Privilege Member Card</span>
              <span class="font-mono font-black text-amber-900">{{ $pg->privilege_card_no }}</span>
            </div>
          @endif

          @if($companyName || $companyGst)
            <div class="mt-3 p-2.5 rounded-xl bg-indigo-50 border border-indigo-200 flex flex-wrap items-center justify-between gap-2 text-xs">
              <span class="font-bold text-indigo-800"><i class="fa-solid fa-building mr-1.5"></i>Company Name: {{ $companyName ?: 'Company / GST' }}</span>
              <span class="font-mono font-bold text-indigo-900">GSTIN: {{ $companyGst ?: 'N/A' }}</span>
            </div>
          @endif
        </div>

        <!-- Rooms & All Occupants -->
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
          <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-3 border-b border-slate-100 flex items-center justify-between">
            <span class="flex items-center gap-2"><i class="fa-solid fa-bed text-indigo-600"></i> Allotted Rooms &amp; Guests ({{ $allBookings->count() }})</span>
          </h2>
          <div class="space-y-2.5">
            @foreach($allBookings as $bItem)
              @php
                $bGuest = $bItem->guest;
                $bName = ($bGuest?->title?->name ? $bGuest->title->name . ' ' : '') . ($bGuest?->guest_name ?? 'Guest');
                $rm = $bItem->room;
              @endphp
              <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                  <div class="flex items-center gap-2 flex-wrap">
                    @if($rm)
                      <span class="px-2.5 py-0.5 rounded-lg bg-indigo-600 text-white font-mono font-black text-xs">R{{ $rm->room_number }}</span>
                      <span class="text-xs font-extrabold text-slate-800">{{ $rm->categoryRelation?->name ?? 'Standard' }}</span>
                      <span class="text-[11px] text-slate-500">Floor {{ $rm->floorRelation?->floor ?? '1' }} &bull; {{ $rm->beddingConfigRelation?->name ?? '' }}</span>
                    @else
                      <span class="px-2.5 py-0.5 rounded-lg bg-amber-100 text-amber-800 border border-amber-300 font-bold text-xs">Unassigned</span>
                      <span class="text-xs font-bold text-slate-700">{{ $bItem->categoryRelation?->name ?? 'Standard' }}</span>
                    @endif
                  </div>
                  <div class="text-xs font-bold text-slate-700 mt-1.5 flex items-center gap-2 flex-wrap">
                    <span><i class="fa-solid fa-user text-indigo-500 mr-1"></i>{{ $bName }}</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="font-mono text-slate-500">{{ $bGuest?->mobile ?: 'N/A' }}</span>
                    @if($loop->first)
                      <span class="px-1.5 py-0.2 rounded bg-indigo-100 text-indigo-700 text-[9px] font-black uppercase">Primary</span>
                    @endif
                  </div>
                </div>
                <div class="text-left sm:text-right shrink-0">
                  <div class="font-mono font-black text-xs text-slate-800">₹ {{ number_format((float)($bItem->room_rate > 0 ? $bItem->room_rate : ($rm?->rate ?? 0)), 2) }}<span class="text-[10px] font-normal text-slate-500">/night</span></div>
                  <div class="text-[10px] font-bold text-slate-500">{{ $bItem->status }}</div>
                </div>
              </div>
            @endforeach
          </div>
        </div>

        <!-- KYC Documents -->
        @if(count($docs) > 0)
          <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
            <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-3 border-b border-slate-100 flex items-center gap-2">
              <i class="fa-solid fa-id-card text-emerald-600"></i> Uploaded KYC Documents ({{ count($docs) }})
            </h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
              @foreach($docs as $doc)
                @php $docUrl = is_array($doc) ? ($doc['url'] ?? ($doc['path'] ?? '')) : $doc; @endphp
                @if($docUrl)
                  <a href="{{ asset($docUrl) }}" target="_blank" class="block border border-slate-200 rounded-xl overflow-hidden hover:shadow-md transition-shadow bg-slate-50">
                    <img src="{{ asset($docUrl) }}" alt="KYC Document" class="w-full h-28 object-cover">
                  </a>
                @endif
              @endforeach
            </div>
          </div>
        @endif

      </div>

      <!-- Right Column: Schedule & Billing Summary -->
      <div class="lg:col-span-5 space-y-4">

        <!-- Stay Schedule -->
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs">
          <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-3 border-b border-slate-100 flex items-center gap-2">
            <i class="fa-regular fa-calendar-check text-indigo-600"></i> Stay Schedule &amp; Plan
          </h2>
          <div class="grid grid-cols-2 gap-3 text-xs">
            <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200">
              <div class="text-[10px] font-bold text-emerald-700 uppercase">Check-In</div>
              <div class="font-mono font-black text-emerald-900 mt-0.5">{{ $cIn ? \Carbon\Carbon::parse($cIn)->format('d M Y') : 'N/A' }}</div>
              <div class="text-[11px] font-mono text-emerald-700">{{ $cInTime ? date('h:i A', strtotime($cInTime)) : '-' }}</div>
            </div>
            <div class="p-3 rounded-xl bg-rose-50/70 border border-rose-200">
              <div class="text-[10px] font-bold text-rose-700 uppercase">Check-Out</div>
              <div class="font-mono font-black text-rose-900 mt-0.5">{{ $cOut ? \Carbon\Carbon::parse($cOut)->format('d M Y') : 'N/A' }}</div>
              <div class="text-[11px] font-mono text-rose-700">{{ date('h:i A', strtotime($cOutTime)) }}</div>
            </div>
          </div>
          <div class="mt-3 flex items-center justify-between text-xs pt-2 border-t border-slate-100">
            <span class="font-semibold text-slate-500">Duration: <b class="text-slate-800">{{ $booking->total_nights ?: 1 }} Night(s)</b></span>
            <span class="font-semibold text-slate-500">Plan: <b class="text-indigo-700">{{ $booking->plan_name ?: ($booking->plan?->plan_name ?? 'Room Only (EP)') }}</b></span>
          </div>
        </div>

        <!-- Billing Summary -->
        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 sm:p-5 shadow-xs space-y-2 text-xs">
          <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-2 border-b border-slate-100 flex items-center gap-2">
            <i class="fa-solid fa-indian-rupee-sign text-emerald-600"></i> Reservation Billing Summary
          </h2>
          <div class="flex justify-between text-slate-600">
            <span>Gross Room Tariff</span>
            <span class="font-mono font-bold text-slate-800">₹ {{ number_format((float)$booking->total_amount, 2) }}</span>
          </div>
          @if((float)($booking->plan_price ?? 0) > 0)
            <div class="flex justify-between text-slate-600">
              <span>Meal Plan Charges</span>
              <span class="font-mono font-bold text-slate-800">₹ {{ number_format((float)$booking->plan_price, 2) }}</span>
            </div>
          @endif
          @if((float)$booking->discount_amount > 0)
            <div class="flex justify-between text-emerald-700">
              <span>Discount ({{ (float)$booking->discount_percentage }}%)</span>
              <span class="font-mono font-bold">- ₹ {{ number_format((float)$booking->discount_amount, 2) }}</span>
            </div>
          @endif
          <div class="flex justify-between text-slate-600">
            <span>GST ({{ (float)$booking->gst_percentage }}% &bull; {{ ucfirst($booking->gst_type ?: 'exclusive') }})</span>
            <span class="font-mono font-bold text-slate-800">₹ {{ number_format((float)$booking->gst_amount, 2) }}</span>
          </div>
          <div class="flex justify-between pt-2 border-t border-slate-200 text-sm font-black text-slate-900">
            <span>Total Payable</span>
            <span class="font-mono">₹ {{ number_format((float)$booking->payable_amount, 2) }}</span>
          </div>
          <div class="flex justify-between text-emerald-700 font-bold">
            <span>Advance Deposit Paid</span>
            <span class="font-mono">- ₹ {{ number_format((float)$booking->advance_amount, 2) }}</span>
          </div>
          <div class="mt-2 p-3 rounded-xl {{ (float)$booking->balance > 0.01 ? 'bg-rose-50 border border-rose-200 text-rose-800' : 'bg-emerald-50 border border-emerald-200 text-emerald-800' }} flex items-center justify-between font-black">
            <span class="uppercase text-[11px]">Net Balance Due</span>
            <span class="font-mono text-base">₹ {{ number_format((float)$booking->balance, 2) }}</span>
          </div>

          @php
            $allRemarks = [];
            $isMeaningful = fn ($val) => !empty($val) && !in_array(strtolower(trim((string)$val)), ['none', '-', 'n/a', 'null']);

            if ($isMeaningful($booking->remarks)) {
                $allRemarks[] = ['source' => 'Booking', 'text' => trim((string)$booking->remarks), 'meta' => null];
            }
            foreach ($booking->payments ?? [] as $pay) {
                if ($isMeaningful($pay->payment_remarks)) {
                    $pAmt = (float)($pay->amount ?? 0);
                    $pDate = $pay->payment_date ? \Carbon\Carbon::parse($pay->payment_date)->format('d M') : ($pay->created_at ? $pay->created_at->format('d M') : '');
                    $meta = ($pAmt > 0 ? '₹' . number_format($pAmt, 0) : '') . ($pDate ? ($pAmt > 0 ? ' • ' : '') . $pDate : '');
                    $allRemarks[] = [
                        'source' => $pay->payment_type ?: 'Payment',
                        'text' => trim((string)$pay->payment_remarks),
                        'meta' => $meta ?: null,
                    ];
                }
            }
            foreach ($booking->settlements ?? [] as $stl) {
                if ($isMeaningful($stl->remarks)) {
                    $allRemarks[] = ['source' => 'Settlement', 'text' => trim((string)$stl->remarks), 'meta' => null];
                }
            }
            foreach ($booking->additionalBookings ?? [] as $ab) {
                if ($isMeaningful($ab->remarks)) {
                    $allRemarks[] = ['source' => 'Additional Room', 'text' => trim((string)$ab->remarks), 'meta' => null];
                }
            }
          @endphp
          @if(count($allRemarks) > 0)
            @php
              $isBookingCancelled = in_array(strtolower($booking->status ?? ''), ['cancelled', 'cancel']);
            @endphp
            <div class="mt-3 p-3 rounded-xl {{ $isBookingCancelled ? 'bg-rose-50/70 border border-rose-200' : 'bg-slate-50 border border-slate-200' }} space-y-2">
              <div class="text-[10.5px] font-extrabold uppercase tracking-wider {{ $isBookingCancelled ? 'text-rose-700' : 'text-slate-500' }} flex items-center gap-1.5">
                <i class="fa-regular fa-note-sticky {{ $isBookingCancelled ? 'text-rose-600' : 'text-indigo-500' }}"></i> Remarks ({{ count($allRemarks) }})
              </div>
              <div class="space-y-1.5">
                @foreach($allRemarks as $rmk)
                  @php
                    $isCancelRmk = ($rmk['source'] === 'Booking' && $isBookingCancelled) || str_contains(strtolower($rmk['text']), 'cancel remark:');
                  @endphp
                  <div class="flex items-start gap-2 text-[11px] rounded-lg px-2.5 py-1.5 {{ $isCancelRmk ? 'bg-rose-50 border border-rose-300' : 'bg-white border border-slate-200/80' }}">
                    <span class="px-1.5 py-0.5 rounded text-[9.5px] font-extrabold uppercase shrink-0 border {{ $isCancelRmk ? 'bg-rose-100 text-rose-700 border-rose-300' : 'bg-indigo-50 text-indigo-700 border-indigo-200/70' }}">{{ $rmk['source'] }}</span>
                    <div class="{{ $isCancelRmk ? 'text-rose-800 font-semibold' : 'text-slate-700' }} flex-1 min-w-0 break-words">
                      <span>{{ $rmk['text'] }}</span>
                      @if(!empty($rmk['meta']))
                        <span class="text-[10px] {{ $isCancelRmk ? 'text-rose-500' : 'text-slate-400' }} font-mono ml-1">({{ $rmk['meta'] }})</span>
                      @endif
                    </div>
                  </div>
                @endforeach
              </div>
            </div>
          @endif
        </div>

      </div>
    </div>

  </div>
</main>
@endsection

@push('scripts')
<script>
  async function updateArrivalStatusPage(bookingId, newStatus) {
    try {
      const res = await fetch(`{{ url('front-office/arrivals') }}/${bookingId}/status`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ status: newStatus })
      });
      const data = await res.json();
      if (data.success) {
        window.location.reload();
      } else {
        alert(data.message || 'Could not update status.');
      }
    } catch (e) {
      alert('Network error updating status.');
    }
  }
</script>
@endpush
