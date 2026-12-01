@extends('admin.layouts.app')

@section('title', 'Privilege Manage - Hotel Sagar Sonnet PMS')

@section('content')
<main class="flex-1 p-4 lg:p-6 space-y-6">
  <!-- Page Header -->
  <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div class="flex items-center gap-3">
      <div class="w-2.5 h-8 bg-indigo-600 rounded-full"></div>
      <div>
        <h1 class="text-xl lg:text-2xl font-black text-slate-800 tracking-tight">Administrator • Master Data Management</h1>
        <p class="text-xs lg:text-sm text-slate-500 font-medium">Manage privilege club cards, guest privilege numbers, room discounts, and restaurant food discounts.</p>
      </div>
    </div>
    <div class="flex items-center gap-2.5">
      <button type="button" onclick="exportDataCSV()" class="h-9.5 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-xs hover:border-slate-300 transition-all flex items-center gap-2 cursor-pointer">
        <i class="fa-solid fa-file-csv text-slate-500"></i> Export CSV
      </button>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-[280px_1fr] gap-6 items-start">
    @include('admin.includes.sidebar')

    <section class="min-w-0 space-y-6">
      <div id="crud-view-container" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        
        <!-- Header Card -->
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-slate-50/50">
          <div>
            <div class="flex items-center gap-2.5">
              <h2 class="text-base font-bold text-slate-800 tracking-tight">Privilege Members Directory</h2>
              <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/60" id="view-count">{{ count($items) }} Members</span>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">Assign unique privilege numbers to verified past guests with dedicated room and food discount privileges.</p>
          </div>
          <button type="button" class="h-9.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs shadow-indigo-200 transition-all flex items-center gap-2 self-start sm:self-auto cursor-pointer" onclick="openAddModal()">
            <i class="fa-solid fa-plus text-xs"></i> Add Privilege Card
          </button>
        </div>

        <!-- Toolbar -->
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white">
          <div class="flex flex-wrap items-center gap-2.5 flex-1 max-w-xl">
            <div class="relative flex-1 min-w-[200px]">
              <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
              <input type="text" id="table-search" class="w-full h-9.5 pl-9 pr-3.5 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all" placeholder="Search privilege #, guest name, phone..." value="{{ request('search') }}" oninput="handleSearch(this.value)">
            </div>
            <select id="status-filter" class="h-9.5 px-3 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all cursor-pointer" onchange="handleStatusFilter(this.value)">
              <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>All Statuses</option>
              <option value="Active" {{ request('status') === 'Active' ? 'selected' : '' }}>Active</option>
              <option value="Inactive" {{ request('status') === 'Inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
          </div>
          <div class="flex items-center gap-2">
            <button type="button" class="h-9.5 px-3.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition-all hidden items-center gap-2 cursor-pointer" id="btn-bulk-delete" onclick="handleBulkDelete()">
              <i class="fa-solid fa-trash-can text-xs"></i> Delete Selected (<span id="bulk-selected-count">0</span>)
            </button>
            <button type="button" class="h-9.5 px-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all flex items-center gap-2 cursor-pointer" onclick="exportDataCSV()">
              <i class="fa-solid fa-file-csv text-slate-500 text-xs"></i> Export
            </button>
            <button type="button" class="h-9.5 px-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all flex items-center gap-2 cursor-pointer" onclick="loadTableData()">
              <i class="fa-solid fa-rotate text-slate-500 text-xs"></i> Refresh
            </button>
          </div>
        </div>

        <!-- Responsive Table -->
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse" id="crud-table">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-black uppercase tracking-wider text-slate-500">
                <th class="w-10 px-4 py-3.5 text-center">
                  <input type="checkbox" id="select-all-check" onchange="toggleSelectAll(this)" class="cursor-pointer w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                </th>
                <th class="w-12 px-3 py-3.5 text-slate-400 font-mono">#</th>
                <th class="px-4 py-3.5">Privilege Number</th>
                <th class="px-4 py-3.5">Guest Name</th>
                <th class="px-4 py-3.5">Guest Phone</th>
                <th class="px-4 py-3.5">Room Discount</th>
                <th class="px-4 py-3.5">Food Discount</th>
                <th class="px-4 py-3.5">Status</th>
                <th class="px-4 py-3.5 text-right w-28">Actions</th>
              </tr>
            </thead>
            <tbody id="table-body" class="divide-y divide-slate-100 text-xs font-medium text-slate-700">
              @forelse($items as $idx => $item)
              <tr class="hover:bg-slate-50/70 transition-colors" data-id="{{ $item->id }}">
                <td class="px-4 py-3 text-center">
                  <input type="checkbox" class="row-select-check cursor-pointer w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300" value="{{ $item->id }}" onchange="handleRowSelect(this, '{{ $item->id }}')">
                </td>
                <td class="px-3 py-3 font-mono font-bold text-slate-400 text-[11px]">{{ $idx + 1 }}</td>
                <td class="px-4 py-3 font-mono font-black text-indigo-700">
                  <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-md bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                      <i class="fa-solid fa-id-card-clip text-xs"></i>
                    </span>
                    <span>{{ $item->privilege_number }}</span>
                  </div>
                </td>
                <td class="px-4 py-3 font-bold text-slate-800">
                  {{ $item->guest_name }}
                  @if($item->guest_id)
                    <span class="ml-1 text-[9px] font-bold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Verified</span>
                  @endif
                </td>
                <td class="px-4 py-3 font-mono text-slate-600">
                  {{ $item->guest_phone ?: 'N/A' }}
                </td>
                <td class="px-4 py-3 font-semibold text-slate-800">
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">
                    <i class="fa-solid fa-tag text-[9px]"></i> {{ $item->formatted_room_discount }}
                  </span>
                </td>
                <td class="px-4 py-3 font-semibold text-slate-800">
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200/80">
                    <i class="fa-solid fa-utensils text-[9px]"></i> {{ $item->formatted_food_discount }}
                  </span>
                </td>
                <td class="px-4 py-3">
                  @if($item->status === 'Active')
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">Active</span>
                  @else
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200">Inactive</span>
                  @endif
                </td>
                <td class="px-4 py-3 text-right whitespace-nowrap">
                  <div class="flex items-center justify-end gap-1.5">
                    <button type="button" class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-indigo-50 text-slate-600 hover:text-indigo-600 flex items-center justify-center transition-colors cursor-pointer" title="Edit" onclick="openEditModal({{ json_encode($item) }})">
                      <i class="fa-solid fa-pen-to-square text-xs"></i>
                    </button>
                    <button type="button" class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-rose-50 text-slate-600 hover:text-rose-600 flex items-center justify-center transition-colors cursor-pointer" title="Delete" onclick="deleteItem('{{ $item->id }}')">
                      <i class="fa-solid fa-trash-can text-xs"></i>
                    </button>
                  </div>
                </td>
              </tr>
              @empty
              <tr>
                <td colspan="9" class="px-4 py-12 text-center text-slate-400">
                  <div class="flex flex-col items-center justify-center gap-2">
                    <i class="fa-solid fa-id-card-clip text-3xl text-slate-300"></i>
                    <p class="text-xs font-semibold">No privilege members found.</p>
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
<div id="crud-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4 overflow-y-auto hidden">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden my-6 animate-in fade-in zoom-in-95 duration-150">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-600 flex items-center justify-center shrink-0">
          <i class="fa-solid fa-id-card-clip text-base"></i>
        </div>
        <div>
          <h3 class="text-sm font-black text-slate-800" id="modal-title">Add Privilege Card</h3>
          <p class="text-xs text-slate-500">Assign a unique privilege card with room & food discounts</p>
        </div>
      </div>
      <button type="button" onclick="closeCrudModal()" class="w-8 h-8 rounded-xl bg-white border border-slate-200 text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition-all cursor-pointer">
        <i class="fa-solid fa-xmark text-xs"></i>
      </button>
    </div>

    <form id="crud-form" onsubmit="handleFormSubmit(event)" class="p-6 space-y-4">
      <input type="hidden" id="form-id" name="id">
      <input type="hidden" id="form-guest-id" name="guest_id">

      <!-- Guest Search & Selection (Must be existing guest) -->
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
          <span>Select Existing Guest <span class="text-rose-500">*</span></span>
          <span class="text-[10px] font-semibold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-full">CRM Verified Guest</span>
        </label>
        
        <div class="relative">
          <input type="text" id="guest-search-input" class="w-full h-10 pl-3.5 pr-10 text-xs rounded-xl border border-slate-200 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 font-medium transition-all" placeholder="Search by guest name, mobile number, or email..." oninput="handleGuestSearch(this.value)" autocomplete="off">
          <i class="fa-solid fa-magnifying-glass absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
        </div>

        <!-- Live Search Results Dropdown -->
        <div id="guest-search-results" class="hidden mt-1.5 max-h-48 overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl divide-y divide-slate-100 z-30"></div>

        <!-- Quick Select from Recent Guests -->
        <div class="mt-2.5" id="guest-quick-select-wrap">
          <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Or choose from recent guests:</label>
          <select id="quick-guest-select" onchange="onQuickGuestSelect(this)" class="w-full h-9 px-3 text-xs rounded-xl border border-slate-200 bg-slate-50 text-slate-700 font-medium cursor-pointer focus:bg-white focus:outline-none focus:border-indigo-500 transition-all">
            <option value="">-- Choose Past Guest from CRM --</option>
            @foreach($recentGuests as $rg)
              <option value="{{ $rg->id }}" data-name="{{ $rg->guest_name }}" data-phone="{{ $rg->mobile }}">{{ $rg->guest_name }} ({{ $rg->mobile ?: 'No Phone Registered' }})</option>
            @endforeach
          </select>
        </div>

        <!-- Selected Guest Confirmation Pill -->
        <div id="selected-guest-display" class="hidden mt-2.5 p-3 rounded-xl bg-emerald-50/80 border border-emerald-200 flex items-center justify-between">
          <div class="flex items-center gap-2.5">
            <span class="w-7 h-7 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-xs shadow-2xs"><i class="fa-solid fa-check"></i></span>
            <div>
              <div class="text-xs font-black text-emerald-900" id="selected-guest-name">Guest Name</div>
              <div class="text-[11px] font-mono text-emerald-700" id="selected-guest-phone">+91 0000000000</div>
            </div>
          </div>
          <button type="button" onclick="clearSelectedGuest()" class="text-xs text-emerald-800 hover:text-emerald-950 font-black underline cursor-pointer px-2 py-1 rounded hover:bg-emerald-100/60 transition-colors">Change</button>
        </div>
      </div>

      <!-- Editable Guest Name & Phone fields -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <div>
          <label for="form-guest-name" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
            <span>Guest Name <span class="text-rose-500">*</span></span>
            <span class="text-[9.5px] font-semibold text-slate-400 lowercase">(editable)</span>
          </label>
          <div class="relative">
            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"><i class="fa-regular fa-user text-[11px]"></i></span>
            <input type="text" id="form-guest-name" name="guest_name" class="w-full h-10 pl-9 pr-3 text-xs rounded-xl border border-slate-200 bg-white text-slate-800 font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all placeholder:font-normal placeholder:text-slate-400" placeholder="e.g. John Doe" required>
          </div>
        </div>
        <div>
          <label for="form-guest-phone" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
            <span>Guest Phone <span class="text-slate-400 font-normal">(optional)</span></span>
            <span class="text-[9.5px] font-semibold text-slate-400 lowercase">(editable)</span>
          </label>
          <div class="relative">
            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"><i class="fa-solid fa-phone text-[11px]"></i></span>
            <input type="text" id="form-guest-phone" name="guest_phone" class="w-full h-10 pl-9 pr-3 text-xs rounded-xl border border-slate-200 bg-white text-slate-800 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all placeholder:font-normal placeholder:text-slate-400" placeholder="+91 Phone number">
          </div>
        </div>
      </div>

      <!-- Privilege Card Number (with clean flex Auto Gen button) -->
      <div>
        <label for="form-privilege-number" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center justify-between">
          <span>Privilege Number <span class="text-rose-500">*</span></span>
          <span class="text-[9.5px] font-semibold text-slate-400 lowercase">(editable)</span>
        </label>
        <div class="flex items-center gap-2">
          <div class="relative flex-1">
            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 font-mono text-xs pointer-events-none"><i class="fa-solid fa-hashtag text-[11px]"></i></span>
            <input type="text" id="form-privilege-number" name="privilege_number" class="w-full h-10 pl-8 pr-3 text-xs rounded-xl border border-slate-200 bg-white text-slate-900 font-mono font-black uppercase tracking-wider focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all" placeholder="e.g. PRV-1001" required>
          </div>
          <button type="button" onclick="generateRandomPrivilegeNumber()" class="h-10 px-3.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200/80 text-xs font-bold flex items-center gap-1.5 shrink-0 transition-all cursor-pointer shadow-2xs" title="Auto generate random unique code">
            <i class="fa-solid fa-wand-magic-sparkles text-indigo-500 text-[11px]"></i>
            <span class="whitespace-nowrap">Auto Gen</span>
          </button>
        </div>
      </div>

      <!-- Room Discount Section -->
      <div class="p-4 rounded-2xl border border-indigo-200/80 bg-indigo-50/50 space-y-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-black text-indigo-900 uppercase tracking-wide flex items-center gap-1.5">
            <i class="fa-solid fa-tag text-indigo-600"></i> Room Tariff Discount
          </span>
          <span class="text-[9.5px] font-bold text-indigo-600 bg-indigo-100/80 px-2 py-0.5 rounded-full uppercase tracking-wider">Room Bookings</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Discount Type</label>
            <select id="form-room-discount-type" name="room_discount_type" class="w-full h-9.5 px-3 text-xs rounded-xl border border-slate-200 bg-white text-slate-800 focus:outline-none focus:border-indigo-500 font-bold cursor-pointer transition-all" onchange="toggleDiscountLabels()">
              <option value="percentage">Percentage (%)</option>
              <option value="amount">Solid Amount (₹)</option>
            </select>
          </div>
          <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Discount Value</label>
            <div class="relative">
              <input type="number" id="form-room-discount-value" name="room_discount_value" min="0" step="any" class="w-full h-9.5 pl-3 pr-8 text-xs rounded-xl border border-slate-200 bg-white text-slate-800 focus:outline-none focus:border-indigo-500 font-mono font-bold transition-all" placeholder="0.00" value="0">
              <span id="room-discount-suffix" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-indigo-600 pointer-events-none">%</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Restaurant Food Discount Section -->
      <div class="p-4 rounded-2xl border border-rose-200/80 bg-rose-50/50 space-y-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-black text-rose-900 uppercase tracking-wide flex items-center gap-1.5">
            <i class="fa-solid fa-utensils text-rose-600"></i> Restaurant Food Discount
          </span>
          <span class="text-[9.5px] font-bold text-rose-600 bg-rose-100/80 px-2 py-0.5 rounded-full uppercase tracking-wider">Dining POS</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Food Discount Type</label>
            <select id="form-food-discount-type" name="food_discount_type" class="w-full h-9.5 px-3 text-xs rounded-xl border border-slate-200 bg-white text-slate-800 focus:outline-none focus:border-rose-500 font-bold cursor-pointer transition-all" onchange="toggleDiscountLabels()">
              <option value="percentage">Percentage (%)</option>
              <option value="amount">Solid Amount (₹)</option>
            </select>
          </div>
          <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Food Discount Value</label>
            <div class="relative">
              <input type="number" id="form-food-discount-value" name="food_discount_value" min="0" step="any" class="w-full h-9.5 pl-3 pr-8 text-xs rounded-xl border border-slate-200 bg-white text-slate-800 focus:outline-none focus:border-rose-500 font-mono font-bold transition-all" placeholder="0.00" value="0">
              <span id="food-discount-suffix" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-rose-600 pointer-events-none">%</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Status Selection -->
      <div>
        <label for="form-status" class="block text-xs font-bold text-slate-700 mb-1.5">Status <span class="text-rose-500">*</span></label>
        <select id="form-status" name="status" class="w-full h-10 px-3.5 text-xs rounded-xl border border-slate-200 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 font-semibold cursor-pointer transition-all">
          <option value="Active">Active</option>
          <option value="Inactive">Inactive</option>
        </select>
      </div>

      <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
        <button type="button" onclick="closeCrudModal()" class="h-10 px-4.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all cursor-pointer">Cancel</button>
        <button type="submit" id="submit-btn" class="h-10 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm shadow-indigo-200 transition-all cursor-pointer flex items-center gap-1.5">
          <i class="fa-solid fa-floppy-disk text-xs"></i>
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
      resultsContainer.classList.add('hidden');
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
            <div class="p-2.5 hover:bg-indigo-50 cursor-pointer flex justify-between items-center transition-colors" onclick="selectGuest(${JSON.stringify(g).replace(/"/g, '&quot;')})">
              <div>
                <div class="text-xs font-bold text-slate-800">${escapeHtml(g.guest_name)}</div>
                <div class="text-[11px] font-mono text-slate-500">${escapeHtml(g.mobile || 'No mobile')} ${g.city ? '• ' + escapeHtml(g.city) : ''}</div>
              </div>
              <span class="text-[10px] font-bold text-indigo-600 bg-indigo-100/70 px-2 py-0.5 rounded">Select</span>
            </div>
          `).join('');
          resultsContainer.classList.remove('hidden');
        } else {
          resultsContainer.innerHTML = `
            <div class="p-3 text-xs text-slate-600 font-semibold text-center">
              No existing guest matched — enter Guest Name &amp; Phone below to create a new Privilege Member directly.
            </div>
          `;
          resultsContainer.classList.remove('hidden');
        }
      })
      .catch(() => {
        resultsContainer.classList.add('hidden');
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

    document.getElementById('selected-guest-display').classList.remove('hidden');
    document.getElementById('guest-search-results').classList.add('hidden');
    document.getElementById('guest-search-input').value = '';
    document.getElementById('guest-quick-select-wrap').classList.add('hidden');
  }

  function clearSelectedGuest() {
    document.getElementById('form-guest-id').value = '';
    document.getElementById('form-guest-name').value = '';
    document.getElementById('form-guest-phone').value = '';
    document.getElementById('selected-guest-display').classList.add('hidden');
    document.getElementById('guest-quick-select-wrap').classList.remove('hidden');
    document.getElementById('quick-guest-select').value = '';
  }

  function openAddModal() {
    document.getElementById('crud-form').reset();
    document.getElementById('form-id').value = '';
    document.getElementById('modal-title').textContent = 'Add Privilege Card';
    clearSelectedGuest();
    generateRandomPrivilegeNumber();
    toggleDiscountLabels();
    document.getElementById('crud-modal').classList.remove('hidden');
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
    document.getElementById('crud-modal').classList.remove('hidden');
  }

  function closeCrudModal() {
    document.getElementById('crud-modal').classList.add('hidden');
    document.getElementById('guest-search-results').classList.add('hidden');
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
    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Saving...';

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
          <td colspan="9" class="px-4 py-12 text-center text-slate-400">
            <div class="flex flex-col items-center justify-center gap-2">
              <i class="fa-solid fa-id-card-clip text-3xl text-slate-300"></i>
              <p class="text-xs font-semibold">No privilege members found.</p>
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
        <tr class="hover:bg-slate-50/70 transition-colors" data-id="${item.id}">
          <td class="px-4 py-3 text-center">
            <input type="checkbox" class="row-select-check cursor-pointer w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500 border-slate-300" value="${item.id}" ${selectedRowIds.has(String(item.id)) ? 'checked' : ''} onchange="handleRowSelect(this, '${item.id}')">
          </td>
          <td class="px-3 py-3 font-mono font-bold text-slate-400 text-[11px]">${idx + 1}</td>
          <td class="px-4 py-3 font-mono font-black text-indigo-700">
            <div class="flex items-center gap-2">
              <span class="w-6 h-6 rounded-md bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-id-card-clip text-xs"></i>
              </span>
              <span>${escapeHtml(item.privilege_number)}</span>
            </div>
          </td>
          <td class="px-4 py-3 font-bold text-slate-800">
            ${escapeHtml(item.guest_name)}
            ${item.guest_id ? '<span class="ml-1 text-[9px] font-bold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Verified</span>' : ''}
          </td>
          <td class="px-4 py-3 font-mono text-slate-600">
            ${escapeHtml(item.guest_phone || 'N/A')}
          </td>
          <td class="px-4 py-3 font-semibold text-slate-800">
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">
              <i class="fa-solid fa-tag text-[9px]"></i> ${roomDiscountFmt}
            </span>
          </td>
          <td class="px-4 py-3 font-semibold text-slate-800">
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200/80">
              <i class="fa-solid fa-utensils text-[9px]"></i> ${foodDiscountFmt}
            </span>
          </td>
          <td class="px-4 py-3">
            ${item.status === 'Active'
              ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">Active</span>'
              : '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200">Inactive</span>'
            }
          </td>
          <td class="px-4 py-3 text-right whitespace-nowrap">
            <div class="flex items-center justify-end gap-1.5">
              <button type="button" class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-indigo-50 text-slate-600 hover:text-indigo-600 flex items-center justify-center transition-colors cursor-pointer" title="Edit" onclick='openEditModal(${JSON.stringify(item)})'>
                <i class="fa-solid fa-pen-to-square text-xs"></i>
              </button>
              <button type="button" class="w-8 h-8 rounded-lg bg-slate-50 hover:bg-rose-50 text-slate-600 hover:text-rose-600 flex items-center justify-center transition-colors cursor-pointer" title="Delete" onclick="deleteItem('${item.id}')">
                <i class="fa-solid fa-trash-can text-xs"></i>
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
        btn.classList.remove('hidden');
        btn.classList.add('inline-flex');
      } else {
        btn.classList.add('hidden');
        btn.classList.remove('inline-flex');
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
