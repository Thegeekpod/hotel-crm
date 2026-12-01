@extends('frontoffice.layouts.app')

@section('title', 'Edit Guest - ' . ($guest->guest_name ?? 'Guest'))

@section('content')
@php
  $isNewCompany = empty($guest->company_id) && !empty($guest->new_company_name);
@endphp

<main class="flex-1 w-full p-3 sm:p-4 lg:p-5 flex flex-col gap-4 pms-main-viewport">
  <div class="w-full flex flex-col gap-4 pms-page-container">

    <!-- Header -->
    <div class="bg-white border border-slate-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="flex items-center gap-3 flex-1 min-w-0">
        <a href="{{ route('frontoffice.guest') }}" class="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition-colors shrink-0" title="Back to Guest CRM">
          <i class="fa-solid fa-arrow-left text-xs"></i>
        </a>
        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-2 flex-wrap">
            <h1 class="text-base sm:text-lg font-bold text-slate-900 m-0 truncate">Edit Guest Profile</h1>
            <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[11px] font-mono font-semibold">{{ $guest->reserve_id ?: ('RES-' . $guest->id) }}</span>
          </div>
          <p class="text-xs text-slate-500 mt-0.5 m-0 truncate">{{ ($guest->title?->name ? $guest->title->name . ' ' : '') . $guest->guest_name }}</p>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <a href="{{ route('frontoffice.guest.view', $guest->id) }}" class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition-colors">
          View Dossier
        </a>
        <a href="{{ route('frontoffice.guest') }}" class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition-colors">
          Back
        </a>
      </div>
    </div>

    <!-- Edit Form -->
    <form id="guest-edit-page-form" onsubmit="submitGuestEditPage(event)" class="bg-white border border-slate-200 rounded-xl p-4 sm:p-6 space-y-6">

      <!-- 1. Personal & Contact Details -->
      <div>
        <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider m-0 pb-2 mb-3 border-b border-slate-100">
          Personal &amp; Contact Information
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-xs">
          <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Title</label>
            <select id="ge-title-id" class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs text-slate-800">
              <option value="">-- Select Title --</option>
              @foreach($titles as $t)
                <option value="{{ $t->id }}" {{ (string)$guest->title_id === (string)$t->id ? 'selected' : '' }}>{{ $t->name }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Full Name <span class="text-rose-500">*</span></label>
            <input type="text" id="ge-guest-name" value="{{ $guest->guest_name }}" required class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-800">
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Mobile Number</label>
            <input type="text" id="ge-mobile" value="{{ $guest->mobile }}" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs font-mono text-slate-800">
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Email Address</label>
            <input type="email" id="ge-email" value="{{ $guest->email }}" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-800">
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">City</label>
            <input type="text" id="ge-city" value="{{ $guest->city }}" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-800">
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nationality</label>
            <select id="ge-nationality-id" class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs text-slate-800">
              <option value="">-- Select Nationality --</option>
              @foreach($nationalities as $nat)
                <option value="{{ $nat->id }}" {{ (string)$guest->nationality_id === (string)$nat->id ? 'selected' : '' }}>{{ $nat->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="sm:col-span-2 lg:col-span-3">
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Full Address</label>
            <input type="text" id="ge-address" value="{{ $guest->guest_address }}" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-800">
          </div>
        </div>
      </div>

      <!-- 2. Identity & Privilege Card -->
      <div>
        <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider m-0 pb-2 mb-3 border-b border-slate-100">
          Identity &amp; Privilege Card
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs items-end">
          <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">ID Card Type</label>
            <select id="ge-id-card-type-id" class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs text-slate-800">
              <option value="">-- Select ID Type --</option>
              @foreach($idCardTypes as $idt)
                <option value="{{ $idt->id }}" {{ (string)$guest->id_card_type_id === (string)$idt->id ? 'selected' : '' }}>{{ $idt->name }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">ID Card Number</label>
            <input type="text" id="ge-id-card-number" value="{{ $guest->id_card_number }}" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs font-mono text-slate-800">
          </div>
          <div class="pb-2">
            <label class="inline-flex items-center gap-2 cursor-pointer font-semibold text-slate-700">
              <input type="checkbox" id="ge-has-privilege" {{ $guest->has_privilege_card ? 'checked' : '' }} onchange="document.getElementById('ge-privilege-wrap').classList.toggle('hidden', !this.checked)" class="rounded border-slate-300">
              <span>Has Privilege Card</span>
            </label>
          </div>
          <div id="ge-privilege-wrap" class="{{ $guest->has_privilege_card ? '' : 'hidden' }}">
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Privilege Card Number</label>
            <input type="text" id="ge-privilege-no" value="{{ $guest->privilege_card_no }}" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs font-mono text-slate-800">
          </div>
        </div>
      </div>

      <!-- 3. Corporate / Company -->
      <div>
        <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider m-0 pb-2 mb-3 border-b border-slate-100">
          Corporate / Company Details
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
          <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Select Company</label>
            <select id="ge-company-id" onchange="onEditCompanyPageChange(this.value)" class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs text-slate-800">
              <option value="">-- Individual / Walk-in (No Company) --</option>
              @foreach($companies as $comp)
                <option value="{{ $comp->id }}" {{ (string)$guest->company_id === (string)$comp->id ? 'selected' : '' }}>{{ $comp->name }}{{ $comp->gstin ? ' (' . $comp->gstin . ')' : '' }}</option>
              @endforeach
              <option value="new" {{ $isNewCompany ? 'selected' : '' }}>+ Enter Custom / New Company</option>
            </select>
          </div>
        </div>

        <div id="ge-new-company-fields" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs mt-3 p-3 rounded-lg bg-slate-50 border border-slate-200 {{ $isNewCompany ? '' : 'hidden' }}">
          <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Company Name</label>
            <input type="text" id="ge-new-comp-name" value="{{ $guest->new_company_name }}" class="w-full px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs">
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Company GSTIN</label>
            <input type="text" id="ge-new-comp-gstin" value="{{ $guest->new_company_gstin }}" class="w-full px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-mono">
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Company Phone</label>
            <input type="text" id="ge-new-comp-phone" value="{{ $guest->new_company_phone }}" class="w-full px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-mono">
          </div>
          <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Company Address</label>
            <input type="text" id="ge-new-comp-address" value="{{ $guest->new_company_address }}" class="w-full px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs">
          </div>
        </div>
      </div>

      <!-- Actions -->
      <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-2">
        <a href="{{ route('frontoffice.guest.view', $guest->id) }}" class="px-4 py-2 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold transition-colors">
          Cancel
        </a>
        <button type="submit" id="btn-save-guest-edit" class="px-5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer transition-colors">
          Save Changes
        </button>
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
        window.location.href = `{{ route('frontoffice.guest.view', $guest->id) }}`;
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
