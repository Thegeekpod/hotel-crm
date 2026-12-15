@extends('admin.layouts.app')

@section('title', 'Banquet Halls Master - Hotel Sagar Sonnet PMS')

@section('content')
<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-6">

  <!-- Page Header -->
  <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm pms-p-5 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
    <div class="d-flex align-items-center pms-gap-3">
      <span class="pms-w-2-5 pms-h-2-5 rounded-pill pms-bg-emerald-500 pms-ring-4 pms-ring-emerald-50"></span>
      <div>
        <h1 class="pms-text-base fw-bold pms-text-slate-900 pms-tracking-tight m-0">Administrator • Master Data Management</h1>
        <p class="pms-text-xs pms-text-slate-500 fw-medium m-0">Configure and manage live banquet hall rooms, guest capacity, and pricing.</p>
      </div>
    </div>
    <div>
      <button type="button" onclick="openHallModal()" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer border-0">
        <i class="fa-solid fa-plus"></i> Add Banquet Hall
      </button>
    </div>
  </div>

  <div class="bs-grid pms-grid-cols-1 pms-lg-grid-cols-280px_1fr gap-4 align-items-start">
    @include('admin.includes.sidebar')

    <section class="pms-min-w-0 admin-content-area">
      <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm overflow-hidden">

        <!-- Card Header -->
        <div class="pms-p-5 border-bottom pms-border-slate-200-80 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between pms-gap-3">
          <div>
            <div class="d-flex align-items-center pms-gap-2-5">
              <h2 class="pms-text-sm fw-bold pms-text-slate-900 pms-tracking-tight m-0">Banquet Halls</h2>
              <span class="pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200-80" id="hall-count">{{ $halls->count() }} Records</span>
            </div>
            <p class="pms-text-xs pms-text-slate-500 fw-medium pms-mt-0-5 m-0">
              Manage hall names, guest capacity, base tariffs, and live occupancy status.
            </p>
          </div>
          <button type="button" onclick="openHallModal()" class="d-inline-flex align-items-center pms-gap-1-5 pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 pms-transition-all shadow-sm pms-cursor-pointer flex-shrink-0 border-0">
            <i class="fa-solid fa-plus"></i> Add Entry
          </button>
        </div>

        <!-- Toolbar -->
        <div class="p-3 pms-bg-slate-50-70 border-bottom pms-border-slate-200-80 d-flex flex-wrap align-items-center justify-content-between pms-gap-3">
          <div class="position-relative pms-flex-1 pms-max-w-sm">
            <i class="fa-solid fa-magnifying-glass position-absolute pms-left-3 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-400 pms-text-xs"></i>
            <input type="text" id="hall-search" oninput="filterHallsTable(this.value)" class="pms-h-9-5 pms-pl-8 pms-pr-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100" placeholder="Search hall name...">
          </div>
          <div class="pms-text-xs fw-semibold pms-text-slate-500">{{ $halls->count() }} Total Hall(s)</div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
          <table class="w-100 text-start pms-border-collapse pms-text-xs" id="crud-table">
            <thead>
              <tr class="pms-bg-slate-50-80 border-bottom pms-border-slate-200-80 pms-text-11px fw-bold pms-text-slate-500 text-uppercase pms-tracking-wider">
                <th class="py-3 px-3 text-center" style="width:55px;">#</th>
                <th class="py-3 px-3">Hall Name</th>
                <th class="py-3 px-3">Type / Location</th>
                <th class="py-3 px-3 text-end">Guest Capacity</th>
                <th class="py-3 px-3 text-end">Base Price (₹)</th>
                <th class="py-3 px-3 text-center">Status</th>
                <th class="py-3 px-3 text-end" style="width:110px;">Actions</th>
              </tr>
            </thead>
            <tbody id="halls-tbody" class="pms-divide-y pms-divide-slate-100">
              @forelse($halls as $idx => $hall)
                <tr class="hall-row pms-hover-bg-slate-50-60 pms-transition-colors" data-name="{{ strtolower($hall->name) }}">
                  <td class="py-3 px-3 text-center font-monospace fw-bold pms-text-slate-400 pms-text-xs">{{ $idx + 1 }}</td>
                  <td class="py-3 px-3 fw-bold pms-text-slate-900">
                    <i class="fa-solid fa-building-columns pms-text-amber-600 pms-text-xs me-1"></i>{{ $hall->name }}
                    @if($hall->amenities)
                      <div class="fw-normal pms-text-slate-400 pms-text-10px">{{ $hall->amenities }}</div>
                    @endif
                  </td>
                  <td class="py-3 px-3 pms-text-slate-600">
                    <span class="fw-semibold">{{ $hall->type ?? 'Banquet Hall' }}</span>
                    @if($hall->location)
                      <div class="pms-text-slate-400 pms-text-10px">{{ $hall->location }}</div>
                    @endif
                  </td>
                  <td class="py-3 px-3 text-end font-monospace fw-bold pms-text-slate-800">{{ number_format($hall->capacity_pax) }} Pax</td>
                  <td class="py-3 px-3 text-end font-monospace fw-bold pms-text-indigo-700">₹ {{ number_format((float)$hall->base_tariff, 2) }}</td>
                  <td class="py-3 px-3 text-center">
                    @if($hall->status === 'Occupied')
                      <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-rose-50 pms-text-rose-700 border pms-border-rose-200-80">
                        <span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-rose-500"></span> Occupied
                      </span>
                    @elseif($hall->status === 'Maintenance')
                      <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200-80">
                        <span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-amber-500"></span> Maintenance
                      </span>
                    @else
                      <span class="d-inline-flex align-items-center pms-gap-1-5 pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-emerald-50 pms-text-emerald-700 border pms-border-emerald-200-80">
                        <span class="pms-w-1-5 pms-h-1-5 rounded-pill pms-bg-emerald-500"></span> Available
                      </span>
                    @endif
                  </td>
                  <td class="py-3 px-3 text-end">
                    <div class="d-inline-flex align-items-center justify-content-end gap-1">
                      <button type="button" onclick='openHallModal(@json($hall))' class="pms-w-7 pms-h-7 rounded-3 pms-bg-indigo-50 pms-text-indigo-600 pms-hover-bg-indigo-100 pms-transition-colors d-flex align-items-center justify-content-center pms-cursor-pointer border-0" title="Edit Hall"><i class="fa-solid fa-pen pms-text-xs"></i></button>
                      <button type="button" onclick="deleteHall({{ $hall->id }}, @json($hall->name))" class="pms-w-7 pms-h-7 rounded-3 pms-bg-rose-50 pms-text-rose-600 pms-hover-bg-rose-100 pms-transition-colors d-flex align-items-center justify-content-center pms-cursor-pointer border-0" title="Delete Hall"><i class="fa-solid fa-trash pms-text-xs"></i></button>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="py-5 text-center pms-text-slate-400 fw-medium">
                    No banquet halls added yet. Click <strong>"+ Add Entry"</strong> to create one.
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

