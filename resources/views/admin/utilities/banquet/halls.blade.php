@extends('admin.layouts.app')

@section('title', 'Banquet Halls Master - Admin')

@section('content')
<main class="flex-1 w-full p-4 sm:p-6 flex gap-6 pms-main-viewport">
  @include('admin.includes.sidebar')

  <div class="flex-1 min-w-0 flex flex-col gap-5 admin-content-area">
    <!-- Page Header -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-lg font-black text-slate-900 tracking-tight flex items-center gap-2.5 m-0">
          <span class="w-9 h-9 rounded-xl bg-amber-50 border border-amber-200/70 flex items-center justify-center text-amber-600 shadow-xs">
            <i class="fa-solid fa-champagne-glasses text-sm"></i>
          </span>
          <span>Banquet Halls Master</span>
        </h1>
        <p class="text-xs text-slate-500 font-medium mt-1 m-0">
          Create and manage banquet hall rooms, guest capacity, base prices, and availability status
        </p>
      </div>

      <button type="button" onclick="openHallModal()" class="inline-flex items-center gap-2 h-9 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs cursor-pointer transition-all">
        <i class="fa-solid fa-plus"></i> Add Banquet Hall
      </button>
    </div>

    <!-- Halls Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
      <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
        <div class="text-xs font-extrabold text-slate-700 uppercase tracking-wider">
          All Banquet Halls (<span id="hall-count">{{ $halls->count() }}</span>)
        </div>
        <div class="relative">
          <i class="fa-solid fa-search text-slate-400 text-xs absolute left-3 top-1/2 -translate-y-1/2"></i>
          <input type="text" id="hall-search" oninput="filterHallsTable(this.value)" placeholder="Search hall name..." class="h-8 pl-8 pr-3 text-xs rounded-lg border border-slate-200 bg-white focus:outline-none focus:border-indigo-500">
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
              <th class="py-3 px-3 w-14 text-center">#</th>
              <th class="py-3 px-3">Hall Name</th>
              <th class="py-3 px-3">Type / Location</th>
              <th class="py-3 px-3 text-right">Guest Capacity</th>
              <th class="py-3 px-3 text-right">Base Price (₹)</th>
              <th class="py-3 px-3 text-center">Status</th>
              <th class="py-3 px-3 text-right w-32">Actions</th>
            </tr>
          </thead>
          <tbody id="halls-tbody">
            @forelse($halls as $idx => $hall)
            <tr class="hall-row hover:bg-slate-50/70 transition-colors" data-name="{{ strtolower($hall->name) }}">
              <td class="py-3 px-3 text-center font-mono font-bold text-slate-400">{{ $idx + 1 }}</td>
              <td class="py-3 px-3 font-bold text-slate-900">
                <i class="fa-solid fa-building-columns text-amber-600 mr-1.5"></i>{{ $hall->name }}
                @if($hall->amenities)
                  <div class="text-[10px] font-normal text-slate-400 mt-0.5">{{ $hall->amenities }}</div>
                @endif
              </td>
              <td class="py-3 px-3 text-slate-600">
                <span class="font-semibold">{{ $hall->type ?? 'Banquet Hall' }}</span>
                @if($hall->location)
                  <div class="text-[10px] text-slate-400">{{ $hall->location }}</div>
                @endif
              </td>
              <td class="py-3 px-3 text-right font-mono font-bold text-slate-800">{{ number_format($hall->capacity_pax) }} Pax</td>
              <td class="py-3 px-3 text-right font-mono font-bold text-indigo-700">₹ {{ number_format((float)$hall->base_tariff, 2) }}</td>
              <td class="py-3 px-3 text-center">
                @if($hall->status === 'Occupied')
                  <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Occupied
                  </span>
                @elseif($hall->status === 'Maintenance')
                  <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Maintenance
                  </span>
                @else
                  <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Available
                  </span>
                @endif
              </td>
              <td class="py-3 px-3 text-right">
                <div class="inline-flex items-center justify-end gap-1">
                  <button type="button" onclick='openHallModal(@json($hall))' class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-100 flex items-center justify-center cursor-pointer" title="Edit Hall">
                    <i class="fa-solid fa-pen text-xs"></i>
                  </button>
                  <button type="button" onclick="deleteHall({{ $hall->id }}, @json($hall->name))" class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 flex items-center justify-center cursor-pointer" title="Delete Hall">
                    <i class="fa-solid fa-trash text-xs"></i>
                  </button>
                </div>
              </td>
            </tr>
            @empty
            <tr>
              <td colspan="7" class="py-10 text-center text-slate-400 font-medium">
                <i class="fa-solid fa-champagne-glasses text-2xl mb-2 block text-slate-300"></i>
                No banquet halls added yet. Click "+ Add Banquet Hall" to create one.
              </td>
            </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>

