@extends('frontoffice.layouts.app')

@section('title', 'All Generated Bills & Invoices - Hotel Sagar Sonnet PMS')

@section('content')
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    <!-- Header Card -->
    <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="flex items-center gap-3 min-w-0">
        <a href="{{ route('frontoffice.folio') }}" class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors shrink-0" title="Back to Settlements">
          <i class="fa-solid fa-arrow-left text-xs"></i>
        </a>
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-base sm:text-lg font-extrabold text-slate-900 m-0 flex items-center gap-2">
              <i class="fa-solid fa-file-invoice text-indigo-600"></i> All Generated Bills &amp; Invoices
            </h1>
            <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-bold">
              {{ $bills->total() }} Invoice{{ $bills->total() === 1 ? '' : 's' }}
            </span>
          </div>
          <p class="text-xs text-slate-500 mt-0.5 m-0">
            Directory of all pre-settlement &amp; settled Tax Invoices (Room, Food, Extra Services, Combined &amp; Merged).
          </p>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <a href="{{ route('frontoffice.folio') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold no-underline transition-all">
          <i class="fa-solid fa-receipt"></i>
          <span>Back to Folio Ledger</span>
        </a>
      </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="bg-white border border-slate-200 rounded-2xl p-3.5 shadow-2xs">
        <div class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total Bills / Invoices</div>
        <div class="text-xl font-black text-slate-900 mt-1">{{ $stats['total_bills'] ?? 0 }}</div>
        <div class="text-[11px] text-slate-500 mt-0.5">Room: {{ $stats['room_count'] ?? 0 }} &bull; Combined: {{ $stats['combined_count'] ?? 0 }}</div>
      </div>

      <div class="bg-white border border-indigo-200 rounded-2xl p-3.5 shadow-2xs">
        <div class="text-[10px] font-black uppercase tracking-wider text-indigo-600">Total Billed Value</div>
        <div class="text-xl font-black font-mono text-indigo-700 mt-1">₹ {{ number_format(round($stats['total_amount'] ?? 0), 0) }}</div>
        <div class="text-[11px] text-slate-500 mt-0.5">Across filtered invoices</div>
      </div>

      <div class="bg-white border border-amber-200 rounded-2xl p-3.5 shadow-2xs">
        <div class="text-[10px] font-black uppercase tracking-wider text-amber-600">Separate Food Bills</div>
        <div class="text-xl font-black text-amber-700 mt-1">{{ $stats['food_count'] ?? 0 }}</div>
        <div class="text-[11px] text-slate-500 mt-0.5">Split / Extra-Merge food invoices</div>
      </div>

      <div class="bg-white border border-emerald-200 rounded-2xl p-3.5 shadow-2xs">
        <div class="text-[10px] font-black uppercase tracking-wider text-emerald-600">Separate Extra Service Bills</div>
        <div class="text-xl font-black text-emerald-700 mt-1">{{ $stats['extra_count'] ?? 0 }}</div>
        <div class="text-[11px] text-slate-500 mt-0.5">Split / Food-Merge extra invoices</div>
      </div>
    </div>

    <!-- Filter & Search Bar -->
    <form method="GET" action="{{ route('frontoffice.bills') }}" class="bg-white border border-slate-200 rounded-2xl p-3.5 shadow-2xs flex flex-wrap items-end gap-3">
      <div class="flex-1 min-w-[220px]">
        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Search Invoice / Guest / Booking / Room</label>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Invoice #, Guest Name, Mobile, Room #, Reserve #..." class="w-full h-9 px-3 text-xs font-semibold rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 outline-none">
      </div>

      <div class="min-w-[140px]">
        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Category</label>
        <select name="bill_mode" class="w-full h-9 px-2.5 text-xs font-bold rounded-xl border border-slate-200 bg-white outline-none cursor-pointer">
          <option value="all" {{ request('bill_mode', 'all') === 'all' ? 'selected' : '' }}>All Categories</option>
          <option value="room" {{ request('bill_mode') === 'room' ? 'selected' : '' }}>Room / Merged</option>
          <option value="combined" {{ request('bill_mode') === 'combined' ? 'selected' : '' }}>Combined</option>
          <option value="food" {{ request('bill_mode') === 'food' ? 'selected' : '' }}>Food</option>
          <option value="extra" {{ request('bill_mode') === 'extra' ? 'selected' : '' }}>Extra Services</option>
        </select>
      </div>

      <div class="min-w-[160px]">
        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Billing Option</label>
        <select name="billing_option" class="w-full h-9 px-2.5 text-xs font-bold rounded-xl border border-slate-200 bg-white outline-none cursor-pointer">
          <option value="all" {{ request('billing_option', 'all') === 'all' ? 'selected' : '' }}>All Options</option>
          @foreach(\App\Models\FolioInvoice::BILLING_OPTIONS as $optKey => $optMeta)
            <option value="{{ $optKey }}" {{ request('billing_option') === $optKey ? 'selected' : '' }}>{{ $optMeta['label'] }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">From Date</label>
        <input type="date" name="from_date" value="{{ request('from_date') }}" class="h-9 px-2.5 text-xs font-semibold rounded-xl border border-slate-200 bg-white outline-none">
      </div>

      <div>
        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">To Date</label>
        <input type="date" name="to_date" value="{{ request('to_date') }}" class="h-9 px-2.5 text-xs font-semibold rounded-xl border border-slate-200 bg-white outline-none">
      </div>

      <div class="flex items-center gap-1.5">
        <button type="submit" class="h-9 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">
          <i class="fa-solid fa-magnifying-glass mr-1"></i> Filter
        </button>
        <a href="{{ route('frontoffice.bills') }}" class="h-9 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold inline-flex items-center no-underline">
          Reset
        </a>
      </div>
    </form>

    <!-- Bills Table Card -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-2xs overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse" style="min-width: 960px;">
          <thead>
            <tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-black uppercase tracking-wider text-slate-600">
              <th class="px-4 py-3">#</th>
              <th class="px-4 py-3">Invoice No.</th>
              <th class="px-4 py-3">Billing Option &amp; Category</th>
              <th class="px-4 py-3">Guest &amp; Room</th>
              <th class="px-4 py-3">Booking / Settle Ref</th>
              <th class="px-4 py-3 text-right">Amount</th>
              <th class="px-4 py-3 text-center">Folio Status</th>
              <th class="px-4 py-3">Generated At</th>
              <th class="px-4 py-3 text-center">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-xs">
            @forelse($bills as $idx => $inv)
              @php
                $bk = $inv->booking;
                $gstName = $bk?->guest ? trim(($bk->guest->title?->name ? $bk->guest->title->name . ' ' : '') . $bk->guest->guest_name) : 'Guest';
                $invNo = $inv->invoice_number ?: \App\Models\FolioInvoice::formatNumber($inv->id, $inv->created_at?->format('Y'));
                $optMeta = \App\Models\FolioInvoice::BILLING_OPTIONS[$inv->billing_option ?? 'combined'] ?? null;
                $catLabel = $inv->category_label ?: match($inv->bill_mode) {
                  'room' => 'Room Tariff',
                  'food' => 'Food',
                  'extra' => 'Extra Services',
                  default => 'Room + Food + Extra Services',
                };
                $modeBadgeColor = match($inv->bill_mode) {
                  'room' => 'bg-sky-50 text-sky-700 border-sky-200',
                  'food' => 'bg-amber-50 text-amber-700 border-amber-200',
                  'extra' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                  default => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                };
                $bkStatus = $bk?->status ?? 'Confirmed';
                $isSettledRow = in_array(strtolower($bkStatus), ['settlement done', 'settled', 'checked out']) || ($bk && (float)$bk->balance <= 0.01);
              @endphp
              <tr class="hover:bg-slate-50/80 transition-colors">
                <td class="px-4 py-3 font-mono text-slate-400 font-bold">
                  {{ ($bills->currentPage() - 1) * $bills->perPage() + $idx + 1 }}
                  @if($inv->sequence_number)
                    <div class="text-[10px] text-slate-400">Seq #{{ $inv->sequence_number }}</div>
                  @endif
                </td>
                <td class="px-4 py-3">
                  <div class="font-mono font-black text-indigo-700 text-[13px]">{{ $invNo }}</div>
                  @if($optMeta)
                    <div class="text-[10px] font-bold text-slate-500 mt-0.5">{{ $optMeta['label'] }}</div>
                  @endif
                </td>
                <td class="px-4 py-3">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-extrabold border {{ $modeBadgeColor }}">
                    {{ $catLabel }}
                  </span>
                  @if($bk && (((float)($bk->merge_charge_amount ?? 0) > 0) || !empty($bk->merge_remarks)))
                    <div class="mt-1 text-[10px] text-amber-800 bg-amber-50 border border-amber-200 rounded px-1.5 py-0.5 inline-block">
                      <i class="fa-solid fa-note-sticky text-amber-600 mr-0.5"></i>
                      @if((float)($bk->merge_charge_amount ?? 0) > 0)
                        <strong>+₹{{ number_format((float)$bk->merge_charge_amount, 0) }}</strong>
                      @endif
                      @if(!empty($bk->merge_remarks))
                        <span>&bull; {{ \Illuminate\Support\Str::limit($bk->merge_remarks, 40) }}</span>
                      @endif
                    </div>
                  @endif
                </td>
                <td class="px-4 py-3">
                  <div class="font-bold text-slate-900">{{ $gstName }}</div>
                  <div class="text-[11px] text-slate-500">
                    {{ $bk?->room?->room_number ? 'Room ' . $bk->room->room_number : 'Unassigned' }}
                    @if($bk?->guest?->mobile)
                      &bull; <span class="font-mono">{{ $bk->guest->mobile }}</span>
                    @endif
                  </div>
                  @if($bk?->company?->name || $bk?->company_name)
                    <div class="text-[10px] font-semibold text-emerald-700 mt-0.5">
                      <i class="fa-solid fa-building mr-0.5"></i> {{ $bk->company?->name ?: $bk->company_name }}
                    </div>
                  @endif
                </td>
                <td class="px-4 py-3 font-mono text-[11px]">
                  <div class="font-bold text-slate-800">{{ $bk?->reserve_id ?? ('RES-' . $inv->booking_id) }}</div>
                  <div class="text-slate-500">{{ $bk?->settle_number ?: '-' }}</div>
                </td>
                <td class="px-4 py-3 text-right font-mono font-black text-slate-900">
                  ₹ {{ number_format(round((float)($inv->amount ?? 0)), 0) }}
                </td>
                <td class="px-4 py-3 text-center">
                  <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-extrabold border {{ $isSettledRow ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                    {{ $isSettledRow ? $bkStatus : ($bkStatus . ' (Pre-Settlement)') }}
                  </span>
                </td>
                <td class="px-4 py-3 text-[11px] text-slate-600">
                  <div>{{ ($inv->generated_at ?: $inv->created_at)?->format('d M Y') }}</div>
                  <div class="text-[10px] text-slate-400">{{ ($inv->generated_at ?: $inv->created_at)?->format('h:i A') }}</div>
                </td>
                <td class="px-4 py-3 text-center whitespace-nowrap">
                  <div class="inline-flex items-center gap-1.5">
                    <button type="button"
                            onclick="printAllBillsInvoice({{ (int)$inv->booking_id }}, '{{ $inv->bill_mode }}')"
                            class="px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-700 text-[11px] font-bold cursor-pointer"
                            title="Print Tax Invoice {{ $invNo }}">
                      <i class="fa-solid fa-print mr-1"></i>Print
                    </button>
                    <a href="{{ route('frontoffice.folio.view', $inv->booking_id) }}"
                       class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold no-underline"
                       title="Open Folio Dossier">
                      <i class="fa-solid fa-eye mr-1"></i>Folio
                    </a>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="9" class="px-4 py-12 text-center text-slate-400">
                  <div class="text-3xl text-slate-300 mb-2"><i class="fa-solid fa-file-invoice"></i></div>
                  <div class="text-sm font-bold text-slate-600">No generated bills / invoices found.</div>
                  <div class="text-xs text-slate-400 mt-1">Generate a bill from any Folio to view invoices here.</div>
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($bills->hasPages())
        <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
          {{ $bills->links() }}
        </div>
      @endif
    </div>

  </div>
</main>
@endsection

@push('scripts')
<script>
  const allBillsFolios = @json($bookingFolios);

  function printAllBillsInvoice(bookingId, mode = 'combined') {
    const f = allBillsFolios[bookingId];
    if (!f || typeof window.buildSagarSonnetBillDocument !== 'function') {
      alert('Unable to load invoice print data.');
      return;
    }
    const built = window.buildSagarSonnetBillDocument(f, mode, {
      attachFoodToRoomTariff: Boolean(f.food_bill_attach_flag),
      food_bill_atatch_service_charge: f.food_bill_atatch_service_charge || 0,
      billing_option: f.bill_generation_mode || null,
    });
    let iframe = document.getElementById('folio-print-frame');
    if (iframe) iframe.remove();
    iframe = document.createElement('iframe');
    iframe.id = 'folio-print-frame';
    iframe.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:1px;height:1px;border:none;opacity:0;';
    document.body.appendChild(iframe);
    const invNo = (f.split_invoices && f.split_invoices[mode]) ? f.split_invoices[mode] : (f.invoice_number || f.id);
    const doc = iframe.contentWindow.document;
    doc.open();
    doc.write('<!DOCTYPE html><html><' + 'head><title>Tax Invoice - ' + invNo + '</title><style>' + built.styles + '</style></' + 'head><' + 'body>' + built.html + '</' + 'body></html>');
    doc.close();
    setTimeout(() => {
      try { iframe.contentWindow.focus(); iframe.contentWindow.print(); } catch (err) { console.error(err); }
      setTimeout(() => { if (iframe && iframe.parentNode) iframe.parentNode.removeChild(iframe); }, 2500);
    }, 200);
  }
</script>
@endpush
