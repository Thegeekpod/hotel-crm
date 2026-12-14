@extends('admin.layouts.app')

@section('title', 'Hotel Services Master - Hotel Sagar Sonnet PMS')

@section('content')
<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-6">
  <!-- Page Header -->
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div class="d-flex align-items-center pms-gap-3">
      <div class="pms-w-2-5 pms-h-8 pms-bg-indigo-600 rounded-pill"></div>
      <div>
        <h1 class="pms-text-xl pms-lg-text-2xl fw-bolder pms-text-slate-800 pms-tracking-tight">Administrator • Hotel Services Master</h1>
        <p class="pms-text-xs pms-lg-text-sm pms-text-slate-500 fw-medium">Configure chargeable &amp; complimentary hotel guest services, laundry, dining, and pricing units.</p>
      </div>
    </div>
    <div class="d-flex align-items-center pms-gap-2-5">
      <a href="{{ route('admin.services.categories.index') }}" class="pms-h-9-5 px-3 rounded-3 border pms-border-indigo-200 pms-bg-indigo-50-70 pms-hover-bg-indigo-100 pms-text-indigo-700 pms-text-xs fw-bold shadow-sm pms-transition-all d-flex align-items-center gap-2 text-decoration-none">
        <i class="fa-solid fa-tags pms-text-indigo-600"></i> Service Categories
      </a>
      <button type="button" onclick="exportDataCSV()" class="pms-h-9-5 px-3 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold shadow-sm pms-hover-border-slate-300 pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer">
        <i class="fa-solid fa-file-csv pms-text-slate-500"></i> Export CSV
      </button>
    </div>
  </div>

  <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-280px_1fr gap-4 align-items-start">
    @include('admin.includes.sidebar')

    <section class="pms-min-w-0 pms-space-y-6">

      <!-- KPI Stats Cards -->
      <div class="bs-grid pms-grid-cols-2 pms-lg-grid-cols-4 gap-3">
        <div class="bg-white rounded-4 pms-p-4-5 border pms-border-slate-200-80 shadow-sm d-flex align-items-center pms-gap-3-5">
          <div class="pms-w-11 pms-h-11 rounded-3 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0">
            <i class="fa-solid fa-bell-concierge"></i>
          </div>
          <div>
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Total Services</div>
            <div class="pms-text-xl fw-bolder pms-text-slate-800 pms-mt-0-5" id="kpi-total">{{ $stats['total'] ?? count($items) }}</div>
          </div>
        </div>

        <div class="bg-white rounded-4 pms-p-4-5 border pms-border-slate-200-80 shadow-sm d-flex align-items-center pms-gap-3-5">
          <div class="pms-w-11 pms-h-11 rounded-3 pms-bg-emerald-50 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0">
            <i class="fa-solid fa-circle-check"></i>
          </div>
          <div>
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Active Services</div>
            <div class="pms-text-xl fw-bolder pms-text-emerald-600 pms-mt-0-5" id="kpi-active">{{ $stats['active'] ?? 0 }}</div>
          </div>
        </div>

        <div class="bg-white rounded-4 pms-p-4-5 border pms-border-slate-200-80 shadow-sm d-flex align-items-center pms-gap-3-5">
          <div class="pms-w-11 pms-h-11 rounded-3 pms-bg-rose-50 pms-text-rose-600 d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0">
            <i class="fa-solid fa-circle-xmark"></i>
          </div>
          <div>
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Inactive Services</div>
            <div class="pms-text-xl fw-bolder pms-text-rose-600 pms-mt-0-5" id="kpi-inactive">{{ $stats['inactive'] ?? 0 }}</div>
          </div>
        </div>

        <div class="bg-white rounded-4 pms-p-4-5 border pms-border-slate-200-80 shadow-sm d-flex align-items-center pms-gap-3-5">
          <div class="pms-w-11 pms-h-11 rounded-3 pms-bg-amber-50 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0">
            <i class="fa-solid fa-tags"></i>
          </div>
          <div>
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Categories</div>
            <div class="pms-text-xl fw-bolder pms-text-slate-800 pms-mt-0-5" id="kpi-categories">{{ $stats['categories'] ?? 0 }}</div>
          </div>
        </div>
      </div>

      <!-- Main CRUD Container -->
      <div id="crud-view-container" class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">

        <!-- Header Card -->
        <div class="pms-p-5 border-bottom pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 pms-bg-slate-50-50">
          <div>
            <div class="d-flex align-items-center pms-gap-2-5">
              <h2 class="pms-text-base fw-bold pms-text-slate-800 pms-tracking-tight d-flex align-items-center gap-2">
                <i class="fa-solid fa-bell-concierge pms-text-indigo-600"></i> Hotel Services &amp; Facilities Directory
              </h2>
              <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60" id="view-count">{{ count($items) }} Records</span>
            </div>
            <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5">
              Manage in-room dining dishes, laundry tariffs, extra amenities, transport and room add-ons.
            </p>
          </div>
          <button type="button" class="pms-h-9-5 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-shadow-indigo-200 pms-transition-all d-flex align-items-center gap-2 align-self-start align-self-sm-auto pms-cursor-pointer" onclick="openAddModal()">
            <i class="fa-solid fa-plus pms-text-xs"></i> Add New Service
          </button>
        </div>

        <!-- Toolbar -->
        <div class="p-3 border-bottom pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3 bg-white">
          <div class="d-flex flex-wrap align-items-center pms-gap-2-5 pms-flex-1 pms-max-w-xl">
            <div class="position-relative pms-flex-1 pms-min-w-200px">
              <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
              <input type="text" id="table-search" class="w-100 pms-h-9-5 pms-pl-9 pms-pr-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="Search service name, code, category..." value="{{ request('search') }}" oninput="handleSearch(this.value)">
            </div>

            <select id="category-filter" class="pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-700 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" onchange="handleCategoryFilter(this.value)">
              <option value="all">All Categories</option>
              @foreach($allCategories ?? [] as $cat)
                <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
              @endforeach
            </select>

            <select id="status-filter" class="pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-700 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" onchange="handleStatusFilter(this.value)">
              <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
              <option value="Active" {{ request('status') === 'Active' ? 'selected' : '' }}>Active</option>
              <option value="Inactive" {{ request('status') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
          </div>

          <div class="d-flex align-items-center gap-2">
            <button type="button" class="pms-h-9-5 pms-px-3-5 rounded-3 pms-bg-rose-600 pms-hover-bg-rose-700 text-white pms-text-xs fw-bold shadow-sm pms-transition-all d-none align-items-center gap-2 pms-cursor-pointer" id="btn-bulk-delete" onclick="handleBulkDelete()">
              <i class="fa-solid fa-trash-can pms-text-xs"></i> Delete Selected (<span id="bulk-selected-count">0</span>)
            </button>
            <button type="button" class="pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer" onclick="exportDataCSV()">
              <i class="fa-solid fa-file-csv pms-text-slate-500 pms-text-xs"></i> Export
            </button>
            <button type="button" class="pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer" onclick="location.reload()">
              <i class="fa-solid fa-rotate pms-text-slate-500 pms-text-xs"></i> Refresh
            </button>
          </div>
        </div>

        <!-- Data Table -->
        <div class="overflow-x-auto">
          <table class="w-100 text-start pms-border-collapse" id="crud-table">
            <thead>
              <tr class="border-bottom pms-border-slate-200 pms-bg-slate-50-80 pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-500">
                <th class="pms-w-10 px-3 pms-py-3-5 text-center">
                  <input type="checkbox" id="select-all-check" onchange="toggleSelectAll(this)" class="pms-cursor-pointer pms-w-4 pms-h-4 rounded-1 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-border-slate-300">
                </th>
                <th class="pms-w-12 pms-px-3 pms-py-3-5 pms-text-slate-400 font-monospace">#</th>
                <th class="px-3 pms-py-3-5 pms-min-w-200px">Service Name &amp; Code</th>
                <th class="px-3 pms-py-3-5 pms-min-w-130px">Category</th>
                <th class="px-3 pms-py-3-5 text-end pms-min-w-100px">Rate (₹)</th>
                <th class="px-3 pms-py-3-5 pms-min-w-100px">Billing Unit</th>
                <th class="px-3 pms-py-3-5 pms-min-w-160px">Description</th>
                <th class="px-3 pms-py-3-5 text-center pms-min-w-100px">Status</th>
                <th class="px-3 pms-py-3-5 text-end pms-w-28">Actions</th>
              </tr>
            </thead>
            <tbody id="table-body" class="pms-divide-y pms-divide-slate-100 pms-text-xs fw-medium pms-text-slate-700">
              @forelse($items as $idx => $item)
                <tr class="pms-hover-bg-slate-50-70 pms-transition-colors" data-id="{{ $item->id }}" id="row-service-{{ $item->id }}">
                  <td class="px-3 pms-py-3 text-center">
                    <input type="checkbox" class="row-select-check pms-cursor-pointer pms-w-4 pms-h-4 rounded-1 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-border-slate-300" value="{{ $item->id }}" onchange="handleRowSelect(this, '{{ $item->id }}')">
                  </td>
                  <td class="pms-px-3 pms-py-3 font-monospace fw-bold pms-text-slate-400 pms-text-11px">
                    {{ $idx + 1 }}
                  </td>
                  <td class="px-3 pms-py-3">
                    <div class="fw-bold pms-text-slate-800 pms-text-xs">{{ $item->name }}</div>
                    <div class="pms-text-10px pms-text-slate-400 font-monospace pms-mt-0-5">
                      {{ $item->code ?: 'SRV-' . sprintf('%04d', $item->id) }}
                    </div>
                  </td>
                  <td class="px-3 pms-py-3">
                    <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-60">
                      <i class="fa-solid fa-tag pms-text-9px"></i>
                      {{ $item->category ?: 'General' }}
                    </span>
                  </td>
                  <td class="px-3 pms-py-3 text-end font-monospace fw-bold pms-text-slate-800 pms-text-xs">
                    @if((float)$item->price <= 0)
                      <span class="pms-text-emerald-600 fw-bold pms-text-11px">Complimentary</span>
                    @else
                      ₹ {{ number_format($item->price, 2) }}
                    @endif
                  </td>
                  <td class="px-3 pms-py-3">
                    <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-text-11px fw-semibold pms-bg-slate-100 pms-text-slate-600">
                      {{ $item->unit ?: 'Per Order' }}
                    </span>
                  </td>
                  <td class="px-3 pms-py-3 pms-text-slate-500 pms-text-11px">
                    {{ Str::limit($item->description, 50) ?: '-' }}
                  </td>
                  <td class="px-3 pms-py-3 text-center">
                    @if($item->status === 'Active')
                      <button type="button" class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60 pms-cursor-pointer" onclick="toggleServiceStatus({{ $item->id }})" title="Click to toggle status">
                        <i class="fa-solid fa-circle-check pms-text-9px"></i> Active
                      </button>
                    @else
                      <button type="button" class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-60 pms-cursor-pointer" onclick="toggleServiceStatus({{ $item->id }})" title="Click to toggle status">
                        <i class="fa-solid fa-circle-xmark pms-text-9px"></i> Inactive
                      </button>
                    @endif
                  </td>
                  <td class="px-3 pms-py-3 text-end">
                    <div class="d-inline-flex align-items-center gap-1 justify-content-end">
                      <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-text-slate-500 pms-hover-text-indigo-600 pms-hover-bg-indigo-50 border pms-border-slate-200 pms-transition-all d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="openEditModal({{ $item->id }})" title="Edit Service">
                        <i class="fa-solid fa-pen pms-text-xs"></i>
                      </button>
                      <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-text-slate-500 pms-hover-text-rose-600 pms-hover-bg-rose-50 border pms-border-slate-200 pms-transition-all d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="deleteItem({{ $item->id }})" title="Delete Service">
                        <i class="fa-solid fa-trash pms-text-xs"></i>
                      </button>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="9" class="px-4 py-5 text-center pms-text-slate-400">
                    <i class="fa-solid fa-inbox pms-text-3xl mb-2 pms-text-slate-300 d-block"></i>
                    No hotel services found matching your filters. Click "+ Add New Service" to create one.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <!-- Pagination Bar -->
        <div class="p-3 border-top pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 pms-bg-slate-50-50" id="table-pagination-bar">
          <div class="pms-text-xs pms-text-slate-500 fw-medium" id="pagination-info">
            Showing 1 to {{ count($items) }} of {{ count($items) }} records
          </div>
          <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
              <span class="pms-text-xs pms-text-slate-500 fw-semibold">Rows:</span>
              <select id="rows-per-page" class="pms-h-8 pms-px-2-5 rounded-2 border pms-border-slate-200 bg-white pms-text-xs fw-bold pms-text-slate-700 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" onchange="handlePageSizeChange(this.value)">
                <option value="10" selected>10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="all">All</option>
              </select>
            </div>
            <div class="d-flex align-items-center gap-1" id="pagination-nav"></div>
          </div>
        </div>

      </div>
    </section>
  </div>
</main>

<!-- ADD / EDIT SERVICE MODAL -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="crud-modal">
  <div class="w-100 pms-max-w-xl bg-white rounded-4 shadow-lg border pms-border-slate-100 overflow-hidden d-flex flex-column">
    
    <!-- Modal Header -->
    <div class="px-4 py-3 border-bottom pms-border-slate-100 d-flex justify-content-between align-items-center pms-bg-slate-50-50">
      <div class="d-flex align-items-center pms-gap-2-5">
        <span class="pms-w-8 pms-h-8 rounded-3 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-sm">
          <i class="fa-solid fa-bell-concierge"></i>
        </span>
        <div>
          <h3 class="pms-text-base fw-bold pms-text-slate-800" id="modal-title">Add Hotel Service</h3>
          <p class="pms-text-11px pms-text-slate-400">Configure chargeable or complimentary hotel guest service</p>
        </div>
      </div>
      <button type="button" onclick="closeModal('crud-modal')" class="pms-w-8 pms-h-8 rounded-2 pms-text-slate-400 pms-hover-text-slate-600 pms-hover-bg-slate-100 pms-transition-colors d-flex align-items-center justify-content-center pms-cursor-pointer pms-text-base">&times;</button>
    </div>

    <!-- Modal Form -->
    <form id="crud-form" onsubmit="handleFormSubmit(event)">
      <input type="hidden" id="item-id" value="">

      <div class="p-4 pms-space-y-4 pms-bg-slate-50-50">

        <!-- Row 1: Name and Code -->
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2fr_1fr gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5" for="form-name">Service Name <span class="pms-text-rose-500">*</span></label>
            <input type="text" id="form-name" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="e.g. Continental Breakfast Tray" required>
          </div>

          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5" for="form-code">Service Code</label>
            <input type="text" id="form-code" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white font-monospace pms-text-xs fw-bold pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all text-uppercase" placeholder="e.g. RS-01">
          </div>
        </div>

        <!-- Row 2: Category and Charge Unit -->
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
          <div>
            <div class="d-flex align-items-center justify-content-between pms-mb-1-5">
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700" for="form-category">Category <span class="pms-text-rose-500">*</span></label>
              <a href="{{ route('admin.services.categories.index') }}" class="pms-text-11px fw-bold pms-text-indigo-600 pms-hover-underline text-decoration-none">+ Manage Categories</a>
            </div>
            <select id="form-category" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" required>
              @forelse(($activeCategories ?? $serviceCategories ?? []) as $catObj)
                <option value="{{ $catObj->name }}" data-category-id="{{ $catObj->id }}">{{ $catObj->name }}</option>
              @empty
                @foreach(($allCategories ?? ['Room Dining', 'Laundry & Dry Clean', 'Concierge & Transport', 'Room Addon', 'Spa & Wellness', 'Banquet Addon', 'Housekeeping Amenity']) as $cat)
                  <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
              @endforelse
            </select>
          </div>

          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5" for="form-unit">Pricing Unit / Serving <span class="pms-text-rose-500">*</span></label>
            <select id="form-unit" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" required>
              <option value="Per Order">Per Order</option>
              <option value="Per Item">Per Item</option>
              <option value="Per Piece">Per Piece</option>
              <option value="Per Pair">Per Pair</option>
              <option value="Per Person">Per Person</option>
              <option value="Per Cup">Per Cup</option>
              <option value="Per Platter">Per Platter</option>
              <option value="Per Trip">Per Trip</option>
              <option value="Per Night">Per Night</option>
              <option value="Per Hour">Per Hour</option>
              <option value="Per Session">Per Session</option>
              <option value="Complementary">Complementary (Free)</option>
            </select>
          </div>
        </div>

        <!-- Row 3: Rate and Status -->
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5" for="form-price">Rate / Price (₹) <span class="pms-text-rose-500">*</span></label>
            <input type="number" step="0.01" min="0" id="form-price" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white font-monospace fw-bold pms-text-xs pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="0.00" required>
          </div>

          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5" for="form-status">Status <span class="pms-text-rose-500">*</span></label>
            <select id="form-status" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" required>
              <option value="Active">Active</option>
              <option value="Inactive">Inactive</option>
            </select>
          </div>
        </div>

        <!-- Row 4: Description -->
        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5" for="form-desc">Description / Menu Details</label>
          <textarea id="form-desc" rows="3" placeholder="Brief service description, ingredients, delivery guidelines or timing for front desk staff..." class="w-100 pms-p-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all"></textarea>
        </div>

      </div>

      <!-- Modal Footer -->
      <div class="px-4 pms-py-3-5 bg-white border-top pms-border-slate-100 d-flex justify-content-end align-items-center pms-gap-2-5">
        <button type="button" class="pms-h-9-5 px-3 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer" onclick="closeModal('crud-modal')">Cancel</button>
        <button type="submit" class="pms-h-9-5 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-shadow-indigo-200 pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer" id="btn-save">
          <i class="fa-solid fa-floppy-disk pms-text-xs"></i> Save Service
        </button>
      </div>

    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
  let tableRecords = @json($items);
  let allCategories = @json($allCategories ?? []);
  const baseUrl = "{{ url('admin/services') }}";
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

  let searchQuery = '';
  let categoryFilter = 'all';
  let statusFilter = 'all';
  let currentPage = 1;
  let pageSize = 10;
  let selectedIds = new Set();

  function escapeHtml(str) {
    if (!str) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  let searchDebounceTimer = null;
  function handleSearch(val) {
    searchQuery = (val || '').toLowerCase().trim();
    currentPage = 1;
    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(() => {
      renderTable();
    }, 200);
  }

  function handleCategoryFilter(val) {
    categoryFilter = val;
    currentPage = 1;
    renderTable();
  }

  function handleStatusFilter(val) {
    statusFilter = val;
    currentPage = 1;
    renderTable();
  }

  function handlePageSizeChange(val) {
    pageSize = val === 'all' ? 'all' : parseInt(val, 10);
    currentPage = 1;
    renderTable();
  }

  function goToPage(p) {
    currentPage = p;
    renderTable();
  }

  function getFilteredRecords() {
    return tableRecords.filter(item => {
      const matchSearch = !searchQuery || 
        (item.name || '').toLowerCase().includes(searchQuery) ||
        (item.code || '').toLowerCase().includes(searchQuery) ||
        (item.category || '').toLowerCase().includes(searchQuery) ||
        (item.description || '').toLowerCase().includes(searchQuery);

      const matchCategory = categoryFilter === 'all' || item.category === categoryFilter;
      const matchStatus = statusFilter === 'all' || item.status === statusFilter;

      return matchSearch && matchCategory && matchStatus;
    });
  }

  function renderTable() {
    const filtered = getFilteredRecords();
    const tbody = document.getElementById('table-body');
    const viewCount = document.getElementById('view-count');
    if (viewCount) viewCount.textContent = `${filtered.length} Records`;

    document.getElementById('kpi-total').textContent = tableRecords.length;
    document.getElementById('kpi-active').textContent = tableRecords.filter(r => r.status === 'Active').length;
    document.getElementById('kpi-inactive').textContent = tableRecords.filter(r => r.status === 'Inactive').length;
    const cats = [...new Set(tableRecords.map(r => r.category).filter(Boolean))];
    document.getElementById('kpi-categories').textContent = cats.length;

    if (filtered.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="9" class="px-4 py-5 text-center pms-text-slate-400">
            <i class="fa-solid fa-inbox pms-text-3xl mb-2 pms-text-slate-300 d-block"></i>
            No services found matching your filters. Click "+ Add New Service" to create one.
          </td>
        </tr>
      `;
      document.getElementById('pagination-info').textContent = 'Showing 0 records';
      document.getElementById('pagination-nav').innerHTML = '';
      updateBulkActionUI();
      return;
    }

    let displayList = filtered;
    let totalPages = 1;
    if (pageSize !== 'all') {
      totalPages = Math.ceil(filtered.length / pageSize) || 1;
      if (currentPage > totalPages) currentPage = totalPages;
      const startIdx = (currentPage - 1) * pageSize;
      displayList = filtered.slice(startIdx, startIdx + pageSize);
      const endIdx = Math.min(startIdx + pageSize, filtered.length);
      document.getElementById('pagination-info').innerHTML = `Showing <strong class="pms-text-slate-800">${startIdx + 1}</strong> to <strong class="pms-text-slate-800">${endIdx}</strong> of <strong class="pms-text-slate-800">${filtered.length}</strong> records`;
    } else {
      document.getElementById('pagination-info').innerHTML = `Showing all <strong class="pms-text-slate-800">${filtered.length}</strong> records`;
    }

    tbody.innerHTML = displayList.map((item, idx) => {
      const globalIdx = pageSize === 'all' ? (idx + 1) : ((currentPage - 1) * pageSize + idx + 1);
      const isChecked = selectedIds.has(String(item.id));

      const priceVal = parseFloat(item.price || 0);
      const priceHtml = priceVal <= 0
        ? `<span class="pms-text-emerald-600 fw-bold pms-text-11px">Complimentary</span>`
        : `₹ ${priceVal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

      const statusBadge = item.status === 'Active'
        ? `<button type="button" class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60 pms-cursor-pointer" onclick="toggleServiceStatus(${item.id})" title="Click to toggle status"><i class="fa-solid fa-circle-check pms-text-9px"></i> Active</button>`
        : `<button type="button" class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-60 pms-cursor-pointer" onclick="toggleServiceStatus(${item.id})" title="Click to toggle status"><i class="fa-solid fa-circle-xmark pms-text-9px"></i> Inactive</button>`;

      return `
        <tr class="pms-hover-bg-slate-50-70 pms-transition-colors" data-id="${item.id}" id="row-service-${item.id}">
          <td class="px-3 pms-py-3 text-center">
            <input type="checkbox" class="row-select-check pms-cursor-pointer pms-w-4 pms-h-4 rounded-1 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-border-slate-300" value="${item.id}" ${isChecked ? 'checked' : ''} onchange="handleRowSelect(this, '${item.id}')">
          </td>
          <td class="pms-px-3 pms-py-3 font-monospace fw-bold pms-text-slate-400 pms-text-11px">
            ${globalIdx}
          </td>
          <td class="px-3 pms-py-3">
            <div class="fw-bold pms-text-slate-800 pms-text-xs">${escapeHtml(item.name)}</div>
            <div class="pms-text-10px pms-text-slate-400 font-monospace pms-mt-0-5">
              ${escapeHtml(item.code || ('SRV-' + String(item.id).padStart(4, '0')))}
            </div>
          </td>
          <td class="px-3 pms-py-3">
            <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-60">
              <i class="fa-solid fa-tag pms-text-9px"></i>
              ${escapeHtml(item.category || 'General')}
            </span>
          </td>
          <td class="px-3 pms-py-3 text-end font-monospace fw-bold pms-text-slate-800 pms-text-xs">
            ${priceHtml}
          </td>
          <td class="px-3 pms-py-3">
            <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-text-11px fw-semibold pms-bg-slate-100 pms-text-slate-600">
              ${escapeHtml(item.unit || 'Per Order')}
            </span>
          </td>
          <td class="px-3 pms-py-3 pms-text-slate-500 pms-text-11px">
            ${escapeHtml(item.description ? item.description.substring(0, 50) : '-')}
          </td>
          <td class="px-3 pms-py-3 text-center">
            ${statusBadge}
          </td>
          <td class="px-3 pms-py-3 text-end">
            <div class="d-inline-flex align-items-center gap-1 justify-content-end">
              <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-text-slate-500 pms-hover-text-indigo-600 pms-hover-bg-indigo-50 border pms-border-slate-200 pms-transition-all d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="openEditModal(${item.id})" title="Edit Service">
                <i class="fa-solid fa-pen pms-text-xs"></i>
              </button>
              <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-text-slate-500 pms-hover-text-rose-600 pms-hover-bg-rose-50 border pms-border-slate-200 pms-transition-all d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="deleteItem(${item.id})" title="Delete Service">
                <i class="fa-solid fa-trash pms-text-xs"></i>
              </button>
            </div>
          </td>
        </tr>
      `;
    }).join('');

    renderPaginationButtons(totalPages);
    updateBulkActionUI();
  }

  function renderPaginationButtons(totalPages) {
    const nav = document.getElementById('pagination-nav');
    if (!nav) return;
    if (pageSize === 'all' || totalPages <= 1) {
      nav.innerHTML = '';
      return;
    }

    let btns = '';
    btns += `<button class="pms-w-8 pms-h-8 rounded-2 border pms-border-slate-200 bg-white pms-text-slate-600 pms-hover-bg-slate-50 pms-text-xs d-flex align-items-center justify-content-center pms-transition-all pms-disabled-opacity-40 pms-disabled-cursor-not-allowed pms-cursor-pointer" ${currentPage === 1 ? 'disabled' : `onclick="goToPage(${currentPage - 1})"`} title="Previous Page"><i class="fa-solid fa-chevron-left pms-text-10px"></i></button>`;

    for (let p = 1; p <= totalPages; p++) {
      if (p === 1 || p === totalPages || (p >= currentPage - 1 && p <= currentPage + 1)) {
        btns += `<button class="pms-w-8 pms-h-8 rounded-2 pms-text-xs fw-bold d-flex align-items-center justify-content-center pms-transition-all pms-cursor-pointer ${p === currentPage ? 'pms-bg-indigo-600 text-white shadow-sm' : 'border pms-border-slate-200 bg-white pms-text-slate-700 pms-hover-bg-slate-50'}" onclick="goToPage(${p})">${p}</button>`;
      } else if (p === currentPage - 2 || p === currentPage + 2) {
        btns += `<span class="pms-w-8 pms-h-8 pms-text-slate-400 pms-text-xs d-flex align-items-center justify-content-center fw-bold">...</span>`;
      }
    }

    btns += `<button class="pms-w-8 pms-h-8 rounded-2 border pms-border-slate-200 bg-white pms-text-slate-600 pms-hover-bg-slate-50 pms-text-xs d-flex align-items-center justify-content-center pms-transition-all pms-disabled-opacity-40 pms-disabled-cursor-not-allowed pms-cursor-pointer" ${currentPage === totalPages ? 'disabled' : `onclick="goToPage(${currentPage + 1})"`} title="Next Page"><i class="fa-solid fa-chevron-right pms-text-10px"></i></button>`;
    nav.innerHTML = btns;
  }

  function openAddModal() {
    document.getElementById('modal-title').textContent = 'Add Hotel Service';
    document.getElementById('item-id').value = '';
    document.getElementById('form-name').value = '';
    document.getElementById('form-code').value = '';
    const catSel = document.getElementById('form-category');
    const defaultCat = catSel && catSel.options.length > 0 ? catSel.options[0].value : '';
    if ($('#form-category').data('select2')) {
      $('#form-category').val(defaultCat).trigger('change');
    } else if (catSel) {
      catSel.value = defaultCat;
    }
    document.getElementById('form-price').value = '0.00';
    if ($('#form-unit').data('select2')) {
      $('#form-unit').val('Per Order').trigger('change');
    } else {
      document.getElementById('form-unit').value = 'Per Order';
    }
    if ($('#form-status').data('select2')) {
      $('#form-status').val('Active').trigger('change');
    } else {
      document.getElementById('form-status').value = 'Active';
    }
    document.getElementById('form-desc').value = '';

    openModal('crud-modal');
  }

  function openEditModal(id) {
    const item = tableRecords.find(r => String(r.id) === String(id));
    if (!item) return;

    document.getElementById('modal-title').textContent = 'Edit Hotel Service';
    document.getElementById('item-id').value = item.id;
    document.getElementById('form-name').value = item.name || '';
    document.getElementById('form-code').value = item.code || '';
    
    if ($('#form-category').find(`option[value="${item.category}"]`).length === 0 && item.category) {
      $('#form-category').append(new Option(item.category, item.category, true, true));
    }
    if ($('#form-category').data('select2')) {
      $('#form-category').val(item.category || 'Room Dining').trigger('change');
    } else {
      document.getElementById('form-category').value = item.category || 'Room Dining';
    }

    document.getElementById('form-price').value = parseFloat(item.price || 0).toFixed(2);
    
    if ($('#form-unit').data('select2')) {
      $('#form-unit').val(item.unit || 'Per Order').trigger('change');
    } else {
      document.getElementById('form-unit').value = item.unit || 'Per Order';
    }
    
    if ($('#form-status').data('select2')) {
      $('#form-status').val(item.status || 'Active').trigger('change');
    } else {
      document.getElementById('form-status').value = item.status || 'Active';
    }
    document.getElementById('form-desc').value = item.description || '';

    openModal('crud-modal');
  }

  async function handleFormSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('item-id').value;
    const name = document.getElementById('form-name').value.trim();
    const code = document.getElementById('form-code').value.trim();
    const catSel = document.getElementById('form-category');
    const selectedCatOpt = (catSel && catSel.selectedIndex >= 0) ? catSel.options[catSel.selectedIndex] : null;
    const serviceCategoryId = selectedCatOpt ? (selectedCatOpt.getAttribute('data-category-id') || null) : null;
    const category = $('#form-category').val() || (catSel ? catSel.value.trim() : '');
    const price = parseFloat(document.getElementById('form-price').value || 0);
    const unit = $('#form-unit').val() || document.getElementById('form-unit').value;
    const status = $('#form-status').val() || document.getElementById('form-status').value;
    const description = document.getElementById('form-desc').value.trim();

    const saveBtn = document.getElementById('btn-save');
    const originalText = saveBtn.innerHTML;
    saveBtn.disabled = true;
    saveBtn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Saving...`;

    try {
      const url = id ? `${baseUrl}/${id}` : baseUrl;
      const method = id ? 'PUT' : 'POST';

      const response = await fetch(url, {
        method: method,
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          name,
          code,
          service_category_id: serviceCategoryId,
          category,
          price,
          unit,
          status,
          description,
        })
      });

      const res = await response.json();

      if (response.ok && res.success) {
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(res.message, 'success');
        } else if (typeof Swal !== 'undefined') {
          Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, timer: 2000, showConfirmButton: false });
        }

        closeModal('crud-modal');

        if (id) {
          const idx = tableRecords.findIndex(r => String(r.id) === String(id));
          if (idx !== -1) {
            tableRecords[idx] = res.service;
          }
        } else {
          tableRecords.unshift(res.service);
        }

        renderTable();
      } else {
        const errorMsg = res.message || (res.errors ? Object.values(res.errors).flat().join('<br>') : 'Validation error.');
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'error', title: 'Save Failed', html: errorMsg });
        } else {
          alert(errorMsg);
        }
      }
    } catch (err) {
      console.error(err);
      alert('Network or server error while saving service.');
    } finally {
      saveBtn.disabled = false;
      saveBtn.innerHTML = originalText;
    }
  }

  async function toggleServiceStatus(id) {
    try {
      const response = await fetch(`${baseUrl}/${id}/toggle-status`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json'
        }
      });
      const res = await response.json();
      if (response.ok && res.success) {
        const item = tableRecords.find(r => String(r.id) === String(id));
        if (item) item.status = res.status;
        renderTable();
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(res.message, 'success');
        }
      }
    } catch (err) {
      console.error(err);
    }
  }

  async function deleteItem(id) {
    const confirmed = typeof Swal !== 'undefined' 
      ? (await Swal.fire({
          title: 'Delete Service?',
          text: 'Are you sure you want to remove this service from directory?',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#ef4444',
          cancelButtonColor: '#64748b',
          confirmButtonText: 'Yes, delete it'
        })).isConfirmed
      : confirm('Are you sure you want to delete this service?');

    if (!confirmed) return;

    try {
      const response = await fetch(`${baseUrl}/${id}`, {
        method: 'DELETE',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json'
        }
      });
      const res = await response.json();
      if (response.ok && res.success) {
        tableRecords = tableRecords.filter(r => String(r.id) !== String(id));
        selectedIds.delete(String(id));
        renderTable();
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(res.message, 'success');
        }
      } else {
        alert(res.message || 'Error deleting service.');
      }
    } catch (err) {
      console.error(err);
      alert('Server error.');
    }
  }

  function handleRowSelect(checkbox, id) {
    if (checkbox.checked) {
      selectedIds.add(String(id));
    } else {
      selectedIds.delete(String(id));
    }
    updateBulkActionUI();
  }

  function toggleSelectAll(masterCheckbox) {
    const checkboxes = document.querySelectorAll('.row-select-check');
    checkboxes.forEach(cb => {
      cb.checked = masterCheckbox.checked;
      if (masterCheckbox.checked) {
        selectedIds.add(String(cb.value));
      } else {
        selectedIds.delete(String(cb.value));
      }
    });
    updateBulkActionUI();
  }

  function updateBulkActionUI() {
    const btn = document.getElementById('btn-bulk-delete');
    const countSpan = document.getElementById('bulk-selected-count');
    if (!btn || !countSpan) return;

    if (selectedIds.size > 0) {
      btn.classList.remove('d-none');
      btn.classList.add('d-inline-flex');
      countSpan.textContent = selectedIds.size;
    } else {
      btn.classList.add('d-none');
      btn.classList.remove('d-inline-flex');
      countSpan.textContent = '0';
    }
  }

  async function handleBulkDelete() {
    if (selectedIds.size === 0) return;

    const confirmed = typeof Swal !== 'undefined'
      ? (await Swal.fire({
          title: `Delete ${selectedIds.size} Services?`,
          text: 'This will permanently remove the selected hotel services.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#ef4444',
          cancelButtonColor: '#64748b',
          confirmButtonText: 'Yes, delete all'
        })).isConfirmed
      : confirm(`Delete ${selectedIds.size} selected services?`);

    if (!confirmed) return;

    try {
      const response = await fetch(`${baseUrl}/bulk-delete`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json'
        },
        body: JSON.stringify({ ids: Array.from(selectedIds) })
      });
      const res = await response.json();
      if (response.ok && res.success) {
        tableRecords = tableRecords.filter(r => !selectedIds.has(String(r.id)));
        selectedIds.clear();
        renderTable();
        const selectAll = document.getElementById('select-all-check');
        if (selectAll) selectAll.checked = false;
        if (typeof PmsAlert !== 'undefined') {
          PmsAlert.toast(res.message, 'success');
        }
      }
    } catch (err) {
      console.error(err);
      alert('Server error.');
    }
  }

  function exportDataCSV() {
    const records = getFilteredRecords();
    if (!records.length) {
      alert('No data to export.');
      return;
    }

    const headers = ['ID', 'Service Name', 'Service Code', 'Category', 'Price (INR)', 'Billing Unit', 'Status', 'Description'];
    const rows = records.map(r => [
      r.id,
      `"${(r.name || '').replace(/"/g, '""')}"`,
      `"${(r.code || '').replace(/"/g, '""')}"`,
      `"${(r.category || '').replace(/"/g, '""')}"`,
      parseFloat(r.price || 0).toFixed(2),
      `"${(r.unit || '').replace(/"/g, '""')}"`,
      r.status,
      `"${(r.description || '').replace(/"/g, '""')}"`
    ]);

    const csvContent = 'data:text/csv;charset=utf-8,' + [headers.join(','), ...rows.map(e => e.join(','))].join('\n');
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement('a');
    link.setAttribute('href', encodedUri);
    link.setAttribute('download', `hotel_services_${new Date().toISOString().slice(0, 10)}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  }

  $(document).ready(function() {
    renderTable();

    $(document).on('select2:open', () => {
      setTimeout(() => {
        const searchField = document.querySelector('.select2-container--open .select2-search__field');
        if (searchField) searchField.focus();
      }, 50);
    });

    $('#category-filter').select2({
      width: '180px',
      placeholder: 'All Categories'
    }).on('select2:select change', function() {
      handleCategoryFilter(this.value);
    });

    $('#status-filter').select2({
      width: '140px',
      placeholder: 'All Statuses'
    }).on('select2:select change', function() {
      handleStatusFilter(this.value);
    });

    $('#form-category').select2({
      dropdownParent: $('#crud-modal'),
      width: '100%',
      tags: true,
      placeholder: 'Search or type category...'
    });

    $('#form-unit').select2({
      dropdownParent: $('#crud-modal'),
      width: '100%',
      placeholder: 'Select pricing unit'
    });

    $('#form-status').select2({
      dropdownParent: $('#crud-modal'),
      width: '100%'
    });
  });
</script>
@endpush
