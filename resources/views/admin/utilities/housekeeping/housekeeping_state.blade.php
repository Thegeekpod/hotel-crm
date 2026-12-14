@extends('admin.layouts.app')

@section('title', 'Housekeeping State Master - Hotel Sagar Sonnet PMS')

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
      <button type="button" onclick="exportDataCSV()" class="pms-h-9-5 px-3 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold shadow-sm pms-hover-border-slate-300 pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer">
        <i class="fa-solid fa-file-csv pms-text-slate-500"></i> Export CSV
      </button>
    </div>
  </div>

  <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-280px_1fr gap-4 align-items-start">
    <!-- Sidebar -->
    @include('admin.includes.sidebar')

    <!-- Content Pane -->
    <section class="pms-min-w-0 pms-space-y-6">
      <div id="crud-view-container" class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">
        
        <!-- Header Card -->
        <div class="pms-p-5 border-bottom pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 pms-bg-slate-50-50">
          <div>
            <div class="d-flex align-items-center pms-gap-2-5">
              <h2 class="pms-text-base fw-bold pms-text-slate-800 pms-tracking-tight">Housekeeping State Master</h2>
              <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60" id="view-count">{{ count($items) }} Records</span>
            </div>
            <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5">Define housekeeping inspection states, clean/dirty triggers, and staff badge indicators.</p>
          </div>
          <button type="button" class="pms-h-9-5 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-shadow-indigo-200 pms-transition-all d-flex align-items-center gap-2 align-self-start align-self-sm-auto pms-cursor-pointer" onclick="openAddModal()">
            <i class="fa-solid fa-plus pms-text-xs"></i> Add Entry
          </button>
        </div>

        <!-- Toolbar -->
        <div class="p-3 border-bottom pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3 bg-white">
          <div class="d-flex flex-wrap align-items-center pms-gap-2-5 pms-flex-1 pms-max-w-xl">
            <div class="position-relative pms-flex-1 pms-min-w-200px">
              <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
              <input type="text" id="table-search" class="w-100 pms-h-9-5 pms-pl-9 pms-pr-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="Search active records..." value="{{ request('search') }}" oninput="handleSearch(this.value)">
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
            <div class="d-flex align-items-center pms-gap-1-5">
              <span class="pms-text-11px fw-bold pms-text-slate-400 text-uppercase">Rows:</span>
              <select id="page-size-select" class="pms-h-9-5 pms-px-2-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-bold pms-text-slate-700 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" onchange="handlePageSizeChange(this.value)">
                <option value="10" {{ request('per_page', '10') == '10' ? 'selected' : '' }}>10</option>
                <option value="20" {{ request('per_page') == '20' ? 'selected' : '' }}>20</option>
                <option value="100" {{ request('per_page') == '100' ? 'selected' : '' }}>100</option>
                <option value="all" {{ request('per_page') == 'all' ? 'selected' : '' }}>All</option>
              </select>
            </div>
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
                <th class="px-3 pms-py-3-5">State Name</th>
                <th class="px-3 pms-py-3-5">Task Stage Type</th>
                <th class="px-3 pms-py-3-5">Badge Color</th>
                <th class="px-3 pms-py-3-5">System Status</th>
                <th class="px-3 pms-py-3-5 text-end pms-w-28">Actions</th>
              </tr>
            </thead>
            <tbody id="table-body" class="pms-divide-y pms-divide-slate-100 pms-text-xs fw-medium pms-text-slate-700">
              <!-- Dynamically loaded via JavaScript -->
            </tbody>
          </table>
        </div>

        <!-- Pagination Bar -->
        <div class="p-3 border-top pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 pms-bg-slate-50-50">
          <div class="pms-text-xs pms-text-slate-500 fw-medium" id="pagination-info">
            Showing 1 to 10 of {{ count($items) }} records
          </div>
          <div class="d-flex align-items-center gap-1" id="pagination-nav">
            <!-- Rendered dynamically -->
          </div>
        </div>

      </div>
    </section>
  </div>
</main>

