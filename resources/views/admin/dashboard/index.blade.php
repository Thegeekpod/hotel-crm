@extends('admin.layouts.app')

@section('title', 'Administrator Master - Hotel Sagar Sonnet PMS')

@section('content')
<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-6">

  <!-- Page Title Header -->
  <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 bg-white pms-p-5 rounded-4 border pms-border-slate-200-80 shadow-sm">
    <div class="d-flex align-items-center pms-gap-3">
      <div class="pms-w-2-5 pms-h-8 pms-bg-indigo-600 rounded-pill"></div>
      <div>
        <h1 class="pms-text-xl fw-bolder pms-text-slate-800 pms-tracking-tight">Enterprise System Administrator</h1>
        <p class="pms-text-xs fw-semibold pms-text-slate-400 pms-mt-0-5">Configure Core Master Datasets, Front Office Channels, Room Masters & Entity Workflows</p>
      </div>
    </div>
    <div class="d-flex align-items-center pms-gap-2-5">
      <button type="button" class="d-inline-flex align-items-center gap-2 pms-px-3-5 py-2 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-300 pms-hover-bg-slate-50 pms-hover-text-indigo-600 rounded-3 shadow-sm pms-transition-all pms-cursor-pointer" onclick="exportDatabaseJSON()">
        <i class="fa-solid fa-download pms-text-indigo-500"></i> Export Master JSON
      </button>
    </div>
  </div>

  <!-- Admin Split Layout: Sidebar + Dynamic Content -->
  <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-280px_1fr gap-4 align-items-start">

    <!-- Include Sidebar -->
    @include('admin.includes.sidebar')

    <!-- Dynamic Content Pane -->
    <section class="pms-min-w-0 pms-space-y-6">

      <!-- Active CRUD View Container -->
      <div id="crud-view-container" class="bg-white border pms-border-slate-200-80 rounded-4 shadow-sm overflow-hidden">
        <!-- Header Card -->
        <div class="pms-p-5 border-bottom pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
          <div>
            <div class="d-flex align-items-center pms-gap-2-5">
              <h2 class="pms-text-base fw-bold pms-text-slate-800" id="view-title">Mode of Reserve</h2>
              <span class="d-inline-flex align-items-center pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200" id="view-count">4 Records</span>
            </div>
            <p class="pms-text-xs pms-text-slate-500 mt-1" id="view-desc">
              Manage reservation booking modes (Phone Call, Physical, Website, Online).
            </p>
          </div>
          <button type="button" class="d-inline-flex align-items-center gap-2 px-3 py-2 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 shadow-sm pms-transition-all pms-cursor-pointer" onclick="openCurrentAddModal()">
            <i class="fa-solid fa-plus"></i> <span id="btn-add-label">Add Entry</span>
          </button>
        </div>

        <!-- Toolbar -->
        <div class="p-3 pms-bg-slate-50-50 border-bottom pms-border-slate-100 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3">
          <div class="pms-flex-1 pms-max-w-md">
            <div class="position-relative">
              <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
              <input type="text" id="table-search" class="w-100 pms-pl-9 pms-pr-3-5 py-2 pms-text-xs fw-medium pms-text-slate-700 bg-white border pms-border-slate-200 rounded-3 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-transition-all pms-placeholder-text-slate-400" placeholder="Search active records..." oninput="handleSearch(this.value)">
            </div>
          </div>
          <div class="d-flex align-items-center gap-2">
            <button type="button" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 py-2 pms-text-xs fw-bold pms-text-slate-600 bg-white border pms-border-slate-200 pms-hover-bg-slate-50 pms-hover-text-indigo-600 rounded-3 shadow-sm pms-transition-all pms-cursor-pointer" onclick="exportCurrentTableCSV()">
              <i class="fa-solid fa-file-csv pms-text-emerald-600"></i> Export CSV
            </button>
            <button type="button" class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 py-2 pms-text-xs fw-bold pms-text-slate-600 bg-white border pms-border-slate-200 pms-hover-bg-slate-50 pms-hover-text-indigo-600 rounded-3 shadow-sm pms-transition-all pms-cursor-pointer" onclick="renderCurrentTable()">
              <i class="fa-solid fa-rotate pms-text-indigo-500"></i> Refresh
            </button>
          </div>
        </div>

        <!-- Table Container -->
        <div class="overflow-x-auto">
          <table class="w-100 text-start pms-border-collapse" id="main-crud-table">
            <!-- Dynamically rendered -->
          </table>
        </div>

        <!-- Pagination & Rows Controls -->
        <div class="p-3 border-top pms-border-slate-100 pms-bg-slate-50-30 d-flex flex-column flex-sm-row align-items-center justify-content-between gap-3" id="table-pagination-bar">
          <div class="pms-text-xs fw-semibold pms-text-slate-500" id="pagination-info">
            Showing 0 to 0 of 0 records
          </div>
          <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center gap-2 pms-text-xs fw-bold pms-text-slate-500">
              <span>Rows:</span>
              <select id="rows-per-page" class="pms-px-2-5 py-1 pms-text-xs fw-bold pms-text-slate-700 bg-white border pms-border-slate-200 rounded-2 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-cursor-pointer" onchange="handlePageSizeChange(this.value)">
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

      <!-- Pending / Under Review Container -->
      <div id="pending-view-container" class="d-none bg-white border pms-border-slate-200-80 rounded-4 shadow-sm text-center pms-py-16 px-4">
        <div class="pms-w-16 pms-h-16 rounded-pill pms-bg-slate-50 border pms-border-slate-200 d-flex align-items-center justify-content-center mx-auto mb-3 pms-text-2xl pms-text-emerald-600">
          <i id="pending-icon" class="fa-solid fa-utensils"></i>
        </div>
        <h3 id="pending-title" class="pms-text-lg fw-bolder pms-text-slate-800 mb-2">POS Sales</h3>
        <div class="d-inline-flex align-items-center pms-gap-1-5 pms-px-3 py-1 rounded-pill pms-text-11px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200 pms-mb-3">
          <i class="fa-solid fa-clock"></i> Module Settings Queued for Client Review
        </div>
        <p class="pms-text-xs pms-text-slate-500 pms-max-w-md mx-auto lh-lg">
          This module's configuration parameters and workflow schemas will be integrated after discussion and sign-off with the client.
        </p>
      </div>

    </section>
  </div>
