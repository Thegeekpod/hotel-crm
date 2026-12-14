@extends('frontoffice.layouts.app')

@section('title', 'Room Service & Extra Services - Hotel Sagar Sonnet')


@section('content')
<main class="pms-flex-1 w-100 pms-p-3 pms-sm-p-4 pms-lg-p-5 d-flex flex-column gap-3 pms-main-viewport services-container">
  <div class="w-100 d-flex flex-column gap-3 pms-page-container">

  <!-- KPI Overview Cards -->
  <div class="services-kpi-grid bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-lg-grid-cols-4 gap-3">
    <div class="kpi-card-srv bg-white border pms-border-slate-200-80 rounded-4 p-3 shadow-sm d-flex align-items-center pms-gap-3-5">
      <div class="kpi-icon-srv pms-w-12 pms-h-12 rounded-3 pms-bg-emerald-50 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-xl flex-shrink-0">
        <i class="fa-solid fa-bell-concierge"></i>
      </div>
      <div class="kpi-meta-srv">
        <h4 class="pms-text-xs fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider m-0">Available Services</h4>
        <div class="kpi-num pms-text-xl fw-bold pms-text-slate-800 pms-mt-0-5">{{ $totalServicesCount }} <span class="pms-text-xs pms-text-slate-400 fw-semibold">Active Items</span></div>
      </div>
    </div>

    <div class="kpi-card-srv bg-white border pms-border-slate-200-80 rounded-4 p-3 shadow-sm d-flex align-items-center pms-gap-3-5">
      <div class="kpi-icon-srv pms-w-12 pms-h-12 rounded-3 pms-bg-blue-50 pms-text-blue-600 d-flex align-items-center justify-content-center pms-text-xl flex-shrink-0">
        <i class="fa-solid fa-fire"></i>
      </div>
      <div class="kpi-meta-srv">
        <h4 class="pms-text-xs fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider m-0">Active Room Orders</h4>
        <div class="kpi-num pms-text-xl fw-bold pms-text-slate-800 pms-mt-0-5">{{ $activeRoomOrdersCount }} <span class="pms-text-xs pms-text-slate-400 fw-semibold">In Progress</span></div>
      </div>
    </div>

    <div class="kpi-card-srv bg-white border pms-border-slate-200-80 rounded-4 p-3 shadow-sm d-flex align-items-center pms-gap-3-5">
      <div class="kpi-icon-srv pms-w-12 pms-h-12 rounded-3 pms-bg-teal-50 pms-text-teal-600 d-flex align-items-center justify-content-center pms-text-xl flex-shrink-0">
        <i class="fa-solid fa-circle-check"></i>
      </div>
      <div class="kpi-meta-srv">
        <h4 class="pms-text-xs fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider m-0">Delivered Orders</h4>
        <div class="kpi-num pms-text-xl fw-bold pms-text-slate-800 pms-mt-0-5">{{ $deliveredOrdersCount }} <span class="pms-text-xs pms-text-slate-400 fw-semibold">Completed</span></div>
      </div>
    </div>

    <div class="kpi-card-srv bg-white border pms-border-slate-200-80 rounded-4 p-3 shadow-sm d-flex align-items-center pms-gap-3-5">
      <div class="kpi-icon-srv pms-w-12 pms-h-12 rounded-3 pms-bg-amber-50 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-xl flex-shrink-0">
        <i class="fa-solid fa-indian-rupee-sign"></i>
      </div>
      <div class="kpi-meta-srv">
        <h4 class="pms-text-xs fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider m-0">Services Revenue</h4>
        <div class="kpi-num pms-text-xl fw-bold pms-text-emerald-600 font-monospace pms-mt-0-5">₹ {{ number_format($totalServicesRevenue, 2) }}</div>
      </div>
    </div>
  </div>

  <!-- Header Action Banner -->
  <div class="srv-header-banner bg-white border pms-border-slate-200-80 rounded-4 p-3 pms-sm-p-5 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="srv-header-left d-flex align-items-center pms-gap-3-5">
      <div class="srv-header-badge pms-w-11 pms-h-11 rounded-3 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-xl flex-shrink-0">
        <i class="fa-solid fa-bell-concierge"></i>
      </div>
      <div>
        <h2 class="m-0 pms-text-lg fw-bold pms-text-slate-800">Room Service &amp; Extra Services</h2>
        <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5 m-0">Manage guest room service orders, laundry tariffs, and extra room amenities.</p>
      </div>
    </div>
  </div>

  <!-- Segmented Nav Tabs -->
  <div class="srv-nav-tabs d-flex align-items-center gap-2 border-bottom pms-border-slate-200-80 pb-1">
    <button type="button" class="srv-tab-btn active py-2 px-3 rounded-3 fw-bold pms-text-xs d-inline-flex align-items-center gap-2 pms-cursor-pointer pms-transition-all pms-border-none pms-bg-indigo-600 text-white shadow-sm" id="tab-btn-orders" onclick="switchServicesTab('orders')">
      <i class="fa-solid fa-receipt"></i> Room Orders 
      <span class="badge-pill px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-white-20 text-white">{{ count($roomOrders) }}</span>
    </button>
    <button type="button" class="srv-tab-btn py-2 px-3 rounded-3 fw-bold pms-text-xs d-inline-flex align-items-center gap-2 pms-cursor-pointer pms-transition-all border pms-border-slate-200 bg-white pms-text-slate-600 pms-hover-bg-slate-50" id="tab-btn-menu" onclick="switchServicesTab('menu')">
      <i class="fa-solid fa-book-open pms-text-indigo-500"></i> Services Catalog
      <span class="badge-pill px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-slate-100 pms-text-slate-700">{{ count($services) }}</span>
    </button>
  </div>

  <!-- TAB 1: ROOM SERVICE & AMENITY ORDERS -->
  <div id="srv-tab-orders" class="srv-tab-pane">
    <div class="srv-filter-toolbar bg-white border pms-border-slate-200-80 rounded-4 pms-p-3 pms-sm-p-4 shadow-sm d-flex flex-wrap align-items-center justify-content-between pms-gap-3 mb-3">
      <div class="d-flex align-items-center pms-gap-2-5 flex-wrap pms-flex-1">
        <div class="srv-search-box position-relative pms-min-w-260px pms-flex-1 pms-max-w-md">
          <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
          <input type="text" id="order-search-box" placeholder="Search Room #, Guest, Order ID..." onkeyup="filterOrdersTable()" class="w-100 pms-pl-8 pms-pr-3 py-2 pms-bg-slate-50 border pms-border-slate-200 rounded-2 pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-ring-1 pms-focus-ring-indigo-500 pms-focus-outline-hidden pms-transition-all">
        </div>

        <select id="filter-order-status" class="pms-py-1-5 pms-px-3 pms-bg-slate-50 border pms-border-slate-200 rounded-2 pms-text-xs fw-semibold pms-text-slate-700 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-outline-hidden" onchange="filterOrdersTable()">
          <option value="all">All Order Statuses</option>
          <option value="Received">Received / Pending</option>
          <option value="Preparing">In Progress</option>
          <option value="Out for Delivery">Out for Delivery</option>
          <option value="Delivered">Completed</option>
          <option value="Cancelled">Cancelled</option>
        </select>
      </div>

      <button type="button" class="btn-ui-primary py-2 px-3 rounded-3 pms-bg-emerald-600 pms-hover-bg-emerald-700 text-white fw-bold pms-text-xs d-inline-flex align-items-center pms-gap-1-5 shadow-sm pms-cursor-pointer pms-border-none pms-transition-colors" onclick="openNewRoomOrderModal()">
        <i class="fa-solid fa-plus"></i> Place Room Order
      </button>
    </div>

    <!-- Orders Table -->
    <div class="srv-table-card bg-white border pms-border-slate-200-80 rounded-4 shadow-sm overflow-x-auto">
      <table class="srv-table w-100 text-start pms-border-collapse pms-text-xs">
        <thead>
          <tr class="pms-bg-slate-50 border-bottom pms-border-slate-200 pms-text-11px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">
            <th class="pms-py-3 pms-px-3">Order #</th>
            <th class="pms-py-3 pms-px-3">Room</th>
            <th class="pms-py-3 pms-px-3">Guest Name</th>
            <th class="pms-py-3 pms-px-3">Order Items &amp; Qty</th>
            <th class="pms-py-3 pms-px-3 text-end">Total Bill</th>
            <th class="pms-py-3 pms-px-3">Billing Mode</th>
            <th class="pms-py-3 pms-px-3 text-center">Delivery Status</th>
            <th class="pms-py-3 pms-px-3">Order Time</th>
            <th class="pms-py-3 pms-px-3 text-end">Actions</th>
          </tr>
        </thead>
        <tbody id="orders-table-body">
          @forelse($roomOrders as $ord)
            <tr data-order="{{ strtolower($ord->order_number) }}"
                data-room="{{ strtolower($ord->room_number ?? '') }}"
                data-guest="{{ strtolower($ord->guest_name ?? '') }}"
                data-status="{{ $ord->order_status }}"
                class="pms-hover-bg-slate-50-70 border-bottom pms-border-slate-100 pms-transition-colors">
              <td class="pms-py-3 pms-px-3 text-nowrap">
                <span class="font-monospace fw-bold pms-text-indigo-600">{{ $ord->order_number }}</span>
              </td>
              <td class="pms-py-3 pms-px-3 text-nowrap">
                <span class="room-tag-pill d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 font-monospace fw-bold pms-text-xs pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200">
                  <i class="fa-solid fa-door-open pms-text-10px"></i>
                  Room {{ $ord->room_number }}
                </span>
              </td>
              <td class="pms-py-3 pms-px-3">
                <div class="fw-bold pms-text-slate-900">{{ $ord->guest_name ?? 'In-House Guest' }}</div>
                @if($ord->booking?->settle_number)
                  <div class="pms-text-10px pms-text-slate-400 font-monospace pms-mt-0-5">Folio: {{ $ord->booking->settle_number }}</div>
                @endif
              </td>
              <td class="pms-py-3 pms-px-3">
                <div class="pms-text-11px pms-text-slate-700 lh-sm">
                  @foreach($ord->items as $it)
                    <div>&bull; <strong>{{ $it->quantity }}x</strong> {{ $it->item_name }}</div>
                  @endforeach
                </div>
              </td>
              <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bold pms-text-slate-900 text-nowrap">
                ₹ {{ number_format($ord->total_amount, 2) }}
              </td>
              <td class="pms-py-3 pms-px-3 text-nowrap">
                <span class="pms-text-xs fw-semibold {{ $ord->payment_status === 'Charged to Room Folio' ? 'pms-text-indigo-600' : 'pms-text-emerald-600' }}">
                  <i class="fa-solid {{ $ord->payment_status === 'Charged to Room Folio' ? 'fa-file-invoice-dollar' : 'fa-check' }}"></i>
                  {{ $ord->payment_status }}
                </span>
              </td>
              <td class="pms-py-3 pms-px-3 text-center text-nowrap">
                @if($ord->order_status === 'Received')
                  <span class="order-status-badge d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-blue-50 pms-text-blue-700 border pms-border-blue-200"><i class="fa-solid fa-bell pms-text-9px"></i> Received</span>
                @elseif($ord->order_status === 'Preparing')
                  <span class="order-status-badge d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200"><i class="fa-solid fa-fire pms-text-9px"></i> Preparing</span>
                @elseif($ord->order_status === 'Out for Delivery')
                  <span class="order-status-badge d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-fuchsia-50 pms-text-fuchsia-700 border pms-border-fuchsia-200"><i class="fa-solid fa-person-walking-luggage pms-text-9px"></i> Out for Delivery</span>
                @elseif($ord->order_status === 'Delivered')
                  <span class="order-status-badge d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200"><i class="fa-solid fa-circle-check pms-text-9px"></i> Delivered</span>
                @else
                  <span class="order-status-badge d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200">Cancelled</span>
                @endif
              </td>
              <td class="pms-py-3 pms-px-3 pms-text-11px pms-text-slate-500 font-monospace text-nowrap">
                {{ $ord->created_at->format('h:i A') }}
              </td>
              <td class="pms-py-3 pms-px-3 text-end text-nowrap">
                <div class="d-inline-flex align-items-center justify-content-end pms-gap-1-5">
                  <button type="button" class="btn-ui-secondary py-1 pms-px-2-5 rounded-2 border pms-border-slate-200 bg-white pms-text-slate-600 pms-hover-bg-slate-50 pms-text-xs fw-bold d-inline-flex align-items-center gap-1 pms-cursor-pointer" onclick="viewOrderDossier({{ $ord->id }})">
                    <i class="fa-solid fa-eye pms-text-slate-400"></i> Details
                  </button>
                  @if(!in_array($ord->order_status, ['Delivered', 'Cancelled']))
                    <button type="button" class="py-1 pms-px-2-5 rounded-2 pms-bg-emerald-600 pms-hover-bg-emerald-700 text-white pms-text-xs fw-bold pms-cursor-pointer pms-border-none pms-transition-colors d-inline-flex align-items-center gap-1" onclick="updateOrderStatusAjax({{ $ord->id }}, 'Delivered')">
                      <i class="fa-solid fa-check pms-text-10px"></i> Complete
                    </button>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="9" class="text-center pms-py-8 px-3 pms-text-slate-500">
                <i class="fa-solid fa-bell-concierge pms-text-3xl mb-2 pms-text-slate-300 d-block"></i>
                No room service orders placed today. Click <strong class="pms-text-slate-700">"Place Room Order"</strong> above to send food, beverages, or amenities directly to an in-house room.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- TAB 2: IN-ROOM MENU & SERVICES CATALOG -->
  <div id="srv-tab-menu" class="srv-tab-pane d-none">
    <div class="srv-filter-toolbar bg-white border pms-border-slate-200-80 rounded-4 pms-p-3 pms-sm-p-4 shadow-sm d-flex flex-wrap align-items-center justify-content-between pms-gap-3 mb-3">
      <div class="fw-bold pms-text-slate-900 pms-text-xs d-flex align-items-center gap-2">
        <i class="fa-solid fa-book-open pms-text-cyan-600"></i> Available Room Services &amp; Guest Amenities
      </div>
      <div class="d-flex align-items-center pms-gap-2-5 flex-wrap">
        <select id="filter-catalog-category" onchange="filterCatalogByCategory(this.value)" class="pms-py-1-5 pms-px-3 pms-bg-slate-50 border pms-border-slate-200 rounded-2 pms-text-xs fw-semibold pms-text-slate-700 pms-focus-bg-white pms-focus-border-indigo-500 pms-focus-outline-hidden pms-cursor-pointer">
          <option value="all">All Categories</option>
          @foreach($allCategories ?? [] as $cat)
            <option value="{{ $cat }}">{{ $cat }}</option>
          @endforeach
        </select>
        <a href="{{ route('admin.services.index') }}" class="btn-ui-secondary pms-py-1-5 pms-px-3 rounded-2 border pms-border-slate-200 bg-white pms-text-slate-700 pms-hover-bg-slate-50 fw-bold pms-text-xs d-inline-flex align-items-center pms-gap-1-5 text-decoration-none">
          <i class="fa-solid fa-plus pms-text-indigo-500"></i> Add New in Admin
        </a>
      </div>
    </div>

    <div class="srv-table-card bg-white border pms-border-slate-200-80 rounded-4 shadow-sm overflow-x-auto">
      <table class="srv-table w-100 text-start pms-border-collapse pms-text-xs">
        <thead>
          <tr class="pms-bg-slate-50 border-bottom pms-border-slate-200 pms-text-11px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">
            <th class="pms-w-20 pms-py-3 pms-px-3">Code</th>
            <th class="pms-py-3 pms-px-3">Service Name</th>
            <th class="pms-py-3 pms-px-3">Category</th>
            <th class="pms-py-3 pms-px-3">Unit / Serving</th>
            <th class="pms-py-3 pms-px-3 text-end">Tariff / Price</th>
            <th class="pms-py-3 pms-px-3">Description</th>
            <th class="pms-py-3 pms-px-3 text-center">Status</th>
            <th class="pms-py-3 pms-px-3 text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          @foreach($services as $srv)
            <tr data-category="{{ $srv->category }}" class="catalog-service-row pms-hover-bg-slate-50-70 border-bottom pms-border-slate-100 pms-transition-colors">
              <td class="pms-py-3 pms-px-3 text-nowrap"><span class="font-monospace fw-bold pms-text-cyan-700 pms-bg-cyan-50 border pms-border-cyan-200 pms-px-1-5 pms-py-0-5 rounded-1 pms-text-xs">{{ $srv->code }}</span></td>
              <td class="pms-py-3 pms-px-3 fw-bold pms-text-slate-900">{{ $srv->name }}</td>
              <td class="pms-py-3 pms-px-3 text-nowrap"><span class="pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200 pms-text-10px fw-bold px-2 pms-py-0-5 rounded-1">{{ $srv->category }}</span></td>
              <td class="pms-py-3 pms-px-3 pms-text-slate-500">{{ $srv->unit }}</td>
              <td class="pms-py-3 pms-px-3 text-end font-monospace fw-bold pms-text-slate-900 text-nowrap">₹ {{ number_format($srv->price, 2) }}</td>
              <td class="pms-py-3 pms-px-3 pms-text-xs pms-text-slate-600 pms-max-w-xs text-truncate">{{ $srv->description ?: '-' }}</td>
              <td class="pms-py-3 pms-px-3 text-center text-nowrap"><span class="pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200 pms-text-10px fw-bold px-2 pms-py-0-5 rounded-1">Available</span></td>
              <td class="pms-py-3 pms-px-3 text-end text-nowrap">
                <button type="button" class="btn-ui-primary pms-py-1-5 pms-px-3 rounded-2 pms-bg-emerald-600 pms-hover-bg-emerald-700 text-white fw-bold pms-text-xs d-inline-flex align-items-center gap-1 pms-cursor-pointer pms-border-none pms-transition-colors" onclick="quickOrderThisService({{ $srv->id }}, '{{ addslashes($srv->name) }}', {{ $srv->price }})">
                  <i class="fa-solid fa-plus pms-text-10px"></i> Order to Room
                </button>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
  </div>
