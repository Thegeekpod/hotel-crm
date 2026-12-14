@extends('admin.layouts.app')

@section('title', 'Company Manage - Hotel Sagar Sonnet PMS')

@section('content')
<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-6">
  <!-- Page Header -->
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div class="d-flex align-items-center pms-gap-3">
      <div class="pms-w-2-5 pms-h-8 pms-bg-indigo-600 rounded-pill"></div>
      <div>
        <h1 class="pms-text-xl pms-lg-text-2xl fw-bolder pms-text-slate-800 pms-tracking-tight">Administrator • Master Data Management</h1>
        <p class="pms-text-xs pms-lg-text-sm pms-text-slate-500 fw-medium">Configure corporate accounts, corporate billing details, addresses, and tax rates.</p>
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
              <h2 class="pms-text-base fw-bold pms-text-slate-800 pms-tracking-tight">Company Directory</h2>
              <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-60" id="view-count">{{ count($items) }} Companies</span>
            </div>
            <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5">Manage corporate accounts, corporate billing details, addresses, and GSTIN numbers.</p>
          </div>
          <button type="button" class="pms-h-9-5 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-shadow-indigo-200 pms-transition-all d-flex align-items-center gap-2 align-self-start align-self-sm-auto pms-cursor-pointer" onclick="openAddModal()">
            <i class="fa-solid fa-plus pms-text-xs"></i> Add Company
          </button>
        </div>

        <!-- Toolbar -->
        <div class="p-3 border-bottom pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3 bg-white">
          <div class="d-flex flex-wrap align-items-center pms-gap-2-5 pms-flex-1 pms-max-w-xl">
            <div class="position-relative pms-flex-1 pms-min-w-200px">
              <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
              <input type="text" id="table-search" class="w-100 pms-h-9-5 pms-pl-9 pms-pr-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="Search company, GSTIN, phone..." value="{{ request('search') }}" oninput="handleSearch(this.value)">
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
                <th class="px-3 pms-py-3-5">Company Name</th>
                <th class="px-3 pms-py-3-5">GSTIN</th>
                <th class="px-3 pms-py-3-5">Phone Number</th>
                <th class="px-3 pms-py-3-5">Address</th>
                <th class="px-3 pms-py-3-5">Discount</th>
                <th class="px-3 pms-py-3-5">Meal Discounts</th>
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
                <td class="px-3 pms-py-3 fw-bold pms-text-slate-800">
                  <div class="d-flex align-items-center pms-gap-2-5">
                    <span class="pms-w-7 pms-h-7 rounded-2 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center flex-shrink-0">
                      <i class="fa-solid fa-building pms-text-xs"></i>
                    </span>
                    <span class="fw-bold pms-text-slate-800">{{ $item->name }}</span>
                  </div>
                </td>
                <td class="px-3 pms-py-3">
                  @if($item->gstin)
                    <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-bg-sky-50 pms-text-sky-700 border pms-border-sky-200-60 font-monospace pms-text-11px fw-bold">{{ $item->gstin }}</span>
                  @else
                    <span class="pms-text-slate-400 pms-text-11px">-</span>
                  @endif
                </td>
                <td class="px-3 pms-py-3 fw-semibold pms-text-slate-600 pms-text-xs">
                  @if($item->phone)
                    <span class="d-inline-flex align-items-center pms-gap-1-5"><i class="fa-solid fa-phone pms-text-10px pms-text-slate-400"></i> {{ $item->phone }}</span>
                  @else
                    <span class="pms-text-slate-400">-</span>
                  @endif
                </td>
                <td class="px-3 pms-py-3 pms-text-slate-500 pms-max-w-200px text-truncate" title="{{ $item->address }}">
                  {{ $item->address ?: '-' }}
                </td>
                <td class="px-3 pms-py-3">
                  @if($item->discount_type === 'amount' && (float)$item->discount_value > 0)
                    <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60 font-monospace pms-text-11px fw-bold">
                      <i class="fa-solid fa-indian-rupee-sign pms-text-9px"></i> {{ number_format($item->discount_value, 2) }}
                    </span>
                  @elseif((float)$item->discount_value > 0)
                    <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-bg-purple-50 pms-text-purple-700 border pms-border-purple-200-60 font-monospace pms-text-11px fw-bold">
                      <i class="fa-solid fa-percent pms-text-9px"></i> {{ (float)$item->discount_value }}%
                    </span>
                  @else
                    <span class="pms-text-slate-400 pms-text-11px">0% (None)</span>
                  @endif
                </td>
                <td class="px-3 pms-py-3">
                  @if(!empty($item->meal_discounts) && is_array($item->meal_discounts) && count($item->meal_discounts) > 0)
                    <div class="d-flex flex-column gap-1">
                      @foreach($item->meal_discounts as $md)
                        @php
                          $mPlan = $mealPlans->firstWhere('id', $md['meal_plan_id'] ?? null);
                          $pName = $mPlan ? $mPlan->plan_name : 'Plan #' . ($md['meal_plan_id'] ?? '');
                          $mVal = (float)($md['discount_value'] ?? 0);
                          $mType = $md['discount_type'] ?? 'percentage';
                        @endphp
                        <div class="d-inline-flex align-items-center pms-gap-1-5 pms-text-11px">
                          <span class="fw-bold pms-text-slate-600">{{ $pName }}:</span>
                          @if($mType === 'amount')
                            <span class="d-inline-flex align-items-center pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60 font-monospace pms-text-10px fw-bold">
                              ₹ {{ number_format($mVal, 2) }}
                            </span>
                          @else
                            <span class="d-inline-flex align-items-center pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-purple-50 pms-text-purple-700 border pms-border-purple-200-60 font-monospace pms-text-10px fw-bold">
                              {{ $mVal }}%
                            </span>
                          @endif
                        </div>
                      @endforeach
                    </div>
                  @else
                    <span class="pms-text-slate-400 pms-text-11px">-</span>
                  @endif
                </td>
                <td class="px-3 pms-py-3">
                  @if((float)($item->food_value ?? 0) > 0)
                    <span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-60 font-monospace pms-text-11px fw-bold">
                      <i class="fa-solid fa-utensils pms-text-9px"></i>
                      @if(($item->food_discount ?? 'percentage') === 'amount')
                        ₹ {{ number_format((float)$item->food_value, 2) }}
                      @else
                        {{ (float)$item->food_value }}%
                      @endif
                    </span>
                  @else
                    <span class="pms-text-slate-400 pms-text-11px">0% (None)</span>
                  @endif
                </td>
                <td class="px-3 pms-py-3">
                  @if($item->status === 'Active')
                    <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60">
                      <span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-emerald-500"></span> Active
                    </span>
                  @else
                    <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200-60">
                      <span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-amber-500"></span> Inactive
                    </span>
                  @endif
                </td>
                <td class="px-3 pms-py-3 text-end">
                  <div class="d-inline-flex align-items-center gap-1 justify-content-end">
                    <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-text-slate-500 pms-hover-text-indigo-600 pms-hover-bg-indigo-50 border pms-border-slate-200 pms-transition-all d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="openEditModal({{ $item->id }})" title="Edit Record">
                      <i class="fa-solid fa-pen pms-text-xs"></i>
                    </button>
                    <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-text-slate-500 pms-hover-text-rose-600 pms-hover-bg-rose-50 border pms-border-slate-200 pms-transition-all d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="deleteItem({{ $item->id }})" title="Delete Record">
                      <i class="fa-solid fa-trash pms-text-xs"></i>
                    </button>
                  </div>
                </td>
              </tr>
              @empty
              <tr>
                <td colspan="10" class="px-4 py-5 text-center pms-text-slate-400">
                  <i class="fa-solid fa-inbox pms-text-3xl mb-2 pms-text-slate-300 d-block"></i>
                  No companies found. Click "+ Add Company" to create one.
                </td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <!-- Pagination & Rows Controls -->
        <div class="p-3 border-top pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 pms-bg-slate-50-50" id="table-pagination-bar">
          <div class="pms-text-xs pms-text-slate-500 fw-medium" id="pagination-info">
            Showing 1 to {{ count($items) }} of {{ count($items) }} records
          </div>
          <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
              <span class="pms-text-xs pms-text-slate-500 fw-semibold">Rows:</span>
              <select id="rows-per-page" class="pms-h-8 pms-px-2-5 rounded-2 border pms-border-slate-200 bg-white pms-text-xs fw-bold pms-text-slate-700 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" onchange="handlePageSizeChange(this.value)">
                <option value="10" selected>10</option>
                <option value="20">20</option>
                <option value="100">100</option>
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

