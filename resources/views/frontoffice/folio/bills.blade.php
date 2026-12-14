@extends('frontoffice.layouts.app')

@section('title', 'All Generated Bills & Invoices - Hotel Sagar Sonnet PMS')

@section('content')
<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 d-flex flex-column gap-3 pms-page-container">

    <!-- Header Card -->
    <div class="bg-white border pms-border-slate-200 rounded-4 p-3 shadow-sm d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3">
      <div class="d-flex align-items-center pms-gap-3 pms-min-w-0">
        <a href="{{ route('frontoffice.folio') }}" class="pms-w-9 pms-h-9 rounded-3 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 d-flex align-items-center justify-content-center pms-transition-colors flex-shrink-0" title="Back to Settlements">
          <i class="fa-solid fa-arrow-left pms-text-xs"></i>
        </a>
        <div class="pms-min-w-0">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="pms-text-base pms-sm-text-lg fw-bold pms-text-slate-900 m-0 d-flex align-items-center gap-2">
              <i class="fa-solid fa-file-invoice pms-text-indigo-600"></i> All Generated Bills &amp; Invoices
            </h1>
            <span class="pms-px-2-5 pms-py-0-5 rounded-pill pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200 pms-text-xs fw-bold">
              {{ $bills->total() }} Invoice{{ $bills->total() === 1 ? '' : 's' }}
            </span>
          </div>
          <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5 m-0">
            Directory of all pre-settlement &amp; settled Tax Invoices (Room, Food, Extra Services, Combined &amp; Merged).
          </p>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2 flex-shrink-0">
        <a href="{{ route('frontoffice.folio') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3-5 py-2 rounded-3 pms-bg-slate-800 pms-hover-bg-slate-900 text-white pms-text-xs fw-bold text-decoration-none pms-transition-all">
          <i class="fa-solid fa-receipt"></i>
          <span>Back to Folio Ledger</span>
        </a>
      </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="bs-grid pms-grid-cols-2 pms-lg-grid-cols-4 pms-gap-3">
      <div class="bg-white border pms-border-slate-200 rounded-4 pms-p-3-5 shadow-sm">
        <div class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-400">Total Bills / Invoices</div>
        <div class="pms-text-xl fw-bolder pms-text-slate-900 mt-1">{{ $stats['total_bills'] ?? 0 }}</div>
        <div class="pms-text-11px pms-text-slate-500 pms-mt-0-5">Room: {{ $stats['room_count'] ?? 0 }} &bull; Combined: {{ $stats['combined_count'] ?? 0 }}</div>
      </div>

      <div class="bg-white border pms-border-indigo-200 rounded-4 pms-p-3-5 shadow-sm">
        <div class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-indigo-600">Total Billed Value</div>
        <div class="pms-text-xl fw-bolder font-monospace pms-text-indigo-700 mt-1">₹ {{ number_format(round($stats['total_amount'] ?? 0), 0) }}</div>
        <div class="pms-text-11px pms-text-slate-500 pms-mt-0-5">Across filtered invoices</div>
      </div>

      <div class="bg-white border pms-border-amber-200 rounded-4 pms-p-3-5 shadow-sm">
        <div class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-amber-600">Separate Food Bills</div>
        <div class="pms-text-xl fw-bolder pms-text-amber-700 mt-1">{{ $stats['food_count'] ?? 0 }}</div>
        <div class="pms-text-11px pms-text-slate-500 pms-mt-0-5">Split / Extra-Merge food invoices</div>
      </div>

      <div class="bg-white border pms-border-emerald-200 rounded-4 pms-p-3-5 shadow-sm">
        <div class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-emerald-600">Separate Extra Service Bills</div>
        <div class="pms-text-xl fw-bolder pms-text-emerald-700 mt-1">{{ $stats['extra_count'] ?? 0 }}</div>
        <div class="pms-text-11px pms-text-slate-500 pms-mt-0-5">Split / Food-Merge extra invoices</div>
      </div>
    </div>

    <!-- Filter & Search Bar -->
    <form method="GET" action="{{ route('frontoffice.bills') }}" class="bg-white border pms-border-slate-200 rounded-4 pms-p-3-5 shadow-sm d-flex flex-wrap align-items-end pms-gap-3">
      <div class="pms-flex-1 pms-min-w-220px">
        <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">Search Invoice / Guest / Booking / Room</label>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Invoice #, Guest Name, Mobile, Room #, Reserve #..." class="w-100 pms-h-9 pms-px-3 pms-text-xs fw-semibold rounded-3 border pms-border-slate-200 pms-bg-slate-50 pms-focus-bg-white pms-focus-border-indigo-500 pms-outline-none">
      </div>

      <div class="pms-min-w-140px">
        <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">Category</label>
        <select name="bill_mode" class="w-100 pms-h-9 pms-px-2-5 pms-text-xs fw-bold rounded-3 border pms-border-slate-200 bg-white pms-outline-none pms-cursor-pointer">
          <option value="all" {{ request('bill_mode', 'all') === 'all' ? 'selected' : '' }}>All Categories</option>
          <option value="room" {{ request('bill_mode') === 'room' ? 'selected' : '' }}>Room / Merged</option>
          <option value="combined" {{ request('bill_mode') === 'combined' ? 'selected' : '' }}>Combined</option>
          <option value="food" {{ request('bill_mode') === 'food' ? 'selected' : '' }}>Food</option>
          <option value="extra" {{ request('bill_mode') === 'extra' ? 'selected' : '' }}>Extra Services</option>
        </select>
      </div>

      <div class="pms-min-w-160px">
        <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">Billing Option</label>
        <select name="billing_option" class="w-100 pms-h-9 pms-px-2-5 pms-text-xs fw-bold rounded-3 border pms-border-slate-200 bg-white pms-outline-none pms-cursor-pointer">
          <option value="all" {{ request('billing_option', 'all') === 'all' ? 'selected' : '' }}>All Options</option>
          @foreach(\App\Models\FolioInvoice::BILLING_OPTIONS as $optKey => $optMeta)
            <option value="{{ $optKey }}" {{ request('billing_option') === $optKey ? 'selected' : '' }}>{{ $optMeta['label'] }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">From Date</label>
        <input type="date" name="from_date" value="{{ request('from_date') }}" class="pms-h-9 pms-px-2-5 pms-text-xs fw-semibold rounded-3 border pms-border-slate-200 bg-white pms-outline-none">
      </div>

      <div>
        <label class="d-block pms-text-10px fw-bolder pms-text-slate-500 text-uppercase pms-tracking-wider mb-1">To Date</label>
        <input type="date" name="to_date" value="{{ request('to_date') }}" class="pms-h-9 pms-px-2-5 pms-text-xs fw-semibold rounded-3 border pms-border-slate-200 bg-white pms-outline-none">
      </div>

      <div class="d-flex align-items-center pms-gap-1-5">
        <button type="submit" class="pms-h-9 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold pms-cursor-pointer">
          <i class="fa-solid fa-magnifying-glass me-1"></i> Filter
        </button>
        <a href="{{ route('frontoffice.bills') }}" class="pms-h-9 pms-px-3 rounded-3 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 pms-text-xs fw-bold d-inline-flex align-items-center text-decoration-none">
          Reset
        </a>
      </div>
    </form>

    <!-- Bills Table Card -->
    <div class="bg-white border pms-border-slate-200 rounded-4 shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-100 text-start pms-border-collapse" style="min-width: 960px;">
          <thead>
            <tr class="pms-bg-slate-50 border-bottom pms-border-slate-200 pms-text-10-5px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-600">
              <th class="px-3 pms-py-3">#</th>
              <th class="px-3 pms-py-3">Invoice No.</th>
              <th class="px-3 pms-py-3">Billing Option &amp; Category</th>
              <th class="px-3 pms-py-3">Guest &amp; Room</th>
              <th class="px-3 pms-py-3">Booking / Settle Ref</th>
              <th class="px-3 pms-py-3 text-end">Amount</th>
              <th class="px-3 pms-py-3 text-center">Folio Status</th>
              <th class="px-3 pms-py-3">Generated At</th>
              <th class="px-3 pms-py-3 text-center">Actions</th>
            </tr>
          </thead>
          <tbody class="pms-divide-y pms-divide-slate-100 pms-text-xs">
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
                  'room' => 'pms-bg-sky-50 pms-text-sky-700 pms-border-sky-200',
                  'food' => 'pms-bg-amber-50 pms-text-amber-700 pms-border-amber-200',
                  'extra' => 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200',
                  default => 'pms-bg-indigo-50 pms-text-indigo-700 pms-border-indigo-200',
                };
                $bkStatus = $bk?->status ?? 'Confirmed';
                $isSettledRow = in_array(strtolower($bkStatus), ['settlement done', 'settled', 'checked out']) || ($bk && (float)$bk->balance <= 0.01);
              @endphp
              <tr class="pms-hover-bg-slate-50-80 pms-transition-colors">
                <td class="px-3 pms-py-3 font-monospace pms-text-slate-400 fw-bold">
                  {{ ($bills->currentPage() - 1) * $bills->perPage() + $idx + 1 }}
                  @if($inv->sequence_number)
                    <div class="pms-text-10px pms-text-slate-400">Seq #{{ $inv->sequence_number }}</div>
                  @endif
                </td>
                <td class="px-3 pms-py-3">
                  <div class="font-monospace fw-bolder pms-text-indigo-700 pms-text-13px">{{ $invNo }}</div>
                  @if($optMeta)
                    <div class="pms-text-10px fw-bold pms-text-slate-500 pms-mt-0-5">{{ $optMeta['label'] }}</div>
                  @endif
                </td>
                <td class="px-3 pms-py-3">
                  <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold border {{ $modeBadgeColor }}">
                    {{ $catLabel }}
                  </span>
                  @if($bk && (((float)($bk->merge_charge_amount ?? 0) > 0) || !empty($bk->merge_remarks)))
                    <div class="mt-1 pms-text-10px pms-text-amber-800 pms-bg-amber-50 border pms-border-amber-200 rounded-1 pms-px-1-5 pms-py-0-5 d-inline-block">
                      <i class="fa-solid fa-note-sticky pms-text-amber-600 pms-mr-0-5"></i>
                      @if((float)($bk->merge_charge_amount ?? 0) > 0)
                        <strong>+₹{{ number_format((float)$bk->merge_charge_amount, 0) }}</strong>
                      @endif
                      @if(!empty($bk->merge_remarks))
                        <span>&bull; {{ \Illuminate\Support\Str::limit($bk->merge_remarks, 40) }}</span>
                      @endif
                    </div>
                  @endif
                </td>
                <td class="px-3 pms-py-3">
                  <div class="fw-bold pms-text-slate-900">{{ $gstName }}</div>
                  <div class="pms-text-11px pms-text-slate-500">
                    {{ $bk?->room?->room_number ? 'Room ' . $bk->room->room_number : 'Unassigned' }}
                    @if($bk?->guest?->mobile)
                      &bull; <span class="font-monospace">{{ $bk->guest->mobile }}</span>
                    @endif
                  </div>
                  @if($bk?->company?->name || $bk?->company_name)
                    <div class="pms-text-10px fw-semibold pms-text-emerald-700 pms-mt-0-5">
                      <i class="fa-solid fa-building pms-mr-0-5"></i> {{ $bk->company?->name ?: $bk->company_name }}
                    </div>
                  @endif
                </td>
                <td class="px-3 pms-py-3 font-monospace pms-text-11px">
                  <div class="fw-bold pms-text-slate-800">{{ $bk?->reserve_id ?? ('RES-' . $inv->booking_id) }}</div>
                  <div class="pms-text-slate-500">{{ $bk?->settle_number ?: '-' }}</div>
                </td>
                <td class="px-3 pms-py-3 text-end font-monospace fw-bolder pms-text-slate-900">
                  ₹ {{ number_format(round((float)($inv->amount ?? 0)), 0) }}
                </td>
                <td class="px-3 pms-py-3 text-center">
                  <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold border {{ $isSettledRow ? 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200' : 'pms-bg-amber-50 pms-text-amber-700 pms-border-amber-200' }}">
                    {{ $isSettledRow ? $bkStatus : ($bkStatus . ' (Pre-Settlement)') }}
                  </span>
                </td>
                <td class="px-3 pms-py-3 pms-text-11px pms-text-slate-600">
                  <div>{{ ($inv->generated_at ?: $inv->created_at)?->format('d M Y') }}</div>
                  <div class="pms-text-10px pms-text-slate-400">{{ ($inv->generated_at ?: $inv->created_at)?->format('h:i A') }}</div>
                </td>
                <td class="px-3 pms-py-3 text-center text-nowrap">
                  <div class="d-inline-flex align-items-center pms-gap-1-5">
                    <button type="button"
                            onclick="printAllBillsInvoice({{ (int)$inv->booking_id }}, '{{ $inv->bill_mode }}')"
                            class="pms-px-2-5 pms-py-1-5 rounded-2 pms-bg-indigo-50 pms-hover-bg-indigo-100 border pms-border-indigo-200 pms-text-indigo-700 pms-text-11px fw-bold pms-cursor-pointer"
                            title="Print Tax Invoice {{ $invNo }}">
                      <i class="fa-solid fa-print me-1"></i>Print
                    </button>
                    <a href="{{ route('frontoffice.folio.view', $inv->booking_id) }}"
                       class="pms-px-2-5 pms-py-1-5 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-700 pms-text-11px fw-bold text-decoration-none"
                       title="Open Folio Dossier">
                      <i class="fa-solid fa-eye me-1"></i>Folio
                    </a>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="9" class="px-3 py-5 text-center pms-text-slate-400">
                  <div class="pms-text-3xl pms-text-slate-300 mb-2"><i class="fa-solid fa-file-invoice"></i></div>
                  <div class="pms-text-sm fw-bold pms-text-slate-600">No generated bills / invoices found.</div>
                  <div class="pms-text-xs pms-text-slate-400 mt-1">Generate a bill from any Folio to view invoices here.</div>
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if($bills->hasPages())
        <div class="px-3 pms-py-3 border-top pms-border-slate-100 pms-bg-slate-50-50">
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
