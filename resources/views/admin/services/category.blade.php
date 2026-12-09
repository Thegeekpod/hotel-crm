@extends('admin.layouts.app')

@section('title', 'Service Categories Master - Hotel Sagar Sonnet PMS')

@section('content')
<main class="flex-1 p-4 lg:p-6 space-y-6">
  <!-- Page Header -->
  <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div class="flex items-center gap-3">
      <div class="w-2.5 h-8 bg-indigo-600 rounded-full"></div>
      <div>
        <h1 class="text-xl lg:text-2xl font-black text-slate-800 tracking-tight">Administrator • Service Categories</h1>
        <p class="text-xs lg:text-sm text-slate-500 font-medium">Manage service categories used in Hotel Services Master and Front Desk Extra Services.</p>
      </div>
    </div>
    <div class="flex items-center gap-2.5">
      <a href="{{ route('admin.services.index') }}" class="h-9.5 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-xs hover:border-slate-300 transition-all flex items-center gap-2 no-underline">
        <i class="fa-solid fa-bell-concierge text-indigo-600"></i> Back to Services
      </a>
      <button type="button" onclick="exportCategoriesCSV()" class="h-9.5 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-xs hover:border-slate-300 transition-all flex items-center gap-2 cursor-pointer">
        <i class="fa-solid fa-file-csv text-slate-500"></i> Export CSV
      </button>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-[280px_1fr] gap-6 items-start">
    @include('admin.includes.sidebar')

    <section class="min-w-0 space-y-6">

      <!-- KPI Stats Cards -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-4.5 border border-slate-200/80 shadow-xs flex items-center gap-3.5">
          <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg shrink-0">
            <i class="fa-solid fa-tags"></i>
          </div>
          <div>
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Categories</div>
            <div class="text-xl font-black text-slate-800 mt-0.5" id="kpi-total">{{ $stats['total'] ?? count($items) }}</div>
          </div>
        </div>

        <div class="bg-white rounded-2xl p-4.5 border border-slate-200/80 shadow-xs flex items-center gap-3.5">
          <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
            <i class="fa-solid fa-circle-check"></i>
          </div>
          <div>
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Active</div>
            <div class="text-xl font-black text-emerald-600 mt-0.5" id="kpi-active">{{ $stats['active'] ?? 0 }}</div>
          </div>
        </div>

        <div class="bg-white rounded-2xl p-4.5 border border-slate-200/80 shadow-xs flex items-center gap-3.5">
          <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg shrink-0">
            <i class="fa-solid fa-circle-xmark"></i>
          </div>
          <div>
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Inactive</div>
            <div class="text-xl font-black text-rose-600 mt-0.5" id="kpi-inactive">{{ $stats['inactive'] ?? 0 }}</div>
          </div>
        </div>

        <div class="bg-white rounded-2xl p-4.5 border border-slate-200/80 shadow-xs flex items-center gap-3.5">
          <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg shrink-0">
            <i class="fa-solid fa-bell-concierge"></i>
          </div>
          <div>
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Linked Services</div>
            <div class="text-xl font-black text-slate-800 mt-0.5" id="kpi-services">{{ $stats['services_count'] ?? 0 }}</div>
          </div>
        </div>
      </div>

      <!-- Main CRUD Container -->
      <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">

        <!-- Header Card -->
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-slate-50/50">
          <div>
            <div class="flex items-center gap-2.5">
              <h2 class="text-base font-bold text-slate-800 tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-tags text-indigo-600"></i> Service Categories Directory
              </h2>
              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/60" id="view-count">{{ count($items) }} Records</span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">
              Categories added or renamed here automatically sync with Hotel Services Master &amp; Front Desk Services.
            </p>
          </div>
          <button type="button" class="h-9.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs shadow-indigo-200 transition-all flex items-center gap-2 self-start sm:self-auto cursor-pointer" onclick="openAddCategoryModal()">
            <i class="fa-solid fa-plus text-xs"></i> Add Category
          </button>
        </div>

        <!-- Toolbar -->
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white">
          <div class="flex flex-wrap items-center gap-2.5 flex-1 max-w-xl">
            <div class="relative flex-1 min-w-[200px]">
              <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
              <input type="text" id="table-search" class="w-full h-9.5 pl-9 pr-3.5 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all" placeholder="Search category name or description..." oninput="handleCategorySearch(this.value)">
            </div>

            <select id="status-filter" class="h-9.5 px-3 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all cursor-pointer" onchange="handleCategoryStatusFilter(this.value)">
              <option value="all">All Statuses</option>
              <option value="Active">Active</option>
              <option value="Inactive">Inactive</option>
            </select>
          </div>

          <div class="flex items-center gap-2">
            <button type="button" class="h-9.5 px-3.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition-all hidden items-center gap-2 cursor-pointer" id="btn-bulk-delete" onclick="handleBulkDeleteCategories()">
              <i class="fa-solid fa-trash-can text-xs"></i> Delete Selected (<span id="bulk-selected-count">0</span>)
            </button>
            <button type="button" class="h-9.5 px-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all flex items-center gap-2 cursor-pointer" onclick="location.reload()">
              <i class="fa-solid fa-rotate text-slate-500 text-xs"></i> Refresh
            </button>
          </div>
        </div>

        <!-- Data Table -->
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-black uppercase tracking-wider text-slate-500">
                <th class="w-10 px-4 py-3.5 text-center">
                  <input type="checkbox" id="select-all-check" onchange="toggleSelectAll(this)" class="cursor-pointer w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                </th>
                <th class="w-12 px-3 py-3.5 text-slate-400 font-mono">#</th>
                <th class="px-4 py-3.5 min-w-[200px]">Category Name</th>
                <th class="px-4 py-3.5 min-w-[220px]">Description</th>
                <th class="px-4 py-3.5 text-center min-w-[110px]">Services</th>
                <th class="px-4 py-3.5 text-center min-w-[100px]">Status</th>
                <th class="px-4 py-3.5 text-right w-28">Actions</th>
              </tr>
            </thead>
            <tbody id="table-body" class="divide-y divide-slate-100 text-xs font-medium text-slate-700"></tbody>
          </table>
        </div>

        <!-- Footer -->
        <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/40 flex items-center justify-between text-xs text-slate-500">
          <span id="showing-info">Showing {{ count($items) }} categories</span>
        </div>
      </div>

    </section>
  </div>
