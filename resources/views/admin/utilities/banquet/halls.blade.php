@extends('admin.layouts.app')

@section('title', 'Banquet Halls Master - Hotel Sagar Sonnet PMS')

@section('content')
<main class="pms-flex-1 p-3 pms-lg-p-6 pms-space-y-6">

  <!-- Page Header -->
  <div class="bg-white rounded-4 border pms-border-slate-200-80 shadow-sm pms-p-5 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
    <div class="d-flex align-items-center pms-gap-3">
      <span class="pms-w-2-5 pms-h-2-5 rounded-pill pms-bg-emerald-500 pms-ring-4 pms-ring-emerald-50"></span>
      <div>
        <h1 class="pms-text-base fw-bold pms-text-slate-900 pms-tracking-tight mb-0">Administrator • Banquet Halls Master</h1>
        <p class="pms-text-xs pms-text-slate-500 fw-medium mb-0">Create and manage banquet hall rooms, guest capacity, base prices, and availability.</p>
      </div>
    </div>
    <div>
      <button type="button" onclick="openHallModal()" class="btn btn-primary btn-sm fw-bold">
        <i class="fa-solid fa-plus me-1"></i> Add Banquet Hall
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
              <h2 class="pms-text-sm fw-bold pms-text-slate-900 pms-tracking-tight mb-0">Banquet Halls</h2>
              <span class="pms-px-2-5 pms-py-0-5 rounded-pill pms-text-xs fw-bold pms-bg-amber-50 pms-text-amber-700 border pms-border-amber-200-80" id="hall-count">{{ $halls->count() }} Records</span>
            </div>
            <p class="pms-text-xs pms-text-slate-500 fw-medium pms-mt-0-5 mb-0">
              Manage hall names, capacity, base prices, and live occupied status.
            </p>
          </div>
          <div class="d-flex align-items-center gap-2">
            <input type="text" id="hall-search" oninput="filterHallsTable(this.value)" placeholder="Search hall name..." class="form-control form-control-sm" style="width:210px;">
            <button type="button" onclick="openHallModal()" class="btn btn-primary btn-sm fw-bold text-nowrap">
              <i class="fa-solid fa-plus me-1"></i> Add Entry
            </button>
          </div>
        </div>

        <!-- Table -->
        <div class="table-responsive">
          <table class="w-100 text-start pms-border-collapse pms-text-xs mb-0">
            <thead>
              <tr class="pms-bg-slate-50-80 pms-text-11px fw-bold pms-text-slate-500 text-uppercase">
                <th class="py-2.5 px-3 text-center" style="width:55px;">#</th>
                <th class="py-2.5 px-3">Hall Name</th>
                <th class="py-2.5 px-3">Type / Location</th>
                <th class="py-2.5 px-3 text-end">Guest Capacity</th>
                <th class="py-2.5 px-3 text-end">Base Price (₹)</th>
                <th class="py-2.5 px-3 text-center">Status</th>
                <th class="py-2.5 px-3 text-end" style="width:110px;">Actions</th>
              </tr>
            </thead>
            <tbody id="halls-tbody">
              @forelse($halls as $idx => $hall)
                <tr class="hall-row" data-name="{{ strtolower($hall->name) }}">
                  <td class="py-2.5 px-3 text-center font-monospace fw-bold text-muted">{{ $idx + 1 }}</td>
                  <td class="py-2.5 px-3 fw-bold text-dark">
                    <i class="fa-solid fa-building-columns text-warning me-1"></i>{{ $hall->name }}
                    @if($hall->amenities)
                      <div class="fw-normal text-muted" style="font-size:10px;">{{ $hall->amenities }}</div>
                    @endif
                  </td>
                  <td class="py-2.5 px-3 text-secondary">
                    <span class="fw-semibold">{{ $hall->type ?? 'Banquet Hall' }}</span>
                    @if($hall->location)
                      <div class="text-muted" style="font-size:10px;">{{ $hall->location }}</div>
                    @endif
                  </td>
                  <td class="py-2.5 px-3 text-end font-monospace fw-bold">{{ number_format($hall->capacity_pax) }} Pax</td>
                  <td class="py-2.5 px-3 text-end font-monospace fw-bold text-primary">₹ {{ number_format((float)$hall->base_tariff, 2) }}</td>
                  <td class="py-2.5 px-3 text-center">
                    @if($hall->status === 'Occupied')
                      <span class="badge text-bg-danger">Occupied</span>
                    @elseif($hall->status === 'Maintenance')
                      <span class="badge text-bg-warning">Maintenance</span>
                    @else
                      <span class="badge text-bg-success">Available</span>
                    @endif
                  </td>
                  <td class="py-2.5 px-3 text-end">
                    <div class="btn-group btn-group-sm">
                      <button type="button" onclick='openHallModal(@json($hall))' class="btn btn-outline-primary" title="Edit Hall"><i class="fa-solid fa-pen"></i></button>
                      <button type="button" onclick="deleteHall({{ $hall->id }}, @json($hall->name))" class="btn btn-outline-danger" title="Delete Hall"><i class="fa-solid fa-trash"></i></button>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="py-4 text-center text-muted">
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

