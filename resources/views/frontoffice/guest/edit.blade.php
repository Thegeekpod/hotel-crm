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

          @php
            $existingDocs = is_array($guest->documents) ? $guest->documents : (is_string($guest->documents) ? json_decode($guest->documents, true) : []);
            if (!is_array($existingDocs)) $existingDocs = [];
          @endphp
          <div class="p-3 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-2.5 text-xs">
            <label for="ge-id-proof-files" class="block text-[11px] font-bold text-slate-700">
              <i class="fa-solid fa-cloud-arrow-up text-indigo-500 mr-1"></i> Upload ID Proof (Image / PDF)
            </label>
            <input type="file" id="ge-id-proof-files" multiple accept="image/*,.pdf" onchange="previewEditGuestIdProof(this)"
                   class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
            <div id="ge-id-proof-preview" class="hidden grid grid-cols-2 sm:grid-cols-3 gap-2 pt-1"></div>
            @if(count($existingDocs) > 0)
              <div class="pt-2 border-t border-slate-200/70 space-y-1.5">
                <div class="text-[10px] font-bold uppercase text-slate-500">Uploaded ID Proof(s):</div>
                <div class="flex flex-wrap gap-2">
                  @foreach($existingDocs as $dIdx => $doc)
                    @php
                      $dPath = is_array($doc) ? ($doc['path'] ?? ($doc['url'] ?? '')) : $doc;
                      $dLabel = is_array($doc) ? ($doc['label'] ?? ('Document #' . ($dIdx + 1))) : ('Document #' . ($dIdx + 1));
                      $dUrl = str_starts_with($dPath, 'http') ? $dPath : asset('storage/' . ltrim($dPath, '/'));
                    @endphp
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[11px]">
                      <a href="{{ $dUrl }}" target="_blank" class="font-semibold text-indigo-700 hover:underline truncate max-w-[140px]">{{ $dLabel }}</a>
                      <label class="inline-flex items-center gap-1 text-rose-600 cursor-pointer text-[10px] font-bold ml-1" title="Check to remove on save">
                        <input type="checkbox" class="ge-remove-doc-cb accent-rose-600" value="{{ $dPath }}"> Remove
                      </label>
                    </div>
                  @endforeach
                </div>
              </div>
            @endif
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
  function previewEditGuestIdProof(input) {
    const wrap = document.getElementById('ge-id-proof-preview');
    if (!wrap) return;
    wrap.innerHTML = '';
    const files = input && input.files ? Array.from(input.files) : [];
    if (files.length === 0) {
      wrap.classList.add('hidden');
      return;
    }
    wrap.classList.remove('hidden');
    files.forEach(file => {
      const card = document.createElement('div');
      card.className = 'rounded-lg border border-indigo-200 bg-white overflow-hidden shadow-2xs';
      if (file.type && file.type.startsWith('image/')) {
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.alt = file.name;
        img.className = 'w-full h-20 object-cover border-b border-slate-100';
        card.appendChild(img);
      } else {
        const iconBox = document.createElement('div');
        iconBox.className = 'w-full h-20 flex items-center justify-center bg-slate-50 border-b border-slate-100 text-rose-500 text-xl';
        iconBox.innerHTML = '<i class="fa-solid fa-file-pdf"></i>';
        card.appendChild(iconBox);
      }
      const lbl = document.createElement('div');
      lbl.className = 'px-2 py-1 text-[10px] font-semibold text-slate-700 truncate';
      lbl.textContent = file.name;
      card.appendChild(lbl);
      wrap.appendChild(card);
    });
  }

  function onEditCompanyPageChange(val) {
    const wrap = document.getElementById('ge-new-company-fields');
    if (wrap) wrap.classList.toggle('hidden', val !== 'new');
  }

  async function submitGuestEditPage(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-save-guest-edit');
    if (btn) btn.disabled = true;

    const formData = new FormData();
    const appendIfSet = (k, v) => { if (v !== null && v !== undefined) formData.append(k, v); };
    appendIfSet('title_id', document.getElementById('ge-title-id').value || '');
    appendIfSet('guest_name', document.getElementById('ge-guest-name').value.trim());
    appendIfSet('mobile', document.getElementById('ge-mobile').value.trim());
    appendIfSet('email', document.getElementById('ge-email').value.trim());
    appendIfSet('city', document.getElementById('ge-city').value.trim());
    appendIfSet('guest_address', document.getElementById('ge-address').value.trim());
    appendIfSet('nationality_id', document.getElementById('ge-nationality-id').value || '');
    appendIfSet('id_card_type_id', document.getElementById('ge-id-card-type-id').value || '');
    appendIfSet('id_card_number', document.getElementById('ge-id-card-number').value.trim());
    appendIfSet('has_privilege_card', document.getElementById('ge-has-privilege').checked ? '1' : '0');
    appendIfSet('privilege_card_no', document.getElementById('ge-privilege-no').value.trim());
    appendIfSet('company_id', document.getElementById('ge-company-id').value || '');
    appendIfSet('new_company_name', document.getElementById('ge-new-comp-name').value.trim());
    appendIfSet('new_company_gstin', document.getElementById('ge-new-comp-gstin').value.trim());
    appendIfSet('new_company_phone', document.getElementById('ge-new-comp-phone').value.trim());
    appendIfSet('new_company_address', document.getElementById('ge-new-comp-address').value.trim());

    const fileInput = document.getElementById('ge-id-proof-files');
    if (fileInput && fileInput.files) {
      for (let i = 0; i < fileInput.files.length; i++) {
        formData.append('id_proof_files[]', fileInput.files[i]);
      }
    }
    document.querySelectorAll('.ge-remove-doc-cb:checked').forEach(cb => {
      formData.append('remove_documents[]', cb.value);
    });

    try {
      const res = await fetch(`{{ route('frontoffice.guest.update', $guest->id) }}`, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json',
        },
        body: formData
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