</main>

<!-- UNIVERSAL CRUD MODAL -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="admin-crud-modal">
  <div class="bg-white rounded-4 shadow-lg border pms-border-slate-200 w-100 pms-max-w-580px overflow-hidden pms-animate-in pms-fade-in pms-zoom-in pms-duration-150">
    <div class="px-4 py-3 border-bottom pms-border-slate-100 d-flex justify-content-between align-items-center pms-bg-slate-50-50">
      <h3 class="pms-text-sm fw-bold pms-text-slate-800 d-flex align-items-center gap-2">
        <i class="fa-solid fa-pen-to-square pms-text-indigo-600"></i>
        <span id="modal-title">Add Record</span>
      </h3>
      <button type="button" class="pms-w-8 pms-h-8 rounded-2 d-flex align-items-center justify-content-center pms-text-slate-400 pms-hover-text-slate-700 pms-hover-bg-slate-100 pms-transition-all pms-cursor-pointer pms-text-lg lh-1" onclick="closeModal('admin-crud-modal')">&times;</button>
    </div>
    <form onsubmit="handleSaveCrud(event)">
      <input type="hidden" id="crud-id">
      <input type="hidden" id="crud-entity">
      <div class="p-4 pms-bg-slate-50-30 pms-max-h-70vh overflow-y-auto pms-space-y-4" id="modal-form-fields">
        <!-- Dynamically generated fields based on active entity -->
      </div>
      <div class="px-4 py-3 bg-white border-top pms-border-slate-100 d-flex justify-content-end pms-gap-2-5">
        <button type="button" class="px-3 py-2 pms-text-xs fw-bold pms-text-slate-600 bg-white border pms-border-slate-200 pms-hover-bg-slate-50 rounded-3 pms-transition-all pms-cursor-pointer" onclick="closeModal('admin-crud-modal')">Cancel</button>
        <button type="submit" class="d-inline-flex align-items-center pms-gap-1-5 px-3 py-2 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 shadow-sm pms-transition-all pms-cursor-pointer">
          <i class="fa-solid fa-floppy-disk"></i> Save Entry
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
  // Active Master Database for Front Office and Room Management
  const adminDB = {
    // 1. FRONT OFFICE
    fo_channels: [
      { id: '1', name: 'Phone Call', status: 'Active' },
      { id: '2', name: 'Physical', status: 'Active' },
      { id: '3', name: 'Website', status: 'Active' },
      { id: '4', name: 'Online', status: 'Active' }
    ],
    fo_id_types: [
      { id: '1', name: 'Aadhaar Card (UIDAI)', code: 'AADHAAR', status: 'Active' },
      { id: '2', name: 'Passport (International)', code: 'PASSPORT', status: 'Active' },
      { id: '3', name: 'Driving License', code: 'DL', status: 'Active' },
      { id: '4', name: 'Voter ID Card', code: 'VOTER', status: 'Active' },
      { id: '5', name: 'PAN Card (Income Tax)', code: 'PAN', status: 'Active' }
    ],
    fo_payments: [
      { id: '1', name: 'QR Scanner', status: 'Active' },
      { id: '2', name: 'Cash', status: 'Active' },
      { id: '3', name: 'Phone pay', status: 'Active' },
      { id: '4', name: 'G pay', status: 'Active' },
      { id: '5', name: 'Paytm', status: 'Active' },
      { id: '6', name: 'Bank Transfer', status: 'Active' },
      { id: '7', name: 'Check Payment', status: 'Active' }
    ],

    // 2. ROOM MANAGEMENT
    rm_categories: [
      { id: '1', name: 'Deluxe Room', code: 'DELUXE', bedding: 'King Size Master (72x78)', pax: '2 Adults', status: 'Active' },
      { id: '2', name: 'Super Deluxe', code: 'SUPER DELUXE', bedding: 'King Size Master (72x78)', pax: '2 Adults + 1 Child', status: 'Active' },
      { id: '3', name: 'Suite Luxury', code: 'SUITE', bedding: 'Suite Triple / Extra Bed', pax: '3 Adults', status: 'Active' },
      { id: '4', name: 'Executive Penthouse', code: 'EXECUTIVE', bedding: 'King Size Master (72x78)', pax: '4 Adults / Family', status: 'Active' }
    ],
    rm_floors: [
      { id: '1', floor: '1', name: 'First Floor Sea Deck', rooms: '12 Rooms (101 - 112)', status: 'Active' },
      { id: '2', floor: '2', name: 'Second Floor Ocean View', rooms: '12 Rooms (201 - 212)', status: 'Active' },
      { id: '3', floor: '3', name: 'Third Floor Executive Suites', rooms: '12 Rooms (301 - 312)', status: 'Active' },
      { id: '4', floor: '4', name: 'Fourth Floor Royal Penthouse', rooms: '12 Rooms (401 - 412)', status: 'Active' }
    ],
    rm_bedding_configs: [
      { id: '1', name: 'King Size Master (72x78)', status: 'Active' },
      { id: '2', name: 'Queen Size Double (60x78)', status: 'Active' },
      { id: '3', name: 'Twin Single Beds (36x78 x 2)', status: 'Active' },
      { id: '4', name: 'Single Bed (36x78)', status: 'Active' },
      { id: '5', name: 'Suite Triple / Extra Bed', status: 'Active' }
    ],
    rm_pax_capacities: [
      { id: '1', name: '2 Adults', adults: '2 Adults', children: '0 Children', total: '2 Total Pax', status: 'Active' },
      { id: '2', name: '2 Adults + 1 Child', adults: '2 Adults', children: '1 Child', total: '3 Total Pax', status: 'Active' },
      { id: '3', name: '1 Adult (Single)', adults: '1 Adult', children: '0 Children', total: '1 Total Pax', status: 'Active' },
      { id: '4', name: '3 Adults', adults: '3 Adults', children: '0 Children', total: '3 Total Pax', status: 'Active' },
      { id: '5', name: '4 Adults / Family', adults: '4 Adults', children: '2 Children', total: '6 Total Pax', status: 'Active' }
    ],
    rm_amenities: [
      { id: '1', icon: 'fa-wifi', name: 'Free Wi-Fi', status: 'Active' },
      { id: '2', icon: 'fa-door-open', name: 'Balcony', status: 'Active' },
      { id: '3', icon: 'fa-bath', name: 'Jacuzzi', status: 'Active' },
      { id: '4', icon: 'fa-faucet-drip', name: 'Hot Water & Cold Water', status: 'Active' },
      { id: '5', icon: 'fa-snowflake', name: 'AC', status: 'Active' },
      { id: '6', icon: 'fa-fan', name: 'Non AC', status: 'Active' },
      { id: '7', icon: 'fa-wine-bottle', name: 'Mini Bar', status: 'Active' },
      { id: '8', icon: 'fa-temperature-arrow-down', name: 'Refrigerator', status: 'Active' },
      { id: '9', icon: 'fa-tv', name: 'Smart TV', status: 'Active' },
      { id: '10', icon: 'fa-phone', name: 'Room Telephone', status: 'Active' },
      { id: '11', icon: 'fa-vault', name: 'Safe Locker', status: 'Active' },
      { id: '12', icon: 'fa-mug-hot', name: 'Coffee / Tea Maker', status: 'Active' }
    ],
    rm_maintenance_types: [
      { id: '1', name: 'HVAC Air Conditioning & Compressor Service', dept: 'Engineering', priority: 'High', sla: '4 Hours' },
      { id: '2', name: 'Bathroom Plumbing & Water Pressure', dept: 'Facilities', priority: 'High', sla: '2 Hours' },
      { id: '3', name: 'Deep Steam Cleaning & Sanitization', dept: 'Housekeeping', priority: 'Medium', sla: '3 Hours' },
      { id: '4', name: 'Interior Wall Painting & Touch-up', dept: 'Civil / Maintenance', priority: 'Low', sla: '24 Hours' },
      { id: '5', name: 'RFID Smart Lock & Reader Repair', dept: 'IT / Security', priority: 'Immediate', sla: '1 Hour' }
    ]
  };

  const entityDescriptions = {
    fo_channels: 'Manage reservation booking modes (Phone Call, Physical, Website, Online).',
    fo_id_types: 'Manage acceptable guest ID Card types and KYC documents.',
    fo_payments: 'Configure accepted payment modes and transaction methods.',
    rm_categories: 'Manage room categories and categorization codes.',
    rm_floors: 'Configure floor distributions, room wings, and building blocks.',
    rm_bedding_configs: 'Manage room bed types and configuration setups.',
    rm_pax_capacities: 'Configure guest occupancy capacities, adults, and child thresholds.',
    rm_amenities: 'Manage room facilities and amenities directory with visual icons.',
    rm_maintenance_types: 'Configure maintenance task reasons, department routing, and SLA turnaround.'
  };

  let currentEntity = 'fo_channels';
  let currentEntityTitle = 'Mode of Reserve';
  let searchQuery = '';
  let currentPage = 1;
  let pageSize = 10;

  const entitySchemas = {
    fo_channels: [
      { key: 'name', label: 'Mode of Reserve', type: 'text', placeholder: 'e.g. Phone Call' },
      { key: 'status', label: 'Status', type: 'select', options: ['Active', 'Inactive'] }
    ],
    fo_id_types: [
      { key: 'name', label: 'ID Card Type', type: 'text', placeholder: 'e.g. Aadhaar Card' },
      { key: 'code', label: 'Code', type: 'text', placeholder: 'e.g. AADHAAR' },
      { key: 'status', label: 'Status', type: 'select', options: ['Active', 'Inactive'] }
    ],
    fo_payments: [
      { key: 'name', label: 'Payment Mode Name', type: 'text', placeholder: 'e.g. QR Scanner' },
      { key: 'status', label: 'Status', type: 'select', options: ['Active', 'Inactive'] }
    ],
    rm_categories: [
      { key: 'name', label: 'Category Name', type: 'text', placeholder: 'e.g. Deluxe Room' },
      { key: 'code', label: 'Category Code', type: 'text', placeholder: 'e.g. DELUXE' },
      { key: 'bedding', label: 'Bedding Config', type: 'text', placeholder: 'e.g. King Size Master (72x78)' },
      { key: 'pax', label: 'Pax Capacity', type: 'text', placeholder: 'e.g. 2 Adults' },
      { key: 'status', label: 'Status', type: 'select', options: ['Active', 'Inactive'] }
    ],
    rm_floors: [
      { key: 'floor', label: 'Floor Number', type: 'text', placeholder: '1' },
      { key: 'name', label: 'Wing / Floor Name', type: 'text', placeholder: 'First Floor Ocean Deck' },
      { key: 'rooms', label: 'Room Range / Count', type: 'text', placeholder: '12 Rooms (101 - 112)' },
      { key: 'status', label: 'Status', type: 'select', options: ['Active', 'Maintenance'] }
    ],
    rm_bedding_configs: [
      { key: 'name', label: 'Bedding Configuration Name', type: 'text', placeholder: 'e.g. King Size Master (72x78)' },
      { key: 'status', label: 'Status', type: 'select', options: ['Active', 'Inactive'] }
    ],
    rm_pax_capacities: [
      { key: 'name', label: 'Pax Capacity Title', type: 'text', placeholder: 'e.g. 2 Adults' },
      { key: 'adults', label: 'Max Adults', type: 'text', placeholder: 'e.g. 2 Adults' },
      { key: 'children', label: 'Max Children', type: 'text', placeholder: 'e.g. 0 Children' },
      { key: 'total', label: 'Total Occupancy', type: 'text', placeholder: 'e.g. 2 Total Pax' },
      { key: 'status', label: 'Status', type: 'select', options: ['Active', 'Inactive'] }
    ],
    rm_amenities: [
      { key: 'icon', label: 'Icon', type: 'text', placeholder: 'fa-wifi' },
      { key: 'name', label: 'Facility / Amenity Name', type: 'text', placeholder: 'e.g. Free Wi-Fi' },
      { key: 'status', label: 'Status', type: 'select', options: ['Active', 'Inactive'] }
    ],
    rm_maintenance_types: [
      { key: 'name', label: 'Maintenance Issue Type', type: 'text', placeholder: 'e.g. AC Repair' },
      { key: 'dept', label: 'Assigned Department', type: 'select', options: ['Engineering', 'Facilities', 'Housekeeping', 'Civil / Maintenance', 'IT / Security'] },
      { key: 'priority', label: 'Priority Level', type: 'select', options: ['Low', 'Medium', 'High', 'Immediate'] },
      { key: 'sla', label: 'SLA Turnaround Time', type: 'text', placeholder: 'e.g. 4 Hours' }
    ]
  };

  function toggleNavGroup(headerElem) {
    const subList = headerElem.nextElementSibling;
    if (subList && subList.tagName === 'UL') {
      const isHidden = subList.classList.contains('d-none');
      if (isHidden) {
        subList.classList.remove('d-none');
      } else {
        subList.classList.add('d-none');
      }
      const icon = headerElem.querySelector('.fa-chevron-down, .fa-chevron-right');
      if (icon) {
        icon.className = isHidden ? 'fa-solid fa-chevron-down pms-text-10px pms-text-slate-400' : 'fa-solid fa-chevron-right pms-text-10px pms-text-slate-400';
      }
    }
  }

  function switchSection(entityKey, title, clickedItem) {
    currentEntity = entityKey;
    currentEntityTitle = title;
    currentPage = 1;

    document.querySelectorAll('.admin-sub-item, .admin-nav-flat').forEach(el => el.classList.remove('active'));
    if (clickedItem) clickedItem.classList.add('active');

    const pendingCont = document.getElementById('pending-view-container');
    const crudCont = document.getElementById('crud-view-container');
    if (pendingCont) pendingCont.classList.add('d-none');
    if (crudCont) crudCont.classList.remove('d-none');

    document.getElementById('view-title').textContent = title;
    document.getElementById('view-desc').textContent = entityDescriptions[entityKey] || 'Configure and manage master records.';
    document.getElementById('btn-add-label').textContent = 'Add Entry';

    document.getElementById('table-search').value = '';
    searchQuery = '';

    renderCurrentTable();
  }

  function showPendingModule(moduleTitle, iconClass, iconColor, clickedItem) {
    document.querySelectorAll('.admin-sub-item, .admin-nav-flat').forEach(el => el.classList.remove('active'));
    if (clickedItem) clickedItem.classList.add('active');

    const pendingCont = document.getElementById('pending-view-container');
    const crudCont = document.getElementById('crud-view-container');
    if (crudCont) crudCont.classList.add('d-none');
    if (pendingCont) pendingCont.classList.remove('d-none');

    const pendingIcon = document.getElementById('pending-icon');
    if (pendingIcon) pendingIcon.className = `fa-solid ${iconClass}`;
    document.getElementById('pending-title').textContent = moduleTitle;
  }

  function handleSearch(val) {
    searchQuery = (val || '').toLowerCase().trim();
    currentPage = 1;
    renderCurrentTable();
  }

  function handlePageSizeChange(val) {
    pageSize = val === 'all' ? 'all' : parseInt(val, 10);
    currentPage = 1;
    renderCurrentTable();
  }

  function goToPage(page) {
    currentPage = page;
    renderCurrentTable();
  }

  function renderCurrentTable() {
    const records = adminDB[currentEntity] || [];
    const schema = entitySchemas[currentEntity] || [];
    const table = document.getElementById('main-crud-table');

    let filtered = records;
    if (searchQuery) {
      filtered = filtered.filter(item => {
        return Object.values(item).some(v => String(v).toLowerCase().includes(searchQuery));
      });
    }

    const totalCount = filtered.length;
    const totalPages = pageSize === 'all' ? 1 : Math.max(1, Math.ceil(totalCount / pageSize));

    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1;

    const startIdx = pageSize === 'all' ? 0 : (currentPage - 1) * pageSize;
    const endIdx = pageSize === 'all' ? totalCount : Math.min(startIdx + pageSize, totalCount);
    const pageItems = filtered.slice(startIdx, endIdx);

    document.getElementById('view-count').textContent = `${records.length} Record${records.length === 1 ? '' : 's'}`;

    if (schema.length === 0 || (records.length === 0 && !searchQuery)) {
      table.innerHTML = `<tr><td colspan="6" class="text-center py-5 px-3 pms-text-xs fw-semibold pms-text-slate-400"><i class="fa-solid fa-inbox pms-text-3xl pms-mb-2-5 d-block pms-text-slate-300"></i>No records found. Click "+ Add Entry" to create one.</td></tr>`;
      document.getElementById('pagination-info').textContent = 'Showing 0 to 0 of 0 records';
      renderPaginationNav(1);
      return;
    }

    let thead = '<thead><tr class="pms-bg-slate-50-80 border-bottom pms-border-slate-200-80">';
    thead += '<th class="pms-w-12 px-3 pms-py-3 pms-text-xs fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">#</th>';
    schema.forEach(col => {
      let thClass = col.key === 'icon' ? 'w-20 ' : '';
      thead += `<th class="${thClass}px-3 pms-py-3 pms-text-xs fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">${col.label}</th>`;
    });
    thead += '<th class="pms-w-28 px-3 pms-py-3 pms-text-xs fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider text-end">Actions</th>';
    thead += '</tr></thead>';

    let tbody = '<tbody>';
    if (filtered.length === 0) {
      tbody += `<tr><td colspan="${schema.length + 2}" class="text-center pms-py-8 px-3 pms-text-xs fw-semibold pms-text-slate-400">No records match your search query "${searchQuery}".</td></tr>`;
    } else {
      pageItems.forEach((row, idx) => {
        const rowNumber = startIdx + idx + 1;
        tbody += '<tr class="border-bottom pms-border-slate-100 pms-hover-bg-slate-50-60 pms-transition-colors">';
        tbody += `<td class="px-3 pms-py-3 font-monospace pms-text-11px fw-bold pms-text-slate-400">${rowNumber}</td>`;
        schema.forEach(col => {
          let val = row[col.key] || '-';
          let formattedVal = val;
          if (col.key === 'status') {
            let isAct = (val === 'Active' || val === 'Online' || val === 'Available');
            formattedVal = isAct 
              ? `<span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200"><i class="fa-solid fa-circle-check pms-text-8px"></i>${val}</span>`
              : `<span class="d-inline-flex align-items-center gap-1 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-11px fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200">${val}</span>`;
          } else if (col.key === 'priority') {
            let isCrit = (val === 'Immediate' || val === 'High');
            formattedVal = isCrit
              ? `<span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold text-uppercase pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200">${val}</span>`
              : `<span class="d-inline-flex align-items-center px-2 pms-py-0-5 rounded-pill pms-text-10px fw-bold text-uppercase pms-bg-indigo-50 pms-text-indigo-700 border pms-border-indigo-200">${val}</span>`;
          } else if (col.key === 'icon') {
            formattedVal = `<div class="pms-w-8 pms-h-8 rounded-2 pms-bg-indigo-50 border pms-border-indigo-100 d-flex align-items-center justify-content-center pms-text-indigo-600 pms-text-sm"><i class="fa-solid ${val}"></i></div>`;
          }
          tbody += `<td class="px-3 pms-py-3 pms-text-xs fw-medium pms-text-slate-700">${formattedVal}</td>`;
        });
        tbody += `
          <td class="px-3 pms-py-3 text-end">
            <div class="d-inline-flex align-items-center gap-1 justify-content-end">
              <button type="button" class="pms-w-7 pms-h-7 rounded-2 d-flex align-items-center justify-content-center pms-text-slate-500 pms-hover-text-indigo-600 pms-hover-bg-indigo-50 pms-transition-all pms-cursor-pointer" onclick="openEditModal('${row.id}')" title="Edit Record"><i class="fa-solid fa-pen pms-text-xs"></i></button>
              <button type="button" class="pms-w-7 pms-h-7 rounded-2 d-flex align-items-center justify-content-center pms-text-slate-500 pms-hover-text-rose-600 pms-hover-bg-rose-50 pms-transition-all pms-cursor-pointer" onclick="deleteCrudItem('${row.id}')" title="Delete Record"><i class="fa-solid fa-trash pms-text-xs"></i></button>
            </div>
          </td>
        `;
        tbody += '</tr>';
      });
    }
    tbody += '</tbody>';

    table.innerHTML = thead + tbody;

    const infoEl = document.getElementById('pagination-info');
    if (totalCount === 0) {
      infoEl.textContent = 'Showing 0 to 0 of 0 records';
    } else {
      infoEl.innerHTML = `Showing <strong class="pms-text-slate-800">${startIdx + 1}</strong> to <strong class="pms-text-slate-800">${endIdx}</strong> of <strong class="pms-text-slate-800">${totalCount}</strong> records${totalCount !== records.length ? ' (filtered from ' + records.length + ' total)' : ''}`;
    }

    renderPaginationNav(totalPages);
  }

  function renderPaginationNav(totalPages) {
    const nav = document.getElementById('pagination-nav');
    if (!nav) return;

    if (totalPages <= 1) {
      nav.innerHTML = `
        <button class="pms-w-8 pms-h-8 rounded-2 d-flex align-items-center justify-content-center pms-text-xs fw-bold pms-transition-all pms-text-slate-400 pms-opacity-40 pms-cursor-not-allowed" disabled><i class="fa-solid fa-chevron-left"></i></button>
        <button class="pms-w-8 pms-h-8 rounded-2 d-flex align-items-center justify-content-center pms-text-xs fw-bold pms-transition-all pms-bg-indigo-600 text-white shadow-sm">1</button>
        <button class="pms-w-8 pms-h-8 rounded-2 d-flex align-items-center justify-content-center pms-text-xs fw-bold pms-transition-all pms-text-slate-400 pms-opacity-40 pms-cursor-not-allowed" disabled><i class="fa-solid fa-chevron-right"></i></button>
      `;
      return;
    }

    let html = '';
    html += `<button class="pms-w-8 pms-h-8 rounded-2 d-flex align-items-center justify-content-center pms-text-xs fw-bold pms-transition-all pms-text-slate-600 pms-hover-bg-slate-100 pms-disabled-opacity-40 pms-disabled-cursor-not-allowed pms-cursor-pointer" onclick="goToPage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''} title="Previous Page"><i class="fa-solid fa-chevron-left"></i></button>`;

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
        html += `<span class="pms-w-8 pms-h-8 d-flex align-items-center justify-content-center pms-text-xs fw-bold pms-text-slate-400">...</span>`;
      } else {
        const isActive = page === currentPage;
        const btnClass = isActive 
          ? 'pms-bg-indigo-600 text-white shadow-sm fw-bold' 
          : 'pms-text-slate-600 pms-hover-bg-slate-100 fw-bold';
        html += `<button class="pms-w-8 pms-h-8 rounded-2 d-flex align-items-center justify-content-center pms-text-xs pms-transition-all pms-cursor-pointer ${btnClass}" onclick="goToPage(${page})">${page}</button>`;
      }
    });

    html += `<button class="pms-w-8 pms-h-8 rounded-2 d-flex align-items-center justify-content-center pms-text-xs fw-bold pms-transition-all pms-text-slate-600 pms-hover-bg-slate-100 pms-disabled-opacity-40 pms-disabled-cursor-not-allowed pms-cursor-pointer" onclick="goToPage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''} title="Next Page"><i class="fa-solid fa-chevron-right"></i></button>`;

    nav.innerHTML = html;
  }

  function openCurrentAddModal() {
    const schema = entitySchemas[currentEntity] || [];
    document.getElementById('modal-title').textContent = `Add New ${currentEntityTitle}`;
    document.getElementById('crud-entity').value = currentEntity;
    document.getElementById('crud-id').value = '';

    let formHtml = '';
    schema.forEach(field => {
      formHtml += `<div>`;
      formHtml += `<label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">${field.label}</label>`;
      if (field.type === 'select') {
        formHtml += `<select id="f_${field.key}" class="w-100 pms-px-3 py-2 pms-text-xs fw-medium pms-text-slate-700 bg-white border pms-border-slate-200 rounded-3 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500">`;
        field.options.forEach(opt => {
          formHtml += `<option value="${opt}">${opt}</option>`;
        });
        formHtml += `</select>`;
      } else {
        formHtml += `<input type="${field.type || 'text'}" id="f_${field.key}" class="w-100 pms-px-3 py-2 pms-text-xs fw-medium pms-text-slate-700 bg-white border pms-border-slate-200 rounded-3 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500 pms-placeholder-text-slate-400" placeholder="${field.placeholder || ''}" required>`;
      }
      formHtml += `</div>`;
    });

    document.getElementById('modal-form-fields').innerHTML = formHtml;
    openModal('admin-crud-modal');
  }

  function openEditModal(id) {
    const record = (adminDB[currentEntity] || []).find(r => String(r.id) === String(id));
    if (!record) {
      console.warn('Record not found for id:', id);
      return;
    }

    const schema = entitySchemas[currentEntity] || [];
    document.getElementById('modal-title').textContent = `Edit ${currentEntityTitle}`;
    document.getElementById('crud-entity').value = currentEntity;
    document.getElementById('crud-id').value = record.id;

    let formHtml = '';
    schema.forEach(field => {
      formHtml += `<div>`;
      formHtml += `<label class="d-block pms-text-xs fw-bold pms-text-slate-700 pms-mb-1-5">${field.label}</label>`;
      if (field.type === 'select') {
        formHtml += `<select id="f_${field.key}" class="w-100 pms-px-3 py-2 pms-text-xs fw-medium pms-text-slate-700 bg-white border pms-border-slate-200 rounded-3 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500">`;
        field.options.forEach(opt => {
          const isSel = (String(record[field.key]) === String(opt)) ? 'selected' : '';
          formHtml += `<option value="${opt}" ${isSel}>${opt}</option>`;
        });
        formHtml += `</select>`;
      } else {
        const val = record[field.key] || '';
        formHtml += `<input type="${field.type || 'text'}" id="f_${field.key}" class="w-100 pms-px-3 py-2 pms-text-xs fw-medium pms-text-slate-700 bg-white border pms-border-slate-200 rounded-3 pms-focus-outline-none pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-focus-border-indigo-500" value="${val}" required>`;
      }
      formHtml += `</div>`;
    });

    document.getElementById('modal-form-fields').innerHTML = formHtml;
    openModal('admin-crud-modal');
  }

  function handleSaveCrud(e) {
    e.preventDefault();
    const entity = document.getElementById('crud-entity').value;
    const id = document.getElementById('crud-id').value;
    const schema = entitySchemas[entity] || [];
    const records = adminDB[entity] || [];

    const newRecord = { id: id || String(Date.now()) };
    schema.forEach(field => {
      const input = document.getElementById(`f_${field.key}`);
      if (input) {
        newRecord[field.key] = input.value;
      }
    });

    if (id) {
      const index = records.findIndex(r => String(r.id) === String(id));
      if (index !== -1) {
        records[index] = newRecord;
        if (window.PmsAlert) PmsAlert.toast(`Record updated successfully in ${currentEntityTitle}!`);
      }
    } else {
      records.unshift(newRecord);
      if (window.PmsAlert) PmsAlert.toast(`New record created in ${currentEntityTitle}!`);
    }

    closeModal('admin-crud-modal');
    renderCurrentTable();
  }

  function deleteCrudItem(id) {
    const records = adminDB[currentEntity] || [];
    const record = records.find(r => String(r.id) === String(id));
    if (!record) return;

    if (window.PmsAlert && PmsAlert.confirmDelete) {
      PmsAlert.confirmDelete(`Delete Entry?`, `Are you sure you want to delete this entry from ${currentEntityTitle}?`).then(result => {
        if (result.isConfirmed) {
          adminDB[currentEntity] = records.filter(r => String(r.id) !== String(id));
          PmsAlert.toast(`Record deleted from ${currentEntityTitle}.`);
          renderCurrentTable();
        }
      });
    } else {
      if (confirm(`Are you sure you want to delete this entry from ${currentEntityTitle}?`)) {
        adminDB[currentEntity] = records.filter(r => String(r.id) !== String(id));
        renderCurrentTable();
      }
    }
  }

  function exportCurrentTableCSV() {
    const records = adminDB[currentEntity] || [];
    const schema = entitySchemas[currentEntity] || [];
    if (records.length === 0) {
      if (window.PmsAlert) PmsAlert.toast('No records available to export.', 'info');
      return;
    }

    let csv = schema.map(c => `"${c.label}"`).join(',') + '\n';
    records.forEach(r => {
      csv += schema.map(c => `"${r[c.key] || ''}"`).join(',') + '\n';
    });

    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.setAttribute('href', url);
    a.setAttribute('download', `${currentEntity}_Master_Data.csv`);
    a.click();
    if (window.PmsAlert) PmsAlert.toast(`Exported ${currentEntityTitle} as CSV!`);
  }

  function exportDatabaseJSON() {
    const blob = new Blob([JSON.stringify(adminDB, null, 2)], { type: 'application/json' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.setAttribute('href', url);
    a.setAttribute('download', 'Hotel_Sagar_Sonnet_Administrator_Master_DB.json');
    a.click();
    if (window.PmsAlert) PmsAlert.toast('Master Database exported as JSON!');
  }

  function openModal(id) {
    const m = document.getElementById(id);
    if (m) {
      m.classList.remove('d-none');
      m.classList.add('d-flex');
    }
  }

  function closeModal(id) {
    const m = document.getElementById(id);
    if (m) {
      m.classList.add('d-none');
      m.classList.remove('d-flex');
    }
  }

  window.addEventListener('DOMContentLoaded', () => {
    renderCurrentTable();
  });
</script>
@endpush