<!-- Add/Edit Banquet Hall Modal -->
<div id="hall-modal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" onclick="if(event.target===this) closeHallModal()">
  <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
    <div class="bg-slate-50 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
      <h3 class="text-sm font-extrabold text-slate-900 m-0 flex items-center gap-2">
        <i class="fa-solid fa-champagne-glasses text-amber-600"></i>
        <span id="hall-modal-title">Add Banquet Hall</span>
      </h3>
      <button type="button" onclick="closeHallModal()" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center cursor-pointer">&times;</button>
    </div>
    <form id="hall-form" onsubmit="saveHall(event)">
      <input type="hidden" id="hall-id">
      <div class="p-5 space-y-3.5 text-xs">
        <div>
          <label class="block font-bold text-slate-600 uppercase tracking-wider mb-1">Hall Name <span class="text-rose-500">*</span></label>
          <input type="text" id="hall-name" required placeholder="e.g. Crystal Ballroom, Royal Lawn" class="w-full h-9 px-3 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-500">
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-bold text-slate-600 uppercase tracking-wider mb-1">Guest Capacity <span class="text-rose-500">*</span></label>
            <input type="number" id="hall-capacity" min="1" required placeholder="e.g. 200" class="w-full h-9 px-3 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-500">
          </div>
          <div>
            <label class="block font-bold text-slate-600 uppercase tracking-wider mb-1">Base Price (₹) <span class="text-rose-500">*</span></label>
            <input type="number" id="hall-price" min="0" step="0.01" required placeholder="e.g. 25000" class="w-full h-9 px-3 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-500">
          </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block font-bold text-slate-600 uppercase tracking-wider mb-1">Hall Type</label>
            <input type="text" id="hall-type" placeholder="Ballroom / Lawn / Conference" class="w-full h-9 px-3 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-500">
          </div>
          <div>
            <label class="block font-bold text-slate-600 uppercase tracking-wider mb-1">Status</label>
            <select id="hall-status" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500">
              <option value="Available">Available</option>
              <option value="Occupied">Occupied</option>
              <option value="Maintenance">Maintenance</option>
            </select>
          </div>
        </div>
        <div>
          <label class="block font-bold text-slate-600 uppercase tracking-wider mb-1">Location / Floor</label>
          <input type="text" id="hall-location" placeholder="e.g. Ground Floor, Main Wing" class="w-full h-9 px-3 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-500">
        </div>
        <div>
          <label class="block font-bold text-slate-600 uppercase tracking-wider mb-1">Amenities / Notes</label>
          <input type="text" id="hall-amenities" placeholder="e.g. AC, Stage, Sound System, Projector" class="w-full h-9 px-3 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-500">
        </div>
      </div>
      <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
        <button type="button" onclick="closeHallModal()" class="h-9 px-4 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-bold cursor-pointer">Cancel</button>
        <button type="submit" class="h-9 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">Save Hall</button>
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
      tr.classList.toggle('hidden', val && !(tr.dataset.name || '').includes(val));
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
    document.getElementById('hall-modal').classList.remove('hidden');
  }

  function closeHallModal() {
    document.getElementById('hall-modal').classList.add('hidden');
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