</main>

<!-- MODAL 1: NEW ROOM SERVICE ORDER -->
<div class="srv-modal-overlay modal-backdrop position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-none align-items-center justify-content-center p-3" id="modal-new-room-order">
  <div class="srv-modal-window modal-window pms-w-720px pms-max-w-95vw pms-max-h-90vh d-flex flex-column rounded-4 overflow-hidden shadow-lg border pms-border-slate-200-80 bg-white">
    <div class="srv-modal-header pms-bg-gradient-to-r pms-from-emerald-600 pms-to-teal-600 p-3 pms-sm-p-5 d-flex justify-content-between align-items-center text-white flex-shrink-0">
      <h3 class="m-0 pms-text-base fw-bold text-white d-flex align-items-center gap-2"><i class="fa-solid fa-bell-concierge"></i> Room Service Order</h3>
      <button type="button" class="srv-modal-close pms-bg-white-20 pms-hover-bg-white-30 text-white pms-w-7-5 pms-h-7-5 rounded-pill pms-text-lg pms-cursor-pointer d-flex align-items-center justify-content-center pms-transition-colors pms-border-none" onclick="closeSrvModal('modal-new-room-order')">&times;</button>
    </div>
    <form id="form-room-order" onsubmit="submitRoomOrder(event)" class="d-flex flex-column pms-flex-1 overflow-hidden m-0">
      @csrf
      <div class="srv-modal-body p-3 pms-sm-p-5 overflow-y-auto pms-flex-1 bg-white">
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
          <div class="pms-space-y-1-5">
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700">Select In-House Room *</label>
            <select name="room_id" id="ro-room-select" required class="w-100 pms-text-xs fw-medium py-2 pms-px-3 border pms-border-slate-200 rounded-2">
              <option value="">Choose Occupied Room</option>
              @foreach($activeRooms as $rm)
                @php
                  $occBooking = $rm->primaryActiveBooking();
                  $occGuestModel = $occBooking?->guest;
                  $occGuest = $occGuestModel
                    ? trim(($occGuestModel->title?->name ? $occGuestModel->title->name . ' ' : '') . $occGuestModel->guest_name)
                    : ($rm->status === 'Occupied' ? 'Occupied Guest' : 'Vacant Room');
                @endphp
                <option value="{{ $rm->id }}" data-guest="{{ $occGuest }}" data-room="{{ $rm->room_number }}">
                  Room #{{ $rm->room_number }} ({{ $rm->categoryRelation?->name ?? 'Standard' }}) - {{ $occGuest }}
                </option>
              @endforeach
            </select>
          </div>
          <div class="pms-space-y-1-5">
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700">Guest Name</label>
            <input type="text" id="ro-guest-display" readonly placeholder="Guest name will load here" class="w-100 pms-text-xs fw-semibold py-2 pms-px-3 pms-bg-slate-50 border pms-border-slate-200 rounded-2 pms-text-slate-600 pms-focus-outline-hidden">
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center pms-text-xs fw-bold pms-text-slate-900 text-uppercase pms-tracking-wider pms-mb-2-5 mt-3 pms-pt-3 border-top pms-border-slate-100">
          <span><i class="fa-solid fa-bowl-food pms-text-emerald-600"></i> Order Line Items</span>
          <button type="button" class="btn-ui-secondary py-1 pms-px-2-5 rounded-2 border pms-border-slate-200 bg-white pms-text-slate-700 pms-hover-bg-slate-50 pms-text-xs fw-bold d-inline-flex align-items-center gap-1 pms-cursor-pointer" onclick="addOrderLineItem()">
            <i class="fa-solid fa-plus pms-text-emerald-600"></i> Add Item
          </button>
        </div>

        <!-- Dynamic Order Line Items -->
        <div id="order-line-items-container" class="pms-space-y-2-5">
          <!-- Populated by JS -->
        </div>

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3 mt-3">
          <div class="pms-space-y-1-5">
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700">Billing &amp; Settlement *</label>
            <select name="payment_status" id="ro-payment-status" required class="w-100 pms-text-xs fw-medium py-2 pms-px-3 border pms-border-slate-200 rounded-2">
              <option value="Charged to Room Folio">Charged to Room Folio (Bill at Checkout)</option>
              <option value="Paid Cash">Cash Paid upon Delivery</option>
              <option value="Paid UPI/Card">Digital UPI / POS Card Paid</option>
              <option value="Pending">Pending Collection</option>
            </select>
          </div>
          <div class="pms-space-y-1-5">
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700">Delivery Staff / Order Taker</label>
            <input type="text" name="served_by" placeholder="Server Name" value="Room Service Desk" class="w-100 pms-text-xs fw-medium py-2 pms-px-3 border pms-border-slate-200 rounded-2 pms-focus-outline-hidden pms-focus-border-emerald-500">
          </div>
        </div>

        <div class="pms-space-y-1-5 mt-3">
          <label class="d-block pms-text-xs fw-bold pms-text-slate-700">Service / Delivery Instructions</label>
          <textarea name="special_instructions" rows="2" placeholder="e.g. Send extra towels, laundry pickup at 8:30 PM" class="w-100 pms-text-xs fw-medium pms-p-2-5 border pms-border-slate-200 rounded-2 pms-focus-outline-hidden pms-focus-border-emerald-500"></textarea>
        </div>

        <!-- Order Total Summary -->
        <div class="pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-p-3-5 d-flex justify-content-between align-items-center mt-3">
          <div>
            <div class="pms-text-11px pms-text-slate-500">Subtotal + <span id="label-extra-service-gst">{{ rtrim(rtrim(number_format($defaultGstExtraServices ?? 5, 2), '0'), '.') }}</span>% Service Tax:</div>
            <div class="pms-text-base fw-bold font-monospace pms-text-slate-900 pms-mt-0-5" id="ro-total-display">₹ 0.00</div>
          </div>
          <div class="pms-text-xs fw-bold pms-text-emerald-600 d-inline-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-clock"></i> Est. Delivery: 30-40 Mins
          </div>
        </div>
      </div>
      <div class="srv-modal-footer pms-p-3 pms-sm-px-5 pms-bg-slate-50 border-top pms-border-slate-200 d-flex justify-content-end pms-gap-2-5 align-items-center flex-shrink-0">
        <button type="button" class="btn-ui-secondary pms-py-1-5 px-3 rounded-2 border pms-border-slate-200 bg-white pms-text-slate-600 pms-hover-bg-slate-50 fw-bold pms-text-xs pms-cursor-pointer" onclick="closeSrvModal('modal-new-room-order')">Cancel</button>
        <button type="submit" class="btn-ui-primary pms-py-1-5 pms-px-5 rounded-2 pms-bg-emerald-600 pms-hover-bg-emerald-700 text-white fw-bold pms-text-xs pms-cursor-pointer pms-border-none shadow-sm pms-transition-colors" id="btn-submit-order">
          <i class="fa-solid fa-check"></i> Place Room Order
        </button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL 2: VIEW ORDER DOSSIER -->
