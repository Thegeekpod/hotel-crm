@extends('frontoffice.layouts.app')

@section('title', 'Recent POS Orders & KOT History - Hotel Sagar Sonnet PMS')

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
              <h1 class="text-base font-extrabold text-slate-900 tracking-tight">Recent POS Orders &amp; KOT History</h1>
              <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-cyan-50 text-cyan-700 border border-cyan-200/80">
                Live Kitchen Tickets
              </span>
            </div>
            <p class="text-xs text-slate-500 font-medium mt-0.5">
              Track real-time kitchen order tickets (KOT), dining destinations, bill reconciliations, and reprint thermal slips.
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
          <a href="{{ route('pos.index') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl transition-all shadow-xs cursor-pointer">
            <i class="fa-solid fa-utensils"></i> Open POS Terminal
          </a>
          <a href="{{ route('stores.index') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs cursor-pointer">
            <i class="fa-solid fa-boxes-stacked text-amber-600"></i> Manage Store
          </a>
          <a href="{{ route('pos.reports') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs cursor-pointer">
            <i class="fa-solid fa-chart-pie text-emerald-600"></i> POS Reports
          </a>
          <button type="button" class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs cursor-pointer" onclick="exportOrdersTableCSV()">
            <i class="fa-solid fa-file-csv text-slate-500"></i> Export CSV
          </button>
        </div>
      </div>
    </div>

    <!-- 2. Metrics Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
      <!-- Total Orders -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 flex flex-col justify-between">
        <div class="flex items-center justify-between text-slate-500">
          <span class="text-[11px] font-bold uppercase tracking-wider">Total Orders</span>
          <span class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs">
            <i class="fa-solid fa-receipt"></i>
          </span>
        </div>
        <div class="mt-2 flex items-baseline gap-2">
          <span class="text-2xl font-black font-mono text-slate-900">{{ number_format($totalOrdersCount) }}</span>
          <span class="text-[11px] font-semibold text-slate-400">All-time</span>
        </div>
      </div>

      <!-- Total Sales -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 flex flex-col justify-between">
        <div class="flex items-center justify-between text-slate-500">
          <span class="text-[11px] font-bold uppercase tracking-wider">Total Sales</span>
          <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs">
            <i class="fa-solid fa-indian-rupee-sign"></i>
          </span>
        </div>
        <div class="mt-2 flex items-baseline gap-2">
          <span class="text-2xl font-black font-mono text-emerald-600">₹ {{ number_format($totalSales, 2) }}</span>
        </div>
      </div>

      <!-- Active in Kitchen -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 flex flex-col justify-between">
        <div class="flex items-center justify-between text-slate-500">
          <span class="text-[11px] font-bold uppercase tracking-wider">In Kitchen (KOT)</span>
          <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs">
            <i class="fa-solid fa-fire-burner animate-pulse"></i>
          </span>
        </div>
        <div class="mt-2 flex items-baseline gap-2">
          <span class="text-2xl font-black font-mono text-amber-600">{{ number_format($kitchenActiveCount) }}</span>
          <span class="text-[11px] font-bold text-amber-500">Pending</span>
        </div>
      </div>

      <!-- Charged to Folio -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 flex flex-col justify-between">
        <div class="flex items-center justify-between text-slate-500">
          <span class="text-[11px] font-bold uppercase tracking-wider">Room Folio Due</span>
          <span class="w-7 h-7 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center text-xs">
            <i class="fa-solid fa-door-open"></i>
          </span>
        </div>
        <div class="mt-2 flex items-baseline gap-2">
          <span class="text-2xl font-black font-mono text-sky-700">{{ number_format($roomFolioCount) }}</span>
          <span class="text-[11px] font-semibold text-slate-400">Orders</span>
        </div>
      </div>

      <!-- Completed -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 flex flex-col justify-between">
        <div class="flex items-center justify-between text-slate-500">
          <span class="text-[11px] font-bold uppercase tracking-wider">Completed</span>
          <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs">
            <i class="fa-solid fa-circle-check"></i>
          </span>
        </div>
        <div class="mt-2 flex items-baseline gap-2">
          <span class="text-2xl font-black font-mono text-emerald-700">{{ number_format($completedCount) }}</span>
          <span class="text-[11px] font-semibold text-slate-400">Served</span>
        </div>
      </div>
    </div>

    <!-- 3. Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4">
      <form method="GET" action="{{ route('pos.orders.index') }}" id="pos-orders-filter-form" class="flex flex-wrap items-center justify-between gap-3">
        <input type="hidden" name="per_page" id="pos-filter-per-page" value="{{ request('per_page', 10) }}">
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

          <!-- Document Nature (KOT vs Final Bill) -->
          <select name="nature" class="h-9.5 pl-3.5 pr-8.5 text-xs font-semibold rounded-xl border border-slate-200 bg-white text-slate-700 focus:outline-none focus:border-indigo-500 cursor-pointer">
            <option value="all" {{ request('nature', 'all') === 'all' ? 'selected' : '' }}>All Records (Bills &amp; KOTs)</option>
            <option value="bill" {{ request('nature') === 'bill' ? 'selected' : '' }}>Final Bills Only</option>
            <option value="kot" {{ request('nature') === 'kot' ? 'selected' : '' }}>KOT Tickets Only</option>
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
        <div class="flex items-center gap-2.5">
          <h2 class="text-sm font-extrabold text-slate-900 tracking-tight">KOT Tickets &amp; Order Register</h2>
          <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">
            {{ $orders->total() }} Records
          </span>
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

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs" id="pos-orders-table">
          <thead>
            <tr class="bg-slate-50/80 text-slate-500 uppercase tracking-wider text-[11px] font-bold border-b border-slate-200/80">
              <th class="px-3.5 py-3 text-center w-12">SL</th>
              <th class="px-4 py-3">Order # &amp; Time</th>
              <th class="px-4 py-3">Destination / Type</th>
              <th class="px-4 py-3">Guest / Customer</th>
              <th class="px-4 py-3 text-right">Total Bill</th>
              <th class="px-4 py-3 text-center">Action</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            @forelse($orders as $order)
              <tr class="hover:bg-slate-50/70 transition-colors">
                <!-- SL -->
                <td class="px-3.5 py-3 text-center font-mono font-bold text-slate-400 text-xs">
                  {{ ($orders->firstItem() ?? 1) + $loop->index }}
                </td>

                <!-- Order Number & Timestamp -->
                <td class="px-4 py-3">
                  <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="font-mono font-black text-indigo-700 text-xs">
                      {{ $order->order_number }}
                    </span>
                    @if($order->is_kot)
                      <span class="px-1.5 py-0.5 rounded text-[9.5px] font-black bg-amber-100 text-amber-800 border border-amber-300">
                        KOT #{{ $order->kot_sequence }}
                      </span>
                    @else
                      <span class="px-1.5 py-0.5 rounded text-[9.5px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300">
                        Final Bill
                      </span>
                    @endif
                  </div>
                  @if($order->is_kot && $order->parentOrder)
                    <div class="text-[10px] text-slate-400 font-medium mt-0.5">
                      <i class="fa-solid fa-link text-[9px] text-slate-300"></i> Settled in <span class="font-mono text-indigo-600 font-bold">{{ $order->parentOrder->order_number }}</span>
                    </div>
                  @endif
                  <div class="text-[11px] text-slate-400 font-medium mt-0.5 flex items-center gap-1">
                    <i class="fa-regular fa-clock text-[10px]"></i>
                    {{ $order->created_at->format('d M Y, h:i A') }}
                  </div>
                </td>

                <!-- Type / Destination -->
                <td class="px-4 py-3">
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
                        <i class="fa-solid fa-door-open text-[9px]"></i> Folio Room {{ $order->room_number }}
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
                <td class="px-4 py-3">
                  <strong class="text-slate-800 block">{{ $order->customer_name ?: 'Walk-in Guest' }}</strong>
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
                <td class="px-4 py-3 text-right">
                  @if($order->is_kot)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                      <i class="fa-solid fa-kitchen-set text-[10px]"></i> KOT ({{ $order->items->sum('quantity') }} items)
                    </span>
                    <div class="text-[10px] text-slate-400 font-medium mt-0.5">Rates on Final Bill</div>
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

                <!-- Action Buttons -->
                <td class="px-4 py-3 text-center">
                  <div class="inline-flex items-center justify-center gap-1.5">
                    <button type="button" class="inline-flex items-center gap-1 h-8 px-2.5 text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-xl transition-all shadow-2xs cursor-pointer" onclick="openOrderDetailsModal({{ $order->id }})" title="View All Order Details">
                      <i class="fa-solid fa-eye text-[11px]"></i> View
                    </button>
                    <button type="button" class="inline-flex items-center gap-1 h-8 px-2.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-2xs hover:border-slate-300 cursor-pointer" onclick="reprintOrderKot({{ $order->id }}, 'guest')" title="Print Guest Bill Copy">
                      <i class="fa-solid fa-file-invoice text-emerald-600"></i> Bill
                    </button>
                    <button type="button" class="inline-flex items-center gap-1 h-8 px-2.5 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-2xs hover:border-slate-300 cursor-pointer" onclick="reprintOrderKot({{ $order->id }}, 'kitchen')" title="Print Kitchen KOT Copy">
                      <i class="fa-solid fa-print text-indigo-600"></i> KOT
                    </button>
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
<div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden" id="kot-modal">
  <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
    <div class="bg-slate-900 text-white px-5 py-3.5 flex items-center justify-between">
      <div>
        <h3 class="text-sm font-extrabold text-white flex items-center gap-2">
          <i class="fa-solid fa-print text-indigo-400"></i> KOT Ticket &amp; POS Guest Bill
        </h3>
        <p class="text-[11px] text-slate-400 mt-0.5">Original Copy (Guest) &amp; Duplicate Copy (Kitchen)</p>
      </div>
      <button type="button" onclick="closeKotModal()" class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-base cursor-pointer transition-colors">&times;</button>
    </div>

    <!-- Copy Filter Switcher -->
    <div class="flex items-center justify-between px-5 py-2.5 bg-slate-100 border-b border-slate-200 text-xs">
      <span class="font-bold text-slate-600"><i class="fa-solid fa-copy text-slate-400 mr-1"></i> Preview Copies:</span>
      <div class="inline-flex p-0.5 bg-white border border-slate-200 rounded-lg shadow-2xs">
        <button type="button" id="tab-kot-both" onclick="switchKotPreview('both')" class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-indigo-600 text-white shadow-xs cursor-pointer transition-all">Both Copies</button>
        <button type="button" id="tab-kot-guest" onclick="switchKotPreview('guest')" class="px-2.5 py-1 rounded-md text-[11px] font-bold text-slate-600 hover:text-slate-900 cursor-pointer transition-all">Guest Copy</button>
        <button type="button" id="tab-kot-kitchen" onclick="switchKotPreview('kitchen')" class="px-2.5 py-1 rounded-md text-[11px] font-bold text-slate-600 hover:text-slate-900 cursor-pointer transition-all">Kitchen Copy</button>
      </div>
    </div>

    <div class="p-5 bg-slate-50 overflow-y-auto max-h-[68vh]">
      @include('pos.includes.thermal-ticket-body')
    </div>
    
    <!-- Modal Footer Actions -->
    <div class="px-5 py-3.5 bg-white border-t border-slate-200 flex justify-between items-center flex-wrap gap-2">
      <button type="button" class="inline-flex items-center h-9 px-4 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200/80 rounded-xl transition-all shadow-xs cursor-pointer" onclick="closeKotModal()">Close</button>
      
      <div class="flex items-center gap-2 flex-wrap">
        <button type="button" class="inline-flex items-center gap-1.5 h-9 px-3 text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all shadow-xs cursor-pointer" onclick="printThermalTicket('guest')">
          <i class="fa-solid fa-receipt text-indigo-600"></i> Guest Copy
        </button>
        <button type="button" class="inline-flex items-center gap-1.5 h-9 px-3 text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition-all shadow-xs cursor-pointer" onclick="printThermalTicket('kitchen')">
          <i class="fa-solid fa-kitchen-set text-rose-600"></i> Kitchen Copy
        </button>
        <button type="button" class="inline-flex items-center gap-1.5 h-9 px-4 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl transition-all shadow-xs cursor-pointer" onclick="printThermalTicket('both')">
          <i class="fa-solid fa-print text-[11px]"></i> Print Both (Guest + Kitchen)
        </button>
      </div>
    </div>
  </div>
