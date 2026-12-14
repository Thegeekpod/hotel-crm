@extends('admin.layouts.app')

@section('title', 'Service Categories Master - Hotel Sagar Sonnet PMS')

@section('content')
<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-6">
  <!-- Page Header -->
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div class="d-flex align-items-center pms-gap-3">
      <div class="pms-w-2-5 pms-h-8 pms-bg-indigo-600 rounded-pill"></div>
      <div>
        <h1 class="pms-text-xl pms-lg-text-2xl fw-bolder pms-text-slate-800 pms-tracking-tight">Administrator • Service Categories</h1>
        <p class="pms-text-xs pms-lg-text-sm pms-text-slate-500 fw-medium">Manage service categories used in Hotel Services Master and Front Desk Extra Services.</p>
      </div>
    </div>
    <div class="d-flex align-items-center pms-gap-2-5">
      <a href="{{ route('admin.services.index') }}" class="pms-h-9-5 px-3 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold shadow-sm pms-hover-border-slate-300 pms-transition-all d-flex align-items-center gap-2 text-decoration-none">
        <i class="fa-solid fa-bell-concierge pms-text-indigo-600"></i> Back to Services
      </a>
      <button type="button" onclick="exportCategoriesCSV()" class="pms-h-9-5 px-3 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold shadow-sm pms-hover-border-slate-300 pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer">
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
            <i class="fa-solid fa-tags"></i>
          </div>
          <div>
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Total Categories</div>
            <div class="pms-text-xl fw-bolder pms-text-slate-800 pms-mt-0-5" id="kpi-total">{{ $stats['total'] ?? count($items) }}</div>
          </div>
        </div>

        <div class="bg-white rounded-4 pms-p-4-5 border pms-border-slate-200-80 shadow-sm d-flex align-items-center pms-gap-3-5">
          <div class="pms-w-11 pms-h-11 rounded-3 pms-bg-emerald-50 pms-text-emerald-600 d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0">
            <i class="fa-solid fa-circle-check"></i>
          </div>
          <div>
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Active</div>
            <div class="pms-text-xl fw-bolder pms-text-emerald-600 pms-mt-0-5" id="kpi-active">{{ $stats['active'] ?? 0 }}</div>
          </div>
        </div>

        <div class="bg-white rounded-4 pms-p-4-5 border pms-border-slate-200-80 shadow-sm d-flex align-items-center pms-gap-3-5">
          <div class="pms-w-11 pms-h-11 rounded-3 pms-bg-rose-50 pms-text-rose-600 d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0">
            <i class="fa-solid fa-circle-xmark"></i>
          </div>
          <div>
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Inactive</div>
            <div class="pms-text-xl fw-bolder pms-text-rose-600 pms-mt-0-5" id="kpi-inactive">{{ $stats['inactive'] ?? 0 }}</div>
          </div>
        </div>

        <div class="bg-white rounded-4 pms-p-4-5 border pms-border-slate-200-80 shadow-sm d-flex align-items-center pms-gap-3-5">
          <div class="pms-w-11 pms-h-11 rounded-3 pms-bg-amber-50 pms-text-amber-600 d-flex align-items-center justify-content-center pms-text-lg flex-shrink-0">
            <i class="fa-solid fa-bell-concierge"></i>
          </div>
          <div>
            <div class="pms-text-10px fw-bold pms-text-slate-400 text-uppercase pms-tracking-wider">Linked Services</div>
            <div class="pms-text-xl fw-bolder pms-text-slate-800 pms-mt-0-5" id="kpi-services">{{ $stats['services_count'] ?? 0 }}</div>
          </div>
        </div>
      </div>

      <!-- Main CRUD Container -->
      <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">

        <!-- Header Card -->
        <div class="pms-p-5 border-bottom pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 pms-bg-slate-50-50">
          <div>
            <div class="d-flex align-items-center pms-gap-2-5">
              <h2 class="pms-text-base fw-bold pms-text-slate-800 pms-tracking-tight d-flex align-items-center gap-2">
                <i class="fa-solid fa-tags pms-text-indigo-600"></i> Service Categories Directory
              </h2>
              <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-60" id="view-count">{{ count($items) }} Records</span>
            </div>
            <p class="pms-text-xs pms-text-slate-500 pms-mt-0-5">
              Categories added or renamed here automatically sync with Hotel Services Master &amp; Front Desk Services.
            </p>
          </div>
          <button type="button" class="pms-h-9-5 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-shadow-indigo-200 pms-transition-all d-flex align-items-center gap-2 align-self-start align-self-sm-auto pms-cursor-pointer" onclick="openAddCategoryModal()">
            <i class="fa-solid fa-plus pms-text-xs"></i> Add Category
          </button>
        </div>

        <!-- Toolbar -->
        <div class="p-3 border-bottom pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3 bg-white">
          <div class="d-flex flex-wrap align-items-center pms-gap-2-5 pms-flex-1 pms-max-w-xl">
            <div class="position-relative pms-flex-1 pms-min-w-200px">
              <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
              <input type="text" id="table-search" class="w-100 pms-h-9-5 pms-pl-9 pms-pr-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="Search category name or description..." oninput="handleCategorySearch(this.value)">
            </div>

            <select id="status-filter" class="pms-h-9-5 pms-px-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-700 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" onchange="handleCategoryStatusFilter(this.value)">
              <option value="all">All Statuses</option>
              <option value="Active">Active</option>
              <option value="Inactive">Inactive</option>
            </select>
          </div>

          <div class="d-flex align-items-center gap-2">
            <button type="button" class="pms-h-9-5 pms-px-3-5 rounded-3 pms-bg-rose-600 pms-hover-bg-rose-700 text-white pms-text-xs fw-bold shadow-sm pms-transition-all d-none align-items-center gap-2 pms-cursor-pointer" id="btn-bulk-delete" onclick="handleBulkDeleteCategories()">
              <i class="fa-solid fa-trash-can pms-text-xs"></i> Delete Selected (<span id="bulk-selected-count">0</span>)
            </button>
            <button type="button" class="pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer" onclick="location.reload()">
              <i class="fa-solid fa-rotate pms-text-slate-500 pms-text-xs"></i> Refresh
            </button>
          </div>
        </div>

        <!-- Data Table -->
        <div class="overflow-x-auto">
          <table class="w-100 text-start pms-border-collapse">
            <thead>
              <tr class="border-bottom pms-border-slate-200 pms-bg-slate-50-80 pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-500">
                <th class="pms-w-10 px-3 pms-py-3-5 text-center">
                  <input type="checkbox" id="select-all-check" onchange="toggleSelectAll(this)" class="pms-cursor-pointer pms-w-4 pms-h-4 rounded-1 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-border-slate-300">
                </th>
                <th class="pms-w-12 pms-px-3 pms-py-3-5 pms-text-slate-400 font-monospace">#</th>
                <th class="px-3 pms-py-3-5 pms-min-w-200px">Category Name</th>
                <th class="px-3 pms-py-3-5 pms-min-w-220px">Description</th>
                <th class="px-3 pms-py-3-5 text-center pms-min-w-110px">Services</th>
                <th class="px-3 pms-py-3-5 text-center pms-min-w-100px">Status</th>
                <th class="px-3 pms-py-3-5 text-end pms-w-28">Actions</th>
              </tr>
            </thead>
            <tbody id="table-body" class="pms-divide-y pms-divide-slate-100 pms-text-xs fw-medium pms-text-slate-700"></tbody>
          </table>
        </div>

        <!-- Footer -->
        <div class="pms-px-5 pms-py-3-5 border-top pms-border-slate-100 pms-bg-slate-50-40 d-flex align-items-center justify-content-between pms-text-xs pms-text-slate-500">
          <span id="showing-info">Showing {{ count($items) }} categories</span>
        </div>
      </div>

    </section>
  </div>
