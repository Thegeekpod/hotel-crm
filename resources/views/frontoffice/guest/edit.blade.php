@extends('frontoffice.layouts.app')

@section('title', 'Edit Guest - ' . ($guest->guest_name ?? 'Guest'))

@section('content')
@php
  $isNewCompany = empty($guest->company_id) && !empty($guest->new_company_name);
  $rawBack = request('back');
  $backUrl = route('frontoffice.guest');
  if ($rawBack === 'arrivals') {
    $backUrl = route('frontoffice.arrivals');
  } elseif ($rawBack && (str_starts_with($rawBack, '/') || str_starts_with($rawBack, url('/')))) {
    $backUrl = $rawBack;
  }
  $redirectAfterSaveUrl = $rawBack ? $backUrl : route('frontoffice.guest.view', $guest->id);
@endphp

<main class="flex-1 w-full p-3 sm:p-5 lg:p-6 pms-main-viewport">
  <div class="max-w-5xl mx-auto flex flex-col gap-5 pms-page-container">

    <!-- Header -->
    <div class="bg-white border border-slate-200/90 rounded-2xl p-4 sm:px-5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="flex items-center gap-3.5 min-w-0">
        <a href="{{ $backUrl }}" class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors shrink-0" title="Back">
          <i class="fa-solid fa-arrow-left text-xs"></i>
        </a>
        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-base sm:text-lg font-black text-slate-900 m-0 truncate">Edit Guest Profile</h1>
            <span class="px-2.5 py-0.5 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 text-[11px] font-mono font-bold">{{ $guest->reserve_id ?: ('RES-' . $guest->id) }}</span>
          </div>
          <p class="text-xs text-slate-500 mt-0.5 m-0 truncate font-medium">{{ ($guest->title?->name ? $guest->title->name . ' ' : '') . $guest->guest_name }}</p>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <a href="{{ route('frontoffice.guest.view', $guest->id) }}" class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold transition-colors flex items-center gap-1.5">
          <i class="fa-solid fa-eye text-slate-400"></i> View Dossier
        </a>
        <a href="{{ $backUrl }}" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
          Back
        </a>
      </div>
    </div>

    <!-- Edit Form -->
    <form id="guest-edit-page-form" onsubmit="submitGuestEditPage(event)" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

      <!-- Left Column: Personal & Contact Details -->
      <div class="lg:col-span-7 bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
        <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
          <span class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs">
            <i class="fa-solid fa-user-pen"></i>
          </span>
          <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider m-0">
            Personal &amp; Contact Information
          </h2>
        </div>

        <div class="space-y-3.5 text-xs">
          <!-- Title + Full Name -->
          <div class="flex flex-col sm:flex-row gap-3">
            <div class="sm:w-32 shrink-0">
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Title</label>
              <select id="ge-title-id" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-semibold text-slate-800 transition-colors">
                <option value="">-- Title --</option>
                @foreach($titles as $t)
                  <option value="{{ $t->id }}" {{ (string)$guest->title_id === (string)$t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="flex-1 min-w-0">
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Full Name <span class="text-rose-500">*</span></label>
              <input type="text" id="ge-guest-name" value="{{ $guest->guest_name }}" required class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-bold text-slate-900 transition-colors">
            </div>
          </div>

          <!-- Mobile + Email -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Mobile Number</label>
              <input type="text" id="ge-mobile" value="{{ $guest->mobile }}" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-mono font-semibold text-slate-800 transition-colors">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Email Address</label>
              <input type="email" id="ge-email" value="{{ $guest->email }}" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs text-slate-800 transition-colors">
            </div>
          </div>

          <!-- City + Nationality -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">City</label>
              <input type="text" id="ge-city" value="{{ $guest->city }}" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs text-slate-800 transition-colors">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Nationality</label>
              <select id="ge-nationality-id" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-semibold text-slate-800 transition-colors">
                <option value="">-- Select Nationality --</option>
                @foreach($nationalities as $nat)
                  <option value="{{ $nat->id }}" {{ (string)$guest->nationality_id === (string)$nat->id ? 'selected' : '' }}>{{ $nat->name }}</option>
                @endforeach
              </select>
            </div>
          </div>

          <!-- Full Address -->
          <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Full Address</label>
            <textarea id="ge-address" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs text-slate-800 transition-colors resize-none">{{ $guest->guest_address }}</textarea>
          </div>
        </div>
      </div>

      <!-- Right Column: Identity, Privilege, Company & Actions -->
      <div class="lg:col-span-5 space-y-5">

        <!-- Identity & Privilege Card -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-4">
          <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
            <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs">
              <i class="fa-solid fa-id-card"></i>
            </span>
            <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider m-0">
              Identity &amp; Privilege Card
            </h2>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">ID Card Type</label>
              <select id="ge-id-card-type-id" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-semibold text-slate-800 transition-colors">
                <option value="">-- Select ID Type --</option>
                @foreach($idCardTypes as $idt)
                  <option value="{{ $idt->id }}" {{ (string)$guest->id_card_type_id === (string)$idt->id ? 'selected' : '' }}>{{ $idt->name }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">ID Card Number</label>
              <input type="text" id="ge-id-card-number" value="{{ $guest->id_card_number }}" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-mono font-semibold text-slate-800 transition-colors">
            </div>
          </div>

          <div class="p-3 rounded-xl bg-emerald-50/60 border border-emerald-200/80 space-y-2.5 text-xs">
            <label class="inline-flex items-center gap-2 cursor-pointer font-bold text-emerald-900">
              <input type="checkbox" id="ge-has-privilege" {{ $guest->has_privilege_card ? 'checked' : '' }} onchange="document.getElementById('ge-privilege-wrap').classList.toggle('hidden', !this.checked)" class="w-4 h-4 accent-emerald-600 rounded border-emerald-300 cursor-pointer">
              <span>Has Privilege Card</span>
            </label>
            <div id="ge-privilege-wrap" class="{{ $guest->has_privilege_card ? '' : 'hidden' }}">
              <label class="block text-[11px] font-bold text-emerald-800 mb-1">Privilege Card Number</label>
              <input type="text" id="ge-privilege-no" value="{{ $guest->privilege_card_no }}" placeholder="Enter privilege card #" class="w-full h-9 px-3 rounded-xl border border-emerald-300 bg-white focus:border-emerald-500 focus:outline-none text-xs font-mono font-bold text-slate-900">
            </div>
          </div>
        </div>

        <!-- Corporate / Company Details -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs space-y-3.5 text-xs">
          <div class="flex items-center gap-2 pb-3 border-b border-slate-100">
            <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs">
              <i class="fa-solid fa-building"></i>
            </span>
            <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider m-0">
              Corporate / Company Details
            </h2>
          </div>

          <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Select Company</label>
            <select id="ge-company-id" onchange="onEditCompanyPageChange(this.value)" class="w-full h-9.5 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-indigo-500 focus:outline-none text-xs font-semibold text-slate-800 transition-colors">
              <option value="">-- Individual / Walk-in (No Company) --</option>
              @foreach($companies as $comp)
                <option value="{{ $comp->id }}" {{ (string)$guest->company_id === (string)$comp->id ? 'selected' : '' }}>{{ $comp->name }}{{ $comp->gstin ? ' (' . $comp->gstin . ')' : '' }}</option>
              @endforeach
              <option value="new" {{ $isNewCompany ? 'selected' : '' }}>+ Enter Custom / New Company</option>
            </select>
          </div>

          <div id="ge-new-company-fields" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-100 {{ $isNewCompany ? '' : 'hidden' }}">
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Company Name</label>
              <input type="text" id="ge-new-comp-name" value="{{ $guest->new_company_name }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-xs">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Company GSTIN</label>
              <input type="text" id="ge-new-comp-gstin" value="{{ $guest->new_company_gstin }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-xs font-mono">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Company Phone</label>
              <input type="text" id="ge-new-comp-phone" value="{{ $guest->new_company_phone }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-xs font-mono">
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Company Address</label>
              <input type="text" id="ge-new-comp-address" value="{{ $guest->new_company_address }}" class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white text-xs">
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="bg-white border border-slate-200/90 rounded-2xl p-4 shadow-2xs flex items-center justify-end gap-2.5">
          <a href="{{ route('frontoffice.guest.view', $guest->id) }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
            Cancel
          </a>
          <button type="submit" id="btn-save-guest-edit" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white text-xs font-extrabold cursor-pointer shadow-xs transition-all flex items-center gap-1.5">
            <i class="fa-solid fa-check"></i> Save Changes
          </button>
        </div>

      </div>
    </form>

  </div>
</main>
@endsection

@push('scripts')
<script>
  function onEditCompanyPageChange(val) {
    const wrap = document.getElementById('ge-new-company-fields');
    if (wrap) wrap.classList.toggle('hidden', val !== 'new');
  }

  async function submitGuestEditPage(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-save-guest-edit');
    if (btn) btn.disabled = true;

    const payload = {
      title_id: document.getElementById('ge-title-id').value || null,
      guest_name: document.getElementById('ge-guest-name').value.trim(),
      mobile: document.getElementById('ge-mobile').value.trim(),
      email: document.getElementById('ge-email').value.trim(),
      city: document.getElementById('ge-city').value.trim(),
      guest_address: document.getElementById('ge-address').value.trim(),
      nationality_id: document.getElementById('ge-nationality-id').value || null,
      id_card_type_id: document.getElementById('ge-id-card-type-id').value || null,
      id_card_number: document.getElementById('ge-id-card-number').value.trim(),
      has_privilege_card: document.getElementById('ge-has-privilege').checked ? 1 : 0,
      privilege_card_no: document.getElementById('ge-privilege-no').value.trim(),
      company_id: document.getElementById('ge-company-id').value || null,
      new_company_name: document.getElementById('ge-new-comp-name').value.trim(),
      new_company_gstin: document.getElementById('ge-new-comp-gstin').value.trim(),
      new_company_phone: document.getElementById('ge-new-comp-phone').value.trim(),
      new_company_address: document.getElementById('ge-new-comp-address').value.trim(),
    };

    try {
      const res = await fetch(`{{ route('frontoffice.guest.update', $guest->id) }}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json',
        },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (res.ok && data.success) {
        if (typeof Swal !== 'undefined') {
          await Swal.fire({
            icon: 'success',
            title: 'Guest Updated',
            text: data.message || 'Guest details updated successfully!',
            timer: 1400,
            showConfirmButton: false
          });
        }
        window.location.href = @json($redirectAfterSaveUrl);
      } else {
        alert(data.message || 'Failed to update guest details.');
      }
    } catch (err) {
      console.error(err);
      alert('Network error while saving guest details.');
    } finally {
      if (btn) btn.disabled = false;
    }
  }
</script>
@endpush