<!-- Add/Edit Banquet Hall Modal -->
<div id="hall-modal" class="d-none position-fixed top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center p-3" style="z-index:1055;background:rgba(15,23,42,0.55);" onclick="if(event.target===this) closeHallModal()">
  <div class="card border shadow-lg rounded-4 w-100 overflow-hidden" style="max-width:480px;">
    <div class="card-header bg-light py-3 px-4 d-flex align-items-center justify-content-between">
      <h5 class="mb-0 fs-6 fw-bold text-dark">
        <i class="fa-solid fa-champagne-glasses text-warning me-1"></i>
        <span id="hall-modal-title">Add Banquet Hall</span>
      </h5>
      <button type="button" class="btn-close" onclick="closeHallModal()"></button>
    </div>
    <form id="hall-form" onsubmit="saveHall(event)" class="card-body p-4 d-flex flex-column gap-3">
      <input type="hidden" id="hall-id">
      <div>
        <label class="form-label small fw-bold mb-1">Hall Name <span class="text-danger">*</span></label>
        <input type="text" id="hall-name" required placeholder="e.g. Crystal Ballroom, Royal Lawn" class="form-control form-control-sm">
      </div>
      <div class="row g-2">
        <div class="col-6">
          <label class="form-label small fw-bold mb-1">Guest Capacity <span class="text-danger">*</span></label>
          <input type="number" id="hall-capacity" min="1" required placeholder="e.g. 200" class="form-control form-control-sm">
        </div>
        <div class="col-6">
          <label class="form-label small fw-bold mb-1">Base Price (₹) <span class="text-danger">*</span></label>
          <input type="number" id="hall-price" min="0" step="0.01" required placeholder="e.g. 25000" class="form-control form-control-sm">
        </div>
      </div>
      <div class="row g-2">
        <div class="col-6">
          <label class="form-label small fw-bold mb-1">Hall Type</label>
          <input type="text" id="hall-type" placeholder="Ballroom / Lawn" class="form-control form-control-sm">
        </div>
        <div class="col-6">
          <label class="form-label small fw-bold mb-1">Status</label>
          <select id="hall-status" class="form-select form-select-sm">
            <option value="Available">Available</option>
            <option value="Occupied">Occupied</option>
            <option value="Maintenance">Maintenance</option>
          </select>
        </div>
      </div>
      <div>
        <label class="form-label small fw-bold mb-1">Location / Floor</label>
        <input type="text" id="hall-location" placeholder="e.g. Ground Floor, Main Wing" class="form-control form-control-sm">
      </div>
      <div>
        <label class="form-label small fw-bold mb-1">Amenities / Notes</label>
        <input type="text" id="hall-amenities" placeholder="e.g. AC, Stage, Sound System" class="form-control form-control-sm">
      </div>
      <div class="d-flex justify-content-end gap-2 pt-2 border-top mt-1">
        <button type="button" onclick="closeHallModal()" class="btn btn-outline-secondary btn-sm fw-semibold">Cancel</button>
        <button type="submit" class="btn btn-primary btn-sm fw-bold">Save Hall</button>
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
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN,
        },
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
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN,
        },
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