</main>

<!-- Add / Edit Category Modal -->
<div class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4" id="category-modal">
  <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xl w-full max-w-lg overflow-hidden">
    <div class="px-6 py-4 bg-white border-b border-slate-100 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm shrink-0">
          <i class="fa-solid fa-tags"></i>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-800" id="modal-title">Add Service Category</h3>
          <p class="text-[11px] text-slate-400">Used in Services Master &amp; Front Desk Services</p>
        </div>
      </div>
      <button type="button" onclick="closeCategoryModal()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors flex items-center justify-center cursor-pointer text-base">&times;</button>
    </div>

    <form id="category-form" onsubmit="handleCategoryFormSubmit(event)">
      <input type="hidden" id="cat-id" value="">

      <div class="p-6 space-y-4 bg-slate-50/50">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5" for="cat-name">Category Name <span class="text-rose-500">*</span></label>
          <input type="text" id="cat-name" class="w-full h-9.5 px-3.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all" placeholder="e.g. Laundry & Dry Clean" required>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5" for="cat-status">Status <span class="text-rose-500">*</span></label>
          <select id="cat-status" class="w-full h-9.5 px-3.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all cursor-pointer" required>
            <option value="Active">Active</option>
            <option value="Inactive">Inactive</option>
          </select>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5" for="cat-description">Description</label>
          <textarea id="cat-description" rows="3" placeholder="Optional notes about this service category..." class="w-full p-3 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all"></textarea>
        </div>
      </div>

      <div class="px-6 py-3.5 bg-white border-t border-slate-100 flex justify-end items-center gap-2.5">
        <button type="button" class="h-9.5 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all cursor-pointer" onclick="closeCategoryModal()">Cancel</button>
        <button type="submit" class="h-9.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs shadow-indigo-200 transition-all flex items-center gap-2 cursor-pointer" id="btn-save-cat">
          <i class="fa-solid fa-floppy-disk text-xs"></i> Save Category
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
          <td colspan="7" class="px-6 py-10 text-center text-slate-400">
            <i class="fa-solid fa-tags text-2xl mb-2 block text-slate-300"></i>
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
        <tr class="hover:bg-slate-50/70 transition-colors" data-id="${item.id}">
          <td class="px-4 py-3 text-center">
            <input type="checkbox" class="row-select-check cursor-pointer w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300" value="${item.id}" ${isChecked ? 'checked' : ''} onchange="handleCategoryRowSelect(this, '${item.id}')">
          </td>
          <td class="px-3 py-3 text-slate-400 font-mono">${idx + 1}</td>
          <td class="px-4 py-3">
            <span class="font-bold text-slate-800">${escapeHtml(item.name)}</span>
          </td>
          <td class="px-4 py-3 text-slate-500">${escapeHtml(item.description || '—')}</td>
          <td class="px-4 py-3 text-center">
            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/70">${srvCount}</span>
          </td>
          <td class="px-4 py-3 text-center">
            <button type="button" onclick="toggleCategoryStatus(${item.id})" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold cursor-pointer border transition-all ${isActive ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'}">
              <span class="w-1.5 h-1.5 rounded-full ${isActive ? 'bg-emerald-500' : 'bg-rose-500'}"></span>
              ${escapeHtml(item.status)}
            </button>
          </td>
          <td class="px-4 py-3 text-right whitespace-nowrap">
            <div class="inline-flex items-center gap-1.5">
              <button type="button" onclick="openEditCategoryModal(${item.id})" class="w-8 h-8 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-600 transition-colors inline-flex items-center justify-center cursor-pointer" title="Edit">
                <i class="fa-solid fa-pen-to-square text-xs"></i>
              </button>
              <button type="button" onclick="deleteCategory(${item.id})" class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 transition-colors inline-flex items-center justify-center cursor-pointer" title="Delete">
                <i class="fa-solid fa-trash-can text-xs"></i>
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
        btn.classList.remove('hidden');
        btn.classList.add('inline-flex');
      } else {
        btn.classList.add('hidden');
        btn.classList.remove('inline-flex');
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
    m.classList.remove('hidden');
    m.classList.add('flex');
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
    m.classList.remove('hidden');
    m.classList.add('flex');
  }

  function closeCategoryModal() {
    const m = document.getElementById('category-modal');
    m.classList.add('hidden');
    m.classList.remove('flex');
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
