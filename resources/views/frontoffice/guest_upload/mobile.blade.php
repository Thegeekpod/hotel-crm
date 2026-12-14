<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Guest Verification & KYC Upload | Hotel Sagar Sonnet</title>
  <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
  <link rel="icon" href="{{ asset('favicon.svg') }}?v=2" type="image/svg+xml">
  <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">
  
  <!-- Bootstrap 5 + PMS Theme -->
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  
  <style>
    body {
      -webkit-tap-highlight-color: transparent;
      font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
    }
    .pulse-ring {
      box-shadow: 0 0 0 0 rgba(79, 70, 229, 0.4);
      animation: pulse-ring 2s infinite cubic-bezier(0.66, 0, 0, 1);
    }
    @keyframes pulse-ring {
      to {
        box-shadow: 0 0 0 14px rgba(79, 70, 229, 0);
      }
    }
  </style>
</head>
<body class="pms-bg-slate-100 min-vh-100 pms-text-slate-800 pb-5 pms-antialiased">

  <!-- Header Bar -->
  <header class="bg-white border-bottom pms-border-slate-200 position-sticky top-0 pms-z-30 shadow-sm">
    <div class="pms-max-w-md mx-auto px-3 pms-py-3 d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center pms-gap-2-5">
        <div class="pms-w-9 pms-h-9 rounded-3 pms-bg-indigo-600 text-white d-flex align-items-center justify-content-center fw-bolder shadow-sm pms-text-sm">
          <i class="fa-solid fa-hotel"></i>
        </div>
        <div>
          <h1 class="pms-text-xs fw-bolder pms-tracking-wider text-uppercase pms-text-slate-900 lh-sm">Hotel Sagar Sonnet</h1>
          <p class="pms-text-10px fw-bold pms-text-indigo-600 pms-tracking-wide text-uppercase">Guest Fast Check-In KYC</p>
        </div>
      </div>
      
      @if(!$isExpired && !$isCompleted)
      <!-- 5-Minute Expiry Countdown Ticker -->
      <div id="countdown-badge" class="d-flex align-items-center pms-gap-1-5 pms-px-2-5 py-1 pms-bg-amber-50 border pms-border-amber-200 pms-text-amber-800 rounded-pill font-monospace pms-text-xs fw-bolder shadow-sm">
        <i class="fa-regular fa-clock pms-text-amber-600 fa-spin" style="animation-duration: 4s;"></i>
        <span id="countdown-timer">05:00</span>
      </div>
      @endif
    </div>
  </header>

  <!-- Main Container -->
  <main class="pms-max-w-md mx-auto px-3 pt-3">

    @if($isExpired)
      <!-- Expired Screen -->
      <div class="bg-white rounded-4 p-4 border pms-border-red-200 shadow-sm text-center mt-4">
        <div class="pms-w-16 pms-h-16 mx-auto pms-bg-red-100 pms-text-red-600 rounded-4 d-flex align-items-center justify-content-center pms-text-2xl mb-3">
          <i class="fa-solid fa-shield-halved"></i>
        </div>
        <h2 class="pms-text-lg fw-bolder pms-text-slate-900 mb-1">QR Code Expired</h2>
        <div class="d-inline-block pms-px-3 py-1 pms-bg-red-50 pms-text-red-700 pms-text-xs fw-bold rounded-pill pms-mb-3">
          5-Minute Security Window Expired
        </div>
        <p class="pms-text-xs pms-text-slate-600 lh-lg pms-mb-5">
          For guest privacy and security, this upload link is valid for only 5 minutes. 
          Please inform the front desk receptionist to refresh the QR code on their screen to generate a new active link.
        </p>
        <div class="pms-p-3 pms-bg-slate-50 border pms-border-dashed pms-border-slate-200 rounded-3 pms-text-11px pms-text-slate-500 fw-medium">
          <i class="fa-solid fa-circle-info pms-text-indigo-500 me-1"></i> Front desk can click <strong>"Refresh"</strong> in the check-in modal to immediately produce a new scan pass.
        </div>
      </div>

    @elseif($isCompleted)
      <!-- Completed Screen -->
      <div class="bg-white rounded-4 p-4 border pms-border-emerald-200 shadow-sm text-center mt-4">
        <div class="pms-w-16 pms-h-16 mx-auto pms-bg-emerald-100 pms-text-emerald-600 rounded-4 d-flex align-items-center justify-content-center pms-text-3xl mb-3">
          <i class="fa-solid fa-circle-check"></i>
        </div>
        <h2 class="pms-text-lg fw-bolder pms-text-slate-900 mb-1">Upload Successful!</h2>
        <div class="d-inline-block pms-px-3 py-1 pms-bg-emerald-50 pms-text-emerald-700 pms-text-xs fw-bold rounded-pill pms-mb-3">
          KYC Documents Received
        </div>
        <p class="pms-text-xs pms-text-slate-600 lh-lg pms-mb-5">
          Thank you! Your documents have been securely transmitted to the front desk. The receptionist will complete your check-in right away.
        </p>
        <div class="pms-p-3 pms-bg-indigo-50-70 border pms-border-indigo-200 rounded-3 pms-text-xs pms-text-indigo-700 fw-bold">
          You may now safely close this browser window.
        </div>
      </div>

    @else
      <!-- Active Upload Form -->
      <form id="mobileUploadForm" onsubmit="handleMobileSubmit(event)">
        
        <!-- Guest Details Banner -->
        <div class="bg-white rounded-4 p-3 border pms-border-slate-200 shadow-sm mb-3">
          <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom pms-border-slate-100">
            <span class="pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-400">Guest Verification</span>
            <span class="pms-text-10px fw-bold pms-text-indigo-600 pms-bg-indigo-50 px-2 pms-py-0-5 rounded-1">
              Room {{ $session->room_number ?? 'Auto-Assigned' }}
            </span>
          </div>
          <div class="d-flex align-items-center pms-gap-3">
            <div class="pms-w-10 pms-h-10 rounded-3 pms-bg-indigo-600 pms-bg-gradient-to-br pms-from-indigo-500 pms-to-indigo-700 text-white d-flex align-items-center justify-content-center pms-text-base fw-bold shadow-sm">
              <i class="fa-solid fa-id-badge"></i>
            </div>
            <div class="pms-flex-1">
              <div class="pms-text-sm fw-bold pms-text-slate-900 lh-sm">
                {{ $session->guest_name ?: 'Guest / Primary Occupant' }}
              </div>
              <div class="pms-text-xs pms-text-slate-500 font-monospace pms-mt-0-5">
                {{ $session->mobile ?: 'Check-in Guest Verification' }}
              </div>
            </div>
          </div>
        </div>

        <!-- Identity Information -->
        <div class="bg-white rounded-4 p-3 border pms-border-slate-200 shadow-sm mb-3">
          <div class="pms-text-xs fw-bolder pms-text-slate-800 text-uppercase pms-tracking-wide d-flex align-items-center gap-2 pms-mb-3">
            <i class="fa-solid fa-address-card pms-text-indigo-600"></i> Identity Document Details
          </div>

          <div class="pms-space-y-3">
            <div>
              <label class="d-block pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-500 mb-1">
                ID Document Type <span class="pms-text-indigo-600">*</span>
              </label>
              <select name="id_card_type" id="id_card_type" required class="w-100 pms-text-xs fw-bold pms-text-slate-800 pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-px-3 pms-py-2-5 pms-focus-bg-white pms-focus-border-indigo-600 pms-focus-outline-none pms-transition-all">
                <option value="Aadhaar Card" {{ ($session->id_card_type == 'Aadhaar Card') ? 'selected' : '' }}>Aadhaar Card</option>
                <option value="Passport" {{ ($session->id_card_type == 'Passport') ? 'selected' : '' }}>Passport</option>
                <option value="Driving License" {{ ($session->id_card_type == 'Driving License') ? 'selected' : '' }}>Driving License</option>
                <option value="Voter ID" {{ ($session->id_card_type == 'Voter ID') ? 'selected' : '' }}>Voter ID Card</option>
                <option value="PAN Card" {{ ($session->id_card_type == 'PAN Card') ? 'selected' : '' }}>PAN Card</option>
                <option value="Other Govt ID" {{ ($session->id_card_type == 'Other Govt ID') ? 'selected' : '' }}>Other Government ID</option>
              </select>
            </div>

            <div>
              <label class="d-block pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-500 mb-1">
                ID Card / Document Number <span class="pms-text-slate-400 fw-normal">(Optional)</span>
              </label>
              <input type="text" name="id_card_number" id="id_card_number" value="{{ $session->id_card_number }}" placeholder="e.g. 1234 5678 9012" class="w-100 pms-text-xs font-monospace fw-bold pms-text-slate-800 pms-bg-slate-50 border pms-border-slate-200 rounded-3 pms-px-3 pms-py-2-5 pms-focus-bg-white pms-focus-border-indigo-600 pms-focus-outline-none pms-transition-all">
            </div>
          </div>
        </div>

        <!-- Document Capture Section -->
        <div class="bg-white rounded-4 p-3 border pms-border-slate-200 shadow-sm mb-3">
          <div class="d-flex align-items-center justify-content-between pms-mb-3">
            <div class="pms-text-xs fw-bolder pms-text-slate-800 text-uppercase pms-tracking-wide d-flex align-items-center gap-2">
              <i class="fa-solid fa-camera pms-text-indigo-600"></i> Capture Documents
            </div>
            <span class="pms-text-10px fw-bold pms-text-emerald-700 pms-bg-emerald-50 border pms-border-emerald-200 px-2 pms-py-0-5 rounded-1">
              Multi-Upload Enabled
            </span>
          </div>

          <!-- Quick Capture Slots: Live Selfie + Front + Back -->
          <div class="bs-grid pms-grid-cols-2 pms-gap-2-5 pms-mb-3">
            
            <!-- Slot 1: Live Guest Photo (Front camera) -->
            <div class="border border-2 pms-border-dashed pms-border-slate-200 pms-hover-border-indigo-400 rounded-3 pms-p-3 pms-bg-slate-50-60 text-center position-relative d-flex flex-column align-items-center justify-content-center pms-min-h-140px pms-transition-all pms-cursor-pointer" onclick="document.getElementById('input-guest-selfie').click()">
              <input type="file" id="input-guest-selfie" accept="image/*" capture="user" class="d-none" onchange="handleFileSelected(this, 'Guest Live Photo', 'selfie-preview')">
              <div id="selfie-preview" class="w-100 h-100 d-flex flex-column align-items-center justify-content-center">
                <div class="pms-w-10 pms-h-10 rounded-pill pms-bg-indigo-100 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-base pms-mb-1-5">
                  <i class="fa-solid fa-user"></i>
                </div>
                <div class="pms-text-11px fw-bolder pms-text-slate-800">Guest Photo</div>
                <div class="pms-text-9px fw-bold pms-text-indigo-600 pms-mt-0-5"><i class="fa-solid fa-camera"></i> Front Camera</div>
              </div>
            </div>

            <!-- Slot 2: ID Front Side (Rear camera) -->
            <div class="border border-2 pms-border-dashed pms-border-slate-200 pms-hover-border-indigo-400 rounded-3 pms-p-3 pms-bg-slate-50-60 text-center position-relative d-flex flex-column align-items-center justify-content-center pms-min-h-140px pms-transition-all pms-cursor-pointer" onclick="document.getElementById('input-id-front').click()">
              <input type="file" id="input-id-front" accept="image/*" capture="environment" class="d-none" onchange="handleFileSelected(this, 'ID Front Side', 'front-preview')">
              <div id="front-preview" class="w-100 h-100 d-flex flex-column align-items-center justify-content-center">
                <div class="pms-w-10 pms-h-10 rounded-pill pms-bg-blue-100 pms-text-blue-600 d-flex align-items-center justify-content-center pms-text-base pms-mb-1-5">
                  <i class="fa-solid fa-id-card"></i>
                </div>
                <div class="pms-text-11px fw-bolder pms-text-slate-800">ID Front Side</div>
                <div class="pms-text-9px fw-bold pms-text-blue-600 pms-mt-0-5"><i class="fa-solid fa-camera"></i> Rear Camera</div>
              </div>
            </div>

            <!-- Slot 3: ID Back Side (Rear camera) -->
            <div class="border border-2 pms-border-dashed pms-border-slate-200 pms-hover-border-indigo-400 rounded-3 pms-p-3 pms-bg-slate-50-60 text-center position-relative d-flex flex-column align-items-center justify-content-center pms-min-h-140px pms-transition-all pms-cursor-pointer" onclick="document.getElementById('input-id-back').click()">
              <input type="file" id="input-id-back" accept="image/*" capture="environment" class="d-none" onchange="handleFileSelected(this, 'ID Back Side', 'back-preview')">
              <div id="back-preview" class="w-100 h-100 d-flex flex-column align-items-center justify-content-center">
                <div class="pms-w-10 pms-h-10 rounded-pill pms-bg-cyan-100 pms-text-cyan-600 d-flex align-items-center justify-content-center pms-text-base pms-mb-1-5">
                  <i class="fa-solid fa-address-card"></i>
                </div>
                <div class="pms-text-11px fw-bolder pms-text-slate-800">ID Back Side</div>
                <div class="pms-text-9px fw-bold pms-text-cyan-600 pms-mt-0-5"><i class="fa-solid fa-camera"></i> Rear Camera</div>
              </div>
            </div>

            <!-- Slot 4: Extra Document / Gallery Picker -->
            <div class="border border-2 pms-border-dashed pms-border-indigo-200 pms-hover-border-indigo-500 pms-bg-indigo-50-30 rounded-3 pms-p-3 text-center position-relative d-flex flex-column align-items-center justify-content-center pms-min-h-140px pms-transition-all pms-cursor-pointer" onclick="document.getElementById('input-extra-files').click()">
              <input type="file" id="input-extra-files" accept="image/*" multiple class="d-none" onchange="handleMultipleFiles(this)">
              <div class="pms-w-10 pms-h-10 rounded-pill pms-bg-indigo-100 pms-text-indigo-600 d-flex align-items-center justify-content-center pms-text-base pms-mb-1-5">
                <i class="fa-solid fa-images"></i>
              </div>
              <div class="pms-text-11px fw-bolder pms-text-indigo-700">Add More Photos</div>
              <div class="pms-text-9px fw-bold pms-text-slate-500 pms-mt-0-5"><i class="fa-solid fa-plus"></i> Gallery / Camera</div>
            </div>

          </div>

          <!-- Captured Documents List Preview -->
          <div id="captured-files-container" class="pms-space-y-2 mt-3 d-none">
            <div class="d-flex align-items-center justify-content-between pms-text-11px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-600 pb-1 border-bottom pms-border-slate-100">
              <span>Attached Documents (<span id="total-attached-count">0</span>)</span>
              <span class="pms-text-9px pms-text-indigo-600 fw-bold">Tap to review</span>
            </div>
            <div id="captured-items-list" class="pms-space-y-2"></div>
          </div>

          <!-- Add Another Document Custom Button -->
          <button type="button" onclick="document.getElementById('input-extra-files').click()" class="w-100 pms-mt-3 pms-py-2-5 pms-px-3 pms-bg-slate-50 pms-hover-bg-slate-100 border pms-border-slate-200 pms-text-slate-700 fw-bold pms-text-xs rounded-3 d-flex align-items-center justify-content-center gap-2 pms-transition-all">
            <i class="fa-solid fa-plus pms-text-indigo-600"></i> Add Another Document / Photo
          </button>
        </div>

        <!-- Submit Button -->
        <button type="submit" id="submit-btn" class="w-100 pms-bg-indigo-600 pms-bg-gradient-to-r pms-from-indigo-600 pms-to-indigo-700 pms-hover-from-indigo-700 pms-hover-to-indigo-800 text-white fw-bolder pms-text-sm pms-py-3-5 px-3 rounded-3 shadow-lg pms-shadow-indigo-200 d-flex align-items-center justify-content-center gap-2 pms-active-scale-98 pms-transition-all pms-cursor-pointer" style="background: linear-gradient(135deg, #4f46e5 0%, #3730a3 100%) !important; color: #ffffff !important;">
          <i class="fa-solid fa-cloud-arrow-up pms-text-base text-white"></i>
          <span id="submit-btn-text" class="text-white">Submit KYC Documents</span>
        </button>

      </form>
    @endif

  </main>

  @if(!$isExpired && !$isCompleted)
  <script>
    // 5-Minute Countdown Timer
    let remainingSeconds = {{ (int)$expiresInSeconds }};
    const timerDisplay = document.getElementById('countdown-timer');
    const submitBtn = document.getElementById('submit-btn');

    function updateCountdown() {
      if (remainingSeconds <= 0) {
        if (timerDisplay) timerDisplay.textContent = '00:00';
        Swal.fire({
          icon: 'warning',
          title: 'Time Expired',
          text: 'The 5-minute security window has expired. Please ask the front desk to refresh the QR code.',
          confirmButtonColor: '#4f46e5'
        }).then(() => {
          window.location.reload();
        });
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.classList.add('opacity-50', 'pms-cursor-not-allowed');
        }
        return;
      }

      const mins = Math.floor(remainingSeconds / 60);
      const secs = remainingSeconds % 60;
      if (timerDisplay) {
        timerDisplay.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
      }
      remainingSeconds--;
      setTimeout(updateCountdown, 1000);
    }
    updateCountdown();

    // In-memory list of document items to be uploaded
    // Array of { id: string, name: string, type: string, file: File, previewUrl: string }
    const uploadItems = [];

    function handleFileSelected(input, defaultType, previewContainerId) {
      if (!input.files || input.files.length === 0) return;
      const file = input.files[0];
      const previewUrl = URL.createObjectURL(file);

      // Render thumbnail inside the slot
      const container = document.getElementById(previewContainerId);
      if (container) {
        container.innerHTML = `
          <div class="position-relative w-100 h-100 d-flex flex-column align-items-center justify-content-center">
            <img src="${previewUrl}" class="w-100 pms-h-24 pms-object-cover rounded-2 border pms-border-slate-200">
            <div class="position-absolute pms-bottom-1 pms-bg-black-70 text-white pms-text-9px fw-bold pms-px-1-5 pms-py-0-5 rounded-1 text-truncate pms-max-w-90">
              ${defaultType}
            </div>
            <div class="position-absolute pms-top-1 pms-right-1 pms-w-5 pms-h-5 pms-bg-emerald-600 text-white rounded-pill d-flex align-items-center justify-content-center pms-text-10px shadow">
              <i class="fa-solid fa-check"></i>
            </div>
          </div>
        `;
      }

      // Add to upload list or update slot
      const existingIdx = uploadItems.findIndex(i => i.type === defaultType);
      const itemData = {
        id: 'slot_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5),
        name: file.name,
        type: defaultType,
        file: file,
        previewUrl: previewUrl
      };

      if (existingIdx >= 0) {
        uploadItems[existingIdx] = itemData;
      } else {
        uploadItems.push(itemData);
      }

      renderAttachedList();
    }

    function handleMultipleFiles(input) {
      if (!input.files || input.files.length === 0) return;
      for (let i = 0; i < input.files.length; i++) {
        const file = input.files[i];
        const previewUrl = URL.createObjectURL(file);
        uploadItems.push({
          id: 'extra_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5),
          name: file.name,
          type: 'Additional Document #' + (uploadItems.length + 1),
          file: file,
          previewUrl: previewUrl
        });
      }
      renderAttachedList();
      input.value = ''; // Reset input to allow selecting same file again if desired
    }

    function renderAttachedList() {
      const container = document.getElementById('captured-files-container');
      const list = document.getElementById('captured-items-list');
      const countLabel = document.getElementById('total-attached-count');

      if (!container || !list) return;

      if (uploadItems.length === 0) {
        container.classList.add('d-none');
        return;
      }

      container.classList.remove('d-none');
      if (countLabel) countLabel.textContent = uploadItems.length;

      list.innerHTML = uploadItems.map((item, idx) => `
        <div class="d-flex align-items-center justify-content-between p-2 pms-bg-slate-50 border pms-border-slate-200 rounded-3 gap-2">
          <div class="d-flex align-items-center pms-gap-2-5 overflow-hidden">
            <img src="${item.previewUrl}" class="pms-w-10 pms-h-10 pms-object-cover rounded-2 border pms-border-slate-300 flex-shrink-0">
            <div class="text-truncate">
              <div class="pms-text-xs fw-bold pms-text-slate-800 text-truncate">${item.type}</div>
              <div class="pms-text-10px pms-text-slate-400 font-monospace text-truncate">${item.name}</div>
            </div>
          </div>
          <button type="button" onclick="removeUploadItem('${item.id}')" class="pms-text-slate-400 pms-hover-text-red-500 pms-p-1-5 pms-text-xs pms-transition-colors">
            <i class="fa-solid fa-trash-can"></i>
          </button>
        </div>
      `).join('');
    }

    function removeUploadItem(id) {
      const idx = uploadItems.findIndex(i => i.id === id);
      if (idx >= 0) {
        uploadItems.splice(idx, 1);
        renderAttachedList();
      }
    }

    async function handleMobileSubmit(e) {
      e.preventDefault();

      if (uploadItems.length === 0) {
        Swal.fire({
          icon: 'info',
          title: 'No Documents Captured',
          text: 'Please take or upload at least one photo of the Guest or ID Card.',
          confirmButtonColor: '#4f46e5'
        });
        return;
      }

      const submitBtn = document.getElementById('submit-btn');
      const btnText = document.getElementById('submit-btn-text');
      submitBtn.disabled = true;
      btnText.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Uploading documents...';

      try {
        const formData = new FormData();
        formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
        formData.append('id_card_type', document.getElementById('id_card_type').value);
        formData.append('id_card_number', document.getElementById('id_card_number').value);

        uploadItems.forEach((item, index) => {
          formData.append('images[]', item.file, item.name);
          formData.append(`document_types[${index}]`, item.type);
        });

        const response = await fetch('{{ route("guest.mobile-upload.submit", ["token" => $session->token]) }}', {
          method: 'POST',
          body: formData,
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          }
        });

        const result = await response.json();

        if (response.ok && result.success) {
          Swal.fire({
            icon: 'success',
            title: 'Uploaded Successfully!',
            text: 'Your documents have been received by reception.',
            confirmButtonColor: '#4f46e5',
            timer: 2500,
            showConfirmButton: false
          }).then(() => {
            window.location.reload();
          });
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Upload Failed',
            text: result.message || 'Could not upload files. Please try again.',
            confirmButtonColor: '#4f46e5'
          });
          submitBtn.disabled = false;
          btnText.textContent = 'Submit KYC Documents';
        }
      } catch (err) {
        console.error('Upload error:', err);
        Swal.fire({
          icon: 'error',
          title: 'Network Error',
          text: 'An error occurred while uploading. Please check connection and retry.',
          confirmButtonColor: '#4f46e5'
        });
        submitBtn.disabled = false;
        btnText.textContent = 'Submit KYC Documents';
      }
    }
  </script>
  @endif

</body>
</html>

