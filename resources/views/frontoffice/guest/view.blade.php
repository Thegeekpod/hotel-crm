@extends('frontoffice.layouts.app')

@section('title', 'Guest Dossier - ' . ($guest['guest_name'] ?? 'Guest'))

@section('content')
@php
  $isLocked = !empty($guest['is_locked']);
  $balance = (float)($guest['balance'] ?? 0);
  $allRooms = $guest['all_rooms'] ?? [];
  $docs = $guest['documents'] ?? [];
  $company = $guest['company'] ?? null;
@endphp

<style>
  @media print {
    header, nav, .pms-topbar, .pms-subheader, .no-print {
      display: none !important;
    }
    body, main, .pms-main-viewport, .pms-page-container {
      background: #fff !important;
      padding: 0 !important;
      margin: 0 !important;
    }
  }
</style>

<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    @if(session('error'))
      <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-xs font-semibold">
        {{ session('error') }}
      </div>
    @endif

    <!-- Header -->
    <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
      <div class="flex items-center gap-3 flex-1 min-w-0">
        <a href="{{ route('frontoffice.guest') }}" class="no-print w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors shrink-0" title="Back to Guest CRM">
          <i class="fa-solid fa-arrow-left text-xs"></i>
        </a>
        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-base sm:text-lg font-bold text-slate-900 m-0">{{ $guest['guest_name'] ?? 'Guest' }}</h1>
            <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-mono font-semibold shrink-0">{{ $guest['reserve_id'] ?? '-' }}</span>
            @if(!empty($guest['folio_number']) && $guest['folio_number'] !== '-')
              <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-mono shrink-0">{{ $guest['folio_number'] }}</span>
            @endif
            <span class="px-2 py-0.5 rounded bg-slate-800 text-white text-[11px] font-semibold uppercase shrink-0">{{ $guest['status'] ?? 'Confirmed' }}</span>
          </div>
          <p class="text-xs text-slate-500 mt-0.5 m-0">
            {{ $guest['registration_type'] ?? 'Regular' }} &bull; {{ $guest['reservation_mode'] ?? 'Front Desk' }} &bull; Registered: {{ $guest['created_at_fmt'] ?? '-' }}
          </p>
        </div>
      </div>

      <div class="no-print flex items-center gap-1.5 flex-wrap shrink-0">
        @if(!$isLocked)
          <a href="{{ route('frontoffice.guest.edit', $guest['id']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition-colors">
            <i class="fa-solid fa-pen-to-square"></i>
            <span>Edit Guest</span>
          </a>
        @endif
        <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition-colors cursor-pointer">
          <i class="fa-solid fa-print text-slate-400"></i>
          <span>Print</span>
        </button>
        <a href="{{ route('frontoffice.guest') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition-colors">
          <span>Back</span>
        </a>
      </div>
    </div>

    <!-- Main 2-Column Content -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

      <!-- Left Column (7 Cols) -->
      <div class="lg:col-span-7 space-y-4">

        <!-- 1. Primary Guest & Identity Details -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5">
          <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-3 border-b border-slate-100">
            Guest &amp; Identity Details
          </h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 text-xs">
            <div>
              <div class="text-[11px] text-slate-400">Full Name</div>
              <div class="font-semibold text-slate-800 mt-0.5">{{ $guest['guest_name'] ?? '-' }}</div>
            </div>
            <div>
              <div class="text-[11px] text-slate-400">Mobile / Phone</div>
              <div class="font-mono font-semibold text-slate-800 mt-0.5">{{ $guest['mobile'] ?? 'N/A' }}</div>
            </div>
            <div>
              <div class="text-[11px] text-slate-400">Email</div>
              <div class="font-medium text-slate-700 mt-0.5 break-all">{{ $guest['email'] ?? 'N/A' }}</div>
            </div>
            <div>
              <div class="text-[11px] text-slate-400">City</div>
              <div class="font-medium text-slate-700 mt-0.5">{{ $guest['city'] ?? 'N/A' }}</div>
            </div>
            <div class="sm:col-span-2">
              <div class="text-[11px] text-slate-400">Address</div>
              <div class="font-medium text-slate-700 mt-0.5">{{ $guest['guest_address'] ?? 'N/A' }}</div>
            </div>
            <div>
              <div class="text-[11px] text-slate-400">Nationality</div>
              <div class="font-medium text-slate-700 mt-0.5">{{ $guest['nationality'] ?? 'Indian' }}</div>
            </div>
            <div>
              <div class="text-[11px] text-slate-400">ID Card Type</div>
              <div class="font-medium text-slate-700 mt-0.5">{{ $guest['id_card_type'] ?? 'ID Proof' }}</div>
            </div>
            <div>
              <div class="text-[11px] text-slate-400">ID Card Number</div>
              <div class="font-mono font-semibold text-slate-800 mt-0.5">{{ $guest['id_card_number'] ?? 'N/A' }}</div>
            </div>
            <div>
              <div class="text-[11px] text-slate-400">Privilege Card</div>
              <div class="font-mono font-semibold text-slate-800 mt-0.5">
                @if(!empty($guest['has_privilege_card']))
                  Yes ({{ $guest['privilege_card_no'] ?: 'Active' }})
                @else
                  No
                @endif
              </div>
            </div>
          </div>
        </div>

        <!-- 2. Stay, Plan & Assigned Rooms -->
        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5">
          <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-3 border-b border-slate-100">
            Stay &amp; Room Assignment
          </h2>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs mb-4">
            <div>
              <div class="text-[11px] text-slate-400">Check-In</div>
              <div class="font-mono font-semibold text-slate-800 mt-0.5">{{ $guest['reserve_date'] ?? '-' }}</div>
              <div class="text-[11px] text-slate-500">{{ $guest['reserve_time'] ?? '' }}</div>
            </div>
            <div>
              <div class="text-[11px] text-slate-400">Check-Out</div>
              <div class="font-mono font-semibold text-slate-800 mt-0.5">{{ $guest['checkout_date'] ?? '-' }}</div>
              <div class="text-[11px] text-slate-500">{{ $guest['checkout_time'] ?? '' }}</div>
            </div>
            <div>
              <div class="text-[11px] text-slate-400">Total Nights</div>
              <div class="font-mono font-semibold text-slate-800 mt-0.5">{{ $guest['total_nights'] ?? 1 }} Night(s)</div>
            </div>
            <div>
              <div class="text-[11px] text-slate-400">Meal Plan</div>
              <div class="font-semibold text-slate-800 mt-0.5">{{ $guest['plan_name'] ?? 'EP' }}</div>
              @if(($guest['plan_price'] ?? 0) > 0)
                <div class="text-[11px] text-slate-500 font-mono">₹ {{ number_format($guest['plan_price'], 2) }}</div>
              @endif
            </div>
          </div>

          @if(count($allRooms) > 0)
            <div class="overflow-x-auto border border-slate-200 rounded-lg">
              <table class="w-full text-left border-collapse text-xs">
                <thead>
                  <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase text-slate-500">
                    <th class="py-2 px-3">#</th>
                    <th class="py-2 px-3">Room</th>
                    <th class="py-2 px-3">Category &amp; Bedding</th>
                    <th class="py-2 px-3">Occupant</th>
                    <th class="py-2 px-3">Status</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  @foreach($allRooms as $rm)
                    <tr>
                      <td class="py-2 px-3 font-mono text-slate-400">{{ $loop->iteration }}</td>
                      <td class="py-2 px-3 font-mono font-bold text-slate-900">{{ $rm['room_number'] }} (F{{ $rm['floor'] }})</td>
                      <td class="py-2 px-3">{{ $rm['category'] }} &bull; {{ $rm['bedding'] }}</td>
                      <td class="py-2 px-3">
                        <div class="font-semibold text-slate-800">{{ $rm['occupant_name'] }}</div>
                        <div class="text-[11px] text-slate-500 font-mono">{{ $rm['occupant_phone'] }}</div>
                      </td>
                      <td class="py-2 px-3">
                        <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[11px] font-semibold">{{ $rm['status'] }}</span>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif

          @if(!empty($guest['remarks']))
            <div class="mt-3 p-3 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-600">
              <span class="font-bold text-slate-700">Remarks:</span> {{ $guest['remarks'] }}
            </div>
          @endif
        </div>

        <!-- 3. Company Details (if any) -->
        @if($company)
          <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5">
            <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-3 border-b border-slate-100">
              Corporate / Company Details
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
              <div>
                <div class="text-[11px] text-slate-400">Company Name</div>
                <div class="font-semibold text-slate-800 mt-0.5">{{ $company['name'] ?? '-' }}</div>
              </div>
              <div>
                <div class="text-[11px] text-slate-400">GSTIN</div>
                <div class="font-mono font-semibold text-slate-800 mt-0.5">{{ $company['gstin'] ?? 'N/A' }}</div>
              </div>
              <div>
                <div class="text-[11px] text-slate-400">Corporate Discount</div>
                <div class="font-mono font-semibold text-slate-800 mt-0.5">
                  {{ !empty($company['discount_value']) ? ($company['discount_value'] . ($company['discount_type'] === 'percentage' ? '%' : ' ₹')) : 'None' }}
                </div>
              </div>
            </div>
          </div>
        @endif

        <!-- 4. Uploaded Documents -->
        @if(!empty($docs) && count($docs) > 0)
          <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5">
            <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider m-0 pb-2.5 mb-3 border-b border-slate-100">
              Uploaded ID &amp; Documents ({{ count($docs) }})
            </h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
              @foreach($docs as $idx => $doc)
                @php
                  $docPath = is_array($doc) ? ($doc['path'] ?? ($doc['url'] ?? '')) : $doc;
                  $docLabel = is_array($doc) ? ($doc['label'] ?? ('Document #' . ($idx + 1))) : ('Document #' . ($idx + 1));
                  $docUrl = str_starts_with($docPath, 'http') ? $docPath : asset('storage/' . ltrim($docPath, '/'));
                @endphp
                <a href="{{ $docUrl }}" target="_blank" class="block p-2.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700 truncate transition-colors">
                  <i class="fa-solid fa-file-image text-slate-400 mr-1.5"></i>{{ $docLabel }}
                </a>
              @endforeach
            </div>
          </div>
        @endif

      </div>

      <!-- Right Column (5 Cols): Financials & Actions -->
      <div class="lg:col-span-5 space-y-4">

        <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-5 text-xs space-y-2.5">
          <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider m-0 pb-2.5 border-b border-slate-100">
            Financial &amp; Payment Summary
          </h2>
          <div class="flex justify-between text-slate-600">
            <span>Room Rate / Night</span>
            <span class="font-mono font-semibold text-slate-800">₹ {{ number_format($guest['room_rate'] ?? 0, 2) }}</span>
          </div>
          <div class="flex justify-between text-slate-600">
            <span>Total Stay Amount</span>
            <span class="font-mono font-semibold text-slate-800">₹ {{ number_format($guest['total_amount'] ?? 0, 2) }}</span>
          </div>
          @if(($guest['discount_amount'] ?? 0) > 0)
            <div class="flex justify-between text-slate-600">
              <span>Discount ({{ $guest['discount_percentage'] ?? 0 }}%)</span>
              <span class="font-mono font-semibold text-slate-800">- ₹ {{ number_format($guest['discount_amount'], 2) }}</span>
            </div>
          @endif
          <div class="flex justify-between text-slate-600">
            <span>GST ({{ $guest['gst_percentage'] ?? 0 }}% {{ $guest['gst_type'] ?? 'exclusive' }})</span>
            <span class="font-mono font-semibold text-slate-800">₹ {{ number_format($guest['gst_amount'] ?? 0, 2) }}</span>
          </div>
          <div class="flex justify-between pt-2 border-t border-slate-200 font-bold text-slate-900 text-sm">
            <span>Net Payable</span>
            <span class="font-mono">₹ {{ number_format($guest['payable_amount'] ?? 0, 2) }}</span>
          </div>
          <div class="flex justify-between text-slate-600">
            <span>Advance Paid</span>
            <span class="font-mono font-semibold text-slate-800">₹ {{ number_format($guest['advance_amount'] ?? 0, 2) }}</span>
          </div>
          <div class="flex justify-between text-slate-600">
            <span>Settlement Paid</span>
            <span class="font-mono font-semibold text-slate-800">₹ {{ number_format($guest['settlement_paid'] ?? 0, 2) }}</span>
          </div>
          <div class="flex justify-between pt-2 border-t border-slate-200 font-bold text-sm {{ $balance > 0.01 ? 'text-slate-900' : 'text-slate-600' }}">
            <span>Balance Due</span>
            <span class="font-mono">₹ {{ number_format($balance, 2) }}</span>
          </div>
          <div class="pt-2 border-t border-slate-100 text-[11px] text-slate-500">
            <div>Payment Mode: <strong class="text-slate-700">{{ $guest['payment_mode'] ?? 'Cash / Direct' }}</strong></div>
            @if(!empty($guest['payment_remarks']) && $guest['payment_remarks'] !== 'None')
              <div class="mt-0.5">Note: {{ $guest['payment_remarks'] }}</div>
            @endif
          </div>
        </div>

        @if(!$isLocked)
          <div class="no-print bg-white border border-slate-200 rounded-xl p-4 sm:p-5 space-y-3 text-xs">
            <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider m-0 pb-2 border-b border-slate-100">
              Quick Settlement &amp; Check-Out
            </h2>

            @if($balance > 0.01)
              <div class="space-y-2.5">
                <div>
                  <label class="block text-[11px] font-semibold text-slate-600 mb-1">Settlement Amount (₹)</label>
                  <input type="number" step="0.01" id="gv-settle-amount" value="{{ number_format($balance, 2, '.', '') }}" class="w-full px-3 py-1.5 rounded-lg border border-slate-200 font-mono font-bold text-xs text-slate-800">
                </div>
                <div>
                  <label class="block text-[11px] font-semibold text-slate-600 mb-1">Payment Mode</label>
                  <select id="gv-settle-mode" class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 bg-white">
                    @foreach($paymentModes as $pm)
                      <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                    @endforeach
                  </select>
                </div>
                <div>
                  <label class="block text-[11px] font-semibold text-slate-600 mb-1">Remarks</label>
                  <input type="text" id="gv-settle-remarks" placeholder="Optional payment note..." class="w-full px-3 py-1.5 rounded-lg border border-slate-200 text-xs">
                </div>
                <button type="button" onclick="submitGuestPageSettlement({{ $guest['id'] }})" class="w-full py-2 px-3 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer transition-colors">
                  Record Settlement Payment
                </button>
              </div>
            @endif

            @if(($guest['status'] ?? '') !== 'Checked Out')
              <button type="button" onclick="executeGuestPageCheckout({{ $guest['id'] }})" class="w-full py-2 px-3 rounded-lg bg-white hover:bg-slate-50 border border-slate-300 text-slate-800 text-xs font-semibold cursor-pointer transition-colors">
                Check Out Guest
              </button>
            @endif
          </div>
        @endif

      </div>

    </div>

  </div>
