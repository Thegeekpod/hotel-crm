@extends('admin.layouts.app')

@section('title', 'Privilege Manage - Hotel Sagar Sonnet PMS')

@section('content')
<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-6">
  <!-- Page Header -->
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div class="d-flex align-items-center pms-gap-3">
      <div class="pms-w-2-5 pms-h-8 pms-bg-indigo-600 rounded-pill"></div>
      <div>
        <h1 class="pms-text-xl pms-lg-text-2xl fw-bolder pms-text-slate-800 pms-tracking-tight">Administrator • Master Data Management</h1>
        <p class="pms-text-xs pms-lg-text-sm pms-text-slate-500 fw-medium">Manage privilege club cards, guest privilege numbers, room discounts, and restaurant food discounts.</p>
      </div>
    </div>
    <div class="d-flex align-items-center pms-gap-2-5">
      <button type="button" onclick="exportDataCSV()" class="pms-h-9-5 px-3 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold shadow-sm pms-hover-border-slate-300 pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer">
        <i class="fa-solid fa-file-csv pms-text-slate-500"></i> Export CSV
      </button>
    </div>
  </div>

  <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-280px_1fr gap-4 align-items-start">
    @include('admin.includes.sidebar')

    <section class="pms-min-w-0 pms-space-y-6">
      <div id="crud-view-container" class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
        
        <!-- Header Card -->
        <div class="pms-p-5 border-bottom pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 pms-bg-slate-50-50">
          <div>
            <div class="d-flex align-items-center pms-gap-2-5">
              <h2 class="pms-text-base fw-bold pms-text-slate-800 pms-tracking-tight">Privilege Members Directory</h2>
              <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-60" id="view-count">{{ count($items) }} Members</span>
            </div>
            <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5">Assign unique privilege numbers to verified past guests with dedicated room and food discount privileges.</p>
          </div>
          <button type="button" class="pms-h-9-5 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-shadow-indigo-200 pms-transition-all d-flex align-items-center gap-2 align-self-start align-self-sm-auto pms-cursor-pointer" onclick="openAddModal()">
            <i class="fa-solid fa-plus pms-text-xs"></i> Add Privilege Card
          </button>
        </div>

        <!-- Toolbar -->
        <div class="p-3 border-bottom pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3 bg-white">
          <div class="d-flex flex-wrap align-items-center pms-gap-2-5 pms-flex-1 pms-max-w-xl">
            <div class="position-relative pms-flex-1 pms-min-w-200px">
              <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
              <input type="text" id="table-search" class="w-100 pms-h-9-5 pms-pl-9 pms-pr-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="Search privilege #, guest name, phone..." value="{{ request('search') }}" oninput="handleSearch(this.value)">
            </div>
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
            <button type="button" class="pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer" onclick="loadTableData()">
              <i class="fa-solid fa-rotate pms-text-slate-500 pms-text-xs"></i> Refresh
            </button>
          </div>
        </div>

        <!-- Responsive Table -->
        <div class="overflow-x-auto">
          <table class="w-100 text-start pms-border-collapse" id="crud-table">
            <thead>
              <tr class="border-bottom pms-border-slate-200 pms-bg-slate-50-80 pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-500">
                <th class="pms-w-10 px-3 pms-py-3-5 text-center">
                  <input type="checkbox" id="select-all-check" onchange="toggleSelectAll(this)" class="pms-cursor-pointer pms-w-4 pms-h-4 rounded-1 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-border-slate-300">
                </th>
                <th class="pms-w-12 pms-px-3 pms-py-3-5 pms-text-slate-400 font-monospace">#</th>
                <th class="px-3 pms-py-3-5">Privilege Number</th>
                <th class="px-3 pms-py-3-5">Guest Name</th>
                <th class="px-3 pms-py-3-5">Guest Phone</th>
                <th class="px-3 pms-py-3-5">Room Discount</th>
                <th class="px-3 pms-py-3-5">Food Discount</th>
                <th class="px-3 pms-py-3-5">Status</th>
                <th class="px-3 pms-py-3-5 text-end pms-w-28">Actions</th>
              </tr>
            </thead>
            <tbody id="table-body" class="pms-divide-y pms-divide-slate-100 pms-text-xs fw-medium pms-text-slate-700">
              @forelse($items as $idx => $item)
              <tr class="pms-hover-bg-slate-50-70 pms-transition-colors" data-id="{{ $item->id }}">
                <td class="px-3 pms-py-3 text-center">
                  <input type="checkbox" class="row-select-check pms-cursor-pointer pms-w-4 pms-h-4 rounded-1 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-border-slate-300" value="{{ $item->id }}" onchange="handleRowSelect(this, '{{ $item->id }}')">
                </td>
                <td class="pms-px-3 pms-py-3 font-monospace fw-bold pms-text-slate-400 pms-text-11px">{{ $idx + 1 }}</td>
                <td class="px-3 pms-py-3 font-monospace fw-bolder pms-text-indigo-700">
                  <div class="d-flex align-items-center gap-2">
                    <span class="pms-w-6 pms-h-6 rounded-1 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center flex-shrink-0">
                      <i class="fa-solid fa-id-card-clip pms-text-xs"></i>
                    </span>
                    <span>{{ $item->privilege_number }}</span>
                  </div>
                </td>
                <td class="px-3 pms-py-3 fw-bold pms-text-slate-800">
                  {{ $item->guest_name }}
                  @if($item->guest_id)
                    <span class="ms-1 pms-text-9px fw-bold pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">Verified</span>
                  @endif
                </td>
                <td class="px-3 pms-py-3 font-monospace pms-text-slate-600">
                  {{ $item->guest_phone ?: 'N/A' }}
                </td>
                <td class="px-3 pms-py-3 fw-semibold pms-text-slate-800">
                  <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80">
                    <i class="fa-solid fa-tag pms-text-9px"></i> {{ $item->formatted_room_discount }}
                  </span>
                </td>
                <td class="px-3 pms-py-3 fw-semibold pms-text-slate-800">
                  <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-80">
                    <i class="fa-solid fa-utensils pms-text-9px"></i> {{ $item->formatted_food_discount }}
                  </span>
                </td>
                <td class="px-3 pms-py-3">
                  @if($item->status === 'Active')
                    <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">Active</span>
                  @else
                    <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-slate-100 pms-text-slate-600 border pms-border-slate-200">Inactive</span>
                  @endif
                </td>
                <td class="px-3 pms-py-3 text-end text-nowrap">
                  <div class="d-flex align-items-center justify-content-end pms-gap-1-5">
                    <button type="button" class="pms-w-8 pms-h-8 rounded-2 pms-bg-slate-50 pms-hover-bg-indigo-50 pms-text-slate-600 pms-hover-text-indigo-600 d-flex align-items-center justify-content-center pms-transition-colors pms-cursor-pointer" title="Edit" onclick="openEditModal({{ json_encode($item) }})">
                      <i class="fa-solid fa-pen-to-square pms-text-xs"></i>
                    </button>
                    <button type="button" class="pms-w-8 pms-h-8 rounded-2 pms-bg-slate-50 pms-hover-bg-rose-50 pms-text-slate-600 pms-hover-text-rose-600 d-flex align-items-center justify-content-center pms-transition-colors pms-cursor-pointer" title="Delete" onclick="deleteItem('{{ $item->id }}')">
                      <i class="fa-solid fa-trash-can pms-text-xs"></i>
                    </button>
                  </div>
                </td>
              </tr>
              @empty
              <tr>
                <td colspan="9" class="px-3 py-5 text-center pms-text-slate-400">
                  <div class="d-flex flex-column align-items-center justify-content-center gap-2">
                    <i class="fa-solid fa-id-card-clip pms-text-3xl pms-text-slate-300"></i>
                    <p class="pms-text-xs fw-semibold">No privilege members found.</p>
                  </div>
                </td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>

      </div>
    </section>
  </div>