<!-- Add / Edit Modal -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="crud-modal">
  <div class="w-100 pms-max-w-2xl bg-white rounded-4 shadow-lg border pms-border-slate-100 overflow-hidden d-flex flex-column pms-max-h-90vh">
    <div class="px-4 py-3 border-bottom pms-border-slate-100 d-flex justify-content-between align-items-center pms-bg-slate-50-50">
      <h3 class="pms-text-base fw-bold pms-text-slate-800 d-flex align-items-center pms-gap-2-5">
        <span class="pms-w-8 pms-h-8 rounded-3 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-sm">
          <i class="fa-solid fa-building"></i>
        </span>
        <span id="modal-title">Add Company</span>
      </h3>
      <button type="button" class="pms-w-8 pms-h-8 rounded-2 pms-text-slate-400 pms-hover-text-slate-600 pms-hover-bg-slate-100 pms-transition-colors d-flex align-items-center justify-content-center pms-cursor-pointer pms-text-base" onclick="closeModal('crud-modal')">&times;</button>
    </div>
    <form id="crud-form" onsubmit="handleFormSubmit(event)" class="d-flex flex-column pms-flex-1 overflow-hidden">
      <input type="hidden" id="item-id">
      <div class="p-4 pms-space-y-4 overflow-y-auto pms-bg-slate-50-50">
        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">Company Name <span class="pms-text-rose-500">*</span></label>
          <input type="text" id="form-name" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="e.g. Tata Consultancy Services, Infosys Ltd" required>
        </div>
        <div class="bs-grid pms-grid-cols-1 pms-md-grid-cols-2 gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">GSTIN Number</label>
            <input type="text" id="form-gstin" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all text-uppercase" placeholder="e.g. 19ABCDE1234F1Z5">
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">Phone Number</label>
            <input type="text" id="form-phone" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="e.g. +91 98765 43210">
          </div>
        </div>
        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">Office Address</label>
          <textarea id="form-address" class="w-100 pms-p-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" rows="2" placeholder="e.g. Plot No 4, Sector V, Salt Lake City, Kolkata, WB"></textarea>
        </div>

        <!-- Discount Configuration (Percentage / Solid Amount) -->
        <div class="bg-white border pms-border-slate-200 rounded-3 p-3 pms-space-y-3 shadow-sm">
          <label class="d-block pms-text-xs fw-bold pms-text-slate-700">Corporate Discount Type <span class="pms-text-rose-500">*</span></label>
          <div class="d-flex align-items-center gap-4">
            <label class="d-inline-flex align-items-center gap-2 pms-text-xs fw-bold pms-text-slate-700 pms-cursor-pointer">
              <input type="radio" name="form_discount_type" id="radio-discount-percentage" value="percentage" checked onchange="handleDiscountTypeChange('percentage')" class="pms-w-4 pms-h-4 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-border-slate-300 pms-cursor-pointer">
              <span class="d-flex align-items-center pms-gap-1-5"><i class="fa-solid fa-percent pms-text-indigo-600 pms-text-11px"></i> Percentage (%)</span>
            </label>
            <label class="d-inline-flex align-items-center gap-2 pms-text-xs fw-bold pms-text-slate-700 pms-cursor-pointer">
              <input type="radio" name="form_discount_type" id="radio-discount-amount" value="amount" onchange="handleDiscountTypeChange('amount')" class="pms-w-4 pms-h-4 pms-text-emerald-600 pms-focus-ring-emerald-500 pms-border-slate-300 pms-cursor-pointer">
              <span class="d-flex align-items-center pms-gap-1-5"><i class="fa-solid fa-indian-rupee-sign pms-text-emerald-600 pms-text-11px"></i> Solid Amount (₹)</span>
            </label>
          </div>

          <!-- Dynamic Input: Percentage -->
          <div id="container-discount-percentage" class="pms-space-y-1">
            <label class="d-block pms-text-11px fw-semibold pms-text-slate-500">Discount Percentage (%)</label>
            <div class="position-relative">
              <input type="number" id="form-discount-percentage" class="w-100 pms-h-9-5 pms-pr-8 pms-pl-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-bold font-monospace pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="e.g. 10.00" min="0" max="100" step="any">
              <span class="position-absolute pms-right-3-5 pms-top-1-2 pms-neg-translate-y-1-2 fw-bold pms-text-slate-400 pms-text-xs">%</span>
            </div>
            <p class="pms-text-11px pms-text-slate-400">Specify applicable percentage discount (0 to 100%).</p>
          </div>

          <!-- Dynamic Input: Solid Amount -->
          <div id="container-discount-amount" class="pms-space-y-1 d-none">
            <label class="d-block pms-text-11px fw-semibold pms-text-slate-500">Solid Discount Amount (₹)</label>
            <div class="position-relative">
              <span class="position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 fw-bold pms-text-emerald-600 pms-text-xs">₹</span>
              <input type="number" id="form-discount-amount" class="w-100 pms-h-9-5 pms-pl-8 pms-pr-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-bold font-monospace pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="e.g. 500.00" min="0" step="any">
            </div>
            <p class="pms-text-11px pms-text-slate-400">Specify flat solid amount deduction per reservation in INR.</p>
          </div>
        </div>

        <!-- Meal Plan Discounts Configuration -->
        <div class="bg-white border pms-border-slate-200 rounded-3 p-3 pms-space-y-3 shadow-sm">
          <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
            <div>
              <label class="d-flex align-items-center pms-gap-1-5 pms-text-xs fw-bold pms-text-slate-700">
                <i class="fa-solid fa-utensils pms-text-amber-500 pms-text-xs"></i>
                <span>Meal Plan Discounts</span>
              </label>
              <p class="pms-text-11px pms-text-slate-400">Configure specific corporate meal plan discounts.</p>
            </div>
            <button type="button" class="pms-h-8 pms-px-3 rounded-2 border pms-border-indigo-200 pms-bg-indigo-50-50 pms-hover-bg-indigo-50 pms-text-indigo-700 pms-text-xs fw-bold pms-transition-all d-flex align-items-center pms-gap-1-5 pms-cursor-pointer align-self-start align-self-sm-auto" onclick="addMealDiscountRow()">
              <i class="fa-solid fa-plus pms-text-10px"></i> Add Meal Discount
            </button>
          </div>

          <div id="meal-discounts-container" class="pms-space-y-2">
            <!-- Dynamic rows will be rendered here -->
          </div>
        </div>

        <!-- Restaurant Food Discount Configuration -->
        <div class="bg-white border pms-border-slate-200 rounded-3 p-3 pms-space-y-3 shadow-sm">
          <div>
            <label class="d-flex align-items-center pms-gap-1-5 pms-text-xs fw-bold pms-text-slate-700">
              <i class="fa-solid fa-utensils pms-text-rose-500 pms-text-xs"></i>
              <span>Restaurant Food Discount</span>
            </label>
            <p class="pms-text-11px pms-text-slate-400">Default food discount applied on POS dining & room service orders for this corporate account.</p>
          </div>

          <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 pms-gap-3">
            <div>
              <label class="d-block pms-text-11px fw-semibold pms-text-slate-500 mb-1">Discount Type (food_discount)</label>
              <select id="form-food-discount" class="admin-form-input pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-bold pms-text-slate-700 w-100 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-cursor-pointer" onchange="updateFoodDiscountSuffix()">
                <option value="percentage">Percentage (%)</option>
                <option value="amount">Solid Amount (₹)</option>
              </select>
            </div>
            <div>
              <label class="d-block pms-text-11px fw-semibold pms-text-slate-500 mb-1">Discount Value (food_value)</label>
              <div class="position-relative">
                <input type="number" id="form-food-value" class="admin-form-input pms-h-9-5 pms-pr-8 pms-pl-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-bold font-monospace pms-text-slate-800 w-100 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500" placeholder="e.g. 10.00" min="0" step="any">
                <span id="food-val-suffix" class="position-absolute pms-right-3-5 pms-top-1-2 pms-neg-translate-y-1-2 fw-bold pms-text-slate-400 pms-text-xs">%</span>
              </div>
            </div>
          </div>
        </div>

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">Status <span class="pms-text-rose-500">*</span></label>
          <select id="form-status" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" required>
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
          </select>
        </div>
      </div>
      <div class="px-4 pms-py-3-5 bg-white border-top pms-border-slate-100 d-flex justify-content-end align-items-center pms-gap-2-5">
        <button type="button" class="pms-h-9-5 px-3 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer" onclick="closeModal('crud-modal')">Cancel</button>
        <button type="submit" class="pms-h-9-5 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-shadow-indigo-200 pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer" id="btn-save">
          <i class="fa-solid fa-floppy-disk pms-text-xs"></i> Save Company
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
  const urlParams = new URLSearchParams(window.location.search);
  let searchQuery = urlParams.get('search') || "{{ request('search') }}" || '';
  let statusFilter = urlParams.get('status') || "{{ request('status', 'all') }}" || 'all';
  let currentPage = parseInt(urlParams.get('page') || '1', 10);
  let pageSize = urlParams.get('per_page') || "{{ request('per_page', '10') }}" || '10';
  let tableRecords = @json($items);
  let availableMealPlans = @json($mealPlans ?? []);
  let mealRowCounter = 0;

  const baseUrl = "{{ url('admin/utilities/front-office/company') }}";
  const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

  function updateUrlParams() {
    const params = new URLSearchParams();
    if (searchQuery) params.set('search', searchQuery);
    if (statusFilter && statusFilter !== 'all') params.set('status', statusFilter);
    if (currentPage > 1) params.set('page', currentPage);
    if (pageSize !== '10') params.set('per_page', pageSize);

    const newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
    window.history.replaceState(null, '', newUrl);
  }

  function handleDiscountTypeChange(type) {
    const pctWrap = document.getElementById('container-discount-percentage');
    const amtWrap = document.getElementById('container-discount-amount');
    if (type === 'amount') {
      pctWrap.classList.add('d-none');
      amtWrap.classList.remove('d-none');
    } else {
      pctWrap.classList.remove('d-none');
      amtWrap.classList.add('d-none');
    }
  }

  /* Dynamic Meal Discount Rows Management */
  function addMealDiscountRow(selectedPlanId = '', discountType = 'percentage', discountValue = '') {
    mealRowCounter++;
    const rowId = mealRowCounter;
    const container = document.getElementById('meal-discounts-container');

    const row = document.createElement('div');
    row.className = 'meal-discount-row d-flex align-items-center gap-2 p-2 pms-bg-slate-50 border pms-border-slate-200-80 rounded-3';
    row.id = `meal-row-${rowId}`;

    let planOptions = '<option value="">Select Meal Plan...</option>';
    (availableMealPlans || []).forEach(mp => {
      const priceText = Number(mp.price) > 0 ? ` (₹${Number(mp.price).toFixed(2)})` : '';
      const isSelected = String(mp.id) === String(selectedPlanId) ? 'selected' : '';
      planOptions += `<option value="${mp.id}" ${isSelected}>${escapeHtml(mp.plan_name)}${priceText}</option>`;
    });

    const isAmount = discountType === 'amount';
    const valStr = (discountValue !== '' && discountValue !== null && discountValue !== undefined) ? discountValue : '';

    row.innerHTML = `
      <div class="pms-flex-1 pms-min-w-140px">
        <select class="admin-form-input meal-plan-select pms-h-9 pms-px-3 rounded-2 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 w-100 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500">
          ${planOptions}
        </select>
      </div>
      <div class="pms-w-36">
        <select class="admin-form-input meal-discount-type pms-h-9 pms-px-2-5 rounded-2 border pms-border-slate-200 bg-white pms-text-xs fw-bold pms-text-slate-700 w-100 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500" onchange="updateMealDiscountRowType(this)">
          <option value="percentage" ${!isAmount ? 'selected' : ''}>Percentage (%)</option>
          <option value="amount" ${isAmount ? 'selected' : ''}>Amount (₹)</option>
        </select>
      </div>
      <div class="pms-w-28 position-relative">
        <input type="number" class="admin-form-input meal-discount-val pms-h-9 pe-4 pms-pl-2-5 rounded-2 border pms-border-slate-200 bg-white pms-text-xs fw-bold font-monospace pms-text-slate-800 w-100 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500" placeholder="${!isAmount ? '10' : '100'}" value="${valStr}" min="0" ${!isAmount ? 'max="100"' : ''} step="any">
        <span class="meal-val-suffix position-absolute pms-right-2-5 pms-top-1-2 pms-neg-translate-y-1-2 fw-bold pms-text-slate-400 pms-text-xs">${!isAmount ? '%' : '₹'}</span>
      </div>
      <div>
        <button type="button" class="pms-w-8 pms-h-8 rounded-2 d-flex align-items-center justify-content-center pms-text-slate-400 pms-hover-text-rose-600 pms-hover-bg-rose-50 pms-transition-all pms-cursor-pointer" onclick="removeMealDiscountRow('${rowId}')" title="Remove or Clear Meal Discount">
          <i class="fa-solid fa-xmark pms-text-sm"></i>
        </button>
      </div>
    `;

    container.appendChild(row);

    // Initialize searchable Select2 on the newly created meal plan dropdown
    $(`#meal-row-${rowId} .meal-plan-select`).select2({
      dropdownParent: $('#crud-modal'),
      placeholder: 'Select Meal Plan...',
      width: '100%'
    });
  }

  function removeMealDiscountRow(rowId) {
    const container = document.getElementById('meal-discounts-container');
    const rows = container ? container.querySelectorAll('.meal-discount-row') : [];

    // Keep at least one row: if only 1 row remains, reset its inputs instead of removing it
    if (rows.length <= 1) {
      const row = document.getElementById(`meal-row-${rowId}`);
      if (row) {
        const selectEl = $(row).find('.meal-plan-select');
        selectEl.val('').trigger('change');
        const typeSelect = row.querySelector('.meal-discount-type');
        if (typeSelect) {
          typeSelect.value = 'percentage';
          updateMealDiscountRowType(typeSelect);
        }
        const valInput = row.querySelector('.meal-discount-val');
        if (valInput) valInput.value = '';
      }
      return;
    }

    const row = document.getElementById(`meal-row-${rowId}`);
    if (!row) return;
    const selectEl = $(row).find('.meal-plan-select');
    if (selectEl.data('select2')) {
      selectEl.select2('destroy');
    }
    row.remove();
  }

  function updateMealDiscountRowType(selectEl) {
    const row = selectEl.closest('.meal-discount-row');
    if (!row) return;
    const isPercent = selectEl.value === 'percentage';
    const valInput = row.querySelector('.meal-discount-val');
    const suffix = row.querySelector('.meal-val-suffix');
    if (suffix) suffix.textContent = isPercent ? '%' : '₹';
    if (valInput) {
      valInput.placeholder = isPercent ? '10' : '100';
      if (isPercent) {
        valInput.setAttribute('max', '100');
      } else {
        valInput.removeAttribute('max');
      }
    }
  }

  function resetMealDiscounts() {
    const container = document.getElementById('meal-discounts-container');
    if (!container) return;
    $(container).find('.meal-plan-select').each(function() {
      if ($(this).data('select2')) {
        $(this).select2('destroy');
      }
    });
    container.innerHTML = '';
  }

  function updateFoodDiscountSuffix() {
    const dType = document.getElementById('form-food-discount')?.value || 'percentage';
    const suffix = document.getElementById('food-val-suffix');
    const valInput = document.getElementById('form-food-value');
    if (suffix) suffix.textContent = dType === 'amount' ? '₹' : '%';
    if (valInput) {
      valInput.placeholder = dType === 'amount' ? 'e.g. 100.00' : 'e.g. 10.00';
      if (dType === 'amount') {
        valInput.removeAttribute('max');
      } else {
        valInput.setAttribute('max', '100');
      }
    }
  }

  function openAddModal() {
    document.getElementById('modal-title').textContent = 'Add Company';
    document.getElementById('item-id').value = '';
    document.getElementById('form-name').value = '';
    document.getElementById('form-gstin').value = '';
    document.getElementById('form-phone').value = '';
    document.getElementById('form-address').value = '';
    document.getElementById('form-status').value = 'Active';
    document.getElementById('radio-discount-percentage').checked = true;
    document.getElementById('form-discount-percentage').value = '';
    document.getElementById('form-discount-amount').value = '';
    handleDiscountTypeChange('percentage');
    document.getElementById('form-food-discount').value = 'percentage';
    document.getElementById('form-food-value').value = '';
    updateFoodDiscountSuffix();
    resetMealDiscounts();
    addMealDiscountRow();
    openModal('crud-modal');
  }

  function openEditModal(id) {
    const item = tableRecords.find(r => String(r.id) === String(id));
    if (!item) return;

    document.getElementById('modal-title').textContent = 'Edit Company';
    document.getElementById('item-id').value = item.id;
    document.getElementById('form-name').value = item.name || '';
    document.getElementById('form-gstin').value = item.gstin || '';
    document.getElementById('form-phone').value = item.phone || '';
    document.getElementById('form-address').value = item.address || '';
    document.getElementById('form-status').value = item.status || 'Active';

    const discType = item.discount_type === 'amount' ? 'amount' : 'percentage';
    const discVal = item.discount_value !== undefined && item.discount_value !== null ? parseFloat(item.discount_value) : '';
    if (discType === 'amount') {
      document.getElementById('radio-discount-amount').checked = true;
      document.getElementById('form-discount-amount').value = discVal;
      document.getElementById('form-discount-percentage').value = '';
    } else {
      document.getElementById('radio-discount-percentage').checked = true;
      document.getElementById('form-discount-percentage').value = discVal;
      document.getElementById('form-discount-amount').value = '';
    }
    handleDiscountTypeChange(discType);

    document.getElementById('form-food-discount').value = item.food_discount || 'percentage';
    document.getElementById('form-food-value').value = (item.food_value !== null && item.food_value !== undefined && parseFloat(item.food_value) > 0) ? parseFloat(item.food_value) : '';
    updateFoodDiscountSuffix();

    // Populate Meal Discounts
    resetMealDiscounts();
    if (Array.isArray(item.meal_discounts) && item.meal_discounts.length > 0) {
      item.meal_discounts.forEach(md => {
        addMealDiscountRow(md.meal_plan_id, md.discount_type, md.discount_value);
      });
    } else {
      addMealDiscountRow();
    }

    openModal('crud-modal');
  }

  async function handleFormSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('item-id').value;
    const name = document.getElementById('form-name').value.trim();
    const gstin = document.getElementById('form-gstin').value.trim();
    const phone = document.getElementById('form-phone').value.trim();
    const address = document.getElementById('form-address').value.trim();
    const status = document.getElementById('form-status').value;

    const discountType = document.querySelector('input[name="form_discount_type"]:checked')?.value || 'percentage';
    let discountValue = 0;
    if (discountType === 'amount') {
      const rawVal = document.getElementById('form-discount-amount').value.trim();
      discountValue = rawVal !== '' ? parseFloat(rawVal) : 0;
      if (isNaN(discountValue) || discountValue < 0) {
        PmsAlert.error('Validation Error', 'Please enter a valid discount amount (minimum 0).');
        return;
      }
    } else {
      const rawVal = document.getElementById('form-discount-percentage').value.trim();
      discountValue = rawVal !== '' ? parseFloat(rawVal) : 0;
      if (isNaN(discountValue) || discountValue < 0 || discountValue > 100) {
        PmsAlert.error('Validation Error', 'Please enter a valid discount percentage (0 to 100).');
        return;
      }
    }

    if (!name) {
      PmsAlert.error('Validation Error', 'Please enter a valid company name.');
      return;
    }

    // Collect Meal Discounts
    const mealDiscountRows = document.querySelectorAll('.meal-discount-row');
    const mealDiscounts = [];
    const seenPlanIds = new Set();

    for (const row of mealDiscountRows) {
      const planSelect = row.querySelector('.meal-plan-select');
      const typeSelect = row.querySelector('.meal-discount-type');
      const valInput = row.querySelector('.meal-discount-val');

      const planId = planSelect ? parseInt(planSelect.value, 10) : 0;
      const dType = typeSelect ? typeSelect.value : 'percentage';
      const rawVal = valInput ? valInput.value.trim() : '';

      // Skip row if untouched
      if (!planId && rawVal === '') {
        continue;
      }

      if (!planId && rawVal !== '') {
        PmsAlert.error('Validation Error', 'Please select a meal plan for the entered discount value.');
        return;
      }

      if (planId && rawVal === '') {
        PmsAlert.error('Validation Error', 'Please enter a discount value for the selected meal plan.');
        return;
      }

      if (seenPlanIds.has(planId)) {
        PmsAlert.error('Validation Error', 'Duplicate meal plan detected in meal discount rows. Please configure each meal plan once.');
        return;
      }
      seenPlanIds.add(planId);

      const dVal = parseFloat(rawVal);
      if (isNaN(dVal) || dVal < 0) {
        PmsAlert.error('Validation Error', 'Please enter a valid discount value for each selected meal plan.');
        return;
      }
      if (dType === 'percentage' && dVal > 100) {
        PmsAlert.error('Validation Error', 'Meal discount percentage cannot exceed 100%.');
        return;
      }

      mealDiscounts.push({
        meal_plan_id: planId,
        discount_type: dType,
        discount_value: dVal
      });
    }

    const foodDiscount = document.getElementById('form-food-discount')?.value || 'percentage';
    const rawFoodVal = document.getElementById('form-food-value')?.value.trim() || '';
    const foodValue = rawFoodVal !== '' ? parseFloat(rawFoodVal) : 0;
    if (foodDiscount === 'percentage' && foodValue > 100) {
      PmsAlert.error('Validation Error', 'Restaurant food discount percentage cannot exceed 100%.');
      return;
    }

    const payload = { 
      name, 
      gstin, 
      phone, 
      address, 
      status, 
      discount_type: discountType, 
      discount_value: discountValue,
      food_discount: foodDiscount,
      food_value: foodValue,
      meal_discounts: mealDiscounts
    };
    const url = id ? `${baseUrl}/${id}` : baseUrl;
    const method = id ? 'PUT' : 'POST';

    try {
      const res = await fetch(url, {
        method: method,
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify(payload)
      });
      const data = await res.json();

      if (res.ok && data.success) {
        closeModal('crud-modal');
        PmsAlert.toast(data.message || 'Saved successfully!');
        await loadTableData();
      } else {
        PmsAlert.error('Error', data.message || 'Failed to save company record.');
      }
    } catch (err) {
      PmsAlert.error('Server Error', 'Failed to communicate with the server.');
    }
  }

  async function deleteItem(id) {
    const result = await PmsAlert.confirmDelete('Delete Company?', 'This company record will be removed permanently.');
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
          PmsAlert.toast('Company deleted successfully!');
          await loadTableData();
        } else {
          PmsAlert.error('Delete Failed', data.message || 'Could not delete company.');
        }
      } catch (err) {
        PmsAlert.error('Server Error', 'An error occurred during deletion.');
      }
    }
  }

  async function loadTableData() {
    updateUrlParams();
    try {
      const params = new URLSearchParams();
      if (searchQuery) params.set('search', searchQuery);
      if (statusFilter && statusFilter !== 'all') params.set('status', statusFilter);

      const res = await fetch(`${baseUrl}?${params.toString()}`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await res.json();
      if (data.success) {
        tableRecords = data.data;
        if (Array.isArray(data.meal_plans)) {
          availableMealPlans = data.meal_plans;
        }
        renderTable();
      }
    } catch (err) {
      console.error(err);
    }
  }

  let searchDebounceTimer = null;
  function handleSearch(val) {
    searchQuery = (val || '').toLowerCase().trim();
    currentPage = 1;
    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(() => {
      loadTableData();
    }, 250);
  }

  function handleStatusFilter(val) {
    statusFilter = val;
    currentPage = 1;
    loadTableData();
  }

  function handlePageSizeChange(val) {
    pageSize = val === 'all' ? 'all' : parseInt(val, 10);
    currentPage = 1;
    updateUrlParams();
    renderTable();
  }

  function goToPage(page) {
    currentPage = page;
    updateUrlParams();
    renderTable();
  }

  let selectedIds = new Set();

  function updateBulkActionUI() {
    const countEl = document.getElementById('bulk-selected-count');
    const btn = document.getElementById('btn-bulk-delete');
    const selectAll = document.getElementById('select-all-check');

    if (countEl) countEl.textContent = selectedIds.size;
    if (btn) {
      if (selectedIds.size > 0) {
        btn.classList.remove('d-none');
        btn.classList.add('d-inline-flex');
      } else {
        btn.classList.add('d-none');
        btn.classList.remove('d-inline-flex');
      }
    }

    const currentVisible = getFilteredRecords();
    const allVisibleSelected = currentVisible.length > 0 && currentVisible.every(r => selectedIds.has(String(r.id)));
    if (selectAll) {
      selectAll.checked = allVisibleSelected;
      selectAll.indeterminate = selectedIds.size > 0 && !allVisibleSelected;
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
    const visible = getFilteredRecords();
    if (masterCheckbox.checked) {
      visible.forEach(r => selectedIds.add(String(r.id)));
    } else {
      visible.forEach(r => selectedIds.delete(String(r.id)));
    }
    renderTable();
  }

  async function handleBulkDelete() {
    if (selectedIds.size === 0) return;
    const count = selectedIds.size;
    const result = await PmsAlert.confirmDelete(`Delete ${count} Selected Companies?`, 'All selected company records will be permanently removed.');
    if (result && (result.isConfirmed || result === true)) {
      try {
        const res = await fetch(`${baseUrl}/bulk-delete`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
          },
          body: JSON.stringify({ ids: Array.from(selectedIds) })
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success !== false) {
          PmsAlert.toast(data.message || `${count} record(s) deleted successfully!`);
          selectedIds.clear();
          await loadTableData();
        } else {
          PmsAlert.error('Bulk Delete Failed', data.message || 'Could not delete selected records.');
          await loadTableData();
        }
      } catch (err) {
        console.error(err);
        PmsAlert.error('Server Error', 'Failed to communicate with the server.');
      }
    }
  }

  function getFilteredRecords() {
    return tableRecords.filter(item => {
      const matchSearch = !searchQuery ||
        (item.name && item.name.toLowerCase().includes(searchQuery)) ||
        (item.gstin && item.gstin.toLowerCase().includes(searchQuery)) ||
        (item.phone && item.phone.toLowerCase().includes(searchQuery)) ||
        (item.address && item.address.toLowerCase().includes(searchQuery)) ||
        (item.discount_value !== undefined && String(item.discount_value).includes(searchQuery)) ||
        (item.status && item.status.toLowerCase().includes(searchQuery));

      const matchStatus = statusFilter === 'all' || item.status === statusFilter;
      return matchSearch && matchStatus;
    });
  }

  function renderTable() {
    const filtered = getFilteredRecords();
    const totalCount = filtered.length;
    const totalPages = pageSize === 'all' ? 1 : Math.max(1, Math.ceil(totalCount / pageSize));

    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1;

    const startIdx = pageSize === 'all' ? 0 : (currentPage - 1) * pageSize;
    const endIdx = pageSize === 'all' ? totalCount : Math.min(startIdx + pageSize, totalCount);
    const pageItems = filtered.slice(startIdx, endIdx);

    document.getElementById('view-count').textContent = `${tableRecords.length} Compan${tableRecords.length === 1 ? 'y' : 'ies'}`;

    const tbody = document.getElementById('table-body');
    if (!pageItems.length) {
      tbody.innerHTML = `<tr><td colspan="10" class="px-4 py-5 text-center pms-text-slate-400"><i class="fa-solid fa-inbox pms-text-3xl mb-2 pms-text-slate-300 d-block"></i>No matching companies found.</td></tr>`;
      updateBulkActionUI();
    } else {
      let html = '';
      pageItems.forEach((item, idx) => {
        const rowNumber = startIdx + idx + 1;
        const dVal = parseFloat(item.discount_value) || 0;
        let discountHtml = '<span class="pms-text-slate-400 pms-text-11px">0% (None)</span>';
        if (dVal > 0) {
          if (item.discount_type === 'amount') {
            discountHtml = `<span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60 font-monospace pms-text-11px fw-bold"><i class="fa-solid fa-indian-rupee-sign pms-text-9px"></i> ${dVal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>`;
          } else {
            discountHtml = `<span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-bg-purple-50 pms-text-purple-700 border pms-border-purple-200-60 font-monospace pms-text-11px fw-bold"><i class="fa-solid fa-percent pms-text-9px"></i> ${dVal}%</span>`;
          }
        }

        // Meal Discounts HTML
        let mealDiscountsHtml = '<span class="pms-text-slate-400 pms-text-11px">-</span>';
        if (Array.isArray(item.meal_discounts) && item.meal_discounts.length > 0) {
          mealDiscountsHtml = '<div class="d-flex flex-column gap-1">' +
            item.meal_discounts.map(md => {
              const mPlan = (availableMealPlans || []).find(p => Number(p.id) === Number(md.meal_plan_id));
              const pName = mPlan ? escapeHtml(mPlan.plan_name) : `Plan #${md.meal_plan_id}`;
              const mVal = parseFloat(md.discount_value) || 0;
              const badge = md.discount_type === 'amount' 
                ? `<span class="d-inline-flex align-items-center pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60 font-monospace pms-text-10px fw-bold">₹ ${mVal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>`
                : `<span class="d-inline-flex align-items-center pms-px-1-5 pms-py-0-5 rounded-1 pms-bg-purple-50 pms-text-purple-700 border pms-border-purple-200-60 font-monospace pms-text-10px fw-bold">${mVal}%</span>`;
              return `<div class="d-inline-flex align-items-center pms-gap-1-5 pms-text-11px"><span class="fw-bold pms-text-slate-600">${pName}:</span> ${badge}</div>`;
            }).join('') +
          '</div>';
        }

        // Food Discount HTML
        const fVal = parseFloat(item.food_value) || 0;
        let foodDiscountHtml = '<span class="pms-text-slate-400 pms-text-11px">0% (None)</span>';
        if (fVal > 0) {
          if (item.food_discount === 'amount') {
            foodDiscountHtml = `<span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-60 font-monospace pms-text-11px fw-bold"><i class="fa-solid fa-utensils pms-text-9px"></i> ₹ ${fVal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>`;
          } else {
            foodDiscountHtml = `<span class="d-inline-flex align-items-center gap-1 px-2 pms-py-0-5 rounded-1 pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-60 font-monospace pms-text-11px fw-bold"><i class="fa-solid fa-utensils pms-text-9px"></i> ${fVal}%</span>`;
          }
        }

        const statusBadge = item.status === 'Active'
          ? '<span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60"><span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-emerald-500"></span> Active</span>'
          : '<span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200-60"><span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-amber-500"></span> Inactive</span>';

        html += `
          <tr class="pms-hover-bg-slate-50-70 pms-transition-colors" data-id="${item.id}">
            <td class="px-3 pms-py-3 text-center">
              <input type="checkbox" class="row-select-check pms-cursor-pointer pms-w-4 pms-h-4 rounded-1 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-border-slate-300" value="${item.id}" ${selectedIds.has(String(item.id)) ? 'checked' : ''} onchange="handleRowSelect(this, '${item.id}')">
            </td>
            <td class="pms-px-3 pms-py-3 font-monospace fw-bold pms-text-slate-400 pms-text-11px">${rowNumber}</td>
            <td class="px-3 pms-py-3 fw-bold pms-text-slate-800">
              <div class="d-flex align-items-center pms-gap-2-5">
                <span class="pms-w-7 pms-h-7 rounded-2 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center flex-shrink-0">
                  <i class="fa-solid fa-building pms-text-xs"></i>
                </span>
                <span class="fw-bold pms-text-slate-800">${escapeHtml(item.name)}</span>
              </div>
            </td>
            <td class="px-3 pms-py-3">
              ${item.gstin ? `<span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-bg-sky-50 pms-text-sky-700 border pms-border-sky-200-60 font-monospace pms-text-11px fw-bold">${escapeHtml(item.gstin)}</span>` : '<span class="pms-text-slate-400 pms-text-11px">-</span>'}
            </td>
            <td class="px-3 pms-py-3 fw-semibold pms-text-slate-600 pms-text-xs">
              ${item.phone ? `<span class="d-inline-flex align-items-center pms-gap-1-5"><i class="fa-solid fa-phone pms-text-10px pms-text-slate-400"></i> ${escapeHtml(item.phone)}</span>` : '<span class="pms-text-slate-400">-</span>'}
            </td>
            <td class="px-3 pms-py-3 pms-text-slate-500 pms-max-w-200px text-truncate" title="${escapeHtml(item.address || '')}">
              ${escapeHtml(item.address || '-')}
            </td>
            <td class="px-3 pms-py-3">
              ${discountHtml}
            </td>
            <td class="px-3 pms-py-3">
              ${mealDiscountsHtml}
            </td>
            <td class="px-3 pms-py-3">
              ${foodDiscountHtml}
            </td>
            <td class="px-3 pms-py-3">
              ${statusBadge}
            </td>
            <td class="px-3 pms-py-3 text-end">
              <div class="d-inline-flex align-items-center gap-1 justify-content-end">
                <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-text-slate-500 pms-hover-text-indigo-600 pms-hover-bg-indigo-50 border pms-border-slate-200 pms-transition-all d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="openEditModal(${item.id})" title="Edit Record">
                  <i class="fa-solid fa-pen pms-text-xs"></i>
                </button>
                <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-text-slate-500 pms-hover-text-rose-600 pms-hover-bg-rose-50 border pms-border-slate-200 pms-transition-all d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="deleteItem(${item.id})" title="Delete Record">
                  <i class="fa-solid fa-trash pms-text-xs"></i>
                </button>
              </div>
            </td>
          </tr>
        `;
      });
      tbody.innerHTML = html;
      updateBulkActionUI();
    }

    const infoEl = document.getElementById('pagination-info');
    if (totalCount === 0) {
      infoEl.textContent = 'Showing 0 to 0 of 0 records';
    } else {
      infoEl.innerHTML = `Showing <strong class="pms-text-slate-800">${startIdx + 1}</strong> to <strong class="pms-text-slate-800">${endIdx}</strong> of <strong class="pms-text-slate-800">${totalCount}</strong> records${totalCount !== tableRecords.length ? ' (filtered from ' + tableRecords.length + ' total)' : ''}`;
    }

    renderPaginationNav(totalPages);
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

  function exportDataCSV() {
    const filtered = getFilteredRecords();
    if (!filtered.length) {
      PmsAlert.toast('No records to export', 'info');
      return;
    }
    let csv = '"ID","Company Name","GSTIN","Phone","Address","Discount Type","Discount Value","Meal Discounts","Food Discount","Status"\n';
    filtered.forEach(r => {
      const cleanAddr = (r.address || '').replace(/"/g, '""');
      const dType = r.discount_type === 'amount' ? 'Solid Amount' : 'Percentage';
      const dVal = r.discount_value !== undefined && r.discount_value !== null ? r.discount_value : 0;
      let mealDiscText = '';
      if (Array.isArray(r.meal_discounts) && r.meal_discounts.length > 0) {
        mealDiscText = r.meal_discounts.map(md => {
          const mPlan = (availableMealPlans || []).find(p => Number(p.id) === Number(md.meal_plan_id));
          const pName = mPlan ? mPlan.plan_name : `Plan #${md.meal_plan_id}`;
          return `${pName}: ${md.discount_type === 'amount' ? '₹' + md.discount_value : md.discount_value + '%'}`;
        }).join('; ');
      }
      const foodDiscText = (r.food_value && parseFloat(r.food_value) > 0)
        ? (r.food_discount === 'amount' ? `₹${r.food_value}` : `${r.food_value}%`)
        : '0%';
      csv += `"${r.id}","${r.name}","${r.gstin || ''}","${r.phone || ''}","${cleanAddr}","${dType}","${dVal}","${mealDiscText.replace(/"/g, '""')}","${foodDiscText}","${r.status}"\n`;
    });
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Companies_${Date.now()}.csv`;
    a.click();
    PmsAlert.toast('CSV exported successfully!');
  }

  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  window.addEventListener('DOMContentLoaded', () => {
    renderTable();
  });
</script>
@endpush
