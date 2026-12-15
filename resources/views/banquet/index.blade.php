@extends('frontoffice.layouts.app')

@section('title', 'Banquet & Hall Bookings - Hotel Sagar Sonnet')

@section('content')
<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    <!-- 1. Header & Quick Action -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-lg font-black text-slate-900 tracking-tight flex items-center gap-2.5 m-0">
          <span class="w-9 h-9 rounded-xl bg-amber-50 border border-amber-200/70 flex items-center justify-center text-amber-600 shadow-xs">
            <i class="fa-solid fa-champagne-glasses text-sm"></i>
          </span>
          <span>Banquet &amp; Hall Management</span>
        </h1>
        <p class="text-xs text-slate-500 font-medium mt-1 m-0">
          Book banquet halls, manage multiple food menus, generate Hall / Menu / Overall bills, and checkout halls
        </p>
      </div>

      <div class="flex items-center gap-2">
        @if(auth()->user() && auth()->user()->role === 'admin')
          <a href="{{ route('admin.utilities.banquet-halls.index') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold no-underline">
            <i class="fa-solid fa-sliders text-slate-500"></i> Manage Halls (Admin)
          </a>
        @endif
        <button type="button" onclick="openBookHallModal()" class="inline-flex items-center gap-1.5 h-9 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs cursor-pointer">
          <i class="fa-solid fa-plus"></i> New Hall Booking
        </button>
      </div>
    </div>

    <!-- 2. KPI Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
      <div class="bg-white rounded-xl border border-slate-200 p-3 shadow-2xs">
        <div class="text-[11px] font-bold text-slate-500 uppercase">Total Halls</div>
        <div class="text-xl font-black text-slate-900 mt-1 font-mono">{{ $totalHalls }}</div>
      </div>
      <div class="bg-white rounded-xl border border-emerald-200 p-3 shadow-2xs">
        <div class="text-[11px] font-bold text-emerald-700 uppercase">Available Halls</div>
        <div class="text-xl font-black text-emerald-700 mt-1 font-mono">{{ $availableHalls }}</div>
      </div>
      <div class="bg-white rounded-xl border border-rose-200 p-3 shadow-2xs">
        <div class="text-[11px] font-bold text-rose-700 uppercase">Occupied Halls</div>
        <div class="text-xl font-black text-rose-700 mt-1 font-mono">{{ $occupiedHalls }}</div>
      </div>
      <div class="bg-white rounded-xl border border-indigo-200 p-3 shadow-2xs">
        <div class="text-[11px] font-bold text-indigo-700 uppercase">Active Bookings</div>
        <div class="text-xl font-black text-indigo-700 mt-1 font-mono">{{ $activeBookingsCount }}</div>
      </div>
      <div class="bg-white rounded-xl border border-amber-200 p-3 shadow-2xs col-span-2 sm:col-span-1">
        <div class="text-[11px] font-bold text-amber-700 uppercase">Banquet Revenue</div>
        <div class="text-xl font-black text-amber-700 mt-1 font-mono">₹ {{ number_format($totalBanquetRevenue, 2) }}</div>
      </div>
    </div>

    <!-- 3. Banquet Halls Grid -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4">
      <div class="flex items-center justify-between mb-3">
        <h2 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider m-0 flex items-center gap-2">
          <i class="fa-solid fa-building-columns text-amber-600"></i> Banquet Halls Live Status
        </h2>
        <span class="text-[11px] text-slate-400 font-medium">Occupied halls automatically unlock after Checkout</span>
      </div>

      @if($halls->isEmpty())
        <div class="text-center py-8 text-xs text-slate-400 border border-dashed border-slate-200 rounded-xl">
          No banquet halls configured yet. Ask Admin to add halls in <strong>Admin &rarr; Banquet Halls Master</strong>.
        </div>
      @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
          @foreach($halls as $hall)
            @php
              $isOcc = $hall->status === 'Occupied';
              $isMaint = $hall->status === 'Maintenance';
              $activeB = $hall->activeHallBooking;
            @endphp
            <div class="rounded-xl border p-3.5 flex flex-col justify-between gap-2.5 {{ $isOcc ? 'border-rose-300 bg-rose-50/40' : ($isMaint ? 'border-amber-300 bg-amber-50/40' : 'border-emerald-200 bg-emerald-50/20') }}">
              <div>
                <div class="flex items-start justify-between gap-2">
                  <div>
                    <div class="text-sm font-black text-slate-900">{{ $hall->name }}</div>
                    <div class="text-[11px] text-slate-500">{{ $hall->type ?? 'Banquet Hall' }}{{ $hall->location ? ' • ' . $hall->location : '' }}</div>
                  </div>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $isOcc ? 'bg-rose-100 text-rose-700 border border-rose-200' : ($isMaint ? 'bg-amber-100 text-amber-700 border border-amber-200' : 'bg-emerald-100 text-emerald-700 border border-emerald-200') }}">
                    {{ $hall->status }}
                  </span>
                </div>

                <div class="mt-2.5 flex items-center justify-between text-xs border-t border-slate-200/70 pt-2">
                  <span class="text-slate-600 font-semibold"><i class="fa-solid fa-users text-slate-400 mr-1"></i>{{ $hall->capacity_pax }} Pax</span>
                  <span class="font-mono font-black text-indigo-700">₹ {{ number_format((float)$hall->base_tariff, 2) }}</span>
                </div>

                @if($isOcc && $activeB)
                  <div class="mt-2 p-2 rounded-lg bg-white border border-rose-200 text-[11px]">
                    <div class="font-bold text-slate-800 truncate">{{ $activeB->guest_name }}</div>
                    <div class="text-slate-500 font-mono text-[10px]">{{ $activeB->booking_number }} • {{ $activeB->duration_hours }}h</div>
                  </div>
                @endif
              </div>

              <div class="flex items-center gap-1.5 pt-1">
                @if(!$isOcc && !$isMaint)
                  <button type="button" onclick="openBookHallModal({{ $hall->id }})" class="flex-1 h-8 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold cursor-pointer">
                    <i class="fa-solid fa-calendar-plus mr-1"></i> Book Hall
                  </button>
                @elseif($isOcc && $activeB)
                  <button type="button" onclick="openMenuModal({{ $activeB->id }})" class="flex-1 h-8 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-[11px] font-bold cursor-pointer">
                    + Menu
                  </button>
                  <button type="button" onclick="openBillChoiceModal({{ $activeB->id }})" class="h-8 px-2.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-bold cursor-pointer" title="Print Bills">
                    <i class="fa-solid fa-print"></i>
                  </button>
                  <button type="button" onclick="openCheckoutModal({{ $activeB->id }})" class="flex-1 h-8 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">
                    Checkout
                  </button>
                @else
                  <button type="button" disabled class="flex-1 h-8 rounded-lg bg-slate-200 text-slate-500 text-[11px] font-bold cursor-not-allowed">
                    Under Maintenance
                  </button>
                @endif
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </div>

    <!-- 4. Filters & Hall Bookings Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
      <form method="GET" action="{{ route('banquet.index') }}" class="p-3.5 sm:p-4 bg-slate-50/70 border-b border-slate-200 flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-2.5">
          <div>
            <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Booking #, Guest, Hall..." class="h-8 px-3 text-xs rounded-lg border border-slate-300 bg-white focus:outline-none focus:border-indigo-500 w-52">
          </div>
          <div>
            <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Hall</label>
            <select name="hall_id" class="h-8 px-2.5 text-xs rounded-lg border border-slate-300 bg-white">
              <option value="all">All Halls</option>
              @foreach($halls as $h)
                <option value="{{ $h->id }}" {{ request('hall_id') == $h->id ? 'selected' : '' }}>{{ $h->name }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Status</label>
            <select name="status" class="h-8 px-2.5 text-xs rounded-lg border border-slate-300 bg-white">
              <option value="all">All Statuses</option>
              <option value="Booked" {{ request('status') === 'Booked' ? 'selected' : '' }}>Booked (Occupied)</option>
              <option value="Checked Out" {{ request('status') === 'Checked Out' ? 'selected' : '' }}>Checked Out</option>
            </select>
          </div>
          <button type="submit" class="h-8 px-3.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">
            Filter
          </button>
          <a href="{{ route('banquet.index') }}" class="h-8 px-3 rounded-lg border border-slate-300 bg-white text-slate-600 text-xs font-bold inline-flex items-center no-underline">Reset</a>
        </div>
        <div class="text-xs font-bold text-slate-500">{{ $hallBookings->count() }} Booking(s)</div>
      </form>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs pms-table">
          <thead>
            <tr class="bg-slate-50 text-[11px] font-bold text-slate-600 uppercase">
              <th class="py-2.5 px-2.5 text-center w-10">SL</th>
              <th class="py-2.5 px-3">Booking #</th>
              <th class="py-2.5 px-3">Hall Name</th>
              <th class="py-2.5 px-3">Guest Details</th>
              <th class="py-2.5 px-3">Date / Time / Hours</th>
              <th class="py-2.5 px-2.5 text-center">Capacity</th>
              <th class="py-2.5 px-3 text-right">Hall Total</th>
              <th class="py-2.5 px-3 text-right">Menu Food</th>
              <th class="py-2.5 px-3 text-right">Grand Total</th>
              <th class="py-2.5 px-3 text-right">Paid / Due</th>
              <th class="py-2.5 px-2.5 text-center">Status</th>
              <th class="py-2.5 px-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody>
            @forelse($hallBookings as $idx => $b)
              @php
                $menuTotal = round((float)$b->menuItems->sum('total_amount'), 2);
                $grandTotal = round((float)$b->hall_total + $menuTotal, 2);
                $due = max(0, round($grandTotal - (float)$b->paid_amount, 2));
              @endphp
              <tr class="hover:bg-slate-50/70">
                <td class="py-2.5 px-2.5 text-center font-mono text-slate-400 font-bold">{{ $idx + 1 }}</td>
                <td class="py-2.5 px-3">
                  <div class="font-mono font-black text-indigo-700">{{ $b->booking_number }}</div>
                  @if($b->invoice_number)
                    <div class="text-[10px] font-mono text-slate-500">{{ $b->invoice_number }}</div>
                  @endif
                </td>
                <td class="py-2.5 px-3 font-bold text-slate-900">{{ $b->hall->name ?? '-' }}</td>
                <td class="py-2.5 px-3">
                  <div class="font-bold text-slate-900">{{ $b->guest_name }}</div>
                  <div class="text-[10px] text-slate-500">{{ $b->guest_phone ?? '-' }}{{ $b->company_name ? ' • ' . $b->company_name : '' }}</div>
                </td>
                <td class="py-2.5 px-3">
                  <div class="font-semibold text-slate-800">{{ $b->booking_date ? $b->booking_date->format('d M Y') : '-' }}</div>
                  <div class="text-[10px] text-slate-500 font-mono">
                    {{ $b->start_time ?? '-' }}{{ $b->end_time ? ' → ' . $b->end_time : '' }} ({{ number_format((float)$b->duration_hours, 1) }} hrs)
                  </div>
                </td>
                <td class="py-2.5 px-2.5 text-center font-mono font-bold">{{ $b->guest_capacity }}</td>
                <td class="py-2.5 px-3 text-right font-mono">
                  <div class="font-bold text-slate-800">₹{{ number_format((float)$b->hall_total, 2) }}</div>
                  <div class="text-[10px] text-slate-400">{{ ucfirst($b->gst_mode) }} {{ number_format((float)$b->gst_percentage, 0) }}%</div>
                </td>
                <td class="py-2.5 px-3 text-right font-mono">
                  <div class="font-bold text-amber-700">₹{{ number_format($menuTotal, 2) }}</div>
                  <div class="text-[10px] text-slate-400">{{ $b->menuItems->count() }} item(s)</div>
                </td>
                <td class="py-2.5 px-3 text-right font-mono font-black text-slate-900">₹{{ number_format($grandTotal, 2) }}</td>
                <td class="py-2.5 px-3 text-right font-mono">
                  <div class="text-emerald-700 font-bold">₹{{ number_format((float)$b->paid_amount, 2) }}</div>
                  <div class="text-[10px] {{ $due > 0 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">Due: ₹{{ number_format($due, 2) }}</div>
                </td>
                <td class="py-2.5 px-2.5 text-center">
                  @if($b->status === 'Checked Out')
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Checked Out</span>
                  @else
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Booked</span>
                  @endif
                </td>
                <td class="py-2.5 px-3 text-right whitespace-nowrap">
                  <div class="inline-flex items-center gap-1">
                    @if($b->status !== 'Checked Out')
                      <button type="button" onclick="openMenuModal({{ $b->id }})" class="px-2 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 text-[11px] font-bold cursor-pointer" title="Add Menu Food">
                        + Menu
                      </button>
                    @endif
                    <button type="button" onclick="openBillChoiceModal({{ $b->id }})" class="px-2 py-1 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-bold cursor-pointer" title="Overall / Hall / Menu Bills">
                      <i class="fa-solid fa-file-invoice mr-1"></i>Bills
                    </button>
                    @if($b->status !== 'Checked Out')
                      <button type="button" onclick="openCheckoutModal({{ $b->id }})" class="px-2 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold cursor-pointer">
                        Checkout
                      </button>
                    @endif
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="12" class="py-10 text-center text-slate-400 font-medium">
                  No banquet hall bookings found. Click "+ New Hall Booking" to create one.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>

<!-- Modal 1: Book Banquet Hall -->
<div id="book-hall-modal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4" onclick="if(event.target===this) closeBookHallModal()">
  <div class="bg-white w-full max-w-2xl max-h-[92vh] rounded-2xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden">
    <div class="bg-slate-50 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
      <h3 class="text-sm font-extrabold text-slate-900 m-0 flex items-center gap-2">
        <i class="fa-solid fa-champagne-glasses text-amber-600"></i> New Banquet Hall Booking
      </h3>
      <button type="button" onclick="closeBookHallModal()" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 cursor-pointer">&times;</button>
    </div>

    <form id="book-hall-form" onsubmit="submitHallBooking(event)" class="overflow-y-auto p-5 space-y-4 text-xs">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="block font-bold text-slate-600 uppercase mb-1">Select Hall <span class="text-rose-500">*</span></label>
          <select id="bk-hall-id" required onchange="onHallSelectChange()" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white focus:outline-none focus:border-indigo-500">
            <option value="">-- Choose Available Hall --</option>
            @foreach($halls as $h)
              <option value="{{ $h->id }}"
                      data-capacity="{{ $h->capacity_pax }}"
                      data-price="{{ $h->base_tariff }}"
                      {{ $h->status !== 'Available' ? 'disabled' : '' }}>
                {{ $h->name }} ({{ $h->capacity_pax }} Pax • ₹{{ number_format((float)$h->base_tariff, 0) }}) — {{ $h->status }}
              </option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="block font-bold text-slate-600 uppercase mb-1">Event Type</label>
          <input type="text" id="bk-event-type" placeholder="e.g. Wedding, Conference, Birthday" class="w-full h-9 px-3 rounded-xl border border-slate-200">
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
          <label class="block font-bold text-slate-600 uppercase mb-1">Guest Name <span class="text-rose-500">*</span></label>
          <input type="text" id="bk-guest-name" required placeholder="Full Guest Name" class="w-full h-9 px-3 rounded-xl border border-slate-200">
        </div>
        <div>
          <label class="block font-bold text-slate-600 uppercase mb-1">Phone</label>
          <input type="text" id="bk-guest-phone" placeholder="Mobile Number" class="w-full h-9 px-3 rounded-xl border border-slate-200">
        </div>
        <div>
          <label class="block font-bold text-slate-600 uppercase mb-1">Guest Capacity (Pax) <span class="text-rose-500">*</span></label>
          <input type="number" id="bk-capacity" min="1" required placeholder="No. of Guests" class="w-full h-9 px-3 rounded-xl border border-slate-200">
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
          <label class="block font-bold text-slate-600 uppercase mb-1">Company Name</label>
          <input type="text" id="bk-company" placeholder="Optional" class="w-full h-9 px-3 rounded-xl border border-slate-200">
        </div>
        <div>
          <label class="block font-bold text-slate-600 uppercase mb-1">Company GST #</label>
          <input type="text" id="bk-gst-no" placeholder="Optional" class="w-full h-9 px-3 rounded-xl border border-slate-200">
        </div>
        <div>
          <label class="block font-bold text-slate-600 uppercase mb-1">Address</label>
          <input type="text" id="bk-address" placeholder="Guest / Company Address" class="w-full h-9 px-3 rounded-xl border border-slate-200">
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
          <label class="block font-bold text-slate-600 uppercase mb-1">Booking Date <span class="text-rose-500">*</span></label>
          <input type="date" id="bk-date" required value="{{ date('Y-m-d') }}" class="w-full h-9 px-3 rounded-xl border border-slate-200">
        </div>
        <div>
          <label class="block font-bold text-slate-600 uppercase mb-1">Start Time <span class="text-rose-500">*</span></label>
          <input type="time" id="bk-start-time" required value="10:00" class="w-full h-9 px-3 rounded-xl border border-slate-200">
        </div>
        <div>
          <label class="block font-bold text-slate-600 uppercase mb-1">Duration (Hours) <span class="text-rose-500">*</span></label>
          <input type="number" id="bk-hours" min="0.5" step="0.5" required value="4" class="w-full h-9 px-3 rounded-xl border border-slate-200">
        </div>
      </div>

      <!-- Pricing & GST Mode -->
      <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label class="block font-bold text-slate-600 uppercase mb-1">Hall Price (₹) <span class="text-rose-500">*</span></label>
            <input type="number" id="bk-price" min="0" step="0.01" required oninput="recalcHallBookingPreview()" class="w-full h-9 px-3 rounded-xl border border-slate-300 bg-white font-mono font-bold">
          </div>
          <div>
            <label class="block font-bold text-slate-600 uppercase mb-1">GST Mode <span class="text-rose-500">*</span></label>
            <select id="bk-gst-mode" onchange="recalcHallBookingPreview()" class="w-full h-9 px-3 rounded-xl border border-slate-300 bg-white font-bold">
              <option value="excluding">Excluding GST (+ GST Extra)</option>
              <option value="including">Including GST (GST Included)</option>
            </select>
          </div>
          <div>
            <label class="block font-bold text-slate-600 uppercase mb-1">GST %</label>
            <input type="number" id="bk-gst-pct" min="0" max="100" step="0.01" value="{{ $defaultGstBanquet }}" oninput="recalcHallBookingPreview()" class="w-full h-9 px-3 rounded-xl border border-slate-300 bg-white font-mono">
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200 text-xs">
          <div>Taxable: <strong id="bk-prev-sub" class="font-mono">₹0.00</strong></div>
          <div>GST: <strong id="bk-prev-gst" class="font-mono">₹0.00</strong></div>
          <div class="text-sm">Hall Total: <strong id="bk-prev-total" class="font-mono text-indigo-700">₹0.00</strong></div>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
          <label class="block font-bold text-slate-600 uppercase mb-1">Advance Paid (₹)</label>
          <input type="number" id="bk-advance" min="0" step="0.01" value="0" class="w-full h-9 px-3 rounded-xl border border-slate-200 font-mono">
        </div>
        <div>
          <label class="block font-bold text-slate-600 uppercase mb-1">Payment Mode</label>
          <select id="bk-pay-mode" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white">
            @foreach($banquetPaymentModes as $pm)
              <option value="{{ $pm }}">{{ $pm }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="block font-bold text-slate-600 uppercase mb-1">Remarks</label>
          <input type="text" id="bk-remarks" placeholder="Notes..." class="w-full h-9 px-3 rounded-xl border border-slate-200">
        </div>
      </div>

      <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-2">
        <button type="button" onclick="closeBookHallModal()" class="h-9 px-4 rounded-xl border border-slate-200 bg-white text-slate-700 font-bold cursor-pointer">Cancel</button>
        <button type="submit" class="h-9 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer">Confirm Hall Booking</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal 2: Add Multiple Menu Food Items -->
<div id="menu-items-modal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4" onclick="if(event.target===this) closeMenuModal()">
  <div class="bg-white w-full max-w-3xl max-h-[92vh] rounded-2xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden">
    <div class="bg-slate-50 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
      <div>
        <h3 class="text-sm font-extrabold text-slate-900 m-0">Banquet Menu / Food Items</h3>
        <p id="menu-mdl-sub" class="text-[11px] text-slate-500 m-0"></p>
      </div>
      <button type="button" onclick="closeMenuModal()" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 cursor-pointer">&times;</button>
    </div>

    <div class="p-5 overflow-y-auto space-y-4 text-xs">
      <!-- Existing Menu Items -->
      <div>
        <div class="text-[11px] font-bold text-slate-500 uppercase mb-2">Added Menu Items</div>
        <div id="menu-existing-list" class="border border-slate-200 rounded-xl overflow-hidden"></div>
      </div>

      <!-- Add Multiple New Rows -->
      <div>
        <div class="flex items-center justify-between mb-2">
          <div class="text-[11px] font-bold text-slate-500 uppercase">Add Multiple Food / Menu Items</div>
          <button type="button" onclick="appendMenuDraftRow()" class="h-7 px-3 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold border border-indigo-200 cursor-pointer">
            + Add Row
          </button>
        </div>
        <div id="menu-draft-rows" class="space-y-2"></div>
      </div>
    </div>

    <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
      <button type="button" onclick="closeMenuModal()" class="h-9 px-4 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-bold cursor-pointer">Close</button>
      <button type="button" onclick="saveMenuItems()" class="h-9 px-5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold cursor-pointer">Save Menu Items</button>
    </div>
  </div>
</div>

<!-- Modal 3: Bill Type Choice (Overall / Hall / Menu Food) -->
<div id="bill-choice-modal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" onclick="if(event.target===this) closeBillChoiceModal()">
  <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
    <div class="bg-slate-50 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
      <div>
        <h3 class="text-sm font-extrabold text-slate-900 m-0">Print Banquet Bill</h3>
        <p id="bill-choice-sub" class="text-[11px] text-slate-500 m-0"></p>
      </div>
      <button type="button" onclick="closeBillChoiceModal()" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 cursor-pointer">&times;</button>
    </div>
    <div class="p-5 space-y-2.5 text-xs">
      <button type="button" onclick="printBanquetBill('overall')" class="w-full p-3.5 rounded-xl border border-indigo-200 bg-indigo-50/50 hover:bg-indigo-100/70 flex items-center justify-between cursor-pointer text-left">
        <div>
          <div class="font-black text-indigo-900">1. Overall Bill (Hall + Menu Food)</div>
          <div class="text-[11px] text-indigo-700">Combined 2-Page A4 Original &amp; Duplicate Invoice</div>
        </div>
        <i class="fa-solid fa-print text-indigo-700 text-base"></i>
      </button>

      <button type="button" onclick="printBanquetBill('hall')" class="w-full p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-slate-100 flex items-center justify-between cursor-pointer text-left">
        <div>
          <div class="font-black text-slate-900">2. Hall Bill Only</div>
          <div class="text-[11px] text-slate-600">Hall rental, duration, capacity &amp; GST breakdown</div>
        </div>
        <i class="fa-solid fa-building-columns text-slate-700 text-base"></i>
      </button>

      <button type="button" onclick="printBanquetBill('menu')" class="w-full p-3.5 rounded-xl border border-amber-200 bg-amber-50/50 hover:bg-amber-100/70 flex items-center justify-between cursor-pointer text-left">
        <div>
          <div class="font-black text-amber-900">3. Menu (Food) Bill Only</div>
          <div class="text-[11px] text-amber-700">Itemized food &amp; menu charges with CGST / SGST</div>
        </div>
        <i class="fa-solid fa-utensils text-amber-700 text-base"></i>
      </button>
    </div>
  </div>
</div>

<!-- Modal 4: Hall Checkout & Settlement -->
<div id="checkout-hall-modal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4" onclick="if(event.target===this) closeCheckoutModal()">
  <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
    <div class="bg-slate-50 px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
      <div>
        <h3 class="text-sm font-extrabold text-slate-900 m-0">Checkout Banquet Hall</h3>
        <p id="co-sub" class="text-[11px] text-slate-500 m-0"></p>
      </div>
      <button type="button" onclick="closeCheckoutModal()" class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 cursor-pointer">&times;</button>
    </div>

    <form onsubmit="submitHallCheckout(event)" class="p-5 space-y-3.5 text-xs">
      <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
        <div class="flex justify-between"><span>Hall Total:</span><strong id="co-hall-tot" class="font-mono">₹0.00</strong></div>
        <div class="flex justify-between"><span>Menu Food Total:</span><strong id="co-menu-tot" class="font-mono">₹0.00</strong></div>
        <div class="flex justify-between border-t border-slate-200 pt-1.5"><span>Grand Total:</span><strong id="co-grand-tot" class="font-mono text-slate-900">₹0.00</strong></div>
        <div class="flex justify-between text-emerald-700"><span>Already Paid:</span><strong id="co-paid" class="font-mono">₹0.00</strong></div>
        <div class="flex justify-between text-rose-700 font-black text-sm border-t border-slate-200 pt-1.5"><span>Balance Due:</span><strong id="co-due" class="font-mono">₹0.00</strong></div>
      </div>

      <div>
        <label class="block font-bold text-slate-600 uppercase mb-1">Final Payment Receiving (₹) <span class="text-rose-500">*</span></label>
        <input type="number" id="co-final-pay" min="0" step="0.01" required class="w-full h-9 px-3 rounded-xl border border-slate-300 font-mono font-bold">
      </div>

      <div>
        <label class="block font-bold text-slate-600 uppercase mb-1">Payment Mode <span class="text-rose-500">*</span></label>
        <select id="co-pay-mode" required class="w-full h-9 px-3 rounded-xl border border-slate-300 bg-white">
          @foreach($banquetPaymentModes as $pm)
            <option value="{{ $pm }}">{{ $pm }}</option>
          @endforeach
        </select>
      </div>

      <div>
        <label class="block font-bold text-slate-600 uppercase mb-1">Checkout Remarks</label>
        <input type="text" id="co-remarks" placeholder="Optional settlement note" class="w-full h-9 px-3 rounded-xl border border-slate-200">
      </div>

      <div class="pt-2 flex items-center justify-end gap-2">
        <button type="button" onclick="closeCheckoutModal()" class="h-9 px-4 rounded-xl border border-slate-200 bg-white text-slate-700 font-bold cursor-pointer">Cancel</button>
        <button type="submit" class="h-9 px-5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">Confirm Checkout &amp; Free Hall</button>
      </div>
    </form>
  </div>
</div>

@push('scripts')
<script>
  const BANQUET_BOOKINGS = @json($hallBookings->keyBy('id'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
  const BANQUET_POS_ITEMS = @json($posItems, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
  const BANQUET_BASE_URL = @json(url('banquet'));
  const BANQUET_CSRF = @json(csrf_token());
  const BANQUET_LOGO = @json(asset('bill-logo.png'));
  const BANQUET_USER = @json(auth()->user()->name ?? 'Banquet Desk');

  let activeMenuBookingId = null;
  let activeBillBookingId = null;
  let activeCheckoutBookingId = null;

  const bEsc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
  const bInr = (n) => '₹ ' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  function bNumToWords(num) {
    const n = Math.round(Number(num || 0));
    if (n <= 0) return 'Rupees Zero Only';
    const a = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    const b = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    const two = (v) => v < 20 ? a[v] : b[Math.floor(v / 10)] + (v % 10 ? ' ' + a[v % 10] : '');
    const three = (v) => (Math.floor(v / 100) ? a[Math.floor(v / 100)] + ' Hundred' + (v % 100 ? ' ' : '') : '') + (v % 100 ? two(v % 100) : '');
    let rem = n, parts = [];
    const crore = Math.floor(rem / 10000000); rem %= 10000000;
    const lakh = Math.floor(rem / 100000); rem %= 100000;
    const thou = Math.floor(rem / 1000); rem %= 1000;
    if (crore) parts.push(three(crore) + ' Crore');
    if (lakh) parts.push(two(lakh) + ' Lakh');
    if (thou) parts.push(two(thou) + ' Thousand');
    if (rem) parts.push(three(rem));
    return 'Rupees ' + parts.join(' ').trim() + ' and Zero Paise Only';
  }

  // --- 1. Book Hall Modal ---
  function openBookHallModal(preselectHallId = null) {
    document.getElementById('book-hall-form').reset();
    document.getElementById('bk-date').value = @json(date('Y-m-d'));
    document.getElementById('bk-start-time').value = '10:00';
    document.getElementById('bk-hours').value = '4';
    document.getElementById('bk-gst-pct').value = @json($defaultGstBanquet);
    if (preselectHallId) {
      document.getElementById('bk-hall-id').value = String(preselectHallId);
      onHallSelectChange();
    } else {
      recalcHallBookingPreview();
    }
    document.getElementById('book-hall-modal').classList.remove('hidden');
  }

  function closeBookHallModal() {
    document.getElementById('book-hall-modal').classList.add('hidden');
  }

  function onHallSelectChange() {
    const sel = document.getElementById('bk-hall-id');
    const opt = sel.options[sel.selectedIndex];
    if (opt && opt.value) {
      document.getElementById('bk-capacity').value = opt.dataset.capacity || '';
      document.getElementById('bk-price').value = opt.dataset.price || '0';
    }
    recalcHallBookingPreview();
  }

  function recalcHallBookingPreview() {
    const price = Number(document.getElementById('bk-price').value || 0);
    const mode = document.getElementById('bk-gst-mode').value;
    const pct = Number(document.getElementById('bk-gst-pct').value || 0);
    let sub = 0, gst = 0, tot = 0;
    if (mode === 'including') {
      tot = price;
      sub = pct > 0 ? (tot / (1 + pct / 100)) : tot;
      gst = tot - sub;
    } else {
      sub = price;
      gst = sub * (pct / 100);
      tot = sub + gst;
    }
    document.getElementById('bk-prev-sub').textContent = bInr(sub);
    document.getElementById('bk-prev-gst').textContent = bInr(gst);
    document.getElementById('bk-prev-total').textContent = bInr(tot);
  }

  async function submitHallBooking(e) {
    e.preventDefault();
    const payload = {
      banquet_hall_id: document.getElementById('bk-hall-id').value,
      event_type: document.getElementById('bk-event-type').value.trim(),
      guest_name: document.getElementById('bk-guest-name').value.trim(),
      guest_phone: document.getElementById('bk-guest-phone').value.trim(),
      guest_capacity: document.getElementById('bk-capacity').value,
      company_name: document.getElementById('bk-company').value.trim(),
      gst_number: document.getElementById('bk-gst-no').value.trim(),
      guest_address: document.getElementById('bk-address').value.trim(),
      booking_date: document.getElementById('bk-date').value,
      start_time: document.getElementById('bk-start-time').value,
      duration_hours: document.getElementById('bk-hours').value,
      hall_price: document.getElementById('bk-price').value,
      gst_mode: document.getElementById('bk-gst-mode').value,
      gst_percentage: document.getElementById('bk-gst-pct').value,
      advance_amount: document.getElementById('bk-advance').value || 0,
      payment_mode: document.getElementById('bk-pay-mode').value,
      remarks: document.getElementById('bk-remarks').value.trim(),
    };

    try {
      const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
        body: JSON.stringify(payload),
      });
      const json = await res.json();
      if (!res.ok || !json.success) {
        const msg = json.message || (json.errors ? Object.values(json.errors).flat().join('\n') : 'Booking failed.');
        Swal.fire('Error', msg, 'error');
        return;
      }
      Swal.fire({ icon: 'success', title: json.message, timer: 1300, showConfirmButton: false })
        .then(() => window.location.reload());
    } catch (err) {
      Swal.fire('Error', 'Network error while booking hall.', 'error');
    }
  }

  // --- 2. Multiple Menu Items Modal ---
  function openMenuModal(bookingId) {
    activeMenuBookingId = bookingId;
    const b = BANQUET_BOOKINGS[bookingId];
    if (!b) return;
    document.getElementById('menu-mdl-sub').textContent = `${b.booking_number} • ${b.hall?.name || ''} • ${b.guest_name}`;
    renderExistingMenuItems(b);
    document.getElementById('menu-draft-rows').innerHTML = '';
    appendMenuDraftRow();
    document.getElementById('menu-items-modal').classList.remove('hidden');
  }

  function closeMenuModal() {
    document.getElementById('menu-items-modal').classList.add('hidden');
  }

  function renderExistingMenuItems(b) {
    const items = Array.isArray(b.menu_items) ? b.menu_items : [];
    const wrap = document.getElementById('menu-existing-list');
    if (items.length === 0) {
      wrap.innerHTML = '<div class="p-3 text-center text-slate-400">No menu items added yet.</div>';
      return;
    }
    wrap.innerHTML = `
      <table class="w-full text-left border-collapse text-xs">
        <thead>
          <tr class="bg-slate-50 text-[10px] font-bold text-slate-500 uppercase">
            <th class="py-2 px-3 border-b border-slate-200">Item</th>
            <th class="py-2 px-2 border-b border-slate-200 text-center">Qty</th>
            <th class="py-2 px-2 border-b border-slate-200 text-right">Rate</th>
            <th class="py-2 px-2 border-b border-slate-200 text-right">GST</th>
            <th class="py-2 px-3 border-b border-slate-200 text-right">Total</th>
            <th class="py-2 px-2 border-b border-slate-200 text-center">Del</th>
          </tr>
        </thead>
        <tbody>
          ${items.map(it => `
            <tr class="border-b border-slate-100">
              <td class="py-2 px-3 font-semibold">${bEsc(it.item_name)}</td>
              <td class="py-2 px-2 text-center font-mono">${it.quantity}</td>
              <td class="py-2 px-2 text-right font-mono">${bInr(it.unit_price)}</td>
              <td class="py-2 px-2 text-right font-mono">${Number(it.gst_percentage)}% (${bInr(it.gst_amount)})</td>
              <td class="py-2 px-3 text-right font-mono font-bold">${bInr(it.total_amount)}</td>
              <td class="py-2 px-2 text-center">
                <button type="button" onclick="deleteMenuItem(${b.id}, ${it.id})" class="text-rose-600 hover:text-rose-800 cursor-pointer"><i class="fa-solid fa-trash"></i></button>
              </td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    `;
  }

  function appendMenuDraftRow() {
    const container = document.getElementById('menu-draft-rows');
    const optionsHtml = '<option value="">-- Custom / Pick POS Item --</option>' +
      BANQUET_POS_ITEMS.map(p => `<option value="${p.id}" data-name="${bEsc(p.name)}" data-price="${p.price}">${bEsc(p.name)} (₹${p.price})</option>`).join('');

    const row = document.createElement('div');
    row.className = 'menu-draft-row grid grid-cols-12 gap-2 items-center p-2 rounded-xl bg-slate-50 border border-slate-200';
    row.innerHTML = `
      <div class="col-span-12 sm:col-span-4">
        <select onchange="onPosItemPick(this)" class="w-full h-8 px-2 rounded-lg border border-slate-200 bg-white text-xs">${optionsHtml}</select>
      </div>
      <div class="col-span-6 sm:col-span-3">
        <input type="text" class="md-name w-full h-8 px-2.5 rounded-lg border border-slate-200 bg-white text-xs" placeholder="Item Name *" required>
        <input type="hidden" class="md-pos-id" value="">
      </div>
      <div class="col-span-3 sm:col-span-1">
        <input type="number" class="md-qty w-full h-8 px-2 rounded-lg border border-slate-200 bg-white text-xs font-mono text-center" min="1" value="1" placeholder="Qty">
      </div>
      <div class="col-span-3 sm:col-span-2">
        <input type="number" class="md-price w-full h-8 px-2 rounded-lg border border-slate-200 bg-white text-xs font-mono" min="0" step="0.01" placeholder="Rate ₹">
      </div>
      <div class="col-span-4 sm:col-span-1">
        <input type="number" class="md-gst w-full h-8 px-1.5 rounded-lg border border-slate-200 bg-white text-xs font-mono text-center" min="0" max="100" step="0.01" value="5" title="GST %">
      </div>
      <div class="col-span-2 sm:col-span-1 text-right">
        <button type="button" onclick="this.closest('.menu-draft-row').remove()" class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
      </div>
    `;
    container.appendChild(row);
  }

  function onPosItemPick(sel) {
    const opt = sel.options[sel.selectedIndex];
    const row = sel.closest('.menu-draft-row');
    if (opt && opt.value) {
      row.querySelector('.md-pos-id').value = opt.value;
      row.querySelector('.md-name').value = opt.dataset.name || '';
      row.querySelector('.md-price').value = opt.dataset.price || '0';
    } else {
      row.querySelector('.md-pos-id').value = '';
    }
  }

  async function saveMenuItems() {
    if (!activeMenuBookingId) return;
    const rows = Array.from(document.querySelectorAll('#menu-draft-rows .menu-draft-row'));
    const items = [];
    rows.forEach(r => {
      const name = r.querySelector('.md-name').value.trim();
      const qty = Number(r.querySelector('.md-qty').value || 0);
      const price = Number(r.querySelector('.md-price').value || 0);
      const gst = Number(r.querySelector('.md-gst').value || 0);
      const posId = r.querySelector('.md-pos-id').value || null;
      if (name && qty > 0) {
        items.push({ pos_item_id: posId ? Number(posId) : null, item_name: name, quantity: qty, unit_price: price, gst_percentage: gst });
      }
    });
    if (items.length === 0) {
      Swal.fire('Info', 'Please enter at least one menu item.', 'info');
      return;
    }

    try {
      const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${activeMenuBookingId}/menu-items`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
        body: JSON.stringify({ items }),
      });
      const json = await res.json();
      if (!res.ok || !json.success) {
        Swal.fire('Error', json.message || 'Failed to add menu items.', 'error');
        return;
      }
      Swal.fire({ icon: 'success', title: json.message, timer: 1100, showConfirmButton: false })
        .then(() => window.location.reload());
    } catch (err) {
      Swal.fire('Error', 'Network error while saving menu items.', 'error');
    }
  }

  async function deleteMenuItem(bookingId, menuItemId) {
    try {
      const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${bookingId}/menu-items/${menuItemId}`, {
        method: 'DELETE',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
      });
      const json = await res.json();
      if (res.ok && json.success) {
        BANQUET_BOOKINGS[bookingId] = json.data;
        renderExistingMenuItems(json.data);
      }
    } catch (err) {}
  }

  // --- 3. Three-Type Bills (Overall / Hall / Menu Food) ---
  function openBillChoiceModal(bookingId) {
    activeBillBookingId = bookingId;
    const b = BANQUET_BOOKINGS[bookingId];
    if (!b) return;
    document.getElementById('bill-choice-sub').textContent = `${b.booking_number} • ${b.hall?.name || ''} • ${b.guest_name}`;
    document.getElementById('bill-choice-modal').classList.remove('hidden');
  }

  function closeBillChoiceModal() {
    document.getElementById('bill-choice-modal').classList.add('hidden');
  }

  function printBanquetBill(mode) {
    const b = BANQUET_BOOKINGS[activeBillBookingId];
    if (!b) return;
    closeBillChoiceModal();

    const menuItems = Array.isArray(b.menu_items) ? b.menu_items : [];
    const hallSub = Number(b.hall_subtotal || 0);
    const hallGst = Number(b.hall_gst_amount || 0);
    const hallTot = Number(b.hall_total || 0);
    const menuSub = menuItems.reduce((s, m) => s + Number(m.subtotal || 0), 0);
    const menuGst = menuItems.reduce((s, m) => s + Number(m.gst_amount || 0), 0);
    const menuTot = menuItems.reduce((s, m) => s + Number(m.total_amount || 0), 0);

    let billTitle = 'BANQUET TAX INVOICE (OVERALL)';
    let taxable = hallSub + menuSub;
    let totalGst = hallGst + menuGst;
    let grandTotal = hallTot + menuTot;
    let rowsHtml = '';

    const bDate = b.booking_date ? String(b.booking_date).slice(0, 10) : '-';

    if (mode === 'hall' || mode === 'overall') {
      rowsHtml += `
        <tr>
          <td>${bEsc(bDate)}</td>
          <td>
            <strong>Banquet Hall Rental: ${bEsc(b.hall?.name || 'Hall')}</strong>
            <div style="font-size:9.5px;color:#334155;">Capacity: ${b.guest_capacity} Pax | Duration: ${b.duration_hours} hrs (${bEsc(b.start_time || '')} - ${bEsc(b.end_time || '')}) | ${b.gst_mode === 'including' ? 'Incl.' : 'Excl.'} ${Number(b.gst_percentage)}% GST</div>
          </td>
          <td class="num">996339</td>
          <td class="num">${bInr(hallSub)}</td>
          <td class="num">${bInr(hallGst)}</td>
          <td class="num"><strong>${bInr(hallTot)}</strong></td>
        </tr>
      `;
    }

    if (mode === 'menu' || mode === 'overall') {
      menuItems.forEach((m, i) => {
        rowsHtml += `
          <tr>
            <td>${bEsc(bDate)}</td>
            <td><strong>${bEsc(m.item_name)}</strong> (${m.quantity} &times; ${bInr(m.unit_price)} | GST ${Number(m.gst_percentage)}%)</td>
            <td class="num">996331</td>
            <td class="num">${bInr(m.subtotal)}</td>
            <td class="num">${bInr(m.gst_amount)}</td>
            <td class="num"><strong>${bInr(m.total_amount)}</strong></td>
          </tr>
        `;
      });
    }

    if (mode === 'hall') {
      billTitle = 'BANQUET HALL BILL';
      taxable = hallSub; totalGst = hallGst; grandTotal = hallTot;
    } else if (mode === 'menu') {
      billTitle = 'BANQUET MENU (FOOD) BILL';
      taxable = menuSub; totalGst = menuGst; grandTotal = menuTot;
      if (menuItems.length === 0) {
        rowsHtml = '<tr><td colspan="6" style="text-align:center;padding:18px;color:#64748b;">No menu food items added to this booking.</td></tr>';
      }
    }

    const cgst = totalGst / 2;
    const sgst = totalGst / 2;
    const paid = Number(b.paid_amount || 0);
    const due = mode === 'overall' ? Math.max(0, grandTotal - paid) : grandTotal;
    const invNo = b.invoice_number || b.booking_number;
    const invDate = new Date().toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });

    const renderPage = (tag) => `
      <div class="a4-wrap">
        <div class="a4-header">
          <div class="a4-logo-box"><img src="${BANQUET_LOGO}" alt="Logo"></div>
          <div class="a4-hotel-info">
            <div class="h-name">HOTEL SAGAR SONNET</div>
            <div class="h-unit">A unit of Narshima Infrastructure Inn Pvt.Ltd</div>
            <div>H.P.L.Link Road, Manjushree, Basudevpur, Haldia</div>
            <div>Purba Medinipur, West Bengal - 721602</div>
            <div>Phone : 9564900677 / 377 / 277</div>
            <div>www.hotelsagarsonnet.com</div>
            <div>Email : hotelsagarsonnet777@gmail.com</div>
          </div>
          <div class="a4-logo-spacer"></div>
        </div>
        <div class="a4-title-bar">
          <div>GST # 19AAHCN4907F1ZD</div>
          <div class="t-center">${billTitle}</div>
          <div class="t-right">${tag}</div>
        </div>
        <div class="a4-meta-box">
          <table class="a4-meta-left">
            <tr><td class="lbl">Guest Name</td><td>: <strong>${bEsc(b.guest_name)}</strong></td></tr>
            <tr><td class="lbl">Company</td><td>: ${bEsc(b.company_name || '-')}</td></tr>
            <tr><td class="lbl">Address</td><td>: ${bEsc(b.guest_address || '-')}</td></tr>
            <tr><td class="lbl">Phone</td><td>: ${bEsc(b.guest_phone || '-')}</td></tr>
            <tr><td class="lbl">GST #</td><td>: ${bEsc(b.gst_number || '-')}</td></tr>
            <tr><td class="lbl">Place of supply</td><td>: WEST BENGAL - 19</td></tr>
          </table>
          <table class="a4-meta-right">
            <tr><td class="lbl">Hall Name</td><td>: <strong>${bEsc(b.hall?.name || '-')}</strong></td></tr>
            <tr><td class="lbl">Booking #</td><td>: <strong>${bEsc(b.booking_number)}</strong></td></tr>
            <tr><td class="lbl">Invoice #</td><td>: <strong>${bEsc(invNo)}</strong></td></tr>
            <tr><td class="lbl">Event Date</td><td>: ${bEsc(bDate)} (${b.duration_hours} hrs)</td></tr>
            <tr><td class="lbl">Capacity</td><td>: ${b.guest_capacity} Pax</td></tr>
            <tr><td class="lbl">Bill Date</td><td>: ${bEsc(invDate)}</td></tr>
          </table>
        </div>
        <div class="a4-ledger-box">
          <table class="a4-ledger">
            <thead>
              <tr>
                <th style="width:80px;">Date</th>
                <th>Description</th>
                <th class="num" style="width:65px;">HSN/SAC</th>
                <th class="num" style="width:82px;">Taxable</th>
                <th class="num" style="width:72px;">GST</th>
                <th class="num" style="width:88px;">Total</th>
              </tr>
            </thead>
            <tbody>${rowsHtml}</tbody>
          </table>
        </div>
        <div class="a4-summary-box">
          <div class="a4-sum-left">
            <div class="a4-settle">
              <strong>Payment &amp; Status:</strong><br>
              Status: ${bEsc(b.status)}<br>
              Payment Mode: ${bEsc(b.payment_mode || '-')}<br>
              ${mode === 'overall' ? `Paid / Advance: ${bInr(paid)} &nbsp;|&nbsp; Balance Due: <strong>${bInr(due)}</strong>` : ''}
            </div>
          </div>
          <div class="a4-sum-right">
            <table class="a4-tot-tbl">
              <tr><td>Taxable Amount</td><td class="num">${bInr(taxable)}</td></tr>
              <tr><td>CGST</td><td class="num">${bInr(cgst)}</td></tr>
              <tr><td>SGST</td><td class="num">${bInr(sgst)}</td></tr>
              <tr class="bold-row" style="border-top:1px solid #000;"><td>Total Bill Amount</td><td class="num">${bInr(grandTotal)}</td></tr>
              ${mode === 'overall' ? `
                <tr><td>Less: Paid / Advance</td><td class="num">- ${bInr(paid)}</td></tr>
                <tr class="bold-row" style="border-top:1px solid #000;"><td>Balance Due</td><td class="num">${bInr(due)}</td></tr>
              ` : ''}
            </table>
          </div>
        </div>
        <div class="a4-words"><strong>Amount in Words :</strong> ${bEsc(bNumToWords(grandTotal))}</div>
        <div class="a4-decl">
          <div>Prepared By: ${bEsc(BANQUET_USER)}</div>
          <div style="font-size:9px;margin-top:3px;">I AGREE THAT I AM RESPONSIBLE FOR THE FULL PAYMENT OF THIS INVOICE.</div>
        </div>
        <div class="a4-sign-row">
          <div><div>GUEST SIGNATURE</div><div style="font-size:9.5px;margin-top:4px;">Date: ${bEsc(invDate)}</div></div>
          <div style="font-weight:700;font-size:12px;">Thank you for celebrating with us.</div>
          <div>CASHIER / BANQUET SIGNATURE</div>
        </div>
      </div>
    `;

    const styles = `
      * { box-sizing: border-box; margin: 0; padding: 0; }
      @page { size: A4 portrait; margin: 0; }
      body { font-family: Arial, Helvetica, sans-serif; color: #000; background: #fff; font-size: 10.5px; line-height: 1.4; margin: 0; }
      .page-break { page-break-before: always; break-before: page; height: 0; }
      .a4-wrap { width: 100%; max-width: 794px; margin: 0 auto; padding: 10mm 12mm; color: #000; }
      .a4-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 6px; }
      .a4-logo-box, .a4-logo-spacer { width: 85px; flex-shrink: 0; }
      .a4-logo-box img { width: 76px; height: 76px; object-fit: contain; display: block; }
      .a4-hotel-info { flex: 1; text-align: center; font-size: 10.5px; line-height: 1.35; }
      .a4-hotel-info .h-name { font-size: 15px; font-weight: 700; }
      .a4-hotel-info .h-unit { font-weight: 700; }
      .a4-title-bar { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px 4px; font-size: 10.5px; font-weight: 700; }
      .a4-meta-box { display: flex; justify-content: space-between; gap: 16px; border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 6px 8px; }
      .a4-meta-left, .a4-meta-right { width: 49%; border-collapse: collapse; font-size: 10.5px; }
      .a4-meta-left td, .a4-meta-right td { padding: 1.5px 2px; vertical-align: top; }
      .a4-meta-left td.lbl, .a4-meta-right td.lbl { width: 105px; white-space: nowrap; }
      .a4-ledger-box { border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; min-height: 210px; }
      .a4-ledger { width: 100%; border-collapse: collapse; font-size: 10px; }
      .a4-ledger th { border-bottom: 1px solid #000; padding: 4px 5px; text-align: left; font-weight: 700; background: #f8fafc; }
      .a4-ledger td { padding: 4px 5px; vertical-align: top; border-bottom: 1px solid #e2e8f0; }
      .num { text-align: right; font-variant-numeric: tabular-nums; }
      .a4-summary-box { display: flex; justify-content: space-between; border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 6px 8px; gap: 16px; }
      .a4-sum-left { width: 52%; } .a4-sum-right { width: 46%; }
      .a4-tot-tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; }
      .a4-tot-tbl td { padding: 2px 4px; }
      .a4-tot-tbl tr.bold-row td { font-weight: 700; }
      .a4-words { border-left: 1px solid #000; border-right: 1px solid #000; border-bottom: 1px solid #000; padding: 4px 8px; font-size: 10.5px; }
      .a4-decl { padding: 6px 4px; font-size: 10px; }
      .a4-sign-row { display: flex; justify-content: space-between; align-items: flex-start; margin-top: 28px; padding: 0 4px; font-size: 10px; font-weight: 700; }
    `;

    const html = renderPage('ORIGINAL') + '<div class="page-break"></div>' + renderPage('DUPLICATE');
    const w = window.open('', '_blank', 'width=960,height=820');
    if (!w) return;
    w.document.open();
    w.document.write('<!DOCTYPE html><html><he' + 'ad><title>' + bEsc(billTitle) + ' - ' + bEsc(b.booking_number) + '</title><style>' + styles + '</style></he' + 'ad><bo' + 'dy>' + html + '</bo' + 'dy></html>');
    w.document.close();
  }

  // --- 4. Hall Checkout Modal ---
  function openCheckoutModal(bookingId) {
    activeCheckoutBookingId = bookingId;
    const b = BANQUET_BOOKINGS[bookingId];
    if (!b) return;
    const hallTot = Number(b.hall_total || 0);
    const menuTot = (Array.isArray(b.menu_items) ? b.menu_items : []).reduce((s, m) => s + Number(m.total_amount || 0), 0);
    const grand = hallTot + menuTot;
    const paid = Number(b.paid_amount || 0);
    const due = Math.max(0, grand - paid);

    document.getElementById('co-sub').textContent = `${b.booking_number} • ${b.hall?.name || ''} • ${b.guest_name}`;
    document.getElementById('co-hall-tot').textContent = bInr(hallTot);
    document.getElementById('co-menu-tot').textContent = bInr(menuTot);
    document.getElementById('co-grand-tot').textContent = bInr(grand);
    document.getElementById('co-paid').textContent = bInr(paid);
    document.getElementById('co-due').textContent = bInr(due);
    document.getElementById('co-final-pay').value = due.toFixed(2);
    document.getElementById('co-remarks').value = '';
    document.getElementById('checkout-hall-modal').classList.remove('hidden');
  }

  function closeCheckoutModal() {
    document.getElementById('checkout-hall-modal').classList.add('hidden');
  }

  async function submitHallCheckout(e) {
    e.preventDefault();
    if (!activeCheckoutBookingId) return;
    const payload = {
      final_payment: document.getElementById('co-final-pay').value || 0,
      payment_mode: document.getElementById('co-pay-mode').value,
      remarks: document.getElementById('co-remarks').value.trim(),
    };

    try {
      const res = await fetch(`${BANQUET_BASE_URL}/hall-bookings/${activeCheckoutBookingId}/checkout`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': BANQUET_CSRF },
        body: JSON.stringify(payload),
      });
      const json = await res.json();
      if (!res.ok || !json.success) {
        Swal.fire('Error', json.message || 'Checkout failed.', 'error');
        return;
      }
      Swal.fire({ icon: 'success', title: json.message, timer: 1300, showConfirmButton: false })
        .then(() => window.location.reload());
    } catch (err) {
      Swal.fire('Error', 'Network error during checkout.', 'error');
    }
  }
</script>
@endpush
@endsection