<!-- Modal (Exact category.blade.php style) -->
<div class="position-fixed pms-inset-0 pms-z-50 pms-bg-slate-900-60 pms-backdrop-blur-xs d-flex align-items-center justify-content-center p-3 d-none" id="hall-modal" onclick="if(event.target===this) closeHallModal()">
  <div class="bg-white w-100 pms-max-w-md rounded-4 shadow-lg border pms-border-slate-200 overflow-hidden d-flex flex-column">
    <div class="pms-bg-slate-50-80 px-4 py-3 border-bottom pms-border-slate-200-80 d-flex align-items-center justify-content-between">
      <h3 class="pms-text-sm fw-bolder pms-text-slate-900 d-flex align-items-center gap-2 m-0">
        <i class="fa-solid fa-champagne-glasses pms-text-indigo-600"></i> <span id="hall-modal-title">Add Banquet Hall</span>
      </h3>
      <button type="button" class="pms-w-7 pms-h-7 rounded-3 pms-bg-slate-100 pms-hover-bg-slate-200 pms-text-slate-600 d-flex align-items-center justify-content-center pms-text-base pms-cursor-pointer border-0" onclick="closeHallModal()">&times;</button>
    </div>
    <form id="hall-form" onsubmit="saveHall(event)">
      <input type="hidden" id="hall-id">
      <div class="p-4 d-flex flex-column gap-3">
        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Hall Name <span class="pms-text-rose-500">*</span></label>
          <input type="text" id="hall-name" required placeholder="e.g. Crystal Ballroom, Royal Lawn" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100">
        </div>
        <div class="bs-grid pms-grid-cols-2 pms-gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Guest Capacity <span class="pms-text-rose-500">*</span></label>
            <input type="number" id="hall-capacity" min="1" required placeholder="e.g. 200" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100">
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Base Price (₹) <span class="pms-text-rose-500">*</span></label>
            <input type="number" id="hall-price" min="0" step="0.01" required placeholder="e.g. 25000" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100">
          </div>
        </div>
        <div class="bs-grid pms-grid-cols-2 pms-gap-3">
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Hall Type</label>
            <input type="text" id="hall-type" placeholder="Ballroom / Lawn" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100">
          </div>
          <div>
            <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Status</label>
            <select id="hall-status" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100 pms-cursor-pointer">
              <option value="Available">Available</option>
              <option value="Occupied">Occupied</option>
              <option value="Maintenance">Maintenance</option>
            </select>
          </div>
        </div>
        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Location / Floor</label>
          <input type="text" id="hall-location" placeholder="e.g. Ground Floor, Main Wing" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100">
        </div>
        <div>
          <label class="d-block pms-text-xs fw-bold pms-text-slate-600 text-uppercase pms-tracking-wider mb-1">Amenities / Notes</label>
          <input type="text" id="hall-amenities" placeholder="e.g. AC, Stage, Sound System" class="pms-h-9-5 px-3 pms-text-xs fw-medium rounded-3 border pms-border-slate-200 bg-white pms-focus-outline-none pms-focus-border-indigo-500 w-100">
        </div>
      </div>
      <div class="px-4 py-3 pms-bg-slate-50-80 border-top pms-border-slate-200-80 d-flex align-items-center justify-content-end gap-2">
        <button type="button" class="d-inline-flex align-items-center pms-h-9 px-3 pms-text-xs fw-bold pms-text-slate-700 bg-white pms-hover-bg-slate-50 border pms-border-slate-200-80 rounded-3 shadow-sm pms-cursor-pointer" onclick="closeHallModal()">Cancel</button>
        <button type="submit" class="d-inline-flex align-items-center pms-h-9 px-3 pms-text-xs fw-bold text-white pms-bg-indigo-600 pms-hover-bg-indigo-700 rounded-3 shadow-sm pms-cursor-pointer border-0">Save Hall</button>
      </div>
    </form>
  </div>