</main>

<!-- Add / Edit Category Modal -->
<div class="position-fixed pms-inset-0 pms-z-50 d-none align-items-center justify-content-center pms-bg-slate-900-50 pms-backdrop-blur-xs p-3" id="category-modal">
  <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-lg w-100 pms-max-w-lg overflow-hidden">
    <div class="px-4 py-3 bg-white border-bottom pms-border-slate-100 d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center pms-gap-3">
        <div class="pms-w-9 pms-h-9 rounded-3 pms-bg-indigo-50 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-sm flex-shrink-0">
          <i class="fa-solid fa-tags"></i>
        </div>
        <div>
          <h3 class="pms-text-base fw-bold pms-text-slate-800" id="modal-title">Add Service Category</h3>
          <p class="pms-text-11px pms-text-slate-400">Used in Services Master &amp; Front Desk Services</p>
        </div>
      </div>
      <button type="button" onclick="closeCategoryModal()" class="pms-w-8 pms-h-8 rounded-2 pms-text-slate-400 pms-hover-text-slate-600 pms-hover-bg-slate-100 pms-transition-colors d-flex align-items-center justify-content-center pms-cursor-pointer pms-text-base">&times;</button>
    </div>

    <form id="category-form" onsubmit="handleCategoryFormSubmit(event)">
      <input type="hidden" id="cat-id" value="">

      <div class="p-4 pms-space-y-4 pms-bg-slate-50-50">
        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5" for="cat-name">Category Name <span class="pms-text-rose-500">*</span></label>
          <input type="text" id="cat-name" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all" placeholder="e.g. Laundry & Dry Clean" required>
        </div>

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5" for="cat-status">Status <span class="pms-text-rose-500">*</span></label>
          <select id="cat-status" class="w-100 pms-h-9-5 pms-px-3-5 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-semibold pms-text-slate-800 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-cursor-pointer" required>
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
          </select>
        </div>

        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5" for="cat-description">Description</label>
          <textarea id="cat-description" rows="3" placeholder="Optional notes about this service category..." class="w-100 pms-p-3 rounded-3 border pms-border-slate-200 bg-white pms-text-xs fw-medium pms-text-slate-800 pms-placeholder-slate-400 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all"></textarea>
        </div>
      </div>

      <div class="px-4 pms-py-3-5 bg-white border-top pms-border-slate-100 d-flex justify-content-end align-items-center pms-gap-2-5">
        <button type="button" class="pms-h-9-5 px-3 rounded-3 border pms-border-slate-200 bg-white pms-hover-bg-slate-50 pms-text-slate-700 pms-text-xs fw-bold pms-transition-all pms-cursor-pointer" onclick="closeCategoryModal()">Cancel</button>
        <button type="submit" class="pms-h-9-5 px-3 rounded-3 pms-bg-indigo-600 pms-hover-bg-indigo-700 text-white pms-text-xs fw-bold shadow-sm pms-shadow-indigo-200 pms-transition-all d-flex align-items-center gap-2 pms-cursor-pointer" id="btn-save-cat">
          <i class="fa-solid fa-floppy-disk pms-text-xs"></i> Save Category
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
  let categoryRecords = @json($items);
  const catBaseUrl = "{{ url('admin/services/categories') }}";
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

  let searchQuery = '';
  let statusFilter = 'all';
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

  function handleCategorySearch(val) {
    searchQuery = (val || '').toLowerCase().trim();
    renderCategoryTable();
  }

  function handleCategoryStatusFilter(val) {
    statusFilter = val;
    renderCategoryTable();
  }

  function getFilteredCategories() {
    return categoryRecords.filter(item => {
      const matchSearch = !searchQuery ||
        (item.name || '').toLowerCase().includes(searchQuery) ||
        (item.description || '').toLowerCase().includes(searchQuery);
      const matchStatus = statusFilter === 'all' || item.status === statusFilter;
      return matchSearch && matchStatus;
    });
  }

  function updateCategoryKpis() {
    const total = categoryRecords.length;
    const active = categoryRecords.filter(r => r.status === 'Active').length;
    const inactive = categoryRecords.filter(r => r.status !== 'Active').length;
    document.getElementById('kpi-total').textContent = total;
    document.getElementById('kpi-active').textContent = active;
    document.getElementById('kpi-inactive').textContent = inactive;
    document.getElementById('view-count').textContent = `${total} Records`;
  }

  function renderCategoryTable() {
    const tbody = document.getElementById('table-body');
    const filtered = getFilteredCategories();
    document.getElementById('showing-info').textContent = `Showing ${filtered.length} of ${categoryRecords.length} categories`;

    if (filtered.length === 0) {
      tbody.innerHTML = `
        <tr>
          <td colspan="7" class="px-4 pms-py-10 text-center pms-text-slate-400">
            <i class="fa-solid fa-tags pms-text-2xl mb-2 d-block pms-text-slate-300"></i>
            No service categories found.
          </td>
        </tr>`;
      return;
    }

    tbody.innerHTML = filtered.map((item, idx) => {
      const isChecked = selectedIds.has(String(item.id));
      const isActive = item.status === 'Active';
      const srvCount = parseInt(item.services_count || 0, 10);

      return `
        <tr class="pms-hover-bg-slate-50-70 pms-transition-colors" data-id="${item.id}">
          <td class="px-3 pms-py-3 text-center">
            <input type="checkbox" class="row-select-check pms-cursor-pointer pms-w-4 pms-h-4 rounded-1 pms-text-indigo-600 pms-focus-ring-indigo-500 pms-border-slate-300" value="${item.id}" ${isChecked ? 'checked' : ''} onchange="handleCategoryRowSelect(this, '${item.id}')">
          </td>
          <td class="pms-px-3 pms-py-3 pms-text-slate-400 font-monospace">${idx + 1}</td>
          <td class="px-3 pms-py-3">
            <span class="fw-bold pms-text-slate-800">${escapeHtml(item.name)}</span>
          </td>
          <td class="px-3 pms-py-3 pms-text-slate-500">${escapeHtml(item.description || '—')}</td>
          <td class="px-3 pms-py-3 text-center">
            <span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-1 pms-text-11px fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200-70">${srvCount}</span>
          </td>
          <td class="px-3 pms-py-3 text-center">
            <button type="button" onclick="toggleCategoryStatus(${item.id})" class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-cursor-pointer border pms-transition-all ${isActive ? 'pms-bg-emerald-50 pms-text-emerald-700 pms-border-emerald-200 pms-hover-bg-emerald-100' : 'pms-bg-rose-50 pms-text-rose-700 pms-border-rose-200 pms-hover-bg-rose-100'}">
              <span class="pms-w-1-5 pms-h-1-5 rounded-pill ${isActive ? 'pms-bg-emerald-500' : 'pms-bg-rose-500'}"></span>
              ${escapeHtml(item.status)}
            </button>
          </td>
          <td class="px-3 pms-py-3 text-end text-nowrap">
            <div class="d-inline-flex align-items-center pms-gap-1-5">
              <button type="button" onclick="openEditCategoryModal(${item.id})" class="pms-w-8 pms-h-8 rounded-2 pms-bg-indigo-50 pms-hover-bg-indigo-100 pms-text-indigo-600 pms-transition-colors d-inline-flex align-items-center justify-content-center pms-cursor-pointer" title="Edit">
                <i class="fa-solid fa-pen-to-square pms-text-xs"></i>
              </button>
              <button type="button" onclick="deleteCategory(${item.id})" class="pms-w-8 pms-h-8 rounded-2 pms-bg-rose-50 pms-hover-bg-rose-100 pms-text-rose-600 pms-transition-colors d-inline-flex align-items-center justify-content-center pms-cursor-pointer" title="Delete">
                <i class="fa-solid fa-trash-can pms-text-xs"></i>
              </button>
            </div>
          </td>
        </tr>`;
    }).join('');

    updateBulkBtn();
  }

  function toggleSelectAll(master) {
    const checkboxes = document.querySelectorAll('.row-select-check');
    checkboxes.forEach(cb => {
      cb.checked = master.checked;
      if (master.checked) selectedIds.add(String(cb.value));
      else selectedIds.delete(String(cb.value));
    });
    updateBulkBtn();
  }

  function handleCategoryRowSelect(cb, id) {
    if (cb.checked) selectedIds.add(String(id));
    else selectedIds.delete(String(id));
    updateBulkBtn();
  }

  function updateBulkBtn() {
    const btn = document.getElementById('btn-bulk-delete');
    const countSpan = document.getElementById('bulk-selected-count');
    if (countSpan) countSpan.textContent = selectedIds.size;
    if (btn) {
      if (selectedIds.size > 0) {
        btn.classList.remove('d-none');
        btn.classList.add('d-inline-flex');
      } else {
        btn.classList.add('d-none');
        btn.classList.remove('d-inline-flex');
      }
    }
  }

  function openAddCategoryModal() {
    document.getElementById('modal-title').textContent = 'Add Service Category';
    document.getElementById('cat-id').value = '';
    document.getElementById('cat-name').value = '';
    document.getElementById('cat-status').value = 'Active';
    document.getElementById('cat-description').value = '';
    const m = document.getElementById('category-modal');
    m.classList.remove('d-none');
    m.classList.add('d-flex');
  }

  function openEditCategoryModal(id) {
    const item = categoryRecords.find(r => String(r.id) === String(id));
    if (!item) return;
    document.getElementById('modal-title').textContent = 'Edit Service Category';
    document.getElementById('cat-id').value = item.id;
    document.getElementById('cat-name').value = item.name || '';
    document.getElementById('cat-status').value = item.status || 'Active';
    document.getElementById('cat-description').value = item.description || '';
    const m = document.getElementById('category-modal');
    m.classList.remove('d-none');
    m.classList.add('d-flex');
  }

  function closeCategoryModal() {
    const m = document.getElementById('category-modal');
    m.classList.add('d-none');
    m.classList.remove('d-flex');
  }

  async function handleCategoryFormSubmit(e) {
    e.preventDefault();
    const id = document.getElementById('cat-id').value;
    const name = document.getElementById('cat-name').value.trim();
    const status = document.getElementById('cat-status').value;
    const description = document.getElementById('cat-description').value.trim();

    const saveBtn = document.getElementById('btn-save-cat');
    const origHtml = saveBtn.innerHTML;
    saveBtn.disabled = true;
    saveBtn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Saving...`;

    try {
      const url = id ? `${catBaseUrl}/${id}` : catBaseUrl;
      const method = id ? 'PUT' : 'POST';

      const response = await fetch(url, {
        method,
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json'
        },
        body: JSON.stringify({ name, status, description })
      });
      const res = await response.json();

      if (response.ok && res.success) {
        if (typeof PmsAlert !== 'undefined') PmsAlert.toast(res.message, 'success');
        else if (typeof Swal !== 'undefined') Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, timer: 2000, showConfirmButton: false });

        closeCategoryModal();
        if (id) {
          const idx = categoryRecords.findIndex(r => String(r.id) === String(id));
          if (idx !== -1) categoryRecords[idx] = res.category;
        } else {
          categoryRecords.push(res.category);
          categoryRecords.sort((a, b) => (a.name || '').localeCompare(b.name || ''));
        }
        updateCategoryKpis();
        renderCategoryTable();
      } else {
        const errorMsg = res.message || (res.errors ? Object.values(res.errors).flat().join('<br>') : 'Validation error.');
        if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: 'Save Failed', html: errorMsg });
        else alert(errorMsg);
      }
    } catch (err) {
      console.error(err);
      alert('Network or server error while saving category.');
    } finally {
      saveBtn.disabled = false;
      saveBtn.innerHTML = origHtml;
    }
  }

  async function toggleCategoryStatus(id) {
    try {
      const response = await fetch(`${catBaseUrl}/${id}/toggle-status`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json'
        }
      });
      const res = await response.json();
      if (response.ok && res.success) {
        const item = categoryRecords.find(r => String(r.id) === String(id));
        if (item) item.status = res.status;
        updateCategoryKpis();
        renderCategoryTable();
        if (typeof PmsAlert !== 'undefined') PmsAlert.toast(res.message, 'success');
      }
    } catch (err) {
      console.error(err);
    }
  }

  async function deleteCategory(id) {
    let confirmed = true;
    if (typeof Swal !== 'undefined') {
      const r = await Swal.fire({
        title: 'Delete Category?',
        text: 'Categories with linked services cannot be deleted.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        confirmButtonText: 'Yes, Delete'
      });
      confirmed = r.isConfirmed;
    } else {
      confirmed = confirm('Delete this service category?');
    }
    if (!confirmed) return;

    try {
      const response = await fetch(`${catBaseUrl}/${id}`, {
        method: 'DELETE',
        headers: {
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json'
        }
      });
      const res = await response.json();
      if (response.ok && res.success) {
        categoryRecords = categoryRecords.filter(r => String(r.id) !== String(id));
        selectedIds.delete(String(id));
        updateCategoryKpis();
        renderCategoryTable();
        if (typeof PmsAlert !== 'undefined') PmsAlert.toast(res.message, 'success');
      } else {
        if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: 'Cannot Delete', text: res.message || 'Delete failed.' });
        else alert(res.message || 'Delete failed.');
      }
    } catch (err) {
      console.error(err);
    }
  }

  async function handleBulkDeleteCategories() {
    if (selectedIds.size === 0) return;
    let confirmed = true;
    if (typeof Swal !== 'undefined') {
      const r = await Swal.fire({
        title: `Delete ${selectedIds.size} selected categories?`,
        text: 'Categories with linked services will be skipped.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        confirmButtonText: 'Delete Selected'
      });
      confirmed = r.isConfirmed;
    }
    if (!confirmed) return;

    try {
      const response = await fetch(`${catBaseUrl}/bulk-delete`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json'
        },
        body: JSON.stringify({ ids: Array.from(selectedIds).map(Number) })
      });
      const res = await response.json();
      if (response.ok && res.success) {
        if (typeof PmsAlert !== 'undefined') PmsAlert.toast(res.message, 'success');
        location.reload();
      }
    } catch (err) {
      console.error(err);
    }
  }

  function exportCategoriesCSV() {
    const filtered = getFilteredCategories();
    const rows = [['SL', 'Category Name', 'Description', 'Linked Services', 'Status']];
    filtered.forEach((item, idx) => {
      rows.push([
        idx + 1,
        `"${(item.name || '').replace(/"/g, '""')}"`,
        `"${(item.description || '').replace(/"/g, '""')}"`,
        item.services_count || 0,
        item.status || 'Active'
      ]);
    });
    const csv = rows.map(r => r.join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.setAttribute('download', `service_categories_${new Date().toISOString().slice(0, 10)}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  }

  document.addEventListener('DOMContentLoaded', () => {
    renderCategoryTable();
  });
</script>
@endpush