</main>
@endsection

@push('scripts')
<script>
  async function submitGuestPageSettlement(guestId) {
    const amount = parseFloat(document.getElementById('gv-settle-amount')?.value || 0);
    const modeId = document.getElementById('gv-settle-mode')?.value || '';
    const remarks = document.getElementById('gv-settle-remarks')?.value || '';

    if (isNaN(amount) || amount <= 0) {
      alert('Please enter a valid settlement amount.');
      return;
    }

    try {
      const res = await fetch(`{{ url('front-office/guest') }}/${guestId}/settle`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          amount: amount,
          payment_mode_id: modeId,
          remarks: remarks
        })
      });
      const data = await res.json();
      if (data.success) {
        window.location.reload();
      } else {
        alert(data.message || 'Failed to record settlement.');
      }
    } catch (e) {
      console.error(e);
      alert('Error processing settlement.');
    }
  }

  async function executeGuestPageCheckout(guestId) {
    if (!confirm('Are you sure you want to check out this guest?')) return;
    try {
      const res = await fetch(`{{ url('front-office/guest') }}/${guestId}/checkout`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        }
      });
      const data = await res.json();
      if (data.success) {
        window.location.reload();
      } else {
        alert(data.message || 'Failed to check out guest.');
      }
    } catch (e) {
      console.error(e);
      alert('Error checking out guest.');
    }
  }
</script>
@endpush