</main>

<!-- Add / Edit Privilege Modal -->
<div id="crud-modal" class="position-fixed pms-inset-0 pms-z-50 d-flex align-items-center justify-content-center pms-bg-slate-900-50 pms-backdrop-blur-xs p-3 overflow-y-auto d-none">
  <div class="bg-white rounded-4 border pms-border-slate-200 shadow-lg w-100 pms-max-w-xl overflow-hidden my-4 pms-animate-in pms-fade-in pms-zoom-in pms-duration-150">
    <div class="px-4 py-3 border-bottom pms-border-slate-100 d-flex align-items-center justify-content-between pms-bg-slate-50-70">
      <div class="d-flex align-items-center pms-gap-3">
        <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-indigo-50 border pms-border-indigo-100 pms-text-indigo-600 d-flex align-items-center justify-content-center flex-shrink-0">
          <i class="fa-solid fa-id-card-clip pms-text-base"></i>
        </div>
        <div>
          <h3 class="pms-text-sm fw-bolder pms-text-slate-800" id="modal-title">Add Privilege Card</h3>
          <p class="pms-text-xs pms-text-slate-500">Assign a unique privilege card with room & food discounts</p>
        </div>
      </div>
      <button type="button" onclick="closeCrudModal()" class="pms-w-8 pms-h-8 rounded-3 bg-white border pms-border-slate-200 pms-text-slate-400 pms-hover-text-slate-700 pms-hover-bg-slate-100 d-flex align-items-center justify-content-center pms-transition-all pms-cursor-pointer">
        <i class="fa-solid fa-xmark pms-text-xs"></i>
      </button>
    </div>

    <form id="crud-form" onsubmit="handleFormSubmit(event)" class="p-4 pms-space-y-4">
      <input type="hidden" id="form-id" name="id">
      <input type="hidden" id="form-guest-id" name="guest_id">

      <!-- Guest Search & Selection (Must be existing guest) -->
      <div>
        <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5 d-flex align-items-center justify-content-between">
          <span>Select Existing Guest <span class="pms-text-rose-500">*</span></span>
          <span class="pms-text-10px fw-semibold pms-text-indigo-600 pms-bg-indigo-50 px-2 pms-py-0-5 rounded-pill">CRM Verified Guest</span>
        </label>
        
        <div class="position-relative">
          <input type="text" id="guest-search-input" class="w-100 pms-h-10 pms-pl-3-5 pms-pr-10 pms-text-xs rounded-3 border pms-border-slate-200 bg-white pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 fw-medium pms-transition-all" placeholder="Search by guest name, mobile number, or email..." oninput="handleGuestSearch(this.value)" autocomplete="off">
          <i class="fa-solid fa-magnifying-glass position-absolute pms-right-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs pe-none"></i>
        </div>

        <!-- Live Search Results Dropdown -->
        <div id="guest-search-results" class="d-none pms-mt-1-5 pms-max-h-48 overflow-y-auto rounded-3 border pms-border-slate-200 bg-white shadow-lg pms-divide-y pms-divide-slate-100 pms-z-30"></div>

        <!-- Quick Select from Recent Guests -->
        <div class="pms-mt-2-5" id="guest-quick-select-wrap">
          <label class="d-block pms-text-10px fw-bold text-uppercase pms-tracking-wider pms-text-slate-400 mb-1">Or choose from recent guests:</label>
          <select id="quick-guest-select" onchange="onQuickGuestSelect(this)" class="w-100 pms-h-9 pms-px-3 pms-text-xs rounded-3 border pms-border-slate-200 pms-bg-slate-50 pms-text-slate-700 fw-medium pms-cursor-pointer pms-focus-bg-white pms-focus-outline-none pms-focus-border-indigo-500 pms-transition-all">
            <option value="">-- Choose Past Guest from CRM --</option>
            @foreach($recentGuests as $rg)
              <option value="{{ $rg->id }}" data-name="{{ $rg->guest_name }}" data-phone="{{ $rg->mobile }}">{{ $rg->guest_name }} ({{ $rg->mobile ?: 'No Phone Registered' }})</option>
            @endforeach
          </select>
        </div>

        <!-- Selected Guest Confirmation Pill -->
        <div id="selected-guest-display" class="d-none pms-mt-2-5 pms-p-3 rounded-3 pms-bg-emerald-50-80 border pms-border-emerald-200 d-flex align-items-center justify-content-between">
          <div class="d-flex align-items-center pms-gap-2-5">
            <span class="pms-w-7 pms-h-7 rounded-2 pms-bg-emerald-600 text-white d-flex align-items-center justify-content-center pms-text-xs shadow-sm"><i class="fa-solid fa-check"></i></span>
            <div>
              <div class="pms-text-xs fw-bolder pms-text-emerald-900" id="selected-guest-name">Guest Name</div>
              <div class="pms-text-11px font-monospace pms-text-emerald-700" id="selected-guest-phone">+91 0000000000</div>
            </div>
          </div>
          <button type="button" onclick="clearSelectedGuest()" class="pms-text-xs pms-text-emerald-800 pms-hover-text-emerald-950 fw-bolder text-decoration-underline pms-cursor-pointer px-2 py-1 rounded-1 pms-hover-bg-emerald-100-60 pms-transition-colors">Change</button>
        </div>
      </div>

      <!-- Editable Guest Name & Phone fields -->
      <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3-5">
        <div>
          <label for="form-guest-name" class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5 d-flex align-items-center justify-content-between">
            <span>Guest Name <span class="pms-text-rose-500">*</span></span>
            <span class="pms-text-9-5px fw-semibold pms-text-slate-400 text-lowercase">(editable)</span>
          </label>
          <div class="position-relative">
            <span class="position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs pe-none"><i class="fa-regular fa-user pms-text-11px"></i></span>
            <input type="text" id="form-guest-name" name="guest_name" class="w-100 pms-h-10 pms-pl-9 pms-pr-3 pms-text-xs rounded-3 border pms-border-slate-200 bg-white pms-text-slate-800 fw-bold pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-ph-normal pms-placeholder-text-slate-400" placeholder="e.g. John Doe" required>
          </div>
        </div>
        <div>
          <label for="form-guest-phone" class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5 d-flex align-items-center justify-content-between">
            <span>Guest Phone <span class="pms-text-slate-400 fw-normal">(optional)</span></span>
            <span class="pms-text-9-5px fw-semibold pms-text-slate-400 text-lowercase">(editable)</span>
          </label>
          <div class="position-relative">
            <span class="position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs pe-none"><i class="fa-solid fa-phone pms-text-11px"></i></span>
            <input type="text" id="form-guest-phone" name="guest_phone" class="w-100 pms-h-10 pms-pl-9 pms-pr-3 pms-text-xs rounded-3 border pms-border-slate-200 bg-white pms-text-slate-800 font-monospace fw-bold pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-ph-normal pms-placeholder-text-slate-400" placeholder="+91 Phone number">
          </div>
        </div>
      </div>

      <!-- Privilege Card Number (with clean flex Auto Gen button) -->
      <div>
        <label for="form-privilege-number" class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5 d-flex align-items-center justify-content-between">
          <span>Privilege Number <span class="pms-text-rose-500">*</span></span>
          <span class="pms-text-9-5px fw-semibold pms-text-slate-400 text-lowercase">(editable)</span>
        </label>
        <div class="d-flex align-items-center gap-2">
          <div class="position-relative pms-flex-1">
            <span class="position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 font-monospace pms-text-xs pe-none"><i class="fa-solid fa-hashtag pms-text-11px"></i></span>
            <input type="text" id="form-privilege-number" name="privilege_number" class="w-100 pms-h-10 pms-pl-8 pms-pr-3 pms-text-xs rounded-3 border pms-border-slate-200 bg-white pms-text-slate-900 font-monospace fw-bolder text-uppercase pms-tracking-wider pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="e.g. PRV-1001" required>
          </div>
          <button type="button" onclick="generateRandomPrivilegeNumber()" class="pms-h-10 pms-px-3-5 rounded-3 pms-bg-indigo-50 pms-hover-bg-indigo-100 pms-text-indigo-700 border pms-border-indigo-200-80 pms-text-xs fw-bold d-flex align-items-center pms-gap-1-5 flex-shrink-0 pms-transition-all pms-cursor-pointer shadow-sm" title="Auto generate random unique code">
            <i class="fa-solid fa-wand-magic-sparkles pms-text-indigo-500 pms-text-11px"></i>
            <span class="text-nowrap">Auto Gen</span>
          </button>
        </div>
      </div>

      <!-- Room Discount Section -->
      <div class="p-3 rounded-4 border pms-border-indigo-200-80 pms-bg-indigo-50-50 pms-space-y-3">
        <div class="d-flex align-items-center justify-content-between">
          <span class="pms-text-xs fw-bolder pms-text-indigo-900 text-uppercase pms-tracking-wide d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-tag pms-text-indigo-600"></i> Room Tariff Discount
          </span>
          <span class="pms-text-9-5px fw-bold pms-text-indigo-600 pms-bg-indigo-100-80 px-2 pms-py-0-5 rounded-pill text-uppercase pms-tracking-wider">Room Bookings</span>
        </div>
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
          <div>
            <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Discount Type</label>
            <select id="form-room-discount-type" name="room_discount_type" class="w-100 pms-h-9-5 pms-px-3 pms-text-xs rounded-3 border pms-border-slate-200 bg-white pms-text-slate-800 pms-focus-outline-none pms-focus-border-indigo-500 fw-bold pms-cursor-pointer pms-transition-all" onchange="toggleDiscountLabels()">
              <option value="percentage">Percentage (%)</option>
              <option value="amount">Solid Amount (₹)</option>
            </select>
          </div>
          <div>
            <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Discount Value</label>
            <div class="position-relative">
              <input type="number" id="form-room-discount-value" name="room_discount_value" min="0" step="any" class="w-100 pms-h-9-5 pms-pl-3 pms-pr-8 pms-text-xs rounded-3 border pms-border-slate-200 bg-white pms-text-slate-800 pms-focus-outline-none pms-focus-border-indigo-500 font-monospace fw-bold pms-transition-all" placeholder="0.00" value="0">
              <span id="room-discount-suffix" class="position-absolute pms-right-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-xs fw-bold pms-text-indigo-600 pe-none">%</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Restaurant Food Discount Section -->
      <div class="p-3 rounded-4 border pms-border-rose-200-80 pms-bg-rose-50-50 pms-space-y-3">
        <div class="d-flex align-items-center justify-content-between">
          <span class="pms-text-xs fw-bolder pms-text-rose-900 text-uppercase pms-tracking-wide d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-utensils pms-text-rose-600"></i> Restaurant Food Discount
          </span>
          <span class="pms-text-9-5px fw-bold pms-text-rose-600 pms-bg-rose-100-80 px-2 pms-py-0-5 rounded-pill text-uppercase pms-tracking-wider">Dining POS</span>
        </div>
        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
          <div>
            <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Food Discount Type</label>
            <select id="form-food-discount-type" name="food_discount_type" class="w-100 pms-h-9-5 pms-px-3 pms-text-xs rounded-3 border pms-border-slate-200 bg-white pms-text-slate-800 pms-focus-outline-none pms-focus-border-rose-500 fw-bold pms-cursor-pointer pms-transition-all" onchange="toggleDiscountLabels()">
              <option value="percentage">Percentage (%)</option>
              <option value="amount">Solid Amount (₹)</option>
            </select>
          </div>
          <div>
            <label class="d-block pms-text-11px fw-bold pms-text-slate-600 mb-1">Food Discount Value</label>
            <div class="position-relative">
              <input type="number" id="form-food-discount-value" name="food_discount_value" min="0" step="any" class="w-100 pms-h-9-5 pms-pl-3 pms-pr-8 pms-text-xs rounded-3 border pms-border-slate-200 bg-white pms-text-slate-800 pms-focus-outline-none pms-focus-border-rose-500 font-monospace fw-bold pms-transition-all" placeholder="0.00" value="0">
              <span id="food-discount-suffix" class="position-absolute pms-right-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-xs fw-bold pms-text-rose-600 pe-none">%</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Status Selection -->
      <div>
        <label for="form-status" class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">Status <span class="pms-text-rose-500">*</span></label>
        <select id="form-status" name="status" class="w-100 pms-h-10 pms-px-3-5 pms-text-xs rounded-3 border pms-border-slate-200 bg-white pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 fw-semibold pms-cursor-pointer pms-transition-all">
          <option value="Active">Active</option>
          <option value="Inactive">Inactive</option>
        </select>
      </div>

      <div class="pms-pt-3 border-top pms-border-slate-100 d-flex align-items-center justify-content-end pms-gap-2-5">
        <button type="button" onclick="closeCrudModal()" class="pms-h-10 pms-px-4-5 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer">Cancel</button>
        <button type="submit" id="submit-btn" class="pms-h-10 pms-px-5 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-shadow-indigo-200 pms-transition-all pms-cursor-pointer d-flex align-items-center pms-gap-1-5">
          <i class="fa-solid fa-floppy-disk pms-text-xs"></i>
          <span>Save Privilege Card</span>
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
  let tableData = @json($items);
  let selectedRowIds = new Set();
  let searchTimer = null;

  function toggleDiscountLabels() {
    const rType = document.getElementById('form-room-discount-type').value;
    const rSuffix = document.getElementById('room-discount-suffix');
    if (rSuffix) rSuffix.textContent = rType === 'amount' ? '₹' : '%';

    const fType = document.getElementById('form-food-discount-type').value;
    const fSuffix = document.getElementById('food-discount-suffix');
    if (fSuffix) fSuffix.textContent = fType === 'amount' ? '₹' : '%';
  }

  function generateRandomPrivilegeNumber() {
    const rand = Math.floor(1000 + Math.random() * 9000);
    document.getElementById('form-privilege-number').value = 'PRV-' + rand;
  }

  function handleGuestSearch(query) {
    clearTimeout(searchTimer);
    const resultsContainer = document.getElementById('guest-search-results');
    if (!query || query.trim().length < 2) {
      resultsContainer.classList.add('d-none');
      resultsContainer.innerHTML = '';
      return;
    }

    searchTimer = setTimeout(() => {
      fetch(`{{ route('admin.utilities.frontoffice.privilege.search-guests') }}?q=${encodeURIComponent(query.trim())}`, {
        headers: { 'Accept': 'application/json' }
      })
      .then(res => res.json())
      .then(res => {
        if (res.success && res.data && res.data.length > 0) {
          resultsContainer.innerHTML = res.data.map(g => `
            <div class="pms-p-2-5 pms-hover-bg-indigo-50 pms-cursor-pointer d-flex justify-content-between align-items-center pms-transition-colors" onclick="selectGuest(${JSON.stringify(g).replace(/"/g, '&quot;')})">
              <div>
                <div class="pms-text-xs fw-bold pms-text-slate-800">${escapeHtml(g.guest_name)}</div>
                <div class="pms-text-11px font-monospace pms-text-slate-500">${escapeHtml(g.mobile || 'No mobile')} ${g.city ? '• ' + escapeHtml(g.city) : ''}</div>
              </div>
              <span class="pms-text-10px fw-bold pms-text-indigo-600 pms-bg-indigo-100-70 px-2 pms-py-0-5 rounded-1">Select</span>
            </div>
          `).join('');
          resultsContainer.classList.remove('d-none');
        } else {
          resultsContainer.innerHTML = `
            <div class="pms-p-3 pms-text-xs pms-text-slate-600 fw-semibold text-center">
              No existing guest matched — enter Guest Name &amp; Phone below to create a new Privilege Member directly.
            </div>
          `;
          resultsContainer.classList.remove('d-none');
        }
      })
      .catch(() => {
        resultsContainer.classList.add('d-none');
      });
    }, 250);
  }

  function onQuickGuestSelect(selectEl) {
    const selectedOpt = selectEl.options[selectEl.selectedIndex];
    if (!selectedOpt || !selectedOpt.value) return;
    const g = {
      id: selectedOpt.value,
      guest_name: selectedOpt.dataset.name,
      mobile: selectedOpt.dataset.phone
    };
    selectGuest(g);
  }

  function selectGuest(g) {
    document.getElementById('form-guest-id').value = g.id || '';
    document.getElementById('form-guest-name').value = g.guest_name || '';
    document.getElementById('form-guest-phone').value = g.mobile || '';

    document.getElementById('selected-guest-name').textContent = g.guest_name || 'Guest';
    document.getElementById('selected-guest-phone').textContent = g.mobile ? ('+91 ' + g.mobile) : 'No Phone Registered';

    document.getElementById('selected-guest-display').classList.remove('d-none');
    document.getElementById('guest-search-results').classList.add('d-none');
    document.getElementById('guest-search-input').value = '';
    document.getElementById('guest-quick-select-wrap').classList.add('d-none');
  }

  function clearSelectedGuest() {
    document.getElementById('form-guest-id').value = '';
    document.getElementById('form-guest-name').value = '';
    document.getElementById('form-guest-phone').value = '';
    document.getElementById('selected-guest-display').classList.add('d-none');
    document.getElementById('guest-quick-select-wrap').classList.remove('d-none');
    document.getElementById('quick-guest-select').value = '';
  }

  function openAddModal() {
    document.getElementById('crud-form').reset();
    document.getElementById('form-id').value = '';
    document.getElementById('modal-title').textContent = 'Add Privilege Card';
    clearSelectedGuest();
    generateRandomPrivilegeNumber();
    toggleDiscountLabels();
    document.getElementById('crud-modal').classList.remove('d-none');
  }

  function openEditModal(item) {
    document.getElementById('crud-form').reset();
    document.getElementById('form-id').value = item.id;
    document.getElementById('modal-title').textContent = 'Edit Privilege Card';

    selectGuest({
      id: item.guest_id,
      guest_name: item.guest_name,
      mobile: item.guest_phone
    });

    document.getElementById('form-privilege-number').value = item.privilege_number;
    document.getElementById('form-room-discount-type').value = item.room_discount_type || 'percentage';
    document.getElementById('form-room-discount-value').value = item.room_discount_value || 0;
    document.getElementById('form-food-discount-type').value = item.food_discount_type || 'percentage';
    document.getElementById('form-food-discount-value').value = item.food_discount_value || 0;
    document.getElementById('form-status').value = item.status || 'Active';

    toggleDiscountLabels();
    document.getElementById('crud-modal').classList.remove('d-none');
  }

  function closeCrudModal() {
    document.getElementById('crud-modal').classList.add('d-none');
    document.getElementById('guest-search-results').classList.add('d-none');
  }

  function handleFormSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('form-id').value;
    const isEdit = Boolean(id);
    const submitBtn = document.getElementById('submit-btn');
    const origHtml = submitBtn.innerHTML;

    const guestName = document.getElementById('form-guest-name').value.trim();
    const guestPhone = document.getElementById('form-guest-phone').value.trim();
    const guestId = document.getElementById('form-guest-id').value;
    const privNumber = document.getElementById('form-privilege-number').value.trim();

    if (!guestName) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({ icon: 'warning', title: 'Guest Required', text: 'Please select an existing past guest or enter guest name!' });
      } else {
        alert('Please select an existing past guest or enter guest name!');
      }
      return;
    }

    if (!privNumber) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({ icon: 'warning', title: 'Privilege Number Required', text: 'Please enter a unique privilege card number or click Auto Gen.' });
      } else {
        alert('Please enter a privilege card number.');
      }
      return;
    }

    const payload = {
      guest_id: guestId ? parseInt(guestId) : null,
      guest_name: guestName,
      guest_phone: guestPhone || 'N/A',
      privilege_number: privNumber,
      room_discount_type: document.getElementById('form-room-discount-type').value,
      room_discount_value: parseFloat(document.getElementById('form-room-discount-value').value) || 0,
      food_discount_type: document.getElementById('form-food-discount-type').value,
      food_discount_value: parseFloat(document.getElementById('form-food-discount-value').value) || 0,
      status: document.getElementById('form-status').value,
    };

    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Saving...';

    const url = isEdit 
      ? `{{ url('admin/utilities/front-office/privilege') }}/${id}`
      : `{{ route('admin.utilities.frontoffice.privilege.store') }}`;
    const method = isEdit ? 'PUT' : 'POST';

    fetch(url, {
      method: method,
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': '{{ csrf_token() }}'
      },
      body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(res => {
      submitBtn.disabled = false;
      submitBtn.innerHTML = origHtml;
      if (res.success) {
        closeCrudModal();
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'success', title: 'Success', text: res.message, timer: 1500, showConfirmButton: false });
        }
        loadTableData();
      } else {
        if (typeof Swal !== 'undefined') {
          Swal.fire({ icon: 'error', title: 'Validation Error', text: res.message || 'Validation error' });
        } else {
          alert(res.message || 'Validation error');
        }
      }
    })
    .catch(err => {
      submitBtn.disabled = false;
      submitBtn.innerHTML = origHtml;
      alert('Request failed. Please try again.');
    });
  }

  function deleteItem(id) {
    const doDelete = () => {
      fetch(`{{ url('admin/utilities/front-office/privilege') }}/${id}`, {
        method: 'DELETE',
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
      })
      .then(res => res.json())
      .then(res => {
        if (res.success) {
          if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'success', title: 'Deleted', text: res.message, timer: 1200, showConfirmButton: false });
          }
          loadTableData();
        } else {
          alert(res.message || 'Delete failed');
        }
      });
    };

    if (typeof Swal !== 'undefined') {
      Swal.fire({
        title: 'Delete Privilege Card?',
        text: 'Are you sure you want to delete this privilege membership?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        confirmButtonText: 'Yes, delete it!'
      }).then((result) => {
        if (result.isConfirmed) doDelete();
      });
    } else if (confirm('Are you sure you want to delete this privilege membership?')) {
      doDelete();
    }
  }

  function handleBulkDelete() {
    if (selectedRowIds.size === 0) return;
    const ids = Array.from(selectedRowIds);

    const doBulk = () => {
      fetch(`{{ route('admin.utilities.frontoffice.privilege.bulk-destroy') }}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify({ ids: ids })
      })
      .then(res => res.json())
      .then(res => {
        if (res.success) {
          selectedRowIds.clear();
          updateBulkDeleteBtn();
          loadTableData();
        }
      });
    };

    if (typeof Swal !== 'undefined') {
      Swal.fire({
        title: 'Delete Selected?',
        text: `Delete ${ids.length} selected privilege card(s)?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        confirmButtonText: 'Yes, delete all'
      }).then((result) => {
        if (result.isConfirmed) doBulk();
      });
    } else if (confirm(`Delete ${ids.length} selected privilege cards?`)) {
      doBulk();
    }
  }

  function handleSearch(val) {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      loadTableData();
    }, 300);
  }

  function handleStatusFilter(val) {
    loadTableData();
  }

  function loadTableData() {
    const search = document.getElementById('table-search').value;
    const status = document.getElementById('status-filter').value;

    fetch(`{{ route('admin.utilities.frontoffice.privilege.index') }}?search=${encodeURIComponent(search)}&status=${encodeURIComponent(status)}`, {
      headers: { 'Accept': 'application/json' }
    })
    .then(res => res.json())
    .then(res => {
      if (res.success) {
        tableData = res.data;
        renderTable(res.data);
        document.getElementById('view-count').textContent = `${res.count} Members`;
      }
    });
  }

  function renderTable(data) {
    const tbody = document.getElementById('table-body');
    if (!data || data.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="9" class="px-3 py-5 text-center pms-text-slate-400">
            <div class="d-flex flex-column align-items-center justify-content-center gap-2">
              <i class="fa-solid fa-id-card-clip pms-text-3xl pms-text-slate-300"></i>
              <p class="pms-text-xs fw-semibold">No privilege members found.</p>
            </div>
          </td>
        </tr>
      `;
      return;
    }

    tbody.innerHTML = data.map((item, idx) => {
      const roomDiscountFmt = item.room_discount_type === 'amount' 
        ? `₹ ${Number(item.room_discount_value).toFixed(2)}` 
        : `${Number(item.room_discount_value)}%`;

      const foodDiscountFmt = item.food_discount_type === 'amount' 
        ? `₹ ${Number(item.food_discount_value).toFixed(2)}` 
        : `${Number(item.food_discount_value)}%`;

      return `
        <tr class="pms-hover-bg-slate-50-70 pms-transition-colors" data-id="${item.id}">
          <td class="px-3 pms-py-3 text-center">
            <input type="checkbox" class="row-select-check pms-cursor-pointer pms-w-4 pms-h-4 rounded-1 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-border-slate-300" value="${item.id}" ${selectedRowIds.has(String(item.id)) ? 'checked' : ''} onchange="handleRowSelect(this, '${item.id}')">
          </td>
          <td class="pms-px-3 pms-py-3 font-monospace fw-bold pms-text-slate-400 pms-text-11px">${idx + 1}</td>
          <td class="px-3 pms-py-3 font-monospace fw-bolder pms-text-indigo-700">
            <div class="d-flex align-items-center gap-2">
              <span class="pms-w-6 pms-h-6 rounded-1 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center flex-shrink-0">
                <i class="fa-solid fa-id-card-clip pms-text-xs"></i>
              </span>
              <span>${escapeHtml(item.privilege_number)}</span>
            </div>
          </td>
          <td class="px-3 pms-py-3 fw-bold pms-text-slate-800">
            ${escapeHtml(item.guest_name)}
            ${item.guest_id ? '<span class="ms-1 pms-text-9px fw-bold pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200">Verified</span>' : ''}
          </td>
          <td class="px-3 pms-py-3 font-monospace pms-text-slate-600">
            ${escapeHtml(item.guest_phone || 'N/A')}
          </td>
          <td class="px-3 pms-py-3 fw-semibold pms-text-slate-800">
            <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80">
              <i class="fa-solid fa-tag pms-text-9px"></i> ${roomDiscountFmt}
            </span>
          </td>
          <td class="px-3 pms-py-3 fw-semibold pms-text-slate-800">
            <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-80">
              <i class="fa-solid fa-utensils pms-text-9px"></i> ${foodDiscountFmt}
            </span>
          </td>
          <td class="px-3 pms-py-3">
            ${item.status === 'Active'
              ? '<span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">Active</span>'
              : '<span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-slate-100 pms-text-slate-600 border pms-border-slate-200">Inactive</span>'
            }
          </td>
          <td class="px-3 pms-py-3 text-end text-nowrap">
            <div class="d-flex align-items-center justify-content-end pms-gap-1-5">
              <button type="button" class="pms-w-8 pms-h-8 rounded-2 pms-bg-slate-50 pms-hover-bg-indigo-50 pms-text-slate-600 pms-hover-text-indigo-600 d-flex align-items-center justify-content-center pms-transition-colors pms-cursor-pointer" title="Edit" onclick='openEditModal(${JSON.stringify(item)})'>
                <i class="fa-solid fa-pen-to-square pms-text-xs"></i>
              </button>
              <button type="button" class="pms-w-8 pms-h-8 rounded-2 pms-bg-slate-50 pms-hover-bg-rose-50 pms-text-slate-600 pms-hover-text-rose-600 d-flex align-items-center justify-content-center pms-transition-colors pms-cursor-pointer" title="Delete" onclick="deleteItem('${item.id}')">
                <i class="fa-solid fa-trash-can pms-text-xs"></i>
              </button>
            </div>
          </td>
        </tr>
      `;
    }).join('');
  }

  function handleRowSelect(checkbox, id) {
    if (checkbox.checked) {
      selectedRowIds.add(String(id));
    } else {
      selectedRowIds.delete(String(id));
    }
    updateBulkDeleteBtn();
  }

  function toggleSelectAll(masterCheckbox) {
    const checks = document.querySelectorAll('.row-select-check');
    checks.forEach(chk => {
      chk.checked = masterCheckbox.checked;
      if (masterCheckbox.checked) {
        selectedRowIds.add(String(chk.value));
      } else {
        selectedRowIds.delete(String(chk.value));
      }
    });
    updateBulkDeleteBtn();
  }

  function updateBulkDeleteBtn() {
    const btn = document.getElementById('btn-bulk-delete');
    const countSpan = document.getElementById('bulk-selected-count');
    if (btn && countSpan) {
      countSpan.textContent = selectedRowIds.size;
      if (selectedRowIds.size > 0) {
        btn.classList.remove('d-none');
        btn.classList.add('d-inline-flex');
      } else {
        btn.classList.add('d-none');
        btn.classList.remove('d-inline-flex');
      }
    }
  }

  function exportDataCSV() {
    if (!tableData || tableData.length === 0) return;
    let csv = 'Privilege Number,Guest Name,Guest Phone,Room Discount Type,Room Discount Value,Food Discount Type,Food Discount Value,Status\n';
    tableData.forEach(item => {
      csv += `"${item.privilege_number}","${item.guest_name}","${item.guest_phone || ''}","${item.room_discount_type}","${item.room_discount_value}","${item.food_discount_type}","${item.food_discount_value}","${item.status}"\n`;
    });
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.setAttribute('download', 'privilege_members.csv');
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
</script>
@endpush
