@extends('admin.layouts.app')

@section('title', 'Bedding Configurations Master - Hotel Sagar Sonnet PMS')

@section('content')
<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-6">

  <!-- Page Header -->
  <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm pms-p-5 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
    <div class="d-flex align-items-center pms-gap-3">
      <span class="pms-w-2-5 pms-h-2-5 rounded-pill pms-bg-emerald-500 pms-ring-4 pms-ring-emerald-50"></span>
      <div>
        <h1 class="pms-text-base fw-bold pms-text-slate-900 pms-tracking-tight">Administrator • Master Data Management</h1>
        <p class="pms-text-xs pms-text-slate-500 fw-medium">Configure and manage live records for active hotel modules.</p>
      </div>
    </div>
    <div>
      <button type="button" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 pms-px-3-5 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" onclick="exportDataCSV()">
        <i class="fa-solid fa-file-csv pms-text-slate-500"></i> Export CSV
      </button>
    </div>
  </div>

  <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-280px_1fr gap-4 align-items-start">
    @include('admin.includes.sidebar')

    <section class="pms-min-w-0">
      <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
        
        <!-- Card Header -->
        <div class="pms-p-5 border-bottom pms-border-slate-200-80 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3">
          <div>
            <div class="d-flex align-items-center pms-gap-2-5">
              <h2 class="pms-text-sm fw-bold pms-text-slate-900 pms-tracking-tight">Bedding Configurations</h2>
              <span class="pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-80" id="view-count">{{ count($items) }} Records</span>
            </div>
            <p class="pms-text-xs pms-text-slate-500 fw-medium pms-mt-0-5">
              Manage bed types and guest capacity limits (Max Adults, Children, Total Pax).
            </p>
          </div>
          <button type="button" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer flex-shrink-0" onclick="openAddModal()">
            <i class="fa-solid fa-plus"></i> Add Entry
          </button>
        </div>

        <!-- Toolbar -->
        <div class="p-3 pms-bg-slate-50-70 border-bottom pms-border-slate-200-80 d-flex flex-wrap align-items-center justify-content-between pms-gap-3">
          <div class="d-flex align-items-center pms-gap-2-5 pms-flex-1 pms-min-w-260px">
            <div class="position-relative pms-flex-1 pms-max-w-sm">
              <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
              <input type="text" id="table-search" class="pms-h-9-5 pms-pl-8 pms-pr-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" placeholder="Search bedding config..." value="{{ request('search') }}" oninput="handleSearch(this.value)">
            </div>
            <select id="status-filter" class="pms-h-9-5 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 pms-cursor-pointer" onchange="handleStatusFilter(this.value)">
              <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
              <option value="Active" {{ request('status') === 'Active' ? 'selected' : '' }}>Active</option>
              <option value="Inactive" {{ request('status') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
          </div>

          <div class="d-flex align-items-center gap-2">
            <button type="button" class="d-none d-inline-flex align-items-center pms-gap-1-5 pms-h-9 pms-px-3-5 pms-text-xs fw-bold text-white pms-bg-rose-600 pms-hover-bg-rose-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" id="btn-bulk-delete" onclick="handleBulkDelete()">
              <i class="fa-solid fa-trash-can"></i> Delete Selected (<span id="bulk-selected-count">0</span>)
            </button>
            <button type="button" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 pms-px-3-5 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" onclick="exportDataCSV()">
              <i class="fa-solid fa-file-csv pms-text-slate-500"></i> Export CSV
            </button>
            <button type="button" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 pms-px-3-5 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" onclick="loadTableData()">
              <i class="fa-solid fa-rotate pms-text-slate-500"></i> Refresh
            </button>
          </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
          <table class="w-100 text-start pms-border-collapse pms-text-xs" id="crud-table">
            <thead>
              <tr class="pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 pms-text-11px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">
                <th class="pms-py-3 pms-px-3 text-center pms-w-10">
                  <input type="checkbox" id="select-all-check" onchange="toggleSelectAll(this)" class="pms-cursor-pointer pms-w-4 pms-h-4 pms-text-indigo-600 rounded-1 pms-border-slate-300 pms-focus-ring-indigo-500">
                </th>
                <th class="pms-py-3 pms-px-3 pms-w-16">#</th>
                <th class="pms-py-3 pms-px-3">Bedding Configuration Name</th>
                <th class="pms-py-3 pms-px-3 pms-w-28">Max Adults</th>
                <th class="pms-py-3 pms-px-3 pms-w-28">Max Children</th>
                <th class="pms-py-3 pms-px-3 pms-w-32">Total Max Pax</th>
                <th class="pms-py-3 pms-px-3 pms-w-28">Status</th>
                <th class="pms-py-3 pms-px-3 text-end pms-w-28">Actions</th>
              </tr>
            </thead>
            <tbody id="table-body" class="pms-divide-y pms-divide-slate-100">
              @forelse($items as $idx => $item)
              <tr class="pms-hover-bg-slate-50-60 pms-transition-colors" data-id="{{ $item->id }}">
                <td class="pms-py-3 pms-px-3 text-center">
                  <input type="checkbox" class="row-select-check pms-cursor-pointer pms-w-4 pms-h-4 pms-text-indigo-600 rounded-1 pms-border-slate-300 pms-focus-ring-indigo-500" value="{{ $item->id }}" onchange="handleRowSelect(this, '{{ $item->id }}')">
                </td>
                <td class="pms-py-3 pms-px-3 font-monospace fw-bold pms-text-slate-400 pms-text-xs">{{ $idx + 1 }}</td>
                <td class="pms-py-3 pms-px-3 fw-bold pms-text-slate-900 d-flex align-items-center gap-2">
                  <i class="fa-solid fa-bed pms-text-indigo-600 pms-text-xs"></i>
                  <span>{{ $item->name }}</span>
                </td>
                <td class="pms-py-3 pms-px-3 fw-bold pms-text-slate-800">
                  <i class="fa-solid fa-user pms-text-indigo-500 me-1 pms-text-11px"></i> {{ $item->max_adults ?? 2 }} Adults
                </td>
                <td class="pms-py-3 pms-px-3 fw-medium pms-text-slate-600">
                  <i class="fa-solid fa-child pms-text-amber-500 me-1 pms-text-11px"></i> {{ $item->max_children ?? 0 }} Child
                </td>
                <td class="pms-py-3 pms-px-3">
                  <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-purple-50 pms-text-purple-700 border pms-border-purple-200-80">
                    <i class="fa-solid fa-users pms-text-10px"></i> {{ $item->max_total ?? (($item->max_adults ?? 2) + ($item->max_children ?? 0)) }} Pax
                  </span>
                </td>
                <td class="pms-py-3 pms-px-3">
                  <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold {{ $item->status === 'Active' ? 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80' : 'pms-bg-slate-100 pms-text-slate-700 border pms-border-slate-200-80' }}">
                    <span class="pms-w-1-5 pms-h-1-5 rounded-pill {{ $item->status === 'Active' ? 'pms-bg-emerald-500' : 'pms-bg-slate-400' }}"></span>
                    {{ $item->status }}
                  </span>
                </td>
                <td class="pms-py-3 pms-px-3 text-end">
                  <div class="d-flex align-items-center justify-content-end gap-1">
                    <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-bg-indigo-50 pms-text-indigo-600 pms-hover-bg-indigo-100 pms-transition-colors d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="openEditModal({{ $item->id }})" title="Edit Record"><i class="fa-solid fa-pen pms-text-xs"></i></button>
                    <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-bg-rose-50 pms-text-rose-600 pms-hover-bg-rose-100 pms-transition-colors d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="deleteItem({{ $item->id }})" title="Delete Record"><i class="fa-solid fa-trash pms-text-xs"></i></button>
                  </div>
                </td>
              </tr>
              @empty
              <tr>
                <td colspan="8" class="pms-py-8 text-center pms-text-slate-400 fw-medium">
                  <i class="fa-solid fa-inbox pms-text-2xl mb-2 d-block pms-text-slate-300"></i>
                  No records found. Click "+ Add Entry" to create one.
                </td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <!-- Pagination & Rows Controls -->
        <div class="p-3 pms-bg-slate-50-70 border-top pms-border-slate-200-80 d-flex flex-wrap align-items-center justify-content-between pms-gap-3 pms-text-xs" id="table-pagination-bar">
          <div class="pms-text-slate-500 fw-medium" id="pagination-info">
            Showing 1 to {{ count($items) }} of {{ count($items) }} records
          </div>
          <div class="d-flex align-items-center pms-gap-3">
            <div class="d-flex align-items-center pms-gap-1-5 pms-text-slate-500 fw-medium">
              <span>Rows:</span>
              <select id="rows-per-page" class="pms-h-8 px-2 pms-text-xs fw-medium rounded-2 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 pms-cursor-pointer" onchange="handlePageSizeChange(this.value)">
                <option value="10" selected>10</option>
                <option value="20">20</option>
                <option value="100">100</option>
                <option value="all">All</option>
              </select>
            </div>
            <div class="d-flex align-items-center gap-1" id="pagination-nav">
              <!-- Injected via JavaScript -->
            </div>
          </div>
        </div>

      </div>
    </section>
  </div>

</main>

<!-- Modal -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="crud-modal">
  <div class="bg-white w-100 pms-max-w-lg rounded-4 shadow-lg border pms-border-slate-200 overflow-hidden d-flex flex-column">
    <div class="pms-bg-slate-50-80 px-4 py-3 border-bottom pms-border-slate-200-80 d-flex align-items-center justify-content-between">
      <h3 class="pms-text-sm fw-bold pms-text-slate-900 d-flex align-items-center gap-2">
        <i class="fa-solid fa-pen-to-square pms-text-indigo-600"></i> <span id="modal-title">Add Bedding Config</span>
      </h3>
      <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-600 d-flex align-items-center justify-content-center pms-text-base pms-cursor-pointer pms-transition-colors" onclick="closeModal('crud-modal')">&times;</button>
    </div>
    <form id="crud-form" onsubmit="handleFormSubmit(event)">
      <input type="hidden" id="item-id">
      <div class="p-4 pms-space-y-4">
        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Bedding Configuration Name <span class="pms-text-rose-500">*</span></label>
          <input type="text" id="form-name" class="pms-h-9-5 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" placeholder="e.g. King Size Master (72x78), Queen Size Double (60x78)" required>
        </div>

        <!-- PAX CAPACITY CARD -->
        <div class="pms-bg-slate-50-70 border pms-border-slate-200-80 rounded-3 p-3 pms-space-y-3">
          <div class="pms-text-11px fw-bold pms-text-indigo-700 text-uppercase pms-tracking-wider d-flex align-items-center pms-gap-1-5">
            <i class="fa-solid fa-user-group"></i>
            <span>Pax Occupancy Capacity</span>
          </div>
          
          <div class="bs-grid pms-grid-cols-3 pms-gap-3">
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Max Adults <span class="pms-text-rose-500">*</span></label>
              <input type="number" id="form-max-adults" class="pms-h-9-5 pms-px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" min="1" max="20" value="2" required oninput="calculateTotalPax()">
            </div>
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Max Children</label>
              <input type="number" id="form-max-children" class="pms-h-9-5 pms-px-3 pms-text-xs font-monospace fw-bold rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" min="0" max="10" value="0" oninput="calculateTotalPax()">
            </div>
            <div>
              <label class="d-block pms-text-xs fw-bold pms-text-indigo-700 text-uppercase pms-tracking-wider mb-1">Total Max Pax</label>
              <input type="number" id="form-max-total" class="pms-h-9-5 pms-px-3 pms-text-xs font-monospace fw-bold pms-text-indigo-700 rounded-3 border pms-border-indigo-200 pms-bg-indigo-50-50 pms-focus-outline-none w-100" value="2" readonly disabled>
            </div>
          </div>
        </div>

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Status <span class="pms-text-rose-500">*</span></label>
          <select id="form-status" class="pms-h-9-5 pms-px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100 pms-cursor-pointer" required>
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
          </select>
        </div>
      </div>
      <div class="px-4 pms-py-3 pms-bg-slate-50-80 border-top pms-border-slate-200-80 d-flex align-items-center justify-content-end gap-2">
        <button type="button" class="d-inline-flex align-items-center pms-h-9 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" onclick="closeModal('crud-modal')">Cancel</button>
        <button type="submit" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer" id="btn-save"><i class="fa-solid fa-floppy-disk"></i> Save Entry</button>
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

  const baseUrl = "{{ url('admin/utilities/room-management/bedding-config') }}";
  const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

  function calculateTotalPax() {
    const adults = parseInt(document.getElementById('form-max-adults').value, 10) || 0;
    const children = parseInt(document.getElementById('form-max-children').value, 10) || 0;
    document.getElementById('form-max-total').value = adults + children;
  }

  function updateUrlParams() {
    const params = new URLSearchParams();
    if (searchQuery) params.set('search', searchQuery);
    if (statusFilter && statusFilter !== 'all') params.set('status', statusFilter);
    if (currentPage > 1) params.set('page', currentPage);
    if (pageSize !== '10') params.set('per_page', pageSize);

    const newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
    window.history.replaceState(null, '', newUrl);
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

  function openAddModal() {
    document.getElementById('modal-title').textContent = 'Add Bedding Config';
    document.getElementById('item-id').value = '';
    document.getElementById('form-name').value = '';
    document.getElementById('form-max-adults').value = 2;
    document.getElementById('form-max-children').value = 0;
    document.getElementById('form-max-total').value = 2;
    document.getElementById('form-status').value = 'Active';
    openModal('crud-modal');
  }

  function openEditModal(id) {
    const item = tableRecords.find(r => String(r.id) === String(id));
    if (!item) {
      console.warn('Record not found for id:', id);
      return;
    }

    document.getElementById('modal-title').textContent = 'Edit Bedding Config';
    document.getElementById('item-id').value = item.id;
    document.getElementById('form-name').value = item.name;
    document.getElementById('form-max-adults').value = item.max_adults ?? 2;
    document.getElementById('form-max-children').value = item.max_children ?? 0;
    document.getElementById('form-max-total').value = item.max_total ?? ((item.max_adults ?? 2) + (item.max_children ?? 0));
    document.getElementById('form-status').value = item.status;
    openModal('crud-modal');
  }

  async function handleFormSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('item-id').value;
    const name = document.getElementById('form-name').value.trim();
    const max_adults = parseInt(document.getElementById('form-max-adults').value, 10) || 0;
    const max_children = parseInt(document.getElementById('form-max-children').value, 10) || 0;
    const max_total = max_adults + max_children;
    const status = document.getElementById('form-status').value;

    if (!name) {
      PmsAlert.error('Validation Error', 'Please provide bedding configuration name.');
      return;
    }

    const payload = { name, max_adults, max_children, max_total, status };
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
        PmsAlert.error('Error', data.message || 'Failed to save record.');
      }
    } catch (err) {
      PmsAlert.error('Server Error', 'Failed to communicate with the server.');
    }
  }

  async function deleteItem(id) {
    const result = await PmsAlert.confirmDelete('Delete Bedding Config?', 'This bedding configuration will be removed.');
    if (result && (result.isConfirmed || result === true)) {
      try {
        const res = await fetch(`${baseUrl}/${id}`, {
          method: 'DELETE',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
          }
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.success !== false) {
          PmsAlert.toast(data.message || 'Record deleted successfully!');
          await loadTableData();
        } else {
          PmsAlert.error('Delete Failed', data.message || 'Could not delete record.');
          await loadTableData();
        }
      } catch (err) {
        console.error(err);
        PmsAlert.error('Server Error', 'An error occurred during deletion.');
      }
    }
  }

  let selectedIds = new Set();

  function updateBulkActionUI() {
    const countEl = document.getElementById('bulk-selected-count');
    const btn = document.getElementById('btn-bulk-delete');
    const selectAll = document.getElementById('select-all-check');

    if (countEl) countEl.textContent = selectedIds.size;
    if (btn) {
      btn.classList.toggle('d-none', selectedIds.size === 0);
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
    const result = await PmsAlert.confirmDelete(`Delete ${count} Selected Records?`, 'All selected configurations will be removed.');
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
        (item.status && item.status.toLowerCase().includes(searchQuery));

      const matchStatus = (statusFilter === 'all') || (item.status === statusFilter);

      return matchSearch && matchStatus;
    });
  }

  function renderTable() {
    const filtered = getFilteredRecords();
    const tbody = document.getElementById('table-body');
    const viewCount = document.getElementById('view-count');

    if (viewCount) {
      viewCount.textContent = `${filtered.length} Records`;
    }

    const totalRecords = filtered.length;
    let paginatedRecords = filtered;
    let totalPages = 1;

    if (pageSize !== 'all') {
      const limit = parseInt(pageSize, 10);
      totalPages = Math.ceil(totalRecords / limit) || 1;
      if (currentPage > totalPages) currentPage = totalPages;
      const startIdx = (currentPage - 1) * limit;
      paginatedRecords = filtered.slice(startIdx, startIdx + limit);
    }

    if (paginatedRecords.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="8" class="pms-py-8 text-center pms-text-slate-400 fw-medium">
            <i class="fa-solid fa-inbox pms-text-2xl mb-2 d-block pms-text-slate-300"></i>
            No matching bedding configurations found.
          </td>
        </tr>
      `;
      renderPagination(totalRecords, totalPages, 0, 0);
      updateBulkActionUI();
      return;
    }

    const startIndex = pageSize === 'all' ? 0 : (currentPage - 1) * parseInt(pageSize, 10);

    tbody.innerHTML = paginatedRecords.map((item, idx) => {
      const adults = item.max_adults ?? 2;
      const children = item.max_children ?? 0;
      const total = item.max_total ?? (adults + children);

      return `
        <tr class="pms-hover-bg-slate-50-60 pms-transition-colors" data-id="${item.id}">
          <td class="pms-py-3 pms-px-3 text-center">
            <input type="checkbox" class="row-select-check pms-cursor-pointer pms-w-4 pms-h-4 pms-text-indigo-600 rounded-1 pms-border-slate-300 pms-focus-ring-indigo-500" value="${item.id}" ${selectedIds.has(String(item.id)) ? 'checked' : ''} onchange="handleRowSelect(this, '${item.id}')">
          </td>
          <td class="pms-py-3 pms-px-3 font-monospace fw-bold pms-text-slate-400 pms-text-xs">
            ${startIndex + idx + 1}
          </td>
          <td class="pms-py-3 pms-px-3 fw-bold pms-text-slate-900 d-flex align-items-center gap-2">
            <i class="fa-solid fa-bed pms-text-indigo-600 pms-text-xs"></i>
            <span>${escapeHtml(item.name)}</span>
          </td>
          <td class="pms-py-3 pms-px-3 fw-bold pms-text-slate-800">
            <i class="fa-solid fa-user pms-text-indigo-500 me-1 pms-text-11px"></i> ${adults} Adults
          </td>
          <td class="pms-py-3 pms-px-3 fw-medium pms-text-slate-600">
            <i class="fa-solid fa-child pms-text-amber-500 me-1 pms-text-11px"></i> ${children} Child
          </td>
          <td class="pms-py-3 pms-px-3">
            <span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-purple-50 pms-text-purple-700 border pms-border-purple-200-80">
              <i class="fa-solid fa-users pms-text-10px"></i> ${total} Pax
            </span>
          </td>
          <td class="pms-py-3 pms-px-3">
            <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold ${item.status === 'Active' ? 'pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80' : 'pms-bg-slate-100 pms-text-slate-700 border pms-border-slate-200-80'}">
              <span class="pms-w-1-5 pms-h-1-5 rounded-pill ${item.status === 'Active' ? 'pms-bg-emerald-500' : 'pms-bg-slate-400'}"></span>
              ${escapeHtml(item.status)}
            </span>
          </td>
          <td class="pms-py-3 pms-px-3 text-end">
            <div class="d-flex align-items-center justify-content-end gap-1">
              <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-bg-indigo-50 pms-text-indigo-600 pms-hover-bg-indigo-100 pms-transition-colors d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="openEditModal(${item.id})" title="Edit Record"><i class="fa-solid fa-pen pms-text-xs"></i></button>
              <button type="button" class="pms-w-7 pms-h-7 rounded-2 pms-bg-rose-50 pms-text-rose-600 pms-hover-bg-rose-100 pms-transition-colors d-flex align-items-center justify-content-center pms-cursor-pointer" onclick="deleteItem(${item.id})" title="Delete Record"><i class="fa-solid fa-trash pms-text-xs"></i></button>
            </div>
          </td>
        </tr>
      `;
    }).join('');

    updateBulkActionUI();
    const fromItem = totalRecords === 0 ? 0 : startIndex + 1;
    const toItem = pageSize === 'all' ? totalRecords : Math.min(startIndex + parseInt(pageSize, 10), totalRecords);
    renderPagination(totalRecords, totalPages, fromItem, toItem);
  }

  function renderPagination(total, pages, from, to) {
    const info = document.getElementById('pagination-info');
    if (info) {
      info.textContent = total === 0 ? 'Showing 0 records' : `Showing ${from} to ${to} of ${total} records`;
    }

    const nav = document.getElementById('pagination-nav');
    if (!nav) return;

    if (pages <= 1) {
      nav.innerHTML = '';
      return;
    }

    let buttons = `
      <button type="button" class="pms-w-7 pms-h-7 rounded-2 d-flex align-items-center justify-content-center pms-text-xs fw-bold ${currentPage === 1 ? 'pms-text-slate-300 pms-cursor-not-allowed' : 'pms-text-slate-600 pms-hover-bg-slate-100 pms-cursor-pointer'}" ${currentPage === 1 ? 'disabled' : ''} onclick="goToPage(${currentPage - 1})">
        <i class="fa-solid fa-chevron-left"></i>
      </button>
    `;

    for (let p = 1; p <= pages; p++) {
      if (p === 1 || p === pages || (p >= currentPage - 1 && p <= currentPage + 1)) {
        buttons += `
          <button type="button" class="pms-w-7 pms-h-7 rounded-2 d-flex align-items-center justify-content-center pms-text-xs fw-bold pms-transition-all pms-cursor-pointer ${p === currentPage ? 'pms-bg-indigo-600 text-white shadow-sm' : 'pms-text-slate-600 pms-hover-bg-slate-100'}" onclick="goToPage(${p})">
            ${p}
          </button>
        `;
      } else if (p === currentPage - 2 || p === currentPage + 2) {
        buttons += `<span class="pms-w-7 pms-h-7 d-flex align-items-center justify-content-center pms-text-xs pms-text-slate-400">...</span>`;
      }
    }

    buttons += `
      <button type="button" class="pms-w-7 pms-h-7 rounded-2 d-flex align-items-center justify-content-center pms-text-xs fw-bold ${currentPage === pages ? 'pms-text-slate-300 pms-cursor-not-allowed' : 'pms-text-slate-600 pms-hover-bg-slate-100 pms-cursor-pointer'}" ${currentPage === pages ? 'disabled' : ''} onclick="goToPage(${currentPage + 1})">
        <i class="fa-solid fa-chevron-right"></i>
      </button>
    `;

    nav.innerHTML = buttons;
  }

  function exportDataCSV() {
    const records = getFilteredRecords();
    if (!records.length) {
      PmsAlert.warning('Export CSV', 'No records to export.');
      return;
    }

    const headers = ['#', 'Bedding Configuration Name', 'Max Adults', 'Max Children', 'Total Max Pax', 'Status'];
    const rows = records.map((r, i) => [
      i + 1,
      `"${(r.name || '').replace(/"/g, '""')}"`,
      r.max_adults ?? 2,
      r.max_children ?? 0,
      r.max_total ?? ((r.max_adults ?? 2) + (r.max_children ?? 0)),
      `"${(r.status || '').replace(/"/g, '""')}"`
    ]);

    const csvContent = 'data:text/csv;charset=utf-8,' + [headers.join(','), ...rows.map(e => e.join(','))].join('\n');
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement('a');
    link.setAttribute('href', encodedUri);
    link.setAttribute('download', `bedding_configs_${new Date().toISOString().slice(0,10)}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    PmsAlert.toast('CSV exported successfully!');
  }

  function escapeHtml(str) {
    if (!str) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  document.addEventListener('DOMContentLoaded', () => {
    renderTable();
  });
</script>
@endpush
