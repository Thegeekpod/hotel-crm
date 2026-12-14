<!DOCTYPE html>
<html lang="en" class="h-100 pms-bg-slate-900">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Hotel Sagar Sonnet CRM</title>
  <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
  <link rel="icon" href="{{ asset('favicon.svg') }}?v=2" type="image/svg+xml">
  <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="min-vh-100 d-flex align-items-center justify-content-center p-3 pms-bg-slate-950 pms-font-sans pms-text-slate-100 position-relative overflow-x-hidden pms-antialiased">

  <!-- Ambient Luxury Glow Background -->
  <div class="position-fixed pms-inset-0 pe-none overflow-hidden">
    <div class="position-absolute pms-neg-top-40 pms-neg-left-40 pms-w-96 pms-h-96 rounded-pill pms-bg-indigo-600-20 pms-blur-3xl pms-animate-pulse"></div>
    <div class="position-absolute pms-neg-bottom-40 pms-neg-right-40 pms-w-96 pms-h-96 rounded-pill pms-bg-purple-600-20 pms-blur-3xl pms-animate-pulse"></div>
    <div class="position-absolute pms-top-1-2 pms-left-1-2 pms-neg-translate-x-1-2 pms-neg-translate-y-1-2 pms-w-600px pms-h-600px rounded-pill pms-bg-indigo-500-5 pms-blur-120 pe-none"></div>
  </div>

  <div class="w-100 pms-max-w-md position-relative pms-z-10 pms-my-8">
    <div class="pms-bg-slate-900-80 backdrop-blur-2xl rounded-4 border pms-border-slate-700-60 shadow-lg overflow-hidden position-relative">
      
      <!-- Top Accent Line -->
      <div class="pms-h-1 pms-bg-linear-to-r pms-from-indigo-500 pms-via-amber-400 pms-to-indigo-500"></div>

      <!-- Header -->
      <div class="pms-px-8 pms-pt-8 pb-4 text-center border-bottom pms-border-slate-800-80 pms-bg-slate-800-30">
        <div class="pms-w-16 pms-h-16 rounded-4 pms-bg-linear-to-br pms-from-indigo-600 pms-to-violet-600 text-white d-flex align-items-center justify-content-center pms-text-2xl mx-auto mb-3 shadow-lg pms-shadow-indigo-500-25">
          <i class="fa-solid fa-hotel pms-text-amber-300"></i>
        </div>
        <h2 class="pms-text-xl fw-bolder pms-tracking-wider text-white">HOTEL SAGAR SONNET</h2>
        <p class="pms-text-11px fw-bold pms-text-slate-400 text-uppercase pms-tracking-widest mt-1">Property Management System &amp; CRM</p>
      </div>

      <!-- Body Form -->
      <div class="pms-p-8">
        @if(session('error') || $errors->any())
          <div class="mb-3 pms-p-3 rounded-3 pms-bg-rose-500-15 border pms-border-rose-500-30 pms-text-rose-300 pms-text-xs d-flex align-items-start pms-gap-2-5">
            <i class="fa-solid fa-triangle-exclamation pms-text-rose-400 pms-mt-0-5 flex-shrink-0"></i>
            <div>
              {{ session('error') ?? $errors->first() }}
            </div>
          </div>
        @endif

        @if(session('success'))
          <div class="mb-3 pms-p-3 rounded-3 pms-bg-emerald-500-15 border pms-border-emerald-500-30 pms-text-emerald-300 pms-text-xs d-flex align-items-start pms-gap-2-5">
            <i class="fa-solid fa-circle-check pms-text-emerald-400 pms-mt-0-5 flex-shrink-0"></i>
            <div>{{ session('success') }}</div>
          </div>
        @endif

        @if(session('warning'))
          <div class="mb-3 pms-p-3 rounded-3 pms-bg-amber-500-15 border pms-border-amber-500-30 pms-text-amber-300 pms-text-xs d-flex align-items-start pms-gap-2-5">
            <i class="fa-solid fa-circle-info pms-text-amber-400 pms-mt-0-5 flex-shrink-0"></i>
            <div>{{ session('warning') }}</div>
          </div>
        @endif

        <form action="{{ route('admin.login.post') }}" method="POST" class="d-flex flex-column gap-3">
          @csrf

          <div>
            <label class="d-block pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-400 pms-mb-1-5">Email Address (Login ID)</label>
            <div class="position-relative">
              <i class="fa-solid fa-envelope position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-500 pms-text-xs"></i>
              <input type="email" 
                     name="email" 
                     id="input-login"
                     class="w-100 pms-h-11 pms-pl-9 pms-pr-3-5 pms-text-xs fw-bold rounded-3 pms-bg-slate-800-90 pms-text-slate-100 border pms-border-slate-700 pms-focus-border-indigo-500 pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-outline-none pms-transition-all pms-placeholder-slate-500" 
                     value="{{ old('email') }}" 
                     required>
            </div>
          </div>

          <div>
            <div class="d-flex align-items-center justify-content-between pms-mb-1-5">
              <label class="d-block pms-text-10px fw-bolder text-uppercase pms-tracking-wider pms-text-slate-400">Password</label>
              <button type="button" class="pms-text-10px fw-bold pms-text-indigo-400 pms-hover-text-indigo-300 pms-cursor-pointer" onclick="togglePassVisibility()">
                <i class="fa-regular fa-eye" id="pass-eye-icon"></i> <span id="pass-eye-text">Show</span>
              </button>
            </div>
            <div class="position-relative">
              <i class="fa-solid fa-lock position-absolute pms-left-3-5 pms-top-1-2 pms-neg-translate-y-1-2 pms-text-slate-500 pms-text-xs"></i>
              <input type="password" 
                     name="password" 
                     id="input-password"
                     class="w-100 pms-h-11 pms-pl-9 pms-pr-3-5 pms-text-xs fw-bold rounded-3 pms-bg-slate-800-90 pms-text-slate-100 border pms-border-slate-700 pms-focus-border-indigo-500 pms-focus-ring-2 pms-focus-ring-indigo-500-20 pms-outline-none pms-transition-all pms-placeholder-slate-500" 
                     value="" 
                     placeholder="Enter password" 
                     required>
            </div>
          </div>

          <button type="submit" class="w-100 pms-h-12 mt-2 pms-bg-linear-to-r pms-from-indigo-600 pms-to-indigo-700 pms-hover-from-indigo-500 pms-hover-to-indigo-600 text-white fw-bold pms-text-xs text-uppercase pms-tracking-wider rounded-3 shadow-lg pms-shadow-indigo-600-30 d-flex align-items-center justify-content-center gap-2 pms-transition-all pms-hover-scale-101 pms-active-scale-98 pms-cursor-pointer">
            <i class="fa-solid fa-right-to-bracket"></i> Login to System
          </button>
        </form>
      </div>

      <!-- Footer Note -->
      <div class="pms-px-8 pb-4 text-center pms-text-10px pms-text-slate-500 fw-medium">
        <i class="fa-solid fa-shield-halved pms-text-indigo-400"></i> Secured Enterprise PMS v2026.1 • Hotel Sagar Sonnet Group
      </div>

    </div>
  </div>

  <script>
    function togglePassVisibility() {
      const pass = document.getElementById('input-password');
      const eye = document.getElementById('pass-eye-icon');
      const txt = document.getElementById('pass-eye-text');
      if (pass.type === 'password') {
        pass.type = 'text';
        eye.className = 'fa-regular fa-eye-slash';
        txt.textContent = 'Hide';
      } else {
        pass.type = 'password';
        eye.className = 'fa-regular fa-eye';
        txt.textContent = 'Show';
      }
    }

    function fillCreds(login, pass) {
      document.getElementById('input-login').value = login;
      document.getElementById('input-password').value = pass;
    }
  </script>

</body>
</html>