<!-- Add / Edit Master Modal -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="crud-modal">
  <div class="w-100 pms-max-w-lg bg-white rounded-4 shadow-lg border pms-border-slate-100 overflow-hidden d-flex flex-column">
    <div class="px-4 py-3 border-bottom pms-border-slate-100 d-flex justify-content-between align-items-center pms-bg-slate-50-50">
      <h3 class="pms-text-base fw-bold pms-text-slate-800 d-flex align-items-center pms-gap-2-5">
        <span class="pms-w-8 pms-h-8 rounded-3 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-sm">
          <i class="fa-solid fa-spray-can-sparkles"></i>
        </span>
        <span id="modal-title">Add Housekeeping State</span>
      </h3>
      <button type="button" class="pms-w-8 pms-h-8 rounded-2 pms-text-slate-400 pms-hover-text-slate-600 pms-hover-bg-slate-100 pms-transition-colors d-flex align-items-center justify-content-center pms-cursor-pointer pms-text-base" onclick="closeModal('crud-modal')">&times;</button>
    </div>
    <form id="crud-form" onsubmit="handleFormSubmit(event)">
      <input type="hidden" id="item-id">
      <div class="p-4 pms-space-y-4">
        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">State Name <span class="pms-text-rose-500">*</span></label>
          <input type="text" id="form-name" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="e.g. Cleaned & Inspected" required>
        </div>

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">Task Stage Type <span class="pms-text-rose-500">*</span></label>
          <select id="form-type" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" required>
            <option value="assign_task">Assign Task (Pending Cleaning / Due)</option>
            <option value="completed_task">Completed Task (Finished & Ready)</option>
          </select>
          <p class="pms-text-11px pms-text-slate-400 mt-1">
            Determines whether rooms with this status belong to <strong>Tasks Queue</strong> or <strong>Completed Tasks</strong> in Front Desk.
          </p>
        </div>

        <div class="bs-grid pms-grid-cols-1 pms-sm-grid-cols-2 gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">Badge Theme</label>
            <select id="form-badge" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer">
              <option value="green">Green (Clean / Ready)</option>
              <option value="red">Red (Dirty / Due)</option>
              <option value="yellow">Yellow (Inspecting / Touch-up)</option>
              <option value="purple">Purple (Special / VIP)</option>
              <option value="blue">Blue (In-Progress / Standard)</option>
            </select>
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">Status <span class="pms-text-rose-500">*</span></label>
            <select id="form-status" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" required>
              <option value="Active">Active</option>
              <option value="Inactive">Inactive</option>
            </select>
          </div>
        </div>
      </div>

      <div class="px-4 pms-py-3-5 pms-bg-slate-50-50 border-top pms-border-slate-100 d-flex justify-content-end align-items-center pms-gap-2-5">
        <button type="button" class="pms-h-9-5 px-3 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer" onclick="closeModal('crud-modal')">Cancel</button>
        <button type="submit" class="pms-h-9-5 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-shadow-indigo-200 pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer">
          <i class="fa-solid fa-check pms-text-xs"></i> Save State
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
  let selectedIds = new Set();

  const baseUrl = "{{ route('admin.utilities.housekeeping.state.index') }}";
  const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

  function updateBulkActionUI() {
    const btn = document.getElementById('btn-bulk-delete');
    const countSpan = document.getElementById('bulk-selected-count');
    const selectAllCheck = document.getElementById('select-all-check');

    if (btn && countSpan) {
      countSpan.textContent = selectedIds.size;
      if (selectedIds.size > 0) {
        btn.classList.remove('d-none');
        btn.classList.add('d-inline-flex');
      } else {
        btn.classList.add('d-none');
        btn.classList.remove('d-inline-flex');
      }
    }

    if (selectAllCheck) {
      const filtered = getFilteredRecords();
      if (filtered.length === 0) {
        selectAllCheck.checked = false;
        selectAllCheck.indeterminate = false;
      } else {
        const allSelected = filtered.every(r => selectedIds.has(r.id));
        const someSelected = filtered.some(r => selectedIds.has(r.id));
        selectAllCheck.checked = allSelected;
        selectAllCheck.indeterminate = someSelected && !allSelected;
      }
    }
  }

  function handleRowSelect(checkbox, id) {
    if (checkbox.checked) {
      selectedIds.add(id);
    } else {
      selectedIds.delete(id);
    }
    updateBulkActionUI();
  }

  function toggleSelectAll(masterCheckbox) {
    const filtered = getFilteredRecords();
    if (masterCheckbox.checked) {
      filtered.forEach(r => selectedIds.add(r.id));
    } else {
      filtered.forEach(r => selectedIds.delete(r.id));
    }
    renderTable();
  }

  async function handleBulkDelete() {
    if (selectedIds.size === 0) return;
    const count = selectedIds.size;
    const result = await PmsAlert.confirmDelete(`Delete ${count} Housekeeping State${count > 1 ? 's' : ''}?`, 'Selected housekeeping states will be permanently deleted.');
    if (result.isConfirmed) {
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
        const data = await res.json();
        if (res.ok && data.success) {
          PmsAlert.toast(data.message || 'Records deleted successfully!');
          selectedIds.clear();
          await loadTableData();
        } else {
          PmsAlert.error('Delete Failed', data.message || 'Could not delete selected records.');
        }
      } catch (err) {
        PmsAlert.error('Server Error', 'An error occurred during bulk deletion.');
      }
    }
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
    document.getElementById('modal-title').innerHTML = '<i class="fa-solid fa-plus-circle pms-text-indigo-600 me-2"></i> Add Housekeeping State';
    document.getElementById('item-id').value = '';
    document.getElementById('form-name').value = '';
    document.getElementById('form-type').value = 'assign_task';
    document.getElementById('form-badge').value = 'green';
    document.getElementById('form-status').value = 'Active';
    openModal('crud-modal');
  }

  function openEditModal(id) {
    const item = tableRecords.find(r => r.id === id);
    if (!item) return;

    document.getElementById('modal-title').innerHTML = '<i class="fa-solid fa-pen-to-square pms-text-indigo-600 me-2"></i> Edit Housekeeping State';
    document.getElementById('item-id').value = item.id;
    document.getElementById('form-name').value = item.name;
    document.getElementById('form-type').value = item.type || (item.name.toLowerCase().includes('clean') || item.name.toLowerCase().includes('sanit') ? 'completed_task' : 'assign_task');
    document.getElementById('form-badge').value = item.badge_color || 'green';
    document.getElementById('form-status').value = item.status;
    openModal('crud-modal');
  }

  async function handleFormSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('item-id').value;
    const name = document.getElementById('form-name').value.trim();
    const type = document.getElementById('form-type').value;
    const badge_color = document.getElementById('form-badge').value;
    const status = document.getElementById('form-status').value;

    if (!name) {
      PmsAlert.error('Validation Error', 'Please provide a valid state name.');
      return;
    }

    const isDuplicate = tableRecords.some(r => {
      const isSameName = r.name && r.name.toLowerCase() === name.toLowerCase();
      const isDifferentId = !id || String(r.id) !== String(id);
      return isSameName && isDifferentId;
    });

    if (isDuplicate) {
      PmsAlert.error('Duplicate Entry', `The housekeeping state "${name}" already exists. Please use a unique name.`);
      return;
    }

    const payload = { name, type, badge_color, status };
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
        const errorMsg = data.errors?.name?.[0] || data.message || 'Failed to save record.';
        PmsAlert.error('Error', errorMsg);
      }
    } catch (err) {
      PmsAlert.error('Server Error', 'Failed to communicate with the server.');
    }
  }

  async function deleteItem(id) {
    const result = await PmsAlert.confirmDelete('Delete Housekeeping State?', 'This state configuration will be removed.');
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
          PmsAlert.toast('Record deleted successfully!');
          selectedIds.delete(id);
          await loadTableData();
        } else {
          PmsAlert.error('Delete Failed', data.message || 'Could not delete record.');
        }
      } catch (err) {
        PmsAlert.error('Server Error', 'An error occurred during deletion.');
      }
    }
  }

  function getFilteredRecords() {
    return tableRecords.filter(item => {
      const matchSearch = !searchQuery ||
        (item.name && item.name.toLowerCase().includes(searchQuery)) ||
        (item.type && item.type.toLowerCase().includes(searchQuery)) ||
        (item.badge_color && item.badge_color.toLowerCase().includes(searchQuery)) ||
        (item.status && item.status.toLowerCase().includes(searchQuery));

      const matchStatus = statusFilter === 'all' || item.status === statusFilter;
      return matchSearch && matchStatus;
    });
  }

  function getBadgeClasses(color) {
    switch (color) {
      case 'red':
        return 'pms-bg-rose-50 pms-text-rose-700 pms-border-rose-200-60';
      case 'yellow':
        return 'pms-bg-amber-50 pms-text-amber-700 pms-border-amber-200-60';
      case 'blue':
        return 'pms-bg-sky-50 pms-text-sky-700 pms-border-sky-200-60';
      case 'purple':
        return 'pms-bg-purple-50 pms-text-purple-700 pms-border-purple-200-60';
      case 'green':
      default:
        return 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200-60';
    }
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

    document.getElementById('view-count').textContent = `${tableRecords.length} Record${tableRecords.length === 1 ? '' : 's'}`;

    const tbody = document.getElementById('table-body');
    if (!pageItems.length) {
      tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-5 text-center pms-text-slate-400"><i class="fa-solid fa-inbox pms-text-3xl mb-2 pms-text-slate-300 d-block"></i>No matching records found.</td></tr>`;
    } else {
      let html = '';
      pageItems.forEach((item, idx) => {
        const badgeColor = item.badge_color || 'green';
        const colorClasses = getBadgeClasses(badgeColor);
        const isSelected = selectedIds.has(item.id);
        const isCompleted = item.type === 'completed_task';

        const statusBadge = item.status === 'Active'
          ? '<span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60"><span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-emerald-500"></span> Active</span>'
          : '<span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200-60"><span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-amber-500"></span> Inactive</span>';

        const stageBadge = isCompleted
          ? '<span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60"><i class="fa-solid fa-circle-check pms-text-9px"></i> COMPLETED TASK</span>'
          : '<span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200-60"><i class="fa-solid fa-list-check pms-text-9px"></i> ASSIGN TASK</span>';

        html += `
          <tr data-id="${item.id}" class="pms-hover-bg-slate-50-70 pms-transition-colors ${isSelected ? 'pms-bg-indigo-50-40' : ''}">
            <td class="px-3 pms-py-3 text-center">
              <input type="checkbox" class="row-select-check pms-cursor-pointer pms-w-4 pms-h-4 rounded-1 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-border-slate-300" value="${item.id}" ${isSelected ? 'checked' : ''} onchange="handleRowSelect(this, ${item.id})">
            </td>
            <td class="pms-px-3 pms-py-3 font-monospace fw-bold pms-text-slate-400 pms-text-11px">${startIdx + idx + 1}</td>
            <td class="px-3 pms-py-3 fw-bold pms-text-slate-800">
              <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-2 border fw-bold pms-text-xs ${colorClasses}">
                <i class="fa-solid fa-spray-can-sparkles pms-text-10px"></i> ${escapeHtml(item.name)}
              </span>
            </td>
            <td class="px-3 pms-py-3">
              ${stageBadge}
            </td>
            <td class="px-3 pms-py-3">
              <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill border pms-text-11px fw-bold text-uppercase pms-tracking-wider ${colorClasses}">
                <span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-current"></span> ${escapeHtml(badgeColor)}
              </span>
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
    }

    const infoEl = document.getElementById('pagination-info');
    if (totalCount === 0) {
      infoEl.textContent = 'Showing 0 to 0 of 0 records';
    } else {
      infoEl.innerHTML = `Showing <strong class="pms-text-slate-800">${startIdx + 1}</strong> to <strong class="pms-text-slate-800">${endIdx}</strong> of <strong class="pms-text-slate-800">${totalCount}</strong> records${totalCount !== tableRecords.length ? ' (filtered from ' + tableRecords.length + ' total)' : ''}`;
    }

    renderPaginationNav(totalPages);
    updateBulkActionUI();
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
    let csv = '"ID","State Name","Task Stage Type","Badge Color","Status"\n';
    filtered.forEach(r => {
      csv += `"${r.id}","${r.name}","${r.type || ''}","${r.badge_color || ''}","${r.status}"\n`;
    });
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Housekeeping_States_${Date.now()}.csv`;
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