</div>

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
        <button type="button" id="odm-btn-bill" class="h-9 px-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer">
          <i class="fa-solid fa-file-invoice"></i> Print Bill
        </button>
        <button type="button" id="odm-btn-kot" class="h-9 px-3.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer">
          <i class="fa-solid fa-print"></i> Print KOT
        </button>
      </div>
    </div>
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
      const createdAt = o.created_at ? new Date(o.created_at).toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '-';

      let dest = o.order_type || '-';
      if (o.order_type === 'Room Dining') {
        dest = 'Room ' + (o.room_number || (o.room ? o.room.room_number : '-'));
      } else if (o.order_type === 'Table Dine-in') {
        dest = (o.table_number || 'Table') + (o.room_number ? ` (Folio Room ${o.room_number})` : '');
      } else if (o.order_type === 'Takeaway') {
        dest = 'Takeaway' + (o.table_number ? ` (${o.table_number})` : '');
      }

      document.getElementById('odm-title').textContent = o.order_number || ('Order #' + o.id);
      document.getElementById('odm-badge').textContent = isKot ? `KOT #${o.kot_sequence || 1}` : 'Final Bill';
      document.getElementById('odm-subtitle').textContent = `${dest} • ${createdAt}`;

      document.getElementById('odm-btn-bill').onclick = () => { closeOrderDetailsModal(); reprintOrderKot(o.id, 'guest'); };
      document.getElementById('odm-btn-kot').onclick = () => { closeOrderDetailsModal(); reprintOrderKot(o.id, 'kitchen'); };

      const fmt = n => Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      const tRate = Number(o.tax_percentage || 5);
      const hRate = (tRate / 2).toFixed(2).replace(/\.00$/, '');
      const cgstAmt = Math.round((Number(o.tax_amount || 0) / 2) * 100) / 100;
      const sgstAmt = Math.round((Number(o.tax_amount || 0) - cgstAmt) * 100) / 100;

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
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="bg-white border border-slate-200/80 rounded-xl p-3 space-y-1.5">
            <div class="text-[10px] font-black uppercase text-slate-400">Guest &amp; Destination</div>
            <div><span class="text-slate-500">Guest:</span> <strong class="text-slate-900">${escapeHtml(o.customer_name || 'Walk-in Guest')}</strong></div>
            ${o.customer_phone ? `<div><span class="text-slate-500">Phone:</span> <span class="font-mono font-semibold">${escapeHtml(o.customer_phone)}</span></div>` : ''}
            ${o.customer_gstin ? `<div><span class="text-slate-500">GSTIN:</span> <span class="font-mono font-bold text-amber-700">${escapeHtml(o.customer_gstin)}</span></div>` : ''}
            <div><span class="text-slate-500">Destination:</span> <strong class="text-indigo-700">${escapeHtml(dest)}</strong></div>
          </div>

          <div class="bg-white border border-slate-200/80 rounded-xl p-3 space-y-1.5">
            <div class="text-[10px] font-black uppercase text-slate-400">Billing &amp; Status</div>
            <div><span class="text-slate-500">Billing Mode:</span> <strong class="text-slate-900">${escapeHtml(billingText)}</strong></div>
            <div><span class="text-slate-500">Payment Status:</span> <span class="font-bold text-emerald-700">${escapeHtml(o.payment_status || '-')}</span></div>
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
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 text-amber-800 font-bold text-center">
          Running / Linked KOT &bull; Item rates and GST are calculated on the Final Bill.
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
    const timeStr = createdAt.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    
    let dest = order.order_type;
    if (order.order_type === 'Room Dining') {
      dest = 'Room ' + (order.room_number || (order.room ? order.room.room_number : ''));
    } else if (order.order_type === 'Table Dine-in') {
      dest = (order.table_number || 'Table') + (order.room_number ? ' (Room ' + order.room_number + ')' : '');
    } else if (order.order_type === 'Takeaway') {
      dest = 'Takeaway Counter' + (order.table_number ? ' (' + order.table_number + ')' : '');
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
    document.getElementById('kot-guest-time').textContent = `Time: ${timeStr}`;
    document.getElementById('kot-guest-dest').textContent = dest;
    document.getElementById('kot-guest-name').textContent = guestName;
    document.getElementById('kot-guest-billing').textContent = billingType;

    // Show/hide GSTIN
    const gstinRow = document.getElementById('row-kot-guest-gstin');
    const gstinSpan = document.getElementById('kot-guest-gstin');
    if (gstinRow && gstinSpan) {
      if (order.customer_gstin) {
        gstinRow.style.display = 'block';
        gstinSpan.textContent = order.customer_gstin;
      } else {
        gstinRow.style.display = 'none';
      }
    }

    if (!isKot) {
      const kotsList = Array.isArray(order.kot_orders) && order.kot_orders.length > 0
        ? order.kot_orders
        : [{
            order_number: order.kot_number || order.order_number,
            kot_number: order.kot_number || order.order_number,
            subtotal: order.subtotal || order.total_amount || 0,
            room_number: order.room_number,
            table_number: order.table_number,
          }];
      guestItemsHtml = kotsList.map(k => {
        const kNo = k.kot_number || k.order_number || 'KOT';
        const kAmt = Math.round(Number(k.subtotal || 0)).toLocaleString('en-IN');
        const kDetail = order.room_number
          ? `Room ${escapeHtml(order.room_number)}${order.table_number ? ' • ' + escapeHtml(order.table_number) : ''}`
          : (order.table_number ? escapeHtml(order.table_number) : escapeHtml(order.order_type || 'Food Order'));
        return `
          <tr>
            <td class="py-1 font-bold font-mono text-slate-900">${escapeHtml(kNo)}</td>
            <td class="py-1 text-center text-[10px] text-slate-600">${kDetail}</td>
            <td class="py-1 text-right font-mono font-bold">₹ ${kAmt}</td>
          </tr>
        `;
      }).join('');
      totQty = kotsList.length;
    }

    const col1 = document.getElementById('kot-guest-col-1');
    const col2 = document.getElementById('kot-guest-col-2');
    const totLbl = document.getElementById('kot-guest-total-label');
    if (col1) col1.textContent = isKot ? 'Item(s)' : 'KOT No.';
    if (col2) col2.textContent = isKot ? 'Qty' : 'Details';
    if (totLbl) totLbl.textContent = isKot ? 'Total Qty' : 'Total KOTs';

    document.getElementById('kot-guest-items-table').innerHTML = guestItemsHtml;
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
      const cgstAmt = Math.round(taxAmt / 2);
      const sgstAmt = Math.round(taxAmt - cgstAmt);
      const subtotalRounded = Math.round(Number(order.subtotal || (Number(order.total_amount) - taxAmt)));
      const subtotalFmt = subtotalRounded.toLocaleString('en-IN');
      const cgstFmt = cgstAmt.toLocaleString('en-IN');
      const sgstFmt = sgstAmt.toLocaleString('en-IN');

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
          const dLabel = order.discount_type === 'amount' ? `₹${discAmt.toLocaleString('en-IN')}` : `${Number(order.discount_percentage || 0)}%`;
          if (document.getElementById('kot-guest-discount-rate')) document.getElementById('kot-guest-discount-rate').textContent = dLabel;
          if (document.getElementById('kot-guest-discount-amount')) document.getElementById('kot-guest-discount-amount').textContent = discAmt.toLocaleString('en-IN');
        } else {
          rowKotDisc.classList.add('hidden');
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
    document.getElementById('kot-kitchen-time').textContent = `Time: ${timeStr}`;
    document.getElementById('kot-kitchen-dest').textContent = dest;
    document.getElementById('kot-kitchen-name').textContent = guestName;
    document.getElementById('kot-kitchen-billing').textContent = billingType;
    document.getElementById('kot-kitchen-items-table').innerHTML = kitchenItemsHtml;
    document.getElementById('kot-kitchen-total-qty').textContent = totQty;
    document.getElementById('kot-kitchen-notes-line').textContent = notesStr;

    switchKotPreview(previewMode);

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

  function printThermalTicket(mode = 'both') {
    const tGuest = document.getElementById('kot-ticket-guest');
    const tKitchen = document.getElementById('kot-ticket-kitchen');
    if (!tGuest || !tKitchen) return;

    let printHtml = '';
    if (mode === 'guest') {
      printHtml = tGuest.outerHTML;
    } else if (mode === 'kitchen') {
      printHtml = tKitchen.outerHTML;
    } else {
      printHtml = `
        ${tGuest.outerHTML}
        <div class="print-cut-line">
          - - - - - - - - - - - - - - - - - - - -<br>
          ✂ CUT / TEAR HERE (KITCHEN COPY) ✂<br>
          - - - - - - - - - - - - - - - - - - - -
        </div>
        ${tKitchen.outerHTML}
      `;
    }

    let iframe = document.getElementById('kot-print-frame');
    if (!iframe) {
      iframe = document.createElement('iframe');
      iframe.id = 'kot-print-frame';
      iframe.style.position = 'fixed';
      iframe.style.right = '0';
      iframe.style.bottom = '0';
      iframe.style.width = '0';
      iframe.style.height = '0';
      iframe.style.border = '0';
      document.body.appendChild(iframe);
    }
    const doc = iframe.contentWindow.document;
    doc.open();
    doc.write('<!DOCTYPE html><html><' + 'head><title>Kitchen Order Ticket</title><style>');
    doc.write(`
      @page { size: 80mm auto; margin: 2mm; }
      body { font-family: Arial, Helvetica, sans-serif; padding: 2mm; font-size: 11px; color: #000; margin: 0; background: #fff; }
      * { color: #000 !important; background: transparent !important; border-color: #000 !important; box-sizing: border-box; }
      .kot-ticket-slip { width: 100%; max-width: 310px; margin: 0 auto; page-break-inside: avoid; border: none !important; padding: 0 !important; }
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
    `);
    doc.write('</' + 'style></' + 'head><' + 'body>');
    doc.write(printHtml);
    doc.write('</' + 'body></' + 'html>');
    doc.close();

    setTimeout(() => {
      iframe.contentWindow.focus();
      iframe.contentWindow.print();
    }, 250);
  }

  // 3. Export CSV Helper
  function exportOrdersTableCSV() {
    const table = document.getElementById('pos-orders-table');
    if (!table) return;

    let csv = [];
    const rows = table.querySelectorAll('tr');
    rows.forEach(r => {
      let rowData = [];
      const cols = r.querySelectorAll('th, td');
      cols.forEach((c, idx) => {
        // Skip action button column
        if (idx === 7) return;
        let text = c.innerText.replace(/(\r\n|\n|\r)/gm, ' ').replace(/"/g, '""').trim();
        rowData.push('"' + text + '"');
      });
      if (rowData.length > 0) csv.push(rowData.join(','));
    });

    const csvContent = 'data:text/csv;charset=utf-8,' + csv.join('\n');
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement('a');
    link.setAttribute('href', encodedUri);
    link.setAttribute('download', 'pos_orders_kot_' + new Date().toISOString().slice(0, 10) + '.csv');
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  }

  function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, function(m) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
    });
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
