<!DOCTYPE html>
<html lang="en" class="h-100 pms-bg-slate-100">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Administrator Master - Hotel Sagar Sonnet PMS')</title>
  <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
  <link rel="icon" href="{{ asset('favicon.svg') }}?v=2" type="image/svg+xml">
  <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">

  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
  @stack('styles')
  <style>
    @media screen {
      main table:not(.no-table-border):not(.a4-no-border),
      .admin-content-area table:not(.no-table-border):not(.a4-no-border) {
        border-collapse: collapse !important;
      }
      main table:not(.no-table-border):not(.a4-no-border) th,
      main table:not(.no-table-border):not(.a4-no-border) td,
      .admin-content-area table:not(.no-table-border):not(.a4-no-border) th,
      .admin-content-area table:not(.no-table-border):not(.a4-no-border) td {
        display: table-cell !important;
        vertical-align: middle !important;
        border: 1px solid #cbd5e1 !important;
      }
      main table:not(.no-table-border):not(.a4-no-border) td.d-flex > i:first-child,
      .admin-content-area table:not(.no-table-border):not(.a4-no-border) td.d-flex > i:first-child {
        margin-right: 0.45rem;
      }
      main table:not(.no-table-border):not(.a4-no-border) thead th,
      .admin-content-area table:not(.no-table-border):not(.a4-no-border) thead th {
        border-bottom: 1.5px solid #94a3b8 !important;
      }
    }
  </style>
</head>
<body class="min-vh-100 d-flex flex-column pms-font-sans pms-text-slate-800 pms-bg-slate-100 pms-antialiased overflow-x-hidden">

  <!-- Top PMS App Header & Navigation -->
  @include('admin.includes.header')

  <!-- Main Content Area -->
  <div class="pms-flex-1 d-flex flex-column pms-min-w-0">
    @yield('content')
  </div>

  <!-- Bottom App Bar -->
  <footer class="pms-h-11 pms-bg-white-95 pms-backdrop-blur-md border-top pms-border-slate-200-90 d-flex align-items-center justify-content-between px-4 flex-shrink-0 pms-z-30 shadow-sm pms-bottom-bar">
    <div class="pms-text-11px fw-bold pms-text-slate-600 d-flex align-items-center pms-gap-1-5">
      <i class="fa-solid fa-code-branch pms-text-indigo-600"></i>
      <span>Hotel Sagar Sonnet PMS v2026.1 • Enterprise Administrator Engine</span>
    </div>
    <div class="pms-text-11px fw-semibold pms-text-slate-400 d-none d-sm-block">
      Active Modules: Front Office &amp; Room Management
    </div>
  </footer>

  <!-- Toast Notification Feedback -->
  <div class="position-fixed pms-bottom-14 pms-right-6 pms-bg-slate-900 text-white pms-px-5 pms-py-3 rounded-3 pms-text-xs fw-bold d-flex align-items-center pms-gap-2-5 shadow-lg pms-z-50 pms-transition-all pms-duration-300 pms-translate-y-24 opacity-0 pe-none toast-popup" id="app-toast">
    <i class="fa-solid fa-circle-check pms-text-emerald-400 pms-text-base"></i>
    <span id="toast-msg">Action completed successfully!</span>
  </div>

  <!-- jQuery 3.7.1 -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <!-- Select2 JS -->
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  <!-- SweetAlert2 JS -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    // Uniform Global SweetAlert Helper for Hotel Sagar Sonnet PMS
    const PmsAlert = {
      toast: function(title, icon = 'success') {
        Swal.fire({
          toast: true,
          position: 'top-end',
          icon: icon,
          title: title,
          showConfirmButton: false,
          timer: 3000,
          timerProgressBar: true,
          heightAuto: false,
          scrollbarPadding: false,
          customClass: {
            popup: 'pms-swal-popup'
          }
        });
      },
      confirm: function(title = 'Are you sure?', text = '', confirmText = '<i class="fa-solid fa-check pms-mr-1-5"></i> Yes, Confirm', icon = 'question') {
        return Swal.fire({
          title: title,
          text: text,
          icon: icon,
          showCancelButton: true,
          confirmButtonText: confirmText,
          cancelButtonText: 'Cancel',
          heightAuto: false,
          scrollbarPadding: false,
          customClass: {
            popup: 'pms-swal-popup',
            title: 'pms-swal-title',
            htmlContainer: 'pms-swal-text',
            confirmButton: 'pms-swal-confirm-btn',
            cancelButton: 'pms-swal-cancel-btn',
            actions: 'swal2-actions'
          },
          buttonsStyling: false
        });
      },
      confirmDelete: function(title = 'Are you sure?', text = "This record will be permanently deleted from master database.") {
        return Swal.fire({
          title: title,
          text: text,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: '<i class="fa-solid fa-trash-can text-white pms-mr-1-5"></i> Yes, Delete',
          cancelButtonText: 'Cancel',
          heightAuto: false,
          scrollbarPadding: false,
          customClass: {
            popup: 'pms-swal-popup',
            title: 'pms-swal-title',
            htmlContainer: 'pms-swal-text',
            confirmButton: 'pms-swal-confirm-btn pms-swal-danger-btn',
            cancelButton: 'pms-swal-cancel-btn',
            actions: 'swal2-actions'
          },
          buttonsStyling: false
        });
      },
      success: function(title, text = '') {
        return Swal.fire({
          icon: 'success',
          title: title,
          text: text,
          heightAuto: false,
          scrollbarPadding: false,
          customClass: {
            popup: 'pms-swal-popup',
            title: 'pms-swal-title',
            htmlContainer: 'pms-swal-text',
            confirmButton: 'pms-swal-confirm-btn'
          },
          buttonsStyling: false
        });
      },
      error: function(title, text = '') {
        return Swal.fire({
          icon: 'error',
          title: title,
          text: text,
          heightAuto: false,
          scrollbarPadding: false,
          customClass: {
            popup: 'pms-swal-popup',
            title: 'pms-swal-title',
            htmlContainer: 'pms-swal-text',
            confirmButton: 'pms-swal-confirm-btn pms-swal-danger-btn'
          },
          buttonsStyling: false
        });
      }
    };

    function showToast(msg) {
      PmsAlert.toast(msg, 'success');
    }

    // Robust Global Modal Helpers
    function openModal(id) {
      const m = document.getElementById(id);
      if (m) {
        m.classList.add('open', 'active', 'show');
        m.classList.remove('d-none');
        m.style.display = 'flex';
      }
    }

    function closeModal(id) {
      const m = document.getElementById(id);
      if (m) {
        m.classList.remove('open', 'active', 'show');
        m.classList.add('d-none');
        m.style.display = 'none';
      }
    }

    function escapeHtml(str) {
      if (str === null || str === undefined) return '';
      return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
    }
  </script>

  @stack('scripts')
</body>
</html>