<div class="srv-modal-overlay modal-backdrop position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-none align-items-center justify-content-center p-3" id="modal-order-dossier">
  <div class="srv-modal-window modal-window pms-w-600px pms-max-w-95vw pms-max-h-90vh d-flex flex-column rounded-4 overflow-hidden shadow-lg border pms-border-slate-200-80 bg-white">
    <div class="srv-modal-header pms-bg-gradient-to-r pms-from-blue-600 pms-to-indigo-600 p-3 pms-sm-p-5 d-flex justify-content-between align-items-center text-white flex-shrink-0">
      <h3 id="dossier-order-title" class="m-0 pms-text-base fw-bold text-white d-flex align-items-center gap-2"><i class="fa-solid fa-receipt"></i> Room Order Dossier</h3>
      <button type="button" class="srv-modal-close pms-bg-white-20 pms-hover-bg-white-30 text-white pms-w-7-5 pms-h-7-5 rounded-pill pms-text-lg pms-cursor-pointer d-flex align-items-center justify-content-center pms-transition-colors pms-border-none" onclick="closeSrvModal('modal-order-dossier')">&times;</button>
    </div>
    <div class="srv-modal-body p-3 pms-sm-p-5 overflow-y-auto pms-flex-1 pms-bg-slate-50" id="dossier-order-content">
      <!-- Loaded dynamically -->
    </div>
    <div class="srv-modal-footer pms-p-3 pms-sm-px-5 bg-white border-top pms-border-slate-200 d-flex justify-content-end align-items-center flex-shrink-0">
      <button type="button" class="btn-ui-secondary pms-py-1-5 px-3 rounded-2 border pms-border-slate-200 bg-white pms-text-slate-600 pms-hover-bg-slate-50 fw-bold pms-text-xs pms-cursor-pointer" onclick="closeSrvModal('modal-order-dossier')">Close</button>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  const servicesCatalog = @json($services);
  const orderStoreUrl = "{{ route('frontoffice.services.orders.store') }}";
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

  // Tab switching
  function switchServicesTab(tabName) {
    document.querySelectorAll('.srv-tab-pane').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.srv-tab-btn').forEach(btn => btn.classList.remove('active'));

    const targetPane = document.getElementById('srv-tab-' + tabName);
    const targetBtn = document.getElementById('tab-btn-' + tabName);

    if (targetPane) targetPane.style.display = 'block';
    if (targetBtn) targetBtn.classList.add('active');
  }

  // Modal handlers
  function openSrvModal(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'flex';
  }

  function closeSrvModal(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = 'none';
  }

  function openNewRoomOrderModal(initialServiceId = null) {
    document.getElementById('form-room-order').reset();
    document.getElementById('order-line-items-container').innerHTML = '';
    
    // Reset Select2 fields
    if ($('#ro-room-select').data('select2')) {
      $('#ro-room-select').val('').trigger('change');
    }
    if ($('#ro-payment-status').data('select2')) {
      $('#ro-payment-status').val('Charged to Room Folio').trigger('change');
    }
    document.getElementById('ro-guest-display').value = '';

    if (initialServiceId) {
      addOrderLineItem(initialServiceId);
    } else if (servicesCatalog.length > 0) {
      addOrderLineItem(servicesCatalog[0].id);
    } else {
      addOrderLineItem(null);
    }
    calculateRoomOrderTotal();
    openSrvModal('modal-new-room-order');
  }

  function filterCatalogByCategory(cat) {
    document.querySelectorAll('.catalog-service-row').forEach(row => {
      const rowCat = row.getAttribute('data-category') || '';
      row.style.display = (cat === 'all' || rowCat === cat) ? '' : 'none';
    });
  }

  function quickOrderThisService(serviceId, name, price) {
    openNewRoomOrderModal(serviceId);
  }

  function updateRoomOrderGuest() {
    const select = document.getElementById('ro-room-select');
    if (!select || select.selectedIndex < 0) return;
    const opt = select.options[select.selectedIndex];
    const guestInput = document.getElementById('ro-guest-display');
    if (opt && opt.value) {
      guestInput.value = opt.getAttribute('data-guest') || 'In-House Guest';
    } else {
      guestInput.value = '';
    }
  }

  // Order Line Items Builder with Select2
  let itemCounter = 0;
  function addOrderLineItem(selectedServiceId = null) {
    itemCounter++;
    const container = document.getElementById('order-line-items-container');
    const row = document.createElement('div');
    row.className = 'order-item-row d-flex align-items-center pms-gap-2-5 pms-bg-slate-50-80 pms-p-2-5 rounded-3 border pms-border-slate-200-80 pms-transition-colors pms-hover-border-slate-300';
    row.id = `item-row-${itemCounter}`;

    let optionsHtml = '<option value="">-- Search &amp; Choose Hotel Service / Food Item --</option>';
    servicesCatalog.forEach(s => {
      const isSelected = selectedServiceId && String(s.id) === String(selectedServiceId) ? 'selected' : '';
      optionsHtml += `<option value="${s.id}" data-price="${s.price}" data-name="${s.name}" ${isSelected}>[${s.code || 'SRV'}] ${s.name} (₹ ${parseFloat(s.price).toFixed(2)})</option>`;
    });

    row.innerHTML = `
      <div class="flex-[2] pms-min-w-0">
        <select class="item-service-select w-100" id="item-service-select-${itemCounter}">
          ${optionsHtml}
        </select>
        <input type="hidden" name="items[${itemCounter}][service_id]" id="input-service-id-${itemCounter}" value="${selectedServiceId || ''}">
        <input type="text" name="items[${itemCounter}][name]" id="input-item-name-${itemCounter}" placeholder="Custom item description" class="d-none pms-px-2-5 pms-py-1-5 border pms-border-slate-300 rounded-2 pms-text-xs w-100 pms-mt-1-5 pms-focus-ring-1 pms-focus-ring-indigo-500 pms-focus-border-indigo-500 pms-box-border">
      </div>
      <div class="pms-w-24 flex-shrink-0">
        <input type="number" step="0.01" name="items[${itemCounter}][price]" id="input-item-price-${itemCounter}" placeholder="Price" value="0.00" onkeyup="calculateRoomOrderTotal()" onchange="calculateRoomOrderTotal()" class="pms-px-2-5 py-2 border pms-border-slate-300 rounded-2 pms-text-xs w-100 font-monospace fw-bold pms-text-slate-800 pms-focus-ring-1 pms-focus-ring-indigo-500 pms-focus-border-indigo-500 pms-box-border text-end">
      </div>
      <div class="pms-w-16 flex-shrink-0">
        <input type="number" name="items[${itemCounter}][quantity]" id="input-item-qty-${itemCounter}" value="1" min="1" onkeyup="calculateRoomOrderTotal()" onchange="calculateRoomOrderTotal()" class="pms-px-2-5 py-2 border pms-border-slate-300 rounded-2 pms-text-xs w-100 font-monospace fw-bold pms-text-slate-800 text-center pms-focus-ring-1 pms-focus-ring-indigo-500 pms-focus-border-indigo-500 pms-box-border">
      </div>
      <button type="button" onclick="removeOrderLineItem(${itemCounter})" class="pms-bg-rose-50 border pms-border-rose-200 pms-text-rose-600 pms-hover-bg-rose-100 pms-hover-text-rose-700 pms-w-8-5 pms-h-8-5 rounded-2 pms-cursor-pointer d-flex align-items-center justify-content-center flex-shrink-0 pms-transition-colors shadow-sm" title="Remove Item">
        <i class="fa-solid fa-trash-can pms-text-xs"></i>
      </button>
    `;

    container.appendChild(row);

    const currIdx = itemCounter;
    $(`#item-service-select-${currIdx}`).select2({
      dropdownParent: $('#modal-new-room-order'),
      width: '100%',
      placeholder: 'Search dish, laundry, amenity...'
    }).on('select2:select change', function() {
      onServiceSelectChange(currIdx);
    });

    if (selectedServiceId) {
      $(`#item-service-select-${currIdx}`).val(selectedServiceId).trigger('change');
    }
  }

  function removeOrderLineItem(index) {
    if ($(`#item-service-select-${index}`).data('select2')) {
      $(`#item-service-select-${index}`).select2('destroy');
    }
    const row = document.getElementById(`item-row-${index}`);
    if (row) row.remove();
    calculateRoomOrderTotal();
  }

  function onServiceSelectChange(index) {
    const row = document.getElementById(`item-row-${index}`);
    if (!row) return;
    const select = row.querySelector('.item-service-select');
    if (!select || select.selectedIndex < 0) return;
    const selectedOpt = select.options[select.selectedIndex];
    const nameInput = document.getElementById(`input-item-name-${index}`);
    const priceInput = document.getElementById(`input-item-price-${index}`);
    const serviceIdInput = document.getElementById(`input-service-id-${index}`);

    if (selectedOpt && selectedOpt.value) {
      nameInput.value = selectedOpt.getAttribute('data-name');
      priceInput.value = selectedOpt.getAttribute('data-price');
      serviceIdInput.value = selectedOpt.value;
      nameInput.style.display = 'none';
      nameInput.classList.add('d-none');
    } else {
      nameInput.style.display = 'block';
      nameInput.classList.remove('d-none');
      serviceIdInput.value = '';
    }

    calculateRoomOrderTotal();
  }

  function calculateRoomOrderTotal() {
    let subtotal = 0;
    const rows = document.querySelectorAll('.order-item-row');
    rows.forEach(r => {
      const price = parseFloat(r.querySelector('[id^="input-item-price-"]').value) || 0;
      const qty = parseInt(r.querySelector('[id^="input-item-qty-"]').value) || 1;
      subtotal += (price * qty);
    });

    const extraServicesGstRate = {{ (float) ($defaultGstExtraServices ?? 5.00) }};
    const tax = (subtotal * extraServicesGstRate) / 100;
    const total = subtotal + tax;

    document.getElementById('ro-total-display').innerText = `₹ ${total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  }

  // Filter orders
  function filterOrdersTable() {
    const q = document.getElementById('order-search-box').value.toLowerCase().trim();
    const st = document.getElementById('filter-order-status').value;

    const rows = document.querySelectorAll('#orders-table-body tr[data-order]');
    rows.forEach(r => {
      const order = r.getAttribute('data-order') || '';
      const room = r.getAttribute('data-room') || '';
      const guest = r.getAttribute('data-guest') || '';
      const status = r.getAttribute('data-status') || '';

      const matchQ = !q || order.includes(q) || room.includes(q) || guest.includes(q);
      const matchSt = st === 'all' || status === st;

      r.style.display = (matchQ && matchSt) ? '' : 'none';
    });
  }

  // Submit Order via AJAX
  async function submitRoomOrder(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const submitBtn = document.getElementById('btn-submit-order');
    submitBtn.disabled = true;

    try {
      const response = await fetch(orderStoreUrl, {
        method: "POST",
        headers: {
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json'
        },
        body: formData
      });

      const res = await response.json();
      if (response.ok && res.success) {
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(res.message, 'success');
        } else {
          alert(res.message);
        }
        closeSrvModal('modal-new-room-order');
        setTimeout(() => location.reload(), 700);
      } else {
        const msg = res.message || (res.errors ? Object.values(res.errors).flat().join('<br>') : 'Error placing room order.');
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(msg, 'error');
        } else {
          alert(msg);
        }
      }
    } catch (err) {
      console.error(err);
      alert('Network or server error.');
    } finally {
      submitBtn.disabled = false;
    }
  }

  // Quick Order Status Update
  async function updateOrderStatusAjax(orderId, newStatus) {
    try {
      const response = await fetch(`{{ url('front-office/services/orders') }}/${orderId}/status`, {
        method: "POST",
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json'
        },
        body: JSON.stringify({ order_status: newStatus })
      });

      const res = await response.json();
      if (response.ok && res.success) {
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(res.message, 'success');
        } else {
          alert(res.message);
        }
        setTimeout(() => location.reload(), 600);
      } else {
        alert(res.message || 'Error updating order status.');
      }
    } catch (err) {
      console.error(err);
      alert('Network error.');
    }
  }

  // View Order Details Dossier
  async function viewOrderDossier(id) {
    try {
      const res = await fetch(`{{ url('front-office/services/orders') }}/${id}`);
      const data = await res.json();
      if (data.success && data.order) {
        const o = data.order;
        document.getElementById('dossier-order-title').innerHTML = `<i class="fa-solid fa-receipt"></i> Order #${o.order_number} (Room ${o.room_number})`;

        let itemsHtml = '';
        o.items.forEach(it => {
          itemsHtml += `
            <div class="d-flex align-items-center justify-content-between py-2 border-bottom pms-border-slate-100 pms-last-border-b-0 pms-text-xs">
              <div class="pms-text-slate-800 fw-medium"><strong class="fw-bold pms-text-slate-900 me-1">${it.quantity}x</strong> ${it.item_name}</div>
              <div class="font-monospace fw-bold pms-text-slate-800">₹ ${parseFloat(it.line_total).toFixed(2)}</div>
            </div>
          `;
        });

        document.getElementById('dossier-order-content').innerHTML = `
          <div class="bs-grid pms-grid-cols-2 pms-gap-2-5 pms-bg-slate-50-80 border pms-border-slate-200-80 pms-p-3 rounded-3 mb-3 pms-text-xs">
            <div class="pms-text-slate-600"><span class="fw-semibold pms-text-slate-800">Guest:</span> ${o.guest_name}</div>
            <div class="pms-text-slate-600"><span class="fw-semibold pms-text-slate-800">Room #:</span> ${o.room_number}</div>
            <div class="pms-text-slate-600"><span class="fw-semibold pms-text-slate-800">Billing:</span> <span class="text-capitalize fw-semibold pms-text-slate-800">${o.payment_status}</span></div>
            <div class="pms-text-slate-600"><span class="fw-semibold pms-text-slate-800">Status:</span> <span class="text-capitalize fw-semibold pms-text-indigo-700">${o.order_status}</span></div>
            <div class="pms-text-slate-600"><span class="fw-semibold pms-text-slate-800">Served By:</span> ${o.served_by || 'Room Service'}</div>
            <div class="pms-text-slate-600"><span class="fw-semibold pms-text-slate-800">Est. Delivery:</span> ${o.delivery_time || '-'}</div>
            <div class="pms-col-span-2 pms-text-slate-600"><span class="fw-semibold pms-text-slate-800">Special Instructions:</span> ${o.special_instructions || 'None'}</div>
          </div>
          <div class="fw-bold pms-text-xs mb-2 pms-text-slate-800 text-uppercase pms-tracking-wider">Order Items</div>
          <div class="bg-white border pms-border-slate-200-80 rounded-3 pms-p-3-5 pms-mb-3 shadow-sm">
            ${itemsHtml}
            <div class="d-flex align-items-center justify-content-between pms-pt-3 fw-bold pms-text-sm pms-text-slate-900 border-top pms-border-slate-200-80 mt-1">
              <div>Total (inc. Tax):</div>
              <div class="font-monospace pms-text-emerald-600 pms-text-base fw-bold">₹ ${parseFloat(o.total_amount).toFixed(2)}</div>
            </div>
          </div>
        `;

        openSrvModal('modal-order-dossier');
      }
    } catch (err) {
      console.error(err);
      alert('Unable to load order dossier.');
    }
  }

  // Initialize Select2 dropdowns on document ready
  $(document).ready(function() {
    // Auto-focus search input when any Select2 opens
    $(document).on('select2:open', () => {
      setTimeout(() => {
        const searchField = document.querySelector('.select2-container--open .select2-search__field');
        if (searchField) searchField.focus();
      }, 50);
    });

    $('#filter-order-status').select2({
      width: '200px',
      placeholder: 'All Order Statuses'
    }).on('select2:select change', function() {
      filterOrdersTable();
    });

    $('#ro-room-select').select2({
      dropdownParent: $('#modal-new-room-order'),
      width: '100%',
      placeholder: 'Search Room # or Guest Name...'
    }).on('select2:select change', function() {
      updateRoomOrderGuest();
    });

    $('#ro-payment-status').select2({
      dropdownParent: $('#modal-new-room-order'),
      width: '100%'
    });

    // Auto open New Room Order modal if URL contains room_id or action=new-order
    const urlParams = new URLSearchParams(window.location.search);
    const qRoomId = urlParams.get('room_id');
    const qRoomNo = urlParams.get('room');
    const qAction = urlParams.get('action');
    if (qAction === 'new-order' || qRoomId || qRoomNo) {
      if (window.history && window.history.replaceState) {
        window.history.replaceState({}, document.title, window.location.pathname);
      }
      setTimeout(() => {
        openNewRoomOrderModal();
        let targetId = null;
        if (qRoomId && $(`#ro-room-select option[value="${qRoomId}"]`).length) {
          targetId = qRoomId;
        } else if (qRoomNo) {
          const opt = $(`#ro-room-select option[data-room="${qRoomNo}"]`);
          if (opt.length) targetId = opt.val();
        } else if (qRoomId) {
          targetId = qRoomId;
        }
        if (targetId) {
          $('#ro-room-select').val(targetId).trigger('change');
        }
      }, 350);
    }
  });
</script>
@endpush