</div>

@push('scripts')
<script>
  const HALLS_BASE_URL = @json(url('admin/utilities/banquet-halls'));
  const CSRF_TOKEN = @json(csrf_token());

  function filterHallsTable(q) {
    const val = (q || '').trim().toLowerCase();
    document.querySelectorAll('.hall-row').forEach(tr => {
      tr.classList.toggle('d-none', Boolean(val && !(tr.dataset.name || '').includes(val)));
    });
  }

  function openHallModal(hall = null) {
    document.getElementById('hall-id').value = hall ? hall.id : '';
    document.getElementById('hall-name').value = hall ? (hall.name || '') : '';
    document.getElementById('hall-capacity').value = hall ? (hall.capacity_pax || '') : '';
    document.getElementById('hall-price').value = hall ? (hall.base_tariff || '') : '';
    document.getElementById('hall-type').value = hall ? (hall.type || 'Banquet Hall') : 'Banquet Hall';
    document.getElementById('hall-status').value = hall ? (hall.status || 'Available') : 'Available';
    document.getElementById('hall-location').value = hall ? (hall.location || '') : '';
    document.getElementById('hall-amenities').value = hall ? (hall.amenities || '') : '';
    document.getElementById('hall-modal-title').textContent = hall ? 'Edit Banquet Hall' : 'Add Banquet Hall';
    document.getElementById('hall-modal').classList.remove('d-none');
  }

  function closeHallModal() {
    document.getElementById('hall-modal').classList.add('d-none');
  }

  async function saveHall(e) {
    e.preventDefault();
    const id = document.getElementById('hall-id').value;
    const payload = {
      name: document.getElementById('hall-name').value.trim(),
      capacity_pax: document.getElementById('hall-capacity').value,
      base_tariff: document.getElementById('hall-price').value,
      type: document.getElementById('hall-type').value.trim() || 'Banquet Hall',
      status: document.getElementById('hall-status').value,
      location: document.getElementById('hall-location').value.trim(),
      amenities: document.getElementById('hall-amenities').value.trim(),
    };

    const url = id ? `${HALLS_BASE_URL}/${id}` : HALLS_BASE_URL;
    const method = id ? 'PUT' : 'POST';

    try {
      const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
        body: JSON.stringify(payload),
      });
      const json = await res.json();
      if (!res.ok || !json.success) {
        const errMsg = json.message || (json.errors ? Object.values(json.errors).flat().join('\n') : 'Failed to save hall.');
        Swal.fire('Error', errMsg, 'error');
        return;
      }
      Swal.fire({ icon: 'success', title: json.message, timer: 1200, showConfirmButton: false })
        .then(() => window.location.reload());
    } catch (err) {
      Swal.fire('Error', 'Network error while saving hall.', 'error');
    }
  }

  async function deleteHall(id, name) {
    const confirmRes = await Swal.fire({
      title: `Delete "${name}"?`,
      text: 'This banquet hall will be permanently removed.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#e11d48',
      confirmButtonText: 'Yes, Delete',
    });
    if (!confirmRes.isConfirmed) return;

    try {
      const res = await fetch(`${HALLS_BASE_URL}/${id}`, {
        method: 'DELETE',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
      });
      const json = await res.json();
      if (!res.ok || !json.success) {
        Swal.fire('Error', json.message || 'Cannot delete hall.', 'error');
        return;
      }
      Swal.fire({ icon: 'success', title: json.message, timer: 1000, showConfirmButton: false })
        .then(() => window.location.reload());
    } catch (err) {
      Swal.fire('Error', 'Network error while deleting hall.', 'error');
    }
  }
</script>
@endpush
@endsection
