@extends('frontoffice.layouts.app')

@section('title', 'KOT History - Hotel Sagar Sonnet PMS')

@section('content')
<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport">
  <div class="w-100 d-flex flex-column gap-3 pms-page-container">

    <!-- 1. Header Card -->
    <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm pms-p-5">
      <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
        <div class="d-flex align-items-center pms-gap-3">
          <div class="pms-w-10 pms-h-10 rounded-4 pms-bg-linear-to-br pms-from-cyan-500 pms-to-indigo-600 d-flex align-items-center justify-content-center text-white shadow-sm">
            <i class="fa-solid fa-clock-rotate-left pms-text-base"></i>
          </div>
          <div>
            <div class="d-flex align-items-center pms-gap-2-5">
              <h1 class="pms-text-base fw-bold pms-text-slate-900 pms-tracking-tight">KOT History</h1>
              <span class="pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-cyan-50 pms-text-cyan-700 border pms-border-cyan-200-80">
                Live Kitchen Tickets
              </span>
            </div>
            <p class="pms-text-xs pms-text-slate-500 fw-medium pms-mt-0-5">
              Track real-time kitchen order tickets (KOT), dining destinations, and reprint thermal KOT slips.
            </p>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
          <button type="button" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 pms-px-3-5 pms-text-xs fw-bold pms-text-emerald-700 pms-bg-emerald-50 pms-hover-bg-emerald-100 border pms-border-emerald-200-80 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" onclick="exportKotHistoryExcel()">
            <i class="fa-solid fa-file-excel pms-text-emerald-600"></i> Export Excel
          </button>
        </div>
      </div>
    </div>

    <!-- 2. Filter & Search Toolbar -->
    <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm p-3">
      <form method="GET" action="{{ route('pos.orders.index') }}" id="pos-orders-filter-form" class="d-flex flex-wrap align-items-center justify-content-between pms-gap-3">
        <input type="hidden" name="per_page" id="pos-filter-per-page" value="{{ request('per_page', 10) }}">
        <input type="hidden" name="nature" id="pos-filter-nature" value="{{ $nature ?? request('nature', 'kot') }}">
        <div class="d-flex flex-wrap align-items-center pms-gap-2-5 pms-flex-1 pms-min-w-280px">
          <!-- Search -->
          <div class="position-relative pms-flex-1 pms-min-w-220px pms-max-w-md">
            <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
            <input type="text" name="search" class="pms-h-9-5 pms-pl-8 pms-pr-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" placeholder="Search order #, guest, room, table, item..." value="{{ request('search') }}">
          </div>

          <!-- Order Type -->
          <select name="type" class="pms-h-9-5 pms-pl-3-5 pms-pr-8-5 pms-text-xs fw-semibold rounded-3 border pms-border-slate-200 bg-white pms-text-slate-700 pms-focus-outline-none pms-focus-border-indigo-500 pms-cursor-pointer">
            <option value="all" {{ request('type', 'all') === 'all' ? 'selected' : '' }}>All Order Types</option>
            <option value="Room Dining" {{ request('type') === 'Room Dining' ? 'selected' : '' }}>Room Dining</option>
            <option value="Table Dine-in" {{ request('type') === 'Table Dine-in' ? 'selected' : '' }}>Table Dine-in</option>
            <option value="Takeaway" {{ request('type') === 'Takeaway' ? 'selected' : '' }}>Takeaway</option>
          </select>

          <!-- Status -->
          <select name="status" class="pms-h-9-5 pms-pl-3-5 pms-pr-8-5 pms-text-xs fw-semibold rounded-3 border pms-border-slate-200 bg-white pms-text-slate-700 pms-focus-outline-none pms-focus-border-indigo-500 pms-cursor-pointer">
            <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
            <option value="Received" {{ request('status') === 'Received' ? 'selected' : '' }}>Received</option>
            <option value="In Kitchen" {{ request('status') === 'In Kitchen' ? 'selected' : '' }}>In Kitchen</option>
            <option value="Completed" {{ request('status') === 'Completed' ? 'selected' : '' }}>Completed</option>
            <option value="Cancelled" {{ request('status') === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
          </select>

          <!-- Billing Mode -->
          <select name="billing_type" class="pms-h-9-5 pms-pl-3-5 pms-pr-8-5 pms-text-xs fw-semibold rounded-3 border pms-border-slate-200 bg-white pms-text-slate-700 pms-focus-outline-none pms-focus-border-indigo-500 pms-cursor-pointer">
            <option value="all" {{ request('billing_type', 'all') === 'all' ? 'selected' : '' }}>All Billing Modes</option>
            <option value="Charged to Room Folio" {{ request('billing_type') === 'Charged to Room Folio' ? 'selected' : '' }}>Charged to Room Folio</option>
            <option value="Cash Paid" {{ request('billing_type') === 'Cash Paid' ? 'selected' : '' }}>Cash Paid</option>
            <option value="Digital UPI / Card Paid" {{ request('billing_type') === 'Digital UPI / Card Paid' ? 'selected' : '' }}>Digital UPI / Card Paid</option>
          </select>

          <!-- Date -->
          <input type="date" name="date" class="pms-h-9-5 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 pms-cursor-pointer" value="{{ request('date') }}" title="Filter by Order Date">
        </div>

        <div class="d-flex align-items-center gap-2">
          <button type="submit" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9-5 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer">
            <i class="fa-solid fa-filter"></i> Apply Filters
          </button>
          <a href="{{ route('pos.orders.index') }}" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9-5 pms-px-3-5 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer">
            <i class="fa-solid fa-rotate-left"></i> Reset
          </a>
        </div>
      </form>
    </div>

    <!-- 4. Orders Data Table Card -->
    <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden d-flex flex-column">
      <div class="pms-px-5 py-3 border-bottom pms-border-slate-200-80 d-flex align-items-center justify-content-between flex-wrap pms-gap-3">
        @php
          $activeNature = $nature ?? 'kot';
          $isBillTab = in_array($activeNature, ['rmf', 'rf', 'bill'], true);
        @endphp
        <div class="d-flex align-items-center gap-2">
          <div class="d-inline-flex p-1 pms-bg-slate-100 rounded-3 gap-1">
            <button type="button"
                    onclick="switchOrdersNatureTab('kot')"
                    class="pms-px-3-5 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer d-inline-flex align-items-center pms-gap-1-5 {{ $activeNature === 'kot' ? 'bg-white pms-text-indigo-700 shadow-sm' : 'pms-text-slate-600 pms-hover-text-slate-900' }}">
              <i class="fa-solid fa-kitchen-set pms-text-amber-600"></i>
              <span>KOT</span>
              <span class="pms-px-1-5 pms-py-0-2 rounded-1 pms-text-10px fw-bolder {{ $activeNature === 'kot' ? 'pms-bg-indigo-100 pms-text-indigo-800' : 'pms-bg-slate-200 pms-text-slate-700' }}">{{ $kotCount ?? $orders->total() }}</span>
            </button>
            <button type="button"
                    onclick="switchOrdersNatureTab('rmf')"
                    class="pms-px-3-5 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer d-inline-flex align-items-center pms-gap-1-5 {{ $activeNature === 'rmf' ? 'bg-white pms-text-indigo-700 shadow-sm' : 'pms-text-slate-600 pms-hover-text-slate-900' }}">
              <i class="fa-solid fa-door-open pms-text-indigo-600"></i>
              <span>RMF</span>
              <span class="pms-px-1-5 pms-py-0-2 rounded-1 pms-text-10px fw-bolder {{ $activeNature === 'rmf' ? 'pms-bg-indigo-100 pms-text-indigo-800' : 'pms-bg-slate-200 pms-text-slate-700' }}">{{ $rmfCount ?? 0 }}</span>
            </button>
            <button type="button"
                    onclick="switchOrdersNatureTab('rf')"
                    class="pms-px-3-5 pms-py-1-5 rounded-2 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer d-inline-flex align-items-center pms-gap-1-5 {{ $activeNature === 'rf' ? 'bg-white pms-text-emerald-700 shadow-sm' : 'pms-text-slate-600 pms-hover-text-slate-900' }}">
              <i class="fa-solid fa-utensils pms-text-emerald-600"></i>
              <span>RF</span>
              <span class="pms-px-1-5 pms-py-0-2 rounded-1 pms-text-10px fw-bolder {{ $activeNature === 'rf' ? 'pms-bg-emerald-100 pms-text-emerald-800' : 'pms-bg-slate-200 pms-text-slate-700' }}">{{ $rfCount ?? 0 }}</span>
            </button>
          </div>
        </div>
        
        <div class="d-flex align-items-center pms-gap-3">
          <div class="pms-per-page-wrap">
            <span>Show</span>
            <select name="per_page" class="pms-per-page-select" id="pos-orders-per-page" onchange="changePosPerPage(this.value)">
              <option value="5" {{ request('per_page') == '5' ? 'selected' : '' }}>5</option>
              <option value="10" {{ request('per_page') == '10' || !request()->filled('per_page') ? 'selected' : '' }}>10</option>
              <option value="20" {{ request('per_page') == '20' ? 'selected' : '' }}>20</option>
              <option value="50" {{ request('per_page') == '50' ? 'selected' : '' }}>50</option>
              <option value="all" {{ request('per_page') == 'all' ? 'selected' : '' }}>All</option>
            </select>
            <span>entries</span>
          </div>
          <span class="pms-text-xs pms-text-slate-400 fw-medium">Page {{ $orders->currentPage() }} of {{ $orders->lastPage() ?: 1 }}</span>
        </div>
      </div>

      <div class="overflow-x-auto pms-p-3">
        <table class="w-100 text-start pms-border-collapse border pms-border-slate-300 pms-text-xs" id="pos-orders-table">
          <thead>
            <tr class="pms-bg-slate-100-90 pms-text-slate-600 text-uppercase pms-tracking-wider pms-text-11px fw-bold">
              <th class="pms-px-3-5 pms-py-3 text-center pms-w-12 border pms-border-slate-300">SL</th>
              <th class="px-3 pms-py-3 border pms-border-slate-300">{{ $isBillTab ? 'Bill # & Time' : 'KOT # & Time' }}</th>
              <th class="px-3 pms-py-3 border pms-border-slate-300">Destination / Type</th>
              <th class="px-3 pms-py-3 border pms-border-slate-300">Guest / Customer</th>
              <th class="px-3 pms-py-3 text-end border pms-border-slate-300">{{ $isBillTab ? 'Total Bill' : 'Items' }}</th>
              <th class="px-3 pms-py-3 text-center border pms-border-slate-300">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($orders as $order)
              @php
                $isCancelledOrder = strtolower((string) ($order->status ?? '')) === 'cancelled';
                $cancelReasonBadge = null;
                if ($isCancelledOrder && !empty($order->special_instructions)) {
                    if (preg_match('/\[Deleted KOT Reason:\s*([^\]]+)\]/i', $order->special_instructions, $crm)) {
                        $cancelReasonBadge = trim($crm[1]);
                    }
                }
              @endphp
              <tr class="{{ $isCancelledOrder ? 'pms-bg-rose-50-50 pms-hover-bg-rose-50-80' : 'pms-hover-bg-slate-50-70' }} pms-transition-colors">
                <!-- SL -->
                <td class="pms-px-3-5 pms-py-3 text-center font-monospace fw-bold pms-text-slate-500 pms-text-xs border pms-border-slate-200">
                  {{ ($orders->firstItem() ?? 1) + $loop->index }}
                </td>

                <!-- Order Number & Timestamp -->
                <td class="px-3 pms-py-3 border pms-border-slate-200">
                  <div class="d-flex align-items-center pms-gap-1-5 flex-wrap">
                    <span class="font-monospace fw-bolder {{ $isCancelledOrder ? 'pms-text-rose-700 text-decoration-line-through' : 'pms-text-indigo-700' }} pms-text-xs">
                      {{ $order->order_number }}
                    </span>
                    @if($isCancelledOrder)
                      <span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9-5px fw-bolder pms-bg-rose-100 pms-text-rose-700 border pms-border-rose-300 text-uppercase d-inline-flex align-items-center gap-1">
                        <i class="fa-solid fa-ban pms-text-8px"></i> Cancelled
                      </span>
                    @endif
                    @if($order->is_kot && $order->parentOrder)
                      <span class="pms-px-1-5 pms-py-0-5 rounded-1 pms-text-9-5px fw-bolder pms-bg-amber-100 pms-text-amber-800 border pms-border-amber-300">
                        {{ $order->parentOrder->order_number }}
                      </span>
                    @endif
                  </div>
                  @if($cancelReasonBadge)
                    <div class="pms-text-10px fw-bold pms-text-rose-700 pms-mt-0-5 text-truncate pms-max-w-240px" title="{{ $cancelReasonBadge }}">
                      Reason: {{ $cancelReasonBadge }}
                    </div>
                  @endif
                  
                  <div class="pms-text-11px pms-text-slate-400 fw-medium pms-mt-0-5 d-flex align-items-center gap-1">
                    <i class="fa-regular fa-clock pms-text-10px"></i>
                    {{ $order->created_at->format('d M Y, h:i A') }}
                  </div>
                </td>

                <!-- Type / Destination -->
                <td class="px-3 pms-py-3 border pms-border-slate-200">
                  @if($order->order_type === 'Room Dining')
                    <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 py-1 rounded-2 pms-text-xs fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80">
                      <i class="fa-solid fa-door-open pms-text-10px"></i> Room {{ $order->room_number }}
                    </span>
                  @elseif($order->order_type === 'Table Dine-in')
                    <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 py-1 rounded-2 pms-text-xs fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">
                      <i class="fa-solid fa-chair pms-text-10px"></i> {{ $order->table_number ?: 'Table Dine-in' }}
                    </span>
                    @if($order->room_number)
                      <div class="pms-text-10px pms-text-indigo-600 fw-bold mt-1 d-flex align-items-center gap-1">
                        <i class="fa-solid fa-door-open pms-text-9px"></i> Room {{ $order->room_number }}
                      </div>
                    @endif
                  @else
                    <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 py-1 rounded-2 pms-text-xs fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200-80">
                      <i class="fa-solid fa-bag-shopping pms-text-10px"></i> Takeaway
                    </span>
                    @if($order->table_number)
                      <div class="pms-text-10px pms-text-emerald-700 fw-bold mt-1 d-flex align-items-center gap-1">
                        <i class="fa-solid fa-chair pms-text-9px"></i> {{ $order->table_number }}
                      </div>
                    @endif
                  @endif
                </td>

                <!-- Customer Details -->
                <td class="px-3 pms-py-3 border pms-border-slate-200" id="order-customer-cell-{{ $order->id }}">
                  <strong class="pms-text-slate-800 d-block">{{ $order->customer_name ?: 'Walk-in Guest' }}</strong>
                  @if(!empty($order->company_name))
                    <div class="pms-text-10-5px pms-text-indigo-700 fw-bold pms-mt-0-5 d-flex align-items-center gap-1">
                      <i class="fa-solid fa-building pms-text-9px"></i> {{ $order->company_name }}
                    </div>
                  @endif
                  @if($order->customer_phone)
                    <div class="pms-text-11px pms-text-slate-400 font-monospace pms-mt-0-5 d-flex align-items-center gap-1">
                      <i class="fa-solid fa-phone pms-text-9px"></i> {{ $order->customer_phone }}
                    </div>
                  @endif
                  @if(!empty($order->customer_gstin))
                    <div class="pms-text-10px pms-text-amber-700 font-monospace fw-bold pms-mt-0-5 d-flex align-items-center gap-1">
                      <i class="fa-solid fa-file-invoice pms-text-9px"></i> GSTIN: {{ $order->customer_gstin }}
                    </div>
                  @endif
                </td>

                <!-- Total Amount -->
                <td class="px-3 pms-py-3 text-end border pms-border-slate-200">
                  @if($order->is_kot)
                    <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 py-1 rounded-2 pms-text-xs fw-bold {{ $isCancelledOrder ? 'pms-bg-rose-100 pms-text-rose-800 border pms-border-rose-200 text-decoration-line-through' : 'pms-bg-amber-50 pms-text-amber-800 border pms-border-amber-200' }}">
                      <i class="fa-solid fa-kitchen-set pms-text-10px"></i> KOT ({{ $order->items->sum('quantity') }} items)
                    </span>
                  @else
                    <div class="font-monospace fw-bolder pms-text-slate-900 pms-text-sm">
                      ₹ {{ number_format($order->total_amount, 2) }}
                    </div>
                    @if(!empty($order->special_instructions) && str_contains($order->special_instructions, 'Food Advance:'))
                      @php
                        preg_match('/\[Food Advance: (₹[0-9,.]+ cut from advance[^\]]*)\]/', $order->special_instructions, $fam);
                        $faNote = $fam[1] ?? 'Cut from Food Advance';
                      @endphp
                      <div class="mt-1">
                        <span class="d-inline-flex align-items-center gap-1 pms-text-9-5px fw-bold pms-text-emerald-800 pms-bg-emerald-50 border pms-border-emerald-200 rounded-1 pms-px-1-5 pms-py-0-5 text-nowrap" title="{{ $order->special_instructions }}">
                          <i class="fa-solid fa-utensils pms-text-8px pms-text-emerald-600"></i> {{ $faNote }}
                        </span>
                      </div>
                    @endif
                  @endif
                </td>

                <!-- Action Buttons (View, Edit Guest/GST & KOT/Bill) -->
                <td class="px-3 pms-py-3 text-center border pms-border-slate-200">
                  <div class="d-inline-flex align-items-center justify-content-center pms-gap-1-5">
                    <button type="button" class="d-inline-flex align-items-center gap-1 pms-h-8 pms-px-2-5 pms-text-xs fw-bold pms-text-indigo-700 pms-bg-indigo-50 pms-hover-bg-indigo-100 border pms-border-indigo-200 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" onclick="openOrderDetailsModal({{ $order->id }})" title="View Details">
                      <i class="fa-solid fa-eye pms-text-11px"></i> View
                    </button>
                    @if(!$isCancelledOrder)
                      <button type="button"
                              id="btn-edit-order-guest-{{ $order->id }}"
                              data-order-number="{{ $order->order_number }}"
                              data-customer-name="{{ $order->customer_name ?? '' }}"
                              data-customer-phone="{{ $order->customer_phone ?? '' }}"
                              data-company-name="{{ $order->company_name ?? '' }}"
                              data-customer-gstin="{{ $order->customer_gstin ?? '' }}"
                              onclick="openEditOrderGuestModal({{ $order->id }}, this)"
                              class="d-inline-flex align-items-center gap-1 pms-h-8 pms-px-2-5 pms-text-xs fw-bold pms-text-amber-700 pms-bg-amber-50 pms-hover-bg-amber-100 border pms-border-amber-200 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer"
                              title="Edit Guest Name &amp; GST Details">
                        <i class="fa-solid fa-pen-to-square pms-text-11px"></i> Edit
                      </button>
                      @if($order->is_kot)
                        <button type="button" class="d-inline-flex align-items-center gap-1 pms-h-8 pms-px-2-5 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm pms-hover-border-slate-300 pms-cursor-pointer" onclick="reprintOrderKot({{ $order->id }}, 'kitchen')" title="Print Kitchen KOT Copy">
                          <i class="fa-solid fa-print pms-text-indigo-600"></i> KOT
                        </button>
                      @else
                        <button type="button" class="d-inline-flex align-items-center gap-1 pms-h-8 pms-px-2-5 pms-text-xs fw-bold pms-text-emerald-700 pms-bg-emerald-50 pms-hover-bg-emerald-100 border pms-border-emerald-200 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" onclick="reprintOrderKot({{ $order->id }}, 'guest')" title="Print Guest Bill Copy">
                          <i class="fa-solid fa-print pms-text-emerald-600"></i> Bill
                        </button>
                      @endif
                    @endif
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="text-center pms-text-slate-400 pms-py-16 pms-text-xs fw-medium">
                  <i class="fa-solid fa-receipt pms-text-3xl mb-2 d-block pms-text-slate-300"></i>
                  No POS orders or KOT tickets found matching the selected criteria.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <!-- Pagination Footer -->
      <div class="pms-px-5 pms-py-3-5 pms-bg-slate-50-70 border-top pms-border-slate-200-80 d-flex align-items-center justify-content-between flex-wrap pms-gap-3">
        <div class="pms-text-xs pms-text-slate-500 fw-medium">
          Showing <span class="fw-bold pms-text-slate-800">{{ $orders->firstItem() ?? ($orders->total() > 0 ? 1 : 0) }}</span> to <span class="fw-bold pms-text-slate-800">{{ $orders->lastItem() ?? $orders->total() }}</span> of <span class="fw-bold pms-text-slate-800">{{ $orders->total() }}</span> orders
        </div>

        <div class="pms-page-nav d-flex align-items-center gap-1">
          @if ($orders->hasPages())
            {{-- Previous Page Link --}}
            @if ($orders->onFirstPage())
              <span class="pms-page-btn pms-opacity-40 pms-cursor-not-allowed" title="Previous Page"><i class="fa-solid fa-chevron-left"></i></span>
            @else
              <a href="{{ $orders->previousPageUrl() }}" class="pms-page-btn" title="Previous Page"><i class="fa-solid fa-chevron-left"></i></a>
            @endif

            @php
              $start = max(1, $orders->currentPage() - 2);
              $end = min($orders->lastPage(), $orders->currentPage() + 2);
            @endphp

            @if ($start > 1)
              <a href="{{ $orders->url(1) }}" class="pms-page-btn">1</a>
              @if ($start > 2)
                <span class="pms-page-btn pms-border-none pms-cursor-default bg-transparent pms-text-slate-400">...</span>
              @endif
            @endif

            {{-- Pagination Number Elements --}}
            @foreach ($orders->getUrlRange($start, $end) as $page => $url)
              @if ($page == $orders->currentPage())
                <span class="pms-page-btn active">{{ $page }}</span>
              @else
                <a href="{{ $url }}" class="pms-page-btn">{{ $page }}</a>
              @endif
            @endforeach

            @if ($end < $orders->lastPage())
              @if ($end < $orders->lastPage() - 1)
                <span class="pms-page-btn pms-border-none pms-cursor-default bg-transparent pms-text-slate-400">...</span>
              @endif
              <a href="{{ $orders->url($orders->lastPage()) }}" class="pms-page-btn">{{ $orders->lastPage() }}</a>
            @endif

            {{-- Next Page Link --}}
            @if ($orders->hasMorePages())
              <a href="{{ $orders->nextPageUrl() }}" class="pms-page-btn" title="Next Page"><i class="fa-solid fa-chevron-right"></i></a>
            @else
              <span class="pms-page-btn pms-opacity-40 pms-cursor-not-allowed" title="Next Page"><i class="fa-solid fa-chevron-right"></i></span>
            @endif
          @else
            <span class="pms-page-btn pms-opacity-40 pms-cursor-not-allowed"><i class="fa-solid fa-chevron-left"></i></span>
            <span class="pms-page-btn active">1</span>
            <span class="pms-page-btn pms-opacity-40 pms-cursor-not-allowed"><i class="fa-solid fa-chevron-right"></i></span>
          @endif
        </div>
      </div>
    </div>

  </div>
</main>

<!-- Thermal KOT Ticket Modal -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center pms-p-3 pms-sm-p-4 d-none" id="kot-modal">
  <div class="bg-white w-100 pms-max-w-lg pms-max-h-92vh rounded-4 shadow-lg border pms-border-slate-200 overflow-hidden d-flex flex-column">
    <div class="pms-bg-slate-900 text-white px-3 pms-sm-px-5 pms-py-3 d-flex align-items-center justify-content-between flex-shrink-0">
      <div>
        <h3 class="pms-text-sm fw-bold text-white d-flex align-items-center gap-2">
          <i class="fa-solid fa-print pms-text-indigo-400"></i> KOT Ticket &amp; POS Guest Bill
        </h3>
        <p class="pms-text-11px pms-text-slate-400 pms-mt-0-5">Thermal Receipt Preview</p>
      </div>
      <button type="button" onclick="closeKotModal()" class="pms-w-7 pms-h-7 rounded-2 pms-bg-white-10 pms-hover-bg-white-20 text-white d-flex align-items-center justify-content-center pms-text-base pms-cursor-pointer pms-transition-colors">&times;</button>
    </div>

    <!-- Copy Filter Switcher -->
    <div id="kot-preview-switcher-bar" class="d-flex align-items-center justify-content-between px-3 pms-sm-px-5 py-2 pms-bg-slate-100 border-bottom pms-border-slate-200 pms-text-xs flex-shrink-0">
      <span class="fw-bold pms-text-slate-600"><i class="fa-solid fa-copy pms-text-slate-400 me-1"></i> Preview:</span>
      <div class="d-inline-flex pms-p-0-5 bg-white border pms-border-slate-200 rounded-2 shadow-sm">
        <button type="button" id="tab-kot-guest" onclick="switchKotPreview('guest')" class="pms-px-2-5 py-1 rounded-1 pms-text-11px fw-bold pms-bg-indigo-600 text-white shadow-sm pms-cursor-pointer pms-transition-all">Guest Copy</button>
        <button type="button" id="tab-kot-kitchen" onclick="switchKotPreview('kitchen')" class="pms-px-2-5 py-1 rounded-1 pms-text-11px fw-bold pms-bg-indigo-600 text-white shadow-sm pms-cursor-pointer pms-transition-all">Kitchen Copy</button>
      </div>
    </div>

    <div class="pms-p-3 pms-sm-p-5 pms-bg-slate-50 overflow-y-auto pms-flex-1 pms-min-h-0">
      @include('pos.includes.thermal-ticket-body')
    </div>
    
    <!-- Modal Footer Actions -->
    <div class="px-3 pms-sm-px-5 pms-py-3 bg-white border-top pms-border-slate-200 d-flex justify-content-between align-items-center flex-wrap gap-2 flex-shrink-0">
      <button type="button" class="d-inline-flex align-items-center pms-h-9 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" onclick="closeKotModal()">Close</button>
      
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <button type="button" id="btn-kot-modal-print" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" onclick="printThermalTicket('kitchen')">
          <i class="fa-solid fa-kitchen-set"></i> Kitchen Copy
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Order Full Details Modal -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center pms-p-3 pms-sm-p-4 d-none" id="order-details-modal" onclick="if(event.target===this) closeOrderDetailsModal()">
  <div class="bg-white rounded-4 shadow-lg border pms-border-slate-200-80 w-100 pms-max-w-2xl pms-max-h-90vh d-flex flex-column overflow-hidden">
    <div class="pms-bg-slate-900 text-white pms-px-5 pms-py-3-5 d-flex align-items-center justify-content-between flex-shrink-0">
      <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
        <span class="pms-w-8 pms-h-8 rounded-3 pms-bg-white-15 d-flex align-items-center justify-content-center pms-text-sm"><i class="fa-solid fa-receipt"></i></span>
        <div class="pms-min-w-0">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <h3 class="pms-text-sm fw-bolder m-0 text-truncate" id="odm-title">Order Details</h3>
            <span id="odm-badge" class="px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bolder pms-bg-white-20 text-white">-</span>
          </div>
          <p class="pms-text-11px pms-text-slate-300 m-0 pms-mt-0-5" id="odm-subtitle">-</p>
        </div>
      </div>
      <button type="button" onclick="closeOrderDetailsModal()" class="pms-w-8 pms-h-8 rounded-pill pms-bg-white-15 pms-hover-bg-white-25 text-white d-flex align-items-center justify-content-center pms-text-lg pms-cursor-pointer">&times;</button>
    </div>

    <div class="p-3 pms-sm-p-5 overflow-y-auto pms-space-y-4 pms-text-xs pms-bg-slate-50-70" id="odm-body">
      <div class="text-center pms-py-8 pms-text-slate-400 fw-semibold">Loading order details...</div>
    </div>

    <div class="pms-px-5 pms-py-3 bg-white border-top pms-border-slate-200 d-flex align-items-center justify-content-between flex-wrap gap-2 flex-shrink-0">
      <button type="button" onclick="closeOrderDetailsModal()" class="pms-h-9 px-3 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 fw-bold pms-text-xs pms-cursor-pointer">Close</button>
      <div class="d-flex align-items-center gap-2">
        <button type="button" id="odm-btn-edit-guest" class="pms-h-9 pms-px-3-5 rounded-3 pms-bg-amber-50 pms-hover-bg-amber-100 pms-text-amber-800 border pms-border-amber-200 fw-bold pms-text-xs d-inline-flex align-items-center pms-gap-1-5 pms-cursor-pointer">
          <i class="fa-solid fa-pen-to-square"></i> Edit Guest / GST
        </button>
        <button type="button" id="odm-btn-kot" class="pms-h-9 pms-px-3-5 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white fw-bold pms-text-xs d-inline-flex align-items-center pms-gap-1-5 pms-cursor-pointer">
          <i class="fa-solid fa-print"></i> Print KOT
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Edit Guest Name & GST Modal -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center pms-p-3 pms-sm-p-4 d-none" id="edit-order-guest-modal" onclick="if(event.target===this) closeEditOrderGuestModal()">
  <div class="bg-white rounded-4 shadow-lg border pms-border-slate-200-80 w-100 pms-max-w-md overflow-hidden d-flex flex-column">
    <div class="pms-bg-indigo-900 text-white pms-px-5 pms-py-3-5 d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center pms-gap-2-5 pms-min-w-0">
        <span class="pms-w-8 pms-h-8 rounded-3 pms-bg-white-15 d-flex align-items-center justify-content-center pms-text-sm flex-shrink-0">
          <i class="fa-solid fa-user-pen"></i>
        </span>
        <div class="pms-min-w-0">
          <h3 class="pms-text-sm fw-bolder m-0 text-truncate">Edit Guest &amp; GST Details</h3>
          <p class="pms-text-11px pms-text-indigo-200 m-0 pms-mt-0-5 font-monospace" id="eog-order-number-label">-</p>
        </div>
      </div>
      <button type="button" onclick="closeEditOrderGuestModal()" class="pms-w-8 pms-h-8 rounded-pill pms-bg-white-15 pms-hover-bg-white-25 text-white d-flex align-items-center justify-content-center pms-text-lg pms-cursor-pointer border-0">&times;</button>
    </div>

    <form id="edit-order-guest-form" onsubmit="submitEditOrderGuestForm(event)" class="pms-p-5 pms-space-y-3-5 pms-bg-slate-50-70">
      <input type="hidden" id="eog-order-id" value="">

      <div>
        <label for="eog-customer-name" class="d-block pms-text-10-5px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">
          Guest / Customer Name <span class="pms-text-slate-400 fw-semibold pms-normal-case">(Optional)</span>
        </label>
        <input type="text" id="eog-customer-name" maxlength="150" placeholder="Enter Guest / Customer Name" class="w-100 pms-h-10 pms-px-3 pms-text-xs fw-bold rounded-3 border pms-border-slate-300 bg-white pms-text-slate-900 pms-focus-border-indigo-500 pms-outline-none">
      </div>

      <div>
        <label for="eog-company-name" class="d-block pms-text-10-5px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">
          Company / Business Name <span class="pms-text-slate-400 fw-semibold pms-normal-case">(Optional)</span>
        </label>
        <input type="text" id="eog-company-name" maxlength="150" placeholder="e.g. ABC Enterprises Pvt Ltd" class="w-100 pms-h-10 pms-px-3 pms-text-xs fw-semibold rounded-3 border pms-border-slate-300 bg-white pms-text-slate-900 pms-focus-border-indigo-500 pms-outline-none">
      </div>

      <div>
        <label for="eog-customer-gstin" class="d-block pms-text-10-5px fw-bolder pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">
          Customer GSTIN <span class="pms-text-slate-400 fw-semibold pms-normal-case">(Optional)</span>
        </label>
        <input type="text" id="eog-customer-gstin" maxlength="30" oninput="this.value = this.value.toUpperCase()" placeholder="e.g. 19ABCDE1234F1Z5" class="w-100 pms-h-10 pms-px-3 pms-text-xs font-monospace fw-bold text-uppercase rounded-3 border pms-border-slate-300 bg-white pms-text-slate-900 pms-focus-border-indigo-500 pms-outline-none">
      </div>

      <div class="pt-2 border-top pms-border-slate-200 d-flex align-items-center justify-content-end gap-2">
        <button type="button" onclick="closeEditOrderGuestModal()" class="pms-h-9 px-3 rounded-3 border pms-border-slate-300 bg-white pms-hover-bg-slate-100 pms-text-slate-700 fw-bold pms-text-xs pms-cursor-pointer">
          Cancel
        </button>
        <button type="submit" id="eog-submit-btn" class="pms-h-9 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white fw-bold pms-text-xs d-inline-flex align-items-center pms-gap-1-5 pms-cursor-pointer shadow-sm">
          <i class="fa-solid fa-check"></i> Save Details
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
  // 1. Order Status Updating
  async function updateOrderStatus(orderId, newStatus) {
    try {
      const url = "{{ url('pos/orders') }}/" + orderId + "/status";
      const res = await fetch(url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ status: newStatus })
      });

      const data = await res.json();
      if (res.ok && data.success) {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: data.message || 'Order status updated',
            showConfirmButton: false,
            timer: 2000
          });
        } else if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(data.message || 'Order status updated', 'success');
        } else {
          alert(data.message || 'Order status updated');
        }
      } else {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'error',
            title: 'Update Failed',
            text: data.message || 'Failed to update order status.'
          });
        } else {
          alert(data.message || 'Error updating order status.');
        }
      }
    } catch(e) {
      console.error('Error updating order status:', e);
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'error',
          title: 'Update Error',
          text: 'Network or server error while updating status.'
        });
      } else {
        alert('Error updating order status.');
      }
    }
  }

  // 2. Order Details Modal (View Button)
  function closeOrderDetailsModal() {
    document.getElementById('order-details-modal')?.classList.add('d-none');
  }

  async function openOrderDetailsModal(orderId) {
    const modal = document.getElementById('order-details-modal');
    const body = document.getElementById('odm-body');
    if (!modal || !body) return;

    document.getElementById('odm-title').textContent = 'Loading...';
    document.getElementById('odm-badge').textContent = '-';
    document.getElementById('odm-subtitle').textContent = '';
    body.innerHTML = '<div class="text-center pms-py-8 pms-text-slate-400 fw-semibold"><i class="fa-solid fa-spinner fa-spin pms-mr-1-5"></i> Loading order details...</div>';
    modal.classList.remove('d-none');

    try {
      const res = await fetch(`{{ url('pos/orders') }}/${orderId}`, { headers: { 'Accept': 'application/json' } });
      const data = await res.json();
      if (!data.success || !data.order) {
        body.innerHTML = '<div class="text-center pms-py-8 pms-text-rose-600 fw-bold">Failed to load order details.</div>';
        return;
      }

      const o = data.order;
      const isKot = (o.is_kot === true || o.is_kot === 1);
      const isCancelled = String(o.status || '').toLowerCase() === 'cancelled';
      const createdAt = o.created_at ? new Date(o.created_at).toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '-';

      let cancelReasonText = '';
      if (isCancelled && o.special_instructions) {
        const m = o.special_instructions.match(/\[Deleted KOT Reason:\s*([^\]]+)\]/i);
        cancelReasonText = m ? m[1].trim() : o.special_instructions;
      }

      let dest = o.order_type || '-';
      if (o.order_type === 'Room Dining') {
        dest = 'Room ' + (o.room_number || (o.room ? o.room.room_number : '-'));
      } else if (o.order_type === 'Table Dine-in') {
        dest = (o.table_number || 'Table') + (o.room_number ? ` (Folio Room ${o.room_number})` : '');
      } else if (o.order_type === 'Takeaway') {
        dest = 'Takeaway' + (o.table_number ? ` (${o.table_number})` : '');
      }

      document.getElementById('odm-title').textContent = o.order_number || ('Order #' + o.id);
      const badgeEl = document.getElementById('odm-badge');
      badgeEl.textContent = isCancelled ? (isKot ? 'Cancelled KOT' : 'Cancelled') : (isKot ? `KOT #${o.kot_sequence || 1}` : 'Final Bill');
      badgeEl.className = isCancelled
        ? 'px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bolder pms-bg-rose-500 text-white text-uppercase'
        : 'px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bolder pms-bg-indigo-500 text-white text-uppercase';
      document.getElementById('odm-subtitle').textContent = `${dest} • ${createdAt}`;

      const odmEditBtn = document.getElementById('odm-btn-edit-guest');
      if (odmEditBtn) {
        odmEditBtn.style.display = isCancelled ? 'none' : '';
        odmEditBtn.onclick = () => {
          closeOrderDetailsModal();
          openEditOrderGuestModal(o.id, null, o);
        };
      }
      const odmPrintBtn = document.getElementById('odm-btn-kot');
      if (odmPrintBtn) {
        odmPrintBtn.style.display = isCancelled ? 'none' : '';
        odmPrintBtn.innerHTML = isKot ? '<i class="fa-solid fa-print"></i> Print KOT' : '<i class="fa-solid fa-print"></i> Print Bill';
        odmPrintBtn.onclick = () => { closeOrderDetailsModal(); reprintOrderKot(o.id, isKot ? 'kitchen' : 'guest'); };
      }

      const fmt = n => Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      const tRate = Number(o.tax_percentage || 5);
      const hRate = (tRate / 2).toFixed(2).replace(/\.00$/, '');
      const cgstAmt = Math.round((Number(o.tax_amount || 0) / 2) * 100) / 100;
      const sgstAmt = cgstAmt;

      const billingText = isKot
        ? (o.payment_status === 'Settled' ? 'Settled in Bill' : 'Running KOT')
        : (o.billing_type || 'Cash Paid');

      let itemsRows = '';
      (o.items || []).forEach(it => {
        const q = Number(it.quantity || 1);
        const rate = Number(it.unit_price || 0);
        const line = Number(it.line_total || (q * rate));
        itemsRows += `
          <tr class="border-bottom pms-border-slate-100">
            <td class="py-2 pms-px-3">
              <div class="fw-bold pms-text-slate-800">${escapeHtml(it.item_name)}</div>
              ${it.instructions ? `<div class="pms-text-10px pms-text-slate-500 fst-italic">${escapeHtml(it.instructions)}</div>` : ''}
            </td>
            <td class="py-2 pms-px-3 text-center font-monospace fw-bold pms-text-indigo-700">${q}</td>
            <td class="py-2 pms-px-3 text-end font-monospace pms-text-slate-600">${isKot ? '-' : '₹ ' + fmt(rate)}</td>
            <td class="py-2 pms-px-3 text-end font-monospace fw-bold pms-text-slate-900">${isKot ? '-' : '₹ ' + fmt(line)}</td>
          </tr>`;
      });

      body.innerHTML = `
        ${isCancelled ? `
        <div class="pms-bg-rose-50 border pms-border-rose-300 rounded-3 pms-p-3 d-flex align-items-start pms-gap-2-5 pms-text-rose-900">
          <i class="fa-solid fa-ban pms-text-rose-600 pms-mt-0-5 pms-text-sm"></i>
          <div>
            <div class="pms-text-xs fw-bolder text-uppercase pms-tracking-wide pms-text-rose-800">${isKot ? 'KOT Cancelled / Deleted' : 'Order Cancelled'}</div>
            <div class="pms-text-xs fw-semibold pms-text-rose-700 pms-mt-0-5">
              Cancel Reason: ${escapeHtml(cancelReasonText || 'No remarks recorded')}
            </div>
          </div>
        </div>` : ''}

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
          <div class="bg-white border pms-border-slate-200-80 rounded-3 pms-p-3 pms-space-y-1-5">
            <div class="pms-text-10px fw-bolder text-uppercase pms-text-slate-400">Guest &amp; Destination</div>
            <div><span class="pms-text-slate-500">Guest:</span> <strong class="pms-text-slate-900">${escapeHtml(o.customer_name || 'Walk-in Guest')}</strong></div>
            ${o.company_name ? `<div><span class="pms-text-slate-500">Company:</span> <strong class="pms-text-indigo-700">${escapeHtml(o.company_name)}</strong></div>` : ''}
            ${o.customer_phone ? `<div><span class="pms-text-slate-500">Phone:</span> <span class="font-monospace fw-semibold">${escapeHtml(o.customer_phone)}</span></div>` : ''}
            ${o.customer_gstin ? `<div><span class="pms-text-slate-500">GSTIN:</span> <span class="font-monospace fw-bold pms-text-amber-700">${escapeHtml(o.customer_gstin)}</span></div>` : ''}
            <div><span class="pms-text-slate-500">Destination:</span> <strong class="pms-text-indigo-700">${escapeHtml(dest)}</strong></div>
          </div>

          <div class="bg-white border pms-border-slate-200-80 rounded-3 pms-p-3 pms-space-y-1-5">
            <div class="pms-text-10px fw-bolder text-uppercase pms-text-slate-400">Billing &amp; Status</div>
            <div><span class="pms-text-slate-500">Billing Mode:</span> <strong class="pms-text-slate-900">${escapeHtml(isCancelled ? 'Cancelled' : billingText)}</strong></div>
            <div><span class="pms-text-slate-500">Payment Status:</span> <span class="fw-bold ${isCancelled ? 'pms-text-rose-700' : 'pms-text-emerald-700'}">${escapeHtml(o.payment_status || '-')}</span></div>
            ${o.room_number ? `<div><span class="pms-text-slate-500">Room Folio:</span> <span class="fw-bold pms-text-indigo-700">Room ${escapeHtml(o.room_number)}</span></div>` : ''}
            ${o.parent_order ? `<div><span class="pms-text-slate-500">Settled In:</span> <span class="font-monospace fw-bold pms-text-indigo-700">${escapeHtml(o.parent_order.order_number)}</span></div>` : ''}
          </div>
        </div>

        <div class="bg-white border pms-border-slate-200-80 rounded-3 overflow-hidden">
          <div class="pms-px-3 py-2 pms-bg-slate-50 border-bottom pms-border-slate-200 pms-text-10px fw-bolder text-uppercase pms-text-slate-500">Items Ordered</div>
          <table class="w-100 pms-border-collapse pms-text-xs">
            <thead>
              <tr class="border-bottom pms-border-slate-200 pms-text-10px text-uppercase pms-text-slate-400">
                <th class="py-2 pms-px-3 text-start">Item</th>
                <th class="py-2 pms-px-3 text-center">Qty</th>
                <th class="py-2 pms-px-3 text-end">Rate</th>
                <th class="py-2 pms-px-3 text-end">Amount</th>
              </tr>
            </thead>
            <tbody>${itemsRows || '<tr><td colspan="4" class="py-3 text-center pms-text-slate-400">No items</td></tr>'}</tbody>
          </table>
        </div>

        ${!isKot ? `
        <div class="bg-white border pms-border-slate-200-80 rounded-3 pms-p-3 pms-space-y-1">
          <div class="d-flex justify-content-between"><span class="pms-text-slate-500">Subtotal</span><span class="font-monospace fw-semibold">₹ ${fmt(o.subtotal)}</span></div>
          ${Number(o.discount_amount || 0) > 0 ? `<div class="d-flex justify-content-between pms-text-rose-700 fw-bold"><span>Discount</span><span class="font-monospace">- ₹ ${fmt(o.discount_amount)}</span></div>` : ''}
          ${Number(o.tax_amount || 0) > 0 ? `
            <div class="d-flex justify-content-between pms-text-slate-600"><span>CGST (${hRate}%)</span><span class="font-monospace">₹ ${fmt(cgstAmt)}</span></div>
            <div class="d-flex justify-content-between pms-text-slate-600"><span>SGST (${hRate}%)</span><span class="font-monospace">₹ ${fmt(sgstAmt)}</span></div>
          ` : ''}
          <div class="d-flex justify-content-between pt-2 mt-1 border-top pms-border-dashed pms-border-slate-200 pms-text-sm fw-bolder pms-text-slate-900">
            <span>Total Bill</span>
            <span class="font-monospace">₹ ${fmt(o.total_amount)}</span>
          </div>
        </div>` : `
        <div class="${isCancelled ? 'pms-bg-rose-50 pms-border-rose-200 pms-text-rose-800' : 'pms-bg-amber-50 pms-border-amber-200 pms-text-amber-800'} border rounded-3 pms-p-3 fw-bold text-center">
          ${isCancelled ? 'Cancelled KOT &bull; Removed from Table / Room session and excluded from billing.' : 'Running / Linked KOT &bull; Item rates and GST are calculated on the Final Bill.'}
        </div>`}

        ${o.special_instructions ? `
        <div class="bg-white border pms-border-slate-200-80 rounded-3 pms-p-3">
          <div class="pms-text-10px fw-bolder text-uppercase pms-text-slate-400 mb-1">Instructions / Remarks</div>
          <div class="pms-text-slate-700 fw-medium">${escapeHtml(o.special_instructions)}</div>
        </div>` : ''}
      `;
    } catch (e) {
      body.innerHTML = '<div class="text-center pms-py-8 pms-text-rose-600 fw-bold">Network error while loading order details.</div>';
    }
  }

  // 3. KOT Ticket Retrieval & Modal
  async function reprintOrderKot(orderId, mode = 'both') {
    try {
      const url = "{{ url('pos/orders') }}/" + orderId;
      const res = await fetch(url, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      if (data.success && data.order) {
        showKotModal(data.order, mode);
        if (mode === 'guest' || mode === 'kitchen') {
          printThermalTicket(mode);
        }
      } else {
        alert(data.message || 'Unable to retrieve KOT.');
      }
    } catch(e) {
      alert('Unable to retrieve KOT.');
    }
  }

  let activeKotOrder = null;

  function showKotModal(order, previewMode = 'both') {
    activeKotOrder = order;
    const createdAt = order.created_at ? new Date(order.created_at) : new Date();
    const pad2 = n => String(n).padStart(2, '0');
    const dateTimeStr = `${pad2(createdAt.getDate())}-${pad2(createdAt.getMonth() + 1)}-${createdAt.getFullYear()} ${createdAt.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`;
    
    let destLabel = 'Table \\ Room :';
    let dest = order.order_type;
    if (order.order_type === 'Room Dining') {
      dest = 'Room ' + (order.room_number || (order.room ? order.room.room_number : ''));
    } else if (order.order_type === 'Table Dine-in') {
      dest = (order.table_number || 'Table') + (order.room_number ? ' (Room ' + order.room_number + ')' : '');
    } else if (order.order_type === 'Takeaway') {
      if (order.table_id && order.table_number) {
        dest = order.table_number;
      } else {
        const rawTbl = String(order.table_number || '').trim();
        const rawNote = String(order.takeaway_note || '').trim()
          || (/^Takeaway:\s*/i.test(rawTbl) ? rawTbl.replace(/^Takeaway:\s*/i, '').trim() : '');
        if (rawNote) {
          destLabel = 'Note :';
          dest = rawNote;
        } else {
          destLabel = 'Takeaway / Walk-in Note';
          dest = '';
        }
      }
    }

    const guestName = order.customer_name || 'Guest';
    const billingType = order.billing_type || 'Cash Paid';
    const grandTotalFmt = Number(order.total_amount).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const notesStr = order.special_instructions ? `Instructions: ${order.special_instructions}` : 'Instructions: None';

    let guestItemsHtml = '';
    let kitchenItemsHtml = '';
    let totQty = 0;
    const isKot = (order.is_kot === true || order.is_kot === 1);

    (order.items || []).forEach(it => {
      const q = parseInt(it.quantity, 10);
      totQty += q;
      const lineTotal = Number(it.line_total || (it.unit_price * q)).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      
      if (isKot) {
        guestItemsHtml += `
          <tr>
            <td class="py-1">
              <div class="fw-bold pms-text-slate-900">${escapeHtml(it.item_name)}</div>
              ${it.instructions ? `<div class="pms-text-9-5px fst-italic pms-text-slate-500">${escapeHtml(it.instructions)}</div>` : ''}
            </td>
            <td class="text-center fw-bold font-monospace py-1">${q}</td>
          </tr>
        `;
      }

      kitchenItemsHtml += `
        <tr>
          <td class="py-1">
            <div class="fw-bold pms-text-slate-900">${escapeHtml(it.item_name)}</div>
            ${it.instructions ? `<div class="pms-text-10px fw-bold pms-text-rose-700 pms-bg-rose-50 px-1 rounded-1 d-inline-block pms-mt-0-5">Note: ${escapeHtml(it.instructions)}</div>` : ''}
          </td>
          <td class="text-center fw-bolder pms-text-xs font-monospace py-1 pms-text-slate-900">${q}</td>
        </tr>
      `;
    });

    // Populate Guest Ticket
    document.getElementById('kot-guest-order-num').innerHTML = `<strong>${isKot ? 'KOT' : 'BILL'}: ${order.order_number || 'POS'}</strong>`;
    document.getElementById('kot-guest-time').textContent = `Date: ${dateTimeStr}`;
    const guestDestLblEl = document.getElementById('kot-guest-dest-label');
    if (guestDestLblEl) guestDestLblEl.textContent = destLabel;
    document.getElementById('kot-guest-dest').textContent = dest;
    document.getElementById('kot-guest-name').textContent = guestName;
    const guestBillingEl = document.getElementById('kot-guest-billing');
    if (guestBillingEl) guestBillingEl.textContent = billingType;

    // Show/hide GSTIN (auto-fallback to company GSTIN if present)
    const gstinRow = document.getElementById('row-kot-guest-gstin');
    const gstinSpan = document.getElementById('kot-guest-gstin');
    const resolvedGstin = order.customer_gstin || order.company_gstin || order.company?.gstin || order.booking?.company?.gstin || order.booking?.company_gst || '';
    if (gstinRow && gstinSpan) {
      if (resolvedGstin) {
        gstinRow.style.display = 'block';
        gstinSpan.textContent = resolvedGstin;
      } else {
        gstinRow.style.display = 'none';
      }
    }

    const primaryTableWrap = document.getElementById('kot-guest-primary-table-wrap');
    const foodItemsSec = document.getElementById('kot-guest-food-items-section');
    const foodItemsTbody = document.getElementById('kot-guest-food-items-tbody');

    const billItems = (Array.isArray(order.items) && order.items.length > 0)
      ? order.items
      : (Array.isArray(order.kot_orders) ? order.kot_orders.flatMap(k => k.items || []) : []);

    const col1 = document.getElementById('kot-guest-col-1');
    const col2 = document.getElementById('kot-guest-col-2');
    const totLbl = document.getElementById('kot-guest-total-label');
    if (col1) col1.textContent = 'Item(s)';
    if (col2) col2.textContent = 'Qty';
    if (totLbl) totLbl.textContent = 'Total Qty';

    document.getElementById('kot-guest-items-table').innerHTML = guestItemsHtml;

    if (!isKot && billItems.length > 0 && foodItemsSec && foodItemsTbody) {
      if (primaryTableWrap) primaryTableWrap.style.display = 'none';
      totQty = billItems.reduce((sum, it) => sum + parseInt(it.quantity || 1, 10), 0);
      foodItemsTbody.innerHTML = billItems.map(it => {
        const q = parseInt(it.quantity || 1, 10);
        const rate = Number(it.unit_price ?? it.price ?? 0);
        const lineAmt = Number(it.line_total ?? (rate * q));
        return `
          <tr>
            <td class="pms-py-0-5 fw-semibold pms-text-slate-900">
              ${escapeHtml(it.item_name)}
              ${it.instructions ? `<div class="pms-text-9px fst-italic pms-text-slate-500">${escapeHtml(it.instructions)}</div>` : ''}
            </td>
            <td class="pms-py-0-5 text-center font-monospace">${q}</td>
            <td class="pms-py-0-5 text-end font-monospace">${rate.toFixed(0)}</td>
            <td class="pms-py-0-5 text-end font-monospace fw-bold">${lineAmt.toFixed(0)}</td>
          </tr>
        `;
      }).join('');
      foodItemsSec.classList.remove('d-none');
      foodItemsSec.style.display = 'block';
    } else {
      if (primaryTableWrap) primaryTableWrap.style.display = 'block';
      if (foodItemsTbody) foodItemsTbody.innerHTML = '';
      if (foodItemsSec) {
        foodItemsSec.classList.add('d-none');
        foodItemsSec.style.display = 'none';
      }
    }

    document.getElementById('kot-guest-total-qty').textContent = totQty;
    document.getElementById('kot-guest-grand-total').textContent = Math.round(Number(order.total_amount || 0)).toLocaleString('en-IN');
    document.getElementById('kot-guest-notes-line').textContent = notesStr;

    const compRow = document.getElementById('row-kot-guest-company');
    const compSpan = document.getElementById('kot-guest-company');
    if (compRow && compSpan) {
      if (!isKot && order.company_name) {
        compSpan.textContent = order.company_name;
        compRow.style.display = 'block';
      } else {
        compRow.style.display = 'none';
      }
    }

    // KOT ticket: Hide rates, taxes, grand totals
    const amountHeader = document.getElementById('kot-guest-amount-header');
    const dividerTax = document.getElementById('divider-kot-guest-tax');
    const taxBreakdownRow = document.getElementById('kot-guest-tax-breakdown');
    const dividerTotal = document.getElementById('divider-kot-guest-total');
    const wrapGrandTotal = document.getElementById('wrap-kot-guest-grand-total');
    const kotUnsettledNote = document.getElementById('kot-guest-unsettled-note');

    if (isKot) {
      if (amountHeader) amountHeader.style.display = 'none';
      if (dividerTax) dividerTax.style.display = 'none';
      if (taxBreakdownRow) taxBreakdownRow.style.display = 'none';
      if (dividerTotal) dividerTotal.style.display = 'none';
      if (wrapGrandTotal) wrapGrandTotal.style.display = 'none';
      if (kotUnsettledNote) kotUnsettledNote.style.display = 'block';
    } else {
      if (amountHeader) amountHeader.style.display = 'table-cell';
      if (dividerTax) dividerTax.style.display = 'block';
      if (taxBreakdownRow) taxBreakdownRow.style.display = 'block';
      if (dividerTotal) dividerTotal.style.display = 'block';
      if (wrapGrandTotal) wrapGrandTotal.style.display = 'inline';
      if (kotUnsettledNote) kotUnsettledNote.style.display = 'none';

      // Tax breakdown for food bill (CGST 2.5% + SGST 2.5%)
      const taxAmt = Math.round(Number(order.tax_amount || 0));
      const taxRate = parseFloat(order.tax_percentage || 5);
      const halfRate = taxRate / 2;
      const cgstAmt = Math.round((taxAmt / 2) * 100) / 100;
      const sgstAmt = cgstAmt;
      const subtotalRounded = Math.round(Number(order.subtotal || (Number(order.total_amount) - taxAmt)));
      const subtotalFmt = subtotalRounded.toLocaleString('en-IN');
      const fmtKotHalf = v => Number.isInteger(v) ? v.toLocaleString('en-IN') : v.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      const cgstFmt = fmtKotHalf(cgstAmt);
      const sgstFmt = fmtKotHalf(sgstAmt);

      const privRow = document.getElementById('row-kot-guest-privilege');
      const privSpan = document.getElementById('kot-guest-privilege');
      if (privRow && privSpan) {
        if (order.privilege_card_no) {
          privSpan.textContent = order.privilege_card_no;
          privRow.style.display = 'block';
        } else {
          privRow.style.display = 'none';
        }
      }

      if (document.getElementById('kot-guest-subtotal')) document.getElementById('kot-guest-subtotal').textContent = subtotalFmt;

      const discAmt = Math.round(Number(order.discount_amount || 0));
      const rowKotDisc = document.getElementById('row-kot-guest-discount');
      if (rowKotDisc) {
        if (discAmt > 0) {
          rowKotDisc.classList.remove('d-none');
          rowKotDisc.style.display = 'flex';
          const dLabel = order.discount_type === 'amount' ? `₹${discAmt.toLocaleString('en-IN')}` : `${Number(order.discount_percentage || 0)}%`;
          if (document.getElementById('kot-guest-discount-rate')) document.getElementById('kot-guest-discount-rate').textContent = dLabel;
          if (document.getElementById('kot-guest-discount-amount')) document.getElementById('kot-guest-discount-amount').textContent = discAmt.toLocaleString('en-IN');
        } else {
          rowKotDisc.classList.add('d-none');
          rowKotDisc.style.display = 'none';
        }
      }

      const univDiscAmt = Math.round(Number(order.universal_discount_amount || 0));
      const rowKotUnivDisc = document.getElementById('row-kot-guest-universal-discount');
      if (rowKotUnivDisc) {
        if (univDiscAmt > 0) {
          rowKotUnivDisc.classList.remove('d-none');
          rowKotUnivDisc.style.display = 'flex';
          const uLabel = (order.universal_discount_type === 'percentage' && Number(order.universal_discount_value || 0) > 0)
            ? `${Number(order.universal_discount_value)}%`
            : `₹${univDiscAmt.toLocaleString('en-IN')}`;
          if (document.getElementById('kot-guest-universal-discount-rate')) document.getElementById('kot-guest-universal-discount-rate').textContent = uLabel;
          if (document.getElementById('kot-guest-universal-discount-amount')) document.getElementById('kot-guest-universal-discount-amount').textContent = univDiscAmt.toLocaleString('en-IN');
        } else {
          rowKotUnivDisc.classList.add('d-none');
          rowKotUnivDisc.style.display = 'none';
        }
      }
      if (document.getElementById('kot-guest-cgst-rate')) document.getElementById('kot-guest-cgst-rate').textContent = (halfRate % 1 === 0 ? halfRate.toString() : halfRate.toFixed(1));
      if (document.getElementById('kot-guest-sgst-rate')) document.getElementById('kot-guest-sgst-rate').textContent = (halfRate % 1 === 0 ? halfRate.toString() : halfRate.toFixed(1));
      if (document.getElementById('kot-guest-cgst-amount')) document.getElementById('kot-guest-cgst-amount').textContent = cgstFmt;
      if (document.getElementById('kot-guest-sgst-amount')) document.getElementById('kot-guest-sgst-amount').textContent = sgstFmt;
      if (document.getElementById('kot-guest-grand-total')) document.getElementById('kot-guest-grand-total').textContent = Math.round(Number(order.total_amount || 0)).toLocaleString('en-IN');
    }

    // Populate Kitchen Ticket (Only quantities, no amount)
    document.getElementById('kot-kitchen-order-num').innerHTML = `<strong>${isKot ? 'KOT' : 'BILL'}: ${order.order_number || 'POS'}</strong>`;
    document.getElementById('kot-kitchen-time').textContent = `Date: ${dateTimeStr}`;
    const kitchenDestLblEl = document.getElementById('kot-kitchen-dest-label');
    if (kitchenDestLblEl) kitchenDestLblEl.textContent = destLabel;
    document.getElementById('kot-kitchen-dest').textContent = dest;
    document.getElementById('kot-kitchen-name').textContent = guestName;
    const kbBillingEl = document.getElementById('kot-kitchen-billing');
    if (kbBillingEl) kbBillingEl.textContent = billingType;
    document.getElementById('kot-kitchen-items-table').innerHTML = kitchenItemsHtml;
    document.getElementById('kot-kitchen-total-qty').textContent = totQty;
    document.getElementById('kot-kitchen-notes-line').textContent = notesStr;

    const tabGuest = document.getElementById('tab-kot-guest');
    const tabKitchen = document.getElementById('tab-kot-kitchen');
    const printBtn = document.getElementById('btn-kot-modal-print');
    if (isKot) {
      if (tabGuest) tabGuest.style.display = 'none';
      if (tabKitchen) tabKitchen.style.display = 'inline-block';
      if (printBtn) {
        printBtn.innerHTML = '<i class="fa-solid fa-kitchen-set"></i> Kitchen Copy';
        printBtn.setAttribute('onclick', "printThermalTicket('kitchen')");
      }
      switchKotPreview('kitchen');
    } else {
      if (tabGuest) tabGuest.style.display = 'inline-block';
      if (tabKitchen) tabKitchen.style.display = 'none';
      if (printBtn) {
        printBtn.innerHTML = '<i class="fa-solid fa-receipt"></i> Guest Copy';
        printBtn.setAttribute('onclick', "printThermalTicket('guest')");
      }
      switchKotPreview('guest');
    }

    const m = document.getElementById('kot-modal');
    if (m) {
      m.classList.remove('d-none');
      m.style.display = 'flex';
    }
  }

  function switchKotPreview(mode) {
    const tGuest = document.getElementById('kot-ticket-guest');
    const tKitchen = document.getElementById('kot-ticket-kitchen');
    const strip = document.getElementById('kot-tear-strip');
    const bBoth = document.getElementById('tab-kot-both');
    const bGuest = document.getElementById('tab-kot-guest');
    const bKitchen = document.getElementById('tab-kot-kitchen');

    [bBoth, bGuest, bKitchen].forEach(b => {
      if (b) b.className = 'pms-px-2-5 py-1 rounded-1 pms-text-11px fw-bold pms-text-slate-600 pms-hover-text-slate-900 pms-cursor-pointer pms-transition-all';
    });

    if (mode === 'guest') {
      if (tGuest) tGuest.style.display = 'block';
      if (tKitchen) tKitchen.style.display = 'none';
      if (strip) strip.style.display = 'none';
      if (bGuest) bGuest.className = 'pms-px-2-5 py-1 rounded-1 pms-text-11px fw-bold pms-bg-indigo-600 text-white shadow-sm pms-cursor-pointer pms-transition-all';
    } else if (mode === 'kitchen') {
      if (tGuest) tGuest.style.display = 'none';
      if (tKitchen) tKitchen.style.display = 'block';
      if (strip) strip.style.display = 'none';
      if (bKitchen) bKitchen.className = 'pms-px-2-5 py-1 rounded-1 pms-text-11px fw-bold pms-bg-indigo-600 text-white shadow-sm pms-cursor-pointer pms-transition-all';
    } else {
      // both
      if (tGuest) tGuest.style.display = 'block';
      if (tKitchen) tKitchen.style.display = 'block';
      if (strip) strip.style.display = 'block';
      if (bBoth) bBoth.className = 'pms-px-2-5 py-1 rounded-1 pms-text-11px fw-bold pms-bg-indigo-600 text-white shadow-sm pms-cursor-pointer pms-transition-all';
    }
  }

  function closeKotModal() {
    const m = document.getElementById('kot-modal');
    if (m) {
      m.classList.add('d-none');
      m.style.display = 'none';
    }
  }

  function printThermalTicket(mode = 'both') {
    const tGuest = document.getElementById('kot-ticket-guest');
    const tKitchen = document.getElementById('kot-ticket-kitchen');
    if (!tGuest || !tKitchen) return;

    if (window.__posPrintTimer) {
      clearTimeout(window.__posPrintTimer);
      window.__posPrintTimer = null;
    }
    document.querySelectorAll('iframe.pos-kot-print-frame, #kot-print-frame').forEach(el => el.remove());

    const isKotOrder = activeKotOrder && (activeKotOrder.is_kot === true || activeKotOrder.is_kot === 1);
    let jobs = [];
    if (mode === 'kitchen' || isKotOrder) {
      // KOT prints 1 copy
      jobs = [tKitchen.outerHTML];
    } else {
      // Bill prints as 2 completely separate single-copy jobs so thermal printer cuts each copy cleanly
      jobs = [tGuest.outerHTML, tGuest.outerHTML];
    }

    const thermalCss = `
      @page { size: 80mm auto; margin: 2mm 0 4mm 0; }
      body { font-family: Arial, Helvetica, sans-serif; padding: 4px 12px !important; font-size: 11px; color: #000; margin: 0 auto !important; width: 100%; max-width: 80mm; box-sizing: border-box; background: #fff; }
      * { color: #000 !important; background: transparent !important; border-color: #000 !important; box-sizing: border-box; }
      .kot-ticket-slip { width: 100% !important; max-width: 100% !important; margin: 0 auto !important; page-break-inside: avoid; border: none !important; padding: 0 !important; overflow-wrap: break-word; word-break: break-word; }
      h3 { text-align: center; margin: 0 0 2px; font-size: 13.5px; font-weight: 700; text-transform: uppercase; }
      .divider-line { border-bottom: 1px dashed #000; margin: 5px 0; }
      table { width: 100%; border-collapse: collapse; margin: 4px 0; font-size: 11px; }
      th, td { padding: 2.5px 0; vertical-align: top; }
      th { border-bottom: 1px dashed #000; font-weight: 700; }
      .text-center { text-align: center; }
      .text-end { text-align: right; }
      .fw-bold, .fw-bolder { font-weight: 700; }
      .font-monospace { font-family: monospace; }
      .d-flex { display: flex; }
      .justify-content-between { justify-content: space-between; }
      .d-none { display: none !important; }
      .leading-tight, .lh-sm { line-height: 1.3; }
      .text-uppercase { text-transform: uppercase; }
      .pms-space-y-0-5 > * + * { margin-top: 2px; }
      .pms-space-y-1 > * + * { margin-top: 4px; }
      .pms-w-10 { width: 40px; } .pms-w-14 { width: 56px; } .pms-w-16 { width: 64px; } .pms-w-20 { width: 80px; }
      .pms-text-10px { font-size: 10px; } .pms-text-10-5px { font-size: 10.5px; } .pms-text-11px { font-size: 11px; } .pms-text-xs { font-size: 12px; }
      .print-cut-line { text-align: center; font-size: 9.5px; margin: 10px 0; page-break-after: always; padding: 6px 0; border-top: 1px dashed #000; border-bottom: 1px dashed #000; }
      .page-break { display: block; page-break-after: always !important; break-after: page !important; height: 0; margin: 0; padding: 0; border: none; }
    `;

    const printRunId = Date.now();
    const runJob = (idx) => {
      if (idx >= jobs.length) return;

      const iframe = document.createElement('iframe');
      iframe.id = `kot-print-frame-${printRunId}-${idx}`;
      iframe.className = 'pos-kot-print-frame';
      iframe.style.position = 'fixed';
      iframe.style.right = '0';
      iframe.style.bottom = '0';
      iframe.style.width = '0';
      iframe.style.height = '0';
      iframe.style.border = '0';
      document.body.appendChild(iframe);

      const doc = iframe.contentWindow.document;
      doc.open();
      doc.write('<!DOCTYPE html><html><' + 'head><title>Thermal Ticket Copy ' + (idx + 1) + '</title><style>');
      doc.write(thermalCss);
      doc.write('</' + 'style></' + 'head><' + 'body>');
      doc.write(jobs[idx]);
      doc.write('<div style="height:6mm;"></div></' + 'body></' + 'html>');
      doc.close();

      let advanced = false;
      let sawBeforePrint = false;
      const triggerNext = (viaFallback = false) => {
        if (advanced) return;
        advanced = true;
        try {
          if (iframe.contentWindow) {
            iframe.contentWindow.onbeforeprint = null;
            iframe.contentWindow.onafterprint = null;
          }
        } catch (_) {}
        setTimeout(() => { try { iframe.remove(); } catch (_) {} }, 300);
        if (idx + 1 < jobs.length) {
          // Wait between separate single-copy jobs so thermal printer finishes & cuts Copy 1 before Copy 2 starts
          const nextDelay = viaFallback ? 400 : 2200;
          window.__posPrintTimer = setTimeout(() => runJob(idx + 1), nextDelay);
        }
      };
      try {
        iframe.contentWindow.onbeforeprint = () => { sawBeforePrint = true; };
        iframe.contentWindow.onafterprint = () => triggerNext(false);
      } catch (_) {}

      setTimeout(() => {
        if (!iframe.contentWindow) return;
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
        // Firefox with print.always_print_silent=true often skips iframe afterprint/beforeprint
        if (/Firefox/i.test(navigator.userAgent)) {
          setTimeout(() => {
            if (!advanced && !sawBeforePrint) {
              triggerNext(true);
            }
          }, 2400);
        }
      }, 280);
    };

    runJob(0);
  }

  // 3. Switch KOT / RMF-RF Tab while keeping all upper filters
  function switchOrdersNatureTab(nature) {
    const natureInput = document.getElementById('pos-filter-nature');
    const form = document.getElementById('pos-orders-filter-form');
    if (natureInput) natureInput.value = nature;
    if (form) {
      form.submit();
    } else {
      const url = new URL(window.location.href);
      url.searchParams.set('nature', nature);
      window.location.href = url.toString();
    }
  }

  // 4. Export Excel Helper (Normal or Filter-wise, respects active tab)
  function exportKotHistoryExcel() {
    const form = document.getElementById('pos-orders-filter-form');
    const url = new URL('{{ route("pos.orders.index") }}', window.location.origin);
    if (form) {
      const fd = new FormData(form);
      for (const [key, val] of fd.entries()) {
        if (key === 'per_page') continue;
        if (val && val !== 'all') {
          url.searchParams.set(key, String(val).trim());
        }
      }
    }
    url.searchParams.set('export', 'excel');
    window.location.href = url.toString();
  }

  function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, function(m) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
    });
  }

  function openEditOrderGuestModal(orderId, btnEl = null, orderObj = null) {
    const modal = document.getElementById('edit-order-guest-modal');
    if (!modal) return;
    const srcBtn = btnEl || document.getElementById('btn-edit-order-guest-' + orderId);
    const orderNum = orderObj?.order_number || srcBtn?.dataset?.orderNumber || ('Order #' + orderId);
    const name = orderObj ? (orderObj.customer_name || '') : (srcBtn?.dataset?.customerName || '');
    const company = orderObj ? (orderObj.company_name || '') : (srcBtn?.dataset?.companyName || '');
    const gstin = orderObj ? (orderObj.customer_gstin || '') : (srcBtn?.dataset?.customerGstin || '');

    document.getElementById('eog-order-id').value = String(orderId);
    document.getElementById('eog-order-number-label').textContent = orderNum;
    document.getElementById('eog-customer-name').value = name;
    document.getElementById('eog-company-name').value = company;
    document.getElementById('eog-customer-gstin').value = gstin;

    modal.classList.remove('d-none');
    setTimeout(() => document.getElementById('eog-customer-name')?.focus(), 50);
  }

  function closeEditOrderGuestModal() {
    document.getElementById('edit-order-guest-modal')?.classList.add('d-none');
  }

  async function submitEditOrderGuestForm(e) {
    e.preventDefault();
    const orderId = document.getElementById('eog-order-id')?.value;
    if (!orderId) return;

    const btn = document.getElementById('eog-submit-btn');
    const origHtml = btn ? btn.innerHTML : '';
    const payload = {
      customer_name: document.getElementById('eog-customer-name')?.value?.trim() || null,
      company_name: document.getElementById('eog-company-name')?.value?.trim() || null,
      customer_gstin: document.getElementById('eog-customer-gstin')?.value?.trim().toUpperCase() || null,
    };

    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving...';
    }

    try {
      const res = await fetch(`{{ url('pos/orders') }}/${orderId}/guest-details`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (res.ok && data.success && data.order) {
        const o = data.order;
        const cell = document.getElementById('order-customer-cell-' + orderId);
        if (cell) {
          cell.innerHTML = `
            <strong class="pms-text-slate-800 d-block">${escapeHtml(o.customer_name || 'Walk-in Guest')}</strong>
            ${o.company_name ? `<div class="pms-text-10-5px pms-text-indigo-700 fw-bold pms-mt-0-5 d-flex align-items-center gap-1"><i class="fa-solid fa-building pms-text-9px"></i> ${escapeHtml(o.company_name)}</div>` : ''}
            ${o.customer_phone ? `<div class="pms-text-11px pms-text-slate-400 font-monospace pms-mt-0-5 d-flex align-items-center gap-1"><i class="fa-solid fa-phone pms-text-9px"></i> ${escapeHtml(o.customer_phone)}</div>` : ''}
            ${o.customer_gstin ? `<div class="pms-text-10px pms-text-amber-700 font-monospace fw-bold pms-mt-0-5 d-flex align-items-center gap-1"><i class="fa-solid fa-file-invoice pms-text-9px"></i> GSTIN: ${escapeHtml(o.customer_gstin)}</div>` : ''}
          `;
        }
        const editBtn = document.getElementById('btn-edit-order-guest-' + orderId);
        if (editBtn) {
          editBtn.dataset.customerName = o.customer_name || '';
          editBtn.dataset.customerPhone = o.customer_phone || '';
          editBtn.dataset.companyName = o.company_name || '';
          editBtn.dataset.customerGstin = o.customer_gstin || '';
        }
        closeEditOrderGuestModal();
        if (typeof Swal !== 'undefined') {
          Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message || 'Guest & GST details updated', showConfirmButton: false, timer: 2500 });
        }
      } else {
        const msg = data.message || 'Failed to update guest details.';
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'error', title: 'Update Failed', text: msg });
        } else {
          alert(msg);
        }
      }
    } catch (err) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({ icon: 'error', title: 'Error', text: 'Network error while updating guest details.' });
      } else {
        alert('Network error while updating guest details.');
      }
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
      }
    }
  }

  function changePosPerPage(val) {
    const form = document.getElementById('pos-orders-filter-form');
    if (form) {
      const input = document.getElementById('pos-filter-per-page');
      if (input) input.value = val;
      form.submit();
    } else {
      const url = new URL(window.location.href);
      url.searchParams.set('per_page', val);
      url.searchParams.set('page', '1');
      window.location.href = url.toString();
    }
  }
</script>
@endpush
