@extends('admin.layouts.app')

@section('title', 'Room Management Master - Hotel Sagar Sonnet PMS')

@section('content')
<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-6">
  <!-- Page Header -->
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div class="d-flex align-items-center pms-gap-3">
      <div class="pms-w-2-5 pms-h-8 pms-bg-indigo-600 rounded-pill"></div>
      <div>
        <h1 class="pms-text-xl pms-lg-text-2xl fw-bolder pms-text-slate-800 pms-tracking-tight">Administrator • Master Data Management</h1>
        <p class="pms-text-xs pms-lg-text-sm pms-text-slate-500 fw-medium">Configure and manage live records for active hotel modules.</p>
      </div>
    </div>
    <div class="d-flex align-items-center pms-gap-2-5">
      <button type="button" onclick="exportRoomsCSV()" class="pms-h-9-5 px-3 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold shadow-sm pms-hover-border-slate-300 pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer">
        <i class="fa-solid fa-file-csv pms-text-slate-500"></i> Export CSV
      </button>
    </div>
  </div>

  <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-280px_1fr gap-4 align-items-start">
    @include('admin.includes.sidebar')

    <section class="pms-min-w-0 pms-space-y-6">
      
      <!-- Header Card -->
      <div class="pms-p-5 bg-white rounded-4 border pms-border-slate-200-80 shadow-sm d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
        <div>
          <div class="d-flex align-items-center pms-gap-2-5">
            <h2 class="pms-text-base fw-bold pms-text-slate-800 pms-tracking-tight">Room Assets & Master</h2>
            <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-purple-50 pms-text-purple-700 border pms-border-purple-200-60" id="view-count">{{ count($rooms) }} Records</span>
          </div>
          <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5">
            Manage individual room numbers, bedding setups, pax capacities, tariffs, amenities, and room status.
          </p>
        </div>
        <button type="button" class="pms-h-9-5 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-shadow-indigo-200 pms-transition-all d-flex align-items-center gap-2 align-self-start align-self-sm-auto pms-cursor-pointer" onclick="openAddRoomModal()">
          <i class="fa-solid fa-plus-circle pms-text-xs"></i> Add Room Asset
        </button>
      </div>

      <!-- Top 4 KPI Metrics Row -->
      <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-xl-grid-cols-4 gap-3">
        <!-- Card 1: Total Rooms & Status -->
        <div class="position-relative bg-white rounded-4 pms-p-4-5 border pms-border-slate-200-80 shadow-sm overflow-hidden d-flex flex-column justify-content-between">
          <div class="position-absolute top-0 start-0 end-0 pms-h-1 pms-bg-gradient-to-r pms-from-indigo-500 pms-to-purple-500"></div>
          <div class="d-flex align-items-start justify-content-between gap-2">
            <div class="pms-min-w-0 pms-flex-1">
              <span class="pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-400">Room Status & Assets</span>
              <div class="pms-text-2xl fw-bolder pms-text-slate-800 font-monospace mt-1" id="stat-total-rooms">{{ $totalRooms }}</div>
            </div>
            <span class="pms-w-10 pms-h-10 rounded-3 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center flex-shrink-0 pms-text-base">
              <i class="fa-solid fa-door-open"></i>
            </span>
          </div>
          <div class="d-flex flex-wrap align-items-center pms-gap-1-5 pms-mt-3 pms-pt-3 border-top pms-border-slate-100" id="stat-status-pills">
            <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60">
              <i class="fa-solid fa-circle-check pms-text-8px"></i> <span id="stat-active-rooms">{{ $activeRooms ?? 0 }}</span> Active
            </span>
            <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-60">
              <i class="fa-solid fa-circle-xmark pms-text-8px"></i> <span id="stat-inactive-rooms">{{ $inactiveRooms ?? 0 }}</span> Inactive
            </span>
          </div>
        </div>

        <!-- Card 2: Category Wise Rooms -->
        <div class="position-relative bg-white rounded-4 pms-p-4-5 border pms-border-slate-200-80 shadow-sm overflow-hidden d-flex flex-column justify-content-between">
          <div class="position-absolute top-0 start-0 end-0 pms-h-1 pms-bg-gradient-to-r pms-from-pink-500 pms-to-rose-500"></div>
          <div class="d-flex align-items-start justify-content-between gap-2">
            <div class="pms-min-w-0 pms-flex-1">
              <span class="pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-400">Category Wise Rooms</span>
              <div class="pms-text-2xl fw-bolder pms-text-rose-600 font-monospace mt-1">
                <span id="stat-category-total-rooms">{{ $totalRooms }}</span>
                <span class="pms-text-xs fw-bold pms-text-slate-400 text-uppercase pms-font-sans">Rooms</span>
              </div>
            </div>
            <span class="pms-w-10 pms-h-10 rounded-3 pms-bg-rose-50 pms-text-rose-600 d-flex align-items-center justify-content-center flex-shrink-0 pms-text-base">
              <i class="fa-solid fa-tags"></i>
            </span>
          </div>
          <div class="d-flex flex-wrap align-items-center pms-gap-1-5 pms-mt-3 pms-pt-3 border-top pms-border-slate-100 pms-max-h-16 overflow-y-auto" id="stat-category-pills">
            @if(isset($categoryWise) && count($categoryWise) > 0)
              @foreach($categoryWise as $cat => $cnt)
                <span class="d-inline-flex align-items-center pms-px-1-5 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-60">
                  {{ $cat }}: <strong class="ms-1 fw-bolder">{{ $cnt }}</strong>
                </span>
              @endforeach
            @else
              <span class="pms-text-11px pms-text-slate-400">All categories</span>
            @endif
          </div>
        </div>

        <!-- Card 3: Floor Wise Rooms -->
        <div class="position-relative bg-white rounded-4 pms-p-4-5 border pms-border-slate-200-80 shadow-sm overflow-hidden d-flex flex-column justify-content-between">
          <div class="position-absolute top-0 start-0 end-0 pms-h-1 pms-bg-gradient-to-r pms-from-blue-500 pms-to-cyan-500"></div>
          <div class="d-flex align-items-start justify-content-between gap-2">
            <div class="pms-min-w-0 pms-flex-1">
              <span class="pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-400">Floor Wise Rooms</span>
              <div class="pms-text-2xl fw-bolder pms-text-sky-600 font-monospace mt-1">
                <span id="stat-floor-total-rooms">{{ $totalRooms }}</span>
                <span class="pms-text-xs fw-bold pms-text-slate-400 text-uppercase pms-font-sans">Rooms</span>
              </div>
            </div>
            <span class="pms-w-10 pms-h-10 rounded-3 pms-bg-sky-50 pms-text-sky-600 d-flex align-items-center justify-content-center flex-shrink-0 pms-text-base">
              <i class="fa-solid fa-layer-group"></i>
            </span>
          </div>
          <div class="d-flex flex-wrap align-items-center pms-gap-1-5 pms-mt-3 pms-pt-3 border-top pms-border-slate-100 pms-max-h-16 overflow-y-auto" id="stat-floor-pills">
            @if(isset($floorWise) && count($floorWise) > 0)
              @foreach($floorWise as $fl => $cnt)
                <span class="d-inline-flex align-items-center pms-px-1-5 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-sky-50 pms-text-sky-700 border pms-border-sky-200-60">
                  Floor {{ $fl }}: <strong class="ms-1 fw-bolder">{{ $cnt }}</strong>
                </span>
              @endforeach
            @else
              <span class="pms-text-11px pms-text-slate-400">All floors</span>
            @endif
          </div>
        </div>

        <!-- Card 4: Amenities Wise Rooms -->
        <div class="position-relative bg-white rounded-4 pms-p-4-5 border pms-border-slate-200-80 shadow-sm overflow-hidden d-flex flex-column justify-content-between">
          <div class="position-absolute top-0 start-0 end-0 pms-h-1 pms-bg-gradient-to-r pms-from-emerald-500 pms-to-teal-500"></div>
          <div class="d-flex align-items-start justify-content-between gap-2">
            <div class="pms-min-w-0 pms-flex-1">
              <span class="pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-400">Amenities Wise Rooms</span>
              <div class="pms-text-2xl fw-bolder pms-text-emerald-600 font-monospace mt-1">
                <span id="stat-amenity-total-rooms">{{ $totalRooms }}</span>
                <span class="pms-text-xs fw-bold pms-text-slate-400 text-uppercase pms-font-sans">Rooms</span>
              </div>
            </div>
            <span class="pms-w-10 pms-h-10 rounded-3 pms-bg-emerald-50 pms-text-emerald-600 d-flex align-items-center justify-content-center flex-shrink-0 pms-text-base">
              <i class="fa-solid fa-wand-magic-sparkles"></i>
            </span>
          </div>
          <div class="d-flex flex-wrap align-items-center pms-gap-1-5 pms-mt-3 pms-pt-3 border-top pms-border-slate-100 pms-max-h-16 overflow-y-auto" id="stat-amenity-pills">
            @if(isset($amenityWise) && count($amenityWise) > 0)
              @foreach($amenityWise as $amn => $cnt)
                <span class="d-inline-flex align-items-center pms-px-1-5 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60">
                  {{ $amn }}: <strong class="ms-1 fw-bolder">{{ $cnt }}</strong>
                </span>
              @endforeach
            @else
              <span class="pms-text-11px pms-text-slate-400">All amenities</span>
            @endif
          </div>
        </div>
      </div>

      <!-- Control & Filter Toolbar -->
      <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm p-3 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between pms-gap-3">
        <!-- Search & Filter Options -->
        <div class="d-flex flex-wrap align-items-center pms-gap-2-5 pms-flex-1">
          <div class="position-relative pms-min-w-180px pms-flex-1 pms-max-w-xs">
            <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
            <input type="text" id="room-search-input" class="w-100 pms-h-9-5 pms-pl-9 pms-pr-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" value="{{ request('search') }}" placeholder="Search room no..." oninput="handleSearch(this.value)">
          </div>

          <select id="category-filter" class="pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-700 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" onchange="handleCategoryFilter(this.value)">
            <option value="ALL">All Categories</option>
            @foreach($categories as $cat)
              <option value="{{ $cat->name }}" {{ request('category') == $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
            @endforeach
          </select>

          <select id="floor-filter" class="pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-700 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" onchange="handleFloorFilter(this.value)">
            <option value="all">All Floors</option>
            @foreach($floors as $fl)
              <option value="{{ $fl->floor }}" {{ request('floor') == $fl->floor ? 'selected' : '' }}>Floor {{ $fl->floor }}</option>
            @endforeach
          </select>

          <select id="status-filter" class="pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-700 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" onchange="handleStatusFilter(this.value)">
            <option value="all" {{ request('status', 'all') == 'all' ? 'selected' : '' }}>All Status</option>
            <option value="Active" {{ request('status') == 'Active' ? 'selected' : '' }}>Active</option>
            <option value="Inactive" {{ request('status') == 'Inactive' ? 'selected' : '' }}>Inactive</option>
          </select>

          <select id="amenity-filter" class="pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-700 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" onchange="handleAmenityFilter(this.value)">
            <option value="all" {{ request('amenity', 'all') == 'all' ? 'selected' : '' }}>All Amenities</option>
            @foreach($amenities as $amn)
              <option value="{{ $amn->name }}" {{ request('amenity') == $amn->name ? 'selected' : '' }}>{{ $amn->name }}</option>
            @endforeach
          </select>
        </div>

        <!-- Action Tools -->
        <div class="d-flex align-items-center gap-2 align-self-end pms-lg-self-auto">
          <!-- View Toggle -->
          <div class="d-flex align-items-center p-1 pms-bg-slate-100 rounded-3">
            <button type="button" class="pms-h-7-5 pms-px-3 rounded-2 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer bg-white pms-text-indigo-600 shadow-sm" id="btn-view-table" onclick="setViewMode('table')" title="Table View">
              <i class="fa-solid fa-table-list me-1"></i> Table
            </button>
            <button type="button" class="pms-h-7-5 pms-px-3 rounded-2 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer pms-text-slate-600 pms-hover-text-slate-900" id="btn-view-grid" onclick="setViewMode('grid')" title="Cards Grid View">
              <i class="fa-solid fa-border-all me-1"></i> Grid
            </button>
          </div>

          <!-- Page Size Selector -->
          <div class="d-flex align-items-center pms-gap-1-5">
            <span class="pms-text-11px fw-bold pms-text-slate-400 text-uppercase">Rows:</span>
            <select id="page-size-select" class="pms-h-9-5 pms-px-2-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-bold pms-text-slate-700 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" onchange="handlePageSizeChange(this.value)">
              <option value="10">10</option>
              <option value="20" selected>20</option>
              <option value="100">100</option>
              <option value="all">All</option>
            </select>
          </div>

          <button type="button" id="btn-bulk-delete-rooms" class="pms-h-9-5 pms-px-3-5 rounded-3 pms-bg-rose-600 pms-hover-bg-rose-700 text-white pms-text-xs fw-bold shadow-sm pms-transition-all d-none align-items-center gap-2 pms-cursor-pointer" onclick="handleBulkDeleteRooms()">
            <i class="fa-solid fa-trash-can pms-text-xs"></i> Delete Selected (<span id="bulk-selected-rooms-count">0</span>)
          </button>

          <button type="button" class="pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer" onclick="loadRoomsData()" title="Refresh Data">
            <i class="fa-solid fa-rotate pms-text-slate-500 pms-text-xs"></i>
          </button>
        </div>
      </div>

      <!-- TABLE VIEW CONTAINER -->
      <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden" id="rooms-table-container">
        <div class="overflow-x-auto">
          <table class="w-100 text-start pms-border-collapse">
            <thead>
              <tr class="border-bottom pms-border-slate-200 pms-bg-slate-50-80 pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-500">
                <th class="pms-w-10 px-3 pms-py-3-5 text-center">
                  <input type="checkbox" id="select-all-rooms-check" onchange="toggleSelectAllRooms(this)" class="pms-cursor-pointer pms-w-4 pms-h-4 rounded-1 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-border-slate-300">
                </th>
                <th class="pms-w-12 pms-px-3 pms-py-3-5 pms-text-slate-400 font-monospace">#</th>
                <th class="px-3 pms-py-3-5">Room</th>
                <th class="px-3 pms-py-3-5">Floor</th>
                <th class="px-3 pms-py-3-5">Category</th>
                <th class="px-3 pms-py-3-5">Bedding & Pax</th>
                <th class="px-3 pms-py-3-5">Base Tariff</th>
                <th class="px-3 pms-py-3-5">Status</th>
                <th class="px-3 pms-py-3-5">Amenities</th>
                <th class="px-3 pms-py-3-5 text-end pms-w-36">Actions</th>
              </tr>
            </thead>
            <tbody id="rooms-tbody" class="pms-divide-y pms-divide-slate-100 pms-text-xs fw-medium pms-text-slate-700">
              <!-- Rendered via JavaScript -->
            </tbody>
          </table>
        </div>

        <!-- Table Pagination Footer -->
        <div class="p-3 border-top pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 pms-bg-slate-50-50">
          <div class="pms-text-xs pms-text-slate-500 fw-medium" id="pagination-info">
            Showing 1 to 20 of {{ count($rooms) }} records
          </div>
          <div class="d-flex align-items-center gap-1" id="pagination-nav">
            <!-- Rendered dynamically -->
          </div>
        </div>
      </div>

      <!-- GRID VIEW CONTAINER (Alternative View) -->
      <div id="rooms-grid-container" class="bs-grid pms-grid-cols-1 pms-md-grid-cols-2 pms-xl-grid-cols-3 gap-3 d-none">
        <!-- Dynamically rendered cards -->
      </div>

    </section>
  </div>
</main>

<!-- MODAL 1: Add New Room Asset -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="add-room-modal">
  <div class="w-100 pms-max-w-3xl bg-white rounded-4 shadow-lg border pms-border-slate-100 overflow-hidden d-flex flex-column pms-max-h-92vh">
    <div class="px-4 py-3 border-bottom pms-border-slate-100 d-flex justify-content-between align-items-center pms-bg-slate-50-50">
      <h3 class="pms-text-base fw-bold pms-text-slate-800 d-flex align-items-center pms-gap-2-5">
        <span class="pms-w-8 pms-h-8 rounded-3 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-sm">
          <i class="fa-solid fa-plus-circle"></i>
        </span>
        <span>Add New Room Asset • Hotel Sagar Sonnet</span>
      </h3>
      <button type="button" class="pms-w-8 pms-h-8 rounded-2 pms-text-slate-400 pms-hover-text-slate-600 pms-hover-bg-slate-100 pms-transition-colors d-flex align-items-center justify-content-center pms-cursor-pointer pms-text-base" onclick="closeModal('add-room-modal')">&times;</button>
    </div>
    <form id="add-room-form" onsubmit="handleAddRoom(event)" class="d-flex flex-column pms-flex-1 overflow-hidden">
      <div class="p-4 pms-space-y-4 overflow-y-auto pms-bg-slate-50-50">
        
        <!-- Section 1: Room Identification & Classification -->
        <div class="bg-white pms-p-5 border pms-border-slate-200 rounded-3 pms-space-y-4 shadow-sm">
          <h4 class="pms-text-xs fw-bolder text-uppercase pms-tracking-wider pms-text-indigo-600 d-flex align-items-center gap-2">
            <i class="fa-solid fa-hotel"></i> Room Asset & Classification
          </h4>
          
          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
                Room Number <span class="pms-text-rose-500">*</span>
              </label>
              <input type="text" id="new-room-no" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white font-monospace fw-bold pms-text-sm pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="e.g. 501" required>
            </div>
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
                Floor <span class="pms-text-rose-500">*</span>
              </label>
              <select id="new-room-floor" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" required>
                <option value="">-- Select Floor --</option>
                @foreach($floors as $fl)
                  <option value="{{ $fl->floor }}">Floor {{ $fl->floor }} ({{ $fl->name }})</option>
                @endforeach
              </select>
            </div>
          </div>

          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-3 gap-3">
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
                Room Category <span class="pms-text-rose-500">*</span>
              </label>
              <select id="new-room-cat" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" required onchange="handleCategoryChange(this.value)">
                <option value="">-- Select Category --</option>
                @foreach($categories as $cat)
                  <option value="{{ $cat->name }}" data-bed="{{ $cat->bedding_config }}" data-pax="{{ $cat->pax_capacity }}">{{ $cat->name }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
                Base Tariff (₹ / Night) <span class="pms-text-rose-500">*</span>
              </label>
              <input type="number" id="new-room-rate" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white font-monospace fw-bold pms-text-sm pms-text-indigo-600 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" value="3500" required>
            </div>
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
                Status <span class="pms-text-rose-500">*</span>
              </label>
              <select id="new-room-status" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer">
                <option value="Active" selected>Active</option>
                <option value="Inactive">Inactive</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Section 2: Bedding Setup & Capacity -->
        <div class="bg-white pms-p-5 border pms-border-slate-200 rounded-3 pms-space-y-4 shadow-sm">
          <h4 class="pms-text-xs fw-bolder text-uppercase pms-tracking-wider pms-text-indigo-600 d-flex align-items-center gap-2">
            <i class="fa-solid fa-bed"></i> Bedding Setup & Capacity
          </h4>
          
          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
                Bedding Configuration <span class="pms-text-rose-500">*</span>
              </label>
              <select id="new-room-bed" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer">
                @foreach($beddingConfigs as $bed)
                  <option value="{{ $bed->name }}">{{ $bed->name }}</option>
                @endforeach
              </select>
            </div>

            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
                Pax Capacity <span class="pms-text-11px pms-text-indigo-600 fw-semibold">(Auto-linked)</span>
              </label>
              <div class="pms-h-9-5 pms-px-3 pms-bg-slate-50 border pms-border-slate-200 rounded-3 d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center pms-gap-1-5">
                  <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-sky-50 pms-text-sky-700 border pms-border-sky-200-60">
                    <i class="fa-solid fa-user pms-text-9px"></i> <span id="new-pax-adults-text">2 Adults</span>
                  </span>
                  <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200-60">
                    <i class="fa-solid fa-child pms-text-9px"></i> <span id="new-pax-children-text">1 Child</span>
                  </span>
                </div>
                <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bolder pms-bg-purple-50 pms-text-purple-700 border pms-border-purple-200-60">
                  <i class="fa-solid fa-users pms-text-9px"></i> <span id="new-pax-total-text">Total 3 Pax</span>
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Section: Room Plan / Meal Package -->
        <div class="bg-white pms-p-5 border pms-border-slate-200 rounded-3 pms-space-y-4 shadow-sm">
          <h4 class="pms-text-xs fw-bolder text-uppercase pms-tracking-wider pms-text-indigo-600 d-flex align-items-center gap-2">
            <i class="fa-solid fa-utensils"></i> Meal Plan / Package
          </h4>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
              Plan <span class="pms-text-11px pms-text-slate-400 fw-normal">(Searchable Dropdown)</span>
            </label>
            <select id="new-room-plan" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer">
              <option value="">-- No Plan / Room Only (EP) --</option>
              @foreach($plans as $plan)
                <option value="{{ $plan->id }}">{{ $plan->plan_name }} @if(!empty($plan->short_code))({{ $plan->short_code }})@endif @if($plan->price !== null && $plan->price > 0)- ₹{{ number_format($plan->price, 2) }}@endif</option>
              @endforeach
            </select>
          </div>
        </div>

        <!-- Section 3: Amenities & Features -->
        <div class="bg-white pms-p-5 border pms-border-slate-200 rounded-3 pms-space-y-4 shadow-sm">
          <h4 class="pms-text-xs fw-bolder text-uppercase pms-tracking-wider pms-text-indigo-600 d-flex align-items-center gap-2">
            <i class="fa-solid fa-wand-magic-sparkles"></i> Amenities & Features
          </h4>
          
          <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-md-grid-cols-4 pms-gap-2-5" id="add-amenities-container">
            @foreach($amenities as $amn)
              <label class="d-flex align-items-center pms-gap-2-5 pms-p-2-5 pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-cursor-pointer pms-hover-bg-slate-100 pms-transition-all pms-text-xs fw-semibold pms-text-slate-700">
                <input type="checkbox" name="add_amenities[]" value="{{ $amn->id }}" data-name="{{ $amn->name }}" {{ in_array($amn->name, ['Free Wi-Fi', 'Balcony', 'Smart 55" TV', 'AC']) ? 'checked' : '' }} class="pms-w-4 pms-h-4 rounded-1 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-border-slate-300 pms-cursor-pointer">
                <i class="fa-solid {{ $amn->icon ?: 'fa-check' }} pms-text-indigo-600 pms-text-xs pms-w-4"></i>
                <span class="text-truncate">{{ $amn->name }}</span>
              </label>
            @endforeach
          </div>
        </div>

      </div>

      <div class="px-4 pms-py-3-5 bg-white border-top pms-border-slate-100 d-flex justify-content-end align-items-center pms-gap-2-5">
        <button type="button" class="pms-h-9-5 px-3 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer" onclick="closeModal('add-room-modal')">Cancel</button>
        <button type="submit" class="pms-h-9-5 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-shadow-indigo-200 pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer">
          <i class="fa-solid fa-check pms-text-xs"></i> Register Room Asset
        </button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL 2: Edit Room Asset -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="edit-room-modal">
  <div class="w-100 pms-max-w-3xl bg-white rounded-4 shadow-lg border pms-border-slate-100 overflow-hidden d-flex flex-column pms-max-h-92vh">
    <div class="px-4 py-3 border-bottom pms-border-slate-100 d-flex justify-content-between align-items-center pms-bg-slate-50-50">
      <h3 class="pms-text-base fw-bold pms-text-slate-800 d-flex align-items-center pms-gap-2-5">
        <span class="pms-w-8 pms-h-8 rounded-3 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-sm">
          <i class="fa-solid fa-pen-to-square"></i>
        </span>
        <span>Edit Room Asset: <span id="edit-modal-room-num" class="font-monospace fw-bolder pms-text-indigo-600"></span></span>
      </h3>
      <button type="button" class="pms-w-8 pms-h-8 rounded-2 pms-text-slate-400 pms-hover-text-slate-600 pms-hover-bg-slate-100 pms-transition-colors d-flex align-items-center justify-content-center pms-cursor-pointer pms-text-base" onclick="closeModal('edit-room-modal')">&times;</button>
    </div>
    <form id="edit-room-form" onsubmit="handleSaveEditRoom(event)" class="d-flex flex-column pms-flex-1 overflow-hidden">
      <input type="hidden" id="edit-room-id">
      <div class="p-4 pms-space-y-4 overflow-y-auto pms-bg-slate-50-50">
        
        <!-- Section 1: Room Identification & Classification -->
        <div class="bg-white pms-p-5 border pms-border-slate-200 rounded-3 pms-space-y-4 shadow-sm">
          <h4 class="pms-text-xs fw-bolder text-uppercase pms-tracking-wider pms-text-indigo-600 d-flex align-items-center gap-2">
            <i class="fa-solid fa-hotel"></i> Room Asset & Classification
          </h4>
          
          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
                Room Number <span class="pms-text-rose-500">*</span>
              </label>
              <input type="text" id="edit-room-no" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white font-monospace fw-bold pms-text-sm pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" required>
            </div>
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
                Floor <span class="pms-text-rose-500">*</span>
              </label>
              <select id="edit-room-floor" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" required>
                @foreach($floors as $fl)
                  <option value="{{ $fl->floor }}">Floor {{ $fl->floor }} ({{ $fl->name }})</option>
                @endforeach
              </select>
            </div>
          </div>

          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-3 gap-3">
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
                Room Category <span class="pms-text-rose-500">*</span>
              </label>
              <select id="edit-room-cat" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" required>
                @foreach($categories as $cat)
                  <option value="{{ $cat->name }}" data-bed="{{ $cat->bedding_config }}" data-pax="{{ $cat->pax_capacity }}">{{ $cat->name }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
                Base Tariff (₹ / Night) <span class="pms-text-rose-500">*</span>
              </label>
              <input type="number" id="edit-room-rate" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white font-monospace fw-bold pms-text-sm pms-text-indigo-600 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" required>
            </div>
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
                Status <span class="pms-text-rose-500">*</span>
              </label>
              <select id="edit-room-status" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer">
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Section 2: Bedding Setup & Capacity -->
        <div class="bg-white pms-p-5 border pms-border-slate-200 rounded-3 pms-space-y-4 shadow-sm">
          <h4 class="pms-text-xs fw-bolder text-uppercase pms-tracking-wider pms-text-indigo-600 d-flex align-items-center gap-2">
            <i class="fa-solid fa-bed"></i> Bedding Setup & Capacity
          </h4>
          
          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
                Bedding Configuration <span class="pms-text-rose-500">*</span>
              </label>
              <select id="edit-room-bed" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer">
                @foreach($beddingConfigs as $bed)
                  <option value="{{ $bed->name }}">{{ $bed->name }}</option>
                @endforeach
              </select>
            </div>

            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
                Pax Capacity <span class="pms-text-11px pms-text-indigo-600 fw-semibold">(Auto-linked)</span>
              </label>
              <div class="pms-h-9-5 pms-px-3 pms-bg-slate-50 border pms-border-slate-200 rounded-3 d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center pms-gap-1-5">
                  <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-sky-50 pms-text-sky-700 border pms-border-sky-200-60">
                    <i class="fa-solid fa-user pms-text-9px"></i> <span id="edit-pax-adults-text">2 Adults</span>
                  </span>
                  <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200-60">
                    <i class="fa-solid fa-child pms-text-9px"></i> <span id="edit-pax-children-text">1 Child</span>
                  </span>
                </div>
                <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bolder pms-bg-purple-50 pms-text-purple-700 border pms-border-purple-200-60">
                  <i class="fa-solid fa-users pms-text-9px"></i> <span id="edit-pax-total-text">Total 3 Pax</span>
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Section: Room Plan / Meal Package -->
        <div class="bg-white pms-p-5 border pms-border-slate-200 rounded-3 pms-space-y-4 shadow-sm">
          <h4 class="pms-text-xs fw-bolder text-uppercase pms-tracking-wider pms-text-indigo-600 d-flex align-items-center gap-2">
            <i class="fa-solid fa-utensils"></i> Meal Plan / Package
          </h4>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
              Plan <span class="pms-text-11px pms-text-slate-400 fw-normal">(Searchable Dropdown)</span>
            </label>
            <select id="edit-room-plan" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer">
              <option value="">-- No Plan / Room Only (EP) --</option>
              @foreach($plans as $plan)
                <option value="{{ $plan->id }}">{{ $plan->plan_name }} @if(!empty($plan->short_code))({{ $plan->short_code }})@endif @if($plan->price !== null && $plan->price > 0)- ₹{{ number_format($plan->price, 2) }}@endif</option>
              @endforeach
            </select>
          </div>
        </div>

        <!-- Section 3: Amenities & Features -->
        <div class="bg-white pms-p-5 border pms-border-slate-200 rounded-3 pms-space-y-4 shadow-sm">
          <h4 class="pms-text-xs fw-bolder text-uppercase pms-tracking-wider pms-text-indigo-600 d-flex align-items-center gap-2">
            <i class="fa-solid fa-wand-magic-sparkles"></i> Amenities & Features
          </h4>
          
          <div class="bs-grid pms-grid-cols-2 pms-sm-grid-cols-3 pms-md-grid-cols-4 pms-gap-2-5" id="edit-amenities-container">
            @foreach($amenities as $amn)
              <label class="d-flex align-items-center pms-gap-2-5 pms-p-2-5 pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-cursor-pointer pms-hover-bg-slate-100 pms-transition-all pms-text-xs fw-semibold pms-text-slate-700">
                <input type="checkbox" name="edit_amenities[]" value="{{ $amn->id }}" data-name="{{ $amn->name }}" class="pms-w-4 pms-h-4 rounded-1 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-border-slate-300 pms-cursor-pointer">
                <i class="fa-solid {{ $amn->icon ?: 'fa-check' }} pms-text-indigo-600 pms-text-xs pms-w-4"></i>
                <span class="text-truncate">{{ $amn->name }}</span>
              </label>
            @endforeach
          </div>
        </div>

      </div>

      <div class="px-4 pms-py-3-5 bg-white border-top pms-border-slate-100 d-flex justify-content-end align-items-center pms-gap-2-5">
        <button type="button" class="pms-h-9-5 px-3 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer" onclick="closeModal('edit-room-modal')">Cancel</button>
        <button type="submit" class="pms-h-9-5 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-shadow-indigo-200 pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer">
          <i class="fa-solid fa-check pms-text-xs"></i> Save Changes
        </button>
      </div>
    </form>
  </div>
</div>

<!-- MODAL 3: View Room Details Modal -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="view-room-modal">
  <div class="w-100 pms-max-w-2xl bg-white rounded-4 shadow-lg border pms-border-slate-100 overflow-hidden d-flex flex-column pms-max-h-90vh">
    <div class="px-4 py-3 border-bottom pms-border-slate-100 d-flex justify-content-between align-items-center pms-bg-slate-50-50">
      <h3 class="pms-text-base fw-bold pms-text-slate-800 d-flex align-items-center pms-gap-2-5">
        <span class="pms-w-8 pms-h-8 rounded-3 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-sm">
          <i class="fa-solid fa-door-open"></i>
        </span>
        <span>Room Asset Details</span>
      </h3>
      <button type="button" class="pms-w-8 pms-h-8 rounded-2 pms-text-slate-400 pms-hover-text-slate-600 pms-hover-bg-slate-100 pms-transition-colors d-flex align-items-center justify-content-center pms-cursor-pointer pms-text-base" onclick="closeModal('view-room-modal')">&times;</button>
    </div>
    <div id="view-room-body" class="p-4 pms-space-y-4 overflow-y-auto pms-bg-slate-50-50">
      <!-- Populated dynamically via JavaScript -->
    </div>
    <div class="px-4 pms-py-3-5 bg-white border-top pms-border-slate-100 d-flex justify-content-between align-items-center">
      <div id="view-room-bot-left"></div>
      <button type="button" class="pms-h-9-5 px-3 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer" onclick="closeModal('view-room-modal')">Close</button>
    </div>
  </div>
</div>

<!-- MODAL 4: Room Maintenance Work Order Modal -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="maint-workorder-modal">
  <div class="w-100 pms-max-w-xl bg-white rounded-4 shadow-lg border pms-border-slate-100 overflow-hidden d-flex flex-column">
    <div class="px-4 py-3 border-bottom pms-border-slate-100 d-flex justify-content-between align-items-center pms-bg-slate-50-50">
      <h3 class="pms-text-base fw-bold pms-text-slate-800 d-flex align-items-center pms-gap-2-5">
        <span class="pms-w-8 pms-h-8 rounded-3 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-sm">
          <i class="fa-solid fa-wrench"></i>
        </span>
        <span>Room Maintenance Work Order</span>
      </h3>
      <button type="button" class="pms-w-8 pms-h-8 rounded-2 pms-text-slate-400 pms-hover-text-slate-600 pms-hover-bg-slate-100 pms-transition-colors d-flex align-items-center justify-content-center pms-cursor-pointer pms-text-base" onclick="closeModal('maint-workorder-modal')">&times;</button>
    </div>

    <form id="maint-workorder-form" onsubmit="handleSaveMaintenanceWorkOrder(event)">
      <input type="hidden" id="maint-room-id">
      <div class="p-4 pms-space-y-4 pms-bg-slate-50-50">
        <div class="pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-indigo-600 d-flex align-items-center gap-2">
          <i class="fa-solid fa-hotel"></i> WORK ORDER SPECIFICATIONS
        </div>

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-3 pms-gap-3">
          <div>
            <label class="d-block pms-text-11px fw-bold pms-text-slate-500 text-uppercase mb-1">
              ROOM CATEGORY
            </label>
            <input type="text" id="maint-room-cat" class="w-100 pms-h-9 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-100 fw-semibold pms-text-xs pms-text-slate-700 pms-cursor-not-allowed" readonly>
          </div>
          <div>
            <label class="d-block pms-text-11px fw-bold pms-text-slate-500 text-uppercase mb-1">
              FLOOR
            </label>
            <input type="text" id="maint-room-floor" class="w-100 pms-h-9 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-100 fw-semibold pms-text-xs pms-text-slate-700 pms-cursor-not-allowed" readonly>
          </div>
          <div>
            <label class="d-block pms-text-11px fw-bold pms-text-slate-500 text-uppercase mb-1">
              ROOM NUMBER
            </label>
            <input type="text" id="maint-room-no-display" class="w-100 pms-h-9 pms-px-3 rounded-3 border pms-border-slate-200 pms-bg-slate-100 font-monospace fw-bolder pms-text-xs pms-text-indigo-600 pms-cursor-not-allowed" readonly>
          </div>
        </div>

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
            MAINTENANCE REASON / WORK DESCRIPTION <span class="pms-text-rose-500">*</span>
          </label>
          <input type="text" id="maint-reason" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="e.g. HVAC Air Conditioning & Compressor Service" required>
        </div>

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
              ASSIGNED PERSONNEL
            </label>
            <input type="text" id="maint-engineer" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="e.g. Maintenance Technician">
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
              EXPECTED COMPLETION (DATE & TIME) <span class="pms-text-rose-500">*</span>
            </label>
            <input type="datetime-local" id="maint-completion" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" required>
          </div>
        </div>

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">
            NOTE
          </label>
          <textarea id="maint-note" rows="3" placeholder="Enter special instructions or notes..." class="w-100 pms-p-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all"></textarea>
        </div>

        <div class="pms-bg-amber-50 border pms-border-amber-200 rounded-3 pms-p-3-5 d-flex align-items-center pms-gap-3">
          <i class="fa-solid fa-triangle-exclamation pms-text-amber-600 pms-text-base flex-shrink-0"></i>
          <p class="pms-text-xs pms-text-amber-800 fw-medium">
            Setting this room into Maintenance will automatically prevent new guest check-ins from the Front Desk rack.
          </p>
        </div>
      </div>

      <div class="px-4 pms-py-3-5 bg-white border-top pms-border-slate-100 d-flex justify-content-end align-items-center pms-gap-2-5">
        <button type="button" class="pms-h-9-5 px-3 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer" onclick="closeModal('maint-workorder-modal')">Cancel</button>
        <button type="submit" class="pms-h-9-5 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-shadow-indigo-200 pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer">
          <i class="fa-solid fa-lock pms-text-xs"></i> Put in Maintenance
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
  let roomsData = @json($rooms);
  let selectedRoomIds = new Set();
  const masterCategories = @json($categories);
  const masterFloors = @json($floors);
  const masterAmenities = @json($amenities);
  const beddingConfigsData = @json($beddingConfigs);
  const baseUrl = "{{ route('admin.roommanagement.index') }}";
  const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

  function getAmenityName(val) {
    if (!val) return '';
    if (typeof masterAmenities !== 'undefined' && Array.isArray(masterAmenities)) {
      const found = masterAmenities.find(m => String(m.id) === String(val) || String(m.name).toLowerCase() === String(val).toLowerCase());
      if (found) return found.name;
    }
    return String(val);
  }

  function getPaxDataForBedding(beddingName) {
    const config = beddingConfigsData.find(b => b.name === beddingName);
    if (!config) {
      return { adults: 2, children: 0, total: 2, display: '2 Adults (2 Pax)' };
    }
    const adults = config.max_adults ?? 2;
    const children = config.max_children ?? 0;
    const total = config.max_total ?? (adults + children);
    const display = `${adults} Adult${adults > 1 ? 's' : ''}${children > 0 ? ' + ' + children + ' Child' : ''} (Max ${total} Pax)`;
    return { adults, children, total, display };
  }

  function updateNewRoomPaxCapacity(bedName) {
    const name = bedName || $('#new-room-bed').val();
    const data = getPaxDataForBedding(name);
    const adultsEl = document.getElementById('new-pax-adults-text');
    const childrenEl = document.getElementById('new-pax-children-text');
    const totalEl = document.getElementById('new-pax-total-text');

    if (adultsEl) adultsEl.textContent = `${data.adults} Adult${data.adults > 1 ? 's' : ''}`;
    if (childrenEl) childrenEl.textContent = `${data.children} Child${data.children === 1 ? '' : 'ren'}`;
    if (totalEl) totalEl.textContent = `Total ${data.total} Pax`;
  }

  function updateEditRoomPaxCapacity(bedName) {
    const name = bedName || $('#edit-room-bed').val();
    const data = getPaxDataForBedding(name);
    const adultsEl = document.getElementById('edit-pax-adults-text');
    const childrenEl = document.getElementById('edit-pax-children-text');
    const totalEl = document.getElementById('edit-pax-total-text');

    if (adultsEl) adultsEl.textContent = `${data.adults} Adult${data.adults > 1 ? 's' : ''}`;
    if (childrenEl) childrenEl.textContent = `${data.children} Child${data.children === 1 ? '' : 'ren'}`;
    if (totalEl) totalEl.textContent = `Total ${data.total} Pax`;
  }

  const urlParams = new URLSearchParams(window.location.search);
  let searchQuery = urlParams.get('search') || '{{ request('search') }}' || '';
  let categoryFilter = urlParams.get('category') || '{{ request('category') }}' || 'ALL';
  let floorFilter = urlParams.get('floor') || '{{ request('floor') }}' || 'all';
  let statusFilter = urlParams.get('status') || '{{ request('status') }}' || 'all';
  let amenityFilter = urlParams.get('amenity') || '{{ request('amenity') }}' || 'all';
  let viewMode = urlParams.get('view') || 'table';
  let currentPage = parseInt(urlParams.get('page') || '1', 10);
  let pageSize = urlParams.get('per_page') || '20';

  function updateUrlParams() {
    const params = new URLSearchParams();
    if (searchQuery) params.set('search', searchQuery);
    if (categoryFilter && categoryFilter !== 'ALL') params.set('category', categoryFilter);
    if (floorFilter && floorFilter !== 'all') params.set('floor', floorFilter);
    if (statusFilter && statusFilter !== 'all') params.set('status', statusFilter);
    if (amenityFilter && amenityFilter !== 'all') params.set('amenity', amenityFilter);
    if (viewMode !== 'table') params.set('view', viewMode);
    if (currentPage > 1) params.set('page', currentPage);
    if (pageSize !== '20') params.set('per_page', pageSize);

    const newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
    window.history.replaceState(null, '', newUrl);
  }

  function initSelect2() {
    if (typeof $ !== 'undefined' && $.fn.select2) {
      $('#category-filter').select2({ width: '140px' });
      $('#floor-filter').select2({ width: '130px' });
      $('#status-filter').select2({ width: '130px' });
      $('#amenity-filter').select2({ width: '150px' });

      if (categoryFilter && categoryFilter !== 'ALL') $('#category-filter').val(categoryFilter).trigger('change.select2');
      if (floorFilter && floorFilter !== 'all') $('#floor-filter').val(floorFilter).trigger('change.select2');
      if (statusFilter && statusFilter !== 'all') $('#status-filter').val(statusFilter).trigger('change.select2');
      if (amenityFilter && amenityFilter !== 'all') $('#amenity-filter').val(amenityFilter).trigger('change.select2');

      $('#category-filter').on('change', function() { handleCategoryFilter(this.value); });
      $('#floor-filter').on('change', function() { handleFloorFilter(this.value); });
      $('#status-filter').on('change', function() { handleStatusFilter(this.value); });
      $('#amenity-filter').on('change', function() { handleAmenityFilter(this.value); });

      $('#new-room-floor, #new-room-cat, #new-room-bed, #new-room-status, #new-room-plan').select2({
        dropdownParent: $('#add-room-modal')
      });
      $('#edit-room-floor, #edit-room-cat, #edit-room-bed, #edit-room-status, #edit-room-plan').select2({
        dropdownParent: $('#edit-room-modal')
      });

      $('#new-room-bed').on('change', function() { updateNewRoomPaxCapacity(this.value); });
      $('#edit-room-bed').on('change', function() { updateEditRoomPaxCapacity(this.value); });
    }
  }

  function openAddRoomModal() {
    document.getElementById('new-room-no').value = '';
    document.getElementById('new-room-rate').value = '3500';
    
    if (typeof $ !== 'undefined' && $.fn.select2) {
      $('#new-room-floor').val($('#new-room-floor option:eq(1)').val()).trigger('change');
      $('#new-room-cat').val($('#new-room-cat option:eq(1)').val()).trigger('change');
      const defaultBed = $('#new-room-bed option:eq(0)').val();
      $('#new-room-bed').val(defaultBed).trigger('change');
      updateNewRoomPaxCapacity(defaultBed);
      $('#new-room-status').val('Active').trigger('change');
      $('#new-room-plan').val('').trigger('change');
    }

    const defaultAmn = ['Free Wi-Fi', 'Balcony', 'Smart 55" TV', 'AC'];
    document.querySelectorAll('#add-amenities-container input[type="checkbox"]').forEach(cb => {
      cb.checked = defaultAmn.includes(cb.value) || defaultAmn.includes(cb.dataset.name);
    });

    openModal('add-room-modal');
  }

  function handleCategoryChange(catName) {
    const selectedOption = $('#new-room-cat option:selected');
    const bed = selectedOption.data('bed');

    if (bed && $('#new-room-bed').length) {
      $('#new-room-bed').val(bed).trigger('change');
    }

    const defaultTariffs = {
      'Deluxe Room': 3500,
      'DELUXE': 3500,
      'Super Deluxe': 5200,
      'SUPER DELUXE': 5200,
      'Suite Luxury': 8500,
      'SUITE': 8500,
      'Executive Penthouse': 11000
    };
    if (defaultTariffs[catName]) {
      document.getElementById('new-room-rate').value = defaultTariffs[catName];
    }
  }

  function openEditRoomModal(id) {
    const room = roomsData.find(r => r.id === id);
    if (!room) return;

    document.getElementById('edit-room-id').value = room.id;
    document.getElementById('edit-modal-room-num').textContent = '#' + room.room_number;
    document.getElementById('edit-room-no').value = room.room_number;
    document.getElementById('edit-room-rate').value = room.rate;

    if (typeof $ !== 'undefined' && $.fn.select2) {
      $('#edit-room-floor').val(room.floor).trigger('change');
      $('#edit-room-cat').val(room.category).trigger('change');
      $('#edit-room-bed').val(room.bedding_config).trigger('change');
      updateEditRoomPaxCapacity(room.bedding_config);
      $('#edit-room-status').val(room.status || 'Active').trigger('change');
      $('#edit-room-plan').val(room.plan_id ? String(room.plan_id) : '').trigger('change');
    }

    const currentAmenities = Array.isArray(room.amenities) ? room.amenities : [];
    document.querySelectorAll('#edit-amenities-container input[type="checkbox"]').forEach(cb => {
      cb.checked = currentAmenities.some(a => String(a) === String(cb.value) || String(a) === String(cb.dataset.name));
    });

    openModal('edit-room-modal');
  }

  async function handleAddRoom(e) {
    e.preventDefault();
    const room_number = document.getElementById('new-room-no').value.trim();
    const floor = document.getElementById('new-room-floor').value;
    const category = document.getElementById('new-room-cat').value;
    const rate = document.getElementById('new-room-rate').value;
    const bedding_config = document.getElementById('new-room-bed').value;
    const plan_id = document.getElementById('new-room-plan') ? document.getElementById('new-room-plan').value : null;
    const status = document.getElementById('new-room-status').value || 'Active';

    const checkedAmenities = [];
    document.querySelectorAll('#add-amenities-container input[type="checkbox"]:checked').forEach(cb => {
      checkedAmenities.push(cb.value);
    });

    if (!room_number || !floor || !category || !rate) {
      PmsAlert.error('Validation Error', 'Please complete all required fields.');
      return;
    }

    const payload = {
      room_number,
      floor,
      category,
      rate,
      bedding_config,
      plan_id: plan_id || null,
      status,
      amenities: checkedAmenities
    };

    try {
      const res = await fetch(baseUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify(payload)
      });
      const data = await res.json();

      if (res.ok && data.success) {
        closeModal('add-room-modal');
        PmsAlert.toast(data.message || 'Room registered successfully!');
        loadRoomsData();
      } else {
        PmsAlert.error('Error', data.message || 'Failed to add room.');
      }
    } catch (err) {
      PmsAlert.error('Server Error', 'Failed to communicate with the server.');
    }
  }

  async function handleSaveEditRoom(e) {
    e.preventDefault();
    const id = document.getElementById('edit-room-id').value;
    const room_number = document.getElementById('edit-room-no').value.trim();
    const floor = document.getElementById('edit-room-floor').value;
    const category = document.getElementById('edit-room-cat').value;
    const rate = document.getElementById('edit-room-rate').value;
    const bedding_config = document.getElementById('edit-room-bed').value;
    const plan_id = document.getElementById('edit-room-plan') ? document.getElementById('edit-room-plan').value : null;
    const status = document.getElementById('edit-room-status').value || 'Active';

    const checkedAmenities = [];
    document.querySelectorAll('#edit-amenities-container input[type="checkbox"]:checked').forEach(cb => {
      checkedAmenities.push(cb.value);
    });

    if (!room_number || !floor || !category || !rate) {
      PmsAlert.error('Validation Error', 'Please complete all required fields.');
      return;
    }

    const payload = {
      room_number,
      floor,
      category,
      rate,
      bedding_config,
      plan_id: plan_id || null,
      status,
      amenities: checkedAmenities
    };

    try {
      const res = await fetch(`${baseUrl}/${id}`, {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify(payload)
      });
      const data = await res.json();

      if (res.ok && data.success) {
        closeModal('edit-room-modal');
        PmsAlert.toast(data.message || 'Room updated successfully!');
        loadRoomsData();
      } else {
        PmsAlert.error('Error', data.message || 'Failed to update room.');
      }
    } catch (err) {
      PmsAlert.error('Server Error', 'Failed to communicate with the server.');
    }
  }

  function updateRoomsBulkActionUI() {
    const btn = document.getElementById('btn-bulk-delete-rooms');
    const countSpan = document.getElementById('bulk-selected-rooms-count');
    const selectAllCheck = document.getElementById('select-all-rooms-check');

    if (btn && countSpan) {
      countSpan.textContent = selectedRoomIds.size;
      if (selectedRoomIds.size > 0) {
        btn.classList.remove('d-none');
        btn.classList.add('d-inline-flex');
      } else {
        btn.classList.add('d-none');
        btn.classList.remove('d-inline-flex');
      }
    }

    if (selectAllCheck) {
      const filtered = getFilteredRooms();
      if (filtered.length === 0) {
        selectAllCheck.checked = false;
        selectAllCheck.indeterminate = false;
      } else {
        const allSelected = filtered.every(r => selectedRoomIds.has(r.id));
        const someSelected = filtered.some(r => selectedRoomIds.has(r.id));
        selectAllCheck.checked = allSelected;
        selectAllCheck.indeterminate = someSelected && !allSelected;
      }
    }
  }

  function handleRoomSelect(checkbox, id) {
    if (checkbox.checked) {
      selectedRoomIds.add(id);
    } else {
      selectedRoomIds.delete(id);
    }
    updateRoomsBulkActionUI();
  }

  function toggleSelectAllRooms(masterCheckbox) {
    const filtered = getFilteredRooms();
    if (masterCheckbox.checked) {
      filtered.forEach(r => selectedRoomIds.add(r.id));
    } else {
      filtered.forEach(r => selectedRoomIds.delete(r.id));
    }
    renderView();
  }

  async function handleBulkDeleteRooms() {
    if (selectedRoomIds.size === 0) return;
    const count = selectedRoomIds.size;
    const result = await PmsAlert.confirmDelete(`Delete ${count} Room Asset${count > 1 ? 's' : ''}?`, 'Selected rooms will be permanently removed from inventory.');
    if (result.isConfirmed) {
      try {
        const res = await fetch(`${baseUrl}/bulk-delete`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
          },
          body: JSON.stringify({ ids: Array.from(selectedRoomIds) })
        });
        const data = await res.json();
        if (res.ok && data.success) {
          PmsAlert.toast(data.message || 'Rooms deleted successfully!');
          selectedRoomIds.clear();
          await loadRoomsData();
        } else {
          PmsAlert.error('Delete Failed', data.message || 'Could not delete selected rooms.');
        }
      } catch (err) {
        PmsAlert.error('Server Error', 'An error occurred during bulk deletion.');
      }
    }
  }

  async function deleteRoom(id) {
    const room = roomsData.find(r => r.id === id);
    const result = await PmsAlert.confirmDelete(`Delete Room #${room ? room.room_number : id}?`, 'This room asset will be permanently removed from inventory.');
    if (result.isConfirmed) {
      try {
        const res = await fetch(`${baseUrl}/${id}`, {
          method: 'DELETE',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
          }
        });
        const data = await res.json();
        if (res.ok && data.success) {
          PmsAlert.toast('Room deleted successfully!');
          selectedRoomIds.delete(id);
          loadRoomsData();
        } else {
          PmsAlert.error('Delete Failed', data.message || 'Could not delete room.');
        }
      } catch (err) {
        PmsAlert.error('Server Error', 'An error occurred during deletion.');
      }
    }
  }

  function toggleRoomMaintenance(id) {
    const room = roomsData.find(r => r.id === id);
    if (!room) return;

    if (room.status === 'Maintenance' || room.status === 'Under Maintenance') {
      PmsAlert.confirm(
        'Return to In-Service?',
        `Room #${room.room_number} is currently Under Maintenance. Complete work order and return room to Active In-Service?`,
        '<i class="fa-solid fa-check pms-mr-1-5"></i> Yes, Return to In-Service',
        'question'
      ).then(async (result) => {
        if (result.isConfirmed) {
          try {
            const res = await fetch(`${baseUrl}/${id}/toggle-maintenance`, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
              },
              body: JSON.stringify({})
            });
            const data = await res.json();
            if (res.ok && data.success) {
              PmsAlert.toast(data.message || `Room #${room.room_number} returned to Active In-Service!`);
              loadRoomsData();
            } else {
              PmsAlert.error('Error', data.message || 'Failed to update maintenance status.');
            }
          } catch (err) {
            PmsAlert.error('Server Error', 'Failed to update maintenance status.');
          }
        }
      });
      return;
    }

    document.getElementById('maint-room-id').value = room.id;
    document.getElementById('maint-room-cat').value = room.category || 'Standard';
    document.getElementById('maint-room-floor').value = 'Floor ' + (room.floor || '1');
    document.getElementById('maint-room-no-display').value = `Room ${room.room_number} (${room.category || 'Standard'})`;

    const futureDate = new Date(Date.now() + 48 * 3600 * 1000);
    const localIso = new Date(futureDate.getTime() - (futureDate.getTimezoneOffset() * 60000)).toISOString().slice(0, 16);
    document.getElementById('maint-completion').value = localIso;
    document.getElementById('maint-reason').value = '';
    document.getElementById('maint-engineer').value = '';
    const noteEl = document.getElementById('maint-note');
    if (noteEl) noteEl.value = '';

    openModal('maint-workorder-modal');
  }

  async function handleSaveMaintenanceWorkOrder(e) {
    e.preventDefault();
    const id = document.getElementById('maint-room-id').value;
    const reason = document.getElementById('maint-reason').value;
    const engineer = document.getElementById('maint-engineer').value;
    const completion = document.getElementById('maint-completion').value;
    const noteEl = document.getElementById('maint-note');
    const note = noteEl ? noteEl.value : '';

    try {
      const res = await fetch(`${baseUrl}/${id}/toggle-maintenance`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({ reason, engineer, completion, note })
      });
      const data = await res.json();
      if (res.ok && data.success) {
        closeModal('maint-workorder-modal');
        PmsAlert.toast(data.message || 'Room placed into maintenance successfully!');
        loadRoomsData();
      } else {
        PmsAlert.error('Error', data.message || 'Failed to place room into maintenance.');
      }
    } catch (err) {
      PmsAlert.error('Server Error', 'Failed to communicate with server.');
    }
  }

  async function loadRoomsData() {
    updateUrlParams();
    try {
      const params = new URLSearchParams();
      if (searchQuery) params.set('search', searchQuery);
      if (categoryFilter && categoryFilter !== 'ALL') params.set('category', categoryFilter);
      if (floorFilter && floorFilter !== 'all') params.set('floor', floorFilter);
      if (statusFilter && statusFilter !== 'all') params.set('status', statusFilter);
      if (amenityFilter && amenityFilter !== 'all') params.set('amenity', amenityFilter);

      const res = await fetch(`${baseUrl}?${params.toString()}`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      if (data.success) {
        roomsData = data.data;
        renderView();
      }
    } catch (err) {
      console.error(err);
    }
  }

  let searchDebounceTimer = null;
  function handleSearch(val) {
    searchQuery = (val || '').trim();
    currentPage = 1;
    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(() => {
      loadRoomsData();
    }, 250);
  }

  function handleCategoryFilter(val) {
    categoryFilter = val || 'ALL';
    currentPage = 1;
    loadRoomsData();
  }

  function handleFloorFilter(val) {
    floorFilter = val;
    currentPage = 1;
    loadRoomsData();
  }

  function handleStatusFilter(val) {
    statusFilter = val;
    currentPage = 1;
    loadRoomsData();
  }

  function handleAmenityFilter(val) {
    amenityFilter = val;
    currentPage = 1;
    loadRoomsData();
  }

  function handlePageSizeChange(val) {
    pageSize = val === 'all' ? 'all' : parseInt(val, 10);
    currentPage = 1;
    updateUrlParams();
    renderView();
  }

  function goToPage(page) {
    currentPage = page;
    updateUrlParams();
    renderView();
  }

  function setViewMode(mode) {
    viewMode = mode;
    updateUrlParams();
    const btnTable = document.getElementById('btn-view-table');
    const btnGrid = document.getElementById('btn-view-grid');
    const tableContainer = document.getElementById('rooms-table-container');
    const gridContainer = document.getElementById('rooms-grid-container');

    if (mode === 'table') {
      btnTable.className = 'pms-h-7-5 pms-px-3 rounded-2 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer bg-white pms-text-indigo-600 shadow-sm';
      btnGrid.className = 'pms-h-7-5 pms-px-3 rounded-2 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer pms-text-slate-600 pms-hover-text-slate-900';
      tableContainer.classList.remove('d-none');
      gridContainer.classList.add('d-none');
    } else {
      btnGrid.className = 'pms-h-7-5 pms-px-3 rounded-2 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer bg-white pms-text-indigo-600 shadow-sm';
      btnTable.className = 'pms-h-7-5 pms-px-3 rounded-2 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer pms-text-slate-600 pms-hover-text-slate-900';
      tableContainer.classList.add('d-none');
      gridContainer.classList.remove('d-none');
    }
    renderView();
  }

  function getFilteredRooms() {
    return roomsData.filter(room => {
      const matchSearch = !searchQuery ||
        (room.room_number && room.room_number.toLowerCase().includes(searchQuery.toLowerCase())) ||
        (room.floor && room.floor.toString().toLowerCase().includes(searchQuery.toLowerCase())) ||
        (room.category && room.category.toLowerCase().includes(searchQuery.toLowerCase())) ||
        (room.bedding_config && room.bedding_config.toLowerCase().includes(searchQuery.toLowerCase())) ||
        (room.pax_capacity && room.pax_capacity.toLowerCase().includes(searchQuery.toLowerCase())) ||
        (room.status && room.status.toLowerCase().includes(searchQuery.toLowerCase())) ||
        (room.guest_name && room.guest_name.toLowerCase().includes(searchQuery.toLowerCase()));

      const matchCat = categoryFilter === 'ALL' || (room.category && room.category.toUpperCase() === categoryFilter.toUpperCase());
      const matchFloor = floorFilter === 'all' || (room.floor && room.floor.toString() === floorFilter.toString());
      const matchStatus = statusFilter === 'all' || (room.status && room.status.toLowerCase() === statusFilter.toLowerCase());
      
      const roomAmenities = Array.isArray(room.amenities) ? room.amenities : [];
      const matchAmenity = amenityFilter === 'all' || roomAmenities.includes(amenityFilter);

      return matchSearch && matchCat && matchFloor && matchStatus && matchAmenity;
    });
  }

  function updateKPIStats(filteredRooms) {
    const total = filteredRooms.length;
    const active = filteredRooms.filter(r => (r.status || 'Active').toLowerCase() === 'active').length;
    const inactive = filteredRooms.filter(r => (r.status || '').toLowerCase() === 'inactive').length;

    const catMap = {};
    masterCategories.forEach(c => { catMap[c.name] = 0; });
    filteredRooms.forEach(r => {
      const cat = r.category || 'Unassigned';
      catMap[cat] = (catMap[cat] || 0) + 1;
    });

    const floorMap = {};
    masterFloors.forEach(f => { floorMap[f.floor] = 0; });
    filteredRooms.forEach(r => {
      const fl = r.floor !== null && r.floor !== undefined ? r.floor.toString() : '1';
      floorMap[fl] = (floorMap[fl] || 0) + 1;
    });

    const amnMap = {};
    masterAmenities.forEach(a => { amnMap[a.name] = 0; });
    filteredRooms.forEach(r => {
      if (Array.isArray(r.amenities)) {
        r.amenities.forEach(a => {
          amnMap[a] = (amnMap[a] || 0) + 1;
        });
      }
    });

    const totalEl = document.getElementById('stat-total-rooms');
    const activeEl = document.getElementById('stat-active-rooms');
    const inactiveEl = document.getElementById('stat-inactive-rooms');
    const catTotalEl = document.getElementById('stat-category-total-rooms');
    const floorTotalEl = document.getElementById('stat-floor-total-rooms');
    const amnTotalEl = document.getElementById('stat-amenity-total-rooms');

    if (totalEl) totalEl.textContent = total;
    if (activeEl) activeEl.textContent = active;
    if (inactiveEl) inactiveEl.textContent = inactive;
    if (catTotalEl) catTotalEl.textContent = total;
    if (floorTotalEl) floorTotalEl.textContent = total;
    if (amnTotalEl) amnTotalEl.textContent = total;

    const statusPillsEl = document.getElementById('stat-status-pills');
    if (statusPillsEl) {
      statusPillsEl.innerHTML = `
        <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60">
          <i class="fa-solid fa-circle-check pms-text-8px"></i> <span id="stat-active-rooms">${active}</span> Active
        </span>
        <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-60">
          <i class="fa-solid fa-circle-xmark pms-text-8px"></i> <span id="stat-inactive-rooms">${inactive}</span> Inactive
        </span>
      `;
    }

    const catPillsEl = document.getElementById('stat-category-pills');
    if (catPillsEl) {
      const entries = Object.entries(catMap);
      if (entries.length === 0) {
        catPillsEl.innerHTML = '<span class="pms-text-11px pms-text-slate-400">No categories</span>';
      } else {
        catPillsEl.innerHTML = entries.map(([cat, cnt]) => `
          <span class="d-inline-flex align-items-center pms-px-1-5 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-60 text-nowrap">
            ${cat}: <strong class="ms-1 fw-bolder">${cnt}</strong>
          </span>
        `).join('');
      }
    }

    const floorPillsEl = document.getElementById('stat-floor-pills');
    if (floorPillsEl) {
      const entries = Object.entries(floorMap);
      if (entries.length === 0) {
        floorPillsEl.innerHTML = '<span class="pms-text-11px pms-text-slate-400">No floors</span>';
      } else {
        floorPillsEl.innerHTML = entries.map(([fl, cnt]) => `
          <span class="d-inline-flex align-items-center pms-px-1-5 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-sky-50 pms-text-sky-700 border pms-border-sky-200-60 text-nowrap">
            Floor ${fl}: <strong class="ms-1 fw-bolder">${cnt}</strong>
          </span>
        `).join('');
      }
    }

    const amnPillsEl = document.getElementById('stat-amenity-pills');
    if (amnPillsEl) {
      const entries = Object.entries(amnMap);
      if (entries.length === 0) {
        amnPillsEl.innerHTML = '<span class="pms-text-11px pms-text-slate-400">No amenities</span>';
      } else {
        amnPillsEl.innerHTML = entries.map(([amn, cnt]) => `
          <span class="d-inline-flex align-items-center pms-px-1-5 pms-py-0-5 rounded-1 pms-text-10px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60 text-nowrap">
            ${amn}: <strong class="ms-1 fw-bolder">${cnt}</strong>
          </span>
        `).join('');
      }
    }
  }

  function renderView() {
    const filtered = getFilteredRooms();
    const totalCount = filtered.length;
    const totalPages = pageSize === 'all' ? 1 : Math.max(1, Math.ceil(totalCount / pageSize));

    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1;

    const startIdx = pageSize === 'all' ? 0 : (currentPage - 1) * pageSize;
    const endIdx = pageSize === 'all' ? totalCount : Math.min(startIdx + pageSize, totalCount);
    const pageItems = filtered.slice(startIdx, endIdx);

    updateKPIStats(filtered);

    const viewCountBadge = document.getElementById('view-count');
    if (viewCountBadge) {
      viewCountBadge.textContent = `${totalCount} Records`;
    }

    const tbody = document.getElementById('rooms-tbody');
    if (!pageItems.length) {
      tbody.innerHTML = `<tr><td colspan="10" class="px-4 py-5 text-center pms-text-slate-400"><i class="fa-solid fa-inbox pms-text-3xl mb-2 pms-text-slate-300 d-block"></i>No matching room assets found.</td></tr>`;
    } else {
      let tableHtml = '';
      pageItems.forEach((room, idx) => {
        const isSelected = selectedRoomIds.has(room.id);
        let catBadgeClass = 'pms-bg-sky-50 pms-text-sky-700 pms-border-sky-200-60';
        if (room.category && room.category.includes('SUPER')) catBadgeClass = 'pms-bg-purple-50 pms-text-purple-700 pms-border-purple-200-60';
        else if (room.category && room.category.includes('SUITE')) catBadgeClass = 'pms-bg-amber-50 pms-text-amber-700 pms-border-amber-200-60';
        else if (room.category && room.category.includes('EXEC')) catBadgeClass = 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200-60';

        const isInactive = room.status && room.status.toLowerCase() === 'inactive';
        let statusBadge = isInactive
          ? '<span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-60"><span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-rose-500"></span> Inactive</span>'
          : '<span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60"><span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-emerald-500"></span> Active</span>';

        const amenitiesList = Array.isArray(room.amenities) ? room.amenities : [];
        const amenitiesHtml = amenitiesList.slice(0, 3).map(a => `<span class="d-inline-flex align-items-center pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-slate-100 pms-text-slate-600 pms-text-10px fw-medium">${getAmenityName(a)}</span>`).join(' ') +
          (amenitiesList.length > 3 ? `<span class="d-inline-flex align-items-center pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-slate-100 pms-text-slate-600 pms-text-10px fw-bold">+${amenitiesList.length - 3}</span>` : '');

        tableHtml += `
          <tr class="pms-hover-bg-slate-50-70 pms-transition-colors" data-id="${room.id}">
            <td class="px-3 pms-py-3 text-center">
              <input type="checkbox" class="row-select-check pms-cursor-pointer pms-w-4 pms-h-4 rounded-1 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-border-slate-300" value="${room.id}" ${isSelected ? 'checked' : ''} onchange="handleRoomSelect(this, ${room.id})">
            </td>
            <td class="pms-px-3 pms-py-3 font-monospace fw-bold pms-text-slate-400 pms-text-11px">${startIdx + idx + 1}</td>
            <td class="px-3 pms-py-3">
              <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 font-monospace pms-text-xs fw-bolder pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-60">
                #${room.room_number}
              </span>
            </td>
            <td class="px-3 pms-py-3">
              <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-slate-100 pms-text-slate-700">Floor ${room.floor}</span>
            </td>
            <td class="px-3 pms-py-3">
              <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold border ${catBadgeClass}">${room.category}</span>
            </td>
            <td class="px-3 pms-py-3">
              <div class="pms-text-xs fw-bold pms-text-slate-800">${room.bedding_config || 'Standard Bed'}</div>
              <div class="pms-text-11px pms-text-slate-400 pms-mt-0-5 d-flex align-items-center pms-gap-1-5">
                <i class="fa-solid fa-user-group pms-text-9px"></i> ${room.pax_capacity || '2 Adults'}
              </div>
              ${(room.plan_relation || room.planRelation) ? `<div class="pms-text-11px pms-text-indigo-600 fw-bold pms-mt-0-5 d-flex align-items-center gap-1"><i class="fa-solid fa-utensils pms-text-9px"></i> ${(room.plan_relation || room.planRelation).plan_name}</div>` : ''}
            </td>
            <td class="px-3 pms-py-3">
              <div class="font-monospace fw-bolder pms-text-xs pms-text-indigo-600">₹ ${Number(room.rate).toLocaleString()}</div>
            </td>
            <td class="px-3 pms-py-3">
              ${statusBadge}
            </td>
            <td class="px-3 pms-py-3">
              <div class="d-flex flex-wrap gap-1 pms-max-w-200px">
                ${amenitiesHtml || '<span class="pms-text-slate-400 pms-text-11px">None</span>'}
              </div>
            </td>
            <td class="px-3 pms-py-3 text-end">
              <div class="d-inline-flex align-items-center gap-1 justify-content-end">
                <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-text-slate-500 pms-hover-text-indigo-600 pms-hover-bg-indigo-50 border pms-border-slate-200 pms-transition-all d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="openViewRoomModal(${room.id})" title="View Details">
                  <i class="fa-solid fa-eye pms-text-xs"></i>
                </button>
                <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-text-slate-500 pms-hover-text-indigo-600 pms-hover-bg-indigo-50 border pms-border-slate-200 pms-transition-all d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="openEditRoomModal(${room.id})" title="Edit Room Asset">
                  <i class="fa-solid fa-pen pms-text-xs"></i>
                </button>
                <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-text-slate-500 pms-hover-text-rose-600 pms-hover-bg-rose-50 border pms-border-slate-200 pms-transition-all d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="deleteRoom(${room.id})" title="Delete Room">
                  <i class="fa-solid fa-trash pms-text-xs"></i>
                </button>
              </div>
            </td>
          </tr>
        `;
      });
      tbody.innerHTML = tableHtml;
    }

    // Render Grid View
    const gridContainer = document.getElementById('rooms-grid-container');
    if (!pageItems.length) {
      gridContainer.innerHTML = `<div class="pms-col-span-full px-4 py-5 text-center pms-text-slate-400"><i class="fa-solid fa-inbox pms-text-3xl mb-2 pms-text-slate-300 d-block"></i>No matching room assets found.</div>`;
    } else {
      let gridHtml = '';
      pageItems.forEach(room => {
        let catBadgeClass = 'pms-bg-sky-50 pms-text-sky-700 pms-border-sky-200-60';
        if (room.category && room.category.includes('SUPER')) catBadgeClass = 'pms-bg-purple-50 pms-text-purple-700 pms-border-purple-200-60';
        else if (room.category && room.category.includes('SUITE')) catBadgeClass = 'pms-bg-amber-50 pms-text-amber-700 pms-border-amber-200-60';
        else if (room.category && room.category.includes('EXEC')) catBadgeClass = 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200-60';

        const isInactive = room.status && room.status.toLowerCase() === 'inactive';
        let statusBadge = isInactive
          ? '<span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-60"><span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-rose-500"></span> Inactive</span>'
          : '<span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60"><span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-emerald-500"></span> Active</span>';

        const amenitiesList = Array.isArray(room.amenities) ? room.amenities : [];
        const amenitiesHtml = amenitiesList.slice(0, 3).map(a => `<span class="d-inline-flex align-items-center pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-slate-100 pms-text-slate-600 pms-text-10px fw-medium">${getAmenityName(a)}</span>`).join(' ') +
          (amenitiesList.length > 3 ? `<span class="d-inline-flex align-items-center pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-slate-100 pms-text-slate-600 pms-text-10px fw-bold">+${amenitiesList.length - 3}</span>` : '');

        gridHtml += `
          <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden d-flex flex-column justify-content-between pms-p-4-5 pms-border-t-4 ${isInactive ? 'pms-border-t-rose-500' : 'pms-border-t-emerald-500'}">
            <div class="pms-space-y-3">
              <div class="d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                  <span class="font-monospace fw-bolder pms-text-sm pms-text-slate-800">Room ${room.room_number}</span>
                  <span class="pms-text-11px fw-bold pms-text-slate-400">Floor ${room.floor}</span>
                </div>
                <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold border ${catBadgeClass}">${room.category}</span>
              </div>

              <div class="pms-text-xs fw-semibold pms-text-slate-600 d-flex align-items-center pms-gap-1-5">
                <i class="fa-solid fa-bed pms-text-indigo-600 pms-text-11px"></i> ${room.bedding_config || 'Standard'} • ${room.pax_capacity || '2 Adults'}
              </div>

              ${(room.plan_relation || room.planRelation) ? `
              <div class="pms-text-11px fw-bold pms-text-indigo-600 d-flex align-items-center pms-gap-1-5">
                <i class="fa-solid fa-utensils pms-text-10px"></i> ${(room.plan_relation || room.planRelation).plan_name}
              </div>` : ''}

              <div class="d-flex flex-wrap gap-1">
                ${amenitiesHtml || '<span class="pms-text-slate-400 pms-text-11px">No amenities</span>'}
              </div>

              <div>
                ${statusBadge}
              </div>
            </div>

            <div class="pms-pt-3-5 pms-mt-3-5 border-top pms-border-slate-100 d-flex align-items-center justify-content-between">
              <div class="font-monospace fw-bolder pms-text-sm pms-text-slate-800">
                ₹ ${Number(room.rate).toLocaleString()} <span class="pms-text-10px pms-text-slate-400 pms-font-sans fw-normal">/ night</span>
              </div>
              <div class="d-inline-flex align-items-center gap-1">
                <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-text-slate-500 pms-hover-text-indigo-600 pms-hover-bg-indigo-50 border pms-border-slate-200 pms-transition-all d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="openViewRoomModal(${room.id})" title="View Details">
                  <i class="fa-solid fa-eye pms-text-xs"></i>
                </button>
                <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-text-slate-500 pms-hover-text-indigo-600 pms-hover-bg-indigo-50 border pms-border-slate-200 pms-transition-all d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="openEditRoomModal(${room.id})" title="Edit">
                  <i class="fa-solid fa-pen pms-text-xs"></i>
                </button>
                <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-text-slate-500 pms-hover-text-rose-600 pms-hover-bg-rose-50 border pms-border-slate-200 pms-transition-all d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="deleteRoom(${room.id})" title="Delete">
                  <i class="fa-solid fa-trash pms-text-xs"></i>
                </button>
              </div>
            </div>
          </div>
        `;
      });
      gridContainer.innerHTML = gridHtml;
    }

    const infoEl = document.getElementById('pagination-info');
    if (totalCount === 0) {
      infoEl.textContent = 'Showing 0 to 0 of 0 records';
    } else {
      infoEl.innerHTML = `Showing <strong class="pms-text-slate-800">${startIdx + 1}</strong> to <strong class="pms-text-slate-800">${endIdx}</strong> of <strong class="pms-text-slate-800">${totalCount}</strong> records${totalCount !== roomsData.length ? ' (filtered from ' + roomsData.length + ' total)' : ''}`;
    }

    renderPaginationNav(totalPages);
    updateRoomsBulkActionUI();
  }

  function renderPaginationNav(totalPages) {
    const nav = document.getElementById('pagination-nav');
    if (!nav) return;

    if (totalPages <= 1) {
      nav.innerHTML = `
        <button class="pms-w-8 pms-h-8 rounded-2 border pms-border-slate-200 bg-white pms-text-slate-300 pms-text-xs d-flex align-items-center justify-content-center pms-cursor-not-allowed" disabled><i class="fa-solid fa-chevron-left pms-text-10px"></i></button>
        <button class="pms-w-8 pms-h-8 rounded-2 pms-bg-indigo-600 text-white pms-text-xs fw-bold d-flex align-items-center justify-content-center shadow-sm">1</button>
        <button class="pms-w-8 pms-h-8 rounded-2 border pms-border-slate-200 bg-white pms-text-slate-300 pms-text-xs d-flex align-items-center justify-content-center pms-cursor-not-allowed" disabled><i class="fa-solid fa-chevron-right pms-text-10px"></i></button>
      `;
      return;
    }

    let html = '';
    html += `<button class="pms-w-8 pms-h-8 rounded-2 border pms-border-slate-200 bg-white pms-text-slate-600 pms-hover-bg-slate-50 pms-text-xs d-flex align-items-center justify-content-center pms-transition-all pms-disabled-opacity-40 pms-disabled-cursor-not-allowed pms-cursor-pointer" onclick="goToPage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''} title="Previous Page"><i class="fa-solid fa-chevron-left pms-text-10px"></i></button>`;

    const delta = 1;
    const range = [];
    const rangeWithDots = [];

    for (let i = 1; i <= totalPages; i++) {
      if (i === 1 || i === totalPages || (i >= currentPage - delta && i <= currentPage + delta)) {
        range.push(i);
      }
    }

    let prev = 0;
    for (const i of range) {
      if (prev) {
        if (i - prev === 2) {
          rangeWithDots.push(prev + 1);
        } else if (i - prev !== 1) {
          rangeWithDots.push('...');
        }
      }
      rangeWithDots.push(i);
      prev = i;
    }

    rangeWithDots.forEach(page => {
      if (page === '...') {
        html += `<span class="pms-w-8 pms-h-8 pms-text-slate-400 pms-text-xs d-flex align-items-center justify-content-center fw-bold">...</span>`;
      } else {
        const isActive = page === currentPage;
        html += `<button class="pms-w-8 pms-h-8 rounded-2 pms-text-xs fw-bold d-flex align-items-center justify-content-center pms-transition-all pms-cursor-pointer ${isActive ? 'pms-bg-indigo-600 text-white shadow-sm' : 'border pms-border-slate-200 bg-white pms-text-slate-700 pms-hover-bg-slate-50'}" onclick="goToPage(${page})">${page}</button>`;
      }
    });

    html += `<button class="pms-w-8 pms-h-8 rounded-2 border pms-border-slate-200 bg-white pms-text-slate-600 pms-hover-bg-slate-50 pms-text-xs d-flex align-items-center justify-content-center pms-transition-all pms-disabled-opacity-40 pms-disabled-cursor-not-allowed pms-cursor-pointer" onclick="goToPage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''} title="Next Page"><i class="fa-solid fa-chevron-right pms-text-10px"></i></button>`;

    nav.innerHTML = html;
  }

  function openViewRoomModal(id) {
    const room = roomsData.find(r => r.id === id);
    if (!room) return;

    const catName = room.category || (room.categoryRelation ? room.categoryRelation.name : 'Deluxe');
    const floorName = room.floorRelation && (room.floorRelation.name || room.floorRelation.floor)
      ? (room.floorRelation.name || ('Floor ' + room.floorRelation.floor))
      : (room.floor ? ('Floor ' + room.floor) : 'Floor 1');
    const beddingName = room.bedding_config || (room.beddingConfigRelation ? room.beddingConfigRelation.name : 'Standard Configuration');
    const paxCapacityText = room.pax_capacity || (room.beddingConfigRelation ? 'Max ' + (room.beddingConfigRelation.max_adults || 2) + ' Adults' : 'Max 2 Adults (3 Pax)');

    const isInactive = room.status && room.status.toLowerCase() === 'inactive';
    const statusBadge = isInactive
      ? '<span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 py-1 rounded-pill pms-text-xs fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-60"><span class="pms-w-2 pms-h-2 rounded-pill pms-bg-rose-500"></span> Inactive</span>'
      : '<span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 py-1 rounded-pill pms-text-xs fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60"><span class="pms-w-2 pms-h-2 rounded-pill pms-bg-emerald-500"></span> Active</span>';

    const rawAmenitiesList = Array.isArray(room.amenities_names) && room.amenities_names.length > 0
      ? room.amenities_names
      : (Array.isArray(room.amenities) ? room.amenities.map(a => getAmenityName(a)) : []);

    const amenitiesHtml = rawAmenitiesList.length > 0
      ? rawAmenitiesList.map(a => `
          <div class="d-inline-flex align-items-center gap-2 bg-white border pms-border-slate-200 rounded-3 pms-px-3 py-2 pms-text-xs fw-semibold pms-text-slate-700 shadow-sm">
            <i class="fa-solid fa-circle-check pms-text-emerald-600 pms-text-xs"></i>
            <span>${a}</span>
          </div>
        `).join('')
      : `<div class="pms-text-xs pms-text-slate-400 fst-italic">No amenities assigned to this room.</div>`;

    const content = `
      <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
        <div class="bg-white rounded-4 border pms-border-slate-200 p-3 pms-space-y-2-5 shadow-sm">
          <div class="d-flex align-items-center justify-content-between pms-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-p-2-5">
            <span class="pms-text-xs fw-bold pms-text-slate-500 d-flex align-items-center gap-2">
              <i class="fa-solid fa-layer-group pms-text-indigo-600 pms-w-4"></i> Floor
            </span>
            <span class="pms-text-xs fw-bolder pms-text-slate-800">${floorName}</span>
          </div>

          <div class="d-flex align-items-center justify-content-between pms-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-p-2-5">
            <span class="pms-text-xs fw-bold pms-text-slate-500 d-flex align-items-center gap-2">
              <i class="fa-solid fa-door-closed pms-text-indigo-600 pms-w-4"></i> Room Number
            </span>
            <span class="font-monospace pms-text-xs fw-bolder pms-text-slate-800">Room #${room.room_number}</span>
          </div>

          <div class="d-flex align-items-center justify-content-between pms-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-p-2-5">
            <span class="pms-text-xs fw-bold pms-text-slate-500 d-flex align-items-center gap-2">
              <i class="fa-solid fa-crown pms-text-indigo-600 pms-w-4"></i> Category
            </span>
            <span class="pms-text-xs fw-bolder pms-text-slate-800">${catName}</span>
          </div>
        </div>

        <div class="bg-white rounded-4 border pms-border-slate-200 p-3 d-flex flex-column justify-content-center align-items-end pms-gap-1-5 shadow-sm">
          <span class="pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-400">Base Tariff</span>
          <div class="font-monospace pms-text-2xl fw-bolder pms-text-indigo-600">
            ₹ ${Number(room.rate).toLocaleString()}
            <span class="pms-text-xs fw-semibold pms-text-slate-400 pms-font-sans">/ night</span>
          </div>
          <div>
            ${statusBadge}
          </div>
        </div>
      </div>

      <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
        <div class="bg-white border pms-border-slate-200 rounded-3 pms-p-3-5 shadow-sm d-flex align-items-center pms-gap-3">
          <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-sky-50 pms-text-sky-600 d-flex align-items-center justify-content-center pms-text-base flex-shrink-0">
            <i class="fa-solid fa-bed"></i>
          </div>
          <div>
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Bedding Configuration</div>
            <div class="pms-text-xs fw-bold pms-text-slate-800 pms-mt-0-5">${beddingName}</div>
          </div>
        </div>

        <div class="bg-white border pms-border-slate-200 rounded-3 pms-p-3-5 shadow-sm d-flex align-items-center pms-gap-3">
          <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-purple-50 pms-text-purple-600 d-flex align-items-center justify-content-center pms-text-base flex-shrink-0">
            <i class="fa-solid fa-users"></i>
          </div>
          <div>
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Pax / Guest Capacity</div>
            <div class="pms-text-xs fw-bold pms-text-slate-800 pms-mt-0-5">${paxCapacityText}</div>
          </div>
        </div>

        ${(room.plan_relation || room.planRelation) ? `
        <div class="pms-sm-col-span-2 bg-white border pms-border-slate-200 rounded-3 pms-p-3 shadow-sm d-flex align-items-center justify-content-between pms-gap-3">
          <div class="d-flex align-items-center pms-gap-3">
            <div class="pms-w-9 pms-h-9 rounded-3 pms-bg-amber-50 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-sm flex-shrink-0">
              <i class="fa-solid fa-utensils"></i>
            </div>
            <div>
              <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Meal Plan / Package</div>
              <div class="pms-text-xs fw-bold pms-text-slate-800">
                ${(room.plan_relation || room.planRelation).plan_name} ${(room.plan_relation || room.planRelation).short_code ? '(' + (room.plan_relation || room.planRelation).short_code + ')' : ''}
              </div>
            </div>
          </div>
          ${(room.plan_relation || room.planRelation).price ? `
            <span class="font-monospace pms-text-xs fw-bold pms-text-emerald-700 pms-bg-emerald-50 pms-px-2-5 py-1 rounded-1 border pms-border-emerald-200-60">
              ₹${Number((room.plan_relation || room.planRelation).price).toLocaleString()}
            </span>
          ` : ''}
        </div>
        ` : ''}
      </div>

      <div class="bg-white border pms-border-slate-200 rounded-3 p-3 shadow-sm">
        <div class="d-flex align-items-center justify-content-between pms-mb-3">
          <span class="pms-text-xs fw-bold pms-text-slate-700 d-flex align-items-center gap-2">
            <i class="fa-solid fa-wand-magic-sparkles pms-text-indigo-600"></i> Configured Amenities
          </span>
          <span class="pms-text-11px fw-bold pms-bg-slate-100 pms-text-slate-600 px-2 pms-py-0-5 rounded-pill">
            ${rawAmenitiesList.length} Total
          </span>
        </div>
        <div class="d-flex flex-wrap gap-2">
          ${amenitiesHtml}
        </div>
      </div>
    `;

    document.getElementById('view-room-body').innerHTML = content;

    const botLeft = document.getElementById('view-room-bot-left');
    if (botLeft) {
      botLeft.innerHTML = `
        <button type="button" class="pms-h-9 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer" onclick="closeModal('view-room-modal'); openEditRoomModal(${room.id});">
          <i class="fa-solid fa-pen-to-square pms-text-xs"></i> Edit Room Asset
        </button>
      `;
    }

    openModal('view-room-modal');
  }

  function exportRoomsCSV() {
    const filtered = getFilteredRooms();
    if (!filtered.length) {
      PmsAlert.toast('No room assets to export', 'info');
      return;
    }
    let csv = '"ID","Room Number","Floor","Category","Bedding Config","Pax Capacity","Rate (INR)","Status","Amenities"\n';
    filtered.forEach(r => {
      const amns = Array.isArray(r.amenities) ? r.amenities.join('; ') : '';
      csv += `"${r.id}","${r.room_number}","${r.floor}","${r.category}","${r.bedding_config || ''}","${r.pax_capacity || ''}","${r.rate}","${r.status}","${amns}"\n`;
    });
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Room_Assets_${Date.now()}.csv`;
    a.click();
    PmsAlert.toast('Rooms inventory exported to CSV!');
  }

  window.addEventListener('DOMContentLoaded', () => {
    initSelect2();
    renderView();
    if (urlParams.get('action') === 'add') {
      openAddRoomModal();
    }
  });
</script>
@endpush
