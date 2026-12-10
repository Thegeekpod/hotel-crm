@extends('frontoffice.layouts.app')

@section('title', 'KOT History - Hotel Sagar Sonnet PMS')

@section('content')
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    <!-- 1. Header Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-2xl bg-linear-to-br from-cyan-500 to-indigo-600 flex items-center justify-center text-white shadow-xs">
            <i class="fa-solid fa-clock-rotate-left text-base"></i>
          </div>
          <div>
            <div class="flex items-center gap-2.5">
              <h1 class="text-base font-extrabold text-slate-900 tracking-tight">KOT History</h1>
              <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-cyan-50 text-cyan-700 border border-cyan-200/80">
                Live Kitchen Tickets
              </span>
            </div>
            <p class="text-xs text-slate-500 font-medium mt-0.5">
              Track real-time kitchen order tickets (KOT), dining destinations, and reprint thermal KOT slips.
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
          <button type="button" id="btn-pos-qz-status" onclick="openPosQzModal()" class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 rounded-xl transition-all shadow-xs cursor-pointer" title="Setup QZ Tray Direct Print">
            <i class="fa-solid fa-print text-[11px]"></i> QZ: Off
          </button>
          <button type="button" class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/80 rounded-xl transition-all shadow-xs cursor-pointer" onclick="exportKotHistoryExcel()">
            <i class="fa-solid fa-file-excel text-emerald-600"></i> Export Excel
          </button>
        </div>
      </div>
    </div>

    <!-- 2. Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4">
      <form method="GET" action="{{ route('pos.orders.index') }}" id="pos-orders-filter-form" class="flex flex-wrap items-center justify-between gap-3">
        <input type="hidden" name="per_page" id="pos-filter-per-page" value="{{ request('per_page', 10) }}">
        <input type="hidden" name="nature" id="pos-filter-nature" value="{{ $nature ?? request('nature', 'kot') }}">
        <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-[280px]">
          <!-- Search -->
          <div class="relative flex-1 min-w-[220px] max-w-md">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input type="text" name="search" class="h-9.5 pl-8 pr-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 w-full" placeholder="Search order #, guest, room, table, item..." value="{{ request('search') }}">
          </div>

          <!-- Order Type -->
          <select name="type" class="h-9.5 pl-3.5 pr-8.5 text-xs font-semibold rounded-xl border border-slate-200 bg-white text-slate-700 focus:outline-none focus:border-indigo-500 cursor-pointer">
            <option value="all" {{ request('type', 'all') === 'all' ? 'selected' : '' }}>All Order Types</option>
            <option value="Room Dining" {{ request('type') === 'Room Dining' ? 'selected' : '' }}>Room Dining</option>
            <option value="Table Dine-in" {{ request('type') === 'Table Dine-in' ? 'selected' : '' }}>Table Dine-in</option>
            <option value="Takeaway" {{ request('type') === 'Takeaway' ? 'selected' : '' }}>Takeaway</option>
          </select>

          <!-- Status -->
          <select name="status" class="h-9.5 pl-3.5 pr-8.5 text-xs font-semibold rounded-xl border border-slate-200 bg-white text-slate-700 focus:outline-none focus:border-indigo-500 cursor-pointer">
            <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
            <option value="Received" {{ request('status') === 'Received' ? 'selected' : '' }}>Received</option>
            <option value="In Kitchen" {{ request('status') === 'In Kitchen' ? 'selected' : '' }}>In Kitchen</option>
            <option value="Completed" {{ request('status') === 'Completed' ? 'selected' : '' }}>Completed</option>
            <option value="Cancelled" {{ request('status') === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
          </select>

          <!-- Billing Mode -->
          <select name="billing_type" class="h-9.5 pl-3.5 pr-8.5 text-xs font-semibold rounded-xl border border-slate-200 bg-white text-slate-700 focus:outline-none focus:border-indigo-500 cursor-pointer">
            <option value="all" {{ request('billing_type', 'all') === 'all' ? 'selected' : '' }}>All Billing Modes</option>
            <option value="Charged to Room Folio" {{ request('billing_type') === 'Charged to Room Folio' ? 'selected' : '' }}>Charged to Room Folio</option>
            <option value="Cash Paid" {{ request('billing_type') === 'Cash Paid' ? 'selected' : '' }}>Cash Paid</option>
            <option value="Digital UPI / Card Paid" {{ request('billing_type') === 'Digital UPI / Card Paid' ? 'selected' : '' }}>Digital UPI / Card Paid</option>
          </select>

          <!-- Date -->
          <input type="date" name="date" class="h-9.5 px-3 text-xs font-medium rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500 cursor-pointer" value="{{ request('date') }}" title="Filter by Order Date">
        </div>

        <div class="flex items-center gap-2">
          <button type="submit" class="inline-flex items-center gap-1.5 h-9.5 px-4 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl transition-all shadow-xs cursor-pointer">
            <i class="fa-solid fa-filter"></i> Apply Filters
          </button>
          <a href="{{ route('pos.orders.index') }}" class="inline-flex items-center gap-1.5 h-9.5 px-3.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs cursor-pointer">
            <i class="fa-solid fa-rotate-left"></i> Reset
          </a>
        </div>
      </form>
    </div>

    <!-- 4. Orders Data Table Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden flex flex-col">
      <div class="px-5 py-4 border-b border-slate-200/80 flex items-center justify-between flex-wrap gap-3">
        @php
          $activeNature = $nature ?? 'kot';
          $isBillTab = in_array($activeNature, ['rmf', 'rf', 'bill'], true);
        @endphp
        <div class="flex items-center gap-2">
          <div class="inline-flex p-1 bg-slate-100 rounded-xl gap-1">
            <button type="button"
                    onclick="switchOrdersNatureTab('kot')"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-extrabold transition-all cursor-pointer inline-flex items-center gap-1.5 {{ $activeNature === 'kot' ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
              <i class="fa-solid fa-kitchen-set text-amber-600"></i>
              <span>KOT</span>
              <span class="px-1.5 py-0.2 rounded-md text-[10px] font-black {{ $activeNature === 'kot' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-200 text-slate-700' }}">{{ $kotCount ?? $orders->total() }}</span>
            </button>
            <button type="button"
                    onclick="switchOrdersNatureTab('rmf')"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-extrabold transition-all cursor-pointer inline-flex items-center gap-1.5 {{ $activeNature === 'rmf' ? 'bg-white text-indigo-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
              <i class="fa-solid fa-door-open text-indigo-600"></i>
              <span>RMF</span>
              <span class="px-1.5 py-0.2 rounded-md text-[10px] font-black {{ $activeNature === 'rmf' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-200 text-slate-700' }}">{{ $rmfCount ?? 0 }}</span>
            </button>
            <button type="button"
                    onclick="switchOrdersNatureTab('rf')"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-extrabold transition-all cursor-pointer inline-flex items-center gap-1.5 {{ $activeNature === 'rf' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
              <i class="fa-solid fa-utensils text-emerald-600"></i>
              <span>RF</span>
              <span class="px-1.5 py-0.2 rounded-md text-[10px] font-black {{ $activeNature === 'rf' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">{{ $rfCount ?? 0 }}</span>
            </button>
          </div>
        </div>
        
        <div class="flex items-center gap-3">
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
          <span class="text-xs text-slate-400 font-medium">Page {{ $orders->currentPage() }} of {{ $orders->lastPage() ?: 1 }}</span>
        </div>
      </div>

      <div class="overflow-x-auto p-3">
        <table class="w-full text-left border-collapse border border-slate-300 text-xs" id="pos-orders-table">
          <thead>
            <tr class="bg-slate-100/90 text-slate-600 uppercase tracking-wider text-[11px] font-bold">
              <th class="px-3.5 py-3 text-center w-12 border border-slate-300">SL</th>
              <th class="px-4 py-3 border border-slate-300">{{ $isBillTab ? 'Bill # & Time' : 'KOT # & Time' }}</th>
              <th class="px-4 py-3 border border-slate-300">Destination / Type</th>
              <th class="px-4 py-3 border border-slate-300">Guest / Customer</th>
              <th class="px-4 py-3 text-right border border-slate-300">{{ $isBillTab ? 'Total Bill' : 'Items' }}</th>
              <th class="px-4 py-3 text-center border border-slate-300">Action</th>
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
              <tr class="{{ $isCancelledOrder ? 'bg-rose-50/50 hover:bg-rose-50/80' : 'hover:bg-slate-50/70' }} transition-colors">
                <!-- SL -->
                <td class="px-3.5 py-3 text-center font-mono font-bold text-slate-500 text-xs border border-slate-200">
                  {{ ($orders->firstItem() ?? 1) + $loop->index }}
                </td>

                <!-- Order Number & Timestamp -->
                <td class="px-4 py-3 border border-slate-200">
                  <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="font-mono font-black {{ $isCancelledOrder ? 'text-rose-700 line-through' : 'text-indigo-700' }} text-xs">
                      {{ $order->order_number }}
                    </span>
                    @if($isCancelledOrder)
                      <span class="px-1.5 py-0.5 rounded text-[9.5px] font-black bg-rose-100 text-rose-700 border border-rose-300 uppercase inline-flex items-center gap-1">
                        <i class="fa-solid fa-ban text-[8px]"></i> Cancelled
                      </span>
                    @endif
                    @if($order->is_kot && $order->parentOrder)
                      <span class="px-1.5 py-0.5 rounded text-[9.5px] font-black bg-amber-100 text-amber-800 border border-amber-300">
                        {{ $order->parentOrder->order_number }}
                      </span>
                    @endif
                  </div>
                  @if($cancelReasonBadge)
                    <div class="text-[10px] font-bold text-rose-700 mt-0.5 truncate max-w-[240px]" title="{{ $cancelReasonBadge }}">
                      Reason: {{ $cancelReasonBadge }}
                    </div>
                  @endif
                  
                  <div class="text-[11px] text-slate-400 font-medium mt-0.5 flex items-center gap-1">
                    <i class="fa-regular fa-clock text-[10px]"></i>
                    {{ $order->created_at->format('d M Y, h:i A') }}
                  </div>
                </td>

                <!-- Type / Destination -->
                <td class="px-4 py-3 border border-slate-200">
                  @if($order->order_type === 'Room Dining')
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                      <i class="fa-solid fa-door-open text-[10px]"></i> Room {{ $order->room_number }}
                    </span>
                  @elseif($order->order_type === 'Table Dine-in')
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                      <i class="fa-solid fa-chair text-[10px]"></i> {{ $order->table_number ?: 'Table Dine-in' }}
                    </span>
                    @if($order->room_number)
                      <div class="text-[10px] text-indigo-600 font-bold mt-1 flex items-center gap-1">
                        <i class="fa-solid fa-door-open text-[9px]"></i> Room {{ $order->room_number }}
                      </div>
                    @endif
                  @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200/80">
                      <i class="fa-solid fa-bag-shopping text-[10px]"></i> Takeaway
                    </span>
                    @if($order->table_number)
                      <div class="text-[10px] text-emerald-700 font-bold mt-1 flex items-center gap-1">
                        <i class="fa-solid fa-chair text-[9px]"></i> {{ $order->table_number }}
                      </div>
                    @endif
                  @endif
                </td>

                <!-- Customer Details -->
                <td class="px-4 py-3 border border-slate-200" id="order-customer-cell-{{ $order->id }}">
                  <strong class="text-slate-800 block">{{ $order->customer_name ?: 'Walk-in Guest' }}</strong>
                  @if(!empty($order->company_name))
                    <div class="text-[10.5px] text-indigo-700 font-bold mt-0.5 flex items-center gap-1">
                      <i class="fa-solid fa-building text-[9px]"></i> {{ $order->company_name }}
                    </div>
                  @endif
                  @if($order->customer_phone)
                    <div class="text-[11px] text-slate-400 font-mono mt-0.5 flex items-center gap-1">
                      <i class="fa-solid fa-phone text-[9px]"></i> {{ $order->customer_phone }}
                    </div>
                  @endif
                  @if(!empty($order->customer_gstin))
                    <div class="text-[10px] text-amber-700 font-mono font-bold mt-0.5 flex items-center gap-1">
                      <i class="fa-solid fa-file-invoice text-[9px]"></i> GSTIN: {{ $order->customer_gstin }}
                    </div>
                  @endif
                </td>

                <!-- Total Amount -->
                <td class="px-4 py-3 text-right border border-slate-200">
                  @if($order->is_kot)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold {{ $isCancelledOrder ? 'bg-rose-100 text-rose-800 border border-rose-200 line-through' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                      <i class="fa-solid fa-kitchen-set text-[10px]"></i> KOT ({{ $order->items->sum('quantity') }} items)
                    </span>
                  @else
                    <div class="font-mono font-black text-slate-900 text-sm">
                      ₹ {{ number_format($order->total_amount, 2) }}
                    </div>
                    @if(!empty($order->special_instructions) && str_contains($order->special_instructions, 'Food Advance:'))
                      @php
                        preg_match('/\[Food Advance: (₹[0-9,.]+ cut from advance[^\]]*)\]/', $order->special_instructions, $fam);
                        $faNote = $fam[1] ?? 'Cut from Food Advance';
                      @endphp
                      <div class="mt-1">
                        <span class="inline-flex items-center gap-1 text-[9.5px] font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 rounded px-1.5 py-0.5 whitespace-nowrap" title="{{ $order->special_instructions }}">
                          <i class="fa-solid fa-utensils text-[8px] text-emerald-600"></i> {{ $faNote }}
                        </span>
                      </div>
                    @endif
                  @endif
                </td>

                <!-- Action Buttons (View, Edit Guest/GST & KOT/Bill) -->
                <td class="px-4 py-3 text-center border border-slate-200">
                  <div class="inline-flex items-center justify-center gap-1.5">
                    <button type="button" class="inline-flex items-center gap-1 h-8 px-2.5 text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-xl transition-all shadow-2xs cursor-pointer" onclick="openOrderDetailsModal({{ $order->id }})" title="View Details">
                      <i class="fa-solid fa-eye text-[11px]"></i> View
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
                              class="inline-flex items-center gap-1 h-8 px-2.5 text-xs font-bold text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-xl transition-all shadow-2xs cursor-pointer"
                              title="Edit Guest Name &amp; GST Details">
                        <i class="fa-solid fa-pen-to-square text-[11px]"></i> Edit
                      </button>
                      @if($order->is_kot)
                        <button type="button" class="inline-flex items-center gap-1 h-8 px-2.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-2xs hover:border-slate-300 cursor-pointer" onclick="reprintOrderKot({{ $order->id }}, 'kitchen')" title="Print Kitchen KOT Copy">
                          <i class="fa-solid fa-print text-indigo-600"></i> KOT
                        </button>
                      @else
                        <button type="button" class="inline-flex items-center gap-1 h-8 px-2.5 text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl transition-all shadow-2xs cursor-pointer" onclick="reprintOrderKot({{ $order->id }}, 'guest')" title="Print Guest Bill Copy">
                          <i class="fa-solid fa-print text-emerald-600"></i> Bill
                        </button>
                      @endif
                    @endif
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="text-center text-slate-400 py-16 text-xs font-medium">
                  <i class="fa-solid fa-receipt text-3xl mb-2 block text-slate-300"></i>
                  No POS orders or KOT tickets found matching the selected criteria.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <!-- Pagination Footer -->
      <div class="px-5 py-3.5 bg-slate-50/70 border-t border-slate-200/80 flex items-center justify-between flex-wrap gap-3">
        <div class="text-xs text-slate-500 font-medium">
          Showing <span class="font-bold text-slate-800">{{ $orders->firstItem() ?? ($orders->total() > 0 ? 1 : 0) }}</span> to <span class="font-bold text-slate-800">{{ $orders->lastItem() ?? $orders->total() }}</span> of <span class="font-bold text-slate-800">{{ $orders->total() }}</span> orders
        </div>

        <div class="pms-page-nav flex items-center gap-1">
          @if ($orders->hasPages())
            {{-- Previous Page Link --}}
            @if ($orders->onFirstPage())
              <span class="pms-page-btn opacity-40 cursor-not-allowed" title="Previous Page"><i class="fa-solid fa-chevron-left"></i></span>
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
                <span class="pms-page-btn border-none cursor-default bg-transparent text-slate-400">...</span>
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
                <span class="pms-page-btn border-none cursor-default bg-transparent text-slate-400">...</span>
              @endif
              <a href="{{ $orders->url($orders->lastPage()) }}" class="pms-page-btn">{{ $orders->lastPage() }}</a>
            @endif

            {{-- Next Page Link --}}
            @if ($orders->hasMorePages())
              <a href="{{ $orders->nextPageUrl() }}" class="pms-page-btn" title="Next Page"><i class="fa-solid fa-chevron-right"></i></a>
            @else
              <span class="pms-page-btn opacity-40 cursor-not-allowed" title="Next Page"><i class="fa-solid fa-chevron-right"></i></span>
            @endif
          @else
            <span class="pms-page-btn opacity-40 cursor-not-allowed"><i class="fa-solid fa-chevron-left"></i></span>
            <span class="pms-page-btn active">1</span>
            <span class="pms-page-btn opacity-40 cursor-not-allowed"><i class="fa-solid fa-chevron-right"></i></span>
          @endif
        </div>
      </div>
    </div>

  </div>
</main>

<!-- Thermal KOT Ticket Modal -->
<div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 hidden" id="kot-modal">
  <div class="bg-white w-full max-w-lg max-h-[92vh] rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col">
    <div class="bg-slate-900 text-white px-4 sm:px-5 py-3 flex items-center justify-between shrink-0">
      <div>
        <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
          <i class="fa-solid fa-print text-indigo-400"></i> KOT Ticket &amp; POS Guest Bill
        </h3>
        <p class="text-[11px] text-slate-400 mt-0.5">Thermal Receipt Preview</p>
      </div>
      <button type="button" onclick="closeKotModal()" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-base cursor-pointer transition-colors">&times;</button>
    </div>

    <!-- Copy Filter Switcher -->
    <div id="kot-preview-switcher-bar" class="flex items-center justify-between px-4 sm:px-5 py-2 bg-slate-100 border-b border-slate-200 text-xs shrink-0">
      <span class="font-bold text-slate-600"><i class="fa-solid fa-copy text-slate-400 mr-1"></i> Preview:</span>
      <div class="inline-flex p-0.5 bg-white border border-slate-200 rounded-lg shadow-2xs">
        <button type="button" id="tab-kot-guest" onclick="switchKotPreview('guest')" class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-indigo-600 text-white shadow-xs cursor-pointer transition-all">Guest Copy</button>
        <button type="button" id="tab-kot-kitchen" onclick="switchKotPreview('kitchen')" class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-indigo-600 text-white shadow-xs cursor-pointer transition-all">Kitchen Copy</button>
      </div>
    </div>

    <div class="p-3 sm:p-5 bg-slate-50 overflow-y-auto flex-1 min-h-0">
      @include('pos.includes.thermal-ticket-body')
    </div>
    
    <!-- Modal Footer Actions -->
    <div class="px-4 sm:px-5 py-3 bg-white border-t border-slate-200 flex justify-between items-center flex-wrap gap-2 shrink-0">
      <button type="button" class="inline-flex items-center h-9 px-4 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs cursor-pointer" onclick="closeKotModal()">Close</button>
      
      <div class="flex items-center gap-2 flex-wrap">
        <button type="button" id="btn-kot-modal-print" class="inline-flex items-center gap-1.5 h-9 px-4 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl transition-all shadow-xs cursor-pointer" onclick="printThermalTicket('kitchen')">
          <i class="fa-solid fa-kitchen-set"></i> Kitchen Copy
        </button>
      </div>
    </div>
  </div>
</div>

@include('pos.includes.qz-printer-modal')

<!-- Order Full Details Modal -->
<div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 hidden" id="order-details-modal" onclick="if(event.target===this) closeOrderDetailsModal()">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200/80 w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
    <div class="bg-slate-900 text-white px-5 py-3.5 flex items-center justify-between shrink-0">
      <div class="flex items-center gap-2.5 min-w-0">
        <span class="w-8 h-8 rounded-xl bg-white/15 flex items-center justify-center text-sm"><i class="fa-solid fa-receipt"></i></span>
        <div class="min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <h3 class="text-sm font-black m-0 truncate" id="odm-title">Order Details</h3>
            <span id="odm-badge" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-white/20 text-white">-</span>
          </div>
          <p class="text-[11px] text-slate-300 m-0 mt-0.5" id="odm-subtitle">-</p>
        </div>
      </div>
      <button type="button" onclick="closeOrderDetailsModal()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-lg cursor-pointer">&times;</button>
    </div>

    <div class="p-4 sm:p-5 overflow-y-auto space-y-4 text-xs bg-slate-50/70" id="odm-body">
      <div class="text-center py-8 text-slate-400 font-semibold">Loading order details...</div>
    </div>

    <div class="px-5 py-3 bg-white border-t border-slate-200 flex items-center justify-between flex-wrap gap-2 shrink-0">
      <button type="button" onclick="closeOrderDetailsModal()" class="h-9 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs cursor-pointer">Close</button>
      <div class="flex items-center gap-2">
        <button type="button" id="odm-btn-edit-guest" class="h-9 px-3.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer">
          <i class="fa-solid fa-pen-to-square"></i> Edit Guest / GST
        </button>
        <button type="button" id="odm-btn-kot" class="h-9 px-3.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer">
          <i class="fa-solid fa-print"></i> Print KOT
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Edit Guest Name & GST Modal -->
<div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 hidden" id="edit-order-guest-modal" onclick="if(event.target===this) closeEditOrderGuestModal()">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200/80 w-full max-w-md overflow-hidden flex flex-col">
    <div class="bg-indigo-900 text-white px-5 py-3.5 flex items-center justify-between">
      <div class="flex items-center gap-2.5 min-w-0">
        <span class="w-8 h-8 rounded-xl bg-white/15 flex items-center justify-center text-sm shrink-0">
          <i class="fa-solid fa-user-pen"></i>
        </span>
        <div class="min-w-0">
          <h3 class="text-sm font-black m-0 truncate">Edit Guest &amp; GST Details</h3>
          <p class="text-[11px] text-indigo-200 m-0 mt-0.5 font-mono" id="eog-order-number-label">-</p>
        </div>
      </div>
      <button type="button" onclick="closeEditOrderGuestModal()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-lg cursor-pointer border-0">&times;</button>
    </div>

    <form id="edit-order-guest-form" onsubmit="submitEditOrderGuestForm(event)" class="p-5 space-y-3.5 bg-slate-50/70">
      <input type="hidden" id="eog-order-id" value="">

      <div>
        <label for="eog-customer-name" class="block text-[10.5px] font-black text-slate-600 uppercase tracking-wider mb-1">
          Guest / Customer Name <span class="text-slate-400 font-semibold normal-case">(Optional)</span>
        </label>
        <input type="text" id="eog-customer-name" maxlength="150" placeholder="Enter Guest / Customer Name" class="w-full h-10 px-3 text-xs font-bold rounded-xl border border-slate-300 bg-white text-slate-900 focus:border-indigo-500 outline-none">
      </div>

      <div>
        <label for="eog-company-name" class="block text-[10.5px] font-black text-slate-600 uppercase tracking-wider mb-1">
          Company / Business Name <span class="text-slate-400 font-semibold normal-case">(Optional)</span>
        </label>
        <input type="text" id="eog-company-name" maxlength="150" placeholder="e.g. ABC Enterprises Pvt Ltd" class="w-full h-10 px-3 text-xs font-semibold rounded-xl border border-slate-300 bg-white text-slate-900 focus:border-indigo-500 outline-none">
      </div>

      <div>
        <label for="eog-customer-gstin" class="block text-[10.5px] font-black text-slate-600 uppercase tracking-wider mb-1">
          Customer GSTIN <span class="text-slate-400 font-semibold normal-case">(Optional)</span>
        </label>
        <input type="text" id="eog-customer-gstin" maxlength="30" oninput="this.value = this.value.toUpperCase()" placeholder="e.g. 19ABCDE1234F1Z5" class="w-full h-10 px-3 text-xs font-mono font-bold uppercase rounded-xl border border-slate-300 bg-white text-slate-900 focus:border-indigo-500 outline-none">
      </div>

      <div class="pt-2 border-t border-slate-200 flex items-center justify-end gap-2">
        <button type="button" onclick="closeEditOrderGuestModal()" class="h-9 px-4 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs cursor-pointer">
          Cancel
        </button>
        <button type="submit" id="eog-submit-btn" class="h-9 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer shadow-xs">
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
    document.getElementById('order-details-modal')?.classList.add('hidden');
  }

  async function openOrderDetailsModal(orderId) {
    const modal = document.getElementById('order-details-modal');
    const body = document.getElementById('odm-body');
    if (!modal || !body) return;

    document.getElementById('odm-title').textContent = 'Loading...';
    document.getElementById('odm-badge').textContent = '-';
    document.getElementById('odm-subtitle').textContent = '';
    body.innerHTML = '<div class="text-center py-8 text-slate-400 font-semibold"><i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Loading order details...</div>';
    modal.classList.remove('hidden');

    try {
      const res = await fetch(`{{ url('pos/orders') }}/${orderId}`, { headers: { 'Accept': 'application/json' } });
      const data = await res.json();
      if (!data.success || !data.order) {
        body.innerHTML = '<div class="text-center py-8 text-rose-600 font-bold">Failed to load order details.</div>';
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
        ? 'px-2 py-0.5 rounded text-[10px] font-black bg-rose-500 text-white uppercase'
        : 'px-2 py-0.5 rounded text-[10px] font-black bg-indigo-500 text-white uppercase';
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
          <tr class="border-b border-slate-100">
            <td class="py-2 px-3">
              <div class="font-bold text-slate-800">${escapeHtml(it.item_name)}</div>
              ${it.instructions ? `<div class="text-[10px] text-slate-500 italic">${escapeHtml(it.instructions)}</div>` : ''}
            </td>
            <td class="py-2 px-3 text-center font-mono font-bold text-indigo-700">${q}</td>
            <td class="py-2 px-3 text-right font-mono text-slate-600">${isKot ? '-' : '₹ ' + fmt(rate)}</td>
            <td class="py-2 px-3 text-right font-mono font-bold text-slate-900">${isKot ? '-' : '₹ ' + fmt(line)}</td>
          </tr>`;
      });

      body.innerHTML = `
        ${isCancelled ? `
        <div class="bg-rose-50 border border-rose-300 rounded-xl p-3 flex items-start gap-2.5 text-rose-900">
          <i class="fa-solid fa-ban text-rose-600 mt-0.5 text-sm"></i>
          <div>
            <div class="text-xs font-black uppercase tracking-wide text-rose-800">${isKot ? 'KOT Cancelled / Deleted' : 'Order Cancelled'}</div>
            <div class="text-xs font-semibold text-rose-700 mt-0.5">
              Cancel Reason: ${escapeHtml(cancelReasonText || 'No remarks recorded')}
            </div>
          </div>
        </div>` : ''}

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="bg-white border border-slate-200/80 rounded-xl p-3 space-y-1.5">
            <div class="text-[10px] font-black uppercase text-slate-400">Guest &amp; Destination</div>
            <div><span class="text-slate-500">Guest:</span> <strong class="text-slate-900">${escapeHtml(o.customer_name || 'Walk-in Guest')}</strong></div>
            ${o.company_name ? `<div><span class="text-slate-500">Company:</span> <strong class="text-indigo-700">${escapeHtml(o.company_name)}</strong></div>` : ''}
            ${o.customer_phone ? `<div><span class="text-slate-500">Phone:</span> <span class="font-mono font-semibold">${escapeHtml(o.customer_phone)}</span></div>` : ''}
            ${o.customer_gstin ? `<div><span class="text-slate-500">GSTIN:</span> <span class="font-mono font-bold text-amber-700">${escapeHtml(o.customer_gstin)}</span></div>` : ''}
            <div><span class="text-slate-500">Destination:</span> <strong class="text-indigo-700">${escapeHtml(dest)}</strong></div>
          </div>

          <div class="bg-white border border-slate-200/80 rounded-xl p-3 space-y-1.5">
            <div class="text-[10px] font-black uppercase text-slate-400">Billing &amp; Status</div>
            <div><span class="text-slate-500">Billing Mode:</span> <strong class="text-slate-900">${escapeHtml(isCancelled ? 'Cancelled' : billingText)}</strong></div>
            <div><span class="text-slate-500">Payment Status:</span> <span class="font-bold ${isCancelled ? 'text-rose-700' : 'text-emerald-700'}">${escapeHtml(o.payment_status || '-')}</span></div>
            ${o.room_number ? `<div><span class="text-slate-500">Room Folio:</span> <span class="font-bold text-indigo-700">Room ${escapeHtml(o.room_number)}</span></div>` : ''}
            ${o.parent_order ? `<div><span class="text-slate-500">Settled In:</span> <span class="font-mono font-bold text-indigo-700">${escapeHtml(o.parent_order.order_number)}</span></div>` : ''}
          </div>
        </div>

        <div class="bg-white border border-slate-200/80 rounded-xl overflow-hidden">
          <div class="px-3 py-2 bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase text-slate-500">Items Ordered</div>
          <table class="w-full border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 text-[10px] uppercase text-slate-400">
                <th class="py-2 px-3 text-left">Item</th>
                <th class="py-2 px-3 text-center">Qty</th>
                <th class="py-2 px-3 text-right">Rate</th>
                <th class="py-2 px-3 text-right">Amount</th>
              </tr>
            </thead>
            <tbody>${itemsRows || '<tr><td colspan="4" class="py-4 text-center text-slate-400">No items</td></tr>'}</tbody>
          </table>
        </div>

        ${!isKot ? `
        <div class="bg-white border border-slate-200/80 rounded-xl p-3 space-y-1">
          <div class="flex justify-between"><span class="text-slate-500">Subtotal</span><span class="font-mono font-semibold">₹ ${fmt(o.subtotal)}</span></div>
          ${Number(o.discount_amount || 0) > 0 ? `<div class="flex justify-between text-rose-700 font-bold"><span>Discount</span><span class="font-mono">- ₹ ${fmt(o.discount_amount)}</span></div>` : ''}
          ${Number(o.tax_amount || 0) > 0 ? `
            <div class="flex justify-between text-slate-600"><span>CGST (${hRate}%)</span><span class="font-mono">₹ ${fmt(cgstAmt)}</span></div>
            <div class="flex justify-between text-slate-600"><span>SGST (${hRate}%)</span><span class="font-mono">₹ ${fmt(sgstAmt)}</span></div>
          ` : ''}
          <div class="flex justify-between pt-2 mt-1 border-t border-dashed border-slate-200 text-sm font-black text-slate-900">
            <span>Total Bill</span>
            <span class="font-mono">₹ ${fmt(o.total_amount)}</span>
          </div>
        </div>` : `
        <div class="${isCancelled ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-amber-50 border-amber-200 text-amber-800'} border rounded-xl p-3 font-bold text-center">
          ${isCancelled ? 'Cancelled KOT &bull; Removed from Table / Room session and excluded from billing.' : 'Running / Linked KOT &bull; Item rates and GST are calculated on the Final Bill.'}
        </div>`}

        ${o.special_instructions ? `
        <div class="bg-white border border-slate-200/80 rounded-xl p-3">
          <div class="text-[10px] font-black uppercase text-slate-400 mb-1">Instructions / Remarks</div>
          <div class="text-slate-700 font-medium">${escapeHtml(o.special_instructions)}</div>
        </div>` : ''}
      `;
    } catch (e) {
      body.innerHTML = '<div class="text-center py-8 text-rose-600 font-bold">Network error while loading order details.</div>';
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
              <div class="font-bold text-slate-900">${escapeHtml(it.item_name)}</div>
              ${it.instructions ? `<div class="text-[9.5px] italic text-slate-500">${escapeHtml(it.instructions)}</div>` : ''}
            </td>
            <td class="text-center font-bold font-mono py-1">${q}</td>
          </tr>
        `;
      }

      kitchenItemsHtml += `
        <tr>
          <td class="py-1">
            <div class="font-bold text-slate-900">${escapeHtml(it.item_name)}</div>
            ${it.instructions ? `<div class="text-[10px] font-bold text-rose-700 bg-rose-50 px-1 rounded inline-block mt-0.5">Note: ${escapeHtml(it.instructions)}</div>` : ''}
          </td>
          <td class="text-center font-black text-xs font-mono py-1 text-slate-900">${q}</td>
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
            <td class="py-0.5 font-semibold text-slate-900">
              ${escapeHtml(it.item_name)}
              ${it.instructions ? `<div class="text-[9px] italic text-slate-500">${escapeHtml(it.instructions)}</div>` : ''}
            </td>
            <td class="py-0.5 text-center font-mono">${q}</td>
            <td class="py-0.5 text-right font-mono">${rate.toFixed(0)}</td>
            <td class="py-0.5 text-right font-mono font-bold">${lineAmt.toFixed(0)}</td>
          </tr>
        `;
      }).join('');
      foodItemsSec.classList.remove('hidden');
      foodItemsSec.style.display = 'block';
    } else {
      if (primaryTableWrap) primaryTableWrap.style.display = 'block';
      if (foodItemsTbody) foodItemsTbody.innerHTML = '';
      if (foodItemsSec) {
        foodItemsSec.classList.add('hidden');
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
          rowKotDisc.classList.remove('hidden');
          rowKotDisc.style.display = 'flex';
          const dLabel = order.discount_type === 'amount' ? `₹${discAmt.toLocaleString('en-IN')}` : `${Number(order.discount_percentage || 0)}%`;
          if (document.getElementById('kot-guest-discount-rate')) document.getElementById('kot-guest-discount-rate').textContent = dLabel;
          if (document.getElementById('kot-guest-discount-amount')) document.getElementById('kot-guest-discount-amount').textContent = discAmt.toLocaleString('en-IN');
        } else {
          rowKotDisc.classList.add('hidden');
          rowKotDisc.style.display = 'none';
        }
      }

      const univDiscAmt = Math.round(Number(order.universal_discount_amount || 0));
      const rowKotUnivDisc = document.getElementById('row-kot-guest-universal-discount');
      if (rowKotUnivDisc) {
        if (univDiscAmt > 0) {
          rowKotUnivDisc.classList.remove('hidden');
          rowKotUnivDisc.style.display = 'flex';
          const uLabel = (order.universal_discount_type === 'percentage' && Number(order.universal_discount_value || 0) > 0)
            ? `${Number(order.universal_discount_value)}%`
            : `₹${univDiscAmt.toLocaleString('en-IN')}`;
          if (document.getElementById('kot-guest-universal-discount-rate')) document.getElementById('kot-guest-universal-discount-rate').textContent = uLabel;
          if (document.getElementById('kot-guest-universal-discount-amount')) document.getElementById('kot-guest-universal-discount-amount').textContent = univDiscAmt.toLocaleString('en-IN');
        } else {
          rowKotUnivDisc.classList.add('hidden');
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
      m.classList.remove('hidden');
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
      if (b) b.className = 'px-2.5 py-1 rounded-md text-[11px] font-bold text-slate-600 hover:text-slate-900 cursor-pointer transition-all';
    });

    if (mode === 'guest') {
      if (tGuest) tGuest.style.display = 'block';
      if (tKitchen) tKitchen.style.display = 'none';
      if (strip) strip.style.display = 'none';
      if (bGuest) bGuest.className = 'px-2.5 py-1 rounded-md text-[11px] font-bold bg-indigo-600 text-white shadow-xs cursor-pointer transition-all';
    } else if (mode === 'kitchen') {
      if (tGuest) tGuest.style.display = 'none';
      if (tKitchen) tKitchen.style.display = 'block';
      if (strip) strip.style.display = 'none';
      if (bKitchen) bKitchen.className = 'px-2.5 py-1 rounded-md text-[11px] font-bold bg-indigo-600 text-white shadow-xs cursor-pointer transition-all';
    } else {
      // both
      if (tGuest) tGuest.style.display = 'block';
      if (tKitchen) tKitchen.style.display = 'block';
      if (strip) strip.style.display = 'block';
      if (bBoth) bBoth.className = 'px-2.5 py-1 rounded-md text-[11px] font-bold bg-indigo-600 text-white shadow-xs cursor-pointer transition-all';
    }
  }

  function closeKotModal() {
    const m = document.getElementById('kot-modal');
    if (m) {
      m.classList.add('hidden');
      m.style.display = 'none';
    }
  }

  async function printThermalTicket(mode = 'both') {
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
      jobs = [{ html: tKitchen.outerHTML, kind: 'kitchen' }];
    } else {
      // Bill prints as 2 completely separate single-copy jobs so thermal printer cuts each copy cleanly
      jobs = [{ html: tGuest.outerHTML, kind: 'guest' }, { html: tGuest.outerHTML, kind: 'guest' }];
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
      .text-right { text-align: right; }
      .font-bold, .font-black { font-weight: 700; }
      .font-mono { font-family: monospace; }
      .flex { display: flex; }
      .justify-between { justify-content: space-between; }
      .hidden { display: none !important; }
      .leading-tight { line-height: 1.3; }
      .print-cut-line { text-align: center; font-size: 9.5px; margin: 10px 0; page-break-after: always; padding: 6px 0; border-top: 1px dashed #000; border-bottom: 1px dashed #000; }
      .page-break { display: block; page-break-after: always !important; break-after: page !important; height: 0; margin: 0; padding: 0; border: none; }
    `;

    // 1. Try silent QZ Tray direct thermal print first (no print dialog box)
    if (typeof window.posQzPrintJobs === 'function') {
      const qzOk = await window.posQzPrintJobs(jobs, thermalCss);
      if (qzOk) return;
    }

    // 2. Fallback to browser isolated-iframe print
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
      doc.write(jobs[idx].html);
      doc.write('<div style="height:6mm;"></div></' + 'body></' + 'html>');
      doc.close();

      let advanced = false;
      const triggerNext = () => {
        if (advanced) return;
        advanced = true;
        try { if (iframe.contentWindow) iframe.contentWindow.onafterprint = null; } catch (_) {}
        setTimeout(() => { try { iframe.remove(); } catch (_) {} }, 300);
        if (idx + 1 < jobs.length) {
          // Wait 2.2s between separate single-copy jobs so thermal printer finishes & cuts Copy 1 before Copy 2 starts
          window.__posPrintTimer = setTimeout(() => runJob(idx + 1), 2200);
        }
      };
      try {
        iframe.contentWindow.onafterprint = triggerNext;
      } catch (_) {}

      setTimeout(() => {
        if (!iframe.contentWindow) return;
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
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

    modal.classList.remove('hidden');
    setTimeout(() => document.getElementById('eog-customer-name')?.focus(), 50);
  }

  function closeEditOrderGuestModal() {
    document.getElementById('edit-order-guest-modal')?.classList.add('hidden');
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
            <strong class="text-slate-800 block">${escapeHtml(o.customer_name || 'Walk-in Guest')}</strong>
            ${o.company_name ? `<div class="text-[10.5px] text-indigo-700 font-bold mt-0.5 flex items-center gap-1"><i class="fa-solid fa-building text-[9px]"></i> ${escapeHtml(o.company_name)}</div>` : ''}
            ${o.customer_phone ? `<div class="text-[11px] text-slate-400 font-mono mt-0.5 flex items-center gap-1"><i class="fa-solid fa-phone text-[9px]"></i> ${escapeHtml(o.customer_phone)}</div>` : ''}
            ${o.customer_gstin ? `<div class="text-[10px] text-amber-700 font-mono font-bold mt-0.5 flex items-center gap-1"><i class="fa-solid fa-file-invoice text-[9px]"></i> GSTIN: ${escapeHtml(o.customer_gstin)}</div>` : ''}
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
